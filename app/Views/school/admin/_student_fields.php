<?php
/**
 * Student registration form sections, shared by Add student, Add sibling and Edit student.
 * Expects: $running (classes/sections of the session), $mode ('new' | 'sibling' | 'edit'), optional $st (student row, edit / sibling defaults),
 * $nextAdm (suggested admission no.), $relations, $enr (current enrollment for edit).
 */
use App\Controllers\School\Masters;
use App\Libraries\StudentFields as F;

$opts  = F::options((int) $school['id']);
$lists = Masters::lists((int) $school['id']);
$areas = array_column(db_connect()->query('SELECT DISTINCT area FROM students WHERE school_id = ? AND area IS NOT NULL AND area <> "" ORDER BY area LIMIT 300', [$school['id']])->getResultArray(), 'area');

$st     = $st ?? [];
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$v      = static fn (string $k, $def = '') => esc((string) (old($k) ?? ($st[$k] ?? $def)));
$sel    = static fn (string $k, string $opt, $def = '') => (string) (old($k) ?? ($st[$k] ?? $def)) === $opt ? 'selected' : '';
$req    = '<span style="color:var(--c-red)">*</span>';
$opt    = '<small class="muted">(optional)</small>';
$edit   = $mode === 'edit';
$app    = in_array($mode, ['application', 'public'], true);   // admission application (staff or parent)
$public = $mode === 'public';
$curSec = (string) (old('section_id') ?? ($enr['section_id'] ?? ''));
?>
<style>
.reg-card .form-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,240px),1fr))}
.reg-photo{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.reg-photo .ph{width:108px;height:108px;border-radius:50%;background:var(--surface-2);border:2px dashed var(--line);display:grid;place-items:center;overflow:hidden;color:var(--muted);font-size:12px;text-align:center}
.reg-photo .ph img{width:100%;height:100%;object-fit:cover}
.parent-box{border:1px solid var(--line);border-radius:16px;padding:14px;background:var(--surface-2);display:flex;flex-direction:column;gap:12px}
.parent-box h3{margin:0;font-size:14px;display:flex;align-items:center;gap:8px}
.login-pick{display:flex;gap:8px;flex-wrap:wrap}
.login-pick label{position:relative;cursor:pointer}.login-pick input{position:absolute;opacity:0}
.login-pick span{display:inline-flex;gap:6px;align-items:center;padding:9px 14px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);font-weight:600;font-size:13px}
.login-pick input:checked+span{border-color:var(--c-purple);background:color-mix(in srgb,var(--c-purple) 12%,var(--surface));color:var(--c-purple)}
.login-pick input:focus-visible+span{outline:3px solid var(--gold);outline-offset:1px}
.combo{position:relative}
.combo input{width:100%}
.combo-list{position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:30;margin:0;padding:6px;list-style:none;max-height:260px;overflow:auto;background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow-lg)}
.combo-list li{padding:8px 10px;border-radius:9px;cursor:pointer;font-size:13.5px;display:flex;justify-content:space-between;gap:8px}
.combo-list li small{color:var(--muted)}
.combo-list li.grp{cursor:default;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);padding:8px 10px 4px}
.combo-list li.on,.combo-list li:not(.grp):hover{background:var(--surface-2)}
.combo-list li.add{color:var(--c-green);font-weight:600}
.combo-list li.none{color:var(--muted);cursor:default}
</style>
<datalist id="dlTongue"><?php foreach (F::TONGUES as $c): ?><option value="<?= $c ?>"><?php endforeach ?></datalist>

