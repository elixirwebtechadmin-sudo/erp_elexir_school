<?php

namespace App\Controllers\School;

use App\Libraries\HallTickets;
use App\Libraries\Permissions;

/** Exams (name, classes, hall ticket settings), papers per class (subject / date / time), exam timetable, hall tickets */
class Exams extends BaseSchool
{
    private function lib(): HallTickets
    {
        return new HallTickets($this->db, (int) $this->school['id']);
    }

    private function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    private function classes(): array
    {
        return $this->db->query('SELECT DISTINCT c.id, c.name FROM classes c JOIN session_classes sc ON sc.class_id = c.id AND sc.session_id = ? AND sc.is_active = 1 WHERE c.school_id = ? ORDER BY c.sort_order, c.id', [$this->ses(), $this->school['id']])->getResultArray();
    }

    private function sections(): array
    {
        return $this->db->query('SELECT sec.id, sec.name, sec.class_id FROM sections sec JOIN classes c ON c.id = sec.class_id JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            WHERE c.school_id = ?' . Permissions::scopeSql('sec.id') . ' ORDER BY c.sort_order, sec.name', [$this->ses(), $this->school['id']])->getResultArray();
    }

    private function examArg(): ?array
    {
        $id = (int) ($this->request->getGetPost('exam') ?? 0);
        $x  = $id ? $this->lib()->exam($id) : null;

        return $x && $x['session_id'] === $this->ses() ? $x : null;
    }

    /* ================================================================ exams */

    public function index(string $slug)
    {
        return $this->render('exams_list', ['title' => 'Exams', 'page' => 'exams', 'exams' => $this->lib()->exams($this->ses()), 'classes' => $this->classes(), 'defaults' => HallTickets::DEFAULTS, 'instr' => HallTickets::INSTRUCTIONS]);
    }

    public function save(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $name = trim(preg_replace('/\s+/', ' ', (string) ($p['name'] ?? '')));
        if ($name === '') {
            return $this->json(['error' => 'Enter the exam name (e.g. Half Yearly Exam).']);
        }
        $old = $id ? $this->db->table('exams')->where(['id' => $id, 'school_id' => $this->school['id']])->get()->getRowArray() : null;
        if ($id && ! $old) {
            return $this->json(['error' => 'Exam not found.']);
        }
        if ($this->db->table('exams')->where(['school_id' => $this->school['id'], 'session_id' => $this->ses(), 'name' => $name])->where('id <>', $id)->countAllResults()) {
            return $this->json(['error' => 'There is already an exam called ' . $name . ' this session.']);
        }
        $valid = array_column($this->classes(), 'id');
        $cls   = array_values(array_intersect(array_map('intval', (array) ($p['classes'] ?? [])), array_map('intval', $valid)));
        if (! $cls) {
            return $this->json(['error' => 'Tick the classes that take this exam.']);
        }
        $d  = HallTickets::DEFAULTS;
        $st = ['title' => mb_substr(trim((string) ($p['title'] ?? '')), 0, 40) ?: $d['title'], 'photo' => ! empty($p['photo']) ? 1 : 0, 'barcode' => ! empty($p['barcode']) ? 1 : 0, 'father' => ! empty($p['father']) ? 1 : 0,
            'room' => ! empty($p['room']) ? 1 : 0, 'marks' => ! empty($p['marks']) ? 1 : 0, 'fee_hold' => ! empty($p['fee_hold']) ? 1 : 0, 'fee_min' => round(max(0, (float) ($p['fee_min'] ?? 0)), 2),
            'due_upto' => ($p['due_upto'] ?? '') === 'today' ? 'today' : 'exam', 'sign_left' => mb_substr(trim((string) ($p['sign_left'] ?? '')), 0, 40), 'sign_right' => mb_substr(trim((string) ($p['sign_right'] ?? '')), 0, 40),
            'report_note' => mb_substr(trim((string) ($p['report_note'] ?? '')), 0, 200)];
        $data = ['name' => mb_substr($name, 0, 60), 'short_name' => strtoupper(substr(preg_replace('/[^A-Za-z0-9-]/', '', (string) ($p['short_name'] ?? '')), 0, 12)) ?: null,
            'instructions' => mb_substr(trim(str_replace("\r", '', (string) ($p['instructions'] ?? ''))), 0, 3000) ?: null, 'settings' => json_encode($st), 'published' => ! empty($p['published']) ? 1 : 0];
        $this->db->transStart();
        if ($old) {
            $this->db->table('exams')->where('id', $id)->update($data);
        } else {
            $this->db->table('exams')->insert($data + ['school_id' => $this->school['id'], 'session_id' => $this->ses(), 'created_by' => $this->me['id']]);
            $id = (int) $this->db->insertID();
        }
        $this->db->table('exam_classes')->where('exam_id', $id)->delete();
        foreach ($cls as $c) {
            $this->db->table('exam_classes')->insert(['exam_id' => $id, 'class_id' => $c]);
        }
        $this->db->table('exam_schedule')->where('exam_id', $id)->whereNotIn('class_id', $cls)->delete();   // papers of classes taken off
        $this->db->transComplete();
        $this->lib()->syncDates($id);

        return $this->json(['ok' => true, 'id' => $id, 'message' => ($old ? 'Exam saved: ' : 'Exam added: ') . $name . ($data['published'] ? ' (parents can see the timetable and hall ticket)' : '')]);
    }

