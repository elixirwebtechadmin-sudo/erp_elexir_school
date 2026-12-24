<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$cnt = array_column($counts, 'n', 'status'); $total = array_sum($devices); ?>
<style>
.ap{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:16px;align-items:start}@media (max-width:980px){.ap{grid-template-columns:minmax(0,1fr)}}
.ap-c{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:16px;display:grid;gap:12px;min-width:0}
.ap-c h2{margin:0;font-size:16px}.ap-c p{margin:0;font-size:13.5px;color:var(--muted)}
.st{display:flex;gap:12px;align-items:center;padding:12px 14px;border-radius:14px}.st.ok{background:color-mix(in srgb,var(--c-green) 10%,transparent)}.st.no{background:color-mix(in srgb,var(--c-orange) 12%,transparent)}
.st b{display:block;font-size:15px}.st small{color:var(--muted);font-size:12.5px;word-break:break-all}
.dot{width:12px;height:12px;border-radius:50%;flex:none}.st.ok .dot{background:var(--c-green)}.st.no .dot{background:var(--c-orange)}
.kv{display:grid;grid-template-columns:auto 1fr;gap:6px 14px;font-size:13.5px}.kv span{color:var(--muted)}.kv b{word-break:break-all;font-weight:600}
.drop{border:2px dashed var(--line);border-radius:14px;padding:18px;text-align:center;cursor:pointer;display:block}.drop:hover,.drop.on{border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 5%,transparent)}
.drop b{display:block;margin-bottom:4px}.drop small{color:var(--muted)}
.steps{margin:0;padding-left:20px;display:grid;gap:9px;font-size:13.5px}.steps li b{font-weight:700}.steps code{background:var(--surface-2);padding:1px 6px;border-radius:6px;font-size:12.5px}
.chk{display:flex;gap:9px;align-items:flex-start;font-size:13.5px;cursor:pointer}.chk input{width:18px;height:18px;margin-top:1px}
.tiles{display:flex;gap:8px;flex-wrap:wrap}.tiles div{background:var(--surface-2);border-radius:12px;padding:8px 12px;min-width:92px}.tiles small{display:block;font-size:11px;color:var(--muted);font-weight:700;text-transform:uppercase}.tiles b{font-size:17px}
.rq{font-size:13px;max-height:340px;overflow:auto}.rq div{display:flex;justify-content:space-between;gap:10px;padding:7px 0;border-bottom:1px solid var(--line)}.rq small{color:var(--muted)}
.warn{background:color-mix(in srgb,var(--c-orange) 10%,transparent);border-radius:12px;padding:10px 12px;font-size:13px}
[hidden]{display:none!important}
</style>
<section class="page-head">
  <div><h1>App &amp; Push (Firebase)</h1><p>Send notifications to the school’s mobile app: homework, notices and messages to parents and students, leave decisions to staff. Upload your Firebase service-account key once; it is kept encrypted and only the school admin can change it.</p></div>
