<?php $color = preg_match('/^#[0-9a-f]{6}$/i', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00'; ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Staff Chat · <?= esc($school['name']) ?></title>
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
<style>
:root{--school:<?= $color ?>}
*{box-sizing:border-box}html,body{height:100%}body{margin:0;font-family:Poppins,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg,#FBF6EE);color:var(--ink,#1b1b1b)}
.top{position:sticky;top:0;z-index:5;display:flex;gap:10px;align-items:center;padding:10px 14px;background:linear-gradient(135deg,color-mix(in srgb,var(--school) 80%,#000),var(--school));color:#fff}
.top .mk{width:38px;height:38px;border-radius:12px;background:#fff;color:var(--school);display:grid;place-items:center;font-weight:800;font-size:13px;overflow:hidden;flex:0 0 auto}.top .mk img{width:100%;height:100%;object-fit:contain}
.top .nm{flex:1;min-width:0}.top .nm b{display:block;font-size:15px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.top .nm small{opacity:.85;font-size:12px}
.top a{color:#fff;border:1.5px solid rgba(255,255,255,.4);background:transparent;border-radius:10px;padding:7px 12px;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap}
.wrap{max-width:1200px;margin:0 auto;padding:12px}
@media (max-width:760px){.wrap{padding:8px}}
</style>
</head>
<body>
<header class="top">
  <span class="mk"><?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php else: ?><?= esc($school['code']) ?><?php endif ?></span>
  <span class="nm"><b><?= esc($me['name']) ?></b><small><?= esc($school['name']) ?> · Staff Chat</small></span>
  <a href="<?= esc($base, 'attr') ?>">Timetable</a>
  <a href="<?= esc($base . '/diary', 'attr') ?>">Class diary</a>
  <a href="<?= esc($base . '/items', 'attr') ?>">My items</a>
  <a href="<?= esc(site_url('s/' . $school['slug'] . '/logout'), 'attr') ?>">Sign out</a>
</header>
<div class="wrap">
<?= view('school/chat/_chat', ['chatBase' => $base . '/chat', 'chatAdmin' => false, 'chatMe' => $me['id'], 'chatOpen' => $open]) ?>
</div>
</body>
</html>
