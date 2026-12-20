<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<section class="page-head">
  <div><h1>Purchases</h1><p>Goods bought, with the vendor’s bill. Saving a purchase puts consumables into the chosen store and makes a tag for every asset.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/inv/purchases/new', 'attr') ?>"><?= ic('plus') ?>New purchase</a></div>
</section>
<div class="iv-tiles">
  <div class="iv-tile"><small>Purchases this year (<?= $fy ?>-<?= substr((string) ($fy + 1), 2) ?>)</small><b><?= (int) $sum['n'] ?></b></div>
  <div class="iv-tile"><small>Spent this year</small><b>₹<?= number_format((float) $sum['t'], 0) ?></b></div>
  <div class="iv-tile<?= $sum['unpaid'] > 0 ? ' warn' : '' ?>"><small>Not fully paid</small><b>₹<?= number_format((float) $sum['unpaid'], 0) ?></b></div>
</div>
<section class="card blue" style="--ewt-dt-min:880px">
  <div class="iv-f" id="pF">
    <div class="field"><select id="fV" aria-label="Vendor"><option value="">All vendors</option><?php foreach ($vendors as $v): ?><option value="<?= (int) $v['id'] ?>"><?= esc($v['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fP" aria-label="Payment"><option value="">Any payment</option><option>Paid</option><option>Unpaid</option><option>Part paid</option></select></div>
    <div class="field" style="min-width:130px"><input type="date" id="fFrom" aria-label="From"></div>
    <div class="field" style="min-width:130px"><input type="date" id="fTo" aria-label="To"></div>
  </div>
  <div id="pTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, BASE = <?= $J($base . '/inv/purchases') ?>;
  var dt = new U.DataTable('#pTable', { title: 'Purchases', filename: 'purchases', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#pF'), searchPlaceholder: 'Search purchase no., bill no., vendor…',
    server: { url: BASE + '/list', params: function () { return { vendor: $('#fV').value, pay: $('#fP').value, from: $('#fFrom').value, to: $('#fTo').value }; } },
    onRowClick: function (r) { location.href = BASE + '/' + r.id; },
    columns: [
      { key: 'bill_date', label: 'Date', render: function (r) { return INV.date(r.bill_date); } },
      { key: 'purchase_no', label: 'Purchase', primary: true, render: function (r) { return '<a href="' + BASE + '/' + r.id + '"><b>' + esc(r.purchase_no) + '</b></a>' + (r.cancelled_at ? ' <span class="pill red">Cancelled</span>' : '') + (r.bill_no ? '<div class="iv-small iv-muted">Bill ' + esc(r.bill_no) + '</div>' : ''); } },
      { key: 'vendor', label: 'Vendor', render: function (r) { return esc(r.vendor || '—'); } },
      { key: 'item_lines', label: 'Items', sortable: false, render: function (r) { return '<span class="iv-small">' + esc(r.item_lines || '') + '</span>'; } },
      { key: 'total', label: 'Total', render: function (r) { return '<b' + (r.cancelled_at ? ' style="text-decoration:line-through"' : '') + '>' + INV.money(r.total) + '</b><div class="iv-small ' + (r.pay_status === 'Paid' ? 'iv-muted' : '') + '" style="' + (r.pay_status === 'Paid' ? '' : 'color:var(--c-red)') + '">' + esc(r.pay_status) + '</div>'; } },
      { key: 'bill', label: 'Bill', sortable: false, render: function (r) { return r.bill_path ? '<a href="' + BASE + '/' + r.id + '/bill" target="_blank" rel="noopener">📎 View</a>' : '<span class="iv-muted iv-small">No file</span>'; } }
    ] });
  ['#fV', '#fP', '#fFrom', '#fTo'].forEach(function (s) { $(s).onchange = function () { dt.reload(); }; });
})();
</script>
<?= $this->endSection() ?>
