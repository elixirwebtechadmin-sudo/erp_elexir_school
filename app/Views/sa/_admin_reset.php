<?php /* Reset a school admin's password. Use: saResetAdmin({school_id, id, name, login, status}) */ ?>
<style>
.ar-opts{display:grid;gap:8px}.ar-opt{display:flex;gap:10px;align-items:flex-start;padding:11px 12px;border:1.5px solid var(--line);border-radius:14px;cursor:pointer}
.ar-opt:has(input:checked){border-color:var(--brand);background:color-mix(in srgb,var(--brand) 6%,var(--surface))}.ar-opt input{margin-top:3px;accent-color:var(--brand)}.ar-opt b{display:block;font-size:13.5px}.ar-opt small{color:var(--muted);font-size:12px}
.ar-pw{display:flex;gap:8px;align-items:center}.ar-pw input{flex:1;min-width:0}
.ar-res{display:grid;gap:10px}.ar-box{border:1px dashed var(--line);border-radius:14px;padding:14px;display:grid;gap:8px;background:var(--surface-2)}
.ar-box div{display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap}.ar-box span{color:var(--muted);font-size:12.5px}.ar-box b{font-size:15px;word-break:break-all}
.ar-box code{font-size:20px;font-weight:800;letter-spacing:1px;background:var(--surface);padding:4px 10px;border-radius:10px;border:1px solid var(--line);user-select:all}
[hidden]{display:none!important}
</style>
<div class="modal" id="arModal" role="dialog" aria-modal="true" aria-labelledby="arT">
  <form class="sheet" id="arForm" style="max-width:520px" novalidate>
    <div class="sheet-head"><h2 id="arT">Reset password</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div id="arAsk" style="display:grid;gap:12px">
      <div class="note blue" id="arWho"></div>
      <div class="ar-opts">
        <label class="ar-opt"><input type="radio" name="armode" value="generate" checked><div><b>Make a new password</b><small>A strong 10-character password, shown to you once.</small></div></label>
        <label class="ar-opt"><input type="radio" name="armode" value="custom"><div><b>Type a password</b><small>At least 8 characters, with a letter and a number.</small></div></label>
      </div>
      <div class="field ar-pw" id="arPwRow" hidden><input type="password" id="arPw" maxlength="64" autocomplete="new-password" aria-label="New password" placeholder="New password"><button type="button" class="btn btn-ghost" id="arShow">Show</button></div>
      <label class="ar-opt" id="arActRow" hidden><input type="checkbox" id="arAct" checked><div><b>Also switch this login on</b><small>It is switched off now.</small></div></label>
      <p class="small muted" style="margin:0">The old password stops working at once. The new one is not saved anywhere you can see it again.</p>
    </div>
    <div id="arDone" class="ar-res" hidden>
      <div class="note green">Password changed. Copy it now: it is shown only this once.</div>
      <div class="ar-box"><div><span>School</span><b id="arSchool"></b></div><div><span>Sign-in page</span><b id="arUrl"></b></div><div><span>Login</span><b id="arLogin"></b></div><div><span>New password</span><code id="arNew"></code></div></div>
    </div>
    <div class="sheet-foot" id="arFoot1"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="arGo">Reset password</button></div>
    <div class="sheet-foot" id="arFoot2" hidden><a class="btn btn-ghost" id="arWa" target="_blank" rel="noopener">WhatsApp</a><button type="button" class="btn btn-ghost" id="arCopy">Copy details</button><button type="button" class="btn btn-brand" data-close>Done</button></div>
  </form>
</div>
<script>
(function () {
  var U = EwtUI, $ = function (s) { return document.getElementById(s); }, cur = null, res = null;
  var base = <?= json_encode(site_url('super-admin/schools/')) ?>;
  function csrf() { var n = document.querySelector('meta[name=csrf-name]'), h = document.querySelector('meta[name=csrf-hash]'); return [n.content, h.content]; }
  function setCsrf(v) { if (!v) return; document.querySelector('meta[name=csrf-hash]').content = v; document.querySelectorAll('input[name="' + csrf()[0] + '"]').forEach(function (i) { i.value = v; }); }
  function mode() { return document.querySelector('input[name=armode]:checked').value; }
  document.querySelectorAll('input[name=armode]').forEach(function (r) { r.onchange = function () { $('arPwRow').hidden = mode() !== 'custom'; if (mode() === 'custom') $('arPw').focus(); }; });
  $('arShow').onclick = function () { var t = $('arPw').type === 'password'; $('arPw').type = t ? 'text' : 'password'; this.textContent = t ? 'Hide' : 'Show'; };
  window.saResetAdmin = function (r) {
    cur = r; res = null; $('arForm').reset(); $('arPwRow').hidden = true; $('arAsk').hidden = false; $('arDone').hidden = true; $('arFoot1').hidden = false; $('arFoot2').hidden = true;
    $('arT').textContent = 'Reset password · ' + r.name; $('arWho').innerHTML = '<span><b>' + U.escape(r.name) + '</b> · ' + U.escape(r.login || '') + (r.school ? ' · ' + U.escape(r.school) : '') + '</span>';
    $('arActRow').hidden = r.status === 'Active'; openModal('arModal');
  };
  $('arForm').addEventListener('submit', function (e) {
    e.preventDefault(); if (!cur) return;
    if (mode() === 'custom') { var p = $('arPw').value; if (p.length < 8 || !/[A-Za-z]/.test(p) || !/\d/.test(p)) { U.notify.error('Use at least 8 characters with a letter and a number.'); $('arPw').focus(); return; } }
    var fd = new FormData(), c = csrf(); fd.append(c[0], c[1]); fd.append('mode', mode()); if (mode() === 'custom') fd.append('password', $('arPw').value); if (!$('arActRow').hidden && $('arAct').checked) fd.append('activate', '1');
    $('arGo').disabled = true;
    fetch(base + cur.school_id + '/admins/' + cur.id + '/password', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (j) {
        $('arGo').disabled = false; setCsrf(j.csrf); $('arPw').value = '';
        if (j.error) { U.notify.error(j.error); return; }
        res = j; $('arAsk').hidden = true; $('arDone').hidden = false; $('arFoot1').hidden = true; $('arFoot2').hidden = false;
        $('arSchool').textContent = j.school; $('arUrl').textContent = j.url; $('arLogin').textContent = j.login; $('arNew').textContent = j.password;
        var msg = 'Your new password for the ' + j.school + ' admin panel:\nSign in: ' + j.url + '\nLogin: ' + j.login + '\nPassword: ' + j.password + '\nPlease change it after you sign in (My Profile).';
        $('arWa').href = 'https://wa.me/' + (j.whatsapp && j.whatsapp.length === 10 ? '91' + j.whatsapp : j.whatsapp || '') + '?text=' + encodeURIComponent(msg); $('arWa').hidden = false;
        $('arCopy').onclick = function () { (navigator.clipboard ? navigator.clipboard.writeText(msg) : Promise.reject()).then(function () { U.notify.success('Copied.'); }, function () { U.notify.info('Select the password and copy it.'); }); };
        U.notify.success(j.message);
        if (window.saAfterReset) window.saAfterReset();
      }).catch(function () { $('arGo').disabled = false; U.notify.error('Could not reset the password. Try again.'); });
  });
})();
</script>
