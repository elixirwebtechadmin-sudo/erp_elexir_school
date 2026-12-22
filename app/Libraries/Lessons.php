<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Syllabus (chapters → topics per class + subject) and the class diary: for every timetable period on a date,
 * who should take it (the timetable teacher, or the substitute that day), and what was taught.
 */
class Lessons
{
    public const SEPARATORS = ['auto' => 'Find it myself', 'comma' => 'Comma  ,', 'pipe' => 'Bar  |', 'semi' => 'Semicolon  ;', 'slash' => 'Slash  /', 'line' => 'New line', 'custom' => 'My own…'];

    private Timetable $tt;
    private array $cache = [];

    public function __construct(public BaseConnection $db, public int $school, public int $session)
    {
        $this->tt = new Timetable($db, $school, $session);
    }

    public function tt(): Timetable
    {
        return $this->tt;
    }

    /* ------------------------------------------------------------------ topics text */

    /** The separator a topics text uses: new lines, then |, ;, / (with spaces), then commas */
    public static function detect(string $text): string
    {
        $text = trim(str_replace("\r", '', $text));
        if (str_contains($text, "\n")) {
            return "\n";
        }
        foreach (['|', ';', ' / ', ','] as $s) {
            if (str_contains($text, $s)) {
                return $s;
            }
        }

        return "\n";
    }

    /** "Topic 1, Topic 2" / "Topic 1 | Topic 2" / one per line … → ["Topic 1", "Topic 2"] */
    public static function splitTopics(string $text, string $sep = 'auto', string $custom = ''): array
    {
        $text = str_replace("\r", '', $text);
        $s    = match ($sep) {
            'comma' => ',', 'pipe' => '|', 'semi' => ';', 'slash' => '/', 'line' => "\n",
            'custom' => $custom !== '' ? $custom : self::detect($text),
            default => self::detect($text),
        };
        $out  = [];
        foreach (explode($s, $text) as $t) {
            $t = trim(preg_replace('/\s+/', ' ', $t), " \t\n-•*·.");
            $t = preg_replace('/^\d+[.)]\s*/', '', $t);   // "1. Topic" / "2) Topic"
            if ($t !== '' && ! in_array(mb_strtolower($t), array_map('mb_strtolower', $out), true)) {
                $out[] = mb_substr($t, 0, 250);
            }
        }

        return $out;
    }

