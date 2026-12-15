<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" crossorigin="anonymous">
<style>
.lv{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:18px;align-items:start}@media(max-width:1000px){.lv{grid-template-columns:minmax(0,1fr)}}
#map{height:min(70vh,620px);border-radius:16px;border:1px solid var(--line);background:var(--surface-2);display:grid;place-items:center;color:var(--muted);font-size:13px;z-index:0}
.bl{display:grid;gap:8px;max-height:min(70vh,620px);overflow:auto}
.bi{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface);display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:10px;align-items:center;cursor:pointer;text-align:left;font:inherit;color:var(--ink);width:100%}
.bi:hover,.bi.on{border-color:var(--school)}
.bi .no{width:40px;height:40px;border-radius:12px;background:var(--school);color:#fff;display:grid;place-items:center;font-weight:800;font-size:14px}
.bi b{display:block;font-size:13.5px}.bi small{color:var(--muted);font-size:12px}
.dot{width:10px;height:10px;border-radius:50%;background:var(--muted)}.dot.on{background:var(--c-green);box-shadow:0 0 0 4px color-mix(in srgb,var(--c-green) 25%,transparent)}.dot.old{background:var(--c-amber)}
.bus-pin{background:var(--school,#7A4F00);color:#fff;border-radius:10px;padding:3px 7px;font:700 12px system-ui;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,.3);border:2px solid #fff}
.bus-pin.stale{opacity:.6}
</style>
<section class="page-head">
  <div><h1>Bus live location</h1><p>Where each bus was last seen. Updates on its own every 20 seconds. Green: within 5 minutes; amber: within the hour.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/buses', 'attr') ?>"><?= ic('bus') ?>Buses &amp; driver links</a></div>
</section>
<section class="card blue">
  <?php if (! $buses): ?><p class="muted">No active buses. Add them in <a class="linkbtn" href="<?= esc($base . '/transport/buses', 'attr') ?>">Buses</a>.</p><?php else: ?>
  <div class="lv">
    <div id="map">Loading map…</div>
    <div><div class="small muted" id="upd" aria-live="polite" style="margin-bottom:8px"></div><div class="bl" id="list"></div></div>
  </div>
  <?php endif ?>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" crossorigin="anonymous"></script>
<script>
(function () {
  var list = document.getElementById('list'); if (!list) return;
  var esc = EwtUI.escape, map = null, marks = {}, fitted = false, sel = null, data = <?= json_encode($buses) ?>;
  var ago = function (s) { if (s == null) return 'no location yet'; s = +s; return s < 60 ? 'just now' : s < 3600 ? Math.floor(s / 60) + ' min ago' : s < 86400 ? Math.floor(s / 3600) + ' h ago' : Math.floor(s / 86400) + ' days ago'; };
  var cls = function (b) { return b.age == null ? '' : +b.age < 300 ? 'on' : +b.age < 3600 ? 'old' : ''; };
  if (window.L) {
    document.getElementById('map').textContent = '';
    map = L.map('map'); L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap contributors' }).addTo(map);
    map.setView([20.6, 78.9], 5);
  } else document.getElementById('map').textContent = 'The map could not load (no internet to the map service). The list still shows each bus with a map link.';
  var draw = function () {
    list.innerHTML = data.map(function (b) {
      var has = b.latitude != null;
      return '<button type="button" class="bi' + (sel === +b.id ? ' on' : '') + '" data-id="' + b.id + '"><span class="no">' + esc(b.bus_no || b.type.slice(0, 3)) + '</span><span><b>' + esc(b.reg_no) + '</b><small>' + esc(b.driver_name || 'No driver') + (b.driver_phone ? ' · ' + esc(b.driver_phone) : '') + '<br>' +
        '<span class="dot ' + cls(b) + '" style="display:inline-block;margin-right:5px;vertical-align:middle"></span>' + ago(b.age) + (b.speed_kmph != null && +b.age < 300 ? ' · ' + (+b.speed_kmph) + ' km/h' : '') + '</small></span>' +
        (has ? '<a class="linkbtn small" target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + b.latitude + ',' + b.longitude + '" onclick="event.stopPropagation()">Map</a>' : (b.gps_url ? '<a class="linkbtn small" target="_blank" rel="noopener" href="' + esc(b.gps_url) + '" onclick="event.stopPropagation()">GPS</a>' : '')) + '</button>';
    }).join('');
    if (!map) return;
    var pts = [];
    data.forEach(function (b) {
      if (b.latitude == null) return; var ll = [+b.latitude, +b.longitude]; pts.push(ll);
      var icon = L.divIcon({ className: '', html: '<span class="bus-pin' + (+b.age > 3600 ? ' stale' : '') + '">🚌 ' + esc(b.bus_no || b.reg_no) + '</span>', iconAnchor: [20, 12] });
      if (marks[b.id]) { marks[b.id].setLatLng(ll).setIcon(icon); } else { marks[b.id] = L.marker(ll, { icon: icon }).addTo(map); }
      marks[b.id].bindPopup('<b>' + esc(b.reg_no) + '</b><br>' + esc(b.driver_name || '') + (b.driver_phone ? ' · <a href="tel:' + esc(b.driver_phone) + '">' + esc(b.driver_phone) + '</a>' : '') + '<br>' + ago(b.age));
    });
    if (!fitted && pts.length) { pts.length === 1 ? map.setView(pts[0], 15) : map.fitBounds(pts, { padding: [40, 40] }); fitted = true; }
  };
  list.addEventListener('click', function (e) { var b = e.target.closest('[data-id]'); if (!b) return; sel = +b.dataset.id; var m = marks[sel]; if (map && m) { map.setView(m.getLatLng(), 16); m.openPopup(); } draw(); });
  var refresh = function () {
    fetch(<?= json_encode($base . '/transport/live.json') ?>, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); })
      .then(function (j) { data = j.buses; draw(); document.getElementById('upd').textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }); }).catch(function () {});
  };
  draw(); refresh(); setInterval(function () { if (!document.hidden) refresh(); }, 20000);
})();
</script>
<?= $this->endSection() ?>
