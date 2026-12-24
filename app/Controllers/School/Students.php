<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
use App\Libraries\ServerTable;
use App\Libraries\StudentFields;
use App\Libraries\Uploads;
use RuntimeException;

/**
 * View students: list with filters, profile, edit, enable / disable, logins.
 * Certificates (TC, bonafide, travel NOC, defaulter notice) are in Documents; bulk class-wise editing in BulkStudents.
 */
class Students extends BaseSchool
{
    public function index(string $slug)
    {
        $sid = (int) $this->school['id'];
        $ses = (int) ($this->session['id'] ?? 0);
        $counts = $ses ? $this->db->query("SELECT st.status, COUNT(*) n FROM student_enrollments e JOIN students st ON st.id = e.student_id WHERE e.school_id = ? AND e.session_id = ? GROUP BY st.status", [$sid, $ses])->getResultArray() : [];

        return $this->render('students', ['title' => 'View students', 'page' => 'students',
            'sessions' => $this->db->query('SELECT a.id, a.label, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? ORDER BY a.start_year DESC', [$sid])->getResultArray(),
            'classes'  => $this->db->table('classes')->select('id, name')->where('school_id', $sid)->orderBy('sort_order')->get()->getResultArray(),
            'counts'   => array_column($counts, 'n', 'status')]);
    }

    /** Overdue fee of an enrollment as a SQL expression (dues up to today minus everything paid) */
    public const DUE_SQL = '(SELECT COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) FROM student_fees f WHERE f.enrollment_id = e.id AND f.due_on <= CURDATE())';

