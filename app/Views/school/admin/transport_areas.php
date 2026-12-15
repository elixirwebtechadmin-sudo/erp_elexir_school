<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.ms-grid{display:grid;grid-template-columns:minmax(0,380px) minmax(0,1fr);gap:22px;align-items:start}@media(max-width:1100px){.ms-grid{grid-template-columns:minmax(0,1fr)}}
.ar{width:100%;border-collapse:collapse;font-size:13.5px}
.ar th,.ar td{padding:10px 12px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
.ar th{font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);background:var(--surface-2)}
.ar td.n,.ar th.n{text-align:right}
.ra{display:flex;gap:4px;justify-content:flex-end}
.locbtns{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.locbtns button{min-height:32px;font-size:12px;padding:0 10px}
@media(max-width:640px){.ar .hm{display:none}}
</style>
<section class="page-head">
  <div><h1>Transport areas</h1><p>The places students are picked up from. A location is optional; it opens the area on the map.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/area-fees', 'attr') ?>"><?= ic('rupee') ?>Area fees</a></div>
</section>
<div class="ms-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2 id="arTitle">Add area</h2></div>
    <form method="post" id="arForm" action="<?= esc($base . '/transport/areas', 'attr') ?>">
      <?= csrf_field() ?><input type="hidden" name="id" value="">
      <div class="field"><label for="arName">Area name</label><input id="arName" name="name" maxlength="80" required placeholder="e.g. Kothrud Depot"></div>
      <div class="field" style="margin-top:10px"><label for="arLoc">Location <small class="muted">(optional)</small></label><input id="arLoc" name="location" placeholder="18.5074, 73.8077 or a Google Maps link" autocomplete="off">
        <div class="locbtns"><button type="button" class="btn btn-ghost" id="here"><?= ic('pin', 'width:14px;height:14px') ?>Use my current location</button><button type="button" class="btn btn-ghost" id="look">Find on Google Maps</button></div>
        <small class="muted" style="display:block;margin-top:6px">On Google Maps, long-press the spot and copy the numbers shown, or copy the page link, and paste here.</small></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px"><button class="btn btn-brand" type="submit"><?= ic('check') ?><span id="arBtn">Add area</span></button><button class="btn btn-ghost" type="button" id="arCancel" style="display:none">Cancel edit</button></div>
    </form>
  </section>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('pin') ?></span><h2>Areas<small><?= count($areas) ?> areas · fee and students for the current session</small></h2>
      <input type="search" id="find" placeholder="Find an area…" aria-label="Find an area" style="margin-left:auto;min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink)"></div>
    <?php if (! $areas): ?><p class="muted">No areas yet.</p><?php else: ?>
    <div style="overflow-x:auto"><table class="ar"><thead><tr><th>Area</th><th class="n">Monthly fee</th><th class="n">Students</th><th class="n hm">Bus trips</th><th class="hm">Location</th><th></th></tr></thead><tbody>
    <?php foreach ($areas as $a): $has = $a['latitude'] !== null; ?>
      <tr data-q="<?= esc(mb_strtolower($a['name']), 'attr') ?>"><td><b><?= esc($a['name']) ?></b></td>
        <td class="n"><?= $a['amount'] ? inr($a['amount']) : '<a class="linkbtn small" href="' . esc($base . '/transport/area-fees', 'attr') . '">Set fee</a>' ?></td>
        <td class="n"><?= (int) $a['students'] ?></td><td class="n hm"><?= (int) $a['trips'] ?></td>
        <td class="hm"><?php if ($has): ?><a class="linkbtn small" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= rawurlencode($a['latitude'] . ',' . $a['longitude']) ?>"><?= ic('pin', 'width:13px;height:13px') ?> Map</a><?php else: ?><span class="muted small">—</span><?php endif ?></td>
        <td><div class="ra">
          <button type="button" class="act" data-edit='<?= esc(json_encode(['id' => (int) $a['id'], 'name' => $a['name'], 'loc' => $has ? (float) $a['latitude'] . ', ' . (float) $a['longitude'] : '']), 'attr') ?>' title="Edit" aria-label="Edit <?= esc($a['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
          <form method="post" action="<?= esc($base . '/transport/areas/' . $a['id'] . '/delete', 'attr') ?>" data-confirm="An area used by students or their bills can’t be deleted." data-confirm-title="Delete <?= esc($a['name'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($a['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form>
        </div></td></tr>
    <?php endforeach ?>
    </tbody></table></div>
    <?php endif ?>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('arForm'), cancel = document.getElementById('arCancel');
  cancel.onclick = function () { f.reset(); f.elements.id.value = ''; document.getElementById('arTitle').textContent = 'Add area'; document.getElementById('arBtn').textContent = 'Add area'; cancel.style.display = 'none'; };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-edit]'); if (!b) return;
    var a = JSON.parse(b.dataset.edit); f.elements.id.value = a.id; f.elements.name.value = a.name; f.elements.location.value = a.loc;
    document.getElementById('arTitle').textContent = 'Edit ' + a.name; document.getElementById('arBtn').textContent = 'Save changes'; cancel.style.display = '';
    f.scrollIntoView({ behavior: 'smooth', block: 'start' }); f.elements.name.focus();
  });
  document.getElementById('here').onclick = function () {
    if (!navigator.geolocation) { EwtUI.notify.error('This browser can’t share location.'); return; }
    EwtUI.notify.info('Getting your location…');
    navigator.geolocation.getCurrentPosition(function (p) { f.elements.location.value = p.coords.latitude.toFixed(6) + ', ' + p.coords.longitude.toFixed(6); EwtUI.notify.success('Location filled in.'); },
      function () { EwtUI.notify.error('Location not available. Allow location for this site, or paste it from Google Maps.'); }, { enableHighAccuracy: true, timeout: 15000 });
  };
  document.getElementById('look').onclick = function () { var n = f.elements.name.value.trim(); window.open('https://www.google.com/maps/search/' + encodeURIComponent(n || ''), '_blank', 'noopener'); };
  document.getElementById('find').addEventListener('input', function () { var q = this.value.trim().toLowerCase(); document.querySelectorAll('.ar tbody tr').forEach(function (r) { r.style.display = !q || r.dataset.q.indexOf(q) > -1 ? '' : 'none'; }); });
})();
</script>
<?= $this->endSection() ?>
