<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$total = array_sum($counts);
$on    = (int) $school['online_admission'] === 1;
$wa    = 'https://wa.me/?text=' . rawurlencode('Admission form for ' . $school['name'] . ': ' . $publicUrl);
?>
<style>
.links{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:16px}
.link-card{display:flex;flex-direction:column;gap:10px}
.link-box{display:flex;gap:8px;align-items:center;background:var(--surface-2);border:1px solid var(--line);border-radius:12px;padding:6px 6px 6px 12px}
.link-box code{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px}
.st-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.st-tabs button{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 14px;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer;color:var(--muted);display:inline-flex;gap:6px;align-items:center}
.st-tabs button b{font-size:11px;padding:1px 7px;border-radius:99px;background:var(--surface-2);color:var(--ink)}
.st-tabs button.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}.st-tabs button.on b{background:rgba(255,255,255,.2);color:inherit}
.mini-av{width:36px;height:36px;border-radius:50%;flex:0 0 auto;display:grid;place-items:center;font-weight:700;font-size:12px;color:#fff;background:var(--school);overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.st-cell{display:flex;gap:10px;align-items:center}
.ra{display:flex;gap:4px;justify-content:flex-end}
</style>
<section class="page-head">
  <div><h1>Admission applications</h1><p>Forms filled by parents online or by staff at the office. They stay here until you grant admission into a class, or reject them.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($staffUrl, 'attr') ?>"><?= ic('plus') ?>New application</a></div>
</section>

<section class="links">
  <article class="card purple link-card">
    <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Parents’ link<small>Share with parents. No login needed. <?= $on ? '<span style="color:var(--c-green);font-weight:600">Open</span>' : '<span style="color:var(--c-red);font-weight:600">Closed</span>' ?></small></h2>
      <form method="post" action="<?= esc($base . '/applications/online', 'attr') ?>" class="right" data-confirm="<?= $on ? 'Parents who open the link see that admissions are not open online.' : 'Parents can fill the form again.' ?>" data-confirm-title="<?= $on ? 'Close' : 'Open' ?> the parents’ link?">
        <?= csrf_field() ?><input type="hidden" name="on" value="<?= $on ? 0 : 1 ?>"><button class="btn btn-ghost btn-sm" type="submit" style="color:var(<?= $on ? '--c-red' : '--c-green' ?>)"><?= $on ? 'Close link' : 'Open link' ?></button></form></div>
    <div class="link-box"><code id="pubUrl"><?= esc($publicUrl) ?></code>
      <button type="button" class="btn btn-ghost btn-sm" data-copy="pubUrl">Copy</button>
      <a class="btn btn-ghost btn-sm" href="<?= esc($wa, 'attr') ?>" target="_blank" rel="noopener">WhatsApp</a>
      <a class="btn btn-ghost btn-sm" href="<?= esc($publicUrl, 'attr') ?>" target="_blank" rel="noopener">Open</a></div>
    <span class="small muted">Parents get an application number and a private link to view and print what they sent.</span>
  </article>
  <article class="card blue link-card">
    <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Staff entry link<small>For the office team, after signing in</small></h2></div>
    <div class="link-box"><code id="staffUrl"><?= esc($staffUrl) ?></code>
      <button type="button" class="btn btn-ghost btn-sm" data-copy="staffUrl">Copy</button>
      <a class="btn btn-ghost btn-sm" href="<?= esc($staffUrl, 'attr') ?>">Open</a></div>
    <span class="small muted">Use it for walk-in parents. Staff can also edit, print, reject or grant admission.</span>
  </article>
</section>

<section class="card blue" style="--ewt-dt-min:860px">
  <div class="st-tabs" role="tablist" aria-label="Application status">
    <button type="button" class="on" data-st="" role="tab">All <b><?= $total ?></b></button>
    <button type="button" data-st="Pending" role="tab">Pending <b><?= (int) ($counts['Pending'] ?? 0) ?></b></button>
    <button type="button" data-st="Admitted" role="tab">Admitted <b><?= (int) ($counts['Admitted'] ?? 0) ?></b></button>
    <button type="button" data-st="Rejected" role="tab">Rejected <b><?= (int) ($counts['Rejected'] ?? 0) ?></b></button>
  </div>
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap">
    <div class="field" style="min-width:150px"><select id="fSes" aria-label="Academic year"><option value="">All years</option><?php foreach ($appSessions as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:140px"><select id="fCls" aria-label="Class"><option value="">All classes</option><?php foreach ($classesAll as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="apTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode($base . '/applications/') ?>, root = <?= json_encode(base_url()) ?>, $ = function (s) { return document.querySelector(s); }, st = '';
  var pill = { Pending: 'orange', Admitted: 'green', Rejected: 'red' };
  var svg = {
    edit: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>',
    print: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg>',
    go: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M20 6L9 17l-5-5"/></svg>'
  };
  var dt = new U.DataTable('#apTable', { title: 'Applications', filename: 'applications', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, application no., parent or mobile…',
    server: { url: base + 'list', params: function () { return { status: st, class: $('#fCls').value, session: $('#fSes').value }; } },
    columns: [
      { key: 'app_no', label: 'Application', render: function (r) { return '<a class="linkbtn" href="' + base + r.id + '"><b class="nowrap">' + esc(r.app_no) + '</b></a><div class="small muted">' + esc(String(r.created_at).slice(0, 10)) + ' · ' + (r.source === 'parent' ? 'by parent' : 'by staff') + '</div>'; } },
      { key: 'name', label: 'Student', primary: true, render: function (r) {
          var av = r.photo_url ? '<img src="' + esc(root + r.photo_url) + '" alt="">' : esc((r.name.match(/\b\w/g) || []).slice(0, 2).join('').toUpperCase());
          return '<div class="st-cell"><span class="mini-av">' + av + '</span><span><a class="linkbtn" href="' + base + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.gender) + ' · born ' + esc(r.dob) + '</div></span></div>'; } },
      { key: 'class_name', label: 'Seeking', render: function (r) { return 'Class ' + esc(r.class_name || '—') + '<div class="small muted">' + esc(r.session_label || '') + '</div>'; } },
      { key: 'father_name', label: 'Parent', sortable: false, hideOnMobile: true, render: function (r) { var n = r.father_name || r.mother_name, p = r.father_phone || r.mother_phone; return esc(n || '—') + '<div class="small muted">' + esc(p || '') + '</div>'; } },
      { key: 'status', label: 'Status', render: function (r) { return '<span class="pill ' + pill[r.status] + '">' + esc(r.status) + '</span>'; } },
      { key: 'id', label: 'Actions', sortable: false, render: function (r) {
          return '<div class="ra">' + (r.status === 'Pending' ? '<a class="act" href="' + base + r.id + '#admit" title="Grant admission" aria-label="Grant admission to ' + esc(r.name) + '" style="color:var(--c-green)">' + svg.go + '</a>' : '') +
            (r.status !== 'Admitted' ? '<a class="act" href="' + base + r.id + '/edit" title="Edit" aria-label="Edit ' + esc(r.app_no) + '">' + svg.edit + '</a>' : '') +
            '<a class="act" href="' + base + r.id + '/print" target="_blank" rel="noopener" title="Print form" aria-label="Print ' + esc(r.app_no) + '">' + svg.print + '</a></div>'; } }
    ] });
  $('#fSes').onchange = $('#fCls').onchange = function () { dt.reload(); };
  document.querySelectorAll('[data-st]').forEach(function (b) { b.onclick = function () { st = b.dataset.st; document.querySelectorAll('[data-st]').forEach(function (x) { x.classList.toggle('on', x === b); }); dt.reload(); }; });
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.onclick = function () { var t = document.getElementById(b.dataset.copy).textContent; (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { U.notify.success('Link copied.'); }, function () { U.prompt({ title: 'Copy this link', value: t, confirmText: 'Done' }); }); };
  });
})();
</script>
<?= $this->endSection() ?>
