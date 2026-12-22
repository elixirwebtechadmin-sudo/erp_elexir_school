<?php

namespace App\Controllers\School;

use App\Libraries\Permissions;
use App\Libraries\ReportCards;

/** Report card setup (terms, exams in each term, grades, settings), co-scholastic grades & remarks, report card printing */
class ReportCardsController extends Marks
{
    /* ================================================================== setup */

    public function setup(string $slug)
    {
        $rc = $this->rc();

        return $this->render('report_setup', ['title' => 'Report Card Setup', 'page' => 'report-setup', 'settings' => $rc->settings(), 'exams' => array_values($rc->exams()),
            'scale' => $rc->scale(), 'coScale' => $rc->scale('co'), 'classes' => $this->db->query('SELECT id, name FROM classes WHERE school_id = ? ORDER BY sort_order, id', [$this->school['id']])->getResultArray()]);
    }

    public function saveSettings(string $slug)
    {
        $p     = $this->request->getPost();
        $rc    = $this->rc();
        $terms = [];
        foreach ((array) json_decode((string) ($p['terms'] ?? '[]'), true) as $i => $t) {
            $name = mb_substr(trim((string) ($t['name'] ?? '')), 0, 30);
            if ($name === '') {
                continue;
            }
            $d       = static fn ($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? $v : '';
            $terms[] = ['no' => count($terms) + 1, 'name' => $name, 'from' => $d($t['from'] ?? ''), 'to' => $d($t['to'] ?? '')];
        }
        if (! $terms) {
            return $this->json(['error' => 'Keep at least one term.']);
        }
        $w = [];
        foreach ($terms as $t) {
            $w[(string) $t['no']] = round(max(0, (float) ($p['weights'][$t['no']] ?? (100 / count($terms)))), 2);
        }
        $rc->saveSettings(['title' => mb_substr(trim((string) ($p['title'] ?? '')), 0, 40) ?: 'REPORT CARD', 'terms' => $terms, 'pass_pct' => round(max(0, min(100, (float) ($p['pass_pct'] ?? 33))), 2),
            'show_rank' => ! empty($p['show_rank']) ? 1 : 0, 'show_points' => ! empty($p['show_points']) ? 1 : 0, 'weights' => $w,
            'signs' => array_values(array_filter(array_map(static fn ($x) => mb_substr(trim((string) $x), 0, 30), (array) ($p['signs'] ?? [])))),
            'result_pass' => mb_substr(trim((string) ($p['result_pass'] ?? '')), 0, 60) ?: 'Passed', 'result_fail' => mb_substr(trim((string) ($p['result_fail'] ?? '')), 0, 60) ?: 'Needs improvement in',
            'grades_only' => array_values(array_map('intval', (array) ($p['grades_only'] ?? []))), 'published' => array_values(array_intersect((array) ($p['published'] ?? []), array_merge(['final'], array_map(static fn ($t) => 't' . $t['no'], $terms))))]);

        return $this->json(['ok' => true, 'message' => 'Report card settings saved']);
    }

    /** One exam: monthly / term, which term, weight, default max, lock, publish */
    public function saveExam(string $slug)
    {
        $p  = $this->request->getPost();
        $id = (int) ($p['id'] ?? 0);
        $x  = $this->db->table('exams')->where(['id' => $id, 'school_id' => $this->school['id'], 'session_id' => $this->session['id'] ?? 0])->get()->getRowArray();
        if (! $x) {
            return $this->json(['error' => 'Exam not found.']);
        }
        $kind = ($p['kind'] ?? '') === 'monthly' ? 'monthly' : 'term';
        $this->db->table('exams')->where('id', $id)->update(['kind' => $kind, 'term' => $kind === 'term' ? max(1, (int) ($p['term'] ?? 1)) : (isset($p['term']) && $p['term'] !== '' ? (int) $p['term'] : null),
            'weight_pct' => ($p['weight'] ?? '') !== '' ? round(max(0, (float) $p['weight']), 2) : null, 'max_marks' => max(1, round((float) ($p['max'] ?? 100), 2)),
            'marks_locked' => ! empty($p['locked']) ? 1 : 0, 'results_published' => ! empty($p['published']) ? 1 : 0]);

        return $this->json(['ok' => true, 'message' => $x['name'] . ' saved']);
    }

    public function saveScale(string $slug)
    {
        $kind = $this->request->getPost('kind') === 'co' ? 'co' : 'scholastic';
        $rows = [];
        foreach ((array) json_decode((string) $this->request->getPost('rows'), true) as $i => $r) {
            $g = mb_substr(trim((string) ($r['grade'] ?? '')), 0, 5);
            if ($g === '') {
                continue;
            }
            $rows[] = ['school_id' => $this->school['id'], 'session_id' => $this->session['id'] ?? 0, 'kind' => $kind, 'min_pct' => $kind === 'co' ? 0 : round(max(0, min(100, (float) ($r['min_pct'] ?? 0))), 2),
                'grade' => $g, 'point' => ($r['point'] ?? '') !== '' ? round((float) $r['point'], 1) : null, 'remark' => mb_substr(trim((string) ($r['remark'] ?? '')), 0, 60) ?: null, 'sort' => $i];
        }
        if (! $rows) {
            return $this->json(['error' => 'Keep at least one grade.']);
        }
        $this->db->transStart();
        $this->db->table('grade_scales')->where(['school_id' => $this->school['id'], 'session_id' => $this->session['id'] ?? 0, 'kind' => $kind])->delete();
        $this->db->table('grade_scales')->insertBatch($rows);
        $this->db->transComplete();

        return $this->json(['ok' => true, 'message' => ($kind === 'co' ? 'Co-scholastic' : 'Scholastic') . ' grades saved']);
    }

    /* ====================================================== co-scholastic & remarks */

    public function co(string $slug)
    {
        $rc = $this->rc();

        return $this->render('co_marks', ['title' => 'Co-Scholastic & Remarks', 'page' => 'co-marks', 'sections' => $this->sections(true), 'terms' => $rc->settings()['terms'], 'coScale' => $rc->scale('co'),
            'section' => (int) $this->request->getGet('section'), 'term' => (int) ($this->request->getGet('term') ?? 1)]);
    }

    public function coData(string $slug)
    {
        $rc  = $this->rc();
        $sid = (int) $this->request->getGet('section');
        $t   = (int) $this->request->getGet('term');
        $sec = $this->mayOpen($sid, true) ? $rc->section($sid) : null;
        if (! $sec) {
            return $this->json(['error' => 'Choose the class.']);
        }
        [, $co] = $rc->subjects($sid);
        $st  = $rc->students($sid);
        $ids = array_map(static fn ($s) => (int) $s['id'], $st);
        $g   = $r = [];
        if ($ids) {
            foreach ($this->db->table('co_grades')->whereIn('enrollment_id', $ids)->where('term', $t)->get()->getResultArray() as $x) {
                $g[(int) $x['enrollment_id']][(int) $x['subject_id']] = $x['grade'];
            }
            $r = array_column($this->db->table('term_remarks')->whereIn('enrollment_id', $ids)->where('term', $t)->get()->getResultArray(), null, 'enrollment_id');
        }
        [$f, $to] = $t ? $rc->termRange($t) : [null, null];
        $att = $rc->attendance($ids, $f, $to);

        return $this->json(['section' => $sec, 'subjects' => $co, 'students' => array_map(static fn ($s) => ['id' => (int) $s['id'], 'roll' => $s['roll_no'], 'name' => $s['name'],
            'grades' => (object) ($g[(int) $s['id']] ?? []), 'remark' => $r[(int) $s['id']]['remark'] ?? '', 'height' => $r[(int) $s['id']]['height'] ?? '', 'weight' => $r[(int) $s['id']]['weight'] ?? '',
            'att_present' => $r[(int) $s['id']]['att_present'] ?? null, 'att_total' => $r[(int) $s['id']]['att_total'] ?? null, 'att' => $att[(int) $s['id']] ?? [0, 0]], $st)]);
    }

    public function coSave(string $slug)
    {
        $rc  = $this->rc();
        $sid = (int) $this->request->getPost('section');
        $t   = (int) $this->request->getPost('term');
        $sec = $this->mayOpen($sid, true) ? $rc->section($sid) : null;
        if (! $sec) {
            return $this->json(['error' => 'Choose the class.']);
        }
        [, $co] = $rc->subjects($sid);
        $okSub  = array_flip(array_column($co, 'id'));
        $okG    = array_flip(array_column($rc->scale('co'), 'grade'));
        $enr    = array_flip(array_map(static fn ($s) => (int) $s['id'], $rc->students($sid)));
        $n      = 0;
        $this->db->transStart();
        foreach ((array) json_decode((string) $this->request->getPost('rows'), true) as $e => $r) {
            $e = (int) $e;
            if (! isset($enr[$e])) {
                continue;
            }
            foreach ((array) ($r['grades'] ?? []) as $s => $g) {
                if (! isset($okSub[(int) $s])) {
                    continue;
                }
                if ($g === '' || ! isset($okG[$g])) {
                    $this->db->table('co_grades')->where(['enrollment_id' => $e, 'subject_id' => (int) $s, 'term' => $t])->delete();
                } else {
                    $this->db->query('INSERT INTO co_grades (enrollment_id, subject_id, term, grade, updated_by) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE grade = VALUES(grade), updated_by = VALUES(updated_by)', [$e, (int) $s, $t, $g, $this->me['id']]);
                }
            }
            $num = static fn ($v) => $v === '' || $v === null || ! is_numeric($v) ? null : max(0, (int) $v);
            $this->db->query('INSERT INTO term_remarks (enrollment_id, term, remark, height, weight, att_present, att_total, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE remark = VALUES(remark), height = VALUES(height), weight = VALUES(weight), att_present = VALUES(att_present), att_total = VALUES(att_total), updated_by = VALUES(updated_by)',
                [$e, $t, mb_substr(trim((string) ($r['remark'] ?? '')), 0, 500) ?: null, mb_substr(trim((string) ($r['height'] ?? '')), 0, 10) ?: null, mb_substr(trim((string) ($r['weight'] ?? '')), 0, 10) ?: null,
                    $num($r['att_present'] ?? null), $num($r['att_total'] ?? null), $this->me['id']]);
            $n++;
        }
        $this->db->transComplete();

        return $this->json(['ok' => true, 'message' => $sec['label'] . ': co-scholastic grades and remarks saved for ' . $n . ' student(s)']);
    }

    /* ============================================================== report cards */

    public function cards(string $slug)
    {
        $rc = $this->rc();

        return $this->render('report_cards', ['title' => 'Report Cards', 'page' => 'report-cards', 'sections' => $this->sections(), 'terms' => $rc->settings()['terms'],
            'monthly' => array_values(array_filter($rc->exams(), static fn ($x) => $x['kind'] === 'monthly')), 'section' => (int) $this->request->getGet('section')]);
    }

    /** ['term', n] | ['final'] | ['monthly', ids] from the query */
    protected function typeArg(): ?array
    {
        $t = (string) $this->request->getGet('type');
        if (preg_match('/^t(\d)$/', $t, $m)) {
            return ['term', (int) $m[1]];
        }
        if ($t === 'final') {
            return ['final'];
        }
        if ($t === 'monthly') {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string) $this->request->getGet('exams')))));

            return $ids ? ['monthly', $ids] : null;
        }

        return null;
    }

    public function cardList(string $slug)
    {
        $sid  = (int) $this->request->getGet('section');
        $type = $this->typeArg();
        if (! $sid || ! Permissions::sectionAllowed($sid) || ! $type) {
            return $this->json(['error' => 'Choose the report card and class.']);
        }
        $d = $this->rc()->cards($sid, $type);

        return $this->json(['rows' => array_map(static fn ($c) => ['id' => (int) $c['student']['id'], 'roll' => $c['student']['roll_no'], 'name' => $c['student']['name'], 'admission_no' => $c['student']['admission_no'],
            'pct' => $c['pct'], 'grade' => $c['grade']['grade'] ?? null, 'rank' => $c['rank'] ?? null, 'missing' => $c['missing'], 'result' => $c['result'], 'fail' => count($c['fail'])], $d['cards'] ?? []),
            'cols' => array_map(static fn ($xs) => array_column($xs, 'name'), $d['cols'] ?? []), 'subjects' => count($d['msubs'] ?? []), 'pending' => $d['pending'] ?? []]);
    }

    public function print(string $slug)
    {
        $sid  = (int) $this->request->getGet('section');
        $type = $this->typeArg();
        if (! $sid || ! Permissions::sectionAllowed($sid) || ! $type) {
            return redirect()->to($this->url('exams/report-cards'))->with('error', 'Choose the report card and class.');
        }
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $this->request->getGet('ids')))));

        return $this->printView($sid, $type, $ids ?: null, false);
    }

    /** shared with the parent panel */
    public function printView(int $sid, array $type, ?array $ids, bool $parent): string
    {
        $rc   = $this->rc();
        $d    = $rc->cards($sid, $type, $ids);
        $sign = $this->db->table('id_card_settings')->select('signature_url')->where(['school_id' => $this->school['id'], 'kind' => 'student'])->get()->getRow()->signature_url ?? null;
        $tn   = $type[0] === 'term' ? $rc->termRange($type[1])[2] : ($type[0] === 'final' ? 'Annual' : (implode(' + ', array_column($d['cols']['m'] ?? [], 'name')) ?: 'Monthly Test'));
        $tns  = [];
        foreach ($d['settings']['terms'] as $t) {
            $tns[(int) $t['no']] = $t['name'];
        }

        return view('school/report_card_print', ['school' => $this->school, 'session' => $this->session, 'd' => $d, 'type' => $type, 'title' => $tn, 'termNames' => $tns, 'sign' => $sign,
            'gradesOnly' => in_array((int) $d['section']['class_id'], array_map('intval', (array) $d['settings']['grades_only']), true), 'parent' => $parent]);
    }
}
