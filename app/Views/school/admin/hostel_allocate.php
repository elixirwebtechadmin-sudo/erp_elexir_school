<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$MN = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$floors = [];
$tot = ['beds' => 0, 'taken' => 0, 'blocked' => 0];
foreach ($rooms as $r) {
    if ($r['status'] !== 'Active') { continue; }
    $floors[$r['floor'] ?: 'No floor set'][] = $r;
    foreach ($r['beds'] as $d) { $tot['beds']++; $d['alloc_id'] ? $tot['taken']++ : ($d['status'] === 'Blocked' ? $tot['blocked']++ : null); }
}
$curMonth = (int) date('n');
$defMonth = in_array($curMonth, array_map('intval', array_column($months, 'month_no')), true) ? $curMonth : (int) ($months[0]['month_no'] ?? 0);
?>
<style>
.btabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.btabs a{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 13px;font-size:13px;font-weight:600;color:var(--muted)}
.btabs a.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}
.tiles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:12px}@media(max-width:700px){.tiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tile{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2)}.tile small{display:block;color:var(--muted);font-size:11.5px;font-weight:600}.tile b{display:block;font-size:20px}
.bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:6px}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.fl-h{font-size:12.5px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin:16px 0 8px}
.rm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:12px}.rm-grid>*{min-width:0}
.rm{border:1px solid var(--line);border-radius:16px;background:var(--surface);padding:12px 14px;display:grid;gap:8px}
.rm h3{margin:0;font-size:14.5px;display:flex;justify-content:space-between;gap:8px}.rm h3 small{font-weight:600;color:var(--muted);font-size:12px}
.keys{font-size:11.5px;color:var(--muted)}
.beds{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:6px}
.bd{border-radius:12px;border:1.5px dashed var(--c-green);background:color-mix(in srgb,var(--c-green) 7%,var(--surface));padding:8px 10px;text-align:left;cursor:pointer;font:inherit;color:var(--ink);display:grid;gap:2px;min-height:54px}
.bd b{font-size:12px}.bd span{font-size:12.5px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.bd small{font-size:11px;color:var(--muted)}
.bd.free span{color:var(--c-green)}
.bd.taken{border-style:solid;border-color:var(--school);background:color-mix(in srgb,var(--school) 9%,var(--surface))}
.bd.blocked{border-style:solid;border-color:var(--line);background:var(--surface-2);cursor:not-allowed;opacity:.7}
.bd.hit{outline:3px solid var(--c-amber);outline-offset:2px}
.res{display:grid;gap:6px;max-height:240px;overflow:auto;margin-top:8px}
.res button{display:flex;justify-content:space-between;gap:10px;text-align:left;border:1px solid var(--line);border-radius:10px;padding:8px 10px;background:var(--surface);cursor:pointer;font:inherit;color:var(--ink)}
.res button:hover{border-color:var(--school)}.res small{color:var(--muted)}
.pick{border:1px solid var(--school);border-radius:12px;padding:10px 12px;background:color-mix(in srgb,var(--school) 7%,var(--surface));display:flex;justify-content:space-between;gap:10px;align-items:center}
.fees{width:100%;border-collapse:collapse;font-size:13px;margin-top:6px}.fees td,.fees th{padding:6px 8px;border-bottom:1px solid var(--line);text-align:left}.fees .n{text-align:right;white-space:nowrap}
.fees th{font-size:11px;text-transform:uppercase;color:var(--muted)}
.mf{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px 14px}@media(max-width:560px){.mf{grid-template-columns:1fr}}.mf .full{grid-column:1/-1}
.who{display:grid;gap:4px;font-size:13px;padding:10px 12px;border-radius:12px;background:var(--surface-2)}
.tabs2{display:flex;gap:6px;margin:4px 0}.tabs2 button{flex:1;border:1px solid var(--line);border-radius:10px;padding:8px;background:var(--surface);cursor:pointer;font:600 13px inherit;font-family:inherit;color:var(--ink)}
.tabs2 button.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}
.mf>*{min-width:0}.mf select,.mf input{max-width:100%;min-width:0;text-overflow:ellipsis}
</style>
<section class="page-head">
  <div><h1>Allocate beds</h1><p>Tap a free bed to give it to a student; their hostel fee heads start from the month you choose. Tap a taken bed to shift the student or let them leave.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/hostel/students', 'attr') ?>"><?= ic('report') ?>Hostel students</a></div>
