<?php

namespace App\Controllers\School;

class Dashboard extends BaseSchool
{
    public function index(string $slug)
    {
        $sid = (int) $this->school['id'];
        $ses = (int) ($this->session['id'] ?? 0);
        $key = 'school_dash_' . $sid . '_' . $ses;
        $cached = cache($key);
        if (is_array($cached)) {
            [$k, $p] = $cached;
        } else {
        $k   = $this->db->query('SELECT COUNT(*) students, SUM(st.gender = "Male") boys, SUM(st.gender = "Female") girls,
                SUM(st.admitted_on >= ?) new_month
            FROM student_enrollments e JOIN students st ON st.id = e.student_id WHERE e.school_id = ? AND e.session_id = ?',
            [date('Y-m-01'), $sid, $ses])->getRowArray();
        $p = $this->db->query('SELECT COUNT(*) parents, SUM(g.user_id IS NOT NULL) logins, SUM(u.last_login_at IS NOT NULL) used_app
            FROM guardians g LEFT JOIN users u ON u.id = g.user_id WHERE g.school_id = ?', [$sid])->getRowArray();
        $p['with_siblings'] = (int) $this->db->query('SELECT COUNT(*) n FROM (SELECT sg.guardian_id FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id
            WHERE g.school_id = ? GROUP BY sg.guardian_id HAVING COUNT(*) > 1) x', [$sid])->getRow()->n;
        cache()->save($key, [$k, $p], 120);   // big schools: numbers refresh every 2 minutes
        }
        $running  = $ses ? $this->svc->running($sid, $ses) : [];
        $sections = array_sum(array_map(static fn ($c) => count($c['sections']), $running));
        $recent   = $this->db->query('SELECT st.id, st.name, st.admission_no, st.admitted_on, c.name class_name, sec.name section
            FROM students st LEFT JOIN student_enrollments e ON e.student_id = st.id AND e.session_id = ?
            LEFT JOIN classes c ON c.id = e.class_id LEFT JOIN sections sec ON sec.id = e.section_id
            WHERE st.school_id = ? ORDER BY st.id DESC LIMIT 6', [$ses, $sid])->getResultArray();

        return $this->render('dashboard', ['title' => 'Dashboard', 'page' => 'dashboard', 'k' => $k, 'p' => $p, 'running' => $running, 'sections' => $sections,
            'recent' => $recent, 'activeSessions' => $this->db->table('school_sessions')->where(['school_id' => $sid, 'is_active' => 1])->countAllResults()]);
    }
}
