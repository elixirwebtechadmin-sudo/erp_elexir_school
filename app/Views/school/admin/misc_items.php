<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<section class="page-head">
  <div><h1>Add item · <?= esc($books[$book]) ?></h1><p>Things the school buys and sells – books, uniform, stationery, ID cards… Each register keeps its own items, stock and reports.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/misc/opening?book=' . $book, 'attr') ?>">Add opening stock</a><button type="button" class="btn btn-brand" id="bNew"><?= ic('plus') ?>Add item</button></div>
</section>
<?= view('school/admin/_misc_tabs', ['books' => $books, 'book' => $book]) ?>
<section class="card blue" style="--ewt-dt-min:860px">
  <div class="iv-f" id="mF"><div class="field"><select id="fCat" aria-label="Category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option><?= esc($c) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fSt" aria-label="Show"><option value="">All items</option><option value="low">Low stock</option><option value="off">Switched off</option></select></div></div>
  <div id="mTable"></div>
</section>
<datalist id="catList"><?php foreach (array_unique(array_merge($cats, ['Books', 'Notebooks', 'Uniform', 'Stationery', 'Shoes', 'ID Card', 'Diary', 'Sports'])) as $c): ?><option value="<?= esc($c, 'attr') ?>"><?php endforeach ?></datalist>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, BOOK = <?= $J($book) ?>, BASE = <?= $J($base . '/misc/') ?>;
  var low = function (i) { return +i.min_stock > 0 && +i.stock <= +i.min_stock; };
  var dt = new U.DataTable('#mTable', { title: <?= $J('Items · ' . $books[$book]) ?>, filename: 'misc-items-' + BOOK, pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#mF'), data: <?= $J($items) ?>, searchPlaceholder: 'Search item, code…',
    columns: [
      { key: 'name', label: 'Item', primary: true, render: function (i) { return '<b>' + esc(i.name) + '</b>' + (+i.active ? '' : ' <span class="pill red">Off</span>') + '<div class="iv-small iv-muted">' + esc([i.category, i.code, i.hsn ? 'HSN ' + i.hsn : ''].filter(Boolean).join(' · ') || '—') + '</div>'; } },
      { key: 'stock', label: 'Stock', render: function (i) { return '<b' + (low(i) ? ' style="color:var(--c-red)"' : '') + '>' + INV.qty(i.stock) + '</b> ' + esc(i.unit) + (low(i) ? ' <span class="pill red">Low</span>' : ''); } },
      { key: 'purchase_rate', label: 'Purchase rate', render: function (i) { return INV.money(i.purchase_rate) + '<div class="iv-small iv-muted">avg cost ' + INV.money(i.avg_cost) + '</div>'; } },
      { key: 'sale_rate', label: 'Sale rate', render: function (i) { var m = +i.sale_rate - +i.avg_cost; return '<b>' + INV.money(i.sale_rate) + '</b>' + (+i.gst ? ' <span class="iv-small">+' + INV.qty(i.gst) + '% GST</span>' : '') + (+i.avg_cost ? '<div class="iv-small" style="color:' + (m >= 0 ? 'var(--c-green)' : 'var(--c-red)') + '">margin ' + INV.money(m) + '</div>' : ''); } },
      { key: 'value', label: 'Stock value', sortable: false, render: function (i) { return INV.money(i.stock * i.avg_cost); } },
      { key: 'x', label: '', sortable: false, render: function () { return '<span class="iv-acts"><button type="button" class="btn btn-ghost" data-action="edit">Edit</button><button type="button" class="btn btn-ghost" data-action="hist">History</button><button type="button" class="btn btn-ghost" data-action="del" style="color:var(--c-red)">Delete</button></span>'; } }
    ] });
  function filt() { var c = $('#fCat').value, s = $('#fSt').value; dt.setFilter(function (i) { return (!c || i.category === c) && (!s || (s === 'low' ? low(i) : !+i.active)); }); }
  $('#fCat').onchange = filt; $('#fSt').onchange = filt;
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 400); }
  function edit(i) {
    INV.ask(i ? 'Edit ' + i.name : 'Add item · <?= esc($books[$book], 'js') ?>', [
      { name: 'name', label: 'Item name', value: i ? i.name : '', ph: 'e.g. Class 5 book set, School tie, Notebook 200 pg' },
      { name: 'category', label: 'Category', value: i ? i.category : '', full: false },
      { name: 'unit', label: 'Unit', value: i ? i.unit : 'pcs', full: false, help: 'pcs, set, pair, dozen…' },
      { name: 'code', label: 'Item code (optional)', value: i ? i.code : '', full: false },
      { name: 'hsn', label: 'HSN (optional)', value: i ? i.hsn : '', full: false },
      { name: 'purchase_rate', label: 'Purchase rate (₹)', type: 'number', step: '0.01', min: 0, value: i ? i.purchase_rate : '', full: false },
      { name: 'sale_rate', label: 'Sale rate (₹)', type: 'number', step: '0.01', min: 0, value: i ? i.sale_rate : '', full: false },
      { name: 'gst', label: 'GST on sale', type: 'select', full: false, options: [0, 5, 12, 18, 28].map(function (g) { return '<option value="' + g + '"' + (i && +i.gst === g ? ' selected' : '') + '>' + (g ? g + '%' : 'No GST') + '</option>'; }).join('') },
      { name: 'min_stock', label: 'Low-stock alert at', type: 'number', step: '0.01', min: 0, value: i ? i.min_stock : '', full: false },
      { name: 'active', label: 'Status', type: 'select', options: '<option value="1">In use</option><option value="0"' + (i && !+i.active ? ' selected' : '') + '>Switched off</option>' }
    ]).then(function (v) { if (v) ewtPost(BASE + 'items', Object.assign(v, { id: i ? i.id : '', book: BOOK })).then(done); });
    var c = document.getElementById('ivf_category'); if (c) c.setAttribute('list', 'catList');
  }
  $('#bNew').onclick = function () { edit(null); };
  var K = { opening: 'Opening stock', purchase: 'Purchase', sale: 'Sale', sale_cancel: 'Sale cancelled', purchase_cancel: 'Purchase cancelled', opening_cancel: 'Opening cancelled' };
  dt.on('action', function (e) {
    var i = e.row;
    if (e.action === 'edit') return edit(i);
    if (e.action === 'del') return U.confirm({ title: 'Delete “' + i.name + '”?', text: 'Only possible if it has no stock entries.', danger: true, confirmText: 'Delete' }).then(function (ok) { if (ok) ewtPost(BASE + 'items/' + i.id + '/delete', { book: BOOK }).then(done); });
    fetch(BASE + 'items/' + i.id + '/history?book=' + BOOK, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      INV.drawer(i.name, INV.qty(i.stock) + ' ' + esc(i.unit) + ' in stock · avg cost ' + INV.money(i.avg_cost), '<ul class="iv-tl">' + (j.rows.map(function (m) {
        return '<li><b>' + (+m.qty > 0 ? '+' : '') + INV.qty(m.qty) + ' ' + esc(i.unit) + ' · ' + (K[m.kind] || m.kind) + '</b><small>' + esc([m.ref_no, m.party].filter(Boolean).join(' · ')) + ' · at ' + INV.money(m.rate) + ' · ' + INV.qty(m.balance) + ' left</small><small>' + INV.date(m.move_date) + ' · by ' + esc(m.by_name || '') + '</small></li>';
      }).join('') || '<li>No entries yet.</li>') + '</ul>');
    });
  });
})();
</script>
<?= $this->endSection() ?>
