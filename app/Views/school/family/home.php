<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<?php
$h     = (int) date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
$first = explode(' ', $child['name'])[0];
$hi    = preg_match('/^(mr|mrs|ms|miss|dr|shri|smt)\.?\s/i', $me['name']) ? $me['name'] : explode(' ', $me['name'])[0];   // 'Mr. Reddy' stays whole
$pct   = $att['pct'];
$feePct = $fee['total'] > 0 ? round($fee['paid'] / $fee['total'] * 100) : 0;
?>
<section class="p-hero">
  <div class="pattern"></div><div class="orb"></div>
  <div class="hero-row">
    <div class="hero-av"><?= esc(initials($child['name'])) ?></div>
    <div style="flex:1;min-width:220px">
      <h1><?= $greet ?>, <?= esc($hi) ?>!</h1>
      <p><?= $isParent ? 'Here’s how <b style="color:#FFF">' . esc($first) . '</b> is doing' : 'Your school day at a glance' ?> · <?= date('l, d M') ?></p>
      <div class="hero-tags"><?php if ($e): ?><span>Class <?= esc($e['class_name']) ?>-<?= esc($e['section']) ?></span><span>Roll <?= (int) $e['roll_no'] ?></span><span><?= esc($e['student_yearly_id']) ?></span><?php endif ?><span><?= esc($child['admission_no']) ?></span></div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn btn-gold" href="<?= esc($base . '/fees', 'attr') ?>"><?= ic('rupee') ?>Fees</a><a class="btn btn-glass" href="<?= esc($base . '/results', 'attr') ?>"><?= ic('chart') ?>Results</a></div>
  </div>
</section>

<section class="kpis" aria-label="Summary">
  <a class="kpi green" href="<?= esc($base . '/attendance', 'attr') ?>"><div class="stat-icon"><?= ic('check') ?></div><div class="t"><b><?= $pct !== null ? $pct . '%' : '—' ?></b><small>Attendance</small></div></a>
  <a class="kpi orange" href="<?= esc($base . '/fees', 'attr') ?>"><div class="stat-icon"><?= ic('rupee') ?></div><div class="t"><b><?= inr($fee['due']) ?></b><small>Fees due<?= $fee['next_due'] ? ' · ' . d_fmt($fee['next_due'], 'd M') : '' ?></small></div></a>
  <a class="kpi purple" href="<?= esc($base . '/results', 'attr') ?>"><div class="stat-icon"><?= ic('trophy') ?></div><div class="t"><b><?= $results ? $results[0]['pct'] . '%' : '—' ?></b><small><?= $results ? esc($results[0]['exam']) . ' score' : 'No results yet' ?></small></div></a>
  <?php if (! empty($buses)): $bus = $buses[0]; $age = $bus['age'] !== null ? (int) $bus['age'] : null; ?>
  <a class="kpi blue" href="<?= esc($base . '/transport', 'attr') ?>"><div class="stat-icon"><?= ic('bus') ?></div><div class="t"><b>Bus <?= esc($bus['bus_no'] ?: $bus['reg_no']) ?></b><small><?= $age === null ? 'Location not shared yet' : 'Seen ' . ($age < 60 ? 'just now' : ($age < 3600 ? floor($age / 60) . ' min ago' : ($age < 86400 ? floor($age / 3600) . ' h ago' : floor($age / 86400) . ' days ago'))) ?></small></div></a>
  <?php else: ?>
  <?php $nUnread = array_sum($unreadBox ?? []); ?><a class="kpi blue" href="<?= esc($base . '/messages/' . (($unreadBox['homework'] ?? 0) || ! $nUnread ? 'homework' : (($unreadBox['notices'] ?? 0) ? 'notices' : 'messages')), 'attr') ?>"><div class="stat-icon"><?= ic('book') ?></div><div class="t"><b><?= $nUnread ?: 'All read' ?></b><small><?= $nUnread ? 'New from school' : 'Homework & notices' ?></small></div></a>
  <?php endif ?>
