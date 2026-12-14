<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<section class="page-head">
  <div><h1>Activity log</h1><p>Every sign-in and change by the Elexirweb team and school staff. Entries older than <?= \App\Libraries\ActivityLog::KEEP_DAYS ?> days are deleted automatically<?= $oldest ? ' (oldest kept: ' . d_fmt($oldest) . ')' : '' ?>.</p></div>
</section>
<section class="card blue" style="--ewt-dt-min:860px">
  <form method="get" id="logForm" class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,170px),1fr));align-items:end">
    <div class="field"><label for="scope">Who</label><select id="scope" name="scope">
      <option value="">Everyone</option><option value="team" <?= $scope === 'team' ? 'selected' : '' ?>>Elexirweb team</option>
      <?php foreach ($schools as $s): ?><option value="<?= $s['id'] ?>" <?= $scope === (string) $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?> staff</option><?php endforeach ?>
    </select></div>
    <div class="field"><label for="from">From</label><input id="from" name="from" type="date" value="<?= esc($from) ?>"></div>
    <div class="field"><label for="to">To</label><input id="to" name="to" type="date" value="<?= esc($to) ?>"></div>
    <div class="field"><button class="btn btn-brand" type="submit">Show</button></div>
  </form>
  <div id="logTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape;
  var f = document.getElementById('logForm');
  var dt = new U.DataTable('#logTable', { title: 'Activity log', filename: 'activity-log', pageSize: 25, pageSizes: [25, 50, 100], searchPlaceholder: 'Search person, action or details…',
    server: { url: <?= json_encode(site_url('super-admin/activity/list')) ?>, params: function () { return { scope: f.scope.value, from: f.from.value, to: f.to.value }; } },
    columns: [
      { key: 'created_at', label: 'When', type: 'date', render: function (r) { var d = new Date(r.created_at.replace(' ', 'T')); return '<span class="nowrap">' + d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' }) + '</span><div class="small muted">' + d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }) + '</div>'; } },
      { key: 'user_name', label: 'Who', primary: true, searchText: function (r) { return r.user_name + ' ' + r.role + ' ' + (r.school || 'Elexirweb'); },
        render: function (r) { return '<b>' + esc(r.user_name) + '</b><div class="small muted">' + esc(r.role) + ' · ' + (r.school ? esc(r.school) : 'Elexirweb team') + '</div>'; } },
      { key: 'action', label: 'Action', render: function (r) { var bad = /not done|Failed/.test(r.action); return '<span class="pill ' + (bad ? 'red' : /Signed/.test(r.action) ? 'blue' : 'green') + '">' + esc(r.action) + '</span>'; } },
      { key: 'details', label: 'Details', render: function (r) { return r.details ? esc(r.details) : '<span class="muted">—</span>'; } },
      { key: 'ip', label: 'IP / page', hideOnMobile: true, render: function (r) { return '<span class="small">' + esc(r.ip || '') + '</span><div class="small muted" style="word-break:break-all">' + esc(r.method + ' ' + r.path) + '</div>'; } }
    ] });
  f.addEventListener('submit', function (e) { e.preventDefault(); dt.reload(); });
  f.scope.onchange = function () { dt.reload(); };
})();
</script>
<?= $this->endSection() ?>
