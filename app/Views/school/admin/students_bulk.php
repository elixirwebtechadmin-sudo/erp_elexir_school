<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.bk-tools{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.bk-wrap{overflow:auto;max-height:calc(100vh - 290px);min-height:260px;border:1px solid var(--line);border-radius:14px;background:var(--surface)}
table.bkgrid{border-collapse:separate;border-spacing:0;font-size:13px;min-width:100%}
table.bkgrid th,table.bkgrid td{border-right:1px solid var(--line);border-bottom:1px solid var(--line);padding:0;white-space:nowrap;background:var(--surface)}
table.bkgrid thead th{position:sticky;top:0;z-index:3;background:var(--surface-2);font-size:11.5px;font-weight:700;color:var(--ink-2);text-align:left;padding:8px 8px}
table.bkgrid thead th .fill{border:0;background:none;color:var(--c-blue);font:inherit;font-size:11px;cursor:pointer;padding:0 0 0 6px}
table.bkgrid .rn{position:sticky;left:0;z-index:2;background:var(--surface-2);color:var(--muted);text-align:center;width:40px;font-size:11.5px;padding:0 6px}
table.bkgrid td[data-sticky],table.bkgrid .nm{position:sticky;left:40px;z-index:2;box-shadow:2px 0 0 var(--line)}
table.bkgrid thead .rn,table.bkgrid thead .nm{z-index:4}
table.bkgrid input,table.bkgrid select{width:100%;border:0;background:transparent;font:inherit;color:var(--ink);padding:8px;min-height:36px;outline:none;border-radius:0}
table.bkgrid td:focus-within{box-shadow:inset 0 0 0 2px var(--c-blue);background:color-mix(in srgb,var(--c-blue) 6%,var(--surface))}
table.bkgrid td.chg{background:color-mix(in srgb,var(--gold) 22%,var(--surface))}
table.bkgrid td.bad{background:color-mix(in srgb,var(--c-red) 14%,var(--surface));box-shadow:inset 0 0 0 1.5px var(--c-red)}
table.bkgrid tr.off td:not(.rn){opacity:.6}
.bk-bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px}
.bk-bar .count{flex:1;font-size:13.5px}
.hint-row{display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:var(--muted)}
.hint-row kbd{font:inherit;font-weight:700;border:1px solid var(--line);border-bottom-width:2px;border-radius:6px;padding:0 5px;background:var(--surface)}
.legend i{display:inline-block;width:12px;height:12px;border-radius:3px;vertical-align:-2px;margin-right:4px}
</style>
<section class="page-head">
  <?php if ($view === 'caste'): ?>
  <div><h1>Caste / Category</h1><p>Update religion, category, caste and sub-caste for a whole class at once. Type, pick, or paste from Excel; only changed cells are saved.</p></div>
  <?php else: ?>
  <div><h1>Bulk update students</h1><p>Edit a whole class like a spreadsheet: section, roll, house, Aadhaar, parents and more. Type or paste from Excel or Google Sheets, then save all changes at once. Only changed cells are saved.</p></div>
  <?php endif ?>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/students', 'attr') ?>">View students</a></div>
</section>
<?php if (! $session || ! $running): ?>
  <div class="card empty">No classes are running in the current session.</div>
