<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$isStu = $kind === 'students';
$req   = array_keys(array_filter($cols, static fn ($c) => ! empty($c[2])));
?>
<style>
[hidden]{display:none!important}
.bi-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}@media(max-width:900px){.bi-steps{grid-template-columns:minmax(0,1fr)}}
.bi-step{border:1px solid var(--line);border-radius:16px;background:var(--surface);padding:16px 18px;min-width:0;display:flex;flex-direction:column;gap:10px}
.bi-step h3{margin:0;font-size:15px;display:flex;gap:10px;align-items:center}.bi-step h3 b{display:inline-flex;width:26px;height:26px;border-radius:50%;align-items:center;justify-content:center;background:var(--school);color:#fff;font-size:13px;flex:0 0 auto}
.bi-step p{margin:0;font-size:13px;color:var(--muted);line-height:1.55}
.bi-opt{display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted)}.bi-opt select{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px;max-width:100%;min-width:0}
.bi-chk{display:flex;gap:8px;align-items:flex-start;font-size:13px;cursor:pointer}.bi-chk input{margin-top:3px;accent-color:var(--school)}
.bi-drop{border:2px dashed var(--line);border-radius:14px;padding:20px 14px;text-align:center;cursor:pointer;display:block}.bi-drop:hover,.bi-drop.over{border-color:var(--school);background:color-mix(in srgb,var(--school) 5%,transparent)}
.bi-drop b{display:block;margin-bottom:4px;font-size:14px}.bi-drop small{color:var(--muted)}.bi-file{font-size:13px;font-weight:700;word-break:break-all}
.bi-cols{font-size:12.5px;color:var(--muted);line-height:1.7}.bi-cols code{background:var(--surface-2);padding:1px 6px;border-radius:6px;color:var(--ink);white-space:nowrap}.bi-cols code.rq{box-shadow:inset 0 0 0 1px var(--school)}
details.bi-vals{border:1px solid var(--line);border-radius:14px;padding:10px 14px;background:var(--surface);margin-top:14px}details.bi-vals summary{cursor:pointer;font-weight:700;font-size:13.5px}
.bi-vgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px 18px;margin-top:10px}.bi-vgrid div{font-size:12.5px}.bi-vgrid b{display:block;margin-bottom:3px}.bi-vgrid span{color:var(--muted)}
.bi-sum{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.bi-pill{border:1.5px solid var(--line);background:var(--surface);border-radius:999px;padding:6px 13px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;color:var(--ink)}.bi-pill.on{border-color:var(--ink);background:var(--ink);color:var(--surface)}
.bi-pill i{font-style:normal;opacity:.75;font-weight:600;margin-left:4px}.bi-pill.ok{color:var(--c-green)}.bi-pill.bad{color:var(--c-red)}.bi-pill.ex{color:var(--c-amber)}.bi-pill.on.ok,.bi-pill.on.bad,.bi-pill.on.ex{color:var(--surface)}
.bi-prev{max-height:62vh;overflow:auto;border:1px solid var(--line);border-radius:14px;margin-top:12px}
.bi-prev table{width:100%;border-collapse:collapse;min-width:0!important;font-size:13px}.bi-prev th,.bi-prev td{padding:8px 10px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
.bi-prev th{position:sticky;top:0;background:var(--surface-2);font-size:11px;text-transform:uppercase;color:var(--muted);z-index:1;white-space:nowrap}
.bi-prev tr.bad td{background:color-mix(in srgb,var(--c-red) 6%,var(--surface))}.bi-prev tr.ex td{background:color-mix(in srgb,var(--c-amber) 7%,var(--surface))}
.bi-prev .er{color:var(--c-red);font-weight:600;margin:0;padding-left:16px}.bi-prev .er li{margin:1px 0}.bi-prev .nt{color:var(--muted);font-size:12.5px}.bi-prev .okk{color:var(--c-green);font-weight:700}
.bi-prev td.rn{color:var(--muted);font-variant-numeric:tabular-nums}.bi-prev .nm b{display:block}.bi-prev .nm small{color:var(--muted)}
.bi-prev tr.ex td,.bi-prev tr.bad td{}
@media(max-width:640px){.bi-prev{max-height:none;overflow:visible;border:0}.bi-prev table,.bi-prev tbody,.bi-prev tr,.bi-prev td{display:block}.bi-prev thead{display:none}
  .bi-prev tr{border:1px solid var(--line);border-radius:12px;padding:10px 12px;margin-bottom:8px;background:var(--surface)}.bi-prev tr.bad{background:color-mix(in srgb,var(--c-red) 6%,var(--surface))}.bi-prev tr.ex{background:color-mix(in srgb,var(--c-amber) 7%,var(--surface))}
  .bi-prev td{border:0;padding:2px 0;background:transparent!important}.bi-prev td.rn{font-size:11.5px}.bi-prev td.rn::before{content:'Row '}}
.bi-bar{height:12px;border-radius:999px;background:var(--surface-2);overflow:hidden;margin:10px 0 6px}.bi-bar span{display:block;height:100%;width:0;background:var(--school);transition:width .3s}
.bi-done{border:1px solid color-mix(in srgb,var(--c-green) 35%,transparent);background:color-mix(in srgb,var(--c-green) 7%,var(--surface));border-radius:16px;padding:16px 18px;display:grid;gap:10px}
.bi-done h3{margin:0;font-size:16px}.bi-warn{font-size:12.5px;color:var(--muted)}
.bi-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-top:14px}
</style>
<section class="page-head">
  <div><h1><?= $isStu ? 'Import students from Excel' : 'Import staff from Excel' ?></h1>
    <p><?= $isStu ? 'Add many students at once. Each row is admitted like Add student: a student login, and a parent login on the father’s or mother’s mobile. Rows with the same parent mobile become siblings under one parent login.'
      : 'Add many staff at once. Each row is added like Add staff. Staff sign in with their email; set their passwords in Login Mgmt → Staff Logins.' ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . ($isStu ? '/students' : '/staff'), 'attr') ?>"><?= $isStu ? 'View students' : 'All staff' ?></a></div>
