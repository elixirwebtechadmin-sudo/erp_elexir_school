<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php $perStd = $r['students_billed'] !== null; $co = (object) \App\Libraries\Company::get(); $co->paymentNote = $co->payment_note; ?>
<style>@media print{.sidebar,.topbar,.bottom-nav,.page-head,.no-print{display:none!important}.main{margin:0!important}.content{padding:0!important}.rdoc{border:0}}</style>
<section class="page-head">
  <div><h1>Receipt <?= esc($r['receipt_no']) ?> <?= status_pill($r['status']) ?></h1><p><a class="linkbtn" href="<?= site_url('super-admin/schools/' . $r['school_id']) ?>"><?= esc($r['school']) ?></a> · <?= esc($r['session']) ?></p></div>
  <div class="page-actions">
    <a class="btn btn-ghost" href="<?= site_url('super-admin/receipts') ?>">All receipts</a>
    <button class="btn btn-ghost" onclick="window.print()"><?= ic('print') ?>Print / PDF</button>
    <?php if (! $r['paid_on'] && can('receipts', 'edit')): ?><button class="btn btn-brand" data-open="payModal"><?= ic('rupee') ?>Record payment</button><?php endif ?>
    <?php if ($r['paid_on'] && can('receipts', 'delete')): ?>
      <form class="inline-form" method="post" action="<?= site_url('super-admin/receipts/' . $r['id'] . '/unpay') ?>" data-confirm="The receipt goes back to Due or Overdue." data-confirm-title="Remove this payment?" data-danger data-confirm-text="Remove payment"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">Remove payment</button></form>
    <?php endif ?>
  </div>
</section>

<article class="rdoc" style="max-width:820px">
  <div class="rh">
    <div><?php if ($co->logo_src): ?><img src="<?= esc($co->logo_src, 'attr') ?>" alt="" style="height:40px;max-width:140px;object-fit:contain;margin-bottom:6px;display:block"><?php endif ?><h3><?= esc($co->name) ?></h3><small><?= esc($co->tagline) ?><?= $co->gstin ? ' · GSTIN ' . esc($co->gstin) : '' ?></small><?php $line = implode(' · ', array_filter([$co->address, $co->phone, $co->email])); if ($line): ?><br><small><?= esc($line) ?></small><?php endif ?></div>
    <div style="text-align:right"><b style="font-size:16px"><?= esc($r['receipt_no']) ?></b><br><small>Issued <?= d_fmt($r['issued_on']) ?> · Due <?= d_fmt($r['due_on']) ?></small></div>
    <span class="stamp <?= $r['status'] ?>"><?= strtoupper($r['status']) ?></span>
  </div>
  <div class="rmeta">
    <div><small>Billed to</small><br><b><?= esc($r['school']) ?></b><br><?= esc($r['address'] ?: $r['city']) ?><br><?= esc($r['admin_email'] ?? '') ?></div>
    <div><small>Subscription</small><br><b><?= esc($r['package']) ?> · <?= cycle_label($r['billing_cycle']) ?></b><br>Session <?= esc($r['session']) ?><br><?= d_fmt($r['period_start']) ?> – <?= d_fmt($r['period_end']) ?> (<?= (int) $r['months'] ?> month<?= $r['months'] > 1 ? 's' : '' ?>)</div>
  </div>
  <table class="simple-table" style="color:inherit"><thead><tr><th>Description</th><th style="text-align:right">Amount</th></tr></thead><tbody>
    <tr><td><b><?= esc($r['kind']) ?> subscription</b><br><small>
      <?php if ($perStd): ?><?= inr($r['rate_per_student']) ?> × <?= (int) $r['students_billed'] ?> students<?= $r['students_billed'] > $r['students_counted'] ? ' (package minimum; ' . (int) $r['students_counted'] . ' counted)' : '' ?> = <?= inr($r['annual_price']) ?> a year
      <?php else: ?><?= inr($r['annual_price']) ?> a year<?php endif ?>
      × <?= (int) $r['months'] ?>/12<?= (float) $r['adjust_pct'] ? ' · ' . ((float) $r['adjust_pct'] < 0 ? (float) $r['adjust_pct'] . '% discount' : '+' . (float) $r['adjust_pct'] . '%') : '' ?></small></td>
      <td style="text-align:right"><?= inr($r['amount']) ?></td></tr>
    <tr><td>GST 18%</td><td style="text-align:right"><?= inr($r['tax']) ?></td></tr>
    <tr><td><b>Total</b></td><td style="text-align:right"><b style="font-size:17px"><?= inr($r['total']) ?></b></td></tr>
  </tbody></table>
  <p style="margin:14px 0 0;font-size:12.5px"><?= $r['paid_on'] ? 'Paid on ' . d_fmt($r['paid_on']) . ' by ' . esc($r['payment_mode']) . ($r['reference'] ? ' · Ref ' . esc($r['reference']) : '') . '. Thank you.' : 'Please pay by ' . d_fmt($r['due_on']) . '.' . ($co->paymentNote ? ' ' . esc($co->paymentNote) : '') ?></p>
</article>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php if (! $r['paid_on'] && can('receipts', 'edit')): ?>
<div class="modal" id="payModal" role="dialog" aria-modal="true" aria-labelledby="pmTitle">
  <form class="sheet" method="post" action="<?= site_url('super-admin/receipts/' . $r['id'] . '/pay') ?>">
    <?= csrf_field() ?>
    <div class="sheet-head"><h2 id="pmTitle">Record payment · <?= inr($r['total']) ?></h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field"><label for="pDate">Paid on</label><input id="pDate" name="paid_on" type="date" required value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label for="pMode">Mode</label><select id="pMode" name="payment_mode"><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select></div>
      <div class="field full"><label for="pRef">Reference / UTR / cheque no.</label><input id="pRef" name="reference" maxlength="60"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Mark as paid</button></div>
  </form>
</div>
<?php endif ?>
<?= $this->endSection() ?>
