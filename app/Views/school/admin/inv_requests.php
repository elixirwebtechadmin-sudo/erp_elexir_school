<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<section class="page-head">
  <div><h1>Return requests</h1><p>Staff ask to return items or report a problem from their “My items” page. Accept a return when you have the items in hand – consumables go back into a store and can be issued again.</p></div>
</section>
<div class="iv-tiles"><div class="iv-tile<?= $cons ? ' warn' : '' ?>"><small>Consumable returns waiting</small><b><?= count($cons) ?></b></div><div class="iv-tile<?= $assets ? ' warn' : '' ?>"><small>Asset requests</small><b><?= count($assets) ?></b></div></div>
<section class="card" style="margin-bottom:14px"><div class="card-head"><h2>Consumables</h2></div><div class="iv-list" id="rC"></div></section>
<section class="card"><div class="card-head"><h2>Assets</h2></div><div class="iv-list" id="rA"></div></section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/inv/') ?>, C = <?= $J($cons) ?>, A = <?= $J($assets) ?>, ROOMS = <?= $J($rooms) ?>;
  var STORES = ROOMS.filter(function (r) { return r.store; });
  var storeOpts = INV.opts(STORES, STORES[0] && STORES[0].id, function (r) { return r.label; });
  document.getElementById('rC').innerHTML = C.map(function (c) {
    return '<div class="iv-li"><span><b>' + esc(c.item) + ' · ' + INV.qty(c.pending_return) + ' ' + esc(c.unit) + '</b><small>From ' + esc(c.staff || c.room || '—') + ' · issued ' + INV.qty(c.qty) + ' on ' + INV.date(c.issued_at) + ' · asked ' + INV.when(c.asked_at) + '</small></span>' +
      '<span class="iv-acts"><button type="button" class="btn btn-brand" data-ca="' + c.id + '">Accept – stock in</button><button type="button" class="btn btn-ghost" data-cr="' + c.id + '">Decline</button></span></div>';
  }).join('') || '<div class="iv-empty">No consumable returns waiting.</div>';
  document.getElementById('rA').innerHTML = A.map(function (a) {
    return '<div class="iv-li"><span><span class="iv-tag">' + esc(a.tag) + '</span> <b>' + esc(a.item) + '</b> <span class="iv-req">' + (a.request === 'return' ? 'Return' : 'Problem') + '</span><small>' + esc(a.staff || '') + (a.room ? ' · ' + esc(a.room) : '') + ' · ' + INV.when(a.request_at) + '</small>' + (a.request_note ? '<small>“' + esc(a.request_note) + '”</small>' : '') + '</span>' +
      '<span class="iv-acts">' + (a.request === 'return' ? '<button type="button" class="btn btn-brand" data-aa="' + a.id + '">Accept return</button>' : '<button type="button" class="btn btn-brand" data-am="' + a.id + '">Send for maintenance</button>') +
      '<button type="button" class="btn btn-ghost" data-ar="' + a.id + '">Decline</button><a class="btn btn-ghost" href="' + BASE + 'assets?a=' + a.id + '">Open</a></span></div>';
  }).join('') || '<div class="iv-empty">No asset requests.</div>';
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 700); }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ca],[data-cr],[data-aa],[data-am],[data-ar]'); if (!b) return;
    var d = b.dataset, c = C.filter(function (x) { return +x.id === +(d.ca || d.cr); })[0], a = A.filter(function (x) { return +x.id === +(d.aa || d.am || d.ar); })[0];
    if (d.ca) INV.ask('Accept return · ' + c.item, [{ name: 'qty', label: 'Quantity received (' + c.unit + ')', type: 'number', step: '0.01', min: 0, value: INV.qty(c.pending_return), full: false }, { name: 'store', label: 'Into store', type: 'select', options: storeOpts, full: false }, { name: 'note', label: 'Note (optional)' }], 'Accept – stock in')
      .then(function (v) { if (v) ewtPost(BASE + 'issues/' + c.id + '/act', Object.assign(v, { action: 'accept' })).then(done); });
    if (d.cr) ewtPost(BASE + 'issues/' + c.id + '/act', { action: 'reject' }).then(done);
    if (d.aa) INV.ask('Accept return · ' + a.tag, [{ name: 'room_id', label: 'Into store', type: 'select', options: storeOpts }, { name: 'condition', label: 'Condition', type: 'select', full: false, options: '<option value="">(no change)</option><option>Good</option><option>Fair</option><option>Poor</option><option>Damaged</option>' }, { name: 'note', label: 'Note (optional)', full: false }], 'Accept return')
      .then(function (v) { if (v) ewtPost(BASE + 'assets/act', Object.assign(v, { action: 'return', 'ids[]': [a.id] })).then(done); });
    if (d.am) INV.ask('Send for maintenance · ' + a.tag, [{ name: 'problem', label: 'Problem', value: a.request_note || '' }, { name: 'vendor', label: 'Sent to (optional)', full: false }, { name: 'expected_on', label: 'Expected back', type: 'date', full: false }], 'Send')
      .then(function (v) { if (v) ewtPost(BASE + 'assets/act', Object.assign(v, { action: 'maintenance', 'ids[]': [a.id] })).then(done); });
    if (d.ar) ewtPost(BASE + 'assets/act', { action: 'reject_request', 'ids[]': [a.id] }).then(done);
  });
})();
</script>
<?= $this->endSection() ?>