    public function delete(string $slug, string $id)
    {
        $x = $this->lib()->exam((int) $id);
        if (! $x) {
            return $this->json(['error' => 'Exam not found.']);
        }
        if ($x['results'] || $this->db->table('exam_results')->where('exam_id', $x['id'])->countAllResults()) {
            return $this->json(['error' => 'Marks are already entered for this exam – it can’t be deleted.']);
        }
        $this->db->table('exams')->where('id', $x['id'])->delete();

        return $this->json(['ok' => true, 'message' => 'Exam deleted: ' . $x['name']]);
    }

    /* ======================================================= papers (sub / date) */

    public function schedule(string $slug)
    {
        $x = $this->examArg();

        return $this->render('exams_schedule', ['title' => 'Assign Subject & Date', 'page' => 'exams-schedule', 'exams' => $this->lib()->exams($this->ses()), 'exam' => $x, 'cls' => (int) $this->request->getGet('class')]);
    }

    /** A class's subjects with the papers already set */
    public function scheduleData(string $slug)
    {
        $x   = $this->examArg();
        $cid = (int) $this->request->getGet('class');
        if (! $x || ! in_array($cid, array_column($x['classes'], 'id'), true)) {
            return $this->json(['error' => 'Choose the exam and class.']);
        }
        $subs = $this->db->query('SELECT DISTINCT sb.id, sb.name, sb.type FROM subjects sb JOIN section_subjects ss ON ss.subject_id = sb.id JOIN sections sec ON sec.id = ss.section_id
            WHERE ss.school_id = ? AND ss.session_id = ? AND sec.class_id = ? ORDER BY sb.sort_order, sb.name', [$this->school['id'], $this->ses(), $cid])->getResultArray();
        $have = array_column($this->lib()->schedule($x['id'], $cid)[$cid] ?? [], null, 'subject_id');
        foreach ($have as $sid => $p) {   // a paper of a subject no longer in the class stays visible
            if (! in_array($sid, array_map('intval', array_column($subs, 'id')), true)) {
                $subs[] = ['id' => $sid, 'name' => $p['subject'], 'type' => ''];
            }
        }
        $all = $this->db->table('subjects')->select('id, name')->where('school_id', $this->school['id'])->orderBy('sort_order, name')->get()->getResultArray();

        return $this->json(['subjects' => array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name'], 'paper' => $have[(int) $s['id']] ?? null], $subs), 'all' => $all]);
    }

    /** Save a class's papers (and the same dates for other classes, if asked) */
    public function saveSchedule(string $slug)
    {
        $x   = $this->examArg();
        $p   = $this->request->getPost();
        $cid = (int) ($p['class'] ?? 0);
        $ok  = array_map('intval', array_column($x['classes'] ?? [], 'id'));
        if (! $x || ! in_array($cid, $ok, true)) {
            return $this->json(['error' => 'Choose the exam and class.']);
        }
        $rows = [];
        foreach ((array) json_decode((string) ($p['papers'] ?? '[]'), true) as $r) {
            $sid = (int) ($r['subject_id'] ?? 0);
            $d   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($r['date'] ?? '')) ? $r['date'] : null;
            if (! $sid || ! $d) {
                continue;
            }
            $s = preg_match('/^\d{2}:\d{2}$/', (string) ($r['start'] ?? '')) ? $r['start'] : null;
            $e = preg_match('/^\d{2}:\d{2}$/', (string) ($r['end'] ?? '')) ? $r['end'] : null;
            if ($s && $e && $e <= $s) {
                return $this->json(['error' => 'End time must be after the start time (' . $d . ').']);
            }
            $rows[$sid] = ['subject_id' => $sid, 'date' => $d, 'start_time' => $s, 'end_time' => $e, 'max_marks' => is_numeric($r['max_marks'] ?? '') ? round((float) $r['max_marks'], 2) : null,
                'room' => mb_substr(trim((string) ($r['room'] ?? '')), 0, 40) ?: null, 'note' => mb_substr(trim((string) ($r['note'] ?? '')), 0, 120) ?: null];
        }
        // two papers of the class at the same time
        $list = array_values($rows);
        foreach ($list as $i => $a) {
            foreach (array_slice($list, $i + 1) as $b) {
                if ($a['date'] === $b['date'] && $a['start_time'] && $b['start_time'] && $a['start_time'] < ($b['end_time'] ?? '23:59') && $b['start_time'] < ($a['end_time'] ?? '23:59')) {
                    $n = array_column($this->db->table('subjects')->select('id, name')->whereIn('id', [$a['subject_id'], $b['subject_id']])->get()->getResultArray(), 'name', 'id');
                    return $this->json(['error' => ($n[$a['subject_id']] ?? '') . ' and ' . ($n[$b['subject_id']] ?? '') . ' are both on ' . date('d-m-Y', strtotime($a['date'])) . ' at the same time. Give one a different date or time.']);
                }
            }
        }
        $targets = array_values(array_unique(array_merge([$cid], array_intersect(array_map('intval', (array) ($p['copy'] ?? [])), $ok))));
        $this->db->transStart();
        foreach ($targets as $c) {
            if ($c !== $cid) {   // other classes: only their own subjects, others kept
                $theirs = array_map('intval', array_column($this->db->query('SELECT DISTINCT ss.subject_id FROM section_subjects ss JOIN sections sec ON sec.id = ss.section_id WHERE ss.school_id = ? AND ss.session_id = ? AND sec.class_id = ?', [$this->school['id'], $this->ses(), $c])->getResultArray(), 'subject_id'));
                foreach ($rows as $sid => $r) {
                    if (in_array($sid, $theirs, true)) {
                        $this->db->table('exam_schedule')->where(['exam_id' => $x['id'], 'class_id' => $c, 'subject_id' => $sid])->delete();
                        $this->db->table('exam_schedule')->insert($r + ['exam_id' => $x['id'], 'class_id' => $c]);
                    }
                }
                continue;
            }
            $this->db->table('exam_schedule')->where(['exam_id' => $x['id'], 'class_id' => $c])->delete();
            foreach ($rows as $r) {
                $this->db->table('exam_schedule')->insert($r + ['exam_id' => $x['id'], 'class_id' => $c]);
            }
        }
        $this->db->transComplete();
        $this->lib()->syncDates($x['id']);
        $cn = array_column($x['classes'], 'name', 'id');

        return $this->json(['ok' => true, 'message' => $x['name'] . ' · Class ' . ($cn[$cid] ?? '') . ': ' . count($rows) . ' paper(s) saved' . (count($targets) > 1 ? ', same dates for ' . (count($targets) - 1) . ' more class(es)' : '')]);
    }

    /* ================================================================ timetable */

    public function timetable(string $slug)
    {
        $x = $this->examArg();

        return $this->render('exams_timetable', ['title' => 'Exam Timetable', 'page' => 'exams-timetable', 'exams' => $this->lib()->exams($this->ses()), 'exam' => $x, 'sched' => $x ? $this->lib()->schedule($x['id']) : []]);
    }

    /* =============================================================== hall tickets */

    public function tickets(string $slug)
    {
        return $this->render('exams_tickets', ['title' => 'Hall Tickets', 'page' => 'exams-tickets', 'exams' => $this->lib()->exams($this->ses()), 'exam' => $this->examArg(), 'sections' => $this->sections()]);
    }

    public function ticketData(string $slug)
    {
        $x = $this->examArg();
        if (! $x) {
            return $this->json(['error' => 'Choose the exam.']);
        }
        $rows = $this->lib()->students($x, ['class' => (int) $this->request->getGet('class'), 'section' => (int) $this->request->getGet('section')]);
        $sch  = $this->lib()->schedule($x['id']);

        return $this->json(['rows' => array_map(static fn ($r) => ['id' => $r['id'], 'name' => $r['name'], 'admission_no' => $r['admission_no'], 'roll' => $r['roll_no'], 'class' => $r['class_name'] . '-' . $r['section'],
            'class_id' => (int) $r['class_id'], 'photo' => $r['photo_url'], 'ticket_no' => $r['ticket_no'], 'due' => $r['due'], 'held' => $r['held'], 'released' => (bool) $r['released_at'], 'printed_n' => (int) $r['printed_n'],
            'printed_at' => $r['printed_at'], 'papers' => count($sch[(int) $r['class_id']] ?? [])], $rows), 'exam' => $x]);
    }

    /** Office lets a student with dues have the ticket (or takes it back) */
    public function release(string $slug)
    {
        $x  = $this->examArg();
        $ids = array_values(array_filter(array_map('intval', (array) $this->request->getPost('ids'))));
        if (! $x || ! $ids) {
            return $this->json(['error' => 'Choose the students.']);
        }
        $mine = array_column($this->lib()->students($x, [], $ids), 'id');
        $on   = $this->request->getPost('on') !== '0';
        foreach ($mine as $e) {
            $this->db->table('hall_ticket_release')->where(['exam_id' => $x['id'], 'enrollment_id' => $e])->delete();
            $on && $this->db->table('hall_ticket_release')->insert(['exam_id' => $x['id'], 'enrollment_id' => $e, 'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 150) ?: null, 'released_by' => $this->me['id']]);
        }

        return $this->json(['ok' => true, 'message' => $x['name'] . ': ' . count($mine) . ' hall ticket(s) ' . ($on ? 'released despite fee dues' : 'on hold again for fee dues')]);
    }

    /** Printable hall tickets (2 to an A4 page); held ones are left out unless released */
    public function print(string $slug)
    {
        $x = $this->examArg();
        if (! $x) {
            return redirect()->to($this->url('exams/tickets'))->with('error', 'Choose the exam.');
        }
        $ids  = array_values(array_filter(array_map('intval', explode(',', (string) $this->request->getGet('ids')))));
        $rows = $this->lib()->students($x, ['class' => (int) $this->request->getGet('class'), 'section' => (int) $this->request->getGet('section')], $ids ?: null);
        $held = array_values(array_filter($rows, static fn ($r) => $r['held']));
        $rows = array_values(array_filter($rows, static fn ($r) => ! $r['held']));
        $sign = $this->db->table('id_card_settings')->select('signature_url')->where(['school_id' => $this->school['id'], 'kind' => 'student'])->get()->getRow()->signature_url ?? null;

        return view('school/hall_ticket_print', ['school' => $this->school, 'exam' => $x, 'rows' => $rows, 'held' => $held, 'sched' => $this->lib()->schedule($x['id']), 'sign' => $sign,
            'session' => $this->session, 'base' => $this->url(), 'parent' => false]);
    }

    public function printed(string $slug)
    {
        $x   = $this->examArg();
        $ids = array_values(array_filter(array_map('intval', (array) $this->request->getPost('ids'))));
        if (! $x || ! $ids) {
            return $this->json(['error' => 'Nothing to log.']);
        }
        foreach (array_column($this->lib()->students($x, [], $ids), 'id') as $e) {
            $this->db->table('hall_ticket_prints')->insert(['exam_id' => $x['id'], 'enrollment_id' => $e, 'printed_by' => $this->me['id']]);
        }

        return $this->json(['ok' => true, 'message' => $x['name'] . ': ' . count($ids) . ' hall ticket(s) printed']);
    }
}
