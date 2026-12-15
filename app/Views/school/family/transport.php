<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<?php
$MN    = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$on    = ! empty($t) && $t['status'];
$hm    = static fn ($x) => $x ? date('h:i A', strtotime($x)) : '';
$tot   = ['fee' => 0, 'paid' => 0, 'due' => 0];
foreach ($lines as $l) { $tot['fee'] += $l['amount'] - $l['concession']; $tot['paid'] += $l['paid']; if ($l['due_on'] <= date('Y-m-d')) { $tot['due'] += max(0, $l['due']); } }
$titles = ['pickup' => 'Morning pickup', 'drop' => 'Drop home'];
?>
<style>
.tr-map{height:320px;border-radius:16px;background:var(--surface-2,#f4f1ec);display:grid;place-items:center;color:var(--muted);font-size:13px;text-align:center;padding:12px;z-index:0}
.livebar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:10px;font-size:13px}
.ldot{width:10px;height:10px;border-radius:50%;background:#999;flex:0 0 auto}.ldot.on{background:#0E7A43;box-shadow:0 0 0 4px rgba(14,122,67,.2)}.ldot.old{background:#C77700}
.trip-c{display:grid;gap:10px}
.trip-c .top{display:flex;gap:12px;align-items:center}
.busno{width:52px;height:52px;border-radius:16px;background:var(--brand,var(--school,#7A4F00));color:#fff;display:grid;place-items:center;font-weight:800;font-size:17px;flex:0 0 auto}
.trip-c h3{margin:0;font-size:15px}.trip-c .sub{font-size:12.5px;color:var(--muted)}
.ppl{display:flex;gap:8px;flex-wrap:wrap}
.ppl a,.ppl span{display:inline-flex;gap:6px;align-items:center;font-size:13px;padding:7px 12px;border-radius:99px;border:1px solid var(--line);color:inherit;text-decoration:none}
.stops{list-style:none;margin:0;padding:0 0 0 14px;border-left:2px dashed var(--line);display:grid;gap:6px}
.stops li{position:relative;font-size:13px}.stops li::before{content:"";position:absolute;left:-20px;top:5px;width:10px;height:10px;border-radius:50%;background:var(--line);border:2px solid var(--surface,#fff)}
.stops li.me{font-weight:700}.stops li.me::before{background:#0E7A43}
.stops time{color:var(--muted);font-weight:400;margin-left:6px;font-size:12px}
.mine{font-size:11px;font-weight:700;padding:1px 7px;border-radius:99px;background:rgba(14,122,67,.12);color:#0E7A43;margin-left:6px}
.pill{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;white-space:nowrap}
.pill.paid{background:rgba(14,122,67,.12);color:#0E7A43}.pill.due{background:rgba(179,38,30,.1);color:#B3261E}.pill.up{background:var(--surface-2,#f4f1ec);color:var(--muted)}
</style>
<section class="page-head"><div><h1>Transport</h1><p><?= esc($child['name']) ?> · <?= esc($e['session'] ?? '') ?></p></div></section>

<?php if (! $on && ! $lines): ?>
  <section class="card"><div class="empty"><?= ic('bus') ?><br><?= esc($child['name']) ?> doesn’t use school transport this session. Contact the school office<?= $school['phone'] ? ' (' . esc($school['phone']) . ')' : '' ?> to start it.</div></section>
<?php else: ?>
<section class="kpis">
  <div class="kpi blue"><div class="stat-icon"><?= ic('pin') ?></div><div class="t"><b><?= esc($t['area_name'] ?? '—') ?></b><small><?= $on ? 'Pickup area' : 'Transport stopped' ?><?= ! empty($t['start_month']) ? ' · ' . $MN[$t['start_month']] . ' – ' . (! empty($t['end_month']) ? $MN[$t['end_month']] : 'end of session') : '' ?></small></div></div>
  <div class="kpi green"><div class="stat-icon"><?= ic('check') ?></div><div class="t"><b><?= inr($tot['paid']) ?></b><small>Paid of <?= inr($tot['fee']) ?></small></div></div>
  <div class="kpi orange"><div class="stat-icon"><?= ic('rupee') ?></div><div class="t"><b><?= inr($tot['due']) ?></b><small>Transport fee due now</small></div></div>
</section>

<?php if ($on && $buses): ?>
<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('pin') ?></span><h2>Where is the bus?<small>Updates on its own every 20 seconds</small></h2></div>
  <div id="trMap" class="tr-map">Loading map…</div>
  <div class="livebar" id="liveBar" aria-live="polite"></div>
</section>
<?php endif ?>

<?php if ($on): ?>
<div class="grid-2" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr))">
  <?php foreach ($titles as $dir => $title): $tr = $trips[$dir] ?? null; ?>
  <section class="card <?= $dir === 'pickup' ? 'purple' : 'green' ?>">
    <div class="card-head"><span class="hic"><?= ic('bus') ?></span><h2><?= $title ?><?= $tr && $tr['start_time'] ? '<small>Bus leaves ' . $hm($tr['start_time']) . '</small>' : '' ?></h2></div>
    <?php if (! $tr): ?><div class="empty">The school hasn’t set the <?= $dir === 'pickup' ? 'pickup' : 'drop' ?> bus yet.</div><?php else: ?>
    <div class="trip-c">
      <div class="top"><span class="busno"><?= esc($tr['bus_no'] ?: mb_substr($tr['type'], 0, 3)) ?></span><div><h3><?= esc($tr['reg_no']) ?></h3><div class="sub"><?= esc($tr['name']) ?></div></div></div>
      <div class="ppl">
        <?php if ($tr['driver_name'] || $tr['driver_phone']): ?><?= $tr['driver_phone'] ? '<a href="tel:' . esc($tr['driver_phone'], 'attr') . '">' . ic('phone', 'width:14px;height:14px') . 'Driver ' . esc($tr['driver_name'] ?: '') . '</a>' : '<span>Driver ' . esc($tr['driver_name']) . '</span>' ?><?php endif ?>
        <?php if ($tr['helper_name'] || $tr['helper_phone']): ?><?= $tr['helper_phone'] ? '<a href="tel:' . esc($tr['helper_phone'], 'attr') . '">' . ic('phone', 'width:14px;height:14px') . 'Helper ' . esc($tr['helper_name'] ?: '') . '</a>' : '<span>Helper ' . esc($tr['helper_name']) . '</span>' ?><?php endif ?>
      </div>
      <ol class="stops"><?php foreach ($tr['stops'] as $s): $me = (int) $s['area_id'] === (int) ($t['area_id'] ?? 0); ?><li class="<?= $me ? 'me' : '' ?>"><?= esc($s['name']) ?><?php if ($s['stop_time']): ?><time><?= $hm($s['stop_time']) ?></time><?php endif ?><?= $me ? '<span class="mine">Your stop</span>' : '' ?></li><?php endforeach ?></ol>
    </div>
    <?php endif ?>
  </section>
  <?php endforeach ?>
</div>
<?php endif ?>

<?php if ($lines): ?>
<section class="card orange">
  <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Transport fee by month</h2></div>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>Month</th><th>Area</th><th style="text-align:right">Fee</th><th style="text-align:right">Status</th></tr></thead><tbody>
  <?php foreach ($lines as $l): $left = (float) $l['due']; ?>
    <tr><td class="nowrap"><b><?= $MN[(int) $l['month_no']] ?></b> <?= date('Y', strtotime($l['due_on'])) ?></td><td><?= esc($l['area_name'] ?: '—') ?></td>
      <td style="text-align:right" class="nowrap"><?= inr($l['amount'] - $l['concession']) ?><?= (float) $l['concession'] ? '<div class="small muted">after ' . inr($l['concession']) . ' concession</div>' : '' ?></td>
      <td style="text-align:right"><?php if ($left <= 0): ?><span class="pill paid">Paid</span><?php elseif ($l['due_on'] <= date('Y-m-d')): ?><span class="pill due"><?= (float) $l['paid'] > 0 ? inr($left) . ' left' : 'Due' ?></span><?php else: ?><span class="pill up">Due <?= d_fmt($l['due_on'], 'd M') ?></span><?php endif ?></td></tr>
  <?php endforeach ?>
  </tbody></table></div>
  <?php if ($tot['due'] > 0): ?><div class="note blue" style="margin-top:12px"><span>Please pay at the school office<?= $school['phone'] ? ' (' . esc($school['phone']) . ')' : '' ?>. Online payment is coming soon.</span></div><?php endif ?>
</section>
<?php endif ?>

<?php if ($on && $buses): ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" crossorigin="anonymous">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" crossorigin="anonymous"></script>
<script>
(function () {
  var data = <?= json_encode($buses) ?>, stop = <?= json_encode(! empty($t['area_lat']) ? ['lat' => (float) $t['area_lat'], 'lng' => (float) $t['area_lng'], 'name' => $t['area_name']] : null) ?>;
  var el = document.getElementById('trMap'), bar = document.getElementById('liveBar'), map = null, marks = {}, fitted = false;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ago = function (s) { if (s == null) return 'hasn’t shared a location yet'; s = +s; return 'seen ' + (s < 60 ? 'just now' : s < 3600 ? Math.floor(s / 60) + ' min ago' : s < 86400 ? Math.floor(s / 3600) + ' h ago' : Math.floor(s / 86400) + ' days ago'); };
  if (window.L) {
    el.textContent = ''; map = L.map(el, { scrollWheelZoom: false }); L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap contributors' }).addTo(map);
    map.setView(stop ? [stop.lat, stop.lng] : [20.6, 78.9], stop ? 14 : 5);
    if (stop) L.circleMarker([stop.lat, stop.lng], { radius: 8, color: '#0E7A43', fillOpacity: .8 }).addTo(map).bindPopup('Your stop: ' + esc(stop.name));
  } else el.textContent = 'The map couldn’t load. Use the “Open in Google Maps” link below.';
  var draw = function () {
    var pts = [];
    bar.innerHTML = data.map(function (b) {
      var has = b.latitude != null, cls = b.age == null ? '' : +b.age < 300 ? 'on' : +b.age < 3600 ? 'old' : '';
      if (has && map) {
        var ll = [+b.latitude, +b.longitude]; pts.push(ll);
        var icon = L.divIcon({ className: '', html: '<span style="background:#1d1d1f;color:#fff;border:2px solid #fff;border-radius:10px;padding:3px 7px;font:700 12px system-ui;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,.3)">🚌 ' + esc(b.bus_no || b.reg_no) + '</span>', iconAnchor: [20, 12] });
        marks[b.id] ? marks[b.id].setLatLng(ll).setIcon(icon) : (marks[b.id] = L.marker(ll, { icon: icon }).addTo(map));
      }
      return '<span class="ldot ' + cls + '"></span><b>Bus ' + esc(b.bus_no || b.reg_no) + '</b> ' + ago(b.age) + (b.speed_kmph != null && +b.age < 300 ? ' · ' + (+b.speed_kmph) + ' km/h' : '') +
        (has ? ' · <a href="https://www.google.com/maps?q=' + b.latitude + ',' + b.longitude + '" target="_blank" rel="noopener">Open in Google Maps</a>' : (b.gps_url ? ' · <a href="' + esc(b.gps_url) + '" target="_blank" rel="noopener">Tracking page</a>' : ''));
    }).join('<span style="width:100%"></span>');
    if (map && !fitted && pts.length) { if (stop) pts.push([stop.lat, stop.lng]); pts.length === 1 ? map.setView(pts[0], 15) : map.fitBounds(pts, { padding: [40, 40], maxZoom: 16 }); fitted = true; }
  };
  var refresh = function () { fetch(<?= json_encode($base . '/transport/live') ?>, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { data = j.buses; draw(); }).catch(function () {}); };
  draw(); setInterval(function () { if (!document.hidden) refresh(); }, 20000);
})();
</script>
<?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
