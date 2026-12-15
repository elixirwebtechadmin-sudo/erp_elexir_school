<?php

namespace App\Controllers\School;

/**
 * Configuration → Subjects:
 * subjects of the school (short name, name, type) and which subjects
 * each class section studies in each session, with "apply to all sections".
 */
class Subjects extends BaseSchool
{
    public const TYPES = [
        'scholastic'    => 'Scholastic',
        'co_scholastic' => 'Co-scholastic',
        'practical'     => 'Practical',
        'other'         => 'Other',
    ];

    /** A ready list of common subjects: short name, name, type */
    protected const READY = [
        ['Eng', 'English', 'scholastic'], ['Hin', 'Hindi', 'scholastic'], ['San', 'Sanskrit', 'scholastic'], ['Math', 'Mathematics', 'scholastic'],
        ['EVS', 'Environmental Science', 'scholastic'], ['Sci', 'Science', 'scholastic'], ['SST', 'Social Studies', 'scholastic'],
        ['Phy', 'Physics', 'scholastic'], ['Chem', 'Chemistry', 'scholastic'], ['Bio', 'Biology', 'scholastic'],
        ['Acc', 'Accountancy', 'scholastic'], ['BS', 'Business Studies', 'scholastic'], ['Eco', 'Economics', 'scholastic'],
        ['His', 'History', 'scholastic'], ['Pol Sci', 'Political Science', 'scholastic'], ['Comp', 'Computer', 'scholastic'],
        ['GK', 'General Knowledge', 'co_scholastic'], ['VE', 'Value Education', 'co_scholastic'], ['P T', 'Physical Training', 'co_scholastic'],
        ['Games', 'Games', 'co_scholastic'], ['ART', 'Art & Craft', 'co_scholastic'], ['S & P', 'Story & Poem', 'co_scholastic'],
        ['S D', 'Skill Development', 'co_scholastic'], ['Library', 'Library', 'other'],
        ['Comp. Lab', 'Computer Lab', 'practical'], ['Sci. Lab', 'Science Lab', 'practical'],
    ];

    /** Sessions this school has set up, newest first */
    protected function schoolSessions(): array
    {
        return $this->db->query('SELECT a.id, a.label, ss.is_active, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? ORDER BY a.start_year DESC', [$this->school['id']])->getResultArray();
    }

    protected function back(string $tab, string $type, $msg, ?int $ses = null)
    {
        return redirect()->to($this->url('subjects') . ($ses ? '?ses=' . $ses : '') . '#' . $tab)->with($type, $msg);
    }

