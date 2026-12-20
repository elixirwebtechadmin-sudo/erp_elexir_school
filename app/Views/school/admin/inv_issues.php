<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $cats = array_values(array_unique(array_filter(array_column($items, 'category')))); sort($cats); ?>
<section class="page-head">
  <div><h1>Issued consumables</h1><p>Chalk, markers, paper… given to staff or rooms. When the holder returns some, accept it and it goes back into a store to be issued again; what is used up is marked consumed.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/inv/issue', 'attr') ?>">Issue items</a></div>
</section>
<section class="card blue" style="--ewt-dt-min:960px">
  <div class="iv-f" id="sF">
    <div class="field"><select id="fS" aria-label="Status"><option value="">All</option><option value="pending"<?= $status === 'pending' ? ' selected' : '' ?>>Return waiting</option><option value="open"<?= $status === 'open' ? ' selected' : '' ?>>Still with holder</option><option value="closed">Closed</option></select></div>
    <div class="field"><select id="fStaff" aria-label="Staff"><option value="">All staff</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fRoom" aria-label="Room"><option value="">All rooms</option><?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>"><?= esc($r['label']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fCat" aria-label="Category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option><?= esc($c) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fItem" aria-label="Item"><option value="">All items</option><?php foreach ($items as $i): ?><option value="<?= $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="sTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, BASE = <?= $J($base . '/inv/issues') ?>, STORES = <?= $J($stores) ?>;
  var dt = new U.DataTable('#sTable', { title: 'Issued consumables', filename: 'issued-consumables', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#sF'), searchPlaceholder: 'Search item, staff, room, purpose…',
    server: { url: BASE + '/list', params: function () { return { status: $('#fS').value, staff: $('#fStaff').value, room: $('#fRoom').value, item: $('#fItem').value, category: $('#fCat').value }; } },
    columns: [
      { key: 'issued_at', label: 'Issued', render: function (r) { return INV.date(r.issued_at) + '<div class="iv-small iv-muted">by ' + esc(r.issued_by_name || '—') + '</div>'; } },
      { key: 'item', label: 'Item', primary: true, render: function (r) { return '<b>' + esc(r.item) + '</b><div class="iv-small iv-muted">' + esc(r.category || '') + (r.purpose ? (r.category ? ' · ' : '') + esc(r.purpose) : '') + '</div>'; } },
      { key: 'staff', label: 'To', render: function (r) { return (r.staff ? '<b>' + esc(r.staff) + '</b>' : '') + (r.room ? '<div class="iv-small' + (r.staff ? ' iv-muted' : '') + '">' + esc(r.room) + '</div>' : ''); } },
      { key: 'qty', label: 'Issued', render: function (r) { return INV.qty(r.qty) + ' ' + esc(r.unit); } },
      { key: 'used', label: 'Returned · consumed', sortable: false, render: function (r) { return INV.qty(r.returned_qty) + ' · ' + INV.qty(r.consumed_qty) + (+r.pending_return ? '<div><span class="iv-req">' + INV.qty(r.pending_return) + ' ' + esc(r.unit) + ' return waiting</span></div>' : ''); } },
      { key: 'holding', label: 'With holder', sortable: false, render: function (r) { return r.status === 'closed' ? '<span class="pill green">Closed</span>' : '<b>' + INV.qty(r.holding) + '</b> ' + esc(r.unit); } },
      { key: 'x', label: '', sortable: false, render: function (r) {
        return '<span class="iv-acts">' + (+r.pending_return ? '<button type="button" class="btn btn-brand" data-action="accept">Accept return</button><button type="button" class="btn btn-ghost" data-action="reject">Decline</button>' : '') +
          (+r.holding > 0 ? '<button type="button" class="btn btn-ghost" data-action="receive">Take back</button><button type="button" class="btn btn-ghost" data-action="consume">Consumed</button>' : '') + '<button type="button" class="btn btn-ghost" data-action="hist">History</button></span>';
      } }
    ] });
  ['#fS', '#fStaff', '#fRoom', '#fItem', '#fCat'].forEach(function (s) { $(s).onchange = function () { dt.reload(); }; });
  function act(r, a, v) { ewtPost(BASE + '/' + r.id + '/act', Object.assign({ action: a }, v || {})).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); dt.reload(false); }); }
  var storeSel = function (r) { return { name: 'store', label: 'Back into store', type: 'select', options: STORES.map(function (s) { return '<option value="' + s.id + '"' + (+s.id === +r.from_room_id ? ' selected' : '') + '>' + esc(s.label) + '</option>'; }).join('') }; };
  dt.on('action', function (e) {
    var r = e.row;
    if (e.action === 'accept') return INV.ask('Accept return · ' + r.item, [{ name: 'qty', label: 'Quantity received (' + r.unit + ')', type: 'number', step: '0.01', min: 0, value: INV.qty(r.pending_return), full: false, help: 'Less than asked? The rest stays with the holder.' }, storeSel(r), { name: 'note', label: 'Note (optional)' }], 'Accept – stock in').then(function (v) { if (v) act(r, 'accept', v); });
    if (e.action === 'reject') return U.confirm({ title: 'Decline this return?', text: 'The ' + r.item + ' stays with ' + (r.staff || 'the room') + '.', confirmText: 'Decline' }).then(function (ok) { if (ok) act(r, 'reject'); });
    if (e.action === 'receive') return INV.ask('Take back · ' + r.item, [{ name: 'qty', label: 'Quantity (' + r.unit + ')', type: 'number', step: '0.01', min: 0, value: INV.qty(r.holding), full: false }, storeSel(r), { name: 'note', label: 'Note (optional)' }], 'Stock in').then(function (v) { if (v) act(r, 'receive', v); });
    if (e.action === 'consume') return INV.ask('Mark consumed · ' + r.item, [{ name: 'qty', label: 'Quantity used up (' + r.unit + ')', type: 'number', step: '0.01', min: 0, value: INV.qty(r.holding) }, { name: 'note', label: 'Note (optional)' }], 'Mark consumed').then(function (v) { if (v) act(r, 'consume', v); });
    fetch(BASE + '/' + r.id + '/history', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      INV.drawer(r.item, 'Issued ' + INV.qty(r.qty) + ' ' + esc(r.unit) + ' to ' + esc(r.staff || r.room || ''), '<ul class="iv-tl">' + j.rows.map(function (l) { return '<li><b>' + esc(l.label) + (l.qty ? ' · ' + INV.qty(Math.abs(l.qty)) + ' ' + esc(r.unit) : '') + '</b><small>' + INV.when(l.created_at) + ' · by ' + esc(l.by_name || '') + (l.note ? ' · ' + esc(l.note) : '') + '</small></li>'; }).join('') + '</ul>');
    });
  });
})();
</script>
<?= $this->endSection() ?>
