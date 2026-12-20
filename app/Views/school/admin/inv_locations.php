<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.lc-b{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:14px;margin-bottom:14px}
.lc-bh{display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-bottom:10px}
.lc-bh h2{margin:0;font-size:17px}.lc-bh h2 small{font-size:12.5px;color:var(--muted);font-weight:600;margin-left:6px}
.lc-rooms{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,220px),1fr));gap:8px}
.lc-r{border:1px solid var(--line);border-radius:14px;padding:10px 12px;display:grid;gap:4px;background:var(--surface-2)}
.lc-r.off{opacity:.55}.lc-r b{font-size:14px;display:flex;gap:6px;align-items:center;justify-content:space-between}
.lc-r small{color:var(--muted);font-size:12px}.lc-r .lc-a{display:flex;gap:10px;font-size:12.5px;font-weight:700;margin-top:2px}
.lc-r .lc-a a,.lc-r .lc-a button{background:none;border:0;padding:0;color:var(--brand,#7a4f00);cursor:pointer;font:inherit;text-decoration:none}
.lc-st{font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:99px;background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue);white-space:nowrap}
.lc-st.tmp{background:color-mix(in srgb,var(--c-orange) 14%,transparent);color:var(--c-orange)}
.lc-stores{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.lc-stores span{border:1px solid var(--line);border-radius:12px;padding:8px 12px;background:var(--surface);font-size:13px}
</style>
<section class="page-head">
  <div><h1>Buildings &amp; rooms</h1><p>Where things are kept and used. Set up your store rooms first: a primary store and any temporary stores (a wing, a lab cupboard). Each store keeps its own stock. A room can have a staff member in charge.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-ghost" id="bBulk"><?= ic('plus') ?>Add many rooms</button><button type="button" class="btn btn-ghost" id="bRoom"><?= ic('plus') ?>Add room</button><button type="button" class="btn btn-brand" id="bBld"><?= ic('plus') ?>Add building</button></div>
</section>
<div class="lc-stores" id="lcStores"></div>
<div id="lcList"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); };
  var B = <?= $J($buildings) ?>, R = <?= $J($rooms) ?>, STAFF = <?= $J($staff) ?>, KINDS = <?= $J($kinds) ?>, BASE = <?= $J($base . '/inv/') ?>;
  function draw() {
    if (!B.length) { $('#lcList').innerHTML = '<div class="iv-empty"><b>No buildings yet.</b><br>Add your first building (e.g. Main Block), then its rooms – one store room at least.</div>'; return; }
    $('#lcList').innerHTML = B.map(function (b) {
      var rs = R.filter(function (r) { return +r.building_id === +b.id; });
      return '<section class="lc-b"><div class="lc-bh"><h2>' + esc(b.name) + (b.code ? ' <small>' + esc(b.code) + '</small>' : '') + '<small>' + rs.length + ' room' + (rs.length === 1 ? '' : 's') + (+b.active ? '' : ' · switched off') + '</small></h2>' +
        '<div class="iv-acts"><button type="button" class="btn btn-ghost" data-addroom="' + b.id + '">+ Room</button><button type="button" class="btn btn-ghost" data-eb="' + b.id + '">Edit</button><button type="button" class="btn btn-ghost" data-db="' + b.id + '" style="color:var(--c-red)">Delete</button></div></div>' +
        (rs.length ? '<div class="lc-rooms">' + rs.map(function (r) {
          var inc = STAFF.filter(function (s) { return +s.id === +r.in_charge_id; })[0];
          return '<div class="lc-r' + (+r.active ? '' : ' off') + '"><b>' + esc(r.name) + (r.store_kind ? '<span class="lc-st' + (r.store_kind === 'temporary' ? ' tmp' : '') + '">' + (r.store_kind === 'primary' ? 'Primary store' : 'Temporary store') + '</span>' : '') + '</b><small>' + esc(r.kind) + (r.floor ? ' · Floor ' + esc(r.floor) : '') + (inc ? ' · In charge: ' + esc(inc.name) : '') + '</small>' +
            '<small>' + r.assets + ' asset' + (r.assets == 1 ? '' : 's') + ' here' + (+r.active ? '' : ' · switched off') + '</small><div class="lc-a"><a href="' + BASE + 'holdings?t=room&id=' + r.id + '">View items</a><button type="button" data-er="' + r.id + '">Edit</button><button type="button" data-dr="' + r.id + '" style="color:var(--c-red)">Delete</button></div></div>';
        }).join('') + '</div>' : '<div class="iv-muted iv-small">No rooms yet.</div>') + '</section>';
    }).join('');
  }
  function stores() {
    var st = R.filter(function (r) { return r.store_kind; });
    $('#lcStores').innerHTML = st.length ? '<span><b>Stores:</b></span>' + st.map(function (r) { return '<span>' + esc(r.label) + ' · <b>' + (r.store_kind === 'primary' ? 'Primary' : 'Temporary') + '</b></span>'; }).join('')
      : (B.length ? '<span style="border-color:var(--c-orange)">No store room yet – edit a room and mark it as a primary or temporary store. Purchases and returns need one.</span>' : '');
  }
  function reload(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 500); }
  function bld(b) {
    INV.ask(b ? 'Edit building' : 'Add building', [
      { name: 'name', label: 'Building name', value: b ? b.name : '', ph: 'e.g. Main Block, Junior Wing, Sports Complex' },
      { name: 'code', label: 'Short code (optional)', value: b ? b.code : '', full: false },
      { name: 'active', label: 'Status', type: 'select', full: false, options: '<option value="1">In use</option><option value="0"' + (b && !+b.active ? ' selected' : '') + '>Switched off</option>' },
      { name: 'note', label: 'Note (optional)', value: b ? b.note : '' }
    ]).then(function (v) { if (v) ewtPost(BASE + 'buildings', Object.assign(v, { id: b ? b.id : '' })).then(reload); });
  }
  function room(r, bid) {
    INV.ask(r ? 'Edit room' : 'Add room', [
      { name: 'building_id', label: 'Building', type: 'select', options: INV.opts(B, r ? r.building_id : bid, function (b) { return b.name; }) },
      { name: 'name', label: 'Room name / number', value: r ? r.name : '', ph: 'e.g. 101, Chemistry Lab, Main Store', full: false },
      { name: 'floor', label: 'Floor (optional)', value: r ? r.floor : '', ph: 'Ground, 1, 2…', full: false },
      { name: 'kind', label: 'Type', type: 'select', full: false, options: KINDS.map(function (k) { return '<option' + (r && r.kind === k ? ' selected' : '') + '>' + k + '</option>'; }).join('') },
      { name: 'in_charge_id', label: 'In charge (optional)', type: 'select', full: false, options: INV.opts(STAFF, r ? r.in_charge_id : '', function (s) { return s.name + (s.des ? ' · ' + s.des : ''); }, '—') },
      { name: 'store_kind', label: 'Store room?', type: 'select', help: 'Purchases go into a store, issues are taken from one and returns come back to one. Stock is kept separately for each store.',
        options: [['', 'Not a store'], ['primary', 'Primary store (main storage)'], ['temporary', 'Temporary store (e.g. a wing or lab cupboard)']].map(function (o) { return '<option value="' + o[0] + '"' + ((r ? (r.store_kind || '') : '') === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') },
      { name: 'active', label: 'Status', type: 'select', options: '<option value="1">In use</option><option value="0"' + (r && !+r.active ? ' selected' : '') + '>Switched off</option>' }
    ]).then(function (v) { if (v) ewtPost(BASE + 'rooms', Object.assign(v, { id: r ? r.id : '' })).then(reload); });
  }
  $('#bBld').onclick = function () { bld(null); };
  $('#bRoom').onclick = function () { if (!B.length) return U.notify.error('Add a building first.'); room(null, B[0].id); };
  $('#bBulk').onclick = function () {
    if (!B.length) return U.notify.error('Add a building first.');
    INV.ask('Add many rooms', [
      { name: 'building_id', label: 'Building', type: 'select', options: INV.opts(B, '', function (b) { return b.name; }) },
      { name: 'kind', label: 'Type', type: 'select', options: KINDS.map(function (k) { return '<option>' + k + '</option>'; }).join('') },
      { name: 'names', label: 'Rooms', type: 'textarea', ph: '101-110\nLab 1, Lab 2, Staff Room', help: 'A range like 101-110 makes 10 rooms. Separate names with commas or new lines.' }
    ], 'Add rooms').then(function (v) { if (v) ewtPost(BASE + 'rooms/bulk', v).then(reload); });
  };
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-addroom],[data-eb],[data-db],[data-er],[data-dr]'); if (!t) return;
    var find = function (L, id) { return L.filter(function (x) { return +x.id === +id; })[0]; };
    if (t.dataset.addroom) room(null, t.dataset.addroom);
    if (t.dataset.eb) bld(find(B, t.dataset.eb));
    if (t.dataset.er) room(find(R, t.dataset.er));
    if (t.dataset.db || t.dataset.dr) {
      var x = t.dataset.db ? find(B, t.dataset.db) : find(R, t.dataset.dr);
      U.confirm({ title: 'Delete “' + x.name + '”?', text: t.dataset.db ? 'The building and its rooms are deleted (only possible when nothing is recorded there).' : 'Only possible when nothing is recorded in this room.', danger: true, confirmText: 'Delete' })
        .then(function (ok) { if (ok) ewtPost(BASE + (t.dataset.db ? 'buildings/' : 'rooms/') + x.id + '/delete', {}).then(reload); });
    }
  });
  draw(); stores();
})();
</script>
<?= $this->endSection() ?>