    /** Many chapters at once: one per line, "Chapter name: topic, topic" (topics split like above) */
    public static function splitBulk(string $text, string $sep = 'auto', string $custom = ''): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $line = preg_replace('/^(?:(?:chapter|ch\.?|unit|lesson)\s*\d+[a-z]?|\d+)\s*(?:[:.)]|\s[-–—])?\s+/iu', '', $line);   // "Chapter 3:", "Unit 2 -", "4."
            [$name, $topics] = array_pad(preg_split('/\s*(?::|=>)\s*|\s+[-–—]\s+/u', $line, 2), 2, '');
            $name = trim($name);
            if ($name === '') {
                continue;
            }
            $tsep  = $sep === 'line' ? 'auto' : $sep;   // inside one line, new line can't be the separator
            $out[] = ['name' => mb_substr($name, 0, 200), 'topics' => $topics === '' ? [] : self::splitTopics($topics, $tsep === 'auto' ? self::lineSep($topics) : $tsep, $custom)];
        }

        return $out;
    }

    private static function lineSep(string $t): string
    {
        return str_contains($t, '|') ? 'pipe' : (str_contains($t, ';') ? 'semi' : (str_contains($t, ' / ') ? 'slash' : 'comma'));
    }

    /* ------------------------------------------------------------------ syllabus */

    /** Chapters (with topics) for a class + subject; $session to read another session's */
    public function chapters(int $classId, int $subjectId, ?int $session = null): array
    {
        $ch = $this->db->table('syllabus_chapters')->where(['school_id' => $this->school, 'session_id' => $session ?? $this->session, 'class_id' => $classId, 'subject_id' => $subjectId])
            ->orderBy('sort, id')->get()->getResultArray();
        if (! $ch) {
            return [];
        }
        $topics = [];
        foreach ($this->db->table('syllabus_topics')->whereIn('chapter_id', array_column($ch, 'id'))->orderBy('sort, id')->get()->getResultArray() as $t) {
            $topics[(int) $t['chapter_id']][] = ['id' => (int) $t['id'], 'name' => $t['name']];
        }

        return array_map(static fn ($c) => ['id' => (int) $c['id'], 'name' => $c['name'], 'target_date' => $c['target_date'], 'topics' => $topics[(int) $c['id']] ?? []], $ch);
    }

    /** Save a chapter's topics, keeping topics whose name didn't change (so what was already taught stays) */
    public function saveTopics(int $chapterId, array $names): array
    {
        $old   = $this->db->table('syllabus_topics')->where('chapter_id', $chapterId)->get()->getResultArray();
        $byKey = [];
        foreach ($old as $t) {
            $byKey[mb_strtolower(trim($t['name']))] ??= $t;
        }
        $keep = [];
        foreach (array_values($names) as $i => $n) {
            $k = mb_strtolower(trim($n));
            if (isset($byKey[$k])) {
                $this->db->table('syllabus_topics')->where('id', $byKey[$k]['id'])->update(['sort' => $i, 'name' => $n]);
                $keep[] = (int) $byKey[$k]['id'];
                unset($byKey[$k]);
            } else {
                $this->db->table('syllabus_topics')->insert(['chapter_id' => $chapterId, 'sort' => $i, 'name' => $n]);
                $keep[] = (int) $this->db->insertID();
            }
        }
        $gone = array_values(array_diff(array_map('intval', array_column($old, 'id')), $keep));
        $gone && $this->db->table('syllabus_topics')->whereIn('id', $gone)->delete();

        return ['kept' => count($keep), 'removed' => count($gone)];
    }

    /** Subjects a class has (Configuration → Subjects, or any with a syllabus) */
    public function classSubjects(int $classId): array
    {
        return $this->db->query('SELECT s.id, s.name, s.short_name FROM subjects s WHERE s.school_id = ? AND (s.id IN (SELECT ss.subject_id FROM section_subjects ss JOIN sections sec ON sec.id = ss.section_id WHERE ss.school_id = ? AND ss.session_id = ? AND sec.class_id = ?)
            OR s.id IN (SELECT subject_id FROM syllabus_chapters WHERE school_id = ? AND session_id = ? AND class_id = ?)) ORDER BY s.sort_order, s.name',
            [$this->school, $this->school, $this->session, $classId, $this->school, $this->session, $classId])->getResultArray();
    }

    /* ------------------------------------------------------------------ the day's periods */

    public function holiday(string $date): ?string
    {
        $r = $this->db->query('SELECT title FROM school_events WHERE school_id = ? AND type = "Holiday" AND ? BETWEEN from_date AND to_date AND audience IN ("Everyone", "Students", "Staff") ORDER BY id LIMIT 1', [$this->school, $date])->getRow();

        return $r->title ?? null;
    }

    /** teacher => [periods (null = whole day), reason] on leave that date */
    public function leaves(string $date): array
    {
        $out = [];
        foreach ($this->db->query('SELECT user_id, periods, reason FROM tt_leaves WHERE school_id = ? AND date = ?', [$this->school, $date])->getResultArray() as $r) {
            $out[(int) $r['user_id']] = $r['periods'] ? array_map('intval', explode(',', $r['periods'])) : null;
        }

        return $out;
    }

    private static function away(array $leaves, ?int $t, int $p): bool
    {
        return $t && array_key_exists($t, $leaves) && ($leaves[$t] === null || in_array($p, $leaves[$t], true));
    }

    /**
     * Every class period on a date (applied timetable + that day's substitutes):
     * [key "sec-p", sec, secs, class_id, label, p, start, end, subject_id, subject, tt_teacher, teacher (who takes it), is_sub, on_leave, what (combined option)].
     * Empty on holidays / non-working days.
     */
    public function periods(string $date): array
    {
        if (isset($this->cache['day'][$date])) {
            return $this->cache['day'][$date];
        }
        $out     = [];
        $day     = (int) date('N', strtotime($date));
        $applied = $this->cache['applied'] ??= $this->tt->applied();
        if (! $applied || ! in_array($day, $this->tt->settings()['days'], true) || $this->holiday($date)) {
            return $this->cache['day'][$date] = [];
        }
        $grid     = $this->cache['grid'] ??= $this->tt->grid((int) $applied['id']);
        $groups   = $this->tt->groups();
        $subs     = $this->tt->subsOn($date);
        $leaves   = $this->leaves($date);
        $times    = $this->tt->periodTimes()[$day] ?? [];
        $secs     = array_column($this->tt->sections(), null, 'id');
        $subjects = $this->tt->subjects();
        $seen     = [];
        $add      = function (int $sec, int $p, ?int $sub, ?int $t, array $all, ?array $g = null, ?array $o = null) use (&$out, $subs, $leaves, $times, $secs, $subjects) {
            $cover = $subs[$sec][$p] ?? null;
            $by    = $cover && $cover['sub_id'] ? (int) $cover['sub_id'] : $t;
            $out[] = ['key' => "$sec-$p", 'sec' => $sec, 'secs' => $all, 'class_id' => (int) ($secs[$sec]['class_id'] ?? 0),
                'label' => implode(' + ', array_map(static fn ($x) => $secs[$x]['label'] ?? '?', $all)), 'p' => $p, 'start' => $times[$p][0] ?? null, 'end' => $times[$p][1] ?? null,
                'subject_id' => $sub, 'subject' => $sub ? ($subjects[$sub]['name'] ?? '') : '', 'tt_teacher' => $t, 'teacher' => $by, 'is_sub' => $cover && $cover['sub_id'] && (int) $cover['sub_id'] !== $t,
                'on_leave' => self::away($leaves, $t, $p), 'what' => $g ? $o['name'] . ' · ' . $g['short'] : null, 'group_id' => $g['id'] ?? null, 'option_id' => $o['id'] ?? null];
        };
        foreach ($grid as $sec => $days) {
            if (! isset($secs[$sec])) {
                continue;
            }
            foreach ($days[$day] ?? [] as $p => $c) {
                if ($c['g'] && isset($groups[$c['g']])) {
                    if (isset($seen[$c['g'] . '@' . $p])) {
                        continue;
                    }
                    $seen[$c['g'] . '@' . $p] = true;
                    $g = $groups[$c['g']];
                    foreach ($g['opts'] as $i => $o) {
                        if ($rs = Timetable::optionSection($g, $i)) {
                            $add($rs, $p, $o['subject_id'] ?: $c['s'], $o['teacher_id'], $g['secs'], $g, $o);
                        }
                    }
                    continue;
                }
                if ($c['s'] || $c['t']) {
                    $add($sec, $p, $c['s'], $c['t'], [$sec]);
                }
            }
        }
        $order = array_flip(array_keys($secs));
        usort($out, static fn ($a, $b) => [$a['p'], $order[$a['sec']] ?? 0] <=> [$b['p'], $order[$b['sec']] ?? 0]);

        return $this->cache['day'][$date] = $out;
    }

    /** One teacher's periods: the ones they take that day, plus their own given to someone else / missed for leave */
    public function teacherPeriods(string $date, int $teacher): array
    {
        return array_values(array_filter($this->periods($date), static fn ($r) => $r['teacher'] === $teacher || $r['tt_teacher'] === $teacher));
    }

    /** The day the school started using the class diary (its first entry); older periods don't count as "not filled" */
    public function since(): ?string
    {
        return $this->cache['since'] ??= ($this->db->query('SELECT MIN(date) d FROM lesson_logs WHERE school_id = ?', [$this->school])->getRow()->d ?? null);
    }

    /** Who may fill a period: the one taking it (substitute if any); a teacher on leave can't */
    public static function canFill(array $r, int $user): bool
    {
        return $r['teacher'] === $user && ! ($r['on_leave'] && ! $r['is_sub']);
    }

    /* ------------------------------------------------------------------ logs */

    /** Logs on dates: "date|sec-p" => log (with chapter, topics, teacher names) */
    public function logs(string $from, string $to, ?array $teachers = null): array
    {
        $b = $this->db->table('lesson_logs l')->select('l.*, c.name chapter, u.name teacher_name, sb.name submitted_name')
            ->join('syllabus_chapters c', 'c.id = l.chapter_id', 'left')->join('users u', 'u.id = l.teacher_id', 'left')->join('users sb', 'sb.id = l.submitted_by', 'left')
            ->where('l.school_id', $this->school)->where('l.date >=', $from)->where('l.date <=', $to);
        $teachers !== null && $b->whereIn('l.teacher_id', $teachers ?: [0]);
        $rows = $b->get()->getResultArray();
        $out  = [];
        if ($rows) {
            $tp = [];
            foreach ($this->db->query('SELECT lt.log_id, t.id, t.name FROM lesson_log_topics lt JOIN syllabus_topics t ON t.id = lt.topic_id WHERE lt.log_id IN (' . implode(',', array_map('intval', array_column($rows, 'id'))) . ') ORDER BY t.sort, t.id')->getResultArray() as $t) {
                $tp[(int) $t['log_id']][] = ['id' => (int) $t['id'], 'name' => $t['name']];
            }
            $done = array_flip(array_map('intval', array_column($this->db->query('SELECT DISTINCT log_id FROM syllabus_done WHERE log_id IN (' . implode(',', array_map('intval', array_column($rows, 'id'))) . ')')->getResultArray(), 'log_id')));
            foreach ($rows as $r) {
                $out[$r['date'] . '|' . $r['section_id'] . '-' . $r['period_no']] = ['id' => (int) $r['id'], 'chapter_id' => $r['chapter_id'] ? (int) $r['chapter_id'] : null, 'chapter' => $r['chapter'],
                    'topics' => $tp[(int) $r['id']] ?? [], 'description' => $r['description'], 'homework' => $r['homework'], 'teacher_id' => $r['teacher_id'] ? (int) $r['teacher_id'] : null,
                    'teacher_name' => $r['teacher_name'], 'submitted_name' => $r['submitted_name'], 'is_sub' => (bool) $r['is_sub'], 'chapter_done' => isset($done[(int) $r['id']]),
                    'subject_id' => $r['subject_id'] ? (int) $r['subject_id'] : null, 'at' => $r['updated_at'] ?: $r['created_at']];
            }
        }

        return $out;
    }

    /** Periods of a date with their logs and status: filled / pending / no-cover */
    public function dayReport(string $date, ?array $teachers = null): array
    {
        $logs  = $this->logs($date, $date);
        $names = array_map(static fn ($t) => $t['name'], $this->tt->teachers());
        $out   = [];
        foreach ($this->periods($date) as $r) {
            if ($teachers !== null && ! in_array($r['teacher'], $teachers, true) && ! in_array($r['tt_teacher'], $teachers, true)) {
                continue;
            }
            $log   = $logs[$date . '|' . $r['key']] ?? null;
            $out[] = $r + ['log' => $log, 'teacher_name' => $r['teacher'] ? ($names[$r['teacher']] ?? '?') : '', 'tt_teacher_name' => $r['tt_teacher'] ? ($names[$r['tt_teacher']] ?? '?') : '',
                'status' => $log ? 'filled' : ($r['on_leave'] && ! $r['is_sub'] ? 'nocover' : 'pending')];
        }

        return $out;
    }

    /* ------------------------------------------------------------------ coverage / progress */

    /** For sections + subject: topic => first date taught, chapter => [done_on] , chapter => last date taught */
    public function coverage(array $sections, int $subjectId): array
    {
        $in   = implode(',', array_map('intval', $sections ?: [0]));
        $tops = [];
        foreach ($this->db->query("SELECT lt.topic_id, MIN(l.date) d, COUNT(DISTINCT l.id) n FROM lesson_log_topics lt JOIN lesson_logs l ON l.id = lt.log_id JOIN lesson_log_sections s ON s.log_id = l.id
            WHERE l.school_id = ? AND l.subject_id = ? AND s.section_id IN ($in) GROUP BY lt.topic_id", [$this->school, $subjectId])->getResultArray() as $r) {
            $tops[(int) $r['topic_id']] = ['first' => $r['d'], 'n' => (int) $r['n']];
        }
        $last = [];
        foreach ($this->db->query("SELECT l.chapter_id, MAX(l.date) d, COUNT(DISTINCT l.id) n FROM lesson_logs l JOIN lesson_log_sections s ON s.log_id = l.id
            WHERE l.school_id = ? AND l.subject_id = ? AND l.chapter_id IS NOT NULL AND s.section_id IN ($in) GROUP BY l.chapter_id", [$this->school, $subjectId])->getResultArray() as $r) {
            $last[(int) $r['chapter_id']] = ['last' => $r['d'], 'periods' => (int) $r['n']];
        }
        $done = [];
        foreach ($this->db->query("SELECT section_id, chapter_id, done_on FROM syllabus_done WHERE section_id IN ($in)")->getResultArray() as $r) {
            $done[(int) $r['chapter_id']][(int) $r['section_id']] = $r['done_on'];
        }

        return ['topics' => $tops, 'chapters' => $last, 'done' => $done];
    }

    /** One section + subject: chapters with status (completed / in progress / pending), topics covered, overdue */
    public function progress(int $sectionId, int $classId, int $subjectId): array
    {
        $chs   = $this->chapters($classId, $subjectId);
        $cov   = $this->coverage([$sectionId], $subjectId);
        $today = date('Y-m-d');
        $sum   = ['chapters' => count($chs), 'done' => 0, 'progress' => 0, 'pending' => 0, 'topics' => 0, 'covered' => 0, 'overdue' => 0];
        foreach ($chs as &$c) {
            $c['done_on'] = $cov['done'][$c['id']][$sectionId] ?? null;
            $c['last']    = $cov['chapters'][$c['id']]['last'] ?? null;
            $c['periods'] = $cov['chapters'][$c['id']]['periods'] ?? 0;
            $n            = 0;
            foreach ($c['topics'] as &$t) {
                $t['first'] = $cov['topics'][$t['id']]['first'] ?? null;
                $t['first'] && $n++;
            }
            unset($t);
            $c['covered'] = $n;
            $c['status']  = $c['done_on'] ? 'done' : ($n || $c['periods'] ? 'progress' : 'pending');
            $c['overdue'] = ! $c['done_on'] && $c['target_date'] && $c['target_date'] < $today;
            $sum['topics'] += count($c['topics']);
            $sum['covered'] += $c['done_on'] ? count($c['topics']) : $n;
            $sum[$c['status']]++;
            $c['overdue'] && $sum['overdue']++;
        }
        unset($c);
        $sum['pct'] = $sum['chapters'] ? (int) round($sum['done'] * 100 / $sum['chapters']) : 0;
        $sum['topic_pct'] = $sum['topics'] ? (int) round($sum['covered'] * 100 / $sum['topics']) : $sum['pct'];

        return ['chapters' => $chs, 'sum' => $sum];
    }

    /** Whole school: section => subject => [chapters, done, topics, covered, overdue] (one query each) */
    public function overview(?array $sections = null): array
    {
        $secs = $this->tt->sections();
        $sections !== null && $secs = array_values(array_filter($secs, static fn ($s) => in_array((int) $s['id'], $sections, true)));
        if (! $secs) {
            return ['sections' => [], 'subjects' => [], 'cells' => []];
        }
        $chap = [];   // class => subject => [chapter ids => [topics, target]]
        foreach ($this->db->query('SELECT c.id, c.class_id, c.subject_id, c.target_date, (SELECT COUNT(*) FROM syllabus_topics t WHERE t.chapter_id = c.id) nt FROM syllabus_chapters c WHERE c.school_id = ? AND c.session_id = ?', [$this->school, $this->session])->getResultArray() as $r) {
            $chap[(int) $r['class_id']][(int) $r['subject_id']][(int) $r['id']] = ['nt' => (int) $r['nt'], 'target' => $r['target_date']];
        }
        $in   = implode(',', array_map(static fn ($s) => (int) $s['id'], $secs));
        $done = [];
        foreach ($this->db->query("SELECT section_id, chapter_id FROM syllabus_done WHERE section_id IN ($in)")->getResultArray() as $r) {
            $done[(int) $r['section_id']][(int) $r['chapter_id']] = true;
        }
        $cov = [];   // section => chapter => covered topics
        foreach ($this->db->query("SELECT s.section_id, t.chapter_id, COUNT(DISTINCT lt.topic_id) n FROM lesson_log_topics lt JOIN syllabus_topics t ON t.id = lt.topic_id JOIN lesson_log_sections s ON s.log_id = lt.log_id
            WHERE s.section_id IN ($in) GROUP BY s.section_id, t.chapter_id")->getResultArray() as $r) {
            $cov[(int) $r['section_id']][(int) $r['chapter_id']] = (int) $r['n'];
        }
        $today = date('Y-m-d');
        $cells = [];
        $used  = [];
        foreach ($secs as $s) {
            foreach ($chap[(int) $s['class_id']] ?? [] as $sub => $chs) {
                $c = ['chapters' => count($chs), 'done' => 0, 'topics' => 0, 'covered' => 0, 'overdue' => 0];
                foreach ($chs as $cid => $x) {
                    $d = isset($done[(int) $s['id']][$cid]);
                    $c['done'] += $d ? 1 : 0;
                    $c['topics'] += $x['nt'];
                    $c['covered'] += $d ? $x['nt'] : min($x['nt'], $cov[(int) $s['id']][$cid] ?? 0);
                    $c['overdue'] += ! $d && $x['target'] && $x['target'] < $today ? 1 : 0;
                }
                $c['pct'] = $c['topics'] ? (int) round($c['covered'] * 100 / $c['topics']) : (int) round($c['done'] * 100 / max(1, $c['chapters']));
                $cells[(int) $s['id']][$sub] = $c;
                $used[$sub] = true;
            }
        }
        $subjects = array_values(array_filter($this->tt->subjects(), static fn ($x) => isset($used[(int) $x['id']])));

        return ['sections' => array_map(static fn ($s) => ['id' => (int) $s['id'], 'label' => $s['label'], 'class_id' => (int) $s['class_id']], $secs), 'subjects' => array_map(static fn ($x) => ['id' => (int) $x['id'], 'name' => $x['name'], 'short' => $x['short_name'] ?: $x['name']], $subjects), 'cells' => $cells];
    }
}
