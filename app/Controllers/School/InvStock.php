<?php

namespace App\Controllers\School;

use App\Libraries\Inventory;
use App\Libraries\ServerTable;

/** Issuing items, consumable stock (adjust, ledger) and issued consumables (return, consumed) */
class InvStock extends InvBase
{
    /* ------------------------------------------------------------------ issue */

    public function issuePage(string $slug)
    {
        $l = $this->lookups();
        $assets = $this->db->query('SELECT a.id, a.item_id, a.tag, a.serial_no, a.status, a.room_id, a.`condition` FROM inv_assets a WHERE a.school_id = ? AND a.status IN ("store","room") ORDER BY a.tag', [$this->sid()])->getResultArray();

        $stock = [];
        foreach ($this->db->query('SELECT item_id, room_id, SUM(qty) q, MIN(expiry) exp FROM inv_stock WHERE school_id = ? AND qty > 0 GROUP BY item_id, room_id', [$this->sid()])->getResultArray() as $x) {
            $stock[$x['item_id']][$x['room_id']] = ['q' => (float) $x['q'], 'exp' => $x['exp']];
        }

        return $this->render('inv_issue', ['title' => 'Issue Items', 'page' => 'inv-issue', 'staff' => $l['staff'], 'rooms' => array_values(array_filter($l['rooms'], static fn ($r) => $r['active'])), 'stock' => $stock,
            'stores' => array_values(array_map(static fn ($r) => ['id' => (int) $r['id'], 'label' => $r['label'], 'kind' => $r['store_kind']], $this->inv()->stores())),
            'items' => array_values(array_filter($l['items'], static fn ($i) => $i['active'])), 'assets' => $assets, 'to' => (string) $this->request->getGet('to'), 'pre' => (int) $this->request->getGet('id')]);
    }

    public function issue(string $slug)
    {
        $p    = $this->request->getPost();
        $inv  = $this->inv();
        $to   = $p['to'] ?? '';
        $sid  = (int) ($p['staff_id'] ?? 0) ?: null;
        $room = (int) ($p['room_id'] ?? 0) ?: null;
        $why  = mb_substr(trim((string) ($p['purpose'] ?? '')), 0, 255) ?: null;
        if ($to === 'staff' && (! $sid || ! in_array($sid, array_column($this->lookups()['staff'], 'id'), true))) {
            return $this->json(['error' => 'Choose the staff member.']);
        }
        if ($to === 'room' && ! $room) {
            return $this->json(['error' => 'Choose the room.']);
        }
        if (! in_array($to, ['staff', 'room'], true)) {
            return $this->json(['error' => 'Choose whom to issue to.']);
        }
        if ($room && ! isset($inv->rooms()[$room])) {
            return $this->json(['error' => 'Room not found.']);
        }
        $lines = json_decode((string) ($p['lines'] ?? '[]'), true);
        if (! is_array($lines) || ! $lines) {
            return $this->json(['error' => 'Add at least one item.']);
        }
        $this->db->transBegin();
        $done = [];
        foreach ($lines as $l) {
            $it = $inv->item((int) ($l['item_id'] ?? 0));
            if (! $it) {
                $this->db->transRollback();

                return $this->json(['error' => 'Choose an item on every line.']);
            }
            if ($it['type'] === 'consumable') {
                $r = $inv->issueConsumable((int) $it['id'], $this->num($l['qty'] ?? 0), $to === 'staff' ? $sid : null, $room, $why, (int) ($l['from'] ?? 0));
                $done[] = Inventory::qty($this->num($l['qty'] ?? 0)) . ' ' . $it['unit'] . ' ' . $it['name'];
            } else {
                $ids = array_map('intval', (array) ($l['assets'] ?? []));
                if (! $ids) {
                    $this->db->transRollback();

                    return $this->json(['error' => "Tick which {$it['name']} (tags) to issue."]);
                }
                $own = $this->db->table('inv_assets')->where('item_id', $it['id'])->whereIn('id', $ids)->countAllResults();
                $r   = $own !== count($ids) ? ['error' => 'Asset not found.'] : $inv->assetAct($ids, $to === 'staff' ? 'issue' : 'assign_room', ['staff_id' => $sid, 'room_id' => $room, 'note' => $why]);
                $done[] = count($ids) . ' × ' . $it['name'];
            }
            if (isset($r['error'])) {
                $this->db->transRollback();

                return $this->json($r);
            }
        }
        $this->db->transCommit();
        $whom = $to === 'staff' ? $this->db->table('users')->select('name')->where('id', $sid)->get()->getRow()->name : $inv->rooms()[$room]['label'];

        return $this->json(['ok' => true, 'message' => 'Issued to ' . $whom . ': ' . implode(', ', $done) . '.']);
    }

    /* ------------------------------------------------------- consumable stock */

