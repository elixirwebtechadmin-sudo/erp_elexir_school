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

  <?php
  // per-session totals for the summary boxes
  $tot = ['classes' => count($classes), 'classesOn' => 0, 'sections' => 0, 'sectionsOn' => 0, 'students' => 0, 'seats' => 0];
  foreach ($classes as $c) {
      $cOn = ! empty($classOn[$c['id']]);
      $tot['classesOn'] += $cOn ? 1 : 0;
      foreach ($sections[$c['id']] ?? [] as $sec) {
          $tot['sections']++;
          $tot['students'] += (int) $sec['in_session'];
          if ($cOn && $sec['on_in_session']) { $tot['sectionsOn']++; $tot['seats'] += (int) ($sec['session_capacity'] ?: $sec['capacity']); }
      }
  }
  ?>
  <section class="card green" id="runCard">
    <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Classes &amp; sections in a session<small>Switch each class and each section on or off for one session. Other sessions are not changed.</small></h2>
      <form method="get" class="right" style="display:flex;gap:8px;align-items:center" onchange="this.submit()"><div class="field" style="min-width:190px"><select name="ses" aria-label="Session">
        <?php foreach ($setUp as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $matrixId ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['school_current'] ? ' (working in)' : ($s['school_active'] ? '' : ' (off)') ?></option><?php endforeach ?>
      </select></div><noscript><button class="btn btn-ghost btn-sm">Show</button></noscript></form></div>
    <?php if (! $setUp): ?><div class="empty">Switch a session on in the Academic session tab first.</div><?php else: ?>
      <?php if ($matrix && ! $matrix['school_active']): ?><div class="note orange" style="margin-bottom:14px"><span><?= esc($matrix['label']) ?> is switched off. You can still prepare it; no admissions go into it until it’s on.</span></div><?php endif ?>

      <div class="run-stats">
        <div><b id="stClasses"><?= $tot['classesOn'] ?></b><span>of <?= $tot['classes'] ?> classes running</span></div>
        <div><b id="stSections"><?= $tot['sectionsOn'] ?></b><span>of <?= $tot['sections'] ?> sections open</span></div>
        <div><b><?= $tot['students'] ?></b><span>students in <?= esc($matrix['label'] ?? '') ?></span></div>
        <div><b id="stSeats"><?= $tot['seats'] ?></b><span>seats in open sections</span></div>
      </div>

      <div class="run-tools">
        <span class="small muted" style="margin-right:auto">Changes save straight away. A class or section with students in this session can’t be switched off.</span>
        <button type="button" class="btn btn-ghost btn-sm" data-bulk="all-classes" data-on="1"><?= ic('check', 'width:14px;height:14px') ?>Switch all on</button>
        <button type="button" class="btn btn-ghost btn-sm" data-bulk="all-classes" data-on="0">Switch all off</button>
        <?php $others = array_filter($setUp, static fn ($s) => (int) $s['id'] !== $matrixId); if ($others): ?>
          <form method="post" action="<?= esc($cfg . '/running', 'attr') ?>" style="display:flex;gap:6px;align-items:center" data-confirm="Classes and sections in <?= esc($matrix['label'] ?? '', 'attr') ?> will match the session you pick." data-confirm-title="Copy the setup?">
            <?= csrf_field() ?><input type="hidden" name="type" value="copy"><input type="hidden" name="session_id" value="<?= $matrixId ?>">
            <select name="from" aria-label="Copy from session" style="min-height:36px;border-radius:10px;padding:0 8px;border:1px solid var(--line);background:var(--surface)"><?php foreach ($others as $s): ?><option value="<?= $s['id'] ?>">Copy from <?= esc($s['label']) ?></option><?php endforeach ?></select>
            <button class="btn btn-ghost btn-sm" type="submit"><?= ic('copy', 'width:14px;height:14px') ?>Copy</button>
          </form>
        <?php endif ?>
      </div>

      <?php if (! $classes): ?><div class="empty">No classes yet. Add classes above first.</div><?php endif ?>
      <div class="run-grid">
        <?php foreach ($classes as $c): $on = ! empty($classOn[$c['id']]); $secs = $sections[$c['id']] ?? []; $cStu = array_sum(array_map(static fn ($x) => (int) $x['in_session'], $secs)); ?>
          <article class="run-class<?= $on ? '' : ' is-off' ?>" data-class="<?= $c['id'] ?>">
            <header>
              <label class="switch" title="Class <?= esc($c['name'], 'attr') ?> runs in this session"><input type="checkbox" data-toggle="class" data-id="<?= $c['id'] ?>" <?= $on ? 'checked' : '' ?> aria-label="Class <?= esc($c['name'], 'attr') ?> runs in this session"><span></span></label>
              <div style="flex:1;min-width:0"><b>Class <?= esc($c['name']) ?></b><small><span data-state><?= $on ? 'Running' : 'Not running' ?></span> · <?= $cStu ?> student<?= $cStu === 1 ? '' : 's' ?></small></div>
              <?php if (count($secs) > 1): ?>
                <span class="run-all" data-needs-class>
                  <button type="button" data-bulk="all-sections" data-id="<?= $c['id'] ?>" data-on="1" <?= $on ? '' : 'disabled' ?>>All on</button>
                  <button type="button" data-bulk="all-sections" data-id="<?= $c['id'] ?>" data-on="0" <?= $on ? '' : 'disabled' ?>>All off</button>
                </span>
              <?php endif ?>
            </header>
            <?php if (! $secs): ?><p class="small muted" style="margin:10px 0 0">No sections yet. Add one in the list above.</p><?php endif ?>
            <ul>
              <?php foreach ($secs as $sec): $sOn = $on && $sec['on_in_session']; $seats = (int) ($sec['session_capacity'] ?: $sec['capacity']); $n = (int) $sec['in_session']; ?>
                <li class="<?= $sOn ? '' : 'is-off' ?>" data-section="<?= $sec['id'] ?>" data-own="<?= (int) $sec['on_in_session'] ?>">
                  <span class="sec-badge"><?= esc($sec['name']) ?></span>
                  <div class="sec-fill">
                    <span><b>Section <?= esc($sec['name']) ?></b> <em data-sstate><?= $sOn ? 'Open' : 'Closed' ?></em></span>
                    <span class="bar"><i style="width:<?= $seats ? min(100, round($n * 100 / $seats)) : 0 ?>%"></i></span>
                    <button type="button" class="seat-btn" data-seats data-id="<?= $sec['id'] ?>" data-cap="<?= $seats ?>" data-n="<?= $n ?>" data-usual="<?= (int) $sec['capacity'] ?>" data-label="<?= esc($c['name'] . '-' . $sec['name'], 'attr') ?>" <?= $on ? '' : 'disabled' ?>
                      title="Change seats for this session"><?= $n ?> / <span data-cap-text><?= $seats ?></span> seats<?= $sec['session_capacity'] ? ' · this session' : '' ?></button>
                  </div>
                  <label class="switch sm"><input type="checkbox" data-toggle="section" data-id="<?= $sec['id'] ?>" <?= $sOn ? 'checked' : '' ?> <?= $on ? '' : 'disabled' ?> aria-label="Section <?= esc($c['name'] . '-' . $sec['name'], 'attr') ?> open in this session"><span></span></label>
                </li>
              <?php endforeach ?>
            </ul>
            <p class="run-hint small muted" <?= $on ? 'hidden' : '' ?>>Switch the class on to choose its sections.</p>
          </article>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </section>
  <style>
    .run-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}
    .run-stats div{background:var(--surface-2);border:1px solid var(--line);border-radius:14px;padding:12px 14px;display:flex;flex-direction:column}
    .run-stats b{font-size:22px;font-weight:800;color:var(--ink)}
    .run-stats span{font-size:12.5px;color:var(--muted)}
    .run-tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:14px}
    .run-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:12px}
    .run-class{border:1px solid var(--line);border-radius:16px;background:var(--surface-2);padding:14px;transition:opacity .2s,border-color .2s}
    .run-class:not(.is-off){border-color:color-mix(in srgb,var(--c-green) 45%,var(--line))}
    .run-class header{display:flex;align-items:center;gap:12px}
    .run-class header b{display:block;font-size:15.5px}
    .run-class header small{color:var(--muted);font-size:12.5px}
    .run-class.is-off header small [data-state]{color:var(--c-red)}
    .run-class:not(.is-off) header small [data-state]{color:var(--c-green);font-weight:600}
    .run-all{display:flex;border:1px solid var(--line);border-radius:10px;overflow:hidden}
    .run-all button{border:0;background:var(--surface);padding:6px 9px;font:inherit;font-size:12px;font-weight:600;cursor:pointer;color:var(--ink)}
    .run-all button+button{border-left:1px solid var(--line)}
    .run-all button:disabled{opacity:.45;cursor:not-allowed}
    .run-class ul{list-style:none;margin:12px 0 0;padding:0;display:flex;flex-direction:column;gap:8px}
    .run-class li{display:flex;align-items:center;gap:10px;background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:8px 10px;transition:opacity .2s}
    .run-class li.is-off,.run-class.is-off li{opacity:.55}
    .sec-badge{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;font-weight:800;background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green);flex:0 0 auto}
    li.is-off .sec-badge{background:var(--line);color:var(--muted)}
    .sec-fill{flex:1;min-width:0;display:flex;flex-direction:column;gap:4px}
    .sec-fill em{font-style:normal;font-size:11.5px;font-weight:600;color:var(--c-green)}
    li.is-off .sec-fill em{color:var(--muted)}
    .sec-fill .bar{height:5px;border-radius:9px;background:var(--line);overflow:hidden}
    .sec-fill .bar i{display:block;height:100%;background:var(--c-green);border-radius:9px}
    .seat-btn{align-self:flex-start;border:0;background:none;padding:0;font:inherit;font-size:12px;color:var(--muted);cursor:pointer;text-decoration:underline dotted}
    .seat-btn:disabled{cursor:default;text-decoration:none}
    .switch.sm{width:42px;height:24px}
    .switch.sm span::after{width:18px;height:18px}
    .switch.sm input:checked+span::after{transform:translateX(18px)}
    .switch input:disabled{cursor:not-allowed}
    .switch input:disabled+span{opacity:.5}
    .run-hint{margin:10px 0 0}
    @media (max-width:700px){.run-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
  </style>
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
    var bk = e.target.closest('[data-bulk]');
    if (bk && !bk.disabled) {
      var on = bk.dataset.on === '1', all = bk.dataset.bulk === 'all-classes';
      var name = all ? 'every class' : 'every section of this class';
      U.confirm({ title: (on ? 'Switch on ' : 'Switch off ') + name + '?', text: on ? 'They will run in this session.' : 'Ones with students in this session stay on.', danger: !on, confirmText: on ? 'Switch on' : 'Switch off' })
        .then(function (ok) { if (ok) post(runUrl, { type: bk.dataset.bulk, id: bk.dataset.id || 0, on: on ? 1 : 0, session_id: ses }); });
      return;
    }
    var st = e.target.closest('[data-seats]');
    if (st && !st.disabled) {
      U.prompt({ title: 'Seats in ' + st.dataset.label, text: 'For this session only. Leave empty to use the usual ' + st.dataset.usual + '.', value: st.dataset.cap, inputType: 'number', confirmText: 'Save',
        validate: function (v) { if (v.trim() === '') return ''; if (!(+v >= 1 && +v <= 200)) return 'Enter 1 to 200'; return +v < +st.dataset.n ? 'This section already has ' + st.dataset.n + ' students' : ''; } })
        .then(function (v) {
          if (v === null || v === undefined || v === false) return;
          send({ type: 'seats', id: st.dataset.id, capacity: String(v).trim() }).then(function (r) {
            if (!r) return;
            st.dataset.cap = r.seats; st.querySelector('[data-cap-text]').textContent = r.seats;
            var bar = st.parentNode.querySelector('.bar i'); bar.style.width = Math.min(100, Math.round(+st.dataset.n * 100 / r.seats)) + '%';
            totals();
          });
        });
    }
  });

  // ---- instant on/off for classes and sections ----
  var tok = document.querySelector('#postForm input[type=hidden]');
  function send(fields) {
    var fd = new FormData(); fd.append(tok.name, tok.value); fd.append('session_id', ses);
    Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
    return fetch(runUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.csrf) document.querySelectorAll('input[name="' + tok.name + '"]').forEach(function (i) { i.value = j.csrf; });
        if (j.error) { U.notify.error(j.error); return null; }
        U.notify.success(j.message); return j;
      })
      .catch(function () { U.notify.error('Could not save. Check your connection and try again.'); return null; });
  }
  function paintSection(li, on, classOn) {
    var open = on && classOn;
    li.classList.toggle('is-off', !open);
    li.querySelector('[data-sstate]').textContent = open ? 'Open' : 'Closed';
    var cb = li.querySelector('input[data-toggle="section"]'); cb.checked = open; cb.disabled = !classOn;
    li.querySelector('[data-seats]').disabled = !classOn;
  }
  function totals() {
    var cls = document.querySelectorAll('.run-class:not(.is-off)');
    var secs = document.querySelectorAll('.run-class:not(.is-off) li:not(.is-off)'), seats = 0;
    secs.forEach(function (li) { seats += +li.querySelector('[data-seats]').dataset.cap; });
    document.getElementById('stClasses').textContent = cls.length;
    document.getElementById('stSections').textContent = secs.length;
    document.getElementById('stSeats').textContent = seats;
  }
  document.querySelectorAll('input[data-toggle="class"]').forEach(function (i) {
    i.addEventListener('change', function () {
      var card = i.closest('.run-class'), on = i.checked; i.disabled = true;
      send({ type: 'class', id: i.dataset.id, on: on ? 1 : 0 }).then(function (r) {
        i.disabled = false;
        if (!r) { i.checked = !on; return; }
        card.classList.toggle('is-off', !on);
        card.querySelector('[data-state]').textContent = on ? 'Running' : 'Not running';
        card.querySelectorAll('[data-needs-class] button').forEach(function (b) { b.disabled = !on; });
        card.querySelector('.run-hint').hidden = on;
        card.querySelectorAll('li[data-section]').forEach(function (li) {
          var own = r.sections && r.sections[li.dataset.section] !== undefined ? r.sections[li.dataset.section] : +li.dataset.own;
          li.dataset.own = own; paintSection(li, !!+own, on);
        });
        totals();
      });
    });
  });
  document.querySelectorAll('input[data-toggle="section"]').forEach(function (i) {
    i.addEventListener('change', function () {
      var li = i.closest('li'), on = i.checked; i.disabled = true;
      send({ type: 'section', id: i.dataset.id, on: on ? 1 : 0 }).then(function (r) {
        i.disabled = false;
        if (!r) { i.checked = !on; return; }
        li.dataset.own = on ? 1 : 0; paintSection(li, on, true); totals();
      });
    });
  });
})();
</script>
<?= $this->endSection() ?>
