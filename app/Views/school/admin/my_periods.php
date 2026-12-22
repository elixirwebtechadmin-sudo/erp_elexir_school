<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.mp-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:14px}
.mp-bar input[type=date],.mp-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.mp-day{font-weight:800;font-size:16px;margin:0 6px 0 2px}
.mp-pend{border:1.5px solid color-mix(in srgb,var(--c-orange) 45%,var(--line));background:color-mix(in srgb,var(--c-orange) 6%,var(--surface));border-radius:16px;padding:12px 14px;margin-bottom:14px}
.mp-pend b{display:block;margin-bottom:8px}.mp-pend .iv-acts .btn{background:var(--surface)}
</style>
<section class="page-head">
  <div><h1 id="mpTitle">My Periods</h1><p>Your periods for the day from the timetable, including ones you take as a substitute. For each period, choose the chapter and topics covered, write what was done, and submit.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" id="mpCal" href="<?= esc($base . '/my-periods/calendar', 'attr') ?>"><?= ic('cal') ?>My calendar</a></div>
</section>
<div class="mp-bar">
  <button type="button" class="btn btn-ghost" id="mpPrev" aria-label="Previous day">‹</button>
  <input type="date" id="mpDate" value="<?= esc($date, 'attr') ?>" aria-label="Date">
  <button type="button" class="btn btn-ghost" id="mpNext" aria-label="Next day">›</button>
  <button type="button" class="btn btn-ghost" id="mpToday">Today</button>
  <span class="mp-day" id="mpDay"></span>
  <?php if ($teachers): ?>
  <select id="mpWho" aria-label="Teacher"><?php foreach ($teachers as $t): ?><option value="<?= $t['id'] ?>"<?= $t['id'] === $who ? ' selected' : '' ?>><?= esc($t['name']) ?><?= $t['designation'] ? ' · ' . esc($t['designation']) : '' ?></option><?php endforeach ?></select>
  <?php endif ?>
</div>
<div class="iv-tiles" id="mpTiles"></div>
<div id="mpPend"></div>
<div class="ls-list" id="mpList"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<?= view('school/admin/_lesson') ?>
<script>
(function () {
  var BASE = <?= $J($base) ?>, ME = <?= (int) $me['id'] ?>, dateI = document.getElementById('mpDate'), whoS = document.getElementById('mpWho');
  function who() { return whoS ? +whoS.value : ME; }
  function iso(d) { return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); }
  function shift(n) { var d = new Date(dateI.value + 'T00:00'); d.setDate(d.getDate() + n); dateI.value = iso(d); load(); }
  function url() { var u = new URL(location.href); u.searchParams.set('date', dateI.value); whoS ? u.searchParams.set('teacher', whoS.value) : u.searchParams.delete('teacher'); history.replaceState(null, '', u); }
  function load() {
    url();
    var cal = document.getElementById('mpCal'); cal.href = BASE + '/my-periods/calendar?month=' + dateI.value.slice(0, 7) + (whoS ? '&teacher=' + whoS.value : '');
    var d = new Date(dateI.value + 'T00:00');
    document.getElementById('mpDay').textContent = d.toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long' });
    document.getElementById('mpTitle').textContent = whoS && who() !== ME ? 'Periods · ' + whoS.options[whoS.selectedIndex].text.split(' · ')[0] : 'My Periods';
    fetch(BASE + '/my-periods/data?date=' + dateI.value + (whoS ? '&teacher=' + whoS.value : ''), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      var rows = j.rows, mineRows = rows.filter(function (r) { return r.teacher === j.who && !(r.on_leave && !r.is_sub); });
      var filled = mineRows.filter(function (r) { return r.log; }).length, subs = mineRows.filter(function (r) { return r.is_sub; }).length;
      document.getElementById('mpTiles').innerHTML = j.holiday || !rows.length ? '' :
        '<div class="iv-tile"><small>Periods</small><b>' + mineRows.length + '</b></div><div class="iv-tile"><small>Filled</small><b style="color:var(--c-green)">' + filled + '</b></div>' +
        '<div class="iv-tile' + (mineRows.length - filled && j.date < j.today ? ' warn' : '') + '"><small>' + (j.date < j.today ? 'Not filled' : 'To fill') + '</small><b>' + (mineRows.length - filled) + '</b></div><div class="iv-tile"><small>As substitute</small><b>' + subs + '</b></div>';
      var p = j.pending;
      document.getElementById('mpPend').innerHTML = p.length ? '<div class="mp-pend"><b>' + p.length + ' period' + (p.length === 1 ? '' : 's') + ' from the last 14 days not filled yet</b><div class="iv-acts">' + p.slice(0, 12).map(function (x) {
        return '<button type="button" class="btn btn-ghost" data-go="' + x.date + '|' + x.key + '">' + LESSON.d2(x.date) + ' · P' + x.p + ' · ' + INV.esc(x.label) + ' ' + INV.esc(x.subject) + '</button>';
      }).join('') + (p.length > 12 ? '<span class="iv-small iv-muted" style="align-self:center">+' + (p.length - 12) + ' more</span>' : '') + '</div></div>' : '';
      var L = document.getElementById('mpList');
      if (j.holiday) L.innerHTML = '<div class="iv-empty">🎉 Holiday: ' + INV.esc(j.holiday) + '</div>';
      else if (!rows.length) L.innerHTML = '<div class="iv-empty">No periods on this day in the timetable.</div>';
      else L.innerHTML = rows.map(function (r) { return LESSON.card(r, { date: j.date, today: j.today, self: j.who, who: false }); }).join('');
    }).catch(function () { EwtUI.notify.error('Could not load the periods.'); });
  }
  document.getElementById('mpList').addEventListener('click', function (e) { var b = e.target.closest('[data-open]'); if (b) LESSON.open(dateI.value, b.dataset.open, load); });
  document.getElementById('mpPend').addEventListener('click', function (e) { var b = e.target.closest('[data-go]'); if (!b) return; var x = b.dataset.go.split('|'); dateI.value = x[0]; load(); LESSON.open(x[0], x[1], load); });
  document.getElementById('mpPrev').onclick = function () { shift(-1); };
  document.getElementById('mpNext').onclick = function () { shift(1); };
  document.getElementById('mpToday').onclick = function () { dateI.value = iso(new Date()); load(); };
  dateI.onchange = load; if (whoS) whoS.onchange = load;
  load();
})();
</script>
<?= $this->endSection() ?>
