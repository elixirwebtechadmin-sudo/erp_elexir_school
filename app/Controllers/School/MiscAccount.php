<?php

namespace App\Controllers\School;

use App\Libraries\ServerTable;

/**
 * Misc. Account – Deposit items and Non-deposit items: two separate registers of things the school buys and sells.
 * Add Item, Add Opening Stock, Purchase, Sale (buyer picked from the ERP – student or staff – or typed in),
 * Sales Report, Stock Report, Profit/Loss Report.
 */
class MiscAccount extends BaseSchool
{
    public const BOOKS = ['deposit' => 'Deposit Item', 'non_deposit' => 'NON Deposit Item'];
    public const MODES = ['Cash', 'UPI', 'Card', 'Cheque', 'Bank transfer'];
    private const PFX  = ['deposit' => ['DP', 'DS', 'DO'], 'non_deposit' => ['NP', 'NS', 'NO']];   // purchase, sale, opening

    private function sid(): int
    {
        return (int) $this->school['id'];
    }

    private function book(): string
    {
        $b = (string) ($this->request->getPost('book') ?? $this->request->getGet('book') ?? '');

        return isset(self::BOOKS[$b]) ? $b : 'deposit';
    }

    private function num($v): float
    {
        return round(max(0, (float) str_replace(',', '', (string) $v)), 2);
    }

