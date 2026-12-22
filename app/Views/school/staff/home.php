<?php use App\Libraries\Timetable;
$fmt   = static fn ($t) => date('g:i A', strtotime('2000-01-01 ' . $t));
$sub   = static fn ($id) => $id ? ($subjects[$id]['name'] ?? '') : '';
$todayCovers = array_values(array_filter($covers, static fn ($c) => $c['date'] === date('Y-m-d')));
$coverAt = array_column($todayCovers, null, 'period_no');
$onLeave = array_values(array_filter($leaves, static fn ($l) => $l['date'] === date('Y-m-d')))[0] ?? null;
$total = array_sum(array_map('count', $week));
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>My timetable · <?= esc($school['name']) ?></title>
<link rel="stylesheet" href="<?= base_url('assets/ewt-theme.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/ewt-ui.css') ?>">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('ewt-theme')||'light'}catch(e){}</script>
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<style>
:root{--school:<?= $color ?>}
*{box-sizing:border-box}body{margin:0;font-family:Poppins,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg,#FBF6EE);color:var(--ink,#1b1b1b)}
[hidden]{display:none!important}
.top{position:sticky;top:0;z-index:5;display:flex;gap:10px;align-items:center;padding:12px 16px;background:linear-gradient(135deg,color-mix(in srgb,var(--school) 80%,#000),var(--school));color:#fff}
.top .mk{width:40px;height:40px;border-radius:12px;background:#fff;color:var(--school);display:grid;place-items:center;font-weight:800;font-size:13px;overflow:hidden;flex:0 0 auto}.top .mk img{width:100%;height:100%;object-fit:contain}
.top .nm{flex:1;min-width:0}.top .nm b{display:block;font-size:15px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.top .nm small{opacity:.85;font-size:12px}
.top a,.top button{color:#fff;border:1.5px solid rgba(255,255,255,.4);background:transparent;border-radius:10px;padding:7px 12px;font:inherit;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer}
main{max-width:1000px;margin:0 auto;padding:16px;display:grid;grid-template-columns:minmax(0,1fr);gap:16px}
.kp small{white-space:normal}
.cd{background:var(--surface,#fff);border:1px solid var(--line,#eadfce);border-radius:18px;padding:16px}
.cd h2{margin:0 0 12px;font-size:17px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:baseline}.cd h2 small{font-size:12.5px;color:var(--muted,#7a6a55);font-weight:600}
.kp{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.kp div{border-radius:14px;padding:10px 12px;background:var(--surface-2,#f6efe3)}.kp small{display:block;font-size:11.5px;color:var(--muted,#7a6a55);font-weight:700}.kp b{font-size:22px}
.sl{display:grid;gap:8px}.si{display:grid;grid-template-columns:80px minmax(0,1fr);gap:12px;align-items:center;padding:11px 12px;border:1px solid var(--line,#eadfce);border-radius:14px}
.si .tm{font-size:12px;color:var(--muted,#7a6a55);font-weight:700}.si .tm b{display:block;color:var(--ink,#1b1b1b);font-size:13.5px}
.si .w b{display:block;font-size:15px}.si .w small{color:var(--muted,#7a6a55);font-size:12.5px}
.si.free{background:var(--surface-2,#f6efe3)}.si.free .w b{color:var(--muted,#7a6a55);font-weight:600}
.si.cover{border-color:#E08600;background:#FFF3E0}.si.cover .tag{display:inline-block;font-size:11px;font-weight:800;padding:2px 8px;border-radius:99px;background:#E08600;color:#fff;margin-left:6px;vertical-align:2px}
.si.away{opacity:.6}.si.now{box-shadow:0 0 0 3px color-mix(in srgb,var(--school) 30%,transparent);border-color:var(--school)}
.si.br{padding:6px 12px;background:transparent;border-style:dashed}.si.br .w b{font-size:12.5px;color:var(--muted,#7a6a55);font-weight:600}
.note{padding:10px 12px;border-radius:12px;background:#FFF3E0;color:#8a4b00;font-size:13px}
.wk{overflow-x:auto}.wk table{border-collapse:collapse;width:100%;min-width:600px}.wk th,.wk td{border:1px solid var(--line,#eadfce);padding:6px;text-align:center;font-size:12px}.wk th{background:var(--surface-2,#f6efe3);font-size:11px}
.wk td b{display:block;font-size:12.5px}.wk td small{color:var(--muted,#7a6a55);font-size:10.5px}.wk td.d{font-weight:800;text-align:left;background:var(--surface-2,#f6efe3)}.wk td.t{outline:2px solid var(--school);outline-offset:-2px}
.ls{display:grid;gap:6px}.ls div{display:flex;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:12px;background:var(--surface-2,#f6efe3);font-size:13px}
.muted{color:var(--muted,#7a6a55)}
@media (max-width:600px){.top{flex-wrap:wrap}.top .nm{flex:1 1 calc(100% - 60px)}.top a,.top button{padding:6px 10px;font-size:12px}}
@media print{.top{position:static}.top a,.top button,.noprint{display:none}}
</style>
</head>
<body>
<header class="top">
  <span class="mk"><?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php else: ?><?= esc($school['code']) ?><?php endif ?></span>
  <span class="nm"><b><?= esc($me['name']) ?></b><small><?= esc($school['name']) ?><?= $ctOf ? ' · Class teacher of ' . esc(implode(', ', array_map(static fn ($s) => $labels[$s] ?? '', $ctOf))) : '' ?></small></span>
  <a href="<?= esc($base . '/staff/chat', 'attr') ?>" class="noprint" id="chatLink" style="position:relative">Chat<span id="chatN" hidden style="position:absolute;top:-7px;right:-7px;min-width:19px;height:19px;border-radius:99px;background:#FFD166;color:#1b1b1b;font-size:11px;font-weight:800;display:grid;place-items:center;padding:0 5px"></span></a>
  <a href="<?= esc($base . '/staff/salary-slips', 'attr') ?>" class="noprint">Salary slips</a>
  <?php if (isset($approve) && $approve !== null): ?><a href="<?= esc($base . '/admin/leave-requests', 'attr') ?>" class="noprint">Leave approvals<?= $approve ? ' (' . (int) $approve . ')' : '' ?></a><?php endif ?>
  <?php if (! empty($marks)): ?><a href="<?= esc($base . '/admin/exams/marks', 'attr') ?>" class="noprint">Marks entry</a><?php endif ?>
  <?php if (! empty($panel)): ?><a href="<?= esc($base . '/admin', 'attr') ?>" class="noprint">Office panel</a><?php endif ?>
  <?php if ($total): ?><a href="<?= esc($base . '/staff/diary', 'attr') ?>" class="noprint">Class diary</a><?php endif ?>
  <a href="<?= esc($base . '/staff/leave', 'attr') ?>" class="noprint">My leave</a>
  <a href="<?= esc($base . '/staff/items', 'attr') ?>" class="noprint">My items</a>
  <button type="button" onclick="window.print()" class="noprint">Print</button>
  <a href="<?= esc($base . '/logout', 'attr') ?>" id="out">Sign out</a>
</header>
<main>
  <?php if ($att['on']): $ar = $att['row']; ?>
  <section class="cd noprint" id="attCard" style="display:grid;gap:8px">
    <h2 style="margin:0">My attendance <small><?= date('d M') ?> · this month: <?= $att['month']['P'] ?> present<?= $att['month']['A'] ? ', ' . $att['month']['A'] . ' absent' : '' ?><?= $att['month']['L'] ? ', ' . $att['month']['L'] . ' leave' : '' ?></small></h2>
    <?php if ($att['off']): ?><p class="muted" style="margin:0">No school today (<?= esc($att['off']) ?>).</p>
    <?php elseif ($att['leave']): ?><p class="muted" style="margin:0">You are on leave today (<?= esc($att['leave']) ?>).</p>
    <?php else: ?>
      <p style="margin:0"><?php if ($ar && $ar['in']): ?>Checked in at <b><?= esc($ar['in']) ?></b><?= $ar['in'] > $att['late'] ? ' <span style="color:#B45309;font-weight:700">(late)</span>' : '' ?><?= $ar['out'] ? ' · checked out at <b>' . esc($ar['out']) . '</b>' : '' ?>
      <?php elseif ($ar): ?>Marked by the office: <b><?= esc(['P' => 'Present', 'A' => 'Absent', 'HD' => 'Half day', 'L' => 'Leave'][$ar['status']]) ?></b>
      <?php else: ?><span class="muted">Not checked in yet. Check-in works inside the school campus (<?= (int) $att['radius'] ?> m), <?= esc($att['from']) ?>–<?= esc($att['to']) ?>.</span><?php endif ?></p>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?php if (! $ar || ! $ar['in']): ?><button type="button" class="attB" data-k="in" style="background:var(--school);color:#fff;border:0;border-radius:12px;padding:11px 18px;font:inherit;font-weight:800;cursor:pointer">📍 Check in</button><?php endif ?>
        <?php if ($att['checkout'] && $ar && $ar['in'] && ! $ar['out']): ?><button type="button" class="attB" data-k="out" style="background:var(--surface-2,#f6efe3);color:inherit;border:1px solid var(--line,#eadfce);border-radius:12px;padding:11px 18px;font:inherit;font-weight:800;cursor:pointer">Check out</button><?php endif ?>
        <span class="muted" id="attMsg" style="align-self:center;font-size:13px"></span>
      </div>
    <?php endif ?>
  </section>
  <?php endif ?>
  <a class="cd noprint" href="<?= esc($base . '/staff/leave', 'attr') ?>" style="display:flex;justify-content:space-between;gap:10px;align-items:center;text-decoration:none;color:inherit">
    <span><b style="display:block;font-size:15px">My leave</b><small class="muted"><?= esc(implode(' · ', array_map(static fn ($x) => $x[0] . ' ' . $x[1], $lv['bal']))) ?: 'Apply for leave' ?><?= $lv['pending'] ? ' · <b style="color:#B45309">' . $lv['pending'] . ' waiting for approval</b>' : '' ?><?= $lv['next'] ? ' · next: ' . esc($lv['next']) : '' ?></small></span>
    <span style="background:var(--surface-2,#f6efe3);border:1px solid var(--line,#eadfce);border-radius:12px;padding:9px 14px;font-weight:700;font-size:13px;white-space:nowrap">Apply</span>
  </a>
<?php if (! $v || (! $total && ! $covers)): ?>
  <?php if ($teaching): ?><section class="cd"><h2>My timetable</h2><p class="muted"><?= $v ? 'You have no class periods in the timetable.' : 'The school hasn’t published the timetable yet.' ?></p></section><?php endif ?>
<?php else: ?>
  <section class="kp">
    <div><small>Periods a week</small><b><?= $total ?></b></div>
    <div><small>Today</small><b><?= count($week[$today] ?? []) + count($todayCovers) ?></b></div>
    <div><small>Cover duties (7 days)</small><b><?= count($covers) ?></b></div>
  </section>
  <?php if ($diary['today'] || $diary['late']): ?>
  <a class="cd noprint" href="<?= esc($base . '/staff/diary', 'attr') ?>" style="display:flex;justify-content:space-between;gap:10px;align-items:center;text-decoration:none;color:inherit;border-color:<?= $diary['late'] ? 'color-mix(in srgb,var(--c-orange) 55%,var(--line))' : 'var(--line)' ?>">
    <span><b style="display:block;font-size:15px">Class diary</b><small class="muted"><?= $diary['filled'] ?> of <?= $diary['today'] ?> periods filled today<?= $diary['late'] ? ' · <b style="color:var(--c-orange)">' . $diary['late'] . ' from earlier days not filled</b>' : '' ?></small></span>
    <span style="background:var(--school);color:#fff;border-radius:12px;padding:9px 14px;font-weight:700;font-size:13px;white-space:nowrap">Fill periods</span>
  </a>
  <?php endif ?>
  <section class="cd">
    <h2>Today <small><?= date('l, d M Y') ?></small></h2>
    <?php if ($onLeave): ?><div class="note" style="margin-bottom:10px">You are on leave today<?= $onLeave['periods'] ? ' (periods ' . esc($onLeave['periods']) . ')' : '' ?>. Your periods are covered by others.</div><?php endif ?>
    <?php if (! isset($plans[$today])): ?><p class="muted">No school today.</p><?php else: ?>
    <div class="sl" id="tl">
      <?php foreach ($plans[$today] as $s): $p = $s['period_no'] ? (int) $s['period_no'] : null; ?>
        <?php if (! $p): ?><div class="si br" data-s="<?= $s['start'] ?>" data-e="<?= $s['end'] ?>"><div class="tm"><?= $fmt($s['start']) ?></div><div class="w"><b><?= esc($s['name']) ?></b></div></div><?php continue; endif ?>
        <?php $c = $week[$today][$p] ?? null; $cv = $coverAt[$p] ?? null; $away = $c && array_key_exists($p, $coveredMine); ?>
        <div class="si<?= $cv ? ' cover' : (! $c ? ' free' : '') ?><?= $away ? ' away' : '' ?>" data-s="<?= $s['start'] ?>" data-e="<?= $s['end'] ?>"><div class="tm"><b>P<?= $p ?></b><?= $fmt($s['start']) ?></div>
          <div class="w"><?php if ($cv): ?><b>Class <?= esc($labels[$cv['section_id']] ?? '') ?> · <?= esc($sub($cv['subject_id'])) ?><span class="tag">COVER</span></b><small>For <?= esc($cv['absent'] ?? '') ?><?= $cv['note'] ? ' · ' . esc($cv['note']) : '' ?></small>
          <?php elseif ($c && ! empty($c['opt'])): ?><b><?= esc($c['opt']) ?> · <?= esc($c['with']) ?> students</b><small>In <?= esc($c['room'] ?: $labels[$c['sec']] ?? '') ?><?= $away ? ' · covered by ' . esc($coveredMine[$p] ?: 'no one') : '' ?></small>
          <?php elseif ($c): ?><b>Class <?= esc($labels[$c['sec']] ?? '') ?> · <?= esc($sub($c['sub'])) ?></b><?= $away ? '<small>Covered by ' . esc($coveredMine[$p] ?: 'no one') . '</small>' : '' ?>
          <?php else: ?><b>Free</b><?php endif ?></div></div>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </section>
  <?php $later = array_values(array_filter($covers, static fn ($c) => $c['date'] !== date('Y-m-d'))); if ($later): ?>
  <section class="cd"><h2>Coming cover duties</h2><div class="ls"><?php foreach ($later as $c): ?><div><span><b><?= date('D d M', strtotime($c['date'])) ?></b> · P<?= (int) $c['period_no'] ?> · Class <?= esc($labels[$c['section_id']] ?? '') ?> <?= esc($sub($c['subject_id'])) ?></span><span class="muted">for <?= esc($c['absent'] ?? '') ?></span></div><?php endforeach ?></div></section>
  <?php endif ?>
  <section class="cd">
    <h2>My week <small><?= esc($v['name']) ?></small></h2>
    <div class="wk"><table><thead><tr><th></th><?php $mp = 0; foreach ($plans as $pl) { foreach ($pl as $s) { $mp = max($mp, (int) $s['period_no']); } } for ($i = 1; $i <= $mp; $i++): ?><th>P<?= $i ?></th><?php endfor ?></tr></thead><tbody>
    <?php foreach ($days as $d): $per = array_map('intval', array_column(array_filter($plans[$d], static fn ($s) => $s['type'] === 'Period'), 'period_no')); ?><tr><td class="d"><?= Timetable::SHORT[$d] ?> <small class="muted"><?= count($week[$d] ?? []) ?></small></td>
      <?php for ($i = 1; $i <= $mp; $i++): $c = $week[$d][$i] ?? null; ?><td class="<?= $d === $today ? 't' : '' ?>"><?= ! in_array($i, $per, true) ? '' : ($c ? (! empty($c['opt']) ? '<b>' . esc($c['opt']) . '</b><small>' . esc($c['with']) . '</small>' : '<b>' . esc($labels[$c['sec']] ?? '') . '</b><small>' . esc($c['sub'] ? ($subjects[$c['sub']]['short_name'] ?: $subjects[$c['sub']]['name']) : '') . '</small>') : '<small>—</small>') ?></td><?php endfor ?></tr>
    <?php endforeach ?></tbody></table></div>
  </section>
  <?php if ($leaves): ?><section class="cd"><h2>My leave days</h2><div class="ls"><?php foreach ($leaves as $l): ?><div><span><b><?= date('D d M', strtotime($l['date'])) ?></b> <?= $l['periods'] ? '· periods ' . esc($l['periods']) : '· whole day' ?></span><span class="muted"><?= esc($l['reason'] ?? '') ?></span></div><?php endforeach ?></div></section><?php endif ?>
<?php endif ?>
</main>
<script src="<?= base_url('assets/ewt-ui.js') ?>"></script>
<script>
(function () {
  var n = new Date(), hm = ('0' + n.getHours()).slice(-2) + ':' + ('0' + n.getMinutes()).slice(-2);
  document.querySelectorAll('#tl .si').forEach(function (s) { if (s.dataset.s <= hm && hm < s.dataset.e) s.classList.add('now'); });
  document.getElementById('out').addEventListener('click', function (e) { e.preventDefault(); var h = this.href; EwtUI.confirm({ title: 'Sign out?', text: 'You will need to sign in again.', confirmText: 'Sign out' }).then(function (ok) { if (ok) location.href = h; }); });
  <?php foreach (['success', 'error', 'info'] as $t): if (session()->getFlashdata($t)): ?>EwtUI.notify.<?= $t ?>(<?= json_encode(session()->getFlashdata($t)) ?>);<?php endif; endforeach ?>
})();
</script>
<script>
(function () {   // self check-in: the phone's location goes to the server, which checks the campus radius
  document.querySelectorAll('.attB').forEach(function (b) {
    b.onclick = function () {
      var msg = document.getElementById('attMsg');
      if (!navigator.geolocation) { EwtUI.notify.error('This browser cannot read your location.'); return; }
      b.disabled = true; msg.textContent = 'Finding your location…';
      navigator.geolocation.getCurrentPosition(function (p) {
        var fd = new FormData(), n = document.querySelector('meta[name=csrf-name]').content, h = document.querySelector('meta[name=csrf-hash]');
        fd.append('kind', b.dataset.k); fd.append('lat', p.coords.latitude); fd.append('lng', p.coords.longitude); fd.append('accuracy', p.coords.accuracy); fd.append(n, h.content);
        fetch(<?= json_encode($base . '/staff/attendance/check') ?>, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
          if (j.csrf) h.content = j.csrf; b.disabled = false; msg.textContent = '';
          if (j.error) return EwtUI.notify.error(j.error);
          EwtUI.notify.success(j.message); setTimeout(function () { location.reload(); }, 900);
        }).catch(function () { b.disabled = false; msg.textContent = ''; EwtUI.notify.error('Could not reach the school server.'); });
      }, function (e) { b.disabled = false; msg.textContent = ''; EwtUI.notify.error(e.code === 1 ? 'Allow location for this site to check in.' : 'Could not read your location. Turn on GPS and try again.'); }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    };
  });
})();
</script>
<script>
(function () {   // unread staff-chat messages on the Chat button
  var n = document.getElementById('chatN');
  function check() { fetch(<?= json_encode($base . '/staff/chat/unread') ?>, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { n.hidden = !j.unread; n.textContent = j.unread > 99 ? '99+' : j.unread; }).catch(function () {}); }
  check(); setInterval(function () { if (!document.hidden) check(); }, 30000);
})();
</script>
</body>
</html>
