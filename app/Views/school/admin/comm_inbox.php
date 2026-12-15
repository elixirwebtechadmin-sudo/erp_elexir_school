<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Messaging; ?>
<?= view('school/_msg_body_css') ?>
<style>
.ib-new td{background:color-mix(in srgb,var(--school) 6%,var(--surface))}
.ib-t{font-weight:500;color:var(--ink)}.ib-new .ib-t{font-weight:800}
.ib-x{font-size:13px;color:var(--muted);max-width:420px;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow-wrap:anywhere;white-space:pre-line}
.ib-new .ib-x{color:var(--ink)}
.ib-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#1F5FBF;margin-right:6px;vertical-align:middle}
.tf{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.tf label{display:inline-flex;gap:8px;align-items:center;font-size:13px;font-weight:600;cursor:pointer}
#iTable .ewt-dt-tools{flex-wrap:wrap}
.rep{border:1px solid var(--line);border-radius:12px;padding:10px 12px;background:var(--surface-2);margin-bottom:8px}.rep .w{font-size:12px;color:var(--muted);margin-bottom:4px}.rep p{margin:0;white-space:pre-wrap;overflow-wrap:anywhere}
</style>
<section class="page-head">
  <div><h1><?= esc($title) ?></h1><p>Replies from parents and students<?= $type ? ' to your ' . esc(strtolower(Messaging::TYPES[$type][1])) : ' to your assignments, homework and messages' ?>. Unread ones are bold and on top; opening one marks it read.</p></div>
</section>
<?= view('school/admin/_comm_tabs', ['tabs' => $tabs, 'base' => $base]) ?>
<section class="card">
  <div class="tf" id="filters"><label><input type="checkbox" id="fUnread"<?= $unread ? ' checked' : '' ?>> Only unread <span class="muted" id="uN">(<?= $unread ?>)</span></label></div>
  <div id="iTable"></div>
</section>
<div class="modal" id="repModal" role="dialog" aria-modal="true" aria-labelledby="repT">
  <div class="sheet" style="max-width:620px">
    <div class="sheet-head"><h2 id="repT">Reply</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div id="repBody" style="max-height:60vh;overflow:auto"></div>
    <div class="sheet-foot"><a class="btn btn-ghost" id="repOpen" href="#">Open the message</a><button type="button" class="btn btn-brand" data-close>Done</button></div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/comm/') ?>, TYPES = <?= json_encode(array_map(static fn ($t) => $t[0], Messaging::TYPES)) ?>;
  var dmy = function (d) { if (!d) return ''; var x = new Date(String(d).replace(' ', 'T')); return x.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + x.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }); };
  var dt = new U.DataTable('#iTable', { title: 'Inbox', filename: 'replies', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#filters'), searchPlaceholder: 'Search student, message or reply…',
    emptyText: 'No replies here. Turn on “Families can reply” when you send, and replies will arrive here.',
    onRowClick: function (r) { show(r); },
    server: { url: base + 'inbox/data', params: function () { return { unread: $('#fUnread').checked ? 1 : 0, type: <?= json_encode($type ?? '') ?> }; } },
    columns: [
      { key: 'name', label: 'From', primary: true, render: function (r) { return (r.read_at ? '' : '<span class="ib-dot" aria-label="Unread"></span>') + '<span class="ib-t">' + esc(r.name) + '</span><div class="small muted">' + esc(r.class_name + '-' + r.section) + (r.by_name ? ' · ' + esc(r.by_name) : '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'body', label: 'Reply', sortable: false, render: function (r) { return '<div class="ib-x">' + (r.body ? esc(r.body) : '<i>File only</i>') + '</div>' + (+r.files ? '<div class="small muted">📎 ' + r.files + ' file' + (+r.files === 1 ? '' : 's') + '</div>' : ''); }, exportValue: function (r) { return r.body; } },
      { key: 'title', label: 'On', sortable: false, hideOnMobile: true, render: function (r) { return '<span class="mtag ' + r.type + '">' + TYPES[r.type] + '</span><div class="small" style="margin-top:3px"><a class="linkbtn" href="' + base + 'message/' + r.message_id + '">' + esc(r.title) + '</a></div>'; }, exportValue: function (r) { return r.title; } },
      { key: 'created_at', label: 'Received', render: function (r) { return '<span class="nowrap">' + dmy(r.created_at) + '</span>'; }, exportValue: function (r) { return r.created_at; } },
      { key: 'act', label: '', sortable: false, export: false, render: function () { return '<button type="button" class="btn btn-ghost" data-action="open" style="min-height:32px;padding:0 12px;font-size:12.5px">Open</button>'; } }
    ] });
  dt.on('load', function () { [].forEach.call(document.querySelectorAll('#iTable tbody tr[data-r]'), function (tr) { var r = (dt._serverRows || [])[+tr.dataset.r]; if (r && !r.read_at) tr.classList.add('ib-new'); }); });
  dt.on('action', function (e) { show(e.row); });
  $('#fUnread').onchange = function () { dt.page = 1; dt.reload(); };
  var show = function (r) {
    $('#repT').textContent = r.name + ' · ' + r.class_name + '-' + r.section; $('#repOpen').href = base + 'message/' + r.message_id;
    $('#repBody').innerHTML = '<p class="muted">Loading…</p>'; openModal('repModal');
    fetch(base + 'message/' + r.message_id + '/replies?enr=' + r.enrollment_id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      $('#repBody').innerHTML = '<p class="small muted" style="margin-top:0">On: <b>' + esc(r.title) + '</b></p>' + j.replies.map(function (x) { return '<div class="rep"><div class="w">' + esc(x.by || 'Family') + ' · ' + dmy(x.at) + '</div>' + (x.body ? '<p>' + esc(x.body) + '</p>' : '') +
        (x.files.length ? '<div class="mfiles">' + x.files.map(function (f) { return '<a href="' + base + 'file/' + f.id + '" target="_blank" rel="noopener">📎 <span>' + esc(f.name) + '</span><small>' + f.size + '</small></a>'; }).join('') + '</div>' : '') + '</div>'; }).join('');
      if (!r.read_at) { r.read_at = 'now'; dt.reload(); }
    });
  };
})();
</script>
<?= $this->endSection() ?>
