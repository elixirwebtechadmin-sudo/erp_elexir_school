<?php

namespace App\Controllers\School;

/**
 * Configuration → Class Teacher and Subject Teachers, per session:
 * one class teacher for each section, and a teacher for each subject a section studies.
 */
class Teachers extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function sessionsList(): array
    {
        return $this->db->query('SELECT a.id, a.label, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? ORDER BY a.start_year DESC', [$this->sid()])->getResultArray();
    }

    protected function pickSession(): int
    {
        $ids = array_map('intval', array_column($this->sessionsList(), 'id'));
        $s   = (int) ($this->request->getGetPost('ses') ?: ($this->session['id'] ?? 0));

        return in_array($s, $ids, true) ? $s : ($ids[0] ?? 0);
    }

    /** Staff who can be given a class or subject: active school admin / teachers, teaching staff first */
    protected function staff(): array
    {
        return $this->db->query('SELECT u.id, u.name, u.status, sp.employee_code, sp.designation, sp.staff_category, sp.photo_url
            FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.school_id = ? AND r.role_key IN ("school_admin", "teacher")
            ORDER BY u.status = "Active" DESC, sp.staff_category = "Teaching" DESC, u.name', [$this->sid()])->getResultArray();
    }

    protected function activeStaffIds(): array
    {
        return array_map('intval', array_column(array_filter($this->staff(), static fn ($s) => $s['status'] === 'Active'), 'id'));
    }

    /** Open classes and sections of a session, with student counts */
    protected function sections(int $ses, ?int $classId = null): array
    {
        return $this->db->query('SELECT c.id class_id, c.name class_name, sec.id section_id, sec.name section,
                (SELECT COUNT(*) FROM student_enrollments e JOIN students st ON st.id = e.student_id WHERE e.section_id = sec.id AND e.session_id = ? AND st.status = "Active") students
            FROM classes c
            JOIN session_classes sc ON sc.class_id = c.id AND sc.school_id = c.school_id AND sc.session_id = ? AND sc.is_active = 1
            JOIN sections sec ON sec.class_id = c.id
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.school_id = c.school_id AND x.is_active = 1
            WHERE c.school_id = ?' . ($classId ? ' AND c.id = ' . (int) $classId : '') . ' ORDER BY c.sort_order, c.id, sec.name', [$ses, $ses, $ses, $this->sid()])->getResultArray();
    }

    /* ------------------------------------------------------------------ class teachers */

    public function classTeachers(string $slug)
    {
        $ses = $this->pickSession();
        $cur = array_column($this->db->table('class_teachers')->where(['school_id' => $this->sid(), 'session_id' => $ses])->get()->getResultArray(), 'user_id', 'section_id');

        return $this->render('class_teachers', ['title' => 'Class teacher', 'page' => 'class-teachers', 'sessions' => $this->sessionsList(), 'ses' => $ses,
            'sections' => $this->sections($ses), 'staff' => $this->staff(), 'cur' => $cur]);
    }

    public function saveClassTeachers(string $slug)
    {
        $ses   = $this->pickSession();
        $open  = array_map('intval', array_column($this->sections($ses), 'section_id'));
        $staff = $this->activeStaffIds();
        $in    = (array) $this->request->getPost('ct');
        $old   = array_column($this->db->table('class_teachers')->where(['school_id' => $this->sid(), 'session_id' => $ses])->get()->getResultArray(), 'user_id', 'section_id');
        $set = $cleared = 0;
        $this->db->transStart();
        foreach ($in as $secId => $uid) {
            $secId = (int) $secId;
            $uid   = (int) $uid;
            if (! in_array($secId, $open, true)) {
                continue;
            }
            if (! $uid) {
                if (isset($old[$secId])) {
                    $this->db->table('class_teachers')->where(['session_id' => $ses, 'section_id' => $secId])->delete();
                    $cleared++;
                }
                continue;
            }
            if ((int) ($old[$secId] ?? 0) === $uid) {
                continue;
            }
            if (! in_array($uid, $staff, true)) {   // disabled staff can stay where they are but can't be newly given a class
                continue;
            }
            $this->db->query('INSERT INTO class_teachers (school_id, session_id, section_id, user_id, assigned_by) VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), assigned_by = VALUES(assigned_by)', [$this->sid(), $ses, $secId, $uid, (int) $this->me['id']]);
            $set++;
        }
        $this->db->transComplete();
        $msg = $set || $cleared ? trim(($set ? $set . ' class teacher' . ($set === 1 ? '' : 's') . ' saved. ' : '') . ($cleared ? $cleared . ' removed.' : '')) : 'Nothing changed.';

        return redirect()->to($this->url('config/class-teachers?ses=' . $ses))->with($set || $cleared ? 'success' : 'info', $msg);
    }

    /* ------------------------------------------------------------------ subject teachers */

    public function subjectTeachers(string $slug)
    {
        $ses      = $this->pickSession();
        $all      = $this->sections($ses);
        $classes  = [];
        foreach ($all as $r) {
            $classes[$r['class_id']] ??= ['id' => (int) $r['class_id'], 'name' => $r['class_name']];
        }
        $classId  = (int) $this->request->getGet('class');
        if (! isset($classes[$classId])) {
            $classId = (int) (array_key_first($classes) ?? 0);
        }
        $sections = array_values(array_filter($all, static fn ($r) => (int) $r['class_id'] === $classId));
        $secIds   = array_map('intval', array_column($sections, 'section_id'));
        $subjects = $taught = $cur = [];
        if ($secIds) {
            foreach ($this->db->query('SELECT x.section_id, s.id, s.name, s.short_name, s.type FROM section_subjects x JOIN subjects s ON s.id = x.subject_id
                WHERE x.session_id = ? AND x.section_id IN ? ORDER BY FIELD(s.type, "scholastic", "co_scholastic", "practical", "other"), s.sort_order, s.id', [$ses, $secIds])->getResultArray() as $r) {
                $subjects[$r['id']] ??= ['id' => (int) $r['id'], 'name' => $r['name'], 'short_name' => $r['short_name'], 'type' => $r['type']];
                $taught[$r['section_id']][(int) $r['id']] = true;
            }
            foreach ($this->db->table('subject_teachers')->where('session_id', $ses)->whereIn('section_id', $secIds)->get()->getResultArray() as $r) {
                $cur[$r['section_id']][$r['subject_id']] = (int) $r['user_id'];
            }
        }
        // classes with every subject given a teacher (for the tick on the class tabs)
        $done = array_column($this->db->query('SELECT sec.class_id, SUM(t.user_id IS NULL) missing FROM section_subjects x JOIN sections sec ON sec.id = x.section_id
            LEFT JOIN subject_teachers t ON t.session_id = x.session_id AND t.section_id = x.section_id AND t.subject_id = x.subject_id
            WHERE x.school_id = ? AND x.session_id = ? GROUP BY sec.class_id', [$this->sid(), $ses])->getResultArray(), 'missing', 'class_id');

        return $this->render('subject_teachers', ['title' => 'Subject teachers', 'page' => 'subject-teachers', 'sessions' => $this->sessionsList(), 'ses' => $ses,
            'classes' => array_values($classes), 'classId' => $classId, 'sections' => $sections, 'subjects' => array_values($subjects), 'taught' => $taught,
            'cur' => $cur, 'staff' => $this->staff(), 'done' => $done, 'load' => $this->load($ses)]);
    }

    public function saveSubjectTeachers(string $slug)
    {
        $ses     = $this->pickSession();
        $classId = (int) $this->request->getPost('class');
        $secIds  = array_map('intval', array_column($this->sections($ses, $classId), 'section_id'));
        $staff   = $this->activeStaffIds();
        $in      = (array) $this->request->getPost('st');   // st[section][subject] = user
        $valid   = [];
        foreach ($secIds ? $this->db->table('section_subjects')->where('session_id', $ses)->whereIn('section_id', $secIds)->get()->getResultArray() : [] as $r) {
            $valid[$r['section_id']][$r['subject_id']] = true;
        }
        $old = [];
        foreach ($secIds ? $this->db->table('subject_teachers')->where('session_id', $ses)->whereIn('section_id', $secIds)->get()->getResultArray() : [] as $r) {
            $old[$r['section_id']][$r['subject_id']] = (int) $r['user_id'];
        }
        $n = 0;
        $this->db->transStart();
        foreach ($in as $secId => $row) {
            foreach ((array) $row as $subId => $uid) {
                $secId = (int) $secId;
                $subId = (int) $subId;
                $uid   = (int) $uid;
                if (empty($valid[$secId][$subId]) || $uid === ($old[$secId][$subId] ?? 0)) {
                    continue;
                }
                if (! $uid) {
                    $this->db->table('subject_teachers')->where(['session_id' => $ses, 'section_id' => $secId, 'subject_id' => $subId])->delete();
                    $n++;
                    continue;
                }
                if (! in_array($uid, $staff, true)) {
                    continue;
                }
                $this->db->query('INSERT INTO subject_teachers (school_id, session_id, section_id, subject_id, user_id, assigned_by) VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), assigned_by = VALUES(assigned_by)', [$this->sid(), $ses, $secId, $subId, $uid, (int) $this->me['id']]);
                $n++;
            }
        }
        $this->db->transComplete();

        return redirect()->to($this->url('config/subject-teachers?ses=' . $ses . '&class=' . $classId))
            ->with($n ? 'success' : 'info', $n ? $n . ' change' . ($n === 1 ? '' : 's') . ' saved.' : 'Nothing changed.');
    }

    /** Each teacher's work in a session: class teacher of, and subjects with sections */
    protected function load(int $ses): array
    {
        $out = [];
        foreach ($this->db->query('SELECT t.user_id, c.name class_name, sec.name section FROM class_teachers t JOIN sections sec ON sec.id = t.section_id JOIN classes c ON c.id = sec.class_id
            WHERE t.school_id = ? AND t.session_id = ? ORDER BY c.sort_order, sec.name', [$this->sid(), $ses])->getResultArray() as $r) {
            $out[$r['user_id']]['ct'][] = $r['class_name'] . '-' . $r['section'];
        }
        foreach ($this->db->query('SELECT t.user_id, s.name subject, c.name class_name, sec.name section FROM subject_teachers t
            JOIN section_subjects x ON x.session_id = t.session_id AND x.section_id = t.section_id AND x.subject_id = t.subject_id
            JOIN subjects s ON s.id = t.subject_id JOIN sections sec ON sec.id = t.section_id JOIN classes c ON c.id = sec.class_id
            WHERE t.school_id = ? AND t.session_id = ? ORDER BY s.sort_order, s.id, c.sort_order, sec.name', [$this->sid(), $ses])->getResultArray() as $r) {
            $out[$r['user_id']]['subjects'][$r['subject']][] = $r['class_name'] . '-' . $r['section'];
            $out[$r['user_id']]['n'] = ($out[$r['user_id']]['n'] ?? 0) + 1;
        }

        return $out;
    }

    /* ------------------------------------------------------------------ copy from another session */

    public function copy(string $slug)
    {
        $ses  = $this->pickSession();
        $from = (int) $this->request->getPost('from');
        $what = $this->request->getPost('what') === 'subject' ? 'subject' : 'class';
        $back = $this->url($what === 'class' ? 'config/class-teachers?ses=' . $ses : 'config/subject-teachers?ses=' . $ses);
        if (! $from || $from === $ses || ! in_array($from, array_map('intval', array_column($this->sessionsList(), 'id')), true)) {
            return redirect()->to($back)->with('error', 'Choose another session to copy from.');
        }
        $p = [$this->sid(), $ses, (int) $this->me['id'], $this->sid(), $from, $ses, $ses];
        $this->db->transStart();
        if ($what === 'class') {
            $this->db->table('class_teachers')->where(['school_id' => $this->sid(), 'session_id' => $ses])->delete();
            $this->db->query('INSERT INTO class_teachers (school_id, session_id, section_id, user_id, assigned_by)
                SELECT ?, ?, t.section_id, t.user_id, ? FROM class_teachers t JOIN users u ON u.id = t.user_id AND u.status = "Active"
                JOIN sections sec ON sec.id = t.section_id
                JOIN session_sections x ON x.section_id = t.section_id AND x.is_active = 1
                JOIN session_classes sc ON sc.class_id = sec.class_id AND sc.is_active = 1
                WHERE t.school_id = ? AND t.session_id = ? AND x.session_id = ? AND sc.session_id = ?', $p);
        } else {
            $this->db->table('subject_teachers')->where(['school_id' => $this->sid(), 'session_id' => $ses])->delete();
            $this->db->query('INSERT INTO subject_teachers (school_id, session_id, section_id, subject_id, user_id, assigned_by)
                SELECT ?, ?, t.section_id, t.subject_id, t.user_id, ? FROM subject_teachers t JOIN users u ON u.id = t.user_id AND u.status = "Active"
                JOIN section_subjects x ON x.section_id = t.section_id AND x.subject_id = t.subject_id
                WHERE t.school_id = ? AND t.session_id = ? AND x.session_id = ? AND ? > 0', $p);
        }
        $n = $this->db->affectedRows();
        $this->db->transComplete();

        return redirect()->to($back)->with('success', ($what === 'class' ? 'Class teachers' : 'Subject teachers') . ' copied: ' . $n . '. Staff who are disabled, and sections or subjects not running this session, were skipped.');
    }
}
