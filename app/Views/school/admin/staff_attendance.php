<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $s = $paySettings; ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar input[type=date]{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink)}
.sa-day{font-weight:800;font-size:16px}
.sa-list{display:grid;gap:8px}
.sa-r{border:1.5px solid var(--line);border-radius:14px;background:var(--surface);padding:10px 12px;display:grid;grid-template-columns:minmax(150px,1.2fr) auto minmax(0,1.6fr);gap:10px;align-items:center}
.sa-r.chg{border-color:var(--brand,#7a4f00)}
.sa-r b{font-size:14px}.sa-r small{display:block;color:var(--muted);font-size:12px}
.sa-seg{display:inline-flex;gap:3px;padding:3px;border:1.5px solid var(--line);border-radius:12px;background:var(--surface-2)}
.sa-seg label{margin:0!important;padding:7px 11px!important;border-radius:9px;font-size:13px!important;font-weight:800!important;cursor:pointer;color:var(--ink)!important;display:inline-flex!important;align-items:center}
.sa-seg input{position:absolute;opacity:0;width:1px!important;height:1px!important;min-height:0!important;margin:0!important;padding:0!important}
.sa-seg label:has(input[value=P]:checked){background:var(--c-green);color:#fff!important}.sa-seg label:has(input[value=A]:checked){background:var(--c-red);color:#fff!important}
.sa-seg label:has(input[value=HD]:checked){background:var(--c-orange);color:#fff!important}.sa-seg label:has(input[value=L]:checked){background:var(--c-blue);color:#fff!important}
.sa-more{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.sa-more select,.sa-more input{min-height:38px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;font-size:13px;color:var(--ink)}
.sa-more input.nt{flex:1;min-width:120px}.sa-more input[type=time]{width:110px}
.sa-tags{display:flex;gap:4px;flex-wrap:wrap;margin-top:4px}.sa-tags .pill{font-size:11px}
@media (max-width:860px){.sa-r{grid-template-columns:minmax(0,1fr)}}
.sa-save{position:sticky;bottom:10px;z-index:5;display:flex;justify-content:flex-end;gap:8px;margin-top:12px}
.sa-save .btn{box-shadow:0 6px 20px rgba(0,0,0,.18)}
.sa-off{padding:22px;text-align:center;border:1.5px dashed var(--line);border-radius:14px;color:var(--muted)}
details.sa-set{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:12px 14px;margin-bottom:14px}
details.sa-set summary{cursor:pointer;font-weight:800}
</style>
<section class="page-head">
  <div><h1>Staff attendance</h1><p>Leave already entered shows as Leave; everyone else starts as Present. Change who is absent, on half day or on leave and save. Marking Leave adds to their leave (balance goes down); Absent and half day without a leave type are cut from salary.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" id="bMonth" href="<?= esc($base . '/attendance/staff/month', 'attr') ?>"><?= ic('cal') ?>Month sheet</a></div>
</section>
<details class="sa-set"<?= $s['att_self'] ? '' : '' ?>>
  <summary>Self check-in on phones: <?= $s['att_self'] ? '<span class="pill green">On · within ' . (int) $s['att_radius'] . ' m</span>' : '<span class="pill">Off</span>' ?></summary>
  <form id="aForm" style="margin-top:12px">
    <p class="iv-small iv-muted" style="margin-top:0">Staff tap <b>Check in</b> in their portal; it works only inside the circle around the campus point and in the time window. Their distance from school is saved with the check-in. Stand in the middle of the campus and use “This device’s location”, or type the point from Google Maps.</p>
    <div class="iv-form">
      <div class="full"><label class="iv-chk"><input type="checkbox" name="att_self" value="1"<?= $s['att_self'] ? ' checked' : '' ?>> Staff can mark their own attendance</label></div>
      <div class="field"><label for="aLat">Campus latitude</label><input id="aLat" name="att_lat" value="<?= esc((string) $s['att_lat'], 'attr') ?>" inputmode="decimal" placeholder="e.g. 18.559123"></div>
      <div class="field"><label for="aLng">Campus longitude</label><input id="aLng" name="att_lng" value="<?= esc((string) $s['att_lng'], 'attr') ?>" inputmode="decimal" placeholder="e.g. 73.789456"></div>
      <div class="full iv-acts"><button type="button" class="btn btn-ghost" id="aHere">📍 This device’s location</button><a class="btn btn-ghost" id="aMap" target="_blank" rel="noopener" href="#">See on map</a><span class="iv-small iv-muted" id="aAcc"></span></div>
      <div class="field"><label for="aRad">Radius (metres)</label><input id="aRad" type="number" name="att_radius" min="20" max="5000" value="<?= (int) $s['att_radius'] ?>"></div>
      <div class="field"><label for="aLate">Late after</label><input id="aLate" type="time" name="att_late" value="<?= esc($s['att_late'], 'attr') ?>"></div>
      <div class="field"><label for="aFrom">Check-in opens</label><input id="aFrom" type="time" name="att_from" value="<?= esc($s['att_from'], 'attr') ?>"></div>
      <div class="field"><label for="aTo">Check-in closes</label><input id="aTo" type="time" name="att_to" value="<?= esc($s['att_to'], 'attr') ?>"></div>
      <div class="full"><label class="iv-chk"><input type="checkbox" name="att_out" value="1"<?= $s['att_out'] ? ' checked' : '' ?>> Staff also check out when leaving (inside the campus too)</label></div>
    </div>
    <div class="iv-acts" style="justify-content:flex-end;margin-top:10px"><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</details>
<div class="hr-bar">
  <button type="button" class="btn btn-ghost" id="dPrev" aria-label="Previous day">‹</button>
  <input type="date" id="dDate" value="<?= esc($date, 'attr') ?>" aria-label="Date">
  <button type="button" class="btn btn-ghost" id="dNext" aria-label="Next day">›</button>
  <button type="button" class="btn btn-ghost" id="dToday">Today</button>
  <span class="sa-day" id="dDay"></span>
</div>
<div class="iv-tiles" id="dTiles"></div>
<div class="iv-f" style="margin-bottom:10px"><div class="field"><input type="search" id="dQ" placeholder="Search staff…" aria-label="Search staff"></div><button type="button" class="btn btn-ghost" id="dAllP">Everyone not on leave: Present</button></div>
<div class="sa-list" id="dList"></div>
<div class="sa-save" id="dSaveW" hidden><span class="iv-small iv-muted" id="dChg" style="align-self:center;background:var(--surface);padding:6px 10px;border-radius:10px"></span><button type="button" class="btn btn-brand" id="dSave">Save attendance</button></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/attendance/staff') ?>, TYPES = <?= $J($types) ?>, $ = function (s) { return document.querySelector(s); }, D = null, dI = $('#dDate');
  var iso = function (d) { return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };
  function shift(n) { var d = new Date(dI.value + 'T00:00'); d.setDate(d.getDate() + n); dI.value = iso(d); load(); }
  function load() {
    var u = new URL(location.href); u.searchParams.set('date', dI.value); history.replaceState(null, '', u);
    $('#dDay').textContent = new Date(dI.value + 'T00:00').toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long' });
    $('#bMonth').href = BASE + '/month?month=' + dI.value.slice(0, 7);
    fetch(BASE + '/day?date=' + dI.value, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { D = j; draw(); });
  }
  function typeOpts(sel, paidOnly) { return '<option value="">' + (paidOnly ? 'Unpaid half day' : '— Leave type —') + '</option>' + TYPES.map(function (t) { return '<option value="' + t.id + '"' + (t.id === sel ? ' selected' : '') + '>' + esc(t.code) + (+t.paid ? '' : ' (unpaid)') + '</option>'; }).join(''); }
  function draw() {
    if (D.off) { $('#dList').innerHTML = '<div class="sa-off">' + esc(D.off) + ' – no attendance.</div>'; $('#dTiles').innerHTML = ''; $('#dSaveW').hidden = true; return; }
    $('#dList').innerHTML = D.rows.map(function (r) {
      var nm = 's' + r.id, tags = [];
      if (r.leave) tags.push('<span class="pill blue">Leave entry ' + esc(r.leave.code) + ' ' + INV.date(r.leave.from).replace(/ \d{4}$/, '') + (r.leave.to !== r.leave.from ? '–' + INV.date(r.leave.to).replace(/ \d{4}$/, '') : '') + '</span>');
      if (r.source === 'self') tags.push('<span class="pill purple">Checked in ' + esc(r.in_time || '') + (r.distance != null ? ' · ' + r.distance + ' m' : '') + (r.out_time ? ' · out ' + esc(r.out_time) : '') + '</span>');
      if (r.late) tags.push('<span class="pill orange">Late</span>');
      if (!r.saved && !r.leave) tags.push('<span class="pill">Not saved</span>');
      var bal = TYPES.filter(function (t) { return +t.paid && r.balance[t.id]; }).map(function (t) { return t.code + ' ' + (+r.balance[t.id].balance); }).join(' · ');
      return '<div class="sa-r" data-u="' + r.id + '" data-q="' + esc((r.name + ' ' + (r.designation || '') + ' ' + (r.code || '')).toLowerCase()) + '"><div><b>' + esc(r.name) + '</b><small>' + esc([r.designation, r.code].filter(Boolean).join(' · ')) + (bal ? ' · ' + esc(bal) : '') + '</small><div class="sa-tags">' + tags.join('') + '</div></div>' +
        '<div class="sa-seg" role="radiogroup" aria-label="' + esc(r.name) + '">' + ['P', 'A', 'HD', 'L'].map(function (k) { return '<label title="' + { P: 'Present', A: 'Absent', HD: 'Half day', L: 'Leave' }[k] + '"><input type="radio" name="' + nm + '" value="' + k + '"' + (r.status === k ? ' checked' : '') + '>' + k + '</label>'; }).join('') + '</div>' +
        '<div class="sa-more"><select data-t aria-label="Leave type"' + (r.status === 'L' || r.status === 'HD' ? '' : ' hidden') + '>' + typeOpts(r.type, r.status === 'HD') + '</select><input type="time" data-tm value="' + esc(r.in_time || '') + '" aria-label="In time"' + (r.status === 'P' || r.status === 'HD' ? '' : ' hidden') + '><input class="nt" data-n placeholder="Note" value="' + esc(r.note || '') + '" aria-label="Note"></div></div>';
    }).join('') || '<div class="sa-off">No staff.</div>';
    count(); $('#dSaveW').hidden = !D.rows.length; $('#dChg').textContent = ''; filt();
  }
  function count() {
    var c = { P: 0, A: 0, HD: 0, L: 0 };
    document.querySelectorAll('.sa-r').forEach(function (r) { var x = r.querySelector('input[type=radio]:checked'); if (x) c[x.value]++; });
    $('#dTiles').innerHTML = '<div class="iv-tile"><small>Present</small><b style="color:var(--c-green)">' + c.P + '</b></div><div class="iv-tile"><small>Absent</small><b style="color:var(--c-red)">' + c.A + '</b></div><div class="iv-tile"><small>Half day</small><b style="color:var(--c-orange)">' + c.HD + '</b></div><div class="iv-tile"><small>On leave</small><b style="color:var(--c-blue)">' + c.L + '</b></div>';
  }
  function filt() { var q = $('#dQ').value.trim().toLowerCase(); document.querySelectorAll('.sa-r').forEach(function (r) { r.hidden = q && r.dataset.q.indexOf(q) < 0; }); }
  $('#dQ').oninput = filt;
  $('#dList').addEventListener('change', function (e) {
    var r = e.target.closest('.sa-r'); if (!r) return; r.classList.add('chg');
    if (e.target.type === 'radio') {
      var v = e.target.value, t = r.querySelector('[data-t]');
      t.hidden = v !== 'L' && v !== 'HD'; t.options[0].textContent = v === 'HD' ? 'Unpaid half day' : '— Leave type —'; r.querySelector('[data-tm]').hidden = v === 'A' || v === 'L';
      count();
    }
    $('#dChg').textContent = document.querySelectorAll('.sa-r.chg').length + ' changed';
  });
  $('#dAllP').onclick = function () { document.querySelectorAll('.sa-r').forEach(function (r) { var c = r.querySelector('input[type=radio]:checked'); if (c && c.value === 'L') return; var p = r.querySelector('input[value=P]'); if (!p.checked) { p.checked = true; p.dispatchEvent(new Event('change', { bubbles: true })); } }); };
  $('#dSave').onclick = function () {
    var v = { date: dI.value }, bad = [];
    document.querySelectorAll('.sa-r').forEach(function (r) {
      var u = r.dataset.u, st = r.querySelector('input[type=radio]:checked').value, t = r.querySelector('[data-t]').value;
      if (st === 'L' && !t) bad.push(r.querySelector('b').textContent);
      v['status[' + u + ']'] = st; v['type[' + u + ']'] = t; v['note[' + u + ']'] = r.querySelector('[data-n]').value; v['in_time[' + u + ']'] = r.querySelector('[data-tm]').value;
    });
    if (bad.length) return U.notify.error('Choose the leave type for: ' + bad.join(', '));
    var b = this; b.disabled = true;
    ewtPost(BASE + '/save', v).then(function (j) { b.disabled = false; if (j.error) return U.notify.error(j.error); U.notify.success(j.message); (j.warn || []).forEach(function (w) { U.notify.info(w); }); load(); }).catch(function () { b.disabled = false; U.notify.error('Could not save.'); });
  };
  $('#dPrev').onclick = function () { shift(-1); }; $('#dNext').onclick = function () { shift(1); }; $('#dToday').onclick = function () { dI.value = iso(new Date()); load(); }; dI.onchange = load;
  /* self check-in settings */
  var lat = $('#aLat'), lng = $('#aLng');
  function map() { $('#aMap').href = lat.value && lng.value ? 'https://www.google.com/maps?q=' + encodeURIComponent(lat.value + ',' + lng.value) : '#'; }
  lat.oninput = lng.oninput = map; map();
  $('#aHere').onclick = function () {
    if (!navigator.geolocation) return U.notify.error('This browser cannot read location.');
    $('#aAcc').textContent = 'Reading location…';
    navigator.geolocation.getCurrentPosition(function (p) { lat.value = p.coords.latitude.toFixed(6); lng.value = p.coords.longitude.toFixed(6); $('#aAcc').textContent = 'Accurate to about ' + Math.round(p.coords.accuracy) + ' m'; map(); },
      function (e) { $('#aAcc').textContent = ''; U.notify.error('Could not read location: ' + e.message); }, { enableHighAccuracy: true, timeout: 15000 });
  };
  $('#aForm').onsubmit = function (e) { e.preventDefault(); var v = {}; new FormData(this).forEach(function (x, k) { v[k] = x; }); ewtPost(BASE + '/settings', v).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 600); }); };
  load();
})();
</script>
<?= $this->endSection() ?>
