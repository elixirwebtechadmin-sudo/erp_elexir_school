<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$hm = static fn ($t) => $t ? date('h:i A', strtotime($t)) : '';
$groups = ['pickup' => 'Pickup trips (to school)', 'drop' => 'Drop trips (from school)'];
?>
<style>
.bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:14px}
.dd{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px}
.tg{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,340px),1fr));gap:14px;margin-bottom:18px}
.trip{border:1px solid var(--line);border-radius:16px;padding:14px;background:var(--surface);display:grid;gap:10px}
.trip.off{opacity:.55}
.trip h3{margin:0;font-size:15px;display:flex;gap:8px;align-items:center}.trip h3 span{flex:1}
.trip .meta{font-size:12.5px;color:var(--muted);display:flex;flex-wrap:wrap;gap:4px 12px}
.cap{font-weight:700}.cap.full{color:var(--c-red)}
.stops{list-style:none;margin:0;padding:0;display:grid;gap:4px;border-left:2px dashed var(--line);margin-left:6px;padding-left:12px}
.stops li{font-size:13px;position:relative}.stops li::before{content:"";position:absolute;left:-18px;top:6px;width:10px;height:10px;border-radius:50%;background:var(--school);border:2px solid var(--surface)}
.stops time{color:var(--muted);font-size:12px;margin-left:6px}
.gh{font-size:13px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin:6px 0 10px}
.tf{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px 14px}@media(max-width:560px){.tf{grid-template-columns:1fr}}.tf .full{grid-column:1/-1}
.dir{display:flex;gap:8px}.dir label{flex:1;border:1px solid var(--line);border-radius:10px;padding:9px 12px;cursor:pointer;font-weight:600;font-size:13px;display:flex;gap:8px;align-items:center}
.dir label:has(input:checked){border-color:var(--school);background:color-mix(in srgb,var(--school) 10%,var(--surface))}
.apick{border:1px solid var(--line);border-radius:12px;max-height:260px;overflow:auto}
.apick label{display:grid;grid-template-columns:auto minmax(0,1fr) 120px;gap:10px;align-items:center;padding:7px 10px;border-bottom:1px solid var(--line);font-size:13px;cursor:pointer}
.apick label:last-child{border-bottom:0}
.apick input[type=time]{min-height:32px;border:1px solid var(--line);border-radius:8px;padding:0 6px;background:var(--surface);color:var(--ink);font:inherit;font-size:12.5px}
.apick input[type=time]:disabled{opacity:.35}
.tf>*{min-width:0}.tf select,.tf input{max-width:100%;min-width:0;text-overflow:ellipsis}
</style>
<section class="page-head">
  <div><h1>Bus trips</h1><p>Each trip is a bus going one way at a set time, with the areas it stops at. Students get a pickup trip and a drop trip that pass through their area.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/buses', 'attr') ?>"><?= ic('bus') ?>Buses</a><button type="button" class="btn btn-brand" id="addTrip" <?= ! $buses || ! $areas ? 'disabled title="Add buses and areas first"' : '' ?>><?= ic('plus') ?>Add trip</button></div>
