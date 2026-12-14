<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$sm      = (int) $school['session_start_month'];
$endM    = $sm === 1 ? 12 : $sm - 1;
$cfg     = $base . '/config';
$curYear = (int) ($session['start_year'] ?? date('Y'));
$matrix  = null;
foreach ($sessions as $s) { if ((int) $s['id'] === $matrixId) { $matrix = $s; } }
?>
<section class="page-head">
  <div><h1>Configuration</h1><p><?= esc($school['name']) ?> · session runs <?= month_name($sm) ?> → <?= month_name($endM) ?>. Create classes once, then choose which sessions, classes and sections run each year.</p></div>
</section>
<nav class="tabs" aria-label="Configuration">
  <a href="#sessions" data-tab="sessions"><?= ic('cal', 'width:16px;height:16px') ?>Academic session</a>
  <a href="#classes" data-tab="classes"><?= ic('cap', 'width:16px;height:16px') ?>Classes &amp; sections</a>
</nav>

<!-- ============ SESSIONS ============ -->
<div data-panel="sessions" style="display:flex;flex-direction:column;gap:20px">
  <section class="how">
    <div><span class="n">1</span><span><b>Sessions come from Elexirweb</b>Sessions such as <?= $curYear + 1 ?>-<?= $curYear + 2 ?> are added by the platform. You don’t create them here.</span></div>
    <div><span class="n">2</span><span><b>Switch on the ones you use</b>Switching a session on copies last year’s classes and sections into it.</span></div>
    <div><span class="n">3</span><span><b>Pick the one you work in</b>New admissions, the dashboard and parent logins use it. Each school chooses its own.</span></div>
  </section>
  <section class="sessions">
    <?php foreach ($sessions as $s): $y = (int) $s['start_year']; $working = (int) $s['school_current'] === 1; $on = (int) $s['school_active'] === 1; ?>
      <article class="card <?= $working ? 'green' : ($on ? 'blue' : '') ?>" style="gap:12px">
        <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2><?= esc($s['label']) ?><small><?= month_name($sm, true) ?> <?= $y ?> – <?= month_name($endM, true) ?> <?= $sm === 1 ? $y : $y + 1 ?></small></h2>
          <span class="pill <?= $working ? 'green' : ($on ? 'blue' : 'red') ?>" style="margin-left:auto"><?= $working ? 'Working in' : ($on ? 'On' : 'Off') ?></span></div>
        <dl class="kv"><dt>Students</dt><dd><?= (int) $s['students'] ?></dd><dt>Classes running</dt><dd><?= (int) $s['classes_on'] ?> · <?= (int) $s['sections_on'] ?> sections</dd>
          <?php if ($on || $s['months']): ?><dt>Months set</dt><dd><?= (int) $s['months'] ?> of 12<?= $s['months'] && $s['due_day'] ? ' · fees due around the ' . (int) $s['due_day'] . date('S', mktime(0, 0, 0, 1, (int) $s['due_day'])) : '' ?></dd><?php endif ?>
          <?php if ($s['activated_on']): ?><dt>Switched on</dt><dd><?= d_fmt($s['activated_on']) ?></dd><?php endif ?></dl>
        <div class="row-actions" style="justify-content:flex-start">
          <?php if (! $on): ?>
            <form class="inline-form" method="post" action="<?= esc($cfg . '/sessions/' . $s['id'] . '/activate', 'attr') ?>" data-confirm="Classes and sections from your last session are copied into it. You can change them after." data-confirm-title="Switch on <?= esc($s['label'], 'attr') ?>?" data-confirm-text="Switch on"><?= csrf_field() ?><button class="btn btn-brand btn-sm" type="submit">Switch on</button></form>
          <?php else: ?>
            <?php if (! $working): ?>
              <form class="inline-form" method="post" action="<?= esc($cfg . '/sessions/' . $s['id'] . '/current', 'attr') ?>" data-confirm="New admissions, the dashboard and parent logins will use <?= esc($s['label'], 'attr') ?>." data-confirm-title="Work in <?= esc($s['label'], 'attr') ?>?"><?= csrf_field() ?><button class="btn btn-brand btn-sm" type="submit">Work in this session</button></form>
              <form class="inline-form" method="post" action="<?= esc($cfg . '/sessions/' . $s['id'] . '/deactivate', 'attr') ?>" data-confirm="Its records stay, but no new admissions can go into it." data-confirm-title="Switch off <?= esc($s['label'], 'attr') ?>?" data-danger data-confirm-text="Switch off"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Switch off</button></form>
            <?php endif ?>
            <a class="btn btn-ghost btn-sm" href="<?= esc($cfg . '/months/' . $s['id'], 'attr') ?>"><?= ic('cal', 'width:14px;height:14px') ?>Months</a>
            <a class="btn btn-ghost btn-sm" href="<?= esc($cfg . '?ses=' . $s['id'] . '#classes', 'attr') ?>">Classes</a>
          <?php endif ?>
        </div>
      </article>
    <?php endforeach ?>
  </section>
