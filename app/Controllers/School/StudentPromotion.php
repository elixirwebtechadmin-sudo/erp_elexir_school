<?php

namespace App\Controllers\School;

use App\Libraries\Promotion;
use App\Libraries\ServerTable;
use RuntimeException;

/**
 * Promote students section by section into the next session (promote / detain / passed out / left),
 * optionally carrying unpaid fees forward as "Previous Due"; history with undo.
 */
class StudentPromotion extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    /** Active sessions of the school, oldest first */
    protected function sessions(): array
    {
        return $this->db->query('SELECT a.id, a.label, a.short_code, a.start_year, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? AND ss.is_active = 1 ORDER BY a.start_year', [$this->sid()])->getResultArray();
    }

    /** Active sections of a session: id, class_id, label, class sort */
    protected function sections(int $ses): array
    {
        return $this->db->query('SELECT sec.id, sec.class_id, sec.name, c.name class_name, c.sort_order, CONCAT(c.name, "-", sec.name) label FROM sections sec JOIN classes c ON c.id = sec.class_id
            JOIN session_classes sc ON sc.class_id = c.id AND sc.session_id = ? AND sc.is_active = 1 JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            WHERE c.school_id = ? ORDER BY c.sort_order, c.id, sec.name', [$ses, $ses, $this->sid()])->getResultArray();
    }

    public function index(string $slug)
    {
        $all  = $this->sessions();
        $from = $this->session;
        if (! $from) {
            return redirect()->to($this->url())->with('error', 'Set the current academic session first.');
        }
        $later = array_values(array_filter($all, static fn ($s) => (int) $s['start_year'] > (int) $from['start_year']));
        $toId  = (int) $this->request->getGet('to') ?: (int) ($later[0]['id'] ?? 0);
        $to    = array_values(array_filter($later, static fn ($s) => (int) $s['id'] === $toId))[0] ?? null;
        $fromSecs = $this->sections((int) $from['id']);
        // students to do / done per section
        $counts = [];
        foreach ($this->db->query('SELECT e.section_id, COUNT(*) n, SUM(e.status = "Studying" AND st.status = "Active") todo FROM student_enrollments e JOIN students st ON st.id = e.student_id
                WHERE e.school_id = ? AND e.session_id = ? GROUP BY e.section_id', [$this->sid(), $from['id']])->getResultArray() as $r) {
            $counts[(int) $r['section_id']] = [(int) $r['n'], (int) $r['todo']];
        }
        $secId = (int) $this->request->getGet('section');
        $sec   = array_values(array_filter($fromSecs, static fn ($s) => (int) $s['id'] === $secId))[0] ?? null;
        $rows  = [];
        if ($sec && $to) {
            $rows = $this->db->query('SELECT e.id, e.student_id, e.roll_no, e.status, e.attendance_pct, e.concession_on, st.name, st.admission_no, st.status student_status,
                    (SELECT COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) FROM student_fees f WHERE f.enrollment_id = e.id AND f.amount - f.concession - f.paid - f.discount > 0) due,
                    n.id next_id, CONCAT(nc.name, "-", ns.name) next_label,
                    (SELECT p.id FROM student_promotions p WHERE p.from_enrollment = e.id AND p.undone_at IS NULL ORDER BY p.id DESC LIMIT 1) promo_id,
                    (SELECT p.action FROM student_promotions p WHERE p.from_enrollment = e.id AND p.undone_at IS NULL ORDER BY p.id DESC LIMIT 1) promo_action,
                    (SELECT p.carried FROM student_promotions p WHERE p.from_enrollment = e.id AND p.undone_at IS NULL ORDER BY p.id DESC LIMIT 1) promo_carried
                FROM student_enrollments e JOIN students st ON st.id = e.student_id
                LEFT JOIN student_enrollments n ON n.student_id = e.student_id AND n.session_id = ? LEFT JOIN classes nc ON nc.id = n.class_id LEFT JOIN sections ns ON ns.id = n.section_id
                WHERE e.section_id = ? AND e.session_id = ? ORDER BY e.roll_no + 0, st.name', [$to['id'], $sec['id'], $from['id']])->getResultArray();
        }
        $pr    = new Promotion($this->db, $this->school);
        $first = $to ? $pr->firstFeeMonth((int) $to['id']) : null;
        $toSecs = $to ? $this->sections((int) $to['id']) : [];
        $feeSet = $to ? (int) $this->db->query('SELECT COUNT(*) n FROM fee_structure WHERE school_id = ? AND session_id = ?', [$this->sid(), $to['id']])->getRow()->n : 0;

        return $this->render('promotion', ['title' => 'Student Promotion', 'page' => 'promo-students', 'from' => $from, 'to' => $to, 'later' => $later, 'fromSecs' => $fromSecs, 'toSecs' => $toSecs,
            'counts' => $counts, 'sec' => $sec, 'rows' => $rows, 'first' => $first, 'feeSet' => $feeSet]);
    }

    public function promote(string $slug)
    {
        $in   = json_decode((string) $this->request->getPost('data'), true) ?: [];
        $from = $this->session;
        $to   = array_values(array_filter($this->sessions(), fn ($s) => (int) $s['id'] === (int) ($in['to'] ?? 0) && (int) $s['start_year'] > (int) $from['start_year']))[0] ?? null;
        if (! $to) {
            return $this->json(['error' => 'Choose the session to promote into.']);
        }
        $toSecs = array_column($this->sections((int) $to['id']), null, 'id');
        $rows   = array_slice((array) ($in['rows'] ?? []), 0, 500);
        if (! $rows) {
            return $this->json(['error' => 'Tick the students to promote.']);
        }
        $ids  = array_map(static fn ($r) => (int) ($r['enr'] ?? 0), $rows);
        $olds = array_column($this->db->query('SELECT e.*, CONCAT(c.name, "-", sec.name) label FROM student_enrollments e JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            WHERE e.id IN ? AND e.school_id = ? AND e.session_id = ?', [$ids ?: [0], $this->sid(), $from['id']])->getResultArray(), null, 'id');
        $sort  = array_column($this->db->query('SELECT id, sort_order FROM classes WHERE school_id = ?', [$this->sid()])->getResultArray(), 'sort_order', 'id');
        $o     = ['carry' => ! empty($in['carry']), 'gen_fees' => ! empty($in['gen_fees']), 'keep_roll' => ! empty($in['keep_roll']), 'keep_concession' => ! empty($in['keep_concession'])];
        $pr    = new Promotion($this->db, $this->school);
        $batch = date('ymdHis');
        $done  = ['Promoted' => 0, 'Detained' => 0, 'Passed out' => 0, 'Left' => 0];
        $fail  = [];
        $carried = 0.0;
        $names = array_column($this->db->query('SELECT e.id, st.name FROM student_enrollments e JOIN students st ON st.id = e.student_id WHERE e.id IN ?', [$ids ?: [0]])->getResultArray(), 'name', 'id');
        foreach ($rows as $r) {
            $id  = (int) ($r['enr'] ?? 0);
            $old = $olds[$id] ?? null;
            if (! $old) {
                continue;
            }
            if ($old['status'] !== 'Studying') {
                $fail[] = ($names[$id] ?? 'Student') . ': already ' . strtolower($old['status']);
                continue;
            }
            $act = (string) ($r['action'] ?? '');
            $sec = isset($r['to_section'], $toSecs[(int) $r['to_section']]) ? $toSecs[(int) $r['to_section']] : null;
            $mySort = (int) ($sort[(int) $old['class_id']] ?? 0);
            if ($sec && $act === 'Detained' && (int) $sec['class_id'] !== (int) $old['class_id']) {
                $fail[] = ($names[$id] ?? 'Student') . ': a detained student stays in the same class; choose a section of class ' . explode('-', $old['label'])[0] . '.';
                continue;
            }
            if ($sec && $act === 'Promoted' && (int) $sec['sort_order'] <= $mySort) {
                $fail[] = ($names[$id] ?? 'Student') . ': promote into a higher class, or choose Detain.';
                continue;
            }
            try {
                $res = $pr->one($old, $act, $from, $to, $sec, $o, (int) $this->me['id'], $batch);
                $done[$act]++;
                $carried += (float) $res['carried'];
            } catch (RuntimeException $e) {
                $fail[] = ($names[$id] ?? 'Student') . ': ' . $e->getMessage();
            }
        }
        $n   = array_sum($done);
        $msg = $n ? implode(', ', array_filter(array_map(static fn ($k, $v) => $v ? $v . ' ' . strtolower($k) : null, array_keys($done), $done))) . ' into ' . $to['label'] . '.' : 'Nobody was moved.';
        $carried > 0 && $msg .= ' ₹' . number_format($carried, 2) . ' unpaid fees carried forward as Previous Due.';

        return $this->json(['message' => $msg, 'failed' => $fail, 'done' => $n]);
    }

    /* ------------------------------------------------------------------ history + undo */

    public function history(string $slug)
    {
        $batches = $this->db->query('SELECT p.batch, MIN(p.created_at) at, COUNT(*) n, SUM(p.undone_at IS NULL) live, SUM(p.carried) carried, a.label to_label, u.name by_name
            FROM student_promotions p JOIN academic_sessions a ON a.id = p.to_session LEFT JOIN users u ON u.id = p.created_by WHERE p.school_id = ? GROUP BY p.batch, a.label, u.name ORDER BY p.batch DESC LIMIT 30', [$this->sid()])->getResultArray();

        return $this->render('promotion_history', ['title' => 'Promotion History', 'page' => 'promo-history', 'batches' => $batches]);
    }

    public function historyData(string $slug)
    {
        $b = $this->db->table('student_promotions p')->select('p.id, p.batch, p.action, p.from_label, p.to_label, p.carried, p.created_at, p.undone_at, st.name, st.admission_no, a1.label from_session, a2.label to_session, u.name by_name')
            ->join('students st', 'st.id = p.student_id')->join('academic_sessions a1', 'a1.id = p.from_session')->join('academic_sessions a2', 'a2.id = p.to_session')->join('users u', 'u.id = p.created_by', 'left')
            ->where('p.school_id', $this->sid());
        ($a = (string) $this->request->getGet('action')) !== '' && $b->where('p.action', $a);
        ($bt = (string) $this->request->getGet('batch')) !== '' && $b->where('p.batch', $bt);
        $this->request->getGet('state') === 'undone' ? $b->where('p.undone_at IS NOT NULL') : ($this->request->getGet('state') === 'live' ? $b->where('p.undone_at IS NULL') : null);

        return ServerTable::respond($b, ['search' => ['st.name', 'st.admission_no', 'p.from_label', 'p.to_label'], 'sort' => ['created_at' => 'p.id', 'name' => 'st.name', 'carried' => 'p.carried'],
            'default' => ['p.id', 'DESC'], 'file' => 'promotion-history',
            'csv' => ['Student' => 'name', 'Adm. no.' => 'admission_no', 'From' => fn ($r) => $r['from_session'] . ' ' . $r['from_label'], 'Action' => 'action', 'To' => fn ($r) => $r['to_label'] ? $r['to_session'] . ' ' . $r['to_label'] : '',
                'Fees carried' => 'carried', 'On' => 'created_at', 'By' => 'by_name', 'Undone' => 'undone_at']]);
    }

    /** Undo one promotion (id) or a whole batch */
    public function undo(string $slug)
    {
        $id    = (int) $this->request->getPost('id');
        $batch = (string) $this->request->getPost('batch');
        $b     = $this->db->table('student_promotions p')->select('p.*, st.name')->join('students st', 'st.id = p.student_id')->where('p.school_id', $this->sid())->where('p.undone_at IS NULL');
        $id ? $b->where('p.id', $id) : $b->where('p.batch', $batch ?: '-');
        $rows = $b->get()->getResultArray();
        if (! $rows) {
            return $this->json(['error' => 'Nothing to undo.']);
        }
        $pr   = new Promotion($this->db, $this->school);
        $ok   = 0;
        $fail = [];
        foreach ($rows as $p) {
            try {
                $pr->undo($p, (int) $this->me['id']);
                $ok++;
            } catch (RuntimeException $e) {
                $fail[] = $p['name'] . ': ' . $e->getMessage();
            }
        }

        return $this->json(['message' => $ok ? $ok . ' promotion' . ($ok === 1 ? '' : 's') . ' undone; students are back in their class and unpaid fees are back in ' . ($this->session['label'] ?? 'the old session') . '.' : 'Nothing was undone.', 'failed' => $fail]);
    }
}
