<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.ac-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,380px),1fr));gap:14px}
.ac-card{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:16px;display:grid;gap:10px;align-content:start}
.ac-card.off{opacity:.65}
.ac-top{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}.ac-top h2{margin:0;font-size:17px}.ac-top small{color:var(--muted);font-size:12.5px}
.ac-dates{display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12.5px}.ac-dates div{background:var(--surface-2);border-radius:12px;padding:8px 10px}.ac-dates b{display:block;font-size:13.5px}.ac-dates small{color:var(--muted);font-weight:600}
.ac-ext{font-size:12px;color:var(--c-orange)}
.ac-fees{display:flex;flex-wrap:wrap;gap:6px}.ac-fees span{font-size:12px;border:1px solid var(--line);border-radius:99px;padding:2px 9px;white-space:nowrap}
.ac-stats{display:flex;gap:16px;flex-wrap:wrap;font-size:12.5px;color:var(--muted)}.ac-stats b{display:block;font-size:16px;color:var(--ink)}
.ac-bar{height:6px;border-radius:6px;background:var(--surface-2);overflow:hidden}.ac-bar i{display:block;height:100%;background:var(--c-green)}
.ac-cls{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:6px;max-height:300px;overflow-y:auto;padding:2px}
.ac-cl{display:flex;align-items:center;gap:8px;border:1px solid var(--line);border-radius:12px;padding:6px 8px;margin:0}
.ac-cl:has(input[type=checkbox]:checked){border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 6%,transparent)}
.ac-cl input[type=checkbox]{width:16px!important;height:16px!important;min-height:0!important;margin:0!important;padding:0!important;flex:0 0 auto}
.ac-cl span{flex:1;font-size:13px;font-weight:700}.ac-cl input[type=number]{width:84px;min-height:32px!important;padding:0 8px!important;border-radius:9px!important;text-align:right}
.ac-tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:13px}.ac-tools input{width:110px;min-height:34px;border:1.5px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface-2);color:var(--ink);font:inherit}
.ac-upi{display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-bottom:14px}
</style>
<section class="page-head">
  <div><h1>Activities</h1><p>Optional fees such as sports coaching, summer camp or a trip, for <?= esc($session['label'] ?? '') ?>. Set when the activity runs, when payment is open (extend it any time) and the fee for each class. A student can pay an activity only once.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/activities/collect', 'attr') ?>">Collect fee</a><button type="button" class="btn btn-brand" id="bNew"><?= ic('plus') ?>Add activity</button></div>
