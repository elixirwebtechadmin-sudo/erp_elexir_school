<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<section class="page-head">
  <div><h1>Items</h1><p>Everything the school keeps. <b>Consumable</b>: used up (chalk, markers, paper, cleaning liquid) – counted by quantity in each store. <b>Asset</b>: durable and tracked one by one with a tag (projector, chair, laptop).</p></div>
  <div class="page-actions"><button type="button" class="btn btn-brand" id="bNew"><?= ic('plus') ?>Add item</button></div>
</section>
<section class="card blue" style="--ewt-dt-min:860px">
  <div class="iv-f" id="itF">
    <div class="field"><select id="fType" aria-label="Type"><option value="">Consumables &amp; assets</option><option value="consumable">Consumables</option><option value="asset">Assets</option></select></div>
    <div class="field"><select id="fCat" aria-label="Category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option><?= esc($c) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fSt" aria-label="Status"><option value="">All</option><option value="low">Low stock</option><option value="off">Switched off</option></select></div>
  </div>
  <div id="itTable"></div>
</section>
<datalist id="catList"><?php foreach ($cats as $c): ?><option value="<?= esc($c, 'attr') ?>"><?php endforeach ?><?php foreach (['Stationery', 'Cleaning', 'Lab', 'Sports', 'Furniture', 'Electronics', 'IT', 'Electrical', 'Kitchen', 'Medical', 'Library'] as $c): ?><option value="<?= $c ?>"><?php endforeach ?></datalist>
<datalist id="unitList"><?php foreach ($units as $u): ?><option value="<?= esc($u, 'attr') ?>"><?php endforeach ?></datalist>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); };
  var ITEMS = <?= $J($items) ?>, VENDORS = <?= $J($vendors) ?>, BASE = <?= $J($base . '/inv/') ?>;
  var low = function (i) { return i.type === 'consumable' && +i.min_stock > 0 && +i.stock <= +i.min_stock; };
  var dt = new U.DataTable('#itTable', { title: 'Items', filename: 'inventory-items', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#itF'), data: ITEMS, searchPlaceholder: 'Search item or category…',
    columns: [
      { key: 'name', label: 'Item', primary: true, render: function (i) { return '<b>' + esc(i.name) + '</b>' + (+i.active ? '' : ' <span class="pill red">Off</span>') + '<div class="iv-small iv-muted">' + esc(i.category || '—') + (i.tag_prefix ? ' · tags ' + esc(i.tag_prefix) : '') + '</div>'; } },
      { key: 'type', label: 'Type', render: function (i) { return i.type === 'asset' ? '<span class="pill purple">Asset</span>' : '<span class="pill blue">Consumable</span>' + (+i.track_expiry ? '<div class="iv-small iv-muted">tracks expiry</div>' : ''); } },
      { key: 'stock', label: 'In store', render: function (i) { return i.type === 'asset' ? '<b>' + i.a_store + '</b> <span class="iv-muted iv-small">units</span>' : '<b' + (low(i) ? ' style="color:var(--c-red)"' : '') + '>' + INV.qty(i.stock) + '</b> <span class="iv-muted iv-small">' + esc(i.unit) + '</span>' + (low(i) ? '<div class="iv-small" style="color:var(--c-red)">Low (min ' + INV.qty(i.min_stock) + ')</div>' : ''); } },
      { key: 'use', label: 'In use / issued', sortable: false, render: function (i) { return i.type === 'asset' ? i.a_use + (+i.a_maint ? ' · <span class="iv-small">' + i.a_maint + ' in repair</span>' : '') + (+i.a_gone ? '<div class="iv-small iv-muted">' + i.a_gone + ' scrapped / disposed</div>' : '') : INV.qty(i.c_out) + ' ' + esc(i.unit) + '<div class="iv-small iv-muted">' + INV.qty(i.c_used) + ' consumed</div>'; } },
      { key: 'last_rate', label: 'Last price', render: function (i) { return +i.last_rate ? INV.money(i.last_rate) + '<div class="iv-small iv-muted">per ' + esc(i.unit) + '</div>' : '<span class="iv-muted">—</span>'; } },
      { key: 'vendor', label: 'Restock from', sortable: false, hideOnMobile: true, render: function (i) { var v = VENDORS.filter(function (x) { return +x.id === +i.vendor_id; })[0]; return (v ? esc(v.name) + (v.phone ? '<div class="iv-small iv-muted">' + esc(v.phone) + '</div>' : '') : '') + (i.restock_note ? '<div class="iv-small iv-muted">' + esc(i.restock_note) + '</div>' : '') || '<span class="iv-muted">—</span>'; } },
      { key: 'x', label: '', sortable: false, render: function () { return '<span class="iv-acts"><button type="button" class="btn btn-ghost" data-action="edit">Edit</button><button type="button" class="btn btn-ghost" data-action="del" style="color:var(--c-red)">Delete</button></span>'; } }
    ] });
  function filt() { var t = $('#fType').value, c = $('#fCat').value, s = $('#fSt').value; dt.setFilter(function (i) { return (!t || i.type === t) && (!c || i.category === c) && (!s || (s === 'low' ? low(i) : !+i.active)); }); }
  ['#fType', '#fCat', '#fSt'].forEach(function (s) { $(s).onchange = filt; });
  function edit(i) {
    INV.ask(i ? 'Edit ' + i.name : 'Add item', [
      { type: 'html', html: '<div class="iv-seg" role="radiogroup" aria-label="Type"><label><input type="radio" name="type" value="consumable"' + (!i || i.type === 'consumable' ? ' checked' : '') + '>Consumable</label><label><input type="radio" name="type" value="asset"' + (i && i.type === 'asset' ? ' checked' : '') + '>Asset (tracked one by one)</label></div>' },
      { name: 'name', label: 'Item name', value: i ? i.name : '', ph: 'e.g. White chalk box, Projector Epson X41', full: false },
      { name: 'category', label: 'Category', value: i ? i.category : '', ph: 'Stationery, Furniture, IT…', full: false },
      { name: 'unit', label: 'Unit (consumables)', value: i ? i.unit : 'pcs', full: false, help: 'box, packet, ream, litre…' },
      { name: 'tag_prefix', label: 'Tag prefix (assets)', value: i ? i.tag_prefix : '', ph: 'PRJ → SPS/PRJ/0001', full: false },
      { name: 'min_stock', label: 'Low-stock alert at (consumables)', type: 'number', step: '0.01', min: 0, value: i ? i.min_stock : '', full: false },
      { name: 'reorder_qty', label: 'Usual reorder quantity', type: 'number', step: '0.01', min: 0, value: i ? i.reorder_qty : '', full: false },
      { type: 'html', html: '<label class="iv-chk"><input type="checkbox" name="track_expiry" value="1"' + (i && +i.track_expiry ? ' checked' : '') + '> Track expiry date (medicines, lab chemicals, food) – asked on each purchase; earliest expiry is issued first</label>' },
      { name: 'vendor_id', label: 'Restock from (vendor)', type: 'select', full: false, options: INV.opts(VENDORS, i ? i.vendor_id : '', function (v) { return v.name + (v.phone ? ' · ' + v.phone : ''); }, '—') },
      { name: 'restock_note', label: 'Restock contact / note', value: i ? i.restock_note : '', ph: 'e.g. Call Ramesh 98xxxxxx, order by Friday', full: false },
      { name: 'description', label: 'Description (optional)', value: i ? i.description : '' },
      { name: 'active', label: 'Status', type: 'select', options: '<option value="1">In use</option><option value="0"' + (i && !+i.active ? ' selected' : '') + '>Switched off</option>' }
    ]).then(function (v) { if (v) ewtPost(BASE + 'items', Object.assign({ track_expiry: '' }, v, { id: i ? i.id : '' })).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 400); }); });
    var c = document.getElementById('ivf_category'); if (c) c.setAttribute('list', 'catList');
    var u = document.getElementById('ivf_unit'); if (u) u.setAttribute('list', 'unitList');
  }
  $('#bNew').onclick = function () { edit(null); };
  dt.on('action', function (e) {
    if (e.action === 'edit') return edit(e.row);
    U.confirm({ title: 'Delete “' + e.row.name + '”?', text: 'Only possible if it was never bought, issued or stocked.', danger: true, confirmText: 'Delete' })
      .then(function (ok) { if (ok) ewtPost(BASE + 'items/' + e.row.id + '/delete', {}).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 400); }); });
  });
  if (location.search.indexOf('new=1') > -1) edit(null);
})();
</script>
<?= $this->endSection() ?>
