<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $d = static fn ($x) => date('d M Y', strtotime($x)); ?>
<style>
.fa-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,360px),1fr));gap:14px}
.fa{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:16px;display:grid;gap:10px;align-content:start}
.fa h2{margin:0;font-size:17px}.fa .sub{color:var(--muted);font-size:12.5px}
.fa .fee{font-size:22px;font-weight:800}
.fa .dt{display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12.5px}.fa .dt div{background:var(--surface-2);border-radius:12px;padding:8px 10px}.fa .dt small{display:block;color:var(--muted);font-weight:600}
.fa .desc{font-size:13.5px;white-space:pre-line;color:var(--ink-2)}
.fa .st{border-radius:14px;padding:10px 12px;font-size:13.5px}
.fa .st.ok{background:color-mix(in srgb,var(--c-green) 12%,transparent);color:var(--c-green)}.fa .st.wait{background:color-mix(in srgb,var(--c-orange) 14%,transparent);color:var(--c-orange)}
.fa .st.no{background:color-mix(in srgb,var(--c-red) 10%,transparent);color:var(--c-red)}.fa .st.info{background:var(--surface-2);color:var(--ink-2)}
.fa .st b{display:block}
.fa .upi{display:flex;gap:8px;align-items:center;flex-wrap:wrap;font-size:13px}.fa .upi code{background:var(--surface-2);padding:4px 8px;border-radius:8px;font-weight:700}
.fa form{display:grid;gap:8px;border-top:1px dashed var(--line);padding-top:10px}
.fa input[type=text],.fa input[type=file]{width:100%;min-height:42px;border:1.5px solid var(--line);border-radius:12px;padding:8px 12px;background:var(--surface-2);color:var(--ink);font:inherit;box-sizing:border-box}
.fa .steps{display:block!important;margin:0;padding-left:18px;font-size:12.5px;color:var(--muted)}.fa .steps li{display:list-item!important;margin:2px 0}
.fa .paybtn{display:inline-flex;justify-content:center;align-items:center;gap:8px;text-decoration:none}
</style>
<section class="page-head"><div><h1>Activities</h1><p><?= esc($child['name']) ?><?= $e ? ' · Class ' . esc($e['class_name'] . '-' . $e['section']) . ' · ' . esc($e['session']) : '' ?> – optional activities you can join.</p></div></section>
<?php if (! $acts): ?>
  <div class="empty card">No activities for your child’s class right now.</div>
<?php else: ?>
<div class="fa-list">
<?php foreach ($acts as $a): $p = $a['pay']; $live = $p && in_array($p['status'], ['paid', 'pending'], true); ?>
  <article class="fa" data-id="<?= (int) $a['id'] ?>">
    <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start"><div><h2><?= esc($a['name']) ?></h2><div class="sub"><?= esc(implode(' · ', array_filter([$a['category'], $a['venue'], $a['timing']]))) ?></div></div><div class="fee">₹<?= number_format((float) $a['fee'], 0) ?></div></div>
    <div class="dt"><div><small>Activity</small><?= $d($a['starts_on']) ?> – <?= $d($a['ends_on']) ?></div><div><small>Pay by</small><b><?= $d($a['pay_till']) ?></b><?= $a['ext'] ? ' <span style="color:var(--c-orange);font-size:11px">(extended)</span>' : '' ?></div></div>
    <?php if ($a['description']): ?><div class="desc"><?= esc($a['description']) ?></div><?php endif ?>
    <?php if ($p && $p['status'] === 'paid'): ?>
      <div class="st ok"><b>✓ Paid ₹<?= number_format((float) $p['net'], 2) ?></b>Receipt <?= esc($p['receipt_no']) ?> · <?= $d($p['paid_on']) ?><?= (float) $p['discount'] ? ' · discount ₹' . number_format((float) $p['discount'], 0) : '' ?></div>
    <?php elseif ($p && $p['status'] === 'pending'): ?>
      <div class="st wait"><b>Payment sent – the school is checking it</b>UPI transaction <?= esc($p['utr']) ?> · <?= $d($p['submitted_at']) ?></div>
    <?php else: ?>
      <?php if ($p && $p['status'] === 'rejected'): ?><div class="st no"><b>Your last payment was not accepted</b><?= esc($p['reject_reason'] ?? '') ?><br>Please check and pay again, or contact the school office.</div><?php endif ?>
      <?php if ($a['full']): ?><div class="st no"><b>All seats are taken.</b></div>
      <?php elseif ($a['window'] === 'soon'): ?><div class="st info"><b>Payment opens on <?= $d($a['pay_from']) ?></b></div>
      <?php elseif ($a['window'] === 'closed'): ?><div class="st no"><b>The last date to pay was <?= $d($a['pay_till']) ?>.</b>Contact the school office if you still want to join.</div>
      <?php elseif (! $a['upi']): ?><div class="st info"><b>Pay at the school office by <?= $d($a['pay_till']) ?>.</b><?= $school['phone'] ? 'Office: ' . esc($school['phone']) : '' ?></div>
      <?php else: ?>
        <a class="btn btn-brand paybtn" href="<?= esc($a['upi'], 'attr') ?>">Pay ₹<?= number_format((float) $a['fee'], 0) ?> with a UPI app</a>
        <div class="upi">or pay to UPI ID <code><?= esc($school['upi_id']) ?></code><button type="button" class="btn btn-ghost" data-copy="<?= esc($school['upi_id'], 'attr') ?>" style="padding:5px 10px;font-size:12px">Copy</button></div>
        <form data-pay novalidate>
          <ol class="steps"><li>Pay exactly ₹<?= number_format((float) $a['fee'], 0) ?> by GPay / PhonePe / Paytm / BHIM.</li><li>Copy the UPI transaction ID (UTR, usually 12 digits) from the payment details.</li><li>Enter it below and send. You get the receipt once the school checks it.</li></ol>
          <input type="text" name="utr" inputmode="numeric" maxlength="30" placeholder="UPI transaction ID / UTR" aria-label="UPI transaction ID" required>
          <label style="font-size:12.5px;color:var(--muted)">Screenshot of the payment (optional)<input type="file" name="proof" accept="image/*,application/pdf"></label>
          <button type="submit" class="btn btn-brand">I have paid – send to school</button>
        </form>
      <?php endif ?>
    <?php endif ?>
  </article>
<?php endforeach ?>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = window.EwtUI, BASE = <?= $J($base . '/activities/') ?>;
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-copy]'); if (!b) return; (navigator.clipboard ? navigator.clipboard.writeText(b.dataset.copy) : Promise.reject()).then(function () { U.notify.success('UPI ID copied'); }, function () { U.notify.info(b.dataset.copy); }); });
  document.querySelectorAll('form[data-pay]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!f.utr.value.trim()) return U.notify.error('Enter the UPI transaction ID.');
      var fd = new FormData(f), n = document.querySelector('meta[name=csrf-name]'), h = document.querySelector('meta[name=csrf-hash]'); if (n && h) fd.append(n.content, h.content);
      var b = f.querySelector('button[type=submit]'); b.disabled = true;
      fetch(BASE + f.closest('[data-id]').dataset.id + '/pay', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
        if (j.csrf && h) h.content = j.csrf;
        b.disabled = false; if (j.error) return U.notify.error(j.error);
        U.notify.success(j.message); setTimeout(function () { location.reload(); }, 1200);
      }).catch(function () { b.disabled = false; U.notify.error('Could not send. Please try again.'); });
    });
  });
})();
</script>
<?= $this->endSection() ?>
