<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.iv-seg{flex-wrap:wrap;width:auto!important;max-width:100%}
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.rg{overflow:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface);max-height:70vh}
.rg table{border-collapse:separate;border-spacing:0;font-size:12.5px;min-width:100%}
.rg th,.rg td{padding:7px 9px;border-bottom:1px solid var(--line);white-space:nowrap;text-align:right;font-variant-numeric:tabular-nums}
.rg th{position:sticky;top:0;background:var(--surface-2);font-size:11.5px;color:var(--muted);z-index:1}
.rg th:first-child,.rg td:first-child{text-align:left;position:sticky;left:0;background:var(--surface);z-index:2}.rg th:first-child{background:var(--surface-2);z-index:3}
.rg tfoot td{font-weight:800;background:var(--surface-2);position:sticky;bottom:0}
.rg .e{background:color-mix(in srgb,var(--c-green) 4%,transparent)}.rg .d{background:color-mix(in srgb,var(--c-red) 4%,transparent)}
.rp-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,260px),1fr));gap:12px}
.rp-card{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:14px;display:grid;gap:8px}.rp-card b{font-size:15px}.rp-card p{margin:0;font-size:13px;color:var(--muted)}
</style>
<section class="page-head">
  <div><h1>Salary report</h1><p>The month’s salary register with every head, each person’s salary through the session, and printable payslips and payment vouchers.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-ghost" id="bCsv"><?= ic('download') ?>Download register</button></div>
</section>
<div class="hr-bar">
  <select id="fMonth" aria-label="Salary month"><?php foreach ($months as $m): ?><option value="<?= $m['key'] ?>"<?= $month && $m['key'] === $month['key'] ? ' selected' : '' ?>><?= esc($m['label']) ?></option><?php endforeach ?></select>
  <select id="fSt" aria-label="Status"><option value="">All salaries</option><option value="paid">Paid</option><option value="locked">Locked</option><option value="draft">Draft</option></select>
  <select id="fDept" aria-label="Department"><option value="">All departments</option></select>
</div>
<div class="iv-seg" style="margin-bottom:12px"><label><input type="radio" name="tab" value="r" checked>Register</label><label><input type="radio" name="tab" value="s">One staff · whole session</label><label><input type="radio" name="tab" value="p">Payslips &amp; vouchers</label></div>
<div id="tR"><div class="rg" id="rGrid"></div></div>
<div id="tS" hidden>
  <div class="hr-bar"><select id="fUser" aria-label="Staff"><option value="">— Choose staff —</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
  <div class="rg" id="sGrid"></div>
