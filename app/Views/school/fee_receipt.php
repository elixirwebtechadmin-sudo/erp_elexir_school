<?php
/**
 * Fee receipt: parent copy and school copy on one A4 sheet. Expects $school, $p (payment), $e (enrollment), $lines, $order (month => position), $balance, $back.
 */
use App\Libraries\Fees;

$mn    = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$brand = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $school['brand_color']) ? $school['brand_color'] : '#7A4F00';
$cx    = $p['status'] === 'Cancelled';
// one row per fee head, with the months it covers
$byHead = [];
foreach ($lines as $l) {
    $h = &$byHead[$l['fee_head_id']];
    $h['head'] ??= $l['head'];
    $h['months'][] = (int) $l['month_no'];
    $h['paid'] = ($h['paid'] ?? 0) + (float) $l['paid'];
    $h['disc'] = ($h['disc'] ?? 0) + (float) $l['discount'];
    unset($h);
}
$monthsTxt = static function (array $ms) use ($mn, $order): string {
    $ms = array_values(array_unique($ms));
    usort($ms, static fn ($a, $b) => ($order[$a] ?? $a) <=> ($order[$b] ?? $b));
    if (count($ms) > 2) {   // a run of consecutive months reads as "Apr – Jun"
        $pos = array_map(static fn ($m) => $order[$m] ?? 0, $ms);
        if (max($pos) - min($pos) === count($ms) - 1) {
            return $mn[$ms[0]] . ' – ' . $mn[end($ms)];
        }
    }

    return implode(', ', array_map(static fn ($m) => $mn[$m], $ms));
};
$allMonths = $monthsTxt(array_merge(...array_map(static fn ($h) => $h['months'], array_values($byHead) ?: [['months' => []]])));
$amt       = static fn ($v) => number_format((float) $v, 2);
$acts      = $acts ?? [];
$isAct     = ($p['kind'] ?? '') === 'activity';
if ($isAct) {
    $allMonths = implode(', ', array_column($acts, 'name'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt <?= esc($p['receipt_no']) ?> · <?= esc($e['name']) ?></title>
<style>
:root{--brand:<?= $brand ?>}
*{box-sizing:border-box}
body{margin:0;background:#E9E5DF;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1d1d1f}
.bar{position:sticky;top:0;z-index:5;display:flex;gap:10px;align-items:center;justify-content:center;flex-wrap:wrap;padding:12px;background:#1d1d1f;color:#fff}
.bar a,.bar button{font:600 14px inherit;font-family:inherit;padding:10px 18px;border-radius:10px;border:0;cursor:pointer;text-decoration:none}
.bar button{background:var(--brand);color:#fff}.bar a{background:#3a3a3c;color:#fff}.bar span{font-size:13px;opacity:.8}
.sheet{width:210mm;min-height:297mm;margin:18px auto;background:#fff;box-shadow:0 4px 30px rgba(0,0,0,.12);padding:8mm 10mm;display:flex;flex-direction:column;gap:0}
.rcpt{flex:1;border:1.5px solid var(--brand);border-radius:6px;padding:5mm 6mm;position:relative;display:flex;flex-direction:column;min-height:136mm}
.cut{border-top:1.5px dashed #999;margin:5mm 0;position:relative;text-align:center;font-size:10px;color:#999}
.cut span{position:relative;top:-7px;background:#fff;padding:0 8px}
.head{display:flex;align-items:center;gap:12px;padding-bottom:6px;border-bottom:1.5px solid var(--brand)}
.head img,.head .mk{width:52px;height:52px;object-fit:contain;border-radius:8px}
.head .mk{display:grid;place-items:center;background:var(--brand);color:#fff;font-weight:800;font-size:16px}
.head .t{flex:1;text-align:center}
.head h1{margin:0;font-size:18px;color:var(--brand);text-transform:uppercase;letter-spacing:.4px}
.head p{margin:2px 0 0;font-size:10.5px;color:#444}
.copy{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;border:1px solid var(--brand);color:var(--brand);padding:3px 8px;border-radius:20px;white-space:nowrap}
.ttl{text-align:center;margin:6px 0 4px;font-weight:800;letter-spacing:2px;font-size:13px;color:var(--brand)}
.info{display:grid;grid-template-columns:1fr 1fr;gap:2px 14px;font-size:11.5px;margin-bottom:6px}
.info div{display:flex;gap:6px}.info span{color:#666;min-width:84px}.info b{font-weight:600}
table.l{width:100%;border-collapse:collapse;font-size:11.5px}
table.l th,table.l td{border:1px solid #cfcfcf;padding:4px 7px;text-align:left}
table.l th{background:#faf7f2;font-weight:600}
table.l .n{text-align:right;white-space:nowrap}
table.l tfoot td{font-weight:600}
table.l tr.net td{font-size:13px;font-weight:800;background:#faf7f2}
.words{font-size:11.5px;margin-top:6px}.words b{text-transform:none}
.bot{display:flex;justify-content:space-between;align-items:flex-end;margin-top:auto;padding-top:8px;font-size:11px;gap:10px}
.bot .sg{text-align:center;min-width:130px}.bot .sg::before{content:"";display:block;border-top:1px solid #333;margin-bottom:4px}
.void{position:absolute;inset:0;display:grid;place-items:center;pointer-events:none;z-index:3}
.void span{transform:rotate(-24deg);font-size:64px;font-weight:900;color:rgba(200,0,0,.18);border:7px solid rgba(200,0,0,.18);padding:4px 26px;border-radius:14px}
.cxnote{font-size:10.5px;color:#b00020;margin-top:4px}
@media print{body{background:#fff}.bar{display:none}.sheet{margin:0;box-shadow:none;width:auto;min-height:auto;height:296mm;padding:7mm 9mm}@page{size:A4;margin:0}}
@media (max-width:820px){.sheet{width:auto;min-height:auto;margin:10px;padding:12px}.rcpt{min-height:0}.info{grid-template-columns:1fr}.head h1{font-size:15px}}
</style>
</head>
<body>
<?php if ($msg = session()->getFlashdata('success')): ?><div style="background:#0E7A43;color:#fff;text-align:center;padding:10px;font-size:14px" role="status"><?= esc($msg) ?></div><?php endif ?>
<div class="bar"><button type="button" onclick="window.print()">🖨 Print receipt</button><a href="<?= esc($back, 'attr') ?>">← Back to student fees</a><span><?= esc($p['receipt_no']) ?><?= $cx ? ' · CANCELLED' : '' ?></span></div>
<main class="sheet">
<?php foreach (['Parent copy', 'School copy'] as $i => $copy): ?>
  <?php if ($i): ?><div class="cut"><span>✂ cut here</span></div><?php endif ?>
  <section class="rcpt">
    <?php if ($cx): ?><div class="void"><span>CANCELLED</span></div><?php endif ?>
    <header class="head">
      <?php if ($school['logo_url']): ?><img src="<?= esc(base_url($school['logo_url']), 'attr') ?>" alt=""><?php else: ?><span class="mk"><?= esc($school['code']) ?></span><?php endif ?>
      <div class="t"><h1><?= esc($school['name']) ?></h1>
        <p><?= esc(trim(($school['address'] ?: $school['city']) ?? '')) ?></p>
        <p><?= esc(implode(' · ', array_filter([$school['phone'] ? 'Phone: ' . $school['phone'] : null, $school['admin_email'] ? $school['admin_email'] : null]))) ?></p></div>
      <span class="copy"><?= $copy ?></span>
    </header>
    <?php $cf = $p['mode'] === Fees::CARRY_MODE; ?>
    <div class="ttl"><?= $cf ? 'FEES CARRIED FORWARD (NOT A PAYMENT)' : (($p['kind'] ?? 'fees') === 'transport' ? 'TRANSPORT FEE RECEIPT' : ($isAct ? 'ACTIVITY FEE RECEIPT' : 'FEE RECEIPT')) ?></div>
    <div class="info">
      <div><span>Receipt no.</span><b><?= esc($p['receipt_no']) ?></b></div>
      <div><span>Date</span><b><?= date('d-m-Y', strtotime($p['paid_on'])) ?></b></div>
      <div><span>Student</span><b><?= esc($e['name']) ?></b></div>
      <div><span>Admission no.</span><b><?= esc($e['admission_no']) ?></b></div>
      <div><span>Class</span><b><?= esc($e['class_name'] . ' - ' . $e['section']) ?><?= $e['roll_no'] ? ' · Roll ' . esc($e['roll_no']) : '' ?></b></div>
      <div><span>Session</span><b><?= esc($e['session_label']) ?></b></div>
      <div><span>Father</span><b><?= esc($e['father_name'] ?: '—') ?></b></div>
      <div><span><?= $isAct ? 'Activity' : 'Fee for' ?></span><b><?= esc($allMonths ?: '—') ?></b></div>
      <div><span><?= $cf ? 'Moved' : 'Paid by' ?></span><b><?= esc($p['mode']) ?><?= $p['reference'] ? ' · ' . esc($p['reference']) : '' ?></b></div>
      <?php if ($e['concession_on'] && $e['concession_name']): ?><div><span>Concession</span><b><?= esc($e['concession_name']) ?></b></div><?php endif ?>
    </div>
    <table class="l">
      <?php if ($isAct): ?>
      <thead><tr><th style="width:30px">#</th><th>Activity</th><th>Dates</th><th class="n">Discount</th><th class="n">Amount (₹)</th></tr></thead>
      <tbody>
      <?php foreach ($acts as $i => $a): ?>
        <tr><td><?= $i + 1 ?></td><td><?= esc($a['name']) ?><?= $a['discount_reason'] ? ' <span style="color:#777;font-size:10px">(' . esc($a['discount_reason']) . ')</span>' : '' ?></td><td><?= date('d M', strtotime($a['starts_on'])) ?> – <?= date('d M Y', strtotime($a['ends_on'])) ?></td><td class="n"><?= (float) $a['discount'] ? $amt($a['discount']) : '—' ?></td><td class="n"><?= $amt($a['net']) ?></td></tr>
      <?php endforeach ?>
      </tbody>
      <?php else: ?>
      <thead><tr><th style="width:30px">#</th><th>Fee head</th><th>Months</th><th class="n">Discount</th><th class="n">Amount (₹)</th></tr></thead>
      <tbody>
      <?php $n = 0; foreach ($byHead as $h): ?>
        <tr><td><?= ++$n ?></td><td><?= esc($h['head']) ?></td><td><?= esc($monthsTxt($h['months'])) ?></td><td class="n"><?= $h['disc'] ? $amt($h['disc']) : '—' ?></td><td class="n"><?= $amt($h['paid']) ?></td></tr>
      <?php endforeach ?>
      <?php if (! $byHead): ?><tr><td colspan="5" style="color:#777">Late fine only</td></tr><?php endif ?>
      </tbody>
      <?php endif ?>
      <tfoot>
        <tr><td colspan="4" class="n"><?= $isAct ? 'Activity fees' : 'Fee heads' ?></td><td class="n"><?= $amt($p['heads_amount']) ?></td></tr>
        <?php if ($isAct && (float) $p['discount']): ?><tr><td colspan="4" class="n">Discount</td><td class="n">− <?= $amt($p['discount']) ?></td></tr><?php endif ?>
        <?php if ((float) $p['fine']): ?><tr><td colspan="4" class="n">Late fine</td><td class="n">+ <?= $amt($p['fine']) ?></td></tr><?php endif ?>
        <?php if ((float) $p['adjustment']): ?><tr><td colspan="4" class="n">Adjustment</td><td class="n">− <?= $amt($p['adjustment']) ?></td></tr><?php endif ?>
        <tr class="net"><td colspan="4" class="n"><?= $cf ? 'Moved to next session as Previous Due' : 'Amount received' ?></td><td class="n">₹ <?= $amt($p['amount']) ?></td></tr>
      </tfoot>
    </table>
    <div class="words">In words: <b><?= esc(Fees::words((float) $p['amount'])) ?></b></div>
    <?php if ((float) $p['discount']): ?><div class="words">Discount given: ₹ <?= $amt($p['discount']) ?></div><?php endif ?>
    <?php if ($p['note']): ?><div class="words">Note: <?= esc($p['note']) ?></div><?php endif ?>
    <?php if ($cx): ?><div class="cxnote">Cancelled on <?= date('d-m-Y', strtotime($p['cancelled_at'])) ?><?= $p['cancelled_by_name'] ? ' by ' . esc($p['cancelled_by_name']) : '' ?><?= $p['cancel_reason'] ? ': ' . esc($p['cancel_reason']) : '' ?></div><?php endif ?>
      <?php if ($cf): ?><div class="words">No money was received. These unpaid fees are now billed in the next session as “Previous Due”.</div><?php endif ?>
    <div class="bot">
      <div style="font-size:10.5px;color:#555"><?php if (! $isAct): ?>Balance for the session after this receipt: <b>₹ <?= $amt(max(0, $balance)) ?></b><br><?php endif ?>Received by <?= esc($p['by_name'] ?: '—') ?> · Printed <?= date('d-m-Y h:i A') ?></div>
      <div class="sg">Cashier / Accountant</div>
    </div>
  </section>
<?php endforeach ?>
</main>
</body>
</html>
