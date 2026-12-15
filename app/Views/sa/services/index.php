<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\ServiceBilling as SB; $tab = in_array($tab, ['bills', 'subs', 'items'], true) ? $tab : 'bills'; ?>
<style>
[hidden]{display:none!important}
.sv-tabs{display:inline-flex;border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-bottom:14px;flex-wrap:wrap}.sv-tabs a{padding:9px 16px;font-weight:700;font-size:13.5px;color:var(--muted);text-decoration:none}
.sv-tabs a+a{border-left:1px solid var(--line)}.sv-tabs a.on{background:var(--ink);color:var(--surface)}
.sv-up{display:grid;gap:8px}.sv-up div{display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;font-size:13.5px;padding:8px 0;border-bottom:1px solid var(--line)}.sv-up div:last-child{border-bottom:0}
.sv-items{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.sv-item{border:1px solid var(--line);border-radius:16px;padding:14px 16px;display:grid;gap:6px;background:var(--surface)}.sv-item.off{opacity:.55}
.sv-item b{font-size:14.5px}.sv-item .p{font-size:18px;font-weight:800}.sv-item small{color:var(--muted)}.sv-item .acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:4px}
.sv-fl{display:flex;gap:10px;flex-wrap:wrap}
</style>
<section class="page-head">
  <div><h1>Extra services</h1><p>Bill schools for anything beyond the ERP package: domain, hosting renewal, page design, AMC, training… as a one-time bill, or a subscription that makes its bill on every billing date.</p></div>
  <div class="page-actions"><?php if (can('services', 'create')): ?><a class="btn btn-brand" href="<?= site_url('super-admin/services/new') ?>"><?= ic('plus') ?>New bill</a><?php endif ?></div>
</section>

<section class="stats" aria-label="Extra service totals">
  <article class="stat blue"><div class="stat-top"><div class="stat-icon"><?= ic('receipt') ?></div></div><div class="stat-value"><?= inr($k['billed']) ?></div><div class="stat-label">Billed in FY 20<?= substr($fy, 0, 2) ?>-<?= substr($fy, 2) ?></div></article>
  <article class="stat green"><div class="stat-top"><div class="stat-icon"><?= ic('check') ?></div></div><div class="stat-value"><?= inr($k['collected']) ?></div><div class="stat-label">Collected this financial year</div></article>
  <article class="stat orange"><div class="stat-top"><div class="stat-icon"><?= ic('cal') ?></div></div><div class="stat-value"><?= inr($k['due']) ?></div><div class="stat-label"><?= (int) $k['due_n'] ?> due, not yet late</div></article>
  <article class="stat red"><div class="stat-top"><div class="stat-icon"><?= ic('lock') ?></div></div><div class="stat-value"><?= inr($k['overdue']) ?></div><div class="stat-label"><?= (int) $k['overdue_n'] ?> overdue</div></article>
</section>

<?php if ($upcoming): ?>
<section class="card orange">
  <div class="card-head"><span class="hic"><?= ic('refresh') ?></span><h2>Renewals in the next 30 days<small><?= $activeSubs ?> active subscription<?= $activeSubs === 1 ? '' : 's' ?></small></h2></div>
  <div class="sv-up"><?php foreach ($upcoming as $u): ?>
    <div><span><b><?= esc($u['school']) ?></b> · <?= esc($u['description']) ?> <span class="muted small">(<?= esc(SB::cycleLabel($u['cycle'])) ?>)</span></span><span class="nowrap"><?= d_fmt($u['next_bill_on']) ?> · <b><?= inr(SB::periodTotal($u)) ?></b></span></div>
  <?php endforeach ?></div>
</section>
<?php endif ?>

