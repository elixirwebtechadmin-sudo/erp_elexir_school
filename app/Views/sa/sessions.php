<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Academic sessions</h1><p>Add sessions like <?= $next ?>-<?= $next + 1 ?>. Each school is billed through the session on its own cycle, from its own start month.</p></div>
  <div class="page-actions"><?php if (can('sessions', 'create')): ?><button class="btn btn-brand" data-open="sessionModal"><?= ic('plus') ?>Add session</button><?php endif ?></div>
</section>

<section class="how">
  <div><span class="n">1</span><span><b>Add a session</b>Add the next one before the first school's start month, e.g. <?= $next ?>-<?= $next + 1 ?>.</span></div>
  <div><span class="n">2</span><span><b>Each school has a start month</b>A school starting in April runs April → March; one starting in June runs June → May.</span></div>
  <div><span class="n">3</span><span><b>Receipts are automatic</b>The session is split by the school's cycle: 12 monthly, 4 quarterly, 2 half-yearly or 1 yearly receipt.</span></div>
</section>

<section class="sessions">
  <?php foreach ($sessions as $s): $past = $s['start_year'] < (int) date('Y') - ((int) date('n') < 4 ? 1 : 0); ?>
    <article class="card <?= $s['is_current'] ? 'green' : ($past ? '' : 'blue') ?>" style="gap:12px">
      <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2><?= esc($s['label']) ?><small>ID code <?= esc($s['short_code']) ?></small></h2>
        <span class="tag<?= $s['is_current'] ? '' : ($past ? ' past' : ' future') ?>" style="margin-left:auto"><?= $s['is_current'] ? 'Current' : ($past ? 'Past' : 'Upcoming') ?></span></div>
      <dl class="kv">
        <dt>Receipts</dt><dd><?= (int) $s['receipts'] ?></dd>
        <dt>Billed</dt><dd><?= inr($s['billed']) ?></dd>
        <dt>Collected</dt><dd><?= inr($s['collected']) ?></dd>
        <dt>Schools running it</dt><dd><?= (int) $s['schools_active'] ?></dd>
        <dt>Student records</dt><dd><?= (int) $s['enrollments'] ?></dd>
      </dl>
      <div class="row-actions" style="justify-content:flex-start">
        <?php if (! $s['is_current'] && can('sessions', 'edit')): ?>
          <form class="inline-form" method="post" action="<?= site_url('super-admin/sessions/' . $s['id'] . '/current') ?>" data-confirm="New student IDs and the dashboard will use <?= esc($s['label'], 'attr') ?>." data-confirm-title="Make <?= esc($s['label'], 'attr') ?> current?"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Make current</button></form>
        <?php endif ?>
        <?php if (! $s['is_current'] && ! $s['receipts'] && ! $s['enrollments'] && can('sessions', 'delete')): ?>
          <form class="inline-form" method="post" action="<?= site_url('super-admin/sessions/' . $s['id'] . '/delete') ?>" data-confirm="This can’t be undone." data-confirm-title="Delete <?= esc($s['label'], 'attr') ?>?" data-danger data-confirm-text="Delete"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit" style="color:var(--c-red)"><?= ic('trash') ?>Delete</button></form>
        <?php endif ?>
      </div>
    </article>
  <?php endforeach ?>
  <?php if (! $sessions): ?><div class="card empty">No sessions yet. Add the first one.</div><?php endif ?>
</section>

<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>Session dates by school<small>Each school's 12 months, and the session it is working in now (chosen by the school)</small></h2></div>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>School</th><th>Working in</th><?php foreach (array_reverse($sessions) as $s): ?><th><?= esc($s['label']) ?></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach ($schools as $sc): $m = (int) $sc['session_start_month']; ?>
      <tr><td><b><?= esc($sc['name']) ?></b><div class="small muted"><?= esc($sc['code']) ?><?= $sc['status'] !== 'Active' ? ' · ' . esc($sc['status']) : '' ?></div></td><td><?= $sc['current_session'] ? '<span class="pill green">' . esc($sc['current_session']) . '</span>' : '<span class="muted">—</span>' ?></td>
        <?php foreach (array_reverse($sessions) as $s): $y = (int) $s['start_year']; ?>
          <td class="nowrap small"><?= month_name($m, true) ?> <?= $y ?> – <?= month_name($m === 1 ? 12 : $m - 1, true) ?> <?= $m === 1 ? $y : $y + 1 ?></td>
        <?php endforeach ?></tr>
    <?php endforeach ?>
  </tbody></table></div>
  <?= view('sa/_pager', ['total' => $total, 'per' => $per, 'pageNo' => $pageNo]) ?>
</section>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php if (can('sessions', 'create')): ?>
<div class="modal" id="sessionModal" role="dialog" aria-modal="true" aria-labelledby="smTitle">
  <form class="sheet" method="post" action="<?= site_url('super-admin/sessions') ?>">
    <?= csrf_field() ?>
    <div class="sheet-head"><span class="hic" style="width:42px;height:42px;border-radius:13px;background:var(--gold-soft);color:var(--brand);display:grid;place-items:center"><?= ic('cal') ?></span><h2 id="smTitle">Add a session</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field"><label for="sYear">Session starts in year</label><select id="sYear" name="start_year">
        <?php for ($y = $next - 3; $y <= $next + 2; $y++): if (in_array($y, array_map('intval', array_column($sessions, 'start_year')), true)) continue; ?>
          <option value="<?= $y ?>" <?= $y === $next ? 'selected' : '' ?>><?= $y ?>-<?= $y + 1 ?></option>
        <?php endfor ?></select></div>
      <label class="field full" style="flex-direction:row;align-items:center;gap:10px;font-size:13.5px;font-weight:500;color:var(--ink-2)"><input type="checkbox" name="is_current" value="1" style="width:18px;height:18px;min-height:0;accent-color:#7A4F00">Make this the current session</label>
    </div>
    <div class="note blue"><span>Receipts for this session are created on each school's billing dates. Nothing is billed early.</span></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Add session</button></div>
  </form>
</div>
<?php endif ?>
<?= $this->endSection() ?>