    public function index(string $slug)
    {
        $sid      = (int) $this->school['id'];
        $sessions = $this->schoolSessions();
        $ids      = array_map('intval', array_column($sessions, 'id'));
        $ses      = (int) ($this->request->getGet('ses') ?: ($this->session['id'] ?? 0));
        if (! in_array($ses, $ids, true)) {
            $ses = $ids[0] ?? 0;
        }

        $subjects = $this->db->query('SELECT s.*,
                (SELECT COUNT(*) FROM section_subjects x WHERE x.subject_id = s.id AND x.session_id = ?) sections_in,
                (SELECT COUNT(*) FROM exam_results r WHERE r.subject_id = s.id) marks
            FROM subjects s WHERE s.school_id = ? ORDER BY FIELD(s.type, "scholastic", "co_scholastic", "practical", "other"), s.sort_order, s.id', [$ses, $sid])->getResultArray();

        // classes and open sections running in the chosen session
        $classes = [];
        if ($ses) {
            foreach ($this->db->query('SELECT c.id class_id, c.name class_name, sec.id section_id, sec.name section_name
                FROM classes c
                JOIN session_classes sc ON sc.class_id = c.id AND sc.school_id = c.school_id AND sc.session_id = ? AND sc.is_active = 1
                JOIN sections sec ON sec.class_id = c.id
                JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.school_id = c.school_id AND x.is_active = 1
                WHERE c.school_id = ? ORDER BY c.sort_order, c.id, sec.name', [$ses, $ses, $sid])->getResultArray() as $r) {
                $classes[$r['class_id']] ??= ['id' => (int) $r['class_id'], 'name' => $r['class_name'], 'sections' => []];
                $classes[$r['class_id']]['sections'][] = ['id' => (int) $r['section_id'], 'name' => $r['section_name']];
            }
        }
        $assigned = [];   // section id => [subject ids]
        foreach ($this->db->table('section_subjects')->select('section_id, subject_id')->where(['school_id' => $sid, 'session_id' => $ses])->get()->getResultArray() as $r) {
            $assigned[$r['section_id']][] = (int) $r['subject_id'];
        }

        $count = static fn (string $t) => count(array_filter($subjects, static fn ($s) => $s['type'] === $t));

        return $this->render('subjects', [
            'title' => 'Subjects', 'page' => 'subjects', 'subjects' => $subjects, 'types' => self::TYPES,
            'sessions' => $sessions, 'ses' => $ses, 'classes' => array_values($classes), 'assigned' => $assigned,
            'readyMissing' => $this->readyMissing(),
            'stats' => ['total' => count($subjects), 'scholastic' => $count('scholastic'), 'co_scholastic' => $count('co_scholastic'),
                'practical' => $count('practical'), 'other' => $count('other')],
        ]);
    }

    protected function readyMissing(): int
    {
        $have = array_map('mb_strtolower', array_column($this->db->table('subjects')->select('name')->where('school_id', $this->school['id'])->get()->getResultArray(), 'name'));

        return count(array_filter(self::READY, static fn ($r) => ! in_array(mb_strtolower($r[1]), $have, true)));
    }

    /** Add a subject, or edit one (id given) */
    public function save(string $slug)
    {
        $rules = [
            'short_name' => ['label' => 'Short name', 'rules' => 'required|max_length[15]'],
            'name'       => ['label' => 'Subject name', 'rules' => 'required|max_length[60]'],
            'type'       => ['label' => 'Subject type', 'rules' => 'required|in_list[' . implode(',', array_keys(self::TYPES)) . ']'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->to($this->url('subjects') . '#subjects')->withInput()->with('errors', $this->validator->getErrors());
        }
        $sid   = (int) $this->school['id'];
        $id    = (int) $this->request->getPost('id');
        $name  = preg_replace('/\s+/', ' ', trim((string) $this->request->getPost('name')));
        $short = preg_replace('/\s+/', ' ', trim((string) $this->request->getPost('short_name')));
        $type  = (string) $this->request->getPost('type');

        foreach (['name' => $name, 'short_name' => $short] as $col => $val) {
            $dup = $this->db->query('SELECT id FROM subjects WHERE school_id = ? AND LOWER(' . $col . ') = LOWER(?) AND id <> ?', [$sid, $val, $id])->getRow();
            if ($dup) {
                $err = [$col => ($col === 'name' ? 'A subject called “' . $name . '”' : 'The short name “' . $short . '”') . ' is already in your list.'];

                return redirect()->to($this->url('subjects') . '#subjects')->withInput()->with('errors', $err);
            }
        }

        $row = ['short_name' => $short, 'name' => $name, 'type' => $type];
        if ($id) {
            if (! $this->db->table('subjects')->where(['id' => $id, 'school_id' => $sid])->countAllResults()) {
                return $this->back('subjects', 'error', 'Subject not found.');
            }
            $this->db->table('subjects')->where('id', $id)->update($row);

            return $this->back('subjects', 'success', $name . ' saved.');
        }
        $next = (int) ($this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 n FROM subjects WHERE school_id = ?', [$sid])->getRow()->n);
        $this->db->table('subjects')->insert($row + ['school_id' => $sid, 'sort_order' => $next]);

        return $this->back('subjects', 'success', $name . ' added as ' . strtolower(self::TYPES[$type]) . '. Assign it to classes in the next tab.');
    }

    /** Add every subject of the ready list that the school doesn't have yet */
    public function ready(string $slug)
    {
        $sid  = (int) $this->school['id'];
        $have = $this->db->table('subjects')->select('name, short_name')->where('school_id', $sid)->get()->getResultArray();
        $names  = array_map('mb_strtolower', array_column($have, 'name'));
        $shorts = array_map('mb_strtolower', array_filter(array_column($have, 'short_name')));
        $next = (int) ($this->db->query('SELECT COALESCE(MAX(sort_order), 0) n FROM subjects WHERE school_id = ?', [$sid])->getRow()->n);
        $n = 0;
        foreach (self::READY as [$short, $name, $type]) {
            if (in_array(mb_strtolower($name), $names, true)) {
                // fill in the short name and type of a subject that came without them
                $this->db->query('UPDATE subjects SET short_name = ? WHERE school_id = ? AND LOWER(name) = LOWER(?) AND (short_name IS NULL OR short_name = "")', [$short, $sid, $name]);
                continue;
            }
            if (in_array(mb_strtolower($short), $shorts, true)) {
                continue;
            }
            $this->db->table('subjects')->insert(['school_id' => $sid, 'short_name' => $short, 'name' => $name, 'type' => $type, 'sort_order' => ++$next]);
            $n++;
        }

        return $this->back('subjects', $n ? 'success' : 'info', $n ? $n . ' common subjects added. Edit or delete any you don’t teach.' : 'You already have every subject from the ready list.');
    }

    public function delete(string $slug, int $id)
    {
        $sid = (int) $this->school['id'];
        $s   = $this->db->table('subjects')->where(['id' => $id, 'school_id' => $sid])->get()->getRowArray();
        if (! $s) {
            return $this->back('subjects', 'error', 'Subject not found.');
        }
        if ($this->db->table('exam_results')->where('subject_id', $id)->countAllResults()) {
            return $this->back('subjects', 'error', $s['name'] . ' has exam marks, so it can’t be deleted. You can rename it or remove it from classes instead.');
        }
        $this->db->transStart();
        $this->db->table('section_subjects')->where('subject_id', $id)->delete();
        $this->db->table('subjects')->where('id', $id)->delete();
        $this->db->transComplete();

        return $this->back('subjects', 'success', $s['name'] . ' deleted and removed from every class.');
    }

    /**
     * Set the subjects of one or more sections of a class in a session.
     * Each ticked section gets exactly the ticked subjects.
     */
    public function assign(string $slug)
    {
        $sid      = (int) $this->school['id'];
        $ses      = (int) $this->request->getPost('session_id');
        $classId  = (int) $this->request->getPost('class_id');
        $sections = array_map('intval', (array) $this->request->getPost('sections'));
        $subjects = array_map('intval', (array) $this->request->getPost('subjects'));
        if (! $this->db->table('school_sessions')->where(['school_id' => $sid, 'session_id' => $ses])->countAllResults()) {
            return $this->back('assign', 'error', 'Switch that session on first.');
        }
        $class = $this->db->table('classes')->where(['id' => $classId, 'school_id' => $sid])->get()->getRowArray();
        if (! $class) {
            return $this->back('assign', 'error', 'Choose a class.', $ses);
        }
        // only open sections of that class in that session
        $valid = $sections ? $this->db->query('SELECT sec.id, sec.name FROM sections sec
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.school_id = sec.school_id AND x.is_active = 1
            WHERE sec.class_id = ? AND sec.school_id = ? AND sec.id IN ?', [$ses, $classId, $sid, $sections])->getResultArray() : [];
        if (! $valid) {
            return $this->back('assign', 'error', 'Tick at least one section of Class ' . $class['name'] . '.', $ses);
        }
        $subjects = $subjects ? array_map('intval', array_column($this->db->table('subjects')->select('id')->where('school_id', $sid)->whereIn('id', $subjects)->get()->getResultArray(), 'id')) : [];

        $this->db->transStart();
        foreach ($valid as $sec) {
            $this->db->table('section_subjects')->where(['session_id' => $ses, 'section_id' => $sec['id']])->delete();
            $gone = $this->db->table('subject_teachers')->where(['session_id' => $ses, 'section_id' => $sec['id']]);   // teachers of subjects no longer taught there
            if ($subjects) {
                $gone->whereNotIn('subject_id', $subjects);
            }
            $gone->delete();
            if ($subjects) {
                $this->db->table('section_subjects')->insertBatch(array_map(static fn ($sub) => ['school_id' => $sid, 'session_id' => $ses, 'section_id' => $sec['id'], 'subject_id' => $sub], $subjects));
            }
        }
        $this->db->transComplete();

        $label = $this->db->table('academic_sessions')->select('label')->where('id', $ses)->get()->getRow()->label;
        $names = implode(', ', array_column($valid, 'name'));
        $msg   = count($subjects) . ' subject' . (count($subjects) === 1 ? '' : 's') . ' set for Class ' . $class['name'] . ' · '
            . (count($valid) > 1 ? 'sections ' : 'section ') . $names . ' in ' . $label . '.';

        return redirect()->to($this->url('subjects') . '?ses=' . $ses . '&class=' . $classId . '#assign')->with('success', $msg);
    }

    /** Copy every class's subjects from another session (replaces this session's) */
    public function copy(string $slug)
    {
        $sid  = (int) $this->school['id'];
        $ses  = (int) $this->request->getPost('session_id');
        $from = (int) $this->request->getPost('from');
        $ok   = $this->db->table('school_sessions')->where('school_id', $sid)->whereIn('session_id', [$ses, $from])->countAllResults() === 2;
        if (! $ok || $from === $ses) {
            return $this->back('assign', 'error', 'Choose another session to copy from.', $ses);
        }
        $n = $this->svc->copySubjects($sid, $from, $ses);

        return $this->back('assign', 'success', 'Subjects copied to ' . $n . ' section' . ($n === 1 ? '' : 's') . '.', $ses);
    }
}
