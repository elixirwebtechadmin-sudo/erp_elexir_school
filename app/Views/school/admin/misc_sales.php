<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<section class="page-head">
  <div><h1>Sales report · <?= esc($books[$book]) ?></h1><p>Every sale with buyer, items, amount, payment and dues. Click a row to open the receipt.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/misc/sale?book=' . $book, 'attr') ?>"><?= ic('plus') ?>New sale</a></div>
</section>
<?= view('school/admin/_misc_tabs', ['books' => $books, 'book' => $book]) ?>
<div class="iv-tiles" id="sTiles"></div>
<section class="card blue" style="--ewt-dt-min:900px">
  <div class="iv-f" id="sF">
    <div class="field" style="min-width:130px"><input type="date" id="fFrom" aria-label="From" value="<?= date('Y-m-01') ?>"></div>
    <div class="field" style="min-width:130px"><input type="date" id="fTo" aria-label="To" value="<?= date('Y-m-d') ?>"></div>
    <div class="field"><select id="fB" aria-label="Buyer"><option value="">All buyers</option><option value="student">Students</option><option value="staff">Staff</option><option value="other">Others</option></select></div>
    <div class="field"><select id="fM" aria-label="Mode"><option value="">All modes</option><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fS" aria-label="Status"><option value="">All sales</option><option value="due">With dues</option><option value="cancelled">Cancelled</option></select></div>
    <div class="field"><select id="fI" aria-label="Item"><option value="">All items</option><?php foreach ($items as $i): ?><option value="<?= $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="sTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, BOOK = <?= $J($book) ?>, BASE = <?= $J($base . '/misc/') ?>;
  var P = function () { return { book: BOOK, from: $('#fFrom').value, to: $('#fTo').value, buyer: $('#fB').value, mode: $('#fM').value, status: $('#fS').value, item: $('#fI').value }; };
  var dt = new U.DataTable('#sTable', { title: <?= $J('Sales · ' . $books[$book]) ?>, filename: 'sales-' + BOOK, pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#sF'), searchPlaceholder: 'Search receipt, buyer, class, phone…',
    server: { url: BASE + 'sales/list', params: P }, onRowClick: function (r) { location.href = BASE + 'sale/' + r.id + '?book=' + BOOK; },
    columns: [
      { key: 'sale_date', label: 'Date', render: function (r) { return INV.date(r.sale_date); } },
      { key: 'sale_no', label: 'Receipt', primary: true, render: function (r) { return '<b>' + esc(r.sale_no) + '</b>' + (r.cancelled_at ? ' <span class="pill red">Cancelled</span>' : ''); } },
      { key: 'buyer_name', label: 'Buyer', render: function (r) { return '<b>' + esc(r.buyer_name) + '</b> <span class="iv-small iv-muted">' + ({ student: 'Student', staff: 'Staff', other: '' })[r.buyer_type] + '</span><div class="iv-small iv-muted">' + esc(r.buyer_info || r.buyer_phone || '') + '</div>'; } },
      { key: 'item_lines', label: 'Items', sortable: false, render: function (r) { return '<span class="iv-small">' + esc(r.item_lines || '') + '</span>'; } },
      { key: 'total', label: 'Total', render: function (r) { var due = r.cancelled_at ? 0 : r.total - r.paid; return '<b' + (r.cancelled_at ? ' style="text-decoration:line-through"' : '') + '>' + INV.money(r.total) + '</b><div class="iv-small ' + (due > 0 ? '' : 'iv-muted') + '" style="' + (due > 0 ? 'color:var(--c-red)' : '') + '">' + (due > 0 ? INV.money(due) + ' due' : esc(r.pay_mode || '')) + '</div>'; } }
    ] });
  function summary() {
    var q = P(); fetch(BASE + 'sales/summary?' + Object.keys(q).map(function (k) { return k + '=' + encodeURIComponent(q[k]); }).join('&'), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      var s = j.sum;
      $('#sTiles').innerHTML = '<div class="iv-tile"><small>Sales</small><b>' + s.n + '</b></div><div class="iv-tile"><small>Sales value</small><b>' + INV.money(s.total) + '</b></div><div class="iv-tile"><small>Received</small><b>' + INV.money(s.paid) + '</b></div>' +
        '<div class="iv-tile' + (+s.due > 0 ? ' warn' : '') + '"><small>Due</small><b>' + INV.money(s.due) + '</b></div><div class="iv-tile"><small>Profit (on cost)</small><b style="color:' + (+s.profit >= 0 ? 'var(--c-green)' : 'var(--c-red)') + '">' + INV.money(s.profit) + '</b></div>' +
        j.modes.map(function (m) { return '<div class="iv-tile"><small>' + esc(m.pay_mode || '—') + '</small><b>' + INV.money(m.amt) + '</b></div>'; }).join('');
    });
  }
  ['#fFrom', '#fTo', '#fB', '#fM', '#fS', '#fI'].forEach(function (s) { $(s).onchange = function () { dt.reload(); summary(); }; });
  summary();
})();
</script>
<?= $this->endSection() ?>
