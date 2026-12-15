<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Messaging;
$own = array_filter($files, static fn ($f) => ! $f['reply_id']);
$rf  = [];
foreach ($files as $f) { if ($f['reply_id']) { $rf[$f['reply_id']][] = $f; } }
$fileLink = static fn ($f) => '<a href="' . esc($base . '/message-file/' . $f['id'], 'attr') . '" target="_blank" rel="noopener">📎 <span>' . esc($f['name']) . '</span><small>' . Messaging::size((int) $f['size']) . '</small></a>';
?>
<?= view('school/_msg_body_css') ?>
<style>
.mhead{display:grid;gap:6px;margin-bottom:14px}.mhead h1{margin:0;font-size:21px;line-height:1.3;overflow-wrap:anywhere}
.mhead .meta{display:flex;gap:6px 12px;flex-wrap:wrap;align-items:center;font-size:12.5px;color:var(--muted)}
.rep{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2,#f6f3ee)}
.rep .who{font-size:12px;color:var(--muted);margin-bottom:4px}.rep p{margin:0;white-space:pre-wrap;overflow-wrap:anywhere;font-size:14px}
.rf{display:grid;gap:10px}.rf textarea{width:100%;min-height:110px;border:1px solid var(--line);border-radius:12px;padding:10px 12px;font:inherit;font-size:14px;background:var(--surface);color:inherit;resize:vertical;box-sizing:border-box}
.rf input[type=file]{font-size:13px;max-width:100%}
.back{display:inline-flex;gap:6px;align-items:center;font-size:13px;color:var(--muted);text-decoration:none;margin-bottom:10px}
.dueb{display:inline-block;padding:3px 10px;border-radius:99px;font-size:12px;font-weight:700;background:#FFF3E0;color:#B85C00}.dueb.over{background:#FDECEA;color:#B3261E}.dueb.ok{background:#E6F4EC;color:#0E7A43}
</style>
<a class="back" href="<?= esc($base . '/messages/' . Messaging::box($m['type']), 'attr') ?>">← Back to <?= esc(Messaging::BOXES[Messaging::box($m['type'])][0]) ?></a>
<section class="card">
  <div class="mhead">
    <div class="meta"><span class="mtag <?= $m['type'] ?>"><?= Messaging::TYPES[$m['type']][0] ?></span><?php if ($m['subject']): ?><b><?= esc($m['subject']) ?></b><?php endif ?></div>
    <h1><?= esc($m['title']) ?></h1>
    <div class="meta"><span><?= date('l, d M Y · h:i A', strtotime($m['sent_at'])) ?></span><?php if ($m['by_name']): ?><span>From <?= esc($m['by_name']) ?>, <?= esc($school['name']) ?></span><?php endif ?></div>
  </div>
  <?php if ($m['body_html'] !== ''): ?><div class="mbody"><?= $m['body_html'] /* cleaned when sent: only safe formatting and links */ ?></div><?php endif ?>
  <?php if ($own): ?><div class="mfiles"><?php foreach ($own as $f) { echo $fileLink($f); } ?></div><?php endif ?>
</section>

<?php if ($m['reply_allowed'] || $replies): ?>
<section class="card">
  <div class="card-head"><span class="hic"><?= ic('chat') ?></span><h2>Your reply
    <small><?php if ($m['reply_due']): ?><span class="dueb <?= $canReply ? '' : 'over' ?>"><?= $canReply ? 'Reply by ' : 'Closed on ' ?><?= date('d M Y, h:i A', strtotime($m['reply_due'])) ?></span><?php elseif ($m['reply_allowed']): ?>The school asked for a reply<?php endif ?></small></h2></div>
  <?php if ($replies): ?><div style="display:grid;gap:8px;margin-bottom:12px">
    <?php foreach ($replies as $r): ?><div class="rep"><div class="who"><?= esc($r['by_name'] ?? 'You') ?> · <?= date('d M Y, h:i A', strtotime($r['created_at'])) ?></div><?php if ($r['body'] !== ''): ?><p><?= esc($r['body']) ?></p><?php endif ?>
      <?php if (! empty($rf[$r['id']])): ?><div class="mfiles"><?php foreach ($rf[$r['id']] as $f) { echo $fileLink($f); } ?></div><?php endif ?></div><?php endforeach ?>
  </div><?php endif ?>
  <?php if ($canReply): ?>
  <form class="rf" method="post" action="<?= esc($base . '/message/' . $m['id'] . '/reply', 'attr') ?>" enctype="multipart/form-data" id="replyForm">
    <?= csrf_field() ?>
    <label for="rBody" class="sr-only">Your reply</label>
    <textarea id="rBody" name="body" maxlength="3000" placeholder="Write your reply to the school…"><?= esc(old('body', null, false) ?? '') ?></textarea>
    <div><input type="file" name="files[]" id="rFiles" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"><div class="small muted" style="margin-top:4px">Up to 5 files, 10 MB each: PDF, photos, Word, Excel, PowerPoint or text.</div></div>
    <div><button class="btn btn-brand" type="submit"><?= ic('chat') ?><?= $replies ? 'Send another reply' : 'Send reply' ?></button></div>
  </form>
  <?php elseif (! $replies): ?><div class="empty" style="padding:10px">The last date to reply is over.</div><?php endif ?>
</section>
<?php endif ?>
<script>
(function () {
  var f = document.getElementById('replyForm'); if (!f) return;
  f.addEventListener('submit', function (e) {
    var fs = document.getElementById('rFiles').files, big = [].filter.call(fs, function (x) { return x.size > 10485760; });
    var msg = !f.body.value.trim() && !fs.length ? 'Write your reply or attach a file.' : fs.length > 5 ? 'Attach up to 5 files.' : big.length ? '“' + big[0].name + '” is bigger than 10 MB.' : '';
    if (msg) { e.preventDefault(); EwtUI.notify.error(msg); return; }
    f.querySelector('button[type=submit]').disabled = true;
  });
})();
</script>
<?= $this->endSection() ?>