</section>
<?php if (! $buildings): ?><section class="card"><p class="muted">Add a <a class="linkbtn" href="<?= esc($base . '/hostel/buildings', 'attr') ?>">hostel building</a>, its rooms and beds first.</p></section><?php else: ?>
<section class="card blue">
  <nav class="btabs" aria-label="Building"><?php foreach ($buildings as $x): if ($x['status'] !== 'Active') { continue; } ?><a href="?b=<?= $x['id'] ?>" class="<?= (int) $x['id'] === (int) $b['id'] ? 'on' : '' ?>"><?= esc($x['name']) ?> (<?= esc($x['type']) ?>)</a><?php endforeach ?></nav>
  <div class="tiles"><div class="tile"><small>Beds</small><b><?= $tot['beds'] ?></b></div><div class="tile"><small>Taken</small><b><?= $tot['taken'] ?></b></div><div class="tile"><small>Free</small><b style="color:var(--c-green)"><?= $tot['beds'] - $tot['taken'] - $tot['blocked'] ?></b></div><div class="tile"><small>Blocked</small><b><?= $tot['blocked'] ?></b></div></div>
  <div class="bar"><input type="search" id="find" class="dd" placeholder="Find a student or room…" aria-label="Find a student or room" style="min-width:220px"><label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" id="onlyFree" style="width:17px;height:17px"> Only rooms with a free bed</label></div>
  <?php if (! $floors): ?><p class="muted">No open rooms in <?= esc($b['name']) ?>. Add them in <a class="linkbtn" href="<?= esc($base . '/hostel/rooms?b=' . $b['id'], 'attr') ?>">Rooms &amp; beds</a>.</p><?php endif ?>
  <?php foreach ($floors as $fl => $list): ?>
    <h2 class="fl-h"><?= esc($fl) ?></h2>
    <div class="rm-grid">
    <?php foreach ($list as $r): $free = count(array_filter($r['beds'], static fn ($d) => ! $d['alloc_id'] && $d['status'] === 'Available')); ?>
      <article class="rm" data-free="<?= $free ?>" data-q="<?= esc(mb_strtolower('room ' . $r['room_no'] . ' ' . implode(' ', array_column($r['beds'], 'student'))), 'attr') ?>">
        <h3>Room <?= esc($r['room_no']) ?><small><?= esc($r['room_type'] ?: '') ?> <?= $free ?> free</small></h3>
        <?php if ($r['keys']): ?><div class="keys">🔑 <?= esc(implode(', ', array_column($r['keys'], 'key_no'))) ?></div><?php endif ?>
        <div class="beds">
        <?php foreach ($r['beds'] as $d): $lbl = 'Room ' . $r['room_no'] . ', bed ' . $d['bed_no']; ?>
          <?php if ($d['alloc_id']): ?>
            <button type="button" class="bd taken" id="bed<?= $d['id'] ?>" data-taken='<?= esc(json_encode(['alloc' => (int) $d['alloc_id'], 'label' => $lbl, 'name' => $d['student'], 'cls' => $d['class_name'] ? $d['class_name'] . '-' . $d['section'] : '', 'adm' => $d['admission_no'], 'from' => $d['from_date'], 'enr' => $d['enrollment_id'] ? (int) $d['enrollment_id'] : null, 'sid' => (int) $d['student_id']]), 'attr') ?>'>
              <b>Bed <?= esc($d['bed_no']) ?></b><span><?= esc($d['student']) ?></span><small><?= esc($d['class_name'] ? $d['class_name'] . '-' . $d['section'] : '') ?> · since <?= d_fmt($d['from_date'], 'd M') ?></small></button>
          <?php elseif ($d['status'] === 'Blocked'): ?>
            <div class="bd blocked" title="<?= esc($d['note'] ?: 'Blocked', 'attr') ?>"><b>Bed <?= esc($d['bed_no']) ?></b><span>Blocked</span><small><?= esc($d['note'] ?: '') ?></small></div>
          <?php else: ?>
            <button type="button" class="bd free" id="bed<?= $d['id'] ?>" data-free="<?= $d['id'] ?>" data-label="<?= esc($lbl, 'attr') ?>"><b>Bed <?= esc($d['bed_no']) ?></b><span>Free</span><small>Tap to give</small></button>
          <?php endif ?>
        <?php endforeach ?>
        </div>
      </article>
    <?php endforeach ?>
    </div>
  <?php endforeach ?>
