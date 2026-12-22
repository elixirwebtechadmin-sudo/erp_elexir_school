<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.st-h{display:grid;grid-template-columns:minmax(0,1fr) 120px;gap:10px;align-items:center;padding:6px 0;border-bottom:1px dashed var(--line);font-size:13.5px}
.st-h small{display:block;color:var(--muted);font-size:11.5px}
.st-h input{min-height:40px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;color:var(--ink);width:100%;text-align:right}
.st-sec{font-weight:800;font-size:13px;color:var(--muted);margin-top:6px}
.st-sum{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.st-sum div{background:var(--surface-2);border-radius:12px;padding:8px 10px}.st-sum small{display:block;font-size:11px;color:var(--muted);font-weight:700}.st-sum b{font-size:16px}
.st-v{border:1px solid var(--line);border-radius:12px;padding:8px 10px;font-size:12.5px;display:grid;gap:4px}
</style>
<section class="page-head">
  <div><h1>Salary structure</h1><p>Each staff member’s monthly salary from a month on. A raise is a new structure from the month it starts; earlier months keep the old one.</p></div>
</section>
<section class="card blue" style="--ewt-dt-min:820px">
  <div class="iv-f" id="sF">
    <div class="field"><select id="fMonth" aria-label="As in month"><?php foreach ($months as $m): ?><option value="<?= $m['key'] ?>"<?= $month && $m['key'] === $month['key'] ? ' selected' : '' ?>>As in <?= esc($m['label']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fShow" aria-label="Show"><option value="">All staff</option><option value="no">No salary set</option><option value="yes">Salary set</option><option value="bank">Bank details missing</option></select></div>
  </div>
  <div id="sTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/hr/structure') ?>, H = <?= $J($heads) ?>, MONTHS = <?= $J($months) ?>, $ = function (s) { return document.querySelector(s); }, rows = [];
  var get = function (u) { return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  var money = INV.money;
  var dt = new U.DataTable('#sTable', { title: 'Salary structure', filename: 'salary-structure', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#sF'), data: [], searchPlaceholder: 'Search staff, designation…', selectable: true,
    selectionActions: [{ label: 'Set the same salary for selected', onClick: function (s) { open(s); } }],
    columns: [
      { key: 'name', label: 'Staff', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc([r.code, r.designation, r.department].filter(Boolean).join(' · ')) + '</div>'; } },
      { key: 'gross', label: 'Gross', render: function (r) { return r.structure ? '<b>' + money(r.gross) + '</b>' : '<span class="pill orange">Not set</span>'; } },
      { key: 'deductions', label: 'Deductions', render: function (r) { return r.structure ? money(r.deductions) : '—'; } },
      { key: 'net', label: 'Net (full month)', render: function (r) { return r.structure ? '<b style="color:var(--c-green)">' + money(r.net) + '</b>' : '—'; } },
      { key: 'from', label: 'From', sortable: false, render: function (r) { return r.structure ? INV.date(r.structure.from_month).replace(/^\d+ /, '') + (r.versions > 1 ? '<div class="iv-small iv-muted">' + r.versions + ' versions</div>' : '') : ''; } },
      { key: 'bank', label: 'Bank / UAN', sortable: false, render: function (r) { return (r.bank ? '<span class="pill green">Bank ✓</span>' : '<span class="pill red">No bank</span>') + (r.uan ? '' : ' <span class="pill">No UAN</span>'); } },
      { key: 'x', label: '', sortable: false, render: function (r) { return '<span class="iv-acts"><button type="button" class="btn ' + (r.structure ? 'btn-ghost' : 'btn-brand') + '" data-action="set">' + (r.structure ? 'Change' : 'Set salary') + '</button>' + (r.versions ? '<button type="button" class="btn btn-ghost" data-action="hist">History</button>' : '') + '</span>'; } }
    ] });
  dt.on('action', function (e) { if (e.action === 'set') open([e.row]); if (e.action === 'hist') hist(e.row); });
  function load() { get(BASE + '/data?month=' + $('#fMonth').value).then(function (j) { rows = j.rows; dt.setData(rows); filt(); }); }
  function filt() { var s = $('#fShow').value; dt.setFilter(function (r) { return !s || (s === 'no' ? !r.structure : s === 'yes' ? !!r.structure : !r.bank); }); }
  $('#fMonth').onchange = load; $('#fShow').onchange = filt;
  /* same sums as the server, for a full month */
  function calc(v) {
    var basic = 0, epf = 0, gross = 0, ded = 0;
    ['fixed', 'pct_basic', 'pct_gross'].forEach(function (p) {
      H.forEach(function (h) { if (h.type !== 'earning' || h.calc !== p || !(+v[h.id] > 0)) return; var a = p === 'fixed' ? +v[h.id] : p === 'pct_basic' ? basic * v[h.id] / 100 : gross * v[h.id] / 100; a = Math.round(a); if (+h.is_basic) basic += a; if (+h.is_basic || +h.epf_wage) epf += a; gross += a; });
    });
    H.forEach(function (h) {
      if (h.type !== 'deduction' || !(+v[h.id] > 0)) return;
      if (h.calc === 'fixed') { ded += +v[h.id]; return; }
      if (h.upto != null && gross > h.upto) return;
      var b = h.calc === 'pct_basic' ? (epf || basic) : gross; if (h.cap != null) b = Math.min(b, h.cap);
      ded += h.calc === 'pct_gross' ? Math.ceil(b * v[h.id] / 100) : Math.round(b * v[h.id] / 100);
    });
    return { gross: gross, ded: ded, net: gross - ded };
  }
  function open(list) {
    var one = list.length === 1 ? list[0] : null, cur = one && one.structure ? one.structure.lines : {}, isNew = !(one && one.structure);
    var mo = MONTHS.map(function (m) { return '<option value="' + m.key + '"' + (m.key === $('#fMonth').value ? ' selected' : '') + '>' + esc(m.label) + '</option>'; }).join('');
    var row = function (h) {
      var pct = h.calc !== 'fixed', v = cur[h.id] != null ? cur[h.id] : (isNew && pct ? h.pct : '');
      return '<div class="st-h"><span><b>' + esc(h.name) + '</b><small>' + (pct ? '% of ' + (h.calc === 'pct_basic' ? 'basic' : 'gross') + (h.cap != null ? ', on at most ₹' + (+h.cap) : '') + (h.upto != null ? ', only if gross ≤ ₹' + (+h.upto) : '') + ' · 0 = not for this person' : 'Amount a month' + (+h.prorate ? '' : ' (not cut for leave)')) + '</small></span>' +
        '<input type="number" min="0" step="' + (pct ? '0.01' : '1') + '" data-h="' + h.id + '" value="' + esc(v) + '" placeholder="' + (pct ? '%' : '₹') + '" aria-label="' + esc(h.name) + '"></div>';
    };
    var body = '<div class="iv-small">' + (one ? '<b>' + esc(one.name) + '</b> · ' + esc(one.designation || '') : '<b>' + list.length + ' staff:</b> ' + list.map(function (r) { return esc(r.name); }).join(', ')) + '</div>' +
      '<div class="field" style="margin:0"><label for="stM">Applies from</label><select id="stM">' + mo + '</select></div>' +
      '<div class="st-sec">Earnings</div>' + H.filter(function (h) { return h.type === 'earning'; }).map(row).join('') +
      '<div class="st-sec">Deductions</div>' + H.filter(function (h) { return h.type === 'deduction'; }).map(row).join('') +
      '<div class="field" style="margin:0"><label for="stN">Note (optional)</label><input id="stN" placeholder="e.g. Annual increment 2026" value="' + esc(one && one.structure && !isNew ? one.structure.note || '' : '') + '"></div>' +
      '<div class="st-sum" id="stSum"></div><div class="iv-acts" style="justify-content:flex-end"><button type="button" class="btn btn-brand" id="stSave">Save salary</button></div>';
    var d = INV.drawer(one ? 'Salary · ' + one.name : 'Same salary for ' + list.length + ' staff', 'Full-month amounts; leave without pay is cut when the month’s salary is made.', body);
    var vals = function () { var v = {}; d.querySelectorAll('input[data-h]').forEach(function (i) { v[i.dataset.h] = i.value; }); return v; };
    var sum = function () { var c = calc(vals()); d.querySelector('#stSum').innerHTML = '<div><small>Gross</small><b>' + money(c.gross) + '</b></div><div><small>Deductions</small><b>' + money(c.ded) + '</b></div><div><small>Net</small><b style="color:var(--c-green)">' + money(c.net) + '</b></div>'; };
    d.addEventListener('input', sum); sum();
    d.querySelector('#stSave').onclick = function () {
      var v = vals(), data = { from_month: d.querySelector('#stM').value, note: d.querySelector('#stN').value, 'users[]': list.map(function (r) { return r.id; }) };
      Object.keys(v).forEach(function (k) { data['lines[' + k + ']'] = v[k]; });
      ewtPost(BASE + '/save', data).then(function (j) {
        if (j.error) return U.notify.error(j.error); U.notify.success(j.message);
        if (j.locked) U.notify.info('Salaries already locked or paid from that month are not changed. Unlock them in Monthly Salary to use the new amounts.');
        INV.close(); load();
      });
    };
  }
  function hist(r) {
    get(BASE + '/history?user=' + r.id).then(function (j) {
      var name = function (id) { var h = H.filter(function (x) { return String(x.id) === String(id); })[0]; return h ? h.short_name : '?'; };
      var d = INV.drawer('Salary history · ' + r.name, '', j.rows.map(function (s) {
        var c = calc(s.lines);
        return '<div class="st-v"><b>From ' + esc(INV.date(s.from_month).replace(/^\d+ /, '')) + ' · gross ' + money(c.gross) + ' · net ' + money(c.net) + '</b><span class="iv-muted">' + Object.keys(s.lines).map(function (k) { return esc(name(k)) + ' ' + (+s.lines[k]); }).join(' · ') + '</span>' +
          (s.note ? '<span>' + esc(s.note) + '</span>' : '') + '<span class="iv-small iv-muted">by ' + esc(s.created_name || '—') + ' · ' + INV.when(s.created_at) + '</span><span><button type="button" class="btn btn-ghost" data-del="' + s.id + '" style="color:var(--c-red);padding:5px 10px">Remove</button></span></div>';
      }).join('') || '<div class="iv-empty">No salary set.</div>');
      d.addEventListener('click', function (e) {
        var b = e.target.closest('[data-del]'); if (!b) return;
        U.confirm({ title: 'Remove this salary version?', text: 'Months from then use the version before it.', danger: true, confirmText: 'Remove' }).then(function (ok) { if (ok) ewtPost(BASE + '/delete', { id: b.dataset.del }).then(function (x) { if (x.error) return U.notify.error(x.error); U.notify.success(x.message); INV.close(); load(); }); });
      });
    });
  }
  load();
})();
</script>
<?= $this->endSection() ?>
