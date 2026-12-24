<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php
$isNew  = empty($pkg['id']);
$v      = static fn (string $f) => esc(old($f, $pkg[$f] ?? ''));
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$type   = old('pricing_type', $pkg['pricing_type']);
?>
<section class="page-head">
  <div><h1><?= $isNew ? 'New package' : 'Edit ' . esc($pkg['name']) ?></h1>
    <p><?= $inUse ? $inUse . ' school(s) use this package. New prices apply from their next receipt; issued receipts never change.' : 'Set the price and which billing cycles schools may choose.' ?></p></div>
</section>
<form method="post" action="<?= $isNew ? site_url('super-admin/packages') : site_url('super-admin/packages/' . $pkg['id']) ?>" style="display:flex;flex-direction:column;gap:20px">
  <?= csrf_field() ?>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('layers') ?></span><h2>Package</h2></div>
    <div class="form-grid">
      <div class="field"><label for="name">Name</label><input id="name" name="name" required maxlength="60" value="<?= $v('name') ?>"><?= $err('name') ?></div>
      <div class="field"><label for="pricing_type">Pricing</label><select id="pricing_type" name="pricing_type">
        <option value="fixed" <?= $type === 'fixed' ? 'selected' : '' ?>>Fixed price per year</option>
        <option value="per_student" <?= $type === 'per_student' ? 'selected' : '' ?>>Rate per student per year</option></select></div>
      <div class="field" data-type="fixed"><label for="annual_price">Price per year (₹, excl. GST)</label><input id="annual_price" name="annual_price" type="number" min="1" step="1" value="<?= $v('annual_price') ?>"><?= $err('annual_price') ?></div>
      <div class="field" data-type="fixed"><label for="student_limit">Student limit <small class="muted">(empty = no limit)</small></label><input id="student_limit" name="student_limit" type="number" min="0" value="<?= $v('student_limit') ?>"></div>
      <div class="field" data-type="per_student"><label for="rate_per_student">Rate per student per year (₹)</label><input id="rate_per_student" name="rate_per_student" type="number" min="1" step="0.01" value="<?= $v('rate_per_student') ?>"><?= $err('rate_per_student') ?></div>
      <div class="field" data-type="per_student"><label for="min_students">Minimum students billed</label><input id="min_students" name="min_students" type="number" min="0" value="<?= $v('min_students') ?>"></div>
      <div class="field full"><label for="features">What's included</label><input id="features" name="features" maxlength="255" value="<?= $v('features') ?>"></div>
    </div>
  </section>
  <section class="card orange">
    <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Billing cycles<small>Negative % = discount, positive % = extra charge</small></h2></div>
    <table class="simple-table"><thead><tr><th>Cycle</th><th>Allowed</th><th>Adjustment %</th></tr></thead><tbody>
      <?php foreach (\App\Libraries\Billing::CYCLES as $k => $c): $cy = $pkg['cycles'][$k] ?? ['allowed' => 1, 'adjust_pct' => 0];
          $allowed = old('allowed') !== null ? ! empty(old('allowed')[$k]) : (bool) $cy['allowed']; ?>
        <tr><td><b><?= $c['label'] ?></b><div class="small muted"><?= 12 / $c['months'] ?> receipt<?= $c['months'] < 12 ? 's' : '' ?> a year</div></td>
          <td><input type="checkbox" name="allowed[<?= $k ?>]" value="1" <?= $allowed ? 'checked' : '' ?> style="width:20px;height:20px;min-height:0;accent-color:#7A4F00" aria-label="Allow <?= $c['label'] ?>"></td>
          <td><input type="number" name="adjust[<?= $k ?>]" step="0.5" min="-50" max="50" value="<?= esc(old('adjust')[$k] ?? (float) $cy['adjust_pct']) ?>" style="max-width:110px;min-height:40px;border-radius:10px;padding:0 10px" aria-label="<?= $c['label'] ?> adjustment"></td></tr>
      <?php endforeach ?>
    </tbody></table>
  </section>
  <?php if (! empty($pkg['id']) && ($inUse ?? 0) > 0): ?>
  <label style="display:flex;gap:10px;align-items:flex-start;font-size:14px;cursor:pointer;margin:4px 0 12px"><input type="checkbox" name="reprice_unpaid" value="1" style="width:20px;height:20px;min-height:0;margin-top:2px;accent-color:#7A4F00">
    <span><b>Also update unpaid bills of the <?= (int) $inUse ?> school(s) on this package</b><br><span class="small muted">If you change the price: unpaid receipts get the new price (same number, period and due date). Paid receipts never change. Left unticked, the new price applies from each school’s next receipt.</span></span></label>
  <?php endif ?>
  <div style="display:flex;gap:10px;justify-content:flex-end"><a class="btn btn-ghost" href="<?= site_url('super-admin/packages') ?>">Cancel</a><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save package</button></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var sel = document.getElementById('pricing_type');
  function sync() { document.querySelectorAll('[data-type]').forEach(function (f) { var on = f.dataset.type === sel.value; f.style.display = on ? '' : 'none'; f.querySelectorAll('input').forEach(function (i) { if (i.id === 'annual_price' || i.id === 'rate_per_student') i.required = on; }); }); }
  sel.onchange = sync; sync();
})();
</script>
<?= $this->endSection() ?>
