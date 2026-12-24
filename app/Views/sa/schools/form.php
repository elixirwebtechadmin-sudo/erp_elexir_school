<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php
$isNew  = empty($school['id']);
$v      = static fn (string $f) => esc(old($f, $school[$f] ?? ''));
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$action = $isNew ? site_url('super-admin/schools') : site_url('super-admin/schools/' . $school['id']);
?>
<section class="page-head">
  <div><h1><?= $isNew ? 'Add a school' : 'Edit ' . esc($school['name']) ?></h1>
    <p><?= $isNew ? 'Onboard a school: its details, branding, billing and the school admin login.' : 'Billing changes apply from the next receipt. Paid and issued receipts never change.' ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= $isNew ? site_url('super-admin/schools') : site_url('super-admin/schools/' . $school['id']) ?>">Cancel</a></div>
</section>

<?php if (! empty($lead)): ?>
  <div class="note green"><?= ic('target') ?><span>Onboarding lead <b><?= esc($lead['school_name']) ?></b> (<?= esc($lead['contact_name']) ?>). The lead is marked <b>Won</b> when you save.</span></div>
<?php endif ?>

<form method="post" action="<?= $action ?>" enctype="multipart/form-data" id="schoolForm" style="display:flex;flex-direction:column;gap:20px">
  <?= csrf_field() ?>
  <?php if (! empty($lead)): ?><input type="hidden" name="lead_id" value="<?= (int) $lead['id'] ?>"><?php endif ?>

  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>School details</h2></div>
    <div class="form-grid">
      <div class="field full"><label for="name">School name</label><input id="name" name="name" required maxlength="150" value="<?= $v('name') ?>" placeholder="Sunrise Public School"><?= $err('name') ?></div>
      <div class="field"><label for="code">Short code <small class="muted">(2–6 letters, starts every student ID)</small></label><input id="code" name="code" required maxlength="6" pattern="[A-Za-z]{2,6}" style="text-transform:uppercase" value="<?= $v('code') ?>" placeholder="SPS"><?= $err('code') ?></div>
      <div class="field"><label for="slug">Web name <small class="muted">(login link and custom module folder)</small></label><input id="slug" name="slug" required maxlength="80" pattern="[a-z0-9\-_]+" value="<?= $v('slug') ?>" placeholder="sunrise-public-school"><?= $err('slug') ?></div>
      <div class="field"><label for="city">City</label><input id="city" name="city" required maxlength="80" value="<?= $v('city') ?>"><?= $err('city') ?></div>
      <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" maxlength="20" value="<?= $v('phone') ?>"><?= $err('phone') ?></div>
      <div class="field"><label for="admin_email">Office email</label><input id="admin_email" name="admin_email" type="email" value="<?= $v('admin_email') ?>"><?= $err('admin_email') ?></div>
      <div class="field"><label for="address">Address</label><input id="address" name="address" maxlength="255" value="<?= $v('address') ?>"></div>
    </div>
  </section>

  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('shield') ?></span><h2>Branding<small>Shown on the school's own login page and panel</small></h2></div>
    <div class="form-grid">
      <div class="field"><label for="logo">Logo <small class="muted">(PNG, JPG, WEBP or SVG, up to 1 MB)</small></label><input id="logo" name="logo" type="file" accept="image/*"><?= $err('logo') ?>
        <?php if (! empty($school['logo_url'])): ?><div style="display:flex;gap:10px;align-items:center;margin-top:6px"><img src="<?= base_url($school['logo_url']) ?>" alt="Current logo" style="width:44px;height:44px;border-radius:12px;object-fit:cover"><label style="font-size:13px;display:flex;gap:6px;align-items:center"><input type="checkbox" name="remove_logo" value="1" style="width:16px;height:16px;min-height:0">Remove logo</label></div><?php endif ?></div>
      <div class="field"><label for="brand_color">Brand colour</label><input id="brand_color" name="brand_color" type="color" value="<?= $v('brand_color') ?>" style="padding:4px;height:48px"><?= $err('brand_color') ?></div>
      <div class="field full"><label for="tagline">Tagline</label><input id="tagline" name="tagline" maxlength="150" value="<?= $v('tagline') ?>" placeholder="Learning for life"></div>
    </div>
  </section>

  <section class="card orange">
    <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Package &amp; billing<small>Receipts are created automatically at the start of each cycle</small></h2></div>
    <div class="form-grid">
      <div class="field"><label for="package_id">Package</label><select id="package_id" name="package_id" required>
        <?php foreach ($packages as $p): ?><option value="<?= $p['id'] ?>" data-type="<?= $p['pricing_type'] ?>" <?= (int) old('package_id', $school['package_id']) === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?> — <?= $p['pricing_type'] === 'per_student' ? inr($p['rate_per_student']) . '/student/yr (min ' . $p['min_students'] . ')' : inr($p['annual_price']) . '/yr' ?><?= $p['is_active'] ? '' : ' (inactive)' ?></option><?php endforeach ?>
      </select><?= $err('package_id') ?></div>
      <div class="field"><label for="billing_cycle">Billing cycle</label><select id="billing_cycle" name="billing_cycle" required>
        <?php foreach (\App\Libraries\Billing::CYCLES as $k => $c): ?><option value="<?= $k ?>" <?= old('billing_cycle', $school['billing_cycle']) === $k ? 'selected' : '' ?>><?= $c['label'] ?> (<?= 12 / $c['months'] ?> receipt<?= $c['months'] < 12 ? 's' : '' ?> a year)</option><?php endforeach ?>
      </select><?= $err('billing_cycle') ?></div>
      <div class="field full"><label for="bill_from">Billing periods</label><select id="bill_from" name="bill_from">
        <option value="start" <?= old('bill_from', $school['bill_from'] ?? 'start') === 'start' ? 'selected' : '' ?>>Full cycles from the start date — Yearly = 12 months (e.g. 24 Dec → 23 Dec), full price</option>
        <option value="session" <?= old('bill_from', $school['bill_from'] ?? 'start') === 'session' ? 'selected' : '' ?>>Follow the academic session — first bill only for the months left in the session (pro-rata)</option></select></div>
      <?php $gp = $school['gst_pct'] ?? null; $gm = old('gst_mode', $gp === null ? 'default' : ((float) $gp == 0 ? 'none' : 'custom')); $defG = \App\Libraries\Billing::gstFor([]); ?>
      <div class="field"><label for="gst_mode">GST on bills</label><select id="gst_mode" name="gst_mode">
        <option value="default" <?= $gm === 'default' ? 'selected' : '' ?>>GST bill – company default (<?= \App\Libraries\Billing::gstLabel($defG) ?>)</option>
        <option value="custom" <?= $gm === 'custom' ? 'selected' : '' ?>>GST bill – own rate for this school</option>
        <option value="none" <?= $gm === 'none' ? 'selected' : '' ?>>Without GST</option></select></div>
      <div class="field" id="gstCustomF"><label for="gst_custom">GST % for this school</label><input id="gst_custom" name="gst_custom" type="number" min="0" max="50" step="0.01" value="<?= esc(old('gst_custom', $gp !== null && (float) $gp > 0 ? rtrim(rtrim((string) $gp, '0'), '.') : '18')) ?>"><?= $err('gst_custom') ?></div>
      <div class="field"><label for="contracted_students">Students (agreed in contract)</label><input id="contracted_students" name="contracted_students" type="number" min="0" required value="<?= $v('contracted_students') ?>"><?= $err('contracted_students') ?></div>
      <div class="field" id="basisField"><label for="student_basis">Bill per-student packages on</label><select id="student_basis" name="student_basis">
        <option value="contract" <?= old('student_basis', $school['student_basis']) === 'contract' ? 'selected' : '' ?>>Agreed student count</option>
        <option value="enrolled" <?= old('student_basis', $school['student_basis']) === 'enrolled' ? 'selected' : '' ?>>Students enrolled that session</option></select></div>
      <div class="field"><label for="joined_on">Joining / billing start date</label><input id="joined_on" name="joined_on" type="date" required value="<?= $v('joined_on') ?>"><?= $err('joined_on') ?></div>
      <div class="field full"><label>Session starts in</label>
        <div class="months" role="radiogroup" aria-label="Session start month">
          <?php for ($m = 1; $m <= 12; $m++): $end = $m === 1 ? 12 : $m - 1; ?>
            <label><input type="radio" name="session_start_month" value="<?= $m ?>" <?= (int) old('session_start_month', $school['session_start_month']) === $m ? 'checked' : '' ?>><span><?= month_name($m, true) ?><small>→ <?= month_name($end, true) ?></small></span></label>
          <?php endfor ?>
        </div>
      </div>
    </div>
    <div class="note blue" id="quoteNote" aria-live="polite">Choose a package to see the price.</div>
  </section>

  <?php if ($isNew): ?>
  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('key') ?></span><h2>School admin login<small>The principal or office admin who manages this school</small></h2></div>
    <div class="form-grid">
      <div class="field"><label for="admin_name">Name</label><input id="admin_name" name="admin_name" required maxlength="120" value="<?= esc(old('admin_name', ! empty($lead) ? $lead['contact_name'] : '')) ?>"><?= $err('admin_name') ?></div>
      <div class="field"><label for="admin_login">Login email</label><input id="admin_login" name="admin_login" type="email" required value="<?= esc(old('admin_login', ! empty($lead) ? ($lead['email'] ?? '') : '')) ?>"><?= $err('admin_login') ?></div>
      <div class="field"><label for="admin_password">Temporary password <small class="muted">(8+ characters)</small></label><input id="admin_password" name="admin_password" type="text" minlength="8" required autocomplete="new-password"><?= $err('admin_password') ?></div>
      <div class="field" style="justify-content:flex-end"><button type="button" class="btn btn-ghost" id="genPw">Generate password</button></div>
    </div>
  </section>
  <?php endif ?>

  <?php if (! $isNew): ?>
  <section class="card" id="rpCard">
    <div class="card-head"><span class="hic"><?= ic('receipt') ?></span><h2>Unpaid bills<small>When the package, billing cycle or students change</small></h2></div>
    <label style="display:flex;gap:10px;align-items:flex-start;font-size:14px;cursor:pointer"><input type="checkbox" name="reprice_unpaid" value="1" checked style="width:20px;height:20px;min-height:0;margin-top:2px;accent-color:#7A4F00">
      <span><b>Update unpaid bills to the new package</b><br><span class="small muted">Each unpaid receipt keeps its number, period and due date; only the amount changes. If the billing cycle changes, unpaid receipts are replaced by receipts of the new cycle (same numbers where possible). Paid receipts never change. Untick to change only from the next receipt.</span></span></label>
    <div id="rpPrev" class="small" style="margin-top:10px"></div>
  </section>
  <?php endif ?>

  <div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap">
    <a class="btn btn-ghost" href="<?= $isNew ? site_url('super-admin/schools') : site_url('super-admin/schools/' . $school['id']) ?>">Cancel</a>
    <button class="btn btn-brand" type="submit"><?= ic('check') ?><?= $isNew ? 'Add school' : 'Save changes' ?></button>
  </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var $ = function (s) { return document.querySelector(s); }, isNew = <?= $isNew ? 'true' : 'false' ?>;
  var quoteUrl = <?= json_encode(site_url('super-admin/schools/quote')) ?>;
  var cyc = { monthly: ['Monthly', 'month'], quarterly: ['Quarterly', 'quarter'], half_yearly: ['Half-yearly', 'half-year'], yearly: ['Yearly', 'year'] };
  function inr(n) { return '₹' + Math.round(n).toLocaleString('en-IN'); }
  // suggest code and web name from the school name (new schools only)
  var codeTouched = !isNew || !!$('#code').value, slugTouched = !isNew || !!$('#slug').value;
  $('#code').addEventListener('input', function () { codeTouched = true; });
  $('#slug').addEventListener('input', function () { slugTouched = true; });
  $('#name').addEventListener('input', function () {
    var words = this.value.replace(/[^A-Za-z\s]/g, ' ').trim().split(/\s+/).filter(Boolean);
    if (!codeTouched) $('#code').value = words.map(function (w) { return w[0]; }).join('').slice(0, 6).toUpperCase();
    if (!slugTouched) $('#slug').value = this.value.toLowerCase().replace(/[’']/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  });
  if ($('#genPw')) $('#genPw').onclick = function () {
    var c = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789', p = '', a = new Uint32Array(12); crypto.getRandomValues(a);
    for (var i = 0; i < 12; i++) p += c[a[i] % c.length]; $('#admin_password').value = p;
  };
  // live price
  var t;
  function quote() {
    var opt = $('#package_id').selectedOptions[0];
    $('#basisField').style.display = opt && opt.dataset.type === 'per_student' ? '' : 'none';
    clearTimeout(t);
    t = setTimeout(function () {
      var q = '?package_id=' + $('#package_id').value + '&cycle=' + $('#billing_cycle').value + '&students=' + ($('#contracted_students').value || 0) + '&gst=' + gstVal();
      fetch(quoteUrl + q, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (d) {
        var c = d.quote, k = $('#billing_cycle').value;
        if (!c.allowed) { $('#quoteNote').className = 'note red'; $('#quoteNote').textContent = c.package + ' does not allow ' + cyc[k][0].toLowerCase() + ' billing. Choose another cycle.'; return; }
        var how = c.pricing_type === 'per_student' ? inr(c.rate) + ' × ' + c.billed.toLocaleString('en-IN') + ' students' + (c.billed > c.students ? ' (package minimum)' : '') + ' = ' + inr(c.annual) + ' a year' : inr(c.annual) + ' a year';
        var adj = c.adjust_pct ? ' · ' + (c.adjust_pct < 0 ? c.adjust_pct + '% discount' : '+' + c.adjust_pct + '%') + ' for ' + cyc[k][0].toLowerCase() : '';
        $('#quoteNote').className = 'note blue';
        $('#quoteNote').innerHTML = '<span><b>' + inr(c.amount) + ' per ' + cyc[k][1] + '</b> (excl. GST) · ' + (c.gst_pct > 0 ? inr(c.total) + ' with ' + c.gst_pct + '% GST' : 'Without GST') + '<br><small>' + how + adj + '.</small></span>';
      }).catch(function () { $('#quoteNote').textContent = 'Could not load the price.'; });
    }, 200);
  }
  function gstVal() { var m = $('#gst_mode').value; $('#gstCustomF').style.display = m === 'custom' ? '' : 'none'; return m === 'none' ? '0' : (m === 'custom' ? ($('#gst_custom').value || '0') : ''); }
  ['#package_id', '#billing_cycle', '#contracted_students', '#gst_mode', '#gst_custom'].forEach(function (s) { $(s).addEventListener('input', quote); $(s).addEventListener('change', quote); });
  <?php if (! $isNew): ?>
  /* what the unpaid receipts would become with the values in the form */
  var rpT;
  function rpPreview() {
    clearTimeout(rpT);
    rpT = setTimeout(function () {
      var f = document.querySelector('#package_id').form, q = new URLSearchParams({ package_id: f.package_id.value, billing_cycle: f.billing_cycle.value, bill_from: f.bill_from.value, joined_on: f.joined_on.value, gst: gstVal(), contracted_students: f.contracted_students.value || 0, student_basis: (f.student_basis && (f.student_basis.value || (f.querySelector('[name=student_basis]:checked') || {}).value)) || '' });
      fetch(<?= json_encode(site_url('super-admin/schools/' . $school['id'] . '/reprice-preview')) ?> + '?' + q, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (d) {
        var el = document.getElementById('rpPrev'), inr = function (v) { return '₹' + Math.round(v).toLocaleString('en-IN'); };
        if (!d.unpaid) { el.innerHTML = '<span class="muted">No unpaid receipt right now.</span>'; return; }
        var cyc = d.rows.some(function (r) { return r.action !== 'repriced'; });
        var tr = function (r) {
          var st = r.action === 'removed' ? ' style="text-decoration:line-through;opacity:.6"' : '';
          return '<tr' + st + '><td>' + r.receipt_no + (r.action === 'added' ? ' <span class="pill">new</span>' : '') + '</td><td>' + r.period + '</td><td>' + r.cycle + '</td><td>' + (r.old === null ? '–' : inr(r.old)) + '</td><td><b>' + (r.new === null ? 'cancelled' : inr(r.new)) + '</b></td></tr>';
        };
        el.innerHTML = d.rows.length ? '<b>' + (cyc ? 'Billing periods changed – the ' + d.unpaid + ' unpaid receipt(s) will be replaced by:' : d.rows.length + ' of ' + d.unpaid + ' unpaid receipt(s) will change:') + '</b><table class="simple-table" style="margin-top:6px"><thead><tr><th>Receipt</th><th>Period</th><th>Cycle</th><th>Now</th><th>New</th></tr></thead><tbody>' +
          d.rows.map(tr).join('') + '</tbody></table>'
          : '<span class="muted">' + d.unpaid + ' unpaid receipt(s) – the amount stays the same with these settings.</span>';
      }).catch(function () {});
    }, 350);
  }
  ['package_id', 'billing_cycle', 'bill_from', 'joined_on', 'gst_mode', 'gst_custom', 'contracted_students', 'student_basis'].forEach(function (n) { document.querySelectorAll('[name=' + n + ']').forEach(function (e) { e.addEventListener('change', rpPreview); e.addEventListener('input', rpPreview); }); });
  rpPreview();
  <?php endif ?>
  quote();
})();
</script>
<?= $this->endSection() ?>
