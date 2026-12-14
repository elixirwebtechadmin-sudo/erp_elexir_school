<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<section class="card soon-card">
  <span class="big"><?= ic($icon) ?></span>
  <h2 style="margin:0;font-size:22px"><?= esc($title) ?></h2>
  <p style="margin:0;color:var(--muted)">Coming soon. <?= esc($school['name']) ?> will share <?= esc(strtolower($title)) ?> here.</p>
  <a class="btn btn-brand" href="<?= esc($base, 'attr') ?>">Back to dashboard</a>
</section>
<?= $this->endSection() ?>
