<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$size  = static fn ($b) => $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB';
$pages = (int) ceil($total / $per);
$qs    = static fn ($p) => '?' . http_build_query(array_filter(['q' => $q, 'category' => $cat, 'page' => $p > 1 ? $p : null]));
?>
<style>
[hidden]{display:none!important}
.eb-top{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px}
.eb-top form{display:flex;gap:8px;flex-wrap:wrap;flex:1;min-width:0}
.eb-top input,.eb-top select{min-height:40px;border:1px solid var(--line);border-radius:12px;padding:0 12px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px;min-width:0}
.eb-top input[type=search]{flex:1;min-width:180px;max-width:360px}
.eb-stats{display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;color:var(--muted)}.eb-stats b{color:var(--ink)}
.shelf{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:18px}@media(max-width:520px){.shelf{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}}
.eb{display:grid;gap:8px;min-width:0}
.eb .cv{position:relative;aspect-ratio:3/4;border-radius:12px;overflow:hidden;background:linear-gradient(135deg,color-mix(in srgb,var(--school) 70%,#000),var(--school));box-shadow:0 6px 18px rgba(0,0,0,.14),inset -6px 0 0 rgba(0,0,0,.12);display:block;color:#fff;text-decoration:none;transition:transform .15s}
.eb .cv:hover{transform:translateY(-3px)}.eb .cv img{width:100%;height:100%;object-fit:cover;display:block;background:#fff}
.eb .cv .ph{position:absolute;inset:0;display:grid;place-items:center;padding:14px;text-align:center;font-weight:800;font-size:15px;line-height:1.25}
.eb .cv .bad{position:absolute;left:8px;top:8px;font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:99px;background:rgba(0,0,0,.65);color:#fff}
.eb .cv .pg{position:absolute;right:8px;bottom:8px;font-size:10.5px;font-weight:700;padding:2px 7px;border-radius:99px;background:rgba(0,0,0,.6);color:#fff}
.eb h3{margin:0;font-size:13.5px;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}
.eb .meta{font-size:11.5px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.eb .ewho{display:flex;gap:4px;flex-wrap:wrap}.eb .ewho span{font-size:10.5px;font-weight:700;padding:1px 7px;border-radius:99px;background:var(--surface-2);color:var(--muted)}
.eb .acts{display:flex;gap:4px}.eb .acts .act{width:32px;height:32px}
.eb.off .cv{filter:grayscale(.8);opacity:.6}
.pager{display:flex;gap:6px;justify-content:center;margin-top:18px;flex-wrap:wrap}.pager a,.pager span{min-width:36px;height:36px;display:grid;place-items:center;border-radius:10px;border:1px solid var(--line);text-decoration:none;color:var(--ink);font-weight:700;font-size:13px;padding:0 8px}.pager .on{background:var(--school);color:#fff;border-color:var(--school)}
.um{display:grid;grid-template-columns:200px minmax(0,1fr);gap:18px}@media(max-width:640px){.um{grid-template-columns:1fr}}.um>*{min-width:0}
.cvp{display:grid;gap:8px;align-content:start}
.cvp .box{aspect-ratio:3/4;border-radius:12px;border:1.5px dashed var(--line);display:grid;place-items:center;overflow:hidden;background:var(--surface-2);color:var(--muted);font-size:12.5px;text-align:center;padding:8px}
.cvp .box img{width:100%;height:100%;object-fit:contain;background:#fff}
.cvp .pgsel{display:flex;gap:6px;align-items:center;font-size:12.5px}.cvp .pgsel input{width:70px;min-height:34px}
.pdrop{display:block;border:2px dashed var(--line);border-radius:14px;padding:16px;text-align:center;cursor:pointer;font-size:13px;color:var(--muted)}.pdrop b{color:var(--school)}.pdrop.over{border-color:var(--school)}
.pfile{display:flex;gap:10px;align-items:center;padding:10px 12px;border:1px solid var(--line);border-radius:12px;font-size:13px}.pfile span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ef{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px 12px;margin-top:12px}@media(max-width:460px){.ef{grid-template-columns:1fr}}.ef>*{min-width:0}.ef .full{grid-column:1/-1}.ef input,.ef select,.ef textarea{max-width:100%;min-width:0}
.aud{display:flex;gap:14px;flex-wrap:wrap;font-size:13px;font-weight:600}.aud label{display:inline-flex;gap:6px;align-items:center;cursor:pointer}
.clsb{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}.clsb label{display:inline-flex;gap:6px;align-items:center;font-size:12.5px;border:1px solid var(--line);border-radius:99px;padding:4px 10px;cursor:pointer}
.clsb label:has(input:checked){border-color:var(--school);background:color-mix(in srgb,var(--school) 10%,var(--surface))}
.sw{display:flex;gap:10px;align-items:center;cursor:pointer;font-size:13px;font-weight:600}
.sw input{width:40px;height:22px;appearance:none;border-radius:99px;background:var(--line);position:relative;cursor:pointer;transition:.2s;flex:0 0 auto;margin:0}
.sw input::after{content:"";position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:50%;background:#fff;transition:.2s}
.sw input:checked{background:var(--c-green)}.sw input:checked::after{left:21px}
.prog{height:8px;border-radius:99px;background:var(--surface-2);overflow:hidden;margin-top:10px}.prog i{display:block;height:100%;width:0;background:var(--c-green);transition:width .2s}
</style>
<section class="page-head">
  <div><h1>E-Books</h1><p>Upload PDF books. The cover is made from page 1 (you can choose another page). Students read them in the parent app; choose which classes can see each one.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-brand" id="upBtn"><?= ic('plus') ?>Upload e-book</button></div>
</section>
<section class="card">
  <div class="eb-top">
    <form method="get"><input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search title, author or category…" aria-label="Search e-books">
      <select name="category" onchange="this.form.submit()" aria-label="Category"><option value="">All categories</option><?php foreach ($categories as $c): ?><option <?= $c === $cat ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach ?></select>
      <button class="btn btn-ghost" type="submit" style="min-height:40px">Search</button></form>
    <div class="eb-stats"><span><b><?= (int) $stats['n'] ?></b> e-books</span><span><b><?= $size((int) $stats['size']) ?></b> stored</span><span><b><?= number_format((int) $stats['views']) ?></b> reads</span></div>
  </div>
  <?php if (! $rows): ?><div class="empty" style="padding:30px;text-align:center;color:var(--muted)"><?= $q || $cat ? 'No e-books match.' : 'No e-books yet. Upload the first PDF.' ?></div><?php endif ?>
  <div class="shelf">
    <?php foreach ($rows as $e): $cls = $e['audience'] === 'classes' ? array_map(static fn ($id) => $classNames[(int) $id] ?? '?', explode(',', (string) $e['class_ids'])) : []; ?>
    <article class="eb<?= $e['status'] === 'Hidden' ? ' off' : '' ?>">
      <a class="cv" href="<?= esc($base . '/library/ebooks/' . $e['id'] . '/read', 'attr') ?>" title="Read <?= esc($e['title'], 'attr') ?>">
        <?php if ($e['cover_path']): ?><img src="<?= esc($base . '/library/ebooks/' . $e['id'] . '/cover?v=' . substr(md5($e['cover_path']), 0, 6), 'attr') ?>" alt="" loading="lazy"><?php else: ?><span class="ph"><?= esc($e['title']) ?></span><?php endif ?>
        <?php if ($e['status'] === 'Hidden'): ?><span class="bad">Hidden</span><?php endif ?>
        <?php if ($e['pages']): ?><span class="pg"><?= (int) $e['pages'] ?> pages</span><?php endif ?>
      </a>
      <h3><?= esc($e['title']) ?></h3>
      <div class="meta"><?= esc($e['author'] ?: ($e['category'] ?: '—')) ?> · <?= $size((int) $e['file_size']) ?> · <?= (int) $e['views'] ?> reads</div>
      <div class="ewho"><?php if ($e['audience'] === 'all'): ?><span>All students &amp; staff</span><?php elseif ($e['audience'] === 'staff'): ?><span>Staff only</span><?php else: foreach (array_slice($cls, 0, 4) as $c): ?><span>Class <?= esc($c) ?></span><?php endforeach; if (count($cls) > 4): ?><span>+<?= count($cls) - 4 ?></span><?php endif; endif ?><?= $e['allow_download'] ? '<span>Download on</span>' : '' ?></div>
      <div class="acts">
        <a class="act" href="<?= esc($base . '/library/ebooks/' . $e['id'] . '/read', 'attr') ?>" title="Read" aria-label="Read"><?= ic('eye', 'width:15px;height:15px') ?></a>
        <button type="button" class="act" data-edit='<?= esc(json_encode(array_intersect_key($e, array_flip(['id', 'title', 'author', 'category', 'subject_id', 'description', 'audience', 'class_ids', 'allow_download', 'status', 'pages']))), 'attr') ?>' title="Edit" aria-label="Edit"><?= ic('edit', 'width:15px;height:15px') ?></button>
        <form method="post" action="<?= esc($base . '/library/ebooks/' . $e['id'] . '/delete', 'attr') ?>" style="display:contents" data-confirm="The PDF and its cover are deleted. Students can no longer read it." data-confirm-title="Delete “<?= esc($e['title'], 'attr') ?>”?" data-confirm-text="Delete" data-danger><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form>
      </div>
    </article>
    <?php endforeach ?>
  </div>
  <?php if ($pages > 1): ?><nav class="pager" aria-label="Pages"><?php for ($i = 1; $i <= $pages; $i++): ?><?= $i === $pg ? '<span class="on">' . $i . '</span>' : '<a href="' . esc($qs($i), 'attr') . '">' . $i . '</a>' ?><?php endfor ?></nav><?php endif ?>
</section>

<datalist id="dlCat"><?php foreach ($categories as $c): ?><option value="<?= esc($c, 'attr') ?>"><?php endforeach ?><option value="Story"><option value="Textbook"><option value="Reference"><option value="Workbook"><option value="Magazine"></datalist>
<div class="modal" id="ebModal" role="dialog" aria-modal="true" aria-labelledby="ebT">
  <form class="sheet" id="ebForm" style="max-width:820px" novalidate>
    <input type="hidden" name="id" value=""><input type="hidden" name="pages" value="">
    <div class="sheet-head"><h2 id="ebT">Upload e-book</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="um">
      <div class="cvp">
        <div class="box" id="cvBox">Cover appears here from page 1</div>
        <div class="pgsel" id="pgSel" hidden><label for="cvPg">Cover from page</label><input type="number" id="cvPg" min="1" value="1"><span class="muted" id="pgOf"></span></div>
        <div class="small muted" id="cvNote"></div>
      </div>
      <div>
        <div id="fileBox"><label class="pdrop" id="pdrop" for="pdf"><?= ic('clip') ?> Drop the PDF here or <b>choose a PDF</b><br><small>Up to <?= (int) $maxMb ?> MB</small></label><input type="file" id="pdf" accept="application/pdf,.pdf" hidden></div>
        <div class="pfile" id="pfile" hidden>📄 <span id="pname"></span><small class="muted" id="psize"></small><button type="button" class="act" id="pchg" title="Choose another PDF" aria-label="Choose another PDF">✕</button></div>
        <div class="ef">
          <div class="field full"><label for="eTitle">Title</label><input id="eTitle" name="title" maxlength="200" required></div>
          <div class="field"><label for="eAuth">Author</label><input id="eAuth" name="author" maxlength="150"></div>
          <div class="field"><label for="eCat">Category</label><input id="eCat" name="category" maxlength="60" list="dlCat"></div>
          <div class="field"><label for="eSub">Subject</label><select id="eSub" name="subject_id"><option value="">—</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
          <div class="field"><label for="eSt">Show</label><select id="eSt" name="status"><option value="Active">Visible</option><option value="Hidden">Hidden</option></select></div>
          <div class="field full"><label for="eDesc">About the book (optional)</label><textarea id="eDesc" name="description" maxlength="500" rows="2"></textarea></div>
          <div class="field full"><label>Who can read it</label>
            <div class="aud"><label><input type="radio" name="audience" value="all" checked> All students &amp; staff</label><label><input type="radio" name="audience" value="classes"> Chosen classes</label><label><input type="radio" name="audience" value="staff"> Staff only</label></div>
            <div class="clsb" id="clsb" hidden><?php foreach ($classes as $c): ?><label><input type="checkbox" name="class_ids[]" value="<?= $c['id'] ?>"> <?= esc($c['name']) ?></label><?php endforeach ?></div>
          </div>
          <label class="sw full"><input type="checkbox" name="allow_download" value="1"> Families can download the PDF (otherwise read in the app only)</label>
        </div>
        <div class="prog" id="prog" hidden><i></i></div>
      </div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="ebBtn">Upload</button></div>
  </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('vendor/pdfjs/pdf.min.js') ?>"></script>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/library/ebooks') ?>, MAX = <?= (int) $maxMb ?> * 1048576;
  if (window.pdfjsLib) pdfjsLib.GlobalWorkerOptions.workerSrc = <?= json_encode(base_url('vendor/pdfjs/pdf.worker.min.js')) ?>;
  var f = $('#ebForm'), pdfFile = null, pdfDoc = null, coverBlob = null, editing = null, coverChanged = false;
  var size = function (b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; };
  var aud = function () { $('#clsb').hidden = f.querySelector('input[name=audience]:checked').value !== 'classes'; };
  f.querySelectorAll('input[name=audience]').forEach(function (r) { r.onchange = aud; });

  /* cover from a page */
  var renderCover = function (n) {
    if (!pdfDoc) return; n = Math.max(1, Math.min(pdfDoc.numPages, n || 1)); $('#cvPg').value = n; $('#cvNote').textContent = 'Making cover…';
    return pdfDoc.getPage(n).then(function (page) {
      var v0 = page.getViewport({ scale: 1 }), scale = 600 / v0.width, v = page.getViewport({ scale: scale }), c = document.createElement('canvas');
      c.width = Math.round(v.width); c.height = Math.round(v.height); var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
      return page.render({ canvasContext: ctx, viewport: v }).promise.then(function () {
        return new Promise(function (res) { c.toBlob(function (b) { coverBlob = b; coverChanged = true; $('#cvBox').innerHTML = ''; var img = new Image(); img.alt = 'Cover'; img.src = URL.createObjectURL(b); $('#cvBox').appendChild(img); $('#cvNote').textContent = ''; res(); }, 'image/jpeg', 0.85); });
      });
    }).catch(function () { $('#cvNote').textContent = 'Couldn’t make a cover from this page.'; });
  };
  $('#cvPg').addEventListener('change', function () { renderCover(+this.value); });
  var loadPdf = function (src) {
    if (!window.pdfjsLib) { $('#cvNote').textContent = 'Cover preview isn’t available in this browser; the book will upload without a cover.'; return Promise.resolve(); }
    return pdfjsLib.getDocument(src).promise.then(function (doc) { pdfDoc = doc; f.elements.pages.value = doc.numPages; $('#pgSel').hidden = false; $('#pgOf').textContent = 'of ' + doc.numPages; $('#cvPg').max = doc.numPages; return doc; });
  };
  var pick = function (file) {
    if (!file) return;
    if (!/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') { U.notify.error('Choose a PDF file.'); return; }
    if (file.size > MAX) { U.notify.error('This PDF is ' + size(file.size) + '. The limit is <?= (int) $maxMb ?> MB.'); return; }
    pdfFile = file; $('#fileBox').hidden = true; $('#pfile').hidden = false; $('#pname').textContent = file.name; $('#psize').textContent = size(file.size);
    $('#cvBox').textContent = 'Reading the PDF…';
    file.arrayBuffer().then(function (buf) { return loadPdf({ data: new Uint8Array(buf) }); }).then(function (doc) {
      if (!doc) return; renderCover(1);
      if (!f.elements.title.value) doc.getMetadata().then(function (m) { var t = m && m.info && m.info.Title, a = m && m.info && m.info.Author;
        f.elements.title.value = (t && t.trim().length > 2 ? t.trim() : file.name.replace(/\.pdf$/i, '').replace(/[_-]+/g, ' ')).slice(0, 200); if (a && !f.elements.author.value) f.elements.author.value = a.trim().slice(0, 150); }).catch(function () { f.elements.title.value = file.name.replace(/\.pdf$/i, '').replace(/[_-]+/g, ' ').slice(0, 200); });
    }).catch(function () { U.notify.error('This PDF can’t be opened. It may be damaged or password-protected.'); reset(); });
  };
  var reset = function () { pdfFile = null; pdfDoc = null; coverBlob = null; coverChanged = false; $('#fileBox').hidden = false; $('#pfile').hidden = true; $('#pgSel').hidden = true; $('#cvBox').textContent = 'Cover appears here from page 1'; $('#cvNote').textContent = ''; };
  $('#pdf').onchange = function () { pick(this.files[0]); this.value = ''; };
  $('#pchg').onclick = function () { reset(); $('#pdf').click(); };
  var pd = $('#pdrop'); ['dragenter', 'dragover'].forEach(function (e) { pd.addEventListener(e, function (ev) { ev.preventDefault(); pd.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (e) { pd.addEventListener(e, function (ev) { ev.preventDefault(); pd.classList.remove('over'); }); });
  pd.addEventListener('drop', function (ev) { pick(ev.dataTransfer.files[0]); });

  /* open for upload / edit */
  var open = function (e) {
    f.reset(); reset(); editing = e; f.elements.id.value = e ? e.id : ''; f.elements.pages.value = e ? (e.pages || '') : '';
    $('#ebT').textContent = e ? 'Edit ' + e.title : 'Upload e-book'; $('#ebBtn').textContent = e ? 'Save' : 'Upload'; $('#fileBox').hidden = !!e; $('#prog').hidden = true;
    if (e) {
      ['title', 'author', 'category', 'subject_id', 'description', 'status'].forEach(function (k) { f.elements[k].value = e[k] == null ? '' : e[k]; });
      f.querySelector('input[name=audience][value="' + e.audience + '"]').checked = true; f.elements.allow_download.checked = +e.allow_download === 1;
      var ids = String(e.class_ids || '').split(','); f.querySelectorAll('input[name="class_ids[]"]').forEach(function (c) { c.checked = ids.indexOf(c.value) >= 0; });
      $('#cvBox').innerHTML = '<img src="' + base + '/' + e.id + '/cover?t=' + Date.now() + '" alt="Cover" onerror="this.parentNode.textContent=\'No cover yet\'">';
      loadPdf({ url: base + '/' + e.id + '/file', withCredentials: true }).then(function () { $('#cvNote').textContent = 'Change the page number to make a new cover.'; $('#cvPg').value = 1; }).catch(function () {});
    }
    aud(); openModal('ebModal');
  };
  $('#upBtn').onclick = function () { open(null); };
  document.addEventListener('click', function (ev) { var b = ev.target.closest('[data-edit]'); if (b) open(JSON.parse(b.dataset.edit)); });

  /* save with progress */
  f.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (!editing && !pdfFile) { U.notify.error('Choose the PDF file.'); return; }
    if (!f.elements.title.value.trim()) { U.notify.error('Write the book title.'); f.elements.title.focus(); return; }
    if (f.querySelector('input[name=audience]:checked').value === 'classes' && !f.querySelector('input[name="class_ids[]"]:checked')) { U.notify.error('Tick the classes who can read it.'); return; }
    var fd = new FormData(f), c = csrfField(); if (c) fd.set(c[0], c[1]);
    if (pdfFile) fd.append('file', pdfFile, pdfFile.name);
    if (coverBlob && coverChanged) fd.append('cover', coverBlob, 'cover.jpg');
    var x = new XMLHttpRequest(), btn = $('#ebBtn'); btn.disabled = true; $('#prog').hidden = !pdfFile;
    x.upload.onprogress = function (p) { if (p.lengthComputable) { $('#prog i').style.width = Math.round(p.loaded / p.total * 100) + '%'; btn.textContent = 'Uploading ' + Math.round(p.loaded / p.total * 100) + '%'; } };
    x.onload = function () { var j = {}; try { j = JSON.parse(x.responseText); } catch (e) {} csrfUpdate(j); btn.disabled = false; btn.textContent = editing ? 'Save' : 'Upload';
      if (x.status >= 400 || !j.message) { U.notify.error(j.error || (x.status === 413 ? 'The file is too big for the server.' : 'Not saved. Try again.')); return; }
      U.notify.success(j.message); setTimeout(function () { location.reload(); }, 700); };
    x.onerror = function () { btn.disabled = false; btn.textContent = editing ? 'Save' : 'Upload'; U.notify.error('Upload failed. Check the connection and try again.'); };
    x.open('POST', base); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest'); x.send(fd);
  });
})();
</script>
<?= $this->endSection() ?>
