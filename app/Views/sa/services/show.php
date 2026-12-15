<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\ServiceBilling as SB;
$co  = (object) \App\Libraries\Company::get();
$st  = $b['status'];
$open = $st === 'Due' || $st === 'Overdue';
$wa  = preg_replace('/\D/', '', (string) ($b['whatsapp_no'] ?: $b['phone']));
$wa  = strlen($wa) === 10 ? '91' . $wa : $wa;
$msg = 'Dear ' . $b['school'] . ",\n" . ($st === 'Paid' ? 'Thank you. We have received ' . inr($b['total']) . ' for bill ' . $b['bill_no'] . '.' : 'Bill ' . $b['bill_no'] . ' for ' . inr($b['total']) . ' (' . implode(', ', array_column($lines, 'description')) . ') is due on ' . d_fmt($b['due_on']) . '.' . ($co->payment_note ? "\n" . $co->payment_note : '')) . "\n" . $co->name;
?>
<style>
@media print{.sidebar,.topbar,.bottom-nav,.page-head,.no-print{display:none!important}.main{margin:0!important}.content{padding:0!important}.rdoc{border:0}}
.sv-lines{width:100%;border-collapse:collapse;font-size:13.5px;min-width:0!important}.sv-lines th,.sv-lines td{padding:9px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}.sv-lines th{font-size:11.5px;color:var(--muted);text-transform:uppercase}
.sv-lines .n{text-align:right;white-space:nowrap}.sv-lines tfoot td{border-bottom:0;padding:5px 8px}.sv-lines tfoot .g td{font-size:17px;font-weight:800;border-top:2px solid var(--line);padding-top:10px}
.sv-wrap{overflow-x:auto}
</style>
<section class="page-head">
  <div><h1>Bill <?= esc($b['bill_no']) ?> <?= status_pill($st) ?></h1><p><a class="linkbtn" href="<?= site_url('super-admin/schools/' . $b['school_id']) ?>"><?= esc($b['school']) ?></a> · <?= $b['subscription_id'] ? esc(SB::cycleLabel($b['cycle'])) . ' subscription' : 'One-time bill' ?><?= $b['by_name'] ? ' · by ' . esc($b['by_name']) : ' · made automatically' ?></p></div>
  <div class="page-actions">
    <a class="btn btn-ghost" href="<?= site_url('super-admin/services') ?>">All bills</a>
    <button class="btn btn-ghost" onclick="window.print()"><?= ic('print') ?>Print / PDF</button>
    <?php if ($wa && $st !== 'Cancelled'): ?><a class="btn btn-ghost" target="_blank" rel="noopener" href="https://wa.me/<?= esc($wa, 'url') ?>?text=<?= rawurlencode($msg) ?>"><?= ic('phone') ?><?= $st === 'Paid' ? 'Send thanks' : 'Remind on WhatsApp' ?></a><?php endif ?>
    <?php if ($open && can('services', 'edit')): ?><button class="btn btn-brand" data-open="payModal"><?= ic('rupee') ?>Record payment</button><?php endif ?>
    <?php if ($open && can('services', 'delete')): ?><button class="btn btn-ghost" data-open="cancelModal" style="color:var(--c-red)">Cancel bill</button><?php endif ?>
    <?php if ($st === 'Paid' && can('services', 'delete')): ?>
      <form class="inline-form" method="post" action="<?= site_url('super-admin/services/bills/' . $b['id'] . '/unpay') ?>" data-confirm="The bill goes back to Due or Overdue." data-confirm-title="Remove this payment?" data-danger data-confirm-text="Remove payment"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">Remove payment</button></form>
    <?php endif ?>
  </div>
</section>

