<?php
$n   = static fn ($v) => number_format((float) $v, 2);
$col = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Deposit refund <?= esc($r['refund_no']) ?> · <?= esc($school['name']) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#e9e6e1;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1b1b1b;font-size:13px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.bar{position:sticky;top:0;background:#1f1f24;color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center}.bar b{flex:1}.bar button{border:0;border-radius:10px;padding:8px 14px;font:inherit;font-weight:700;cursor:pointer;background:#FFD166}
.v{width:190mm;margin:14px auto;background:#fff;padding:9mm 11mm;border-radius:3mm;box-shadow:0 2px 12px rgba(0,0,0,.12)}
.hd{display:flex;gap:4mm;align-items:center;border-bottom:2px solid <?= $col ?>;padding-bottom:3mm}.hd img{height:15mm}.hd .t{flex:1}.hd b{font-size:17px;display:block}.hd small{color:#555}
h2{text-align:center;margin:5mm 0 3mm;font-size:15px;letter-spacing:.08em;color:<?= $col ?>}
.kv{display:grid;grid-template-columns:repeat(2,1fr);gap:2mm 8mm;margin-bottom:4mm}.kv small{display:block;color:#666;font-size:11px}.kv b{font-size:13.5px}
table{width:100%;border-collapse:collapse}td{padding:2mm 3mm;border-bottom:1px solid #ddd}td.r{text-align:right;font-variant-numeric:tabular-nums}tr.t td{font-weight:800;font-size:15px;border-top:2px solid #555}
.note{margin-top:3mm;color:#444;font-size:12px}
.sg{display:flex;justify-content:space-between;margin-top:18mm;gap:6mm}.sg span{border-top:1px solid #555;padding-top:1mm;min-width:45mm;text-align:center;font-size:11.5px}
.cx{color:#B91C1C;font-weight:800;text-align:center;font-size:16px;border:2px solid #B91C1C;padding:2mm;margin-top:3mm}
@media print{body{background:#fff}.bar{display:none}.v{margin:0;box-shadow:none;width:auto}@page{size:A4;margin:12mm}}
</style>
</head>
<body>
<div class="bar"><b>Deposit refund voucher <?= esc($r['refund_no']) ?></b><button type="button" onclick="window.print()">🖨 Print</button></div>
<div class="v">
  <div class="hd"><?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php endif ?><div class="t"><b><?= esc($school['name']) ?></b><small><?= esc(trim(($school['address'] ?? '') . ', ' . $school['city'], ', ')) ?></small></div><div><b><?= esc($r['refund_no']) ?></b><small><?= date('d-m-Y', strtotime($r['refund_date'])) ?></small></div></div>
  <h2>SECURITY DEPOSIT REFUND VOUCHER</h2>
  <div class="kv">
    <div><small>Student</small><b><?= esc($r['name']) ?></b></div><div><small>Admission no.</small><b><?= esc($r['admission_no'] ?: '—') ?></b></div>
    <div><small>Class</small><b><?= $cls ? esc($cls['name'] . '-' . $cls['sec']) : '—' ?></b></div><div><small>Father’s name</small><b><?= esc($r['father_name'] ?: '—') ?></b></div>
  </div>
  <table>
    <tr><td>Security deposit held</td><td class="r"><?= $n($r['held']) ?></td></tr>
    <?php if ($r['adjusted'] > 0): ?><tr><td>Less: used for fees due<?= $r['receipt_no'] ? ' (fee receipt ' . esc($r['receipt_no']) . ')' : '' ?></td><td class="r">− <?= $n($r['adjusted']) ?></td></tr><?php endif ?>
    <?php if ($r['deducted'] > 0): ?><tr><td>Less: deduction<?= $r['deduct_note'] ? ' – ' . esc($r['deduct_note']) : '' ?></td><td class="r">− <?= $n($r['deducted']) ?></td></tr><?php endif ?>
    <tr class="t"><td>Paid back</td><td class="r">₹ <?= $n($r['refunded']) ?></td></tr>
  </table>
  <div class="note"><?= esc(\App\Controllers\School\HrBase::words((float) $r['refunded'])) ?> · by <?= esc($r['pay_mode'] ?: 'Cash') ?><?= $r['reference'] ? ' (' . esc($r['reference']) . ')' : '' ?><?= $r['paid_to'] ? ' · paid to ' . esc($r['paid_to']) : '' ?><?= $r['note'] ? ' · ' . esc($r['note']) : '' ?></div>
  <?php if ($r['status'] === 'cancelled'): ?><div class="cx">CANCELLED<?= $r['cancel_reason'] ? ' – ' . esc($r['cancel_reason']) : '' ?></div><?php endif ?>
  <div class="sg"><span>Received by (parent)</span><span>Accountant</span><span>Principal</span></div>
</div>
</body>
</html>
