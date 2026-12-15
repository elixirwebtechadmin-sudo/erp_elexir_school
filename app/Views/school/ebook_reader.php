<?php
$color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title><?= esc($e['title']) ?> · <?= esc($school['name']) ?></title>
<style>
*{box-sizing:border-box}
html,body{margin:0;height:100%;background:#2b2b2e;color:#eee;font:14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.bar{position:fixed;top:0;left:0;right:0;height:56px;display:flex;align-items:center;gap:8px;padding:0 10px;background:#18181b;border-bottom:1px solid #000;z-index:5;box-shadow:0 2px 10px rgba(0,0,0,.4)}
.bar a,.bar button{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-width:38px;height:38px;padding:0 10px;border:0;border-radius:10px;background:transparent;color:#eee;font:inherit;font-weight:600;cursor:pointer;text-decoration:none}
.bar a:hover,.bar button:hover{background:#2f2f35}.bar button:disabled{opacity:.35;cursor:default}
.bar a:focus-visible,.bar button:focus-visible,.bar input:focus-visible{outline:2px solid <?= $color ?>;outline-offset:1px}
.bar svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ttl{flex:1;min-width:0;padding:0 6px}.ttl b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:14.5px}.ttl small{display:block;color:#a1a1aa;font-size:11.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pg{display:flex;align-items:center;gap:4px;font-size:13px;color:#a1a1aa;white-space:nowrap}
.pg input{width:52px;height:32px;border:1px solid #3f3f46;border-radius:8px;background:#27272a;color:#fff;text-align:center;font:inherit;font-weight:700}
.zm{font-size:12px;color:#a1a1aa;min-width:42px;text-align:center}
.sep{width:1px;height:26px;background:#3f3f46;margin:0 2px}
#view{position:absolute;top:56px;left:0;right:0;bottom:0;overflow:auto;-webkit-overflow-scrolling:touch}
#pages{display:flex;flex-direction:column;align-items:center;gap:14px;padding:16px 8px 40px}
.page{position:relative;background:#fff;box-shadow:0 4px 18px rgba(0,0,0,.45);flex:0 0 auto}
.page canvas{display:block;width:100%;height:100%}
.page .n{position:absolute;bottom:-20px;left:0;right:0;text-align:center;font-size:11px;color:#8e8e96}
.msg{position:absolute;inset:56px 0 0;display:grid;place-items:center;text-align:center;padding:20px;color:#a1a1aa}
.msg .spin{width:34px;height:34px;border:3px solid #3f3f46;border-top-color:<?= $color ?>;border-radius:50%;animation:s 1s linear infinite;margin:0 auto 12px}@keyframes s{to{transform:rotate(360deg)}}
.prog{position:fixed;top:56px;left:0;height:3px;background:<?= $color ?>;z-index:6;transition:width .2s}
@media(max-width:640px){.hide-sm{display:none!important}.bar{gap:2px;padding:0 4px}.bar a,.bar button{min-width:34px;padding:0 6px}.pg input{width:44px}}
:fullscreen #view,:-webkit-full-screen #view{background:#2b2b2e}
</style>
</head>
<body>
<header class="bar">
  <a href="<?= esc($back, 'attr') ?>" aria-label="Back" title="Back"><svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg></a>
  <div class="ttl"><b><?= esc($e['title']) ?></b><small><?= esc($e['author'] ?: $school['name']) ?></small></div>
  <button type="button" id="prev" aria-label="Previous page" title="Previous page (←)"><svg viewBox="0 0 24 24"><path d="M18 15l-6-6-6 6"/></svg></button>
  <span class="pg"><input id="pgIn" type="number" min="1" value="1" aria-label="Page number"><span id="pgOf">/ …</span></span>
  <button type="button" id="next" aria-label="Next page" title="Next page (→)"><svg viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg></button>
  <span class="sep hide-sm"></span>
  <button type="button" id="zOut" aria-label="Zoom out" title="Zoom out (−)"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4M8 11h6"/></svg></button>
  <span class="zm hide-sm" id="zLbl">100%</span>
  <button type="button" id="zIn" aria-label="Zoom in" title="Zoom in (+)"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4M8 11h6M11 8v6"/></svg></button>
  <button type="button" id="fit" class="hide-sm" aria-label="Fit width" title="Fit to width"><svg viewBox="0 0 24 24"><path d="M3 12h18M7 8l-4 4 4 4M17 8l4 4-4 4"/></svg></button>
  <button type="button" id="fs" aria-label="Full screen" title="Full screen"><svg viewBox="0 0 24 24"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button>
  <?php if ($download): ?><a href="<?= esc($download, 'attr') ?>" aria-label="Download PDF" title="Download PDF"><svg viewBox="0 0 24 24"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg></a><?php endif ?>
</header>
<div class="prog" id="prog" style="width:0"></div>
<div id="view" tabindex="-1"><div id="pages"></div></div>
<div class="msg" id="msg"><div><div class="spin"></div>Opening the book…</div></div>
<script src="<?= base_url('vendor/pdfjs/pdf.min.js') ?>"></script>
<script>
(function () {
  var $ = function (s) { return document.getElementById(s); }, view = $('view'), box = $('pages'), key = 'ebook-page-<?= (int) $e['id'] ?>';
  if (!window.pdfjsLib) { $('msg').innerHTML = 'This browser can’t show the book.'; return; }
  pdfjsLib.GlobalWorkerOptions.workerSrc = <?= json_encode(base_url('vendor/pdfjs/pdf.worker.min.js')) ?>;
  var doc = null, sizes = [], zoom = 1, fitScale = 1, rendered = {}, tasks = {}, cur = 1, dpr = Math.min(window.devicePixelRatio || 1, 2);
  var task = pdfjsLib.getDocument({ url: <?= json_encode($file) ?>, withCredentials: true, standardFontDataUrl: <?= json_encode(base_url('vendor/pdfjs/standard_fonts/')) ?>, disableAutoFetch: false });
  task.onProgress = function (p) { if (p.total) $('prog').style.width = Math.round(p.loaded / p.total * 100) + '%'; };
  task.promise.then(function (d) {
    doc = d; $('prog').style.width = '0'; $('pgOf').textContent = '/ ' + d.numPages; $('pgIn').max = d.numPages;
    // page sizes: first page now, the rest assumed the same until rendered
    return d.getPage(1).then(function (p) { var v = p.getViewport({ scale: 1 }); for (var i = 1; i <= d.numPages; i++) sizes[i] = { w: v.width, h: v.height }; });
  }).then(function () {
    $('msg').remove(); fit(); build();
    var last = 1; try { last = +localStorage.getItem(key) || 1; } catch (e) {}
    if (last > 1 && last <= doc.numPages) setTimeout(function () { go(last, true); }, 50);
  }).catch(function (e) { $('msg').innerHTML = '<div>This book can’t be opened.<br><small>' + (e && e.name === 'PasswordException' ? 'The PDF is password-protected.' : 'The file may be missing or damaged.') + '</small></div>'; });

  var fit = function () { fitScale = Math.min(view.clientWidth - 16, 920) / sizes[1].w; };   // fit the width, but no wider than a comfortable reading size
  var scale = function () { return fitScale * zoom; };
  var build = function () {
    box.innerHTML = ''; rendered = {}; Object.keys(tasks).forEach(function (k) { tasks[k].cancel(); }); tasks = {};
    for (var i = 1; i <= doc.numPages; i++) { var d = document.createElement('div'); d.className = 'page'; d.dataset.n = i; size(d, i); d.innerHTML = '<span class="n">' + i + '</span>'; box.appendChild(d); io.observe(d); }
    $('zLbl').textContent = Math.round(scale() * 100) + '%';
  };
  var size = function (d, i) { d.style.width = Math.floor(sizes[i].w * scale()) + 'px'; d.style.height = Math.floor(sizes[i].h * scale()) + 'px'; };
  var render = function (d) {
    var n = +d.dataset.n; if (rendered[n] || tasks[n]) return;
    doc.getPage(n).then(function (p) {
      var v1 = p.getViewport({ scale: 1 }); if (Math.abs(v1.width - sizes[n].w) > 1 || Math.abs(v1.height - sizes[n].h) > 1) { sizes[n] = { w: v1.width, h: v1.height }; size(d, n); }
      var v = p.getViewport({ scale: scale() * dpr }), c = document.createElement('canvas'); c.width = Math.floor(v.width); c.height = Math.floor(v.height);
      var t = p.render({ canvasContext: c.getContext('2d'), viewport: v }); tasks[n] = t;
      t.promise.then(function () { delete tasks[n]; rendered[n] = 1; var old = d.querySelector('canvas'); old ? d.replaceChild(c, old) : d.insertBefore(c, d.firstChild); prune(n); }).catch(function () { delete tasks[n]; });
    });
  };
  // keep memory low: drop canvases far from the page being read
  var prune = function (n) { Object.keys(rendered).forEach(function (k) { if (Math.abs(k - cur) > 6) { var d = box.querySelector('.page[data-n="' + k + '"]'), c = d && d.querySelector('canvas'); if (c) c.remove(); delete rendered[k]; } }); };
  var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) render(e.target); }); }, { root: view, rootMargin: '600px 0px' });
  var track = function () {
    var mid = view.scrollTop + view.clientHeight / 3, best = 1;
    box.querySelectorAll('.page').forEach(function (d) { if (d.offsetTop <= mid) best = +d.dataset.n; });
    if (best !== cur) { cur = best; $('pgIn').value = cur; try { localStorage.setItem(key, cur); } catch (e) {} }
    $('prev').disabled = cur <= 1; $('next').disabled = doc && cur >= doc.numPages;
  };
  view.addEventListener('scroll', function () { if (doc) requestAnimationFrame(track); }, { passive: true });
  var go = function (n, instant) { n = Math.max(1, Math.min(doc.numPages, n)); var d = box.querySelector('.page[data-n="' + n + '"]'); if (d) view.scrollTo({ top: d.offsetTop - 12, behavior: instant ? 'auto' : 'smooth' }); cur = n; $('pgIn').value = n; };
  var rezoom = function (z) { if (!doc) return; var page = cur; zoom = Math.max(0.4, Math.min(4, z)); build(); go(page, true); };
  $('prev').onclick = function () { go(cur - 1); }; $('next').onclick = function () { go(cur + 1); };
  $('pgIn').onchange = function () { go(+this.value || 1); };
  $('zIn').onclick = function () { rezoom(zoom * 1.2); }; $('zOut').onclick = function () { rezoom(zoom / 1.2); };
  $('fit').onclick = function () { fit(); rezoom(1); };
  $('fs').onclick = function () { var el = document.documentElement; if (document.fullscreenElement) document.exitFullscreen(); else if (el.requestFullscreen) el.requestFullscreen().catch(function () {}); };
  document.addEventListener('keydown', function (e) { if (!doc || e.target.tagName === 'INPUT') return;
    if (e.key === 'ArrowRight' || e.key === 'PageDown') { e.preventDefault(); go(cur + 1); } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); go(cur - 1); }
    else if (e.key === '+' || e.key === '=') rezoom(zoom * 1.2); else if (e.key === '-') rezoom(zoom / 1.2); });
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { if (doc && zoom === 1) { var p = cur; fit(); build(); go(p, true); } }, 250); });
  view.focus();
})();
</script>
</body>
</html>
