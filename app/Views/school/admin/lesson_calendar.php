<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.mp-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.mp-bar input,.mp-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.lc-m{font-weight:800;font-size:17px;min-width:150px;text-align:center}
.lc{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px}
.lc-h{font-size:12px;font-weight:800;color:var(--muted);text-align:center;padding:2px 0}
.lc-d{border:1.5px solid var(--line);border-radius:14px;background:var(--surface);min-height:92px;padding:7px 8px;display:flex;flex-direction:column;gap:4px;text-align:left;font:inherit;color:inherit;cursor:pointer;min-width:0}
.lc-d:hover{border-color:var(--brand,#7a4f00)}.lc-d.blank{visibility:hidden}.lc-d.off{background:var(--surface-2);cursor:default;opacity:.65}
.lc-d.today{box-shadow:0 0 0 2px var(--brand,#7a4f00)}
.lc-d b{font-size:15px}.lc-d .n{font-size:12.5px;font-weight:700}.lc-d .s{font-size:11px;color:var(--muted)}
.lc-d .bar{height:6px;border-radius:99px;background:var(--surface-2);overflow:hidden;margin-top:auto}.lc-d .bar i{display:block;height:100%;border-radius:99px}
.lc-d.hol{background:color-mix(in srgb,var(--c-purple) 8%,var(--surface));border-color:color-mix(in srgb,var(--c-purple) 35%,var(--line))}.lc-d.hol .n{color:var(--c-purple);overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.lc-leg{display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;color:var(--muted);margin-top:12px}.lc-leg i{display:inline-block;width:12px;height:12px;border-radius:4px;vertical-align:-1px;margin-right:5px}
@media (max-width:640px){.lc{gap:3px}.lc-d{min-height:64px;padding:5px;border-radius:10px}.lc-d .s{display:none}.lc-d b{font-size:13px}.lc-d .n{font-size:11px}.lc-h{font-size:11px}}
</style>
<section class="page-head">
  <div><h1><?= $mine ? 'My lesson calendar' : 'Lesson calendar' ?></h1><p>Each day shows how many periods were filled out of those in the timetable. Tap a day to see what was taught.</p></div>
  <?php if ($mine): ?><div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/my-periods', 'attr') ?>"><?= ic('diary') ?>My Periods</a></div><?php endif ?>
</section>
<div class="mp-bar">
  <button type="button" class="btn btn-ghost" id="lcPrev" aria-label="Previous month">‹</button>
  <span class="lc-m" id="lcM"></span>
  <button type="button" class="btn btn-ghost" id="lcNext" aria-label="Next month">›</button>
  <input type="month" id="lcMonth" value="<?= esc($month, 'attr') ?>" aria-label="Month">
</div>
<?php if (! $mine): ?>
<div class="mp-bar">
  <select id="fClass" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select>
  <select id="fSection" aria-label="Section"><option value="">All sections</option><?php foreach ($classes as $c): foreach ($c['sections'] as $s): ?><option value="<?= $s['id'] ?>" data-c="<?= $c['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach; endforeach ?></select>
  <select id="fSubject" aria-label="Subject"><option value="">All subjects</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select>
  <select id="fTeacher" aria-label="Teacher"><option value="">All teachers</option><?php foreach ($teachers as $t): ?><option value="<?= $t['id'] ?>"><?= esc($t['name']) ?></option><?php endforeach ?></select>
</div>
<?php endif ?>
<div class="iv-tiles" id="lcTiles"></div>
<div class="lc" id="lcGrid"></div>
<div class="lc-leg"><span>Days before the first diary entry aren’t counted.</span><span><i style="background:var(--c-green)"></i>All filled</span><span><i style="background:var(--c-orange)"></i>Some not filled</span><span><i style="background:var(--c-red)"></i>None filled</span><span><i style="background:var(--c-purple)"></i>Holiday</span><span><i style="background:var(--surface-2);border:1px solid var(--line)"></i>No periods / still to come</span></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<?= view('school/admin/_lesson') ?>
<script>
(function () {
  var BASE = <?= $J($base) ?>, MINE = <?= $mine ? 'true' : 'false' ?>, WHO = <?= (int) ($who ?? 0) ?>, CAN = <?= ! $mine && \App\Libraries\Permissions::levelOf('syllabus') === 'full' ? 'true' : 'false' ?>, mI = document.getElementById('lcMonth');
  var F = { class: 'fClass', section: 'fSection', subject: 'fSubject', teacher: 'fTeacher' };
  function q() { if (MINE) return WHO ? '&teacher=' + WHO : ''; return Object.keys(F).map(function (k) { var v = document.getElementById(F[k]).value; return v ? '&' + k + '=' + v : ''; }).join(''); }
  function shift(n) { var p = mI.value.split('-'), d = new Date(+p[0], +p[1] - 1 + n, 1); mI.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); load(); }
  function load() {
    var u = new URL(location.href); u.searchParams.set('month', mI.value); history.replaceState(null, '', u);
    var p = mI.value.split('-'); document.getElementById('lcM').textContent = new Date(+p[0], +p[1] - 1, 1).toLocaleDateString('en-IN', { month: 'long', year: 'numeric' });
    fetch(BASE + (MINE ? '/my-periods/calendar/data' : '/syllabus/calendar/data') + '?month=' + mI.value + q(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(draw);
  }
  function draw(j) {
    var h = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(function (d) { return '<div class="lc-h">' + d + '</div>'; }).join('');
    var first = new Date(j.days[0].date + 'T00:00'), pad = (first.getDay() + 6) % 7, tot = { e: 0, f: 0, s: 0, w: 0 };
    for (var i = 0; i < pad; i++) h += '<div class="lc-d blank"></div>';
    j.days.forEach(function (d) {
      var n = +d.date.slice(8), past = d.date <= j.today && !!j.since && d.date >= j.since, early = d.date <= j.today && !past, cls = 'lc-d' + (d.date === j.today ? ' today' : '');
      if (d.holiday) { h += '<div class="' + cls + ' hol"><b>' + n + '</b><span class="n">🎉 ' + INV.esc(d.holiday) + '</span></div>'; return; }
      if (!d.expected) { h += '<div class="' + cls + ' off"><b>' + n + '</b></div>'; return; }
      if (past) { tot.e += d.expected; tot.f += d.filled; tot.s += d.subs; tot.w++; }
      var pct = Math.round(d.filled * 100 / d.expected), col = !past ? 'var(--line)' : pct === 100 ? 'var(--c-green)' : pct ? 'var(--c-orange)' : 'var(--c-red)';
      h += '<button type="button" class="' + cls + '" data-d="' + d.date + '"><b>' + n + '</b><span class="n">' + d.filled + ' / ' + d.expected + '</span><span class="s">' + (past ? (d.expected - d.filled ? (d.expected - d.filled) + ' not filled' : 'all filled') : early ? 'before diary started' : 'to come') + (d.subs ? ' · ' + d.subs + ' sub' : '') + '</span><span class="bar"><i style="width:' + (past ? Math.max(pct, 4) : 0) + '%;background:' + col + '"></i></span></button>';
    });
    document.getElementById('lcGrid').innerHTML = h;
    document.getElementById('lcTiles').innerHTML = '<div class="iv-tile"><small>Teaching days so far</small><b>' + tot.w + '</b></div><div class="iv-tile"><small>Periods so far</small><b>' + tot.e + '</b></div>' +
      '<div class="iv-tile"><small>Filled</small><b style="color:var(--c-green)">' + tot.f + (tot.e ? ' <span class="iv-small iv-muted">' + Math.round(tot.f * 100 / tot.e) + '%</span>' : '') + '</b></div><div class="iv-tile' + (tot.e - tot.f ? ' warn' : '') + '"><small>Not filled</small><b>' + (tot.e - tot.f) + '</b></div><div class="iv-tile"><small>Substitute periods</small><b>' + tot.s + '</b></div>';
  }
  function day(date) {
    fetch(BASE + (MINE ? '/my-periods/day?date=' + date : '/syllabus/daily/data?date=' + date) + q(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      var body = j.rows.length ? '<div class="ls-list">' + j.rows.map(function (r) { return LESSON.card(Object.assign({}, r, MINE ? {} : { can: CAN && j.date <= j.today }), { date: j.date, today: j.today, who: !MINE, self: MINE ? WHO || <?= (int) $me['id'] ?> : null }); }).join('') + '</div>' : '<div class="iv-empty">No periods.</div>';
      var filled = j.rows.filter(function (r) { return r.log; }).length;
      var d = INV.drawer(new Date(date + 'T00:00').toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long' }), filled + ' of ' + j.rows.length + ' periods filled', body);
      d.style.width = 'min(640px,100%)';
      d.addEventListener('click', function (e) { var b = e.target.closest('[data-open]'); if (b) LESSON.open(date, b.dataset.open, function () { load(); day(date); }); });
    });
  }
  document.getElementById('lcGrid').addEventListener('click', function (e) { var b = e.target.closest('[data-d]'); if (b) day(b.dataset.d); });
  document.getElementById('lcPrev').onclick = function () { shift(-1); }; document.getElementById('lcNext').onclick = function () { shift(1); };
  mI.onchange = load;
  if (!MINE) {
    var cls = document.getElementById('fClass'), sec = document.getElementById('fSection');
    cls.onchange = function () { [].forEach.call(sec.options, function (o) { o.hidden = !!o.value && !!cls.value && o.dataset.c !== cls.value; }); if (sec.selectedOptions[0].hidden) sec.value = ''; load(); };
    ['fSection', 'fSubject', 'fTeacher'].forEach(function (id) { document.getElementById(id).onchange = load; });
  }
  load();
})();
</script>
<?= $this->endSection() ?>
