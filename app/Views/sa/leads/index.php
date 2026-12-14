<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php
$count = array_count_values(array_column($rows, 'stage'));
$today = date('Y-m-d');
$dueFU = count(array_filter($rows, static fn ($r) => $r['follow_up_on'] && $r['follow_up_on'] <= $today && ! in_array($r['stage'], ['Won', 'Lost'], true)));
$sc    = ['New' => 'blue', 'Contacted' => 'blue', 'Demo Scheduled' => 'purple', 'Proposal Sent' => 'orange', 'Negotiation' => 'orange', 'Won' => 'green', 'Lost' => 'red'];
?>
<section class="page-head">
  <div><h1>Leads</h1><p><?= $seesAll ? 'All leads from the sales team.' : 'Your leads.' ?> <?= $dueFU ? '<b>' . $dueFU . ' follow-up' . ($dueFU > 1 ? 's' : '') . ' due today or earlier.</b>' : '' ?></p></div>
  <div class="page-actions"><?php if (can('leads', 'create')): ?><button class="btn btn-brand" data-open="leadModal"><?= ic('plus') ?>New lead</button><?php endif ?></div>
</section>

<section style="display:flex;gap:8px;flex-wrap:wrap" aria-label="Filter by stage">
  <button type="button" class="btn btn-ghost btn-sm stage-btn" data-stage="" aria-pressed="true">All <b><?= count($rows) ?></b></button>
  <button type="button" class="btn btn-ghost btn-sm stage-btn" data-stage="__due" aria-pressed="false">Follow-up due <b><?= $dueFU ?></b></button>
  <?php foreach ($stages as $st): ?><button type="button" class="btn btn-ghost btn-sm stage-btn" data-stage="<?= esc($st, 'attr') ?>" aria-pressed="false"><span class="pill <?= $sc[$st] ?>" style="padding:2px 8px"><?= $st ?></span> <b><?= (int) ($count[$st] ?? 0) ?></b></button><?php endforeach ?>
</section>

<section class="card purple" style="--ewt-dt-min:820px">
  <div class="card-head"><span class="hic"><?= ic('target') ?></span><h2>Pipeline</h2></div>
  <div id="leadTable"></div>
</section>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php if (can('leads', 'create')): ?>
<div class="modal" id="leadModal" role="dialog" aria-modal="true" aria-labelledby="lmTitle">
  <form class="sheet" method="post" action="<?= site_url('super-admin/leads') ?>">
    <?= csrf_field() ?>
    <div class="sheet-head"><h2 id="lmTitle">New lead</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <?= view('sa/leads/_fields', ['lead' => null, 'sources' => $sources, 'packages' => $packages, 'owners' => $owners, 'seesAll' => $seesAll, 'me' => $me]) ?>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Add lead</button></div>
  </form>
</div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode(site_url('super-admin/leads/')) ?>, today = <?= json_encode($today) ?>;
  var sc = <?= json_encode($sc) ?>;
  var dt = new U.DataTable('#leadTable', { title: 'Leads', filename: 'leads', pageSize: 10, pageSizes: [10, 25, 50], searchPlaceholder: 'Search school, contact, city or phone…',
    data: <?= json_encode($rows, JSON_HEX_TAG | JSON_HEX_AMP) ?>, onRowClick: function (r) { location.href = base + r.id; },
    columns: [
      { key: 'school_name', label: 'School', primary: true, searchText: function (r) { return r.school_name + ' ' + r.contact_name + ' ' + r.city + ' ' + r.phone; },
        render: function (r) { return '<a class="linkbtn" href="' + base + r.id + '"><b>' + esc(r.school_name) + '</b></a><div class="small muted">' + esc(r.city) + (r.students ? ' · ' + (+r.students).toLocaleString('en-IN') + ' students' : '') + '</div>'; } },
      { key: 'contact_name', label: 'Contact', render: function (r) { return esc(r.contact_name) + '<div class="small muted">' + esc(r.phone) + '</div>'; } },
      { key: 'package', label: 'Interested in', hideOnMobile: true, render: function (r) { return r.package ? esc(r.package) : '<span class="muted">—</span>'; } },
      { key: 'owner', label: 'Owner', hideOnMobile: true, render: function (r) { return esc(r.owner) + '<div class="small muted">' + esc(r.source) + '</div>'; } },
      { key: 'follow_up_on', label: 'Follow-up', type: 'date', render: function (r) {
        if (!r.follow_up_on) return '<span class="muted">—</span>';
        var late = r.follow_up_on <= today && r.stage !== 'Won' && r.stage !== 'Lost';
        return '<span class="nowrap"' + (late ? ' style="color:var(--c-red);font-weight:600"' : '') + '>' + new Date(r.follow_up_on).toLocaleDateString('en-IN', { day: '2-digit', month: 'short' }) + (r.follow_up_on === today ? ' (today)' : '') + '</span>'; } },
      { key: 'stage', label: 'Stage', render: function (r) { return '<span class="pill ' + sc[r.stage] + '">' + r.stage + '</span>' + (r.school_id ? '<div class="small muted">Onboarded</div>' : ''); } }
    ] });
  document.querySelectorAll('.stage-btn').forEach(function (b) {
    b.onclick = function () {
      document.querySelectorAll('.stage-btn').forEach(function (x) { x.setAttribute('aria-pressed', x === b); x.classList.toggle('btn-brand', x === b); x.classList.toggle('btn-ghost', x !== b); });
      var s = b.dataset.stage;
      dt.setFilter(!s ? null : s === '__due' ? function (r) { return r.follow_up_on && r.follow_up_on <= today && r.stage !== 'Won' && r.stage !== 'Lost'; } : function (r) { return r.stage === s; });
    };
  });
  <?php if ($openNew && can('leads', 'create')): ?>openModal('leadModal');<?php endif ?>
  <?php if (session('errors') && can('leads', 'create')): ?>openModal('leadModal');<?php endif ?>
})();
</script>
<?= $this->endSection() ?>
