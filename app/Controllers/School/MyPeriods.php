<?php

namespace App\Controllers\School;

use App\Libraries\Lessons;
use App\Libraries\Permissions;

/**
 * Class diary for teachers: their periods on a date (from the timetable, plus the ones they cover as a substitute),
 * and for each period the chapter, topics and what was done. Open to every staff member; the office (Syllabus full)
 * can look at any teacher and fill in for them.
 */
class MyPeriods extends Syllabus
{
    /** Whose periods: the chosen teacher for people with the Syllabus module, otherwise their own */
    protected function who(): int
    {
        $t = (int) $this->request->getGet('teacher');

        return $t && Permissions::levelOf('syllabus') !== null && isset($this->lib()->tt()->teachers()[$t]) ? $t : (int) $this->me['id'];
    }

    public function index(string $slug)
    {
        $l    = $this->lib();
        $mine = Permissions::levelOf('syllabus') === null;

        return $this->render('my_periods', ['title' => 'My Periods', 'page' => 'my-periods', 'date' => $this->date($this->request->getGet('date')), 'who' => $this->who(),
            'teachers' => $mine ? [] : $this->teachers($l), 'canOthers' => Permissions::levelOf('syllabus') === 'full']);
    }

    public function data(string $slug)
    {
        $l     = $this->lib();
        $who   = $this->who();
        $date  = $this->date($this->request->getGet('date'));
        $me    = (int) $this->me['id'];
        $full  = Permissions::levelOf('syllabus') === 'full';
        $rows  = array_map(static fn ($r) => $r + ['can' => $date <= date('Y-m-d') && (Lessons::canFill($r, $me) || $full)], $l->dayReport($date, [$who]));
        // periods left unfilled in the last 14 days (that this teacher takes)
        $pending = [];
        $since   = $l->since();
        for ($i = 1; $i <= 14 && $since; $i++) {
            $d = date('Y-m-d', strtotime("-$i day"));
            if ($d < $since) {
                break;
            }
            foreach ($l->dayReport($d, [$who]) as $r) {
                if (! $r['log'] && Lessons::canFill($r, $who)) {
                    $pending[] = ['date' => $d, 'p' => $r['p'], 'label' => $r['label'], 'subject' => $r['subject'], 'key' => $r['key']];
                }
            }
        }

        return $this->json(['date' => $date, 'today' => date('Y-m-d'), 'holiday' => $l->holiday($date), 'who' => $who, 'rows' => $rows, 'pending' => $pending]);
    }

    /** One period: what the teacher needs to fill it (chapters, topics already covered, the saved entry) */
    public function form(string $slug)
    {
        $l    = $this->lib();
        $date = $this->date($this->request->getGet('date'));
        $row  = $this->find($l, $date, (string) $this->request->getGet('key'));
        if (! $row) {
            return $this->json(['error' => 'This period is not in the timetable for that day.']);
        }
        $chs = $row['subject_id'] ? $l->chapters($row['class_id'], $row['subject_id']) : [];
        $cov = $row['subject_id'] ? $l->coverage($row['secs'], $row['subject_id']) : ['topics' => [], 'chapters' => [], 'done' => []];
        foreach ($chs as &$c) {
            $c['done'] = ! empty($cov['done'][$c['id']]);
            $c['last'] = $cov['chapters'][$c['id']]['last'] ?? null;
            foreach ($c['topics'] as &$t) {
                $t['first'] = $cov['topics'][$t['id']]['first'] ?? null;
                $t['n']     = $cov['topics'][$t['id']]['n'] ?? 0;
            }
            unset($t);
        }
        unset($c);

        return $this->json(['row' => $row, 'chapters' => $chs, 'log' => $l->logs($date, $date)[$date . '|' . $row['key']] ?? null,
            'can' => $date <= date('Y-m-d') && (Lessons::canFill($row, (int) $this->me['id']) || $this->officeCan($row)), 'future' => $date > date('Y-m-d')]);
    }

    protected function find(Lessons $l, string $date, string $key): ?array
    {
        foreach ($l->dayReport($date) as $r) {
            if ($r['key'] === $key) {
                return $r;
            }
        }

        return null;
    }

    protected function officeCan(array $row): bool
    {
        return Permissions::levelOf('syllabus') === 'full' && (Permissions::$sections === null || array_intersect($row['secs'], Permissions::$sections));
    }

