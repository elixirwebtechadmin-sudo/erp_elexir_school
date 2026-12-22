<?php
/**
 * Report cards, one A4 page per student.
 * @var array $school @var array $session @var array $d (ReportCards::cards) @var array $type @var string $title @var array $termNames @var ?string $sign @var bool $gradesOnly @var bool $parent
 */
$col  = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';
$S    = $d['settings'] ?? [];
$cols = $d['cols'] ?? [];
$fin  = $type[0] === 'final';
$mon  = $type[0] === 'monthly';
$n    = static fn ($v) => $v === null ? '–' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
$ini  = static fn ($x) => implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($x)), 0, 2)));
// one max per exam column if every subject shares it
$hdrMax = [];
foreach ($cols as $k => $xs) {
    foreach ($xs as $x) {
        $m = [];
        foreach ($d['cards'][0]['rows'] ?? [] as $r) {
            $c = $r['groups'][$k]['cells'][$x['id']] ?? null;
            $c && $m[(string) $c['max']] = 1;
        }
        $hdrMax[$x['id']] = count($m) === 1 ? (float) array_key_first($m) : null;
    }
}
$weighted = [];
foreach ($cols as $k => $xs) {
    $weighted[$k] = $xs && count(array_filter($xs, static fn ($x) => $x['weight'] > 0)) === count($xs);
}
// annual card: show each exam only when it stays readable
$showExams = ! $gradesOnly && (! $fin || array_sum(array_map('count', $cols)) <= 8);
$cell = static function (array $c, bool $w, array $x, ?float $hm) use ($n) {
    if ($c['st'] === null) {
        return '<span class="na">–</span>';
    }
    if ($c['st'] !== 'P') {
        return '<span class="st">' . $c['st'] . '</span>';
    }
    if ($w) {
        return $n($c['max'] > 0 ? round($c['m'] / $c['max'] * $x['weight'], 1) : 0);
    }

    return $n($c['m']) . ($hm === null ? '<small>/' . $n($c['max']) . '</small>' : '');
};
$coTerms = $mon ? [] : ($fin ? array_keys($cols) : [(int) $type[1]]);
$grName  = static fn ($k) => $k === 'm' ? 'Monthly tests' : ($termNames[$k] ?? 'Term ' . $k);
$scale   = (new \App\Libraries\ReportCards(db_connect(), (int) $school['id'], (int) ($session['id'] ?? 0)))->scale();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Report cards · <?= esc($title) ?> · <?= esc($d['section']['label'] ?? '') ?> · <?= esc($school['name']) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#e9e6e1;font-family:"Segoe UI",Roboto,Arial,sans-serif;color:#1b1b1b;font-size:11px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.bar{position:sticky;top:0;background:#1f1f24;color:#fff;padding:10px 16px;display:flex;gap:12px;align-items:center;z-index:2;flex-wrap:wrap}.bar b{flex:1}
.bar button{border:0;border-radius:10px;padding:8px 14px;font:inherit;font-weight:700;cursor:pointer;background:#FFD166}
.page{width:210mm;min-height:297mm;margin:12px auto;background:#fff;padding:8mm 10mm;box-shadow:0 2px 12px rgba(0,0,0,.12)}
.card{border:2px solid <?= $col ?>;border-radius:3mm;padding:5mm;min-height:279mm;display:flex;flex-direction:column;gap:3mm}
.hd{display:flex;gap:4mm;align-items:center;border-bottom:2px solid <?= $col ?>;padding-bottom:2.5mm}
.hd img,.hd .lg{height:17mm;width:17mm;object-fit:contain}.hd .lg{border-radius:50%;background:<?= $col ?>;color:#fff;display:grid;place-items:center;font-weight:900;font-size:14px}
.hd .t{flex:1;text-align:center}.hd .t b{display:block;font-size:19px;text-transform:uppercase;letter-spacing:.03em;color:<?= $col ?>}.hd .t small{display:block;color:#555;font-size:10px;margin-top:.5mm}
.ttl{text-align:center}.ttl b{display:inline-block;background:<?= $col ?>;color:#fff;padding:1.2mm 7mm;border-radius:99px;font-size:13px;letter-spacing:.14em}.ttl span{display:block;font-weight:700;margin-top:1.2mm;font-size:12px}
.top{display:grid;grid-template-columns:1fr 26mm;gap:4mm}
.kv{display:grid;grid-template-columns:27mm 1fr 25mm 1fr;gap:1mm 3mm;align-content:start}.kv dt{color:#555}.kv dd{margin:0;font-weight:700}
.ph{width:26mm;height:31mm;border:1px solid #999;border-radius:1.5mm;overflow:hidden;display:grid;place-items:center;background:#f6f3ee;color:#888;font-size:18px;font-weight:900}.ph img{width:100%;height:100%;object-fit:cover}
h3{margin:0;font-size:11.5px;text-transform:uppercase;letter-spacing:.08em;color:<?= $col ?>}
table{width:100%;border-collapse:collapse}th,td{border:1px solid #b5b0a8;padding:1.1mm 1.3mm;text-align:center;font-size:10.5px}th{background:#f4f1ec;font-size:9.8px;line-height:1.25}
td.sb,th.sb{text-align:left}td small{color:#777;font-size:8.5px}.st{font-weight:700;color:#B45309}.na{color:#aaa}
tr.tot td{font-weight:800;background:#faf8f4}td.g{font-weight:800}td.fl{color:#B91C1C;font-weight:800}
.row2{display:grid;grid-template-columns:1.2fr 1fr;gap:4mm;align-items:start}
.facts{display:grid;grid-template-columns:repeat(4,1fr);gap:2mm}.facts div{border:1px solid #ddd6cc;border-radius:1.5mm;padding:1.5mm 2mm}.facts span{display:block;color:#666;font-size:9px;text-transform:uppercase;letter-spacing:.05em}.facts b{font-size:12.5px}
.rm{border:1px solid #ddd6cc;border-radius:1.5mm;padding:2mm 2.5mm;min-height:13mm}.rm span{display:block;color:#666;font-size:9px;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.8mm}
.res{font-size:12.5px;font-weight:800;text-align:center;padding:1.8mm;border-radius:1.5mm;background:#ECFDF5;color:#065F46}.res.f{background:#FEF2F2;color:#991B1B}
.scale{font-size:8.8px;color:#555;display:flex;flex-wrap:wrap;gap:1mm 3mm}.scale b{color:#222}
.ft{display:flex;justify-content:space-between;align-items:flex-end;margin-top:auto;gap:6mm;padding-top:8mm}.ft .s{display:flex;flex-direction:column;align-items:center;min-width:40mm}.ft .s span{border-top:1px solid #555;padding-top:.8mm;width:100%;text-align:center;font-size:10px}.ft img{height:10mm;max-width:38mm;object-fit:contain}
.dt{font-size:9.5px;color:#666}
@media print{body{background:#fff}.bar{display:none}.page{margin:0;box-shadow:none;page-break-after:always;padding:6mm 8mm}.page:last-child{page-break-after:auto}@page{size:A4;margin:0}}
</style>
</head>
<body>
<div class="bar"><b><?= count($d['cards'] ?? []) ?> report card<?= count($d['cards'] ?? []) === 1 ? '' : 's' ?> · <?= esc($title) ?> · <?= esc($d['section']['label'] ?? '') ?></b><button type="button" onclick="window.print()">🖨 Print</button></div>
<?php if (empty($d['cards'])): ?><p style="text-align:center;margin:40px">No report card to print.</p><?php endif ?>
<?php foreach ($d['cards'] ?? [] as $c): $st = $c['student']; ?>
<section class="page"><article class="card">
  <div class="hd">
    <?php if (! empty($school['logo_url'])): ?><img src="<?= base_url($school['logo_url']) ?>" alt=""><?php else: ?><span class="lg"><?= esc($school['code'] ?? '') ?></span><?php endif ?>
    <div class="t"><b><?= esc($school['name']) ?></b><small><?= esc(trim(($school['address'] ?? '') . ', ' . ($school['city'] ?? ''), ', ')) ?><?= ! empty($school['affiliation_no']) ? ' · Affiliation No. ' . esc($school['affiliation_no']) : '' ?><?= ! empty($school['phone']) ? ' · ' . esc($school['phone']) : '' ?></small></div>
    <span style="width:17mm"></span>
  </div>
  <div class="ttl"><b><?= esc($S['title'] ?? 'REPORT CARD') ?></b><span><?= esc($title) ?> · Session <?= esc($session['label'] ?? '') ?></span></div>
  <div class="top">
    <dl class="kv">
      <dt>Student name</dt><dd style="grid-column:span 3;font-size:13px"><?= esc(mb_strtoupper($st['name'])) ?></dd>
      <dt>Class &amp; section</dt><dd><?= esc($d['section']['class_name'] . ' – ' . $d['section']['name']) ?></dd><dt>Roll no.</dt><dd><?= esc($st['roll_no'] ?: '—') ?></dd>
      <dt>Admission no.</dt><dd><?= esc($st['admission_no'] ?: '—') ?></dd><dt>Date of birth</dt><dd><?= $st['dob'] ? date('d-m-Y', strtotime($st['dob'])) : '—' ?></dd>
      <dt>Father’s name</dt><dd><?= esc($st['father_name'] ?: '—') ?></dd><dt>Mother’s name</dt><dd><?= esc($st['mother_name'] ?: '—') ?></dd>
    </dl>
    <div class="ph"><?php if ($st['photo_url']): ?><img src="<?= base_url($st['photo_url']) ?>" alt=""><?php else: ?><?= esc($ini($st['name'])) ?><?php endif ?></div>
  </div>

  <h3>Scholastic areas</h3>
  <table>
    <thead>
      <?php if ($fin || $showExams): ?>
      <tr><th class="sb" rowspan="2">Subject</th>
        <?php foreach ($cols as $k => $xs): $span = ($showExams ? count($xs) : 0) + ($gradesOnly ? 1 : ($fin ? 2 : 3)); ?><th colspan="<?= $span ?>"><?= esc($grName($k)) ?><?= $fin && isset($S['weights'][(string) $k]) ? ' (' . $n($S['weights'][(string) $k]) . '%)' : '' ?></th><?php endforeach ?>
        <?php if ($fin): ?><th colspan="<?= $gradesOnly ? 1 : 2 ?>">Overall</th><?php endif ?></tr>
      <?php endif ?>
      <tr><?php if (! ($fin || $showExams)): ?><th class="sb">Subject</th><?php endif ?>
        <?php foreach ($cols as $k => $xs): ?>
          <?php if ($showExams) foreach ($xs as $x): ?><th><?= esc($x['short']) ?><?php if ($weighted[$k]): ?><br>(<?= $n($x['weight']) ?>)<?php elseif ($hdrMax[$x['id']] !== null): ?><br>(<?= $n($hdrMax[$x['id']]) ?>)<?php endif ?></th><?php endforeach ?>
          <?php if (! $gradesOnly): ?><th>Total</th><?php if (! $fin): ?><th>%</th><?php endif ?><?php endif ?><th>Grade</th>
        <?php endforeach ?>
        <?php if ($fin): ?><?php if (! $gradesOnly): ?><th>%</th><?php endif ?><th>Grade</th><?php endif ?></tr>
    </thead>
    <tbody>
      <?php foreach ($c['rows'] as $r): $bad = $r['pct'] !== null && $r['pct'] < (float) ($S['pass_pct'] ?? 33); ?>
      <tr><td class="sb"><b><?= esc($r['subject']['name']) ?></b></td>
        <?php foreach ($cols as $k => $xs): $g = $r['groups'][$k]; ?>
          <?php if ($showExams) foreach ($xs as $x): ?><td><?= $cell($g['cells'][$x['id']], $weighted[$k], $x, $hdrMax[$x['id']]) ?></td><?php endforeach ?>
          <?php if (! $gradesOnly): ?><td><b><?= $n($g['got']) ?></b><?= $g['max'] !== null ? '<small>/' . $n($g['max']) . '</small>' : '' ?></td><?php if (! $fin): ?><td><?= $n($g['pct']) ?></td><?php endif ?><?php endif ?>
          <td class="g"><?= esc($g['grade'] ?? '–') ?></td>
        <?php endforeach ?>
        <?php if ($fin): ?><?php if (! $gradesOnly): ?><td class="<?= $bad ? 'fl' : '' ?>"><b><?= $n($r['pct']) ?></b></td><?php endif ?><td class="g"><?= esc($r['grade']['grade'] ?? '–') ?></td><?php endif ?>
      </tr>
      <?php endforeach ?>
      <?php if (! $c['rows']): ?><tr><td colspan="20" style="color:#888">No subjects assigned to this class.</td></tr><?php endif ?>
      <?php if (! $gradesOnly && $c['rows']): $span = 1 + ($showExams ? array_sum(array_map('count', $cols)) : 0) + ($fin ? 2 * count($cols) : 0); ?>
      <tr class="tot"><td class="sb" colspan="<?= $fin ? $span : 1 + ($showExams ? count(reset($cols) ?: []) : 0) ?>">Grand total<?= $fin ? ' (overall %)' : '' ?></td>
        <?php if (! $fin): ?><td><?= $n($c['got']) ?><small>/<?= $n($c['max']) ?></small></td><td><?= $n($c['pct']) ?></td><td class="g"><?= esc($c['grade']['grade'] ?? '–') ?></td>
        <?php else: ?><td><?= $n($c['pct']) ?></td><td class="g"><?= esc($c['grade']['grade'] ?? '–') ?></td><?php endif ?></tr>
      <?php endif ?>
    </tbody>
  </table>
  <?php if ($S['show_points'] ?? 0): ?><div class="dt">Grade point: <b><?= esc((string) ($c['grade']['point'] ?? '–')) ?></b></div><?php endif ?>

  <?php $hasCo = $d['csubs'] && $coTerms; ?>
  <div class="row2"<?= $hasCo ? '' : ' style="grid-template-columns:1fr"' ?>>
    <?php if ($hasCo): ?><div>
      <?php if ($hasCo): ?>
      <h3 style="margin-bottom:1.5mm">Co-scholastic areas</h3>
      <table><thead><tr><th class="sb">Area</th><?php foreach ($coTerms as $t): ?><th><?= esc($termNames[$t] ?? 'Term ' . $t) ?></th><?php endforeach ?></tr></thead><tbody>
        <?php foreach ($d['csubs'] as $cs): ?><tr><td class="sb"><?= esc($cs['name']) ?></td><?php foreach ($coTerms as $t): ?><td class="g"><?= esc($c['co'][$t][$cs['id']] ?? '–') ?></td><?php endforeach ?></tr><?php endforeach ?>
      </tbody></table>
      <?php endif ?>
    </div><?php endif ?>
    <div style="display:flex;flex-direction:column;gap:2mm">
      <div class="facts" style="grid-template-columns:repeat(<?= $hasCo ? 2 : 4 ?>,1fr)">
        <?php if ($c['att'] && $c['att'][1] > 0): ?><div><span>Attendance</span><b><?= (int) $c['att'][0] ?> / <?= (int) $c['att'][1] ?></b><?= $c['att'][1] ? ' <small>(' . round($c['att'][0] * 100 / $c['att'][1]) . '%)</small>' : '' ?></div><?php endif ?>
        <?php if (($S['show_rank'] ?? 0) && ! $gradesOnly && ! empty($c['rank'])): ?><div><span>Rank in class</span><b><?= (int) $c['rank'] ?></b></div><?php endif ?>
        <?php if (! empty($c['health']['height'])): ?><div><span>Height</span><b><?= esc($c['health']['height']) ?></b> cm</div><?php endif ?>
        <?php if (! empty($c['health']['weight'])): ?><div><span>Weight</span><b><?= esc($c['health']['weight']) ?></b> kg</div><?php endif ?>
        <?php if (! $gradesOnly && $c['pct'] !== null): ?><div><span>Percentage</span><b><?= $n($c['pct']) ?>%</b></div><?php endif ?>
        <div><span>Overall grade</span><b><?= esc($c['grade']['grade'] ?? '–') ?></b><?= ! empty($c['grade']['remark']) ? ' <small>' . esc($c['grade']['remark']) . '</small>' : '' ?></div>
      </div>
    </div>
  </div>

  <?php if (! $mon): ?><div class="rm"><span>Class teacher’s remark</span><?= esc($c['remark']['remark'] ?? '') ?></div><?php endif ?>
  <?php if ($c['result']): ?><div class="res<?= $c['fail'] ? ' f' : '' ?>">Result: <?= esc($c['result']) ?></div><?php endif ?>

  <div class="scale"><b>Grades:</b><?php foreach ($scale as $g): ?><span><b><?= esc($g['grade']) ?></b> <?= $n($g['min_pct']) ?>%+</span><?php endforeach ?>
    <?php if ($d['csubs'] && $coTerms): ?><span>· Co-scholastic:</span><?php foreach ($d['co_scale'] as $g): ?><span><b><?= esc($g['grade']) ?></b> <?= esc($g['remark']) ?></span><?php endforeach ?><?php endif ?>
    <span>· AB absent · ML medical · EX exempt</span></div>

  <div class="ft">
    <?php $signs = array_values(array_filter((array) ($S['signs'] ?? []), static fn ($x) => trim((string) $x) !== '')) ?: ['Class Teacher', 'Principal']; $last = count($signs) - 1; ?>
    <?php foreach ($signs as $i => $sg): ?><div class="s"><?php if ($i === $last && ! empty($sign)): ?><img src="<?= base_url($sign) ?>" alt=""><?php endif ?><span><?= esc($sg) ?></span></div><?php endforeach ?>
    <div class="s"><span>Parent’s signature</span></div>
  </div>
  <div class="dt" style="text-align:right">Issued <?= date('d-m-Y') ?></div>
</article></section>
<?php endforeach ?>
</body>
</html>
