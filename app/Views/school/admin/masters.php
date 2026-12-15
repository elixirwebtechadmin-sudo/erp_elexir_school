<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
use App\Controllers\School\Masters as M;

$url   = $base . '/masters';
$byC   = [];
$free  = [];
foreach ($subs as $s) { if ($s['caste_id']) { $byC[$s['caste_id']][] = $s; } else { $free[] = $s; } }
$u     = static fn (string $k) => (int) ($used[$k] ?? 0);
$tabs  = ['castes' => ['Caste & Sub-caste', 'team', count($castes) . ' · ' . count($subs)]];
foreach (M::SIMPLE as $k => $l) { $tabs[$k] = [$l, $k === 'gender' ? 'user' : ($k === 'religion' ? 'heart' : 'form'), count($simple[$k] ?? [])]; }
$tabs['houses'] = ['Houses', 'home', count($houses)];
?>
<style>
.ms-grid{display:grid;grid-template-columns:minmax(0,360px) minmax(0,1fr);gap:22px;align-items:start}@media(max-width:1100px){.ms-grid{grid-template-columns:minmax(0,1fr)}}
.tabs a small{font-size:11px;opacity:.75;margin-left:2px}
.cgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr));gap:12px}
.ccard{align-self:start;border:1px solid var(--line);border-radius:16px;background:var(--surface-2);padding:14px;display:flex;flex-direction:column;gap:10px;scroll-margin-top:90px}
.ccard:target{box-shadow:0 0 0 3px color-mix(in srgb,var(--gold) 60%,transparent)}
.ccard header{display:flex;align-items:center;gap:8px}
.ccard header b{flex:1;font-size:15px}
.ccard header small{color:var(--muted);font-weight:500;font-size:12px}
.chips{display:flex;flex-wrap:wrap;gap:6px;align-items:center;align-content:flex-start;flex:1}
.chip2{display:inline-flex;align-items:center;height:32px;gap:4px;padding:4px 4px 4px 10px;border-radius:99px;background:var(--surface);border:1px solid var(--line);font-size:12.5px;font-weight:600}
.chip2 small{color:var(--muted);font-weight:500}
.chip2 button{border:0;background:none;cursor:pointer;color:var(--muted);width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font:inherit;font-size:13px}
.chip2 button:hover{background:var(--surface-2);color:var(--ink)}
.chip2 form{display:contents}
.ccard .addsub{display:flex;gap:6px}
.ccard .addsub input{flex:1;min-width:0;min-height:36px;border-radius:10px;border:1px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;font-size:13px}
.free{border-style:dashed}
.mlist{display:flex;flex-direction:column;gap:8px}
.mrow{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--line);border-radius:12px;background:var(--surface-2)}
.mrow b{flex:1}
.ms-find{display:flex;align-items:center;gap:6px;border:1px solid var(--line);border-radius:12px;padding:0 10px;background:var(--surface);margin-bottom:12px}
.ms-find input{border:0!important;background:transparent;min-height:40px;flex:1;outline:0}
</style>

<section class="page-head">
  <div><h1>Student Masters</h1><p>The lists used in the student form: caste &amp; sub-caste, religion, category and gender. Renaming an entry also updates students who have it.</p></div>
</section>
<nav class="tabs" aria-label="Student masters">
  <?php foreach ($tabs as $k => [$l, $i, $n]): ?><a href="#<?= $k ?>" data-tab="<?= $k ?>"><?= ic($i, 'width:16px;height:16px') ?><?= esc($l) ?> <small><?= $n ?></small></a><?php endforeach ?>
</nav>

