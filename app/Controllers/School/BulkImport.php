<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
use App\Libraries\StudentFields;
use RuntimeException;

/**
 * Bulk insert of students and staff from Excel.
 * The sheet is read in the browser; every row is checked here first (check), then saved in small batches (run).
 *
 * Students: each row is admitted like Add student. Parents are matched by mobile number: rows with the same parent
 * mobile, or a mobile that already belongs to a parent of the school, become siblings under one parent login.
 * Staff: each row is added like Add staff (no password yet; set it in Login Mgmt → Staff Logins).
 */
class BulkImport extends BaseSchool
{
    public const STUDENT_COLS = [
        'admission_no'      => ['Admission No', ['admission no', 'adm no', 'admission number', 'admn no', 'gr no', 'sr no admission']],
        'name'              => ['Student Name', ['student name', 'name', 'student', 'full name', 'name of student', 'student full name'], true],
        'gender'            => ['Gender', ['gender', 'sex'], true],
        'dob'               => ['Date of Birth', ['date of birth', 'dob', 'birth date', 'birthdate', 'd o b'], true],
        'class'             => ['Class', ['class', 'std', 'standard', 'grade', 'class name'], true],
        'section'           => ['Section', ['section', 'div', 'division', 'sec']],
        'roll_no'           => ['Roll No', ['roll no', 'roll', 'roll number']],
        'admitted_on'       => ['Admission Date', ['admission date', 'date of admission', 'admitted on', 'doa', 'joining date']],
        'admission_type'    => ['Admission Type', ['admission type', 'new old', 'student type', 'new or old']],
        'father_name'       => ['Father Name', ['father name', 'fathers name', 'father', 'name of father']],
        'father_phone'      => ['Father Mobile', ['father mobile', 'father phone', 'fathers mobile', 'father contact', 'father mobile no', 'mobile', 'mobile no', 'phone', 'contact no', 'parent mobile']],
        'father_email'      => ['Father Email', ['father email', 'fathers email', 'email', 'parent email']],
        'father_occupation' => ['Father Occupation', ['father occupation', 'fathers occupation', 'occupation']],
        'father_aadhaar'    => ['Father Aadhaar', ['father aadhaar', 'father aadhar', 'fathers aadhaar']],
        'mother_name'       => ['Mother Name', ['mother name', 'mothers name', 'mother', 'name of mother']],
        'mother_phone'      => ['Mother Mobile', ['mother mobile', 'mother phone', 'mothers mobile', 'mother contact', 'mother mobile no']],
        'mother_email'      => ['Mother Email', ['mother email', 'mothers email']],
        'mother_occupation' => ['Mother Occupation', ['mother occupation', 'mothers occupation']],
        'mother_aadhaar'    => ['Mother Aadhaar', ['mother aadhaar', 'mother aadhar', 'mothers aadhaar']],
        'login_parent'      => ['Parent Login', ['parent login', 'login parent', 'login for']],
        'religion'          => ['Religion', ['religion']],
        'category'          => ['Category', ['category', 'caste category', 'social category']],
        'caste'             => ['Caste', ['caste']],
        'sub_caste'         => ['Sub-caste', ['sub caste', 'subcaste']],
        'blood_group'       => ['Blood Group', ['blood group', 'blood']],
        'mother_tongue'     => ['Mother Tongue', ['mother tongue']],
        'nationality'       => ['Nationality', ['nationality']],
        'aadhaar_no'        => ['Student Aadhaar', ['student aadhaar', 'student aadhar', 'aadhaar', 'aadhar', 'aadhaar no', 'aadhar no', 'uid']],
        'address'           => ['Address', ['address', 'residential address', 'home address']],
        'pincode'           => ['Pincode', ['pincode', 'pin code', 'pin']],
        'register_no'       => ['Register No', ['register no', 'reg no', 'registration no']],
        'sts_no'            => ['STS No', ['sts no', 'sats no', 'sts']],
        'previous_school'   => ['Previous School', ['previous school', 'last school']],
        'previous_class'    => ['Previous Class', ['previous class', 'last class']],
        'apl_bpl'           => ['APL/BPL', ['apl bpl', 'apl', 'bpl']],
        'transport'         => ['Transport', ['transport', 'school bus', 'bus']],
        'area'              => ['Area', ['area', 'locality', 'village']],
    ];

    public const STAFF_COLS = [
        'employee_code'       => ['Staff ID', ['staff id', 'employee code', 'emp code', 'employee id', 'emp id', 'staff code']],
        'name'                => ['Name', ['name', 'staff name', 'employee name', 'full name'], true],
        'gender'              => ['Gender', ['gender', 'sex'], true],
        'phone'               => ['Mobile', ['mobile', 'mobile no', 'phone', 'phone no', 'contact no', 'contact'], true],
        'email'               => ['Email', ['email', 'email id', 'mail']],
        'designation'         => ['Designation', ['designation', 'post', 'position'], true],
        'staff_category'      => ['Staff Type', ['staff type', 'staff category', 'teaching non teaching', 'type']],
        'department'          => ['Department', ['department', 'dept']],
        'qualification'       => ['Qualification', ['qualification', 'education']],
        'dob'                 => ['Date of Birth', ['date of birth', 'dob', 'birth date']],
        'doj'                 => ['Date of Joining', ['date of joining', 'doj', 'joining date', 'joined on']],
        'blood_group'         => ['Blood Group', ['blood group', 'blood']],
        'whatsapp_no'         => ['WhatsApp', ['whatsapp', 'whatsapp no']],
        'spouse_name'         => ['Spouse Name', ['spouse name', 'spouse', 'husband wife name']],
        'address'             => ['Address', ['address']],
        'aadhaar_no'          => ['Aadhaar', ['aadhaar', 'aadhar', 'aadhaar no', 'aadhar no']],
        'pan'                 => ['PAN', ['pan', 'pan no']],
        'uan'                 => ['UAN', ['uan', 'uan no', 'pf uan']],
        'bank_name'           => ['Bank Name', ['bank name', 'bank']],
        'bank_account'        => ['Bank Account', ['bank account', 'account no', 'bank account no', 'a c no']],
        'ifsc'                => ['IFSC', ['ifsc', 'ifsc code']],
        'payment_mode'        => ['Payment Mode', ['payment mode', 'mode of payment', 'salary mode']],
        'employment_category' => ['Employment Category', ['employment category', 'emp category']],
    ];

