<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.ln-tb{width:100%;border-collapse:collapse;font-size:13px}.ln-tb th,.ln-tb td{padding:6px 8px;border-bottom:1px solid var(--line);text-align:left}.ln-tb th{font-size:11.5px;color:var(--muted)}.ln-tb td.n{text-align:right;font-variant-numeric:tabular-nums}
.ln-wrap{overflow-x:auto}
</style>
<section class="page-head">
  <div><h1>Loans &amp; advances</h1><p>Give a loan or a salary advance; it is cut from salary every month until paid back. Staff can also pay back in cash. Skip a month, change the monthly amount, transfer what is left to another staff member, or close it.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-brand" id="bNew"><?= ic('plus') ?>Give loan / advance</button></div>
</section>
<div class="iv-tiles" id="lTiles"></div>
<section class="card blue" style="--ewt-dt-min:880px">
  <div class="iv-f" id="lF">
    <div class="field"><select id="fKind" aria-label="Kind"><option value="">Loans &amp; advances</option><option value="loan">Loans</option><option value="advance">Advances</option></select></div>
    <div class="field"><select id="fStatus" aria-label="Status"><option value="active">Open</option><option value="closed">Closed</option><option value="transferred">Transferred</option><option value="">All</option></select></div>
    <div class="field"><select id="fUser" aria-label="Staff"><option value="">All staff</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="lTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, money = INV.money, BASE = <?= $J($base . '/hr/loans') ?>, STAFF = <?= $J($staff) ?>, MONTHS = <?= $J($months) ?>, MODES = <?= $J($modes) ?>, CUR = <?= $J($month['key'] ?? '') ?>, $ = function (s) { return document.querySelector(s); };
  var get = function (u) { return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  var mon = function (d) { return d ? new Date(d.slice(0, 7) + '-01T00:00').toLocaleDateString('en-IN', { month: 'short', year: 'numeric' }) : ''; };
  var ST = { active: ['Open', 'blue'], closed: ['Closed', 'green'], transferred: ['Transferred', 'purple'] };
  var monthOpts = function (sel) {
    var list = MONTHS.slice(), last = list.length ? list[list.length - 1].key : null;
    for (var i = 1; i <= 12 && last; i++) { var d = new Date(last + '-01T00:00'); d.setMonth(d.getMonth() + i); var k = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); list.push({ key: k, label: d.toLocaleDateString('en-IN', { month: 'short', year: 'numeric' }) }); }
    return list.map(function (m) { return '<option value="' + m.key + '"' + (m.key === sel ? ' selected' : '') + '>' + esc(m.label) + '</option>'; }).join('');
  };
  var nextKey = function () { var d = new Date(); d.setMonth(d.getMonth() + 1); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); };
  var dt = new U.DataTable('#lTable', { title: 'Loans & advances', filename: 'loans-advances', pageSize: 25, pageSizes: [25, 50, 100, 500], toolbar: $('#lF'), data: [], searchPlaceholder: 'Search staff, loan no…', emptyText: 'No loans or advances.',
    onRowClick: function (r) { show(r.id); },
    columns: [
      { key: 'loan_no', label: 'No.', primary: true, render: function (r) { return '<b>' + esc(r.loan_no) + '</b><div class="iv-small iv-muted">' + (r.kind === 'advance' ? 'Salary advance' : 'Loan') + '</div>'; } },
      { key: 'name', label: 'Staff', render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(r.designation || '') + '</div>'; } },
      { key: 'amount', label: 'Amount', render: function (r) { return money(r.amount) + '<div class="iv-small iv-muted">' + INV.date(r.given_on) + '</div>'; } },
      { key: 'emi', label: 'A month', render: function (r) { return money(r.emi) + '<div class="iv-small iv-muted">from ' + mon(r.start_month) + '</div>'; } },
      { key: 'paid', label: 'Paid back', render: function (r) { return money(r.paid); } },
      { key: 'balance', label: 'Balance', render: function (r) { return '<b style="color:' + (r.balance > 0 ? 'var(--c-red)' : 'var(--c-green)') + '">' + money(r.balance) + '</b>' + (r.status === 'active' && r.left_emis ? '<div class="iv-small iv-muted">' + r.left_emis + ' month' + (r.left_emis === 1 ? '' : 's') + ' left</div>' : ''); } },
      { key: 'status', label: 'Status', render: function (r) { var s = ST[r.status]; return '<span class="pill ' + s[1] + '">' + s[0] + '</span>' + (r.held_now ? ' <span class="pill orange">Skipped this month</span>' : ''); } }
    ] });
  function load() {
    get(BASE + '/data?kind=' + $('#fKind').value + '&status=' + $('#fStatus').value + '&user=' + $('#fUser').value).then(function (j) {
      dt.setData(j.rows);
      var open = j.rows.filter(function (r) { return r.status === 'active'; }), sum = function (l, k) { return l.reduce(function (a, r) { return a + (+r[k]); }, 0); };
      $('#lTiles').innerHTML = '<div class="iv-tile"><small>Open loans</small><b>' + open.filter(function (r) { return r.kind === 'loan'; }).length + '</b></div><div class="iv-tile"><small>Open advances</small><b>' + open.filter(function (r) { return r.kind === 'advance'; }).length + '</b></div>' +
        '<div class="iv-tile"><small>To recover</small><b style="color:var(--c-red)">' + money(sum(open, 'balance')) + '</b></div><div class="iv-tile"><small>A month (open)</small><b>' + money(open.reduce(function (a, r) { return a + Math.min(+r.emi, +r.balance); }, 0)) + '</b></div><div class="iv-tile"><small>Paid back (shown)</small><b style="color:var(--c-green)">' + money(sum(j.rows, 'paid')) + '</b></div>';
    });
  }
  ['#fKind', '#fStatus', '#fUser'].forEach(function (s) { $(s).onchange = load; });
  function done(j, id) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); if (id) show(id); else INV.close(); }
  /* give */
  $('#bNew').onclick = function () {
    INV.ask('Give a loan or salary advance', [
      { name: 'kind', label: 'What', type: 'select', options: '<option value="loan">Loan (paid back over months)</option><option value="advance">Salary advance (cut from the next salary)</option>' },
      { name: 'user_id', label: 'Staff', type: 'select', options: INV.opts(STAFF, null, function (s) { return s.name + (s.designation ? ' · ' + s.designation : ''); }, '— Choose —') },
      { name: 'amount', label: 'Amount (₹)', type: 'number', min: 1, full: false },
      { name: 'given_on', label: 'Given on', type: 'date', value: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10), full: false },
      { name: 'months', label: 'Paid back in (months)', type: 'number', min: 1, value: 10, full: false },
      { name: 'emi', label: 'Cut each month (₹)', type: 'number', min: 1, full: false, help: 'Worked out from the months – change it if needed' },
      { name: 'start_month', label: 'Start cutting from salary of', type: 'select', options: monthOpts(nextKey()), full: false },
      { name: 'pay_mode', label: 'Given by', type: 'select', options: MODES.map(function (m) { return '<option>' + m + '</option>'; }).join(''), full: false },
      { name: 'reference', label: 'Cheque / UTR no. (optional)', full: false },
      { name: 'purpose', label: 'Purpose (optional)', ph: 'e.g. Medical, house repair' }
    ], 'Give').then(function (v) { if (v) ewtPost(BASE + '/save', v).then(function (j) { done(j); if (j.id) show(j.id); }); });
    setTimeout(function () {
      var k = $('#ivf_kind'), a = $('#ivf_amount'), m = $('#ivf_months'), e = $('#ivf_emi');
      var fill = function () { if (+a.value && +m.value) e.value = Math.ceil(a.value / m.value); };
      k.onchange = function () { if (k.value === 'advance') { m.value = 1; } fill(); }; a.oninput = fill; m.oninput = fill;
    }, 80);
  };
  /* one loan */
  function show(id) {
    get(BASE + '/' + id).then(function (j) {
      if (j.error) return U.notify.error(j.error);
      var l = j.loan, open = l.status === 'active', KN = { given: 'Given', salary: 'Cut from salary', repay: 'Paid back', transfer_in: 'Transferred in', transfer_out: 'Transferred out', waive: 'Written off' };
      var body = '<div class="iv-kv"><div><small>Staff</small><b>' + esc(l.name) + '</b></div><div><small>Status</small>' + '<span class="pill ' + ST[l.status][1] + '">' + ST[l.status][0] + '</span>' + (l.closed_on ? ' ' + INV.date(l.closed_on) : '') + '</div>' +
        '<div><small>Amount</small><b>' + money(l.amount) + '</b> on ' + INV.date(l.given_on) + '</div><div><small>A month</small><b>' + money(l.emi) + '</b> from ' + mon(l.start_month) + '</div>' +
        '<div><small>Paid back</small><b style="color:var(--c-green)">' + money(l.paid) + '</b></div><div><small>Balance</small><b style="color:var(--c-red)">' + money(l.balance) + '</b></div>' +
        (l.purpose ? '<div style="grid-column:1/-1"><small>Purpose</small>' + esc(l.purpose) + '</div>' : '') +
        (j.links.from_loan_id ? '<div style="grid-column:1/-1"><small>Came from</small><a href="#" data-go="' + j.links.from_loan_id.id + '">' + esc(j.links.from_loan_id.loan_no + ' · ' + j.links.from_loan_id.name) + '</a></div>' : '') +
        (j.links.to_loan_id ? '<div style="grid-column:1/-1"><small>Moved to</small><a href="#" data-go="' + j.links.to_loan_id.id + '">' + esc(j.links.to_loan_id.loan_no + ' · ' + j.links.to_loan_id.name) + '</a></div>' : '') + '</div>' +
        (open ? '<div class="iv-acts"><button type="button" class="btn btn-brand" data-a="repay">Paid back</button><button type="button" class="btn btn-ghost" data-a="hold">Skip a month</button><button type="button" class="btn btn-ghost" data-a="emi">Change monthly amount</button><button type="button" class="btn btn-ghost" data-a="transfer">Transfer</button><button type="button" class="btn btn-ghost" data-a="close">Close</button></div>' : '') +
        '<div class="iv-acts"><button type="button" class="btn btn-ghost" data-a="del" style="color:var(--c-red)">Delete (entered by mistake)</button></div>' +
        (j.pending.length ? '<div><b>In salaries not paid yet</b><div class="iv-small">' + j.pending.map(function (p) { return mon(p.month) + ': ' + money(p.amount) + ' (' + p.status + ')'; }).join(' · ') + '</div></div>' : '') +
        (j.schedule.length ? '<div><b>Coming months</b><div class="ln-wrap"><table class="ln-tb"><thead><tr><th>Salary of</th><th style="text-align:right">Cut</th><th style="text-align:right">Left after</th></tr></thead><tbody>' + j.schedule.slice(0, 24).map(function (s) {
          return '<tr><td>' + mon(s.month) + (s.held ? ' <span class="pill orange">Skipped</span>' : '') + '</td><td class="n">' + money(s.amount) + '</td><td class="n">' + money(s.left) + '</td></tr>';
        }).join('') + '</tbody></table></div></div>' : '') +
        '<div><b>Ledger</b><div class="ln-wrap"><table class="ln-tb"><thead><tr><th>Date</th><th>What</th><th style="text-align:right">Amount</th></tr></thead><tbody>' + j.txns.map(function (t) {
          var plus = t.kind === 'given' || t.kind === 'transfer_in';
          return '<tr><td>' + INV.date(t.date) + '</td><td>' + KN[t.kind] + '<div class="iv-small iv-muted">' + esc(t.note || '') + (t.pay_mode ? ' · ' + esc(t.pay_mode) : '') + '</div></td><td class="n" style="color:' + (plus ? 'var(--c-red)' : 'var(--c-green)') + '">' + (plus ? '+' : '−') + money(t.amount) + '</td></tr>';
        }).join('') + '</tbody></table></div></div>';
      var d = INV.drawer(l.loan_no + ' · ' + (l.kind === 'advance' ? 'Salary advance' : 'Loan'), esc(l.name), body);
      d.addEventListener('click', function (e) {
        var g = e.target.closest('[data-go]'); if (g) { e.preventDefault(); show(g.dataset.go); return; }
        var b = e.target.closest('[data-a]'); if (!b) return;
        var a = b.dataset.a, u = BASE + '/' + l.id + '/';
        if (a === 'repay') INV.ask('Paid back · ' + l.loan_no, [{ name: 'amount', label: 'Amount (₹)', type: 'number', value: l.balance, min: 1, help: 'Balance ' + money(l.balance) }, { name: 'date', label: 'Date', type: 'date', value: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10), full: false }, { name: 'pay_mode', label: 'By', type: 'select', options: MODES.map(function (m) { return '<option>' + m + '</option>'; }).join(''), full: false }, { name: 'note', label: 'Note (optional)' }], 'Save').then(function (v) { if (v) ewtPost(u + 'repay', v).then(function (x) { done(x, l.id); }); });
        if (a === 'hold') INV.ask('Skip a month · ' + l.loan_no, [{ name: 'month', label: 'Salary month', type: 'select', options: monthOpts(CUR) }, { name: 'on', label: '', type: 'select', options: '<option value="1">Don’t cut this month</option><option value="0">Cut as usual (undo skip)</option>' }, { name: 'note', label: 'Reason (optional)' }], 'Save').then(function (v) { if (v) ewtPost(u + 'hold', v).then(function (x) { done(x, l.id); }); });
        if (a === 'emi') INV.ask('Change monthly amount · ' + l.loan_no, [{ name: 'emi', label: 'Cut each month (₹)', type: 'number', value: l.emi, min: 1, help: 'Balance ' + money(l.balance) }], 'Save').then(function (v) { if (v) ewtPost(u + 'emi', v).then(function (x) { done(x, l.id); }); });
        if (a === 'transfer') INV.ask('Transfer ' + l.loan_no + ' · ' + money(l.balance), [
          { type: 'html', html: '<p class="iv-small iv-muted" style="margin:0">What is left (' + money(l.balance) + ') becomes a new ' + (l.kind === 'advance' ? 'advance' : 'loan') + ' of the other staff member and is cut from their salary. This one is marked transferred.</p>' },
          { name: 'to_user', label: 'Transfer to', type: 'select', options: INV.opts(STAFF.filter(function (s) { return s.id !== +l.user_id; }), null, function (s) { return s.name + (s.designation ? ' · ' + s.designation : ''); }, '— Choose —') },
          { name: 'emi', label: 'Cut each month (₹)', type: 'number', value: Math.min(+l.emi, +l.balance), min: 1, full: false }, { name: 'start_month', label: 'From salary of', type: 'select', options: monthOpts(nextKey()), full: false },
          { name: 'date', label: 'Date', type: 'date', value: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10), full: false }, { name: 'note', label: 'Reason (optional)', ph: 'e.g. Guarantor – staff left', full: false }], 'Transfer').then(function (v) { if (v) ewtPost(u + 'transfer', v).then(function (x) { done(x); }); });
        if (a === 'close') INV.ask('Close ' + l.loan_no, [{ type: 'html', html: '<p class="iv-small" style="margin:0">' + (l.balance > 0 ? 'The balance <b>' + money(l.balance) + '</b> will be written off. To record it as paid back, use “Paid back” instead.' : 'Nothing is left to pay.') + '</p>' }, { name: 'date', label: 'Date', type: 'date', value: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10), full: false }, { name: 'note', label: 'Reason', ph: 'e.g. Waived by management', full: false }], 'Close', l.balance > 0).then(function (v) { if (v) ewtPost(u + 'close', v).then(function (x) { done(x, l.id); }); });
        if (a === 'del') U.confirm({ title: 'Delete ' + l.loan_no + '?', text: 'Only for a loan entered by mistake, with nothing recovered yet.', danger: true, confirmText: 'Delete' }).then(function (ok) { if (ok) ewtPost(u + 'delete', {}).then(function (x) { done(x); }); });
      });
    });
  }
  load();
})();
</script>
<?= $this->endSection() ?>
