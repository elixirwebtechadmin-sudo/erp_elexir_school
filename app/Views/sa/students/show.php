<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1><?= esc($st['name']) ?> <?= status_pill($st['status'] === 'Active' ? 'Active' : $st['status']) ?></h1>
    <p><?= esc($st['uid']) ?> · admission <?= esc($st['admission_no']) ?> · <a class="linkbtn" href="<?= site_url('super-admin/schools/' . $st['school_id']) ?>"><?= esc($st['school']) ?></a></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= site_url('super-admin/students') ?>">Back to search</a></div>
</section>

<div class="grid-2">
  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('cap') ?></span><h2>Student</h2></div>
    <dl class="kv">
      <dt>Permanent ID</dt><dd><?= esc($st['uid']) ?></dd>
      <dt>Admission no.</dt><dd><?= esc($st['admission_no']) ?></dd>
      <dt>Gender</dt><dd><?= esc($st['gender']) ?></dd>
      <dt>Date of birth</dt><dd><?= d_fmt($st['dob']) ?></dd>
      <dt>Admitted on</dt><dd><?= d_fmt($st['admitted_on']) ?></dd>
    </dl>
  </section>
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('key') ?></span><h2>Parents &amp; guardians</h2></div>
    <?php if (! $guardians): ?><div class="empty">No parent linked yet.</div><?php endif ?>
    <?php foreach ($guardians as $g): ?>
      <div style="display:flex;flex-direction:column;gap:4px;font-size:13.5px;padding-bottom:10px;border-bottom:1px solid var(--line)">
        <b><?= esc($g['name']) ?> <span class="pill blue" style="font-size:10.5px"><?= esc($g['relation']) ?></span><?= $g['is_primary'] ? ' <span class="pill green" style="font-size:10.5px">Main contact</span>' : '' ?></b>
        <span class="muted"><?= esc($g['phone']) ?><?= $g['email'] ? ' · ' . esc($g['email']) : '' ?></span>
        <span class="small"><?= $g['user_id'] ? 'Parent app login' . ($g['last_login_at'] ? ' · last in ' . d_fmt($g['last_login_at']) : ' · not signed in yet') : 'No app login yet' ?></span>
        <?php if ($g['children']): ?><span class="small">Also parent of: <?php foreach ($g['children'] as $i => $c): ?><?= $i ? ', ' : '' ?><a class="linkbtn" href="<?= site_url('super-admin/students/' . $c['id']) ?>"><?= esc($c['name']) ?></a><?php endforeach ?></span><?php endif ?>
      </div>
    <?php endforeach ?>
  </section>
</div>

<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Year by year<small>A new yearly ID every session; results, fees and attendance belong to that year</small></h2></div>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>Session</th><th>Yearly ID</th><th>Class</th><th>Attendance</th><th>Result</th><th>Fees</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($enrollments as $e): $bal = $e['fee_total'] - $e['fee_paid']; ?>
      <tr><td><b><?= esc($e['session']) ?></b></td><td class="nowrap"><b><?= esc($e['student_yearly_id']) ?></b></td><td>Class <?= esc($e['class_name']) ?>-<?= esc($e['section']) ?> · roll <?= (int) $e['roll_no'] ?></td>
        <td><?= $e['attendance_pct'] !== null ? round($e['attendance_pct']) . '%' : '—' ?></td><td><?= $e['result_pct'] !== null ? $e['result_pct'] . '%' : '—' ?></td>
        <td><?= $e['fee_total'] > 0 ? inr($e['fee_paid']) . ' of ' . inr($e['fee_total']) . ($bal > 0 ? '<div class="small" style="color:var(--c-red)">' . inr($bal) . ' due</div>' : '') : '—' ?></td>
        <td><span class="pill <?= $e['status'] === 'Studying' ? 'green' : 'blue' ?>"><?= esc($e['status']) ?></span></td></tr>
    <?php endforeach ?>
  </tbody></table></div>
</section>
<?= $this->endSection() ?>
