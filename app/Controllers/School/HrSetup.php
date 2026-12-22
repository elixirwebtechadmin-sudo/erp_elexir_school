<?php

namespace App\Controllers\School;

/** Leave (types, leave master, leave entries, balances), salary heads, payroll settings, salary structures */
class HrSetup extends HrBase
{
    /* ================================================================== leave */

    public function leave(string $slug)
    {
        $des = array_column($this->db->query('SELECT DISTINCT sp.designation d FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.designation <> "" ORDER BY d', [$this->school['id']])->getResultArray(), 'd');

        return $this->page('hr_leave', 'Leave Management', 'hr-leave', ['types' => $this->pay()->leaveTypes(false), 'designations' => $des]);
    }

    public function leaveData(string $slug)
    {
        $g = $this->request->getGet();
        $b = $this->db->table('staff_leaves l')->select('l.*, u.name, sp.designation, t.name type, t.code, t.color, t.paid, cu.name created_name')
            ->join('users u', 'u.id = l.user_id')->join('staff_profiles sp', 'sp.user_id = l.user_id', 'left')->join('leave_types t', 't.id = l.type_id')->join('users cu', 'cu.id = l.created_by', 'left')
            ->where(['l.school_id' => $this->school['id'], 'l.session_id' => $this->pay()->session]);
        ! empty($g['user']) && $b->where('l.user_id', (int) $g['user']);
        ! empty($g['type']) && $b->where('l.type_id', (int) $g['type']);
        ($g['status'] ?? 'approved') !== 'all' && $b->where('l.status', $g['status'] ?? 'approved');
        if ($m = $this->pay()->month($g['month'] ?? '')) {
            $b->where('l.from_date <=', $m['end'])->where('l.to_date >=', $m['start']);
        }
        $rows = $b->orderBy('l.from_date', 'DESC')->limit(1000)->get()->getResultArray();

        return $this->json(['rows' => $rows]);
    }

    public function balances(string $slug)
    {
        $bal = $this->pay()->leaveBalances();
        $out = [];
        foreach ($this->pay()->staff() as $u => $s) {
            $out[] = ['id' => (int) $u, 'name' => $s['name'], 'designation' => $s['designation'], 'code' => $s['employee_code'], 'b' => $bal[$u] ?? []];
        }

        return $this->json(['rows' => $out, 'types' => $this->pay()->leaveTypes()]);
    }

