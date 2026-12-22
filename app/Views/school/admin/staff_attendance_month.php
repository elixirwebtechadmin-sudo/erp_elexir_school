<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink)}
.am{overflow:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface);max-height:72vh}
.am table{border-collapse:separate;border-spacing:0;font-size:12px}
.am th,.am td{padding:5px 4px;border-bottom:1px solid var(--line);text-align:center;white-space:nowrap}
.am th{position:sticky;top:0;background:var(--surface-2);font-size:11px;color:var(--muted);z-index:1}
.am th:first-child,.am td:first-child{position:sticky;left:0;background:var(--surface);text-align:left;z-index:2;min-width:150px;padding-left:10px}.am th:first-child{background:var(--surface-2);z-index:3}
.am th.off,.am td.off{background:color-mix(in srgb,var(--ink) 5%,var(--surface))}
.am td a{display:inline-grid;place-items:center;width:24px;height:22px;border-radius:6px;font-weight:800;font-size:11px;text-decoration:none;color:inherit}
.c-P{background:color-mix(in srgb,var(--c-green) 16%,transparent);color:var(--c-green)!important}.c-A{background:color-mix(in srgb,var(--c-red) 16%,transparent);color:var(--c-red)!important}
.c-HD{background:color-mix(in srgb,var(--c-orange) 18%,transparent);color:var(--c-orange)!important}.c-L{background:color-mix(in srgb,var(--c-blue) 16%,transparent);color:var(--c-blue)!important}
.am .sum{background:var(--surface-2);font-weight:700}
.am input{width:64px;min-height:32px;border-radius:8px;border:1.5px solid var(--line);background:var(--surface);text-align:center;font:inherit;color:var(--ink)}
.am input.set{border-color:var(--c-orange);font-weight:800}
.am small{display:block;font-size:10.5px;color:var(--muted);font-weight:600}
</style>
<section class="page-head">
  <div><h1>Staff attendance – month</h1><p>Every day of the salary month, with totals. “Unpaid days for salary” is worked out from absent days, half days, leave and the monthly leave rule – type a number to use your own for this month (clear it to go back).</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/attendance/staff', 'attr') ?>"><?= ic('check') ?>Mark a day</a><button type="button" class="btn btn-ghost" id="bCsv"><?= ic('download') ?>Download</button></div>
</section>
<div class="hr-bar">
  <select id="fMonth" aria-label="Month"><?php foreach ($months as $m): ?><option value="<?= $m['key'] ?>"<?= $month && $m['key'] === $month['key'] ? ' selected' : '' ?>><?= esc($m['label']) ?></option><?php endforeach ?></select>
  <span class="iv-small iv-muted" id="mRule"></span>
