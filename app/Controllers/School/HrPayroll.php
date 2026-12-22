<?php

namespace App\Controllers\School;

use App\Libraries\Payroll;

/** Monthly salary (generate, edit, export / import, lock), pay salary, salary report, payslips, bank and EPF files */
class HrPayroll extends HrBase
{
    /* ============================================================ monthly salary */

    public function index(string $slug)
    {
        return $this->page('hr_salary', 'Monthly Salary', 'hr-salary', ['heads' => $this->pay()->heads()]);
    }

    public function data(string $slug)
    {
        $pay = $this->pay();
        $m   = $this->monthArg();
        if (! $m) {
            return $this->err('Set up the session months first (Fee Management → Fee Months).');
        }
        $rows   = $pay->monthRows($m['start']);
        $have   = array_flip(array_column($rows, 'user_id'));
        $structs = $pay->structures($m['start']);
        $missing = [];
        foreach ($pay->staff(null, $m['start']) as $u => $s) {
            if (! isset($have[$u]) && (empty($s['doj']) || $s['doj'] <= $m['end'])) {
                $missing[] = ['id' => (int) $u, 'name' => $s['name'], 'structure' => isset($structs[$u])];
            }
        }
        $loans = $pay->loansDue($m, array_column($rows, 'user_id'));
        $auto  = $rows ? $pay->autoLwp($m, array_column($rows, 'user_id')) : [];
        foreach ($rows as &$r) {
            $r['loans']    = $loans[$r['user_id']] ?? [];
            $r['auto_lwp'] = $auto[$r['user_id']] ?? 0;
            $r['has_bank'] = (bool) ($r['bank_account'] && $r['ifsc']);
            unset($r['bank_account'], $r['pan']);
        }
        unset($r);

        return $this->json(['month' => $m, 'rows' => $rows, 'missing' => $missing, 'heads' => $pay->heads()]);
    }

    public function generate(string $slug)
    {
        $m = $this->monthArg();
        if (! $m) {
            return $this->err('Choose the month.');
        }
        $ids = $this->ids('users');
        $r   = $this->pay()->generate($m, $ids ?: null, (int) $this->me['id']);
        $msg = $m['label'] . ' salary: ' . $r['made'] . ' made, ' . $r['updated'] . ' recalculated' . ($r['kept'] ? ', ' . $r['kept'] . ' locked / paid left as they are' : '');

        return $this->ok($msg, ['no_structure' => $r['no_structure']]);
    }

