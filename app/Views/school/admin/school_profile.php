<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$v      = static fn (string $f) => esc(old($f) ?? ($s[$f] ?? ''));
$ta     = 'border-radius:14px;padding:10px 12px;border:1.5px solid var(--line);background:var(--surface-2);font:inherit;color:var(--ink)';
?>
<style>
.logo-pick{position:relative;width:150px;height:150px;border-radius:28px;border:2px dashed var(--line);background:var(--surface-2);display:grid;place-items:center;cursor:pointer;overflow:hidden;flex:0 0 auto}
.logo-pick img{width:100%;height:100%;object-fit:contain;background:#FFF}
.logo-pick .ph{font-weight:800;font-size:34px;color:var(--school)}
.logo-pick .hover{position:absolute;inset:auto 0 0 0;padding:7px;background:rgba(0,0,0,.55);color:#FFF;font-size:12px;font-weight:600;text-align:center}
.logo-pick:focus-visible{outline:3px solid var(--gold);outline-offset:3px}
</style>
<section class="page-head">
  <div><h1>School profile</h1><p>Your school’s details and logo. The logo and name show on your login page, panels and parent app.</p></div>
</section>

<form method="post" action="<?= esc($base . '/school-profile', 'attr') ?>" enctype="multipart/form-data" id="profileForm" style="display:flex;flex-direction:column;gap:20px">
  <?= csrf_field() ?>
  <input type="hidden" name="remove_logo" id="removeLogo" value="">
  <input type="file" name="logo" id="logoFile" accept="image/png,image/jpeg,image/webp" hidden>

  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('eye') ?></span><h2>Logo<small>Click the logo to change it. You can crop it before saving; the old logo is deleted.</small></h2></div>
    <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap">
      <div class="logo-pick" id="logoPick" role="button" tabindex="0" aria-label="Change logo">
        <?php if ($s['logo_url']): ?><img id="logoPreview" src="<?= base_url($s['logo_url']) ?>" alt="<?= esc($s['name'], 'attr') ?> logo"><?php else: ?><img id="logoPreview" alt="" hidden><span class="ph" id="logoPh"><?= esc($s['code']) ?></span><?php endif ?>
        <span class="hover">Click to change</span>
      </div>
      <div style="display:flex;flex-direction:column;gap:8px">
        <span class="small muted" id="logoStatus"><?= $s['logo_url'] ? 'Current logo' : 'No logo yet' ?> · PNG, JPG or WEBP up to 2 MB. Square logos look best.</span>
        <div class="row-actions" style="justify-content:flex-start">
          <button type="button" class="btn btn-ghost btn-sm" id="chooseBtn"><?= ic('plus', 'width:14px;height:14px') ?>Upload new logo</button>
          <?php if ($s['logo_url']): ?><button type="button" class="btn btn-ghost btn-sm" id="removeBtn" style="color:var(--c-red)"><?= ic('trash', 'width:14px;height:14px') ?>Remove logo</button><?php endif ?>
        </div>
        <?= $err('logo') ?>
      </div>
    </div>
  </section>

  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>About institution</h2></div>
    <div class="form-grid">
      <div class="field"><label for="short_name">Short name</label><input id="short_name" name="short_name" required maxlength="60" value="<?= esc(old('short_name') ?? ($s['short_name'] ?: $s['name'])) ?>" placeholder="Life Academy"><?= $err('short_name') ?></div>
      <div class="field"><label for="phone">Contact number</label><input id="phone" name="phone" type="tel" required maxlength="20" value="<?= $v('phone') ?>"><?= $err('phone') ?></div>
      <div class="field"><label for="name">Full name</label><input id="name" name="name" required maxlength="150" value="<?= $v('name') ?>" placeholder="Life Academy Higher Secondary School"><?= $err('name') ?></div>
      <div class="field"><label for="admin_email">Email ID</label><input id="admin_email" name="admin_email" type="email" required value="<?= $v('admin_email') ?>"><?= $err('admin_email') ?></div>
      <div class="field full"><label for="tagline">Tagline <small class="muted">(shown on your login page)</small></label><input id="tagline" name="tagline" maxlength="150" value="<?= $v('tagline') ?>" placeholder="Learning for life"><?= $err('tagline') ?></div>
    </div>
  </section>

  <section class="card orange">
    <div class="card-head"><span class="hic"><?= ic('form') ?></span><h2>About registration</h2></div>
    <div class="form-grid">
      <div class="field"><label for="reg_year">Registration year</label><input id="reg_year" name="reg_year" type="number" min="1800" max="<?= date('Y') ?>" value="<?= $v('reg_year') ?>" placeholder="2010"><?= $err('reg_year') ?></div>
      <div class="field"><label for="reg_no">Registration number</label><input id="reg_no" name="reg_no" maxlength="40" value="<?= $v('reg_no') ?>"><?= $err('reg_no') ?></div>
      <div class="field"><label for="affiliation_no">Affiliation number</label><input id="affiliation_no" name="affiliation_no" maxlength="40" value="<?= $v('affiliation_no') ?>"><?= $err('affiliation_no') ?></div>
      <div class="field"><label for="board">Board</label><input id="board" name="board" maxlength="60" list="boards" value="<?= $v('board') ?>" placeholder="CBSE, ICSE, State board…"><datalist id="boards"><option>CBSE</option><option>ICSE</option><option>IB</option><option>Cambridge (CIE)</option><option>NIOS</option><option>CGBSE</option><option>MSBSHSE</option><option>UP Board</option><option>RBSE</option></datalist><?= $err('board') ?></div>
      <div class="field"><label for="institution_code">Code <small class="muted">(e.g. UDISE code)</small></label><input id="institution_code" name="institution_code" maxlength="40" value="<?= $v('institution_code') ?>"><?= $err('institution_code') ?></div>
      <div class="field"><label for="admission_no_start">Admission no. starting from</label><input id="admission_no_start" name="admission_no_start" type="number" min="1" max="99999" required value="<?= esc(old('admission_no_start') ?? ($s['admission_no_start'] ?? 1)) ?>"><?= $err('admission_no_start') ?>
        <span class="small muted">Next admission numbers continue from the higher of this and the last one used, e.g. <?= esc($s['code']) ?>/<?= esc($session['start_year'] ?? date('Y')) ?>/<?= str_pad((string) max(1, (int) ($s['admission_no_start'] ?? 1)), 4, '0', STR_PAD_LEFT) ?>.</span></div>
      <div class="field"><label>School code in student IDs</label><input value="<?= esc($s['code']) ?>" disabled><span class="small muted">Set by <?= esc(\App\Libraries\Company::get()['name']) ?>; can’t be changed.</span></div>
      <div class="field"><label>Login page</label><input value="<?= esc(site_url('s/' . $s['slug'])) ?>" disabled></div>
    </div>
  </section>

  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('chat') ?></span><h2>Contact info</h2></div>
    <div class="form-grid">
      <div class="field"><label for="whatsapp_no">Business WhatsApp number</label><input id="whatsapp_no" name="whatsapp_no" type="tel" maxlength="20" value="<?= $v('whatsapp_no') ?>"><?= $err('whatsapp_no') ?></div>
      <div class="field full"><label for="address">Address</label><textarea id="address" name="address" rows="3" required maxlength="255" style="<?= $ta ?>"><?= $v('address') ?></textarea><?= $err('address') ?></div>
    </div>
  </section>

  <div class="row-actions"><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save</button></div>
</form>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?= view('school/_cropper') ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.getElementById(s); }, input = $('logoFile'), changed = false;
  var picker = document.createElement('input'); picker.type = 'file'; picker.accept = 'image/png,image/jpeg,image/webp';
  function open() { picker.value = ''; picker.click(); }
  $('logoPick').onclick = open; $('chooseBtn').onclick = open;
  $('logoPick').onkeydown = function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } };
  if ($('removeBtn')) $('removeBtn').onclick = function () {
    U.confirm({ title: 'Remove the logo?', message: 'Your school code will show instead. The logo file is deleted when you save.', danger: true, confirmText: 'Remove' }).then(function (ok) {
      if (!ok) return; $('removeLogo').value = '1'; input.value = ''; $('logoPreview').hidden = true; if ($('logoPh')) $('logoPh').hidden = false;
      $('logoStatus').textContent = 'Logo will be removed when you save.'; changed = true;
    });
  };
  picker.onchange = function () {
    var f = picker.files[0]; if (!f) return;
    EwtCrop.open(f, { title: 'Crop logo', shape: 'square', size: 512 }).then(function (blob) {
      if (!blob) return;
      EwtCrop.toInput(blob, input, 'logo.png');
      var pv = $('logoPreview'); pv.src = URL.createObjectURL(blob); pv.hidden = false; if ($('logoPh')) $('logoPh').hidden = true;
      $('removeLogo').value = ''; $('logoStatus').textContent = 'New logo ready (' + Math.round(blob.size / 1024) + ' KB). Click Save to use it; the old logo is deleted.'; changed = true;
    }).catch(function (e) { U.notify.error(e.message); });
  };
  window.addEventListener('beforeunload', function (e) { if (changed && !$('profileForm').dataset.sending) { e.preventDefault(); e.returnValue = ''; } });
  $('profileForm').addEventListener('submit', function () { this.dataset.sending = '1'; });
})();
</script>
<?= $this->endSection() ?>
