<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php
$s       = $school;
$paid    = array_sum(array_map(static fn ($r) => $r['paid_on'] ? $r['total'] : 0, $receipts));
$unpaid  = array_sum(array_map(static fn ($r) => $r['paid_on'] ? 0 : $r['total'], $receipts));
$perStd  = $pkg['pricing_type'] === 'per_student';
$endM    = $s['session_start_month'] == 1 ? 12 : $s['session_start_month'] - 1;
?>
<section class="page-head">
  <div style="display:flex;gap:14px;align-items:center">
    <?php if ($s['logo_url']): ?><img src="<?= base_url($s['logo_url']) ?>" alt="" style="width:58px;height:58px;border-radius:16px;object-fit:cover">
    <?php else: ?><span style="width:58px;height:58px;border-radius:16px;display:grid;place-items:center;font-weight:800;color:#fff;background:<?= esc($s['brand_color'], 'attr') ?>"><?= esc($s['code']) ?></span><?php endif ?>
    <div><h1><?= esc($s['name']) ?> <?= status_pill($s['status']) ?></h1><p><?= esc($s['code']) ?> · <?= esc($s['city']) ?> · joined <?= d_fmt($s['joined_on']) ?><?= $creator ? ' · onboarded by ' . esc($creator) : '' ?></p></div>
  </div>
  <div class="page-actions">
    <?php if (can('schools', 'edit')): ?>
      <a class="btn btn-ghost" href="<?= site_url('super-admin/schools/' . $s['id'] . '/edit') ?>"><?= ic('edit') ?>Edit</a>
      <form class="inline-form" method="post" action="<?= site_url('super-admin/schools/' . $s['id'] . '/status') ?>"
        data-confirm="<?= $s['status'] === 'Active' ? 'No new receipts are created while a school is suspended.' : 'Billing resumes, and receipts for the missed period are created.' ?>"
        data-confirm-title="<?= $s['status'] === 'Active' ? 'Suspend ' . esc($s['name'], 'attr') . '?' : 'Activate ' . esc($s['name'], 'attr') . '?' ?>" <?= $s['status'] === 'Active' ? 'data-danger' : '' ?>
        data-confirm-text="<?= $s['status'] === 'Active' ? 'Suspend' : 'Activate' ?>">
        <?= csrf_field() ?><button class="btn <?= $s['status'] === 'Active' ? 'btn-ghost' : 'btn-brand' ?>" type="submit"><?= ic($s['status'] === 'Active' ? 'lock' : 'check') ?><?= $s['status'] === 'Active' ? 'Suspend' : 'Activate' ?></button>
      </form>
    <?php endif ?>
  </div>
</section>

<section class="stats" aria-label="School numbers">
  <article class="stat green"><div class="stat-top"><div class="stat-icon"><?= ic('cap') ?></div></div><div class="stat-value"><?= (int) $counts['students'] ?></div><div class="stat-label">Students on the platform</div></article>
  <article class="stat purple"><div class="stat-top"><div class="stat-icon"><?= ic('key') ?></div></div><div class="stat-value"><?= (int) $counts['parents'] ?></div><div class="stat-label">Parents · <?= (int) $counts['parent_logins'] ?> with app login</div></article>
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('rupee') ?></div></div><div class="stat-value"><?= inr($paid) ?></div><div class="stat-label">Paid to date</div></article>
  <article class="stat red"><div class="stat-top"><div class="stat-icon"><?= ic('receipt') ?></div></div><div class="stat-value"><?= inr($unpaid) ?></div><div class="stat-label">Unpaid</div></article>
</section>

