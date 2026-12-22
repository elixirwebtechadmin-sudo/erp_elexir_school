<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.iv-seg{flex-wrap:wrap;width:auto!important;max-width:100%}
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.lv-dot{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;vertical-align:0}
.lv-grid{overflow-x:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface)}
.lv-grid table{border-collapse:collapse;width:100%;font-size:13px}.lv-grid th,.lv-grid td{padding:8px 10px;border-bottom:1px solid var(--line);text-align:center;white-space:nowrap}
.lv-grid th{background:var(--surface-2);font-size:12px;color:var(--muted)}.lv-grid td:first-child,.lv-grid th:first-child{text-align:left;position:sticky;left:0;background:var(--surface)}
.lv-grid th:first-child{background:var(--surface-2)}
.lv-grid input{width:70px;min-height:36px;border-radius:9px;border:1.5px solid var(--line);background:var(--surface);text-align:center;font:inherit;color:var(--ink)}
.lv-b small{display:block;font-size:11px;color:var(--muted)}.lv-b b.neg{color:var(--c-red)}
</style>
<section class="page-head">
  <div><h1>Leave management</h1><p>Enter staff leave, see each person’s balance, set how many days each designation gets in the session, and the leave types. Unpaid leave cuts the salary of that month.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-brand" id="bAdd"><?= ic('plus') ?>Enter leave</button></div>
