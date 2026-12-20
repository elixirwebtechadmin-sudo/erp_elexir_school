<?php

namespace App\Controllers\Family;

use App\Libraries\Timetable as TT;

/** The child's class timetable (the one the school applied), today first, with today's substitute teachers */
class Timetable extends BaseFamily
{
    public function index(string $slug)
    {
        $e  = $this->enrollment;
        $tt = $e ? new TT($this->db, (int) $this->school['id'], (int) $e['session_id']) : null;
        $v  = $tt?->applied();
        $data = ['title' => 'Timetable', 'page' => 'timetable', 'v' => $v];
        if ($v) {
            $sec   = (int) $e['section_id'];
            $days  = $tt->settings()['days'];
            $today = (int) date('N');
            $grid  = $tt->grid((int) $v['id'], [$sec])[$sec] ?? [];
            // combined periods (e.g. Science PCM / PCB): show the child's own option, its teacher and where to sit
            $groups = $tt->groups();
            $mine   = $tt->choices([(int) $e['id']])[(int) $e['id']] ?? [];
            $labels = array_column($tt->sections(), 'label', 'id');
            $subSec = [];   // day => period => section whose substitute record applies (the option's room)
            foreach ($grid as $d => &$ps) {
                foreach ($ps as $p => &$c) {
                    if (! $c['g'] || ! isset($groups[$c['g']])) {
                        continue;
                    }
                    $g  = $groups[$c['g']];
                    $i  = array_search($mine[$c['g']] ?? 0, array_column($g['opts'], 'id'), true);
                    if ($i === false) {
                        $c += ['name' => $g['name'], 'short' => $g['short'], 'room' => null, 'note' => 'Choice not set yet: please ask the school'];
                        continue;
                    }
                    $o   = $g['opts'][$i];
                    $rs  = TT::optionSection($g, $i);
                    $where = $o['room_section_id'] ? ((int) $o['room_section_id'] === $sec ? null : 'Go to ' . ($labels[$o['room_section_id']] ?? '') . ' classroom') : ($o['room'] ? 'In ' . $o['room'] : null);
                    $c = ['s' => $o['subject_id'] ?: $c['s'], 't' => $o['teacher_id'], 'l' => $c['l'], 'g' => $c['g'], 'name' => $o['name'] . ($o['subject_id'] && isset($tt->subjects()[$o['subject_id']]) && strcasecmp($tt->subjects()[$o['subject_id']]['name'], $o['name']) ? ' (' . $tt->subjects()[$o['subject_id']]['name'] . ')' : ''),
                        'short' => $o['name'], 'room' => $where, 'note' => $g['name']];
                    $rs && $subSec[$d][$p] = [$rs, $o['teacher_id']];
                }
                unset($c);
            }
            unset($ps);
            $subs  = [];
            foreach ([date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))] as $dt) {
                $on  = $tt->subsOn($dt);
                $dow = (int) date('N', strtotime($dt));
                foreach ($on[$sec] ?? [] as $p => $r) {
                    $subs[$dt][$p] = $r;
                }
                foreach ($subSec[$dow] ?? [] as $p => [$rs, $t]) {   // the option teacher's cover is kept under the option's room
                    $r = $on[$rs][$p] ?? null;
                    if ($r && (int) $r['absent_id'] === (int) $t) {
                        $subs[$dt][$p] = $r;
                    } elseif (isset($subs[$dt][$p]) && (int) $subs[$dt][$p]['absent_id'] !== (int) $t) {
                        unset($subs[$dt][$p]);
                    }
                }
            }
            $data += ['grid' => $grid, 'days' => $days, 'plans' => array_combine($days, array_map(static fn ($d) => $tt->dayPlan($d), $days)),
                'subjects' => $tt->subjects(), 'teachers' => array_map(static fn ($t) => $t['name'], $tt->teachers()), 'ct' => $tt->classTeachers()[$sec] ?? null,
                'today' => in_array($today, $days, true) ? $today : null, 'subs' => $subs, 'label' => $e['class_name'] . '-' . $e['section']];
        }

        return $this->render('timetable', $data);
    }
}
