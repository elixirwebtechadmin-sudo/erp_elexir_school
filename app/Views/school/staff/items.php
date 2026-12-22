<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>My items · <?= esc($school['name']) ?></title>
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
.top a{color:#fff;border:1.5px solid rgba(255,255,255,.4);border-radius:10px;padding:7px 12px;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap}
main{max-width:900px;margin:0 auto;padding:14px;display:grid;gap:14px}
.cd{background:var(--surface,#fff);border:1px solid var(--line,#eadfce);border-radius:18px;padding:14px}
.cd h2{margin:0 0 10px;font-size:16px;display:flex;justify-content:space-between;gap:8px;align-items:baseline}.cd h2 small{font-size:12px;color:var(--muted,#7a6a55);font-weight:600}
.li{border:1px solid var(--line,#eadfce);border-radius:14px;padding:10px 12px;display:grid;gap:6px;margin-bottom:8px}
.li .h{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:baseline}.li b{font-size:14.5px}
.li small{color:var(--muted,#7a6a55);font-size:12.5px}
.tag{font-family:ui-monospace,Menlo,monospace;font-size:12px;font-weight:700;background:var(--surface-2,#f6efe3);border-radius:7px;padding:1px 6px}
.acts{display:flex;gap:6px;flex-wrap:wrap}.acts button{border:1px solid var(--line,#eadfce);background:var(--surface,#fff);border-radius:10px;padding:7px 11px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;color:inherit}
.acts .pri{background:var(--school);border-color:var(--school);color:#fff}
.req{display:inline-block;font-size:11px;font-weight:800;padding:2px 8px;border-radius:99px;background:#FFF1DD;color:#B45309}
.kp{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.kp div{border-radius:12px;background:var(--surface-2,#f6efe3);padding:8px 10px}.kp small{display:block;font-size:11px;color:var(--muted,#7a6a55);font-weight:700}.kp b{font-size:18px}
.empty{color:var(--muted,#7a6a55);font-size:13.5px;padding:8px 0}
.fq{display:grid;gap:8px;border-top:1px dashed var(--line,#eadfce);padding-top:8px}.fq input{border:1px solid var(--line,#eadfce);border-radius:10px;padding:9px 10px;font:inherit;width:100%;background:var(--surface,#fff);color:inherit}
.fq .row{display:grid;grid-template-columns:110px minmax(0,1fr);gap:8px}
</style>
</head>
<body>
<header class="top">
  <span class="nm"><b><?= esc($me['name']) ?></b><small><?= esc($school['name']) ?> · My items</small></span>
  <a href="<?= esc($base, 'attr') ?>">Timetable</a><a href="<?= esc($base . '/diary', 'attr') ?>">Class diary</a><a href="<?= esc($base . '/leave', 'attr') ?>">My leave</a><a href="<?= esc($base . '/chat', 'attr') ?>">Chat</a>
  <a href="<?= esc(site_url('s/' . $school['slug'] . '/logout'), 'attr') ?>">Sign out</a>
</header>
<main>
  <section class="kp"><div><small>Assets with me</small><b><?= count($assets) ?></b></div><div><small>Consumables</small><b><?= count($cons) ?></b></div><div><small>Waiting for office</small><b><?= count(array_filter($assets, static fn ($a) => $a['request'])) + count(array_filter($cons, static fn ($c) => $c['pending_return'] > 0)) ?></b></div></section>
  <section class="cd"><h2>Assets issued to me <small>Return or report a problem – the office accepts it</small></h2><div id="A"></div></section>
  <section class="cd"><h2>Consumables <small>Return what’s left, or mark it used up</small></h2><div id="C"></div></section>
</main>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
(function () {
  var U = EwtUI, esc = U.escape, A = <?= $J($assets) ?>, C = <?= $J($cons) ?>, BASE = <?= $J($base . '/items/') ?>;
  var q = function (x) { return (Math.round((+x || 0) * 100) / 100).toString(); };
  var d = function (s) { return s ? new Date(String(s).replace(' ', 'T')).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : ''; };
  document.getElementById('A').innerHTML = A.map(function (a) {
    return '<div class="li" data-a="' + a.id + '"><div class="h"><span><span class="tag">' + esc(a.tag) + '</span> <b>' + esc(a.item) + '</b></span>' + (a.request ? '<span class="req">' + (a.request === 'return' ? 'Return sent to office' : 'Problem reported') + '</span>' : '') + '</div>' +
      '<small>' + [a.category, a.serial_no ? 'S/N ' + a.serial_no : '', a.room, 'Condition ' + a.condition, a.since ? 'since ' + d(a.since) : ''].filter(Boolean).map(esc).join(' · ') + '</small>' +
      '<div class="acts">' + (a.request ? '<button type="button" data-act="cancel">Withdraw request</button>' : '<button type="button" class="pri" data-act="return">Return</button><button type="button" data-act="problem">Report a problem</button>') + '</div><div class="fq" hidden></div></div>';
  }).join('') || '<div class="empty">No assets are issued to you.</div>';
  document.getElementById('C').innerHTML = C.map(function (c) {
    var hold = c.qty - c.returned_qty - c.consumed_qty - c.pending_return;
    return '<div class="li" data-c="' + c.id + '" data-hold="' + hold + '"><div class="h"><b>' + esc(c.item) + '</b><span>' + q(hold) + ' ' + esc(c.unit) + ' with you</span></div>' +
      '<small>Issued ' + q(c.qty) + ' ' + esc(c.unit) + ' on ' + d(c.issued_at) + (+c.returned_qty ? ' · returned ' + q(c.returned_qty) : '') + (+c.consumed_qty ? ' · used ' + q(c.consumed_qty) : '') + (c.purpose ? ' · ' + esc(c.purpose) : '') + '</small>' +
      (+c.pending_return ? '<div><span class="req">' + q(c.pending_return) + ' ' + esc(c.unit) + ' return waiting for the office</span></div>' : '') +
      '<div class="acts">' + (hold > 0 ? '<button type="button" class="pri" data-act="return_request">Return</button><button type="button" data-act="consume">Used up</button>' : '') + (+c.pending_return ? '<button type="button" data-act="cancel_request">Withdraw return</button>' : '') + '</div><div class="fq" hidden></div></div>';
  }).join('') || '<div class="empty">No consumables are with you.</div>';
  function post(url, data) {
    var fd = new FormData(), n = document.querySelector('meta[name=csrf-name]'), h = document.querySelector('meta[name=csrf-hash]');
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); }); fd.append(n.content, h.content);
    return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { if (j.csrf) h.content = j.csrf; return j; });
  }
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 900); }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]'), go = e.target.closest('[data-go]'); if (!b && !go) return; var li = (b || go).closest('.li'); if (!li) return;
    var f = li.querySelector('.fq'), isA = !!li.dataset.a, act = b ? b.dataset.act : null;
    if (go) {
      var v = { action: go.dataset.go, note: (f.querySelector('[name=note]') || {}).value || '' }; if (!isA) v.qty = f.querySelector('[name=qty]').value;
      return post(BASE + (isA ? 'asset/' + li.dataset.a : 'issue/' + li.dataset.c), v).then(done);
    }
    if (act === 'cancel' || act === 'cancel_request') return post(BASE + (isA ? 'asset/' + li.dataset.a : 'issue/' + li.dataset.c), { action: act }).then(done);
    var lab = { 'return': 'Send return', problem: 'Report problem', return_request: 'Send return', consume: 'Mark used up' }[act];
    f.hidden = false;
    f.innerHTML = (isA ? '' : '<div class="row"><input name="qty" type="number" min="0" step="0.01" value="' + q(li.dataset.hold) + '" aria-label="Quantity"><input name="note" placeholder="Note (optional)" aria-label="Note"></div>') +
      (isA ? '<input name="note" placeholder="' + (act === 'problem' ? 'What is wrong? (required)' : 'Note (optional)') + '" aria-label="Note">' : '') +
      '<div class="acts"><button type="button" class="pri" data-go="' + act + '">' + lab + '</button><button type="button" data-x>Cancel</button></div>';
    var i = f.querySelector('input'); if (i) i.focus();
    f.querySelector('[data-x]').onclick = function (ev) { ev.stopPropagation(); f.hidden = true; f.innerHTML = ''; };
  });
})();
</script>
</body>
</html>