    /** Date columns: the browser turns Excel date cells into yyyy-mm-dd */
    public const DATE_COLS = ['dob', 'admitted_on', 'doj'];

    /** Designations that default to Non-Teaching when Staff Type is empty */
    protected const NON_TEACHING = ['driver', 'conductor', 'peon', 'security', 'cook', 'office staff', 'accountant', 'cashier', 'bus owner', 'non teaching staff', 'clerk', 'helper', 'attendant', 'ayah', 'sweeper', 'gardener', 'watchman'];

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    /* ------------------------------------------------------------------ pages */

    public function students(string $slug)
    {
        $sessions = $this->db->query('SELECT a.id, a.label, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? AND ss.is_active = 1 ORDER BY a.start_year', [$this->sid()])->getResultArray();
        $ses = (int) ($this->session['id'] ?? 0);

        return $this->render('bulk_import', ['title' => 'Import Students', 'page' => 'imp-students', 'kind' => 'students', 'cols' => self::STUDENT_COLS, 'sessions' => $sessions,
            'lists' => $this->studentLists($ses)]);
    }

    public function staff(string $slug)
    {
        return $this->render('bulk_import', ['title' => 'Import Staff', 'page' => 'imp-staff', 'kind' => 'staff', 'cols' => self::STAFF_COLS, 'sessions' => [],
            'lists' => ['Designation' => array_column($this->designations(), 'name'), 'Gender' => ['Male', 'Female', 'Other'], 'Staff Type' => ['Teaching', 'Non-Teaching'],
                'Payment Mode' => Staff::PAYMENT_MODES, 'Employment Category' => Staff::EMP_CATEGORIES, 'Blood Group' => StudentFields::BLOOD]]);
    }

    /** Allowed values shown on the page and in the template's second sheet */
    protected function studentLists(int $ses): array
    {
        $o = StudentFields::options($this->sid());

        return ['Class' => array_map(static fn ($s) => $s['class_name'] . ' ' . $s['name'], $this->sections($ses)), 'Gender' => $o['gender'], 'Religion' => $o['religion'], 'Category' => $o['category'],
            'Admission Type' => ['New', 'Old'], 'Parent Login' => ['Father', 'Mother'], 'Blood Group' => StudentFields::BLOOD, 'APL/BPL' => ['None', 'APL', 'BPL'], 'Transport' => ['Yes', 'No']];
    }

    /* ------------------------------------------------------------------ helpers */

    protected function input(): array
    {
        $rows = json_decode((string) $this->request->getPost('rows'), true);

        return is_array($rows) ? array_slice($rows, 0, 3000) : [];
    }

