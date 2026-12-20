<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$secLab = array_column($sections, 'label', 'id');
$J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<?= view('school/admin/_tt_css') ?>
<style>
[hidden]{display:none!important}
.cg-how{display:grid;grid-template-columns:auto auto minmax(0,1fr);gap:10px 14px;align-items:center;font-size:13px}
.cg-how .box{border:1.5px solid var(--line);border-radius:12px;padding:8px 12px;background:var(--surface);font-weight:700;text-align:center}
.cg-how .arr{color:var(--muted);font-size:18px}.cg-how .opts{display:grid;gap:6px}.cg-how .opts div{border:1.5px dashed color-mix(in srgb,var(--school) 45%,var(--line));border-radius:12px;padding:7px 12px;background:color-mix(in srgb,var(--school) 5%,var(--surface))}
.cg-how small{color:var(--muted);font-weight:500}
@media(max-width:640px){.cg-how{grid-template-columns:minmax(0,1fr)}.cg-how .arr{transform:rotate(90deg);justify-self:center}}
.cg-list{display:grid;gap:14px;margin-top:16px}
.cg{border:1px solid var(--line);border-radius:18px;background:var(--surface);overflow:hidden}
.cg-h{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:14px 16px;border-bottom:1px solid var(--line);background:var(--surface-2)}
.cg-h h3{margin:0;font-size:16px}.cg-h .chip{font-size:11.5px;font-weight:800;padding:3px 10px;border-radius:99px;background:var(--school);color:#fff}
.cg-h .meta{font-size:12.5px;color:var(--muted)}.cg-h .acts{margin-left:auto;display:flex;gap:6px;flex-wrap:wrap}.cg-h .acts .btn{min-height:34px;font-size:12.5px;padding:0 12px}
.cg-b{padding:12px 16px 16px;display:grid;gap:10px}
.cg-ot{width:100%;border-collapse:collapse;min-width:0!important;font-size:13px}.cg-ot th,.cg-ot td{padding:8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
.cg-ot th{font-size:11px;text-transform:uppercase;color:var(--muted)}.cg-ot tr:last-child td{border-bottom:0}.cg-ot b{font-size:13.5px}
.cg-wrap{overflow-x:auto}
.cg-bar{height:8px;border-radius:99px;background:var(--surface-2);overflow:hidden;min-width:80px}.cg-bar span{display:block;height:100%;background:var(--school)}
.cg-warn{display:flex;gap:6px;flex-wrap:wrap}.cg-warn span{font-size:12px;font-weight:700;padding:3px 10px;border-radius:99px}
.cg-warn .w{background:color-mix(in srgb,var(--c-amber) 15%,transparent);color:color-mix(in srgb,var(--c-amber) 75%,var(--ink))}.cg-warn .ok{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}
.cg-warn .e{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
.cf{display:grid;gap:12px}.cf .row2{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr) minmax(0,1fr);gap:10px}@media(max-width:600px){.cf .row2{grid-template-columns:minmax(0,1fr)}}
.cf label.l{font-size:12px;font-weight:700;color:var(--muted);display:block;margin-bottom:4px}
.cf input,.cf select{width:100%;min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px;min-width:0;box-sizing:border-box}
.cf-secs{display:grid;gap:6px;max-height:180px;overflow:auto;border:1px solid var(--line);border-radius:12px;padding:8px 10px}
.cf-secs .cl2{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.cf-secs .cl2 b{min-width:70px;font-size:12.5px}
.cf-secs label{display:inline-flex;gap:5px;align-items:center;font-size:12.5px;font-weight:700;border:1.5px solid var(--line);border-radius:99px;padding:3px 10px;cursor:pointer}
.cf-secs label:has(input:checked){border-color:var(--school);color:var(--school);background:color-mix(in srgb,var(--school) 8%,var(--surface))}.cf-secs input{width:auto;min-height:0;margin:0;accent-color:var(--school)}
.cf-pre{display:flex;gap:6px;flex-wrap:wrap}.cf-pre button{border:1.5px dashed var(--line);background:var(--surface);border-radius:99px;padding:5px 12px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;color:var(--ink)}
.cf-pre button:hover{border-color:var(--school);color:var(--school)}
.cf-opts{display:grid;gap:8px}.cf-o{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr) minmax(0,1.4fr) minmax(0,1.2fr) 34px;gap:6px;align-items:end;border:1px solid var(--line);border-radius:12px;padding:8px}
.cf-o .rm{min-height:40px;border:0;background:transparent;color:var(--c-red);font-size:18px;cursor:pointer}
.cf-o .rt{grid-column:4/5}
@media(max-width:700px){.cf-o{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.cf-o .rm{grid-column:2;justify-self:end}}
.cf-hint{font-size:12px;color:var(--muted)}
.sc-top{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px}
.sc-cnt{display:flex;gap:6px;flex-wrap:wrap}.sc-cnt span{font-size:12.5px;font-weight:800;padding:4px 11px;border-radius:99px;border:1.5px solid var(--line)}
.sc-cnt span.none{border-color:var(--c-amber);color:color-mix(in srgb,var(--c-amber) 75%,var(--ink))}
.sc-tab{max-height:58vh;overflow:auto;border:1px solid var(--line);border-radius:12px}
.sc-tab table{width:100%;border-collapse:collapse;min-width:0!important;font-size:13px}.sc-tab th,.sc-tab td{padding:7px 9px;border-bottom:1px solid var(--line);text-align:left}
.sc-tab th{position:sticky;top:0;background:var(--surface-2);z-index:1;font-size:11px;text-transform:uppercase;color:var(--muted)}
.sc-seg{display:inline-flex;border:1.5px solid var(--line);border-radius:10px;overflow:hidden;flex-wrap:wrap}.sc-seg button{border:0;background:var(--surface);padding:6px 11px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;color:var(--ink);min-height:32px}
.sc-seg button+button{border-left:1px solid var(--line)}.sc-seg button.on{background:var(--school);color:#fff}
.sc-tab tr.none td:first-child{box-shadow:inset 3px 0 0 var(--c-amber)}
.sc-bulk{display:flex;gap:6px;flex-wrap:wrap;align-items:center;font-size:12.5px}.sc-bulk select,.sc-bulk button{min-height:34px}
.sc-bulk select{border:1px solid var(--line);border-radius:10px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:12.5px}
</style>
<section class="page-head">
  <div><h1>Combined periods</h1><p>For subjects where students of one or more sections split by their choice at the same time, e.g. Science: PCB students sit in 3-A and PCM students in 3-B. Every such period is placed in all its sections at once, with each option’s teacher busy then.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/tt/setup', 'attr') ?>">Generate settings</a><button type="button" class="btn btn-brand" id="add"><?= ic('plus') ?>Add combined period</button></div>
</section>
<section class="card">
  <div class="card-head" style="margin-bottom:10px"><h2>How it works</h2></div>
  <div class="cg-how" aria-label="Example">
    <div class="box">3-A + 3-B<br><small>Science period, same time</small></div><span class="arr" aria-hidden="true">→</span>
    <div class="opts"><div><b>PCB</b> students of both sections → sit in <b>3-A</b> with the Biology teacher</div><div><b>PCM</b> students of both sections → sit in <b>3-B</b> with the Maths teacher</div></div>
  </div>
  <p class="small muted" style="margin:10px 0 0">1. Add the combined period with its options. 2. Mark each student’s choice. 3. Generate the timetable. Class timetables show the combined period, each teacher sees their option, and each student sees where to go.</p>
</section>

<div class="cg-list" id="list">
<?php if (! $groups): ?><section class="card empty" style="padding:26px;text-align:center"><b>No combined periods yet.</b><br><span class="muted small">Add one for subjects like Science (PCM / PCB), a second language (Hindi / Kannada) or electives.</span></section><?php endif ?>
<?php foreach ($groups as $g):
    $total = 0; foreach ($g['secs'] as $s) { $total += $strength[$s] ?? 0; }
    $picked = array_sum($chosen[$g['id']] ?? []);
    $noT = count(array_filter($g['opts'], static fn ($o) => ! $o['teacher_id']));
    $rep = $g['subject_id'] ? ($subjects[$g['subject_id']]['name'] ?? '') : null; ?>
  <section class="cg" data-g="<?= $g['id'] ?>">
    <div class="cg-h"><h3><?= esc($g['name']) ?></h3><span class="chip"><?= esc($g['short']) ?></span>
      <span class="meta"><?= esc(implode(' + ', array_map(static fn ($s) => $secLab[$s] ?? '?', $g['secs']))) ?> · <?= $g['periods'] ?> period<?= $g['periods'] === 1 ? '' : 's' ?> a week<?= $rep ? ' · replaces ' . esc($rep) : '' ?></span>
      <div class="acts"><button type="button" class="btn btn-brand" data-stu="<?= $g['id'] ?>"><?= ic('user') ?>Students’ choices</button><button type="button" class="btn btn-ghost" data-edit="<?= $g['id'] ?>"><?= ic('edit') ?>Edit</button><button type="button" class="btn btn-ghost" data-del="<?= $g['id'] ?>" style="color:var(--c-red)">Delete</button></div></div>
    <div class="cg-b">
      <div class="cg-wrap"><table class="cg-ot"><thead><tr><th>Option</th><th>Teacher</th><th>Sits in</th><th>Students</th><th style="width:22%"></th></tr></thead><tbody>
      <?php foreach ($g['opts'] as $o): $n = $chosen[$g['id']][$o['id']] ?? 0; $c = $o['room_section_id'] ? ($cap[$o['room_section_id']] ?? 0) : 0; ?>
        <tr><td><b><?= esc($o['name']) ?></b><?= $o['subject_id'] ? '<div class="small muted">' . esc($subjects[$o['subject_id']]['name'] ?? '') . '</div>' : '' ?></td>
          <td><?= $o['teacher_id'] ? esc($teachers[$o['teacher_id']]['name'] ?? '?') : '<span style="color:var(--c-red);font-weight:700">No teacher</span>' ?></td>
          <td><?= $o['room_section_id'] ? 'Classroom ' . esc($secLab[$o['room_section_id']] ?? '?') : esc($o['room'] ?: '—') ?></td>
          <td><b><?= $n ?></b><?= $c ? ' <span class="small ' . ($n > $c ? '' : 'muted') . '" style="' . ($n > $c ? 'color:var(--c-red);font-weight:700' : '') . '">of ' . $c . ' seats</span>' : '' ?></td>
          <td><div class="cg-bar" aria-hidden="true"><span style="width:<?= $total ? min(100, round($n * 100 / $total)) : 0 ?>%"></span></div></td></tr>
      <?php endforeach ?></tbody></table></div>
      <div class="cg-warn">
        <?php if ($total && $picked < $total): ?><span class="w"><?= $total - $picked ?> of <?= $total ?> students have no choice yet</span><?php elseif ($total): ?><span class="ok">All <?= $total ?> students have chosen</span><?php endif ?>
        <?php if ($noT): ?><span class="e"><?= $noT ?> option<?= $noT === 1 ? '' : 's' ?> without a teacher</span><?php endif ?>
        <?php if (empty($used[$g['id']])): ?><span class="w">Not in any timetable yet: generate to place it</span><?php else: ?><span class="ok">In <?= $used[$g['id']] ?> timetable<?= $used[$g['id']] === 1 ? '' : 's' ?></span><?php endif ?>
      </div>
    </div>
  </section>
<?php endforeach ?>
</div>

<div class="modal" id="gModal" role="dialog" aria-modal="true" aria-labelledby="gT">
  <form class="sheet" id="gForm" style="max-width:820px" novalidate>
    <div class="sheet-head"><h2 id="gT">Add combined period</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="cf">
      <div><span class="l small muted" style="font-weight:700">Quick start</span><div class="cf-pre" id="pre">
        <button type="button" data-pre="sci">Science: PCM / PCB</button><button type="button" data-pre="lang">2nd language: Hindi / Kannada</button><button type="button" data-pre="cs">Computer / Arts</button></div></div>
      <div class="row2">
        <div><label class="l" for="gName">Name</label><input id="gName" maxlength="80" placeholder="e.g. Science (PCM / PCB)"></div>
        <div><label class="l" for="gShort">Short name (in timetable)</label><input id="gShort" maxlength="20" placeholder="e.g. Sci PCM/PCB"></div>
        <div><label class="l" for="gPer">Periods a week</label><input id="gPer" type="number" min="1" max="20" value="6"></div>
      </div>
      <div><span class="l small muted" style="font-weight:700">Sections taking it together</span><div class="cf-secs" id="gSecs"></div></div>
      <div><label class="l" for="gSub">Replaces this subject in those sections (optional)</label><select id="gSub"></select>
        <div class="cf-hint" id="gSubHint">Its own periods are not used for these sections: the combined period takes their place.</div></div>
      <div><span class="l small muted" style="font-weight:700">Options students choose from</span>
        <div class="cf-opts" id="gOpts"></div>
        <button type="button" class="btn btn-ghost" id="addOpt" style="margin-top:8px;min-height:34px;font-size:12.5px"><?= ic('plus') ?>Add option</button>
        <div class="cf-hint" style="margin-top:6px">Each option needs its own teacher, since they all teach at the same time. “Sits in” is the classroom its students go to.</div></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="gSave">Save</button></div>
  </form>
</div>

<div class="modal" id="sModal" role="dialog" aria-modal="true" aria-labelledby="sT">
  <div class="sheet" style="max-width:860px">
    <div class="sheet-head"><h2 id="sT">Students’ choices</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="sc-top"><div class="sc-cnt" id="sCnt"></div><span style="flex:1"></span>
      <select id="sSec" class="sc-dd" aria-label="Section" style="min-height:36px;border:1px solid var(--line);border-radius:10px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:12.5px"></select>
      <label class="small" style="display:inline-flex;gap:5px;align-items:center"><input type="checkbox" id="sNone"> No choice only</label></div>
    <div class="sc-bulk" style="margin-bottom:8px"><span>Set every student shown to</span><span class="sc-seg" id="sAll"></span></div>
    <div class="sc-tab"><table><thead><tr><th>Roll</th><th>Student</th><th>Section</th><th>Choice</th></tr></thead><tbody id="sRows"></tbody></table></div>
    <div class="sheet-foot"><span class="small muted" id="sDirty" style="margin-right:auto"></span><button type="button" class="btn btn-ghost" data-close>Close</button><button type="button" class="btn btn-brand" id="sSave">Save choices</button></div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var BASE = <?= $J($base . '/tt/groups') ?>, GR = <?= $J((object) $groups) ?>, CLS = <?= $J($classes) ?>, SUB = <?= $J((object) array_map(static fn ($s) => $s['name'], $subjects)) ?>;
  var T = <?= $J(array_map(static fn ($t) => $t['name'], $teachers)) ?>, SS = <?= $J((object) $secSubjects) ?>, LOAD = <?= $J((object) $loads) ?>, ST = <?= $J((object) $st) ?>, LAB = <?= $J((object) $secLab) ?>;
  var edit = null;

  /* ---------- add / edit ---------- */
  function secsChecked() { return $$('#gSecs input:checked').map(function (i) { return +i.value; }); }
  function drawSecs(sel) {
    $('#gSecs').innerHTML = CLS.map(function (c) { return '<div class="cl2"><b>Class ' + esc(c.name) + '</b>' + c.sections.map(function (s) { return '<label><input type="checkbox" value="' + s.id + '"' + (sel.indexOf(+s.id) >= 0 ? ' checked' : '') + '> ' + esc(s.name) + '</label>'; }).join('') + '</div>'; }).join('');
  }
  function drawSub(cur) {
    var secs = secsChecked(), common = null;
    secs.forEach(function (s) { var l = (SS[s] || []).map(Number); common = common === null ? l : common.filter(function (x) { return l.indexOf(x) >= 0; }); });
    var list = (common || []).slice();
    if (cur && list.indexOf(+cur) < 0) list.unshift(+cur);
    $('#gSub').innerHTML = '<option value="">— None (an extra period) —</option>' + list.map(function (x) { return '<option value="' + x + '"' + (+cur === x ? ' selected' : '') + '>' + esc(SUB[x] || x) + '</option>'; }).join('');
    subHint();
  }
  function subHint() {
    var sub = +$('#gSub').value, secs = secsChecked();
    if (!sub) { $('#gSubHint').textContent = 'No subject is replaced: these periods come on top of the sections’ other periods.'; return; }
    var per = secs.map(function (s) { return (LOAD[s] && LOAD[s][sub]) || 0; });
    $('#gSubHint').textContent = SUB[sub] + ' had ' + secs.map(function (s, i) { return per[i] + ' a week in ' + LAB[s]; }).join(', ') + '. Its own periods are not used now: the combined period takes their place.';
  }
  function roomOpts(sel) { var secs = secsChecked(); return secs.map(function (s) { return '<option value="' + s + '"' + (+sel === s ? ' selected' : '') + '>Classroom ' + esc(LAB[s]) + '</option>'; }).join('') + '<option value="0"' + (sel === 0 ? ' selected' : '') + '>Another room…</option>'; }
  function optRow(o, i) {
    o = o || {}; var el = document.createElement('div'); el.className = 'cf-o'; el.dataset.id = o.id || '';
    var room = o.room_section_id != null ? o.room_section_id : (o.room ? 0 : (secsChecked()[i] || 0));
    el.innerHTML = '<div><label class="l">Option</label><input data-k="name" maxlength="40" value="' + esc(o.name || '') + '" placeholder="e.g. PCB"></div>' +
      '<div><label class="l">Subject (optional)</label><select data-k="sub"><option value="">—</option>' + Object.keys(SUB).map(function (x) { return '<option value="' + x + '"' + (+o.subject_id === +x ? ' selected' : '') + '>' + esc(SUB[x]) + '</option>'; }).join('') + '</select></div>' +
      '<div><label class="l">Teacher</label><select data-k="t"><option value="">— No teacher yet —</option>' + Object.keys(T).sort(function (a, b) { return T[a] > T[b] ? 1 : -1; }).map(function (x) { return '<option value="' + x + '"' + (+o.teacher_id === +x ? ' selected' : '') + '>' + esc(T[x]) + '</option>'; }).join('') + '</select></div>' +
      '<div><label class="l">Sits in</label><select data-k="room">' + roomOpts(room) + '</select><input data-k="roomtxt" maxlength="40" placeholder="e.g. Physics lab" value="' + esc(o.room || '') + '" style="margin-top:4px"' + (room ? ' hidden' : '') + '></div>' +
      '<button type="button" class="rm" aria-label="Remove option" title="Remove option">✕</button>';
    var rs = el.querySelector('[data-k=room]'); rs.dataset.auto = o.id ? '' : '1';
    rs.onchange = function () { this.dataset.auto = ''; el.querySelector('[data-k=roomtxt]').hidden = this.value !== '0'; };
    el.querySelector('[data-k=sub]').onchange = function () { // suggest the teacher who teaches that subject in one of the sections
      var t = null; secsChecked().forEach(function (s) { if (!t && ST[s] && ST[s][this.value]) t = ST[s][this.value]; }, this); var ts = el.querySelector('[data-k=t]'); if (t && !ts.value) ts.value = t;
      var nm = el.querySelector('[data-k=name]'); if (!nm.value && this.value) nm.value = SUB[this.value]; };
    el.querySelector('.rm').onclick = function () { if ($$('.cf-o').length > 1) el.remove(); };
    return el;
  }
  function open(g) {
    edit = g; $('#gT').textContent = g ? 'Edit ' + g.name : 'Add combined period'; $('#pre').parentNode.hidden = !!g;
    $('#gName').value = g ? g.name : ''; $('#gShort').value = g ? g.short : ''; $('#gPer').value = g ? g.periods : 6;
    drawSecs(g ? g.secs : []); drawSub(g ? g.subject_id : null);
    $('#gOpts').innerHTML = ''; (g ? g.opts : [{}, {}]).forEach(function (o, i) { $('#gOpts').appendChild(optRow(o, i)); });
    openModal('gModal'); setTimeout(function () { (g ? $('#gName') : $('#pre button')).focus(); }, 80);
  }
  $('#gSecs').addEventListener('change', function () { drawSub(+$('#gSub').value);
    $$('.cf-o').forEach(function (el, i) { var r = el.querySelector('[data-k=room]'), want = r.dataset.auto ? (secsChecked()[i] || 0) : +r.value; r.innerHTML = roomOpts(want); r.value = String(want); if (r.value === '') r.value = '0'; el.querySelector('[data-k=roomtxt]').hidden = r.value !== '0'; });
    var per = +$('#gSub').value; if (per && !edit) { var secs = secsChecked(), n = Math.max.apply(null, [0].concat(secs.map(function (s) { return (LOAD[s] && LOAD[s][per]) || 0; }))); if (n) $('#gPer').value = n; } });
  $('#gSub').onchange = function () { subHint(); var sub = +this.value; if (sub && !edit) { var n = Math.max.apply(null, [0].concat(secsChecked().map(function (s) { return (LOAD[s] && LOAD[s][sub]) || 0; }))); if (n) $('#gPer').value = n; } };
  $('#addOpt').onclick = function () { var n = $$('.cf-o').length; if (n >= 8) { U.notify.info('Up to 8 options.'); return; } $('#gOpts').appendChild(optRow({}, n)); $$('.cf-o [data-k=name]')[n].focus(); };
  $('#pre').addEventListener('click', function (e) { var b = e.target.closest('[data-pre]'); if (!b) return;
    var P = { sci: ['Science (PCM / PCB)', 'Sci PCM/PCB', ['PCM', 'PCB'], /scien/i], lang: ['Second language (Hindi / Kannada)', '2nd Lang', ['Hindi', 'Kannada'], /lang|hindi|kannada/i], cs: ['Elective (Computer / Arts)', 'Elective', ['Computer', 'Arts'], /comput|art/i] }[b.dataset.pre];
    $('#gName').value = P[0]; $('#gShort').value = P[1];
    var sub = [].slice.call($('#gSub').options).filter(function (o) { return o.value && P[3].test(o.textContent); })[0]; if (sub) { $('#gSub').value = sub.value; $('#gSub').onchange(); }
    var rows = $$('.cf-o'); P[2].forEach(function (n, i) { if (!rows[i]) { $('#gOpts').appendChild(optRow({}, i)); rows = $$('.cf-o'); } rows[i].querySelector('[data-k=name]').value = n;
      var s = [].slice.call(rows[i].querySelector('[data-k=sub]').options).filter(function (o) { return o.value && o.textContent.toLowerCase() === n.toLowerCase(); })[0]; if (s) { rows[i].querySelector('[data-k=sub]').value = s.value; rows[i].querySelector('[data-k=sub]').onchange(); } });
    if (!secsChecked().length) U.notify.info('Now tick the sections, e.g. 3-A and 3-B.'); });
  $('#add').onclick = function () { open(null); };
  document.addEventListener('click', function (e) {
    var ed = e.target.closest('[data-edit]'), dl = e.target.closest('[data-del]'), st = e.target.closest('[data-stu]');
    if (ed) open(GR[ed.dataset.edit]);
    if (st) students(GR[st.dataset.stu]);
    if (dl) { var g = GR[dl.dataset.del]; U.confirm({ title: 'Delete ' + g.name + '?', text: 'Students’ choices are removed, and its periods are taken out of every timetable (generate again to fill them).', danger: true, confirmText: 'Delete' })
      .then(function (y) { if (!y) return; ewtPost(BASE + '/' + g.id + '/delete', {}).then(function (j) { if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); setTimeout(function () { location.reload(); }, 900); }); }); }
  });
  $('#gForm').addEventListener('submit', function (e) { e.preventDefault();
    var opts = $$('.cf-o').map(function (el) { var r = el.querySelector('[data-k=room]').value; return { id: +el.dataset.id || 0, name: el.querySelector('[data-k=name]').value, subject_id: +el.querySelector('[data-k=sub]').value || 0, teacher_id: +el.querySelector('[data-k=t]').value || 0,
      room_section_id: +r || 0, room: r === '0' ? el.querySelector('[data-k=roomtxt]').value : '' }; });
    var b = $('#gSave'); b.disabled = true;
    ewtPost(BASE, { data: JSON.stringify({ id: edit ? edit.id : 0, name: $('#gName').value, short: $('#gShort').value, periods: +$('#gPer').value, secs: secsChecked(), subject_id: +$('#gSub').value || 0, opts: opts }) })
      .then(function (j) { b.disabled = false; if (j.error) { U.notify.error(j.error, { duration: 8000 }); return; } U.notify.success(j.message, { duration: 8000 }); var isNew = !edit; $('#gModal').classList.remove('open');
        setTimeout(function () { location.href = BASE + (isNew ? '?students=' + j.id : ''); }, 900); }).catch(function () { b.disabled = false; U.notify.error('Not saved. Try again.'); });
  });

  /* ---------- students' choices ---------- */
  var sg = null, rows = [], pick = {}, orig = {};
  function students(g) {
    sg = g; $('#sT').textContent = 'Students’ choices · ' + g.name; $('#sRows').innerHTML = '<tr><td colspan="4" class="muted">Loading…</td></tr>';
    $('#sSec').innerHTML = '<option value="">All sections</option>' + g.secs.map(function (s) { return '<option value="' + s + '">' + esc(LAB[s]) + '</option>'; }).join('');
    $('#sAll').innerHTML = g.opts.map(function (o) { return '<button type="button" data-all="' + o.id + '">' + esc(o.name) + '</button>'; }).join('') + '<button type="button" data-all="0">No choice</button>';
    openModal('sModal');
    fetch(BASE + '/' + g.id + '/students', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) { U.notify.error(j.error); return; } rows = j.rows; pick = {}; orig = {}; rows.forEach(function (r) { pick[r.id] = r.opt; orig[r.id] = r.opt; }); drawStu(); });
  }
  function shown() { var sec = +$('#sSec').value, none = $('#sNone').checked; return rows.filter(function (r) { return (!sec || r.sec === sec) && (!none || !pick[r.id]); }); }
  function drawStu() {
    var list = shown();
    $('#sRows').innerHTML = list.map(function (r) { return '<tr class="' + (pick[r.id] ? '' : 'none') + '"><td>' + (r.roll || '') + '</td><td><b>' + esc(r.name) + '</b><div class="small muted">' + esc(r.adm) + '</div></td><td>' + esc(LAB[r.sec] || '') + '</td>' +
      '<td><span class="sc-seg" role="radiogroup" aria-label="Choice of ' + esc(r.name) + '">' + sg.opts.map(function (o) { return '<button type="button" role="radio" aria-checked="' + (pick[r.id] === o.id) + '" data-e="' + r.id + '" data-o="' + o.id + '" class="' + (pick[r.id] === o.id ? 'on' : '') + '">' + esc(o.name) + '</button>'; }).join('') + '</span></td></tr>'; }).join('')
      || '<tr><td colspan="4" class="muted">' + (rows.length ? 'No students here.' : 'No students in these sections yet.') + '</td></tr>';
    var cnt = {}, none = 0; rows.forEach(function (r) { if (pick[r.id]) cnt[pick[r.id]] = (cnt[pick[r.id]] || 0) + 1; else none++; });
    $('#sCnt').innerHTML = sg.opts.map(function (o) { var room = o.room_section_id ? LAB[o.room_section_id] : (o.room || ''); return '<span>' + esc(o.name) + ' ' + (cnt[o.id] || 0) + (room ? ' <small class="muted">· ' + esc(room) + '</small>' : '') + '</span>'; }).join('') + (none ? '<span class="none">No choice ' + none + '</span>' : '');
    var ch = Object.keys(pick).filter(function (k) { return pick[k] !== orig[k]; }).length; $('#sDirty').textContent = ch ? ch + ' change' + (ch === 1 ? '' : 's') + ' not saved' : '';
  }
  $('#sRows').addEventListener('click', function (e) { var b = e.target.closest('[data-e]'); if (!b) return; var id = +b.dataset.e, o = +b.dataset.o; pick[id] = pick[id] === o ? 0 : o; drawStu(); });
  $('#sAll').addEventListener('click', function (e) { var b = e.target.closest('[data-all]'); if (!b) return; var list = shown(), o = +b.dataset.all, nm = b.textContent;
    U.confirm({ title: 'Set ' + list.length + ' student' + (list.length === 1 ? '' : 's') + ' to ' + nm + '?', text: ($('#sSec').value ? 'Students of ' + LAB[$('#sSec').value] : 'All students shown') + '. You can still change single students after.', confirmText: 'Set' })
      .then(function (y) { if (!y) return; list.forEach(function (r) { pick[r.id] = o; }); drawStu(); }); });
  $('#sSec').onchange = $('#sNone').onchange = drawStu;
  $('#sSave').onclick = function () { var data = {}; Object.keys(pick).forEach(function (k) { if (pick[k] !== orig[k]) data[k] = pick[k]; });
    if (!Object.keys(data).length) { U.notify.info('Nothing changed.'); return; } var b = this; b.disabled = true;
    ewtPost(BASE + '/' + sg.id + '/choices', { data: JSON.stringify(data) }).then(function (j) { b.disabled = false; if (j.error) { U.notify.error(j.error); return; } Object.keys(data).forEach(function (k) { orig[k] = pick[k]; }); drawStu(); U.notify.success(j.message);
      $('#sModal').dataset.saved = '1'; }).catch(function () { b.disabled = false; U.notify.error('Not saved. Try again.'); }); };
  // reload the page after closing the choices window, so the counts are fresh
  new MutationObserver(function () { if (!$('#sModal').classList.contains('open') && $('#sModal').dataset.saved) { $('#sModal').dataset.saved = ''; location.reload(); } }).observe($('#sModal'), { attributes: true, attributeFilter: ['class'] });
  var q = new URLSearchParams(location.search).get('students'); if (q && GR[q]) { history.replaceState(null, '', BASE); students(GR[q]); }
})();
</script>
<?= $this->endSection() ?>
