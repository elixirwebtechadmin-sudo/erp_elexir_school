<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Class diary · <?= esc($school['name']) ?></title>
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
<style>
:root{--school:<?= $color ?>;--brand:<?= $color ?>}
*{box-sizing:border-box}body{margin:0;font-family:Poppins,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg,#FBF6EE);color:var(--ink,#1b1b1b)}
[hidden]{display:none!important}
.top{position:sticky;top:0;z-index:5;display:flex;gap:8px;align-items:center;padding:10px 14px;background:linear-gradient(135deg,color-mix(in srgb,var(--school) 80%,#000),var(--school));color:#fff;flex-wrap:wrap}
.top .nm{flex:1;min-width:140px}.top .nm b{display:block;font-size:15px}.top .nm small{opacity:.85;font-size:12px}
.top a{color:#fff;border:1.5px solid rgba(255,255,255,.4);border-radius:10px;padding:7px 12px;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap}
main{max-width:900px;margin:0 auto;padding:14px;display:grid;gap:14px}
.mp-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.mp-bar input{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.mp-day{font-weight:800;font-size:15px}
.mp-pend{border:1.5px solid color-mix(in srgb,var(--c-orange) 45%,var(--line));background:color-mix(in srgb,var(--c-orange) 6%,var(--surface));border-radius:16px;padding:12px 14px}
.mp-pend b{display:block;margin-bottom:8px}.mp-pend .btn{background:var(--surface)}
.lc{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px}
.lc-h{font-size:11px;font-weight:800;color:var(--muted);text-align:center}
.lc-d{border:1.5px solid var(--line);border-radius:12px;background:var(--surface);min-height:66px;padding:5px 6px;display:flex;flex-direction:column;gap:3px;text-align:left;font:inherit;color:inherit;cursor:pointer;min-width:0}
.lc-d.blank{visibility:hidden}.lc-d.off{background:var(--surface-2);cursor:default;opacity:.65}.lc-d.today{box-shadow:0 0 0 2px var(--school)}
.lc-d b{font-size:13px}.lc-d .n{font-size:11.5px;font-weight:700}.lc-d .bar{height:5px;border-radius:99px;background:var(--surface-2);overflow:hidden;margin-top:auto}.lc-d .bar i{display:block;height:100%}
.lc-d.hol{background:color-mix(in srgb,var(--c-purple) 8%,var(--surface))}.lc-d.hol .n{color:var(--c-purple);font-size:10.5px;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.lc-m{font-weight:800;font-size:16px;min-width:140px;text-align:center}
</style>
</head>
<body>
<header class="top">
  <span class="nm"><b><?= esc($me['name']) ?></b><small><?= esc($school['name']) ?> · Class diary</small></span>
  <a href="<?= esc($base, 'attr') ?>">Timetable</a><a href="<?= esc($base . '/chat', 'attr') ?>">Chat</a><a href="<?= esc($base . '/leave', 'attr') ?>">My leave</a>
  <a href="<?= esc(site_url('s/' . $school['slug'] . '/logout'), 'attr') ?>">Sign out</a>
</header>
<main>
  <div class="iv-seg" role="tablist"><label><input type="radio" name="tab" value="day"<?= $tab === 'day' ? ' checked' : '' ?>>My periods</label><label><input type="radio" name="tab" value="calendar"<?= $tab === 'calendar' ? ' checked' : '' ?>>Calendar</label></div>
  <section id="tDay" class="sy-main" style="display:grid;gap:12px">
    <div class="mp-bar">
      <button type="button" class="btn btn-ghost" id="mpPrev" aria-label="Previous day">‹</button>
      <input type="date" id="mpDate" value="<?= esc($date, 'attr') ?>" aria-label="Date">
      <button type="button" class="btn btn-ghost" id="mpNext" aria-label="Next day">›</button>
      <button type="button" class="btn btn-ghost" id="mpToday">Today</button>
      <span class="mp-day" id="mpDay"></span>
    </div>
    <div class="iv-tiles" id="mpTiles" style="margin:0"></div>
    <div id="mpPend"></div>
    <div class="ls-list" id="mpList"></div>
  </section>
  <section id="tCal" hidden style="display:grid;gap:12px">
    <div class="mp-bar"><button type="button" class="btn btn-ghost" id="lcPrev" aria-label="Previous month">‹</button><span class="lc-m" id="lcM"></span><button type="button" class="btn btn-ghost" id="lcNext" aria-label="Next month">›</button></div>
    <div class="iv-tiles" id="lcTiles" style="margin:0"></div>
    <div class="lc" id="lcGrid"></div>
  </section>
</main>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
window.ewtPost = function (url, data) {
  var fd = new FormData(), n = document.querySelector('meta[name=csrf-name]'), h = document.querySelector('meta[name=csrf-hash]');
  Object.keys(data || {}).forEach(function (k) { [].concat(data[k]).forEach(function (v) { fd.append(k, v == null ? '' : v); }); });
  fd.set(n.content, h.content);
  return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { if (j.csrf) h.content = j.csrf; return j; });
};
</script>
<?= view('school/admin/_inv') ?>
<?= view('school/admin/_lesson', ['base' => $base]) ?>
<script>
(function () {
  var BASE = <?= $J($base) ?>, ME = <?= (int) $me['id'] ?>, dateI = document.getElementById('mpDate'), month = dateI.value.slice(0, 7);
  var get = function (u) { return fetch(BASE + u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  function iso(d) { return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); }
  function shift(n) { var d = new Date(dateI.value + 'T00:00'); d.setDate(d.getDate() + n); dateI.value = iso(d); load(); }
  function load() {
    var u = new URL(location.href); u.searchParams.set('date', dateI.value); u.searchParams.delete('tab'); history.replaceState(null, '', u);
    document.getElementById('mpDay').textContent = new Date(dateI.value + 'T00:00').toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long' });
    get('/my-periods/data?date=' + dateI.value).then(function (j) {
      var rows = j.rows, mine = rows.filter(function (r) { return r.teacher === ME && !(r.on_leave && !r.is_sub); }), filled = mine.filter(function (r) { return r.log; }).length, subs = mine.filter(function (r) { return r.is_sub; }).length;
      document.getElementById('mpTiles').innerHTML = j.holiday || !rows.length ? '' : '<div class="iv-tile"><small>Periods</small><b>' + mine.length + '</b></div><div class="iv-tile"><small>Filled</small><b style="color:var(--c-green)">' + filled + '</b></div>' +
        '<div class="iv-tile' + (mine.length - filled && j.date < j.today ? ' warn' : '') + '"><small>' + (j.date < j.today ? 'Not filled' : 'To fill') + '</small><b>' + (mine.length - filled) + '</b></div><div class="iv-tile"><small>As substitute</small><b>' + subs + '</b></div>';
      var p = j.pending;
      document.getElementById('mpPend').innerHTML = p.length ? '<div class="mp-pend"><b>' + p.length + ' period' + (p.length === 1 ? '' : 's') + ' from the last 14 days not filled yet</b><div class="iv-acts">' + p.slice(0, 10).map(function (x) {
        return '<button type="button" class="btn btn-ghost" data-go="' + x.date + '|' + x.key + '">' + LESSON.d2(x.date) + ' · P' + x.p + ' · ' + INV.esc(x.label) + ' ' + INV.esc(x.subject) + '</button>';
      }).join('') + (p.length > 10 ? '<span class="iv-small iv-muted" style="align-self:center">+' + (p.length - 10) + ' more</span>' : '') + '</div></div>' : '';
      var L = document.getElementById('mpList');
      if (j.holiday) L.innerHTML = '<div class="iv-empty">🎉 Holiday: ' + INV.esc(j.holiday) + '</div>';
      else if (!rows.length) L.innerHTML = '<div class="iv-empty">No periods for you on this day.</div>';
      else L.innerHTML = rows.map(function (r) { return LESSON.card(r, { date: j.date, today: j.today, self: ME }); }).join('');
    });
  }
  document.getElementById('mpList').addEventListener('click', function (e) { var b = e.target.closest('[data-open]'); if (b) LESSON.open(dateI.value, b.dataset.open, load); });
  document.getElementById('mpPend').addEventListener('click', function (e) { var b = e.target.closest('[data-go]'); if (!b) return; var x = b.dataset.go.split('|'); dateI.value = x[0]; load(); LESSON.open(x[0], x[1], load); });
  document.getElementById('mpPrev').onclick = function () { shift(-1); }; document.getElementById('mpNext').onclick = function () { shift(1); };
  document.getElementById('mpToday').onclick = function () { dateI.value = iso(new Date()); load(); };
  dateI.onchange = load;
  /* calendar */
  function cal() {
    var p = month.split('-'); document.getElementById('lcM').textContent = new Date(+p[0], +p[1] - 1, 1).toLocaleDateString('en-IN', { month: 'long', year: 'numeric' });
    get('/my-periods/calendar/data?month=' + month).then(function (j) {
      var h = ['M', 'T', 'W', 'T', 'F', 'S', 'S'].map(function (d) { return '<div class="lc-h">' + d + '</div>'; }).join(''), pad = (new Date(j.days[0].date + 'T00:00').getDay() + 6) % 7, t = { e: 0, f: 0, s: 0 };
      for (var i = 0; i < pad; i++) h += '<div class="lc-d blank"></div>';
      j.days.forEach(function (d) {
        var n = +d.date.slice(8), past = d.date <= j.today && !!j.since && d.date >= j.since, c = 'lc-d' + (d.date === j.today ? ' today' : '');
        if (d.holiday) { h += '<div class="' + c + ' hol"><b>' + n + '</b><span class="n">' + INV.esc(d.holiday) + '</span></div>'; return; }
        if (!d.expected) { h += '<div class="' + c + ' off"><b>' + n + '</b></div>'; return; }
        if (past) { t.e += d.expected; t.f += d.filled; t.s += d.subs; }
        var pct = Math.round(d.filled * 100 / d.expected), col = !past ? 'var(--line)' : pct === 100 ? 'var(--c-green)' : pct ? 'var(--c-orange)' : 'var(--c-red)';
        h += '<button type="button" class="' + c + '" data-d="' + d.date + '"><b>' + n + '</b><span class="n">' + d.filled + '/' + d.expected + '</span><span class="bar"><i style="width:' + (past ? Math.max(pct, 4) : 0) + '%;background:' + col + '"></i></span></button>';
      });
      document.getElementById('lcGrid').innerHTML = h;
      document.getElementById('lcTiles').innerHTML = '<div class="iv-tile"><small>Periods so far</small><b>' + t.e + '</b></div><div class="iv-tile"><small>Filled</small><b style="color:var(--c-green)">' + t.f + '</b></div><div class="iv-tile' + (t.e - t.f ? ' warn' : '') + '"><small>Not filled</small><b>' + (t.e - t.f) + '</b></div><div class="iv-tile"><small>As substitute</small><b>' + t.s + '</b></div>';
    });
  }
  function mshift(n) { var p = month.split('-'), d = new Date(+p[0], +p[1] - 1 + n, 1); month = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); cal(); }
  document.getElementById('lcPrev').onclick = function () { mshift(-1); }; document.getElementById('lcNext').onclick = function () { mshift(1); };
  document.getElementById('lcGrid').addEventListener('click', function (e) { var b = e.target.closest('[data-d]'); if (!b) return; dateI.value = b.dataset.d; document.querySelector('input[name=tab][value=day]').checked = true; tab(); });
  function tab() { var c = document.querySelector('input[name=tab]:checked').value === 'calendar'; document.getElementById('tDay').hidden = c; document.getElementById('tCal').hidden = !c; c ? cal() : load(); }
  document.querySelectorAll('input[name=tab]').forEach(function (r) { r.onchange = tab; });
  tab();
})();
</script>
</body>
</html>
