<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Libraries\Payroll;

/**
 * My salary slips – a staff member's own slips only, behind a second password.
 * Layer 1: signed in to the staff portal. Layer 2: the salary-slip password (set by the staff member, never the
 * sign-in password), asked again after 10 minutes; 5 wrong tries lock it for 15 minutes; only the school admin can reset it.
 */
class SalarySlips extends BaseController
{
    private const UNLOCK_MIN = 10;
    private const MAX_FAILS  = 5;
    private const LOCK_MIN   = 15;

    private function ctx(): array
    {
        $db     = db_connect();
        $me     = session('school_user');
        $school = $db->table('schools')->where('id', $me['school_id'])->get()->getRowArray();

        return [$db, $me, $school];
    }

    private function reply(array $r)
    {
        return $this->response->setJSON($r + ['csrf' => csrf_hash()])->setHeader('Cache-Control', 'no-store');
    }

    private function key(array $me): string
    {
        return 'slip_unlock_' . (int) $me['id'];
    }

    private function unlocked(array $me): bool
    {
        return (int) (session($this->key($me)) ?? 0) > time();
    }

    private function log($db, array $me, string $action, ?int $payroll = null): void
    {
        $db->table('payslip_access_log')->insert(['school_id' => $me['school_id'], 'user_id' => $me['id'], 'action' => $action, 'payroll_id' => $payroll, 'by_user' => $me['id'], 'ip' => $this->request->getIPAddress()]);
    }

    private static function strong(string $p): ?string
    {
        return strlen($p) < 6 || strlen($p) > 64 || ! preg_match('/[A-Za-z]/', $p) || ! preg_match('/\d/', $p) ? 'Use 6 or more characters with letters and numbers.' : null;
    }

    public function index(string $slug)
    {
        [$db, $me, $school] = $this->ctx();
        helper(['sa', 'url']);
        $sec   = $db->table('staff_payslip_secrets')->where('user_id', $me['id'])->get()->getRowArray();
        $open  = $sec && $this->unlocked($me);
        $slips = [];
        if ($open) {
            $slips = $db->query('SELECT p.id, p.month, p.net, p.gross, p.deductions, p.recoveries, p.status, p.paid_on FROM payroll p WHERE p.school_id = ? AND p.user_id = ? AND p.status IN ("locked", "paid") ORDER BY p.month DESC LIMIT 60',
                [$school['id'], $me['id']])->getResultArray();
        }
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';
        $this->response->setHeader('Cache-Control', 'no-store, private');

        return view('school/staff/salary_slips', ['school' => $school, 'me' => $me, 'color' => $color, 'base' => site_url('s/' . $school['slug'] . '/staff'), 'state' => ! $sec ? 'setup' : ($open ? 'open' : 'locked'),
            'lockedFor' => $sec && $sec['locked_until'] && strtotime($sec['locked_until']) > time() ? (int) ceil((strtotime($sec['locked_until']) - time()) / 60) : 0,
            'expires' => $open ? (int) session($this->key($me)) - time() : 0, 'slips' => $slips]);
    }

