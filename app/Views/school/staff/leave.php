<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>My leave · <?= esc($school['name']) ?></title>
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
main{max-width:760px;margin:0 auto;padding:14px;display:grid;gap:14px}
.cd{background:var(--surface,#fff);border:1px solid var(--line,#eadfce);border-radius:18px;padding:14px}
.cd h2{margin:0 0 10px;font-size:16px}
.bal{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:8px}.bal div{border-radius:12px;background:var(--surface-2,#f6efe3);padding:9px 11px}.bal small{display:block;font-size:11.5px;color:var(--muted,#7a6a55);font-weight:700}.bal b{font-size:19px}.bal i{font-style:normal;font-size:11.5px;color:var(--muted,#7a6a55)}
.f{display:grid;grid-template-columns:1fr 1fr;gap:10px}.f .full{grid-column:1/-1}
.f label{display:block;font-size:12.5px;font-weight:700;margin-bottom:4px}
.f input,.f select,.f textarea{width:100%;min-height:44px;border-radius:12px;border:1.5px solid var(--line,#eadfce);background:var(--surface,#fff);padding:8px 10px;font:inherit;color:inherit}
.f .chk{display:flex;gap:8px;align-items:center;font-size:13.5px;font-weight:600}.f .chk input{width:18px;min-height:0;height:18px}
.go{background:var(--school);color:#fff;border:0;border-radius:12px;padding:12px 18px;font:inherit;font-weight:800;cursor:pointer}
.li{border:1px solid var(--line,#eadfce);border-radius:14px;padding:10px 12px;display:grid;gap:4px;margin-bottom:8px}
.li .h{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center}.li small{color:var(--muted,#7a6a55);font-size:12.5px}
.tag{font-size:11.5px;font-weight:800;padding:2px 9px;border-radius:99px}
.t-pending{background:#FFF1DD;color:#B45309}.t-approved{background:#DCFCE7;color:#15803D}.t-rejected{background:#FEE2E2;color:#B91C1C}.t-cancelled{background:#eee;color:#666}
.li button{justify-self:start;border:1px solid var(--line,#eadfce);background:var(--surface,#fff);border-radius:10px;padding:6px 11px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;color:#B91C1C}
@media (max-width:520px){.f{grid-template-columns:1fr}}
</style>
</head>
<body>
<header class="top">
  <span class="nm"><b><?= esc($me['name']) ?></b><small><?= esc($school['name']) ?> · My leave</small></span>
  <a href="<?= esc($base, 'attr') ?>">Home</a><a href="<?= esc($base . '/diary', 'attr') ?>">Class diary</a>
  <a href="<?= esc(site_url('s/' . $school['slug'] . '/logout'), 'attr') ?>">Sign out</a>
</header>
<main>
  <section class="cd"><h2>My leave balance</h2><div class="bal">
    <?php foreach ($types as $t): $b = $bal[$t['id']] ?? ['quota' => 0, 'taken' => 0, 'balance' => null]; ?>
      <div><small><?= esc($t['name']) ?></small><?php if ($t['paid']): ?><b><?= (float) $b['balance'] ?></b> <i>of <?= (float) $b['quota'] ?></i><?php else: ?><b><?= (float) $b['taken'] ?></b> <i>taken</i><?php endif ?><?= ! empty($pend[$t['id']]) ? '<i style="display:block;color:#B45309">' . (float) $pend[$t['id']] . ' waiting</i>' : '' ?></div>
    <?php endforeach ?>
  </div></section>
  <section class="cd"><h2>Apply for leave</h2>
    <form class="f" id="lf">
      <div class="full"><label for="t">Leave type</label><select id="t" name="type_id"><?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>" data-doc="<?= (int) $t['doc_from'] ?>"><?= esc($t['name']) ?><?= $t['paid'] ? ' – ' . (float) ($bal[$t['id']]['balance'] ?? 0) . ' left' : ' (unpaid)' ?></option><?php endforeach ?></select></div>
      <div><label for="a">From</label><input type="date" id="a" name="from_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"></div>
      <div><label for="b">To</label><input type="date" id="b" name="to_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"></div>
      <div class="full" id="dur" style="font-size:13.5px;font-weight:700;color:var(--school)"></div>
      <div class="full"><label class="chk"><input type="checkbox" name="half_day" value="1" id="hd"> Half day (one date only)</label></div>
      <div class="full"><label for="r">Reason</label><textarea id="r" name="reason" rows="3" placeholder="e.g. Fever – doctor advised rest"></textarea></div>
      <div class="full"><label for="dc">Document <span id="dReq" style="font-weight:400;color:var(--muted,#7a6a55)">(optional)</span></label><input type="file" id="dc" name="doc" accept="application/pdf,image/jpeg,image/png,image/webp" style="padding:9px 10px"><small style="display:block;color:var(--muted,#7a6a55);font-size:12px;margin-top:3px">PDF or photo, up to 5 MB – e.g. medical certificate, invitation</small></div>
      <div class="full"><button class="go" type="submit">Submit application</button></div>
    </form>
  </section>
  <section class="cd"><h2>My applications</h2>
    <?php foreach ($rows as $r): ?>
      <div class="li"><div class="h"><b><?= esc($r['code']) ?> · <?= date('d M', strtotime($r['from_date'])) ?><?= $r['to_date'] !== $r['from_date'] ? ' – ' . date('d M Y', strtotime($r['to_date'])) : ' ' . date('Y', strtotime($r['from_date'])) ?> · <?= (float) $r['days'] ?> day(s)</b>
        <span class="tag t-<?= $r['status'] ?>"><?= ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'][$r['status']] ?></span></div>
        <small><?= esc($r['reason'] ?? '') ?><?= $r['self_applied'] ? '' : ' · entered by the office' ?><?php if ($r['doc_path']): ?> · <a href="<?= esc($base . '/leave/' . $r['id'] . '/doc', 'attr') ?>" target="_blank" rel="noopener">📎 <?= esc($r['doc_name']) ?></a><?php endif ?></small>
        <?php if ($r['decided_at']): ?><small><?= $r['status'] === 'approved' ? 'Approved' : 'Decided' ?> by <?= esc($r['decided_name'] ?? '') ?> on <?= date('d M Y', strtotime($r['decided_at'])) ?><?= $r['decision_note'] ? ' · “' . esc($r['decision_note']) . '”' : '' ?></small><?php endif ?>
        <?php if ($r['status'] === 'pending' || ($r['status'] === 'approved' && $r['from_date'] > date('Y-m-d'))): ?><button type="button" data-c="<?= $r['id'] ?>">Cancel</button><?php endif ?>
      </div>
    <?php endforeach ?>
    <?php if (! $rows): ?><p style="color:var(--muted,#7a6a55);margin:0">No leave this session.</p><?php endif ?>
  </section>
</main>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
(function () {
  var BASE = <?= $J($base . '/leave') ?>, h = document.querySelector('meta[name=csrf-hash]'), n = document.querySelector('meta[name=csrf-name]').content;
  function post(u, fd) { fd.set(n, h.content); return fetch(u, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { if (j.csrf) h.content = j.csrf; return j; }); }
  var a = document.getElementById('a'), b = document.getElementById('b');
  var t = document.getElementById('t'), hd = document.getElementById('hd');
  function dur() {
    var d = 0, x = new Date(a.value + 'T00:00:00'), y = new Date((b.value || a.value) + 'T00:00:00');
    if (isNaN(x) || isNaN(y) || y < x) { document.getElementById('dur').textContent = 'The “to” date is before the “from” date.'; return; }
    for (var c = new Date(x); c <= y; c.setDate(c.getDate() + 1)) if (c.getDay() !== 0) d++;
    if (hd.checked && a.value === b.value) d = 0.5;
    document.getElementById('dur').textContent = 'Duration: ' + d + ' day' + (d === 1 ? '' : 's') + ' (Sundays not counted; school holidays are left out when approved)';
    var need = +t.selectedOptions[0].dataset.doc, req = need === 1 || (need > 1 && d >= need);
    document.getElementById('dReq').textContent = req ? '(required for this leave)' : '(optional)'; document.getElementById('dReq').style.color = req ? '#B91C1C' : '';
  }
  a.onchange = function () { if (!b.value || b.value < a.value) b.value = a.value; dur(); };
  b.onchange = dur; t.onchange = dur; hd.onchange = dur; dur();
  document.getElementById('lf').onsubmit = function (e) {
    e.preventDefault(); var btn = this.querySelector('.go'); btn.disabled = true;
    post(BASE + '/apply', new FormData(this)).then(function (j) { btn.disabled = false; if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); setTimeout(function () { location.reload(); }, 1200); }).catch(function () { btn.disabled = false; EwtUI.notify.error('Could not reach the school server.'); });
  };
  document.querySelectorAll('[data-c]').forEach(function (x) {
    x.onclick = function () { EwtUI.confirm({ title: 'Cancel this leave?', confirmText: 'Cancel leave', danger: true }).then(function (ok) { if (ok) post(BASE + '/' + x.dataset.c + '/cancel', new FormData()).then(function (j) { if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); setTimeout(function () { location.reload(); }, 800); }); }); };
  });
})();
</script>
</body>
</html>
