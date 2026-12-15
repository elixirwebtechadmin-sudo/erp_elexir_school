<?php

namespace App\Libraries;

/**
 * Builds timetables from the setup.
 *
 * Hard rules: a section has one lesson per period; a teacher is in one place at a time; subject, class and teacher
 * availability; a teacher's most periods a day and in a row; a subject's most periods a day in a class; practical
 * subjects in one class at a time school-wide (if switched on); locked cells and other classes' applied timetable stay.
 * Preferences: class teacher in Period 1 of their own section, subjects spread over the week, teachers' days balanced
 * and with few gaps, main subjects earlier in the day.
 *
 * Each attempt places the hardest lessons first, picks the best free period for each, and when a lesson has nowhere
 * to go it tries moving one lesson out of the way. Several attempts with different random orders are scored and
 * the best few are kept.
 */
class TimetableGenerator
{
    public array $warnings = [];

    protected array $days;
    protected array $pbd;
    protected array $pIdx = [];        // day => period => position in the day (0, 1, 2…)
    protected array $sections = [];    // id => [class, label, ct]
    protected array $units = [];       // [sec, sub, teacher|null]
    protected array $fixed = [];       // [sec, day, p, sub, teacher, locked(bool), own(bool: belongs to a generated section)]
    protected array $tset;
    protected array $blocks;
    protected array $subType;
    protected array $opt;
    protected array $ctUnits = [];     // sec => [unit idx…] of the class teacher in their own section
    protected array $autoAssigned = [];

    // state of one attempt
    protected array $cell;             // sec => "d-p" => unit idx | -1 fixed
    protected array $tBusy;            // teacher => "d-p" => sec
    protected array $tDay;             // teacher => day => count
    protected array $sd;               // sec => sub => day => count
    protected array $prac;             // "d-p" => sec
    protected array $at;               // unit idx => "d-p"
    protected array $fixedAt;          // sec => "d-p" => [sub, teacher]
    protected bool $relax = false;     // last resort: allow more than the "a day" / "in a row" limits
    protected array $bent = [];        // units placed with a limit bent

    public function __construct(protected Timetable $tt, protected ?int $baseVersion = null)
    {
        $s            = $tt->settings();
        $this->opt    = ['ct_first' => (bool) $s['class_teacher_first'], 'prac' => (bool) $s['practical_exclusive'], 'same' => max(1, (int) $s['max_same_subject_day']), 'run' => max(2, (int) $s['max_continuous'])];
        $this->pbd    = $tt->periodsByDay();
        $this->days   = array_keys(array_filter($this->pbd));
        foreach ($this->pbd as $d => $ps) {
            foreach (array_values($ps) as $i => $p) {
                $this->pIdx[$d][$p] = $i;
            }
        }
        $this->tset    = $tt->teacherSettings();
        $this->blocks  = $tt->blocks();
        $this->subType = array_map(static fn ($s) => $s['type'], $tt->subjects());
        $this->prepare();
    }

