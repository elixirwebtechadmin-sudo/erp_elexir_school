<?php
/** Parent / student panel layout (parent portal design). Expects $school, $me, $children, $child, $e, $base, $title, $page, $isParent */
$icons = [
    'home' => '<path d="M3 10l9-7 9 7v10a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'check' => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'chart' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
    'card' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
    'book' => '<path d="M4 19.5V5a2 2 0 0 1 2-2h14v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M8 7h8M8 11h6"/>',
    'mega' => '<path d="M3 11l18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
    'bus' => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v3M16 18v3"/><circle cx="8" cy="14.5" r=".6"/><circle cx="16" cy="14.5" r=".6"/>',
    'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'menu' => '<path d="M4 7h16M4 12h10M4 17h16"/>',
    'swap' => '<path d="M7 4L3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/>',
    'rupee' => '<path d="M6 3h12M6 8h12M6 3c6 0 6 10 0 10l8 8"/>',
    'cal' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8.1 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.8 2z"/>',
    'pin' => '<path d="M12 22s7-7 7-12a7 7 0 0 0-14 0c0 5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
    'report' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
    'download' => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
    'trophy' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
    'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'key' => '<circle cx="8" cy="15" r="4"/><path d="M10.8 12.2L20 3M17 6l3 3M15 8l2 2"/>',
    'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
];
$nav = [
    'Main'   => [['dashboard', '', 'home', 'Dashboard'], ['attendance', 'attendance', 'check', 'Attendance'], ['fees', 'fees', 'card', 'Fees & Payments'], ['activities', 'activities', 'trophy', 'Activities'],
        ['homework', 'messages/homework', 'book', 'Homework & Diary'], ['results', 'results', 'chart', 'Exams & Results'], ['timetable', 'timetable', 'clock', 'Timetable']],
    'School' => [['notices', 'messages/notices', 'mega', 'Circulars & Notices'], ['library', 'library', 'book', 'Library & E-Books'], ['transport', 'transport', 'bus', 'Transport'], ['profile', 'profile', 'user', 'Profile & Settings']],
];
$colors = ['blue', 'orange', 'green', 'purple', 'red'];
$page ??= '';
$color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';   // validated hex, safe in CSS
$link  = static fn (string $p) => rtrim($base . '/' . $p, '/');
$cls   = $e ? 'Class ' . $e['class_name'] . '-' . $e['section'] . ' · Roll ' . $e['roll_no'] : 'Not enrolled this session';
?><!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= esc($title ?? 'Dashboard') ?> · <?= esc($school['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/sa.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/school.css') ?>">
<style>:root{--school:<?= $color ?>}.p-hero{background:linear-gradient(135deg,color-mix(in srgb,var(--school) 80%,#000),var(--school))}</style>
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
<style>.nbadge{margin-left:auto;min-width:20px;height:20px;padding:0 6px;border-radius:99px;background:#B3261E;color:#fff;font-size:11px;font-weight:800;display:inline-grid;place-items:center}</style>
</head>
<body data-page="<?= esc($page, 'attr') ?>">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<?php foreach ($icons as $k => $p): ?><symbol id="sa-<?= $k ?>" viewBox="0 0 24 24"><?= $p ?></symbol><?php endforeach ?>
</defs></svg>
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Sidebar">
    <div class="brand">
      <div class="brand-mark school-mark"><?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php else: ?><?= esc($school['code']) ?><?php endif ?></div>
      <div class="brand-name"><?= esc($school['short_name'] ?: $school['name']) ?><small><?= $isParent ? 'PARENT PORTAL' : 'STUDENT PORTAL' ?></small></div>
    </div>
    <?php if ($child): ?>
    <div class="child-switch" id="childSwitch">
      <button class="child-btn <?= $colors[0] ?>" id="childBtn" type="button" aria-haspopup="true" aria-expanded="false" <?= count($children) > 1 ? '' : 'disabled style="cursor:default"' ?>>
        <span class="child-av"><?= esc(initials($child['name'])) ?></span><span class="t"><b><?= esc($child['name']) ?></b><small><?= esc($cls) ?></small></span><?= count($children) > 1 ? ic('swap', 'width:18px;height:18px') : '' ?>
      </button>
      <?php if (count($children) > 1): ?>
      <div class="child-menu" role="menu">
        <?php foreach ($children as $i => $c): ?>
          <a role="menuitem" class="<?= $colors[$i % 5] ?><?= (int) $c['id'] === (int) $child['id'] ? ' on' : '' ?>" href="<?= esc($base . '/child/' . $c['id'], 'attr') ?>" style="display:flex;gap:10px;align-items:center;padding:8px;border-radius:12px">
            <span class="child-av" style="width:36px;height:36px;border-radius:11px;font-size:12.5px"><?= esc(initials($c['name'])) ?></span><span><b><?= esc($c['name']) ?></b><small style="display:block"><?= $c['class_name'] ?? null ? 'Class ' . esc($c['class_name']) . '-' . esc($c['section']) : '' ?></small></span></a>
        <?php endforeach ?>
      </div>
      <?php endif ?>
    </div>
    <?php endif ?>
    <nav class="nav" aria-label="Main navigation">
      <?php foreach ($nav as $group => $items): ?>
        <div class="nav-label"><?= $group ?></div>
        <?php foreach ($items as [$id, $p, $icon, $label]): ?>
          <a href="<?= esc($link($p), 'attr') ?>"<?= $id === $page ? ' class="active" aria-current="page"' : '' ?>><?= ic($icon) ?><?= $label ?><?php if (! empty($unreadBox[$id])): ?><span class="nbadge" aria-label="<?= $unreadBox[$id] ?> unread"><?= $unreadBox[$id] > 99 ? '99+' : $unreadBox[$id] ?></span><?php endif ?></a>
        <?php endforeach ?>
      <?php endforeach ?>
      <div class="nav-label">Account</div>
      <a href="<?= site_url('s/' . $school['slug'] . '/logout') ?>" id="logoutLink"><?= ic('logout') ?>Sign out</a>
    </nav>
  </aside>
  <div class="overlay" id="overlay"></div>
  <div class="main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" aria-label="Open menu" aria-controls="sidebar"><?= ic('menu', 'width:22px;height:22px;stroke-width:2.4') ?></button>
      <div class="crumb"><small><?= $child ? esc(explode(' ', $child['name'])[0]) . ' · ' . esc($e ? 'Class ' . $e['class_name'] . '-' . $e['section'] : '') : esc($school['name']) ?></small><b><?= esc($title ?? '') ?></b></div>
      <div class="top-actions">
        <button class="icon-btn" id="themeBtn" aria-label="Toggle dark mode"><svg class="ico" aria-hidden="true"><use id="themeIco" href="#sa-moon"/></svg></button>
        <a class="profile" href="<?= esc($base . '/profile', 'attr') ?>"><div class="pic" style="background:<?= $color ?>"><?= esc(initials($me['name'])) ?></div><div class="profile-text"><b><?= esc($me['name']) ?></b><small><?= $isParent ? 'Parent' : 'Student' ?></small></div></a>
      </div>
    </header>
    <main class="content">
      <?php if (! $child): ?><div class="card empty">No student is linked to this login yet. Please contact the school office.</div>
      <?php else: ?><?= $this->renderSection('content') ?><?php endif ?>
      <?= view('school/_company_footer') ?>
    </main>
  </div>
</div>
<nav class="bottom-nav" aria-label="Quick navigation">
  <a href="<?= esc($base, 'attr') ?>"<?= $page === 'dashboard' ? ' class="on"' : '' ?>><?= ic('home') ?>Home</a>
  <a href="<?= esc($base . '/attendance', 'attr') ?>"<?= $page === 'attendance' ? ' class="on"' : '' ?>><?= ic('check') ?>Attendance</a>
  <a href="<?= esc($base . '/fees', 'attr') ?>" class="fab" aria-label="Fees"><span><?= ic('rupee', 'width:24px;height:24px;stroke-width:2.4') ?></span></a>
  <a href="<?= esc($base . '/results', 'attr') ?>"<?= $page === 'results' ? ' class="on"' : '' ?>><?= ic('chart') ?>Results</a>
  <a href="#" id="moreBtn"><?= ic('menu') ?>More</a>
</nav>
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
  var cb = document.getElementById('childBtn'), cs = document.getElementById('childSwitch');
  if (cb && !cb.disabled) { cb.onclick = function (e) { e.stopPropagation(); cb.setAttribute('aria-expanded', cs.classList.toggle('open')); }; document.addEventListener('click', function (e) { if (!cs.contains(e.target)) cs.classList.remove('open'); }); }
  document.getElementById('logoutLink').addEventListener('click', function (e) { e.preventDefault(); var h = this.href; U.confirm({ title: 'Sign out?', text: 'You will need to sign in again.', confirmText: 'Sign out' }).then(function (ok) { if (ok) location.href = h; }); });
  <?php foreach (['success', 'error', 'info'] as $t): if (session()->getFlashdata($t)): ?>U.notify.<?= $t ?>(<?= json_encode(session()->getFlashdata($t)) ?>);<?php endif; endforeach ?>
  <?php if (session('errors')): ?>U.notify.error(<?= json_encode(implode(' ', (array) session('errors'))) ?>);<?php endif ?>
})();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
