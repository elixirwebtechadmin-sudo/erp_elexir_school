<?php
/** Misc. Account: Deposit / NON Deposit register switch (keeps the other query values) */
$q = $_GET;
?>
<style>
.mt-tabs{display:inline-flex;gap:4px;padding:4px;border:1.5px solid var(--line);border-radius:14px;background:var(--surface);margin-bottom:14px;flex-wrap:wrap}
.mt-tabs a{padding:9px 16px;border-radius:10px;font-weight:700;font-size:13.5px;text-decoration:none;color:var(--ink)}
.mt-tabs a.on{background:var(--brand,#7a4f00);color:#fff;box-shadow:0 2px 6px rgba(0,0,0,.12)}
.mt-tabs a:not(.on):hover{background:var(--surface-2)}
</style>
<nav class="mt-tabs" aria-label="Register">
  <?php foreach ($books as $k => $l): $q['book'] = $k; ?>
    <a href="?<?= esc(http_build_query($q), 'attr') ?>" class="<?= $book === $k ? 'on' : '' ?>"<?= $book === $k ? ' aria-current="page"' : '' ?>><?= esc($l) ?></a>
  <?php endforeach ?>
</nav>
<script>try { localStorage.setItem('ewt-misc-book', <?= json_encode($book) ?>); } catch (e) {}</script>