<section class="card" style="margin-top:16px;--ewt-dt-min:760px">
  <nav class="sv-tabs" aria-label="Extra services"><a href="?tab=bills" class="<?= $tab === 'bills' ? 'on' : '' ?>">Bills</a><a href="?tab=subs" class="<?= $tab === 'subs' ? 'on' : '' ?>">Subscriptions</a><a href="?tab=items" class="<?= $tab === 'items' ? 'on' : '' ?>">Service list</a></nav>

  <?php if ($tab === 'bills'): ?>
    <div class="sv-fl" id="bFilters">
      <div class="field" style="min-width:140px"><select id="fStatus" aria-label="Status"><option value="">All statuses</option><?php foreach (['Due', 'Overdue', 'Paid', 'Cancelled'] as $s): ?><option><?= $s ?></option><?php endforeach ?></select></div>
      <div class="field" style="min-width:150px"><select id="fType" aria-label="Type"><option value="">One-time and subscription</option><option value="one">One-time bills</option><option value="sub">Subscription bills</option></select></div>
      <div class="field" style="min-width:180px"><select id="fSchool" aria-label="School"><option value="">All schools</option><?php foreach ($schools as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    </div>
    <div id="bTable"></div>
  <?php elseif ($tab === 'subs'): ?>
    <div class="sv-fl" id="sFilters">
      <div class="field" style="min-width:140px"><select id="fSStatus" aria-label="Status"><option value="">All</option><option selected>Active</option><option>Paused</option><option>Ended</option></select></div>
      <div class="field" style="min-width:180px"><select id="fSSchool" aria-label="School"><option value="">All schools</option><?php foreach ($schools as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    </div>
    <div id="sTable"></div>
  <?php else: ?>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px"><p class="small muted" style="margin:0">Services you sell, with their usual price. Picking one on a bill fills in the description, price, GST and how often it repeats; you can still change them on each bill.</p>
      <?php if (can('services', 'edit')): ?><button type="button" class="btn btn-ghost" data-item='{}'><?= ic('plus') ?>Add service</button><?php endif ?></div>
    <div class="sv-items"><?php foreach ($items as $it): ?>
      <div class="sv-item <?= $it['is_active'] ? '' : 'off' ?>"><b><?= esc($it['name']) ?></b><small><?= esc($it['description'] ?? '') ?></small>
        <span class="p"><?= inr($it['price']) ?> <small style="font-size:12px;font-weight:500">+ GST <?= (float) $it['gst_pct'] ?>%</small></span>
        <small><?= $it['billing'] === 'recurring' ? 'Repeats ' . strtolower(SB::cycleLabel($it['cycle'])) : 'One-time' ?><?= $it['is_active'] ? '' : ' · hidden' ?></small>
        <div class="acts"><?php if (can('services', 'create') && $it['is_active']): ?><a class="btn btn-ghost btn-sm" href="<?= site_url('super-admin/services/new?item=' . $it['id']) ?>">Bill a school</a><?php endif ?>
          <?php if (can('services', 'edit')): ?><button type="button" class="btn btn-ghost btn-sm" data-item='<?= esc(json_encode($it), 'attr') ?>'>Edit</button><?php endif ?></div></div>
    <?php endforeach ?></div>
  <?php endif ?>
</section>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php if (can('services', 'edit')): ?>
<div class="modal" id="payModal" role="dialog" aria-modal="true" aria-labelledby="pmTitle">
  <form class="sheet" method="post" id="payForm" action=""><?= csrf_field() ?>
    <div class="sheet-head"><h2 id="pmTitle">Record payment</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="note blue" id="pmInfo"></div>
    <div class="form-grid">
      <div class="field"><label for="pDate">Paid on</label><input id="pDate" name="paid_on" type="date" required value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label for="pMode">Mode</label><select id="pMode" name="payment_mode"><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select></div>
      <div class="field full"><label for="pRef">Reference / UTR / cheque no.</label><input id="pRef" name="reference" maxlength="60"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Mark as paid</button></div>
  </form>
</div>
<div class="modal" id="subModal" role="dialog" aria-modal="true" aria-labelledby="smTitle">
  <form class="sheet" method="post" id="subForm" action=""><?= csrf_field() ?>
    <div class="sheet-head"><h2 id="smTitle">Change subscription</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field full"><label for="smDesc">Service</label><input id="smDesc" name="description" maxlength="150" required></div>
      <div class="field"><label for="smQty">Quantity</label><input id="smQty" name="qty" type="number" min="0.01" step="0.01" required></div>
      <div class="field"><label for="smRate">Rate (₹ a period)</label><input id="smRate" name="rate" type="number" min="1" step="0.01" required></div>
      <div class="field"><label for="smGst">GST</label><select id="smGst" name="gst_pct"><?php foreach ([18, 12, 5, 28, 0] as $g): ?><option value="<?= $g ?>"><?= $g ?>%</option><?php endforeach ?></select></div>
      <div class="field"><label for="smNext">Next bill on</label><input id="smNext" name="next_bill_on" type="date" required></div>
      <div class="field"><label for="smEnd">Ends on (optional)</label><input id="smEnd" name="end_on" type="date"></div>
    </div>
    <p class="small muted" style="margin:0">Changes apply from the next bill. Bills already made stay as they are.</p>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</div>
<div class="modal" id="itemModal" role="dialog" aria-modal="true" aria-labelledby="imTitle">
  <form class="sheet" method="post" action="<?= site_url('super-admin/services/items') ?>"><?= csrf_field() ?><input type="hidden" name="id" id="imId">
    <div class="sheet-head"><h2 id="imTitle">Add service</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field full"><label for="imName">Service name</label><input id="imName" name="name" maxlength="100" required placeholder="e.g. Hosting renewal"></div>
      <div class="field full"><label for="imDesc">Description (printed on the bill)</label><input id="imDesc" name="description" maxlength="255"></div>
      <div class="field"><label for="imPrice">Usual price (₹, before GST)</label><input id="imPrice" name="price" type="number" min="0" step="0.01" required></div>
      <div class="field"><label for="imGst">GST</label><select id="imGst" name="gst_pct"><?php foreach ([18, 12, 5, 28, 0] as $g): ?><option value="<?= $g ?>"><?= $g ?>%</option><?php endforeach ?></select></div>
      <div class="field"><label for="imBill">Billing</label><select id="imBill" name="billing"><option value="one_time">One-time</option><option value="recurring">Repeats (subscription)</option></select></div>
      <div class="field"><label for="imCycle">Repeats every</label><select id="imCycle" name="cycle"><?php foreach (SB::CYCLES as $c => $v): ?><option value="<?= $c ?>"><?= $v[2] ?></option><?php endforeach ?></select></div>
      <label class="field full" id="imActRow" style="display:flex;gap:8px;align-items:center;flex-direction:row"><input type="checkbox" name="is_active" value="1" id="imAct" style="width:auto;min-height:0"> Show this service when making bills</label>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</div>
<form method="post" id="actForm" hidden><?= csrf_field() ?></form>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var base = <?= json_encode(site_url('super-admin/services')) ?>, canE = <?= can('services', 'edit') ? 'true' : 'false' ?>, canC = <?= can('services', 'create') ? 'true' : 'false' ?>;
  var stc = { Paid: 'green', Due: 'orange', Overdue: 'red', Cancelled: 'red', Active: 'green', Paused: 'orange', Ended: 'purple' };
  var CY = <?= json_encode(array_map(static fn ($c) => $c[1], SB::CYCLES)) ?>;
  function inr(n) { return '₹' + Math.round(n).toLocaleString('en-IN'); }
  function fd(d) { return d ? new Date(d + 'T00:00').toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : ''; }
  function act(url, title, text, danger, label) { U.confirm({ title: title, text: text, danger: !!danger, confirmText: label || 'Yes' }).then(function (ok) { if (ok) { var f = $('#actForm'); f.action = url; f.submit(); } }); }
  <?php if ($tab === 'bills'): ?>
  var dt = new U.DataTable('#bTable', { title: 'Service bills', filename: 'service-bills', pageSize: 25, pageSizes: [10, 25, 50, 100], toolbar: $('#bFilters'), searchPlaceholder: 'Bill no. or school…',
    emptyText: 'No bills yet. Use “New bill” to bill a school.',
    server: { url: base + '/bills', params: function () { return { status: $('#fStatus').value, type: $('#fType').value, school: $('#fSchool').value }; } },
    columns: [
      { key: 'bill_no', label: 'Bill', primary: true, render: function (r) { return '<a class="linkbtn" href="' + base + '/bills/' + r.id + '"><b class="nowrap">' + esc(r.bill_no) + '</b></a><div class="small muted">' + fd(r.issued_on) + '</div>'; } },
      { key: 'school', label: 'School', render: function (r) { return '<b>' + esc(r.school) + '</b><div class="small muted">' + esc(r.items || '') + '</div>'; } },
      { key: 'period_start', label: 'Type', sortable: false, hideOnMobile: true, render: function (r) { return r.subscription_id ? '<span class="pill blue" style="font-size:10.5px">Subscription</span><div class="small muted nowrap">' + fd(r.period_start) + ' – ' + fd(r.period_end) + '</div>' : '<span class="pill purple" style="font-size:10.5px">One-time</span>'; } },
      { key: 'due_on', label: 'Due', render: function (r) { return '<span class="nowrap">' + fd(r.due_on) + '</span>'; } },
      { key: 'total', label: 'Amount', render: function (r) { return '<b' + (r.status === 'Cancelled' ? ' style="text-decoration:line-through;color:var(--muted)"' : '') + '>' + inr(r.total) + '</b>'; } },
      { key: 'status', label: 'Status', sortable: false, render: function (r) { return '<span class="pill ' + stc[r.status] + '">' + r.status + '</span>' + (r.paid_on ? '<div class="small muted">' + fd(r.paid_on) + '</div>' : ''); } },
      { label: '', actions: true, sortable: false, export: false, render: function (r) { return '<div class="row-actions">' + (canE && (r.status === 'Due' || r.status === 'Overdue') ? '<button class="act" data-action="pay" title="Record payment" aria-label="Record payment for ' + esc(r.bill_no) + '" style="color:var(--c-green)">₹</button>' : '') +
        '<a class="act" href="' + base + '/bills/' + r.id + '" title="View bill" aria-label="View ' + esc(r.bill_no) + '">' + SAI.ic('eye', 'width:16px;height:16px') + '</a></div>'; } }
    ] });
  dt.on('action', function (e) { if (e.action !== 'pay') return; $('#payForm').action = base + '/bills/' + e.row.id + '/pay'; $('#pmInfo').innerHTML = '<span><b>' + esc(e.row.bill_no) + '</b> · ' + esc(e.row.school) + ' · ' + inr(e.row.total) + '</span>'; openModal('payModal'); });
  ['#fStatus', '#fType', '#fSchool'].forEach(function (s) { $(s).onchange = function () { dt.page = 1; dt.reload(); }; });
  <?php elseif ($tab === 'subs'): ?>
  var st = new U.DataTable('#sTable', { title: 'Service subscriptions', filename: 'service-subscriptions', pageSize: 25, toolbar: $('#sFilters'), searchPlaceholder: 'Service or school…',
    emptyText: 'No subscriptions. Make one with “New bill” → Subscription.',
    server: { url: base + '/subscriptions', params: function () { return { status: $('#fSStatus').value, school: $('#fSSchool').value }; } },
    columns: [
      { key: 'school', label: 'School', primary: true, render: function (r) { return '<b>' + esc(r.school) + '</b><div class="small muted">' + esc(r.description) + '</div>'; } },
      { key: 'rate', label: 'Amount', render: function (r) { var t = r.qty * r.rate * (1 + r.gst_pct / 100); return '<b>' + inr(t) + '</b><div class="small muted">' + esc(CY[r.cycle] || '') + ' · incl. GST</div>'; } },
      { key: 'next_bill_on', label: 'Next bill', render: function (r) { return r.status === 'Active' ? '<span class="nowrap">' + fd(r.next_bill_on) + '</span>' + (r.end_on ? '<div class="small muted">ends ' + fd(r.end_on) + '</div>' : '') : (r.end_on ? '<span class="small muted">ended ' + fd(r.end_on) + '</span>' : '—'); } },
      { key: 'bills', label: 'Bills', sortable: false, hideOnMobile: true, render: function (r) { return '<a class="linkbtn" href="' + base + '?tab=bills">' + r.bills + '</a><div class="small muted">since ' + fd(r.start_on) + '</div>'; } },
      { key: 'status', label: 'Status', sortable: false, render: function (r) { return '<span class="pill ' + stc[r.status] + '">' + r.status + '</span>' + (r.school_status !== 'Active' ? '<div class="small muted">school suspended</div>' : ''); } },
      { label: '', actions: true, sortable: false, export: false, render: function (r) { if (!canE) return ''; var b = function (a, t, ic, c) { return '<button class="act" data-action="' + a + '" title="' + t + '" aria-label="' + t + '"' + (c ? ' style="color:var(--c-' + c + ')"' : '') + '>' + ic + '</button>'; };
        return '<div class="row-actions">' + (r.status === 'Active' ? b('bill-now', 'Bill the next period now', '₹', 'green') + b('pause', 'Pause', '❚❚') : '') + (r.status === 'Paused' ? b('resume', 'Resume', '▶', 'green') : '') +
          b('edit', 'Change', SAI.ic('edit', 'width:16px;height:16px')) + (r.status !== 'Ended' ? b('end', 'End subscription', SAI.ic('lock', 'width:16px;height:16px'), 'red') : '') + '</div>'; } }
    ] });
  st.on('action', function (e) { var r = e.row, u = base + '/subscriptions/' + r.id + '/';
    if (e.action === 'edit') { $('#subForm').action = u + 'update'; $('#smTitle').textContent = 'Change · ' + r.school; $('#smDesc').value = r.description; $('#smQty').value = +r.qty; $('#smRate').value = +r.rate; $('#smGst').value = +r.gst_pct; $('#smNext').value = r.next_bill_on; $('#smEnd').value = r.end_on || ''; openModal('subModal'); }
    if (e.action === 'pause') act(u + 'pause', 'Pause ' + r.description + '?', 'No bills are made while it is paused. When you resume, billing continues from the next date; the paused time is not billed.', false, 'Pause');
    if (e.action === 'resume') act(u + 'resume', 'Resume ' + r.description + '?', 'Bills start again from the next billing date.', false, 'Resume');
    if (e.action === 'end') act(u + 'end', 'End ' + r.description + ' for ' + r.school + '?', 'No more bills are made. Bills already made stay.', true, 'End');
    if (e.action === 'bill-now') act(u + 'bill-now', 'Bill the next period now?', 'The bill for the period from ' + fd(r.next_bill_on) + ' is made today instead of on that date.', false, 'Make the bill'); });
  ['#fSStatus', '#fSSchool'].forEach(function (s) { $(s).onchange = function () { st.page = 1; st.reload(); }; });
  <?php else: ?>
  function syncCycle() { $('#imCycle').closest('.field').hidden = $('#imBill').value !== 'recurring'; }
  if ($('#imBill')) $('#imBill').onchange = syncCycle;
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-item]'); if (!b) return; var it = JSON.parse(b.dataset.item);
    $('#imId').value = it.id || ''; $('#imTitle').textContent = it.id ? 'Edit service' : 'Add service'; $('#imName').value = it.name || ''; $('#imDesc').value = it.description || ''; $('#imPrice').value = it.price != null ? +it.price : '';
    $('#imGst').value = it.gst_pct != null ? +it.gst_pct : 18; $('#imBill').value = it.billing || 'one_time'; $('#imCycle').value = it.cycle || 'yearly'; $('#imAct').checked = it.id ? +it.is_active === 1 : true; $('#imActRow').hidden = !it.id; syncCycle(); openModal('itemModal'); });
  <?php endif ?>
})();
</script>
<?= $this->endSection() ?>
