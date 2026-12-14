<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$val    = static fn (string $f, $fallback = '') => esc(old($f) ?? $fallback ?? '');
$photo  = ! empty($p['photo_url']) ? base_url($p['photo_url']) : '';
$sign   = ! empty($p['signature_url']) ? base_url($p['signature_url']) : '';
$desig  = $p['designation'] ?? '';
$ta     = 'border-radius:14px;padding:10px 12px;border:1.5px solid var(--line);background:var(--surface-2);font:inherit;color:var(--ink)';
?>
<style>
.pf-hero{position:relative;overflow:hidden;border-radius:26px;padding:26px 28px;color:#FFF;background:linear-gradient(135deg,color-mix(in srgb,var(--school) 82%,#000),var(--school));box-shadow:0 20px 40px color-mix(in srgb,var(--school) 30%,transparent)}
.pf-hero::after{content:"";position:absolute;right:-60px;top:-90px;width:280px;height:280px;border-radius:50%;border:36px solid rgba(255,255,255,.08)}
.pf-row{position:relative;z-index:1;display:flex;gap:22px;align-items:center;flex-wrap:wrap}
.pf-av{position:relative;width:112px;height:112px;border-radius:50%;flex:0 0 auto;cursor:pointer;border:4px solid rgba(255,255,255,.85);background:#FFF;box-shadow:0 12px 26px rgba(0,0,0,.25)}
.pf-av img{width:100%;height:100%;border-radius:50%;object-fit:cover}
.pf-av .ini{width:100%;height:100%;border-radius:50%;display:grid;place-items:center;font-size:36px;font-weight:800;color:var(--school);background:#FFF}
.pf-av .cam{position:absolute;right:-2px;bottom:-2px;width:36px;height:36px;border-radius:50%;background:var(--gold);color:#2A1B03;display:grid;place-items:center;border:3px solid #FFF}
.pf-av:focus-visible{outline:3px solid var(--gold);outline-offset:3px}
.pf-av [hidden],.sign-box [hidden]{display:none!important}
.pf-hero h1{margin:0;font-size:26px}
.pf-chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.pf-chips span{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:99px;background:rgba(255,255,255,.16);font-size:12.5px}
.pf-meter{min-width:190px;background:rgba(255,255,255,.14);border-radius:18px;padding:14px 16px}
.pf-meter b{font-size:22px}.pf-meter .bar{height:8px;border-radius:99px;background:rgba(255,255,255,.25);overflow:hidden;margin:8px 0 4px}.pf-meter .bar i{display:block;height:100%;background:var(--gold)}
.pf-grid{display:grid;grid-template-columns:minmax(0,340px) minmax(0,1fr);gap:22px;align-items:start}
@media(max-width:1000px){.pf-grid{grid-template-columns:minmax(0,1fr)}}
.pf-side{display:flex;flex-direction:column;gap:22px}
@media(min-width:1001px){.pf-side{position:sticky;top:90px}}
.pf-list{display:flex;flex-direction:column;gap:12px;font-size:13.5px}
.pf-list div{display:flex;gap:12px;align-items:flex-start}
.pf-list .ico{color:var(--muted);flex:0 0 auto;margin-top:2px}
.pf-list small{display:block;color:var(--muted);font-size:11.5px}
.sec-title{display:flex;align-items:center;gap:10px;font-weight:700;font-size:15px;margin:4px 0 -4px}
.sec-title .sic{width:32px;height:32px;border-radius:10px;display:grid;place-items:center;flex:0 0 auto}
.sign-box{height:90px;border-radius:14px;border:1.5px dashed var(--line);display:grid;place-items:center;background:repeating-conic-gradient(#f6f1e7 0 25%,#fff 0 50%) 50%/14px 14px;cursor:pointer;overflow:hidden}
.sign-box img{max-height:80px;max-width:100%}
.pw-wrap{position:relative}.pw-wrap input{padding-right:46px}
.pw-wrap button{position:absolute;right:6px;top:50%;transform:translateY(-50%);border:0;background:none;color:var(--muted);cursor:pointer;padding:6px;font-size:12px;font-weight:600}
.strength{height:6px;border-radius:99px;background:var(--line);overflow:hidden}.strength i{display:block;height:100%;width:0;transition:width .2s,background .2s}
.save-bar{position:sticky;bottom:12px;z-index:5;display:flex;gap:10px;justify-content:flex-end;align-items:center;padding:12px 14px;border-radius:18px;background:var(--surface);box-shadow:var(--shadow-lg)}
.save-bar .dirty{margin-right:auto;font-size:12.5px;color:var(--muted)}
</style>

<section class="pf-hero">
  <div class="pf-row">
    <div class="pf-av" id="avatar" role="button" tabindex="0" aria-label="Change profile photo" title="Change photo">
      <img id="photoPreview" src="<?= esc($photo, 'attr') ?>" alt="" <?= $photo ? '' : 'hidden' ?>><span class="ini" id="photoIni" <?= $photo ? 'hidden' : '' ?>><?= esc(initials($u['name'])) ?></span>
      <span class="cam"><?= ic('edit', 'width:16px;height:16px') ?></span>
    </div>
    <div style="flex:1;min-width:220px">
      <h1><?= esc($u['name']) ?></h1>
      <div style="opacity:.9;margin-top:2px"><?= esc($desig ?: $me['role_name']) ?><?= $desig ? ' · ' . esc($me['role_name']) : '' ?> · <?= esc($school['short_name'] ?: $school['name']) ?></div>
      <div class="pf-chips"><span><?= ic('key', 'width:14px;height:14px') ?>Signs in with <?= esc($u['username'] ?: $u['email']) ?></span><span><?= ic('clock', 'width:14px;height:14px') ?>Last in <?= $u['last_login_at'] ? d_fmt($u['last_login_at'], 'd M, h:i A') : '—' ?></span></div>
    </div>
    <div class="pf-meter" aria-label="Profile <?= $complete ?>% complete"><small style="opacity:.85">Profile complete</small><div><b><?= $complete ?>%</b></div><div class="bar"><i style="width:<?= $complete ?>%"></i></div><small style="opacity:.85"><?= $complete < 100 ? 'Add the missing details below' : 'All set' ?></small></div>
  </div>
</section>

<div class="pf-grid">
  <div class="pf-side">
    <section class="card blue">
      <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Contact</h2></div>
      <div class="pf-list">
        <div><?= ic('phone', 'width:18px;height:18px') ?><span><small>Mobile</small><?= esc($u['phone'] ?: '—') ?></span></div>
        <div><?= ic('mail', 'width:18px;height:18px') ?><span><small>Email</small><?= esc($u['email'] ?: '—') ?></span></div>
        <div><?= ic('chat', 'width:18px;height:18px') ?><span><small>WhatsApp</small><?= esc($p['whatsapp_no'] ?? '—') ?: '—' ?></span></div>
        <div><?= ic('home', 'width:18px;height:18px') ?><span><small>Address</small><?= esc($p['address'] ?? '') ?: '—' ?></span></div>
        <?php if (! empty($p['blood_group'])): ?><div><?= ic('heart', 'width:18px;height:18px') ?><span><small>Blood group</small><?= esc($p['blood_group']) ?></span></div><?php endif ?>
      </div>
    </section>

    <section class="card orange" id="password">
      <div class="card-head"><span class="hic"><?= ic('key') ?></span><h2>Password<small>Use 8 or more characters with letters and numbers</small></h2></div>
      <form method="post" action="<?= esc($base . '/profile/password', 'attr') ?>" id="pwForm" style="display:flex;flex-direction:column;gap:12px" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field"><label for="cur">Current password</label><div class="pw-wrap"><input id="cur" name="current" type="password" required autocomplete="current-password"><button type="button" data-show="cur">Show</button></div><?= $err('current') ?></div>
        <div class="field"><label for="np">New password</label><div class="pw-wrap"><input id="np" name="password" type="password" minlength="8" required autocomplete="new-password"><button type="button" data-show="np">Show</button></div>
          <div class="strength" aria-hidden="true"><i id="pwBar"></i></div><span class="small muted" id="pwHint" aria-live="polite">&nbsp;</span><?= $err('password') ?></div>
        <div class="field"><label for="cp">New password again</label><div class="pw-wrap"><input id="cp" name="confirm" type="password" minlength="8" required autocomplete="new-password"><button type="button" data-show="cp">Show</button></div><span class="err" id="cpErr"></span><?= $err('confirm') ?></div>
        <button class="btn btn-brand" type="submit"><?= ic('check') ?>Change password</button>
      </form>
    </section>
  </div>

  <form method="post" action="<?= esc($base . '/profile', 'attr') ?>" enctype="multipart/form-data" id="profileForm" class="card" style="gap:18px">
    <?= csrf_field() ?>
    <input type="file" name="photo" id="photoFile" hidden><input type="file" name="signature" id="signFile" hidden>
    <input type="hidden" name="remove_photo" id="removePhoto" value=""><input type="hidden" name="remove_signature" id="removeSign" value="">

    <div class="sec-title"><span class="sic" style="background:var(--c-blue-s);color:var(--c-blue)"><?= ic('user', 'width:16px;height:16px') ?></span>Personal info</div>
    <div class="form-grid">
      <div class="field"><label for="name">Name <span style="color:var(--c-red)">*</span></label><input id="name" name="name" required maxlength="120" value="<?= $val('name', $u['name']) ?>"><?= $err('name') ?></div>
      <div class="field"><label for="gender">Gender</label><select id="gender" name="gender"><option value="">Select</option><?php foreach (['Male', 'Female', 'Other'] as $g): ?><option <?= (old('gender') ?? ($p['gender'] ?? '')) === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach ?></select><?= $err('gender') ?></div>
      <div class="field"><label for="email">Email <span style="color:var(--c-red)">*</span> <small class="muted">(your sign-in)</small></label><input id="email" name="email" type="email" required value="<?= $val('email', $u['email']) ?>"><?= $err('email') ?></div>
      <div class="field"><label for="phone">Phone number <span style="color:var(--c-red)">*</span></label><input id="phone" name="phone" type="tel" required maxlength="20" value="<?= $val('phone', $u['phone']) ?>"><?= $err('phone') ?></div>
      <div class="field"><label for="whatsapp_no">WhatsApp no.</label><div style="display:flex;gap:8px"><input id="whatsapp_no" name="whatsapp_no" type="tel" maxlength="20" value="<?= $val('whatsapp_no', $p['whatsapp_no'] ?? '') ?>" style="flex:1"><button type="button" class="btn btn-ghost btn-sm" id="sameAsPhone" title="Same as phone number">Same as phone</button></div><?= $err('whatsapp_no') ?></div>
      <div class="field"><label for="dob">Date of birth</label><input id="dob" name="dob" type="date" max="<?= date('Y-m-d', strtotime('-1 day')) ?>" value="<?= $val('dob', $p['dob'] ?? '') ?>"><?= $err('dob') ?></div>
      <div class="field"><label for="spouse_name">Spouse name</label><input id="spouse_name" name="spouse_name" maxlength="120" value="<?= $val('spouse_name', $p['spouse_name'] ?? '') ?>"><?= $err('spouse_name') ?></div>
      <div class="field"><label for="aadhaar">Aadhaar no.</label><input id="aadhaar" name="aadhaar" inputmode="numeric" maxlength="14" autocomplete="off" placeholder="<?= ! empty($p['aadhaar_last4']) ? 'Saved: xxxx xxxx ' . esc($p['aadhaar_last4'], 'attr') . ' · type to change' : '1234 5678 9012' ?>"><?= $err('aadhaar') ?></div>
      <div class="field"><label for="blood_group">Blood group</label><select id="blood_group" name="blood_group"><option value="">Select</option><?php foreach ($bloodGroups as $b): ?><option <?= (old('blood_group') ?? ($p['blood_group'] ?? '')) === $b ? 'selected' : '' ?>><?= $b ?></option><?php endforeach ?></select><?= $err('blood_group') ?></div>
      <div class="field full"><label for="address">Address</label><textarea id="address" name="address" rows="2" maxlength="255" style="<?= $ta ?>"><?= $val('address', $p['address'] ?? '') ?></textarea><?= $err('address') ?></div>
    </div>

    <div class="sec-title"><span class="sic" style="background:var(--c-purple-s);color:var(--c-purple)"><?= ic('cap', 'width:16px;height:16px') ?></span>Qualification &amp; designation</div>
    <div class="form-grid">
      <div class="field"><label for="designation">Designation</label><select id="designation" name="designation"><option value="">Select</option><?php foreach ($designations as $d): ?><option <?= (old('designation') ?? $desig) === $d ? 'selected' : '' ?>><?= $d ?></option><?php endforeach ?></select><?= $err('designation') ?></div>
      <div class="field"><label for="qualification">Qualification</label><input id="qualification" name="qualification" maxlength="120" value="<?= $val('qualification', $p['qualification'] ?? '') ?>" placeholder="e.g. M.Sc., B.Ed."><?= $err('qualification') ?></div>
      <div class="field"><label for="department">Department</label><input id="department" name="department" maxlength="60" value="<?= $val('department', $p['department'] ?? '') ?>" placeholder="e.g. Administration"><?= $err('department') ?></div>
      <div class="field"><label>Role</label><input value="<?= esc($me['role_name']) ?>" disabled></div>
    </div>

    <div class="sec-title"><span class="sic" style="background:var(--c-green-s);color:var(--c-green)"><?= ic('edit', 'width:16px;height:16px') ?></span>Photo &amp; signature</div>
    <div class="form-grid">
      <div class="field"><label>Photo</label>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
          <button type="button" class="btn btn-ghost btn-sm" id="photoBtn"><?= ic('plus', 'width:14px;height:14px') ?><?= $photo ? 'Change photo' : 'Upload photo' ?></button>
          <?php if ($photo): ?><button type="button" class="btn btn-ghost btn-sm" id="photoRemove" style="color:var(--c-red)">Remove</button><?php endif ?>
        </div><span class="small muted" id="photoStatus">Crop to a circle before saving. The old photo is deleted.</span><?= $err('photo') ?></div>
      <div class="field"><label>Signature</label>
        <div class="sign-box" id="signBox" role="button" tabindex="0" aria-label="Upload signature"><?php if ($sign): ?><img id="signPreview" src="<?= esc($sign, 'attr') ?>" alt="Signature"><?php else: ?><img id="signPreview" alt="Signature" hidden><span class="small muted" id="signPh">Click to upload your signature</span><?php endif ?></div>
        <div style="display:flex;gap:8px;margin-top:6px"><?php if ($sign): ?><button type="button" class="btn btn-ghost btn-sm" id="signRemove" style="color:var(--c-red)">Remove</button><?php endif ?><span class="small muted" id="signStatus">Sign on white paper, take a photo and crop it.</span></div><?= $err('signature') ?></div>
    </div>

    <div class="save-bar"><span class="dirty" id="dirty">No unsaved changes</span><a class="btn btn-ghost" href="<?= esc($base . '/profile', 'attr') ?>">Reset</a><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save profile</button></div>
  </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?= view('school/_cropper') ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.getElementById(s); }, form = $('profileForm'), dirty = false;
  function markDirty(msg) { dirty = true; $('dirty').textContent = msg || 'You have unsaved changes'; $('dirty').style.color = 'var(--c-orange)'; }
  form.addEventListener('input', function () { markDirty(); });
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  function pick(cb) { var i = document.createElement('input'); i.type = 'file'; i.accept = 'image/png,image/jpeg,image/webp'; i.onchange = function () { if (i.files[0]) cb(i.files[0]); }; i.click(); }
  function photo() {
    pick(function (f) {
      EwtCrop.open(f, { title: 'Crop your photo', shape: 'circle', size: 400 }).then(function (b) {
        if (!b) return; EwtCrop.toInput(b, $('photoFile'), 'photo.png'); $('removePhoto').value = '';
        $('photoPreview').src = URL.createObjectURL(b); $('photoPreview').hidden = false; $('photoIni').hidden = true;
        $('photoStatus').textContent = 'New photo ready. Click Save profile to keep it.'; markDirty('New photo not saved yet');
      }).catch(function (e) { U.notify.error(e.message); });
    });
  }
  $('avatar').onclick = photo; $('photoBtn').onclick = photo;
  $('avatar').onkeydown = function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); photo(); } };
  if ($('photoRemove')) $('photoRemove').onclick = function () { $('removePhoto').value = '1'; $('photoFile').value = ''; $('photoPreview').hidden = true; $('photoIni').hidden = false; $('photoStatus').textContent = 'Photo will be removed when you save.'; markDirty(); };

  function sign() {
    pick(function (f) {
      EwtCrop.open(f, { title: 'Crop your signature', shape: 'square', size: 600, ratio: 3 }).then(function (b) {
        if (!b) return; EwtCrop.toInput(b, $('signFile'), 'signature.png'); $('removeSign').value = '';
        $('signPreview').src = URL.createObjectURL(b); $('signPreview').hidden = false; if ($('signPh')) $('signPh').hidden = true;
        $('signStatus').textContent = 'New signature ready. Click Save profile.'; markDirty('New signature not saved yet');
      }).catch(function (e) { U.notify.error(e.message); });
    });
  }
  $('signBox').onclick = sign; $('signBox').onkeydown = function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); sign(); } };
  if ($('signRemove')) $('signRemove').onclick = function () { $('removeSign').value = '1'; $('signFile').value = ''; $('signPreview').hidden = true; $('signStatus').textContent = 'Signature will be removed when you save.'; markDirty(); };

  $('sameAsPhone').onclick = function () { $('whatsapp_no').value = $('phone').value; markDirty(); };
  $('aadhaar').addEventListener('input', function () { var d = this.value.replace(/\D/g, '').slice(0, 12); this.value = d.replace(/(\d{4})(?=\d)/g, '$1 '); });

  // password: show/hide, strength, match
  document.querySelectorAll('[data-show]').forEach(function (b) { b.onclick = function () { var i = $(b.dataset.show), on = i.type === 'password'; i.type = on ? 'text' : 'password'; b.textContent = on ? 'Hide' : 'Show'; }; });
  $('np').addEventListener('input', function () {
    var v = this.value, s = 0; if (v.length >= 8) s++; if (v.length >= 12) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
    var lv = [['Too short', '15%', 'var(--c-red)'], ['Weak', '30%', 'var(--c-red)'], ['Fair', '50%', 'var(--c-orange)'], ['Good', '70%', 'var(--c-orange)'], ['Strong', '88%', 'var(--c-green)'], ['Very strong', '100%', 'var(--c-green)']][v.length < 8 ? 0 : s];
    $('pwBar').style.width = v ? lv[1] : 0; $('pwBar').style.background = lv[2]; $('pwHint').textContent = v ? lv[0] : ' ';
  });
  $('pwForm').addEventListener('submit', function (e) { if ($('np').value !== $('cp').value) { e.preventDefault(); $('cpErr').textContent = 'The two new passwords don’t match.'; $('cp').focus(); } });
  $('cp').addEventListener('input', function () { $('cpErr').textContent = ''; });
})();
</script>
<?= $this->endSection() ?>
