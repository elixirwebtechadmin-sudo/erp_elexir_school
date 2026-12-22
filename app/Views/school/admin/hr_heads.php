<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $s = $paySettings; ?>
<style>
.hd-two{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;align-items:start}
@media (max-width:900px){.hd-two{grid-template-columns:minmax(0,1fr)}}
.hd-col{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:14px;display:grid;gap:8px}
.hd-col h2{margin:0;font-size:16px;display:flex;justify-content:space-between;align-items:center;gap:8px}
.hd-h{border:1px solid var(--line);border-radius:14px;padding:10px 12px;display:flex;gap:10px;justify-content:space-between;align-items:center}
.hd-h b{font-size:14px}.hd-h small{display:block;color:var(--muted);font-size:12px;margin-top:2px}
.hd-h .iv-acts .btn{padding:6px 9px}
.hd-h.off{opacity:.55}
.hd-set{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:14px;margin-top:16px}
.hd-set h2{margin:0 0 10px;font-size:16px}
</style>
<section class="page-head">
  <div><h1>Salary heads</h1><p>What a salary is made of: earnings (Basic, DA, HRA…) and deductions (PF, ESI, PT, TDS…). Each staff member’s amounts are set in Salary Structure.</p></div>
</section>
<div class="hd-two">
  <section class="hd-col"><h2>Earnings <button type="button" class="btn btn-ghost" data-add="earning"><?= ic('plus') ?>Add</button></h2><div id="hE" class="iv-list"></div></section>
  <section class="hd-col"><h2>Deductions <button type="button" class="btn btn-ghost" data-add="deduction"><?= ic('plus') ?>Add</button></h2><div id="hD" class="iv-list"></div></section>
