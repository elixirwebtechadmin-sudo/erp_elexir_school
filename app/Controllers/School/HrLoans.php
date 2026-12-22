<?php

namespace App\Controllers\School;

/** Loans and salary advances: give, recover from salary (EMI), repay in cash, hold a month, change EMI, transfer to another staff, close */
class HrLoans extends HrBase
{
    public function index(string $slug)
    {
        return $this->page('hr_loans', 'Loans & Advances', 'hr-loans', ['modes' => \App\Libraries\Payroll::MODES]);
    }

    private function loan(int $id): ?array
    {
        return $this->db->table('staff_loans l')->select('l.*, u.name')->join('users u', 'u.id = l.user_id')->where(['l.id' => $id, 'l.school_id' => $this->school['id']])->get()->getRowArray();
    }

    public function data(string $slug)
    {
        $g = $this->request->getGet();
        $b = $this->db->table('staff_loans l')->select('l.*, u.name, sp.employee_code, sp.designation')->join('users u', 'u.id = l.user_id')->join('staff_profiles sp', 'sp.user_id = l.user_id', 'left')->where('l.school_id', $this->school['id']);
        ! empty($g['kind']) && $b->where('l.kind', $g['kind']);
        ! empty($g['user']) && $b->where('l.user_id', (int) $g['user']);
        ($g['status'] ?? '') !== '' && $b->where('l.status', $g['status']);
        $rows = $b->orderBy('l.status = "active"', 'DESC', false)->orderBy('l.given_on', 'DESC')->get()->getResultArray();
        $bal  = $this->pay()->loanBalances(array_map('intval', array_column($rows, 'id')));
        $m    = $this->pay()->currentMonth();
        $hold = $m ? array_flip(array_map('intval', array_column($this->db->table('loan_holds')->select('loan_id')->where('month', $m['start'])->get()->getResultArray(), 'loan_id'))) : [];
        foreach ($rows as &$r) {
            $r['balance'] = $bal[(int) $r['id']]['balance'] ?? 0;
            $r['paid']    = $bal[(int) $r['id']]['paid'] ?? 0;
            $r['left_emis'] = (float) $r['emi'] > 0 ? (int) ceil($r['balance'] / (float) $r['emi']) : null;
            $r['held_now'] = isset($hold[(int) $r['id']]);
        }
        unset($r);

        return $this->json(['rows' => $rows, 'month' => $m]);
    }

    /** One loan: its ledger, held months and the coming instalments */
    public function show(string $slug, string $id)
    {
        $l = $this->loan((int) $id);
        if (! $l) {
            return $this->err('Not found.');
        }
        $tx    = $this->db->table('loan_txns t')->select('t.*, c.name created_name')->join('users c', 'c.id = t.created_by', 'left')->where('t.loan_id', $l['id'])->orderBy('t.date, t.id')->get()->getResultArray();
        $holds = array_column($this->db->table('loan_holds')->where('loan_id', $l['id'])->orderBy('month')->get()->getResultArray(), 'month');
        $bal   = $this->pay()->loanBalances([(int) $l['id']])[(int) $l['id']] ?? ['balance' => 0, 'paid' => 0];
        // pending in unpaid salaries
        $pend  = $this->db->query('SELECT p.month, pl.amount, p.status FROM payroll_lines pl JOIN payroll p ON p.id = pl.payroll_id WHERE pl.loan_id = ? AND p.status <> "paid" ORDER BY p.month', [$l['id']])->getResultArray();
        // schedule: months from the next one not yet in a salary, while something is left
        $sched = [];
        $left  = $bal['balance'] - array_sum(array_column($pend, 'amount'));
        if ($l['status'] === 'active' && (float) $l['emi'] > 0) {
            $done = array_merge(array_column($pend, 'month'), array_column(array_filter($tx, static fn ($t) => $t['kind'] === 'salary'), 'month'));
            $mon  = max($l['start_month'], date('Y-m-01'));
            for ($i = 0; $i < 120 && $left > 0.004; $i++, $mon = date('Y-m-01', strtotime($mon . ' +1 month'))) {
                if (in_array($mon, $done, true)) {
                    continue;
                }
                $held    = in_array($mon, $holds, true);
                $a       = $held ? 0 : min((float) $l['emi'], $left);
                $left   -= $a;
                $sched[] = ['month' => $mon, 'amount' => round($a, 2), 'held' => $held, 'left' => round(max(0, $left), 2)];
            }
        }
        $links = [];
        foreach (['from_loan_id', 'to_loan_id'] as $k) {
            if ($l[$k]) {
                $x = $this->loan((int) $l[$k]);
                $x && $links[$k] = ['id' => (int) $x['id'], 'loan_no' => $x['loan_no'], 'name' => $x['name']];
            }
        }

        return $this->json(['loan' => $l + $bal, 'txns' => $tx, 'holds' => $holds, 'pending' => $pend, 'schedule' => $sched, 'links' => $links]);
    }

