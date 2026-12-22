<?php
/** Printable payslips (or payment vouchers), two to an A4 page */
$n = static fn ($v) => number_format((float) $v, 2);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $vouchers ? 'Salary vouchers' : 'Payslips' ?> · <?= esc($month['label']) ?> · <?= esc($school['name']) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#e9e6e1;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1b1b1b;font-size:12px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.bar{position:sticky;top:0;background:#1f1f24;color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center;z-index:2}.bar b{flex:1}
.bar button{border:0;border-radius:10px;padding:8px 14px;font:inherit;font-weight:700;cursor:pointer;background:#FFD166}
.page{width:210mm;min-height:297mm;margin:12px auto;background:#fff;padding:9mm 11mm;display:grid;grid-template-rows:1fr 1fr;gap:8mm;box-shadow:0 2px 12px rgba(0,0,0,.12)}
.slip{border:1px solid #bbb;border-radius:3mm;padding:5mm 6mm;display:flex;flex-direction:column;gap:3mm;overflow:hidden}
.hd{display:flex;gap:4mm;align-items:center;border-bottom:2px solid <?= esc($school['brand_color'] ?: '#7A4F00', 'attr') ?>;padding-bottom:2.5mm}
.hd img{height:13mm;width:13mm;object-fit:contain}.hd .t{flex:1}.hd b{font-size:15px;display:block}.hd small{color:#555}
.hd .k{text-align:right}.hd .k b{font-size:13px;color:<?= esc($school['brand_color'] ?: '#7A4F00', 'attr') ?>}
.info{display:grid;grid-template-columns:repeat(4,1fr);gap:1.5mm 4mm}.info div small{display:block;color:#666;font-size:10px}.info div span{font-weight:700}
.cols{display:grid;grid-template-columns:1fr 1fr;gap:4mm}
table{width:100%;border-collapse:collapse}th,td{padding:1.2mm 2mm;border-bottom:1px solid #e3e3e3;text-align:left}th{background:#f4f1ec;font-size:10.5px}td.r,th.r{text-align:right}
tfoot td{font-weight:800;border-top:1.5px solid #999}
.net{display:flex;justify-content:space-between;align-items:center;background:#f4f1ec;border-radius:2mm;padding:2.5mm 4mm}.net b{font-size:16px}.net small{display:block;color:#555}
.ft{display:flex;justify-content:space-between;align-items:flex-end;margin-top:auto;font-size:10.5px;color:#444;gap:4mm}.ft .sg{border-top:1px solid #666;padding-top:1mm;min-width:38mm;text-align:center}
.extra{font-size:10.5px;color:#444}
@media print{body{background:#fff}.bar{display:none}.page{margin:0;box-shadow:none;page-break-after:always}.page:last-child{page-break-after:auto}@page{size:A4;margin:0}}
</style>
</head>
<body>
<div class="bar"><b><?= count($rows) ?> <?= $vouchers ? 'voucher' : 'payslip' ?><?= count($rows) === 1 ? '' : 's' ?> · <?= esc($month['label']) ?></b><button type="button" onclick="window.print()">🖨 Print</button></div>
<?php if (! $rows): ?><p style="text-align:center;margin:40px">Nothing to print<?= $vouchers ? ' – no salary paid for this month yet' : '' ?>.</p><?php endif ?>
<?php foreach (array_chunk($rows, 2) as $pair): ?>
<section class="page">
<?php foreach ($pair as $r):
    $earn = array_values(array_filter($r['lines'], static fn ($l) => $l['kind'] === 'earning'));
    $ded  = array_values(array_filter($r['lines'], static fn ($l) => $l['kind'] !== 'earning'));
    $acct = $r['bank_account'] ? str_repeat('•', max(0, strlen($r['bank_account']) - 4)) . substr($r['bank_account'], -4) : '—';
?>
  <article class="slip"<?= ($r['status'] ?? '') === 'draft' ? ' style="position:relative"' : '' ?>>
    <?php if (($r['status'] ?? '') === 'draft'): ?><span style="position:absolute;top:40%;left:50%;transform:translate(-50%,-50%) rotate(-18deg);font-size:64px;font-weight:900;color:rgba(185,28,28,.12);letter-spacing:.2em;pointer-events:none">DRAFT</span><?php endif ?>
    <div class="hd">
      <?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php endif ?>
      <div class="t"><b><?= esc($school['name']) ?></b><small><?= esc(trim(($school['address'] ?? '') . ', ' . $school['city'], ', ')) ?></small></div>
      <div class="k"><b><?= $vouchers ? 'SALARY PAYMENT VOUCHER' : 'PAYSLIP' ?></b><br><?= esc($month['label']) ?><?= $r['voucher_no'] ? '<br>' . esc($r['voucher_no']) : '' ?></div>
    </div>
    <div class="info">
      <div><small>Name</small><span><?= esc($r['name']) ?></span></div>
      <div><small>Employee code</small><span><?= esc($r['employee_code'] ?: '—') ?></span></div>
      <div><small>Designation</small><span><?= esc($r['designation'] ?: '—') ?></span></div>
      <div><small>Department</small><span><?= esc($r['department'] ?: '—') ?></span></div>
      <div><small>Days paid</small><span><?= (float) $r['paid_days'] ?> of <?= (float) $r['month_days'] ?></span></div>
      <div><small>Unpaid days</small><span><?= (float) $r['lwp'] ?></span></div>
      <div><small>Bank account</small><span><?= esc($acct) ?></span></div>
      <div><small><?= $r['uan'] ? 'UAN' : 'PAN' ?></small><span><?= esc($r['uan'] ?: ($r['pan'] ?: '—')) ?></span></div>
    </div>
    <?php if ($vouchers): ?>
    <table><tbody>
      <tr><td>Gross salary</td><td class="r"><?= $n($r['gross']) ?></td></tr>
      <tr><td>Less: deductions</td><td class="r"><?= $n($r['deductions']) ?></td></tr>
      <?php if ($r['recoveries'] > 0): ?><tr><td>Less: loan / advance instalments</td><td class="r"><?= $n($r['recoveries']) ?></td></tr><?php endif ?>
    </tbody></table>
    <?php else: ?>
    <div class="cols">
      <table><thead><tr><th>Earnings</th><th class="r">Full month</th><th class="r">Earned</th></tr></thead><tbody>
        <?php foreach ($earn as $l): ?><tr><td><?= esc($l['name']) ?></td><td class="r"><?= $n($l['full']) ?></td><td class="r"><?= $n($l['amount']) ?></td></tr><?php endforeach ?>
      </tbody><tfoot><tr><td>Gross</td><td></td><td class="r"><?= $n($r['gross']) ?></td></tr></tfoot></table>
      <table><thead><tr><th>Deductions</th><th class="r">Amount</th></tr></thead><tbody>
        <?php foreach ($ded as $l): ?><tr><td><?= esc($l['name']) ?><?php if ($l['loan_id'] && isset($balances[$l['loan_id']])): ?><br><small style="color:#666">balance after: <?= $n(max(0, $balances[$l['loan_id']]['balance'] - ($r['status'] === 'paid' ? 0 : $l['amount']))) ?></small><?php endif ?></td><td class="r"><?= $n($l['amount']) ?></td></tr><?php endforeach ?>
        <?php if (! $ded): ?><tr><td colspan="2" style="color:#888">None</td></tr><?php endif ?>
      </tbody><tfoot><tr><td>Total</td><td class="r"><?= $n($r['deductions'] + $r['recoveries']) ?></td></tr></tfoot></table>
    </div>
    <?php endif ?>
    <div class="net"><span><small>Net pay</small><?= esc($words($r['net'])) ?></span><b>₹ <?= $n($r['net']) ?></b></div>
    <div class="extra">
      <?php if ($r['status'] === 'paid'): ?>Paid on <?= date('d-m-Y', strtotime($r['paid_on'])) ?> by <?= esc($r['pay_mode']) ?><?= $r['pay_ref'] ? ' · Ref ' . esc($r['pay_ref']) : '' ?>.<?php else: ?>Not paid yet (<?= esc($r['status']) ?>).<?php endif ?>
      <?php if (! $vouchers && ! empty($leave[$r['user_id']])): $lb = []; foreach ($types as $t) { if ($t['paid'] && isset($leave[$r['user_id']][$t['id']])) { $lb[] = $t['code'] . ' ' . (float) $leave[$r['user_id']][$t['id']]['balance']; } } ?><?= $lb ? ' Leave balance: ' . esc(implode(', ', $lb)) . '.' : '' ?><?php endif ?>
      <?= $r['remarks'] ? ' ' . esc($r['remarks']) : '' ?>
    </div>
    <div class="ft">
      <?php if ($vouchers): ?><span class="sg">Received by</span><span class="sg">Accountant</span><span class="sg">Principal</span>
      <?php else: ?><span>This is a computer-generated payslip.</span><span class="sg">Authorised signatory</span><?php endif ?>
    </div>
  </article>
<?php endforeach ?>
</section>
<?php endforeach ?>
</body>
</html>
