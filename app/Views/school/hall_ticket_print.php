<?php
/** Hall tickets, two to an A4 page. @var array $exam @var array $rows @var array $sched (class => papers) @var bool $parent */
$J   = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$s   = $exam['settings'];
$col = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';
$fmt = static fn ($t) => $t ? date('g:i A', strtotime('2000-01-01 ' . $t)) : '';
$ins = array_values(array_filter(array_map('trim', explode("\n", (string) $exam['instructions']))));
$ini = static fn ($n) => implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($n)), 0, 2)));
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hall tickets · <?= esc($exam['name']) ?> · <?= esc($school['name']) ?></title>
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<style>
*{box-sizing:border-box}body{margin:0;background:#e9e6e1;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1b1b1b;font-size:11.5px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.bar{position:sticky;top:0;background:#1f1f24;color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center;z-index:2;flex-wrap:wrap}.bar b{flex:1}
.bar button{border:0;border-radius:10px;padding:8px 14px;font:inherit;font-weight:700;cursor:pointer;background:#FFD166}.bar .w{color:#FFD166;font-size:12.5px}
.page{width:210mm;height:297mm;margin:12px auto;background:#fff;padding:7mm 9mm;display:grid;grid-template-rows:1fr 1fr;gap:6mm;box-shadow:0 2px 12px rgba(0,0,0,.12)}
.tk{border:1.5px solid <?= $col ?>;border-radius:3mm;padding:4mm 5mm;display:flex;flex-direction:column;gap:2.5mm;overflow:hidden;position:relative}
.hd{display:flex;gap:4mm;align-items:center;border-bottom:1.5px solid <?= $col ?>;padding-bottom:2mm}
.hd img{height:14mm;width:14mm;object-fit:contain}.hd .lg{height:14mm;width:14mm;border-radius:50%;background:<?= $col ?>;color:#fff;display:grid;place-items:center;font-weight:900}
.hd .t{flex:1;text-align:center}.hd .t b{display:block;font-size:16px;text-transform:uppercase;letter-spacing:.02em}.hd .t small{display:block;color:#555;font-size:10px}
.ttl{text-align:center}.ttl b{display:inline-block;background:<?= $col ?>;color:#fff;padding:1mm 6mm;border-radius:99px;font-size:12.5px;letter-spacing:.12em}.ttl span{display:block;font-weight:700;margin-top:1mm;font-size:12.5px}
.top{display:grid;grid-template-columns:1fr 30mm;gap:4mm}
.kv{display:grid;grid-template-columns:28mm 1fr;gap:.8mm 3mm;align-content:start}.kv dt{color:#555}.kv dd{margin:0;font-weight:700}.kv dd.big{font-size:13.5px}
.ph{width:30mm;height:36mm;border:1px solid #999;border-radius:1.5mm;overflow:hidden;display:grid;place-items:center;background:#f6f3ee;color:#888;font-size:20px;font-weight:900}.ph img{width:100%;height:100%;object-fit:cover}
.bc{display:block;width:30mm;height:7mm;margin-top:1.5mm}
table{width:100%;border-collapse:collapse}th,td{border:1px solid #bbb;padding:1mm 1.6mm;text-align:left;font-size:10.5px}th{background:#f4f1ec}
td.sg{width:22mm}
.ins{font-size:9.6px;color:#333;margin:0;padding-left:4.5mm;columns:2;column-gap:6mm}.ins li{margin-bottom:.4mm;break-inside:avoid}
.note{font-size:10px;font-weight:700;color:<?= $col ?>}
.ft{display:flex;justify-content:space-between;align-items:flex-end;margin-top:auto;gap:6mm}.ft span{border-top:1px solid #555;padding-top:.8mm;min-width:40mm;text-align:center;font-size:10px}
.ft .sgn{display:flex;flex-direction:column;align-items:center}.ft .sgn img{height:10mm;max-width:38mm;object-fit:contain}
@media print{body{background:#fff}.bar{display:none}.page{margin:0;box-shadow:none;page-break-after:always}.page:last-child{page-break-after:auto}@page{size:A4;margin:0}}
@media screen and (max-width:820px){.page{transform-origin:top left;width:210mm}}
</style>
</head>
<body>
<div class="bar"><b><?= count($rows) ?> hall ticket<?= count($rows) === 1 ? '' : 's' ?> · <?= esc($exam['name']) ?></b><?php if (! empty($held)): ?><span class="w"><?= count($held) ?> held for fee dues – not included</span><?php endif ?><button type="button" id="go">🖨 Print</button></div>
<?php if (! $rows): ?><p style="text-align:center;margin:40px">No hall ticket to print<?= ! empty($held) ? ' – held for fee dues' : '' ?>.</p><?php endif ?>
<?php foreach (array_chunk($rows, 2) as $pair): ?>
<section class="page">
<?php foreach ($pair as $r): $papers = $sched[(int) $r['class_id']] ?? []; ?>
  <article class="tk">
    <div class="hd">
      <?php if ($school['logo_url']): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php else: ?><span class="lg"><?= esc($school['code']) ?></span><?php endif ?>
      <div class="t"><b><?= esc($school['name']) ?></b><small><?= esc(trim(($school['address'] ?? '') . ', ' . $school['city'], ', ')) ?><?= $school['affiliation_no'] ? ' · Affiliation No. ' . esc($school['affiliation_no']) : '' ?></small></div>
      <span style="width:14mm"></span>
    </div>
    <div class="ttl"><b><?= esc($s['title']) ?></b><span><?= esc($exam['name']) ?> · Session <?= esc($session['label'] ?? '') ?></span></div>
    <div class="top">
      <dl class="kv">
        <dt>Hall ticket no.</dt><dd class="big"><?= esc($r['ticket_no']) ?></dd>
        <dt>Student name</dt><dd class="big"><?= esc(mb_strtoupper($r['name'])) ?></dd>
        <dt>Class &amp; section</dt><dd><?= esc($r['class_name'] . ' – ' . $r['section']) ?></dd>
        <dt>Roll no.</dt><dd><?= esc($r['roll_no'] ?: '—') ?></dd>
        <dt>Admission no.</dt><dd><?= esc($r['admission_no'] ?: '—') ?></dd>
        <?php if ($s['father']): ?><dt>Father’s name</dt><dd><?= esc($r['father_name'] ?: '—') ?></dd><?php endif ?>
        <?php if ($r['dob']): ?><dt>Date of birth</dt><dd><?= date('d-m-Y', strtotime($r['dob'])) ?></dd><?php endif ?>
      </dl>
      <div><?php if ($s['photo']): ?><div class="ph"><?php if ($r['photo_url']): ?><img src="<?= base_url($r['photo_url']) ?>" alt=""><?php else: ?><?= esc($ini($r['name'])) ?><?php endif ?></div><?php endif ?>
        <?php if ($s['barcode']): ?><span class="bc"><?= \App\Libraries\IdCards::barcode($r['ticket_no'], 28) ?></span><?php endif ?></div>
    </div>
    <table><thead><tr><th>Date</th><th>Day</th><th>Subject</th><th>Time</th><?= $s['room'] ? '<th>Room</th>' : '' ?><?= $s['marks'] ? '<th>Max marks</th>' : '' ?><th>Invigilator</th></tr></thead><tbody>
      <?php foreach ($papers as $p): ?><tr><td><?= date('d-m-Y', strtotime($p['date'])) ?></td><td><?= date('D', strtotime($p['date'])) ?></td><td><b><?= esc($p['subject']) ?></b><?= $p['note'] ? ' <small>(' . esc($p['note']) . ')</small>' : '' ?></td>
        <td><?= $p['start'] ? esc($fmt($p['start']) . ($p['end'] ? ' – ' . $fmt($p['end']) : '')) : '' ?></td><?= $s['room'] ? '<td>' . esc($p['room'] ?? '') . '</td>' : '' ?><?= $s['marks'] ? '<td>' . ($p['max_marks'] !== null ? (float) $p['max_marks'] : '') . '</td>' : '' ?><td class="sg"></td></tr><?php endforeach ?>
      <?php if (! $papers): ?><tr><td colspan="7" style="text-align:center;color:#888">Timetable not set yet</td></tr><?php endif ?>
    </tbody></table>
    <?php if ($s['report_note']): ?><div class="note"><?= esc($s['report_note']) ?></div><?php endif ?>
    <?php if ($ins): ?><ol class="ins"><?php foreach ($ins as $i): ?><li><?= esc($i) ?></li><?php endforeach ?></ol><?php endif ?>
    <div class="ft">
      <span><?= esc($s['sign_left'] ?: 'Class Teacher') ?></span>
      <span>Student’s signature</span>
      <div class="sgn"><?php if (! empty($sign)): ?><img src="<?= base_url($sign) ?>" alt=""><?php endif ?><span><?= esc($s['sign_right'] ?: 'Principal') ?></span></div>
    </div>
  </article>
<?php endforeach ?>
</section>
<?php endforeach ?>
<script>
document.getElementById('go').onclick = function () {
  <?php if (! $parent && $rows): ?>
  if (!window.__logged) {
    window.__logged = true;
    var fd = new FormData(); fd.append('exam', <?= (int) $exam['id'] ?>); <?= $J(array_column($rows, 'id')) ?>.forEach(function (i) { fd.append('ids[]', i); });
    fd.append(document.querySelector('meta[name=csrf-name]').content, document.querySelector('meta[name=csrf-hash]').content);
    fetch(<?= $J($base . '/exams/tickets/printed') ?>, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(function () {});
  }
  <?php endif ?>
  window.print();
};
</script>
</body>
</html>
