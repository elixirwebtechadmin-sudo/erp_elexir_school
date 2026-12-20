<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.pm-tabs{display:inline-flex;gap:4px;padding:4px;border:1.5px solid var(--line);border-radius:14px;background:var(--surface);margin-bottom:14px}
.pm-tabs button{border:0;background:transparent;padding:9px 16px;border-radius:10px;font:inherit;font-weight:700;font-size:13.5px;cursor:pointer;color:var(--ink)}.pm-tabs button.on{background:var(--brand,#7a4f00);color:#fff}
.pm-grid{display:grid;grid-template-columns:280px minmax(0,1fr);gap:14px;align-items:start}
@media (max-width:900px){.pm-grid{grid-template-columns:minmax(0,1fr)}}
.pm-list{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:8px;display:grid;gap:2px;max-height:70vh;overflow-y:auto}
.pm-list button{display:flex;justify-content:space-between;gap:8px;border:0;background:transparent;text-align:left;padding:9px 11px;border-radius:11px;font:inherit;cursor:pointer;color:inherit}
.pm-list button:hover{background:var(--surface-2)}.pm-list button.on{background:color-mix(in srgb,var(--brand,#7a4f00) 12%,transparent);font-weight:700}
.pm-list small{color:var(--muted);font-size:11.5px;white-space:nowrap}
.pm-box{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:16px;display:grid;gap:12px}
.pm-box h2{margin:0;font-size:17px}
.pm-t{width:100%;border-collapse:collapse;font-size:13.5px}.pm-t th,.pm-t td{padding:8px 6px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
.pm-t th{font-size:11px;text-transform:uppercase;color:var(--muted)}.pm-t td small{display:block;color:var(--muted);font-size:11.5px}
.pm-lv{display:inline-flex;border:1.5px solid var(--line);border-radius:10px;overflow:hidden}
.pm-lv label{padding:6px 10px;font-size:12.5px;font-weight:700;cursor:pointer;margin:0;position:relative;white-space:nowrap}
.pm-lv input{position:absolute;opacity:0;width:1px;height:1px}
.pm-lv label:has(input:checked){background:var(--brand,#7a4f00);color:#fff}
.pm-lv label.n:has(input:checked){background:var(--surface-2);color:var(--ink)}
.pm-lv label.d:has(input:checked){background:color-mix(in srgb,var(--c-blue) 16%,transparent);color:var(--c-blue)}
.pm-eff{font-size:11.5px;font-weight:800;padding:2px 8px;border-radius:99px;white-space:nowrap}
.pm-eff.full{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}.pm-eff.view{background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue)}.pm-eff.none{color:var(--muted)}
.pm-quick{display:flex;gap:6px;flex-wrap:wrap}
.pm-secs{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,220px),1fr));gap:8px}
.pm-cls{border:1px solid var(--line);border-radius:12px;padding:8px 10px}
.pm-cls b{display:flex;gap:8px;align-items:center;font-size:13.5px}.pm-cls .s{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
.pm-cls label{display:inline-flex;gap:5px;align-items:center;font-size:12.5px;border:1px solid var(--line);border-radius:99px;padding:3px 9px;cursor:pointer;margin:0}
.pm-cls input{width:15px!important;height:15px!important;min-height:0!important;margin:0!important;padding:0!important}
.pm-scope{display:grid;gap:6px}.pm-scope label{display:flex;gap:10px;align-items:flex-start;border:1.5px solid var(--line);border-radius:12px;padding:9px 11px;cursor:pointer;margin:0;font-size:13.5px}
.pm-scope label:has(input:checked){border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 7%,transparent)}
.pm-scope input{width:16px;height:16px;margin:2px 0 0;flex:0 0 auto}.pm-scope small{display:block;color:var(--muted);font-size:12px}
.pm-wrap{overflow-x:auto}
</style>
<section class="page-head">
  <div><h1>Roles &amp; permissions</h1><p>Let teachers and other staff use parts of this panel. Give modules to a <b>designation</b> (everyone with it gets them), then adjust a <b>person</b> if needed – the person’s setting wins. Also choose which <b>classes / sections</b> each person works with, and who may see <b>phone numbers</b>. School admins always have everything.</p></div>
</section>
<div class="pm-tabs" role="tablist"><button type="button" class="on" data-tab="des" role="tab">By designation</button><button type="button" data-tab="staff" role="tab">By staff member</button></div>
<div id="pmDes" class="pm-grid"><nav class="pm-list" id="desList" aria-label="Designations"></nav><section class="pm-box" id="desBox"></section></div>
<div id="pmStaff" class="pm-grid" hidden><div><input type="search" id="stFind" placeholder="Search staff…" aria-label="Search staff" style="width:100%;margin-bottom:8px;min-height:42px;border:1.5px solid var(--line);border-radius:12px;padding:0 12px;background:var(--surface-2);color:var(--ink);font:inherit;box-sizing:border-box"><nav class="pm-list" id="stList" aria-label="Staff"></nav></div><section class="pm-box" id="stBox"><div class="iv-empty">Choose a staff member.</div></section></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s, r) { return (r || document).querySelector(s); };
  var MOD = <?= $J($modules) ?>, SPECIAL = <?= $J(\App\Libraries\Permissions::SPECIAL) ?>, DES = <?= $J($designations) ?>, BYDES = <?= $J((object) $byDes) ?>, STAFF = <?= $J($staff) ?>, COUNT = <?= $J((object) $desCount) ?>;
  var SECTIONS = <?= $J($sections) ?>, SCOPES = <?= $J($scopes) ?>, BASE = <?= $J($base . '/permissions') ?>;
  var keys = Object.keys(MOD), skeys = Object.keys(SPECIAL), cur = DES[0] || null, curStaff = null;
  document.querySelectorAll('[data-tab]').forEach(function (b) { b.onclick = function () { document.querySelectorAll('[data-tab]').forEach(function (x) { x.classList.toggle('on', x === b); }); $('#pmDes').hidden = b.dataset.tab !== 'des'; $('#pmStaff').hidden = b.dataset.tab !== 'staff'; }; });
  function lvl(name, val, opts) { return '<span class="pm-lv">' + opts.map(function (o) { return '<label class="' + (o[2] || '') + '"><input type="radio" name="' + name + '" value="' + o[0] + '"' + (val === o[0] ? ' checked' : '') + '>' + o[1] + '</label>'; }).join('') + '</span>'; }
  var N3 = [['', 'No access', 'n'], ['view', 'View'], ['full', 'Full']];
  /* ---------------- by designation */
  function drawDesList() {
    $('#desList').innerHTML = DES.map(function (d) { var n = Object.keys(BYDES[d] || {}).filter(function (k) { return MOD[k]; }).length; return '<button type="button" data-d="' + esc(d) + '" class="' + (d === cur ? 'on' : '') + '"><span>' + esc(d) + '</span><small>' + (COUNT[d] || 0) + ' staff · ' + n + ' modules</small></button>'; }).join('') || '<div class="iv-muted iv-small" style="padding:10px">No designations yet – add them in Staff Mgmt → Designations.</div>';
  }
  function drawDes() {
    if (!cur) { $('#desBox').innerHTML = '<div class="iv-empty">No designation selected.</div>'; return; }
    var p = BYDES[cur] || {};
    $('#desBox').innerHTML = '<div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center"><h2>' + esc(cur) + ' <small class="iv-muted" style="font-size:13px">· ' + (COUNT[cur] || 0) + ' staff</small></h2><div class="pm-quick"><button type="button" class="btn btn-ghost" data-all="view">All view</button><button type="button" class="btn btn-ghost" data-all="full">All full</button><button type="button" class="btn btn-ghost" data-all="">Clear</button></div></div>' +
      '<div class="pm-wrap"><table class="pm-t"><thead><tr><th>Module</th><th>Access</th></tr></thead><tbody>' + keys.map(function (k) { return '<tr data-k="' + k + '"><td><b>' + esc(MOD[k][0]) + '</b><small>' + esc(MOD[k][3]) + '</small></td><td>' + lvl('d_' + k, p[k] || '', N3) + '</td></tr>'; }).join('') +
      skeys.map(function (k) { return '<tr data-k="' + k + '"><td><b>🔒 ' + esc(SPECIAL[k][0]) + '</b><small>' + esc(SPECIAL[k][1]) + '</small></td><td>' + lvl('d_' + k, p[k] ? 'view' : '', [['', 'No', 'n'], ['view', 'Yes']]) + '</td></tr>'; }).join('') + '</tbody></table></div>' +
      '<p class="iv-small iv-muted" style="margin:0"><b>View</b> = open the pages. <b>Full</b> = also add, change, collect and delete. Login Mgmt and Roles &amp; Permissions stay with school admins.</p>' +
      '<div style="display:flex;justify-content:flex-end"><button type="button" class="btn btn-brand" id="desSave">Save for every ' + esc(cur) + '</button></div>';
    $('#desBox').querySelectorAll('[data-all]').forEach(function (b) { b.onclick = function () { keys.forEach(function (k) { var r = $('#desBox input[name="d_' + k + '"][value="' + b.dataset.all + '"]'); if (r) r.checked = true; }); }; });
    $('#desSave').onclick = function () {
      var o = {}; keys.concat(skeys).forEach(function (k) { var r = $('#desBox input[name="d_' + k + '"]:checked'); if (r && r.value) o[k] = r.value; });
      ewtPost(BASE + '/designation', { designation: cur, perms: JSON.stringify(o) }).then(function (j) { if (j.error) return U.notify.error(j.error); BYDES[cur] = o; U.notify.success(j.message); drawDesList(); });
    };
  }
  $('#desList').onclick = function (e) { var b = e.target.closest('[data-d]'); if (!b) return; cur = b.dataset.d; drawDesList(); drawDes(); };
  drawDesList(); drawDes();
  /* ---------------- by staff */
  function summary(s) { if (s.role_key === 'school_admin') return 'School admin – everything'; var n = s.perms ? Object.keys(s.perms).filter(function (k) { return MOD[k]; }).length : 0; return n ? n + ' module' + (n === 1 ? '' : 's') : 'Staff portal only'; }
  function drawStaffList() {
    var q = $('#stFind').value.trim().toLowerCase();
    $('#stList').innerHTML = STAFF.filter(function (s) { return !q || (s.name + ' ' + s.designation + ' ' + (s.employee_code || '')).toLowerCase().indexOf(q) > -1; }).map(function (s) {
      return '<button type="button" data-s="' + s.id + '" class="' + (curStaff && +curStaff === +s.id ? 'on' : '') + '"' + (s.status === 'Active' ? '' : ' style="opacity:.55"') + '><span>' + esc(s.name) + '<br><small>' + esc(s.designation || (s.role_key === 'school_admin' ? 'School admin' : '—')) + '</small></span><small>' + esc(summary(s)) + '</small></button>';
    }).join('');
  }
  $('#stFind').oninput = drawStaffList;
  $('#stList').onclick = function (e) { var b = e.target.closest('[data-s]'); if (b) openStaff(+b.dataset.s); };
  function openStaff(id) {
    curStaff = id; drawStaffList();
    fetch(BASE + '/staff/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      var u = j.u, box = $('#stBox');
      if (u.role_key === 'school_admin') { box.innerHTML = '<h2>' + esc(u.name) + '</h2><div class="note green"><span><b>School admin</b> – can use every module, all classes and see phone numbers. Nothing to set.</span></div>'; return; }
      var eff = function (k) { var o = j.own[k]; return o ? (o === 'none' ? '' : o) : (j.des[k] || ''); };
      var tag = function (v) { return '<span class="pm-eff ' + (v || 'none') + '">' + (v === 'full' ? 'Full' : v === 'view' ? 'View' : 'No access') + '</span>'; };
      var byClass = {}; SECTIONS.forEach(function (s) { (byClass[s.class_id] = byClass[s.class_id] || { name: s.class_name, secs: [] }).secs.push(s); });
      box.innerHTML = '<h2>' + esc(u.name) + ' <small class="iv-muted" style="font-size:13px">· ' + esc(u.designation || 'no designation') + (u.status === 'Active' ? '' : ' · switched off') + '</small></h2>' +
        '<p class="iv-small iv-muted" style="margin:0">“As designation” follows ' + (u.designation ? '<b>' + esc(u.designation) + '</b>' : 'the designation (none set)') + '. Choose No access / View / Full to set this person differently.</p>' +
        '<div class="pm-wrap"><table class="pm-t"><thead><tr><th>Module</th><th>Designation gives</th><th>This person</th><th>Result</th></tr></thead><tbody>' +
        keys.concat(skeys).map(function (k) {
          var sp = !MOD[k], o = j.own[k] ? j.own[k] : 'des';
          var opts = sp ? [['des', 'As designation', 'd'], ['none', 'No', 'n'], ['view', 'Yes']] : [['des', 'As designation', 'd'], ['none', 'No access', 'n'], ['view', 'View'], ['full', 'Full']];
          return '<tr data-k="' + k + '"><td><b>' + (sp ? '🔒 ' : '') + esc(sp ? SPECIAL[k][0] : MOD[k][0]) + '</b><small>' + esc(sp ? SPECIAL[k][1] : MOD[k][3]) + '</small></td><td>' + tag(j.des[k] || '') + '</td><td>' + lvl('s_' + k, o, opts) + '</td><td data-eff>' + tag(eff(k)) + '</td></tr>';
        }).join('') + '</tbody></table></div>' +
        '<div class="pm-quick"><button type="button" class="btn btn-ghost" data-reset>Everything as designation</button></div>' +
        '<h2 style="font-size:15px;margin-top:6px">Classes &amp; sections</h2><div class="pm-scope">' + Object.keys(SCOPES).map(function (k) {
          var help = { all: 'Every student of the school.', own: (j.teach.length ? 'Now: ' + j.teach.map(function (t) { return t.label + ' (' + t.kind.toLowerCase() + ')'; }).join(', ') : 'Not a class or subject teacher in this session yet.') + ' Follows Class Teacher / Subject Teachers automatically.', list: 'Tick below.' }[k];
          return '<label><input type="radio" name="scope" value="' + k + '"' + (u.class_scope === k ? ' checked' : '') + '><span><b>' + esc(SCOPES[k]) + '</b><small>' + esc(help) + '</small></span></label>';
        }).join('') + '</div>' +
        '<div class="pm-secs" id="pmSecs"' + (u.class_scope === 'list' ? '' : ' hidden') + '>' + Object.keys(byClass).map(function (c) {
          var g = byClass[c];
          return '<div class="pm-cls"><b><input type="checkbox" data-cls="' + c + '" aria-label="Whole class ' + esc(g.name) + '"> Class ' + esc(g.name) + '</b><div class="s">' + g.secs.map(function (s) { return '<label><input type="checkbox" data-sec="' + s.id + '" data-of="' + c + '"' + (j.sections.indexOf(+s.id) > -1 ? ' checked' : '') + '>' + esc(s.name) + '</label>'; }).join('') + '</div></div>';
        }).join('') + '</div>' +
        '<div style="display:flex;justify-content:flex-end"><button type="button" class="btn btn-brand" id="stSave">Save for ' + esc(u.name) + '</button></div>';
      var sync = function () {
        box.querySelectorAll('[data-cls]').forEach(function (c) { var all = box.querySelectorAll('[data-of="' + c.dataset.cls + '"]'), on = box.querySelectorAll('[data-of="' + c.dataset.cls + '"]:checked').length; c.checked = on && on === all.length; c.indeterminate = on > 0 && on < all.length; });
        box.querySelectorAll('tr[data-k]').forEach(function (tr) { var k = tr.dataset.k, v = $('input[name="s_' + k + '"]:checked', tr).value; $('[data-eff]', tr).innerHTML = tag(v === 'des' ? (j.des[k] || '') : (v === 'none' ? '' : v)); });
        $('#pmSecs').hidden = $('input[name=scope]:checked', box).value !== 'list';
      };
      box.addEventListener('change', function (e) { if (e.target.dataset.cls) box.querySelectorAll('[data-of="' + e.target.dataset.cls + '"]').forEach(function (x) { x.checked = e.target.checked; }); sync(); });
      $('[data-reset]', box).onclick = function () { box.querySelectorAll('input[value="des"]').forEach(function (r) { r.checked = true; }); sync(); };
      sync();
      $('#stSave').onclick = function () {
        var own = {}; keys.concat(skeys).forEach(function (k) { var v = $('input[name="s_' + k + '"]:checked', box).value; if (v !== 'des') own[k] = v; });
        var d = { own: JSON.stringify(own), scope: $('input[name=scope]:checked', box).value, 'sections[]': [].map.call(box.querySelectorAll('[data-sec]:checked'), function (c) { return c.dataset.sec; }) };
        ewtPost(BASE + '/staff/' + u.id, d).then(function (r) { if (r.error) return U.notify.error(r.error); U.notify.success(r.message); STAFF.forEach(function (s) { if (+s.id === +u.id) { s.perms = r.perms; s.class_scope = d.scope; } }); drawStaffList(); });
      };
    });
  }
  drawStaffList();
})();
</script>
<?= $this->endSection() ?>
