<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.ap-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}.ap-tabs button{border:1.5px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 14px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;color:var(--ink)}
.ap-tabs button.on{background:var(--brand,#7a4f00);border-color:var(--brand,#7a4f00);color:#fff}.ap-tabs .n{display:inline-block;min-width:18px;padding:0 5px;border-radius:99px;background:var(--c-orange);color:#fff;font-size:11px;margin-left:4px}
</style>
<section class="page-head">
  <div><h1>Activity payments</h1><p>Who has paid, who has not, and payments parents made online that you need to check against your bank / UPI statement before they get a receipt.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/activities/collect', 'attr') ?>">Collect fee</a></div>
</section>
<div class="ap-tabs" id="apTabs">
  <?php foreach (['pending' => 'Online – to verify', 'paid' => 'Paid', 'unpaid' => 'Not paid', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $k => $l): ?>
    <button type="button" data-st="<?= $k ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= $l ?><?= $k === 'pending' && $pending ? '<span class="n">' . $pending . '</span>' : '' ?></button>
  <?php endforeach ?>
</div>
<div class="iv-tiles" id="apTiles"></div>
<section class="card blue" style="--ewt-dt-min:940px">
  <div class="iv-f" id="apF">
    <div class="field"><select id="fA" aria-label="Activity"><option value="">All activities</option><?php foreach ($acts as $a): ?><option value="<?= $a['id'] ?>"<?= $act === (int) $a['id'] ? ' selected' : '' ?>><?= esc($a['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fC" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fS" aria-label="Section"><option value="">All sections</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>" data-c="<?= $s['class_id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    <div class="field" data-paid><select id="fM" aria-label="Mode"><option value="">All modes</option><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select></div>
    <div class="field" data-paid><select id="fV" aria-label="Paid via"><option value="">Office &amp; online</option><option value="office">At the office</option><option value="parent">Online by parents</option></select></div>
    <div class="field" data-paid style="min-width:130px"><input type="date" id="fFrom" aria-label="From"></div>
    <div class="field" data-paid style="min-width:130px"><input type="date" id="fTo" aria-label="To"></div>
  </div>
  <div id="apTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, BASE = <?= $J($base . '/activities/') ?>, FEE = <?= $J($base . '/fees/receipt/') ?>, ST = <?= $J($status) ?>;
  var P = function () { return { status: ST, activity: $('#fA').value, 'class': $('#fC').value, section: $('#fS').value, mode: $('#fM').value, source: $('#fV').value, from: $('#fFrom').value, to: $('#fTo').value }; };
  var cls = function (r) { return esc(r.class_name + '-' + r.section); };
  var COLS = {
    unpaid: [
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(r.admission_no) + '</div>'; } },
      { key: 'class_name', label: 'Class', render: cls },
      { key: 'father_name', label: 'Father · phone', sortable: false, render: function (r) { return esc(r.father_name || '') + (r.father_phone ? '<div class="iv-small"><a href="tel:' + esc(r.father_phone) + '">' + esc(r.father_phone) + '</a></div>' : ''); } },
      { key: 'activity', label: 'Activity', sortable: false, render: function (r) { return esc(r.activity) + '<div class="iv-small iv-muted">' + INV.money(r.fee) + '</div>'; } },
      { key: 'x', label: '', sortable: false, render: function (r) { return '<a class="btn btn-ghost" href="' + BASE + 'collect?e=' + r.enrollment_id + '">Collect</a>'; } }
    ],
    other: [
      { key: 'submitted_at', label: 'Date', render: function (r) { return INV.date(r.paid_on || r.submitted_at) + '<div class="iv-small iv-muted">' + (r.source === 'parent' ? 'Online by parent' : 'At office') + '</div>'; } },
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + cls(r) + ' · ' + esc(r.admission_no) + '</div>'; } },
      { key: 'activity', label: 'Activity', sortable: false },
      { key: 'net', label: 'Amount', render: function (r) { return '<b>' + INV.money(r.net) + '</b>' + (+r.discount ? '<div class="iv-small iv-muted">fee ' + INV.money(r.fee) + ' − ' + INV.money(r.discount) + (r.discount_reason ? ' (' + esc(r.discount_reason) + ')' : '') + '</div>' : ''); } },
      { key: 'mode', label: 'Paid by', sortable: false, render: function (r) { return esc(r.mode || '—') + (r.utr ? '<div class="iv-small iv-muted">' + esc(r.utr) + '</div>' : ''); } },
      { key: 'status', label: 'Status', sortable: false, render: function (r) {
        if (r.status === 'paid') return '<a href="' + FEE + r.payment_id + '" target="_blank" rel="noopener"><b>' + esc(r.receipt_no) + '</b></a><div class="iv-small iv-muted">by ' + esc(r.verified_by_name || '') + '</div>';
        if (r.status === 'rejected') return '<span class="pill red">Rejected</span><div class="iv-small">' + esc(r.reject_reason || '') + '</div>';
        if (r.status === 'cancelled') return '<span class="pill red">Cancelled</span>';
        return '<span class="iv-acts">' + (r.proof_path ? '<a class="btn btn-ghost" href="' + BASE + 'payments/' + r.id + '/proof" target="_blank" rel="noopener">Screenshot</a>' : '') + '<button type="button" class="btn btn-brand" data-action="verify">Verify</button><button type="button" class="btn btn-ghost" data-action="reject" style="color:var(--c-red)">Reject</button></span>';
      } }
    ]
  };
  var dt;
  function build() {
    var f = $('#apF'), tb = $('#apTable'); tb.parentNode.insertBefore(f, tb);   // keep the filters when the table is rebuilt
    tb.innerHTML = '';
    document.querySelectorAll('[data-paid]').forEach(function (f) { f.hidden = ST === 'unpaid'; });
    dt = new U.DataTable('#apTable', { title: 'Activity payments', filename: 'activity-' + ST, pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#apF'), searchPlaceholder: 'Search student, receipt, UTR…',
      emptyText: ST === 'unpaid' && !$('#fA').value ? 'Choose an activity to see who has not paid.' : 'No records found',
      server: { url: BASE + 'payments/list', params: P }, columns: ST === 'unpaid' ? COLS.unpaid : COLS.other });
    dt.on('action', function (e) {
      var r = e.row;
      if (e.action === 'verify') U.confirm({ title: 'Verify ' + INV.money(r.net) + ' from ' + r.name + '?', text: 'Check that UTR ' + r.utr + ' is in your bank / UPI statement. A receipt is made and the parent sees “Paid”.', confirmText: 'Verified – make receipt' })
        .then(function (ok) { if (ok) ewtPost(BASE + 'payments/' + r.id + '/verify', {}).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); dt.reload(false); tiles(); }); });
      if (e.action === 'reject') INV.ask('Reject payment · ' + r.name, [{ name: 'reason', label: 'Reason (the parent sees it)', ph: 'e.g. No payment with this UTR in our account' }], 'Reject', true)
        .then(function (v) { if (v) ewtPost(BASE + 'payments/' + r.id + '/reject', v).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); dt.reload(false); tiles(); }); });
    });
  }
  function tiles() {
    fetch(BASE + 'payments/summary?activity=' + $('#fA').value, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (s) {
      $('#apTiles').innerHTML = '<div class="iv-tile"><small>Paid</small><b>' + s.paid_n + '</b></div><div class="iv-tile"><small>Collected</small><b>' + INV.money(s.paid_amt) + '</b></div><div class="iv-tile"><small>Discount given</small><b>' + INV.money(s.disc) + '</b></div>' +
        '<div class="iv-tile' + (+s.pending_n ? ' warn' : '') + '"><small>Online – to verify</small><b>' + s.pending_n + '</b></div>' + (s.unpaid_n != null ? '<div class="iv-tile"><small>Not paid yet</small><b>' + s.unpaid_n + '</b></div>' : '');
    });
  }
  document.querySelectorAll('#apTabs [data-st]').forEach(function (b) { b.onclick = function () { ST = b.dataset.st; document.querySelectorAll('#apTabs button').forEach(function (x) { x.classList.toggle('on', x === b); }); build(); }; });
  $('#fC').onchange = function () { var c = $('#fC').value; [].forEach.call($('#fS').options, function (o) { o.hidden = c && o.dataset.c && o.dataset.c !== c; }); $('#fS').value = ''; dt.reload(); };
  ['#fS', '#fM', '#fV', '#fFrom', '#fTo'].forEach(function (s) { $(s).onchange = function () { dt.reload(); }; });
  $('#fA').onchange = function () { build(); tiles(); };
  build(); tiles();
})();
</script>
<?= $this->endSection() ?>
