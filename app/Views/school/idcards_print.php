<?php
use App\Libraries\IdCards;

/** @var array $s settings  @var array $rows  @var string $kind  @var string $layout */
$J      = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$land   = $s['orientation'] === 'landscape';
$fields = $s['fields'];
$d      = static fn ($v) => $v ? date('d-m-Y', strtotime($v)) : '';
$t      = static fn ($v) => $v ? date('g:i A', strtotime($v)) : '';
$valid  = $s['validity'] !== '' ? $s['validity'] : ($kind === 'student' ? 'Session ' . ($session['label'] ?? '') : 'Valid till 31-03-' . (date('n') >= 4 ? date('Y') + 1 : date('Y')));
$initials = static fn ($n) => strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($n)), 0, 2))));
$logo   = $school['logo_url'] ? base_url($school['logo_url']) : null;

// transport cards first, then the rest – printed as separate groups
$groups = $kind === 'student'
    ? array_filter(['transport' => array_values(array_filter($rows, static fn ($r) => $r['transport'])), 'regular' => array_values(array_filter($rows, static fn ($r) => ! $r['transport']))])
    : ['staff' => $rows];
$gname  = ['transport' => 'Transport students', 'regular' => 'Students without transport', 'staff' => 'Staff'];

$front = static function (array $r, string $g) use ($s, $kind, $fields, $d, $t, $valid, $initials, $logo, $school, $land): string {
    $color = $g === 'transport' ? $s['transport_color'] : $s['color'];
    $label = $kind === 'staff' ? $s['staff_label'] : ($g === 'transport' ? $s['transport_label'] : $s['regular_label']);
    $rowsF = [];
    if ($kind === 'student') {
        $map = ['admission_no' => ['Adm. No.', $r['admission_no']], 'class' => ['Class', $r['class_name'] . ' - ' . $r['section']], 'roll' => ['Roll No.', $r['roll_no']], 'dob' => ['D.O.B.', $d($r['dob'])],
            'blood_group' => ['Blood', $r['blood_group']], 'father_name' => ['Father', $r['father_name']], 'mother_name' => ['Mother', $r['mother_name']], 'phone' => ['Phone', $r['father_phone'] ?: $r['mother_phone']],
            'address' => ['Address', trim(($r['address'] ?? '') . ($r['pincode'] ? ' - ' . $r['pincode'] : ''))], 'house' => ['House', $r['house']]];
        $sub = in_array('class', $fields, true) ? 'Class ' . $r['class_name'] . ' - ' . $r['section'] : '';
        $code = $r['admission_no'];
    } else {
        $map = ['employee_code' => ['Emp. Code', $r['employee_code']], 'designation' => ['Designation', $r['designation']], 'department' => ['Dept.', $r['department']], 'phone' => ['Phone', $r['phone']],
            'blood_group' => ['Blood', $r['blood_group']], 'dob' => ['D.O.B.', $d($r['dob'])], 'doj' => ['Joined', $d($r['doj'])], 'address' => ['Address', $r['address']]];
        $sub = $r['designation'] ?: '';
        $code = $r['employee_code'] ?: 'EMP' . $r['id'];
    }
    foreach ($fields as $f) {
        if (isset($map[$f]) && (string) $map[$f][1] !== '' && ! ($f === 'class' && $kind === 'student') && ! ($f === 'designation' && $kind === 'staff')) {
            $rowsF[] = $map[$f];
        }
    }
    $photo = $r['photo_url'] ? '<img src="' . esc(base_url($r['photo_url']), 'attr') . '" alt="">' : '<span>' . esc($initials($r['name'])) . '</span>';
    $route = '';
    if ($kind === 'student' && $g === 'transport' && $s['show_route']) {
        $bus  = $r['pickup_bus'] ?: $r['drop_bus'];
        $reg  = $r['pickup_reg'] ?: $r['drop_reg'];
        $bits = array_filter([$bus ? 'Bus ' . $bus . ($reg ? ' (' . $reg . ')' : '') : ($r['pickup_trip'] ?: ''), $r['stop'] ? 'Stop: ' . $r['stop'] : '', $r['pickup_time'] ? 'Pick ' . $t($r['pickup_time']) : '', $r['drop_time'] ? 'Drop ' . $t($r['drop_time']) : '']);
        $route = '<div class="rt"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 16V6a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v10M4 16h16M4 16v3h3v-3m10 0v3h3v-3M4 11h16M8 19v0m8 0v0"/></svg><span>' . esc(implode(' · ', $bits) ?: 'Uses school transport') . '</span></div>';
    }
    $fl = implode('', array_map(static fn ($x) => '<div' . ($x[0] === 'Address' ? ' class="ad"' : '') . '><dt>' . esc($x[0]) . '</dt><dd>' . esc($x[1]) . '</dd></div>', $rowsF));

    return '<div class="card f ' . ($land ? 'land' : 'port') . ($route ? ' tr' : '') . '" style="--c:' . esc($color, 'attr') . '">'
        . '<header class="hd">' . ($logo ? '<img class="lg" src="' . esc($logo, 'attr') . '" alt="">' : '<span class="lg lgt">' . esc($school['code']) . '</span>') . '<div class="sn"><b>' . esc($school['name']) . '</b><small>' . esc(trim(($school['city'] ?? '') . ($school['phone'] ? ' · ' . $school['phone'] : ''), ' ·')) . '</small></div></header>'
        . '<div class="rib">' . esc($label) . '</div>'
        . '<div class="bd"><div class="ph ' . esc($s['photo_shape'], 'attr') . '">' . $photo . '</div><div class="info"><div class="nm">' . esc($r['name']) . '</div>' . ($sub ? '<div class="sb">' . esc($sub) . '</div>' : '') . '<dl class="fl">' . $fl . '</dl></div></div>'
        . $route
        . '<footer class="ft">' . ($s['barcode'] ? IdCards::barcode((string) $code) : '') . '<small>' . esc($valid) . '</small></footer></div>';
};

