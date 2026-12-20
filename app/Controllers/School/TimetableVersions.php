<?php

namespace App\Controllers\School;

use App\Libraries\Timetable;
use App\Libraries\TimetableGenerator;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Generate timetables (several options, best first), keep every version, apply one, edit by drag and drop,
 * and view the applied timetable by class, by teacher or for the whole school.
 */
class TimetableVersions extends BaseSchool
{
    protected function tt(): Timetable
    {
        return new Timetable($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0));
    }

    protected function version(Timetable $tt, int $id): ?array
    {
        $v = $this->db->table('tt_versions')->where(['id' => $id, 'school_id' => $tt->school, 'session_id' => $tt->session])->get()->getRowArray();
        if ($v) {
            $v['stats'] = json_decode((string) $v['stats'], true) ?: [];
        }

        return $v;
    }

    /* ------------------------------------------------------------------ list + generate */

    public function index(string $slug)
    {
        $tt = $this->tt();
        $tt->seedSlots();
        $vs = $this->db->query('SELECT v.*, u.name by_name, (SELECT COUNT(*) FROM tt_entries e WHERE e.version_id = v.id) cells, (SELECT COUNT(*) FROM tt_entries e WHERE e.version_id = v.id AND e.locked = 1) locks
            FROM tt_versions v LEFT JOIN users u ON u.id = v.created_by WHERE v.school_id = ? AND v.session_id = ? ORDER BY v.status = "Applied" DESC, v.created_at DESC, v.score ASC, v.id ASC', [$tt->school, $tt->session])->getResultArray();
        foreach ($vs as &$v) {
            $v['stats'] = json_decode((string) $v['stats'], true) ?: [];
        }
        unset($v);
        $loads = $tt->loads();
        $gen   = $tt->genSections();
        $sum   = 0;
        $repl  = $tt->replaced();
        foreach ($gen as $s) {
            $sum += array_sum(array_diff_key($loads[$s['id']] ?? [], $repl[$s['id']] ?? []));
        }
        foreach ($tt->groups() as $g) {   // a combined period fills a period in each of its sections
            $sum += $g['periods'] * count(array_intersect($g['secs'], array_map('intval', array_column($gen, 'id'))));
        }

        return $this->render('tt_versions', ['title' => 'Generate Timetable', 'page' => 'tt-versions', 'versions' => $vs, 'gen' => $gen, 'allSections' => count($tt->sections()), 'weekly' => $sum,
            'periods' => array_sum(array_map('count', $tt->periodsByDay())), 'teachers' => count($tt->teachers()), 's' => $tt->settings(),
            'secLabel' => array_column($tt->sections(), 'label', 'id'), 'subName' => array_map(static fn ($x) => $x['name'], $tt->subjects())]);
    }

    public function generate(string $slug)
    {
        $tt   = $this->tt();
        $keep = max(1, min(5, (int) $this->request->getPost('options')));
        $secs = (int) $this->request->getPost('seconds') >= 25 ? 30.0 : 10.0;
        $base = (int) $this->request->getPost('base');
        if ($base && ! $this->version($tt, $base)) {
            $base = 0;
        }
        if (! $tt->periodsByDay() || ! array_filter($tt->periodsByDay())) {
            return $this->json(['error' => 'Set up the Period Master first.']);
        }
        $name = trim(mb_substr(strip_tags((string) $this->request->getPost('name')), 0, 60)) ?: 'Timetable ' . date('d M');
        @set_time_limit(180);
        $g = new TimetableGenerator($tt, $base ?: null);
        if (! $g->totalUnits()) {
            return $this->json(['error' => 'Nothing to place. Set periods per week in Generate Settings.']);
        }
        $results = $g->run($keep, $secs);
        $ids     = [];
        $this->db->transStart();
        foreach ($results as $i => $r) {
            $label = $name . (count($results) > 1 ? ' · option ' . chr(65 + $i) : '');
            $this->db->table('tt_versions')->insert(['school_id' => $tt->school, 'session_id' => $tt->session, 'name' => $label, 'status' => 'Draft', 'score' => $r['score'],
                'stats' => json_encode($r['stats'] + ['base' => $base ?: null, 'best' => $i === 0]), 'created_by' => (int) $this->me['id']]);
            $vid   = (int) $this->db->insertID();
            $ids[] = $vid;
            $rows  = array_map(static fn ($c) => ['version_id' => $vid, 'section_id' => $c[0], 'day' => $c[1], 'period_no' => $c[2], 'subject_id' => $c[3], 'teacher_id' => $c[4], 'group_id' => $c[6] ?? null, 'locked' => $c[5]], $r['cells']);
            foreach (array_chunk($rows, 500) as $chunk) {
                $this->db->table('tt_entries')->insertBatch($chunk);
            }
        }
        $this->db->transComplete();
        $b = $results[0]['stats'];

        return $this->json(['message' => count($ids) . ' timetable' . (count($ids) === 1 ? '' : 's') . ' made in ' . $b['seconds'] . ' s (' . $b['attempts'] . ' tries). Best: ' . $b['placed'] . ' of ' . $b['total'] . ' periods placed.', 'ids' => $ids]);
    }

    public function apply(string $slug, int $id)
    {
        $tt = $this->tt();
        $v  = $this->version($tt, $id);
        if (! $v) {
            return $this->json(['error' => 'Timetable not found.']);
        }
        if ($c = $this->clashes($id)) {
            return $this->json(['error' => 'This timetable has a teacher in two places at once (' . $c[0] . '). Fix it in the editor first.']);
        }
        $this->db->transStart();
        $this->db->table('tt_versions')->where(['school_id' => $tt->school, 'session_id' => $tt->session, 'status' => 'Applied'])->update(['status' => 'Saved']);
        $this->db->table('tt_versions')->where('id', $id)->update(['status' => 'Applied', 'applied_at' => date('Y-m-d H:i:s')]);
        $this->db->transComplete();

        return $this->json(['message' => '“' . $v['name'] . '” is now the school timetable. Students and teachers see it; the one before is kept under Saved.']);
    }

    public function copy(string $slug, int $id)
    {
        $tt = $this->tt();
        $v  = $this->version($tt, $id);
        if (! $v) {
            return $this->json(['error' => 'Timetable not found.']);
        }
        $this->db->table('tt_versions')->insert(['school_id' => $tt->school, 'session_id' => $tt->session, 'name' => mb_substr('Copy of ' . $v['name'], 0, 80), 'status' => 'Draft',
            'score' => $v['score'], 'stats' => json_encode($v['stats']), 'created_by' => (int) $this->me['id']]);
        $nid = (int) $this->db->insertID();
        $this->db->query('INSERT INTO tt_entries (version_id, section_id, day, period_no, subject_id, teacher_id, group_id, locked) SELECT ?, section_id, day, period_no, subject_id, teacher_id, group_id, locked FROM tt_entries WHERE version_id = ?', [$nid, $id]);

        return $this->json(['message' => 'Copied as a draft: “Copy of ' . $v['name'] . '”.', 'id' => $nid]);
    }

    public function rename(string $slug, int $id)
    {
        $tt   = $this->tt();
        $v    = $this->version($tt, $id);
        $name = trim(mb_substr(strip_tags((string) $this->request->getPost('name')), 0, 80));
        if (! $v || $name === '') {
            return $this->json(['error' => $v ? 'Write a name.' : 'Timetable not found.']);
        }
        $this->db->table('tt_versions')->where('id', $id)->update(['name' => $name, 'note' => mb_substr(trim(strip_tags((string) $this->request->getPost('note'))), 0, 255) ?: null]);

        return $this->json(['message' => 'Renamed to “' . $name . '”.']);
    }

    public function delete(string $slug, int $id)
    {
        $tt = $this->tt();
        $v  = $this->version($tt, $id);
        if (! $v) {
            return $this->json(['error' => 'Timetable not found.']);
        }
        if ($v['status'] === 'Applied') {
            return $this->json(['error' => 'This is the timetable in use. Apply another one before deleting it.']);
        }
        $this->db->table('tt_versions')->where('id', $id)->delete();

        return $this->json(['message' => '“' . $v['name'] . '” deleted.']);
    }

    /** "teacher, day, period" of each teacher clash in a version (a combined period keeps each of its option teachers busy once) */
    protected function clashes(int $vid): array
    {
        return array_map(static fn ($r) => $r['name'] . ', ' . Timetable::SHORT[(int) $r['day']] . ' P' . $r['period_no'], $this->db->query('SELECT u.name, z.day, z.period_no FROM (
                SELECT e.teacher_id t, e.day, e.period_no FROM tt_entries e WHERE e.version_id = ? AND e.teacher_id IS NOT NULL AND e.group_id IS NULL
                UNION ALL
                SELECT o.teacher_id, x.day, x.period_no FROM (SELECT DISTINCT group_id, day, period_no FROM tt_entries WHERE version_id = ? AND group_id IS NOT NULL) x
                    JOIN tt_group_options o ON o.group_id = x.group_id WHERE o.teacher_id IS NOT NULL
            ) z JOIN users u ON u.id = z.t GROUP BY z.t, z.day, z.period_no, u.name HAVING COUNT(*) > 1 LIMIT 10', [$vid, $vid])->getResultArray());
    }

    /** Combined periods for the browser: id => {name, short, secs, opts: [{name, t, room, sub}]} */
    protected function groupsJs(Timetable $tt): array
    {
        $out = [];
        foreach ($tt->groups() as $g) {
            $out[$g['id']] = ['name' => $g['name'], 'short' => $g['short'], 'sub' => $g['subject_id'], 'periods' => $g['periods'], 'secs' => $g['secs'],
                'opts' => array_map(fn ($o) => ['name' => $o['name'], 't' => $o['teacher_id'], 'sub' => $o['subject_id'], 'room' => $tt->roomLabel($o)], $g['opts'])];
        }

        return $out;
    }

    /* ------------------------------------------------------------------ editor */

    public function editor(string $slug, ?int $id = null)
    {
        $tt = $this->tt();
        $tt->seedSlots();
        if (! $id) {
            $a  = $tt->applied() ?? $this->db->table('tt_versions')->where(['school_id' => $tt->school, 'session_id' => $tt->session])->orderBy('id', 'DESC')->get()->getRowArray();
            if (! $a) {
                return redirect()->to($this->url('tt/versions'))->with('error', 'Make a timetable first, then edit it here.');
            }

            return redirect()->to($this->url('tt/editor/' . $a['id']));
        }
        $v = $this->version($tt, $id) ?? throw PageNotFoundException::forPageNotFound('Timetable not found');
        // lessons wanted per section + subject (to show what is still to place); subjects taught in combined periods are left out
        $loads = $tt->loads();
        foreach ($tt->replaced() as $sec => $subs) {
            foreach ($subs as $sub => $g) {
                unset($loads[$sec][$sub]);
            }
        }
        $st    = $tt->subjectTeachers();
        $all   = $this->db->table('tt_versions')->select('id, name, status')->where(['school_id' => $tt->school, 'session_id' => $tt->session])->orderBy('id', 'DESC')->get()->getResultArray();

        return $this->render('tt_editor', ['title' => 'Timetable Editor', 'page' => 'tt-editor', 'v' => $v, 'all' => $all, 'grid' => $tt->grid($id), 'sections' => $tt->sections(),
            'subjects' => $tt->subjects(), 'teachers' => $tt->teachers(), 'loads' => $loads, 'st' => $st, 'days' => $tt->settings()['days'], 'pbd' => $tt->periodsByDay(), 'times' => $tt->periodTimes(),
            'blocks' => $tt->blocks(), 'ts' => $tt->teacherSettings(), 'settings' => $tt->settings(), 'ct' => $tt->classTeachers(), 'groups' => $this->groupsJs($tt)]);
    }

    /** Save the editor: the full grid of the sections sent; refuses teacher clashes */
    public function saveEditor(string $slug, int $id)
    {
        $tt = $this->tt();
        $v  = $this->version($tt, $id);
        if (! $v) {
            return $this->json(['error' => 'Timetable not found.']);
        }
        $in    = json_decode((string) $this->request->getPost('data'), true) ?: [];
        $secs  = array_map('intval', array_column($tt->sections(), 'id'));
        $send  = array_values(array_intersect(array_map('intval', (array) ($in['sections'] ?? [])), $secs));
        $subs  = $tt->subjects();
        $tch   = $tt->teachers();
        $pbd   = $tt->periodsByDay();
        $grps  = $tt->groups();
        $rows  = [];
        $gAt   = [];   // group => "d-p" => [sections]
        foreach ((array) ($in['cells'] ?? []) as $c) {
            $sec = (int) ($c['sec'] ?? 0);
            $d   = (int) ($c['d'] ?? 0);
            $p   = (int) ($c['p'] ?? 0);
            $sub = (int) ($c['s'] ?? 0) ?: null;
            $t   = (int) ($c['t'] ?? 0) ?: null;
            $g   = (int) ($c['g'] ?? 0) ?: null;
            if ($g) {   // a combined period: it belongs to its sections, its teachers come from the options
                if (! isset($grps[$g]) || ! in_array($sec, $grps[$g]['secs'], true)) {
                    continue;
                }
                $sub = $grps[$g]['subject_id'];
                $t   = null;
                $gAt[$g][$d . '-' . $p][] = $sec;
            }
            if (! in_array($sec, $send, true) || ! in_array($p, $pbd[$d] ?? [], true) || ($sub && ! isset($subs[$sub])) || ($t && ! isset($tch[$t])) || (! $sub && ! $t && ! $g)) {
                continue;
            }
            $rows[$sec . '-' . $d . '-' . $p] = ['version_id' => $id, 'section_id' => $sec, 'day' => $d, 'period_no' => $p, 'subject_id' => $sub, 'teacher_id' => $t, 'group_id' => $g, 'locked' => empty($c['l']) ? 0 : 1];
        }
        $labels = array_column($tt->sections(), 'label', 'id');
        foreach ($gAt as $g => $slots) {
            foreach ($slots as $dp => $secsIn) {
                $missing = array_diff(array_intersect($grps[$g]['secs'], $send), $secsIn);
                if ($missing) {
                    [$d, $p] = explode('-', $dp);

                    return $this->json(['error' => 'Not saved: ' . $grps[$g]['name'] . ' on ' . Timetable::SHORT[(int) $d] . ' P' . $p . ' must be in all its sections (missing ' . implode(', ', array_map(static fn ($s) => $labels[$s] ?? '?', $missing)) . ').']);
                }
            }
        }
        $this->db->transBegin();
        if ($send) {
            $this->db->table('tt_entries')->where('version_id', $id)->whereIn('section_id', $send)->delete();
        }
        foreach (array_chunk(array_values($rows), 500) as $chunk) {
            $this->db->table('tt_entries')->insertBatch($chunk);
        }
        if ($c = $this->clashes($id)) {
            $this->db->transRollback();

            return $this->json(['error' => 'Not saved: a teacher would be in two places at once — ' . implode('; ', $c) . '.']);
        }
        $this->db->table('tt_versions')->where('id', $id)->update(['updated_at' => date('Y-m-d H:i:s'), 'stats' => json_encode(array_merge($v['stats'], ['edited' => true]))]);
        $this->db->transCommit();
        $locks = count(array_filter($rows, static fn ($r) => $r['locked']));

        return $this->json(['message' => 'Saved “' . $v['name'] . '”' . ($v['status'] === 'Applied' ? ' (in use: students and teachers see the change now)' : '') . '. ' . $locks . ' locked period' . ($locks === 1 ? '' : 's') . '.']);
    }

    /* ------------------------------------------------------------------ views */

    public function view(string $slug, string $kind)
    {
        if (! in_array($kind, ['class', 'teacher', 'school'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $tt  = $this->tt();
        $tt->seedSlots();
        $vid = (int) $this->request->getGet('v');
        $v   = $vid ? $this->version($tt, $vid) : $tt->applied();
        if ($v && ! is_array($v['stats'])) {
            $v['stats'] = json_decode((string) $v['stats'], true) ?: [];
        }
        $all = $this->db->table('tt_versions')->select('id, name, status')->where(['school_id' => $tt->school, 'session_id' => $tt->session])->orderBy('id', 'DESC')->get()->getResultArray();
        $title = ['class' => 'Class Timetable', 'teacher' => 'Teacher Timetable', 'school' => 'Full School Timetable'][$kind];

        return $this->render('tt_view', ['title' => $title, 'page' => 'tt-view-' . $kind, 'kind' => $kind, 'v' => $v, 'all' => $all, 'grid' => $v ? $tt->grid((int) $v['id']) : [], 'groups' => $this->groupsJs($tt),
            'sections' => $tt->sections(), 'subjects' => $tt->subjects(), 'teachers' => $tt->teachers(), 'days' => $tt->settings()['days'], 'pbd' => $tt->periodsByDay(), 'plans' => array_combine($tt->settings()['days'], array_map(fn ($d) => $tt->dayPlan($d), $tt->settings()['days'])),
            'ct' => $tt->classTeachers(), 'maxP' => $tt->maxPeriod()]);
    }
}
