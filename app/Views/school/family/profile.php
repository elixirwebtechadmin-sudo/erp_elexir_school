<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<section class="page-head"><div><h1>Profile &amp; settings</h1><p><?= esc($me['name']) ?> · sign in with <?= $isParent ? 'mobile number' : 'admission number' ?> <b><?= esc($me['username']) ?></b></p></div></section>
<div class="grid-2">
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2><?= esc($child['name']) ?></h2></div>
    <dl class="kv">
      <dt>Admission no.</dt><dd><?= esc($child['admission_no']) ?></dd><dt>Permanent ID</dt><dd><?= esc($child['uid']) ?></dd>
      <?php if ($e): ?><dt>Student ID <?= esc($e['session']) ?></dt><dd><?= esc($e['student_yearly_id']) ?></dd><dt>Class</dt><dd><?= esc($e['class_name']) ?>-<?= esc($e['section']) ?> · Roll <?= (int) $e['roll_no'] ?></dd><?php endif ?>
      <dt>Date of birth</dt><dd><?= d_fmt($child['dob']) ?></dd><dt>Admitted on</dt><dd><?= d_fmt($child['admitted_on']) ?></dd>
    </dl>
    <?php if ($parents): ?><div><b style="font-size:13.5px">Parents</b>
      <?php foreach ($parents as $p): ?><div class="small" style="margin-top:6px"><b><?= esc($p['name']) ?></b> (<?= esc($p['relation']) ?>) · <?= esc($p['phone']) ?></div><?php endforeach ?></div><?php endif ?>
    <p class="small muted" style="margin:0">To correct any details, please contact the school office.</p>
  </section>
  <section class="card orange">
    <div class="card-head"><span class="hic"><?= ic('key') ?></span><h2>Change password</h2></div>
    <form method="post" action="<?= esc($base . '/profile', 'attr') ?>" class="form-grid" autocomplete="off">
      <?= csrf_field() ?>
      <div class="field full"><label for="cur">Current password</label><input id="cur" name="current" type="password" required autocomplete="current-password"></div>
      <div class="field"><label for="np">New password</label><input id="np" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
      <div class="field"><label for="cp">New password again</label><input id="cp" name="confirm" type="password" minlength="8" required autocomplete="new-password"></div>
      <div class="field full"><button class="btn btn-brand" type="submit" style="align-self:flex-start">Change password</button></div>
    </form>
  </section>
</div>
<?= $this->endSection() ?>
