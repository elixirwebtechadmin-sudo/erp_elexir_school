<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.mp-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.mp-bar input[type=date],.mp-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.mp-day{font-weight:800;font-size:16px;margin:0 6px 0 2px}
.dl-gh{margin:14px 0 6px;font-weight:800;font-size:14px;color:var(--muted)}
a.iv-tile,button.iv-tile{cursor:pointer;text-align:left;font:inherit}.iv-tile.on{border-color:var(--brand,#7a4f00);box-shadow:0 0 0 2px color-mix(in srgb,var(--brand,#7a4f00) 25%,transparent)}
</style>
<section class="page-head">
  <div><h1>Daily lesson report</h1><p>Every period of the day from the timetable (with substitutes): who took it, the chapter and topics covered, and what is still not filled.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-ghost" id="dlCsv"><?= ic('download') ?>Download CSV</button></div>
</section>
<div class="mp-bar">
  <button type="button" class="btn btn-ghost" id="dlPrev" aria-label="Previous day">‹</button>
  <input type="date" id="dlDate" value="<?= esc($date, 'attr') ?>" aria-label="Date">
  <button type="button" class="btn btn-ghost" id="dlNext" aria-label="Next day">›</button>
  <button type="button" class="btn btn-ghost" id="dlToday">Today</button>
  <span class="mp-day" id="dlDay"></span>
</div>
<div class="mp-bar">
  <select id="fClass" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select>
  <select id="fSection" aria-label="Section"><option value="">All sections</option><?php foreach ($classes as $c): foreach ($c['sections'] as $s): ?><option value="<?= $s['id'] ?>" data-c="<?= $c['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach; endforeach ?></select>
  <select id="fSubject" aria-label="Subject"><option value="">All subjects</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select>
  <select id="fTeacher" aria-label="Teacher"><option value="">All teachers</option><?php foreach ($teachers as $t): ?><option value="<?= $t['id'] ?>"><?= esc($t['name']) ?></option><?php endforeach ?></select>
  <select id="fGroup" aria-label="Group by"><option value="p">By period</option><option value="c">By class</option><option value="t">By teacher</option></select>
</div>
<div class="iv-tiles" id="dlTiles"></div>
<div id="dlList"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<?= view('school/admin/_lesson') ?>
<script>
(function () {
  var BASE = <?= $J($base) ?>, CAN = <?= $canEdit ? 'true' : 'false' ?>, dateI = document.getElementById('dlDate'), data = null, st = '';
  var F = { class: 'fClass', section: 'fSection', subject: 'fSubject', teacher: 'fTeacher' };
  function iso(d) { return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); }
  function shift(n) { var d = new Date(dateI.value + 'T00:00'); d.setDate(d.getDate() + n); dateI.value = iso(d); load(); }
  function q() { return Object.keys(F).map(function (k) { var v = document.getElementById(F[k]).value; return v ? '&' + k + '=' + v : ''; }).join(''); }
  function load() {
    var u = new URL(location.href); u.searchParams.set('date', dateI.value); history.replaceState(null, '', u);
    document.getElementById('dlDay').textContent = new Date(dateI.value + 'T00:00').toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    fetch(BASE + '/syllabus/daily/data?date=' + dateI.value + q(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { data = j; draw(); });
  }
  function draw() {
    var j = data, rows = j.rows, n = { all: rows.length, filled: 0, pending: 0, nocover: 0, sub: 0 };
    rows.forEach(function (r) { n[r.status]++; if (r.is_sub) n.sub++; });
    var past = j.date < j.today, T = [['', 'Periods', n.all], ['filled', 'Filled', n.filled, 'green'], ['pending', past ? 'Not filled' : 'To fill', n.pending, past && n.pending ? 'red' : ''], ['nocover', 'No substitute', n.nocover, n.nocover ? 'red' : ''], ['sub', 'Substitute periods', n.sub]];
    document.getElementById('dlTiles').innerHTML = j.holiday || !rows.length ? '' : T.map(function (t) {
      return '<button type="button" class="iv-tile' + (st === t[0] ? ' on' : '') + '" data-st="' + t[0] + '"><small>' + t[1] + '</small><b' + (t[3] ? ' style="color:var(--c-' + t[3] + ')"' : '') + '>' + t[2] + (t[0] && t[0] !== 'sub' && n.all ? ' <span class="iv-small iv-muted">' + Math.round(t[2] * 100 / n.all) + '%</span>' : '') + '</b></button>';
    }).join('');
    var L = document.getElementById('dlList');
    if (j.holiday) return L.innerHTML = '<div class="iv-empty">🎉 Holiday: ' + INV.esc(j.holiday) + '</div>';
    var list = rows.filter(function (r) { return !st || (st === 'sub' ? r.is_sub : r.status === st); });
    if (!list.length) return L.innerHTML = '<div class="iv-empty">' + (rows.length ? 'Nothing in this group.' : 'No periods on this day in the timetable.') + '</div>';
    var g = document.getElementById('fGroup').value, key = function (r) { return g === 'p' ? 'Period ' + r.p + (r.start ? ' · ' + r.start + '–' + r.end : '') : g === 'c' ? r.label : (r.teacher_name || 'No teacher'); };
    if (g !== 'p') list = list.slice().sort(function (a, b) { return key(a).localeCompare(key(b), 'en', { numeric: true }) || a.p - b.p; });
    var out = '', last = null;
    list.forEach(function (r) {
      var k = key(r); if (k !== last) { out += (last === null ? '' : '</div>') + '<div class="dl-gh">' + INV.esc(k) + '</div><div class="ls-list">'; last = k; }
      out += LESSON.card(Object.assign({}, r, { can: CAN && j.date <= j.today }), { date: j.date, today: j.today, who: true });
    });
    L.innerHTML = out + '</div>';
  }
  document.getElementById('dlTiles').addEventListener('click', function (e) { var b = e.target.closest('[data-st]'); if (b) { st = st === b.dataset.st ? '' : b.dataset.st; draw(); } });
  document.getElementById('dlList').addEventListener('click', function (e) { var b = e.target.closest('[data-open]'); if (b) LESSON.open(dateI.value, b.dataset.open, load); });
  ['dlPrev', 'dlNext'].forEach(function (id, i) { document.getElementById(id).onclick = function () { shift(i ? 1 : -1); }; });
  document.getElementById('dlToday').onclick = function () { dateI.value = iso(new Date()); load(); };
  dateI.onchange = load;
  var cls = document.getElementById('fClass'), sec = document.getElementById('fSection');
  cls.onchange = function () { [].forEach.call(sec.options, function (o) { o.hidden = !!o.value && !!cls.value && o.dataset.c !== cls.value; }); if (sec.selectedOptions[0].hidden) sec.value = ''; load(); };
  ['fSection', 'fSubject', 'fTeacher'].forEach(function (id) { document.getElementById(id).onchange = load; });
  document.getElementById('fGroup').onchange = draw;
  document.getElementById('dlCsv').onclick = function () {
    if (!data || !data.rows.length) return EwtUI.notify.info('Nothing to download for this day.');
    var c = function (v) { v = String(v == null ? '' : v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
    var lines = [['Date', 'Period', 'Time', 'Class', 'Subject', 'Teacher', 'Substitute for', 'Status', 'Chapter', 'Topics', 'Chapter finished', 'What was done', 'Homework'].join(',')];
    data.rows.forEach(function (r) { var l = r.log || {}; lines.push([data.date, r.p, r.start ? r.start + '-' + r.end : '', r.label + (r.what ? ' (' + r.what + ')' : ''), r.subject, r.teacher_name, r.is_sub ? r.tt_teacher_name : '', { filled: 'Filled', pending: 'Not filled', nocover: 'No substitute' }[r.status], l.chapter, (l.topics || []).map(function (t) { return t.name; }).join('; '), l.chapter_done ? 'Yes' : '', l.description, l.homework].map(c).join(',')); });
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv' })); a.download = 'lesson-report-' + data.date + '.csv'; a.click();
  };
  load();
})();
</script>
<?= $this->endSection() ?>