<!-- NEW OR OLD STUDENT -->
<?php $atype = old('admission_type') ?? ($st['admission_type'] ?? 'New'); if (! $app): ?>
<section class="card reg-card" style="padding:16px 20px">
  <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
    <b style="font-size:14px">Student type</b>
    <div class="login-pick" role="radiogroup" aria-label="Student type">
      <label><input type="radio" name="admission_type" value="New" <?= $atype !== 'Old' ? 'checked' : '' ?>><span><?= ic('plus', 'width:15px;height:15px') ?>New student <small class="muted" style="font-weight:500">joining now</small></span></label>
      <label><input type="radio" name="admission_type" value="Old" <?= $atype === 'Old' ? 'checked' : '' ?>><span><?= ic('cap', 'width:15px;height:15px') ?>Old student <small class="muted" style="font-weight:500">already studying here</small></span></label>
    </div>
    <span class="small muted" id="atypeHint" style="flex:1;min-width:220px"><?= $atype === 'Old' ? 'Enter their existing admission number and original admission date.' : 'A new admission number is generated automatically.' ?></span>
  </div>
</section>
<?php endif ?>

<!-- PERSONAL -->
<section class="card blue reg-card">
  <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Personal info<small>Fields with <?= $req ?> are required</small></h2></div>
  <div class="reg-photo" style="margin-bottom:16px">
    <div class="ph" id="phPreview"><?php if (! empty($st['photo_url'])): ?><img src="<?= esc(base_url($st['photo_url']), 'attr') ?>" alt="Student photo"><?php else: ?>No photo<?php endif ?></div>
    <div style="display:flex;flex-direction:column;gap:6px">
      <b style="font-size:13.5px">Student photo <?= $opt ?></b>
      <span class="small muted">JPG, PNG or WebP up to 2 MB. You can crop it before saving.</span>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <label class="btn btn-ghost btn-sm" style="cursor:pointer"><?= ic('plus', 'width:14px;height:14px') ?>Choose photo<input type="file" id="phPick" accept="image/png,image/jpeg,image/webp" hidden></label>
        <?php if (($edit || $app) && ! empty($st['photo_url'])): ?><button type="button" class="btn btn-ghost btn-sm" id="phRemove" style="color:var(--c-red)">Remove</button><?php endif ?>
      </div>
      <input type="file" name="photo" id="phFile" hidden><input type="hidden" name="remove_photo" id="phRemoveVal" value=""><?= $err('photo') ?>
    </div>
  </div>
  <div class="form-grid">
    <div class="field"><label for="sName">Name <?= $req ?></label><input id="sName" name="name" required maxlength="120" value="<?= $v('name') ?>" autocomplete="off"><?= $err('name') ?></div>
    <div class="field"><label for="sGender">Gender <?= $req ?></label><select id="sGender" name="gender" required><option value="">Select</option><?php foreach ($opts['gender'] as $g): ?><option <?= $sel('gender', $g) ?>><?= esc($g) ?></option><?php endforeach ?></select><?= $err('gender') ?></div>
    <div class="field"><label for="sAadhaar">Aadhaar number <?= ! empty($st['aadhaar_last4']) ? '<small class="muted">(saved: xxxx ' . esc($st['aadhaar_last4']) . ' · type to replace)</small>' : $opt ?></label><input id="sAadhaar" name="aadhaar_no" inputmode="numeric" maxlength="14" placeholder="1234 5678 9012" autocomplete="off" data-aadhaar><?= $err('aadhaar_no') ?></div>
    <div class="field"><label for="sDob">Date of birth <?= $req ?></label><input id="sDob" name="dob" type="date" required max="<?= date('Y-m-d', strtotime('-1 day')) ?>" value="<?= $v('dob') ?>"><?= $err('dob') ?></div>
    <div class="field"><label for="sNat">Nationality <?= $req ?></label><select id="sNat" name="nationality" required><?php foreach (F::NATIONALITY as $n): ?><option <?= $sel('nationality', $n, 'Indian') ?>><?= $n ?></option><?php endforeach ?></select><?= $err('nationality') ?></div>
    <div class="field"><label for="sRel">Religion <?= $req ?></label><select id="sRel" name="religion" required><option value="">Select religion</option><?php foreach ($opts['religion'] as $r): ?><option <?= $sel('religion', $r) ?>><?= esc($r) ?></option><?php endforeach ?></select><?= $err('religion') ?></div>
    <div class="field"><label for="sCat">Category <?= $req ?></label><select id="sCat" name="category" required><option value="">Select category</option><?php foreach ($opts['category'] as $c): ?><option <?= $sel('category', $c) ?>><?= esc($c) ?></option><?php endforeach ?></select><?= $err('category') ?></div>
    <div class="field"><label for="sCaste">Caste <?= $opt ?></label>
      <div class="combo"><input id="sCaste" name="caste" maxlength="40" value="<?= $v('caste') ?>" placeholder="Search or add a caste" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="sCasteList" aria-autocomplete="list" data-combo="caste"><ul class="combo-list" id="sCasteList" role="listbox" hidden></ul></div><?= $err('caste') ?></div>
    <div class="field"><label for="sSub">Sub-caste <?= $opt ?></label>
      <div class="combo"><input id="sSub" name="sub_caste" maxlength="40" value="<?= $v('sub_caste') ?>" placeholder="Search or add a sub-caste" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="sSubList" aria-autocomplete="list" data-combo="sub"><ul class="combo-list" id="sSubList" role="listbox" hidden></ul></div><?= $err('sub_caste') ?></div>
    <div class="field"><label for="sBlood">Blood group <?= $opt ?></label><select id="sBlood" name="blood_group"><option value="">Not known</option><?php foreach (F::BLOOD as $b): ?><option <?= $sel('blood_group', $b) ?>><?= $b ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="sTongue">Mother tongue <?= $opt ?></label><input id="sTongue" name="mother_tongue" list="dlTongue" maxlength="40" value="<?= $v('mother_tongue') ?>"></div>
    <div class="field"><label for="sLang">Other languages known <?= $opt ?></label><input id="sLang" name="other_languages" maxlength="120" value="<?= $v('other_languages') ?>" placeholder="e.g. English, Bengali"></div>
    <div class="field"><label for="sApl">APL / BPL <?= $opt ?></label><select id="sApl" name="apl_bpl"><option value="">Select</option><?php foreach (['None', 'APL', 'BPL'] as $o): ?><option <?= $sel('apl_bpl', $o) ?>><?= $o ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="sTrans">School transport needed?</label><select id="sTrans" name="transport"><option value="0" <?= (string) (old('transport') ?? ($st['transport'] ?? '0')) === '1' ? '' : 'selected' ?>>No</option><option value="1" <?= (string) (old('transport') ?? ($st['transport'] ?? '0')) === '1' ? 'selected' : '' ?>>Yes</option></select></div>
    <div class="field"><label for="sArea">Area / locality <?= $opt ?></label><input id="sArea" name="area" maxlength="80" list="dlArea" value="<?= $v('area') ?>" placeholder="Where the student lives"></div>
    <div class="field full"><label for="sAddr">Residential address <?= $opt ?></label><input id="sAddr" name="address" maxlength="255" value="<?= $v('address') ?>"><?= $err('address') ?></div>
    <div class="field"><label for="sPin">Pincode <?= $opt ?></label><input id="sPin" name="pincode" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" value="<?= $v('pincode') ?>"><?= $err('pincode') ?></div>
  </div>
  <datalist id="dlArea"><?php foreach ($areas ?? [] as $a): ?><option value="<?= esc($a, 'attr') ?>"><?php endforeach ?></datalist>
