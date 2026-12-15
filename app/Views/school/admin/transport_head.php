<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $mn = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']; $tm = array_filter($months, static fn ($m) => $m['transport_collection']); ?>
<style>
.th-grid{display:grid;grid-template-columns:minmax(0,420px) minmax(0,1fr);gap:22px;align-items:start}@media(max-width:1000px){.th-grid{grid-template-columns:minmax(0,1fr)}}
.mchips{display:flex;flex-wrap:wrap;gap:6px}
.mchips span{font-size:12.5px;font-weight:600;padding:5px 10px;border-radius:99px;border:1px solid var(--line);background:var(--surface-2);color:var(--muted)}
.mchips span.on{background:color-mix(in srgb,var(--c-green) 14%,var(--surface));border-color:color-mix(in srgb,var(--c-green) 40%,transparent);color:var(--c-green)}
.steps{margin:0;padding-left:20px;display:grid;gap:8px;font-size:13.5px}
.steps a{font-weight:600}
</style>
<section class="page-head">
  <div><h1>Transport fee head</h1><p>The name transport fees are billed and printed under. Each student’s amount comes from their area’s monthly fee, for the months they use transport.</p></div>
</section>
<div class="th-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2><?= $head ? 'Rename' : 'Create transport fee head' ?></h2></div>
    <?php if (! $head): ?><p class="small" style="padding:10px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,transparent);margin-top:0">There’s no transport fee head yet. Generate it with the name you want; it’s one per school.</p><?php endif ?>
    <form method="post" action="<?= esc($base . '/transport/fee-head', 'attr') ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="thName">Fee head name</label><input id="thName" name="name" maxlength="60" required value="<?= esc($head['name'] ?? 'Transport Fee', 'attr') ?>"></div>
      <button class="btn btn-brand" type="submit" style="margin-top:12px"><?= ic('check') ?><?= $head ? 'Save name' : 'Generate transport fee head' ?></button>
    </form>
    <?php if ($head): ?><p class="small muted" style="margin:12px 0 0"><?= number_format($lines) ?> monthly bill line<?= $lines === 1 ? '' : 's' ?> use this head. It shows in Collect Fee with the other fees, and alone in Collect Transport Fee.</p><?php endif ?>
  </section>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Months transport is charged<small>Current session · from Configuration → Academic Session</small></h2></div>
    <?php if (! $months): ?><p class="muted">The current session has no months set up.</p><?php else: ?>
      <div class="mchips"><?php foreach ($months as $m): ?><span class="<?= $m['transport_collection'] ? 'on' : '' ?>"><?= $mn[$m['month_no']] ?> <?= $m['transport_collection'] ? '✓' : '' ?></span><?php endforeach ?></div>
      <p class="small muted" style="margin:12px 0 0"><?= count($tm) ?> of <?= count($months) ?> months charged (green). Change them with “Transport collection” in <a class="linkbtn" href="<?= esc($base . '/config#sessions', 'attr') ?>">Academic Session</a>, then update student transport fees in Area Fees.</p>
    <?php endif ?>
    <h3 style="font-size:14px;margin:18px 0 8px">Setting up transport</h3>
    <ol class="steps">
      <li><a class="linkbtn" href="<?= esc($base . '/transport/areas', 'attr') ?>">Areas</a>: the places students are picked up from.</li>
      <li><a class="linkbtn" href="<?= esc($base . '/transport/area-fees', 'attr') ?>">Area fees</a>: the monthly fee for each area this session.</li>
      <li><a class="linkbtn" href="<?= esc($base . '/transport/buses', 'attr') ?>">Buses</a>, then <a class="linkbtn" href="<?= esc($base . '/transport/trips', 'attr') ?>">bus trips</a> with the areas each trip goes to.</li>
      <li><a class="linkbtn" href="<?= esc($base . '/transport/assign', 'attr') ?>">Assign students</a>: area, start and end month, pickup and drop bus.</li>
      <li>Collect in <a class="linkbtn" href="<?= esc($base . '/transport/collect', 'attr') ?>">Collect Transport Fee</a>, or with all fees in <a class="linkbtn" href="<?= esc($base . '/fees/collect', 'attr') ?>">Collect Fee</a>.</li>
    </ol>
  </section>
</div>
<?= $this->endSection() ?>