    public function save(string $slug)
    {
        $l    = $this->lib();
        $p    = $this->request->getPost();
        $date = $this->date($p['date'] ?? null);
        $row  = $this->find($l, $date, (string) ($p['key'] ?? ''));
        if (! $row) {
            return $this->json(['error' => 'This period is not in the timetable for that day.']);
        }
        if ($date > date('Y-m-d')) {
            return $this->json(['error' => 'You can fill a period on the day or after it, not before.']);
        }
        $me = (int) $this->me['id'];
        if (! Lessons::canFill($row, $me) && ! $this->officeCan($row)) {
            return $this->json(['error' => $row['on_leave'] && $row['tt_teacher'] === $me ? 'You were on leave for this period.' : 'Only the teacher taking this period can fill it.']);
        }
        $chapter = (int) ($p['chapter_id'] ?? 0);
        $ch      = null;
        if ($chapter) {
            $ch = $this->db->table('syllabus_chapters')->where(['id' => $chapter, 'school_id' => $this->school['id'], 'class_id' => $row['class_id'], 'subject_id' => (int) $row['subject_id']])->get()->getRowArray();
            if (! $ch) {
                return $this->json(['error' => 'That chapter is not in this class\'s ' . $row['subject'] . ' syllabus.']);
            }
        }
        $topics = array_values(array_unique(array_filter(array_map('intval', (array) ($p['topics'] ?? [])))));
        if ($topics) {
            if (! $ch) {
                return $this->json(['error' => 'Choose the chapter first.']);
            }
            $ok = array_map('intval', array_column($this->db->table('syllabus_topics')->select('id')->where('chapter_id', $chapter)->whereIn('id', $topics)->get()->getResultArray(), 'id'));
            $topics = array_values(array_intersect($topics, $ok));
        }
        $desc = trim((string) ($p['description'] ?? ''));
        $hw   = trim((string) ($p['homework'] ?? ''));
        if (! $ch && $desc === '') {
            return $this->json(['error' => 'Choose the chapter or write what was done in the period.']);
        }
        $data = ['school_id' => $this->school['id'], 'session_id' => $l->session, 'date' => $date, 'period_no' => $row['p'], 'section_id' => $row['sec'], 'subject_id' => $row['subject_id'],
            'group_id' => $row['group_id'], 'option_id' => $row['option_id'], 'teacher_id' => $row['teacher'], 'timetable_teacher_id' => $row['tt_teacher'], 'is_sub' => $row['is_sub'] ? 1 : 0,
            'chapter_id' => $ch ? $chapter : null, 'description' => mb_substr($desc, 0, 5000) ?: null, 'homework' => mb_substr($hw, 0, 1000) ?: null, 'submitted_by' => $me];
        $this->db->transStart();
        $old = $this->db->table('lesson_logs')->select('id')->where(['school_id' => $this->school['id'], 'date' => $date, 'section_id' => $row['sec'], 'period_no' => $row['p']])->get()->getRow();
        if ($old) {
            $id = (int) $old->id;
            $this->db->table('lesson_logs')->where('id', $id)->update($data);
            $this->db->table('lesson_log_sections')->where('log_id', $id)->delete();
            $this->db->table('lesson_log_topics')->where('log_id', $id)->delete();
        } else {
            $this->db->table('lesson_logs')->insert($data);
            $id = (int) $this->db->insertID();
        }
        foreach ($row['secs'] as $s) {
            $this->db->table('lesson_log_sections')->insert(['log_id' => $id, 'section_id' => $s]);
        }
        foreach ($topics as $t) {
            $this->db->table('lesson_log_topics')->insert(['log_id' => $id, 'topic_id' => $t]);
        }
        // chapter finished in this class (or not any more)
        $this->db->table('syllabus_done')->where('log_id', $id)->delete();
        if ($ch && ($p['chapter_done'] ?? '') === '1') {
            foreach ($row['secs'] as $s) {
                $this->db->query('INSERT IGNORE INTO syllabus_done (section_id, chapter_id, done_on, log_id, done_by) VALUES (?, ?, ?, ?, ?)', [$s, $chapter, $date, $id, $me]);
            }
        }
        $this->db->transComplete();

        return $this->json(['ok' => true, 'id' => $id, 'message' => 'Period ' . $row['p'] . ' filled: ' . $row['label'] . ' · ' . ($row['subject'] ?: 'period') . ' · ' . date('d-m-Y', strtotime($date)) . ($ch ? ' · ' . $ch['name'] : '')]);
    }

    public function delete(string $slug)
    {
        $l    = $this->lib();
        $date = $this->date($this->request->getPost('date'));
        $row  = $this->find($l, $date, (string) $this->request->getPost('key'));
        $log  = $row ? $this->db->table('lesson_logs')->where(['school_id' => $this->school['id'], 'date' => $date, 'section_id' => $row['sec'], 'period_no' => $row['p']])->get()->getRowArray() : null;
        if (! $log) {
            return $this->json(['error' => 'Nothing saved for this period.']);
        }
        $me = (int) $this->me['id'];
        if ((int) $log['submitted_by'] !== $me && ! Lessons::canFill($row, $me) && ! $this->officeCan($row)) {
            return $this->json(['error' => 'Only the teacher taking this period can clear it.']);
        }
        $this->db->table('lesson_logs')->where('id', $log['id'])->delete();

        return $this->json(['ok' => true, 'message' => 'Period ' . $row['p'] . ' entry cleared: ' . $row['label'] . ' · ' . date('d-m-Y', strtotime($date))]);
    }

    /* ---------------------------------------------------------------- my calendar */

    public function myCalendar(string $slug)
    {
        return $this->render('lesson_calendar', ['title' => 'My Lesson Calendar', 'page' => 'my-periods', 'classes' => [], 'teachers' => [], 'subjects' => [], 'mine' => true, 'who' => $this->who(),
            'month' => preg_match('/^\d{4}-\d{2}$/', (string) $this->request->getGet('month')) ? $this->request->getGet('month') : date('Y-m')]);
    }

    public function myCalendarData(string $slug)
    {
        $m = preg_match('/^\d{4}-\d{2}$/', (string) $this->request->getGet('month')) ? $this->request->getGet('month') : date('Y-m');
        $s = Permissions::$sections;
        Permissions::$sections = null;   // a teacher sees all of their own periods
        $out = $this->month($m, ['class' => 0, 'section' => 0, 'subject' => 0, 'teacher' => $this->who()]);
        Permissions::$sections = $s;

        return $this->json($out);
    }

    public function myDay(string $slug)
    {
        $l    = $this->lib();
        $date = $this->date($this->request->getGet('date'));

        return $this->json(['date' => $date, 'holiday' => $l->holiday($date), 'rows' => $l->dayReport($date, [$this->who()]), 'today' => date('Y-m-d')]);
    }
}
