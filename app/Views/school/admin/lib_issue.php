<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
[hidden]{display:none!important}
.ix{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:16px;align-items:start}@media(max-width:1000px){.ix{grid-template-columns:1fr}}.ix>*{min-width:0}
.sbox{position:relative}
.sin{display:flex;align-items:center;gap:8px;border:1.5px solid var(--line);border-radius:14px;padding:0 12px;background:var(--surface)}
.sin:focus-within{border-color:var(--school);box-shadow:0 0 0 3px color-mix(in srgb,var(--school) 16%,transparent)}
.sin input{border:0!important;outline:0;background:transparent;min-height:48px;font:inherit;font-size:15px;width:100%;min-width:0;box-shadow:none!important;padding:0!important;color:var(--ink)}
.sin .ico{width:18px;height:18px;color:var(--muted);flex:0 0 auto}
.res{position:absolute;left:0;right:0;top:calc(100% + 4px);background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:0 12px 30px rgba(0,0,0,.14);max-height:340px;overflow:auto;z-index:10}
.res button{all:unset;box-sizing:border-box;display:flex;gap:10px;align-items:center;width:100%;padding:9px 12px;cursor:pointer;font-size:13.5px}
.res button:hover,.res button:focus{background:var(--surface-2)}.res small{color:var(--muted)}.res .emp{padding:12px;color:var(--muted);font-size:13px}
.av{width:38px;height:38px;border-radius:12px;background:var(--surface-2);display:grid;place-items:center;font-weight:800;font-size:13px;color:var(--muted);flex:0 0 auto;overflow:hidden}.av img{width:100%;height:100%;object-fit:cover}
.tag{font-size:10.5px;font-weight:800;padding:1px 7px;border-radius:99px;background:var(--surface-2);color:var(--muted);text-transform:uppercase}
.mcard{display:flex;gap:12px;align-items:center;padding:12px;border-radius:14px;border:1.5px solid var(--school);background:color-mix(in srgb,var(--school) 6%,var(--surface));margin-top:12px}
.mcard .av{width:54px;height:54px;border-radius:16px;font-size:17px}.mcard b{font-size:16px;display:block}.mcard small{color:var(--muted);font-size:12.5px}
.mcard .x{margin-left:auto}
.lim{display:flex;justify-content:space-between;font-size:12.5px;margin:12px 2px 6px;color:var(--muted)}.lim b{color:var(--ink)}
.held{display:grid;gap:6px}.held div{display:flex;gap:10px;align-items:center;padding:8px 10px;border:1px solid var(--line);border-radius:12px;font-size:13px}
.held div span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.held .late{color:var(--c-red);font-weight:700;white-space:nowrap}.held .ok{color:var(--muted);white-space:nowrap;font-size:12px}
.cart{display:grid;gap:8px;margin-top:12px}
.ci{display:flex;gap:10px;align-items:center;padding:10px 12px;border:1px solid var(--line);border-radius:12px;background:var(--surface)}
.ci .acc{font-weight:800;font-size:12.5px;padding:3px 8px;border-radius:8px;background:color-mix(in srgb,var(--school) 12%,var(--surface));color:var(--school);white-space:nowrap}
.ci span.t{flex:1;min-width:0}.ci span.t b{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13.5px}.ci small{color:var(--muted)}
.ci button{border:0;background:none;color:var(--c-red);font-size:16px;cursor:pointer}
.empty2{border:1.5px dashed var(--line);border-radius:14px;padding:18px;text-align:center;color:var(--muted);font-size:13px}
.ifoot{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px;margin-top:14px}@media(max-width:520px){.ifoot{grid-template-columns:1fr}}.ifoot>*{min-width:0}
.ifoot input{max-width:100%}
.st{font-size:11px;font-weight:800;padding:2px 8px;border-radius:99px}.st.Available{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}.st.other{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
</style>
<section class="page-head">
  <div><h1>Issue book</h1><p>Find the student or staff member, then scan or type the accession numbers (or search a title). Return by date is today + <?= (int) $s['loan_days'] ?> days; you can change it.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/library/return', 'attr') ?>"><?= ic('refresh') ?>Return book</a></div>
</section>
<div class="ix">
  <section class="card">
    <div class="card-head" style="margin-bottom:10px"><h2>1. Who is borrowing?</h2></div>
    <div class="sbox"><div class="sin"><?= ic('search') ?><input id="mq" type="search" placeholder="Student or staff: name, admission no., mobile…" autocomplete="off" aria-label="Find member"></div><div class="res" id="mres" hidden></div></div>
    <div id="mBox"><div class="empty2" style="margin-top:12px">No one chosen yet.</div></div>
  </section>
  <section class="card">
    <div class="card-head" style="margin-bottom:10px"><h2>2. Books</h2></div>
    <div class="sbox"><div class="sin"><?= ic('book') ?><input id="bq" type="search" placeholder="Scan / type accession no. and press Enter, or search a title" autocomplete="off" aria-label="Find book"></div><div class="res" id="bres" hidden></div></div>
    <div class="cart" id="cart"><div class="empty2">Books you add appear here.</div></div>
    <div class="ifoot">
      <div class="field" style="margin:0"><label for="due">Return by</label><input type="date" id="due" value="<?= esc($due, 'attr') ?>" min="<?= date('Y-m-d') ?>"></div>
      <div class="field" style="margin:0"><label for="note">Note (optional)</label><input id="note" maxlength="150" placeholder="e.g. for project work"></div>
    </div>
    <button class="btn btn-brand" type="button" id="issueBtn" disabled style="width:100%;margin-top:14px;min-height:48px;font-size:15px;justify-content:center"><?= ic('check') ?><span>Issue</span></button>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/library/') ?>, photo = <?= json_encode(base_url()) ?>;
  var member = null, held = [], limit = 0, cart = [];
  var get = function (u) { return fetch(base + u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  var ini = function (n) { return String(n || '?').split(' ').map(function (x) { return x[0]; }).slice(0, 2).join('').toUpperCase(); };
  var av = function (m) { return '<span class="av">' + (m.photo_url ? '<img src="' + esc(/^https?:/.test(m.photo_url) ? m.photo_url : photo + m.photo_url.replace(/^\//, '')) + '" alt="">' : esc(ini(m.name))) + '</span>'; };
  var dmy = function (d) { return d ? new Date(d + 'T00:00').toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : ''; };
  var debounce = function (fn, ms) { var t; return function () { var a = arguments, s = this; clearTimeout(t); t = setTimeout(function () { fn.apply(s, a); }, ms); }; };
  var hideAll = function () { $('#mres').hidden = true; $('#bres').hidden = true; };
  document.addEventListener('click', function (e) { if (!e.target.closest('.sbox')) hideAll(); });

  /* member */
  $('#mq').addEventListener('input', debounce(function () { var q = $('#mq').value.trim(); if (q.length < 2) { $('#mres').hidden = true; return; }
    get('members?q=' + encodeURIComponent(q)).then(function (j) {
      $('#mres').innerHTML = j.members.map(function (m, i) { return '<button type="button" data-i="' + i + '">' + av(m) + '<span style="flex:1;min-width:0"><b>' + esc(m.name) + '</b> <span class="tag">' + m.type + '</span><br><small>' + esc([m.info, m.code].filter(Boolean).join(' · ')) + (+m.holding ? ' · has ' + m.holding + ' book' + (+m.holding === 1 ? '' : 's') : '') + '</small></span></button>'; }).join('') || '<div class="emp">No student or staff found.</div>';
      $('#mres').hidden = false; $('#mres')._list = j.members; }); }, 250));
  $('#mres').addEventListener('click', function (e) { var b = e.target.closest('[data-i]'); if (!b) return; var m = this._list[+b.dataset.i]; pick(m.type, m.id); });
  var pick = function (type, id) {
    hideAll(); $('#mq').value = '';
    get('member?type=' + type + '&id=' + id).then(function (j) { member = j.member; held = j.held; limit = j.limit; drawMember(); drawCart(); $('#bq').focus(); });
  };
  var drawMember = function () {
    if (!member) { $('#mBox').innerHTML = '<div class="empty2" style="margin-top:12px">No one chosen yet.</div>'; return; }
    var left = limit - held.length;
    $('#mBox').innerHTML = '<div class="mcard">' + av(member) + '<div style="min-width:0"><b>' + esc(member.name) + '</b><small>' + esc([member.type === 'staff' ? 'Staff' : '', member.info, member.code, member.phone].filter(Boolean).join(' · ')) + '</small></div><button type="button" class="btn btn-ghost x" id="mx" style="min-height:32px;font-size:12.5px">Change</button></div>' +
      '<div class="lim"><span>Has now: <b>' + held.length + '</b> of ' + limit + ' allowed</span><span>' + (left > 0 ? '<b style="color:var(--c-green)">' + left + '</b> more allowed' : '<b style="color:var(--c-red)">Limit reached</b>') + '</span></div>' +
      '<div class="held">' + (held.map(function (h) { return '<div><span title="' + esc(h.title) + '"><b>' + esc(h.accession_no) + '</b> · ' + esc(h.title) + '</span>' + (+h.late > 0 ? '<span class="late">' + h.late + ' day' + (+h.late === 1 ? '' : 's') + ' late</span>' : '<span class="ok">due ' + dmy(h.due_on) + '</span>') + '</div>'; }).join('') || '<div class="small muted" style="border-style:dashed">No books with them now.</div>') + '</div>';
    $('#mx').onclick = function () { member = null; held = []; drawMember(); drawCart(); $('#mq').focus(); };
  };

  /* books */
  var add = function (c) {
    if (c.status !== 'Available') { U.notify.error('Copy ' + c.accession_no + ' is ' + c.status.toLowerCase() + (c.holder ? ' (with ' + c.holder + ', due ' + dmy(c.due_on) + ')' : '') + '.'); return; }
    if (cart.some(function (x) { return +x.id === +c.id; })) { U.notify.info(c.accession_no + ' is already in the list.'); return; }
    cart.push(c); drawCart(); $('#bq').value = ''; hideAll(); $('#bq').focus();
  };
  var drawCart = function () {
    $('#cart').innerHTML = cart.map(function (c, i) { return '<div class="ci"><span class="acc">' + esc(c.accession_no) + '</span><span class="t"><b title="' + esc(c.title) + '">' + esc(c.title) + '</b><small>' + esc([c.author, c.rack ? 'Rack ' + c.rack : ''].filter(Boolean).join(' · ')) + '</small></span><button type="button" data-x="' + i + '" aria-label="Remove ' + esc(c.accession_no) + '">✕</button></div>'; }).join('') || '<div class="empty2">Books you add appear here.</div>';
    var b = $('#issueBtn'); b.disabled = !member || !cart.length;
    b.querySelector('span').textContent = cart.length ? 'Issue ' + cart.length + ' book' + (cart.length === 1 ? '' : 's') + (member ? ' to ' + member.name : '') : 'Issue';
  };
  $('#cart').addEventListener('click', function (e) { var b = e.target.closest('[data-x]'); if (b) { cart.splice(+b.dataset.x, 1); drawCart(); } });
  var findBooks = function (q, enter) {
    get('find-copy?q=' + encodeURIComponent(q)).then(function (j) {
      if (j.exact && enter) { add(j.copies[0]); return; }
      $('#bres').innerHTML = j.copies.map(function (c, i) { return '<button type="button" data-i="' + i + '"><span class="acc" style="font-weight:800;font-size:12px;padding:3px 8px;border-radius:8px;background:var(--surface-2)">' + esc(c.accession_no) + '</span><span style="flex:1;min-width:0"><b>' + esc(c.title) + '</b><br><small>' + esc(c.author || '') + (c.rack ? ' · Rack ' + esc(c.rack) : '') + '</small></span><span class="st ' + (c.status === 'Available' ? 'Available' : 'other') + '">' + c.status + '</span></button>'; }).join('') || '<div class="emp">' + (enter ? 'No copy with accession no. “' + esc(q) + '”, and no available book matches.' : 'No available copy matches.') + '</div>';
      $('#bres').hidden = false; $('#bres')._list = j.copies;
    });
  };
  $('#bq').addEventListener('input', debounce(function () { var q = $('#bq').value.trim(); if (q.length < 2) { $('#bres').hidden = true; return; } findBooks(q, false); }, 300));
  $('#bq').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var q = this.value.trim(); if (q) findBooks(q, true); } });
  $('#bres').addEventListener('click', function (e) { var b = e.target.closest('[data-i]'); if (b) add(this._list[+b.dataset.i]); });

  /* issue */
  var issue = function (over) {
    var b = $('#issueBtn'); b.disabled = true;
    ewtPost(base + 'issue', { member_type: member.type, member_id: member.id, copies: cart.map(function (c) { return c.id; }).join(','), due_on: $('#due').value, note: $('#note').value, over_limit: over ? 1 : '' }).then(function (j) {
      if (j.error) {
        if (j.limit) { U.confirm({ title: 'Over the limit', text: j.error + ' Issue anyway?', confirmText: 'Issue anyway' }).then(function (y) { if (y) issue(true); else drawCart(); }); return; }
        U.notify.error(j.error); drawCart(); return;
      }
      U.notify.success(j.message, { duration: 7000 }); cart = []; $('#note').value = ''; pick(member.type, member.id);
    }).catch(function () { U.notify.error('Not issued. Check the connection and try again.'); drawCart(); });
  };
  $('#issueBtn').onclick = function () { if (!member || !cart.length) return;
    if (!$('#due').value) { U.notify.error('Choose the return date.'); return; }
    U.confirm({ title: 'Issue ' + cart.length + ' book' + (cart.length === 1 ? '' : 's') + '?', text: 'To ' + member.name + ', return by ' + dmy($('#due').value) + '.', confirmText: 'Issue' }).then(function (y) { if (y) issue(false); }); };
  var p = new URLSearchParams(location.search); if (p.get('type') && p.get('id')) pick(p.get('type'), p.get('id')); else $('#mq').focus();
})();
</script>
<?= $this->endSection() ?>
