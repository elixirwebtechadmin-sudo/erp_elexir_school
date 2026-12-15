<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
use App\Controllers\School\Attendance;

$st     = $cfg['statuses'];
$saved  = count(array_filter($rows, static fn ($r) => $r['status']));
$q      = static fn (array $o) => '?' . http_build_query(array_merge(['type' => $type, 'g' => $group, 'date' => $date] + ($dim ? ['dim' => $dim] : []), $o));
$groups = match ($type) {
    'class'  => array_map(static fn ($s) => ['id' => $s['id'], 'label' => $s['class_name'] . ' - ' . $s['section']], $sections),
    'bus'    => array_values(array_map(static fn ($t) => ['id' => $t['id'], 'label' => trim(($t['bus_no'] ? 'Bus ' . $t['bus_no'] . ' · ' : '') . $t['reg_no'] . ' · ' . $t['name'])], array_filter($trips, static fn ($t) => $t['direction'] === $dim))),
    'hostel' => array_map(static fn ($b) => ['id' => $b['id'], 'label' => $b['name']], $buildingList),
};
$glabel = ['class' => 'Class & section', 'bus' => 'Bus trip', 'hostel' => 'Building'][$type];
$colors = ['P' => 'var(--c-green)', 'A' => 'var(--c-red)', 'L' => 'var(--c-amber)', 'H' => 'var(--muted)'];
$prev   = date('Y-m-d', strtotime($date . ' -1 day'));
$next   = date('Y-m-d', strtotime($date . ' +1 day'));
?>
<style>
.ttabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.ttabs a{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 14px;font-size:13px;font-weight:600;color:var(--muted)}
.ttabs a.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}
.am{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:20px;align-items:start}@media(max-width:1100px){.am{grid-template-columns:minmax(0,1fr)}}
.am>*{min-width:0}
.pick{display:flex;gap:8px;flex-wrap:wrap;align-items:end;margin-bottom:14px}
.pick label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.dd{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px;max-width:100%}
.daynav{display:flex;gap:4px;align-items:center}.daynav a{min-height:40px;width:40px;display:grid;place-items:center;border:1px solid var(--line);border-radius:10px;background:var(--surface)}
.daynav a.off{opacity:.35;pointer-events:none}
.counts{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}
.counts span{font-size:12.5px;font-weight:700;padding:6px 11px;border-radius:99px;background:var(--surface-2);border:1px solid var(--line)}
.quick{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px}.quick button{min-height:34px;font-size:12.5px;padding:0 12px}
.ml{width:100%;border-collapse:collapse;font-size:13.5px}
.ml td,.ml th{padding:8px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
.ml th{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);background:var(--surface-2)}
.ml .stu b{display:block}.ml .stu small{color:var(--muted);font-size:12px}
.seg{display:inline-flex;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:var(--surface)}
.seg label{cursor:pointer}.seg input{position:absolute;opacity:0;pointer-events:none}
.seg span{display:block;min-width:38px;padding:8px 10px;text-align:center;font-weight:800;font-size:13px;color:var(--muted);border-left:1px solid var(--line)}
.seg label:first-child span{border-left:0}
.seg input:focus-visible+span{outline:2px solid var(--school);outline-offset:-2px}
<?php foreach ($colors as $k => $c): ?>.seg input[value="<?= $k ?>"]:checked+span{background:<?= $c ?>;color:<?= $k === 'L' ? '#2b1d00' : '#fff' ?>}
<?php endforeach ?>
.rem{width:100%;min-width:120px;min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:12.5px}
tr.unsaved td:first-child{box-shadow:inset 3px 0 0 var(--c-amber)}
.savebar{position:sticky;bottom:12px;z-index:5;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-top:14px;padding:12px 14px;border-radius:14px;background:var(--surface);border:1px solid var(--line);box-shadow:0 8px 30px rgba(0,0,0,.08)}
.mboard{display:grid;gap:6px;max-height:70vh;overflow:auto}
.mboard a{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px;align-items:center;border:1px solid var(--line);border-radius:12px;padding:8px 10px;background:var(--surface);color:var(--ink);font-size:13px}
.mboard a.on{border-color:var(--school);box-shadow:0 0 0 2px color-mix(in srgb,var(--school) 20%,transparent)}
.mboard small{color:var(--muted);font-size:11.5px;display:block}
.mboard .st{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;white-space:nowrap}
.mboard .st.done{background:color-mix(in srgb,var(--c-green) 15%,transparent);color:var(--c-green)}.mboard .st.part{background:color-mix(in srgb,var(--c-amber) 18%,transparent)}.mboard .st.none{background:var(--surface-2);color:var(--muted)}
#markF,#markF>div,.am .card{min-width:0;max-width:100%}
.ml{min-width:0!important}.ml .stu{word-break:break-word}
@media(max-width:640px){.ml .hm,.ml th.hm,.ml td.hm{display:none!important}.seg span{min-width:32px;padding:8px 6px}.ml td,.ml th{padding:7px 5px}}
</style>
<section class="page-head">
  <div><h1><?= $cfg['label'] ?> attendance</h1><p><?= ['class' => 'Mark each section’s attendance for the day. Everyone starts as Present; change only the absent ones and save.', 'bus' => 'Mark who boarded the bus, for each trip (pickup to school, drop home).', 'hostel' => 'Hostel roll call for each building: present, absent, or on leave (gone home / out pass).'][$type] ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/attendance/report/daily?type=' . $type . ($dim ? '&dim=' . $dim : ''), 'attr') ?>"><?= ic('report') ?>Reports</a></div>