<?php else: ?>
<section class="card blue">
  <div class="bk-tools">
    <div class="field" style="min-width:170px"><label for="bCls">Class</label><select id="bCls"><option value="">Select class</option><?php foreach ($running as $cid => $c): ?><option value="<?= $cid ?>" data-secs='<?= esc(json_encode(array_map(static fn ($s) => ['id' => $s['section_id'], 'name' => $s['section']], $c['sections'])), 'attr') ?>'>Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:150px"><label for="bSec">Section</label><select id="bSec" disabled><option value="">All sections</option></select></div>
    <div class="field" style="min-width:200px;flex:1"><label for="bFind">Find in grid</label><input id="bFind" type="search" placeholder="Name or admission no." disabled></div>
    <div style="display:flex;gap:8px;margin-left:auto">
      <button type="button" class="btn btn-ghost btn-sm" id="bCsv" disabled><?= ic('form', 'width:14px;height:14px') ?>Download for Excel</button>
    </div>
  </div>
  <div class="hint-row" style="margin:12px 0">
    <span><kbd>Enter</kbd> / <kbd>↓</kbd> next row · <kbd>↑</kbd> previous · <kbd>Tab</kbd> next column</span>
    <span>Paste a block copied from Excel into any cell to fill many cells at once</span>
    <span>“Fill” in a heading sets the whole column</span>
    <span class="legend"><i style="background:color-mix(in srgb,var(--gold) 40%,#fff)"></i>changed <i style="background:color-mix(in srgb,var(--c-red) 30%,#fff);margin-left:8px"></i>needs fixing</span>
  </div>
  <div class="bk-wrap" id="bWrap"><div class="empty" id="bEmpty">Choose a class to load its students.</div><table class="bkgrid" id="bGrid" hidden><thead></thead><tbody></tbody></table></div>
  <div class="bk-bar">
    <span class="count" id="bCount">No changes</span>
    <button type="button" class="btn btn-ghost btn-sm" id="bUndo" disabled>Undo all changes</button>
    <button type="button" class="btn btn-brand" id="bSave" disabled><?= ic('check') ?>Save changes</button>
  </div>
