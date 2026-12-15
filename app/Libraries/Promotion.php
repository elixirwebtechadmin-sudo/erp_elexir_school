<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Student promotion between sessions.
 *
 * Promoted / Detained: a new enrollment in the target session (class and section chosen, roll number kept when free).
 * Passed out / Left: no new enrollment; the student becomes Alumni / Left and the student login is switched off.
 * Unpaid fees (optional): the old session's open bill lines are settled by a "Carried forward" record (not money
 * received) and the same amount is billed in the new session as one "Previous Due" line in the first fee month.
 * Every step is recorded, so a promotion can be undone.
 */
class Promotion
{
    protected Fees $fees;
    protected SchoolService $svc;

    public function __construct(protected BaseConnection $db, protected array $school)
    {
        $this->fees = new Fees();
        $this->svc  = new SchoolService($db);
    }

    /** Unpaid amount of an enrollment (all bill lines, any due date) */
    public function due(int $enrollmentId): float
    {
        return (float) $this->db->query('SELECT COALESCE(SUM(amount - concession - paid - discount), 0) d FROM student_fees WHERE enrollment_id = ? AND amount - concession - paid - discount > 0', [$enrollmentId])->getRow()->d;
    }

    /** The school's "Previous Due" fee head (made the first time it is needed) */
    public function prevDueHead(): int
    {
        $h = $this->db->table('fee_heads')->where(['school_id' => $this->school['id'], 'is_prev_due' => 1])->get()->getRowArray();
        if ($h) {
            return (int) $h['id'];
        }
        $name = 'Previous Due';
        if ($this->db->table('fee_heads')->where(['school_id' => $this->school['id'], 'name' => $name])->countAllResults()) {
            $name = 'Previous Session Due';
        }
        $this->db->table('fee_heads')->insert(['school_id' => $this->school['id'], 'name' => $name, 'for_old' => 0, 'for_new' => 0, 'hostel_only' => 0, 'is_transport' => 0, 'is_prev_due' => 1, 'sort_order' => 0]);

        return (int) $this->db->insertID();
    }

    /** First month of a session that collects fees: [month_no, due_on] */
    public function firstFeeMonth(int $sessionId): ?array
    {
        $m = $this->db->table('session_months')->where(['school_id' => $this->school['id'], 'session_id' => $sessionId, 'fees_collection' => 1])->orderBy('position')->get()->getRowArray();

        return $m ? [(int) $m['month_no'], $m['due_date']] : null;
    }

