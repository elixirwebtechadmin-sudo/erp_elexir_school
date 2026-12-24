<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.sp-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.sp-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.sp-bar .chk{display:inline-flex;gap:7px;align-items:center;font-size:13.5px;margin-left:auto}.sp-bar .chk input{width:17px;height:17px}
.sp-info{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.sp-info span{background:var(--surface-2);border-radius:99px;padding:5px 12px;font-size:12.5px;font-weight:600}
.sp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(132px,1fr));gap:12px}
.sp-card{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:10px;display:flex;flex-direction:column;gap:7px;text-align:center;position:relative}
.sp-card.cur{outline:2.5px solid var(--brand,#7a4f00);outline-offset:1px}
.sp-ph{aspect-ratio:5/6;border-radius:12px;overflow:hidden;background:var(--surface-2);display:grid;place-items:center;cursor:pointer;border:0;padding:0;width:100%}
.sp-ph img{width:100%;height:100%;object-fit:cover;display:block}.sp-ph .in{font-size:26px;font-weight:900;color:var(--muted)}.sp-ph .add{display:block;font-size:12px;color:var(--muted);font-weight:700;margin-top:2px}
.sp-card b{font-size:13px;line-height:1.25}.sp-card small{color:var(--muted);font-size:11.5px}
.sp-card .acts{display:flex;gap:5px;justify-content:center;flex-wrap:wrap}.sp-card .acts button{border:1px solid var(--line);background:var(--surface);border-radius:9px;padding:4px 9px;font:inherit;font-size:12px;font-weight:700;cursor:pointer;color:var(--ink)}
.sp-card .acts button.x{color:var(--c-red)}
.sp-miss{position:absolute;top:8px;right:8px;background:var(--c-orange);color:#fff;border-radius:99px;font-size:10px;font-weight:800;padding:2px 7px}
/* cropper */
.cr-bg{position:fixed;inset:0;background:rgba(15,10,5,.72);z-index:100;display:grid;place-items:center;padding:12px}
.cr{background:var(--surface);border-radius:22px;padding:16px;width:min(440px,100%);display:grid;gap:12px;max-height:100vh;overflow:auto}
.cr h3{margin:0;font-size:16px}.cr p{margin:0;font-size:12.5px;color:var(--muted)}
.cr-stage{position:relative;width:100%;aspect-ratio:5/6;border-radius:14px;overflow:hidden;background:#222;touch-action:none;cursor:grab;user-select:none}
.cr-stage:active{cursor:grabbing}.cr-stage canvas{width:100%;height:100%;display:block}
.cr-stage .guide{position:absolute;inset:0;pointer-events:none;background:radial-gradient(ellipse 34% 30% at 50% 40%,transparent 98%,rgba(255,255,255,.55) 99%,transparent 100%)}
.cr-row{display:flex;gap:10px;align-items:center}.cr-row input[type=range]{flex:1;accent-color:var(--brand,#7a4f00)}
.cr-row button{border:1px solid var(--line);background:var(--surface);border-radius:10px;padding:8px 12px;font:inherit;font-weight:700;cursor:pointer;color:var(--ink)}
.cr-row button#save{background:var(--brand,#7a4f00);color:#fff;border-color:transparent;padding:8px 16px}
[hidden]{display:none!important}
</style>
<?php $stu = $kind === 'students'; ?>
<section class="page-head">
  <div><h1><?= $stu ? 'Student photos' : 'Staff photos' ?></h1><p><?= $stu ? 'Choose the class and section.' : 'All active staff, or one department.' ?> For each photo choose <b>Crop</b> (pick or take a photo, then move and zoom it into the frame) or <b>Direct upload</b> (the file is used as it is, fitted to the frame automatically – best for ready passport photos). Photos are saved in passport shape for ID cards<?= $stu ? ', report cards and hall tickets' : ' and salary slips' ?>.</p></div>
</section>
<div class="sp-bar">
  <?php if ($stu): ?>
  <select id="fSec" aria-label="Class and section"><option value="">— Class &amp; section —</option><?php $last = null; foreach ($groups as $g): if ($last !== $g['class_id']): echo $last !== null ? '</optgroup>' : ''; ?><optgroup label="<?= esc($g['class_name'], 'attr') ?>"><?php $last = $g['class_id']; endif ?><option value="<?= $g['id'] ?>"><?= esc($g['label']) ?></option><?php endforeach; echo $last !== null ? '</optgroup>' : '' ?></select>
  <?php else: ?>
  <select id="fSec" aria-label="Department"><option value="">All staff</option><?php foreach ($groups as $g): ?><option value="<?= esc($g['id'], 'attr') ?>"><?= esc($g['label']) ?></option><?php endforeach ?></select>
  <?php endif ?>
  <select id="fShow" aria-label="Show"><option value=""><?= $stu ? 'All students' : 'Everyone' ?></option><option value="missing">Without photo</option><option value="have">With photo</option></select>
  <?php if ($canEdit): ?><label class="chk"><input type="checkbox" id="fNext" checked> After saving, go to the next <?= $stu ? 'student' : 'person' ?> without a photo</label><?php endif ?>
</div>
<div class="sp-info" id="spInfo"></div>
<div class="sp-grid" id="spGrid"><div class="iv-empty" style="grid-column:1/-1"><?= $stu ? 'Choose the class and section.' : 'Loading…' ?></div></div>
<input type="file" id="pick" accept="image/*" hidden>
<input type="file" id="cam" accept="image/*" capture="environment" hidden>
<input type="file" id="direct" accept="image/jpeg,image/png,image/webp" hidden>

<div class="cr-bg" id="cr" hidden role="dialog" aria-modal="true" aria-labelledby="crT">
  <div class="cr">
    <h3 id="crT">Crop photo</h3>
    <p>Drag to move, use the slider (or pinch / mouse wheel) to zoom. Keep the face inside the oval.</p>
    <div class="cr-stage" id="stage"><canvas id="cv" width="500" height="600"></canvas><span class="guide"></span></div>
    <div class="cr-row"><span aria-hidden="true">−</span><input type="range" id="zoom" min="1" max="4" step="0.01" value="1" aria-label="Zoom"><span aria-hidden="true">+</span></div>
    <div class="cr-row" style="justify-content:space-between;flex-wrap:wrap">
      <span style="display:flex;gap:8px"><button type="button" id="rot">⟳ Rotate</button><button type="button" id="other">Other photo</button></span>
      <span style="display:flex;gap:8px"><button type="button" id="cancel">Cancel</button><button type="button" class="btn btn-brand" id="save">Save photo</button></span>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . ($stu ? '/students/photos' : '/staff/photos')) ?>, CAN = <?= $J($canEdit) ?>, STU = <?= $J($stu) ?>, $ = function (s) { return document.querySelector(s); };
  var rows = [], cur = null;
  function initials(n) { return n.split(/\s+/).slice(0, 2).map(function (w) { return w[0] || ''; }).join('').toUpperCase(); }
  function draw() {
    var show = $('#fShow').value, list = rows.filter(function (r) { return !show || (show === 'missing' ? !r.photo : !!r.photo); });
    var have = rows.filter(function (r) { return r.photo; }).length;
    $('#spInfo').innerHTML = rows.length ? '<span>' + rows.length + (STU ? ' students' : ' staff') + '</span><span style="color:var(--c-green)">' + have + ' with photo</span>' + (rows.length - have ? '<span style="color:var(--c-orange)">' + (rows.length - have) + ' without photo</span>' : '<span style="color:var(--c-green)">All done ✓</span>') : '';
    $('#spGrid').innerHTML = list.length ? list.map(function (r) {
      return '<div class="sp-card' + (cur && cur.id === r.id ? ' cur' : '') + '" data-id="' + r.id + '">' + (!r.photo ? '<span class="sp-miss">No photo</span>' : '') +
        '<button type="button" class="sp-ph" data-act="pick" aria-label="' + (r.photo ? 'Change' : 'Add') + ' photo of ' + esc(r.name) + '">' + (r.photo ? '<img src="' + esc(r.photo) + '" alt="" loading="lazy">' : '<span><span class="in">' + esc(initials(r.name)) + '</span>' + (CAN ? '<span class="add">+ Add photo</span>' : '') + '</span>') + '</button>' +
        '<b>' + esc(r.name) + '</b><small>' + esc(r.sub || '') + '</small>' +
        (CAN ? '<span class="acts"><button type="button" data-act="pick" title="Pick a photo and crop it">✂ Crop</button><button type="button" data-act="direct" title="Upload the file as it is">⬆ Direct</button><button type="button" data-act="cam" title="Take a photo and crop it" aria-label="Camera">📷</button>' + (r.photo ? '<button type="button" class="x" data-act="del" aria-label="Remove photo">✕</button>' : '') + '</span>' : '') + '</div>';
    }).join('') : '<div class="iv-empty" style="grid-column:1/-1">' + (rows.length ? 'Nobody in this list.' : (STU && !$('#fSec').value ? 'Choose the class and section.' : 'Nobody here.')) + '</div>';
  }
  function load() {
    var s = $('#fSec').value, u = new URL(location.href); u.searchParams.set('group', s); history.replaceState(null, '', u);
    if (!s && STU) { rows = []; return draw(); }
    fetch(BASE + '/list?group=' + encodeURIComponent(s), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { rows = j.rows || []; draw(); });
  }
  $('#fSec').onchange = load; $('#fShow').onchange = draw;
  $('#spGrid').addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]'); if (!b || !CAN) return;
    var id = +b.closest('[data-id]').dataset.id; cur = rows.filter(function (r) { return r.id == id; })[0];
    if (b.dataset.act === 'pick') $('#pick').click();
    else if (b.dataset.act === 'cam') $('#cam').click();
    else if (b.dataset.act === 'direct') $('#direct').click();
    else if (b.dataset.act === 'del') U.confirm({ title: 'Remove the photo of ' + cur.name + '?', confirmText: 'Remove', danger: true }).then(function (ok) {
      if (ok) ewtPost(BASE + '/' + cur.id + '/remove', {}).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); cur.photo = null; draw(); });
    });
  });

  /* ---------- cropper: the photo is drawn on a 500×600 canvas; drag = move, slider / wheel / pinch = zoom, rotate 90° ---------- */
  var cv = $('#cv'), cx = cv.getContext('2d'), img = null, rot = 0, z = 1, ox = 0, oy = 0, base = 1;
  function dims() { var r = rot % 180 !== 0; return { w: r ? img.height : img.width, h: r ? img.width : img.height }; }
  function clamp() {   // the photo always covers the whole frame
    var d = dims(), s = base * z, w = d.w * s, h = d.h * s;
    ox = Math.min(0, Math.max(cv.width - w, ox)); oy = Math.min(0, Math.max(cv.height - h, oy));
  }
  function render() {
    var d = dims(), s = base * z;
    cx.fillStyle = '#fff'; cx.fillRect(0, 0, cv.width, cv.height);
    cx.save(); cx.translate(ox + d.w * s / 2, oy + d.h * s / 2); cx.rotate(rot * Math.PI / 180); cx.scale(s, s);
    cx.drawImage(img, -img.width / 2, -img.height / 2); cx.restore();
  }
  function fit() { var d = dims(); base = Math.max(cv.width / d.w, cv.height / d.h); z = 1; $('#zoom').value = 1; ox = (cv.width - d.w * base) / 2; oy = (cv.height - d.h * base) / 2; render(); }
  function zoomTo(nz, px, py) {   // keep the point under the finger / mouse still
    nz = Math.max(1, Math.min(4, nz)); px = px == null ? cv.width / 2 : px; py = py == null ? cv.height / 2 : py;
    var k = nz / z; ox = px - (px - ox) * k; oy = py - (py - oy) * k; z = nz; $('#zoom').value = z; clamp(); render();
  }
  function open(file) {
    if (!file) return;
    if (!/^image\//.test(file.type)) return U.notify.error('Choose a photo (JPG, PNG or WebP).');
    if (file.size > 25 * 1024 * 1024) return U.notify.error('This photo is too large.');
    var url = URL.createObjectURL(file), im = new Image();
    im.onload = function () { img = im; rot = 0; $('#crT').textContent = 'Photo of ' + cur.name; $('#cr').hidden = false; fit(); URL.revokeObjectURL(url); };
    im.onerror = function () { U.notify.error('This photo cannot be opened. Try a JPG or PNG.'); URL.revokeObjectURL(url); };
    im.src = url;
  }
  $('#pick').onchange = function () { open(this.files[0]); this.value = ''; };
  $('#cam').onchange = function () { open(this.files[0]); this.value = ''; };
  $('#zoom').oninput = function () { zoomTo(+this.value); };
  $('#rot').onclick = function () { rot = (rot + 90) % 360; fit(); };
  $('#other').onclick = function () { $('#pick').click(); };
  $('#cancel').onclick = function () { $('#cr').hidden = true; };
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !$('#cr').hidden) $('#cr').hidden = true; });
  var st = $('#stage'), pts = {}, last = null, pinch = null;
  function pos(e) { var r = cv.getBoundingClientRect(); return { x: (e.clientX - r.left) * cv.width / r.width, y: (e.clientY - r.top) * cv.height / r.height }; }
  st.addEventListener('pointerdown', function (e) { st.setPointerCapture(e.pointerId); pts[e.pointerId] = pos(e); last = pos(e); });
  st.addEventListener('pointermove', function (e) {
    if (!pts[e.pointerId] || !img) return;
    pts[e.pointerId] = pos(e);
    var ids = Object.keys(pts);
    if (ids.length === 2) {   // pinch
      var a = pts[ids[0]], b = pts[ids[1]], d = Math.hypot(a.x - b.x, a.y - b.y);
      if (pinch) zoomTo(z * d / pinch, (a.x + b.x) / 2, (a.y + b.y) / 2);
      pinch = d; return;
    }
    var p = pos(e); ox += p.x - last.x; oy += p.y - last.y; last = p; clamp(); render();
  });
  function up(e) { delete pts[e.pointerId]; pinch = null; var k = Object.keys(pts); last = k.length ? pts[k[0]] : null; }
  st.addEventListener('pointerup', up); st.addEventListener('pointercancel', up);
  st.addEventListener('wheel', function (e) { e.preventDefault(); var p = pos(e); zoomTo(z * (e.deltaY < 0 ? 1.08 : 1 / 1.08), p.x, p.y); }, { passive: false });
  /** send a photo (cropped canvas or the original file); then, if ticked, move to the next one without a photo using the same way */
  function send(file, how, btn) {
    btn && (btn.disabled = true);
    var fd = new FormData(); fd.append('photo', file, file.name || 'photo.jpg');
    return ewtPost(BASE + '/' + cur.id, fd).then(function (j) {
      btn && (btn.disabled = false);
      if (j.error) return U.notify.error(j.error);
      U.notify.success(j.message); cur.photo = j.photo; $('#cr').hidden = true;
      var nxt = $('#fNext') && $('#fNext').checked ? rows.filter(function (r) { return !r.photo; })[0] : null;
      cur = nxt || cur; draw();
      if (nxt) { var el = document.querySelector('[data-id="' + nxt.id + '"]'); el && el.scrollIntoView({ block: 'center', behavior: 'smooth' }); setTimeout(function () { $(how === 'direct' ? '#direct' : '#pick').click(); }, 350); }
    }).catch(function () { btn && (btn.disabled = false); U.notify.error('Upload failed. Check the connection.'); });
  }
  $('#direct').onchange = function () {
    var f = this.files[0]; this.value = '';
    if (!f) return;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) return U.notify.error('Choose a JPG, PNG or WebP photo.');
    if (f.size > 8 * 1024 * 1024) return U.notify.error('The photo is too large (8 MB at most). Use Crop instead – it makes the file small.');
    send(f, 'direct');
  };
  $('#save').onclick = function () {
    var b = this;
    cv.toBlob(function (blob) { send(new File([blob], 'photo.jpg', { type: 'image/jpeg' }), 'crop', b); }, 'image/jpeg', 0.9);
  };
  var q = new URLSearchParams(location.search).get('group'); if (q) { $('#fSec').value = q; }
  load();
})();
</script>
<?= $this->endSection() ?>