    /** Lessons to place, fixed cells (locks from the base version, other classes' applied timetable) */
    protected function prepare(): void
    {
        $tt       = $this->tt;
        $gen      = $tt->genSections();
        $genIds   = array_map('intval', array_column($gen, 'id'));
        $loads    = $tt->loads();
        $secSubs  = $tt->sectionSubjects();
        $st       = $tt->subjectTeachers();
        $ct       = $tt->classTeachers();
        $teachers = $tt->teachers();
        $subjects = $tt->subjects();
        foreach ($gen as $s) {
            $this->sections[(int) $s['id']] = ['class' => (int) $s['class_id'], 'label' => $s['label'], 'ct' => $ct[$s['id']] ?? null];
        }

        // locked cells of the base version (generated sections) and everything of the other sections
        $need = [];
        $applied = $tt->applied();
        $other   = $this->baseVersion ?: ($applied['id'] ?? null);
        if ($this->baseVersion) {
            foreach ($tt->grid($this->baseVersion, $genIds) as $sec => $days) {
                foreach ($days as $d => $ps) {
                    foreach ($ps as $p => $c) {
                        if ($c['l'] && isset($this->pIdx[$d][$p])) {
                            $this->fixed[] = [$sec, $d, $p, $c['s'], $c['t'], true, true];
                            $c['s'] && $need[$sec][$c['s']] = ($need[$sec][$c['s']] ?? 0) - 1;
                        }
                    }
                }
            }
        }
        if ($other) {
            $others = array_values(array_diff(array_map('intval', array_column($tt->sections(), 'id')), $genIds));
            foreach ($others ? $tt->grid((int) $other, $others) : [] as $sec => $days) {
                foreach ($days as $d => $ps) {
                    foreach ($ps as $p => $c) {
                        if ($c['t'] && isset($this->pIdx[$d][$p])) {
                            $this->fixed[] = [$sec, $d, $p, $c['s'], $c['t'], true, false];
                        }
                    }
                }
            }
        }

        // lessons: periods a week, teacher from Configuration, otherwise one who can teach it
        $plan = [];
        foreach ($this->sections as $sec => $info) {
            foreach ($secSubs[$sec] ?? [] as $sub) {
                $n = ($loads[$sec][$sub] ?? 0) + ($need[$sec][$sub] ?? 0);
                if ($n <= 0 || ! isset($subjects[$sub])) {
                    continue;
                }
                $plan[] = [$sec, $sub, $n];
            }
        }
        $load = [];
        foreach ($plan as [$sec, $sub, $n]) {
            if (($t = $st[$sec][$sub] ?? null) && isset($teachers[$t])) {
                $load[$t] = ($load[$t] ?? 0) + $n;
            }
        }
        foreach ($plan as [$sec, $sub, $n]) {
            $t = $st[$sec][$sub] ?? null;
            if (! $t || ! isset($teachers[$t])) {
                $can = array_keys(array_filter($this->tset, fn ($x) => in_array($sub, $x['subjects'], true) && (! $x['classes'] || in_array($this->sections[$sec]['class'], $x['classes'], true))));
                usort($can, static fn ($a, $b) => ($load[$a] ?? 0) <=> ($load[$b] ?? 0));
                $t = $can[0] ?? null;
                if ($t) {
                    $load[$t] = ($load[$t] ?? 0) + $n;
                    $this->autoAssigned[] = $this->sections[$sec]['label'] . ' ' . $subjects[$sub]['name'] . ' → ' . $teachers[$t]['name'];
                } else {
                    $this->warnings[] = $this->sections[$sec]['label'] . ' ' . $subjects[$sub]['name'] . ': no teacher, placed without one.';
                }
            }
            for ($i = 0; $i < $n; $i++) {
                $this->units[] = [$sec, $sub, $t ? (int) $t : null];
            }
        }
        foreach ($load as $t => $n) {
            $cap = $this->tset[$t]['max_week'] ?? null;
            if ($cap && $n > $cap) {
                $this->warnings[] = $teachers[$t]['name'] . ' has ' . $n . ' periods a week, more than their ' . $cap . '.';
            }
        }
        if ($this->opt['ct_first']) {
            foreach ($this->units as $i => [$sec, $sub, $t]) {
                if ($t && $t === ($this->sections[$sec]['ct'] ?? null)) {
                    $this->ctUnits[$sec][] = $i;
                }
            }
        }
    }

    public function autoAssigned(): array
    {
        return $this->autoAssigned;
    }

    public function totalUnits(): int
    {
        return count($this->units);
    }

    /* ------------------------------------------------------------------ one attempt */

