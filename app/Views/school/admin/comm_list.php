<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Messaging;
$one  = $type === 'all' ? 'message' : strtolower(Messaging::TYPES[$type][0]);
$desc = $trash ? 'Messages you moved to trash. Families can’t see them. Restore one to show it again, or delete it forever with its files and replies.'
    : 'Everything sent as ' . ($type === 'all' ? 'messages' : strtolower(Messaging::TYPES[$type][1])) . ', newest first. Open one to see which students have seen, opened and replied to it.';
?>
<?= view('school/_msg_body_css') ?>
<style>
.rd{display:grid;gap:4px;min-width:120px}.rd .bar{height:6px;border-radius:99px;background:var(--surface-2);overflow:hidden}.rd .bar i{display:block;height:100%;background:var(--c-green)}
.rd small{font-size:11.5px;color:var(--muted)}.rd b{font-size:13px}
.ttl{font-weight:700;color:var(--ink);text-decoration:none;overflow-wrap:anywhere}.ttl:hover{color:var(--school);text-decoration:underline}
.to{font-size:12px;color:var(--muted);max-width:260px;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.nr{display:inline-block;margin-left:6px;font-size:10.5px;font-weight:800;padding:1px 7px;border-radius:99px;background:var(--c-red);color:#fff}
#mTable .ewt-dt-tools{flex-wrap:wrap}
.tf{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.tf select{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
</style>
<section class="page-head">
  <div><h1><?= esc($title) ?></h1><p><?= $desc ?></p></div>
  <div class="page-actions"><?php if (! $trash): ?><a class="btn btn-brand" href="<?= esc($base . '/comm/compose' . ($type !== 'all' ? '?type=' . $type : ''), 'attr') ?>"><?= ic('send') ?>New <?= $one ?></a><?php else: ?><a class="btn btn-ghost" href="<?= esc($base . '/comm/compose', 'attr') ?>"><?= ic('send') ?>Compose</a><?php endif ?></div>
</section>
<section class="card">
  <?php if ($trash): ?><div class="tf" id="filters"><label class="small muted" style="display:grid;gap:4px;font-weight:600">Type<select id="fType"><option value="">All types</option><?php foreach (Messaging::TYPES as $k => [$o, $many]): ?><option value="<?= $k ?>"><?= $many ?></option><?php endforeach ?></select></label></div><?php endif ?>
  <div id="mTable"></div>
</section>
<form method="post" id="bulkF" action="<?= esc($base . '/comm/bulk', 'attr') ?>" hidden><?= csrf_field() ?><input type="hidden" name="act"><input type="hidden" name="ids"></form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, base = <?= json_encode($base . '/comm/') ?>, trash = <?= $trash ? 'true' : 'false' ?>, TYPES = <?= json_encode(array_map(static fn ($t) => $t[0], Messaging::TYPES)) ?>;
  var dmy = function (d) { if (!d) return ''; var x = new Date(String(d).replace(' ', 'T')); return x.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + x.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }); };
  var pct = function (a, b) { return b ? Math.round(a * 100 / b) : 0; };
  var bulk = function (act, rows) { var f = document.getElementById('bulkF'); f.elements.act.value = act; f.elements.ids.value = rows.map(function (r) { return r.id; }).join(','); HTMLFormElement.prototype.submit.call(f); };
  var ask = function (act, rows) { var n = rows.length, w = n + ' message' + (n === 1 ? '' : 's');
    var c = act === 'trash' ? { title: 'Move ' + w + ' to trash?', text: 'Families will no longer see ' + (n === 1 ? 'it' : 'them') + '. You can restore from Trash.', confirmText: 'Move to trash', danger: true }
      : act === 'restore' ? { title: 'Restore ' + w + '?', text: 'Families will see ' + (n === 1 ? 'it' : 'them') + ' again.', confirmText: 'Restore' }
      : { title: 'Delete ' + w + ' forever?', text: 'The message, its files, the tracking and all replies are deleted. This can’t be undone.', confirmText: 'Delete forever', danger: true };
    U.confirm(c).then(function (y) { if (y) bulk(act, rows); }); };
  var cols = [
    { key: 'type', label: 'Type', sortable: false, render: function (r) { return '<span class="mtag ' + r.type + '">' + TYPES[r.type] + '</span>'; }, exportValue: function (r) { return TYPES[r.type]; } },
    { key: 'title', label: 'Title', primary: true, render: function (r) { return '<a class="ttl" href="' + base + 'message/' + r.id + '">' + esc(r.title) + '</a>' + (+r.new_replies ? '<span class="nr" title="New replies">' + r.new_replies + ' new</span>' : '') +
        '<div class="small muted">' + (r.subject ? esc(r.subject) + ' · ' : '') + (+r.files ? '📎 ' + r.files + ' · ' : '') + 'by ' + esc(r.by_name || '—') + '</div>'; }, exportValue: function (r) { return r.title; } },
    { key: 'audience_label', label: 'To', sortable: false, render: function (r) { return '<b>' + (+r.recipients).toLocaleString('en-IN') + ' students</b><div class="to" title="' + esc(r.audience_label) + '">' + esc(r.audience_label) + '</div>'; }, exportValue: function (r) { return r.audience_label + ' (' + r.recipients + ')'; } },
    { key: 'sent_at', label: trash ? 'Sent / trashed' : 'Sent', render: function (r) { return '<span class="nowrap">' + dmy(r.sent_at) + '</span>' + (trash && r.trashed_at ? '<div class="small muted">Trashed ' + dmy(r.trashed_at) + '</div>' : ''); }, exportValue: function (r) { return r.sent_at; } },
    { key: 'opened', label: 'Read', render: function (r) { var p = pct(+r.opened, +r.recipients); return '<div class="rd"><b>' + r.opened + ' / ' + r.recipients + ' <small>(' + p + '%)</small></b><div class="bar"><i style="width:' + p + '%"></i></div><small>' + (r.recipients - r.opened) + ' not opened</small></div>'; }, exportValue: function (r) { return r.opened + '/' + r.recipients; } },
    { key: 'replied', label: 'Replies', sortable: false, hideOnMobile: true, render: function (r) { if (!+r.reply_allowed && !+r.replied) return '<span class="muted small">Off</span>'; return '<b>' + r.replied + ' / ' + r.recipients + '</b>' + (r.reply_due ? '<div class="small muted">till ' + dmy(r.reply_due) + '</div>' : ''); }, exportValue: function (r) { return r.replied; } },
    { key: 'act', label: '', sortable: false, export: false, render: function (r) { return trash
        ? '<button type="button" class="act" data-action="restore" title="Restore" aria-label="Restore">↺</button> <button type="button" class="act" data-action="purge" title="Delete forever" aria-label="Delete forever" style="color:var(--c-red)"><?= str_replace("'", "\\'", ic('trash', 'width:15px;height:15px')) ?></button>'
        : '<a class="act" href="' + base + 'message/' + r.id + '" title="View tracking" aria-label="View"><?= str_replace("'", "\\'", ic('eye', 'width:15px;height:15px')) ?></a> <button type="button" class="act" data-action="trash" title="Move to trash" aria-label="Move to trash" style="color:var(--c-red)"><?= str_replace("'", "\\'", ic('trash', 'width:15px;height:15px')) ?></button>'; } }
  ];
  var dt = new U.DataTable('#mTable', { title: <?= json_encode($title) ?>, filename: <?= json_encode('messages-' . ($trash ? 'trash' : $type)) ?>, pageSize: 25, pageSizes: [25, 50, 100],
    searchPlaceholder: 'Search title, class or sender…', emptyText: trash ? 'Trash is empty.' : 'Nothing sent yet. Use “New <?= $one ?>” to send the first one.', selectable: true, toolbar: document.getElementById('filters'),
    selectionActions: trash ? [{ label: 'Restore selected', onClick: function (s) { ask('restore', s); } }, { label: 'Delete selected forever', danger: true, onClick: function (s) { ask('purge', s); } }]
      : [{ label: 'Move selected to trash', danger: true, onClick: function (s) { ask('trash', s); } }],
    server: { url: base + 'data', params: function () { var t = document.getElementById('fType'); return { type: t ? t.value : <?= json_encode($type) ?>, trash: trash ? 1 : 0 }; } }, columns: cols });
  dt.on('action', function (e) { ask(e.action, [e.row]); });
  var ft = document.getElementById('fType'); if (ft) ft.onchange = function () { dt.page = 1; dt.reload(); };
  var bar = document.querySelector('#mTable .ewt-dt-tools');
  if (bar) { var b = document.createElement('button'); b.type = 'button'; b.className = 'ewt-dt-tool'; b.textContent = 'Excel'; b.onclick = function () { dt.exportCSV(); }; bar.insertBefore(b, bar.firstChild); }
})();
</script>
<?= $this->endSection() ?>
