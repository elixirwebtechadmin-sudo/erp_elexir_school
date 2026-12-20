<?php

namespace App\Controllers\School;

use App\Libraries\Timetable;

/**
 * Staff leave and substitutes: mark a teacher on leave (whole day or some periods, one day or a range),
 * see the periods that need cover from the timetable in use, and give each one to a free teacher
 * (suggested: same subject first, then who already teaches the class, then the lightest day).
 */
class TimetableSubs extends BaseSchool
{
    protected function tt(): Timetable
    {
        return new Timetable($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0));
    }

    protected function date(?string $d): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && strtotime($d) ? $d : date('Y-m-d');
    }

    /** Leaves on a date: teacher => [row, periods (null = whole day)] */
    protected function leaves(int $school, string $date): array
    {
        $out = [];
        foreach ($this->db->query('SELECT l.*, u.name FROM tt_leaves l JOIN users u ON u.id = l.user_id WHERE l.school_id = ? AND l.date = ? ORDER BY u.name', [$school, $date])->getResultArray() as $r) {
            $r['plist'] = $r['periods'] ? array_map('intval', explode(',', $r['periods'])) : null;
            $out[(int) $r['user_id']] = $r;
        }

        return $out;
    }

    protected static function away(array $leaves, int $t, int $p): bool
    {
        return isset($leaves[$t]) && ($leaves[$t]['plist'] === null || in_array($p, $leaves[$t]['plist'], true));
    }

    /** Everything for a date: periods needing cover, with ranked suggestions */
    protected function plan(Timetable $tt, string $date): array
    {
        $applied = $tt->applied();
        $day     = (int) date('N', strtotime($date));
        $leaves  = $this->leaves($tt->school, $date);
        $subs    = $tt->subsOn($date);
        $out     = ['applied' => $applied, 'day' => $day, 'leaves' => $leaves, 'need' => [], 'subs' => $subs];
        if (! $applied || ! in_array($day, $tt->settings()['days'], true)) {
            return $out;
        }
        $grid   = $tt->grid((int) $applied['id']);
        $busy   = [];   // teacher => period => section (timetable)
        $teach  = [];   // teacher => subject => true ; teacher => section => true
        $load   = [];   // teacher => periods today (timetable + substitutions)
        $groups = $tt->groups();
        $gSeen  = [];
        foreach ($grid as $sec => $days) {
            foreach ($days as $d => $ps) {
                foreach ($ps as $p => $c) {
                    if ($c['g'] && isset($groups[$c['g']])) {   // combined period: each option teacher is busy in their option's room
                        if (isset($gSeen[$c['g'] . "@$d-$p"])) {
                            continue;
                        }
                        $gSeen[$c['g'] . "@$d-$p"] = true;
                        $g = $groups[$c['g']];
                        foreach ($g['opts'] as $i => $o) {
                            if (! ($t = $o['teacher_id'])) {
                                continue;
                            }
                            ($o['subject_id'] ?: $c['s']) && $teach[$t]['sub'][$o['subject_id'] ?: $c['s']] = true;
                            foreach ($g['secs'] as $gs) {
                                $teach[$t]['sec'][$gs] = true;
                            }
                            if ($d === $day) {
                                $busy[$t][$p] = Timetable::optionSection($g, $i);
                                $load[$t]     = ($load[$t] ?? 0) + 1;
                            }
                        }
                        continue;
                    }
                    if (! $c['t']) {
                        continue;
                    }
                    $c['s'] && $teach[$c['t']]['sub'][$c['s']] = true;
                    $teach[$c['t']]['sec'][$sec] = true;
                    if ($d === $day) {
                        $busy[$c['t']][$p] = $sec;
                        $load[$c['t']]     = ($load[$c['t']] ?? 0) + 1;
                    }
                }
            }
        }
        $subBusy = [];   // teacher => period => section (substitutions today)
        foreach ($subs as $sec => $ps) {
            foreach ($ps as $p => $r) {
                if ($r['sub_id']) {
                    $subBusy[(int) $r['sub_id']][$p] = $sec;
                    $load[(int) $r['sub_id']] = ($load[(int) $r['sub_id']] ?? 0) + 1;
                }
            }
        }
        $week = array_column($this->db->query('SELECT sub_id, COUNT(*) n FROM tt_subs WHERE school_id = ? AND date BETWEEN ? AND ? AND sub_id IS NOT NULL GROUP BY sub_id',
            [$tt->school, date('Y-m-d', strtotime($date . ' -6 days')), $date])->getResultArray(), 'n', 'sub_id');
        $ts     = $tt->teacherSettings();
        $blocks = $tt->blocks()['teacher'];
        $times  = $tt->periodTimes()[$day] ?? [];
        $labels = array_column($tt->sections(), 'label', 'id');
        // what needs cover: ordinary periods of absent teachers, and the options of combined periods whose teacher is absent
        $todo   = [];
        $gSeen  = [];
        foreach ($grid as $sec => $days) {
            foreach ($days[$day] ?? [] as $p => $c) {
                if ($c['g'] && isset($groups[$c['g']])) {
                    if (isset($gSeen[$c['g'] . '@' . $p])) {
                        continue;
                    }
                    $gSeen[$c['g'] . '@' . $p] = true;
                    $g = $groups[$c['g']];
                    foreach ($g['opts'] as $i => $o) {
                        if ($o['teacher_id'] && self::away($leaves, $o['teacher_id'], $p) && ($rs = Timetable::optionSection($g, $i))) {
                            $todo[] = [$rs, $p, ['s' => $o['subject_id'] ?: $c['s'], 't' => $o['teacher_id']], $o['name'] . ' (' . $g['short'] . ', ' . implode('+', array_map(static fn ($x) => $labels[$x] ?? '?', $g['secs'])) . ')'];
                        }
                    }
                    continue;
                }
                if ($c['t'] && self::away($leaves, $c['t'], $p)) {
                    $todo[] = [$sec, $p, $c, null];
                }
            }
        }
        foreach ($todo as [$sec, $p, $c, $what]) {
            $cands = [];
            foreach ($tt->teachers() as $t => $info) {
                if ($t === $c['t'] || self::away($leaves, $t, $p) || isset($busy[$t][$p]) || (isset($subBusy[$t][$p]) && $subBusy[$t][$p] !== $sec) || isset($blocks[$t][$day][$p])) {
                    continue;
                }
                $l     = $load[$t] ?? 0;
                $score = (isset($teach[$t]['sub'][$c['s']]) ? 30 : 0) + (isset($teach[$t]['sec'][$sec]) ? 15 : 0) - $l * 4 - (int) ($week[$t] ?? 0) * 2 - ($l >= ($ts[$t]['max_day'] ?? 6) ? 50 : 0);
                $why   = array_filter([isset($teach[$t]['sub'][$c['s']]) ? 'teaches this subject' : null, isset($teach[$t]['sec'][$sec]) ? 'teaches this class' : null, $l . ' period' . ($l === 1 ? '' : 's') . ' today', ($week[$t] ?? 0) ? $week[$t] . ' cover(s) this week' : null, $l >= ($ts[$t]['max_day'] ?? 6) ? 'already at their daily limit' : null]);
                $cands[] = ['id' => $t, 'name' => $info['name'], 'score' => $score, 'why' => implode(', ', $why)];
            }
            usort($cands, static fn ($a, $b) => $b['score'] <=> $a['score'] ?: strcmp($a['name'], $b['name']));
            $out['need'][] = ['sec' => $sec, 'label' => ($labels[$sec] ?? '?') . ($what ? ' · ' . $what : ''), 'p' => $p, 'time' => $times[$p] ?? null, 'sub' => $c['s'], 'absent' => $c['t'], 'cands' => $cands, 'cur' => $subs[$sec][$p] ?? null];
        }
        usort($out['need'], static fn ($a, $b) => [$a['p'], $a['label']] <=> [$b['p'], $b['label']]);

        return $out;
    }

    public function index(string $slug)
    {
        $tt   = $this->tt();
        $tt->seedSlots();
        $date = $this->date($this->request->getGet('date'));
        $plan = $this->plan($tt, $date);
        $recent = $this->db->query('SELECT l.date, l.periods, l.reason, u.name, (SELECT COUNT(*) FROM tt_subs s WHERE s.school_id = l.school_id AND s.date = l.date AND s.absent_id = l.user_id) covered
            FROM tt_leaves l JOIN users u ON u.id = l.user_id WHERE l.school_id = ? AND l.date BETWEEN ? AND ? ORDER BY l.date DESC, u.name LIMIT 60',
            [$tt->school, date('Y-m-d', strtotime($date . ' -14 days')), date('Y-m-d', strtotime($date . ' +30 days'))])->getResultArray();

        return $this->render('tt_subs', ['title' => 'Leave & Substitutes', 'page' => 'tt-subs', 'date' => $date, 'plan' => $plan, 'teachers' => $tt->teachers(), 'subjects' => $tt->subjects(),
            'periods' => $tt->periodsByDay()[(int) date('N', strtotime($date))] ?? [], 'working' => $tt->settings()['days'], 'recent' => $recent]);
    }

    public function saveLeave(string $slug)
    {
        $tt   = $this->tt();
        $p    = $this->request->getPost();
        $uid  = (int) ($p['user_id'] ?? 0);
        $from = $this->date($p['from'] ?? null);
        $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['to'] ?? '')) ? $p['to'] : $from;
        if (! isset($tt->teachers()[$uid])) {
            return $this->json(['error' => 'Choose the teacher.']);
        }
        if ($to < $from || (strtotime($to) - strtotime($from)) / 86400 > 60) {
            return $this->json(['error' => 'Choose dates from – to (up to 60 days).']);
        }
        $periods = array_values(array_unique(array_filter(array_map('intval', (array) ($p['periods'] ?? [])), static fn ($x) => $x >= 1 && $x <= 20)));
        sort($periods);
        $reason = mb_substr(trim(strip_tags((string) ($p['reason'] ?? ''))), 0, 150) ?: null;
        $days   = $tt->settings()['days'];
        $n      = 0;
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            if (! in_array((int) date('N', strtotime($d)), $days, true)) {
                continue;
            }
            $this->db->query('REPLACE INTO tt_leaves (school_id, user_id, date, periods, reason, created_by) VALUES (?, ?, ?, ?, ?, ?)', [$tt->school, $uid, $d, $periods ? implode(',', $periods) : null, $reason, (int) $this->me['id']]);
            $n++;
        }
        if (! $n) {
            return $this->json(['error' => 'No working day in those dates.']);
        }
        $name = $tt->teachers()[$uid]['name'];

        return $this->json(['message' => $name . ' on leave ' . ($n === 1 ? date('d M', strtotime($from)) : $n . ' working days from ' . date('d M', strtotime($from))) . ($periods ? ' (periods ' . implode(', ', $periods) . ')' : ' (whole day)') . '. Give their periods to substitutes below.']);
    }

    public function deleteLeave(string $slug, int $id)
    {
        $tt = $this->tt();
        $l  = $this->db->table('tt_leaves')->where(['id' => $id, 'school_id' => $tt->school])->get()->getRowArray();
        if (! $l) {
            return $this->json(['error' => 'Leave not found.']);
        }
        $this->db->transStart();
        $this->db->table('tt_subs')->where(['school_id' => $tt->school, 'date' => $l['date'], 'absent_id' => $l['user_id']])->delete();
        $this->db->table('tt_leaves')->where('id', $id)->delete();
        $this->db->transComplete();

        return $this->json(['message' => 'Leave removed; their substitutes for that day are cancelled.']);
    }

    /** Give one period to a substitute (sub = 0: no substitute, e.g. class combined or free) */
    public function assign(string $slug)
    {
        $tt   = $this->tt();
        $p    = $this->request->getPost();
        $date = $this->date($p['date'] ?? null);
        $sec  = (int) ($p['section'] ?? 0);
        $per  = (int) ($p['period'] ?? 0);
        $sub  = (int) ($p['sub'] ?? 0);
        $plan = $this->plan($tt, $date);
        $need = array_values(array_filter($plan['need'], static fn ($n) => $n['sec'] === $sec && $n['p'] === $per))[0] ?? null;
        if (! $need) {
            return $this->json(['error' => 'That period does not need cover (the teacher is not on leave).']);
        }
        if ($sub && ! in_array($sub, array_column($need['cands'], 'id'), true)) {
            return $this->json(['error' => 'That teacher is not free then.']);
        }
        $note = mb_substr(trim(strip_tags((string) ($p['note'] ?? ''))), 0, 150) ?: null;
        $this->db->query('REPLACE INTO tt_subs (school_id, date, section_id, period_no, subject_id, absent_id, sub_id, note, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$tt->school, $date, $sec, $per, $need['sub'], $need['absent'], $sub ?: null, $note, (int) $this->me['id']]);

        return $this->json(['message' => $need['label'] . ' P' . $per . ': ' . ($sub ? $tt->teachers()[$sub]['name'] . ' will take it.' : 'no substitute' . ($note ? ' (' . $note . ')' : '') . '.')]);
    }

    /** Fill every uncovered period with the best free teacher, without giving anyone two at once */
    public function auto(string $slug)
    {
        $tt   = $this->tt();
        $date = $this->date($this->request->getPost('date'));
        $plan = $this->plan($tt, $date);
        $taken = [];
        foreach ($plan['subs'] as $sec => $ps) {
            foreach ($ps as $p => $r) {
                $r['sub_id'] && $taken[(int) $r['sub_id']][$p] = true;
            }
        }
        $n = 0;
        $left = 0;
        foreach ($plan['need'] as $x) {
            if ($x['cur']) {
                continue;
            }
            $pick = null;
            foreach ($x['cands'] as $c) {
                if (empty($taken[$c['id']][$x['p']]) && ! str_contains($c['why'], 'daily limit')) {
                    $pick = $c['id'];
                    break;
                }
            }
            if (! $pick) {
                $left++;
                continue;
            }
            $taken[$pick][$x['p']] = true;
            $this->db->query('REPLACE INTO tt_subs (school_id, date, section_id, period_no, subject_id, absent_id, sub_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$tt->school, $date, $x['sec'], $x['p'], $x['sub'], $x['absent'], $pick, (int) $this->me['id']]);
            $n++;
        }

        return $this->json(['message' => $n ? $n . ' period' . ($n === 1 ? '' : 's') . ' given to substitutes.' . ($left ? ' ' . $left . ' still need someone (no free teacher).' : '') : ($left ? 'No free teacher for the ' . $left . ' period(s) left.' : 'Every period is already covered.')]);
    }
}
