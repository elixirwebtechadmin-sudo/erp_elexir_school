<?php

namespace App\Controllers\School;

/**
 * Staff attendance. A day opens with what is already known: leave entries show as Leave (with the type), Sundays and
 * school holidays as off; everyone else Present. The office changes what it needs and saves. Leave entries follow:
 * marking Leave creates a one-day leave (balance goes down); marking Present / Absent on a leave day takes that day out
 * of the leave. Absent and half day (without a leave type) are unpaid in the salary; the month sheet shows the totals
 * and the unpaid days can be typed for the month.
 */
class StaffAttendance extends HrBase
{
    private function offDay(string $d): ?string
    {
        $pay = $this->pay();
        if ($pay->settings()['skip_sundays'] && date('N', strtotime($d)) === '7') {
            return 'Sunday';
        }

        return isset($pay->holidays($d, $d)[$d]) ? ($this->db->query('SELECT title FROM school_events WHERE school_id = ? AND type = "Holiday" AND ? BETWEEN from_date AND to_date LIMIT 1', [$this->school['id'], $d])->getRow()->title ?? 'Holiday') : null;
    }

    /** user => leave row covering a date */
    private function leavesOn(string $from, string $to, ?array $users = null): array
    {
        $b = $this->db->table('staff_leaves l')->select('l.*, t.code, t.name type_name, t.paid, t.color')->join('leave_types t', 't.id = l.type_id')
            ->where(['l.school_id' => $this->school['id'], 'l.status' => 'approved'])->where('l.from_date <=', $to)->where('l.to_date >=', $from);
        $users !== null && $b->whereIn('l.user_id', $users ?: [0]);

        return $b->get()->getResultArray();
    }

    public function index(string $slug)
    {
        return $this->page('staff_attendance', 'Staff Attendance', 'staff-att', ['types' => $this->pay()->leaveTypes(), 'date' => $this->day($this->request->getGet('date'), date('Y-m-d'))]);
    }

    public function dayData(string $slug)
    {
        $d     = $this->day($this->request->getGet('date'), date('Y-m-d'));
        $pay   = $this->pay();
        $staff = $pay->staff(null, $d);
        $saved = array_column($this->db->table('staff_attendance a')->select('a.*, u.name marked_name')->join('users u', 'u.id = a.marked_by', 'left')->where(['a.school_id' => $this->school['id'], 'a.date' => $d])->get()->getResultArray(), null, 'user_id');
        $lv    = [];
        foreach ($this->leavesOn($d, $d) as $l) {
            $lv[(int) $l['user_id']] = $l;
        }
        $bal  = $pay->leaveBalances(array_keys($staff));
        $rows = [];
        foreach ($staff as $u => $s) {
            if ((! empty($s['doj']) && $s['doj'] > $d) || (! empty($s['relieving_date']) && $s['relieving_date'] < $d)) {
                continue;
            }
            $sv  = $saved[$u] ?? null;
            $l   = $lv[$u] ?? null;
            $rows[] = ['id' => (int) $u, 'name' => $s['name'], 'code' => $s['employee_code'], 'designation' => $s['designation'], 'department' => $s['department'],
                'status' => $sv['status'] ?? ($l ? ($l['half_day'] ? 'HD' : 'L') : 'P'), 'type' => $sv ? ($sv['leave_type_id'] ? (int) $sv['leave_type_id'] : null) : ($l ? (int) $l['type_id'] : null),
                'note' => $sv['note'] ?? ($l ? $l['reason'] : null), 'in_time' => $sv && $sv['in_time'] ? substr($sv['in_time'], 0, 5) : null, 'out_time' => $sv && $sv['out_time'] ? substr($sv['out_time'], 0, 5) : null,
                'source' => $sv['source'] ?? null, 'distance' => $sv['in_distance'] ?? null, 'out_distance' => $sv['out_distance'] ?? null,
                'late' => $sv && $sv['in_time'] && substr($sv['in_time'], 0, 5) > $pay->settings()['att_late'], 'saved' => (bool) $sv, 'marked_name' => $sv['marked_name'] ?? null, 'marked_at' => $sv['updated_at'] ?? null,
                'leave' => $l ? ['id' => (int) $l['id'], 'code' => $l['code'], 'from' => $l['from_date'], 'to' => $l['to_date'], 'half' => (int) $l['half_day']] : null, 'balance' => $bal[$u] ?? []];
        }

        return $this->json(['date' => $d, 'off' => $this->offDay($d), 'rows' => $rows, 'today' => date('Y-m-d'), 'late' => $pay->settings()['att_late']]);
    }

