<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="page-head"><div><h1>My profile</h1><p><?= esc($u['name']) ?> · <?= esc($me['role_name']) ?> · <?= esc($school['name']) ?></p></div></section>
<div class="grid-2">
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Account</h2></div>
    <dl class="kv"><dt>Name</dt><dd><?= esc($u['name']) ?></dd><dt>Sign-in</dt><dd><?= esc($u['username'] ?: $u['email']) ?></dd><dt>Last sign-in</dt><dd><?= $u['last_login_at'] ? d_fmt($u['last_login_at'], 'd M Y, h:i A') : '—' ?></dd><dt>Login page</dt><dd><?= esc(site_url('s/' . $school['slug'])) ?></dd></dl>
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
