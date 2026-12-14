<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php
$cur    = array_filter($rows, static fn ($r) => $current && $r['session'] === $current['label']);
$billed = array_sum(array_column($cur, 'total'));
$coll   = array_sum(array_map(static fn ($r) => $r['paid_on'] ? $r['total'] : 0, $cur));
$od     = array_filter($rows, static fn ($r) => $r['status'] === 'Overdue');
$due    = array_filter($rows, static fn ($r) => $r['status'] === 'Due');
?>
<section class="page-head">
  <div><h1>Subscriptions &amp; receipts</h1><p>Receipts are created automatically on each school's billing date, with pro-rata receipts for part cycles.</p></div>
  <div class="page-actions"><?php if (can('receipts', 'create')): ?>
    <form class="inline-form" method="post" action="<?= site_url('super-admin/receipts/generate') ?>"><?= csrf_field() ?><button class="btn btn-brand" type="submit"><?= ic('refresh') ?>Create due receipts now</button></form>
  <?php endif ?></div>
</section>

<section class="stats" aria-label="Receipt totals">
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('receipt') ?></div></div><div class="stat-value"><?= inr($billed) ?></div><div class="stat-label">Billed in <?= esc($current['label'] ?? '') ?></div></article>
  <article class="stat green"><div class="stat-top"><div class="stat-icon"><?= ic('check') ?></div></div><div class="stat-value"><?= inr($coll) ?></div><div class="stat-label">Collected in <?= esc($current['label'] ?? '') ?></div></article>
  <article class="stat orange"><div class="stat-top"><div class="stat-icon"><?= ic('cal') ?></div></div><div class="stat-value"><?= inr(array_sum(array_column($due, 'total'))) ?></div><div class="stat-label"><?= count($due) ?> due, not yet late</div></article>
  <article class="stat red"><div class="stat-top"><div class="stat-icon"><?= ic('lock') ?></div></div><div class="stat-value"><?= inr(array_sum(array_column($od, 'total'))) ?></div><div class="stat-label"><?= count($od) ?> overdue</div></article>
</section>

