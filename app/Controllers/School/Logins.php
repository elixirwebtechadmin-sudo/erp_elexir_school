<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
use App\Libraries\ServerTable;

/**
 * Login management: see every student, parent and staff login (username, status, last sign-in),
 * reset passwords one by one or many at once, switch logins on / off, set staff sign-in emails.
 * New passwords are shown once to the admin and never written to the activity log.
 */
class Logins extends BaseSchool
{
    protected const KINDS = ['students' => 'Student Logins', 'parents' => 'Parent Logins', 'staff' => 'Staff Logins'];

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    public function index(string $slug, string $kind)
    {
        if (! isset(self::KINDS[$kind])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $roles = $kind === 'students' ? ['student'] : ($kind === 'parents' ? ['parent'] : null);
        $w     = $roles ? 'r.role_key IN ("' . implode('","', $roles) . '")' : 'r.role_key NOT IN ("parent","student")';
        $t     = $this->db->query('SELECT COUNT(*) n, SUM(u.status = "Active") active, SUM(u.last_login_at IS NOT NULL) used, SUM(u.password_hash = "") nopw,
                SUM(u.last_login_at >= NOW() - INTERVAL 30 DAY) recent
            FROM users u JOIN roles r ON r.id = u.role_id WHERE u.school_id = ? AND ' . $w, [$this->sid()])->getRowArray();
        $classes = $this->db->query('SELECT sec.id, CONCAT(c.name, "-", sec.name) label FROM sections sec JOIN classes c ON c.id = sec.class_id
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1 WHERE c.school_id = ? ORDER BY c.sort_order, sec.name', [$this->ses(), $this->sid()])->getResultArray();

        return $this->render('logins', ['title' => self::KINDS[$kind], 'page' => 'login-' . $kind, 'kind' => $kind, 'totals' => array_map('intval', $t), 'sections' => $classes,
            'loginUrl' => site_url('s/' . $this->school['slug'])]);
    }

    public function data(string $slug, string $kind)
    {
        $g = fn ($k) => (string) $this->request->getGet($k);
        if ($kind === 'students') {
            $b = $this->db->table('students st')->select('u.id, u.username, u.status, u.last_login_at, u.password_hash = "" nopw, st.name, st.admission_no, st.father_phone phone, st.status student_status,
                    IF(e.id IS NULL, "Not in this session", CONCAT(c.name, "-", sec.name)) cls, e.roll_no', false)
                ->join('users u', 'u.id = st.user_id')->join('student_enrollments e', 'e.student_id = st.id AND e.session_id = ' . $this->ses(), 'left')
                ->join('classes c', 'c.id = e.class_id', 'left')->join('sections sec', 'sec.id = e.section_id', 'left')->where('st.school_id', $this->sid());
            ($s = (int) $g('section')) && $b->where('e.section_id', $s);
            $search = ['st.name', 'st.admission_no', 'u.username', 'st.father_phone'];
            $sort   = ['name' => 'st.name', 'cls' => 'c.sort_order, sec.name, e.roll_no + 0', 'last_login_at' => 'u.last_login_at', 'username' => 'u.username'];
            $def    = ['e.id IS NULL, c.sort_order, sec.name, e.roll_no + 0, st.name', 'ASC'];
            $csv    = ['Student' => 'name', 'Class' => 'cls', 'Roll' => 'roll_no', 'Username (admission no.)' => 'username'];
        } elseif ($kind === 'parents') {
            $b = $this->db->table('guardians gd')->select('u.id, u.username, u.status, u.last_login_at, u.password_hash = "" nopw, gd.name, gd.phone,
                    GROUP_CONCAT(DISTINCT CONCAT(st.name, " (", COALESCE(CONCAT(c.name, "-", sec.name), "not in this session"), ")") ORDER BY st.name SEPARATOR ", ") children', false)
                ->join('users u', 'u.id = gd.user_id')->join('student_guardians sg', 'sg.guardian_id = gd.id', 'left')->join('students st', 'st.id = sg.student_id', 'left')
                ->join('student_enrollments e', 'e.student_id = st.id AND e.session_id = ' . $this->ses(), 'left')->join('classes c', 'c.id = e.class_id', 'left')->join('sections sec', 'sec.id = e.section_id', 'left')
                ->where('gd.school_id', $this->sid())->groupBy('gd.id');
            ($s = (int) $g('section')) && $b->where('gd.id IN (SELECT sg2.guardian_id FROM student_guardians sg2 JOIN student_enrollments e2 ON e2.student_id = sg2.student_id AND e2.session_id = ' . $this->ses() . ' WHERE e2.section_id = ' . $s . ')', null, false);
            $search = ['gd.name', 'gd.phone', 'u.username', 'st.name', 'st.admission_no'];
            $sort   = ['name' => 'gd.name', 'last_login_at' => 'u.last_login_at', 'username' => 'u.username'];
            $def    = ['gd.name', 'ASC'];
            $csv    = ['Parent' => 'name', 'Children' => 'children', 'Username (mobile)' => 'username'];
        } else {
            $b = $this->db->table('users u')->select('u.id, u.username, u.status, u.last_login_at, u.password_hash = "" nopw, u.name, u.email, COALESCE(sp.phone, u.phone) phone,
                (SELECT COUNT(*) FROM staff_payslip_secrets ps WHERE ps.user_id = u.id) slip_set,
                    r.name role, r.role_key, sp.designation, sp.employee_code', false)
                ->join('roles r', 'r.id = u.role_id')->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
                ->where('u.school_id', $this->sid())->whereNotIn('r.role_key', ['parent', 'student']);
            $search = ['u.name', 'u.username', 'u.email', 'sp.employee_code', 'sp.phone'];
            $sort   = ['name' => 'u.name', 'last_login_at' => 'u.last_login_at', 'username' => 'u.username'];
            $def    = ['u.name', 'ASC'];
            $csv    = ['Name' => 'name', 'Role' => 'role', 'Designation' => 'designation', 'Employee code' => 'employee_code', 'Username (email)' => 'username'];
        }
        switch ($g('state')) {
            case 'active': $b->where('u.status', 'Active'); break;
            case 'off': $b->where('u.status <>', 'Active'); break;
            case 'never': $b->where('u.last_login_at IS NULL'); break;
            case 'nopw': $b->where('u.password_hash', ''); break;
            case 'recent': $b->where('u.last_login_at >= NOW() - INTERVAL 30 DAY', null, false); break;
        }
        $csv += ['Phone' => 'phone', 'Login' => fn ($r) => $r['status'] === 'Active' ? 'On' : 'Off', 'Password set' => fn ($r) => $r['nopw'] ? 'No' : 'Yes', 'Last sign-in' => fn ($r) => $r['last_login_at'] ?? 'Never'];

        return ServerTable::respond($b, ['search' => $search, 'sort' => $sort, 'default' => $def, 'file' => strtolower(str_replace(' ', '-', self::KINDS[$kind] ?? 'logins')), 'csv' => $csv]);
    }

    /** Users of this school of the right kind (never the platform team, never another school) */
    protected function users(string $kind, array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (! $ids || ! isset(self::KINDS[$kind])) {
            return [];
        }
        $b = $this->db->table('users u')->select('u.id, u.name, u.username, u.status, u.phone, u.email, r.role_key')->join('roles r', 'r.id = u.role_id')
            ->where('u.school_id', $this->sid())->whereIn('u.id', $ids);
        $kind === 'students' ? $b->where('r.role_key', 'student') : ($kind === 'parents' ? $b->where('r.role_key', 'parent') : $b->whereNotIn('r.role_key', ['parent', 'student']));

        return $b->get()->getResultArray();
    }

    /**
     * Reset passwords. One user may get a typed password; otherwise each gets a new random one.
     * Returns the new passwords once (for the slip / WhatsApp); the log only says how many.
     */
    public function reset(string $slug, string $kind)
    {
        $p     = $this->request->getPost();
        $users = $this->users($kind, explode(',', (string) ($p['ids'] ?? '')));
        if (! $users) {
            return $this->json(['error' => 'Choose the logins first.']);
        }
        if (count($users) > 500) {
            return $this->json(['error' => 'Up to 500 at a time.']);
        }
        $typed = (string) ($p['password'] ?? '');
        if ($typed !== '') {
            if (count($users) !== 1) {
                return $this->json(['error' => 'A typed password is for one login only.']);
            }
            if (strlen($typed) < 6 || strlen($typed) > 64 || ! preg_match('/[A-Za-z]/', $typed) || ! preg_match('/\d/', $typed)) {
                return $this->json(['error' => 'Use 6 or more characters with letters and numbers.']);
            }
        }
        $staffNoUser = array_filter($users, static fn ($u) => ! $u['username']);
        if ($staffNoUser) {
            return $this->json(['error' => implode(', ', array_column($staffNoUser, 'name')) . ' ha' . (count($staffNoUser) === 1 ? 's' : 've') . ' no sign-in email yet. Set it first.']);
        }
        $out = [];
        $this->db->transStart();
        foreach ($users as $u) {
            $pw = $typed !== '' ? $typed : SchoolService::password();
            $this->db->table('users')->where('id', $u['id'])->update(['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'status' => 'Active']);
            \App\Libraries\ApiTokens::revokeUser($this->db, (int) $u['id']);   // signed out of the mobile app too
            $out[] = ['id' => (int) $u['id'], 'name' => $u['name'], 'username' => $u['username'], 'password' => $pw, 'phone' => $u['phone'] ?: null];
        }
        $this->db->transComplete();
        if ($kind !== 'staff') {   // add the child's details to the slip
            $col  = $kind === 'students' ? 'st.user_id' : 'gd.user_id';
            $info = $this->db->query('SELECT ' . $col . ' uid, GROUP_CONCAT(DISTINCT CONCAT(st.name, " ", c.name, "-", sec.name) ORDER BY st.name SEPARATOR ", ") who, MAX(COALESCE(gd.phone, st.father_phone)) phone
                FROM students st JOIN student_enrollments e ON e.student_id = st.id AND e.session_id = ? JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
                LEFT JOIN student_guardians sg ON sg.student_id = st.id LEFT JOIN guardians gd ON gd.id = sg.guardian_id
                WHERE ' . $col . ' IN ? GROUP BY ' . $col, [$this->ses(), array_column($out, 'id')])->getResultArray();
            $by = array_column($info, null, 'uid');
            foreach ($out as &$o) {
                $o['who']   = $by[$o['id']]['who'] ?? '';
                $o['phone'] = $o['phone'] ?: ($by[$o['id']]['phone'] ?? null);
            }
            unset($o);
        }
        $n = count($out);

        return $this->json(['message' => 'New password set for ' . ($n === 1 ? $out[0]['name'] . ' (' . $out[0]['username'] . ')' : $n . ' logins') . '. Their login is on.', 'logins' => $out]);
    }

    /** Switch logins on / off */
    public function status(string $slug, string $kind)
    {
        $p     = $this->request->getPost();
        $on    = ($p['on'] ?? '') === '1';
        $users = array_filter($this->users($kind, explode(',', (string) ($p['ids'] ?? ''))), fn ($u) => (int) $u['id'] !== (int) $this->me['id']);
        if (! $users) {
            return $this->json(['error' => 'Choose the logins first (you can’t switch off your own login here).']);
        }
        if (! $on && $kind === 'staff') {   // keep at least one school admin able to sign in
            $admins = $this->db->query('SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.school_id = ? AND r.role_key = "school_admin" AND u.status = "Active"', [$this->sid()])->getResultArray();
            if (! array_diff(array_column($admins, 'id'), array_column($users, 'id'))) {
                return $this->json(['error' => 'At least one School Admin login must stay on.']);
            }
        }
        $this->db->table('users')->whereIn('id', array_column($users, 'id'))->update(['status' => $on ? 'Active' : 'Inactive']);
        $n = count($users);

        return $this->json(['message' => ($n === 1 ? reset($users)['name'] . '’s login' : $n . ' logins') . ' switched ' . ($on ? 'on' : 'off') . '.']);
    }

    /** Set the sign-in email (username) of a staff member */
    public function staffUsername(string $slug)
    {
        if (\App\Libraries\Permissions::$current !== null) {
            return $this->json(['error' => 'Only the school admin can reset a salary-slip password.']);
        }
        $id = (int) $this->request->getPost('id');
        $u  = $this->users('staff', [$id])[0] ?? null;
        $em = strtolower(trim((string) $this->request->getPost('username')));
        if (! $u) {
            return $this->json(['error' => 'Staff member not found.']);
        }
        if (! filter_var($em, FILTER_VALIDATE_EMAIL) || strlen($em) > 60) {
            return $this->json(['error' => 'Enter a valid email address; it is the staff member’s user ID.']);
        }
        if ($this->db->table('users')->where(['school_id' => $this->sid(), 'username' => $em])->where('id <>', $id)->countAllResults()) {
            return $this->json(['error' => $em . ' is already used by another login.']);
        }
        $this->db->table('users')->where('id', $id)->update(['username' => $em, 'email' => $u['email'] ?: $em]);

        return $this->json(['message' => $u['name'] . '’s user ID is now ' . $em . '.']);
    }

    /** Clear a staff member's salary-slip password (they set a new one after confirming their sign-in password) */
    public function slipReset(string $slug)
    {
        if (\App\Libraries\Permissions::$current !== null) {
            return $this->json(['error' => 'Only the school admin can reset a salary-slip password.']);
        }
        $id = (int) $this->request->getPost('id');
        $u  = $this->users('staff', [$id])[0] ?? null;
        if (! $u) {
            return $this->json(['error' => 'Staff login not found.']);
        }
        $this->db->table('staff_payslip_secrets')->where('user_id', $id)->delete();
        $this->db->table('payslip_access_log')->insert(['school_id' => $this->school['id'], 'user_id' => $id, 'action' => 'reset', 'by_user' => $this->me['id'], 'ip' => $this->request->getIPAddress()]);

        return $this->json(['ok' => true, 'message' => $u['name'] . ': salary-slip password reset – they set a new one when they next open their salary slips']);
    }
}