    private function date($v): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) && strtotime((string) $v) ? (string) $v : null;
    }

    private function page(string $view, string $title, string $key, array $data = []): string
    {
        $book = $data['book'] ?? $this->book();

        return $this->render($view, $data + ['title' => $title . ' · ' . self::BOOKS[$book], 'page' => $key, 'book' => $book, 'books' => self::BOOKS, 'heading' => $title, 'modes' => self::MODES]);
    }

    private function items(string $book, bool $activeOnly = false): array
    {
        $b = $this->db->table('misc_items')->where(['school_id' => $this->sid(), 'book' => $book]);
        if ($activeOnly) {
            $b->where('active', 1);
        }

        return $b->orderBy('name')->get()->getResultArray();
    }

    private function item(int $id, string $book): ?array
    {
        return $this->db->table('misc_items')->where(['id' => $id, 'school_id' => $this->sid(), 'book' => $book])->get()->getRowArray() ?: null;
    }

    private function nextNo(int $which, string $book, string $date, string $table, string $col): string
    {
        $t  = strtotime($date);
        $y  = (int) date('Y', $t) - ((int) date('n', $t) < 4 ? 1 : 0);
        $p  = self::PFX[$book][$which] . '/' . substr((string) $y, 2) . substr((string) ($y + 1), 2) . '/';
        $n  = (int) ($this->db->query("SELECT MAX(CAST(SUBSTRING_INDEX($col, '/', -1) AS UNSIGNED)) m FROM $table WHERE school_id = ? AND $col LIKE ?", [$this->sid(), $p . '%'])->getRow()->m ?? 0);

        return $p . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
    }

    /* ----------------------------------------------------------- stock moves */

    /** Stock in at a cost per unit; keeps the weighted average cost */
    private function stockIn(int $itemId, float $qty, float $rate, string $kind, ?int $ref, string $date): void
    {
        $it  = $this->db->query('SELECT stock, avg_cost FROM misc_items WHERE id = ? FOR UPDATE', [$itemId])->getRow();
        $old = max(0, (float) $it->stock);
        $new = round((float) $it->stock + $qty, 2);
        $avg = $old + $qty > 0 ? (($old * (float) $it->avg_cost) + $qty * $rate) / ($old + $qty) : $rate;
        $this->db->table('misc_items')->where('id', $itemId)->update(['stock' => $new, 'avg_cost' => round($avg, 4)]);
        $this->db->table('misc_moves')->insert(['school_id' => $this->sid(), 'item_id' => $itemId, 'move_date' => $date, 'kind' => $kind, 'qty' => $qty, 'rate' => $rate, 'balance' => $new, 'ref_id' => $ref, 'by_id' => $this->me['id']]);
    }

    /** Stock out at the average cost; returns the cost, or null if not enough stock */
    private function stockOut(int $itemId, float $qty, string $kind, ?int $ref, string $date, ?float $atRate = null): ?float
    {
        $it = $this->db->query('SELECT stock, avg_cost FROM misc_items WHERE id = ? FOR UPDATE', [$itemId])->getRow();
        if ((float) $it->stock + 0.001 < $qty) {
            return null;
        }
        $rate = $atRate ?? (float) $it->avg_cost;
        $new  = round((float) $it->stock - $qty, 2);
        $avg  = (float) $it->avg_cost;
        if ($atRate !== null) {   // taking a purchase back out: undo its effect on the average
            $avg = $new > 0 ? max(0, ((float) $it->stock * $avg - $qty * $atRate) / $new) : $avg;
        }
        $this->db->table('misc_items')->where('id', $itemId)->update(['stock' => $new, 'avg_cost' => round($avg, 4)]);
        $this->db->table('misc_moves')->insert(['school_id' => $this->sid(), 'item_id' => $itemId, 'move_date' => $date, 'kind' => $kind, 'qty' => -$qty, 'rate' => $rate, 'balance' => $new, 'ref_id' => $ref, 'by_id' => $this->me['id']]);

        return round($qty * $rate, 2);
    }

    /* ------------------------------------------------------------------ items */

    public function itemsPage(string $slug)
    {
        $book = $this->book();
        $rows = $this->items($book);
        $cats = array_values(array_unique(array_filter(array_column($rows, 'category'))));
        sort($cats);

        return $this->page('misc_items', 'Add Item', 'misc-items', ['items' => $rows, 'cats' => $cats]);
    }

    public function saveItem(string $slug)
    {
        $p    = $this->request->getPost();
        $book = $this->book();
        $id   = (int) ($p['id'] ?? 0);
        $name = trim((string) ($p['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            return $this->json(['error' => 'Give the item a name.']);
        }
        if ($id && ! $this->item($id, $book)) {
            return $this->json(['error' => 'Item not found.']);
        }
        if ($this->db->table('misc_items')->where(['school_id' => $this->sid(), 'book' => $book, 'name' => $name])->where('id !=', $id)->countAllResults()) {
            return $this->json(['error' => "There is already an item called “{$name}” in " . self::BOOKS[$book] . '.']);
        }
        $gst = (float) ($p['gst'] ?? 0);
        $row = ['name' => $name, 'category' => mb_substr(trim((string) ($p['category'] ?? '')), 0, 60) ?: null, 'unit' => mb_substr(trim((string) ($p['unit'] ?? '')), 0, 20) ?: 'pcs',
            'code' => mb_substr(trim((string) ($p['code'] ?? '')), 0, 30) ?: null, 'hsn' => mb_substr(preg_replace('/\D/', '', (string) ($p['hsn'] ?? '')), 0, 10) ?: null,
            'purchase_rate' => $this->num($p['purchase_rate'] ?? 0), 'sale_rate' => $this->num($p['sale_rate'] ?? 0), 'gst' => in_array($gst, [0.0, 5.0, 12.0, 18.0, 28.0], true) ? $gst : 0,
            'min_stock' => $this->num($p['min_stock'] ?? 0), 'active' => ($p['active'] ?? '1') === '0' ? 0 : 1];
        if ($id) {
            $this->db->table('misc_items')->where('id', $id)->update($row);
        } else {
            $this->db->table('misc_items')->insert($row + ['school_id' => $this->sid(), 'book' => $book]);
        }

        return $this->json(['ok' => true, 'message' => "Item “{$name}” saved."]);
    }

    public function deleteItem(string $slug, string $id)
    {
        $it = $this->item((int) $id, $this->book());
        if (! $it) {
            return $this->json(['error' => 'Item not found.']);
        }
        if ($this->db->table('misc_moves')->where('item_id', $it['id'])->countAllResults()) {
            return $this->json(['error' => 'This item has stock entries, so it can’t be deleted. Switch it off instead.']);
        }
        $this->db->table('misc_items')->where('id', $it['id'])->delete();

        return $this->json(['ok' => true, 'message' => "Item “{$it['name']}” deleted."]);
    }

    /* ---------------------------------------------- purchases & opening stock */

    public function openingPage(string $slug)
    {
        return $this->page('misc_purchase', 'Add Opening Stock', 'misc-opening', ['kind' => 'opening', 'items' => $this->items($this->book(), true), 'vendors' => []]);
    }

    public function purchasePage(string $slug)
    {
        $vendors = $this->db->table('inv_vendors')->select('id, name, phone')->where(['school_id' => $this->sid(), 'active' => 1])->orderBy('name')->get()->getResultArray();

        return $this->page('misc_purchase', 'Purchase', 'misc-purchase', ['kind' => 'purchase', 'items' => $this->items($this->book(), true), 'vendors' => $vendors]);
    }

    public function purchaseList(string $slug)
    {
        $r = $this->request;
        $b = $this->db->table('misc_purchases p')->select('p.*, (SELECT GROUP_CONCAT(CONCAT(i.name, " × ", TRIM(TRAILING ".00" FROM l.qty)) SEPARATOR ", ") FROM misc_purchase_lines l JOIN misc_items i ON i.id = l.item_id WHERE l.purchase_id = p.id) item_lines', false)
            ->where(['p.school_id' => $this->sid(), 'p.book' => $this->book(), 'p.kind' => $r->getGet('kind') === 'opening' ? 'opening' : 'purchase']);
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if ($d = $this->date($r->getGet($k))) {
                $b->where("p.bill_date $op", $d);
            }
        }

        return ServerTable::respond($b, ['search' => ['p.purchase_no', 'p.vendor_name', 'p.bill_no', 'p.note'], 'sort' => ['bill_date' => 'p.bill_date', 'total' => 'p.total'], 'default' => ['p.bill_date', 'DESC'], 'tiebreak' => 'p.id',
            'file' => 'misc-purchases', 'csv' => ['No.' => 'purchase_no', 'Date' => 'bill_date', 'Vendor' => 'vendor_name', 'Bill no.' => 'bill_no', 'Items' => 'item_lines', 'Subtotal' => 'subtotal', 'GST' => 'tax', 'Discount' => 'discount', 'Other' => 'other', 'Total' => 'total', 'Paid' => 'paid', 'Mode' => 'pay_mode', 'Cancelled' => 'cancelled_at']]);
    }

    public function savePurchase(string $slug)
    {
        $p    = $this->request->getPost();
        $book = $this->book();
        $kind = ($p['kind'] ?? '') === 'opening' ? 'opening' : 'purchase';
        $date = $this->date($p['bill_date'] ?? '');
        if (! $date || $date > date('Y-m-d')) {
            return $this->json(['error' => 'Enter the date (not in the future).']);
        }
        // vendor: picked from the list, or typed in
        $vid = (int) ($p['vendor_id'] ?? 0) ?: null;
        $vname = trim((string) ($p['vendor_name'] ?? ''));
        if ($vid) {
            $v = $this->db->table('inv_vendors')->where(['id' => $vid, 'school_id' => $this->sid()])->get()->getRowArray();
            if (! $v) {
                return $this->json(['error' => 'Vendor not found.']);
            }
            $vname = $v['name'];
        }
        $lines = json_decode((string) ($p['lines'] ?? '[]'), true);
        if (! is_array($lines) || ! $lines) {
            return $this->json(['error' => 'Add at least one item.']);
        }
        $clean = [];
        $sub = $tax = 0.0;
        foreach ($lines as $n => $l) {
            $it = $this->item((int) ($l['item_id'] ?? 0), $book);
            if (! $it) {
                return $this->json(['error' => 'Line ' . ($n + 1) . ': choose an item.']);
            }
            $qty  = $this->num($l['qty'] ?? 0);
            $rate = $this->num($l['rate'] ?? 0);
            $gst  = $kind === 'opening' ? 0.0 : (in_array((float) ($l['gst'] ?? 0), [0.0, 5.0, 12.0, 18.0, 28.0], true) ? (float) $l['gst'] : 0.0);
            if ($qty <= 0) {
                return $this->json(['error' => "Line " . ($n + 1) . " ({$it['name']}): enter the quantity."]);
            }
            $amt  = round($qty * $rate, 2);
            $sub += $amt;
            $tax += round($amt * $gst / 100, 2);
            $clean[] = ['it' => $it, 'qty' => $qty, 'rate' => $rate, 'gst' => $gst, 'amount' => $amt];
        }
        $disc  = $kind === 'opening' ? 0 : $this->num($p['discount'] ?? 0);
        $other = $kind === 'opening' ? 0 : $this->num($p['other'] ?? 0);
        $total = round($sub + $tax - $disc + $other, 2);
        if ($total < 0) {
            return $this->json(['error' => 'The discount is more than the bill.']);
        }
        $bill = null;
        $file = $this->request->getFile('bill');
        if ($kind === 'purchase' && $file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid() || $file->getSize() > 10 * 1024 * 1024) {
                return $this->json(['error' => $file->isValid() ? 'The bill file can be at most 10 MB.' : 'The bill could not be uploaded (server limit ' . ini_get('upload_max_filesize') . ').']);
            }
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
            $ext  = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
            if (! $ext || ($ext !== 'pdf' && ! @getimagesize($file->getTempName()))) {
                return $this->json(['error' => 'Upload the bill as a PDF or a photo (JPG, PNG, WebP).']);
            }
            $dir = 'misc/' . $this->sid() . '/' . date('Y');
            if (! is_dir(WRITEPATH . 'uploads/' . $dir)) {
                mkdir(WRITEPATH . 'uploads/' . $dir, 0775, true);
            }
            $path = $dir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
            copy($file->getTempName(), WRITEPATH . 'uploads/' . $path);
            $bill = ['bill_path' => $path, 'bill_name' => preg_replace('/[^\pL\pN ._()-]+/u', '_', mb_substr($file->getClientName(), 0, 140)), 'bill_mime' => $mime];
        }
        // the cost of each unit (without GST), with the bill discount shared out
        $share = $sub > 0 && $disc > 0 ? max(0, 1 - $disc / ($sub + $tax)) : 1;

        $this->db->transBegin();
        $no = $this->nextNo($kind === 'opening' ? 2 : 0, $book, $date, 'misc_purchases', 'purchase_no');
        $this->db->table('misc_purchases')->insert(($bill ?? []) + ['school_id' => $this->sid(), 'book' => $book, 'kind' => $kind, 'purchase_no' => $no, 'vendor_id' => $vid, 'vendor_name' => mb_substr($vname, 0, 120) ?: null,
            'vendor_phone' => mb_substr(preg_replace('/[^\d+ ]/', '', (string) ($p['vendor_phone'] ?? '')), 0, 20) ?: null, 'bill_no' => mb_substr(trim((string) ($p['bill_no'] ?? '')), 0, 40) ?: null, 'bill_date' => $date,
            'subtotal' => round($sub, 2), 'tax' => round($tax, 2), 'discount' => $disc, 'other' => $other, 'total' => $total,
            'pay_mode' => in_array($p['pay_mode'] ?? '', self::MODES, true) ? $p['pay_mode'] : ($kind === 'opening' ? null : 'Cash'), 'paid' => $kind === 'opening' ? 0 : min($total, $this->num($p['paid'] ?? $total)),
            'note' => mb_substr(trim((string) ($p['note'] ?? '')), 0, 255) ?: null, 'created_by' => $this->me['id']]);
        $pid = (int) $this->db->insertID();
        foreach ($clean as $l) {
            $this->db->table('misc_purchase_lines')->insert(['purchase_id' => $pid, 'item_id' => $l['it']['id'], 'qty' => $l['qty'], 'rate' => $l['rate'], 'gst' => $l['gst'], 'amount' => $l['amount']]);
            $this->stockIn((int) $l['it']['id'], $l['qty'], round($l['rate'] * $share, 4), $kind, $pid, $date);
            if ($kind === 'purchase' && $l['rate'] > 0) {
                $this->db->table('misc_items')->where('id', $l['it']['id'])->update(['purchase_rate' => $l['rate']]);
            }
        }
        $this->db->transCommit();

        return $this->json(['ok' => true, 'message' => ($kind === 'opening' ? "Opening stock $no saved" : "Purchase $no saved · ₹" . number_format($total, 2)) . '.']);
    }

    public function bill(string $slug, string $id)
    {
        $p = $this->db->table('misc_purchases')->where(['id' => (int) $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $p || ! $p['bill_path'] || ! is_file(WRITEPATH . 'uploads/' . $p['bill_path'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->download(WRITEPATH . 'uploads/' . $p['bill_path'], null)->setFileName($p['bill_name'] ?: 'bill')->setContentType($p['bill_mime'])->setHeader('X-Content-Type-Options', 'nosniff')->inline();
    }

    public function cancelPurchase(string $slug, string $id)
    {
        $p = $this->db->table('misc_purchases')->where(['id' => (int) $id, 'school_id' => $this->sid()])->get()->getRowArray();
        $why = mb_substr(trim((string) $this->request->getPost('reason')), 0, 255);
        if (! $p || $p['cancelled_at']) {
            return $this->json(['error' => 'Not found or already cancelled.']);
        }
        if ($why === '') {
            return $this->json(['error' => 'Give the reason.']);
        }
        $share = $p['discount'] > 0 && ($p['subtotal'] + $p['tax']) > 0 ? max(0, 1 - $p['discount'] / ($p['subtotal'] + $p['tax'])) : 1;
        $this->db->transBegin();
        foreach ($this->db->query('SELECT l.*, i.name FROM misc_purchase_lines l JOIN misc_items i ON i.id = l.item_id WHERE l.purchase_id = ?', [$p['id']])->getResultArray() as $l) {
            if ($this->stockOut((int) $l['item_id'], (float) $l['qty'], $p['kind'] === 'opening' ? 'opening_cancel' : 'purchase_cancel', (int) $p['id'], date('Y-m-d'), round($l['rate'] * $share, 4)) === null) {
                $this->db->transRollback();

                return $this->json(['error' => "Some {$l['name']} from this entry has already been sold, so it can’t be cancelled."]);
            }
        }
        $this->db->table('misc_purchases')->where('id', $p['id'])->update(['cancelled_at' => date('Y-m-d H:i:s'), 'cancel_reason' => $why]);
        $this->db->transCommit();

        return $this->json(['ok' => true, 'message' => "{$p['purchase_no']} cancelled; its stock is taken out."]);
    }

    /* ------------------------------------------------------------------- sale */

    public function salePage(string $slug)
    {
        return $this->page('misc_sale', 'Sale', 'misc-sale', ['items' => $this->items($this->book(), true)]);
    }

    /** Buyers from the ERP: students of this session (name, admission no., father's phone) and staff */
    public function buyers(string $slug)
    {
        $q   = trim((string) $this->request->getGet('q'));
        $who = $this->request->getGet('who') === 'staff' ? 'staff' : 'student';
        if (mb_strlen($q) < 2) {
            return $this->json(['rows' => []]);
        }
        if ($who === 'staff') {
            $rows = $this->db->query('SELECT u.id, u.name, u.phone, COALESCE(NULLIF(sp.designation, ""), r.name) info, sp.employee_code code FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
                WHERE u.school_id = ? AND u.status = "Active" AND r.role_key IN ("school_admin","teacher") AND (u.name LIKE ? OR sp.employee_code LIKE ? OR u.phone LIKE ?) ORDER BY u.name LIMIT 15',
                [$this->sid(), "%$q%", "$q%", "%$q%"])->getResultArray();
        } else {
            $rows = $this->db->query('SELECT e.id, st.name, st.admission_no code, st.father_name, COALESCE(NULLIF(st.father_phone, ""), st.mother_phone) phone, CONCAT(c.name, "-", sec.name) info
                FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
                WHERE e.school_id = ? AND e.session_id = ? AND st.status = "Active"' . \App\Libraries\Permissions::scopeSql('e.section_id') . ' AND (st.name LIKE ? OR st.admission_no LIKE ? OR st.father_phone LIKE ?) ORDER BY st.name LIMIT 15',
                [$this->sid(), (int) ($this->session['id'] ?? 0), "%$q%", "$q%", "%$q%"])->getResultArray();
        }

        return $this->json(['rows' => $who === 'staff' ? $rows : array_map([\App\Libraries\Permissions::class, 'maskRow'], $rows)]);
    }

    public function saveSale(string $slug)
    {
        $p    = $this->request->getPost();
        $book = $this->book();
        $date = $this->date($p['sale_date'] ?? '');
        if (! $date || $date > date('Y-m-d')) {
            return $this->json(['error' => 'Enter the sale date (not in the future).']);
        }
        $type = in_array($p['buyer_type'] ?? '', ['student', 'staff', 'other'], true) ? $p['buyer_type'] : 'other';
        $enr = $uid = null;
        $name = trim((string) ($p['buyer_name'] ?? ''));
        $info = mb_substr(trim((string) ($p['buyer_info'] ?? '')), 0, 120) ?: null;
        $phone = mb_substr(preg_replace('/[^\d+ ]/', '', (string) ($p['buyer_phone'] ?? '')), 0, 20) ?: null;
        if ($type === 'student') {
            $s = $this->db->query('SELECT e.id, st.name, st.admission_no, CONCAT(c.name, "-", sec.name) cls FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
                WHERE e.id = ? AND e.school_id = ?', [(int) ($p['enrollment_id'] ?? 0), $this->sid()])->getRowArray();
            if (! $s) {
                return $this->json(['error' => 'Pick the student from the search list (or choose “Other” to type a name).']);
            }
            [$enr, $name, $info] = [(int) $s['id'], $s['name'], 'Class ' . $s['cls'] . ' · Adm ' . $s['admission_no']];
        } elseif ($type === 'staff') {
            $u = $this->db->query('SELECT u.id, u.name, COALESCE(NULLIF(sp.designation, ""), "Staff") des FROM users u LEFT JOIN staff_profiles sp ON sp.user_id = u.id WHERE u.id = ? AND u.school_id = ?', [(int) ($p['user_id'] ?? 0), $this->sid()])->getRowArray();
            if (! $u) {
                return $this->json(['error' => 'Pick the staff member from the search list (or choose “Other”).']);
            }
            [$uid, $name, $info] = [(int) $u['id'], $u['name'], $u['des']];
        }
        if ($name === '' || mb_strlen($name) > 120) {
            return $this->json(['error' => 'Enter the buyer’s name.']);
        }
        $lines = json_decode((string) ($p['lines'] ?? '[]'), true);
        if (! is_array($lines) || ! $lines) {
            return $this->json(['error' => 'Add at least one item.']);
        }
        $clean = [];
        $sub = $tax = 0.0;
        foreach ($lines as $n => $l) {
            $it = $this->item((int) ($l['item_id'] ?? 0), $book);
            if (! $it) {
                return $this->json(['error' => 'Line ' . ($n + 1) . ': choose an item.']);
            }
            $qty  = $this->num($l['qty'] ?? 0);
            $rate = $this->num($l['rate'] ?? 0);
            if ($qty <= 0) {
                return $this->json(['error' => "{$it['name']}: enter the quantity."]);
            }
            $amt  = round($qty * $rate, 2);
            $sub += $amt;
            $tax += round($amt * (float) $it['gst'] / 100, 2);
            $clean[] = ['it' => $it, 'qty' => $qty, 'rate' => $rate, 'gst' => (float) $it['gst'], 'amount' => $amt];
        }
        $disc  = $this->num($p['discount'] ?? 0);
        $total = round($sub + $tax - $disc, 2);
        if ($total < 0) {
            return $this->json(['error' => 'The discount is more than the bill.']);
        }
        $paid = min($total, $this->num($p['paid'] ?? $total));
        $mode = in_array($p['pay_mode'] ?? '', self::MODES, true) ? $p['pay_mode'] : 'Cash';

        $this->db->transBegin();
        $no = $this->nextNo(1, $book, $date, 'misc_sales', 'sale_no');
        $this->db->table('misc_sales')->insert(['school_id' => $this->sid(), 'book' => $book, 'sale_no' => $no, 'sale_date' => $date, 'buyer_type' => $type, 'enrollment_id' => $enr, 'user_id' => $uid,
            'buyer_name' => $name, 'buyer_phone' => $phone, 'buyer_info' => $info, 'subtotal' => round($sub, 2), 'tax' => round($tax, 2), 'discount' => $disc, 'total' => $total,
            'paid' => $paid, 'pay_mode' => $paid > 0 ? $mode : null, 'txn_ref' => mb_substr(trim((string) ($p['txn_ref'] ?? '')), 0, 60) ?: null, 'note' => mb_substr(trim((string) ($p['note'] ?? '')), 0, 255) ?: null, 'created_by' => $this->me['id']]);
        $sid  = (int) $this->db->insertID();
        $cost = 0.0;
        foreach ($clean as $l) {
            $c = $this->stockOut((int) $l['it']['id'], $l['qty'], 'sale', $sid, $date);
            if ($c === null) {
                $this->db->transRollback();
                $have = (float) $this->db->table('misc_items')->select('stock')->where('id', $l['it']['id'])->get()->getRow()->stock;

                return $this->json(['error' => "Only " . rtrim(rtrim(number_format($have, 2, '.', ''), '0'), '.') . " {$l['it']['unit']} of {$l['it']['name']} in stock."]);
            }
            $cost += $c;
            $this->db->table('misc_sale_lines')->insert(['sale_id' => $sid, 'item_id' => $l['it']['id'], 'qty' => $l['qty'], 'rate' => $l['rate'], 'gst' => $l['gst'], 'amount' => $l['amount'], 'cost' => $c]);
        }
        $this->db->table('misc_sales')->where('id', $sid)->update(['cost' => round($cost, 2)]);
        if ($paid > 0) {
            $this->db->table('misc_payments')->insert(['school_id' => $this->sid(), 'sale_id' => $sid, 'amount' => $paid, 'mode' => $mode, 'txn_ref' => mb_substr(trim((string) ($p['txn_ref'] ?? '')), 0, 60) ?: null, 'paid_on' => $date, 'by_id' => $this->me['id']]);
        }
        $this->db->transCommit();

        return $this->json(['ok' => true, 'id' => $sid, 'message' => "Sale $no saved · ₹" . number_format($total, 2) . ($paid < $total ? ' · ₹' . number_format($total - $paid, 2) . ' due' : ''), 'url' => $this->url('misc/sale/' . $sid . '?book=' . $book)]);
    }

    public function receipt(string $slug, string $id)
    {
        $s = $this->db->query('SELECT s.*, u.name by_name FROM misc_sales s LEFT JOIN users u ON u.id = s.created_by WHERE s.id = ? AND s.school_id = ?', [(int) $id, $this->sid()])->getRowArray();
        if (! $s) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $lines = $this->db->query('SELECT l.*, i.name, i.unit, i.hsn FROM misc_sale_lines l JOIN misc_items i ON i.id = l.item_id WHERE l.sale_id = ? ORDER BY l.id', [$s['id']])->getResultArray();
        $pays  = $this->db->table('misc_payments')->where('sale_id', $s['id'])->orderBy('id')->get()->getResultArray();

        return $this->page('misc_receipt', 'Sale ' . $s['sale_no'], 'misc-sale', ['s' => $s, 'lines' => $lines, 'pays' => $pays, 'book' => $s['book']]);
    }

    public function collect(string $slug, string $id)
    {
        $s = $this->db->table('misc_sales')->where(['id' => (int) $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $s || $s['cancelled_at']) {
            return $this->json(['error' => 'Sale not found.']);
        }
        $due = round($s['total'] - $s['paid'], 2);
        $amt = min($due, $this->num($this->request->getPost('amount')));
        $mode = in_array($this->request->getPost('mode'), self::MODES, true) ? $this->request->getPost('mode') : 'Cash';
        if ($amt <= 0) {
            return $this->json(['error' => $due > 0 ? 'Enter the amount received.' : 'Nothing is due on this sale.']);
        }
        $this->db->table('misc_payments')->insert(['school_id' => $this->sid(), 'sale_id' => $s['id'], 'amount' => $amt, 'mode' => $mode, 'txn_ref' => mb_substr(trim((string) $this->request->getPost('txn_ref')), 0, 60) ?: null,
            'paid_on' => $this->date($this->request->getPost('date')) ?? date('Y-m-d'), 'by_id' => $this->me['id']]);
        $this->db->table('misc_sales')->where('id', $s['id'])->update(['paid' => round($s['paid'] + $amt, 2), 'pay_mode' => $s['pay_mode'] ?: $mode]);

        return $this->json(['ok' => true, 'message' => '₹' . number_format($amt, 2) . " received for {$s['sale_no']}." . ($due - $amt > 0 ? ' ₹' . number_format($due - $amt, 2) . ' still due.' : ' Fully paid.')]);
    }

    public function cancelSale(string $slug, string $id)
    {
        $s = $this->db->table('misc_sales')->where(['id' => (int) $id, 'school_id' => $this->sid()])->get()->getRowArray();
        $why = mb_substr(trim((string) $this->request->getPost('reason')), 0, 255);
        if (! $s || $s['cancelled_at']) {
            return $this->json(['error' => 'Not found or already cancelled.']);
        }
        if ($why === '') {
            return $this->json(['error' => 'Give the reason.']);
        }
        $this->db->transBegin();
        foreach ($this->db->table('misc_sale_lines')->where('sale_id', $s['id'])->get()->getResultArray() as $l) {
            $this->stockIn((int) $l['item_id'], (float) $l['qty'], $l['qty'] > 0 ? round($l['cost'] / $l['qty'], 4) : 0, 'sale_cancel', (int) $s['id'], date('Y-m-d'));
        }
        $this->db->table('misc_sales')->where('id', $s['id'])->update(['cancelled_at' => date('Y-m-d H:i:s'), 'cancel_reason' => $why]);
        $this->db->transCommit();

        return $this->json(['ok' => true, 'message' => "Sale {$s['sale_no']} cancelled; the items are back in stock." . ($s['paid'] > 0 ? ' Refund ₹' . number_format((float) $s['paid'], 2) . ' to the buyer.' : '')]);
    }

    /* ---------------------------------------------------------------- reports */

    public function salesReport(string $slug)
    {
        return $this->page('misc_sales', 'Sales Report', 'misc-sales', ['items' => $this->items($this->book())]);
    }

    private function salesQuery()
    {
        $r = $this->request;
        $b = $this->db->table('misc_sales s')->where(['s.school_id' => $this->sid(), 's.book' => $this->book()]);
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if ($d = $this->date($r->getGet($k))) {
                $b->where("s.sale_date $op", $d);
            }
        }
        if (in_array($r->getGet('buyer'), ['student', 'staff', 'other'], true)) {
            $b->where('s.buyer_type', $r->getGet('buyer'));
        }
        if (in_array($r->getGet('mode'), self::MODES, true)) {
            $b->where('s.pay_mode', $r->getGet('mode'));
        }
        if ($r->getGet('status') === 'due') {
            $b->where('s.cancelled_at', null)->where('s.total > s.paid');
        } elseif ($r->getGet('status') === 'cancelled') {
            $b->where('s.cancelled_at IS NOT NULL');
        }
        if ($i = (int) $r->getGet('item')) {
            $b->where('EXISTS (SELECT 1 FROM misc_sale_lines x WHERE x.sale_id = s.id AND x.item_id = ' . $i . ')');
        }

        return $b;
    }

    public function salesList(string $slug)
    {
        $b = $this->salesQuery()->select('s.*, (SELECT GROUP_CONCAT(CONCAT(i.name, " × ", TRIM(TRAILING ".00" FROM l.qty)) SEPARATOR ", ") FROM misc_sale_lines l JOIN misc_items i ON i.id = l.item_id WHERE l.sale_id = s.id) item_lines', false);

        return ServerTable::respond($b, ['search' => ['s.sale_no', 's.buyer_name', 's.buyer_info', 's.buyer_phone', 's.txn_ref'], 'sort' => ['sale_date' => 's.sale_date', 'sale_no' => 's.id', 'buyer_name' => 's.buyer_name', 'total' => 's.total'],
            'default' => ['s.sale_date', 'DESC'], 'tiebreak' => 's.id', 'file' => 'sales-report',
            'csv' => ['Receipt' => 'sale_no', 'Date' => 'sale_date', 'Buyer' => 'buyer_name', 'Buyer type' => 'buyer_type', 'Class / details' => 'buyer_info', 'Phone' => 'buyer_phone', 'Items' => 'item_lines',
                'Subtotal' => 'subtotal', 'GST' => 'tax', 'Discount' => 'discount', 'Total' => 'total', 'Paid' => 'paid', 'Due' => fn ($x) => $x['cancelled_at'] ? 0 : round($x['total'] - $x['paid'], 2), 'Mode' => 'pay_mode', 'Cancelled' => 'cancelled_at']]);
    }

    public function salesSummary(string $slug)
    {
        $t = $this->salesQuery()->select('COUNT(*) n, COALESCE(SUM(s.total), 0) total, COALESCE(SUM(s.paid), 0) paid, COALESCE(SUM(s.total - s.paid), 0) due, COALESCE(SUM(s.subtotal - s.discount - s.cost), 0) profit', false)->where('s.cancelled_at', null)->get()->getRowArray();
        $m = $this->salesQuery()->select('s.pay_mode, COALESCE(SUM(s.paid), 0) amt', false)->where('s.cancelled_at', null)->where('s.paid >', 0)->groupBy('s.pay_mode')->get()->getResultArray();

        return $this->json(['sum' => $t, 'modes' => $m]);
    }

    public function stockReport(string $slug)
    {
        $book = $this->book();
        $from = $this->date($this->request->getGet('from')) ?? (((int) date('Y') - ((int) date('n') < 4 ? 1 : 0)) . '-04-01');
        $to   = $this->date($this->request->getGet('to')) ?? date('Y-m-d');
        $rows = $this->db->query('SELECT i.id, i.name, i.category, i.unit, i.min_stock, i.sale_rate, i.avg_cost, i.stock now_stock, i.active,
                COALESCE(SUM(CASE WHEN m.move_date < ? THEN m.qty END), 0) open_qty,
                COALESCE(SUM(CASE WHEN m.move_date BETWEEN ? AND ? AND m.kind IN ("opening","purchase") THEN m.qty END), 0) in_qty,
                COALESCE(SUM(CASE WHEN m.move_date BETWEEN ? AND ? AND m.kind = "sale" THEN -m.qty END), 0) sold_qty,
                COALESCE(SUM(CASE WHEN m.move_date BETWEEN ? AND ? AND m.kind NOT IN ("opening","purchase","sale") THEN m.qty END), 0) other_qty,
                COALESCE(SUM(CASE WHEN m.move_date <= ? THEN m.qty END), 0) close_qty
            FROM misc_items i LEFT JOIN misc_moves m ON m.item_id = i.id WHERE i.school_id = ? AND i.book = ? GROUP BY i.id ORDER BY i.category IS NULL, i.category, i.name',
            [$from, $from, $to, $from, $to, $from, $to, $to, $this->sid(), $book])->getResultArray();

        return $this->page('misc_stock', 'Stock Report', 'misc-stock', ['rows' => $rows, 'from' => $from, 'to' => $to]);
    }

    public function profitLoss(string $slug)
    {
        $book = $this->book();
        $from = $this->date($this->request->getGet('from')) ?? (((int) date('Y') - ((int) date('n') < 4 ? 1 : 0)) . '-04-01');
        $to   = $this->date($this->request->getGet('to')) ?? date('Y-m-d');
        // the bill discount is shared over its lines by value
        $rows = $this->db->query('SELECT i.id, i.name, i.category, i.unit, SUM(l.qty) qty, SUM(l.amount) gross,
                SUM(CASE WHEN s.subtotal > 0 THEN l.amount * s.discount / s.subtotal ELSE 0 END) disc, SUM(l.cost) cost
            FROM misc_sale_lines l JOIN misc_sales s ON s.id = l.sale_id JOIN misc_items i ON i.id = l.item_id
            WHERE s.school_id = ? AND s.book = ? AND s.cancelled_at IS NULL AND s.sale_date BETWEEN ? AND ? GROUP BY i.id ORDER BY i.category IS NULL, i.category, i.name', [$this->sid(), $book, $from, $to])->getResultArray();
        $bought = (float) ($this->db->query('SELECT COALESCE(SUM(total), 0) t FROM misc_purchases WHERE school_id = ? AND book = ? AND kind = "purchase" AND cancelled_at IS NULL AND bill_date BETWEEN ? AND ?', [$this->sid(), $book, $from, $to])->getRow()->t);
        $value  = (float) ($this->db->query('SELECT COALESCE(SUM(stock * avg_cost), 0) v FROM misc_items WHERE school_id = ? AND book = ?', [$this->sid(), $book])->getRow()->v);

        return $this->page('misc_pl', 'Profit/Loss Report', 'misc-pl', ['rows' => $rows, 'from' => $from, 'to' => $to, 'bought' => $bought, 'stockValue' => $value]);
    }

    public function itemHistory(string $slug, string $id)
    {
        $it = $this->item((int) $id, $this->book());
        if (! $it) {
            return $this->json(['error' => 'Item not found.']);
        }
        $rows = $this->db->query('SELECT m.*, u.name by_name, COALESCE(p.purchase_no, s.sale_no) ref_no, COALESCE(p.vendor_name, s.buyer_name) party FROM misc_moves m LEFT JOIN users u ON u.id = m.by_id
            LEFT JOIN misc_purchases p ON p.id = m.ref_id AND m.kind IN ("opening","purchase","purchase_cancel","opening_cancel") LEFT JOIN misc_sales s ON s.id = m.ref_id AND m.kind IN ("sale","sale_cancel")
            WHERE m.item_id = ? ORDER BY m.move_date DESC, m.id DESC LIMIT 300', [$it['id']])->getResultArray();

        return $this->json(['item' => $it, 'rows' => $rows]);
    }
}
