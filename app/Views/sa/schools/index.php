<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php
$active = count(array_filter($rows, static fn ($r) => $r['status'] === 'Active'));
$out    = array_sum(array_column($rows, 'outstanding'));
?>
<section class="page-head">
  <div><h1>Schools</h1><p><?= count($rows) ?> schools · <?= $active ?> active. Each school has its own package, billing cycle and session start month.</p></div>
  <div class="page-actions"><?php if (can('schools', 'create')): ?><a class="btn btn-brand" href="<?= site_url('super-admin/schools/new') ?>"><?= ic('plus') ?>Add school</a><?php endif ?></div>
</section>

<section class="stats" aria-label="School totals">
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('building') ?></div></div><div class="stat-value"><?= $active ?></div><div class="stat-label">Active</div></article>
  <article class="stat red"><div class="stat-top"><div class="stat-icon"><?= ic('lock') ?></div></div><div class="stat-value"><?= count($rows) - $active ?></div><div class="stat-label">Suspended</div></article>
  <article class="stat green"><div class="stat-top"><div class="stat-icon"><?= ic('cap') ?></div></div><div class="stat-value"><?= inr(array_sum(array_column($rows, 'contracted_students')), false) ?></div><div class="stat-label">Students under contract</div></article>
  <article class="stat orange"><div class="stat-top"><div class="stat-icon"><?= ic('rupee') ?></div></div><div class="stat-value"><?= inr($out) ?></div><div class="stat-label">Unpaid receipts</div></article>
</section>

<section class="card blue" style="--ewt-dt-min:860px">
  <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>All schools<small>Search by name, code or city</small></h2>
    <div class="field right" style="min-width:160px"><select id="fStatus" aria-label="Filter by status"><option value="">All statuses</option><option>Active</option><option>Suspended</option></select></div></div>
  <div id="schoolTable"></div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode(site_url('super-admin/schools')) ?>, root = <?= json_encode(base_url()) ?>;
  var rows = <?= json_encode($rows, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var cyc = { monthly: 'Monthly', quarterly: 'Quarterly', half_yearly: 'Half-yearly', yearly: 'Yearly' };
  var mon = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function inr(n) { return '₹' + Math.round(n).toLocaleString('en-IN'); }
  var dt = new U.DataTable('#schoolTable', {
    title: 'Schools', filename: 'schools', pageSize: 10, pageSizes: [10, 25, 50], searchPlaceholder: 'Search school, code or city…', data: rows,
    onRowClick: function (r) { location.href = base + '/' + r.id; },
    columns: [
      { key: 'name', label: 'School', primary: true, searchText: function (r) { return r.name + ' ' + r.code + ' ' + r.city; },
        render: function (r) {
          var logo = r.logo_url ? '<img src="' + root + esc(r.logo_url) + '" alt="" style="width:38px;height:38px;border-radius:11px;object-fit:cover">' :
            '<span style="width:38px;height:38px;border-radius:11px;display:grid;place-items:center;font-weight:800;font-size:12px;color:#fff;background:' + esc(r.brand_color) + '">' + esc(r.code) + '</span>';
          return '<div style="display:flex;gap:10px;align-items:center">' + logo + '<div><a class="linkbtn" href="' + base + '/' + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.code) + ' · ' + esc(r.city) + '</div></div></div>';
        } },
      { key: 'package', label: 'Package', render: function (r) { return esc(r.package) + '<div class="small muted">' + (r.pricing_type === 'per_student' ? 'Per student' : 'Fixed') + '</div>'; } },
      { key: 'billing_cycle', label: 'Billing', render: function (r) { return cyc[r.billing_cycle] + '<div class="small muted">Session ' + mon[r.session_start_month] + ' start</div>'; } },
      { key: 'contracted_students', label: 'Students', type: 'number', hideOnMobile: true, render: function (r) { return (+r.contracted_students).toLocaleString('en-IN') + (r.student_basis === 'enrolled' ? '<div class="small muted">Billed on enrolled</div>' : ''); } },
      { key: 'joined_on', label: 'Joined', type: 'date', hideOnMobile: true, render: function (r) { return '<span class="nowrap">' + new Date(r.joined_on).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) + '</span>'; } },
      { key: 'outstanding', label: 'Unpaid', type: 'number', render: function (r) { return +r.outstanding ? '<b>' + inr(r.outstanding) + '</b>' + (+r.overdue ? '<div class="small" style="color:var(--c-red)">' + r.overdue + ' overdue</div>' : '') : '<span class="muted">—</span>'; } },
      { key: 'status', label: 'Status', render: function (r) { return '<span class="pill ' + (r.status === 'Active' ? 'green' : 'red') + '">' + r.status + '</span>'; } }
    ]
  });
  document.getElementById('fStatus').onchange = function () { var v = this.value; dt.setFilter(v ? function (r) { return r.status === v; } : null); };
})();
</script>
<?= $this->endSection() ?>
