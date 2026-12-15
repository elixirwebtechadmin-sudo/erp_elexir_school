<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.ci{min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:12.5px}
.ci.v{width:90px;text-align:right}.ci.n{width:150px}
.ci.ch{border-color:var(--c-amber);background:color-mix(in srgb,var(--c-amber) 10%,var(--surface))}
.net{font-weight:700;white-space:nowrap}
tr.saving{opacity:.5;pointer-events:none}
</style>
<section class="page-head">
  <div><h1>Transport concession</h1><p>Give a student a concession on their transport fee: a fixed ₹ off each month, or a % off. It applies to unpaid months straight away; paid months stay as they are.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/assign', 'attr') ?>">Assign students</a></div>
</section>
<section class="card purple">
  <div id="filters" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <select id="fCls" class="dd" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select>
    <select id="fArea" class="dd" aria-label="Area"><option value="">All areas</option><?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>"><?= esc($a['name']) ?></option><?php endforeach ?></select>
    <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" id="fHas" style="width:17px;height:17px"> Only with a concession</label>
  </div>
  <div id="ccTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var base = <?= json_encode($base . '/transport/') ?>, csrfName = <?= json_encode(csrf_token()) ?>, csrf = <?= json_encode(csrf_hash()) ?>;
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var conc = function (fee, t, v) { fee = +fee || 0; v = +v || 0; return t === 'percent' ? Math.min(fee, fee * Math.min(v, 100) / 100) : t === 'amount' ? Math.min(fee, v) : 0; };
  var dt = new U.DataTable('#ccTable', { title: 'Transport concession', filename: 'transport-concession', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., father…',
    server: { url: base + 'concession/list', params: function () { return { class: $('#fCls').value, area: $('#fArea').value, has: $('#fHas').checked ? 1 : '' }; } },
    columns: [
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<a class="linkbtn" href="' + base + 'student/' + r.id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.class_name + '-' + r.section) + ' · ' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'area_name', label: 'Area', sortable: false, render: function (r) { return r.area_name ? esc(r.area_name) : '<span class="muted">Not set</span>'; }, exportValue: function (r) { return r.area_name || ''; } },
      { key: 'fee', label: 'Monthly fee', sortable: false, render: function (r) { return r.fee ? money(r.fee) : '—'; }, exportValue: function (r) { return r.fee || ''; } },
      { key: 'conc_type', label: 'Concession', sortable: false, export: false, render: function (r) {
          return '<span style="display:flex;gap:6px;align-items:center;flex-wrap:wrap" data-r="' + r.id + '" data-fee="' + (+r.fee || 0) + '"><select class="ci" data-k="conc_type" aria-label="Concession type for ' + esc(r.name) + '">' +
            [['none', 'None'], ['amount', '₹ off a month'], ['percent', '% off']].map(function (o) { return '<option value="' + o[0] + '"' + (r.conc_type === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>' +
            '<input class="ci v" type="number" min="0" step="0.01" data-k="conc_value" value="' + (r.conc_type === 'none' ? '' : +r.conc_value) + '"' + (r.conc_type === 'none' ? ' disabled' : '') + ' aria-label="Concession value">' +
            '<input class="ci n" data-k="conc_note" maxlength="150" placeholder="Reason" value="' + esc(r.conc_note || '') + '" aria-label="Reason"></span>'; } },
      { key: 'net', label: 'Pays a month', sortable: false, render: function (r) { return '<span class="net" data-net="' + r.id + '">' + money((+r.fee || 0) - conc(r.fee, r.conc_type, r.conc_value)) + '</span>'; }, exportValue: function (r) { return (+r.fee || 0) - conc(r.fee, r.conc_type, r.conc_value); } },
      { key: 'conc_total', label: 'Concession this session', render: function (r) { return +r.conc_total ? '<b style="color:var(--c-green)">' + money(r.conc_total) + '</b>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.conc_total; } },
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return '<button type="button" class="btn btn-brand" data-save="' + r.id + '" style="min-height:34px;padding:0 12px;font-size:12.5px">Save</button>'; } }
    ] });
  ['#fCls', '#fArea', '#fHas'].forEach(function (s) { $(s).onchange = function () { dt.reload(); }; });
  var box = function (id) { return document.querySelector('[data-r="' + id + '"]'); };
  var live = function (id) {
    var b = box(id), t = b.querySelector('[data-k=conc_type]').value, v = b.querySelector('[data-k=conc_value]'); v.disabled = t === 'none'; if (t === 'none') v.value = '';
    document.querySelector('[data-net="' + id + '"]').textContent = money(+b.dataset.fee - conc(b.dataset.fee, t, v.value));
  };
  document.addEventListener('input', function (e) { var b = e.target.closest('[data-r]'); if (b) { e.target.classList.add('ch'); live(b.dataset.r); } });
  document.addEventListener('change', function (e) { var b = e.target.closest('[data-r]'); if (b) { e.target.classList.add('ch'); live(b.dataset.r); } });
  document.addEventListener('click', function (e) {
    var s = e.target.closest('[data-save]'); if (!s) return;
    var id = s.dataset.save, b = box(id), t = b.querySelector('[data-k=conc_type]').value, v = b.querySelector('[data-k=conc_value]').value;
    if (t === 'percent' && +v > 100) { U.notify.error('A percentage can be at most 100.'); return; }
    if (t !== 'none' && !(+v > 0)) { U.notify.error('Enter the concession ' + (t === 'percent' ? '%' : 'amount') + '.'); return; }
    var fd = new FormData(); fd.append(csrfName, csrf); fd.append('conc_type', t); fd.append('conc_value', v); fd.append('conc_note', b.querySelector('[data-k=conc_note]').value);
    var tr = s.closest('tr'); if (tr) tr.classList.add('saving');
    fetch(base + 'concession/' + id, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      csrf = j.csrf || csrf; if (tr) tr.classList.remove('saving');
      if (j.error) { U.notify.error(j.error); return; } b.querySelectorAll('.ch').forEach(function (x) { x.classList.remove('ch'); }); U.notify.success(j.message); dt.reload();
    }).catch(function () { if (tr) tr.classList.remove('saving'); U.notify.error('Not saved. Try again.'); });
  });
})();
</script>
<?= $this->endSection() ?>
