<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $m = static fn ($v) => '₹' . number_format((float) $v, 2); $q = static fn ($v) => \App\Libraries\Inventory::qty((float) $v); ?>
<style>
.pv-head{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,190px),1fr));gap:10px 18px;font-size:13.5px}.pv-head small{display:block;color:var(--muted);font-size:11.5px;font-weight:600}
.pv-t{width:100%;border-collapse:collapse;font-size:13.5px}.pv-t th,.pv-t td{padding:9px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}.pv-t th{font-size:11.5px;color:var(--muted);text-transform:uppercase}
.pv-t .r{text-align:right;white-space:nowrap}.pv-wrap{overflow-x:auto}
.pv-tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
.pv-bill img{max-width:100%;max-height:520px;border-radius:12px;border:1px solid var(--line)}
@media print{.page-actions,.pv-noprint{display:none!important}}
</style>
<section class="page-head">
  <div><h1>Purchase <?= esc($p['purchase_no']) ?><?php if ($p['cancelled_at']): ?> <span class="pill red">Cancelled</span><?php endif ?></h1>
    <p><?= $p['cancelled_at'] ? 'Cancelled on ' . date('d M Y', strtotime($p['cancelled_at'])) . ': ' . esc($p['cancel_reason']) : 'Saved by ' . esc($p['created_by_name'] ?? '—') . ' on ' . date('d M Y, g:i A', strtotime($p['created_at'])) ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/inv/purchases', 'attr') ?>">All purchases</a><button type="button" class="btn btn-ghost" onclick="window.print()">Print</button>
    <?php if ($canCancel): ?><button type="button" class="btn btn-ghost" id="pCancel" style="color:var(--c-red)">Cancel purchase</button><?php endif ?></div>
</section>
<section class="card" style="margin-bottom:14px">
  <div class="pv-head">
    <div><small>Vendor</small><b><?= esc($p['vendor'] ?? '—') ?></b><?= $p['vendor_gstin'] ? '<br><span class="iv-small">GSTIN ' . esc($p['vendor_gstin']) . '</span>' : '' ?><?= $p['vendor_phone'] ? '<br><span class="iv-small">' . esc($p['vendor_phone']) . '</span>' : '' ?></div>
    <div><small>Bill no. · date</small><b><?= esc($p['bill_no'] ?: '—') ?></b> · <?= date('d M Y', strtotime($p['bill_date'])) ?></div>
    <div><small>Store room</small><b><?= esc($room) ?></b></div>
    <div><small>Payment</small><b style="<?= $p['pay_status'] === 'Paid' ? '' : 'color:var(--c-red)' ?>"><?= esc($p['pay_status']) ?></b></div>
    <?php if ($p['note']): ?><div><small>Note</small><?= esc($p['note']) ?></div><?php endif ?>
  </div>
</section>
<section class="card" style="margin-bottom:14px">
  <div class="pv-wrap"><table class="pv-t"><thead><tr><th>#</th><th>Item</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">GST</th><th class="r">Amount</th></tr></thead><tbody>
  <?php foreach ($lines as $i => $l): $tags = array_values(array_filter($assets, static fn ($a) => (int) $a['item_id'] === (int) $l['item_id'])); ?>
    <tr><td><?= $i + 1 ?></td><td><b><?= esc($l['name']) ?></b> <span class="iv-small iv-muted"><?= $l['type'] === 'asset' ? 'Asset' : 'Consumable' ?></span>
      <?php if ($l['expiry']): ?><div class="iv-small">Expires <?= date('d M Y', strtotime($l['expiry'])) ?></div><?php endif ?>
      <?php if ($l['note']): ?><div class="iv-small iv-muted"><?= esc($l['note']) ?></div><?php endif ?>
      <?php if ($tags && $i === array_search($l['item_id'], array_column($lines, 'item_id'))): ?><div class="pv-tags"><?php foreach ($tags as $a): ?><a class="iv-tag" href="<?= esc($base . '/inv/assets?a=' . $a['id'], 'attr') ?>" title="<?= esc($status[$a['status']] . ($a['serial_no'] ? ' · S/N ' . $a['serial_no'] : ''), 'attr') ?>"><?= esc($a['tag']) ?></a><?php endforeach ?></div><?php endif ?></td>
      <td class="r"><?= $q($l['qty']) ?> <?= esc($l['unit']) ?></td><td class="r"><?= $m($l['rate']) ?></td><td class="r"><?= $q($l['gst']) ?>%</td><td class="r"><?= $m($l['amount'] * (1 + $l['gst'] / 100)) ?></td></tr>
  <?php endforeach ?>
  </tbody><tfoot>
    <tr><td colspan="5" class="r">Subtotal</td><td class="r"><?= $m($p['subtotal']) ?></td></tr>
    <tr><td colspan="5" class="r">GST</td><td class="r"><?= $m($p['tax']) ?></td></tr>
    <?php if ($p['discount'] > 0): ?><tr><td colspan="5" class="r">Discount</td><td class="r">− <?= $m($p['discount']) ?></td></tr><?php endif ?>
    <?php if ($p['other'] > 0): ?><tr><td colspan="5" class="r">Other charges</td><td class="r"><?= $m($p['other']) ?></td></tr><?php endif ?>
    <tr><td colspan="5" class="r"><b>Total</b></td><td class="r"><b><?= $m($p['total']) ?></b></td></tr>
  </tfoot></table></div>
</section>
<section class="card pv-bill">
  <div class="card-head"><h2>Bill</h2></div>
  <?php if ($p['bill_path']): ?>
    <?php if (str_starts_with((string) $p['bill_mime'], 'image/')): ?><a href="<?= esc($base . '/inv/purchases/' . $p['id'] . '/bill', 'attr') ?>" target="_blank" rel="noopener"><img src="<?= esc($base . '/inv/purchases/' . $p['id'] . '/bill', 'attr') ?>" alt="Bill <?= esc($p['bill_no'] ?? '', 'attr') ?>"></a>
    <?php else: ?><a class="btn btn-ghost" href="<?= esc($base . '/inv/purchases/' . $p['id'] . '/bill', 'attr') ?>" target="_blank" rel="noopener">📄 Open <?= esc($p['bill_name']) ?></a><?php endif ?>
  <?php else: ?><p class="iv-muted">No bill file was uploaded.</p><?php endif ?>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var b = document.getElementById('pCancel'); if (!b) return;
  b.onclick = function () {
    INV.ask('Cancel purchase <?= esc($p['purchase_no'], 'js') ?>?', [{ name: 'reason', label: 'Reason', ph: 'e.g. Entered twice, goods returned to vendor' }, { type: 'html', html: '<p class="iv-small iv-muted">The consumables are taken out of the store and the asset tags are removed. Only possible while nothing from this purchase has been issued.</p>' }], 'Cancel purchase', true)
      .then(function (v) { if (v) ewtPost(<?= $J($base . '/inv/purchases/' . $p['id'] . '/cancel') ?>, v).then(function (j) { if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); setTimeout(function () { location.reload(); }, 600); }); });
  };
})();
</script>
<?= $this->endSection() ?>