    protected static function t($v, int $max = 255): ?string
    {
        $v = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $v)));

        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    /** Class names: "Class 1", "STD I", "1st", "I" → "1"; "Nursery" stays */
    protected static function normClass(string $c): string
    {
        $c = strtolower(trim($c));
        $c = preg_replace('/^(class|std\.?|standard|grade|cls)\s*/', '', $c);
        $c = preg_replace('/(\d+)(st|nd|rd|th)$/', '$1', $c);
        $c = trim(str_replace(['.', '_'], ' ', $c));
        $roman = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4, 'v' => 5, 'vi' => 6, 'vii' => 7, 'viii' => 8, 'ix' => 9, 'x' => 10, 'xi' => 11, 'xii' => 12];

        return (string) ($roman[$c] ?? preg_replace('/\s+/', ' ', $c));
    }

    protected function sections(int $ses): array
    {
        return $this->db->query('SELECT sec.id, sec.class_id, sec.name, c.name class_name, COALESCE(x.capacity, sec.capacity) cap,
                (SELECT COUNT(*) FROM student_enrollments e WHERE e.section_id = sec.id AND e.session_id = ?) students
            FROM sections sec JOIN classes c ON c.id = sec.class_id
            JOIN session_classes sc ON sc.class_id = c.id AND sc.session_id = ? AND sc.is_active = 1
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            WHERE c.school_id = ? ORDER BY c.sort_order, c.id, sec.name', [$ses, $ses, $ses, $this->sid()])->getResultArray();
    }

    protected function designations(): array
    {
        return $this->db->table('designations')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order, name')->get()->getResultArray();
    }

    protected static function gender(?string $g, array $allowed): ?string
    {
        $k = strtolower(trim((string) $g));
        $k = ['m' => 'male', 'boy' => 'male', 'b' => 'male', 'f' => 'female', 'girl' => 'female', 'g' => 'female', 'o' => 'other', 'transgender' => 'other'][$k] ?? $k;
        foreach ($allowed as $a) {
            if (strtolower($a) === $k) {
                return $a;
            }
        }

        return null;
    }

    /** Match a value to a list ignoring case and spaces/dots ("obc", "O.B.C." → "OBC") */
    protected static function pick(?string $v, array $list): ?string
    {
        $n = static fn ($s) => strtolower(preg_replace('/[\s.\-]/', '', (string) $s));
        foreach ($list as $a) {
            if ($n($a) === $n($v)) {
                return $a;
            }
        }

        return null;
    }

    protected static function blood(?string $v): ?string
    {
        $b = strtoupper(preg_replace('/\s+/', '', (string) $v));
        $b = str_replace(['POSITIVE', 'NEGATIVE', 'VE'], ['+', '-', ''], $b);
        $b = preg_replace('/^(AB|A|B|O)(POS)$/', '$1+', $b);
        $b = preg_replace('/^(AB|A|B|O)(NEG)$/', '$1-', $b);

        return in_array($b, StudentFields::BLOOD, true) ? $b : null;
    }

    protected static function yes(?string $v): ?int
    {
        $v = strtolower(trim((string) $v));

        return $v === '' ? 0 : (in_array($v, ['yes', 'y', '1', 'true', 'bus', 'school bus'], true) ? 1 : (in_array($v, ['no', 'n', '0', 'false', 'own', 'self'], true) ? 0 : null));
    }

    protected static function date($v): ?string
    {
        return SchoolCalendar::date((string) $v);
    }

    /** After a failed row: close any open transaction and clear the failure flag, so the next row saves normally */
    protected function cleanTx(): void
    {
        $guard = 0;
        while ($this->db->transDepth > 0 && $guard++ < 10) {
            $this->db->transRollback();
        }
        $this->db->resetTransStatus();
        $this->db->transException(false);
    }

    protected function forgetDash(): void
    {
        foreach (['school_dash_', 'dash_top_', 'dash_detail_', 'dash_att_'] as $p) {
            try {
                cache()->deleteMatching($p . $this->sid() . '_*');
            } catch (\Throwable) {
            }
        }
    }

    /* ------------------------------------------------------------------ students */

    /** Session the import goes into (an active session of the school; default the current one) */
    protected function targetSession(): ?array
    {
        $id = (int) $this->request->getPost('session_id') ?: (int) ($this->session['id'] ?? 0);

        return $this->db->query('SELECT a.* FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? AND ss.session_id = ? AND ss.is_active = 1', [$this->sid(), $id])->getRowArray();
    }

    /**
     * Check student rows against the school (and each other).
     * Returns per row: row, errors[], status ok|exists, note, plan (what admit() needs).
     */
    protected function checkStudents(array $rows, array $ses, string $defaultType): array
    {
        $sid  = $this->sid();
        $opts = StudentFields::options($sid);
        $secs = $this->sections((int) $ses['id']);
        $byKey = $byClass = [];
        foreach ($secs as $s) {
            $byKey[self::normClass($s['class_name']) . '|' . strtolower(trim($s['name']))] = $s;
            $byClass[self::normClass($s['class_name'])][] = $s;
        }
        $count = array_column($secs, 'students', 'id');
        $admTaken = [];
        foreach ($this->db->query('SELECT UPPER(admission_no) a FROM students WHERE school_id = ? UNION SELECT UPPER(username) FROM users WHERE school_id = ?', [$sid, $sid])->getResultArray() as $r) {
            $admTaken[$r['a']] = true;
        }
        $rollTaken = [];
        foreach ($this->db->query('SELECT section_id, roll_no FROM student_enrollments WHERE school_id = ? AND session_id = ?', [$sid, $ses['id']])->getResultArray() as $r) {
            $rollTaken[$r['section_id'] . '|' . $r['roll_no']] = true;
        }
        $guard = array_column($this->db->query('SELECT id, name, phone, aadhaar_hash FROM guardians WHERE school_id = ?', [$sid])->getResultArray(), null, 'phone');
        $guardByHash = [];
        foreach ($guard as $g) {
            $g['aadhaar_hash'] && $guardByHash[$g['aadhaar_hash']] = $g['phone'];
        }
        $otherPhones = [];   // logins that are not parents (staff, admin) keep their mobile in users.phone, which must stay unique
        foreach ($this->db->query('SELECT u.phone FROM users u JOIN roles r ON r.id = u.role_id WHERE u.school_id = ? AND u.phone IS NOT NULL AND r.role_key <> "parent"', [$sid])->getResultArray() as $r) {
            $otherPhones[$r['phone']] = true;
        }
        $stuAadhaar = [];
        $existing   = [];
        foreach ($this->db->query('SELECT name, dob, father_phone, mother_phone, aadhaar_hash, admission_no FROM students WHERE school_id = ?', [$sid])->getResultArray() as $r) {
            $r['aadhaar_hash'] && $stuAadhaar[$r['aadhaar_hash']] = $r['admission_no'];
            foreach (['father_phone', 'mother_phone'] as $k) {
                $r[$k] && $existing[mb_strtolower(trim($r['name'])) . '|' . $r['dob'] . '|' . $r[$k]] = $r['admission_no'];
            }
        }
        $fileAdm = $fileRoll = $fileAad = $fileParent = [];
        $out = [];
        foreach ($rows as $i => $r) {
            $r    = is_array($r) ? $r : [];
            $rn   = (int) ($r['_row'] ?? 0) ?: $i + 2;
            $err  = [];
            $t    = static fn ($k, $m = 255) => self::t($r[$k] ?? '', $m);
            // the common clean-up (mobiles, Aadhaar → secure code + last 4, emails…)
            $p = [];
            foreach (array_keys(self::STUDENT_COLS) as $k) {
                $p[$k] = $t($k);
            }
            $p['dob']         = $p['dob'] !== null ? (self::date($p['dob']) ?? '!') : null;
            $p['admitted_on'] = $p['admitted_on'] !== null ? (self::date($p['admitted_on']) ?? '!') : null;
            $raw = $p;
            $p['gender'] = self::gender($raw['gender'], $opts['gender']);
            $p['religion'] = $raw['religion'] !== null ? self::pick($raw['religion'], $opts['religion']) : null;
            $p['category'] = $raw['category'] !== null ? self::pick($raw['category'], $opts['category']) : null;
            $p['blood_group'] = $raw['blood_group'] !== null ? self::blood($raw['blood_group']) : null;
            $p['nationality'] = $raw['nationality'] === null ? 'Indian' : (strtolower($raw['nationality']) === 'indian' ? 'Indian' : 'Other');
            $p['apl_bpl'] = $raw['apl_bpl'] === null ? null : self::pick($raw['apl_bpl'], ['None', 'APL', 'BPL']);
            $tr = self::yes($raw['transport']);
            $p['transport'] = (string) ($tr ?? 0);
            $p['pincode'] = $raw['pincode'] !== null ? preg_replace('/\D/', '', $raw['pincode']) : null;

            $raw['name'] === null && $err[] = 'Student name is empty';
            $raw['gender'] === null ? $err[] = 'Gender is empty' : (! $p['gender'] && $err[] = 'Gender “' . $raw['gender'] . '” is not one of ' . implode(', ', $opts['gender']));
            $raw['dob'] === null ? $err[] = 'Date of birth is empty' : ($p['dob'] === '!' ? $err[] = 'Date of birth “' . $raw['dob'] . '” is not a date' : ($p['dob'] >= date('Y-m-d') && $err[] = 'Date of birth is not in the past'));
            $p['admitted_on'] === '!' && $err[] = 'Admission date “' . $raw['admitted_on'] . '” is not a date';
            $raw['religion'] !== null && ! $p['religion'] && $err[] = 'Religion “' . $raw['religion'] . '” is not in the list';
            $raw['category'] !== null && ! $p['category'] && $err[] = 'Category “' . $raw['category'] . '” is not in the list';
            $raw['blood_group'] !== null && ! $p['blood_group'] && $err[] = 'Blood group “' . $raw['blood_group'] . '” is not valid';
            $raw['apl_bpl'] !== null && ! $p['apl_bpl'] && $err[] = 'APL/BPL must be None, APL or BPL';
            $tr === null && $err[] = 'Transport must be Yes or No';
            $p['pincode'] !== null && strlen($p['pincode']) !== 6 && $err[] = 'Pincode must be 6 digits';
            foreach (['father_email', 'mother_email'] as $k) {
                $p[$k] !== null && ! filter_var($p[$k], FILTER_VALIDATE_EMAIL) && $err[] = ucfirst(strtok($k, '_')) . '’s email is not valid';
            }
            try {
                $d = StudentFields::data($p);
            } catch (RuntimeException $e) {
                $d = null;
                $map = ['father_phone' => 'Father mobile', 'mother_phone' => 'Mother mobile', 'aadhaar_no' => 'Student Aadhaar', 'father_aadhaar' => 'Father Aadhaar', 'mother_aadhaar' => 'Mother Aadhaar', 'dob' => 'Date of birth', 'registered_on' => 'Registration date'];
                foreach ((array) json_decode($e->getMessage(), true) as $k => $m) {
                    if ($k === 'dob') {
                        continue;   // already reported above
                    }
                    $err[] = ($map[$k] ?? $k) . ': ' . rtrim($m, '.');
                }
            }

            // class and section ("1", "Class I", "1-A" in the Class column…)
            $cls = $raw['class'];
            $sec = null;
            if ($cls === null) {
                $err[] = 'Class is empty';
            } else {
                $secName = $raw['section'];
                if ($secName === null && preg_match('/^(.+?)[\s\-\/]+([A-Za-z])$/', $cls, $m) && isset($byKey[self::normClass($m[1]) . '|' . strtolower($m[2])])) {
                    [$cls, $secName] = [$m[1], $m[2]];
                }
                $nc = self::normClass($cls);
                if ($secName !== null) {
                    $sec = $byKey[$nc . '|' . strtolower($secName)] ?? null;
                    ! $sec && $err[] = 'Class ' . $raw['class'] . ' section ' . $secName . ' is not running in ' . $ses['label'];
                } elseif (count($byClass[$nc] ?? []) === 1) {
                    $sec = $byClass[$nc][0];
                } else {
                    $err[] = isset($byClass[$nc]) ? 'Class ' . $raw['class'] . ' has ' . count($byClass[$nc]) . ' sections; fill in the Section' : 'Class ' . $raw['class'] . ' is not running in ' . $ses['label'];
                }
            }
            if ($sec && $sec['cap'] && ($count[$sec['id']] ?? 0) >= $sec['cap']) {
                $err[] = 'Class ' . $sec['class_name'] . '-' . $sec['name'] . ' is full (' . $sec['cap'] . ' students)';
            }
            // admission number
            $adm = $raw['admission_no'] !== null ? strtoupper($raw['admission_no']) : null;
            if ($adm !== null) {
                if (! preg_match('#^[A-Z0-9/\-]{1,20}$#', $adm)) {
                    $err[] = 'Admission no. can have letters, numbers, / and - (up to 20)';
                } elseif (isset($fileAdm[$adm])) {
                    $err[] = 'Admission no. ' . $adm . ' is also on row ' . $fileAdm[$adm];
                }
            }
            $type = $raw['admission_type'] === null ? ($adm === null ? 'New' : $defaultType) : self::pick($raw['admission_type'], ['New', 'Old']);
            ! $type && $err[] = 'Admission type must be New or Old';
            $type === 'Old' && $adm === null && $err[] = 'An old student needs their admission no.';
            // roll number
            $roll = $raw['roll_no'] !== null ? (ctype_digit($raw['roll_no']) ? (int) $raw['roll_no'] : -1) : 0;
            if ($roll < 0 || $roll > 999) {
                $err[] = 'Roll no. must be a number up to 999';
                $roll = 0;
            } elseif ($roll && $sec) {
                $rk = $sec['id'] . '|' . $roll;
                isset($rollTaken[$rk]) && $err[] = 'Roll no. ' . $roll . ' is already taken in ' . $sec['class_name'] . '-' . $sec['name'];
                isset($fileRoll[$rk]) && $err[] = 'Roll no. ' . $roll . ' in ' . $sec['class_name'] . '-' . $sec['name'] . ' is also on row ' . $fileRoll[$rk];
            }
            // parent login: Father or Mother (default: father when his mobile is given)
            $who = $raw['login_parent'] !== null ? strtolower(self::pick($raw['login_parent'], ['Father', 'Mother']) ?? '') : (($d['father_phone'] ?? null) ? 'father' : 'mother');
            $raw['login_parent'] !== null && $who === '' && $err[] = 'Parent Login must be Father or Mother';
            $phone = $who ? ($d[$who . '_phone'] ?? null) : null;
            $pname = $who ? $raw[$who . '_name'] : null;
            $pHash = $who ? ($d[$who . '_aadhaar_hash'] ?? null) : null;
            $note  = '';
            $guardian = null;
            if ($d && $who) {
                if (! $phone) {
                    $err[] = ($raw['father_phone'] === null && $raw['mother_phone'] === null) ? 'Give the father’s or mother’s mobile (it becomes the parent login)' : 'The ' . $who . '’s mobile is empty (Parent Login is ' . ucfirst($who) . ')';
                } elseif (isset($guard[$phone])) {
                    $guardian = $guard[$phone];
                    $pHash && $guardian['aadhaar_hash'] && $guardian['aadhaar_hash'] !== $pHash && $err[] = 'Mobile ' . $phone . ' belongs to parent ' . $guardian['name'] . ' but the Aadhaar is different';
                    $note = 'Sibling: joins parent ' . $guardian['name'] . ' (' . $phone . ')';
                } elseif (isset($fileParent[$phone])) {
                    $note = 'Sibling of row ' . $fileParent[$phone]['row'] . ' (same parent mobile)';
                    $pHash && $fileParent[$phone]['hash'] && $fileParent[$phone]['hash'] !== $pHash && $err[] = 'Same parent mobile as row ' . $fileParent[$phone]['row'] . ' but a different Aadhaar';
                } else {
                    $pname === null && $err[] = 'The ' . $who . '’s name is empty (they get the parent login)';
                    isset($otherPhones[$phone]) && $err[] = 'Mobile ' . $phone . ' is already used by a staff login';
                    $pHash && isset($guardByHash[$pHash]) && $err[] = 'The ' . $who . '’s Aadhaar belongs to the parent with mobile ' . $guardByHash[$pHash];
                    $note = 'New parent login: ' . $phone;
                }
            }
            if (! empty($d['aadhaar_hash'])) {
                isset($stuAadhaar[$d['aadhaar_hash']]) && $err[] = 'A student with this Aadhaar is already in the school (' . $stuAadhaar[$d['aadhaar_hash']] . ')';
                isset($fileAad[$d['aadhaar_hash']]) && $err[] = 'Student Aadhaar is also on row ' . $fileAad[$d['aadhaar_hash']];
            }
            // already in the school? (same name, date of birth and parent mobile, or the admission no.)
            $exists = null;
            if ($raw['name'] !== null && $p['dob'] && $p['dob'] !== '!') {
                foreach (['father_phone', 'mother_phone'] as $k) {
                    if (! empty($d[$k]) && isset($existing[mb_strtolower($raw['name']) . '|' . $p['dob'] . '|' . $d[$k]])) {
                        $exists = $existing[mb_strtolower($raw['name']) . '|' . $p['dob'] . '|' . $d[$k]];
                    }
                }
            }
            if (! $exists && $adm !== null && isset($admTaken[$adm])) {
                $exists = $this->db->table('students')->where(['school_id' => $sid, 'admission_no' => $adm])->countAllResults() ? $adm : null;
                ! $exists && $err[] = 'Admission no. ' . $adm . ' is already used as a login';
            }
            $err = array_values(array_unique($err));
            $ok  = ! $err;
            if ($ok && ! $exists) {   // reserve what this row takes, for the rows after it
                $adm !== null && $fileAdm[$adm] = $rn;
                $roll && $fileRoll[$sec['id'] . '|' . $roll] = $rn;
                ! empty($d['aadhaar_hash']) && $fileAad[$d['aadhaar_hash']] = $rn;
                ! $guardian && ! isset($fileParent[$phone]) && $fileParent[$phone] = ['row' => $rn, 'hash' => $pHash];
                $count[$sec['id']] = ($count[$sec['id']] ?? 0) + 1;
            }
            $out[] = ['row' => $rn, 'errors' => $err, 'exists' => $err ? null : $exists, 'note' => $exists && ! $err ? 'Already in the school (' . $exists . ')' : $note,
                'show' => ['name' => $raw['name'], 'class' => $sec ? $sec['class_name'] . '-' . $sec['name'] : ($raw['class'] . ($raw['section'] ? '-' . $raw['section'] : '')),
                    'adm' => $adm ?? 'Auto', 'type' => $type, 'parent' => $pname, 'mobile' => $phone],
                'plan' => $ok && ! $exists ? ['d' => $d, 'sec' => (int) $sec['id'], 'adm' => $adm ?? '', 'roll' => $roll, 'type' => $type, 'admitted_on' => $p['admitted_on'],
                    'who' => $who, 'phone' => $phone, 'pname' => $pname, 'aadhaar' => $who ? preg_replace('/\D/', '', (string) $raw[$who . '_aadhaar']) : '',
                    'email' => $who ? $d[$who . '_email'] : null, 'occupation' => $who ? $d[$who . '_occupation'] : null] : null];
        }

        return $out;
    }

    public function studentsCheck(string $slug)
    {
        $ses = $this->targetSession();
        if (! $ses) {
            return $this->json(['error' => 'Choose a session that is switched on.']);
        }
        $res = $this->checkStudents($this->input(), $ses, $this->request->getPost('default_type') === 'New' ? 'New' : 'Old');

        return $this->json(['rows' => array_map(static fn ($r) => array_diff_key($r, ['plan' => 1]), $res)] + $this->tally($res));
    }

    protected function tally(array $res): array
    {
        return ['ready' => count(array_filter($res, static fn ($r) => ! $r['errors'] && ! $r['exists'])), 'exists' => count(array_filter($res, static fn ($r) => $r['exists'])),
            'bad' => count(array_filter($res, static fn ($r) => (bool) $r['errors']))];
    }

    /** Admit one batch of rows (the browser sends about 25 at a time); returns the new logins for the slip download */
    public function studentsRun(string $slug)
    {
        $ses = $this->targetSession();
        if (! $ses) {
            return $this->json(['error' => 'Choose a session that is switched on.']);
        }
        $res = $this->checkStudents(array_slice($this->input(), 0, 50), $ses, $this->request->getPost('default_type') === 'New' ? 'New' : 'Old');
        $done = $fail = $logins = [];
        $skipped = 0;
        foreach ($res as $r) {
            if ($r['errors']) {
                $fail[] = ['row' => $r['row'], 'error' => implode('; ', $r['errors'])];
                continue;
            }
            if ($r['exists']) {
                $skipped++;
                continue;
            }
            $pl = $r['plan'];
            $d  = $pl['d'];
            $d['admission_type'] = $pl['type'];
            $student = ['name' => $d['name'], 'gender' => $d['gender'], 'dob' => $d['dob'], 'section_id' => $pl['sec'], 'admitted_on' => $pl['admitted_on'] ?: null,
                'admission_no' => $pl['adm'], 'roll_no' => $pl['roll'], 'session_id' => (int) $ses['id'], 'details' => array_diff_key($d, array_flip(['name', 'gender', 'dob']))];
            $g = $this->db->table('guardians')->where(['school_id' => $this->sid(), 'phone' => $pl['phone']])->get()->getRowArray();
            $parent = $g ? ['guardian_id' => $g['id'], 'relation' => ucfirst($pl['who'])]
                : ['name' => $pl['pname'], 'phone' => $pl['phone'], 'aadhaar' => $pl['aadhaar'], 'aadhaar_optional' => true, 'email' => $pl['email'] ?? '', 'occupation' => $pl['occupation'] ?? '',
                    'address' => $d['address'] ?? '', 'relation' => ucfirst($pl['who'])];
            try {
                $o = $this->svc->admit($this->school, $student, $parent, (int) $this->me['id']);
                $this->db->transException(false);
                $done[] = $r['row'];
                $logins[] = ['row' => $r['row'], 'name' => $o['student_name'], 'class' => $o['class'], 'admission_no' => $o['admission_no'], 'student_login' => $o['student_login'], 'student_password' => $o['student_password'],
                    'parent' => $o['parent_name'], 'parent_login' => $o['parent_login'], 'parent_password' => $o['parent_password'] ?? null];
            } catch (\Throwable $e) {
                $this->cleanTx();
                $fail[] = ['row' => $r['row'], 'error' => $e instanceof RuntimeException ? $e->getMessage() : 'Could not save this row'];
                $e instanceof RuntimeException || log_message('error', 'Student import row ' . $r['row'] . ': ' . $e->getMessage());
            }
        }
        $done && $this->forgetDash();

        // passwords go back to this browser once (for the login slips) and are never logged
        return $this->json(['message' => count($done) . ' student' . (count($done) === 1 ? '' : 's') . ' admitted from Excel into ' . $ses['label'] . ($skipped ? ', ' . $skipped . ' already in the school skipped' : '') . ($fail ? ', ' . count($fail) . ' not saved' : '') . '.',
            'done' => count($done), 'skipped' => $skipped, 'failed' => $fail, 'logins' => $logins]);
    }

    /* ------------------------------------------------------------------ staff */

    protected function checkStaff(array $rows, bool $addDesig): array
    {
        $sid = $this->sid();
        $des = [];
        foreach ($this->designations() as $d) {
            $des[strtolower(preg_replace('/[\s.]/', '', $d['name']))] = $d['name'];
        }
        $emails = $codes = $phones = $staffPhones = [];
        foreach ($this->db->query('SELECT LOWER(email) e, LOWER(username) u, phone FROM users WHERE school_id = ?', [$sid])->getResultArray() as $r) {
            $r['e'] && $emails[$r['e']] = true;
            $emails[$r['u']] = true;
        }
        foreach ($this->db->query('SELECT sp.employee_code c, sp.phone, u.name FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ?', [$sid])->getResultArray() as $r) {
            $r['c'] && $codes[strtoupper($r['c'])] = $r['name'];
            $r['phone'] && $staffPhones[$r['phone']] = $r['name'];
        }
        $prefix = $this->school['code'] . '-';
        $next   = (int) $this->db->query('SELECT MAX(CAST(SUBSTRING(sp.employee_code, ?) AS UNSIGNED)) n FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.employee_code LIKE ?',
            [strlen($prefix) + 1, $sid, $prefix . '%'])->getRow()->n;
        $fileEmail = $fileCode = $filePhone = [];
        $out = [];
        foreach ($rows as $i => $r) {
            $r   = is_array($r) ? $r : [];
            $rn  = (int) ($r['_row'] ?? 0) ?: $i + 2;
            $t   = static fn ($k, $m = 255) => self::t($r[$k] ?? '', $m);
            $err = [];
            $name = $t('name', 120);
            $name === null && $err[] = 'Name is empty';
            $g = $t('gender');
            $gender = self::gender($g, ['Male', 'Female', 'Other']);
            $g === null ? $err[] = 'Gender is empty' : (! $gender && $err[] = 'Gender must be Male, Female or Other');
            $phone = SchoolService::mobile($t('phone'));
            $t('phone') === null ? $err[] = 'Mobile is empty' : (! $phone && $err[] = 'Mobile “' . $t('phone') . '” is not a valid 10-digit number');
            $wa = $t('whatsapp_no');
            if ($wa !== null && ! ($wa = SchoolService::mobile($wa))) {
                $err[] = 'WhatsApp number is not valid';
            }
            $email = $t('email', 150) !== null ? strtolower($t('email', 150)) : null;
            if ($email !== null) {
                ! filter_var($email, FILTER_VALIDATE_EMAIL) ? $err[] = 'Email is not valid' : (isset($emails[$email]) ? $err[] = 'Email ' . $email . ' is already used by a login' : (isset($fileEmail[$email]) && $err[] = 'Email is also on row ' . $fileEmail[$email]));
            }
            $code = $t('employee_code', 20) !== null ? strtoupper($t('employee_code', 20)) : null;
            if ($code !== null) {
                ! preg_match('#^[A-Z0-9/\-]{1,20}$#', $code) ? $err[] = 'Staff ID can have letters, numbers, / and - only' : (isset($fileCode[$code]) && $err[] = 'Staff ID ' . $code . ' is also on row ' . $fileCode[$code]);
            }
            $dRaw = $t('designation', 60);
            $dk   = strtolower(preg_replace('/[\s.]/', '', (string) $dRaw));
            $desig = $dRaw === null ? null : ($des[$dk] ?? ($addDesig ? $dRaw : null));
            $newDesig = $dRaw !== null && ! isset($des[$dk]) && $addDesig;
            $dRaw === null ? $err[] = 'Designation is empty' : (! $desig && $err[] = 'Designation “' . $dRaw . '” is not in the list (tick “Add new designations”, or add it in Designations)');
            $cRaw = $t('staff_category');
            $cat  = $cRaw === null ? ($desig && in_array(strtolower($desig), self::NON_TEACHING, true) ? 'Non-Teaching' : 'Teaching')
                : (preg_match('/^non|^nt$/i', $cRaw) ? 'Non-Teaching' : (preg_match('/^t(each|$)/i', $cRaw) ? 'Teaching' : null));
            ! $cat && $err[] = 'Staff Type must be Teaching or Non-Teaching';
            $dates = [];
            foreach (['dob' => 'Date of birth', 'doj' => 'Date of joining'] as $k => $l) {
                $v = $t($k);
                $dates[$k] = $v === null ? null : self::date($v);
                $v !== null && ! $dates[$k] && $err[] = $l . ' “' . $v . '” is not a date';
            }
            $dates['dob'] && $dates['dob'] >= date('Y-m-d') && $err[] = 'Date of birth is not in the past';
            $bg = $t('blood_group') !== null ? self::blood($t('blood_group')) : null;
            $t('blood_group') !== null && ! $bg && $err[] = 'Blood group is not valid';
            $prof = [];
            if (($a = $t('aadhaar_no')) !== null) {
                ($d = SchoolService::aadhaar($a)) ? $prof += ['aadhaar_hash' => SchoolService::aadhaarHash($d), 'aadhaar_last4' => substr($d, -4)] : $err[] = 'Aadhaar is not valid (check the 12 digits)';
            }
            $pan  = strtoupper((string) $t('pan'));
            $pan !== '' && ! preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan) && $err[] = 'PAN looks like ABCDE1234F';
            $uan  = preg_replace('/\s+/', '', (string) $t('uan'));
            $uan !== '' && ! preg_match('/^\d{12}$/', $uan) && $err[] = 'UAN is 12 digits';
            $acc  = preg_replace('/\s+/', '', (string) $t('bank_account'));
            $acc !== '' && ! preg_match('/^\d{6,20}$/', $acc) && $err[] = 'Bank account is 6 to 20 digits';
            $ifsc = strtoupper((string) $t('ifsc'));
            $ifsc !== '' && ! preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc) && $err[] = 'IFSC is 11 characters, like SBIN0001234';
            $pm   = $t('payment_mode') === null ? ($acc !== '' ? 'SB' : null) : (self::pick($t('payment_mode'), Staff::PAYMENT_MODES) ?? (preg_match('/bank|neft|transfer/i', $t('payment_mode')) ? 'SB' : null));
            $t('payment_mode') !== null && ! $pm && $err[] = 'Payment mode must be ' . implode(', ', Staff::PAYMENT_MODES);
            $exists = $phone && isset($staffPhones[$phone]) ? $staffPhones[$phone] : null;
            if (! $exists && $code !== null && isset($codes[$code])) {
                $err[] = 'Staff ID ' . $code . ' is already used by ' . $codes[$code];
            }
            ! $exists && $phone && isset($filePhone[$phone]) && $err[] = 'Mobile is also on row ' . $filePhone[$phone];
            $err = array_values(array_unique($err));
            if (! $err && ! $exists) {
                $code ??= $prefix . str_pad((string) ++$next, 4, '0', STR_PAD_LEFT);
                while (isset($codes[$code]) || isset($fileCode[$code])) {
                    $code = $prefix . str_pad((string) ++$next, 4, '0', STR_PAD_LEFT);
                }
                $fileCode[$code] = $rn;
                $email && $fileEmail[$email] = $rn;
                $filePhone[$phone] = $rn;
            }
            $out[] = ['row' => $rn, 'errors' => $err, 'exists' => $err ? null : $exists,
                'note' => $exists && ! $err ? 'Already on staff (' . $exists . ', same mobile)' : ($newDesig ? 'New designation: ' . $desig : ($email ? 'Sign-in: ' . $email : 'No email: no sign-in until one is added')),
                'show' => ['name' => $name, 'code' => $code ?? 'Auto', 'designation' => $desig ?? $dRaw, 'type' => $cat, 'mobile' => $phone],
                'plan' => $err || $exists ? null : [
                    'user' => ['name' => $name, 'email' => $email, 'username' => $email ?? strtolower($code), 'status' => 'Active'],
                    'profile' => $prof + ['employee_code' => $code, 'phone' => $phone, 'gender' => $gender, 'whatsapp_no' => $wa ?: null, 'dob' => $dates['dob'], 'doj' => $dates['doj'],
                        'spouse_name' => $t('spouse_name', 120), 'address' => $t('address'), 'blood_group' => $bg, 'designation' => $desig, 'qualification' => $t('qualification', 120),
                        'department' => $t('department', 60), 'staff_category' => $cat, 'bank_account' => $acc ?: null, 'ifsc' => $ifsc ?: null, 'bank_name' => $t('bank_name', 80),
                        'pan' => $pan ?: null, 'uan' => $uan ?: null, 'payment_mode' => $pm, 'employment_category' => $t('employment_category', 20)],
                    'new_designation' => $newDesig ? $desig : null]];
        }

        return $out;
    }

    public function staffCheck(string $slug)
    {
        $res = $this->checkStaff($this->input(), (bool) $this->request->getPost('add_designations'));

        return $this->json(['rows' => array_map(static fn ($r) => array_diff_key($r, ['plan' => 1]), $res)] + $this->tally($res));
    }

    public function staffRun(string $slug)
    {
        $res = $this->checkStaff(array_slice($this->input(), 0, 100), (bool) $this->request->getPost('add_designations'));
        $done = $fail = [];
        $skipped = 0;
        $role = $this->svc->roleId('teacher');
        foreach ($res as $r) {
            if ($r['errors']) {
                $fail[] = ['row' => $r['row'], 'error' => implode('; ', $r['errors'])];
                continue;
            }
            if ($r['exists']) {
                $skipped++;
                continue;
            }
            $pl = $r['plan'];
            try {
                $this->db->transException(true)->transStart();
                if ($pl['new_designation'] && ! $this->db->table('designations')->where('school_id', $this->sid())->where('name', $pl['new_designation'])->countAllResults()) {
                    $so = (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 n FROM designations WHERE school_id = ?', [$this->sid()])->getRow()->n;
                    $this->db->table('designations')->insert(['school_id' => $this->sid(), 'name' => $pl['new_designation'], 'sort_order' => $so]);
                }
                $u = $pl['user'];
                // the staff mobile is also the login phone when no other login (e.g. a parent login) uses it
                $u['phone'] = $this->db->table('users')->where(['school_id' => $this->sid(), 'phone' => $pl['profile']['phone']])->countAllResults() ? null : $pl['profile']['phone'];
                $this->db->table('users')->insert($u + ['school_id' => $this->sid(), 'role_id' => $role, 'password_hash' => '', 'created_by' => (int) $this->me['id']]);
                $this->db->table('staff_profiles')->insert($pl['profile'] + ['user_id' => (int) $this->db->insertID()]);
                $this->db->transComplete();
                $done[] = $r['row'];
            } catch (\Throwable $e) {
                $this->cleanTx();
                $fail[] = ['row' => $r['row'], 'error' => 'Could not save this row'];
                log_message('error', 'Staff import row ' . $r['row'] . ': ' . $e->getMessage());
            }
        }
        $this->db->transException(false);

        return $this->json(['message' => count($done) . ' staff added from Excel' . ($skipped ? ', ' . $skipped . ' already on staff skipped' : '') . ($fail ? ', ' . count($fail) . ' not saved' : '') . '.',
            'done' => count($done), 'skipped' => $skipped, 'failed' => $fail, 'logins' => []]);
    }
}
