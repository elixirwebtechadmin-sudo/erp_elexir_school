<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Module types</h1><p>Each school uses the <b>default</b> page for a module, or its <b>custom</b> page from <code>schools/{web-name}/{module}/</code>.</p></div>
  <div class="page-actions"><?php if (can('modules', 'create')): ?><button class="btn btn-brand" data-open="modModal"><?= ic('plus') ?>Add module type</button><?php endif ?></div>
</section>

<section class="card purple">
  <div class="card-head"><span class="hic"><?= ic('grid') ?></span><h2>Modules</h2></div>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>Module</th><th>Default page</th><th>Schools on custom</th><th></th></tr></thead><tbody>
    <?php foreach ($types as $t): ?>
      <tr><td><b><?= esc($t['name']) ?></b> <?= $t['built_in'] ? '<span class="pill blue" style="font-size:10.5px">Built-in</span>' : '' ?><div class="small muted"><?= esc($t['description'] ?? '') ?></div></td>
        <td><code>modules/<?= esc($t['module_key']) ?>/</code></td><td><?= (int) $t['custom_count'] ?></td>
        <td style="text-align:right"><?php if (! $t['built_in'] && can('modules', 'delete')): ?>
          <form class="inline-form" method="post" action="<?= site_url('super-admin/modules/' . $t['id'] . '/delete') ?>" data-confirm="Schools stop showing this module." data-confirm-title="Delete <?= esc($t['name'], 'attr') ?>?" data-danger data-confirm-text="Delete"><?= csrf_field() ?><button class="act" type="submit" aria-label="Delete <?= esc($t['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:16px;height:16px') ?></button></form>
        <?php endif ?></td></tr>
    <?php endforeach ?>
  </tbody></table></div>
</section>

<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>Default or custom, school by school<small><?= can('modules', 'edit') ? 'Changes save straight away' : 'View only for your role' ?></small></h2>
    <form method="get" class="right" style="display:flex;gap:8px"><div class="field" style="min-width:200px"><input name="q" value="<?= esc($q) ?>" placeholder="Search school…" aria-label="Search school"></div><button class="btn btn-ghost btn-sm" type="submit">Search</button></form></div>
  <div class="table-wrap"><table class="simple-table" id="modeTable"><thead><tr><th>School</th><?php foreach ($types as $t): ?><th style="text-align:center"><?= esc($t['name']) ?></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach ($schools as $s): ?>
      <tr><td><b><?= esc($s['name']) ?></b><div class="small muted"><?= esc($s['slug']) ?></div></td>
        <?php foreach ($types as $t): $mode = $modes[$s['id']][$t['id']] ?? 'default'; ?>
          <td style="text-align:center"><select data-school="<?= $s['id'] ?>" data-module="<?= $t['id'] ?>" aria-label="<?= esc($s['name'] . ' ' . $t['name'], 'attr') ?>" <?= can('modules', 'edit') ? '' : 'disabled' ?>
            style="min-height:34px;border-radius:9px;padding:0 6px;font-size:12.5px;<?= $mode === 'custom' ? 'background:var(--c-purple-s);color:var(--c-purple);font-weight:600' : '' ?>">
            <option value="default" <?= $mode === 'default' ? 'selected' : '' ?>>Default</option><option value="custom" <?= $mode === 'custom' ? 'selected' : '' ?>>Custom</option></select></td>
        <?php endforeach ?></tr>
    <?php endforeach ?>
  </tbody></table></div>
  <?= view('sa/_pager', ['total' => $total, 'per' => $per, 'pageNo' => $pageNo]) ?>
</section>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php if (can('modules', 'create')): ?>
<div class="modal" id="modModal" role="dialog" aria-modal="true" aria-labelledby="mmTitle">
  <form class="sheet" method="post" action="<?= site_url('super-admin/modules') ?>">
    <?= csrf_field() ?>
    <div class="sheet-head"><h2 id="mmTitle">Add module type</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field"><label for="mKey">Folder name</label><input id="mKey" name="module_key" required maxlength="40" pattern="[a-z0-9_\-]+" placeholder="e.g. canteen" value="<?= esc(old('module_key') ?? '') ?>"></div>
      <div class="field"><label for="mName">Name</label><input id="mName" name="name" required maxlength="80" placeholder="Canteen" value="<?= esc(old('name') ?? '') ?>"></div>
      <div class="field full"><label for="mDesc">Description</label><input id="mDesc" name="description" maxlength="255" value="<?= esc(old('description') ?? '') ?>"></div>
    </div>
    <div class="note blue"><span>Default page: <code>modules/{folder}/</code>. A school set to custom opens <code>schools/{web-name}/{folder}/</code>.</span></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Add module</button></div>
  </form>
</div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, url = <?= json_encode(site_url('super-admin/modules/mode')) ?>;
  var meta = { name: document.querySelector('meta[name="csrf-name"]'), hash: document.querySelector('meta[name="csrf-hash"]') };
  document.querySelectorAll('#modeTable select').forEach(function (sel) {
    var prev = sel.value;
    sel.addEventListener('change', function () {
      var body = new URLSearchParams({ school_id: sel.dataset.school, module_id: sel.dataset.module, mode: sel.value });
      body.append(meta.name.content, meta.hash.content);
      fetch(url, { method: 'POST', body: body, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
          if (res.d.csrf) meta.hash.content = res.d.csrf;
          if (!res.ok) { sel.value = prev; U.notify.error(res.d.error || 'Could not save'); return; }
          prev = sel.value;
          sel.style.cssText = 'min-height:34px;border-radius:9px;padding:0 6px;font-size:12.5px;' + (sel.value === 'custom' ? 'background:var(--c-purple-s);color:var(--c-purple);font-weight:600' : '');
          U.notify.success(res.d.message);
        }).catch(function () { sel.value = prev; U.notify.error('Could not save. Reload the page and try again.'); });
    });
  });
})();
</script>
<?= $this->endSection() ?>