</section>

<!-- ACADEMIC -->
<?php if ($app): $selSes = (string) (old('session_id') ?? ($st['session_id'] ?? ($appSessions[0]['id'] ?? ''))); $selCls = (string) (old('seeking_class_id') ?? ($st['seeking_class_id'] ?? '')); ?>
<section class="card green reg-card">
  <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>Admission details<small>The school confirms the class and section when admission is granted</small></h2></div>
  <div class="form-grid">
    <div class="field"><label for="aSes">Academic year <?= $req ?></label><select id="aSes" name="session_id" required><?php foreach ($appSessions as $a): ?><option value="<?= $a['id'] ?>" <?= $selSes === (string) $a['id'] ? 'selected' : '' ?>><?= esc($a['label']) ?></option><?php endforeach ?></select><?= $err('session_id') ?></div>
    <div class="field"><label for="aCls">Admission seeking for <?= $req ?></label><select id="aCls" name="seeking_class_id" required><option value="">Select class</option><?php foreach ($classesAll as $c): ?><option value="<?= $c['id'] ?>" <?= $selCls === (string) $c['id'] ? 'selected' : '' ?>>Class <?= esc($c['name']) ?></option><?php endforeach ?></select><?= $err('seeking_class_id') ?></div>
    <div class="field"><label for="aPrevS">Previous school <?= $opt ?></label><input id="aPrevS" name="previous_school" maxlength="150" value="<?= $v('previous_school') ?>"></div>
    <div class="field"><label for="aPrevC">Previous class <?= $opt ?></label><input id="aPrevC" name="previous_class" maxlength="40" list="dlPrevC" value="<?= $v('previous_class') ?>"><datalist id="dlPrevC"><?php foreach ($classesAll as $c): ?><option value="<?= esc($c['name'], 'attr') ?>"><?php endforeach ?></datalist></div>
    <div class="field"><label for="sSts">STS number <?= $opt ?></label><input id="sSts" name="sts_no" maxlength="30" value="<?= $v('sts_no') ?>"></div>
  </div>