    /** Salary Edit: unpaid days, head amounts, other earning / deduction, loan amounts for one staff */
    public function edit(string $slug, string $id)
    {
        $row = $this->db->table('payroll')->where(['id' => (int) $id, 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $row) {
            return $this->err('Not found.');
        }
        if ($row['status'] !== 'draft') {
            return $this->err('This salary is ' . $row['status'] . '. Unlock it to change it.');
        }
        $p  = $this->request->getPost();
        $in = [];
        ($p['lwp'] ?? '') !== '' && $in['lwp'] = round(max(0, (float) $p['lwp']), 1);
        foreach ((array) ($p['heads'] ?? []) as $h => $v) {
            $v !== '' && $in['heads'][(int) $h] = $this->money($v);
        }
        foreach ((array) ($p['loans'] ?? []) as $l => $v) {
            $v !== '' && $in['loans'][(int) $l] = $this->money($v);
        }
        ($p['reward'] ?? '') !== '' && $in['reward'] = $this->money($p['reward']);
        foreach (['other_earn', 'other_ded'] as $k) {
            ($p[$k] ?? '') !== '' && $this->money($p[$k]) > 0 && $in[$k] = $this->money($p[$k]);
            ! empty($p[$k . '_note']) && $in[$k . '_note'] = mb_substr(trim((string) $p[$k . '_note']), 0, 60);
        }
        $remarks = mb_substr(trim((string) ($p['remarks'] ?? '')), 0, 255) ?: null;
        $this->db->table('payroll')->where('id', $row['id'])->update(['remarks' => $remarks]);
        $c    = $this->pay()->recalc((int) $row['id'], $in);
        if (! $c) {
            return $this->err('No salary structure for this month.');
        }
        $name = $this->db->table('users')->select('name')->where('id', $row['user_id'])->get()->getRow()->name ?? '';

        return $this->ok('Salary changed: ' . $name . ' · ' . date('M Y', strtotime($row['month'])) . ' · net ₹' . number_format($c['net'], 2), ['row' => $this->pay()->monthRows($row['month'], [(int) $row['id']])[0] ?? null]);
    }

    public function lock(string $slug)
    {
        $m   = $this->monthArg();
        $ids = $this->ids();
        $on  = $this->request->getPost('action') !== 'unlock';
        if (! $m || ! $ids) {
            return $this->err('Choose the salaries.');
        }
        $n = $this->db->table('payroll')->where(['school_id' => $this->school['id'], 'month' => $m['start'], 'status' => $on ? 'draft' : 'locked'])->whereIn('id', $ids)->update(['status' => $on ? 'locked' : 'draft']);
        $n = $this->db->affectedRows();
        if (! $on) {
            foreach ($ids as $id) {
                $this->pay()->recalc($id);
            }
        }

        return $this->ok($m['label'] . ': ' . $n . ' salar' . ($n === 1 ? 'y' : 'ies') . ' ' . ($on ? 'locked' : 'unlocked'));
    }

    public function remove(string $slug)
    {
        $m   = $this->monthArg();
        $ids = $this->ids();
        if (! $m || ! $ids) {
            return $this->err('Choose the salaries.');
        }
        $this->db->table('payroll')->where(['school_id' => $this->school['id'], 'month' => $m['start'], 'status' => 'draft'])->whereIn('id', $ids)->delete();

        return $this->ok($m['label'] . ': ' . $this->db->affectedRows() . ' draft salar' . ($this->db->affectedRows() === 1 ? 'y' : 'ies') . ' removed');
    }

    /* ---------------------------------------------------------------- CSV out / in */

    private function csv(string $name, array $rows)
    {
        $f = fopen('php://temp', 'w+');
        fwrite($f, "\xEF\xBB\xBF");
        foreach ($rows as $r) {
            fputcsv($f, array_map(static fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r));
        }
        rewind($f);
        $out = stream_get_contents($f);
        fclose($f);

        return $this->response->setHeader('Content-Type', 'text/csv; charset=utf-8')->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')->setBody($out);
    }

    /** The month's salary sheet to edit in Excel (and import back) */
    public function export(string $slug)
    {
        $pay   = $this->pay();
        $m     = $this->monthArg();
        $heads = $pay->heads();
        $head  = ['Row ID', 'Emp Code', 'Name', 'Status', 'Days in month', 'Unpaid days'];
        foreach ($heads as $h) {
            $head[] = $h['short_name'] . ' (' . ($h['type'] === 'earning' ? '+' : '-') . ')';
        }
        array_push($head, 'Other earning', 'Other earning note', 'Other deduction', 'Other deduction note', 'Loans/advances', 'Gross', 'Net', 'Remarks');
        $out = [$head];
        foreach ($pay->monthRows($m['start']) as $r) {
            $by = [];
            foreach ($r['lines'] as $l) {
                $l['head_id'] && $by[$l['head_id']] = $l['amount'];
            }
            $line = [$r['id'], $r['employee_code'], $r['name'], $r['status'], $r['month_days'], $r['lwp']];
            foreach ($heads as $h) {
                $line[] = $by[$h['id']] ?? '';
            }
            array_push($line, $r['inputs']['other_earn'] ?? '', $r['inputs']['other_earn_note'] ?? '', $r['inputs']['other_ded'] ?? '', $r['inputs']['other_ded_note'] ?? '', $r['recoveries'], $r['gross'], $r['net'], $r['remarks']);
            $out[] = $line;
        }

        return $this->csv('salary-' . $m['key'] . '.csv', $out);
    }

    /** Import the edited sheet: unpaid days, head amounts that differ from the worked-out ones, other earning / deduction, remarks */
    public function import(string $slug)
    {
        $pay  = $this->pay();
        $m    = $this->monthArg();
        $file = $this->request->getFile('file');
        if (! $m || ! $file || ! $file->isValid() || $file->getSize() > 2 * 1024 * 1024) {
            return $this->err('Choose the CSV file (up to 2 MB).');
        }
        $fh = fopen($file->getTempName(), 'r');
        $hd = fgetcsv($fh);
        if (! $hd) {
            return $this->err('The file is empty.');
        }
        $hd    = array_map(static fn ($x) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $x)), $hd);
        $col   = array_flip($hd);
        $heads = $pay->heads();
        $rows  = array_column($pay->monthRows($m['start']), null, 'id');
        $n     = $skip = 0;
        $bad   = [];
        while (($r = fgetcsv($fh)) !== false) {
            $id  = (int) ($r[$col['Row ID'] ?? -1] ?? 0);
            $row = $rows[$id] ?? null;
            if (! $row) {
                continue;
            }
            if ($row['status'] !== 'draft') {
                $skip++;
                continue;
            }
            $g  = static fn ($k) => isset($col[$k]) ? trim((string) ($r[$col[$k]] ?? '')) : null;
            $in = $row['inputs'];
            $lw = $g('Unpaid days');
            if ($lw !== null && $lw !== '' && (float) $lw !== (float) $row['lwp']) {
                $in['lwp'] = round(max(0, (float) $lw), 1);
            }
            $cur = [];
            foreach ($row['lines'] as $l) {
                $l['head_id'] && $cur[$l['head_id']] = $l['amount'];
            }
            foreach ($heads as $h) {
                $v = $g($h['short_name'] . ' (' . ($h['type'] === 'earning' ? '+' : '-') . ')');
                if ($v !== null && $v !== '' && is_numeric(str_replace(',', '', $v)) && abs((float) str_replace(',', '', $v) - ($cur[$h['id']] ?? 0)) > 0.004) {
                    $in['heads'][$h['id']] = $this->money($v);
                }
            }
            foreach (['other_earn' => 'Other earning', 'other_ded' => 'Other deduction'] as $k => $label) {
                if (($v = $g($label)) !== null) {
                    $v === '' ? ($in[$k] = null) : ($in[$k] = $this->money($v));
                }
                if (($v = $g($label . ' note')) !== null) {
                    $in[$k . '_note'] = mb_substr($v, 0, 60);
                }
            }
            if (($v = $g('Remarks')) !== null) {
                $this->db->table('payroll')->where('id', $id)->update(['remarks' => mb_substr($v, 0, 255) ?: null]);
            }
            $pay->recalc($id, array_filter($in, static fn ($v) => $v !== null && $v !== '')) ? $n++ : ($bad[] = $row['name']);
        }
        fclose($fh);

