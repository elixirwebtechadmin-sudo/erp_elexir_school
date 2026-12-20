<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.is-who{display:grid;grid-template-columns:auto minmax(0,1fr) minmax(0,1fr);gap:12px 14px;align-items:end}
.is-who>.field{display:flex;flex-direction:column;gap:6px;margin:0}
.is-who.room{grid-template-columns:auto minmax(0,1fr)}
@media (max-width:760px){.is-who,.is-who.room{grid-template-columns:minmax(0,1fr)}}
@media (max-width:760px){.is-who{grid-template-columns:minmax(0,1fr)}}
.is-line{border:1px solid var(--line);border-radius:14px;padding:12px;display:grid;gap:10px;background:var(--surface)}
.is-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2fr) auto;gap:10px;align-items:end}
.is-row .field{margin:0}
@media (max-width:640px){.is-row{grid-template-columns:minmax(0,1fr)}}
.is-c{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:10px}.is-c .field{margin:0}
.is-units{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr));gap:6px;max-height:260px;overflow-y:auto;padding:2px}
.is-u{display:flex;gap:8px;align-items:flex-start;border:1px solid var(--line);border-radius:10px;padding:7px 9px;font-size:12.5px;cursor:pointer;margin:0}
.is-u:has(input:checked){border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 8%,transparent)}
.is-u input{width:16px!important;height:16px!important;min-height:0!important;margin:2px 0 0!important;padding:0!important;flex:0 0 auto}
.is-u small{display:block;color:var(--muted)}
.is-x{border:0;background:none;color:var(--c-red);font-size:18px;cursor:pointer;padding:6px 8px}
.is-av{font-size:12px;color:var(--muted)}.is-av b{color:var(--ink)}
</style>
<section class="page-head">
  <div><h1>Issue items</h1><p>Give consumables or assets to a staff member, or place them in a room (e.g. benches in Room 101, a projector in the lab). Consumables come out of the store you pick.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/inv/issues', 'attr') ?>">Issued consumables</a><a class="btn btn-ghost" href="<?= esc($base . '/inv/assets', 'attr') ?>">Asset register</a></div>
</section>
<form id="isForm" novalidate>
<section class="card" style="margin-bottom:14px">
  <div class="is-who">
    <div class="field"><span style="font-size:12.5px;font-weight:600;color:var(--ink-2)">Issue to</span><div class="iv-seg" role="radiogroup" aria-label="Issue to"><label><input type="radio" name="to" value="staff" checked>Staff</label><label><input type="radio" name="to" value="room">Room</label></div></div>
    <div class="field" id="wStaff"><label for="isStaff">Staff member</label><select id="isStaff"><option value="">Choose…</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?><?= $s['des'] ? ' · ' . esc($s['des']) : '' ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="isRoom" id="isRoomLab">Where it will be used (optional)</label><select id="isRoom"><option value="">—</option><?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>"><?= esc($r['label']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="grid-column:1/-1"><label for="isWhy">Purpose / note (optional)</label><input id="isWhy" maxlength="255" placeholder="e.g. For Class 5 board work, Science exhibition"></div>
  </div>
</section>
<section class="card" style="margin-bottom:14px">
  <div class="card-head"><h2>Items</h2><div class="field" style="margin:0 0 0 auto;min-width:180px"><select id="isCat" aria-label="Filter items by category"><option value="">All categories</option></select></div></div>
  <div class="iv-list" id="isLines"></div>
  <div><button type="button" class="btn btn-ghost" id="isAdd"><?= ic('plus') ?>Add item</button></div>
