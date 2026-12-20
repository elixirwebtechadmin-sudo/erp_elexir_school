<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$withLocks = array_filter($versions, static fn ($v) => (int) $v['locks'] > 0);
?>
<?= view('school/admin/_tt_css') ?>
<style>
.gx{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.4fr);gap:16px;align-items:start}@media(max-width:1000px){.gx{grid-template-columns:1fr}}.gx>*{min-width:0}
.facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:14px}.facts div{border:1px solid var(--line);border-radius:12px;padding:8px 10px;background:var(--surface-2)}.facts small{display:block;font-size:11px;color:var(--muted);font-weight:700}.facts b{font-size:17px}
.gf{display:grid;gap:12px}.gf .row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px}@media(max-width:480px){.gf .row{grid-template-columns:1fr}}.gf .field{margin:0}.gf input,.gf select{max-width:100%;min-width:0}
.seg{display:flex;gap:6px;flex-wrap:wrap}.seg label{position:relative;cursor:pointer}.seg input{position:absolute;opacity:0}.seg span{display:inline-block;padding:8px 12px;border-radius:10px;border:1.5px solid var(--line);font-weight:700;font-size:13px}
.seg input:checked+span{background:var(--school);border-color:var(--school);color:#fff}.seg input:focus-visible+span{outline:2px solid var(--school);outline-offset:2px}
.tvl{display:grid;gap:12px}
.tvc{border:1.5px solid var(--line);border-radius:16px;padding:14px;background:var(--surface);display:grid;gap:10px;align-content:start}
.tvc.inuse{border-color:var(--c-green);box-shadow:0 0 0 3px color-mix(in srgb,var(--c-green) 14%,transparent)}.tvc.new{animation:hl 2.5s ease-out}@keyframes hl{from{background:color-mix(in srgb,var(--school) 16%,var(--surface))}}
.tvh{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.tvh h3{margin:0;font-size:15.5px;flex:1;min-width:0;overflow-wrap:anywhere}
.badge{font-size:11px;font-weight:800;padding:2px 9px;border-radius:99px;white-space:nowrap}.badge.Applied{background:var(--c-green);color:#fff}.badge.Draft{background:var(--surface-2);color:var(--muted)}.badge.Saved{background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue)}
.badge.best{background:color-mix(in srgb,var(--c-amber) 18%,transparent);color:var(--c-amber)}
.tq{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}@media(max-width:560px){.tq{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tq div{border-radius:10px;padding:6px 8px;background:var(--surface-2);min-width:0}.tq small{display:block;font-size:10.5px;color:var(--muted);font-weight:700}.tq b{font-size:14px}
.tq .g b{color:var(--c-green)}.tq .r b{color:var(--c-red)}.tq .o b{color:var(--c-amber)}
.tvm{font-size:12px;color:var(--muted)}
.tvd{font-size:12.5px}.tvd summary{cursor:pointer;font-weight:700;color:var(--ink)}.tvd ul{margin:6px 0 0;padding-left:18px;display:grid;gap:2px}
.tva{display:flex;gap:6px;flex-wrap:wrap}.tva .btn{min-height:34px;font-size:12.5px;padding:0 12px}
.busy{position:fixed;inset:0;background:rgba(0,0,0,.45);display:grid;place-items:center;z-index:200}.busy div{background:var(--surface);border-radius:18px;padding:22px 26px;text-align:center;max-width:320px;box-shadow:0 20px 60px rgba(0,0,0,.3)}
.busy .sp{width:40px;height:40px;border:4px solid var(--line);border-top-color:var(--school);border-radius:50%;animation:s 1s linear infinite;margin:0 auto 12px}@keyframes s{to{transform:rotate(360deg)}}
</style>
<section class="page-head">
  <div><h1>Generate timetable</h1><p>Make one or more timetables from the setup, compare them, open any in the editor, and apply the one you like. Every timetable is kept, so you can go back to an older one any time.</p></div>
</section>
<?= view('school/admin/_tt_steps', ['on' => 6, 'base' => $base]) ?>
<div class="gx">
  <section class="card">
    <div class="card-head" style="margin-bottom:10px"><h2>New timetable</h2></div>
    <div class="facts">
      <div><small>Sections</small><b><?= count($gen) ?></b><?= count($gen) < $allSections ? ' <span class="small muted">of ' . $allSections . '</span>' : '' ?></div>
      <div><small>Periods to place a week</small><b><?= number_format($weekly) ?></b></div>
      <div><small>Periods in a week</small><b><?= $periods ?></b> <span class="small muted">per section</span></div>
      <div><small>Teachers</small><b><?= $teachers ?></b></div>
    </div>
    <?php if (count($gen) < $allSections): ?><p class="small muted" style="margin-top:0">Only the ticked classes are made. The other classes keep their periods from the timetable in use, and their teachers are kept free at those times.</p><?php endif ?>
    <?php if (! $weekly): ?><div class="tt-note">No periods to place yet. Set periods per week in <a href="<?= esc($base . '/tt/setup', 'attr') ?>">Generate Settings</a>.</div><?php endif ?>
    <form class="gf" id="gForm">
      <div class="field"><label for="gName">Name</label><input id="gName" maxlength="60" value="Timetable <?= date('d M') ?>"></div>
      <div class="row">
        <div class="field"><label>Options to make</label><div class="seg"><?php foreach ([1, 2, 3, 4, 5] as $n): ?><label><input type="radio" name="options" value="<?= $n ?>"<?= $n === 3 ? ' checked' : '' ?>><span><?= $n ?></span></label><?php endforeach ?></div></div>
        <div class="field"><label>How hard to try</label><div class="seg"><label><input type="radio" name="seconds" value="10" checked><span>Quick (~10 s)</span></label><label><input type="radio" name="seconds" value="30"><span>Thorough (~30 s)</span></label></div></div>
      </div>
      <div class="field"><label for="gBase">Keep locked periods from</label><select id="gBase"><option value="">— Start fresh —</option><?php foreach ($withLocks as $v): ?><option value="<?= $v['id'] ?>"><?= esc($v['name']) ?> (<?= (int) $v['locks'] ?> locked)</option><?php endforeach ?></select>
        <small class="muted">Lock periods in the editor; they stay exactly where they are in the new timetable.</small></div>
      <button class="btn btn-brand" type="submit" id="gBtn" style="min-height:48px;font-size:15px;justify-content:center"<?= $weekly ? '' : ' disabled' ?>><?= ic('refresh') ?>Generate</button>
    </form>
    <p class="small muted" style="margin:12px 0 0">Rules: class teacher in Period 1 <b><?= $s['class_teacher_first'] ? 'on' : 'off' ?></b> · practicals one at a time <b><?= $s['practical_exclusive'] ? 'on' : 'off' ?></b> · most <?= (int) $s['max_same_subject_day'] ?> of a subject a day · most <?= (int) $s['max_continuous'] ?> periods in a row. <a href="<?= esc($base . '/tt/setup', 'attr') ?>">Change</a></p>
  </section>
  <section class="card">
    <div class="card-head" style="margin-bottom:10px"><h2>Timetables<small><?= count($versions) ?> saved · the one in use is green</small></h2></div>
    <?php if (! $versions): ?><div class="empty" style="padding:20px;text-align:center;color:var(--muted)">None yet. Generate the first one.</div><?php endif ?>
    <div class="tvl" id="vl">
      <?php foreach ($versions as $v): $st = $v['stats']; $tot = (int) ($st['total'] ?? 0); $pl = (int) ($st['placed'] ?? 0); $pct = $tot ? round($pl * 100 / $tot) : 0; ?>
      <article class="tvc<?= $v['status'] === 'Applied' ? ' inuse' : '' ?>" data-id="<?= $v['id'] ?>">
        <div class="tvh"><h3><?= esc($v['name']) ?></h3><span class="badge <?= $v['status'] ?>"><?= $v['status'] === 'Applied' ? 'In use' : $v['status'] ?></span><?= ! empty($st['best']) ? '<span class="badge best">Best of this run</span>' : '' ?></div>
        <?php if ($tot): ?>
        <div class="tq">
          <div class="<?= $pl === $tot ? 'g' : 'r' ?>"><small>Placed</small><b><?= $pl ?>/<?= $tot ?></b> <span class="small muted"><?= $pct ?>%</span></div>
          <div class="<?= ($st['ct'][1] ?? 0) && $st['ct'][0] < $st['ct'][1] ? 'o' : 'g' ?>"><small>Class teacher P1</small><b><?= (int) ($st['ct'][0] ?? 0) ?>/<?= (int) ($st['ct'][1] ?? 0) ?></b></div>
          <div class="<?= ($st['twice'] ?? 0) ? 'o' : 'g' ?>"><small>Same subject twice a day</small><b><?= (int) ($st['twice'] ?? 0) ?></b></div>
          <div><small>Teacher free gaps</small><b><?= (int) ($st['gaps'] ?? 0) ?></b></div>
        </div>
        <?php endif ?>
        <?php if (! empty($st['unplaced']) || ! empty($st['bent']) || ! empty($st['auto']) || ! empty($st['warnings'])): ?>
        <details class="tvd"><summary><?= ! empty($st['unplaced']) ? count($st['unplaced']) . ' lesson(s) not placed · ' : '' ?><?= ! empty($st['bent']) ? count($st['bent']) . ' limit(s) bent · ' : '' ?>details</summary><ul>
          <?php foreach ($st['unplaced'] ?? [] as $u): ?><li style="color:var(--c-red)">Not placed: <?= esc($u['name'] ?? (($secLabel[$u['sec']] ?? '?') . ' ' . ($subName[$u['sub']] ?? '?'))) ?> × <?= (int) $u['n'] ?> — add them by hand in the editor, or free the teacher / class</li><?php endforeach ?>
          <?php foreach ($st['bent'] ?? [] as $b): ?><li style="color:var(--c-amber)">More than the “a day” / “in a row” limit: <?= esc($b) ?></li><?php endforeach ?>
          <?php foreach ($st['warnings'] ?? [] as $w): ?><li><?= esc($w) ?></li><?php endforeach ?>
          <?php foreach ($st['auto'] ?? [] as $a): ?><li class="muted">Teacher picked: <?= esc($a) ?></li><?php endforeach ?>
        </ul></details>
        <?php endif ?>
        <div class="tvm">Made <?= date('d M Y, h:i A', strtotime($v['created_at'])) ?> by <?= esc($v['by_name'] ?? '—') ?><?= $v['updated_at'] ? ' · edited ' . date('d M, h:i A', strtotime($v['updated_at'])) : '' ?><?= $v['applied_at'] ? ' · applied ' . date('d M, h:i A', strtotime($v['applied_at'])) : '' ?><?= (int) $v['locks'] ? ' · ' . (int) $v['locks'] . ' locked' : '' ?><?= $v['note'] ? ' · ' . esc($v['note']) : '' ?></div>
        <div class="tva">
          <a class="btn btn-ghost" href="<?= esc($base . '/tt/editor/' . $v['id'], 'attr') ?>"><?= ic('edit') ?>Edit</a>
          <a class="btn btn-ghost" href="<?= esc($base . '/tt/view/school?v=' . $v['id'], 'attr') ?>"><?= ic('eye') ?>View</a>
          <?php if ($v['status'] !== 'Applied'): ?><button type="button" class="btn btn-brand" data-apply="<?= $v['id'] ?>" data-name="<?= esc($v['name'], 'attr') ?>"><?= ic('check') ?>Apply</button><?php endif ?>
          <button type="button" class="btn btn-ghost" data-copy="<?= $v['id'] ?>">Copy</button>
          <button type="button" class="btn btn-ghost" data-rename="<?= $v['id'] ?>" data-name="<?= esc($v['name'], 'attr') ?>">Rename</button>
          <?php if ($v['status'] !== 'Applied'): ?><button type="button" class="btn btn-ghost" data-del="<?= $v['id'] ?>" data-name="<?= esc($v['name'], 'attr') ?>" style="color:var(--c-red)">Delete</button><?php endif ?>
        </div>
      </article>
      <?php endforeach ?>
    </div>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/tt/') ?>;
  var qb = new URLSearchParams(location.search).get('base'); if (qb && document.querySelector('#gBase option[value="' + qb + '"]')) { $('#gBase').value = qb; $('#gBase').closest('.field').style.outline = '2px solid var(--school)'; $('#gBase').closest('.field').style.borderRadius = '10px'; }
  var hl = new URLSearchParams(location.search).get('new'); if (hl) hl.split(',').forEach(function (id) { var c = document.querySelector('.tvc[data-id="' + id + '"]'); if (c) c.classList.add('new'); });
  var busy = function (on, text) { var b = $('#busy'); if (on && !b) { b = document.createElement('div'); b.id = 'busy'; b.className = 'busy'; b.innerHTML = '<div><div class="sp"></div><b>Making timetables…</b><p class="small muted" style="margin:6px 0 0" id="busyT"></p></div>'; document.body.appendChild(b); }
    if (b) { if (on) $('#busyT').textContent = text || ''; else b.remove(); } };
  $('#gForm').addEventListener('submit', function (e) { e.preventDefault();
    var secs = +document.querySelector('input[name=seconds]:checked').value, opts = +document.querySelector('input[name=options]:checked').value, t0 = Date.now();
    busy(true, 'Trying many different orders and keeping the best ' + opts + '. Up to about ' + secs + ' seconds.');
    var tick = setInterval(function () { var s = Math.round((Date.now() - t0) / 1000); $('#busyT') && ($('#busyT').textContent = s + ' s… trying many orders and keeping the best ' + opts + '.'); }, 1000);
    ewtPost(base + 'generate', { name: $('#gName').value, options: opts, seconds: secs, base: $('#gBase').value }).then(function (j) { clearInterval(tick); busy(false);
      if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); setTimeout(function () { location.href = location.pathname + '?new=' + j.ids.join(','); }, 900); })
      .catch(function () { clearInterval(tick); busy(false); U.notify.error('It took too long or failed. Try “Quick”, fewer options, or check the setup.'); });
  });
  var act = function (url, data, after) { ewtPost(url, data || {}).then(function (j) { if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); setTimeout(function () { after ? after(j) : location.reload(); }, 800); }); };
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-apply]'), c = e.target.closest('[data-copy]'), r = e.target.closest('[data-rename]'), d = e.target.closest('[data-del]');
    if (a) U.confirm({ title: 'Use “' + a.dataset.name + '” as the school timetable?', text: 'Students, parents and teachers will see this timetable. The one in use now is kept under Saved.', confirmText: 'Apply' }).then(function (y) { if (y) act(base + 'versions/' + a.dataset.apply + '/apply'); });
    if (c) act(base + 'versions/' + c.dataset.copy + '/copy', {}, function (j) { location.href = location.pathname + '?new=' + j.id; });
    if (r) U.prompt({ title: 'Rename timetable', text: 'A name that tells them apart, e.g. “Final with Saturday change”.', value: r.dataset.name, validate: function (v) { return (v || '').trim() ? '' : 'Write a name.'; } }).then(function (v) { if (v) act(base + 'versions/' + r.dataset.rename + '/rename', { name: v }); });
    if (d) U.confirm({ title: 'Delete “' + d.dataset.name + '”?', text: 'This timetable and its changes are deleted. This can’t be undone.', danger: true, confirmText: 'Delete' }).then(function (y) { if (y) act(base + 'versions/' + d.dataset.del + '/delete'); });
  });
})();
</script>
<?= $this->endSection() ?>
