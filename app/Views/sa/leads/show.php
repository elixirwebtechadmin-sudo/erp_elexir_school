<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php $L = $lead; ?>
<section class="page-head">
  <div><h1><?= esc($L['school_name']) ?> <?= status_pill($L['stage']) ?></h1><p><?= esc($L['contact_name']) ?> · <?= esc($L['phone']) ?> · <?= esc($L['city']) ?> · owner <?= esc($owner ?? '—') ?></p></div>
  <div class="page-actions">
    <a class="btn btn-ghost" href="<?= site_url('super-admin/leads') ?>">All leads</a>
    <a class="btn btn-ghost" href="tel:<?= esc(preg_replace('/[^\d+]/', '', $L['phone']), 'attr') ?>"><?= ic('phone') ?>Call</a>
    <?php if ($L['school_id']): ?><a class="btn btn-brand" href="<?= site_url('super-admin/schools/' . $L['school_id']) ?>"><?= ic('building') ?>Open school</a>
    <?php elseif (can('schools', 'create') && $L['stage'] !== 'Lost'): ?><a class="btn btn-brand" href="<?= site_url('super-admin/schools/new?lead=' . $L['id']) ?>"><?= ic('building') ?>Onboard as school</a><?php endif ?>
  </div>
</section>

<div class="grid-2">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('target') ?></span><h2>Stage<small>Every change is noted in the history</small></h2></div>
    <?php if (can('leads', 'edit')): ?>
    <form method="post" action="<?= site_url('super-admin/leads/' . $L['id'] . '/stage') ?>" class="form-grid">
      <?= csrf_field() ?>
      <div class="field"><label for="stage">Move to</label><select id="stage" name="stage"><?php foreach ($stages as $s): ?><option <?= $L['stage'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="sNote">Note (optional)</label><input id="sNote" name="note" maxlength="300" placeholder="e.g. Demo done with principal"></div>
      <div class="field full"><button class="btn btn-brand" type="submit" style="align-self:flex-start">Update stage</button></div>
    </form>
    <?php endif ?>
    <form method="post" action="<?= site_url('super-admin/leads/' . $L['id'] . '/note') ?>" class="form-grid">
      <?= csrf_field() ?>
      <div class="field full"><label for="note">Add a note</label><textarea id="note" name="note" rows="3" maxlength="500" required placeholder="What happened on the call or visit?" style="border-radius:14px;padding:10px 12px;border:1.5px solid var(--line);background:var(--surface-2);font:inherit;color:var(--ink)"></textarea></div>
      <div class="field"><label for="nFollow">Next follow-up</label><input id="nFollow" name="follow_up_on" type="date" value="<?= esc($L['follow_up_on'] ?? '') ?>"></div>
      <div class="field" style="justify-content:flex-end"><?php if (can('leads', 'edit')): ?><button class="btn btn-ghost" type="submit">Save note</button><?php endif ?></div>
    </form>
  </section>
  <section class="card">
    <div class="card-head"><span class="hic" style="--soft:var(--gold-soft);--c:var(--brand)"><?= ic('cal') ?></span><h2>History</h2></div>
    <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:12px;max-height:420px;overflow:auto">
      <?php foreach ($notes as $n): ?><li style="font-size:13.5px"><b><?= esc($n['note']) ?></b><div class="small muted"><?= d_fmt($n['created_at'], 'd M Y, h:i A') ?> · <?= esc($n['by_name']) ?></div></li><?php endforeach ?>
    </ul>
  </section>
</div>

<?php if (can('leads', 'edit')): ?>
<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('edit') ?></span><h2>Lead details</h2></div>
  <form method="post" action="<?= site_url('super-admin/leads/' . $L['id']) ?>" style="display:flex;flex-direction:column;gap:14px">
    <?= csrf_field() ?>
    <?= view('sa/leads/_fields', ['lead' => $L, 'sources' => $sources, 'packages' => $packages, 'owners' => $owners, 'seesAll' => $seesAll, 'me' => $me]) ?>
    <div class="row-actions"><button class="btn btn-brand" type="submit">Save details</button></div>
  </form>
  <?php if (can('leads', 'delete')): ?>
    <form method="post" action="<?= site_url('super-admin/leads/' . $L['id'] . '/delete') ?>" data-confirm="The lead and its notes are removed for good." data-confirm-title="Delete this lead?" data-danger data-confirm-text="Delete lead"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit" style="color:var(--c-red)"><?= ic('trash') ?>Delete lead</button></form>
  <?php endif ?>
</section>
<?php endif ?>
<?= $this->endSection() ?>