    public function stock(string $slug)
    {
        $sid  = $this->sid();
        $rows = $this->db->query('SELECT i.id, i.name, i.category, i.unit, i.stock, i.min_stock, i.reorder_qty, i.last_rate, i.track_expiry, i.restock_note, i.active,
                v.id vendor_id, v.name vendor, v.contact vendor_contact, v.phone vendor_phone,
                (SELECT COALESCE(SUM(s.qty - s.returned_qty - s.consumed_qty), 0) FROM inv_issues s WHERE s.item_id = i.id) issued_out,
                (SELECT COALESCE(SUM(s.consumed_qty), 0) FROM inv_issues s WHERE s.item_id = i.id) consumed,
                (SELECT COALESCE(SUM(s.pending_return), 0) FROM inv_issues s WHERE s.item_id = i.id) pending
            FROM inv_items i LEFT JOIN inv_vendors v ON v.id = i.vendor_id WHERE i.school_id = ? AND i.type = "consumable" ORDER BY i.active DESC, i.category IS NULL, i.category, i.name', [$sid])->getResultArray();
        $by = [];
        foreach ($this->db->query('SELECT item_id, room_id, SUM(qty) q FROM inv_stock WHERE school_id = ? AND qty > 0 GROUP BY item_id, room_id', [$sid])->getResultArray() as $x) {
            $by[$x['item_id']][$x['room_id']] = (float) $x['q'];
        }
        foreach ($rows as &$r) {
            $r['by'] = $by[$r['id']] ?? (object) [];
        }
        $soon    = date('Y-m-d', strtotime('+30 days'));
        $batches = $this->db->query('SELECT s.item_id, s.room_id, s.expiry, s.qty, i.name, i.unit FROM inv_stock s JOIN inv_items i ON i.id = s.item_id WHERE s.school_id = ? AND s.qty > 0 AND s.expiry IS NOT NULL AND s.expiry <= ? ORDER BY s.expiry', [$sid, $soon])->getResultArray();
        $stores  = array_values(array_map(static fn ($r) => ['id' => (int) $r['id'], 'label' => $r['label'], 'kind' => $r['store_kind']], $this->inv()->stores()));

        return $this->render('inv_stock', ['title' => 'Consumable Stock', 'page' => 'inv-stock', 'rows' => $rows, 'stores' => $stores, 'expiring' => $batches, 'school_name' => $this->school['name'],
            'focus' => (string) $this->request->getGet('f')]);
    }

    public function adjust(string $slug)
    {
        $inv   = $this->inv();
        $it    = $inv->item((int) $this->request->getPost('item_id'));
        $room  = (int) $this->request->getPost('room_id');
        $dir   = $this->request->getPost('dir') === 'out' ? -1 : 1;
        $qty   = $this->num($this->request->getPost('qty'));
        $why   = trim((string) $this->request->getPost('reason'));
        $note  = mb_substr(trim($why . ' ' . trim((string) $this->request->getPost('note'))), 0, 255);
        $exp   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getPost('expiry')) ? $this->request->getPost('expiry') : null;
        $stores = $inv->stores();
        if (! $it || $it['type'] !== 'consumable') {
            return $this->json(['error' => 'Item not found.']);
        }
        if (! isset($stores[$room])) {
            return $this->json(['error' => 'Choose the store room.']);
        }
        if ($qty <= 0 || $why === '') {
            return $this->json(['error' => 'Enter the quantity and the reason.']);
        }
        if ($dir > 0 && $it['track_expiry'] && ! $exp) {
            return $this->json(['error' => "{$it['name']} tracks expiry – enter the expiry date."]);
        }
        $this->db->transBegin();
        $bal = $inv->move((int) $it['id'], $room, $dir * $qty, 'adjust', null, $note, $dir > 0 ? $exp : null);
        if ($bal === null) {
            $this->db->transRollback();

            return $this->json(['error' => 'Only ' . Inventory::qty($inv->storeQty((int) $it['id'])[$room] ?? 0) . " {$it['unit']} in {$stores[$room]['label']}."]);
        }
        $inv->log(['item_id' => $it['id'], 'action' => 'adjust', 'qty' => $dir * $qty, 'room_id' => $room, 'note' => $note . ($exp && $dir > 0 ? ' · expires ' . date('d M Y', strtotime($exp)) : '')]);
        $this->db->transCommit();

        return $this->json(['ok' => true, 'message' => "{$it['name']}: " . ($dir > 0 ? '+' : '−') . Inventory::qty($qty) . " {$it['unit']} · now " . Inventory::qty($bal) . " {$it['unit']} in {$stores[$room]['label']}."]);
    }

    public function transfer(string $slug)
    {
        $p = $this->request->getPost();

        return $this->json($this->inv()->transferStock((int) ($p['item_id'] ?? 0), (int) ($p['from'] ?? 0), (int) ($p['to'] ?? 0), $this->num($p['qty'] ?? 0), mb_substr(trim((string) ($p['note'] ?? '')), 0, 255) ?: null));
    }

