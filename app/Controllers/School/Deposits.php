<?php

namespace App\Controllers\School;

use App\Libraries\Fees;
use App\Libraries\Permissions;

/**
 * Security deposit refund: what each student paid as security deposit, and settling it when they leave –
 * part used for fees due (a fee receipt "Deposit adjustment"), part kept as a deduction (damage, etc.), the rest paid back.
 * A TC can be issued only when nothing of the deposit is still held.
 */
class Deposits extends BaseSchool
{
    /**
     * student => [collected, unpaid (billed, not paid yet), settled, held]; $asOn counts receipts and settlements up to that date
     */
    public static function held(\CodeIgniter\Database\BaseConnection $db, int $school, ?array $students = null, ?string $asOn = null): array
    {
        $in  = $students !== null ? ' AND e.student_id IN (' . implode(',', array_map('intval', $students ?: [0])) . ')' : '';
        $out = [];
        // paid: deposit lines on fee receipts that are not cancelled
        foreach ($db->query("SELECT e.student_id, SUM(rl.paid) paid FROM fee_receipt_lines rl JOIN fee_payments p ON p.id = rl.payment_id AND p.status = 'Paid'" . ($asOn ? ' AND p.paid_on <= ' . $db->escape($asOn) : '') . "
            JOIN fee_heads h ON h.id = rl.fee_head_id AND h.is_deposit = 1 JOIN student_enrollments e ON e.id = p.enrollment_id WHERE e.school_id = ?$in GROUP BY e.student_id", [$school])->getResultArray() as $r) {
            $out[(int) $r['student_id']] = ['collected' => round((float) $r['paid'], 2), 'unpaid' => 0.0, 'settled' => 0.0, 'held' => 0.0];
        }
        foreach ($db->query("SELECT e.student_id, SUM(f.amount - f.concession - f.paid - f.discount) unpaid FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id AND h.is_deposit = 1
            JOIN student_enrollments e ON e.id = f.enrollment_id WHERE e.school_id = ?$in GROUP BY e.student_id HAVING unpaid > 0", [$school])->getResultArray() as $r) {
            $out[(int) $r['student_id']] ??= ['collected' => 0.0, 'unpaid' => 0.0, 'settled' => 0.0, 'held' => 0.0];
            $out[(int) $r['student_id']]['unpaid'] = round((float) $r['unpaid'], 2);
        }
        $in2 = $students !== null ? ' AND student_id IN (' . implode(',', array_map('intval', $students ?: [0])) . ')' : '';
        foreach ($db->query("SELECT student_id, SUM(adjusted + deducted + refunded) s FROM deposit_refunds WHERE school_id = ? AND status = 'done'$in2" . ($asOn ? ' AND refund_date <= ' . $db->escape($asOn) : '') . ' GROUP BY student_id', [$school])->getResultArray() as $r) {
            $out[(int) $r['student_id']] ??= ['collected' => 0.0, 'unpaid' => 0.0, 'settled' => 0.0, 'held' => 0.0];
            $out[(int) $r['student_id']]['settled'] = round((float) $r['s'], 2);
        }
        foreach ($out as &$x) {
            $x['held'] = round(max(0, $x['collected'] - $x['settled']), 2);
        }

        return $out;
    }

    public function index(string $slug)
    {
        $classes = $this->db->query('SELECT id, name FROM classes WHERE school_id = ? ORDER BY sort_order, id', [$this->school['id']])->getResultArray();
        $heads   = $this->db->table('fee_heads')->select('name')->where(['school_id' => $this->school['id'], 'is_deposit' => 1])->get()->getResultArray();

        return $this->render('deposits', ['title' => 'Security Deposit Refund', 'page' => 'fee-deposits', 'classes' => $classes, 'heads' => array_column($heads, 'name')]);
    }

    /** Students who paid a security deposit: held / settled, their last class, fees due now, TC */
    public function data(string $slug)
    {
        $asOn = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet('as_on')) ? $this->request->getGet('as_on') : date('Y-m-d');
        $held = array_filter(self::held($this->db, (int) $this->school['id'], null, $asOn), static fn ($x) => $x['collected'] > 0 || $x['unpaid'] > 0);
        if (! $held) {
            return $this->json(['rows' => [], 'as_on' => $asOn]);
        }
        $ids  = array_keys($held);
        $rows = $this->db->query('SELECT st.id, st.name, st.admission_no, st.father_name, st.status, st.father_phone, e.id enrollment_id, e.class_id, c.name class_name, sec.name section, a.label session,
                (SELECT MAX(d.serial_no) FROM student_documents d WHERE d.student_id = st.id AND d.type = "tc" AND d.cancelled = 0) tc_no,
                (SELECT COUNT(*) FROM deposit_refunds r WHERE r.student_id = st.id AND r.status = "done") refunds
            FROM students st
            JOIN student_enrollments e ON e.id = (SELECT e2.id FROM student_enrollments e2 JOIN academic_sessions a2 ON a2.id = e2.session_id WHERE e2.student_id = st.id ORDER BY a2.start_year DESC LIMIT 1)
            JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id JOIN academic_sessions a ON a.id = e.session_id
            WHERE st.school_id = ? AND st.id IN (' . implode(',', $ids) . ')' . Permissions::scopeSql('e.section_id') . ' ORDER BY st.name', [$this->school['id']])->getResultArray();
        foreach ($rows as &$r) {
            $r += $held[(int) $r['id']];
            $r['due'] = Documents::dues((int) $r['enrollment_id'])['due'];
            $r = Permissions::maskRow($r);
        }
        unset($r);

        return $this->json(['rows' => $rows, 'as_on' => $asOn]);
    }

    /** One student's deposit: what was paid, settlements, fees due that could be adjusted */
    public function show(string $slug, string $id)
    {
        $sid = (int) $id;
        $h   = self::held($this->db, (int) $this->school['id'], [$sid])[$sid] ?? null;
        $st  = $this->db->table('students')->select('id, name, admission_no, father_name, status')->where(['id' => $sid, 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $h || ! $st) {
            return $this->json(['error' => 'No security deposit for this student.']);
        }
        $paid = $this->db->query('SELECT p.receipt_no, p.paid_on, rl.paid, h.name head FROM fee_receipt_lines rl JOIN fee_payments p ON p.id = rl.payment_id JOIN fee_heads h ON h.id = rl.fee_head_id AND h.is_deposit = 1
            JOIN student_enrollments e ON e.id = p.enrollment_id WHERE e.student_id = ? AND p.status = "Paid" ORDER BY p.paid_on', [$sid])->getResultArray();
        $refs = $this->db->table('deposit_refunds r')->select('r.*, u.name created_name')->join('users u', 'u.id = r.created_by', 'left')->where(['r.school_id' => $this->school['id'], 'r.student_id' => $sid])->orderBy('r.id', 'DESC')->get()->getResultArray();
        $enr  = $this->lastEnrollment($sid);
        $due  = $enr ? Documents::dues($enr) : ['due' => 0, 'heads' => []];

        return $this->json(['student' => $st, 'deposit' => $h, 'paid' => $paid, 'refunds' => $refs, 'due' => $due]);
    }

    private function lastEnrollment(int $sid): ?int
    {
        $r = $this->db->query('SELECT e.id FROM student_enrollments e JOIN academic_sessions a ON a.id = e.session_id WHERE e.student_id = ? AND e.school_id = ? ORDER BY a.start_year DESC LIMIT 1', [$sid, $this->school['id']])->getRow();

        return $r ? (int) $r->id : null;
    }

    private function nextNo(): string
    {
        $p = 'DR/' . ($this->session['short_code'] ?? date('y')) . '/';
        $n = (int) ($this->db->query('SELECT MAX(CAST(SUBSTRING_INDEX(refund_no, "/", -1) AS UNSIGNED)) n FROM deposit_refunds WHERE school_id = ? AND refund_no LIKE ?', [$this->school['id'], $p . '%'])->getRow()->n ?? 0);

        return $p . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Settle what is held: adjust against fees due, deduct, pay back the rest */
    public function settle(string $slug, string $id)
    {
        $sid = (int) $id;
        $h   = self::held($this->db, (int) $this->school['id'], [$sid])[$sid] ?? null;
        $st  = $this->db->table('students')->where(['id' => $sid, 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $h || ! $st || $h['held'] <= 0) {
            return $this->json(['error' => 'Nothing of the deposit is held for this student.']);
        }
        $enr = $this->lastEnrollment($sid);
        if (! Permissions::sectionAllowed((int) ($this->db->table('student_enrollments')->select('section_id')->where('id', $enr)->get()->getRow()->section_id ?? 0))) {
            return $this->json(['error' => 'This student is not in your classes.']);
        }
        $p    = $this->request->getPost();
        $m    = static fn ($v) => round(max(0, (float) str_replace(',', '', (string) $v)), 2);
        $adj  = $m($p['adjusted'] ?? 0);
        $ded  = $m($p['deducted'] ?? 0);
        $ref  = round($h['held'] - $adj - $ded, 2);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['date'] ?? '')) ? $p['date'] : date('Y-m-d');
        if ($ref < -0.004) {
            return $this->json(['error' => 'Adjusted + deducted can’t be more than the deposit held (₹' . number_format($h['held'], 2) . ').']);
        }
        if ($ded > 0 && trim((string) ($p['deduct_note'] ?? '')) === '') {
            return $this->json(['error' => 'Write why an amount is deducted.']);
        }
        $due = $enr ? Documents::dues($enr) : ['due' => 0];
        $open = $enr ? (new Fees())->openLines($enr, date("Y-m-d")) : [];   // fees due till today
        $depHeads = array_map('intval', array_column($this->db->table('fee_heads')->select('id')->where(['school_id' => $this->school['id'], 'is_deposit' => 1])->get()->getResultArray(), 'id'));
        $open = array_values(array_filter($open, static fn ($l) => ! in_array((int) $l['fee_head_id'], $depHeads, true)));
        $openTotal = round(array_sum(array_map(static fn ($l) => (float) $l['due'], $open)), 2);
        if ($adj > $openTotal + 0.004) {
            return $this->json(['error' => 'Only ₹' . number_format($openTotal, 2) . ' of fees is unpaid, so at most that can be adjusted.']);
        }
        $this->db->transStart();
        $payId = null;
        if ($adj > 0) {   // a fee receipt paid from the deposit, oldest dues first
            $left  = $adj;
            $lines = [];
            foreach ($open as $l) {
                if ($left <= 0) {
                    break;
                }
                $x = min($left, (float) $l['due']);
                $lines[(int) $l['id']] = ['pay' => $x, 'discount' => 0];
                $left = round($left - $x, 2);
            }
            $ses   = $this->db->query('SELECT a.* FROM student_enrollments e JOIN academic_sessions a ON a.id = e.session_id WHERE e.id = ?', [$enr])->getRowArray();
            $payId = (new Fees())->pay($this->school, $ses, $enr, $lines, ['paid_on' => $date, 'mode' => 'Deposit', 'note' => 'Adjusted from security deposit'], (int) $this->me['id']);
        }
        $no = $this->nextNo();
        $this->db->table('deposit_refunds')->insert(['school_id' => $this->school['id'], 'student_id' => $sid, 'enrollment_id' => $enr, 'refund_no' => $no, 'refund_date' => $date, 'held' => $h['held'],
            'adjusted' => $adj, 'deducted' => $ded, 'deduct_note' => mb_substr(trim((string) ($p['deduct_note'] ?? '')), 0, 200) ?: null, 'refunded' => max(0, $ref),
            'pay_mode' => in_array($p['pay_mode'] ?? '', ['Cash', 'Bank', 'Cheque', 'UPI'], true) ? $p['pay_mode'] : 'Cash', 'reference' => mb_substr(trim((string) ($p['reference'] ?? '')), 0, 60) ?: null,
            'paid_to' => mb_substr(trim((string) ($p['paid_to'] ?? '')), 0, 120) ?: ($st['father_name'] ?: null), 'note' => mb_substr(trim((string) ($p['note'] ?? '')), 0, 255) ?: null,
            'fee_payment_id' => $payId, 'created_by' => $this->me['id']]);
        $rid = (int) $this->db->insertID();
        $this->db->transComplete();

        return $this->json(['ok' => true, 'id' => $rid, 'message' => 'Security deposit settled for ' . $st['name'] . ' (' . $no . '): ₹' . number_format(max(0, $ref), 2) . ' paid back' . ($adj ? ', ₹' . number_format($adj, 2) . ' adjusted against fees' : '') . ($ded ? ', ₹' . number_format($ded, 2) . ' deducted' : '') . '. The TC can now be issued.']);
    }

    public function cancel(string $slug, string $id)
    {
        $r = $this->db->table('deposit_refunds r')->select('r.*, st.name')->join('students st', 'st.id = r.student_id')->where(['r.id' => (int) $id, 'r.school_id' => $this->school['id'], 'r.status' => 'done'])->get()->getRowArray();
        $why = mb_substr(trim((string) $this->request->getPost('reason')), 0, 200);
        if (! $r) {
            return $this->json(['error' => 'Not found.']);
        }
        if ($why === '') {
            return $this->json(['error' => 'Write the reason for cancelling.']);
        }
        if ($this->db->table('student_documents')->where(['student_id' => $r['student_id'], 'type' => 'tc', 'cancelled' => 0])->countAllResults()) {
            return $this->json(['error' => 'A TC is issued to ' . $r['name'] . '. Cancel the TC first.']);
        }
        $this->db->transStart();
        if ($r['fee_payment_id']) {
            (new Fees())->cancel((int) $this->school['id'], (int) $r['fee_payment_id'], 'Deposit settlement ' . $r['refund_no'] . ' cancelled: ' . $why, (int) $this->me['id']);
        }
        $this->db->table('deposit_refunds')->where('id', $r['id'])->update(['status' => 'cancelled', 'cancel_reason' => $why]);
        $this->db->transComplete();

        return $this->json(['ok' => true, 'message' => 'Deposit settlement ' . $r['refund_no'] . ' cancelled – the deposit is held again for ' . $r['name']]);
    }

    /** Refund voucher */
    public function voucher(string $slug, string $id)
    {
        $r = $this->db->table('deposit_refunds r')->select('r.*, st.name, st.admission_no, st.father_name, u.name created_name, p.receipt_no')->join('students st', 'st.id = r.student_id')
            ->join('users u', 'u.id = r.created_by', 'left')->join('fee_payments p', 'p.id = r.fee_payment_id', 'left')->where(['r.id' => (int) $id, 'r.school_id' => $this->school['id']])->get()->getRowArray();
        if (! $r) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $cls = $r['enrollment_id'] ? $this->db->query('SELECT c.name, sec.name sec FROM student_enrollments e JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id WHERE e.id = ?', [$r['enrollment_id']])->getRowArray() : null;

        return view('school/admin/deposit_voucher', ['school' => $this->school, 'r' => $r, 'cls' => $cls]);
    }
}
