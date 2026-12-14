<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php $company = \App\Libraries\Company::get(); ?>
<title>Sign in · Super Admin · <?= esc($company['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<style>
body{min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(circle at 15% 10%,rgba(245,165,36,.18),transparent 40%),radial-gradient(circle at 90% 90%,rgba(37,87,167,.14),transparent 45%),var(--bg)}
.login{width:min(420px,100%);background:var(--surface);border:1px solid var(--line);border-radius:26px;padding:34px 30px;box-shadow:0 30px 60px -30px rgba(60,40,0,.35);display:flex;flex-direction:column;gap:18px}
.login .mark{width:56px;height:56px;border-radius:18px;background:linear-gradient(145deg,var(--brand),var(--brand-2));color:#FFF;display:grid;place-items:center}
.login h1{margin:0;font-size:23px}.login p{margin:0;color:var(--muted);font-size:13.5px}
.login .field{display:flex;flex-direction:column;gap:6px}.login label{font-size:13px;font-weight:600;color:var(--ink-2)}
.login input{min-height:48px;border-radius:14px;border:1.5px solid var(--line);background:var(--surface-2);padding:0 14px;font:inherit;color:var(--ink)}
.login input:focus{outline:none;border-color:var(--gold);box-shadow:0 0 0 4px rgba(245,165,36,.18)}
.login .btn{min-height:50px;justify-content:center;font-size:15px}
.login .foot{font-size:12px;color:var(--muted);text-align:center}
</style>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
</head>
<body>
<form class="login" method="post" action="<?= site_url('login') ?>" autocomplete="on">
  <?= csrf_field() ?>
  <div class="mark"<?= $company['logo_src'] ? ' style="background:#FFF;border:1px solid var(--line);overflow:hidden"' : '' ?>><?php if ($company['logo_src']): ?><img src="<?= esc($company['logo_src'], 'attr') ?>" alt="" style="width:100%;height:100%;object-fit:contain;padding:5px;box-sizing:border-box"><?php else: ?><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="M8 11l4-2 4 2-4 2z"/></svg><?php endif ?></div>
  <div><h1><?= esc($company['name']) ?></h1><p>Super admin panel · sign in with your platform account</p></div>
  <?php if (! empty($error)): ?>
    <div class="ewt-alert ewt-error" role="alert"><div class="ewt-alert-body"><?= esc($error) ?></div></div>
  <?php endif ?>
  <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="username" value="<?= esc($email ?? '') ?>" placeholder="you@elexirweb.tech" autofocus></div>
  <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••"></div>
  <button class="btn btn-brand" type="submit">Sign in</button>
  <?= view('school/_helpline', ['company' => $company]) ?>
  <div class="foot">For the <?= esc($company['name']) ?> team: super admin, accounts, BDE, telecaller and support.<br>School staff and parents sign in on their school's own page.</div>
</form>
</body>
</html>