    protected function reset(): void
    {
        $this->cell = $this->tBusy = $this->tDay = $this->sd = $this->prac = $this->at = $this->fixedAt = [];
        foreach ($this->fixed as [$sec, $d, $p, $sub, $t, $locked, $own]) {
            $k = $d . '-' . $p;
            $this->fixedAt[$sec][$k] = [$sub, $t];
            $this->cell[$sec][$k]    = -1;
            if ($t) {
                $this->tBusy[$t][$k] = $sec;
                $this->tDay[$t][$d]  = ($this->tDay[$t][$d] ?? 0) + 1;
            }
            if ($sub) {
                $this->sd[$sec][$sub][$d] = ($this->sd[$sec][$sub][$d] ?? 0) + 1;
                if ($this->opt['prac'] && ($this->subType[$sub] ?? '') === 'practical') {
                    $this->prac[$k] = $sec;
                }
            }
        }
    }

    /** Can unit $u go to day $d period $p? $ignoreSec / $ignoreT: treat that section cell / teacher slot as free (for moves) */
    protected function can(int $u, int $d, int $p, bool $ignoreSec = false, bool $ignoreT = false): bool
    {
        [$sec, $sub, $t] = $this->units[$u];
        $k = $d . '-' . $p;
        if (! isset($this->pIdx[$d][$p]) || (! $ignoreSec && isset($this->cell[$sec][$k]))) {
            return false;
        }
        $cls = $this->sections[$sec]['class'];
        if (isset($this->blocks['class'][$cls][$d][$p]) || isset($this->blocks['subject'][$sub][$d][$p])) {
            return false;
        }
        if (($this->sd[$sec][$sub][$d] ?? 0) >= $this->opt['same'] + ($this->relax ? 1 : 0)) {
            return false;
        }
        if ($this->opt['prac'] && ($this->subType[$sub] ?? '') === 'practical' && isset($this->prac[$k]) && $this->prac[$k] !== $sec) {
            return false;
        }
        if ($t) {
            if ((! $ignoreT && isset($this->tBusy[$t][$k])) || isset($this->blocks['teacher'][$t][$d][$p])) {
                return false;
            }
            if (($this->tDay[$t][$d] ?? 0) >= ($this->tset[$t]['max_day'] ?? 6)) {
                return false;
            }
            if (! $this->relax && $this->streak($t, $d, $p) > $this->opt['run']) {
                return false;
            }
        }

        return true;
    }

    /** Periods in a row the teacher would have on day $d if they also taught period $p */
    protected function streak(int $t, int $d, int $p): int
    {
        $ps  = $this->pbd[$d];
        $i   = $this->pIdx[$d][$p];
        $n   = 1;
        for ($j = $i - 1; $j >= 0 && isset($this->tBusy[$t][$d . '-' . $ps[$j]]); $j--) {
            $n++;
        }
        for ($j = $i + 1; $j < count($ps) && isset($this->tBusy[$t][$d . '-' . $ps[$j]]); $j++) {
            $n++;
        }

        return $n;
    }

    protected function put(int $u, int $d, int $p): void
    {
        [$sec, $sub, $t] = $this->units[$u];
        $k = $d . '-' . $p;
        $this->cell[$sec][$k] = $u;
        $this->at[$u]         = $k;
        $this->sd[$sec][$sub][$d] = ($this->sd[$sec][$sub][$d] ?? 0) + 1;
        if ($t) {
            $this->tBusy[$t][$k] = $sec;
            $this->tDay[$t][$d]  = ($this->tDay[$t][$d] ?? 0) + 1;
        }
        if ($this->opt['prac'] && ($this->subType[$sub] ?? '') === 'practical') {
            $this->prac[$k] = $sec;
        }
    }

    protected function take(int $u): array
    {
        [$sec, $sub, $t] = $this->units[$u];
        $k = $this->at[$u];
        [$d, $p] = array_map('intval', explode('-', $k));
        unset($this->cell[$sec][$k], $this->at[$u]);
        $this->sd[$sec][$sub][$d]--;
        if ($t) {
            unset($this->tBusy[$t][$k]);
            $this->tDay[$t][$d]--;
        }
        if (($this->prac[$k] ?? null) === $sec && ($this->subType[$sub] ?? '') === 'practical') {
            unset($this->prac[$k]);
        }

        return [$d, $p];
    }

