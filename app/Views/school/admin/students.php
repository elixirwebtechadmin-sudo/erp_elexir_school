<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>All students</h1><p>Search by name, admission number or student ID. The list loads page by page, so it stays fast with any number of students.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/admission', 'attr') ?>"><?= ic('plus') ?>New admission</a></div>
</section>
<section class="card blue" style="--ewt-dt-min:820px">
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap">
    <div class="field" style="min-width:160px"><select id="fSes" aria-label="Session"><?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= $s['is_current'] ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:140px"><select id="fCls" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="stTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode($base . '/students/') ?>, $ = function (s) { return document.querySelector(s); };
  var dt = new U.DataTable('#stTable', { title: 'Students', filename: 'students', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no. or ID…',
    server: { url: <?= json_encode($base . '/students/list') ?>, params: function () { return { session: $('#fSes').value, class: $('#fCls').value }; } },
    onRowClick: function (r) { location.href = base + r.id; },
    columns: [
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<a class="linkbtn" href="' + base + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.gender) + '</div>'; } },
      { key: 'admission_no', label: 'Admission no.', render: function (r) { return '<b class="nowrap">' + esc(r.admission_no) + '</b><div class="small muted">' + esc(r.student_yearly_id) + '</div>'; } },
      { key: 'class_name', label: 'Class', render: function (r) { return 'Class ' + esc(r.class_name) + '-' + esc(r.section); } },
      { key: 'roll_no', label: 'Roll', type: 'number', hideOnMobile: true },
      { key: 'parent', label: 'Parent', sortable: false, render: function (r) { return r.parent ? esc(r.parent) + '<div class="small muted">' + esc(r.phone || '') + '</div>' : '<span class="muted">—</span>'; } },
      { key: 'status', label: 'Status', render: function (r) { return '<span class="pill ' + (r.status === 'Studying' ? 'green' : 'blue') + '">' + esc(r.status) + '</span>'; } }
    ] });
  $('#fSes').onchange = $('#fCls').onchange = function () { dt.reload(); };
})();
</script>
<?= $this->endSection() ?>
