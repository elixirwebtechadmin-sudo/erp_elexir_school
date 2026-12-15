<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$floors = [];
foreach ($rooms as $r) { $floors[$r['floor'] ?: 'No floor set'][] = $r; }
?>
<style>
.btabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.btabs a{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 13px;font-size:13px;font-weight:600;color:var(--muted)}
.btabs a.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}
.fl-h{font-size:12.5px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin:16px 0 8px}
.rm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,290px),1fr));gap:12px}
.rm-grid>*{min-width:0}
.rm{border:1px solid var(--line);border-radius:16px;background:var(--surface);padding:12px 14px;display:grid;gap:9px}
.rm.off{opacity:.55}
.rm h3{margin:0;font-size:15px;display:flex;gap:6px;align-items:center}.rm h3 span{flex:1}
.rm .meta{font-size:12px;color:var(--muted)}
.keys{display:flex;flex-wrap:wrap;gap:5px}
.keys span{font-size:11.5px;padding:2px 8px;border-radius:8px;background:color-mix(in srgb,var(--c-amber) 14%,var(--surface));border:1px solid color-mix(in srgb,var(--c-amber) 35%,transparent)}
.beds{display:flex;flex-wrap:wrap;gap:6px}
.bd{min-width:44px;height:40px;border-radius:10px;border:1.5px solid var(--c-green);background:color-mix(in srgb,var(--c-green) 8%,var(--surface));display:grid;place-items:center;font:700 12px inherit;font-family:inherit;color:var(--ink);cursor:pointer;padding:0 8px;line-height:1.1}
.bd small{display:block;font-weight:500;font-size:10px;color:var(--muted);max-width:72px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bd.taken{border-color:var(--school);background:color-mix(in srgb,var(--school) 12%,var(--surface))}
.bd.blocked{border-color:var(--line);background:repeating-linear-gradient(45deg,var(--surface-2),var(--surface-2) 5px,var(--surface) 5px,var(--surface) 10px);color:var(--muted)}
.legend{display:flex;gap:12px;flex-wrap:wrap;font-size:12px;color:var(--muted);align-items:center}
.legend i{display:inline-block;width:14px;height:14px;border-radius:4px;vertical-align:-2px;margin-right:4px;border:1.5px solid var(--c-green)}
.legend i.t{border-color:var(--school);background:color-mix(in srgb,var(--school) 12%,var(--surface))}.legend i.b{border-color:var(--line);background:var(--surface-2)}
.bf{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px 14px}@media(max-width:560px){.bf{grid-template-columns:1fr}}.bf .full{grid-column:1/-1}
.bf textarea{min-height:84px}
.bf>*{min-width:0}.bf select,.bf input{max-width:100%;min-width:0;text-overflow:ellipsis}
</style>
<section class="page-head">
  <div><h1>Rooms &amp; beds</h1><p>Rooms with their floor, key numbers and beds. Tap a free bed to block it (repair) or a blocked bed to open it again.</p></div>
  <div class="page-actions"><?php if ($b): ?><button type="button" class="btn btn-ghost" id="bulkBtn"><?= ic('copy') ?>Add many rooms</button><button type="button" class="btn btn-brand" id="addRoom"><?= ic('plus') ?>Add room</button><?php endif ?></div>
</section>
<?php if (! $buildings): ?><section class="card"><p class="muted">Add a <a class="linkbtn" href="<?= esc($base . '/hostel/buildings', 'attr') ?>">hostel building</a> first.</p></section><?php else: ?>
<section class="card blue">
  <nav class="btabs" aria-label="Building"><?php foreach ($buildings as $x): ?><a href="?b=<?= $x['id'] ?>" class="<?= (int) $x['id'] === (int) $b['id'] ? 'on' : '' ?>"><?= esc($x['name']) ?> · <?= (int) $x['rooms'] ?> room<?= (int) $x['rooms'] === 1 ? '' : 's' ?></a><?php endforeach ?></nav>
  <div class="legend"><span><i></i>Free</span><span><i class="t"></i>Taken</span><span><i class="b"></i>Blocked</span><a class="linkbtn" style="margin-left:auto" href="<?= esc($base . '/hostel/allocate?b=' . $b['id'], 'attr') ?>">Allocate beds in <?= esc($b['name']) ?> →</a></div>
  <?php if (! $rooms): ?><p class="muted">No rooms in <?= esc($b['name']) ?> yet. Use “Add many rooms” to add a whole floor at once.</p><?php endif ?>
  <?php foreach ($floors as $fl => $list): ?>
    <h2 class="fl-h"><?= esc($fl) ?> · <?= count($list) ?> room<?= count($list) === 1 ? '' : 's' ?></h2>
    <div class="rm-grid">
    <?php foreach ($list as $r): $taken = count(array_filter($r['beds'], static fn ($d) => $d['alloc_id'])); ?>
      <article class="rm <?= $r['status'] === 'Active' ? '' : 'off' ?>">
        <h3><span>Room <?= esc($r['room_no']) ?></span>
          <button type="button" class="act" data-edit='<?= esc(json_encode(['id' => (int) $r['id'], 'room_no' => $r['room_no'], 'floor' => $r['floor'], 'room_type' => $r['room_type'], 'note' => $r['note'], 'status' => $r['status'], 'beds' => count($r['beds']),
            'keys' => implode("\n", array_map(static fn ($k) => $k['key_no'] . ($k['holder'] ? ' - ' . $k['holder'] : ''), $r['keys']))]), 'attr') ?>' title="Edit" aria-label="Edit room <?= esc($r['room_no'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
          <form method="post" action="<?= esc($base . '/hostel/rooms/' . $r['id'] . '/delete', 'attr') ?>" data-confirm="Its beds and keys are deleted too. A room with students’ history can’t be deleted." data-confirm-title="Delete room <?= esc($r['room_no'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete room <?= esc($r['room_no'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form></h3>
        <div class="meta"><?= esc($r['room_type'] ?: 'Room') ?> · <?= $taken ?> / <?= count($r['beds']) ?> beds taken<?= $r['status'] !== 'Active' ? ' · Closed' : '' ?><?= $r['note'] ? ' · ' . esc($r['note']) : '' ?></div>
        <div class="keys"><?php foreach ($r['keys'] as $k): ?><span title="<?= esc($k['holder'] ? 'With ' . $k['holder'] : 'Key', 'attr') ?>">🔑 <?= esc($k['key_no']) ?><?= $k['holder'] ? ' · ' . esc($k['holder']) : '' ?></span><?php endforeach ?><?php if (! $r['keys']): ?><span style="background:none;border-style:dashed" class="muted">No key numbers</span><?php endif ?></div>
        <div class="beds"><?php foreach ($r['beds'] as $d): ?>
          <?php if ($d['alloc_id']): ?><a class="bd taken" href="<?= esc($base . '/hostel/allocate?b=' . $b['id'] . '#bed' . $d['id'], 'attr') ?>" title="<?= esc($d['student'] . ($d['class_name'] ? ' · ' . $d['class_name'] . '-' . $d['section'] : ''), 'attr') ?>"><span><?= esc($d['bed_no']) ?><small><?= esc(strtok($d['student'], ' ')) ?></small></span></a>
          <?php else: ?><button type="button" class="bd <?= $d['status'] === 'Blocked' ? 'blocked' : '' ?>" data-bed="<?= $d['id'] ?>" data-st="<?= $d['status'] ?>" data-name="Room <?= esc($r['room_no'], 'attr') ?>, bed <?= esc($d['bed_no'], 'attr') ?>" title="<?= $d['status'] === 'Blocked' ? esc('Blocked' . ($d['note'] ? ': ' . $d['note'] : ''), 'attr') : 'Free' ?>"><span><?= esc($d['bed_no']) ?><small><?= $d['status'] === 'Blocked' ? 'Blocked' : 'Free' ?></small></span></button><?php endif ?>
        <?php endforeach ?><?php if (! $r['beds']): ?><span class="small muted">No beds yet</span><?php endif ?></div>
      </article>
    <?php endforeach ?>
    </div>
  <?php endforeach ?>
