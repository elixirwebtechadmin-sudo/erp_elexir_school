<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\ServiceBilling as SB;
$old = old('lines');
$pre = null;
foreach ($items as $it) {
    if ((int) $it['id'] === $item) {
        $pre = $it;
    }
}
$type = old('type') ?: ($pre && $pre['billing'] === 'recurring' ? 'sub' : 'one');
?>
<style>
[hidden]{display:none!important}
.sf-type{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}@media(max-width:600px){.sf-type{grid-template-columns:minmax(0,1fr)}}
.sf-type label{display:flex;gap:10px;align-items:flex-start;padding:13px 14px;border:1.5px solid var(--line);border-radius:16px;cursor:pointer}.sf-type label:has(input:checked){border-color:var(--brand);background:color-mix(in srgb,var(--brand) 6%,var(--surface))}
.sf-type input{margin-top:3px;accent-color:var(--brand)}.sf-type b{display:block}.sf-type small{color:var(--muted)}
.sf-lines{display:grid;gap:10px}.sf-line{border:1px solid var(--line);border-radius:14px;padding:12px;display:grid;grid-template-columns:minmax(0,2.2fr) minmax(0,3fr) 80px 120px 90px 110px 34px;gap:8px;align-items:end;background:var(--surface)}
.sf-line .field{margin:0;min-width:0}.sf-line label{font-size:11.5px}.sf-line .amt{font-weight:800;text-align:right;padding-bottom:10px;white-space:nowrap}.sf-line .per{grid-column:1/-1;display:flex;gap:8px;align-items:center;flex-wrap:wrap;font-size:12.5px;color:var(--muted)}
.sf-line .per input{min-height:34px;max-width:160px}.sf-line .rm{min-height:38px;border:0;background:transparent;color:var(--c-red);font-size:18px;cursor:pointer}
@media(max-width:900px){.sf-line{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.sf-line .wide{grid-column:1/-1}.sf-line .amt{text-align:left;padding:0}}
.sf-tot{margin-left:auto;max-width:360px;display:grid;gap:6px;font-size:14px}.sf-tot div{display:flex;justify-content:space-between;gap:12px}.sf-tot .g{font-size:19px;font-weight:800;border-top:2px solid var(--line);padding-top:8px}
.sf-tot input{max-width:140px;text-align:right;min-height:36px}
.sf-sched{font-size:13px;color:var(--muted);line-height:1.7}.sf-sched b{color:var(--ink)}
.sf-hint{font-size:12.5px;color:var(--c-orange,#b45309)}
</style>
<section class="page-head">
  <div><h1>New bill for extra services</h1><p>A one-time bill with any lines (page design, training…), or a subscription that bills itself on every billing date (hosting renewal, domain, AMC…).</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= site_url('super-admin/services') ?>">All bills</a></div>
</section>
<form method="post" action="<?= site_url('super-admin/services') ?>" id="sf" novalidate>
  <?= csrf_field() ?>
  <section class="card">
    <div class="form-grid">
      <div class="field full"><label for="school">School</label><select id="school" name="school_id" required><option value="">Choose the school…</option>
        <?php foreach ($schools as $s): ?><option value="<?= $s['id'] ?>" <?= (int) (old('school_id') ?: $school) === (int) $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?> · <?= esc($s['city']) ?><?= $s['status'] !== 'Active' ? ' (suspended)' : '' ?></option><?php endforeach ?></select></div>
      <div class="sf-type full">
        <label><input type="radio" name="type" value="one" <?= $type === 'one' ? 'checked' : '' ?>><span><b>One-time bill</b><small>Billed once, with one or more lines.</small></span></label>
        <label><input type="radio" name="type" value="sub" <?= $type === 'sub' ? 'checked' : '' ?>><span><b>Subscription (repeats)</b><small>One service billed every month, quarter, half-year or year.</small></span></label>
      </div>
    </div>
  </section>

  <section class="card" style="margin-top:16px">
    <div class="card-head"><h2 id="linesT">What to bill</h2></div>
    <div class="sf-lines" id="lines"></div>
    <button type="button" class="btn btn-ghost" id="addLine" style="margin-top:10px;align-self:flex-start"><?= ic('plus') ?>Add line</button>

    <div id="oneBox" class="form-grid" style="margin-top:14px">
      <div class="field"><label for="issued">Bill date</label><input type="date" id="issued" name="issued_on" value="<?= esc(old('issued_on') ?: date('Y-m-d'), 'attr') ?>"></div>
      <div class="field"><label for="due">Pay by</label><input type="date" id="due" name="due_on" value="<?= esc(old('due_on') ?: date('Y-m-d', strtotime('+' . SB::DUE_DAYS . ' days')), 'attr') ?>"></div>
    </div>
    <div id="subBox" class="form-grid" style="margin-top:14px">
      <div class="field"><label for="cycle">Bill every</label><select id="cycle" name="cycle"><?php foreach (SB::CYCLES as $c => $v): ?><option value="<?= $c ?>" <?= (old('cycle') ?: ($pre['cycle'] ?? 'yearly')) === $c ? 'selected' : '' ?>><?= $v[2] ?> (<?= strtolower($v[1]) ?>)</option><?php endforeach ?></select></div>
      <div class="field"><label for="start">First bill on</label><input type="date" id="start" name="start_on" value="<?= esc(old('start_on') ?: date('Y-m-d'), 'attr') ?>"></div>
      <div class="field"><label for="end">Ends on (optional)</label><input type="date" id="end" name="end_on" value="<?= esc((string) old('end_on'), 'attr') ?>"></div>
      <div class="full sf-sched" id="sched"></div>
    </div>
    <div class="field full" style="margin-top:12px"><label for="notes">Note on the bill (optional)</label><input id="notes" name="notes" maxlength="500" value="<?= esc((string) old('notes'), 'attr') ?>" placeholder="e.g. Domain: sunriseschool.edu.in"></div>

    <div class="sf-tot" style="margin-top:14px">
      <div><span>Amount</span><b id="tSub">₹0</b></div>
      <div id="discRow"><label for="disc">Discount (₹)</label><input type="number" id="disc" name="discount" min="0" step="0.01" value="<?= esc((string) (old('discount') ?: ''), 'attr') ?>" placeholder="0"></div>
      <div><span>GST</span><b id="tTax">₹0</b></div>
      <div class="g"><span id="tLab">Total</span><span id="tTot">₹0</span></div>
    </div>
  </section>
  <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px"><a class="btn btn-ghost" href="<?= site_url('super-admin/services') ?>">Cancel</a><button class="btn btn-brand" type="submit" id="go">Create bill</button></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var ITEMS = <?= json_encode(array_values($items)) ?>, CY = <?= json_encode(SB::CYCLES) ?>, OLD = <?= json_encode(is_array($old) ? array_values($old) : null) ?>, PRE = <?= json_encode($pre) ?>;
  var n = 0;
  function money(v) { return '₹' + (+v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function type() { return document.querySelector('input[name=type]:checked').value; }
  function line(d) {
    d = d || {}; var i = n++, el = document.createElement('div'); el.className = 'sf-line';
    el.innerHTML = '<div class="field wide"><label>Service</label><select data-k="item"><option value="">Other (type below)</option>' + ITEMS.filter(function (it) { return +it.is_active; }).map(function (it) { return '<option value="' + it.id + '">' + esc(it.name) + '</option>'; }).join('') + '</select><input type="hidden" name="lines[' + i + '][item_id]"></div>' +
      '<div class="field wide"><label>Description (printed)</label><input name="lines[' + i + '][description]" maxlength="150" required></div>' +
      '<div class="field"><label>Qty</label><input name="lines[' + i + '][qty]" type="number" min="0.01" step="0.01" value="1"></div>' +
      '<div class="field"><label>Rate (₹)</label><input name="lines[' + i + '][rate]" type="number" min="0" step="0.01"></div>' +
      '<div class="field"><label>GST</label><select name="lines[' + i + '][gst_pct]"><option value="18">18%</option><option value="12">12%</option><option value="5">5%</option><option value="28">28%</option><option value="0">0%</option></select></div>' +
      '<div class="amt" data-k="amt">₹0.00</div><button type="button" class="rm" aria-label="Remove line" title="Remove line">✕</button>' +
      '<div class="per" data-k="per"><span>Period (optional):</span><input type="date" name="lines[' + i + '][period_start]" aria-label="Period from"> to <input type="date" name="lines[' + i + '][period_end]" aria-label="Period to"><span class="sf-hint" data-k="hint"></span></div>';
    var q = function (s) { return el.querySelector(s); };
    q('[data-k=item]').value = d.item_id || ''; q('[name$="[item_id]"]').value = d.item_id || ''; q('[name$="[description]"]').value = d.description || ''; q('[name$="[qty]"]').value = d.qty || 1;
    q('[name$="[rate]"]').value = d.rate != null && d.rate !== '' ? +d.rate : ''; q('[name$="[gst_pct]"]').value = d.gst_pct != null ? +d.gst_pct : 18;
    q('[name$="[period_start]"]').value = d.period_start || ''; q('[name$="[period_end]"]').value = d.period_end || '';
    q('[data-k=item]').onchange = function () { var it = ITEMS.filter(function (x) { return +x.id === +this.value; }, this)[0]; q('[name$="[item_id]"]').value = this.value;
      if (it) { q('[name$="[description]"]').value = it.description ? it.name + ' – ' + it.description : it.name; q('[name$="[rate]"]').value = +it.price; q('[name$="[gst_pct]"]').value = +it.gst_pct;
        if (type() === 'sub' && it.cycle) $('#cycle').value = it.cycle; }
      hint(); calc(); };
    function hint() { var it = ITEMS.filter(function (x) { return +x.id === +q('[data-k=item]').value; })[0]; q('[data-k=hint]').textContent = type() === 'one' && it && it.billing === 'recurring' ? 'This service usually repeats: choose “Subscription” at the top to bill it every ' + CY[it.cycle][2] + '.' : ''; }
    q('.rm').onclick = function () { if ($$('.sf-line').length > 1) { el.remove(); calc(); } };
    el._hint = hint; el.addEventListener('input', calc); $('#lines').appendChild(el); hint(); return el;
  }
  function calc() {
    var sub = 0, rows = [];
    $$('.sf-line').forEach(function (el) { var q = function (s) { return el.querySelector(s); }, a = (+q('[name$="[qty]"]').value || 0) * (+q('[name$="[rate]"]').value || 0);
      q('[data-k=amt]').textContent = money(a); sub += a; rows.push([a, +q('[name$="[gst_pct]"]').value]); });
    var disc = type() === 'one' ? Math.min(Math.max(0, +$('#disc').value || 0), sub) : 0, tax = 0;
    rows.forEach(function (r) { tax += Math.round((sub > 0 ? r[0] - disc * r[0] / sub : 0) * r[1]) / 100; });
    $('#tSub').textContent = money(sub); $('#tTax').textContent = money(tax); $('#tTot').textContent = money(sub - disc + tax);
    $('#tLab').textContent = type() === 'sub' ? 'Each bill' : 'Total';
    sched(sub - disc + tax);
  }
  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function addMonths(iso, m) { var d = new Date(iso + 'T00:00'), day = d.getDate(); d.setDate(1); d.setMonth(d.getMonth() + m); var last = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate(); d.setDate(Math.min(day, last));
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function fd(iso) { return new Date(iso + 'T00:00').toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }); }
  function sched(total) {
    if (type() !== 'sub') return; var s = $('#start').value, c = CY[$('#cycle').value], end = $('#end').value; if (!s) { $('#sched').textContent = ''; return; }
    var dates = [], d = s; for (var i = 0; i < 4 && (!end || d <= end); i++) { dates.push(d); d = addMonths(d, c[0]); }
    var today = <?= json_encode(date('Y-m-d')) ?>, now = dates.filter(function (x) { return x <= today; }).length;
    $('#sched').innerHTML = 'Bills of <b>' + money(total) + '</b> each, on <b>' + dates.map(fd).join('</b>, <b>') + '</b>' + (dates.length === 4 && (!end || d <= end) ? ' and every ' + c[2] + ' after that' : '') + (end ? ', until ' + fd(end) : ' until you end it') + '.' +
      (now ? '<br>' + (now === 1 ? 'The first bill is' : now + ' bills are') + ' made now (the date has come).' : '<br>Nothing is billed today; the first bill is made on ' + fd(s) + '.') + ' Each bill is due ' + <?= SB::DUE_DAYS ?> + ' days after its date.';
  }
  function setType() {
    var sub = type() === 'sub', ls = $$('.sf-line');
    $('#oneBox').hidden = sub; $('#subBox').hidden = !sub; $('#addLine').hidden = sub; $('#discRow').hidden = sub;
    if (sub) ls.slice(1).forEach(function (el) { el.remove(); });
    $$('.sf-line [data-k=per]').forEach(function (p) { p.hidden = sub; }); $$('.sf-line .rm').forEach(function (b) { b.hidden = sub; });
    $('#linesT').textContent = sub ? 'Service to bill each time' : 'What to bill'; $('#go').textContent = sub ? 'Start subscription' : 'Create bill';
    $$('.sf-line').forEach(function (el) { el._hint && el._hint(); }); calc();
  }
  (OLD && OLD.length ? OLD : [PRE ? { item_id: PRE.id, description: PRE.description ? PRE.name + ' – ' + PRE.description : PRE.name, rate: PRE.price, gst_pct: PRE.gst_pct } : {}]).forEach(line);
  $('#addLine').onclick = function () { line().querySelector('select').focus(); };
  $$('input[name=type]').forEach(function (r) { r.onchange = setType; });
  ['#disc', '#start', '#end'].forEach(function (s) { $(s).addEventListener('input', calc); }); $('#cycle').onchange = calc;
  $('#issued').onchange = function () { var d = new Date(this.value + 'T00:00'); if (isNaN(d)) return; d.setDate(d.getDate() + <?= SB::DUE_DAYS ?>); $('#due').value = iso(d); };
  $('#sf').addEventListener('submit', function (e) {
    if (!$('#school').value) { e.preventDefault(); U.notify.error('Choose the school.'); $('#school').focus(); return; }
    var bad = $$('.sf-line').some(function (el) { return !el.querySelector('[name$="[description]"]').value.trim() || !(+el.querySelector('[name$="[rate]"]').value > 0); });
    if (bad) { e.preventDefault(); U.notify.error('Every line needs a description and a rate.'); return; }
    if (type() === 'sub' && !$('#start').value) { e.preventDefault(); U.notify.error('Choose the date of the first bill.'); }
  });
  setType();
})();
</script>
<?= $this->endSection() ?>
