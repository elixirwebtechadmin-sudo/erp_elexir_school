<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * HR & Payroll engine: salary months (the school's session months), heads, structures, leave, loans / advances,
 * and the monthly salary of each staff member.
 *
 * Salary for a month:
 *   unpaid days = leave-without-pay days in the month + days before joining / after leaving (or the number typed in Salary Edit)
 *   earned = full amount × paid days ÷ days in month (for heads that are cut for unpaid days)
 *   % of basic deductions (PF) are worked out on the earned EPF wages (heads marked "EPF wage", else basic), capped;
 *   % of gross deductions (ESI) only while gross ≤ "up to"; loan / advance instalments come last (never more than the balance).
 */
class Payroll
{
    public const DEFAULTS = ['day_basis' => 'calendar', 'skip_sundays' => 1, 'voucher_prefix' => 'SAL', 'school_bank' => '', 'debit_account' => '', 'debit_ifsc' => '', 'default_mode' => 'Bank',
        // staff self check-in: on / off, campus point, radius (metres), check-in window and "late after"
        'att_self' => 0, 'att_lat' => '', 'att_lng' => '', 'att_radius' => 150, 'att_from' => '06:00', 'att_to' => '11:00', 'att_late' => '08:00', 'att_out' => 1];

    public const MODES = ['Bank', 'Cash', 'Cheque', 'UPI'];

    private array $cache = [];

    public function __construct(public BaseConnection $db, public int $school, public int $session)
    {
    }

    /* ================================================================ setup */

    public function settings(): array
    {
        if (isset($this->cache['settings'])) {
            return $this->cache['settings'];
        }
        $r = $this->db->table('pay_settings')->where('school_id', $this->school)->get()->getRow();

        return $this->cache['settings'] = array_merge(self::DEFAULTS, $r ? (array) json_decode($r->settings, true) : []);
    }

    public function saveSettings(array $s): void
    {
        $s = array_intersect_key($s, self::DEFAULTS) + $this->settings();
        $this->db->query('INSERT INTO pay_settings (school_id, settings) VALUES (?, ?) ON DUPLICATE KEY UPDATE settings = VALUES(settings)', [$this->school, json_encode($s)]);
        unset($this->cache['settings']);
    }

    /** First visit: the usual heads and leave types */
    public function seed(): void
    {
        if (! $this->db->table('pay_heads')->where('school_id', $this->school)->countAllResults()) {
            $rows = [
                ['Basic Pay', 'BASIC', 'earning', 'fixed', 0, null, null, 1, 1, 1],
                ['Dearness Allowance', 'DA', 'earning', 'pct_basic', 0, null, null, 0, 1, 1],
                ['House Rent Allowance', 'HRA', 'earning', 'fixed', 0, null, null, 0, 1, 0],
                ['Conveyance', 'CONV', 'earning', 'fixed', 0, null, null, 0, 1, 0],
                ['Special Allowance', 'SPL', 'earning', 'fixed', 0, null, null, 0, 1, 0],
                ['Provident Fund', 'PF', 'deduction', 'pct_basic', 12, 15000, null, 0, 0, 0],
                ['ESI', 'ESI', 'deduction', 'pct_gross', 0.75, null, 21000, 0, 0, 0],
                ['Professional Tax', 'PT', 'deduction', 'fixed', 0, null, null, 0, 0, 0],
                ['Income Tax (TDS)', 'TDS', 'deduction', 'fixed', 0, null, null, 0, 0, 0],
            ];
            foreach ($rows as $i => $r) {
                $this->db->table('pay_heads')->insert(['school_id' => $this->school, 'name' => $r[0], 'short_name' => $r[1], 'type' => $r[2], 'calc' => $r[3], 'pct' => $r[4], 'cap' => $r[5], 'upto' => $r[6],
                    'is_basic' => $r[7], 'prorate' => $r[8], 'epf_wage' => $r[9], 'sort' => $i]);
            }
        }
        if (! $this->db->table('leave_types')->where('school_id', $this->school)->countAllResults()) {
            foreach ([['Casual Leave', 'CL', 1, 12, '#2563EB'], ['Sick Leave', 'SL', 1, 10, '#0E7C66'], ['Earned Leave', 'EL', 1, 0, '#7C3AED'], ['Leave Without Pay', 'LWP', 0, 0, '#DC2626']] as $i => $t) {
                $this->db->table('leave_types')->insert(['school_id' => $this->school, 'name' => $t[0], 'code' => $t[1], 'paid' => $t[2], 'days' => $t[3], 'color' => $t[4], 'sort' => $i]);
            }
        }
    }

    public function heads(bool $active = true): array
    {
        $b = $this->db->table('pay_heads')->where('school_id', $this->school);
        $active && $b->where('active', 1);

        return array_map(static function ($h) {
            foreach (['id', 'sort', 'is_basic', 'prorate', 'epf_wage', 'active'] as $k) {
                $h[$k] = (int) $h[$k];
            }
            $h['pct'] = (float) $h['pct'];
            $h['cap'] = $h['cap'] === null ? null : (float) $h['cap'];
            $h['upto'] = $h['upto'] === null ? null : (float) $h['upto'];

            return $h;
        }, $b->orderBy("type = 'deduction', sort, id", '', false)->get()->getResultArray());
    }

    public function leaveTypes(bool $active = true): array
    {
        $b = $this->db->table('leave_types')->where('school_id', $this->school);
        $active && $b->where('active', 1);

        return array_map(static fn ($t) => ['id' => (int) $t['id'], 'name' => $t['name'], 'code' => $t['code'], 'paid' => (int) $t['paid'], 'days' => (float) $t['days'], 'doc_from' => (int) ($t['doc_from_days'] ?? 0), 'color' => $t['color'], 'active' => (int) $t['active'], 'sort' => (int) $t['sort']],
            $b->orderBy('sort, id')->get()->getResultArray());
    }

    /* ================================================================ months */

    /** Salary months = the session's months (Fee Months order), else 12 months from the session's start month */
    public function months(): array
    {
        if (isset($this->cache['months'])) {
            return $this->cache['months'];
        }
        $rows = $this->db->table('session_months')->select('month_no, year')->where(['school_id' => $this->school, 'session_id' => $this->session])->orderBy('position')->get()->getResultArray();
        if (! $rows) {
            $y  = (int) ($this->db->table('academic_sessions')->select('start_year')->where('id', $this->session)->get()->getRow()->start_year ?? date('Y'));
            $m0 = (int) ($this->db->table('schools')->select('session_start_month')->where('id', $this->school)->get()->getRow()->session_start_month ?? 4) ?: 4;
            for ($i = 0; $i < 12; $i++) {
                $m      = ($m0 - 1 + $i) % 12 + 1;
                $rows[] = ['month_no' => $m, 'year' => $y + intdiv($m0 - 1 + $i, 12)];
            }
        }

        return $this->cache['months'] = array_map(static function ($r) {
            $start = sprintf('%04d-%02d-01', $r['year'], $r['month_no']);

            return ['key' => substr($start, 0, 7), 'start' => $start, 'end' => date('Y-m-t', strtotime($start)), 'label' => date('M Y', strtotime($start))];
        }, $rows);
    }

    public function month(?string $key): ?array
    {
        foreach ($this->months() as $m) {
            if ($m['key'] === $key) {
                return $m;
            }
        }

        return null;
    }

    /** The month to open by default: this month if it is a salary month, else the last one before today, else the first */
    public function currentMonth(): ?array
    {
        $ms  = $this->months();
        $now = date('Y-m');
        $out = $ms[0] ?? null;
        foreach ($ms as $m) {
            if ($m['key'] <= $now) {
                $out = $m;
            }
        }

        return $out;
    }

    /* ================================================================ staff */

    /** Staff: active, or left on / after $from (for their last salary) */
    public function staff(?array $ids = null, ?string $from = null): array
    {
        $b = $this->db->table('users u')->select('u.id, u.name, u.status, sp.employee_code, sp.designation, sp.department, sp.staff_category, sp.bank_name, sp.bank_account, sp.ifsc, sp.pan, sp.uan, sp.doj, sp.relieving_date, sp.payment_mode')
            ->join('roles r', 'r.id = u.role_id')->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->where('u.school_id', $this->school)->whereIn('r.role_key', ['school_admin', 'teacher']);
        if ($from) {
            $b->groupStart()->where('u.status', 'Active')->orWhere('sp.relieving_date >=', $from)->groupEnd();
        } else {
            $b->where('u.status', 'Active');
        }
        $ids !== null && $b->whereIn('u.id', $ids ?: [0]);

        return array_column($b->orderBy('u.name')->get()->getResultArray(), null, 'id');
    }

    /* ================================================================ structures */

    /** user => structure {id, from_month, lines: head => value} in force for a month */
    public function structures(string $monthStart, ?array $users = null): array
    {
        $in  = $users !== null ? ' AND s.user_id IN (' . implode(',', array_map('intval', $users ?: [0])) . ')' : '';
        $ids = $this->db->query("SELECT s.id, s.user_id, s.from_month, s.note FROM pay_structures s JOIN (SELECT user_id, MAX(from_month) fm FROM pay_structures WHERE school_id = ? AND from_month <= ? GROUP BY user_id) x
            ON x.user_id = s.user_id AND x.fm = s.from_month WHERE s.school_id = ?$in", [$this->school, $monthStart, $this->school])->getResultArray();
        $out = [];
        foreach ($ids as $s) {
            $out[(int) $s['user_id']] = ['id' => (int) $s['id'], 'from_month' => $s['from_month'], 'note' => $s['note'], 'lines' => []];
        }
        if ($out) {
            $map = [];
            foreach ($out as $u => $st) {
                $map[$st['id']] = $u;
            }
            foreach ($this->db->table('pay_structure_lines')->whereIn('structure_id', array_keys($map))->get()->getResultArray() as $l) {
                $out[$map[(int) $l['structure_id']]]['lines'][(int) $l['head_id']] = (float) $l['value'];
            }
        }

        return $out;
    }

    /* ================================================================ leave */

    /** Dates that are school holidays (whole school or staff) between two dates */
    public function holidays(string $from, string $to): array
    {
        $key = "$from|$to";
        if (isset($this->cache['hol'][$key])) {
            return $this->cache['hol'][$key];
        }
        $out = [];
        foreach ($this->db->query('SELECT from_date, to_date FROM school_events WHERE school_id = ? AND type = "Holiday" AND audience IN ("Everyone", "Staff") AND from_date <= ? AND to_date >= ?', [$this->school, $to, $from])->getResultArray() as $h) {
            for ($d = max($from, $h['from_date']); $d <= min($to, $h['to_date']); $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                $out[$d] = true;
            }
        }

        return $this->cache['hol'][$key] = $out;
    }

    /** Leave days between two dates (Sundays and holidays not counted, if set so); a half day counts 0.5 */
    public function leaveDays(string $from, string $to, bool $half = false, ?string $clipFrom = null, ?string $clipTo = null): float
    {
        $a = max($from, $clipFrom ?? $from);
        $b = min($to, $clipTo ?? $to);
        if ($a > $b) {
            return 0;
        }
        $skip = (bool) $this->settings()['skip_sundays'];
        $hol  = $this->holidays($a, $b);
        $n    = 0;
        for ($d = $a; $d <= $b; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            if (($skip && date('N', strtotime($d)) === '7') || isset($hol[$d])) {
                continue;
            }
            $n++;
        }

        return $half && $from === $to ? min($n, 0.5) : (float) $n;
    }

    /** user => unpaid leave days inside a month */
    public function unpaidLeave(array $m, ?array $users = null, bool $all = false): array
    {
        $b = $this->db->table('staff_leaves l')->select('l.user_id, l.from_date, l.to_date, l.half_day')->join('leave_types t', 't.id = l.type_id')
            ->where(['l.school_id' => $this->school, 'l.status' => 'approved'])->where('l.from_date <=', $m['end'])->where('l.to_date >=', $m['start']);
        $all || $b->where('t.paid', 0);
        $users !== null && $b->whereIn('l.user_id', $users ?: [0]);
        $out = [];
        foreach ($b->get()->getResultArray() as $l) {
            $out[(int) $l['user_id']] = ($out[(int) $l['user_id']] ?? 0) + $this->leaveDays($l['from_date'], $l['to_date'], (bool) $l['half_day'], $m['start'], $m['end']);
        }

        return $out;
    }

    /**
     * user => [leave (unpaid-type leave), all_leave, absent (A in staff attendance), half (HD), taken, auto (unpaid days), fixed (typed for the month, or null), rule, reward]
     * Without a monthly leave rule: unpaid = unpaid-type leave + absent + half days ÷ 2.
     * With a rule: taken = all leave + absent + half days ÷ 2; unpaid = taken − free days a month; no leave at all → reward.
     */
    public function unpaid(array $m, array $users): array
    {
        $lv    = $this->unpaidLeave($m, $users);
        $all   = $this->unpaidLeave($m, $users, true);
        $rules = $this->leaveRules(true);
        $des   = array_map(static fn ($s) => (string) $s['designation'], $this->staff($users, $m['start']) + $this->staff($users));
        $att   = [];
        foreach ($this->db->table('staff_attendance')->select("user_id, SUM(status = 'A') a, SUM(status = 'HD' AND leave_type_id IS NULL) h", false)->where('school_id', $this->school)->where('date >=', $m['start'])->where('date <=', $m['end'])
            ->whereIn('user_id', $users ?: [0])->groupBy('user_id')->get()->getResultArray() as $r) {
            $att[(int) $r['user_id']] = [(int) $r['a'], (int) $r['h']];
        }
        $fix = array_column($this->db->table('staff_month_unpaid')->where(['school_id' => $this->school, 'month' => $m['start']])->whereIn('user_id', $users ?: [0])->get()->getResultArray(), null, 'user_id');
        $out = [];
        foreach ($users as $u) {
            [$a, $h] = $att[$u] ?? [0, 0];
            $l       = $lv[$u] ?? 0;
            $rule    = $rules[$des[$u] ?? ''] ?? $rules[''] ?? null;
            $taken   = ($all[$u] ?? 0) + $a + $h / 2;
            $auto    = $rule ? max(0, $taken - $rule['free_days']) : $l + $a + $h / 2;
            $out[$u] = ['leave' => $l, 'all_leave' => $all[$u] ?? 0, 'absent' => $a, 'half' => $h, 'taken' => $taken, 'auto' => $auto, 'fixed' => isset($fix[$u]) ? (float) $fix[$u]['days'] : null,
                'note' => $fix[$u]['note'] ?? null, 'rule' => $rule, 'reward' => $rule && $rule['reward'] !== 'none' && $taken <= 0 ? $rule : null];
        }

        return $out;
    }

    /** designation ('' = all staff) => rule */
    public function leaveRules(bool $active = false): array
    {
        $b = $this->db->table('leave_rules')->where('school_id', $this->school);
        $active && $b->where('active', 1);

        return array_column(array_map(static fn ($r) => ['id' => (int) $r['id'], 'designation' => $r['designation'], 'free_days' => (float) $r['free_days'], 'reward' => $r['reward'], 'reward_amount' => (float) $r['reward_amount'],
            'reward_name' => $r['reward_name'], 'active' => (int) $r['active']], $b->orderBy('designation')->get()->getResultArray()), null, 'designation');
    }

    /** user => type => [quota, taken, balance] for the session */
    public function leaveBalances(?array $users = null): array
    {
        $types = $this->leaveTypes(false);
        $staff = $this->staff($users);
        $q     = [];
        foreach ($this->db->table('leave_quota')->where(['school_id' => $this->school, 'session_id' => $this->session])->get()->getResultArray() as $r) {
            $q[(int) $r['type_id']][(int) $r['user_id'] ? 'u' . $r['user_id'] : 'd' . $r['designation']] = (float) $r['days'];
        }
        $taken = [];
        $b     = $this->db->table('staff_leaves')->select('user_id, type_id, SUM(days) d')->where(['school_id' => $this->school, 'session_id' => $this->session, 'status' => 'approved'])->groupBy('user_id, type_id');
        $users !== null && $b->whereIn('user_id', $users ?: [0]);
        foreach ($b->get()->getResultArray() as $r) {
            $taken[(int) $r['user_id']][(int) $r['type_id']] = (float) $r['d'];
        }
        $out = [];
        foreach ($staff as $u => $s) {
            foreach ($types as $t) {
                $quota = $q[$t['id']]['u' . $u] ?? $q[$t['id']]['d' . ($s['designation'] ?? '')] ?? $q[$t['id']]['d'] ?? $t['days'];
                $tk    = $taken[$u][$t['id']] ?? 0;
                $out[$u][$t['id']] = ['quota' => $quota, 'taken' => $tk, 'balance' => $t['paid'] ? $quota - $tk : null];
            }
        }

        return $out;
    }

    /**
     * An approved leave reaches the rest of the system: staff attendance is marked Leave (half day for a half-day leave)
     * on its working days, the timetable's Leave & Substitutes sees the teacher away (whole days), and draft salaries
     * of those months are worked out again.
     */
    public function leaveEffects(int $leaveId, int $by): void
    {
        $l = $this->db->table('staff_leaves l')->select('l.*, t.code')->join('leave_types t', 't.id = l.type_id')->where(['l.id' => $leaveId, 'l.school_id' => $this->school, 'l.status' => 'approved'])->get()->getRowArray();
        if (! $l) {
            return;
        }
        $skip = (bool) $this->settings()['skip_sundays'];
        $hol  = $this->holidays($l['from_date'], $l['to_date']);
        for ($d = $l['from_date']; $d <= $l['to_date']; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            if (($skip && date('N', strtotime($d)) === '7') || isset($hol[$d])) {
                continue;
            }
            $this->db->query('INSERT INTO staff_attendance (school_id, user_id, date, status, leave_type_id, note, marked_by) VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), leave_type_id = VALUES(leave_type_id), note = VALUES(note), marked_by = VALUES(marked_by)',
                [$this->school, $l['user_id'], $d, $l['half_day'] ? 'HD' : 'L', $l['type_id'], mb_substr('Leave: ' . $l['code'] . ($l['reason'] ? ' – ' . $l['reason'] : ''), 0, 150), $by]);
            if (! $l['half_day']) {
                $this->db->query('INSERT IGNORE INTO tt_leaves (school_id, user_id, date, periods, reason, created_by) VALUES (?, ?, ?, NULL, ?, ?)', [$this->school, $l['user_id'], $d, 'Leave: ' . $l['code'], $by]);
            }
        }
        $this->refreshLeaveMonths((int) $l['user_id'], $l['from_date'], $l['to_date']);
    }

    /** Take a cancelled leave back out of attendance and the substitutes list */
    public function leaveUndo(array $l): void
    {
        $this->db->query('DELETE FROM tt_leaves WHERE school_id = ? AND user_id = ? AND date BETWEEN ? AND ? AND reason LIKE "Leave: %"', [$this->school, $l['user_id'], $l['from_date'], $l['to_date']]);
        $this->db->query('DELETE FROM staff_attendance WHERE school_id = ? AND user_id = ? AND date BETWEEN ? AND ? AND status IN ("L", "HD") AND leave_type_id = ? AND in_time IS NULL', [$this->school, $l['user_id'], $l['from_date'], $l['to_date'], $l['type_id']]);
        $this->refreshLeaveMonths((int) $l['user_id'], $l['from_date'], $l['to_date']);
    }

    private function refreshLeaveMonths(int $u, string $from, string $to): void
    {
        foreach ($this->db->table('payroll')->select('id')->where(['school_id' => $this->school, 'user_id' => $u, 'status' => 'draft'])->where('month >=', date('Y-m-01', strtotime($from)))->where('month <=', $to)->get()->getResultArray() as $r) {
            $this->recalc((int) $r['id']);
        }
    }

    /* ================================================================ loans */

    /** loan => balance (from its transactions) */
    public function loanBalances(?array $loans = null): array
    {
        $b = $this->db->table('loan_txns t')->select("t.loan_id, SUM(CASE WHEN t.kind IN ('given','transfer_in') THEN t.amount ELSE -t.amount END) bal, SUM(CASE WHEN t.kind IN ('salary','repay') THEN t.amount ELSE 0 END) paid", false)
            ->join('staff_loans l', 'l.id = t.loan_id')->where('l.school_id', $this->school)->groupBy('t.loan_id');
        $loans !== null && $b->whereIn('t.loan_id', $loans ?: [0]);

        return array_map(static fn ($r) => ['balance' => round((float) $r['bal'], 2), 'paid' => round((float) $r['paid'], 2)], array_column($b->get()->getResultArray(), null, 'loan_id'));
    }

    /** user => [loan rows with what is due this month] for active loans recovered from salary */
    public function loansDue(array $m, ?array $users = null, ?int $exceptPayroll = null): array
    {
        $b = $this->db->table('staff_loans')->where(['school_id' => $this->school, 'status' => 'active'])->where('start_month <=', $m['start']);
        $users !== null && $b->whereIn('user_id', $users ?: [0]);
        $loans = $b->orderBy('given_on, id')->get()->getResultArray();
        if (! $loans) {
            return [];
        }
        $ids   = array_map('intval', array_column($loans, 'id'));
        $bal   = $this->loanBalances($ids);
        $holds = array_flip(array_map('intval', array_column($this->db->table('loan_holds')->select('loan_id')->whereIn('loan_id', $ids)->where('month', $m['start'])->get()->getResultArray(), 'loan_id')));
        // instalments already in earlier salaries that are not paid yet
        $pend = [];
        foreach ($this->db->query('SELECT pl.loan_id, SUM(pl.amount) a FROM payroll_lines pl JOIN payroll p ON p.id = pl.payroll_id WHERE p.school_id = ? AND p.status <> "paid" AND p.month < ? AND pl.loan_id IN (' . implode(',', $ids) . ')' . ($exceptPayroll ? ' AND p.id <> ' . (int) $exceptPayroll : '') . ' GROUP BY pl.loan_id', [$this->school, $m['start']])->getResultArray() as $r) {
            $pend[(int) $r['loan_id']] = (float) $r['a'];
        }
        $out = [];
        foreach ($loans as $l) {
            $left = max(0, ($bal[(int) $l['id']]['balance'] ?? 0) - ($pend[(int) $l['id']] ?? 0));
            if ($left <= 0) {
                continue;
            }
            $out[(int) $l['user_id']][] = ['id' => (int) $l['id'], 'kind' => $l['kind'], 'loan_no' => $l['loan_no'], 'emi' => (float) $l['emi'], 'left' => $left, 'held' => isset($holds[(int) $l['id']]),
                'due' => isset($holds[(int) $l['id']]) ? 0 : min((float) $l['emi'], $left)];
        }

        return $out;
    }

    public function nextLoanNo(string $kind): string
    {
        $p = $kind === 'advance' ? 'ADV-' : 'LN-';
        $n = (int) ($this->db->query('SELECT MAX(CAST(SUBSTRING(loan_no, ?) AS UNSIGNED)) n FROM staff_loans WHERE school_id = ? AND loan_no LIKE ?', [strlen($p) + 1, $this->school, $p . '%'])->getRow()->n ?? 0);

        return $p . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Close (or reopen) a loan from its balance */
    public function settleStatus(int $loanId): void
    {
        $l = $this->db->table('staff_loans')->where('id', $loanId)->get()->getRow();
        if (! $l || $l->status === 'transferred') {
            return;
        }
        $bal = $this->loanBalances([$loanId])[$loanId]['balance'] ?? 0;
        if ($bal <= 0.004 && $l->status === 'active') {
            $last = $this->db->query('SELECT MAX(date) d FROM loan_txns WHERE loan_id = ?', [$loanId])->getRow()->d ?? date('Y-m-d');
            $this->db->table('staff_loans')->where('id', $loanId)->update(['status' => 'closed', 'closed_on' => $last]);
        } elseif ($bal > 0.004 && $l->status === 'closed') {
            $this->db->table('staff_loans')->where('id', $loanId)->update(['status' => 'active', 'closed_on' => null]);
        }
    }

    /* ================================================================ salary */

    /** user => automatic unpaid days for a month (unpaid leave + not yet joined / already left) */
    public function autoLwp(array $m, array $users): array
    {
        $basis = $this->settings()['day_basis'];
        $days  = $basis === '30' ? 30 : (int) date('t', strtotime($m['start']));
        $un    = $this->unpaid($m, $users);
        $out   = [];
        foreach ($this->staff($users, $m['start']) + $this->staff($users) as $u => $s) {
            $x       = $un[$u] ?? ['auto' => 0, 'fixed' => null];
            $out[$u] = $x['fixed'] !== null ? min($days, $x['fixed']) : min($days, $x['auto'] + min($days, $this->notEmployed($s, $m)));
        }

        return $out;
    }

    /** Days not employed in the month (before joining / after leaving) */
    private function notEmployed(array $s, array $m): int
    {
        $n = 0;
        if (! empty($s['doj']) && $s['doj'] > $m['start']) {
            $n += (int) round((strtotime(min($s['doj'], date('Y-m-d', strtotime($m['end'] . ' +1 day')))) - strtotime($m['start'])) / 86400);
        }
        if (! empty($s['relieving_date']) && $s['relieving_date'] < $m['end']) {
            $n += (int) round((strtotime($m['end']) - strtotime(max($s['relieving_date'], date('Y-m-d', strtotime($m['start'] . ' -1 day'))))) / 86400);
        }

        return $n;
    }

    /**
     * Work out one staff member's salary for a month.
     * $in (edits): lwp (null = automatic), heads [head => amount], other_earn, other_earn_note, other_ded, other_ded_note, loans [loan => amount]
     */
    public function calc(array $s, array $struct, array $m, array $in, float $autoLwp, array $loans, ?float $fixed = null, ?array $reward = null): array
    {
        $basis = $this->settings()['day_basis'];
        $days  = $basis === '30' ? 30 : (int) date('t', strtotime($m['start']));
        $auto  = $fixed !== null ? min($days, $fixed) : min($days, $autoLwp + min($days, $this->notEmployed($s, $m)));
        $lwp   = isset($in['lwp']) && $in['lwp'] !== '' && $in['lwp'] !== null ? max(0, min($days, (float) $in['lwp'])) : $auto;
        $paid  = max(0, $days - $lwp);
        $f     = $days ? $paid / $days : 0;
        $heads = $this->heads();
        $over  = (array) ($in['heads'] ?? []);
        $lines = [];
        $basicFull = $basicEarned = $epfFull = $epfEarned = $grossFull = $gross = 0.0;
        $line = static function ($kind, $h, $name, $full, $amt, $sort) use (&$lines) {
            $lines[] = ['kind' => $kind, 'head_id' => $h, 'loan_id' => null, 'name' => $name, 'full_amount' => round($full, 2), 'amount' => round($amt, 2), 'sort' => $sort];
        };
        $val = static fn ($h) => $struct['lines'][$h['id']] ?? null;
        // earnings: fixed, then % of basic, then % of gross
        foreach (['fixed', 'pct_basic', 'pct_gross'] as $pass) {
            foreach ($heads as $h) {
                if ($h['type'] !== 'earning' || $h['calc'] !== $pass || ! ($v = $val($h))) {
                    continue;
                }
                $full   = $pass === 'fixed' ? $v : ($pass === 'pct_basic' ? $basicFull * $v / 100 : $grossFull * $v / 100);
                $earned = $h['prorate'] ? round($full * $f) : round($full);
                isset($over[$h['id']]) && $over[$h['id']] !== '' && $earned = max(0, (float) $over[$h['id']]);
                if ($h['is_basic']) {
                    $basicFull += $full;
                    $basicEarned += $earned;
                }
                if ($h['epf_wage'] || $h['is_basic']) {
                    $epfFull += $full;
                    $epfEarned += $earned;
                }
                $grossFull += $full;
                $gross += $earned;
                $line('earning', $h['id'], $h['name'], $full, $earned, $h['sort']);
            }
        }
        // monthly leave rule: no leave this month → one day's salary or a fixed amount (Salary Edit can change it)
        if (($reward && $lwp <= 0 && $this->notEmployed($s, $m) === 0) || (isset($in['reward']) && $in['reward'] !== '')) {
            $ra = isset($in['reward']) && $in['reward'] !== '' ? max(0, (float) $in['reward']) : ($reward['reward'] === 'day' ? round($grossFull / max(1, $days)) : round($reward['reward_amount']));
            if ($ra > 0) {
                $gross += $ra;
                $line('earning', null, $reward['reward_name'] ?? 'Leave compensation', $ra, $ra, 890);
            }
        }
        if (($oe = round((float) ($in['other_earn'] ?? 0), 2)) > 0) {
            $gross += $oe;
            $line('earning', null, trim((string) ($in['other_earn_note'] ?? '')) ?: 'Other earning', $oe, $oe, 900);
        }
        $ded = 0.0;
        foreach ($heads as $h) {
            if ($h['type'] !== 'deduction' || ! ($v = $val($h))) {
                continue;
            }
            if ($h['calc'] === 'fixed') {
                $full = $v;
                $amt  = $h['prorate'] ? round($v * $f) : round($v);
            } else {
                $base = $h['calc'] === 'pct_basic' ? ($epfEarned ?: $basicEarned) : $gross;
                $baseFull = $h['calc'] === 'pct_basic' ? ($epfFull ?: $basicFull) : $grossFull;
                if ($h['upto'] !== null && $gross > $h['upto']) {
                    continue;   // e.g. ESI only up to ₹21,000 gross
                }
                if ($h['cap'] !== null) {
                    $base     = min($base, $h['cap']);
                    $baseFull = min($baseFull, $h['cap']);
                }
                $full = $baseFull * $v / 100;
                $amt  = $h['calc'] === 'pct_gross' ? ceil($base * $v / 100) : round($base * $v / 100);
            }
            isset($over[$h['id']]) && $over[$h['id']] !== '' && $amt = max(0, (float) $over[$h['id']]);
            if ($amt <= 0 && ! isset($over[$h['id']])) {
                continue;
            }
            $ded += $amt;
            $line('deduction', $h['id'], $h['name'], $full, $amt, 100 + $h['sort']);
        }
        if (($od = round((float) ($in['other_ded'] ?? 0), 2)) > 0) {
            $ded += $od;
            $line('deduction', null, trim((string) ($in['other_ded_note'] ?? '')) ?: 'Other deduction', $od, $od, 950);
        }
        // loans / advances: never more than what is left, nor more than the pay left
        $rec  = 0.0;
        $room = max(0, $gross - $ded);
        $lov  = (array) ($in['loans'] ?? []);
        foreach ($loans as $l) {
            $a = isset($lov[$l['id']]) && $lov[$l['id']] !== '' ? max(0, (float) $lov[$l['id']]) : $l['due'];
            $a = round(min($a, $l['left'], $room - $rec), 2);
            if ($a <= 0) {
                continue;
            }
            $rec += $a;
            $lines[] = ['kind' => 'recovery', 'head_id' => null, 'loan_id' => $l['id'], 'name' => ($l['kind'] === 'advance' ? 'Advance ' : 'Loan ') . $l['loan_no'], 'full_amount' => $l['emi'], 'amount' => $a, 'sort' => 990];
        }

        return ['month_days' => $days, 'lwp' => $lwp, 'auto_lwp' => $auto, 'paid_days' => $paid, 'gross' => round($gross, 2), 'deductions' => round($ded, 2), 'recoveries' => round($rec, 2),
            'net' => round($gross - $ded - $rec, 2), 'lines' => $lines];
    }

    /** Create / refresh the month's salary rows (drafts only; locked and paid rows stay as they are) */
    public function generate(array $m, ?array $users, int $by): array
    {
        $staff  = $this->staff($users, $m['start']);
        $ids    = array_keys($staff);
        $structs = $this->structures($m['start'], $ids);
        $lwp    = $this->unpaid($m, $ids);
        $loans  = $this->loansDue($m, $ids);
        $rows   = array_column($this->db->table('payroll')->where(['school_id' => $this->school, 'month' => $m['start']])->whereIn('user_id', $ids ?: [0])->get()->getResultArray(), null, 'user_id');
        $out    = ['made' => 0, 'updated' => 0, 'kept' => 0, 'no_structure' => []];
        foreach ($staff as $u => $s) {
            $row = $rows[$u] ?? null;
            if ($row && $row['status'] !== 'draft') {
                $out['kept']++;
                continue;
            }
            if (! isset($structs[$u])) {
                $out['no_structure'][] = $s['name'];
                continue;
            }
            if (! $row && ! empty($s['doj']) && $s['doj'] > $m['end']) {
                continue;   // joins later
            }
            $in = $row ? (array) json_decode((string) $row['inputs'], true) : [];
            $this->save($s, $structs[$u], $m, $in, $lwp[$u]['auto'] ?? 0, $loans[$u] ?? [], $row ? (int) $row['id'] : null, $lwp[$u]['fixed'] ?? null, $lwp[$u]['reward'] ?? null);
            $row ? $out['updated']++ : $out['made']++;
        }

        return $out;
    }

    /** Recalculate one draft row with new edits */
    public function recalc(int $payrollId, ?array $in = null): ?array
    {
        $row = $this->db->table('payroll')->where(['id' => $payrollId, 'school_id' => $this->school])->get()->getRowArray();
        if (! $row || $row['status'] !== 'draft') {
            return null;
        }
        $m = ['key' => substr($row['month'], 0, 7), 'start' => $row['month'], 'end' => date('Y-m-t', strtotime($row['month']))];
        $u = (int) $row['user_id'];
        $s = $this->staff([$u], $m['start'])[$u] ?? $this->staff([$u])[$u] ?? null;
        $st = $this->structures($m['start'], [$u])[$u] ?? null;
        if (! $s || ! $st) {
            return null;
        }
        $in ??= (array) json_decode((string) $row['inputs'], true);

        $un = $this->unpaid($m, [$u])[$u];

        return $this->save($s, $st, $m, $in, $un['auto'], $this->loansDue($m, [$u], $payrollId)[$u] ?? [], $payrollId, $un['fixed'], $un['reward']);
    }

    private function save(array $s, array $st, array $m, array $in, float $lwp, array $loans, ?int $id, ?float $fixed = null, ?array $reward = null): array
    {
        $c    = $this->calc($s, $st, $m, $in, $lwp, $loans, $fixed, $reward);
        $data = ['school_id' => $this->school, 'session_id' => $this->session, 'month' => $m['start'], 'user_id' => (int) $s['id'], 'structure_id' => $st['id'], 'month_days' => $c['month_days'], 'lwp' => $c['lwp'],
            'paid_days' => $c['paid_days'], 'gross' => $c['gross'], 'deductions' => $c['deductions'], 'recoveries' => $c['recoveries'], 'net' => $c['net'], 'inputs' => json_encode((object) $in)];
        $this->db->transStart();
        if ($id) {
            $this->db->table('payroll')->where('id', $id)->update($data);
            $this->db->table('payroll_lines')->where('payroll_id', $id)->delete();
        } else {
            $this->db->table('payroll')->insert($data);
            $id = (int) $this->db->insertID();
        }
        foreach ($c['lines'] as $l) {
            $this->db->table('payroll_lines')->insert($l + ['payroll_id' => $id]);
        }
        $this->db->transComplete();

        return $c + ['id' => $id];
    }

    /** Salary rows of a month with their lines: user => row */
    public function monthRows(string $monthStart, ?array $ids = null): array
    {
        $b = $this->db->table('payroll p')->select('p.*, u.name, sp.employee_code, sp.designation, sp.department, sp.bank_name, sp.bank_account, sp.ifsc, sp.pan, sp.uan, sp.payment_mode')
            ->join('users u', 'u.id = p.user_id')->join('staff_profiles sp', 'sp.user_id = p.user_id', 'left')->where(['p.school_id' => $this->school, 'p.month' => $monthStart]);
        $ids !== null && $b->whereIn('p.id', $ids ?: [0]);
        $rows = $b->orderBy('u.name')->get()->getResultArray();
        if (! $rows) {
            return [];
        }
        $lines = [];
        foreach ($this->db->table('payroll_lines')->whereIn('payroll_id', array_column($rows, 'id'))->orderBy('sort, id')->get()->getResultArray() as $l) {
            $lines[(int) $l['payroll_id']][] = ['kind' => $l['kind'], 'head_id' => $l['head_id'] ? (int) $l['head_id'] : null, 'loan_id' => $l['loan_id'] ? (int) $l['loan_id'] : null, 'name' => $l['name'], 'full' => (float) $l['full_amount'], 'amount' => (float) $l['amount'], 'reward' => (int) $l['sort'] === 890];
        }
        $out = [];
        foreach ($rows as $r) {
            foreach (['id', 'user_id'] as $k) {
                $r[$k] = (int) $r[$k];
            }
            foreach (['month_days', 'lwp', 'paid_days', 'gross', 'deductions', 'recoveries', 'net'] as $k) {
                $r[$k] = (float) $r[$k];
            }
            $r['inputs'] = (array) json_decode((string) $r['inputs'], true);
            $r['lines']  = $lines[$r['id']] ?? [];
            $out[]       = $r;
        }

        return $out;
    }

    public function nextVoucher(string $monthStart): string
    {
        $p = preg_replace('/[^A-Za-z0-9-]/', '', $this->settings()['voucher_prefix']) ?: 'SAL';
        $p = $p . '/' . date('ym', strtotime($monthStart)) . '/';
        $n = (int) ($this->db->query('SELECT MAX(CAST(SUBSTRING_INDEX(voucher_no, "/", -1) AS UNSIGNED)) n FROM payroll WHERE school_id = ? AND voucher_no LIKE ?', [$this->school, $p . '%'])->getRow()->n ?? 0);

        return $p . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Mark rows paid: voucher, loan recoveries recorded */
    public function pay(array $ids, string $date, string $mode, string $ref, int $by): int
    {
        $n = 0;
        foreach ($this->db->table('payroll')->where('school_id', $this->school)->whereIn('id', $ids ?: [0])->whereIn('status', ['draft', 'locked'])->get()->getResultArray() as $r) {
            $this->db->transStart();
            $this->db->table('payroll')->where('id', $r['id'])->update(['status' => 'paid', 'paid_on' => $date, 'pay_mode' => $mode, 'pay_ref' => $ref ?: null, 'voucher_no' => $this->nextVoucher($r['month']), 'paid_by' => $by]);
            foreach ($this->db->table('payroll_lines')->where(['payroll_id' => $r['id'], 'kind' => 'recovery'])->get()->getResultArray() as $l) {
                $this->db->table('loan_txns')->insert(['loan_id' => $l['loan_id'], 'date' => $date, 'kind' => 'salary', 'amount' => $l['amount'], 'month' => $r['month'], 'payroll_id' => $r['id'], 'note' => 'Salary ' . date('M Y', strtotime($r['month'])), 'created_by' => $by]);
                $this->settleStatus((int) $l['loan_id']);
            }
            $this->db->transComplete();
            $n++;
        }

        return $n;
    }

    /** Undo a payment: back to locked, loan recoveries taken back */
    public function unpay(int $id): bool
    {
        $r = $this->db->table('payroll')->where(['id' => $id, 'school_id' => $this->school, 'status' => 'paid'])->get()->getRowArray();
        if (! $r) {
            return false;
        }
        $this->db->transStart();
        $loans = array_map('intval', array_column($this->db->table('loan_txns')->select('loan_id')->where('payroll_id', $id)->get()->getResultArray(), 'loan_id'));
        $this->db->table('loan_txns')->where('payroll_id', $id)->delete();
        foreach ($loans as $l) {
            $this->settleStatus($l);
        }
        $this->db->table('payroll')->where('id', $id)->update(['status' => 'locked', 'paid_on' => null, 'pay_mode' => null, 'pay_ref' => null, 'voucher_no' => null, 'paid_by' => null]);
        $this->db->transComplete();

        return true;
    }
}