    /** Take one date out of a leave entry (cancel / shorten / split) */
    private function cutLeave(array $l, string $d, int $by): void
    {
        $pay  = $this->pay();
        $next = date('Y-m-d', strtotime($d . ' +1 day'));
        $prev = date('Y-m-d', strtotime($d . ' -1 day'));
        if ($l['from_date'] === $l['to_date']) {
            $this->db->table('staff_leaves')->where('id', $l['id'])->update(['status' => 'cancelled', 'cancelled_by' => $by, 'cancelled_at' => date('Y-m-d H:i:s')]);
        } elseif ($d === $l['from_date']) {
            $this->db->table('staff_leaves')->where('id', $l['id'])->update(['from_date' => $next, 'days' => $pay->leaveDays($next, $l['to_date'])]);
        } elseif ($d === $l['to_date']) {
            $this->db->table('staff_leaves')->where('id', $l['id'])->update(['to_date' => $prev, 'days' => $pay->leaveDays($l['from_date'], $prev)]);
        } else {
            $this->db->table('staff_leaves')->where('id', $l['id'])->update(['to_date' => $prev, 'days' => $pay->leaveDays($l['from_date'], $prev)]);
            $this->db->table('staff_leaves')->insert(['school_id' => $l['school_id'], 'session_id' => $l['session_id'], 'user_id' => $l['user_id'], 'type_id' => $l['type_id'], 'from_date' => $next, 'to_date' => $l['to_date'],
                'half_day' => 0, 'days' => $pay->leaveDays($next, $l['to_date']), 'reason' => $l['reason'], 'created_by' => $l['created_by']]);
        }
        $this->db->query('DELETE FROM tt_leaves WHERE school_id = ? AND user_id = ? AND date = ? AND reason LIKE "Leave: %"', [$this->school['id'], $l['user_id'], $d]);
    }

