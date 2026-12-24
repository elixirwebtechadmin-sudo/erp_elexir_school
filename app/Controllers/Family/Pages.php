<?php

namespace App\Controllers\Family;

class Pages extends BaseFamily
{
    public function attendance(string $slug)
    {
        $days = [];
        if ($this->enrollment) {
            foreach ($this->db->query('SELECT att_date, status FROM attendance WHERE enrollment_id = ? AND att_date >= ? ORDER BY att_date',
                [$this->enrollment['id'], date('Y-m-01', strtotime('first day of -2 months'))])->getResultArray() as $r) {
                $days[$r['att_date']] = $r['status'];
            }
        }

        return $this->render('attendance', ['title' => 'Attendance', 'page' => 'attendance', 'att' => $this->attendanceSummary(), 'days' => $days]);
    }

    public function results(string $slug)
    {
        $exams = [];
        if ($this->enrollment) {
            foreach ($this->db->query('SELECT x.id, x.name exam, x.starts_on, s.name subject, r.marks_obtained, r.max_marks, r.grade, r.status
                FROM exam_results r JOIN exams x ON x.id = r.exam_id AND x.results_published = 1 JOIN subjects s ON s.id = r.subject_id
                JOIN marks_submissions ms ON ms.exam_id = r.exam_id AND ms.subject_id = r.subject_id AND ms.section_id = ?
                WHERE r.enrollment_id = ? ORDER BY x.starts_on DESC, s.name', [$this->enrollment['section_id'], $this->enrollment['id']])->getResultArray() as $r) {
                $exams[$r['id']]['name']       = $r['exam'];
                $exams[$r['id']]['date']       = $r['starts_on'];
                $exams[$r['id']]['subjects'][] = $r;
            }
        }

        return $this->render('results', ['title' => 'Exams & Results', 'page' => 'results', 'exams' => $exams, 'coming' => $this->comingExams(), 'cards' => $this->reportCards()]);
    }

    /** Report cards the school has opened to parents: [['key' => 't1', 'name' => 'Term 1'], …] */
    protected function reportCards(): array
    {
        if (! $this->enrollment) {
            return [];
        }
        $s   = (new \App\Libraries\ReportCards($this->db, (int) $this->school['id'], (int) $this->enrollment['session_id']))->settings();
        $out = [];
        foreach ($s['terms'] as $t) {
            in_array('t' . $t['no'], (array) $s['published'], true) && $out[] = ['key' => 't' . $t['no'], 'name' => $t['name']];
        }
        in_array('final', (array) $s['published'], true) && $out[] = ['key' => 'final', 'name' => 'Annual'];

        return $out;
    }

    /** The child's report card, when the school has opened it to parents */
    public function reportCard(string $slug, string $key)
    {
        if (! in_array($key, array_column($this->reportCards(), 'key'), true) || empty($this->enrollment['section_id'])) {
            return redirect()->to($this->url('results'))->with('error', 'This report card is not available yet.');
        }
        $rc   = new \App\Libraries\ReportCards($this->db, (int) $this->school['id'], (int) $this->enrollment['session_id']);
        $type = $key === 'final' ? ['final'] : ['term', (int) substr($key, 1)];
        $d    = $rc->cards((int) $this->enrollment['section_id'], $type, [(int) $this->enrollment['id']]);
        if (empty($d['cards'])) {
            return redirect()->to($this->url('results'))->with('error', 'This report card is not available yet.');
        }
        $tns = [];
        foreach ($d['settings']['terms'] as $t) {
            $tns[(int) $t['no']] = $t['name'];
        }
        $sign = $this->db->table('id_card_settings')->select('signature_url')->where(['school_id' => $this->school['id'], 'kind' => 'student'])->get()->getRow()->signature_url ?? null;
        $ses  = $this->db->table('academic_sessions')->select('id, label')->where('id', $this->enrollment['session_id'])->get()->getRowArray();

        return view('school/report_card_print', ['school' => $this->school, 'session' => $ses, 'd' => $d, 'type' => $type, 'title' => $type[0] === 'final' ? 'Annual' : ($tns[$type[1]] ?? 'Term'), 'termNames' => $tns,
            'sign' => $sign, 'gradesOnly' => in_array((int) $d['section']['class_id'], array_map('intval', (array) $d['settings']['grades_only']), true), 'parent' => true]);
    }

    /** Published exams of the child's class (not finished more than 15 days ago): papers and hall ticket state */
    private function comingExams(): array
    {
        if (! $this->enrollment) {
            return [];
        }
        $lib = new \App\Libraries\HallTickets($this->db, (int) $this->school['id']);
        $out = [];
        foreach ($this->db->query('SELECT x.id FROM exams x JOIN exam_classes ec ON ec.exam_id = x.id AND ec.class_id = ? WHERE x.school_id = ? AND x.session_id = ? AND x.published = 1
            AND (x.ends_on IS NULL OR x.ends_on >= ?) ORDER BY x.starts_on', [$this->enrollment['class_id'], $this->school['id'], $this->enrollment['session_id'], date('Y-m-d', strtotime('-15 days'))])->getResultArray() as $r) {
            $x  = $lib->exam((int) $r['id']);
            $st = $lib->students($x, [], [(int) $this->enrollment['id']])[0] ?? null;
            $out[] = ['exam' => $x, 'papers' => $lib->schedule($x['id'], (int) $this->enrollment['class_id'])[(int) $this->enrollment['class_id']] ?? [], 'held' => $st['held'] ?? false, 'due' => $st['due'] ?? 0, 'ticket_no' => $st['ticket_no'] ?? null];
        }

        return $out;
    }

    /** The child's hall ticket (published exam, not held for fee dues) */
    public function hallTicket(string $slug, string $id)
    {
        $lib = new \App\Libraries\HallTickets($this->db, (int) $this->school['id']);
        $x   = $this->enrollment ? $lib->exam((int) $id) : null;
        if (! $x || ! $x['published'] || $x['session_id'] !== (int) $this->enrollment['session_id'] || ! in_array((int) $this->enrollment['class_id'], array_column($x['classes'], 'id'), true)) {
            return redirect()->to($this->url('results'))->with('error', 'This hall ticket is not available.');
        }
        $rows = $lib->students($x, [], [(int) $this->enrollment['id']]);
        if (! $rows || $rows[0]['held']) {
            return redirect()->to($this->url('results'))->with('error', 'The hall ticket is held until the fees due are paid. Please contact the school office.');
        }
        $this->db->table('hall_ticket_prints')->insert(['exam_id' => $x['id'], 'enrollment_id' => $rows[0]['id'], 'by_parent' => 1, 'printed_by' => $this->me['id']]);
        $sign = $this->db->table('id_card_settings')->select('signature_url')->where(['school_id' => $this->school['id'], 'kind' => 'student'])->get()->getRow()->signature_url ?? null;
        $ses  = $this->db->table('academic_sessions')->select('label')->where('id', $x['session_id'])->get()->getRowArray();

        return view('school/hall_ticket_print', ['school' => $this->school, 'exam' => $x, 'rows' => $rows, 'held' => [], 'sched' => $lib->schedule($x['id']), 'sign' => $sign, 'session' => $ses, 'base' => $this->url(), 'parent' => true]);
    }

    public function fees(string $slug)
    {
        $lines = $payments = [];
        if ($this->enrollment) {
            $lines    = $this->db->query('SELECT f.*, h.name head FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id WHERE f.enrollment_id = ? ORDER BY f.due_on, h.name', [$this->enrollment['id']])->getResultArray();
            $payments = $this->db->table('fee_payments')->where(['enrollment_id' => $this->enrollment['id'], 'status' => 'Paid'])->where('mode !=', \App\Libraries\Fees::CARRY_MODE)->orderBy('paid_on', 'DESC')->get()->getResultArray();
        }

        return $this->render('fees', ['title' => 'Fees & Payments', 'page' => 'fees', 'fee' => $this->feeSummary(), 'lines' => $lines, 'payments' => $payments]);
    }

    /** The child's bus: area, months, pickup / drop trips with stops, driver, live location, transport fees */
    public function transport(string $slug)
    {
        $t = $trips = $lines = [];
        if ($this->enrollment) {
            $t = $this->db->query('SELECT t.*, a.name area_name, a.latitude area_lat, a.longitude area_lng FROM student_transport t LEFT JOIN transport_areas a ON a.id = t.area_id
                WHERE t.enrollment_id = ?', [$this->enrollment['id']])->getRowArray() ?? [];
            foreach (['pickup_trip_id' => 'pickup', 'drop_trip_id' => 'drop'] as $k => $dir) {
                if (empty($t[$k])) {
                    continue;
                }
                $trip = $this->db->query('SELECT b.id, b.name, b.start_time, v.id bus_id, v.reg_no, v.bus_no, v.type, v.driver_name, v.driver_phone, v.helper_name, v.helper_phone
                    FROM bus_trips b JOIN vehicles v ON v.id = b.vehicle_id WHERE b.id = ? AND b.school_id = ?', [$t[$k], $this->school['id']])->getRowArray();
                if ($trip) {
                    $trip['stops'] = $this->db->query('SELECT s.area_id, s.stop_time, a.name FROM bus_trip_stops s JOIN transport_areas a ON a.id = s.area_id WHERE s.trip_id = ? ORDER BY s.sort_order, s.stop_time', [$trip['id']])->getResultArray();
                    $trips[$dir] = $trip;
                }
            }
            $lines = $this->db->query('SELECT f.month_no, f.due_on, f.amount, f.concession, f.paid + f.discount paid, f.amount - f.concession - f.paid - f.discount due, a.name area_name
                FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id AND h.is_transport = 1 LEFT JOIN transport_areas a ON a.id = f.transport_area_id
                WHERE f.enrollment_id = ? ORDER BY f.due_on', [$this->enrollment['id']])->getResultArray();
        }

        return $this->render('transport', ['title' => 'Transport', 'page' => 'transport', 't' => $t, 'trips' => $trips, 'lines' => $lines, 'buses' => $this->childBuses()]);
    }

    /** JSON: last location of the child's own buses only */
    public function transportLive(string $slug)
    {
        return $this->response->setJSON(['buses' => $this->childBuses()]);
    }

    public function profile(string $slug)
    {
        $parents = [];
        if ($this->child) {
            $parents = $this->db->query('SELECT g.name, g.phone, g.email, sg.relation FROM student_guardians sg JOIN guardians g ON g.id = sg.guardian_id WHERE sg.student_id = ? ORDER BY sg.is_primary DESC', [$this->child['id']])->getResultArray();
        }

        return $this->render('profile', ['title' => 'Profile & Settings', 'page' => 'profile', 'parents' => $parents]);
    }

    public function password(string $slug)
    {
        $rules = ['current' => 'required', 'password' => 'required|min_length[8]', 'confirm' => 'required|matches[password]'];
        if (! $this->validate($rules, ['confirm' => ['matches' => 'The two new passwords don’t match.'], 'password' => ['min_length' => 'Use at least 8 characters.']])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        $u = $this->db->table('users')->where(['id' => $this->me['id'], 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $u || ! password_verify((string) $this->request->getPost('current'), $u['password_hash'])) {
            return redirect()->back()->with('error', 'Your current password is wrong.');
        }
        $this->db->table('users')->where('id', $u['id'])->update(['password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        \App\Libraries\ApiTokens::revokeUser($this->db, (int) $u['id'], \App\Libraries\ApiTokens::$token['id'] ?? null);   // other phones sign in again

        return redirect()->back()->with('success', 'Password changed.');
    }

    public function soon(string $slug, string $item)
    {
        $pages = ['homework' => ['Homework', 'book'], 'timetable' => ['Timetable', 'clock'], 'notices' => ['Notices & Events', 'mega'], 'transport' => ['Transport', 'bus'], 'messages' => ['Messages', 'chat']];
        [$title, $icon] = $pages[$item] ?? ['Coming soon', 'info'];

        return $this->render('soon', ['title' => $title, 'page' => $item, 'icon' => $icon]);
    }
}
