<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,190px),1fr));gap:10px;margin-bottom:16px}
.tile{border:1px solid var(--line);border-radius:14px;padding:12px 14px;background:var(--surface-2);cursor:pointer;text-align:left;color:var(--ink);font:inherit}
.tile.on{border-color:var(--school);box-shadow:0 0 0 2px color-mix(in srgb,var(--school) 25%,transparent)}
.tile small{display:block;color:var(--muted);font-size:12px}
.tile b{display:block;font-size:18px;margin-top:4px}
</style>
<?php $sum = array_sum(array_column($totals, 'amount')); $cnt = array_sum(array_column($totals, 'students')); ?>
<section class="page-head">
  <div><h1>Concession report</h1><p>Students getting a concession this session, with how much it comes to. Fees changed for one student with a remark are included too.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/concession', 'attr') ?>">Student concession</a></div>
</section>
<section class="card purple">
  <div class="tiles">
    <button type="button" class="tile on" data-t=""><small>All types</small><b><?= inr($sum) ?></b><small><?= $cnt ?> students</small></button>
    <?php foreach ($totals as $t): ?><button type="button" class="tile" data-t="<?= $t['id'] ?>"><small><?= esc($t['name']) ?></small><b><?= inr($t['amount']) ?></b><small><?= (int) $t['students'] ?> student<?= (int) $t['students'] === 1 ? '' : 's' ?></small></button><?php endforeach ?>
  </div>
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap">
    <div class="field" style="min-width:150px"><select id="fCls" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:170px"><select id="fType" aria-label="Concession type"><option value="">All concession types</option><?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>"><?= esc($t['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="crTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, url = <?= json_encode($base . '/fees/student/') ?>;
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var sn = function (r) { return (dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1; };
  var dt = new U.DataTable('#crTable', { title: 'Concession report', filename: 'concession-report', pageSize: 50, pageSizes: [25, 50, 100, 200], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., father…',
    server: { url: <?= json_encode($base . '/fees/concession-report/list') ?>, params: function () { return { class: $('#fCls').value, type: $('#fType').value }; } },
    columns: [
      { key: 'sn', label: '#', sortable: false, render: function (r) { return '<span class="muted">' + sn(r) + '</span>'; }, exportValue: sn },
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<a class="linkbtn" href="' + url + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'class_name', label: 'Class', render: function (r) { return '<span class="nowrap">' + esc(r.class_name + ' - ' + r.section) + '</span>'; }, exportValue: function (r) { return r.class_name + '-' + r.section; } },
      { key: 'father_name', label: 'Father', hideOnMobile: true, render: function (r) { return esc(r.father_name || '—'); }, exportValue: function (r) { return r.father_name || ''; } },
      { key: 'type_name', label: 'Type', sortable: false, render: function (r) { return r.type_name ? '<b>' + esc(r.type_name) + '</b>' : '<span class="muted">Custom</span>'; }, exportValue: function (r) { return r.type_name || 'Custom'; } },
      { key: 'total', label: 'Total fee', sortable: false, render: function (r) { return '<span class="nowrap">' + money(r.total) + '</span>'; }, exportValue: function (r) { return r.total; } },
      { key: 'concession', label: 'Concession', render: function (r) { return '<b class="nowrap" style="color:var(--c-green)">' + money(r.concession) + '</b>'; }, exportValue: function (r) { return r.concession; } },
      { key: 'remarks', label: 'Remarks', sortable: false, hideOnMobile: true, render: function (r) { return r.remarks ? esc(r.remarks) : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.remarks || ''; } }
    ] });
  $('#fCls').onchange = $('#fType').onchange = function () { dt.reload(); };
  document.querySelectorAll('[data-t]').forEach(function (t) { t.onclick = function () { $('#fType').value = t.dataset.t; document.querySelectorAll('[data-t]').forEach(function (x) { x.classList.toggle('on', x === t); }); dt.reload(); }; });
  $('#fType').addEventListener('change', function () { document.querySelectorAll('[data-t]').forEach(function (x) { x.classList.toggle('on', x.dataset.t === $('#fType').value); }); });
})();
</script>
<?= $this->endSection() ?>
