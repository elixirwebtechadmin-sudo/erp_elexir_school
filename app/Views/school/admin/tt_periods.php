<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Timetable; ?>
<?= view('school/admin/_tt_css') ?>
<style>
.pm{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:16px;align-items:start}@media(max-width:1100px){.pm{grid-template-columns:1fr}}.pm>*{min-width:0}
.top{display:flex;gap:16px;flex-wrap:wrap;align-items:end}.top .field{margin:0}
.wd{display:flex;gap:6px;flex-wrap:wrap}.wd label{position:relative;cursor:pointer}.wd input{position:absolute;opacity:0}
.wd span{display:inline-grid;place-items:center;min-width:46px;height:36px;padding:0 8px;border-radius:10px;border:1.5px solid var(--line);font-weight:700;font-size:13px}
.wd input:checked+span{background:var(--school);border-color:var(--school);color:#fff}.wd input:focus-visible+span{outline:2px solid var(--school);outline-offset:2px}
.rows{display:grid;gap:8px;margin-top:14px}
.sr{display:grid;grid-template-columns:28px 130px minmax(0,1fr) 86px minmax(0,1.2fr) 110px 34px;gap:8px;align-items:center;padding:8px;border:1px solid var(--line);border-radius:14px;background:var(--surface)}
.sr.drag{opacity:.4}.sr.over{border-color:var(--school);box-shadow:0 0 0 2px color-mix(in srgb,var(--school) 30%,transparent)}
.sr .h{cursor:grab;color:var(--muted);text-align:center;font-size:16px;user-select:none}
.sr select,.sr input[type=text],.sr input[type=number]{min-height:36px;border:1px solid var(--line);border-radius:10px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;width:100%;min-width:0}
.sr .tm{font-weight:800;font-size:13px;white-space:nowrap;text-align:right}.sr .tm small{display:block;font-weight:600;color:var(--muted);font-size:11px}
.sr .dd{display:flex;gap:3px;flex-wrap:wrap}.sr .dd label{cursor:pointer;position:relative}.sr .dd input{position:absolute;opacity:0}
.sr .dd span{display:inline-grid;place-items:center;width:26px;height:24px;border-radius:7px;font-size:10.5px;font-weight:800;border:1px solid var(--line);color:var(--muted)}
.sr .dd input:checked+span{background:color-mix(in srgb,var(--school) 16%,var(--surface));border-color:var(--school);color:var(--school)}
.sr.t-Period{border-left:4px solid var(--school)}.sr.t-Short-Break,.sr.t-Lunch{border-left:4px solid var(--c-amber);background:color-mix(in srgb,var(--c-amber) 5%,var(--surface))}
.sr.t-Assembly,.sr.t-Attendance{border-left:4px solid var(--c-blue)}.sr.t-Other{border-left:4px solid var(--muted)}
.sr .pn{font-size:11px;font-weight:800;color:var(--school)}
.sr.off{opacity:.45}
@media(max-width:760px){.sr{grid-template-columns:24px minmax(0,1fr) 80px 34px;grid-template-areas:"h ty mi x" "h nm nm nm" "h dd dd tm"}
  .sr .h{grid-area:h}.sr .ty{grid-area:ty}.sr .nm{grid-area:nm}.sr .mi{grid-area:mi}.sr .dd{grid-area:dd}.sr .tm{grid-area:tm}.sr .x{grid-area:x}}
.adds{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}.adds button{min-height:34px;font-size:12.5px}
.prev{display:grid;gap:4px}.prev .pd{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:8px}
.prev .pd button{border:1.5px solid var(--line);background:var(--surface);border-radius:9px;padding:4px 9px;font:inherit;font-size:12px;font-weight:700;cursor:pointer;color:var(--ink)}
.prev .pd button.on{background:var(--school);border-color:var(--school);color:#fff}
.prev .it{display:flex;justify-content:space-between;gap:10px;padding:7px 10px;border-radius:10px;font-size:13px;background:var(--surface-2)}
.prev .it.P{background:color-mix(in srgb,var(--school) 9%,var(--surface))}.prev .it.B{background:color-mix(in srgb,var(--c-amber) 12%,var(--surface))}
.prev .it b{font-variant-numeric:tabular-nums}.prev .sum{font-size:12.5px;color:var(--muted);margin-top:6px}
.qb{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 10px}.qb .field{margin:0}.qb input{max-width:100%}
.qb .full{grid-column:1/-1}
</style>
<section class="page-head">
  <div><h1>Period master</h1><p>Set when school starts and how long each part of the day is: every start and end time is worked out for you. Drag rows to change the order; untick a day on a slot to leave it out that day (for example a short Saturday).</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/tt/availability/subject', 'attr') ?>">Next: Subject availability →</a></div>
</section>
<?= view('school/admin/_tt_steps', ['on' => 1, 'base' => $base]) ?>
<?php if ($versions): ?><div class="tt-note">Timetables are already made. If you change the number of periods, check them in the editor afterwards; periods that no longer exist are left out.</div><?php endif ?>
<div class="pm">
  <section class="card">
    <div class="top">
      <div class="field"><label for="st">School starts at</label><input type="time" id="st" value="<?= esc(substr($s['start_time'], 0, 5), 'attr') ?>" required></div>
      <div class="field"><label>Working days</label><div class="wd" id="wd"><?php foreach (Timetable::SHORT as $d => $n): ?><label><input type="checkbox" value="<?= $d ?>"<?= in_array($d, $s['days'], true) ? ' checked' : '' ?>><span><?= $n ?></span></label><?php endforeach ?></div></div>
      <div class="field"><label for="allMin">All periods</label><div style="display:flex;gap:6px"><input type="number" id="allMin" min="5" max="120" value="40" style="width:76px"><button type="button" class="btn btn-ghost" id="allBtn" style="min-height:40px">Set minutes</button></div></div>
    </div>
    <div class="rows" id="rows" aria-label="Slots of the day"></div>
    <div class="adds"><span class="small muted" style="align-self:center;font-weight:700">Add:</span>
      <button type="button" class="btn btn-ghost" data-add="Period">+ Period</button><button type="button" class="btn btn-ghost" data-add="Short Break">+ Tea break</button><button type="button" class="btn btn-ghost" data-add="Lunch">+ Lunch</button>
      <button type="button" class="btn btn-ghost" data-add="Assembly">+ Assembly</button><button type="button" class="btn btn-ghost" data-add="Attendance">+ Attendance</button><button type="button" class="btn btn-ghost" data-add="Other">+ Other</button></div>
    <div style="display:flex;justify-content:flex-end;margin-top:16px"><button type="button" class="btn btn-brand" id="save"><?= ic('check') ?>Save period master</button></div>
  </section>
  <div style="display:grid;gap:16px">
    <section class="card prev">
      <div class="card-head" style="margin-bottom:8px"><h2>Day at a glance</h2></div>
      <div class="pd" id="pd"></div><div id="pv"></div><div class="sum" id="psum"></div>
    </section>
    <section class="card">
      <div class="card-head" style="margin-bottom:8px"><h2>Quick builder<small>replaces the rows above</small></h2></div>
      <div class="qb">
        <div class="field"><label for="qA">Assembly (min)</label><input type="number" id="qA" min="0" max="90" value="15"></div>
        <div class="field"><label for="qT">Attendance (min)</label><input type="number" id="qT" min="0" max="60" value="5"></div>
        <div class="field"><label for="qN">Periods</label><input type="number" id="qN" min="1" max="14" value="8"></div>
        <div class="field"><label for="qM">Period (min)</label><input type="number" id="qM" min="5" max="120" value="40"></div>
        <div class="field"><label for="qBa">Tea break after period</label><input type="number" id="qBa" min="0" max="14" value="2"></div>
        <div class="field"><label for="qB">Tea break (min)</label><input type="number" id="qB" min="0" max="60" value="10"></div>
        <div class="field"><label for="qLa">Lunch after period</label><input type="number" id="qLa" min="0" max="14" value="4"></div>
        <div class="field"><label for="qL">Lunch (min)</label><input type="number" id="qL" min="0" max="90" value="30"></div>
        <div class="full"><button type="button" class="btn btn-ghost" id="qGo" style="width:100%">Build the day</button></div>
      </div>
      <p class="small muted" style="margin:8px 0 0">Set a value to 0 to leave that part out.</p>
    </section>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, SHORT = <?= json_encode(Timetable::SHORT) ?>, TYPES = <?= json_encode(Timetable::TYPES) ?>;
  var rows = <?= json_encode(array_map(static fn ($s) => ['type' => $s['type'], 'name' => $s['name'], 'minutes' => (int) $s['minutes'], 'days' => $s['day_list']], $slots)) ?>;
  var dirty = false, prevDay = null;
  var wd = function () { return [].map.call(document.querySelectorAll('#wd input:checked'), function (i) { return +i.value; }); };
  var toMin = function (t) { var a = t.split(':'); return +a[0] * 60 + +a[1]; }, fmt = function (m) { var h = Math.floor(m / 60) % 24, mm = m % 60, ap = h >= 12 ? 'PM' : 'AM', h12 = h % 12 || 12; return h12 + ':' + (mm < 10 ? '0' : '') + mm + ' ' + ap; };
  var times = function (day) { var t = toMin($('#st').value || '08:00'), out = []; rows.forEach(function (r, i) { if (r.days.indexOf(day) < 0) { out[i] = null; return; } out[i] = [t, t + (+r.minutes || 0)]; t += +r.minutes || 0; }); return out; };
  var drawRows = function () {
    var days = wd(); if (prevDay === null || days.indexOf(prevDay) < 0) prevDay = days[0] || 1;
    var pn = 0;
    $('#rows').innerHTML = rows.map(function (r, i) {
      var isP = r.type === 'Period'; if (isP) pn++;
      return '<div class="sr t-' + r.type.replace(' ', '-') + '" draggable="true" data-i="' + i + '"><span class="h" title="Drag to move" aria-hidden="true">⠿</span>' +
        '<select class="ty" data-k="type" aria-label="Type">' + TYPES.map(function (t) { return '<option' + (t === r.type ? ' selected' : '') + '>' + t + '</option>'; }).join('') + '</select>' +
        '<div class="nm"><input type="text" data-k="name" maxlength="40" value="' + esc(r.name) + '" aria-label="Name">' + (isP ? '<span class="pn">Period no. ' + pn + '</span>' : '') + '</div>' +
        '<input type="number" class="mi" data-k="minutes" min="1" max="240" value="' + r.minutes + '" aria-label="Minutes" title="Minutes">' +
        '<div class="dd">' + days.map(function (d) { return '<label title="' + SHORT[d] + '"><input type="checkbox" data-day="' + d + '"' + (r.days.indexOf(d) >= 0 ? ' checked' : '') + '><span>' + SHORT[d][0] + SHORT[d][1] + '</span></label>'; }).join('') + '</div>' +
        '<div class="tm"></div>' +
        '<button type="button" class="act x" data-del="' + i + '" title="Remove" aria-label="Remove ' + esc(r.name) + '" style="color:var(--c-red)">✕</button></div>';
    }).join('');
    drawTimes();
  };
  // times only: safe to run while typing
  var drawTimes = function () {
    var days = wd(), tm = times(prevDay);
    document.querySelectorAll('#rows .sr').forEach(function (el) { var i = +el.dataset.i; el.classList.toggle('off', !tm[i]);
      el.querySelector('.tm').innerHTML = tm[i] ? fmt(tm[i][0]) + '<small>to ' + fmt(tm[i][1]) + '</small>' : '<small>not on ' + SHORT[prevDay] + '</small>'; });
    $('#pd').innerHTML = days.map(function (d) { return '<button type="button" data-pd="' + d + '" class="' + (d === prevDay ? 'on' : '') + '">' + SHORT[d] + '</button>'; }).join('');
    var list = rows.map(function (r, i) { return tm[i] ? [r, tm[i]] : null; }).filter(Boolean);
    $('#pv').innerHTML = list.map(function (x) { var r = x[0]; return '<div class="it ' + (r.type === 'Period' ? 'P' : (r.type === 'Short Break' || r.type === 'Lunch' ? 'B' : '')) + '"><span>' + esc(r.name) + '</span><b>' + fmt(x[1][0]) + ' – ' + fmt(x[1][1]) + '</b></div>'; }).join('');
    var np = list.filter(function (x) { return x[0].type === 'Period'; }).length, end = list.length ? list[list.length - 1][1][1] : toMin($('#st').value || '08:00');
    $('#psum').textContent = np + ' period' + (np === 1 ? '' : 's') + ' on ' + SHORT[prevDay] + ' · school ends ' + fmt(end);
  };
  var draw = drawRows;
  var mark = function () { dirty = true; };
  $('#rows').addEventListener('input', function (e) { var el = e.target, row = el.closest('.sr'); if (!row) return; var r = rows[+row.dataset.i]; mark();
    if (el.dataset.k === 'minutes') { r.minutes = Math.max(0, +el.value || 0); drawTimes(); }
    else if (el.dataset.k === 'name') { r.name = el.value; drawTimes(); }
    else if (el.dataset.k === 'type') { var was = r.type; r.type = el.value; if (el.value === 'Period' || was === 'Period') { if (el.value === 'Period' && !/^Period/.test(r.name)) r.name = 'Period'; renameP(); } drawRows(); }
    else if (el.dataset.day) { var d = +el.dataset.day; r.days = el.checked ? r.days.concat([d]).sort() : r.days.filter(function (x) { return x !== d; }); drawTimes(); } });
  $('#rows').addEventListener('click', function (e) { var b = e.target.closest('[data-del]'); if (!b) return; rows.splice(+b.dataset.del, 1); mark(); renameP(); draw(); });
  $('#pd').addEventListener('click', function (e) { var b = e.target.closest('[data-pd]'); if (b) { prevDay = +b.dataset.pd; drawTimes(); } });
  $('#st').addEventListener('input', function () { mark(); drawTimes(); });
  $('#wd').addEventListener('change', function (e) { var d = +e.target.value; rows.forEach(function (r) { if (e.target.checked) { if (r.days.indexOf(d) < 0) r.days.push(d); } else r.days = r.days.filter(function (x) { return x !== d; }); }); mark(); draw(); });
  // keep default names "Period n" in order
  var renameP = function () { var n = 0; rows.forEach(function (r) { if (r.type === 'Period') { n++; if (/^Period( \d+)?$/.test(r.name)) r.name = 'Period ' + n; } }); };
  document.querySelectorAll('[data-add]').forEach(function (b) { b.onclick = function () { var t = b.dataset.add, def = { 'Period': 40, 'Short Break': 10, 'Lunch': 30, 'Assembly': 15, 'Attendance': 5, 'Other': 20 }[t];
    rows.push({ type: t, name: t === 'Short Break' ? 'Tea Break' : t === 'Period' ? 'Period' : t, minutes: def, days: wd() }); renameP(); mark(); draw(); }; });
  $('#allBtn').onclick = function () { var m = Math.max(5, +$('#allMin').value || 40); rows.forEach(function (r) { if (r.type === 'Period') r.minutes = m; }); mark(); drawRows(); };
  $('#qGo').onclick = function () {
    var g = function (id) { return Math.max(0, +$(id).value || 0); }, days = wd(), out = [];
    if (g('#qA')) out.push({ type: 'Assembly', name: 'Assembly', minutes: g('#qA'), days: days.slice() });
    if (g('#qT')) out.push({ type: 'Attendance', name: 'Attendance', minutes: g('#qT'), days: days.slice() });
    for (var i = 1; i <= Math.max(1, g('#qN')); i++) { out.push({ type: 'Period', name: 'Period ' + i, minutes: Math.max(5, g('#qM')), days: days.slice() });
      if (g('#qB') && g('#qBa') === i) out.push({ type: 'Short Break', name: 'Tea Break', minutes: g('#qB'), days: days.slice() });
      if (g('#qL') && g('#qLa') === i) out.push({ type: 'Lunch', name: 'Lunch', minutes: g('#qL'), days: days.slice() }); }
    var go = function () { rows = out; mark(); draw(); U.notify.info('Day built. Check it, then Save.'); };
    rows.length ? U.confirm({ title: 'Replace the rows?', text: 'The quick builder replaces the slots above with a new day.', confirmText: 'Build' }).then(function (y) { if (y) go(); }) : go();
  };
  // drag to reorder
  var from = null;
  $('#rows').addEventListener('dragstart', function (e) { var r = e.target.closest('.sr'); if (!r) return; from = +r.dataset.i; r.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', from); } catch (x) {} });
  $('#rows').addEventListener('dragend', function () { document.querySelectorAll('.sr').forEach(function (r) { r.classList.remove('drag', 'over'); }); });
  $('#rows').addEventListener('dragover', function (e) { var r = e.target.closest('.sr'); if (!r || from === null) return; e.preventDefault(); document.querySelectorAll('.sr.over').forEach(function (x) { x.classList.remove('over'); }); r.classList.add('over'); });
  $('#rows').addEventListener('drop', function (e) { var r = e.target.closest('.sr'); if (!r || from === null) return; e.preventDefault(); var to = +r.dataset.i, it = rows.splice(from, 1)[0]; rows.splice(to, 0, it); from = null; renameP(); mark(); draw(); });
  $('#save').onclick = function () {
    if (!$('#st').value) { U.notify.error('Enter the school start time.'); return; }
    var b = this; b.disabled = true;
    ewtPost(<?= json_encode($base . '/tt/periods') ?>, { data: JSON.stringify({ start_time: $('#st').value, days: wd(), slots: rows }) }).then(function (j) { b.disabled = false;
      if (j.error) { U.notify.error(j.error); return; } dirty = false; U.notify.success(j.message); }).catch(function () { b.disabled = false; U.notify.error('Not saved. Try again.'); });
  };
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  draw();
})();
</script>
<?= $this->endSection() ?>
