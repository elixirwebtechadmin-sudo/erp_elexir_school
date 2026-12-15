<?php
/** Sign-in form for one school. Expects $school, $role, $username. Posts to /s/{slug}/login. */
use App\Controllers\SchoolLogin;

$color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';
$role  = isset(SchoolLogin::ROLES[$role ?? '']) ? $role : 'admin';
?>
<div class="role-tabs" role="tablist" aria-label="Sign in as" style="grid-template-columns:repeat(<?= count(SchoolLogin::ROLES) ?>,minmax(0,1fr))">
  <?php foreach (SchoolLogin::ROLES as $key => $r): ?>
    <button type="button" role="tab" aria-selected="<?= $key === $role ? 'true' : 'false' ?>" class="<?= $key === $role ? 'on' : '' ?>" data-role="<?= $key ?>"
      data-field="<?= esc($r['field'], 'attr') ?>" data-ph="<?= esc($key === 'student' ? $school['code'] . '/' . date('Y') . '/0001' : $r['placeholder'], 'attr') ?>" data-type="<?= $r['type'] ?>" data-mode="<?= $r['mode'] ?>"><?= $r['label'] ?></button>
  <?php endforeach ?>
</div>
<form class="login-form" method="post" action="<?= site_url('s/' . $school['slug'] . '/login') ?>" style="display:flex;flex-direction:column;gap:14px">
  <?= csrf_field() ?>
  <input type="hidden" name="role" value="<?= esc($role, 'attr') ?>">
  <input type="hidden" name="school_slug" value="<?= esc($school['slug'], 'attr') ?>">
  <div class="field"><label for="uid-<?= esc($school['slug'], 'attr') ?>" class="uid-label"><?= SchoolLogin::ROLES[$role]['field'] ?></label>
    <input id="uid-<?= esc($school['slug'], 'attr') ?>" class="uid" name="username" required autocomplete="username" value="<?= esc($username ?? '') ?>"
      type="<?= SchoolLogin::ROLES[$role]['type'] ?>" inputmode="<?= SchoolLogin::ROLES[$role]['mode'] ?>" placeholder="<?= esc($role === 'student' ? $school['code'] . '/' . date('Y') . '/0001' : SchoolLogin::ROLES[$role]['placeholder'], 'attr') ?>">
    <span class="hint uid-hint"></span></div>
  <div class="field"><div style="display:flex;justify-content:space-between"><label for="pw-<?= esc($school['slug'], 'attr') ?>">Password</label><a href="#" class="link forgot" style="font-size:12.5px">Forgot password?</a></div>
    <input id="pw-<?= esc($school['slug'], 'attr') ?>" name="password" type="password" required autocomplete="current-password" placeholder="Enter password"></div>
  <button class="btn btn-block" type="submit" style="height:52px;color:#FFF;background:<?= $color ?>;box-shadow:0 10px 22px color-mix(in srgb,<?= $color ?> 35%,transparent)">Sign in to <?= esc($school['name']) ?></button>
</form>
<script>
(function () {
  var forms = document.querySelectorAll('.login-form'), form = forms[forms.length - 1], tabs = form.previousElementSibling;
  var hints = { admin: 'The email your school gave you.', parent: 'The mobile number you gave at admission. One login shows all your children.', student: 'Your admission number, as on your ID card.', staff: 'Your email as a teacher. You see your timetable and cover duties.' };
  function set(b) {
    tabs.querySelectorAll('[data-role]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on); });
    form.role.value = b.dataset.role;
    var u = form.querySelector('.uid'); form.querySelector('.uid-label').textContent = b.dataset.field;
    u.type = b.dataset.type; u.inputMode = b.dataset.mode; u.placeholder = b.dataset.ph;
    form.querySelector('.uid-hint').textContent = hints[b.dataset.role];
  }
  tabs.querySelectorAll('[data-role]').forEach(function (b) { b.onclick = function () { set(b); form.querySelector('.uid').value = ''; form.querySelector('.uid').focus(); }; });
  set(tabs.querySelector('.on'));
  form.querySelector('.forgot').onclick = function (e) { e.preventDefault(); EwtUI.alert({ title: 'Reset your password', text: <?= json_encode('Please contact ' . $school['name'] . '’s office. The school admin can give you a new password.') ?> }); };
})();
</script>