    public function save(string $slug)
    {
        $p    = $this->request->getPost();
        $pay  = $this->pay();
        $u    = (int) ($p['user_id'] ?? 0);
        $s    = $pay->staff([$u])[$u] ?? null;
        $kind = ($p['kind'] ?? '') === 'advance' ? 'advance' : 'loan';
        $amt  = $this->money($p['amount'] ?? 0);
        $emi  = $this->money($p['emi'] ?? 0);
        $date = $this->day($p['given_on'] ?? '', date('Y-m-d'));
        if (! $s) {
            return $this->err('Choose the staff member.');
        }
        if ($amt <= 0) {
            return $this->err('Enter the amount.');
        }
        if ($emi <= 0 || $emi > $amt) {
            return $this->err('Monthly deduction must be more than 0 and not more than the amount.');
        }
        if (! preg_match('/^\d{4}-\d{2}$/', (string) ($p['start_month'] ?? ''))) {
            return $this->err('Choose the salary month to start deducting from.');
        }
        $no = $pay->nextLoanNo($kind);
        $this->db->transStart();
        $this->db->table('staff_loans')->insert(['school_id' => $this->school['id'], 'user_id' => $u, 'kind' => $kind, 'loan_no' => $no, 'amount' => $amt, 'given_on' => $date,
            'pay_mode' => in_array($p['pay_mode'] ?? '', \App\Libraries\Payroll::MODES, true) ? $p['pay_mode'] : 'Cash', 'reference' => mb_substr(trim((string) ($p['reference'] ?? '')), 0, 60) ?: null,
            'emi' => $emi, 'start_month' => $p['start_month'] . '-01', 'purpose' => mb_substr(trim((string) ($p['purpose'] ?? '')), 0, 255) ?: null, 'created_by' => $this->me['id']]);
        $id = (int) $this->db->insertID();
        $this->db->table('loan_txns')->insert(['loan_id' => $id, 'date' => $date, 'kind' => 'given', 'amount' => $amt, 'pay_mode' => $p['pay_mode'] ?? null, 'note' => $kind === 'advance' ? 'Salary advance given' : 'Loan given', 'created_by' => $this->me['id']]);
        $this->db->transComplete();
        $this->refreshDrafts($u);

        return $this->ok(($kind === 'advance' ? 'Advance ' : 'Loan ') . $no . ' given to ' . $s['name'] . ': ₹' . number_format($amt, 2) . ', ₹' . number_format($emi, 2) . ' a month from ' . date('M Y', strtotime($p['start_month'] . '-01')), ['id' => $id]);
    }

    /** Draft salaries pick up loan changes */
    private function refreshDrafts(int $user): void
    {
        foreach ($this->db->table('payroll')->select('id')->where(['school_id' => $this->school['id'], 'user_id' => $user, 'status' => 'draft'])->orderBy('month')->get()->getResultArray() as $r) {
            $this->pay()->recalc((int) $r['id']);
        }
    }

    private function active(string $id): ?array
    {
        $l = $this->loan((int) $id);

        return $l && $l['status'] === 'active' ? $l : null;
    }

