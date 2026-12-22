<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $f = static fn ($k) => esc((string) ($filter[$k] ?? ''), 'attr'); ?>
<section class="page-head">
  <div><h1>Asset register</h1><p>Every durable item with its own tag: where it is, who has it, and its full timeline. Tick several to act on them together. Click a row for details.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-ghost" id="bAdd"><?= ic('plus') ?>Add existing assets</button><a class="btn btn-brand" href="<?= esc($base . '/inv/issue', 'attr') ?>">Issue items</a></div>
</section>
<div class="iv-tiles">
  <?php foreach (['active' => 'All in use', 'store' => 'In store', 'issued' => 'With staff', 'room' => 'In rooms', 'maintenance' => 'In maintenance', 'request' => 'Requests from staff'] as $k => $l):
      $n = $k === 'active' ? array_sum(array_intersect_key($counts, array_flip(['store', 'issued', 'room', 'maintenance']))) : ($k === 'request' ? null : (int) ($counts[$k] ?? 0)); ?>
    <a class="iv-tile" href="#" data-st="<?= $k ?>"><small><?= $l ?></small><b><?= $n === null ? '→' : $n ?></b></a>
  <?php endforeach ?>
  <div class="iv-tile"><small>Value (cost, in use)</small><b>₹<?= number_format($value, 0) ?></b></div>
