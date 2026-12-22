<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title>My salary slips · <?= esc($school['name']) ?></title>
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
<style>
:root{--school:<?= $color ?>}
*{box-sizing:border-box}body{margin:0;font-family:Poppins,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg,#FBF6EE);color:var(--ink,#1b1b1b)}
[hidden]{display:none!important}
.top{position:sticky;top:0;z-index:5;display:flex;gap:8px;align-items:center;padding:10px 14px;background:linear-gradient(135deg,color-mix(in srgb,var(--school) 80%,#000),var(--school));color:#fff;flex-wrap:wrap}
.top .nm{flex:1;min-width:140px}.top .nm b{display:block;font-size:15px}.top .nm small{opacity:.85;font-size:12px}
.top a,.top button{color:#fff;border:1.5px solid rgba(255,255,255,.4);border-radius:10px;padding:7px 12px;font:inherit;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap;background:none;cursor:pointer}
main{max-width:620px;margin:0 auto;padding:14px;display:grid;gap:14px}
.cd{background:var(--surface,#fff);border:1px solid var(--line,#eadfce);border-radius:18px;padding:16px}
.cd h2{margin:0 0 6px;font-size:17px}.cd p{margin:0 0 12px;font-size:13.5px;color:var(--muted,#7a6a55)}
.lock{display:grid;place-items:center;width:54px;height:54px;border-radius:16px;background:color-mix(in srgb,var(--school) 12%,transparent);color:var(--school);font-size:26px;margin-bottom:10px}
.f{display:grid;gap:10px}.f label{display:block;font-size:12.5px;font-weight:700;margin-bottom:4px}
.f input{width:100%;min-height:46px;border-radius:12px;border:1.5px solid var(--line,#eadfce);background:var(--surface,#fff);padding:8px 12px;font:inherit;color:inherit}
.go{background:var(--school);color:#fff;border:0;border-radius:12px;padding:12px 18px;font:inherit;font-weight:800;cursor:pointer;width:100%}
.err{background:#FEE2E2;color:#991B1B;border-radius:12px;padding:10px 12px;font-size:13.5px}
.sl{display:flex;justify-content:space-between;align-items:center;gap:10px;border:1px solid var(--line,#eadfce);border-radius:14px;padding:11px 13px;margin-bottom:8px}
.sl b{display:block}.sl small{color:var(--muted,#7a6a55);font-size:12.5px}.sl .amt{font-weight:800;font-size:16px;text-align:right}
.sl a{background:var(--school);color:#fff;border-radius:10px;padding:8px 12px;font-weight:700;text-decoration:none;font-size:13px;white-space:nowrap}
.tm{font-size:12.5px;color:var(--muted,#7a6a55);display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center}
.lnk{background:none;border:0;color:var(--school);font:inherit;font-weight:700;cursor:pointer;padding:0;text-decoration:underline}
</style>
</head>
<body>
<header class="top">
  <span class="nm"><b><?= esc($me['name']) ?></b><small><?= esc($school['name']) ?> · My salary slips</small></span>
  <a href="<?= esc($base, 'attr') ?>">Home</a><a href="<?= esc($base . '/leave', 'attr') ?>">My leave</a>
  <?php if ($state === 'open'): ?><button type="button" id="bLock">🔒 Lock</button><?php endif ?>
</header>
<main>
<?php if (session('error')): ?><div class="err"><?= esc(session('error')) ?></div><?php endif ?>
<?php if ($state === 'setup'): ?>
  <section class="cd"><div class="lock">🔐</div><h2>Set your salary-slip password</h2>
    <p>Your salary slips are protected by a second password that only you know – different from the password you sign in with. You will be asked for it every time you open your slips.</p>
    <form class="f" id="fSet" autocomplete="off">
      <div><label for="lp">Your sign-in password (to confirm it is you)</label><input type="password" id="lp" name="login_password" autocomplete="current-password" required></div>
      <div><label for="np">New salary-slip password</label><input type="password" id="np" name="password" autocomplete="new-password" minlength="6" required></div>
      <div><label for="np2">Type it again</label><input type="password" id="np2" name="password2" autocomplete="new-password" required></div>
      <p style="margin:0">At least 6 characters with letters and numbers. If you forget it, the school office can reset it.</p>
      <button class="go" type="submit">Set password &amp; open my slips</button>
    </form>
  </section>
<?php elseif ($state === 'locked'): ?>
  <section class="cd"><div class="lock">🔒</div><h2>Enter your salary-slip password</h2>
    <p>For your privacy, salary slips need your salary-slip password (not your sign-in password).</p>
    <?php if ($lockedFor): ?><div class="err" style="margin-bottom:10px">Too many wrong tries. Try again in <?= $lockedFor ?> minute<?= $lockedFor === 1 ? '' : 's' ?>, or ask the school office to reset it.</div><?php endif ?>
    <form class="f" id="fUn" autocomplete="off">
      <div><label for="sp">Salary-slip password</label><input type="password" id="sp" name="password" autocomplete="off" required autofocus></div>
      <button class="go" type="submit"<?= $lockedFor ? ' disabled' : '' ?>>Open my salary slips</button>
    </form>
    <p style="margin:12px 0 0;font-size:12.5px">Forgot it? Ask the school office to reset your salary-slip password, then set a new one here.</p>
  </section>
<?php else: ?>
  <section class="cd"><h2>My salary slips</h2>
    <div class="tm" style="margin-bottom:12px"><span>Locks again in <b id="left"></b></span><button type="button" class="lnk" id="bChg">Change salary-slip password</button></div>
    <?php foreach ($slips as $s): ?>
      <div class="sl"><span><b><?= date('F Y', strtotime($s['month'])) ?></b><small><?= $s['status'] === 'paid' ? 'Paid' . ($s['paid_on'] ? ' on ' . date('d M Y', strtotime($s['paid_on'])) : '') : 'Finalised' ?> · gross ₹<?= number_format((float) $s['gross'], 2) ?></small></span>
        <span style="display:flex;gap:10px;align-items:center"><span class="amt">₹<?= number_format((float) $s['net'], 2) ?><small style="display:block;font-weight:400">net</small></span><a href="<?= esc($base . '/salary-slips/' . $s['id'], 'attr') ?>" target="_blank" rel="noopener">View</a></span></div>
    <?php endforeach ?>
    <?php if (! $slips): ?><p style="margin:0">No salary slip yet. Slips appear here once the school finalises the month’s salary.</p><?php endif ?>
    <form class="f" id="fChg" hidden autocomplete="off" style="margin-top:14px;border-top:1px solid var(--line,#eadfce);padding-top:14px">
      <div><label for="cp">Current salary-slip password</label><input type="password" id="cp" name="current" required></div>
      <div><label for="cn">New salary-slip password</label><input type="password" id="cn" name="password" required></div>
      <div><label for="cn2">Type it again</label><input type="password" id="cn2" name="password2" required></div>
      <button class="go" type="submit">Change password</button>
    </form>
  </section>
<?php endif ?>
</main>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
(function () {
  var BASE = <?= $J($base . '/salary-slips') ?>, h = document.querySelector('meta[name=csrf-hash]'), n = document.querySelector('meta[name=csrf-name]').content;
  function post(u, fd) { fd.set(n, h.content); return fetch(u, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { if (j.csrf) h.content = j.csrf; return j; }); }
  function form(id, url, done) {
    var f = document.getElementById(id); if (!f) return;
    f.onsubmit = function (e) {
      e.preventDefault(); var b = f.querySelector('.go'); b.disabled = true;
      post(BASE + url, new FormData(f)).then(function (j) { b.disabled = false; f.reset(); if (j.error) return EwtUI.notify.error(j.error); if (j.message) EwtUI.notify.success(j.message); done(); })
        .catch(function () { b.disabled = false; EwtUI.notify.error('Could not reach the school server.'); });
    };
  }
  var reload = function () { location.replace(location.pathname); };
  form('fSet', '/setup', reload); form('fUn', '/unlock', reload); form('fChg', '/change', function () { document.getElementById('fChg').hidden = true; });
  var bl = document.getElementById('bLock'); if (bl) bl.onclick = function () { post(BASE + '/lock', new FormData()).then(reload); };
  var bc = document.getElementById('bChg'); if (bc) bc.onclick = function () { var f = document.getElementById('fChg'); f.hidden = !f.hidden; };
  var left = <?= (int) $expires ?>, el = document.getElementById('left');
  if (el) { (function tick() { if (left <= 0) return reload(); el.textContent = Math.floor(left / 60) + ':' + ('0' + left % 60).slice(-2); left--; setTimeout(tick, 1000); })(); }
})();
</script>
</body>
</html>
