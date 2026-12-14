<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $np = session('newpw'); ?>
<section class="page-head">
  <div><h1><?= esc($st['name']) ?></h1><p><?= esc($st['admission_no']) ?> · <?= esc($st['uid']) ?> · <?= esc($st['gender']) ?> · born <?= d_fmt($st['dob']) ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/students', 'attr') ?>">All students</a></div>
</section>
<?php if ($np): ?>
  <div class="note green" role="status"><span>New password for <?= esc($np['label']) ?>: <code style="font-size:16px;font-weight:700"><?= esc($np['password']) ?></code> · shown only now, so note it down or share it.</span></div>
<?php endif ?>

<div class="grid-2">
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('key') ?></span><h2>Student login</h2></div>
    <dl class="kv"><dt>User ID</dt><dd><?= esc($st['username'] ?? '—') ?></dd><dt>Last sign-in</dt><dd><?= $st['last_login_at'] ? d_fmt($st['last_login_at'], 'd M Y, h:i A') : 'Never' ?></dd><dt>Sign-in page</dt><dd><?= esc(site_url('s/' . $school['slug'])) ?></dd></dl>
    <?php if ($st['user_id']): ?>
      <form method="post" action="<?= esc($base . '/students/' . $st['id'] . '/password', 'attr') ?>" data-confirm="The old password stops working." data-confirm-title="Set a new password for <?= esc($st['name'], 'attr') ?>?">
        <?= csrf_field() ?><input type="hidden" name="who" value="student"><button class="btn btn-ghost btn-sm" type="submit"><?= ic('key', 'width:16px;height:16px') ?>New student password</button></form>
    <?php endif ?>
  </section>
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Parents</h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= esc($base . '/admission/sibling', 'attr') ?>">Add sibling</a></div>
    <?php if (! $parents): ?><div class="empty">No parent linked.</div><?php endif ?>
    <?php foreach ($parents as $p): ?>
      <div style="display:flex;flex-direction:column;gap:6px;padding-bottom:12px;border-bottom:1px solid var(--line)">
        <b><?= esc($p['name']) ?> <span class="pill blue" style="font-size:10.5px"><?= esc($p['relation']) ?></span></b>
        <span class="small">Login (mobile): <b><?= esc($p['phone']) ?></b><?= $p['aadhaar_last4'] ? ' · Aadhaar xxxx ' . esc($p['aadhaar_last4']) : '' ?> · <?= $p['last_login_at'] ? 'last in ' . d_fmt($p['last_login_at']) : ($p['user_id'] ? 'not signed in yet' : 'no login yet') ?></span>
        <?php if ($p['children']): ?><span class="small">Also parent of: <?php foreach ($p['children'] as $i => $c): ?><?= $i ? ', ' : '' ?><a class="linkbtn" href="<?= esc($base . '/students/' . $c['id'], 'attr') ?>"><?= esc($c['name']) ?></a><?php endforeach ?></span><?php endif ?>
        <form method="post" action="<?= esc($base . '/students/' . $st['id'] . '/password', 'attr') ?>" data-confirm="<?= $p['user_id'] ? 'The old password stops working for all their children.' : 'A parent login is created with their mobile number.' ?>" data-confirm-title="<?= $p['user_id'] ? 'New password' : 'Create a login' ?> for <?= esc($p['name'], 'attr') ?>?">
          <?= csrf_field() ?><input type="hidden" name="who" value="parent"><input type="hidden" name="guardian_id" value="<?= $p['id'] ?>">
          <button class="btn btn-ghost btn-sm" type="submit"><?= ic('key', 'width:16px;height:16px') ?><?= $p['user_id'] ? 'New parent password' : 'Create parent login' ?></button></form>
      </div>
    <?php endforeach ?>
  </section>
</div>
<section class="card green">
  <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Year by year<small>A new student ID every session</small></h2></div>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>Session</th><th>Student ID</th><th>Class</th><th>Roll</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($enrollments as $e): ?><tr><td><b><?= esc($e['session']) ?></b></td><td class="nowrap"><?= esc($e['student_yearly_id']) ?></td><td>Class <?= esc($e['class_name']) ?>-<?= esc($e['section']) ?></td><td><?= (int) $e['roll_no'] ?></td><td><span class="pill <?= $e['status'] === 'Studying' ? 'green' : 'blue' ?>"><?= esc($e['status']) ?></span></td></tr><?php endforeach ?>
  </tbody></table></div>
</section>
<?= $this->endSection() ?>