</section>

<div class="modal" id="rModal" role="dialog" aria-modal="true" aria-labelledby="rT">
  <form class="sheet" method="post" id="rForm" action="<?= esc($base . '/hostel/rooms', 'attr') ?>" style="max-width:600px">
    <?= csrf_field() ?><input type="hidden" name="id" value=""><input type="hidden" name="building_id" value="<?= $b['id'] ?>">
    <div class="sheet-head"><h2 id="rT">Add room</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="bf">
      <div class="field"><label for="rNo">Room no.</label><input id="rNo" name="room_no" maxlength="20" required placeholder="101"></div>
      <div class="field"><label for="rFl">Floor</label><input id="rFl" name="floor" maxlength="20" placeholder="First floor" list="floorList"></div>
      <div class="field"><label for="rType">Room type</label><input id="rType" name="room_type" maxlength="40" placeholder="AC / Non-AC / Dormitory" list="typeList"></div>
      <div class="field"><label for="rBeds">Beds</label><input id="rBeds" name="beds" type="number" min="0" max="50" value="4"></div>
      <div class="field" id="styleBox"><label for="rStyle">Bed numbers</label><select id="rStyle" name="bed_style"><option value="num">1, 2, 3…</option><option value="alpha">A, B, C…</option></select></div>
      <div class="field"><label for="rSt">Status</label><select id="rSt" name="status"><option>Active</option><option value="Inactive">Closed</option></select></div>
      <div class="field full"><label for="rKeys">Key numbers <small class="muted">(one per line; add “ - who has it” if you like)</small></label><textarea id="rKeys" name="keys" placeholder="K-101-A&#10;K-101-B - Warden"></textarea></div>
      <div class="field full"><label for="rNote">Note</label><input id="rNote" name="note" maxlength="255"></div>
      <p class="small muted full" style="margin:0">Lowering the number of beds removes free beds from the end. Beds that students have used stay; block them instead.</p>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="rBtn">Add room</button></div>
  </form>
