<?php
/**
 * Staff Chat – the chat itself, shared by the school admin panel and the staff portal.
 * Expects: $chatBase (endpoint prefix), $chatAdmin (bool), $chatMe (user id), $chatOpen (group id or 0),
 * optional $chatManage (groups page URL) and $chatLog (log page URL). Needs <meta name="csrf-name|csrf-hash"> on the page.
 */
$J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
?>
<style>
.sc{--sc-acc:var(--school,var(--primary,#5b3cc4));--sc-line:var(--line,#eadfce);--sc-s1:var(--surface,#fff);--sc-s2:var(--surface-2,#f6efe3);--sc-mut:var(--muted,#7a6a55);
  display:grid;grid-template-columns:320px minmax(0,1fr);border:1px solid var(--sc-line);border-radius:18px;overflow:hidden;background:var(--sc-s1);height:600px;min-height:420px;position:relative;font-size:14px}
.sc [hidden]{display:none!important}
.sc button{font:inherit;cursor:pointer}
.sc-side{display:flex;flex-direction:column;border-right:1px solid var(--sc-line);min-width:0;min-height:0}
.sc-sh{padding:12px;border-bottom:1px solid var(--sc-line);display:grid;gap:8px}
.sc-sh-t{display:flex;align-items:center;justify-content:space-between;gap:8px}.sc-sh-t b{font-size:16px}
.sc-sh-t a{font-size:12.5px;font-weight:700;color:var(--sc-acc);text-decoration:none;border:1.5px solid color-mix(in srgb,var(--sc-acc) 35%,transparent);padding:5px 10px;border-radius:10px;white-space:nowrap}
.sc-find{width:100%;border:1px solid var(--sc-line);border-radius:12px;padding:9px 12px;font:inherit;background:var(--sc-s2);color:inherit}
.sc-gl{overflow-y:auto;flex:1;min-height:0}
.sc-gi{display:grid;grid-template-columns:42px minmax(0,1fr) auto;gap:10px;align-items:center;width:100%;text-align:left;border:0;background:transparent;padding:10px 12px;border-bottom:1px solid color-mix(in srgb,var(--sc-line) 60%,transparent);color:inherit}
.sc-gi:hover{background:var(--sc-s2)}.sc-gi.on{background:color-mix(in srgb,var(--sc-acc) 10%,var(--sc-s1))}
.sc-gi.arch{opacity:.6}
.sc-av{width:42px;height:42px;border-radius:14px;display:grid;place-items:center;color:#fff;font-weight:800;font-size:14px;flex:0 0 auto}
.sc-gn{min-width:0}.sc-gn b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:14px}
.sc-gn small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--sc-mut);font-size:12.5px}
.sc-gm{display:grid;justify-items:end;gap:4px;font-size:11px;color:var(--sc-mut)}
.sc-badge{min-width:20px;height:20px;border-radius:99px;background:var(--sc-acc);color:#fff;font-size:11px;font-weight:800;display:grid;place-items:center;padding:0 6px}
.sc-empty{padding:30px 20px;text-align:center;color:var(--sc-mut)}
.sc-main{display:flex;flex-direction:column;min-width:0;min-height:0;position:relative}
.sc-hd{display:flex;align-items:center;gap:10px;padding:10px 12px;border-bottom:1px solid var(--sc-line);min-height:62px}
.sc-hd .sc-av{width:38px;height:38px;border-radius:12px;font-size:13px}
.sc-ht{flex:1;min-width:0}.sc-ht b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.sc-ht small{display:block;color:var(--sc-mut);font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.sc-ib{border:1px solid var(--sc-line);background:var(--sc-s1);color:inherit;border-radius:10px;padding:7px 10px;font-size:12.5px;font-weight:700;text-decoration:none;white-space:nowrap}
.sc-back{display:none}
.sc-ms{flex:1;overflow-y:auto;padding:12px 14px 6px;background:var(--sc-s2);min-height:0}
.sc-more{display:block;margin:0 auto 10px;border:1px solid var(--sc-line);background:var(--sc-s1);color:inherit;border-radius:99px;padding:5px 14px;font-size:12px;font-weight:700}
.sc-day{text-align:center;margin:10px 0}.sc-day span{display:inline-block;background:var(--sc-s1);border:1px solid var(--sc-line);border-radius:99px;padding:3px 12px;font-size:11.5px;font-weight:700;color:var(--sc-mut)}
.sc-sys{text-align:center;font-size:12px;color:var(--sc-mut);margin:6px 0}
.sc-m{display:flex;margin:3px 0;position:relative}.sc-m.me{justify-content:flex-end}
.sc-b{max-width:min(560px,78%);background:var(--sc-s1);border:1px solid var(--sc-line);border-radius:4px 16px 16px 16px;padding:7px 10px 5px;position:relative;box-shadow:0 1px 1px rgba(0,0,0,.03);min-width:90px}
.sc-m.me .sc-b{background:color-mix(in srgb,var(--sc-acc) 13%,var(--sc-s1));border-color:color-mix(in srgb,var(--sc-acc) 25%,var(--sc-line));border-radius:16px 4px 16px 16px}
.sc-m.cont .sc-b{border-radius:16px}
.sc-who{font-size:12px;font-weight:800;margin-bottom:2px}
.sc-tx{white-space:pre-wrap;word-wrap:break-word;overflow-wrap:anywhere;line-height:1.45}.sc-tx a{color:var(--sc-acc)}
.sc-meta{display:flex;justify-content:flex-end;gap:6px;align-items:center;font-size:10.5px;color:var(--sc-mut);margin-top:2px}
.sc-img{display:block;border:0;padding:0;background:var(--sc-s2);border-radius:10px;overflow:hidden;margin:2px 0 4px;max-width:100%}
.sc-img img{display:block;width:100%;height:100%;object-fit:cover}
.sc-pdf{display:flex;align-items:center;gap:10px;padding:8px;border-radius:12px;background:var(--sc-s2);margin:2px 0 4px;text-decoration:none;color:inherit;min-width:220px}
.sc-pdf i{font-style:normal;width:38px;height:44px;border-radius:8px;background:#E5484D;color:#fff;display:grid;place-items:center;font-size:11px;font-weight:800;flex:0 0 auto}
.sc-pdf span{min-width:0;flex:1}.sc-pdf b{display:block;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.sc-pdf small{color:var(--sc-mut);font-size:11.5px}
.sc-del .sc-b{background:transparent!important;border-style:dashed}.sc-del .sc-tx{font-style:italic;color:var(--sc-mut)}
.sc-act{border:0;background:transparent;color:var(--sc-acc);font-weight:800;font-size:12px;padding:2px 4px;text-decoration:underline}
.sc-dots{position:absolute;top:2px;right:2px;border:0;background:color-mix(in srgb,var(--sc-s1) 85%,transparent);border-radius:8px;width:26px;height:22px;line-height:1;font-size:16px;color:var(--sc-mut);opacity:0;transition:opacity .12s}
.sc-b:hover .sc-dots,.sc-dots:focus,.sc-dots[aria-expanded=true]{opacity:1}
@media (hover:none){.sc-dots{opacity:.75}}
.sc-menu{position:absolute;z-index:30;background:var(--sc-s1);border:1px solid var(--sc-line);border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.15);padding:4px;min-width:170px}
.sc-menu button{display:block;width:100%;text-align:left;border:0;background:transparent;padding:8px 10px;border-radius:8px;color:inherit;font-size:13px}.sc-menu button:hover{background:var(--sc-s2)}.sc-menu .dang{color:#D33}
.sc-pend .sc-b{opacity:.65}.sc-fail .sc-b{border-color:#D33}
.sc-cp{border-top:1px solid var(--sc-line);padding:8px 10px;background:var(--sc-s1)}
.sc-att{display:flex;align-items:center;gap:10px;padding:6px 8px;border-radius:12px;background:var(--sc-s2);margin-bottom:8px}
.sc-att img{width:48px;height:48px;object-fit:cover;border-radius:8px}.sc-att i{font-style:normal;width:40px;height:48px;border-radius:8px;background:#E5484D;color:#fff;display:grid;place-items:center;font-size:11px;font-weight:800}
.sc-att span{flex:1;min-width:0;font-size:13px}.sc-att b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.sc-att small{color:var(--sc-mut)}
.sc-row{display:flex;align-items:flex-end;gap:8px}
.sc-row textarea{flex:1;resize:none;border:1px solid var(--sc-line);border-radius:14px;padding:10px 12px;font:inherit;max-height:140px;min-height:42px;background:var(--sc-s2);color:inherit;line-height:1.4}
.sc-cb{width:42px;height:42px;border-radius:14px;border:1px solid var(--sc-line);background:var(--sc-s1);color:inherit;display:grid;place-items:center;flex:0 0 auto;padding:0}
.sc-cb svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.sc-send{background:var(--sc-acc);border-color:var(--sc-acc);color:#fff}.sc-send:disabled{opacity:.5}
.sc-ro{padding:12px;text-align:center;color:var(--sc-mut);font-size:13px;border-top:1px solid var(--sc-line)}
.sc-prog{height:3px;background:var(--sc-line);border-radius:3px;overflow:hidden;margin-top:6px}.sc-prog div{height:100%;width:0;background:var(--sc-acc);transition:width .15s}
.sc-snack{position:absolute;left:50%;bottom:78px;transform:translateX(-50%);background:#1f1f24;color:#fff;border-radius:12px;padding:9px 10px 9px 14px;display:flex;gap:12px;align-items:center;font-size:13px;z-index:20;box-shadow:0 8px 24px rgba(0,0,0,.25);white-space:nowrap}
.sc-snack button{border:0;background:transparent;color:#FFD166;font-weight:800;padding:4px 6px}
.sc-drawer{position:absolute;top:0;right:0;bottom:0;width:min(320px,100%);background:var(--sc-s1);border-left:1px solid var(--sc-line);z-index:25;display:flex;flex-direction:column;box-shadow:-10px 0 30px rgba(0,0,0,.08)}
.sc-drawer header{display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border-bottom:1px solid var(--sc-line)}
.sc-drawer .sc-dl{overflow-y:auto;padding:8px 14px;flex:1}
.sc-mem{display:flex;justify-content:space-between;gap:8px;padding:7px 0;border-bottom:1px solid color-mix(in srgb,var(--sc-line) 60%,transparent);font-size:13px}.sc-mem small{color:var(--sc-mut)}
.sc-tag{font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:99px;background:color-mix(in srgb,var(--sc-acc) 14%,transparent);color:var(--sc-acc);white-space:nowrap;align-self:center}
.sc-ph{flex:1;display:grid;place-items:center;text-align:center;color:var(--sc-mut);padding:20px;background:var(--sc-s2)}
.sc-ph svg{width:64px;height:64px;fill:none;stroke:currentColor;stroke-width:1.5;opacity:.5}
.sc-drop{position:absolute;inset:0;background:color-mix(in srgb,var(--sc-acc) 14%,transparent);border:3px dashed var(--sc-acc);border-radius:18px;display:grid;place-items:center;font-weight:800;color:var(--sc-acc);z-index:40;pointer-events:none}
.sc-lb{position:fixed;inset:0;background:rgba(0,0,0,.9);z-index:9999;display:grid;grid-template-rows:auto 1fr;color:#fff}
.sc-lb header{display:flex;gap:10px;align-items:center;padding:10px 14px}.sc-lb header span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:14px}
.sc-lb header a,.sc-lb header button{color:#fff;border:1.5px solid rgba(255,255,255,.4);background:transparent;border-radius:10px;padding:6px 12px;font:inherit;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer}
.sc-lb div{display:grid;place-items:center;min-height:0;padding:0 10px 10px}.sc-lb img{max-width:100%;max-height:100%;object-fit:contain}
.sc-pop{position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:9998;display:grid;place-items:center;padding:16px}
.sc-pop>div{background:var(--sc-s1,#fff);color:var(--ink,#1b1b1b);border-radius:16px;padding:16px;width:min(380px,100%);max-height:80vh;overflow:auto}
.sc-pop h4{margin:0 0 10px;font-size:15px}.sc-pop ul{margin:0 0 12px;padding-left:18px;font-size:13px}.sc-pop p{margin:0 0 4px;font-size:12px;font-weight:800;color:var(--muted,#7a6a55);text-transform:uppercase;letter-spacing:.03em}
@media (max-width:760px){
  .sc{grid-template-columns:minmax(0,1fr);border-radius:14px}
  .sc-side{border-right:0}
  .sc .sc-main{display:none}
  .sc.conv .sc-side{display:none}.sc.conv .sc-main{display:flex}
  .sc-back{display:inline-block}
  .sc-b{max-width:86%}
  .sc-hd .sc-hide-m{display:none}
}
</style>

<div class="sc" id="sc">
  <aside class="sc-side">
    <div class="sc-sh">
      <div class="sc-sh-t"><b>Staff Chat</b><?php if (! empty($chatManage)): ?><a href="<?= esc($chatManage, 'attr') ?>">+ Groups</a><?php endif ?></div>
      <input class="sc-find" id="scFind" type="search" placeholder="Search groups…" aria-label="Search groups">
    </div>
    <div class="sc-gl" id="scGroups"><div class="sc-empty">Loading…</div></div>
  </aside>
  <section class="sc-main" id="scMain">
    <div class="sc-ph" id="scPh"><div><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/></svg><p>Pick a group to start chatting.</p></div></div>
    <div id="scConv" hidden style="display:flex;flex-direction:column;flex:1;min-height:0">
      <div class="sc-hd">
        <button type="button" class="sc-ib sc-back" id="scBack" aria-label="Back to groups">←</button>
        <span class="sc-av" id="scHav"></span>
        <div class="sc-ht"><b id="scHname"></b><small id="scHsub"></small></div>
        <?php if (! empty($chatLog)): ?><a class="sc-ib sc-hide-m" id="scLogLink" href="<?= esc($chatLog, 'attr') ?>">Log</a><?php endif ?>
        <button type="button" class="sc-ib" id="scInfo">Members</button>
      </div>
      <div class="sc-ms" id="scMsgs"></div>
      <div class="sc-cp" id="scComposer">
        <div class="sc-att" id="scAtt" hidden></div>
        <div class="sc-row">
          <button type="button" class="sc-cb" id="scAttach" title="Attach a photo or PDF" aria-label="Attach a photo or PDF"><svg viewBox="0 0 24 24"><path d="M21.4 11.1l-8.5 8.5a5.5 5.5 0 0 1-7.8-7.8l8.5-8.5a3.7 3.7 0 0 1 5.2 5.2l-8.5 8.5a1.8 1.8 0 0 1-2.6-2.6l7.8-7.8"/></svg></button>
          <input type="file" id="scFile" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,.pdf" hidden>
          <textarea id="scText" rows="1" placeholder="Type a message" maxlength="4000" aria-label="Message"></textarea>
          <button type="button" class="sc-cb sc-send" id="scSend" title="Send" aria-label="Send"><svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/></svg></button>
        </div>
        <div class="sc-prog" id="scProg" hidden><div></div></div>
      </div>
      <div class="sc-ro" id="scRo" hidden></div>
    </div>
    <div class="sc-drawer" id="scDrawer" hidden><header><b>Members</b><button type="button" class="sc-ib" id="scDrawerX">Close</button></header><div class="sc-dl" id="scMembers"></div></div>
  </section>
</div>

<script>
(function () {
  var BASE = <?= $J(rtrim($chatBase, '/') . '/') ?>, ADMIN = <?= $J((bool) $chatAdmin) ?>, ME = <?= (int) $chatMe ?>, OPEN = <?= (int) ($chatOpen ?? 0) ?>, LOG = <?= $J($chatLog ?? '') ?>;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var root = $('#sc'), list = $('#scGroups'), box = $('#scMsgs'), txt = $('#scText');
  var COLORS = ['#5B3CC4', '#0E7C66', '#C2410C', '#2563EB', '#B4237A', '#7C5E10', '#0F766E', '#9333EA'];
  var colorOf = function (n) { return COLORS[Math.abs(n | 0) % COLORS.length]; };
  var initials = function (s) { return String(s || '?').trim().split(/\s+/).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase(); };

  var groups = [], cur = null, msgs = {}, lastId = 0, firstId = 0, since = '', more = false, polling = null, tick = 0, file = null, busy = false, readSent = 0;

  /* ----------------------------------------------------------- network */
  function csrf() { var n = $('meta[name=csrf-name]'), h = $('meta[name=csrf-hash]'); return n && h ? [n.content, h.content] : null; }
  function takeCsrf(j) { if (j && j.csrf) { var h = $('meta[name=csrf-hash]'); if (h) h.content = j.csrf; if (window.csrfUpdate) window.csrfUpdate(j); } return j; }
  function get(path, q) {
    var u = BASE + path + '?' + Object.keys(q || {}).filter(function (k) { return q[k] !== '' && q[k] != null; }).map(function (k) { return k + '=' + encodeURIComponent(q[k]); }).join('&');
    return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }).then(takeCsrf);
  }
  var chain = Promise.resolve();   // one POST at a time – the CSRF token changes after each
  function post(path, data, onProgress) {
    var run = function () {
      return new Promise(function (ok, bad) {
        var fd = new FormData(), c = csrf();
        Object.keys(data || {}).forEach(function (k) { if (data[k] != null) fd.append(k, data[k]); });
        if (c) fd.append(c[0], c[1]);
        var x = new XMLHttpRequest();
        x.open('POST', BASE + path); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        if (onProgress && x.upload) x.upload.onprogress = function (e) { if (e.lengthComputable) onProgress(e.loaded / e.total); };
        x.onload = function () { var j = null; try { j = JSON.parse(x.responseText); } catch (e) {} if (j) { takeCsrf(j); ok(j); } else bad(new Error(x.status === 413 ? 'That file is too large for this server.' : 'The server did not answer (' + x.status + ').')); };
        x.onerror = function () { bad(new Error('No connection. Please try again.')); };
        x.send(fd);
      });
    };
    var p = chain.then(run, run); chain = p.catch(function () {}); return p;
  }

  /* ----------------------------------------------------------- helpers */
  function when(s) { return new Date(String(s).replace(' ', 'T')); }
  function hm(s) { return when(s).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }); }
  function dayLabel(s) {
    var d = when(s), t = new Date(); t.setHours(0, 0, 0, 0); var k = new Date(d); k.setHours(0, 0, 0, 0);
    var diff = Math.round((t - k) / 864e5);
    return diff === 0 ? 'Today' : diff === 1 ? 'Yesterday' : d.toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric', month: 'short', year: d.getFullYear() === t.getFullYear() ? undefined : 'numeric' });
  }
  function shortWhen(s) { if (!s) return ''; var l = dayLabel(s); return l === 'Today' ? hm(s) : l; }
  function size(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
  function linkify(t) { return esc(t).replace(/\bhttps?:\/\/[^\s<]+[^\s<.,;:!?)\]'"]/g, function (u) { return '<a href="' + u + '" target="_blank" rel="noopener noreferrer">' + u + '</a>'; }); }
  function fileUrl(id, o) { return BASE + 'file/' + id + (o ? '?' + o : ''); }

  var snackT;
  function snack(text, actionLabel, action, ms) {
    var old = $('.sc-snack', root); if (old) old.remove(); clearTimeout(snackT);
    var s = document.createElement('div'); s.className = 'sc-snack'; s.setAttribute('role', 'status');
    s.innerHTML = '<span>' + esc(text) + '</span>' + (actionLabel ? '<button type="button">' + esc(actionLabel) + '</button>' : '');
    if (actionLabel) s.querySelector('button').onclick = function () { s.remove(); action(); };
    $('#scMain').appendChild(s); snackT = setTimeout(function () { s.remove(); }, ms || 4000);
  }

  /* ------------------------------------------------------------ groups */
  function drawGroups() {
    var q = $('#scFind').value.trim().toLowerCase();
    var rows = groups.filter(function (g) { return !q || g.name.toLowerCase().indexOf(q) > -1; });
    if (!groups.length) { list.innerHTML = '<div class="sc-empty">' + (ADMIN ? 'No groups yet. Use “+ Groups” to make one – pick staff by name or by designation.' : 'You’re not in any chat group yet. The school office adds staff to groups.') + '</div>'; return; }
    if (!rows.length) { list.innerHTML = '<div class="sc-empty">No group matches “' + esc(q) + '”.</div>'; return; }
    list.innerHTML = rows.map(function (g) {
      var last = g.last ? (g.last.who && g.last.who !== '' ? esc(g.last.who.split(/[\s,]+/)[0]) + ': ' : '') + esc(g.last.text) : '<i>No messages yet</i>';
      return '<button type="button" class="sc-gi' + (cur && cur.id === g.id ? ' on' : '') + (g.archived ? ' arch' : '') + '" data-g="' + g.id + '">' +
        '<span class="sc-av" style="background:' + (g.color || colorOf(g.id * 3)) + '">' + esc(initials(g.name)) + '</span>' +
        '<span class="sc-gn"><b>' + esc(g.name) + (g.archived ? ' · archived' : '') + '</b><small>' + last + '</small></span>' +
        '<span class="sc-gm">' + (g.last ? esc(shortWhen(g.last.at)) : '') + (g.unread ? '<span class="sc-badge">' + (g.unread > 99 ? '99+' : g.unread) + '</span>' : '<span></span>') + '</span></button>';
    }).join('');
  }
  list.addEventListener('click', function (e) { var b = e.target.closest('[data-g]'); if (b) openGroup(+b.dataset.g); });
  $('#scFind').addEventListener('input', drawGroups);

  /* ---------------------------------------------------------- messages */
  function openGroup(id) {
    if (cur && cur.id === id) { root.classList.add('conv'); return; }
    cur = { id: id }; msgs = {}; lastId = 0; firstId = 0; since = ''; readSent = 0; clearFile(); closeDrawer();
    box.innerHTML = '<div class="sc-empty">Loading…</div>';
    $('#scPh').hidden = true; $('#scConv').hidden = false; root.classList.add('conv');
    var g = groups.filter(function (x) { return x.id === id; })[0];
    if (g) { header(g); g.unread = 0; }
    drawGroups();
    try { history.replaceState(null, '', location.pathname + '?g=' + id); } catch (e) {}
    get('poll', { g: id, open: 1 }).then(function (j) {
      if (!cur || cur.id !== id) return;
      if (j.gone) { closeConv(); snack('You’re no longer in that group.'); return load(true); }
      cur = j.group; header(cur); since = j.now; more = j.more;
      box.innerHTML = ''; add(j.msgs, true); markRead();
      if (LOG && $('#scLogLink')) $('#scLogLink').href = LOG + '?g=' + id;
      if (!('ontouchstart' in window)) txt.focus();
    }).catch(function () { box.innerHTML = '<div class="sc-empty">Could not load messages. Check your connection.</div>'; });
  }
  function header(g) {
    $('#scHav').textContent = initials(g.name); $('#scHav').style.background = g.color || colorOf(g.id * 3);
    $('#scHname').textContent = g.name;
    var n = g.members ? (g.members.length != null ? g.members.length : g.members) : 0;
    $('#scHsub').textContent = (g.archived ? 'Archived · ' : '') + n + ' member' + (n === 1 ? '' : 's') + (g.admins_only ? ' · only admins post' : '') + (g.desc ? ' · ' + g.desc : '');
    if (g.can_post != null) {
      $('#scComposer').hidden = !g.can_post; $('#scRo').hidden = !!g.can_post;
      $('#scRo').textContent = g.archived ? 'This group is archived. You can read the history.' : 'Only group admins can post in this group.';
    }
  }
  function closeConv() { cur = null; root.classList.remove('conv'); $('#scConv').hidden = true; $('#scPh').hidden = false; drawGroups(); try { history.replaceState(null, '', location.pathname); } catch (e) {} }
  $('#scBack').onclick = function () { closeConv(); load(true); };

  function html(m, prev) {
    if (m.kind === 'system') return '<div class="sc-sys" data-id="' + m.id + '">' + esc(m.body) + '</div>';
    var cont = prev && prev.kind !== 'system' && prev.uid === m.uid && !prev.deleted && (when(m.at) - when(prev.at)) < 5 * 60000 && dayLabel(prev.at) === dayLabel(m.at);
    var cls = 'sc-m' + (m.mine ? ' me' : '') + (cont ? ' cont' : '') + (m.deleted ? ' sc-del' : '') + (m.pending ? ' sc-pend' : '') + (m.failed ? ' sc-fail' : '');
    var who = !m.mine && !cont ? '<div class="sc-who" style="color:' + colorOf(m.uid) + '">' + esc(m.name) + '</div>' : '';
    var body;
    if (m.deleted) {
      body = '<div class="sc-tx">🚫 ' + (m.del_by === 'you' ? 'You deleted this message' : 'This message was deleted' + (m.del_by && m.del_by !== m.name ? ' by ' + esc(m.del_by) : '')) + '</div>' +
        (m.undo ? '<button type="button" class="sc-act" data-undo="' + m.id + '">Undo</button>' : '') +
        (!m.undo && m.restore ? '<button type="button" class="sc-act" data-undo="' + m.id + '">Restore</button>' : '');
    } else {
      body = '';
      if (m.kind === 'image') {
        var w = Math.min(280, m.w || 280), h = m.w ? Math.round(w * m.h / m.w) : 200; h = Math.min(h, 360);
        body += '<button type="button" class="sc-img" data-view="' + m.id + '" style="width:' + w + 'px;height:' + h + 'px" aria-label="Open photo">' + (m.local ? '<img src="' + m.local + '" alt="">' : '<img src="' + fileUrl(m.id, 'thumb=1') + '" alt="" loading="lazy">') + '</button>';
      } else if (m.kind === 'file') {
        body += '<a class="sc-pdf" ' + (m.pending ? '' : 'href="' + fileUrl(m.id) + '" target="_blank" rel="noopener"') + '><i>PDF</i><span><b>' + esc(m.file) + '</b><small>' + (m.size ? size(m.size) + ' · ' : '') + (m.pending ? 'Uploading…' : 'Tap to open') + '</small></span></a>';
      }
      if (m.body) body += '<div class="sc-tx">' + linkify(m.body) + '</div>';
      if (!m.pending && !m.failed) body += '<button type="button" class="sc-dots" data-menu="' + m.id + '" aria-label="Message options" aria-haspopup="true">⋯</button>';
    }
    var meta = '<div class="sc-meta">' + (m.failed ? '<span style="color:#D33">Not sent · <button type="button" class="sc-act" data-retry="' + m.id + '">Retry</button><button type="button" class="sc-act" data-drop="' + m.id + '">Remove</button></span>' : m.pending ? 'Sending…' : esc(hm(m.at))) + '</div>';
    return '<div class="' + cls + '" data-id="' + m.id + '"><div class="sc-b">' + who + body + meta + '</div></div>';
  }
  function ordered() { return Object.keys(msgs).map(function (k) { return msgs[k]; }).sort(function (a, b) { return (a.pending ? 1e15 + a.id : a.id) - (b.pending ? 1e15 + b.id : b.id); }); }
  function render(keepScroll) {
    var atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 80, prevH = box.scrollHeight, prevTop = box.scrollTop;
    var all = ordered(), out = [], prev = null, day = '';
    if (more) out.push('<button type="button" class="sc-more" id="scOlder">Show earlier messages</button>');
    if (!all.length) out.push('<div class="sc-empty">No messages yet. Say hello 👋</div>');
    all.forEach(function (m) { var d = dayLabel(m.at); if (d !== day) { out.push('<div class="sc-day"><span>' + esc(d) + '</span></div>'); day = d; prev = null; } out.push(html(m, prev)); prev = m; });
    box.innerHTML = out.join('');
    if (keepScroll === 'top') box.scrollTop = box.scrollHeight - prevH + prevTop;
    else if (keepScroll === 'bottom' || atBottom) box.scrollTop = box.scrollHeight;
    else box.scrollTop = prevTop;
  }
  function add(list, toBottom) {
    var mine = false;
    (list || []).forEach(function (m) {
      msgs[m.id] = m; if (m.id > lastId) lastId = m.id; if (!firstId || m.id < firstId) firstId = m.id;
      if (m.mine) { mine = true; Object.keys(msgs).forEach(function (k) { if (msgs[k].pending && msgs[k].sid === m.id) delete msgs[k]; }); }
    });
    render(toBottom || mine ? 'bottom' : null);
  }
  box.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('#scOlder'))) {
      t.disabled = true; t.textContent = 'Loading…';
      get('older', { g: cur.id, before: firstId }).then(function (j) { more = j.more; (j.msgs || []).forEach(function (m) { msgs[m.id] = m; if (!firstId || m.id < firstId) firstId = m.id; }); render('top'); });
    } else if ((t = e.target.closest('[data-view]'))) { viewImage(msgs[t.dataset.view]); }
    else if ((t = e.target.closest('[data-undo]'))) { undo(+t.dataset.undo); }
    else if ((t = e.target.closest('[data-drop]'))) { delete msgs[t.dataset.drop]; render(); }
    else if ((t = e.target.closest('[data-retry]'))) { var p = msgs[t.dataset.retry]; delete msgs[t.dataset.retry]; render(); sendNow(p.body || '', p.blob || null); }
    else if ((t = e.target.closest('[data-menu]'))) { e.stopPropagation(); menu(t, msgs[t.dataset.menu]); }
  });

  /* -------------------------------------------------------- menu, info */
  function closeMenu() { var m = $('.sc-menu', root); if (m) { m.remove(); var b = $('[aria-expanded=true]', root); if (b) b.setAttribute('aria-expanded', 'false'); } }
  document.addEventListener('click', closeMenu);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenu(); var lb = $('.sc-lb'); if (lb) lb.remove(); var pp = $('.sc-pop'); if (pp) pp.remove(); } });
  function menu(btn, m) {
    closeMenu(); btn.setAttribute('aria-expanded', 'true');
    var items = [];
    if (m.body) items.push(['copy', 'Copy text']);
    if (m.kind === 'image' || m.kind === 'file') items.push(['dl', 'Download']);
    if (m.mine || ADMIN || (cur && cur.mod)) items.push(['seen', 'Seen by…']);
    if (m.can_del) items.push(['del', m.mine ? 'Delete' : 'Delete (as admin)', 'dang']);
    var el = document.createElement('div'); el.className = 'sc-menu'; el.setAttribute('role', 'menu');
    el.innerHTML = items.map(function (i) { return '<button type="button" role="menuitem" data-a="' + i[0] + '" class="' + (i[2] || '') + '">' + i[1] + '</button>'; }).join('');
    $('#scMain').appendChild(el);
    var r = btn.getBoundingClientRect(), pr = $('#scMain').getBoundingClientRect();
    var top = r.bottom - pr.top + 4; if (top + el.offsetHeight > pr.height - 10) top = r.top - pr.top - el.offsetHeight - 4;
    el.style.top = Math.max(4, top) + 'px'; el.style.left = Math.max(4, Math.min(r.right - pr.left - el.offsetWidth, pr.width - el.offsetWidth - 4)) + 'px';
    el.addEventListener('click', function (e) {
      e.stopPropagation(); var a = e.target.closest('[data-a]'); if (!a) return; closeMenu();
      if (a.dataset.a === 'copy') { (navigator.clipboard ? navigator.clipboard.writeText(m.body) : Promise.reject()).then(function () { snack('Copied'); }, function () { snack('Could not copy'); }); }
      if (a.dataset.a === 'dl') location.href = fileUrl(m.id, 'dl=1');
      if (a.dataset.a === 'seen') seen(m);
      if (a.dataset.a === 'del') del(m);
    });
    var f = el.querySelector('button'); if (f) f.focus();
  }
  function del(m) {
    post('m/' + m.id + '/delete', {}).then(function (j) {
      if (j.error) return snack(j.error);
      m.deleted = true; m.del_by = 'you'; m.undo = true; m.restore = ADMIN; render();
      snack('Message deleted', 'Undo', function () { undo(m.id); }, 8000);
    }).catch(function (e) { snack(e.message); });
  }
  function undo(id) {
    post('m/' + id + '/undo', {}).then(function (j) { if (j.error) return snack(j.error); snack(msgs[id] && msgs[id].undo ? 'Message is back' : 'Message restored'); poll(); })
      .catch(function (e) { snack(e.message); });
  }
  function seen(m) {
    get('m/' + m.id + '/seen').then(function (j) {
      if (j.error) return snack(j.error);
      var p = document.createElement('div'); p.className = 'sc-pop';
      p.innerHTML = '<div role="dialog" aria-label="Seen by"><h4>Message seen by</h4><p>Seen (' + j.seen.length + ')</p><ul>' + (j.seen.map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('') || '<li>No one yet</li>') + '</ul>' +
        '<p>Not yet (' + j.not.length + ')</p><ul>' + (j.not.map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('') || '<li>Everyone has seen it</li>') + '</ul><button type="button" class="sc-ib">Close</button></div>';
      document.body.appendChild(p); p.addEventListener('click', function (e) { if (e.target === p || e.target.tagName === 'BUTTON') p.remove(); });
    });
  }
  function viewImage(m) {
    var lb = document.createElement('div'); lb.className = 'sc-lb';
    lb.innerHTML = '<header><span>' + esc(m.name) + ' · ' + esc(dayLabel(m.at)) + ' ' + esc(hm(m.at)) + '</span><a href="' + fileUrl(m.id, 'dl=1') + '">Download</a><button type="button">Close</button></header><div><img src="' + fileUrl(m.id) + '" alt="' + esc(m.body || 'Photo') + '"></div>';
    document.body.appendChild(lb); lb.addEventListener('click', function (e) { if (e.target.tagName === 'BUTTON' || e.target.tagName === 'DIV') lb.remove(); });
  }
  function closeDrawer() { $('#scDrawer').hidden = true; }
  $('#scDrawerX').onclick = closeDrawer;
  $('#scInfo').onclick = function () {
    if (!cur || !cur.members) return; var d = $('#scDrawer'); if (!d.hidden) return closeDrawer();
    $('#scMembers').innerHTML = (cur.desc ? '<p style="font-size:13px;color:var(--sc-mut)">' + esc(cur.desc) + '</p>' : '') +
      (cur.kind === 'designation' ? '<p style="font-size:12px;color:var(--sc-mut)">Staff join and leave automatically by designation.</p>' : cur.kind === 'all' ? '<p style="font-size:12px;color:var(--sc-mut)">Every staff member is in this group.</p>' : '') +
      cur.members.map(function (u) { return '<div class="sc-mem"><span><b>' + esc(u.name) + (u.id == ME ? ' (you)' : '') + '</b><br><small>' + esc(u.designation || '') + '</small></span>' + (+u.is_admin ? '<span class="sc-tag">Group admin</span>' : '') + '</div>'; }).join('');
    d.hidden = false;
  };

  /* ---------------------------------------------------------- composer */
  function grow() { txt.style.height = 'auto'; txt.style.height = Math.min(140, txt.scrollHeight) + 'px'; }
  txt.addEventListener('input', grow);
  txt.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && !('ontouchstart' in window)) { e.preventDefault(); send(); } });
  $('#scSend').onclick = send;
  $('#scAttach').onclick = function () { $('#scFile').click(); };
  $('#scFile').onchange = function () { if (this.files[0]) pick(this.files[0]); this.value = ''; };
  txt.addEventListener('paste', function (e) { var f = [].slice.call((e.clipboardData || {}).files || []).filter(function (x) { return /^image\//.test(x.type); })[0]; if (f) { e.preventDefault(); pick(f); } });
  var dragN = 0, main = $('#scMain');
  main.addEventListener('dragenter', function (e) { if (!cur || !cur.can_post || [].indexOf.call(e.dataTransfer.types || [], 'Files') < 0) return; e.preventDefault(); if (++dragN === 1) { var d = document.createElement('div'); d.className = 'sc-drop'; d.textContent = 'Drop a photo or PDF to share'; main.appendChild(d); } });
  main.addEventListener('dragover', function (e) { if (cur && cur.can_post) e.preventDefault(); });
  main.addEventListener('dragleave', function () { if (--dragN <= 0) { dragN = 0; var d = $('.sc-drop', main); if (d) d.remove(); } });
  main.addEventListener('drop', function (e) { dragN = 0; var d = $('.sc-drop', main); if (d) d.remove(); if (!cur || !cur.can_post) return; e.preventDefault(); var f = e.dataTransfer.files[0]; if (f) pick(f); });

  function pick(f) {
    var isPdf = f.type === 'application/pdf' || /\.pdf$/i.test(f.name), isImg = /^image\/(jpeg|png|webp|gif)$/.test(f.type);
    if (!isPdf && !isImg) return snack('Only photos (JPG, PNG, WebP, GIF) and PDF files can be shared.');
    if (f.size > 10 * 1048576 && isPdf) return snack('PDFs can be at most 10 MB.');
    var done = function (blob) {
      file = blob; var a = $('#scAtt'); a.hidden = false;
      a.innerHTML = (isImg ? '<img src="' + URL.createObjectURL(blob) + '" alt="">' : '<i>PDF</i>') + '<span><b>' + esc(blob.name) + '</b><small>' + size(blob.size) + (isImg ? ' · add a caption below (optional)' : '') + '</small></span><button type="button" class="sc-ib" id="scAttX">Remove</button>';
      $('#scAttX').onclick = clearFile; txt.placeholder = 'Add a caption (optional)'; txt.focus();
    };
    if (isImg && f.type !== 'image/gif' && (f.size > 1.5 * 1048576)) shrink(f, done); else done(f);
  }
  // big phone photos are scaled down before upload (quicker on mobile data; the server re-encodes anyway)
  function shrink(f, cb) {
    var img = new Image(), url = URL.createObjectURL(f);
    img.onload = function () {
      var k = Math.min(1, 1600 / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement('canvas');
      c.width = Math.round(img.naturalWidth * k); c.height = Math.round(img.naturalHeight * k);
      var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(url);
      c.toBlob(function (b) { if (!b) return cb(f); try { cb(new File([b], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })); } catch (e) { b.name = f.name.replace(/\.\w+$/, '') + '.jpg'; cb(b); } }, 'image/jpeg', 0.85);
    };
    img.onerror = function () { URL.revokeObjectURL(url); cb(f); };
    img.src = url;
  }
  function clearFile() { file = null; var a = $('#scAtt'); a.hidden = true; a.innerHTML = ''; txt.placeholder = 'Type a message'; }

  var tmpId = 0;
  function send() {
    if (!cur || !cur.id) return;
    var t = txt.value.trim(); if (!t && !file) return txt.focus();
    var f = file; txt.value = ''; grow(); clearFile(); sendNow(t, f);
  }
  function sendNow(t, f) {
    var id = 'p' + (++tmpId), isImg = f && /^image\//.test(f.type);
    var p = { id: id, pending: true, mine: true, uid: ME, kind: f ? (isImg ? 'image' : 'file') : 'text', body: t, at: '', file: f && f.name, size: f && f.size, blob: f, local: isImg ? URL.createObjectURL(f) : null };
    p.at = (function (d) { var z = function (n) { return (n < 10 ? '0' : '') + n; }; return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()) + ' ' + z(d.getHours()) + ':' + z(d.getMinutes()) + ':' + z(d.getSeconds()); })(new Date());
    msgs[id] = p; render('bottom');
    var prog = $('#scProg'), bar = prog.firstElementChild;
    if (f) { prog.hidden = false; bar.style.width = '0'; }
    var gid = cur.id;
    post('send', { g: gid, text: t, file: f || null }, f ? function (x) { bar.style.width = Math.round(x * 100) + '%'; } : null).then(function (j) {
      prog.hidden = true;
      if (j.error) { p.pending = false; p.failed = true; render(); return snack(j.error, null, null, 6000); }
      p.sid = j.id; if (msgs[j.id]) { delete msgs[id]; render(); } if (cur && cur.id === gid) poll();
    }).catch(function (e) { prog.hidden = true; p.pending = false; p.failed = true; if (cur && cur.id === gid) render(); snack(e.message, null, null, 6000); });
  }

  /* ----------------------------------------------------------- polling */
  function markRead() { if (cur && lastId > readSent && !document.hidden && root.classList.contains('conv')) { readSent = lastId; return lastId; } return ''; }
  function poll(withList) {
    var q = { list: withList ? 1 : '' };
    if (cur && cur.id && since) { q.g = cur.id; q.after = lastId; q.since = since; q.read = markRead(); }
    if (!q.g && !q.list) return Promise.resolve();
    var gid = cur && cur.id;
    return get('poll', q).then(function (j) {
      if (j.groups) { groups = j.groups; if (cur) groups.forEach(function (g) { if (g.id === cur.id && document.visibilityState === 'visible' && root.classList.contains('conv')) g.unread = 0; }); drawGroups(); }
      if (!gid || !cur || cur.id !== gid) return;
      if (j.gone) { closeConv(); snack('You’re no longer in that group.'); return; }
      since = j.now || since;
      var changed = j.changed || [];
      changed.forEach(function (m) { msgs[m.id] = m; });
      if ((j.msgs && j.msgs.length) || changed.length) { add(j.msgs || []); var r = markRead(); if (r) get('poll', { g: gid, after: lastId, since: since, read: r }).catch(function () {}); }
    }).catch(function () {});
  }
  function load(withList) { return poll(withList); }
  function loop() {
    clearTimeout(polling);
    polling = setTimeout(function () { tick++; poll(tick % 3 === 0 || !cur).then(loop, loop); }, document.hidden ? 15000 : 4000);
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(true); loop(); } });

  /* ------------------------------------------------------------ sizing */
  function fit() { var top = root.getBoundingClientRect().top + window.scrollY, h = window.innerHeight - (top - window.scrollY) - 14; root.style.height = Math.max(420, Math.min(h, 2000)) + 'px'; }
  window.addEventListener('resize', fit); fit(); setTimeout(fit, 300);

  get('poll', { list: 1 }).then(function (j) { groups = j.groups || []; drawGroups(); if (OPEN && groups.some(function (g) { return g.id === OPEN; })) openGroup(OPEN); else if (!OPEN && groups.length && window.innerWidth > 760) openGroup(groups[0].id); loop(); })
    .catch(function () { list.innerHTML = '<div class="sc-empty">Could not load the chat. Check your connection and reload.</div>'; });
})();
</script>
