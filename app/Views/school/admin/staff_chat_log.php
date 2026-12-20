<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
[hidden]{display:none!important}
.cl-f{display:flex;gap:10px;flex-wrap:wrap}.cl-f .field{min-width:150px;margin:0}
.cl-tx{white-space:pre-wrap;overflow-wrap:anywhere;max-width:520px;line-height:1.4}
.cl-del{text-decoration:line-through;text-decoration-color:rgba(200,0,0,.5)}
.cl-file{display:inline-flex;gap:6px;align-items:center;font-size:12.5px;font-weight:700;margin-top:4px}
.cl-thumb{display:block;width:64px;height:64px;object-fit:cover;border-radius:8px;margin-top:4px;border:1px solid var(--line,#eadfce)}
.cl-lb{position:fixed;inset:0;background:rgba(0,0,0,.88);z-index:9999;display:grid;place-items:center;padding:20px;cursor:zoom-out}.cl-lb img{max-width:100%;max-height:100%}
</style>
<section class="page-head">
  <div><h1>Staff chat log</h1><p>Every message, photo and PDF sent in staff chat, every delete, undo and restore, and every change to groups and members – including messages that were deleted. Kept permanently.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/staff-chat/groups', 'attr') ?>"><?= ic('team') ?>Groups</a><a class="btn btn-ghost" href="<?= esc($base . '/staff-chat', 'attr') ?>"><?= ic('chat') ?>Open chat</a></div>
</section>
<section class="card blue" style="--ewt-dt-min:820px">
  <div id="clF" class="cl-f">
    <div class="field"><select id="fG" aria-label="Group"><option value="">All groups</option><?php foreach ($groups as $g): ?><option value="<?= (int) $g['id'] ?>"<?= $group === (int) $g['id'] ? ' selected' : '' ?>><?= esc($g['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fU" aria-label="Person"><option value="">Everyone</option><?php foreach ($people as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fA" aria-label="Action"><option value="">All actions</option><option value="messages">Messages (sent / deleted / undo)</option><option value="groups">Group &amp; member changes</option><?php foreach ($actions as $k => $l): ?><option value="<?= esc($k, 'attr') ?>"><?= esc($l) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:130px"><input type="date" id="fFrom" aria-label="From date"></div>
    <div class="field" style="min-width:130px"><input type="date" id="fTo" aria-label="To date"></div>
  </div>
  <div id="clTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var BASE = <?= $J($base . '/staff-chat') ?>, ACT = <?= $J($actions) ?>;
  var tone = { sent: 'green', deleted: 'red', undone: 'blue', restored: 'blue', group_deleted: 'red', member_removed: 'orange', admin_removed: 'orange', group_archived: 'orange' };
  var dt = new U.DataTable('#clTable', { title: 'Staff chat log', filename: 'staff-chat-log', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#clF'), searchPlaceholder: 'Search text, person, group or file…',
    server: { url: BASE + '/log/list', params: function () { return { group: $('#fG').value, user: $('#fU').value, action: $('#fA').value, from: $('#fFrom').value, to: $('#fTo').value }; } },
    columns: [
      { key: 'created_at', label: 'When', render: function (r) { var d = new Date(r.created_at.replace(' ', 'T')); return '<span class="nowrap">' + d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) + '</span><div class="small muted">' + d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + '</div>'; } },
      { key: 'group_name', label: 'Group', render: function (r) { return r.group_name ? '<b>' + esc(r.group_name) + '</b>' : '<span class="muted">—</span>'; } },
      { key: 'user_name', label: 'Who', primary: true, render: function (r) { return esc(r.user_name || '—'); } },
      { key: 'action', label: 'Action', render: function (r) { return '<span class="pill ' + (tone[r.action] || 'green') + '">' + esc(ACT[r.action] || r.action) + '</span>' + (r.message_id ? '<div class="small muted">Msg #' + r.message_id + '</div>' : ''); } },
      { key: 'detail', label: 'Message / detail', sortable: false, render: function (r) {
        var out = r.detail ? '<div class="cl-tx' + (r.action === 'deleted' ? ' cl-del' : '') + '">' + esc(r.detail) + '</div>' : '';
        if (r.message_id && +r.has_file) {
          out += r.msg_kind === 'image' ? '<button type="button" data-img="' + r.message_id + '" style="border:0;padding:0;background:none;cursor:zoom-in" aria-label="View photo"><img class="cl-thumb" src="' + BASE + '/file/' + r.message_id + '?thumb=1" alt="" loading="lazy"></button>'
            : '<a class="cl-file" href="' + BASE + '/file/' + r.message_id + '" target="_blank" rel="noopener">📄 ' + esc(r.file_name || 'PDF') + '</a>';
        } else if (r.file_name) out += '<div class="small muted">' + esc(r.file_name) + '</div>';
        if (r.action === 'deleted' && r.msg_deleted) out += '<div><button type="button" class="btn btn-ghost" style="padding:4px 10px;font-size:12px;margin-top:4px" data-restore="' + r.message_id + '">Restore message</button></div>';
        return out || '<span class="muted">—</span>';
      } },
      { key: 'ip', label: 'IP', sortable: false, hideOnMobile: true, render: function (r) { return '<span class="small muted">' + esc(r.ip || '') + '</span>'; } }
    ] });
  ['#fG', '#fU', '#fA', '#fFrom', '#fTo'].forEach(function (s) { $(s).addEventListener('change', function () { dt.reload(); }); });
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-img],[data-restore]'); if (!t) return;
    if (t.dataset.img) { var lb = document.createElement('div'); lb.className = 'cl-lb'; lb.innerHTML = '<img src="' + BASE + '/file/' + t.dataset.img + '" alt="Photo">'; lb.onclick = function () { lb.remove(); }; document.body.appendChild(lb); }
    if (t.dataset.restore) {
      U.confirm({ title: 'Restore this message?', text: 'It will show again in the chat for everyone in the group.', confirmText: 'Restore' }).then(function (ok) {
        if (ok) ewtPost(BASE + '/m/' + t.dataset.restore + '/undo', {}).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success('Message restored'); dt.reload(); });
      });
    }
  });
})();
</script>
<?= $this->endSection() ?>