</section>
<?php endif ?>

<div class="modal" id="aModal" role="dialog" aria-modal="true" aria-labelledby="aT">
  <div class="sheet" style="max-width:620px">
    <div class="sheet-head"><h2 id="aT">Give bed</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div id="aSearch"><div class="field"><label for="aQ">Student <small class="muted"><?= $b && $b['type'] !== 'Co-ed' ? '(only ' . ($b['type'] === 'Boys' ? 'boys' : 'girls') . ' are listed)' : '' ?></small></label><input id="aQ" type="search" placeholder="Type name, admission no. or parent’s phone" autocomplete="off"></div><div class="res" id="aRes"></div></div>
    <div id="aPicked" style="display:none">
      <div class="pick"><div><b id="pName"></b><div class="small muted" id="pInfo"></div></div><button type="button" class="btn btn-ghost" id="pChange" style="min-height:32px;font-size:12px">Change</button></div>
      <div class="mf" style="margin-top:12px">
        <div class="field"><label for="aMonth">Hostel fees from</label><select id="aMonth"><?php foreach ($months as $m): ?><option value="<?= $m['month_no'] ?>" data-pos="<?= $m['position'] ?>" <?= (int) $m['month_no'] === $defMonth ? 'selected' : '' ?>><?= $MN[$m['month_no']] ?> <?= $m['year'] ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="aDate">Moving in on</label><input id="aDate" type="date" value="<?= $today ?>"></div>
        <div class="field full"><label for="aNote">Note <small class="muted">(optional)</small></label><input id="aNote" maxlength="255"></div>
        <div class="full"><b style="font-size:13px">Hostel fees for this student</b><div id="aFees" class="small muted">…</div></div>
      </div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button type="button" class="btn btn-brand" id="aGo" disabled>Give bed</button></div>
  </div>
