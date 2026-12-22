<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.mx{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}.mx label{display:inline-flex;gap:6px;align-items:center;border:1px solid var(--line);border-radius:99px;padding:6px 12px;font-size:13px;cursor:pointer;background:var(--surface)}
.mx label:has(input:checked){border-color:var(--brand,#7a4f00);font-weight:700;background:color-mix(in srgb,var(--brand,#7a4f00) 9%,var(--surface))}
.mx input{width:16px;height:16px}
.rc-info{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}.rc-info span{background:var(--surface-2);border-radius:99px;padding:5px 11px;font-size:12.5px}
[hidden]{display:none!important}
</style>
<section class="page-head">
  <div><h1>Report cards</h1><p>Pick the report card and class, then print all, the ticked students, or one. Marks come from Marks Entry; grades, remarks and attendance from Co-Scholastic &amp; Remarks.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/exams/report-setup', 'attr') ?>"><?= ic('gear') ?>Setup</a><button type="button" class="btn btn-brand" id="bAll" disabled><?= ic('print') ?>Print all</button></div>
</section>
<div class="hr-bar">
  <select id="fType" aria-label="Report card"><?php foreach ($terms as $t): ?><option value="t<?= (int) $t['no'] ?>"><?= esc($t['name']) ?></option><?php endforeach ?><option value="final">Annual (all terms)</option><?php if ($monthly): ?><option value="monthly">Monthly tests</option><?php endif ?></select>
  <select id="fSec" aria-label="Class"><option value="">— Class —</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>"<?= (int) $s['id'] === $section ? ' selected' : '' ?>><?= esc($s['label']) ?></option><?php endforeach ?></select>
</div>
<div class="mx" id="fMon" hidden><?php foreach ($monthly as $m): ?><label><input type="checkbox" value="<?= $m['id'] ?>"> <?= esc($m['name']) ?></label><?php endforeach ?></div>
<div class="rc-info" id="rInfo"></div>
<div id="rTable"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/exams/report-cards') ?>, $ = function (s) { return document.querySelector(s); };
  function q() {
    var t = $('#fType').value, s = 'type=' + t + '&section=' + $('#fSec').value;
    if (t === 'monthly') s += '&exams=' + [].map.call(document.querySelectorAll('#fMon input:checked'), function (i) { return i.value; }).join(',');
    return s;
  }
  function print(ids) { window.open(BASE + '/print?' + q() + (ids ? '&ids=' + ids.join(',') : ''), '_blank'); }
  var dt = new U.DataTable($('#rTable'), {
    title: 'Students', filename: 'report-cards', selectable: true, emptyText: 'Choose the report card and class.',
    columns: [
      { key: 'roll', label: 'Roll', sortable: true },
      { key: 'name', label: 'Student', primary: true, sortable: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(r.admission_no || '') + '</div>'; } },
      { key: 'pct', label: '%', sortable: true, render: function (r) { return r.pct == null ? '<span class="iv-muted">—</span>' : (+r.pct).toFixed(2); } },
      { key: 'grade', label: 'Grade', sortable: true, render: function (r) { return r.grade ? '<b>' + esc(r.grade) + '</b>' : '—'; } },
      { key: 'rank', label: 'Rank', sortable: true, render: function (r) { return r.rank || '—'; } },
      { key: 'result', label: 'Result', render: function (r) { return r.result ? '<span style="color:' + (r.fail ? 'var(--c-red)' : 'var(--c-green)') + '">' + esc(r.result) + '</span>' : '—'; } },
      { key: 'missing', label: 'Marks missing', sortable: true, render: function (r) { return r.missing ? '<span style="color:var(--c-orange)">' + r.missing + ' subject(s)</span>' : '✓'; } },
      { key: 'act', label: '', render: function () { return '<button type="button" class="btn btn-ghost" data-action="print" style="padding:6px 10px">Print</button>'; } }
    ],
    selectionActions: [{ label: 'Print selected', onClick: function (rows) { print(rows.map(function (r) { return r.id; })); } }],
    data: []
  });
  dt.on('action', function (e) { if (e.action === 'print') print([e.row.id]); });
  function load() {
    $('#fMon').hidden = $('#fType').value !== 'monthly';
    var u = new URL(location.href); u.searchParams.set('section', $('#fSec').value); history.replaceState(null, '', u);
    $('#bAll').disabled = true; $('#rInfo').innerHTML = '';
    if (!$('#fSec').value) return dt.setData([]);
    if ($('#fType').value === 'monthly' && !document.querySelector('#fMon input:checked')) { dt.setData([]); $('#rInfo').innerHTML = '<span>Tick the monthly tests to include.</span>'; return; }
    fetch(BASE + '/list?' + q(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) return U.notify.error(j.error);
      dt.setData(j.rows); $('#bAll').disabled = !j.rows.length;
      var ex = Object.keys(j.cols).map(function (k) { return j.cols[k].join(' + '); }).filter(Boolean);
      var miss = j.rows.filter(function (r) { return r.missing; }).length;
      $('#rInfo').innerHTML = '<span>' + j.rows.length + ' students · ' + j.subjects + ' subjects</span>' + (ex.length ? ex.map(function (e) { return '<span>' + esc(e) + '</span>'; }).join('') : '<span style="color:var(--c-red)">No exams in this term — set them in Report Card Setup</span>') +
        (miss ? '<span style="color:var(--c-orange)">' + miss + ' with marks missing</span>' : '') +
        (j.pending.length ? '<span style="color:var(--c-red)" title="' + esc(j.pending.join(', ')) + '">Not final submitted (left out): ' + esc(j.pending.slice(0, 6).join(', ')) + (j.pending.length > 6 ? ' +' + (j.pending.length - 6) + ' more' : '') + '</span>' : '<span style="color:var(--c-green)">All marks final submitted ✓</span>');
    });
  }
  $('#bAll').onclick = function () { print(null); };
  $('#fType').onchange = load; $('#fSec').onchange = load; $('#fMon').onchange = load;
  load();
})();
</script>
<?= $this->endSection() ?>