    /** Paid back in cash / bank (not from salary) */
    public function repay(string $slug, string $id)
    {
        $l = $this->active($id);
        if (! $l) {
            return $this->err('Only an open loan can be repaid.');
        }
        $bal = $this->pay()->loanBalances([(int) $l['id']])[(int) $l['id']]['balance'] ?? 0;
        $amt = $this->money($this->request->getPost('amount'));
        if ($amt <= 0 || $amt > $bal + 0.004) {
            return $this->err('Enter an amount up to the balance ₹' . number_format($bal, 2) . '.');
        }
        $this->db->table('loan_txns')->insert(['loan_id' => $l['id'], 'date' => $this->day($this->request->getPost('date'), date('Y-m-d')), 'kind' => 'repay', 'amount' => $amt,
            'pay_mode' => $this->request->getPost('pay_mode') ?: 'Cash', 'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: 'Repaid', 'created_by' => $this->me['id']]);
        $this->pay()->settleStatus((int) $l['id']);
        $this->refreshDrafts((int) $l['user_id']);

        return $this->ok($l['loan_no'] . ' (' . $l['name'] . '): ₹' . number_format($amt, 2) . ' repaid');
    }

    /** Skip (or un-skip) the deduction for a salary month */
    public function hold(string $slug, string $id)
    {
        $l = $this->active($id);
        $m = $this->pay()->month((string) $this->request->getPost('month'));
        if (! $l || ! $m) {
            return $this->err('Choose the month.');
        }
        if ($this->db->table('payroll p')->join('payroll_lines pl', 'pl.payroll_id = p.id')->where(['p.school_id' => $this->school['id'], 'p.month' => $m['start'], 'pl.loan_id' => $l['id']])->whereIn('p.status', ['locked', 'paid'])->countAllResults()) {
            return $this->err('The ' . $m['label'] . ' salary is already locked or paid.');
        }
        $on = $this->request->getPost('on') === '1';
        $this->db->table('loan_holds')->where(['loan_id' => $l['id'], 'month' => $m['start']])->delete();
        $on && $this->db->table('loan_holds')->insert(['loan_id' => $l['id'], 'month' => $m['start'], 'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: null, 'created_by' => $this->me['id']]);
        $this->refreshDrafts((int) $l['user_id']);

        return $this->ok($l['loan_no'] . ' (' . $l['name'] . '): ' . ($on ? 'no deduction in ' : 'deduction back on for ') . $m['label']);
    }

    public function emi(string $slug, string $id)
    {
        $l   = $this->active($id);
        $emi = $this->money($this->request->getPost('emi'));
        if (! $l || $emi <= 0) {
            return $this->err('Enter the new monthly deduction.');
        }
        $this->db->table('staff_loans')->where('id', $l['id'])->update(['emi' => $emi]);
        $this->refreshDrafts((int) $l['user_id']);

        return $this->ok($l['loan_no'] . ' (' . $l['name'] . '): monthly deduction ₹' . number_format((float) $l['emi'], 2) . ' → ₹' . number_format($emi, 2));
    }

    /** Move what is left to another staff member (e.g. a guarantor when someone leaves) */
    public function transfer(string $slug, string $id)
    {
        $l   = $this->active($id);
        $pay = $this->pay();
        if (! $l) {
            return $this->err('Only an open loan can be transferred.');
        }
        $to = (int) $this->request->getPost('to_user');
        $s  = $pay->staff([$to])[$to] ?? null;
        if (! $s || $to === (int) $l['user_id']) {
            return $this->err('Choose another staff member.');
        }
        if ($this->db->table('payroll_lines pl')->join('payroll p', 'p.id = pl.payroll_id')->where(['pl.loan_id' => $l['id']])->where('p.status', 'locked')->countAllResults()) {
            return $this->err('A locked salary still has an instalment of this loan. Pay or unlock it first.');
        }
        $bal = $pay->loanBalances([(int) $l['id']])[(int) $l['id']]['balance'] ?? 0;
        if ($bal <= 0) {
            return $this->err('Nothing left to transfer.');
        }
        $emi   = $this->money($this->request->getPost('emi')) ?: min((float) $l['emi'], $bal);
        $start = preg_match('/^\d{4}-\d{2}$/', (string) $this->request->getPost('start_month')) ? $this->request->getPost('start_month') . '-01' : date('Y-m-01');
        $date  = $this->day($this->request->getPost('date'), date('Y-m-d'));
        $note  = mb_substr(trim((string) $this->request->getPost('note')), 0, 200);
        $no    = $pay->nextLoanNo($l['kind']);
        $this->db->transStart();
        $this->db->table('staff_loans')->insert(['school_id' => $this->school['id'], 'user_id' => $to, 'kind' => $l['kind'], 'loan_no' => $no, 'amount' => $bal, 'given_on' => $date, 'pay_mode' => 'Transfer',
            'emi' => min($emi, $bal), 'start_month' => $start, 'purpose' => 'Transferred from ' . $l['name'] . ' (' . $l['loan_no'] . ')' . ($note ? ' · ' . $note : ''), 'from_loan_id' => $l['id'], 'created_by' => $this->me['id']]);
        $new = (int) $this->db->insertID();
        $this->db->table('loan_txns')->insert(['loan_id' => $l['id'], 'date' => $date, 'kind' => 'transfer_out', 'amount' => $bal, 'note' => 'Transferred to ' . $s['name'] . ' (' . $no . ')', 'created_by' => $this->me['id']]);
        $this->db->table('loan_txns')->insert(['loan_id' => $new, 'date' => $date, 'kind' => 'transfer_in', 'amount' => $bal, 'note' => 'From ' . $l['name'] . ' (' . $l['loan_no'] . ')', 'created_by' => $this->me['id']]);
        $this->db->table('staff_loans')->where('id', $l['id'])->update(['status' => 'transferred', 'closed_on' => $date, 'to_loan_id' => $new]);
        $this->db->transComplete();
        $this->refreshDrafts((int) $l['user_id']);
        $this->refreshDrafts($to);

        return $this->ok($l['loan_no'] . ': ₹' . number_format($bal, 2) . ' transferred from ' . $l['name'] . ' to ' . $s['name'] . ' (' . $no . ')');
    }

    /** Close: write off what is left */
    public function close(string $slug, string $id)
    {
        $l = $this->active($id);
        if (! $l) {
            return $this->err('Only an open loan can be closed.');
        }
        $bal  = $this->pay()->loanBalances([(int) $l['id']])[(int) $l['id']]['balance'] ?? 0;
        $date = $this->day($this->request->getPost('date'), date('Y-m-d'));
        $this->db->transStart();
        $bal > 0 && $this->db->table('loan_txns')->insert(['loan_id' => $l['id'], 'date' => $date, 'kind' => 'waive', 'amount' => $bal, 'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: 'Written off', 'created_by' => $this->me['id']]);
        $this->db->table('staff_loans')->where('id', $l['id'])->update(['status' => 'closed', 'closed_on' => $date]);
        $this->db->transComplete();
        $this->refreshDrafts((int) $l['user_id']);

        return $this->ok($l['loan_no'] . ' (' . $l['name'] . ') closed' . ($bal > 0 ? ', ₹' . number_format($bal, 2) . ' written off' : ''));
    }

    /** Delete a loan entered by mistake (nothing recovered yet) */
    public function delete(string $slug, string $id)
    {
        $l = $this->loan((int) $id);
        if (! $l) {
            return $this->err('Not found.');
        }
        if ($this->db->table('loan_txns')->where('loan_id', $l['id'])->whereNotIn('kind', ['given'])->countAllResults() || $l['from_loan_id']) {
            return $this->err('Something was already recovered or moved on this loan – close it instead.');
        }
        if ($this->db->table('payroll_lines pl')->join('payroll p', 'p.id = pl.payroll_id')->where('pl.loan_id', $l['id'])->where('p.status <>', 'draft')->countAllResults()) {
            return $this->err('A locked salary has an instalment of this loan.');
        }
        $this->db->table('staff_loans')->where('id', $l['id'])->delete();
        $this->refreshDrafts((int) $l['user_id']);

        return $this->ok($l['loan_no'] . ' (' . $l['name'] . ') deleted');
    }
}
