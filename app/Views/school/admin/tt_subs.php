<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Timetable;
$need    = $plan['need'];
$covered = count(array_filter($need, static fn ($n) => $n['cur'] && $n['cur']['sub_id']));
$noSub   = count(array_filter($need, static fn ($n) => $n['cur'] && ! $n['cur']['sub_id']));
$isWork  = in_array((int) date('N', strtotime($date)), $working, true);
$fmt     = static fn ($t) => $t ? date('g:i A', strtotime('2000-01-01 ' . $t)) : '';
?>
<?= view('school/admin/_tt_css') ?>
<style>
.sx{display:grid;grid-template-columns:330px minmax(0,1fr);gap:16px;align-items:start}@media(max-width:1000px){.sx{grid-template-columns:1fr}}.sx>*{min-width:0}
.dnav{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:14px}.dnav input{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;font:inherit;background:var(--surface);color:var(--ink)}
.dnav .btn{min-height:40px}.dnav b{font-size:16px;margin-left:6px}
.lf{display:grid;gap:10px}.lf .field{margin:0}.lf .two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px}.lf input,.lf select{max-width:100%;min-width:0}
.pchips{display:flex;gap:5px;flex-wrap:wrap}.pchips label{position:relative;cursor:pointer}.pchips input{position:absolute;opacity:0}.pchips span{display:inline-grid;place-items:center;min-width:34px;height:30px;border-radius:8px;border:1.5px solid var(--line);font-size:12px;font-weight:800}
.pchips input:checked+span{background:var(--school);border-color:var(--school);color:#fff}.pchips input:focus-visible+span{outline:2px solid var(--school);outline-offset:2px}
.lv{display:grid;gap:6px;margin-top:12px}.lv div{display:flex;gap:8px;align-items:center;padding:8px 10px;border:1px solid var(--line);border-radius:12px;font-size:13px}.lv div span{flex:1;min-width:0}.lv small{color:var(--muted)}
.ctiles{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.ctiles div{border:1px solid var(--line);border-radius:12px;padding:8px 12px;background:var(--surface-2)}.ctiles small{display:block;font-size:11px;color:var(--muted);font-weight:700}.ctiles b{font-size:18px}
.ctiles .g b{color:var(--c-green)}.ctiles .r b{color:var(--c-red)}
.cv{display:grid;gap:8px}
.ci{display:grid;grid-template-columns:70px minmax(0,1fr) minmax(0,1.3fr) 24px;gap:10px;align-items:center;padding:10px 12px;border:1.5px solid var(--line);border-radius:14px;background:var(--surface)}
.ci.done{border-color:color-mix(in srgb,var(--c-green) 50%,transparent);background:color-mix(in srgb,var(--c-green) 5%,var(--surface))}.ci.none{border-color:color-mix(in srgb,var(--c-amber) 50%,transparent)}
.ci .p b{display:block;font-size:15px}.ci .p small{color:var(--muted);font-size:11.5px}
.ci .w b{display:block;font-size:13.5px}.ci .w small{color:var(--muted);font-size:12px}
.ci select{width:100%;min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.ci .why{font-size:11.5px;color:var(--muted);margin-top:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ci .ok{color:var(--c-green);font-weight:800;text-align:center}
@media(max-width:640px){.ci{grid-template-columns:56px minmax(0,1fr) 22px}.ci .s{grid-column:1/-1}}
.rl{font-size:12.5px;display:grid;gap:4px;max-height:280px;overflow:auto}.rl a{display:flex;justify-content:space-between;gap:8px;padding:5px 8px;border-radius:8px;color:inherit;text-decoration:none}.rl a:hover{background:var(--surface-2)}
.pr-only{display:none}
@media print{.sidebar,.topbar,.page-head,.no-print{display:none!important}.sx{display:block}.card{box-shadow:none!important;border:0!important}
  .pr-only{display:block}.pr-table{width:100%;border-collapse:collapse}.pr-table th,.pr-table td{border:1px solid #888;padding:5px;font-size:12px;text-align:left}.cv{display:none}}
</style>
<section class="page-head">
  <div><h1>Staff leave &amp; substitutes</h1><p>Mark who is on leave; their periods from the timetable in use show up here. Give each to a free teacher: the best choices are listed first (same subject, teaches the class, lightest day). Teachers see their cover duties when they sign in.</p></div>
</section>
<div class="dnav no-print">
  <a class="btn btn-ghost" href="?date=<?= date('Y-m-d', strtotime($date . ' -1 day')) ?>" aria-label="Previous day">←</a>
  <input type="date" id="dt" value="<?= esc($date, 'attr') ?>" aria-label="Date">
  <a class="btn btn-ghost" href="?date=<?= date('Y-m-d', strtotime($date . ' +1 day')) ?>" aria-label="Next day">→</a>
  <?php if ($date !== date('Y-m-d')): ?><a class="btn btn-ghost" href="?">Today</a><?php endif ?>
  <b><?= date('l, d M Y', strtotime($date)) ?></b>
</div>
<?php if (! $plan['applied']): ?><div class="tt-note">No timetable is in use yet. <a href="<?= esc($base . '/tt/versions', 'attr') ?>">Generate and apply one</a> first.</div>
<?php elseif (! $isWork): ?><div class="tt-note">This is not a working day in the Period Master.</div><?php endif ?>
<div class="sx">
  <section class="card no-print">
    <div class="card-head" style="margin-bottom:10px"><h2>Add leave</h2></div>
    <form class="lf" id="lf">
      <div class="field"><label for="lU">Teacher</label><select id="lU" required><option value="">Choose…</option><?php foreach ($teachers as $id => $t): ?><option value="<?= $id ?>"><?= esc($t['name']) ?></option><?php endforeach ?></select></div>
      <div class="two"><div class="field"><label for="lF">From</label><input type="date" id="lF" value="<?= esc($date, 'attr') ?>"></div><div class="field"><label for="lT">To</label><input type="date" id="lT" value="<?= esc($date, 'attr') ?>"></div></div>
      <div class="field"><label>Periods <span class="small muted">(none ticked = whole day)</span></label><div class="pchips"><?php for ($i = 1; $i <= max(8, $periods ? max($periods) : 8); $i++): ?><label><input type="checkbox" value="<?= $i ?>"><span>P<?= $i ?></span></label><?php endfor ?></div></div>
      <div class="field"><label for="lR">Reason (optional)</label><input id="lR" maxlength="150" placeholder="e.g. sick leave, exam duty"></div>
      <button class="btn btn-brand" type="submit"><?= ic('check') ?>Save leave</button>
    </form>
    <div class="lv"><?php foreach ($plan['leaves'] as $l): ?><div><span><b><?= esc($l['name']) ?></b><br><small><?= $l['plist'] ? 'Periods ' . esc(implode(', ', $l['plist'])) : 'Whole day' ?><?= $l['reason'] ? ' · ' . esc($l['reason']) : '' ?></small></span><button type="button" class="act" data-unleave="<?= $l['id'] ?>" data-name="<?= esc($l['name'], 'attr') ?>" title="Remove leave" aria-label="Remove leave of <?= esc($l['name'], 'attr') ?>" style="color:var(--c-red)">✕</button></div><?php endforeach ?>
      <?php if (! $plan['leaves']): ?><p class="small muted" style="margin:0">Nobody on leave on this day.</p><?php endif ?></div>
    <?php if ($recent): ?><div class="card-head" style="margin:16px 0 6px"><h2 style="font-size:14px">Leave around this date</h2></div>
    <div class="rl"><?php foreach ($recent as $r): ?><a href="?date=<?= esc($r['date'], 'attr') ?>"><span><?= date('d M', strtotime($r['date'])) ?> · <?= esc($r['name']) ?></span><small class="muted"><?= $r['periods'] ? 'P' . esc($r['periods']) : 'day' ?><?= (int) $r['covered'] ? ' · ' . (int) $r['covered'] . ' covered' : '' ?></small></a><?php endforeach ?></div><?php endif ?>
  </section>
  <section class="card">
    <div class="card-head no-print" style="margin-bottom:10px"><h2>Periods to cover</h2>
      <div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-ghost" id="auto"<?= $need ? '' : ' disabled' ?>>Fill all with the best free teacher</button><button type="button" class="btn btn-ghost" onclick="window.print()"<?= $need ? '' : ' disabled' ?>><?= ic('print') ?>Print sheet</button></div></div>
    <div class="ctiles no-print"><div><small>To cover</small><b><?= count($need) ?></b></div><div class="g"><small>Covered</small><b><?= $covered ?></b></div><div class="<?= count($need) - $covered - $noSub ? 'r' : '' ?>"><small>Still open</small><b><?= count($need) - $covered - $noSub ?></b></div><?php if ($noSub): ?><div><small>No substitute</small><b><?= $noSub ?></b></div><?php endif ?></div>
    <?php if (! $need): ?><p class="muted"><?= $plan['leaves'] ? 'The teachers on leave have no periods on this day.' : 'Add a leave to see the periods that need a substitute.' ?></p><?php endif ?>
    <div class="cv">
      <?php foreach ($need as $n): $cur = $n['cur']; $state = $cur ? ($cur['sub_id'] ? 'done' : 'none') : ''; ?>
      <div class="ci <?= $state ?>">
        <div class="p"><b>P<?= $n['p'] ?></b><small><?= $n['time'] ? $fmt($n['time'][0]) : '' ?></small></div>
        <div class="w"><b><?= esc($n['label']) ?> · <?= esc($subjects[$n['sub']]['name'] ?? '—') ?></b><small><?= esc($teachers[$n['absent']]['name'] ?? '') ?> on leave</small></div>
        <div class="s"><select data-sec="<?= $n['sec'] ?>" data-p="<?= $n['p'] ?>" aria-label="Substitute for <?= esc($n['label'], 'attr') ?> period <?= $n['p'] ?>">
          <option value="">— Choose a substitute —</option>
          <?php foreach ($n['cands'] as $i => $c): ?><option value="<?= $c['id'] ?>" data-why="<?= esc($c['why'], 'attr') ?>"<?= $cur && (int) $cur['sub_id'] === $c['id'] ? ' selected' : '' ?>><?= $i < 3 ? '★ ' : '' ?><?= esc($c['name']) ?></option><?php endforeach ?>
          <option value="0"<?= $cur && ! $cur['sub_id'] ? ' selected' : '' ?>>No substitute (combine / free)</option>
        </select><div class="why"><?= $n['cands'] ? esc(($cur && $cur['sub_id'] ? array_values(array_filter($n['cands'], static fn ($c) => $c['id'] === (int) $cur['sub_id']))[0]['why'] ?? '' : $n['cands'][0]['name'] . ': ' . $n['cands'][0]['why'])) : 'No teacher is free then' ?></div></div>
        <div class="ok"><?= $state === 'done' ? '✓' : '' ?></div>
      </div>
      <?php endforeach ?>
    </div>
    <div class="pr-only"><h2 style="margin:0 0 4px"><?= esc($school['name']) ?> · Substitutions</h2><p style="margin:0 0 8px"><?= date('l, d M Y', strtotime($date)) ?></p>
      <table class="pr-table"><thead><tr><th>Period</th><th>Class</th><th>Subject</th><th>On leave</th><th>Substitute</th><th>Sign</th></tr></thead><tbody>
      <?php foreach ($need as $n): ?><tr><td>P<?= $n['p'] ?> <?= $n['time'] ? $fmt($n['time'][0]) : '' ?></td><td><?= esc($n['label']) ?></td><td><?= esc($subjects[$n['sub']]['name'] ?? '') ?></td><td><?= esc($teachers[$n['absent']]['name'] ?? '') ?></td><td><?= $n['cur'] ? ($n['cur']['sub_id'] ? esc($teachers[(int) $n['cur']['sub_id']]['name'] ?? '') : 'None') : '' ?></td><td style="width:90px"></td></tr><?php endforeach ?>
      </tbody></table></div>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/tt/') ?>, date = <?= json_encode($date) ?>;
  $('#dt').onchange = function () { if (this.value) location.href = '?date=' + this.value; };
  $('#lF').onchange = function () { if ($('#lT').value < this.value) $('#lT').value = this.value; };
  $('#lf').addEventListener('submit', function (e) { e.preventDefault();
    if (!$('#lU').value) { U.notify.error('Choose the teacher.'); return; }
    var ps = [].map.call(document.querySelectorAll('.pchips input:checked'), function (i) { return i.value; });
    ewtPost(base + 'leave', { user_id: $('#lU').value, from: $('#lF').value, to: $('#lT').value, 'periods[]': ps, reason: $('#lR').value }).then(function (j) {
      if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); setTimeout(function () { location.href = '?date=' + $('#lF').value; }, 700); }); });
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-unleave]'); if (!b) return;
    U.confirm({ title: 'Remove ' + b.dataset.name + '’s leave?', text: 'Their substitutes for this day are cancelled too.', danger: true, confirmText: 'Remove' }).then(function (y) { if (!y) return;
      ewtPost(base + 'leave/' + b.dataset.unleave + '/delete', {}).then(function (j) { if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); setTimeout(function () { location.reload(); }, 600); }); }); });
  document.querySelectorAll('.ci select').forEach(function (s) { s.addEventListener('change', function () {
    if (s.value === '') return; var row = s.closest('.ci'), opt = s.selectedOptions[0];
    var send = function (note) { ewtPost(base + 'substitute', { date: date, section: s.dataset.sec, period: s.dataset.p, sub: s.value, note: note || '' }).then(function (j) {
      if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message);
      row.classList.toggle('done', s.value !== '0'); row.classList.toggle('none', s.value === '0'); row.querySelector('.ok').textContent = s.value !== '0' ? '✓' : '';
      row.querySelector('.why').textContent = opt.dataset.why || (note ? 'Note: ' + note : ''); }); };
    if (s.value === '0') U.prompt({ title: 'No substitute', text: 'Optional note, e.g. “combined with 4-B” or “free period”.', value: '' }).then(function (v) { if (v === null) { s.value = ''; return; } send(v); });
    else send(''); }); });
  var a = $('#auto'); if (a) a.onclick = function () { a.disabled = true; ewtPost(base + 'substitute/auto', { date: date }).then(function (j) { a.disabled = false; if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); setTimeout(function () { location.reload(); }, 900); }); };
})();
</script>
<?= $this->endSection() ?>
