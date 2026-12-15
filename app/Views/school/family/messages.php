<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Messaging; ?>
<?= view('school/_msg_body_css') ?>
<style>
.mlist{display:grid;gap:10px}
.mi{display:grid;grid-template-columns:auto minmax(0,1fr);gap:12px;align-items:start;padding:14px;border:1px solid var(--line);border-radius:16px;background:var(--surface);color:inherit;text-decoration:none;transition:border-color .15s,box-shadow .15s}
.mi:hover{border-color:var(--brand,#7A4F00);box-shadow:0 4px 14px rgba(0,0,0,.06)}
.mi .dot{width:10px;height:10px;border-radius:50%;margin-top:6px;background:transparent;border:2px solid var(--line)}
.mi.new .dot{background:#1F5FBF;border-color:#1F5FBF;box-shadow:0 0 0 4px rgba(31,95,191,.15)}
.mi h3{margin:0;font-size:15px;font-weight:600;overflow-wrap:anywhere}.mi.new h3{font-weight:800}
.mi .meta{display:flex;gap:6px 10px;flex-wrap:wrap;align-items:center;font-size:12px;color:var(--muted);margin-top:4px}
.mi .ex{font-size:13px;color:var(--muted);margin-top:6px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}
.mi .due{color:#B85C00;font-weight:700}.mi .done{color:#0E7A43;font-weight:700}
.mtabs{display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap}
.mtabs a{padding:7px 14px;border-radius:99px;border:1px solid var(--line);font-size:13px;font-weight:600;color:inherit;text-decoration:none}
.mtabs a.on{background:var(--brand,#7A4F00);border-color:var(--brand,#7A4F00);color:#fff}
</style>
<?php $unread = count(array_filter($rows, static fn ($r) => ! $r['opened_at'])); $intro = ['homework' => 'Assignments, homework and diary notes from the school.', 'notices' => 'Circulars and notices from the school.', 'messages' => 'Messages from the school to you.']; ?>
<section class="page-head"><div><h1><?= esc($title) ?></h1><p><?= esc($child['name']) ?> · <?= $intro[$box] ?></p></div></section>
<div class="mtabs" role="tablist">
  <a href="?" class="<?= $filter !== 'unread' ? 'on' : '' ?>">All</a>
  <a href="?show=unread" class="<?= $filter === 'unread' ? 'on' : '' ?>">Unread<?= $filter !== 'unread' && $unread ? ' (' . $unread . ')' : '' ?></a>
</div>
<?php if (! $rows): ?>
  <div class="card empty"><?= ic($box === 'homework' ? 'book' : ($box === 'notices' ? 'mega' : 'chat')) ?><br><?= $filter === 'unread' ? 'You’ve read everything here.' : 'Nothing here yet. New ones from the school will show here.' ?></div>
<?php else: ?>
<div class="mlist">
  <?php foreach ($rows as $r): $new = ! $r['opened_at']; ?>
  <a class="mi<?= $new ? ' new' : '' ?>" href="<?= esc($base . '/message/' . $r['id'], 'attr') ?>">
    <span class="dot" aria-hidden="true"></span>
    <div style="min-width:0">
      <h3><?= $new ? '<span class="sr-only">Unread: </span>' : '' ?><?= esc($r['title']) ?></h3>
      <div class="meta">
        <span class="mtag <?= $r['type'] ?>"><?= Messaging::TYPES[$r['type']][0] ?></span>
        <?php if ($r['subject']): ?><span><?= esc($r['subject']) ?></span><?php endif ?>
        <span><?= date('d M Y, h:i A', strtotime($r['sent_at'])) ?></span>
        <?php if ($r['files']): ?><span>📎 <?= $r['files'] ?></span><?php endif ?>
        <?php if ($r['replied_at']): ?><span class="done">✓ Replied</span>
        <?php elseif ($r['reply_allowed'] && (! $r['reply_due'] || $r['reply_due'] >= date('Y-m-d H:i:s'))): ?><span class="due">Reply <?= $r['reply_due'] ? 'by ' . date('d M, h:i A', strtotime($r['reply_due'])) : 'needed' ?></span><?php endif ?>
      </div>
      <div class="ex"><?= esc(Messaging::excerpt($r['body_html'], 180)) ?></div>
    </div>
  </a>
  <?php endforeach ?>
</div>
<?php endif ?>
<?= $this->endSection() ?>
