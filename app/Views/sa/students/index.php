<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Students</h1><p>Search every school. A permanent ID (EWT000123) or a yearly ID (SPS2627-0142) finds the student in any session.</p></div>
</section>
<section class="card green" style="--ewt-dt-min:760px">
  <form method="get" id="stForm" action="<?= site_url('super-admin/students') ?>" class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));align-items:end">
    <div class="field"><label for="q">Name, admission no. or ID</label><input id="q" name="q" value="<?= esc($q) ?>" placeholder="e.g. Aarav, SPS/2025/0001, EWT000012, SPS2627-0005"></div>
    <div class="field"><label for="school">School</label><select id="school" name="school"><option value="">All schools</option><?php foreach ($schools as $s): ?><option value="<?= $s['id'] ?>" <?= $schoolId === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="session">Session</label><select id="session" name="session"><?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= $session === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?></select></div>
    <div class="field"><button class="btn btn-brand" type="submit">Search</button></div>
  </form>
  <div id="stTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode(site_url('super-admin/students/')) ?>;
  var f = document.getElementById('stForm');
  var dt = new U.DataTable('#stTable', { title: 'Students', filename: 'students', pageSize: 25, pageSizes: [25, 50, 100], search: false,
    server: { url: <?= json_encode(site_url('super-admin/students/list')) ?>, params: function () { return { q: f.q.value.trim(), school: f.school.value, session: f.session.value }; } },
    emptyText: 'No students match. Try a permanent ID (EWT…) or a yearly ID to search every session.',
    onRowClick: function (r) { location.href = base + r.id; },
    columns: [
      { key: 'name', label: 'Student', primary: true, searchText: function (r) { return r.name + ' ' + r.uid + ' ' + r.student_yearly_id + ' ' + r.admission_no; },
        render: function (r) { return '<a class="linkbtn" href="' + base + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.uid) + ' · ' + esc(r.admission_no) + '</div>'; } },
      { key: 'student_yearly_id', label: 'Yearly ID', render: function (r) { return '<b class="nowrap">' + esc(r.student_yearly_id) + '</b><div class="small muted">' + esc(r.session) + '</div>'; } },
      { key: 'school', label: 'School', render: function (r) { return esc(r.school) + '<div class="small muted">' + esc(r.code) + '</div>'; } },
      { key: 'class_name', label: 'Class', render: function (r) { return 'Class ' + esc(r.class_name) + '-' + esc(r.section) + '<div class="small muted">Roll ' + r.roll_no + '</div>'; } },
      { key: 'attendance_pct', label: 'Attendance', type: 'number', hideOnMobile: true, render: function (r) { return r.attendance_pct === null ? '—' : (+r.attendance_pct).toFixed(0) + '%'; } },
      { key: 'status', label: 'Status', render: function (r) { return '<span class="pill ' + (r.status === 'Studying' ? 'green' : 'blue') + '">' + esc(r.status) + '</span>'; } }
    ] });
  f.addEventListener('submit', function (e) { e.preventDefault(); dt.reload(); });
  f.school.onchange = f.session.onchange = function () { dt.reload(); };
  var t; f.q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { dt.reload(); }, 400); });
})();
</script>
<?= $this->endSection() ?>
