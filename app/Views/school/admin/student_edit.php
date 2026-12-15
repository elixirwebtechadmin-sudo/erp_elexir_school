<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Edit <?= esc($st['name']) ?></h1><p><?= esc($st['admission_no']) ?> · changes to the admission number also change the student’s login user ID.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/students/' . $st['id'], 'attr') ?>">Back to student</a></div>
</section>
<form method="post" action="<?= esc($base . '/students/' . $st['id'] . '/edit', 'attr') ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px" autocomplete="off">
  <?= csrf_field() ?>
  <?= view('school/admin/_student_fields', ['running' => $running, 'mode' => 'edit', 'st' => $st, 'enr' => $enr, 'session' => $session, 'school' => $school, 'relations' => []]) ?>
  <div class="row-actions" style="justify-content:flex-end"><a class="btn btn-ghost" href="<?= esc($base . '/students/' . $st['id'], 'attr') ?>">Cancel</a><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save changes</button></div>
</form>
<?= $this->endSection() ?>
