<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Messaging;
$t   = array_map('intval', $stats);
$pc  = static fn ($a) => $t['total'] ? round($a * 100 / $t['total']) : 0;
$box = Messaging::TYPES[$m['type']];
?>
<?= view('school/_msg_body_css') ?>
<style>
.tk{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(max-width:1100px){.tk{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:560px){.tk{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tk button{all:unset;box-sizing:border-box;cursor:pointer;border:1.5px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2);display:block;min-width:0}
.tk button:hover{border-color:var(--school)}.tk button.on{border-color:var(--school);background:color-mix(in srgb,var(--school) 10%,var(--surface))}
.tk button:focus-visible{outline:2px solid var(--school);outline-offset:2px}
.tk small{display:block;color:var(--muted);font-size:11.5px;font-weight:700}.tk b{display:block;font-size:22px;margin-top:2px}.tk i{font-style:normal;font-size:11.5px;color:var(--muted)}
.tk .g b{color:var(--c-green)}.tk .o b{color:#C77700}.tk .r b{color:var(--c-red)}.tk .p b{color:#6B2FBF}
.mv{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:16px;align-items:start}@media(max-width:1000px){.mv{grid-template-columns:1fr}}.mv>*{min-width:0}
.mh{display:flex;gap:8px 12px;flex-wrap:wrap;align-items:center;font-size:12.5px;color:var(--muted);margin-bottom:6px}
.mh2{margin:0 0 6px;font-size:20px;line-height:1.3;overflow-wrap:anywhere}
.mprev{border-top:1px solid var(--line);margin-top:12px;padding-top:12px;max-height:520px;overflow:auto}
.sb{display:grid;gap:8px}.sb div{display:grid;grid-template-columns:70px minmax(0,1fr) 70px;gap:8px;align-items:center;font-size:12.5px}
.sb .bar{height:8px;border-radius:99px;background:var(--surface-2);overflow:hidden}.sb .bar i{display:block;height:100%;background:var(--c-green)}
.sb span:last-child{text-align:right;color:var(--muted)}
.st{display:inline-block;font-size:11px;font-weight:700;padding:2px 9px;border-radius:99px;white-space:nowrap}
.st.read{background:rgba(14,122,67,.12);color:#0E7A43}.st.seen{background:#FFF3E0;color:#B85C00}.st.unseen{background:rgba(179,38,30,.1);color:#B3261E}
.tf{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.tf label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.tf select{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
#rTable .ewt-dt-tools{flex-wrap:wrap}
.rep{border:1px solid var(--line);border-radius:12px;padding:10px 12px;background:var(--surface-2);margin-bottom:8px}.rep .w{font-size:12px;color:var(--muted);margin-bottom:4px}.rep p{margin:0;white-space:pre-wrap;overflow-wrap:anywhere}
.ttr{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
</style>
<section class="page-head">
  <div><h1><?= esc($box[0]) ?> tracking</h1><p>Who received it, who has seen it in their list, who opened it (and how many times), and who replied. Updates as families open it.</p></div>
  <div class="page-actions">
    <a class="btn btn-ghost" href="<?= esc($base . '/comm/list/' . $m['type'], 'attr') ?>">← <?= esc($box[1]) ?></a>
    <a class="btn btn-ghost" href="?" title="Refresh numbers"><?= ic('refresh') ?>Refresh</a>
  </div>
</section>
<?php if ($m['status'] === 'Trash'): ?><div class="card" style="border-color:var(--c-red);color:var(--c-red);font-weight:600">This is in Trash. Families can’t see it until you restore it.</div><?php endif ?>
<div class="tk" role="group" aria-label="Filter students by status">
  <button type="button" data-s="" class="on"><small>Students</small><b><?= number_format($t['total']) ?></b><i>received it</i></button>
  <button type="button" data-s="read" class="g"><small>Read (opened)</small><b><?= number_format($t['opened']) ?></b><i><?= $pc($t['opened']) ?>% · <?= number_format($t['opens']) ?> opens in all</i></button>
  <button type="button" data-s="unread" class="r"><small>Unread</small><b><?= number_format($t['total'] - $t['opened']) ?></b><i>not opened yet</i></button>
  <button type="button" data-s="seen" class="o"><small>Seen, not opened</small><b><?= number_format($t['seen_only']) ?></b><i>saw it in the list</i></button>
  <button type="button" data-s="unseen" class="r"><small>Not seen</small><b><?= number_format($t['unseen']) ?></b><i>haven’t visited</i></button>
  <button type="button" data-s="replied" class="p"><small>Replied</small><b><?= number_format($t['replied']) ?></b><i><?= $m['reply_allowed'] ? ($m['reply_due'] ? 'till ' . date('d M, h:i A', strtotime($m['reply_due'])) : 'replies open') : 'replies off' ?></i></button>
</div>
<div class="mv">
  <section class="card">
    <div class="mh"><span class="mtag <?= $m['type'] ?>"><?= $box[0] ?></span><?php if ($m['subject']): ?><b><?= esc($m['subject']) ?></b><?php endif ?><span><?= date('d M Y, h:i A', strtotime($m['sent_at'])) ?></span><span>by <?= esc($m['by_name'] ?? '—') ?></span></div>
    <h2 class="mh2"><?= esc($m['title']) ?></h2>
    <div class="small muted">To: <b><?= esc($m['audience_label']) ?></b> · <?= number_format($m['recipients']) ?> students</div>
    <div class="mprev"><?php if ($m['body_html'] !== ''): ?><div class="mbody" id="mBody"><?= $m['body_html'] /* cleaned when sent */ ?></div><?php else: ?><p class="muted">No text, only attachments.</p><?php endif ?>
      <?php if ($files): ?><div class="mfiles"><?php foreach ($files as $f): ?><a href="<?= esc($base . '/comm/file/' . $f['id'], 'attr') ?>" target="_blank" rel="noopener">📎 <span><?= esc($f['name']) ?></span><small><?= Messaging::size((int) $f['size']) ?></small></a><?php endforeach ?></div><?php endif ?>
    </div>
    <div class="ttr">
      <?php if ($m['body_html'] !== ''): ?><button type="button" class="btn btn-ghost" id="cpy"><?= ic('copy') ?>Copy text</button><?php endif ?>
      <a class="btn btn-ghost" href="<?= esc($base . '/comm/compose?type=' . $m['type'], 'attr') ?>"><?= ic('send') ?>New <?= strtolower($box[0]) ?></a>
      <form method="post" action="<?= esc($base . '/comm/bulk', 'attr') ?>" style="display:contents" data-confirm="<?= $m['status'] === 'Trash' ? 'Families will see it again.' : 'Families will no longer see it. You can restore it from Trash.' ?>" data-confirm-title="<?= $m['status'] === 'Trash' ? 'Restore this?' : 'Move to trash?' ?>" data-confirm-text="<?= $m['status'] === 'Trash' ? 'Restore' : 'Move to trash' ?>"<?= $m['status'] === 'Trash' ? '' : ' data-danger' ?>>
        <?= csrf_field() ?><input type="hidden" name="act" value="<?= $m['status'] === 'Trash' ? 'restore' : 'trash' ?>"><input type="hidden" name="ids" value="<?= $m['id'] ?>">
        <button class="btn btn-ghost" type="submit" style="<?= $m['status'] === 'Trash' ? '' : 'color:var(--c-red)' ?>"><?= ic($m['status'] === 'Trash' ? 'refresh' : 'trash') ?><?= $m['status'] === 'Trash' ? 'Restore' : 'Move to trash' ?></button>
      </form>
    </div>
  </section>
  <section class="card">
    <div class="card-head"><h2>Read by class<small>students who opened it, per section</small></h2></div>
    <div class="sb">
      <?php foreach ($bySection as $s): $p = $s['total'] ? round($s['opened'] * 100 / $s['total']) : 0; ?>
        <div><span><b><?= esc($s['label']) ?></b></span><span class="bar" title="<?= $p ?>%"><i style="width:<?= $p ?>%"></i></span><span><?= (int) $s['opened'] ?>/<?= (int) $s['total'] ?></span></div>
      <?php endforeach ?>
    </div>
  </section>
</div>
<section class="card" style="margin-top:16px">
  <div class="card-head"><h2>Every student<small>search, filter, copy or download the list</small></h2></div>
  <div class="tf" id="filters">
    <label>Status<select id="fState"><option value="">Everyone</option><option value="read">Read (opened)</option><option value="unread">Unread (not opened)</option><option value="seen">Seen, not opened</option><option value="unseen">Not seen at all</option><option value="replied">Replied</option><option value="noreply">Not replied</option></select></label>
    <?php if (count($bySection) > 1): ?><label>Class<select id="fSec"><option value="">All</option><?php foreach ($bySection as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?></select></label><?php endif ?>
  </div>
  <div id="rTable"></div>
</section>
<div class="modal" id="repModal" role="dialog" aria-modal="true" aria-labelledby="repT">
  <div class="sheet" style="max-width:620px">
    <div class="sheet-head"><h2 id="repT">Replies</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div id="repBody" style="max-height:60vh;overflow:auto"></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Close</button></div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, url = <?= json_encode($base . '/comm/message/' . $m['id']) ?>, fileUrl = <?= json_encode($base . '/comm/file/') ?>;
  var dmy = function (d) { if (!d) return ''; var x = new Date(String(d).replace(' ', 'T')); return x.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' }) + ', ' + x.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }); };
  var status = function (r) { return r.opened_at ? 'Read' : r.seen_at ? 'Seen, not opened' : 'Not seen'; };
  var sn = function (r) { return (dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1; };
  var dt = new U.DataTable('#rTable', { title: <?= json_encode($m['title'] . ' — tracking') ?>, filename: 'message-<?= $m['id'] ?>-tracking', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#filters'),
    searchPlaceholder: 'Search student, admission no. or father…',
    server: { url: url + '/recipients', params: function () { var fs = $('#fSec'); return { state: $('#fState').value, section: fs ? fs.value : '' }; } },
    columns: [
      { key: 'sn', label: '#', sortable: false, render: function (r) { return '<span class="muted">' + sn(r) + '</span>'; }, exportValue: sn },
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="small muted">' + esc(r.class_name + '-' + r.section) + (r.roll_no ? ' · Roll ' + esc(r.roll_no) : '') + ' · ' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'class_name', label: 'Class', hideOnMobile: true, render: function (r) { return esc(r.class_name + '-' + r.section); }, exportValue: function (r) { return r.class_name + '-' + r.section; } },
      { key: 'father_name', label: 'Parent', sortable: false, hideOnMobile: true, render: function (r) { return esc(r.father_name || '—') + (r.father_phone ? '<div class="small"><a class="linkbtn" href="tel:' + esc(r.father_phone) + '">' + esc(r.father_phone) + '</a></div>' : ''); }, exportValue: function (r) { return (r.father_name || '') + ' ' + (r.father_phone || ''); } },
      { key: 'status', label: 'Status', sortable: false, render: function (r) { var s = status(r); return '<span class="st ' + (r.opened_at ? 'read' : r.seen_at ? 'seen' : 'unseen') + '">' + s + '</span>'; }, exportValue: status },
      { key: 'seen_at', label: 'Seen in list', sortable: false, hideOnMobile: true, render: function (r) { return r.seen_at ? '<span class="nowrap">' + dmy(r.seen_at) + '</span>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.seen_at || ''; } },
      { key: 'opened_at', label: 'First opened', render: function (r) { return r.opened_at ? '<span class="nowrap">' + dmy(r.opened_at) + '</span>' + (r.opened_by ? '<div class="small muted">by ' + esc(r.opened_by) + '</div>' : '') : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.opened_at || ''; } },
      { key: 'open_count', label: 'Opens', render: function (r) { return +r.open_count ? '<b>' + r.open_count + '×</b>' + (+r.open_count > 1 ? '<div class="small muted">last ' + dmy(r.last_opened_at) + '</div>' : '') : '<span class="muted">0</span>'; }, exportValue: function (r) { return r.open_count; } },
      { key: 'replied_at', label: 'Reply', sortable: false, render: function (r) { return +r.replies ? '<button type="button" class="linkbtn" data-action="replies">' + r.replies + ' repl' + (+r.replies === 1 ? 'y' : 'ies') + '</button><div class="small muted">' + dmy(r.replied_at) + '</div>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.replied_at || ''; } }
    ] });
  $('#fState').onchange = function () { document.querySelectorAll('.tk button').forEach(function (b) { b.classList.toggle('on', b.dataset.s === $('#fState').value); }); dt.page = 1; dt.reload(); };
  document.querySelectorAll('.tk button').forEach(function (b) { b.onclick = function () { $('#fState').value = b.dataset.s; $('#fState').onchange(); document.getElementById('rTable').scrollIntoView({ behavior: 'smooth', block: 'start' }); }; });
  var fs = $('#fSec'); if (fs) fs.onchange = function () { dt.page = 1; dt.reload(); };
  dt.on('action', function (e) {
    if (e.action !== 'replies') return; var r = e.row;
    $('#repT').textContent = 'Replies from ' + r.name; $('#repBody').innerHTML = '<p class="muted">Loading…</p>'; openModal('repModal');
    fetch(url + '/replies?enr=' + r.id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      $('#repBody').innerHTML = j.replies.map(function (x) { return '<div class="rep"><div class="w">' + esc(x.by || 'Family') + ' · ' + dmy(x.at) + '</div>' + (x.body ? '<p>' + esc(x.body) + '</p>' : '') +
        (x.files.length ? '<div class="mfiles">' + x.files.map(function (f) { return '<a href="' + fileUrl + f.id + '" target="_blank" rel="noopener">📎 <span>' + esc(f.name) + '</span><small>' + f.size + '</small></a>'; }).join('') + '</div>' : '') + '</div>'; }).join('') || '<p class="muted">No replies.</p>'; });
  });
  var bar = document.querySelector('#rTable .ewt-dt-tools');
  if (bar) {
    var mk = function (label, fn) { var b = document.createElement('button'); b.type = 'button'; b.className = 'ewt-dt-tool'; b.textContent = label; b.onclick = fn; bar.insertBefore(b, bar.firstChild); };
    mk('Excel', function () { dt.exportCSV(); U.notify.info('The file opens in Excel, with every student matching the filter.'); });
    mk('Copy', function () { var cols = dt._exportCols(), rows = dt._serverRows || [];
      var txt = [cols.map(function (c) { return c.label; }).join('\t')].concat(rows.map(function (r) { return cols.map(function (c) { return String(dt._exportVal(r, c)).replace(/\s+/g, ' '); }).join('\t'); })).join('\n');
      (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).then(function () { U.notify.success(rows.length + ' rows copied.'); }, function () { U.notify.error('Copy is blocked in this browser. Use Excel instead.'); }); });
  }
  var cp = $('#cpy'); if (cp) cp.onclick = function () { var b = $('#mBody'), html = b.innerHTML, text = b.innerText;
    var done = function () { U.notify.success('Copied with its formatting and links. Paste it anywhere.'); }, fail = function () { U.notify.error('Copy is blocked in this browser.'); };
    if (window.ClipboardItem && navigator.clipboard && navigator.clipboard.write) navigator.clipboard.write([new ClipboardItem({ 'text/html': new Blob([html], { type: 'text/html' }), 'text/plain': new Blob([text], { type: 'text/plain' }) })]).then(done, function () { navigator.clipboard.writeText(text).then(done, fail); });
    else if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, fail); else fail(); };
})();
</script>
<?= $this->endSection() ?>
