<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $mn = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']; ?>
<style>
.tiles{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(max-width:1000px){.tiles{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:560px){.tiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tile{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2)}
.tile small{display:block;color:var(--muted);font-size:11.5px;font-weight:600}.tile b{display:block;font-size:18px;margin-top:2px}
.tile.red b{color:var(--c-red)}.tile.green b{color:var(--c-green)}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.fl{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.ms{font-size:11.5px;line-height:1.35;max-width:180px}
.st-off{font-size:11px;font-weight:700;padding:1px 7px;border-radius:99px;background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
</style>
<section class="page-head">
  <div><h1>Transport students</h1><p>Everyone given transport this session, with area, months, buses and fees. Filter by month, paid or unpaid, and number of months; the totals cover everyone matching.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/assign', 'attr') ?>">Assign students</a><a class="btn btn-brand" href="<?= esc($base . '/transport/collect', 'attr') ?>"><?= ic('rupee') ?>Collect transport fee</a></div>
</section>
<section class="card green">
  <div class="tiles" id="tiles" aria-live="polite">
    <div class="tile"><small>Students</small><b data-k="students">…</b></div>
    <div class="tile"><small>Transport fee</small><b data-k="total">…</b></div>
    <div class="tile"><small>Concession</small><b data-k="concession">…</b></div>
    <div class="tile green"><small>Paid</small><b data-k="paid">…</b></div>
    <div class="tile red"><small>Due today</small><b data-k="due_now">…</b></div>
    <div class="tile"><small>Unpaid (whole session)</small><b data-k="unpaid">…</b></div>
  </div>
  <div id="filters" class="fl">
    <select id="fCls" class="dd" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select>
    <select id="fArea" class="dd" aria-label="Area"><option value="">All areas</option><?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>"><?= esc($a['name']) ?></option><?php endforeach ?></select>
    <select id="fTrip" class="dd" aria-label="Bus"><option value="">All buses</option><?php foreach ($trips as $t): ?><option value="<?= $t['id'] ?>"><?= esc(($t['dir'] === 'pickup' ? '↑ ' : '↓ ') . $t['label']) ?></option><?php endforeach ?></select>
    <select id="fSt" class="dd" aria-label="Transport status"><option value="with">Transport on</option><option value="stopped">Stopped</option><option value="">On and stopped</option><option value="no_bus">Bus not set</option></select>
    <select id="fMonth" class="dd" aria-label="Month"><option value="">Any month</option><?php foreach ($months as $m): if (! $m['transport']) { continue; } ?><option value="<?= $m['no'] ?>"><?= $mn[$m['no']] . ' ' . $m['year'] ?></option><?php endforeach ?></select>
    <select id="fMst" class="dd" aria-label="Month status" disabled><option value="">Taking transport</option><option value="paid">Paid</option><option value="unpaid">Not paid</option></select>
    <select id="fPay" class="dd" aria-label="Payment"><option value="">Any payment</option><option value="due">Due till today</option><option value="paid">Fully paid</option><option value="nothing">Nothing paid yet</option></select>
    <span class="small muted">Months</span><input id="fMin" type="number" min="0" max="12" class="dd" placeholder="min" style="width:70px" aria-label="Minimum months"><input id="fMax" type="number" min="0" max="12" class="dd" placeholder="max" style="width:70px" aria-label="Maximum months">
  </div>
  <div id="rpTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/transport/') ?>;
  var MN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var ms = function (v) { return v ? String(v).split(',').map(function (m) { return MN[+m]; }).join(', ') : ''; };
  var bus = function (no, reg, name) { return reg ? esc((no ? 'Bus ' + no + ' · ' : '') + reg) + (name ? '<div class="small muted">' + esc(name) + '</div>' : '') : '<span class="muted">—</span>'; };
  var params = function () { return { class: $('#fCls').value, area: $('#fArea').value, trip: $('#fTrip').value, status: $('#fSt').value, month: $('#fMonth').value, month_status: $('#fMst').value, pay: $('#fPay').value, min: $('#fMin').value, max: $('#fMax').value }; };
  var sn = function (r) { return (dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1; };
  var t = function (k, label, fn, more) { return Object.assign({ key: k, label: label, sortable: false, render: fn, exportValue: function (r) { return r[k]; } }, more || {}); };
  var dt = new U.DataTable('#rpTable', { title: 'Transport students', filename: 'transport-students', pageSize: 25, pageSizes: [25, 50, 100, 200], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., father, phone…', server: { url: base + 'report/list', params: params },
    columns: [
      t('sn', '#', function (r) { return '<span class="muted">' + sn(r) + '</span>'; }),
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<a class="linkbtn" href="' + base + 'student/' + r.id + '"><b>' + esc(r.name) + '</b></a>' + (+r.tr_on ? '' : ' <span class="st-off">Stopped</span>') + '<div class="small muted">' + esc(r.class_name + '-' + r.section) + ' · ' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      t('father_name', 'Father', function (r) { return esc(r.father_name || '—') + (r.father_phone ? '<div class="small muted">' + esc(r.father_phone) + '</div>' : ''); }, { hideOnMobile: true }),
      t('area_name', 'Area', function (r) { return r.area_name ? esc(r.area_name) + (r.fee ? '<div class="small muted">' + money(r.fee) + ' a month</div>' : '') : '<span class="muted">—</span>'; }, { sortable: true }),
      t('start_month', 'Months', function (r) { return (r.start_month ? MN[+r.start_month] + ' – ' + (r.end_month ? MN[+r.end_month] : 'end') : '—') + '<div class="small muted">' + r.months_n + ' billed</div>'; }),
      t('pickup_reg', 'Pickup bus', function (r) { return bus(r.pickup_bus, r.pickup_reg, r.pickup_name); }, { hideOnMobile: true }),
      t('drop_reg', 'Drop bus', function (r) { return bus(r.drop_bus, r.drop_reg, r.drop_name); }, { hideOnMobile: true }),
      t('billed', 'Total', function (r) { return money(r.billed) + (r.conc_type && r.conc_type !== 'none' ? '<div class="small" style="color:var(--c-green)">concession ' + (r.conc_type === 'percent' ? (+r.conc_value) + '%' : money(r.conc_value) + '/mo') + '</div>' : ''); }, { sortable: true }),
      t('paid', 'Paid', function (r) { return '<b>' + money(r.paid) + '</b><div class="ms muted">' + esc(ms(r.paid_months)) + '</div>'; }),
      t('left_total', 'Unpaid', function (r) { return +r.left_total > 0 ? money(r.left_total) + '<div class="ms muted">' + esc(ms(r.unpaid_months)) + '</div>' : '<span style="color:var(--c-green);font-weight:600">Clear</span>'; }),
      t('due_now', 'Due today', function (r) { return +r.due_now > 0 ? '<b style="color:var(--c-red)">' + money(r.due_now) + '</b>' : '<span class="muted">—</span>'; }, { sortable: true }),
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return +r.left_total > 0 ? '<a class="btn btn-ghost" style="min-height:32px;padding:0 10px;font-size:12px" href="' + base + 'collect/' + r.id + '">Collect</a>' : ''; } }
    ] });
  var totals = function () {
    var q = new URLSearchParams(Object.assign(params(), { q: ((document.querySelector('#rpTable input[type=search]') || {}).value || '') })).toString();
    fetch(base + 'report/totals?' + q, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      document.querySelectorAll('#tiles [data-k]').forEach(function (b) { b.textContent = b.dataset.k === 'students' ? (+j.students).toLocaleString('en-IN') : money(j[b.dataset.k]); });
    });
  };
  var go = function () { $('#fMst').disabled = !$('#fMonth').value; dt.reload(); totals(); };
  ['#fCls', '#fArea', '#fTrip', '#fSt', '#fMonth', '#fMst', '#fPay', '#fMin', '#fMax'].forEach(function (s) { $(s).onchange = go; });
  var tm; document.addEventListener('input', function (e) { if (e.target.closest('#rpTable') && e.target.type === 'search') { clearTimeout(tm); tm = setTimeout(totals, 500); } });
  totals();
})();
</script>
<?= $this->endSection() ?>
