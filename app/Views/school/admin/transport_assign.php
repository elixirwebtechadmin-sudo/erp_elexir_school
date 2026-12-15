<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.tiles{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:12px}@media(max-width:1000px){.tiles{grid-template-columns:repeat(3,minmax(0,1fr))}}
.tile{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2);cursor:pointer;text-align:left;font:inherit;color:var(--ink)}
.tile small{display:block;color:var(--muted);font-size:11.5px;font-weight:600}.tile b{display:block;font-size:20px;margin-top:2px}
.tile.on{border-color:var(--school);box-shadow:0 0 0 2px color-mix(in srgb,var(--school) 25%,transparent)}
.tile.warn b{color:var(--c-amber)}
.achips{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;font-size:12px}
.achips span{padding:3px 9px;border-radius:99px;background:var(--surface-2);border:1px solid var(--line)}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.cs{min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 6px;background:var(--surface);color:var(--ink);font:inherit;font-size:12px;max-width:150px}
.cs.yes{border-color:var(--c-green);background:color-mix(in srgb,var(--c-green) 10%,var(--surface))}
.cs.need{border-color:var(--c-amber);border-style:dashed}
.cs:disabled{opacity:.45}
tr.saving{opacity:.5;pointer-events:none}
.bulk{display:none;position:sticky;bottom:12px;z-index:6;margin-top:12px;padding:12px 14px;border-radius:14px;background:var(--surface);border:1px solid var(--school);box-shadow:0 8px 30px rgba(0,0,0,.12);gap:10px;flex-wrap:wrap;align-items:center}
.bulk.on{display:flex}
.bulk .grp{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.rc{width:17px;height:17px;accent-color:var(--school)}
</style>
<section class="page-head">
  <div><h1>Assign students</h1><p>Turn transport on, choose the area, the start and end month, and the pickup and drop bus. Each change saves straight away and the transport fee is billed for those months.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/report', 'attr') ?>"><?= ic('report') ?>Transport students</a></div>
</section>
<?php if (! $head || ! $areas || ! array_filter($areas, static fn ($a) => $a['fee'] > 0)): ?>
<p class="small" style="padding:10px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,transparent)">Before assigning: <?= ! $head ? 'create the <a class="linkbtn" href="' . esc($base . '/transport/fee-head', 'attr') . '">transport fee head</a>, ' : '' ?>add <a class="linkbtn" href="<?= esc($base . '/transport/areas', 'attr') ?>">areas</a> and their <a class="linkbtn" href="<?= esc($base . '/transport/area-fees', 'attr') ?>">monthly fee</a>.</p>
<?php endif ?>
<section class="card blue">
  <div class="tiles" id="tiles">
    <button type="button" class="tile on" data-st=""><small>All students</small><b data-k="total">…</b></button>
    <button type="button" class="tile" data-st="with"><small>With transport</small><b data-k="with">…</b></button>
    <button type="button" class="tile" data-st="without"><small>Without</small><b data-k="without">…</b></button>
    <button type="button" class="tile warn" data-st="no_area"><small>No area</small><b data-k="no_area">…</b></button>
    <button type="button" class="tile warn" data-st="no_month"><small>No start month</small><b data-k="no_month">…</b></button>
    <button type="button" class="tile warn" data-st="no_bus"><small>Bus not set</small><b data-k="no_bus">…</b></button>
  </div>
  <div class="achips" id="achips"></div>
  <div id="filters" style="display:flex;gap:8px;flex-wrap:wrap">
    <select id="fCls" class="dd" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select>
    <select id="fArea" class="dd" aria-label="Area"><option value="">All areas</option><?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>"><?= esc($a['name']) ?></option><?php endforeach ?></select>
    <select id="fTrip" class="dd" aria-label="Bus trip"><option value="">All buses</option><?php foreach ($trips as $t): ?><option value="<?= $t['id'] ?>"><?= esc(($t['dir'] === 'pickup' ? '↑ ' : '↓ ') . $t['label']) ?></option><?php endforeach ?></select>
    <input type="hidden" id="fSt" value="">
  </div>
  <div id="asTable"></div>
  <div class="bulk" id="bulk" role="region" aria-label="Bulk update">
    <b id="bCount">0 selected</b>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" id="bAll" class="rc"> All <span id="bAllN">0</span> matching the filters</label>
    <select id="bAct" class="dd" aria-label="Bulk action"><option value="update">Set area &amp; months</option><option value="end_only">Change end month only</option><option value="bus">Set pickup / drop bus</option><option value="stop">Stop transport</option></select>
    <span class="grp" data-for="update"><select id="bArea" class="dd" aria-label="Area"><option value="">Keep each student’s area</option><?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>" <?= $a['fee'] > 0 ? '' : 'disabled' ?>><?= esc($a['name']) ?><?= $a['fee'] > 0 ? ' · ₹' . (float) $a['fee'] : ' (no fee)' ?></option><?php endforeach ?></select></span>
    <span class="grp" data-for="update"><select id="bStart" class="dd" aria-label="Start month"></select></span>
    <span class="grp" data-for="update end_only stop"><select id="bEnd" class="dd" aria-label="End month"></select></span>
    <span class="grp" data-for="bus"><select id="bPick" class="dd" aria-label="Pickup bus"><option value="">Pickup: keep</option><?php foreach ($trips as $t): if ($t['dir'] !== 'pickup') { continue; } ?><option value="<?= $t['id'] ?>"><?= esc($t['label']) ?></option><?php endforeach ?></select>
      <select id="bDrop" class="dd" aria-label="Drop bus"><option value="">Drop: keep</option><?php foreach ($trips as $t): if ($t['dir'] !== 'drop') { continue; } ?><option value="<?= $t['id'] ?>"><?= esc($t['label']) ?></option><?php endforeach ?></select></span>
    <button type="button" class="btn btn-brand" id="bGo"><?= ic('check') ?>Apply</button>
    <button type="button" class="btn btn-ghost" id="bClear">Clear</button>
  </div>
</section>

<div class="modal" id="stopModal" role="dialog" aria-modal="true" aria-labelledby="stT">
  <div class="sheet" style="max-width:440px">
    <div class="sheet-head"><h2 id="stT">Stop transport</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <p class="small muted" style="margin:0" id="stName"></p>
    <div class="field"><label for="stEnd">Keep transport fee till</label><select id="stEnd"></select></div>
    <p class="small muted" style="margin:0">Unpaid months after it are removed. Paid months never change.</p>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button type="button" class="btn btn-brand" id="stGo">Stop transport</button></div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var MN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var months = <?= json_encode($months) ?>, areas = <?= json_encode($areas) ?>, trips = <?= json_encode($trips) ?>;
  var base = <?= json_encode($base . '/transport/') ?>, csrfName = <?= json_encode(csrf_token()) ?>, csrf = <?= json_encode(csrf_hash()) ?>;
  var mLabel = function (m) { return MN[m.no] + ' ' + String(m.year).slice(2) + (m.transport ? '' : ' (no transport fee)'); };
  var mOpts = function (sel, first) { return (first ? '<option value="">' + first + '</option>' : '') + months.map(function (m) { return '<option value="' + m.no + '"' + (+sel === m.no ? ' selected' : '') + '>' + mLabel(m) + '</option>'; }).join(''); };
  $('#bStart').innerHTML = mOpts(months[0] && months[0].no, ''); $('#bEnd').innerHTML = mOpts('', 'Till session end');
  $('#stEnd').innerHTML = '<option value="">Remove all unpaid transport fees</option>' + mOpts('', '');
  var rows = {};
  var cell = function (k, r) {
    var on = +r.tr_on === 1, dis = on ? '' : ' disabled', id = r.id;
    if (k === 'tr') return '<select class="cs' + (on ? ' yes' : '') + '" data-row="' + id + '" data-k="tr" aria-label="Transport for ' + esc(r.name) + '"><option value="0">No</option><option value="1"' + (on ? ' selected' : '') + '>Yes</option></select>';
    if (k === 'area') return '<select class="cs' + (on && !r.area_id ? ' need' : '') + '" data-row="' + id + '" data-k="area_id"' + dis + ' aria-label="Area"><option value="">Choose area</option>' +
      areas.map(function (a) { return '<option value="' + a.id + '"' + (+r.area_id === a.id ? ' selected' : '') + (a.fee > 0 || +r.area_id === a.id ? '' : ' disabled') + '>' + esc(a.name) + (a.fee > 0 ? ' · ₹' + a.fee : ' (no fee)') + '</option>'; }).join('') + '</select>';
    if (k === 'start') return '<select class="cs' + (on && r.area_id && !r.start_month ? ' need' : '') + '" data-row="' + id + '" data-k="start_month"' + dis + ' aria-label="Start month">' + mOpts(r.start_month, 'Start month') + '</select>';
    if (k === 'end') return '<select class="cs" data-row="' + id + '" data-k="end_month"' + (on || r.end_month ? '' : ' disabled') + ' aria-label="End month">' + mOpts(r.end_month, 'Till session end') + '</select>';
    var dir = k === 'pick' ? 'pickup' : 'drop', cur = k === 'pick' ? r.pickup_trip_id : r.drop_trip_id;
    var list = trips.filter(function (t) { return t.dir === dir && t.areas.indexOf(+r.area_id) > -1; });
    return '<select class="cs' + (on && r.area_id && !cur ? ' need' : '') + '" data-row="' + id + '" data-k="' + (k === 'pick' ? 'pickup_trip_id' : 'drop_trip_id') + '"' + (on && r.area_id ? '' : ' disabled') + ' aria-label="' + (k === 'pick' ? 'Pickup' : 'Drop') + ' bus">' +
      '<option value="">' + (r.area_id && !list.length ? 'No bus to this area' : (k === 'pick' ? 'Pickup bus' : 'Drop bus')) + '</option>' + list.map(function (t) { return '<option value="' + t.id + '"' + (+cur === t.id ? ' selected' : '') + '>' + esc(t.label) + '</option>'; }).join('') + '</select>';
  };
  var sel = {};
  var col = function (k, label, more) { return Object.assign({ key: k, label: label, sortable: false, render: function (r) { rows[r.id] = r; return '<span data-cell="' + k + '-' + r.id + '">' + cell(k, r) + '</span>'; }, exportValue: function () { return ''; }, export: false }, more || {}); };
  var dt = new U.DataTable('#asTable', { title: 'Transport students', filename: 'transport-assign', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., father, phone…',
    server: { url: base + 'assign/list', params: function () { return { class: $('#fCls').value, area: $('#fArea').value, trip: $('#fTrip').value, status: $('#fSt').value }; } },
    columns: [
      { key: 'chk', label: '', sortable: false, export: false, render: function (r) { return '<input type="checkbox" class="rc" data-chk="' + r.id + '"' + (sel[r.id] ? ' checked' : '') + ' aria-label="Select ' + esc(r.name) + '">'; } },
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<a class="linkbtn" href="' + base + 'student/' + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.class_name + '-' + r.section) + ' · ' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'father_name', label: 'Father', hideOnMobile: true, sortable: false, render: function (r) { return esc(r.father_name || '—') + (r.father_phone ? '<div class="small muted">' + esc(r.father_phone) + '</div>' : ''); }, exportValue: function (r) { return r.father_name || ''; } },
      col('tr', 'Transport'), col('area', 'Area'), col('start', 'Start month'), col('end', 'End month'), col('pick', 'Pickup bus'), col('drop', 'Drop bus')
    ] });
  var redraw = function (id) { var r = rows[id]; ['tr', 'area', 'start', 'end', 'pick', 'drop'].forEach(function (k) { var c = document.querySelector('[data-cell="' + k + '-' + id + '"]'); if (c) c.innerHTML = cell(k, r); }); };
  var summary = function () {
    var q = new URLSearchParams({ class: $('#fCls').value, area: $('#fArea').value, trip: $('#fTrip').value }).toString();
    fetch(base + 'assign/summary?' + q, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      j.without = j.total - j.with; document.querySelectorAll('#tiles [data-k]').forEach(function (b) { b.textContent = (+j[b.dataset.k]).toLocaleString('en-IN'); });
      $('#achips').innerHTML = j.areas.length ? '<span class="muted" style="border:0;background:none;padding-left:0">By area:</span>' + j.areas.map(function (a) { return '<span>' + esc(a.name) + ' <b>' + a.n + '</b></span>'; }).join('') : '';
    });
  };
  var reload = function () { dt.reload(); summary(); };
  ['#fCls', '#fArea', '#fTrip'].forEach(function (s) { $(s).onchange = reload; });
  document.querySelectorAll('#tiles [data-st]').forEach(function (t) { t.onclick = function () { $('#fSt').value = t.dataset.st; document.querySelectorAll('#tiles .tile').forEach(function (x) { x.classList.toggle('on', x === t); }); dt.reload(); }; });
  var post = function (url, data) {
    var fd = new FormData(); fd.append(csrfName, csrf); for (var k in data) fd.append(k, data[k] == null ? '' : data[k]);
    return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (j) { csrf = j.csrf || csrf; return j; });
  };
  var save = function (id, data) {
    var tr = document.querySelector('[data-row="' + id + '"]'); tr = tr && tr.closest('tr'); if (tr) tr.classList.add('saving');
    return post(base + 'assign/' + id, data).then(function (j) {
      if (tr) tr.classList.remove('saving');
      if (j.error) { U.notify.error(j.error); redraw(id); return; }
      var r = rows[id]; r.tr_on = j.row.status; ['area_id', 'start_month', 'end_month', 'pickup_trip_id', 'drop_trip_id'].forEach(function (k) { r[k] = j.row[k]; }); redraw(id);
      U.notify.success(j.message); summary();
    }).catch(function () { if (tr) tr.classList.remove('saving'); redraw(id); U.notify.error('Not saved. Check your connection.'); });
  };
  var stopId = null;
  document.addEventListener('change', function (e) {
    var s = e.target;
    if (s.dataset.chk) { sel[s.dataset.chk] = s.checked; if (!s.checked) delete sel[s.dataset.chk]; bulkUi(); return; }
    if (!s.dataset.row) return;
    var id = s.dataset.row, k = s.dataset.k;
    if (k === 'tr') {
      if (s.value === '0') { stopId = id; $('#stName').textContent = rows[id].name; $('#stEnd').value = rows[id].end_month || ''; openModal('stopModal'); redraw(id); return; }
      save(id, { status: 1 }); return;
    }
    var d = {}; d[k] = s.value; save(id, d);
  });
  $('#stGo').onclick = function () { document.getElementById('stopModal').classList.remove('open'); if (stopId) save(stopId, { status: 0, end_month: $('#stEnd').value }); stopId = null; };
  // ---- bulk
  var count = function () { return Object.keys(sel).length; };
  var bulkUi = function () {
    var n = count(), all = $('#bAll').checked; $('#bulk').classList.toggle('on', n > 0 || all);
    $('#bCount').textContent = all ? 'All matching' : n + ' selected'; $('#bAllN').textContent = (dt._serverTotal || 0).toLocaleString('en-IN');
    var a = $('#bAct').value; document.querySelectorAll('#bulk [data-for]').forEach(function (g) { g.style.display = g.dataset.for.split(' ').indexOf(a) > -1 ? '' : 'none'; });
    $('#bEnd').options[0].text = a === 'stop' ? 'Remove all unpaid' : 'Till session end';
  };
  $('#bAct').onchange = bulkUi; $('#bAll').onchange = bulkUi;
  $('#bClear').onclick = function () { sel = {}; $('#bAll').checked = false; document.querySelectorAll('[data-chk]').forEach(function (c) { c.checked = false; }); bulkUi(); };
  $('#bGo').onclick = function () {
    var a = $('#bAct').value, all = $('#bAll').checked, n = all ? (dt._serverTotal || 0) : count();
    var words = { update: 'set area and months for', end_only: 'change the end month of', bus: 'set the bus for', stop: 'stop transport for' }[a];
    U.confirm({ title: 'Update ' + n.toLocaleString('en-IN') + ' student' + (n === 1 ? '' : 's') + '?', text: 'This will ' + words + ' ' + (all ? 'every student matching the filters and search' : 'the selected students') + ', and update their transport fees. Paid months are not changed.', confirmText: 'Apply' }).then(function (ok) {
      if (!ok) return; $('#bGo').disabled = true;
      var q = (document.querySelector('#asTable input[type=search]') || {}).value || '';
      post(base + 'assign/bulk', { action: a, apply_all: all ? 1 : 0, ids: Object.keys(sel).join(','), area_id: $('#bArea').value, start_month: $('#bStart').value, end_month: $('#bEnd').value,
        pickup_trip_id: $('#bPick').value, drop_trip_id: $('#bDrop').value, class: $('#fCls').value, area: $('#fArea').value, trip: $('#fTrip').value, status: $('#fSt').value, q: q })
        .then(function (j) { $('#bGo').disabled = false; if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); $('#bClear').click(); reload(); })
        .catch(function () { $('#bGo').disabled = false; U.notify.error('Bulk update failed. Nothing may have changed; reload and check.'); });
    });
  };
  dt.on('load', bulkUi); summary(); bulkUi();
})();
</script>
<?= $this->endSection() ?>
