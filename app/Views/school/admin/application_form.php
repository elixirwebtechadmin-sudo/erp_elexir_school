<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1><?= $ap ? 'Edit application ' . esc($ap['app_no']) : 'Admission form' ?></h1><p><?= $ap ? 'Changes are saved on the application. The class is confirmed when admission is granted.' : 'Saved in the admission applications first, as pending. It joins the student list only when you grant admission from Applications. To add a student directly, use Student Mgmt → Add Student.' ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/applications' . ($ap ? '/' . $ap['id'] : ''), 'attr') ?>"><?= $ap ? 'Back to application' : 'All applications' ?></a></div>
</section>
<form method="post" action="<?= esc($base . '/applications/' . ($ap ? $ap['id'] . '/edit' : 'new'), 'attr') ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px" autocomplete="off">
  <?= csrf_field() ?>
  <?= view('school/admin/_student_fields', ['mode' => 'application', 'st' => $ap ?? [], 'school' => $school, 'appSessions' => $appSessions, 'classesAll' => $classesAll, 'running' => [], 'relations' => [], 'session' => $session]) ?>
  <div class="row-actions" style="justify-content:flex-end"><a class="btn btn-ghost" href="<?= esc($base . '/applications', 'attr') ?>">Cancel</a><button class="btn btn-brand" type="submit"><?= ic('check') ?><?= $ap ? 'Save changes' : 'Save application' ?></button></div>
</form>
<?= $this->endSection() ?>
