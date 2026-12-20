<?php

namespace App\Controllers\School;

use App\Libraries\Inventory;
use App\Libraries\ServerTable;

/** Who / where has what, and the inventory log */
class InvReports extends InvBase
{
    public function holdings(string $slug)
    {
        $sid   = $this->sid();
        $rooms = [];
        foreach ($this->inv()->rooms() as $r) {
            $rooms[$r['id']] = ['id' => (int) $r['id'], 'label' => $r['label'], 'building' => $r['building'], 'name' => $r['name'], 'kind' => $r['kind'], 'store' => (bool) $r['is_store'], 'store_kind' => $r['store_kind'], 'active' => (bool) $r['active'], 'assets' => 0, 'cons' => 0, 'stock' => 0];
        }
        foreach ($this->db->query('SELECT room_id, COUNT(*) n FROM inv_assets WHERE school_id = ? AND status IN ("store","room","issued") AND room_id IS NOT NULL GROUP BY room_id', [$sid])->getResultArray() as $x) {
            if (isset($rooms[$x['room_id']])) {
                $rooms[$x['room_id']]['assets'] = (int) $x['n'];
            }
        }
        foreach ($this->db->query('SELECT room_id, COUNT(*) n FROM inv_issues WHERE school_id = ? AND status = "open" AND room_id IS NOT NULL AND staff_id IS NULL GROUP BY room_id', [$sid])->getResultArray() as $x) {
            if (isset($rooms[$x['room_id']])) {
                $rooms[$x['room_id']]['cons'] = (int) $x['n'];
            }
        }
        foreach ($this->db->query('SELECT room_id, COUNT(DISTINCT item_id) n FROM inv_stock WHERE school_id = ? AND qty > 0 GROUP BY room_id', [$sid])->getResultArray() as $x) {
            if (isset($rooms[$x['room_id']])) {
                $rooms[$x['room_id']]['stock'] = (int) $x['n'];
            }
        }
        $staff = [];
        foreach ($this->inv()->staff() as $s) {
            $staff[$s['id']] = ['id' => (int) $s['id'], 'name' => $s['name'], 'des' => $s['designation'], 'active' => $s['status'] === 'Active', 'assets' => 0, 'cons' => 0, 'value' => 0];
        }
        foreach ($this->db->query('SELECT staff_id, COUNT(*) n, SUM(cost) v FROM inv_assets WHERE school_id = ? AND status = "issued" GROUP BY staff_id', [$sid])->getResultArray() as $x) {
            if (isset($staff[$x['staff_id']])) {
                $staff[$x['staff_id']]['assets'] = (int) $x['n'];
                $staff[$x['staff_id']]['value']  = (float) $x['v'];
            }
        }
        foreach ($this->db->query('SELECT staff_id, COUNT(*) n FROM inv_issues WHERE school_id = ? AND status = "open" AND staff_id IS NOT NULL GROUP BY staff_id', [$sid])->getResultArray() as $x) {
            if (isset($staff[$x['staff_id']])) {
                $staff[$x['staff_id']]['cons'] = (int) $x['n'];
            }
        }

        return $this->render('inv_holdings', ['title' => 'Room & Staff Holdings', 'page' => 'inv-holdings', 'rooms' => array_values($rooms), 'staff' => array_values($staff),
            'open' => ['t' => (string) $this->request->getGet('t'), 'id' => (int) $this->request->getGet('id')]]);
    }

