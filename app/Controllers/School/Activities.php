<?php

namespace App\Controllers\School;

use App\Libraries\ActivityFees;
use App\Libraries\ServerTable;
use RuntimeException;

/** Activity fees: activities (dates, payment window, class-wise fee), office collection, parent UPI payments to verify, reports */
class Activities extends BaseSchool
{
    private function sid(): int
    {
        return (int) $this->school['id'];
    }

    private function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    private function lib(): ActivityFees
    {
        return new ActivityFees($this->db, $this->school);
    }

    private function date($v): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) && strtotime((string) $v) ? (string) $v : null;
    }

    private function classes(): array
    {
        return $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray();
    }

    private function activity(int $id): ?array
    {
        return $this->db->table('activities')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray() ?: null;
    }

    /* ------------------------------------------------------------- activities */

    public function index(string $slug)
    {
        $rows = $this->db->query('SELECT a.*, u.name created_by_name,
                (SELECT COUNT(*) FROM activity_payments p WHERE p.activity_id = a.id AND p.status = "paid") paid_n,
                (SELECT COALESCE(SUM(p.net), 0) FROM activity_payments p WHERE p.activity_id = a.id AND p.status = "paid") paid_amt,
                (SELECT COUNT(*) FROM activity_payments p WHERE p.activity_id = a.id AND p.status = "pending") pending_n
            FROM activities a LEFT JOIN users u ON u.id = a.created_by WHERE a.school_id = ? AND a.session_id = ? ORDER BY a.active DESC, a.pay_till < CURDATE(), a.starts_on DESC', [$this->sid(), $this->ses()])->getResultArray();
        foreach ($rows as &$r) {
            $r['fees']   = $this->db->table('activity_fees')->where('activity_id', $r['id'])->get()->getResultArray();
            $r['ext']    = $this->db->table('activity_extensions e')->select('e.*, u.name by_name')->join('users u', 'u.id = e.by_id', 'left')->where('e.activity_id', $r['id'])->orderBy('e.id')->get()->getResultArray();
            $r['window'] = ActivityFees::window($r);
            // students in the chosen classes this session = how many could join
            $cls = array_column($r['fees'], 'class_id');
            $r['eligible'] = $cls ? (int) $this->db->table('student_enrollments e')->join('students st', 'st.id = e.student_id')->where(['e.school_id' => $this->sid(), 'e.session_id' => $this->ses(), 'st.status' => 'Active'])->whereIn('e.class_id', $cls)->countAllResults() : 0;
        }

        return $this->render('activities', ['title' => 'Activities', 'page' => 'act-list', 'rows' => $rows, 'classes' => $this->classes()]);
    }

    public function save(string $slug)
    {
        $p  = $this->request->getPost();
        $id = (int) ($p['id'] ?? 0);
        $old = $id ? $this->activity($id) : null;
        if ($id && ! $old) {
            return $this->json(['error' => 'Activity not found.']);
        }
        $name = trim((string) ($p['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            return $this->json(['error' => 'Give the activity a name.']);
        }
        $d = [];
        foreach (['starts_on', 'ends_on', 'pay_from', 'pay_till'] as $k) {
            $d[$k] = $this->date($p[$k] ?? '');
            if (! $d[$k]) {
                return $this->json(['error' => 'Fill in all four dates: activity from / to and payment from / to.']);
            }
        }
        if ($d['ends_on'] < $d['starts_on']) {
            return $this->json(['error' => 'The activity ends before it starts.']);
        }
        if ($d['pay_till'] < $d['pay_from']) {
            return $this->json(['error' => 'The last date to pay is before payment opens.']);
        }
        $fees = json_decode((string) ($p['fees'] ?? '[]'), true);
        $valid = array_map('intval', array_column($this->classes(), 'id'));
        $clean = [];
        foreach ((array) $fees as $f) {
            $c = (int) ($f['class_id'] ?? 0);
            $amt = round((float) ($f['amount'] ?? 0), 2);
            if (in_array($c, $valid, true) && $amt > 0) {
                $clean[$c] = $amt;
            }
        }
        if (! $clean) {
            return $this->json(['error' => 'Tick at least one class and enter its fee.']);
        }
        // classes that already have payments can't be taken out
        if ($id) {
            $used = array_map('intval', array_column($this->db->query('SELECT DISTINCT e.class_id FROM activity_payments ap JOIN student_enrollments e ON e.id = ap.enrollment_id WHERE ap.activity_id = ? AND ap.live = 1', [$id])->getResultArray(), 'class_id'));
            if ($gone = array_diff($used, array_keys($clean))) {
                $n = array_column($this->classes(), 'name', 'id');

                return $this->json(['error' => 'Class ' . implode(', ', array_map(static fn ($c) => $n[$c] ?? $c, $gone)) . ' already has payments, so it must stay in the activity.']);
            }
        }
        $row = $d + ['name' => $name, 'category' => mb_substr(trim((string) ($p['category'] ?? '')), 0, 40) ?: null, 'description' => mb_substr(trim(strip_tags((string) ($p['description'] ?? ''))), 0, 2000) ?: null,
            'venue' => mb_substr(trim((string) ($p['venue'] ?? '')), 0, 120) ?: null, 'timing' => mb_substr(trim((string) ($p['timing'] ?? '')), 0, 80) ?: null,
            'seats' => (int) ($p['seats'] ?? 0) > 0 ? (int) $p['seats'] : null, 'parent_pay' => ! empty($p['parent_pay']) ? 1 : 0, 'active' => ($p['active'] ?? '1') === '0' ? 0 : 1];
        $this->db->transStart();
        if ($id) {
            if ($old['pay_till'] !== $row['pay_till']) {
                $this->db->table('activity_extensions')->insert(['activity_id' => $id, 'old_till' => $old['pay_till'], 'new_till' => $row['pay_till'], 'note' => 'Changed in the activity form', 'by_id' => $this->me['id']]);
            }
            $this->db->table('activities')->where('id', $id)->update($row);
            $this->db->table('activity_fees')->where('activity_id', $id)->delete();
        } else {
            $this->db->table('activities')->insert($row + ['school_id' => $this->sid(), 'session_id' => $this->ses(), 'created_by' => $this->me['id']]);
            $id = (int) $this->db->insertID();
        }
        $this->db->table('activity_fees')->insertBatch(array_map(static fn ($c, $a) => ['activity_id' => $id, 'class_id' => $c, 'amount' => $a], array_keys($clean), $clean));
        $this->db->transComplete();

        return $this->json(['ok' => true, 'message' => "Activity “{$name}” saved for " . count($clean) . ' class' . (count($clean) === 1 ? '' : 'es') . '.']);
    }

    public function extend(string $slug, string $id)
    {
        $a = $this->activity((int) $id);
        $to = $this->date($this->request->getPost('pay_till'));
        if (! $a) {
            return $this->json(['error' => 'Activity not found.']);
        }
        if (! $to || $to <= $a['pay_till']) {
            return $this->json(['error' => 'Choose a new last date after ' . date('d M Y', strtotime($a['pay_till'])) . '.']);
        }
        $this->db->table('activity_extensions')->insert(['activity_id' => $a['id'], 'old_till' => $a['pay_till'], 'new_till' => $to, 'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: null, 'by_id' => $this->me['id']]);
        $this->db->table('activities')->where('id', $a['id'])->update(['pay_till' => $to, 'active' => 1]);

        return $this->json(['ok' => true, 'message' => "Payment for {$a['name']} is now open till " . date('d M Y', strtotime($to)) . '.']);
    }

    public function delete(string $slug, string $id)
    {
        $a = $this->activity((int) $id);
        if (! $a) {
            return $this->json(['error' => 'Activity not found.']);
        }
        if ($this->db->table('activity_payments')->where('activity_id', $a['id'])->countAllResults()) {
            return $this->json(['error' => 'This activity has payments, so it can’t be deleted. Switch it off instead.']);
        }
        $this->db->table('activities')->where('id', $a['id'])->delete();

        return $this->json(['ok' => true, 'message' => "Activity “{$a['name']}” deleted."]);
    }

    public function upi(string $slug)
    {
        $upi = trim((string) $this->request->getPost('upi_id'));
        if ($upi !== '' && ! preg_match('/^[\w.\-]{2,256}@[A-Za-z][A-Za-z0-9.\-]{1,64}$/', $upi)) {
            return $this->json(['error' => 'Enter a UPI ID like schoolname@okhdfcbank.']);
        }
        $this->db->table('schools')->where('id', $this->sid())->update(['upi_id' => $upi ?: null, 'upi_name' => mb_substr(trim((string) $this->request->getPost('upi_name')), 0, 80) ?: null]);

        return $this->json(['ok' => true, 'message' => $upi ? "Parents will pay to $upi." : 'UPI removed – parents will be asked to pay at the office.']);
    }

    /* ------------------------------------------------------------- collection */

    public function collectPage(string $slug)
    {
        $sections = $this->db->query('SELECT sec.id, sec.name, sec.class_id FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ? ORDER BY c.sort_order, sec.name', [$this->sid()])->getResultArray();

        return $this->render('activity_collect', ['title' => 'Collect Activity Fee', 'page' => 'act-collect', 'classes' => $this->classes(), 'sections' => $sections, 'modes' => ActivityFees::MODES, 'open' => (int) $this->request->getGet('e')]);
    }

    /** Students of the working session (search) */
    public function students(string $slug)
    {
        $b = $this->db->table('student_enrollments e')->select('e.id, st.name, st.admission_no, st.father_name, st.father_phone, st.photo_url, c.name class_name, sec.name section, e.roll_no,
                (SELECT COUNT(*) FROM activity_payments ap WHERE ap.enrollment_id = e.id AND ap.status = "paid") paid_n,
                (SELECT COUNT(*) FROM activity_payments ap WHERE ap.enrollment_id = e.id AND ap.status = "pending") pending_n', false)
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => $this->ses()])->whereIn('st.status', ['Active', 'Inactive']);
        \App\Libraries\Permissions::scope($b, 'e.section_id');
        if ($c = (int) $this->request->getGet('class')) {
            $b->where('e.class_id', $c);
        }
        if ($s = (int) $this->request->getGet('section')) {
            $b->where('e.section_id', $s);
        }

        return ServerTable::respond($b, ['search' => ['st.name', 'st.admission_no', 'st.father_name', 'st.father_phone'], 'sort' => ['name' => 'st.name', 'class_name' => 'c.sort_order'],
            'default' => ['c.sort_order, sec.name, st.name', 'ASC'], 'file' => 'students']);
    }

    public function student(string $slug, string $id)
    {
        $lib = $this->lib();
        $e   = $lib->enrollment((int) $id);
        if (! $e) {
            return $this->json(['error' => 'Student not found.']);
        }
        $acts = $lib->forStudent($e);
        foreach ($acts as &$a) {
            unset($a['description']);
        }

        return $this->json(['e' => ['id' => (int) $e['id'], 'name' => $e['name'], 'admission_no' => $e['admission_no'], 'class' => $e['class_name'] . '-' . $e['section'], 'father' => $e['father_name'], 'phone' => \App\Libraries\Permissions::phonesVisible() ? $e['father_phone'] : \App\Libraries\Permissions::maskPhone($e['father_phone']), 'session' => $e['session_label']],
            'acts' => $acts]);
    }

    public function collect(string $slug, string $id)
    {
        $p = $this->request->getPost();
        try {
            $pid = $this->lib()->collect((int) $id, (array) json_decode((string) ($p['items'] ?? '[]'), true), (string) ($p['mode'] ?? ''), mb_substr(trim((string) ($p['reference'] ?? '')), 0, 60) ?: null,
                $this->date($p['date'] ?? '') ?? date('Y-m-d'), mb_substr(trim((string) ($p['note'] ?? '')), 0, 255) ?: null, (int) $this->me['id'], ! empty($p['allow_closed']));
        } catch (RuntimeException $ex) {
            return $this->json(['error' => $ex->getMessage()]);
        }
        $r = $this->db->table('fee_payments')->select('receipt_no, amount')->where('id', $pid)->get()->getRow();

        return $this->json(['ok' => true, 'message' => "Receipt {$r->receipt_no}: ₹" . number_format((float) $r->amount, 2) . ' received.', 'receipt' => $this->url('fees/receipt/' . $pid)]);
    }

    /* --------------------------------------------------------------- payments */

    public function payments(string $slug)
    {
        $acts = $this->db->table('activities')->select('id, name, pay_till')->where(['school_id' => $this->sid(), 'session_id' => $this->ses()])->orderBy('starts_on', 'DESC')->get()->getResultArray();
        $pending = (int) $this->db->query('SELECT COUNT(*) n FROM activity_payments ap JOIN activities a ON a.id = ap.activity_id WHERE ap.school_id = ? AND a.session_id = ? AND ap.status = "pending"', [$this->sid(), $this->ses()])->getRow()->n;

        return $this->render('activity_payments', ['title' => 'Activity Payments', 'page' => 'act-payments', 'acts' => $acts, 'classes' => $this->classes(), 'pending' => $pending,
            'status' => (string) ($this->request->getGet('status') ?: ($pending ? 'pending' : 'paid')), 'act' => (int) $this->request->getGet('activity'), 'modes' => ActivityFees::MODES,
            'sections' => $this->db->query('SELECT sec.id, sec.name, sec.class_id FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ? ORDER BY c.sort_order, sec.name', [$this->sid()])->getResultArray()]);
    }

    public function paymentsList(string $slug)
    {
        $r   = $this->request;
        $st  = (string) $r->getGet('status');
        $act = (int) $r->getGet('activity');
        if ($st === 'unpaid') {   // students of the activity's classes with no live payment
            if (! $act) {
                return $this->response->setJSON(['rows' => [], 'total' => 0, 'note' => 'Choose an activity to see who has not paid.']);
            }
            $b = $this->db->table('student_enrollments e')->select('e.id enrollment_id, st.name, st.admission_no, st.father_name, st.father_phone, c.name class_name, sec.name section, f.amount fee, a.name activity, a.id activity_id', false)
                ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
                ->join('activity_fees f', 'f.class_id = e.class_id')->join('activities a', 'a.id = f.activity_id')
                ->where(['f.activity_id' => $act, 'a.school_id' => $this->sid(), 'e.session_id' => $this->ses(), 'st.status' => 'Active'])
                ->where('NOT EXISTS (SELECT 1 FROM activity_payments x WHERE x.activity_id = a.id AND x.enrollment_id = e.id AND x.live = 1)', null, false);
            $this->classFilter($b);

            return ServerTable::respond($b, ['search' => ['st.name', 'st.admission_no', 'st.father_name', 'st.father_phone'], 'sort' => ['name' => 'st.name', 'class_name' => 'c.sort_order'],
                'default' => ['c.sort_order, sec.name, st.name', 'ASC'], 'file' => 'activity-not-paid',
                'csv' => ['Student' => 'name', 'Adm. no.' => 'admission_no', 'Class' => fn ($x) => $x['class_name'] . '-' . $x['section'], 'Father' => 'father_name', 'Phone' => 'father_phone', 'Activity' => 'activity', 'Fee' => 'fee']]);
        }
        $b = $this->db->table('activity_payments ap')->select('ap.*, a.name activity, st.name, st.admission_no, st.father_name, st.father_phone, c.name class_name, sec.name section, p.receipt_no, p.paid_on, p.mode pay_mode, sb.name submitted_by_name, vb.name verified_by_name', false)
            ->join('activities a', 'a.id = ap.activity_id')->join('student_enrollments e', 'e.id = ap.enrollment_id')->join('students st', 'st.id = e.student_id')
            ->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')->join('fee_payments p', 'p.id = ap.payment_id', 'left')
            ->join('users sb', 'sb.id = ap.submitted_by', 'left')->join('users vb', 'vb.id = ap.verified_by', 'left')
            ->where(['ap.school_id' => $this->sid(), 'a.session_id' => $this->ses()]);
        if (in_array($st, ['paid', 'pending', 'rejected', 'cancelled'], true)) {
            $b->where('ap.status', $st);
        }
        if ($act) {
            $b->where('ap.activity_id', $act);
        }
        if (in_array($r->getGet('mode'), ActivityFees::MODES, true)) {
            $b->where('ap.mode', $r->getGet('mode'));
        }
        if (in_array($r->getGet('source'), ['office', 'parent'], true)) {
            $b->where('ap.source', $r->getGet('source'));
        }
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if ($d = $this->date($r->getGet($k))) {
                $b->where("DATE(COALESCE(p.paid_on, ap.submitted_at)) $op", $d);
            }
        }
        $this->classFilter($b);

        return ServerTable::respond($b, ['search' => ['st.name', 'st.admission_no', 'ap.utr', 'p.receipt_no', 'a.name'], 'sort' => ['submitted_at' => 'ap.id', 'name' => 'st.name', 'net' => 'ap.net'],
            'default' => ['ap.id', 'DESC'], 'file' => 'activity-payments',
            'csv' => ['Receipt' => 'receipt_no', 'Date' => fn ($x) => $x['paid_on'] ?: substr($x['submitted_at'], 0, 10), 'Activity' => 'activity', 'Student' => 'name', 'Adm. no.' => 'admission_no', 'Class' => fn ($x) => $x['class_name'] . '-' . $x['section'],
                'Fee' => 'fee', 'Discount' => 'discount', 'Discount reason' => 'discount_reason', 'Paid' => 'net', 'Mode' => 'mode', 'UTR / ref.' => 'utr', 'Paid via' => 'source', 'Status' => 'status', 'Verified by' => 'verified_by_name']]);
    }

    private function classFilter($b): void
    {
        \App\Libraries\Permissions::scope($b, 'e.section_id');
        if ($c = (int) $this->request->getGet('class')) {
            $b->where('e.class_id', $c);
        }
        if ($s = (int) $this->request->getGet('section')) {
            $b->where('e.section_id', $s);
        }
    }

    public function summary(string $slug)
    {
        $act = (int) $this->request->getGet('activity');
        $w   = 'ap.school_id = ? AND a.session_id = ?' . ($act ? ' AND ap.activity_id = ' . $act : '');
        $sum = $this->db->query("SELECT COUNT(CASE WHEN ap.status = 'paid' THEN 1 END) paid_n, COALESCE(SUM(CASE WHEN ap.status = 'paid' THEN ap.net END), 0) paid_amt,
                COALESCE(SUM(CASE WHEN ap.status = 'paid' THEN ap.discount END), 0) disc, COUNT(CASE WHEN ap.status = 'pending' THEN 1 END) pending_n
            FROM activity_payments ap JOIN activities a ON a.id = ap.activity_id WHERE $w", [$this->sid(), $this->ses()])->getRowArray();
        $sum['unpaid_n'] = null;
        if ($act) {
            $sum['unpaid_n'] = (int) $this->db->query('SELECT COUNT(*) n FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN activity_fees f ON f.class_id = e.class_id
                WHERE f.activity_id = ? AND e.school_id = ? AND e.session_id = ? AND st.status = "Active" AND NOT EXISTS (SELECT 1 FROM activity_payments x WHERE x.activity_id = f.activity_id AND x.enrollment_id = e.id AND x.live = 1)',
                [$act, $this->sid(), $this->ses()])->getRow()->n;
        }

        return $this->json($sum);
    }

    public function verify(string $slug, string $id)
    {
        try {
            $pid = $this->lib()->verify((int) $id, (int) $this->me['id']);
        } catch (RuntimeException $ex) {
            return $this->json(['error' => $ex->getMessage()]);
        }
        $r = $this->db->table('fee_payments')->select('receipt_no, amount')->where('id', $pid)->get()->getRow();

        return $this->json(['ok' => true, 'message' => "Payment verified · receipt {$r->receipt_no} (₹" . number_format((float) $r->amount, 2) . ').', 'receipt' => $this->url('fees/receipt/' . $pid)]);
    }

    public function reject(string $slug, string $id)
    {
        try {
            $this->lib()->reject((int) $id, (string) $this->request->getPost('reason'), (int) $this->me['id']);
        } catch (RuntimeException $ex) {
            return $this->json(['error' => $ex->getMessage()]);
        }

        return $this->json(['ok' => true, 'message' => 'Payment rejected. The parent sees the reason and can pay again.']);
    }

    public function proof(string $slug, string $id)
    {
        $ap = $this->db->table('activity_payments')->where(['id' => (int) $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $ap || ! $ap['proof_path'] || ! is_file(WRITEPATH . 'uploads/' . $ap['proof_path'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->download(WRITEPATH . 'uploads/' . $ap['proof_path'], null)->setFileName('payment-proof-' . $ap['id'])->setContentType($ap['proof_mime'])->setHeader('X-Content-Type-Options', 'nosniff')->inline();
    }
}
