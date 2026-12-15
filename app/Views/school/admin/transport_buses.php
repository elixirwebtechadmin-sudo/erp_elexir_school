<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$today = date('Y-m-d');
$soon  = date('Y-m-d', strtotime('+30 days'));
$ago   = static function (?string $t): string {
    if (! $t) { return 'never'; }
    $s = time() - strtotime($t);
    return $s < 60 ? 'just now' : ($s < 3600 ? floor($s / 60) . ' min ago' : ($s < 86400 ? floor($s / 3600) . ' h ago' : date('d M, h:i A', strtotime($t))));
};
$docs = ['insurance_upto' => 'Insurance', 'fitness_upto' => 'Fitness', 'permit_upto' => 'Permit', 'puc_upto' => 'PUC'];
?>
<style>
.bus-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,360px),1fr));gap:16px}
.bus-grid>*{min-width:0}
.bus{border:1px solid var(--line);border-radius:18px;background:var(--surface);padding:16px;display:grid;gap:12px;position:relative}
.bus.off{opacity:.6}
.bus-top{display:flex;gap:12px;align-items:center}
.bus-no{width:54px;height:54px;border-radius:16px;background:var(--school);color:#fff;display:grid;place-items:center;font-weight:800;font-size:17px;flex:0 0 auto;text-align:center;line-height:1.05}
.bus-top h3{margin:0;font-size:16px;letter-spacing:.3px}.bus-top .sub{font-size:12.5px;color:var(--muted)}
.bus-top .ra{margin-left:auto;display:flex;gap:4px}
.people{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px;font-size:12.5px}
.people div{background:var(--surface-2);border-radius:12px;padding:8px 10px}.people small{display:block;color:var(--muted);font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.loc{border:1px dashed var(--line);border-radius:12px;padding:10px 12px;font-size:12.5px;display:grid;gap:6px}
.loc .live{display:flex;align-items:center;gap:8px;font-weight:600}
.dot{width:9px;height:9px;border-radius:50%;background:var(--muted)}.dot.on{background:var(--c-green);box-shadow:0 0 0 4px color-mix(in srgb,var(--c-green) 25%,transparent)}.dot.old{background:var(--c-amber)}
.link{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.link input{flex:1;min-width:0;min-height:32px;border:1px solid var(--line);border-radius:8px;padding:0 8px;font-size:11.5px;background:var(--surface-2);color:var(--ink);font-family:ui-monospace,monospace}
.link button,.link a{min-height:32px;padding:0 10px;font-size:12px}
.docs{display:flex;flex-wrap:wrap;gap:5px}
.docs span{font-size:11px;font-weight:600;padding:3px 8px;border-radius:99px;border:1px solid var(--line);background:var(--surface-2)}
.docs .bad{background:color-mix(in srgb,var(--c-red) 14%,transparent);color:var(--c-red);border-color:transparent}
.docs .soon{background:color-mix(in srgb,var(--c-amber) 18%,transparent);border-color:transparent}
.stats{display:flex;gap:14px;font-size:12.5px;color:var(--muted)}.stats b{color:var(--ink)}
.bf{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px 14px}@media(max-width:560px){.bf{grid-template-columns:1fr}}
.bf .full{grid-column:1/-1}
.bf h4{grid-column:1/-1;margin:8px 0 0;font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted)}
.bf>*{min-width:0}.bf select,.bf input{max-width:100%;min-width:0;text-overflow:ellipsis}
</style>
<section class="page-head">
  <div><h1>Buses</h1><p>Bus details, driver and helper, papers, and live location. Each bus has a secret link: the driver opens it on their phone to share where the bus is, or a GPS device can send to it.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/live', 'attr') ?>"><?= ic('pin') ?>Live location</a><button type="button" class="btn btn-brand" id="addBus"><?= ic('plus') ?>Add bus</button></div>
</section>
<?php if (! $buses): ?><section class="card"><p class="muted">No buses yet. Add the first one.</p></section><?php endif ?>
<div class="bus-grid">
<?php foreach ($buses as $b): $link = base_url('track/' . $b['track_token']); $age = $b['location_at'] ? time() - strtotime($b['location_at']) : null; ?>
  <article class="bus <?= $b['status'] === 'Active' ? '' : 'off' ?>">
    <div class="bus-top">
      <span class="bus-no"><?= esc($b['bus_no'] ?: mb_substr($b['type'], 0, 3)) ?></span>
      <div><h3><?= esc($b['reg_no']) ?></h3><div class="sub"><?= esc($b['type']) ?><?= $b['seats'] ? ' · ' . (int) $b['seats'] . ' seats' : '' ?><?= $b['status'] !== 'Active' ? ' · Inactive' : '' ?></div></div>
      <div class="ra">
        <button type="button" class="act" data-edit='<?= esc(json_encode(array_intersect_key($b, array_flip(['id', 'reg_no', 'bus_no', 'type', 'seats', 'driver_name', 'driver_phone', 'helper_name', 'helper_phone', 'gps_url', 'insurance_upto', 'fitness_upto', 'permit_upto', 'puc_upto', 'status', 'note']))), 'attr') ?>' title="Edit" aria-label="Edit <?= esc($b['reg_no'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
        <form method="post" action="<?= esc($base . '/transport/buses/' . $b['id'] . '/delete', 'attr') ?>" data-confirm="A bus with trips can’t be deleted; mark it Inactive instead." data-confirm-title="Delete <?= esc($b['reg_no'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($b['reg_no'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form>
      </div>
    </div>
    <div class="stats"><span><b><?= (int) $b['trips'] ?></b> trip<?= (int) $b['trips'] === 1 ? '' : 's' ?></span><span><b><?= (int) $b['students'] ?></b> student<?= (int) $b['students'] === 1 ? '' : 's' ?><?= $b['seats'] ? ' / ' . (int) $b['seats'] . ' seats' : '' ?></span></div>
    <div class="people">
      <div><small>Driver</small><?= esc($b['driver_name'] ?: '—') ?><?= $b['driver_phone'] ? '<br><a class="linkbtn" href="tel:' . esc($b['driver_phone'], 'attr') . '">' . esc($b['driver_phone']) . '</a>' : '' ?></div>
      <div><small>Helper</small><?= esc($b['helper_name'] ?: '—') ?><?= $b['helper_phone'] ? '<br><a class="linkbtn" href="tel:' . esc($b['helper_phone'], 'attr') . '">' . esc($b['helper_phone']) . '</a>' : '' ?></div>
    </div>
    <div class="loc">
      <div class="live"><span class="dot <?= $age !== null && $age < 300 ? 'on' : ($age !== null && $age < 3600 ? 'old' : '') ?>"></span>
        <?= $b['latitude'] !== null ? 'Last location ' . $ago($b['location_at']) . ($b['speed_kmph'] !== null && $age < 300 ? ' · ' . (float) $b['speed_kmph'] . ' km/h' : '') : 'No location yet' ?>
        <?php if ($b['latitude'] !== null): ?><a class="linkbtn" style="margin-left:auto" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= rawurlencode($b['latitude'] . ',' . $b['longitude']) ?>"><?= ic('pin', 'width:13px;height:13px') ?> Map</a><?php endif ?></div>
      <?php if ($b['gps_url']): ?><div>GPS tracker: <a class="linkbtn" target="_blank" rel="noopener" href="<?= esc($b['gps_url'], 'attr') ?>">open tracking page</a></div><?php endif ?>
      <label class="small muted" for="lk<?= $b['id'] ?>">Driver’s live location link</label>
      <div class="link"><input id="lk<?= $b['id'] ?>" readonly value="<?= esc($link, 'attr') ?>"><button type="button" class="btn btn-ghost" data-copy="lk<?= $b['id'] ?>"><?= ic('copy', 'width:13px;height:13px') ?>Copy</button>
        <?php if ($b['driver_phone']): ?><a class="btn btn-ghost" target="_blank" rel="noopener" href="https://wa.me/91<?= esc($b['driver_phone'], 'attr') ?>?text=<?= rawurlencode('Bus ' . ($b['bus_no'] ?: $b['reg_no']) . ': open this link and tap Start sharing at the start of every trip. ' . $link) ?>">WhatsApp</a><?php endif ?></div>
      <details><summary class="small muted" style="cursor:pointer">For a GPS device, or make a new link</summary>
        <p class="small" style="margin:6px 0;word-break:break-all">Device URL: <code><?= esc($link) ?>/update?lat={lat}&amp;lng={lng}&amp;speed={kmph}</code></p>
        <form method="post" action="<?= esc($base . '/transport/buses/' . $b['id'] . '/token', 'attr') ?>" data-confirm="The current link stops working at once. Send the new link to the driver (and update the GPS device)." data-confirm-title="Make a new link?" data-confirm-text="Make new link"><?= csrf_field() ?><button class="btn btn-ghost" type="submit" style="min-height:30px;font-size:12px"><?= ic('refresh', 'width:13px;height:13px') ?>New link</button></form>
      </details>
    </div>
    <div class="docs"><?php $any = false; foreach ($docs as $k => $lbl): if (! $b[$k]) { continue; } $any = true; $c = $b[$k] < $today ? 'bad' : ($b[$k] <= $soon ? 'soon' : ''); ?>
      <span class="<?= $c ?>" title="<?= $c === 'bad' ? 'Expired' : ($c === 'soon' ? 'Expires within 30 days' : 'Valid') ?>"><?= $lbl ?> <?= $c === 'bad' ? 'expired ' : 'till ' ?><?= date('d M Y', strtotime($b[$k])) ?></span><?php endforeach ?>
      <?php if (! $any): ?><span class="muted">Papers’ dates not added</span><?php endif ?></div>
  </article>
<?php endforeach ?>
</div>

<div class="modal" id="busModal" role="dialog" aria-modal="true" aria-labelledby="busT">
  <form class="sheet" method="post" id="busForm" action="<?= esc($base . '/transport/buses', 'attr') ?>" style="max-width:720px">
    <?= csrf_field() ?><input type="hidden" name="id" value="">
    <div class="sheet-head"><h2 id="busT">Add bus</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="bf" style="max-height:62vh;overflow:auto;padding:2px">
      <div class="field"><label for="bReg">Registration no.</label><input id="bReg" name="reg_no" required maxlength="15" placeholder="MH12AB1234" style="text-transform:uppercase"></div>
      <div class="field"><label for="bNo">Bus no. <small class="muted">(school’s number)</small></label><input id="bNo" name="bus_no" maxlength="20" placeholder="7"></div>
      <div class="field"><label for="bType">Type</label><select id="bType" name="type"><?php foreach (['Bus', 'Mini Bus', 'Van', 'Auto', 'Other'] as $t): ?><option><?= $t ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="bSeats">Seats</label><input id="bSeats" name="seats" type="number" min="1" max="199"></div>
      <h4>Driver &amp; helper</h4>
      <div class="field"><label for="bDn">Driver name</label><input id="bDn" name="driver_name" maxlength="80"></div>
      <div class="field"><label for="bDp">Driver mobile</label><input id="bDp" name="driver_phone" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}"></div>
      <div class="field"><label for="bHn">Helper / attendant</label><input id="bHn" name="helper_name" maxlength="80"></div>
      <div class="field"><label for="bHp">Helper mobile</label><input id="bHp" name="helper_phone" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}"></div>
      <h4>Location</h4>
      <div class="field full"><label for="bGps">GPS tracker link <small class="muted">(optional, from your GPS company)</small></label><input id="bGps" name="gps_url" type="url" maxlength="255" placeholder="https://"></div>
      <div class="field full"><label for="bLoc">Set location now <small class="muted">(optional: latitude, longitude or a Google Maps link)</small></label><input id="bLoc" name="location" placeholder="18.5204, 73.8567"></div>
      <h4>Papers valid till</h4>
      <div class="field"><label for="bIns">Insurance</label><input id="bIns" name="insurance_upto" type="date"></div>
      <div class="field"><label for="bFit">Fitness</label><input id="bFit" name="fitness_upto" type="date"></div>
      <div class="field"><label for="bPer">Permit</label><input id="bPer" name="permit_upto" type="date"></div>
      <div class="field"><label for="bPuc">PUC</label><input id="bPuc" name="puc_upto" type="date"></div>
      <div class="field"><label for="bSt">Status</label><select id="bSt" name="status"><option>Active</option><option>Inactive</option></select></div>
      <div class="field"><label for="bNote">Note</label><input id="bNote" name="note" maxlength="255"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="busBtn">Add bus</button></div>
  </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('busForm');
  var open = function (b) {
    f.reset(); f.elements.id.value = b ? b.id : '';
    if (b) Object.keys(b).forEach(function (k) { if (f.elements[k] && k !== 'id') f.elements[k].value = b[k] == null ? '' : b[k]; });
    document.getElementById('busT').textContent = b ? 'Edit ' + b.reg_no : 'Add bus'; document.getElementById('busBtn').textContent = b ? 'Save bus' : 'Add bus';
    openModal('busModal'); setTimeout(function () { f.elements.reg_no.focus(); }, 50);
  };
  document.getElementById('addBus').onclick = function () { open(null); };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-edit]'); if (b) { open(JSON.parse(b.dataset.edit)); return; }
    var c = e.target.closest('[data-copy]'); if (c) { var i = document.getElementById(c.dataset.copy); i.select(); (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).then(function () { EwtUI.notify.success('Link copied. Send it to the driver.'); }, function () { document.execCommand('copy'); EwtUI.notify.success('Link copied.'); }); }
  });
})();
</script>
<?= $this->endSection() ?>