    public function ledger(string $slug, string $id)
    {
        $it = $this->inv()->item((int) $id);
        if (! $it) {
            return $this->json(['error' => 'Item not found.']);
        }
        $rows = $this->db->query('SELECT m.*, m.room_id store_id, u.name by_name, s.staff_id, st.name staff, s.room_id FROM inv_moves m LEFT JOIN users u ON u.id = m.by_id
            LEFT JOIN inv_issues s ON s.id = m.ref_id AND m.kind IN ("issue","return") LEFT JOIN users st ON st.id = s.staff_id
            WHERE m.item_id = ? ORDER BY m.id DESC LIMIT 300', [$it['id']])->getResultArray();
        $rooms = $this->inv()->rooms();
        foreach ($rows as &$r) {
            $r['room']  = $rooms[$r['room_id']]['label'] ?? null;
            $r['store'] = $rooms[$r['store_id']]['label'] ?? null;
        }
        $batches = $this->db->query('SELECT room_id, expiry, qty FROM inv_stock WHERE item_id = ? AND qty > 0 ORDER BY room_id, expiry IS NULL, expiry', [$it['id']])->getResultArray();
        foreach ($batches as &$b) {
            $b['store'] = $rooms[$b['room_id']]['label'] ?? '';
        }

        return $this->json(['item' => $it, 'rows' => $rows, 'batches' => $batches]);
    }

    /* ----------------------------------------------------- issued consumables */

    public function issues(string $slug)
    {
        $l = $this->lookups();

        return $this->render('inv_issues', ['title' => 'Issued Consumables', 'page' => 'inv-issues', 'staff' => $l['staff'], 'rooms' => $l['rooms'],
            'stores' => array_values(array_map(static fn ($r) => ['id' => (int) $r['id'], 'label' => $r['label']], $this->inv()->stores())),
            'items' => array_values(array_filter($l['items'], static fn ($i) => $i['type'] === 'consumable')), 'status' => (string) $this->request->getGet('status')]);
    }

    public function issuesList(string $slug)
    {
        $r = $this->request;
        $b = $this->db->table('inv_issues s')->select('s.*, i.name item, i.unit, i.category, u.name staff, CONCAT(bd.name, " · ", rm.name) room, ib.name issued_by_name, (s.qty - s.returned_qty - s.consumed_qty - s.pending_return) holding', false)
            ->join('inv_items i', 'i.id = s.item_id')->join('users u', 'u.id = s.staff_id', 'left')->join('inv_rooms rm', 'rm.id = s.room_id', 'left')
            ->join('inv_buildings bd', 'bd.id = rm.building_id', 'left')->join('users ib', 'ib.id = s.issued_by', 'left')->where('s.school_id', $this->sid());
        $st = (string) $r->getGet('status');
        if ($st === 'pending') {
            $b->where('s.pending_return >', 0);
        } elseif (in_array($st, ['open', 'closed'], true)) {
            $b->where('s.status', $st);
        }
        if (($c = trim((string) $r->getGet('category'))) !== '') {
            $b->where('i.category', $c);
        }
        foreach (['staff' => 's.staff_id', 'room' => 's.room_id', 'item' => 's.item_id'] as $k => $c) {
            if ($v = (int) $r->getGet($k)) {
                $b->where($c, $v);
            }
        }

        return ServerTable::respond($b, [
            'search' => ['i.name', 'u.name', 'rm.name', 's.purpose'], 'sort' => ['issued_at' => 's.id', 'item' => 'i.name', 'staff' => 'u.name'],
            'default' => ['s.pending_return > 0 DESC, s.id', 'DESC'], 'file' => 'issued-consumables',
            'csv' => ['Issued on' => 'issued_at', 'Item' => 'item', 'Unit' => 'unit', 'Staff' => 'staff', 'Room' => 'room', 'Issued' => 'qty', 'Returned' => 'returned_qty', 'Consumed' => 'consumed_qty', 'Return waiting' => 'pending_return', 'Still with holder' => 'holding', 'Purpose' => 'purpose', 'Status' => 'status', 'Issued by' => 'issued_by_name'],
        ]);
    }

    public function issueAct(string $slug, string $id)
    {
        return $this->json($this->inv()->issueAct((int) $id, (string) $this->request->getPost('action'), $this->num($this->request->getPost('qty')), mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: null, (int) $this->request->getPost('store')));
    }

    public function issueHistory(string $slug, string $id)
    {
        $rows = $this->db->query('SELECT l.*, s.name staff FROM inv_log l LEFT JOIN users s ON s.id = l.staff_id WHERE l.school_id = ? AND l.issue_id = ? ORDER BY l.id', [$this->sid(), (int) $id])->getResultArray();
        foreach ($rows as &$r) {
            $r['label'] = Inventory::ACTIONS[$r['action']] ?? $r['action'];
        }

        return $this->json(['rows' => $rows]);
    }
}