$back = static function (array $r, string $g) use ($s, $kind, $valid, $school, $land, $logo): string {
    $color = $g === 'transport' ? $s['transport_color'] : $s['color'];
    $emerg = $s['emergency'];
    if ($kind === 'student' && $g === 'transport' && ($r['pickup_bus'] || $r['drop_bus'])) {
        $note = 'Show this card to the bus staff every day.';
    }

    return '<div class="card b ' . ($land ? 'land' : 'port') . '" style="--c:' . esc($color, 'attr') . '">'
        . '<header class="bh">' . ($logo ? '<img src="' . esc($logo, 'attr') . '" alt="">' : '') . '<b>' . esc($school['name']) . '</b></header>'
        . '<div class="bb"><p class="bt">' . nl2br(esc($s['back_text'])) . '</p>'
        . (! empty($note) ? '<p class="bt">' . esc($note) . '</p>' : '')
        . ($school['address'] ? '<p class="ad">' . esc($school['address'] . ($school['city'] ? ', ' . $school['city'] : '')) . '</p>' : '')
        . ($emerg ? '<div class="em"><small>In emergency call</small><b>' . esc($emerg) . '</b></div>' : '')
        . '<div class="sg">' . ($s['signature_url'] ? '<img src="' . esc(base_url($s['signature_url']), 'attr') . '" alt="Signature">' : '<i></i>') . '<small>' . esc($s['sign_label']) . '</small></div></div>'
        . '<footer class="bf">' . esc($valid) . '</footer></div>';
};