</div>

<!-- ============ CLASSES ============ -->
<div data-panel="classes" style="display:flex;flex-direction:column;gap:20px">
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>Classes &amp; sections<small>Created once for the school. The order decides where students go on promotion.</small></h2></div>
    <form method="post" action="<?= esc($cfg . '/classes', 'attr') ?>" class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));align-items:end">
      <?= csrf_field() ?>
      <div class="field"><label for="newClass">New class</label><input id="newClass" name="name" maxlength="20" required placeholder="e.g. Nursery, LKG, 11"></div>
      <div class="field"><label for="pos">Add it</label><select id="pos" name="position"><option value="end">After the last class</option><option value="start">Before the first class</option></select></div>
      <div class="field"><button class="btn btn-brand" type="submit"><?= ic('plus') ?>Add class</button></div>
    </form>
    <?php if (! $classes): ?><div class="empty">No classes yet. Add your first class above.</div><?php endif ?>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php foreach ($classes as $i => $c): ?>
        <div class="cls-row">
          <span style="display:flex;flex-direction:column">
            <button class="act" type="button" data-post="<?= esc($cfg . '/classes/' . $c['id'] . '/up', 'attr') ?>" aria-label="Move Class <?= esc($c['name'], 'attr') ?> up" <?= $i === 0 ? 'disabled' : '' ?>><?= ic('up', 'width:16px;height:16px') ?></button>
            <button class="act" type="button" data-post="<?= esc($cfg . '/classes/' . $c['id'] . '/down', 'attr') ?>" aria-label="Move Class <?= esc($c['name'], 'attr') ?> down" <?= $i === count($classes) - 1 ? 'disabled' : '' ?>><?= ic('down', 'width:16px;height:16px') ?></button>
          </span>
          <span class="name">Class <?= esc($c['name']) ?></span>
          <span class="chips">
            <?php foreach ($sections[$c['id']] ?? [] as $sec): ?>
              <span class="chip"><b><?= esc($sec['name']) ?></b>
                <button type="button" class="chip-btn" data-capacity="<?= esc($cfg . '/sections/' . $sec['id'] . '/capacity', 'attr') ?>" data-cap="<?= (int) $sec['capacity'] ?>" data-label="<?= esc($c['name'] . '-' . $sec['name'], 'attr') ?>" title="Change seats"><?= (int) $sec['capacity'] ?> seats</button>
                <?php if (! $sec['records']): ?><button type="button" class="chip-btn" data-post="<?= esc($cfg . '/sections/' . $sec['id'] . '/delete', 'attr') ?>" data-ask="Delete section <?= esc($c['name'] . '-' . $sec['name'], 'attr') ?>?" aria-label="Delete section <?= esc($sec['name'], 'attr') ?>">✕</button><?php endif ?>
              </span>
            <?php endforeach ?>
            <button type="button" class="btn btn-ghost btn-sm" data-post="<?= esc($cfg . '/classes/' . $c['id'] . '/section', 'attr') ?>"><?= ic('plus', 'width:14px;height:14px') ?>Section</button>
          </span>
          <span class="row-actions">
            <button type="button" class="btn btn-ghost btn-sm" data-rename="<?= esc($cfg . '/classes/' . $c['id'] . '/rename', 'attr') ?>" data-name="<?= esc($c['name'], 'attr') ?>">Rename</button>
            <?php if (! $c['records']): ?><button type="button" class="btn btn-ghost btn-sm" style="color:var(--c-red)" data-post="<?= esc($cfg . '/classes/' . $c['id'] . '/delete', 'attr') ?>" data-ask="Delete Class <?= esc($c['name'], 'attr') ?> and its sections?">Delete</button>
            <?php else: ?><span class="small muted" title="Has student records">In use</span><?php endif ?>
          </span>
        </div>
      <?php endforeach ?>
    </div>
  </section>

  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Running in a session<small>Choose which classes and sections run each year</small></h2>
      <form method="get" class="right" style="display:flex;gap:8px;align-items:center" onchange="this.submit()"><div class="field" style="min-width:170px"><select name="ses" aria-label="Session">
        <?php foreach ($setUp as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $matrixId ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['school_current'] ? ' (working in)' : ($s['school_active'] ? '' : ' (off)') ?></option><?php endforeach ?>
      </select></div><noscript><button class="btn btn-ghost btn-sm">Show</button></noscript></form></div>
    <?php if (! $setUp): ?><div class="empty">Switch a session on in the Academic session tab first.</div><?php else: ?>
      <?php if ($matrix && ! $matrix['school_active']): ?><div class="note orange"><span><?= esc($matrix['label']) ?> is switched off. You can still prepare it; no admissions go into it until it’s on.</span></div><?php endif ?>
      <?php $others = array_filter($setUp, static fn ($s) => (int) $s['id'] !== $matrixId); if ($others): ?>
        <form method="post" action="<?= esc($cfg . '/running', 'attr') ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center" data-confirm="Classes and sections in <?= esc($matrix['label'] ?? '', 'attr') ?> will match the session you pick." data-confirm-title="Copy the setup?">
          <?= csrf_field() ?><input type="hidden" name="type" value="copy"><input type="hidden" name="session_id" value="<?= $matrixId ?>">
          <span class="small">Copy from</span><select name="from" style="min-height:38px;border-radius:10px;padding:0 8px"><?php foreach ($others as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?></select>
          <button class="btn btn-ghost btn-sm" type="submit"><?= ic('copy', 'width:14px;height:14px') ?>Copy</button>
        </form>
      <?php endif ?>
      <div style="display:flex;flex-direction:column;gap:8px">
        <?php foreach ($classes as $c): $on = ! empty($classOn[$c['id']]); ?>
          <div class="cls-row" style="<?= $on ? '' : 'opacity:.65' ?>">
            <label class="switch" title="Class <?= esc($c['name'], 'attr') ?> runs in this session"><input type="checkbox" data-toggle="class" data-id="<?= $c['id'] ?>" <?= $on ? 'checked' : '' ?> aria-label="Class <?= esc($c['name'], 'attr') ?> runs in this session"><span></span></label>
            <span class="name">Class <?= esc($c['name']) ?></span>
            <span class="chips">
              <?php foreach ($sections[$c['id']] ?? [] as $sec): $sOn = $on && $sec['on_in_session']; ?>
                <button type="button" class="chip<?= $sOn ? '' : ' off' ?>" data-toggle="section" data-id="<?= $sec['id'] ?>" data-on="<?= $sOn ? 1 : 0 ?>" <?= $on ? '' : 'disabled' ?>
                  aria-pressed="<?= $sOn ? 'true' : 'false' ?>" title="<?= $sOn ? 'Open: click to close' : 'Closed: click to open' ?>"><b><?= esc($sec['name']) ?></b> <?= (int) $sec['in_session'] ?>/<?= (int) ($sec['session_capacity'] ?: $sec['capacity']) ?></button>
              <?php endforeach ?>
            </span>
          </div>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </section>
</div>
<form method="post" id="postForm" hidden><?= csrf_field() ?></form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, runUrl = <?= json_encode($cfg . '/running') ?>, ses = <?= (int) $matrixId ?>;
  function show() {
    var t = location.hash === '#classes' ? 'classes' : 'sessions';
    document.querySelectorAll('[data-panel]').forEach(function (p) { p.style.display = p.dataset.panel === t ? 'flex' : 'none'; });
    document.querySelectorAll('[data-tab]').forEach(function (a) { a.classList.toggle('on', a.dataset.tab === t); a.setAttribute('aria-current', a.dataset.tab === t ? 'page' : 'false'); });
  }
  show(); window.addEventListener('hashchange', show);
  function post(url, fields) {
    var f = document.getElementById('postForm'); f.action = url;
    f.querySelectorAll('.x').forEach(function (i) { i.remove(); });
    Object.keys(fields || {}).forEach(function (k) { var i = document.createElement('input'); i.type = 'hidden'; i.className = 'x'; i.name = k; i.value = fields[k]; f.appendChild(i); });
    f.submit();
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-post]');
    if (b) { if (b.dataset.ask) U.confirm({ title: b.dataset.ask, message: 'This can’t be undone.', danger: true, confirmText: 'Delete' }).then(function (ok) { if (ok) post(b.dataset.post); }); else post(b.dataset.post); return; }
    var r = e.target.closest('[data-rename]');
    if (r) { U.prompt({ title: 'Rename Class ' + r.dataset.name, value: r.dataset.name, confirmText: 'Rename', validate: function (v) { return v.trim() ? '' : 'Enter a name'; } }).then(function (v) { if (v) post(r.dataset.rename, { name: v }); }); return; }
    var c = e.target.closest('[data-capacity]');
    if (c) { U.prompt({ title: 'Seats in ' + c.dataset.label, value: c.dataset.cap, inputType: 'number', confirmText: 'Save', validate: function (v) { return +v >= 1 && +v <= 200 ? '' : 'Enter 1 to 200'; } }).then(function (v) { if (v) post(c.dataset.capacity, { capacity: v }); }); return; }
    var s = e.target.closest('button[data-toggle="section"]');
    if (s && !s.disabled) post(runUrl, { type: 'section', id: s.dataset.id, on: s.dataset.on === '1' ? 0 : 1, session_id: ses });
  });
  document.querySelectorAll('input[data-toggle="class"]').forEach(function (i) {
    i.addEventListener('change', function () { post(runUrl, { type: 'class', id: i.dataset.id, on: i.checked ? 1 : 0, session_id: ses }); });
  });
})();
</script>
<?= $this->endSection() ?>
