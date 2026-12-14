<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php $company = \App\Libraries\Company::get(); ?>
<title>Sign in · <?= esc($company['name']) ?> School ERP</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/login.css') ?>">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
</head>
<body>
<div class="auth">
  <section class="auth-art">
    <div class="pattern"></div><div class="orb"></div>
    <div class="brand" style="padding:0"><div class="brand-mark" style="<?= $company['logo_src'] ? 'background:#FFF;overflow:hidden' : 'background:linear-gradient(145deg,#F5A524,#D98700);color:#2A1B03' ?>"><?php if ($company['logo_src']): ?><img src="<?= esc($company['logo_src'], 'attr') ?>" alt="" style="width:100%;height:100%;object-fit:contain;padding:4px;box-sizing:border-box"><?php else: ?><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="M8 11l4-2 4 2-4 2z"/></svg><?php endif ?></div><div class="brand-name" style="color:#FFF"><?= esc($company['name']) ?><small style="color:var(--blue-ink)">SCHOOL ERP</small></div></div>
    <div><h1>One login for every school.</h1><p>Find your school, then sign in as an admin, parent or student.</p></div>
    <div class="auth-feats">
      <div><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>Search your school</div>
      <div><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Parents sign in with their mobile number</div>
      <div><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>Students sign in with their admission number</div>
      <div><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>Every school has its own login link</div>
    </div>
  </section>

  <section class="auth-form">
    <div class="auth-box">
      <h2>Sign in</h2>
      <p>Choose your school to continue</p>
      <?php if (! empty($error)): ?><div class="ewt-alert ewt-error" role="alert"><div class="ewt-alert-body"><?= esc($error) ?></div></div><?php endif ?>

      <div id="pickStep">
        <div class="field">
          <label for="schoolSearch" id="schoolLbl">Your school</label>
          <div class="combo">
            <div class="combo-input">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" style="color:var(--muted)"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
              <input id="schoolSearch" role="combobox" aria-expanded="false" aria-controls="schoolList" aria-autocomplete="list" aria-labelledby="schoolLbl" placeholder="Type school name, city or code…" autocomplete="off">
            </div>
            <ul class="combo-list" id="schoolList" role="listbox" aria-label="Schools" hidden></ul>
          </div>
        </div>
      </div>

      <div id="formStep" style="display:none;flex-direction:column;gap:16px">
        <div class="picked" id="picked"></div>
        <div class="role-tabs" role="tablist" aria-label="Sign in as" style="grid-template-columns:repeat(3,minmax(0,1fr))">
          <button type="button" role="tab" data-role="admin" data-field="Email" data-type="email" data-mode="email" data-ph="principal@school.edu.in">Admin</button>
          <button type="button" role="tab" data-role="parent" data-field="Mobile number" data-type="tel" data-mode="tel" data-ph="98765 43210">Parent</button>
          <button type="button" role="tab" data-role="student" data-field="Admission number" data-type="text" data-mode="text" data-ph="">Student</button>
        </div>
        <form id="loginForm" method="post" action="" style="display:flex;flex-direction:column;gap:14px">
          <?= csrf_field() ?>
          <input type="hidden" name="role" value="<?= esc($role, 'attr') ?>">
          <input type="hidden" name="school_slug" value="">
          <div class="field"><label for="uid" id="uidLabel">Email</label><input id="uid" name="username" required autocomplete="username" value="<?= esc($username ?? '') ?>"><span class="hint" id="uidHint"></span></div>
          <div class="field"><label for="pw">Password</label><input id="pw" name="password" type="password" required autocomplete="current-password" placeholder="Enter password"></div>
          <button class="btn btn-block" type="submit" id="goBtn" style="height:52px;color:#FFF">Sign in</button>
        </form>
        <div class="own-link" id="ownLink"></div>
      </div>

      <?= view('school/_helpline', ['company' => $company]) ?>
      <p style="margin:0;font-size:12.5px;color:var(--muted);text-align:center">Can’t find your school? Ask your school office for its login link.<br>Powered by <?= esc($company['name']) ?> · <a class="link" href="<?= site_url('login') ?>"><?= esc($company['name']) ?> team sign-in</a></p>
    </div>
  </section>