    /** Lower is better */
    protected function cost(int $u, int $d, int $p): float
    {
        [$sec, $sub, $t] = $this->units[$u];
        $type = $this->subType[$sub] ?? 'scholastic';
        $i    = $this->pIdx[$d][$p];
        $last = count($this->pbd[$d]) - 1;
        $c    = 40 * ($this->sd[$sec][$sub][$d] ?? 0);   // spread over the week
        if (($this->sd[$sec][$sub][$d] ?? 0) > 0) {        // same subject twice a day: together for practicals, apart otherwise
            $ps  = $this->pbd[$d];
            $adj = ($i > 0 && ($this->cellSub($sec, $d, $ps[$i - 1]) === $sub)) || ($i < $last && ($this->cellSub($sec, $d, $ps[$i + 1]) === $sub));
            $c  += $type === 'practical' ? ($adj ? -25 : 10) : ($adj ? 15 : 0);
        }
        if ($t) {
            $c += 3 * ($this->tDay[$t][$d] ?? 0);              // balance the teacher's week
            $ps = $this->pbd[$d];
            $near = ($i > 0 && isset($this->tBusy[$t][$d . '-' . $ps[$i - 1]])) || ($i < $last && isset($this->tBusy[$t][$d . '-' . $ps[$i + 1]]));
            $c += ($this->tDay[$t][$d] ?? 0) > 0 && ! $near ? 2 : 0;   // small gaps preferred over long waits
        }
        $c += $type === 'scholastic' ? $i * 0.6 : ($last - $i) * 0.6;   // main subjects early, activities later
        $c += mt_rand(0, 300) / 100;

        return $c;
    }

    protected function cellSub(int $sec, int $d, int $p): ?int
    {
        $k = $d . '-' . $p;
        if (! isset($this->cell[$sec][$k])) {
            return null;
        }
        $u = $this->cell[$sec][$k];

        return $u === -1 ? ($this->fixedAt[$sec][$k][0] ?? null) : $this->units[$u][1];
    }

    protected function best(int $u, ?string $skip = null): ?array
    {
        $best = null;
        $bc   = INF;
        foreach ($this->days as $d) {
            foreach ($this->pbd[$d] as $p) {
                if ($skip === $d . '-' . $p || ! $this->can($u, $d, $p)) {
                    continue;
                }
                $c = $this->cost($u, $d, $p);
                if ($c < $bc) {
                    $bc   = $c;
                    $best = [$d, $p];
                }
            }
        }

        return $best;
    }

    /** No free period for $u: try moving one lesson out of its way */
    protected function repair(int $u): bool
    {
        [$sec, , $t] = $this->units[$u];
        $slots = [];
        foreach ($this->days as $d) {
            foreach ($this->pbd[$d] as $p) {
                $slots[] = [$d, $p];
            }
        }
        shuffle($slots);
        $tries = 0;
        foreach ($slots as [$d, $p]) {
            $k     = $d . '-' . $p;
            $secU  = $this->cell[$sec][$k] ?? null;
            $tSec  = $t ? ($this->tBusy[$t][$k] ?? null) : null;
            $tU    = $tSec !== null ? ($this->cell[$tSec][$k] ?? null) : null;
            // up to two lessons in the way (the section's own period, and the teacher's lesson elsewhere); both must be movable
            $blockers = array_values(array_unique(array_filter([$secU, $tU], static fn ($x) => $x !== null)));
            if (! $blockers || in_array(-1, $blockers, true) || array_filter($blockers, fn ($b) => $this->isCtP1($b, $d, $p))) {
                continue;
            }
            if (++$tries > 80) {
                break;
            }
            $back = [];
            foreach ($blockers as $b) {
                $back[$b] = $this->take($b);
            }
            if ($this->can($u, $d, $p)) {
                $this->put($u, $d, $p);
                $moved = [];
                foreach ($blockers as $b) {
                    if ($to = $this->best($b, $k)) {
                        $this->put($b, $to[0], $to[1]);
                        $moved[] = $b;
                    } else {
                        break;
                    }
                }
                if (count($moved) === count($blockers)) {
                    return true;
                }
                foreach ($moved as $b) {
                    $this->take($b);
                }
                $this->take($u);
            }
            foreach ($back as $b => [$bd, $bp]) {
                $this->put($b, $bd, $bp);
            }
        }

        return false;
    }

