<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<?php $col = ['P' => 'var(--c-green)', 'A' => 'var(--c-red)', 'L' => 'var(--c-orange)', 'H' => 'var(--muted)']; $lbl = ['P' => 'Present', 'A' => 'Absent', 'L' => 'Leave', 'H' => 'Holiday']; ?>
<section class="page-head"><div><h1>Attendance</h1><p><?= esc($child['name']) ?> · <?= esc($e['session'] ?? '') ?></p></div></section>
<section class="kpis">
  <div class="kpi green"><div class="stat-icon"><?= ic('check') ?></div><div class="t"><b><?= $att['pct'] !== null ? $att['pct'] . '%' : '—' ?></b><small>Attendance</small></div></div>
  <div class="kpi blue"><div class="stat-icon"><?= ic('cal') ?></div><div class="t"><b><?= $att['P'] ?></b><small>Days present</small></div></div>
  <div class="kpi red"><div class="stat-icon"><?= ic('info') ?></div><div class="t"><b><?= $att['A'] ?></b><small>Days absent</small></div></div>
  <div class="kpi orange"><div class="stat-icon"><?= ic('clock') ?></div><div class="t"><b><?= $att['L'] ?></b><small>On leave</small></div></div>
</section>
<?php if (! $days): ?>
  <div class="card empty">Daily attendance will show here once the school starts marking it.</div>
<?php else: ?>
<div class="grid g-3" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px">
  <?php for ($m = 2; $m >= 0; $m--): $first = strtotime("first day of -{$m} months"); $ym = date('Y-m', $first); $dim = (int) date('t', $first); $pad = (int) date('N', $first) - 1; ?>
    <section class="card">
      <div class="card-head"><h2><?= date('F Y', $first) ?></h2></div>
      <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px;text-align:center;font-size:11.5px" role="grid" aria-label="<?= date('F Y', $first) ?>">
        <?php foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $d): ?><b class="muted"><?= $d ?></b><?php endforeach ?>
        <?php for ($i = 0; $i < $pad; $i++): ?><span></span><?php endfor ?>
        <?php for ($d = 1; $d <= $dim; $d++): $k = $ym . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT); $s = $days[$k] ?? null; ?>
          <span title="<?= $s ? $lbl[$s] : '' ?>" style="padding:6px 0;border-radius:8px;<?= $s ? 'background:color-mix(in srgb,' . $col[$s] . ' 18%,transparent);color:' . $col[$s] . ';font-weight:700' : 'color:var(--muted)' ?>"><?= $d ?></span>
        <?php endfor ?>
      </div>
    </section>
  <?php endfor ?>
</div>
<?php endif ?>
<?= $this->endSection() ?>
