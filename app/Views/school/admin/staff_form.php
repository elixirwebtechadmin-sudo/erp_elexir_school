<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
use App\Controllers\School\Staff as S;

$st     = $st ?? null;
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$v      = static fn (string $k, $def = '') => esc((string) (old($k) ?? ($st[$k] ?? $def)));
$sel    = static fn (string $k, string $o, $def = '') => (string) (old($k) ?? ($st[$k] ?? $def)) === $o ? 'selected' : '';
$req    = '<span style="color:var(--c-red)">*</span>';
$opt    = '<small class="muted">(optional)</small>';
$url    = $base . '/staff/' . ($st ? $st['id'] . '/edit' : 'new');
$self   = $st && (int) $st['id'] === (int) $me['id'];
?>
<style>
.reg-card .form-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,240px),1fr))}
.up{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.up .ph{width:96px;height:96px;border-radius:50%;background:var(--surface-2);border:2px dashed var(--line);display:grid;place-items:center;overflow:hidden;color:var(--muted);font-size:12px}
.up .sg{width:180px;height:64px;border-radius:12px;background:#fff;border:2px dashed var(--line);display:grid;place-items:center;overflow:hidden;color:var(--muted);font-size:12px}
.up img{width:100%;height:100%;object-fit:contain}
.up .ph img{object-fit:cover}
</style>
<section class="page-head">
  <div><h1><?= $st ? 'Edit ' . esc($st['name']) : 'Add new staff' ?></h1><p><?= $st ? esc($st['employee_code'] ?? '') . ' · ' . esc($st['designation'] ?? '') : 'Personal, job, bank and statutory details. Fields with ' . $req . ' are required.' ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/staff', 'attr') ?>">All staff</a></div>
</section>
<form method="post" action="<?= esc($url, 'attr') ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px" autocomplete="off">
  <?= csrf_field() ?>
  <section class="card blue reg-card">
    <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Personal info</h2></div>
    <div class="form-grid">
      <div class="field"><label for="fName">Name <?= $req ?></label><input id="fName" name="name" required maxlength="120" value="<?= $v('name') ?>"><?= $err('name') ?></div>
      <div class="field"><label for="fGender">Gender <?= $req ?></label><select id="fGender" name="gender" required><option value="">Select</option><?php foreach (['Male', 'Female', 'Other'] as $g): ?><option <?= $sel('gender', $g) ?>><?= $g ?></option><?php endforeach ?></select><?= $err('gender') ?></div>
      <div class="field"><label for="fEmail">Email <?= $req ?></label><input id="fEmail" name="email" type="email" required maxlength="150" value="<?= $v('email') ?>"><?= $err('email') ?></div>
      <div class="field"><label for="fPhone">Phone number <?= $req ?></label><input id="fPhone" name="phone" type="tel" inputmode="numeric" required maxlength="14" value="<?= $v('phone') ?>"><?= $err('phone') ?></div>
      <div class="field"><label for="fWa">WhatsApp no. <?= $opt ?></label><input id="fWa" name="whatsapp_no" type="tel" inputmode="numeric" maxlength="14" value="<?= $v('whatsapp_no') ?>"><?= $err('whatsapp_no') ?>
        <label style="display:flex;gap:6px;align-items:center;font-size:12px;font-weight:500"><input type="checkbox" id="waSame" style="width:15px;height:15px;min-height:0">Same as phone</label></div>
      <div class="field"><label for="fDob">Date of birth <?= $opt ?></label><input id="fDob" name="dob" type="date" max="<?= date('Y-m-d', strtotime('-1 day')) ?>" value="<?= $v('dob') ?>"><?= $err('dob') ?></div>
      <div class="field"><label for="fSpouse">Spouse name <?= $opt ?></label><input id="fSpouse" name="spouse_name" maxlength="120" value="<?= $v('spouse_name') ?>"></div>
      <div class="field"><label for="fAad">Aadhaar no. <?= ! empty($st['aadhaar_last4']) ? '<small class="muted">(saved: xxxx ' . esc($st['aadhaar_last4']) . ' · type to replace)</small>' : $opt ?></label><input id="fAad" name="aadhaar_no" inputmode="numeric" maxlength="14" placeholder="1234 5678 9012" autocomplete="off"><?= $err('aadhaar_no') ?></div>
      <div class="field"><label for="fBlood">Blood group <?= $opt ?></label><select id="fBlood" name="blood_group"><option value="">Select</option><?php foreach (S::BLOOD as $b): ?><option <?= $sel('blood_group', $b) ?>><?= $b ?></option><?php endforeach ?></select></div>
      <div class="field full"><label for="fAddr">Address <?= $opt ?></label><input id="fAddr" name="address" maxlength="255" value="<?= $v('address') ?>"></div>
    </div>
  </section>

  <section class="card purple reg-card">
    <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>Qualification &amp; designation</h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= esc($base . '/staff/designations', 'attr') ?>" target="_blank">Manage designations</a></div>
    <div class="form-grid">
      <div class="field"><label for="fStaffId">Staff ID <small class="muted">(empty = <?= esc($nextCode) ?>)</small></label><input id="fStaffId" name="employee_code" maxlength="20" value="<?= $v('employee_code') ?>" placeholder="<?= esc($nextCode, 'attr') ?>"><?= $err('employee_code') ?></div>
      <div class="field"><label for="fDes">Designation <?= $req ?></label><select id="fDes" name="designation" required><option value="">Select</option><?php foreach ($designations as $d): ?><option <?= $sel('designation', $d['name']) ?>><?= esc($d['name']) ?></option><?php endforeach ?></select><?= $err('designation') ?></div>
      <div class="field"><label for="fCat">Staff category <?= $req ?></label><select id="fCat" name="staff_category" required><option value="">Select</option><option <?= $sel('staff_category', 'Teaching') ?>>Teaching</option><option <?= $sel('staff_category', 'Non-Teaching') ?>>Non-Teaching</option></select><?= $err('staff_category') ?></div>
      <div class="field"><label for="fQual">Qualification <?= $opt ?></label><input id="fQual" name="qualification" maxlength="120" value="<?= $v('qualification') ?>" placeholder="e.g. M.Sc, B.Ed"></div>
      <div class="field"><label for="fDept">Department <?= $opt ?></label><input id="fDept" name="department" maxlength="60" list="dlDept" value="<?= $v('department') ?>" placeholder="e.g. Math and Science"><datalist id="dlDept"><?php foreach ($departments as $d): ?><option value="<?= esc($d, 'attr') ?>"><?php endforeach ?></datalist></div>
    </div>
  </section>

  <section class="card green reg-card">
    <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Bank &amp; employment details</h2></div>
    <div class="form-grid">
      <div class="field"><label for="fAcc">Bank account no. <?= $opt ?></label><input id="fAcc" name="bank_account" inputmode="numeric" maxlength="24" value="<?= $v('bank_account') ?>"><?= $err('bank_account') ?></div>
      <div class="field"><label for="fIfsc">IFSC code <?= $opt ?></label><input id="fIfsc" name="ifsc" maxlength="11" style="text-transform:uppercase" value="<?= $v('ifsc') ?>" placeholder="SBIN0001234"><?= $err('ifsc') ?></div>
      <div class="field"><label for="fBank">Bank name <?= $opt ?></label><input id="fBank" name="bank_name" maxlength="80" value="<?= $v('bank_name') ?>"></div>
      <div class="field"><label for="fPan">PAN no. <?= $opt ?></label><input id="fPan" name="pan" maxlength="10" style="text-transform:uppercase" value="<?= $v('pan') ?>" placeholder="ABCDE1234F"><?= $err('pan') ?></div>
      <div class="field"><label for="fUan">UAN number <?= $opt ?></label><input id="fUan" name="uan" inputmode="numeric" maxlength="12" value="<?= $v('uan') ?>"><?= $err('uan') ?></div>
      <div class="field"><label for="fDoj">Date of joining <?= $opt ?></label><input id="fDoj" name="doj" type="date" value="<?= $v('doj') ?>"><?= $err('doj') ?></div>
      <div class="field"><label for="fSal">Salary start month <?= $opt ?></label><input id="fSal" name="salary_start" type="month" value="<?= esc((string) (old('salary_start') ?? (! empty($st['salary_start']) ? substr($st['salary_start'], 0, 7) : ''))) ?>"><?= $err('salary_start') ?></div>
      <div class="field"><label for="fRel">Relieving date <?= $opt ?></label><input id="fRel" name="relieving_date" type="date" value="<?= $v('relieving_date') ?>"><?= $err('relieving_date') ?></div>
      <div class="field"><label for="fMop">Mode of payment <?= $req ?></label><select id="fMop" name="payment_mode" required><option value="">Select</option><?php foreach (S::PAYMENT_MODES as $m): ?><option <?= $sel('payment_mode', $m) ?>><?= $m ?></option><?php endforeach ?></select><?= $err('payment_mode') ?></div>
      <div class="field"><label for="fEmp">Employment category <?= $req ?></label><input id="fEmp" name="employment_category" required maxlength="20" list="dlEmp" value="<?= $v('employment_category') ?>" placeholder="e.g. LA"><datalist id="dlEmp"><?php foreach ($empCats as $c): ?><option value="<?= esc($c, 'attr') ?>"><?php endforeach ?></datalist><?= $err('employment_category') ?></div>
      <div class="field"><label for="fStatus">Account status <?= $req ?></label><select id="fStatus" name="status" required <?= $self ? 'disabled' : '' ?>><option value="Active" <?= $sel('status', 'Active', 'Active') ?>>Active</option><option value="Inactive" <?= $sel('status', 'Inactive') ?>>Deactive</option></select><?php if ($self): ?><input type="hidden" name="status" value="Active"><span class="small muted">This is you.</span><?php endif ?><?= $err('status') ?></div>
    </div>
  </section>

  <section class="card orange">
    <div class="card-head"><span class="hic"><?= ic('form') ?></span><h2>Photo &amp; signature<small>You can crop both before saving</small></h2></div>
    <div style="display:flex;gap:30px;flex-wrap:wrap">
      <div class="up"><div class="ph" id="pPrev"><?php if (! empty($st['photo_url'])): ?><img src="<?= esc(base_url($st['photo_url']), 'attr') ?>" alt="Photo"><?php else: ?>No photo<?php endif ?></div>
        <div style="display:flex;flex-direction:column;gap:6px"><b style="font-size:13.5px">Photo</b>
          <label class="btn btn-ghost btn-sm" style="cursor:pointer"><?= ic('plus', 'width:14px;height:14px') ?>Choose photo<input type="file" id="pPick" accept="image/png,image/jpeg,image/webp" hidden></label>
          <input type="file" name="photo" id="pFile" hidden><input type="hidden" name="remove_photo" id="pRm"><?= $err('photo') ?></div></div>
      <div class="up"><div class="sg" id="sPrev"><?php if (! empty($st['signature_url'])): ?><img src="<?= esc(base_url($st['signature_url']), 'attr') ?>" alt="Signature"><?php else: ?>No signature<?php endif ?></div>
        <div style="display:flex;flex-direction:column;gap:6px"><b style="font-size:13.5px">Signature</b>
          <label class="btn btn-ghost btn-sm" style="cursor:pointer"><?= ic('plus', 'width:14px;height:14px') ?>Choose signature<input type="file" id="sPick" accept="image/png,image/jpeg,image/webp" hidden></label>
          <input type="file" name="signature" id="sFile" hidden><input type="hidden" name="remove_signature" id="sRm"><?= $err('signature') ?></div></div>
    </div>
  </section>
  <div class="row-actions" style="justify-content:flex-end"><a class="btn btn-ghost" href="<?= esc($base . '/staff', 'attr') ?>">Cancel</a><button class="btn btn-brand" type="submit"><?= ic('check') ?><?= $st ? 'Save changes' : 'Save staff' ?></button></div>
</form>
<?= view('school/_cropper') ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var $ = function (s) { return document.getElementById(s); };
  $('fAad').addEventListener('input', function () { var d = this.value.replace(/\D/g, '').slice(0, 12); this.value = d.replace(/(\d{4})(?=\d)/g, '$1 '); });
  $('waSame').onchange = function () { if (this.checked) $('fWa').value = $('fPhone').value; };
  function pick(inp, out, prev, opts) {
    inp.addEventListener('change', function () {
      var f = inp.files[0]; inp.value = ''; if (!f) return;
      EwtCrop.open(f, opts).then(function (b) { if (!b) return; EwtCrop.toInput(b, out, 'img.png'); prev.innerHTML = ''; var i = new Image(); i.src = URL.createObjectURL(b); prev.appendChild(i); });
    });
  }
  pick($('pPick'), $('pFile'), $('pPrev'), { title: 'Crop the photo', shape: 'circle', size: 400 });
  pick($('sPick'), $('sFile'), $('sPrev'), { title: 'Crop the signature', shape: 'square', size: 600, ratio: 3 });
})();
</script>
<?= $this->endSection() ?>
