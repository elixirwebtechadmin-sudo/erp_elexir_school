<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Fee engine: builds each student's bill from the fee setup, works out dues and late fines,
 * takes payments (receipts) and cancels them.
 *
 *  bill line (student_fees) = one fee head in one month for one student-year (enrollment)
 *  due on a line            = amount - concession - paid - discount
 */
class Fees
{
    protected $db;

    public const CARRY_MODE = 'Carried forward';
    public const CARRY_UNDO = 'Promotion undone';

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Is the student a new admission in this session (else old)? */
    public function isNew(array $enr): bool
    {
        if (($enr['admission_type'] ?? 'New') === 'Old') {
            return false;
        }
        $first = $this->db->query('SELECT e.session_id FROM student_enrollments e JOIN academic_sessions a ON a.id = e.session_id WHERE e.student_id = ? ORDER BY a.start_year LIMIT 1', [$enr['student_id']])->getRow();

        return $first && (int) $first->session_id === (int) $enr['session_id'];
    }

    protected function enrollment(int $enrollmentId): ?array
    {
        return $this->db->query('SELECT e.*, st.admission_type, st.hostel, st.school_id FROM student_enrollments e JOIN students st ON st.id = e.student_id WHERE e.id = ?', [$enrollmentId])->getRowArray();
    }

