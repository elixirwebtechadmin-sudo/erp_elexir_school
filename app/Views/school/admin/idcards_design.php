<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $st = $kind === 'student'; ?>
<?= view('school/admin/_inv') ?>
<style>
.dz{display:grid;grid-template-columns:minmax(0,380px) minmax(0,1fr);gap:16px;align-items:start}
@media (max-width:1000px){.dz{grid-template-columns:minmax(0,1fr)}}
.dz-form{display:grid;gap:12px}
.dz-form .field{margin:0}.dz-lbl{font-size:13px;font-weight:700;margin:0 0 6px}
.dz-two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px}.dz>*,.dz-form>*{min-width:0}.dz .iv-seg{flex-wrap:wrap;max-width:100%}@media (max-width:560px){.dz-two{grid-template-columns:minmax(0,1fr)}.dz-prev{position:static}.dz-prev iframe{height:480px}}
.dz-col{display:flex;gap:8px;align-items:center}.dz-col input[type=color]{width:46px;height:38px;padding:2px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface)}
.dz-fl{display:flex;flex-wrap:wrap;gap:6px}.dz-fl label{display:inline-flex;gap:6px;align-items:center;border:1px solid var(--line);border-radius:99px;padding:5px 11px;font-size:13px;cursor:pointer;margin:0}
.dz-fl label:has(input:checked){border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 9%,transparent);font-weight:700}
.dz-fl input,.dz-chk input{width:16px!important;height:16px!important;min-height:0!important;margin:0!important;padding:0!important}
.dz-chk{display:flex;gap:8px;align-items:center;font-size:13.5px;cursor:pointer;margin:0}
.dz-prev{position:sticky;top:12px;background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:10px;display:grid;gap:8px}
.dz-prev iframe{width:100%;height:560px;border:0;border-radius:12px;background:#e9e6e1}
.dz-sign{display:flex;gap:10px;align-items:center}.dz-sign img{height:40px;max-width:140px;object-fit:contain;background:#fff;border:1px solid var(--line);border-radius:8px;padding:3px}
</style>
<section class="page-head">
  <div><h1><?= $st ? 'Student' : 'Staff' ?> ID card design</h1><p>Changes show in the preview straight away<?= $st ? ' – one transport card and one regular card from your students' : '' ?>. Save when it looks right.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/idcards/' . ($st ? 'students' : 'staff'), 'attr') ?>">Back to <?= $st ? 'student' : 'staff' ?> ID cards</a></div>
</section>
<div class="dz">
  <form class="card dz-form" id="dzForm" novalidate>
    <div><div class="dz-lbl">Card shape</div><div class="iv-seg"><label><input type="radio" name="orientation" value="portrait"<?= $s['orientation'] === 'portrait' ? ' checked' : '' ?>>Portrait (tall)</label><label><input type="radio" name="orientation" value="landscape"<?= $s['orientation'] === 'landscape' ? ' checked' : '' ?>>Landscape (wide)</label></div></div>
    <div class="dz-two">
      <div class="field"><label for="c1"><?= $st ? 'Regular card colour' : 'Card colour' ?></label><div class="dz-col"><input type="color" id="c1" name="color" value="<?= esc($s['color'], 'attr') ?>"><input name="<?= $st ? 'regular_label' : 'staff_label' ?>" value="<?= esc($st ? $s['regular_label'] : $s['staff_label'], 'attr') ?>" maxlength="20" aria-label="Label on the card"></div></div>
      <?php if ($st): ?><div class="field"><label for="c2">Transport card colour</label><div class="dz-col"><input type="color" id="c2" name="transport_color" value="<?= esc($s['transport_color'], 'attr') ?>"><input name="transport_label" value="<?= esc($s['transport_label'], 'attr') ?>" maxlength="20" aria-label="Label on transport cards"></div></div><?php endif ?>
    </div>
    <div class="field"><label>Details on the front</label><div class="dz-fl"><?php foreach ($fields as $k => $l): ?><label><input type="checkbox" name="fields[]" value="<?= $k ?>"<?= in_array($k, $s['fields'], true) ? ' checked' : '' ?>><?= esc($l) ?></label><?php endforeach ?></div>
      <small class="iv-muted iv-small">Fewer details = bigger, clearer text. Phone numbers appear only for staff allowed to see them.</small></div>
    <div class="dz-two">
      <div class="field"><label for="ps">Photo</label><select id="ps" name="photo_shape"><?php foreach (['rounded' => 'Rounded', 'circle' => 'Circle', 'square' => 'Square'] as $k => $l): ?><option value="<?= $k ?>"<?= $s['photo_shape'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="va">Validity line</label><input id="va" name="validity" value="<?= esc($s['validity'], 'attr') ?>" maxlength="40" placeholder="<?= $st ? 'Session ' . esc($session['label'] ?? '') : 'Valid till 31-03-2027' ?>"></div>
    </div>
    <?php if ($st): ?><label class="dz-chk"><input type="checkbox" name="show_route" value="1"<?= $s['show_route'] ? ' checked' : '' ?>> Show bus, stop and timings on transport cards</label><?php endif ?>
    <label class="dz-chk"><input type="checkbox" name="barcode" value="1"<?= $s['barcode'] ? ' checked' : '' ?>> Barcode of the <?= $st ? 'admission' : 'employee' ?> number (for library / attendance scanners)</label>
    <label class="dz-chk"><input type="checkbox" name="back" value="1"<?= $s['back'] ? ' checked' : '' ?>> Print the back side</label>
    <div class="field"><label for="bt">Back side text</label><textarea id="bt" name="back_text" rows="3" maxlength="300"><?= esc($s['back_text']) ?></textarea></div>
    <div class="dz-two">
      <div class="field"><label for="em">Emergency number</label><input id="em" name="emergency" value="<?= esc($s['emergency'], 'attr') ?>" maxlength="40"></div>
      <div class="field"><label for="sl">Signature of</label><input id="sl" name="sign_label" value="<?= esc($s['sign_label'], 'attr') ?>" maxlength="40"></div>
    </div>
    <div class="field"><label for="sig">Signature image (PNG with a clear background looks best)</label>
      <div class="dz-sign"><?php if ($s['signature_url']): ?><img src="<?= esc(base_url($s['signature_url']), 'attr') ?>" alt="Current signature"><label class="dz-chk"><input type="checkbox" name="remove_signature" value="1"> Remove</label><?php endif ?></div>
      <input type="file" id="sig" name="signature" accept="image/png,image/jpeg,image/webp"></div>
    <div style="display:flex;justify-content:flex-end"><button type="submit" class="btn btn-brand" id="dzSave">Save design</button></div>
  </form>
  <section class="dz-prev"><b>Preview</b><iframe id="dzPrev" title="ID card preview" src="<?= esc($base . '/idcards/print/' . $kind . '?sample=1', 'attr') ?>"></iframe><small class="iv-muted iv-small">The preview uses your own <?= $st ? 'students' : 'staff' ?>. Printed size: <span id="dzSize"></span>.</small></section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('dzForm'), fr = document.getElementById('dzPrev'), URL0 = <?= $J($base . '/idcards/print/' . $kind . '?sample=1') ?>, SAVE = <?= $J($base . '/idcards/design/' . $kind) ?>, t;
  function draft() {
    var o = { fields: [] };
    new FormData(f).forEach(function (v, k) { if (k === 'fields[]') o.fields.push(v); else if (k !== 'signature') o[k] = v; });
    return o;
  }
  function size() { document.getElementById('dzSize').textContent = f.orientation.value === 'landscape' ? '86 × 54 mm, 10 per A4' : '54 × 86 mm, 9 per A4'; }
  function refresh() {
    clearTimeout(t);
    t = setTimeout(function () {
      var b = btoa(unescape(encodeURIComponent(JSON.stringify(draft())))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
      fr.src = URL0 + '&draft=' + b; size();
    }, 300);
  }
  f.addEventListener('input', refresh); f.addEventListener('change', refresh); size();
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(f), b = document.getElementById('dzSave'); b.disabled = true;
    ['back', 'barcode', 'show_route'].forEach(function (k) { if (!fd.has(k)) fd.append(k, ''); });
    ewtPost(SAVE, fd).then(function (j) { b.disabled = false; if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); setTimeout(function () { location.reload(); }, 600); })
      .catch(function () { b.disabled = false; EwtUI.notify.error('Could not save.'); });
  });
})();
</script>
<?= $this->endSection() ?>
