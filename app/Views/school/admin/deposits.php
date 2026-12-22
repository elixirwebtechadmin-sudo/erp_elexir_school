<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.dp-sum{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.dp-sum div{background:var(--surface-2);border-radius:12px;padding:8px 10px}.dp-sum small{display:block;font-size:11px;color:var(--muted);font-weight:700}.dp-sum b{font-size:16px}
.dp-calc{border:1.5px dashed var(--line);border-radius:14px;padding:10px 12px;font-size:13.5px;display:grid;gap:4px}.dp-calc div{display:flex;justify-content:space-between}.dp-calc .t{border-top:1px solid var(--line);padding-top:4px;font-weight:800;font-size:15px}
.dp-tb{width:100%;border-collapse:collapse;font-size:13px}.dp-tb td,.dp-tb th{padding:6px 8px;border-bottom:1px solid var(--line);text-align:left}.dp-tb th{font-size:11.5px;color:var(--muted)}.dp-tb .n{text-align:right}
</style>
<section class="page-head">
  <div><h1>Security deposit refund</h1><p>Students who paid a security deposit<?= $heads ? ' (' . esc(implode(', ', $heads)) . ')' : '' ?>. When a student leaves, settle it here: use part for fees still due, deduct for damage if needed, and pay back the rest. The TC can be issued once nothing is held.</p></div>
</section>
<?php if (! $heads): ?><div class="iv-empty" style="margin-bottom:14px">No fee head is marked as a security deposit yet. In <a href="<?= esc($base . '/fees/heads', 'attr') ?>">Fee Heads</a>, tick “Refundable security deposit” on it (new admissions only, taken once), set its amount in Fee Structure and its month in Fee Months.</div><?php endif ?>
<div class="iv-tiles" id="dTiles"></div>
<section class="card blue" style="--ewt-dt-min:900px">
  <div class="iv-f" id="dF">
    <div class="field"><select id="fSt" aria-label="Show"><option value="held">Deposit held</option><option value="left">Held – student left / inactive</option><option value="settled">Settled</option><option value="">All</option></select></div>
    <div class="field"><select id="fClass" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="dTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, money = INV.money, BASE = <?= $J($base . '/fees/deposits') ?>, ROOT = <?= $J($base) ?>, $ = function (s) { return document.querySelector(s); }, rows = [], WANT = +(new URLSearchParams(location.search).get('student') || 0);
  var get = function (u) { return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  var dt = new U.DataTable('#dTable', { title: 'Security deposits', filename: 'security-deposits', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#dF'), data: [], searchPlaceholder: 'Search student, admission no…', emptyText: 'No security deposits.',
    onRowClick: function (r) { open(r.id); },
    columns: [
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc([r.admission_no, r.father_name].filter(Boolean).join(' · ')) + '</div>'; } },
      { key: 'class_name', label: 'Class', render: function (r) { return esc(r.class_name + '-' + r.section) + '<div class="iv-small iv-muted">' + esc(r.session) + '</div>'; } },
      { key: 'status', label: 'Student', render: function (r) { return '<span class="pill ' + (r.status === 'Active' ? 'green' : 'orange') + '">' + esc(r.status === 'Active' ? 'Studying' : r.status) + '</span>' + (r.tc_no ? '<div class="iv-small">TC ' + esc(r.tc_no) + '</div>' : ''); } },
      { key: 'collected', label: 'Deposit paid', render: function (r) { return money(r.collected) + (r.unpaid > 0 ? '<div class="iv-small" style="color:var(--c-red)">' + money(r.unpaid) + ' not paid yet</div>' : ''); } },
      { key: 'held', label: 'Held now', render: function (r) { return r.held > 0 ? '<b style="color:var(--c-orange)">' + money(r.held) + '</b>' : '<span class="pill green">Settled</span>'; } },
      { key: 'due', label: 'Fees due', render: function (r) { return r.due > 0 ? '<b style="color:var(--c-red)">' + money(r.due) + '</b>' : '<span class="iv-muted">—</span>'; } },
      { key: 'x', label: '', sortable: false, render: function (r) { return '<button type="button" class="btn ' + (r.held > 0 ? 'btn-brand' : 'btn-ghost') + '" data-action="open">' + (r.held > 0 ? 'Refund / settle' : 'View') + '</button>'; } }
    ] });
  dt.on('action', function (e) { open(e.row.id); });
  function load() {
    get(BASE + '/data').then(function (j) {
      rows = j.rows; dt.setData(rows); filt();
      var s = function (f, k) { return rows.filter(f).reduce(function (a, r) { return a + (+r[k]); }, 0); }, held = function (r) { return r.held > 0; };
      $('#dTiles').innerHTML = '<div class="iv-tile"><small>Students with deposit</small><b>' + rows.length + '</b></div><div class="iv-tile"><small>Held now</small><b style="color:var(--c-orange)">' + money(s(held, 'held')) + '</b></div>' +
        '<div class="iv-tile' + (rows.filter(function (r) { return held(r) && r.status !== 'Active'; }).length ? ' warn' : '') + '"><small>Held – student left</small><b>' + rows.filter(function (r) { return held(r) && r.status !== 'Active'; }).length + '</b></div>' +
        '<div class="iv-tile"><small>Collected (all)</small><b>' + money(s(function () { return true; }, 'collected')) + '</b></div>';
      if (WANT) { open(WANT); WANT = 0; }
    });
  }
  function filt() { var st = $('#fSt').value, c = $('#fClass').value; dt.setFilter(function (r) { return (!c || String(r.class_id) === c) && (!st || (st === 'held' ? r.held > 0 : st === 'left' ? r.held > 0 && r.status !== 'Active' : r.held <= 0)); }); }
  $('#fSt').onchange = filt; $('#fClass').onchange = filt;
  function open(id) {
    get(BASE + '/' + id).then(function (j) {
      if (j.error) return U.notify.error(j.error);
      var d = j.deposit, s = j.student, due = +j.due.due;
      var body = '<div class="dp-sum"><div><small>Deposit paid</small><b>' + money(d.collected) + '</b></div><div><small>Settled before</small><b>' + money(d.settled) + '</b></div><div><small>Held now</small><b style="color:var(--c-orange)">' + money(d.held) + '</b></div></div>' +
        (j.paid.length ? '<div class="iv-small iv-muted">Paid: ' + j.paid.map(function (p) { return esc(p.head) + ' ' + money(p.paid) + ' (receipt ' + esc(p.receipt_no) + ', ' + INV.date(p.paid_on) + ')'; }).join(' · ') + '</div>' : '') +
        (d.held > 0 ? '<form id="dpF" class="iv-form">' +
          '<div class="field full" style="margin:0"><label>Fees due now</label><div>' + (due > 0 ? '<b style="color:var(--c-red)">' + money(due) + '</b> <span class="iv-small iv-muted">' + j.due.heads.map(function (h) { return esc(h.name) + ' ' + money(h.amount); }).join(' · ') + '</span>' : '<span class="pill green">No fees due</span>') + '</div></div>' +
          '<div class="field" style="margin:0"><label for="dA">Adjust against fees due (₹)</label><input id="dA" name="adjusted" type="number" min="0" max="' + Math.min(due, d.held) + '" value="' + Math.min(due, d.held) + '"' + (due > 0 ? '' : ' disabled') + '></div>' +
          '<div class="field" style="margin:0"><label for="dD">Deduct (₹)</label><input id="dD" name="deducted" type="number" min="0" value="0"></div>' +
          '<div class="field full" style="margin:0"><label for="dDN">Reason for deduction</label><input id="dDN" name="deduct_note" placeholder="e.g. Library book lost, broken furniture"></div>' +
          '<div class="dp-calc full" id="dCalc"></div>' +
          '<div class="field" style="margin:0"><label for="dM">Paid back by</label><select id="dM" name="pay_mode"><option>Cash</option><option>Bank</option><option>Cheque</option><option>UPI</option></select></div>' +
          '<div class="field" style="margin:0"><label for="dR">Cheque / UTR no.</label><input id="dR" name="reference"></div>' +
          '<div class="field" style="margin:0"><label for="dT">Paid to</label><input id="dT" name="paid_to" value="' + esc(s.father_name || '') + '"></div>' +
          '<div class="field" style="margin:0"><label for="dDt">Date</label><input id="dDt" name="date" type="date" value="' + new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10) + '"></div>' +
          '<div class="field full" style="margin:0"><label for="dN">Note (optional)</label><input id="dN" name="note"></div>' +
          '<div class="full iv-acts" style="justify-content:flex-end"><button class="btn btn-brand" type="submit">Settle deposit</button></div></form>' : '<p class="iv-small" style="margin:0"><span class="pill green">Nothing held</span> The TC can be issued from the <a href="' + ROOT + '/students/' + s.id + '#documents">student’s page</a>.</p>') +
        (j.refunds.length ? '<div><b>Settlements</b><table class="dp-tb"><thead><tr><th>No. / date</th><th class="n">Fees</th><th class="n">Deducted</th><th class="n">Paid back</th><th></th></tr></thead><tbody>' + j.refunds.map(function (r) {
          return '<tr' + (r.status === 'cancelled' ? ' style="opacity:.55"' : '') + '><td><b>' + esc(r.refund_no) + '</b><div class="iv-small iv-muted">' + INV.date(r.refund_date) + ' · ' + esc(r.pay_mode || '') + (r.status === 'cancelled' ? ' · cancelled' : '') + '</div></td><td class="n">' + money(r.adjusted) + '</td><td class="n">' + money(r.deducted) + (r.deduct_note ? '<div class="iv-small iv-muted">' + esc(r.deduct_note) + '</div>' : '') + '</td><td class="n"><b>' + money(r.refunded) + '</b></td>' +
            '<td><span class="iv-acts"><a class="btn btn-ghost" target="_blank" href="' + BASE + '/voucher/' + r.id + '">Voucher</a>' + (r.status === 'done' ? '<button type="button" class="btn btn-ghost" data-cx="' + r.id + '" style="color:var(--c-red)">Cancel</button>' : '') + '</span></td></tr>';
        }).join('') + '</tbody></table></div>' : '');
      var dr = INV.drawer(s.name + ' · Security deposit', esc([s.admission_no, s.father_name].filter(Boolean).join(' · ')), body);
      var f = dr.querySelector('#dpF');
      if (f) {
        var calc = function () {
          var a = +f.adjusted.value || 0, x = +f.deducted.value || 0, back = d.held - a - x;
          dr.querySelector('#dCalc').innerHTML = '<div><span>Held</span><b>' + money(d.held) + '</b></div>' + (a ? '<div><span>− Used for fees due</span><b>' + money(a) + '</b></div>' : '') + (x ? '<div><span>− Deducted</span><b>' + money(x) + '</b></div>' : '') +
            '<div class="t"><span>Pay back</span><span style="color:' + (back < 0 ? 'var(--c-red)' : 'var(--c-green)') + '">' + money(back) + '</span></div>';
        };
        f.oninput = calc; calc();
        f.onsubmit = function (e) {
          e.preventDefault(); var v = {}; new FormData(f).forEach(function (x, k) { v[k] = x; });
          if (!f.adjusted.disabled) v.adjusted = f.adjusted.value; else v.adjusted = 0;
          U.confirm({ title: 'Settle the security deposit?', text: 'Pay back ' + money(d.held - (+v.adjusted || 0) - (+v.deducted || 0)) + (+v.adjusted ? ' and record ' + money(v.adjusted) + ' as fees paid from the deposit' : '') + '.', confirmText: 'Settle' }).then(function (ok) {
            if (ok) ewtPost(BASE + '/' + s.id + '/settle', v).then(function (x) { if (x.error) return U.notify.error(x.error); U.notify.success(x.message); window.open(BASE + '/voucher/' + x.id, '_blank'); INV.close(); load(); });
          });
        };
      }
      dr.addEventListener('click', function (e) {
        var c = e.target.closest('[data-cx]'); if (!c) return;
        INV.ask('Cancel this settlement?', [{ name: 'reason', label: 'Reason', ph: 'e.g. Entered by mistake' }, { type: 'html', html: '<p class="iv-small iv-muted" style="margin:0">The deposit is held again; a fee receipt made from it is cancelled too.</p>' }], 'Cancel settlement', true)
          .then(function (v) { if (v) ewtPost(BASE + '/refund/' + c.dataset.cx + '/cancel', v).then(function (x) { if (x.error) return U.notify.error(x.error); U.notify.success(x.message); INV.close(); load(); }); });
      });
    });
  }
  load();
})();
</script>
<?= $this->endSection() ?>
