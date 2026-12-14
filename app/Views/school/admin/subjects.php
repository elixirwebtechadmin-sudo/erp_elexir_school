<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$errors  = session('errors') ?? [];
$err     = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$url     = $base . '/subjects';
$tColor  = ['scholastic' => 'blue', 'co_scholastic' => 'purple', 'practical' => 'orange', 'other' => 'green'];
$tHint   = ['scholastic' => 'Marks & grades', 'co_scholastic' => 'Grades only', 'practical' => 'Lab / practical', 'other' => 'Anything else'];
$sesRow  = null;
foreach ($sessions as $s) { if ((int) $s['id'] === $ses) { $sesRow = $s; } }
$typeSeg = static function (string $name, string $value, string $idPrefix) use ($types, $tColor, $tHint) {
    $h = '<div class="type-seg" role="radiogroup" aria-label="Subject type">';
    foreach ($types as $k => $l) {
        $h .= '<label class="t-' . $tColor[$k] . '"><input type="radio" name="' . $name . '" value="' . $k . '" id="' . $idPrefix . $k . '"' . ($value === $k ? ' checked' : '') . ' required><span><b>' . $l . '</b><small>' . $tHint[$k] . '</small></span></label>';
    }

    return $h . '</div>';
};
$editing = old('id') ? (int) old('id') : 0;
?>
<style>
.sub-stats{grid-template-columns:repeat(5,minmax(0,1fr))}@media(max-width:1100px){.sub-stats{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:640px){.sub-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
.s-grid{display:grid;grid-template-columns:minmax(0,380px) minmax(0,1fr);gap:22px;align-items:start}@media(max-width:1100px){.s-grid{grid-template-columns:minmax(0,1fr)}}
.type-seg{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.type-seg label{position:relative;cursor:pointer}.type-seg input{position:absolute;opacity:0;pointer-events:none}
.type-seg span{display:flex;flex-direction:column;gap:1px;padding:10px 12px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface-2);transition:all .15s}
.type-seg b{font-size:13.5px}.type-seg small{font-size:11.5px;color:var(--muted)}
.type-seg input:checked+span{border-color:var(--tc);background:color-mix(in srgb,var(--tc) 12%,var(--surface));box-shadow:inset 0 0 0 1px var(--tc)}
.type-seg input:checked+span b{color:var(--tc)}
.type-seg input:focus-visible+span{outline:3px solid var(--gold);outline-offset:1px}
.t-blue{--tc:var(--c-blue)}.t-purple{--tc:var(--c-purple)}.t-orange{--tc:var(--c-orange)}.t-green{--tc:var(--c-green)}
.tbadge{display:inline-block;font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px;background:color-mix(in srgb,var(--tc) 13%,transparent);color:var(--tc);white-space:nowrap}
.short{display:inline-grid;place-items:center;min-width:44px;padding:4px 8px;border-radius:9px;font-weight:800;font-size:12px;background:color-mix(in srgb,var(--tc) 12%,transparent);color:var(--tc)}
.filters{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.fchip{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:6px 12px;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer;color:var(--muted)}
.fchip.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}
.fsearch{flex:1;min-width:160px;display:flex;align-items:center;gap:6px;border:1px solid var(--line);border-radius:12px;padding:0 10px;background:var(--surface)}
.fsearch input{border:0!important;background:transparent;min-height:38px;flex:1;min-width:0;outline:0}
/* assign */
.step{display:flex;flex-direction:column;gap:10px;padding:14px 0;border-top:1px dashed var(--line)}
.step:first-of-type{border-top:0;padding-top:0}
.step h3{margin:0;font-size:14px;display:flex;align-items:center;gap:8px}
.step h3 .n{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-size:12px;background:var(--ink);color:var(--surface)}
.pick{display:flex;gap:8px;flex-wrap:wrap}
.pick label{position:relative;cursor:pointer}.pick input{position:absolute;opacity:0;pointer-events:none}
.pick span{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface-2);font-weight:600;font-size:13px}
.pick input:checked+span{border-color:var(--c-green);background:color-mix(in srgb,var(--c-green) 12%,var(--surface));color:var(--c-green)}
.pick input:focus-visible+span{outline:3px solid var(--gold);outline-offset:1px}
.pick input:disabled+span{opacity:.5;cursor:not-allowed}
.pick small{font-weight:500;color:var(--muted)}
.allsec{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;background:var(--soft);font-size:13px}
.sgroups{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr));gap:12px}
.sgroup{border:1px solid var(--line);border-radius:14px;padding:12px;background:var(--surface-2)}
.sgroup header{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px}
.sgroup header button{border:0;background:none;font:inherit;font-size:12px;font-weight:600;color:var(--tc);cursor:pointer;padding:4px}
.sgroup ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:4px}
.sgroup li label{display:flex;align-items:center;gap:10px;padding:6px 8px;border-radius:10px;cursor:pointer;font-size:13.5px}
.sgroup li label:hover{background:var(--surface)}
.sgroup input[type=checkbox]{width:18px;height:18px;min-height:0;accent-color:var(--tc)}
.save-bar{position:sticky;bottom:12px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:12px 14px;border-radius:16px;background:var(--surface);box-shadow:var(--shadow-lg);border:1px solid var(--line);margin-top:6px}
.ov td{vertical-align:top}
.ov .chips{display:flex;flex-wrap:wrap;gap:4px}
.diffnote{display:none}
#subTable .row-actions{flex-wrap:nowrap;justify-content:flex-end}#subTable td{white-space:nowrap}#subTable td:nth-child(3){white-space:normal}
</style>