    /**
     * (Re)build one student's fee heads and monthly bill lines from the setup.
     * Heads changed for this student (is_custom) and lines already paid are kept.
     * Returns the number of bill lines.
     */
    public function generate(int $enrollmentId): int
    {
        $enr = $this->enrollment($enrollmentId);
        if (! $enr) {
            return 0;
        }
        $sid = (int) $enr['school_id'];
        $ses = (int) $enr['session_id'];
        $new = $this->isNew($enr);

        $heads = $this->db->query('SELECT h.*, COALESCE(fs.amount, 0) class_amount FROM fee_heads h
            LEFT JOIN fee_structure fs ON fs.fee_head_id = h.id AND fs.session_id = ? AND fs.class_id = ? AND fs.school_id = h.school_id
            WHERE h.school_id = ? AND h.is_transport = 0 AND h.is_prev_due = 0', [$ses, $enr['class_id'], $sid])->getResultArray();
        $pct = [];
        if ($enr['concession_on'] && $enr['concession_type_id']) {
            $pct = array_column($this->db->table('concession_type_heads')->where('concession_type_id', $enr['concession_type_id'])->get()->getResultArray(), 'percent', 'fee_head_id');
        }
        $ct = $enr['concession_type_id'] ? $this->db->table('concession_types')->where('id', $enr['concession_type_id'])->get()->getRowArray() : null;
        $custom = array_column($this->db->table('student_fee_heads')->where(['enrollment_id' => $enrollmentId, 'is_custom' => 1])->get()->getResultArray(), null, 'fee_head_id');

        $this->db->transStart();
        $yearly = [];   // head id => [amount, concession]
        foreach ($heads as $h) {
            $hid     = (int) $h['id'];
            $applies = ($new ? $h['for_new'] : $h['for_old']) && (! $h['hostel_only'] || $enr['hostel'] || $enr['hostel_to']);   // after leaving, kept till hostel_to
            if (isset($custom[$hid])) {
                $yearly[$hid] = [(float) $custom[$hid]['amount'], (float) $custom[$hid]['concession']];
                continue;
            }
            $amount = $applies ? (float) $h['class_amount'] : 0.0;
            $p      = (float) ($pct[$hid] ?? 0);
            $conc   = round($amount * $p / 100, 2);
            $this->db->query('INSERT INTO student_fee_heads (enrollment_id, fee_head_id, amount, concession_pct, concession) VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE amount = VALUES(amount), concession_pct = VALUES(concession_pct), concession = VALUES(concession)', [$enrollmentId, $hid, $amount, $p, $conc]);
            $yearly[$hid] = [$amount, $conc];
        }

        // months of the session with fee collection, and the heads assigned to each for this class
        $months = $this->db->table('session_months')->where(['school_id' => $sid, 'session_id' => $ses])->orderBy('position')->get()->getResultArray();
        $assign = [];
        foreach ($this->db->table('fee_head_months')->where(['session_id' => $ses, 'class_id' => $enr['class_id']])->get()->getResultArray() as $a) {
            $assign[(int) $a['month_no']][] = (int) $a['fee_head_id'];
        }
        // hostel heads are billed only for the months in hostel: from hostel_from, till hostel_to (empty = session start / end)
        $pos      = array_column($months, 'position', 'month_no');
        $hostelId = array_map('intval', array_column(array_filter($heads, static fn ($h) => $h['hostel_only']), 'id'));
        $hFrom    = $enr['hostel_from'] && isset($pos[$enr['hostel_from']]) ? $pos[$enr['hostel_from']] : -1;
        $hTo      = $enr['hostel_to'] && isset($pos[$enr['hostel_to']]) ? $pos[$enr['hostel_to']] : 99;
        $keep    = [];
        $deposit = array_flip(array_map('intval', array_column(array_filter($heads, static fn ($h) => ! empty($h['is_deposit'])), 'id')));   // security deposit: billed once
        $billed  = [];
        foreach ($months as $m) {
            if (! $m['fees_collection']) {
                continue;
            }
            foreach ($assign[(int) $m['month_no']] ?? [] as $hid) {
                [$amount, $conc] = $yearly[$hid] ?? [0, 0];
                if ($amount <= 0) {
                    continue;
                }
                if (isset($deposit[$hid])) {
                    if (isset($billed[$hid])) {
                        continue;
                    }
                    $billed[$hid] = true;
                }
                if (in_array($hid, $hostelId, true) && ($m['position'] < $hFrom || $m['position'] > $hTo)) {
                    continue;
                }
                if ($m['full_collection'] && $ct && ! $ct['apply_full_month']) {
                    $conc = 0;   // this concession type is not given in the full-collection month
                }
                $line = $this->db->table('student_fees')->where(['enrollment_id' => $enrollmentId, 'fee_head_id' => $hid, 'month_no' => $m['month_no']])->get()->getRowArray();
                if ($line) {
                    if ((float) $line['paid'] == 0.0 && (float) $line['discount'] == 0.0) {   // untouched lines follow the setup
                        $this->db->table('student_fees')->where('id', $line['id'])->update(['amount' => $amount, 'concession' => min($conc, $amount), 'due_on' => $m['due_date']]);
                    }
                    $keep[] = (int) $line['id'];
                } else {
                    $this->db->table('student_fees')->insert(['enrollment_id' => $enrollmentId, 'fee_head_id' => $hid, 'month_no' => $m['month_no'], 'amount' => $amount,
                        'concession' => min($conc, $amount), 'due_on' => $m['due_date']]);
                    $keep[] = (int) $this->db->insertID();
                }
            }
        }
        // lines no longer in the setup go, unless something was paid on them
        $b = $this->db->table('student_fees')->where('enrollment_id', $enrollmentId)->where('paid', 0)->where('discount', 0)
            ->where('fee_head_id NOT IN (SELECT id FROM fee_heads WHERE is_transport = 1 OR is_prev_due = 1)', null, false);   // transport lines: Transport library; previous due: Promotion
        if ($keep) {
            $b->whereNotIn('id', $keep);
        }
        $b->delete();
        $this->db->transComplete();

        return count($keep);
    }

    /** Build bills for a class (or all classes) of a session in chunks; returns [done, total] */
    public function generateBatch(int $schoolId, int $sessionId, ?int $classId, int $offset, int $limit = 300): array
    {
        $b = $this->db->table('student_enrollments e')->join('students st', 'st.id = e.student_id')
            ->where(['e.school_id' => $schoolId, 'e.session_id' => $sessionId])->whereIn('st.status', ['Active', 'Inactive']);
        if ($classId) {
            $b->where('e.class_id', $classId);
        }
        $total = (clone $b)->countAllResults(false);
        $ids   = array_column($b->select('e.id')->orderBy('e.id')->limit($limit, $offset)->get()->getResultArray(), 'id');
        foreach ($ids as $id) {
            $this->generate((int) $id);
        }

        return [$offset + count($ids), $total];
    }

    /** Month-wise summary of a student's bill */
    public function summary(int $enrollmentId): array
    {
        return $this->db->query('SELECT f.month_no, MIN(f.due_on) due_on, SUM(f.amount) total, SUM(f.concession) concession, SUM(f.paid) paid, SUM(f.discount) discount,
                SUM(f.amount - f.concession - f.paid - f.discount) due
            FROM student_fees f WHERE f.enrollment_id = ? GROUP BY f.month_no ORDER BY MIN(f.due_on)', [$enrollmentId])->getResultArray();
    }

    /** Unpaid lines up to (and including) a month, oldest first */
    public function openLines(int $enrollmentId, ?string $uptoDate = null): array
    {
        $sql = 'SELECT f.*, h.name head, f.amount - f.concession - f.paid - f.discount due FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id
            WHERE f.enrollment_id = ? AND f.amount - f.concession - f.paid - f.discount > 0' . ($uptoDate ? ' AND f.due_on <= ?' : '') . ' ORDER BY f.due_on, h.sort_order, h.id';

        return $this->db->query($sql, $uptoDate ? [$enrollmentId, $uptoDate] : [$enrollmentId])->getResultArray();
    }

    /**
     * Late fine suggested for the months being paid: from Session months (fine amount, per day late or once a month).
     */
    public function fine(int $schoolId, int $sessionId, array $monthNos, string $payDate): float
    {
        if (! $monthNos) {
            return 0;
        }
        $fine = 0.0;
        foreach ($this->db->table('session_months')->where(['school_id' => $schoolId, 'session_id' => $sessionId])->whereIn('month_no', $monthNos)->get()->getResultArray() as $m) {
            if ((float) $m['fine_amount'] <= 0 || $payDate <= $m['due_date']) {
                continue;
            }
            $days  = (int) floor((strtotime($payDate) - strtotime($m['due_date'])) / 86400);
            $fine += $m['fine_type'] === 'daily' ? $days * (float) $m['fine_amount'] : (float) $m['fine_amount'];
        }

        return round($fine, 2);
    }

    public function nextReceiptNo(array $school, array $session, string $kind = 'fees'): string
    {
        $prefix = $school['code'] . match ($kind) { 'transport' => '/T/', 'carry' => '/CF/', 'activity' => '/A/', default => '/R/' } . $session['short_code'] . '/';
        $row    = $this->db->query('SELECT MAX(CAST(SUBSTRING(receipt_no, ?) AS UNSIGNED)) n FROM fee_payments WHERE school_id = ? AND receipt_no LIKE ?',
            [strlen($prefix) + 1, $school['id'], $prefix . '%'])->getRow();

        return $prefix . str_pad((string) (((int) ($row->n ?? 0)) + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Take a payment. $lines: [student_fee_id => ['pay' => x, 'discount' => y]].
     * $o: paid_on, mode, reference, fine, adjustment, note. Returns the payment id.
     */
    public function pay(array $school, array $session, int $enrollmentId, array $lines, array $o, int $by): int
    {
        try {
            return $this->payLocked($school, $session, $enrollmentId, $lines, $o, $by);
        } catch (\Throwable $e) {
            if ($this->db->transDepth > 0) {   // a check failed inside the transaction: undo and close it
                $this->db->transRollback();
            }
            $this->db->transException(false);
            throw $e;
        }
    }

    protected function payLocked(array $school, array $session, int $enrollmentId, array $lines, array $o, int $by): int
    {
        $kind = ($o['kind'] ?? 'fees') === 'transport' ? 'transport' : 'fees';
        $ids = array_values(array_filter(array_map('intval', array_keys($lines))));
        $this->db->transException(true)->transStart();
        // lock the lines so two counters can't collect the same month at once
        $rows = $ids ? array_column($this->db->query('SELECT * FROM student_fees WHERE enrollment_id = ? AND id IN (' . implode(',', $ids) . ') FOR UPDATE', [$enrollmentId])->getResultArray(), null, 'id') : [];
        $heads = 0.0;
        $disc  = 0.0;
        $apply = [];
        foreach ($lines as $id => $l) {
            $id  = (int) $id;
            $pay = round(max(0, (float) ($l['pay'] ?? 0)), 2);
            $dis = round(max(0, (float) ($l['discount'] ?? 0)), 2);
            if (! isset($rows[$id]) || ($pay == 0.0 && $dis == 0.0)) {
                continue;
            }
            $due = round((float) $rows[$id]['amount'] - (float) $rows[$id]['concession'] - (float) $rows[$id]['paid'] - (float) $rows[$id]['discount'], 2);
            if ($pay + $dis > $due + 0.001) {
                throw new RuntimeException('Paying plus discount can’t be more than the amount due on a line (₹' . number_format($due, 2) . ').');
            }
            $apply[$id] = [$pay, $dis];
            $heads += $pay;
            $disc  += $dis;
        }
        $fine = round(max(0, (float) ($o['fine'] ?? 0)), 2);
        $adj  = round(max(0, (float) ($o['adjustment'] ?? 0)), 2);
        if (! $apply && $fine <= 0) {
            throw new RuntimeException('Enter an amount to pay on at least one line.');
        }
        $net = round($heads + $fine - $adj, 2);
        if ($net < 0) {
            throw new RuntimeException('The adjustment can’t be more than the amount received.');
        }

        $this->db->query('SELECT id FROM schools WHERE id = ? FOR UPDATE', [$school['id']]);   // one receipt number at a time per school
        $this->db->table('fee_payments')->insert([
            'receipt_no' => $this->nextReceiptNo($school, $session, $kind), 'kind' => $kind, 'school_id' => $school['id'], 'enrollment_id' => $enrollmentId, 'session_id' => $session['id'],
            'txn_no' => 'TRN' . date('YmdHis') . random_int(100, 999), 'amount' => $net, 'heads_amount' => $heads, 'discount' => $disc, 'fine' => $fine, 'adjustment' => $adj,
            'paid_on' => $o['paid_on'], 'mode' => $o['mode'], 'reference' => ($o['reference'] ?? '') ?: null, 'note' => ($o['note'] ?? '') ?: null, 'created_by' => $by,
        ]);
        $pid = (int) $this->db->insertID();
        foreach ($apply as $id => [$pay, $dis]) {
            $this->db->query('UPDATE student_fees SET paid = paid + ?, discount = discount + ? WHERE id = ?', [$pay, $dis, $id]);
            $this->db->table('fee_receipt_lines')->insert(['payment_id' => $pid, 'student_fee_id' => $id, 'fee_head_id' => $rows[$id]['fee_head_id'], 'month_no' => $rows[$id]['month_no'],
                'paid' => $pay, 'discount' => $dis]);
        }
        $this->db->transComplete();
        $this->db->transException(false);

        return $pid;
    }

    /** Cancel a receipt: its amounts go back to due */
    public function cancel(int $schoolId, int $paymentId, string $reason, int $by): array
    {
        $this->db->transStart();
        $p = $this->db->query('SELECT * FROM fee_payments WHERE id = ? AND school_id = ? FOR UPDATE', [$paymentId, $schoolId])->getRowArray();
        if (! $p || $p['status'] === 'Cancelled') {
            $this->db->transRollback();
            throw new RuntimeException('Receipt not found or already cancelled.');
        }
        if (mb_strlen(trim($reason)) < 3) {
            $this->db->transRollback();
            throw new RuntimeException('Write the reason for cancelling the receipt.');
        }
        if ($p['mode'] === self::CARRY_MODE && $reason !== self::CARRY_UNDO) {
            $this->db->transRollback();
            throw new RuntimeException('This is a carry-forward of unpaid fees to the next session. Undo it from Promotion History instead.');
        }
        foreach ($this->db->table('fee_receipt_lines')->where('payment_id', $paymentId)->get()->getResultArray() as $l) {
            $this->db->query('UPDATE student_fees SET paid = GREATEST(0, paid - ?), discount = GREATEST(0, discount - ?) WHERE id = ?', [$l['paid'], $l['discount'], $l['student_fee_id']]);
        }
        $this->db->table('fee_payments')->where('id', $paymentId)->update(['status' => 'Cancelled', 'cancel_reason' => $reason ?: null, 'cancelled_by' => $by, 'cancelled_at' => date('Y-m-d H:i:s')]);
        if (($p['kind'] ?? '') === 'activity') {   // the activity can be paid again
            $this->db->table('activity_payments')->where('payment_id', $paymentId)->update(['status' => 'cancelled', 'live' => null]);
        }
        $this->db->transComplete();

        return $p;
    }

    /** Overdue amount of an enrollment today (lines due up to today) */
    public static function dueSql(string $enrollmentCol = 'e.id'): string
    {
        return '(SELECT COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) FROM student_fees f WHERE f.enrollment_id = ' . $enrollmentCol . ' AND f.due_on <= CURDATE())';
    }

    /** 12345.50 → "Twelve Thousand Three Hundred Forty Five Rupees and Fifty Paise Only" (Indian system) */
    public static function words(float $n): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $two  = static fn (int $x) => $x < 20 ? $ones[$x] : trim($tens[intdiv($x, 10)] . ' ' . $ones[$x % 10]);
        $three = static fn (int $x) => trim(($x >= 100 ? $ones[intdiv($x, 100)] . ' Hundred ' : '') . $two($x % 100));
        $rs = (int) floor($n);
        $ps = (int) round(($n - $rs) * 100);
        if ($rs === 0 && $ps === 0) {
            return 'Zero Rupees Only';
        }
        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand']] as [$v, $w]) {
            if ($rs >= $v) {
                $parts[] = ($v === 10000000 ? self::words((float) intdiv($rs, $v)) : $two(intdiv($rs, $v))) . ' ' . $w;
                $rs %= $v;
            }
        }
        if ($rs) {
            $parts[] = $three($rs);
        }
        $out = trim(str_replace(' Rupees Only', '', implode(' ', $parts)));

        return trim(($out !== '' ? $out . ' Rupees' : '') . ($ps ? ($out !== '' ? ' and ' : '') . $two($ps) . ' Paise' : '')) . ' Only';
    }
}