</section>
<div class="iv-seg" role="tablist" style="margin-bottom:14px"><label><input type="radio" name="tab" value="e" checked>Leave entries</label><label><input type="radio" name="tab" value="b">Balances</label><label><input type="radio" name="tab" value="m">Leave master</label><label><input type="radio" name="tab" value="r">Monthly leave rule</label><label><input type="radio" name="tab" value="t">Leave types</label></div>
<section id="tE" class="card blue" style="--ewt-dt-min:760px">
  <div class="iv-f" id="eF">
    <div class="field"><select id="fUser" aria-label="Staff"><option value="">All staff</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fType" aria-label="Leave type"><option value="">All types</option><?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>"><?= esc($t['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fMonth" aria-label="Month"><option value="">Whole session</option><?php foreach ($months as $m): ?><option value="<?= $m['key'] ?>"><?= esc($m['label']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fStatus" aria-label="Status"><option value="approved">Approved</option><option value="pending">Waiting for approval</option><option value="rejected">Rejected</option><option value="cancelled">Cancelled</option><option value="all">All</option></select></div>
  </div>
  <div id="eTable"></div>
</section>
<section id="tB" hidden><div class="lv-grid" id="bGrid"></div></section>
<section id="tM" hidden>
  <p class="iv-small iv-muted" style="margin-top:0">Days a session for each leave type. “All staff” is the default; a designation’s number wins over it, and a number for one person wins over both. Leave a box empty to use the default.</p>
  <div class="lv-grid" id="mGrid"></div>
  <h3 style="margin:18px 0 8px;font-size:15px">For one person</h3>
  <div class="hr-bar"><select id="qUser" aria-label="Staff"><option value="">— Choose staff —</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?><?= $s['designation'] ? ' · ' . esc($s['designation']) : '' ?></option><?php endforeach ?></select></div>
  <div class="lv-grid" id="uGrid"></div>
</section>
<section id="tR" hidden>
  <p class="iv-small iv-muted" style="margin-top:0">For schools that allow a number of leave days every month. With a rule, <b>all</b> leave (any type), absent days and half days in the month are added up; days up to the free days are not cut, the rest are cut from salary. A month with no leave can earn a reward. Example – 1 free day: 0 leave → reward, 1 day → nothing cut, 1.5 days → half a day cut. A rule for a designation wins over the one for all staff; staff without a rule follow their leave types (only unpaid leave and absent days are cut).</p>
  <div class="iv-list" id="rList"></div>
  <button type="button" class="btn btn-ghost" id="bRule" style="margin-top:10px"><?= ic('plus') ?>Add rule</button>
</section>
<section id="tT" hidden>
  <div class="iv-list" id="tList"></div>
  <button type="button" class="btn btn-ghost" id="bType" style="margin-top:10px"><?= ic('plus') ?>Add leave type</button>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/hr/leave') ?>, TYPES = <?= $J($types) ?>, STAFF = <?= $J($staff) ?>, DES = <?= $J($designations) ?>, $ = function (s) { return document.querySelector(s); };
  var get = function (u) { return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  var active = TYPES.filter(function (t) { return +t.active; });
  var dt = new U.DataTable('#eTable', { title: 'Staff leave', filename: 'staff-leave', pageSize: 25, pageSizes: [25, 50, 100, 500], toolbar: $('#eF'), data: [], searchPlaceholder: 'Search staff, reason…', emptyText: 'No leave entered.',
    columns: [
      { key: 'name', label: 'Staff', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(r.designation || '') + '</div>'; } },
      { key: 'code', label: 'Type', render: function (r) { return '<span class="lv-dot" style="background:' + esc(r.color) + '"></span><b>' + esc(r.code) + '</b>' + (+r.paid ? '' : ' <span class="pill red">Unpaid</span>'); } },
      { key: 'from_date', label: 'Dates', render: function (r) { return INV.date(r.from_date) + (r.to_date !== r.from_date ? ' – ' + INV.date(r.to_date) : '') + (+r.half_day ? ' <span class="pill blue">Half day</span>' : ''); } },
      { key: 'days', label: 'Days', render: function (r) { return '<b>' + (+r.days) + '</b>'; } },
      { key: 'reason', label: 'Reason', render: function (r) { return esc(r.reason || '—') + (r.doc_path ? ' <a href="' + BASE + '/' + r.id + '/doc" target="_blank" rel="noopener">📎</a>' : '') + '<div class="iv-small iv-muted">by ' + esc(r.created_name || '—') + ' · ' + INV.when(r.created_at) + '</div>'; } },
      { key: 'x', label: '', sortable: false, render: function (r) { return r.status === 'approved' ? '<button type="button" class="btn btn-ghost" data-action="cancel" style="color:var(--c-red)">Cancel</button>' : r.status === 'pending' ? '<a class="btn btn-ghost" href="' + <?= $J($base . '/leave-requests') ?> + '">Waiting – open</a>' : '<span class="pill">' + (r.status === 'rejected' ? 'Rejected' : 'Cancelled') + '</span>'; } }
    ] });
  dt.on('action', function (e) {
    if (e.action === 'cancel') U.confirm({ title: 'Cancel this leave?', text: e.row.name + ' · ' + e.row.code + ' · ' + (+e.row.days) + ' day(s). The days go back to the balance.', danger: true, confirmText: 'Cancel leave' })
      .then(function (ok) { if (ok) ewtPost(BASE + '/' + e.row.id + '/cancel', {}).then(done); });
  });
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); }
  function load() {
    var q = '?user=' + $('#fUser').value + '&type=' + $('#fType').value + '&month=' + $('#fMonth').value + '&status=' + $('#fStatus').value;
    get(BASE + '/data' + q).then(function (j) { dt.setData(j.rows); });
    var t = document.querySelector('input[name=tab]:checked').value;
    if (t === 'b') balances(); if (t === 'm') master();
  }
  ['#fUser', '#fType', '#fMonth', '#fStatus'].forEach(function (s) { $(s).onchange = load; });
  /* enter leave */
  function enter(over) {
    var o = INV.opts;
    INV.ask('Enter leave', [
      { name: 'user_id', label: 'Staff', type: 'select', options: o(STAFF, over && over.user_id, function (s) { return s.name + (s.designation ? ' · ' + s.designation : ''); }, '— Choose —') },
      { name: 'type_id', label: 'Leave type', type: 'select', options: o(active, over && over.type_id, function (t) { return t.name + ' (' + t.code + ')' + (+t.paid ? '' : ' – unpaid'); }), full: false },
      { type: 'html', html: '<div id="lvBal" class="iv-small iv-muted"></div>', full: false },
      { name: 'from_date', label: 'From', type: 'date', value: over ? over.from_date : new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10), full: false },
      { name: 'to_date', label: 'To', type: 'date', value: over ? over.to_date : '', full: false },
      { type: 'html', html: '<label class="iv-chk"><input type="checkbox" name="half_day" value="1"' + (over && over.half_day ? ' checked' : '') + '> Half day (one date only)</label>' },
      { name: 'reason', label: 'Reason (optional)', value: over ? over.reason : '', ph: 'e.g. Fever, family function' },
      { type: 'html', html: over ? '<label class="iv-chk" style="color:var(--c-red)"><input type="checkbox" name="allow_over" value="1"> Allow beyond balance</label>' : '' }
    ], 'Save leave').then(function (v) {
      if (!v) return;
      ewtPost(BASE + '/save', v).then(function (j) { if (j.over) { U.notify.error(j.error); return enter(v); } done(j); });
    });
    setTimeout(function () {
      var u = $('#ivf_user_id'), t = $('#ivf_type_id'), b = $('#lvBal'); if (!u) return;
      var show = function () {
        if (!u.value) { b.textContent = ''; return; }
        get(BASE + '/balances').then(function (j) {
          var r = j.rows.filter(function (x) { return String(x.id) === u.value; })[0]; if (!r) return;
          b.innerHTML = '<b>Balance</b><br>' + j.types.map(function (t) { var x = r.b[t.id] || {}; return esc(t.code) + ': ' + (+t.paid ? '<b>' + (+x.balance) + '</b> of ' + (+x.quota) : 'taken ' + (+x.taken || 0)); }).join(' · ');
        });
      };
      u.onchange = show; t.onchange = show; show();
    }, 80);
  }
  $('#bAdd').onclick = function () { enter(null); };
  /* balances */
  function balances() {
    get(BASE + '/balances').then(function (j) {
      var T = j.types;
      $('#bGrid').innerHTML = '<table><thead><tr><th>Staff</th>' + T.map(function (t) { return '<th><span class="lv-dot" style="background:' + esc(t.color) + '"></span>' + esc(t.code) + '</th>'; }).join('') + '</tr></thead><tbody>' + j.rows.map(function (r) {
        return '<tr><td><b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(r.designation || '') + '</div></td>' + T.map(function (t) {
          var x = r.b[t.id] || { quota: 0, taken: 0, balance: 0 };
          return '<td class="lv-b">' + (+t.paid ? '<b class="' + (x.balance < 0 ? 'neg' : '') + '">' + (+x.balance) + '</b><small>' + (+x.taken) + ' of ' + (+x.quota) + ' taken</small>' : '<b>' + (+x.taken) + '</b><small>days taken</small>') + '</td>';
        }).join('') + '</tr>';
      }).join('') + '</tbody></table>';
    });
  }
  /* leave master */
  var Q = [];
  function qv(t, d, u) { var r = Q.filter(function (x) { return +x.type_id === t && (x.designation || '') === (d || '') && +x.user_id === (u || 0); })[0]; return r ? +r.days : ''; }
  function master() {
    get(BASE + '/quota').then(function (j) {
      Q = j.rows;
      var cols = [''].concat(DES);
      $('#mGrid').innerHTML = '<table><thead><tr><th>Leave type</th>' + cols.map(function (d) { return '<th>' + (d ? esc(d) : 'All staff') + '</th>'; }).join('') + '</tr></thead><tbody>' + active.map(function (t) {
        return '<tr><td><span class="lv-dot" style="background:' + esc(t.color) + '"></span><b>' + esc(t.name) + '</b>' + (+t.paid ? '' : ' <span class="iv-small iv-muted">(unpaid)</span>') + '</td>' + cols.map(function (d) {
          var v = qv(t.id, d, 0);
          return '<td><input type="number" min="0" step="0.5" data-t="' + t.id + '" data-d="' + esc(d) + '" value="' + v + '" placeholder="' + (d ? '' : +t.days) + '" aria-label="' + esc(t.code + ' ' + (d || 'all staff')) + '"></td>';
        }).join('') + '</tr>';
      }).join('') + '</tbody></table>';
      user();
    });
  }
  function user() {
    var u = +$('#qUser').value;
    if (!u) { $('#uGrid').innerHTML = ''; return; }
    $('#uGrid').innerHTML = '<table><thead><tr><th>Leave type</th><th>Days for this person</th></tr></thead><tbody>' + active.filter(function (t) { return +t.paid; }).map(function (t) {
      return '<tr><td><b>' + esc(t.name) + '</b></td><td><input type="number" min="0" step="0.5" data-t="' + t.id + '" data-u="' + u + '" value="' + qv(t.id, '', u) + '" aria-label="' + esc(t.code) + '"></td></tr>';
    }).join('') + '</tbody></table>';
  }
  $('#qUser').onchange = user;
  document.getElementById('tM').addEventListener('change', function (e) {
    var i = e.target.closest('input[data-t]'); if (!i) return;
    ewtPost(BASE + '/quota', { type_id: i.dataset.t, designation: i.dataset.d || '', user_id: i.dataset.u || 0, days: i.value }).then(function (j) {
      if (j.error) return U.notify.error(j.error); U.notify.success('Saved'); get(BASE + '/quota').then(function (x) { Q = x.rows; });
    });
  });
  /* monthly leave rule */
  var RULES = [], RW = { none: 'No reward', day: 'One day’s salary', fixed: 'Fixed amount' };
  function rules() {
    get(BASE + '/rules').then(function (j) {
      RULES = j.rows;
      $('#rList').innerHTML = RULES.map(function (r, i) {
        return '<div class="iv-li"><span><b>' + esc(r.designation || 'All staff') + '</b>' + (+r.active ? '' : ' <span class="pill">Off</span>') + '<small>' + (+r.free_days) + ' free leave day(s) a month · no leave: ' +
          (r.reward === 'none' ? 'no reward' : r.reward === 'day' ? 'one day’s salary' : '₹' + (+r.reward_amount).toLocaleString('en-IN')) + (r.reward !== 'none' ? ' as “' + esc(r.reward_name) + '”' : '') + '</small></span><span class="iv-acts"><button type="button" class="btn btn-ghost" data-ri="' + i + '">Edit</button><button type="button" class="btn btn-ghost" data-rd="' + r.id + '" style="color:var(--c-red)">Remove</button></span></div>';
      }).join('') || '<div class="iv-empty">No monthly leave rule. Salaries cut only unpaid leave and absent days.</div>';
    });
  }
  function editRule(r) {
    INV.ask(r ? 'Edit monthly leave rule' : 'Add monthly leave rule', [
      { name: 'designation', label: 'For', type: 'select', options: '<option value="">All staff</option>' + DES.map(function (d) { return '<option' + (r && r.designation === d ? ' selected' : '') + '>' + esc(d) + '</option>'; }).join('') },
      { name: 'free_days', label: 'Free leave days a month', type: 'number', min: 0, step: '0.5', value: r ? r.free_days : 1, full: false, help: 'Not cut from salary' },
      { name: 'reward', label: 'If no leave in the month', type: 'select', options: Object.keys(RW).map(function (k) { return '<option value="' + k + '"' + (r && r.reward === k ? ' selected' : '') + '>' + RW[k] + '</option>'; }).join(''), full: false },
      { name: 'reward_amount', label: 'Fixed amount (₹)', type: 'number', min: 0, value: r ? r.reward_amount : '', full: false },
      { name: 'reward_name', label: 'Shown on payslip as', value: r ? r.reward_name : 'Leave compensation', full: false },
      { name: 'doc_from', label: 'Document (PDF / photo) needed when applying', type: 'select', full: false, options: [[0, 'Optional'], [1, 'Always'], [2, '2 days or more'], [3, '3 days or more'], [5, '5 days or more'], [7, '7 days or more']].map(function (o) { return '<option value="' + o[0] + '"' + (t && +t.doc_from === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') },
      { name: 'active', label: 'In use', type: 'select', options: '<option value="1">Yes</option><option value="0"' + (r && !+r.active ? ' selected' : '') + '>No</option>' }
    ], 'Save').then(function (v) { if (v) ewtPost(BASE + '/rule', Object.assign(v, { id: r ? r.id : '' })).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); rules(); }); });
  }
  $('#rList').addEventListener('click', function (e) {
    var b = e.target.closest('[data-ri]'); if (b) editRule(RULES[+b.dataset.ri]);
    var d = e.target.closest('[data-rd]'); if (d) U.confirm({ title: 'Remove this rule?', text: 'Salaries go back to cutting only unpaid leave and absent days.', danger: true, confirmText: 'Remove' }).then(function (ok) { if (ok) ewtPost(BASE + '/rule/delete', { id: d.dataset.rd }).then(function (j) { U.notify.success(j.message); rules(); }); });
  });
  $('#bRule').onclick = function () { editRule(null); };
  /* types */
  function types() {
    $('#tList').innerHTML = TYPES.map(function (t, i) {
      return '<div class="iv-li"><span><span class="lv-dot" style="background:' + esc(t.color) + '"></span><b>' + esc(t.name) + '</b> <span class="iv-tag">' + esc(t.code) + '</span> ' + (+t.paid ? '<span class="pill green">Paid</span>' : '<span class="pill red">Unpaid – cuts salary</span>') + (+t.active ? '' : ' <span class="pill">Off</span>') +
        '<small>' + (+t.paid ? (+t.days) + ' day(s) a session by default' : 'No limit') + (+t.doc_from ? ' · document ' + (+t.doc_from === 1 ? 'always needed' : 'needed from ' + t.doc_from + ' days') : '') + '</small></span><button type="button" class="btn btn-ghost" data-ti="' + i + '">Edit</button></div>';
    }).join('');
  }
  function editType(t) {
    INV.ask(t ? 'Edit ' + t.name : 'Add leave type', [
      { name: 'name', label: 'Name', value: t ? t.name : '', ph: 'e.g. Maternity Leave' },
      { name: 'code', label: 'Short code', value: t ? t.code : '', ph: 'e.g. ML', full: false },
      { name: 'color', label: 'Colour', type: 'color', value: t ? t.color : '#2563EB', full: false },
      { name: 'paid', label: 'Pay', type: 'select', options: '<option value="1">Paid leave</option><option value="0"' + (t && !+t.paid ? ' selected' : '') + '>Unpaid (cuts salary)</option>', full: false },
      { name: 'days', label: 'Days a session (default)', type: 'number', value: t ? t.days : 0, step: '0.5', min: 0, full: false },
      { name: 'doc_from', label: 'Document (PDF / photo) needed when applying', type: 'select', full: false, options: [[0, 'Optional'], [1, 'Always'], [2, '2 days or more'], [3, '3 days or more'], [5, '5 days or more'], [7, '7 days or more']].map(function (o) { return '<option value="' + o[0] + '"' + (t && +t.doc_from === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') },
      { name: 'active', label: 'In use', type: 'select', options: '<option value="1">Yes</option><option value="0"' + (t && !+t.active ? ' selected' : '') + '>No</option>' }
    ], 'Save').then(function (v) { if (v) ewtPost(BASE + '/type', Object.assign(v, { id: t ? t.id : '' })).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 500); }); });
  }
  $('#tList').addEventListener('click', function (e) { var b = e.target.closest('[data-ti]'); if (b) editType(TYPES[+b.dataset.ti]); });
  $('#bType').onclick = function () { editType(null); };
  document.querySelectorAll('input[name=tab]').forEach(function (r) {
    r.onchange = function () { var v = r.value; ['e', 'b', 'm', 'r', 't'].forEach(function (k) { $('#t' + k.toUpperCase()).hidden = k !== v; }); $('#bAdd').hidden = v !== 'e'; if (v === 'b') balances(); if (v === 'm') master(); if (v === 't') types(); if (v === 'r') rules(); };
  });
  load();
})();
</script>
<?= $this->endSection() ?>
