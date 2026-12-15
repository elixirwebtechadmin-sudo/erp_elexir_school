<?php
/**
 * Printable A4 page with the school letterhead: student profile, TC, bonafide, travel NOC or fee defaulter notice.
 * Expects $school, $type, $st, $cur (enrollment), $doc (null for profile), $back, $issuer.
 */
$d       = $doc['details'] ?? [];
$g       = $st['gender'] ?? 'Other';
$he      = $g === 'Male' ? 'he' : ($g === 'Female' ? 'she' : 'they');
$his     = $g === 'Male' ? 'his' : ($g === 'Female' ? 'her' : 'their');
$child   = $g === 'Male' ? 'son' : ($g === 'Female' ? 'daughter' : 'child');
$parents = implode(' and ', array_filter([$st['father_name'] ? 'Mr. ' . $st['father_name'] : null, $st['mother_name'] ? 'Mrs. ' . $st['mother_name'] : null])) ?: 'his/her parents';
$words   = static function (int $n) use (&$words): string {
    $a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $t = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    if ($n < 20) { return $a[$n]; }
    if ($n < 100) { return trim($t[intdiv($n, 10)] . ' ' . $a[$n % 10]); }
    if ($n < 1000) { return trim($a[intdiv($n, 100)] . ' Hundred ' . $words($n % 100)); }
    return trim($words(intdiv($n, 1000)) . ' Thousand ' . $words($n % 1000));
};
$ordinal = static fn (int $n) => ['', 'First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth', 'Seventh', 'Eighth', 'Ninth', 'Tenth', 'Eleventh', 'Twelfth', 'Thirteenth', 'Fourteenth', 'Fifteenth',
    'Sixteenth', 'Seventeenth', 'Eighteenth', 'Nineteenth', 'Twentieth', 'Twenty-first', 'Twenty-second', 'Twenty-third', 'Twenty-fourth', 'Twenty-fifth', 'Twenty-sixth', 'Twenty-seventh',
    'Twenty-eighth', 'Twenty-ninth', 'Thirtieth', 'Thirty-first'][$n];