</div>
<div class="am" id="mGrid"></div>
<p class="iv-small iv-muted">P present · A absent · HD half day · L leave (type shown on hover). Grey columns are Sundays / holidays. Tap a day to change it.</p>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/attendance/staff') ?>, TYPES = <?= $J(array_column($types, null, 'id')) ?>, $ = function (s) { return document.querySelector(s); }, J = null;
  function load() {
    var mk = $('#fMonth').value, u = new URL(location.href); u.searchParams.set('month', mk); history.replaceState(null, '', u);
    fetch(BASE + '/month/data?month=' + mk, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { J = j; draw(); });
  }
  function draw() {
    var j = J, days = j.days;
    $('#mRule').textContent = j.rules.length ? 'Monthly leave rule: ' + j.rules.map(function (r) { return (r.designation || 'all staff') + ' – ' + (+r.free_days) + ' free day(s)' + (r.reward !== 'none' ? ', reward if no leave' : ''); }).join('; ') : 'No monthly leave rule (only unpaid leave and absent days are cut).';
    var h = '<table><thead><tr><th>Staff</th>' + days.map(function (d) { var x = new Date(d.date + 'T00:00'); return '<th class="' + (d.off ? 'off' : '') + '" title="' + esc(d.off || '') + '">' + x.getDate() + '<small>' + 'SMTWTFS'[x.getDay()] + '</small></th>'; }).join('') +
      '<th class="sum">P</th><th class="sum">A</th><th class="sum">HD</th><th class="sum">Leave</th><th class="sum">Cut</th><th class="sum">Unpaid days<br>for salary</th><th class="sum">Salary</th></tr></thead><tbody>';
    j.rows.forEach(function (r) {
      var c = { P: 0, A: 0, HD: 0, L: 0 };
      h += '<tr><td><b>' + esc(r.name) + '</b><small>' + esc(r.designation || '') + '</small></td>' + days.map(function (d) {
        var mk = r.marks[d.date], before = (r.doj && d.date < r.doj) || (r.left && d.date > r.left);
        if (before) return '<td class="off">–</td>';
        if (!mk) return '<td class="' + (d.off ? 'off' : '') + '">' + (d.off || d.date > j.today ? '' : '<a href="' + BASE + '?date=' + d.date + '" title="Not marked">·</a>') + '</td>';
        c[mk[0]]++;
        var t = mk[1] && TYPES[mk[1]] ? TYPES[mk[1]].code : '';
        return '<td class="' + (d.off ? 'off' : '') + '"><a class="c-' + mk[0] + '" href="' + BASE + '?date=' + d.date + '" title="' + esc(mk[0] + (t ? ' · ' + t : '')) + '">' + (mk[0] === 'L' && t ? esc(t.slice(0, 3)) : mk[0]) + '</a></td>';
      }).join('');
      var u = r.u, fixed = u.fixed != null;
      h += '<td class="sum">' + c.P + '</td><td class="sum">' + (u.absent || '') + '</td><td class="sum">' + (u.half || '') + '</td><td class="sum">' + (+u.all_leave || '') + '</td>' +
        '<td class="sum" title="Worked out">' + (+u.auto) + (u.reward ? '<small style="color:var(--c-green)">+ reward</small>' : '') + '</td>' +
        '<td class="sum"><input type="number" min="0" max="31" step="0.5" data-u="' + r.id + '" value="' + (fixed ? +u.fixed : '') + '" placeholder="' + (+r.salary_unpaid) + '"' + (fixed ? ' class="set" title="' + esc(u.note || 'Typed for this month') + '"' : '') + ' aria-label="Unpaid days for ' + esc(r.name) + '"></td>' +
        '<td class="sum">' + (r.salary ? '<span class="pill ' + { draft: 'blue', locked: 'orange', paid: 'green' }[r.salary.status] + '">' + r.salary.status + '</span><small>' + (+r.salary.lwp) + ' unpaid</small>' : '<small>not made</small>') + '</td></tr>';
    });
    $('#mGrid').innerHTML = h + '</tbody></table>';
  }
  $('#mGrid').addEventListener('change', function (e) {
    var i = e.target.closest('input[data-u]'); if (!i) return;
    ewtPost(BASE + '/unpaid', { month: $('#fMonth').value, user_id: i.dataset.u, days: i.value }).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); });
  });
  $('#fMonth').onchange = load;
  $('#bCsv').onclick = function () {
    if (!J) return; var c = function (v) { v = String(v == null ? '' : v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
    var L = [['Name', 'Designation'].concat(J.days.map(function (d) { return d.date.slice(8); }), ['Absent', 'Half days', 'Leave days', 'Unpaid (worked out)', 'Unpaid for salary']).map(c).join(',')];
    J.rows.forEach(function (r) { L.push([r.name, r.designation].concat(J.days.map(function (d) { var m = r.marks[d.date]; return m ? m[0] + (m[1] && TYPES[m[1]] ? ':' + TYPES[m[1]].code : '') : (d.off ? 'OFF' : ''); }), [r.u.absent, r.u.half, r.u.all_leave, r.u.auto, r.salary_unpaid]).map(c).join(',')); });
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + L.join('\n')], { type: 'text/csv' })); a.download = 'staff-attendance-' + $('#fMonth').value + '.csv'; a.click();
  };
  load();
})();
</script>
<?= $this->endSection() ?>
