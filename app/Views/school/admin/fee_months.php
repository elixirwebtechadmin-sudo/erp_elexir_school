<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$mn   = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$cls  = (int) (service('request')->getGet('class') ?: ($classes[0]['id'] ?? 0));
$mine = $assign[$cls] ?? [];
?>
<style>
.cls-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.cls-tabs a{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:6px 12px;font-size:12.5px;font-weight:600;color:var(--muted)}
.cls-tabs a.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}
.cls-tabs a.set::after{content:' ✓';color:var(--c-green)}
.fm-wrap{overflow:auto;border:1px solid var(--line);border-radius:12px}
.fm{border-collapse:separate;border-spacing:0;font-size:13px;min-width:100%}
.fm th,.fm td{border-bottom:1px solid var(--line);padding:8px 10px;background:var(--surface);text-align:center}
.fm thead th{background:var(--surface-2);font-size:12px;position:sticky;top:0}
.fm th.m{text-align:left;position:sticky;left:0;background:var(--surface-2);white-space:nowrap;min-width:150px}
.fm input{width:18px;height:18px;accent-color:var(--school);cursor:pointer}
.fm tr.off td,.fm tr.off th{opacity:.45}
.fm .tag{font-size:10.5px;font-weight:600;padding:1px 6px;border-radius:99px;background:color-mix(in srgb,var(--c-amber) 20%,transparent);margin-left:4px}
.fm .colbtn{border:0;background:none;color:var(--school);font-size:11px;cursor:pointer;font-weight:600;display:block;margin:2px auto 0}
.cl-pick{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0 14px}
.cl-pick label{display:inline-flex;gap:6px;align-items:center;border:1px solid var(--line);border-radius:99px;padding:5px 10px;font-size:12.5px;cursor:pointer;background:var(--surface-2)}
.cl-pick input{accent-color:var(--school)}
</style>
<section class="page-head">
  <div><h1>Fee months</h1><p>Tick which fee heads are billed in which month, class by class. Each tick bills the head’s Fee structure amount in that month: Tuition ticked in all 12 months is billed 12 times; Admission fee ticked only in April is billed once.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/structure?ses=' . $ses, 'attr') ?>">Fee structure</a><a class="btn btn-ghost" href="<?= esc($base . '/config#sessions', 'attr') ?>">Session months</a></div>
</section>
<section class="card blue">
  <form method="get" style="display:flex;gap:8px;align-items:center;margin-bottom:12px"><label class="small muted" for="ses">Session</label>
    <select id="ses" name="ses" onchange="this.form.submit()" style="min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink)">
      <?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $ses ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?>
    </select></form>
  <?php if (! $heads || ! $classes || ! $months): ?>
    <p class="muted"><?= ! $months ? 'This session has no months set up yet. Set them in Configuration → Academic Session.' : 'Add fee heads and classes first.' ?></p>
  <?php else: ?>
  <nav class="cls-tabs" aria-label="Class">
    <?php foreach ($classes as $c): ?><a href="?ses=<?= $ses ?>&class=<?= $c['id'] ?>" class="<?= (int) $c['id'] === $cls ? 'on' : '' ?> <?= ! empty($assign[$c['id']]) ? 'set' : '' ?>"><?= esc($c['name']) ?></a><?php endforeach ?>
  </nav>
  <form method="post" id="fmForm" action="<?= esc($base . '/fees/months', 'attr') ?>">
    <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>">
    <div class="fm-wrap">
      <table class="fm">
        <thead><tr><th class="m">Month</th><?php foreach ($heads as $h): ?><th><?= esc($h['name']) ?><button type="button" class="colbtn" data-col="<?= $h['id'] ?>">All months</button></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($months as $m): $off = ! $m['fees_collection']; ?>
          <tr class="<?= $off ? 'off' : '' ?>"><th class="m"><?= $mn[$m['month_no']] ?> <?= $m['year'] ?><?= $m['full_collection'] ? '<span class="tag">Full</span>' : '' ?><?= $off ? '<div class="small muted">No fee this month</div>' : '' ?></th>
            <?php foreach ($heads as $h): ?>
              <td><input type="checkbox" name="tick[<?= $m['month_no'] ?>][]" value="<?= $h['id'] ?>" data-h="<?= $h['id'] ?>" <?= in_array((int) $h['id'], $mine[$m['month_no']] ?? [], true) ? 'checked' : '' ?> <?= $off ? 'disabled' : '' ?> aria-label="<?= esc($h['name'] . ' in ' . $mn[$m['month_no']], 'attr') ?>"></td>
            <?php endforeach ?></tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <p class="small muted" style="margin:14px 0 0">Save for these classes (this class is always included):</p>
    <div class="cl-pick">
      <?php foreach ($classes as $c): ?><label><input type="checkbox" name="classes[]" value="<?= $c['id'] ?>" <?= (int) $c['id'] === $cls ? 'checked onclick="return false"' : '' ?>><?= esc($c['name']) ?></label><?php endforeach ?>
      <button type="button" class="btn btn-ghost" id="allCls" style="min-height:30px;padding:0 10px;font-size:12px">Tick all classes</button>
    </div>
    <button class="btn btn-brand" type="submit"><?= ic('check') ?>Save fee months</button>
  </form>
  <?php endif ?>
</section>
<section class="card green">
  <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Apply to students<small>After saving, update the students’ bills</small></h2></div>
  <?= view('school/admin/_fee_apply', ['base' => $base, 'ses' => $ses, 'classes' => $classes]) ?>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-col]');
  if (b) { var bx = [].slice.call(document.querySelectorAll('#fmForm input[data-h="' + b.dataset.col + '"]:not(:disabled)')), all = bx.every(function (x) { return x.checked; }); bx.forEach(function (x) { x.checked = !all; }); return; }
  if (e.target.id === 'allCls') document.querySelectorAll('.cl-pick input').forEach(function (x) { x.checked = true; });
});
</script>
<?= $this->endSection() ?>
