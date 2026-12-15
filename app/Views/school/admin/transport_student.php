<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$MN  = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$t   = $t ?: ['status' => 0, 'area_id' => null, 'start_month' => null, 'end_month' => null, 'pickup_trip_id' => null, 'drop_trip_id' => null, 'conc_type' => 'none', 'conc_value' => 0, 'conc_note' => null];
$an  = array_column($areas, 'name', 'id');
$fee = array_column($areas, 'fee', 'id');
$tot = ['bill' => 0, 'conc' => 0, 'paid' => 0, 'due' => 0];
foreach ($lines as $l) { $tot['bill'] += $l['amount']; $tot['conc'] += $l['concession']; $tot['paid'] += $l['paid'] + $l['discount']; $tot['due'] += max(0, $l['due']); }
$mOpt = static function ($sel, string $first) use ($months, $MN): string {
    $o = '<option value="">' . $first . '</option>';
    foreach ($months as $m) { $o .= '<option value="' . $m['no'] . '"' . ((int) $sel === $m['no'] ? ' selected' : '') . '>' . $MN[$m['no']] . ' ' . $m['year'] . ($m['transport'] ? '' : ' (no transport fee)') . '</option>'; }
    return $o;
};
?>
<style>
.ts{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,440px);gap:20px;align-items:start}@media(max-width:1100px){.ts{grid-template-columns:minmax(0,1fr)}}
.ts>*,.ts>div>*{min-width:0}
.tf{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px 14px}@media(max-width:560px){.tf{grid-template-columns:minmax(0,1fr)}}.tf .full{grid-column:1/-1}
.tf>*{min-width:0}
.tf select,.tf input{width:100%;min-width:0;max-width:100%;box-sizing:border-box;text-overflow:ellipsis}
.tf .btn{max-width:100%}
.tiles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(max-width:700px){.tiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tile{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2)}.tile small{display:block;color:var(--muted);font-size:11.5px;font-weight:600}.tile b{display:block;font-size:18px;margin-top:2px}
.ml{width:100%;border-collapse:collapse;font-size:13px}
.ml th,.ml td{padding:8px 10px;border-bottom:1px solid var(--line);text-align:left}
.ml th{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);background:var(--surface-2)}
.ml td.n,.ml th.n{text-align:right;white-space:nowrap}
.ml tr.off td{color:var(--muted)}
.pill{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px}
.pill.paid{background:color-mix(in srgb,var(--c-green) 15%,transparent);color:var(--c-green)}.pill.due{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}.pill.part{background:color-mix(in srgb,var(--c-amber) 18%,transparent)}
.head{display:flex;gap:12px;align-items:center;margin-bottom:14px}.head h2{margin:0;font-size:18px}.head .sub{font-size:13px;color:var(--muted)}
</style>
<section class="page-head">
  <div><h1>Student transport</h1><p>Area, months, buses and concession for <?= esc($e['name']) ?>, and each month’s transport fee.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/assign', 'attr') ?>">← Assign students</a><a class="btn btn-brand" href="<?= esc($base . '/transport/collect/' . $e['id'], 'attr') ?>"><?= ic('rupee') ?>Collect transport fee</a></div>
