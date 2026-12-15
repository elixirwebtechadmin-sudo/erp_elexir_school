<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Timetable;
$isSub = $kind === 'subject';
$list  = array_map(static function ($i) use ($blocks, $isSub) {
    $cells = [];
    foreach ($blocks[$i['id']] ?? [] as $d => $ps) { foreach ($ps as $p => $_) { $cells[] = $d . '-' . $p; } }
    return ['id' => (int) $i['id'], 'name' => $isSub ? $i['name'] : 'Class ' . $i['name'], 'type' => $isSub ? $i['type'] : null, 'sub' => $isSub ? $i['short_name'] : count($i['sections']) . ' section' . (count($i['sections']) === 1 ? '' : 's'), 'blocked' => $cells];
}, $items);
?>
<?= view('school/admin/_tt_css') ?>
<style>
.av{display:grid;grid-template-columns:280px minmax(0,1fr);gap:16px;align-items:start}@media(max-width:900px){.av{grid-template-columns:1fr}}.av>*{min-width:0}
.il{display:grid;gap:4px;max-height:68vh;overflow:auto}@media(max-width:900px){.il{max-height:none;display:flex;overflow-x:auto;gap:6px;padding-bottom:4px}}
.il button{all:unset;box-sizing:border-box;cursor:pointer;display:flex;gap:8px;align-items:center;padding:9px 10px;border-radius:12px;border:1.5px solid transparent;min-width:0}
@media(max-width:900px){.il button{flex:0 0 auto;border-color:var(--line)}}
.il button:hover{background:var(--surface-2)}.il button.on{border-color:var(--school);background:color-mix(in srgb,var(--school) 8%,var(--surface))}
.il button span.n{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:700;font-size:13.5px}
.il .b{font-size:11px;font-weight:800;padding:1px 7px;border-radius:99px;background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red);white-space:nowrap}
.il .ok{font-size:11px;color:var(--c-green);font-weight:800}
.ilsr{width:100%;min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;margin-bottom:8px;font:inherit;background:var(--surface);color:var(--ink);box-sizing:border-box}
.gh{display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:10px}.gh h2{margin:0;font-size:18px}
</style>
<section class="page-head">
  <div><h1><?= esc($title) ?></h1><p><?= $isSub ? 'Choose when each subject can be taught. Red periods are never used for that subject (for example Games only in the last periods, or no Maths after lunch).' : 'Choose which periods each class is in school for timetabling. Red periods stay empty for every section of that class (for example Nursery goes home after period 5).' ?> Tap a cell, a day or a period number to switch it.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . ($isSub ? '/tt/availability/class' : '/tt/teachers'), 'attr') ?>">Next: <?= $isSub ? 'Class availability' : 'Teachers' ?> →</a></div>
</section>
<?= view('school/admin/_tt_steps', ['on' => $isSub ? 2 : 3, 'base' => $base]) ?>
<?php if (! $list): ?><div class="card empty" style="padding:24px"><?= $isSub ? 'No subjects yet. Add them in Configuration → Subjects.' : 'No classes are switched on for this session.' ?></div><?php else: ?>
<div class="av">
  <section class="card"><input type="search" class="ilsr" id="isr" placeholder="Find <?= $isSub ? 'a subject' : 'a class' ?>…" aria-label="Find"><div class="il" id="il" role="listbox"></div></section>
  <section class="card">
    <div class="gh"><h2 id="gT"></h2><div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-ghost" id="allY">All available</button><button type="button" class="btn btn-brand" id="save"><?= ic('check') ?>Save</button></div></div>
    <div id="grid"></div>
    <div class="ag-key"><span><i class="y"></i>Can be used</span><span><i class="n"></i>Not available</span><span id="gCount"></span></div>
  </section>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_tt_grid') ?>
<script>
(function () {
  if (!document.getElementById('grid')) return;
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, items = <?= json_encode($list) ?>, cur = 0, dirty = false, kind = <?= json_encode($kind) ?>;
  var g = ttGrid($('#grid'), { days: <?= json_encode($days) ?>, short: <?= json_encode(Timetable::SHORT) ?>, pbd: <?= json_encode((object) $pbd) ?>, maxP: <?= (int) $maxP ?>, times: <?= json_encode((object) $times) ?>,
    onChange: function () { dirty = true; count(); } });
  var count = function () { var n = g.count(); $('#gCount').textContent = n ? n + ' period' + (n === 1 ? '' : 's') + ' not available' : 'Available in every period'; };
  var list = function () { var q = $('#isr').value.trim().toLowerCase();
    $('#il').innerHTML = items.map(function (it, i) { if (q && it.name.toLowerCase().indexOf(q) < 0) return '';
      return '<button type="button" role="option" data-i="' + i + '" class="' + (i === cur ? 'on' : '') + '" aria-selected="' + (i === cur) + '"><span class="n">' + esc(it.name) + '</span>' + (it.type && it.type !== 'scholastic' ? '<span class="sub ' + it.type + '">' + it.type.replace('_', '-') + '</span>' : '') +
        (it.blocked.length ? '<span class="b">' + it.blocked.length + ' off</span>' : '<span class="ok">✓</span>') + '</button>'; }).join(''); };
  var pick = function (i) { var go = function () { cur = i; dirty = false; g.set(items[i].blocked); $('#gT').textContent = items[i].name; count(); list(); };
    if (dirty) U.confirm({ title: 'Leave without saving?', text: 'Changes to ' + items[cur].name + ' are not saved.', confirmText: 'Leave' }).then(function (y) { if (y) go(); }); else go(); };
  $('#il').addEventListener('click', function (e) { var b = e.target.closest('[data-i]'); if (b) pick(+b.dataset.i); });
  $('#isr').addEventListener('input', list);
  $('#allY').onclick = function () { g.set([]); dirty = true; count(); };
  $('#save').onclick = function () { var b = this, it = items[cur]; b.disabled = true;
    ewtPost(<?= json_encode($base . '/tt/availability/') ?> + kind, { ref: it.id, blocked: g.get().join(',') }).then(function (j) { b.disabled = false;
      if (j.error) { U.notify.error(j.error); return; } it.blocked = g.get(); dirty = false; list(); U.notify.success(j.message); }).catch(function () { b.disabled = false; U.notify.error('Not saved.'); }); };
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  pick(0);
})();
</script>
<?= $this->endSection() ?>