</div>
<div class="modal" id="bulkModal" role="dialog" aria-modal="true" aria-labelledby="buT">
  <form class="sheet" method="post" action="<?= esc($base . '/hostel/rooms/bulk', 'attr') ?>" style="max-width:560px">
    <?= csrf_field() ?><input type="hidden" name="building_id" value="<?= $b['id'] ?>">
    <div class="sheet-head"><h2 id="buT">Add many rooms to <?= esc($b['name']) ?></h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="bf">
      <div class="field"><label for="buFrom">Room numbers from</label><input id="buFrom" name="from" type="number" min="0" required placeholder="101"></div>
      <div class="field"><label for="buTo">to</label><input id="buTo" name="to" type="number" min="0" required placeholder="110"></div>
      <div class="field"><label for="buPre">Prefix <small class="muted">(optional)</small></label><input id="buPre" name="prefix" maxlength="8" placeholder="G-"></div>
      <div class="field"><label for="buFl">Floor</label><input id="buFl" name="floor" maxlength="20" placeholder="First floor" list="floorList"></div>
      <div class="field"><label for="buType">Room type</label><input id="buType" name="room_type" maxlength="40" list="typeList"></div>
      <div class="field"><label for="buBeds">Beds in each room</label><input id="buBeds" name="beds" type="number" min="0" max="50" value="4"></div>
      <div class="field"><label for="buStyle">Bed numbers</label><select id="buStyle" name="bed_style"><option value="num">1, 2, 3…</option><option value="alpha">A, B, C…</option></select></div>
      <div class="field"><label for="buKeys">Keys per room</label><input id="buKeys" name="keys" type="number" min="0" max="10" value="2"></div>
      <p class="small muted full" style="margin:0" id="buHint">Keys are numbered from the room: 101-K1, 101-K2… You can change them later.</p>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Add rooms</button></div>
  </form>
</div>
<datalist id="floorList"><option>Ground floor</option><option>First floor</option><option>Second floor</option><option>Third floor</option><?php foreach (array_keys($floors) as $fl): ?><option><?= esc($fl) ?></option><?php endforeach ?></datalist>
<datalist id="typeList"><option>AC</option><option>Non-AC</option><option>Dormitory</option><option>Single</option><option>Double</option></datalist>
<form method="post" id="bedForm" hidden><?= csrf_field() ?><input type="hidden" name="note"></form>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('rForm'); if (!f) return;
  var open = function (r) {
    f.reset(); f.elements.id.value = r ? r.id : '';
    if (r) ['room_no', 'floor', 'room_type', 'note', 'status', 'beds', 'keys'].forEach(function (k) { f.elements[k].value = r[k] == null ? '' : r[k]; });
    document.getElementById('styleBox').style.display = r && r.beds ? 'none' : '';
    document.getElementById('rT').textContent = r ? 'Edit room ' + r.room_no : 'Add room'; document.getElementById('rBtn').textContent = r ? 'Save room' : 'Add room'; openModal('rModal');
  };
  document.getElementById('addRoom').onclick = function () { open(null); };
  document.getElementById('bulkBtn').onclick = function () { openModal('bulkModal'); };
  var hint = function () { var a = +document.getElementById('buFrom').value, b = +document.getElementById('buTo').value, p = document.getElementById('buPre').value, n = b >= a && document.getElementById('buTo').value ? b - a + 1 : 0;
    document.getElementById('buHint').textContent = (n ? n + ' rooms: ' + p + a + ' … ' + p + b + ', ' + (n * (+document.getElementById('buBeds').value || 0)) + ' beds in all. ' : '') + 'Keys are numbered from the room: ' + (p + (a || 101)) + '-K1, -K2… You can change them later.'; };
  document.querySelectorAll('#bulkModal input').forEach(function (i) { i.addEventListener('input', hint); });
  var csrfName = <?= json_encode(csrf_token()) ?>, csrf = <?= json_encode(csrf_hash()) ?>;
  document.addEventListener('click', function (e) {
    var r = e.target.closest('[data-edit]'); if (r) { open(JSON.parse(r.dataset.edit)); return; }
    var d = e.target.closest('[data-bed]'); if (!d) return;
    var block = d.dataset.st === 'Available';
    (block ? EwtUI.prompt({ title: 'Block ' + d.dataset.name + '?', text: 'A blocked bed can’t be given to a student. Reason (optional):', value: '', confirmText: 'Block bed', validate: function () { return ''; } })
      : EwtUI.confirm({ title: 'Open ' + d.dataset.name + ' again?', text: 'It becomes free to give to a student.', confirmText: 'Make available' })).then(function (v) {
      if (v === false || v == null) return;
      var fd = new FormData(); fd.append(csrfName, csrf); fd.append('note', typeof v === 'string' ? v : '');
      fetch(<?= json_encode($base . '/hostel/beds/') ?> + d.dataset.bed + '/toggle', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); })
        .then(function (j) { csrf = j.csrf || csrf; if (j.error) { EwtUI.notify.error(j.error); return; } EwtUI.notify.success(j.message); setTimeout(function () { location.reload(); }, 600); });
    });
  });
})();
</script>
<?= $this->endSection() ?>