</section>
<div style="display:flex;justify-content:flex-end"><button type="submit" class="btn btn-brand" id="isGo">Issue</button></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s, r) { return (r || document).querySelector(s); };
  var ITEMS = <?= $J($items) ?>, ASSETS = <?= $J($assets) ?>, STOCK = <?= $J($stock) ?>, STORES = <?= $J($stores) ?>, ROOMS = <?= $J($rooms) ?>, BASE = <?= $J($base . '/inv/') ?>, n = 0;
  var roomLabel = function (id) { var r = ROOMS.filter(function (x) { return +x.id === +id; })[0]; return r ? r.label : ''; };
  var cats = []; ITEMS.forEach(function (i) { if (i.category && cats.indexOf(i.category) < 0) cats.push(i.category); }); cats.sort();
  $('#isCat').innerHTML += cats.map(function (c) { return '<option>' + esc(c) + '</option>'; }).join('');
  function avail(i) { if (i.type === 'asset') return ASSETS.filter(function (a) { return +a.item_id === +i.id; }).length; var s = STOCK[i.id] || {}; return Object.keys(s).reduce(function (t, k) { return t + s[k].q; }, 0); }
  function itemOpts() {
    var c = $('#isCat').value, list = ITEMS.filter(function (i) { return !c || i.category === c; });
    var g = function (t, lab) { return '<optgroup label="' + lab + '">' + list.filter(function (i) { return i.type === t; }).map(function (i) { var a = avail(i); return '<option value="' + i.id + '"' + (a ? '' : ' disabled') + '>' + esc(i.name) + ' — ' + (t === 'asset' ? a + ' available' : INV.qty(a) + ' ' + esc(i.unit) + ' in stores') + '</option>'; }).join('') + '</optgroup>'; };
    return '<option value="">Choose item…</option>' + g('consumable', 'Consumables') + g('asset', 'Assets');
  }
  function addLine() {
    var k = ++n, d = document.createElement('div'); d.className = 'is-line';
    d.innerHTML = '<div class="is-row"><div class="field"><label for="ii' + k + '">Item</label><select id="ii' + k + '" data-item>' + itemOpts() + '</select></div><div data-body class="is-av">Choose an item to see what’s available.</div><button type="button" class="is-x" data-rm aria-label="Remove">✕</button></div><div data-units></div>';
    $('#isLines').appendChild(d);
  }
  function body(line) {
    var it = ITEMS.filter(function (i) { return +i.id === +$('[data-item]', line).value; })[0], b = $('[data-body]', line), u = $('[data-units]', line); u.innerHTML = '';
    if (!it) { b.innerHTML = 'Choose an item to see what’s available.'; return; }
    if (it.type === 'consumable') {
      var s = STOCK[it.id] || {}, st = STORES.filter(function (x) { return s[x.id]; });
      if (!st.length) { b.innerHTML = '<span style="color:var(--c-red)">Out of stock in every store.</span>'; return; }
      b.innerHTML = '<div class="is-c"><div class="field"><label>From store</label><select data-from>' + st.map(function (x) { return '<option value="' + x.id + '">' + esc(x.label) + ' — ' + INV.qty(s[x.id].q) + ' ' + esc(it.unit) + (s[x.id].exp ? ' · exp ' + INV.date(s[x.id].exp) : '') + '</option>'; }).join('') + '</select></div>' +
        '<div class="field"><label>Quantity (' + esc(it.unit) + ')</label><input type="number" data-qty min="0" step="0.01"></div></div>';
    } else {
      var list = ASSETS.filter(function (a) { return +a.item_id === +it.id; });
      b.innerHTML = '<div class="is-c"><div class="field"><label>Search tag / serial</label><input data-find placeholder="Type to filter"></div><div class="field"><label>Pick first</label><div style="display:flex;gap:6px"><input type="number" data-n min="1" max="' + list.length + '" placeholder="N"><button type="button" class="btn btn-ghost" data-pick>Tick</button></div></div></div>';
      u.innerHTML = '<div class="is-units">' + list.map(function (a) { return '<label class="is-u" data-s="' + esc((a.tag + ' ' + (a.serial_no || '')).toLowerCase()) + '"><input type="checkbox" value="' + a.id + '"><span><b>' + esc(a.tag) + '</b><small>' + (a.serial_no ? 'S/N ' + esc(a.serial_no) + ' · ' : '') + INV.statusText(a.status) + (a.room_id ? ' · ' + esc(roomLabel(a.room_id)) : '') + ' · ' + esc(a.condition) + '</small></span></label>'; }).join('') + '</div>';
    }
  }
  $('#isLines').addEventListener('change', function (e) { if (e.target.matches('[data-item]')) body(e.target.closest('.is-line')); });
  $('#isLines').addEventListener('input', function (e) {
    if (!e.target.matches('[data-find]')) return; var q = e.target.value.trim().toLowerCase();
    e.target.closest('.is-line').querySelectorAll('.is-u').forEach(function (l) { l.hidden = q && l.dataset.s.indexOf(q) < 0; });
  });
  $('#isLines').addEventListener('click', function (e) {
    var l = e.target.closest('.is-line');
    if (e.target.closest('[data-rm]')) { l.remove(); if (!$('.is-line')) addLine(); }
    if (e.target.closest('[data-pick]')) { var k = +$('[data-n]', l).value || 0; l.querySelectorAll('.is-u:not([hidden]) input').forEach(function (c, i) { c.checked = i < k; }); }
  });
  $('#isCat').onchange = function () { document.querySelectorAll('[data-item]').forEach(function (s) { if (!s.value) s.innerHTML = itemOpts(); }); };
  $('#isAdd').onclick = addLine;
  function syncTo() { var st = document.querySelector('input[name=to]:checked').value === 'staff'; $('#wStaff').hidden = !st; document.querySelector('.is-who').classList.toggle('room', !st); $('#isRoom').options[0].textContent = st ? '—' : 'Choose room…'; $('#isRoomLab').textContent = st ? 'Where it will be used (optional)' : 'Room'; }
  document.querySelectorAll('input[name=to]').forEach(function (r) { r.onchange = syncTo; });
  $('#isForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var to = document.querySelector('input[name=to]:checked').value, lines = [], bad = null;
    document.querySelectorAll('.is-line').forEach(function (l) {
      var id = $('[data-item]', l).value; if (!id) return;
      var it = ITEMS.filter(function (i) { return +i.id === +id; })[0];
      if (it.type === 'consumable') { if (!$('[data-qty]', l)) return; lines.push({ item_id: id, qty: $('[data-qty]', l).value, from: $('[data-from]', l).value }); if (!(+$('[data-qty]', l).value > 0)) bad = 'Enter the quantity of ' + it.name + '.'; }
      else { var ids = [].map.call(l.querySelectorAll('.is-u input:checked'), function (c) { return c.value; }); if (!ids.length) bad = 'Tick which ' + it.name + ' to issue.'; lines.push({ item_id: id, assets: ids }); }
    });
    if (bad) return U.notify.error(bad);
    if (!lines.length) return U.notify.error('Add at least one item.');
    var b = $('#isGo'); b.disabled = true;
    ewtPost(BASE + 'issue', { to: to, staff_id: $('#isStaff').value, room_id: $('#isRoom').value, purpose: $('#isWhy').value, lines: JSON.stringify(lines) }).then(function (j) {
      b.disabled = false; if (j.error) return U.notify.error(j.error);
      U.notify.success(j.message, { duration: 6000 }); setTimeout(function () { location.reload(); }, 1600);
    }).catch(function () { b.disabled = false; U.notify.error('Could not issue. Please try again.'); });
  });
  addLine();
  <?php if ($pre): ?>(function () { var a = ASSETS.filter(function (x) { return +x.id === <?= (int) $pre ?>; })[0]; if (!a) return; var s = $('[data-item]'); s.value = a.item_id; body(s.closest('.is-line')); var c = document.querySelector('.is-u input[value="' + a.id + '"]'); if (c) c.checked = true; })();<?php endif ?>
  <?php if ($to === 'room'): ?>document.querySelector('input[name=to][value=room]').click();<?php endif ?>
})();
</script>
<?= $this->endSection() ?>