    protected function isCtP1(int $u, int $d, int $p): bool
    {
        [$sec, , $t] = $this->units[$u];

        return $this->opt['ct_first'] && $t && $t === ($this->sections[$sec]['ct'] ?? null) && $this->pIdx[$d][$p] === 0;
    }

    /** One complete attempt; returns [score, cells, stats] */
    public function attempt(int $seed): array
    {
        mt_srand($seed);
        $this->reset();
        $unplaced = [];

        // 1. class teacher in Period 1 of their own section, a different subject each day where possible
        $ctDone = [];
        if ($this->opt['ct_first']) {
            foreach ($this->ctUnits as $sec => $list) {
                $bySub = [];
                foreach ($list as $u) {
                    $bySub[$this->units[$u][1]][] = $u;
                }
                $days = $this->days;
                shuffle($days);
                foreach ($days as $d) {
                    $p1 = $this->pbd[$d][0] ?? null;
                    if ($p1 === null || isset($this->cell[$sec][$d . '-' . $p1])) {
                        continue;
                    }
                    uasort($bySub, static fn ($a, $b) => count($b) <=> count($a));
                    foreach ($bySub as $sub => &$us) {
                        if ($us && $this->can($us[0], $d, $p1)) {
                            $u = array_shift($us);
                            $this->put($u, $d, $p1);
                            $ctDone[$u] = true;
                            break;
                        }
                    }
                    unset($us);
                }
            }
        }

        // 2. everything else, hardest first
        $order = [];
        $tLoad = [];
        foreach ($this->units as $i => [$sec, $sub, $t]) {
            $t && $tLoad[$t] = ($tLoad[$t] ?? 0) + 1;
        }
        foreach ($this->units as $i => [$sec, $sub, $t]) {
            if (isset($ctDone[$i])) {
                continue;
            }
            $free = 0;
            foreach ($this->days as $d) {
                foreach ($this->pbd[$d] as $p) {
                    $cls = $this->sections[$sec]['class'];
                    if (! isset($this->blocks['class'][$cls][$d][$p]) && ! isset($this->blocks['subject'][$sub][$d][$p]) && (! $t || ! isset($this->blocks['teacher'][$t][$d][$p]))) {
                        $free++;
                    }
                }
            }
            $prac    = $this->opt['prac'] && ($this->subType[$sub] ?? '') === 'practical' ? 0 : 1;
            $order[] = [$i, $prac, $free - ($t ? $tLoad[$t] * 0.5 : 0) + mt_rand(0, 400) / 100];
        }
        usort($order, static fn ($a, $b) => [$a[1], $a[2]] <=> [$b[1], $b[2]]);
        foreach ($order as [$u]) {
            if ($b = $this->best($u)) {
                $this->put($u, $b[0], $b[1]);
            } elseif (! $this->repair($u)) {
                $unplaced[] = $u;
            }
        }
        // 3. second chance for what is left, now that the rest has settled
        foreach ($unplaced as $j => $u) {
            if (($b = $this->best($u)) || $this->repair($u)) {
                $b && $this->put($u, $b[0], $b[1]);
                unset($unplaced[$j]);
            }
        }
        // 4. last resort: bend only the "a day" / "in a row" limits (never clashes or availability) and say so
        $this->bent = [];
        if ($unplaced) {
            $this->relax = true;
            foreach ($unplaced as $j => $u) {
                if (($b = $this->best($u)) || $this->repair($u)) {
                    $b && $this->put($u, $b[0], $b[1]);
                    unset($unplaced[$j]);
                    $this->bent[] = $u;
                }
            }
            $this->relax = false;
        }

        return $this->result(array_values($unplaced), count($ctDone));
    }

