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
 * Combined periods (Timetable Setup → Combined Periods, e.g. Science PCM / PCB for 3-A + 3-B) are one lesson that takes
 * the same period in all their sections at once and keeps every option teacher busy then.
 *
 * Each attempt places the hardest lessons first (combined periods first of all), picks the best free period for each,
 * and when a lesson has nowhere to go it tries moving the lessons in its way. Several attempts with different random
 * orders are scored and the best few are kept.
 */
class TimetableGenerator
{
    public array $warnings = [];

    protected array $days;
    protected array $pbd;
    protected array $pIdx = [];        // day => period => position in the day (0, 1, 2…)
    protected array $sections = [];    // id => [class, label, ct]
    protected array $units = [];       // [sec, sub, teacher|null, group|null]  (combined: sec = its first section, sub = subject or -group)
    protected array $fixed = [];       // [sec, day, p, sub, teacher, locked(bool), own(bool), group|null]
    protected array $tset;
    protected array $blocks;
    protected array $subType;
    protected array $opt;
    protected array $ctUnits = [];     // sec => [unit idx…] of the class teacher in their own section
    protected array $autoAssigned = [];
    protected array $groups = [];      // all combined periods of the session (id => …)
    protected array $gSecs = [];       // group => [sections]   (groups being generated)
    protected array $gTs = [];         // group => [teachers]   (all groups)
    protected array $gSubs = [];       // group => [subject ids whose availability applies]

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
        $this->groups  = $tt->groups();
        foreach ($this->groups as $g) {
            $this->gTs[$g['id']] = array_values(array_unique($g['teachers']));
        }
        $this->prepare();
    }

    /** Sections a unit takes */
    protected function secsOf(int $u): array
    {
        $g = $this->units[$u][3];

        return $g ? $this->gSecs[$g] : [$this->units[$u][0]];
    }

    /** Teachers a unit keeps busy */
    protected function tsOf(int $u): array
    {
        [, , $t, $g] = $this->units[$u];

        return $g ? $this->gTs[$g] : ($t ? [$t] : []);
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
        $labels   = array_column($tt->sections(), 'label', 'id');
        foreach ($gen as $s) {
            $this->sections[(int) $s['id']] = ['class' => (int) $s['class_id'], 'label' => $s['label'], 'ct' => $ct[$s['id']] ?? null];
        }

        // combined periods: made only when all their sections are being made
        $replaced = [];
        foreach ($this->groups as $gid => $g) {
            $in = array_values(array_intersect($g['secs'], $genIds));
            if (! $in) {
                continue;
            }
            if (count($in) < count($g['secs'])) {
                $this->warnings[] = $g['name'] . ': skipped, because not all its sections (' . implode(', ', array_map(static fn ($s) => $labels[$s] ?? '?', $g['secs'])) . ') are being made. Tick them all in Generate Settings.';
                continue;
            }
            if ($g['periods'] <= 0 || ! $g['opts']) {
                $g['periods'] > 0 && $this->warnings[] = $g['name'] . ': no options yet, so it is not placed.';
                continue;
            }
            $this->gSecs[$gid] = $g['secs'];
            $this->gSubs[$gid] = array_values(array_unique(array_filter(array_merge([$g['subject_id']], array_column($g['opts'], 'subject_id')))));
            if ($g['subject_id']) {
                foreach ($g['secs'] as $s) {
                    $replaced[$s][$g['subject_id']] = true;
                }
            }
            if (count($this->gTs[$gid]) < count($g['opts'])) {
                $this->warnings[] = $g['name'] . ': ' . (count($g['opts']) - count($this->gTs[$gid])) . ' option(s) without a teacher.';
            }
        }

        // locked cells of the base version (generated sections) and everything of the other sections
        $need  = [];
        $gNeed = [];
        $applied = $tt->applied();
        $other   = $this->baseVersion ?: ($applied['id'] ?? null);
        if ($this->baseVersion) {
            $seen = [];
            foreach ($tt->grid($this->baseVersion, $genIds) as $sec => $days) {
                foreach ($days as $d => $ps) {
                    foreach ($ps as $p => $c) {
                        if (! $c['l'] || ! isset($this->pIdx[$d][$p])) {
                            continue;
                        }
                        if ($c['g']) {
                            if (! isset($this->gSecs[$c['g']])) {
                                continue;   // the combined period is not made this time
                            }
                            $this->fixed[] = [$sec, $d, $p, $c['s'], null, true, true, $c['g']];
                            isset($seen[$c['g'] . "-$d-$p"]) || $gNeed[$c['g']] = ($gNeed[$c['g']] ?? 0) - 1;
                            $seen[$c['g'] . "-$d-$p"] = true;
                            continue;
                        }
                        $this->fixed[] = [$sec, $d, $p, $c['s'], $c['t'], true, true, null];
                        $c['s'] && $need[$sec][$c['s']] = ($need[$sec][$c['s']] ?? 0) - 1;
                    }
                }
            }
        }
        if ($other) {
            $others = array_values(array_diff(array_map('intval', array_column($tt->sections(), 'id')), $genIds));
            foreach ($others ? $tt->grid((int) $other, $others) : [] as $sec => $days) {
                foreach ($days as $d => $ps) {
                    foreach ($ps as $p => $c) {
                        if (($c['t'] || $c['g']) && isset($this->pIdx[$d][$p])) {
                            $this->fixed[] = [$sec, $d, $p, $c['s'], $c['g'] ? null : $c['t'], true, false, $c['g'] && isset($this->gTs[$c['g']]) ? $c['g'] : null];
                        }
                    }
                }
            }
        }

        // lessons: periods a week, teacher from Configuration, otherwise one who can teach it
        $plan = [];
        foreach ($this->sections as $sec => $info) {
            foreach ($secSubs[$sec] ?? [] as $sub) {
                if (isset($replaced[$sec][$sub])) {
                    continue;   // taught in a combined period
                }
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
        foreach ($this->gSecs as $gid => $secs) {
            foreach ($this->gTs[$gid] as $t) {
                $load[$t] = ($load[$t] ?? 0) + max(0, $this->groups[$gid]['periods'] + ($gNeed[$gid] ?? 0));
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
                $this->units[] = [$sec, $sub, $t ? (int) $t : null, null];
            }
        }
        foreach ($this->gSecs as $gid => $secs) {
            $g = $this->groups[$gid];
            for ($i = 0, $n = $g['periods'] + ($gNeed[$gid] ?? 0); $i < $n; $i++) {
                $this->units[] = [$secs[0], $g['subject_id'] ?: -$gid, null, $gid];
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
        $gSeen = [];
        foreach ($this->fixed as [$sec, $d, $p, $sub, $t, $locked, $own, $g]) {
            $k = $d . '-' . $p;
            $this->fixedAt[$sec][$k] = [$g ? -$g : $sub, $t];
            $this->cell[$sec][$k]    = -1;
            $busy = $g ? (isset($gSeen[$g . '@' . $k]) ? [] : ($this->gTs[$g] ?? [])) : ($t ? [$t] : []);
            $g && $gSeen[$g . '@' . $k] = true;
            foreach ($busy as $bt) {
                $this->tBusy[$bt][$k] = $sec;
                $this->tDay[$bt][$d]  = ($this->tDay[$bt][$d] ?? 0) + 1;
            }
            $key = $g ? ($sub ?: -$g) : $sub;
            if ($key) {
                $this->sd[$sec][$key][$d] = ($this->sd[$sec][$key][$d] ?? 0) + 1;
                if (! $g && $this->opt['prac'] && ($this->subType[$sub] ?? '') === 'practical') {
                    $this->prac[$k] = $sec;
                }
            }
        }
    }

    /** Can unit $u go to day $d period $p? */
    protected function can(int $u, int $d, int $p): bool
    {
        [, $sub, , $g] = $this->units[$u];
        $k = $d . '-' . $p;
        if (! isset($this->pIdx[$d][$p])) {
            return false;
        }
        foreach ($this->secsOf($u) as $sec) {
            if (isset($this->cell[$sec][$k]) || isset($this->blocks['class'][$this->sections[$sec]['class']][$d][$p])) {
                return false;
            }
            if (($this->sd[$sec][$sub][$d] ?? 0) >= $this->opt['same'] + ($this->relax ? 1 : 0)) {
                return false;
            }
        }
        foreach ($g ? $this->gSubs[$g] : [$sub] as $bs) {
            if (isset($this->blocks['subject'][$bs][$d][$p])) {
                return false;
            }
        }
        if (! $g && $this->opt['prac'] && ($this->subType[$sub] ?? '') === 'practical' && isset($this->prac[$k]) && $this->prac[$k] !== $this->units[$u][0]) {
            return false;
        }
        foreach ($this->tsOf($u) as $t) {
            if (isset($this->tBusy[$t][$k]) || isset($this->blocks['teacher'][$t][$d][$p])) {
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
        [$sec0, $sub, , $g] = $this->units[$u];
        $k = $d . '-' . $p;
        foreach ($this->secsOf($u) as $sec) {
            $this->cell[$sec][$k]     = $u;
            $this->sd[$sec][$sub][$d] = ($this->sd[$sec][$sub][$d] ?? 0) + 1;
        }
        $this->at[$u] = $k;
        foreach ($this->tsOf($u) as $t) {
            $this->tBusy[$t][$k] = $sec0;
            $this->tDay[$t][$d]  = ($this->tDay[$t][$d] ?? 0) + 1;
        }
        if (! $g && $this->opt['prac'] && ($this->subType[$sub] ?? '') === 'practical') {
            $this->prac[$k] = $sec0;
        }
    }

    protected function take(int $u): array
    {
        [$sec0, $sub, , $g] = $this->units[$u];
        $k = $this->at[$u];
        [$d, $p] = array_map('intval', explode('-', $k));
        foreach ($this->secsOf($u) as $sec) {
            unset($this->cell[$sec][$k]);
            $this->sd[$sec][$sub][$d]--;
        }
        unset($this->at[$u]);
        foreach ($this->tsOf($u) as $t) {
            unset($this->tBusy[$t][$k]);
            $this->tDay[$t][$d]--;
        }
        if (! $g && ($this->prac[$k] ?? null) === $sec0 && ($this->subType[$sub] ?? '') === 'practical') {
            unset($this->prac[$k]);
        }

        return [$d, $p];
    }

    /** Lower is better */
    protected function cost(int $u, int $d, int $p): float
    {
        [$sec, $sub] = $this->units[$u];
        $type = $sub > 0 ? ($this->subType[$sub] ?? 'scholastic') : 'scholastic';
        $i    = $this->pIdx[$d][$p];
        $last = count($this->pbd[$d]) - 1;
        $c    = 40 * ($this->sd[$sec][$sub][$d] ?? 0);   // spread over the week
        if (($this->sd[$sec][$sub][$d] ?? 0) > 0) {        // same subject twice a day: together for practicals, apart otherwise
            $ps  = $this->pbd[$d];
            $adj = ($i > 0 && ($this->cellSub($sec, $d, $ps[$i - 1]) === $sub)) || ($i < $last && ($this->cellSub($sec, $d, $ps[$i + 1]) === $sub));
            $c  += $type === 'practical' ? ($adj ? -25 : 10) : ($adj ? 15 : 0);
        }
        $ps = $this->pbd[$d];
        foreach ($this->tsOf($u) as $t) {
            $c += 3 * ($this->tDay[$t][$d] ?? 0);              // balance the teacher's week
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

    /** No free period for $u: try moving the lessons in its way (its sections' periods, its teachers' lessons elsewhere) */
    protected function repair(int $u): bool
    {
        $secs  = $this->secsOf($u);
        $ts    = $this->tsOf($u);
        $slots = [];
        foreach ($this->days as $d) {
            foreach ($this->pbd[$d] as $p) {
                $slots[] = [$d, $p];
            }
        }
        shuffle($slots);
        $tries = 0;
        $max   = $this->units[$u][3] ? 4 : 2;
        foreach ($slots as [$d, $p]) {
            $k  = $d . '-' . $p;
            $in = [];
            foreach ($secs as $s) {
                $in[] = $this->cell[$s][$k] ?? null;
            }
            foreach ($ts as $t) {
                $tSec = $this->tBusy[$t][$k] ?? null;
                $in[] = $tSec !== null ? ($this->cell[$tSec][$k] ?? null) : null;
            }
            $blockers = array_values(array_unique(array_filter($in, static fn ($x) => $x !== null)));
            if (! $blockers || count($blockers) > $max || in_array(-1, $blockers, true) || array_filter($blockers, fn ($b) => $this->isCtP1($b, $d, $p))) {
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

        // 1. combined periods first: they need the same free period in several sections and teachers
        $done = [];
        $gUnits = array_keys(array_filter($this->units, static fn ($x) => (bool) $x[3]));
        shuffle($gUnits);
        foreach ($gUnits as $u) {
            if ($b = $this->best($u)) {
                $this->put($u, $b[0], $b[1]);
                $done[$u] = true;
            }
        }

        // 2. class teacher in Period 1 of their own section, a different subject each day where possible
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

        // 3. everything else, hardest first
        $order = [];
        $tLoad = [];
        foreach ($this->units as $i => $x) {
            foreach ($this->tsOf($i) as $t) {
                $tLoad[$t] = ($tLoad[$t] ?? 0) + 1;
            }
        }
        foreach ($this->units as $i => [$sec, $sub, $t, $g]) {
            if (isset($ctDone[$i]) || isset($done[$i])) {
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
            $prac    = $g ? -1 : ($this->opt['prac'] && ($this->subType[$sub] ?? '') === 'practical' ? 0 : 1);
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
        // 4. second chance for what is left, now that the rest has settled
        foreach ($unplaced as $j => $u) {
            if (($b = $this->best($u)) || $this->repair($u)) {
                $b && $this->put($u, $b[0], $b[1]);
                unset($unplaced[$j]);
            }
        }
        // 5. last resort: bend only the "a day" / "in a row" limits (never clashes or availability) and say so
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

    /** Name of a lesson for messages */
    protected function unitName(int $u): string
    {
        [$sec, $sub, , $g] = $this->units[$u];

        return $g ? $this->groups[$g]['name'] : $this->sections[$sec]['label'] . ' ' . ($this->tt->subjects()[$sub]['name'] ?? '');
    }

    protected function result(array $unplaced, int $ctDone): array
    {
        $cells = [];
        foreach ($this->fixed as [$sec, $d, $p, $sub, $t, $locked, $own, $g]) {
            $cells[] = [$sec, $d, $p, $sub, $t, $locked && $own ? 1 : 0, $g];
        }
        foreach ($this->at as $u => $k) {
            [$d, $p] = array_map('intval', explode('-', $k));
            [$sec, $sub, $t, $g] = $this->units[$u];
            foreach ($this->secsOf($u) as $s) {
                $cells[] = [$s, $d, $p, $sub > 0 ? $sub : null, $g ? null : $t, 0, $g];
            }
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
            [$sec, $sub, $t, $g] = $this->units[$u];
            $key = $g ? 'g' . $g : $sec . '-' . $sub;
            $miss[$key] = ($miss[$key] ?? ['sec' => $sec, 'sub' => $sub > 0 ? $sub : null, 't' => $t, 'g' => $g, 'name' => $this->unitName($u), 'n' => 0]);
            $miss[$key]['n']++;
        }
        $bent = array_map(fn ($u) => $this->unitName($u) . ' (' . Timetable::SHORT[(int) explode('-', $this->at[$u])[0]] . ' P' . explode('-', $this->at[$u])[1] . ')', $this->bent);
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
