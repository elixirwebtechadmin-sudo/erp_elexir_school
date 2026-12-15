<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.tiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(max-width:1000px){.tiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tile{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2)}.tile small{display:block;color:var(--muted);font-size:11.5px;font-weight:600}.tile b{display:block;font-size:20px;margin-top:2px}
.tile.big{background:color-mix(in srgb,var(--c-red) 10%,var(--surface));border-color:color-mix(in srgb,var(--c-red) 35%,transparent)}.tile.big b{color:var(--c-red)}
.fl{display:flex;gap:8px;flex-wrap:wrap;align-items:end}
.fl label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%}
.ms{font-size:11.5px;color:var(--muted);max-width:180px;white-space:normal}
.amt{white-space:nowrap}.amt.z{color:var(--muted)}
#dueTable .ewt-dt-tools{flex-wrap:wrap}
</style>
<section class="page-head">
  <div><h1>Fee due list</h1><p>Students who owe fees up to the date you choose, with school fees, transport and hostel shown separately. Sorted by the biggest dues first.</p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/fees/collect', 'attr') ?>"><?= ic('rupee') ?>Collect fee</a></div>
</section>
<section class="card orange">
  <div class="tiles" id="tiles" aria-live="polite">
    <div class="tile"><small>Students with dues</small><b data-k="students">…</b></div>
    <div class="tile big"><small>Total due</small><b data-k="total_due">…</b></div>
    <div class="tile"><small>School fees</small><b data-k="fee_due">…</b></div>
    <div class="tile"><small>Transport</small><b data-k="transport_due">…</b></div>
    <div class="tile"><small>Hostel</small><b data-k="hostel_due">…</b></div>
  </div>
  <div id="filters" class="fl">
    <label>Due as on<input type="date" id="fTill" class="dd" value="<?= date('Y-m-d') ?>"></label>
    <label>Class<select id="fCls" class="dd"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select></label>
    <label>Section<select id="fSec" class="dd"><option value="">All sections</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>" data-c="<?= $s['class_id'] ?>"><?= esc($s['class_name'] . ' - ' . $s['name']) ?></option><?php endforeach ?></select></label>
    <label>Due in<select id="fKind" class="dd"><option value="">Anything</option><option value="fee">School fees</option><option value="transport">Transport</option><option value="hostel">Hostel</option></select></label>
    <label>At least (₹)<input type="number" id="fMin" class="dd" min="0" step="100" style="width:110px" placeholder="0"></label>
  </div>
  <div id="dueTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/fees/') ?>, stu = <?= json_encode($base . '/students/') ?>;
  var MN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var amt = function (v) { return +v > 0 ? '<span class="amt">' + money(v) + '</span>' : '<span class="amt z">—</span>'; };
  var dmy = function (d) { return d ? String(d).slice(0, 10).split('-').reverse().join('-') : ''; };
  var params = function () { return { till: $('#fTill').value, class: $('#fCls').value, section: $('#fSec').value, kind: $('#fKind').value, min: $('#fMin').value }; };
  var sn = function (r) { return (dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1; };
  var dt = new U.DataTable('#dueTable', { title: 'Fee due list', filename: 'fee-due-list', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., father or mobile…', server: { url: base + 'due/list', params: params },
    columns: [
      { key: 'sn', label: '#', sortable: false, render: function (r) { return '<span class="muted">' + sn(r) + '</span>'; }, exportValue: sn },
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<a class="linkbtn" href="' + stu + r.student_id + '"><b>' + esc(r.name) + '</b></a><div class="small muted">' + esc(r.class_name + '-' + r.section) + (r.roll_no ? ' · Roll ' + esc(r.roll_no) : '') + ' · ' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'father_name', label: 'Parent', sortable: false, hideOnMobile: true, render: function (r) { var ph = r.father_phone || r.mother_phone; return esc(r.father_name || '—') + (ph ? '<div class="small"><a class="linkbtn" href="tel:' + esc(ph) + '">' + esc(ph) + '</a></div>' : ''); }, exportValue: function (r) { return r.father_name || ''; } },
      { key: 'months', label: 'Months due', render: function (r) { return '<b>' + r.months + '</b><div class="ms">' + esc(String(r.month_list || '').split(',').map(function (m) { return MN[+m]; }).join(', ')) + '</div>'; }, exportValue: function (r) { return r.months; } },
      { key: 'fee_due', label: 'School fees', sortable: false, render: function (r) { return amt(r.fee_due); }, exportValue: function (r) { return r.fee_due; } },
      { key: 'transport_due', label: 'Transport', sortable: false, hideOnMobile: true, render: function (r) { return amt(r.transport_due); }, exportValue: function (r) { return r.transport_due; } },
      { key: 'hostel_due', label: 'Hostel', sortable: false, hideOnMobile: true, render: function (r) { return amt(r.hostel_due); }, exportValue: function (r) { return r.hostel_due; } },
      { key: 'total_due', label: 'Total due', render: function (r) { return '<b style="color:var(--c-red)" class="amt">' + money(r.total_due) + '</b>'; }, exportValue: function (r) { return r.total_due; } },
      { key: 'last_paid', label: 'Last paid', render: function (r) { return r.last_paid ? '<span class="nowrap">' + dmy(r.last_paid) + '</span>' : '<span class="muted">Never</span>'; }, exportValue: function (r) { return r.last_paid ? dmy(r.last_paid) : 'Never'; } },
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return '<a class="btn btn-brand" style="min-height:34px;padding:0 12px;font-size:12.5px" href="' + base + 'student/' + r.id + '">Collect</a>'; } }
    ] });
  var totals = function () { fetch(base + 'due/totals?' + new URLSearchParams(Object.assign(params(), { q: ((document.querySelector('#dueTable input[type=search]') || {}).value || '') })).toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
    document.querySelectorAll('#tiles [data-k]').forEach(function (b) { b.textContent = b.dataset.k === 'students' ? (+j.students).toLocaleString('en-IN') : money(j[b.dataset.k]); }); }); };
  var cls = $('#fCls'), sec = $('#fSec');
  var syncSec = function () { [].forEach.call(sec.options, function (o) { if (o.value) o.hidden = !!cls.value && o.dataset.c !== cls.value; }); if (sec.selectedOptions[0] && sec.selectedOptions[0].hidden) sec.value = ''; };
  var go = function () { dt.reload(); totals(); };
  cls.addEventListener('change', function () { syncSec(); go(); });
  ['#fTill', '#fSec', '#fKind'].forEach(function (s) { $(s).onchange = go; });
  var tm; $('#fMin').addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(go, 400); });
  // Copy and Excel next to CSV / Print
  var bar = document.querySelector('#dueTable .ewt-dt-tools');
  if (bar) {
    var mk = function (label, fn) { var b = document.createElement('button'); b.type = 'button'; b.className = 'ewt-dt-tool'; b.textContent = label; b.onclick = fn; bar.insertBefore(b, bar.firstChild); };
    mk('Excel', function () { dt.exportCSV(); U.notify.info('The file opens in Excel, with every student matching the filters.'); });
    mk('Copy', function () { var cols = dt._exportCols(), rows = dt._serverRows || [];
      var txt = [cols.map(function (c) { return c.label; }).join('\t')].concat(rows.map(function (r) { return cols.map(function (c) { return String(dt._exportVal(r, c)).replace(/\s+/g, ' '); }).join('\t'); })).join('\n');
      (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).then(function () { U.notify.success(rows.length + ' rows copied.'); }, function () { U.notify.error('Copy is blocked in this browser. Use Excel instead.'); }); });
  }
  totals();
})();
</script>
<?= $this->endSection() ?>