</section>
<nav class="ttabs" aria-label="Attendance type"><?php foreach (Attendance::TYPES as $k => $c): ?><a class="<?= $k === $type ? 'on' : '' ?>" href="?type=<?= $k ?>&date=<?= $date ?>"><?= $c['label'] ?> attendance</a><?php endforeach ?></nav>
<div class="am">
<section class="card blue">
  <form method="get" class="pick" id="pickF">
    <input type="hidden" name="type" value="<?= $type ?>">
    <label>Date<span class="daynav"><a href="<?= esc($q(['date' => $prev]), 'attr') ?>" class="<?= $prev < $first ? 'off' : '' ?>" aria-label="Previous day">‹</a><input type="date" name="date" class="dd" value="<?= $date ?>" min="<?= $first ?>" max="<?= min($last, date('Y-m-d')) ?>" onchange="this.form.submit()"><a href="<?= esc($q(['date' => $next]), 'attr') ?>" class="<?= $next > min($last, date('Y-m-d')) ? 'off' : '' ?>" aria-label="Next day">›</a></span></label>
    <?php if ($dim): ?><label><?= $type === 'bus' ? 'Trip' : 'Roll call' ?><select name="dim" class="dd" onchange="this.form.g.value='';this.form.submit()"><?php foreach ($cfg['dims'] as $k => $l): ?><option value="<?= $k ?>" <?= $k === $dim ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label><?php endif ?>
    <label><?= $glabel ?><select name="g" class="dd" onchange="this.form.submit()"><?php foreach ($groups as $g): ?><option value="<?= $g['id'] ?>" <?= (int) $g['id'] === $group ? 'selected' : '' ?>><?= esc($g['label']) ?></option><?php endforeach ?><?php if (! $groups): ?><option value="">None set up</option><?php endif ?></select></label>
  </form>
  <?php if (date('N', strtotime($date)) == 7): ?><p class="small" style="padding:8px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,transparent);margin:0 0 10px"><?= date('l, d M Y', strtotime($date)) ?> is a Sunday.</p><?php endif ?>
  <?php if (! $groups): ?>
    <p class="muted"><?= ['class' => 'No classes are running in this session.', 'bus' => 'No bus trips in this session. Add them in Transport Mgmt → Bus Trips.', 'hostel' => 'No hostel buildings yet. Add them in Hostel Mgmt.'][$type] ?></p>
  <?php elseif (! $rows): ?>
    <p class="muted"><?= ['class' => 'No active students in this section.', 'bus' => 'No students are on this trip. Assign them in Transport Mgmt → Assign Students.', 'hostel' => 'No students have a bed in this building.'][$type] ?></p>
  <?php else: ?>
  <form method="post" id="markF" action="<?= esc($base . '/attendance/mark', 'attr') ?>">
    <?= csrf_field() ?><input type="hidden" name="type" value="<?= $type ?>"><input type="hidden" name="g" value="<?= $group ?>"><input type="hidden" name="date" value="<?= $date ?>"><?php if ($dim): ?><input type="hidden" name="dim" value="<?= $dim ?>"><?php endif ?>
    <div class="counts" id="counts" aria-live="polite"></div>
    <div class="quick"><?php foreach ($st as $k => $l): ?><button type="button" class="btn btn-ghost" data-all="<?= $k ?>">All <?= strtolower($l) ?></button><?php endforeach ?>
      <?= $saved ? '<span class="small muted" style="align-self:center">Saved ' . $saved . ' of ' . count($rows) . ($rows[0]['marked_by_name'] ? ' · last by ' . esc($rows[0]['marked_by_name']) : '') . '</span>' : '<span class="small" style="align-self:center;color:var(--c-amber);font-weight:600">Not saved yet for this day</span>' ?></div>
    <div style="overflow-x:auto"><table class="ml"><thead><tr><th><?= $type === 'class' ? 'Roll' : '#' ?></th><th>Student</th><th>Status</th><th class="hm">Remark</th></tr></thead><tbody>
    <?php foreach ($rows as $i => $r): $cur = $r['status'] ?: 'P'; ?>
      <tr class="<?= $r['status'] ? '' : 'unsaved' ?>"><td class="muted"><?= $type === 'class' ? esc($r['roll_no'] ?: '—') : $i + 1 ?></td>
        <td class="stu"><b><?= esc($r['name']) ?></b><small><?= esc($type === 'class' ? ($r['admission_no'] ?? '') : ($r['class_name'] . '-' . $r['section'] . ' · ' . ($type === 'bus' ? ($r['area_name'] ?? '') : 'Room ' . $r['room_no'] . ', bed ' . $r['bed_no']))) ?></small></td>
        <td><span class="seg" role="radiogroup" aria-label="<?= esc($r['name'], 'attr') ?>"><?php foreach ($st as $k => $l): ?><label title="<?= $l ?>"><input type="radio" name="st[<?= $r['id'] ?>]" value="<?= $k ?>" <?= $cur === $k ? 'checked' : '' ?>><span><?= $k ?></span></label><?php endforeach ?></span></td>
        <td class="hm"><input class="rem" name="remark[<?= $r['id'] ?>]" maxlength="100" value="<?= esc($r['remark'] ?? '', 'attr') ?>" placeholder="Optional" aria-label="Remark for <?= esc($r['name'], 'attr') ?>"></td></tr>
    <?php endforeach ?>
    </tbody></table></div>
    <div class="savebar"><span class="small muted"><?= implode(' · ', array_map(static fn ($k, $l) => "<b>{$k}</b> {$l}", array_keys($st), $st)) ?></span><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save attendance</button></div>
  </form>
  <?php endif ?>