    /** JSON / CSV, server-side, this school only */
    protected function listBuilder(int $sid, int $ses)
    {
        return $this->db->table('student_enrollments e')
            ->select('st.id, st.uid, st.name, st.gender, st.dob, st.admission_no, st.status student_status, st.admission_type, st.photo_url, st.father_name, st.father_phone, st.mother_phone, st.category, st.blood_group,
                st.admitted_on, st.aadhaar_last4, st.mother_name, st.address, st.pincode, st.apl_bpl, st.caste, st.sub_caste, st.religion, (SELECT h.name FROM houses h WHERE h.id = st.house_id) house_name,
                e.id enrollment_id, e.student_yearly_id, e.roll_no, e.status, c.name class_name, c.sort_order, sec.name section, ' . self::DUE_SQL . ' due,
                (SELECT g.name FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id WHERE sg.student_id = st.id AND sg.is_primary = 1 LIMIT 1) parent,
                (SELECT g.phone FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id WHERE sg.student_id = st.id AND sg.is_primary = 1 LIMIT 1) phone', false)
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where('e.school_id', $sid)->where('e.session_id', $ses);
    }

    public function list(string $slug)
    {
        $sid    = (int) $this->school['id'];
        $ses    = (int) ($this->request->getGet('session') ?: ($this->session['id'] ?? 0));
        $cls    = (int) $this->request->getGet('class');
        $status = (string) $this->request->getGet('status');
        $dues   = (bool) $this->request->getGet('defaulters');
        $filter = function ($b) use ($sid, $ses, $cls, $status, $dues) {
            $b->where('e.school_id', $sid)->where('e.session_id', $ses);
            \App\Libraries\Permissions::scope($b, 'e.section_id');
            if ($cls) {
                $b->where('e.class_id', $cls);
            }
            if (in_array($status, StudentFields::STATUSES, true)) {
                $b->where('st.status', $status);
            }
            if ($dues) {
                $b->where(self::DUE_SQL . ' > 0', null, false);
            }

            return $b;
        };
        $narrow = fn () => $filter($this->db->table('student_enrollments e')->join('students st', 'st.id = e.student_id'));

        return ServerTable::respond($filter($this->listBuilder($sid, $ses)), [
            'count'   => fn () => $narrow()->countAllResults(),
            // default order (class, section, roll): sort narrow rows first, then load only the page
            'ids'     => fn ($limit, $offset) => array_column($narrow()->select('e.id')
                ->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
                ->orderBy('c.sort_order, sec.name, e.roll_no', '', false)->limit($limit, $offset)->get()->getResultArray(), 'id'),
            'page'    => fn (array $ids) => $this->listBuilder($sid, $ses)->whereIn('e.id', $ids)->orderBy('FIELD(e.id, ' . implode(',', $ids) . ')', '', false)->get()->getResultArray(),
            'search'  => ['st.name', 'st.admission_no', 'e.student_yearly_id', 'st.uid', 'st.father_name', 'st.father_phone'],
            'sort'    => ['name' => 'st.name', 'admission_no' => 'st.admission_no', 'class_name' => 'c.sort_order', 'roll_no' => 'e.roll_no', 'status' => 'st.status', 'due' => 'due'],
            'default' => ['c.sort_order, sec.name, e.roll_no', 'ASC'],
            'file'    => 'students-' . strtolower($this->school['code']) . ($dues ? '-defaulters' : ''),
            'csv'     => ['Student name' => 'name', 'Gender' => 'gender', 'Class' => 'class_name', 'Section' => 'section', 'Roll' => 'roll_no', 'Adm no.' => 'admission_no',
                'Yearly ID' => 'student_yearly_id', 'Permanent ID' => 'uid', 'DOB' => fn ($r) => $r['dob'] ? date('d-m-Y', strtotime($r['dob'])) : '',
                'Father’s name' => 'father_name', 'Father’s number' => fn ($r) => $r['father_phone'] ?: $r['phone'], 'Blood group' => 'blood_group',
                'D.O.J.' => fn ($r) => $r['admitted_on'] ? date('d-m-Y', strtotime($r['admitted_on'])) : '', 'Aadhaar' => fn ($r) => $r['aadhaar_last4'] ? 'XXXX XXXX ' . $r['aadhaar_last4'] : '',
                'Mother’s name' => 'mother_name', 'Mother’s phone' => 'mother_phone', 'Address' => 'address', 'Pincode' => 'pincode', 'Economic category' => 'apl_bpl',
                'Caste' => 'caste', 'Sub-caste' => 'sub_caste', 'Religion' => 'religion', 'Category' => 'category', 'House' => 'house_name',
                'Fee due' => fn ($r) => max(0, (float) $r['due']), 'Type' => 'admission_type', 'Status' => 'student_status'],
        ]);
    }

    protected function student(int $id): ?array
    {
        $r = $this->db->table('students st')->select('st.*, u.username, u.last_login_at, u.status login_status, h.name house_name')->join('users u', 'u.id = st.user_id', 'left')->join('houses h', 'h.id = st.house_id', 'left')
            ->where(['st.id' => $id, 'st.school_id' => $this->school['id']])
            ->where(\App\Libraries\Permissions::$sections === null ? '1 = 1' : 'EXISTS (SELECT 1 FROM student_enrollments se WHERE se.student_id = st.id AND se.session_id = ' . (int) ($this->session['id'] ?? 0) . \App\Libraries\Permissions::scopeSql('se.section_id') . ')', null, false)
            ->get()->getRowArray();

        return $r ? \App\Libraries\Permissions::maskRow($r) : null;
    }

    public function show(string $slug, int $id)
    {
        $st = $this->student($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Student not found');
        $enrollments = $this->db->query('SELECT e.*, a.label session, c.name class_name, sec.name section FROM student_enrollments e
            JOIN academic_sessions a ON a.id = e.session_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            WHERE e.student_id = ? ORDER BY a.start_year DESC', [$id])->getResultArray();
        $parents = $this->db->query('SELECT g.*, sg.relation, sg.is_primary, u.username, u.last_login_at FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id
            LEFT JOIN users u ON u.id = g.user_id WHERE sg.student_id = ? ORDER BY sg.is_primary DESC', [$id])->getResultArray();
        foreach ($parents as &$p) {
            $p['children'] = array_values(array_filter($this->svc->children((int) $p['id']), static fn ($c) => (int) $c['id'] !== $id));
        }
        unset($p);

        $docs = $this->db->query('SELECT d.*, u.name issued_by_name FROM student_documents d LEFT JOIN users u ON u.id = d.issued_by WHERE d.student_id = ? ORDER BY d.id DESC', [$id])->getResultArray();
        $cur  = $this->currentEnrollment($id);

        return $this->render('student', ['title' => $st['name'], 'page' => 'students', 'st' => $st, 'enrollments' => $enrollments, 'parents' => $parents,
            'docs' => $docs, 'cur' => $cur, 'due' => $cur ? Documents::dues((int) $cur['id']) : null]);
    }

    /** The student's enrollment in the school's current session (with class names) */
    protected function currentEnrollment(int $studentId): ?array
    {
        return $this->session ? $this->db->query('SELECT e.*, c.name class_name, sec.name section FROM student_enrollments e JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            WHERE e.student_id = ? AND e.session_id = ?', [$studentId, $this->session['id']])->getRowArray() : null;
    }

    /* ------------------------------------------------------------------ edit */

    public function edit(string $slug, int $id)
    {
        $st = $this->student($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Student not found');

        return $this->render('student_edit', ['title' => 'Edit ' . $st['name'], 'page' => 'students', 'st' => $st, 'enr' => $this->currentEnrollment($id),
            'running' => $this->session ? $this->svc->running((int) $this->school['id'], (int) $this->session['id']) : []]);
    }

    public function update(string $slug, int $id)
    {
        $st = $this->student($id);
        if (! $st) {
            return redirect()->to($this->url('students'))->with('error', 'Student not found.');
        }
        if (! \App\Libraries\Permissions::phonesVisible()) {   // they saw •••210: keep the stored numbers
            $real = $this->db->table('students')->select('father_phone, mother_phone')->where('id', $id)->get()->getRowArray();
            $this->request->setGlobal('post', array_merge($this->request->getPost(), $real));
        }
        $rules = StudentFields::rules((int) $this->school['id']) + [
            'admission_no' => ['label' => 'Admission number', 'rules' => 'required|max_length[20]'],
            'section_id'   => ['label' => 'Class and section', 'rules' => 'permit_empty|is_natural_no_zero'],
            'roll_no'      => ['label' => 'Roll number', 'rules' => 'permit_empty|is_natural_no_zero|less_than[1000]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $p   = $this->request->getPost();
        $sid = (int) $this->school['id'];
        try {
            $d = StudentFields::data($p);
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('errors', json_decode($e->getMessage(), true));
        }
        $adm = trim($p['admission_no']);
        if (! preg_match('#^[A-Za-z0-9/\-]{1,20}$#', $adm)) {
            return redirect()->back()->withInput()->with('errors', ['admission_no' => 'Admission number can have letters, numbers, / and - only.']);
        }
        if ($adm !== $st['admission_no'] && $this->svc->admissionNoTaken($sid, $adm, $id)) {
            return redirect()->back()->withInput()->with('errors', ['admission_no' => 'Admission number ' . $adm . ' is already used in this school.']);
        }
        if (! empty($d['aadhaar_hash']) && $this->db->table('students')->where(['school_id' => $sid, 'aadhaar_hash' => $d['aadhaar_hash']])->where('id <>', $id)->countAllResults()) {
            return redirect()->back()->withInput()->with('errors', ['aadhaar_no' => 'Another student in this school has this Aadhaar number.']);
        }

        // class / section / roll in the current session
        $cur = $this->currentEnrollment($id);
        $move = null;
        if ($cur && ! empty($p['section_id'])) {
            $sec  = (int) $p['section_id'];
            $roll = (int) ($p['roll_no'] ?? 0);
            if ($sec !== (int) $cur['section_id']) {
                $ok = $this->db->query('SELECT sec.id, sec.class_id, COALESCE(x.capacity, sec.capacity) cap,
                        (SELECT COUNT(*) FROM student_enrollments e WHERE e.section_id = sec.id AND e.session_id = ?) n
                    FROM sections sec JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
                    JOIN session_classes sc ON sc.class_id = sec.class_id AND sc.session_id = ? AND sc.school_id = sec.school_id AND sc.is_active = 1
                    WHERE sec.id = ? AND sec.school_id = ?', [$this->session['id'], $this->session['id'], $this->session['id'], $sec, $sid])->getRowArray();
                if (! $ok) {
                    return redirect()->back()->withInput()->with('errors', ['section_id' => 'That class and section is not running this session.']);
                }
                if ($ok['cap'] && $ok['n'] >= $ok['cap']) {
                    return redirect()->back()->withInput()->with('errors', ['section_id' => 'That section is full.']);
                }
                $move = ['class_id' => $ok['class_id'], 'section_id' => $sec, 'roll_no' => $roll ?: $this->svc->nextRoll($sec, (int) $this->session['id'])];
            } elseif ($roll && $roll !== (int) $cur['roll_no']) {
                $move = ['roll_no' => $roll];
            }
            if ($move && $this->db->table('student_enrollments')->where(['section_id' => $move['section_id'] ?? $cur['section_id'], 'session_id' => $this->session['id'], 'roll_no' => $move['roll_no']])->where('id <>', $cur['id'])->countAllResults()) {
                return redirect()->back()->withInput()->with('errors', ['roll_no' => 'Roll number ' . $move['roll_no'] . ' is already taken in that section.']);
            }
        }

        $row = $d + ['admission_no' => $adm, 'admitted_on' => $p['admitted_on'] ?: $st['admitted_on'],
            'admission_type' => ($p['admission_type'] ?? '') === 'Old' ? 'Old' : 'New'];
        if ($photo = StudentFields::savePhoto($this->request->getFile('photo'))) {
            $row['photo_url'] = $photo;
        } elseif (! empty($p['remove_photo'])) {
            $row['photo_url'] = null;
        }
        // blank parent Aadhaar fields keep what is saved
        foreach (['father_aadhaar_last4', 'mother_aadhaar_last4'] as $k) {
            if (! array_key_exists($k, $row)) {
                unset($row[$k]);
            }
        }
        $this->db->transStart();
        $this->db->table('students')->where('id', $id)->update(StudentFields::only($row, 'students'));
        if ($st['user_id']) {
            $this->db->table('users')->where('id', $st['user_id'])->update(['username' => strtoupper($adm), 'name' => $d['name']]);
        }
        if ($move) {
            $this->db->table('student_enrollments')->where('id', $cur['id'])->update($move);
        }
        $this->db->transComplete();
        if (array_key_exists('photo_url', $row) && $st['photo_url'] && $st['photo_url'] !== $row['photo_url']) {
            Uploads::deleteOld($st['photo_url']);
        }

        return redirect()->to($this->url('students/' . $id))->with('success', $d['name'] . '’s details saved.' . ($adm !== $st['admission_no'] ? ' Student login is now ' . strtoupper($adm) . '.' : ''));
    }

    /* --------------------------------------------------------- enable / disable */

    public function status(string $slug, int $id)
    {
        $st = $this->student($id);
        if (! $st) {
            return redirect()->back()->with('error', 'Student not found.');
        }
        if (in_array($st['status'], ['Left', 'Alumni'], true)) {
            return redirect()->back()->with('error', $st['name'] . ' has left the school (TC issued). Cancel the TC to bring them back.');
        }
        $on   = (bool) $this->request->getPost('on');
        $note = trim((string) $this->request->getPost('note'));
        $this->db->table('students')->where('id', $id)->update(['status' => $on ? 'Active' : 'Inactive', 'status_note' => $on ? null : ($note !== '' ? mb_substr($note, 0, 255) : null)]);
        if ($st['user_id']) {
            $this->db->table('users')->where('id', $st['user_id'])->update(['status' => $on ? 'Active' : 'Inactive']);
        }

        return redirect()->back()->with('success', $on ? $st['name'] . ' is enabled again and can sign in.' : $st['name'] . ' is disabled. Their student login is switched off; records are kept.');
    }

    /* --------------------------------------------------------- printable profile */

    public function printProfile(string $slug, int $id)
    {
        $st = $this->student($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Student not found');

        return view('school/admin/print_document', ['school' => $this->school, 'type' => 'profile', 'st' => $st, 'cur' => $this->currentEnrollment($id),
            'session' => $this->session, 'doc' => null, 'back' => $this->url('students/' . $id)]);
    }

    /** New password for the student's or a parent's login (shown once) */
    public function password(string $slug, int $id)
    {
        $st = $this->student($id);
        if (! $st) {
            return redirect()->back()->with('error', 'Student not found.');
        }
        $who = $this->request->getPost('who');
        if ($who === 'student') {
            $userId = (int) $st['user_id'];
            $label  = $st['name'] . '’s student login';
        } else {
            $g = $this->db->query('SELECT g.* FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id WHERE sg.student_id = ? AND g.id = ?', [$id, (int) $this->request->getPost('guardian_id')])->getRowArray();
            if (! $g) {
                return redirect()->back()->with('error', 'Parent not found.');
            }
            if (! $g['user_id']) {   // parent without a login yet: create one (mobile number = user ID)
                $this->db->table('users')->insert(['school_id' => $this->school['id'], 'role_id' => $this->svc->roleId('parent'), 'username' => $g['phone'], 'name' => $g['name'],
                    'phone' => $g['phone'], 'password_hash' => '', 'status' => 'Active', 'created_by' => $this->me['id']]);
                $newId = (int) $this->db->insertID();
                $this->db->table('guardians')->where('id', $g['id'])->update(['user_id' => $newId]);
                $g['user_id'] = $newId;
            }
            $userId = (int) $g['user_id'];
            $label  = $g['name'] . '’s parent login';
        }
        if (! $userId) {
            return redirect()->back()->with('error', 'This student has no login yet.');
        }
        $pw = SchoolService::password();
        $this->db->table('users')->where(['id' => $userId, 'school_id' => $this->school['id']])->update(['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'status' => 'Active']);
        \App\Libraries\ApiTokens::revokeUser($this->db, (int) $userId);

        return redirect()->back()->with('newpw', ['label' => $label, 'password' => $pw])->with('success', 'New password set for ' . $label . '.');
    }
}
