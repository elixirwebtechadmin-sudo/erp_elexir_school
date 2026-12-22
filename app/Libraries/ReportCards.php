<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Marks and report cards.
 * Term report: the term's exams as columns (e.g. Periodic Test 10 + Notebook 5 + Enrichment 5 + Half Yearly 80);
 * a subject's total is the sum of marks out of the sum of max marks – or, when the term's exams have weights, each exam
 * counts marks ÷ max × weight. Annual: each term's subject % weighted (e.g. 50 / 50). Monthly: the chosen monthly tests.
 * Absent (AB) counts 0; medical (ML) and exempt (EX) are left out of the total and max.
 */
class ReportCards
{
    public const SETTINGS = ['title' => 'REPORT CARD', 'terms' => [['no' => 1, 'name' => 'Term 1', 'from' => '', 'to' => ''], ['no' => 2, 'name' => 'Term 2', 'from' => '', 'to' => '']],
        'pass_pct' => 33, 'show_rank' => 0, 'show_points' => 0, 'weights' => ['1' => 50, '2' => 50], 'signs' => ['Class Teacher', 'Exam In-charge', 'Principal'],
        'result_pass' => 'Passed', 'result_fail' => 'Needs improvement in', 'grades_only' => [], 'published' => []];

    public const SCALE = [[91, 'A1', 10, 'Outstanding'], [81, 'A2', 9, 'Excellent'], [71, 'B1', 8, 'Very good'], [61, 'B2', 7, 'Good'], [51, 'C1', 6, 'Above average'], [41, 'C2', 5, 'Average'], [33, 'D', 4, 'Below average'], [0, 'E', null, 'Needs improvement']];

    public const CO_SCALE = [['A', 'Outstanding'], ['B', 'Very good'], ['C', 'Fair']];

    private array $cache = [];

    public function __construct(public BaseConnection $db, public int $school, public int $session)
    {
    }

    /* ---------------------------------------------------------------- settings */

    public function settings(): array
    {
        if (isset($this->cache['s'])) {
            return $this->cache['s'];
        }
        $r = $this->db->table('report_settings')->where(['school_id' => $this->school, 'session_id' => $this->session])->get()->getRow();

        return $this->cache['s'] = array_merge(self::SETTINGS, $r ? (array) json_decode($r->settings, true) : []);
    }

    public function saveSettings(array $s): void
    {
        $s = array_intersect_key($s, self::SETTINGS) + $this->settings();
        $this->db->query('INSERT INTO report_settings (school_id, session_id, settings) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE settings = VALUES(settings)', [$this->school, $this->session, json_encode($s)]);
        unset($this->cache['s']);
    }

    /** kind => [{id, min_pct, grade, point, remark}] (seeded with the CBSE 8-point scale) */
    public function scale(string $kind = 'scholastic'): array
    {
        if (isset($this->cache['scale'][$kind])) {
            return $this->cache['scale'][$kind];
        }
        $rows = $this->db->table('grade_scales')->where(['school_id' => $this->school, 'session_id' => $this->session, 'kind' => $kind])->orderBy('min_pct', 'DESC')->orderBy('sort')->get()->getResultArray();
        if (! $rows) {
            foreach ($kind === 'co' ? self::CO_SCALE : self::SCALE as $i => $g) {
                $this->db->table('grade_scales')->insert($kind === 'co' ? ['school_id' => $this->school, 'session_id' => $this->session, 'kind' => 'co', 'min_pct' => 0, 'grade' => $g[0], 'remark' => $g[1], 'sort' => $i]
                    : ['school_id' => $this->school, 'session_id' => $this->session, 'kind' => 'scholastic', 'min_pct' => $g[0], 'grade' => $g[1], 'point' => $g[2], 'remark' => $g[3], 'sort' => $i]);
            }

            return $this->scale($kind);
        }

        return $this->cache['scale'][$kind] = array_map(static fn ($r) => ['id' => (int) $r['id'], 'min_pct' => (float) $r['min_pct'], 'grade' => $r['grade'], 'point' => $r['point'] !== null ? (float) $r['point'] : null, 'remark' => $r['remark']], $rows);
    }