</section>
<section class="card purple">
  <div class="card-head"><span class="hic"><?= ic('check') ?></span><h2><?= date('d M Y', strtotime($date)) ?><small><?= $dim ? $cfg['dims'][$dim] . ' · ' : '' ?>marked or not</small></h2></div>
  <div class="mboard">
  <?php foreach ($board as $b): $tot = (int) $b['total']; $m = (int) $b['marked']; ?>
    <a href="<?= esc($q(['g' => $b['g']]), 'attr') ?>" class="<?= (int) $b['g'] === $group ? 'on' : '' ?>"><span><?= esc($b['label']) ?><small><?= $m ? (int) $b['p'] . ' present · ' . (int) $b['a'] . ' absent' . ((int) $b['l'] ? ' · ' . (int) $b['l'] . ' leave' : '') . ((int) $b['h'] ? ' · holiday' : '') : $tot . ' students' ?></small></span>
      <span class="st <?= ! $tot ? 'none' : ($m >= $tot ? 'done' : ($m ? 'part' : 'none')) ?>"><?= ! $tot ? 'No students' : ($m >= $tot ? 'Done' : ($m ? $m . '/' . $tot : 'Not marked')) ?></span></a>
  <?php endforeach ?>
  </div>
</section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('markF'); if (!f) return;
  var labels = <?= json_encode($st) ?>, dirty = false;
  var count = function () {
    var c = {}; Object.keys(labels).forEach(function (k) { c[k] = 0; });
    f.querySelectorAll('input[type=radio]:checked').forEach(function (i) { c[i.value]++; });
    var tot = f.querySelectorAll('tbody tr').length;
    document.getElementById('counts').innerHTML = '<span>' + tot + ' students</span>' + Object.keys(labels).map(function (k) { return '<span>' + c[k] + ' ' + labels[k].toLowerCase() + '</span>'; }).join('') +
      (c.P + (c.A || 0) + (c.L || 0) ? '<span>' + Math.round(c.P * 100 / (c.P + (c.A || 0) + (c.L || 0))) + '% present</span>' : '');
  };
  f.addEventListener('change', function (e) { dirty = true; var tr = e.target.closest('tr'); if (tr) tr.classList.add('unsaved'); count(); });
  document.querySelectorAll('[data-all]').forEach(function (b) { b.onclick = function () { f.querySelectorAll('input[type=radio][value="' + b.dataset.all + '"]').forEach(function (i) { i.checked = true; }); dirty = true; count(); }; });
  f.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  count();
})();
</script>
<?= $this->endSection() ?>
