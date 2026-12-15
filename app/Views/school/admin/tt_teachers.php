<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Timetable;
$list = [];
foreach ($teachers as $id => $t) {
    $cells = [];
    foreach ($blocks[$id] ?? [] as $d => $ps) { foreach ($ps as $p => $_) { $cells[] = $d . '-' . $p; } }
    $pairs = array_map(static fn ($x) => ($subjects[$x[1]]['short_name'] ?? '?') . ' ' . ($sections[$x[0]] ?? '?'), $load[$id]['pairs'] ?? []);
    $list[] = ['id' => (int) $id, 'name' => $t['name'], 'role' => $t['designation'] ?: $t['role'], 'code' => $t['employee_code'], 'ts' => $ts[$id], 'blocked' => $cells,
        'teaches' => $pairs, 'periods' => (int) ($load[$id]['periods'] ?? 0), 'ct' => array_values(array_map(static fn ($s) => $sections[$s] ?? '?', array_keys(array_filter($ctOf, static fn ($u) => (int) $u === (int) $id))))];
}
?>
<?= view('school/admin/_tt_css') ?>
<style>
.av{display:grid;grid-template-columns:300px minmax(0,1fr);gap:16px;align-items:start}@media(max-width:960px){.av{grid-template-columns:1fr}}.av>*{min-width:0}
.il{display:grid;gap:4px;max-height:72vh;overflow:auto}@media(max-width:960px){.il{max-height:none;display:flex;overflow-x:auto;gap:6px;padding-bottom:4px}}
.il button{all:unset;box-sizing:border-box;cursor:pointer;display:grid;gap:2px;padding:9px 10px;border-radius:12px;border:1.5px solid transparent;min-width:0}
@media(max-width:960px){.il button{flex:0 0 auto;border-color:var(--line);max-width:220px}}
.il button:hover{background:var(--surface-2)}.il button.on{border-color:var(--school);background:color-mix(in srgb,var(--school) 8%,var(--surface))}
.il b{font-size:13.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.il small{color:var(--muted);font-size:11.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.il .wk{font-weight:800;color:var(--school)}
.ilsr{width:100%;min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;margin-bottom:8px;font:inherit;background:var(--surface);color:var(--ink);box-sizing:border-box}
.gh{display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px}.gh h2{margin:0;font-size:18px}.gh small{display:block;font-size:12.5px;color:var(--muted);font-weight:500}
.cfg{font-size:12.5px;padding:10px 12px;border-radius:12px;background:var(--surface-2);margin-bottom:14px;display:grid;gap:4px}.cfg b{color:var(--ink)}
.nums{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px}.nums .field{margin:0}.nums input{width:110px}
.chips{display:flex;gap:6px;flex-wrap:wrap}.chips label{display:inline-flex;gap:6px;align-items:center;font-size:12.5px;border:1px solid var(--line);border-radius:99px;padding:4px 10px;cursor:pointer;user-select:none}
.chips label:has(input:checked){border-color:var(--school);background:color-mix(in srgb,var(--school) 10%,var(--surface));color:var(--school);font-weight:700}
.chips input{accent-color:var(--school);margin:0}
.blk{margin-bottom:16px}.blk>.lab{font-size:12.5px;font-weight:800;color:var(--muted);margin-bottom:6px;display:flex;justify-content:space-between;gap:8px}
.blk .lab button{font-size:12px}
</style>
<section class="page-head">
  <div><h1>Teacher settings</h1><p>For each teacher: the most periods a day (and week), which subjects and classes they can teach (used when Configuration has no subject teacher for a class), and when they are available. Class and subject teachers come from Configuration.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/config/subject-teachers', 'attr') ?>">Subject teachers</a><a class="btn btn-ghost" href="<?= esc($base . '/tt/setup', 'attr') ?>">Next: Setup →</a></div>
</section>
<?= view('school/admin/_tt_steps', ['on' => 4, 'base' => $base]) ?>
<?php if (! $list): ?><div class="card empty" style="padding:24px">No teachers yet. Add them in Staff Management.</div><?php else: ?>
<div class="av">
  <section class="card"><input type="search" class="ilsr" id="isr" placeholder="Find a teacher…" aria-label="Find a teacher"><div class="il" id="il" role="listbox"></div></section>
  <section class="card" id="panel">
    <div class="gh"><h2 id="tN"></h2><button type="button" class="btn btn-brand" id="save"><?= ic('check') ?>Save teacher</button></div>
    <div class="cfg" id="cfg"></div>
    <div class="nums">
      <div class="field"><label for="mDay">Most periods a day</label><input type="number" id="mDay" min="1" max="12"></div>
      <div class="field"><label for="mWeek">Most periods a week</label><input type="number" id="mWeek" min="1" max="72" placeholder="No limit"></div>
    </div>
    <div class="blk"><div class="lab"><span>Subjects they can teach</span><button type="button" class="linkbtn" data-all="subjects">All / none</button></div><div class="chips" id="cSub"><?php foreach ($subjects as $s): ?><label><input type="checkbox" value="<?= $s['id'] ?>"><?= esc($s['name']) ?></label><?php endforeach ?></div></div>
    <div class="blk"><div class="lab"><span>Classes they can teach</span><button type="button" class="linkbtn" data-all="classes">All / none</button></div><div class="chips" id="cCls"><?php foreach ($classes as $c): ?><label><input type="checkbox" value="<?= $c['id'] ?>"><?= esc($c['name']) ?></label><?php endforeach ?></div></div>
    <div class="blk"><div class="lab"><span>When they are available</span></div><div id="grid"></div>
      <div class="ag-key"><span><i class="y"></i>Can teach</span><span><i class="n"></i>Not available (meetings, part-time, other duty)</span><span id="gCount"></span></div></div>
  </section>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_tt_grid') ?>
<script>
(function () {
  if (!document.getElementById('grid')) return;
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, items = <?= json_encode($list) ?>, cur = 0, dirty = false;
  var g = ttGrid($('#grid'), { days: <?= json_encode($days) ?>, short: <?= json_encode(Timetable::SHORT) ?>, pbd: <?= json_encode((object) $pbd) ?>, maxP: <?= (int) $maxP ?>, times: <?= json_encode((object) $times) ?>, onChange: function () { dirty = true; count(); } });
  var count = function () { var n = g.count(); $('#gCount').textContent = n ? n + ' period' + (n === 1 ? '' : 's') + ' blocked' : ''; };
  var list = function () { var q = $('#isr').value.trim().toLowerCase();
    $('#il').innerHTML = items.map(function (t, i) { if (q && (t.name + ' ' + (t.code || '')).toLowerCase().indexOf(q) < 0) return '';
      return '<button type="button" role="option" data-i="' + i + '" class="' + (i === cur ? 'on' : '') + '"><b>' + esc(t.name) + '</b><small>' + esc(t.role || '') + (t.ct.length ? ' · CT ' + esc(t.ct.join(', ')) : '') + '</small><small><span class="wk">' + t.periods + '</span> periods/week from Configuration · max ' + t.ts.max_day + '/day</small></button>'; }).join(''); };
  var chk = function (box, vals) { box.querySelectorAll('input').forEach(function (c) { c.checked = vals.indexOf(+c.value) >= 0; }); };
  var vals = function (box) { return [].map.call(box.querySelectorAll('input:checked'), function (c) { return +c.value; }); };
  var pick = function (i) { var go = function () { cur = i; dirty = false; var t = items[i];
      $('#tN').innerHTML = esc(t.name) + '<small>' + esc([t.role, t.code].filter(Boolean).join(' · ')) + '</small>';
      $('#cfg').innerHTML = '<span>Class teacher of: <b>' + (t.ct.length ? esc(t.ct.join(', ')) : '—') + '</b></span><span>Teaches (Configuration): <b>' + (t.teaches.length ? esc(t.teaches.join(', ')) : 'nothing assigned yet') + '</b></span><span>Periods a week from Setup: <b>' + t.periods + '</b></span>';
      $('#mDay').value = t.ts.max_day; $('#mWeek').value = t.ts.max_week || ''; chk($('#cSub'), t.ts.subjects); chk($('#cCls'), t.ts.classes); g.set(t.blocked); count(); list(); };
    if (dirty) U.confirm({ title: 'Leave without saving?', text: 'Changes to ' + items[cur].name + ' are not saved.', confirmText: 'Leave' }).then(function (y) { if (y) go(); }); else go(); };
  $('#il').addEventListener('click', function (e) { var b = e.target.closest('[data-i]'); if (b) pick(+b.dataset.i); });
  $('#isr').addEventListener('input', list);
  ['#mDay', '#mWeek', '#cSub', '#cCls'].forEach(function (s) { $(s).addEventListener('input', function () { dirty = true; }); $(s).addEventListener('change', function () { dirty = true; }); });
  document.querySelectorAll('[data-all]').forEach(function (b) { b.onclick = function () { var box = b.dataset.all === 'subjects' ? $('#cSub') : $('#cCls'), all = box.querySelectorAll('input'), on = [].some.call(all, function (c) { return !c.checked; }); all.forEach(function (c) { c.checked = on; }); dirty = true; }; });
  $('#save').onclick = function () { var b = this, t = items[cur]; var md = +$('#mDay').value;
    if (!(md >= 1 && md <= 12)) { U.notify.error('Most periods a day: 1 to 12.'); return; } b.disabled = true;
    ewtPost(<?= json_encode($base . '/tt/teachers') ?>, { id: t.id, max_day: md, max_week: $('#mWeek').value, 'subjects[]': vals($('#cSub')), 'classes[]': vals($('#cCls')), blocked: g.get().join(',') }).then(function (j) {
      b.disabled = false; if (j.error) { U.notify.error(j.error); return; }
      t.ts = { max_day: md, max_week: $('#mWeek').value ? +$('#mWeek').value : null, subjects: vals($('#cSub')), classes: vals($('#cCls')) }; t.blocked = g.get(); dirty = false; list(); U.notify.success(j.message); }).catch(function () { b.disabled = false; U.notify.error('Not saved.'); }); };
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  pick(0);
})();
</script>
<?= $this->endSection() ?>
