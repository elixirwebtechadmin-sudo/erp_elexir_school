<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,170px),1fr));gap:10px;margin-bottom:16px}
.tile{border:1px solid var(--line);border-radius:14px;padding:12px 14px;background:var(--surface-2)}
.tile small{display:block;color:var(--muted);font-size:12px}.tile b{display:block;font-size:18px;margin-top:4px}
.tile.big{background:var(--ink);color:var(--surface);border-color:var(--ink)}.tile.big small{color:inherit;opacity:.7}
.cx{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:color-mix(in srgb,var(--c-red) 14%,transparent);color:var(--c-red)}
.dd{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit}
</style>
<section class="page-head">
  <div><h1>Fee receipts</h1><p>Every receipt for the dates you choose, with the day’s collection by payment mode. Cancelled receipts stay in the list, marked, and are not counted.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/fees/collect', 'attr') ?>"><?= ic('rupee') ?>Collect fee</a></div>
</section>
<section class="card green">
  <div class="tiles" id="tiles" aria-live="polite"></div>
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <label class="small muted">From <input type="date" id="fFrom" class="dd" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></label>
    <label class="small muted">To <input type="date" id="fTo" class="dd" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></label>
    <select id="fMode" class="dd" aria-label="Payment mode"><option value="">All modes</option><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select>
    <?php $kind = service('request')->getGet('kind'); ?><select id="fKind" class="dd" aria-label="Receipt type"><option value="">All receipts</option><option value="fees" <?= $kind === 'fees' ? 'selected' : '' ?>>School fees only</option><option value="transport" <?= $kind === 'transport' ? 'selected' : '' ?>>Transport only</option><option value="activity" <?= $kind === 'activity' ? 'selected' : '' ?>>Activity fees only</option></select>
    <select id="fStatus" class="dd" aria-label="Status"><option value="">Paid &amp; cancelled</option><option value="Paid">Paid only</option><option value="Cancelled">Cancelled only</option></select>
    <span style="display:flex;gap:6px"><button type="button" class="btn btn-ghost" data-range="today" style="min-height:36px">Today</button><button type="button" class="btn btn-ghost" data-range="month" style="min-height:36px">This month</button></span>
  </div>
  <div id="rcTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/fees/') ?>;
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var d = function (v) { var p = String(v).slice(0, 10).split('-'); return p[2] + '-' + p[1] + '-' + p[0]; };
  var params = function () { return { from: $('#fFrom').value, to: $('#fTo').value, mode: $('#fMode').value, status: $('#fStatus').value, kind: $('#fKind').value }; };
  var dt = new U.DataTable('#rcTable', { title: 'Fee receipts', filename: 'fee-receipts', pageSize: 50, pageSizes: [25, 50, 100, 200], toolbar: $('#filters'),
    searchPlaceholder: 'Search receipt no., student, admission no., reference…',
    server: { url: base + 'receipts/list', params: params },
    columns: [
      { key: 'receipt_no', label: 'Receipt no.', primary: true, render: function (r) { return '<a class="linkbtn nowrap" href="' + base + 'receipt/' + r.id + '"><b>' + esc(r.receipt_no) + '</b></a>' + (r.kind === 'transport' ? ' <span class="cx" style="background:color-mix(in srgb,var(--c-blue,#2563eb) 14%,transparent);color:var(--c-blue,#2563eb)">Transport</span>' : r.kind === 'activity' ? ' <span class="cx" style="background:color-mix(in srgb,var(--c-purple,#7c3aed) 14%,transparent);color:var(--c-purple,#7c3aed)">Activity</span>' : '') + (r.status === 'Cancelled' ? ' <span class="cx" title="' + esc(r.cancel_reason || '') + '">Cancelled</span>' : ''); }, exportValue: function (r) { return r.receipt_no; } },
      { key: 'paid_on', label: 'Date', render: function (r) { return '<span class="nowrap">' + d(r.paid_on) + '</span>'; }, exportValue: function (r) { return d(r.paid_on); } },
      { key: 'name', label: 'Student', render: function (r) { return '<a class="linkbtn" href="' + base + 'student/' + r.enrollment_id + '">' + esc(r.name) + '</a><div class="small muted">' + esc(r.class_name + ' - ' + r.section) + ' · ' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'mode', label: 'Mode', sortable: false, render: function (r) { return esc(r.mode) + (r.reference ? '<div class="small muted">' + esc(r.reference) + '</div>' : ''); }, exportValue: function (r) { return r.mode + (r.reference ? ' ' + r.reference : ''); } },
      { key: 'discount', label: 'Discount', sortable: false, hideOnMobile: true, render: function (r) { return +r.discount ? money(r.discount) : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.discount; } },
      { key: 'fine', label: 'Fine', sortable: false, hideOnMobile: true, render: function (r) { return +r.fine ? money(r.fine) : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.fine; } },
      { key: 'amount', label: 'Received', render: function (r) { return '<b class="nowrap"' + (r.status === 'Cancelled' ? ' style="text-decoration:line-through;color:var(--muted)"' : '') + '>' + money(r.amount) + '</b>'; }, exportValue: function (r) { return r.amount; } },
      { key: 'by_name', label: 'By', sortable: false, hideOnMobile: true, render: function (r) { return esc(r.by_name || '—'); }, exportValue: function (r) { return r.by_name || ''; } }
    ] });
  var totals = function () {
    var q = new URLSearchParams(params()).toString();
    fetch(base + 'receipts/totals?' + q, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      $('#tiles').innerHTML = '<div class="tile big"><small>Collected</small><b>' + money(j.total) + '</b><small>' + j.count + ' receipt' + (j.count === 1 ? '' : 's') + '</small></div>' +
        j.rows.map(function (m) { return '<div class="tile"><small>' + esc(m.mode) + '</small><b>' + money(m.amount) + '</b><small>' + m.n + ' receipt' + (+m.n === 1 ? '' : 's') + '</small></div>'; }).join('');
    });
  };
  var go = function () { if ($('#fTo').value < $('#fFrom').value) $('#fTo').value = $('#fFrom').value; dt.reload(); totals(); };
  ['#fFrom', '#fTo', '#fMode', '#fStatus', '#fKind'].forEach(function (s) { $(s).onchange = go; });
  document.querySelectorAll('[data-range]').forEach(function (b) { b.onclick = function () {
    var t = new Date(), iso = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
    $('#fTo').value = iso(t); $('#fFrom').value = b.dataset.range === 'month' ? iso(new Date(t.getFullYear(), t.getMonth(), 1)) : iso(t); go(); }; });
  totals();
})();
</script>
<?= $this->endSection() ?>
