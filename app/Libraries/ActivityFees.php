<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Optional activity fees, shared by the office (collect, verify) and the parent panel (pay by UPI).
 * Receipts go into fee_payments with kind "activity", so they appear in Fee Receipts, the day's collection and
 * the parent's payments. activity_payments.live makes sure a student pays an activity only once.
 */
class ActivityFees
{
    public const MODES = ['Cash', 'UPI', 'Card', 'Cheque', 'Bank transfer', 'DD'];

    public function __construct(private BaseConnection $db, private array $school)
    {
    }

    /** Payment window state for an activity row */
    public static function window(array $a): string
    {
        $t = date('Y-m-d');
        if (! $a['active']) {
            return 'off';
        }

        return $t < $a['pay_from'] ? 'soon' : ($t > $a['pay_till'] ? 'closed' : 'open');
    }

    /** The enrollment with class, for receipts and checks */
    public function enrollment(int $id): ?array
    {
        return $this->db->query('SELECT e.*, st.name, st.admission_no, st.father_name, st.father_phone, st.status student_status, c.name class_name, sec.name section, a.label session_label, a.short_code
            FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id JOIN academic_sessions a ON a.id = e.session_id
            WHERE e.id = ? AND e.school_id = ?' . Permissions::scopeSql('e.section_id'), [$id, $this->school['id']])->getRowArray() ?: null;
    }

    /** Activities this student can take (their session and class), with the fee and what has happened so far */
    public function forStudent(array $e, bool $onlyActive = false): array
    {
        $rows = $this->db->query('SELECT a.*, f.amount fee,
                (SELECT COUNT(*) FROM activity_payments x WHERE x.activity_id = a.id AND x.live = 1) taken
            FROM activities a JOIN activity_fees f ON f.activity_id = a.id AND f.class_id = ?
            WHERE a.school_id = ? AND a.session_id = ?' . ($onlyActive ? ' AND a.active = 1' : '') . ' ORDER BY a.pay_till < CURDATE(), a.starts_on, a.name',
            [$e['class_id'], $this->school['id'], $e['session_id']])->getResultArray();
        if (! $rows) {
            return [];
        }
        $pays = [];
        foreach ($this->db->query('SELECT ap.*, p.receipt_no, p.paid_on FROM activity_payments ap LEFT JOIN fee_payments p ON p.id = ap.payment_id WHERE ap.enrollment_id = ? ORDER BY ap.id', [$e['id']])->getResultArray() as $p) {
            $pays[$p['activity_id']] = $p;   // the latest one per activity
        }
        foreach ($rows as &$r) {
            $r['window'] = self::window($r);
            $r['pay']    = $pays[$r['id']] ?? null;
            $r['full']   = $r['seats'] && (int) $r['taken'] >= (int) $r['seats'];
            $r['ext']    = $this->db->table('activity_extensions')->where('activity_id', $r['id'])->orderBy('id')->get()->getResultArray();
        }

        return $rows;
    }

    /**
     * Office collection: one receipt for several activities. $items: [['activity_id' => , 'discount' => , 'reason' => ], …]
     * Returns the fee_payments id.
     */
    public function collect(int $enrollmentId, array $items, string $mode, ?string $ref, string $date, ?string $note, int $by, bool $allowClosed = false): int
    {
        $e = $this->enrollment($enrollmentId) ?? throw new RuntimeException('Student not found.');
        if (! in_array($mode, self::MODES, true)) {
            throw new RuntimeException('Choose the payment mode.');
        }
        if (! $items) {
            throw new RuntimeException('Tick at least one activity.');
        }
        $acts = array_column($this->forStudent($e), null, 'id');
        $this->db->transBegin();
        try {
            $this->db->query('SELECT id FROM schools WHERE id = ? FOR UPDATE', [$this->school['id']]);   // one receipt number at a time
            $lines = [];
            $gross = $disc = 0.0;
            foreach ($items as $it) {
                $a = $acts[(int) ($it['activity_id'] ?? 0)] ?? throw new RuntimeException('That activity is not for this student’s class.');
                if (! $a['active']) {
                    throw new RuntimeException("{$a['name']} is switched off.");
                }
                if ($a['window'] !== 'open' && ! $allowClosed) {
                    throw new RuntimeException("Payment for {$a['name']} is " . ($a['window'] === 'soon' ? 'not open yet' : 'closed') . '. Extend the payment date to collect.');
                }
                if ($this->db->query('SELECT id FROM activity_payments WHERE activity_id = ? AND enrollment_id = ? AND live = 1 FOR UPDATE', [$a['id'], $e['id']])->getRow()) {
                    throw new RuntimeException("{$a['name']} is already paid (or a parent's payment is waiting to be verified) for {$e['name']}.");
                }
                if ($a['seats'] && (int) $this->db->query('SELECT COUNT(*) n FROM activity_payments WHERE activity_id = ? AND live = 1', [$a['id']])->getRow()->n >= (int) $a['seats']) {
                    throw new RuntimeException("{$a['name']} is full ({$a['seats']} seats).");
                }
                $fee = (float) $a['fee'];
                $d   = round(min($fee, max(0, (float) ($it['discount'] ?? 0))), 2);
                $lines[] = ['a' => $a, 'fee' => $fee, 'disc' => $d, 'reason' => mb_substr(trim((string) ($it['reason'] ?? '')), 0, 120) ?: null];
                $gross += $fee;
                $disc  += $d;
            }
            $net = round($gross - $disc, 2);
            $no  = (new Fees())->nextReceiptNo($this->school, ['short_code' => $e['short_code']], 'activity');
            $this->db->table('fee_payments')->insert(['receipt_no' => $no, 'kind' => 'activity', 'school_id' => $this->school['id'], 'enrollment_id' => $e['id'], 'session_id' => $e['session_id'],
                'amount' => $net, 'heads_amount' => $gross, 'discount' => $disc, 'paid_on' => $date, 'mode' => $mode, 'reference' => $ref ?: null, 'note' => $note ?: null, 'created_by' => $by]);
            $pid = (int) $this->db->insertID();
            foreach ($lines as $l) {
                $this->db->table('activity_payments')->insert(['school_id' => $this->school['id'], 'activity_id' => $l['a']['id'], 'enrollment_id' => $e['id'], 'payment_id' => $pid,
                    'fee' => $l['fee'], 'discount' => $l['disc'], 'discount_reason' => $l['reason'], 'net' => round($l['fee'] - $l['disc'], 2), 'status' => 'paid', 'live' => 1,
                    'source' => 'office', 'mode' => $mode, 'utr' => $ref ?: null, 'submitted_by' => $by, 'verified_by' => $by, 'verified_at' => date('Y-m-d H:i:s')]);
            }
            $this->db->transCommit();

            return $pid;
        } catch (\Throwable $ex) {
            $this->db->transRollback();
            if ($ex instanceof \mysqli_sql_exception || $ex instanceof \CodeIgniter\Database\Exceptions\DatabaseException) {
                throw new RuntimeException('This activity was just paid for this student. Reload the page.');
            }
            throw $ex;
        }
    }

    /** Parent paid by UPI: saves the transaction ID (and screenshot) for the office to verify */
    public function parentSubmit(array $e, int $activityId, string $utr, ?UploadedFile $file, int $by): void
    {
        $a = array_column($this->forStudent($e, true), null, 'id')[$activityId] ?? throw new RuntimeException('This activity is not open for your child.');
        if (! $a['parent_pay']) {
            throw new RuntimeException('Please pay this activity fee at the school office.');
        }
        if ($a['window'] !== 'open') {
            throw new RuntimeException($a['window'] === 'soon' ? 'Payment opens on ' . date('d M Y', strtotime($a['pay_from'])) . '.' : 'The last date to pay was ' . date('d M Y', strtotime($a['pay_till'])) . '.');
        }
        if ($a['full']) {
            throw new RuntimeException('All seats are taken.');
        }
        $utr = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $utr));
        if (strlen($utr) < 6 || strlen($utr) > 30) {
            throw new RuntimeException('Enter the UPI transaction / UTR number from your payment app (usually 12 digits).');
        }
        if ($this->db->table('activity_payments')->where(['school_id' => $this->school['id'], 'utr' => $utr])->whereIn('status', ['pending', 'paid'])->countAllResults()) {
            throw new RuntimeException('This transaction number was already used.');
        }
        $proof = null;
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid() || $file->getSize() > 5 * 1024 * 1024) {
                throw new RuntimeException('The screenshot can be at most 5 MB.');
            }
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
            $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime] ?? null;
            if (! $ext || ($ext !== 'pdf' && ! @getimagesize($file->getTempName()))) {
                throw new RuntimeException('Upload the screenshot as a photo (JPG, PNG) or PDF.');
            }
            $dir = 'activity/' . $this->school['id'] . '/' . date('Y');
            if (! is_dir(WRITEPATH . 'uploads/' . $dir)) {
                mkdir(WRITEPATH . 'uploads/' . $dir, 0775, true);
            }
            $proof = ['proof_path' => $dir . '/' . bin2hex(random_bytes(16)) . '.' . $ext, 'proof_mime' => $mime];
            copy($file->getTempName(), WRITEPATH . 'uploads/' . $proof['proof_path']);
        }
        try {
            $this->db->table('activity_payments')->insert(($proof ?? []) + ['school_id' => $this->school['id'], 'activity_id' => $a['id'], 'enrollment_id' => $e['id'], 'fee' => $a['fee'], 'net' => $a['fee'],
                'status' => 'pending', 'live' => 1, 'source' => 'parent', 'mode' => 'UPI', 'utr' => $utr, 'submitted_by' => $by]);
        } catch (\Throwable $ex) {
            throw new RuntimeException('A payment for this activity is already saved.');
        }
    }

    /** Office accepts a parent's UPI payment: makes the receipt */
    public function verify(int $apId, int $by, ?string $date = null): int
    {
        $this->db->transBegin();
        $ap = $this->db->query('SELECT * FROM activity_payments WHERE id = ? AND school_id = ? FOR UPDATE', [$apId, $this->school['id']])->getRowArray();
        if (! $ap || $ap['status'] !== 'pending') {
            $this->db->transRollback();
            throw new RuntimeException('This payment is not waiting for verification.');
        }
        $e = $this->enrollment((int) $ap['enrollment_id']);
        $this->db->query('SELECT id FROM schools WHERE id = ? FOR UPDATE', [$this->school['id']]);
        $no = (new Fees())->nextReceiptNo($this->school, ['short_code' => $e['short_code']], 'activity');
        $this->db->table('fee_payments')->insert(['receipt_no' => $no, 'kind' => 'activity', 'school_id' => $this->school['id'], 'enrollment_id' => $e['id'], 'session_id' => $e['session_id'],
            'amount' => $ap['net'], 'heads_amount' => $ap['fee'], 'discount' => 0, 'paid_on' => $date ?: substr($ap['submitted_at'], 0, 10), 'mode' => 'UPI', 'reference' => $ap['utr'],
            'note' => 'Paid by parent online', 'created_by' => $by]);
        $pid = (int) $this->db->insertID();
        $this->db->table('activity_payments')->where('id', $apId)->update(['status' => 'paid', 'payment_id' => $pid, 'verified_by' => $by, 'verified_at' => date('Y-m-d H:i:s')]);
        $this->db->transCommit();

        return $pid;
    }

    public function reject(int $apId, string $reason, int $by): void
    {
        $ap = $this->db->table('activity_payments')->where(['id' => $apId, 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $ap || $ap['status'] !== 'pending') {
            throw new RuntimeException('This payment is not waiting for verification.');
        }
        if (mb_strlen(trim($reason)) < 3) {
            throw new RuntimeException('Write why (the parent sees it).');
        }
        $this->db->table('activity_payments')->where('id', $apId)->update(['status' => 'rejected', 'live' => null, 'reject_reason' => mb_substr(trim($reason), 0, 255), 'verified_by' => $by, 'verified_at' => date('Y-m-d H:i:s')]);
    }

    /** UPI deep link that opens the parent's payment app with the amount filled in */
    public function upiLink(float $amount, string $note): ?string
    {
        if (empty($this->school['upi_id'])) {
            return null;
        }

        return 'upi://pay?' . http_build_query(['pa' => $this->school['upi_id'], 'pn' => $this->school['upi_name'] ?: $this->school['name'], 'am' => number_format($amount, 2, '.', ''), 'cu' => 'INR', 'tn' => mb_substr($note, 0, 60)], '', '&', PHP_QUERY_RFC3986);
    }
}
