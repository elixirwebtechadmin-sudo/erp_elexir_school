<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.sl-tiles{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.sl-tiles div{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:8px 13px;min-width:120px}
.sl-tiles small{display:block;font-size:11px;color:var(--muted);font-weight:700;text-transform:uppercase;letter-spacing:.04em}.sl-tiles b{font-size:17px}
.num{display:block;text-align:right;font-variant-numeric:tabular-nums}
</style>
<section class="page-head">
  <div><h1>Salary slips</h1><p>Find and print salary slips: choose the month, then print one, the ticked staff or everyone shown. Draft salaries print with a “DRAFT” label until they are locked in Monthly Salary. Staff can also open their own slips in their portal with their salary-slip password.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-brand" id="bAll"><?= ic('print') ?>Print all shown</button></div>
</section>
<div class="hr-bar">
  <select id="fMonth" aria-label="Salary month"><?php foreach ($months as $m): ?><option value="<?= $m['key'] ?>"<?= $month && $m['key'] === $month['key'] ? ' selected' : '' ?>><?= esc($m['label']) ?></option><?php endforeach ?></select>
  <select id="fSt" aria-label="Status"><option value="">All salaries</option><option value="paid">Paid</option><option value="locked">Locked (not paid yet)</option><option value="draft">Draft</option></select>
  <select id="fDept" aria-label="Department"><option value="">All departments</option></select>
</div>
<div class="sl-tiles" id="slTiles"></div>
<div id="slTable"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/hr') ?>, $ = function (s) { return document.querySelector(s); }, all = [];
  var SP = { paid: ['Paid', 'green'], locked: ['Locked', 'orange'], draft: ['Draft', ''] };
  var money = function (v) { return '<span class="num">' + (+v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span>'; };
  function print(ids) { window.open(BASE + '/payslips?month=' + $('#fMonth').value + (ids ? '&ids=' + ids.join(',') : '&status=' + $('#fSt').value), '_blank'); }
  var dt = new U.DataTable('#slTable', {
    title: 'Salary slips', filename: 'salary-slips', selectable: true, pageSize: 50, pageSizes: [25, 50, 100, 500], emptyText: 'No salary made for this month yet – make it in HR and Payroll → Monthly Salary.',
    columns: [
      { key: 'name', label: 'Staff', primary: true, sortable: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc([r.code, r.designation].filter(Boolean).join(' · ')) + '</div>'; } },
      { key: 'department', label: 'Department', sortable: true, render: function (r) { return esc(r.department || '—'); } },
      { key: 'paid_days', label: 'Paid days', sortable: true, render: function (r) { return '<span class="num">' + (+r.paid_days) + '</span>'; } },
      { key: 'gross', label: 'Gross', sortable: true, render: function (r) { return money(r.gross); } },
      { key: 'deductions', label: 'Deductions', sortable: true, render: function (r) { return money(r.deductions); } },
      { key: 'net', label: 'Net pay', sortable: true, render: function (r) { return '<b>' + money(r.net) + '</b>'; } },
      { key: 'status', label: 'Status', sortable: true, render: function (r) { var s = SP[r.status] || [r.status, '']; return '<span class="pill ' + s[1] + '">' + s[0] + '</span>' + (r.paid_on ? '<div class="iv-small iv-muted">' + INV.date(r.paid_on) + '</div>' : ''); } },
      { key: 'act', label: '', render: function () { return '<button type="button" class="btn btn-ghost" data-action="slip" style="padding:6px 10px">' + <?= $J(ic('print', 'width:14px;height:14px')) ?> + ' Slip</button>'; } }
    ],
    selectionActions: [{ label: 'Print slips of ticked', onClick: function (rows) { print(rows.map(function (r) { return r.id; })); } }],
    data: []
  });
  dt.on('action', function (e) { if (e.action === 'slip') print([e.row.id]); });
  function show() {
    var st = $('#fSt').value, dp = $('#fDept').value;
    var rows = all.filter(function (r) { return (!st || r.status === st) && (!dp || r.department === dp); });
    dt.setData(rows);
    var sum = function (k) { return rows.reduce(function (a, r) { return a + (+r[k] || 0); }, 0); };
    $('#slTiles').innerHTML = [['Staff', rows.length, false], ['Gross', sum('gross'), true], ['Deductions', sum('deductions'), true], ['Net pay', sum('net'), true], ['Paid', rows.filter(function (r) { return r.status === 'paid'; }).length, false]]
      .map(function (t) { return '<div><small>' + t[0] + '</small><b>' + (t[2] ? '₹' + t[1].toLocaleString('en-IN', { maximumFractionDigits: 2 }) : t[1]) + '</b></div>'; }).join('');
    $('#bAll').disabled = !rows.length;
  }
  function load() {
    var u = new URL(location.href); u.searchParams.set('month', $('#fMonth').value); history.replaceState(null, '', u);
    fetch(BASE + '/salary-slips/data?month=' + $('#fMonth').value, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      all = j.rows || [];
      var deps = all.map(function (r) { return r.department; }).filter(function (d, i, a) { return d && a.indexOf(d) === i; }).sort();
      var keep = $('#fDept').value;
      $('#fDept').innerHTML = '<option value="">All departments</option>' + deps.map(function (d) { return '<option' + (d === keep ? ' selected' : '') + '>' + esc(d) + '</option>'; }).join('');
      show();
    });
  }
  $('#bAll').onclick = function () {
    var rows = dt.filterFn ? dt.data.filter(dt.filterFn) : dt.data;
    if (!rows.length) return;
    print(rows.map(function (r) { return r.id; }));
  };
  $('#fMonth').onchange = load; $('#fSt').onchange = show; $('#fDept').onchange = show;
  load();
})();
</script>
<?= $this->endSection() ?>
