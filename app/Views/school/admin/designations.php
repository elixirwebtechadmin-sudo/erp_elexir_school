<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.ms-grid{display:grid;grid-template-columns:minmax(0,360px) minmax(0,1fr);gap:22px;align-items:start}@media(max-width:1100px){.ms-grid{grid-template-columns:minmax(0,1fr)}}
.mlist{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr));gap:8px}
.mrow{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--line);border-radius:12px;background:var(--surface-2)}
.mrow b{flex:1}
</style>
<section class="page-head">
  <div><h1>Designations</h1><p>The designation list used in the staff form. Renaming one also updates the staff who have it.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/staff', 'attr') ?>">All staff</a></div>
</section>
<div class="ms-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2>Add designation</h2></div>
    <form method="post" action="<?= esc($base . '/staff/designations', 'attr') ?>" style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:end">
      <?= csrf_field() ?>
      <div class="field" style="min-width:0"><label for="dName">Designation</label><input id="dName" name="name" maxlength="60" required placeholder="e.g. PGT Physics"></div>
      <button class="btn btn-brand" type="submit"><?= ic('check') ?>Add</button>
    </form>
  </section>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Designation list<small><?= count($designations) ?> designations · numbers show staff</small></h2></div>
    <div class="mlist">
      <?php foreach ($designations as $d): ?>
        <div class="mrow"><b><?= esc($d['name']) ?></b><span class="small muted"><?= (int) $d['staff'] ?></span>
          <button type="button" class="act" data-ren="<?= $d['id'] ?>" data-name="<?= esc($d['name'], 'attr') ?>" title="Rename" aria-label="Rename <?= esc($d['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
          <?php if ((int) $d['staff']): ?><span class="act" style="opacity:.35;cursor:not-allowed" title="Staff have this designation"><?= ic('trash', 'width:15px;height:15px') ?></span>
          <?php else: ?><form method="post" action="<?= esc($base . '/staff/designations/' . $d['id'] . '/delete', 'attr') ?>" data-confirm="It is removed from the staff form." data-confirm-title="Delete <?= esc($d['name'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($d['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form><?php endif ?>
        </div>
      <?php endforeach ?>
    </div>
  </section>
</div>
<form method="post" id="renForm" action="<?= esc($base . '/staff/designations', 'attr') ?>" hidden><?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="name"></form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-ren]'); if (!b) return;
  EwtUI.prompt({ title: 'Rename ' + b.dataset.name, text: 'Staff with this designation are updated too.', value: b.dataset.name, confirmText: 'Rename', validate: function (v) { return v.trim() ? '' : 'Enter a name'; } })
    .then(function (v) { if (!v || v.trim() === b.dataset.name) return; var f = document.getElementById('renForm'); f.elements.id.value = b.dataset.ren; f.elements.name.value = v.trim(); HTMLFormElement.prototype.submit.call(f); });
});
</script>
<?= $this->endSection() ?>
