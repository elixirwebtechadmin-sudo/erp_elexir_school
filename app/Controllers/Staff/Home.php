<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Libraries\SchoolService;
use App\Libraries\Timetable;

/** Teacher page: today's periods, cover duties, the week's timetable and leave days (read only) */
class Home extends BaseController
{
    public function index(string $slug)
    {
        helper(['sa', 'url']);
        $db     = db_connect();
        $me     = session('school_user');
        $school = $db->table('schools')->where('id', $me['school_id'])->get()->getRowArray();
        $ses    = (new SchoolService($db))->currentSession((int) $school['id']);
        $tt     = new Timetable($db, (int) $school['id'], (int) ($ses['id'] ?? 0));
        $v      = $tt->applied();
        $uid    = (int) $me['id'];
        $data   = ['school' => $school, 'me' => $me, 'v' => $v, 'base' => site_url('s/' . $school['slug']),
            'panel' => $perm = (new \App\Libraries\Permissions($db))->forUser((int) $school['id'], (int) $me['id'])];   // given office-panel modules
        $data['marks'] = isset($perm['marks_entry']) || isset($perm['marks_all']);
        $data['approve'] = ($perm['leave_approve'] ?? null) === 'full'
            ? $db->table('staff_leaves')->where(['school_id' => $school['id'], 'status' => 'pending', 'user_id !=' => $uid])->countAllResults() : null;   // leave applications waiting for this approver
        $days   = $tt->settings()['days'];
        $week   = [];
        if ($v) {
            $groups = $tt->groups();
            $labels = array_column($tt->sections(), 'label', 'id');
            foreach ($tt->grid((int) $v['id']) as $sec => $ds) {
                foreach ($ds as $d => $ps) {
                    foreach ($ps as $p => $c) {
                        if ($c['g'] && isset($groups[$c['g']])) {   // combined period: my option, students of all its sections
                            $g = $groups[$c['g']];
                            foreach ($g['opts'] as $i => $o) {
                                if ((int) $o['teacher_id'] === $uid && ! isset($week[$d][$p])) {
                                    $week[$d][$p] = ['sec' => Timetable::optionSection($g, $i), 'sub' => $o['subject_id'] ?: $c['s'], 'opt' => $o['name'],
                                        'with' => implode(' + ', array_map(static fn ($x) => $labels[$x] ?? '?', $g['secs'])), 'room' => $tt->roomLabel($o)];
                                }
                            }
                        } elseif ((int) $c['t'] === $uid) {
                            $week[$d][$p] = ['sec' => $sec, 'sub' => $c['s']];
                        }
                    }
                }
            }
        }
        $from   = date('Y-m-d');
        $to     = date('Y-m-d', strtotime('+7 days'));
        $covers = $db->query('SELECT s.date, s.period_no, s.section_id, s.subject_id, s.note, u.name absent FROM tt_subs s LEFT JOIN users u ON u.id = s.absent_id
            WHERE s.school_id = ? AND s.sub_id = ? AND s.date BETWEEN ? AND ? ORDER BY s.date, s.period_no', [$school['id'], $uid, $from, $to])->getResultArray();
        $leaves = $db->query('SELECT date, periods, reason FROM tt_leaves WHERE school_id = ? AND user_id = ? AND date BETWEEN ? AND ? ORDER BY date', [$school['id'], $uid, $from, date('Y-m-d', strtotime('+30 days'))])->getResultArray();
        // my periods today that someone else covers (I am on leave)
        $mine = array_column($db->query('SELECT s.period_no, u.name FROM tt_subs s LEFT JOIN users u ON u.id = s.sub_id WHERE s.school_id = ? AND s.absent_id = ? AND s.date = ?', [$school['id'], $uid, $from])->getResultArray(), 'name', 'period_no');

        // class diary: today's periods to fill, and the last 14 days left unfilled
        $diary = ['today' => 0, 'filled' => 0, 'late' => 0];
        if ($v) {
            $ls = new \App\Libraries\Lessons($db, (int) $school['id'], (int) ($ses['id'] ?? 0));
            $lg = $ls->logs(date('Y-m-d', strtotime('-14 days')), $from, [$uid]);
            foreach ($ls->teacherPeriods($from, $uid) as $r) {
                if (\App\Libraries\Lessons::canFill($r, $uid)) {
                    $diary['today']++;
                    isset($lg[$from . '|' . $r['key']]) && $diary['filled']++;
                }
            }
            $since = $ls->since();
            for ($i = 1; $i <= 14 && $since; $i++) {
                $d = date('Y-m-d', strtotime("-$i day"));
                if ($d < $since) {
                    break;
                }
                foreach ($ls->teacherPeriods($d, $uid) as $r) {
                    \App\Libraries\Lessons::canFill($r, $uid) && ! isset($lg[$d . '|' . $r['key']]) && $diary['late']++;
                }
            }
        }
        $data['diary'] = $diary;
        // my leave: balance of paid types, applications waiting, next approved leave
        $pay  = new \App\Libraries\Payroll($db, (int) $school['id'], (int) ($ses['id'] ?? 0));
        $pay->seed();
        $bal  = $pay->leaveBalances([$uid])[$uid] ?? [];
        $next = $db->query('SELECT l.from_date, t.code FROM staff_leaves l JOIN leave_types t ON t.id = l.type_id WHERE l.school_id = ? AND l.user_id = ? AND l.status = "approved" AND l.from_date > ? ORDER BY l.from_date LIMIT 1', [$school['id'], $uid, date('Y-m-d')])->getRow();
        $data['lv'] = ['bal' => array_values(array_filter(array_map(static fn ($t) => $t['paid'] && isset($bal[$t['id']]) ? [$t['code'], (float) $bal[$t['id']]['balance']] : null, $pay->leaveTypes()))),
            'pending' => $db->table('staff_leaves')->where(['school_id' => $school['id'], 'user_id' => $uid, 'status' => 'pending'])->countAllResults(),
            'next' => $next ? $next->code . ' ' . date('d M', strtotime($next->from_date)) : null];
        $data['teaching'] = ($db->table('staff_profiles')->select('staff_category')->where('user_id', $uid)->get()->getRow()->staff_category ?? 'Teaching') !== 'Non-Teaching';
        $data['att']   = \App\Controllers\Staff\Attend::today($db, (int) $school['id'], $uid, new \App\Libraries\Payroll($db, (int) $school['id'], (int) ($ses['id'] ?? 0)));

        return view('school/staff/home', $data + ['days' => $days, 'week' => $week, 'plans' => array_combine($days, array_map(static fn ($d) => $tt->dayPlan($d), $days)), 'today' => (int) date('N'),
            'labels' => array_column($tt->sections(), 'label', 'id'), 'subjects' => $tt->subjects(), 'covers' => $covers, 'leaves' => $leaves, 'coveredMine' => $mine,
            'ctOf' => array_keys(array_filter($tt->classTeachers(), static fn ($u) => (int) $u === $uid)), 'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00']);
    }
}