    protected function result(array $unplaced, int $ctDone): array
    {
        $cells = [];
        foreach ($this->fixed as [$sec, $d, $p, $sub, $t, $locked, $own]) {
            $cells[] = [$sec, $d, $p, $sub, $t, $locked && $own ? 1 : 0];
        }
        foreach ($this->at as $u => $k) {
            [$d, $p] = array_map('intval', explode('-', $k));
            [$sec, $sub, $t] = $this->units[$u];
            $cells[] = [$sec, $d, $p, $sub, $t, 0];
        }
        // quality
        $twice = 0;
        foreach ($this->sd as $sec => $subs) {
            if (! isset($this->sections[$sec])) {
                continue;
            }
            foreach ($subs as $days) {
                foreach ($days as $n) {
                    $twice += max(0, $n - 1);
                }
            }
        }
        $gaps = 0;
        foreach ($this->tBusy as $t => $slots) {
            foreach ($this->days as $d) {
                $idx = [];
                foreach ($this->pbd[$d] as $p) {
                    isset($slots[$d . '-' . $p]) && $idx[] = $this->pIdx[$d][$p];
                }
                $idx && $gaps += (max($idx) - min($idx) + 1) - count($idx);
            }
        }
        $ctWant = 0;
        foreach ($this->ctUnits as $sec => $list) {
            $ctWant += min(count($list), count($this->days));
        }
        $miss = [];
        foreach ($unplaced as $u) {
            [$sec, $sub, $t] = $this->units[$u];
            $key = $sec . '-' . $sub;
            $miss[$key] = ($miss[$key] ?? ['sec' => $sec, 'sub' => $sub, 't' => $t, 'n' => 0]);
            $miss[$key]['n']++;
        }
        $bent = array_map(function ($u) {
            [$sec, $sub] = $this->units[$u];

            return $this->sections[$sec]['label'] . ' ' . ($this->tt->subjects()[$sub]['name'] ?? '') . ' (' . Timetable::SHORT[(int) explode('-', $this->at[$u])[0]] . ' P' . explode('-', $this->at[$u])[1] . ')';
        }, $this->bent);
        $score = count($unplaced) * 1000 + count($bent) * 60 + $twice * 4 + $gaps + ($ctWant - $ctDone) * 6;

        return ['score' => $score, 'cells' => $cells, 'stats' => ['total' => count($this->units), 'placed' => count($this->units) - count($unplaced), 'unplaced' => array_values($miss),
            'twice' => $twice, 'gaps' => $gaps, 'ct' => [$ctDone, $ctWant], 'bent' => $bent, 'auto' => $this->autoAssigned, 'warnings' => $this->warnings]];
    }

    /** Several attempts within the time budget; the best $keep different results */
    public function run(int $keep = 3, float $seconds = 15.0, int $maxAttempts = 400): array
    {
        $t0   = microtime(true);
        $best = [];
        $seen = [];
        $base = random_int(1, 1_000_000);
        for ($i = 0; $i < $maxAttempts && microtime(true) - $t0 < $seconds; $i++) {
            $r = $this->attempt($base + $i * 7919);
            $h = md5(json_encode($r['cells']));
            if (isset($seen[$h])) {
                continue;
            }
            $seen[$h] = true;
            $r['attempt'] = $i + 1;
            $best[]       = $r;
            usort($best, static fn ($a, $b) => $a['score'] <=> $b['score']);
            $best = array_slice($best, 0, $keep);
            if ($best[0]['stats']['placed'] === $best[0]['stats']['total'] && $best[0]['score'] === 0 && count($best) >= $keep) {
                break;
            }
        }
        foreach ($best as &$b) {
            $b['stats']['attempts'] = $i;
            $b['stats']['seconds']  = round(microtime(true) - $t0, 1);
        }

        return $best;
    }
}
