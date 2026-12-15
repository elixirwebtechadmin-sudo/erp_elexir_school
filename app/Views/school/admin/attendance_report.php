<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
use App\Controllers\School\Attendance;

$st     = $cfg['statuses'];
$MN     = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$keep   = array_filter(['class' => $f['class'] ?: null, 'section' => $f['section'] ?: null, 'trip' => $f['trip'] ?: null, 'building' => $f['building'] ?: null, 'dim' => $dim]);
$views  = ['daily' => 'Daily', 'monthly' => 'Monthly', 'yearly' => 'Yearly', 'range' => 'From – To'];
$colors = ['P' => 'var(--c-green)', 'A' => 'var(--c-red)', 'L' => 'var(--c-amber)', 'H' => 'var(--muted)'];
$pct    = static fn ($p, $a, $l) => ($p + $a + $l) ? round($p * 100 / ($p + $a + $l), 1) : null;
$place  = ['class' => 'Section', 'bus' => 'Bus trip', 'hostel' => 'Room'][$type];
$classes = [];
foreach ($sections as $s) { $classes[$s['class_id']] = $s['class_name']; }
?>
<style>
.ttabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px}
.ttabs a{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 14px;font-size:13px;font-weight:600;color:var(--muted)}
.ttabs a.on{background:var(--ink);color:var(--surface);border-color:var(--ink)}
.vtabs{display:flex;gap:0;border:1px solid var(--line);border-radius:12px;overflow:hidden;width:max-content;max-width:100%;margin-bottom:14px;background:var(--surface)}
.vtabs a{padding:9px 16px;font-size:13px;font-weight:700;color:var(--muted);border-left:1px solid var(--line)}.vtabs a:first-child{border-left:0}
.vtabs a.on{background:var(--school);color:#fff}
.fl{display:flex;gap:8px;flex-wrap:wrap;align-items:end;margin-bottom:14px}
.fl label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.dd{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px;max-width:100%}
.tiles{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(max-width:1000px){.tiles{grid-template-columns:repeat(3,minmax(0,1fr))}}
.tile{border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2)}.tile small{display:block;color:var(--muted);font-size:11.5px;font-weight:600}.tile b{display:block;font-size:20px}
.sum{width:100%;border-collapse:collapse;font-size:13px}
.sum th,.sum td{padding:8px 10px;border-bottom:1px solid var(--line);text-align:right;white-space:nowrap}
.sum th:first-child,.sum td:first-child{text-align:left}
.sum th{font-size:11px;text-transform:uppercase;color:var(--muted);background:var(--surface-2)}
.sum tfoot td{font-weight:700;background:var(--surface-2)}
.gwrap{overflow:auto;border:1px solid var(--line);border-radius:12px;max-height:72vh;max-width:100%}
.ash{border-collapse:separate;border-spacing:0;font-size:12px}
.ash th,.ash td{border-bottom:1px solid var(--line);border-right:1px solid var(--line);padding:5px 4px;text-align:center;background:var(--surface);white-space:nowrap}
.ash thead th{position:sticky;top:0;z-index:2;background:var(--surface-2);font-size:11px}
.ash .nm{position:sticky;left:0;z-index:1;text-align:left;min-width:170px;max-width:220px;overflow:hidden;text-overflow:ellipsis;padding:5px 8px}
.ash thead .nm{z-index:3}
.ash .sun{background:color-mix(in srgb,var(--muted) 10%,var(--surface))}
.ash td.c{font-weight:800;min-width:24px}
<?php foreach ($colors as $k => $c): ?>.ash td.s<?= $k ?>{color:<?= $c ?>}
<?php endforeach ?>
.ash .tot{background:var(--surface-2);font-weight:700}
.ash small{display:block;color:var(--muted);font-weight:500;font-size:10px}
.low{color:var(--c-red)!important}
.pill{font-size:11px;font-weight:700;padding:2px 9px;border-radius:99px;color:#fff}
.legend{display:flex;gap:12px;flex-wrap:wrap;font-size:12px;color:var(--muted);margin-bottom:8px}
.tools{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px}
@media print{.ttabs,.vtabs,.fl,.tools,.page-actions{display:none!important}.gwrap{max-height:none;overflow:visible;border:0}}
</style>
<section class="page-head">
  <div><h1><?= $views[$view] ?> <?= strtolower($cfg['label']) ?> attendance</h1><p>Attendance % = Present ÷ (Present + Absent<?= isset($st['L']) ? ' + Leave' : '' ?>)<?= isset($st['H']) ? '; holidays don’t count' : '' ?>. <?= $first ? 'Session: ' . date('d M Y', strtotime($first)) . ' – ' . date('d M Y', strtotime($last)) . '.' : '' ?></p></div>
  <div class="page-actions"><a class="btn btn-brand" href="<?= esc($base . '/attendance/mark?type=' . $type . ($dim ? '&dim=' . $dim : ''), 'attr') ?>"><?= ic('check') ?>Mark <?= strtolower($cfg['label']) ?> attendance</a></div>
</section>
<nav class="ttabs" aria-label="Attendance type"><?php foreach (Attendance::TYPES as $k => $c): ?><a class="<?= $k === $type ? 'on' : '' ?>" href="<?= esc($base . '/attendance/report/' . $view . '?type=' . $k, 'attr') ?>"><?= $c['label'] ?></a><?php endforeach ?></nav>
<nav class="vtabs" aria-label="Report"><?php foreach ($views as $k => $l): ?><a class="<?= $k === $view ? 'on' : '' ?>" href="<?= esc($base . '/attendance/report/' . $k . '?' . http_build_query(['type' => $type] + $keep), 'attr') ?>"><?= $l ?></a><?php endforeach ?></nav>
<section class="card blue">
  <form method="get" class="fl" id="fl">
    <input type="hidden" name="type" value="<?= $type ?>">
    <?php if ($view === 'daily'): ?><label>Date<input type="date" name="date" class="dd" value="<?= $date ?>" min="<?= $first ?>" max="<?= min($last, date('Y-m-d')) ?>"></label><?php endif ?>
    <?php if ($view === 'monthly'): ?><label>Month<input type="month" name="month" class="dd" value="<?= $month ?>" min="<?= substr($first, 0, 7) ?>" max="<?= substr($last, 0, 7) ?>"></label><?php endif ?>
    <?php if ($view === 'range'): ?><label>From<input type="date" name="from" class="dd" value="<?= $from ?>" min="<?= $first ?>" max="<?= $last ?>"></label><label>To<input type="date" name="to" class="dd" value="<?= $to ?>" min="<?= $first ?>" max="<?= $last ?>"></label><?php endif ?>
    <?php if ($dim): ?><label><?= $type === 'bus' ? 'Trip' : 'Roll call' ?><select name="dim" class="dd"><?php foreach ($cfg['dims'] as $k => $l): ?><option value="<?= $k ?>" <?= $k === $dim ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label><?php endif ?>
    <label>Class<select name="class" class="dd" id="fCls"><option value=""><?= $type === 'class' && in_array($view, ['monthly', 'yearly'], true) ? '— Choose —' : 'All classes' ?></option><?php foreach ($classes as $id => $n): ?><option value="<?= $id ?>" <?= (int) $id === $f['class'] ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach ?></select></label>
    <label>Section<select name="section" class="dd" id="fSec"><option value="">All sections</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>" data-c="<?= $s['class_id'] ?>" <?= (int) $s['id'] === $f['section'] ? 'selected' : '' ?>><?= esc($s['class_name'] . ' - ' . $s['section']) ?></option><?php endforeach ?></select></label>
    <?php if ($type === 'bus'): ?><label>Bus trip<select name="trip" class="dd"><option value="">All trips</option><?php foreach ($trips as $t): if ($t['direction'] !== $dim) { continue; } ?><option value="<?= $t['id'] ?>" <?= (int) $t['id'] === $f['trip'] ? 'selected' : '' ?>><?= esc(trim(($t['bus_no'] ? 'Bus ' . $t['bus_no'] . ' · ' : '') . $t['name'])) ?></option><?php endforeach ?></select></label><?php endif ?>
    <?php if ($type === 'hostel'): ?><label>Building<select name="building" class="dd"><option value="">All buildings</option><?php foreach ($buildingList as $b): ?><option value="<?= $b['id'] ?>" <?= (int) $b['id'] === $f['building'] ? 'selected' : '' ?>><?= esc($b['name']) ?></option><?php endforeach ?></select></label><?php endif ?>
    <button class="btn btn-brand" type="submit">Show</button>
  </form>

<?php if ($view === 'daily'): $T = ['total' => 0, 'p' => 0, 'a' => 0, 'l' => 0, 'h' => 0, 'unmarked' => 0]; foreach ($summary as $s) { foreach ($T as $k => $v) { $T[$k] += (int) $s[$k]; } } ?>
  <div class="tiles"><div class="tile"><small>Students</small><b><?= $T['total'] ?></b></div><?php foreach ($st as $k => $l): ?><div class="tile"><small><?= $l ?></small><b style="color:<?= $colors[$k] ?>"><?= $T[strtolower($k)] ?></b></div><?php endforeach ?><div class="tile"><small>Not marked</small><b><?= $T['unmarked'] ?></b></div><div class="tile"><small>Present %</small><b><?= ($x = $pct($T['p'], $T['a'], $T['l'])) !== null ? $x . '%' : '—' ?></b></div></div>
  <div style="overflow-x:auto;margin-bottom:16px"><table class="sum"><thead><tr><th><?= $place ?></th><th>Students</th><?php foreach ($st as $l): ?><th><?= $l ?></th><?php endforeach ?><th>Not marked</th><th>Present %</th></tr></thead><tbody>
  <?php foreach ($summary as $s): $x = $pct($s['p'], $s['a'], $s['l']); ?><tr><td><b><?= esc($s['place']) ?></b></td><td><?= (int) $s['total'] ?></td><?php foreach ($st as $k => $l): ?><td><?= (int) $s[strtolower($k)] ?></td><?php endforeach ?><td class="<?= $s['unmarked'] ? 'low' : '' ?>"><?= (int) $s['unmarked'] ?: '—' ?></td><td><?= $x !== null ? $x . '%' : '—' ?></td></tr><?php endforeach ?>
  <?php if (! $summary): ?><tr><td colspan="9" class="muted" style="text-align:left">No students for these filters.</td></tr><?php endif ?>
  </tbody></table></div>
  <div id="dlF" style="display:flex;gap:8px"><select id="dSt" class="dd" aria-label="Status"><option value="">Everyone</option><?php foreach ($st as $k => $l): ?><option value="<?= $k ?>" <?= $k === 'A' ? '' : '' ?>><?= $l ?></option><?php endforeach ?><option value="none">Not marked</option></select></div>
  <div id="dlTable"></div>
<?php elseif ($view === 'monthly' || $view === 'yearly'): ?>
  <?php if ($grid === null): ?><p class="muted">Choose a class or section to see the <?= $view ?> sheet.</p>
  <?php elseif (! $grid['rows']): ?><p class="muted">No students for these filters.</p>
  <?php else: ?>
  <div class="tools"><button type="button" class="btn btn-ghost" id="csvBtn" style="min-height:34px"><?= ic('report', 'width:14px;height:14px') ?>Excel (CSV)</button><button type="button" class="btn btn-ghost" onclick="window.print()" style="min-height:34px">Print</button>
    <span class="legend" style="margin:0 0 0 auto;align-self:center"><?php foreach ($st as $k => $l): ?><span><b style="color:<?= $colors[$k] ?>"><?= $k ?></b> <?= $l ?></span><?php endforeach ?><?= $view === 'yearly' ? '<span>Cells: present / working days</span>' : '' ?></span></div>
  <div class="gwrap"><table class="ash" id="sheet">
  <?php if ($view === 'monthly'): $ym = $month; ?>
    <thead><tr><th class="nm"><?= date('F Y', strtotime($ym . '-01')) ?></th><?php for ($d = 1; $d <= $grid['days']; $d++): $sun = date('N', strtotime("$ym-$d")) == 7; ?><th class="<?= $sun ? 'sun' : '' ?>"><?= $d ?><small><?= substr(date('D', strtotime("$ym-$d")), 0, 2) ?></small></th><?php endfor ?>
      <?php foreach ($st as $k => $l): ?><th class="tot"><?= $k ?></th><?php endforeach ?><th class="tot">%</th></tr></thead>
    <tbody><?php $daysT = array_fill(1, $grid['days'], 0); foreach ($grid['rows'] as $r): $c = array_fill_keys(array_keys($st), 0); $m = $grid['map'][$r['id']] ?? []; ?>
      <tr><td class="nm" title="<?= esc($r['place'], 'attr') ?>"><b><?= esc($r['name']) ?></b><small><?= esc(($type === 'class' ? $r['place'] . ' · Roll ' . ($r['roll_no'] ?: '—') : $r['place'])) ?></small></td>
      <?php for ($d = 1; $d <= $grid['days']; $d++): $s = $m[$d] ?? null; if ($s) { $c[$s]++; if ($s === 'P') { $daysT[$d]++; } } ?><td class="c <?= $s ? 's' . $s : '' ?> <?= date('N', strtotime("$ym-$d")) == 7 ? 'sun' : '' ?>"><?= $s ?: '' ?></td><?php endfor ?>
      <?php foreach ($st as $k => $l): ?><td class="tot"><?= $c[$k] ?></td><?php endforeach ?><?php $x = $pct($c['P'], $c['A'] ?? 0, $c['L'] ?? 0); ?><td class="tot <?= $x !== null && $x < 75 ? 'low' : '' ?>"><?= $x !== null ? $x : '—' ?></td></tr>
    <?php endforeach ?></tbody>
    <tfoot><tr><td class="nm tot">Present</td><?php for ($d = 1; $d <= $grid['days']; $d++): ?><td class="tot"><?= $daysT[$d] ?: '' ?></td><?php endfor ?><td class="tot" colspan="<?= count($st) + 1 ?>"></td></tr></tfoot>
  <?php else: ?>
    <thead><tr><th class="nm">Student</th><?php foreach ($smonths as $m): ?><th><?= $MN[$m['month_no']] ?><small><?= $m['year'] ?></small></th><?php endforeach ?><?php foreach ($st as $k => $l): ?><th class="tot"><?= $k ?></th><?php endforeach ?><th class="tot">%</th></tr></thead>
    <tbody><?php foreach ($grid['rows'] as $r): $c = array_fill_keys(array_keys($st), 0); ?>
      <tr><td class="nm" title="<?= esc($r['place'], 'attr') ?>"><b><?= esc($r['name']) ?></b><small><?= esc(($type === 'class' ? $r['place'] . ' · Roll ' . ($r['roll_no'] ?: '—') : $r['place'])) ?></small></td>
      <?php foreach ($smonths as $m): $g = $grid['map'][$r['id']][$m['year'] . '-' . (int) $m['month_no']] ?? null;
        if ($g) { foreach ($c as $k => $v) { $c[$k] += (int) $g[strtolower($k)]; } }
        $w = $g ? (int) $g['p'] + (int) $g['a'] + (int) ($g['l'] ?? 0) : 0; $x = $g ? $pct($g['p'], $g['a'], $g['l'] ?? 0) : null; ?>
        <td class="<?= $x !== null && $x < 75 ? 'low' : '' ?>"><?= $g ? (int) $g['p'] . '/' . $w . '<small>' . ($x !== null ? $x . '%' : '') . '</small>' : '' ?></td><?php endforeach ?>
      <?php foreach ($st as $k => $l): ?><td class="tot"><?= $c[$k] ?></td><?php endforeach ?><?php $x = $pct($c['P'], $c['A'] ?? 0, $c['L'] ?? 0); ?><td class="tot <?= $x !== null && $x < 75 ? 'low' : '' ?>"><?= $x !== null ? $x : '—' ?></td></tr>
    <?php endforeach ?></tbody>
  <?php endif ?>
  </table></div>
  <p class="small muted" style="margin:8px 0 0">Below 75% is shown in red.<?= count($grid['rows']) >= 1000 ? ' Showing the first 1,000 students; choose a section to narrow it down.' : '' ?></p>
  <?php endif ?>
<?php else: ?>
  <div class="tiles" id="rgT"><div class="tile"><small>Students</small><b data-k="students">…</b></div><div class="tile"><small>Working days</small><b data-k="working_days">…</b></div><div class="tile"><small>Present</small><b data-k="p" style="color:var(--c-green)">…</b></div><div class="tile"><small>Absent</small><b data-k="a" style="color:var(--c-red)">…</b></div><div class="tile"><small>Overall %</small><b data-k="pct">…</b></div><div class="tile"><small>Below 75%</small><b data-k="low" class="low">…</b></div></div>
  <div id="rgF" style="display:flex;gap:8px;align-items:center"><label class="small muted" style="display:flex;gap:6px;align-items:center">Below<input id="below" type="number" min="0" max="100" class="dd" style="width:80px" placeholder="%">%</label></div>
  <div id="rgTable"></div>
<?php endif ?>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  // section list follows the class
  var cls = $('#fCls'), sec = $('#fSec');
  var syncSec = function () { [].forEach.call(sec.options, function (o) { if (o.value) o.hidden = !!cls.value && o.dataset.c !== cls.value; }); if (sec.selectedOptions[0] && sec.selectedOptions[0].hidden) sec.value = ''; };
  cls.onchange = syncSec; syncSec();
  var labels = <?= json_encode($st) ?>, colors = <?= json_encode($colors) ?>, type = <?= json_encode($type) ?>, placeL = <?= json_encode($place) ?>;
  var qs = new URLSearchParams(location.search), params = function (extra) { var o = {}; qs.forEach(function (v, k) { o[k] = v; }); o.type = type; return Object.assign(o, extra || {}); };
  var base = <?= json_encode($base . '/attendance/') ?>;
  var common = [
    { key: 'name', label: 'Student', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="small muted">' + esc(r.class_name + '-' + r.section) + (r.roll_no ? ' · Roll ' + esc(r.roll_no) : '') + ' · ' + esc(r.admission_no || '') + '</div>'; }, exportValue: function (r) { return r.name; } },
    { key: 'place', label: placeL, render: function (r) { return esc(r.place); }, exportValue: function (r) { return r.place; } }
  ];
<?php if ($view === 'daily'): ?>
  var dt = new U.DataTable('#dlTable', { title: 'Daily attendance', filename: 'daily-attendance', pageSize: 50, pageSizes: [25, 50, 100, 200], toolbar: $('#dlF'), searchPlaceholder: 'Search name, admission no.…',
    server: { url: base + 'daily/list', params: function () { return params({ status: $('#dSt').value }); } },
    columns: common.concat([
      { key: 'status', label: 'Status', render: function (r) { return r.status ? '<span class="pill" style="background:' + colors[r.status] + '">' + labels[r.status] + '</span>' : '<span class="muted">Not marked</span>'; }, exportValue: function (r) { return r.status ? labels[r.status] : 'Not marked'; } },
      { key: 'remark', label: 'Remark', sortable: false, hideOnMobile: true, render: function (r) { return r.remark ? esc(r.remark) : ''; }, exportValue: function (r) { return r.remark || ''; } },
      { key: 'marked_by_name', label: 'Marked by', sortable: false, hideOnMobile: true, render: function (r) { return r.marked_by_name ? esc(r.marked_by_name) + '<div class="small muted">' + esc(String(r.marked_at || '').slice(11, 16)) + '</div>' : ''; }, exportValue: function (r) { return r.marked_by_name || ''; } }
    ]) });
  $('#dSt').onchange = function () { dt.reload(); };
<?php elseif ($view === 'range'): ?>
  var pc = function (v) { return v == null || v === '' ? '—' : (+v).toFixed(1) + '%'; };
  var dt = new U.DataTable('#rgTable', { title: 'Attendance', filename: 'attendance-range', pageSize: 50, pageSizes: [25, 50, 100, 200], toolbar: $('#rgF'), searchPlaceholder: 'Search name, admission no.…',
    server: { url: base + 'range/list', params: function () { return params({ below: $('#below').value }); } },
    columns: common.concat([
      { key: 'days', label: 'Days marked', sortable: false, render: function (r) { return r.days; }, exportValue: function (r) { return r.days; } },
      { key: 'p', label: 'Present', sortable: false, render: function (r) { return '<b style="color:var(--c-green)">' + r.p + '</b>'; }, exportValue: function (r) { return r.p; } },
      { key: 'a', label: 'Absent', render: function (r) { return +r.a ? '<b style="color:var(--c-red)">' + r.a + '</b>' : '0'; }, exportValue: function (r) { return r.a; } }
    ]).concat(labels.L ? [{ key: 'l', label: 'Leave', sortable: false, render: function (r) { return r.l; }, exportValue: function (r) { return r.l; } }] : [])
      .concat(labels.H ? [{ key: 'h', label: 'Holiday', sortable: false, hideOnMobile: true, render: function (r) { return r.h; }, exportValue: function (r) { return r.h; } }] : [])
      .concat([{ key: 'pct', label: '%', render: function (r) { return '<b class="' + (r.pct !== null && +r.pct < 75 ? 'low' : '') + '">' + pc(r.pct) + '</b>'; }, exportValue: function (r) { return r.pct; } }]) });
  var totals = function () { fetch(base + 'range/totals?' + new URLSearchParams(params()).toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
    document.querySelectorAll('#rgT [data-k]').forEach(function (b) { var v = j[b.dataset.k]; b.textContent = b.dataset.k === 'pct' ? pc(v) : (+v || 0).toLocaleString('en-IN'); }); }); };
  var tm; $('#below').addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(function () { dt.reload(); }, 400); });
  totals();
<?php else: ?>
  var b = $('#csvBtn'); if (b) b.onclick = function () {
    var rows = [].map.call(document.querySelectorAll('#sheet tr'), function (tr) { return [].map.call(tr.children, function (c) { var t = c.querySelector('b') ? c.querySelector('b').textContent : c.textContent; t = t.replace(/\s+/g, ' ').trim(); return '"' + t.replace(/"/g, '""') + '"'; }).join(','); });
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + rows.join('\r\n')], { type: 'text/csv' })); a.download = <?= json_encode($type . '-attendance-' . ($view === 'monthly' ? $month : 'year') . '.csv') ?>; a.click();
  };
<?php endif ?>
})();
</script>
<?= $this->endSection() ?>
