<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.ms-grid{display:grid;grid-template-columns:minmax(0,420px) minmax(0,1fr);gap:22px;align-items:start}@media(max-width:1100px){.ms-grid{grid-template-columns:minmax(0,1fr)}}
.pct{display:grid;gap:6px;margin:6px 0 12px}
.pct label{display:grid;grid-template-columns:minmax(0,1fr) 110px;gap:10px;align-items:center;padding:6px 10px;border:1px solid var(--line);border-radius:10px;background:var(--surface-2);font-size:13px;font-weight:600}
.pct .in{display:flex;align-items:center;gap:4px}
.pct input{width:100%;min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 8px;text-align:right;background:var(--surface);color:var(--ink);font:inherit}
.quick{display:flex;gap:6px;flex-wrap:wrap;margin-top:4px}
.quick button{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:4px 10px;font-size:12px;cursor:pointer;color:var(--ink)}
.ct{border:1px solid var(--line);border-radius:14px;padding:14px;background:var(--surface-2);display:grid;gap:8px}
.ct-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr));gap:12px}
.ct h3{margin:0;font-size:15px;display:flex;gap:8px;align-items:center}.ct h3 span{flex:1}
.chips{display:flex;flex-wrap:wrap;gap:5px}
.chips span{font-size:11.5px;padding:2px 8px;border-radius:99px;background:var(--surface);border:1px solid var(--line)}
.chips b{color:var(--c-green)}
.full-flag{display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--line);border-radius:12px;background:var(--surface-2);cursor:pointer;font-weight:600;font-size:13.5px;margin-bottom:14px}
.full-flag small{display:block;font-weight:400;color:var(--muted);font-size:12px}.full-flag input{margin-top:3px;accent-color:var(--school);width:16px;height:16px}
</style>
<section class="page-head">
  <div><h1>Concession types</h1><p>Kinds of concession, like Staff kid, Sibling or Charity, with the % off each fee head. Then give students a type in <b>Student concession</b>.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/concession', 'attr') ?>">Student concession</a><a class="btn btn-ghost" href="<?= esc($base . '/fees/concession-report', 'attr') ?>">Concession report</a></div>
</section>
<div class="ms-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2 id="ctTitle">Add concession type</h2></div>
    <?php if (! $heads): ?><p class="muted">Add <a class="linkbtn" href="<?= esc($base . '/fees/heads', 'attr') ?>">fee heads</a> first.</p><?php else: ?>
    <form method="post" id="ctForm" action="<?= esc($base . '/fees/concession-types', 'attr') ?>">
      <?= csrf_field() ?><input type="hidden" name="id" value="">
      <div class="field"><label for="ctName">Concession type</label><input id="ctName" name="name" maxlength="60" required placeholder="e.g. STAFF KID"></div>
      <p class="small muted" style="margin:10px 0 2px">% off each fee head (leave blank for none)</p>
      <div class="quick" aria-label="Set every head to"><span class="small muted" style="align-self:center">Set all:</span><button type="button" data-all="100">100%</button><button type="button" data-all="50">50%</button><button type="button" data-all="25">25%</button><button type="button" data-all="">Clear</button></div>
      <div class="pct">
        <?php foreach ($heads as $h): ?>
          <label><span><?= esc($h['name']) ?></span><span class="in"><input type="number" name="pct[<?= $h['id'] ?>]" min="0" max="100" step="0.01" data-h="<?= $h['id'] ?>" placeholder="0" aria-label="% off <?= esc($h['name'], 'attr') ?>">%</span></label>
        <?php endforeach ?>
      </div>
      <label class="full-flag"><input type="checkbox" name="apply_full_month" value="1" checked><span>Also give it in the full-collection month<small>Untick if the full-collection month (set in Session months) is charged in full even for these students</small></span></label>
      <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn-brand" type="submit"><?= ic('check') ?><span id="ctBtn">Add concession type</span></button><button class="btn btn-ghost" type="button" id="ctCancel" style="display:none">Cancel edit</button></div>
    </form>
    <?php endif ?>
  </section>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Concession types<small><?= count($types) ?> types · student counts are for the current session</small></h2></div>
    <?php if (! $types): ?><p class="muted">No concession types yet.</p><?php endif ?>
    <div class="ct-list">
    <?php $hn = array_column($heads, 'name', 'id'); foreach ($types as $t): $p = $pct[$t['id']] ?? []; ?>
      <div class="ct">
        <h3><span><?= esc($t['name']) ?></span>
          <button type="button" class="act" data-edit='<?= esc(json_encode(['id' => (int) $t['id'], 'name' => $t['name'], 'full' => (int) $t['apply_full_month'], 'pct' => (object) $p]), 'attr') ?>' title="Edit" aria-label="Edit <?= esc($t['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
          <form method="post" action="<?= esc($base . '/fees/concession-types/' . $t['id'] . '/delete', 'attr') ?>" data-confirm="<?= (int) $t['students'] ?> student(s) have this type. They keep their concession until you update their bills." data-confirm-title="Delete <?= esc($t['name'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($t['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form>
        </h3>
        <div class="chips"><?php if (! $p): ?><span class="muted">No % set</span><?php endif ?><?php foreach ($p as $hid => $v): ?><span><?= esc($hn[$hid] ?? 'Head') ?> <b><?= rtrim(rtrim(number_format($v, 2), '0'), '.') ?>%</b></span><?php endforeach ?></div>
        <div class="small muted"><?= (int) $t['students'] ?> student<?= (int) $t['students'] === 1 ? '' : 's' ?> · <?= $t['apply_full_month'] ? 'also in full-collection month' : 'not in full-collection month' ?></div>
      </div>
    <?php endforeach ?>
    </div>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('ctForm'); if (!f) return;
  var cancel = document.getElementById('ctCancel'), ins = [].slice.call(f.querySelectorAll('input[data-h]'));
  var reset = function () { f.reset(); f.elements.id.value = ''; document.getElementById('ctTitle').textContent = 'Add concession type'; document.getElementById('ctBtn').textContent = 'Add concession type'; cancel.style.display = 'none'; };
  cancel.onclick = reset;
  document.addEventListener('click', function (e) {
    var q = e.target.closest('[data-all]'); if (q) { ins.forEach(function (i) { i.value = q.dataset.all; }); return; }
    var b = e.target.closest('[data-edit]'); if (!b) return;
    var t = JSON.parse(b.dataset.edit);
    f.elements.id.value = t.id; f.elements.name.value = t.name; f.elements.apply_full_month.checked = !!t.full;
    ins.forEach(function (i) { i.value = t.pct[i.dataset.h] != null ? +t.pct[i.dataset.h] : ''; });
    document.getElementById('ctTitle').textContent = 'Edit ' + t.name; document.getElementById('ctBtn').textContent = 'Save changes'; cancel.style.display = '';
    f.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();
</script>
<?= $this->endSection() ?>