        return $this->ok($m['label'] . ': ' . $n . ' salar' . ($n === 1 ? 'y' : 'ies') . ' updated from the file' . ($skip ? ', ' . $skip . ' locked / paid skipped' : '') . ($bad ? ', not updated: ' . implode(', ', $bad) : ''));
    }

    /* ================================================================ pay salary */

    public function payPage(string $slug)
    {
        return $this->page('hr_pay', 'Pay Salary', 'hr-pay', ['modes' => Payroll::MODES]);
    }

    public function payNow(string $slug)
    {
        $ids  = $this->ids();
        $mode = in_array($this->request->getPost('pay_mode'), Payroll::MODES, true) ? $this->request->getPost('pay_mode') : 'Bank';
        $date = $this->day($this->request->getPost('date'), date('Y-m-d'));
        if (! $ids) {
            return $this->err('Choose the staff to pay.');
        }
        $n = $this->pay()->pay($ids, $date, $mode, mb_substr(trim((string) $this->request->getPost('reference')), 0, 60), (int) $this->me['id']);

        return $this->ok($n . ' salar' . ($n === 1 ? 'y' : 'ies') . ' paid on ' . date('d-m-Y', strtotime($date)) . ' by ' . $mode);
    }

    public function unpay(string $slug, string $id)
    {
        $r = $this->db->table('payroll p')->select('p.voucher_no, u.name')->join('users u', 'u.id = p.user_id')->where(['p.id' => (int) $id, 'p.school_id' => $this->school['id']])->get()->getRow();
        if (! $r || ! $this->pay()->unpay((int) $id)) {
            return $this->err('Only a paid salary can be undone.');
        }

        return $this->ok('Payment undone: ' . $r->name . ' (' . $r->voucher_no . ')');
    }

    /* ================================================================== reports */

    public function report(string $slug)
    {
        return $this->page('hr_report', 'Salary Report', 'hr-report', ['heads' => $this->pay()->heads()]);
    }

    /* ============================================================ salary slips (admin) */

    public function slips(string $slug)
    {
        return $this->page('hr_slips', 'Salary Slip', 'hr-slips');
    }

    /** The month's salaries for the slip list: staff, net, status */
    public function slipsData(string $slug)
    {
        $m = $this->monthArg();
        if (! $m) {
            return $this->json(['rows' => []]);
        }

        return $this->json(['month' => $m, 'rows' => array_map(static fn ($r) => ['id' => $r['id'], 'user_id' => $r['user_id'], 'name' => $r['name'], 'code' => $r['employee_code'], 'designation' => $r['designation'], 'department' => $r['department'],
            'paid_days' => $r['paid_days'], 'gross' => $r['gross'], 'deductions' => $r['deductions'] + $r['recoveries'], 'net' => $r['net'], 'status' => $r['status'], 'paid_on' => $r['paid_on'] ?? null], $this->pay()->monthRows($m['start']))]);
    }

    /** A staff member's salary through the session (all months) */
    public function staffYear(string $slug)
    {
        $u    = (int) $this->request->getGet('user');
        $rows = $this->db->table('payroll')->select('id, month, status, paid_days, lwp, gross, deductions, recoveries, net, paid_on, voucher_no')->where(['school_id' => $this->school['id'], 'session_id' => $this->pay()->session, 'user_id' => $u])->orderBy('month')->get()->getResultArray();

        return $this->json(['rows' => $rows]);
    }

    /** Printable payslips (one per page half) for chosen rows or the whole month */
    public function payslips(string $slug)
    {
        $pay = $this->pay();
        $m   = $this->monthArg();
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $this->request->getGet('ids')))));
        $rows = $pay->monthRows($m['start'], $ids ?: null);
        $only = (string) $this->request->getGet('status');
        $only !== '' && $rows = array_values(array_filter($rows, static fn ($r) => $r['status'] === $only));
        $bal = [];
        $lids = [];
        foreach ($rows as $r) {
            foreach ($r['lines'] as $l) {
                $l['loan_id'] && $lids[] = $l['loan_id'];
            }
        }
        $lids && $bal = $pay->loanBalances($lids);
        $leave = $pay->leaveBalances(array_column($rows, 'user_id'));

        return view('school/admin/hr_payslip', ['school' => $this->school, 'month' => $m, 'rows' => $rows, 'balances' => $bal, 'leave' => $leave, 'types' => $pay->leaveTypes(),
            'vouchers' => $this->request->getGet('kind') === 'voucher', 'words' => static fn ($v) => self::words((float) $v)]);
    }

    /* ============================================================ bank & EPF files */

    public const FORMATS = [
        'same'      => 'Same bank (school’s bank)',
        'other'     => 'Other banks (NEFT)',
        'hdfc'      => 'HDFC bulk upload',
        'bob_same'  => 'BOB – within BOB',
        'bob_other' => 'BOB – other banks',
        'epf'       => 'EPF ECR (text file for the EPFO portal)',
    ];

    public function bank(string $slug)
    {
        return $this->page('hr_bank', 'Bank & EPF Files', 'hr-bank', ['formats' => self::FORMATS]);
    }

    /** Rows for a bank / EPF file: [header, rows, extension, issues] */
    private function build(array $m, string $fmt, string $which): array
    {
        $pay   = $this->pay();
        $s     = $pay->settings();
        $rows  = array_values(array_filter($pay->monthRows($m['start']), static fn ($r) => $which === 'all' ? $r['status'] !== 'draft' : $r['status'] === $which));
        $bankP = substr(strtoupper((string) $s['debit_ifsc']), 0, 4);
        $issues = [];
        $mon   = date('M Y', strtotime($m['start']));
        if ($fmt === 'epf') {
            $heads = array_column($pay->heads(), null, 'id');
            $pf    = array_values(array_filter($heads, static fn ($h) => $h['type'] === 'deduction' && $h['calc'] === 'pct_basic'))[0] ?? null;
            $out   = [];
            foreach ($rows as $r) {
                $epfLine = $pf ? array_values(array_filter($r['lines'], static fn ($l) => $l['head_id'] === $pf['id']))[0] ?? null : null;
                if (! $epfLine) {
                    continue;
                }
                if (! preg_match('/^\d{12}$/', (string) $r['uan'])) {
                    $issues[] = $r['name'] . ': UAN missing';
                    continue;
                }
                $wage = 0;
                foreach ($r['lines'] as $l) {
                    if ($l['kind'] === 'earning' && $l['head_id'] && ($heads[$l['head_id']]['epf_wage'] || $heads[$l['head_id']]['is_basic'])) {
                        $wage += $l['amount'];
                    }
                }
                $epfW = (int) round($pf['cap'] ? min($wage, $pf['cap']) : $wage);
                $epsW = (int) round(min($wage, 15000));
                $epf  = (int) round($epfLine['amount']);
                $eps  = (int) round($epsW * 0.0833);
                $out[] = [$r['uan'], strtoupper($r['name']), (int) round($r['gross']), $epfW, $epsW, $epsW, $epf, $eps, max(0, $epf - $eps), (int) round($r['lwp']), 0];
            }

            return [null, $out, 'txt', $issues];
        }
        $out = [];
        foreach ($rows as $r) {
            if ($r['status'] === 'paid' && $r['pay_mode'] !== 'Bank') {
                continue;
            }
            $acc  = preg_replace('/\s/', '', (string) $r['bank_account']);
            $ifsc = strtoupper((string) $r['ifsc']);
            if ($acc === '' || ! preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
                $issues[] = $r['name'] . ': bank account / IFSC missing';
                continue;
            }
            $same = $bankP !== '' && str_starts_with($ifsc, $bankP);
            $amt  = number_format($r['net'], 2, '.', '');
            $nar  = 'Salary ' . $mon;
            switch ($fmt) {
                case 'same':
                    $same && $out[] = [$acc, $r['name'], $amt, $nar];
                    break;
                case 'other':
                    ! $same && $out[] = [$r['name'], $acc, $ifsc, $amt, $r['bank_name'], $nar];
                    break;
                case 'hdfc':
                    $out[] = [str_starts_with($ifsc, 'HDFC') ? 'I' : 'N', $r['employee_code'] ?: 'E' . $r['user_id'], $acc, $amt, mb_substr($r['name'], 0, 40), '', '', '', '', '', '', '', $r['voucher_no'] ?: 'SAL' . $r['id'], $nar, $nar, '', '', '', '', '', '', '', date('d/m/Y', strtotime($r['paid_on'] ?: 'now')), '', $ifsc, $r['bank_name'], '', ''];
                    break;
                case 'bob_same':
                    str_starts_with($ifsc, 'BARB') && $out[] = [$acc, $r['name'], $amt, 'C', $nar];
                    break;
                case 'bob_other':
                    ! str_starts_with($ifsc, 'BARB') && $out[] = [$ifsc, $acc, $r['name'], $amt, 'NEFT', $nar];
                    break;
            }
        }
        $head = match ($fmt) {
            'same' => ['Account Number', 'Name', 'Amount', 'Narration'],
            'other' => ['Beneficiary Name', 'Account Number', 'IFSC', 'Amount', 'Bank', 'Narration'],
            'hdfc' => ['Transaction Type', 'Beneficiary Code', 'Beneficiary Account Number', 'Instrument Amount', 'Beneficiary Name', 'Drawee Location', 'Print Location', 'Bene Address 1', 'Bene Address 2', 'Bene Address 3', 'Bene Address 4', 'Bene Address 5', 'Instruction Reference Number', 'Customer Reference Number', 'Payment details 1', 'Payment details 2', 'Payment details 3', 'Payment details 4', 'Payment details 5', 'Payment details 6', 'Payment details 7', 'Cheque Number', 'Chq / Trn Date', 'MICR Number', 'IFC Code', 'Bene Bank Name', 'Bene Bank Branch Name', 'Beneficiary email id'],
            'bob_same' => ['Account Number', 'Name', 'Amount', 'Dr/Cr', 'Narration'],
            default => ['IFSC', 'Account Number', 'Beneficiary Name', 'Amount', 'Mode', 'Narration'],
        };
        if (in_array($fmt, ['same', 'bob_same'], true) && $out && $s['debit_account']) {   // debit line for the school's account
            $tot = number_format(array_sum(array_map(static fn ($x) => (float) $x[2], $out)), 2, '.', '');
            $fmt === 'same' ? array_unshift($out, [$s['debit_account'], 'DEBIT – ' . $this->school['name'], $tot, $nar]) : array_unshift($out, [$s['debit_account'], $this->school['name'], $tot, 'D', $nar]);
        }

        return [$head, $out, 'csv', $issues];
    }

    public function bankPreview(string $slug)
    {
        $m   = $this->monthArg();
        $fmt = array_key_exists((string) $this->request->getGet('format'), self::FORMATS) ? $this->request->getGet('format') : 'other';
        $w   = in_array($this->request->getGet('rows'), ['locked', 'paid', 'all'], true) ? $this->request->getGet('rows') : 'all';
        [$head, $rows, $ext, $issues] = $this->build($m, $fmt, $w);

        return $this->json(['head' => $head ?? ['UAN', 'Name', 'Gross wages', 'EPF wages', 'EPS wages', 'EDLI wages', 'EPF contribution', 'EPS contribution', 'EPF–EPS difference', 'NCP days', 'Refund of advances'], 'rows' => $rows, 'issues' => $issues, 'ext' => $ext]);
    }

    public function bankFile(string $slug)
    {
        $m   = $this->monthArg();
        $fmt = array_key_exists((string) $this->request->getGet('format'), self::FORMATS) ? $this->request->getGet('format') : 'other';
        $w   = in_array($this->request->getGet('rows'), ['locked', 'paid', 'all'], true) ? $this->request->getGet('rows') : 'all';
        [$head, $rows, $ext] = $this->build($m, $fmt, $w);
        $name = $fmt . '-' . $m['key'] . '.' . $ext;
        if ($ext === 'txt') {
            $body = implode("\n", array_map(static fn ($r) => implode('#~#', $r), $rows));

            return $this->response->setHeader('Content-Type', 'text/plain; charset=utf-8')->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')->setBody($body);
        }

        return $this->csv($name, array_merge([$head], $rows));
    }
}
