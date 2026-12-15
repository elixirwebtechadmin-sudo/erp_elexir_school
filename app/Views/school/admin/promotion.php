<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$monthName = static fn ($m) => date('F', mktime(0, 0, 0, (int) $m, 1));
// default target for each class: the next class (by order) in the new session; same section name when it exists
$byClass = [];
foreach ($toSecs as $s) { $byClass[(int) $s['class_id']][] = $s; }
$classOrder = array_values(array_unique(array_map(static fn ($s) => (int) $s['class_id'], $toSecs)));
$sortOf = [];
foreach ($toSecs as $s) { $sortOf[(int) $s['class_id']] = (int) $s['sort_order']; }
$pick = static function (int $classId, string $secName) use ($byClass) {
    foreach ($byClass[$classId] ?? [] as $s) { if ($s['name'] === $secName) { return (int) $s['id']; } }
    return isset($byClass[$classId][0]) ? (int) $byClass[$classId][0]['id'] : null;
};
$nextFor = null; $sameFor = null; $isLast = false;
if ($sec) {
    $mySort  = (int) $sec['sort_order'];
    $higher  = array_filter($toSecs, static fn ($s) => (int) $s['sort_order'] > $mySort);
    usort($higher, static fn ($a, $b) => (int) $a['sort_order'] <=> (int) $b['sort_order']);
    $nextCls = $higher ? (int) $higher[0]['class_id'] : null;
    $nextFor = $nextCls ? $pick($nextCls, $sec['name']) : null;
    $sameFor = $pick((int) $sec['class_id'], $sec['name']);
    $isLast  = ! $nextCls;
}
$todo = array_values(array_filter($rows, static fn ($r) => $r['status'] === 'Studying' && $r['student_status'] === 'Active' && ! $r['next_id']));
?>
<style>
[hidden]{display:none!important}
.pbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px}.pbar select{min-height:42px;border:1px solid var(--line);border-radius:12px;padding:0 12px;background:var(--surface);color:var(--ink);font:inherit;font-weight:700;max-width:100%;min-width:0}
.pbar .parw{font-size:20px;color:var(--muted)}.pbar .pfrom{font-weight:800;padding:9px 14px;border-radius:12px;background:var(--surface-2);border:1px solid var(--line)}
.psecs{display:grid;gap:10px}.psecs .pcg{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.psecs .pcg b{min-width:80px;font-size:13px}
.psecs a{display:inline-flex;gap:8px;align-items:center;padding:7px 12px;border-radius:12px;border:1.5px solid var(--line);text-decoration:none;color:var(--ink);font-weight:700;font-size:13px;background:var(--surface)}
.psecs a:hover{border-color:var(--school)}.psecs a.on{border-color:var(--school);background:color-mix(in srgb,var(--school) 9%,var(--surface))}
.psecs a small{font-size:11px;font-weight:800;padding:1px 8px;border-radius:99px;background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}.psecs a small.ok{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}
.popts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:14px 0}@media(max-width:760px){.popts{grid-template-columns:1fr}}
.popt{display:flex;gap:10px;align-items:flex-start;padding:11px 12px;border:1.5px solid var(--line);border-radius:14px;cursor:pointer}.popt:has(input:checked){border-color:var(--school);background:color-mix(in srgb,var(--school) 6%,var(--surface))}
.popt input{margin-top:3px;accent-color:var(--school);width:17px;height:17px;flex:0 0 auto}.popt b{display:block;font-size:13.5px}.popt small{color:var(--muted);font-size:12px}
.pall{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:10px 12px;border-radius:14px;background:var(--surface-2);margin-bottom:10px;font-size:13px;font-weight:700}
.pall select{min-height:36px;border:1px solid var(--line);border-radius:10px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
.pt{overflow-x:auto;border:1px solid var(--line);border-radius:14px}
.pt table{border-collapse:collapse;width:100%;min-width:0!important}.pt th,.pt td{padding:8px 10px;border-bottom:1px solid var(--line);font-size:13px;text-align:left;vertical-align:middle}
.pt th{background:var(--surface-2);font-size:11px;text-transform:uppercase;color:var(--muted);white-space:nowrap}
.pt td select{min-width:110px!important;min-height:34px;border:1px solid var(--line);border-radius:9px;padding:0 6px;background:var(--surface);color:var(--ink);font:inherit;font-size:12.5px;max-width:150px;min-width:0}
.pt tr.done td{background:color-mix(in srgb,var(--c-green) 5%,var(--surface))}.pt tr.skip td{opacity:.5}
.pt .pnm b{display:block}.pt .pnm small{color:var(--muted)}
.pdue{font-weight:800;color:var(--c-red);white-space:nowrap}.pdue.z{color:var(--muted);font-weight:500}
.ptag{font-size:11px;font-weight:800;padding:2px 9px;border-radius:99px;white-space:nowrap}.ptag.g{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}.ptag.o{background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}.ptag.r{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
.pfoot{position:sticky;bottom:10px;z-index:5;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;padding:12px 14px;margin-top:14px;border-radius:16px;background:var(--surface);border:1px solid var(--line);box-shadow:0 8px 30px rgba(0,0,0,.12)}
.pfoot .psm{font-size:13px;display:flex;gap:12px;flex-wrap:wrap}.pfoot .psm b{font-size:15px}
.note2{font-size:13px;padding:10px 14px;border-radius:12px;background:color-mix(in srgb,var(--c-amber) 13%,var(--surface));border:1px solid color-mix(in srgb,var(--c-amber) 35%,transparent);margin-bottom:12px}
</style>
<section class="page-head">
  <div><h1>Student promotion</h1><p>Move students into the next session, one section at a time: promote to the next class, keep back (detain), mark passed out, or left. Unpaid fees can go with them as a “Previous Due” in the first fee month.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/promotion/history', 'attr') ?>">Promotion history</a></div>
</section>
<?php if (! $later): ?>
  <div class="card empty" style="padding:24px">There is no later session switched on. Add the next session in Configuration → Academic Session first.</div>
<?php else: ?>
<div class="pbar"><span class="pfrom"><?= esc($from['label']) ?></span><span class="parw">→</span>
  <select id="toSel" aria-label="Promote into"><?php foreach ($later as $s): ?><option value="<?= $s['id'] ?>"<?= $to && (int) $s['id'] === (int) $to['id'] ? ' selected' : '' ?>><?= esc($s['label']) ?></option><?php endforeach ?></select>
  <?php if ($to && ! $toSecs): ?><span class="ptag r">No classes switched on in <?= esc($to['label']) ?></span><?php endif ?>
</div>
<section class="card">
  <div class="card-head" style="margin-bottom:10px"><h2>1. Choose a section of <?= esc($from['label']) ?><small>the badge shows students still to move</small></h2></div>
  <div class="psecs"><?php $g = []; foreach ($fromSecs as $s) { $g[$s['class_name']][] = $s; } foreach ($g as $cn => $ss): ?>
    <div class="pcg"><b>Class <?= esc($cn) ?></b><?php foreach ($ss as $s): [$n, $left] = $counts[(int) $s['id']] ?? [0, 0]; ?>
      <a href="?to=<?= $to ? $to['id'] : '' ?>&amp;section=<?= $s['id'] ?>" class="<?= $sec && (int) $sec['id'] === (int) $s['id'] ? 'on' : '' ?>"><?= esc($s['name']) ?> <small class="<?= $left ? '' : 'ok' ?>"><?= $left ? $left . ' to do' : ($n ? '✓ done' : 'empty') ?></small></a>
    <?php endforeach ?></div>
  <?php endforeach ?></div>
</section>
<?php if ($sec && $to): ?>
<section class="card" style="margin-top:16px">
  <div class="card-head" style="margin-bottom:10px"><h2>2. Class <?= esc($sec['label']) ?> → <?= esc($to['label']) ?><small><?= count($rows) ?> students · <?= count($todo) ?> to move</small></h2></div>
  <?php if (! $first): ?><div class="note2">Fee months of <?= esc($to['label']) ?> are not set, so unpaid fees can’t be carried forward yet (Fee Management → Fee Months).</div><?php endif ?>
  <?php if (! $feeSet): ?><div class="note2">The fee structure of <?= esc($to['label']) ?> is not set yet. Students are moved, and their <?= esc($to['label']) ?> bills are made when you set it up and generate fees.</div><?php endif ?>
  <?php if ($todo): ?>
  <div class="pall"><span>For all ticked:</span>
    <select id="allAct" aria-label="Action for all"><option value="Promoted"<?= $isLast ? '' : ' selected' ?>>Promote</option><option value="Detained">Detain (same class)</option><option value="Passed out"<?= $isLast ? ' selected' : '' ?>>Passed out</option><option value="Left">Left school</option></select>
    <span>to</span><select id="allSec" aria-label="Class for all" data-next="<?= (int) $nextFor ?>" data-same="<?= (int) $sameFor ?>"><?php foreach ($toSecs as $s): ?><option value="<?= $s['id'] ?>"<?= (int) $s['id'] === (int) ($isLast ? $sameFor : $nextFor) ? ' selected' : '' ?>><?= esc($s['label']) ?></option><?php endforeach ?></select>
    <button type="button" class="btn btn-ghost" id="applyAll" style="min-height:36px">Apply to ticked</button>
    <?php if ($isLast): ?><span class="ptag o">Last class: passed out by default</span><?php endif ?>
  </div>
  <?php endif ?>
  <div class="pt"><table>
    <thead><tr><th><input type="checkbox" id="ckAll" aria-label="Tick all"<?= $todo ? ' checked' : ' disabled' ?>></th><th>Roll</th><th>Student</th><th>Attendance</th><th>Unpaid fees</th><th>What to do</th><th>Into</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $can = $r['status'] === 'Studying' && $r['student_status'] === 'Active' && ! $r['next_id']; ?>
      <tr data-enr="<?= $r['id'] ?>" data-due="<?= (float) $r['due'] ?>" class="<?= $can ? '' : 'done' ?>">
        <td><?= $can ? '<input type="checkbox" class="ck" checked aria-label="Include ' . esc($r['name'], 'attr') . '">' : '' ?></td>
        <td><?= (int) $r['roll_no'] ?></td>
        <td class="pnm"><b><?= esc($r['name']) ?></b><small><?= esc($r['admission_no']) ?></small></td>
        <td><?= $r['attendance_pct'] !== null ? (float) $r['attendance_pct'] . '%' : '<span class="muted">—</span>' ?></td>
        <td><span class="pdue<?= (float) $r['due'] > 0 ? '' : ' z' ?>"><?= (float) $r['due'] > 0 ? '₹' . number_format((float) $r['due'], 2) : 'Nil' ?></span></td>
        <?php if ($can): ?>
        <td><select class="pact" aria-label="What to do for <?= esc($r['name'], 'attr') ?>"><option value="Promoted"<?= $isLast ? '' : ' selected' ?>>Promote</option><option value="Detained">Detain</option><option value="Passed out"<?= $isLast ? ' selected' : '' ?>>Passed out</option><option value="Left">Left school</option></select></td>
        <td><select class="pto" data-next="<?= (int) $nextFor ?>" data-same="<?= (int) $sameFor ?>" aria-label="Class in <?= esc($to['label'], 'attr') ?>"><?php foreach ($toSecs as $s): ?><option value="<?= $s['id'] ?>"<?= (int) $s['id'] === (int) ($isLast ? $sameFor : $nextFor) ? ' selected' : '' ?>><?= esc($s['label']) ?></option><?php endforeach ?></select></td>
        <?php else: ?>
        <td colspan="2"><?php if ($r['next_id']): ?><span class="ptag g"><?= esc($r['promo_action'] ?: 'In') ?> · <?= esc($to['label']) ?> <?= esc($r['next_label']) ?></span><?= (float) $r['promo_carried'] > 0 ? ' <span class="small muted">₹' . number_format((float) $r['promo_carried'], 2) . ' carried</span>' : '' ?>
          <?php elseif ($r['status'] !== 'Studying'): ?><span class="ptag o"><?= esc($r['status']) ?></span><?php else: ?><span class="ptag r"><?= esc($r['student_status']) ?></span><?php endif ?>
          <?php if ($r['promo_id']): ?> <button type="button" class="linkbtn" data-undo="<?= $r['promo_id'] ?>" data-name="<?= esc($r['name'], 'attr') ?>">Undo</button><?php endif ?></td>
        <?php endif ?>
      </tr>
    <?php endforeach ?>
    <?php if (! $rows): ?><tr><td colspan="7" class="muted">No students in this section.</td></tr><?php endif ?>
    </tbody></table></div>
  <?php if ($todo): ?>
  <div class="popts">
    <label class="popt"><input type="checkbox" id="oCarry"<?= $first ? ' checked' : ' disabled' ?>><div><b>Carry unpaid fees to <?= esc($to['label']) ?> as “Previous Due”</b><small><?= $first ? 'One bill line in ' . $monthName($first[0]) . ' (the first fee month), due ' . date('d M Y', strtotime($first[1])) . '. The old session shows them as carried forward, so nothing is counted twice.' : 'Set the fee months first.' ?></small></div></label>
    <label class="popt"><input type="checkbox" id="oGen" checked><div><b>Make <?= esc($to['label']) ?> fee bills now</b><small>From the fee structure of the new class (can also be done later).</small></div></label>
    <label class="popt"><input type="checkbox" id="oRoll" checked><div><b>Keep roll numbers</b><small>When the same number is free in the new section; otherwise the next number.</small></div></label>
    <label class="popt"><input type="checkbox" id="oConc" checked><div><b>Keep fee concession</b><small>The student’s concession type goes with them.</small></div></label>
  </div>
  <div class="pfoot"><div class="psm" id="sum"></div><button type="button" class="btn btn-brand" id="go"><?= ic('check') ?>Move students</button></div>
  <?php endif ?>
</section>
<?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var toSel = $('#toSel'); if (toSel) toSel.onchange = function () { var u = new URL(location.href); u.searchParams.set('to', this.value); location.href = u; };
  var money = function (v) { return '₹' + (+v).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); };
  var rows = function () { return $$('tr[data-enr]').filter(function (tr) { var c = tr.querySelector('.ck'); return c && c.checked; }); };
  var sync = function (tr) { var a = tr.querySelector('.pact'), t = tr.querySelector('.pto'); if (!a) return; t.disabled = a.value === 'Passed out' || a.value === 'Left'; t.style.visibility = t.disabled ? 'hidden' : ''; tr.classList.toggle('skip', !tr.querySelector('.ck').checked); };
  var sum = function () { if (!$('#sum')) return; var c = { Promoted: 0, Detained: 0, 'Passed out': 0, Left: 0 }, due = 0;
    rows().forEach(function (tr) { var a = tr.querySelector('.pact').value; c[a]++; if ((a === 'Promoted' || a === 'Detained') && $('#oCarry') && $('#oCarry').checked) due += +tr.dataset.due; });
    var n = rows().length; $('#sum').innerHTML = '<span><b>' + n + '</b> ticked</span>' + Object.keys(c).filter(function (k) { return c[k]; }).map(function (k) { return '<span>' + k + ' <b>' + c[k] + '</b></span>'; }).join('') + (due ? '<span>Fees carried <b>' + money(due) + '</b></span>' : '');
    $('#go').disabled = !n; $('#go').lastChild.textContent = n ? 'Move ' + n + ' student' + (n === 1 ? '' : 's') : 'Move students'; };
  var follow = function (tr) { var a = tr.querySelector('.pact'), t = tr.querySelector('.pto'); if (!a) return; var v = a.value === 'Detained' ? t.dataset.same : a.value === 'Promoted' ? t.dataset.next : ''; if (+v) t.value = v; };
  $$('tr[data-enr]').forEach(function (tr) { sync(tr); tr.addEventListener('change', function (e) { if (e.target.classList.contains('pact')) follow(tr); sync(tr); sum(); }); });
  var ck = $('#ckAll'); if (ck) ck.onchange = function () { $$('.ck').forEach(function (c) { c.checked = ck.checked; sync(c.closest('tr')); }); sum(); };
  ['#oCarry', '#oGen', '#oRoll', '#oConc'].forEach(function (s) { if ($(s)) $(s).onchange = sum; });
  if ($('#allAct')) $('#allAct').onchange = function () { var t = $('#allSec'), v = this.value === 'Detained' ? t.dataset.same : this.value === 'Promoted' ? t.dataset.next : ''; if (+v) t.value = v; t.disabled = this.value === 'Passed out' || this.value === 'Left'; };
  var ap = $('#applyAll'); if (ap) ap.onclick = function () { var a = $('#allAct').value, t = $('#allSec').value; rows().forEach(function (tr) { tr.querySelector('.pact').value = a; tr.querySelector('.pto').value = t; sync(tr); }); sum(); U.notify.info('Applied to ' + rows().length + ' ticked students.'); };
  var go = $('#go'); if (go) go.onclick = function () {
    var list = rows().map(function (tr) { return { enr: +tr.dataset.enr, action: tr.querySelector('.pact').value, to_section: +tr.querySelector('.pto').value }; });
    if (!list.length) return;
    var to = toSel.selectedOptions[0].textContent, left = list.filter(function (r) { return r.action === 'Left' || r.action === 'Passed out'; }).length;
    U.confirm({ title: 'Move ' + list.length + ' student' + (list.length === 1 ? '' : 's') + ' into ' + to + '?', text: ($('#oCarry').checked ? 'Unpaid fees go with them as Previous Due. ' : '') + (left ? left + ' will be marked passed out / left and their student login switched off. ' : '') + 'You can undo this from Promotion history.', confirmText: 'Move' })
      .then(function (y) { if (!y) return; go.disabled = true; go.lastChild.textContent = 'Moving…';
        ewtPost(<?= json_encode($base . '/promotion') ?>, { data: JSON.stringify({ to: +toSel.value, rows: list, carry: $('#oCarry').checked ? 1 : 0, gen_fees: $('#oGen').checked ? 1 : 0, keep_roll: $('#oRoll').checked ? 1 : 0, keep_concession: $('#oConc').checked ? 1 : 0 }) }).then(function (j) {
          if (j.error) { U.notify.error(j.error); go.disabled = false; sum(); return; }
          U.notify.success(j.message, { duration: 8000 }); (j.failed || []).slice(0, 5).forEach(function (f) { U.notify.error(f, { duration: 9000 }); });
          setTimeout(function () { location.reload(); }, 1600); }).catch(function () { go.disabled = false; sum(); U.notify.error('Not saved. Try again.'); }); });
  };
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-undo]'); if (!b) return;
    U.confirm({ title: 'Undo ' + b.dataset.name + '’s promotion?', text: 'The new-session enrollment and its bills are removed and unpaid fees go back to this session.', danger: true, confirmText: 'Undo' }).then(function (y) { if (!y) return;
      ewtPost(<?= json_encode($base . '/promotion/undo') ?>, { id: b.dataset.undo }).then(function (j) { if (j.error) { U.notify.error(j.error); return; } (j.failed || []).forEach(function (f) { U.notify.error(f); }); if (!(j.failed || []).length) U.notify.success(j.message); setTimeout(function () { location.reload(); }, 1200); }); }); });
  sum();
})();
</script>
<?= $this->endSection() ?>
