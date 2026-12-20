<?php

namespace App\Controllers\School;

use App\Libraries\Inventory;

/** Buildings & rooms, items, vendors */
class InvMasters extends InvBase
{
    /* -------------------------------------------------------- buildings & rooms */

    public function locations(string $slug)
    {
        $sid  = $this->sid();
        $blds = $this->db->table('inv_buildings')->where('school_id', $sid)->orderBy('sort')->orderBy('name')->get()->getResultArray();
        $cnt  = [];
        foreach ($this->db->query('SELECT room_id, COUNT(*) n FROM inv_assets WHERE school_id = ? AND status IN ("store","issued","room") AND room_id IS NOT NULL GROUP BY room_id', [$sid])->getResultArray() as $r) {
            $cnt[$r['room_id']] = (int) $r['n'];
        }
        $rooms = array_values(array_map(static fn ($r) => $r + ['assets' => $cnt[$r['id']] ?? 0], $this->inv()->rooms()));

        return $this->render('inv_locations', ['title' => 'Buildings & Rooms', 'page' => 'inv-locations', 'buildings' => $blds, 'rooms' => $rooms, 'staff' => $this->lookups()['staff'], 'kinds' => Inventory::KINDS]);
    }

    public function saveBuilding(string $slug)
    {
        $id   = (int) $this->request->getPost('id');
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '' || mb_strlen($name) > 80) {
            return $this->json(['error' => 'Give the building a name.']);
        }
        if ($this->db->table('inv_buildings')->where(['school_id' => $this->sid(), 'name' => $name])->where('id !=', $id)->countAllResults()) {
            return $this->json(['error' => "There is already a building called “{$name}”."]);
        }
        $row = ['name' => $name, 'code' => mb_substr(trim((string) $this->request->getPost('code')), 0, 12) ?: null, 'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: null,
            'active' => $this->request->getPost('active') === '0' ? 0 : 1];
        if ($id) {
            $this->db->table('inv_buildings')->where(['id' => $id, 'school_id' => $this->sid()])->update($row);
        } else {
            $this->db->table('inv_buildings')->insert($row + ['school_id' => $this->sid(), 'sort' => (int) $this->db->table('inv_buildings')->where('school_id', $this->sid())->countAllResults()]);
        }

