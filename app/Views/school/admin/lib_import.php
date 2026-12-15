<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
[hidden]{display:none!important}
.steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:16px}@media(max-width:760px){.steps{grid-template-columns:1fr}}
.steps>div{border:1px solid var(--line);border-radius:14px;padding:12px 14px;background:var(--surface);display:flex;gap:10px;align-items:flex-start;min-width:0}
.steps i{font-style:normal;width:28px;height:28px;border-radius:50%;display:grid;place-items:center;font-weight:800;background:var(--surface-2);flex:0 0 auto}
.steps .on i{background:var(--school);color:#fff}.steps .done i{background:var(--c-green);color:#fff}
.steps b{display:block;font-size:13.5px}.steps small{color:var(--muted);font-size:12px}
.drop{display:block;border:2px dashed var(--line);border-radius:16px;padding:28px 16px;text-align:center;cursor:pointer;transition:.15s}
.drop:hover,.drop.over{border-color:var(--school);background:color-mix(in srgb,var(--school) 5%,var(--surface))}
.drop b{color:var(--school)}.drop .ico{width:30px;height:30px;color:var(--school)}
.cols{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}.cols span{font-size:12px;padding:3px 9px;border-radius:99px;background:var(--surface-2);border:1px solid var(--line)}.cols span.req{border-color:var(--school);font-weight:700}
.sum{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}.sum div{border:1px solid var(--line);border-radius:12px;padding:8px 12px;background:var(--surface-2)}.sum small{display:block;font-size:11px;color:var(--muted);font-weight:700}.sum b{font-size:18px}
.sum .g b{color:var(--c-green)}.sum .r b{color:var(--c-red)}
.pv{max-height:60vh;overflow:auto;border:1px solid var(--line);border-radius:12px}
.pv table{border-collapse:collapse;width:100%;min-width:900px!important}.pv th,.pv td{padding:7px 9px;border-bottom:1px solid var(--line);font-size:12.5px;text-align:left;white-space:nowrap;max-width:220px;overflow:hidden;text-overflow:ellipsis}
.pv th{position:sticky;top:0;background:var(--surface-2);font-size:11px;text-transform:uppercase;color:var(--muted);z-index:1}
.pv tr.bad td{background:color-mix(in srgb,var(--c-red) 7%,var(--surface))}.pv .err{color:var(--c-red);font-weight:600;white-space:normal;min-width:200px}
.pv .ok{color:var(--c-green);font-weight:700}
.only{display:inline-flex;gap:6px;align-items:center;font-size:13px;font-weight:600;cursor:pointer}
</style>
<section class="page-head">
  <div><h1>Import books</h1><p>Add many books at once from an Excel (.xlsx, .xls) or CSV file. Each row is one book; “Copies” makes that many copies with accession numbers. Nothing is saved until you press Import.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-ghost" id="tpl"><?= ic('down') ?>Download Excel template</button><a class="btn btn-ghost" href="<?= esc($base . '/library/books', 'attr') ?>"><?= ic('book') ?>Books</a></div>
</section>
<div class="steps"><div class="on" id="s1"><i>1</i><div><b>Choose the file</b><small>First row must be the column names</small></div></div><div id="s2"><i>2</i><div><b>Check the rows</b><small>Rows with a problem are shown in red and skipped</small></div></div><div id="s3"><i>3</i><div><b>Import</b><small>Books and copies are added together</small></div></div></div>
<section class="card">
  <label class="drop" id="drop" for="file"><?= ic('form') ?><div style="margin-top:6px">Drop the Excel / CSV file here or <b>choose a file</b></div><small class="muted">Up to 5,000 rows</small></label>
  <input type="file" id="file" accept=".xlsx,.xls,.csv,.ods" hidden>
  <div class="small muted" style="margin-top:12px">Columns read (any order; names are matched loosely). Bold = needed:</div>
  <div class="cols"><span class="req">Title</span><span>Author</span><span>ISBN</span><span>Publisher</span><span>Edition</span><span>Year</span><span>Category</span><span>Language</span><span>Class</span><span>Rack</span><span>Price</span><span>Pages</span><span>Copies</span><span>Accession No</span><span>Note</span></div>
  <p class="small muted" style="margin:10px 0 0">Leave <b>Accession No</b> empty to number copies automatically (next: <b><?= esc($next) ?></b>), or write them: one number, a list “101, 102” or a range “101-105”.</p>
</section>
<section class="card" id="res" hidden style="margin-top:16px">
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;justify-content:space-between"><h2 style="margin:0;font-size:17px" id="fname"></h2>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><label class="only"><input type="checkbox" id="onlyBad"> Only rows with problems</label><button type="button" class="btn btn-ghost" id="again">Choose another file</button><button type="button" class="btn btn-brand" id="go" disabled><?= ic('check') ?>Import</button></div></div>
  <div class="sum" id="sum"></div>
  <div class="pv"><table><thead id="ph"></thead><tbody id="pb"></tbody></table></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('vendor/sheetjs/xlsx.full.min.js') ?>"></script>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, url = <?= json_encode($base . '/library/import') ?>;
  var KEYS = { title: ['title', 'book', 'book name', 'book title', 'name'], author: ['author', 'writer', 'authors'], isbn: ['isbn', 'isbn no', 'isbn number'], publisher: ['publisher', 'publication'],
    edition: ['edition'], year: ['year', 'pub year', 'publication year', 'published'], category: ['category', 'type', 'genre'], language: ['language', 'lang'], class: ['class', 'for class', 'standard', 'std'],
    rack: ['rack', 'shelf', 'rack no', 'location'], price: ['price', 'cost', 'mrp', 'rate'], pages: ['pages', 'no of pages'], copies: ['copies', 'qty', 'quantity', 'no of copies', 'count'],
    accession: ['accession', 'accession no', 'accession number', 'acc no', 'acc', 'accession nos'], note: ['note', 'remarks', 'remark'] };
  var LABEL = { title: 'Title', author: 'Author', isbn: 'ISBN', publisher: 'Publisher', edition: 'Edition', year: 'Year', category: 'Category', language: 'Language', class: 'Class', rack: 'Rack', price: 'Price', pages: 'Pages', copies: 'Copies', accession: 'Accession No', note: 'Note' };
  var norm = function (h) { return String(h || '').toLowerCase().replace(/[._#:\-()\/]+/g, ' ').replace(/\s+/g, ' ').trim().replace(/\s*(no|number)$/, function (m) { return m; }); };
  var rows = [], map = {}, result = null, used = [];

  $('#tpl').onclick = function () {
    var ws = XLSX.utils.aoa_to_sheet([Object.keys(LABEL).map(function (k) { return LABEL[k]; }),
      ['Wings of Fire', 'A. P. J. Abdul Kalam', '9788173711466', 'Universities Press', '1st', 1999, 'Biography', 'English', '8', 'R1-S2', 250, 196, 3, '', ''],
      ['The Jungle Book', 'Rudyard Kipling', '', 'Penguin', '', 2010, 'Story', 'English', '5', 'R2-S1', 199, 240, 2, 'B101-B102', 'Donated']]);
    ws['!cols'] = [30, 24, 16, 20, 8, 7, 14, 10, 7, 8, 8, 7, 7, 14, 14].map(function (w) { return { wch: w }; });
    var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Books'); XLSX.writeFile(wb, 'library-books-template.xlsx');
  };
  var step = function (n) { [1, 2, 3].forEach(function (i) { var e = $('#s' + i); e.classList.toggle('on', i === n); e.classList.toggle('done', i < n); }); };
  var read = function (file) {
    if (!file) return;
    if (!/\.(xlsx|xls|csv|ods)$/i.test(file.name)) { U.notify.error('Choose an Excel (.xlsx / .xls) or CSV file.'); return; }
    if (file.size > 15 * 1048576) { U.notify.error('The file is too big (over 15 MB).'); return; }
    var r = new FileReader();
    r.onload = function () {
      var wb; try { wb = XLSX.read(new Uint8Array(r.result), { type: 'array', cellDates: false }); } catch (e) { U.notify.error('This file can’t be read. Save it as .xlsx or .csv and try again.'); return; }
      var ws = wb.Sheets[wb.SheetNames[0]], aoa = XLSX.utils.sheet_to_json(ws, { header: 1, raw: false, defval: '' });
      // header row: the first row that has a Title-like column
      var hi = aoa.findIndex(function (r) { return r.some(function (c) { return KEYS.title.indexOf(norm(c)) >= 0; }); });
      if (hi < 0) { U.notify.error('No “Title” column found in the first sheet. Use the template.'); return; }
      map = {}; aoa[hi].forEach(function (h, i) { var n = norm(h); Object.keys(KEYS).forEach(function (k) { if (map[k] === undefined && KEYS[k].indexOf(n) >= 0) map[k] = i; }); });
      rows = aoa.slice(hi + 1).map(function (r, i) { var o = { _row: hi + i + 2 }; Object.keys(map).forEach(function (k) { o[k] = String(r[map[k]] == null ? '' : r[map[k]]).trim(); }); return o; })
        .filter(function (o) { return Object.keys(map).some(function (k) { return o[k] !== ''; }); });
      if (!rows.length) { U.notify.error('The sheet has no book rows under the header.'); return; }
      if (rows.length > 5000) { U.notify.error('Up to 5,000 rows at a time. This file has ' + rows.length + '.'); return; }
      used = Object.keys(LABEL).filter(function (k) { return map[k] !== undefined; });
      $('#fname').textContent = file.name + ' · ' + rows.length + ' row' + (rows.length === 1 ? '' : 's');
      $('#res').hidden = false; step(2); check();
    };
    r.readAsArrayBuffer(file);
  };
  var payload = function (checkOnly) { return JSON.stringify({ check: checkOnly ? 1 : 0, rows: rows.map(function (o) { var x = {}; used.forEach(function (k) { x[k] = o[k]; }); return x; }) }); };
  var send = function (path, checkOnly) { var c = csrfField(); return fetch(url + path, { method: 'POST', body: payload(checkOnly), headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': c ? c[1] : '' } }).then(function (r) { return r.json(); }).then(csrfUpdate); };
  var check = function () {
    $('#go').disabled = true; $('#sum').innerHTML = '<div><small>Checking…</small><b>…</b></div>';
    send('/check', true).then(function (j) {
      if (j.error) { U.notify.error(j.error); return; }
      result = j; var bad = j.rows.filter(function (r) { return !r.ok; }).length;
      $('#sum').innerHTML = '<div><small>Rows</small><b>' + j.rows.length + '</b></div><div class="g"><small>Ready to import</small><b>' + j.valid + '</b></div><div class="g"><small>Copies to add</small><b>' + j.copies + '</b></div><div class="' + (bad ? 'r' : '') + '"><small>With problems (skipped)</small><b>' + bad + '</b></div>';
      $('#go').disabled = !j.valid; $('#go').lastChild.textContent = 'Import ' + j.valid + ' book' + (j.valid === 1 ? '' : 's');
      draw();
    }).catch(function () { U.notify.error('Couldn’t check the file. Try again.'); });
  };
  var draw = function () {
    $('#ph').innerHTML = '<tr><th>Row</th><th>Check</th>' + used.map(function (k) { return '<th>' + LABEL[k] + '</th>'; }).join('') + '</tr>';
    var only = $('#onlyBad').checked;
    $('#pb').innerHTML = rows.map(function (o, i) { var r = result && result.rows[i]; if (only && (!r || r.ok)) return '';
      return '<tr class="' + (r && !r.ok ? 'bad' : '') + '"><td>' + o._row + '</td><td>' + (r ? (r.ok ? '<span class="ok">✓ ' + r.copies + ' cop' + (r.copies === 1 ? 'y' : 'ies') + '</span>' : '<span class="err">' + esc(r.error) + '</span>') : '') + '</td>' +
        used.map(function (k) { return '<td title="' + esc(o[k]) + '">' + esc(o[k]) + '</td>'; }).join('') + '</tr>'; }).join('') || '<tr><td colspan="20" class="muted">No rows with problems.</td></tr>';
  };
  $('#onlyBad').onchange = draw;
  $('#go').onclick = function () {
    U.confirm({ title: 'Import ' + result.valid + ' books?', text: result.copies + ' copies get accession numbers.' + (result.rows.length > result.valid ? ' Rows with problems are skipped.' : ''), confirmText: 'Import' }).then(function (y) {
      if (!y) return; $('#go').disabled = true; $('#go').lastChild.textContent = 'Importing…';
      send('', false).then(function (j) { if (j.error) { U.notify.error(j.error); $('#go').disabled = false; return; } step(4); U.notify.success(j.message);
        $('#sum').insertAdjacentHTML('afterbegin', '<div class="g" style="flex-basis:100%"><small>Done</small><b>' + esc(j.message) + '</b> <a class="btn btn-brand" style="margin-left:10px;min-height:34px" href="<?= esc($base . '/library/books', 'attr') ?>">See the books</a></div>'); $('#go').lastChild.textContent = 'Imported'; });
    });
  };
  $('#file').onchange = function () { read(this.files[0]); this.value = ''; };
  $('#again').onclick = function () { $('#file').click(); };
  var d = $('#drop'); ['dragenter', 'dragover'].forEach(function (e) { d.addEventListener(e, function (ev) { ev.preventDefault(); d.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (e) { d.addEventListener(e, function (ev) { ev.preventDefault(); d.classList.remove('over'); }); });
  d.addEventListener('drop', function (ev) { read(ev.dataTransfer.files[0]); });
})();
</script>
<?= $this->endSection() ?>
