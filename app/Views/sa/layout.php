<?php
/**
 * Super admin layout. Pages: $this->extend('sa/layout') and fill sections
 * 'content' (required), 'modals' and 'scripts' (optional).
 * Expects: $title, $page (nav id), $me, $navCounts.
 */
$nav = [
    'Platform' => [
        ['overview', 'super-admin', 'home', 'Overview'],
        ['schools', 'super-admin/schools', 'building', 'Schools'],
        ['sessions', 'super-admin/sessions', 'cal', 'Sessions'],
        ['receipts', 'super-admin/receipts', 'receipt', 'Subscriptions & Receipts'],
        ['services', 'super-admin/services', 'rupee', 'Extra Services'],
        ['students', 'super-admin/students', 'cap', 'Students'],
        ['packages', 'super-admin/packages', 'layers', 'Packages & Billing'],
    ],
    'Sales' => [
        ['leads', 'super-admin/leads', 'target', 'Leads'],
    ],
    'Admin' => [
        ['modules', 'super-admin/modules', 'grid', 'Module types'],
        ['users', 'super-admin/users', 'key', 'Users & Roles'],
        ['activity', 'super-admin/activity', 'eye', 'Activity log'],
        ['settings', 'super-admin/settings', 'gear', 'Company settings'],
    ],
];
$icons = [
    'home'     => '<path d="M3 10l9-7 9 7v10a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/>',
    'building' => '<path d="M3 21h18M5 21V7l7-4 7 4v14"/><path d="M9 21v-5h6v5M9 10h.01M15 10h.01M9 13h.01M15 13h.01"/>',
    'cal'      => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14h3"/>',
    'receipt'  => '<path d="M4 2v20l3-2 3 2 2-2 2 2 3-2 3 2V2l-3 2-3-2-2 2-2-2-3 2z"/><path d="M8 9h8M8 13h6"/>',
    'target'   => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
    'key'      => '<circle cx="8" cy="15" r="4"/><path d="M10.8 12.2L20 3M17 6l3 3M15 8l2 2"/>',
    'layers'   => '<path d="M12 2l10 5-10 5L2 7z"/><path d="M2 17l10 5 10-5M2 12l10 5 10-5"/>',
    'chart'    => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
    'gear'     => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
    'menu'     => '<path d="M4 7h16M4 12h10M4 17h16"/>',
    'moon'     => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'shield'   => '<path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="M8 11l4-2 4 2-4 2z"/>',
    'plus'     => '<path d="M12 5v14M5 12h14"/>',
    'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    'cap'      => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
    'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'login'    => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
    'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'edit'     => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    'trash'    => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
    'check'    => '<path d="M20 6L9 17l-5-5"/>',
    'refresh'  => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
    'rupee'    => '<path d="M6 3h12M6 8h12M6 13l8.5 8M6 13h3a5 5 0 0 0 0-10"/>',
    'phone'    => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
    'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
    'print'    => '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
];
$page ??= '';
$counts = $navCounts ?? [];
$roleKey = $me['role_key'] ?? '';
$company = \App\Libraries\Company::get();
?><!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-name" content="<?= csrf_token() ?>">
<meta name="csrf-hash" content="<?= csrf_hash() ?>">
<title><?= esc($title ?? 'Super Admin') ?> · Super Admin · <?= esc($company['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/sa.css') ?>">
<style>
.linkbtn{border:0;background:none;padding:0;font:inherit;color:var(--blue);cursor:pointer;text-align:left;text-decoration:none}[data-theme="dark"] .linkbtn{color:#7FB0EE}
.inline-form{display:inline}.row-actions{display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap}
.kv{display:grid;grid-template-columns:auto 1fr;gap:6px 16px;font-size:13.5px}.kv dt{color:var(--muted)}.kv dd{margin:0;font-weight:600}
.grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}@media(max-width:900px){.grid-2{grid-template-columns:minmax(0,1fr)}}
.simple-table{width:100%;min-width:0;border-collapse:collapse;font-size:13.5px}.simple-table th,.simple-table td{padding:10px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}.simple-table th{font-size:12px;color:var(--muted);font-weight:600}
.table-wrap{overflow-x:auto}.form-grid>*{min-width:0}.field select,.field input{max-width:100%;min-width:0}.field .err{color:var(--c-red);font-size:12px}
</style>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
</head>
<body data-page="<?= esc($page, 'attr') ?>">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<?php foreach ($icons as $k => $p): ?><symbol id="sa-<?= $k ?>" viewBox="0 0 24 24"><?= $p ?></symbol><?php endforeach ?>
</defs></svg>
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Sidebar">
    <div class="brand"><div class="brand-mark"<?= $company['logo_src'] ? ' style="background:#FFF;overflow:hidden"' : '' ?>><?php if ($company['logo_src']): ?><img src="<?= esc($company['logo_src'], 'attr') ?>" alt="" style="width:100%;height:100%;object-fit:contain;padding:4px;box-sizing:border-box"><?php else: ?><?= ic('shield', 'width:24px;height:24px') ?><?php endif ?></div><div class="brand-name"><?= esc($company['name']) ?><small>ERP · SUPER ADMIN</small></div></div>
    <div class="child-switch"><div class="child-btn <?= role_color($roleKey) ?>" style="cursor:default">
      <span class="child-av"><?= esc(initials($me['name'] ?? '')) ?></span><span class="t"><b><?= esc($me['name'] ?? '') ?></b><small><?= esc($me['role_name'] ?? '') ?></small></span>
    </div></div>
    <nav class="nav" aria-label="Main navigation">
      <?php foreach ($nav as $group => $items):
          $items = array_filter($items, static fn ($n) => in_array($n[0], ['activity', 'settings'], true) ? is_super() : can($n[0], 'view'));
          if (! $items) continue; ?>
        <div class="nav-label"><?= $group ?></div>
        <?php foreach ($items as [$id, $url, $icon, $label]): ?>
          <a href="<?= site_url($url) ?>"<?= $id === $page ? ' class="active" aria-current="page"' : '' ?>><?= ic($icon) ?><?= $label ?>
            <?php if ($id === 'receipts' && ! empty($counts['receipts'])): ?><span class="count" title="Overdue receipts"><?= $counts['receipts'] ?></span><?php endif ?>
            <?php if ($id === 'services' && ! empty($counts['services'])): ?><span class="count" title="Overdue service bills"><?= $counts['services'] ?></span><?php endif ?>
            <?php if ($id === 'leads' && ! empty($counts['leads'])): ?><span class="count" style="background:var(--c-orange)" title="Follow-ups due"><?= $counts['leads'] ?></span><?php endif ?>
            <?php if ($id === 'schools' && ! empty($counts['schools'])): ?><span class="count" style="background:var(--c-blue)"><?= $counts['schools'] ?></span><?php endif ?>
          </a>
        <?php endforeach ?>
      <?php endforeach ?>
      <div class="nav-label">Account</div>
      <a href="<?= site_url('logout') ?>" id="logoutLink"><?= ic('logout') ?>Sign out</a>
    </nav>
  </aside>
  <div class="overlay" id="overlay"></div>
  <div class="main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" aria-label="Open menu" aria-controls="sidebar"><?= ic('menu', 'width:22px;height:22px;stroke-width:2.4') ?></button>
      <div class="crumb"><small><?= esc($me['role_name'] ?? '') ?></small><b><?= esc($title ?? '') ?></b></div>
      <div class="top-actions">
        <button class="icon-btn" id="themeBtn" aria-label="Toggle dark mode"><svg class="ico" aria-hidden="true"><use id="themeIco" href="#sa-moon"/></svg></button>
        <div class="profile"><div class="pic"><?= esc(initials($me['name'] ?? '')) ?></div><div class="profile-text"><b><?= esc($me['name'] ?? '') ?></b><small><?= esc($me['email'] ?? '') ?></small></div></div>
      </div>
    </header>
    <main class="content">
      <?= $this->renderSection('content') ?>
    </main>
  </div>
</div>
<nav class="bottom-nav" aria-label="Quick navigation">
  <a href="<?= site_url('super-admin') ?>"<?= $page === 'overview' ? ' class="on"' : '' ?>><?= ic('home') ?>Home</a>
  <?php if (can('schools')): ?><a href="<?= site_url('super-admin/schools') ?>"<?= $page === 'schools' ? ' class="on"' : '' ?>><?= ic('building') ?>Schools</a><?php else: ?><span></span><?php endif ?>
  <?php if (can('schools', 'create')): ?><a href="<?= site_url('super-admin/schools/new') ?>" class="fab" aria-label="Add school"><span><?= ic('plus', 'width:24px;height:24px;stroke-width:2.6') ?></span></a><?php elseif (can('leads', 'create')): ?><a href="<?= site_url('super-admin/leads?new=1') ?>" class="fab" aria-label="New lead"><span><?= ic('plus', 'width:24px;height:24px;stroke-width:2.6') ?></span></a><?php else: ?><span></span><?php endif ?>
  <?php if (can('leads')): ?><a href="<?= site_url('super-admin/leads') ?>"<?= $page === 'leads' ? ' class="on"' : '' ?>><?= ic('target') ?>Leads</a><?php else: ?><span></span><?php endif ?>
  <a href="#" id="moreBtn"><?= ic('menu') ?>More</a>
</nav>
<?= $this->renderSection('modals') ?>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
(function () {
  var body = document.body, root = document.documentElement, U = window.EwtUI;
  function setTheme(t) { root.dataset.theme = t; document.getElementById('themeIco').setAttribute('href', t === 'dark' ? '#sa-sun' : '#sa-moon'); try { localStorage.setItem('ewt-theme', t); } catch (e) {} }
  setTheme(root.dataset.theme || 'light');
  var mq = matchMedia('(max-width:1024px)');
  document.getElementById('menuBtn').onclick = function () { body.classList.toggle(mq.matches ? 'nav-open' : 'nav-collapsed'); };
  document.getElementById('moreBtn').onclick = function (e) { e.preventDefault(); body.classList.add('nav-open'); };
  document.getElementById('overlay').onclick = function () { body.classList.remove('nav-open'); };
  document.getElementById('themeBtn').onclick = function () { setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'); };

  /* modals: [data-open="id"] opens, [data-close] or backdrop closes */
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]');
    if (o) { e.preventDefault(); openModal(o.dataset.open); }
    if (e.target.closest('[data-close]') || (e.target.classList && e.target.classList.contains('modal'))) { var m = e.target.closest('.modal'); if (m) m.classList.remove('open'); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { body.classList.remove('nav-open'); document.querySelectorAll('.modal.open').forEach(function (m) { m.classList.remove('open'); }); } });
  window.openModal = function (id) { var m = document.getElementById(id); if (!m) return; m.classList.add('open'); var f = m.querySelector('input:not([type=hidden]),select,textarea'); if (f) setTimeout(function () { f.focus(); }, 60); };

  /* forms with data-confirm ask first */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.dataset.confirm || f.dataset.confirmed) return;
    e.preventDefault();
    U.confirm({ title: f.dataset.confirmTitle || 'Are you sure?', text: f.dataset.confirm, danger: f.hasAttribute('data-danger'), confirmText: f.dataset.confirmText || 'Yes, continue' })
      .then(function (ok) { if (ok) { f.dataset.confirmed = '1'; if (f.requestSubmit) f.requestSubmit(); else f.submit(); } });
  }, true);
  document.getElementById('logoutLink').addEventListener('click', function (e) {
    e.preventDefault(); var href = this.href;
    U.confirm({ title: 'Sign out?', text: 'You will need to sign in again to use the panel.', confirmText: 'Sign out' }).then(function (ok) { if (ok) location.href = href; });
  });

  /* flash messages */
  <?php foreach (['success', 'error', 'warning', 'info'] as $t): if (session()->getFlashdata($t)): ?>
  U.notify.<?= $t ?>(<?= json_encode(session()->getFlashdata($t)) ?>);
  <?php endif; endforeach ?>
  <?php if (session('errors')): ?>U.notify.error(<?= json_encode(implode(' ', (array) session('errors'))) ?>, { title: 'Please check the form', duration: 7000 });<?php endif ?>
})();
window.SAI = { ic: function (n, st) { return '<svg class="ico" aria-hidden="true"' + (st ? ' style="' + st + '"' : '') + '><use href="#sa-' + n + '"/></svg>'; }, esc: EwtUI.escape };
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
