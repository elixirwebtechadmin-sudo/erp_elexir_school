<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$dates = [];
foreach ($sched as $cid => $ps) {
    foreach ($ps as $p) {
        $dates[$p['date']][$cid][] = $p;
    }
}
ksort($dates);
$cls = $exam['classes'] ?? [];
$fmt = static fn ($t) => $t ? date('g:i A', strtotime('2000-01-01 ' . $t)) : '';
?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.et{overflow-x:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface)}
.et table{border-collapse:collapse;width:100%;font-size:13px}
.et th,.et td{padding:8px 10px;border:1px solid var(--line);text-align:center;vertical-align:top}
.et th{background:var(--surface-2);font-size:12px}
.et td:first-child{text-align:left;white-space:nowrap;font-weight:800;background:var(--surface-2)}
.et td b{display:block}.et td small{display:block;color:var(--muted);font-size:11.5px}
.et-h{display:none}
@media print{.sidebar,.topbar,.page-head,.hr-bar,.ewt-footer,footer,#ewtToasts{display:none!important}.content{padding:0!important;margin:0!important}.et{border:0}.et-h{display:block;text-align:center;margin-bottom:8px}.app{display:block!important}}
</style>
<section class="page-head">
  <div><h1>Exam timetable</h1><p>All papers of the exam by date and class.</p></div>
  <?php if ($exam): ?><div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/exams/schedule?exam=' . $exam['id'], 'attr') ?>">Change dates</a><button type="button" class="btn btn-brand" onclick="window.print()">🖨 Print</button></div><?php endif ?>
</section>
<div class="hr-bar"><select id="fExam" aria-label="Exam" onchange="location.href='<?= esc($base . '/exams/timetable?exam=', 'js') ?>'+this.value"><option value="">— Choose exam —</option><?php foreach ($exams as $x): ?><option value="<?= $x['id'] ?>"<?= $exam && $exam['id'] === $x['id'] ? ' selected' : '' ?>><?= esc($x['name']) ?></option><?php endforeach ?></select></div>
<?php if (! $exam): ?><div class="iv-empty">Choose the exam.</div>
<?php elseif (! $dates): ?><div class="iv-empty">No papers set yet. <a href="<?= esc($base . '/exams/schedule?exam=' . $exam['id'], 'attr') ?>">Assign subject &amp; date</a>.</div>
<?php else: ?>
<div class="et-h"><b style="font-size:17px"><?= esc($school['name']) ?></b><br><?= esc($exam['name']) ?> · Timetable</div>
<div class="et"><table>
  <thead><tr><th>Date</th><?php foreach ($cls as $c): ?><th>Class <?= esc($c['name']) ?></th><?php endforeach ?></tr></thead>
  <tbody><?php foreach ($dates as $d => $byClass): ?><tr><td><?= date('d M Y', strtotime($d)) ?><small><?= date('l', strtotime($d)) ?></small></td>
    <?php foreach ($cls as $c): ?><td><?php foreach ($byClass[$c['id']] ?? [] as $p): ?><b><?= esc($p['subject']) ?></b><small><?= $p['start'] ? esc($fmt($p['start']) . ($p['end'] ? ' – ' . $fmt($p['end']) : '')) : '' ?><?= $p['room'] ? ' · ' . esc($p['room']) : '' ?><?= $p['note'] ? ' · ' . esc($p['note']) : '' ?></small><?php endforeach ?><?= empty($byClass[$c['id']]) ? '<small>—</small>' : '' ?></td><?php endforeach ?>
  </tr><?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<?= $this->endSection() ?>
