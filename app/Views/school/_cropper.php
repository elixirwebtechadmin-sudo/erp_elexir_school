<?php
/**
 * Shared image cropper (no libraries). Include once per page, then in JS:
 *   EwtCrop.open(file, { title: 'Crop photo', shape: 'circle' | 'square', size: 512, ratio: 1 })
 *     .then(function (blob) { … })     // blob is a PNG; null if cancelled
 * ratio = width / height of the saved image (1 for logos and photos, 3 for signatures).
 */
?>
<style>
.crop-stage{position:relative;width:min(340px,78vw);margin:0 auto;border-radius:18px;overflow:hidden;background:repeating-conic-gradient(#eee 0 25%,#fff 0 50%) 50%/20px 20px;touch-action:none;cursor:grab}
.crop-stage:active{cursor:grabbing}
.crop-stage canvas{width:100%;height:100%;display:block}
.crop-stage .mask{position:absolute;inset:0;pointer-events:none;box-shadow:inset 0 0 0 2px rgba(255,255,255,.9)}
.crop-stage.circle .mask{border-radius:50%;box-shadow:0 0 0 999px rgba(0,0,0,.45),inset 0 0 0 2px #fff}
</style>
<div class="modal" id="ewtCropModal" role="dialog" aria-modal="true" aria-labelledby="ewtCropTitle">
  <div class="sheet" style="max-width:440px">
    <div class="sheet-head"><h2 id="ewtCropTitle">Crop</h2><button type="button" class="act" data-crop-cancel aria-label="Close">✕</button></div>
    <div class="crop-stage" id="ewtCropStage"><canvas id="ewtCropCanvas" aria-label="Drag to move the picture"></canvas><span class="mask"></span></div>
    <div style="display:flex;align-items:center;gap:10px">
      <span class="small muted">Zoom</span><input type="range" id="ewtCropZoom" min="1" max="4" step="0.01" value="1" style="flex:1" aria-label="Zoom">
      <button type="button" class="btn btn-ghost btn-sm" id="ewtCropRotate" title="Rotate">↻ Rotate</button>
    </div>
    <div class="small muted" style="text-align:center">Drag to place the picture. Scroll or use the slider to zoom.</div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-crop-cancel>Cancel</button><button type="button" class="btn btn-brand" id="ewtCropUse">Use this</button></div>
  </div>
</div>
<script>
window.EwtCrop = (function () {
  var $ = function (s) { return document.getElementById(s); };
  var modal = $('ewtCropModal'), stage = $('ewtCropStage'), canvas = $('ewtCropCanvas'), ctx = canvas.getContext('2d');
  var img, opt, scale = 1, base = 1, rot = 0, ox = 0, oy = 0, drag = null, done = null;
  function dims() { return rot % 180 ? { w: img.height, h: img.width } : { w: img.width, h: img.height }; }
  function reset() { var d = dims(); base = Math.max(canvas.width / d.w, canvas.height / d.h); scale = 1; $('ewtCropZoom').value = 1; ox = oy = 0; draw(); }
  function clamp() { var d = dims(), s = base * scale, mx = Math.max(0, (d.w * s - canvas.width) / 2), my = Math.max(0, (d.h * s - canvas.height) / 2); ox = Math.max(-mx, Math.min(mx, ox)); oy = Math.max(-my, Math.min(my, oy)); }
  function paint(c, w, h, bg) {
    var k = w / canvas.width, s = base * scale * k;
    c.save(); c.clearRect(0, 0, w, h); if (bg) { c.fillStyle = bg; c.fillRect(0, 0, w, h); }
    c.translate(w / 2 + ox * k, h / 2 + oy * k); c.rotate(rot * Math.PI / 180);
    c.drawImage(img, -img.width * s / 2, -img.height * s / 2, img.width * s, img.height * s); c.restore();
  }
  function draw() { clamp(); paint(ctx, canvas.width, canvas.height, '#FFFFFF'); }
  function close(v) { modal.classList.remove('open'); if (done) { var d = done; done = null; d(v); } }
  $('ewtCropZoom').oninput = function () { scale = +this.value; draw(); };
  $('ewtCropRotate').onclick = function () { rot = (rot + 90) % 360; reset(); };
  modal.querySelectorAll('[data-crop-cancel]').forEach(function (b) { b.onclick = function () { close(null); }; });
  modal.addEventListener('click', function (e) { if (e.target === modal) close(null); });
  function pt(e) { var r = stage.getBoundingClientRect(); return { x: (e.clientX - r.left) * canvas.width / r.width, y: (e.clientY - r.top) * canvas.height / r.height }; }
  stage.addEventListener('pointerdown', function (e) { drag = { p: pt(e), ox: ox, oy: oy }; stage.setPointerCapture(e.pointerId); });
  stage.addEventListener('pointermove', function (e) { if (!drag) return; var p = pt(e); ox = drag.ox + p.x - drag.p.x; oy = drag.oy + p.y - drag.p.y; draw(); });
  stage.addEventListener('pointerup', function () { drag = null; });
  stage.addEventListener('wheel', function (e) { e.preventDefault(); scale = Math.max(1, Math.min(4, scale - e.deltaY * 0.0015)); $('ewtCropZoom').value = scale; draw(); }, { passive: false });
  $('ewtCropUse').onclick = function () {
    var W = opt.size, H = Math.round(opt.size / opt.ratio), out = document.createElement('canvas'); out.width = W; out.height = H;
    paint(out.getContext('2d'), W, H, opt.ratio === 1 ? '#FFFFFF' : null);
    out.toBlob(function (b) { close(b); }, 'image/png');
  };
  return {
    open: function (file, o) {
      opt = Object.assign({ title: 'Crop', shape: 'square', size: 512, ratio: 1 }, o || {});
      return new Promise(function (resolve, reject) {
        if (!/^image\/(png|jpe?g|webp)$/.test(file.type)) { reject(new Error('Choose a PNG, JPG or WEBP image.')); return; }
        if (file.size > 8 * 1024 * 1024) { reject(new Error('That image is too large (over 8 MB).')); return; }
        var r = new FileReader();
        r.onload = function () {
          var i = new Image();
          i.onload = function () {
            img = i; rot = 0; canvas.width = 640; canvas.height = Math.round(640 / opt.ratio);
            stage.style.aspectRatio = opt.ratio; stage.classList.toggle('circle', opt.shape === 'circle');
            $('ewtCropTitle').textContent = opt.title; reset(); done = resolve; modal.classList.add('open');
          };
          i.onerror = function () { reject(new Error('This image could not be opened.')); };
          i.src = r.result;
        };
        r.readAsDataURL(file);
      });
    },
    /** put a blob into a real <input type=file> so the form uploads it */
    toInput: function (blob, input, name) { var dt = new DataTransfer(); dt.items.add(new File([blob], name || 'image.png', { type: 'image/png' })); input.files = dt.files; }
  };
})();
</script>