</section>
<?php else: ?>
<section class="card green reg-card">
  <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>Academic info<small><?= $edit ? 'Class changes apply to ' . esc($session['label'] ?? 'the current session') : 'Joins ' . esc($session['label'] ?? '') ?></small></h2></div>
  <div class="form-grid">
    <div class="field"><label for="sSection">Class &amp; section <?= $req ?></label>
      <select id="sSection" name="section_id" required <?= $edit && ! $enr ? 'disabled' : '' ?>>
        <option value="">Select class</option>
        <?php foreach ($running as $c): ?><optgroup label="Class <?= esc($c['name'], 'attr') ?>">
          <?php foreach ($c['sections'] as $s): $mine = $curSec === (string) $s['section_id']; $full = ! $mine && $s['capacity'] && $s['students'] >= $s['capacity']; ?>
            <option value="<?= $s['section_id'] ?>" <?= $mine ? 'selected' : '' ?> <?= $full ? 'disabled' : '' ?>>Class <?= esc($c['name']) ?>-<?= esc($s['section']) ?> · <?= (int) $s['students'] ?>/<?= (int) $s['capacity'] ?: '—' ?><?= $full ? ' (full)' : '' ?></option>
          <?php endforeach ?></optgroup>
        <?php endforeach ?>
      </select><?= $edit && ! $enr ? '<span class="small muted">Not studying in the current session.</span>' : '' ?><?= $err('section_id') ?></div>
    <div class="field"><label for="sRoll">Roll number <small class="muted">(empty = next free)</small></label><input id="sRoll" name="roll_no" type="number" min="1" max="999" value="<?= esc((string) (old('roll_no') ?? ($enr['roll_no'] ?? ''))) ?>" <?= $edit && ! $enr ? 'disabled' : '' ?>><?= $err('roll_no') ?></div>
    <?php if ($edit): ?>
      <div class="field"><label for="sAdmNo">Admission number <?= $req ?></label><input id="sAdmNo" name="admission_no" maxlength="20" required value="<?= $v('admission_no') ?>"><?= $err('admission_no') ?>
        <span class="small muted">Also the student’s login user ID.</span></div>
    <?php else: $auto = old('adm_auto') !== null ? (bool) old('adm_auto') : (old('admission_no') ? false : true); ?>
      <div class="field"><label for="sAdmNo">Admission number</label>
        <input id="sAdmNo" name="admission_no" maxlength="20" value="<?= $auto ? esc($nextAdm ?? '') : $v('admission_no') ?>" <?= $auto ? 'readonly' : '' ?> data-next="<?= esc($nextAdm ?? '', 'attr') ?>" style="<?= $auto ? 'background:var(--soft);color:var(--muted)' : '' ?>"><?= $err('admission_no') ?>
        <label style="display:flex;gap:8px;align-items:center;font-size:12.5px;font-weight:500;color:var(--ink-2)"><input type="hidden" name="adm_auto" value="0"><input type="checkbox" name="adm_auto" value="1" id="sAdmAuto" <?= $auto ? 'checked' : '' ?> style="width:17px;height:17px;min-height:0;accent-color:var(--c-green)">Generate automatically</label>
        <span class="small muted">The final number is given when you save.</span></div>
    <?php endif ?>
    <div class="field"><label for="sAdmOn">Admission date</label><input id="sAdmOn" name="admitted_on" type="date" max="<?= date('Y-m-d') ?>" value="<?= $v('admitted_on', date('Y-m-d')) ?>"><?= $err('admitted_on') ?></div>
    <div class="field"><label for="sRegOn">Registration date <?= $opt ?></label><input id="sRegOn" name="registered_on" type="date" max="<?= date('Y-m-d') ?>" value="<?= $v('registered_on') ?>"><?= $err('registered_on') ?></div>
    <div class="field"><label for="sRegNo">Register number <?= $opt ?></label><input id="sRegNo" name="register_no" maxlength="30" value="<?= $v('register_no') ?>"></div>
    <div class="field"><label for="sSts">STS number <?= $opt ?></label><input id="sSts" name="sts_no" maxlength="30" value="<?= $v('sts_no') ?>"></div>
    <?php $houseList = db_connect()->query('SELECT id, name FROM houses WHERE school_id = ? ORDER BY sort_order, name', [$school['id']])->getResultArray(); if ($houseList): $hv = (string) (old('house_id') ?? ($st['house_id'] ?? '')); ?>
      <div class="field"><label for="sHouse">House <?= $opt ?></label><select id="sHouse" name="house_id"><option value="">No house</option><?php foreach ($houseList as $h): ?><option value="<?= $h['id'] ?>" <?= $hv === (string) $h['id'] ? 'selected' : '' ?>><?= esc($h['name']) ?></option><?php endforeach ?></select></div>
    <?php endif ?>
    <div class="field"><label for="aPrevS">Previous school <?= $opt ?></label><input id="aPrevS" name="previous_school" maxlength="150" value="<?= $v('previous_school') ?>"></div>
    <div class="field"><label for="aPrevC">Previous class <?= $opt ?></label><input id="aPrevC" name="previous_class" maxlength="40" value="<?= $v('previous_class') ?>"></div>
  </div>
