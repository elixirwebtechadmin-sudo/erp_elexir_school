<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php $company = \App\Libraries\Company::get(); $brand = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $school['brand_color']) ? $school['brand_color'] : '#7A4F00'; ?>
<title>Admission form · <?= esc($school['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/school.css') ?>">
<style>
:root{--school:<?= $brand ?>}
body{background:var(--bg);min-height:100vh}
.ap-hero{background:linear-gradient(135deg,var(--school),color-mix(in srgb,var(--school) 70%,#000));color:#fff;padding:28px 20px 70px}
.ap-hero .in{max-width:1080px;margin:0 auto;display:flex;gap:18px;align-items:center;flex-wrap:wrap}
.ap-logo{width:68px;height:68px;border-radius:18px;background:#fff;display:grid;place-items:center;overflow:hidden;flex:0 0 auto;font-weight:800;color:var(--school);font-size:20px}
.ap-logo img{width:100%;height:100%;object-fit:contain}
.ap-hero h1{margin:0;font-size:24px}.ap-hero p{margin:4px 0 0;opacity:.85;font-size:14px}
.ap-wrap{max-width:1080px;margin:-46px auto 40px;padding:0 16px;display:flex;flex-direction:column;gap:20px}
.ap-intro{display:flex;gap:12px;flex-wrap:wrap}
.ap-intro div{flex:1;min-width:200px;background:var(--surface);border-radius:16px;padding:14px 16px;box-shadow:var(--shadow);font-size:13px;color:var(--ink-2);display:flex;gap:10px;align-items:flex-start}
.ap-intro b{display:block;color:var(--ink);font-size:13.5px}
.ap-intro .n{width:26px;height:26px;border-radius:50%;background:var(--school);color:#fff;display:grid;place-items:center;font-weight:700;font-size:12px;flex:0 0 auto}
.ap-foot{text-align:center;font-size:12.5px;color:var(--muted);padding:10px 0 30px}
.hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.ap-closed{background:var(--surface);border-radius:20px;padding:40px 24px;text-align:center;box-shadow:var(--shadow)}
</style>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="sa-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
  <symbol id="sa-cap" viewBox="0 0 24 24"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></symbol>
  <symbol id="sa-team" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M17 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6.3"/></symbol>
  <symbol id="sa-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="sa-check" viewBox="0 0 24 24"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></symbol>
</svg>
<header class="ap-hero">
  <div class="in">
    <span class="ap-logo"><?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt="<?= esc($school['name'], 'attr') ?> logo"><?php else: ?><?= esc($school['code']) ?><?php endif ?></span>
    <div><h1><?= esc($school['name']) ?></h1><p>Online admission form<?= $school['tagline'] ? ' · ' . esc($school['tagline']) : '' ?></p></div>
  </div>
</header>
<main class="ap-wrap">
<?php if (! $open): ?>
  <div class="ap-closed"><h2 style="margin:0 0 8px">Admissions are not open online right now</h2><p class="muted" style="margin:0">Please contact the school office for admission details.<?= $school['phone'] ? ' Phone: ' . esc($school['phone']) : '' ?></p></div>
<?php else: ?>
  <div class="ap-intro">
    <div><span class="n">1</span><span><b>Fill the form</b>Fields with <span style="color:var(--c-red)">*</span> are required. It takes about 5 minutes.</span></div>
    <div><span class="n">2</span><span><b>Get your application number</b>Keep the link to view or print your form later.</span></div>
    <div><span class="n">3</span><span><b>The school confirms</b>You’ll be contacted when admission is granted, with your login.</span></div>
  </div>
  <?php if (session('error')): ?><div class="note orange" role="alert"><span><?= esc(session('error')) ?></span></div><?php endif ?>
  <form method="post" action="<?= esc(site_url('s/' . $school['slug'] . '/apply'), 'attr') ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px" autocomplete="off">
    <?= csrf_field() ?>
    <label class="hp" aria-hidden="true">Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label>
    <?= view('school/admin/_student_fields', ['mode' => 'public', 'school' => $school, 'appSessions' => $appSessions, 'classesAll' => $classesAll, 'running' => [], 'relations' => [], 'session' => null]) ?>
    <section class="card" style="padding:16px 20px">
      <label style="display:flex;gap:10px;align-items:flex-start;font-size:13.5px"><input type="checkbox" required style="width:18px;height:18px;min-height:0;margin-top:2px;accent-color:var(--school)">I confirm the details are correct. The school may contact me on the mobile numbers given.</label>
    </section>
    <div style="display:flex;justify-content:flex-end"><button class="btn btn-brand" type="submit" style="background:var(--school)"><svg class="ico" aria-hidden="true"><use href="#sa-check"/></svg>Send application</button></div>
  </form>
<?php endif ?>
  <div class="ap-foot"><?= \App\Libraries\Company::mark(22) ?> Powered by <b><?= esc($company['name']) ?></b> School ERP · <a class="link" href="<?= esc(site_url('s/' . $school['slug']), 'attr') ?>">Sign in</a></div>
</main>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
(function () {
  <?php if (session('errors')): ?>EwtUI.notify.error(<?= json_encode(implode(' ', (array) session('errors'))) ?>, { title: 'Please check the form', duration: 9000 });
  var f = document.querySelector('.err'); if (f) f.closest('.field').scrollIntoView({ block: 'center' });<?php endif ?>
  window.openModal = window.openModal || function (id) { var m = document.getElementById(id); if (m) m.classList.add('open'); };
  document.addEventListener('click', function (e) { if (e.target.closest('[data-close]')) { var m = e.target.closest('.modal'); if (m) m.classList.remove('open'); } });
})();
</script>
</body>
</html>