</section>

<section class="grid g-main">
  <div class="card green">
    <div class="card-head"><span class="hic"><?= ic('check') ?></span><h2>Attendance<small><?= esc($e['session'] ?? '') ?></small></h2><a class="link right" href="<?= esc($base . '/attendance', 'attr') ?>">Details</a></div>
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
      <div class="ring" style="--p:<?= (float) ($pct ?? 0) ?>"><div><b><?= $pct !== null ? round($pct) . '%' : '—' ?></b><small>present</small></div></div>
      <div class="list" style="flex:1;min-width:150px;gap:8px">
        <div class="leg green"><i></i><span>Present</span><b><?= $att['P'] ?></b></div>
        <div class="leg red"><i></i><span>Absent</span><b><?= $att['A'] ?></b></div>
        <div class="leg orange"><i></i><span>On leave</span><b><?= $att['L'] ?></b></div>
      </div>
    </div>
  </div>
  <div class="card orange">
    <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Fee status<small><?= esc($e['session'] ?? '') ?></small></h2></div>
    <?php if ($fee['total'] <= 0): ?><div class="empty" style="padding:16px">No fees added for this session yet.</div><?php else: ?>
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:10px">
      <div><small class="muted">Outstanding</small><div style="font-size:26px;font-weight:800"><?= inr($fee['due']) ?></div></div>
      <?php if ($fee['due'] > 0 && $fee['next_due']): ?><span class="pill <?= $fee['next_due'] < date('Y-m-d') ? 'red' : 'orange' ?>">Due <?= d_fmt($fee['next_due'], 'd M') ?></span><?php else: ?><span class="pill green">All paid</span><?php endif ?>
    </div>
    <div class="track" style="height:10px"><i style="width:<?= $feePct ?>%"></i></div>
    <div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--muted)"><span>Paid <?= inr($fee['paid']) ?></span><span>Year <?= inr($fee['total']) ?></span></div>
    <?php endif ?>
    <a class="btn btn-brand btn-block" href="<?= esc($base . '/fees', 'attr') ?>"><?= ic('card') ?>View fees</a>
  </div>
</section>

<?php if ($isParent && count($children) > 1): ?>
<section class="card purple">
  <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Your children<small><?= count($children) ?> at <?= esc($school['name']) ?></small></h2></div>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px">
    <?php foreach ($children as $c): $on = (int) $c['id'] === (int) $child['id']; ?>
      <a href="<?= esc($base . '/child/' . $c['id'], 'attr') ?>" class="cls-row" style="<?= $on ? 'border-color:var(--school)' : '' ?>">
        <span class="child-av" style="width:42px;height:42px;border-radius:13px;background:var(--school);color:#FFF;display:grid;place-items:center;font-weight:700"><?= esc(initials($c['name'])) ?></span>
        <span><b><?= esc($c['name']) ?></b><small style="display:block" class="muted"><?= $c['class_name'] ? 'Class ' . esc($c['class_name']) . '-' . esc($c['section']) : '' ?><?= $on ? ' · showing' : '' ?></small></span></a>
    <?php endforeach ?>
  </div>
</section>
<?php endif ?>

<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('phone') ?></span><h2><?= esc($school['name']) ?><small>School office</small></h2></div>
  <dl class="kv"><?php if ($school['phone']): ?><dt>Phone</dt><dd><a class="link" href="tel:<?= esc(preg_replace('/[^\d+]/', '', $school['phone']), 'attr') ?>"><?= esc($school['phone']) ?></a></dd><?php endif ?>
    <?php if ($school['admin_email']): ?><dt>Email</dt><dd><?= esc($school['admin_email']) ?></dd><?php endif ?><dt>Address</dt><dd><?= esc($school['address'] ?: $school['city']) ?></dd></dl>
</section>
<?= $this->endSection() ?>
