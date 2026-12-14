<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; $err = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : ''; ?>
<section class="page-head">
  <div><h1>New admission</h1><p>For a new family. The parent’s mobile number becomes their login; the student signs in with the admission number. Already have a child here? Use <a class="link" href="<?= esc($base . '/admission/sibling', 'attr') ?>">Add sibling</a>.</p></div>
</section>
<?php if (! $session): ?>
  <div class="card empty">Switch a session on in <a class="link" href="<?= esc($base . '/config#sessions', 'attr') ?>">Configuration</a> before admitting students.</div>
<?php elseif (! $running): ?>
  <div class="card empty">No classes are running in <?= esc($session['label']) ?>. Set them up in <a class="link" href="<?= esc($base . '/config#classes', 'attr') ?>">Classes &amp; sections</a>.</div>
<?php else: ?>
<form method="post" action="<?= esc($base . '/admission', 'attr') ?>" style="display:flex;flex-direction:column;gap:20px" autocomplete="off">
  <?= csrf_field() ?>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>Student<small>Joins <?= esc($session['label']) ?></small></h2></div>
    <?= view('school/admin/_student_fields', ['running' => $running, 'relations' => $relations]) ?>
  </section>
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Parent<small>Becomes the parent’s login for every child they have here</small></h2></div>
    <div class="form-grid">
      <div class="field"><label for="pName">Parent’s full name</label><input id="pName" name="parent_name" required maxlength="120" value="<?= esc(old('parent_name') ?? '') ?>"><?= $err('parent_name') ?></div>
      <div class="field"><label for="pPhone">Mobile number <small class="muted">(login user ID)</small></label><input id="pPhone" name="phone" type="tel" inputmode="numeric" required maxlength="14" placeholder="98765 43210" value="<?= esc(old('phone') ?? '') ?>"><?= $err('phone') ?></div>
      <div class="field"><label for="pAadhaar">Aadhaar number <small class="muted">(to add siblings later)</small></label><input id="pAadhaar" name="aadhaar" inputmode="numeric" required maxlength="14" placeholder="1234 5678 9012" autocomplete="off"><?= $err('aadhaar') ?>
        <span class="hint small muted">Only the last 4 digits are kept on screen. The full number is stored as a secure code used for lookup.</span></div>
      <div class="field"><label for="pEmail">Email <small class="muted">(optional)</small></label><input id="pEmail" name="email" type="email" value="<?= esc(old('email') ?? '') ?>"><?= $err('email') ?></div>
      <div class="field"><label for="pOcc">Occupation <small class="muted">(optional)</small></label><input id="pOcc" name="occupation" maxlength="80" value="<?= esc(old('occupation') ?? '') ?>"></div>
      <div class="field"><label for="pAddr">Address <small class="muted">(optional)</small></label><input id="pAddr" name="address" maxlength="255" value="<?= esc(old('address') ?? '') ?>"></div>
    </div>
  </section>
  <div class="row-actions"><a class="btn btn-ghost" href="<?= esc($base, 'attr') ?>">Cancel</a><button class="btn btn-brand" type="submit"><?= ic('plus') ?>Admit student</button></div>
</form>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var a = document.getElementById('pAadhaar');
  if (a) a.addEventListener('input', function () { var d = a.value.replace(/\D/g, '').slice(0, 12); a.value = d.replace(/(\d{4})(?=\d)/g, '$1 '); });
})();
</script>
<?= $this->endSection() ?>
