<?php

namespace App\Controllers\SuperAdmin;

use App\Libraries\Billing;

class Receipts extends BaseSA
{
    public const MODES = ['UPI', 'NEFT', 'Net banking', 'Cheque', 'Cash', 'Card'];

    public function index()
    {
        $current = $this->db->table('academic_sessions')->where('is_current', 1)->get()->getRowArray();
        $k = $this->db->query('SELECT
                COALESCE(SUM(IF(session_id = ?, total, 0)), 0) billed,
                COALESCE(SUM(IF(session_id = ? AND paid_on IS NOT NULL, total, 0)), 0) collected,
                COALESCE(SUM(IF(paid_on IS NULL AND due_on >= CURDATE(), total, 0)), 0) due, SUM(paid_on IS NULL AND due_on >= CURDATE()) due_n,
                COALESCE(SUM(IF(paid_on IS NULL AND due_on < CURDATE(), total, 0)), 0) overdue, SUM(paid_on IS NULL AND due_on < CURDATE()) overdue_n
            FROM subscription_receipts', [$current['id'] ?? 0, $current['id'] ?? 0])->getRowArray();

        return $this->render('receipts/index', [
            'title' => 'Subscriptions & Receipts', 'page' => 'receipts', 'k' => $k, 'sessions' => $this->sessionsList(),
            'current' => $current, 'modes' => self::MODES, 'statusFilter' => $this->request->getGet('status'),
        ]);
    }

    /** JSON / CSV for the receipts table (server-side paging) */
    public function list()
    {
        $status = "CASE WHEN r.paid_on IS NOT NULL THEN 'Paid' WHEN r.due_on < CURDATE() THEN 'Overdue' ELSE 'Due' END";
        $b = $this->db->table('subscription_receipts r')
            ->select("r.id, r.receipt_no, r.kind, r.billing_cycle, r.period_start, r.period_end, r.months, r.issued_on, r.due_on, r.paid_on, r.payment_mode, r.reference, r.amount, r.gst_pct, r.tax, r.total,
                      s.id school_id, s.name school, s.city, s.code, a.label session, p.name package, {$status} status", false)
            ->join('schools s', 's.id = r.school_id')->join('academic_sessions a', 'a.id = r.session_id')->join('packages p', 'p.id = r.package_id');
        $g = $this->request->getGet();
        if (! empty($g['session'])) {
            $b->where('a.label', $g['session']);
        }
        if (! empty($g['cycle']) && isset(Billing::CYCLES[$g['cycle']])) {
            $b->where('r.billing_cycle', $g['cycle']);
        }
        match ($g['status'] ?? '') {
            'Paid'    => $b->where('r.paid_on IS NOT NULL', null, false),
            'Overdue' => $b->where('r.paid_on', null)->where('r.due_on <', date('Y-m-d')),
            'Due'     => $b->where('r.paid_on', null)->where('r.due_on >=', date('Y-m-d')),
            default   => null,
        };
        if (! empty($g['school'])) {
            $b->where('r.school_id', (int) $g['school']);
        }

        return \App\Libraries\ServerTable::respond($b, [
            'search'   => ['r.receipt_no', 's.name', 's.code', 's.city'],
            'sort'     => ['receipt_no' => 'r.receipt_no', 'school' => 's.name', 'period_start' => 'r.period_start', 'due_on' => 'r.due_on', 'total' => 'r.total', 'status' => 'status'],
            'default'  => ['r.issued_on', 'DESC'],
            'tiebreak' => 'r.id',
            'file'     => 'subscription-receipts',
            'csv'      => ['Receipt' => 'receipt_no', 'Session' => 'session', 'School' => 'school', 'Code' => 'code', 'Package' => 'package', 'Cycle' => fn ($r) => cycle_label($r['billing_cycle']),
                'Kind' => 'kind', 'Period start' => 'period_start', 'Period end' => 'period_end', 'Issued' => 'issued_on', 'Due' => 'due_on', 'Amount' => 'amount', 'GST %' => 'gst_pct', 'GST' => 'tax',
                'Total' => 'total', 'Status' => 'status', 'Paid on' => 'paid_on', 'Mode' => 'payment_mode', 'Reference' => 'reference'],
        ]);
    }

    public function show(int $id)
    {
        $r = $this->db->table('subscription_receipts r')
            ->select('r.*, s.name school, s.code, s.city, s.address, s.phone, s.admin_email, s.logo_url, s.brand_color, a.label session, p.name package, p.pricing_type')
            ->join('schools s', 's.id = r.school_id')->join('academic_sessions a', 'a.id = r.session_id')->join('packages p', 'p.id = r.package_id')
            ->where('r.id', $id)->get()->getRowArray();
        if (! $r) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Receipt not found');
        }
        $r['status'] = Billing::status($r);

        return $this->render('receipts/show', ['title' => 'Receipt ' . $r['receipt_no'], 'page' => 'receipts', 'r' => $r, 'modes' => self::MODES]);
    }

    public function pay(int $id)
    {
        if ($r = $this->guard('receipts', 'edit')) {
            return $r;
        }
        if (! $this->validate(['paid_on' => 'required|valid_date[Y-m-d]', 'payment_mode' => 'required|in_list[' . implode(',', self::MODES) . ']', 'reference' => 'permit_empty|max_length[60]'])) {
            return $this->back('error', 'Enter the payment date and mode.');
        }
        $rec = $this->db->table('subscription_receipts')->where('id', $id)->get()->getRowArray();
        if (! $rec || $rec['paid_on']) {
            return $this->back('error', 'This receipt is already paid.');
        }
        $this->db->table('subscription_receipts')->where('id', $id)->update([
            'paid_on' => $this->request->getPost('paid_on'), 'payment_mode' => $this->request->getPost('payment_mode'), 'reference' => trim((string) $this->request->getPost('reference')) ?: null,
        ]);
        $this->log((int) $rec['school_id'], 'Receipt ' . $rec['receipt_no'] . ' paid (' . inr($rec['total']) . ', ' . $this->request->getPost('payment_mode') . ')');

        return $this->back('success', $rec['receipt_no'] . ' marked as paid.');
    }

    /** Make an unpaid bill a GST bill (at the given %) or a bill without GST; amount stays, GST and total change */
    public function gst(int $id)
    {
        if ($r = $this->guard('receipts', 'edit')) {
            return $r;
        }
        $pct = $this->request->getPost('gst_pct');
        if (! is_numeric($pct) || (float) $pct < 0 || (float) $pct > 50) {
            return $this->back('error', 'Enter a GST % between 0 and 50.');
        }
        $pct = round((float) $pct, 2);
        $rec = $this->db->table('subscription_receipts')->where('id', $id)->get()->getRowArray();
        if (! $rec) {
            return $this->back('error', 'Receipt not found.');
        }
        if ($rec['paid_on']) {
            return $this->back('error', 'This receipt is paid, so its GST cannot change. Remove the payment first if it was recorded by mistake.');
        }
        if ((float) $rec['gst_pct'] === $pct) {
            return $this->back('success', 'No change – the bill is already ' . Billing::gstLabel($pct) . '.');
        }
        $tax  = round((float) $rec['amount'] * $pct / 100);
        $note = 'Changed to ' . Billing::gstLabel($pct) . ': total ₹' . number_format((float) $rec['total']) . ' → ₹' . number_format($rec['amount'] + $tax);
        $this->db->table('subscription_receipts')->where('id', $id)->where('paid_on', null)->update([
            'gst_pct' => $pct, 'tax' => $tax, 'total' => (float) $rec['amount'] + $tax, 'revised_at' => date('Y-m-d H:i:s'), 'revision_note' => $note,
        ]);
        $this->log((int) $rec['school_id'], 'Receipt ' . $rec['receipt_no'] . ': ' . $note);

        return $this->back('success', $rec['receipt_no'] . ' ' . lcfirst($note) . '.');
    }

    public function unpay(int $id)
    {
        if ($r = $this->guard('receipts', 'delete')) {
            return $r;
        }
        $rec = $this->db->table('subscription_receipts')->where('id', $id)->get()->getRowArray();
        if (! $rec || ! $rec['paid_on']) {
            return $this->back('error', 'This receipt is not paid.');
        }
        $this->db->table('subscription_receipts')->where('id', $id)->update(['paid_on' => null, 'payment_mode' => null, 'reference' => null]);
        $this->log((int) $rec['school_id'], 'Payment removed from receipt ' . $rec['receipt_no']);

        return $this->back('success', 'Payment removed from ' . $rec['receipt_no'] . '.');
    }

    public function payBulk()
    {
        if ($r = $this->guard('receipts', 'edit')) {
            return $r;
        }
        $ids  = array_map('intval', (array) $this->request->getPost('ids'));
        $mode = in_array($this->request->getPost('payment_mode'), self::MODES, true) ? $this->request->getPost('payment_mode') : 'NEFT';
        if (! $ids) {
            return $this->back('error', 'Select at least one receipt.');
        }
        $this->db->table('subscription_receipts')->whereIn('id', $ids)->where('paid_on', null)->update(['paid_on' => date('Y-m-d'), 'payment_mode' => $mode]);
        $n = $this->db->affectedRows();

        return $this->back('success', $n . ' receipt(s) marked as paid today (' . $mode . ').');
    }

    public function generate()
    {
        if ($r = $this->guard('receipts', 'create')) {
            return $r;
        }
        $created = $this->billing->generate();

        return $this->back($created ? 'success' : 'info', $created ? count($created) . ' receipt(s) created: ' . implode(', ', array_column($created, 'receipt_no')) : 'All receipts are up to date. The next ones are created on each school\'s billing date.');
    }
}