</section>
<?php endif ?>

<!-- PARENTS -->
<section class="card purple reg-card">
  <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Parent details<small><?= $mode === 'new' ? 'Choose whose mobile becomes the parent login' : ($app ? 'At least one parent’s name and mobile are required' : 'Printed on certificates and the student profile') ?></small></h2></div>
  <?php if ($mode === 'new'): $lw = old('login_parent') ?? 'father'; ?>
    <div class="field" style="margin-bottom:14px"><label>Parent login <?= $req ?> <small class="muted">(mobile number = user ID, for every child of this family)</small></label>
      <div class="login-pick">
        <label><input type="radio" name="login_parent" value="father" <?= $lw === 'father' ? 'checked' : '' ?>><span>Father’s mobile</span></label>
        <label><input type="radio" name="login_parent" value="mother" <?= $lw === 'mother' ? 'checked' : '' ?>><span>Mother’s mobile</span></label>
      </div><span class="small muted">The chosen parent’s name, mobile and Aadhaar are required. Their Aadhaar is used to add siblings later.</span></div>
  <?php endif ?>
  <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr))">
    <div class="parent-box">
      <h3><?= ic('user', 'width:16px;height:16px') ?>Father</h3>
      <div class="field"><label for="fName">Father’s name</label><input id="fName" name="father_name" maxlength="120" value="<?= $v('father_name') ?>"><?= $err('father_name') ?></div>
      <div class="form-grid" style="grid-template-columns:1fr 1fr">
        <div class="field"><label for="fPhone">Mobile</label><input id="fPhone" name="father_phone" type="tel" inputmode="numeric" maxlength="14" value="<?= $v('father_phone') ?>"><?= $err('father_phone') ?></div>
        <div class="field"><label for="fAad">Aadhaar <?= ! empty($st['father_aadhaar_last4']) ? '<small class="muted">(xxxx ' . esc($st['father_aadhaar_last4']) . ')</small>' : '' ?></label><input id="fAad" name="father_aadhaar" inputmode="numeric" maxlength="14" autocomplete="off" data-aadhaar><?= $err('father_aadhaar') ?></div>
      </div>
      <div class="form-grid" style="grid-template-columns:1fr 1fr">
        <div class="field"><label for="fEmail">Email</label><input id="fEmail" name="father_email" type="email" maxlength="150" value="<?= $v('father_email') ?>"><?= $err('father_email') ?></div>
        <div class="field"><label for="fOcc">Occupation</label><input id="fOcc" name="father_occupation" maxlength="80" value="<?= $v('father_occupation') ?>"></div>
      </div>
      <div class="field"><label for="fEmp">Employer <?= $opt ?></label><input id="fEmp" name="father_employer" maxlength="120" value="<?= $v('father_employer') ?>"></div>
    </div>
    <div class="parent-box">
      <h3><?= ic('user', 'width:16px;height:16px') ?>Mother</h3>
      <div class="field"><label for="mName">Mother’s name</label><input id="mName" name="mother_name" maxlength="120" value="<?= $v('mother_name') ?>"><?= $err('mother_name') ?></div>
      <div class="form-grid" style="grid-template-columns:1fr 1fr">
        <div class="field"><label for="mPhone">Mobile</label><input id="mPhone" name="mother_phone" type="tel" inputmode="numeric" maxlength="14" value="<?= $v('mother_phone') ?>"><?= $err('mother_phone') ?></div>
        <div class="field"><label for="mAad">Aadhaar <?= ! empty($st['mother_aadhaar_last4']) ? '<small class="muted">(xxxx ' . esc($st['mother_aadhaar_last4']) . ')</small>' : '' ?></label><input id="mAad" name="mother_aadhaar" inputmode="numeric" maxlength="14" autocomplete="off" data-aadhaar><?= $err('mother_aadhaar') ?></div>
      </div>
      <div class="form-grid" style="grid-template-columns:1fr 1fr">
        <div class="field"><label for="mEmail">Email</label><input id="mEmail" name="mother_email" type="email" maxlength="150" value="<?= $v('mother_email') ?>"><?= $err('mother_email') ?></div>
        <div class="field"><label for="mOcc">Occupation</label><input id="mOcc" name="mother_occupation" maxlength="80" value="<?= $v('mother_occupation') ?>"></div>
      </div>
      <div class="field"><label for="mEmp">Employer <?= $opt ?></label><input id="mEmp" name="mother_employer" maxlength="120" value="<?= $v('mother_employer') ?>"></div>
    </div>
  </div>
  <?php if ($mode === 'sibling'): ?>
    <div class="field" style="margin-top:14px;max-width:320px"><label for="sRelation">Login parent’s relation to this child</label><select id="sRelation" name="relation"><?php foreach ($relations as $r): ?><option <?= (old('relation') ?? ($st['relation'] ?? 'Father')) === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach ?></select></div>
  <?php endif ?>
