<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}</style>
<section class="page-head">
  <div><h1>Hostel students</h1><p>Who lives where: building, room, bed and room keys, with each student’s hostel fees this session. Switch to “Left” for past residents.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/hostel/allocate', 'attr') ?>"><?= ic('bed') ?>Allocate beds</a></div>
</section>
<section class="card purple">
  <div id="filters" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <select id="fSt" class="dd" aria-label="Status"><option value="Active">Living in hostel</option><option value="Left">Left</option><option value="Shifted">Shifted (old beds)</option></select>
    <select id="fB" class="dd" aria-label="Building"><option value="">All buildings</option><?php foreach ($buildings as $b): ?><option value="<?= $b['id'] ?>"><?= esc($b['name']) ?></option><?php endforeach ?></select>
    <select id="fCls" class="dd" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select>
    <select id="fG" class="dd" aria-label="Gender"><option value="">Boys &amp; girls</option><option value="Male">Boys</option><option value="Female">Girls</option></select>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" id="fDue" style="width:17px;height:17px"> Hostel fee due</label>
  </div>
  <div id="hsTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, feeUrl = <?= json_encode($base . '/fees/student/') ?>, alloc = <?= json_encode($base . '/hostel/allocate') ?>;
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var dmy = function (d) { return d ? String(d).slice(0, 10).split('-').reverse().join('-') : ''; };
  var sn = function (r) { return (dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1; };
  var dt = new U.DataTable('#hsTable', { title: 'Hostel students', filename: 'hostel-students', pageSize: 50, pageSizes: [25, 50, 100, 200], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., parent, room…',
    server: { url: <?= json_encode($base . '/hostel/students/list') ?>, params: function () { return { status: $('#fSt').value, building: $('#fB').value, class: $('#fCls').value, gender: $('#fG').value, due: $('#fDue').checked ? 1 : '' }; } },
    columns: [
      { key: 'sn', label: '#', sortable: false, render: function (r) { return '<span class="muted">' + sn(r) + '</span>'; }, exportValue: sn },
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="small muted">' + esc((r.class_name ? r.class_name + '-' + r.section + ' · ' : '') + (r.admission_no || '') + ' · ' + (r.gender || '')) + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'father_name', label: 'Parent', sortable: false, hideOnMobile: true, render: function (r) { return esc(r.father_name || '—') + (r.father_phone ? '<div class="small"><a class="linkbtn" href="tel:' + esc(r.father_phone) + '">' + esc(r.father_phone) + '</a></div>' : ''); }, exportValue: function (r) { return r.father_name || ''; } },
      { key: 'building', label: 'Room & bed', render: function (r) { return '<a class="linkbtn" href="' + alloc + '"><b>Room ' + esc(r.room_no) + ', bed ' + esc(r.bed_no) + '</b></a><div class="small muted">' + esc(r.building + (r.floor ? ' · ' + r.floor : '')) + '</div>'; }, exportValue: function (r) { return r.building + ' / ' + r.room_no + ' / ' + r.bed_no; } },
      { key: 'room_keys', label: 'Room keys', sortable: false, hideOnMobile: true, render: function (r) { return r.room_keys ? '<span class="small">🔑 ' + esc(r.room_keys) + '</span>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.room_keys || ''; } },
      { key: 'from_date', label: 'Dates', render: function (r) { return '<span class="nowrap">' + dmy(r.from_date) + (r.to_date ? ' – ' + dmy(r.to_date) : '') + '</span>'; }, exportValue: function (r) { return dmy(r.from_date) + (r.to_date ? ' - ' + dmy(r.to_date) : ''); } },
      { key: 'fee_total', label: 'Hostel fee', sortable: false, render: function (r) { return money(r.fee_total) + '<div class="small muted">' + money(r.fee_paid) + ' paid</div>'; }, exportValue: function (r) { return r.fee_total; } },
      { key: 'fee_due', label: 'Due today', render: function (r) { return +r.fee_due > 0 ? '<b style="color:var(--c-red)">' + money(r.fee_due) + '</b>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.fee_due; } },
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return r.enrollment_id ? '<a class="btn btn-ghost" style="min-height:32px;padding:0 10px;font-size:12px" href="' + feeUrl + r.enrollment_id + '">Fees</a>' : ''; } }
    ] });
  ['#fSt', '#fB', '#fCls', '#fG', '#fDue'].forEach(function (s) { $(s).onchange = function () { dt.reload(); }; });
})();
</script>
<?= $this->endSection() ?>
