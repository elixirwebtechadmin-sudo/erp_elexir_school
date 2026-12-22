<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.lr{display:grid;gap:10px}
.lr-c{background:var(--surface);border:1.5px solid var(--line);border-radius:16px;padding:12px 14px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:start}
.lr-c.pending{border-color:color-mix(in srgb,var(--c-orange) 50%,var(--line))}
.lr-c h3{margin:0;font-size:15px}.lr-c .m{font-size:13px;margin-top:3px}.lr-c .s{font-size:12px;color:var(--muted);margin-top:4px}
.lr-c .why{margin-top:6px;font-size:13.5px;background:var(--surface-2);border-radius:10px;padding:7px 10px;white-space:pre-line;overflow-wrap:anywhere}
.lr-dot{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px}
.lr-c .iv-acts{flex-direction:column;align-items:stretch}
@media (max-width:640px){.lr-c{grid-template-columns:minmax(0,1fr)}.lr-c .iv-acts{flex-direction:row}}
</style>
<section class="page-head">
  <div><h1>Leave requests</h1><p>Leave applied by staff in their portal. Approving it takes it from their balance, marks staff attendance as Leave on those days, and lists the teacher in Leave &amp; Substitutes so their periods can be covered.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/tt/substitutes', 'attr') ?>">Leave &amp; Substitutes</a></div>
</section>
<div class="iv-seg" style="margin-bottom:12px;flex-wrap:wrap;width:auto"><label><input type="radio" name="st" value="pending" checked>Waiting <span id="nP"></span></label><label><input type="radio" name="st" value="approved">Approved</label><label><input type="radio" name="st" value="rejected">Rejected</label><label><input type="radio" name="st" value="all">All</label></div>
<div class="lr" id="lrList"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/leave-requests') ?>, TYPES = <?= $J($types) ?>, CAN = <?= $canDecide ? 'true' : 'false' ?>, ME = <?= (int) $meId ?>, rows = [];
  var st = function () { return document.querySelector('input[name=st]:checked').value; };
  var SP = { pending: ['Waiting', 'orange'], approved: ['Approved', 'green'], rejected: ['Rejected', 'red'], cancelled: ['Cancelled', ''] };
  function load() {
    fetch(BASE + '/data?status=' + st(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      rows = j.rows; document.getElementById('nP').textContent = j.pending ? '(' + j.pending + ')' : '';
      document.getElementById('lrList').innerHTML = rows.map(function (r, i) {
        var bal = TYPES.filter(function (t) { return +t.paid && r.balance[t.id]; }).map(function (t) { return t.code + ' ' + (+r.balance[t.id].balance); }).join(' · ');
        var p = SP[r.status];
        return '<article class="lr-c ' + r.status + '"><div><h3>' + esc(r.name) + ' <span class="iv-small iv-muted">' + esc([r.designation, r.employee_code].filter(Boolean).join(' · ')) + '</span></h3>' +
          '<div class="m"><span class="lr-dot" style="background:' + esc(r.color) + '"></span><b>' + esc(r.type) + '</b> · ' + INV.date(r.from_date) + (r.to_date !== r.from_date ? ' – ' + INV.date(r.to_date) : '') + ' · <b>' + (+r.days) + ' day(s)</b>' + (+r.half_day ? ' (half day)' : '') +
          ' <span class="pill ' + p[1] + '">' + p[0] + '</span>' + (+r.over_balance && r.status === 'pending' ? ' <span class="pill red">More than balance</span>' : '') + '</div>' +
          '<div class="why">' + esc(r.reason || '') + (r.doc_path ? ' <a href="' + BASE + '/' + r.id + '/doc" target="_blank" rel="noopener" class="pill" style="text-decoration:none">📎 ' + esc(r.doc_name || 'Document') + '</a>' : '') + '</div>' +
          '<div class="s">Applied ' + INV.when(r.created_at) + (bal ? ' · balance now: ' + esc(bal) : '') + (r.periods ? ' · <b>' + r.periods + ' period(s)</b> to cover' : '') + (r.others && r.others.length ? ' · also away: ' + r.others.map(esc).join(', ') : '') +
          (r.decided_at ? '<br>' + (r.status === 'approved' ? 'Approved' : 'Decided') + ' by ' + esc(r.decided_name || '—') + ' · ' + INV.when(r.decided_at) + (r.decision_note ? ' · “' + esc(r.decision_note) + '”' : '') : '') + '</div></div>' +
          (r.status === 'pending' && CAN && +r.user_id !== ME ? '<div class="iv-acts"><button type="button" class="btn btn-brand" data-ok="' + i + '">Approve</button><button type="button" class="btn btn-ghost" data-no="' + i + '" style="color:var(--c-red)">Reject</button></div>' : (r.status === 'pending' && +r.user_id === ME ? '<div class="iv-small iv-muted">Your own – someone else approves it</div>' : '<div></div>')) + '</article>';
      }).join('') || '<div class="iv-empty">' + (st() === 'pending' ? 'No leave waiting for approval.' : 'Nothing here.') + '</div>';
    });
  }
  function approve(r, over) {
    INV.ask('Approve leave · ' + r.name, [
      { type: 'html', html: '<p class="iv-small" style="margin:0">' + INV.date(r.from_date) + (r.to_date !== r.from_date ? ' – ' + INV.date(r.to_date) : '') + ' · ' + (+r.days) + ' day(s). They will be marked on leave in staff attendance and listed for substitutes.</p>' },
      { name: 'type_id', label: 'Approve as', type: 'select', options: TYPES.map(function (t) { return '<option value="' + t.id + '"' + (+t.id === +r.type_id ? ' selected' : '') + '>' + esc(t.name) + (+t.paid ? '' : ' (unpaid)') + (+t.paid && r.balance[t.id] ? ' – ' + (+r.balance[t.id].balance) + ' left' : '') + '</option>'; }).join('') },
      { name: 'note', label: 'Note to the staff member (optional)' },
      { type: 'html', html: over ? '<label class="iv-chk" style="color:var(--c-red)"><input type="checkbox" name="allow_over" value="1"> Allow beyond balance</label>' : '' }
    ], 'Approve').then(function (v) {
      if (!v) return;
      ewtPost(BASE + '/' + r.id + '/approve', v).then(function (j) { if (j.over) { U.notify.error(j.error); return approve(r, true); } if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); });
    });
  }
  document.getElementById('lrList').addEventListener('click', function (e) {
    var a = e.target.closest('[data-ok]'); if (a) approve(rows[+a.dataset.ok], false);
    var n = e.target.closest('[data-no]');
    if (n) { var r = rows[+n.dataset.no]; INV.ask('Reject leave · ' + r.name, [{ name: 'note', label: 'Reason (the staff member sees it)', type: 'textarea' }], 'Reject', true).then(function (v) { if (v) ewtPost(BASE + '/' + r.id + '/reject', v).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); }); }); }
  });
  document.querySelectorAll('input[name=st]').forEach(function (x) { x.onchange = load; });
  load();
})();
</script>
<?= $this->endSection() ?>
