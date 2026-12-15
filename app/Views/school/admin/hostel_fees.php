<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.hf-wrap{overflow:auto;border:1px solid var(--line);border-radius:12px;max-width:100%}
.hf{border-collapse:separate;border-spacing:0;font-size:13px;min-width:100%}
.hf th,.hf td{border-bottom:1px solid var(--line);padding:8px 10px;background:var(--surface);white-space:nowrap;text-align:right}
.hf thead th{background:var(--surface-2);font-size:12px;position:sticky;top:0}
.hf th.h{position:sticky;left:0;background:var(--surface-2);text-align:left;z-index:1}
.hf td small{display:block;color:var(--muted);font-size:11px}
.hf tfoot td,.hf tfoot th{background:var(--surface-2);font-weight:700}
.steps{margin:0;padding-left:20px;display:grid;gap:6px;font-size:13.5px}
</style>
<section class="page-head">
  <div><h1>Hostel fees</h1><p>Fee heads ticked “Hostel students only” are billed to students who have a hostel bed, from the month chosen when the bed is given. This session’s amounts per class:</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/heads', 'attr') ?>">Fee heads</a><a class="btn btn-ghost" href="<?= esc($base . '/fees/structure', 'attr') ?>">Fee structure</a><a class="btn btn-ghost" href="<?= esc($base . '/fees/months', 'attr') ?>">Fee months</a></div>
</section>
<section class="card orange">
  <?php if (! $heads): ?>
    <p class="small" style="padding:10px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,transparent);margin-top:0">There are no hostel fee heads yet, so hostel students pay nothing extra.</p>
    <ol class="steps">
      <li>In <a class="linkbtn" href="<?= esc($base . '/fees/heads', 'attr') ?>">Fee heads</a>, add e.g. “Hostel Fee” and “Mess Fee”, and tick <b>Hostel students only</b>.</li>
      <li>Set the amount for each class in <a class="linkbtn" href="<?= esc($base . '/fees/structure', 'attr') ?>">Fee structure</a>.</li>
      <li>Tick the months it is billed in, in <a class="linkbtn" href="<?= esc($base . '/fees/months', 'attr') ?>">Fee months</a>, and update student bills.</li>
    </ol>
  <?php else: ?>
  <p class="small muted" style="margin-top:0"><?= $hostelers ?> student<?= $hostelers === 1 ? '' : 's' ?> marked hostel. Each cell: the amount billed each time, how many months, and the session total.</p>
  <div class="hf-wrap"><table class="hf">
    <thead><tr><th class="h">Class</th><?php foreach ($heads as $h): ?><th><?= esc($h['name']) ?></th><?php endforeach ?><th>Session total</th></tr></thead>
    <tbody>
    <?php foreach ($classes as $c): $sum = 0; ?>
      <tr><th class="h"><?= esc($c['name']) ?></th>
      <?php foreach ($heads as $h): $a = $amt[$h['id']][$c['id']] ?? 0; $n = $mon[$h['id']][$c['id']] ?? 0; $sum += $a * $n; ?>
        <td><?php if ($a > 0): ?><?= inr($a) ?><small><?= $n ? '× ' . $n . ' = ' . inr($a * $n) : 'no months ticked' ?></small><?php else: ?><span class="muted">—</span><?php endif ?></td>
      <?php endforeach ?>
        <td><b><?= $sum ? inr($sum) : '—' ?></b></td></tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <p class="small muted" style="margin:12px 0 0">Change amounts in Fee structure and months in Fee months, then “Update student bills” there. A student who joins mid-year pays from their joining month; one who leaves pays till the month chosen when they leave.</p>
  <?php endif ?>
</section>
<?= $this->endSection() ?>
