<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Add sibling</h1><p>Find the parent by their Aadhaar number, then admit the new child. The parent keeps one login and sees all their children.</p></div>
</section>

<section class="card purple">
  <div class="card-head"><span class="hic"><?= ic('search') ?></span><h2>1. Find the parent</h2></div>
  <?php if (! $guardian): ?>
    <form method="post" action="<?= esc($base . '/admission/sibling/find', 'attr') ?>" class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));align-items:end" autocomplete="off">
      <?= csrf_field() ?>
      <div class="field"><label for="aad">Parent’s Aadhaar number</label><input id="aad" name="aadhaar" inputmode="numeric" maxlength="14" required placeholder="1234 5678 9012" autocomplete="off"></div>
      <div class="field"><button class="btn btn-brand" type="submit"><?= ic('search') ?>Find parent</button></div>
    </form>
  <?php else: ?>
    <div style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap">
      <span class="child-av" style="width:52px;height:52px;border-radius:16px;font-size:16px;background:var(--school);color:#FFF;display:grid;place-items:center"><?= esc(initials($guardian['name'])) ?></span>
      <div style="flex:1;min-width:200px"><b style="font-size:16px"><?= esc($guardian['name']) ?></b>
        <div class="small muted">Mobile <?= esc(substr($guardian['phone'], 0, 2) . 'xxxxxx' . substr($guardian['phone'], -2)) ?> · Aadhaar xxxx xxxx <?= esc($guardian['aadhaar_last4'] ?? '') ?></div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px">
          <?php foreach ($guardian['children'] as $c): ?><span class="chip"><b><?= esc($c['name']) ?></b><?= $c['class_name'] ? ' · Class ' . esc($c['class_name']) . '-' . esc($c['section']) : '' ?></span><?php endforeach ?>
        </div></div>
      <form method="post" action="<?= esc($base . '/admission/sibling/find', 'attr') ?>"><?= csrf_field() ?><input type="hidden" name="clear" value="1"><button class="btn btn-ghost btn-sm" type="submit">Different parent</button></form>
    </div>
  <?php endif ?>
</section>

<?php if ($guardian): ?>
  <?php if (! $session || ! $running): ?>
    <div class="card empty">No classes are running in the current session. Check <a class="link" href="<?= esc($base . '/config', 'attr') ?>">Configuration</a>.</div>
  <?php else: ?>
  <form method="post" action="<?= esc($base . '/admission/sibling', 'attr') ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px" autocomplete="off">
    <?= csrf_field() ?>
    <div class="note blue"><span><b>2. New child</b> · joins <?= esc($session['label']) ?> and is linked to <?= esc($guardian['name']) ?>. Family details below are copied from the older child; change anything that differs.</span></div>
    <?= view('school/admin/_student_fields', ['running' => $running, 'relations' => $relations, 'mode' => 'sibling', 'st' => $family, 'nextAdm' => $nextAdm, 'session' => $session, 'school' => $school]) ?>
    <div class="row-actions"><button class="btn btn-brand" type="submit"><?= ic('plus') ?>Admit sibling</button></div>
  </form>
  <?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () { var a = document.getElementById('aad'); if (a) a.addEventListener('input', function () { var d = a.value.replace(/\D/g, '').slice(0, 12); a.value = d.replace(/(\d{4})(?=\d)/g, '$1 '); }); })();
</script>
<?= $this->endSection() ?>
