<?php

namespace App\Controllers\School;

use App\Libraries\Timetable;

/**
 * Combined periods: subjects where the students of some sections split by their choice at the same time.
 * Example: Science for 3-A and 3-B: PCB students sit in 3-A with the Biology teacher, PCM students in 3-B with the
 * Maths teacher, every Science period, in both sections at once.
 */
class TimetableGroups extends BaseSchool
{
    protected function tt(): Timetable
    {
        return new Timetable($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0));
    }

    public function index(string $slug)
    {
        $tt     = $this->tt();
        $tt->seedSlots();
        $groups = $tt->groups();
        $ses    = (int) $tt->session;
        // students per section, choices per option, students without a choice per group
        $strength = array_column($this->db->query('SELECT e.section_id, COUNT(*) n FROM student_enrollments e JOIN students st ON st.id = e.student_id
            WHERE e.school_id = ? AND e.session_id = ? AND e.status = "Studying" AND st.status = "Active" GROUP BY e.section_id', [$tt->school, $ses])->getResultArray(), 'n', 'section_id');
        $chosen = [];
        foreach ($this->db->query('SELECT c.group_id, c.option_id, COUNT(*) n FROM student_group_choices c JOIN student_enrollments e ON e.id = c.enrollment_id JOIN students st ON st.id = e.student_id
                JOIN tt_group_sections gs ON gs.group_id = c.group_id AND gs.section_id = e.section_id
                WHERE e.session_id = ? AND e.status = "Studying" AND st.status = "Active" GROUP BY c.group_id, c.option_id', [$ses])->getResultArray() as $r) {
            $chosen[(int) $r['group_id']][(int) $r['option_id']] = (int) $r['n'];
        }
        $used = array_column($this->db->query('SELECT e.group_id, COUNT(DISTINCT e.version_id) n FROM tt_entries e JOIN tt_versions v ON v.id = e.version_id
            WHERE v.school_id = ? AND v.session_id = ? AND e.group_id IS NOT NULL GROUP BY e.group_id', [$tt->school, $ses])->getResultArray(), 'n', 'group_id');
        $cap = array_column($this->db->query('SELECT sec.id, COALESCE(x.capacity, sec.capacity) cap FROM sections sec JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ?',
            [$ses, $tt->school])->getResultArray(), 'cap', 'id');

        return $this->render('tt_groups', ['title' => 'Combined Periods', 'page' => 'tt-groups', 'groups' => $groups, 'classes' => $tt->classes(), 'sections' => $tt->sections(),
            'subjects' => $tt->subjects(), 'teachers' => $tt->teachers(), 'secSubjects' => $tt->sectionSubjects(), 'loads' => $tt->loads(), 'st' => $tt->subjectTeachers(),
            'strength' => array_map('intval', $strength), 'chosen' => $chosen, 'used' => array_map('intval', $used), 'cap' => array_map('intval', $cap), 'week' => array_sum(array_map('count', $tt->periodsByDay()))]);
    }

    public function save(string $slug)
    {
        $tt   = $this->tt();
        $in   = json_decode((string) $this->request->getPost('data'), true) ?: [];
        $id   = (int) ($in['id'] ?? 0);
        $old  = $id ? ($tt->groups()[$id] ?? null) : null;
        if ($id && ! $old) {
            return $this->json(['error' => 'Combined period not found.']);
        }
        $clean = static fn ($v, $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $v))), 0, $n);
        $name  = $clean($in['name'] ?? '', 80);
        $short = $clean($in['short'] ?? '', 20) ?: mb_substr($name, 0, 20);
        $per   = (int) ($in['periods'] ?? 0);
        $all   = array_column($tt->sections(), null, 'id');
        $secs  = array_values(array_unique(array_filter(array_map('intval', (array) ($in['secs'] ?? [])), static fn ($s) => isset($all[$s]))));
        $sub   = (int) ($in['subject_id'] ?? 0) ?: null;
        $subs  = $tt->subjects();
        $tch   = $tt->teachers();
        if ($name === '') {
            return $this->json(['error' => 'Write a name, e.g. Science (PCM / PCB).']);
        }
        if (! $secs) {
            return $this->json(['error' => 'Tick the sections whose students take this together.']);
        }
        if ($per < 1 || $per > 20) {
            return $this->json(['error' => 'Periods a week must be 1 to 20.']);
        }
        if ($sub && ! isset($subs[$sub])) {
            return $this->json(['error' => 'Choose the subject again.']);
        }
        // a subject can be replaced by one combined period per section
        if ($sub) {
            foreach ($tt->groups() as $g) {
                if ($g['id'] !== $id && $g['subject_id'] === $sub && array_intersect($g['secs'], $secs)) {
                    return $this->json(['error' => $subs[$sub]['name'] . ' of ' . implode(', ', array_map(static fn ($s) => $all[$s]['label'], array_intersect($g['secs'], $secs))) . ' is already in “' . $g['name'] . '”.']);
                }
            }
        }
        $opts  = [];
        $names = $teachersUsed = $roomsUsed = [];
        foreach (array_slice((array) ($in['opts'] ?? []), 0, 8) as $i => $o) {
            $on = $clean($o['name'] ?? '', 40);
            if ($on === '') {
                continue;
            }
            $t    = (int) ($o['teacher_id'] ?? 0) ?: null;
            $os   = (int) ($o['subject_id'] ?? 0) ?: null;
            $room = (int) ($o['room_section_id'] ?? 0) ?: null;
            $rTxt = $room ? null : ($clean($o['room'] ?? '', 40) ?: null);
            $low  = mb_strtolower($on);
            if (isset($names[$low])) {
                return $this->json(['error' => 'Two options are called “' . $on . '”.']);
            }
            if ($t && ! isset($tch[$t])) {
                return $this->json(['error' => 'Choose the teacher of “' . $on . '” again.']);
            }
            if ($t && isset($teachersUsed[$t])) {
                return $this->json(['error' => $tch[$t]['name'] . ' can’t teach “' . $teachersUsed[$t] . '” and “' . $on . '” at the same time. Choose another teacher.']);
            }
            if ($os && ! isset($subs[$os])) {
                return $this->json(['error' => 'Choose the subject of “' . $on . '” again.']);
            }
            if ($room && ! in_array($room, $secs, true)) {
                return $this->json(['error' => '“' . $on . '” sits in a section that is not ticked.']);
            }
            if ($room && isset($roomsUsed[$room])) {
                return $this->json(['error' => '“' . $roomsUsed[$room] . '” and “' . $on . '” can’t both sit in ' . $all[$room]['label'] . '. Choose another classroom or a room (lab, hall…).']);
            }
            $names[$low] = true;
            $t && $teachersUsed[$t] = $on;
            $room && $roomsUsed[$room] = $on;
            $opts[] = ['id' => (int) ($o['id'] ?? 0), 'name' => $on, 'subject_id' => $os, 'teacher_id' => $t, 'room_section_id' => $room, 'room' => $rTxt, 'sort' => $i + 1];
        }
        if (! $opts) {
            return $this->json(['error' => 'Add the options students choose from, e.g. PCB and PCM.']);
        }
        $this->db->transStart();
        $row = ['name' => $name, 'short_name' => $short, 'subject_id' => $sub, 'periods' => $per];
        if ($id) {
            $this->db->table('tt_groups')->where('id', $id)->update($row);
        } else {
            $this->db->table('tt_groups')->insert($row + ['school_id' => $tt->school, 'session_id' => $tt->session, 'created_by' => (int) $this->me['id']]);
            $id = (int) $this->db->insertID();
        }
        $this->db->table('tt_group_sections')->where('group_id', $id)->delete();
        $this->db->table('tt_group_sections')->insertBatch(array_map(static fn ($s) => ['group_id' => $id, 'section_id' => $s], $secs));
        $keep = [];
        $oldIds = $old ? array_column($old['opts'], 'id') : [];
        foreach ($opts as $o) {
            $oid = $o['id'];
            unset($o['id']);
            if ($oid && in_array($oid, $oldIds, true)) {
                $this->db->table('tt_group_options')->where('id', $oid)->update($o);
            } else {
                $this->db->table('tt_group_options')->insert($o + ['group_id' => $id]);
                $oid = (int) $this->db->insertID();
            }
            $keep[] = $oid;
        }
        $this->db->table('tt_group_options')->where('group_id', $id)->whereNotIn('id', $keep)->delete();   // their students' choices go with them
        // sections taken out: their choices and their periods in saved timetables
        $removed = [];
        if ($old && ($gone = array_values(array_diff($old['secs'], $secs)))) {
            $this->db->query('DELETE c FROM student_group_choices c JOIN student_enrollments e ON e.id = c.enrollment_id WHERE c.group_id = ? AND e.section_id IN ?', [$id, $gone]);
            $this->db->table('tt_entries')->where('group_id', $id)->whereIn('section_id', $gone)->delete();
            $removed = array_map(static fn ($s) => $all[$s]['label'], $gone);
        }
        $this->db->transComplete();
        $added = $old ? array_diff($secs, $old['secs']) : [];
        $msg   = '“' . $name . '” saved: ' . $per . ' periods a week for ' . implode(' + ', array_map(static fn ($s) => $all[$s]['label'], $secs)) . ', at the same time.';
        $removed && $msg .= ' Taken out of its periods in saved timetables: ' . implode(', ', $removed) . '.';
        ($added || ! $old || $old['periods'] !== $per) && $msg .= ' Generate the timetable again to place it.';

        return $this->json(['message' => $msg, 'id' => $id]);
    }

    public function delete(string $slug, int $id)
    {
        $tt = $this->tt();
        $g  = $tt->groups()[$id] ?? null;
        if (! $g) {
            return $this->json(['error' => 'Combined period not found.']);
        }
        $n = (int) $this->db->query('SELECT COUNT(DISTINCT version_id) n FROM tt_entries WHERE group_id = ?', [$id])->getRow()->n;
        $this->db->table('tt_groups')->where('id', $id)->delete();   // its periods in timetables and the students' choices go too

        return $this->json(['message' => '“' . $g['name'] . '” deleted' . ($n ? '; its periods were taken out of ' . $n . ' timetable' . ($n === 1 ? '' : 's') . ' (generate again to fill them)' : '') . '.']);
    }

    /** Students of the group's sections with their choice */
    public function students(string $slug, int $id)
    {
        $tt = $this->tt();
        $g  = $tt->groups()[$id] ?? null;
        if (! $g) {
            return $this->json(['error' => 'Combined period not found.']);
        }
        $rows = $this->db->query('SELECT e.id, e.roll_no, e.section_id, st.name, st.admission_no, st.gender, c.option_id FROM student_enrollments e JOIN students st ON st.id = e.student_id
                LEFT JOIN student_group_choices c ON c.enrollment_id = e.id AND c.group_id = ?
                JOIN sections sec ON sec.id = e.section_id
                WHERE e.session_id = ? AND e.section_id IN ? AND e.status = "Studying" AND st.status = "Active" ORDER BY sec.name, e.roll_no, st.name',
            [$id, $tt->session, $g['secs']])->getResultArray();

        return $this->json(['rows' => array_map(static fn ($r) => ['id' => (int) $r['id'], 'roll' => (int) $r['roll_no'], 'sec' => (int) $r['section_id'], 'name' => $r['name'], 'adm' => $r['admission_no'],
            'gender' => $r['gender'], 'opt' => $r['option_id'] ? (int) $r['option_id'] : 0], $rows)]);
    }

    public function saveChoices(string $slug, int $id)
    {
        $tt = $this->tt();
        $g  = $tt->groups()[$id] ?? null;
        if (! $g) {
            return $this->json(['error' => 'Combined period not found.']);
        }
        $in   = json_decode((string) $this->request->getPost('data'), true) ?: [];
        $opts = array_column($g['opts'], 'name', 'id');
        $ok   = array_column($this->db->query('SELECT e.id FROM student_enrollments e WHERE e.session_id = ? AND e.section_id IN ?', [$tt->session, $g['secs']])->getResultArray(), 'id', 'id');
        $set  = $clear = 0;
        $this->db->transStart();
        foreach ((array) $in as $enr => $opt) {
            $enr = (int) $enr;
            $opt = (int) $opt;
            if (! isset($ok[$enr])) {
                continue;
            }
            if (! $opt) {
                $this->db->table('student_group_choices')->where(['enrollment_id' => $enr, 'group_id' => $id])->delete();
                $clear++;
            } elseif (isset($opts[$opt])) {
                $this->db->query('INSERT INTO student_group_choices (enrollment_id, group_id, option_id, updated_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE option_id = VALUES(option_id), updated_by = VALUES(updated_by)',
                    [$enr, $id, $opt, (int) $this->me['id']]);
                $set++;
            }
        }
        $this->db->transComplete();
        $counts = array_column($this->db->query('SELECT c.option_id, COUNT(*) n FROM student_group_choices c JOIN student_enrollments e ON e.id = c.enrollment_id WHERE c.group_id = ? AND e.section_id IN ? GROUP BY c.option_id', [$id, $g['secs']])->getResultArray(), 'n', 'option_id');

        return $this->json(['message' => 'Choices saved for ' . $g['name'] . ': ' . implode(', ', array_map(static fn ($oid, $n) => $n . ' ' . ($counts[$oid] ?? 0), array_keys($opts), $opts)) . '.']);
    }
}
