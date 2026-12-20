<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$net = array_sum(array_map(static fn ($r) => $r['gross'] - $r['disc'], $rows)); $cost = array_sum(array_column($rows, 'cost')); $profit = $net - $cost; ?>
<section class="page-head">
  <div><h1>Profit / loss · <?= esc($books[$book]) ?></h1><p>Sales (without GST, after discount) minus the cost of what was sold (average purchase cost). Purchases still in stock are not a loss – they are shown as stock value.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-ghost" onclick="window.print()">Print</button></div>
</section>
<?= view('school/admin/_misc_tabs', ['books' => $books, 'book' => $book]) ?>
<form class="iv-f" style="margin-bottom:14px" method="get"><input type="hidden" name="book" value="<?= esc($book, 'attr') ?>">
  <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= esc($from, 'attr') ?>"></div>
  <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= esc($to, 'attr') ?>"></div>
  <div class="field" style="align-self:end"><button class="btn btn-brand">Show</button></div>
</form>
<div class="iv-tiles">
  <div class="iv-tile"><small>Net sales</small><b>₹<?= number_format($net, 2) ?></b></div>
  <div class="iv-tile"><small>Cost of goods sold</small><b>₹<?= number_format($cost, 2) ?></b></div>
  <div class="iv-tile"><small><?= $profit >= 0 ? 'Profit' : 'Loss' ?></small><b style="color:<?= $profit >= 0 ? 'var(--c-green)' : 'var(--c-red)' ?>">₹<?= number_format(abs($profit), 2) ?></b></div>
  <div class="iv-tile"><small>Margin</small><b><?= $net > 0 ? number_format($profit / $net * 100, 1) . '%' : '—' ?></b></div>
  <div class="iv-tile"><small>Purchased in these dates</small><b>₹<?= number_format($bought, 2) ?></b></div>
  <div class="iv-tile"><small>Stock value now (cost)</small><b>₹<?= number_format($stockValue, 2) ?></b></div>
</div>
<section class="card blue" style="--ewt-dt-min:820px"><div id="pTable"></div></section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc;
  var rows = <?= $J($rows) ?>.map(function (r) { r.net = r.gross - r.disc; r.profit = r.net - r.cost; r.margin = r.net > 0 ? r.profit / r.net * 100 : 0; return r; });
  new U.DataTable('#pTable', { title: <?= $J('Profit / loss · ' . $books[$book] . ' · ' . date('d M Y', strtotime($from)) . ' – ' . date('d M Y', strtotime($to))) ?>, filename: 'profit-loss-<?= $book ?>', pageSize: 50, data: rows, searchPlaceholder: 'Search item…', emptyText: 'No sales in these dates.',
    sort: { key: 'profit', dir: 'desc' },
    columns: [
      { key: 'name', label: 'Item', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(r.category || '') + '</div>'; } },
      { key: 'qty', label: 'Sold', render: function (r) { return INV.qty(r.qty) + ' <span class="iv-small iv-muted">' + esc(r.unit) + '</span>'; } },
      { key: 'net', label: 'Net sales', render: function (r) { return INV.money(r.net) + (+r.disc ? '<div class="iv-small iv-muted">after ' + INV.money(r.disc) + ' discount</div>' : ''); } },
      { key: 'cost', label: 'Cost', render: function (r) { return INV.money(r.cost); } },
      { key: 'profit', label: 'Profit / loss', render: function (r) { return '<b style="color:' + (r.profit >= 0 ? 'var(--c-green)' : 'var(--c-red)') + '">' + (r.profit < 0 ? '−' : '') + INV.money(Math.abs(r.profit)) + '</b>'; } },
      { key: 'margin', label: 'Margin', render: function (r) { return r.net > 0 ? r.margin.toFixed(1) + '%' : '—'; } }
    ] });
})();
</script>
<?= $this->endSection() ?>
