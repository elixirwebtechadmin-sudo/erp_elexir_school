<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Tools management: the rules for stock and assets, shared by the admin pages and the staff portal.
 *
 * Consumables (chalk, markers, paper): a quantity in store. Issuing takes it out; what the holder gives back comes
 * in again once accepted (and can be issued again); what is used up is marked consumed.
 * Assets (projector, chair, laptop): each unit has its own tag and is in store, issued to a staff member,
 * placed in a room, in maintenance, scrapped or disposed. Every change goes to inv_log, which is the asset's timeline.
 */
class Inventory
{
    public const UNITS   = ['pcs', 'box', 'packet', 'set', 'pair', 'dozen', 'ream', 'roll', 'bottle', 'kg', 'g', 'litre', 'ml', 'metre'];
    public const KINDS   = ['Classroom', 'Lab', 'Office', 'Staff Room', 'Library', 'Store', 'Hall', 'Sports', 'Other'];
    public const STATUS  = ['store' => 'In store', 'issued' => 'With staff', 'room' => 'In room', 'maintenance' => 'In maintenance', 'scrapped' => 'Scrapped', 'disposed' => 'Disposed'];
    public const ACTIONS = [
        'purchased' => 'Purchased', 'added' => 'Added (existing)', 'issued' => 'Issued', 'assigned_room' => 'Placed in room', 'moved' => 'Moved',
        'transferred' => 'Transferred', 'returned' => 'Returned to store', 'return_requested' => 'Return requested', 'problem_reported' => 'Problem reported',
        'request_cancelled' => 'Request withdrawn', 'request_rejected' => 'Request declined', 'maintenance_out' => 'Sent for maintenance',
        'maintenance_back' => 'Back from maintenance', 'scrapped' => 'Scrapped', 'unscrapped' => 'Taken back from scrap', 'disposed' => 'Disposed', 'edited' => 'Details edited',
        'stock_in' => 'Stock in (purchase)', 'adjust' => 'Stock adjusted', 'consumed' => 'Consumed', 'return_accepted' => 'Return accepted (stock in)',
        'received' => 'Taken back (stock in)', 'purchase_cancelled' => 'Purchase cancelled', 'stock_moved' => 'Moved between stores',
    ];

    public bool $isAdmin;
    private int $uid;

    public function __construct(private BaseConnection $db, private int $sid, private array $me)
    {
        $this->uid     = (int) $me['id'];
        $this->isAdmin = ($me['role_key'] ?? '') === 'school_admin';
    }

    /* --------------------------------------------------------------- lookups */

    /** Rooms with their building, active first: id → [label, building, name, is_store, …] */
    public function rooms(bool $activeOnly = false): array
    {
        $rows = $this->db->query('SELECT r.*, b.name building, b.sort b_sort FROM inv_rooms r JOIN inv_buildings b ON b.id = r.building_id WHERE r.school_id = ?'
            . ($activeOnly ? ' AND r.active = 1 AND b.active = 1' : '') . ' ORDER BY b.sort, b.name, r.is_store DESC, r.name', [$this->sid])->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $r['label']   = $r['building'] . ' · ' . $r['name'];
            $out[$r['id']] = $r;
        }