    public function grade(?float $pct): ?array
    {
        if ($pct === null) {
            return null;
        }
        foreach ($this->scale() as $g) {
            if ($pct + 0.0001 >= $g['min_pct']) {
                return $g;
            }
        }

        return null;
    }

    /* ---------------------------------------------------------------- data */

    /** exams of the session: id => {id, name, short, kind, term, weight, max, locked, published, starts_on} */
    public function exams(): array
    {
        return $this->cache['exams'] ??= array_column(array_map(static fn ($x) => ['id' => (int) $x['id'], 'name' => $x['name'], 'short' => $x['short_name'] ?: $x['name'], 'kind' => $x['kind'], 'term' => $x['term'] !== null ? (int) $x['term'] : ($x['kind'] === 'term' ? 1 : null),
            'weight' => $x['weight_pct'] !== null ? (float) $x['weight_pct'] : null, 'max' => (float) $x['max_marks'], 'locked' => (int) $x['marks_locked'], 'published' => (int) $x['results_published'], 'starts_on' => $x['starts_on']],
            $this->db->table('exams')->where(['school_id' => $this->school, 'session_id' => $this->session])->orderBy('COALESCE(starts_on, "9999-12-31")', '', false)->orderBy('id')->get()->getResultArray()), null, 'id');
    }

    public function termExams(int $term): array
    {
        return array_values(array_filter($this->exams(), static fn ($x) => $x['kind'] === 'term' && $x['term'] === $term));
    }

    public function section(int $sectionId): ?array
    {
        return $this->db->query('SELECT sec.id, sec.name, sec.class_id, c.name class_name, CONCAT(c.name, "-", sec.name) label FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE sec.id = ? AND c.school_id = ?', [$sectionId, $this->school])->getRowArray();
    }

    /** [marks subjects (scholastic + practical), co-scholastic subjects] of a section */
    public function subjects(int $sectionId): array
    {
        $rows = $this->db->query('SELECT s.id, s.name, s.short_name, s.type FROM subjects s JOIN section_subjects ss ON ss.subject_id = s.id AND ss.section_id = ? AND ss.session_id = ? WHERE s.school_id = ? ORDER BY s.sort_order, s.name',
            [$sectionId, $this->session, $this->school])->getResultArray();
        $m = array_values(array_filter($rows, static fn ($s) => in_array($s['type'], ['scholastic', 'practical'], true)));
        $c = array_values(array_filter($rows, static fn ($s) => $s['type'] === 'co_scholastic'));
        $f = static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name'], 'short' => $s['short_name'] ?: $s['name']];

        return [array_map($f, $m), array_map($f, $c)];
    }

    public function students(int $sectionId, ?array $ids = null): array
    {
        $b = $this->db->table('student_enrollments e')->select('e.id, e.roll_no, e.student_id, st.name, st.admission_no, st.dob, st.father_name, st.mother_name, st.photo_url, st.gender, st.address')
            ->join('students st', 'st.id = e.student_id')->where(['e.section_id' => $sectionId, 'e.session_id' => $this->session, 'e.school_id' => $this->school])->whereIn('st.status', ['Active', 'Left']);
        $ids !== null && $b->whereIn('e.id', $ids ?: [0]);

        return $b->orderBy('e.roll_no IS NULL, e.roll_no + 0, st.name', '', false)->get()->getResultArray();
    }

