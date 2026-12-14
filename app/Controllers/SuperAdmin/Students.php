<?php

namespace App\Controllers\SuperAdmin;

class Students extends BaseSA
{
    /** Search by name, permanent ID (EWT000123), yearly ID (SPS2627-0142) or admission no. */
    public function index()
    {
        $q        = trim((string) $this->request->getGet('q'));
        $schoolId = (int) $this->request->getGet('school');
        $current  = $this->db->table('academic_sessions')->where('is_current', 1)->get()->getRowArray();
        $session  = (int) ($this->request->getGet('session') ?: ($current['id'] ?? 0));

        $b = $this->db->table('student_enrollments e')
            ->select('st.id, st.uid, st.name, st.gender, st.admission_no, st.status student_status, e.student_yearly_id, e.roll_no, e.status, e.attendance_pct,
                      c.name class_name, sec.name section, s.id school_id, s.name school, s.code, a.label session')
            ->join('students st', 'st.id = e.student_id')->join('schools s', 's.id = e.school_id')
            ->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')->join('academic_sessions a', 'a.id = e.session_id');
        if ($q !== '') {
            // An exact ID finds the student in any session
            if (preg_match('/^(EWT\d{6}|[A-Z]{2,6}\d{4}-\d{4})$/i', $q)) {
                $b->groupStart()->where('st.uid', strtoupper($q))->orWhere('e.student_yearly_id', strtoupper($q))->groupEnd();
            } else {
                $b->where('e.session_id', $session)->groupStart()->like('st.name', $q)->orLike('st.admission_no', $q)->orLike('e.student_yearly_id', $q)->groupEnd();
            }
        } else {
            $b->where('e.session_id', $session);
        }
        if ($schoolId) {
            $b->where('e.school_id', $schoolId);
        }
        $rows  = $b->orderBy('s.name')->orderBy('c.sort_order')->orderBy('sec.name')->orderBy('e.roll_no')->limit(500)->get()->getResultArray();
        $total = $this->db->table('student_enrollments')->where('session_id', $session)->countAllResults();

        return $this->render('students/index', [
            'title' => 'Students', 'page' => 'students', 'rows' => $rows, 'q' => $q, 'schoolId' => $schoolId, 'session' => $session, 'total' => $total,
            'schools' => $this->db->table('schools')->select('id, name, code')->orderBy('name')->get()->getResultArray(), 'sessions' => $this->sessionsList(),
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
                (SELECT COALESCE(SUM(amount), 0) FROM fee_payments p WHERE p.enrollment_id = e.id) fee_paid,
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