<section class="card orange" style="--ewt-dt-min:820px">
  <div class="card-head"><span class="hic"><?= ic('receipt') ?></span><h2>All receipts<small>GST at 18%, due <?= \App\Libraries\Billing::DUE_DAYS ?> days after the billing date</small></h2></div>
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap">
    <div class="field" style="min-width:150px"><select id="fSession" aria-label="Session"><option value="">All sessions</option><?php foreach ($sessions as $s): ?><option><?= esc($s['label']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:140px"><select id="fStatus" aria-label="Status"><option value="">All statuses</option><?php foreach (['Paid', 'Due', 'Overdue'] as $st): ?><option <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:150px"><select id="fCycle" aria-label="Billing cycle"><option value="">All cycles</option><?php foreach (\App\Libraries\Billing::CYCLES as $k => $c): ?><option value="<?= $k ?>"><?= $c['label'] ?></option><?php endforeach ?></select></div>
  </div>
  <div id="rTable"></div>
</section>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php if (can('receipts', 'edit')): ?>
<div class="modal" id="payModal" role="dialog" aria-modal="true" aria-labelledby="pmTitle">
  <form class="sheet" method="post" id="payForm" action="">
    <?= csrf_field() ?>
    <div class="sheet-head"><span class="hic" style="width:42px;height:42px;border-radius:13px;background:var(--c-green-s);color:var(--c-green);display:grid;place-items:center"><?= ic('rupee') ?></span><h2 id="pmTitle">Record payment</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="note blue" id="pmInfo"></div>
    <div class="form-grid">
      <div class="field"><label for="pDate">Paid on</label><input id="pDate" name="paid_on" type="date" required value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label for="pMode">Mode</label><select id="pMode" name="payment_mode"><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select></div>
      <div class="field full"><label for="pRef">Reference / UTR / cheque no.</label><input id="pRef" name="reference" maxlength="60"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Mark as paid</button></div>
  </form>
</div>
<form method="post" id="bulkForm" action="<?= site_url('super-admin/receipts/pay-bulk') ?>" hidden><?= csrf_field() ?><input type="hidden" name="payment_mode" value="NEFT"></form>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var base = <?= json_encode(site_url('super-admin/receipts')) ?>, canE = <?= can('receipts', 'edit') ? 'true' : 'false' ?>;
  var rows = <?= json_encode(array_values($rows), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var stc = { Paid: 'green', Due: 'orange', Overdue: 'red' }, kc = { Annual: 'green', Monthly: 'blue', Quarterly: 'blue', 'Half-yearly': 'purple', 'Pro-rata': 'orange', Adjustment: 'orange' };
  function inr(n) { return '₹' + Math.round(n).toLocaleString('en-IN'); }
  function fd(d) { return d ? new Date(d).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : ''; }
  function fm(d) { return new Date(d).toLocaleDateString('en-IN', { month: 'short', year: 'numeric' }); }
  var dt = new U.DataTable('#rTable', {
    title: 'Subscription receipts', filename: 'subscription-receipts', pageSize: 10, pageSizes: [10, 25, 50], toolbar: $('#filters'),
    searchPlaceholder: 'Search receipt no. or school…', selectable: canE, data: rows,
    selectionActions: canE ? [{ label: 'Mark selected as paid (NEFT, today)', onClick: function (sel) {
      var f = $('#bulkForm'); f.querySelectorAll('input[name="ids[]"]').forEach(function (i) { i.remove(); });
      sel.filter(function (r) { return !r.paid_on; }).forEach(function (r) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'ids[]'; i.value = r.id; f.appendChild(i); });
      if (!f.querySelector('input[name="ids[]"]')) { U.notify.info('The selected receipts are already paid.'); return; }
      U.confirm({ title: 'Mark ' + f.querySelectorAll('input[name="ids[]"]').length + ' receipt(s) as paid?', message: 'They will be recorded as paid today by NEFT.' }).then(function (ok) { if (ok) f.submit(); });
    } }] : null,
    columns: [
      { key: 'receipt_no', label: 'Receipt', primary: true, render: function (r) { return '<a class="linkbtn" href="' + base + '/' + r.id + '"><b class="nowrap">' + esc(r.receipt_no) + '</b></a><div class="small muted">' + esc(r.session) + '</div>'; } },
      { key: 'school', label: 'School', searchText: function (r) { return r.school + ' ' + r.city + ' ' + r.code; }, render: function (r) { return '<b>' + esc(r.school) + '</b><div class="small muted">' + esc(r.package) + '</div>'; } },
      { key: 'period_start', label: 'Period', type: 'date', exportValue: function (r) { return r.period_start + ' – ' + r.period_end; },
        render: function (r) { return '<span class="nowrap small">' + fm(r.period_start) + ' – ' + fm(r.period_end) + '</span><div><span class="pill ' + (kc[r.kind] || 'blue') + '" style="font-size:10.5px;padding:2px 8px">' + r.kind + (r.kind === 'Pro-rata' || r.kind === 'Adjustment' ? ' · ' + r.months + 'm' : '') + '</span></div>'; } },
      { key: 'due_on', label: 'Due', type: 'date', hideOnMobile: true, render: function (r) { return '<span class="nowrap">' + fd(r.due_on) + '</span><div class="small muted">Issued ' + fd(r.issued_on) + '</div>'; } },
      { key: 'total', label: 'Amount', type: 'number', render: function (r) { return '<b>' + inr(r.total) + '</b>'; } },
      { key: 'status', label: 'Status', render: function (r) { return '<span class="pill ' + stc[r.status] + '">' + r.status + '</span>' + (r.paid_on ? '<div class="small muted">' + fd(r.paid_on) + '</div>' : ''); } },
      { label: '', actions: true, sortable: false, export: false, render: function (r) {
        return '<div class="row-actions">' + (canE && !r.paid_on ? '<button class="act" data-action="pay" title="Record payment" aria-label="Record payment for ' + esc(r.receipt_no) + '" style="color:var(--c-green)">₹</button>' : '') +
          '<a class="act" href="' + base + '/' + r.id + '" title="View receipt" aria-label="View ' + esc(r.receipt_no) + '">' + SAI.ic('eye', 'width:16px;height:16px') + '</a></div>'; } }
    ]
  });
  dt.on('action', function (e) {
    if (e.action !== 'pay') return;
    $('#payForm').action = base + '/' + e.row.id + '/pay';
    $('#pmInfo').innerHTML = '<span><b>' + esc(e.row.receipt_no) + '</b> · ' + esc(e.row.school) + ' · ' + inr(e.row.total) + '</span>';
    openModal('payModal');
  });
  function apply() {
    var s = $('#fSession').value, st = $('#fStatus').value, c = $('#fCycle').value;
    dt.setFilter(s || st || c ? function (r) { return (!s || r.session === s) && (!st || r.status === st) && (!c || r.billing_cycle === c); } : null);
  }
  ['#fSession', '#fStatus', '#fCycle'].forEach(function (id) { $(id).onchange = apply; });
  apply();
})();
</script>
<?= $this->endSection() ?>