</div>
<section class="card blue" style="--ewt-dt-min:980px">
  <div class="iv-f" id="aF">
    <div class="field"><select id="fS" aria-label="Status"><option value="">All statuses</option><option value="active">In use (not scrapped)</option><?php foreach ($statuses as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach ?><option value="request">Requests from staff</option><option value="warranty">Warranty ending in 60 days</option></select></div>
    <div class="field"><select id="fB" aria-label="Building"><option value="">All buildings</option><?php foreach ($buildings as $b): ?><option value="<?= $b['id'] ?>"><?= esc($b['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fR" aria-label="Room"><option value="">All rooms</option><?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>" data-b="<?= $r['building_id'] ?>"><?= esc($r['label']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fC" aria-label="Category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option><?= esc($c) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fI" aria-label="Item"><option value="">All items</option><?php foreach ($items as $i): ?><option value="<?= $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fU" aria-label="Staff"><option value="">All staff</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="aTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); };
  var STAFF = <?= $J($staff) ?>, ROOMS = <?= $J(array_values(array_filter($rooms, static fn ($r) => $r['active']))) ?>, ITEMS = <?= $J($items) ?>, BASE = <?= $J($base . '/inv/') ?>, FILTER = <?= $J($filter) ?>;
  var STORES = ROOMS.filter(function (r) { return r.store; });
  ['status:fS', 'building:fB', 'room:fR', 'category:fC', 'item:fI', 'staff:fU'].forEach(function (p) { var k = p.split(':'); if (FILTER[k[0]]) $('#' + k[1]).value = FILTER[k[0]]; });
  var FROM = { issue: ['store', 'room'], transfer: ['issued'], assign_room: ['store', 'issued', 'room'], move: ['store', 'issued', 'room'], 'return': ['issued', 'room'], maintenance: ['store', 'issued', 'room'],
    maintenance_back: ['maintenance'], scrap: ['store', 'issued', 'room', 'maintenance'], unscrap: ['scrapped'], dispose: ['scrapped', 'store'], edit: ['store', 'issued', 'room', 'maintenance', 'scrapped', 'disposed'] };
  var LABEL = { issue: 'Issue to staff', transfer: 'Transfer to other staff', assign_room: 'Place in room', move: 'Move to room', 'return': 'Return to store', maintenance: 'Send for maintenance', maintenance_back: 'Back from maintenance', scrap: 'Scrap', unscrap: 'Take back from scrap', dispose: 'Dispose', edit: 'Edit details' };
  var staffOpts = function (v) { return INV.opts(STAFF, v, function (s) { return s.name + (s.des ? ' · ' + s.des : ''); }, 'Choose…'); };
  var roomOpts = function (L, v, e) { return INV.opts(L, v, function (r) { return r.label + (r.store_kind === 'temporary' ? ' (temporary store)' : r.store ? ' (store)' : ''); }, e); };
  var COND = '<option value="">(no change)</option><option>New</option><option>Good</option><option>Fair</option><option>Poor</option><option>Damaged</option>';
  var today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  function fields(a, one) {
    switch (a) {
      case 'issue': return [{ name: 'staff_id', label: 'Staff member', type: 'select', options: staffOpts(), full: false }, { name: 'room_id', label: 'Where it will be used (optional)', type: 'select', options: roomOpts(ROOMS, '', '—'), full: false }, { name: 'note', label: 'Note (optional)' }];
      case 'transfer': return [{ name: 'staff_id', label: 'Transfer to', type: 'select', options: staffOpts(), full: false }, { name: 'room_id', label: 'Now used in (optional)', type: 'select', options: roomOpts(ROOMS, '', '(same as before)'), full: false }, { name: 'condition', label: 'Condition', type: 'select', options: COND, full: false }, { name: 'note', label: 'Note (optional)' }];
      case 'assign_room': case 'move': return [{ name: 'room_id', label: 'Room', type: 'select', options: roomOpts(ROOMS, '', 'Choose…') }, { name: 'note', label: 'Note (optional)' }];
      case 'return': return [{ name: 'room_id', label: 'Back into store', type: 'select', options: roomOpts(STORES, STORES[0] && STORES[0].id) }, { name: 'condition', label: 'Condition on return', type: 'select', options: COND, full: false }, { name: 'note', label: 'Note (optional)', full: false }];
      case 'maintenance': return [{ name: 'problem', label: 'Problem', ph: 'e.g. Lamp not working, screen cracked' }, { name: 'vendor', label: 'Sent to (vendor / technician)', full: false }, { name: 'date', label: 'Sent on', type: 'date', value: today, full: false }, { name: 'expected_on', label: 'Expected back (optional)', type: 'date', full: false }, { name: 'note', label: 'Note (optional)', full: false }];
      case 'maintenance_back': return [{ name: 'back_to', label: 'Goes back to', type: 'select', options: '<option value="previous">Where it was before (same staff / room)</option><option value="store">The store</option>' }, { name: 'room_id', label: 'Store (if going to store)', type: 'select', options: roomOpts(STORES, '', '—'), full: false }, { name: 'date', label: 'Back on', type: 'date', value: today, full: false }, { name: 'cost', label: 'Repair cost (₹)', type: 'number', step: '0.01', min: 0, full: false }, { name: 'condition', label: 'Condition now', type: 'select', options: COND, full: false }, { name: 'note', label: 'What was done' }];
      case 'scrap': return [{ name: 'note', label: 'Reason', ph: 'e.g. Beyond repair, broken legs' }, { name: 'room_id', label: 'Kept in (optional)', type: 'select', options: roomOpts(ROOMS, '', '(where it is)') }];
      case 'unscrap': return [{ name: 'room_id', label: 'Back into store', type: 'select', options: roomOpts(STORES, STORES[0] && STORES[0].id) }, { name: 'note', label: 'Note (optional)' }];
      case 'dispose': return [{ name: 'method', label: 'How', type: 'select', full: false, options: ['Sold', 'Discarded', 'Donated', 'Returned to vendor', 'Written off'].map(function (m) { return '<option>' + m + '</option>'; }).join('') }, { name: 'amount', label: 'Amount received (₹)', type: 'number', step: '0.01', min: 0, full: false }, { name: 'date', label: 'Date', type: 'date', value: today, full: false }, { name: 'note', label: 'Note (buyer, receipt no…)', full: false }];
      case 'edit': return [{ name: 'serial_no', label: 'Serial no.', value: one.serial_no, full: false }, { name: 'warranty_till', label: 'Warranty till', type: 'date', value: one.warranty_till, full: false }, { name: 'cost', label: 'Cost (₹)', type: 'number', step: '0.01', min: 0, value: one.cost, full: false }, { name: 'condition', label: 'Condition', type: 'select', options: COND.replace('>' + one.condition + '<', ' selected>' + one.condition + '<'), full: false }, { name: 'note', label: 'Note', value: one.note }];
    }
  }
  function run(a, rows, after) {
    var ok = rows.filter(function (r) { return FROM[a].indexOf(r.status) > -1; });
    if (!ok.length) return U.notify.error('None of the ticked assets can be ' + LABEL[a].toLowerCase() + ' now.');
    if (a === 'edit' && ok.length > 1) return U.notify.error('Edit one asset at a time.');
    var title = LABEL[a] + ' · ' + (ok.length === 1 ? ok[0].tag + ' (' + ok[0].item + ')' : ok.length + ' assets') + (ok.length < rows.length ? ' – ' + (rows.length - ok.length) + ' skipped' : '');
    INV.ask(title, fields(a, ok[0]), LABEL[a], a === 'scrap' || a === 'dispose').then(function (v) {
      if (!v) return;
      ewtPost(BASE + 'assets/act', Object.assign(v, { action: a, 'ids[]': ok.map(function (r) { return r.id; }) })).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); dt.reload(false); if (after) after(); });
    });
  }
  var sel = ['issue', 'assign_room', 'move', 'return', 'maintenance', 'scrap', 'dispose'].map(function (a) { return { label: LABEL[a], danger: a === 'scrap' || a === 'dispose', onClick: function (rows) { run(a, rows); } }; });
  var dt = new U.DataTable('#aTable', { title: 'Asset register', filename: 'asset-register', pageSize: 25, pageSizes: [25, 50, 100, 200], toolbar: $('#aF'), selectable: true, selectionActions: sel, searchPlaceholder: 'Search tag, serial, item, staff, room…',
    server: { url: BASE + 'assets/list', params: function () { return { status: $('#fS').value, building: $('#fB').value, room: $('#fR').value, category: $('#fC').value, item: $('#fI').value, staff: $('#fU').value }; } },
    onRowClick: function (r) { open(r.id); },
    columns: [
      { key: 'tag', label: 'Tag', primary: true, render: function (r) { return '<span class="iv-tag">' + esc(r.tag) + '</span>' + (r.serial_no ? '<div class="iv-small iv-muted">S/N ' + esc(r.serial_no) + '</div>' : ''); } },
      { key: 'item', label: 'Item', render: function (r) { return '<b>' + esc(r.item) + '</b><div class="iv-small iv-muted">' + esc(r.category || '') + '</div>'; } },
      { key: 'status', label: 'Status', render: function (r) { return INV.status(r.status) + (r.request ? '<div><span class="iv-req">' + (r.request === 'return' ? 'Return asked' : 'Problem reported') + '</span></div>' : ''); } },
      { key: 'staff', label: 'With', render: function (r) { return r.staff ? '<b>' + esc(r.staff) + '</b>' : '<span class="iv-muted">—</span>'; } },
      { key: 'room', label: 'Building · room', render: function (r) { return r.room ? esc(r.room) : '<span class="iv-muted">—</span>'; } },
      { key: 'condition', label: 'Condition', hideOnMobile: true },
      { key: 'cost', label: 'Cost', hideOnMobile: true, render: function (r) { return INV.money(r.cost) + (r.warranty_till ? '<div class="iv-small ' + (r.warranty_till < today ? 'iv-muted' : '') + '">Warranty ' + INV.date(r.warranty_till) + '</div>' : ''); } }
    ] });
  ['#fS', '#fB', '#fR', '#fC', '#fI', '#fU'].forEach(function (s) { $(s).onchange = function () { if (s === '#fB') { var b = $('#fB').value; [].forEach.call($('#fR').options, function (o) { o.hidden = b && o.dataset.b && o.dataset.b !== b; }); } dt.reload(); }; });
  document.querySelectorAll('[data-st]').forEach(function (t) { t.onclick = function (e) { e.preventDefault(); $('#fS').value = t.dataset.st; dt.reload(); }; });

  function open(id) {
    fetch(BASE + 'assets/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      if (j.error) return U.notify.error(j.error);
      var a = j.asset, acts = Object.keys(FROM).filter(function (k) { return FROM[k].indexOf(a.status) > -1; });
      var d = INV.drawer(a.tag + ' · ' + a.item, INV.status(a.status) + (a.request ? ' <span class="iv-req">' + (a.request === 'return' ? 'Return asked' : 'Problem reported') + '</span>' : ''),
        (a.request ? '<div class="iv-li" style="border-color:var(--c-orange)"><span><b>' + (a.request === 'return' ? esc(a.staff) + ' wants to return this' : esc(a.staff) + ' reported a problem') + '</b><small>' + esc(a.request_note || '') + ' · ' + INV.when(a.request_at) + '</small></span><span class="iv-acts">' +
          (a.request === 'return' ? '<button type="button" class="btn btn-brand" data-a="return">Accept return</button>' : '<button type="button" class="btn btn-brand" data-a="maintenance">Send for maintenance</button>') + '<button type="button" class="btn btn-ghost" data-a="reject_request">Decline</button></span></div>' : '') +
        '<div class="iv-kv"><div><small>With</small>' + esc(a.staff || '—') + '</div><div><small>Building · room</small>' + esc(a.room || '—') + '</div><div><small>Serial no.</small>' + esc(a.serial_no || '—') + '</div><div><small>Condition</small>' + esc(a.condition) + '</div>' +
        '<div><small>Cost</small>' + INV.money(a.cost) + '</div><div><small>Acquired</small>' + INV.date(a.acquired_on) + '</div><div><small>Warranty till</small>' + INV.date(a.warranty_till) + '</div><div><small>Repairs so far</small>' + j.maintenance.length + ' · ' + INV.money(j.maint_cost) + '</div>' +
        '<div><small>Purchase</small>' + (a.purchase_no ? '<a href="' + BASE + 'purchases/' + a.purchase_id + '">' + esc(a.purchase_no) + '</a>' + (+a.has_bill ? ' · <a href="' + BASE + 'purchases/' + a.purchase_id + '/bill" target="_blank" rel="noopener">bill</a>' : '') : 'Existing asset') + '</div><div><small>Vendor</small>' + esc(a.vendor || '—') + '</div>' +
        (a.note ? '<div style="grid-column:1/-1"><small>Note</small>' + esc(a.note) + '</div>' : '') + '</div>' +
        '<div class="iv-acts">' + acts.map(function (k) { return '<button type="button" class="btn btn-ghost" data-a="' + k + '"' + (k === 'scrap' || k === 'dispose' ? ' style="color:var(--c-red)"' : '') + '>' + LABEL[k] + '</button>'; }).join('') + '</div>' +
        '<div><b>Timeline</b><ul class="iv-tl" style="margin-top:10px">' + j.timeline.map(function (t) {
          var where = [t.from_staff && t.from_staff !== t.staff ? 'from ' + esc(t.from_staff) : '', t.staff ? 'to ' + esc(t.staff) : '', t.from_room && t.from_room !== t.room ? 'from ' + esc(t.from_room) : '', t.room ? (t.staff ? 'in ' : 'to ') + esc(t.room) : ''].filter(Boolean).join(' · ');
          return '<li><b>' + esc(t.label) + '</b>' + (where ? '<small>' + where + '</small>' : '') + (t.note ? '<small>' + esc(t.note) + '</small>' : '') + (+t.amount ? '<small>' + INV.money(t.amount) + '</small>' : '') + '<small>' + INV.when(t.created_at) + ' · by ' + esc(t.by_name || '') + '</small></li>';
        }).join('') + '</ul></div>');
      d.addEventListener('click', function (e) {
        var b = e.target.closest('[data-a]'); if (!b) return;
        var k = b.dataset.a;
        if (k === 'reject_request') return ewtPost(BASE + 'assets/act', { action: k, 'ids[]': [a.id] }).then(function (x) { if (x.error) return U.notify.error(x.error); U.notify.success(x.message); dt.reload(false); open(a.id); });
        if (k === 'issue') { INV.close(); }
        run(k, [a], function () { open(a.id); });
      });
    });
  }
  $('#bAdd').onclick = function () {
    if (!ITEMS.length) return U.notify.error('Add an asset item first (Items → Add item → Asset).');
    INV.ask('Add assets the school already has', [
      { name: 'item_id', label: 'Item', type: 'select', options: INV.opts(ITEMS, '', function (i) { return i.name; }), full: false },
      { name: 'qty', label: 'How many', type: 'number', min: 1, value: 1, full: false },
      { name: 'place', label: 'They are', type: 'select', full: false, options: '<option value="room">Placed in a room (in use)</option><option value="store">Kept in a store</option>' },
      { name: 'room_id', label: 'Room / store', type: 'select', full: false, options: roomOpts(ROOMS, '', 'Choose…') },
      { name: 'condition', label: 'Condition', type: 'select', full: false, options: '<option>Good</option><option>New</option><option>Fair</option><option>Poor</option>' },
      { name: 'cost', label: 'Cost each (₹, optional)', type: 'number', step: '0.01', min: 0, full: false },
      { name: 'acquired_on', label: 'Bought on (optional)', type: 'date', full: false },
      { name: 'warranty_till', label: 'Warranty till (optional)', type: 'date', full: false },
      { name: 'serials', label: 'Serial numbers (optional, one per line)', type: 'textarea' }
    ], 'Add & make tags').then(function (v) { if (v) ewtPost(BASE + 'assets/add', v).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message, { duration: 6000 }); dt.reload(); }); });
  };
  <?php if ($open): ?>open(<?= (int) $open ?>);<?php endif ?>
})();
</script>
<?= $this->endSection() ?>