<div class="grid-2">
  <section class="card orange">
    <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Billing<small><?= esc($pkg['name']) ?> · <?= cycle_label($s['billing_cycle']) ?></small></h2></div>
    <dl class="kv">
      <dt>Package</dt><dd><?= esc($pkg['name']) ?> (<?= $perStd ? inr($pkg['rate_per_student']) . ' per student a year, minimum ' . $pkg['min_students'] : inr($pkg['annual_price']) . ' a year' ?>)</dd>
      <dt>Billing cycle</dt><dd><?= cycle_label($s['billing_cycle']) ?><?= ($pkg['cycles'][$s['billing_cycle']]['adjust_pct'] ?? 0) != 0 ? ' · ' . (float) $pkg['cycles'][$s['billing_cycle']]['adjust_pct'] . '%' : '' ?></dd>
      <dt>Session</dt><dd><?= month_name((int) $s['session_start_month']) ?> → <?= month_name($endM) ?></dd>
      <dt>Students</dt><dd><?= inr($s['contracted_students'], false) ?> agreed<?= $perStd && $s['student_basis'] === 'enrolled' ? ' · billed on students enrolled each session' : '' ?></dd>
    </dl>
    <?php if ($preview): ?>
      <div><b style="font-size:13.5px">Next receipts</b>
        <table class="simple-table" style="margin-top:6px"><tbody>
          <?php foreach ($preview as $p): ?>
            <tr><td class="nowrap"><?= d_fmt($p['start'], 'M Y') ?> – <?= d_fmt($p['end'], 'M Y') ?></td><td><?= esc($p['kind']) ?><?= $p['kind'] === 'Pro-rata' || $p['kind'] === 'Adjustment' ? ' · ' . $p['months'] . ' months' : '' ?></td><td style="text-align:right"><b><?= inr($p['total']) ?></b></td></tr>
          <?php endforeach ?>
        </tbody></table></div>
    <?php elseif ($s['status'] !== 'Active'): ?><div class="note red">Suspended: no receipts are created until the school is activated.</div><?php endif ?>
  </section>

  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>School &amp; logins</h2></div>
    <dl class="kv">
      <dt>Web name</dt><dd><?= esc($s['slug']) ?></dd>
      <dt>Login page</dt><dd><a class="linkbtn" href="<?= site_url('s/' . $s['slug']) ?>" target="_blank" rel="noopener"><?= esc(site_url('s/' . $s['slug'])) ?></a></dd>
      <dt>Phone</dt><dd><?= esc($s['phone'] ?? '—') ?></dd>
      <dt>Office email</dt><dd><?= esc($s['admin_email'] ?? '—') ?></dd>
      <dt>Address</dt><dd><?= esc($s['address'] ?? '—') ?></dd>
      <dt>Classes</dt><dd><?= (int) $counts['classes'] ?></dd>
    </dl>
    <div><b style="font-size:13.5px">School admins</b>
      <?php if (! $admins): ?><div class="empty" style="padding:14px">No school admin login yet.</div><?php endif ?>
      <div class="table-wrap"><table class="simple-table" style="margin-top:6px"><tbody>
        <?php foreach ($admins as $a): ?><tr><td><b><?= esc($a['name']) ?></b><div class="small muted"><?= esc($a['email'] ?: $a['username']) ?></div></td><td><?= esc($a['role']) ?></td><td><?= status_pill($a['status']) ?></td><td class="small muted"><?= $a['last_login_at'] ? 'Last in ' . d_fmt($a['last_login_at']) : 'Never signed in' ?></td>
          <td style="text-align:right"><?php if ($a['role_key'] === 'school_admin' && can('schools', 'edit')): ?><button type="button" class="btn btn-ghost btn-sm" data-reset='<?= esc(json_encode(['school_id' => (int) $s['id'], 'id' => (int) $a['id'], 'name' => $a['name'], 'login' => $a['email'] ?: $a['username'], 'status' => $a['status'], 'school' => $s['name']]), 'attr') ?>'><?= ic('key') ?>Reset password</button><?php endif ?></td></tr><?php endforeach ?>
      </tbody></table></div></div>
  </section>
</div>

<?php if (can('receipts')): ?>
<section class="card green">
  <div class="card-head"><span class="hic"><?= ic('receipt') ?></span><h2>Receipts<small><?= count($receipts) ?> created automatically</small></h2>
    <?php if (can('receipts', 'create') && $s['status'] === 'Active'): ?>
      <form class="inline-form" style="margin-left:auto" method="post" action="<?= site_url('super-admin/schools/' . $s['id'] . '/generate') ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= ic('refresh') ?>Create due receipts</button></form>
    <?php endif ?>
    <?php if (can('schools', 'edit') && array_filter($receipts, static fn ($r) => ! $r['paid_on'])): ?>
      <form class="inline-form" method="post" action="<?= site_url('super-admin/schools/' . $s['id'] . '/reprice') ?>" onsubmit="return confirm('Update every unpaid receipt of this school to the current package price? Paid receipts do not change.')"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit" title="After a package price change"><?= ic('rupee') ?>Re-price unpaid</button></form>
    <?php endif ?></div>
  <?php if (! $receipts): ?><div class="empty">No receipts yet. The first one is created on the school's first billing date.</div><?php else: ?>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>Receipt</th><th>Period</th><th>Kind</th><th>Due</th><th style="text-align:right">Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($receipts as $r): $st = \App\Libraries\Billing::status($r); ?>
      <tr><td><a class="linkbtn nowrap" href="<?= site_url('super-admin/receipts/' . $r['id']) ?>"><b><?= esc($r['receipt_no']) ?></b></a><div class="small muted"><?= esc($r['session']) ?></div><?php if (! empty($r['revised_at'])): ?><span class="pill orange" title="<?= esc($r['revision_note'] ?? '', 'attr') ?>" style="margin-top:3px">Revised <?= d_fmt($r['revised_at']) ?></span><?php endif ?></td>
        <td class="nowrap"><?= d_fmt($r['period_start'], 'M Y') ?> – <?= d_fmt($r['period_end'], 'M Y') ?></td><td><?= esc($r['kind']) ?></td><td class="nowrap"><?= d_fmt($r['due_on']) ?></td>
        <td style="text-align:right"><b><?= inr($r['total']) ?></b></td><td><?= status_pill($st) ?><?= $r['paid_on'] ? '<div class="small muted">' . d_fmt($r['paid_on']) . '</div>' : '' ?></td></tr>
    <?php endforeach ?>
  </tbody></table></div><?php endif ?>