        return $this->json(['ok' => true, 'message' => "Building “{$name}” saved."]);
    }

    public function deleteBuilding(string $slug, string $id)
    {
        $b = $this->db->table('inv_buildings')->where(['id' => (int) $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $b) {
            return $this->json(['error' => 'Building not found.']);
        }
        if ($this->inUse('r.building_id = ?', (int) $id)) {
            return $this->json(['error' => 'Items are recorded in this building’s rooms, so it can’t be deleted. Switch it off instead.']);
        }
        $this->db->table('inv_buildings')->where('id', $b['id'])->delete();

        return $this->json(['ok' => true, 'message' => "Building “{$b['name']}” deleted."]);
    }

    /** Whether any asset, issue, purchase or log line points at these rooms */
    private function inUse(string $where, int $v): bool
    {
        $ids = array_column($this->db->query("SELECT r.id FROM inv_rooms r WHERE $where", [$v])->getResultArray(), 'id');
        if (! $ids) {
            return false;
        }
        foreach (['inv_assets' => 'room_id', 'inv_issues' => 'room_id', 'inv_purchases' => 'store_room_id', 'inv_log' => 'room_id', 'inv_stock' => 'room_id', 'inv_moves' => 'room_id'] as $t => $c) {
            if ($this->db->table($t)->whereIn($c, $ids)->countAllResults()) {
                return true;
            }
        }

        return false;
    }

    public function saveRoom(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $name = trim((string) ($p['name'] ?? ''));
        $bid  = (int) ($p['building_id'] ?? 0);
        if (! $this->db->table('inv_buildings')->where(['id' => $bid, 'school_id' => $this->sid()])->countAllResults()) {
            return $this->json(['error' => 'Choose the building.']);
        }
        if ($name === '' || mb_strlen($name) > 80) {
            return $this->json(['error' => 'Give the room a name or number.']);
        }
        if ($this->db->table('inv_rooms')->where(['building_id' => $bid, 'name' => $name])->where('id !=', $id)->countAllResults()) {
            return $this->json(['error' => "This building already has a room called “{$name}”."]);
        }
        $inc = (int) ($p['in_charge_id'] ?? 0);
        $row = ['building_id' => $bid, 'name' => $name, 'floor' => mb_substr(trim((string) ($p['floor'] ?? '')), 0, 20) ?: null,
            'kind' => in_array($p['kind'] ?? '', Inventory::KINDS, true) ? $p['kind'] : 'Other', 'store_kind' => in_array($p['store_kind'] ?? '', ['primary', 'temporary'], true) ? $p['store_kind'] : null,
            'in_charge_id' => $inc && in_array($inc, array_column($this->lookups()['staff'], 'id'), true) ? $inc : null, 'active' => ($p['active'] ?? '1') === '0' ? 0 : 1];
        if ($row['kind'] === 'Store' && ! $row['store_kind']) {
            $row['store_kind'] = 'primary';
        }
        $row['is_store'] = $row['store_kind'] ? 1 : 0;
        if ($id && ! $row['is_store'] && $this->db->table('inv_stock')->where('room_id', $id)->where('qty >', 0)->countAllResults()) {
            return $this->json(['error' => 'This store still holds consumable stock. Move it to another store first (Consumable Stock → Move).']);
        }
        if ($id) {
            $this->db->table('inv_rooms')->where(['id' => $id, 'school_id' => $this->sid()])->update($row);
        } else {
            $this->db->table('inv_rooms')->insert($row + ['school_id' => $this->sid()]);
        }

        return $this->json(['ok' => true, 'message' => "Room “{$name}” saved."]);
    }

    /** Several rooms at once: "101-110" or "Lab 1, Lab 2" */
    public function bulkRooms(string $slug)
    {
        $bid  = (int) $this->request->getPost('building_id');
        $kind = in_array($this->request->getPost('kind'), Inventory::KINDS, true) ? $this->request->getPost('kind') : 'Classroom';
        if (! $this->db->table('inv_buildings')->where(['id' => $bid, 'school_id' => $this->sid()])->countAllResults()) {
            return $this->json(['error' => 'Choose the building.']);
        }
        $names = [];
        foreach (preg_split('/[,\n]+/', (string) $this->request->getPost('names')) as $part) {
            $part = trim($part);
            if (preg_match('/^(.*?)(\d+)\s*-\s*(\d+)$/', $part, $m) && $m[3] >= $m[2] && $m[3] - $m[2] < 200) {
                for ($i = (int) $m[2]; $i <= (int) $m[3]; $i++) {
                    $names[] = trim($m[1]) . (trim($m[1]) !== '' ? ' ' : '') . str_pad((string) $i, strlen($m[2]), '0', STR_PAD_LEFT);
                }
            } elseif ($part !== '') {
                $names[] = mb_substr($part, 0, 80);
            }
        }
        $have  = array_column($this->db->table('inv_rooms')->select('name')->where('building_id', $bid)->get()->getResultArray(), 'name');
        $new   = array_values(array_diff(array_unique($names), $have));
        if (! $new) {
            return $this->json(['error' => $names ? 'These rooms are already there.' : 'Type room names, e.g. 101-110 or Lab 1, Lab 2.']);
        }
        $this->db->table('inv_rooms')->insertBatch(array_map(fn ($n) => ['school_id' => $this->sid(), 'building_id' => $bid, 'name' => $n, 'kind' => $kind, 'is_store' => $kind === 'Store' ? 1 : 0, 'store_kind' => $kind === 'Store' ? 'primary' : null], $new));

        return $this->json(['ok' => true, 'message' => count($new) . ' room' . (count($new) === 1 ? '' : 's') . ' added.']);
    }

    public function deleteRoom(string $slug, string $id)
    {
        $r = $this->db->table('inv_rooms')->where(['id' => (int) $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $r) {
            return $this->json(['error' => 'Room not found.']);
        }
        if ($this->inUse('r.id = ?', (int) $id)) {
            return $this->json(['error' => 'Items are recorded in this room, so it can’t be deleted. Switch it off instead.']);
        }
        $this->db->table('inv_rooms')->where('id', $r['id'])->delete();

        return $this->json(['ok' => true, 'message' => "Room “{$r['name']}” deleted."]);
    }

    /* ------------------------------------------------------------------ items */

    public function items(string $slug)
    {
        $sid  = $this->sid();
        $rows = $this->db->query('SELECT i.*,
                (SELECT COUNT(*) FROM inv_assets a WHERE a.item_id = i.id AND a.status = "store") a_store,
                (SELECT COUNT(*) FROM inv_assets a WHERE a.item_id = i.id AND a.status IN ("issued","room")) a_use,
                (SELECT COUNT(*) FROM inv_assets a WHERE a.item_id = i.id AND a.status = "maintenance") a_maint,
                (SELECT COUNT(*) FROM inv_assets a WHERE a.item_id = i.id AND a.status IN ("scrapped","disposed")) a_gone,
                (SELECT COALESCE(SUM(qty - returned_qty - consumed_qty), 0) FROM inv_issues s WHERE s.item_id = i.id) c_out,
                (SELECT COALESCE(SUM(consumed_qty), 0) FROM inv_issues s WHERE s.item_id = i.id) c_used
            FROM inv_items i WHERE i.school_id = ? ORDER BY i.active DESC, i.name', [$sid])->getResultArray();
        $cats = array_values(array_unique(array_filter(array_column($rows, 'category'))));
        sort($cats);
        $vendors = $this->db->table('inv_vendors')->select('id, name, phone')->where('school_id', $sid)->orderBy('name')->get()->getResultArray();

        return $this->render('inv_items', ['title' => 'Items', 'page' => 'inv-items', 'items' => $rows, 'cats' => $cats, 'units' => Inventory::UNITS, 'vendors' => $vendors]);
    }

    public function saveItem(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $name = trim((string) ($p['name'] ?? ''));
        $type = $p['type'] ?? '';
        if ($name === '' || mb_strlen($name) > 120) {
            return $this->json(['error' => 'Give the item a name.']);
        }
        $old = $id ? $this->inv()->item($id) : null;
        if ($id && ! $old) {
            return $this->json(['error' => 'Item not found.']);
        }
        if (! in_array($type, ['consumable', 'asset'], true)) {
            return $this->json(['error' => 'Choose Consumable or Asset.']);
        }
        if ($old && $old['type'] !== $type && $this->used($id)) {
            return $this->json(['error' => 'This item already has stock or assets, so its type can’t change.']);
        }
        if ($this->db->table('inv_items')->where(['school_id' => $this->sid(), 'name' => $name])->where('id !=', $id)->countAllResults()) {
            return $this->json(['error' => "There is already an item called “{$name}”."]);
        }
        $unit   = mb_substr(trim((string) ($p['unit'] ?? 'pcs')), 0, 20) ?: 'pcs';
        $vendor = (int) ($p['vendor_id'] ?? 0) ?: null;
        if ($vendor && ! $this->db->table('inv_vendors')->where(['id' => $vendor, 'school_id' => $this->sid()])->countAllResults()) {
            $vendor = null;
        }
        $row  = ['name' => $name, 'category' => mb_substr(trim((string) ($p['category'] ?? '')), 0, 60) ?: null, 'type' => $type, 'unit' => $type === 'asset' ? 'pcs' : $unit,
            'tag_prefix' => $type === 'asset' ? (strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) ($p['tag_prefix'] ?? ''))) ?: null) : null,
            'min_stock' => $type === 'consumable' ? $this->num($p['min_stock'] ?? 0) : 0, 'reorder_qty' => $type === 'consumable' ? $this->num($p['reorder_qty'] ?? 0) : 0,
            'track_expiry' => $type === 'consumable' && ! empty($p['track_expiry']) ? 1 : 0, 'vendor_id' => $vendor,
            'restock_note' => mb_substr(trim((string) ($p['restock_note'] ?? '')), 0, 255) ?: null, 'description' => mb_substr(trim((string) ($p['description'] ?? '')), 0, 255) ?: null,
            'active' => ($p['active'] ?? '1') === '0' ? 0 : 1];
        if ($row['tag_prefix']) {
            $row['tag_prefix'] = substr($row['tag_prefix'], 0, 8);
        }
        if ($id) {
            $this->db->table('inv_items')->where('id', $id)->update($row);
        } else {
            $this->db->table('inv_items')->insert($row + ['school_id' => $this->sid()]);
        }

        return $this->json(['ok' => true, 'message' => "Item “{$name}” saved."]);
    }

    private function used(int $id): bool
    {
        foreach (['inv_assets', 'inv_issues', 'inv_purchase_lines', 'inv_moves'] as $t) {
            if ($this->db->table($t)->where('item_id', $id)->countAllResults()) {
                return true;
            }
        }

        return false;
    }

    public function deleteItem(string $slug, string $id)
    {
        $it = $this->inv()->item((int) $id);
        if (! $it) {
            return $this->json(['error' => 'Item not found.']);
        }
        if ($this->used((int) $id)) {
            return $this->json(['error' => 'This item has purchases, stock or assets, so it can’t be deleted. Switch it off instead.']);
        }
        $this->db->table('inv_items')->where('id', $it['id'])->delete();

        return $this->json(['ok' => true, 'message' => "Item “{$it['name']}” deleted."]);
    }

    /* ---------------------------------------------------------------- vendors */

    public function vendors(string $slug)
    {
        $rows = $this->db->query('SELECT v.*, COUNT(p.id) bills, COALESCE(SUM(p.total), 0) spent, MAX(p.bill_date) last_bill FROM inv_vendors v
            LEFT JOIN inv_purchases p ON p.vendor_id = v.id AND p.cancelled_at IS NULL WHERE v.school_id = ? GROUP BY v.id ORDER BY v.active DESC, v.name', [$this->sid()])->getResultArray();

        return $this->render('inv_vendors', ['title' => 'Vendors', 'page' => 'inv-vendors', 'vendors' => $rows]);
    }

    public function saveVendor(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $name = trim((string) ($p['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            return $this->json(['error' => 'Give the vendor a name.']);
        }
        $gst = strtoupper(trim((string) ($p['gstin'] ?? '')));
        if ($gst !== '' && ! preg_match('/^\d{2}[A-Z0-9]{13}$/', $gst)) {
            return $this->json(['error' => 'GSTIN should be 15 characters, e.g. 27ABCDE1234F1Z5.']);
        }
        if ($this->db->table('inv_vendors')->where(['school_id' => $this->sid(), 'name' => $name])->where('id !=', $id)->countAllResults()) {
            return $this->json(['error' => "There is already a vendor called “{$name}”."]);
        }
        $row = ['name' => $name, 'contact' => mb_substr(trim((string) ($p['contact'] ?? '')), 0, 80) ?: null, 'phone' => mb_substr(preg_replace('/[^\d+ ]/', '', (string) ($p['phone'] ?? '')), 0, 20) ?: null,
            'email' => filter_var(trim((string) ($p['email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: null, 'gstin' => $gst ?: null, 'address' => mb_substr(trim((string) ($p['address'] ?? '')), 0, 255) ?: null,
            'active' => ($p['active'] ?? '1') === '0' ? 0 : 1];
        if ($id) {
            $this->db->table('inv_vendors')->where(['id' => $id, 'school_id' => $this->sid()])->update($row);
        } else {
            $this->db->table('inv_vendors')->insert($row + ['school_id' => $this->sid()]);
            $id = (int) $this->db->insertID();
        }

        return $this->json(['ok' => true, 'message' => "Vendor “{$name}” saved.", 'id' => $id, 'name' => $name]);
    }

    public function deleteVendor(string $slug, string $id)
    {
        $v = $this->db->table('inv_vendors')->where(['id' => (int) $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $v) {
            return $this->json(['error' => 'Vendor not found.']);
        }
        if ($this->db->table('inv_purchases')->where('vendor_id', $v['id'])->countAllResults()) {
            return $this->json(['error' => 'This vendor has purchases, so it can’t be deleted. Switch it off instead.']);
        }
        $this->db->table('inv_vendors')->where('id', $v['id'])->delete();

        return $this->json(['ok' => true, 'message' => "Vendor “{$v['name']}” deleted."]);
    }
}
