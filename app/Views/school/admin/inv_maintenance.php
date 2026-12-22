<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<section class="page-head">
  <div><h1>Maintenance</h1><p>Assets sent for repair: what went wrong, to whom, when they are due back and what it cost. Send an asset for maintenance from the Asset register.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/inv/assets', 'attr') ?>">Asset register</a></div>
</section>
<div class="iv-tiles">
  <a class="iv-tile" href="#" data-st="open"><small>Out for repair now</small><b><?= (int) $sum['open'] ?></b></a>
  <a class="iv-tile<?= $sum['late'] ? ' warn' : '' ?>" href="#" data-st="late"><small>Past expected date</small><b><?= (int) $sum['late'] ?></b></a>
  <div class="iv-tile"><small>Repair cost this year</small><b>₹<?= number_format((float) $sum['cost'], 0) ?></b></div>
</div>
<section class="card blue" style="--ewt-dt-min:880px">
  <div class="iv-f" id="mF"><div class="field"><select id="fS" aria-label="Status"><option value="">All</option><option value="open">Out for repair</option><option value="late">Late</option><option value="closed">Back</option></select></div></div>
  <div id="mTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, BASE = <?= $J($base . '/inv/') ?>, ROOMS = <?= $J($rooms) ?>, today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  var STORES = ROOMS.filter(function (r) { return r.store && r.active; });
  var dt = new U.DataTable('#mTable', { title: 'Maintenance', filename: 'maintenance', pageSize: 25, toolbar: $('#mF'), searchPlaceholder: 'Search tag, item, vendor, problem…',
    server: { url: BASE + 'maintenance/list', params: function () { return { status: $('#fS').value }; } },
    columns: [
      { key: 'tag', label: 'Asset', primary: true, render: function (r) { return '<a class="iv-tag" href="' + BASE + 'assets?a=' + r.asset_id + '">' + esc(r.tag) + '</a> <b>' + esc(r.item) + '</b>' + (r.prev_staff ? '<div class="iv-small iv-muted">Was with ' + esc(r.prev_staff) + '</div>' : ''); } },
      { key: 'problem', label: 'Problem', sortable: false, render: function (r) { return esc(r.problem) + (r.vendor ? '<div class="iv-small iv-muted">' + esc(r.vendor) + '</div>' : ''); } },
      { key: 'sent_on', label: 'Sent', render: function (r) { return INV.date(r.sent_on) + (r.expected_on ? '<div class="iv-small" style="' + (!r.back_on && r.expected_on < today ? 'color:var(--c-red)' : '') + '">due ' + INV.date(r.expected_on) + '</div>' : ''); } },
      { key: 'back_on', label: 'Back', sortable: false, render: function (r) { return r.back_on ? INV.date(r.back_on) + (r.result ? '<div class="iv-small iv-muted">' + esc(r.result) + '</div>' : '') : '<span class="pill orange">Out</span>'; } },
      { key: 'cost', label: 'Cost', render: function (r) { return r.back_on ? INV.money(r.cost) : '—'; } },
      { key: 'x', label: '', sortable: false, render: function (r) { return !r.back_on && r.status === 'maintenance' ? '<button type="button" class="btn btn-ghost" data-action="back">Mark back</button>' : ''; } }
    ] });
  $('#fS').onchange = function () { dt.reload(); };
  document.querySelectorAll('[data-st]').forEach(function (t) { t.onclick = function (e) { e.preventDefault(); $('#fS').value = t.dataset.st; dt.reload(); }; });
  dt.on('action', function (e) {
    var r = e.row;
    INV.ask('Back from maintenance · ' + r.tag, [
      { name: 'back_to', label: 'Goes back to', type: 'select', options: '<option value="previous">Where it was before</option><option value="store">The store</option>' },
      { name: 'room_id', label: 'Store (if going to store)', type: 'select', full: false, options: INV.opts(STORES, '', function (s) { return s.label; }, '—') },
      { name: 'date', label: 'Back on', type: 'date', value: today, full: false },
      { name: 'cost', label: 'Repair cost (₹)', type: 'number', step: '0.01', min: 0, full: false },
      { name: 'condition', label: 'Condition now', type: 'select', full: false, options: '<option>Good</option><option>Fair</option><option>Poor</option>' },
      { name: 'note', label: 'What was done' }
    ], 'Save').then(function (v) { if (v) ewtPost(BASE + 'assets/act', Object.assign(v, { action: 'maintenance_back', 'ids[]': [r.asset_id] })).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); dt.reload(false); }); });
  });
})();
</script>
<?= $this->endSection() ?>
