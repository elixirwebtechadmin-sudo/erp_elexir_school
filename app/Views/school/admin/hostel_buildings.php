<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.hb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,330px),1fr));gap:16px}
.hb-grid>*{min-width:0}
.hb{border:1px solid var(--line);border-radius:18px;background:var(--surface);padding:16px;display:grid;gap:12px}
.hb.off{opacity:.6}
.hb-top{display:flex;gap:12px;align-items:center}
.hb-ic{width:50px;height:50px;border-radius:15px;display:grid;place-items:center;color:#fff;flex:0 0 auto}
.hb-ic.Boys{background:#2563eb}.hb-ic.Girls{background:#c2185b}.hb-ic.Co-ed{background:var(--school)}
.hb h3{margin:0;font-size:16px}.hb .sub{font-size:12.5px;color:var(--muted)}
.hb .ra{margin-left:auto;display:flex;gap:4px}
.nums{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;text-align:center}
.nums div{background:var(--surface-2);border-radius:12px;padding:8px 4px}.nums b{display:block;font-size:18px}.nums small{font-size:11px;color:var(--muted);font-weight:600}
.occ{height:8px;border-radius:99px;background:var(--surface-2);overflow:hidden}.occ i{display:block;height:100%;background:var(--c-green)}
.links{display:flex;gap:8px;flex-wrap:wrap}.links a{min-height:34px;font-size:12.5px;padding:0 12px}
.bf{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px 14px}@media(max-width:560px){.bf{grid-template-columns:1fr}}.bf .full{grid-column:1/-1}
.bf>*{min-width:0}.bf select,.bf input{max-width:100%;min-width:0;text-overflow:ellipsis}
</style>
<section class="page-head">
  <div><h1>Hostel buildings</h1><p>Each hostel building with its warden. A Boys or Girls building only takes boys or girls; Co-ed takes both.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/hostel/fees', 'attr') ?>"><?= ic('rupee') ?>Hostel fees</a><button type="button" class="btn btn-brand" id="addB"><?= ic('plus') ?>Add building</button></div>
</section>
<?php if (! $buildings): ?><section class="card"><p class="muted">No hostel buildings yet. Add the first one, then its rooms and beds.</p></section><?php endif ?>
<div class="hb-grid">
<?php foreach ($buildings as $b): $free = (int) $b['beds'] - (int) $b['occupied'] - (int) $b['blocked']; $pct = $b['beds'] ? round($b['occupied'] * 100 / $b['beds']) : 0; ?>
  <article class="hb <?= $b['status'] === 'Active' ? '' : 'off' ?>">
    <div class="hb-top"><span class="hb-ic <?= esc($b['type'], 'attr') ?>"><?= ic('bed') ?></span>
      <div><h3><?= esc($b['name']) ?></h3><div class="sub"><?= esc($b['type']) ?><?= $b['status'] !== 'Active' ? ' · Inactive' : '' ?><?= $b['warden_name'] ? ' · Warden ' . esc($b['warden_name']) : '' ?><?= $b['warden_phone'] ? ' · <a class="linkbtn" href="tel:' . esc($b['warden_phone'], 'attr') . '">' . esc($b['warden_phone']) . '</a>' : '' ?></div></div>
      <div class="ra"><button type="button" class="act" data-edit='<?= esc(json_encode(array_intersect_key($b, array_flip(['id', 'name', 'type', 'warden_name', 'warden_phone', 'note', 'status']))), 'attr') ?>' title="Edit" aria-label="Edit <?= esc($b['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
        <form method="post" action="<?= esc($base . '/hostel/buildings/' . $b['id'] . '/delete', 'attr') ?>" data-confirm="All its rooms and beds are deleted too. A building with students’ history can’t be deleted." data-confirm-title="Delete <?= esc($b['name'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($b['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form></div>
    </div>
    <div class="nums"><div><b><?= (int) $b['rooms'] ?></b><small>Rooms</small></div><div><b><?= (int) $b['beds'] ?></b><small>Beds</small></div><div><b><?= (int) $b['occupied'] ?></b><small>Taken</small></div><div><b style="color:var(--c-green)"><?= max(0, $free) ?></b><small>Free</small></div></div>
    <div><div class="occ" title="<?= $pct ?>% full"><i style="width:<?= $pct ?>%"></i></div><div class="small muted" style="margin-top:4px"><?= $pct ?>% full<?= (int) $b['blocked'] ? ' · ' . (int) $b['blocked'] . ' bed(s) blocked' : '' ?><?= $b['note'] ? ' · ' . esc($b['note']) : '' ?></div></div>
    <div class="links"><a class="btn btn-ghost" href="<?= esc($base . '/hostel/rooms?b=' . $b['id'], 'attr') ?>">Rooms &amp; beds</a><a class="btn btn-brand" href="<?= esc($base . '/hostel/allocate?b=' . $b['id'], 'attr') ?>">Allocate beds</a></div>
  </article>
<?php endforeach ?>
</div>
<div class="modal" id="bModal" role="dialog" aria-modal="true" aria-labelledby="bT">
  <form class="sheet" method="post" id="bForm" action="<?= esc($base . '/hostel/buildings', 'attr') ?>" style="max-width:600px">
    <?= csrf_field() ?><input type="hidden" name="id" value="">
    <div class="sheet-head"><h2 id="bT">Add building</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="bf">
      <div class="field full"><label for="bName">Building name</label><input id="bName" name="name" maxlength="80" required placeholder="e.g. Tagore Boys Hostel"></div>
      <div class="field"><label for="bType">For</label><select id="bType" name="type"><option>Boys</option><option>Girls</option><option>Co-ed</option></select></div>
      <div class="field"><label for="bSt">Status</label><select id="bSt" name="status"><option>Active</option><option>Inactive</option></select></div>
      <div class="field"><label for="bWn">Warden</label><input id="bWn" name="warden_name" maxlength="80"></div>
      <div class="field"><label for="bWp">Warden mobile</label><input id="bWp" name="warden_phone" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}"></div>
      <div class="field full"><label for="bNote">Note</label><input id="bNote" name="note" maxlength="255" placeholder="e.g. Near the playground, 3 floors"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="bBtn">Add building</button></div>
  </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('bForm');
  var open = function (b) { f.reset(); f.elements.id.value = b ? b.id : ''; if (b) ['name', 'type', 'warden_name', 'warden_phone', 'note', 'status'].forEach(function (k) { f.elements[k].value = b[k] == null ? '' : b[k]; });
    document.getElementById('bT').textContent = b ? 'Edit ' + b.name : 'Add building'; document.getElementById('bBtn').textContent = b ? 'Save building' : 'Add building'; openModal('bModal'); setTimeout(function () { f.elements.name.focus(); }, 50); };
  document.getElementById('addB').onclick = function () { open(null); };
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-edit]'); if (b) open(JSON.parse(b.dataset.edit)); });
})();
</script>
<?= $this->endSection() ?>
