<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * School-level rules shared by the school admin panel, the parent panel and the seeders:
 * each school's current session, admissions, IDs, logins and Aadhaar lookup.
 */
class SchoolService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /* ---------------------------------------------------------------- sessions */

    /**
     * A signed-in staff member's own working session for this request (set by the admin panel), so everything
     * they do – lists, fees, admissions, promotion – uses it without changing the school's session for others.
     */
    public static ?array $own = null;

    /** The session to work in: the staff member's own one if they chose it, else the school's (chosen by the school admin). */
    public function currentSession(int $schoolId): ?array
    {
        if (self::$own && (int) self::$own['_school'] === $schoolId) {
            return self::$own;
        }

        return $this->schoolSession($schoolId);
    }

    /** The session the whole school is working in */
    public function schoolSession(int $schoolId): ?array
    {
        return $this->db->query('SELECT a.*, ss.is_active, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? AND ss.is_active = 1 ORDER BY ss.is_current DESC, a.start_year DESC LIMIT 1', [$schoolId])->getRowArray();
    }

    /** Every platform session with this school's state. */
    public function sessions(int $schoolId): array
    {
        return $this->db->query('SELECT a.*, COALESCE(ss.is_active, 0) school_active, COALESCE(ss.is_current, 0) school_current, ss.activated_on,
                (SELECT COUNT(*) FROM student_enrollments e WHERE e.school_id = ? AND e.session_id = a.id) students,
                (SELECT COUNT(*) FROM session_classes sc WHERE sc.school_id = ? AND sc.session_id = a.id AND sc.is_active = 1) classes_on,
                (SELECT COUNT(*) FROM session_sections x WHERE x.school_id = ? AND x.session_id = a.id AND x.is_active = 1) sections_on,
                (SELECT COUNT(*) FROM session_months m WHERE m.school_id = ? AND m.session_id = a.id) months,
                (SELECT MIN(DAY(m.due_date)) FROM session_months m WHERE m.school_id = ? AND m.session_id = a.id) due_day
            FROM academic_sessions a LEFT JOIN school_sessions ss ON ss.session_id = a.id AND ss.school_id = ?
            ORDER BY a.start_year DESC', [$schoolId, $schoolId, $schoolId, $schoolId, $schoolId, $schoolId])->getResultArray();
    }

    /** Switch a session on for a school. Copies the classes and sections of its latest set-up session. Returns classes copied. */
    public function activateSession(int $schoolId, int $sessionId): int
    {
        $this->db->query('INSERT INTO school_sessions (school_id, session_id, is_active, activated_on, deactivated_on) VALUES (?, ?, 1, CURDATE(), NULL)
            ON DUPLICATE KEY UPDATE is_active = 1, activated_on = COALESCE(activated_on, CURDATE()), deactivated_on = NULL', [$schoolId, $sessionId]);

        // the session's 12 months, with the settings of the latest session that has months
        if ($this->db->tableExists('session_months')) {
            $prev = $this->db->query('SELECT sm.session_id FROM session_months sm JOIN academic_sessions a ON a.id = sm.session_id
                WHERE sm.school_id = ? AND sm.session_id <> ? GROUP BY sm.session_id ORDER BY MAX(a.start_year) DESC LIMIT 1', [$schoolId, $sessionId])->getRow();
            $tpl = $prev ? array_column($this->db->table('session_months')->where(['school_id' => $schoolId, 'session_id' => $prev->session_id])->get()->getResultArray(), null, 'month_no') : null;
            $this->generateMonths($schoolId, $sessionId, $tpl);
        }

        // subjects of every section, copied from the latest session that has them
        if ($this->db->tableExists('section_subjects')
            && ! $this->db->table('section_subjects')->where(['school_id' => $schoolId, 'session_id' => $sessionId])->countAllResults()) {
            $prevSub = $this->db->query('SELECT x.session_id FROM section_subjects x JOIN academic_sessions a ON a.id = x.session_id
                WHERE x.school_id = ? AND x.session_id <> ? GROUP BY x.session_id ORDER BY MAX(a.start_year) DESC LIMIT 1', [$schoolId, $sessionId])->getRow();
            if ($prevSub) {
                $this->copySubjects($schoolId, (int) $prevSub->session_id, $sessionId);
            }
        }

        if ($this->db->table('session_classes')->where(['school_id' => $schoolId, 'session_id' => $sessionId])->countAllResults()) {
            return 0;   // already set up earlier
        }
        $from = $this->db->query('SELECT sc.session_id FROM session_classes sc JOIN academic_sessions a ON a.id = sc.session_id
            WHERE sc.school_id = ? AND sc.session_id <> ? GROUP BY sc.session_id ORDER BY MAX(a.start_year) DESC LIMIT 1', [$schoolId, $sessionId])->getRow();
        if ($from) {
            return $this->copySetup($schoolId, (int) $from->session_id, $sessionId);
        }
        // first session: every class and section on
        $n = 0;
        foreach ($this->db->table('classes')->where('school_id', $schoolId)->get()->getResultArray() as $c) {
            $this->db->table('session_classes')->insert(['school_id' => $schoolId, 'session_id' => $sessionId, 'class_id' => $c['id'], 'is_active' => 1]);
            $n++;
        }
        foreach ($this->db->table('sections')->where('school_id', $schoolId)->get()->getResultArray() as $s) {
            $this->db->table('session_sections')->insert(['school_id' => $schoolId, 'session_id' => $sessionId, 'section_id' => $s['id'], 'is_active' => 1]);
        }

        return $n;
    }

    /* ----------------------------------------------------------- session months */

    /** The 12 months of a school's session: [position => [month_no, year]] from the school's start month */
    public function sessionCalendar(int $schoolId, int $sessionId): array
    {
        $sm = (int) $this->db->table('schools')->select('session_start_month')->where('id', $schoolId)->get()->getRow()->session_start_month;
        $y  = (int) $this->db->table('academic_sessions')->select('start_year')->where('id', $sessionId)->get()->getRow()->start_year;
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $m              = ($sm - 1 + $i) % 12 + 1;
            $out[$i + 1] = ['month_no' => $m, 'year' => $y + intdiv($sm - 1 + $i, 12)];
        }

        return $out;
    }

    /**
     * Create the missing months of a session with default settings
     * (fees and transport collected, due on the 15th, no fine). Returns how many were added.
     */
    public function generateMonths(int $schoolId, int $sessionId, ?array $copyFrom = null): int
    {
        if (! $this->db->table('school_sessions')->where(['school_id' => $schoolId, 'session_id' => $sessionId])->countAllResults()) {
            return 0;
        }
        $have = array_column($this->db->table('session_months')->select('month_no')->where(['school_id' => $schoolId, 'session_id' => $sessionId])->get()->getResultArray(), 'month_no');
        $n    = 0;
        foreach ($this->sessionCalendar($schoolId, $sessionId) as $pos => $c) {
            if (in_array((string) $c['month_no'], array_map('strval', $have), true)) {
                continue;
            }
            $tpl = $copyFrom[$c['month_no']] ?? null;
            $day = $tpl ? min((int) date('j', strtotime($tpl['due_date'])), (int) date('t', mktime(0, 0, 0, $c['month_no'], 1, $c['year']))) : 15;
            $this->db->table('session_months')->insert([
                'school_id' => $schoolId, 'session_id' => $sessionId, 'month_no' => $c['month_no'], 'year' => $c['year'], 'position' => $pos,
                'full_collection' => (int) ($tpl['full_collection'] ?? 0), 'fees_collection' => (int) ($tpl['fees_collection'] ?? 1),
                'transport_collection' => (int) ($tpl['transport_collection'] ?? 1),
                'due_date' => sprintf('%04d-%02d-%02d', $c['year'], $c['month_no'], $day),
                'fine_amount' => $tpl['fine_amount'] ?? 0, 'fine_type' => $tpl['fine_type'] ?? 'daily',
            ]);
            $n++;
        }

        return $n;
    }

    /** Copy which classes / sections run from one session to another (replaces the target's setup). */
    public function copySetup(int $schoolId, int $from, int $to): int
    {
        $this->db->query('INSERT INTO session_classes (school_id, session_id, class_id, is_active) SELECT school_id, ?, class_id, is_active FROM session_classes
            WHERE school_id = ? AND session_id = ? ON DUPLICATE KEY UPDATE is_active = VALUES(is_active)', [$to, $schoolId, $from]);
        $this->db->query('INSERT INTO session_sections (school_id, session_id, section_id, is_active, capacity) SELECT school_id, ?, section_id, is_active, capacity FROM session_sections
            WHERE school_id = ? AND session_id = ? ON DUPLICATE KEY UPDATE is_active = VALUES(is_active), capacity = VALUES(capacity)', [$to, $schoolId, $from]);

        return $this->db->table('session_classes')->where(['school_id' => $schoolId, 'session_id' => $to, 'is_active' => 1])->countAllResults();
    }

    /** Copy each section's subjects from one session to another (replaces the target's). Returns sections set. */
    public function copySubjects(int $schoolId, int $from, int $to): int
    {
        $this->db->transStart();
        $this->db->table('section_subjects')->where(['school_id' => $schoolId, 'session_id' => $to])->delete();
        $this->db->query('INSERT INTO section_subjects (school_id, session_id, section_id, subject_id)
            SELECT school_id, ?, section_id, subject_id FROM section_subjects WHERE school_id = ? AND session_id = ?', [$to, $schoolId, $from]);
        $this->db->transComplete();

        return (int) $this->db->query('SELECT COUNT(DISTINCT section_id) n FROM section_subjects WHERE school_id = ? AND session_id = ?', [$schoolId, $to])->getRow()->n;
    }

    /** Classes and sections running in a session, with student counts. */
    public function running(int $schoolId, int $sessionId): array
    {
        $rows = $this->db->query('SELECT c.id class_id, c.name class_name, c.sort_order, sec.id section_id, sec.name section,
                COALESCE(x.capacity, sec.capacity) capacity,
                (SELECT COUNT(*) FROM student_enrollments e WHERE e.section_id = sec.id AND e.session_id = ?) students
            FROM classes c JOIN session_classes sc ON sc.class_id = c.id AND sc.school_id = ? AND sc.session_id = ? AND sc.is_active = 1
            JOIN sections sec ON sec.class_id = c.id
            JOIN session_sections x ON x.section_id = sec.id AND x.school_id = ? AND x.session_id = ? AND x.is_active = 1
            WHERE c.school_id = ? ORDER BY c.sort_order, sec.name', [$sessionId, $schoolId, $sessionId, $schoolId, $sessionId, $schoolId])->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['class_id']]['name']       = $r['class_name'];
            $out[$r['class_id']]['sections'][] = $r;
        }

        return $out;
    }

    /* ------------------------------------------------------------- IDs & logins */

    /** 98765 43210 / +91-9876543210 → 9876543210 (null if not a valid Indian mobile) */
    public static function mobile(?string $v): ?string
    {
        $d = preg_replace('/\D/', '', (string) $v);
        if (strlen($d) === 12 && str_starts_with($d, '91')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 11 && $d[0] === '0') {
            $d = substr($d, 1);
        }

        return preg_match('/^[6-9]\d{9}$/', $d) ? $d : null;
    }

    /** Aadhaar: 12 digits, not starting with 0 or 1, valid Verhoeff check digit. Returns the digits or null. */
    public static function aadhaar(?string $v): ?string
    {
        $d = preg_replace('/\D/', '', (string) $v);
        if (! preg_match('/^[2-9]\d{11}$/', $d)) {
            return null;
        }

        return self::verhoeffCheck($d) ? $d : null;
    }

    public static function aadhaarHash(string $digits): string
    {
        $key = (string) env('aadhaar.key', '');
        if ($key === '') {
            $key = 'elexirweb-aadhaar-default-key';   // set aadhaar.key in .env on every live server, and never change it afterwards
        }

        return hash_hmac('sha256', $digits, $key);
    }

    private const VD = [[0,1,2,3,4,5,6,7,8,9],[1,2,3,4,0,6,7,8,9,5],[2,3,4,0,1,7,8,9,5,6],[3,4,0,1,2,8,9,5,6,7],[4,0,1,2,3,9,5,6,7,8],
        [5,9,8,7,6,0,4,3,2,1],[6,5,9,8,7,1,0,4,3,2],[7,6,5,9,8,2,1,0,4,3],[8,7,6,5,9,3,2,1,0,4],[9,8,7,6,5,4,3,2,1,0]];
    private const VP = [[0,1,2,3,4,5,6,7,8,9],[1,5,7,6,2,8,3,0,9,4],[5,8,0,3,7,9,6,1,4,2],[8,9,1,6,0,4,3,5,2,7],[9,4,5,3,1,2,6,8,7,0],
        [4,2,8,6,5,7,3,9,0,1],[2,7,9,3,8,0,6,4,1,5],[7,0,4,6,9,1,3,2,5,8]];
    private const VINV = [0,4,3,2,1,5,6,7,8,9];

    public static function verhoeffCheck(string $num): bool
    {
        $c = 0;
        foreach (array_reverse(str_split($num)) as $i => $n) {
            $c = self::VD[$c][self::VP[$i % 8][(int) $n]];
        }

        return $c === 0;
    }

    /** Append a Verhoeff check digit (used to make valid demo numbers) */
    public static function withVerhoeff(string $num): string
    {
        $c = 0;
        foreach (array_reverse(str_split($num)) as $i => $n) {
            $c = self::VD[$c][self::VP[($i + 1) % 8][(int) $n]];
        }

        return $num . self::VINV[$c];
    }

    public static function password(int $len = 8): string
    {
        $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        $out   = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $out;
    }

    /** Next permanent platform ID: EWT000123 */
    public function nextUid(): string
    {
        $row = $this->db->query("SELECT MAX(CAST(SUBSTRING(uid, 4) AS UNSIGNED)) n FROM students WHERE uid LIKE 'EWT%'")->getRow();

        return 'EWT' . str_pad((string) (((int) ($row->n ?? 0)) + 1), 6, '0', STR_PAD_LEFT);
    }

    /** Next admission no. for the school in a year: SPS/2026/0143 */
    public function nextAdmissionNo(array $school, int $year): string
    {
        $prefix = $school['code'] . '/' . $year . '/';
        $row    = $this->db->query('SELECT MAX(CAST(SUBSTRING(admission_no, ?) AS UNSIGNED)) n FROM students WHERE school_id = ? AND admission_no LIKE ?',
            [strlen($prefix) + 1, $school['id'], $prefix . '%'])->getRow();

        $start = max(1, (int) ($school['admission_no_start'] ?? 1));   // "Admission no. starting from" in School Profile

        return $prefix . str_pad((string) max(((int) ($row->n ?? 0)) + 1, $start), 4, '0', STR_PAD_LEFT);
    }

    /** Next yearly student ID for the school in a session: SPS2627-0143 (counter in id_sequences, safe under load) */
    public function nextYearlyId(array $school, array $session): string
    {
        $this->db->query('INSERT INTO id_sequences (school_id, session_id, last_seq) VALUES (?, ?, LAST_INSERT_ID(1))
            ON DUPLICATE KEY UPDATE last_seq = LAST_INSERT_ID(last_seq + 1)', [$school['id'], $session['id']]);
        $seq = (int) $this->db->query('SELECT LAST_INSERT_ID() n')->getRow()->n;

        return $school['code'] . $session['short_code'] . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function nextRoll(int $sectionId, int $sessionId): int
    {
        return (int) $this->db->query('SELECT COALESCE(MAX(roll_no), 0) + 1 n FROM student_enrollments WHERE section_id = ? AND session_id = ?', [$sectionId, $sessionId])->getRow()->n;
    }

    public function roleId(string $key): int
    {
        return (int) $this->db->table('roles')->where('role_key', $key)->get()->getRow()->id;
    }

    /* ---------------------------------------------------------------- admission */

    /**
     * Admit a student into the school's current session.
     *
     * $student: name, gender, dob, admitted_on, section_id
     * $parent:  either ['guardian_id' => id, 'relation' => …] for a sibling,
     *           or new parent: name, phone (10 digits), aadhaar (12 digits), email, occupation, address, relation
     *
     * Returns IDs and the temporary passwords (only shown once).
     */
    public function admit(array $school, array $student, array $parent, ?int $byUserId): array
    {
        $session = $this->currentSession((int) $school['id']);
        if (! empty($student['session_id']) && (int) $student['session_id'] !== (int) ($session['id'] ?? 0)) {   // e.g. next year's admissions
            $session = $this->db->query('SELECT a.* FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? AND ss.session_id = ? AND ss.is_active = 1',
                [$school['id'], (int) $student['session_id']])->getRowArray();
            if (! $session) {
                throw new RuntimeException('That session is not switched on for this school.');
            }
        }
        if (! $session) {
            throw new RuntimeException('Switch on a session in Configuration before admitting students.');
        }
        $section = $this->db->query('SELECT sec.*, c.name class_name, COALESCE(x.capacity, sec.capacity) cap,
                (SELECT COUNT(*) FROM student_enrollments e WHERE e.section_id = sec.id AND e.session_id = ?) students
            FROM sections sec JOIN classes c ON c.id = sec.class_id
            JOIN session_classes sc ON sc.class_id = c.id AND sc.school_id = sec.school_id AND sc.session_id = ? AND sc.is_active = 1
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            WHERE sec.id = ? AND sec.school_id = ?', [$session['id'], $session['id'], $session['id'], (int) $student['section_id'], $school['id']])->getRowArray();
        if (! $section) {
            throw new RuntimeException('That class and section is not running in ' . $session['label'] . '.');
        }
        if ($section['cap'] && $section['students'] >= $section['cap']) {
            throw new RuntimeException('Class ' . $section['class_name'] . '-' . $section['name'] . ' is full (' . $section['cap'] . ' students).');
        }

        $db = $this->db;
        $db->transException(true)->transStart();
        $out = ['session' => $session['label'], 'class' => $section['class_name'] . '-' . $section['name']];

        // Parent: existing (sibling) or new with a login (mobile number = user ID)
        if (! empty($parent['guardian_id'])) {
            $guardian = $db->table('guardians')->where(['id' => $parent['guardian_id'], 'school_id' => $school['id']])->get()->getRowArray();
            if (! $guardian) {
                throw new RuntimeException('Parent not found in this school.');
            }
            $out['parent_new'] = false;
        } else {
            $phone = self::mobile($parent['phone'] ?? '');
            $aad   = self::aadhaar($parent['aadhaar'] ?? '');
            $hash  = $aad ? self::aadhaarHash($aad) : ($parent['aadhaar_hash'] ?? null);   // an application brings only the secure code
            $last4 = $aad ? substr($aad, -4) : ($parent['aadhaar_last4'] ?? null);
            if (! $phone || (! $hash && empty($parent['aadhaar_optional']))) {   // Excel import may bring parents without Aadhaar
                throw new RuntimeException('Enter a valid 10-digit mobile number and Aadhaar number for the parent.');
            }
            $dq = $db->table('guardians')->where('school_id', $school['id'])->groupStart()->where('phone', $phone);
            $hash && $dq->orWhere('aadhaar_hash', $hash);
            $dup = $dq->groupEnd()->get()->getRowArray();
            if ($dup) {
                throw new RuntimeException('A parent with this ' . ($dup['phone'] === $phone ? 'mobile number' : 'Aadhaar number') . ' is already registered (' . $dup['name'] . '). Use Add sibling instead.');
            }
            $out['parent_password'] = self::password();
            $db->table('users')->insert([
                'school_id' => $school['id'], 'role_id' => $this->roleId('parent'), 'username' => $phone, 'name' => trim($parent['name']),
                'email' => ($parent['email'] ?? '') ?: null, 'phone' => $phone, 'password_hash' => password_hash($out['parent_password'], PASSWORD_DEFAULT),
                'status' => 'Active', 'created_by' => $byUserId,
            ]);
            $userId = $db->insertID();
            $db->table('guardians')->insert([
                'school_id' => $school['id'], 'user_id' => $userId, 'name' => trim($parent['name']), 'phone' => $phone,
                'aadhaar_hash' => $hash, 'aadhaar_last4' => $last4, 'email' => ($parent['email'] ?? '') ?: null,
                'occupation' => ($parent['occupation'] ?? '') ?: null, 'address' => ($parent['address'] ?? '') ?: null, 'created_by' => $byUserId,
            ]);
            $guardian          = $db->table('guardians')->where('id', $db->insertID())->get()->getRowArray();
            $out['parent_new'] = true;
        }
        $out['parent_name']  = $guardian['name'];
        $out['parent_login'] = $guardian['phone'];

        // Student with its own login (admission no. = user ID); the school may type its own admission no. and roll no.
        $year    = (int) $session['start_year'];
        $admNo   = trim((string) ($student['admission_no'] ?? ''));
        if ($admNo !== '') {
            if (! preg_match('#^[A-Za-z0-9/\-]{1,20}$#', $admNo)) {
                throw new RuntimeException('Admission number can have letters, numbers, / and - (up to 20).');
            }
            if ($this->admissionNoTaken((int) $school['id'], $admNo)) {
                throw new RuntimeException('Admission number ' . $admNo . ' is already used in this school.');
            }
        } else {
            $admNo = $this->nextAdmissionNo($school, $year);
        }
        $roll = (int) ($student['roll_no'] ?? 0);
        if ($roll && $db->table('student_enrollments')->where(['section_id' => $section['id'], 'session_id' => $session['id'], 'roll_no' => $roll])->countAllResults()) {
            throw new RuntimeException('Roll number ' . $roll . ' is already taken in Class ' . $out['class'] . '.');
        }
        $details = $student['details'] ?? [];
        if (! empty($details['aadhaar_hash']) && $db->table('students')->where(['school_id' => $school['id'], 'aadhaar_hash' => $details['aadhaar_hash']])->countAllResults()) {
            throw new RuntimeException('A student with this Aadhaar number is already registered in this school.');
        }
        $stuPw   = self::password();
        $db->table('users')->insert([
            'school_id' => $school['id'], 'role_id' => $this->roleId('student'), 'username' => strtoupper($admNo), 'name' => trim($student['name']),
            'password_hash' => password_hash($stuPw, PASSWORD_DEFAULT), 'status' => 'Active', 'created_by' => $byUserId,
        ]);
        $stuUser = $db->insertID();
        $uid     = $this->nextUid();
        $db->table('students')->insert([
            'uid' => $uid, 'school_id' => $school['id'], 'user_id' => $stuUser, 'admission_no' => $admNo, 'name' => trim($student['name']),
            'gender' => $student['gender'], 'dob' => $student['dob'], 'admitted_on' => $student['admitted_on'] ?: date('Y-m-d'), 'status' => 'Active',
        ] + StudentFields::only(array_diff_key($details, array_flip(['name', 'gender', 'dob', 'admitted_on', 'status', 'uid', 'school_id', 'user_id', 'admission_no'])), 'students'));
        $studentId = $db->insertID();
        $db->table('student_guardians')->insert([
            'student_id' => $studentId, 'guardian_id' => $guardian['id'], 'relation' => $parent['relation'] ?? 'Father', 'is_primary' => 1, 'can_pickup' => 1, 'gets_alerts' => 1,
        ]);
        $yid = $this->nextYearlyId($school, $session);
        $db->table('student_enrollments')->insert([
            'student_yearly_id' => $yid, 'student_id' => $studentId, 'school_id' => $school['id'], 'session_id' => $session['id'],
            'class_id' => $section['class_id'], 'section_id' => $section['id'], 'roll_no' => $roll ?: $this->nextRoll((int) $section['id'], (int) $session['id']), 'status' => 'Studying',
        ]);
        $db->transComplete();

        return $out + ['student_id' => $studentId, 'student_name' => trim($student['name']), 'uid' => $uid, 'admission_no' => $admNo, 'yearly_id' => $yid,
            'student_login' => strtoupper($admNo), 'student_password' => $stuPw];
    }

    /** Is this admission no. (or its login) already used in the school? */
    public function admissionNoTaken(int $schoolId, string $admNo, int $exceptStudent = 0): bool
    {
        if ($this->db->table('students')->where(['school_id' => $schoolId, 'admission_no' => $admNo])->where('id <>', $exceptStudent)->countAllResults()) {
            return true;
        }
        $mine = $exceptStudent ? $this->db->table('students')->select('user_id')->where('id', $exceptStudent)->get()->getRow() : null;

        return $this->db->table('users')->where(['school_id' => $schoolId, 'username' => strtoupper($admNo)])->where('id <>', (int) ($mine->user_id ?? 0))->countAllResults() > 0;
    }

    /** Find a parent of this school by Aadhaar, with their children */
    public function findParentByAadhaar(int $schoolId, string $aadhaar): ?array
    {
        $d = self::aadhaar($aadhaar);
        if (! $d) {
            return null;
        }
        $g = $this->db->table('guardians')->where(['school_id' => $schoolId, 'aadhaar_hash' => self::aadhaarHash($d)])->get()->getRowArray();
        if ($g) {
            $g['children'] = $this->children((int) $g['id']);
        }

        return $g;
    }

    public function children(int $guardianId): array
    {
        return $this->db->query('SELECT st.*, sg.relation, e.student_yearly_id, e.roll_no, c.name class_name, sec.name section, e.session_id
            FROM student_guardians sg JOIN students st ON st.id = sg.student_id
            LEFT JOIN student_enrollments e ON e.id = (SELECT e2.id FROM student_enrollments e2 JOIN academic_sessions a2 ON a2.id = e2.session_id WHERE e2.student_id = st.id ORDER BY a2.start_year DESC LIMIT 1)
            LEFT JOIN classes c ON c.id = e.class_id LEFT JOIN sections sec ON sec.id = e.section_id
            WHERE sg.guardian_id = ? ORDER BY st.dob', [$guardianId])->getResultArray();
    }

    /** A student and their brothers / sisters (students who share a parent), the student first */
    public function siblings(int $studentId, int $schoolId): array
    {
        $rows = $this->db->query('SELECT st.*, IF(st.id = ?, "Self", "Sibling") relation, e.student_yearly_id, e.roll_no, c.name class_name, sec.name section, e.session_id
            FROM students st
            LEFT JOIN student_enrollments e ON e.id = (SELECT e2.id FROM student_enrollments e2 JOIN academic_sessions a2 ON a2.id = e2.session_id WHERE e2.student_id = st.id ORDER BY a2.start_year DESC LIMIT 1)
            LEFT JOIN classes c ON c.id = e.class_id LEFT JOIN sections sec ON sec.id = e.section_id
            WHERE st.school_id = ? AND (st.id = ? OR st.id IN (SELECT sg2.student_id FROM student_guardians sg1 JOIN student_guardians sg2 ON sg2.guardian_id = sg1.guardian_id WHERE sg1.student_id = ?))
            ORDER BY st.id = ? DESC, st.dob', [$studentId, $schoolId, $studentId, $studentId, $studentId])->getResultArray();

        return $rows;
    }
}