    /** What is in a room / with a staff member */
    public function holdingData(string $slug)
    {
        $t   = $this->request->getGet('t') === 'staff' ? 'staff' : 'room';
        $id  = (int) $this->request->getGet('id');
        $sid = $this->sid();
        $rooms = $this->inv()->rooms();
        $col = $t === 'staff' ? 'a.staff_id' : 'a.room_id';
        $assets = $this->db->query("SELECT a.id, a.tag, a.serial_no, a.status, a.`condition`, a.cost, a.room_id, a.request, a.warranty_till, i.name item, i.category, u.name staff,
                (SELECT MAX(l.created_at) FROM inv_log l WHERE l.asset_id = a.id) since
            FROM inv_assets a JOIN inv_items i ON i.id = a.item_id LEFT JOIN users u ON u.id = a.staff_id
            WHERE a.school_id = ? AND $col = ? AND a.status IN ('store','room','issued') ORDER BY i.name, a.tag", [$sid, $id])->getResultArray();
        foreach ($assets as &$a) {
            $a['room'] = $rooms[$a['room_id']]['label'] ?? null;
        }
        $scol = $t === 'staff' ? 's.staff_id' : 's.room_id';
        $cons = $this->db->query("SELECT s.id, s.qty, s.returned_qty, s.consumed_qty, s.pending_return, s.issued_at, s.purpose, i.name item, i.unit, i.category, u.name staff
            FROM inv_issues s JOIN inv_items i ON i.id = s.item_id LEFT JOIN users u ON u.id = s.staff_id WHERE s.school_id = ? AND $scol = ? AND s.status = 'open' ORDER BY s.issued_at DESC", [$sid, $id])->getResultArray();
        $inc = null;
        if ($t === 'room' && isset($rooms[$id]['in_charge_id'])) {
            $inc = $this->db->table('users')->select('name')->where('id', $rooms[$id]['in_charge_id'])->get()->getRow()->name ?? null;
        }

        // a store room: the consumable stock kept there (by expiry batch)
        $stock = $t === 'room' ? $this->db->query('SELECT s.item_id, s.expiry, s.qty, i.name item, i.unit, i.category, i.last_rate, i.min_stock FROM inv_stock s JOIN inv_items i ON i.id = s.item_id
            WHERE s.room_id = ? AND s.school_id = ? AND s.qty > 0 ORDER BY i.category, i.name, s.expiry IS NULL, s.expiry', [$id, $sid])->getResultArray() : [];

        return $this->json(['assets' => $assets, 'cons' => $cons, 'stock' => $stock, 'in_charge' => $inc, 'status' => Inventory::STATUS]);
    }

    /* -------------------------------------------------------------------- log */

    public function log(string $slug)
    {
        $l = $this->lookups();

        return $this->render('inv_log', ['title' => 'Inventory Log', 'page' => 'inv-log', 'actions' => Inventory::ACTIONS, 'staff' => $l['staff'], 'items' => $l['items'], 'rooms' => $l['rooms']]);
    }

    public function logList(string $slug)
    {
        $r = $this->request;
        $b = $this->db->table('inv_log l')->select('l.*, i.name item, i.unit, a.tag, s.name staff, fs.name from_staff, CONCAT(b1.name, " · ", r1.name) room, CONCAT(b2.name, " · ", r2.name) from_room, p.purchase_no', false)
            ->join('inv_items i', 'i.id = l.item_id', 'left')->join('inv_assets a', 'a.id = l.asset_id', 'left')
            ->join('users s', 's.id = l.staff_id', 'left')->join('users fs', 'fs.id = l.from_staff_id', 'left')
            ->join('inv_rooms r1', 'r1.id = l.room_id', 'left')->join('inv_buildings b1', 'b1.id = r1.building_id', 'left')
            ->join('inv_rooms r2', 'r2.id = l.from_room_id', 'left')->join('inv_buildings b2', 'b2.id = r2.building_id', 'left')
            ->join('inv_purchases p', 'p.id = l.purchase_id', 'left')->where('l.school_id', $this->sid());
        if (isset(Inventory::ACTIONS[$r->getGet('action')])) {
            $b->where('l.action', $r->getGet('action'));
        }
        if ($v = (int) $r->getGet('item')) {
            $b->where('l.item_id', $v);
        }
        if ($v = (int) $r->getGet('staff')) {
            $b->groupStart()->where('l.staff_id', $v)->orWhere('l.from_staff_id', $v)->groupEnd();
        }
        if ($v = (int) $r->getGet('room')) {
            $b->groupStart()->where('l.room_id', $v)->orWhere('l.from_room_id', $v)->groupEnd();
        }
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->getGet($k))) {
                $b->where("l.created_at $op", $r->getGet($k) . ($k === 'from' ? ' 00:00:00' : ' 23:59:59'));
            }
        }
        $acts = Inventory::ACTIONS;

        return ServerTable::respond($b, [
            'search' => ['i.name', 'a.tag', 's.name', 'l.note', 'l.by_name', 'p.purchase_no'], 'sort' => ['created_at' => 'l.id', 'item' => 'i.name', 'action' => 'l.action'],
            'default' => ['l.id', 'DESC'], 'file' => 'inventory-log',
            'csv' => ['When' => 'created_at', 'Action' => fn ($x) => $acts[$x['action']] ?? $x['action'], 'Item' => 'item', 'Tag' => 'tag', 'Qty' => 'qty', 'From staff' => 'from_staff', 'From room' => 'from_room',
                'To staff' => 'staff', 'To room' => 'room', 'Amount' => 'amount', 'Purchase' => 'purchase_no', 'Note' => 'note', 'By' => 'by_name'],
        ]);
    }
}