    /** First time: confirm the sign-in password, then choose a different salary-slip password */
    public function setup(string $slug)
    {
        [$db, $me] = $this->ctx();
        if ($db->table('staff_payslip_secrets')->where('user_id', $me['id'])->countAllResults()) {
            return $this->reply(['error' => 'Your salary-slip password is already set.']);
        }
        $u   = $db->table('users')->select('password_hash')->where('id', $me['id'])->get()->getRowArray();
        $cur = (string) $this->request->getPost('login_password');
        $new = (string) $this->request->getPost('password');
        if (! $u || ! password_verify($cur, $u['password_hash'])) {
            return $this->reply(['error' => 'Your sign-in password is not correct.']);
        }
        if ($e = self::strong($new)) {
            return $this->reply(['error' => $e]);
        }
        if ($new !== (string) $this->request->getPost('password2')) {
            return $this->reply(['error' => 'The two salary-slip passwords do not match.']);
        }
        if (password_verify($new, $u['password_hash'])) {
            return $this->reply(['error' => 'Choose a salary-slip password different from your sign-in password.']);
        }
        $db->table('staff_payslip_secrets')->insert(['user_id' => $me['id'], 'school_id' => $me['school_id'], 'secret_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        $this->log($db, $me, 'set');
        session()->set($this->key($me), time() + self::UNLOCK_MIN * 60);

        return $this->reply(['ok' => true, 'message' => 'Salary-slip password set']);
    }

    public function unlock(string $slug)
    {
        [$db, $me] = $this->ctx();
        $sec = $db->table('staff_payslip_secrets')->where('user_id', $me['id'])->get()->getRowArray();
        if (! $sec) {
            return $this->reply(['error' => 'Set your salary-slip password first.']);
        }
        if ($sec['locked_until'] && strtotime($sec['locked_until']) > time()) {
            return $this->reply(['error' => 'Too many wrong tries. Try again after ' . date('h:i A', strtotime($sec['locked_until'])) . ', or ask the school office to reset your salary-slip password.']);
        }
        if (! password_verify((string) $this->request->getPost('password'), $sec['secret_hash'])) {
            $f    = (int) $sec['fails'] + 1;
            $lock = $f >= self::MAX_FAILS;
            $db->table('staff_payslip_secrets')->where('user_id', $me['id'])->update(['fails' => $lock ? 0 : $f, 'locked_until' => $lock ? date('Y-m-d H:i:s', time() + self::LOCK_MIN * 60) : null]);
            $this->log($db, $me, $lock ? 'locked' : 'wrong');

            return $this->reply(['error' => $lock ? 'Too many wrong tries – locked for ' . self::LOCK_MIN . ' minutes.' : 'Wrong salary-slip password. ' . (self::MAX_FAILS - $f) . ' tr' . (self::MAX_FAILS - $f === 1 ? 'y' : 'ies') . ' left.']);
        }
        $db->table('staff_payslip_secrets')->where('user_id', $me['id'])->update(['fails' => 0, 'locked_until' => null]);
        session()->regenerate();
        session()->set($this->key($me), time() + self::UNLOCK_MIN * 60);
        $this->log($db, $me, 'unlock');

        return $this->reply(['ok' => true]);
    }

    public function lock(string $slug)
    {
        [, $me] = $this->ctx();
        session()->remove($this->key($me));

        return $this->reply(['ok' => true]);
    }

    /** Change: needs the current salary-slip password */
    public function change(string $slug)
    {
        [$db, $me] = $this->ctx();
        $sec = $db->table('staff_payslip_secrets')->where('user_id', $me['id'])->get()->getRowArray();
        if (! $sec || ! $this->unlocked($me)) {
            return $this->reply(['error' => 'Open your salary slips first.']);
        }
        if (! password_verify((string) $this->request->getPost('current'), $sec['secret_hash'])) {
            return $this->reply(['error' => 'The current salary-slip password is not correct.']);
        }
        $new = (string) $this->request->getPost('password');
        if ($e = self::strong($new)) {
            return $this->reply(['error' => $e]);
        }
        if ($new !== (string) $this->request->getPost('password2')) {
            return $this->reply(['error' => 'The two new passwords do not match.']);
        }
        $u = $db->table('users')->select('password_hash')->where('id', $me['id'])->get()->getRowArray();
        if ($u && password_verify($new, $u['password_hash'])) {
            return $this->reply(['error' => 'Choose a salary-slip password different from your sign-in password.']);
        }
        $db->table('staff_payslip_secrets')->where('user_id', $me['id'])->update(['secret_hash' => password_hash($new, PASSWORD_DEFAULT), 'set_at' => date('Y-m-d H:i:s')]);
        $this->log($db, $me, 'change');

        return $this->reply(['ok' => true, 'message' => 'Salary-slip password changed']);
    }

    /** One slip – own, finalised, and only while unlocked */
    public function view(string $slug, string $id)
    {
        [$db, $me, $school] = $this->ctx();
        if (! $this->unlocked($me)) {
            return redirect()->to(site_url('s/' . $school['slug'] . '/staff/salary-slips'))->with('error', 'Enter your salary-slip password.');
        }
        $p = $db->table('payroll')->where(['id' => (int) $id, 'school_id' => $school['id'], 'user_id' => $me['id']])->whereIn('status', ['locked', 'paid'])->get()->getRowArray();
        if (! $p) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Salary slip not found');
        }
        $pay  = new Payroll($db, (int) $school['id'], (int) $p['session_id']);
        $rows = $pay->monthRows($p['month'], [(int) $p['id']]);
        $bal  = [];
        $lids = [];
        foreach ($rows as $r) {
            foreach ($r['lines'] as $l) {
                $l['loan_id'] && $lids[] = $l['loan_id'];
            }
        }
        $lids && $bal = $pay->loanBalances($lids);
        $m = null;
        foreach ($pay->months() as $x) {
            $x['start'] === $p['month'] && $m = $x;
        }
        $m ??= ['label' => date('F Y', strtotime($p['month'])), 'start' => $p['month']];
        $this->log($db, $me, 'view', (int) $p['id']);
        $this->response->setHeader('Cache-Control', 'no-store, private')->setHeader('X-Robots-Tag', 'noindex');

        return view('school/admin/hr_payslip', ['school' => $school, 'month' => $m, 'rows' => $rows, 'balances' => $bal, 'leave' => $pay->leaveBalances([(int) $me['id']]), 'types' => $pay->leaveTypes(),
            'vouchers' => false, 'words' => static fn ($v) => \App\Controllers\School\HrBase::words((float) $v)]);
    }
}
