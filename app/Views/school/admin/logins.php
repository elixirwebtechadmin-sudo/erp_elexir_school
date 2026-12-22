<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$t     = $totals;
$what  = ['students' => ['students', 'Student', 'admission number'], 'parents' => ['parents', 'Parent', 'mobile number'], 'staff' => ['staff', 'Staff', 'email']][$kind];
$intro = ['students' => 'Each student signs in on the Student tab with their <b>admission number</b> as the user ID.',
    'parents' => 'Each parent signs in on the Parent tab with their <b>mobile number</b>; one login shows all their children.',
    'staff' => 'Staff use their <b>email</b> as the user ID. School Admins sign in on the <b>Admin</b> tab; teachers on the <b>Teacher</b> tab, where they see their own timetable and cover duties (nothing else).'][$kind];
?>
<style>
[hidden]{display:none!important}
.ltiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(max-width:1000px){.ltiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ltiles button{all:unset;box-sizing:border-box;cursor:pointer;border:1.5px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2);display:block;min-width:0}
.ltiles button:hover,.ltiles button.on{border-color:var(--school)}.ltiles button.on{background:color-mix(in srgb,var(--school) 9%,var(--surface))}
.ltiles small{display:block;color:var(--muted);font-size:11.5px;font-weight:700}.ltiles b{display:block;font-size:22px;margin-top:2px}
.ltiles .g b{color:var(--c-green)}.ltiles .r b{color:var(--c-red)}.ltiles .o b{color:var(--c-amber)}
.fl{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.fl label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
#lTable .ewt-dt-tools{flex-wrap:wrap}
.un{display:inline-flex;gap:6px;align-items:center;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:13px;font-weight:700;padding:3px 8px;border-radius:8px;background:var(--surface-2);max-width:100%}
.un span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cpy{border:0;background:none;cursor:pointer;color:var(--muted);padding:0;display:inline-grid}.cpy:hover{color:var(--school)}.cpy .ico{width:14px;height:14px}
.pill{display:inline-block;font-size:11px;font-weight:800;padding:2px 9px;border-radius:99px;white-space:nowrap}
.pill.on{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}.pill.off{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
.pill.np{background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}
.help{font-size:13px;color:var(--muted);margin:0 0 12px;padding:10px 12px;border-radius:12px;background:var(--surface-2)}
.help a{word-break:break-all}
.rm{display:grid;gap:10px}.rm .opt{display:flex;gap:10px;align-items:flex-start;border:1.5px solid var(--line);border-radius:12px;padding:10px 12px;cursor:pointer}
.rm .opt:has(input:checked){border-color:var(--school);background:color-mix(in srgb,var(--school) 6%,var(--surface))}.rm .opt input{margin-top:3px;accent-color:var(--school)}
.rm .opt b{display:block;font-size:13.5px}.rm .opt small{color:var(--muted);font-size:12px}
.pwin{display:flex;gap:6px;align-items:center}.pwin input{flex:1;min-width:0}
.res{max-height:50vh;overflow:auto;border:1px solid var(--line);border-radius:12px}
.res table{width:100%;border-collapse:collapse;min-width:0!important}.res th,.res td{padding:8px 10px;border-bottom:1px solid var(--line);font-size:13px;text-align:left;vertical-align:middle}
.res th{position:sticky;top:0;background:var(--surface-2);font-size:11px;text-transform:uppercase;color:var(--muted)}
.res .pw{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-weight:800;font-size:14px;letter-spacing:.5px}
.wa{display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:700;color:#128C4A;text-decoration:none;padding:4px 9px;border-radius:99px;background:rgba(37,211,102,.12);white-space:nowrap}
.warn{font-size:12.5px;padding:8px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,var(--surface));margin-bottom:10px}
@media(max-width:600px){.res .hide-sm{display:none}}
</style>
<section class="page-head">
  <div><h1><?= esc($title) ?></h1><p>See every <?= $what[0] ?> login: the user ID, whether it is on, and when it was last used. Reset passwords one by one or select many; new passwords are shown once on a printable slip.</p></div>
</section>
<section class="ltiles" role="group" aria-label="Filter">
  <button type="button" data-s="" class="on"><small>All logins</small><b><?= number_format($t['n']) ?></b></button>
  <button type="button" data-s="recent" class="g"><small>Signed in (30 days)</small><b><?= number_format($t['recent']) ?></b></button>
  <button type="button" data-s="never" class="o"><small>Never signed in</small><b><?= number_format($t['n'] - $t['used']) ?></b></button>
  <button type="button" data-s="nopw" class="o"><small>No password yet</small><b><?= number_format($t['nopw']) ?></b></button>
  <button type="button" data-s="off" class="r"><small>Switched off</small><b><?= number_format($t['n'] - $t['active']) ?></b></button>
</section>
<section class="card">
  <p class="help"><?= $intro ?> Sign-in page: <a href="<?= esc($loginUrl, 'attr') ?>" target="_blank" rel="noopener"><?= esc($loginUrl) ?></a> <button type="button" class="cpy" data-copy="<?= esc($loginUrl, 'attr') ?>" title="Copy link" aria-label="Copy sign-in link"><?= ic('copy') ?></button></p>
  <div class="fl" id="filters">
    <label>Show<select id="fSt" class="dd"><option value="">All</option><option value="active">Login on</option><option value="off">Switched off</option><option value="recent">Signed in (30 days)</option><option value="never">Never signed in</option><option value="nopw">No password yet</option></select></label>
    <?php if ($kind !== 'staff'): ?><label>Class<select id="fSec" class="dd"><option value="">All classes</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?></select></label><?php endif ?>
  </div>
  <div id="lTable"></div>
</section>

<div class="modal" id="rsModal" role="dialog" aria-modal="true" aria-labelledby="rsT">
  <form class="sheet" id="rsForm" style="max-width:520px" novalidate>
    <div class="sheet-head"><h2 id="rsT">Reset password</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <p class="small muted" id="rsWho" style="margin-top:0"></p>
    <div class="rm">
      <label class="opt"><input type="radio" name="how" value="auto" checked><div><b>Make a new password</b><small>8 letters and numbers, easy to read (no 0/O or 1/l)</small></div></label>
      <label class="opt" id="typeOpt"><input type="radio" name="how" value="type"><div style="flex:1;min-width:0"><b>Type a password</b><small>6 or more characters with letters and numbers</small>
        <div class="pwin" style="margin-top:8px"><input type="text" id="rsPw" maxlength="64" autocomplete="new-password" spellcheck="false" placeholder="e.g. Rose2026" disabled></div></div></label>
    </div>
    <p class="small muted">The login is also switched on. The old password stops working straight away.</p>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="rsBtn"><?= ic('key') ?>Reset password</button></div>
  </form>
</div>

<div class="modal" id="pwModal" role="dialog" aria-modal="true" aria-labelledby="pwT">
  <div class="sheet" style="max-width:760px">
    <div class="sheet-head"><h2 id="pwT">New passwords</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="warn">These passwords are shown <b>only now</b>. Copy, print or send them before closing.</div>
    <div class="res"><table><thead><tr><th>Name</th><th>User ID</th><th>Password</th><th class="hide-sm">Send</th></tr></thead><tbody id="pwBody"></tbody></table></div>
    <div class="sheet-foot" style="flex-wrap:wrap"><button type="button" class="btn btn-ghost" id="pwCopy"><?= ic('copy') ?>Copy all</button><button type="button" class="btn btn-ghost" id="pwPrint"><?= ic('print') ?>Print slips</button><button type="button" class="btn btn-brand" data-close>Done</button></div>
  </div>
</div>

<?php if ($kind === 'staff'): ?>
<div class="modal" id="unModal" role="dialog" aria-modal="true" aria-labelledby="unT">
  <form class="sheet" id="unForm" style="max-width:460px" novalidate>
    <div class="sheet-head"><h2 id="unT">Sign-in email</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="field"><label for="unIn">Email (user ID)</label><input type="email" id="unIn" maxlength="60" required placeholder="name@school.edu.in"></div>
    <p class="small muted">The staff member signs in on the Admin tab with this email.</p>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save</button></div>
  </form>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, kind = <?= json_encode($kind) ?>, base = <?= json_encode($base . '/logins/' . $kind) ?>;
  var school = <?= json_encode($school['name']) ?>, loginUrl = <?= json_encode($loginUrl) ?>, tab = <?= json_encode(['students' => 'Student', 'parents' => 'Parent', 'staff' => 'Teacher (or Admin)'][$kind]) ?>;
  var ago = function (d) { if (!d) return '<span class="muted">Never</span>'; var x = new Date(String(d).replace(' ', 'T')), s = (Date.now() - x) / 1000;
    var t = s < 3600 ? Math.max(1, Math.round(s / 60)) + ' min ago' : s < 86400 ? Math.round(s / 3600) + ' h ago' : s < 86400 * 30 ? Math.round(s / 86400) + ' days ago' : x.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    return '<span title="' + esc(x.toLocaleString('en-IN')) + '">' + t + '</span>'; };
  var copyIco = <?= json_encode(ic('copy')) ?>;
  var cols = [];
  cols.push({ key: 'name', label: kind === 'parents' ? 'Parent' : kind === 'students' ? 'Student' : 'Staff', primary: true, render: function (r) {
    var sub = kind === 'students' ? r.cls + (r.roll_no ? ' · Roll ' + r.roll_no : '') + (r.student_status !== 'Active' ? ' · ' + r.student_status : '') : kind === 'parents' ? (r.children || '') : [r.designation || r.role, r.employee_code].filter(Boolean).join(' · ');
    return '<b>' + esc(r.name) + '</b><div class="small muted">' + esc(sub) + '</div>'; }, exportValue: function (r) { return r.name; } });
  cols.push({ key: 'username', label: 'User ID', render: function (r) { return r.username ? '<span class="un"><span>' + esc(r.username) + '</span><button type="button" class="cpy" data-copy="' + esc(r.username) + '" title="Copy" aria-label="Copy user ID">' + copyIco + '</button></span>' : '<button type="button" class="linkbtn" data-action="setun">Set sign-in email</button>'; }, exportValue: function (r) { return r.username || ''; } });
  cols.push({ key: 'status', label: 'Login', sortable: false, render: function (r) { return (r.status === 'Active' ? '<span class="pill on">On</span>' : '<span class="pill off">Off</span>') + (+r.nopw ? ' <span class="pill np">No password</span>' : ''); }, exportValue: function (r) { return r.status === 'Active' ? 'On' : 'Off'; } });
  cols.push({ key: 'last_login_at', label: 'Last sign-in', render: function (r) { return ago(r.last_login_at); }, exportValue: function (r) { return r.last_login_at || 'Never'; } });
  cols.push({ key: 'phone', label: 'Mobile', sortable: false, hideOnMobile: true, render: function (r) { return r.phone ? '<a class="linkbtn" href="tel:' + esc(r.phone) + '">' + esc(r.phone) + '</a>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.phone || ''; } });
  cols.push({ key: 'act', label: '', sortable: false, export: false, render: function (r) { return '<span style="display:inline-flex;gap:6px;white-space:nowrap"><button type="button" class="btn btn-ghost" data-action="reset" style="min-height:32px;padding:0 10px;font-size:12.5px"' + (r.username ? '' : ' disabled title="Set the sign-in email first"') + '><?= str_replace("'", "\\'", ic('key', 'width:14px;height:14px')) ?>Reset</button>' +
    '<button type="button" class="btn btn-ghost" data-action="toggle" style="min-height:32px;padding:0 10px;font-size:12.5px">' + (r.status === 'Active' ? 'Switch off' : 'Switch on') + '</button>' + (kind === 'staff' && +r.slip_set ? '<button type="button" class="btn btn-ghost" data-action="slipreset" style="min-height:32px;padding:0 10px;font-size:12.5px" title="Reset salary-slip password">Slip password</button>' : '') + (kind === 'staff' && r.username ? '<button type="button" class="act" data-action="setun" title="Change sign-in email" aria-label="Change sign-in email"><?= str_replace("'", "\\'", ic('edit', 'width:14px;height:14px')) ?></button>' : '') + '</span>'; } });
  var dt = new U.DataTable('#lTable', { title: <?= json_encode($title) ?>, filename: <?= json_encode(strtolower(str_replace(' ', '-', $title))) ?>, pageSize: 50, pageSizes: [25, 50, 100], toolbar: $('#filters'),
    searchPlaceholder: kind === 'staff' ? 'Name, email or employee code…' : kind === 'parents' ? 'Parent, mobile, child or admission no.…' : 'Name, admission no. or mobile…', selectable: true,
    selectionActions: [{ label: 'Reset passwords', onClick: function (s) { askReset(s); } }, { label: 'Switch on', onClick: function (s) { toggle(s, true); } }, { label: 'Switch off', danger: true, onClick: function (s) { toggle(s, false); } }],
    server: { url: base + '/data', params: function () { var s = $('#fSec'); return { state: $('#fSt').value, section: s ? s.value : '' }; } }, columns: cols });
  var go = function () { dt.selected = []; dt.page = 1; dt.reload(); document.querySelectorAll('.ltiles button').forEach(function (b) { b.classList.toggle('on', b.dataset.s === $('#fSt').value); }); };
  $('#fSt').onchange = go; if ($('#fSec')) $('#fSec').onchange = go;
  document.querySelectorAll('.ltiles button').forEach(function (b) { b.onclick = function () { $('#fSt').value = b.dataset.s; go(); }; });
  var bar = document.querySelector('#lTable .ewt-dt-tools'); if (bar) { var x = document.createElement('button'); x.type = 'button'; x.className = 'ewt-dt-tool'; x.textContent = 'Excel'; x.onclick = function () { dt.exportCSV(); }; bar.insertBefore(x, bar.firstChild); }
  var copy = function (t, what) { (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { U.notify.success((what || 'Copied') + '.'); }, function () { U.notify.error('Copy is blocked in this browser.'); }); };
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-copy]'); if (b) { e.preventDefault(); e.stopPropagation(); copy(b.dataset.copy, 'Copied ' + b.dataset.copy); } });

  /* reset */
  var targets = [], f = $('#rsForm');
  f.querySelectorAll('input[name=how]').forEach(function (r) { r.onchange = function () { var t = f.querySelector('input[name=how]:checked').value === 'type'; $('#rsPw').disabled = !t; if (t) $('#rsPw').focus(); }; });
  var askReset = function (rows) {
    rows = rows.filter(function (r) { return r.username; });
    if (!rows.length) { U.notify.error('Set the sign-in email first.'); return; }
    targets = rows; f.reset(); $('#rsPw').disabled = true; $('#typeOpt').hidden = rows.length !== 1;
    $('#rsT').textContent = rows.length === 1 ? 'Reset password' : 'Reset ' + rows.length + ' passwords';
    $('#rsWho').textContent = rows.length === 1 ? rows[0].name + ' · user ID ' + rows[0].username : rows.length + ' logins each get their own new password.';
    $('#rsBtn').lastChild.textContent = rows.length === 1 ? 'Reset password' : 'Reset ' + rows.length + ' passwords'; openModal('rsModal');
  };
  f.addEventListener('submit', function (e) {
    e.preventDefault(); var typed = f.querySelector('input[name=how]:checked').value === 'type' ? $('#rsPw').value : '';
    if (f.querySelector('input[name=how]:checked').value === 'type' && !(typed.length >= 6 && /[A-Za-z]/.test(typed) && /\d/.test(typed))) { U.notify.error('Use 6 or more characters with letters and numbers.'); $('#rsPw').focus(); return; }
    $('#rsBtn').disabled = true;
    ewtPost(base + '/reset', { ids: targets.map(function (r) { return r.id; }).join(','), password: typed }).then(function (j) {
      $('#rsBtn').disabled = false; if (j.error) { U.notify.error(j.error); return; }
      document.getElementById('rsModal').classList.remove('open'); U.notify.success(j.message); showPw(j.logins); dt.selected = []; dt.reload();
    }).catch(function () { $('#rsBtn').disabled = false; U.notify.error('Not saved. Try again.'); });
  });
  var shown = [];
  var msg = function (l) { return 'Dear ' + l.name + ',\n' + school + ' app login' + (l.who ? ' (' + l.who + ')' : '') + ':\n' + loginUrl + '\nTab: ' + tab + '\nUser ID: ' + l.username + '\nPassword: ' + l.password + '\nPlease change the password after signing in.'; };
  var wa = function (p) { p = String(p || '').replace(/\D/g, '').slice(-10); return p.length === 10 ? '91' + p : ''; };
  var showPw = function (list) {
    shown = list; $('#pwT').textContent = list.length === 1 ? 'New password' : list.length + ' new passwords';
    $('#pwBody').innerHTML = list.map(function (l, i) { var n = wa(l.phone);
      return '<tr><td><b>' + esc(l.name) + '</b>' + (l.who ? '<div class="small muted">' + esc(l.who) + '</div>' : '') + '</td><td><span class="un"><span>' + esc(l.username) + '</span></span></td><td><span class="pw">' + esc(l.password) + '</span> <button type="button" class="cpy" data-copy="' + esc(l.password) + '" title="Copy password" aria-label="Copy password">' + copyIco + '</button></td>' +
        '<td class="hide-sm">' + (n ? '<a class="wa" target="_blank" rel="noopener" href="https://wa.me/' + n + '?text=' + encodeURIComponent(msg(l)) + '">WhatsApp</a>' : '<span class="muted small">No mobile</span>') + '</td></tr>'; }).join('');
    openModal('pwModal');
  };
  $('#pwCopy').onclick = function () { copy(shown.map(function (l) { return [l.name, l.who || '', l.username, l.password].join('\t'); }).join('\n'), shown.length + ' logins copied'); };
  $('#pwPrint').onclick = function () {
    var w = window.open('', '_blank'); if (!w) { U.notify.error('Allow pop-ups to print the slips.'); return; }
    var card = function (l) { return '<div class="c"><div class="s">' + esc(school) + '</div><div class="n">' + esc(l.name) + '</div>' + (l.who ? '<div class="w">' + esc(l.who) + '</div>' : '') +
      '<table><tr><td>Sign in at</td><td>' + esc(loginUrl) + '</td></tr><tr><td>Tab</td><td>' + tab + '</td></tr><tr><td>User ID</td><td><b>' + esc(l.username) + '</b></td></tr><tr><td>Password</td><td><b class="p">' + esc(l.password) + '</b></td></tr></table><div class="f">Please change the password after you sign in.</div></div>'; };
    w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Login slips</title><style>body{font:13px/1.4 system-ui,sans-serif;margin:12mm;color:#111}.g{display:grid;grid-template-columns:1fr 1fr;gap:6mm}.c{border:1.5px dashed #888;border-radius:8px;padding:5mm;break-inside:avoid}.s{font-weight:800;font-size:12px;text-transform:uppercase;color:#555}.n{font-weight:800;font-size:16px;margin-top:2px}.w{color:#555;font-size:12px}table{margin-top:3mm;border-collapse:collapse;width:100%}td{padding:1.5mm 0;vertical-align:top;word-break:break-all}td:first-child{color:#666;width:26mm}.p{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:15px;letter-spacing:1px}.f{margin-top:2mm;font-size:11px;color:#666}@media print{body{margin:8mm}}</style></head><body><div class="g">' + shown.map(card).join('') + '</div><script>window.onload=function(){window.print()}<\/script></body></html>');
    w.document.close();
  };

  /* on / off */
  var toggle = function (rows, on) {
    var n = rows.length, go2 = function () { ewtPost(base + '/status', { ids: rows.map(function (r) { return r.id; }).join(','), on: on ? 1 : 0 }).then(function (j) { if (j.error) U.notify.error(j.error); else { U.notify.success(j.message); dt.selected = []; dt.reload(); } }); };
    if (on) go2(); else U.confirm({ title: 'Switch off ' + (n === 1 ? rows[0].name + '’s login' : n + ' logins') + '?', text: 'They can’t sign in until you switch it on again. Nothing else changes.', danger: true, confirmText: 'Switch off' }).then(function (y) { if (y) go2(); });
  };
  dt.on('action', function (e) { var r = e.row;
    if (e.action === 'reset') askReset([r]);
    else if (e.action === 'toggle') toggle([r], r.status !== 'Active');
    else if (e.action === 'slipreset') U.confirm({ title: 'Reset salary-slip password of ' + r.name + '?', text: 'Their salary slips stay locked until they set a new salary-slip password (they confirm their sign-in password to do it).', confirmText: 'Reset', danger: true }).then(function (ok) {
      if (ok) ewtPost(<?= json_encode($base . '/logins-staff/slip-reset') ?>, { id: r.id }).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); dt.reload(); });
    });
    else if (e.action === 'setun') { cur = r; $('#unT').textContent = 'Sign-in email · ' + r.name; $('#unIn').value = r.username || r.email || ''; openModal('unModal'); }
  });
  var cur = null, uf = $('#unForm');
  if (uf) uf.addEventListener('submit', function (e) { e.preventDefault(); ewtPost(<?= json_encode($base . '/logins-staff/username') ?>, { id: cur.id, username: $('#unIn').value.trim() }).then(function (j) {
    if (j.error) { U.notify.error(j.error); return; } document.getElementById('unModal').classList.remove('open'); U.notify.success(j.message); dt.reload(); }); });
})();
</script>
<?= $this->endSection() ?>