</section>
<?= view('school/_cropper') ?>
<script>
window.EWT_CASTES = <?= json_encode($lists['castes'], JSON_UNESCAPED_UNICODE) ?>;
window.EWT_SUBS = <?= json_encode($lists['subs'], JSON_UNESCAPED_UNICODE) ?>;
window.EWT_QUICK = <?= $public ? 'null' : json_encode(site_url('s/' . $school['slug'] . '/admin/masters/quick')) ?>;
document.addEventListener('DOMContentLoaded', function () {
  /* caste / sub-caste: search the school's lists, or add a new entry on the spot */
  var C = window.EWT_CASTES, S = window.EWT_SUBS, esc = EwtUI.escape;
  var casteIn = document.getElementById('sCaste'), subIn = document.getElementById('sSub');
  function casteId(name) { var c = C.filter(function (x) { return x.name.toLowerCase() === String(name).trim().toLowerCase(); })[0]; return c ? +c.id : null; }
  function items(kind, q) {
    q = q.trim().toLowerCase();
    var hit = function (n) { return !q || n.toLowerCase().indexOf(q) > -1; }, out = [];
    if (kind === 'caste') {
      C.filter(function (c) { return hit(c.name); }).slice(0, 60).forEach(function (c) { out.push({ v: c.name }); });
    } else {
      var cid = casteId(casteIn.value), mine = [], free = [], other = [], seen = {};
      S.forEach(function (s) {
        if (!hit(s.name)) return;
        if (cid && +s.caste_id === cid) mine.push(s); else if (!s.caste_id) free.push(s); else if (!cid) other.push(s);
      });
      if (mine.length) { out.push({ grp: 'Under ' + casteIn.value.trim() }); mine.forEach(function (s) { out.push({ v: s.name }); seen[s.name.toLowerCase()] = 1; }); }
      if (free.length) { out.push({ grp: 'Without a caste' }); free.forEach(function (s) { if (!seen[s.name.toLowerCase()]) { out.push({ v: s.name }); seen[s.name.toLowerCase()] = 1; } }); }
      if (other.length) { out.push({ grp: 'Other castes' }); other.forEach(function (s) { if (!seen[s.name.toLowerCase()]) { var c = C.filter(function (x) { return +x.id === +s.caste_id; })[0]; out.push({ v: s.name, note: c ? c.name : '' }); seen[s.name.toLowerCase()] = 1; } }); }
      out = out.slice(0, 80);
    }
    var typed = q && (kind === 'caste' ? C : S).every(function (x) { return x.name.toLowerCase() !== q; });
    if (typed && !window.EWT_QUICK) { out.push({ none: 1, label: 'Not in the list — “' + (kind === 'caste' ? casteIn : subIn).value.trim() + '” will be sent as typed.' }); }
    else if (typed) {
      var raw = (kind === 'caste' ? casteIn : subIn).value.trim();
      if (kind === 'caste') out.push({ add: 'caste', v: raw, label: '+ Add “' + raw + '” as a new caste' });
      else {
        if (casteIn.value.trim()) out.push({ add: 'sub', v: raw, label: '+ Add “' + raw + '” under ' + casteIn.value.trim() });
        out.push({ add: 'sub', v: raw, standalone: 1, label: '+ Add “' + raw + '” without a caste' });
      }
    }
    if (!out.length) out.push({ none: 1, label: kind === 'caste' ? 'No castes yet. Type to add one.' : 'No sub-castes yet. Type to add one.' });
    return out;
  }
  function combo(input) {
    var kind = input.dataset.combo, list = document.getElementById(input.getAttribute('aria-controls')), cur = [], idx = -1;
    function draw() {
      cur = items(kind, input.value); idx = -1;
      list.innerHTML = cur.map(function (it, i) {
        if (it.grp) return '<li class="grp" role="presentation">' + esc(it.grp) + '</li>';
        if (it.none) return '<li class="none" role="presentation">' + esc(it.label) + '</li>';
        return '<li role="option" data-i="' + i + '" class="' + (it.add ? 'add' : '') + '">' + esc(it.add ? it.label : it.v) + (it.note ? '<small>' + esc(it.note) + '</small>' : '') + '</li>';
      }).join('');
      list.hidden = false; input.setAttribute('aria-expanded', 'true');
    }
    function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); }
    function pick(it) {
      if (!it || it.grp || it.none) return;
      if (!it.add) { input.value = it.v; close(); input.dispatchEvent(new Event('change')); return; }
      var tokIn = input.form.querySelector('input[name="<?= csrf_token() ?>"]'), fd = new FormData();
      fd.append('<?= csrf_token() ?>', tokIn.value); fd.append('kind', it.add); fd.append('name', it.v);
      if (it.add === 'sub') { fd.append('caste', casteIn.value.trim()); fd.append('standalone', it.standalone ? '1' : '0'); }
      fetch(window.EWT_QUICK, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.csrf) document.querySelectorAll('input[name="<?= csrf_token() ?>"]').forEach(function (i) { i.value = j.csrf; });
          if (j.error) { EwtUI.notify.error(j.error); return; }
          if (it.add === 'caste') { if (!casteId(j.item.name)) C.push(j.item); input.value = j.item.name; }
          else {
            if (!it.standalone && casteIn.value.trim() && !casteId(casteIn.value)) C.push({ id: j.item.caste_id, name: casteIn.value.trim() });
            S.push(j.item); input.value = j.item.name;
          }
          EwtUI.notify.success(j.message); close();
        })
        .catch(function () { EwtUI.notify.error('Could not add it. Check your connection.'); });
    }
    input.addEventListener('focus', draw);
    input.addEventListener('input', draw);
    input.addEventListener('keydown', function (e) {
      var opts = cur.map(function (it, i) { return it.grp || it.none ? -1 : i; }).filter(function (i) { return i > -1; });
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); if (list.hidden) draw();
        var p = opts.indexOf(idx); p = e.key === 'ArrowDown' ? Math.min(opts.length - 1, p + 1) : Math.max(0, p - 1); idx = opts[p];
        list.querySelectorAll('li').forEach(function (li) { li.classList.toggle('on', +li.dataset.i === idx); if (+li.dataset.i === idx) li.scrollIntoView({ block: 'nearest' }); });
      } else if (e.key === 'Enter' && !list.hidden && idx > -1) { e.preventDefault(); pick(cur[idx]); }
      else if (e.key === 'Escape') close();
    });
    list.addEventListener('mousedown', function (e) { var li = e.target.closest('li[data-i]'); if (li) { e.preventDefault(); pick(cur[+li.dataset.i]); } });
    input.addEventListener('blur', function () { setTimeout(close, 120); });
  }
  if (casteIn) { combo(casteIn); combo(subIn); }
  var aa = document.getElementById('sAdmAuto'), an = document.getElementById('sAdmNo');
  document.querySelectorAll('input[name=admission_type]').forEach(function (r) {
    r.addEventListener('change', function () {
      var old = r.value === 'Old' && r.checked;
      if (!r.checked) return;
      document.getElementById('atypeHint').textContent = old ? 'Enter their existing admission number and original admission date.' : 'A new admission number is generated automatically.';
      if (aa) { aa.checked = !old; aa.dispatchEvent(new Event('change')); an.required = old; an.placeholder = old ? 'Their existing admission no.' : ''; }
      if (old) { var d = document.getElementById('sAdmOn'); if (d && d.value === d.max) d.value = ''; }
    });
  });
  if (aa) aa.addEventListener('change', function () {
    an.readOnly = aa.checked; an.style.background = aa.checked ? 'var(--soft)' : ''; an.style.color = aa.checked ? 'var(--muted)' : '';
    if (aa.checked) an.value = an.dataset.next; else { an.value = ''; an.focus(); }
  });

  document.querySelectorAll('[data-aadhaar]').forEach(function (a) { a.addEventListener('input', function () { var d = a.value.replace(/\D/g, '').slice(0, 12); a.value = d.replace(/(\d{4})(?=\d)/g, '$1 '); }); });
  var pick = document.getElementById('phPick'), prev = document.getElementById('phPreview'), rm = document.getElementById('phRemove');
  pick.addEventListener('change', function () {
    var f = pick.files[0]; pick.value = ''; if (!f) return;
    if (f.size > 8 * 1024 * 1024) { EwtUI.notify.error('That picture is too big. Pick one under 8 MB.'); return; }
    EwtCrop.open(f, { title: 'Crop the student photo', shape: 'circle', size: 400 }).then(function (b) {
      if (!b) return; EwtCrop.toInput(b, document.getElementById('phFile'), 'photo.png'); document.getElementById('phRemoveVal').value = '';
      prev.innerHTML = ''; var i = new Image(); i.alt = 'Student photo'; i.src = URL.createObjectURL(b); prev.appendChild(i);
    });
  });
  if (rm) rm.onclick = function () { document.getElementById('phRemoveVal').value = '1'; document.getElementById('phFile').value = ''; prev.textContent = 'Removed'; };
});
</script>