</section>

<div class="bi-steps">
  <div class="bi-step"><h3><b>1</b>Get the template</h3>
    <p>Download the Excel template, or use your own sheet: columns are matched by their heading. Required: <?= esc(implode(', ', array_map(static fn ($k) => $cols[$k][0], $req))) ?>.</p>
    <button type="button" class="btn btn-ghost" id="tpl"><?= ic('down') ?>Download template</button></div>
  <div class="bi-step"><h3><b>2</b>Settings</h3>
    <?php if ($isStu): ?>
      <label class="bi-opt">Admit into session<select id="oSes"><?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>"<?= (int) $s['id'] === (int) ($session['id'] ?? 0) ? ' selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?></select></label>
      <label class="bi-opt">Rows with an admission no. but no Admission Type are<select id="oType"><option value="Old">Old students (already studying here)</option><option value="New">New admissions</option></select></label>
    <?php else: ?>
      <label class="bi-chk"><input type="checkbox" id="oDes" checked><span>Add new designations from the sheet<br><small class="muted">Otherwise rows with a designation that is not in the list are shown as problems.</small></span></label>
    <?php endif ?>
    <label class="bi-chk"><input type="checkbox" id="oSkip" checked disabled><span><?= $isStu ? 'Students already in the school are skipped' : 'Staff already added are skipped' ?><br><small class="muted"><?= $isStu ? 'Same name, date of birth and parent mobile, or the same admission no.' : 'Same mobile number' ?></small></span></label></div>
  <div class="bi-step"><h3><b>3</b>Choose the file</h3>
    <label class="bi-drop" id="drop"><input type="file" id="file" accept=".xlsx,.xls,.csv,.ods" hidden><b>Choose an Excel file or drop it here</b><small>.xlsx, .xls, .csv or .ods · up to 3,000 rows</small></label>
    <div class="bi-file" id="fname"></div></div>
</div>
<details class="bi-vals"><summary>Columns and allowed values</summary>
  <div class="bi-cols" style="margin-top:10px">Columns (<span style="box-shadow:inset 0 0 0 1px var(--school);padding:0 5px;border-radius:5px">outlined</span> = required): <?php foreach ($cols as $c): ?><code class="<?= ! empty($c[2]) ? 'rq' : '' ?>"><?= esc($c[0]) ?></code> <?php endforeach ?></div>
  <div class="bi-vgrid"><?php foreach ($lists as $l => $vals): ?><div><b><?= esc($l) ?></b><span><?= esc(implode(', ', array_slice($vals, 0, 60))) ?><?= count($vals) > 60 ? ' …' : '' ?></span></div><?php endforeach ?>
    <div><b>Dates</b><span>26-01-2015, 26/01/2015, 2015-01-26 or Excel date cells</span></div>
    <?php if ($isStu): ?><div><b>Class</b><span>“1”, “Class 1”, “I” or “1st” all work; put the section in its own column, or “1-A” in the Class column</span></div>
      <div><b>Parents</b><span>Father or mother mobile is required (it is the parent login). Aadhaar is optional here.</span></div><?php endif ?></div>