<section class="page-head">
  <div><h1>Subjects</h1><p><?= esc($school['short_name'] ?: $school['name']) ?> · add the subjects you teach, then choose which classes and sections study them in each session.</p></div>
</section>

<section class="stats sub-stats" aria-label="Summary">
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('book') ?></div></div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total subjects</div></article>
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('cap') ?></div></div><div class="stat-value"><?= $stats['scholastic'] ?></div><div class="stat-label">Scholastic</div></article>
  <article class="stat purple"><div class="stat-top"><div class="stat-icon"><?= ic('magic') ?></div></div><div class="stat-value"><?= $stats['co_scholastic'] ?></div><div class="stat-label">Co-scholastic</div></article>
  <article class="stat orange"><div class="stat-top"><div class="stat-icon"><?= ic('gear') ?></div></div><div class="stat-value"><?= $stats['practical'] ?></div><div class="stat-label">Practical</div></article>
  <article class="stat green"><div class="stat-top"><div class="stat-icon"><?= ic('form') ?></div></div><div class="stat-value"><?= $stats['other'] ?></div><div class="stat-label">Other</div></article>
</section>

<nav class="tabs" aria-label="Subjects">
  <a href="#subjects" data-tab="subjects"><?= ic('book', 'width:16px;height:16px') ?>Add / view subjects</a>
  <a href="#assign" data-tab="assign"><?= ic('cap', 'width:16px;height:16px') ?>Assign to classes</a>
</nav>

