<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$types   = ['scholastic' => 'Scholastic', 'co_scholastic' => 'Co-scholastic', 'practical' => 'Practical', 'other' => 'Other'];
$cname   = '';
foreach ($classes as $c) { if ($c['id'] === $classId) { $cname = $c['name']; } }
$noStaff = ! array_filter($staff, static fn ($s) => $s['status'] === 'Active');
$staffBy = array_column($staff, null, 'id');
?>
<style>
.bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px}
.dd{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px}
.cls-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.cls-tabs a{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:6px 12px;font-size:12.5px;font-weight:600;color:var(--muted)}
.cls-tabs a.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}
.cls-tabs a.ok::after{content:' ✓';color:var(--c-green)}.cls-tabs a.part::after{content:' •';color:var(--c-amber)}
.st-wrap{overflow:auto;border:1px solid var(--line);border-radius:12px}
.st{border-collapse:separate;border-spacing:0;font-size:13px;min-width:100%}
.st th,.st td{border-bottom:1px solid var(--line);padding:7px 8px;background:var(--surface);vertical-align:middle}
.st thead th{background:var(--surface-2);font-size:12px;position:sticky;top:0;z-index:1;text-align:left;white-space:nowrap}
.st th.sub{position:sticky;left:0;z-index:1;background:var(--surface-2);text-align:left;min-width:190px}
.st thead th.sub{z-index:2}
.st th.sub small{display:block;font-weight:500;color:var(--muted);font-size:11px}
.st select{width:100%;min-width:190px;min-height:36px;border:1px solid var(--line);border-radius:9px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:12.5px}
.st select.ch{border-color:var(--c-amber);background:color-mix(in srgb,var(--c-amber) 10%,var(--surface))}
.st select.empty{color:var(--muted);border-style:dashed}
.st .na{color:var(--muted);font-size:12px;font-style:italic}
.fillr{border:0;background:none;color:var(--school);font-size:11px;font-weight:600;cursor:pointer;padding:0;margin-top:2px}
.tgrp td{background:var(--surface-2)!important;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);font-weight:700;padding:5px 10px!important}
.savebar{position:sticky;bottom:12px;z-index:5;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-top:14px;padding:12px 14px;border-radius:14px;background:var(--surface);border:1px solid var(--line);box-shadow:0 8px 30px rgba(0,0,0,.08)}
.load{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:10px}
.ld{border:1px solid var(--line);border-radius:14px;padding:11px 13px;background:var(--surface-2);font-size:12.5px}
.ld h4{margin:0 0 6px;font-size:14px;display:flex;gap:8px;align-items:baseline;justify-content:space-between}
.ld h4 small{font-weight:600;color:var(--muted);font-size:11.5px;white-space:nowrap}
.ld .ctb{display:inline-block;font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:color-mix(in srgb,var(--school) 14%,transparent);color:var(--school);margin:0 4px 4px 0}
.ld ul{margin:0;padding:0;list-style:none;display:grid;gap:3px}.ld li b{font-weight:600}.ld li span{color:var(--muted)}
.ld.free{opacity:.65}
</style>
<section class="page-head">
  <div><h1>Subject teachers</h1><p>Choose who teaches each subject in each section. Subjects come from <b>Subjects</b> (what each section studies). “Same for all sections” copies a teacher across the row.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/config/class-teachers?ses=' . $ses, 'attr') ?>">Class teacher</a><a class="btn btn-ghost" href="<?= esc($base . '/subjects?ses=' . $ses . '#assign', 'attr') ?>">Subjects of classes</a></div>
</section>
<section class="card blue">
  <div class="bar">
    <form method="get" style="display:flex;gap:8px;align-items:center"><label class="small muted" for="ses">Session</label>
      <select id="ses" name="ses" class="dd" onchange="this.form.submit()"><?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $ses ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?></select></form>
    <?php if (count($sessions) > 1): ?>
    <form method="post" action="<?= esc($base . '/config/teachers/copy', 'attr') ?>" style="display:flex;gap:6px" data-confirm="Every class’s subject teachers for this session are replaced by the other session’s, where the same section still studies the subject. Disabled staff are skipped." data-confirm-title="Copy subject teachers?" data-confirm-text="Copy">
      <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>"><input type="hidden" name="what" value="subject">
      <label class="small muted" style="align-self:center">Copy from</label><select name="from" class="dd" aria-label="Copy from session"><?php foreach ($sessions as $s): if ((int) $s['id'] === $ses) { continue; } ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?></select>
      <button class="btn btn-ghost" type="submit">Copy all classes</button>
    </form>
    <?php endif ?>
  </div>
  <?php if ($noStaff): ?><p class="small" style="padding:10px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,transparent)">No active staff yet. <a class="linkbtn" href="<?= esc($base . '/staff/new', 'attr') ?>">Add staff</a> first.</p><?php endif ?>
  <?php if (! $classes): ?>
    <p class="muted">No classes are running in this session. Switch them on in <a class="linkbtn" href="<?= esc($base . '/config#classes', 'attr') ?>">Classes &amp; Sections</a>.</p>
  <?php else: ?>
  <nav class="cls-tabs" aria-label="Class">
    <?php foreach ($classes as $c): $m = $done[$c['id']] ?? null; ?><a href="?ses=<?= $ses ?>&class=<?= $c['id'] ?>" class="<?= $c['id'] === $classId ? 'on' : '' ?> <?= $m === null ? '' : ((int) $m === 0 ? 'ok' : 'part') ?>" title="<?= $m === null ? 'No subjects set' : ((int) $m === 0 ? 'Every subject has a teacher' : (int) $m . ' without a teacher') ?>">Class <?= esc($c['name']) ?></a><?php endforeach ?>
  </nav>
  <?php if (! $subjects): ?>
    <p class="muted">Class <?= esc($cname) ?> has no subjects in this session yet. Set them in <a class="linkbtn" href="<?= esc($base . '/subjects?ses=' . $ses . '&class=' . $classId . '#assign', 'attr') ?>">Subjects → Assign to classes</a>.</p>
  <?php else: ?>
  <form method="post" id="stForm" action="<?= esc($base . '/config/subject-teachers', 'attr') ?>">
    <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>"><input type="hidden" name="class" value="<?= $classId ?>">
    <div class="st-wrap">
      <table class="st">
        <thead><tr><th class="sub">Subject \ Section</th><?php foreach ($sections as $s): ?><th>Class <?= esc($cname . '-' . $s['section']) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php $lastType = null; foreach ($subjects as $sub): ?>
          <?php if ($sub['type'] !== $lastType): $lastType = $sub['type']; ?><tr class="tgrp"><td colspan="<?= count($sections) + 1 ?>"><?= $types[$sub['type']] ?></td></tr><?php endif ?>
          <tr data-sub="<?= $sub['id'] ?>"><th class="sub"><?= esc($sub['name']) ?><?php if (count($sections) > 1): ?><br><button type="button" class="fillr" data-fill="<?= $sub['id'] ?>">Same for all sections</button><?php endif ?></th>
            <?php foreach ($sections as $s): $secId = (int) $s['section_id']; ?>
              <td><?php if (! empty($taught[$secId][$sub['id']])): $sel = (int) ($cur[$secId][$sub['id']] ?? 0); ?>
                <select name="st[<?= $secId ?>][<?= $sub['id'] ?>]" data-o="<?= $sel ?: '' ?>" class="<?= $sel ? '' : 'empty' ?>" aria-label="<?= esc($sub['name'] . ' teacher, ' . $cname . '-' . $s['section'], 'attr') ?>"><?= view('school/admin/_staff_options', ['staff' => $staff, 'sel' => $sel]) ?></select>
              <?php else: ?><span class="na">Not studied</span><?php endif ?></td>
            <?php endforeach ?>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <div class="savebar"><span class="small muted" id="chg">No unsaved changes</span><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save Class <?= esc($cname) ?></button></div>
  </form>
  <?php endif ?>
  <?php endif ?>
