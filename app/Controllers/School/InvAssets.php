<?php

namespace App\Controllers\School;

use App\Libraries\Inventory;
use App\Libraries\ServerTable;

/** Asset register (each unit), requests from staff, maintenance */
class InvAssets extends InvBase
{
    public function index(string $slug)
    {
        $l   = $this->lookups();
        $cnt = array_column($this->db->query('SELECT status, COUNT(*) n FROM inv_assets WHERE school_id = ? GROUP BY status', [$this->sid()])->getResultArray(), 'n', 'status');
        $val = (float) ($this->db->query('SELECT COALESCE(SUM(cost), 0) v FROM inv_assets WHERE school_id = ? AND status NOT IN ("scrapped","disposed")', [$this->sid()])->getRow()->v);

        return $this->render('inv_assets', ['title' => 'Asset Register', 'page' => 'inv-assets', 'staff' => $l['staff'], 'rooms' => $l['rooms'],
            'items' => array_values(array_filter($l['items'], static fn ($i) => $i['type'] === 'asset')), 'buildings' => $this->db->table('inv_buildings')->select('id, name')->where('school_id', $this->sid())->orderBy('sort')->get()->getResultArray(),
            'cats' => array_column($this->db->query('SELECT DISTINCT category FROM inv_items WHERE school_id = ? AND type = "asset" AND category IS NOT NULL ORDER BY category', [$this->sid()])->getResultArray(), 'category'),
            'counts' => $cnt, 'value' => $val, 'statuses' => Inventory::STATUS, 'open' => (int) $this->request->getGet('a'), 'filter' => $this->request->getGet()]);
    }

    public function list(string $slug)
    {
        $r = $this->request;
        $b = $this->db->table('inv_assets a')->select('a.*, i.name item, i.category, u.name staff, CONCAT(bd.name, " · ", rm.name) room, rm.building_id, p.purchase_no', false)
            ->join('inv_items i', 'i.id = a.item_id')->join('users u', 'u.id = a.staff_id', 'left')->join('inv_rooms rm', 'rm.id = a.room_id', 'left')
            ->join('inv_buildings bd', 'bd.id = rm.building_id', 'left')->join('inv_purchases p', 'p.id = a.purchase_id', 'left')->where('a.school_id', $this->sid());
        $st = (string) $r->getGet('status');
        if (isset(Inventory::STATUS[$st])) {
            $b->where('a.status', $st);
        } elseif ($st === 'active') {
            $b->whereNotIn('a.status', ['scrapped', 'disposed']);
        } elseif ($st === 'request') {
            $b->where('a.request IS NOT NULL');
        } elseif ($st === 'warranty') {
            $b->where('a.warranty_till >=', date('Y-m-d'))->where('a.warranty_till <=', date('Y-m-d', strtotime('+60 days')))->whereNotIn('a.status', ['scrapped', 'disposed']);
        }
        if (($c = trim((string) $r->getGet('category'))) !== '') {
            $b->where('i.category', $c);
        }
        foreach (['item' => 'a.item_id', 'staff' => 'a.staff_id', 'room' => 'a.room_id', 'building' => 'rm.building_id'] as $k => $c) {
            if ($v = (int) $r->getGet($k)) {
                $b->where($c, $v);
            }
        }
        $stat = Inventory::STATUS;

        return ServerTable::respond($b, [
            'search' => ['a.tag', 'a.serial_no', 'i.name', 'u.name', 'rm.name', 'a.note'], 'sort' => ['tag' => 'a.id', 'item' => 'i.name', 'status' => 'a.status', 'cost' => 'a.cost', 'staff' => 'u.name', 'room' => 'rm.name'],
            'default' => ['a.request IS NOT NULL DESC, a.id', 'DESC'], 'file' => 'asset-register',
            'csv' => ['Tag' => 'tag', 'Item' => 'item', 'Category' => 'category', 'Serial no.' => 'serial_no', 'Status' => fn ($x) => $stat[$x['status']], 'With staff' => 'staff', 'Building · Room' => 'room',
                'Condition' => 'condition', 'Cost' => 'cost', 'Acquired' => 'acquired_on', 'Warranty till' => 'warranty_till', 'Purchase' => 'purchase_no', 'Request' => 'request', 'Note' => 'note'],
        ]);
    }

