<?php

namespace App\Controllers\SuperAdmin;

class Students extends BaseSA
{
    public function index()
    {
        $current = $this->db->table('academic_sessions')->where('is_current', 1)->get()->getRowArray();

        return $this->render('students/index', [
            'title' => 'Students', 'page' => 'students', 'q' => (string) $this->request->getGet('q'), 'session' => (int) ($this->request->getGet('session') ?: ($current['id'] ?? 0)),
            'schoolId' => (int) $this->request->getGet('school'),
            'schools' => $this->db->table('schools')->select('id, name, code')->orderBy('name')->get()->getResultArray(), 'sessions' => $this->sessionsList(),
        ]);
    }

    /**
     * JSON / CSV, server-side. Search by name, admission no., permanent ID (EWT000123) or yearly ID (SPS2627-0142).
     * An exact ID finds the student in any session.
     */
    public function list()
    {
        $q  = trim((string) $this->request->getGet('q'));
        $b  = $this->db->table('student_enrollments e')
            ->select('st.id, st.uid, st.name, st.gender, st.admission_no, e.student_yearly_id, e.roll_no, e.status, e.attendance_pct,
                      c.name class_name, c.sort_order, sec.name section, s.id school_id, s.name school, s.code, a.label session')
            ->join('students st', 'st.id = e.student_id')->join('schools s', 's.id = e.school_id')
            ->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')->join('academic_sessions a', 'a.id = e.session_id');
        $exact = preg_match('/^(EWT\d{6}|[A-Z]{2,6}\d{4}-\d{4})$/i', $q);
        if ($exact) {
            $b->groupStart()->where('st.uid', strtoupper($q))->orWhere('e.student_yearly_id', strtoupper($q))->groupEnd();
        } elseif ($sid = (int) $this->request->getGet('session')) {
            $b->where('e.session_id', $sid);
        }
        $school = (int) $this->request->getGet('school');
        if ($school) {
            $b->where('e.school_id', $school);
        }
        $sid = (int) $this->request->getGet('session');

        return \App\Libraries\ServerTable::respond($b, [
            'count'   => $exact ? null : fn () => $this->db->table('student_enrollments')->where(array_filter(['session_id' => $sid, 'school_id' => $school]))->countAllResults(),
            'search'  => $exact ? [] : ['st.name', 'st.admission_no', 'e.student_yearly_id', 'st.uid'],
            'sort'    => ['name' => 'st.name', 'student_yearly_id' => 'e.student_yearly_id', 'school' => 's.name', 'class_name' => 'c.sort_order', 'attendance_pct' => 'e.attendance_pct', 'status' => 'e.status'],
            'default' => ['e.id', 'DESC'],          // newest first: uses the primary key, fast across lakhs of rows
            'file'    => 'students',
            'csv'     => ['Permanent ID' => 'uid', 'Yearly ID' => 'student_yearly_id', 'Admission no.' => 'admission_no', 'Name' => 'name', 'Gender' => 'gender',
                'School' => 'school', 'Session' => 'session', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Roll' => 'roll_no', 'Attendance %' => 'attendance_pct', 'Status' => 'status'],
        ]);
    }

    public function show(int $id)
    {
        $st = $this->db->table('students st')->select('st.*, s.name school, s.code, s.id school_id')->join('schools s', 's.id = st.school_id')->where('st.id', $id)->get()->getRowArray();
        if (! $st) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Student not found');
        }
        $enrollments = $this->db->query('SELECT e.*, c.name class_name, sec.name section, a.label session,
                (SELECT COALESCE(SUM(amount - concession), 0) FROM student_fees f WHERE f.enrollment_id = e.id) fee_total,
                (SELECT COALESCE(SUM(paid + discount), 0) FROM student_fees f WHERE f.enrollment_id = e.id) fee_paid,
                (SELECT ROUND(AVG(marks_obtained / max_marks * 100), 1) FROM exam_results r WHERE r.enrollment_id = e.id) result_pct
            FROM student_enrollments e JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id JOIN academic_sessions a ON a.id = e.session_id
            WHERE e.student_id = ? ORDER BY a.start_year DESC', [$id])->getResultArray();
        $guardians = $this->db->table('student_guardians sg')->select('g.*, sg.relation, sg.is_primary, sg.can_pickup, sg.gets_alerts, u.last_login_at')
            ->join('guardians g', 'g.id = sg.guardian_id')->join('users u', 'u.id = g.user_id', 'left')
            ->where('sg.student_id', $id)->orderBy('sg.is_primary', 'DESC')->get()->getResultArray();
        foreach ($guardians as &$g) {
            $g['children'] = $this->db->table('student_guardians sg')->select('st.id, st.name')->join('students st', 'st.id = sg.student_id')
                ->where('sg.guardian_id', $g['id'])->where('sg.student_id !=', $id)->get()->getResultArray();
        }
        unset($g);

        return $this->render('students/show', ['title' => $st['name'], 'page' => 'students', 'st' => $st, 'enrollments' => $enrollments, 'guardians' => $guardians]);
    }
}
