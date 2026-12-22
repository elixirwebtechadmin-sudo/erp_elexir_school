<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $st = $kind === 'student'; ?>
<style>
.ic-ph{width:34px;height:40px;border-radius:7px;object-fit:cover;background:var(--surface-2);display:grid;place-items:center;font-size:11px;font-weight:800;color:var(--muted)}
.ic-quick{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.ic-q{flex:1;min-width:220px;background:var(--surface);border:1.5px solid var(--line);border-radius:16px;padding:12px 14px;display:flex;justify-content:space-between;gap:10px;align-items:center}
.ic-q b{display:block;font-size:15px}.ic-q small{color:var(--muted);font-size:12.5px}
.ic-q.tr{border-color:color-mix(in srgb,var(--c-green) 45%,transparent)}
</style>
<section class="page-head">
  <div><h1><?= $st ? 'Student ID cards' : 'Staff ID cards' ?></h1><p><?= $st ? 'Students who use school transport get a transport card (its own colour, with bus and stop); the others get the regular card. Print them separately, all at once, or one student at a time.' : 'Print ID cards for all staff, a designation, or one person.' ?> Prints on an ID card printer (one card per page, front then back) or on A4 sheets. Standard card size 86 × 54 mm.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/idcards/design/' . $kind, 'attr') ?>"><?= ic('edit') ?>Card design</a></div>
</section>
<?php if ($st): ?>
<div class="ic-quick">
  <div class="ic-q tr"><span><b>Transport students</b><small id="cT">…</small></span><button type="button" class="btn btn-brand" data-quick="yes">Print transport cards</button></div>
  <div class="ic-q"><span><b>Without transport</b><small id="cN">…</small></span><button type="button" class="btn btn-brand" data-quick="no">Print regular cards</button></div>
</div>
<?php endif ?>
<section class="card blue" style="--ewt-dt-min:820px">
  <div class="iv-f" id="icF">
    <?php if ($st): ?>
    <div class="field"><select id="fClass" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fSection" aria-label="Section"><option value="">All sections</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>" data-c="<?= $s['class_id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fTransport" aria-label="Transport"><option value="">Transport &amp; without</option><option value="yes">Transport students</option><option value="no">Without transport</option></select></div>
    <?php else: ?>
    <div class="field"><select id="fDesignation" aria-label="Designation"><option value="">All designations</option><?php foreach ($designations as $d): ?><option><?= esc($d) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fDepartment" aria-label="Department"><option value="">All departments</option><?php foreach ($departments as $d): ?><option><?= esc($d) ?></option><?php endforeach ?></select></div>
    <?php endif ?>
    <div class="field"><select id="fPrinted" aria-label="Printed"><option value="">Printed &amp; not</option><option value="no">Not printed yet</option><option value="yes">Already printed</option></select></div>
    <div class="field"><select id="fPhoto" aria-label="Photo"><option value="">With &amp; without photo</option><option value="no">Photo missing</option></select></div>
    <div class="field" style="align-self:end"><button type="button" class="btn btn-brand" id="bAll">Print all shown</button></div>
  </div>
  <div id="icTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, KIND = <?= $J($kind) ?>, ST = KIND === 'student';
  var BASE = <?= $J($base . '/idcards/') ?>, UP = <?= $J(base_url('/')) ?>;
  var F = ST ? ['Class', 'Section', 'Transport', 'Printed', 'Photo'] : ['Designation', 'Department', 'Printed', 'Photo'];
  function params(extra) { var q = {}; F.forEach(function (k) { var v = $('#f' + k).value; if (v) q[k.toLowerCase()] = v; }); return Object.assign(q, extra || {}); }
  function qs(o) { return Object.keys(o).map(function (k) { return k + '=' + encodeURIComponent(o[k]); }).join('&'); }
  function openPrint(o) { window.open(BASE + 'print/' + KIND + '?' + qs(o), '_blank'); }
  var cols = [
    { key: 'photo', label: 'Photo', sortable: false, render: function (r) { return r.photo ? '<img class="ic-ph" src="' + UP + esc(r.photo) + '" alt="" loading="lazy">' : '<span class="ic-ph" title="No photo">—</span>'; } },
    { key: 'name', label: ST ? 'Student' : 'Staff', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(ST ? r.admission_no + (r.father ? ' · ' + r.father : '') : (r.code || '') + (r.department ? ' · ' + r.department : '')) + '</div>' + (r.photo ? '' : '<div class="iv-small" style="color:var(--c-orange)">Photo missing</div>'); } }
  ];
  if (ST) cols.push({ key: 'class', label: 'Class', render: function (r) { return esc(r['class']) + (r.roll ? '<div class="iv-small iv-muted">Roll ' + esc(r.roll) + '</div>' : ''); } },
    { key: 'transport', label: 'Card', render: function (r) { return r.transport ? '<span class="pill green">Transport</span><div class="iv-small iv-muted">' + esc([r.bus ? 'Bus ' + r.bus : '', r.stop].filter(Boolean).join(' · ') || 'No bus set') + '</div>' : '<span class="pill blue">Regular</span>'; } });
  else cols.push({ key: 'designation', label: 'Designation' });
  cols.push({ key: 'printed_at', label: 'Printed', render: function (r) { return r.printed_n ? INV.date(r.printed_at) + (r.printed_n > 1 ? '<div class="iv-small iv-muted">' + r.printed_n + ' times</div>' : '') : '<span class="iv-muted">Not yet</span>'; } },
    { key: 'x', label: '', sortable: false, render: function () { return '<button type="button" class="btn btn-ghost" data-action="print">Print</button>'; } });
  var dt = new U.DataTable('#icTable', { title: ST ? 'Student ID cards' : 'Staff ID cards', filename: 'id-cards', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#icF'), data: [], columns: cols,
    selectable: true, selectionActions: [{ label: 'Print selected', onClick: function (rows) { openPrint({ ids: rows.map(function (r) { return r.id; }).join(',') }); } }], searchPlaceholder: ST ? 'Search name, admission no., father…' : 'Search name, code…' });
  dt.on('action', function (e) { openPrint({ ids: e.row.id }); });
  function load() {
    fetch(BASE + 'list/' + KIND + '?' + qs(params()), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      dt.setData(j.rows);
      if (ST) { var t = j.rows.filter(function (r) { return r.transport; }).length; $('#cT').textContent = t + ' in this list'; $('#cN').textContent = (j.rows.length - t) + ' in this list'; }
    });
  }
  F.forEach(function (k) { $('#f' + k).onchange = function () { if (k === 'Class') { var c = $('#fClass').value; [].forEach.call($('#fSection').options, function (o) { o.hidden = c && o.dataset.c && o.dataset.c !== c; }); $('#fSection').value = ''; } load(); }; });
  $('#bAll').onclick = function () { openPrint(params()); };
  document.querySelectorAll('[data-quick]').forEach(function (b) { b.onclick = function () { openPrint(params({ transport: b.dataset.quick })); }; });
  load();
})();
</script>
<?= $this->endSection() ?>
