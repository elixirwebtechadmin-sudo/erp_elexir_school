<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Activity log</h1><p>Sign-ins and changes by your school’s staff. Entries are kept for <?= \App\Libraries\ActivityLog::KEEP_DAYS ?> days, then deleted automatically.</p></div>
</section>
<section class="card blue" style="--ewt-dt-min:720px"><div id="logTable"></div></section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape;
  new U.DataTable('#logTable', { title: 'Activity log', filename: 'activity-log', pageSize: 25, pageSizes: [25, 50, 100], searchPlaceholder: 'Search person, action or details…',
    server: { url: <?= json_encode($base . '/activity/list') ?> },
    columns: [
      { key: 'created_at', label: 'When', render: function (r) { var d = new Date(r.created_at.replace(' ', 'T')); return '<span class="nowrap">' + d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' }) + '</span><div class="small muted">' + d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }) + '</div>'; } },
      { key: 'user_name', label: 'Who', primary: true, render: function (r) { return '<b>' + esc(r.user_name) + '</b><div class="small muted">' + esc(r.role) + '</div>'; } },
      { key: 'action', label: 'Action', render: function (r) { return '<span class="pill ' + (/not done|Failed/.test(r.action) ? 'red' : /Signed/.test(r.action) ? 'blue' : 'green') + '">' + esc(r.action) + '</span>'; } },
      { key: 'details', label: 'Details', sortable: false, render: function (r) { return r.details ? esc(r.details) : '<span class="muted">—</span>'; } },
      { key: 'ip', label: 'IP', sortable: false, hideOnMobile: true }
    ] });
})();
</script>
<?= $this->endSection() ?>
