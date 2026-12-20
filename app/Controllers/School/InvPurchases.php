<?php

namespace App\Controllers\School;

use App\Libraries\Inventory;
use App\Libraries\ServerTable;

/** Purchases (stock in) with the vendor's bill */
class InvPurchases extends InvBase
{
    public const MAX_BILL = 10 * 1024 * 1024;

    public function index(string $slug)
    {
        $vendors = $this->db->table('inv_vendors')->select('id, name')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray();
        $fy      = (int) date('Y') - ((int) date('n') < 4 ? 1 : 0);
        $sum     = $this->db->query('SELECT COUNT(*) n, COALESCE(SUM(total), 0) t, COALESCE(SUM(CASE WHEN pay_status <> "Paid" THEN total END), 0) unpaid FROM inv_purchases WHERE school_id = ? AND cancelled_at IS NULL AND bill_date >= ?', [$this->sid(), "$fy-04-01"])->getRowArray();

        return $this->render('inv_purchases', ['title' => 'Purchases', 'page' => 'inv-purchases', 'vendors' => $vendors, 'sum' => $sum, 'fy' => $fy]);
    }

    public function list(string $slug)
    {
        $r = $this->request;
        $b = $this->db->table('inv_purchases p')->select('p.*, v.name vendor, (SELECT GROUP_CONCAT(CONCAT(i.name, " × ", TRIM(TRAILING ".00" FROM l.qty)) SEPARATOR ", ") FROM inv_purchase_lines l JOIN inv_items i ON i.id = l.item_id WHERE l.purchase_id = p.id) item_lines', false)
            ->join('inv_vendors v', 'v.id = p.vendor_id', 'left')->where('p.school_id', $this->sid());
        if ($v = (int) $r->getGet('vendor')) {
            $b->where('p.vendor_id', $v);
        }
        if (in_array($r->getGet('pay'), ['Paid', 'Unpaid', 'Part paid'], true)) {
            $b->where('p.pay_status', $r->getGet('pay'))->where('p.cancelled_at', null);
        }
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->getGet($k))) {
                $b->where("p.bill_date $op", $r->getGet($k));
            }
        }

        return ServerTable::respond($b, [
            'search' => ['p.purchase_no', 'p.bill_no', 'v.name', 'p.note'], 'sort' => ['bill_date' => 'p.bill_date', 'purchase_no' => 'p.id', 'vendor' => 'v.name', 'total' => 'p.total'],
            'default' => ['p.bill_date', 'DESC'], 'tiebreak' => 'p.id', 'file' => 'purchases',
            'csv' => ['Purchase no.' => 'purchase_no', 'Bill date' => 'bill_date', 'Vendor' => 'vendor', 'Bill no.' => 'bill_no', 'Items' => 'item_lines', 'Subtotal' => 'subtotal', 'GST' => 'tax', 'Discount' => 'discount', 'Other' => 'other', 'Total' => 'total', 'Payment' => 'pay_status', 'Cancelled' => 'cancelled_at'],
        ]);
    }

    public function new(string $slug)
    {
        $l = $this->lookups();

        return $this->render('inv_purchase_form', ['title' => 'New Purchase', 'page' => 'inv-purchases', 'vendors' => $this->db->table('inv_vendors')->select('id, name, gstin')->where(['school_id' => $this->sid(), 'active' => 1])->orderBy('name')->get()->getResultArray(),
            'items' => array_values(array_filter($l['items'], static fn ($i) => $i['active'])), 'rooms' => array_values(array_filter($l['rooms'], static fn ($r) => $r['active'] && $r['store'])), 'units' => Inventory::UNITS,
            'next' => $this->inv()->nextPurchaseNo(date('Y-m-d'))]);
    }

    public function save(string $slug)
    {
        $p    = $this->request->getPost();
        $inv  = $this->inv();
        $date = (string) ($p['bill_date'] ?? '');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) {
            return $this->json(['error' => 'Enter the bill date (not in the future).']);
        }
        $vendor = (int) ($p['vendor_id'] ?? 0) ?: null;
        if ($vendor && ! $this->db->table('inv_vendors')->where(['id' => $vendor, 'school_id' => $this->sid()])->countAllResults()) {
            return $this->json(['error' => 'Vendor not found.']);
        }
        $room  = (int) ($p['store_room_id'] ?? 0) ?: null;
        if (! $room || ! isset($inv->stores()[$room])) {
            return $this->json(['error' => 'Choose the store room where the goods are kept.']);
        }
        $lines = json_decode((string) ($p['lines'] ?? '[]'), true);
        if (! is_array($lines) || ! $lines) {
            return $this->json(['error' => 'Add at least one item.']);
        }
        $items = array_column($this->lookups()['items'], null, 'id');
        $clean = [];
        $sub = $tax = 0.0;
        foreach ($lines as $n => $l) {
            $it  = $items[(int) ($l['item_id'] ?? 0)] ?? null;
            $row = $n + 1;
            if (! $it) {
                return $this->json(['error' => "Line $row: choose an item."]);
            }
            $qty  = $this->num($l['qty'] ?? 0);
            $rate = $this->num($l['rate'] ?? 0);
            $gst  = in_array((float) ($l['gst'] ?? 0), [0.0, 5.0, 12.0, 18.0, 28.0], true) ? (float) $l['gst'] : 0.0;
            if ($qty <= 0) {
                return $this->json(['error' => "Line $row ({$it['name']}): enter the quantity."]);
            }
            if ($it['type'] === 'asset' && ($qty != floor($qty) || $qty > 500)) {
                return $this->json(['error' => "Line $row ({$it['name']}): assets are counted one by one – a whole number up to 500."]);
            }
            $amt  = round($qty * $rate, 2);
            $sub += $amt;
            $tax += round($amt * $gst / 100, 2);
            $serials = $it['type'] === 'asset' ? array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', (string) ($l['serials'] ?? ''))))) : [];
            if (count($serials) > $qty) {
                return $this->json(['error' => "Line $row ({$it['name']}): " . count($serials) . " serial numbers for $qty units."]);
            }
            $exp = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($l['expiry'] ?? '')) ? $l['expiry'] : null;
            if ($it['type'] === 'consumable' && $it['track_expiry'] && ! $exp) {
                return $this->json(['error' => "Line $row ({$it['name']}): enter the expiry date."]);
            }
            $clean[] = ['it' => $it, 'qty' => $qty, 'expiry' => $it['type'] === 'consumable' ? $exp : null, 'rate' => $rate, 'gst' => $gst, 'amount' => $amt, 'serials' => $serials,
                'warranty' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($l['warranty'] ?? '')) ? $l['warranty'] : null, 'note' => mb_substr(trim((string) ($l['note'] ?? '')), 0, 255) ?: null];
        }
        $disc  = $this->num($p['discount'] ?? 0);
        $other = $this->num($p['other'] ?? 0);
        $total = round($sub + $tax - $disc + $other, 2);
        if ($total < 0) {
            return $this->json(['error' => 'The discount is more than the bill.']);
        }

        // the bill (optional): a PDF or a photo, kept privately
        $file = $this->request->getFile('bill');
        $bill = null;
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid()) {
                return $this->json(['error' => in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'The bill file is larger than this server allows (' . ini_get('upload_max_filesize') . ').' : 'The bill could not be uploaded.']);
            }
            if ($file->getSize() > self::MAX_BILL) {
                return $this->json(['error' => 'The bill file can be at most 10 MB.']);
            }
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
            $ext  = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
            if (! $ext || ($ext !== 'pdf' && ! @getimagesize($file->getTempName()))) {
                return $this->json(['error' => 'Upload the bill as a PDF or a photo (JPG, PNG, WebP).']);
            }
            $dir = 'inventory/' . $this->sid() . '/bills/' . date('Y');
            if (! is_dir(WRITEPATH . 'uploads/' . $dir)) {
                mkdir(WRITEPATH . 'uploads/' . $dir, 0775, true);
            }
            $path = $dir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
            if (! copy($file->getTempName(), WRITEPATH . 'uploads/' . $path)) {
                return $this->json(['error' => 'Could not save the bill file.']);
            }
            $bill = ['bill_path' => $path, 'bill_name' => preg_replace('/[^\pL\pN ._()-]+/u', '_', mb_substr($file->getClientName(), 0, 140)), 'bill_mime' => $mime];
        }

        $this->db->transBegin();
        $no = $inv->nextPurchaseNo($date);
        $this->db->table('inv_purchases')->insert(($bill ?? []) + ['school_id' => $this->sid(), 'purchase_no' => $no, 'vendor_id' => $vendor, 'bill_no' => mb_substr(trim((string) ($p['bill_no'] ?? '')), 0, 40) ?: null,
            'bill_date' => $date, 'store_room_id' => $room, 'subtotal' => round($sub, 2), 'tax' => round($tax, 2), 'discount' => $disc, 'other' => $other, 'total' => $total,
            'pay_status' => in_array($p['pay_status'] ?? '', ['Paid', 'Unpaid', 'Part paid'], true) ? $p['pay_status'] : 'Paid', 'note' => mb_substr(trim((string) ($p['note'] ?? '')), 0, 255) ?: null, 'created_by' => $this->me['id']]);
        $pid  = (int) $this->db->insertID();
        $tags = 0;
        foreach ($clean as $l) {
            $this->db->table('inv_purchase_lines')->insert(['purchase_id' => $pid, 'item_id' => $l['it']['id'], 'qty' => $l['qty'], 'rate' => $l['rate'], 'gst' => $l['gst'], 'amount' => $l['amount'], 'expiry' => $l['expiry'], 'note' => $l['note']]);
            $this->db->table('inv_items')->where('id', $l['it']['id'])->update(['last_rate' => round($l['rate'] * (1 + $l['gst'] / 100), 2)] + ($vendor ? ['vendor_id' => $l['it']['vendor_id'] ?: $vendor] : []));
            if ($l['it']['type'] === 'asset') {
                $inv->createAssets($l['it'], (int) $l['qty'], $pid, round($l['rate'] * (1 + $l['gst'] / 100), 2), $date, $room, $l['serials'], $l['warranty']);
                $tags += (int) $l['qty'];
            } else {
                $inv->move((int) $l['it']['id'], $room, $l['qty'], 'purchase', $pid, $no, $l['expiry']);
                $inv->log(['item_id' => $l['it']['id'], 'purchase_id' => $pid, 'action' => 'stock_in', 'qty' => $l['qty'], 'room_id' => $room, 'amount' => $l['amount'], 'note' => $no . ($l['expiry'] ? ' · expires ' . date('d M Y', strtotime($l['expiry'])) : '')]);
            }
        }
        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return $this->json(['error' => 'Could not save the purchase. Please try again.']);
        }
        $this->db->transCommit();

        return $this->json(['ok' => true, 'id' => $pid, 'message' => "Purchase $no saved · ₹" . number_format($total, 2) . ($tags ? " · $tags asset tag" . ($tags === 1 ? '' : 's') . ' made' : ''), 'url' => $this->url('inv/purchases/' . $pid)]);
    }

    private function purchase(int $id): ?array
    {
        return $this->db->query('SELECT p.*, v.name vendor, v.gstin vendor_gstin, v.phone vendor_phone, v.address vendor_address, u.name created_by_name FROM inv_purchases p
            LEFT JOIN inv_vendors v ON v.id = p.vendor_id LEFT JOIN users u ON u.id = p.created_by WHERE p.id = ? AND p.school_id = ?', [$id, $this->sid()])->getRowArray() ?: null;
    }

    public function show(string $slug, string $id)
    {
        $p = $this->purchase((int) $id);
        if (! $p) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $lines  = $this->db->query('SELECT l.*, i.name, i.type, i.unit FROM inv_purchase_lines l JOIN inv_items i ON i.id = l.item_id WHERE l.purchase_id = ? ORDER BY l.id', [$p['id']])->getResultArray();
        $assets = $this->db->query('SELECT a.id, a.tag, a.serial_no, a.status, a.item_id FROM inv_assets a WHERE a.purchase_id = ? ORDER BY a.id', [$p['id']])->getResultArray();

        return $this->render('inv_purchase_view', ['title' => 'Purchase ' . $p['purchase_no'], 'page' => 'inv-purchases', 'p' => $p, 'lines' => $lines, 'assets' => $assets,
            'room' => $this->inv()->rooms()[$p['store_room_id']]['label'] ?? '—', 'status' => Inventory::STATUS, 'canCancel' => ! $p['cancelled_at'] && $this->cancelBlock($p) === null]);
    }

    public function bill(string $slug, string $id)
    {
        $p = $this->purchase((int) $id);
        if (! $p || ! $p['bill_path'] || ! is_file(WRITEPATH . 'uploads/' . $p['bill_path'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Bill not found');
        }

        return $this->response->download(WRITEPATH . 'uploads/' . $p['bill_path'], null)->setFileName($p['bill_name'] ?: 'bill')->setContentType($p['bill_mime'])
            ->setHeader('X-Content-Type-Options', 'nosniff')->inline();
    }

    /** Why a purchase can't be cancelled (stock already used / assets already moved), or null */
    private function cancelBlock(array $p): ?string
    {
        foreach ($this->db->query('SELECT l.item_id, SUM(l.qty) q, i.name, i.type, (SELECT COALESCE(SUM(s.qty), 0) FROM inv_stock s WHERE s.item_id = l.item_id AND s.room_id = ?) here
                FROM inv_purchase_lines l JOIN inv_items i ON i.id = l.item_id WHERE l.purchase_id = ? GROUP BY l.item_id', [(int) $p['store_room_id'], $p['id']])->getResultArray() as $l) {
            if ($l['type'] === 'consumable' && $l['here'] + 0.001 < $l['q']) {
                return "Some {$l['name']} from this purchase has already been issued.";
            }
        }
        $moved = $this->db->query('SELECT a.tag FROM inv_assets a WHERE a.purchase_id = ? AND (a.status <> "store" OR EXISTS (SELECT 1 FROM inv_log l WHERE l.asset_id = a.id AND l.action NOT IN ("purchased","edited"))) LIMIT 1', [$p['id']])->getRow();

        return $moved ? "Asset {$moved->tag} from this purchase has already been used." : null;
    }

    public function cancel(string $slug, string $id)
    {
        $p = $this->purchase((int) $id);
        if (! $p || $p['cancelled_at']) {
            return $this->json(['error' => 'Purchase not found or already cancelled.']);
        }
        $reason = mb_substr(trim((string) $this->request->getPost('reason')), 0, 255);
        if ($reason === '') {
            return $this->json(['error' => 'Give the reason for cancelling.']);
        }
        $this->db->transBegin();
        if ($why = $this->cancelBlock($p)) {
            $this->db->transRollback();

            return $this->json(['error' => $why . ' Adjust the stock instead.']);
        }
        $inv = $this->inv();
        foreach ($this->db->query('SELECT l.item_id, l.qty FROM inv_purchase_lines l JOIN inv_items i ON i.id = l.item_id WHERE l.purchase_id = ? AND i.type = "consumable"', [$p['id']])->getResultArray() as $l) {
            $inv->move((int) $l['item_id'], (int) $p['store_room_id'], -(float) $l['qty'], 'purchase_cancel', (int) $p['id'], $p['purchase_no']);
        }
        $tags = array_column($this->db->table('inv_assets')->select('tag')->where('purchase_id', $p['id'])->get()->getResultArray(), 'tag');
        $this->db->table('inv_assets')->where('purchase_id', $p['id'])->delete();
        $this->db->table('inv_purchases')->where('id', $p['id'])->update(['cancelled_at' => date('Y-m-d H:i:s'), 'cancel_reason' => $reason]);
        $inv->log(['purchase_id' => $p['id'], 'action' => 'purchase_cancelled', 'amount' => $p['total'], 'note' => $p['purchase_no'] . ' · ' . $reason . ($tags ? ' · tags removed: ' . implode(', ', $tags) : '')]);
        $this->db->transCommit();

        return $this->json(['ok' => true, 'message' => "Purchase {$p['purchase_no']} cancelled; its stock is taken out."]);
    }
}
