<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.sl-miss{border:1.5px solid color-mix(in srgb,var(--c-orange) 45%,var(--line));background:color-mix(in srgb,var(--c-orange) 6%,var(--surface));border-radius:16px;padding:12px 14px;margin-bottom:14px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center;font-size:13.5px}
.ed-r{display:grid;grid-template-columns:minmax(0,1fr) 120px;gap:10px;align-items:center;padding:5px 0;border-bottom:1px dashed var(--line);font-size:13.5px}
.ed-r small{display:block;color:var(--muted);font-size:11.5px}.ed-r small.ed{color:var(--c-orange);font-weight:700}
.ed-r input{min-height:40px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;color:var(--ink);width:100%;text-align:right}
.ed-r input.ov{border-color:var(--c-orange)}
.ed-s{font-weight:800;font-size:13px;color:var(--muted);margin-top:6px}
.ed-2{display:grid;grid-template-columns:120px minmax(0,1fr);gap:8px}.ed-2 input{min-height:40px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;color:var(--ink);width:100%}
.ed-sum{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}.ed-sum div{background:var(--surface-2);border-radius:12px;padding:7px 9px}.ed-sum small{display:block;font-size:11px;color:var(--muted);font-weight:700}.ed-sum b{font-size:14px}
@media (max-width:520px){.ed-sum{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<section class="page-head">
  <div><h1>Monthly salary</h1><p>Make the month’s salary from each person’s structure: unpaid leave is cut, loan and advance instalments are taken. Change anything for the month (Salary Edit) on screen or in Excel, then lock and pay.</p></div>
  <div class="page-actions">
    <a class="btn btn-ghost" id="bExp" href="#"><?= ic('download') ?>Export to Excel</a>
    <label class="btn btn-ghost" style="cursor:pointer"><?= ic('upload') ?>Import<input type="file" id="fImp" accept=".csv,text/csv" hidden></label>
  </div>
</section>
<div class="hr-bar">
  <select id="fMonth" aria-label="Salary month"><?php foreach ($months as $m): ?><option value="<?= $m['key'] ?>"<?= $month && $m['key'] === $month['key'] ? ' selected' : '' ?>><?= esc($m['label']) ?></option><?php endforeach ?></select>
  <button type="button" class="btn btn-brand" id="bGen">Make / refresh salary</button>
</div>
<div id="sMiss"></div>
<div class="iv-tiles" id="sTiles"></div>
<section class="card blue" style="--ewt-dt-min:900px">
  <div class="iv-f" id="sF"><div class="field"><select id="fSt" aria-label="Status"><option value="">All</option><option value="draft">Draft</option><option value="locked">Locked</option><option value="paid">Paid</option></select></div></div>
  <div id="sTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, money = INV.money, BASE = <?= $J($base . '/hr') ?>, $ = function (s) { return document.querySelector(s); }, data = null;
  var get = function (u) { return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  var ST = { draft: ['Draft', 'blue'], locked: ['Locked', 'orange'], paid: ['Paid', 'green'] };
  var ids = function (rows, st) { return rows.filter(function (r) { return !st || r.status === st; }).map(function (r) { return r.id; }); };
  var dt = new U.DataTable('#sTable', { title: 'Monthly salary', filename: 'monthly-salary', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#sF'), data: [], searchPlaceholder: 'Search staff…', selectable: true, emptyText: 'No salary made for this month yet.',
    selectionActions: [
      { label: 'Lock', onClick: function (s) { act('lock', ids(s, 'draft')); } },
      { label: 'Unlock', onClick: function (s) { act('unlock', ids(s, 'locked')); } },
      { label: 'Payslips', onClick: function (s) { window.open(BASE + '/payslips?month=' + $('#fMonth').value + '&ids=' + ids(s).join(','), '_blank'); } },
      { label: 'Remove drafts', danger: true, onClick: function (s) { var x = ids(s, 'draft'); U.confirm({ title: 'Remove ' + x.length + ' draft salar' + (x.length === 1 ? 'y' : 'ies') + '?', text: 'They can be made again with “Make / refresh salary”.', danger: true, confirmText: 'Remove' }).then(function (ok) { if (ok) ewtPost(BASE + '/salary/remove', { month: $('#fMonth').value, 'ids[]': x }).then(done); }); } }
    ],
    columns: [
      { key: 'name', label: 'Staff', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc([r.employee_code, r.designation].filter(Boolean).join(' · ')) + '</div>'; } },
      { key: 'paid_days', label: 'Days', render: function (r) { return '<b>' + (+r.paid_days) + '</b> / ' + (+r.month_days) + (r.lwp > 0 ? '<div class="iv-small" style="color:var(--c-red)">' + (+r.lwp) + ' unpaid</div>' : ''); } },
      { key: 'gross', label: 'Gross', render: function (r) { return money(r.gross); } },
      { key: 'deductions', label: 'Deductions', render: function (r) { return money(r.deductions); } },
      { key: 'recoveries', label: 'Loans / adv.', render: function (r) { return r.recoveries ? money(r.recoveries) : '—'; } },
      { key: 'net', label: 'Net pay', render: function (r) { return '<b style="color:var(--c-green)">' + money(r.net) + '</b>'; } },
      { key: 'status', label: 'Status', render: function (r) { var s = ST[r.status]; return '<span class="pill ' + s[1] + '">' + s[0] + '</span>' + (Object.keys(r.inputs || {}).length ? ' <span class="pill" title="Changed for this month">Edited</span>' : '') + (r.voucher_no ? '<div class="iv-small iv-muted">' + esc(r.voucher_no) + '</div>' : ''); } },
      { key: 'x', label: '', sortable: false, render: function (r) { return '<button type="button" class="btn ' + (r.status === 'draft' ? 'btn-ghost' : 'btn-ghost') + '" data-action="edit">' + (r.status === 'draft' ? 'Edit' : 'View') + '</button>'; } }
    ] });
  dt.on('action', function (e) { edit(e.row); });
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); if (j.no_structure && j.no_structure.length) U.notify.info('No salary structure: ' + j.no_structure.join(', ')); load(); }
  function act(a, x) { if (!x.length) return U.notify.info(a === 'lock' ? 'Choose draft salaries to lock.' : 'Choose locked salaries to unlock.'); ewtPost(BASE + '/salary/lock', { month: $('#fMonth').value, action: a, 'ids[]': x }).then(done); }
  function load() {
    var mk = $('#fMonth').value, u = new URL(location.href); u.searchParams.set('month', mk); history.replaceState(null, '', u);
    $('#bExp').href = BASE + '/salary/export?month=' + mk;
    get(BASE + '/salary/data?month=' + mk).then(function (j) {
      if (j.error) return U.notify.error(j.error);
      data = j; dt.setData(j.rows); filt();
      var R = j.rows, sum = function (k) { return R.reduce(function (a, r) { return a + (+r[k]); }, 0); }, c = function (s) { return R.filter(function (r) { return r.status === s; }).length; };
      $('#sTiles').innerHTML = '<div class="iv-tile"><small>Staff</small><b>' + R.length + '</b></div><div class="iv-tile"><small>Gross</small><b>' + money(sum('gross')) + '</b></div><div class="iv-tile"><small>Deductions</small><b>' + money(sum('deductions')) + '</b></div>' +
        '<div class="iv-tile"><small>Loans / advances</small><b>' + money(sum('recoveries')) + '</b></div><div class="iv-tile"><small>Net pay</small><b style="color:var(--c-green)">' + money(sum('net')) + '</b></div>' +
        '<div class="iv-tile"><small>Draft · Locked · Paid</small><b>' + c('draft') + ' · ' + c('locked') + ' · ' + c('paid') + '</b></div>';
      var m = j.missing, noS = m.filter(function (x) { return !x.structure; });
      $('#sMiss').innerHTML = m.length ? '<div class="sl-miss"><span><b>' + m.length + ' staff not in this month’s salary yet.</b>' + (noS.length ? '<br><span class="iv-muted">No salary structure: ' + noS.slice(0, 8).map(function (x) { return esc(x.name); }).join(', ') + (noS.length > 8 ? ' +' + (noS.length - 8) + ' more' : '') + ' – <a href="' + BASE + '/structure">set it</a></span>' : '') + '</span>' +
        (m.length > noS.length ? '<button type="button" class="btn btn-brand" id="bGen2">Add them</button>' : '') + '</div>' : '';
      var g2 = $('#bGen2'); if (g2) g2.onclick = gen;
    });
  }
  function filt() { var s = $('#fSt').value; dt.setFilter(function (r) { return !s || r.status === s; }); }
  $('#fSt').onchange = filt; $('#fMonth').onchange = load;
  function gen() { ewtPost(BASE + '/salary/generate', { month: $('#fMonth').value }).then(done); }
  $('#bGen').onclick = gen;
  $('#fImp').onchange = function () {
    var f = this.files[0]; if (!f) return; var fd = new FormData(); fd.append('file', f); fd.append('month', $('#fMonth').value); this.value = '';
    ewtPost(BASE + '/salary/import', fd).then(done);
  };
  /* Salary Edit */
  function edit(r) {
    var H = data.heads, ov = (r.inputs || {}).heads || {}, lov = (r.inputs || {}).loans || {}, ro = r.status !== 'draft', byHead = {}, byLoan = {};
    r.lines.forEach(function (l) { if (l.head_id) byHead[l.head_id] = l; if (l.loan_id) byLoan[l.loan_id] = l; });
    var row = function (h) {
      var l = byHead[h.id]; if (!l && !(h.id in ov)) return '';
      var edited = h.id in ov;
      return '<div class="ed-r"><span><b>' + esc(h.name) + '</b>' + (l ? '<small' + (edited ? ' class="ed"' : '') + '>' + (edited ? 'Changed for this month (worked out: ' + money(l.full * r.paid_days / r.month_days) + ')' : 'Full month ' + money(l.full)) + '</small>' : '') + '</span>' +
        '<input type="number" min="0" step="1" data-h="' + h.id + '" data-v="' + (l ? l.amount : 0) + '" value="' + (l ? l.amount : 0) + '"' + (edited ? ' class="ov" data-ov="1"' : '') + (ro ? ' disabled' : '') + ' aria-label="' + esc(h.name) + '"></div>';
    };
    var auto = +r.auto_lwp, manual = 'lwp' in (r.inputs || {});
    var body = '<div class="ed-sum" id="edSum"></div>' +
      '<div class="ed-r"><span><b>Unpaid days</b><small>Automatic: ' + auto + ' (from leave, staff attendance and the monthly leave rule)' + (manual ? ' · <b class="ed" style="color:var(--c-orange)">typed for this month</b>' : '') + '</small></span><input type="number" min="0" step="0.5" max="' + r.month_days + '" id="edLwp" value="' + (+r.lwp) + '"' + (ro ? ' disabled' : '') + ' aria-label="Unpaid days"></div>' +
      '<div class="ed-s">Earnings</div>' + H.filter(function (h) { return h.type === 'earning'; }).map(row).join('') +
      (function () { var rl = r.lines.filter(function (l) { return l.reward; })[0], has = 'reward' in (r.inputs || {}); if (!rl && !has) return ''; var cur = rl ? rl.amount : 0;
        return '<div class="ed-r"><span><b>' + esc(rl ? rl.name : 'Leave compensation') + '</b><small' + (has ? ' class="ed"' : '') + '>No leave this month (monthly leave rule)' + (has ? ' · changed for this month' : '') + '</small></span><input type="number" min="0" data-r="1" data-v="' + cur + '" value="' + cur + '"' + (has ? ' data-ov="1" class="ov"' : '') + (ro ? ' disabled' : '') + ' aria-label="Leave compensation"></div>'; })() +
      '<div class="ed-2"><input type="number" min="0" id="edOE" placeholder="₹ Other" value="' + esc((r.inputs || {}).other_earn || '') + '"' + (ro ? ' disabled' : '') + ' aria-label="Other earning"><input id="edOEN" placeholder="Other earning – e.g. Arrears, Bonus, Exam duty" value="' + esc((r.inputs || {}).other_earn_note || '') + '"' + (ro ? ' disabled' : '') + ' aria-label="Other earning note"></div>' +
      '<div class="ed-s">Deductions</div>' + H.filter(function (h) { return h.type === 'deduction'; }).map(row).join('') +
      '<div class="ed-2"><input type="number" min="0" id="edOD" placeholder="₹ Other" value="' + esc((r.inputs || {}).other_ded || '') + '"' + (ro ? ' disabled' : '') + ' aria-label="Other deduction"><input id="edODN" placeholder="Other deduction – e.g. Fine, Canteen" value="' + esc((r.inputs || {}).other_ded_note || '') + '"' + (ro ? ' disabled' : '') + ' aria-label="Other deduction note"></div>' +
      (r.loans.length || r.recoveries ? '<div class="ed-s">Loans &amp; advances</div>' + (r.loans.length ? r.loans : r.lines.filter(function (l) { return l.loan_id; }).map(function (l) { return { id: l.loan_id, loan_no: l.name, emi: l.full, left: 0, held: false }; })).map(function (l) {
        var cur = byLoan[l.id] ? byLoan[l.id].amount : 0;
        return '<div class="ed-r"><span><b>' + esc(l.loan_no) + '</b><small' + (l.id in lov ? ' class="ed"' : '') + '>' + (l.held ? 'Skipped this month · ' : '') + 'Monthly ' + money(l.emi) + (l.left ? ' · left ' + money(l.left) : '') + (l.id in lov ? ' · changed for this month' : '') + '</small></span><input type="number" min="0" data-l="' + l.id + '" data-v="' + cur + '" value="' + cur + '"' + (l.id in lov ? ' data-ov="1" class="ov"' : '') + (ro ? ' disabled' : '') + ' aria-label="' + esc(l.loan_no) + '"></div>';
      }).join('') : '') +
      '<div class="field" style="margin:0"><label for="edRem">Remarks (on the payslip)</label><input id="edRem" value="' + esc(r.remarks || '') + '"' + (ro ? ' disabled' : '') + '></div>' +
      (ro ? '<p class="iv-small iv-muted" style="margin:0">' + (r.status === 'paid' ? 'Paid on ' + INV.date(r.paid_on) + ' by ' + esc(r.pay_mode) + (r.voucher_no ? ' · ' + esc(r.voucher_no) : '') + '. Undo the payment in Pay Salary to change it.' : 'Locked. Unlock it to change.') + '</p>' :
        '<div class="iv-acts" style="justify-content:space-between"><button type="button" class="btn btn-ghost" id="edReset">Undo all changes</button><button type="button" class="btn btn-brand" id="edSave">Save &amp; recalculate</button></div>') +
      '<div class="iv-acts"><a class="btn btn-ghost" target="_blank" href="' + BASE + '/payslips?month=' + $('#fMonth').value + '&ids=' + r.id + '">Payslip</a></div>';
    var d = INV.drawer(r.name + ' · ' + data.month.label, esc([r.employee_code, r.designation].filter(Boolean).join(' · ')), body);
    d.querySelector('#edSum').innerHTML = '<div><small>Gross</small><b>' + money(r.gross) + '</b></div><div><small>Deductions</small><b>' + money(r.deductions) + '</b></div><div><small>Loans</small><b>' + money(r.recoveries) + '</b></div><div><small>Net</small><b style="color:var(--c-green)">' + money(r.net) + '</b></div>';
    if (ro) return;
    var send = function (reset) {
      var v = { remarks: d.querySelector('#edRem').value };
      if (!reset) {
        var lw = d.querySelector('#edLwp').value; if (manual || +lw !== +r.lwp) v.lwp = lw;
        d.querySelectorAll('input[data-h]').forEach(function (i) { if (i.dataset.ov || +i.value !== +i.dataset.v) v['heads[' + i.dataset.h + ']'] = i.value; });
        d.querySelectorAll('input[data-l]').forEach(function (i) { if (i.dataset.ov || +i.value !== +i.dataset.v) v['loans[' + i.dataset.l + ']'] = i.value; });
        var rw = d.querySelector('input[data-r]'); if (rw && (rw.dataset.ov || +rw.value !== +rw.dataset.v)) v.reward = rw.value;
        v.other_earn = d.querySelector('#edOE').value; v.other_earn_note = d.querySelector('#edOEN').value; v.other_ded = d.querySelector('#edOD').value; v.other_ded_note = d.querySelector('#edODN').value;
      }
      ewtPost(BASE + '/salary/' + r.id + '/edit', v).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); if (j.row) { j.row.loans = r.loans; j.row.auto_lwp = r.auto_lwp; edit(j.row); } });
    };
    d.querySelectorAll('input[data-h],input[data-l]').forEach(function (i) { i.addEventListener('input', function () { i.classList.toggle('ov', !!i.dataset.ov || +i.value !== +i.dataset.v); }); });
    d.querySelector('#edSave').onclick = function () { send(false); };
    d.querySelector('#edReset').onclick = function () { U.confirm({ title: 'Undo all changes for this month?', text: 'Unpaid days, amounts and other earnings / deductions go back to the worked-out ones.', confirmText: 'Undo changes' }).then(function (ok) { if (ok) send(true); }); };
  }
  load();
})();
</script>
<?= $this->endSection() ?>