    public function show(string $slug, string $id)
    {
        $a = $this->db->query('SELECT a.*, i.name item, i.category, u.name staff, p.purchase_no, p.bill_path IS NOT NULL has_bill, v.name vendor FROM inv_assets a JOIN inv_items i ON i.id = a.item_id
            LEFT JOIN users u ON u.id = a.staff_id LEFT JOIN inv_purchases p ON p.id = a.purchase_id LEFT JOIN inv_vendors v ON v.id = p.vendor_id WHERE a.id = ? AND a.school_id = ?', [(int) $id, $this->sid()])->getRowArray();
        if (! $a) {
            return $this->json(['error' => 'Asset not found.']);
        }
        $inv = $this->inv();
        $a['room'] = $inv->rooms()[$a['room_id']]['label'] ?? null;
        $maint = $this->db->table('inv_maintenance')->where('asset_id', $a['id'])->orderBy('id', 'DESC')->get()->getResultArray();

        return $this->json(['asset' => $a, 'timeline' => $inv->timeline((int) $a['id']), 'maintenance' => $maint, 'maint_cost' => array_sum(array_column($maint, 'cost'))]);
    }

    public function act(string $slug)
    {
        $p = $this->request->getPost();

        return $this->json($this->inv()->assetAct((array) ($p['ids'] ?? []), (string) ($p['action'] ?? ''), $p));
    }

    /** Assets the school already had before using the software */
    public function addExisting(string $slug)
    {
        $p   = $this->request->getPost();
        $inv = $this->inv();
        $it  = $inv->item((int) ($p['item_id'] ?? 0));
        $n   = (int) ($p['qty'] ?? 0);
        $room = (int) ($p['room_id'] ?? 0);
        if (! $it || $it['type'] !== 'asset') {
            return $this->json(['error' => 'Choose an asset item.']);
        }
        if ($n < 1 || $n > 500) {
            return $this->json(['error' => 'Enter how many (1 to 500).']);
        }
        if (! isset($inv->rooms()[$room])) {
            return $this->json(['error' => 'Choose where they are.']);
        }
        $serials = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', (string) ($p['serials'] ?? '')))));
        if (count($serials) > $n) {
            return $this->json(['error' => count($serials) . " serial numbers for $n units."]);
        }
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['acquired_on'] ?? '')) ? $p['acquired_on'] : null;
        $cond = in_array($p['condition'] ?? '', ['New', 'Good', 'Fair', 'Poor', 'Damaged'], true) ? $p['condition'] : 'Good';
        $this->db->transBegin();
        $ids = $inv->createAssets($it, $n, null, $this->num($p['cost'] ?? 0), $date, $room, $serials, $p['warranty_till'] ?? null, $cond);
        // placed straight into a room (e.g. benches in a classroom) instead of the store
        if (($p['place'] ?? 'store') === 'room') {
            $r = $inv->assetAct($ids, 'assign_room', ['room_id' => $room, 'note' => 'Already in this room']);
            if (isset($r['error'])) {
                $this->db->transRollback();

                return $this->json($r);
            }
        }
        $this->db->transCommit();
        $tags = $this->db->table('inv_assets')->select('tag')->whereIn('id', $ids)->orderBy('id')->get()->getResultArray();