<!-- ============ SUBJECTS ============ -->
<div data-panel="subjects" class="s-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2>Add subject<small>Short name shows on timetables and report cards</small></h2></div>
    <form method="post" action="<?= esc($url, 'attr') ?>" style="display:flex;flex-direction:column;gap:14px">
      <?= csrf_field() ?>
      <div class="form-grid" style="grid-template-columns:minmax(0,1fr) minmax(0,2fr)">
        <div class="field"><label for="aShort">Short name</label><input id="aShort" name="short_name" maxlength="15" required placeholder="e.g. Math" value="<?= $editing ? '' : esc(old('short_name') ?? '') ?>"><?= $editing ? '' : $err('short_name') ?></div>
        <div class="field"><label for="aName">Subject name</label><input id="aName" name="name" maxlength="60" required placeholder="e.g. Mathematics" value="<?= $editing ? '' : esc(old('name') ?? '') ?>"><?= $editing ? '' : $err('name') ?></div>
      </div>
      <div class="field"><label>Subject type</label><?= $typeSeg('type', $editing ? 'scholastic' : (old('type') ?: 'scholastic'), 'aT') ?><?= $editing ? '' : $err('type') ?></div>
      <button class="btn btn-brand" type="submit"><?= ic('check') ?>Save subject</button>
    </form>
    <?php if ($readyMissing): ?>
      <form method="post" action="<?= esc($url . '/ready', 'attr') ?>" style="display:flex;flex-direction:column;gap:8px;border-top:1px dashed var(--line);padding-top:14px"
        data-confirm="Adds <?= $readyMissing ?> common subjects you don’t have yet (English, Hindi, Mathematics, Science, Computer Lab, Games…). You can edit or delete any of them." data-confirm-title="Add the ready list?">
        <?= csrf_field() ?>
        <b style="font-size:13.5px">Quick start</b>
        <span class="small muted">Add common Indian school subjects with short names and types in one click.</span>
        <button class="btn btn-ghost" type="submit"><?= ic('magic') ?>Add <?= $readyMissing ?> common subjects</button>
      </form>
    <?php endif ?>
  </section>

  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('book') ?></span><h2>Subject list<small><span id="shown"><?= count($subjects) ?></span> of <?= count($subjects) ?> · “Sections” counts <?= esc($sesRow['label'] ?? 'this session') ?></small></h2></div>
    <?php if (! $subjects): ?><div class="empty">No subjects yet. Add one on the left, or use <b>Quick start</b>.</div><?php else: ?>
    <div class="filters">
      <label class="fsearch"><?= ic('search', 'width:15px;height:15px') ?><input type="search" id="fq" placeholder="Search subjects…" aria-label="Search subjects"></label>
      <button type="button" class="fchip on" data-ft="">All</button>
      <?php foreach ($types as $k => $l): ?><button type="button" class="fchip" data-ft="<?= $k ?>"><?= $l ?></button><?php endforeach ?>
    </div>
    <div class="table-wrap"><table class="simple-table" id="subTable" style="min-width:560px"><thead><tr><th>#</th><th>Short name</th><th>Subject name</th><th>Type</th><th>Sections</th><th style="text-align:right">Actions</th></tr></thead><tbody>
      <?php foreach ($subjects as $i => $s): $c = $tColor[$s['type']]; ?>
        <tr data-type="<?= $s['type'] ?>" data-q="<?= esc(mb_strtolower($s['short_name'] . ' ' . $s['name']), 'attr') ?>">
          <td class="muted" data-n><?= $i + 1 ?></td>
          <td><span class="short t-<?= $c ?>"><?= esc($s['short_name'] ?: '—') ?></span></td>
          <td><b><?= esc($s['name']) ?></b></td>
          <td><span class="tbadge t-<?= $c ?>"><?= $types[$s['type']] ?></span></td>
          <td class="<?= $s['sections_in'] ? '' : 'muted' ?>"><?= (int) $s['sections_in'] ?: 'Not assigned' ?></td>
          <td><div class="row-actions">
            <button type="button" class="act" data-edit='<?= esc(json_encode(['id' => (int) $s['id'], 'short_name' => $s['short_name'], 'name' => $s['name'], 'type' => $s['type']]), 'attr') ?>' title="Edit" aria-label="Edit <?= esc($s['name'], 'attr') ?>"><?= ic('edit', 'width:16px;height:16px') ?></button>
            <?php if ($s['marks']): ?>
              <span class="act" title="Has exam marks, can’t be deleted" style="opacity:.35;cursor:not-allowed" aria-label="Has exam marks"><?= ic('trash', 'width:16px;height:16px') ?></span>
            <?php else: ?>
              <form class="inline-form" method="post" action="<?= esc($url . '/' . $s['id'] . '/delete', 'attr') ?>" data-confirm="It will also be removed from every class and section." data-confirm-title="Delete <?= esc($s['name'], 'attr') ?>?" data-danger data-confirm-text="Delete"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($s['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:16px;height:16px') ?></button></form>
            <?php endif ?>
          </div></td>
        </tr>
      <?php endforeach ?>
    </tbody></table></div>
    <div class="empty" id="noMatch" hidden>No subjects match.</div>
    <?php endif ?>
  </section>
</div>

<!-- ============ ASSIGN ============ -->
<div data-panel="assign" style="display:flex;flex-direction:column;gap:20px">
  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>Assign subjects<small>Pick a class, its sections and the subjects they study</small></h2>
      <form method="get" class="right" style="display:flex;gap:8px;align-items:center" onchange="location.href='?ses='+this.ses.value+'#assign'"><div class="field" style="min-width:190px"><select name="ses" aria-label="Session">
        <?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $ses ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (working in)' : ($s['is_active'] ? '' : ' (off)') ?></option><?php endforeach ?>
      </select></div></form></div>

    <?php if (! $sessions): ?><div class="empty">Switch a session on in Academic Session first.</div>
    <?php elseif (! $subjects): ?><div class="empty">Add subjects in the first tab first.</div>
    <?php elseif (! $classes): ?><div class="empty">No classes are running in <?= esc($sesRow['label'] ?? '') ?>. Switch them on in Classes &amp; Sections.</div>
    <?php else: ?>
    <form method="post" action="<?= esc($url . '/assign', 'attr') ?>" id="assignForm">
      <?= csrf_field() ?><input type="hidden" name="session_id" value="<?= $ses ?>">
      <div class="step">
        <h3><span class="n">1</span>Class</h3>
        <div class="pick" id="classPick">
          <?php foreach ($classes as $c): ?><label><input type="radio" name="class_id" value="<?= $c['id'] ?>" required><span>Class <?= esc($c['name']) ?> <small><?= count($c['sections']) ?> sec</small></span></label><?php endforeach ?>
        </div>
      </div>
      <div class="step" id="secStep" hidden>
        <h3><span class="n">2</span>Sections</h3>
        <label class="allsec"><input type="checkbox" id="allSec" checked style="width:18px;height:18px;min-height:0;accent-color:var(--c-green)"><span><b>Apply to all sections</b> of this class</span></label>
        <div class="pick" id="secPick"></div>
        <div class="note orange diffnote" id="diffNote"><span>The ticked sections don’t all have the same subjects now. Saving gives every ticked section the subjects below.</span></div>
      </div>
      <div class="step" id="subStep" hidden>
        <h3><span class="n">3</span>Subjects <small class="muted" style="font-weight:500" id="subCount"></small></h3>
        <div class="sgroups">
          <?php foreach ($types as $k => $l): $list = array_filter($subjects, static fn ($s) => $s['type'] === $k); if (! $list) { continue; } ?>
            <div class="sgroup t-<?= $tColor[$k] ?>" data-group="<?= $k ?>">
              <header><span class="tbadge t-<?= $tColor[$k] ?>"><?= $l ?> · <?= count($list) ?></span><button type="button" data-all>Select all</button></header>
              <ul>
                <?php foreach ($list as $s): ?>
                  <li><label><input type="checkbox" name="subjects[]" value="<?= $s['id'] ?>"><span class="short t-<?= $tColor[$k] ?>"><?= esc($s['short_name'] ?: '—') ?></span><?= esc($s['name']) ?></label></li>
                <?php endforeach ?>
              </ul>
            </div>
          <?php endforeach ?>
        </div>
        <div class="save-bar">
          <span id="saveSummary" style="flex:1;min-width:200px;font-size:13.5px"></span>
          <button type="button" class="btn btn-ghost btn-sm" id="clearSubs">Clear</button>
          <button class="btn btn-brand" type="submit"><?= ic('check') ?>Save subjects</button>
        </div>
      </div>
    </form>
    <?php endif ?>
  </section>

  <?php if ($classes && $subjects): ?>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Subjects by class · <?= esc($sesRow['label'] ?? '') ?><small>What each section studies in this session</small></h2>
      <?php $others = array_filter($sessions, static fn ($s) => (int) $s['id'] !== $ses); if ($others): ?>
        <form method="post" action="<?= esc($url . '/copy', 'attr') ?>" class="right" style="display:flex;gap:6px;align-items:center" data-confirm="Every section in <?= esc($sesRow['label'] ?? '', 'attr') ?> will get the subjects it had in the session you pick. Subjects set here now are replaced." data-confirm-title="Copy subjects?" data-danger data-confirm-text="Copy">
          <?= csrf_field() ?><input type="hidden" name="session_id" value="<?= $ses ?>">
          <select name="from" aria-label="Copy from session" style="min-height:36px;border-radius:10px;padding:0 8px;border:1px solid var(--line);background:var(--surface)"><?php foreach ($others as $s): ?><option value="<?= $s['id'] ?>">Copy from <?= esc($s['label']) ?></option><?php endforeach ?></select>
          <button class="btn btn-ghost btn-sm" type="submit"><?= ic('copy', 'width:14px;height:14px') ?>Copy</button>
        </form>
      <?php endif ?>
    </div>
    <?php $byId = array_column($subjects, null, 'id'); ?>
    <div class="table-wrap"><table class="simple-table ov" style="min-width:720px"><thead><tr><th>Class</th><th>Section</th><?php foreach ($types as $l): ?><th><?= $l ?></th><?php endforeach ?><th style="text-align:right">Edit</th></tr></thead><tbody>
      <?php foreach ($classes as $c): foreach ($c['sections'] as $j => $sec): $mine = $assigned[$sec['id']] ?? []; ?>
        <tr>
          <td><?= $j === 0 ? '<b>Class ' . esc($c['name']) . '</b>' : '' ?></td>
          <td><span class="short t-green"><?= esc($sec['name']) ?></span></td>
          <?php foreach ($types as $k => $l): $got = array_filter($mine, static fn ($id) => isset($byId[$id]) && $byId[$id]['type'] === $k); ?>
            <td><div class="chips"><?php foreach ($got as $id): ?><span class="tbadge t-<?= $tColor[$k] ?>" title="<?= esc($byId[$id]['name'], 'attr') ?>"><?= esc($byId[$id]['short_name'] ?: $byId[$id]['name']) ?></span><?php endforeach ?><?= $got ? '' : '<span class="muted small">—</span>' ?></div></td>
          <?php endforeach ?>
          <td><div class="row-actions"><button type="button" class="act" data-jump="<?= $c['id'] ?>" data-sec="<?= $sec['id'] ?>" title="Edit" aria-label="Edit subjects of <?= esc($c['name'] . '-' . $sec['name'], 'attr') ?>"><?= ic('edit', 'width:16px;height:16px') ?></button></div></td>
        </tr>
      <?php endforeach; endforeach ?>
    </tbody></table></div>
  </section>
  <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<div class="modal" id="editModal" role="dialog" aria-modal="true" aria-labelledby="emTitle">
  <form class="sheet" method="post" action="<?= esc($url, 'attr') ?>" style="max-width:480px">
    <?= csrf_field() ?><input type="hidden" name="id" id="eId" value="<?= $editing ?: '' ?>">
    <div class="sheet-head"><h2 id="emTitle">Edit subject</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid" style="grid-template-columns:minmax(0,1fr) minmax(0,2fr)">
      <div class="field"><label for="eShort">Short name</label><input id="eShort" name="short_name" maxlength="15" required value="<?= $editing ? esc(old('short_name') ?? '') : '' ?>"><?= $editing ? $err('short_name') : '' ?></div>
      <div class="field"><label for="eName">Subject name</label><input id="eName" name="name" maxlength="60" required value="<?= $editing ? esc(old('name') ?? '') : '' ?>"><?= $editing ? $err('name') : '' ?></div>
    </div>
    <div class="field"><label>Subject type</label><?= $typeSeg('type', $editing ? (old('type') ?: 'scholastic') : 'scholastic', 'eT') ?></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var $ = function (s) { return document.getElementById(s); };
  var CLASSES = <?= json_encode($classes) ?>, ASSIGNED = <?= json_encode((object) $assigned) ?>;

  // tabs
  function show() {
    var t = location.hash === '#assign' ? 'assign' : 'subjects';
    document.querySelectorAll('[data-panel]').forEach(function (p) { p.style.display = p.dataset.panel === t ? (t === 'subjects' ? 'grid' : 'flex') : 'none'; });
    document.querySelectorAll('[data-tab]').forEach(function (a) { a.classList.toggle('on', a.dataset.tab === t); a.setAttribute('aria-current', a.dataset.tab === t ? 'page' : 'false'); });
  }
  show(); window.addEventListener('hashchange', show);

  // edit subject
  document.querySelectorAll('[data-edit]').forEach(function (b) {
    b.onclick = function () {
      var s = JSON.parse(b.dataset.edit);
      $('emTitle').textContent = 'Edit ' + s.name; $('eId').value = s.id; $('eShort').value = s.short_name || ''; $('eName').value = s.name;
      var r = $('eT' + s.type); if (r) r.checked = true;
      document.querySelectorAll('#editModal .err').forEach(function (e) { e.remove(); });
      openModal('editModal');
    };
  });
  <?php if ($editing): ?>openModal('editModal');<?php endif ?>

  // list filter
  var fq = $('fq'), ft = '';
  function filter() {
    var q = (fq ? fq.value : '').trim().toLowerCase(), n = 0;
    document.querySelectorAll('#subTable tbody tr').forEach(function (tr) {
      var ok = (!ft || tr.dataset.type === ft) && (!q || tr.dataset.q.indexOf(q) > -1);
      tr.hidden = !ok; if (ok) tr.querySelector('[data-n]').textContent = ++n;
    });
    if ($('shown')) $('shown').textContent = n;
    if ($('noMatch')) $('noMatch').hidden = n > 0;
  }
  if (fq) fq.addEventListener('input', filter);
  document.querySelectorAll('[data-ft]').forEach(function (b) {
    b.onclick = function () { ft = b.dataset.ft; document.querySelectorAll('[data-ft]').forEach(function (x) { x.classList.toggle('on', x === b); }); filter(); };
  });

  // assign
  var form = $('assignForm'); if (!form) return;
  var cls = null;
  function subBoxes() { return form.querySelectorAll('input[name="subjects[]"]'); }
  function secBoxes() { return form.querySelectorAll('input[name="sections[]"]'); }
  function ticked() { return Array.prototype.filter.call(secBoxes(), function (i) { return i.checked; }).map(function (i) { return i.value; }); }
  function setSubjects(ids) { subBoxes().forEach(function (i) { i.checked = ids.indexOf(+i.value) > -1; }); summary(); }
  function same(a, b) { a = (a || []).slice().sort(); b = (b || []).slice().sort(); return a.length === b.length && a.every(function (x, i) { return x === b[i]; }); }
  function loadFromSections() {
    var t = ticked();
    if (!t.length) { setSubjects([]); $('diffNote').style.display = 'none'; return; }
    var first = ASSIGNED[t[0]] || [];
    var differ = t.some(function (id) { return !same(ASSIGNED[id] || [], first); });
    $('diffNote').style.display = differ ? 'flex' : 'none';
    setSubjects(first);
  }
  function summary() {
    var n = Array.prototype.filter.call(subBoxes(), function (i) { return i.checked; }).length;
    var names = Array.prototype.filter.call(secBoxes(), function (i) { return i.checked; }).map(function (i) { return i.dataset.name; });
    $('subCount').textContent = n + ' selected';
    $('saveSummary').innerHTML = cls ? '<b>' + n + ' subject' + (n === 1 ? '' : 's') + '</b> for Class ' + esc(cls.name) + (names.length ? ' · ' + (names.length === cls.sections.length && names.length > 1 ? 'all sections (' + names.join(', ') + ')' : 'section ' + names.join(', ')) : ' · <span style="color:var(--c-red)">tick a section</span>') : '';
    form.querySelectorAll('.sgroup').forEach(function (g) {
      var boxes = g.querySelectorAll('input[type=checkbox]'), all = Array.prototype.every.call(boxes, function (i) { return i.checked; });
      g.querySelector('[data-all]').textContent = all ? 'Clear' : 'Select all';
    });
  }
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function pickClass(id, onlySection) {
    cls = CLASSES.filter(function (c) { return String(c.id) === String(id); })[0]; if (!cls) return;
    var r = form.querySelector('input[name=class_id][value="' + cls.id + '"]'); if (r) r.checked = true;
    var only = onlySection ? String(onlySection) : null;
    $('allSec').checked = !only;
    $('secPick').innerHTML = cls.sections.map(function (s) {
      var n = (ASSIGNED[s.id] || []).length, on = !only || String(s.id) === only;
      return '<label><input type="checkbox" name="sections[]" value="' + s.id + '" data-name="' + esc(s.name) + '"' + (on ? ' checked' : '') + '><span>Section ' + esc(s.name) + ' <small>' + (n ? n + ' subjects' : 'none yet') + '</small></span></label>';
    }).join('');
    $('secStep').hidden = false; $('subStep').hidden = false;
    loadFromSections();
  }
  form.querySelectorAll('input[name=class_id]').forEach(function (r) { r.addEventListener('change', function () { pickClass(r.value); }); });
  $('allSec').addEventListener('change', function () { secBoxes().forEach(function (i) { i.checked = $('allSec').checked; }); loadFromSections(); });
  $('secPick').addEventListener('change', function () {
    var t = ticked(); $('allSec').checked = t.length === secBoxes().length; loadFromSections();
  });
  form.addEventListener('change', function (e) { if (e.target.name === 'subjects[]') summary(); });
  form.querySelectorAll('[data-all]').forEach(function (b) {
    b.onclick = function () {
      var boxes = b.closest('.sgroup').querySelectorAll('input[type=checkbox]'), all = Array.prototype.every.call(boxes, function (i) { return i.checked; });
      boxes.forEach(function (i) { i.checked = !all; }); summary();
    };
  });
  $('clearSubs').onclick = function () { setSubjects([]); };
  var sure = false;
  form.addEventListener('submit', function (e) {
    if (!ticked().length) { e.preventDefault(); EwtUI.notify.error('Tick at least one section.'); return; }
    var n = Array.prototype.filter.call(subBoxes(), function (i) { return i.checked; }).length;
    if (!n && !sure) {
      e.preventDefault();
      EwtUI.confirm({ title: 'Remove all subjects?', text: 'The ticked sections will have no subjects in this session.', danger: true, confirmText: 'Remove all' })
        .then(function (ok) { if (ok) { sure = true; form.requestSubmit ? form.requestSubmit() : form.submit(); } });
    }
  });
  document.querySelectorAll('[data-jump]').forEach(function (b) {
    b.onclick = function () { pickClass(b.dataset.jump, b.dataset.sec); form.scrollIntoView({ behavior: 'smooth', block: 'start' }); };
  });
  var pre = new URLSearchParams(location.search).get('class');
  if (pre) pickClass(pre); else if (CLASSES.length) pickClass(CLASSES[0].id);
})();
</script>
<?= $this->endSection() ?>
