<?php
/**
 * <option>s for choosing a staff member. Needs $staff (from Teachers::staff) and $sel (selected user id or 0).
 * Active staff are grouped Teaching / Other staff; a disabled one is listed only if already selected.
 */
$sel   = (int) ($sel ?? 0);
$label = static fn ($s) => $s['name'] . ($s['designation'] ? ' · ' . $s['designation'] : '') . ($s['employee_code'] ? ' (' . $s['employee_code'] . ')' : '');
$out   = '<option value="">— Not assigned —</option>';
$groups = ['Teaching staff' => [], 'Other staff' => []];
foreach ($staff as $s) {
    if ($s['status'] !== 'Active') {
        if ((int) $s['id'] === $sel) {
            $out .= '<option value="' . $s['id'] . '" selected>' . esc($label($s)) . ' — disabled</option>';
        }
        continue;
    }
    $groups[$s['staff_category'] === 'Teaching' ? 'Teaching staff' : 'Other staff'][] = $s;
}
foreach ($groups as $g => $list) {
    if (! $list) {
        continue;
    }
    $out .= '<optgroup label="' . $g . '">';
    foreach ($list as $s) {
        $out .= '<option value="' . $s['id'] . '"' . ((int) $s['id'] === $sel ? ' selected' : '') . '>' . esc($label($s)) . '</option>';
    }
    $out .= '</optgroup>';
}
echo $out;