</section>
<div class="ap">
  <div style="display:grid;gap:16px;min-width:0">
    <section class="ap-c">
      <h2>Status</h2>
      <?php if ($info): ?>
        <div class="st ok"><span class="dot"></span><span><b>Firebase is set up</b><small>Project <?= esc($info['project_id']) ?></small></span></div>
        <div class="kv"><span>Project id</span><b><?= esc($info['project_id']) ?></b><span>Service account</span><b><?= esc($info['client_email']) ?></b>
          <?php if ($info['key_id']): ?><span>Key</span><b>…<?= esc($info['key_id']) ?></b><?php endif ?>
          <span>Uploaded</span><b><?= esc(date('d M Y, h:i A', strtotime($info['uploaded_at'] ?? $info['updated_at']))) ?><?= $byName ? ' by ' . esc($byName) : '' ?></b></div>
        <div class="iv-acts" style="flex-wrap:wrap"><button type="button" class="btn btn-ghost" id="bCheck">Check connection</button><button type="button" class="btn btn-brand" id="bTest">Send test to my phone</button><button type="button" class="btn btn-ghost" id="bRemove" style="color:var(--c-red)">Remove key</button></div>
        <?php if (! $mine): ?><p>To get the test: sign in to the school app on your phone (Staff tab, your admin email) and allow notifications.</p><?php endif ?>
      <?php else: ?>
        <div class="st no"><span class="dot"></span><span><b>Not set up</b><small>The app works without it; there are just no push notifications.</small></span></div>
      <?php endif ?>
      <div class="tiles"><div><small>Phones</small><b><?= (int) $total ?></b></div><div><small>Parents</small><b><?= (int) ($devices['parent'] ?? 0) ?></b></div><div><small>Students</small><b><?= (int) ($devices['student'] ?? 0) ?></b></div><div><small>Staff</small><b><?= (int) (($devices['teacher'] ?? 0) + ($devices['school_admin'] ?? 0)) ?></b></div><div><small>Sent 7 days</small><b><?= (int) ($cnt['sent'] ?? 0) ?></b></div><div><small>Failed</small><b<?= ! empty($cnt['failed']) ? ' style="color:var(--c-red)"' : '' ?>><?= (int) ($cnt['failed'] ?? 0) ?></b></div></div>
    </section>
    <section class="ap-c">
      <h2><?= $info ? 'Replace the key' : 'Upload the service-account key' ?></h2>
      <form id="fKey">
        <label class="drop" id="drop"><input type="file" name="key" id="key" accept="application/json,.json" hidden><b>Choose the .json key file</b><small>or drop it here · e.g. <code>your-project-firebase-adminsdk-xxxx.json</code></small></label>
      </form>
      <p class="warn">This file gives access to your Firebase project. Upload it only here, don’t email or share it, and delete the downloaded copy from your computer after uploading.</p>
    </section>
    <section class="ap-c">
      <h2>Send a push when…</h2>
      <form id="fSet" style="display:grid;gap:10px">
        <label class="chk"><input type="checkbox" name="enabled" value="1"<?= $settings['enabled'] ? ' checked' : '' ?>><span><b>Push notifications on</b><br><span class="iv-muted iv-small">Switch off to stop all pushes for a while.</span></span></label>
        <?php foreach ($events as $k => $l): ?><label class="chk"><input type="checkbox" name="events[]" value="<?= esc($k, 'attr') ?>"<?= in_array($k, $settings['events'], true) ? ' checked' : '' ?>><span><?= esc($l) ?></span></label><?php endforeach ?>
        <div class="iv-acts" style="justify-content:flex-end"><button type="submit" class="btn btn-brand">Save</button></div>
      </form>
    </section>
  </div>
  <div style="display:grid;gap:16px;min-width:0">
    <section class="ap-c">
      <h2>How to get the key (one time, about 5 minutes)</h2>
      <ol class="steps">
        <li>Open <b>console.firebase.google.com</b> and sign in with the school’s Google account. <b>Add project</b> (e.g. “<?= esc($school['short_name'] ?: $school['name']) ?> App”) – Google Analytics is not needed.</li>
        <li>In the project, add an <b>Android app</b> with package name <code>tech.elexirweb.school</code> (and an <b>iOS app</b> with bundle id <code>tech.elexirweb.school</code> if you publish on iPhone). Download <code>google-services.json</code> / <code>GoogleService-Info.plist</code> – these go to the app developer for the app build, <b>not</b> here.</li>
        <li>Go to <b>Project settings → Cloud Messaging</b> and check <b>Firebase Cloud Messaging API (V1)</b> is <b>Enabled</b>.</li>
        <li>Go to <b>Project settings → Service accounts</b> → <b>Generate new private key</b> → <b>Generate key</b>. A <code>.json</code> file downloads.</li>
        <li>Upload that file on this page, then press <b>Check connection</b>. Sign in to the app on your phone and press <b>Send test to my phone</b>.</li>
        <li>On the server, run <code>php spark push:send</code> every minute (cron) so that large batches finish: <code>* * * * * cd /path/to/erp && php spark push:send</code></li>
      </ol>
      <p>If you ever think the key leaked: Google Cloud console → IAM → Service accounts → the firebase-adminsdk account → Keys → delete it, then generate and upload a new one here.</p>
    </section>
    <section class="ap-c">
      <h2>Recent pushes</h2>
      <div class="rq"><?php foreach ($recent as $r): ?><div><span><b><?= esc($r['title']) ?></b><br><small><?= esc($r['name'] ?? '') ?> · <?= esc(date('d M, h:i A', strtotime($r['created_at']))) ?><?= $r['error'] ? ' · ' . esc($r['error']) : '' ?></small></span><span class="pill <?= $r['status'] === 'sent' ? 'green' : ($r['status'] === 'failed' ? 'red' : 'orange') ?>"><?= esc(ucfirst($r['status'])) ?></span></div><?php endforeach ?>
        <?php if (! $recent): ?><p>Nothing sent yet.</p><?php endif ?></div>
    </section>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, BASE = <?= $J($base . '/config/app-push') ?>, $ = function (s) { return document.querySelector(s); };
  function done(j, reload) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); if (j.warn) U.notify.error(j.warn); if (reload) setTimeout(function () { location.reload(); }, 900); }
  function upload(file) {
    if (!file) return;
    if (!/\.json$/i.test(file.name)) return U.notify.error('Choose the .json key file.');
    var fd = new FormData(); fd.append('key', file);
    $('#drop').classList.add('on');
    ewtPost(BASE + '/upload', fd).then(function (j) { $('#drop').classList.remove('on'); $('#key').value = ''; done(j, !j.error); }).catch(function () { $('#drop').classList.remove('on'); U.notify.error('Upload failed.'); });
  }
  $('#key').onchange = function () { upload(this.files[0]); };
  var d = $('#drop');
  ['dragenter', 'dragover'].forEach(function (e) { d.addEventListener(e, function (ev) { ev.preventDefault(); d.classList.add('on'); }); });
  ['dragleave', 'drop'].forEach(function (e) { d.addEventListener(e, function (ev) { ev.preventDefault(); d.classList.remove('on'); }); });
  d.addEventListener('drop', function (ev) { upload(ev.dataTransfer.files[0]); });
  var bc = $('#bCheck'); if (bc) bc.onclick = function () { bc.disabled = true; ewtPost(BASE + '/check', {}).then(function (j) { bc.disabled = false; done(j); }); };
  var bt = $('#bTest'); if (bt) bt.onclick = function () { bt.disabled = true; ewtPost(BASE + '/test', {}).then(function (j) { bt.disabled = false; done(j, true); }); };
  var br = $('#bRemove'); if (br) br.onclick = function () {
    U.confirm({ title: 'Remove the Firebase key?', text: 'No push notifications will be sent until a key is uploaded again.', confirmText: 'Remove', danger: true }).then(function (ok) { if (ok) ewtPost(BASE + '/remove', {}).then(function (j) { done(j, true); }); });
  };
  $('#fSet').onsubmit = function (e) {
    e.preventDefault();
    var f = this;
    ewtPost(BASE + '/settings', { enabled: f.enabled.checked ? 1 : '', 'events[]': [].map.call(f.querySelectorAll('[name="events[]"]:checked'), function (i) { return i.value; }) }).then(function (j) { done(j); });
  };
})();
</script>
<?= $this->endSection() ?>