</section>

<section class="card purple">
  <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Teacher workload<small>Every class, this session. Saved assignments only.</small></h2>
    <input type="search" id="findT" class="dd" placeholder="Find a teacher or subject…" aria-label="Find a teacher or subject" style="margin-left:auto;min-width:200px"></div>
  <div class="load">
  <?php
  $rows = [];
  foreach ($staff as $t) { if ($t['status'] === 'Active' || isset($load[$t['id']])) { $rows[] = $t; } }
  usort($rows, static fn ($a, $b) => (($load[$b['id']]['n'] ?? 0) + count($load[$b['id']]['ct'] ?? [])) <=> (($load[$a['id']]['n'] ?? 0) + count($load[$a['id']]['ct'] ?? [])) ?: strcmp($a['name'], $b['name']));
  foreach ($rows as $t): $l = $load[$t['id']] ?? []; ?>
    <div class="ld <?= $l ? '' : 'free' ?>" data-q="<?= esc(mb_strtolower($t['name'] . ' ' . implode(' ', array_keys($l['subjects'] ?? []))), 'attr') ?>">
      <h4><span><?= esc($t['name']) ?><?= $t['status'] !== 'Active' ? ' <span class="small" style="color:var(--c-red)">(disabled)</span>' : '' ?></span><small><?= (int) ($l['n'] ?? 0) ?> subject class<?= (int) ($l['n'] ?? 0) === 1 ? '' : 'es' ?></small></h4>
      <?php foreach ($l['ct'] ?? [] as $ct): ?><span class="ctb">Class teacher <?= esc($ct) ?></span><?php endforeach ?>
      <?php if (! empty($l['subjects'])): ?><ul><?php foreach ($l['subjects'] as $sn => $secs): ?><li><b><?= esc($sn) ?></b> <span><?= esc(implode(', ', $secs)) ?></span></li><?php endforeach ?></ul>
      <?php elseif (empty($l['ct'])): ?><span class="small muted">Nothing assigned yet<?= $t['designation'] ? ' · ' . esc($t['designation']) : '' ?></span><?php endif ?>
    </div>
  <?php endforeach ?>
  </div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var fT = document.getElementById('findT');
  if (fT) fT.addEventListener('input', function () { var q = this.value.trim().toLowerCase(); document.querySelectorAll('.ld').forEach(function (d) { d.style.display = !q || d.dataset.q.indexOf(q) > -1 ? '' : 'none'; }); });
  var f = document.getElementById('stForm'); if (!f) return;
  var sels = [].slice.call(f.querySelectorAll('select')), dirty = 0;
  var refresh = function () {
    dirty = 0;
    sels.forEach(function (s) { var ch = s.value !== s.dataset.o; s.classList.toggle('ch', ch); s.classList.toggle('empty', !s.value); if (ch) dirty++; });
    document.getElementById('chg').textContent = dirty ? dirty + ' unsaved change' + (dirty > 1 ? 's' : '') : 'No unsaved changes';
  };
  f.addEventListener('change', refresh);
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-fill]'); if (!b) return;
    var row = [].slice.call(b.closest('tr').querySelectorAll('select')), v = (row.find(function (s) { return s.value; }) || {}).value;
    if (!v) { EwtUI.notify.info('Choose a teacher in one section first, then “Same for all sections”.'); return; }
    row.forEach(function (s) { if (s.querySelector('option[value="' + v + '"]')) s.value = v; }); refresh();
  });
  f.addEventListener('submit', function () { dirty = 0; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  refresh();
})();
</script>
<?= $this->endSection() ?>