    public function save(string $slug)
    {
        $d    = $this->day($this->request->getPost('date'));
        $pay  = $this->pay();
        if (! $d) {
            return $this->err('Choose the date.');
        }
        if ($d > date('Y-m-d', strtotime('+31 days'))) {
            return $this->err('Attendance can be marked up to a month ahead (for planned leave) only.');
        }
        if ($off = $this->offDay($d)) {
            return $this->err(date('d-m-Y', strtotime($d)) . ' is ' . $off . '.');
        }
        $st    = (array) $this->request->getPost('status');
        $ty    = (array) $this->request->getPost('type');
        $nt    = (array) $this->request->getPost('note');
        $tm    = (array) $this->request->getPost('in_time');
        $staff = $pay->staff(array_map('intval', array_keys($st)), $d);
        $types = array_column($pay->leaveTypes(false), null, 'id');
        $lv    = [];
        foreach ($this->leavesOn($d, $d, array_keys($staff)) as $l) {
            $lv[(int) $l['user_id']] = $l;
        }
        $me   = (int) $this->me['id'];
        $n    = 0;
        $warn = [];
        $this->db->transStart();
        foreach ($staff as $u => $s) {
            $status = in_array($st[$u] ?? '', ['P', 'A', 'HD', 'L'], true) ? $st[$u] : 'P';
            $type   = (int) ($ty[$u] ?? 0);
            $type   = isset($types[$type]) && in_array($status, ['L', 'HD'], true) ? $type : null;
            if ($status === 'L' && ! $type) {
                $warn[] = $s['name'] . ': choose the leave type';
                continue;
            }
            $l = $lv[$u] ?? null;
            // keep leave entries in step with what is marked
            $wantHalf = $status === 'HD' && $type;
            $same     = $l && (int) $l['type_id'] === $type && (($status === 'L' && ! $l['half_day']) || ($wantHalf && $l['half_day']));
            if ($l && ! $same) {
                $this->cutLeave($l, $d, $me);
            }
            if (($status === 'L' || $wantHalf) && ! $same) {
                $this->db->table('staff_leaves')->insert(['school_id' => $this->school['id'], 'session_id' => $pay->session, 'user_id' => $u, 'type_id' => $type, 'from_date' => $d, 'to_date' => $d,
                    'half_day' => $wantHalf ? 1 : 0, 'days' => $wantHalf ? 0.5 : 1, 'reason' => mb_substr(trim((string) ($nt[$u] ?? '')), 0, 255) ?: 'Marked in staff attendance', 'created_by' => $me]);
                $status === 'L' && $this->db->query('INSERT IGNORE INTO tt_leaves (school_id, user_id, date, periods, reason, created_by) VALUES (?, ?, ?, NULL, ?, ?)', [$this->school['id'], $u, $d, 'Leave: ' . $types[$type]['code'], $me]);
                if ($types[$type]['paid']) {
                    $b = $pay->leaveBalances([$u])[$u][$type]['balance'] ?? 0;
                    $b < 0 && $warn[] = $s['name'] . ': ' . $types[$type]['code'] . ' balance is now ' . $b;
                }
            }
            $time = preg_match('/^\d{2}:\d{2}$/', (string) ($tm[$u] ?? '')) && $status !== 'A' && $status !== 'L' ? $tm[$u] : null;
            $this->db->query('INSERT INTO staff_attendance (school_id, user_id, date, status, leave_type_id, in_time, note, marked_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), leave_type_id = VALUES(leave_type_id), in_time = VALUES(in_time), note = VALUES(note), marked_by = VALUES(marked_by)',
                [$this->school['id'], $u, $d, $status, $type, $time, mb_substr(trim((string) ($nt[$u] ?? '')), 0, 150) ?: null, $me]);
            $n++;
        }
        $this->db->transComplete();
        $this->refresh(substr($d, 0, 7), array_keys($staff));

        return $this->ok('Staff attendance saved for ' . date('d-m-Y', strtotime($d)) . ': ' . $n . ' staff', ['warn' => $warn]);
    }

    /** Draft salaries of the month follow attendance */
    private function refresh(string $monthKey, ?array $users = null): void
    {
        $b = $this->db->table('payroll')->select('id')->where(['school_id' => $this->school['id'], 'month' => $monthKey . '-01', 'status' => 'draft']);
        $users !== null && $b->whereIn('user_id', $users ?: [0]);
        foreach ($b->get()->getResultArray() as $r) {
            $this->pay()->recalc((int) $r['id']);
        }
    }

    /** Self check-in settings: campus point, radius, time window */
    public function settings(string $slug)
    {
        $p   = $this->request->getPost();
        $lat = is_numeric($p['att_lat'] ?? '') ? round((float) $p['att_lat'], 6) : '';
        $lng = is_numeric($p['att_lng'] ?? '') ? round((float) $p['att_lng'], 6) : '';
        $on  = ! empty($p['att_self']);
        if ($on && ($lat === '' || $lng === '' || abs($lat) > 90 || abs($lng) > 180)) {
            return $this->err('Set the campus location first (use this device’s location while at school, or type it).');
        }
        $t = static fn ($v, $d) => preg_match('/^\d{2}:\d{2}$/', (string) $v) ? $v : $d;
        $this->pay()->saveSettings(['att_self' => $on ? 1 : 0, 'att_lat' => $lat, 'att_lng' => $lng, 'att_radius' => max(20, min(5000, (int) ($p['att_radius'] ?? 150))),
            'att_from' => $t($p['att_from'] ?? '', '06:00'), 'att_to' => $t($p['att_to'] ?? '', '11:00'), 'att_late' => $t($p['att_late'] ?? '', '08:00'), 'att_out' => ! empty($p['att_out']) ? 1 : 0]);

        return $this->ok('Self attendance settings saved' . ($on ? ' – staff can check in within ' . max(20, min(5000, (int) ($p['att_radius'] ?? 150))) . ' m of the campus' : ' – self check-in is off'));
    }