    public function saveLeave(string $slug)
    {
        $p    = $this->request->getPost();
        $pay  = $this->pay();
        $u    = (int) ($p['user_id'] ?? 0);
        $s    = $pay->staff([$u])[$u] ?? null;
        $type = $this->db->table('leave_types')->where(['id' => (int) ($p['type_id'] ?? 0), 'school_id' => $this->school['id']])->get()->getRowArray();
        $from = $this->day($p['from_date'] ?? '');
        $to   = $this->day($p['to_date'] ?? '') ?? $from;
        if (! $s || ! $type) {
            return $this->err('Choose the staff member and leave type.');
        }
        if (! $from || $to < $from) {
            return $this->err('Check the from and to dates.');
        }
        if ((strtotime($to) - strtotime($from)) / 86400 > 180) {
            return $this->err('One entry can cover at most 180 days.');
        }
        $half = ! empty($p['half_day']) && $from === $to;
        $days = $pay->leaveDays($from, $to, $half);
        if ($days <= 0) {
            return $this->err('Those dates are Sundays or school holidays – no leave days to count.');
        }
        $clash = $this->db->table('staff_leaves')->where(['school_id' => $this->school['id'], 'user_id' => $u, 'status' => 'approved'])->where('from_date <=', $to)->where('to_date >=', $from)->get()->getRowArray();
        if ($clash) {
            return $this->err($s['name'] . ' already has leave from ' . date('d-m-Y', strtotime($clash['from_date'])) . ' to ' . date('d-m-Y', strtotime($clash['to_date'])) . '.');
        }
        if ($type['paid']) {
            $b = $pay->leaveBalances([$u])[$u][(int) $type['id']] ?? ['balance' => 0];
            if ($days > $b['balance'] && empty($p['allow_over'])) {
                return $this->json(['error' => $s['name'] . ' has only ' . (float) $b['balance'] . ' day(s) of ' . $type['code'] . ' left; this is ' . $days . '. Enter the extra days as Leave Without Pay, or tick "Allow beyond balance".', 'over' => true]);
            }
        }
        $this->db->transStart();
        $this->db->table('staff_leaves')->insert(['school_id' => $this->school['id'], 'session_id' => $pay->session, 'user_id' => $u, 'type_id' => $type['id'], 'from_date' => $from, 'to_date' => $to,
            'half_day' => $half ? 1 : 0, 'days' => $days, 'reason' => mb_substr(trim((string) ($p['reason'] ?? '')), 0, 255) ?: null, 'created_by' => $this->me['id']]);
        // days already marked in staff attendance become leave days
        $this->db->query('UPDATE staff_attendance SET status = ?, leave_type_id = ? WHERE school_id = ? AND user_id = ? AND date BETWEEN ? AND ?', [$half ? 'HD' : 'L', $type['id'], $this->school['id'], $u, $from, $to]);
        // the timetable's Leave & Substitutes sees the teacher away (whole days)
        if (! $half) {
            for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                $this->db->query('INSERT IGNORE INTO tt_leaves (school_id, user_id, date, periods, reason, created_by) VALUES (?, ?, ?, NULL, ?, ?)', [$this->school['id'], $u, $d, 'Leave: ' . $type['code'], $this->me['id']]);
            }
        }
        $this->db->transComplete();

        $this->refreshDrafts($u, $from, $to);

