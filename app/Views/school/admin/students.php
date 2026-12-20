<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $total = array_sum($counts); ?>
<style>
.st-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.st-tabs button{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 14px;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer;color:var(--muted);display:inline-flex;gap:6px;align-items:center}
.st-tabs button b{font-size:11px;padding:1px 7px;border-radius:99px;background:var(--surface-2);color:var(--ink)}
.st-tabs button.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}.st-tabs button.on b{background:rgba(255,255,255,.2);color:inherit}
.st-tabs .def.on{background:var(--c-red);border-color:var(--c-red)}
.mini-av{width:36px;height:36px;border-radius:50%;flex:0 0 auto;display:grid;place-items:center;font-weight:700;font-size:12px;color:#fff;background:var(--school);overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.st-cell{display:flex;gap:10px;align-items:center;min-width:210px}
.ra{display:flex;gap:4px;justify-content:flex-end}
#stCard{--ewt-dt-min:900px}#stCard .ewt-dt-tools{flex-wrap:wrap}@media(min-width:900px){#stCard{--ewt-dt-min:2900px}}
</style>
<section class="page-head">
  <div><h1>View students</h1><p>Every detail of each student. Scroll sideways for more columns. Search by name, admission number, student ID, father’s name or mobile; Copy, Excel and CSV export everyone matching.</p></div>
  <div class="page-actions">
    <a class="btn btn-ghost" href="<?= esc($base . '/fees/due', 'attr') ?>"><?= ic('rupee') ?>Fee due list</a>
    <a class="btn btn-ghost" href="<?= esc($base . '/students/bulk', 'attr') ?>"><?= ic('form') ?>Bulk update</a>
    <a class="btn btn-brand" href="<?= esc($base . '/admission', 'attr') ?>"><?= ic('plus') ?>Add student</a>
  </div>
</section>
<section class="card blue" id="stCard">
  <div class="st-tabs" role="tablist" aria-label="Student status">
    <button type="button" class="on" data-st="" role="tab">All <b><?= $total ?></b></button>
    <button type="button" data-st="Active" role="tab">Active <b><?= (int) ($counts['Active'] ?? 0) ?></b></button>
    <button type="button" data-st="Inactive" role="tab">Disabled <b><?= (int) ($counts['Inactive'] ?? 0) ?></b></button>
    <button type="button" data-st="Left" role="tab">TC issued <b><?= (int) ($counts['Left'] ?? 0) ?></b></button>
  </div>
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap">
    <div class="field" style="min-width:160px"><select id="fSes" aria-label="Session"><?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === (int) ($session['id'] ?? 0) ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (school)' : '' ?><?= ($ownSession ?? false) && (int) $s['id'] === (int) ($session['id'] ?? 0) ? ' (yours)' : '' ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:140px"><select id="fCls" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="stTable"></div>
</section>
<form method="post" id="postForm" hidden><?= csrf_field() ?><input type="hidden" name="on" value=""></form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode($base . '/students/') ?>, root = <?= json_encode(base_url()) ?>, $ = function (s) { return document.querySelector(s); };
  var st = '';
  var feeUrl = <?= json_encode($base . '/fees/student/') ?>;
  var txt = function (k, label, hide) { return { key: k, label: label, sortable: false, hideOnMobile: !!hide, render: function (r) { return r[k] ? esc(r[k]) : '<span class="muted">—</span>'; }, exportValue: function (r) { return r[k] || ''; } }; };
  var dmy = function (d) { return d ? String(d).slice(0, 10).split('-').reverse().join('-') : ''; };
  var dt_ = function (k, label) { return { key: k, label: label, sortable: false, hideOnMobile: true, render: function (r) { return r[k] ? '<span class="nowrap">' + dmy(r[k]) + '</span>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return dmy(r[k]); } }; };
  var pill = { Active: ['green', 'Active'], Inactive: ['orange', 'Disabled'], Left: ['red', 'TC issued'], Alumni: ['blue', 'Alumni'] };
  var svg = {
    edit: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>',
    print: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg>',
    off: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg>',
    on: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M20 6L9 17l-5-5"/></svg>',
    eye: '<svg class="ico" viewBox="0 0 24 24" style="width:15px;height:15px"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>',
    tc: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M9 14h6M9 18h4"/></svg>'
  };
  var dt = new U.DataTable('#stTable', { title: 'Students', filename: 'students', pageSize: 25, pageSizes: [25, 50, 100, 500], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., ID, father or mobile…',
    server: { url: <?= json_encode($base . '/students/list') ?>, params: function () { return { session: $('#fSes').value, class: $('#fCls').value, status: st }; } },
    columns: [
      { key: 'sn', label: '#', sortable: false, render: function (r) { return '<span class="muted">' + ((dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1) + '</span>'; }, exportValue: function (r) { return (dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1; } },
      { key: 'name', label: 'Student name', primary: true, render: function (r) {
          var av = r.photo_url ? '<img src="' + esc(root + r.photo_url) + '" alt="">' : esc((r.name.match(/\b\w/g) || []).slice(0, 2).join('').toUpperCase());
          return '<div class="st-cell"><span class="mini-av">' + av + '</span><span><a class="linkbtn" href="' + base + r.id + '"><b>' + esc(r.name) + '</b></a>' + (r.admission_type === 'New' ? '<div class="small" style="color:var(--c-green);font-weight:600">New admission</div>' : '') + '</span></div>'; }, exportValue: function (r) { return r.name; } },
      txt('gender', 'Gender', true),
      { key: 'class_name', label: 'Class', render: function (r) { return '<span class="nowrap">' + esc(r.class_name) + '</span>'; }, exportValue: function (r) { return r.class_name; } },
      { key: 'section', label: 'Section', sortable: false, render: function (r) { return esc(r.section) + '<div class="small muted">Roll ' + esc(r.roll_no || '—') + '</div>'; }, exportValue: function (r) { return r.section; } },
      { key: 'admission_no', label: 'Adm no.', render: function (r) { return '<b class="nowrap">' + esc(r.admission_no) + '</b><div class="small muted">' + esc(r.student_yearly_id || '') + '</div>'; }, exportValue: function (r) { return r.admission_no; } },
      dt_('dob', 'DOB'),
      txt('father_name', 'Father’s name', true),
      { key: 'father_phone', label: 'Father’s number', sortable: false, hideOnMobile: true, render: function (r) { var ph = r.father_phone || r.phone; return ph ? '<a class="linkbtn nowrap" href="tel:' + esc(ph) + '">' + esc(ph) + '</a>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.father_phone || r.phone || ''; } },
      txt('blood_group', 'Blood group', true),
      dt_('admitted_on', 'D.O.J.'),
      { key: 'aadhaar_last4', label: 'Aadhaar', sortable: false, hideOnMobile: true, render: function (r) { return r.aadhaar_last4 ? '<span class="nowrap" title="Only the last 4 digits are stored">XXXX XXXX ' + esc(r.aadhaar_last4) + '</span>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.aadhaar_last4 ? 'XXXX XXXX ' + r.aadhaar_last4 : ''; } },
      txt('mother_name', 'Mother’s name', true),
      { key: 'mother_phone', label: 'Mother’s phone', sortable: false, hideOnMobile: true, render: function (r) { return r.mother_phone ? '<a class="linkbtn nowrap" href="tel:' + esc(r.mother_phone) + '">' + esc(r.mother_phone) + '</a>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.mother_phone || ''; } },
      { key: 'address', label: 'Address', sortable: false, hideOnMobile: true, render: function (r) { return r.address ? '<span style="display:inline-block;min-width:200px;white-space:normal">' + esc(r.address) + '</span>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.address || ''; } },
      txt('pincode', 'Pincode', true), txt('apl_bpl', 'Economic category', true), txt('caste', 'Caste', true), txt('sub_caste', 'Sub-caste', true), txt('religion', 'Religion', true), txt('category', 'Category', true), txt('house_name', 'House', true),
      { key: 'due', label: 'Fee due', type: 'number', render: function (r) { var d = Math.max(0, +r.due || 0); return d > 0 ? '<b style="color:var(--c-red)" class="nowrap">₹' + d.toLocaleString('en-IN') + '</b>' : '<span class="muted small">Nil</span>'; }, exportValue: function (r) { return Math.max(0, +r.due || 0); } },
      { key: 'status', label: 'Status', render: function (r) { var p = pill[r.student_status] || ['blue', r.student_status]; return '<span class="pill ' + p[0] + '">' + p[1] + '</span>'; }, exportValue: function (r) { return (pill[r.student_status] || [0, r.student_status])[1]; } },
      { key: 'id', label: 'Actions', sortable: false, render: function (r) {
          var a = '<div class="ra">' +
            '<a class="act" href="' + base + r.id + '/edit" title="Edit" aria-label="Edit ' + esc(r.name) + '">' + svg.edit + '</a>' +
            '<a class="act" href="' + base + r.id + '/print" target="_blank" rel="noopener" title="Print profile" aria-label="Print profile of ' + esc(r.name) + '">' + svg.print + '</a>';
          if (r.student_status === 'Active') a += '<button type="button" class="act" data-status="0" data-id="' + r.id + '" data-name="' + esc(r.name) + '" title="Disable" aria-label="Disable ' + esc(r.name) + '" style="color:var(--c-orange)">' + svg.off + '</button>';
          if (r.student_status === 'Inactive') a += '<button type="button" class="act" data-status="1" data-id="' + r.id + '" data-name="' + esc(r.name) + '" title="Enable" aria-label="Enable ' + esc(r.name) + '" style="color:var(--c-green)">' + svg.on + '</button>';
          a += '<a class="act" href="' + base + r.id + '?doc=' + (r.student_status === 'Left' ? '' : 'tc') + '#documents" title="' + (r.student_status === 'Left' ? 'Certificates' : 'TC & certificates') + '" aria-label="Certificates for ' + esc(r.name) + '" style="color:var(--c-red)">' + svg.tc + '</a>';
          return a + '</div>'; }, export: false },
      { key: 'fee', label: 'Fee statement', sortable: false, export: false, render: function (r) { return '<a class="btn btn-ghost nowrap" style="min-height:32px;padding:0 10px;font-size:12px" href="' + feeUrl + r.enrollment_id + '" title="Fee statement of ' + esc(r.name) + '">' + svg.eye + ' View</a>'; } }
    ] });
  // Copy (this page, ready to paste in Excel), Excel (everyone matching) and PDF next to CSV / Print
  var bar = document.querySelector('#stTable .ewt-dt-tools');
  if (bar) {
    var mk = function (label, fn) { var b = document.createElement('button'); b.type = 'button'; b.className = 'ewt-dt-tool'; b.textContent = label; b.onclick = fn; bar.insertBefore(b, bar.firstChild); };
    mk('PDF', function () { U.notify.info('In the print window choose “Save as PDF”.'); setTimeout(function () { (bar.querySelector('[data-act="print"]') || { click: function () { window.print(); } }).click(); }, 400); });
    mk('Excel', function () { dt.exportCSV(); U.notify.info('The file opens in Excel, with every student matching the filters.'); });
    mk('Copy', function () {
      var cols = dt._exportCols(), rows = dt._serverRows || [];
      var txt = [cols.map(function (c) { return c.label; }).join('\t')].concat(rows.map(function (r) { return cols.map(function (c) { return String(dt._exportVal(r, c)).replace(/\s+/g, ' '); }).join('\t'); })).join('\n');
      (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).then(function () { U.notify.success(rows.length + ' rows copied. Paste them in Excel or Sheets.'); }, function () { U.notify.error('Copy is blocked in this browser. Use Excel instead.'); });
    });
  }
  $('#fSes').onchange = $('#fCls').onchange = function () { dt.reload(); };
  document.querySelectorAll('[data-st]').forEach(function (b) {
    b.onclick = function () { st = b.dataset.st; document.querySelectorAll('[data-st]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b); }); dt.reload(); };
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-status]'); if (!b) return;
    var on = b.dataset.status === '1';
    U.confirm({ title: (on ? 'Enable ' : 'Disable ') + b.dataset.name + '?', text: on ? 'Their student login works again.' : 'Their student login is switched off. Records are kept and you can enable them again.', danger: !on, confirmText: on ? 'Enable' : 'Disable' })
      .then(function (ok) { if (!ok) return; var f = $('#postForm'); f.action = base + b.dataset.id + '/status'; f.on.value = on ? 1 : 0; f.submit(); });
  });
})();
</script>
<?= $this->endSection() ?>