</section>
<?php endif ?>

<?php if (can('services')): ?>
<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Extra services<small>Domain, hosting, design and other bills</small></h2>
    <?php if (can('services', 'create')): ?><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= site_url('super-admin/services/new?school=' . $s['id']) ?>"><?= ic('plus') ?>New bill</a><?php endif ?></div>
  <?php if ($subs): ?><div><b style="font-size:13.5px">Subscriptions</b><div class="table-wrap"><table class="simple-table" style="margin-top:6px"><tbody>
    <?php foreach ($subs as $x): ?><tr><td><b><?= esc($x['description']) ?></b><div class="small muted"><?= esc(\App\Libraries\ServiceBilling::cycleLabel($x['cycle'])) ?> · since <?= d_fmt($x['start_on']) ?></div></td>
      <td class="nowrap"><?= $x['status'] === 'Active' ? 'Next bill ' . d_fmt($x['next_bill_on']) : '' ?></td><td style="text-align:right"><b><?= inr(\App\Libraries\ServiceBilling::periodTotal($x)) ?></b></td><td><?= status_pill($x['status']) ?></td></tr><?php endforeach ?>
  </tbody></table></div></div><?php endif ?>
  <?php if (! $sbills && ! $subs): ?><div class="empty">No extra service bills yet.</div><?php elseif ($sbills): ?>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>Bill</th><th>Services</th><th>Due</th><th style="text-align:right">Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($sbills as $b): $st = \App\Libraries\ServiceBilling::status($b); ?>
      <tr><td><a class="linkbtn nowrap" href="<?= site_url('super-admin/services/bills/' . $b['id']) ?>"><b><?= esc($b['bill_no']) ?></b></a><div class="small muted"><?= d_fmt($b['issued_on']) ?></div></td><td class="small"><?= esc($b['items']) ?></td>
        <td class="nowrap"><?= d_fmt($b['due_on']) ?></td><td style="text-align:right"><b><?= inr($b['total']) ?></b></td><td><?= status_pill($st) ?></td></tr>
    <?php endforeach ?></tbody></table></div><?php endif ?>
</section>
<?php endif ?>

<div class="grid-2">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('grid') ?></span><h2>Module pages<small>Default page, or the school's own custom folder</small></h2></div>
    <form method="post" action="<?= site_url('super-admin/schools/' . $s['id'] . '/modules') ?>" style="display:flex;flex-direction:column;gap:12px">
      <?= csrf_field() ?>
      <table class="simple-table"><tbody>
        <?php foreach ($modules as $m): ?>
          <tr><td><b><?= esc($m['name']) ?></b><div class="small muted"><?= $m['mode'] === 'custom' ? 'schools/' . esc($s['slug']) . '/' . esc($m['module_key']) . '/' : 'modules/' . esc($m['module_key']) . '/' ?></div></td>
            <td style="text-align:right"><select name="mode[<?= $m['id'] ?>]" aria-label="<?= esc($m['name'], 'attr') ?> page" <?= can('modules', 'edit') ? '' : 'disabled' ?> style="min-height:38px;border-radius:10px;padding:0 8px">
              <option value="default" <?= $m['mode'] === 'default' ? 'selected' : '' ?>>Default</option><option value="custom" <?= $m['mode'] === 'custom' ? 'selected' : '' ?>>Custom</option></select></td></tr>
        <?php endforeach ?>
      </tbody></table>
      <?php if (can('modules', 'edit')): ?><button class="btn btn-brand" type="submit" style="align-self:flex-end">Save module pages</button><?php endif ?>
    </form>
  </section>

  <section class="card">
    <div class="card-head"><span class="hic" style="--soft:var(--gold-soft);--c:var(--brand)"><?= ic('cal') ?></span><h2>History</h2></div>
    <?php if (! $history): ?><div class="empty">No changes yet.</div><?php endif ?>
    <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:12px">
      <?php foreach ($history as $h): ?><li style="font-size:13.5px"><b><?= esc($h['note']) ?></b><div class="small muted"><?= d_fmt($h['created_at'], 'd M Y, h:i A') ?><?= $h['by_name'] ? ' · ' . esc($h['by_name']) : '' ?></div></li><?php endforeach ?>
    </ul>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('sa/_admin_reset') ?>
<script>document.addEventListener('click', function (e) { var b = e.target.closest('[data-reset]'); if (b) saResetAdmin(JSON.parse(b.dataset.reset)); });</script>
<?= $this->endSection() ?>