// A4 sheets: portrait cards 3 × 3, landscape 2 × 5; "side": each person's front + back together
$perRow  = $layout === 'side' ? ($land ? 1 : 2) : ($land ? 2 : 3);
$perPage = $layout === 'side' ? ($land ? 5 : 4) : ($land ? 10 : 9);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $kind === 'staff' ? 'Staff' : 'Student' ?> ID cards · <?= esc($school['name']) ?></title>
<meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
<style>
*{box-sizing:border-box}
body{margin:0;background:#e9e6e1;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1b1b1b;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.bar{position:sticky;top:0;z-index:5;background:#1f1f24;color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;font-size:14px}
.bar b{font-size:15px}.bar .sp{flex:1}
.bar select,.bar label{font:inherit;font-size:13px}.bar select{border-radius:8px;padding:6px 8px;border:0}
.bar button,.bar a{border:0;border-radius:10px;padding:8px 14px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}
.bar .pr{background:#FFD166;color:#1b1b1b}.bar .cl{background:transparent;color:#fff;border:1.5px solid rgba(255,255,255,.35)}
.gh{max-width:210mm;margin:16px auto 6px;font-weight:800;font-size:15px;color:#333;display:flex;justify-content:space-between}
.sheet{width:210mm;min-height:297mm;margin:0 auto 14px;background:#fff;padding:8mm;display:grid;justify-content:center;align-content:start;box-shadow:0 2px 12px rgba(0,0,0,.12)}
.sheet.wide{width:297mm;min-height:210mm}
.sheet.port{grid-template-columns:repeat(<?= $perRow * ($layout === 'side' ? 2 : 1) ?>,54mm);gap:4mm}
.sheet.land{grid-template-columns:repeat(<?= $perRow * ($layout === 'side' ? 2 : 1) ?>,85.6mm);gap:2mm 4mm}
.sheet.side.port{gap:4mm 3mm}.sheet.side .pair-gap{grid-column:span 1}
.cut .card{outline:.2mm dashed #bbb;outline-offset:.8mm}
.empty-slot{visibility:hidden}
/* ---------- card */
.card{position:relative;overflow:hidden;background:#fff;border-radius:3mm;font-size:6.6pt;line-height:1.25;display:flex;flex-direction:column;break-inside:avoid;border:.25mm solid #d8d8d8}
.card.port{width:54mm;height:85.6mm}.card.land{width:85.6mm;height:54mm}
.hd{background:var(--c);color:#fff;display:flex;gap:2mm;align-items:center;padding:2mm 2.5mm 4mm;position:relative}
.hd::after{content:"";position:absolute;left:0;right:0;bottom:-.1mm;height:3mm;background:#fff;border-radius:3mm 3mm 0 0}
.lg{width:9mm;height:9mm;border-radius:50%;background:#fff;object-fit:contain;padding:.6mm;flex:0 0 auto}
.lgt{display:grid;place-items:center;color:var(--c);font-weight:900;font-size:6pt}
.sn{min-width:0}.sn b{display:block;font-size:7.6pt;line-height:1.15;text-transform:uppercase;letter-spacing:.02em}.sn small{display:block;font-size:5.6pt;opacity:.9}
.rib{align-self:center;margin-top:-1.2mm;background:var(--c);color:#fff;font-weight:900;font-size:6pt;letter-spacing:.12em;padding:.6mm 3mm;border-radius:99px;position:relative;z-index:1}
.bd{display:flex;flex-direction:column;align-items:center;padding:1.2mm 2.6mm .6mm;flex:1;min-height:0;overflow:hidden}
.port .ph{width:18mm;height:21.5mm}.land .ph{width:17mm;height:21mm}
.ph{border:.6mm solid var(--c);background:#f3efe8;overflow:hidden;display:grid;place-items:center;flex:0 0 auto}
.ph.rounded{border-radius:2.5mm}.ph.circle{border-radius:50%;width:19mm!important;height:19mm!important}.ph.square{border-radius:.5mm}
.ph img{width:100%;height:100%;object-fit:cover}.ph span{font-size:13pt;font-weight:900;color:var(--c)}
.info{width:100%;min-width:0;text-align:center}
.nm{font-size:8.4pt;font-weight:900;margin-top:1mm;line-height:1.1;text-transform:uppercase;color:#111}
.sb{font-size:6.8pt;font-weight:800;color:var(--c);margin-top:.4mm}
.fl{margin:.9mm 0 0;display:grid;gap:.1mm;text-align:left;width:100%}
.fl div{display:grid;grid-template-columns:13mm minmax(0,1fr);gap:1mm}
.fl dt{color:#666;font-weight:600}.fl dd{margin:0;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.fl div.ad dd{white-space:normal;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.land .bd{flex-direction:row;align-items:flex-start;gap:2.6mm;padding-top:1mm}.land .info{text-align:left}.land .nm{margin-top:0}.land .rib{position:absolute;right:2.5mm;top:2.6mm;margin:0;background:#fff;color:var(--c)}
.port.tr .ph{width:16mm;height:19mm}.port.tr .nm{margin-top:.8mm}.port.tr .fl div.ad{display:none}.port.tr .fl{line-height:1.15}
.rt{margin:.4mm 2mm 0;background:color-mix(in srgb,var(--c) 12%,#fff);border:.25mm solid var(--c);color:#111;border-radius:1.6mm;padding:.8mm 1.4mm;display:flex;gap:1mm;align-items:center;font-size:6pt;font-weight:700}
.rt svg{width:3.6mm;height:3.6mm;fill:none;stroke:var(--c);stroke-width:2;flex:0 0 auto}
.ft{padding:1mm 2.5mm 1.4mm;text-align:center}.ft .bc{display:block;width:100%;height:6.2mm}.ft small{display:block;font-size:5.4pt;color:#555;margin-top:.4mm}
.land .ft{display:flex;gap:2mm;align-items:center;padding-top:.6mm}.land .ft .bc{width:40mm;height:5mm}
/* back */
.bh{background:var(--c);color:#fff;display:flex;gap:1.6mm;align-items:center;justify-content:center;padding:2mm;font-size:6.8pt;text-transform:uppercase}
.bh img{width:6mm;height:6mm;border-radius:50%;background:#fff;object-fit:contain;padding:.4mm}
.bb{flex:1;padding:2.4mm 3mm;display:flex;flex-direction:column;gap:1.6mm;text-align:center}
.bt{margin:0;font-size:6.2pt;color:#333}.ad{margin:0;font-size:6pt;color:#555}
.em{border:.3mm solid var(--c);border-radius:1.6mm;padding:1mm}.em small{display:block;font-size:5.6pt;color:#555}.em b{font-size:8.6pt;color:var(--c)}
.sg{margin-top:auto;display:flex;flex-direction:column;align-items:center}.sg img{height:8mm;max-width:30mm;object-fit:contain}.sg i{display:block;height:8mm}
.sg small{border-top:.25mm solid #333;padding-top:.4mm;min-width:22mm;font-weight:700}
.bf{background:var(--c);color:#fff;text-align:center;font-size:5.8pt;padding:1mm;font-weight:700}
/* card printer: one card per page, front then back */
.deck{display:grid;grid-template-columns:repeat(auto-fill,minmax(<?= $land ? '88mm' : '58mm' ?>,1fr));gap:22px 18px;padding:20px;max-width:1400px;margin:0 auto;justify-items:center}
.flip{perspective:1200px;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:6px}
.flip .in{position:relative;transition:transform .7s ease;transform-style:preserve-3d}
.flip.on .in{transform:rotateY(180deg)}
.flip .face{-webkit-backface-visibility:hidden;backface-visibility:hidden}
.flip .face.b{position:absolute;inset:0;transform:rotateY(180deg)}
.flip .card{box-shadow:0 6px 22px rgba(20,20,60,.15)}
.flip>.hint{font-size:11px;color:#777}
.deck-gh{max-width:1400px;margin:16px auto 0;padding:0 20px;font-weight:800;font-size:15px;color:#333}
@media print{
<?php if ($layout === 'card'): ?>
  @page{size:<?= $land ? '85.6mm 54mm' : '54mm 85.6mm' ?>;margin:0}
  html,body{width:<?= $land ? '85.6mm' : '54mm' ?>}
  .deck{display:block;padding:0;margin:0;max-width:none}.deck-gh,.flip>.hint{display:none!important}
  .flip{display:block;perspective:none}.flip .in{transform:none!important;transform-style:flat}
  .flip .face,.flip .face.b{position:static;transform:none!important;-webkit-backface-visibility:visible;backface-visibility:visible;break-after:page;page-break-after:always;break-inside:avoid}
  .flip:last-child .face:last-child{break-after:auto;page-break-after:auto}
  .card{border:0!important;border-radius:0!important;box-shadow:none!important;outline:0!important}
<?php else: ?>
  @page{size:<?= $layout === 'side' && ! $land ? 'A4 landscape' : 'A4' ?>;margin:0}
<?php endif ?>
  body{background:#fff}.bar,.gh,#debug-icon,#toolbarContainer{display:none!important}
  .sheet{box-shadow:none;margin:0;min-height:0;page-break-after:always;break-after:page}
  .sheet:last-child{page-break-after:auto}
}
</style>
</head>
<body>
<?php if (! $sample): ?>
<div class="bar">
  <b><?= count($rows) ?> <?= $kind === 'staff' ? 'staff' : 'student' ?> ID card<?= count($rows) === 1 ? '' : 's' ?></b>
  <?php if ($kind === 'student'): ?><span><?= count($groups['transport'] ?? []) ?> transport · <?= count($groups['regular'] ?? []) ?> without transport</span><?php endif ?>
  <span class="sp"></span>
  <label>Print on <select id="lay"><option value="card"<?= $layout === 'card' ? ' selected' : '' ?>>ID card printer (one card per page)</option><option value="duplex"<?= $layout === 'duplex' ? ' selected' : '' ?>>A4 – fronts, then backs</option><option value="side"<?= $layout === 'side' ? ' selected' : '' ?>>A4 – front &amp; back side by side</option></select></label>
  <?php if ($layout === 'card'): ?><?php if ($s['back']): ?><button type="button" class="cl" id="flipall">⟲ Flip all</button><?php endif ?><?php else: ?><label><input type="checkbox" id="cut"<?= $cut ? ' checked' : '' ?>> Cut lines</label><?php endif ?>
  <button type="button" class="pr" id="go">🖨 Print</button>
  <a class="cl" href="javascript:window.close()">Close</a>
</div>
<?php if (! $rows): ?><p style="text-align:center;margin:40px">Nothing to print.</p><?php endif ?>
<?php endif ?>
<?php
foreach ($groups as $g => $list) {
    if ($sample) {
        // design preview: front and back of each sample side by side
        echo '<div style="display:flex;gap:18px;flex-wrap:wrap;justify-content:center;padding:14px">';
        foreach ($list as $r) {
            echo '<div style="display:flex;gap:10px;flex-direction:column;align-items:center"><div style="display:flex;gap:10px">' . $front($r, $g) . ($s['back'] ? $back($r, $g) : '') . '</div><small style="color:#666">' . esc($gname[$g]) . '</small></div>';
        }
        echo '</div>';
        continue;
    }
    if ($layout === 'card') {
        if (count($groups) > 1) {
            echo '<div class="deck-gh">' . esc($gname[$g]) . ' · ' . count($list) . '</div>';
        }
        echo '<div class="deck">';
        foreach ($list as $r) {
            echo $s['back']
                ? '<div class="flip"><div class="in"><div class="face">' . $front($r, $g) . '</div><div class="face b">' . $back($r, $g) . '</div></div><small class="hint">Click to flip</small></div>'
                : '<div class="flip"><div class="in"><div class="face">' . $front($r, $g) . '</div></div></div>';
        }
        echo '</div>';
        continue;
    }
    if (count($groups) > 1) {
        echo '<div class="gh"><span>' . esc($gname[$g]) . '</span><span>' . count($list) . ' cards</span></div>';
    }
    foreach (array_chunk($list, $perPage) as $page) {
        $cls = 'sheet ' . ($land ? 'land' : 'port') . ($cut ? ' cut' : '') . ($layout === 'side' ? ' side' . (! $land ? ' wide' : '') : '');
        if ($layout === 'side') {
            echo '<section class="' . $cls . '">';
            foreach ($page as $r) {
                echo $front($r, $g) . ($s['back'] ? $back($r, $g) : '<div class="card empty-slot ' . ($land ? 'land' : 'port') . '"></div>');
            }
            echo '</section>';
            continue;
        }
        echo '<section class="' . $cls . '">';
        foreach ($page as $r) {
            echo $front($r, $g);
        }
        echo '</section>';
        if ($s['back']) {
            // backs mirrored row by row, so they line up when the sheet is turned over (long edge)
            echo '<section class="' . $cls . '">';
            foreach (array_chunk($page, $perRow) as $row) {
                $row = array_pad($row, $perRow, null);
                foreach (array_reverse($row) as $r) {
                    echo $r ? $back($r, $g) : '<div class="card empty-slot ' . ($land ? 'land' : 'port') . '"></div>';
                }
            }
            echo '</section>';
        }
    }
}
?>
<?php if (! $sample): ?>
<script>
(function () {
  var ids = <?= $J(array_map(static fn ($r) => (int) $r['id'], $rows)) ?>, LOG = <?= $J($base . '/idcards/' . ($kind === 'staff' ? 'staff' : 'students') . '/printed') ?>;
  var cut = document.getElementById('cut'), fa = document.getElementById('flipall');
  function reload() { var u = new URL(location.href); u.searchParams.set('layout', document.getElementById('lay').value); if (cut) u.searchParams.set('cut', cut.checked ? '1' : '0'); location.href = u.toString(); }
  document.getElementById('lay').onchange = reload; if (cut) cut.onchange = reload;
  document.querySelectorAll('.flip').forEach(function (f) { if (f.querySelector('.face.b')) f.onclick = function () { f.classList.toggle('on'); }; });
  if (fa) fa.onclick = function () { document.querySelectorAll('.flip').forEach(function (f) { f.classList.toggle('on'); }); };
  var logged = false;
  document.getElementById('go').onclick = function () {
    if (!logged && ids.length) {
      logged = true;
      var fd = new FormData(), n = document.querySelector('meta[name=csrf-name]').content, h = document.querySelector('meta[name=csrf-hash]').content;
      ids.forEach(function (i) { fd.append('ids[]', i); }); fd.append(n, h);
      fetch(LOG, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(function () {});
    }
    window.print();
  };
})();
</script>
<?php endif ?>
</body>
</html>