<article class="rdoc" style="max-width:860px">
  <div class="rh">
    <div><?php if ($co->logo_src): ?><img src="<?= esc($co->logo_src, 'attr') ?>" alt="" style="height:40px;max-width:140px;object-fit:contain;margin-bottom:6px;display:block"><?php endif ?><h3><?= esc($co->name) ?></h3><small><?= esc($co->tagline) ?><?= $co->gstin ? ' · GSTIN ' . esc($co->gstin) : '' ?></small><?php $line = implode(' · ', array_filter([$co->address, $co->phone, $co->email])); if ($line): ?><br><small><?= esc($line) ?></small><?php endif ?></div>
    <div style="text-align:right"><small style="letter-spacing:.08em;font-weight:700"><?= (float) $b['tax'] > 0 ? 'TAX INVOICE' : 'BILL' ?></small><br><b style="font-size:16px"><?= esc($b['bill_no']) ?></b><br><small>Date <?= d_fmt($b['issued_on']) ?> · Pay by <?= d_fmt($b['due_on']) ?></small></div>
    <span class="stamp <?= $st === 'Cancelled' ? 'Overdue' : $st ?>"><?= strtoupper($st) ?></span>
  </div>
  <div class="rmeta">
    <div><small>Billed to</small><br><b><?= esc($b['school']) ?></b><br><?= esc($b['address'] ?: $b['city']) ?><?= $b['admin_email'] ? '<br>' . esc($b['admin_email']) : '' ?></div>
    <div><small><?= $b['subscription_id'] ? 'Subscription' : 'Bill' ?></small><br><?php if ($b['subscription_id']): ?><b><?= esc($b['sub_name']) ?> · <?= esc(SB::cycleLabel($b['cycle'])) ?></b><br>Period <?= d_fmt($b['period_start']) ?> – <?= d_fmt($b['period_end']) ?><?php else: ?><b>Extra services</b><?php endif ?></div>
  </div>
  <div class="sv-wrap"><table class="sv-lines">
    <thead><tr><th>#</th><th>Description</th><th class="n">Qty</th><th class="n">Rate</th><th class="n">Amount</th><th class="n">GST</th></tr></thead>
    <tbody><?php foreach ($lines as $i => $l): ?>
      <tr><td><?= $i + 1 ?></td><td><b><?= esc($l['description']) ?></b><?= $l['period_start'] ? '<br><small class="muted">' . d_fmt($l['period_start']) . ($l['period_end'] ? ' – ' . d_fmt($l['period_end']) : '') . '</small>' : '' ?></td>
        <td class="n"><?= rtrim(rtrim(number_format((float) $l['qty'], 2), '0'), '.') ?></td><td class="n"><?= inr($l['rate']) ?></td><td class="n"><?= inr($l['amount']) ?></td><td class="n"><?= (float) $l['gst_pct'] ?>% · <?= inr($l['tax']) ?></td></tr>
    <?php endforeach ?></tbody>
    <tfoot>
      <tr><td colspan="4" class="n">Amount</td><td colspan="2" class="n"><?= inr($b['subtotal']) ?></td></tr>
      <?php if ((float) $b['discount'] > 0): ?><tr><td colspan="4" class="n">Discount</td><td colspan="2" class="n">− <?= inr($b['discount']) ?></td></tr><?php endif ?>
      <tr><td colspan="4" class="n">GST</td><td colspan="2" class="n"><?= inr($b['tax']) ?></td></tr>
      <tr class="g"><td colspan="4" class="n">Total</td><td colspan="2" class="n"><?= inr($b['total']) ?></td></tr>
    </tfoot>
  </table></div>
  <?php if ($b['notes']): ?><p style="margin:12px 0 0;font-size:13px"><b>Note:</b> <?= esc($b['notes']) ?></p><?php endif ?>
  <p style="margin:14px 0 0;font-size:12.5px"><?php if ($st === 'Cancelled'): ?>Cancelled on <?= d_fmt($b['cancelled_at']) ?><?= $b['cancelled_by_name'] ? ' by ' . esc($b['cancelled_by_name']) : '' ?>: <?= esc($b['cancel_reason']) ?>
    <?php elseif ($b['paid_on']): ?>Paid on <?= d_fmt($b['paid_on']) ?> by <?= esc($b['payment_mode']) ?><?= $b['reference'] ? ' · Ref ' . esc($b['reference']) : '' ?>. Thank you.
    <?php else: ?>Please pay by <?= d_fmt($b['due_on']) ?>.<?= $co->payment_note ? ' ' . esc($co->payment_note) : '' ?><?php endif ?></p>
</article>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php if ($open && can('services', 'edit')): ?>
<div class="modal" id="payModal" role="dialog" aria-modal="true" aria-labelledby="pmTitle">
  <form class="sheet" method="post" action="<?= site_url('super-admin/services/bills/' . $b['id'] . '/pay') ?>"><?= csrf_field() ?>
    <div class="sheet-head"><h2 id="pmTitle">Record payment · <?= inr($b['total']) ?></h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field"><label for="pDate">Paid on</label><input id="pDate" name="paid_on" type="date" required value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label for="pMode">Mode</label><select id="pMode" name="payment_mode"><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select></div>
      <div class="field full"><label for="pRef">Reference / UTR / cheque no.</label><input id="pRef" name="reference" maxlength="60"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Mark as paid</button></div>
  </form>
</div>
<?php endif ?>
<?php if ($open && can('services', 'delete')): ?>
<div class="modal" id="cancelModal" role="dialog" aria-modal="true" aria-labelledby="cmTitle">
  <form class="sheet" method="post" action="<?= site_url('super-admin/services/bills/' . $b['id'] . '/cancel') ?>"><?= csrf_field() ?>
    <div class="sheet-head"><h2 id="cmTitle">Cancel bill <?= esc($b['bill_no']) ?>?</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <p class="small muted" style="margin:0">The bill stays in the list marked “Cancelled” and is not counted. Its number is not reused.<?= $b['subscription_id'] ? ' The subscription itself carries on; end or pause it under Subscriptions if needed.' : '' ?></p>
    <div class="field"><label for="cReason">Why is it cancelled?</label><input id="cReason" name="reason" maxlength="255" required minlength="3" placeholder="e.g. Raised by mistake, school did not take the service"></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Keep the bill</button><button class="btn btn-brand" type="submit" style="background:var(--c-red)">Cancel bill</button></div>
  </form>
</div>
<?php endif ?>
<?= $this->endSection() ?>