    /** exam => subject => max marks for a class (setup, else exam timetable, else the exam's default) */
    public function maxMap(array $examIds, int $classId): array
    {
        $out = [];
        if (! $examIds) {
            return $out;
        }
        $in = implode(',', array_map('intval', $examIds));
        foreach ($this->db->query("SELECT exam_id, subject_id, max_marks FROM exam_schedule WHERE exam_id IN ($in) AND class_id = ? AND max_marks IS NOT NULL", [$classId])->getResultArray() as $r) {
            $out[(int) $r['exam_id']][(int) $r['subject_id']] = (float) $r['max_marks'];
        }
        foreach ($this->db->query("SELECT exam_id, subject_id, max_marks FROM exam_marks_setup WHERE exam_id IN ($in) AND class_id = ?", [$classId])->getResultArray() as $r) {
            $out[(int) $r['exam_id']][(int) $r['subject_id']] = (float) $r['max_marks'];
        }

        return $out;
    }

    public function maxOf(array $map, int $exam, int $subject): float
    {
        return $map[$exam][$subject] ?? ($this->exams()[$exam]['max'] ?? 100);
    }

    /** enrollment => exam => subject => [marks|null, status] */
    public function marks(array $examIds, array $enrollments): array
    {
        $out = [];
        if (! $examIds || ! $enrollments) {
            return $out;
        }
        foreach ($this->db->query('SELECT enrollment_id, exam_id, subject_id, marks_obtained, status FROM exam_results WHERE exam_id IN (' . implode(',', array_map('intval', $examIds)) . ') AND enrollment_id IN (' . implode(',', array_map('intval', $enrollments)) . ')')->getResultArray() as $r) {
            $out[(int) $r['enrollment_id']][(int) $r['exam_id']][(int) $r['subject_id']] = [$r['marks_obtained'] !== null ? (float) $r['marks_obtained'] : null, $r['status']];
        }

        return $out;
    }

    /**
     * Final-submitted subjects: [exam_id => [subject_id => true | ['by' => name, 'at' => datetime]]]
     */
    public function submissions(array $examIds, int $sectionId, bool $who = false): array
    {
        $out = [];
        if (! $examIds) {
            return $out;
        }
        foreach ($this->db->query('SELECT m.exam_id, m.subject_id, m.submitted_at, u.name FROM marks_submissions m LEFT JOIN users u ON u.id = m.submitted_by WHERE m.section_id = ? AND m.exam_id IN (' . implode(',', array_map('intval', $examIds)) . ')', [$sectionId])->getResultArray() as $r) {
            $out[(int) $r['exam_id']][(int) $r['subject_id']] = $who ? ['by' => $r['name'], 'at' => $r['submitted_at']] : true;
        }

        return $out;
    }

    /** Attendance between two dates: [present, total] (holidays not counted) */
    public function attendance(array $enrollments, ?string $from, ?string $to): array
    {
        if (! $enrollments) {
            return [];
        }
        $w = [];
        $from && $w[] = 'att_date >= ' . $this->db->escape($from);
        $to && $w[] = 'att_date <= ' . $this->db->escape($to);

        return array_map(static fn ($r) => [(int) $r['p'], (int) $r['t']], array_column($this->db->query('SELECT enrollment_id, SUM(status IN ("P")) p, SUM(status IN ("P", "A", "L")) t FROM attendance WHERE enrollment_id IN (' . implode(',', array_map('intval', $enrollments)) . ')' . ($w ? ' AND ' . implode(' AND ', $w) : '') . ' GROUP BY enrollment_id')->getResultArray(), null, 'enrollment_id'));
    }

    public function termRange(int $term): array
    {
        foreach ($this->settings()['terms'] as $t) {
            if ((int) $t['no'] === $term) {
                return [$t['from'] ?: null, $t['to'] ?: null, $t['name']];
            }
        }

        return [null, null, 'Term ' . $term];
    }

    /* ---------------------------------------------------------------- the card */

