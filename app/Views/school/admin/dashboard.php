<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $maxS = 1; foreach ($running as $c) { $maxS = max($maxS, array_sum(array_column($c['sections'], 'students'))); } ?>
<section class="page-head">
  <div><h1>Hello, <?= esc(explode(' ', trim(str_replace(',', '', $me['name'])))[0]) ?></h1><p><?= esc($school['name']) ?> · <?= $session ? 'Session ' . esc($session['label']) : 'No session switched on' ?> · <?= date('l, d F Y') ?></p></div>
  <div class="page-actions">
    <a class="btn btn-brand" href="<?= esc($base . '/admission', 'attr') ?>"><?= ic('plus') ?>New admission</a>
    <a class="btn btn-ghost" href="<?= esc($base . '/admission/sibling', 'attr') ?>"><?= ic('team') ?>Add sibling</a>
  </div>
</section>

<section class="stats" aria-label="Key numbers">
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('cap') ?></div><?php if ($k['new_month']): ?><span class="trend up">+<?= (int) $k['new_month'] ?> this month</span><?php endif ?></div>
    <div class="stat-value"><?= inr($k['students'] ?? 0, false) ?></div><div class="stat-label">Students in <?= esc($session['label'] ?? '—') ?> · <?= (int) $k['boys'] ?> boys, <?= (int) $k['girls'] ?> girls</div></article>
  <article class="stat green"><div class="stat-top"><div class="stat-icon"><?= ic('form') ?></div></div>
    <div class="stat-value"><?= count($running) ?></div><div class="stat-label">Classes running · <?= $sections ?> sections</div></article>
  <article class="stat purple"><div class="stat-top"><div class="stat-icon"><?= ic('team') ?></div><?php if ($p['with_siblings']): ?><span class="trend up"><?= (int) $p['with_siblings'] ?> with siblings</span><?php endif ?></div>
    <div class="stat-value"><?= inr($p['parents'] ?? 0, false) ?></div><div class="stat-label">Parents · <?= inr($p['logins'] ?? 0, false) ?> with a login</div></article>
  <article class="stat orange"><div class="stat-top"><div class="stat-icon"><?= ic('key') ?></div></div>
    <div class="stat-value"><?= inr($p['used_app'] ?? 0, false) ?></div><div class="stat-label">Parents who have signed in</div></article>
</section>

<div class="grid-2">
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('chart') ?></span><h2>Class-wise strength<small><?= esc($session['label'] ?? '') ?></small></h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= esc($base . '/config#classes', 'attr') ?>">Classes &amp; sections</a></div>
    <?php if (! $running): ?><div class="empty">No classes are running in this session yet. Set them up in Configuration.</div><?php else: ?>
    <div style="display:flex;flex-direction:column;gap:9px">
      <?php foreach ($running as $c): $n = array_sum(array_column($c['sections'], 'students')); $cap = array_sum(array_map(static fn ($s) => (int) $s['capacity'], $c['sections'])); ?>
        <div style="display:grid;grid-template-columns:90px 1fr 70px;gap:10px;align-items:center;font-size:13px">
          <span><b>Class <?= esc($c['name']) ?></b><div class="small muted"><?= implode(', ', array_column($c['sections'], 'section')) ?></div></span>
          <span style="height:10px;border-radius:99px;background:var(--surface-2);overflow:hidden" title="<?= $n ?> of <?= $cap ?: '—' ?>"><span style="display:block;height:100%;width:<?= $cap ? min(100, round($n / $cap * 100)) : round($n / $maxS * 100) ?>%;background:var(--school);border-radius:99px"></span></span>
          <b style="text-align:right"><?= $n ?><?= $cap ? '<span class="muted small">/' . $cap . '</span>' : '' ?></b>
        </div>
      <?php endforeach ?>
    </div><?php endif ?>
  </section>

  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>Recent admissions</h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= esc($base . '/students', 'attr') ?>">All students</a></div>
    <?php if (! $recent): ?><div class="empty">No students yet. Start with a new admission.</div><?php else: ?>
    <div class="table-wrap"><table class="simple-table"><tbody>
      <?php foreach ($recent as $r): ?>
        <tr><td><a class="linkbtn" href="<?= esc($base . '/students/' . $r['id'], 'attr') ?>"><b><?= esc($r['name']) ?></b></a><div class="small muted"><?= esc($r['admission_no']) ?></div></td>
          <td><?= $r['class_name'] ? 'Class ' . esc($r['class_name']) . '-' . esc($r['section']) : '<span class="muted">—</span>' ?></td><td class="small muted nowrap"><?= d_fmt($r['admitted_on']) ?></td></tr>
      <?php endforeach ?>
    </tbody></table></div><?php endif ?>
  </section>
</div>

<section class="card orange">
  <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Session<small><?= (int) $activeSessions ?> session<?= $activeSessions == 1 ? '' : 's' ?> switched on</small></h2></div>
  <div class="note blue"><span>You are working in <b><?= esc($session['label'] ?? 'no session') ?></b>. New admissions go into this session. Switch sessions on or off, or change the one you work in, from <a class="link" href="<?= esc($base . '/config#sessions', 'attr') ?>">Configuration → Academic Session</a>.</span></div>
</section>
<?= $this->endSection() ?>
