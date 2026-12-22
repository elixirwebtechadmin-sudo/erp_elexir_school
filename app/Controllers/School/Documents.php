<?php

namespace App\Controllers\School;

/**
 * Student certificates: Transfer Certificate (TC), bonafide, travel NOC and fee defaulter notice.
 * Each one gets a serial number per school and type (TC/2026/0001), is kept with what was printed, and can be reprinted.
 * Issuing a TC marks the student as left and switches their login off; cancelling it brings them back.
 */
class Documents extends BaseSchool
{
    public const TYPES = [
        'tc'         => ['Transfer Certificate', 'TC'],
        'bonafide'   => ['Bonafide Certificate', 'BON'],
        'travel_noc' => ['Travel NOC', 'NOC'],
        'defaulter'  => ['Fee Defaulter Notice', 'DEF'],
    ];
    public const TC_REASONS = ['Parent’s transfer', 'Change of school', 'Completed school', 'Shifting to another city', 'Financial reasons', 'Health reasons', 'Other'];
    public const CONDUCT    = ['Excellent', 'Very good', 'Good', 'Satisfactory'];

    /** Overdue fee of an enrollment: heads due up to today, minus everything paid */
    public static function dues(int $enrollmentId): array
    {
        $db    = db_connect();
        $heads = $db->query('SELECT h.name, SUM(f.amount - f.concession - f.paid - f.discount) amount, MAX(f.due_on) last_due FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id
            WHERE f.enrollment_id = ? AND f.due_on <= CURDATE() GROUP BY h.id, h.name HAVING amount > 0 ORDER BY h.sort_order, h.name', [$enrollmentId])->getResultArray();
        $t      = $db->query('SELECT COALESCE(SUM(amount - concession), 0) billed, COALESCE(SUM(paid + discount), 0) paid FROM student_fees WHERE enrollment_id = ? AND due_on <= CURDATE()', [$enrollmentId])->getRowArray();
        $billed = (float) $t['billed'];
        $paid   = (float) $t['paid'];
        return ['heads' => $heads, 'billed' => $billed, 'paid' => $paid, 'due' => max(0, round($billed - $paid, 2))];
    }

    protected function student(int $id): ?array
    {
        return $this->db->table('students')->where(['id' => $id, 'school_id' => $this->school['id']])->get()->getRowArray();
    }

    protected function enrollment(int $studentId): ?array
    {
        // current session first, else the latest one
        return $this->db->query('SELECT e.*, c.name class_name, sec.name section, a.label session_label FROM student_enrollments e
            JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id JOIN academic_sessions a ON a.id = e.session_id
            WHERE e.student_id = ? ORDER BY (e.session_id = ?) DESC, a.start_year DESC LIMIT 1', [$studentId, (int) ($this->session['id'] ?? 0)])->getRowArray();
    }

    protected function nextSerial(string $type): string
    {
        $prefix = self::TYPES[$type][1] . '/' . date('Y') . '/';
        $row    = $this->db->query('SELECT MAX(CAST(SUBSTRING(serial_no, ?) AS UNSIGNED)) n FROM student_documents WHERE school_id = ? AND type = ? AND serial_no LIKE ?',
            [strlen($prefix) + 1, $this->school['id'], $type, $prefix . '%'])->getRow();

        return $prefix . str_pad((string) (((int) ($row->n ?? 0)) + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Issue a certificate from the student's page, then open it for printing */
    public function issue(string $slug, int $studentId)
    {
        $st   = $this->student($studentId);
        $type = (string) $this->request->getPost('type');
        if (! $st || ! isset(self::TYPES[$type])) {
            return redirect()->back()->with('error', 'Student or certificate type not found.');
        }
        $back = redirect()->to($this->url('students/' . $studentId) . '#documents');
        $enr  = $this->enrollment($studentId);
        $p    = array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $this->request->getPost());
        $date = static fn ($v) => $v && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
        $text = static fn ($v, int $max = 150) => mb_substr(strip_tags((string) $v), 0, $max);

        switch ($type) {
            case 'tc':
                if (in_array($st['status'], ['Left', 'Alumni'], true)) {
                    return $back->with('error', 'A TC is already issued to ' . $st['name'] . '. Reprint it from the list below, or cancel it first.');
                }
                $dep = Deposits::held($this->db, (int) $this->school['id'], [(int) $studentId])[(int) $studentId] ?? null;
                if ($dep && $dep['held'] > 0) {
                    return $back->with('error', 'Security deposit of ₹' . number_format($dep['held'], 2) . ' is still held for ' . $st['name'] . '. Settle it in Fee Management → Security Deposit Refund (pay back / adjust against fees), then issue the TC.');
                }
                $leave = $date($p['leaving_date'] ?? '');
                if (! $leave || $leave < $st['admitted_on']) {
                    return $back->with('error', 'Enter a leaving date on or after the admission date (' . d_fmt($st['admitted_on']) . ').');
                }
                $reason = in_array($p['reason'] ?? '', self::TC_REASONS, true) ? $p['reason'] : null;
                if (! $reason) {
                    return $back->with('error', 'Choose the reason for leaving.');
                }
                $details = [
                    'leaving_date' => $leave, 'reason' => $reason === 'Other' ? ($text($p['reason_other'] ?? '') ?: 'Other') : $reason,
                    'class_studied' => $enr ? 'Class ' . $enr['class_name'] . '-' . $enr['section'] . ' (' . $enr['session_label'] . ')' : '—',
                    'promotion' => in_array($p['promotion'] ?? '', ['Yes', 'No', 'Not applicable'], true) ? $p['promotion'] : 'Not applicable',
                    'promoted_to' => $text($p['promoted_to'] ?? '', 40),
                    'conduct' => in_array($p['conduct'] ?? '', self::CONDUCT, true) ? $p['conduct'] : 'Good',
                    'fees_paid_upto' => $text($p['fees_paid_upto'] ?? '', 40), 'applied_on' => $date($p['applied_on'] ?? '') ?: date('Y-m-d'),
                    'remarks' => $text($p['remarks'] ?? '', 255),
                ];
                break;
            case 'bonafide':
                $purpose = $text($p['purpose'] ?? '');
                if ($purpose === '') {
                    return $back->with('error', 'Enter the purpose of the bonafide certificate (e.g. bank account, scholarship, passport).');
                }
                if (! $enr || $st['status'] !== 'Active') {
                    return $back->with('error', 'A bonafide certificate is only for students studying now.');
                }
                $details = ['purpose' => $purpose, 'class' => 'Class ' . $enr['class_name'] . '-' . $enr['section'], 'session' => $enr['session_label']];
                break;
            case 'travel_noc':
                $from = $date($p['from_date'] ?? '');
                $to   = $date($p['to_date'] ?? '');
                $dest = $text($p['destination'] ?? '', 120);
                if ($dest === '' || ! $from || ! $to || $to < $from) {
                    return $back->with('error', 'Enter the destination and a travel period (the return date can’t be before the start).');
                }
                if (! $enr || $st['status'] !== 'Active') {
                    return $back->with('error', 'A travel NOC is only for students studying now.');
                }
                $details = ['destination' => $dest, 'from_date' => $from, 'to_date' => $to, 'purpose' => $text($p['purpose'] ?? '') ?: 'Family travel',
                    'accompanied_by' => $text($p['accompanied_by'] ?? '', 120) ?: 'Parents', 'class' => 'Class ' . $enr['class_name'] . '-' . $enr['section'], 'session' => $enr['session_label']];
                break;
            default:   // defaulter
                if (! $enr) {
                    return $back->with('error', 'This student has no class this session.');
                }
                $dues = self::dues((int) $enr['id']);
                if ($dues['due'] <= 0) {
                    return $back->with('info', $st['name'] . ' has no overdue fees, so no defaulter notice is needed.');
                }
                $payBy = $date($p['pay_by'] ?? '') ?: date('Y-m-d', strtotime('+7 days'));
                $details = ['due' => $dues['due'], 'billed' => $dues['billed'], 'paid' => $dues['paid'], 'heads' => $dues['heads'], 'pay_by' => $payBy,
                    'note' => $text($p['note'] ?? '', 255), 'class' => 'Class ' . $enr['class_name'] . '-' . $enr['section'], 'session' => $enr['session_label']];
        }

        $this->db->transStart();
        $serial = $this->nextSerial($type);
        $this->db->table('student_documents')->insert(['school_id' => $this->school['id'], 'student_id' => $studentId, 'session_id' => $enr['session_id'] ?? null,
            'type' => $type, 'serial_no' => $serial, 'issued_on' => date('Y-m-d'), 'details' => json_encode($details, JSON_UNESCAPED_UNICODE), 'issued_by' => $this->me['id']]);
        $docId = (int) $this->db->insertID();
        if ($type === 'tc') {   // the student leaves: status, current class and login
            $this->db->table('students')->where('id', $studentId)->update(['status' => 'Left', 'status_note' => 'TC ' . $serial . ' issued on ' . date('d M Y')]);
            if ($enr) {
                $this->db->table('student_enrollments')->where('id', $enr['id'])->update(['status' => 'Left']);
            }
            if ($st['user_id']) {
                $this->db->table('users')->where('id', $st['user_id'])->update(['status' => 'Inactive']);
            }
        }
        $this->db->transComplete();

        return redirect()->to($this->url('students/documents/' . $docId))->with('success', self::TYPES[$type][0] . ' ' . $serial . ' issued' . ($type === 'tc' ? '. ' . $st['name'] . ' is marked as left and their login is off.' : '.'));
    }

    public function print(string $slug, int $docId)
    {
        $doc = $this->db->table('student_documents')->where(['id' => $docId, 'school_id' => $this->school['id']])->get()->getRowArray()
            ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Document not found');
        $doc['details'] = json_decode((string) $doc['details'], true) ?: [];
        $st = $this->db->table('students st')->select('st.*, u.username')->join('users u', 'u.id = st.user_id', 'left')->where('st.id', $doc['student_id'])->get()->getRowArray();

        return view('school/admin/print_document', ['school' => $this->school, 'type' => $doc['type'], 'doc' => $doc, 'st' => $st, 'cur' => $this->enrollment((int) $st['id']),
            'session' => $this->session, 'back' => $this->url('students/' . $st['id']) . '#documents',
            'issuer' => $this->db->table('users')->select('name')->where('id', $doc['issued_by'])->get()->getRow()->name ?? '']);
    }

    /** Cancel a certificate (stays in the register, marked cancelled). Cancelling a TC brings the student back. */
    public function cancel(string $slug, int $docId)
    {
        $doc = $this->db->table('student_documents')->where(['id' => $docId, 'school_id' => $this->school['id'], 'cancelled' => 0])->get()->getRowArray();
        if (! $doc) {
            return redirect()->back()->with('error', 'Document not found or already cancelled.');
        }
        $st = $this->student((int) $doc['student_id']);
        $this->db->transStart();
        $this->db->table('student_documents')->where('id', $docId)->update(['cancelled' => 1]);
        $msg = self::TYPES[$doc['type']][0] . ' ' . $doc['serial_no'] . ' cancelled.';
        if ($doc['type'] === 'tc' && $st['status'] === 'Left') {
            $this->db->table('students')->where('id', $st['id'])->update(['status' => 'Active', 'status_note' => null]);
            if ($doc['session_id']) {
                $this->db->table('student_enrollments')->where(['student_id' => $st['id'], 'session_id' => $doc['session_id'], 'status' => 'Left'])->update(['status' => 'Studying']);
            }
            if ($st['user_id']) {
                $this->db->table('users')->where('id', $st['user_id'])->update(['status' => 'Active']);
            }
            $msg .= ' ' . $st['name'] . ' is studying again and can sign in.';
        }
        $this->db->transComplete();

        return redirect()->to($this->url('students/' . $doc['student_id']) . '#documents')->with('success', $msg);
    }
}
