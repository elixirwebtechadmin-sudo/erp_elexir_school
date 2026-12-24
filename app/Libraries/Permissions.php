<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Who may use which part of the school admin panel.
 *
 * School admins can use everything. Other staff (teachers, accountants…) get modules by their designation
 * (e.g. every "Accountant" gets Fee Management) and/or by a setting for that person, which wins over the designation.
 * Level "view" = open the pages; "full" = also add, change, collect, delete.
 */
class Permissions
{
    /** key => [label, menu groups / items it covers, request paths it covers (after /admin/), hint] */
    public const MODULES = [
        'dashboard'     => ['Dashboard', ['Dashboard'], ['#^(dashboard(/|$)|$)#'], 'School overview: fees, attendance, calendar'],
        'calendar'      => ['School Calendar', ['School Calendar'], ['#^calendar(/|$)#'], 'Events, celebrations, holidays'],
        'configuration' => ['Configuration', ['Configuration'], ['#^(config|school-profile|subjects|masters)(/|$)#'], 'School profile, sessions, classes, subjects, class / subject teachers, masters'],
        'admission'     => ['Admission', ['Admission Mgmt'], ['#^(admission|applications)(/|$)#'], 'Admission form, online applications'],
        'students'      => ['Students', ['Student Mgmt'], ['#^(students|import/students|idcards/(students|list/student|print/student|design/student))(/|$)#'], 'Add / view / bulk update students, import, houses, ID cards'],
        'staff'         => ['Staff', ['Staff Mgmt'], ['#^(staff|import/staff|logins-staff|idcards/(staff|list/staff|print/staff|design/staff))(/|$)#'], 'Staff records, designations, import, ID cards'],
        'promotion'     => ['Promotion', ['Promotion'], ['#^(promotion|staff-promotion)(/|$)#'], 'Student and staff promotion'],
        'fees'          => ['Fee Management', ['Fee Management'], ['#^fees(/|$)#'], 'Collect fees, receipts, structure, concessions, dues'],
        'fee_reports'   => ['Fee Reports', ['Fee Reports'], ['#^fee-reports(/|$)#'], 'Yearly / monthly fee, due, paid, daily collection, voucher, cancelled, headwise, concession and bus reports, U-DISE enrolment'],
        'activity_fees' => ['Activity Fees', ['Activity Fees'], ['#^activities(/|$)#'], 'Optional activities, collection, parent payments'],
        'transport'     => ['Transport', ['Transport Mgmt'], ['#^transport(/|$)#'], 'Areas, buses, trips, students, transport fees'],
        'hostel'        => ['Hostel', ['Hostel Mgmt'], ['#^hostel(/|$)#'], 'Buildings, rooms, beds, hostel fees'],
        'attendance'    => ['Attendance', ['Attendance Mgmt', 'Bus Attendance', 'Hostel Attendance'], ['#^attendance(/|$)#'], 'Class, bus and hostel attendance and reports'],
        'communication' => ['Communication', ['Communication'], ['#^comm(/|$)#'], 'Circulars, notices, homework, diary, messages'],
        'library'       => ['Library', ['Library Mgmt'], ['#^library(/|$)#'], 'Books, issue / return, e-books'],
        'exams'         => ['Exams & Hall Tickets', ['Exam Management'], ['#^exams(/|$)#'], 'Exams, subject / date of papers, exam timetable, hall tickets, marks, report card setup and printing'],
        'marks_entry'   => ['Marks Entry (own subjects)', ['Marks Entry', 'Co-Scholastic & Remarks'], ['#^exams/(marks|co)(/|$)#'], 'Subject teachers enter marks of only the subjects they teach (Configuration → Subject Teachers); class teachers enter co-scholastic grades & remarks of their class. Given automatically to every subject / class teacher – set “none” to stop it'],
        'marks_all'     => ['Marks Entry (all subjects)', ['Marks Entry', 'Co-Scholastic & Remarks'], ['#^exams/(marks|co)(/|$)#'], 'Special permission: enter and correct marks, co-scholastic grades and remarks of every subject and class'],
        'marks_unlock'  => ['Unlock Submitted Marks', ['Marks Entry'], ['#^exams/marks(/|$)#'], 'Special permission: see marks of every class and unlock final-submitted marks so the subject teacher can correct them (give “Marks Entry (all subjects)” too if this staff should also type marks)'],
        'leave_approve' => ['Staff Leave Requests', ['Leave Requests'], ['#^leave-requests(/|$)#'], 'Leave applied by staff in their portal; “full” = approve / reject'],
        'payroll'       => ['HR & Payroll', ['HR and Payroll', 'Salary Slip'], ['#^hr(/|$)#'], 'Leave, salary heads & structures, loans & advances, monthly salary, payment, reports, bank / EPF files'],
        'staff_connect' => ['Staff Chat (manage)', ['Staff Connect'], ['#^staff-chat(/|$)#'], 'Chat as the office, chat groups, chat log'],
        'syllabus'      => ['Syllabus & Class Diary', ['Syllabus'], ['#^syllabus(/|$)#'], 'Syllabus setup, progress, daily lesson report, lesson calendar; "full" can fill periods for any teacher'],
        'timetable'     => ['Timetable', ['Timetable Setup', 'Timetable'], ['#^tt(/|$)#'], 'Timetable setup, generate, edit, substitutes'],
        'misc'          => ['Misc. Account', ['Misc. Account'], ['#^misc(/|$)#'], 'Deposit / non-deposit items, purchase, sale, reports'],
        'tools'         => ['Tools Management', ['Tools Management'], ['#^inv(/|$)#'], 'Stores, items, purchases, assets, issue / return'],
        'reports'       => ['Activity Log', ['School Report'], ['#^activity(/|$)#'], 'Who did what in the panel'],
    ];