</section>
<section class="card blue">
  <div class="bar">
    <form method="get" style="display:flex;gap:8px;align-items:center"><label class="small muted" for="ses">Session</label>
      <select id="ses" name="ses" class="dd" onchange="this.form.submit()"><?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $ses ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?></select></form>
    <?php if (! $trips && count($sessions) > 1): ?>
    <form method="post" action="<?= esc($base . '/transport/trips/copy', 'attr') ?>" style="display:flex;gap:6px;align-items:center"><?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>">
      <label class="small muted">Copy from</label><select name="from" class="dd"><?php foreach ($sessions as $s): if ((int) $s['id'] === $ses) { continue; } ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?></select><button class="btn btn-ghost" type="submit">Copy trips</button></form>
    <?php endif ?>
  </div>
  <?php if (! $buses || ! $areas): ?><p class="muted">Add <a class="linkbtn" href="<?= esc($base . '/transport/buses', 'attr') ?>">buses</a> and <a class="linkbtn" href="<?= esc($base . '/transport/areas', 'attr') ?>">areas</a> first.</p><?php endif ?>
  <?php if ($buses && $areas && ! $trips): ?><p class="muted">No trips in this session yet. Add a morning pickup trip for each bus, and an afternoon drop trip.</p><?php endif ?>
  <?php foreach ($groups as $dir => $title): $list = array_filter($trips, static fn ($t) => $t['direction'] === $dir); if (! $list) { continue; } ?>
    <h2 class="gh"><?= $title ?> · <?= count($list) ?></h2>
    <div class="tg">
    <?php foreach ($list as $t): $st = $stops[$t['id']] ?? []; $full = $t['seats'] && (int) $t['students'] > (int) $t['seats']; ?>
      <article class="trip <?= $t['is_active'] ? '' : 'off' ?>">
        <h3><span><?= esc($t['name']) ?></span>
          <button type="button" class="act" data-edit='<?= esc(json_encode(['id' => (int) $t['id'], 'name' => $t['name'], 'vehicle_id' => (int) $t['vehicle_id'], 'direction' => $t['direction'], 'start_time' => $t['start_time'] ? substr($t['start_time'], 0, 5) : '', 'is_active' => (int) $t['is_active'],
            'stops' => array_map(static fn ($s) => ['a' => (int) $s['area_id'], 't' => $s['stop_time'] ? substr($s['stop_time'], 0, 5) : ''], $st)]), 'attr') ?>' title="Edit" aria-label="Edit <?= esc($t['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
          <form method="post" action="<?= esc($base . '/transport/trips/' . $t['id'] . '/delete', 'attr') ?>" data-confirm="<?= (int) $t['students'] ?> student(s) on this trip will need another bus." data-confirm-title="Delete <?= esc($t['name'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($t['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form></h3>
        <div class="meta"><span><?= ic('bus', 'width:13px;height:13px') ?> <?= esc(($t['bus_no'] ? 'Bus ' . $t['bus_no'] . ' · ' : '') . $t['reg_no']) ?><?= $t['bus_status'] !== 'Active' ? ' (inactive)' : '' ?></span><?php if ($t['start_time']): ?><span><?= ic('clock', 'width:13px;height:13px') ?> Starts <?= $hm($t['start_time']) ?></span><?php endif ?>
          <span class="cap <?= $full ? 'full' : '' ?>"><?= (int) $t['students'] ?><?= $t['seats'] ? ' / ' . (int) $t['seats'] : '' ?> students<?= $full ? ' · over capacity' : '' ?></span><?= $t['is_active'] ? '' : '<span>Not running</span>' ?></div>
        <ol class="stops"><?php foreach ($st as $s): ?><li><?= esc($s['name']) ?><?php if ($s['stop_time']): ?><time><?= $hm($s['stop_time']) ?></time><?php endif ?></li><?php endforeach ?></ol>
      </article>
    <?php endforeach ?>
    </div>
  <?php endforeach ?>
</section>

