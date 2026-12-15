<?php

namespace App\Controllers\SuperAdmin;

use App\Libraries\ServerTable;
use App\Libraries\ServiceBilling;
use RuntimeException;

/**
 * Extra services billed to schools: one-time bills (domain, page design…) and subscriptions (hosting renewal, AMC…)
 * that create their bills on every billing date.
 */
class Services extends BaseSA
{
    protected ServiceBilling $sb;

    protected function sb(): ServiceBilling
    {
        return $this->sb ??= new ServiceBilling($this->db);
    }

    protected function items(bool $activeOnly = false): array
    {
        $b = $this->db->table('service_items')->orderBy('sort_order')->orderBy('name');
        $activeOnly && $b->where('is_active', 1);

        return $b->get()->getResultArray();
    }

    protected function schools(): array
    {
        return $this->db->table('schools')->select('id, name, code, city, status')->orderBy('name')->get()->getResultArray();
    }

    public function index()
    {
        $k = $this->db->query("SELECT
                COALESCE(SUM(IF(cancelled_at IS NULL AND issued_on >= ?, total, 0)), 0) billed,
                COALESCE(SUM(IF(cancelled_at IS NULL AND paid_on >= ?, total, 0)), 0) collected,
                COALESCE(SUM(IF(cancelled_at IS NULL AND paid_on IS NULL AND due_on >= CURDATE(), total, 0)), 0) due, SUM(cancelled_at IS NULL AND paid_on IS NULL AND due_on >= CURDATE()) due_n,
                COALESCE(SUM(IF(cancelled_at IS NULL AND paid_on IS NULL AND due_on < CURDATE(), total, 0)), 0) overdue, SUM(cancelled_at IS NULL AND paid_on IS NULL AND due_on < CURDATE()) overdue_n
            FROM service_bills", array_fill(0, 2, $this->fyStart()))->getRowArray();
        $subs = $this->db->query("SELECT COUNT(*) n FROM service_subscriptions WHERE status = 'Active'")->getRow()->n;

        return $this->render('services/index', ['title' => 'Extra Services', 'page' => 'services', 'k' => $k, 'activeSubs' => (int) $subs, 'fy' => ServiceBilling::fy(date('Y-m-d')),
            'upcoming' => $this->sb()->upcoming(30), 'items' => $this->items(), 'schools' => $this->schools(), 'modes' => ServiceBilling::MODES, 'tab' => (string) $this->request->getGet('tab')]);
    }

    protected function fyStart(): string
    {
        $y = (int) date('Y');

        return ((int) date('n') >= 4 ? $y : $y - 1) . '-04-01';
    }

    public function billsList()
    {
        $st = ServiceBilling::STATUS_SQL;
        $b  = $this->db->table('service_bills b')->select("b.id, b.bill_no, b.issued_on, b.due_on, b.paid_on, b.payment_mode, b.reference, b.total, b.tax, b.subtotal, b.discount, b.subscription_id,
                b.period_start, b.period_end, s.id school_id, s.name school, s.code, s.city, {$st} status,
                (SELECT GROUP_CONCAT(l.description ORDER BY l.id SEPARATOR ' · ') FROM service_bill_lines l WHERE l.bill_id = b.id) items", false)
            ->join('schools s', 's.id = b.school_id');
        $g = $this->request->getGet();
        in_array($g['status'] ?? '', ['Due', 'Overdue', 'Paid', 'Cancelled'], true) && $b->where("({$st}) = " . $this->db->escape($g['status']), null, false);
        ! empty($g['school']) && $b->where('b.school_id', (int) $g['school']);
        ($g['type'] ?? '') === 'sub' && $b->where('b.subscription_id IS NOT NULL', null, false);
        ($g['type'] ?? '') === 'one' && $b->where('b.subscription_id', null);

        return ServerTable::respond($b, ['search' => ['b.bill_no', 's.name', 's.code'], 'sort' => ['bill_no' => 'b.bill_no', 'school' => 's.name', 'issued_on' => 'b.issued_on', 'due_on' => 'b.due_on', 'total' => 'b.total'],
            'default' => ['b.issued_on', 'DESC'], 'tiebreak' => 'b.id', 'file' => 'service-bills',
            'csv' => ['Bill' => 'bill_no', 'School' => 'school', 'Code' => 'code', 'Services' => 'items', 'Issued' => 'issued_on', 'Due' => 'due_on', 'Amount' => 'subtotal', 'Discount' => 'discount',
                'GST' => 'tax', 'Total' => 'total', 'Status' => 'status', 'Paid on' => 'paid_on', 'Mode' => 'payment_mode', 'Reference' => 'reference']]);
    }

    public function subsList()
    {
        $b = $this->db->table('service_subscriptions x')->select('x.*, s.name school, s.code, s.status school_status,
                (SELECT COUNT(*) FROM service_bills b WHERE b.subscription_id = x.id AND b.cancelled_at IS NULL) bills', false)
            ->join('schools s', 's.id = x.school_id');
        ($st = (string) $this->request->getGet('status')) !== '' && $b->where('x.status', $st);
        ($sc = (int) $this->request->getGet('school')) && $b->where('x.school_id', $sc);

        return ServerTable::respond($b, ['search' => ['x.description', 's.name', 's.code'], 'sort' => ['school' => 's.name', 'next_bill_on' => 'x.next_bill_on', 'rate' => 'x.rate'],
            'default' => ['x.next_bill_on', 'ASC'], 'tiebreak' => 'x.id', 'file' => 'service-subscriptions',
            'csv' => ['School' => 'school', 'Service' => 'description', 'Qty' => 'qty', 'Rate' => 'rate', 'GST %' => 'gst_pct', 'Cycle' => fn ($r) => ServiceBilling::cycleLabel($r['cycle']),
                'Started' => 'start_on', 'Next bill' => 'next_bill_on', 'Ends' => 'end_on', 'Status' => 'status']]);
    }

    /* ------------------------------------------------------------------ new bill / subscription */

    public function new()
    {
        if ($r = $this->guard('services', 'create')) {
            return $r;
        }

        return $this->render('services/form', ['title' => 'New bill', 'page' => 'services', 'items' => $this->items(true), 'schools' => $this->schools(),
            'school' => (int) $this->request->getGet('school'), 'item' => (int) $this->request->getGet('item')]);
    }

    /** Clean the posted lines */
    protected function lines(array $p): array
    {
        $out = [];
        $ids = array_column($this->items(), null, 'id');
        foreach ((array) ($p['lines'] ?? []) as $l) {
            $d = trim(strip_tags((string) ($l['description'] ?? '')));
            if ($d === '' && (float) ($l['rate'] ?? 0) == 0) {
                continue;
            }
            if ($d === '') {
                throw new RuntimeException('Every line needs a description.');
            }
            $qty = (float) ($l['qty'] ?? 1);
            $rate = (float) ($l['rate'] ?? 0);
            $gst  = (float) ($l['gst_pct'] ?? 18);
            if ($qty <= 0 || $qty > 100000 || $rate < 0 || $rate > 10000000 || ! in_array($gst, [0.0, 5.0, 12.0, 18.0, 28.0], true)) {
                throw new RuntimeException('Check the quantity, rate and GST of “' . $d . '”.');
            }
            $ps = ($l['period_start'] ?? '') ?: null;
            $pe = ($l['period_end'] ?? '') ?: null;
            foreach ([$ps, $pe] as $x) {
                if ($x && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $x)) {
                    throw new RuntimeException('Check the period dates of “' . $d . '”.');
                }
            }
            if ($ps && $pe && $pe < $ps) {
                throw new RuntimeException('The period of “' . $d . '” ends before it starts.');
            }
            $item = (int) ($l['item_id'] ?? 0);
            $out[] = ['description' => mb_substr($d, 0, 150), 'qty' => $qty, 'rate' => $rate, 'gst_pct' => $gst, 'item_id' => isset($ids[$item]) ? $item : null, 'period_start' => $ps, 'period_end' => $pe];
        }

        return array_slice($out, 0, 30);
    }

    public function create()
    {
        if ($r = $this->guard('services', 'create')) {
            return $r;
        }
        $p      = $this->request->getPost();
        $school = $this->db->table('schools')->where('id', (int) ($p['school_id'] ?? 0))->get()->getRowArray();
        if (! $school) {
            return redirect()->back()->withInput()->with('error', 'Choose the school.');
        }
        $date = static fn ($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p[$k] ?? '')) ? $p[$k] : null;
        try {
            $lines = $this->lines($p);
            if (($p['type'] ?? 'one') === 'sub') {
                $l     = $lines[0] ?? throw new RuntimeException('Add the service to bill.');
                $cycle = isset(ServiceBilling::CYCLES[$p['cycle'] ?? '']) ? $p['cycle'] : throw new RuntimeException('Choose how often to bill.');
                $start = $date('start_on') ?? throw new RuntimeException('Choose the date of the first bill.');
                $end   = $date('end_on');
                if ($end && $end < $start) {
                    throw new RuntimeException('The end date is before the first bill.');
                }
                $this->db->table('service_subscriptions')->insert(['school_id' => $school['id'], 'item_id' => $l['item_id'], 'description' => $l['description'], 'qty' => $l['qty'], 'rate' => $l['rate'],
                    'gst_pct' => $l['gst_pct'], 'cycle' => $cycle, 'start_on' => $start, 'next_bill_on' => $start, 'end_on' => $end, 'status' => 'Active',
                    'notes' => mb_substr(trim(strip_tags((string) ($p['notes'] ?? ''))), 0, 255) ?: null, 'created_by' => $this->me['id'] ?? null]);
                $sid  = (int) $this->db->insertID();
                $made = $school['status'] === 'Active' ? $this->sb()->generate(date('Y-m-d'), $sid, $this->me['id'] ?? null) : [];
                $total = ServiceBilling::periodTotal($l);
                $this->log((int) $school['id'], 'Subscription added: ' . $l['description'] . ' (' . inr($total) . ' ' . strtolower(ServiceBilling::cycleLabel($cycle)) . ', from ' . d_fmt($start) . ')');
                $msg = 'Subscription added for ' . $school['name'] . ': ' . $l['description'] . ', ' . inr($total) . ' ' . strtolower(ServiceBilling::cycleLabel($cycle)) . '.';
                $msg .= $made ? ' ' . count($made) . ' bill' . (count($made) === 1 ? '' : 's') . ' created now (' . implode(', ', array_column($made, 'bill_no')) . ').' : ' The first bill is created on ' . d_fmt($start) . '.';

                return redirect()->to(site_url($made ? 'super-admin/services/bills/' . end($made)['id'] : 'super-admin/services?tab=subs'))->with('success', $msg);
            }
            $issued = $date('issued_on') ?? date('Y-m-d');
            $due    = $date('due_on') ?? date('Y-m-d', strtotime($issued . ' +' . ServiceBilling::DUE_DAYS . ' days'));
            if ($due < $issued) {
                throw new RuntimeException('The due date is before the bill date.');
            }
            $bill = $this->sb()->create(['school_id' => $school['id'], 'issued_on' => $issued, 'due_on' => $due, 'discount' => (float) ($p['discount'] ?? 0),
                'notes' => mb_substr(trim(strip_tags((string) ($p['notes'] ?? ''))), 0, 500) ?: null, 'created_by' => $this->me['id'] ?? null], $lines);
        } catch (RuntimeException $e) {
            $this->db->transException(false);

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        $this->log((int) $school['id'], 'Service bill ' . $bill['bill_no'] . ' created (' . inr($bill['total']) . ')');

        return redirect()->to(site_url('super-admin/services/bills/' . $bill['id']))->with('success', 'Bill ' . $bill['bill_no'] . ' created for ' . $school['name'] . ' (' . inr($bill['total']) . ').');
    }

    /* ------------------------------------------------------------------ bill */

    protected function bill(int $id): array
    {
        $b = $this->db->table('service_bills b')->select('b.*, s.name school, s.code, s.city, s.address, s.phone, s.whatsapp_no, s.admin_email, x.cycle, x.description sub_name, u.name by_name, cu.name cancelled_by_name')
            ->join('schools s', 's.id = b.school_id')->join('service_subscriptions x', 'x.id = b.subscription_id', 'left')->join('users u', 'u.id = b.created_by', 'left')
            ->join('users cu', 'cu.id = b.cancelled_by', 'left')->where('b.id', $id)->get()->getRowArray();

        return $b ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Bill not found');
    }

    public function show(int $id)
    {
        $b = $this->bill($id);
        $b['status'] = ServiceBilling::status($b);

        return $this->render('services/show', ['title' => 'Bill ' . $b['bill_no'], 'page' => 'services', 'b' => $b, 'modes' => ServiceBilling::MODES,
            'lines' => $this->db->table('service_bill_lines')->where('bill_id', $id)->orderBy('id')->get()->getResultArray()]);
    }

    public function pay(int $id)
    {
        if ($r = $this->guard('services', 'edit')) {
            return $r;
        }
        if (! $this->validate(['paid_on' => 'required|valid_date[Y-m-d]', 'payment_mode' => 'required|in_list[' . implode(',', ServiceBilling::MODES) . ']', 'reference' => 'permit_empty|max_length[60]'])) {
            return $this->back('error', 'Enter the payment date and mode.');
        }
        $b = $this->db->table('service_bills')->where('id', $id)->get()->getRowArray();
        if (! $b || $b['paid_on'] || $b['cancelled_at']) {
            return $this->back('error', 'This bill is already paid or cancelled.');
        }
        if ($this->request->getPost('paid_on') > date('Y-m-d')) {
            return $this->back('error', 'The payment date can’t be in the future.');
        }
        $this->db->table('service_bills')->where('id', $id)->update(['paid_on' => $this->request->getPost('paid_on'), 'payment_mode' => $this->request->getPost('payment_mode'),
            'reference' => trim((string) $this->request->getPost('reference')) ?: null]);
        $this->log((int) $b['school_id'], 'Service bill ' . $b['bill_no'] . ' paid (' . inr($b['total']) . ', ' . $this->request->getPost('payment_mode') . ')');

        return $this->back('success', $b['bill_no'] . ' marked as paid.');
    }

    public function unpay(int $id)
    {
        if ($r = $this->guard('services', 'delete')) {
            return $r;
        }
        $b = $this->db->table('service_bills')->where('id', $id)->get()->getRowArray();
        if (! $b || ! $b['paid_on']) {
            return $this->back('error', 'This bill is not paid.');
        }
        $this->db->table('service_bills')->where('id', $id)->update(['paid_on' => null, 'payment_mode' => null, 'reference' => null]);
        $this->log((int) $b['school_id'], 'Payment removed from service bill ' . $b['bill_no']);

        return $this->back('success', 'Payment removed from ' . $b['bill_no'] . '.');
    }

    public function cancel(int $id)
    {
        if ($r = $this->guard('services', 'delete')) {
            return $r;
        }
        $b      = $this->db->table('service_bills')->where('id', $id)->get()->getRowArray();
        $reason = mb_substr(trim(strip_tags((string) $this->request->getPost('reason'))), 0, 255);
        if (! $b || $b['cancelled_at']) {
            return $this->back('error', 'This bill is already cancelled.');
        }
        if ($b['paid_on']) {
            return $this->back('error', 'Remove the payment first; a paid bill can’t be cancelled.');
        }
        if (mb_strlen($reason) < 3) {
            return $this->back('error', 'Write why the bill is cancelled.');
        }
        $this->db->table('service_bills')->where('id', $id)->update(['cancelled_at' => date('Y-m-d H:i:s'), 'cancel_reason' => $reason, 'cancelled_by' => $this->me['id'] ?? null]);
        $this->log((int) $b['school_id'], 'Service bill ' . $b['bill_no'] . ' cancelled: ' . $reason);

        return $this->back('success', $b['bill_no'] . ' cancelled. It stays in the list, marked cancelled, and is not counted.');
    }

    /* ------------------------------------------------------------------ subscriptions */

    public function subAction(int $id, string $action)
    {
        if ($r = $this->guard('services', 'edit')) {
            return $r;
        }
        $s = $this->db->table('service_subscriptions x')->select('x.*, sc.name school, sc.status school_status')->join('schools sc', 'sc.id = x.school_id')->where('x.id', $id)->get()->getRowArray();
        if (! $s) {
            return $this->back('error', 'Subscription not found.');
        }
        $t = $this->db->table('service_subscriptions')->where('id', $id);
        switch ($action) {
            case 'pause':
                if ($s['status'] !== 'Active') {
                    return $this->back('error', 'Only an active subscription can be paused.');
                }
                $t->update(['status' => 'Paused']);
                $msg = 'Paused: no bills are created until you resume it.';
                break;
            case 'resume':
                if ($s['status'] !== 'Paused') {
                    return $this->back('error', 'Only a paused subscription can be resumed.');
                }
                // bill again from the next date on or after today; paused periods are not billed
                $next = $s['next_bill_on'];
                while ($next < date('Y-m-d')) {
                    $next = ServiceBilling::addMonths($next, ServiceBilling::CYCLES[$s['cycle']][0]);
                }
                $t->update(['status' => 'Active', 'next_bill_on' => $next]);
                $made = $this->sb()->generate(date('Y-m-d'), $id, $this->me['id'] ?? null);
                $msg = 'Resumed. Next bill on ' . d_fmt($next) . ($made ? '; ' . count($made) . ' bill created now' : '') . '.';
                break;
            case 'end':
                if ($s['status'] === 'Ended') {
                    return $this->back('error', 'This subscription has already ended.');
                }
                $t->update(['status' => 'Ended', 'end_on' => min(date('Y-m-d'), $s['end_on'] ?: '9999-12-31')]);
                $msg = 'Ended: no more bills. Bills already made stay as they are.';
                break;
            case 'bill-now':
                if ($s['status'] !== 'Active' || $s['school_status'] !== 'Active') {
                    return $this->back('error', 'Bills are made only for an active subscription of an active school.');
                }
                if ($s['end_on'] && $s['next_bill_on'] > $s['end_on']) {
                    return $this->back('error', 'This subscription has no more periods to bill.');
                }
                // the next period is billed today instead of waiting for its date
                $made = $this->sb()->generate($s['next_bill_on'], $id, $this->me['id'] ?? null);
                $this->log((int) $s['school_id'], 'Subscription billed early: ' . $s['description']);

                return $made ? redirect()->to(site_url('super-admin/services/bills/' . end($made)['id']))->with('success', 'Bill ' . end($made)['bill_no'] . ' created for the period from ' . d_fmt($s['next_bill_on']) . '.')
                    : $this->back('info', 'Nothing to bill.');
            case 'update':
                $rate = (float) $this->request->getPost('rate');
                $qty  = (float) ($this->request->getPost('qty') ?: 1);
                $gst  = (float) $this->request->getPost('gst_pct');
                $desc = mb_substr(trim(strip_tags((string) $this->request->getPost('description'))), 0, 150);
                $next = (string) $this->request->getPost('next_bill_on');
                $end  = (string) $this->request->getPost('end_on');
                if ($desc === '' || $rate <= 0 || $qty <= 0 || ! in_array($gst, [0.0, 5.0, 12.0, 18.0, 28.0], true) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $next) || ($end !== '' && (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || $end < $next))) {
                    return $this->back('error', 'Check the service, amount, GST and dates.');
                }
                if ($this->db->table('service_bills')->where(['subscription_id' => $id, 'period_start' => $next])->countAllResults()) {
                    return $this->back('error', 'A bill already exists for the period starting ' . d_fmt($next) . '. Choose a later next bill date.');
                }
                $t->update(['description' => $desc, 'rate' => $rate, 'qty' => $qty, 'gst_pct' => $gst, 'next_bill_on' => $next, 'end_on' => $end ?: null,
                    'status' => $s['status'] === 'Ended' && (! $end || $end >= $next) ? 'Active' : $s['status']]);
                $msg = 'Saved. Changes apply from the next bill (' . d_fmt($next) . '); bills already made stay as they are.';
                $s['status'] !== 'Paused' && $this->sb()->generate(date('Y-m-d'), $id, $this->me['id'] ?? null);
                break;
            default:
                return $this->back('error', 'Unknown action.');
        }
        $this->log((int) $s['school_id'], 'Subscription ' . $s['description'] . ': ' . ($action === 'update' ? 'changed' : $action . 'd'));

        return $this->back('success', $s['description'] . ' (' . $s['school'] . '): ' . $msg);
    }

    /* ------------------------------------------------------------------ service list */

    public function saveItem()
    {
        if ($r = $this->guard('services', 'edit')) {
            return $r;
        }
        $p    = $this->request->getPost();
        $name = mb_substr(trim(strip_tags((string) ($p['name'] ?? ''))), 0, 100);
        $bill = ($p['billing'] ?? '') === 'recurring' ? 'recurring' : 'one_time';
        $cyc  = $bill === 'recurring' && isset(ServiceBilling::CYCLES[$p['cycle'] ?? '']) ? $p['cycle'] : null;
        $gst  = (float) ($p['gst_pct'] ?? 18);
        $price = (float) ($p['price'] ?? 0);
        if ($name === '' || $price < 0 || ! in_array($gst, [0.0, 5.0, 12.0, 18.0, 28.0], true) || ($bill === 'recurring' && ! $cyc)) {
            return $this->back('error', 'Write the service name, price and GST' . ($bill === 'recurring' ? ', and how often it repeats' : '') . '.');
        }
        $id = (int) ($p['id'] ?? 0);
        if ($this->db->table('service_items')->where('name', $name)->where('id <>', $id)->countAllResults()) {
            return $this->back('error', 'A service named “' . $name . '” already exists.');
        }
        $row = ['name' => $name, 'description' => mb_substr(trim(strip_tags((string) ($p['description'] ?? ''))), 0, 255) ?: null, 'price' => $price, 'gst_pct' => $gst, 'billing' => $bill, 'cycle' => $cyc];
        if ($id) {
            $this->db->table('service_items')->where('id', $id)->update($row + ['is_active' => empty($p['is_active']) ? 0 : 1]);
        } else {
            $row['sort_order'] = (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 n FROM service_items')->getRow()->n;
            $this->db->table('service_items')->insert($row);
        }

        return redirect()->to(site_url('super-admin/services?tab=items'))->with('success', 'Service “' . $name . '” ' . ($id ? 'saved' : 'added') . '.');
    }
}
