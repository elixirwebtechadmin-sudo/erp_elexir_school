<?php
/** Company details at the bottom of every school admin / parent page (no helpline here). */
$company = \App\Libraries\Company::get();
$lines   = array_filter([$company['address'], $company['phone'] ? 'Phone ' . $company['phone'] : '', $company['email']]);
?>
<footer class="company-foot" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:16px 18px;margin-top:8px;border-radius:18px;border:1px dashed var(--line);color:var(--muted);font-size:12.5px">
  <span style="color:var(--brand)"><?= \App\Libraries\Company::mark(34, 'var(--gold-soft)') ?></span>
  <span style="flex:1;min-width:200px;line-height:1.45"><span>Powered by <b style="color:var(--ink)"><?= esc($company['name']) ?></b><?= $company['tagline'] ? ' · ' . esc($company['tagline']) : '' ?></span>
    <?php if ($lines): ?><br><?= esc(implode(' · ', $lines)) ?><?php endif ?></span>
  <?php if ($company['website']): ?><a class="link" href="<?= esc($company['website'], 'attr') ?>" target="_blank" rel="noopener"><?= esc(preg_replace('#^https?://#', '', rtrim($company['website'], '/'))) ?></a><?php endif ?>
</footer>
