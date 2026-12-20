<?php

namespace App\Controllers\School;

use App\Libraries\Inventory;

/** Shared bits of the Tools Management (inventory) pages */
abstract class InvBase extends BaseSchool
{
    private ?Inventory $inv = null;

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function inv(): Inventory
    {
        return $this->inv ??= new Inventory($this->db, $this->sid(), $this->me);
    }

    protected function num($v): float
    {
        return round(max(0, (float) str_replace(',', '', (string) $v)), 2);
    }

    /** Options used by most pages: rooms, staff, items */
    protected function lookups(): array
    {
        $inv = $this->inv();

        return [
            'rooms' => array_values(array_map(static fn ($r) => ['id' => (int) $r['id'], 'label' => $r['label'], 'building_id' => (int) $r['building_id'], 'store' => (bool) $r['is_store'], 'store_kind' => $r['store_kind'], 'active' => (bool) $r['active']], $inv->rooms())),
            'staff' => array_values(array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name'], 'des' => $s['designation'], 'code' => $s['employee_code']], array_filter($inv->staff(), static fn ($s) => $s['status'] === 'Active'))),
            'items' => $this->db->table('inv_items')->select('id, name, category, type, unit, stock, min_stock, tag_prefix, track_expiry, last_rate, vendor_id, active')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray(),
        ];
    }
}
