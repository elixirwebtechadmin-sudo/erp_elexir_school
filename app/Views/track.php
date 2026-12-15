<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#1d1d1f">
<title>Bus <?= esc($bus['bus_no'] ?: $bus['reg_no']) ?> · Live location</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#111;color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px 18px calc(24px + env(safe-area-inset-bottom));text-align:center}
.sch{font-size:14px;opacity:.75;margin-bottom:4px}
h1{margin:0;font-size:28px;letter-spacing:.5px}
.reg{font-size:15px;opacity:.8;margin-top:4px}
.big{margin:34px 0 18px;width:220px;height:220px;border-radius:50%;border:0;font:800 24px inherit;font-family:inherit;color:#fff;background:#0E7A43;box-shadow:0 0 0 10px rgba(14,122,67,.25);cursor:pointer;transition:transform .15s}
.big:active{transform:scale(.97)}
.big.on{background:#B3261E;box-shadow:0 0 0 10px rgba(179,38,30,.25);animation:pulse 2s infinite}
@keyframes pulse{50%{box-shadow:0 0 0 22px rgba(179,38,30,.08)}}
.st{font-size:17px;font-weight:600;min-height:24px}
.sm{font-size:13.5px;opacity:.7;margin-top:8px;max-width:340px;line-height:1.5}
.err{color:#ff8a80}
</style>
</head>
<body>
  <div class="sch"><?= esc($bus['school_name']) ?></div>
  <h1>Bus <?= esc($bus['bus_no'] ?: $bus['reg_no']) ?></h1>
  <div class="reg"><?= esc($bus['reg_no']) ?><?= $bus['driver_name'] ? ' · ' . esc($bus['driver_name']) : '' ?></div>
  <button type="button" class="big" id="go" aria-pressed="false">Start<br>sharing</button>
  <div class="st" id="st" role="status" aria-live="polite">Location is not being shared</div>
  <p class="sm" id="sm">Tap Start when the trip begins, and keep this page open on the screen. Parents and the school see where the bus is. Tap Stop at the end of the trip.</p>
<script>
(function () {
  var btn = document.getElementById('go'), st = document.getElementById('st'), sm = document.getElementById('sm');
  var watch = null, last = 0, sent = 0, lock = null, url = location.pathname.replace(/\/+$/, '');
  var send = function (p) {
    var now = Date.now(); if (now - last < 15000) return; last = now;   // every 15 seconds is enough
    var fd = new FormData(); fd.append('lat', p.coords.latitude); fd.append('lng', p.coords.longitude); if (p.coords.speed != null) fd.append('speed', p.coords.speed);
    fetch(url, { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.ok) { sent++; st.className = 'st'; st.textContent = 'Sharing · last sent ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }); }
      else { st.className = 'st err'; st.textContent = j.error || 'Not accepted'; }
    }).catch(function () { st.className = 'st err'; st.textContent = 'No internet. Will retry…'; last = 0; });
  };
  var stop = function () {
    if (watch !== null) navigator.geolocation.clearWatch(watch); watch = null;
    if (lock) { lock.release().catch(function () {}); lock = null; }
    btn.classList.remove('on'); btn.innerHTML = 'Start<br>sharing'; btn.setAttribute('aria-pressed', 'false'); st.className = 'st'; st.textContent = 'Location is not being shared';
  };
  btn.onclick = function () {
    if (watch !== null) { stop(); return; }
    if (!navigator.geolocation) { st.className = 'st err'; st.textContent = 'This phone’s browser can’t share location.'; return; }
    st.className = 'st'; st.textContent = 'Asking for location permission…';
    watch = navigator.geolocation.watchPosition(send, function (e) {
      st.className = 'st err'; st.textContent = e.code === 1 ? 'Location permission was refused. Allow location for this site in the browser settings.' : 'Can’t get location (GPS off?). Retrying…';
      if (e.code === 1) stop();
    }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 30000 });
    btn.classList.add('on'); btn.innerHTML = 'Stop<br>sharing'; btn.setAttribute('aria-pressed', 'true');
    if ('wakeLock' in navigator) navigator.wakeLock.request('screen').then(function (l) { lock = l; }).catch(function () {});   // keep the screen on while sharing
    sm.textContent = 'Keep this page open. If the screen turns off, sharing may pause on some phones.';
  };
  document.addEventListener('visibilitychange', function () { if (!document.hidden && watch !== null && 'wakeLock' in navigator && !lock) navigator.wakeLock.request('screen').then(function (l) { lock = l; }).catch(function () {}); });
})();
</script>
</body>
</html>