        return $this->ok('Leave entered: ' . $s['name'] . ' · ' . $type['code'] . ' · ' . $days . ' day(s) from ' . date('d-m-Y', strtotime($from)));
    }

    public function cancelLeave(string $slug, string $id)
    {
        $l = $this->db->table('staff_leaves l')->select('l.*, u.name, t.code')->join('users u', 'u.id = l.user_id')->join('leave_types t', 't.id = l.type_id')
            ->where(['l.id' => (int) $id, 'l.school_id' => $this->school['id'], 'l.status' => 'approved'])->get()->getRowArray();
        if (! $l) {
            return $this->err('Leave not found.');
        }
        $this->db->transStart();
        $this->db->table('staff_leaves')->where('id', $l['id'])->update(['status' => 'cancelled', 'cancelled_by' => $this->me['id'], 'cancelled_at' => date('Y-m-d H:i:s')]);
        $this->db->query('DELETE FROM tt_leaves WHERE school_id = ? AND user_id = ? AND date BETWEEN ? AND ? AND reason LIKE "Leave: %"', [$this->school['id'], $l['user_id'], $l['from_date'], $l['to_date']]);
        // attendance marks that came from this leave are cleared (the day can be marked again)
        $this->db->query('DELETE FROM staff_attendance WHERE school_id = ? AND user_id = ? AND date BETWEEN ? AND ? AND status IN ("L", "HD") AND leave_type_id = ? AND in_time IS NULL', [$this->school['id'], $l['user_id'], $l['from_date'], $l['to_date'], $l['type_id']]);
        $this->db->transComplete();
        $this->refreshDrafts((int) $l['user_id'], $l['from_date'], $l['to_date']);

        return $this->ok('Leave cancelled: ' . $l['name'] . ' · ' . $l['code'] . ' from ' . date('d-m-Y', strtotime($l['from_date'])));
    }

    /** Draft salaries of the months a leave touches follow it */
    private function refreshDrafts(int $u, string $from, string $to): void
    {
        foreach ($this->db->table('payroll')->select('id')->where(['school_id' => $this->school['id'], 'user_id' => $u, 'status' => 'draft'])->where('month >=', date('Y-m-01', strtotime($from)))->where('month <=', $to)->get()->getResultArray() as $r) {
            $this->pay()->recalc((int) $r['id']);
        }
    }

    /* -------------------------------------------------- monthly leave rule */

    public function rules(string $slug)
    {
        return $this->json(['rows' => array_values($this->pay()->leaveRules())]);
    }

    public function saveRule(string $slug)
    {
        $p    = $this->request->getPost();
        $des  = mb_substr(trim((string) ($p['designation'] ?? '')), 0, 60);
        $rw   = in_array($p['reward'] ?? '', ['none', 'day', 'fixed'], true) ? $p['reward'] : 'none';
        $data = ['school_id' => $this->school['id'], 'designation' => $des, 'free_days' => round(max(0, min(31, (float) ($p['free_days'] ?? 0))), 1), 'reward' => $rw,
            'reward_amount' => $rw === 'fixed' ? $this->money($p['reward_amount'] ?? 0) : 0, 'reward_name' => mb_substr(trim((string) ($p['reward_name'] ?? '')), 0, 60) ?: 'Leave compensation', 'active' => ($p['active'] ?? '1') === '1' ? 1 : 0];
        if ($rw === 'fixed' && $data['reward_amount'] <= 0) {
            return $this->err('Enter the fixed amount for a month with no leave.');
        }
        $id = (int) ($p['id'] ?? 0);
        if ($this->db->table('leave_rules')->where(['school_id' => $this->school['id'], 'designation' => $des])->where('id <>', $id)->countAllResults()) {
            return $this->err('There is already a rule for ' . ($des ?: 'all staff') . '. Edit that one.');
        }
        $id ? $this->db->table('leave_rules')->where(['id' => $id, 'school_id' => $this->school['id']])->update($data) : $this->db->table('leave_rules')->insert($data);
        $this->recalcDrafts();

        return $this->ok('Monthly leave rule saved for ' . ($des ?: 'all staff') . ': ' . $data['free_days'] . ' free day(s) a month' . ($rw === 'day' ? ', one day’s salary if no leave' : ($rw === 'fixed' ? ', ₹' . $data['reward_amount'] . ' if no leave' : '')));
    }

    public function deleteRule(string $slug)
    {
        $this->db->table('leave_rules')->where(['id' => (int) $this->request->getPost('id'), 'school_id' => $this->school['id']])->delete();
        $this->recalcDrafts();

        return $this->ok('Monthly leave rule removed');
    }

    /** All draft salaries follow a rule change */
    private function recalcDrafts(): void
    {
        foreach ($this->db->table('payroll')->select('id')->where(['school_id' => $this->school['id'], 'status' => 'draft'])->get()->getResultArray() as $r) {
            $this->pay()->recalc((int) $r['id']);
        }
    }

    public function saveType(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $name = trim((string) ($p['name'] ?? ''));
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($p['code'] ?? '')));
        if ($name === '' || $code === '') {
            return $this->err('Enter the name and a short code (e.g. CL).');
        }
        $data = ['name' => mb_substr($name, 0, 50), 'code' => substr($code, 0, 8), 'paid' => ($p['paid'] ?? '1') === '1' ? 1 : 0, 'days' => round((float) ($p['days'] ?? 0), 1),
            'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($p['color'] ?? '')) ? $p['color'] : '#2563EB', 'active' => ($p['active'] ?? '1') === '1' ? 1 : 0];
        if ($id) {
            $this->db->table('leave_types')->where(['id' => $id, 'school_id' => $this->school['id']])->update($data);
        } else {
            $this->db->table('leave_types')->insert($data + ['school_id' => $this->school['id'], 'sort' => 99]);
        }

        return $this->ok('Leave type saved: ' . $data['name']);
    }

    /** Leave master: days a session for a type, for everyone / a designation / one person */
    public function quota(string $slug)
    {
        $rows = $this->db->query('SELECT q.*, u.name FROM leave_quota q LEFT JOIN users u ON u.id = q.user_id WHERE q.school_id = ? AND q.session_id = ?', [$this->school['id'], $this->pay()->session])->getResultArray();

        return $this->json(['rows' => $rows]);
    }

    public function saveQuota(string $slug)
    {
        $p    = $this->request->getPost();
        $type = (int) ($p['type_id'] ?? 0);
        if (! $this->db->table('leave_types')->where(['id' => $type, 'school_id' => $this->school['id']])->countAllResults()) {
            return $this->err('Choose the leave type.');
        }
        $key = ['school_id' => $this->school['id'], 'session_id' => $this->pay()->session, 'type_id' => $type, 'designation' => mb_substr(trim((string) ($p['designation'] ?? '')), 0, 60), 'user_id' => (int) ($p['user_id'] ?? 0)];
        $this->db->table('leave_quota')->where($key)->delete();
        if (($p['days'] ?? '') !== '') {
            $this->db->table('leave_quota')->insert($key + ['days' => round(max(0, (float) $p['days']), 1)]);
        }

        return $this->ok('Leave master saved');
    }

    /* ============================================================ heads, settings */

    public function heads(string $slug)
    {
        return $this->page('hr_heads', 'Salary Heads', 'hr-heads', ['heads' => $this->pay()->heads(false)]);
    }

    public function saveHead(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $name = trim((string) ($p['name'] ?? ''));
        if ($name === '') {
            return $this->err('Enter the head name.');
        }
        $type = ($p['type'] ?? '') === 'deduction' ? 'deduction' : 'earning';
        $calc = in_array($p['calc'] ?? '', ['fixed', 'pct_basic', 'pct_gross'], true) ? $p['calc'] : 'fixed';
        $num  = static fn ($v) => $v === '' || $v === null ? null : round(max(0, (float) $v), 2);
        $data = ['name' => mb_substr($name, 0, 60), 'short_name' => mb_substr(strtoupper(trim((string) ($p['short_name'] ?? ''))) ?: strtoupper(mb_substr($name, 0, 6)), 0, 12), 'type' => $type, 'calc' => $calc,
            'pct' => $calc === 'fixed' ? 0 : (float) ($num($p['pct'] ?? 0) ?? 0), 'cap' => $calc === 'fixed' ? null : $num($p['cap'] ?? ''), 'upto' => $calc === 'fixed' ? null : $num($p['upto'] ?? ''),
            'is_basic' => $type === 'earning' && $calc === 'fixed' && ! empty($p['is_basic']) ? 1 : 0, 'prorate' => ! empty($p['prorate']) ? 1 : 0, 'epf_wage' => $type === 'earning' && ! empty($p['epf_wage']) ? 1 : 0,
            'active' => ($p['active'] ?? '1') === '1' ? 1 : 0];
        $this->db->transStart();
        $data['is_basic'] && $this->db->table('pay_heads')->where('school_id', $this->school['id'])->update(['is_basic' => 0]);
        if ($id) {
            $this->db->table('pay_heads')->where(['id' => $id, 'school_id' => $this->school['id']])->update($data);
        } else {
            $this->db->table('pay_heads')->insert($data + ['school_id' => $this->school['id'], 'sort' => 50]);
        }
        $this->db->transComplete();

        return $this->ok('Salary head saved: ' . $data['name']);
    }

    public function moveHead(string $slug)
    {
        $h = $this->db->table('pay_heads')->where(['id' => (int) $this->request->getPost('id'), 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $h) {
            return $this->err('Head not found.');
        }
        $ids = array_map('intval', array_column($this->db->table('pay_heads')->select('id')->where(['school_id' => $this->school['id'], 'type' => $h['type']])->orderBy('sort, id')->get()->getResultArray(), 'id'));
        $i   = array_search((int) $h['id'], $ids, true);
        $j   = $this->request->getPost('dir') === 'up' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < count($ids)) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $k => $x) {
                $this->db->table('pay_heads')->where('id', $x)->update(['sort' => $k]);
            }
        }

        return $this->json(['ok' => true]);
    }

    public function saveSettings(string $slug)
    {
        $p = $this->request->getPost();
        $this->pay()->saveSettings(['day_basis' => ($p['day_basis'] ?? '') === '30' ? '30' : 'calendar', 'skip_sundays' => ! empty($p['skip_sundays']) ? 1 : 0,
            'voucher_prefix' => substr(preg_replace('/[^A-Za-z0-9-]/', '', (string) ($p['voucher_prefix'] ?? 'SAL')), 0, 10) ?: 'SAL', 'school_bank' => mb_substr(trim((string) ($p['school_bank'] ?? '')), 0, 80),
            'debit_account' => preg_replace('/[^0-9A-Za-z]/', '', (string) ($p['debit_account'] ?? '')), 'debit_ifsc' => strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) ($p['debit_ifsc'] ?? ''))),
            'default_mode' => in_array($p['default_mode'] ?? '', \App\Libraries\Payroll::MODES, true) ? $p['default_mode'] : 'Bank']);

        return $this->ok('Payroll settings saved');
    }

    /* ============================================================== structures */

    public function structure(string $slug)
    {
        return $this->page('hr_structure', 'Salary Structure', 'hr-structure', ['heads' => $this->pay()->heads()]);
    }

    /** Every staff member with the structure in force for a month and its full-month totals */
    public function structureData(string $slug)
    {
        $pay = $this->pay();
        $m   = $this->monthArg();
        $st  = $m ? $pay->structures($m['start']) : [];
        $cnt = array_column($this->db->query('SELECT user_id, COUNT(*) n FROM pay_structures WHERE school_id = ? GROUP BY user_id', [$this->school['id']])->getResultArray(), 'n', 'user_id');
        $out = [];
        foreach ($pay->staff() as $u => $s) {
            $x = $st[$u] ?? null;
            $c = $x && $m ? $pay->calc($s + ['doj' => null, 'relieving_date' => null], $x, $m, ['lwp' => 0], 0, []) : null;
            $out[] = ['id' => (int) $u, 'name' => $s['name'], 'code' => $s['employee_code'], 'designation' => $s['designation'], 'department' => $s['department'], 'category' => $s['staff_category'],
                'structure' => $x, 'gross' => $c['gross'] ?? null, 'deductions' => $c['deductions'] ?? null, 'net' => $c['net'] ?? null, 'versions' => (int) ($cnt[$u] ?? 0),
                'bank' => (bool) ($s['bank_account'] && $s['ifsc']), 'uan' => $s['uan']];
        }

        return $this->json(['rows' => $out, 'month' => $m]);
    }

    public function history(string $slug)
    {
        $u    = (int) $this->request->getGet('user');
        $rows = $this->db->table('pay_structures s')->select('s.*, c.name created_name')->join('users c', 'c.id = s.created_by', 'left')->where(['s.school_id' => $this->school['id'], 's.user_id' => $u])->orderBy('s.from_month', 'DESC')->get()->getResultArray();
        $lines = [];
        if ($rows) {
            foreach ($this->db->table('pay_structure_lines')->whereIn('structure_id', array_column($rows, 'id'))->get()->getResultArray() as $l) {
                $lines[(int) $l['structure_id']][(int) $l['head_id']] = (float) $l['value'];
            }
        }

        return $this->json(['rows' => array_map(static fn ($r) => ['id' => (int) $r['id'], 'from_month' => $r['from_month'], 'note' => $r['note'], 'created_name' => $r['created_name'], 'created_at' => $r['created_at'], 'lines' => $lines[(int) $r['id']] ?? []], $rows)]);
    }

    /** Save a structure from a month, for one or several staff */
    public function saveStructure(string $slug)
    {
        $p     = $this->request->getPost();
        $users = $this->ids('users');
        $pay   = $this->pay();
        $staff = $pay->staff($users);
        if (! $staff) {
            return $this->err('Choose the staff member(s).');
        }
        if (! preg_match('/^\d{4}-\d{2}$/', (string) ($p['from_month'] ?? ''))) {
            return $this->err('Choose the month it applies from.');
        }
        $from  = $p['from_month'] . '-01';
        $heads = array_column($pay->heads(), null, 'id');
        $vals  = [];
        foreach ((array) ($p['lines'] ?? []) as $h => $v) {
            if (isset($heads[(int) $h]) && $v !== '' && (float) $v > 0) {
                $vals[(int) $h] = round((float) $v, 2);
            }
        }
        $basic = array_values(array_filter($heads, static fn ($h) => $h['is_basic']))[0] ?? null;
        if (! $vals || ($basic && empty($vals[$basic['id']]))) {
            return $this->err('Enter at least the ' . ($basic['name'] ?? 'salary') . ' amount.');
        }
        $locked = $this->db->table('payroll')->where('school_id', $this->school['id'])->whereIn('user_id', array_keys($staff))->where('month >=', $from)->where('status <>', 'draft')->countAllResults();
        $this->db->transStart();
        foreach ($staff as $u => $s) {
            $old = $this->db->table('pay_structures')->where(['user_id' => $u, 'from_month' => $from])->get()->getRow();
            if ($old) {
                $sid = (int) $old->id;
                $this->db->table('pay_structures')->where('id', $sid)->update(['note' => mb_substr(trim((string) ($p['note'] ?? '')), 0, 255) ?: null]);
                $this->db->table('pay_structure_lines')->where('structure_id', $sid)->delete();
            } else {
                $this->db->table('pay_structures')->insert(['school_id' => $this->school['id'], 'user_id' => $u, 'from_month' => $from, 'note' => mb_substr(trim((string) ($p['note'] ?? '')), 0, 255) ?: null, 'created_by' => $this->me['id']]);
                $sid = (int) $this->db->insertID();
            }
            foreach ($vals as $h => $v) {
                $this->db->table('pay_structure_lines')->insert(['structure_id' => $sid, 'head_id' => $h, 'value' => $v]);
            }
        }
        $this->db->transComplete();
        // refresh draft salaries from that month on
        foreach ($this->db->table('payroll')->select('id')->where(['school_id' => $this->school['id'], 'status' => 'draft'])->whereIn('user_id', array_keys($staff))->where('month >=', $from)->get()->getResultArray() as $r) {
            $pay->recalc((int) $r['id']);
        }
        $names = array_column($staff, 'name');

        return $this->ok('Salary structure saved from ' . date('M Y', strtotime($from)) . ': ' . (count($names) > 3 ? count($names) . ' staff' : implode(', ', $names)), ['locked' => $locked]);
    }

    public function deleteStructure(string $slug)
    {
        $s = $this->db->table('pay_structures s')->select('s.*, u.name')->join('users u', 'u.id = s.user_id')->where(['s.id' => (int) $this->request->getPost('id'), 's.school_id' => $this->school['id']])->get()->getRowArray();
        if (! $s) {
            return $this->err('Not found.');
        }
        if ($this->db->table('payroll')->where('structure_id', $s['id'])->where('status <>', 'draft')->countAllResults()) {
            return $this->err('Salaries already locked or paid with this structure. Add a new one from a later month instead.');
        }
        $this->db->table('pay_structures')->where('id', $s['id'])->delete();

        return $this->ok('Salary structure removed: ' . $s['name'] . ' from ' . date('M Y', strtotime($s['from_month'])));
    }
}
