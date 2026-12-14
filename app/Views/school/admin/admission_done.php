<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Admission done</h1><p>Print or note these logins now. Passwords are shown only once; you can set new ones from the student’s page.</p></div>
  <div class="page-actions no-print">
    <button class="btn btn-ghost" onclick="window.print()"><?= ic('print') ?>Print slip</button>
    <a class="btn btn-ghost" href="<?= esc($base . '/admission/sibling', 'attr') ?>">Add a sibling</a>
    <a class="btn btn-brand" href="<?= esc($base . '/admission', 'attr') ?>"><?= ic('plus') ?>Next admission</a>
  </div>
</section>
<article class="slip" style="max-width:760px">
  <div style="display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;border-bottom:2px solid var(--school);padding-bottom:12px">
    <div><h3><?= esc($school['name']) ?></h3><small>Admission slip · Session <?= esc($a['session']) ?></small></div>
    <div style="text-align:right"><b><?= esc($a['admission_no']) ?></b><br><small><?= date('d M Y') ?></small></div>
  </div>
  <dl class="kv" style="color:#1D1A14">
    <dt>Student</dt><dd><?= esc($a['student_name']) ?></dd>
    <dt>Class</dt><dd><?= esc($a['class']) ?></dd>
    <dt>Permanent ID</dt><dd><?= esc($a['uid']) ?></dd>
    <dt>Student ID <?= esc($a['session']) ?></dt><dd><?= esc($a['yearly_id']) ?></dd>
    <dt>Parent</dt><dd><?= esc($a['parent_name']) ?><?= $a['parent_new'] ? '' : ' (existing login, now shows this child too)' ?></dd>
  </dl>
  <div class="cred">
    <div><small>Parent login · <?= esc(site_url('s/' . $school['slug'])) ?></small>User ID (mobile): <code><?= esc($a['parent_login']) ?></code><br>
      Password: <?= ! empty($a['parent_password']) ? '<code>' . esc($a['parent_password']) . '</code>' : '<span style="color:#6F6656">unchanged, same as their other children</span>' ?></div>
    <div><small>Student login · <?= esc(site_url('s/' . $school['slug'])) ?></small>User ID (admission no.): <code><?= esc($a['student_login']) ?></code><br>
      Password: <code><?= esc($a['student_password']) ?></code></div>
  </div>
  <p style="margin:0;font-size:12px;color:#6F6656">Please change the password after the first sign-in (Profile & Settings).</p>
</article>
<?= $this->endSection() ?>
