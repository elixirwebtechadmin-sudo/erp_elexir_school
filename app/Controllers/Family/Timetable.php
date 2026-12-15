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
            $subs  = [];
            foreach ([date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))] as $d) {
                foreach ($tt->subsOn($d)[$sec] ?? [] as $p => $r) {
                    $subs[$d][$p] = $r;
                }
            }
            $data += ['grid' => $tt->grid((int) $v['id'], [$sec])[$sec] ?? [], 'days' => $days, 'plans' => array_combine($days, array_map(static fn ($d) => $tt->dayPlan($d), $days)),
                'subjects' => $tt->subjects(), 'teachers' => array_map(static fn ($t) => $t['name'], $tt->teachers()), 'ct' => $tt->classTeachers()[$sec] ?? null,
                'today' => in_array($today, $days, true) ? $today : null, 'subs' => $subs, 'label' => $e['class_name'] . '-' . $e['section']];
        }

        return $this->render('timetable', $data);
    }
}