</section>
<div class="note <?= $school['upi_id'] ? 'green' : 'orange' ?> ac-upi"><span><?php if ($school['upi_id']): ?><b>Parents can pay online</b> by UPI to <b><?= esc($school['upi_id']) ?></b><?= $school['upi_name'] ? ' (' . esc($school['upi_name']) . ')' : '' ?>; you verify each payment in Activity Payments.<?php else: ?><b>Online payment by parents is off.</b> Add the school’s UPI ID so parents can pay from their panel; until then they see “pay at the school office”.<?php endif ?></span><button type="button" class="btn btn-ghost" id="bUpi">UPI for parents</button></div>
<div id="acList"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<datalist id="acCats"><?php foreach (['Sports', 'Summer camp', 'Winter camp', 'Excursion / trip', 'Workshop', 'Competition', 'Club', 'Coaching', 'Event'] as $c): ?><option value="<?= $c ?>"><?php endforeach ?></datalist>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s, r) { return (r || document).querySelector(s); };
  var ROWS = <?= $J($rows) ?>, CLASSES = <?= $J($classes) ?>, BASE = <?= $J($base . '/activities') ?>, UPI = <?= $J(['id' => $school['upi_id'], 'name' => $school['upi_name']]) ?>;
  var cname = function (id) { var c = CLASSES.filter(function (x) { return +x.id === +id; })[0]; return c ? c.name : '?'; };
  var W = { open: ['Payment open', 'green'], soon: ['Opens soon', 'blue'], closed: ['Payment closed', 'red'], off: ['Switched off', 'red'] };
  function draw() {
    if (!ROWS.length) { $('#acList').innerHTML = '<div class="iv-empty"><b>No activities yet.</b><br>Add one – e.g. “Summer Cricket Camp”, Class 3 to 8, ₹1,500.</div>'; return; }
    $('#acList').innerHTML = '<div class="ac-list">' + ROWS.map(function (a) {
      var w = W[a.window], pct = a.eligible ? Math.min(100, Math.round(a.paid_n / a.eligible * 100)) : 0;
      return '<article class="ac-card' + (+a.active ? '' : ' off') + '"><div class="ac-top"><div><h2>' + esc(a.name) + '</h2><small>' + esc([a.category, a.venue, a.timing].filter(Boolean).join(' · ') || 'Activity') + '</small></div><span class="pill ' + w[1] + '">' + w[0] + '</span></div>' +
        '<div class="ac-dates"><div><small>Activity</small><b>' + INV.date(a.starts_on) + '</b>to ' + INV.date(a.ends_on) + '</div><div><small>Payment</small><b>' + INV.date(a.pay_from) + '</b>to ' + INV.date(a.pay_till) + '</div></div>' +
        (a.ext.length ? '<div class="ac-ext">Extended ' + a.ext.map(function (x) { return INV.date(x.old_till) + ' → ' + INV.date(x.new_till); }).join(', ') + '</div>' : '') +
        '<div class="ac-fees">' + a.fees.map(function (f) { return '<span>Class ' + esc(cname(f.class_id)) + ': <b>' + INV.money(f.amount) + '</b></span>'; }).join('') + '</div>' +
        '<div class="ac-stats"><span><b>' + a.paid_n + (a.seats ? ' / ' + a.seats : '') + '</b>paid' + (a.seats ? ' (seats)' : '') + '</span><span><b>' + a.eligible + '</b>students in these classes</span><span><b>' + INV.money(a.paid_amt) + '</b>collected</span>' +
        (+a.pending_n ? '<span><b style="color:var(--c-orange)">' + a.pending_n + '</b><a href="' + BASE + '/payments?status=pending&activity=' + a.id + '">online to verify</a></span>' : '') + '</div>' +
        '<div class="ac-bar" title="' + pct + '% of students paid"><i style="width:' + pct + '%"></i></div>' +
        '<div class="iv-acts"><a class="btn btn-ghost" href="' + BASE + '/payments?activity=' + a.id + '">Payments</a><a class="btn btn-ghost" href="' + BASE + '/payments?status=unpaid&activity=' + a.id + '">Not paid</a>' +
        '<button type="button" class="btn btn-ghost" data-ext="' + a.id + '">Extend date</button><button type="button" class="btn btn-ghost" data-edit="' + a.id + '">Edit</button>' + (+a.paid_n || +a.pending_n ? '' : '<button type="button" class="btn btn-ghost" data-del="' + a.id + '" style="color:var(--c-red)">Delete</button>') + '</div></article>';
    }).join('') + '</div>';
  }
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 600); }
  function edit(a) {
    var fee = {}; (a ? a.fees : []).forEach(function (f) { fee[f.class_id] = f.amount; });
    var cls = '<div class="ac-tools"><label class="iv-chk"><input type="checkbox" id="acAll"> All classes</label><span>Same fee for ticked:</span><input type="number" id="acSame" min="0" step="1" placeholder="₹"><button type="button" class="btn btn-ghost" id="acSameGo">Apply</button></div>' +
      '<div class="ac-cls">' + CLASSES.map(function (c) { var on = fee[c.id] != null; return '<label class="ac-cl"><input type="checkbox" data-c="' + c.id + '"' + (on ? ' checked' : '') + '><span>Class ' + esc(c.name) + '</span><input type="number" min="0" step="1" data-amt="' + c.id + '" value="' + (on ? +fee[c.id] : '') + '" placeholder="₹" aria-label="Fee for class ' + esc(c.name) + '"></label>'; }).join('') + '</div>';
    INV.ask(a ? 'Edit ' + a.name : 'Add activity', [
      { name: 'name', label: 'Activity name', value: a ? a.name : '', ph: 'e.g. Summer Cricket Camp, Annual Excursion', full: false },
      { name: 'category', label: 'Type', value: a ? a.category : '', ph: 'Sports, Summer camp…', full: false },
      { name: 'starts_on', label: 'Activity from', type: 'date', value: a ? a.starts_on : '', full: false },
      { name: 'ends_on', label: 'Activity to', type: 'date', value: a ? a.ends_on : '', full: false },
      { name: 'pay_from', label: 'Payment starts', type: 'date', value: a ? a.pay_from : new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10), full: false },
      { name: 'pay_till', label: 'Last date to pay', type: 'date', value: a ? a.pay_till : '', full: false, help: 'You can extend it later.' },
      { name: 'venue', label: 'Venue (optional)', value: a ? a.venue : '', full: false },
      { name: 'timing', label: 'Timing (optional)', value: a ? a.timing : '', ph: 'e.g. 7–9 AM, Mon–Fri', full: false },
      { name: 'seats', label: 'Seats limit (optional)', type: 'number', min: 0, value: a ? a.seats : '', full: false },
      { name: 'active', label: 'Status', type: 'select', full: false, options: '<option value="1">On</option><option value="0"' + (a && !+a.active ? ' selected' : '') + '>Switched off (hidden from parents, no collection)</option>' },
      { name: 'description', label: 'Details for parents (optional)', type: 'textarea', value: a ? a.description : '', ph: 'What students do, what to bring, coach…' },
      { type: 'html', html: '<label class="iv-chk"><input type="checkbox" name="parent_pay" value="1"' + (!a || +a.parent_pay ? ' checked' : '') + '> Parents can pay from their panel (UPI)</label>' },
      { type: 'html', html: '<div class="field" style="margin:0"><label>Classes and fee for each</label>' + cls + '</div>' }
    ]).then(function (v) {
      if (!v) return;
      ewtPost(BASE, Object.assign({ parent_pay: '' }, v, { id: a ? a.id : '', fees: JSON.stringify(window.__acFees || []) })).then(done);
    });
    var box = document.querySelector('.modal.open');
    var collect = function () { window.__acFees = [].map.call(box.querySelectorAll('.ac-cl input[type=checkbox]:checked'), function (c) { return { class_id: c.dataset.c, amount: box.querySelector('[data-amt="' + c.dataset.c + '"]').value }; }); };
    box.addEventListener('input', collect); box.addEventListener('change', function (e) {
      if (e.target.id === 'acAll') box.querySelectorAll('.ac-cl input[type=checkbox]').forEach(function (c) { c.checked = e.target.checked; });
      if (e.target.dataset.amt && e.target.value) box.querySelector('[data-c="' + e.target.dataset.amt + '"]').checked = true;
      collect();
    });
    box.querySelector('#acSameGo').onclick = function () { var v = box.querySelector('#acSame').value; if (!v) return; box.querySelectorAll('.ac-cl input[type=checkbox]:checked').forEach(function (c) { box.querySelector('[data-amt="' + c.dataset.c + '"]').value = v; }); collect(); };
    var cat = document.getElementById('ivf_category'); if (cat) cat.setAttribute('list', 'acCats');
    collect();
  }
  $('#bNew').onclick = function () { edit(null); };
  $('#bUpi').onclick = function () {
    INV.ask('UPI for parents', [{ name: 'upi_id', label: 'School’s UPI ID', value: UPI.id || '', ph: 'e.g. sunriseschool@okhdfcbank', help: 'Parents’ payment app opens with this ID and the amount filled in. Leave empty to switch online payment off.' },
      { name: 'upi_name', label: 'Account name shown to parents', value: UPI.name || '', ph: 'e.g. Sunrise Public School' }]).then(function (v) { if (v) ewtPost(BASE + '/upi', v).then(done); });
  };
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-edit],[data-ext],[data-del]'); if (!t) return;
    var a = ROWS.filter(function (x) { return +x.id === +(t.dataset.edit || t.dataset.ext || t.dataset.del); })[0];
    if (t.dataset.edit) edit(a);
    if (t.dataset.ext) INV.ask('Extend payment · ' + a.name, [{ name: 'pay_till', label: 'New last date to pay', type: 'date', value: a.pay_till, help: 'Now: ' + INV.date(a.pay_till) }, { name: 'note', label: 'Note (optional)', ph: 'e.g. On parents’ request' }], 'Extend').then(function (v) { if (v) ewtPost(BASE + '/' + a.id + '/extend', v).then(done); });
    if (t.dataset.del) U.confirm({ title: 'Delete “' + a.name + '”?', text: 'Only possible because nobody has paid yet.', danger: true, confirmText: 'Delete' }).then(function (ok) { if (ok) ewtPost(BASE + '/' + a.id + '/delete', {}).then(done); });
  });
  draw();
})();
</script>
<?= $this->endSection() ?>