    /**
     * Promote / detain / pass out / leave one student. $to: target section (Promoted / Detained). Runs in its own transaction.
     * Returns the student_promotions row.
     */
    public function one(array $old, string $action, array $fromSes, array $toSes, ?array $to, array $o, int $by, string $batch): array
    {
        $db = $this->db;
        if (! in_array($action, ['Promoted', 'Detained', 'Passed out', 'Left'], true)) {
            throw new RuntimeException('Choose what to do.');
        }
        if ($db->table('student_enrollments')->where(['student_id' => $old['student_id'], 'session_id' => $toSes['id']])->countAllResults()) {
            throw new RuntimeException('already in ' . $toSes['label']);
        }
        $db->transBegin();
        try {
            $newId = null;
            $toLabel = null;
            if ($action === 'Promoted' || $action === 'Detained') {
                if (! $to) {
                    throw new RuntimeException('choose the class for ' . $toSes['label']);
                }
                $roll = (int) $old['roll_no'];
                if (empty($o['keep_roll']) || ! $roll || $db->table('student_enrollments')->where(['section_id' => $to['id'], 'session_id' => $toSes['id'], 'roll_no' => $roll])->countAllResults()) {
                    $roll = $this->svc->nextRoll((int) $to['id'], (int) $toSes['id']);
                }
                $db->table('student_enrollments')->insert(['student_yearly_id' => $this->svc->nextYearlyId($this->school, $toSes), 'student_id' => $old['student_id'], 'school_id' => $this->school['id'],
                    'session_id' => $toSes['id'], 'class_id' => $to['class_id'], 'section_id' => $to['id'], 'roll_no' => $roll, 'status' => 'Studying',
                    'concession_on' => empty($o['keep_concession']) ? 0 : (int) $old['concession_on'], 'concession_type_id' => empty($o['keep_concession']) ? null : $old['concession_type_id']]);
                $newId   = (int) $db->insertID();
                $toLabel = $to['label'];
            } else {
                $db->table('students')->where('id', $old['student_id'])->update(['status' => $action === 'Passed out' ? 'Alumni' : 'Left']);
                $uid = $db->table('students')->select('user_id')->where('id', $old['student_id'])->get()->getRow()?->user_id;
                $uid && $db->table('users')->where('id', $uid)->update(['status' => 'Inactive']);
            }
            $db->table('student_enrollments')->where('id', $old['id'])->update(['status' => $action]);

            // unpaid fees → Previous Due in the new session's first fee month
            $carried = 0.0;
            $payId = $lineId = null;
            if ($newId && ! empty($o['carry'])) {
                $lines = $db->query('SELECT id, amount - concession - paid - discount due, fee_head_id, month_no FROM student_fees WHERE enrollment_id = ? AND amount - concession - paid - discount > 0 FOR UPDATE', [$old['id']])->getResultArray();
                $carried = round(array_sum(array_column($lines, 'due')), 2);
                if ($carried > 0) {
                    $first = $this->firstFeeMonth((int) $toSes['id']) ?? throw new RuntimeException('set the fee months of ' . $toSes['label'] . ' first (Fee Management → Fee Months)');
                    $db->table('fee_payments')->insert(['receipt_no' => $this->fees->nextReceiptNo($this->school, $fromSes, 'carry'), 'school_id' => $this->school['id'], 'enrollment_id' => $old['id'],
                        'amount' => $carried, 'heads_amount' => $carried, 'discount' => 0, 'fine' => 0, 'adjustment' => 0, 'paid_on' => date('Y-m-d'), 'mode' => Fees::CARRY_MODE,
                        'reference' => 'to ' . $toSes['label'], 'note' => 'Unpaid fees carried to ' . $toSes['label'] . ' as Previous Due', 'session_id' => $fromSes['id'], 'kind' => 'fees', 'status' => 'Paid', 'created_by' => $by]);
                    $payId = (int) $db->insertID();
                    foreach ($lines as $l) {
                        $db->table('fee_receipt_lines')->insert(['payment_id' => $payId, 'student_fee_id' => $l['id'], 'fee_head_id' => $l['fee_head_id'], 'month_no' => $l['month_no'], 'paid' => $l['due'], 'discount' => 0]);
                        $db->query('UPDATE student_fees SET paid = paid + ? WHERE id = ?', [$l['due'], $l['id']]);
                    }
                    $head = $this->prevDueHead();
                    $db->table('student_fees')->insert(['enrollment_id' => $newId, 'fee_head_id' => $head, 'month_no' => $first[0], 'amount' => $carried, 'concession' => 0, 'due_on' => $first[1]]);
                    $lineId = (int) $db->insertID();
                    $db->query('INSERT INTO student_fee_heads (enrollment_id, fee_head_id, amount, concession_pct, concession, is_custom, remarks) VALUES (?, ?, ?, 0, 0, 1, ?)
                        ON DUPLICATE KEY UPDATE amount = VALUES(amount), remarks = VALUES(remarks)', [$newId, $head, $carried, 'Unpaid fees of ' . $fromSes['label']]);
                }
            }
            $row = ['school_id' => $this->school['id'], 'batch' => $batch, 'student_id' => $old['student_id'], 'from_session' => $fromSes['id'], 'to_session' => $toSes['id'],
                'from_enrollment' => $old['id'], 'to_enrollment' => $newId, 'action' => $action, 'from_label' => $old['label'], 'to_label' => $toLabel, 'carried' => $carried,
                'carry_payment_id' => $payId, 'carry_line_id' => $lineId, 'note' => $o['note'] ?? null, 'created_by' => $by];
            $db->table('student_promotions')->insert($row);
            $row['id'] = (int) $db->insertID();
            if (! $db->transStatus()) {
                throw new RuntimeException('could not be saved');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e instanceof RuntimeException ? $e : new RuntimeException('could not be saved');
        }
        // the new session's regular bills (outside the transaction: it has its own)
        if ($newId && ! empty($o['gen_fees'])) {
            $this->fees->generate($newId);
        }

        return $row;
    }

    /** Undo a promotion: remove the new enrollment and its bills, reverse the carry-forward, restore the student */
    public function undo(array $p, int $by): void
    {
        $db = $this->db;
        if ($p['undone_at']) {
            throw new RuntimeException('Already undone.');
        }
        if ($p['to_enrollment']) {
            $n = (int) $db->query('SELECT (SELECT COUNT(*) FROM fee_payments WHERE enrollment_id = ? AND status = "Paid") + (SELECT COUNT(*) FROM attendance WHERE enrollment_id = ?)
                + (SELECT COUNT(*) FROM exam_results WHERE enrollment_id = ?) n', [$p['to_enrollment'], $p['to_enrollment'], $p['to_enrollment']])->getRow()->n;
            if ($n) {
                throw new RuntimeException('the student already has fees paid, attendance or results in the new session');
            }
        }
        $db->transBegin();
        try {
            if ($p['to_enrollment']) {
                // only cancelled receipts can be left on the new enrollment
                $db->query('DELETE l FROM fee_receipt_lines l JOIN fee_payments p ON p.id = l.payment_id WHERE p.enrollment_id = ?', [$p['to_enrollment']]);
                $db->table('fee_payments')->where('enrollment_id', $p['to_enrollment'])->delete();
                $db->table('student_fees')->where('enrollment_id', $p['to_enrollment'])->delete();
                $db->table('student_fee_heads')->where('enrollment_id', $p['to_enrollment'])->delete();
                $db->table('student_enrollments')->where('id', $p['to_enrollment'])->delete();
            }
            if ($p['carry_payment_id']) {
                $this->fees->cancel((int) $this->school['id'], (int) $p['carry_payment_id'], Fees::CARRY_UNDO, $by);
            }
            if (in_array($p['action'], ['Passed out', 'Left'], true)) {
                $db->table('students')->where('id', $p['student_id'])->update(['status' => 'Active']);
                $uid = $db->table('students')->select('user_id')->where('id', $p['student_id'])->get()->getRow()?->user_id;
                $uid && $db->table('users')->where('id', $uid)->update(['status' => 'Active']);
            }
            $db->table('student_enrollments')->where('id', $p['from_enrollment'])->update(['status' => 'Studying']);
            $db->table('student_promotions')->where('id', $p['id'])->update(['undone_at' => date('Y-m-d H:i:s'), 'undone_by' => $by]);
            if (! $db->transStatus()) {
                throw new RuntimeException('could not be undone');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e instanceof RuntimeException ? $e : new RuntimeException('could not be undone');
        }
    }
}
