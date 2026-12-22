<?php

namespace App\Controllers\School;

use App\Libraries\Lessons;
use App\Libraries\Permissions;

/** Syllabus setup (chapters → topics), progress (completed / pending), daily lesson report and lesson calendar */
class Syllabus extends BaseSchool
{
    protected function lib(): Lessons
    {
        return new Lessons($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0));
    }

    protected function date(?string $d): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && strtotime($d) ? $d : date('Y-m-d');
    }

    /** Classes this user may work with (with their sections) */
    protected function classes(Lessons $l): array
    {
        $out = [];
        foreach ($l->tt()->classes() as $c) {
            $c['sections'] = array_values(array_filter($c['sections'], static fn ($s) => Permissions::sectionAllowed((int) $s['id'])));
            $c['sections'] && $out[] = ['id' => $c['id'], 'name' => $c['name'], 'sections' => array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name'], 'label' => $s['label']], $c['sections'])];
        }

        return $out;
    }

    protected function teachers(Lessons $l): array
    {
        return array_values(array_map(static fn ($t) => ['id' => (int) $t['id'], 'name' => $t['name'], 'designation' => $t['designation']], $l->tt()->teachers()));
    }

    protected function classOk(int $classId): bool
    {
        return $classId && $this->db->table('classes')->where(['id' => $classId, 'school_id' => $this->school['id']])->countAllResults() > 0;
    }

    protected function subjectOk(int $subjectId): bool
    {
        return $subjectId && $this->db->table('subjects')->where(['id' => $subjectId, 'school_id' => $this->school['id']])->countAllResults() > 0;
    }

    protected function chapterRow(int $id): ?array
    {
        return $this->db->table('syllabus_chapters')->where(['id' => $id, 'school_id' => $this->school['id']])->get()->getRowArray();
    }

    /* ================================================================ setup */

    public function index(string $slug)
    {
        $l        = $this->lib();
        $sessions = $this->db->query('SELECT a.id, a.label FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? ORDER BY a.start_year DESC', [$this->school['id']])->getResultArray();

        return $this->render('syllabus_setup', ['title' => 'Syllabus Setup', 'page' => 'syl-setup', 'classes' => $this->classes($l), 'sessions' => $sessions,
            'subjects' => array_values(array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name']], $l->tt()->subjects())),
            'canEdit' => Permissions::levelOf('syllabus') === 'full', 'seps' => Lessons::SEPARATORS, 'cls' => (int) $this->request->getGet('class'), 'sub' => (int) $this->request->getGet('subject')]);
    }

    /** Subjects of a class with how many chapters / topics each has */
    public function subjects(string $slug)
    {
        $l   = $this->lib();
        $cid = (int) $this->request->getGet('class');
        $cnt = [];
        foreach ($this->db->query('SELECT c.subject_id, COUNT(DISTINCT c.id) ch, COUNT(t.id) tp FROM syllabus_chapters c LEFT JOIN syllabus_topics t ON t.chapter_id = c.id WHERE c.school_id = ? AND c.session_id = ? AND c.class_id = ? GROUP BY c.subject_id',
            [$this->school['id'], $l->session, $cid])->getResultArray() as $r) {
            $cnt[(int) $r['subject_id']] = ['chapters' => (int) $r['ch'], 'topics' => (int) $r['tp']];
        }

        return $this->json(['subjects' => array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name']] + ($cnt[(int) $s['id']] ?? ['chapters' => 0, 'topics' => 0]), $l->classSubjects($cid))]);
    }

    public function data(string $slug)
    {
        $l    = $this->lib();
        $cid  = (int) $this->request->getGet('class');
        $sid  = (int) $this->request->getGet('subject');
        $chs  = $l->chapters($cid, $sid);
        $used = [];
        if ($chs) {
            foreach ($this->db->query('SELECT chapter_id, COUNT(*) n FROM lesson_logs WHERE chapter_id IN (' . implode(',', array_column($chs, 'id')) . ') GROUP BY chapter_id')->getResultArray() as $r) {
                $used[(int) $r['chapter_id']] = (int) $r['n'];
            }
        }

        return $this->json(['chapters' => array_map(static fn ($c) => $c + ['taught' => $used[$c['id']] ?? 0], $chs)]);
    }

    /** Add / change one chapter with its topics */
    public function save(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $name = trim(preg_replace('/\s+/', ' ', (string) ($p['name'] ?? '')));
        $l    = $this->lib();
        $row  = $id ? $this->chapterRow($id) : null;
        if ($id && ! $row) {
            return $this->json(['error' => 'Chapter not found.']);
        }
        $cid = $row ? (int) $row['class_id'] : (int) ($p['class'] ?? 0);
        $sid = $row ? (int) $row['subject_id'] : (int) ($p['subject'] ?? 0);
        if (! $this->classOk($cid) || ! $this->subjectOk($sid)) {
            return $this->json(['error' => 'Choose the class and subject.']);
        }
        if ($name === '') {
            return $this->json(['error' => 'Enter the chapter name.']);
        }
        $topics = Lessons::splitTopics((string) ($p['topics'] ?? ''), (string) ($p['sep'] ?? 'auto'), (string) ($p['custom'] ?? ''));
        $target = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['target_date'] ?? '')) ? $p['target_date'] : null;
        $this->db->transStart();
        if ($row) {
            $this->db->table('syllabus_chapters')->where('id', $id)->update(['name' => mb_substr($name, 0, 200), 'target_date' => $target]);
        } else {
            $sort = (int) ($this->db->query('SELECT COALESCE(MAX(sort), -1) + 1 n FROM syllabus_chapters WHERE school_id = ? AND session_id = ? AND class_id = ? AND subject_id = ?', [$this->school['id'], $l->session, $cid, $sid])->getRow()->n ?? 0);
            $this->db->table('syllabus_chapters')->insert(['school_id' => $this->school['id'], 'session_id' => $l->session, 'class_id' => $cid, 'subject_id' => $sid, 'sort' => $sort,
                'name' => mb_substr($name, 0, 200), 'target_date' => $target, 'created_by' => $this->me['id']]);
            $id = (int) $this->db->insertID();
        }
        $r = $l->saveTopics($id, $topics);
        $this->db->transComplete();

        return $this->json(['ok' => true, 'id' => $id, 'message' => ($row ? 'Chapter updated' : 'Chapter added') . ': ' . $name . ' (' . count($topics) . ' topic' . (count($topics) === 1 ? '' : 's') . ($r['removed'] ? ', ' . $r['removed'] . ' removed' : '') . ')']);
    }

    /** Many chapters at once: one per line "Chapter: topic, topic" */
    public function bulk(string $slug)
    {
        $p   = $this->request->getPost();
        $cid = (int) ($p['class'] ?? 0);
        $sid = (int) ($p['subject'] ?? 0);
        if (! $this->classOk($cid) || ! $this->subjectOk($sid)) {
            return $this->json(['error' => 'Choose the class and subject.']);
        }
        $list = Lessons::splitBulk((string) ($p['text'] ?? ''), (string) ($p['sep'] ?? 'auto'), (string) ($p['custom'] ?? ''));
        if (! $list) {
            return $this->json(['error' => 'Nothing to add. Write one chapter per line, e.g. "Fractions: Like fractions, Unlike fractions".']);
        }
        if (count($list) > 200) {
            return $this->json(['error' => 'At most 200 chapters at a time.']);
        }
        $l    = $this->lib();
        $sort = (int) ($this->db->query('SELECT COALESCE(MAX(sort), -1) + 1 n FROM syllabus_chapters WHERE school_id = ? AND session_id = ? AND class_id = ? AND subject_id = ?', [$this->school['id'], $l->session, $cid, $sid])->getRow()->n ?? 0);
        $nt   = 0;
        $this->db->transStart();
        foreach ($list as $i => $c) {
            $this->db->table('syllabus_chapters')->insert(['school_id' => $this->school['id'], 'session_id' => $l->session, 'class_id' => $cid, 'subject_id' => $sid, 'sort' => $sort + $i, 'name' => $c['name'], 'created_by' => $this->me['id']]);
            $l->saveTopics((int) $this->db->insertID(), $c['topics']);
            $nt += count($c['topics']);
        }
        $this->db->transComplete();

        return $this->json(['ok' => true, 'message' => count($list) . ' chapter(s) with ' . $nt . ' topic(s) added']);
    }

    public function delete(string $slug)
    {
        $row = $this->chapterRow((int) $this->request->getPost('id'));
        if (! $row) {
            return $this->json(['error' => 'Chapter not found.']);
        }
        $this->db->table('syllabus_chapters')->where('id', $row['id'])->delete();

        return $this->json(['ok' => true, 'message' => 'Chapter deleted: ' . $row['name']]);
    }

    public function move(string $slug)
    {
        $row = $this->chapterRow((int) $this->request->getPost('id'));
        if (! $row) {
            return $this->json(['error' => 'Chapter not found.']);
        }
        $ids = array_map('intval', array_column($this->db->table('syllabus_chapters')->select('id')->where(['school_id' => $row['school_id'], 'session_id' => $row['session_id'], 'class_id' => $row['class_id'], 'subject_id' => $row['subject_id']])
            ->orderBy('sort, id')->get()->getResultArray(), 'id'));
        $i  = array_search((int) $row['id'], $ids, true);
        $j  = $this->request->getPost('dir') === 'up' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < count($ids)) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $k => $cid) {
                $this->db->table('syllabus_chapters')->where('id', $cid)->update(['sort' => $k]);
            }
        }

        return $this->json(['ok' => true]);
    }

    /** Copy chapters + topics from another class / subject / session into this class + subject */
    public function copy(string $slug)
    {
        $p   = $this->request->getPost();
        $cid = (int) ($p['class'] ?? 0);
        $sid = (int) ($p['subject'] ?? 0);
        $fc  = (int) ($p['from_class'] ?? 0);
        $fs  = (int) ($p['from_subject'] ?? 0);
        $fse = (int) ($p['from_session'] ?? 0);
        if (! $this->classOk($cid) || ! $this->subjectOk($sid) || ! $this->classOk($fc) || ! $this->subjectOk($fs)) {
            return $this->json(['error' => 'Choose where to copy from.']);
        }
        if (! $this->db->table('school_sessions')->where(['school_id' => $this->school['id'], 'session_id' => $fse])->countAllResults()) {
            return $this->json(['error' => 'Choose the session.']);
        }
        $l = $this->lib();
        if ($fse === $l->session && $fc === $cid && $fs === $sid) {
            return $this->json(['error' => 'That is this same syllabus.']);
        }
        $src = $l->chapters($fc, $fs, $fse);
        if (! $src) {
            return $this->json(['error' => 'No chapters there to copy.']);
        }
        $sort = (int) ($this->db->query('SELECT COALESCE(MAX(sort), -1) + 1 n FROM syllabus_chapters WHERE school_id = ? AND session_id = ? AND class_id = ? AND subject_id = ?', [$this->school['id'], $l->session, $cid, $sid])->getRow()->n ?? 0);
        $this->db->transStart();
        foreach ($src as $i => $c) {
            $this->db->table('syllabus_chapters')->insert(['school_id' => $this->school['id'], 'session_id' => $l->session, 'class_id' => $cid, 'subject_id' => $sid, 'sort' => $sort + $i, 'name' => $c['name'], 'created_by' => $this->me['id']]);
            $l->saveTopics((int) $this->db->insertID(), array_column($c['topics'], 'name'));
        }
        $this->db->transComplete();

        return $this->json(['ok' => true, 'message' => count($src) . ' chapter(s) copied']);
    }

    /* ============================================================= progress */

    public function progress(string $slug)
    {
        $l = $this->lib();

        return $this->render('syllabus_progress', ['title' => 'Syllabus Progress', 'page' => 'syl-progress', 'classes' => $this->classes($l), 'canEdit' => Permissions::levelOf('syllabus') === 'full',
            'sec' => (int) $this->request->getGet('section'), 'sub' => (int) $this->request->getGet('subject')]);
    }

    public function overview(string $slug)
    {
        return $this->json($this->lib()->overview(Permissions::$sections));
    }

    /** One section: every subject (or one) with its chapters and status */
    public function progressData(string $slug)
    {
        $l   = $this->lib();
        $sec = (int) $this->request->getGet('section');
        $s   = array_column($l->tt()->sections(), null, 'id')[$sec] ?? null;
        if (! $s || ! Permissions::sectionAllowed($sec)) {
            return $this->json(['error' => 'Choose a class and section.']);
        }
        $only = (int) $this->request->getGet('subject');
        $out  = [];
        foreach ($l->classSubjects((int) $s['class_id']) as $sub) {
            if ($only && (int) $sub['id'] !== $only) {
                continue;
            }
            $out[] = ['id' => (int) $sub['id'], 'name' => $sub['name']] + $l->progress($sec, (int) $s['class_id'], (int) $sub['id']);
        }

        return $this->json(['section' => ['id' => $sec, 'label' => $s['label'], 'class_id' => (int) $s['class_id']], 'subjects' => $out]);
    }

    /** Office: mark a chapter finished / not finished for a section */
    public function mark(string $slug)
    {
        $sec = (int) $this->request->getPost('section');
        $row = $this->chapterRow((int) $this->request->getPost('chapter'));
        $s   = array_column($this->lib()->tt()->sections(), null, 'id')[$sec] ?? null;
        if (! $row || ! $s || (int) $s['class_id'] !== (int) $row['class_id'] || ! Permissions::sectionAllowed($sec)) {
            return $this->json(['error' => 'Chapter not found for this class.']);
        }
        if ($this->request->getPost('done') === '1') {
            $on = $this->date($this->request->getPost('date'));
            $this->db->query('INSERT INTO syllabus_done (section_id, chapter_id, done_on, done_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE done_on = VALUES(done_on), done_by = VALUES(done_by)', [$sec, $row['id'], $on, $this->me['id']]);
            $msg = 'Chapter marked finished: ' . $row['name'] . ' · ' . $s['label'];
        } else {
            $this->db->table('syllabus_done')->where(['section_id' => $sec, 'chapter_id' => $row['id']])->delete();
            $msg = 'Chapter marked not finished: ' . $row['name'] . ' · ' . $s['label'];
        }

        return $this->json(['ok' => true, 'message' => $msg]);
    }

    /* =========================================================== daily report */

    public function daily(string $slug)
    {
        $l = $this->lib();

        return $this->render('lesson_daily', ['title' => 'Daily Lesson Report', 'page' => 'syl-daily', 'classes' => $this->classes($l), 'teachers' => $this->teachers($l),
            'subjects' => array_values(array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name']], $l->tt()->subjects())),
            'date' => $this->date($this->request->getGet('date')), 'canEdit' => Permissions::levelOf('syllabus') === 'full', 'mine' => false]);
    }

    /** Filter a day's rows by class / section / subject / teacher and the user's sections */
    protected function filterRows(array $rows, array $f): array
    {
        return array_values(array_filter($rows, static function ($r) use ($f) {
            if (Permissions::$sections !== null && ! array_intersect($r['secs'], Permissions::$sections)) {
                return false;
            }
            if ($f['section'] && ! in_array($f['section'], $r['secs'], true)) {
                return false;
            }
            if ($f['class'] && $r['class_id'] !== $f['class']) {
                return false;
            }
            if ($f['subject'] && $r['subject_id'] !== $f['subject']) {
                return false;
            }

            return ! $f['teacher'] || $r['teacher'] === $f['teacher'] || $r['tt_teacher'] === $f['teacher'];
        }));
    }

    protected function filters(): array
    {
        $g = $this->request->getGet();

        return ['class' => (int) ($g['class'] ?? 0), 'section' => (int) ($g['section'] ?? 0), 'subject' => (int) ($g['subject'] ?? 0), 'teacher' => (int) ($g['teacher'] ?? 0)];
    }

    public function dailyData(string $slug)
    {
        $l    = $this->lib();
        $date = $this->date($this->request->getGet('date'));
        $rows = $this->filterRows($l->dayReport($date), $this->filters());

        return $this->json(['date' => $date, 'holiday' => $l->holiday($date), 'rows' => $rows, 'today' => date('Y-m-d')]);
    }

    /* ============================================================== calendar */

    public function calendar(string $slug)
    {
        $l = $this->lib();

        return $this->render('lesson_calendar', ['title' => 'Lesson Calendar', 'page' => 'syl-calendar', 'classes' => $this->classes($l), 'teachers' => $this->teachers($l),
            'subjects' => array_values(array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name']], $l->tt()->subjects())), 'mine' => false,
            'month' => preg_match('/^\d{4}-\d{2}$/', (string) $this->request->getGet('month')) ? $this->request->getGet('month') : date('Y-m')]);
    }

    /** day => {expected, filled, holiday} for a month */
    protected function month(string $month, array $f): array
    {
        $l     = $this->lib();
        $first = $month . '-01';
        $last  = date('Y-m-t', strtotime($first));
        $logs  = $l->logs($first, $last);
        $days  = [];
        $hol   = [];
        foreach ($this->db->query('SELECT title, from_date, to_date FROM school_events WHERE school_id = ? AND type = "Holiday" AND from_date <= ? AND to_date >= ?', [$this->school['id'], $last, $first])->getResultArray() as $h) {
            for ($d = max($first, $h['from_date']); $d <= min($last, $h['to_date']); $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                $hol[$d] ??= $h['title'];
            }
        }
        for ($d = $first; $d <= $last; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $rows   = isset($hol[$d]) ? [] : $this->filterRows($l->periods($d), $f);
            $filled = 0;
            $subs   = 0;
            foreach ($rows as $r) {
                isset($logs[$d . '|' . $r['key']]) && $filled++;
                $r['is_sub'] && $subs++;
            }
            $days[] = ['date' => $d, 'expected' => count($rows), 'filled' => $filled, 'subs' => $subs, 'holiday' => $hol[$d] ?? null];
        }

        return ['month' => $month, 'days' => $days, 'today' => date('Y-m-d'), 'since' => $l->since()];
    }

    public function calendarData(string $slug)
    {
        $m = preg_match('/^\d{4}-\d{2}$/', (string) $this->request->getGet('month')) ? $this->request->getGet('month') : date('Y-m');

        return $this->json($this->month($m, $this->filters()));
    }
}
