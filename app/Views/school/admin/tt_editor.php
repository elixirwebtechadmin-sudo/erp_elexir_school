<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Timetable;
$J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<?= view('school/admin/_tt_css') ?>
<style>
.eb{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px}
.eb select,.eb .seg{min-height:38px}.eb select{border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
.seg{display:inline-flex;border:1.5px solid var(--line);border-radius:11px;overflow:hidden}.seg button{border:0;background:var(--surface);padding:0 12px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;color:var(--ink);min-height:36px}
.seg button.on{background:var(--school);color:#fff}
.eb .sp{flex:1}
.vbadge{font-size:11px;font-weight:800;padding:3px 10px;border-radius:99px}.vbadge.Applied{background:var(--c-green);color:#fff}.vbadge.Draft{background:var(--surface-2);color:var(--muted)}.vbadge.Saved{background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue)}
.days{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:10px}.days button{border:1.5px solid var(--line);background:var(--surface);border-radius:10px;padding:6px 12px;font:inherit;font-weight:700;font-size:12.5px;cursor:pointer;color:var(--ink)}
.days button.on{background:var(--school);border-color:var(--school);color:#fff}
.edstat{display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:12.5px;margin-bottom:10px}
.edstat button{all:unset;cursor:pointer;font-weight:800;padding:3px 10px;border-radius:99px}.edstat .bad{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}.edstat .warn{background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}.edstat .ok{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}
.edstat .dirty{color:var(--c-amber);font-weight:800}
.wrap{display:grid;grid-template-columns:minmax(0,1fr) 270px;gap:14px;align-items:start}@media(max-width:1100px){.wrap{grid-template-columns:1fr}}.wrap>*{min-width:0}
.edsheet{overflow:auto;max-height:72vh;border:1px solid var(--line);border-radius:14px;background:var(--surface)}
.edsheet table{border-collapse:separate;border-spacing:0;min-width:0!important;width:max-content}
.edsheet th{position:sticky;top:0;z-index:2;background:var(--surface-2);font-size:11px;font-weight:800;color:var(--muted);padding:6px 4px;text-align:center;border-bottom:1px solid var(--line);white-space:nowrap}
.edsheet th small{display:block;font-weight:600;font-size:10px}
.edsheet th.rh,.edsheet td.rh{position:sticky;left:0;z-index:1;background:var(--surface);text-align:left;padding:4px 10px;font-weight:800;font-size:12.5px;border-right:1px solid var(--line);white-space:nowrap}
.edsheet th.rh{z-index:3;background:var(--surface-2)}
.edsheet td{padding:3px;border-bottom:1px solid var(--line)}
.cl{position:relative;width:104px;height:50px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);cursor:grab;display:grid;align-content:center;gap:1px;padding:3px 6px;box-sizing:border-box;user-select:none;overflow:hidden}
.cl b{font-size:12.5px;line-height:1.15;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.cl small{font-size:10.5px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cl.free{border-style:dashed;background:var(--surface-2);cursor:default}.cl.free b{color:var(--muted);font-weight:600}
.cl.na{background:repeating-linear-gradient(45deg,var(--surface-2),var(--surface-2) 4px,transparent 4px,transparent 8px);cursor:not-allowed;border-style:dotted}
.cl.lk{box-shadow:inset 0 0 0 2px color-mix(in srgb,var(--school) 55%,transparent)}.cl .lki{position:absolute;right:4px;top:3px;font-size:10px}
.cl.clash{border-color:var(--c-red);background:color-mix(in srgb,var(--c-red) 10%,var(--surface))}
.cl.warn::after{content:"";position:absolute;left:4px;top:4px;width:7px;height:7px;border-radius:50%;background:var(--c-amber)}
.cl.hl{outline:3px solid var(--c-blue);outline-offset:-1px}.cl.dim{opacity:.35}
.cl.sel{outline:3px solid var(--school);outline-offset:-1px}.cl.over{background:color-mix(in srgb,var(--school) 14%,var(--surface));border-color:var(--school)}
.cl.drag{opacity:.4}
.cl.grp{background:repeating-linear-gradient(135deg,color-mix(in srgb,var(--school) 7%,var(--surface)),color-mix(in srgb,var(--school) 7%,var(--surface)) 6px,var(--surface) 6px,var(--surface) 12px);border-color:color-mix(in srgb,var(--school) 45%,var(--line))}
.cl.ok-drop{border-color:var(--c-green);box-shadow:inset 0 0 0 2px color-mix(in srgb,var(--c-green) 45%,transparent)}
.cl.warn-drop{border-color:var(--c-amber);box-shadow:inset 0 0 0 2px color-mix(in srgb,var(--c-amber) 45%,transparent)}
.cl.no-drop{border-color:var(--c-red);box-shadow:inset 0 0 0 2px color-mix(in srgb,var(--c-red) 35%,transparent)}
.legend{display:flex;gap:12px;flex-wrap:wrap;font-size:11.5px;color:var(--muted);margin:-4px 0 10px}.legend i{display:inline-block;width:12px;height:12px;border-radius:4px;margin-right:4px;vertical-align:-2px}
.side{display:grid;gap:12px;position:sticky;top:76px}
.box{border:1px solid var(--line);border-radius:14px;padding:12px;background:var(--surface)}.box h3{margin:0 0 8px;font-size:13.5px}
.tray{display:flex;flex-wrap:wrap;gap:6px}.tray .tk{border:1.5px solid var(--school);background:color-mix(in srgb,var(--school) 8%,var(--surface));border-radius:10px;padding:5px 8px;font-size:12px;font-weight:700;cursor:grab;user-select:none}
.tray .tk small{display:block;font-weight:600;color:var(--muted);font-size:10.5px}.tray .tk.sel{outline:3px solid var(--school)}
.ep{display:grid;gap:8px}.ep select{width:100%;min-height:36px;border:1px solid var(--line);border-radius:10px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.ep .row{display:flex;gap:6px;flex-wrap:wrap}.ep .row .btn{min-height:32px;font-size:12px;padding:0 10px}
.ep .ehint{font-size:12px;color:var(--muted)}.ep .ehint.bad{color:var(--c-red)}
.tl{display:grid;gap:3px;font-size:12px;max-height:200px;overflow:auto}.tl div{display:flex;justify-content:space-between;gap:6px}
.subcol{display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:4px;vertical-align:middle}
.issues{font-size:12px;display:grid;gap:3px;max-height:180px;overflow:auto}.issues button{all:unset;cursor:pointer;display:block}.issues button:hover{text-decoration:underline}
.issues .e{color:var(--c-red)}.issues .w{color:var(--c-amber)}
@media(max-width:600px){.cl{width:84px;height:46px}.edsheet{max-height:none}}
</style>
<section class="page-head">
  <div><h1>Timetable editor</h1><p>Drag a period onto another of the same class to swap them, or drag a lesson from “To place”. On a phone: tap a period, then tap where it should go. Tap 🔒 to lock a period so a new generate keeps it.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/tt/versions', 'attr') ?>">All timetables</a></div>
</section>
<div class="eb">
  <select id="ver" aria-label="Timetable"><?php foreach ($all as $a): ?><option value="<?= $a['id'] ?>"<?= (int) $a['id'] === (int) $v['id'] ? ' selected' : '' ?>><?= esc($a['name']) ?><?= $a['status'] === 'Applied' ? ' (in use)' : '' ?></option><?php endforeach ?></select>
  <span class="vbadge <?= $v['status'] ?>"><?= $v['status'] === 'Applied' ? 'In use' : $v['status'] ?></span>
  <span class="seg" role="group" aria-label="View"><button type="button" data-mode="day" class="on">By day</button><button type="button" data-mode="class">By class</button></span>
  <select id="secSel" aria-label="Class" hidden></select>
  <select id="tSel" aria-label="Highlight a teacher"><option value="">Highlight a teacher…</option></select>
  <button type="button" class="btn btn-ghost" id="tLock" hidden style="min-height:38px">🔒 Lock teacher</button>
  <span class="sp"></span>
  <button type="button" class="btn btn-ghost" id="undo" title="Undo (Ctrl+Z)" style="min-height:38px" disabled>↶ Undo</button>
  <button type="button" class="btn btn-ghost" id="redo" title="Redo (Ctrl+Y)" style="min-height:38px" disabled>↷ Redo</button>
  <a class="btn btn-ghost" id="regen" href="<?= esc($base . '/tt/versions?base=' . $v['id'], 'attr') ?>" style="min-height:38px" title="Make a new timetable that keeps the locked periods">Regenerate keeping locks</a>
  <button type="button" class="btn btn-brand" id="save" style="min-height:38px"><?= ic('check') ?>Save</button>
</div>
<div class="days" id="days"></div>
<div class="edstat" id="stat"></div>
<div class="legend" id="legend" hidden><span><i style="border:2px solid var(--c-green)"></i>Swap is free</span><span><i style="border:2px solid var(--c-amber)"></i>Allowed but breaks a rule</span><span><i style="border:2px solid var(--c-red)"></i>Teacher busy then (clash)</span><span>🔒 locked</span><span>⇄ combined period: its sections move together</span></div>
<div class="wrap">
  <div class="edsheet" id="sheet"></div>
  <aside class="side">
    <div class="box" id="edit"><h3>Period</h3><p class="small muted" style="margin:0">Tap a period to change its subject or teacher, lock it, or clear it.</p></div>
    <div class="box"><h3>To place <span class="small muted" id="trayFor"></span></h3><div class="tray" id="tray"></div></div>
    <div class="box"><h3>Problems</h3><div class="issues" id="issues"></div></div>
    <div class="box" id="tInfo" hidden><h3 id="tInfoN"></h3><div class="tl" id="tInfoL"></div></div>
  </aside>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var VID = <?= (int) $v['id'] ?>, SHORT = <?= $J(Timetable::SHORT) ?>, DAYS = <?= $J(array_values($days)) ?>, PBD = <?= $J((object) $pbd) ?>, TIMES = <?= $J((object) $times) ?>;
  var SECS = <?= $J(array_map(static fn ($s) => ['id' => (int) $s['id'], 'label' => $s['label'], 'cls' => (int) $s['class_id']], $sections)) ?>;
  var SUB = <?= $J(array_map(static fn ($s) => ['n' => $s['name'], 'sh' => $s['short_name'] ?: $s['name'], 'ty' => $s['type']], $subjects)) ?>;
  var T = <?= $J(array_map(static fn ($t) => $t['name'], $teachers)) ?>, TS = <?= $J((object) $ts) ?>, LOAD = <?= $J((object) $loads) ?>, ST = <?= $J((object) $st) ?>, CT = <?= $J((object) $ct) ?>;
  var BL = <?= $J($blocks) ?>, PRAC_EX = <?= $settings['practical_exclusive'] ? 'true' : 'false' ?>, MAXP = Math.max.apply(null, [0].concat(Object.keys(PBD).map(function (d) { return Math.max.apply(null, [0].concat(PBD[d])); })));
  var G = <?= $J((object) $grid) ?>;   // sec -> day -> period -> {s, t, l, g}
  var GR = <?= $J((object) $groups) ?>; // combined periods: id -> {name, short, sub, periods, secs, opts: [{name, t, sub, room}]}
  var gTs = function (g) { return ((GR[g] || {}).opts || []).map(function (o) { return o.t; }).filter(Boolean); };
  var gSecs = function (g) { return (GR[g] || {}).secs || []; };
  var teaches = function (c, t) { return !!c && (c.g ? gTs(c.g).indexOf(+t) >= 0 : +c.t === +t); };
  var mode = 'day', day = DAYS[0], sec = SECS.length ? SECS[0].id : 0, hlT = '', sel = null, traySel = null, hist = [], fut = [], dirty = false;
  var tShort = function (id) { var n = T[id] || ''; var p = n.split(' '); return p.length > 1 ? p[0] + ' ' + p[p.length - 1][0] + '.' : n; };
  var cell = function (s, d, p) { return G[s] && G[s][d] && G[s][d][p] || null; };
  var setCell = function (s, d, p, c) { G[s] = G[s] || {}; G[s][d] = G[s][d] || {}; if (c && (c.s || c.t || c.g)) G[s][d][p] = c; else delete G[s][d][p]; };
  var has = function (d, p) { return (PBD[d] || []).indexOf(+p) >= 0; };
  var blocked = function (kind, ref, d, p) { return !!(BL[kind] && BL[kind][ref] && BL[kind][ref][d] && BL[kind][ref][d][p]); };
  var secCls = {}; SECS.forEach(function (s) { secCls[s.id] = s.cls; });
  var secLab = {}; SECS.forEach(function (s) { secLab[s.id] = s.label; });
  // colours per subject (stable)
  var col = {}; Object.keys(SUB).forEach(function (k, i) { col[k] = 'hsl(' + ((i * 47) % 360) + ' 70% 45%)'; });

  /* ---------- checks ---------- */
  var check = function () {
    var busy = {}, prac = {}, tday = {}, out = { clash: {}, warn: {}, list: [] };
    var gSeen = {};
    Object.keys(G).forEach(function (s) { Object.keys(G[s]).forEach(function (d) { Object.keys(G[s][d]).forEach(function (p) { var c = G[s][d][p], k = d + '-' + p;
      var who = c.g ? (gSeen[c.g + '@' + k] ? [] : gTs(c.g)) : (c.t ? [c.t] : []), tag = c.g ? 'g' + c.g : +s; if (c.g) gSeen[c.g + '@' + k] = 1;
      who.forEach(function (t) { (busy[t] = busy[t] || {})[k] = (busy[t][k] || []).concat([tag]); tday[t] = tday[t] || {}; tday[t][d] = (tday[t][d] || 0) + 1; });
      if (PRAC_EX && !c.g && c.s && SUB[c.s] && SUB[c.s].ty === 'practical') prac[k] = (prac[k] || []).concat([+s]);
      var w = [];
      if (blocked('class', secCls[s], d, p)) w.push('class not available');
      if (c.s && blocked('subject', c.s, d, p)) w.push((SUB[c.s] || {}).n + ' not available then');
      (c.g ? gTs(c.g) : (c.t ? [c.t] : [])).forEach(function (t) { if (blocked('teacher', t, d, p)) w.push((T[t] || '') + ' not available then'); });
      if (w.length) { out.warn[s + '-' + k] = w; out.list.push({ w: 1, s: +s, d: +d, p: +p, t: secLab[s] + ' ' + SHORT[d] + ' P' + p + ': ' + w.join(', ') }); }
    }); }); });
    var tagLab = function (x) { return typeof x === 'string' ? (GR[x.slice(1)] || {}).short || 'combined' : secLab[x]; };
    var tagSecs = function (x) { return typeof x === 'string' ? gSecs(x.slice(1)) : [x]; };
    Object.keys(busy).forEach(function (t) { Object.keys(busy[t]).forEach(function (k) { var ss = busy[t][k]; if (ss.length > 1) { var dp = k.split('-');
      ss.forEach(function (x) { tagSecs(x).forEach(function (s) { out.clash[s + '-' + k] = (T[t] || '') + ' is also in ' + ss.filter(function (y) { return y !== x; }).map(tagLab).join(', '); }); });
      out.list.unshift({ e: 1, s: tagSecs(ss[0])[0], d: +dp[0], p: +dp[1], t: (T[t] || '') + ' in ' + ss.map(tagLab).join(' and ') + ', ' + SHORT[dp[0]] + ' P' + dp[1] }); } }); });
    Object.keys(prac).forEach(function (k) { var ss = prac[k]; if (ss.length > 1) { var dp = k.split('-'); ss.forEach(function (s) { (out.warn[s + '-' + k] = out.warn[s + '-' + k] || []).push('practical also in ' + ss.filter(function (x) { return x !== s; }).map(function (x) { return secLab[x]; }).join(', ')); });
      out.list.push({ w: 1, s: ss[0], d: +dp[0], p: +dp[1], t: 'Two practicals at once: ' + ss.map(function (x) { return secLab[x]; }).join(', ') + ', ' + SHORT[dp[0]] + ' P' + dp[1] }); } });
    Object.keys(tday).forEach(function (t) { var mx = (TS[t] || {}).max_day || 99; Object.keys(tday[t]).forEach(function (d) { if (tday[t][d] > mx) out.list.push({ w: 1, t: (T[t] || '') + ': ' + tday[t][d] + ' periods on ' + SHORT[d] + ' (most ' + mx + ')', d: +d }); }); });
    out.tday = tday;
    return out;
  };
  /* lessons not placed yet for a section: periods a week minus what is on the sheet */
  var remaining = function (s) { var have = {}, out = [];
    Object.keys(G[s] || {}).forEach(function (d) { Object.keys(G[s][d]).forEach(function (p) { var c = G[s][d][p]; if (c.s) have[c.s] = (have[c.s] || 0) + 1; }); });
    Object.keys(LOAD[s] || {}).forEach(function (sub) { var n = (LOAD[s][sub] || 0) - (have[sub] || 0); if (n > 0) out.push({ s: +sub, n: n, t: ST[s] && ST[s][sub] ? +ST[s][sub] : null }); });
    Object.keys(GR).forEach(function (g) { if (gSecs(g).indexOf(+s) < 0) return; var n = GR[g].periods;
      Object.keys(G[s] || {}).forEach(function (d) { Object.keys(G[s][d]).forEach(function (p) { if (+G[s][d][p].g === +g) n--; }); }); if (n > 0) out.push({ g: +g, n: n }); });
    return out; };

  /* ---------- drawing ---------- */
  var cellHtml = function (s, d, p, chk) {
    if (!has(d, p)) return '<td><div class="cl na" title="No period ' + p + ' on ' + SHORT[d] + '"></div></td>';
    var c = cell(s, d, p), k = s + '-' + d + '-' + p, cls = ['cl'], tip = [];
    if (!c) { cls.push('free'); if (blocked('class', secCls[s], d, p)) cls.push('na'); }
    else { if (c.l) cls.push('lk'); if (chk.clash[k]) { cls.push('clash'); tip.push(chk.clash[k]); } if (chk.warn[k]) { cls.push('warn'); tip.push(chk.warn[k].join('; ')); } }
    if (hlT) cls.push(c && teaches(c, hlT) ? 'hl' : 'dim');
    if (sel && sel.s === s && sel.d === d && sel.p === p) cls.push('sel');
    if (c && c.g) cls.push('grp');
    var gr = c && c.g ? GR[c.g] || { short: 'Combined', opts: [], secs: [] } : null;
    var body = !c ? '<b>Free</b>' : gr ? '<b style="border-left:3px solid var(--school);padding-left:4px">⇄ ' + esc(gr.short) + '</b><small>' + esc(gr.opts.map(function (o) { return o.name; }).join(' / ')) + '</small>' + (c.l ? '<span class="lki" aria-label="locked">🔒</span>' : '')
      : '<b style="border-left:3px solid ' + (col[c.s] || 'var(--muted)') + ';padding-left:4px">' + esc(c.s ? (SUB[c.s] || {}).sh || '?' : 'Duty') + '</b><small>' + (c.t ? esc(tShort(c.t)) : '<span style="color:var(--c-red)">no teacher</span>') + '</small>' + (c.l ? '<span class="lki" aria-label="locked">🔒</span>' : '');
    var title = (!c ? 'Free' : gr ? gr.name + ' (with ' + gr.secs.filter(function (x) { return +x !== +s; }).map(function (x) { return secLab[x]; }).join(', ') + '): ' + gr.opts.map(function (o) { return o.name + ' · ' + (T[o.t] || 'no teacher') + (o.room ? ' · ' + o.room : ''); }).join('; ')
      : ((SUB[c.s] || {}).n || 'Period') + (c.t ? ' · ' + (T[c.t] || '') : '')) + ' · ' + secLab[s] + ' ' + SHORT[d] + ' P' + p + (tip.length ? ' — ' + tip.join(' · ') : '');
    return '<td><div class="' + cls.join(' ') + '" data-s="' + s + '" data-d="' + d + '" data-p="' + p + '" draggable="' + (c && !c.l ? 'true' : 'false') + '" tabindex="0" role="button" title="' + esc(title) + '" aria-label="' + esc(title) + '">' + body + '</div></td>';
  };
  var draw = function () {
    var chk = check(), h = '';
    if (mode === 'day') {
      var ps = []; for (var p = 1; p <= MAXP; p++) ps.push(p);
      h = '<table><thead><tr><th class="rh">Class</th>' + ps.map(function (p) { var t = (TIMES[day] || {})[p]; return '<th>P' + p + (t ? '<small>' + t[0] + '</small>' : '') + '</th>'; }).join('') + '</tr></thead><tbody>' +
        SECS.map(function (s) { return '<tr><td class="rh">' + esc(s.label) + '</td>' + ps.map(function (p) { return cellHtml(s.id, day, p, chk); }).join('') + '</tr>'; }).join('') + '</tbody></table>';
    } else {
      var ps2 = []; for (var q = 1; q <= MAXP; q++) ps2.push(q);
      h = '<table><thead><tr><th class="rh">' + esc(secLab[sec] || '') + '</th>' + ps2.map(function (p) { return '<th>P' + p + '</th>'; }).join('') + '</tr></thead><tbody>' +
        DAYS.map(function (d) { return '<tr><td class="rh">' + SHORT[d] + '</td>' + ps2.map(function (p) { return cellHtml(sec, d, p, chk); }).join('') + '</tr>'; }).join('') + '</tbody></table>';
    }
    var sc = $('#sheet'), sl = sc.scrollLeft, st = sc.scrollTop; sc.innerHTML = h; sc.scrollLeft = sl; sc.scrollTop = st;
    $('#days').innerHTML = mode === 'day' ? DAYS.map(function (d) { return '<button type="button" data-day="' + d + '" class="' + (d === day ? 'on' : '') + '">' + SHORT[d] + '</button>'; }).join('') : '';
    // status
    var e = chk.list.filter(function (x) { return x.e; }).length, w = chk.list.length - e, left = 0; SECS.forEach(function (s) { remaining(s.id).forEach(function (r) { left += r.n; }); });
    $('#stat').innerHTML = (e ? '<button class="bad" data-jump="e">✕ ' + e + ' clash' + (e === 1 ? '' : 'es') + '</button>' : '<span class="ok" style="font-weight:800;padding:3px 10px;border-radius:99px">✓ No clashes</span>') +
      (w ? '<button class="warn" data-jump="w">! ' + w + ' warning' + (w === 1 ? '' : 's') + '</button>' : '') + (left ? '<span class="warn" style="font-weight:800;padding:3px 10px;border-radius:99px">' + left + ' to place</span>' : '') + (dirty ? '<span class="dirty">● Not saved</span>' : '');
    $('#issues').innerHTML = chk.list.slice(0, 40).map(function (x, i) { return '<button type="button" class="' + (x.e ? 'e' : 'w') + '" data-issue="' + i + '">' + (x.e ? '✕ ' : '! ') + esc(x.t) + '</button>'; }).join('') || '<span class="small muted">None</span>';
    $('#issues')._list = chk.list;
    drawTray(); drawEdit(chk); drawTeacher(chk);
    $('#undo').disabled = !hist.length; $('#redo').disabled = !fut.length;
    if (sel && cell(sel.s, sel.d, sel.p) && !cell(sel.s, sel.d, sel.p).l) markTargets(sel, null); else if (traySel) markTargets(null, traySel); else $('#legend').hidden = true;
  };
  var drawTray = function () {
    var s = mode === 'class' ? sec : (sel ? sel.s : null);
    $('#trayFor').textContent = s ? '· ' + secLab[s] : '';
    if (!s) { $('#tray').innerHTML = '<span class="small muted">Tap a period of a class (or switch to By class) to see its lessons still to place.</span>'; return; }
    var r = remaining(s);
    $('#tray').innerHTML = r.map(function (x) { if (x.g) return '<span class="tk' + (traySel && traySel.g === x.g ? ' sel' : '') + '" draggable="true" data-tray="g' + x.g + '" data-sec="' + s + '" data-g="' + x.g + '" role="button" tabindex="0" title="Goes into ' + esc(gSecs(x.g).map(function (y) { return secLab[y]; }).join(' + ')) + ' at once">⇄ ' + esc(GR[x.g].short) + ' × ' + x.n + '<small>' + esc(gSecs(x.g).map(function (y) { return secLab[y]; }).join(' + ')) + '</small></span>';
      return '<span class="tk' + (traySel && traySel.sec === s && traySel.s === x.s ? ' sel' : '') + '" draggable="true" data-tray="' + x.s + '" data-sec="' + s + '" data-t="' + (x.t || '') + '" role="button" tabindex="0">' + esc((SUB[x.s] || {}).sh || '?') + ' × ' + x.n + '<small>' + (x.t ? esc(tShort(x.t)) : 'no teacher') + '</small></span>'; }).join('') || '<span class="small muted">All lessons placed ✓</span>';
  };
  var drawEdit = function (chk) {
    var b = $('#edit');
    if (!sel) { b.innerHTML = '<h3>Period</h3><p class="small muted" style="margin:0">Tap a period to change its subject or teacher, lock it, or clear it.</p>'; return; }
    var s = sel.s, d = sel.d, p = sel.p, c = cell(s, d, p) || {}, subs = Object.keys(LOAD[s] || {});
    if (c.g) { var gr = GR[c.g] || { name: 'Combined period', opts: [], secs: [] }, k0 = s + '-' + d + '-' + p;
      b.innerHTML = '<h3>⇄ ' + esc(gr.name) + '</h3><div class="ep"><div class="ehint">' + SHORT[d] + ' P' + p + ' in ' + esc(gr.secs.map(function (x) { return secLab[x]; }).join(' + ')) + ' at once.</div>' +
        '<div class="tl">' + gr.opts.map(function (o) { return '<div><span><b>' + esc(o.name) + '</b> · ' + esc(T[o.t] || 'no teacher') + '</span><span>' + esc(o.room || '') + '</span></div>'; }).join('') + '</div>' +
        (chk.clash[k0] ? '<div class="ehint bad">✕ ' + esc(chk.clash[k0]) + '</div>' : '') + (chk.warn[k0] ? '<div class="ehint" style="color:var(--c-amber)">! ' + esc(chk.warn[k0].join('; ')) + '</div>' : '') +
        '<div class="row"><button type="button" class="btn btn-ghost" id="eLock">' + (c.l ? '🔓 Unlock' : '🔒 Lock') + '</button><button type="button" class="btn btn-ghost" id="eClr">Take out</button><button type="button" class="btn btn-ghost" id="eDone">Done</button></div>' +
        '<div class="ehint">Tap another period of ' + esc(secLab[s]) + ' to move it there: all its sections move together.</div></div>';
      $('#eLock').onclick = function () { var on = c.l ? 0 : 1; change(function () { gr.secs.forEach(function (x) { var o = cell(x, d, p); if (o && +o.g === +c.g) o.l = on; }); }); };
      $('#eClr').onclick = function () { change(function () { gr.secs.forEach(function (x) { var o = cell(x, d, p); if (o && +o.g === +c.g) setCell(x, d, p, null); }); }); sel = null; draw(); };
      $('#eDone').onclick = function () { sel = null; draw(); };
      return; }
    var free = function (t) { var busyIn = null; Object.keys(G).forEach(function (x) { if (+x !== s) { var o = cell(x, d, p); if (o && teaches(o, t)) busyIn = o.g ? (GR[o.g] || {}).short : secLab[x]; } }); return busyIn; };
    var topts = Object.keys(T).map(function (t) { var b2 = free(t), na = blocked('teacher', t, d, p); return [t, b2, na]; }).sort(function (a, b2) { return (!!a[1] + !!a[2]) - (!!b2[1] + !!b2[2]) || (T[a[0]] > T[b2[0]] ? 1 : -1); });
    var k = s + '-' + d + '-' + p;
    b.innerHTML = '<h3>' + esc(secLab[s]) + ' · ' + SHORT[d] + ' P' + p + ((TIMES[d] || {})[p] ? ' <span class="small muted">' + TIMES[d][p][0] + '–' + TIMES[d][p][1] + '</span>' : '') + '</h3><div class="ep">' +
      '<label class="small muted" for="eSub">Subject</label><select id="eSub"><option value="">— Free period —</option>' + subs.map(function (x) { return '<option value="' + x + '"' + (+c.s === +x ? ' selected' : '') + '>' + esc((SUB[x] || {}).n || x) + '</option>'; }).join('') + '</select>' +
      '<label class="small muted" for="eT">Teacher</label><select id="eT"><option value="">— No teacher —</option>' + topts.map(function (o) { return '<option value="' + o[0] + '"' + (+c.t === +o[0] ? ' selected' : '') + '>' + esc(T[o[0]]) + (o[1] ? ' — busy in ' + esc(o[1]) : o[2] ? ' — not available' : ' — free') + '</option>'; }).join('') + '</select>' +
      (chk.clash[k] ? '<div class="ehint bad">✕ ' + esc(chk.clash[k]) + '</div>' : '') + (chk.warn[k] ? '<div class="ehint" style="color:var(--c-amber)">! ' + esc(chk.warn[k].join('; ')) + '</div>' : '') +
      '<div class="row"><button type="button" class="btn btn-ghost" id="eLock">' + (c.l ? '🔓 Unlock' : '🔒 Lock') + '</button><button type="button" class="btn btn-ghost" id="eClr">Clear</button><button type="button" class="btn btn-ghost" id="eDone">Done</button></div>' +
      '<div class="ehint">Then tap another period of ' + esc(secLab[s]) + ' to swap them.</div></div>';
    $('#eSub').onchange = function () { var v = +this.value || null; change(function () { var o = cell(s, d, p) || {}; var t = v ? (o.t && +o.s === v ? o.t : (ST[s] && ST[s][v] ? +ST[s][v] : o.t || null)) : null; setCell(s, d, p, v ? { s: v, t: t, l: o.l || 0 } : null); }); };
    $('#eT').onchange = function () { var v = +this.value || null; change(function () { var o = cell(s, d, p) || {}; setCell(s, d, p, { s: o.s || null, t: v, l: o.l || 0 }); }); };
    $('#eLock').onclick = function () { var o = cell(s, d, p); if (!o) { U.notify.info('A free period has nothing to lock.'); return; } change(function () { o.l = o.l ? 0 : 1; }); };
    $('#eClr').onclick = function () { change(function () { setCell(s, d, p, null); }); };
    $('#eDone').onclick = function () { sel = null; draw(); };
  };
  var drawTeacher = function (chk) {
    $('#tLock').hidden = !hlT; $('#tInfo').hidden = !hlT; if (!hlT) return;
    var n = 0, per = chk.tday[hlT] || {}, locked = 0, total = 0;
    var seenG = {};
    Object.keys(G).forEach(function (s) { Object.keys(G[s]).forEach(function (d) { Object.keys(G[s][d]).forEach(function (p) { var c = G[s][d][p]; if (!teaches(c, hlT)) return; if (c.g) { if (seenG[c.g + '@' + d + '-' + p]) return; seenG[c.g + '@' + d + '-' + p] = 1; } total++; if (c.l) locked++; }); }); });
    $('#tInfoN').textContent = T[hlT] + ' · ' + total + ' periods';
    $('#tInfoL').innerHTML = DAYS.map(function (d) { return '<div><span>' + SHORT[d] + '</span><b>' + (per[d] || 0) + ' / ' + ((TS[hlT] || {}).max_day || '–') + '</b></div>'; }).join('');
    $('#tLock').textContent = locked === total && total ? '🔓 Unlock teacher' : '🔒 Lock teacher';
  };

  /* ---------- changes with undo ---------- */
  var snap = function () { return JSON.stringify(G); };
  var change = function (fn) { hist.push(snap()); if (hist.length > 60) hist.shift(); fut = []; fn(); dirty = true; draw(); };
  $('#undo').onclick = function () { if (!hist.length) return; fut.push(snap()); G = JSON.parse(hist.pop()); dirty = true; draw(); };
  $('#redo').onclick = function () { if (!fut.length) return; hist.push(snap()); G = JSON.parse(fut.pop()); dirty = true; draw(); };
  document.addEventListener('keydown', function (e) { if (!(e.ctrlKey || e.metaKey) || /INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) return; var k = e.key.toLowerCase();
    if (k === 'z' && !e.shiftKey) { e.preventDefault(); $('#undo').click(); } else if (k === 'y' || (k === 'z' && e.shiftKey)) { e.preventDefault(); $('#redo').click(); } else if (k === 's') { e.preventDefault(); $('#save').click(); } });
  // sections that move when a and b swap: the section itself, plus every section of a combined period involved
  var moveSecs = function (a, b) { var ca = cell(a.s, a.d, a.p), cb = cell(b.s, b.d, b.p), out = [a.s];
    [ca, cb].forEach(function (c) { if (c && c.g) gSecs(c.g).forEach(function (x) { if (out.indexOf(+x) < 0) out.push(+x); }); }); return out; };
  var swap = function (a, b) {   // same section; a combined period takes its other sections along
    if (a.s !== b.s) { U.notify.error('Lessons move within the same class. Use the editor panel to change another class.'); return false; }
    if (!has(b.d, b.p) || !has(a.d, a.p)) return false;
    var ss = moveSecs(a, b);
    if (ss.some(function (x) { var ca = cell(x, a.d, a.p), cb = cell(x, b.d, b.p); return (ca && ca.l) || (cb && cb.l); })) { U.notify.error(ss.length > 1 ? 'Unlock the periods first (' + ss.map(function (x) { return secLab[x]; }).join(', ') + ' move together).' : 'Unlock the period first.'); return false; }
    change(function () { ss.forEach(function (x) { var ca = cell(x, a.d, a.p), cb = cell(x, b.d, b.p); setCell(x, a.d, a.p, cb ? JSON.parse(JSON.stringify(cb)) : null); setCell(x, b.d, b.p, ca ? JSON.parse(JSON.stringify(ca)) : null); }); });
    if (ss.length > 1) U.notify.info('Moved together in ' + ss.map(function (x) { return secLab[x]; }).join(' + ') + '.');
    return true;
  };
  var placeTray = function (tk, to) {   // lesson from the tray into a period (what was there goes back to the tray)
    if (tk.g) { var gs = gSecs(tk.g); if (gs.indexOf(to.s) < 0) { U.notify.error('That combined period belongs to ' + gs.map(function (x) { return secLab[x]; }).join(' + ') + '.'); return; }
      if (!has(to.d, to.p)) return; if (gs.some(function (x) { var o = cell(x, to.d, to.p); return o && o.l; })) { U.notify.error('Unlock that period in every section first.'); return; }
      var out = gs.filter(function (x) { return cell(x, to.d, to.p); }).map(function (x) { return secLab[x]; });
      traySel = null; change(function () { gs.forEach(function (x) { setCell(x, to.d, to.p, { s: GR[tk.g].sub || null, t: null, g: +tk.g, l: 0 }); }); });
      U.notify.info('Placed in ' + gs.map(function (x) { return secLab[x]; }).join(' + ') + (out.length ? '; what was there in ' + out.join(', ') + ' went back to “To place”' : '') + '.'); return; }
    if (+tk.sec !== to.s) { U.notify.error('That lesson belongs to ' + secLab[tk.sec] + '.'); return; }
    if (!has(to.d, to.p)) return; var o = cell(to.s, to.d, to.p); if (o && o.l) { U.notify.error('Unlock the period first.'); return; }
    traySel = null; change(function () { setCell(to.s, to.d, to.p, { s: +tk.s, t: tk.t ? +tk.t : null, l: 0 }); });
  };

  /* ---------- where can a period go? ---------- */
  // is teacher t busy at d-p outside the sections in ex (a section id or a list)?
  var busyElse = function (t, d, p, ex) { if (!t) return false; ex = [].concat(ex).map(Number); return Object.keys(G).some(function (x) { if (ex.indexOf(+x) >= 0) return false; return teaches(cell(x, d, p), t); }); };
  var cellTs = function (c) { return !c ? [] : c.g ? gTs(c.g) : (c.t ? [c.t] : []); };
  var ruleIssue = function (c, s, d, p) { return c && ((c.s && blocked('subject', c.s, d, p)) || cellTs(c).some(function (t) { return blocked('teacher', t, d, p); }) || blocked('class', secCls[s], d, p)); };
  // moving a (from) into b (to) and b back into a, with the sections that move along
  var swapState = function (a, b) {
    if (!has(b.d, b.p)) return 'lock';
    var ss = moveSecs(a, b), st = 'ok';
    for (var i = 0; i < ss.length; i++) { var x = ss[i], ca = cell(x, a.d, a.p), cb = cell(x, b.d, b.p);
      if ((ca && ca.l) || (cb && cb.l)) return 'lock';
      if (cellTs(ca).some(function (t) { return busyElse(t, b.d, b.p, ss); }) || cellTs(cb).some(function (t) { return busyElse(t, a.d, a.p, ss); })) return 'clash';
      if (ruleIssue(ca, x, b.d, b.p) || ruleIssue(cb, x, a.d, a.p)) st = 'warn'; }
    return st;
  };
  var trayState = function (tk, b) {
    if (tk.g) { var gs = gSecs(tk.g); if (gs.indexOf(b.s) < 0 || !has(b.d, b.p) || gs.some(function (x) { var o = cell(x, b.d, b.p); return o && o.l; })) return 'lock';
      if (gTs(tk.g).some(function (t) { return busyElse(t, b.d, b.p, gs); })) return 'clash';
      return gs.some(function (x) { return ruleIssue({ s: GR[tk.g].sub, g: +tk.g }, x, b.d, b.p); }) || gs.some(function (x) { return cell(x, b.d, b.p); }) ? 'warn' : 'ok'; }
    var cb = cell(b.s, b.d, b.p); if (+tk.sec !== b.s || !has(b.d, b.p) || (cb && cb.l)) return 'lock';
    var c = { s: +tk.s, t: tk.t ? +tk.t : null }; if (busyElse(c.t, b.d, b.p, b.s)) return 'clash'; return ruleIssue(c, b.s, b.d, b.p) ? 'warn' : 'ok'; };
  var markTargets = function (from, tk) {
    clearTargets(); var any = false;
    $$('.cl[data-s]').forEach(function (el) { var b = at(el); if (from ? b.s !== from.s || (b.d === from.d && b.p === from.p) : (tk.g ? gSecs(tk.g).indexOf(b.s) < 0 : +tk.sec !== b.s)) return;
      var st = from ? swapState(from, b) : trayState(tk, b); if (st === 'lock') return; any = true; el.classList.add(st === 'ok' ? 'ok-drop' : st === 'warn' ? 'warn-drop' : 'no-drop'); });
    $('#legend').hidden = !any;
  };
  var clearTargets = function () { $$('.cl').forEach(function (c) { c.classList.remove('ok-drop', 'warn-drop', 'no-drop', 'over'); }); $('#legend').hidden = true; };

  /* ---------- pointer: drag and drop, tap to swap ---------- */
  var at = function (el) { return { s: +el.dataset.s, d: +el.dataset.d, p: +el.dataset.p }; };
  var dragFrom = null, dragTray = null;
  $('#sheet').addEventListener('dragstart', function (e) { var el = e.target.closest('.cl[data-s]'); if (!el) return; dragFrom = at(el); dragTray = null; el.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', 'cell'); } catch (x) {}
    markTargets(dragFrom, null); });
  var tkOf = function (tk) { return tk.dataset.g ? { g: +tk.dataset.g, sec: tk.dataset.sec } : { s: tk.dataset.tray, sec: tk.dataset.sec, t: tk.dataset.t }; };
  $('#tray').addEventListener('dragstart', function (e) { var tk = e.target.closest('[data-tray]'); if (!tk) return; dragTray = tkOf(tk); dragFrom = null; try { e.dataTransfer.setData('text/plain', 'tray'); } catch (x) {} if (mode === 'day' || +tk.dataset.sec === sec) markTargets(null, dragTray); });
  document.addEventListener('dragend', function () { $$('.cl').forEach(function (c) { c.classList.remove('drag'); }); clearTargets(); });
  $('#sheet').addEventListener('dragover', function (e) { var el = e.target.closest('.cl[data-s]'); if (!el || (!dragFrom && !dragTray)) return; e.preventDefault(); $$('.cl.over').forEach(function (c) { c.classList.remove('over'); }); el.classList.add('over'); });
  $('#sheet').addEventListener('drop', function (e) { var el = e.target.closest('.cl[data-s]'); if (!el) return; e.preventDefault(); var to = at(el);
    if (dragFrom) swap(dragFrom, to); else if (dragTray) placeTray(dragTray, to); dragFrom = dragTray = null; });
  $('#sheet').addEventListener('click', function (e) {
    var el = e.target.closest('.cl[data-s]'); if (!el) return; var to = at(el);
    if (e.target.closest('.lki')) { var c0 = cell(to.s, to.d, to.p); if (c0) change(function () { c0.l = 0; }); return; }
    if (traySel) { placeTray(traySel, to); return; }
    if (sel && sel.s === to.s && !(sel.d === to.d && sel.p === to.p)) { var a = sel; sel = to; if (!swap(a, to)) draw(); return; }
    sel = (sel && sel.s === to.s && sel.d === to.d && sel.p === to.p) ? null : to; draw();
  });
  $('#sheet').addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target.closest('.cl[data-s]')) { e.preventDefault(); e.target.click(); } });
  $('#tray').addEventListener('click', function (e) { var tk = e.target.closest('[data-tray]'); if (!tk) return; var n = tkOf(tk); traySel = traySel && (n.g ? traySel.g === n.g : traySel.s === n.s) ? null : n; sel = null; draw();
    if (traySel) U.notify.info('Now tap a period of ' + (n.g ? gSecs(n.g).map(function (x) { return secLab[x]; }).join(' or ') : secLab[tk.dataset.sec]) + ' to put it there.'); });
  $('#days').addEventListener('click', function (e) { var b = e.target.closest('[data-day]'); if (b) { day = +b.dataset.day; draw(); } });
  $$('[data-mode]').forEach(function (b) { b.onclick = function () { mode = b.dataset.mode; $$('[data-mode]').forEach(function (x) { x.classList.toggle('on', x === b); }); $('#secSel').hidden = mode !== 'class'; if (sel) sec = sel.s; $('#secSel').value = sec; draw(); }; });
  $('#secSel').innerHTML = SECS.map(function (s) { return '<option value="' + s.id + '">' + esc(s.label) + '</option>'; }).join(''); $('#secSel').onchange = function () { sec = +this.value; sel = null; draw(); };
  $('#tSel').innerHTML += Object.keys(T).sort(function (a, b) { return T[a] > T[b] ? 1 : -1; }).map(function (t) { return '<option value="' + t + '">' + esc(T[t]) + '</option>'; }).join('');
  $('#tSel').onchange = function () { hlT = this.value; draw(); };
  $('#tLock').onclick = function () { if (!hlT) return; var cells = []; Object.keys(G).forEach(function (s) { Object.keys(G[s]).forEach(function (d) { Object.keys(G[s][d]).forEach(function (p) { if (teaches(G[s][d][p], hlT)) cells.push(G[s][d][p]); }); }); });
    var lockAll = cells.some(function (c) { return !c.l; }); change(function () { cells.forEach(function (c) { c.l = lockAll ? 1 : 0; }); }); U.notify.info(T[hlT] + ': ' + cells.length + ' periods ' + (lockAll ? 'locked' : 'unlocked') + '.'); };
  $('#stat').addEventListener('click', function (e) { var b = e.target.closest('[data-jump]'); if (!b) return; var x = ($('#issues')._list || []).filter(function (i) { return b.dataset.jump === 'e' ? i.e : i.w; })[0]; if (x) jump(x); });
  $('#issues').addEventListener('click', function (e) { var b = e.target.closest('[data-issue]'); if (b) jump($('#issues')._list[+b.dataset.issue]); });
  var jump = function (x) { if (x.s) { if (mode === 'day') day = x.d; else sec = x.s; sel = x.p ? { s: x.s, d: x.d, p: x.p } : null; } else if (x.d && mode === 'day') day = x.d; draw(); var el = document.querySelector('.cl.sel'); if (el) el.scrollIntoView({ block: 'nearest', inline: 'center' }); };
  $('#ver').onchange = function () { var go = function () { location.href = <?= $J($base . '/tt/editor/') ?> + $('#ver').value; }; dirty ? U.confirm({ title: 'Leave without saving?', text: 'Your changes to this timetable are not saved.', confirmText: 'Leave' }).then(function (y) { y ? go() : ($('#ver').value = VID); }) : go(); };
  $('#regen').addEventListener('click', function (e) { if (dirty) { e.preventDefault(); U.notify.error('Save first, so the locks are kept.'); } });
  $('#save').onclick = function () {
    var cells = []; Object.keys(G).forEach(function (s) { Object.keys(G[s]).forEach(function (d) { Object.keys(G[s][d]).forEach(function (p) { var c = G[s][d][p]; cells.push({ sec: +s, d: +d, p: +p, s: c.s || 0, t: c.t || 0, g: c.g || 0, l: c.l ? 1 : 0 }); }); }); });
    var b = this; b.disabled = true;
    ewtPost(<?= $J($base . '/tt/editor/' . $v['id']) ?>, { data: JSON.stringify({ sections: SECS.map(function (s) { return s.id; }), cells: cells }) }).then(function (j) { b.disabled = false;
      if (j.error) { U.notify.error(j.error, { duration: 9000 }); return; } dirty = false; draw(); U.notify.success(j.message); }).catch(function () { b.disabled = false; U.notify.error('Not saved. Try again.'); });
  };
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  draw();
})();
</script>
<?= $this->endSection() ?>