</section>
<div class="ts">
  <section class="card blue">
    <div class="head"><div><h2><?= esc($e['name']) ?></h2><div class="sub">Class <?= esc($e['class_name'] . '-' . $e['section']) ?> · Adm. no. <?= esc($e['admission_no']) ?> · <?= esc($e['father_name'] ?: '') ?> <?= $e['father_phone'] ? '· ' . esc($e['father_phone']) : '' ?></div></div></div>
    <div class="tiles">
      <div class="tile"><small>Transport fee</small><b><?= inr($tot['bill']) ?></b></div>
      <div class="tile"><small>Concession</small><b><?= inr($tot['conc']) ?></b></div>
      <div class="tile"><small>Paid</small><b><?= inr($tot['paid']) ?></b></div>
      <div class="tile"><small>Unpaid</small><b><?= inr($tot['due']) ?></b></div>
    </div>
    <div style="overflow-x:auto"><table class="ml"><thead><tr><th>Month</th><th>Area</th><th class="n">Fee</th><th class="n">Concession</th><th class="n">Paid</th><th class="n">Left</th><th></th></tr></thead><tbody>
    <?php foreach ($months as $m): $l = $lines[$m['no']] ?? null; ?>
      <tr class="<?= $l ? '' : 'off' ?>"><td><b><?= $MN[$m['no']] ?></b> <?= $m['year'] ?></td>
        <?php if (! $l): ?><td colspan="6" class="small"><?= $m['transport'] ? 'Not taking transport' : 'No transport fee this month' ?></td>
        <?php else: $left = (float) $l['due']; ?>
          <td><?= esc($l['area_name'] ?: '—') ?></td><td class="n"><?= inr($l['amount']) ?></td><td class="n"><?= (float) $l['concession'] ? inr($l['concession']) : '—' ?></td>
          <td class="n"><?= (float) $l['paid'] + (float) $l['discount'] ? inr($l['paid'] + $l['discount']) : '—' ?></td><td class="n"><?= $left > 0 ? inr($left) : '—' ?></td>
          <td><span class="pill <?= $left <= 0 ? 'paid' : ((float) $l['paid'] + (float) $l['discount'] > 0 ? 'part' : ($l['due_on'] <= date('Y-m-d') ? 'due' : '')) ?>"><?= $left <= 0 ? 'Paid' : ((float) $l['paid'] + (float) $l['discount'] > 0 ? 'Part paid' : ($l['due_on'] <= date('Y-m-d') ? 'Due' : 'Upcoming')) ?></span></td>
        <?php endif ?></tr>
    <?php endforeach ?>
    </tbody></table></div>
  </section>
  <div style="display:grid;gap:20px">
    <section class="card purple">
      <div class="card-head"><span class="hic"><?= ic('bus') ?></span><h2>Transport settings</h2></div>
      <form method="post" id="tsForm" action="<?= esc($base . '/transport/student/' . $e['id'], 'attr') ?>" class="tf">
        <?= csrf_field() ?>
        <div class="field"><label for="sOn">Transport</label><select id="sOn" name="status"><option value="1" <?= $t['status'] ? 'selected' : '' ?>>Yes</option><option value="0" <?= $t['status'] ? '' : 'selected' ?>>No / stopped</option></select></div>
        <div class="field"><label for="sArea">Area</label><select id="sArea" name="area_id"><option value="">— Choose —</option><?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>" <?= (int) $t['area_id'] === $a['id'] ? 'selected' : '' ?> <?= $a['fee'] > 0 || (int) $t['area_id'] === $a['id'] ? '' : 'disabled' ?>><?= esc($a['name']) ?><?= $a['fee'] > 0 ? ' · ₹' . (float) $a['fee'] : ' (no fee)' ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="sStart">Start month</label><select id="sStart" name="start_month"><?= $mOpt($t['start_month'], '— Choose —') ?></select></div>
        <div class="field"><label for="sEnd">End month</label><select id="sEnd" name="end_month"><?= $mOpt($t['end_month'], 'Till session end') ?></select></div>
        <div class="field"><label for="sPick">Pickup bus</label><select id="sPick" name="pickup_trip_id" data-dir="pickup" data-cur="<?= (int) $t['pickup_trip_id'] ?>"></select></div>
        <div class="field"><label for="sDrop">Drop bus</label><select id="sDrop" name="drop_trip_id" data-dir="drop" data-cur="<?= (int) $t['drop_trip_id'] ?>"></select></div>
        <div class="field"><label for="sCt">Concession</label><select id="sCt" name="conc_type"><option value="none">None</option><option value="amount" <?= $t['conc_type'] === 'amount' ? 'selected' : '' ?>>₹ off a month</option><option value="percent" <?= $t['conc_type'] === 'percent' ? 'selected' : '' ?>>% off</option></select></div>
        <div class="field"><label for="sCv">Concession value</label><input id="sCv" name="conc_value" type="number" min="0" step="0.01" value="<?= $t['conc_type'] === 'none' ? '' : (float) $t['conc_value'] ?>"></div>
        <div class="field full"><label for="sCn">Concession reason</label><input id="sCn" name="conc_note" maxlength="150" value="<?= esc($t['conc_note'] ?? '', 'attr') ?>"></div>
        <p class="small muted full" id="sumLine" style="margin:0"></p>
        <div class="full"><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save transport</button></div>
      </form>
    </section>
    <?php if ($t['status'] && $t['area_id']): ?>
    <section class="card green">
      <div class="card-head"><span class="hic"><?= ic('pin') ?></span><h2>Change area from a month<small>Moved house in the middle of the year</small></h2></div>
      <form method="post" action="<?= esc($base . '/transport/student/' . $e['id'] . '/area', 'attr') ?>" class="tf" data-confirm="Months from the chosen month are billed at the new area’s fee. Earlier months, and any paid month, keep the old area." data-confirm-title="Change area?" data-confirm-text="Change area">
        <?= csrf_field() ?>
        <div class="field"><label for="cArea">New area</label><select id="cArea" name="area_id" required><option value="">— Choose —</option><?php foreach ($areas as $a): if ($a['id'] === (int) $t['area_id'] || $a['fee'] <= 0) { continue; } ?><option value="<?= $a['id'] ?>"><?= esc($a['name']) ?> · ₹<?= (float) $a['fee'] ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="cFrom">From month</label><select id="cFrom" name="from_month" required><?= $mOpt(null, '— Choose —') ?></select></div>
        <div class="full"><button class="btn btn-ghost" type="submit">Change area</button></div>
      </form>
    </section>
    <?php endif ?>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var trips = <?= json_encode($trips) ?>, fees = <?= json_encode(array_map('floatval', $fee)) ?>, months = <?= json_encode($months) ?>;
  var f = document.getElementById('tsForm'), $ = function (s) { return f.querySelector(s); };
  var fill = function () {
    var area = +$('#sArea').value;
    ['#sPick', '#sDrop'].forEach(function (s) { var el = $(s), cur = el.value || el.dataset.cur, list = trips.filter(function (t) { return t.dir === el.dataset.dir && t.areas.indexOf(area) > -1; });
      el.innerHTML = '<option value="">' + (area && !list.length ? 'No bus goes to this area' : '— Choose —') + '</option>' + list.map(function (t) { return '<option value="' + t.id + '"' + (+cur === t.id ? ' selected' : '') + '>' + EwtUI.escape(t.label) + '</option>'; }).join(''); el.dataset.cur = ''; });
  };
  var sum = function () {
    var on = $('#sOn').value === '1', fee = fees[$('#sArea').value] || 0, t = $('#sCt').value, v = +$('#sCv').value || 0;
    $('#sCv').disabled = t === 'none';
    var c = t === 'percent' ? fee * Math.min(v, 100) / 100 : t === 'amount' ? Math.min(v, fee) : 0, s = $('#sStart').value, e = $('#sEnd').value, ps = -1, pe = 99, n = 0;
    months.forEach(function (m) { if (+s === m.no) ps = m.pos; if (+e === m.no) pe = m.pos; });
    months.forEach(function (m) { if (m.transport && m.pos >= ps && m.pos <= pe && ps > -1) n++; });
    document.getElementById('sumLine').textContent = !on ? (e ? 'Transport stops: fees are kept till the end month; later unpaid months are removed.' : 'Transport off: all unpaid transport months are removed. Choose an end month to keep fees till then.')
      : !fee ? 'Choose the area.' : ps < 0 ? 'Choose the start month.' : n + ' month' + (n === 1 ? '' : 's') + ' × ₹' + (fee - c).toLocaleString('en-IN') + ' = ₹' + (n * (fee - c)).toLocaleString('en-IN') + (c ? ' (after ₹' + c.toLocaleString('en-IN') + ' concession a month)' : '') + '. Paid months are not changed.';
  };
  $('#sArea').addEventListener('change', fill); f.addEventListener('change', sum); f.addEventListener('input', sum);
  fill(); sum();
})();
</script>
<?= $this->endSection() ?>
