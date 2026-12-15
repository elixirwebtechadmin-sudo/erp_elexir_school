<?php
/**
 * Printable admission application (A4, school letterhead, office-use block).
 * Used by staff (Applications → Print) and by parents on their private link ($public = true).
 */
$public = $public ?? false;
$brand  = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $school['brand_color']) ? $school['brand_color'] : '#7A4F00';
$row    = static fn (string $k, $v) => '<tr><th>' . esc($k) . '</th><td>' . ($v === null || $v === '' ? '—' : esc((string) $v)) . '</td></tr>';
$pill   = ['Pending' => '#B26A00', 'Admitted' => '#0E7A43', 'Rejected' => '#B00020'][$ap['status']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Admission form <?= esc($ap['app_no']) ?> · <?= esc($ap['name']) ?></title>
<style>
:root{--brand:<?= $brand ?>}
*{box-sizing:border-box}
body{margin:0;background:#E9E5DF;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1d1d1f}
.bar{position:sticky;top:0;z-index:2;display:flex;gap:10px;align-items:center;justify-content:center;flex-wrap:wrap;padding:12px;background:#1d1d1f;color:#fff}
.bar a,.bar button{font:600 14px inherit;font-family:inherit;padding:10px 18px;border-radius:10px;border:0;cursor:pointer;text-decoration:none}
.bar button{background:var(--brand);color:#fff}.bar a{background:#3a3a3c;color:#fff}
.ok{background:#0E7A43;color:#fff;text-align:center;padding:14px;font-size:15px;line-height:1.5}
.page{width:210mm;min-height:297mm;margin:18px auto;background:#fff;padding:12mm 14mm;position:relative;box-shadow:0 4px 30px rgba(0,0,0,.12)}
.page::before{content:"";position:absolute;inset:6mm;border:2px solid var(--brand);border-radius:4px;pointer-events:none}
.head{display:flex;align-items:center;gap:14px;padding-bottom:10px;border-bottom:2px solid var(--brand)}
.head img,.head .mk{width:66px;height:66px;object-fit:contain;border-radius:12px}
.head .mk{display:grid;place-items:center;background:var(--brand);color:#fff;font-weight:800;font-size:20px}
.head .t{flex:1;text-align:center}
.head h1{margin:0;font-size:22px;color:var(--brand);text-transform:uppercase;letter-spacing:.5px}
.head p{margin:2px 0 0;font-size:11.5px;color:#444}
.title{display:flex;justify-content:space-between;align-items:center;margin:12px 0 8px;gap:10px}
.title h2{margin:0;font-size:17px;letter-spacing:1.5px;text-transform:uppercase;color:var(--brand)}
.title .st{font-size:12px;font-weight:700;color:#fff;background:<?= $pill ?>;padding:4px 12px;border-radius:20px}
.meta{display:flex;justify-content:space-between;font-size:12px;color:#333;margin-bottom:6px}
.grid{display:grid;grid-template-columns:1fr 32mm;gap:10px}
.photo{width:32mm;height:38mm;border:1px solid #bbb;display:grid;place-items:center;font-size:11px;color:#888;overflow:hidden;background:#fafafa}
.photo img{width:100%;height:100%;object-fit:cover}
.sec{margin:10px 0 4px;font-size:12px;font-weight:700;color:var(--brand);text-transform:uppercase;letter-spacing:1px}
table.kv{width:100%;border-collapse:collapse;font-size:12px}
table.kv th,table.kv td{border:1px solid #d3d3d3;padding:5px 8px;text-align:left;vertical-align:top}
table.kv th{width:30%;background:#faf7f2;font-weight:600;color:#333}
table.two td,table.two th{width:25%}
.office{margin-top:12px;border:1.5px dashed var(--brand);border-radius:6px;padding:8px 10px;font-size:12px}
.office h3{margin:0 0 6px;font-size:12px;text-transform:uppercase;letter-spacing:1px;color:var(--brand)}
.office .lines{display:grid;grid-template-columns:repeat(4,1fr);gap:8px 14px}
.office .lines span{border-bottom:1px solid #999;padding:10px 0 2px;color:#555}
.decl{font-size:11.5px;margin-top:10px;color:#333}
.sign{display:flex;justify-content:space-between;margin-top:30px;font-size:12px}
.sign div{min-width:150px;text-align:center}.sign div::before{content:"";display:block;border-top:1px solid #333;margin-bottom:4px}
.foot{font-size:10px;color:#777;text-align:center;margin-top:10px}
@media print{body{background:#fff}.bar,.ok{display:none}.page{margin:0;box-shadow:none;width:auto;min-height:auto}@page{size:A4;margin:0}}
@media (max-width:820px){.page{width:auto;min-height:auto;margin:10px;padding:18px}.page::before{display:none}.grid{grid-template-columns:1fr}.office .lines{grid-template-columns:1fr 1fr}}
</style>
</head>
<body>
<?php if ($public && ! empty($submitted)): ?>
  <div class="ok" role="status"><b>Application sent.</b> Your application number is <b><?= esc($submitted) ?></b>. Save or bookmark this page — you can open it again to see the status or print the form.</div>
<?php endif ?>
<div class="bar"><button type="button" onclick="window.print()">🖨 Print form</button><a href="<?= esc($back, 'attr') ?>"><?= $public ? 'School sign-in page' : '← Back to application' ?></a></div>
<main class="page">
  <header class="head">
    <?php if ($school['logo_url']): ?><img src="<?= esc(base_url($school['logo_url']), 'attr') ?>" alt=""><?php else: ?><span class="mk"><?= esc($school['code']) ?></span><?php endif ?>
    <div class="t"><h1><?= esc($school['name']) ?></h1>
      <p><?= esc($school['address'] && stripos($school['address'], $school['city']) !== false ? $school['address'] : implode(', ', array_filter([$school['address'], $school['city']]))) ?></p>
      <p><?= esc(implode(' · ', array_filter([$school['phone'] ? 'Phone: ' . $school['phone'] : null, $school['admin_email'] ?: null, $school['affiliation_no'] ? 'Affiliation No. ' . $school['affiliation_no'] : null]))) ?></p></div>
    <span style="width:66px"></span>
  </header>
  <div class="title"><h2>Admission application form</h2><span class="st"><?= esc($ap['status']) ?></span></div>
  <div class="meta"><span>Application No.: <b><?= esc($ap['app_no']) ?></b></span><span>Academic year: <b><?= esc($ap['session_label'] ?? '') ?></b></span><span>Date: <b><?= d_fmt($ap['created_at']) ?></b></span></div>

  <div class="grid">
    <div>
      <div class="sec">Student</div>
      <table class="kv"><?= $row('Name', $ap['name']) . $row('Admission sought for', 'Class ' . ($ap['class_name'] ?? '—')) . $row('Gender / Date of birth', $ap['gender'] . ' · ' . d_fmt($ap['dob']))
        . $row('Aadhaar', $ap['aadhaar_last4'] ? 'xxxx xxxx ' . $ap['aadhaar_last4'] : '') . $row('Nationality / Religion', implode(' / ', array_filter([$ap['nationality'], $ap['religion']])))
        . $row('Category / Caste / Sub-caste', implode(' / ', array_filter([$ap['category'], $ap['caste'], $ap['sub_caste']]))) ?></table>
    </div>
    <div class="photo"><?php if ($ap['photo_url']): ?><img src="<?= esc(base_url($ap['photo_url']), 'attr') ?>" alt=""><?php else: ?>Paste photo<?php endif ?></div>
  </div>
  <table class="kv two" style="margin-top:-1px">
    <tr><th>Blood group</th><td><?= esc($ap['blood_group'] ?: '—') ?></td><th>Mother tongue</th><td><?= esc($ap['mother_tongue'] ?: '—') ?></td></tr>
    <tr><th>Other languages</th><td><?= esc($ap['other_languages'] ?: '—') ?></td><th>APL / BPL</th><td><?= esc($ap['apl_bpl'] ?: '—') ?></td></tr>
    <tr><th>Transport</th><td><?= $ap['transport'] ? 'Needed' : 'Not needed' ?></td><th>Area</th><td><?= esc($ap['area'] ?: '—') ?></td></tr>
    <tr><th>Previous school</th><td><?= esc($ap['previous_school'] ?: '—') ?></td><th>Previous class</th><td><?= esc($ap['previous_class'] ?: '—') ?></td></tr>
    <tr><th>Address</th><td colspan="3"><?= esc($ap['address'] ?: '—') ?></td></tr>
  </table>
  <div class="sec">Parents</div>
  <table class="kv two">
    <tr><th></th><th style="background:#f1ece4">Father</th><th></th><th style="background:#f1ece4">Mother</th></tr>
    <tr><th>Name</th><td><?= esc($ap['father_name'] ?: '—') ?></td><th>Name</th><td><?= esc($ap['mother_name'] ?: '—') ?></td></tr>
    <tr><th>Mobile</th><td><?= esc($ap['father_phone'] ?: '—') ?></td><th>Mobile</th><td><?= esc($ap['mother_phone'] ?: '—') ?></td></tr>
    <tr><th>Email</th><td><?= esc($ap['father_email'] ?: '—') ?></td><th>Email</th><td><?= esc($ap['mother_email'] ?: '—') ?></td></tr>
    <tr><th>Occupation</th><td><?= esc($ap['father_occupation'] ?: '—') ?></td><th>Occupation</th><td><?= esc($ap['mother_occupation'] ?: '—') ?></td></tr>
    <tr><th>Employer</th><td><?= esc($ap['father_employer'] ?: '—') ?></td><th>Employer</th><td><?= esc($ap['mother_employer'] ?: '—') ?></td></tr>
    <tr><th>Aadhaar</th><td><?= $ap['father_aadhaar_last4'] ? 'xxxx ' . esc($ap['father_aadhaar_last4']) : '—' ?></td><th>Aadhaar</th><td><?= $ap['mother_aadhaar_last4'] ? 'xxxx ' . esc($ap['mother_aadhaar_last4']) : '—' ?></td></tr>
  </table>
  <p class="decl">I declare that the information given above is correct to the best of my knowledge.</p>
  <div class="sign"><div>Date</div><div>Signature of parent / guardian</div></div>

  <section class="office">
    <h3>For office use only</h3>
    <div class="lines">
      <span>Class granted:</span><span>Section:</span><span>Academic year: <?= esc($ap['session_label'] ?? '') ?></span><span>Approved / Rejected: <?= $ap['status'] !== 'Pending' ? esc($ap['status']) : '' ?></span>
      <span>Admission no.: <?= esc($ap['student_admission_no'] ?? '') ?></span><span>Date:</span><span>Checked by:</span><span>Principal:</span>
    </div>
  </section>
  <div class="foot"><?= esc($ap['app_no']) ?> · <?= $ap['source'] === 'parent' ? 'Filled online by parent' : 'Entered at the school office' ?> · <?= esc($school['name']) ?></div>
</main>
</body>
</html>