        return $this->json(['ok' => true, 'message' => "$n × {$it['name']} added: " . $tags[0]['tag'] . ($n > 1 ? ' to ' . end($tags)['tag'] : '') . '.']);
    }

    /* --------------------------------------------------------------- requests */

    public function requests(string $slug)
    {
        $sid    = $this->sid();
        $rooms  = $this->inv()->rooms();
        $assets = $this->db->query('SELECT a.id, a.tag, a.serial_no, a.request, a.request_note, a.request_at, a.room_id, a.`condition`, i.name item, u.name staff FROM inv_assets a JOIN inv_items i ON i.id = a.item_id
            LEFT JOIN users u ON u.id = a.staff_id WHERE a.school_id = ? AND a.request IS NOT NULL ORDER BY a.request_at', [$sid])->getResultArray();
        foreach ($assets as &$a) {
            $a['room'] = $rooms[$a['room_id']]['label'] ?? null;
        }
        $cons = $this->db->query('SELECT s.id, s.qty, s.pending_return, s.returned_qty, s.consumed_qty, s.issued_at, i.name item, i.unit, u.name staff, s.room_id,
                (SELECT MAX(l.created_at) FROM inv_log l WHERE l.issue_id = s.id AND l.action = "return_requested") asked_at
            FROM inv_issues s JOIN inv_items i ON i.id = s.item_id LEFT JOIN users u ON u.id = s.staff_id WHERE s.school_id = ? AND s.pending_return > 0 ORDER BY asked_at', [$sid])->getResultArray();
        foreach ($cons as &$c) {
            $c['room'] = $rooms[$c['room_id']]['label'] ?? null;
        }
        $stores = array_values(array_filter($this->lookups()['rooms'], static fn ($r) => $r['active']));

        return $this->render('inv_requests', ['title' => 'Return Requests', 'page' => 'inv-requests', 'assets' => $assets, 'cons' => $cons, 'rooms' => $stores]);
    }

    /* ------------------------------------------------------------ maintenance */

    public function maintenance(string $slug)
    {
        $l = $this->lookups();
        $s = $this->db->query('SELECT COUNT(CASE WHEN back_on IS NULL THEN 1 END) open, COUNT(CASE WHEN back_on IS NULL AND expected_on < CURDATE() THEN 1 END) late, COALESCE(SUM(cost), 0) cost FROM inv_maintenance WHERE school_id = ? AND sent_on >= ?',
            [$this->sid(), ((int) date('Y') - ((int) date('n') < 4 ? 1 : 0)) . '-04-01'])->getRowArray();

        return $this->render('inv_maintenance', ['title' => 'Maintenance', 'page' => 'inv-maintenance', 'rooms' => $l['rooms'], 'sum' => $s]);
    }

    public function maintenanceList(string $slug)
    {
        $r = $this->request;
        $b = $this->db->table('inv_maintenance m')->select('m.*, a.tag, a.status, i.name item, sb.name sent_by_name, ps.name prev_staff', false)
            ->join('inv_assets a', 'a.id = m.asset_id')->join('inv_items i', 'i.id = a.item_id')->join('users sb', 'sb.id = m.sent_by', 'left')->join('users ps', 'ps.id = m.prev_staff_id', 'left')
            ->where('m.school_id', $this->sid());
        $st = (string) $r->getGet('status');
        if ($st === 'open') {
            $b->where('m.back_on', null);
        } elseif ($st === 'late') {
            $b->where('m.back_on', null)->where('m.expected_on <', date('Y-m-d'));
        } elseif ($st === 'closed') {
            $b->where('m.back_on IS NOT NULL');
        }

        return ServerTable::respond($b, [
            'search' => ['a.tag', 'i.name', 'm.vendor', 'm.problem', 'm.result'], 'sort' => ['sent_on' => 'm.sent_on', 'tag' => 'a.tag', 'cost' => 'm.cost'],
            'default' => ['m.back_on IS NULL DESC, m.sent_on', 'DESC'], 'file' => 'maintenance',
            'csv' => ['Tag' => 'tag', 'Item' => 'item', 'Problem' => 'problem', 'Vendor / technician' => 'vendor', 'Sent on' => 'sent_on', 'Expected' => 'expected_on', 'Back on' => 'back_on', 'Cost' => 'cost', 'Result' => 'result', 'Was with' => 'prev_staff'],
        ]);
    }
}
