<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.sk-by{display:flex;flex-wrap:wrap;gap:4px;margin-top:3px}.sk-by span{font-size:11.5px;border:1px solid var(--line);border-radius:99px;padding:1px 8px;white-space:nowrap}
.sk-by span.tmp{border-style:dashed}
.sk-vendor{border:1px solid var(--line);border-radius:14px;padding:12px;display:grid;gap:8px;background:var(--surface)}
.sk-vendor ul{margin:0;padding-left:18px;font-size:13px}
.sk-two{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr));gap:14px;margin-bottom:14px}
</style>
<section class="page-head">
  <div><h1>Consumable stock</h1><p>How much is in each store, what is with staff, what was used up, its value at the last purchase price, and whom to call to restock.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/inv/purchases/new', 'attr') ?>"><?= ic('plus') ?>Purchase</a><a class="btn btn-brand" href="<?= esc($base . '/inv/issue', 'attr') ?>">Issue items</a></div>
</section>
<?php if (! $stores): ?><div class="iv-empty" style="margin-bottom:14px">No store room yet. <a href="<?= esc($base . '/inv/locations', 'attr') ?>">Set up your stores</a> first.</div><?php endif ?>
<div class="iv-tiles" id="skTiles"></div>
<div class="sk-two" id="skAlerts"></div>
<section class="card blue" style="--ewt-dt-min:940px">
  <div class="iv-f" id="skF">
    <div class="field"><select id="fStore" aria-label="Store"><option value="">All stores</option><?php foreach ($stores as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?><?= $s['kind'] === 'temporary' ? ' (temporary)' : '' ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fCat" aria-label="Category"><option value="">All categories</option></select></div>
    <div class="field"><select id="fSt" aria-label="Show"><option value="">All items</option><option value="low">Low stock</option><option value="exp">Expiring / expired</option><option value="out">Out of stock</option></select></div>
  </div>
  <div id="skTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); };
  var ROWS = <?= $J($rows) ?>, STORES = <?= $J($stores) ?>, EXP = <?= $J($expiring) ?>, BASE = <?= $J($base . '/inv/') ?>, SCHOOL = <?= $J($school_name) ?>;
  var today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  var storeName = function (id) { var s = STORES.filter(function (x) { return +x.id === +id; })[0]; return s ? s.label : 'Store'; };
  var inStore = function (r) { var f = $('#fStore').value; return f ? (+r.by[f] || 0) : +r.stock; };
  var low = function (r) { return +r.min_stock > 0 && +r.stock <= +r.min_stock; };
  var expOf = function (r) { return EXP.filter(function (b) { return +b.item_id === +r.id; }); };
  var tel = function (p) { return String(p || '').replace(/[^\d+]/g, ''); }, wa = function (p) { var d = tel(p).replace(/^\+/, ''); return d.length === 10 ? '91' + d : d; };

  // tiles
  var value = ROWS.reduce(function (t, r) { return t + (+r.stock) * (+r.last_rate); }, 0), lows = ROWS.filter(function (r) { return +r.active && low(r); });
  var expired = EXP.filter(function (b) { return b.expiry < today; }), soon = EXP.filter(function (b) { return b.expiry >= today; });
  $('#skTiles').innerHTML = '<div class="iv-tile"><small>Consumable items</small><b>' + ROWS.length + '</b></div><div class="iv-tile"><small>Stock value (last price)</small><b>' + INV.money(Math.round(value)) + '</b></div>' +
    '<a class="iv-tile' + (lows.length ? ' warn' : '') + '" href="#" data-show="low"><small>Low stock</small><b>' + lows.length + '</b></a>' +
    '<a class="iv-tile' + (soon.length ? ' warn' : '') + '" href="#" data-show="exp"><small>Expiring in 30 days</small><b>' + soon.length + '</b></a>' +
    '<a class="iv-tile' + (expired.length ? ' warn' : '') + '" href="#" data-show="exp"><small>Expired (still in store)</small><b>' + expired.length + '</b></a>';
  document.querySelectorAll('[data-show]').forEach(function (a) { a.onclick = function (e) { e.preventDefault(); $('#fSt').value = a.dataset.show; filt(); }; });

  // alerts: low stock by vendor (call / WhatsApp order), expiry batches
  var al = '';
  if (lows.length) {
    var byV = {}; lows.forEach(function (r) { var k = r.vendor_id || 0; (byV[k] = byV[k] || { v: r, items: [] }).items.push(r); });
    al += '<section class="card"><div class="card-head"><h2>Restock <small>Low-stock items by vendor</small></h2></div><div class="iv-list">' + Object.keys(byV).map(function (k) {
      var g = byV[k], v = g.v, need = function (r) { return +r.reorder_qty || Math.max(+r.min_stock * 2 - +r.stock, 1); };
      var msg = 'Hello' + (v.vendor_contact ? ' ' + v.vendor_contact : '') + ', this is ' + SCHOOL + '. Please send:\n' + g.items.map(function (r) { return '• ' + r.name + ' – ' + INV.qty(need(r)) + ' ' + r.unit; }).join('\n') + '\nThank you.';
      return '<div class="sk-vendor"><div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap"><b>' + (+k ? esc(v.vendor) : 'No vendor set') + (v.vendor_phone ? ' <span class="iv-small iv-muted">' + esc(v.vendor_phone) + '</span>' : '') + '</b>' +
        (v.vendor_phone ? '<span class="iv-acts"><a class="btn btn-ghost" href="tel:' + tel(v.vendor_phone) + '">Call</a><a class="btn btn-ghost" target="_blank" rel="noopener" href="https://wa.me/' + wa(v.vendor_phone) + '?text=' + encodeURIComponent(msg) + '">WhatsApp order</a></span>' : (+k ? '' : '<a class="iv-small" href="' + BASE + 'items">Set “Restock from” on the item</a>')) + '</div>' +
        '<ul>' + g.items.map(function (r) { return '<li><b>' + esc(r.name) + '</b>: ' + INV.qty(r.stock) + ' ' + esc(r.unit) + ' left (alert at ' + INV.qty(r.min_stock) + ') · order ' + INV.qty(need(r)) + (r.restock_note ? ' · <span class="iv-muted">' + esc(r.restock_note) + '</span>' : '') + '</li>'; }).join('') + '</ul></div>';
    }).join('') + '</div></section>';
  }
  if (EXP.length) {
    al += '<section class="card"><div class="card-head"><h2>Expiry <small>Batches expired or expiring in 30 days</small></h2></div><div class="iv-list">' + EXP.map(function (b) {
      var gone = b.expiry < today;
      return '<div class="iv-li"><span><b>' + esc(b.name) + '</b> · ' + INV.qty(b.qty) + ' ' + esc(b.unit) + '<small>' + esc(storeName(b.room_id)) + '</small></span><span><span class="pill ' + (gone ? 'red' : 'orange') + '">' + (gone ? 'Expired ' : 'Expires ') + INV.date(b.expiry) + '</span>' +
        (gone ? ' <button type="button" class="btn btn-ghost" style="padding:5px 10px;font-size:12px" data-discard="' + b.item_id + '" data-room="' + b.room_id + '" data-q="' + b.qty + '">Remove from stock</button>' : '') + '</span></div>';
    }).join('') + '</div></section>';
  }
  $('#skAlerts').innerHTML = al;

  var cats = []; ROWS.forEach(function (r) { if (r.category && cats.indexOf(r.category) < 0) cats.push(r.category); });
  $('#fCat').innerHTML += cats.map(function (c) { return '<option>' + esc(c) + '</option>'; }).join('');
  var dt = new U.DataTable('#skTable', { title: 'Consumable stock', filename: 'consumable-stock', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#skF'), data: ROWS, searchPlaceholder: 'Search item…',
    columns: [
      { key: 'name', label: 'Item', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b>' + (+r.active ? '' : ' <span class="pill red">Off</span>') + '<div class="iv-small iv-muted">' + esc(r.category || '—') + (+r.track_expiry ? ' · tracks expiry' : '') + '</div>'; } },
      { key: 'stock', label: 'In store', render: function (r) {
        var q = inStore(r), f = $('#fStore').value, by = Object.keys(r.by);
        return '<b' + (low(r) ? ' style="color:var(--c-red)"' : '') + '>' + INV.qty(q) + '</b> ' + esc(r.unit) + (low(r) ? ' <span class="pill red">Low</span>' : '') +
          (!f && by.length ? '<div class="sk-by">' + by.map(function (k) { var s = STORES.filter(function (x) { return +x.id === +k; })[0]; return '<span class="' + (s && s.kind === 'temporary' ? 'tmp' : '') + '">' + esc(storeName(k)) + ': ' + INV.qty(r.by[k]) + '</span>'; }).join('') + '</div>' : '');
      } },
      { key: 'issued_out', label: 'With staff / rooms', render: function (r) { return INV.qty(r.issued_out) + ' ' + esc(r.unit) + (+r.pending ? '<div class="iv-small" style="color:var(--c-orange)">' + INV.qty(r.pending) + ' return waiting</div>' : ''); } },
      { key: 'consumed', label: 'Consumed', render: function (r) { return INV.qty(r.consumed) + ' ' + esc(r.unit); } },
      { key: 'min_stock', label: 'Alert at', hideOnMobile: true, render: function (r) { return +r.min_stock ? INV.qty(r.min_stock) : '<span class="iv-muted">—</span>'; } },
      { key: 'last_rate', label: 'Price · value', render: function (r) { return +r.last_rate ? INV.money(r.last_rate) + '/' + esc(r.unit) + '<div class="iv-small iv-muted">' + INV.money(inStore(r) * r.last_rate) + '</div>' : '<span class="iv-muted">—</span>'; } },
      { key: 'vendor', label: 'Restock from', sortable: false, hideOnMobile: true, render: function (r) { return r.vendor ? esc(r.vendor) + (r.vendor_phone ? '<div class="iv-small"><a href="tel:' + tel(r.vendor_phone) + '">' + esc(r.vendor_phone) + '</a></div>' : '') : (r.restock_note ? '<span class="iv-small">' + esc(r.restock_note) + '</span>' : '<span class="iv-muted">—</span>'); } },
      { key: 'x', label: '', sortable: false, render: function () { return '<span class="iv-acts"><button type="button" class="btn btn-ghost" data-action="adj">Adjust</button><button type="button" class="btn btn-ghost" data-action="move">Move</button><button type="button" class="btn btn-ghost" data-action="led">History</button></span>'; } }
    ] });
  function filt() {
    var c = $('#fCat').value, s = $('#fSt').value, f = $('#fStore').value;
    dt.setFilter(function (r) { return (!c || r.category === c) && (!f || +r.by[f] > 0 || s === 'out') && (!s || (s === 'low' ? low(r) : s === 'exp' ? expOf(r).length : inStore(r) <= 0)); });
  }
  ['#fCat', '#fSt', '#fStore'].forEach(function (s) { $(s).onchange = filt; });
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 700); }
  var storeOpts = function (r, onlyWith) { return STORES.filter(function (s) { return !onlyWith || +r.by[s.id] > 0; }).map(function (s) { return '<option value="' + s.id + '"' + (String(s.id) === $('#fStore').value ? ' selected' : '') + '>' + esc(s.label) + (r.by[s.id] ? ' — ' + INV.qty(r.by[s.id]) + ' ' + esc(r.unit) : '') + '</option>'; }).join(''); };
  function adjust(r, pre) {
    INV.ask('Adjust stock · ' + r.name, [
      { name: 'room_id', label: 'Store', type: 'select', options: storeOpts(r) },
      { name: 'dir', label: 'Change', type: 'select', full: false, options: '<option value="in">Add (+)</option><option value="out"' + (pre ? ' selected' : '') + '>Remove (−)</option>' },
      { name: 'qty', label: 'Quantity (' + r.unit + ')', type: 'number', step: '0.01', min: 0, full: false, value: pre ? pre.q : '' },
      { name: 'reason', label: 'Reason', type: 'select', full: false, options: ['Opening stock', 'Found in stock count', 'Received free / donated', 'Damaged', 'Lost / missing', 'Expired – discarded', 'Stock count correction'].map(function (x) { return '<option' + (pre && x === 'Expired – discarded' ? ' selected' : '') + '>' + x + '</option>'; }).join('') },
      { name: 'expiry', label: 'Expiry date (when adding' + (+r.track_expiry ? ', required' : ', optional') + ')', type: 'date', full: false },
      { name: 'note', label: 'Note (optional)' }
    ]).then(function (v) { if (v) ewtPost(BASE + 'stock/adjust', Object.assign(v, { item_id: r.id })).then(done); });
    if (pre) document.getElementById('ivf_room_id').value = pre.room;
  }
  dt.on('action', function (e) {
    var r = e.row;
    if (e.action === 'adj') return adjust(r);
    if (e.action === 'move') {
      if (STORES.length < 2) return U.notify.error('Add a second store room to move stock between stores.');
      return INV.ask('Move stock · ' + r.name, [
        { name: 'from', label: 'From store', type: 'select', full: false, options: storeOpts(r, true) || '<option value="">No stock</option>' },
        { name: 'to', label: 'To store', type: 'select', full: false, options: STORES.map(function (s) { return '<option value="' + s.id + '">' + esc(s.label) + '</option>'; }).join('') },
        { name: 'qty', label: 'Quantity (' + r.unit + ')', type: 'number', step: '0.01', min: 0 },
        { name: 'note', label: 'Note (optional)' }
      ], 'Move').then(function (v) { if (v) ewtPost(BASE + 'stock/transfer', Object.assign(v, { item_id: r.id })).then(done); });
    }
    fetch(BASE + 'stock/' + r.id + '/ledger', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      var K = { purchase: 'Purchase', issue: 'Issued', 'return': 'Returned', adjust: 'Adjusted', transfer: 'Moved', purchase_cancel: 'Purchase cancelled' };
      INV.drawer(r.name, INV.qty(r.stock) + ' ' + esc(r.unit) + ' in all stores',
        (j.batches.length ? '<div><b>Now in stores</b><div class="iv-list" style="margin-top:6px">' + j.batches.map(function (b) { return '<div class="iv-li"><span>' + esc(b.store) + (b.expiry ? '<small>Expires ' + INV.date(b.expiry) + '</small>' : '') + '</span><b>' + INV.qty(b.qty) + ' ' + esc(r.unit) + '</b></div>'; }).join('') + '</div></div>' : '') +
        '<div><b>Stock history</b><ul class="iv-tl" style="margin-top:10px">' + (j.rows.map(function (m) {
          return '<li><b>' + (+m.qty > 0 ? '+' : '') + INV.qty(m.qty) + ' ' + esc(r.unit) + ' · ' + (K[m.kind] || m.kind) + '</b><small>' + esc(m.store || '') + ' → ' + INV.qty(m.balance) + ' left there' + (m.staff ? ' · ' + esc(m.staff) : '') + (m.note ? ' · ' + esc(m.note) : '') + '</small><small>' + INV.when(m.created_at) + (m.by_name ? ' · by ' + esc(m.by_name) : '') + '</small></li>';
        }).join('') || '<li>No movements yet.</li>') + '</ul></div>');
    });
  });
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-discard]'); if (!b) return; var r = ROWS.filter(function (x) { return +x.id === +b.dataset.discard; })[0]; adjust(r, { room: b.dataset.room, q: b.dataset.q }); });
  <?php if ($focus === 'low' || $focus === 'exp'): ?>$('#fSt').value = <?= $J($focus) ?>; filt();<?php endif ?>
})();
</script>
<?= $this->endSection() ?>
