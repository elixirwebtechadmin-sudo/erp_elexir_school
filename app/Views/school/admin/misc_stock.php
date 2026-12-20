<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $cats = array_values(array_unique(array_filter(array_column($rows, 'category')))); sort($cats); ?>
<section class="page-head">
  <div><h1>Stock report · <?= esc($books[$book]) ?></h1><p>For the dates you choose: opening stock, received (opening entries and purchases), sold, other changes and closing stock, with value at average cost and at sale price.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/misc/purchase?book=' . $book, 'attr') ?>">Purchase</a><a class="btn btn-brand" href="<?= esc($base . '/misc/sale?book=' . $book, 'attr') ?>">Sale</a></div>
</section>
<?= view('school/admin/_misc_tabs', ['books' => $books, 'book' => $book]) ?>
<form class="iv-f" style="margin-bottom:14px" method="get"><input type="hidden" name="book" value="<?= esc($book, 'attr') ?>">
  <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="<?= esc($from, 'attr') ?>"></div>
  <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="<?= esc($to, 'attr') ?>"></div>
  <div class="field" style="align-self:end"><button class="btn btn-brand">Show</button></div>
</form>
<div class="iv-tiles" id="tTiles"></div>
<section class="card blue" style="--ewt-dt-min:960px">
  <div class="iv-f" id="sF"><div class="field"><select id="fCat" aria-label="Category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option><?= esc($c) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fSt" aria-label="Show"><option value="">All items</option><option value="low">Low stock</option><option value="zero">Out of stock</option><option value="moved">Moved in these dates</option></select></div></div>
  <div id="sTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, ROWS = <?= $J($rows) ?>;
  var low = function (r) { return +r.min_stock > 0 && +r.close_qty <= +r.min_stock; };
  var v = ROWS.reduce(function (t, r) { t.cost += r.close_qty * r.avg_cost; t.sale += r.close_qty * r.sale_rate; t.sold += +r.sold_qty; t.in += +r.in_qty; return t; }, { cost: 0, sale: 0, sold: 0, 'in': 0 });
  $('#tTiles').innerHTML = '<div class="iv-tile"><small>Items</small><b>' + ROWS.length + '</b></div><div class="iv-tile"><small>Closing value (cost)</small><b>' + INV.money(v.cost) + '</b></div><div class="iv-tile"><small>Closing value (sale price)</small><b>' + INV.money(v.sale) + '</b></div>' +
    '<div class="iv-tile' + (ROWS.filter(low).length ? ' warn' : '') + '"><small>Low stock</small><b>' + ROWS.filter(low).length + '</b></div>';
  var u = function (r, q) { return INV.qty(q) + ' <span class="iv-small iv-muted">' + esc(r.unit) + '</span>'; };
  var dt = new U.DataTable('#sTable', { title: <?= $J('Stock report · ' . $books[$book] . ' · ' . date('d M Y', strtotime($from)) . ' – ' . date('d M Y', strtotime($to))) ?>, filename: 'stock-report-<?= $book ?>', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#sF'), data: ROWS, searchPlaceholder: 'Search item…',
    columns: [
      { key: 'name', label: 'Item', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b>' + (+r.active ? '' : ' <span class="pill red">Off</span>') + '<div class="iv-small iv-muted">' + esc(r.category || '—') + '</div>'; } },
      { key: 'open_qty', label: 'Opening', render: function (r) { return u(r, r.open_qty); } },
      { key: 'in_qty', label: 'Received', render: function (r) { return +r.in_qty ? '<span style="color:var(--c-green)">+' + INV.qty(r.in_qty) + '</span>' : '0'; } },
      { key: 'sold_qty', label: 'Sold', render: function (r) { return +r.sold_qty ? '<span style="color:var(--c-red)">−' + INV.qty(r.sold_qty) + '</span>' : '0'; } },
      { key: 'other_qty', label: 'Returns / cancelled', render: function (r) { return +r.other_qty ? (r.other_qty > 0 ? '+' : '') + INV.qty(r.other_qty) : '0'; } },
      { key: 'close_qty', label: 'Closing', render: function (r) { return '<b' + (low(r) ? ' style="color:var(--c-red)"' : '') + '>' + u(r, r.close_qty) + '</b>' + (low(r) ? ' <span class="pill red">Low</span>' : ''); } },
      { key: 'avg_cost', label: 'Avg cost', render: function (r) { return INV.money(r.avg_cost); } },
      { key: 'val', label: 'Value (cost)', sortable: false, render: function (r) { return INV.money(r.close_qty * r.avg_cost); } },
      { key: 'sval', label: 'Value (sale)', sortable: false, hideOnMobile: true, render: function (r) { return INV.money(r.close_qty * r.sale_rate); } }
    ] });
  function filt() { var c = $('#fCat').value, s = $('#fSt').value; dt.setFilter(function (r) { return (!c || r.category === c) && (!s || (s === 'low' ? low(r) : s === 'zero' ? +r.close_qty <= 0 : (+r.in_qty || +r.sold_qty || +r.other_qty))); }); }
  $('#fCat').onchange = filt; $('#fSt').onchange = filt;
})();
</script>
<?= $this->endSection() ?>
