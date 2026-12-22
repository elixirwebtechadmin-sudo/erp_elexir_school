<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
</style>
<section class="page-head">
  <div><h1>Pay salary</h1><p>Choose who is being paid, then the date and how. Each payment gets a voucher number; loan and advance instalments in it are recorded as paid back.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" id="bBank" href="#"><?= ic('download') ?>Bank file</a></div>
</section>
<div class="hr-bar">
  <select id="fMonth" aria-label="Salary month"><?php foreach ($months as $m): ?><option value="<?= $m['key'] ?>"<?= $month && $m['key'] === $month['key'] ? ' selected' : '' ?>><?= esc($m['label']) ?></option><?php endforeach ?></select>
  <div class="iv-seg"><label><input type="radio" name="show" value="unpaid" checked>To pay</label><label><input type="radio" name="show" value="paid">Paid</label></div>
</div>
<div class="iv-tiles" id="pTiles"></div>
<section class="card blue" style="--ewt-dt-min:860px"><div id="pTable"></div></section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, money = INV.money, BASE = <?= $J($base . '/hr') ?>, MODES = <?= $J($modes) ?>, DEF = <?= $J($paySettings['default_mode']) ?>, $ = function (s) { return document.querySelector(s); }, rows = [];
  var get = function (u) { return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  var show = function () { return document.querySelector('input[name=show]:checked').value; };
  var dt = new U.DataTable('#pTable', { title: 'Pay salary', filename: 'pay-salary', pageSize: 100, pageSizes: [50, 100, 500], data: [], searchPlaceholder: 'Search staff…', selectable: true, emptyText: 'Nothing here.',
    selectionActions: [{ label: 'Pay selected', onClick: function (s) { pay(s); } }, { label: 'Payslips', onClick: function (s) { window.open(BASE + '/payslips?month=' + $('#fMonth').value + '&ids=' + s.map(function (r) { return r.id; }).join(','), '_blank'); } }],
    columns: [
      { key: 'name', label: 'Staff', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc([r.employee_code, r.designation].filter(Boolean).join(' · ')) + '</div>'; } },
      { key: 'net', label: 'Net pay', render: function (r) { return '<b>' + money(r.net) + '</b><div class="iv-small iv-muted">' + (+r.paid_days) + ' of ' + (+r.month_days) + ' days</div>'; } },
      { key: 'payment_mode', label: 'Bank', sortable: false, render: function (r) { return r.has_bank ? '<span class="pill green">' + esc(r.bank_name || 'Bank') + '</span>' : '<span class="pill">No bank details</span>'; } },
      { key: 'status', label: 'Status', render: function (r) { return r.status === 'paid' ? '<span class="pill green">Paid</span><div class="iv-small iv-muted">' + INV.date(r.paid_on) + ' · ' + esc(r.pay_mode) + (r.pay_ref ? ' · ' + esc(r.pay_ref) : '') + '</div>' : '<span class="pill ' + (r.status === 'locked' ? 'orange">Locked' : 'blue">Draft') + '</span>'; } },
      { key: 'voucher_no', label: 'Voucher', render: function (r) { return r.voucher_no ? '<b>' + esc(r.voucher_no) + '</b>' : '—'; } },
      { key: 'x', label: '', sortable: false, render: function (r) { return r.status === 'paid' ? '<span class="iv-acts"><a class="btn btn-ghost" target="_blank" href="' + BASE + '/payslips?kind=voucher&month=' + $('#fMonth').value + '&ids=' + r.id + '">Voucher</a><button type="button" class="btn btn-ghost" data-action="undo" style="color:var(--c-red)">Undo</button></span>' : '<button type="button" class="btn btn-brand" data-action="pay">Pay</button>'; } }
    ] });
  dt.on('action', function (e) {
    if (e.action === 'pay') pay([e.row]);
    if (e.action === 'undo') U.confirm({ title: 'Undo this payment?', text: e.row.name + ' · ' + money(e.row.net) + ' · ' + e.row.voucher_no + '. The salary goes back to locked and its loan instalments are taken back.', danger: true, confirmText: 'Undo payment' })
      .then(function (ok) { if (ok) ewtPost(BASE + '/pay/' + e.row.id + '/undo', {}).then(done); });
  });
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); }
  function pay(list) {
    list = list.filter(function (r) { return r.status !== 'paid'; });
    if (!list.length) return U.notify.info('Choose salaries not paid yet.');
    var tot = list.reduce(function (a, r) { return a + (+r.net); }, 0);
    INV.ask('Pay ' + list.length + ' salar' + (list.length === 1 ? 'y' : 'ies') + ' · ' + money(tot), [
      { type: 'html', html: '<p class="iv-small" style="margin:0">' + list.slice(0, 12).map(function (r) { return esc(r.name) + ' ' + money(r.net); }).join(' · ') + (list.length > 12 ? ' · +' + (list.length - 12) + ' more' : '') + '</p>' },
      { name: 'date', label: 'Paid on', type: 'date', value: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10), full: false },
      { name: 'pay_mode', label: 'Paid by', type: 'select', options: MODES.map(function (m) { return '<option' + (m === DEF ? ' selected' : '') + '>' + m + '</option>'; }).join(''), full: false },
      { name: 'reference', label: 'Cheque / UTR / batch no. (optional)' }
    ], 'Mark paid').then(function (v) { if (v) ewtPost(BASE + '/pay', Object.assign(v, { 'ids[]': list.map(function (r) { return r.id; }) })).then(done); });
  }
  function load() {
    var mk = $('#fMonth').value, u = new URL(location.href); u.searchParams.set('month', mk); history.replaceState(null, '', u);
    $('#bBank').href = BASE + '/bank?month=' + mk;
    get(BASE + '/salary/data?month=' + mk).then(function (j) {
      rows = j.rows; draw();
      var paid = rows.filter(function (r) { return r.status === 'paid'; }), un = rows.filter(function (r) { return r.status !== 'paid'; }), s = function (l) { return l.reduce(function (a, r) { return a + (+r.net); }, 0); };
      $('#pTiles').innerHTML = '<div class="iv-tile"><small>To pay</small><b>' + un.length + '</b></div><div class="iv-tile"><small>Amount to pay</small><b style="color:var(--c-red)">' + money(s(un)) + '</b></div><div class="iv-tile"><small>Paid</small><b>' + paid.length + '</b></div><div class="iv-tile"><small>Amount paid</small><b style="color:var(--c-green)">' + money(s(paid)) + '</b></div>';
    });
  }
  function draw() { var sh = show(); dt.setData(rows.filter(function (r) { return sh === 'paid' ? r.status === 'paid' : r.status !== 'paid'; })); }
  document.querySelectorAll('input[name=show]').forEach(function (r) { r.onchange = draw; });
  $('#fMonth').onchange = load;
  load();
})();
</script>
<?= $this->endSection() ?>
