<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$tt     = $tt;
$blocks = $tt->blocks();
$week   = [];   // class => periods the class has in a week (Period Master minus class availability)
foreach ($classes as $c) {
    $n = 0;
    foreach ($pbd as $d => $ps) { foreach ($ps as $p) { if (empty($blocks['class'][$c['id']][$d][$p])) { $n++; } } }
    $week[$c['id']] = $n;
}
$data = [];
foreach ($classes as $c) {
    $subs = [];
    foreach ($c['sections'] as $sec) { foreach ($secSubjects[$sec['id']] ?? [] as $sub) { $subs[$sub] = true; } }
    $subs = array_values(array_filter(array_keys($subs), static fn ($x) => isset($subjects[$x])));
    usort($subs, static fn ($a, $b) => array_search($a, array_keys($subjects), true) <=> array_search($b, array_keys($subjects), true));
    $data[] = ['id' => $c['id'], 'name' => $c['name'], 'week' => $week[$c['id']], 'subjects' => $subs,
        'sections' => array_map(static fn ($x) => ['id' => (int) $x['id'], 'name' => $x['name'], 'label' => $x['label'], 'subs' => $secSubjects[$x['id']] ?? [], 'ct' => $ct[$x['id']] ?? null], $c['sections'])];
}
?>
<?= view('school/admin/_tt_css') ?>
<style>
.trules{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}@media(max-width:760px){.trules{grid-template-columns:1fr}}
.trule{display:flex;gap:10px;align-items:flex-start;padding:12px;border:1.5px solid var(--line);border-radius:14px;cursor:pointer}
.trule:has(input:checked){border-color:var(--school);background:color-mix(in srgb,var(--school) 6%,var(--surface))}
.trule input[type=checkbox]{margin-top:3px;accent-color:var(--school);width:18px;height:18px;flex:0 0 auto}.trule b{display:block;font-size:13.5px}.trule small{color:var(--muted);font-size:12.5px}
.trule.n{cursor:default;align-items:center}.trule.n input{width:64px;min-height:40px;border:1.5px solid var(--line);border-radius:10px;text-align:center;font:inherit;font-weight:800;font-size:15px;background:var(--surface);color:var(--ink);flex:0 0 auto}
.tcls{border:1px solid var(--line);border-radius:16px;margin-top:12px;overflow:hidden;background:var(--surface)}
.tcls>summary{list-style:none;cursor:pointer;display:flex;gap:10px;align-items:center;padding:12px 14px;flex-wrap:wrap}.tcls>summary::-webkit-details-marker{display:none}
.tcls>summary .tnm{font-weight:800;font-size:15px}.tcls>summary .tst{margin-left:auto;display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.tcls[open]>summary{border-bottom:1px solid var(--line);background:var(--surface-2)}
.tcls .tsecs{display:flex;gap:6px;flex-wrap:wrap}.tcls .tsecs label{display:inline-flex;gap:5px;align-items:center;font-size:12.5px;font-weight:700;border:1px solid var(--line);border-radius:99px;padding:3px 10px;cursor:pointer;background:var(--surface)}
.tcls .tsecs label:has(input:checked){border-color:var(--school);color:var(--school);background:color-mix(in srgb,var(--school) 9%,var(--surface))}
.tcls .tsecs input{accent-color:var(--school);margin:0}
.tpill{font-size:11px;font-weight:800;padding:2px 9px;border-radius:99px;white-space:nowrap}.tpill.ok{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}
.tpill.warn{background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}.tpill.bad{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
.tlt{overflow-x:auto;padding:10px 14px 14px}
.tlt table{border-collapse:collapse;min-width:0!important;width:100%}
.tlt th,.tlt td{padding:6px 8px;border-bottom:1px solid var(--line);font-size:13px;text-align:left;vertical-align:top}
.tlt th{font-size:11px;text-transform:uppercase;color:var(--muted);white-space:nowrap}
.tlt td.tsb{white-space:nowrap;font-weight:700}
.tlt input[type=number]{width:58px;min-height:34px;border:1px solid var(--line);border-radius:9px;text-align:center;font:inherit;font-weight:800;background:var(--surface);color:var(--ink)}
.tlt input[type=number]:focus{outline:2px solid var(--school)}
.tlt .ttc{display:block;font-size:11px;color:var(--muted);margin-top:3px;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.tlt .ttc.no{color:var(--c-red);font-weight:700}.tlt .ttc.auto{color:var(--c-amber);font-weight:700}
.tlt tfoot td{font-weight:800;border-bottom:0}
.tlt .tna{color:var(--muted);font-size:12px}
.tlt .tsame{font-size:11.5px;font-weight:600;color:var(--muted);display:inline-flex;gap:5px;align-items:center;text-transform:none}
.ttools{display:flex;gap:8px;flex-wrap:wrap;margin:0 14px 12px}.ttools button{min-height:32px;font-size:12.5px}
.tbar{position:sticky;bottom:10px;z-index:5;display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap;padding:12px 14px;margin-top:16px;border-radius:16px;background:var(--surface);border:1px solid var(--line);box-shadow:0 8px 30px rgba(0,0,0,.12)}
.tchk{display:grid;gap:4px;font-size:12.5px;max-height:160px;overflow:auto}.tchk div{display:flex;gap:6px}.tchk .e{color:var(--c-red)}.tchk .w{color:var(--c-amber)}
</style>
<section class="page-head">
  <div><h1>Timetable setup</h1><p>Tick the classes to make the timetable for, set how many periods a week each subject gets, and choose the rules. Teachers come from Configuration → Subject Teachers; where a class has none, a teacher who can teach that subject and class (Teacher settings) is picked.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/tt/versions', 'attr') ?>">Next: Generate →</a></div>
</section>
<?= view('school/admin/_tt_steps', ['on' => 5, 'base' => $base]) ?>
<section class="card">
  <div class="card-head" style="margin-bottom:10px"><h2>Rules</h2></div>
  <div class="trules">
    <label class="trule"><input type="checkbox" id="rCT"<?= $s['class_teacher_first'] ? ' checked' : '' ?>><div><b>Class teacher takes Period 1 every day</b><small>In their own section, Period 1 goes to the class teacher’s subjects (as far as they have periods there).</small></div></label>
    <label class="trule"><input type="checkbox" id="rPR"<?= $s['practical_exclusive'] ? ' checked' : '' ?>><div><b>Practical subjects never at the same time, school-wide</b><small>A subject of type Practical (e.g. Computer Lab) runs in only one class at a time, since there is one lab.</small></div></label>
    <div class="trule n"><input type="number" id="rMS" min="1" max="4" value="<?= (int) $s['max_same_subject_day'] ?>" aria-label="Most periods of one subject a day"><div><b>Most periods of one subject in a day</b><small>For a class. 1 spreads every subject across the week.</small></div></div>
    <div class="trule n"><input type="number" id="rMC" min="2" max="8" value="<?= (int) $s['max_continuous'] ?>" aria-label="Most periods in a row for a teacher"><div><b>Most periods in a row for a teacher</b><small>Without a free period in between.</small></div></div>
  </div>
</section>
<section class="card" style="margin-top:16px">
  <div class="card-head" style="margin-bottom:4px"><h2>Classes and periods per week<small>tick sections to include; numbers are periods a week</small></h2>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-ghost" id="allSec" style="min-height:34px;font-size:12.5px">Tick all</button><button type="button" class="btn btn-ghost" id="openAll" style="min-height:34px;font-size:12.5px">Open all</button></div></div>
  <?php if (! $data): ?><p class="muted">No classes are switched on for this session.</p><?php endif ?>
  <div id="cls"></div>
</section>
<div class="tbar"><div class="tchk" id="chk" aria-live="polite"></div><button type="button" class="btn btn-brand" id="save"><?= ic('check') ?>Save setup</button></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var C = <?= json_encode($data) ?>, SUB = <?= json_encode((object) $subjects) ?>, chosen = <?= json_encode(array_map('intval', $chosen)) ?>, L = <?= json_encode((object) $loads) ?>;
  var ST = <?= json_encode((object) $st) ?>, TN = <?= json_encode(array_map(static fn ($t) => $t['name'], $teachers)) ?>, TS = <?= json_encode((object) $ts) ?>, dirty = false;
  var GRP = <?= json_encode(array_values($groups)) ?>, REPL = <?= json_encode((object) $replaced) ?>, GURL = <?= json_encode($base . '/tt/groups') ?>;
  var repl = function (sec, sub) { return REPL[sec] && REPL[sec][sub]; };
  var gOf = function (sec) { return GRP.filter(function (g) { return g.secs.indexOf(+sec) >= 0; }); };
  var load = function (sec, sub) { return (L[sec] && L[sec][sub]) || 0; };
  var setLoad = function (sec, sub, n) { L[sec] = L[sec] || {}; L[sec][sub] = n; };
  var teacherFor = function (sec, sub, cls) { var t = ST[sec] && ST[sec][sub]; if (t) return { id: t, how: 'cfg' };
    var can = Object.keys(TS).filter(function (u) { var x = TS[u]; return x.subjects.indexOf(+sub) >= 0 && (!x.classes.length || x.classes.indexOf(+cls) >= 0); });
    return can.length ? { id: +can[0], how: 'auto', n: can.length } : null; };
  var draw = function () {
    $('#cls').innerHTML = C.map(function (c, ci) {
      var secOn = c.sections.filter(function (s) { return chosen.indexOf(s.id) >= 0; });
      return '<details class="tcls" data-c="' + ci + '"' + (secOn.length ? ' open' : '') + '><summary><span class="tnm">Class ' + esc(c.name) + '</span><span class="tsecs">' + c.sections.map(function (s) { return '<label><input type="checkbox" data-sec="' + s.id + '"' + (chosen.indexOf(s.id) >= 0 ? ' checked' : '') + '> ' + esc(s.name) + '</label>'; }).join('') + '</span><span class="tst" data-st="' + ci + '"></span></summary>' +
        (c.subjects.length ? '<div class="ttools"><button type="button" class="btn btn-ghost" data-fill="' + ci + '">Fill suggested</button><button type="button" class="btn btn-ghost" data-copy="' + ci + '">Copy section ' + esc(c.sections[0].name) + ' to all</button><span class="small muted" style="align-self:center">' + c.week + ' periods a week for this class</span></div>' +
        '<div class="tlt"><table><thead><tr><th>Subject</th>' + c.sections.map(function (s) { return '<th>' + esc(s.label) + '</th>'; }).join('') + '</tr></thead><tbody>' +
        c.subjects.map(function (sub) { var S = SUB[sub]; return '<tr><td class="tsb">' + esc(S.name) + (S.type !== 'scholastic' ? ' <span class="sub ' + S.type + '">' + S.type.replace('_', '-') + '</span>' : '') + '</td>' + c.sections.map(function (s) {
          if (s.subs.indexOf(sub) < 0) return '<td class="tna">—</td>';
          if (repl(s.id, sub)) { var gg = GRP.filter(function (g) { return +g.id === +repl(s.id, sub); })[0] || {}; return '<td class="tna" title="Taught in the combined period ' + esc(gg.name || '') + '"><a href="' + GURL + '">⇄ ' + esc(gg.short || 'Combined') + '</a></td>'; }
          var t = teacherFor(s.id, sub, c.id);
          return '<td><input type="number" min="0" max="30" data-l="' + s.id + '-' + sub + '" value="' + load(s.id, sub) + '" aria-label="' + esc(S.name + ' ' + s.label) + ' periods a week">' +
            '<span class="ttc ' + (!t ? 'no' : t.how === 'auto' ? 'auto' : '') + '" title="' + (t ? esc(TN[t.id] || '') : 'No teacher') + '">' + (!t ? 'No teacher' : (t.how === 'auto' ? 'Auto: ' : '') + esc(TN[t.id] || '?')) + '</span></td>'; }).join('') + '</tr>'; }).join('') +
        GRP.filter(function (g) { return c.sections.some(function (s) { return g.secs.indexOf(+s.id) >= 0; }); }).map(function (g) { return '<tr><td class="tsb"><a href="' + GURL + '">⇄ ' + esc(g.name) + '</a></td>' + c.sections.map(function (s) { return g.secs.indexOf(+s.id) >= 0 ? '<td><b>' + g.periods + '</b><span class="ttc">combined</span></td>' : '<td class="tna">—</td>'; }).join('') + '</tr>'; }).join('') +
        '</tbody><tfoot><tr><td>Total</td>' + c.sections.map(function (s) { return '<td data-tot="' + s.id + '"></td>'; }).join('') + '</tr></tfoot></table></div>'
        : '<p class="muted small" style="padding:10px 14px">No subjects for this class yet. Add them in Configuration → Subjects.</p>') + '</details>';
    }).join('');
    totals();
  };
  var totals = function () {
    var errs = [], warns = [], teach = {};
    C.forEach(function (c, ci) { var st = [], anyOn = false;
      c.sections.forEach(function (s) { var on = chosen.indexOf(s.id) >= 0, sum = 0; s.subs.forEach(function (sub) { if (!repl(s.id, sub)) sum += load(s.id, sub); }); gOf(s.id).forEach(function (g) { sum += g.periods; });
        var td = document.querySelector('[data-tot="' + s.id + '"]'); if (td) { td.innerHTML = '<span class="tpill ' + (sum > c.week ? 'bad' : sum === c.week ? 'ok' : 'warn') + '">' + sum + ' / ' + c.week + '</span>'; }
        if (!on) return; anyOn = true;
        if (sum > c.week) errs.push(s.label + ': ' + sum + ' periods but only ' + c.week + ' in the week'); else if (sum < c.week) warns.push(s.label + ': ' + (c.week - sum) + ' free period' + (c.week - sum === 1 ? '' : 's') + ' a week');
        if (!s.subs.length) errs.push(s.label + ': no subjects');
        s.subs.forEach(function (sub) { var n = load(s.id, sub); if (!n || repl(s.id, sub)) return; var t = teacherFor(s.id, sub, c.id); if (!t) errs.push(s.label + ' ' + SUB[sub].name + ': no teacher'); else teach[t.id] = (teach[t.id] || 0) + n; });
      });
      var box = document.querySelector('[data-st="' + ci + '"]'); if (box) box.innerHTML = anyOn ? '' : '<span class="tpill warn">Not included</span>';
    });
    GRP.forEach(function (g) { if (!g.secs.some(function (x) { return chosen.indexOf(x) >= 0; })) return; g.teachers.forEach(function (t) { teach[t] = (teach[t] || 0) + g.periods; });
      if (!g.secs.every(function (x) { return chosen.indexOf(x) >= 0; })) warns.unshift(g.name + ': tick all its sections, or it is skipped'); if (g.teachers.length < g.opts) errs.push(g.name + ': an option has no teacher'); });
    Object.keys(teach).forEach(function (u) { var x = TS[u], cap = x.max_week || x.max_day * <?= count($days) ?>; if (teach[u] > cap) errs.push((TN[u] || 'Teacher') + ': ' + teach[u] + ' periods a week, more than their ' + cap); });
    $('#chk').innerHTML = (errs.length ? errs.slice(0, 6).map(function (e) { return '<div class="e">✕ ' + esc(e) + '</div>'; }).join('') + (errs.length > 6 ? '<div class="e">… ' + (errs.length - 6) + ' more</div>' : '') : '<div style="color:var(--c-green);font-weight:700">✓ Ready to generate</div>') +
      warns.slice(0, 3).map(function (w) { return '<div class="w">• ' + esc(w) + '</div>'; }).join('');
  };
  $('#cls').addEventListener('input', function (e) { var i = e.target.closest('[data-l]'); if (!i) return; var k = i.dataset.l.split('-'); setLoad(+k[0], +k[1], Math.max(0, Math.min(30, +i.value || 0))); dirty = true; totals(); });
  $('#cls').addEventListener('change', function (e) { var c = e.target.closest('[data-sec]'); if (!c) return; var id = +c.dataset.sec; chosen = chosen.filter(function (x) { return x !== id; }); if (c.checked) chosen.push(id); dirty = true; totals(); });
  $('#cls').addEventListener('click', function (e) {
    var f = e.target.closest('[data-fill]'), cp = e.target.closest('[data-copy]');
    if (cp) { var c = C[+cp.dataset.copy], first = c.sections[0]; c.sections.slice(1).forEach(function (s) { s.subs.forEach(function (sub) { if (first.subs.indexOf(sub) >= 0) setLoad(s.id, sub, load(first.id, sub)); }); }); dirty = true; draw(); U.notify.info('Copied to every section of class ' + c.name + '.'); }
    if (f) { var c2 = C[+f.dataset.fill], W = { scholastic: 3, practical: 2, co_scholastic: 1, other: 1 };
      c2.sections.forEach(function (s) { var subs = s.subs.slice(), tw = subs.reduce(function (a, x) { return a + (W[SUB[x].type] || 1); }, 0); if (!tw) return; var left = c2.week;
        var raw = subs.map(function (x) { var v = c2.week * (W[SUB[x].type] || 1) / tw; return { x: x, n: Math.max(1, Math.floor(v)), r: v - Math.floor(v) }; });
        left -= raw.reduce(function (a, o) { return a + o.n; }, 0); raw.sort(function (a, b) { return b.r - a.r; });
        for (var i = 0; left > 0 && raw.length; i = (i + 1) % raw.length) { raw[i].n++; left--; }
        while (left < 0) { raw.sort(function (a, b) { return b.n - a.n; }); if (raw[0].n <= 1) break; raw[0].n--; left++; }
        raw.forEach(function (o) { setLoad(s.id, o.x, o.n); }); });
      dirty = true; draw(); U.notify.info('Periods filled for class ' + c2.name + ' (main subjects get more). Adjust as you like.'); }
  });
  $('#allSec').onclick = function () { chosen = []; C.forEach(function (c) { c.sections.forEach(function (s) { chosen.push(s.id); }); }); dirty = true; draw(); };
  $('#openAll').onclick = function () { var all = document.querySelectorAll('details.tcls'), open = [].some.call(all, function (d) { return !d.open; }); all.forEach(function (d) { d.open = open; }); };
  ['#rCT', '#rPR', '#rMS', '#rMC'].forEach(function (s) { $(s).addEventListener('change', function () { dirty = true; }); });
  $('#save').onclick = function () { var b = this, loads = {};
    C.forEach(function (c) { c.sections.forEach(function (s) { loads[s.id] = {}; s.subs.forEach(function (sub) { loads[s.id][sub] = load(s.id, sub); }); }); });
    b.disabled = true;
    ewtPost(<?= json_encode($base . '/tt/setup') ?>, { data: JSON.stringify({ sections: chosen, loads: loads, class_teacher_first: $('#rCT').checked ? 1 : 0, practical_exclusive: $('#rPR').checked ? 1 : 0, max_same_subject_day: +$('#rMS').value, max_continuous: +$('#rMC').value }) })
      .then(function (j) { b.disabled = false; if (j.error) { U.notify.error(j.error); return; } dirty = false; U.notify.success(j.message); }).catch(function () { b.disabled = false; U.notify.error('Not saved.'); }); };
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  draw();
})();
</script>
<?= $this->endSection() ?>
