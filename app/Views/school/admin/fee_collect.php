<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.mini-av{width:36px;height:36px;border-radius:50%;flex:0 0 auto;display:grid;place-items:center;font-weight:700;font-size:12px;color:#fff;background:var(--school);overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.st-cell{display:flex;gap:10px;align-items:center}
.due{color:var(--c-red);font-weight:700}.clear{color:var(--c-green);font-weight:600}
.ctag{font-size:10.5px;font-weight:700;padding:1px 6px;border-radius:99px;background:color-mix(in srgb,var(--c-green) 15%,transparent);color:var(--c-green);margin-left:4px}
</style>
<section class="page-head">
  <div><h1>Collect fee</h1><p>Search a student by name, admission number or a parent’s phone, then open their bill to take the fee.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/receipts', 'attr') ?>">Fee receipts</a><a class="btn btn-ghost" href="<?= esc($base . '/students?defaulters=1', 'attr') ?>">Fee due list</a></div>
</section>
<section class="card green">
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap">
    <div class="field" style="min-width:150px"><select id="fCls" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="fcTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, url = <?= json_encode($base . '/fees/student/') ?>, root = <?= json_encode(base_url()) ?>;
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var dt = new U.DataTable('#fcTable', { title: 'Students', filename: 'student-fees', pageSize: 25, pageSizes: [10, 25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., father, phone…',
    server: { url: <?= json_encode($base . '/fees/collect/list') ?>, params: function () { return { class: $('#fCls').value }; } },
    columns: [
      { key: 'name', label: 'Student', primary: true, render: function (r) {
          var av = r.photo_url ? '<img src="' + esc(root + r.photo_url) + '" alt="">' : esc((r.name.match(/\b\w/g) || []).slice(0, 2).join('').toUpperCase());
          return '<div class="st-cell"><span class="mini-av">' + av + '</span><span><a class="linkbtn" href="' + url + r.id + '"><b>' + esc(r.name) + '</b></a>' + (+r.concession_on ? '<span class="ctag">Concession</span>' : '') + '<div class="small muted">' + esc(r.admission_no || '') + '</div></span></div>'; },
        exportValue: function (r) { return r.name; } },
      { key: 'class_name', label: 'Class', render: function (r) { return '<span class="nowrap">' + esc(r.class_name + ' - ' + r.section) + '</span><div class="small muted">Roll ' + esc(r.roll_no || '—') + '</div>'; }, exportValue: function (r) { return r.class_name + '-' + r.section; } },
      { key: 'father_name', label: 'Father', hideOnMobile: true, sortable: false, render: function (r) { return esc(r.father_name || '—') + (r.father_phone ? '<div class="small muted">' + esc(r.father_phone) + '</div>' : ''); }, exportValue: function (r) { return r.father_name || ''; } },
      { key: 'total', label: 'Year’s fee', sortable: false, hideOnMobile: true, render: function (r) { return money(r.total); }, exportValue: function (r) { return r.total; } },
      { key: 'paid', label: 'Paid', sortable: false, render: function (r) { return money(r.paid); }, exportValue: function (r) { return r.paid; } },
      { key: 'due', label: 'Due today', render: function (r) { return +r.due > 0 ? '<span class="due">' + money(r.due) + '</span>' : '<span class="clear">Clear</span>'; }, exportValue: function (r) { return r.due; } },
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return '<a class="btn btn-brand" style="min-height:34px;padding:0 12px;font-size:12.5px" href="' + url + r.id + '">Collect</a>'; } }
    ] });
  $('#fCls').onchange = function () { dt.reload(); };
})();
</script>
<?= $this->endSection() ?>
