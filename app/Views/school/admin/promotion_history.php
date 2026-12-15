<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.bl{display:grid;gap:8px;margin-bottom:14px}
.bi{display:flex;gap:12px;align-items:center;flex-wrap:wrap;padding:10px 12px;border:1px solid var(--line);border-radius:14px;background:var(--surface)}
.bi .t{flex:1;min-width:0}.bi b{display:block;font-size:13.5px}.bi small{color:var(--muted);font-size:12px}
.bi .btn{min-height:32px;font-size:12.5px;padding:0 12px}
.fl{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.fl label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
#hTable .ewt-dt-tools{flex-wrap:wrap}
.htag{font-size:11px;font-weight:800;padding:2px 9px;border-radius:99px;white-space:nowrap}.htag.Promoted{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}
.htag.Detained{background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}.htag.Passed{background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue)}.htag.Left{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
.htag.undone{background:var(--surface-2);color:var(--muted);text-decoration:line-through}
</style>
<section class="page-head">
  <div><h1>Promotion history</h1><p>Every promotion, with the unpaid fees carried forward. Undo a student or a whole run if something was wrong; it works while the student has no fees paid, attendance or results in the new session.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/promotion', 'attr') ?>">Student promotion</a></div>
</section>
<?php if ($batches): ?>
<section class="card">
  <div class="card-head" style="margin-bottom:10px"><h2>Runs<small>each time you pressed “Move students”</small></h2></div>
  <div class="bl"><?php foreach ($batches as $b): ?>
    <div class="bi"><div class="t"><b><?= date('d M Y, h:i A', strtotime($b['at'])) ?> → <?= esc($b['to_label']) ?></b><small><?= (int) $b['n'] ?> student<?= (int) $b['n'] === 1 ? '' : 's' ?><?= (int) $b['live'] < (int) $b['n'] ? ' · ' . ((int) $b['n'] - (int) $b['live']) . ' undone' : '' ?><?= (float) $b['carried'] > 0 ? ' · ₹' . number_format((float) $b['carried'], 2) . ' fees carried' : '' ?> · by <?= esc($b['by_name'] ?? '—') ?></small></div>
      <button type="button" class="btn btn-ghost" data-show="<?= esc($b['batch'], 'attr') ?>">Show</button>
      <?php if ((int) $b['live']): ?><button type="button" class="btn btn-ghost" data-undob="<?= esc($b['batch'], 'attr') ?>" data-n="<?= (int) $b['live'] ?>" style="color:var(--c-red)">Undo run</button><?php endif ?></div>
  <?php endforeach ?></div>
</section>
<?php endif ?>
<section class="card" style="margin-top:16px">
  <div class="fl" id="filters">
    <label>What<select id="fA" class="dd"><option value="">All</option><option>Promoted</option><option>Detained</option><option>Passed out</option><option>Left</option></select></label>
    <label>Status<select id="fS" class="dd"><option value="">All</option><option value="live">Done</option><option value="undone">Undone</option></select></label>
    <label>Run<select id="fB" class="dd"><option value="">All runs</option><?php foreach ($batches as $b): ?><option value="<?= esc($b['batch'], 'attr') ?>"><?= date('d M, h:i A', strtotime($b['at'])) ?></option><?php endforeach ?></select></label>
  </div>
  <div id="hTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/promotion/') ?>;
  var dmy = function (d) { if (!d) return ''; var x = new Date(String(d).replace(' ', 'T')); return x.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }); };
  var dt = new U.DataTable('#hTable', { title: 'Promotion history', filename: 'promotion-history', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#filters'), searchPlaceholder: 'Student, admission no. or class…', emptyText: 'No promotions yet.',
    server: { url: base + 'history/data', params: function () { return { action: $('#fA').value, state: $('#fS').value, batch: $('#fB').value }; } },
    columns: [
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="small muted">' + esc(r.admission_no) + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'from_label', label: 'From', sortable: false, render: function (r) { return esc(r.from_session) + '<div class="small muted">Class ' + esc(r.from_label) + '</div>'; } },
      { key: 'action', label: 'What', sortable: false, render: function (r) { return '<span class="htag ' + (r.undone_at ? 'undone' : r.action.split(' ')[0]) + '">' + esc(r.action) + '</span>' + (r.undone_at ? '<div class="small muted">undone ' + dmy(r.undone_at) + '</div>' : ''); } },
      { key: 'to_label', label: 'Into', sortable: false, render: function (r) { return r.to_label ? esc(r.to_session) + '<div class="small muted">Class ' + esc(r.to_label) + '</div>' : '<span class="muted">—</span>'; } },
      { key: 'carried', label: 'Fees carried', render: function (r) { return +r.carried ? '<b>₹' + (+r.carried).toLocaleString('en-IN') + '</b>' : '<span class="muted">—</span>'; } },
      { key: 'created_at', label: 'On', render: function (r) { return dmy(r.created_at) + '<div class="small muted">' + esc(r.by_name || '') + '</div>'; } },
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return r.undone_at ? '' : '<button type="button" class="btn btn-ghost" data-action="undo" style="min-height:32px;padding:0 10px;font-size:12.5px">Undo</button>'; } }
    ] });
  ['#fA', '#fS', '#fB'].forEach(function (s) { $(s).onchange = function () { dt.page = 1; dt.reload(); }; });
  var undo = function (data, title, text) { U.confirm({ title: title, text: text, danger: true, confirmText: 'Undo' }).then(function (y) { if (!y) return;
    ewtPost(base + 'undo', data).then(function (j) { if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message, { duration: 7000 }); (j.failed || []).slice(0, 5).forEach(function (f) { U.notify.error(f, { duration: 9000 }); }); setTimeout(function () { location.reload(); }, 1500); }); }); };
  dt.on('action', function (e) { if (e.action === 'undo') undo({ id: e.row.id }, 'Undo ' + e.row.name + '’s promotion?', 'The new-session enrollment and its bills are removed and unpaid fees go back to the old session.'); });
  document.addEventListener('click', function (e) {
    var s = e.target.closest('[data-show]'), b = e.target.closest('[data-undob]');
    if (s) { $('#fB').value = s.dataset.show; dt.page = 1; dt.reload(); $('#hTable').scrollIntoView({ behavior: 'smooth' }); }
    if (b) undo({ batch: b.dataset.undob }, 'Undo this whole run (' + b.dataset.n + ' students)?', 'Each student goes back to their class in the old session, with unpaid fees back there. Students who already have fees paid, attendance or results in the new session are skipped.');
  });
  var bar = document.querySelector('#hTable .ewt-dt-tools'); if (bar) { var x = document.createElement('button'); x.type = 'button'; x.className = 'ewt-dt-tool'; x.textContent = 'Excel'; x.onclick = function () { dt.exportCSV(); }; bar.insertBefore(x, bar.firstChild); }
})();
</script>
<?= $this->endSection() ?>
