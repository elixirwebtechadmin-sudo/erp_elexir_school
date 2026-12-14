<?php
/** Helpline box: only on sign-in pages. Expects $company (App\Libraries\Company::get()). */
if (empty($company['helpline'])) {
    return;
}
?>
<a href="tel:<?= esc(\App\Libraries\Company::tel($company['helpline']), 'attr') ?>" class="helpline" style="display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:16px;background:var(--c-green-s);color:var(--ink);text-decoration:none">
  <span style="width:38px;height:38px;border-radius:12px;background:var(--c-green);color:#FFF;display:grid;place-items:center;flex:0 0 auto"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg></span>
  <span style="flex:1;min-width:0;font-size:12.5px;line-height:1.35"><span style="color:var(--muted)">Need help signing in? Call our helpline</span><br><b style="font-size:16px;letter-spacing:.02em"><?= esc($company['helpline']) ?></b><?= ! empty($company['helpline_hours']) ? '<span style="color:var(--muted)"> · ' . esc($company['helpline_hours']) . '</span>' : '' ?></span>
</a>
