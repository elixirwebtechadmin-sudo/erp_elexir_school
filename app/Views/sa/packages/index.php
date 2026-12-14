<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php $colors = ['blue', 'green', 'orange', 'purple', 'red']; ?>
<section class="page-head">
  <div><h1>Packages &amp; billing</h1><p>Fixed yearly price or a rate per student. Each package says which billing cycles are allowed and the discount or extra for each.</p></div>
  <div class="page-actions"><?php if (can('packages', 'create')): ?><a class="btn btn-brand" href="<?= site_url('super-admin/packages/new') ?>"><?= ic('plus') ?>New package</a><?php endif ?></div>
</section>

<section style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:18px">
  <?php foreach ($packages as $i => $p): $ps = $p['pricing_type'] === 'per_student'; ?>
    <article class="card <?= $colors[$i % 5] ?>" style="gap:12px;<?= $p['is_active'] ? '' : 'opacity:.6' ?>">
      <div class="card-head"><span class="hic"><?= ic('layers') ?></span><h2><?= esc($p['name']) ?><small><?= $ps ? 'Per student' : 'Fixed price' ?><?= $p['is_active'] ? '' : ' · hidden' ?></small></h2></div>
      <div><b style="font-size:24px"><?= $ps ? inr($p['rate_per_student']) : inr($p['annual_price']) ?></b> <span class="muted small"><?= $ps ? 'per student / year · min ' . (int) $p['min_students'] : 'per year' . ($p['student_limit'] ? ' · up to ' . inr($p['student_limit'], false) . ' students' : ' · no student limit') ?></span></div>
      <p class="small muted" style="margin:0"><?= esc($p['features'] ?? '') ?></p>
      <div style="display:flex;flex-wrap:wrap;gap:6px">
        <?php foreach (\App\Libraries\Billing::CYCLES as $k => $c): $cy = $p['cycles'][$k] ?? null; if (! $cy || ! $cy['allowed']) continue; ?>
          <span class="pill blue" style="font-size:11px"><?= $c['label'] ?><?= (float) $cy['adjust_pct'] ? ' ' . ((float) $cy['adjust_pct'] > 0 ? '+' : '') . (float) $cy['adjust_pct'] . '%' : '' ?></span>
        <?php endforeach ?>
      </div>
      <div class="small"><b><?= (int) $p['active_schools'] ?></b> active school<?= $p['active_schools'] == 1 ? '' : 's' ?><?= $p['schools'] > $p['active_schools'] ? ' · ' . ($p['schools'] - $p['active_schools']) . ' suspended' : '' ?></div>
      <?php if (can('packages', 'edit')): ?>
      <div class="row-actions" style="justify-content:flex-start">
        <a class="btn btn-ghost btn-sm" href="<?= site_url('super-admin/packages/' . $p['id'] . '/edit') ?>"><?= ic('edit') ?>Edit</a>
        <form class="inline-form" method="post" action="<?= site_url('super-admin/packages/' . $p['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= $p['is_active'] ? 'Hide' : 'Show' ?></button></form>
      </div>
      <?php endif ?>
    </article>
  <?php endforeach ?>
</section>

<section class="card green">
  <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Price calculator<small>What a school pays per cycle</small></h2></div>
  <div class="form-grid">
    <div class="field"><label for="cPkg">Package</label><select id="cPkg"><?php foreach ($packages as $p): if (! $p['is_active']) continue; ?><option value="<?= $p['id'] ?>"><?= esc($p['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="cStd">Students</label><input id="cStd" type="number" min="0" value="500"></div>
  </div>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>Cycle</th><th>Receipts a year</th><th style="text-align:right">Per receipt (excl. GST)</th><th style="text-align:right">With GST</th><th style="text-align:right">Per year with GST</th></tr></thead><tbody id="cBody"></tbody></table></div>
</section>

<?php if (can('schools')): ?>
<section class="card blue" style="--ewt-dt-min:720px">
  <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>Schools by package</h2>
    <div class="field right" style="min-width:180px"><select id="spPkg" aria-label="Package"><option value="">All packages</option><?php foreach ($packages as $p): ?><option value="<?= $p['id'] ?>"><?= esc($p['name']) ?></option><?php endforeach ?></select></div></div>
  <div id="spTable"></div>
</section>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var quoteUrl = <?= json_encode(site_url('super-admin/schools/quote')) ?>, canQuote = <?= can('schools') ? 'true' : 'false' ?>;
  var cyc = { monthly: ['Monthly', 12], quarterly: ['Quarterly', 4], half_yearly: ['Half-yearly', 2], yearly: ['Yearly', 1] };
  function inr(n) { return '₹' + Math.round(n).toLocaleString('en-IN'); }
  function calc() {
    if (!canQuote) { $('#cBody').innerHTML = '<tr><td colspan="5" class="muted">The calculator needs access to Schools.</td></tr>'; return; }
    fetch(quoteUrl + '?package_id=' + $('#cPkg').value + '&cycle=yearly&students=' + ($('#cStd').value || 0)).then(function (r) { return r.json(); }).then(function (d) {
      $('#cBody').innerHTML = Object.keys(cyc).map(function (k) {
        var q = d.cycles[k];
        if (!q.allowed) return '<tr><td>' + cyc[k][0] + '</td><td colspan="4" class="muted">Not offered on this package</td></tr>';
        return '<tr><td><b>' + cyc[k][0] + '</b>' + (q.adjust_pct ? ' <span class="small muted">' + (q.adjust_pct > 0 ? '+' : '') + q.adjust_pct + '%</span>' : '') + '</td><td>' + cyc[k][1] + '</td><td style="text-align:right">' + inr(q.amount) + '</td><td style="text-align:right"><b>' + inr(q.total) + '</b></td><td style="text-align:right">' + inr(q.total * cyc[k][1]) + '</td></tr>';
      }).join('');
    });
  }
  $('#cPkg').onchange = calc; $('#cStd').oninput = calc; calc();
  var cl = { monthly: 'Monthly', quarterly: 'Quarterly', half_yearly: 'Half-yearly', yearly: 'Yearly' };
  if (!document.getElementById('spTable')) return;
  var sp = new U.DataTable('#spTable', { title: 'Schools by package', filename: 'schools-by-package', pageSize: 10,
    server: { url: <?= json_encode(site_url('super-admin/schools/list')) ?>, params: function () { return { package: $('#spPkg').value }; } },
    columns: [
      { key: 'name', label: 'School', primary: true, render: function (r) { return '<a class="linkbtn" href="' + <?= json_encode(site_url('super-admin/schools/')) ?> + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.code) + ' · ' + esc(r.city) + '</div>'; } },
      { key: 'package', label: 'Package' },
      { key: 'billing_cycle', label: 'Cycle', render: function (r) { return cl[r.billing_cycle]; } },
      { key: 'contracted_students', label: 'Students', type: 'number', render: function (r) { return (+r.contracted_students).toLocaleString('en-IN') + (r.student_basis === 'enrolled' ? ' <span class="small muted">(enrolled)</span>' : ''); } },
      { key: 'status', label: 'Status', render: function (r) { return '<span class="pill ' + (r.status === 'Active' ? 'green' : 'red') + '">' + r.status + '</span>'; } }
    ] });
  $('#spPkg').onchange = function () { sp.reload(); };
})();
</script>
<?= $this->endSection() ?>
