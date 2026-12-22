<?php
/** Printable report (A4 landscape when wide). @var array $school @var array $session @var array $def @var array $r @var string $filters @var array $me */
$col  = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';
$wide = count($r['cols']) > 9;
$fmt  = static function (array $c, $v) {
    if ($v === null || $v === '') {
        return '';
    }
    if ($c['type'] === 'money') {
        return number_format((float) $v, 2);
    }
    if ($c['type'] === 'date') {
        return date('d-m-Y', strtotime(substr((string) $v, 0, 10)));
    }

    return esc((string) $v);
};
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($def[0]) ?> · <?= esc($school['name']) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1b1b1b;font-size:<?= $wide ? '9.5px' : '11px' ?>;background:#e9e6e1;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.bar{position:sticky;top:0;background:#1f1f24;color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center;z-index:2}.bar b{flex:1}.bar button{border:0;border-radius:10px;padding:8px 14px;font:inherit;font-weight:700;cursor:pointer;background:#FFD166}
.sheet{background:#fff;margin:12px auto;padding:10mm;width:<?= $wide ? '297mm' : '210mm' ?>;box-shadow:0 2px 12px rgba(0,0,0,.12)}
.hd{display:flex;align-items:center;gap:4mm;border-bottom:2px solid <?= $col ?>;padding-bottom:2mm;margin-bottom:3mm}.hd img{height:13mm}.hd div{flex:1;text-align:center}.hd b{display:block;font-size:16px;color:<?= $col ?>;text-transform:uppercase}.hd small{color:#555}
h1{font-size:14px;margin:0 0 1mm;text-align:center}.f{text-align:center;color:#555;margin-bottom:3mm}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #bbb;padding:1mm 1.4mm;text-align:left;vertical-align:top}th{background:#f4f1ec;font-size:.92em}
td.n,th.n{text-align:right;white-space:nowrap}tr.sub td,tr.tot td{font-weight:800;background:#faf7f2}
.tiles{display:flex;gap:4mm;flex-wrap:wrap;margin:2mm 0}.tiles span{border:1px solid #ddd;border-radius:1.5mm;padding:1mm 2.5mm}
.sg{display:flex;justify-content:space-between;margin-top:16mm}.sg span{border-top:1px solid #555;padding-top:1mm;min-width:45mm;text-align:center}
.ft{margin-top:4mm;color:#777;font-size:9px;display:flex;justify-content:space-between}
@media print{body{background:#fff}.bar{display:none}.sheet{margin:0;box-shadow:none;width:auto;padding:0}@page{size:A4 <?= $wide ? 'landscape' : 'portrait' ?>;margin:8mm}thead{display:table-header-group}tr{break-inside:avoid}}
</style>
</head>
<body>
<div class="bar"><b><?= esc($def[0]) ?> · <?= count(array_filter($r['rows'], static fn ($x) => empty($x['_sub']))) ?> rows</b><button type="button" onclick="window.print()">🖨 Print</button></div>
<div class="sheet">
  <div class="hd"><?php if (! empty($school['logo_url'])): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php endif ?><div><b><?= esc($school['name']) ?></b><small><?= esc(trim(($school['address'] ?? '') . ', ' . ($school['city'] ?? ''), ', ')) ?> · Session <?= esc($session['label'] ?? '') ?></small></div></div>
  <h1><?= esc($def[0]) ?></h1>
  <div class="f"><?= esc($filters) ?><?= ! empty($r['note']) ? ' · ' . esc($r['note']) : '' ?></div>
  <?php if (! empty($r['tiles'])): ?><div class="tiles"><?php foreach ($r['tiles'] as $t): ?><span><?= esc($t[0]) ?>: <b><?= ! empty($t[2]) ? '₹' . number_format((float) $t[1], 2) : esc((string) $t[1]) ?></b></span><?php endforeach ?></div><?php endif ?>
  <table>
    <thead><tr><th>#</th><?php foreach ($r['cols'] as $c): ?><th class="<?= in_array($c['type'], ['money', 'int'], true) ? 'n' : '' ?>"><?= esc($c['label']) ?></th><?php endforeach ?></tr></thead>
    <tbody>
      <?php $i = 0; foreach ($r['rows'] as $row): $sub = ! empty($row['_sub']); ?>
        <tr class="<?= $sub ? 'sub' : '' ?>"><td><?= $sub ? '' : ++$i ?></td><?php foreach ($r['cols'] as $c): ?><td class="<?= in_array($c['type'], ['money', 'int'], true) ? 'n' : '' ?>"><?= $fmt($c, $row[$c['key']] ?? null) ?></td><?php endforeach ?></tr>
      <?php endforeach ?>
      <?php if (! $r['rows']): ?><tr><td colspan="<?= count($r['cols']) + 1 ?>" style="text-align:center;color:#888">Nothing for these filters.</td></tr><?php endif ?>
    </tbody>
    <?php if ($r['rows'] && array_filter($r['totals'])): ?>
    <tfoot><tr class="tot"><td></td><?php foreach ($r['cols'] as $k => $c): ?><td class="n"><?= $k === 0 ? 'Total' : (isset($r['totals'][$c['key']]) ? $fmt($c, $r['totals'][$c['key']]) : '') ?></td><?php endforeach ?></tr></tfoot>
    <?php endif ?>
  </table>
  <?php if (! empty($r['sign'])): ?><div class="sg"><span>Cashier</span><span>Accountant</span><span>Principal</span></div><?php endif ?>
  <div class="ft"><span>Printed <?= date('d-m-Y h:i A') ?> by <?= esc($me['name'] ?? '') ?></span><span>Elexirweb Tech School ERP</span></div>
</div>
</body>
</html>
