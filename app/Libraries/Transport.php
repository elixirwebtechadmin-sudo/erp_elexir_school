<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Transport fee lines. A student's transport (student_transport) says the area, and the start and end month.
 * Each month from start to end (inclusive) that has "Transport collection" on in Session months gets one bill line
 * on the school's transport fee head, at the area's monthly fee, less the student's transport concession.
 * Lines that have any payment or discount on them are never changed.
 */
class Transport
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** The school's transport fee head id; creates "Transport Fee" when asked */
    public function headId(int $schoolId, bool $create = false, string $name = 'Transport Fee'): int
    {
        $id = (int) ($this->db->table('fee_heads')->select('id')->where(['school_id' => $schoolId, 'is_transport' => 1])->get()->getRow()->id ?? 0);
        if (! $id && $create) {
            $next = (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 n FROM fee_heads WHERE school_id = ?', [$schoolId])->getRow()->n;
            $this->db->table('fee_heads')->insert(['school_id' => $schoolId, 'name' => $name, 'for_old' => 1, 'for_new' => 1, 'hostel_only' => 0, 'is_transport' => 1, 'sort_order' => $next]);
            $id = (int) $this->db->insertID();
        }

        return $id;
    }

    /** Session months in order: month_no => row (with position) */
    public function months(int $schoolId, int $sessionId): array
    {
        return array_column($this->db->table('session_months')->where(['school_id' => $schoolId, 'session_id' => $sessionId])->orderBy('position')->get()->getResultArray(), null, 'month_no');
    }

    /** area id => monthly fee for a session */
    public function areaFees(int $schoolId, int $sessionId): array
    {
        return array_map('floatval', array_column($this->db->table('transport_area_fees')->where(['school_id' => $schoolId, 'session_id' => $sessionId])->where('amount >', 0)->get()->getResultArray(), 'amount', 'area_id'));
    }

    public static function concession(float $amount, string $type, float $value): float
    {
        if ($amount <= 0 || $value <= 0) {
            return 0.0;
        }

        return round(min($amount, $type === 'percent' ? $amount * min($value, 100) / 100 : ($type === 'amount' ? $value : 0)), 2);
    }

    /**
     * Save a student's transport settings and rebuild their transport lines.
     * $set: any of status, area_id, start_month, end_month, pickup_trip_id, drop_trip_id, conc_type, conc_value, conc_note.
     * $fromMonth: only months from this one on are rebuilt (area change part-way through the year).
     * Returns ['charged', 'locked', 'removed', 'message'].
     */
    public function save(int $enrollmentId, array $set, int $by, ?int $fromMonth = null): array
    {
        $enr = $this->db->table('student_enrollments')->where('id', $enrollmentId)->get()->getRowArray() ?? throw new RuntimeException('Student not found.');
        $sid = (int) $enr['school_id'];
        $ses = (int) $enr['session_id'];
        $cur = $this->db->table('student_transport')->where('enrollment_id', $enrollmentId)->get()->getRowArray()
            ?? ['status' => 0, 'area_id' => null, 'start_month' => null, 'end_month' => null, 'pickup_trip_id' => null, 'drop_trip_id' => null, 'conc_type' => 'none', 'conc_value' => 0, 'conc_note' => null];
        $new = array_merge($cur, array_intersect_key($set, array_flip(['status', 'area_id', 'start_month', 'end_month', 'pickup_trip_id', 'drop_trip_id', 'conc_type', 'conc_value', 'conc_note'])));
        foreach (['area_id', 'start_month', 'end_month', 'pickup_trip_id', 'drop_trip_id'] as $k) {
            $new[$k] = $new[$k] ? (int) $new[$k] : null;
        }
        $new['status'] = (int) (bool) $new['status'];

        $months = $this->months($sid, $ses);
        $fees   = $this->areaFees($sid, $ses);
        foreach (['start_month', 'end_month'] as $k) {
            if ($new[$k] && ! isset($months[$new[$k]])) {
                throw new RuntimeException('Choose a month of this session.');
            }
        }
        if ($new['start_month'] && $new['end_month'] && $months[$new['end_month']]['position'] < $months[$new['start_month']]['position']) {
            throw new RuntimeException('The end month must be the same as or after the start month.');
        }
        if ($new['area_id'] && ! $this->db->table('transport_areas')->where(['id' => $new['area_id'], 'school_id' => $sid])->countAllResults()) {
            throw new RuntimeException('Choose an area from the list.');
        }
        if ($new['status'] && $new['area_id'] && (int) $new['area_id'] !== (int) $cur['area_id'] && ! isset($fees[$new['area_id']])) {
            throw new RuntimeException('This area has no fee for the session. Set it in Area Fees first.');
        }
        // a trip must serve the student's area, in the right direction
        foreach (['pickup_trip_id' => 'pickup', 'drop_trip_id' => 'drop'] as $k => $dir) {
            if ($new[$k] && ! $this->db->query('SELECT 1 FROM bus_trips t JOIN bus_trip_stops s ON s.trip_id = t.id WHERE t.id = ? AND t.school_id = ? AND t.session_id = ? AND t.direction = ? AND s.area_id = ?',
                [$new[$k], $sid, $ses, $dir, (int) $new['area_id']])->getRow()) {
                $new[$k] = null;   // area changed: the old bus no longer passes there
            }
        }
        if (! in_array($new['conc_type'], ['none', 'amount', 'percent'], true)) {
            $new['conc_type'] = 'none';
        }
        $new['conc_value'] = $new['conc_type'] === 'none' ? 0 : round(max(0, (float) $new['conc_value']), 2);
        if ($new['conc_type'] === 'percent' && $new['conc_value'] > 100) {
            throw new RuntimeException('A percentage concession can be at most 100%.');
        }

        $this->db->transStart();
        $row = ['school_id' => $sid, 'session_id' => $ses, 'updated_by' => $by] + array_intersect_key($new, array_flip(['status', 'area_id', 'start_month', 'end_month', 'pickup_trip_id', 'drop_trip_id', 'conc_type', 'conc_value', 'conc_note']));
        if (isset($cur['enrollment_id'])) {
            $this->db->table('student_transport')->where('enrollment_id', $enrollmentId)->update($row);
        } else {
            $this->db->table('student_transport')->insert($row + ['enrollment_id' => $enrollmentId]);
        }
        $res = $this->rebuild($enrollmentId, $new, $months, $fees, $fromMonth);
        $this->db->transComplete();

        return $res;
    }

    /** Rebuild the transport lines of one student from their settings */
    protected function rebuild(int $enrollmentId, array $t, array $months, array $fees, ?int $fromMonth): array
    {
        $enr  = $this->db->table('student_enrollments')->select('school_id')->where('id', $enrollmentId)->get()->getRow();
        $head = $this->headId((int) $enr->school_id, true);
        $lines = array_column($this->db->table('student_fees')->where(['enrollment_id' => $enrollmentId, 'fee_head_id' => $head])->get()->getResultArray(), null, 'month_no');

        // months charged: start..end (end empty = to the session's last month), only if transport is on or an end month was kept on stopping
        $charging = $t['area_id'] && $t['start_month'] && ($t['status'] || $t['end_month']);
        $ps   = $charging ? $months[$t['start_month']]['position'] : 99;
        $pe   = $t['end_month'] ? $months[$t['end_month']]['position'] : 99;
        $pf   = $fromMonth && isset($months[$fromMonth]) ? $months[$fromMonth]['position'] : 0;
        $amt  = $fees[$t['area_id']] ?? 0.0;
        $charged = $locked = $removed = 0;

        foreach ($months as $m) {
            $no = (int) $m['month_no'];
            if ($m['position'] < $pf) {
                continue;   // earlier months keep the old area
            }
            $line   = $lines[$no] ?? null;
            $charge = $charging && $m['transport_collection'] && $m['position'] >= $ps && $m['position'] <= $pe && $amt > 0;
            if ($line && ((float) $line['paid'] > 0 || (float) $line['discount'] > 0)) {
                $locked++;
                continue;
            }
            if (! $charge) {
                if ($line) {
                    $this->db->table('student_fees')->where('id', $line['id'])->delete();
                    $removed++;
                }
                continue;
            }
            $data = ['amount' => $amt, 'concession' => self::concession($amt, $t['conc_type'], (float) $t['conc_value']), 'due_on' => $m['due_date'], 'transport_area_id' => $t['area_id']];
            if ($line) {
                $this->db->table('student_fees')->where('id', $line['id'])->update($data);
            } else {
                $this->db->table('student_fees')->insert($data + ['enrollment_id' => $enrollmentId, 'fee_head_id' => $head, 'month_no' => $no]);
            }
            $charged++;
        }
        $msg = $charging ? 'Transport fee billed for ' . $charged . ' month' . ($charged === 1 ? '' : 's') . '.' : 'No transport fee billed.';
        if ($locked) {
            $msg .= ' ' . $locked . ' paid month' . ($locked === 1 ? '' : 's') . ' left as they are.';
        }

        return ['charged' => $charged, 'locked' => $locked, 'removed' => $removed, 'message' => $msg];
    }

    /** Rebuild every transport student of a session (after area fees or session months change), in chunks */
    public function rebuildBatch(int $schoolId, int $sessionId, int $offset, int $limit = 300): array
    {
        $total = $this->db->table('student_transport')->where(['school_id' => $schoolId, 'session_id' => $sessionId])->countAllResults();
        $rows  = $this->db->table('student_transport')->select('enrollment_id')->where(['school_id' => $schoolId, 'session_id' => $sessionId])
            ->orderBy('enrollment_id')->limit($limit, $offset)->get()->getResultArray();
        foreach ($rows as $r) {
            try {
                $this->save((int) $r['enrollment_id'], [], 0);
            } catch (RuntimeException) {
                // a student whose saved months no longer fit is left for the school to fix on Assign Students
            }
        }

        return [min($total, $offset + count($rows)), $total];
    }

    /** SQL for one student's transport money: billed (after concession), paid, due (all months), due till today */
    public static function moneySql(string $enr = 't.enrollment_id'): string
    {
        $h = '(SELECT id FROM fee_heads WHERE school_id = t.school_id AND is_transport = 1)';

        return "(SELECT COALESCE(SUM(f.amount - f.concession), 0) FROM student_fees f WHERE f.enrollment_id = {$enr} AND f.fee_head_id = {$h}) billed,
            (SELECT COALESCE(SUM(f.paid + f.discount), 0) FROM student_fees f WHERE f.enrollment_id = {$enr} AND f.fee_head_id = {$h}) paid,
            (SELECT COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) FROM student_fees f WHERE f.enrollment_id = {$enr} AND f.fee_head_id = {$h} AND f.due_on <= CURDATE()) due_now,
            (SELECT COUNT(*) FROM student_fees f WHERE f.enrollment_id = {$enr} AND f.fee_head_id = {$h}) months_n";
    }
}
