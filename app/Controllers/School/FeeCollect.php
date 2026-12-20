<?php

namespace App\Controllers\School;

use App\Libraries\Fees;
use App\Libraries\ServerTable;
use RuntimeException;

/**
 * Fee Management → Collect Fee: find a student, see their bill month by month, change one student's fees,
 * take a payment (part payments, discount, late fine, mode), print and cancel receipts.
 */
class FeeCollect extends BaseSchool
{
    public const MODES = ['Cash', 'UPI', 'Cheque', 'Bank Transfer', 'Card', 'DD'];

    protected Fees $fees;

    protected function fees(): Fees
    {
        return $this->fees ??= new Fees();
    }

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    public function index(string $slug)
    {
        return $this->render('fee_collect', ['title' => 'Collect fee', 'page' => 'fee-collect',
            'classes' => $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray()]);
    }

    /** Students of the current session with their fee totals (server-side) */
    public function list(string $slug)
    {
        $ses = (int) ($this->session['id'] ?? 0);
        $sel = 'e.id, st.id student_id, st.name, st.admission_no, st.father_name, st.father_phone, st.photo_url, e.roll_no, c.name class_name, sec.name section, e.concession_on,
            (SELECT COALESCE(SUM(f.amount - f.concession), 0) FROM student_fees f WHERE f.enrollment_id = e.id) total,
            (SELECT COALESCE(SUM(f.paid + f.discount), 0) FROM student_fees f WHERE f.enrollment_id = e.id) paid,
            ' . Fees::dueSql('e.id') . ' due';
        $b = $this->db->table('student_enrollments e')->select($sel, false)
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => $ses])->whereIn('st.status', ['Active', 'Inactive']);
        \App\Libraries\Permissions::scope($b, 'e.section_id');
        if ($cls = (int) $this->request->getGet('class')) {
            $b->where('e.class_id', $cls);
        }

        return ServerTable::respond($b, [
            'search'  => ['st.name', 'st.admission_no', 'st.father_name', 'st.father_phone', 'st.mother_phone'],
            'sort'    => ['name' => 'st.name', 'class_name' => 'c.sort_order', 'admission_no' => 'st.admission_no', 'due' => 'due'],
            'default' => ['c.sort_order, sec.name, e.roll_no', 'ASC'],
            'file'    => 'fees-' . strtolower($this->school['code']),
            'csv'     => ['Admission no.' => 'admission_no', 'Name' => 'name', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Roll' => 'roll_no', 'Father' => 'father_name',
                'Phone' => 'father_phone', 'Total fee' => 'total', 'Paid' => 'paid', 'Due today' => 'due'],
        ]);
    }

    protected function enrollment(int $id): ?array
    {
        $r = $this->db->query('SELECT e.*, st.name, st.admission_no, st.father_name, st.father_phone, st.mother_name, st.photo_url, st.hostel, st.admission_type, st.status student_status,
                c.name class_name, sec.name section, a.label session_label, a.short_code, ct.name concession_name
            FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            JOIN academic_sessions a ON a.id = e.session_id LEFT JOIN concession_types ct ON ct.id = e.concession_type_id
            WHERE e.id = ? AND e.school_id = ?' . \App\Libraries\Permissions::scopeSql('e.section_id'), [$id, $this->sid()])->getRowArray();
        return $r ? \App\Libraries\Permissions::maskRow($r) : null;
    }

    /** One student's bill: months, receipts, pay form */
    public function student(string $slug, int $id, string $mode = 'fees')
    {
        $e = $this->enrollment($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Student not found');
        $tr = $mode === 'transport';
        $th = (new \App\Libraries\Transport())->headId($this->sid());
        if (! $tr && ! $this->db->table('student_fees')->where('enrollment_id', $id)->where('fee_head_id <>', $th)->countAllResults()) {
            $this->fees()->generate($id);   // first visit: build the bill from the setup
        }
        $months  = $this->db->table('session_months')->where(['school_id' => $this->sid(), 'session_id' => $e['session_id']])->orderBy('position')->get()->getResultArray();
        $heads   = $this->db->query('SELECT sfh.*, h.name, h.for_old, h.for_new, h.hostel_only FROM student_fee_heads sfh JOIN fee_heads h ON h.id = sfh.fee_head_id
            WHERE sfh.enrollment_id = ? AND h.is_transport = 0 AND h.is_prev_due = 0 ORDER BY h.sort_order, h.id', [$id])->getResultArray();
        $receipts = $this->db->query('SELECT p.*, u.name by_name FROM fee_payments p LEFT JOIN users u ON u.id = p.created_by WHERE p.enrollment_id = ?' . ($tr ? " AND p.kind = 'transport'" : '') . ' ORDER BY p.paid_on DESC, p.id DESC', [$id])->getResultArray();
        $summary = $tr ? $this->db->query('SELECT f.month_no, MIN(f.due_on) due_on, SUM(f.amount) total, SUM(f.concession) concession, SUM(f.paid) paid, SUM(f.discount) discount,
                SUM(f.amount - f.concession - f.paid - f.discount) due FROM student_fees f WHERE f.enrollment_id = ? AND f.fee_head_id = ? GROUP BY f.month_no ORDER BY MIN(f.due_on)', [$id, $th])->getResultArray()
            : $this->fees()->summary($id);
        $open = $this->fees()->openLines($id);
        if ($tr) {
            $open = array_values(array_filter($open, static fn ($l) => (int) $l['fee_head_id'] === $th));
        }

        return $this->render('fee_student', ['title' => ($tr ? 'Transport fee · ' : 'Fees · ') . $e['name'], 'page' => $tr ? 'tr-collect' : 'fee-collect', 'mode' => $mode, 'e' => $e, 'summary' => $summary,
            'open' => $open, 'months' => $months, 'heads' => $heads, 'receipts' => $receipts, 'modes' => self::MODES, 'isNew' => $this->fees()->isNew($e + ['student_id' => $e['student_id']]),
            'transport' => $this->db->query('SELECT t.*, a.name area_name FROM student_transport t LEFT JOIN transport_areas a ON a.id = t.area_id WHERE t.enrollment_id = ?', [$id])->getRowArray(),
            'types' => $this->db->table('concession_types')->select('id, name')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray()]);
    }

    /** Transport Mgmt → Collect transport fee: the same bill page, showing transport months only */
    public function transportStudent(string $slug, int $id)
    {
        return $this->student($slug, $id, 'transport');
    }

    public function transportPay(string $slug, int $id)
    {
        return $this->pay($slug, $id, 'transport');
    }

    /** Take a payment, then open the receipt */
    public function pay(string $slug, int $id, string $kind = 'fees')
    {
        $e = $this->enrollment($id);
        if (! $e) {
            return redirect()->to($this->url('fees/collect'))->with('error', 'Student not found.');
        }
        $p    = $this->request->getPost();
        $date = (string) ($p['paid_on'] ?? '');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) {
            return redirect()->back()->with('error', 'Enter a payment date that is not in the future.');
        }
        if (! in_array($p['mode'] ?? '', self::MODES, true)) {
            return redirect()->back()->with('error', 'Choose the payment mode.');
        }
        if (in_array($p['mode'], ['Cheque', 'Bank Transfer', 'UPI', 'DD'], true) && trim((string) ($p['reference'] ?? '')) === '') {
            return redirect()->back()->with('error', 'Enter the ' . ($p['mode'] === 'Cheque' ? 'cheque number' : 'transaction / reference number') . ' for ' . $p['mode'] . '.');
        }
        $lines = [];
        foreach ((array) ($p['pay'] ?? []) as $lid => $v) {
            $lines[(int) $lid] = ['pay' => $v, 'discount' => $p['disc'][$lid] ?? 0];
        }
        $session = ['id' => $e['session_id'], 'short_code' => $e['short_code']];
        if ($kind === 'transport') {   // a transport receipt carries transport months only
            $th = (new \App\Libraries\Transport())->headId($this->sid());
            if ($lines && $this->db->table('student_fees')->where('enrollment_id', $id)->whereIn('id', array_keys($lines))->where('fee_head_id <>', $th)->countAllResults()) {
                return redirect()->back()->with('error', 'Only transport months can be collected here. Use Fee Management → Collect Fee for other fees.');
            }
        }
        try {
            $pid = $this->fees()->pay($this->school, $session, $id, $lines, ['paid_on' => $date, 'mode' => $p['mode'], 'reference' => mb_substr(trim((string) ($p['reference'] ?? '')), 0, 60),
                'fine' => $p['fine'] ?? 0, 'adjustment' => $p['adjustment'] ?? 0, 'note' => mb_substr(trim(strip_tags((string) ($p['note'] ?? ''))), 0, 255), 'kind' => $kind], (int) $this->me['id']);
        } catch (RuntimeException $ex) {
            return redirect()->back()->with('error', $ex->getMessage());
        }
        $r = $this->db->table('fee_payments')->select('receipt_no, amount')->where('id', $pid)->get()->getRow();

        return redirect()->to($this->url('fees/receipt/' . $pid))->with('success', 'Receipt ' . $r->receipt_no . ': ' . inr($r->amount) . ' received from ' . $e['name'] . '.');
    }

    public function receipt(string $slug, int $pid)
    {
        $p = $this->db->query('SELECT p.*, u.name by_name, cu.name cancelled_by_name FROM fee_payments p LEFT JOIN users u ON u.id = p.created_by LEFT JOIN users cu ON cu.id = p.cancelled_by
            WHERE p.id = ? AND p.school_id = ?', [$pid, $this->sid()])->getRowArray() ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Receipt not found');
        $e     = $this->enrollment((int) $p['enrollment_id']);
        $lines = $this->db->query('SELECT l.*, h.name head FROM fee_receipt_lines l JOIN fee_heads h ON h.id = l.fee_head_id WHERE l.payment_id = ? ORDER BY h.sort_order, l.month_no', [$pid])->getResultArray();
        // months in session order, for "Fee for: April – June"
        $order = array_column($this->db->table('session_months')->select('month_no, position')->where(['school_id' => $this->sid(), 'session_id' => $e['session_id']])->get()->getResultArray(), 'position', 'month_no');
        $balance = (float) $this->db->query('SELECT COALESCE(SUM(amount - concession - paid - discount), 0) d FROM student_fees WHERE enrollment_id = ?', [$e['id']])->getRow()->d;

        $acts = $p['kind'] === 'activity' ? $this->db->query('SELECT ap.*, a.name, a.starts_on, a.ends_on, a.category FROM activity_payments ap JOIN activities a ON a.id = ap.activity_id WHERE ap.payment_id = ? ORDER BY ap.id', [$pid])->getResultArray() : [];

        return view('school/fee_receipt', ['school' => $this->school, 'p' => $p, 'e' => $e, 'lines' => $lines, 'order' => $order, 'balance' => $balance, 'acts' => $acts,
            'back' => $p['kind'] === 'activity' ? $this->url('activities/collect?e=' . $e['id']) : $this->url(($p['kind'] === 'transport' ? 'transport/collect/' : 'fees/student/') . $e['id'])]);
    }

    public function cancel(string $slug, int $pid)
    {
        try {
            $p = $this->fees()->cancel($this->sid(), $pid, mb_substr(trim(strip_tags((string) $this->request->getPost('reason'))), 0, 255), (int) $this->me['id']);
        } catch (RuntimeException $ex) {
            return redirect()->back()->with('error', $ex->getMessage());
        }

        if (($p['kind'] ?? '') === 'activity') {
            return redirect()->to($this->url('activities/collect?e=' . $p['enrollment_id']))->with('success', 'Receipt ' . $p['receipt_no'] . ' cancelled. The activity can be paid again.');
        }

        return redirect()->to($this->url((($p['kind'] ?? 'fees') === 'transport' ? 'transport/collect/' : 'fees/student/') . $p['enrollment_id']))->with('success', 'Receipt ' . $p['receipt_no'] . ' cancelled. Its amount is due again.');
    }

    /** Change this student's yearly amount / concession per head (kept when the structure is applied again) */
    public function saveHeads(string $slug, int $id)
    {
        $e = $this->enrollment($id);
        if (! $e) {
            return redirect()->back()->with('error', 'Student not found.');
        }
        $amt = (array) $this->request->getPost('amount');
        $con = (array) $this->request->getPost('concession');
        $rem = (array) $this->request->getPost('remarks');
        $reset = (array) $this->request->getPost('reset');
        $this->db->transStart();
        foreach ($this->db->query('SELECT sfh.* FROM student_fee_heads sfh JOIN fee_heads h ON h.id = sfh.fee_head_id WHERE sfh.enrollment_id = ? AND h.is_prev_due = 0', [$id])->getResultArray() as $h) {   // Previous Due stays as carried
            $hid = $h['fee_head_id'];
            if (! empty($reset[$hid])) {   // back to the class structure
                $this->db->table('student_fee_heads')->where(['enrollment_id' => $id, 'fee_head_id' => $hid])->update(['is_custom' => 0, 'remarks' => null]);
                continue;
            }
            if (! isset($amt[$hid])) {
                continue;
            }
            $a = round(max(0, (float) $amt[$hid]), 2);
            $c = round(min($a, max(0, (float) ($con[$hid] ?? 0))), 2);
            $r = mb_substr(trim(strip_tags((string) ($rem[$hid] ?? ''))), 0, 150);
            if ($a != (float) $h['amount'] || $c != (float) $h['concession'] || $r !== (string) $h['remarks']) {
                $this->db->table('student_fee_heads')->where(['enrollment_id' => $id, 'fee_head_id' => $hid])
                    ->update(['amount' => $a, 'concession' => $c, 'concession_pct' => $a > 0 ? round($c * 100 / $a, 2) : 0, 'remarks' => $r ?: null, 'is_custom' => 1]);
            }
        }
        $this->db->transComplete();
        $this->fees()->generate($id);

        return redirect()->to($this->url('fees/student/' . $id))->with('success', 'Fees updated for ' . $e['name'] . '. Paid months are not changed.');
    }

    /** Concession on/off + type, and hostel, for one student (also used by the Student concession page as JSON) */
    public function options(string $slug, int $id)
    {
        $e = $this->enrollment($id);
        if (! $e) {
            return $this->reply(false, 'Student not found.');
        }
        $set = [];
        if (($v = $this->request->getPost('concession_on')) !== null) {
            $set['concession_on'] = (int) (bool) $v;
        }
        if (($v = $this->request->getPost('concession_type_id')) !== null) {
            $t = (int) $v;
            if ($t && ! $this->db->table('concession_types')->where(['id' => $t, 'school_id' => $this->sid()])->countAllResults()) {
                return $this->reply(false, 'Choose a concession type from the list.');
            }
            $set['concession_type_id'] = $t ?: null;
        }
        if ($set) {
            $this->db->table('student_enrollments')->where('id', $id)->update($set);
        }
        if (($v = $this->request->getPost('hostel')) !== null) {
            $v = (int) (bool) $v;
            if (! $v && $this->db->table('hostel_allocations')->where(['student_id' => $e['student_id'], 'status' => 'Active'])->countAllResults()) {
                return $this->reply(false, $e['name'] . ' has a hostel bed. Vacate the bed in Hostel Mgmt → Allocate Beds; it asks till which month to keep hostel fees.');
            }
            $this->db->table('students')->where('id', $e['student_id'])->update(['hostel' => $v]);
            $this->db->table('student_enrollments')->where('id', $id)->update(['hostel_to' => null] + ($v ? [] : ['hostel_from' => null]));
        }
        $this->fees()->generate($id);
        $x = $this->enrollment($id);

        return $this->reply(true, $x['name'] . ': ' . ($x['concession_on'] ? 'concession ' . ($x['concession_name'] ?: '(no type yet)') : 'no concession') . ($x['hostel'] ? ', hostel' : '') . '. Bill updated.', $id);
    }

    protected function reply(bool $ok, string $msg, ?int $id = null)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(($ok ? ['message' => $msg] : ['error' => $msg]) + ['csrf' => csrf_hash()]);
        }

        return redirect()->to($id ? $this->url('fees/student/' . $id) : $this->url('fees/collect'))->with($ok ? 'success' : 'error', $msg);
    }

    /** Rebuild this student's bill from the setup */
    public function regenerate(string $slug, int $id)
    {
        $n = $this->fees()->generate($id);

        return redirect()->to($this->url('fees/student/' . $id))->with('success', 'Bill updated from the fee setup (' . $n . ' lines). Paid lines and this student’s own changes are kept.');
    }
}