    /** Extra rights that are not a menu: key => [label, hint] (level is always "view" = allowed) */
    public const SPECIAL = [
        'phones' => ['View student & parent phone numbers', 'Without it, numbers show as •••••••210 in lists, profiles and exports'],
    ];

    /** Only school admins: giving these away would let someone give themselves more */
    public const ADMIN_ONLY = ['Login Mgmt', 'Roles & Permissions', 'App & Push'];

    /** Open to everyone who can use the panel */
    private const ALWAYS = ['#^(profile|my-session|m|my-periods)(/|$)#'];

    /** Lookups other pages read (GET only) */
    private const LOOKUPS = ['#^masters/list(/|$)#'];

    /** This request's permissions (set by the SchoolAuth filter; null = school admin, all allowed) */
    public static ?array $current = null;

    /** Sections this request's user may work with (null = all) */
    public static ?array $sections = null;

    public const SCOPES = ['all' => 'All classes', 'own' => 'Their class-teacher & subject-teacher sections', 'list' => 'Chosen classes & sections'];

    public function __construct(private BaseConnection $db)
    {
    }

    /** module => 'view'|'full' for a staff member (designation first, then their own settings) */
    public function forUser(int $schoolId, int $userId): array
    {
        $out = [];
        $des = (string) ($this->db->table('staff_profiles')->select('designation')->where('user_id', $userId)->get()->getRow()->designation ?? '');
        if ($des !== '') {
            foreach ($this->db->table('designation_permissions')->where(['school_id' => $schoolId, 'designation' => $des])->get()->getResultArray() as $r) {
                $out[$r['module']] = $r['level'];
            }
        }
        $none = [];
        foreach ($this->db->table('user_permissions')->where('user_id', $userId)->get()->getResultArray() as $r) {
            $r['level'] === 'none' && $none[$r['module']] = 1;
            if ($r['level'] === 'none') {
                unset($out[$r['module']]);
            } else {
                $out[$r['module']] = $r['level'];
            }
        }

        // subject / class teachers enter marks for their own subjects without being given the module (unless switched off for them)
        if (! isset($out['marks_entry']) && ! isset($none['marks_entry'])
            && ($this->db->table('subject_teachers')->where(['school_id' => $schoolId, 'user_id' => $userId])->countAllResults()
                || $this->db->table('class_teachers')->where(['school_id' => $schoolId, 'user_id' => $userId])->countAllResults())) {
            $out['marks_entry'] = 'full';
        }

        return array_intersect_key($out, self::MODULES + self::SPECIAL);
    }

