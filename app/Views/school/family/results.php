<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<section class="page-head"><div><h1>Exams &amp; results</h1><p><?= esc($child['name']) ?> · <?= esc($e['session'] ?? '') ?></p></div></section>
<?php if (! $exams): ?><div class="card empty">Results will show here once the school publishes them.</div><?php endif ?>
<?php foreach ($exams as $x): $o = array_sum(array_column($x['subjects'], 'marks_obtained')); $m = array_sum(array_column($x['subjects'], 'max_marks')); $p = $m ? round($o / $m * 100, 1) : 0; ?>
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('trophy') ?></span><h2><?= esc($x['name']) ?><small><?= $x['date'] ? d_fmt($x['date']) : '' ?></small></h2><span class="pill <?= $p >= 75 ? 'green' : ($p >= 50 ? 'orange' : 'red') ?>" style="margin-left:auto"><?= $p ?>%</span></div>
    <div class="table-wrap"><table class="simple-table"><thead><tr><th>Subject</th><th style="text-align:right">Marks</th><th style="text-align:right">Out of</th><th>Grade</th></tr></thead><tbody>
      <?php foreach ($x['subjects'] as $s): ?><tr><td><?= esc($s['subject']) ?></td><td style="text-align:right"><b><?= (float) $s['marks_obtained'] ?></b></td><td style="text-align:right"><?= (float) $s['max_marks'] ?></td><td><?= esc($s['grade'] ?? '—') ?></td></tr><?php endforeach ?>
      <tr><td><b>Total</b></td><td style="text-align:right"><b><?= (float) $o ?></b></td><td style="text-align:right"><?= (float) $m ?></td><td></td></tr>
    </tbody></table></div>
  </section>
<?php endforeach ?>
<?= $this->endSection() ?>
