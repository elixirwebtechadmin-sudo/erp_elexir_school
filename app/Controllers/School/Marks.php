<?php

namespace App\Controllers\School;

use App\Libraries\Permissions;
use App\Libraries\ReportCards;

/** Marks entry: one exam, one section – students × subjects; AB / ML / EX; max marks; CSV out and in; consolidated export */
class Marks extends BaseSchool
{
    protected function rc(): ReportCards
    {
        return new ReportCards($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0));
    }

    /** Sees only the classes / subjects they teach (not admin, not "all subjects", not "unlock") */
    protected function teachOnly(): bool
    {
        return Permissions::$current !== null && ! isset(Permissions::$current['marks_all']) && ! isset(Permissions::$current['marks_unlock']);
    }

    /** May enter marks of every subject (admin or "Marks Entry (all subjects)") */
    protected function editAll(): bool
    {
        return Permissions::$current === null || isset(Permissions::$current['marks_all']);
    }

    /** May unlock final-submitted marks (admin or "Unlock submitted marks") */
    protected function canUnlock(): bool
    {
        return Permissions::$current === null || isset(Permissions::$current['marks_unlock']);
    }

    /** Subject ids the user teaches in a section */
    protected function mySubjects(int $sectionId): array
    {
        return array_map('intval', array_column($this->db->table('subject_teachers')->select('subject_id')->where(['school_id' => $this->school['id'], 'session_id' => (int) ($this->session['id'] ?? 0), 'section_id' => $sectionId, 'user_id' => $this->me['id']])->get()->getResultArray(), 'subject_id'));
    }

    /** Subjects whose marks the user may type in a section */
    protected function editableSubjects(int $sectionId, array $subs): array
    {
        if ($this->editAll()) {
            return $subs;
        }
        $mine = $this->mySubjects($sectionId);

        return array_values(array_filter($subs, static fn ($s) => in_array($s['id'], $mine, true)));
    }

    /** @param bool $classTeacher only sections where the user is the class teacher (co-scholastic & remarks) */
    protected function sections(bool $classTeacher = false): array
    {
        $ses  = (int) ($this->session['id'] ?? 0);
        $mine = '';
        $args = [$ses, $this->school['id']];
        if ($this->teachOnly()) {
            $mine = ' AND sec.id IN (SELECT section_id FROM ' . ($classTeacher ? 'class_teachers' : 'subject_teachers') . ' WHERE session_id = ? AND user_id = ?)';
            array_push($args, $ses, (int) $this->me['id']);
        }

        return $this->db->query('SELECT sec.id, sec.class_id, CONCAT(c.name, "-", sec.name) label FROM sections sec JOIN classes c ON c.id = sec.class_id
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1 WHERE c.school_id = ?' . Permissions::scopeSql('sec.id') . $mine . ' ORDER BY c.sort_order, c.id, sec.name',
            $args)->getResultArray();
    }

    protected function mayOpen(int $sectionId, bool $classTeacher = false): bool
    {
        return $sectionId && Permissions::sectionAllowed($sectionId) && (! $this->teachOnly() || in_array($sectionId, array_map('intval', array_column($this->sections($classTeacher), 'id')), true));
    }

    /** Subjects this user may see for a section: all unless they only see what they teach */
    protected function allowedSubjects(int $sectionId, array $subs): array
    {
        return $this->teachOnly() ? $this->editableSubjects($sectionId, $subs) : $subs;
    }

    protected function ctx(): array
    {
        $rc   = $this->rc();
        $exam = $rc->exams()[(int) $this->request->getGetPost('exam')] ?? null;
        $sid  = (int) $this->request->getGetPost('section');
        $sec  = $this->mayOpen($sid) ? $rc->section($sid) : null;

        return [$rc, $exam, $sec];
    }

    public function index(string $slug)
    {
        return $this->render('marks_entry', ['title' => 'Marks Entry', 'page' => 'marks-entry', 'exams' => array_values($this->rc()->exams()), 'sections' => $this->sections(),
            'exam' => (int) $this->request->getGet('exam'), 'section' => (int) $this->request->getGet('section')]);
    }

    public function data(string $slug)
    {
        [$rc, $exam, $sec] = $this->ctx();
        if (! $exam || ! $sec) {
            return $this->json(['error' => 'Choose the exam and class.']);
        }
        [$subs] = $rc->subjects((int) $sec['id']);
        $subs   = $this->allowedSubjects((int) $sec['id'], $subs);
        $max    = $rc->maxMap([$exam['id']], (int) $sec['class_id']);
        $st     = $rc->students((int) $sec['id']);
        $mk     = $rc->marks([$exam['id']], array_map(static fn ($s) => (int) $s['id'], $st));

        $tch = [];
        foreach ($this->db->query('SELECT st.subject_id, u.name FROM subject_teachers st JOIN users u ON u.id = st.user_id WHERE st.section_id = ? AND st.session_id = ?', [$sec['id'], $this->session['id'] ?? 0])->getResultArray() as $t) {
            $tch[(int) $t['subject_id']] = $t['name'];
        }
        $edit = array_flip(array_column($this->editableSubjects((int) $sec['id'], $subs), 'id'));
        $sub  = $rc->submissions([$exam['id']], (int) $sec['id'], true);
        $subs = array_map(static fn ($s) => $s + ['teacher' => $tch[$s['id']] ?? null, 'editable' => isset($edit[$s['id']]), 'submitted' => $sub[$exam['id']][$s['id']] ?? null], $subs);
        return $this->json(['exam' => $exam, 'section' => $sec, 'canUnlock' => $this->canUnlock(), 'subjects' => array_map(static fn ($s) => $s + ['max' => $rc->maxOf($max, $exam['id'], $s['id'])], $subs),
            'students' => array_map(static fn ($s) => ['id' => (int) $s['id'], 'roll' => $s['roll_no'], 'name' => $s['name'], 'admission_no' => $s['admission_no'], 'marks' => (object) ($mk[(int) $s['id']][$exam['id']] ?? [])], $st)]);
    }

    /** Save the grid: marks[enrollment][subject] = number | AB | ML | EX | '' ; max[subject] */
    public function save(string $slug)
    {
        [$rc, $exam, $sec] = $this->ctx();
        if (! $exam || ! $sec) {
            return $this->json(['error' => 'Choose the exam and class.']);
        }
        if ($exam['locked']) {
            return $this->json(['error' => $exam['name'] . ' marks are locked. Unlock them in Report Card Setup to change.']);
        }
        [$subs] = $rc->subjects((int) $sec['id']);
        $ok     = array_column($this->editableSubjects((int) $sec['id'], $subs), null, 'id');
        $done   = $rc->submissions([$exam['id']], (int) $sec['id'])[$exam['id']] ?? [];
        $locked = [];
        foreach (array_keys($done) as $sid) {
            isset($ok[$sid]) && $locked[] = $ok[$sid]['name'];
            unset($ok[$sid]);   // final-submitted: no changes until unlocked
        }
        $enr    = array_flip(array_map(static fn ($s) => (int) $s['id'], $rc->students((int) $sec['id'])));
        $max    = $rc->maxMap([$exam['id']], (int) $sec['class_id']);
        $this->db->transStart();
        foreach ((array) $this->request->getPost('max') as $sid => $v) {
            $sid = (int) $sid;
            if (isset($ok[$sid]) && is_numeric($v) && (float) $v > 0 && (float) $v <= 1000) {
                $this->db->query('INSERT INTO exam_marks_setup (exam_id, class_id, subject_id, max_marks) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks)', [$exam['id'], $sec['class_id'], $sid, round((float) $v, 2)]);
                $max[$exam['id']][$sid] = round((float) $v, 2);
            }
        }
        $data = (array) json_decode((string) $this->request->getPost('marks'), true);
        $n    = 0;
        $bad  = [];
        foreach ($data as $e => $row) {
            $e = (int) $e;
            if (! isset($enr[$e])) {
                continue;
            }
            foreach ((array) $row as $sid => $v) {
                $sid = (int) $sid;
                if (! isset($ok[$sid])) {
                    continue;
                }
                $v  = strtoupper(trim((string) $v));
                $mx = $rc->maxOf($max, $exam['id'], $sid);
                if ($v === '') {
                    $this->db->table('exam_results')->where(['enrollment_id' => $e, 'exam_id' => $exam['id'], 'subject_id' => $sid])->delete();
                    $n++;
                    continue;
                }
                if (in_array($v, ['AB', 'ML', 'EX'], true)) {
                    [$m, $st] = [null, $v];
                } elseif (is_numeric($v) && (float) $v >= 0 && (float) $v <= $mx) {
                    [$m, $st] = [round((float) $v, 2), 'P'];
                } else {
                    $bad[] = $ok[$sid]['name'] . ': “' . $v . '”';
                    continue;
                }
                $g = $m !== null && $mx > 0 ? ($rc->grade($m * 100 / $mx)['grade'] ?? null) : null;
                $this->db->query('INSERT INTO exam_results (enrollment_id, exam_id, subject_id, marks_obtained, max_marks, grade, status, entered_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), max_marks = VALUES(max_marks), grade = VALUES(grade), status = VALUES(status), entered_by = VALUES(entered_by)',
                    [$e, $exam['id'], $sid, $m, $mx, $g, $st, $this->me['id']]);
                $n++;
            }
        }
        $this->db->transComplete();
        if ($locked && $n === 0 && ! $bad) {
            return $this->json(['error' => 'Final submitted – cannot change: ' . implode(', ', $locked) . '. Ask for it to be unlocked.']);
        }
        if ($bad) {
            return $this->json(['ok' => true, 'warn' => 'Not saved (more than max marks or not a number): ' . implode(', ', array_slice($bad, 0, 8)) . (count($bad) > 8 ? ' …' : ''), 'message' => $n . ' mark(s) saved']);
        }

        return $this->json(['ok' => true, 'message' => $exam['name'] . ' · ' . $sec['label'] . ': ' . $n . ' mark(s) saved']);
    }

    /* ------------------------------------------------------------ final submit */

    /** Final submit of one or more subjects: every student must have marks or AB / ML / EX */
    public function submit(string $slug)
    {
        [$rc, $exam, $sec] = $this->ctx();
        if (! $exam || ! $sec) {
            return $this->json(['error' => 'Choose the exam and class.']);
        }
        [$subs] = $rc->subjects((int) $sec['id']);
        $ok     = array_column($this->editableSubjects((int) $sec['id'], $subs), null, 'id');
        $want   = array_values(array_filter(array_map('intval', (array) $this->request->getPost('subjects')), static fn ($i) => isset($ok[$i])));
        if (! $want) {
            return $this->json(['error' => 'You can final submit only the subjects you teach.']);
        }
        $done = $rc->submissions([$exam['id']], (int) $sec['id'])[$exam['id']] ?? [];
        $enr  = array_map(static fn ($s) => (int) $s['id'], $rc->students((int) $sec['id']));
        $have = [];
        if ($enr) {
            foreach ($this->db->query('SELECT subject_id, COUNT(*) n FROM exam_results WHERE exam_id = ? AND enrollment_id IN (' . implode(',', $enr) . ') GROUP BY subject_id', [$exam['id']])->getResultArray() as $r) {
                $have[(int) $r['subject_id']] = (int) $r['n'];
            }
        }
        $short = $sent = [];
        $this->db->transStart();
        foreach ($want as $sid) {
            if (isset($done[$sid])) {
                continue;
            }
            if (($have[$sid] ?? 0) < count($enr)) {
                $short[] = $ok[$sid]['name'] . ' (' . (count($enr) - ($have[$sid] ?? 0)) . ' blank)';
                continue;
            }
            $this->db->table('marks_submissions')->insert(['exam_id' => $exam['id'], 'section_id' => $sec['id'], 'subject_id' => $sid, 'submitted_by' => $this->me['id']]);
            $this->db->table('marks_submit_log')->insert(['exam_id' => $exam['id'], 'section_id' => $sec['id'], 'subject_id' => $sid, 'action' => 'submit', 'by_user' => $this->me['id']]);
            $sent[] = $ok[$sid]['name'];
        }
        $this->db->transComplete();
        if (! $sent) {
            return $this->json(['error' => $short ? 'Enter marks (or AB / ML / EX) for every student first: ' . implode(', ', $short) : 'Already final submitted.']);
        }

        return $this->json(['ok' => true, 'message' => $exam['name'] . ' · ' . $sec['label'] . ': final submitted ' . implode(', ', $sent), 'warn' => $short ? 'Not submitted – marks missing: ' . implode(', ', $short) : null]);
    }

    /** Unlock a final-submitted subject so its teacher can change marks again */
    public function unlock(string $slug)
    {
        if (! $this->canUnlock()) {
            return $this->json(['error' => 'Only staff allowed to unlock submitted marks can do this.']);
        }
        [$rc, $exam, $sec] = $this->ctx();
        $sid    = (int) $this->request->getPost('subject');
        $reason = mb_substr(trim((string) $this->request->getPost('reason')), 0, 255);
        if (! $exam || ! $sec || ! $sid) {
            return $this->json(['error' => 'Choose the exam, class and subject.']);
        }
        if (mb_strlen($reason) < 3) {
            return $this->json(['error' => 'Write why the marks are being unlocked.']);
        }
        if ($exam['locked']) {
            return $this->json(['error' => $exam['name'] . ' is locked for all classes. Unlock it in Report Card Setup first.']);
        }
        $w = ['exam_id' => $exam['id'], 'section_id' => $sec['id'], 'subject_id' => $sid];
        if (! $this->db->table('marks_submissions')->where($w)->countAllResults()) {
            return $this->json(['error' => 'These marks are not final submitted.']);
        }
        $this->db->table('marks_submissions')->where($w)->delete();
        $this->db->table('marks_submit_log')->insert($w + ['action' => 'unlock', 'note' => $reason, 'by_user' => $this->me['id']]);
        $name = $this->db->table('subjects')->select('name')->where('id', $sid)->get()->getRow()->name ?? '';

        return $this->json(['ok' => true, 'message' => $exam['name'] . ' · ' . $sec['label'] . ' · ' . $name . ' unlocked – the subject teacher can change marks again']);
    }

    /** Submit / unlock history of an exam & section */
    public function history(string $slug)
    {
        [, $exam, $sec] = $this->ctx();
        if (! $exam || ! $sec) {
            return $this->json(['rows' => []]);
        }

        return $this->json(['rows' => $this->db->query('SELECT l.action, l.note, l.created_at, s.name subject, u.name by_name FROM marks_submit_log l JOIN subjects s ON s.id = l.subject_id LEFT JOIN users u ON u.id = l.by_user
            WHERE l.exam_id = ? AND l.section_id = ? ORDER BY l.id DESC LIMIT 100', [$exam['id'], $sec['id']])->getResultArray()]);
    }

    /* ---------------------------------------------------------------- CSV */

    private function csv(string $name, array $rows)
    {
        $f = fopen('php://temp', 'w+');
        fwrite($f, "\xEF\xBB\xBF");
        foreach ($rows as $r) {
            fputcsv($f, array_map(static fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r));
        }
        rewind($f);
        $out = stream_get_contents($f);
        fclose($f);

        return $this->response->setHeader('Content-Type', 'text/csv; charset=utf-8')->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')->setBody($out);
    }

    public function export(string $slug)
    {
        [$rc, $exam, $sec] = $this->ctx();
        if (! $exam || ! $sec) {
            return redirect()->back()->with('error', 'Choose the exam and class.');
        }
        [$subs] = $rc->subjects((int) $sec['id']);
        $subs   = $this->allowedSubjects((int) $sec['id'], $subs);
        $max    = $rc->maxMap([$exam['id']], (int) $sec['class_id']);
        $st     = $rc->students((int) $sec['id']);
        $mk     = $rc->marks([$exam['id']], array_map(static fn ($s) => (int) $s['id'], $st));
        $rows   = [array_merge(['Row ID', 'Roll', 'Admission no', 'Name'], array_column($subs, 'name')), array_merge(['', '', '', 'MAX MARKS'], array_map(static fn ($s) => $rc->maxOf($max, $exam['id'], $s['id']), $subs))];
        foreach ($st as $s) {
            $line = [$s['id'], $s['roll_no'], $s['admission_no'], $s['name']];
            foreach ($subs as $sub) {
                [$m, $stt] = $mk[(int) $s['id']][$exam['id']][$sub['id']] ?? [null, null];
                $line[] = $stt === null ? '' : ($stt === 'P' ? (float) $m : $stt);
            }
            $rows[] = $line;
        }

        return $this->csv('marks-' . preg_replace('/[^A-Za-z0-9-]/', '', $exam['short']) . '-' . preg_replace('/[^A-Za-z0-9-]/', '', $sec['label']) . '.csv', $rows);
    }

    /** Import the exported sheet (subject columns by name; MAX MARKS row optional) */
    public function import(string $slug)
    {
        [$rc, $exam, $sec] = $this->ctx();
        $file = $this->request->getFile('file');
        if (! $exam || ! $sec || ! $file || ! $file->isValid() || $file->getSize() > 2 * 1024 * 1024) {
            return $this->json(['error' => 'Choose the exam, class and the CSV file.']);
        }
        [$subs] = $rc->subjects((int) $sec['id']);
        $byName = [];
        foreach ($this->allowedSubjects((int) $sec['id'], $subs) as $s) {
            $byName[mb_strtolower($s['name'])] = $s['id'];
        }
        $fh  = fopen($file->getTempName(), 'r');
        $hd  = array_map(static fn ($x) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $x)), fgetcsv($fh) ?: []);
        $map = [];
        foreach ($hd as $i => $h) {
            isset($byName[mb_strtolower($h)]) && $map[$i] = $byName[mb_strtolower($h)];
        }
        if (! $map) {
            return $this->json(['error' => 'No subject columns found. Use “Download sheet” to get the right layout.']);
        }
        $marks = $maxes = [];
        $byAdm = array_column(array_map(static fn ($s) => ['a' => mb_strtolower((string) $s['admission_no']), 'id' => (int) $s['id']], $rc->students((int) $sec['id'])), 'id', 'a');
        while (($r = fgetcsv($fh)) !== false) {
            if (strtoupper(trim((string) ($r[3] ?? ''))) === 'MAX MARKS') {
                foreach ($map as $i => $sid) {
                    $maxes[(string) $sid] = (string) ($r[$i] ?? '');
                }
                continue;
            }
            $e = (int) ($r[0] ?? 0) ?: ($byAdm[mb_strtolower(trim((string) ($r[2] ?? '')))] ?? 0);
            if (! $e) {
                continue;
            }
            foreach ($map as $i => $sid) {
                $v = trim((string) ($r[$i] ?? ''));
                $v !== '' && $marks[$e][$sid] = $v;   // a blank cell leaves the saved mark as it is
            }
        }
        fclose($fh);
        $this->request->setGlobal('post', ['exam' => (string) $exam['id'], 'section' => (string) $sec['id'], 'max' => $maxes, 'marks' => json_encode($marks)]);

        return $this->save($slug);
    }

    /** Every exam × subject for a section, in one sheet */
    public function consolidated(string $slug)
    {
        $rc  = $this->rc();
        $sid = (int) $this->request->getGet('section');
        $sec = $sid && Permissions::sectionAllowed($sid) ? $rc->section($sid) : null;
        if (! $sec) {
            return redirect()->back()->with('error', 'Choose the class.');
        }
        $ex   = array_values(array_filter($rc->exams(), fn ($x) => ! $this->request->getGet('kind') || $x['kind'] === $this->request->getGet('kind')));
        [$subs] = $rc->subjects($sid);
        $st   = $rc->students($sid);
        $mk   = $rc->marks(array_column($ex, 'id'), array_map(static fn ($s) => (int) $s['id'], $st));
        $max  = $rc->maxMap(array_column($ex, 'id'), (int) $sec['class_id']);
        $h1   = ['Roll', 'Admission no', 'Name'];
        foreach ($subs as $s) {
            foreach ($ex as $x) {
                $h1[] = $s['short'] . ' · ' . $x['short'] . ' (' . $rc->maxOf($max, $x['id'], $s['id']) . ')';
            }
        }
        $rows = [$h1];
        foreach ($st as $s) {
            $line = [$s['roll_no'], $s['admission_no'], $s['name']];
            foreach ($subs as $sub) {
                foreach ($ex as $x) {
                    [$m, $stt] = $mk[(int) $s['id']][$x['id']][$sub['id']] ?? [null, null];
                    $line[] = $stt === null ? '' : ($stt === 'P' ? (float) $m : $stt);
                }
            }
            $rows[] = $line;
        }

        return $this->csv('marks-all-' . preg_replace('/[^A-Za-z0-9-]/', '', $sec['label']) . '.csv', $rows);
    }
}
