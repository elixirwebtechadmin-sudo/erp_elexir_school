<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $m = static fn ($v) => '₹' . number_format((float) $v, 2); $q = static fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); $due = $s['cancelled_at'] ? 0 : round($s['total'] - $s['paid'], 2); ?>
<style>
.rc{max-width:720px;margin:0 auto;background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:22px;position:relative}
.rc-h{display:flex;gap:14px;align-items:center;border-bottom:2px solid var(--ink);padding-bottom:12px;margin-bottom:12px}
.rc-h img{width:58px;height:58px;object-fit:contain}.rc-h h2{margin:0;font-size:19px}.rc-h small{display:block;color:var(--muted);font-size:12px}
.rc-t{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;font-size:13px;margin-bottom:12px}.rc-t b{font-size:15px}
.rc table{width:100%;border-collapse:collapse;font-size:13px}.rc th,.rc td{padding:7px 6px;border-bottom:1px solid var(--line);text-align:left}.rc th{font-size:11px;text-transform:uppercase;color:var(--muted)}.rc .r{text-align:right;white-space:nowrap}
.rc tfoot td{border:0;padding:4px 6px}.rc .big td{font-size:16px;font-weight:800;border-top:2px solid var(--ink)}
.rc-f{display:flex;justify-content:space-between;gap:10px;margin-top:34px;font-size:12px;color:var(--muted)}
.rc-void{position:absolute;inset:0;display:grid;place-items:center;pointer-events:none;font-size:70px;font-weight:900;color:rgba(220,38,38,.16);transform:rotate(-18deg)}
.rc-acts{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin:14px 0}
@media print{.rc{border:0;padding:0;max-width:none}.mt-tabs,.rc-acts{display:none!important}body{background:#fff}}
</style>
<section class="page-head no-print">
  <div><h1>Sale <?= esc($s['sale_no']) ?> · <?= esc($books[$book]) ?></h1><p><?= $s['cancelled_at'] ? 'Cancelled: ' . esc($s['cancel_reason']) : 'Saved by ' . esc($s['by_name'] ?? '—') . ' · ' . date('d M Y, g:i A', strtotime($s['created_at'])) ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/misc/sales?book=' . $book, 'attr') ?>">Sales report</a><a class="btn btn-brand" href="<?= esc($base . '/misc/sale?book=' . $book, 'attr') ?>"><?= ic('plus') ?>New sale</a></div>
</section>
<div class="rc-acts no-print">
  <button type="button" class="btn btn-brand" onclick="window.print()">🖨 Print receipt</button>
  <?php if ($due > 0): ?><button type="button" class="btn btn-ghost" id="rcCollect">Receive ₹<?= number_format($due, 2) ?> due</button><?php endif ?>
  <?php if (! $s['cancelled_at']): ?><button type="button" class="btn btn-ghost" id="rcCancel" style="color:var(--c-red)">Cancel sale</button><?php endif ?>
</div>
<div class="rc">
  <?php if ($s['cancelled_at']): ?><div class="rc-void">CANCELLED</div><?php endif ?>
  <div class="rc-h"><?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php endif ?><div><h2><?= esc($school['name']) ?></h2><small><?= esc(trim(($school['address'] ?? '') . ($school['city'] ? ', ' . $school['city'] : ''), ', ')) ?><?= $school['phone'] ? ' · ' . esc($school['phone']) : '' ?></small></div></div>
  <div class="rc-t"><div><b>Cash memo / receipt</b><br><?= esc($books[$book]) ?></div><div style="text-align:right">No. <b><?= esc($s['sale_no']) ?></b><br>Date <?= date('d M Y', strtotime($s['sale_date'])) ?></div></div>
  <div class="rc-t"><div>Sold to: <b><?= esc($s['buyer_name']) ?></b><?= $s['buyer_info'] ? '<br>' . esc($s['buyer_info']) : '' ?><?= $s['buyer_phone'] ? '<br>Ph ' . esc($s['buyer_phone']) : '' ?></div><div style="text-align:right"><?= ['student' => 'Student', 'staff' => 'Staff', 'other' => ''][$s['buyer_type']] ?></div></div>
  <table><thead><tr><th>#</th><th>Item</th><th class="r">Qty</th><th class="r">Rate</th><?= $s['tax'] > 0 ? '<th class="r">GST</th>' : '' ?><th class="r">Amount</th></tr></thead><tbody>
  <?php foreach ($lines as $i => $l): ?><tr><td><?= $i + 1 ?></td><td><?= esc($l['name']) ?><?= $l['hsn'] ? ' <span class="iv-small iv-muted">HSN ' . esc($l['hsn']) . '</span>' : '' ?></td><td class="r"><?= $q($l['qty']) ?> <?= esc($l['unit']) ?></td><td class="r"><?= $m($l['rate']) ?></td><?= $s['tax'] > 0 ? '<td class="r">' . $q($l['gst']) . '%</td>' : '' ?><td class="r"><?= $m($l['amount'] * (1 + $l['gst'] / 100)) ?></td></tr><?php endforeach ?>
  </tbody><tfoot>
    <?php $cols = $s['tax'] > 0 ? 5 : 4; ?>
    <?php if ($s['tax'] > 0 || $s['discount'] > 0): ?><tr><td colspan="<?= $cols ?>" class="r">Subtotal</td><td class="r"><?= $m($s['subtotal']) ?></td></tr><?php endif ?>
    <?php if ($s['tax'] > 0): ?><tr><td colspan="<?= $cols ?>" class="r">GST</td><td class="r"><?= $m($s['tax']) ?></td></tr><?php endif ?>
    <?php if ($s['discount'] > 0): ?><tr><td colspan="<?= $cols ?>" class="r">Discount</td><td class="r">− <?= $m($s['discount']) ?></td></tr><?php endif ?>
    <tr class="big"><td colspan="<?= $cols ?>" class="r">Total</td><td class="r"><?= $m($s['total']) ?></td></tr>
    <?php foreach ($pays as $p): ?><tr><td colspan="<?= $cols ?>" class="r iv-small">Received <?= date('d M Y', strtotime($p['paid_on'])) ?> · <?= esc($p['mode']) ?><?= $p['txn_ref'] ? ' · ' . esc($p['txn_ref']) : '' ?></td><td class="r"><?= $m($p['amount']) ?></td></tr><?php endforeach ?>
    <?php if ($due > 0): ?><tr><td colspan="<?= $cols ?>" class="r"><b style="color:var(--c-red)">Balance due</b></td><td class="r"><b style="color:var(--c-red)"><?= $m($due) ?></b></td></tr><?php endif ?>
  </tfoot></table>
  <?php if ($s['note']): ?><p class="iv-small">Note: <?= esc($s['note']) ?></p><?php endif ?>
  <div class="rc-f"><span>Goods once sold can be exchanged as per school rules.</span><span>Authorised signature</span></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, BASE = <?= $J($base . '/misc/sale/' . $s['id']) ?>, MODES = <?= $J($modes) ?>;
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message, { duration: 6000 }); setTimeout(function () { location.reload(); }, 900); }
  var c = document.getElementById('rcCollect');
  if (c) c.onclick = function () {
    INV.ask('Receive payment · <?= esc($s['sale_no'], 'js') ?>', [{ name: 'amount', label: 'Amount (₹)', type: 'number', step: '0.01', min: 0, value: <?= $J($due) ?>, full: false }, { name: 'mode', label: 'Mode', type: 'select', full: false, options: MODES.map(function (m) { return '<option>' + m + '</option>'; }).join('') }, { name: 'txn_ref', label: 'UPI / cheque ref. (optional)', full: false }, { name: 'date', label: 'Date', type: 'date', value: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10), full: false }], 'Save payment')
      .then(function (v) { if (v) ewtPost(BASE + '/collect', v).then(done); });
  };
  var x = document.getElementById('rcCancel');
  if (x) x.onclick = function () {
    INV.ask('Cancel sale <?= esc($s['sale_no'], 'js') ?>?', [{ name: 'reason', label: 'Reason', ph: 'e.g. Wrong size, returned' }, { type: 'html', html: '<p class="iv-small iv-muted">The items go back into stock. If money was received, refund it to the buyer.</p>' }], 'Cancel sale', true)
      .then(function (v) { if (v) ewtPost(BASE + '/cancel', v).then(done); });
  };
  if (/[?&]print=1/.test(location.search)) { try { history.replaceState(null, '', location.pathname + '?book=<?= $book ?>'); } catch (e) {} setTimeout(function () { window.print(); }, 400); }
})();
</script>
<?= $this->endSection() ?>