<!-- ============ CASTE & SUB-CASTE ============ -->
<div data-panel="castes" class="ms-grid">
  <div style="display:flex;flex-direction:column;gap:20px">
    <section class="card purple">
      <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2>Add caste</h2></div>
      <form method="post" action="<?= esc($url . '/caste', 'attr') ?>" style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:end">
        <?= csrf_field() ?>
        <div class="field" style="min-width:0"><label for="cName">Caste name</label><input id="cName" name="name" maxlength="40" required placeholder="e.g. Brahmin"></div>
        <button class="btn btn-brand" type="submit"><?= ic('check') ?>Add</button>
      </form>
      <?php if ($readyMissing): ?>
        <form method="post" action="<?= esc($url . '/ready', 'attr') ?>" style="border-top:1px dashed var(--line);padding-top:12px" data-confirm="Adds <?= $readyMissing ?> common castes you don’t have yet. You can rename or remove any of them." data-confirm-title="Add common castes?">
          <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= ic('magic', 'width:14px;height:14px') ?>Add <?= $readyMissing ?> common castes</button></form>
      <?php endif ?>
    </section>
    <section class="card green">
      <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2>Add sub-castes<small>One or many at once</small></h2></div>
      <form method="post" action="<?= esc($url . '/sub', 'attr') ?>" style="display:flex;flex-direction:column;gap:12px">
        <?= csrf_field() ?>
        <div class="field"><label for="sCaste">Caste</label><select id="sCaste" name="caste_id"><option value="">— Without a caste —</option><?php foreach ($castes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select>
          <span class="small muted">Leave as “Without a caste” for sub-castes (surnames) used across castes.</span></div>
        <div class="field"><label for="sNames">Sub-caste names</label><textarea id="sNames" name="names" required rows="4" placeholder="Separate with commas or new lines&#10;e.g. Sharma, Mishra, Tiwari"></textarea></div>
        <button class="btn btn-brand" type="submit"><?= ic('check') ?>Add sub-castes</button>
      </form>
    </section>
  </div>

  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Castes &amp; their sub-castes<small><?= count($castes) ?> castes · <?= count($subs) ?> sub-castes · numbers show students</small></h2></div>
    <label class="ms-find"><?= ic('search', 'width:15px;height:15px') ?><input type="search" id="cFind" placeholder="Find a caste or sub-caste…" aria-label="Find a caste or sub-caste"></label>
    <div class="cgrid" id="cGrid">
      <?php foreach ($castes as $c): $list = $byC[$c['id']] ?? []; ?>
        <article class="ccard" id="c<?= $c['id'] ?>" data-q="<?= esc(mb_strtolower($c['name'] . ' ' . implode(' ', array_column($list, 'name'))), 'attr') ?>">
          <header>
            <b><?= esc($c['name']) ?> <small><?= count($list) ?> sub · <?= $u('c:' . mb_strtolower($c['name'])) ?> students</small></b>
            <button type="button" class="act" data-rename="caste" data-id="<?= $c['id'] ?>" data-name="<?= esc($c['name'], 'attr') ?>" title="Rename" aria-label="Rename <?= esc($c['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
            <form method="post" action="<?= esc($url . '/caste/' . $c['id'] . '/delete', 'attr') ?>" data-confirm="Its sub-castes move to “Without a caste”. Students keep what they have." data-confirm-title="Remove <?= esc($c['name'], 'attr') ?>?" data-danger data-confirm-text="Remove" style="display:contents">
              <?= csrf_field() ?><button class="act" type="submit" title="Remove" aria-label="Remove <?= esc($c['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form>
          </header>
          <div class="chips">
            <?php foreach ($list as $s): ?>
              <span class="chip2"><?= esc($s['name']) ?><?php if ($n = $u('s:' . mb_strtolower($s['name']))): ?> <small><?= $n ?></small><?php endif ?>
                <button type="button" data-rename="sub" data-id="<?= $s['id'] ?>" data-name="<?= esc($s['name'], 'attr') ?>" data-caste="<?= $c['id'] ?>" title="Rename or move" aria-label="Rename <?= esc($s['name'], 'attr') ?>">✎</button>
                <form method="post" action="<?= esc($url . '/sub/' . $s['id'] . '/delete', 'attr') ?>" data-confirm="Students keep what they have." data-confirm-title="Remove <?= esc($s['name'], 'attr') ?>?" data-danger data-confirm-text="Remove"><?= csrf_field() ?><button type="submit" title="Remove" aria-label="Remove <?= esc($s['name'], 'attr') ?>">✕</button></form></span>
            <?php endforeach ?>
            <?php if (! $list): ?><span class="small muted">No sub-castes yet.</span><?php endif ?>
          </div>
          <form method="post" action="<?= esc($url . '/sub', 'attr') ?>" class="addsub"><?= csrf_field() ?><input type="hidden" name="caste_id" value="<?= $c['id'] ?>"><input name="names" maxlength="400" placeholder="Add sub-castes (comma separated)" aria-label="Add sub-castes to <?= esc($c['name'], 'attr') ?>" required><button class="btn btn-ghost btn-sm" type="submit">Add</button></form>
        </article>
      <?php endforeach ?>
      <article class="ccard free" id="none" data-q="<?= esc(mb_strtolower('without caste ' . implode(' ', array_column($free, 'name'))), 'attr') ?>">
        <header><b>Without a caste <small><?= count($free) ?> sub-castes</small></b></header>
        <div class="chips">
          <?php foreach ($free as $s): ?>
            <span class="chip2"><?= esc($s['name']) ?><?php if ($n = $u('s:' . mb_strtolower($s['name']))): ?> <small><?= $n ?></small><?php endif ?>
              <button type="button" data-rename="sub" data-id="<?= $s['id'] ?>" data-name="<?= esc($s['name'], 'attr') ?>" data-caste="" title="Rename or move" aria-label="Rename <?= esc($s['name'], 'attr') ?>">✎</button>
              <form method="post" action="<?= esc($url . '/sub/' . $s['id'] . '/delete', 'attr') ?>" data-confirm="Students keep what they have." data-confirm-title="Remove <?= esc($s['name'], 'attr') ?>?" data-danger data-confirm-text="Remove"><?= csrf_field() ?><button type="submit" title="Remove" aria-label="Remove <?= esc($s['name'], 'attr') ?>">✕</button></form></span>
          <?php endforeach ?>
          <?php if (! $free): ?><span class="small muted">Sub-castes that don’t belong to one caste go here.</span><?php endif ?>
        </div>
        <form method="post" action="<?= esc($url . '/sub', 'attr') ?>" class="addsub"><?= csrf_field() ?><input type="hidden" name="caste_id" value=""><input name="names" maxlength="400" placeholder="Add sub-castes (comma separated)" aria-label="Add sub-castes without a caste" required><button class="btn btn-ghost btn-sm" type="submit">Add</button></form>
      </article>
    </div>
    <div class="empty" id="cNone" hidden>Nothing matches.</div>
  </section>
</div>

<!-- ============ RELIGION / CATEGORY / GENDER ============ -->
<?php foreach (M::SIMPLE as $k => $label): $list = $simple[$k] ?? []; ?>
<div data-panel="<?= $k ?>" class="ms-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2>Add <?= strtolower($label) ?></h2></div>
    <form method="post" action="<?= esc($url . '/list', 'attr') ?>" style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:end">
      <?= csrf_field() ?><input type="hidden" name="type" value="<?= $k ?>">
      <div class="field" style="min-width:0"><label for="m<?= $k ?>"><?= $label ?> name</label><input id="m<?= $k ?>" name="name" maxlength="<?= $k === 'gender' ? 20 : 30 ?>" required placeholder="<?= ['religion' => 'e.g. Parsi', 'category' => 'e.g. EWS', 'gender' => 'e.g. Transgender'][$k] ?>"></div>
      <button class="btn btn-brand" type="submit"><?= ic('check') ?>Add</button>
    </form>
    <p class="small muted" style="margin:0">These appear in the <?= strtolower($label) ?> list of the student form and the bulk update grid. An entry used by students can be renamed, not deleted.</p>
  </section>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('form') ?></span><h2><?= $label ?> list<small><?= count($list) ?> entries</small></h2></div>
    <div class="mlist">
      <?php foreach ($list as $m): ?>
        <div class="mrow">
          <b><?= esc($m['name']) ?></b><span class="small muted"><?= (int) $m['used'] ?> student<?= (int) $m['used'] === 1 ? '' : 's' ?></span>
          <button type="button" class="act" data-rename="list" data-type="<?= $k ?>" data-id="<?= $m['id'] ?>" data-name="<?= esc($m['name'], 'attr') ?>" title="Rename" aria-label="Rename <?= esc($m['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
          <?php if ((int) $m['used']): ?>
            <span class="act" style="opacity:.35;cursor:not-allowed" title="Used by students, can’t be deleted" aria-label="In use"><?= ic('trash', 'width:15px;height:15px') ?></span>
          <?php else: ?>
            <form method="post" action="<?= esc($url . '/list/' . $m['id'] . '/delete', 'attr') ?>" data-confirm="It is removed from the student form." data-confirm-title="Delete <?= esc($m['name'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents">
              <?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($m['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form>
          <?php endif ?>
        </div>
      <?php endforeach ?>
    </div>
  </section>
</div>
<?php endforeach ?>
<!-- ============ HOUSES ============ -->
<div data-panel="houses" class="ms-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2>Add house</h2></div>
    <form method="post" action="<?= esc($url . '/house', 'attr') ?>" style="display:grid;grid-template-columns:minmax(0,1fr) 64px auto;gap:8px;align-items:end">
      <?= csrf_field() ?>
      <div class="field" style="min-width:0"><label for="hName">House name</label><input id="hName" name="name" maxlength="40" required placeholder="e.g. Red Mustang"></div>
      <div class="field"><label for="hColor">Colour</label><input id="hColor" name="color" type="color" value="#C0392B" style="padding:4px;min-height:48px"></div>
      <button class="btn btn-brand" type="submit"><?= ic('check') ?>Add</button>
    </form>
    <p class="small muted" style="margin:0">Assign students to houses in Student Mgmt → House Assign, where you can also share them out equally.</p>
  </section>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('home') ?></span><h2>Houses<small><?= count($houses) ?> houses · numbers show students</small></h2></div>
    <?php if (! $houses): ?><div class="empty">No houses yet.</div><?php endif ?>
    <div class="mlist">
      <?php foreach ($houses as $h): ?>
        <div class="mrow">
          <span style="width:22px;height:22px;border-radius:7px;background:<?= esc($h['color'], 'attr') ?>;flex:0 0 auto"></span>
          <b><?= esc($h['name']) ?></b><span class="small muted"><?= (int) $h['students'] ?> students</span>
          <button type="button" class="act" data-house='<?= esc(json_encode(['id' => (int) $h['id'], 'name' => $h['name'], 'color' => $h['color']]), 'attr') ?>' title="Edit" aria-label="Edit <?= esc($h['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
          <form method="post" action="<?= esc($url . '/house/' . $h['id'] . '/delete', 'attr') ?>" data-confirm="<?= (int) $h['students'] ? (int) $h['students'] . ' students will have no house.' : 'No student is in this house.' ?>" data-confirm-title="Remove <?= esc($h['name'], 'attr') ?>?" data-danger data-confirm-text="Remove" style="display:contents">
            <?= csrf_field() ?><button class="act" type="submit" title="Remove" aria-label="Remove <?= esc($h['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form>
        </div>
      <?php endforeach ?>
    </div>
  </section>
</div>
<form method="post" id="renameForm" hidden><?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="name"><input type="hidden" name="type"><input type="hidden" name="caste_id"></form>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<div class="modal" id="houseModal" role="dialog" aria-modal="true" aria-labelledby="houseT">
  <form class="sheet" method="post" action="<?= esc($url . '/house', 'attr') ?>" style="max-width:400px">
    <?= csrf_field() ?><input type="hidden" name="id" id="houseId">
    <div class="sheet-head"><h2 id="houseT">Edit house</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid" style="grid-template-columns:minmax(0,1fr) 70px">
      <div class="field"><label for="houseName">Name</label><input id="houseName" name="name" maxlength="40" required></div>
      <div class="field"><label for="houseColor">Colour</label><input id="houseColor" name="color" type="color" style="padding:4px;min-height:48px"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</div>
<div class="modal" id="subModal" role="dialog" aria-modal="true" aria-labelledby="subT">
  <form class="sheet" method="post" action="<?= esc($url . '/sub', 'attr') ?>" style="max-width:420px">
    <?= csrf_field() ?><input type="hidden" name="id" id="subId">
    <div class="sheet-head"><h2 id="subT">Rename sub-caste</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="field"><label for="subName">Sub-caste name</label><input id="subName" name="name" maxlength="40" required></div>
    <div class="field"><label for="subCaste">Belongs to</label><select id="subCaste" name="caste_id"><option value="">— Without a caste —</option><?php foreach ($castes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.getElementById(s); }, url = <?= json_encode($url) ?>;
  var tabs = <?= json_encode(array_keys($tabs)) ?>;
  function show() {
    var h = location.hash.slice(1), t = tabs.indexOf(h) > -1 ? h : 'castes';
    document.querySelectorAll('[data-panel]').forEach(function (p) { p.style.display = p.dataset.panel === t ? 'grid' : 'none'; });
    document.querySelectorAll('[data-tab]').forEach(function (a) { a.classList.toggle('on', a.dataset.tab === t); });
  }
  show(); window.addEventListener('hashchange', show);
  document.addEventListener('click', function (e) {
    var hb = e.target.closest('[data-house]');
    if (hb) { var h = JSON.parse(hb.dataset.house); $('houseId').value = h.id; $('houseName').value = h.name; $('houseColor').value = h.color; $('houseT').textContent = 'Edit ' + h.name; openModal('houseModal'); return; }
    var b = e.target.closest('[data-rename]'); if (!b) return;
    if (b.dataset.rename === 'sub') {
      $('subId').value = b.dataset.id; $('subName').value = b.dataset.name; $('subCaste').value = b.dataset.caste; $('subT').textContent = 'Rename ' + b.dataset.name; openModal('subModal'); return;
    }
    var f = $('renameForm');
    U.prompt({ title: 'Rename ' + b.dataset.name, text: 'Students who have it are updated too.', value: b.dataset.name, confirmText: 'Rename',
      validate: function (v) { v = v.trim(); if (!v) return 'Enter a name'; if (v.indexOf(',') > -1) return 'No commas please'; return ''; } })
      .then(function (v) {
        if (v === null || v === undefined || v === false || v.trim() === b.dataset.name) return;
        f.action = b.dataset.rename === 'caste' ? url + '/caste' : url + '/list';
        f.elements.id.value = b.dataset.id; f.elements.name.value = v.trim(); f.elements.type.value = b.dataset.type || ''; HTMLFormElement.prototype.submit.call(f);
      });
  });
  var q = $('cFind');
  if (q) q.addEventListener('input', function () {
    var s = q.value.trim().toLowerCase(), n = 0;
    document.querySelectorAll('#cGrid .ccard').forEach(function (c) { var ok = !s || c.dataset.q.indexOf(s) > -1; c.hidden = !ok; if (ok) n++; });
    $('cNone').hidden = n > 0;
  });
})();
</script>
<?= $this->endSection() ?>