</div>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
(function () {
  var esc = EwtUI.escape, $ = function (s) { return document.querySelector(s); };
  var searchUrl = <?= json_encode(site_url('school-search')) ?>, picked0 = <?= json_encode($picked ?: null) ?>;
  var input = $('#schoolSearch'), list = $('#schoolList'), shown = [], active = -1, t, seq = 0;
  var hints = { admin: 'The email your school gave you.', parent: 'The mobile number you gave at admission. One login shows all your children.', student: 'Your admission number, as on your ID card.' };
  function logo(s) { return '<span class="logo-sm" style="background:' + (s.logo_url ? '#FFF' : esc(s.brand_color)) + '">' + (s.logo_url ? '<img src="' + esc(s.logo_url) + '" alt="">' : esc(s.code)) + '</span>'; }
  function hl(tx, q) { if (!q) return esc(tx); var i = tx.toLowerCase().indexOf(q); return i < 0 ? esc(tx) : esc(tx.slice(0, i)) + '<mark>' + esc(tx.slice(i, i + q.length)) + '</mark>' + esc(tx.slice(i + q.length)); }
  function open(on) { list.hidden = !on; input.setAttribute('aria-expanded', on); }
  function draw(q) {
    list.innerHTML = shown.length ? '<li class="grp" role="presentation">' + (q ? shown.length + (shown.length === 20 ? '+' : '') + ' match' + (shown.length === 1 ? '' : 'es') : 'Schools') + '</li>' +
      shown.map(function (s, i) { return '<li role="option" id="opt' + i + '" data-i="' + i + '" aria-selected="' + (i === active) + '">' + logo(s) + '<span class="t"><b>' + hl(s.name, q) + '</b><small>' + hl(s.city, q) + ' · ' + hl(s.code, q) + '</small></span></li>'; }).join('')
      : '<li class="combo-empty" role="presentation">' + (q ? 'No school matches “' + esc(input.value) + '”.' : 'Type to search') + '</li>';
    open(true);
  }
  function search() {
    var q = input.value.trim(), my = ++seq;
    fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (my !== seq) return; shown = d.schools || []; active = shown.length ? 0 : -1; draw(q.toLowerCase());
    }).catch(function () { list.innerHTML = '<li class="combo-empty">Could not search. Check your connection.</li>'; open(true); });
  }
  function move(d) { if (!shown.length) return; active = (active + d + shown.length) % shown.length; list.querySelectorAll('[role=option]').forEach(function (o) { var on = +o.dataset.i === active; o.setAttribute('aria-selected', on); if (on) { o.scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', o.id); } }); }
  function setRole(b) {
    document.querySelectorAll('[data-role]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on); });
    var f = $('#loginForm'); f.role.value = b.dataset.role; $('#uidLabel').textContent = b.dataset.field;
    $('#uid').type = b.dataset.type; $('#uid').inputMode = b.dataset.mode; $('#uid').placeholder = b.dataset.ph; $('#uidHint').textContent = hints[b.dataset.role];
  }
  document.querySelectorAll('[data-role]').forEach(function (b) { b.onclick = function () { setRole(b); $('#uid').value = ''; $('#uid').focus(); }; });
  function choose(s) {
    open(false);
    $('#pickStep').style.display = 'none'; $('#formStep').style.display = 'flex';
    $('#picked').innerHTML = logo(s) + '<span class="t"><b>' + esc(s.name) + '</b><small>' + esc(s.city) + ' · School code ' + esc(s.code) + '</small></span><button class="btn btn-ghost btn-sm" type="button" id="change">Change</button>';
    $('#change').onclick = function () { $('#formStep').style.display = 'none'; $('#pickStep').style.display = ''; input.value = ''; input.focus(); search(); };
    var f = $('#loginForm'); f.action = s.action; f.school_slug.value = s.slug;
    document.querySelector('[data-role="student"]').dataset.ph = s.code + '/' + new Date().getFullYear() + '/0001';
    $('#goBtn').textContent = 'Sign in to ' + s.name; $('#goBtn').style.background = s.brand_color; $('#goBtn').style.boxShadow = '0 10px 22px color-mix(in srgb,' + s.brand_color + ' 35%,transparent)';
    setRole(document.querySelector('[data-role="' + (f.role.value || 'admin') + '"]'));
    $('#ownLink').innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="flex:0 0 auto;color:var(--muted)"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg><span>Bookmark ' + esc(s.name) + '’s own login page: <a href="' + esc(s.login) + '">' + esc(s.login.replace(/^https?:\/\//, '')) + '</a></span>';
    try { localStorage.setItem('ewt-last-school', s.slug); } catch (e) {}
    setTimeout(function () { $('#uid').focus(); }, 50);
  }
  input.addEventListener('input', function () { clearTimeout(t); t = setTimeout(search, 200); });
  input.addEventListener('focus', search);
  input.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
    else if (e.key === 'Enter') { e.preventDefault(); if (shown[active]) choose(shown[active]); }
    else if (e.key === 'Escape') open(false);
  });
  list.addEventListener('mousedown', function (e) { var li = e.target.closest('[role=option]'); if (li) { e.preventDefault(); choose(shown[+li.dataset.i]); } });
  document.addEventListener('click', function (e) { if (!e.target.closest('.combo')) open(false); });
  // came back after a wrong password, or remembered school
  var slug = picked0; try { slug = slug || localStorage.getItem('ewt-last-school'); } catch (e) {}
  if (slug) fetch(searchUrl + '?slug=' + encodeURIComponent(slug)).then(function (r) { return r.json(); }).then(function (d) { if (d.schools && d.schools[0]) { choose(d.schools[0]); if (picked0) $('#pw').focus(); } });
})();
</script>
</body>
</html>
