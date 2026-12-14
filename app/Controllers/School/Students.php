<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
use App\Libraries\ServerTable;

class Students extends BaseSchool
{
    public function index(string $slug)
    {
        $sid = (int) $this->school['id'];

        return $this->render('students', ['title' => 'All students', 'page' => 'students',
            'sessions' => $this->db->query('SELECT a.id, a.label, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? ORDER BY a.start_year DESC', [$sid])->getResultArray(),
            'classes'  => $this->db->table('classes')->select('id, name')->where('school_id', $sid)->orderBy('sort_order')->get()->getResultArray()]);
    }

    /** JSON / CSV, server-side, this school only */
    protected function listBuilder(int $sid, int $ses)
    {
        return $this->db->table('student_enrollments e')
            ->select('st.id, st.uid, st.name, st.gender, st.dob, st.admission_no, e.student_yearly_id, e.roll_no, e.status, c.name class_name, c.sort_order, sec.name section,
                (SELECT g.name FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id WHERE sg.student_id = st.id AND sg.is_primary = 1 LIMIT 1) parent,
                (SELECT g.phone FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id WHERE sg.student_id = st.id AND sg.is_primary = 1 LIMIT 1) phone', false)
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where('e.school_id', $sid)->where('e.session_id', $ses);
    }

    public function list(string $slug)
    {
        $sid = (int) $this->school['id'];
        $ses = (int) ($this->request->getGet('session') ?: ($this->session['id'] ?? 0));
        $b   = $this->listBuilder($sid, $ses);
        $cls = (int) $this->request->getGet('class');
        if ($cls) {
            $b->where('e.class_id', $cls);
        }

        return ServerTable::respond($b, [
            'count'   => fn () => $this->db->table('student_enrollments')->where(['school_id' => $sid, 'session_id' => $ses] + ($cls ? ['class_id' => $cls] : []))->countAllResults(),
            // default order (class, section, roll): sort narrow rows first, then load only the page
            'ids'     => fn ($limit, $offset) => array_column($this->db->table('student_enrollments e')->select('e.id')
                ->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
                ->where(['e.school_id' => $sid, 'e.session_id' => $ses] + ($cls ? ['e.class_id' => $cls] : []))
                ->orderBy('c.sort_order, sec.name, e.roll_no', '', false)->limit($limit, $offset)->get()->getResultArray(), 'id'),
            'page'    => fn (array $ids) => $this->listBuilder($sid, $ses)->whereIn('e.id', $ids)->orderBy('FIELD(e.id, ' . implode(',', $ids) . ')', '', false)->get()->getResultArray(),
            'search'  => ['st.name', 'st.admission_no', 'e.student_yearly_id', 'st.uid'],
            'sort'    => ['name' => 'st.name', 'admission_no' => 'st.admission_no', 'class_name' => 'c.sort_order', 'roll_no' => 'e.roll_no', 'status' => 'e.status'],
            'default' => ['c.sort_order, sec.name, e.roll_no', 'ASC'],
            'file'    => 'students-' . strtolower($this->school['code']),
            'csv'     => ['Admission no.' => 'admission_no', 'Yearly ID' => 'student_yearly_id', 'Permanent ID' => 'uid', 'Name' => 'name', 'Gender' => 'gender', 'Date of birth' => 'dob',
                'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Roll' => 'roll_no', 'Parent' => 'parent', 'Mobile' => 'phone', 'Status' => 'status'],
        ]);
    }

    protected function student(int $id): ?array
    {
        return $this->db->table('students st')->select('st.*, u.username, u.last_login_at, u.status login_status')->join('users u', 'u.id = st.user_id', 'left')
            ->where(['st.id' => $id, 'st.school_id' => $this->school['id']])->get()->getRowArray();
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

        return $this->render('student', ['title' => $st['name'], 'page' => 'students', 'st' => $st, 'enrollments' => $enrollments, 'parents' => $parents]);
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

        return redirect()->back()->with('newpw', ['label' => $label, 'password' => $pw])->with('success', 'New password set for ' . $label . '.');
    }
}
