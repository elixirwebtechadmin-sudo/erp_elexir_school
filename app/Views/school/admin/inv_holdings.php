<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hd{display:grid;grid-template-columns:320px minmax(0,1fr);gap:14px;align-items:start}
@media (max-width:900px){.hd{grid-template-columns:minmax(0,1fr)}}
.hd-side{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:12px;display:grid;gap:10px;position:sticky;top:12px;max-height:calc(100vh - 40px);overflow:hidden;grid-template-rows:auto auto minmax(0,1fr)}
@media (max-width:900px){.hd-side{position:static;max-height:none}}
.hd-list{overflow-y:auto;display:grid;gap:4px;align-content:start;max-height:60vh}
.hd-g{font-size:11.5px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;padding:8px 4px 2px}
.hd-it{display:flex;justify-content:space-between;gap:8px;align-items:center;border:0;background:transparent;text-align:left;padding:8px 10px;border-radius:10px;cursor:pointer;color:inherit;font:inherit;width:100%}
.hd-it:hover{background:var(--surface-2)}.hd-it.on{background:color-mix(in srgb,var(--brand,#7a4f00) 12%,transparent);font-weight:700}
.hd-it small{color:var(--muted);font-size:11.5px;white-space:nowrap}.hd-it.off{opacity:.55}
.hd-main{min-width:0;background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:14px;display:grid;gap:12px;min-height:300px}
.hd-chips{display:flex;gap:6px;flex-wrap:wrap}.hd-chips button{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:5px 12px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;color:inherit}
.hd-chips button.on{background:var(--brand,#7a4f00);color:#fff;border-color:var(--brand,#7a4f00)}
.hd-t{width:100%;border-collapse:collapse;font-size:13px}.hd-t th,.hd-t td{text-align:left;padding:8px 6px;border-bottom:1px solid var(--line);vertical-align:top}.hd-t th{font-size:11px;color:var(--muted);text-transform:uppercase}
.hd-wrap{overflow-x:auto;max-width:100%}.hd-main>*{min-width:0}.hd-side{min-width:0}.hd-sec h3{margin:6px 0 6px;font-size:14.5px}
@media print{.hd-side,.page-actions,.hd-chips,.hd-tools{display:none!important}.hd{display:block}}
</style>
<section class="page-head">
  <div><h1>Room &amp; staff holdings</h1><p>Pick a room or store to see everything in it (assets, stock kept there, consumables given to it), or a staff member to see what they hold. Filter by category and type to find things fast.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-ghost" onclick="window.print()">Print</button></div>
</section>
<div class="hd">
  <aside class="hd-side">
    <div class="iv-seg"><label><input type="radio" name="hdT" value="room" checked>Rooms &amp; stores</label><label><input type="radio" name="hdT" value="staff">Staff</label></div>
    <input type="search" id="hdFind" placeholder="Search…" aria-label="Search rooms or staff">
    <div class="hd-list" id="hdList"></div>
  </aside>
  <section class="hd-main" id="hdMain"><div class="iv-empty">Choose a room, store or staff member.</div></section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var esc = INV.esc, $ = function (s) { return document.querySelector(s); };
  var ROOMS = <?= $J($rooms) ?>, STAFF = <?= $J($staff) ?>, BASE = <?= $J($base . '/inv/') ?>, OPEN = <?= $J($open) ?>;
  var cur = null, data = null, type = 'all', cat = '', q = '';
  function T() { return document.querySelector('input[name=hdT]:checked').value; }
  function drawList() {
    var f = $('#hdFind').value.trim().toLowerCase(), t = T(), h = '', last = '';
    if (t === 'room') {
      ROOMS.filter(function (r) { return !f || r.label.toLowerCase().indexOf(f) > -1; }).forEach(function (r) {
        if (r.building !== last) { h += '<div class="hd-g">' + esc(r.building) + '</div>'; last = r.building; }
        var n = r.assets + r.cons + r.stock;
        h += '<button type="button" class="hd-it' + (cur && cur.t === 'room' && cur.id === r.id ? ' on' : '') + (r.active ? '' : ' off') + '" data-t="room" data-id="' + r.id + '"><span>' + esc(r.name) + (r.store_kind ? ' <span class="iv-small" style="color:var(--c-blue)">· ' + (r.store_kind === 'primary' ? 'Primary store' : 'Temp. store') + '</span>' : '') + '</span><small>' + (n ? (r.assets ? r.assets + ' assets' : '') + (r.stock ? (r.assets ? ' · ' : '') + r.stock + ' stock' : '') + (r.cons ? ((r.assets || r.stock) ? ' · ' : '') + r.cons + ' issued' : '') : '—') + '</small></button>';
      });
    } else {
      STAFF.filter(function (s) { return (!f || s.name.toLowerCase().indexOf(f) > -1) && (s.active || s.assets || s.cons); }).forEach(function (s) {
        h += '<button type="button" class="hd-it' + (cur && cur.t === 'staff' && cur.id === s.id ? ' on' : '') + (s.active ? '' : ' off') + '" data-t="staff" data-id="' + s.id + '"><span>' + esc(s.name) + '<br><small>' + esc(s.des || '') + '</small></span><small>' + (s.assets || s.cons ? (s.assets ? s.assets + ' assets' : '') + (s.cons ? (s.assets ? ' · ' : '') + s.cons + ' consumable' : '') : '—') + '</small></button>';
      });
    }
    $('#hdList').innerHTML = h || '<div class="iv-muted iv-small" style="padding:10px">' + (t === 'room' ? 'No rooms yet – add them in Buildings & Rooms.' : 'No staff match.') + '</div>';
  }
  document.querySelectorAll('input[name=hdT]').forEach(function (r) { r.onchange = drawList; });
  $('#hdFind').oninput = drawList;
  $('#hdList').addEventListener('click', function (e) { var b = e.target.closest('[data-t]'); if (b) load(b.dataset.t, +b.dataset.id); });
  function load(t, id) {
    cur = { t: t, id: id }; drawList(); $('#hdMain').innerHTML = '<div class="iv-empty">Loading…</div>';
    try { history.replaceState(null, '', location.pathname + '?t=' + t + '&id=' + id); } catch (e) {}
    fetch(BASE + 'holdings/data?t=' + t + '&id=' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) { data = j; type = 'all'; cat = ''; q = ''; draw(); });
  }
  function draw() {
    var t = cur.t, who = t === 'room' ? ROOMS.filter(function (r) { return r.id === cur.id; })[0] : STAFF.filter(function (s) { return s.id === cur.id; })[0];
    var cats = []; [].concat(data.assets, data.cons, data.stock).forEach(function (x) { if (x.category && cats.indexOf(x.category) < 0) cats.push(x.category); }); cats.sort();
    var ok = function (x) { return (!cat || x.category === cat) && (!q || (x.item + ' ' + (x.tag || '') + ' ' + (x.serial_no || '') + ' ' + (x.staff || '')).toLowerCase().indexOf(q) > -1); };
    var A = data.assets.filter(ok), C = data.cons.filter(ok), S = data.stock.filter(ok), today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    var h = '<div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:flex-start"><div><h2 style="margin:0;font-size:18px">' + esc(t === 'room' ? who.label : who.name) + '</h2><div class="iv-small iv-muted">' +
      (t === 'room' ? esc(who.kind) + (who.store_kind ? ' · ' + (who.store_kind === 'primary' ? 'Primary store' : 'Temporary store') : '') + (data.in_charge ? ' · In charge: ' + esc(data.in_charge) : '') : esc(who.des || '') + (who.value ? ' · assets worth ' + INV.money(who.value) : '')) + '</div></div>' +
      '<div class="iv-acts hd-tools"><a class="btn btn-ghost" href="' + BASE + 'issue' + (t === 'room' ? '?to=room' : '') + '">Issue more</a><a class="btn btn-ghost" href="' + BASE + 'assets?' + t + '=' + cur.id + '">In asset register</a></div></div>' +
      '<div class="hd-chips">' + [['all', 'All'], ['asset', 'Assets (' + data.assets.length + ')'], ['stock', 'Stock kept here (' + data.stock.length + ')'], ['cons', 'Consumables issued (' + data.cons.length + ')']].filter(function (c) { return c[0] !== 'stock' || t === 'room'; }).map(function (c) { return '<button type="button" data-type="' + c[0] + '" class="' + (type === c[0] ? 'on' : '') + '">' + c[1] + '</button>'; }).join('') + '</div>' +
      '<div class="iv-f hd-tools"><div class="field"><select id="hdCat" aria-label="Category"><option value="">All categories</option>' + cats.map(function (c) { return '<option' + (c === cat ? ' selected' : '') + '>' + esc(c) + '</option>'; }).join('') + '</select></div><div class="field" style="flex:1"><input type="search" id="hdQ" placeholder="Find an item, tag or serial…" value="' + esc(q) + '"></div></div>';
    if ((type === 'all' || type === 'stock') && t === 'room' && S.length) {
      h += '<div class="hd-sec"><h3>Stock kept here</h3><div class="hd-wrap"><table class="hd-t"><thead><tr><th>Item</th><th>Category</th><th>Quantity</th><th>Expiry</th><th>Value</th></tr></thead><tbody>' + S.map(function (s) {
        return '<tr><td><b>' + esc(s.item) + '</b></td><td>' + esc(s.category || '—') + '</td><td>' + INV.qty(s.qty) + ' ' + esc(s.unit) + '</td><td>' + (s.expiry ? '<span style="' + (s.expiry < today ? 'color:var(--c-red);font-weight:700' : '') + '">' + INV.date(s.expiry) + (s.expiry < today ? ' · expired' : '') + '</span>' : '—') + '</td><td>' + (+s.last_rate ? INV.money(s.qty * s.last_rate) : '—') + '</td></tr>';
      }).join('') + '</tbody></table></div></div>';
    }
    if ((type === 'all' || type === 'asset') && A.length) {
      h += '<div class="hd-sec"><h3>Assets</h3><div class="hd-wrap"><table class="hd-t"><thead><tr><th>Tag</th><th>Item</th><th>Status</th><th>' + (t === 'room' ? 'With' : 'Room') + '</th><th>Condition</th><th>Since</th></tr></thead><tbody>' + A.map(function (a) {
        return '<tr><td><a class="iv-tag" href="' + BASE + 'assets?a=' + a.id + '">' + esc(a.tag) + '</a>' + (a.serial_no ? '<div class="iv-small iv-muted">' + esc(a.serial_no) + '</div>' : '') + '</td><td><b>' + esc(a.item) + '</b><div class="iv-small iv-muted">' + esc(a.category || '') + '</div></td><td>' + INV.status(a.status) + (a.request ? ' <span class="iv-req">' + (a.request === 'return' ? 'Return asked' : 'Problem') + '</span>' : '') + '</td><td>' + esc((t === 'room' ? a.staff : a.room) || '—') + '</td><td>' + esc(a.condition) + '</td><td class="iv-small">' + INV.date(a.since) + '</td></tr>';
      }).join('') + '</tbody></table></div></div>';
    }
    if ((type === 'all' || type === 'cons') && C.length) {
      h += '<div class="hd-sec"><h3>Consumables issued</h3><div class="hd-wrap"><table class="hd-t"><thead><tr><th>Item</th><th>Issued</th><th>Returned · consumed</th><th>Still held</th><th>On</th></tr></thead><tbody>' + C.map(function (c) {
        var hold = c.qty - c.returned_qty - c.consumed_qty;
        return '<tr><td><b>' + esc(c.item) + '</b><div class="iv-small iv-muted">' + esc(c.purpose || c.category || '') + '</div></td><td>' + INV.qty(c.qty) + ' ' + esc(c.unit) + '</td><td>' + INV.qty(c.returned_qty) + ' · ' + INV.qty(c.consumed_qty) + (+c.pending_return ? ' <span class="iv-req">' + INV.qty(c.pending_return) + ' return waiting</span>' : '') + '</td><td><b>' + INV.qty(hold) + '</b> ' + esc(c.unit) + '</td><td class="iv-small">' + INV.date(c.issued_at) + '</td></tr>';
      }).join('') + '</tbody></table></div></div>';
    }
    if (!(A.length || C.length || S.length)) h += '<div class="iv-empty">' + (q || cat ? 'Nothing matches.' : 'Nothing here yet.') + '</div>';
    $('#hdMain').innerHTML = h;
    var c = $('#hdCat'); if (c) c.onchange = function () { cat = c.value; draw(); };
    var s = $('#hdQ'); if (s) { s.oninput = function () { q = s.value.trim().toLowerCase(); var pos = s.selectionStart; draw(); var n = $('#hdQ'); n.focus(); n.setSelectionRange(pos, pos); }; }
    document.querySelectorAll('[data-type]').forEach(function (b) { b.onclick = function () { type = b.dataset.type; draw(); }; });
  }
  if (OPEN.t === 'staff') document.querySelector('input[name=hdT][value=staff]').checked = true;
  drawList();
  if (OPEN.id) load(OPEN.t === 'staff' ? 'staff' : 'room', OPEN.id);
})();
</script>
<?= $this->endSection() ?>
