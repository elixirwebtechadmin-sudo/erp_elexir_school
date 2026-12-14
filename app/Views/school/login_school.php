<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Sign in · <?= esc($school['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/login.css') ?>">
<style>:root{--school:<?= preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $school['brand_color']) ? $school['brand_color'] : '#7A4F00' ?>}</style>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
</head>
<body>
<div class="auth">
  <section class="auth-art branded">
    <div class="pattern"></div><div class="orb"></div>
    <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap">
      <span class="school-logo"><?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt="<?= esc($school['name'], 'attr') ?> logo"><?php else: ?><span><?= esc($school['code']) ?></span><?php endif ?></span>
      <div><div style="font-size:22px;font-weight:800;line-height:1.2"><?= esc($school['name']) ?></div><div style="color:rgba(255,255,255,.8);font-size:13px;margin-top:4px">School code <?= esc($school['code']) ?></div></div>
    </div>
    <div><h1>Welcome to <?= esc($school['name']) ?>.</h1><?php if ($school['tagline']): ?><p style="color:rgba(255,255,255,.85)"><?= esc($school['tagline']) ?></p><?php endif ?></div>
    <div class="school-meta">
      <span><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 22s7-7 7-12a7 7 0 0 0-14 0c0 5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg><?= esc($school['address'] ?: $school['city']) ?></span>
      <?php if ($school['phone']): ?><span><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg><?= esc($school['phone']) ?></span><?php endif ?>
    </div>
    <div class="powered"><span class="brand-mark" style="width:30px;height:30px;border-radius:9px;background:rgba(255,255,255,.18);color:#FFF;display:grid;place-items:center"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/></svg></span>Powered by <b>Elexirweb Tech</b> School ERP</div>
  </section>
  <section class="auth-form">
    <div class="auth-box">
      <h2>Sign in</h2>
      <p>Admin, parent or student</p>
      <?php if (! empty($error)): ?><div class="ewt-alert ewt-error" role="alert"><div class="ewt-alert-body"><?= esc($error) ?></div></div><?php endif ?>
      <?php if ($school['status'] !== 'Active'): ?>
        <div class="ewt-alert ewt-warning" role="alert"><div class="ewt-alert-body"><b><?= esc($school['name']) ?>’s account is paused.</b> Please contact the school office.</div></div>
      <?php else: ?>
        <script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
        <?= view('school/_login_form', ['school' => $school, 'role' => $role, 'username' => $username]) ?>
      <?php endif ?>
      <p style="margin:0;font-size:12.5px;color:var(--muted);text-align:center">Not your school? <a class="link" href="<?= site_url('/') ?>">Find your school</a></p>
    </div>
  </section>
</div>
</body>
</html>