    /** One subject over some exams: [cells, got, max, pct] */
    private function subjectOver(array $exams, array $mk, array $max, int $sub): array
    {
        $weighted = $exams && count(array_filter($exams, static fn ($x) => $x['weight'] > 0)) === count($exams);
        $cells = [];
        $got   = $tot = 0.0;
        $any   = false;
        foreach ($exams as $x) {
            $mx = $this->maxOf($max, $x['id'], $sub);
            [$m, $st] = $mk[$x['id']][$sub] ?? [null, null];
            $cells[$x['id']] = ['m' => $m, 'st' => $st, 'max' => $mx];
            if ($st === null || in_array($st, ['ML', 'EX'], true)) {
                continue;   // not entered / exempt
            }
            $any = true;
            $v   = $st === 'AB' ? 0 : (float) $m;
            if ($weighted) {
                $got += $mx > 0 ? $v / $mx * $x['weight'] : 0;
                $tot += $x['weight'];
            } else {
                $got += $v;
                $tot += $mx;
            }
        }

        return [$cells, $any ? round($got, 2) : null, $any ? round($tot, 2) : null, $any && $tot > 0 ? round($got * 100 / $tot, 2) : null, $weighted];
    }

    /**
     * Report cards for a section.
     * $type: ['term', n] | ['final'] | ['monthly', [exam ids]]
     */
    public function cards(int $sectionId, array $type, ?array $ids = null): array
    {
        $sec = $this->section($sectionId);
        if (! $sec) {
            return [];
        }
        [$msubs, $csubs] = $this->subjects($sectionId);
        $all   = $this->students($sectionId);
        $enr   = array_map(static fn ($s) => (int) $s['id'], $all);
        $s     = $this->settings();
        $terms = $type[0] === 'final' ? array_map(static fn ($t) => (int) $t['no'], $s['terms']) : ($type[0] === 'term' ? [(int) $type[1]] : []);
        $cols  = [];   // column groups: term => exams | 'm' => monthly exams
        if ($type[0] === 'monthly') {
            $cols['m'] = array_values(array_filter(array_map(fn ($id) => $this->exams()[(int) $id] ?? null, $type[1])));
        } else {
            foreach ($terms as $t) {
                $cols[$t] = $this->termExams($t);
            }
        }
        $examIds = [];
        foreach ($cols as $xs) {
            $examIds = array_merge($examIds, array_column($xs, 'id'));
        }
        $mk   = $this->marks($examIds, $enr);
        $done = $this->submissions($examIds, $sectionId);   // report cards show only final-submitted marks
        foreach ($mk as $e => $byExam) {
            foreach ($byExam as $x => $bySub) {
                $mk[$e][$x] = array_intersect_key($bySub, $done[$x] ?? []);
            }
        }
        $max  = $this->maxMap($examIds, (int) $sec['class_id']);
        // co-scholastic grades, remarks, attendance
        $co = $rem = [];
        if ($enr) {
            $in = implode(',', $enr);
            foreach ($this->db->query("SELECT * FROM co_grades WHERE enrollment_id IN ($in)")->getResultArray() as $r) {
                $co[(int) $r['enrollment_id']][(int) $r['term']][(int) $r['subject_id']] = $r['grade'];
            }
            foreach ($this->db->query("SELECT * FROM term_remarks WHERE enrollment_id IN ($in)")->getResultArray() as $r) {
                $rem[(int) $r['enrollment_id']][(int) $r['term']] = $r;
            }
        }
        $att = [];
        foreach ($type[0] === 'monthly' ? [] : $terms as $t) {
            [$f, $to] = $this->termRange($t);
            $att[$t] = $this->attendance($enr, $f, $to);
        }
        $remTerm = $type[0] === 'final' ? 0 : ($type[0] === 'term' ? (int) $type[1] : null);
        $w       = array_map('floatval', (array) $s['weights']);
        $cards   = [];
        foreach ($all as $st) {
            $e    = (int) $st['id'];
            $rows = [];
            $G    = $T = 0.0;
            $fail = [];
            foreach ($msubs as $sub) {
                $row = ['subject' => $sub, 'groups' => []];
                $fp  = $fw = 0.0;
                foreach ($cols as $k => $xs) {
                    [$cells, $got, $tot, $pct, $wt] = $this->subjectOver($xs, $mk[$e] ?? [], $max, $sub['id']);
                    $row['groups'][$k] = ['cells' => $cells, 'got' => $got, 'max' => $tot, 'pct' => $pct, 'grade' => $this->grade($pct)['grade'] ?? null, 'weighted' => $wt];
                    if ($pct !== null && $type[0] === 'final') {
                        $fp += $pct * ($w[(string) $k] ?? 0);
                        $fw += $w[(string) $k] ?? 0;
                    }
                }
                if ($type[0] === 'final') {
                    $row['pct'] = $fw > 0 ? round($fp / $fw, 2) : null;
                    $row['got'] = $row['pct'];
                    $row['max'] = $row['pct'] !== null ? 100.0 : null;
                } else {
                    $g = reset($row['groups']);
                    [$row['got'], $row['max'], $row['pct']] = [$g['got'] ?? null, $g['max'] ?? null, $g['pct'] ?? null];
                }
                $row['grade'] = $this->grade($row['pct']);
                if ($row['pct'] !== null) {
                    $G += (float) $row['got'];
                    $T += (float) $row['max'];
                    $row['pct'] < (float) $s['pass_pct'] && $fail[] = $sub['name'];
                }
                $rows[] = $row;
            }
            $pct = $T > 0 ? round($G * 100 / $T, 2) : null;
            [$p, $t] = [0, 0];
            foreach ($terms as $tn) {
                $a = $att[$tn][$e] ?? [0, 0];
                $o = $rem[$e][$tn] ?? null;
                $p += $o && $o['att_present'] !== null ? (int) $o['att_present'] : $a[0];
                $t += $o && $o['att_total'] !== null ? (int) $o['att_total'] : $a[1];
            }
            $cards[$e] = ['student' => $st, 'rows' => $rows, 'got' => round($G, 2), 'max' => round($T, 2), 'pct' => $pct, 'grade' => $this->grade($pct), 'fail' => $fail,
                'result' => $pct === null ? null : ($fail ? $s['result_fail'] . ' ' . implode(', ', $fail) : $s['result_pass']),
                'co' => $co[$e] ?? [], 'remark' => $remTerm !== null ? ($rem[$e][$remTerm] ?? null) : null, 'health' => (static function () use ($rem, $e, $terms) {   // height / weight: the latest term that has them
                    foreach (array_reverse($terms) as $tn) {
                        if (! empty($rem[$e][$tn]['height']) || ! empty($rem[$e][$tn]['weight'])) {
                            return $rem[$e][$tn];
                        }
                    }

                    return null;
                })(),
                'att' => $terms ? [$p, $t] : null, 'missing' => count(array_filter($rows, static function ($r) {
                    foreach ($r['groups'] as $g) {
                        foreach ($g['cells'] as $c) {
                            if ($c['st'] === null) {
                                return true;
                            }
                        }
                    }

                    return false;
                }))];
        }
        // rank in the section by %
        $ps = array_filter(array_map(static fn ($c) => $c['pct'], $cards), static fn ($v) => $v !== null);
        arsort($ps);
        $rank = 0;
        $last = null;
        $i    = 0;
        foreach ($ps as $e => $v) {
            $i++;
            if ($v !== $last) {
                $rank = $i;
                $last = $v;
            }
            $cards[$e]['rank'] = $rank;
        }
        $ids !== null && $cards = array_intersect_key($cards, array_flip($ids));

        $pending = [];   // exam · subject not final submitted yet
        foreach ($cols as $xs) {
            foreach ($xs as $x) {
                foreach ($msubs as $sub) {
                    isset($done[$x['id']][$sub['id']]) || $pending[] = $x['short'] . ' · ' . $sub['short'];
                }
            }
        }

        return ['section' => $sec, 'pending' => $pending, 'cols' => $cols, 'msubs' => $msubs, 'csubs' => $csubs, 'terms' => $terms, 'cards' => array_values($cards), 'settings' => $s, 'co_scale' => $this->scale('co')];
    }
}
