<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$url    = $base . '/config/months/' . $ses['id'];
$first  = reset($cal);
$lastC  = end($cal);
$yn     = static fn ($v) => '<span class="pill ' . ($v ? 'green' : 'red') . '" style="font-size:11px">' . ($v ? 'Yes' : 'No') . '</span>';
$seg    = static function (string $name, $value, string $id = '') {
    $h = '<div class="seg" role="radiogroup">';
    foreach ([1 => 'Yes', 0 => 'No'] as $v => $l) {
        $h .= '<label class="' . ($v ? 'yes' : 'no') . '"><input type="radio" name="' . $name . '" value="' . $v . '"' . ((string) $value === (string) $v ? ' checked' : '') . ($id ? ' data-f="' . $id . '"' : '') . ' required><span>' . $l . '</span></label>';
    }

    return $h . '</div>';
};
?>
<style>
.seg{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:4px;border-radius:14px;background:var(--surface-2);border:1px solid var(--line)}
.seg label{position:relative;cursor:pointer}.seg input{position:absolute;opacity:0;pointer-events:none}
.seg span{display:block;text-align:center;padding:8px;border-radius:10px;font-weight:600;font-size:13px;color:var(--muted)}
.seg .yes input:checked+span{background:var(--c-green);color:#FFF}.seg .no input:checked+span{background:var(--c-red);color:#FFF}
.seg input:focus-visible+span{outline:3px solid var(--gold);outline-offset:1px}
.m-grid{display:grid;grid-template-columns:minmax(0,360px) minmax(0,1fr);gap:22px;align-items:start}@media(max-width:1100px){.m-grid{grid-template-columns:minmax(0,1fr)}}
.money{display:flex;align-items:center;border:1.5px solid var(--line);border-radius:14px;background:var(--surface-2);overflow:hidden}.money span{padding:0 12px;color:var(--muted);font-weight:700}.money input{border:0!important;flex:1;min-width:0;background:transparent}
.mrow-month b{display:block}.mrow-month small{color:var(--muted)}
tr.past td{opacity:.65}
</style>

<section class="page-head">
  <div><h1>Session months</h1><p><?= esc($school['short_name'] ?: $school['name']) ?> · session <?= esc($ses['label']) ?> runs <b><?= month_name($first['month_no']) ?> <?= $first['year'] ?></b> → <b><?= month_name($lastC['month_no']) ?> <?= $lastC['year'] ?></b>. Set what is collected each month, the due date and the late fine.</p></div>
  <div class="page-actions">
    <form method="get" onchange="location.href=<?= esc(json_encode($base . '/config/months/'), 'attr') ?>+this.s.value" style="display:flex"><div class="field" style="min-width:170px"><select name="s" aria-label="Session">
      <?php foreach ($all as $a): ?><option value="<?= $a['id'] ?>" <?= (int) $a['id'] === (int) $ses['id'] ? 'selected' : '' ?>><?= esc($a['label']) ?><?= $a['is_current'] ? ' (working in)' : '' ?></option><?php endforeach ?></select></div></form>
    <a class="btn btn-ghost" href="<?= esc($base . '/config#sessions', 'attr') ?>">All sessions</a>
  </div>
</section>

<section class="stats" aria-label="Summary">
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('cal') ?></div></div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total months</div></article>
  <article class="stat green"><div class="stat-top"><div class="stat-icon"><?= ic('rupee') ?></div></div><div class="stat-value"><?= $stats['fees'] ?></div><div class="stat-label">Fees collection</div></article>
  <article class="stat orange"><div class="stat-top"><div class="stat-icon"><?= ic('bus') ?></div></div><div class="stat-value"><?= $stats['transport'] ?></div><div class="stat-label">Transport collection</div></article>
  <article class="stat red"><div class="stat-top"><div class="stat-icon"><?= ic('clock') ?></div></div><div class="stat-value"><?= $stats['fine'] ?></div><div class="stat-label">Months with fine</div></article>
</section>

<div class="m-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2>Add month<small><?= $missing ? count($missing) . ' month' . (count($missing) === 1 ? '' : 's') . ' not added yet' : 'All 12 months are added' ?></small></h2></div>
    <?php if (! $missing): ?>
      <div class="note green"><span>Every month of <?= esc($ses['label']) ?> is set up. Use the edit button in the list to change a month.</span></div>
    <?php else: ?>
    <form method="post" action="<?= esc($url, 'attr') ?>" style="display:flex;flex-direction:column;gap:14px">
      <?= csrf_field() ?>
      <div class="field"><label for="aMonth">Month name</label><select id="aMonth" name="month_no" required>
        <option value="">Select month</option><?php foreach ($missing as $c): ?><option value="<?= $c['month_no'] ?>" data-year="<?= $c['year'] ?>" <?= (string) old('month_no') === (string) $c['month_no'] ? 'selected' : '' ?>><?= month_name($c['month_no']) ?> <?= $c['year'] ?></option><?php endforeach ?></select><?= $err('month_no') ?></div>
      <div class="field"><label>Full collection <small class="muted">(whole year’s fee in this month)</small></label><?= $seg('full_collection', old('full_collection') ?? '0') ?></div>
      <div class="field"><label>Fees collection</label><?= $seg('fees_collection', old('fees_collection') ?? '1') ?></div>
      <div class="field"><label>Transport collection</label><?= $seg('transport_collection', old('transport_collection') ?? '1') ?></div>
      <div class="field"><label for="aDue">Due date</label><input id="aDue" name="due_date" type="date" required value="<?= esc(old('due_date') ?? '') ?>"><?= $err('due_date') ?></div>
      <div class="form-grid" style="grid-template-columns:1fr 1fr">
        <div class="field"><label for="aFine">Fine amount</label><div class="money"><span>₹</span><input id="aFine" name="fine_amount" type="number" min="0" step="1" required value="<?= esc(old('fine_amount') ?? '0') ?>"></div><?= $err('fine_amount') ?></div>
        <div class="field"><label for="aType">Fine type</label><select id="aType" name="fine_type" required><option value="daily" <?= old('fine_type') === 'monthly' ? '' : 'selected' ?>>Per day late</option><option value="monthly" <?= old('fine_type') === 'monthly' ? 'selected' : '' ?>>Once a month</option></select></div>
      </div>
      <label style="display:flex;gap:8px;align-items:center;font-size:13px"><input type="checkbox" name="apply_all" value="1" style="width:18px;height:18px;min-height:0;accent-color:#7A4F00">Use the same settings and due day for every month</label>
      <button class="btn btn-brand" type="submit"><?= ic('check') ?>Save month</button>
    </form>
    <?php endif ?>
    <form method="post" action="<?= esc($url . '/generate', 'attr') ?>" style="display:flex;flex-direction:column;gap:8px;border-top:1px dashed var(--line);padding-top:14px">
      <?= csrf_field() ?>
      <b style="font-size:13.5px">Generate all months</b>
      <span class="small muted">Adds the missing months of <?= esc($ses['label']) ?> in one go.</span>
      <?php if ($others): ?><select name="from" aria-label="Copy settings from" style="min-height:42px;border-radius:12px;padding:0 10px"><option value="">Default settings (due on the 15th, no fine)</option><?php foreach ($others as $o): ?><option value="<?= $o['id'] ?>">Copy settings from <?= esc($o['label']) ?></option><?php endforeach ?></select><?php endif ?>
      <button class="btn btn-ghost" type="submit" <?= $missing ? '' : 'disabled' ?>><?= ic('refresh') ?>Generate <?= esc($ses['label']) ?></button>
    </form>
  </section>

  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Months list <small><?= $stats['total'] ?> of 12</small></h2></div>
    <?php if (! $months): ?><div class="empty">No months yet. Click <b>Generate <?= esc($ses['label']) ?></b> to add all 12.</div><?php else: ?>
    <div class="table-wrap"><table class="simple-table" style="min-width:620px"><thead><tr><th>#</th><th>Month</th><th>Full</th><th>Fees</th><th>Transport</th><th>Due date</th><th>Fine</th><th style="text-align:right">Actions</th></tr></thead><tbody>
      <?php foreach ($months as $i => $m): $past = $m['due_date'] < date('Y-m-d'); ?>
        <tr class="<?= $past ? 'past' : '' ?>">
          <td class="muted"><?= $i + 1 ?></td>
          <td class="mrow-month"><b><?= month_name((int) $m['month_no']) ?></b><small><?= (int) $m['year'] ?></small></td>
          <td><?= $yn($m['full_collection']) ?></td><td><?= $yn($m['fees_collection']) ?></td><td><?= $yn($m['transport_collection']) ?></td>
          <td class="nowrap"><?= d_fmt($m['due_date']) ?><?= $past ? '<div class="small muted">passed</div>' : '' ?></td>
          <td class="nowrap"><b><?= inr($m['fine_amount']) ?></b><?= (float) $m['fine_amount'] > 0 ? ' <span class="small muted">/ ' . ($m['fine_type'] === 'daily' ? 'day' : 'month') . '</span>' : '' ?></td>
          <td><div class="row-actions">
            <button type="button" class="act" data-edit='<?= esc(json_encode($m), 'attr') ?>' title="Edit" aria-label="Edit <?= month_name((int) $m['month_no']) ?>"><?= ic('edit', 'width:16px;height:16px') ?></button>
            <form class="inline-form" method="post" action="<?= esc($url . '/delete/' . $m['id'], 'attr') ?>" data-confirm="You can add it back with Generate." data-confirm-title="Remove <?= month_name((int) $m['month_no']) ?> <?= (int) $m['year'] ?>?" data-danger data-confirm-text="Remove"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= month_name((int) $m['month_no']) ?>" style="color:var(--c-red)"><?= ic('trash', 'width:16px;height:16px') ?></button></form>
          </div></td>
        </tr>
      <?php endforeach ?>
    </tbody></table></div><?php endif ?>
  </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<div class="modal" id="editModal" role="dialog" aria-modal="true" aria-labelledby="emTitle">
  <form class="sheet" method="post" action="<?= esc($url, 'attr') ?>" style="max-width:460px">
    <?= csrf_field() ?><input type="hidden" name="id" id="eId"><input type="hidden" name="month_no" id="eMonth">
    <div class="sheet-head"><h2 id="emTitle">Edit month</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="field"><label>Full collection</label><?= $seg('full_collection', '0', 'full_collection') ?></div>
    <div class="field"><label>Fees collection</label><?= $seg('fees_collection', '1', 'fees_collection') ?></div>
    <div class="field"><label>Transport collection</label><?= $seg('transport_collection', '1', 'transport_collection') ?></div>
    <div class="field"><label for="eDue">Due date</label><input id="eDue" name="due_date" type="date" required></div>
    <div class="form-grid" style="grid-template-columns:1fr 1fr">
      <div class="field"><label for="eFine">Fine amount</label><div class="money"><span>₹</span><input id="eFine" name="fine_amount" type="number" min="0" step="1" required></div></div>
      <div class="field"><label for="eType">Fine type</label><select id="eType" name="fine_type"><option value="daily">Per day late</option><option value="monthly">Once a month</option></select></div>
    </div>
    <label style="display:flex;gap:8px;align-items:center;font-size:13px"><input type="checkbox" name="apply_all" value="1" style="width:18px;height:18px;min-height:0;accent-color:#7A4F00">Use these settings and due day for every month</label>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var $ = function (s) { return document.getElementById(s); };
  var names = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  function limits(input, m, y) { var f = new Date(y, m - 1, 1), l = new Date(y, m + 1, 0); input.min = f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-01'; input.max = l.getFullYear() + '-' + String(l.getMonth() + 1).padStart(2, '0') + '-' + String(l.getDate()).padStart(2, '0'); }
  var am = $('aMonth');
  if (am) am.onchange = function () { var o = am.selectedOptions[0]; if (!o.value) return; var m = +o.value, y = +o.dataset.year; limits($('aDue'), m, y); if (!$('aDue').value) $('aDue').value = y + '-' + String(m).padStart(2, '0') + '-15'; };
  document.querySelectorAll('[data-edit]').forEach(function (b) {
    b.onclick = function () {
      var m = JSON.parse(b.dataset.edit);
      $('emTitle').textContent = 'Edit ' + names[+m.month_no] + ' ' + m.year; $('eId').value = m.id; $('eMonth').value = m.month_no;
      ['full_collection', 'fees_collection', 'transport_collection'].forEach(function (f) { document.querySelectorAll('#editModal input[data-f="' + f + '"]').forEach(function (r) { r.checked = String(r.value) === String(+m[f]); }); });
      $('eDue').value = m.due_date; limits($('eDue'), +m.month_no, +m.year); $('eFine').value = Math.round(+m.fine_amount); $('eType').value = m.fine_type;
      openModal('editModal');
    };
  });
})();
</script>
<?= $this->endSection() ?>
