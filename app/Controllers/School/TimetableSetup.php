<?php

namespace App\Controllers\School;

use App\Libraries\Timetable;

/**
 * Timetable setup: Period Master (bell schedule), subject and class availability, teacher settings,
 * and what to generate (classes, periods per week, rules).
 */
class TimetableSetup extends BaseSchool
{
    protected function tt(): Timetable
    {
        return new Timetable($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0));
    }

    protected function base(Timetable $tt): array
    {
        return ['tt' => $tt, 'days' => $tt->settings()['days'], 'pbd' => $tt->periodsByDay(), 'maxP' => $tt->maxPeriod(), 'times' => $tt->periodTimes()];
    }

    /* ------------------------------------------------------------------ period master */

    public function periods(string $slug)
    {
        $tt = $this->tt();
        $tt->seedSlots();
        $used = (int) $this->db->query('SELECT COUNT(*) n FROM tt_versions WHERE school_id = ? AND session_id = ?', [$tt->school, $tt->session])->getRow()->n;

        return $this->render('tt_periods', ['title' => 'Period Master', 'page' => 'tt-periods', 's' => $tt->settings(), 'slots' => $tt->slots(), 'versions' => $used]);
    }

    public function savePeriods(string $slug)
    {
        $tt  = $this->tt();
        $in  = json_decode((string) $this->request->getPost('data'), true) ?: [];
        $st  = (string) ($in['start_time'] ?? '');
        $wd  = array_values(array_unique(array_filter(array_map('intval', (array) ($in['days'] ?? [])), static fn ($d) => $d >= 1 && $d <= 7)));
        $rows = (array) ($in['slots'] ?? []);
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $st)) {
            return $this->json(['error' => 'Enter the school start time.']);
        }
        if (! $wd) {
            return $this->json(['error' => 'Tick the working days.']);
        }
        if (! $rows || count($rows) > 30) {
            return $this->json(['error' => 'Add the day’s slots (up to 30).']);
        }
        $clean = [];
        foreach ($rows as $i => $r) {
            $type = in_array($r['type'] ?? '', Timetable::TYPES, true) ? $r['type'] : 'Period';
            $name = trim(mb_substr(strip_tags((string) ($r['name'] ?? '')), 0, 40)) ?: $type;
            $min  = (int) ($r['minutes'] ?? 0);
            if ($min < 1 || $min > 240) {
                return $this->json(['error' => '“' . $name . '”: minutes must be 1 to 240.']);
            }
            $days = array_values(array_intersect(array_map('intval', (array) ($r['days'] ?? [])), $wd));
            if (! $days) {
                return $this->json(['error' => '“' . $name . '” has no days ticked.']);
            }
            $clean[] = ['type' => $type, 'name' => $name, 'minutes' => $min, 'days' => implode(',', $days), 'sort' => $i + 1];
        }
        if (! array_filter($clean, static fn ($r) => $r['type'] === 'Period')) {
            return $this->json(['error' => 'Add at least one Period.']);
        }
        $end = strtotime('2000-01-01 ' . $st) + array_sum(array_column($clean, 'minutes')) * 60;
        if ($end > strtotime('2000-01-01 23:59')) {
            return $this->json(['error' => 'The school day goes past midnight. Check the minutes.']);
        }
        $this->db->transStart();
        $this->db->table('tt_settings')->where(['school_id' => $tt->school, 'session_id' => $tt->session])->update(['start_time' => $st . ':00', 'working_days' => implode(',', $wd)]);
        $this->db->table('tt_slots')->where(['school_id' => $tt->school, 'session_id' => $tt->session])->delete();
        foreach ($clean as $c) {
            $this->db->table('tt_slots')->insert($c + ['school_id' => $tt->school, 'session_id' => $tt->session]);
        }
        $this->db->transComplete();
        $tt->renumber();
        $n = count(array_filter($clean, static fn ($r) => $r['type'] === 'Period'));

        return $this->json(['message' => 'Period master saved: ' . $n . ' periods, school ' . substr($st, 0, 5) . ' to ' . date('H:i', $end) . ' on the longest day.']);
    }

    /* ------------------------------------------------------------------ availability (subject / class) */

    public function availability(string $slug, string $kind)
    {
        if (! in_array($kind, ['subject', 'class'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $tt = $this->tt();
        $tt->seedSlots();
        $items = $kind === 'subject' ? array_values($tt->subjects()) : $tt->classes();

        return $this->render('tt_availability', ['title' => $kind === 'subject' ? 'Subject Availability' : 'Class Availability', 'page' => 'tt-' . $kind . '-avail', 'kind' => $kind,
            'items' => $items, 'blocks' => $tt->blocks()[$kind]] + $this->base($tt));
    }

    public function saveAvailability(string $slug, string $kind)
    {
        if (! in_array($kind, ['subject', 'class', 'teacher'], true)) {
            return $this->json(['error' => 'Unknown.']);
        }
        $tt  = $this->tt();
        $ref = (int) $this->request->getPost('ref');
        $ok  = match ($kind) {
            'subject' => isset($tt->subjects()[$ref]),
            'class'   => in_array($ref, array_column($tt->classes(), 'id'), true),
            'teacher' => isset($tt->teachers()[$ref]),
        };
        if (! $ok) {
            return $this->json(['error' => 'Not found.']);
        }
        $cells = array_filter(explode(',', (string) $this->request->getPost('blocked')));
        $tt->saveBlocks($kind, $ref, $cells);
        $name = match ($kind) {
            'subject' => $tt->subjects()[$ref]['name'],
            'class'   => 'Class ' . array_column($tt->classes(), 'name', 'id')[$ref],
            'teacher' => $tt->teachers()[$ref]['name'],
        };

        return $this->json(['message' => $name . ': ' . (count($cells) ? count($cells) . ' period' . (count($cells) === 1 ? '' : 's') . ' marked not available.' : 'available in every period.')]);
    }

    /* ------------------------------------------------------------------ teacher settings */

    public function teachers(string $slug)
    {
        $tt = $this->tt();
        $tt->seedSlots();
        // what Configuration already gives each teacher
        $load = [];
        $loads = $tt->loads();
        foreach ($tt->subjectTeachers() as $sec => $subs) {
            foreach ($subs as $sub => $u) {
                $load[$u]['pairs'][] = [$sec, $sub];
                $load[$u]['periods'] = ($load[$u]['periods'] ?? 0) + ($loads[$sec][$sub] ?? 0);
            }
        }
        $ct = array_count_values($tt->classTeachers());

        return $this->render('tt_teachers', ['title' => 'Teacher Settings', 'page' => 'tt-teachers', 'teachers' => $tt->teachers(), 'ts' => $tt->teacherSettings(), 'load' => $load, 'ct' => $ct,
            'ctOf' => $tt->classTeachers(), 'subjects' => $tt->subjects(), 'classes' => $tt->classes(), 'sections' => array_column($tt->sections(), 'label', 'id'), 'blocks' => $tt->blocks()['teacher']] + $this->base($tt));
    }

    public function saveTeacher(string $slug)
    {
        $tt = $this->tt();
        $p  = $this->request->getPost();
        $id = (int) ($p['id'] ?? 0);
        if (! isset($tt->teachers()[$id])) {
            return $this->json(['error' => 'Teacher not found.']);
        }
        $subs = array_values(array_intersect(array_map('intval', (array) ($p['subjects'] ?? [])), array_keys($tt->subjects())));
        $cls  = array_values(array_intersect(array_map('intval', (array) ($p['classes'] ?? [])), array_column($tt->classes(), 'id')));
        $max  = max(1, min(12, (int) ($p['max_day'] ?? 6)));
        $wk   = trim((string) ($p['max_week'] ?? '')) === '' ? null : max(1, min(72, (int) $p['max_week']));
        $this->db->query('REPLACE INTO tt_teachers (school_id, session_id, user_id, max_day, max_week, subjects, classes) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$tt->school, $tt->session, $id, $max, $wk, implode(',', $subs) ?: null, implode(',', $cls) ?: null]);
        $tt->saveBlocks('teacher', $id, array_filter(explode(',', (string) ($p['blocked'] ?? ''))));

        return $this->json(['message' => $tt->teachers()[$id]['name'] . ' saved.']);
    }

    /* ------------------------------------------------------------------ generate setup */

    public function setup(string $slug)
    {
        $tt = $this->tt();
        $tt->seedSlots();
        $s = $tt->settings();

        return $this->render('tt_setup', ['title' => 'Timetable Setup', 'page' => 'tt-setup', 's' => $s, 'sections' => $tt->sections(), 'classes' => $tt->classes(),
            'chosen' => array_column($tt->genSections(), 'id'), 'secSubjects' => $tt->sectionSubjects(), 'loads' => $tt->loads(), 'subjects' => $tt->subjects(),
            'st' => $tt->subjectTeachers(), 'ct' => $tt->classTeachers(), 'teachers' => $tt->teachers(), 'ts' => $tt->teacherSettings(),
            'groups' => array_map(static fn ($g) => ['id' => $g['id'], 'name' => $g['name'], 'short' => $g['short'], 'periods' => $g['periods'], 'secs' => $g['secs'], 'teachers' => $g['teachers'], 'sub' => $g['subject_id'], 'opts' => count($g['opts'])], $tt->groups()),
            'replaced' => $tt->replaced()] + $this->base($tt));
    }

    public function saveSetup(string $slug)
    {
        $tt  = $this->tt();
        $in  = json_decode((string) $this->request->getPost('data'), true) ?: [];
        $all = array_map('intval', array_column($tt->sections(), 'id'));
        $sel = array_values(array_intersect(array_map('intval', (array) ($in['sections'] ?? [])), $all));
        if (! $sel) {
            return $this->json(['error' => 'Tick the classes to make the timetable for.']);
        }
        $this->db->table('tt_settings')->where(['school_id' => $tt->school, 'session_id' => $tt->session])->update([
            'sections' => count($sel) === count($all) ? null : implode(',', $sel),
            'class_teacher_first' => empty($in['class_teacher_first']) ? 0 : 1, 'practical_exclusive' => empty($in['practical_exclusive']) ? 0 : 1,
            'max_same_subject_day' => max(1, min(4, (int) ($in['max_same_subject_day'] ?? 2))), 'max_continuous' => max(2, min(8, (int) ($in['max_continuous'] ?? 4)))]);
        $secSubs = $tt->sectionSubjects();
        $rows    = [];
        $over    = [];
        $pbd     = $tt->periodsByDay();
        $week    = array_sum(array_map('count', $pbd));
        $repl   = $tt->replaced();
        $gWeek  = [];
        foreach ($tt->groups() as $g) {
            foreach ($g['secs'] as $gs) {
                $gWeek[$gs] = ($gWeek[$gs] ?? 0) + $g['periods'];
            }
        }
        foreach ((array) ($in['loads'] ?? []) as $sec => $subs) {
            $sec = (int) $sec;
            if (! in_array($sec, $all, true)) {
                continue;
            }
            $sum = $gWeek[$sec] ?? 0;   // combined periods take periods too
            foreach ((array) $subs as $sub => $n) {
                $sub = (int) $sub;
                $n   = max(0, min(30, (int) $n));
                if (in_array($sub, $secSubs[$sec] ?? [], true)) {
                    $rows[] = ['school_id' => $tt->school, 'session_id' => $tt->session, 'section_id' => $sec, 'subject_id' => $sub, 'periods' => $n];
                    isset($repl[$sec][$sub]) || $sum += $n;
                }
            }
            if ($sum > $week) {
                $over[] = array_column($tt->sections(), 'label', 'id')[$sec] . ' (' . $sum . ' of ' . $week . ')';
            }
        }
        if ($over) {
            return $this->json(['error' => 'More periods than the week has: ' . implode(', ', $over) . '.']);
        }
        $this->db->transStart();
        $this->db->table('tt_loads')->where(['school_id' => $tt->school, 'session_id' => $tt->session])->delete();
        foreach (array_chunk($rows, 500) as $c) {
            $this->db->table('tt_loads')->insertBatch($c);
        }
        $this->db->transComplete();

        return $this->json(['message' => 'Setup saved for ' . count($sel) . ' section' . (count($sel) === 1 ? '' : 's') . '.']);
    }
}
