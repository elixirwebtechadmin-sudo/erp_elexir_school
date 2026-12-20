<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
[hidden]{display:none!important}
.cg-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px}
.cg-card{background:var(--surface,#fff);border:1px solid var(--line,#eadfce);border-radius:18px;padding:14px;display:grid;gap:10px;align-content:start}
.cg-card.arch{opacity:.65}
.cg-top{display:flex;gap:10px;align-items:center}.cg-av{width:44px;height:44px;border-radius:14px;color:#fff;font-weight:800;display:grid;place-items:center;flex:0 0 auto}
.cg-top b{display:block;font-size:15.5px}.cg-top small{color:var(--muted,#7a6a55);font-size:12.5px}
.cg-chips{display:flex;flex-wrap:wrap;gap:6px}.cg-chip{font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:99px;background:var(--surface-2,#f6efe3)}
.cg-chip.k{background:color-mix(in srgb,var(--c-blue,#2563eb) 12%,transparent);color:var(--c-blue,#2563eb)}
.cg-stats{display:flex;gap:16px;font-size:12.5px;color:var(--muted,#7a6a55)}.cg-stats b{color:var(--ink,#1b1b1b);font-size:15px;display:block}
.cg-acts{display:flex;flex-wrap:wrap;gap:6px}.cg-acts .btn{padding:6px 10px;font-size:12.5px}
.cg-empty{padding:40px 20px;text-align:center;color:var(--muted,#7a6a55);border:1.5px dashed var(--line,#eadfce);border-radius:18px}
.cg-form{display:grid;gap:14px;padding:4px 2px}
.cg-kind{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.cg-kind label{position:relative;border:1.5px solid var(--line,#eadfce);border-radius:14px;padding:10px;cursor:pointer;display:grid;gap:2px;font-size:13px}
.cg-kind label b{font-size:13.5px}.cg-kind label small{color:var(--muted,#7a6a55);font-size:11.5px;line-height:1.35}
.cg-kind input{position:absolute;opacity:0;pointer-events:none}
.cg-kind label:has(input:checked){border-color:var(--brand,#5b3cc4);background:color-mix(in srgb,var(--brand,#5b3cc4) 8%,transparent)}
.cg-kind label:has(input:focus-visible){outline:2px solid var(--brand,#5b3cc4)}
.cg-des{display:flex;flex-wrap:wrap;gap:6px}
.cg-des label{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line,#eadfce);border-radius:99px;padding:5px 11px;font-size:13px;cursor:pointer}
.cg-des label:has(input:checked){border-color:var(--brand,#5b3cc4);background:color-mix(in srgb,var(--brand,#5b3cc4) 10%,transparent);font-weight:700}
.cg-des small{color:var(--muted,#7a6a55)}
.cg-pk-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px}.cg-pk-bar input,.cg-pk-bar select{flex:1;min-width:140px}
.cg-pk{border:1px solid var(--line,#eadfce);border-radius:14px;max-height:300px;overflow-y:auto}
.cg-pr{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:10px;align-items:center;padding:8px 12px;border-bottom:1px solid var(--line,#eadfce);font-size:13px}
.cg-pk input[type=checkbox],.cg-des input[type=checkbox],.cg-sw input[type=checkbox]{width:16px!important;height:16px!important;min-height:0!important;padding:0!important;margin:0!important;flex:0 0 auto;accent-color:var(--brand,#5b3cc4)}
.cg-pk label.cg-pr{margin:0!important;font-weight:400;text-transform:none;letter-spacing:0}
.cg-pr:last-child{border-bottom:0}.cg-pr small{color:var(--muted,#7a6a55)}
.cg-pr .cg-adm{display:inline-flex;gap:5px;align-items:center;font-size:11.5px;font-weight:700;color:var(--muted,#7a6a55);cursor:pointer;white-space:nowrap}
.cg-pr.auto{background:var(--surface-2,#f6efe3)}
.cg-sum{font-size:12.5px;color:var(--muted,#7a6a55);margin-top:6px}
.cg-col{display:flex;gap:8px;flex-wrap:wrap}.cg-col label{width:30px;height:30px;border-radius:10px;cursor:pointer;display:block;position:relative}
.cg-col input{position:absolute;opacity:0}.cg-col label:has(input:checked){box-shadow:0 0 0 3px var(--surface,#fff),0 0 0 5px currentColor}
.cg-sw{display:flex;gap:10px;align-items:flex-start;font-size:13.5px;cursor:pointer}.cg-sw small{display:block;color:var(--muted,#7a6a55);font-size:12px}
@media (max-width:640px){.cg-kind{grid-template-columns:minmax(0,1fr)}}
</style>
<section class="page-head">
  <div><h1>Staff chat groups</h1><p>Make groups for chatting with staff. Pick staff by name, by designation (new staff with that designation join automatically), or include all staff. Group admins can delete anyone’s message.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/staff-chat', 'attr') ?>"><?= ic('chat') ?>Open chat</a><button type="button" class="btn btn-brand" id="btnNew"><?= ic('plus') ?>New group</button></div>
</section>
<div id="cgList"></div>

<div class="modal" id="cgModal" role="dialog" aria-modal="true" aria-labelledby="cgT">
  <form class="sheet" id="cgForm" style="max-width:720px" novalidate>
    <div class="sheet-head"><h2 id="cgT">New group</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="cg-form">
      <input type="hidden" id="gId">
      <div class="field"><label for="gName">Group name</label><input id="gName" maxlength="80" required placeholder="e.g. All Teachers, Primary Wing, Exam Committee"></div>
      <div class="field"><label for="gDesc">About (optional)</label><input id="gDesc" maxlength="255" placeholder="What this group is for"></div>
      <div class="field"><label>Colour</label><div class="cg-col" id="gColor"></div></div>
      <div class="field"><label>Who is in this group?</label>
        <div class="cg-kind">
          <label><input type="radio" name="gKind" value="members" checked><b>Pick staff</b><small>Tick names from the list</small></label>
          <label><input type="radio" name="gKind" value="designation"><b>By designation</b><small>e.g. all TGTs – kept up to date</small></label>
          <label><input type="radio" name="gKind" value="all"><b>All staff</b><small>Everyone, including new staff</small></label>
        </div>
      </div>
      <div class="field" id="gDesWrap" hidden><label>Designations</label><div class="cg-des" id="gDes"></div></div>
      <div class="field" id="gPickWrap">
        <label id="gPickLab">Staff</label>
        <div class="cg-pk-bar"><input type="search" id="gFind" placeholder="Search name or code…"><select id="gFilt"><option value="">All designations</option></select><button type="button" class="btn btn-ghost" id="gAll">Tick shown</button><button type="button" class="btn btn-ghost" id="gNone">Clear</button></div>
        <div class="cg-pk" id="gPick"></div>
        <div class="cg-sum" id="gSum"></div>
      </div>
      <label class="cg-sw"><input type="checkbox" id="gAdmOnly"><span><b>Only admins can post</b><small>For announcements: school admins and group admins post, everyone else reads.</small></span></label>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="gSave">Save group</button></div>
  </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var STAFF = <?= $J(array_values(array_filter($staff, static fn ($s) => $s['status'] === 'Active'))) ?>, DES = <?= $J($designations) ?>, groups = <?= $J($groups) ?>;
  var BASE = <?= $J($base . '/staff-chat') ?>, COLORS = ['#5B3CC4', '#0E7C66', '#C2410C', '#2563EB', '#B4237A', '#7C5E10', '#0F766E', '#9333EA'];
  var initials = function (s) { return String(s).trim().split(/\s+/).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase(); };
  var picked = {}, admins = {};
  var desCount = {}; STAFF.forEach(function (s) { desCount[s.designation] = (desCount[s.designation] || 0) + 1; });

  function draw() {
    if (!groups.length) { $('#cgList').innerHTML = '<div class="cg-empty"><b>No chat groups yet.</b><br>Make one for all teachers, a wing, a committee or a designation.</div>'; return; }
    $('#cgList').innerHTML = '<div class="cg-list">' + groups.map(function (g) {
      var kind = g.kind === 'all' ? 'All staff' : g.kind === 'designation' ? 'By designation' : 'Picked staff';
      var chips = '<span class="cg-chip k">' + kind + '</span>' + (g.kind === 'designation' ? g.designations.map(function (d) { return '<span class="cg-chip">' + esc(d) + '</span>'; }).join('') : '') +
        (+g.admins_only ? '<span class="cg-chip">Only admins post</span>' : '') + (g.archived_at ? '<span class="cg-chip">Archived</span>' : '');
      return '<div class="cg-card' + (g.archived_at ? ' arch' : '') + '"><div class="cg-top"><span class="cg-av" style="background:' + (g.color || COLORS[g.id * 3 % 8]) + '">' + esc(initials(g.name)) + '</span><span><b>' + esc(g.name) + '</b><small>' + esc(g.description || 'Created by ' + (g.created_by_name || '—')) + '</small></span></div>' +
        '<div class="cg-chips">' + chips + '</div>' +
        '<div class="cg-stats"><span><b>' + g.members + '</b>members</span><span><b>' + g.messages + '</b>messages</span><span><b>' + (g.last_at ? new Date(g.last_at.replace(' ', 'T')).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' }) : '—') + '</b>last message</span></div>' +
        '<div class="cg-acts">' + (g.archived_at ? '' : '<a class="btn btn-ghost" href="' + BASE + '?g=' + g.id + '">Open chat</a><button type="button" class="btn btn-ghost" data-edit="' + g.id + '">Edit</button>') +
        '<a class="btn btn-ghost" href="' + BASE + '/log?g=' + g.id + '">Log</a>' +
        '<button type="button" class="btn btn-ghost" data-arch="' + g.id + '">' + (g.archived_at ? 'Un-archive' : 'Archive') + '</button>' +
        (+g.messages ? '' : '<button type="button" class="btn btn-ghost" data-del="' + g.id + '" style="color:var(--c-red)">Delete</button>') + '</div></div>';
    }).join('') + '</div>';
  }

  // ------------------------------------------------------------ form
  $('#gColor').innerHTML = COLORS.map(function (c, i) { return '<label style="background:' + c + ';color:' + c + '" title="Colour ' + (i + 1) + '"><input type="radio" name="gCol" value="' + c + '" aria-label="Colour ' + (i + 1) + '"></label>'; }).join('');
  $('#gFilt').innerHTML += DES.map(function (d) { return '<option>' + esc(d) + '</option>'; }).join('');
  $('#gDes').innerHTML = DES.map(function (d) { return '<label><input type="checkbox" value="' + esc(d) + '">' + esc(d) + ' <small>' + (desCount[d] || 0) + '</small></label>'; }).join('') || '<span class="muted">No designations yet – set them on staff profiles.</span>';
  function kind() { return document.querySelector('input[name=gKind]:checked').value; }
  function desSel() { return [].slice.call(document.querySelectorAll('#gDes input:checked')).map(function (i) { return i.value; }); }
  function autoIn(s) { var k = kind(); return k === 'all' || (k === 'designation' && desSel().indexOf(s.designation) > -1); }
  function drawPick() {
    var q = $('#gFind').value.trim().toLowerCase(), f = $('#gFilt').value, k = kind();
    $('#gDesWrap').hidden = k !== 'designation';
    $('#gPickLab').textContent = k === 'members' ? 'Staff in this group' : 'Members (ticked automatically) · extra people and group admins';
    var rows = STAFF.filter(function (s) { return (!f || s.designation === f) && (!q || (s.name + ' ' + (s.employee_code || '')).toLowerCase().indexOf(q) > -1); })
      .sort(function (x, y) { return ((autoIn(y) || picked[y.id]) ? 1 : 0) - ((autoIn(x) || picked[x.id]) ? 1 : 0); });   // members first
    $('#gPick').innerHTML = rows.map(function (s) {
      var auto = autoIn(s), on = auto || picked[s.id];
      return '<label class="cg-pr' + (auto ? ' auto' : '') + '"><input type="checkbox" data-m="' + s.id + '"' + (on ? ' checked' : '') + (auto ? ' disabled' : '') + '><span><b>' + esc(s.name) + '</b> <small>' + esc(s.designation || '') + (s.department ? ' · ' + esc(s.department) : '') + (auto ? ' · automatic' : '') + '</small></span>' +
        '<span class="cg-adm"><input type="checkbox" data-a="' + s.id + '"' + (admins[s.id] ? ' checked' : '') + (on ? '' : ' disabled') + '>Group admin</span></label>';
    }).join('') || '<div style="padding:14px" class="muted">No staff match.</div>';
    var n = STAFF.filter(function (s) { return autoIn(s) || picked[s.id]; }).length, a = Object.keys(admins).filter(function (id) { return admins[id]; }).length;
    $('#gSum').textContent = n + ' member' + (n === 1 ? '' : 's') + (a ? ' · ' + a + ' group admin' + (a === 1 ? '' : 's') : '') + ' · school admins can always see and post in every group';
  }
  $('#gPick').addEventListener('change', function (e) {
    var t = e.target;
    if (t.dataset.m) { picked[t.dataset.m] = t.checked; if (!t.checked) admins[t.dataset.m] = false; }
    if (t.dataset.a) admins[t.dataset.a] = t.checked;
    drawPick();
  });
  document.querySelectorAll('input[name=gKind]').forEach(function (r) { r.addEventListener('change', drawPick); });
  $('#gDes').addEventListener('change', drawPick);
  $('#gFind').addEventListener('input', drawPick); $('#gFilt').addEventListener('change', drawPick);
  $('#gAll').onclick = function () { document.querySelectorAll('#gPick [data-m]:not(:disabled)').forEach(function (i) { picked[i.dataset.m] = true; }); drawPick(); };
  $('#gNone').onclick = function () { picked = {}; admins = {}; drawPick(); };

  function edit(g) {
    $('#cgT').textContent = g ? 'Edit group' : 'New group';
    $('#gId').value = g ? g.id : ''; $('#gName').value = g ? g.name : ''; $('#gDesc').value = g ? (g.description || '') : '';
    document.querySelector('input[name=gKind][value=' + (g ? g.kind : 'members') + ']').checked = true;
    document.querySelectorAll('#gDes input').forEach(function (i) { i.checked = !!g && g.designations.indexOf(i.value) > -1; });
    var c = document.querySelector('input[name=gCol][value="' + ((g && g.color) || COLORS[0]) + '"]') || document.querySelector('input[name=gCol]'); c.checked = true;
    $('#gAdmOnly').checked = !!(g && +g.admins_only);
    picked = {}; admins = {}; (g ? g.member_ids : []).forEach(function (id) { picked[id] = true; }); (g ? g.admin_ids : []).forEach(function (id) { admins[id] = true; });
    $('#gFind').value = ''; $('#gFilt').value = ''; drawPick(); openModal('cgModal');
  }
  $('#btnNew').onclick = function () { edit(null); };
  $('#cgForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var k = kind(), mem = Object.keys(picked).filter(function (id) { return picked[id]; });
    var adm = Object.keys(admins).filter(function (id) { return admins[id] && (picked[id] || autoIn(STAFF.filter(function (s) { return s.id == id; })[0] || {})); });
    if (!$('#gName').value.trim()) return U.notify.error('Give the group a name.');
    if (k === 'members' && !mem.length) return U.notify.error('Tick at least one staff member.');
    if (k === 'designation' && !desSel().length) return U.notify.error('Pick at least one designation.');
    var btn = $('#gSave'); btn.disabled = true;
    ewtPost(BASE + '/groups', { id: $('#gId').value, name: $('#gName').value, description: $('#gDesc').value, kind: k, color: (document.querySelector('input[name=gCol]:checked') || {}).value || '',
      admins_only: $('#gAdmOnly').checked ? 1 : '', 'members[]': mem, 'admins[]': adm, 'designations[]': k === 'designation' ? desSel() : [] })
      .then(function (j) { btn.disabled = false; if (j.error) return U.notify.error(j.error); groups = j.groups; draw(); document.querySelector('#cgModal [data-close]').click(); U.notify.success(j.message); })
      .catch(function () { btn.disabled = false; U.notify.error('Could not save. Please try again.'); });
  });

  $('#cgList').addEventListener('click', function (e) {
    var t = e.target.closest('button'); if (!t) return;
    var g = groups.filter(function (x) { return x.id == (t.dataset.edit || t.dataset.arch || t.dataset.del); })[0]; if (!g) return;
    if (t.dataset.edit) return edit(g);
    if (t.dataset.arch) {
      var arch = !g.archived_at;
      U.confirm({ title: arch ? 'Archive “' + g.name + '”?' : 'Un-archive “' + g.name + '”?', text: arch ? 'Staff will no longer see this group. The chat history and log are kept, and you can un-archive it later.' : 'Members will see the group and its history again.', confirmText: arch ? 'Archive' : 'Un-archive' })
        .then(function (ok) { if (ok) ewtPost(BASE + '/groups/' + g.id + '/archive', {}).then(function (j) { if (j.error) return U.notify.error(j.error); groups = j.groups; draw(); U.notify.success(j.message); }); });
    }
    if (t.dataset.del) {
      U.confirm({ title: 'Delete “' + g.name + '”?', text: 'The group has no messages, so nothing is lost.', danger: true, confirmText: 'Delete' })
        .then(function (ok) { if (ok) ewtPost(BASE + '/groups/' + g.id + '/delete', {}).then(function (j) { if (j.error) return U.notify.error(j.error); groups = j.groups; draw(); U.notify.success(j.message); }); });
    }
  });
  draw();
})();
</script>
<?= $this->endSection() ?>