$dobWords = $st['dob'] ? $ordinal((int) date('j', strtotime($st['dob']))) . ' ' . date('F', strtotime($st['dob'])) . ' ' . $words((int) date('Y', strtotime($st['dob']))) : '';
$titles  = ['profile' => 'Student Profile', 'tc' => 'Transfer Certificate', 'bonafide' => 'Bonafide Certificate', 'travel_noc' => 'No Objection Certificate (Travel)', 'defaulter' => 'Fee Due Notice'];
$brand   = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $school['brand_color']) ? $school['brand_color'] : '#7A4F00';
$cls     = $cur ? 'Class ' . $cur['class_name'] . '-' . $cur['section'] : '—';
$row     = static fn (string $k, $v) => '<tr><th>' . esc($k) . '</th><td>' . ($v === null || $v === '' ? '—' : esc((string) $v)) . '</td></tr>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($titles[$type]) ?> · <?= esc($st['name']) ?><?= $doc ? ' · ' . esc($doc['serial_no']) : '' ?></title>
<style>
:root{--brand:<?= $brand ?>}
*{box-sizing:border-box}
body{margin:0;background:#E9E5DF;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1d1d1f}
.bar{position:sticky;top:0;z-index:2;display:flex;gap:10px;align-items:center;justify-content:center;flex-wrap:wrap;padding:12px;background:#1d1d1f;color:#fff}
.bar a,.bar button{font:600 14px inherit;font-family:inherit;padding:10px 18px;border-radius:10px;border:0;cursor:pointer;text-decoration:none}
.bar button{background:var(--brand);color:#fff}.bar a{background:#3a3a3c;color:#fff}
.bar span{font-size:13px;opacity:.8}
.page{width:210mm;min-height:297mm;margin:18px auto;background:#fff;padding:14mm 16mm;position:relative;box-shadow:0 4px 30px rgba(0,0,0,.12);display:flex;flex-direction:column}
.page::before{content:"";position:absolute;inset:7mm;border:2px solid var(--brand);border-radius:4px;pointer-events:none}
.page::after{content:"";position:absolute;inset:8.5mm;border:.6px solid color-mix(in srgb,var(--brand) 50%,#fff);pointer-events:none}
.head{display:flex;align-items:center;gap:16px;padding-bottom:12px;border-bottom:2px solid var(--brand);position:relative;z-index:1}
.head img,.head .mk{width:74px;height:74px;object-fit:contain;border-radius:12px}
.head .mk{display:grid;place-items:center;background:var(--brand);color:#fff;font-weight:800;font-size:22px}
.head .t{flex:1;text-align:center}
.head h1{margin:0;font-size:24px;letter-spacing:.5px;color:var(--brand);text-transform:uppercase}
.head p{margin:3px 0 0;font-size:12px;color:#444}
.head .codes{font-size:11px;color:#555;margin-top:4px}
.title{margin:18px auto 6px;text-align:center}
.title h2{display:inline-block;margin:0;font-size:19px;letter-spacing:2px;text-transform:uppercase;border:1.5px solid var(--brand);color:var(--brand);padding:6px 22px;border-radius:30px}
.meta{display:flex;justify-content:space-between;font-size:12.5px;margin:12px 0 6px;color:#333}
.body{font-size:14.5px;line-height:2;text-align:justify;margin-top:10px;flex:1}
.body b{border-bottom:1px dotted #888}
table.kv{width:100%;border-collapse:collapse;font-size:13px;margin-top:8px}
table.kv th,table.kv td{border:1px solid #cfcfcf;padding:7px 10px;text-align:left;vertical-align:top}
table.kv th{width:38%;background:#faf7f2;font-weight:600;color:#333}
.sec-h{margin:16px 0 4px;font-size:13px;font-weight:700;color:var(--brand);text-transform:uppercase;letter-spacing:1px}
.photo{float:right;width:30mm;height:36mm;border:1px solid #bbb;margin:0 0 8px 12px;display:grid;place-items:center;font-size:11px;color:#888;overflow:hidden;background:#fafafa}
.photo img{width:100%;height:100%;object-fit:cover}
.sign{display:flex;justify-content:space-between;align-items:flex-end;margin-top:40px;font-size:13px}
.sign div{text-align:center;min-width:150px}
.sign div::before{content:"";display:block;border-top:1px solid #333;margin-bottom:6px}
.foot{font-size:10.5px;color:#777;text-align:center;margin-top:16px}
.void{position:absolute;inset:0;display:grid;place-items:center;pointer-events:none;z-index:3}
.void span{transform:rotate(-30deg);font-size:110px;font-weight:900;color:rgba(200,0,0,.16);border:10px solid rgba(200,0,0,.16);padding:10px 40px;border-radius:20px}
.amount{font-size:20px;font-weight:800;color:#b00020}
@media print{
  body{background:#fff}.bar{display:none}
  .page{margin:0;box-shadow:none;width:auto;min-height:auto;height:calc(297mm - 0.5mm);page-break-after:always}
  @page{size:A4;margin:0}
}
@media (max-width:820px){.page{width:auto;min-height:auto;margin:10px;padding:22px}.page::before,.page::after{display:none}.head h1{font-size:18px}.head img,.head .mk{width:54px;height:54px}}
</style>
</head>
<body>
<?php $okMsg = session()->getFlashdata('success'); ?>
<?php if ($okMsg): ?><div style="background:#0E7A43;color:#fff;text-align:center;padding:10px;font-size:14px" role="status"><?= esc($okMsg) ?></div><?php endif ?>
<div class="bar"><button type="button" onclick="window.print()">🖨 Print</button><a href="<?= esc($back, 'attr') ?>">← Back to student</a><span><?= esc($titles[$type]) ?><?= $doc ? ' · ' . esc($doc['serial_no']) : '' ?></span></div>
<main class="page">
  <?php if ($doc && $doc['cancelled']): ?><div class="void"><span>CANCELLED</span></div><?php endif ?>
  <header class="head">
    <?php if ($school['logo_url']): ?><img src="<?= esc(base_url($school['logo_url']), 'attr') ?>" alt=""><?php else: ?><span class="mk"><?= esc($school['code']) ?></span><?php endif ?>
    <div class="t">
      <h1><?= esc($school['name']) ?></h1>
      <p><?= esc(trim(($school['address'] ?: '') . ($school['address'] && stripos($school['address'], $school['city']) === false ? ', ' . $school['city'] : (! $school['address'] ? $school['city'] : '')))) ?></p>
      <p><?= esc(implode(' · ', array_filter([$school['phone'] ? 'Phone: ' . $school['phone'] : null, $school['admin_email'] ? 'Email: ' . $school['admin_email'] : null]))) ?></p>
      <div class="codes"><?= esc(implode(' · ', array_filter([$school['board'] ?: null, $school['affiliation_no'] ? 'Affiliation No. ' . $school['affiliation_no'] : null,
          $school['reg_no'] ? 'Reg. No. ' . $school['reg_no'] : null, $school['institution_code'] ? 'School Code ' . $school['institution_code'] : null]))) ?></div>
    </div>
    <span style="width:74px" aria-hidden="true"></span>
  </header>

  <div class="title"><h2><?= esc($titles[$type]) ?></h2></div>
  <div class="meta">
    <span><?= $doc ? 'No.: <b>' . esc($doc['serial_no']) . '</b>' : 'Admission No.: <b>' . esc($st['admission_no']) . '</b>' ?></span>
    <span>Date: <b><?= d_fmt($doc['issued_on'] ?? date('Y-m-d')) ?></b></span>
  </div>

<?php if ($type === 'profile'): ?>
  <div class="body" style="line-height:1.5">
    <div class="photo"><?php if ($st['photo_url']): ?><img src="<?= esc(base_url($st['photo_url']), 'attr') ?>" alt=""><?php else: ?>Photo<?php endif ?></div>
    <div class="sec-h">Personal information</div>
    <table class="kv"><?= $row('Name', $st['name']) . $row('Gender', $st['gender']) . $row('Date of birth', d_fmt($st['dob']) . ($dobWords ? ' (' . $dobWords . ')' : ''))
      . $row('Aadhaar', $st['aadhaar_last4'] ? 'xxxx xxxx ' . $st['aadhaar_last4'] : '') . $row('Nationality', $st['nationality']) . $row('Religion', $st['religion'])
      . $row('Category', $st['category']) . $row('Caste / Sub-caste', implode(' / ', array_filter([$st['caste'], $st['sub_caste']]))) . $row('Blood group', $st['blood_group'])
      . $row('Mother tongue', $st['mother_tongue']) . $row('Address', $st['address']) ?></table>
    <div class="sec-h">Academic information</div>
    <table class="kv"><?= $row('Admission number', $st['admission_no']) . $row('Student ID', ($cur['student_yearly_id'] ?? '') . ' · ' . $st['uid']) . $row('Class & roll', $cur ? $cls . ' · Roll ' . $cur['roll_no'] : '—')
      . $row('Session', $session['label'] ?? '') . $row('Admission date', d_fmt($st['admitted_on']) . ' · ' . (($st['admission_type'] ?? 'New') === 'Old' ? 'Old student' : 'New admission')) . $row('Registration date', $st['registered_on'] ? d_fmt($st['registered_on']) : '')
      . $row('Register no. / STS no.', implode(' / ', array_filter([$st['register_no'], $st['sts_no']]))) . $row('Status', $st['status'] . ($st['status_note'] ? ' · ' . $st['status_note'] : '')) ?></table>
    <div class="sec-h">Parents</div>
    <table class="kv"><?= $row('Father', implode(' · ', array_filter([$st['father_name'], $st['father_phone'], $st['father_occupation'], $st['father_email']])))
      . $row('Mother', implode(' · ', array_filter([$st['mother_name'], $st['mother_phone']]))) ?></table>
  </div>
  <div class="sign"><div>Parent’s signature</div><div>Principal</div></div>

<?php elseif ($type === 'tc'): ?>
  <div class="body" style="line-height:1.5">
    <table class="kv">
      <?= $row('1. Name of the pupil', $st['name'])
        . $row('2. Admission number', $st['admission_no'])
        . $row('3. Father’s name', $st['father_name']) . $row('4. Mother’s name', $st['mother_name'])
        . $row('5. Nationality', $st['nationality']) . $row('6. Religion / Category', implode(' / ', array_filter([$st['religion'], $st['category']])))
        . $row('7. Caste / Sub-caste', implode(' / ', array_filter([$st['caste'], $st['sub_caste']])))
        . $row('8. Date of birth (as in admission register)', d_fmt($st['dob']) . ($dobWords ? ' — ' . $dobWords : ''))
        . $row('9. Date of admission', d_fmt($st['admitted_on']))
        . $row('10. Class in which the pupil last studied', $d['class_studied'] ?? '')
        . $row('11. Whether qualified for promotion', ($d['promotion'] ?? '') . (! empty($d['promoted_to']) ? ' — to ' . $d['promoted_to'] : ''))
        . $row('12. Fees paid up to', $d['fees_paid_upto'] ?? '')
        . $row('13. General conduct', $d['conduct'] ?? '')
        . $row('14. Date of application for certificate', d_fmt($d['applied_on'] ?? null))
        . $row('15. Date of leaving the school', d_fmt($d['leaving_date'] ?? null))
        . $row('16. Reason for leaving', $d['reason'] ?? '')
        . $row('17. Register no. / STS no.', implode(' / ', array_filter([$st['register_no'], $st['sts_no']])))
        . $row('18. Any other remarks', $d['remarks'] ?? '') ?>
    </table>
    <p style="margin-top:14px;font-size:13px">Certified that the above information is in accordance with the school register.</p>
  </div>
  <div class="sign"><div>Prepared by<br><small><?= esc($issuer ?? '') ?></small></div><div>Checked by</div><div>Principal<br><small>(seal)</small></div></div>

<?php elseif ($type === 'bonafide'): ?>
  <div class="body">
    <p>This is to certify that <b><?= esc($st['name']) ?></b>, <?= $child ?> of <b><?= esc($parents) ?></b>, is a bonafide student of this school, studying in <b><?= esc($d['class'] ?? $cls) ?></b> during the academic session <b><?= esc($d['session'] ?? '') ?></b>.</p>
    <p><?= ucfirst($his) ?> admission number is <b><?= esc($st['admission_no']) ?></b> and <?= $his ?> date of birth as per the school records is <b><?= d_fmt($st['dob']) ?></b> (<?= esc($dobWords) ?>).</p>
    <p>To the best of our knowledge, <?= $he ?> bear<?= $he === 'they' ? '' : 's' ?> a good moral character. This certificate is issued on the request of the parent for the purpose of <b><?= esc($d['purpose'] ?? '') ?></b>.</p>
  </div>
  <div class="sign"><div>Place: <?= esc($school['city']) ?><br>Date: <?= d_fmt($doc['issued_on']) ?></div><div>Principal<br><small>(seal)</small></div></div>

<?php elseif ($type === 'travel_noc'): ?>
  <div class="body">
    <p style="margin:0">To whom it may concern,</p>
    <p>This is to certify that <b><?= esc($st['name']) ?></b>, <?= $child ?> of <b><?= esc($parents) ?></b>, is a bonafide student of this school studying in <b><?= esc($d['class'] ?? $cls) ?></b> (session <?= esc($d['session'] ?? '') ?>), admission number <b><?= esc($st['admission_no']) ?></b>, date of birth <b><?= d_fmt($st['dob']) ?></b>.</p>
    <p>The school has <b>no objection</b> to <?= $his ?> travelling to <b><?= esc($d['destination'] ?? '') ?></b> from <b><?= d_fmt($d['from_date'] ?? null) ?></b> to <b><?= d_fmt($d['to_date'] ?? null) ?></b> for <b><?= esc($d['purpose'] ?? '') ?></b>, accompanied by <b><?= esc($d['accompanied_by'] ?? '') ?></b>.</p>
    <p><?= ucfirst($he) ?> <?= $he === 'they' ? 'are' : 'is' ?> expected to resume classes after the travel period. The school bears no responsibility for the student during the travel.</p>
  </div>
  <div class="sign"><div>Place: <?= esc($school['city']) ?><br>Date: <?= d_fmt($doc['issued_on']) ?></div><div>Principal<br><small>(seal)</small></div></div>

<?php else: /* defaulter */ ?>
  <div class="body" style="line-height:1.75">
    <p style="margin:0">To,<br>The parent of <b><?= esc($st['name']) ?></b> (<?= esc($d['class'] ?? $cls) ?>, Adm. No. <?= esc($st['admission_no']) ?>)<br><?= esc($st['father_name'] ?: $st['mother_name'] ?: '') ?><?= $st['father_phone'] ? ' · ' . esc($st['father_phone']) : '' ?></p>
    <p><b style="border:0">Subject: Reminder for pending school fees — session <?= esc($d['session'] ?? '') ?></b></p>
    <p>Dear Parent, our records show that the following fees for your ward are overdue as on <?= d_fmt($doc['issued_on']) ?>:</p>
    <table class="kv">
      <tr><th style="width:auto">Fee head</th><td style="text-align:right;font-weight:600;background:#faf7f2">Amount due till date</td></tr>
      <?php foreach ($d['heads'] ?? [] as $h): ?><tr><th style="width:auto;font-weight:400"><?= esc($h['name']) ?></th><td style="text-align:right"><?= inr($h['amount']) ?></td></tr><?php endforeach ?>
      <tr><th style="width:auto">Total billed</th><td style="text-align:right"><?= inr($d['billed'] ?? 0) ?></td></tr>
      <tr><th style="width:auto">Paid so far</th><td style="text-align:right">− <?= inr($d['paid'] ?? 0) ?></td></tr>
      <tr><th style="width:auto">Balance to pay</th><td style="text-align:right" class="amount"><?= inr($d['due'] ?? 0) ?></td></tr>
    </table>
    <p>Kindly clear the balance of <b><?= inr($d['due'] ?? 0) ?></b> on or before <b><?= d_fmt($d['pay_by'] ?? null) ?></b>. A late fine may apply as per the school’s fee rules. Please ignore this notice if you have paid in the last few days.</p>
    <?php if (! empty($d['note'])): ?><p><?= esc($d['note']) ?></p><?php endif ?>
  </div>
  <div class="sign"><div>Accounts office</div><div>Principal<br><small>(seal)</small></div></div>
<?php endif ?>

  <div class="foot"><?= $doc ? esc($doc['serial_no']) . ' · ' : '' ?>Generated by <?= esc($school['name']) ?> school ERP<?= $doc && $doc['cancelled'] ? ' · This document was cancelled and is not valid.' : '' ?></div>
</main>
</body>
</html>
