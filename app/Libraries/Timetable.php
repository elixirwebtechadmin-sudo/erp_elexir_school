<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Timetable data for one school + session: settings, bell schedule (with times worked out from the start time
 * and each slot's minutes), sections, subjects per section, periods per week, teachers, availability blocks.
 */
class Timetable
{
    public const DAYS  = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
    public const SHORT = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
    public const TYPES = ['Assembly', 'Attendance', 'Period', 'Short Break', 'Lunch', 'Other'];

    protected array $cache = [];

    public function __construct(public BaseConnection $db, public int $school, public int $session)
    {
    }

    public function settings(): array
    {
        if (isset($this->cache['settings'])) {
            return $this->cache['settings'];
        }
        $w = ['school_id' => $this->school, 'session_id' => $this->session];
        $s = $this->db->table('tt_settings')->where($w)->get()->getRowArray();
        if (! $s) {
            $this->db->table('tt_settings')->ignore(true)->insert($w);
            $s = $this->db->table('tt_settings')->where($w)->get()->getRowArray();
        }
        $s['days'] = array_values(array_filter(array_map('intval', explode(',', (string) $s['working_days'])), static fn ($d) => $d >= 1 && $d <= 7));

        return $this->cache['settings'] = $s;
    }

    /** A sensible school day to start from */
    public function seedSlots(): void
    {
        if ($this->db->table('tt_slots')->where(['school_id' => $this->school, 'session_id' => $this->session])->countAllResults()) {
            return;
        }
        $days = implode(',', $this->settings()['days']);
        $rows = [['Assembly', 'Assembly', 15], ['Attendance', 'Attendance', 5], ['Period', 'Period 1', 40], ['Period', 'Period 2', 40], ['Short Break', 'Tea Break', 10],
            ['Period', 'Period 3', 40], ['Period', 'Period 4', 40], ['Lunch', 'Lunch', 30], ['Period', 'Period 5', 40], ['Period', 'Period 6', 40], ['Period', 'Period 7', 35], ['Period', 'Period 8', 35]];
        foreach ($rows as $i => [$t, $n, $m]) {
            $this->db->table('tt_slots')->insert(['school_id' => $this->school, 'session_id' => $this->session, 'sort' => $i + 1, 'type' => $t, 'name' => $n, 'minutes' => $m, 'days' => $days]);
        }
        $this->renumber();
    }

    /** Period slots are numbered 1, 2, 3… in order */
    public function renumber(): void
    {
        $n = 0;
        foreach ($this->db->table('tt_slots')->where(['school_id' => $this->school, 'session_id' => $this->session])->orderBy('sort, id')->get()->getResultArray() as $s) {
            $this->db->table('tt_slots')->where('id', $s['id'])->update(['period_no' => $s['type'] === 'Period' ? ++$n : null]);
        }
        unset($this->cache['slots']);
    }

    public function slots(): array
    {
        return $this->cache['slots'] ??= array_map(static function ($s) {
            $s['day_list'] = array_values(array_filter(array_map('intval', explode(',', (string) $s['days']))));

            return $s;
        }, $this->db->table('tt_slots')->where(['school_id' => $this->school, 'session_id' => $this->session])->orderBy('sort, id')->get()->getResultArray());
    }

    /** One day's bell schedule with start / end times: each slot starts when the one before it ends */
    public function dayPlan(int $day): array
    {
        $t   = strtotime('2000-01-01 ' . $this->settings()['start_time']);
        $out = [];
        foreach ($this->slots() as $s) {
            if (! in_array($day, $s['day_list'], true)) {
                continue;
            }
            $end   = $t + (int) $s['minutes'] * 60;
            $out[] = $s + ['start' => date('H:i', $t), 'end' => date('H:i', $end)];
            $t     = $end;
        }

        return $out;
    }

    /** day => [period_no, …] for the working days */
    public function periodsByDay(): array
    {
        $out = [];
        foreach ($this->settings()['days'] as $d) {
            $out[$d] = array_values(array_map('intval', array_column(array_filter($this->dayPlan($d), static fn ($s) => $s['type'] === 'Period'), 'period_no')));
        }

        return $out;
    }

    /** day => period_no => [start, end] */
    public function periodTimes(): array
    {
        $out = [];
        foreach ($this->settings()['days'] as $d) {
            foreach ($this->dayPlan($d) as $s) {
                if ($s['type'] === 'Period') {
                    $out[$d][(int) $s['period_no']] = [$s['start'], $s['end']];
                }
            }
        }

        return $out;
    }

    public function maxPeriod(): int
    {
        return (int) max([0, ...array_map(static fn ($s) => (int) $s['period_no'], $this->slots())]);
    }

    /** Active sections of the session, in class order */
    public function sections(): array
    {
        return $this->cache['sections'] ??= $this->db->query('SELECT sec.id, sec.class_id, sec.name, c.name class_name, CONCAT(c.name, "-", sec.name) label
            FROM sections sec JOIN classes c ON c.id = sec.class_id
            JOIN session_classes sc ON sc.class_id = c.id AND sc.session_id = ? AND sc.is_active = 1
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            WHERE c.school_id = ? ORDER BY c.sort_order, c.id, sec.name', [$this->session, $this->session, $this->school])->getResultArray();
    }

    /** Sections chosen for generating (all when none chosen yet) */
    public function genSections(): array
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $this->settings()['sections'])));

        return $ids ? array_values(array_filter($this->sections(), static fn ($s) => in_array((int) $s['id'], $ids, true))) : $this->sections();
    }

    public function classes(): array
    {
        $out = [];
        foreach ($this->sections() as $s) {
            $out[$s['class_id']] ??= ['id' => (int) $s['class_id'], 'name' => $s['class_name'], 'sections' => []];
            $out[$s['class_id']]['sections'][] = $s;
        }

        return array_values($out);
    }

    public function subjects(): array
    {
        return $this->cache['subjects'] ??= array_column($this->db->table('subjects')->select('id, name, short_name, type')->where('school_id', $this->school)->orderBy('sort_order, name')->get()->getResultArray(), null, 'id');
    }

    /** section => [subject ids] (from Configuration → Subjects) */
    public function sectionSubjects(): array
    {
        $out = [];
        foreach ($this->db->table('section_subjects')->select('section_id, subject_id')->where(['school_id' => $this->school, 'session_id' => $this->session])->get()->getResultArray() as $r) {
            $out[(int) $r['section_id']][] = (int) $r['subject_id'];
        }

        return $out;
    }

    /** section => subject => periods per week */
    public function loads(): array
    {
        $out = [];
        foreach ($this->db->table('tt_loads')->where(['school_id' => $this->school, 'session_id' => $this->session])->get()->getResultArray() as $r) {
            $out[(int) $r['section_id']][(int) $r['subject_id']] = (int) $r['periods'];
        }

        return $out;
    }

    /** section => class teacher (Configuration → Class Teacher) */
    public function classTeachers(): array
    {
        return array_map('intval', array_column($this->db->table('class_teachers')->where(['school_id' => $this->school, 'session_id' => $this->session])->get()->getResultArray(), 'user_id', 'section_id'));
    }

    /** section => subject => teacher (Configuration → Subject Teachers) */
    public function subjectTeachers(): array
    {
        $out = [];
        foreach ($this->db->table('subject_teachers')->where(['school_id' => $this->school, 'session_id' => $this->session])->get()->getResultArray() as $r) {
            $out[(int) $r['section_id']][(int) $r['subject_id']] = (int) $r['user_id'];
        }

        return $out;
    }

    /** Staff who can teach (active, not parents / students) */
    public function teachers(): array
    {
        return $this->cache['teachers'] ??= array_column($this->db->query('SELECT u.id, u.name, r.name role, sp.designation, sp.employee_code, sp.photo_url
            FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.school_id = ? AND u.status = "Active" AND r.role_key IN ("teacher", "school_admin") ORDER BY r.role_key = "school_admin", u.name', [$this->school])->getResultArray(), null, 'id');
    }

    /** teacher => settings (defaults filled in) */
    public function teacherSettings(): array
    {
        $rows = array_column($this->db->table('tt_teachers')->where(['school_id' => $this->school, 'session_id' => $this->session])->get()->getResultArray(), null, 'user_id');
        $out  = [];
        foreach ($this->teachers() as $id => $t) {
            $r        = $rows[$id] ?? [];
            $out[$id] = ['max_day' => (int) ($r['max_day'] ?? 6), 'max_week' => isset($r['max_week']) ? (int) $r['max_week'] : null,
                'subjects' => array_values(array_filter(array_map('intval', explode(',', (string) ($r['subjects'] ?? ''))))),
                'classes' => array_values(array_filter(array_map('intval', explode(',', (string) ($r['classes'] ?? ''))))), 'saved' => (bool) $r];
        }

        return $out;
    }

    /** kind => ref => day => period => true */
    public function blocks(): array
    {
        $out = ['subject' => [], 'class' => [], 'teacher' => []];
        foreach ($this->db->table('tt_blocks')->where(['school_id' => $this->school, 'session_id' => $this->session])->get()->getResultArray() as $b) {
            $out[$b['kind']][(int) $b['ref_id']][(int) $b['day']][(int) $b['period_no']] = true;
        }

        return $out;
    }

    public function saveBlocks(string $kind, int $ref, array $cells): void
    {
        $w = ['school_id' => $this->school, 'session_id' => $this->session, 'kind' => $kind, 'ref_id' => $ref];
        $this->db->table('tt_blocks')->where($w)->delete();
        $rows = [];
        foreach ($cells as $c) {
            [$d, $p] = array_map('intval', explode('-', (string) $c) + [1 => 0]);
            if ($d >= 1 && $d <= 7 && $p >= 1 && $p <= 20) {
                $rows[$d . '-' . $p] = $w + ['day' => $d, 'period_no' => $p];
            }
        }
        $rows && $this->db->table('tt_blocks')->insertBatch(array_values($rows));
    }

    public function applied(): ?array
    {
        return $this->db->table('tt_versions')->where(['school_id' => $this->school, 'session_id' => $this->session, 'status' => 'Applied'])->orderBy('applied_at', 'DESC')->get()->getRowArray();
    }

    /** section => day => period => cell {s, t, l, g}, for a version (g: combined period, its teachers come from the options) */
    public function grid(int $versionId, ?array $sections = null): array
    {
        $b = $this->db->table('tt_entries e')->select('e.section_id, e.day, e.period_no, e.subject_id, e.teacher_id, e.group_id, e.locked')->where('e.version_id', $versionId);
        $sections && $b->whereIn('e.section_id', $sections);
        $out = [];
        foreach ($b->get()->getResultArray() as $r) {
            $out[(int) $r['section_id']][(int) $r['day']][(int) $r['period_no']] = ['s' => $r['subject_id'] ? (int) $r['subject_id'] : null, 't' => $r['teacher_id'] ? (int) $r['teacher_id'] : null,
                'l' => (int) $r['locked'], 'g' => $r['group_id'] ? (int) $r['group_id'] : null];
        }

        return $out;
    }

    /**
     * Combined periods: id => {id, name, short, subject_id, periods, secs: [section ids], opts: [{id, name, subject_id, teacher_id, room_section_id, room}], teachers: [ids]}
     * e.g. "Science (PCM / PCB)" for 3-A + 3-B: PCB sits in 3-A, PCM in 3-B, both at the same time.
     */
    public function groups(): array
    {
        if (isset($this->cache['groups'])) {
            return $this->cache['groups'];
        }
        $out = [];
        foreach ($this->db->table('tt_groups')->where(['school_id' => $this->school, 'session_id' => $this->session])->orderBy('name')->get()->getResultArray() as $g) {
            $out[(int) $g['id']] = ['id' => (int) $g['id'], 'name' => $g['name'], 'short' => $g['short_name'], 'subject_id' => $g['subject_id'] ? (int) $g['subject_id'] : null,
                'periods' => (int) $g['periods'], 'secs' => [], 'opts' => [], 'teachers' => []];
        }
        if ($out) {
            $ids = array_keys($out);
            foreach ($this->db->table('tt_group_sections gs')->select('gs.group_id, gs.section_id')->join('sections sec', 'sec.id = gs.section_id')->join('classes c', 'c.id = sec.class_id')
                ->whereIn('gs.group_id', $ids)->orderBy('c.sort_order, c.id, sec.name')->get()->getResultArray() as $r) {
                $out[(int) $r['group_id']]['secs'][] = (int) $r['section_id'];
            }
            foreach ($this->db->table('tt_group_options')->whereIn('group_id', $ids)->orderBy('sort, id')->get()->getResultArray() as $o) {
                $g = (int) $o['group_id'];
                $out[$g]['opts'][] = ['id' => (int) $o['id'], 'name' => $o['name'], 'subject_id' => $o['subject_id'] ? (int) $o['subject_id'] : null, 'teacher_id' => $o['teacher_id'] ? (int) $o['teacher_id'] : null,
                    'room_section_id' => $o['room_section_id'] ? (int) $o['room_section_id'] : null, 'room' => $o['room']];
                $o['teacher_id'] && $out[$g]['teachers'][] = (int) $o['teacher_id'];
            }
        }

        return $this->cache['groups'] = $out;
    }

    /** Where an option's students sit: "3-A" or the room name */
    public function roomLabel(array $opt): string
    {
        $labels = array_column($this->sections(), 'label', 'id');

        return $opt['room_section_id'] ? ($labels[$opt['room_section_id']] ?? '?') : ($opt['room'] ?: '');
    }

    /** The section whose classroom (and substitute record) an option uses: its room section, else the n-th section of the group */
    public static function optionSection(array $g, int $i): ?int
    {
        return $g['opts'][$i]['room_section_id'] ?? ($g['secs'][$i] ?? ($g['secs'][0] ?? null));
    }

    /** section => subject ids replaced by combined periods (their own periods are not used) */
    public function replaced(): array
    {
        $out = [];
        foreach ($this->groups() as $g) {
            if ($g['subject_id']) {
                foreach ($g['secs'] as $s) {
                    $out[$s][$g['subject_id']] = $g['id'];
                }
            }
        }

        return $out;
    }

    /** enrollment => group => option id */
    public function choices(?array $enrollments = null): array
    {
        $b = $this->db->table('student_group_choices c')->select('c.enrollment_id, c.group_id, c.option_id')->join('tt_groups g', 'g.id = c.group_id')
            ->where(['g.school_id' => $this->school, 'g.session_id' => $this->session]);
        $enrollments !== null && $b->whereIn('c.enrollment_id', $enrollments ?: [0]);
        $out = [];
        foreach ($b->get()->getResultArray() as $r) {
            $out[(int) $r['enrollment_id']][(int) $r['group_id']] = (int) $r['option_id'];
        }

        return $out;
    }

    /** Substitutions on a date: section => period => row */
    public function subsOn(string $date): array
    {
        $out = [];
        foreach ($this->db->query('SELECT s.*, u.name sub_name FROM tt_subs s LEFT JOIN users u ON u.id = s.sub_id WHERE s.school_id = ? AND s.date = ?', [$this->school, $date])->getResultArray() as $r) {
            $out[(int) $r['section_id']][(int) $r['period_no']] = $r;
        }

        return $out;
    }
}
