<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<section class="page-head"><div><h1>Exams &amp; results</h1><p><?= esc($child['name']) ?> · <?= esc($e['session'] ?? '') ?></p></div></section>
<?php $fmtT = static fn ($t) => $t ? date('g:i A', strtotime('2000-01-01 ' . $t)) : ''; foreach ($coming as $c): $x = $c['exam']; ?>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2><?= esc($x['name']) ?><small><?= $x['starts_on'] ? d_fmt($x['starts_on']) . ($x['ends_on'] && $x['ends_on'] !== $x['starts_on'] ? ' – ' . d_fmt($x['ends_on']) : '') : 'Dates coming soon' ?></small></h2>
      <?php if ($c['held']): ?><span class="pill red" style="margin-left:auto">Hall ticket on hold</span><?php elseif ($c['papers']): ?><a class="btn btn-brand" style="margin-left:auto" target="_blank" href="<?= esc($base . '/hall-ticket/' . $x['id'], 'attr') ?>">Hall ticket</a><?php endif ?></div>
    <?php if ($c['held']): ?><p class="muted" style="margin:0 0 10px">The hall ticket will be available once the fees due (₹<?= number_format($c['due'], 2) ?>) are paid. Please contact the school office.</p><?php endif ?>
    <?php if ($c['papers']): ?><div class="table-wrap"><table class="simple-table"><thead><tr><th>Date</th><th>Subject</th><th>Time</th></tr></thead><tbody>
      <?php foreach ($c['papers'] as $p): ?><tr><td><?= d_fmt($p['date']) ?> <small class="muted"><?= date('D', strtotime($p['date'])) ?></small></td><td><b><?= esc($p['subject']) ?></b></td><td><?= $p['start'] ? esc($fmtT($p['start']) . ($p['end'] ? ' – ' . $fmtT($p['end']) : '')) : '' ?></td></tr><?php endforeach ?>
    </tbody></table></div><?php endif ?>
  </section>
<?php endforeach ?>
<?php if (! empty($cards)): ?>
  <section class="card green"><div class="card-head"><span class="hic"><?= ic('report') ?></span><h2>Report cards<small>Open to view, print or save as PDF</small></h2></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><?php foreach ($cards as $rc): ?><a class="btn btn-brand" target="_blank" rel="noopener" href="<?= esc($base . '/report-card/' . $rc['key'], 'attr') ?>"><?= ic('download') ?><?= esc($rc['name']) ?></a><?php endforeach ?></div>
  </section>
<?php endif ?>
<?php if (! $exams && ! $coming && empty($cards)): ?><div class="card empty">Results will show here once the school publishes them.</div><?php endif ?>
<?php foreach ($exams as $x): $cnt = array_filter($x['subjects'], static fn ($s) => ! in_array($s['status'] ?? 'P', ['ML', 'EX'], true) && ($s['marks_obtained'] !== null || ($s['status'] ?? '') === 'AB'));
    $o = array_sum(array_map(static fn ($s) => (float) $s['marks_obtained'], $cnt)); $m = array_sum(array_map(static fn ($s) => (float) $s['max_marks'], $cnt)); $p = $m ? round($o / $m * 100, 1) : 0; ?>
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('trophy') ?></span><h2><?= esc($x['name']) ?><small><?= $x['date'] ? d_fmt($x['date']) : '' ?></small></h2><span class="pill <?= $p >= 75 ? 'green' : ($p >= 50 ? 'orange' : 'red') ?>" style="margin-left:auto"><?= $p ?>%</span></div>
    <div class="table-wrap"><table class="simple-table"><thead><tr><th>Subject</th><th style="text-align:right">Marks</th><th style="text-align:right">Out of</th><th>Grade</th></tr></thead><tbody>
      <?php foreach ($x['subjects'] as $s): ?><tr><td><?= esc($s['subject']) ?></td><td style="text-align:right"><b><?= ($s['status'] ?? 'P') !== 'P' ? esc($s['status']) : (float) $s['marks_obtained'] ?></b></td><td style="text-align:right"><?= (float) $s['max_marks'] ?></td><td><?= esc($s['grade'] ?? '—') ?></td></tr><?php endforeach ?>
      <tr><td><b>Total</b></td><td style="text-align:right"><b><?= (float) $o ?></b></td><td style="text-align:right"><?= (float) $m ?></td><td></td></tr>
    </tbody></table></div>
  </section>
<?php endforeach ?>
<?= $this->endSection() ?>