<div class="modal" id="tripModal" role="dialog" aria-modal="true" aria-labelledby="trT">
  <form class="sheet" method="post" id="trForm" action="<?= esc($base . '/transport/trips', 'attr') ?>" style="max-width:640px">
    <?= csrf_field() ?><input type="hidden" name="id" value=""><input type="hidden" name="ses" value="<?= $ses ?>">
    <div class="sheet-head"><h2 id="trT">Add trip</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="tf" style="max-height:64vh;overflow:auto;padding:2px">
      <div class="field"><label for="tName">Trip name</label><input id="tName" name="name" maxlength="60" required placeholder="Morning pickup 1"></div>
      <div class="field"><label for="tBus">Bus</label><select id="tBus" name="vehicle_id" required><option value="">— Choose —</option><?php foreach ($buses as $b): ?><option value="<?= $b['id'] ?>"><?= esc(($b['bus_no'] ? 'Bus ' . $b['bus_no'] . ' · ' : '') . $b['reg_no']) ?><?= $b['seats'] ? ' (' . (int) $b['seats'] . ' seats)' : '' ?></option><?php endforeach ?></select></div>
      <div class="field full"><span class="small muted">Direction</span><div class="dir"><label><input type="radio" name="direction" value="pickup" checked>Pickup: home → school</label><label><input type="radio" name="direction" value="drop">Drop: school → home</label></div></div>
      <div class="field"><label for="tTime">Start time</label><input id="tTime" name="start_time" type="time"></div>
      <div class="field" style="align-self:end"><label style="display:flex;gap:8px;align-items:center;cursor:pointer"><input type="checkbox" name="is_active" value="1" checked style="width:18px;height:18px"> Trip is running</label></div>
      <div class="field full"><label for="aFind">Areas this trip stops at <small class="muted">(tick each, with the stop time)</small></label>
        <input type="search" id="aFind" placeholder="Find an area…" style="margin-bottom:6px">
        <div class="apick" id="apick"><?php foreach ($areas as $a): ?><label data-q="<?= esc(mb_strtolower($a['name']), 'attr') ?>"><input type="checkbox" name="areas[]" value="<?= $a['id'] ?>" style="width:17px;height:17px"><span><?= esc($a['name']) ?></span><input type="time" name="stop_time[<?= $a['id'] ?>]" disabled aria-label="Stop time at <?= esc($a['name'], 'attr') ?>"></label><?php endforeach ?></div>
        <small class="muted" id="aCount" style="display:block;margin-top:6px">0 areas ticked</small></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="trBtn">Add trip</button></div>
  </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('trForm'), pick = document.getElementById('apick');
  var sync = function () { var n = 0; pick.querySelectorAll('label').forEach(function (l) { var c = l.querySelector('[type=checkbox]'), t = l.querySelector('[type=time]'); t.disabled = !c.checked; if (c.checked) n++; }); document.getElementById('aCount').textContent = n + ' area' + (n === 1 ? '' : 's') + ' ticked'; };
  var open = function (t) {
    f.reset(); f.elements.id.value = t ? t.id : '';
    if (t) { f.elements.name.value = t.name; f.elements.vehicle_id.value = t.vehicle_id; f.querySelector('[name=direction][value=' + t.direction + ']').checked = true; f.elements.start_time.value = t.start_time; f.elements.is_active.checked = !!t.is_active;
      // ticked areas first, in stop order
      t.stops.slice().reverse().forEach(function (s) { var c = pick.querySelector('[type=checkbox][value="' + s.a + '"]'); if (!c) return; c.checked = true; var l = c.closest('label'); l.querySelector('[type=time]').value = s.t; pick.prepend(l); }); }
    document.getElementById('trT').textContent = t ? 'Edit ' + t.name : 'Add trip'; document.getElementById('trBtn').textContent = t ? 'Save trip' : 'Add trip';
    sync(); openModal('tripModal');
  };
  var add = document.getElementById('addTrip'); if (add) add.onclick = function () { open(null); };
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-edit]'); if (b) open(JSON.parse(b.dataset.edit)); });
  pick.addEventListener('change', sync);
  document.getElementById('aFind').addEventListener('input', function () { var q = this.value.trim().toLowerCase(); pick.querySelectorAll('label').forEach(function (l) { l.style.display = !q || l.dataset.q.indexOf(q) > -1 ? '' : 'none'; }); });
  f.addEventListener('submit', function (e) {
    if (!pick.querySelector('[type=checkbox]:checked')) { e.preventDefault(); EwtUI.notify.error('Tick at least one area.'); return; }
    // send ticked areas in stop-time order
    var ls = [].slice.call(pick.querySelectorAll('label')).filter(function (l) { return l.querySelector('[type=checkbox]').checked; });
    ls.sort(function (a, b) { var x = a.querySelector('[type=time]').value || '99', y = b.querySelector('[type=time]').value || '99'; return x < y ? -1 : x > y ? 1 : 0; });
    ls.forEach(function (l) { pick.appendChild(l); });
    pick.querySelectorAll('label').forEach(function (l) { if (!l.querySelector('[type=checkbox]').checked) pick.appendChild(l); });
  });
})();
</script>
<?= $this->endSection() ?>
