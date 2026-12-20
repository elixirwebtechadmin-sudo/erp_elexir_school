<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Libraries\Inventory;

/** Staff portal: the items I hold – return them, mark consumables used up, report a problem */
class Items extends BaseController
{
    private function inv(): Inventory
    {
        $me = session('school_user');

        return new Inventory(db_connect(), (int) $me['school_id'], $me);
    }

    public function index(string $slug)
    {
        $me     = session('school_user');
        $db     = db_connect();
        $school = $db->table('schools')->where('id', $me['school_id'])->get()->getRowArray();
        $rooms  = $this->inv()->rooms();
        $assets = $db->query('SELECT a.id, a.tag, a.serial_no, a.`condition`, a.room_id, a.request, a.request_note, i.name item, i.category,
                (SELECT MAX(l.created_at) FROM inv_log l WHERE l.asset_id = a.id AND l.action IN ("issued","transferred")) since
            FROM inv_assets a JOIN inv_items i ON i.id = a.item_id WHERE a.staff_id = ? AND a.status = "issued" ORDER BY i.name, a.tag', [$me['id']])->getResultArray();
        foreach ($assets as &$a) {
            $a['room'] = $rooms[$a['room_id']]['label'] ?? null;
        }
        $cons = $db->query('SELECT s.id, s.qty, s.returned_qty, s.consumed_qty, s.pending_return, s.issued_at, s.purpose, i.name item, i.unit, i.category
            FROM inv_issues s JOIN inv_items i ON i.id = s.item_id WHERE s.staff_id = ? AND s.status = "open" ORDER BY s.issued_at DESC', [$me['id']])->getResultArray();
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';

        return view('school/staff/items', ['school' => $school, 'me' => $me, 'assets' => $assets, 'cons' => $cons, 'color' => $color, 'base' => site_url('s/' . $school['slug'] . '/staff')]);
    }

    private function reply(array $r)
    {
        return $this->response->setJSON($r + ['csrf' => csrf_hash()]);
    }

    public function issueAct(string $slug, string $id)
    {
        $a = (string) $this->request->getPost('action');
        if (! in_array($a, ['return_request', 'consume', 'cancel_request'], true)) {
            return $this->reply(['error' => 'Not allowed.']);
        }

        return $this->reply($this->inv()->issueAct((int) $id, $a, round(max(0, (float) $this->request->getPost('qty')), 2), mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: null));
    }

    public function assetAct(string $slug, string $id)
    {
        return $this->reply($this->inv()->staffAssetAct((int) $id, (string) $this->request->getPost('action'), (string) $this->request->getPost('note')));
    }
}