        return $out;
    }

    public function staff(): array
    {
        return $this->db->query('SELECT u.id, u.name, u.status, COALESCE(NULLIF(sp.designation, ""), r.name) designation, sp.employee_code
            FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.school_id = ? AND r.role_key IN ("school_admin","teacher") ORDER BY u.status = "Active" DESC, u.name', [$this->sid])->getResultArray();
    }

    private function staffName(?int $id): string
    {
        return $id ? (string) ($this->db->table('users')->select('name')->where(['id' => $id, 'school_id' => $this->sid])->get()->getRow()->name ?? '') : '';
    }

    private function isStaff(int $id): bool
    {
        return (bool) $this->db->query('SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.school_id = ? AND u.status = "Active" AND r.role_key IN ("school_admin","teacher")', [$id, $this->sid])->getRow();
    }

    private function isRoom(?int $id): bool
    {
        return $id && $this->db->table('inv_rooms')->where(['id' => $id, 'school_id' => $this->sid])->countAllResults() > 0;
    }

    public function item(int $id): ?array
    {
        return $this->db->table('inv_items')->where(['id' => $id, 'school_id' => $this->sid])->get()->getRowArray() ?: null;
    }

    /* -------------------------------------------------------------------- log */

    public function log(array $row): void
    {
        $this->db->table('inv_log')->insert($row + ['school_id' => $this->sid, 'by_id' => $this->uid, 'by_name' => $this->me['name'] ?? null]);
    }

    /* ----------------------------------------------------- consumable stock */

    /** Store rooms only (primary first), for pickers */
    public function stores(): array
    {
        $s = array_filter($this->rooms(true), static fn ($r) => (bool) $r['is_store']);
        uasort($s, static fn ($a, $b) => [$a['store_kind'] !== 'primary', $a['label']] <=> [$b['store_kind'] !== 'primary', $b['label']]);

        return $s;
    }

    /**
     * Changes a consumable's quantity in one store room. Stock is kept in batches by expiry date; taking out uses the
     * earliest expiry first. Locked on the item row, so two people can't issue the last box twice.
     * Returns the quantity left in that store, or null if there isn't enough there.
     */
    public function move(int $itemId, int $roomId, float $qty, string $kind, ?int $ref = null, ?string $note = null, ?string $expiry = null): ?float
    {
        $it = $this->db->query('SELECT id FROM inv_items WHERE id = ? AND school_id = ? FOR UPDATE', [$itemId, $this->sid])->getRow();
        if (! $it || ! $roomId) {
            return null;
        }
        $batches = $this->db->query('SELECT id, expiry, qty FROM inv_stock WHERE item_id = ? AND room_id = ? AND qty > 0 ORDER BY expiry IS NULL, expiry, id', [$itemId, $roomId])->getResultArray();
        $have    = array_sum(array_column($batches, 'qty'));
        if ($qty < 0) {
            $need = -$qty;
            if ($have + 0.001 < $need) {
                return null;
            }
            foreach ($batches as $b) {
                if ($need <= 0.001) {
                    break;
                }
                $take = min((float) $b['qty'], $need);
                $this->db->table('inv_stock')->where('id', $b['id'])->update(['qty' => round($b['qty'] - $take, 2)]);
                $need = round($need - $take, 2);
            }
            $this->db->table('inv_stock')->where(['item_id' => $itemId, 'room_id' => $roomId])->where('qty <=', 0)->delete();
        } elseif ($qty > 0) {
            $b = $this->db->query('SELECT id, qty FROM inv_stock WHERE item_id = ? AND room_id = ? AND expiry <=> ? LIMIT 1', [$itemId, $roomId, $expiry ?: null])->getRow();
            if ($b) {
                $this->db->table('inv_stock')->where('id', $b->id)->update(['qty' => round($b->qty + $qty, 2)]);
            } else {
                $this->db->table('inv_stock')->insert(['school_id' => $this->sid, 'item_id' => $itemId, 'room_id' => $roomId, 'expiry' => $expiry ?: null, 'qty' => $qty]);
            }
        }
        $bal   = round($have + $qty, 2);
        $total = (float) $this->db->query('SELECT COALESCE(SUM(qty), 0) q FROM inv_stock WHERE item_id = ?', [$itemId])->getRow()->q;
        $this->db->table('inv_items')->where('id', $itemId)->update(['stock' => $total]);
        $this->db->table('inv_moves')->insert(['school_id' => $this->sid, 'item_id' => $itemId, 'room_id' => $roomId, 'qty' => $qty, 'balance' => $bal, 'kind' => $kind, 'ref_id' => $ref, 'note' => $note, 'by_id' => $this->uid]);

        return $bal;
    }

    /** Quantity of an item in each store: room id → qty */
    public function storeQty(int $itemId): array
    {
        return array_map('floatval', array_column($this->db->query('SELECT room_id, SUM(qty) q FROM inv_stock WHERE item_id = ? GROUP BY room_id', [$itemId])->getResultArray(), 'q', 'room_id'));
    }

    /** Moves consumable stock from one store to another (expiry batches keep their dates) */
    public function transferStock(int $itemId, int $from, int $to, float $qty, ?string $note): array
    {
        $it     = $this->item($itemId);
        $stores = $this->stores();
        if (! $it || $it['type'] !== 'consumable') {
            return ['error' => 'Item not found.'];
        }
        if (! isset($stores[$from], $stores[$to]) || $from === $to) {
            return ['error' => 'Choose two different store rooms.'];
        }
        if ($qty <= 0) {
            return ['error' => 'Enter the quantity to move.'];
        }
        $this->db->transBegin();
        $this->db->query('SELECT id FROM inv_items WHERE id = ? FOR UPDATE', [$itemId]);
        $batches = $this->db->query('SELECT expiry, qty FROM inv_stock WHERE item_id = ? AND room_id = ? AND qty > 0 ORDER BY expiry IS NULL, expiry, id', [$itemId, $from])->getResultArray();
        if (array_sum(array_column($batches, 'qty')) + 0.001 < $qty) {
            $this->db->transRollback();

            return ['error' => 'Only ' . self::qty(array_sum(array_column($batches, 'qty'))) . " {$it['unit']} in {$stores[$from]['label']}."];
        }
        $need = $qty;
        foreach ($batches as $b) {
            if ($need <= 0.001) {
                break;
            }
            $take = min((float) $b['qty'], $need);
            $this->move($itemId, $from, -$take, 'transfer', null, 'To ' . $stores[$to]['label']);
            $this->move($itemId, $to, $take, 'transfer', null, 'From ' . $stores[$from]['label'], $b['expiry']);
            $need = round($need - $take, 2);
        }
        $this->log(['item_id' => $itemId, 'action' => 'stock_moved', 'qty' => $qty, 'from_room_id' => $from, 'room_id' => $to, 'note' => $note]);
        $this->db->transCommit();

        return ['ok' => true, 'message' => self::qty($qty) . " {$it['unit']} {$it['name']} moved to {$stores[$to]['label']}."];
    }

    public function issueConsumable(int $itemId, float $qty, ?int $staffId, ?int $roomId, ?string $purpose, int $fromRoom = 0): array
    {
        $it = $this->item($itemId);
        if (! $it || $it['type'] !== 'consumable') {
            return ['error' => 'Item not found.'];
        }
        if ($qty <= 0) {
            return ['error' => "Enter a quantity for {$it['name']}."];
        }
        $stores = $this->stores();
        if (! isset($stores[$fromRoom])) {
            return ['error' => "Choose the store to take {$it['name']} from."];
        }
        $this->db->transBegin();
        $this->db->table('inv_issues')->insert(['school_id' => $this->sid, 'item_id' => $itemId, 'staff_id' => $staffId, 'room_id' => $roomId, 'from_room_id' => $fromRoom, 'qty' => $qty, 'purpose' => $purpose, 'issued_by' => $this->uid]);
        $iid = (int) $this->db->insertID();
        if ($this->move($itemId, $fromRoom, -$qty, 'issue', $iid, $purpose) === null) {
            $this->db->transRollback();

            return ['error' => 'Only ' . self::qty($this->storeQty($itemId)[$fromRoom] ?? 0) . " {$it['unit']} of {$it['name']} in {$stores[$fromRoom]['label']}."];
        }
        $this->log(['item_id' => $itemId, 'issue_id' => $iid, 'action' => 'issued', 'qty' => $qty, 'staff_id' => $staffId, 'room_id' => $roomId, 'from_room_id' => $fromRoom, 'note' => $purpose]);
        $this->db->transCommit();

        return ['ok' => true, 'id' => $iid];
    }

    /**
     * Something done to a consumable issue.
     * Staff (own issues): return_request, consume, cancel_request. Admin: accept, reject, receive (take back now), consume.
     */
    public function issueAct(int $id, string $action, float $qty, ?string $note, int $store = 0): array
    {
        $this->db->transBegin();
        $is = $this->db->query('SELECT i.*, it.name, it.unit FROM inv_issues i JOIN inv_items it ON it.id = i.item_id WHERE i.id = ? AND i.school_id = ? FOR UPDATE', [$id, $this->sid])->getRowArray();
        $fail = function (string $m) {
            $this->db->transRollback();

            return ['error' => $m];
        };
        if (! $is) {
            return $fail('Issue not found.');
        }
        $mine = (int) $is['staff_id'] === $this->uid;
        if (! $this->isAdmin && (! $mine || ! in_array($action, ['return_request', 'consume', 'cancel_request'], true))) {
            return $fail('Not allowed.');
        }
        $out  = round($is['qty'] - $is['returned_qty'] - $is['consumed_qty'] - $is['pending_return'], 2);   // still with the holder, nothing asked
        $pend = (float) $is['pending_return'];
        $u    = ['returned_qty' => (float) $is['returned_qty'], 'consumed_qty' => (float) $is['consumed_qty'], 'pending_return' => $pend];
        $msg  = '';
        $log  = ['item_id' => $is['item_id'], 'issue_id' => $id, 'staff_id' => $is['staff_id'], 'room_id' => $is['room_id'], 'note' => $note];
        $q    = static fn ($x) => self::qty($x) . ' ' . $is['unit'];
        $stores = $this->stores();
        $into   = isset($stores[$store]) ? $store : (isset($stores[$is['from_room_id']]) ? (int) $is['from_room_id'] : (int) (array_key_first($stores) ?? 0));
        if (in_array($action, ['accept', 'receive'], true) && ! $into) {
            return $fail('Add a store room first (Buildings & Rooms).');
        }
        switch ($action) {
            case 'return_request':
            case 'consume':
            case 'receive':
                if ($qty <= 0 || $qty > $out + 0.001) {
                    return $fail($out > 0 ? 'Enter up to ' . $q($out) . '.' : 'Nothing left to ' . ($action === 'consume' ? 'mark consumed' : 'return') . '.');
                }
                if ($action === 'return_request') {
                    $u['pending_return'] += $qty;
                    $msg = "Return of {$q($qty)} {$is['name']} sent to the office to accept.";
                    $this->log($log + ['action' => 'return_requested', 'qty' => $qty]);
                } elseif ($action === 'consume') {
                    $u['consumed_qty'] += $qty;
                    $msg = "{$q($qty)} {$is['name']} marked consumed.";
                    $this->log($log + ['action' => 'consumed', 'qty' => $qty]);
                } else {
                    $u['returned_qty'] += $qty;
                    $this->move((int) $is['item_id'], $into, $qty, 'return', $id, $note);
                    $msg = "{$q($qty)} {$is['name']} taken back into {$stores[$into]['label']}.";
                    $this->log($log + ['action' => 'received', 'qty' => $qty, 'room_id' => $into, 'from_room_id' => $is['room_id']]);
                }
                break;
            case 'accept':
                $qty = $qty > 0 ? min($qty, $pend) : $pend;
                if ($qty <= 0) {
                    return $fail('No return is waiting.');
                }
                $u['pending_return'] -= $qty;
                $u['returned_qty'] += $qty;
                $this->move((int) $is['item_id'], $into, $qty, 'return', $id, $note);
                // a part not accepted goes back to the holder
                $rest = $u['pending_return'];
                $u['pending_return'] = 0;
                $msg = "Return accepted: {$q($qty)} {$is['name']} back in {$stores[$into]['label']} and can be issued again." . ($rest > 0 ? " {$q($rest)} stays with the holder." : '');
                $this->log($log + ['action' => 'return_accepted', 'qty' => $qty, 'room_id' => $into, 'from_room_id' => $is['room_id']]);
                break;
            case 'reject':
            case 'cancel_request':
                if ($pend <= 0) {
                    return $fail('No return is waiting.');
                }
                $u['pending_return'] = 0;
                $msg = $action === 'reject' ? 'Return declined – the items stay with the holder.' : 'Return request withdrawn.';
                $this->log($log + ['action' => $action === 'reject' ? 'request_rejected' : 'request_cancelled', 'qty' => $pend]);
                break;
            default:
                return $fail('Unknown action.');
        }
        $left = round($is['qty'] - $u['returned_qty'] - $u['consumed_qty'], 2);
        $u['status']    = $left <= 0.001 && $u['pending_return'] <= 0 ? 'closed' : 'open';
        $u['closed_at'] = $u['status'] === 'closed' ? date('Y-m-d H:i:s') : null;
        $this->db->table('inv_issues')->where('id', $id)->update($u);
        $this->db->transCommit();

        return ['ok' => true, 'message' => $msg];
    }

    /* ----------------------------------------------------------------- assets */

    public function nextTags(array $item, int $n): array
    {
        $code = strtoupper((string) ($this->db->table('schools')->select('code')->where('id', $this->sid)->get()->getRow()->code ?? 'SCH'));
        $pfx  = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) ($item['tag_prefix'] ?: 'AST'))) ?: 'AST';
        $base = "$code/$pfx/";
        $max  = (int) ($this->db->query('SELECT MAX(CAST(SUBSTRING(tag, ?) AS UNSIGNED)) m FROM inv_assets WHERE school_id = ? AND tag LIKE ?', [strlen($base) + 1, $this->sid, $base . '%'])->getRow()->m ?? 0);
        $out  = [];
        for ($i = 1; $i <= $n; $i++) {
            $out[] = $base . str_pad((string) ($max + $i), 4, '0', STR_PAD_LEFT);
        }

        return $out;
    }

    /** Creates $n tagged units (from a purchase, or assets the school already owns) */
    public function createAssets(array $item, int $n, ?int $purchaseId, float $cost, ?string $date, ?int $roomId, array $serials, ?string $warranty, string $condition = 'New'): array
    {
        $tags = $this->nextTags($item, $n);
        $ids  = [];
        foreach ($tags as $i => $tag) {
            $this->db->table('inv_assets')->insert(['school_id' => $this->sid, 'item_id' => $item['id'], 'purchase_id' => $purchaseId, 'tag' => $tag,
                'serial_no' => trim((string) ($serials[$i] ?? '')) ?: null, 'cost' => $cost, 'acquired_on' => $date, 'warranty_till' => $warranty ?: null,
                'status' => 'store', 'room_id' => $roomId, 'condition' => $condition]);
            $ids[] = $aid = (int) $this->db->insertID();
            $this->log(['item_id' => $item['id'], 'asset_id' => $aid, 'purchase_id' => $purchaseId, 'action' => $purchaseId ? 'purchased' : 'added', 'room_id' => $roomId, 'amount' => $cost]);
        }

        return $ids;
    }

    private const FROM = [
        'issue'            => ['store', 'room'],
        'assign_room'      => ['store', 'issued', 'room'],
        'move'             => ['store', 'issued', 'room'],
        'transfer'         => ['issued'],
        'return'           => ['issued', 'room'],
        'maintenance'      => ['store', 'issued', 'room'],
        'maintenance_back' => ['maintenance'],
        'scrap'            => ['store', 'issued', 'room', 'maintenance'],
        'unscrap'          => ['scrapped'],
        'dispose'          => ['scrapped', 'store'],
        'reject_request'   => ['issued', 'room'],
        'edit'             => ['store', 'issued', 'room', 'maintenance', 'scrapped', 'disposed'],
    ];

    /** Admin action on one or more assets. $d holds staff_id, room_id, note, vendor, problem, dates, cost, amount, method, condition, … */
    public function assetAct(array $ids, string $action, array $d): array
    {
        if (! $this->isAdmin) {
            return ['error' => 'Not allowed.'];
        }
        if (! isset(self::FROM[$action])) {
            return ['error' => 'Unknown action.'];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (! $ids) {
            return ['error' => 'Pick at least one asset.'];
        }
        $staff = (int) ($d['staff_id'] ?? 0) ?: null;
        $room  = (int) ($d['room_id'] ?? 0) ?: null;
        $note  = mb_substr(trim((string) ($d['note'] ?? '')), 0, 255) ?: null;
        $cond  = in_array($d['condition'] ?? '', ['New', 'Good', 'Fair', 'Poor', 'Damaged'], true) ? $d['condition'] : null;
        $date  = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($d['date'] ?? '')) ? $d['date'] : date('Y-m-d');
        if ($room && ! $this->isRoom($room)) {
            return ['error' => 'Room not found.'];
        }
        if (in_array($action, ['issue', 'transfer'], true) && (! $staff || ! $this->isStaff($staff))) {
            return ['error' => 'Choose the staff member.'];
        }
        if (in_array($action, ['assign_room', 'move', 'return'], true) && ! $room) {
            return ['error' => $action === 'return' ? 'Choose the store room it goes back to.' : 'Choose the room.'];
        }
        if ($action === 'maintenance' && trim((string) ($d['problem'] ?? '')) === '') {
            return ['error' => 'Describe the problem.'];
        }
        if ($action === 'scrap' && ! $note) {
            return ['error' => 'Give the reason for scrapping.'];
        }
        if ($action === 'dispose' && ! in_array($d['method'] ?? '', ['Sold', 'Discarded', 'Donated', 'Returned to vendor', 'Written off'], true)) {
            return ['error' => 'Choose how it was disposed of.'];
        }

        $this->db->transBegin();
        $rows = $this->db->query('SELECT a.*, i.name item FROM inv_assets a JOIN inv_items i ON i.id = a.item_id WHERE a.school_id = ? AND a.id IN ? FOR UPDATE', [$this->sid, $ids])->getResultArray();
        $bad  = array_filter($rows, static fn ($a) => ! in_array($a['status'], self::FROM[$action], true));
        if (count($rows) !== count($ids) || $bad) {
            $this->db->transRollback();
            $b = array_values($bad)[0] ?? null;

            return ['error' => $b ? "{$b['tag']} is " . mb_strtolower(self::STATUS[$b['status']]) . ' – it can’t be ' . str_replace('_', ' ', $action) . 'd now.' : 'Asset not found.'];
        }
        if ($action === 'transfer') {
            foreach ($rows as $a) {
                if ((int) $a['staff_id'] === $staff) {
                    $this->db->transRollback();

                    return ['error' => "{$a['tag']} is already with " . $this->staffName($staff) . '.'];
                }
            }
        }

        foreach ($rows as $a) {
            $base = ['item_id' => $a['item_id'], 'asset_id' => $a['id'], 'from_staff_id' => $a['staff_id'], 'from_room_id' => $a['room_id'], 'note' => $note];
            $set  = ['request' => null, 'request_note' => null, 'request_at' => null];
            if ($cond) {
                $set['condition'] = $cond;
            }
            switch ($action) {
                case 'issue':
                    $set += ['status' => 'issued', 'staff_id' => $staff, 'room_id' => $room];
                    $log = ['action' => 'issued', 'staff_id' => $staff, 'room_id' => $room];
                    break;
                case 'transfer':
                    $set += ['staff_id' => $staff, 'room_id' => $room ?? $a['room_id']];
                    $log = ['action' => 'transferred', 'staff_id' => $staff, 'room_id' => $room ?? $a['room_id']];
                    break;
                case 'assign_room':
                    $set += ['status' => 'room', 'staff_id' => null, 'room_id' => $room];
                    $log = ['action' => 'assigned_room', 'room_id' => $room];
                    break;
                case 'move':
                    $set = ['room_id' => $room] + ($cond ? ['condition' => $cond] : []);
                    $log = ['action' => 'moved', 'staff_id' => $a['staff_id'], 'room_id' => $room];
                    break;
                case 'return':
                    $set += ['status' => 'store', 'staff_id' => null, 'room_id' => $room];
                    $log = ['action' => 'returned', 'room_id' => $room];
                    break;
                case 'reject_request':
                    if (! $a['request']) {
                        continue 2;
                    }
                    $log = ['action' => 'request_rejected', 'staff_id' => $a['staff_id'], 'room_id' => $a['room_id']];
                    break;
                case 'maintenance':
                    $this->db->table('inv_maintenance')->insert(['school_id' => $this->sid, 'asset_id' => $a['id'], 'vendor' => mb_substr(trim((string) ($d['vendor'] ?? '')), 0, 120) ?: null,
                        'problem' => mb_substr(trim((string) $d['problem']), 0, 255), 'sent_on' => $date, 'expected_on' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($d['expected_on'] ?? '')) ? $d['expected_on'] : null,
                        'prev_status' => $a['status'], 'prev_staff_id' => $a['staff_id'], 'prev_room_id' => $a['room_id'], 'sent_by' => $this->uid]);
                    $set += ['status' => 'maintenance', 'staff_id' => null, 'room_id' => null];
                    $log = ['action' => 'maintenance_out', 'note' => trim($d['problem'] . (! empty($d['vendor']) ? ' · ' . $d['vendor'] : '') . ($note ? ' · ' . $note : ''))];
                    break;
                case 'maintenance_back':
                    $m = $this->db->table('inv_maintenance')->where(['asset_id' => $a['id'], 'back_on' => null])->orderBy('id', 'DESC')->get()->getRowArray();
                    $cost = max(0, (float) ($d['cost'] ?? 0));
                    $back = $d['back_to'] ?? 'previous';
                    if ($m && $back === 'previous' && $m['prev_status'] === 'issued' && $m['prev_staff_id'] && $this->isStaff((int) $m['prev_staff_id'])) {
                        $set += ['status' => 'issued', 'staff_id' => $m['prev_staff_id'], 'room_id' => $m['prev_room_id']];
                    } elseif ($m && $back === 'previous' && $m['prev_status'] === 'room' && $m['prev_room_id']) {
                        $set += ['status' => 'room', 'staff_id' => null, 'room_id' => $m['prev_room_id']];
                    } else {
                        if (! $room && ! ($m['prev_room_id'] ?? null)) {
                            $this->db->transRollback();

                            return ['error' => 'Choose the store room it goes to.'];
                        }
                        $set += ['status' => 'store', 'staff_id' => null, 'room_id' => $room ?: $m['prev_room_id']];
                    }
                    if ($m) {
                        $this->db->table('inv_maintenance')->where('id', $m['id'])->update(['back_on' => $date, 'cost' => $cost, 'result' => $note, 'closed_by' => $this->uid]);
                    }
                    $log = ['action' => 'maintenance_back', 'staff_id' => $set['staff_id'], 'room_id' => $set['room_id'], 'amount' => $cost ?: null];
                    break;
                case 'scrap':
                    if ($a['status'] === 'maintenance') {
                        $this->db->table('inv_maintenance')->where(['asset_id' => $a['id'], 'back_on' => null])->update(['back_on' => $date, 'result' => 'Scrapped: ' . $note, 'closed_by' => $this->uid]);
                    }
                    $set += ['status' => 'scrapped', 'staff_id' => null, 'room_id' => $room ?? ($a['status'] === 'maintenance' ? null : $a['room_id']), 'condition' => 'Damaged'];
                    $log = ['action' => 'scrapped', 'room_id' => $set['room_id']];
                    break;
                case 'unscrap':
                    if (! $room) {
                        $this->db->transRollback();

                        return ['error' => 'Choose the store room it goes to.'];
                    }
                    $set += ['status' => 'store', 'room_id' => $room];
                    $log = ['action' => 'unscrapped', 'room_id' => $room];
                    break;
                case 'dispose':
                    $amt = max(0, (float) ($d['amount'] ?? 0));
                    $set += ['status' => 'disposed', 'staff_id' => null, 'room_id' => null];
                    $log = ['action' => 'disposed', 'amount' => $amt ?: null, 'note' => trim($d['method'] . ' on ' . date('d M Y', strtotime($date)) . ($note ? ' · ' . $note : ''))];
                    break;
                case 'edit':
                    $set = [];
                    foreach (['serial_no' => 80, 'note' => 255] as $k => $len) {
                        if (array_key_exists($k, $d)) {
                            $set[$k] = mb_substr(trim((string) $d[$k]), 0, $len) ?: null;
                        }
                    }
                    if (array_key_exists('warranty_till', $d)) {
                        $set['warranty_till'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d['warranty_till']) ? $d['warranty_till'] : null;
                    }
                    if (array_key_exists('cost', $d) && $d['cost'] !== '') {
                        $set['cost'] = max(0, (float) $d['cost']);
                    }
                    if ($cond) {
                        $set['condition'] = $cond;
                    }
                    $changed = array_keys(array_filter($set, static fn ($v, $k) => (string) $v !== (string) $a[$k], ARRAY_FILTER_USE_BOTH));
                    if (! $changed) {
                        continue 2;
                    }
                    $log = ['action' => 'edited', 'staff_id' => $a['staff_id'], 'room_id' => $a['room_id'], 'note' => 'Changed ' . str_replace('_', ' ', implode(', ', $changed))];
                    break;
            }
            $this->db->table('inv_assets')->where('id', $a['id'])->update($set);
            $this->log($log + $base);
        }
        $this->db->transCommit();

        $n = count($rows);
        $what = $n === 1 ? $rows[0]['tag'] . ' (' . $rows[0]['item'] . ')' : "$n assets";
        $msg = match ($action) {
            'issue' => "$what issued to " . $this->staffName($staff) . '.',
            'transfer' => "$what transferred to " . $this->staffName($staff) . '.',
            'assign_room', 'move' => "$what now in " . ($this->rooms()[$room]['label'] ?? 'the room') . '.',
            'return' => "$what back in store.",
            'reject_request' => 'Request declined.',
            'maintenance' => "$what sent for maintenance.",
            'maintenance_back' => "$what back from maintenance.",
            'scrap' => "$what scrapped.",
            'unscrap' => "$what back in store.",
            'dispose' => "$what disposed.",
            default => 'Saved.',
        };

        return ['ok' => true, 'message' => $msg];
    }

    /** Staff on their own assets: return, report a problem, withdraw the request */
    public function staffAssetAct(int $id, string $action, ?string $note): array
    {
        $a = $this->db->query('SELECT a.*, i.name item FROM inv_assets a JOIN inv_items i ON i.id = a.item_id WHERE a.id = ? AND a.school_id = ?', [$id, $this->sid])->getRowArray();
        if (! $a || $a['status'] !== 'issued' || (int) $a['staff_id'] !== $this->uid) {
            return ['error' => 'This item is not with you.'];
        }
        $note = mb_substr(trim((string) $note), 0, 255) ?: null;
        $base = ['item_id' => $a['item_id'], 'asset_id' => $id, 'staff_id' => $this->uid, 'room_id' => $a['room_id'], 'note' => $note];
        if ($action === 'cancel') {
            if (! $a['request']) {
                return ['error' => 'Nothing to withdraw.'];
            }
            $this->db->table('inv_assets')->where('id', $id)->update(['request' => null, 'request_note' => null, 'request_at' => null]);
            $this->log($base + ['action' => 'request_cancelled']);

            return ['ok' => true, 'message' => 'Request withdrawn.'];
        }
        if (! in_array($action, ['return', 'problem'], true)) {
            return ['error' => 'Unknown action.'];
        }
        if ($action === 'problem' && ! $note) {
            return ['error' => 'Describe the problem.'];
        }
        $this->db->table('inv_assets')->where('id', $id)->update(['request' => $action, 'request_note' => $note, 'request_at' => date('Y-m-d H:i:s')]);
        $this->log($base + ['action' => $action === 'return' ? 'return_requested' : 'problem_reported']);

        return ['ok' => true, 'message' => $action === 'return' ? "Return of {$a['tag']} sent to the office. It stays with you until they accept it." : 'Problem reported to the office.'];
    }

    /** An asset's timeline, newest first, with names */
    public function timeline(int $assetId): array
    {
        $rooms = $this->rooms();
        $rows  = $this->db->query('SELECT l.*, s.name staff, fs.name from_staff FROM inv_log l LEFT JOIN users s ON s.id = l.staff_id LEFT JOIN users fs ON fs.id = l.from_staff_id
            WHERE l.school_id = ? AND l.asset_id = ? ORDER BY l.id DESC', [$this->sid, $assetId])->getResultArray();

        return array_map(static fn ($r) => $r + ['label' => self::ACTIONS[$r['action']] ?? $r['action'], 'room' => $rooms[$r['room_id']]['label'] ?? null, 'from_room' => $rooms[$r['from_room_id']]['label'] ?? null], $rows);
    }

    /* ------------------------------------------------------------------ misc */

    public static function qty(float $q): string
    {
        return rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.');
    }

    public function nextPurchaseNo(string $date): string
    {
        $t  = strtotime($date);
        $y  = (int) date('Y', $t) - ((int) date('n', $t) < 4 ? 1 : 0);
        $fy = substr((string) $y, 2) . substr((string) ($y + 1), 2);
        $n  = (int) ($this->db->query('SELECT MAX(CAST(SUBSTRING_INDEX(purchase_no, "/", -1) AS UNSIGNED)) m FROM inv_purchases WHERE school_id = ? AND purchase_no LIKE ?', [$this->sid, "PUR/$fy/%"])->getRow()->m ?? 0);

        return "PUR/$fy/" . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
    }
}
