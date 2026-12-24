<?= $this->extend('sa/layout') ?>
<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
$v      = static fn (string $f) => esc(old($f) ?? ($c[$f] ?? ''));
?>
<section class="page-head">
  <div><h1>Company settings</h1><p>Your company’s name, logo and contact details. They appear on every school’s pages and on receipts. The helpline number appears only on the sign-in pages.<?= ! empty($updated['at']) ? ' Last changed ' . d_fmt($updated['at'], 'd M Y, h:i A') . ($updated['by_name'] ? ' by ' . esc($updated['by_name']) : '') . '.' : '' ?></p></div>
</section>

<form method="post" action="<?= site_url('super-admin/settings') ?>" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px">
  <?= csrf_field() ?>
  <div class="grid-2">
    <section class="card blue">
      <div class="card-head"><span class="hic"><?= ic('building') ?></span><h2>Company</h2></div>
      <div class="form-grid">
        <div class="field full"><label for="name">Company name</label><input id="name" name="name" required maxlength="120" value="<?= $v('name') ?>"><?= $err('name') ?></div>
        <div class="field full"><label for="tagline">Tagline</label><input id="tagline" name="tagline" maxlength="150" value="<?= $v('tagline') ?>" placeholder="School ERP subscription"><?= $err('tagline') ?></div>
        <div class="field full"><label for="logo">Logo <small class="muted">(PNG, JPG or WEBP, up to 1 MB; a square logo looks best)</small></label><input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"><?= $err('logo') ?>
          <?php if ($c['logo_src']): ?><div style="display:flex;gap:12px;align-items:center;margin-top:8px"><img src="<?= esc($c['logo_src'], 'attr') ?>" alt="Current logo" style="width:56px;height:56px;border-radius:14px;object-fit:contain;background:#FFF;border:1px solid var(--line)">
            <label style="font-size:13px;display:flex;gap:6px;align-items:center"><input type="checkbox" name="remove_logo" value="1" style="width:16px;height:16px;min-height:0">Remove logo</label></div><?php endif ?></div>
        <div class="field"><label for="gstin">GSTIN <small class="muted">(on receipts)</small></label><input id="gstin" name="gstin" maxlength="15" style="text-transform:uppercase" value="<?= $v('gstin') ?>" placeholder="27ABCDE1234F1Z5"><?= $err('gstin') ?></div>
        <div class="field"><label for="website">Website</label><input id="website" name="website" type="url" value="<?= $v('website') ?>" placeholder="https://elexirweb.tech"><?= $err('website') ?></div>
      </div>
    </section>
    <section class="card green">
      <div class="card-head"><span class="hic"><?= ic('phone') ?></span><h2>Contact</h2></div>
      <div class="form-grid">
        <div class="field full"><label for="address">Address</label><textarea id="address" name="address" rows="3" maxlength="300" style="border-radius:14px;padding:10px 12px;border:1.5px solid var(--line);background:var(--surface-2);font:inherit;color:var(--ink)"><?= $v('address') ?></textarea><?= $err('address') ?></div>
        <div class="field"><label for="phone">Office phone</label><input id="phone" name="phone" type="tel" maxlength="30" value="<?= $v('phone') ?>" placeholder="+91 20 1234 5678"><?= $err('phone') ?></div>
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= $v('email') ?>" placeholder="support@elexirweb.tech"><?= $err('email') ?></div>
      </div>
    </section>
  </div>
  <div class="grid-2">
    <section class="card orange">
      <div class="card-head"><span class="hic"><?= ic('help') ?></span><h2>Helpline<small>Shown only on the sign-in pages</small></h2></div>
      <div class="form-grid">
        <div class="field"><label for="helpline">Helpline number</label><input id="helpline" name="helpline" type="tel" maxlength="30" value="<?= $v('helpline') ?>" placeholder="1800 123 4567"><?= $err('helpline') ?></div>
        <div class="field"><label for="hours">Hours <small class="muted">(optional)</small></label><input id="hours" name="helpline_hours" maxlength="80" value="<?= $v('helpline_hours') ?>" placeholder="Mon–Sat, 9 am – 7 pm"><?= $err('helpline_hours') ?></div>
      </div>
    </section>
    <section class="card purple">
      <div class="card-head"><span class="hic"><?= ic('receipt') ?></span><h2>Receipts</h2></div>
      <div class="field" style="max-width:260px;margin-bottom:12px"><label for="gst_pct">Default GST % on subscription bills</label><input id="gst_pct" name="gst_pct" type="number" min="0" max="50" step="0.01" required value="<?= esc(old('gst_pct', rtrim(rtrim(number_format((float) $c['gst_pct'], 2, '.', ''), '0'), '.'))) ?>"><?= $err('gst_pct') ?><small class="muted">0 = bills without GST. A school can have its own rate or no GST (School → Edit).</small></div>
      <div class="field"><label for="pay">Payment details printed on unpaid receipts</label><textarea id="pay" name="payment_note" rows="3" maxlength="300" placeholder="Bank: … · A/c … · IFSC … · UPI …" style="border-radius:14px;padding:10px 12px;border:1.5px solid var(--line);background:var(--surface-2);font:inherit;color:var(--ink)"><?= $v('payment_note') ?></textarea><?= $err('payment_note') ?></div>
    </section>
  </div>
  <section class="card">
    <div class="card-head"><span class="hic" style="--soft:var(--gold-soft);--c:var(--brand)"><?= ic('eye') ?></span><h2>Preview<small>How it looks at the bottom of school pages</small></h2></div>
    <div class="note blue" style="align-items:center"><?= \App\Libraries\Company::mark(32, 'var(--c-blue)') ?><span><b><?= esc($c['name']) ?></b><?= $c['tagline'] ? ' · ' . esc($c['tagline']) : '' ?><br><small><?= esc(implode(' · ', array_filter([$c['address'], $c['phone'], $c['email'], $c['website']]))) ?: 'Add an address, phone or email above' ?></small></span></div>
  </section>
  <div class="row-actions"><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save settings</button></div>
</form>
<?= $this->endSection() ?>
