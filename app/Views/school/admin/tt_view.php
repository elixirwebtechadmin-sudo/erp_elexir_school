<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Timetable;
$J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
// columns: the slots of the longest day, in order
$longest = $days ? array_reduce($days, static fn ($c, $d) => $c === null || count($plans[$d]) > count($plans[$c]) ? $d : $c) : null;
$cols    = $longest ? array_map(static fn ($s) => ['type' => $s['type'], 'name' => $s['name'], 'p' => $s['period_no'] ? (int) $s['period_no'] : null, 'start' => $s['start'], 'end' => $s['end'], 'id' => (int) $s['id']], $plans[$longest]) : [];
$dayTimes = [];
foreach ($plans as $d => $pl) { foreach ($pl as $s) { $dayTimes[$d][(int) $s['id']] = [$s['start'], $s['end']]; } }
?>
<?= view('school/admin/_tt_css') ?>
<style>
.vb{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px}.vb select{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px;max-width:100%;min-width:0}
.vb .sp{flex:1}
.tw{overflow-x:auto;border:1px solid var(--line);border-radius:14px;background:var(--surface)}
.tg{border-collapse:collapse;min-width:0!important;width:100%}
.tg th,.tg td{border:1px solid var(--line);padding:6px 6px;text-align:center;font-size:12.5px;vertical-align:middle}
.tg thead th{background:var(--surface-2);font-size:11.5px;font-weight:800;white-space:nowrap}.tg thead th small{display:block;font-weight:600;color:var(--muted);font-size:10.5px}
.tg td.dh,.tg th.dh{font-weight:800;text-align:left;white-space:nowrap;background:var(--surface-2);position:sticky;left:0;z-index:1}
.tg .br{background:repeating-linear-gradient(90deg,color-mix(in srgb,var(--c-amber) 9%,var(--surface)),color-mix(in srgb,var(--c-amber) 9%,var(--surface)) 6px,var(--surface) 6px,var(--surface) 8px);color:var(--muted);font-size:11px;font-weight:700;writing-mode:vertical-rl;transform:rotate(180deg);padding:4px 2px;min-width:22px;max-width:28px}
.tg .ev{background:color-mix(in srgb,var(--c-blue) 6%,var(--surface));color:var(--muted);font-size:11px;font-weight:700;writing-mode:vertical-rl;transform:rotate(180deg);padding:4px 2px;max-width:28px}
.tg th.vh{width:26px;max-width:26px;padding:4px 2px}.tg th.vh small{writing-mode:vertical-rl;transform:rotate(180deg);font-size:10px;white-space:nowrap;display:inline-block;max-height:64px;overflow:hidden;text-overflow:ellipsis}
.tg td.c{min-width:92px}.tg td.c b{display:block;font-size:13px}.tg td.c small{display:block;color:var(--muted);font-size:11px}
.tg td.free{color:var(--muted);font-size:11.5px}
.tg td.no{background:repeating-linear-gradient(45deg,var(--surface-2),var(--surface-2) 4px,transparent 4px,transparent 8px)}
.sum{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0 0;font-size:12.5px;color:var(--muted)}.sum b{color:var(--ink)}
.tg td.grp{background:repeating-linear-gradient(135deg,color-mix(in srgb,var(--school) 7%,var(--surface)),color-mix(in srgb,var(--school) 7%,var(--surface)) 6px,var(--surface) 6px,var(--surface) 12px)}
.full th.dg{background:var(--school);color:#fff}.full td.c{min-width:70px;padding:4px}.full td.c b{font-size:12px}.full td.c small{font-size:10.5px}
.pr-head{display:none}
@media print{
  .sidebar,.topbar,.page-head,.vb,.no-print,header.top,nav.side,.ewt-toast-wrap{display:none!important}
  body,main,.content,.card{background:#fff!important;box-shadow:none!important;border:0!important;padding:0!important;margin:0!important}
  .tw{overflow:visible;border:0}.tg th,.tg td{border:1px solid #999!important;font-size:10.5px;padding:3px}
  .pr-head{display:block;margin:0 0 8px}.pr-head h2{margin:0;font-size:16px}.pr-head small{color:#555}
  .pg{page-break-after:always;break-after:page}.pg:last-child{page-break-after:auto;break-after:auto}
  @page{size:A4 landscape;margin:10mm}
}
</style>
<section class="page-head">
  <div><h1><?= esc($title) ?></h1><p><?= $v ? ($v['status'] === 'Applied' ? 'The timetable in use.' : 'Showing “' . esc($v['name']) . '” (not the one in use).') : 'No timetable is in use yet.' ?> Print one, or all at once (one per page).</p></div>
</section>
<?php if (! $v): ?>
  <div class="card empty" style="padding:24px">No timetable has been applied yet. <a href="<?= esc($base . '/tt/versions', 'attr') ?>">Generate one</a> and press Apply.</div>
<?php else: ?>
<div class="vb no-print">
  <select id="ver" aria-label="Timetable"><?php foreach ($all as $a): ?><option value="<?= $a['id'] ?>"<?= (int) $a['id'] === (int) $v['id'] ? ' selected' : '' ?>><?= esc($a['name']) ?><?= $a['status'] === 'Applied' ? ' (in use)' : '' ?></option><?php endforeach ?></select>
  <?php if ($kind === 'class'): ?><select id="pick" aria-label="Class"><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?></select>
  <?php elseif ($kind === 'teacher'): ?><select id="pick" aria-label="Teacher"><?php foreach ($teachers as $id => $t): ?><option value="<?= $id ?>"><?= esc($t['name']) ?></option><?php endforeach ?></select><?php endif ?>
  <span class="sp"></span>
  <a class="btn btn-ghost" href="<?= esc($base . '/tt/editor/' . $v['id'], 'attr') ?>"><?= ic('edit') ?>Edit</a>
  <button type="button" class="btn btn-ghost" id="pr1"><?= ic('print') ?>Print</button>
  <?php if ($kind !== 'school'): ?><button type="button" class="btn btn-ghost" id="prAll"><?= ic('print') ?>Print all <?= $kind === 'class' ? 'classes' : 'teachers' ?></button><?php endif ?>
</div>
<section class="card"><div id="out"></div></section>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if ($v): ?>
<script>
(function () {
  var esc = EwtUI.escape, $ = function (s) { return document.querySelector(s); }, kind = <?= $J($kind) ?>, school = <?= $J($school['name']) ?>, vname = <?= $J($v['name']) ?>;
  var SHORT = <?= $J(Timetable::SHORT) ?>, DAYS = <?= $J(array_values($days)) ?>, COLS = <?= $J($cols) ?>, DT = <?= $J((object) $dayTimes) ?>, PBD = <?= $J((object) $pbd) ?>;
  var SECS = <?= $J(array_map(static fn ($s) => ['id' => (int) $s['id'], 'label' => $s['label']], $sections)) ?>, SUB = <?= $J(array_map(static fn ($s) => ['n' => $s['name'], 'sh' => $s['short_name'] ?: $s['name']], $subjects)) ?>;
  var T = <?= $J(array_map(static fn ($t) => $t['name'], $teachers)) ?>, G = <?= $J((object) $grid) ?>, CT = <?= $J((object) $ct) ?>, MAXP = <?= (int) $maxP ?>;
  var GR = <?= $J((object) $groups) ?>;   // combined periods
  var short = function (n) { var p = String(n || '').split(' '); return p.length > 1 ? p[0] + ' ' + p[p.length - 1][0] + '.' : (n || ''); };
  var lab = {}; SECS.forEach(function (s) { lab[s.id] = s.label; });
  var fmt = function (t) { if (!t) return ''; var a = t.split(':'), h = +a[0], m = a[1]; return (h % 12 || 12) + ':' + m + (h >= 12 ? ' PM' : ' AM'); };
  var cell = function (s, d, p) { return G[s] && G[s][d] && G[s][d][p] || null; };
  var has = function (d, p) { return (PBD[d] || []).indexOf(+p) >= 0; };
  // teacher -> day -> period -> {a: what, b: where}; a combined period counts once for each option teacher
  var byT = {}, gSeen = {}, putT = function (t, d, p, x) { byT[t] = byT[t] || {}; byT[t][d] = byT[t][d] || {}; byT[t][d][p] = x; };
  Object.keys(G).forEach(function (s) { Object.keys(G[s]).forEach(function (d) { Object.keys(G[s][d]).forEach(function (p) { var c = G[s][d][p];
    if (c.g) { var g = GR[c.g]; if (!g || gSeen[c.g + '@' + d + '-' + p]) return; gSeen[c.g + '@' + d + '-' + p] = 1;
      g.opts.forEach(function (o) { if (o.t) putT(o.t, d, p, { a: o.name + ' · ' + g.secs.map(function (x) { return lab[x]; }).join('+'), b: o.room ? 'in ' + o.room : g.short, g: 1 }); }); return; }
    if (c.t) putT(c.t, d, p, { a: lab[s] || '', b: c.s ? (SUB[c.s] || {}).sh : '' }); }); }); });
  var gCell = function (c, compact) { var g = GR[c.g] || { short: 'Combined', opts: [] };
    return '<td class="c grp" title="' + esc((g.name || '') + ': ' + g.opts.map(function (o) { return o.name + ' · ' + (T[o.t] || 'no teacher') + (o.room ? ' · ' + o.room : ''); }).join('; ')) + '"><b>⇄ ' + esc(g.short) + '</b>' +
      (compact ? '<small>' + esc(g.opts.map(function (o) { return o.name; }).join('/')) + '</small>' : g.opts.map(function (o) { return '<small>' + esc(o.name + ' · ' + short(T[o.t] || '–') + (o.room ? ' · ' + o.room : '')) + '</small>'; }).join('')) + '</td>'; };
  var head = function () { return '<thead><tr><th class="dh">Day</th>' + COLS.map(function (c) { return c.p ? '<th>P' + c.p + '<small>' + fmt(c.start) + '</small></th>' : '<th class="vh" title="' + esc(c.name) + '"><small>' + esc(c.name) + '</small></th>'; }).join('') + '</tr></thead>'; };
  var week = function (fill) {
    return '<div class="tw"><table class="tg">' + head() + '<tbody>' + DAYS.map(function (d, di) { return '<tr><td class="dh">' + SHORT[d] + '</td>' + COLS.map(function (c) {
      if (!c.p) { if (di) return ''; return '<td rowspan="' + DAYS.length + '" class="' + (c.type === 'Short Break' || c.type === 'Lunch' ? 'br' : 'ev') + '">' + esc(c.name) + ' · ' + fmt(c.start) + '</td>'; }
      if (!has(d, c.p)) return '<td class="no"></td>';
      return fill(d, c.p); }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
  };
  var classTT = function (s) { var n = 0, subs = {};
    var h = week(function (d, p) { var c = cell(s, d, p); if (!c) return '<td class="c free">Free</td>'; n++; if (c.g) { var k = 'g' + c.g; subs[k] = (subs[k] || 0) + 1; return gCell(c, false); } if (c.s) subs[c.s] = (subs[c.s] || 0) + 1; return '<td class="c"><b>' + esc(c.s ? (SUB[c.s] || {}).sh : 'Duty') + '</b><small>' + esc(c.t ? T[c.t] || '' : '') + '</small></td>'; });
    return '<div class="pg"><div class="pr-head"><h2>' + esc(school) + ' · Class ' + esc(lab[s]) + '</h2><small>' + esc(vname) + (CT[s] ? ' · Class teacher: ' + esc(T[CT[s]] || '') : '') + '</small></div>' + h +
      '<div class="sum">' + (CT[s] ? '<span>Class teacher: <b>' + esc(T[CT[s]] || '') + '</b></span>' : '') + '<span><b>' + n + '</b> periods a week</span>' + Object.keys(subs).map(function (x) { return '<span>' + esc(x[0] === 'g' ? '⇄ ' + ((GR[x.slice(1)] || {}).name || '') : (SUB[x] || {}).n || '') + ' <b>' + subs[x] + '</b></span>'; }).join('') + '</div></div>'; };
  var teacherTT = function (t) { var n = 0, per = {};
    var h = week(function (d, p) { var x = byT[t] && byT[t][d] && byT[t][d][p]; if (!x) return '<td class="c free">—</td>'; n++; per[d] = (per[d] || 0) + 1; return '<td class="c' + (x.g ? ' grp' : '') + '"><b>' + (x.g ? '⇄ ' : '') + esc(x.a) + '</b><small>' + esc(x.b || '') + '</small></td>'; });
    var ctOf = Object.keys(CT).filter(function (s) { return +CT[s] === +t; }).map(function (s) { return lab[s]; });
    return '<div class="pg"><div class="pr-head"><h2>' + esc(school) + ' · ' + esc(T[t] || '') + '</h2><small>' + esc(vname) + (ctOf.length ? ' · Class teacher of ' + esc(ctOf.join(', ')) : '') + '</small></div>' + h +
      '<div class="sum"><span><b>' + n + '</b> periods a week</span>' + DAYS.map(function (d) { return '<span>' + SHORT[d] + ' <b>' + (per[d] || 0) + '</b></span>'; }).join('') + (ctOf.length ? '<span>Class teacher of <b>' + esc(ctOf.join(', ')) + '</b></span>' : '') + '</div></div>'; };
  var schoolTT = function () {
    var ps = []; for (var p = 1; p <= MAXP; p++) ps.push(p);
    return '<div class="pr-head"><h2>' + esc(school) + ' · Full school timetable</h2><small>' + esc(vname) + '</small></div><div class="tw"><table class="tg full"><thead><tr><th class="dh" rowspan="2">Class</th>' + DAYS.map(function (d) { return '<th class="dg" colspan="' + ps.length + '">' + SHORT[d] + '</th>'; }).join('') + '</tr><tr>' +
      DAYS.map(function () { return ps.map(function (p) { return '<th>P' + p + '</th>'; }).join(''); }).join('') + '</tr></thead><tbody>' +
      SECS.map(function (s) { return '<tr><td class="dh">' + esc(s.label) + '</td>' + DAYS.map(function (d) { return ps.map(function (p) { if (!has(d, p)) return '<td class="no"></td>'; var c = cell(s.id, d, p); if (c && c.g) return gCell(c, true); return c ? '<td class="c" title="' + esc(((SUB[c.s] || {}).n || '') + ' · ' + (T[c.t] || '')) + '"><b>' + esc(c.s ? (SUB[c.s] || {}).sh : '–') + '</b><small>' + esc(c.t ? (T[c.t] || '').split(' ')[0] : '') + '</small></td>' : '<td class="c free">·</td>'; }).join(''); }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
  };
  var show = function (all) {
    if (kind === 'school') $('#out').innerHTML = schoolTT();
    else if (all) $('#out').innerHTML = (kind === 'class' ? SECS.map(function (s) { return classTT(s.id); }) : Object.keys(T).filter(function (t) { return byT[t]; }).map(teacherTT)).join('');
    else $('#out').innerHTML = kind === 'class' ? classTT(+$('#pick').value) : teacherTT(+$('#pick').value);
  };
  var q = new URLSearchParams(location.search);
  if ($('#pick') && q.get('id')) $('#pick').value = q.get('id');
  if ($('#pick')) $('#pick').onchange = function () { show(false); var u = new URL(location.href); u.searchParams.set('id', this.value); history.replaceState(null, '', u); };
  $('#ver').onchange = function () { var u = new URL(location.href); u.searchParams.set('v', this.value); location.href = u; };
  $('#pr1').onclick = function () { show(false); window.print(); };
  if ($('#prAll')) $('#prAll').onclick = function () { show(true); setTimeout(function () { window.print(); show(false); }, 50); };
  show(false);
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
