<?= $this->extend('school/family/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Timetable;
$fmt = static fn ($t) => date('g:i A', strtotime('2000-01-01 ' . $t));
?>
<style>
[hidden]{display:none!important}
.dt{display:flex;gap:6px;overflow-x:auto;padding-bottom:4px;margin-bottom:12px}.dt button{flex:0 0 auto;border:1.5px solid var(--line);background:var(--surface);border-radius:12px;padding:8px 14px;font:inherit;font-weight:700;font-size:13px;cursor:pointer;color:inherit}
.dt button.on{background:var(--school);border-color:var(--school);color:#fff}.dt button .td{display:block;font-size:10px;font-weight:600;opacity:.8}
.sl{display:grid;gap:8px}
.si{display:grid;grid-template-columns:74px minmax(0,1fr);gap:12px;align-items:center;padding:12px;border:1px solid var(--line);border-radius:14px;background:var(--surface)}
.si .tm{font-size:12px;color:var(--muted);font-weight:700;line-height:1.3}.si .tm b{display:block;color:var(--ink);font-size:13.5px}
.si .w b{display:block;font-size:15px}.si .w small{color:var(--muted);font-size:12.5px}
.si.br{background:repeating-linear-gradient(90deg,color-mix(in srgb,#E08600 7%,var(--surface)),color-mix(in srgb,#E08600 7%,var(--surface)) 8px,var(--surface) 8px,var(--surface) 12px);padding:8px 12px}
.si.br .w b{font-size:13px;color:var(--muted)}.si.ev{background:var(--surface-2);padding:8px 12px}.si.ev .w b{font-size:13px;color:var(--muted)}
.si.now{border-color:var(--school);box-shadow:0 0 0 3px color-mix(in srgb,var(--school) 18%,transparent)}
.si.free .w b{color:var(--muted);font-weight:600}
.subst{display:inline-block;margin-top:4px;font-size:11.5px;font-weight:800;padding:2px 9px;border-radius:99px;background:#FFF3E0;color:#B85C00}
.wk{overflow-x:auto}.wk table{border-collapse:collapse;width:100%;min-width:560px}.wk th,.wk td{border:1px solid var(--line);padding:6px;text-align:center;font-size:12px}.wk th{background:var(--surface-2);font-size:11px}
.wk td b{display:block;font-size:12.5px}.wk td small{color:var(--muted);font-size:10.5px}.wk td.d{font-weight:800;text-align:left;background:var(--surface-2)}
.gnote{display:block;color:var(--muted);font-size:11.5px}.groom{display:inline-block;margin-top:4px;font-size:11.5px;font-weight:800;padding:2px 9px;border-radius:99px;background:color-mix(in srgb,var(--school) 12%,transparent);color:var(--school)}
.vsw{display:flex;gap:6px;margin-bottom:12px}.vsw button{border:1.5px solid var(--line);background:var(--surface);border-radius:99px;padding:6px 14px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;color:inherit}.vsw button.on{border-color:var(--school);color:var(--school)}
</style>
<section class="page-head"><div><h1>Timetable</h1><p><?= esc($child['name']) ?><?= isset($label) ? ' · Class ' . esc($label) : '' ?><?= ! empty($ct) ? ' · Class teacher: ' . esc($teachers[$ct] ?? '') : '' ?></p></div></section>
<?php if (! $v): ?>
  <div class="card empty" style="padding:20px">The school hasn’t published the timetable yet.</div>
<?php else: ?>
<div class="vsw" role="group" aria-label="View"><button type="button" class="on" data-v="day">Day</button><button type="button" data-v="week">Whole week</button></div>
<section id="vDay">
  <div class="dt" role="tablist" id="dt"><?php foreach ($days as $d): ?><button type="button" role="tab" data-d="<?= $d ?>"><?= Timetable::SHORT[$d] ?><?= $d === $today ? '<span class="td">Today</span>' : '' ?></button><?php endforeach ?></div>
  <?php foreach ($days as $d): $date = $d === $today ? date('Y-m-d') : ($d === (int) date('N', strtotime('+1 day')) ? date('Y-m-d', strtotime('+1 day')) : null); ?>
  <div class="sl" data-day="<?= $d ?>" hidden>
    <?php foreach ($plans[$d] as $s): $p = $s['period_no'] ? (int) $s['period_no'] : null; $c = $p ? ($grid[$d][$p] ?? null) : null; $sb = $date && $p ? ($subs[$date][$p] ?? null) : null; ?>
      <?php if (! $p): ?>
        <div class="si <?= in_array($s['type'], ['Short Break', 'Lunch'], true) ? 'br' : 'ev' ?>" data-s="<?= $s['start'] ?>" data-e="<?= $s['end'] ?>"><div class="tm"><?= $fmt($s['start']) ?></div><div class="w"><b><?= esc($s['name']) ?></b></div></div>
      <?php else: ?>
        <div class="si<?= $c ? '' : ' free' ?>" data-s="<?= $s['start'] ?>" data-e="<?= $s['end'] ?>"><div class="tm"><b>Period <?= $p ?></b><?= $fmt($s['start']) ?> – <?= $fmt($s['end']) ?></div>
          <div class="w"><b><?= $c ? esc($c['name'] ?? ($c['s'] ? ($subjects[$c['s']]['name'] ?? '') : 'Activity')) : 'Free period' ?></b><?php if ($c && $c['t']): ?><small><?= esc($teachers[$c['t']] ?? '') ?></small><?php endif ?>
            <?php if ($c && ! empty($c['g'])): ?><small class="gnote"><?= esc($c['note'] ?? '') ?></small><?php if (! empty($c['room'])): ?><span class="groom"><?= esc($c['room']) ?></span><?php endif ?><?php endif ?>
            <?php if ($sb): ?><br><span class="subst"><?= $sb['sub_id'] ? esc($date === date('Y-m-d') ? 'Today' : 'Tomorrow') . ': ' . esc($sb['sub_name'] ?? '') . ' instead' : esc($date === date('Y-m-d') ? 'Today' : 'Tomorrow') . ': no teacher' . ($sb['note'] ? ' (' . esc($sb['note']) . ')' : '') ?></span><?php endif ?></div></div>
      <?php endif ?>
    <?php endforeach ?>
  </div>
  <?php endforeach ?>
</section>
<section id="vWeek" hidden class="card"><div class="wk"><table><thead><tr><th></th><?php $mp = 0; foreach ($plans as $pl) { foreach ($pl as $s) { $mp = max($mp, (int) $s['period_no']); } } for ($i = 1; $i <= $mp; $i++): ?><th>P<?= $i ?></th><?php endfor ?></tr></thead><tbody>
  <?php foreach ($days as $d): ?><tr><td class="d"><?= Timetable::SHORT[$d] ?></td><?php for ($i = 1; $i <= $mp; $i++): $c = $grid[$d][$i] ?? null; $has = in_array($i, array_map('intval', array_column(array_filter($plans[$d], static fn ($s) => $s['type'] === 'Period'), 'period_no')), true); ?>
    <td><?= ! $has ? '' : ($c ? '<b>' . esc($c['short'] ?? ($c['s'] ? ($subjects[$c['s']]['short_name'] ?: $subjects[$c['s']]['name']) : '–')) . '</b><small>' . esc(explode(' ', $teachers[$c['t']] ?? '')[0]) . '</small>' . (! empty($c['room']) ? '<small class="groom" style="display:block">' . esc(str_replace(['Go to ', ' classroom'], ['→ ', ''], $c['room'])) . '</small>' : '') : '<small>Free</small>') ?></td><?php endfor ?></tr><?php endforeach ?>
</tbody></table></div></section>
<script>
(function () {
  var tabs = document.querySelectorAll('#dt [data-d]'), lists = document.querySelectorAll('.sl[data-day]'), today = <?= json_encode($today) ?>;
  var show = function (d) { tabs.forEach(function (b) { var on = +b.dataset.d === d; b.classList.toggle('on', on); b.setAttribute('aria-selected', on); }); lists.forEach(function (l) { l.hidden = +l.dataset.day !== d; }); mark(d); };
  var mark = function (d) { if (d !== today) return; var n = new Date(), hm = ('0' + n.getHours()).slice(-2) + ':' + ('0' + n.getMinutes()).slice(-2);
    document.querySelectorAll('.sl[data-day="' + d + '"] .si').forEach(function (s) { s.classList.toggle('now', s.dataset.s <= hm && hm < s.dataset.e); }); };
  tabs.forEach(function (b) { b.onclick = function () { show(+b.dataset.d); }; });
  show(today || (tabs[0] ? +tabs[0].dataset.d : 1));
  document.querySelectorAll('[data-v]').forEach(function (b) { b.onclick = function () { document.querySelectorAll('[data-v]').forEach(function (x) { x.classList.toggle('on', x === b); }); document.getElementById('vDay').hidden = b.dataset.v !== 'day'; document.getElementById('vWeek').hidden = b.dataset.v !== 'week'; }; });
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
