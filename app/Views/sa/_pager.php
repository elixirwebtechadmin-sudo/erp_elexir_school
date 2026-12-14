<?php
/** Simple server-side pager. Expects $total, $per, $pageNo, $pageParam (default 'p'). Keeps other query parameters. */
$pageParam ??= 'p';
$pages = max(1, (int) ceil($total / $per));
if ($pages <= 1) {
    echo '<div class="small muted">' . number_format($total) . ' total</div>';

    return;
}
$link = static function (int $n) use ($pageParam) { $q = service('request')->getGet(); $q[$pageParam] = $n; return current_url() . '?' . http_build_query($q); };
?>
<nav class="row-actions" style="justify-content:space-between;align-items:center" aria-label="Pages">
  <span class="small muted"><?= number_format(($pageNo - 1) * $per + 1) ?>–<?= number_format(min($total, $pageNo * $per)) ?> of <?= number_format($total) ?></span>
  <span style="display:flex;gap:6px">
    <?php if ($pageNo > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($link($pageNo - 1), 'attr') ?>">← Previous</a><?php endif ?>
    <span class="btn btn-ghost btn-sm" aria-current="page" style="pointer-events:none">Page <?= $pageNo ?> of <?= $pages ?></span>
    <?php if ($pageNo < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($link($pageNo + 1), 'attr') ?>">Next →</a><?php endif ?>
  </span>
</nav>