</div>
<div id="tP" hidden>
  <div class="rp-cards">
    <div class="rp-card"><b>Payslips</b><p>One payslip per staff member for the month (two to a page), with earnings, deductions, loan balance and leave balance.</p><a class="btn btn-brand" id="pAll" target="_blank" href="#">Print payslips</a></div>
    <div class="rp-card"><b>Salary vouchers</b><p>Payment vouchers for salaries already paid, with voucher number, mode and signatures.</p><a class="btn btn-brand" id="pVou" target="_blank" href="#">Print vouchers</a></div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/hr') ?>, H = <?= $J($heads) ?>, $ = function (s) { return document.querySelector(s); }, data = null;
  var get = function (u) { return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  var n = function (v) { return (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var E = H.filter(function (h) { return h.type === 'earning'; }), D = H.filter(function (h) { return h.type === 'deduction'; });
  function rows() { var s = $('#fSt').value, dp = $('#fDept').value; return data ? data.rows.filter(function (r) { return (!s || r.status === s) && (!dp || r.department === dp); }) : []; }
  function table() {
    var R = rows(), cols = [['Staff', function (r) { return '<b>' + esc(r.name) + '</b> <span class="iv-muted">' + esc(r.employee_code || '') + '</span>'; }], ['Days', function (r) { return (+r.paid_days) + '/' + (+r.month_days); }]];
    var amt = function (r, f) { return r.lines.filter(f).reduce(function (a, l) { return a + l.amount; }, 0); };
    E.forEach(function (h) { cols.push([h.short_name, function (r) { return amt(r, function (l) { return l.head_id === h.id; }); }, 'e']); });
    cols.push(['Other +', function (r) { return amt(r, function (l) { return l.kind === 'earning' && !l.head_id; }); }, 'e'], ['GROSS', function (r) { return +r.gross; }, 'e']);
    D.forEach(function (h) { cols.push([h.short_name, function (r) { return amt(r, function (l) { return l.head_id === h.id; }); }, 'd']); });
    cols.push(['Other −', function (r) { return amt(r, function (l) { return l.kind === 'deduction' && !l.head_id; }); }, 'd'], ['Loans', function (r) { return +r.recoveries; }, 'd'], ['NET', function (r) { return +r.net; }], ['Status', function (r) { return r.status + (r.voucher_no ? ' · ' + r.voucher_no : ''); }]);
    var tot = cols.map(function () { return 0; });
    var body = R.map(function (r) { return '<tr>' + cols.map(function (c, i) { var v = c[1](r); if (typeof v === 'number') { tot[i] += v; v = v ? n(v) : '–'; } return '<td class="' + (c[2] || '') + '">' + v + '</td>'; }).join('') + '</tr>'; }).join('');
    $('#rGrid').innerHTML = R.length ? '<table><thead><tr>' + cols.map(function (c) { return '<th class="' + (c[2] || '') + '">' + esc(c[0]) + '</th>'; }).join('') + '</tr></thead><tbody>' + body + '</tbody><tfoot><tr>' +
      cols.map(function (c, i) { return '<td class="' + (c[2] || '') + '">' + (i === 0 ? 'Total · ' + R.length : i > 1 && typeof c[1](R[0]) === 'number' ? n(tot[i]) : '') + '</td>'; }).join('') + '</tr></tfoot></table>' : '<div class="iv-empty">No salary for this month.</div>';
    return { cols: cols, R: R, tot: tot };
  }
  function load() {
    var mk = $('#fMonth').value, u = new URL(location.href); u.searchParams.set('month', mk); history.replaceState(null, '', u);
    $('#pAll').href = BASE + '/payslips?month=' + mk; $('#pVou').href = BASE + '/payslips?kind=voucher&status=paid&month=' + mk;
    get(BASE + '/salary/data?month=' + mk).then(function (j) {
      data = j;
      var dp = $('#fDept'), cur = dp.value, ds = [];
      j.rows.forEach(function (r) { if (r.department && ds.indexOf(r.department) < 0) ds.push(r.department); });
      dp.innerHTML = '<option value="">All departments</option>' + ds.sort().map(function (d) { return '<option' + (d === cur ? ' selected' : '') + '>' + esc(d) + '</option>'; }).join('');
      table();
    });
  }
  $('#fMonth').onchange = load; $('#fSt').onchange = table; $('#fDept').onchange = table;
  $('#bCsv').onclick = function () {
    var t = table(); if (!t.R.length) return U.notify.info('Nothing to download.');
    var c = function (v) { v = String(v == null ? '' : v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
    var lines = [['Emp Code', 'Name', 'Designation'].concat(t.cols.slice(1).map(function (x) { return x[0]; })).map(c).join(',')];
    t.R.forEach(function (r) { lines.push([r.employee_code, r.name, r.designation].concat(t.cols.slice(1).map(function (x) { var v = x[1](r); return typeof v === 'number' ? v : String(v).replace(/<[^>]+>/g, ''); })).map(c).join(',')); });
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv' })); a.download = 'salary-register-' + $('#fMonth').value + '.csv'; a.click();
  };
  $('#fUser').onchange = function () {
    var u = this.value; if (!u) { $('#sGrid').innerHTML = ''; return; }
    get(BASE + '/report/staff?user=' + u).then(function (j) {
      var t = { g: 0, d: 0, l: 0, n: 0 };
      $('#sGrid').innerHTML = j.rows.length ? '<table><thead><tr><th>Month</th><th>Days paid</th><th>Unpaid</th><th>Gross</th><th>Deductions</th><th>Loans</th><th>Net</th><th>Paid</th></tr></thead><tbody>' + j.rows.map(function (r) {
        t.g += +r.gross; t.d += +r.deductions; t.l += +r.recoveries; t.n += +r.net;
        return '<tr><td>' + new Date(r.month + 'T00:00').toLocaleDateString('en-IN', { month: 'short', year: 'numeric' }) + '</td><td>' + (+r.paid_days) + '</td><td>' + (+r.lwp || '–') + '</td><td>' + n(r.gross) + '</td><td>' + n(r.deductions) + '</td><td>' + (+r.recoveries ? n(r.recoveries) : '–') + '</td><td><b>' + n(r.net) + '</b></td><td>' + (r.paid_on ? INV.date(r.paid_on) + ' · ' + esc(r.voucher_no) : r.status) + '</td></tr>';
      }).join('') + '</tbody><tfoot><tr><td>Total</td><td></td><td></td><td>' + n(t.g) + '</td><td>' + n(t.d) + '</td><td>' + n(t.l) + '</td><td>' + n(t.n) + '</td><td></td></tr></tfoot></table>' : '<div class="iv-empty">No salary made for this person in the session.</div>';
    });
  };
  document.querySelectorAll('input[name=tab]').forEach(function (r) { r.onchange = function () { ['r', 's', 'p'].forEach(function (k) { $('#t' + k.toUpperCase()).hidden = k !== r.value; }); }; });
  load();
})();
</script>
<?= $this->endSection() ?>
