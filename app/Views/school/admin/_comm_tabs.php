<?php
/** Compose / Sent / Inbox / Trash buttons at the top of every Communication page. $tabs from Communication::tabs() */
use App\Libraries\Messaging;

$t    = $tabs['type'];
$q    = $t ? '?type=' . $t : '';
$name = $t ? Messaging::TYPES[$t] : ['Message', 'All sent'];
$items = [
    'compose' => ['Compose', 'send', $base . '/comm/compose' . $q, null],
    'sent'    => [$t ? 'Sent|' . strtolower($name[1]) : 'Sent|all', 'mega', $base . '/comm/list/' . ($t ?? 'all'), $tabs['sent']],
    'inbox'   => ['Inbox', 'inbox', $base . '/comm/inbox' . $q, $tabs['unread']],
    'trash'   => ['Trash', 'trash', $base . '/comm/trash' . $q, $tabs['trash']],
];
?>
<style>
.ctabs{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;padding:6px;margin:0 0 16px;border-radius:18px;background:var(--surface);border:1px solid var(--line);box-shadow:0 2px 10px rgba(0,0,0,.04)}
.ctabs a{display:flex;align-items:center;justify-content:center;gap:8px;min-height:46px;padding:0 10px;border-radius:13px;color:var(--ink);text-decoration:none;font-weight:700;font-size:14px;min-width:0;transition:background .15s,color .15s}
.ctabs a span.l{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ctabs a .ico{width:18px;height:18px;flex:0 0 auto}
.ctabs a:hover{background:var(--surface-2)}
.ctabs a.on{background:var(--school);color:#fff;box-shadow:0 4px 12px color-mix(in srgb,var(--school) 35%,transparent)}
.ctabs a.compose:not(.on){color:var(--school)}
.ctabs .c{min-width:22px;height:22px;padding:0 7px;border-radius:99px;font-size:11.5px;font-weight:800;display:inline-grid;place-items:center;background:var(--surface-2);color:var(--muted);flex:0 0 auto}
.ctabs a.on .c{background:rgba(255,255,255,.25);color:#fff}
.ctabs .c.hot{background:var(--c-red);color:#fff}
.ctabs a:focus-visible{outline:2px solid var(--school);outline-offset:2px}
@media(max-width:620px){.ctabs{gap:4px;padding:4px;border-radius:16px}.ctabs a{flex-direction:column;gap:3px;min-height:58px;font-size:11.5px;padding:4px 2px;position:relative}
  .ctabs a .ico{width:20px;height:20px}.ctabs .c{position:absolute;top:3px;right:6px;min-width:18px;height:18px;font-size:10px;padding:0 5px}
  .ctabs a span.l{max-width:100%}.ctabs .lx{display:none}}
</style>
<nav class="ctabs" aria-label="<?= esc($t ? $name[1] : 'Communication') ?>">
  <?php foreach ($items as $k => [$label, $icon, $href, $count]): $isOn = $tabs['on'] === $k; ?>
    <a class="<?= $k ?><?= $isOn ? ' on' : '' ?>" href="<?= esc($href, 'attr') ?>"<?= $isOn ? ' aria-current="page"' : '' ?>>
      <?= ic($icon) ?><span class="l"><?php [$a, $b] = array_pad(explode('|', $label), 2, null); ?><?= esc($a) ?><?php if ($b): ?><span class="lx"> <?= esc($b) ?></span><?php endif ?></span>
      <?php if ($count): ?><span class="c<?= $k === 'inbox' ? ' hot' : '' ?>" aria-label="<?= $count ?><?= $k === 'inbox' ? ' unread' : '' ?>"><?= $count > 999 ? '999+' : $count ?></span><?php endif ?>
    </a>
  <?php endforeach ?>
</nav>