</div>
<div class="modal" id="tModal" role="dialog" aria-modal="true" aria-labelledby="tT">
  <div class="sheet" style="max-width:520px">
    <div class="sheet-head"><h2 id="tT">Bed</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="who" id="tWho"></div>
    <div class="tabs2" role="tablist"><button type="button" class="on" data-tab="leave">Leaves hostel</button><button type="button" data-tab="shift">Shift to another bed</button></div>
    <div id="tabLeave" class="mf">
      <div class="field"><label for="lTill">Keep hostel fees till</label><select id="lTill"><option value="">Remove all unpaid hostel fees</option><?php foreach ($months as $m): ?><option value="<?= $m['month_no'] ?>" <?= (int) $m['month_no'] === $defMonth ? 'selected' : '' ?>><?= $MN[$m['month_no']] ?> <?= $m['year'] ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="lDate">Leaving on</label><input id="lDate" type="date" value="<?= $today ?>"></div>
      <div class="field full"><label for="lNote">Reason <small class="muted">(optional)</small></label><input id="lNote" maxlength="255"></div>
      <p class="small muted full" style="margin:0">Unpaid hostel months after that month are removed. Paid months never change.</p>
    </div>
    <div id="tabShift" style="display:none"><div class="field"><label for="sBed">Move to</label><select id="sBed"><option value="">Loading free beds…</option></select></div><p class="small muted" style="margin:6px 0 0">Hostel fees stay the same.</p></div>
    <div class="sheet-foot"><a class="btn btn-ghost" id="tFees" href="#">Fee bill</a><button type="button" class="btn btn-brand" id="tGo">Mark as left</button></div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  if (!document.getElementById('find')) return;
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var base = <?= json_encode($base . '/hostel/') ?>, feeUrl = <?= json_encode($base . '/fees/student/') ?>, csrfName = <?= json_encode(csrf_token()) ?>, csrf = <?= json_encode(csrf_hash()) ?>;
  var MN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], pos = {};
  [].forEach.call($('#aMonth').options, function (o) { pos[o.value] = +o.dataset.pos; });
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var post = function (url, data) { var fd = new FormData(); fd.append(csrfName, csrf); for (var k in data) fd.append(k, data[k]); return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { csrf = j.csrf || csrf; return j; }); };
  var done = function (j) { if (j.error) { U.notify.error(j.error); return false; } U.notify.success(j.message); setTimeout(function () { location.reload(); }, 900); return true; };
  // ---- find / filter
  var filter = function () { var q = $('#find').value.trim().toLowerCase(), only = $('#onlyFree').checked;
    document.querySelectorAll('.rm').forEach(function (r) { r.style.display = (!q || r.dataset.q.indexOf(q) > -1) && (!only || +r.dataset.free > 0) ? '' : 'none'; });
    document.querySelectorAll('.bd.hit').forEach(function (x) { x.classList.remove('hit'); });
    if (q.length > 2) document.querySelectorAll('.bd.taken').forEach(function (x) { if (x.textContent.toLowerCase().indexOf(q) > -1) x.classList.add('hit'); }); };
  $('#find').addEventListener('input', filter); $('#onlyFree').addEventListener('change', filter);
  if (location.hash) { var h = document.querySelector(location.hash); if (h) { h.classList.add('hit'); h.scrollIntoView({ block: 'center' }); } }
  // ---- give a free bed
  var bed = null, stu = null, heads = [], tm;
  var showFees = function () {
    if (!heads.length) { $('#aFees').innerHTML = 'This class has no hostel fee heads. Tick “Hostel students only” on a fee head and set its amount in Fee Structure. <a class="linkbtn" href="' + base + 'fees">Hostel fees</a>'; return; }
    var from = pos[$('#aMonth').value], total = 0;
    var rows = heads.map(function (h) { var n = h.months.filter(function (m) { return pos[m] != null && pos[m] >= from; }).length; total += n * h.amount;
      return '<tr><td>' + esc(h.name) + '</td><td class="n">' + money(h.amount) + '</td><td class="n">' + n + ' month' + (n === 1 ? '' : 's') + '</td><td class="n"><b>' + money(n * h.amount) + '</b></td></tr>'; }).join('');
    $('#aFees').innerHTML = '<table class="fees"><thead><tr><th>Fee head</th><th class="n">Each time</th><th class="n">Billed</th><th class="n">This session</th></tr></thead><tbody>' + rows + '<tr><td colspan="3" class="n"><b>Total</b></td><td class="n"><b>' + money(total) + '</b></td></tr></tbody></table>';
  };
  var pickStu = function (s) { stu = s; $('#aSearch').style.display = 'none'; $('#aPicked').style.display = ''; $('#pName').textContent = s.name; $('#pInfo').textContent = s.class_name + '-' + s.section + ' · ' + (s.admission_no || '') + ' · ' + (s.gender || '') + (s.father_name ? ' · ' + s.father_name : '');
    $('#aGo').disabled = false; $('#aFees').textContent = 'Loading…';
    fetch(base + 'allocate/fees?enr=' + s.enrollment_id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { heads = j.heads; showFees(); }); };
  var search = function () { var q = $('#aQ').value.trim();
    fetch(base + 'allocate/students?bed=' + bed.id + '&q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      $('#aRes').innerHTML = j.students.length ? j.students.map(function (s, i) { return '<button type="button" data-i="' + i + '"><span><b>' + esc(s.name) + '</b><br><small>' + esc(s.class_name + '-' + s.section) + ' · ' + esc(s.admission_no || '') + '</small></span><small>' + esc(s.gender || '') + '</small></button>'; }).join('') : '<p class="small muted">No student found without a bed' + (q ? ' for “' + esc(q) + '”' : '') + '.</p>';
      $('#aRes').onclick = function (e) { var b = e.target.closest('[data-i]'); if (b) pickStu(j.students[+b.dataset.i]); };
    }); };
  $('#aQ').addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(search, 250); });
  $('#pChange').onclick = function () { stu = null; $('#aSearch').style.display = ''; $('#aPicked').style.display = 'none'; $('#aGo').disabled = true; $('#aQ').focus(); };
  $('#aMonth').addEventListener('change', showFees);
  $('#aGo').onclick = function () { if (!stu) return; $('#aGo').disabled = true;
    post(base + 'allocate', { bed_id: bed.id, student_id: stu.student_id, from_month: $('#aMonth').value, from_date: $('#aDate').value, note: $('#aNote').value }).then(function (j) { if (!done(j)) $('#aGo').disabled = false; }); };
  // ---- a taken bed
  var cur = null, tab = 'leave';
  var setTab = function (t) { tab = t; document.querySelectorAll('[data-tab]').forEach(function (b) { b.classList.toggle('on', b.dataset.tab === t); }); $('#tabLeave').style.display = t === 'leave' ? '' : 'none'; $('#tabShift').style.display = t === 'shift' ? '' : 'none'; $('#tGo').textContent = t === 'leave' ? 'Mark as left' : 'Shift student';
    if (t === 'shift' && $('#sBed').options.length < 2) fetch(base + 'beds/free', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      $('#sBed').innerHTML = '<option value="">— Choose a free bed —</option>' + j.beds.map(function (d) { return '<option value="' + d.id + '">' + esc(d.building + ' (' + d.type + ') · Room ' + d.room_no + ' · Bed ' + d.bed_no + (d.floor ? ' · ' + d.floor : '')) + '</option>'; }).join(''); }); };
  document.querySelectorAll('[data-tab]').forEach(function (b) { b.onclick = function () { setTab(b.dataset.tab); }; });
  $('#tGo').onclick = function () {
    if (tab === 'shift') { if (!$('#sBed').value) { U.notify.error('Choose the bed to move to.'); return; } post(base + 'allocations/' + cur.alloc + '/shift', { bed_id: $('#sBed').value }).then(done); return; }
    U.confirm({ title: cur.name + ' leaves the hostel?', text: $('#lTill').value ? 'Hostel fees are kept till ' + $('#lTill').options[$('#lTill').selectedIndex].text + '; later unpaid months are removed.' : 'All unpaid hostel fees are removed.', danger: true, confirmText: 'Mark as left' })
      .then(function (ok) { if (ok) post(base + 'allocations/' + cur.alloc + '/vacate', { keep_till: $('#lTill').value, to_date: $('#lDate').value, note: $('#lNote').value }).then(done); });
  };
  document.addEventListener('click', function (e) {
    var f = e.target.closest('[data-free]'); if (f && f.classList.contains('bd')) { bed = { id: f.dataset.free }; stu = null; $('#aT').textContent = 'Give ' + f.dataset.label; $('#aQ').value = ''; $('#aSearch').style.display = ''; $('#aPicked').style.display = 'none'; $('#aGo').disabled = true; openModal('aModal'); search(); setTimeout(function () { $('#aQ').focus(); }, 60); return; }
    var t = e.target.closest('[data-taken]'); if (!t) return;
    cur = JSON.parse(t.dataset.taken); $('#tT').textContent = cur.label;
    $('#tWho').innerHTML = '<b>' + esc(cur.name) + '</b><span class="muted">' + esc(cur.cls) + ' · ' + esc(cur.adm || '') + '</span><span class="muted">In this bed since ' + esc(cur.from.split('-').reverse().join('-')) + '</span>';
    $('#tFees').style.display = cur.enr ? '' : 'none'; if (cur.enr) $('#tFees').href = feeUrl + cur.enr; setTab('leave'); openModal('tModal');
  });
})();
</script>
<?= $this->endSection() ?>
