<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $F = $def[2]; $has = static fn ($f) => in_array($f, $F, true);
$curM = (int) date('n'); isset($months[$curM]) || $curM = (int) array_key_last($months ?: [date('n') => 1]); ?>
<style>
.fr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;margin-bottom:12px}
.fr-bar label{display:flex;flex-direction:column;gap:3px;font-size:11.5px;font-weight:700;color:var(--muted)}
.fr-bar select,.fr-bar input{min-height:42px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;font-size:13.5px;color:var(--ink);max-width:100%}
.fr-bar .ck{flex-direction:row;align-items:center;gap:7px;min-height:42px;font-size:13px;color:var(--ink)}.fr-bar .ck input{min-height:0;width:17px;height:17px}
.fr-tiles{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}.fr-tiles div{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:8px 13px;min-width:120px}
.fr-tiles small{display:block;font-size:11px;color:var(--muted);font-weight:700;text-transform:uppercase;letter-spacing:.04em}.fr-tiles b{font-size:17px}
.fr-note{font-size:13px;color:var(--muted);margin:0 0 10px}
.fr-tot{margin-top:10px;overflow-x:auto;border:1.5px solid color-mix(in srgb,var(--school) 35%,var(--line));border-radius:14px;background:color-mix(in srgb,var(--school) 6%,var(--surface))}.fr-tot table{border-collapse:collapse;font-size:12.5px;width:100%}.fr-tot td{padding:8px 12px;white-space:nowrap;border-right:1px solid var(--line)}.fr-tot td:last-child{border-right:0}.fr-tot td b{display:block;font-size:14.5px;font-variant-numeric:tabular-nums}
td.num,th.num{text-align:right}
@media (min-width:761px){#frTable .ewt-dt-table td{white-space:nowrap}}
tr.fr-sub td{font-weight:800;background:var(--surface-2)}
[hidden]{display:none!important}
</style>
<section class="page-head">
  <div><h1><?= esc($def[0]) ?></h1><p><?= esc($def[3]) ?></p></div>
  <div class="page-actions"><button type="button" class="btn btn-brand" id="bPrint"><?= ic('print') ?>Print</button></div>
</section>
<div class="fr-bar" id="frBar">
  <?php if ($has('month')): ?><label>Month<select name="month"><?php foreach ($months as $m => $l): ?><option value="<?= $m ?>"<?= $m === $curM ? ' selected' : '' ?>><?= esc($l) ?></option><?php endforeach ?></select></label><?php endif ?>
  <?php if ($has('upto')): ?><label class="ck"><input type="checkbox" name="upto" value="1"> Up to this month</label><?php endif ?>
  <?php if ($has('from')): ?><label>From<input type="date" name="from" value="<?= date($has('to') && in_array($key, ['cancelled', 'paid-download', 'head-paid', 'head-paid-new', 'bus-paid', 'day-summary', 'voucher'], true) ? 'Y-m-01' : 'Y-m-d') ?>"></label><?php endif ?>
  <?php if ($has('to')): ?><label>To<input type="date" name="to" value="<?= date('Y-m-d') ?>"></label><?php endif ?>
  <?php if ($has('class')): ?><label>Class<select name="class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select></label><?php endif ?>
  <?php if ($has('section')): ?><label>Section<select name="section"><option value="">All</option></select></label><?php endif ?>
  <?php if ($has('area')): ?><label>Area<select name="area"><option value="">All areas</option><?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>"><?= esc($a['name']) ?></option><?php endforeach ?></select></label><?php endif ?>
  <?php if ($has('kind')): ?><label>Fees<select name="kind"><option value="fees">School fees</option><option value="transport">Bus fees</option><option value="">All</option><?php if (in_array($key, ['daily', 'daily-print', 'day-summary', 'voucher', 'cancelled'], true)): ?><option value="activity">Activity fees</option><?php endif ?></select></label><?php endif ?>
  <?php if ($has('mode')): ?><label>Mode<select name="mode"><option value="">All modes</option><?php foreach ($modes as $m): ?><option><?= esc($m) ?></option><?php endforeach ?></select></label><?php endif ?>
  <?php if ($has('show')): ?><label>Month columns show<select name="show"><option value="paid">Paid</option><option value="due">Due</option><option value="billed">Billed</option></select></label><?php endif ?>
  <?php if ($has('min')): ?><label>Due at least ₹<input type="number" name="min" min="0" step="1" style="width:110px" placeholder="0"></label><?php endif ?>
</div>
<p class="fr-note" id="frNote" hidden></p>
<div class="fr-tiles" id="frTiles"></div>
<div id="frTable"></div>
<div class="fr-tot" id="frTot" hidden></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/fee-reports/' . $key) ?>, SECS = <?= $J($sections) ?>, TITLE = <?= $J($def[0]) ?>, bar = document.getElementById('frBar'), dt = null, last = null;
  var kindSel = bar.querySelector('[name=kind]'); if (kindSel && <?= $J(in_array($key, ['daily', 'daily-print', 'day-summary', 'voucher', 'cancelled', 'head-paid-new'], true)) ?>) kindSel.value = '';
  function secs() {
    var s = bar.querySelector('[name=section]'), c = bar.querySelector('[name=class]'); if (!s) return;
    s.innerHTML = '<option value="">All</option>' + SECS.filter(function (x) { return c && +x.class_id === +c.value; }).map(function (x) { return '<option value="' + x.id + '">' + esc(x.name) + '</option>'; }).join('');
    s.disabled = !c || !c.value;
  }
  function q() {
    var p = new URLSearchParams();
    bar.querySelectorAll('[name]').forEach(function (i) { if (i.type === 'checkbox') { if (i.checked) p.set(i.name, '1'); } else if (i.value !== '') p.set(i.name, i.value); });
    return p;
  }
  function desc() {
    return [].map.call(bar.querySelectorAll('[name]'), function (i) {
      if (i.type === 'checkbox') return i.checked ? i.parentNode.textContent.trim() : '';
      if (i.value === '' && i.tagName !== 'SELECT') return '';
      var l = i.closest('label').firstChild.textContent.trim(); return l + ': ' + (i.tagName === 'SELECT' ? i.selectedOptions[0].text : (i.type === 'date' ? INV.date(i.value) : i.value));
    }).filter(Boolean).join(' · ');
  }
  function fmt(c, v) {
    if (v === null || v === undefined || v === '') return '';
    if (c.type === 'money') return (+v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (c.type === 'date') return INV.date(String(v).slice(0, 10));
    return esc(String(v));
  }
  function draw(j) {
    last = j;
    var n = document.getElementById('frNote'); n.hidden = !j.note; n.textContent = j.note || '';
    document.getElementById('frTiles').innerHTML = '<div><small>Rows</small><b>' + j.rows.filter(function (r) { return !r._sub; }).length + '</b></div>' + (j.tiles || []).map(function (t) { return '<div><small>' + esc(t[0]) + '</small><b>' + (t[2] ? '₹' + fmt({ type: 'money' }, t[1]) : esc(String(t[1]))) + '</b></div>'; }).join('');
    var cols = j.cols.map(function (c, i) {
      var num = c.type === 'money' || c.type === 'int';
      return { key: c.key, label: c.label, align: num ? 'right' : undefined, sortable: !j.rows.some(function (r) { return r._sub; }), primary: i === 0 || c.key === 'name',
        render: function (r) { var v = fmt(c, r[c.key]); return r._sub ? '<b>' + v + '</b>' : v; } };
    });
    document.getElementById('frTable').innerHTML = '';
    dt = new U.DataTable('#frTable', { title: TITLE, filename: TITLE.toLowerCase().replace(/[^a-z0-9]+/g, '-'), columns: cols, data: j.rows, pageSize: 50, pageSizes: [25, 50, 100, 500, 5000], emptyText: 'Nothing for these filters.' });
    var tk = Object.keys(j.totals || {}).filter(function (k) { return j.totals[k]; }), t = document.getElementById('frTot');
    t.hidden = !tk.length || !j.rows.length;
    t.innerHTML = '<table><tr><td><small class="iv-muted">TOTAL</small></td>' + tk.map(function (k) { var c = j.cols.filter(function (x) { return x.key === k; })[0]; return '<td class="num"><small class="iv-muted">' + esc(c.label) + '</small><b>' + fmt(c, j.totals[k]) + '</b></td>'; }).join('') + '</tr></table>';
  }
  function run() {
    var p = q(); history.replaceState(null, '', '?' + p.toString());
    fetch(BASE + '/data?' + p.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { if (j.error) return U.notify.error(j.error); draw(j); })
      .catch(function () { U.notify.error('Could not load the report.'); });
  }
  // filters from the address bar (so a report can be bookmarked)
  new URLSearchParams(location.search).forEach(function (v, k) { var i = bar.querySelector('[name="' + k + '"]'); if (!i) return; if (i.type === 'checkbox') i.checked = v === '1'; else if (i.name !== 'section') i.value = v; });
  secs(); var sv = new URLSearchParams(location.search).get('section'); if (sv && bar.querySelector('[name=section]')) bar.querySelector('[name=section]').value = sv;
  bar.addEventListener('change', function (e) { if (e.target.name === 'class') secs(); run(); });
  document.getElementById('bPrint').onclick = function () { var p = q(); p.set('_f', desc()); window.open(BASE + '/print?' + p.toString(), '_blank'); };
  run();
})();
</script>
<?= $this->endSection() ?>
