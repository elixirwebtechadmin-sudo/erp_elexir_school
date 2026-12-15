<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $off = $status === 'Inactive'; ?>
<style>
.mini-av{width:36px;height:36px;border-radius:50%;flex:0 0 auto;display:grid;place-items:center;font-weight:700;font-size:12px;color:#fff;background:var(--school);overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.st-cell{display:flex;gap:10px;align-items:center}
.ra{display:flex;gap:4px;justify-content:flex-end}
.sign-th{height:28px;max-width:80px;object-fit:contain;background:#fff;border:1px solid var(--line);border-radius:6px}
.tabs2{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.tabs2 a{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 14px;font-size:12.5px;font-weight:600;color:var(--muted);display:inline-flex;gap:6px;align-items:center}
.tabs2 a b{font-size:11px;padding:1px 7px;border-radius:99px;background:var(--surface-2);color:var(--ink)}
.tabs2 a.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}.tabs2 a.on b{background:rgba(255,255,255,.2);color:inherit}
</style>
<section class="page-head">
  <div><h1><?= $off ? 'Disabled staff' : 'All staff' ?></h1><p><?= $off ? 'Staff who have left or are on hold. Their login is off and their records are kept. Enable them to bring them back.' : 'Every detail of your staff in one list. Scroll sideways for bank and statutory details; export to Excel any time.' ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/staff/designations', 'attr') ?>"><?= ic('gear') ?>Designations</a><a class="btn btn-brand" href="<?= esc($base . '/staff/new', 'attr') ?>"><?= ic('plus') ?>Add staff</a></div>
</section>
<section class="card blue" style="--ewt-dt-min:3400px">
  <nav class="tabs2" aria-label="Staff status">
    <a href="<?= esc($base . '/staff', 'attr') ?>" class="<?= $off ? '' : 'on' ?>">Active staff <b><?= (int) ($counts['Active'] ?? 0) ?></b></a>
    <a href="<?= esc($base . '/staff/disabled', 'attr') ?>" class="<?= $off ? 'on' : '' ?>">Disabled staff <b><?= (int) ($counts['Inactive'] ?? 0) ?></b></a>
  </nav>
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap">
    <div class="field" style="min-width:170px"><select id="fDes" aria-label="Designation"><option value="">All designations</option><?php foreach ($designations as $d): ?><option><?= esc($d['name']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:150px"><select id="fCat" aria-label="Staff category"><option value="">Teaching &amp; non-teaching</option><option>Teaching</option><option>Non-Teaching</option></select></div>
  </div>
  <div id="sfTable"></div>
</section>
<form method="post" id="postForm" hidden><?= csrf_field() ?><input type="hidden" name="on"><input type="hidden" name="note"><input type="hidden" name="relieving_date"></form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode($base . '/staff/') ?>, root = <?= json_encode(base_url()) ?>, me = <?= (int) $me['id'] ?>, off = <?= $off ? 'true' : 'false' ?>, $ = function (s) { return document.querySelector(s); };
  var d = function (v) { if (!v) return ''; var p = String(v).slice(0, 10).split('-'); return p[2] + '-' + p[1] + '-' + p[0]; };
  var txt = function (k) { return { key: k, render: function (r) { return r[k] ? esc(r[k]) : '<span class="muted">—</span>'; }, exportValue: function (r) { return r[k] || ''; } }; };
  var col = function (k, label, extra) { var c = txt(k); c.label = label; for (var x in (extra || {})) c[x] = extra[x]; return c; };
  var sn = function (r) { return (dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1; };
  var svg = {
    edit: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>',
    off: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg>',
    on: '<svg class="ico" viewBox="0 0 24 24" style="width:16px;height:16px"><path d="M20 6L9 17l-5-5"/></svg>'
  };
  var dt = new U.DataTable('#sfTable', { title: off ? 'Disabled staff' : 'Staff', filename: off ? 'disabled-staff' : 'staff', pageSize: 25, pageSizes: [10, 25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, staff ID, phone, email, designation…',
    server: { url: base + 'list', params: function () { return { status: off ? 'Inactive' : 'Active', designation: $('#fDes').value, category: $('#fCat').value }; } },
    columns: [
      { key: 'sn', label: '#', sortable: false, render: function (r) { return '<span class="muted">' + sn(r) + '</span>'; }, exportValue: sn },
      col('employee_code', 'Staff ID', { render: function (r) { return '<b class="nowrap">' + esc(r.employee_code || '—') + '</b>'; } }),
      { key: 'name', label: 'Staff name', primary: true, render: function (r) {
          var av = r.photo_url ? '<img src="' + esc(root + r.photo_url) + '" alt="">' : esc((r.name.match(/\b\w/g) || []).slice(0, 2).join('').toUpperCase());
          return '<div class="st-cell"><span class="mini-av">' + av + '</span><span><a class="linkbtn nowrap" href="' + base + r.id + '/edit"><b>' + esc(r.name) + '</b></a><div class="small muted nowrap">' + (r.role_key === 'school_admin' ? 'School admin' : esc(r.staff_category || 'Staff')) + (r.status_note ? ' · ' + esc(r.status_note) : '') + '</div></span></div>'; },
        exportValue: function (r) { return r.name; } },
      col('gender', 'Gender'), col('department', 'Department'), col('designation', 'Designation'), col('qualification', 'Qualification'), col('address', 'Address'),
      col('phone', 'Phone', { render: function (r) { return r.phone ? '<a class="linkbtn nowrap" href="tel:' + esc(r.phone) + '">' + esc(r.phone) + '</a>' : '<span class="muted">—</span>'; } }),
      col('whatsapp_no', 'WhatsApp'), col('email', 'Email'),
      { key: 'dob', label: 'DOB', render: function (r) { return '<span class="nowrap">' + (d(r.dob) || '—') + '</span>'; }, exportValue: function (r) { return d(r.dob); } },
      { key: 'doj', label: 'DOJ', render: function (r) { return '<span class="nowrap">' + (d(r.doj) || '—') + '</span>'; }, exportValue: function (r) { return d(r.doj); } },
      col('blood_group', 'Blood group'), col('spouse_name', 'Spouse name'), col('bank_account', 'Bank A/c no.'), col('ifsc', 'IFSC code'), col('bank_name', 'Bank name'),
      { key: 'aadhaar_last4', label: 'Aadhaar no.', sortable: false, render: function (r) { return r.aadhaar_last4 ? '<span class="nowrap">xxxx xxxx ' + esc(r.aadhaar_last4) + '</span>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.aadhaar_last4 ? 'xxxx xxxx ' + r.aadhaar_last4 : ''; } },
      col('pan', 'PAN no.'), col('payment_mode', 'Mode of payment'), col('employment_category', 'Employee category'), col('uan', 'UAN'),
      { key: 'salary_start', label: 'Salary start month', sortable: false, render: function (r) { if (!r.salary_start) return '<span class="muted">—</span>'; var m = new Date(r.salary_start + 'T00:00:00'); return m.toLocaleString('en-IN', { month: 'short', year: 'numeric' }); }, exportValue: function (r) { return r.salary_start ? String(r.salary_start).slice(0, 7) : ''; } },
      { key: 'relieving_date', label: 'Relieving date', sortable: false, render: function (r) { return '<span class="nowrap">' + (d(r.relieving_date) || '—') + '</span>'; }, exportValue: function (r) { return d(r.relieving_date); } },
      { key: 'signature_url', label: 'Sign', sortable: false, export: false, render: function (r) { return r.signature_url ? '<img class="sign-th" src="' + esc(root + r.signature_url) + '" alt="Signature of ' + esc(r.name) + '">' : '<span class="small muted">No sign</span>'; } },
      { key: 'act', label: 'Action', sortable: false, export: false, render: function (r) {
          var a = '<div class="ra"><a class="act" href="' + base + r.id + '/edit" title="Edit" aria-label="Edit ' + esc(r.name) + '">' + svg.edit + '</a>';
          if (+r.id !== me) a += off ? '<button type="button" class="act" data-on="1" data-id="' + r.id + '" data-name="' + esc(r.name) + '" title="Enable" aria-label="Enable ' + esc(r.name) + '" style="color:var(--c-green)">' + svg.on + '</button>'
            : '<button type="button" class="act" data-on="0" data-id="' + r.id + '" data-name="' + esc(r.name) + '" title="Disable" aria-label="Disable ' + esc(r.name) + '" style="color:var(--c-red)">' + svg.off + '</button>';
          return a + '</div>'; } }
    ] });
  $('#fDes').onchange = $('#fCat').onchange = function () { dt.reload(); };
  // Copy and Excel next to CSV / Print
  var bar = document.querySelector('#sfTable .ewt-dt-tools');
  if (bar) {
    var mk = function (label, fn) { var b = document.createElement('button'); b.type = 'button'; b.className = 'ewt-dt-tool'; b.textContent = label; b.onclick = fn; bar.insertBefore(b, bar.firstChild); };
    mk('Excel', function () { dt.exportCSV(); });
    mk('Copy', function () {
      var cols = dt._exportCols(), rows = dt._serverRows || [];
      var t = [cols.map(function (c) { return c.label; }).join('\t')].concat(rows.map(function (r) { return cols.map(function (c) { return String(dt._exportVal(r, c)).replace(/\s+/g, ' '); }).join('\t'); })).join('\n');
      (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { U.notify.success(rows.length + ' rows copied.'); }, function () { U.notify.error('Copy is blocked in this browser. Use Excel instead.'); });
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-on]'); if (!b) return;
    var on = b.dataset.on === '1', f = $('#postForm'); f.action = base + b.dataset.id + '/status'; f.elements.on.value = on ? 1 : 0;
    if (on) { U.confirm({ title: 'Enable ' + b.dataset.name + '?', text: 'They move back to All staff and their login works again.', confirmText: 'Enable' }).then(function (ok) { if (ok) f.submit(); }); return; }
    U.prompt({ title: 'Disable ' + b.dataset.name + '?', text: 'Reason (optional), e.g. Resigned, Long leave. Their login is switched off and they move to Disabled staff.', confirmText: 'Disable', value: '' })
      .then(function (v) { if (v === null || v === undefined || v === false) return; f.elements.note.value = v; f.submit(); });
  });
})();
</script>
<?= $this->endSection() ?>