    /** May this request's user see students' / parents' phone numbers? */
    public static function phonesVisible(): bool
    {
        return self::$current === null || isset(self::$current['phones']);
    }

    public static function maskPhone(?string $p): ?string
    {
        $d = preg_replace('/\D/', '', (string) $p);

        return $d === '' ? $p : str_repeat('•', max(0, strlen($d) - 3)) . substr($d, -3);
    }

    /** Hide phone numbers in a student / parent row unless allowed ("phone" only where the row is a student's) */
    public static function maskRow(array $r): array
    {
        if (self::phonesVisible()) {
            return $r;
        }
        $student = isset($r['admission_no']) || isset($r['enrollment_id']) || isset($r['father_name']) || isset($r['buyer_type']);
        foreach ($r as $k => $v) {
            if (is_string($v) && $v !== '' && (preg_match('/^(father|mother|guardian|parent|buyer|student|alt|emergency)_?(phone|mobile|whatsapp)|whatsapp(_no)?$/', $k) || ($student && in_array($k, ['phone', 'mobile'], true)))) {
                $r[$k] = self::maskPhone($v);
            }
        }

        return $r;
    }

    /** Section ids a staff member may work with in their working session; null = all */
    public function sectionsFor(int $schoolId, int $userId): ?array
    {
        $u = $this->db->table('users')->select('class_scope, work_session_id')->where('id', $userId)->get()->getRow();
        if (! $u || $u->class_scope === 'all') {
            return null;
        }
        if ($u->class_scope === 'list') {
            return array_map('intval', array_column($this->db->table('user_sections')->select('section_id')->where('user_id', $userId)->get()->getResultArray(), 'section_id'));
        }
        $ses = (int) ($u->work_session_id ?: ((new SchoolService($this->db))->schoolSession($schoolId)['id'] ?? 0));

        return array_map('intval', array_column($this->db->query('SELECT section_id FROM class_teachers WHERE school_id = ? AND session_id = ? AND user_id = ?
            UNION SELECT section_id FROM subject_teachers WHERE school_id = ? AND session_id = ? AND user_id = ?', [$schoolId, $ses, $userId, $schoolId, $ses, $userId])->getResultArray(), 'section_id'));
    }

    /** Limit a query to the allowed sections ($col e.g. "e.section_id"); no-op for full access */
    public static function scope($builder, string $col)
    {
        if (self::$sections !== null) {
            self::$sections ? $builder->whereIn($col, self::$sections) : $builder->where('1 = 0', null, false);
        }

        return $builder;
    }

    /** SQL fragment for raw queries: " AND e.section_id IN (…)" */
    public static function scopeSql(string $col): string
    {
        if (self::$sections === null) {
            return '';
        }

        return self::$sections ? ' AND ' . $col . ' IN (' . implode(',', array_map('intval', self::$sections)) . ')' : ' AND 1 = 0';
    }

    public static function sectionAllowed(?int $sectionId): bool
    {
        return self::$sections === null || in_array((int) $sectionId, self::$sections, true);
    }

    /** The module a request path belongs to ('*' = open to all panel users, null = school admins only) */
    public static function moduleFor(string $path, bool $isGet): ?string
    {
        foreach (self::ALWAYS as $re) {
            if (preg_match($re, $path)) {
                return '*';
            }
        }
        if ($isGet) {
            foreach (self::LOOKUPS as $re) {
                if (preg_match($re, $path)) {
                    return '*';
                }
            }
        }
        foreach (self::MODULES as $k => $m) {
            foreach ($m[2] as $re) {
                if (preg_match($re, $path)) {
                    return $k;
                }
            }
        }

        return null;
    }

    /** Every module whose paths cover a request path (a page can belong to more than one, e.g. marks entry) */
    public static function modulesFor(string $path): array
    {
        $out = [];
        foreach (self::MODULES as $k => $m) {
            foreach ($m[2] as $re) {
                if (preg_match($re, $path)) {
                    $out[] = $k;
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * The best level the current user has for a path: 'full' | 'view' | null (no access); '*' = open to all panel users.
     * Admins (no $current) always get 'full'.
     */
    public static function levelForPath(string $path, bool $isGet): ?string
    {
        if (self::$current === null) {
            return 'full';
        }
        if (self::moduleFor($path, $isGet) === '*') {
            return '*';
        }
        $best = null;
        foreach (self::modulesFor($path) as $k) {
            $l = self::$current[$k] ?? null;
            $l === 'full' && $best = 'full';
            $l === 'view' && $best === null && $best = 'view';
        }

        return $best;
    }

    /** May the current user open this page (menu items are shown only when they can) */
    public static function pathAllowed(string $path): bool
    {
        $path = trim((string) preg_replace('/[#?].*$/', '', $path), '/');

        return self::levelForPath($path, true) !== null;
    }

    /** May the current request's user see this menu group / item? */
    public static function menuAllowed(string $label): bool
    {
        if (self::$current === null) {
            return true;
        }
        if ($label === 'My Profile' || $label === 'My Periods') {
            return true;
        }
        if (in_array($label, self::ADMIN_ONLY, true)) {
            return false;
        }
        foreach (self::MODULES as $k => $m) {
            if (in_array($label, $m[1], true)) {
                return isset(self::$current[$k]);
            }
        }

        return false;
    }

    /** A menu item inside a group: its own module if it has one, else the group's */
    public static function itemAllowed(string $label, bool $group): bool
    {
        if (self::$current === null) {
            return true;
        }
        if (in_array($label, self::ADMIN_ONLY, true)) {
            return false;
        }
        foreach (self::MODULES as $k => $m) {
            if (in_array($label, $m[1], true) && isset(self::$current[$k])) {
                return true;
            }
        }

        return $group;
    }

    /** First page a staff member can open (when the dashboard isn't theirs) */
    public static function firstPath(array $perms): ?string
    {
        $first = [
            'dashboard' => '', 'calendar' => 'calendar', 'configuration' => 'config', 'admission' => 'admission', 'students' => 'students', 'staff' => 'staff', 'promotion' => 'promotion',
            'fees' => 'fees/collect', 'activity_fees' => 'activities/collect', 'transport' => 'transport/report', 'hostel' => 'hostel/students', 'attendance' => 'attendance/mark/class',
            'communication' => 'comm/compose', 'library' => 'library/issue', 'staff_connect' => 'staff-chat', 'timetable' => 'tt/view/class', 'syllabus' => 'syllabus/progress', 'payroll' => 'hr/salary', 'leave_approve' => 'leave-requests', 'exams' => 'exams/tickets', 'marks_entry' => 'exams/marks', 'marks_all' => 'exams/marks', 'marks_unlock' => 'exams/marks', 'fee_reports' => 'fee-reports/daily', 'misc' => 'misc/sale', 'tools' => 'inv/issue', 'reports' => 'activity',
        ];
        foreach (array_keys(self::MODULES) as $k) {
            if (isset($perms[$k])) {
                return $first[$k];
            }
        }

        return null;
    }

    public static function levelOf(string $module): ?string
    {
        return self::$current === null ? 'full' : (self::$current[$module] ?? null);
    }
}