    /* ------------------------------------------------------------------ month */

    public function month(string $slug)
    {
        return $this->page('staff_attendance_month', 'Staff Attendance – Month', 'staff-att', ['types' => $this->pay()->leaveTypes(false)]);
    }

    public function monthData(string $slug)
    {
        $pay   = $this->pay();
        $m     = $this->monthArg();
        $staff = $pay->staff(null, $m['start']);
        $ids   = array_keys($staff);
        $days  = [];
        for ($d = $m['start']; $d <= $m['end']; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $days[] = ['date' => $d, 'off' => $this->offDay($d)];
        }
        $marks = [];
        foreach ($this->db->table('staff_attendance')->where('school_id', $this->school['id'])->where('date >=', $m['start'])->where('date <=', $m['end'])->get()->getResultArray() as $a) {
            $marks[(int) $a['user_id']][$a['date']] = [$a['status'], $a['leave_type_id'] ? (int) $a['leave_type_id'] : null];
        }
        foreach ($this->leavesOn($m['start'], $m['end'], $ids) as $l) {
            for ($d = max($l['from_date'], $m['start']); $d <= min($l['to_date'], $m['end']); $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                $marks[(int) $l['user_id']][$d] ??= [$l['half_day'] ? 'HD' : 'L', (int) $l['type_id']];
            }
        }
        $un   = $pay->unpaid($m, $ids);
        $auto = $pay->autoLwp($m, $ids);
        $sal  = array_column($this->db->table('payroll')->select('user_id, status, lwp')->where(['school_id' => $this->school['id'], 'month' => $m['start']])->get()->getResultArray(), null, 'user_id');
        $rows = [];
        foreach ($staff as $u => $s) {
            $rows[] = ['id' => (int) $u, 'name' => $s['name'], 'code' => $s['employee_code'], 'designation' => $s['designation'], 'doj' => $s['doj'], 'left' => $s['relieving_date'],
                'marks' => (object) ($marks[$u] ?? []), 'u' => $un[$u], 'salary_unpaid' => $auto[$u] ?? 0, 'salary' => $sal[$u] ?? null];
        }

        return $this->json(['month' => $m, 'days' => $days, 'rows' => $rows, 'today' => date('Y-m-d'), 'rules' => array_values($pay->leaveRules(true))]);
    }

    /** Type the unpaid days for salary for a month (empty = worked out from attendance and leave) */
    public function unpaidDays(string $slug)
    {
        $m = $this->monthArg();
        $u = (int) $this->request->getPost('user_id');
        $s = $this->pay()->staff([$u], $m['start'])[$u] ?? null;
        if (! $s) {
            return $this->err('Staff not found.');
        }
        $v = $this->request->getPost('days');
        $this->db->table('staff_month_unpaid')->where(['user_id' => $u, 'month' => $m['start']])->delete();
        if ($v !== null && $v !== '') {
            $this->db->table('staff_month_unpaid')->insert(['school_id' => $this->school['id'], 'user_id' => $u, 'month' => $m['start'], 'days' => round(max(0, min(31, (float) $v)), 1),
                'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 150) ?: null, 'set_by' => $this->me['id']]);
        }
        $this->refresh($m['key'], [$u]);
        $locked = $this->db->table('payroll')->where(['school_id' => $this->school['id'], 'month' => $m['start'], 'user_id' => $u])->where('status <>', 'draft')->countAllResults();

        return $this->ok($s['name'] . ' · ' . $m['label'] . ': unpaid days for salary ' . ($v === '' || $v === null ? 'worked out automatically' : 'set to ' . round((float) $v, 1)) . ($locked ? ' (salary already locked / paid – unlock it to use this)' : ''));
    }
}