</section>
<?php endif ?>
<datalist id="dlCaste"></datalist><datalist id="dlSubCaste"></datalist>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.getElementById(s); };
  if (!$('bCls')) return;
  var COLS = <?= json_encode($columns, JSON_UNESCAPED_UNICODE) ?>, KEYS = Object.keys(COLS);
  window.CASTES = <?= json_encode(array_column($lists['castes'], 'name'), JSON_UNESCAPED_UNICODE) ?>; window.SUBCASTES = <?= json_encode(array_values(array_unique(array_column($lists['subs'], 'name'))), JSON_UNESCAPED_UNICODE) ?>;
  var dataUrl = <?= json_encode($base . '/students/bulk/data') ?>, saveUrl = <?= json_encode($base . '/students/bulk') ?>;
  var tokName = <?= json_encode(csrf_token()) ?>, tok = <?= json_encode(csrf_hash()) ?>;
  var rows = [], orig = {}, dirty = {};   // dirty[id][key] = value
  var grid = $('bGrid'), thead = grid.tHead, tbody = grid.tBodies[0];
  var esc = U.escape;

  var SECTIONS = [];   // sections of the loaded class
  function optsFor(k) {   // [[value, label]]
    var c = COLS[k];
    if (c[1] === 'section') return SECTIONS.map(function (s) { return [String(s.id), s.name]; });
    if (c[1] === 'house') return [['', '—']].concat(Object.keys(c[2] || {}).map(function (id) { return [id, c[2][id]]; }));
    return [['', '']].concat(c[2].map(function (o) { return [o, o]; }));
  }
  function cellHtml(r, k) {
    var c = COLS[k], v = r[k] == null ? '' : String(r[k]), a = ' data-id="' + r.id + '" data-k="' + k + '" aria-label="' + esc(c[0]) + ' of ' + esc(r.name) + '"';
    if (c[1] === 'ro') return '<span style="display:block;padding:8px;color:var(--ink-2)">' + esc(v || '—') + '</span>';
    if (c[1] === 'select' || c[1] === 'section' || c[1] === 'house') {
      return '<select' + a + '>' + optsFor(k).map(function (o) { return '<option value="' + esc(o[0]) + '"' + (o[0] === v ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>';
    }
    if (c[1] === 'aadhaar') return '<input type="text" inputmode="numeric"' + a + ' value="" maxlength="14" placeholder="' + (r.aadhaar_last4 ? 'xxxx xxxx ' + esc(r.aadhaar_last4) : 'Type 12 digits') + '">';
    var t = c[1] === 'date' ? 'date' : (c[1] === 'roll' ? 'number' : (c[1] === 'phone' ? 'tel' : 'text'));
    var extra = k === 'caste' ? ' list="dlCaste"' : (k === 'sub_caste' ? ' list="dlSubCaste"' : '');
    return '<input type="' + t + '"' + a + extra + ' value="' + esc(v) + '"' + (c[1] === 'roll' ? ' min="1" max="999"' : (typeof c[2] === 'number' ? ' maxlength="' + c[2] + '"' : '')) + '>';
  }
  function render() {
    thead.innerHTML = '<tr><th class="rn">#</th>' + (COLS.section_id ? '' : '<th>Sec</th>') + KEYS.map(function (k) {
      var c = COLS[k]; return '<th class="' + (k === 'name' ? 'nm' : '') + '" style="min-width:' + c[3] + 'px">' + esc(c[0]) + (['roll_no', 'admission_no', 'name', 'dob', 'aadhaar_no'].indexOf(k) < 0 && c[1] !== 'ro' ? '<button type="button" class="fill" data-fill="' + k + '" title="Set every row">Fill</button>' : '') + '</th>';
    }).join('') + '</tr>';
    tbody.innerHTML = rows.map(function (r, i) {
      return '<tr data-row="' + r.id + '" class="' + (r.status !== 'Active' ? 'off' : '') + '"><td class="rn">' + (i + 1) + '</td>' + (COLS.section_id ? '' : '<td style="padding:0 8px;color:var(--muted)">' + esc(r.section) + '</td>') +
        KEYS.map(function (k) { return '<td class="' + (k === 'name' ? 'nm' : '') + '">' + cellHtml(r, k) + '</td>'; }).join('') + '</tr>';
    }).join('');
    grid.hidden = !rows.length; $('bEmpty').hidden = !!rows.length;
    $('bEmpty').textContent = rows.length ? '' : 'No students in this class yet.';
    ['bFind', 'bCsv'].forEach(function (id) { $(id).disabled = !rows.length; });
    count();
  }
  function count() {
    var n = Object.keys(dirty).length, cells = 0; Object.keys(dirty).forEach(function (id) { cells += Object.keys(dirty[id]).length; });
    $('bCount').innerHTML = n ? '<b>' + cells + ' cell' + (cells === 1 ? '' : 's') + '</b> changed in <b>' + n + ' student' + (n === 1 ? '' : 's') + '</b>' : 'No changes';
    $('bSave').disabled = !n; $('bUndo').disabled = !n;
  }
  function setVal(el, v) {
    var id = el.dataset.id, k = el.dataset.k, c = COLS[k];
    if (el.tagName === 'SELECT') {   // match pasted text to an option (its name or value), any case
      var want = String(v).trim().toLowerCase(), opts = optsFor(k);
      var m = opts.filter(function (o) { return o[1].toLowerCase() === want || o[0].toLowerCase() === want; })[0];
      el.value = m ? m[0] : (want === '' ? '' : el.value);
      if (!m && want !== '') { el.parentNode.classList.add('bad'); el.parentNode.title = c[0] + ': choose one of ' + opts.map(function (o) { return o[1]; }).filter(Boolean).join(', '); return; }
    } else if (c[1] === 'date') {
      var s = String(v).trim(), d = s.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/);
      el.value = d ? d[3] + '-' + ('0' + d[2]).slice(-2) + '-' + ('0' + d[1]).slice(-2) : s;
    } else { el.value = String(v).trim(); }
    mark(el);
  }
  function mark(el) {
    var id = el.dataset.id, k = el.dataset.k, td = el.parentNode, o = COLS[k][1] === 'aadhaar' || orig[id][k] == null ? '' : String(orig[id][k]);
    td.classList.remove('bad'); td.removeAttribute('title');
    if (el.value !== o) { dirty[id] = dirty[id] || {}; dirty[id][k] = el.value; td.classList.add('chg'); }
    else { if (dirty[id]) { delete dirty[id][k]; if (!Object.keys(dirty[id]).length) delete dirty[id]; } td.classList.remove('chg'); }
    count();
  }
  function load() {
    var cls = $('bCls').value;
    if (!cls) { rows = []; render(); return; }
    $('bEmpty').hidden = false; $('bEmpty').textContent = 'Loading…'; grid.hidden = true;
    fetch(dataUrl + '?class=' + cls + '&section=' + $('bSec').value, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        rows = j.rows || []; SECTIONS = j.sections || []; orig = {}; dirty = {};
        rows.forEach(function (r) { orig[r.id] = Object.assign({}, r); });
        var cs = {}, ss = {}; rows.forEach(function (r) { if (r.caste) cs[r.caste] = 1; if (r.sub_caste) ss[r.sub_caste] = 1; });
        cs = Object.keys(cs).concat(window.CASTES).filter(function (v, i, a) { return a.indexOf(v) === i; }); ss = Object.keys(ss).concat(window.SUBCASTES).filter(function (v, i, a) { return a.indexOf(v) === i; });
        $('dlCaste').innerHTML = cs.map(function (c) { return '<option value="' + esc(c) + '">'; }).join('');
        $('dlSubCaste').innerHTML = ss.map(function (c) { return '<option value="' + esc(c) + '">'; }).join('');
        render();
      })
      .catch(function () { U.notify.error('Could not load the class. Check your connection.'); });
  }
  function guard(next) {
    if (!Object.keys(dirty).length) return next();
    U.confirm({ title: 'Discard unsaved changes?', text: 'Changes in this class are not saved yet.', danger: true, confirmText: 'Discard' }).then(function (ok) { if (ok) next(); });
  }
  var lastCls = '', lastSec = '';
  $('bCls').onchange = function () {
    var sel = $('bCls'); guard(function () {
      lastCls = sel.value; var o = sel.selectedOptions[0], secs = o && o.dataset.secs ? JSON.parse(o.dataset.secs) : [];
      $('bSec').innerHTML = '<option value="">All sections</option>' + secs.map(function (s) { return '<option value="' + s.id + '">Section ' + esc(s.name) + '</option>'; }).join('');
      $('bSec').disabled = !sel.value; lastSec = ''; load();
    }); if (Object.keys(dirty).length) sel.value = lastCls;
  };
  $('bSec').onchange = function () { var s = $('bSec'), v = s.value; s.value = lastSec; guard(function () { s.value = v; lastSec = v; load(); }); };

  tbody.addEventListener('input', function (e) { if (e.target.dataset.k) mark(e.target); });
  tbody.addEventListener('change', function (e) { if (e.target.dataset.k) mark(e.target); });
  // keyboard: Enter / arrows move between rows
  tbody.addEventListener('keydown', function (e) {
    var el = e.target; if (!el.dataset.k) return;
    var dir = (e.key === 'Enter' || (e.key === 'ArrowDown' && el.tagName !== 'SELECT')) ? 1 : ((e.key === 'ArrowUp' && el.tagName !== 'SELECT') ? -1 : 0);
    if (!dir || (el.type === 'number' && e.key !== 'Enter')) return;
    e.preventDefault();
    var tr = el.closest('tr'), next = dir > 0 ? tr.nextElementSibling : tr.previousElementSibling;
    if (next) { var t = next.querySelector('[data-k="' + el.dataset.k + '"]'); t.focus(); if (t.select) t.select(); }
  });
  // paste a block from Excel: rows by line, columns by tab
  tbody.addEventListener('paste', function (e) {
    var el = e.target; if (!el.dataset.k) return;
    var text = (e.clipboardData || window.clipboardData).getData('text');
    if (!/[\t\n]/.test(text.replace(/\n$/, ''))) return;   // a single value: normal paste
    e.preventDefault();
    var lines = text.replace(/\r/g, '').replace(/\n$/, '').split('\n'), startK = KEYS.indexOf(el.dataset.k), tr = el.closest('tr'), cells = 0;
    lines.forEach(function (line) {
      if (!tr) return;
      line.split('\t').forEach(function (v, j) { var k = KEYS[startK + j]; if (!k) return; var t = tr.querySelector('[data-k="' + k + '"]'); if (t) { setVal(t, v); cells++; } });
      tr = tr.nextElementSibling;
    });
    U.notify.info(cells + ' cells pasted. Check the highlighted cells, then save.');
  });
  // fill a whole column
  thead.addEventListener('click', function (e) {
    var b = e.target.closest('[data-fill]'); if (!b) return;
    var k = b.dataset.fill, c = COLS[k];
    var sel = ['select', 'section', 'house'].indexOf(c[1]) > -1, names = sel ? optsFor(k).map(function (o) { return o[1]; }).filter(Boolean) : [];
    U.prompt({ title: 'Fill “' + c[0] + '” for every row', text: sel ? 'Type one of: ' + names.join(', ') : 'Leave empty to clear the column.', confirmText: 'Fill column',
      validate: function (v) { if (sel && v.trim() !== '' && !names.some(function (o) { return o.toLowerCase() === v.trim().toLowerCase(); })) return 'Use one of: ' + names.join(', '); return ''; } })
      .then(function (v) { if (v === null || v === undefined || v === false) return; tbody.querySelectorAll('tr:not([hidden]) [data-k="' + k + '"]').forEach(function (t) { setVal(t, v); }); });
  });
  $('bFind').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    tbody.querySelectorAll('tr').forEach(function (tr) {
      var id = tr.dataset.row, r = orig[id]; tr.hidden = q && (String(r.name) + ' ' + String(r.admission_no)).toLowerCase().indexOf(q) < 0;
    });
  });
  $('bUndo').onclick = function () { U.confirm({ title: 'Undo all changes?', text: 'The grid goes back to what is saved.', confirmText: 'Undo' }).then(function (ok) { if (ok) { dirty = {}; render(); } }); };
  $('bSave').onclick = function () {
    var btn = this; btn.disabled = true;
    tbody.querySelectorAll('td.bad').forEach(function (td) { td.classList.remove('bad'); td.removeAttribute('title'); });
    fetch(saveUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': tok }, body: JSON.stringify({ changes: dirty, view: <?= json_encode($view) ?> }) })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.csrf) tok = j.csrf;
        if (j.error) {
          U.notify.error(j.error, { duration: 8000 });
          Object.keys(j.errors || {}).forEach(function (id) {
            Object.keys(j.errors[id]).forEach(function (k) {
              var t = tbody.querySelector('[data-id="' + id + '"][data-k="' + k + '"]') || tbody.querySelector('tr[data-row="' + id + '"] td.nm');
              var td = t && (t.tagName === 'TD' ? t : t.parentNode); if (td) { td.classList.add('bad'); td.title = j.errors[id][k]; }
            });
          });
          var first = tbody.querySelector('td.bad'); if (first) { first.scrollIntoView({ block: 'center', inline: 'center' }); var f = first.querySelector('input,select'); if (f) f.focus(); }
          btn.disabled = false; return;
        }
        U.notify.success(j.message); load();
      })
      .catch(function () { U.notify.error('Could not save. Check your connection and try again.'); btn.disabled = false; });
  };
  $('bCsv').onclick = function () {
    var q = function (v) { v = v == null ? '' : String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
    var lines = [['Section'].concat(KEYS.map(function (k) { return COLS[k][0]; })).map(q).join(',')];
    tbody.querySelectorAll('tr').forEach(function (tr) {
      var r = orig[tr.dataset.row]; lines.push([r.section].concat(KEYS.map(function (k) {
        var el = tr.querySelector('[data-k="' + k + '"]');
        if (!el) return COLS[k][1] === 'ro' ? r[k] : '';
        if (el.tagName === 'SELECT') return el.selectedOptions[0] ? el.selectedOptions[0].text : '';
        return COLS[k][1] === 'aadhaar' ? (el.value || (r.aadhaar_last4 ? 'xxxx ' + r.aadhaar_last4 : '')) : el.value;
      })).map(q).join(','));
    });
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv' }));
    a.download = 'class-' + $('bCls').selectedOptions[0].text.replace(/\W+/g, '-').toLowerCase() + '.csv'; a.click();
  };
  window.addEventListener('beforeunload', function (e) { if (Object.keys(dirty).length) { e.preventDefault(); e.returnValue = ''; } });
  var pre = new URLSearchParams(location.search).get('class'); if (pre) { $('bCls').value = pre; $('bCls').onchange(); }
})();
</script>
<?= $this->endSection() ?>