</details>

<section class="card" id="res" style="margin-top:16px" hidden>
  <div class="bi-actions" style="margin-top:0"><div class="bi-sum" id="sum"></div><button type="button" class="btn btn-ghost" id="dlBad" hidden><?= ic('down') ?>Download problem rows</button></div>
  <div class="bi-prev"><table><thead><tr id="hd"></tr></thead><tbody id="rows"></tbody></table></div>
  <div class="bi-actions"><span class="muted small" id="hint"></span><button type="button" class="btn btn-brand" id="go" disabled>Import</button></div>
</section>
<section class="card" id="prog" style="margin-top:16px" hidden><b id="pText">Importing…</b><div class="bi-bar"><span id="pBar"></span></div><small class="muted">Keep this page open until it finishes.</small></section>
<section id="fin" style="margin-top:16px" hidden><div class="bi-done"><h3 id="fText"></h3><div id="fFail"></div>
  <?php if ($isStu): ?><div><button type="button" class="btn btn-brand" id="dlLogins"><?= ic('down') ?>Download logins and passwords</button>
    <div class="bi-warn" style="margin-top:6px">The passwords are shown only now. Keep the file safe and hand each family their slip; you can reset passwords any time in Login Mgmt.</div></div><?php endif ?>
  <div><a class="btn btn-ghost" href="<?= esc($base . ($isStu ? '/students' : '/staff'), 'attr') ?>"><?= $isStu ? 'View students' : 'All staff' ?></a> <button type="button" class="btn btn-ghost" id="again">Import another file</button></div></div></section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('vendor/sheetjs/xlsx.full.min.js') ?>"></script>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var KIND = <?= json_encode($kind) ?>, STU = KIND === 'students', URL = <?= json_encode($base . '/import/' . $kind) ?>;
  var COLS = <?= json_encode($cols) ?>, DATES = <?= json_encode(\App\Controllers\School\BulkImport::DATE_COLS) ?>, LISTS = <?= json_encode($lists) ?>, CHUNK = STU ? 25 : 50;
  var parsed = [], aoaHead = [], result = null, logins = [], filter = 'all';
  var norm = function (s) { return String(s == null ? '' : s).toLowerCase().replace(/['’`]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); };
  function isoOf(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function dmy(iso) { return /^\d{4}-\d{2}-\d{2}$/.test(iso || '') ? iso.slice(8) + '-' + iso.slice(5, 7) + '-' + iso.slice(0, 4) : (iso || ''); }

  /* ---------- template ---------- */
  $('#tpl').onclick = function () {
    var keys = Object.keys(COLS), head = keys.map(function (k) { return COLS[k][0] + (COLS[k][2] ? ' *' : ''); });
    var cls = (LISTS.Class || ['1 A'])[0] || '1 A', ci = cls.lastIndexOf(' '), c1 = ci > 0 ? cls.slice(0, ci) : cls, s1 = ci > 0 ? cls.slice(ci + 1) : '';
    var ex = STU ? [
      { name: 'Aarav Sharma', gender: 'Male', dob: '14-03-2018', 'class': c1, section: s1, admission_type: 'New', father_name: 'Rakesh Sharma', father_phone: '9876543210', mother_name: 'Neha Sharma', mother_phone: '9876543211', religion: 'Hindu', category: 'General', address: '12 MG Road', transport: 'No' },
      { name: 'Diya Sharma', gender: 'Female', dob: '02-11-2016', 'class': c1, section: s1, admission_type: 'New', father_name: 'Rakesh Sharma', father_phone: '9876543210', mother_name: 'Neha Sharma', religion: 'Hindu', category: 'General', address: '12 MG Road', transport: 'Yes' }]
      : [{ name: 'Priya Nair', gender: 'Female', phone: '9812345670', email: 'priya.nair@school.edu.in', designation: 'Teacher', staff_category: 'Teaching', department: 'Science', qualification: 'M.Sc, B.Ed', doj: '01-06-2021' },
         { name: 'Ramesh Yadav', gender: 'Male', phone: '9812345671', designation: 'Driver', staff_category: 'Non-Teaching', doj: '15-04-2019' }];
    var ws = XLSX.utils.aoa_to_sheet([head].concat(ex.map(function (r) { return keys.map(function (k) { return r[k] || ''; }); })));
    ws['!cols'] = keys.map(function (k) { return { wch: Math.max(12, COLS[k][0].length + 3) }; });
    var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, STU ? 'Students' : 'Staff');
    var lk = Object.keys(LISTS), max = Math.max.apply(null, lk.map(function (k) { return LISTS[k].length; }));
    var vals = [lk]; for (var i = 0; i < max; i++) vals.push(lk.map(function (k) { return LISTS[k][i] || ''; }));
    var ws2 = XLSX.utils.aoa_to_sheet(vals); ws2['!cols'] = lk.map(function () { return { wch: 20 }; }); XLSX.utils.book_append_sheet(wb, ws2, 'Allowed values');
    XLSX.writeFile(wb, STU ? 'students-import-template.xlsx' : 'staff-import-template.xlsx');
  };

  /* ---------- read the sheet ---------- */
  function cell(v, isDate) {
    if (v instanceof Date && !isNaN(v)) return isoOf(new Date(v.getTime() + 432e5));   // SheetJS dates carry a little time noise
    if (isDate && typeof v === 'number' && v > 1000 && v < 80000) { var p = XLSX.SSF.parse_date_code(v); return p ? p.y + '-' + ('0' + p.m).slice(-2) + '-' + ('0' + p.d).slice(-2) : String(v); }
    return String(v == null ? '' : v).trim();
  }
  function mapHeader(row) {
    var m = {}, used = {}, keys = Object.keys(COLS);
    row.forEach(function (c, i) { var n = norm(String(c).replace(/\*/g, '')); if (!n) return;
      var k = keys.filter(function (k) { return !used[k] && norm(COLS[k][0]) === n; })[0] || keys.filter(function (k) { return !used[k] && COLS[k][1].indexOf(n) >= 0; })[0];
      if (k) { m[k] = i; used[k] = 1; } });
    return m;
  }
  function readFile(file) {
    if (!file) return; if (file.size > 8e6) { U.notify.error('The file is larger than 8 MB.'); return; }
    $('#fname').textContent = file.name;
    var r = new FileReader();
    r.onload = function () {
      var wb; try { wb = XLSX.read(new Uint8Array(r.result), { type: 'array', cellDates: true }); } catch (e) { U.notify.error('This file can’t be read. Save it as .xlsx or .csv and try again.'); return; }
      var aoa = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, raw: true, defval: '' }), hi = -1, map = null;
      for (var i = 0; i < Math.min(aoa.length, 20) && hi < 0; i++) { var m = mapHeader(aoa[i]); if (m.name != null && Object.keys(m).length >= 3) { hi = i; map = m; } }
      if (hi < 0) { U.notify.error('No header row found. The first sheet needs a heading row with at least ' + (STU ? 'Student Name, Gender, Date of Birth and Class' : 'Name, Gender, Mobile and Designation') + '. Download the template to see the layout.', { duration: 9000 }); return; }
      var missing = Object.keys(COLS).filter(function (k) { return COLS[k][2] && map[k] == null; });
      if (missing.length) { U.notify.error('These required columns are missing: ' + missing.map(function (k) { return COLS[k][0]; }).join(', ') + '.', { duration: 9000 }); return; }
      aoaHead = aoa[hi];
      parsed = aoa.slice(hi + 1).map(function (row, j) { return { row: row, n: hi + 2 + j }; }).filter(function (x) { return x.row.some(function (c) { return String(c).trim() !== ''; }); })
        .map(function (x) { var o = { _row: x.n, _raw: x.row }; Object.keys(map).forEach(function (k) { o[k] = cell(x.row[map[k]], DATES.indexOf(k) >= 0); }); return o; });
      if (!parsed.length) { U.notify.error('The sheet has no rows under the header.'); return; }
      if (parsed.length > 3000) { U.notify.error('Up to 3,000 rows at a time. This sheet has ' + parsed.length + '. Split it into smaller files.'); return; }
      var ignored = aoaHead.filter(function (c, i) { return String(c).trim() && Object.keys(map).every(function (k) { return map[k] !== i; }); });
      if (ignored.length) U.notify.info('Columns not used: ' + ignored.slice(0, 8).join(', ') + (ignored.length > 8 ? '…' : ''), { duration: 7000 });
      check();
    };
    r.readAsArrayBuffer(file);
  }
  function opts() { return STU ? { session_id: $('#oSes').value, default_type: $('#oType').value } : { add_designations: $('#oDes').checked ? 1 : 0 }; }
  function payload(rows) { return Object.assign({ rows: JSON.stringify(rows.map(function (r) { var o = Object.assign({}, r); delete o._raw; return o; })) }, opts()); }

  /* ---------- check ---------- */
  function check() {
    $('#go').disabled = true; $('#fin').hidden = true; $('#res').hidden = false; $('#rows').innerHTML = '<tr><td colspan="6" class="muted">Checking ' + parsed.length + ' rows…</td></tr>';
    ewtPost(URL + '/check', payload(parsed)).then(function (j) { if (j.error) { U.notify.error(j.error); return; } result = j; filter = j.bad ? 'bad' : 'all'; show(); })
      .catch(function () { U.notify.error('Could not check the file. Try again.'); });
  }
  if (STU) { $('#oSes').onchange = $('#oType').onchange = function () { if (parsed.length) check(); }; } else $('#oDes').onchange = function () { if (parsed.length) check(); };
  function show() {
    var j = result, pill = function (f, cls, label, n) { return '<button type="button" class="bi-pill ' + cls + (filter === f ? ' on' : '') + '" data-f="' + f + '">' + label + '<i>' + n + '</i></button>'; };
    $('#sum').innerHTML = pill('all', '', 'All rows', j.rows.length) + pill('ok', 'ok', 'Ready', j.ready) + (j.exists ? pill('ex', 'ex', 'Already there', j.exists) : '') + (j.bad ? pill('bad', 'bad', 'Problems', j.bad) : '');
    $('#hd').innerHTML = STU ? '<th>Row</th><th>Student</th><th>Class</th><th>Parent login</th><th>Adm. no.</th><th>Check</th>' : '<th>Row</th><th>Staff</th><th>Designation</th><th>Mobile</th><th>Staff ID</th><th>Check</th>';
    var list = j.rows.filter(function (r) { return filter === 'all' || (filter === 'bad' && r.errors.length) || (filter === 'ex' && r.exists) || (filter === 'ok' && !r.errors.length && !r.exists); });
    $('#rows').innerHTML = list.slice(0, 1500).map(function (r) { var s = r.show, st = r.errors.length ? '<ul class="er">' + r.errors.map(function (e) { return '<li>' + esc(e) + '</li>'; }).join('') + '</ul>' : (r.exists ? '<span class="nt" style="color:var(--c-amber);font-weight:700">' + esc(r.note) + '</span>' : '<span class="okk">Ready</span><div class="nt">' + esc(r.note || '') + '</div>');
      return '<tr class="' + (r.errors.length ? 'bad' : r.exists ? 'ex' : '') + '"><td class="rn">' + r.row + '</td>' + (STU
        ? '<td class="nm"><b>' + esc(s.name || '—') + '</b><small>' + esc(s.type || '') + '</small></td><td>' + esc(s['class'] || '—') + '</td><td>' + esc(s.parent || '—') + (s.mobile ? '<div class="nt">' + esc(s.mobile) + '</div>' : '') + '</td><td>' + esc(s.adm) + '</td>'
        : '<td class="nm"><b>' + esc(s.name || '—') + '</b></td><td>' + esc(s.designation || '—') + '<div class="nt">' + esc(s.type || '') + '</div></td><td>' + esc(s.mobile || '—') + '</td><td>' + esc(s.code) + '</td>') + '<td>' + st + '</td></tr>'; }).join('')
      + (list.length > 1500 ? '<tr><td colspan="6" class="muted">Showing the first 1,500 of ' + list.length + ' rows.</td></tr>' : '') + (!list.length ? '<tr><td colspan="6" class="muted">No rows here.</td></tr>' : '');
    $('#dlBad').hidden = !j.bad;
    var go = $('#go'); go.disabled = !!j.bad || !j.ready;
    go.textContent = j.bad ? 'Fix ' + j.bad + ' row' + (j.bad === 1 ? '' : 's') + ' first' : j.ready ? 'Import ' + j.ready + (STU ? ' student' : ' staff') + (STU && j.ready !== 1 ? 's' : '') : 'Nothing new to import';
    $('#hint').textContent = j.bad ? 'Fix the problem rows in Excel (or delete them) and choose the file again. “Download problem rows” gives you just those rows with the reason.' : j.exists ? j.exists + ' row' + (j.exists === 1 ? ' is' : 's are') + ' already in the school and will be skipped.' : '';
  }
  $('#sum').addEventListener('click', function (e) { var b = e.target.closest('[data-f]'); if (b) { filter = b.dataset.f; show(); } });
  $('#dlBad').onclick = function () {
    var bad = {}; result.rows.forEach(function (r) { if (r.errors.length) bad[r.row] = r.errors.join('; '); });
    var out = [aoaHead.concat(['Problem'])].concat(parsed.filter(function (p) { return bad[p._row]; }).map(function (p) { var row = p._raw.slice(); while (row.length < aoaHead.length) row.push(''); return row.map(function (v) { return v instanceof Date ? dmy(isoOf(new Date(v.getTime() + 432e5))) : v; }).concat([bad[p._row]]); }));
    var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(out), 'Fix these'); XLSX.writeFile(wb, KIND + '-rows-to-fix.xlsx');
  };

  /* ---------- import in batches ---------- */
  $('#go').onclick = function () {
    var todo = parsed.filter(function (p) { return result.rows.some(function (r) { return r.row === p._row && !r.errors.length && !r.exists; }); });
    if (!todo.length) return;
    U.confirm({ title: 'Import ' + todo.length + (STU ? ' student' + (todo.length === 1 ? '' : 's') : ' staff') + '?', text: STU ? 'Each student is admitted with a student login, and new parents get a parent login. You can download the logins at the end.' : 'Each row is added to staff. Set their passwords later in Login Mgmt → Staff Logins.', confirmText: 'Import' })
      .then(function (y) { if (!y) return; run(todo); });
  };
  function run(todo) {
    $('#res').hidden = true; $('#prog').hidden = false; logins = [];
    var i = 0, done = 0, skipped = 0, failed = [];
    (function next() {
      if (i >= todo.length) return finish(done, skipped, failed);
      var part = todo.slice(i, i + CHUNK);
      $('#pText').textContent = 'Importing ' + Math.min(i + part.length, todo.length) + ' of ' + todo.length + '…';
      ewtPost(URL + '/run', payload(part)).then(function (j) {
        if (j.error) { failed.push({ row: part[0]._row, error: j.error }); } else { done += j.done; skipped += j.skipped; failed = failed.concat(j.failed || []); logins = logins.concat(j.logins || []); }
        i += part.length; $('#pBar').style.width = (i * 100 / todo.length) + '%'; next();
      }).catch(function () { part.forEach(function (p) { failed.push({ row: p._row, error: 'Network error: not saved' }); }); i += part.length; next(); });
    })();
  }
  function finish(done, skipped, failed) {
    $('#prog').hidden = true; $('#fin').hidden = false;
    $('#fText').textContent = done + (STU ? ' student' + (done === 1 ? '' : 's') + ' admitted' : ' staff added') + (skipped ? ', ' + skipped + ' skipped (already there)' : '') + (failed.length ? ', ' + failed.length + ' not saved' : '') + '.';
    $('#fFail').innerHTML = failed.length ? '<div style="color:var(--c-red);font-size:13px"><b>Not saved:</b><ul style="margin:6px 0 0;padding-left:18px">' + failed.slice(0, 50).map(function (f) { return '<li>Row ' + f.row + ': ' + esc(f.error) + '</li>'; }).join('') + '</ul></div>' : '';
    if ($('#dlLogins')) $('#dlLogins').parentNode.hidden = !logins.length;
    if (done) U.notify.success($('#fText').textContent, { duration: 8000 });
  }
  if ($('#dlLogins')) $('#dlLogins').onclick = function () {
    var rows = [['Row', 'Student', 'Class', 'Admission no.', 'Student login', 'Student password', 'Parent', 'Parent login', 'Parent password']].concat(logins.map(function (l) {
      return [l.row, l.name, l['class'], l.admission_no, l.student_login, l.student_password, l.parent, l.parent_login, l.parent_password || '(existing login)']; }));
    var ws = XLSX.utils.aoa_to_sheet(rows); ws['!cols'] = [6, 24, 8, 16, 16, 16, 22, 14, 16].map(function (w) { return { wch: w }; });
    var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Logins'); XLSX.writeFile(wb, 'new-student-logins.xlsx');
  };
  $('#again').onclick = function () { parsed = []; result = null; $('#file').value = ''; $('#fname').textContent = ''; $('#fin').hidden = true; $('#res').hidden = true; window.scrollTo({ top: 0, behavior: 'smooth' }); };

  $('#file').onchange = function () { readFile(this.files[0]); this.value = ''; };
  var drop = $('#drop');
  ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { if (e.dataTransfer.files[0]) readFile(e.dataTransfer.files[0]); });
  window.addEventListener('beforeunload', function (e) { if (!$('#prog').hidden) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
<?= $this->endSection() ?>
