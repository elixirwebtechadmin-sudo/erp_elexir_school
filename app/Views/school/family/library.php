<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<?php $dmy = static fn ($d) => $d ? date('d M Y', strtotime($d)) : ''; ?>
<style>
.bw{display:grid;gap:10px}
.bwi{display:flex;gap:12px;align-items:center;padding:12px;border:1px solid var(--line);border-radius:16px;background:var(--surface)}
.bwi .ic{width:44px;height:56px;border-radius:8px;background:linear-gradient(135deg,var(--brand,#7A4F00),#3a2600);color:#fff;display:grid;place-items:center;flex:0 0 auto}
.bwi .ic .ico{width:20px;height:20px}
.bwi{flex-wrap:wrap}.bwi .t{flex:1;min-width:0;flex-basis:160px}.bwi b{display:block;overflow-wrap:anywhere;font-size:14.5px}.bwi small{color:var(--muted);font-size:12px}
.due{font-size:12px;font-weight:700;padding:3px 9px;border-radius:99px;white-space:nowrap;background:var(--surface-2);color:var(--muted)}
.due.late{background:rgba(179,38,30,.1);color:#B3261E}.due.soon{background:#FFF3E0;color:#B85C00}
.srch{display:flex;gap:8px;margin-bottom:14px}.srch input{flex:1;min-width:0;min-height:42px;border:1px solid var(--line);border-radius:12px;padding:0 12px;font:inherit;background:var(--surface);color:inherit}
.shelf{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:16px}@media(max-width:480px){.shelf{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}}
.eb{display:grid;gap:6px;color:inherit;text-decoration:none;min-width:0}
.eb .cv{position:relative;aspect-ratio:3/4;border-radius:12px;overflow:hidden;background:linear-gradient(135deg,#3a2600,var(--brand,#7A4F00));box-shadow:0 6px 16px rgba(0,0,0,.16),inset -5px 0 0 rgba(0,0,0,.12);transition:transform .15s}
.eb:hover .cv{transform:translateY(-3px)}.eb .cv img{width:100%;height:100%;object-fit:cover;display:block;background:#fff}
.eb .cv .ph{position:absolute;inset:0;display:grid;place-items:center;padding:10px;text-align:center;color:#fff;font-weight:800;font-size:14px}
.eb .cv .pg{position:absolute;right:6px;bottom:6px;font-size:10px;font-weight:700;padding:2px 7px;border-radius:99px;background:rgba(0,0,0,.6);color:#fff}
.eb h3{margin:0;font-size:13px;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.eb small{font-size:11.5px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
details.hist summary{cursor:pointer;font-weight:700;padding:4px 0}
.hl{display:grid;gap:6px;margin-top:10px}.hl div{display:flex;gap:10px;justify-content:space-between;font-size:13px;padding:8px 10px;border:1px solid var(--line);border-radius:12px}.hl span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
</style>
<section class="page-head"><div><h1>Library</h1><p><?= esc($child['name']) ?> · books borrowed from the school library and e-books to read</p></div></section>

<section class="card">
  <div class="card-head"><span class="hic"><?= ic('book') ?></span><h2>Borrowed now<small><?= $held ? count($held) . ' book' . (count($held) === 1 ? '' : 's') : 'none' ?><?= (float) $s['fine_per_day'] > 0 ? ' · late fine ₹' . rtrim(rtrim(number_format((float) $s['fine_per_day'], 2), '0'), '.') . ' a day' : '' ?></small></h2></div>
  <?php if (! $held): ?><div class="empty" style="padding:14px">No library books with <?= esc(explode(' ', $child['name'])[0]) ?> right now.</div><?php else: ?>
  <div class="bw">
    <?php foreach ($held as $h): $late = (int) $h['late_days']; $left = (int) floor((strtotime($h['due_on']) - strtotime(date('Y-m-d'))) / 86400); ?>
    <div class="bwi"><span class="ic"><?= ic('book') ?></span><div class="t"><b><?= esc($h['title']) ?></b><small><?= esc($h['author'] ?: '') ?><?= $h['author'] ? ' · ' : '' ?>No. <?= esc($h['accession_no']) ?> · taken <?= $dmy($h['issued_on']) ?></small></div>
      <span class="due<?= $late ? ' late' : ($left <= 2 ? ' soon' : '') ?>"><?= $late ? $late . ' day' . ($late === 1 ? '' : 's') . ' late' . ($h['fine'] > 0 ? ' · ₹' . rtrim(rtrim(number_format($h['fine'], 2), '0'), '.') : '') : ($left === 0 ? 'Return today' : 'Return by ' . date('d M', strtotime($h['due_on']))) ?></span></div>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>

<section class="card">
  <div class="card-head"><span class="hic"><?= ic('book') ?></span><h2>E-books<small>tap a book to read it</small></h2></div>
  <form class="srch" method="get"><input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Search e-books…" aria-label="Search e-books"><button class="btn btn-brand" type="submit">Search</button></form>
  <?php if (! $ebooks): ?><div class="empty" style="padding:14px"><?= $q ? 'No e-books match “' . esc($q) . '”.' : 'No e-books yet. New ones from the school will show here.' ?></div><?php else: ?>
  <div class="shelf">
    <?php foreach ($ebooks as $e): ?>
    <a class="eb" href="<?= esc($base . '/ebook/' . $e['id'], 'attr') ?>">
      <span class="cv"><?php if ($e['cover_path']): ?><img src="<?= esc($base . '/ebook/' . $e['id'] . '/cover?v=' . substr(md5($e['cover_path']), 0, 6), 'attr') ?>" alt="" loading="lazy"><?php else: ?><span class="ph"><?= esc($e['title']) ?></span><?php endif ?><?php if ($e['pages']): ?><span class="pg"><?= (int) $e['pages'] ?> p</span><?php endif ?></span>
      <h3><?= esc($e['title']) ?></h3><small><?= esc($e['author'] ?: ($e['subject'] ?: ($e['category'] ?: ''))) ?></small>
    </a>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>

<?php if ($history): ?>
<section class="card">
  <details class="hist"><summary>Returned books (<?= count($history) ?>)</summary>
    <div class="hl"><?php foreach ($history as $h): ?><div><span><b><?= esc($h['title']) ?></b></span><span class="small muted"><?= $dmy($h['returned_on']) ?><?= $h['returned_on'] > $h['due_on'] ? ' · late' : '' ?><?= (float) $h['fine'] > 0 ? ' · fine ₹' . (float) $h['fine'] : '' ?></span></div><?php endforeach ?></div>
  </details>
</section>
<?php endif ?>
<?= $this->endSection() ?>
