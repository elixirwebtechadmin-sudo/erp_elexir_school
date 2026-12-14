<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php $maxM = max(1, max($months)); $pct = ($billed['total'] ?? 0) > 0 ? round($billed['paid'] / $billed['total'] * 100) : 0; ?>
<section class="page-head">
  <div><h1>Hello, <?= esc(explode(' ', $me['name'])[0]) ?></h1><p>Session <?= esc($session['label'] ?? '—') ?> · <?= date('l, d F Y') ?></p></div>
  <div class="page-actions">
    <?php if (can('schools', 'create')): ?><a class="btn btn-brand" href="<?= site_url('super-admin/schools/new') ?>"><?= ic('plus') ?>Add school</a><?php endif ?>
    <?php if (can('leads', 'create')): ?><a class="btn btn-ghost" href="<?= site_url('super-admin/leads?new=1') ?>"><?= ic('target') ?>New lead</a><?php endif ?>
  </div>
</section>

<section class="stats" aria-label="Key numbers">
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('building') ?></div><?php if ($suspended): ?><span class="trend down"><?= $suspended ?> suspended</span><?php endif ?></div>
    <div class="stat-value"><?= $active ?></div><div class="stat-label">Active schools</div></article>
  <article class="stat green"><div class="stat-top"><div class="stat-icon"><?= ic('cap') ?></div></div>
    <div class="stat-value"><?= inr($contracted, false) ?></div><div class="stat-label">Students under contract<?= $students ? ' · ' . inr($students, false) . ' enrolled on the platform' : '' ?></div></article>
  <article class="stat orange"><div class="stat-top"><div class="stat-icon"><?= ic('rupee') ?></div><span class="trend up"><?= $pct ?>% collected</span></div>
    <div class="stat-value"><?= inr($billed['total'] ?? 0) ?></div><div class="stat-label">Billed in <?= esc($session['label'] ?? '') ?></div></article>
  <article class="stat red"><div class="stat-top"><div class="stat-icon"><?= ic('receipt') ?></div><?php if (! empty($billed['overdue_n'])): ?><span class="trend down"><?= (int) $billed['overdue_n'] ?> receipts</span><?php endif ?></div>
    <div class="stat-value"><?= inr($billed['overdue'] ?? 0) ?></div><div class="stat-label">Overdue</div></article>
</section>

<div class="grid-2">
  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('chart') ?></span><h2>Collections<small>Subscription payments received, last 6 months</small></h2></div>
    <div style="display:flex;align-items:flex-end;gap:12px;height:190px;padding-top:10px" role="img" aria-label="Collections by month">
      <?php foreach ($months as $ym => $v): $h = max(4, round($v / $maxM * 150)); ?>
        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;min-width:0">
          <small class="muted" style="font-size:11px;white-space:nowrap"><?= $v >= 100000 ? '₹' . number_format($v / 100000, 1) . 'L' : inr($v) ?></small>
          <div title="<?= esc(inr($v), 'attr') ?>" style="width:100%;max-width:46px;height:<?= $h ?>px;border-radius:10px 10px 4px 4px;background:linear-gradient(180deg,var(--c-green),color-mix(in srgb,var(--c-green) 55%,transparent))"></div>
          <small style="font-size:11.5px;font-weight:600"><?= date('M', strtotime($ym . '-01')) ?></small>
        </div>
      <?php endforeach ?>
    </div>
  </section>

  <?php if (can('leads')): ?>
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('target') ?></span><h2>Lead pipeline<small><?= is_super() ? 'All leads' : 'Your leads' ?></small></h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= site_url('super-admin/leads') ?>">Open leads</a></div>
    <?php $stages = ['New', 'Contacted', 'Demo Scheduled', 'Proposal Sent', 'Negotiation', 'Won', 'Lost']; $maxL = max(1, max($leadStages ?: [0])); ?>
    <div style="display:flex;flex-direction:column;gap:9px">
      <?php foreach ($stages as $st): $n = (int) ($leadStages[$st] ?? 0); ?>
        <div style="display:grid;grid-template-columns:120px 1fr 30px;gap:10px;align-items:center;font-size:13px">
          <span><?= $st ?></span><span style="height:10px;border-radius:99px;background:var(--surface-2);overflow:hidden"><span style="display:block;height:100%;width:<?= round($n / $maxL * 100) ?>%;background:var(--c-purple);border-radius:99px"></span></span><b style="text-align:right"><?= $n ?></b>
        </div>
      <?php endforeach ?>
    </div>
  </section>
  <?php endif ?>
</div>

<div class="grid-2">
  <?php if (can('receipts')): ?>
  <section class="card orange">
    <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Next receipts<small>Created automatically in the next 45 days</small></h2></div>
    <?php if (! $upcoming): ?><div class="empty">No receipts due in the next 45 days.</div><?php else: ?>
    <div class="table-wrap"><table class="simple-table"><thead><tr><th>School</th><th>Date</th><th>Cycle</th><th style="text-align:right">Amount</th></tr></thead><tbody>
      <?php foreach ($upcoming as $u): ?>
        <tr><td><a class="linkbtn" href="<?= site_url('super-admin/schools/' . $u['school']['id']) ?>"><b><?= esc($u['school']['name']) ?></b></a></td><td class="nowrap"><?= d_fmt($u['start']) ?></td><td><?= cycle_label($u['cycle']) ?><?= $u['kind'] === 'Pro-rata' || $u['kind'] === 'Adjustment' ? ' · ' . $u['kind'] : '' ?></td><td style="text-align:right"><b><?= inr($u['total']) ?></b></td></tr>
      <?php endforeach ?>
    </tbody></table></div><?php endif ?>
  </section>
  <section class="card red">
    <div class="card-head"><span class="hic"><?= ic('receipt') ?></span><h2>Overdue receipts<small>Unpaid after the due date</small></h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= site_url('super-admin/receipts?status=Overdue') ?>">View all</a></div>
    <?php if (! $overdueList): ?><div class="empty">Nothing overdue. 🎉</div><?php else: ?>
    <div class="table-wrap"><table class="simple-table"><thead><tr><th>Receipt</th><th>School</th><th>Due</th><th style="text-align:right">Amount</th></tr></thead><tbody>
      <?php foreach ($overdueList as $r): ?>
        <tr><td><a class="linkbtn" href="<?= site_url('super-admin/receipts/' . $r['id']) ?>"><b class="nowrap"><?= esc($r['receipt_no']) ?></b></a></td><td><?= esc($r['school']) ?></td><td class="nowrap"><?= d_fmt($r['due_on']) ?></td><td style="text-align:right"><b><?= inr($r['total']) ?></b></td></tr>
      <?php endforeach ?>
    </tbody></table></div><?php endif ?>
  </section>
  <?php endif ?>
</div>

<?php if (can('schools')): ?>
<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>Recently joined schools</h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= site_url('super-admin/schools') ?>">All schools</a></div>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>School</th><th>Package</th><th>Billing</th><th>Joined</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recent as $s): ?>
      <tr><td><a class="linkbtn" href="<?= site_url('super-admin/schools/' . $s['id']) ?>"><b><?= esc($s['name']) ?></b></a><div class="small muted"><?= esc($s['code']) ?> · <?= esc($s['city']) ?></div></td><td><?= esc($s['package']) ?></td><td><?= cycle_label($s['billing_cycle']) ?></td><td class="nowrap"><?= d_fmt($s['joined_on']) ?></td><td><?= status_pill($s['status']) ?></td></tr>
    <?php endforeach ?>
  </tbody></table></div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