</div>
<form class="hd-set" id="sForm">
  <h2>Payroll settings</h2>
  <div class="iv-form">
    <div class="field"><label for="s1">Pay for a day</label><select id="s1" name="day_basis"><option value="calendar"<?= $s['day_basis'] === 'calendar' ? ' selected' : '' ?>>Monthly salary ÷ days in that month (28–31)</option><option value="30"<?= $s['day_basis'] === '30' ? ' selected' : '' ?>>Monthly salary ÷ 30 (every month)</option></select></div>
    <div class="field"><label for="s2">Voucher number starts with</label><input id="s2" name="voucher_prefix" value="<?= esc($s['voucher_prefix'], 'attr') ?>" maxlength="10" placeholder="SAL"></div>
    <div class="field"><label for="s3">School’s bank (salary account)</label><input id="s3" name="school_bank" value="<?= esc($s['school_bank'], 'attr') ?>" placeholder="e.g. HDFC Bank, Baner"></div>
    <div class="field"><label for="s4">Salary account number</label><input id="s4" name="debit_account" value="<?= esc($s['debit_account'], 'attr') ?>" inputmode="numeric"></div>
    <div class="field"><label for="s5">Salary account IFSC</label><input id="s5" name="debit_ifsc" value="<?= esc($s['debit_ifsc'], 'attr') ?>" maxlength="11" style="text-transform:uppercase" placeholder="Staff with the same bank go in the “same bank” file"></div>
    <div class="field"><label for="s6">Usually paid by</label><select id="s6" name="default_mode"><?php foreach (\App\Libraries\Payroll::MODES as $m): ?><option<?= $s['default_mode'] === $m ? ' selected' : '' ?>><?= $m ?></option><?php endforeach ?></select></div>
    <div class="full"><label class="iv-chk"><input type="checkbox" name="skip_sundays" value="1"<?= $s['skip_sundays'] ? ' checked' : '' ?>> Sundays and school holidays in a leave are not counted as leave days</label></div>
  </div>
  <div class="iv-acts" style="justify-content:flex-end;margin-top:12px"><button class="btn btn-brand" type="submit">Save settings</button></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/hr') ?>, H = <?= $J($heads) ?>;
  var CALC = { fixed: 'Fixed amount', pct_basic: '% of basic', pct_gross: '% of gross' };
  function desc(h) {
    var a = [CALC[h.calc] + (h.calc !== 'fixed' && +h.pct ? ' (' + (+h.pct) + '% by default)' : '')];
    if (h.cap != null) a.push('on at most ₹' + (+h.cap).toLocaleString('en-IN'));
    if (h.upto != null) a.push('only when gross ≤ ₹' + (+h.upto).toLocaleString('en-IN'));
    if (+h.is_basic) a.push('basic pay');
    if (+h.epf_wage) a.push('counts for PF');
    a.push(+h.prorate ? 'cut for unpaid days' : 'full every month');
    return a.join(' · ');
  }
  function draw() {
    ['earning', 'deduction'].forEach(function (t) {
      var list = H.filter(function (h) { return h.type === t; });
      document.getElementById(t === 'earning' ? 'hE' : 'hD').innerHTML = list.map(function (h, i) {
        return '<div class="hd-h' + (+h.active ? '' : ' off') + '"><span><b>' + esc(h.name) + '</b> <span class="iv-tag">' + esc(h.short_name) + '</span>' + (+h.active ? '' : ' <span class="pill">Off</span>') + '<small>' + esc(desc(h)) + '</small></span>' +
          '<span class="iv-acts"><button type="button" class="btn btn-ghost" data-mv="up" data-id="' + h.id + '"' + (i ? '' : ' disabled') + ' aria-label="Move up">↑</button><button type="button" class="btn btn-ghost" data-mv="down" data-id="' + h.id + '"' + (i < list.length - 1 ? '' : ' disabled') + ' aria-label="Move down">↓</button><button type="button" class="btn btn-ghost" data-ed="' + h.id + '">Edit</button></span></div>';
      }).join('') || '<div class="iv-empty">None yet.</div>';
    });
  }
  function edit(h, type) {
    type = h ? h.type : type;
    var c = function (k, on) { return '<label class="iv-chk"><input type="checkbox" name="' + k + '" value="1"' + (on ? ' checked' : '') + '> '; };
    INV.ask(h ? 'Edit ' + h.name : (type === 'earning' ? 'Add earning' : 'Add deduction'), [
      { name: 'name', label: 'Name', value: h ? h.name : '', ph: type === 'earning' ? 'e.g. Transport Allowance' : 'e.g. Staff Welfare Fund' },
      { name: 'short_name', label: 'Short name', value: h ? h.short_name : '', ph: 'e.g. TA', full: false },
      { name: 'calc', label: 'Worked out as', type: 'select', options: Object.keys(CALC).map(function (k) { return '<option value="' + k + '"' + (h && h.calc === k ? ' selected' : '') + '>' + CALC[k] + '</option>'; }).join(''), full: false },
      { name: 'pct', label: 'Default %', type: 'number', step: '0.01', min: 0, value: h ? h.pct : '', full: false, help: 'Can be changed per person' },
      { name: 'cap', label: '% on at most (₹)', type: 'number', min: 0, value: h && h.cap != null ? h.cap : '', full: false, help: 'e.g. PF on 15000' },
      { name: 'upto', label: 'Only when gross is up to (₹)', type: 'number', min: 0, value: h && h.upto != null ? h.upto : '', full: false, help: 'e.g. ESI up to 21000' },
      { name: 'active', label: 'In use', type: 'select', options: '<option value="1">Yes</option><option value="0"' + (h && !+h.active ? ' selected' : '') + '>No</option>', full: false },
      { type: 'html', html: '<div style="display:grid;gap:8px">' + c('prorate', h ? +h.prorate : type === 'earning') + 'Cut for unpaid days (leave without pay)</label>' +
        (type === 'earning' ? c('is_basic', h && +h.is_basic) + 'This is the basic pay (% of basic heads use it)</label>' + c('epf_wage', h && +h.epf_wage) + 'Counts as EPF wages (PF is worked out on Basic + these)</label>' : '') + '</div>' }
    ], 'Save').then(function (v) { if (v) ewtPost(BASE + '/heads/save', Object.assign(v, { id: h ? h.id : '', type: type })).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 500); }); });
  }
  document.querySelector('.hd-two').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    if (b.dataset.add) edit(null, b.dataset.add);
    if (b.dataset.ed) edit(H.filter(function (h) { return String(h.id) === b.dataset.ed; })[0]);
    if (b.dataset.mv) ewtPost(BASE + '/heads/move', { id: b.dataset.id, dir: b.dataset.mv }).then(function () { location.reload(); });
  });
  document.getElementById('sForm').onsubmit = function (e) {
    e.preventDefault(); var v = {}; new FormData(this).forEach(function (x, k) { v[k] = x; });
    ewtPost(BASE + '/settings', v).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); });
  };
  draw();
})();
</script>
<?= $this->endSection() ?>
