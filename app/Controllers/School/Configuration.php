<?php

namespace App\Controllers\School;

/**
 * Configuration → Academic Session and Classes & Sections.
 * Classes and sections are created once; each session switches them on or off.
 * Each school switches sessions on/off and picks its own current session.
 */
class Configuration extends BaseSchool
{
    public function index(string $slug)
    {
        $sid      = (int) $this->school['id'];
        $sessions = $this->svc->sessions($sid);
        $setUp    = array_values(array_filter($sessions, fn ($s) => $this->db->table('school_sessions')->where(['school_id' => $sid, 'session_id' => $s['id']])->countAllResults() > 0));
        $matrixId = (int) ($this->request->getGet('ses') ?: ($this->session['id'] ?? ($setUp[0]['id'] ?? 0)));

        $classes = $this->db->query('SELECT c.*, (SELECT COUNT(*) FROM student_enrollments e WHERE e.class_id = c.id) records
            FROM classes c WHERE c.school_id = ? ORDER BY c.sort_order, c.id', [$sid])->getResultArray();
        $sections = [];
        foreach ($this->db->query('SELECT sec.*, (SELECT COUNT(*) FROM student_enrollments e WHERE e.section_id = sec.id) records,
                (SELECT COUNT(*) FROM student_enrollments e WHERE e.section_id = sec.id AND e.session_id = ?) in_session,
                COALESCE(x.is_active, 0) on_in_session, x.capacity session_capacity
            FROM sections sec LEFT JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.school_id = sec.school_id
            WHERE sec.school_id = ? ORDER BY sec.name', [$matrixId, $matrixId, $sid])->getResultArray() as $s) {
            $sections[$s['class_id']][] = $s;
        }
        $classOn = array_column($this->db->table('session_classes')->where(['school_id' => $sid, 'session_id' => $matrixId])->get()->getResultArray(), 'is_active', 'class_id');

        return $this->render('config', ['title' => 'Configuration', 'page' => 'config', 'sessions' => $sessions, 'setUp' => $setUp, 'matrixId' => $matrixId,
            'classes' => $classes, 'sections' => $sections, 'classOn' => $classOn]);
    }

    protected function back(string $tab, string $type, string $msg, ?int $ses = null)
    {
        return redirect()->to($this->url('config') . ($ses ? '?ses=' . $ses : '') . '#' . $tab)->with($type, $msg);
    }

    /** activate | deactivate | current */
    public function session(string $slug, int $id, string $action)
    {
        $sid = (int) $this->school['id'];
        $s   = $this->db->table('academic_sessions')->where('id', $id)->get()->getRowArray();
        if (! $s) {
            return $this->back('sessions', 'error', 'Session not found.');
        }
        $row = $this->db->table('school_sessions')->where(['school_id' => $sid, 'session_id' => $id])->get()->getRowArray();

        if ($action === 'activate') {
            $this->db->transStart();
            $copied = $this->svc->activateSession($sid, $id);
            if (! $this->svc->currentSession($sid) || ! $this->db->table('school_sessions')->where(['school_id' => $sid, 'is_current' => 1])->countAllResults()) {
                $this->db->table('school_sessions')->where(['school_id' => $sid, 'session_id' => $id])->update(['is_current' => 1]);
            }
            $this->db->transComplete();

            return $this->back('sessions', 'success', $s['label'] . ' switched on.' . ($copied ? ' ' . $copied . ' classes copied from your last session.' : ''));
        }
        if ($action === 'deactivate') {
            if (! $row || ! $row['is_active']) {
                return $this->back('sessions', 'info', $s['label'] . ' is already off.');
            }
            if ($row['is_current']) {
                return $this->back('sessions', 'error', 'You are working in ' . $s['label'] . '. Choose another session to work in first.');
            }
            $this->db->table('school_sessions')->where(['school_id' => $sid, 'session_id' => $id])->update(['is_active' => 0, 'deactivated_on' => date('Y-m-d')]);

            return $this->back('sessions', 'success', $s['label'] . ' switched off. Its records stay, but no new admissions can go into it.');
        }
        if ($action === 'current') {
            if (! $row || ! $row['is_active']) {
                return $this->back('sessions', 'error', 'Switch ' . $s['label'] . ' on first.');
            }
            $this->db->transStart();
            $this->db->table('school_sessions')->where('school_id', $sid)->update(['is_current' => 0]);
            $this->db->table('school_sessions')->where(['school_id' => $sid, 'session_id' => $id])->update(['is_current' => 1]);
            $this->db->transComplete();

            return $this->back('sessions', 'success', 'You are now working in ' . $s['label'] . '. New admissions go into this session.');
        }

        return $this->back('sessions', 'error', 'Unknown action.');
    }

    /** Sessions that are on and not in the past (new classes / sections switch on there) */
    protected function liveSessions(): array
    {
        $startYear = (int) ($this->session['start_year'] ?? date('Y'));

        return array_column($this->db->query('SELECT ss.session_id FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? AND ss.is_active = 1 AND a.start_year >= ?', [$this->school['id'], $startYear])->getResultArray(), 'session_id');
    }

    public function addClass(string $slug)
    {
        $sid  = (int) $this->school['id'];
        $name = trim(preg_replace('/^class\s+/i', '', (string) $this->request->getPost('name')));
        if ($name === '' || mb_strlen($name) > 20) {
            return $this->back('classes', 'error', 'Enter a class name, e.g. Nursery, LKG or 11.');
        }
        if ($this->db->table('classes')->where(['school_id' => $sid, 'name' => $name])->countAllResults()) {
            return $this->back('classes', 'error', 'Class ' . $name . ' already exists.');
        }
        $edge  = $this->db->query('SELECT MIN(sort_order) lo, MAX(sort_order) hi FROM classes WHERE school_id = ?', [$sid])->getRow();
        $start = $this->request->getPost('position') === 'start';
        $order = $edge->lo === null ? 1 : ($start ? (int) $edge->lo - 1 : (int) $edge->hi + 1);

        $this->db->transStart();
        $this->db->table('classes')->insert(['school_id' => $sid, 'name' => $name, 'sort_order' => $order]);
        $classId = $this->db->insertID();
        $this->db->table('sections')->insert(['school_id' => $sid, 'class_id' => $classId, 'name' => 'A', 'capacity' => 40]);
        $secId = $this->db->insertID();
        foreach ($this->liveSessions() as $ses) {
            $this->db->query('INSERT IGNORE INTO session_classes (school_id, session_id, class_id, is_active) VALUES (?, ?, ?, 1)', [$sid, $ses, $classId]);
            $this->db->query('INSERT IGNORE INTO session_sections (school_id, session_id, section_id, is_active) VALUES (?, ?, ?, 1)', [$sid, $ses, $secId]);
        }
        $this->db->transComplete();

        return $this->back('classes', 'success', 'Class ' . $name . ' added with section A' . ($start ? ' at the start' : '') . ', and switched on in your current session.');
    }

    /** rename | up | down | delete | section (add a section) */
    public function classAction(string $slug, int $id, string $action)
    {
        $sid = (int) $this->school['id'];
        $c   = $this->db->table('classes')->where(['id' => $id, 'school_id' => $sid])->get()->getRowArray();
        if (! $c) {
            return $this->back('classes', 'error', 'Class not found.');
        }
        switch ($action) {
            case 'rename':
                $name = trim(preg_replace('/^class\s+/i', '', (string) $this->request->getPost('name')));
                if ($name === '' || mb_strlen($name) > 20 || $this->db->table('classes')->where(['school_id' => $sid, 'name' => $name, 'id !=' => $id])->countAllResults()) {
                    return $this->back('classes', 'error', 'Choose a different name.');
                }
                $this->db->table('classes')->where('id', $id)->update(['name' => $name]);

                return $this->back('classes', 'success', 'Class ' . $c['name'] . ' renamed to ' . $name . '.');

            case 'up':
            case 'down':
                $n = $this->db->table('classes')->where('school_id', $sid)->where('sort_order ' . ($action === 'up' ? '<' : '>'), $c['sort_order'])
                    ->orderBy('sort_order', $action === 'up' ? 'DESC' : 'ASC')->limit(1)->get()->getRowArray();
                if ($n) {
                    $this->db->transStart();
                    $this->db->table('classes')->where('id', $c['id'])->update(['sort_order' => $n['sort_order']]);
                    $this->db->table('classes')->where('id', $n['id'])->update(['sort_order' => $c['sort_order']]);
                    $this->db->transComplete();
                }

                return $this->back('classes', 'success', 'Order saved. Students move up in this order on promotion.');

            case 'delete':
                if ($this->db->table('student_enrollments')->where('class_id', $id)->countAllResults() || $this->db->table('fee_structure')->where('class_id', $id)->countAllResults()) {
                    return $this->back('classes', 'error', 'Class ' . $c['name'] . ' has student or fee records, so it can’t be deleted. Switch it off for the session instead.');
                }
                $this->db->transStart();
                $secIds = array_column($this->db->table('sections')->select('id')->where('class_id', $id)->get()->getResultArray(), 'id');
                if ($secIds) {
                    $this->db->table('session_sections')->whereIn('section_id', $secIds)->delete();
                    $this->db->table('sections')->whereIn('id', $secIds)->delete();
                }
                $this->db->table('session_classes')->where('class_id', $id)->delete();
                $this->db->table('classes')->where('id', $id)->delete();
                $this->db->transComplete();

                return $this->back('classes', 'success', 'Class ' . $c['name'] . ' deleted.');

            case 'section':
                $taken = array_column($this->db->table('sections')->select('name')->where('class_id', $id)->get()->getResultArray(), 'name');
                $name  = strtoupper(trim((string) $this->request->getPost('name')));
                if ($name === '') {
                    foreach (range('A', 'Z') as $l) {
                        if (! in_array($l, $taken, true)) {
                            $name = $l;
                            break;
                        }
                    }
                }
                if ($name === '' || mb_strlen($name) > 10 || in_array($name, $taken, true)) {
                    return $this->back('classes', 'error', 'Section ' . $name . ' already exists in Class ' . $c['name'] . '.');
                }
                $cap = max(1, min(200, (int) ($this->request->getPost('capacity') ?: 40)));
                $this->db->transStart();
                $this->db->table('sections')->insert(['school_id' => $sid, 'class_id' => $id, 'name' => $name, 'capacity' => $cap]);
                $secId = $this->db->insertID();
                foreach ($this->liveSessions() as $ses) {
                    if ($this->db->table('session_classes')->where(['school_id' => $sid, 'session_id' => $ses, 'class_id' => $id, 'is_active' => 1])->countAllResults()) {
                        $this->db->query('INSERT IGNORE INTO session_sections (school_id, session_id, section_id, is_active) VALUES (?, ?, ?, 1)', [$sid, $ses, $secId]);
                    }
                }
                $this->db->transComplete();

                return $this->back('classes', 'success', 'Section ' . $c['name'] . '-' . $name . ' added (' . $cap . ' seats).');
        }

        return $this->back('classes', 'error', 'Unknown action.');
    }

    /** capacity | delete */
    public function sectionAction(string $slug, int $id, string $action)
    {
        $sec = $this->db->table('sections s')->select('s.*, c.name class_name')->join('classes c', 'c.id = s.class_id')
            ->where(['s.id' => $id, 's.school_id' => $this->school['id']])->get()->getRowArray();
        if (! $sec) {
            return $this->back('classes', 'error', 'Section not found.');
        }
        if ($action === 'capacity') {
            $cap = max(1, min(200, (int) $this->request->getPost('capacity')));
            $this->db->table('sections')->where('id', $id)->update(['capacity' => $cap]);

            return $this->back('classes', 'success', $sec['class_name'] . '-' . $sec['name'] . ' now has ' . $cap . ' seats.');
        }
        if ($action === 'delete') {
            if ($this->db->table('student_enrollments')->where('section_id', $id)->countAllResults()) {
                return $this->back('classes', 'error', 'Section ' . $sec['class_name'] . '-' . $sec['name'] . ' has student records. Switch it off for the session instead.');
            }
            if ($this->db->table('sections')->where('class_id', $sec['class_id'])->countAllResults() <= 1) {
                return $this->back('classes', 'error', 'A class needs at least one section.');
            }
            $this->db->table('session_sections')->where('section_id', $id)->delete();
            $this->db->table('sections')->where('id', $id)->delete();

            return $this->back('classes', 'success', 'Section ' . $sec['class_name'] . '-' . $sec['name'] . ' deleted.');
        }

        return $this->back('classes', 'error', 'Unknown action.');
    }

    /** Switch a class or section on/off in one session, or copy a session's setup */
    public function running(string $slug)
    {
        $sid  = (int) $this->school['id'];
        $ses  = (int) $this->request->getPost('session_id');
        $type = $this->request->getPost('type');
        $on   = (int) (bool) $this->request->getPost('on');
        $id   = (int) $this->request->getPost('id');
        if (! $this->db->table('school_sessions')->where(['school_id' => $sid, 'session_id' => $ses])->countAllResults()) {
            return $this->back('classes', 'error', 'Switch that session on first.', $ses);
        }
        $label = $this->db->table('academic_sessions')->select('label')->where('id', $ses)->get()->getRow()->label;

        if ($type === 'copy') {
            $from = (int) $this->request->getPost('from');
            if (! $from || $from === $ses) {
                return $this->back('classes', 'error', 'Choose a session to copy from.', $ses);
            }
            $n = $this->svc->copySetup($sid, $from, $ses);

            return $this->back('classes', 'success', 'Copied: ' . $n . ' classes now run in ' . $label . '.', $ses);
        }
        if ($type === 'class') {
            $c = $this->db->table('classes')->where(['id' => $id, 'school_id' => $sid])->get()->getRowArray();
            if (! $c) {
                return $this->back('classes', 'error', 'Class not found.', $ses);
            }
            if (! $on && $this->db->table('student_enrollments')->where(['class_id' => $id, 'session_id' => $ses])->countAllResults()) {
                return $this->back('classes', 'error', 'Class ' . $c['name'] . ' has students in ' . $label . '. Move them before switching it off.', $ses);
            }
            $this->db->query('INSERT INTO session_classes (school_id, session_id, class_id, is_active) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE is_active = VALUES(is_active)', [$sid, $ses, $id, $on]);
            if ($on) {   // its sections come on with it the first time
                foreach ($this->db->table('sections')->select('id')->where('class_id', $id)->get()->getResultArray() as $s) {
                    $this->db->query('INSERT IGNORE INTO session_sections (school_id, session_id, section_id, is_active) VALUES (?, ?, ?, 1)', [$sid, $ses, $s['id']]);
                }
            }

            return $this->back('classes', 'success', 'Class ' . $c['name'] . ($on ? ' runs' : ' does not run') . ' in ' . $label . '.', $ses);
        }
        if ($type === 'section') {
            $sec = $this->db->table('sections s')->select('s.*, c.name class_name')->join('classes c', 'c.id = s.class_id')->where(['s.id' => $id, 's.school_id' => $sid])->get()->getRowArray();
            if (! $sec) {
                return $this->back('classes', 'error', 'Section not found.', $ses);
            }
            if (! $on && $this->db->table('student_enrollments')->where(['section_id' => $id, 'session_id' => $ses])->countAllResults()) {
                return $this->back('classes', 'error', 'Section ' . $sec['class_name'] . '-' . $sec['name'] . ' has students in ' . $label . '. Move them before switching it off.', $ses);
            }
            $this->db->query('INSERT INTO session_sections (school_id, session_id, section_id, is_active) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE is_active = VALUES(is_active)', [$sid, $ses, $id, $on]);

            return $this->back('classes', 'success', 'Section ' . $sec['class_name'] . '-' . $sec['name'] . ($on ? ' is open' : ' is closed') . ' in ' . $label . '.', $ses);
        }

        return $this->back('classes', 'error', 'Unknown change.', $ses);
    }
}
