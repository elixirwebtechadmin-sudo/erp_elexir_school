<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<section class="page-head"><div><h1>Fees &amp; payments</h1><p><?= esc($child['name']) ?> · <?= esc($e['session'] ?? '') ?></p></div></section>
<section class="kpis">
  <div class="kpi blue"><div class="stat-icon"><?= ic('card') ?></div><div class="t"><b><?= inr($fee['total']) ?></b><small>Fees this year</small></div></div>
  <div class="kpi green"><div class="stat-icon"><?= ic('check') ?></div><div class="t"><b><?= inr($fee['paid']) ?></b><small>Paid</small></div></div>
  <div class="kpi orange"><div class="stat-icon"><?= ic('rupee') ?></div><div class="t"><b><?= inr($fee['due']) ?></b><small>Outstanding<?= $fee['next_due'] && $fee['due'] > 0 ? ' · due ' . d_fmt($fee['next_due'], 'd M') : '' ?></small></div></div>
</section>
<?php if (($fee['carried'] ?? 0) > 0): ?><div class="note blue" style="margin-bottom:12px"><span><?= inr($fee['carried']) ?> not paid this session has moved to next session’s fees as “Previous Due”.</span></div><?php endif ?>
<?php if ($fee['due'] > 0): ?><div class="note blue"><span>Online payment is coming soon. Until then, please pay at the school office<?= $school['phone'] ? ' (' . esc($school['phone']) . ')' : '' ?>.</span></div><?php endif ?>
<div class="grid-2">
  <section class="card orange">
    <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Fee details</h2></div>
    <?php if (! $lines): ?><div class="empty">No fees added for this session yet.</div><?php else: ?>
    <div class="table-wrap"><table class="simple-table"><thead><tr><th>Fee</th><th>Due</th><th style="text-align:right">Amount</th></tr></thead><tbody>
      <?php foreach ($lines as $l): ?><tr><td><?= esc($l['head']) ?><?= (float) $l['concession'] ? '<div class="small muted">Concession ' . inr($l['concession']) . '</div>' : '' ?></td><td class="nowrap"><?= d_fmt($l['due_on']) ?></td><td style="text-align:right"><b><?= inr($l['amount'] - $l['concession']) ?></b></td></tr><?php endforeach ?>
    </tbody></table></div><?php endif ?>
  </section>
  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('check') ?></span><h2>Payments</h2></div>
    <?php if (! $payments): ?><div class="empty">No payments yet.</div><?php else: ?>
    <div class="table-wrap"><table class="simple-table"><thead><tr><th>Receipt</th><th>Date</th><th>Mode</th><th style="text-align:right">Amount</th></tr></thead><tbody>
      <?php foreach ($payments as $p): ?><tr><td class="nowrap"><b><?= esc($p['receipt_no']) ?></b></td><td class="nowrap"><?= d_fmt($p['paid_on']) ?></td><td><?= esc($p['mode']) ?></td><td style="text-align:right"><b><?= inr($p['amount']) ?></b></td></tr><?php endforeach ?>
    </tbody></table></div><?php endif ?>
  </section>
</div>
<?= $this->endSection() ?>
