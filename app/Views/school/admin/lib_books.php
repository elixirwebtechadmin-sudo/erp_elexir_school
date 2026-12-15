<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $t = array_map('intval', $totals); ?>
<style>
[hidden]{display:none!important}
.ltiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(max-width:1000px){.ltiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ltiles a,.ltiles div{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2);color:inherit;text-decoration:none;display:block;min-width:0}
.ltiles small{display:block;color:var(--muted);font-size:11.5px;font-weight:700}.ltiles b{display:block;font-size:22px;margin-top:2px}
.ltiles .g b{color:var(--c-green)}.ltiles .o b{color:var(--c-amber)}.ltiles .r b{color:var(--c-red)}
.fl{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.fl label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
#bTable .ewt-dt-tools{flex-wrap:wrap}
.bk b{display:block;overflow-wrap:anywhere}.bk small{color:var(--muted)}
.av{display:inline-block;font-size:11.5px;font-weight:800;padding:2px 9px;border-radius:99px;white-space:nowrap}
.av.y{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}.av.n{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
.accs{font-size:11.5px;color:var(--muted);max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bf{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px 14px}@media(max-width:700px){.bf{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}}@media(max-width:460px){.bf{grid-template-columns:1fr}}
.bf>*{min-width:0}.bf .full{grid-column:1/-1}.bf .two{grid-column:span 2}@media(max-width:460px){.bf .two{grid-column:auto}}
.bf input,.bf select{max-width:100%;min-width:0}
.accbox{border:1px dashed var(--line);border-radius:12px;padding:10px 12px;display:grid;gap:8px;background:var(--surface-2)}
.accbox .modes{display:flex;gap:14px;flex-wrap:wrap;font-size:13px;font-weight:600}.accbox .modes label{display:inline-flex;gap:6px;align-items:center;cursor:pointer}
.cps{max-height:52vh;overflow:auto;border:1px solid var(--line);border-radius:12px}
.cps table{width:100%;border-collapse:collapse;min-width:0!important}.cps th,.cps td{padding:8px 10px;border-bottom:1px solid var(--line);font-size:13px;text-align:left;vertical-align:middle}
.cps th{font-size:11px;text-transform:uppercase;color:var(--muted);background:var(--surface-2);position:sticky;top:0}
.cps select{min-height:32px;border:1px solid var(--line);border-radius:8px;font:inherit;font-size:12.5px;background:var(--surface);color:var(--ink);max-width:130px}
.st{display:inline-block;font-size:11px;font-weight:800;padding:2px 8px;border-radius:99px}
.st.Available{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}.st.Issued{background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue)}
.st.Lost,.st.Damaged{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}.st.Withdrawn{background:var(--surface-2);color:var(--muted)}
.addc{display:flex;gap:8px;flex-wrap:wrap;align-items:end;margin-top:12px}.addc .field{margin:0}
</style>
<section class="page-head">
  <div><h1>Books</h1><p>Every book with its copies. Each copy has its own accession number, used to issue and return it. Search finds titles, authors, ISBN or an exact accession number.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/library/import', 'attr') ?>"><?= ic('form') ?>Import from Excel</a><button type="button" class="btn btn-brand" id="addBk"><?= ic('plus') ?>Add book</button></div>
</section>
<section class="ltiles">
  <div><small>Titles</small><b><?= number_format($t['titles']) ?></b></div>
  <div><small>Copies</small><b><?= number_format($t['copies']) ?></b></div>
  <div class="g"><small>On the shelf</small><b><?= number_format($t['available']) ?></b></div>
  <a class="o" href="<?= esc($base . '/library/register', 'attr') ?>"><small>Issued now</small><b><?= number_format($t['issued']) ?></b></a>
  <a class="r" href="<?= esc($base . '/library/register?status=overdue', 'attr') ?>"><small>Overdue</small><b><?= number_format($t['overdue']) ?></b></a>
</section>
<section class="card">
  <div class="fl" id="filters">
    <label>Category<select id="fCat" class="dd"><option value="">All</option><?php foreach ($categories as $c): ?><option><?= esc($c) ?></option><?php endforeach ?></select></label>
    <label>On the shelf<select id="fAv" class="dd"><option value="">All</option><option value="yes">Available</option><option value="no">None available</option></select></label>
  </div>
  <div id="bTable"></div>
</section>

<datalist id="dlCat"><?php foreach ($categories as $c): ?><option value="<?= esc($c, 'attr') ?>"><?php endforeach ?><option value="Story"><option value="Reference"><option value="Textbook"><option value="Science"><option value="General Knowledge"><option value="Biography"></datalist>
<datalist id="dlLang"><?php foreach ($languages as $c): ?><option value="<?= esc($c, 'attr') ?>"><?php endforeach ?></datalist>
<datalist id="dlPub"><?php foreach ($publishers as $c): ?><option value="<?= esc($c, 'attr') ?>"><?php endforeach ?></datalist>

<div class="modal" id="bkModal" role="dialog" aria-modal="true" aria-labelledby="bkT">
  <form class="sheet" method="post" id="bkForm" action="<?= esc($base . '/library/books', 'attr') ?>" style="max-width:760px">
    <?= csrf_field() ?><input type="hidden" name="id" value="">
    <div class="sheet-head"><h2 id="bkT">Add book</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="bf">
      <div class="field full"><label for="bTitle">Title</label><input id="bTitle" name="title" maxlength="200" required placeholder="e.g. Wings of Fire"></div>
      <div class="field two"><label for="bAuthor">Author</label><input id="bAuthor" name="author" maxlength="150" placeholder="e.g. A. P. J. Abdul Kalam"></div>
      <div class="field"><label for="bIsbn">ISBN</label><input id="bIsbn" name="isbn" maxlength="20" inputmode="numeric" placeholder="978…"></div>
      <div class="field"><label for="bPub">Publisher</label><input id="bPub" name="publisher" maxlength="120" list="dlPub"></div>
      <div class="field"><label for="bEd">Edition</label><input id="bEd" name="edition" maxlength="40" placeholder="e.g. 2nd"></div>
      <div class="field"><label for="bYear">Year</label><input id="bYear" name="pub_year" type="number" min="1500" max="<?= date('Y') + 1 ?>"></div>
      <div class="field"><label for="bCat">Category</label><input id="bCat" name="category" maxlength="60" list="dlCat"></div>
      <div class="field"><label for="bLang">Language</label><input id="bLang" name="language" maxlength="30" list="dlLang" value="English"></div>
      <div class="field"><label for="bSub">Subject</label><select id="bSub" name="subject_id"><option value="">—</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="bCls">For class</label><input id="bCls" name="class_name" maxlength="30" placeholder="e.g. 5 or 6-8"></div>
      <div class="field"><label for="bRack">Rack / shelf</label><input id="bRack" name="rack" maxlength="30" placeholder="e.g. R2-S3"></div>
      <div class="field"><label for="bPrice">Price (₹)</label><input id="bPrice" name="price" type="number" min="0" step="0.01"></div>
      <div class="field"><label for="bPages">Pages</label><input id="bPages" name="pages" type="number" min="1"></div>
      <div class="field two"><label for="bNote">Note</label><input id="bNote" name="note" maxlength="255"></div>
      <div class="accbox full" id="accBox">
        <div class="modes"><span class="muted" style="font-weight:700">Copies &amp; accession numbers:</span>
          <label><input type="radio" name="acc_mode" value="auto" checked> Automatic</label><label><input type="radio" name="acc_mode" value="manual"> I’ll write them</label></div>
        <div id="accAuto" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><label class="small" for="bCopies" style="font-weight:600">Number of copies</label><input id="bCopies" name="copies" type="number" min="1" max="500" value="1" style="width:90px">
          <span class="small muted" id="accPrev">Gets no. <?= esc($next) ?></span></div>
        <div id="accMan" hidden><input name="accessions" id="bAcc" maxlength="2000" placeholder="e.g. 1001-1005, 1010" style="width:100%"><div class="small muted" style="margin-top:4px">One per copy. Ranges like 1001-1005 or B101-B110 are fine; separate with commas.</div></div>
      </div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="bkBtn">Add book</button></div>
  </form>
</div>

<div class="modal" id="cpModal" role="dialog" aria-modal="true" aria-labelledby="cpT">
  <div class="sheet" style="max-width:720px">
    <div class="sheet-head"><h2 id="cpT">Copies</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="cps"><table><thead><tr><th>Accession no.</th><th>Status</th><th>With / note</th><th>Times issued</th><th></th></tr></thead><tbody id="cpBody"></tbody></table></div>
    <form class="addc" id="cpAdd">
      <div class="field"><label for="cpMode">Add copies</label><select id="cpMode" name="acc_mode"><option value="auto">Automatic numbers</option><option value="manual">I’ll write them</option></select></div>
      <div class="field" id="cpN"><label for="cpCount">How many</label><input id="cpCount" name="count" type="number" min="1" max="500" value="1" style="width:90px"></div>
      <div class="field" id="cpM" hidden style="flex:1;min-width:180px"><label for="cpAcc">Accession numbers</label><input id="cpAcc" name="accessions" placeholder="e.g. 1201-1203"></div>
      <button class="btn btn-brand" type="submit"><?= ic('plus') ?>Add</button>
    </form>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Close</button></div>
  </div>
</div>
<form method="post" id="delF" hidden><?= csrf_field() ?></form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/library/') ?>;
  var money = function (v) { return v == null || v === '' ? '' : '₹' + (+v).toLocaleString('en-IN'); };
  var dt = new U.DataTable('#bTable', { title: 'Library books', filename: 'library-books', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: 'Title, author, ISBN or accession no.…', emptyText: 'No books yet. Add one, or import from Excel.',
    server: { url: base + 'books/data', params: function () { return { category: $('#fCat').value, avail: $('#fAv').value }; } },
    columns: [
      { key: 'title', label: 'Book', primary: true, render: function (r) { return '<div class="bk"><b>' + esc(r.title) + '</b><small>' + esc([r.author, r.publisher, r.edition ? r.edition + ' ed.' : '', r.pub_year].filter(Boolean).join(' · ')) + (r.isbn ? ' · ISBN ' + esc(r.isbn) : '') + '</small></div>'; }, exportValue: function (r) { return r.title; } },
      { key: 'category', label: 'Category', hideOnMobile: true, render: function (r) { return esc(r.category || '—') + (r.subject ? '<div class="small muted">' + esc(r.subject) + '</div>' : '') + (r.class_name ? '<div class="small muted">Class ' + esc(r.class_name) + '</div>' : ''); }, exportValue: function (r) { return r.category || ''; } },
      { key: 'rack', label: 'Rack', sortable: false, hideOnMobile: true, render: function (r) { return esc(r.rack || '—') + (r.price ? '<div class="small muted">' + money(r.price) + '</div>' : ''); }, exportValue: function (r) { return r.rack || ''; } },
      { key: 'copies', label: 'Copies', render: function (r) { return '<b>' + r.copies + '</b><div class="accs" title="' + esc(r.acc || '') + '">' + esc(r.acc || '') + '</div>'; }, exportValue: function (r) { return r.copies; } },
      { key: 'available', label: 'On shelf', render: function (r) { return '<span class="av ' + (+r.available ? 'y' : 'n') + '">' + (+r.available || 0) + ' of ' + r.copies + '</span>' + (+r.issued ? '<div class="small muted">' + r.issued + ' issued</div>' : ''); }, exportValue: function (r) { return r.available; } },
      { key: 'act', label: '', sortable: false, export: false, render: function () { return '<button type="button" class="btn btn-ghost" data-action="copies" style="min-height:32px;padding:0 10px;font-size:12.5px">Copies</button> <button type="button" class="act" data-action="edit" title="Edit" aria-label="Edit"><?= str_replace("'", "\\'", ic('edit', 'width:15px;height:15px')) ?></button> <button type="button" class="act" data-action="delete" title="Delete" aria-label="Delete" style="color:var(--c-red)"><?= str_replace("'", "\\'", ic('trash', 'width:15px;height:15px')) ?></button>'; } }
    ] });
  ['#fCat', '#fAv'].forEach(function (s) { $(s).onchange = function () { dt.page = 1; dt.reload(); }; });
  var bar = document.querySelector('#bTable .ewt-dt-tools'); if (bar) { var x = document.createElement('button'); x.type = 'button'; x.className = 'ewt-dt-tool'; x.textContent = 'Excel'; x.onclick = function () { dt.exportCSV(); }; bar.insertBefore(x, bar.firstChild); }

  /* add / edit */
  var f = $('#bkForm'), F = ['title', 'author', 'isbn', 'publisher', 'edition', 'pub_year', 'category', 'language', 'subject_id', 'class_name', 'rack', 'price', 'pages', 'note'];
  var accMode = function () { var m = f.querySelector('input[name=acc_mode]:checked').value; $('#accAuto').hidden = m !== 'auto'; $('#accAuto').style.display = m === 'auto' ? 'flex' : 'none'; $('#accMan').hidden = m !== 'manual'; $('#bAcc').required = m === 'manual'; };
  f.querySelectorAll('input[name=acc_mode]').forEach(function (r) { r.onchange = accMode; });
  var next = <?= json_encode($next) ?>, m = next.match(/^(.*?)(\d+)$/);
  $('#bCopies').oninput = function () { var n = +this.value || 1; $('#accPrev').textContent = n > 1 && m ? 'Gets no. ' + next + ' – ' + m[1] + (+m[2] + n - 1) : 'Gets no. ' + next; };
  var open = function (b) {
    f.reset(); f.elements.id.value = b ? b.id : ''; if (b) F.forEach(function (k) { f.elements[k].value = b[k] == null ? '' : b[k]; });
    $('#accBox').style.display = b ? 'none' : ''; f.elements.copies.disabled = !!b; accMode();
    $('#bkT').textContent = b ? 'Edit ' + b.title : 'Add book'; $('#bkBtn').textContent = b ? 'Save book' : 'Add book';
    openModal('bkModal'); setTimeout(function () { f.elements.title.focus(); }, 60);
  };
  $('#addBk').onclick = function () { open(null); };
  if (location.hash === '#add') open(null);

  /* copies */
  var cur = null;
  var loadCopies = function () {
    fetch(base + 'books/' + cur.id + '/copies', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      $('#cpT').textContent = 'Copies of ' + j.book.title;
      $('#cpBody').innerHTML = j.copies.map(function (c) {
        var issued = c.status === 'Issued';
        return '<tr><td><b>' + esc(c.accession_no) + '</b></td><td><span class="st ' + c.status + '">' + c.status + '</span></td><td class="small">' + (issued ? esc(c.member || '') + (c.cls ? ' (' + esc(c.cls) + ')' : '') + '<div class="muted">due ' + esc(c.due_on) + '</div>' : esc(c.note || '')) + '</td><td>' + c.times + '</td>' +
          '<td style="white-space:nowrap">' + (issued ? '' : '<select data-copy="' + c.id + '" aria-label="Change status of ' + esc(c.accession_no) + '"><option value="">Change…</option>' + ['Available', 'Lost', 'Damaged', 'Withdrawn'].filter(function (s) { return s !== c.status; }).map(function (s) { return '<option>' + s + '</option>'; }).join('') + (+c.times ? '' : '<option value="delete">Delete copy</option>') + '</select>') + '</td></tr>';
      }).join('') || '<tr><td colspan="5" class="muted">No copies.</td></tr>';
    });
  };
  var post = ewtPost;
  $('#cpBody').addEventListener('change', function (e) { var s = e.target.closest('select[data-copy]'); if (!s || !s.value) return; var act = s.value;
    var go = function (note) { post(base + 'copies/' + s.dataset.copy, { act: act, note: note || '' }).then(function (j) { if (j.error) U.notify.error(j.error); else U.notify.success(j.message); loadCopies(); dt.reload(); }); };
    if (act === 'delete') U.confirm({ title: 'Delete this copy?', text: 'Only copies never issued can be deleted.', danger: true, confirmText: 'Delete' }).then(function (y) { y ? go() : (s.value = ''); });
    else if (act === 'Available') go(); else U.prompt({ title: 'Mark as ' + act, text: 'Note (optional), e.g. how it happened.', value: '' }).then(function (v) { v === null ? (s.value = '') : go(v); });
  });
  $('#cpMode').onchange = function () { var man = this.value === 'manual'; $('#cpN').hidden = man; $('#cpM').hidden = !man; };
  $('#cpAdd').addEventListener('submit', function (e) { e.preventDefault(); var fd = { acc_mode: $('#cpMode').value, count: $('#cpCount').value, accessions: $('#cpAcc').value };
    post(base + 'books/' + cur.id + '/copies', fd).then(function (j) { if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); $('#cpAcc').value = ''; loadCopies(); dt.reload(); }); });
  dt.on('action', function (e) {
    var r = e.row;
    if (e.action === 'edit') open(r);
    else if (e.action === 'copies') { cur = r; $('#cpBody').innerHTML = '<tr><td colspan="5" class="muted">Loading…</td></tr>'; openModal('cpModal'); loadCopies(); }
    else if (e.action === 'delete') U.confirm({ title: 'Delete “' + r.title + '”?', text: 'Its ' + r.copies + ' cop' + (+r.copies === 1 ? 'y is' : 'ies are') + ' deleted too. Books that were ever issued can’t be deleted; mark their copies Withdrawn instead.', danger: true, confirmText: 'Delete' })
      .then(function (y) { if (!y) return; var d = $('#delF'); d.action = base + 'books/' + r.id + '/delete'; HTMLFormElement.prototype.submit.call(d); });
  });
})();
</script>
<?= $this->endSection() ?>
