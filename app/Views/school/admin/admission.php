<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Add student</h1><p>Adds the student <b>directly to the school’s student list</b>, with logins. The chosen parent’s mobile becomes their login; the student signs in with the admission number. Already have a child here? Use <a class="link" href="<?= esc($base . '/admission/sibling', 'attr') ?>">Add sibling</a>. For a new admission that needs approval first, use <a class="link" href="<?= esc($base . '/applications/new', 'attr') ?>">Admission Mgmt → Admission Form</a>.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/students', 'attr') ?>">View students</a></div>
</section>
<?php if (! $session): ?>
  <div class="card empty">Switch a session on in <a class="link" href="<?= esc($base . '/config#sessions', 'attr') ?>">Configuration</a> before admitting students.</div>
<?php elseif (! $running): ?>
  <div class="card empty">No classes are running in <?= esc($session['label']) ?>. Set them up in <a class="link" href="<?= esc($base . '/config#classes', 'attr') ?>">Classes &amp; sections</a>.</div>
<?php else: ?>
<form method="post" action="<?= esc($base . '/admission', 'attr') ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px" autocomplete="off">
  <?= csrf_field() ?>
  <?= view('school/admin/_student_fields', ['running' => $running, 'relations' => $relations, 'mode' => 'new', 'nextAdm' => $nextAdm, 'session' => $session, 'school' => $school]) ?>
  <div class="row-actions" style="justify-content:flex-end"><a class="btn btn-ghost" href="<?= esc($base . '/students', 'attr') ?>">Cancel</a><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save student</button></div>
</form>
<?php endif ?>
<?= $this->endSection() ?>
