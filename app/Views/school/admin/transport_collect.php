<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}</style>
<section class="page-head">
  <div><h1>Collect transport fee</h1><p>Transport fee alone, with its own receipt (numbered …/T/…). To take transport together with school fees on one receipt, use Fee Management → Collect Fee.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/receipts?kind=transport', 'attr') ?>">Transport receipts</a><a class="btn btn-ghost" href="<?= esc($base . '/fees/collect', 'attr') ?>">Collect all fees</a></div>
</section>
<section class="card green">
  <div id="filters" style="display:flex;gap:8px;flex-wrap:wrap">
    <select id="fCls" class="dd" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select>
    <select id="fArea" class="dd" aria-label="Area"><option value="">All areas</option><?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>"><?= esc($a['name']) ?></option><?php endforeach ?></select>
    <select id="fPay" class="dd" aria-label="Payment"><option value="">Everyone</option><option value="due">Due till today</option><option value="paid">Fully paid</option></select>
  </div>
  <div id="tcTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/transport/') ?>;
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var dt = new U.DataTable('#tcTable', { title: 'Transport fee', filename: 'transport-fee', pageSize: 25, pageSizes: [10, 25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., father, phone…',
    server: { url: base + 'report/list', params: function () { return { class: $('#fCls').value, area: $('#fArea').value, pay: $('#fPay').value, status: '' }; } },
    columns: [
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<a class="linkbtn" href="' + base + 'collect/' + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.class_name + '-' + r.section) + ' · ' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'father_name', label: 'Father', sortable: false, hideOnMobile: true, render: function (r) { return esc(r.father_name || '—') + (r.father_phone ? '<div class="small muted">' + esc(r.father_phone) + '</div>' : ''); }, exportValue: function (r) { return r.father_name || ''; } },
      { key: 'area_name', label: 'Area', render: function (r) { return r.area_name ? esc(r.area_name) + (r.fee ? '<div class="small muted">' + money(r.fee) + ' a month</div>' : '') : '—'; }, exportValue: function (r) { return r.area_name || ''; } },
      { key: 'paid', label: 'Paid', sortable: false, render: function (r) { return money(r.paid); }, exportValue: function (r) { return r.paid; } },
      { key: 'due_now', label: 'Due today', render: function (r) { return +r.due_now > 0 ? '<b style="color:var(--c-red)">' + money(r.due_now) + '</b>' : '<span style="color:var(--c-green);font-weight:600">Clear</span>'; }, exportValue: function (r) { return r.due_now; } },
      { key: 'left_total', label: 'Left for the year', sortable: false, hideOnMobile: true, render: function (r) { return money(r.left_total); }, exportValue: function (r) { return r.left_total; } },
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return '<a class="btn btn-brand" style="min-height:34px;padding:0 12px;font-size:12.5px" href="' + base + 'collect/' + r.id + '">Collect</a>'; } }
    ] });
  ['#fCls', '#fArea', '#fPay'].forEach(function (s) { $(s).onchange = function () { dt.reload(); }; });
})();
</script>
<?= $this->endSection() ?>
