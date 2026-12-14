<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="card soon-card">
  <span class="big"><?= ic($icon) ?></span>
  <h2 style="margin:0;font-size:22px"><?= esc($title) ?></h2>
  <p style="margin:0;color:var(--muted)">This module is coming soon. Your classes, students and parent logins are already set up, so it will work with them straight away.</p>
  <div class="row-actions" style="justify-content:center">
    <a class="btn btn-brand" href="<?= esc($base, 'attr') ?>">Back to dashboard</a>
    <a class="btn btn-ghost" href="<?= esc($base . '/admission', 'attr') ?>">New admission</a>
  </div>
</section>
<?= $this->endSection() ?>
