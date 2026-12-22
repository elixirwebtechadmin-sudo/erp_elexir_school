<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.ht-ph{width:34px;height:40px;border-radius:7px;object-fit:cover;background:var(--surface-2);display:grid;place-items:center;font-size:11px;font-weight:800;color:var(--muted)}
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
</style>
<section class="page-head">
  <div><h1>Hall tickets</h1><p>Print hall tickets for a class, a section, chosen students or one student. With “hold if fees due” on, students with dues are held until the fees are paid or the office releases them.</p></div>
  <?php if ($exam): ?><div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/exams/schedule?exam=' . $exam['id'], 'attr') ?>">Subject &amp; date</a></div><?php endif ?>
</section>
<div class="hr-bar"><select id="fExam" aria-label="Exam"><option value="">— Choose exam —</option><?php foreach ($exams as $x): ?><option value="<?= $x['id'] ?>"<?= $exam && $exam['id'] === $x['id'] ? ' selected' : '' ?>><?= esc($x['name']) ?></option><?php endforeach ?></select></div>
<?php if (! $exam): ?><div class="iv-empty">Choose the exam.</div><?php else: ?>
<div class="iv-tiles" id="hTiles"></div>
<section class="card blue" style="--ewt-dt-min:820px">
  <div class="iv-f" id="hF">
    <div class="field"><select id="fClass" aria-label="Class"><option value="">All classes</option><?php foreach ($exam['classes'] as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fSection" aria-label="Section"><option value="">All sections</option><?php foreach ($sections as $s): if (! in_array((int) $s['class_id'], array_column($exam['classes'], 'id'), true)) { continue; } ?><option value="<?= $s['id'] ?>" data-c="<?= $s['class_id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fShow" aria-label="Show"><option value="">All students</option><option value="ok">Can print</option><option value="held">Held for fees</option><option value="no">Not printed yet</option></select></div>
    <div class="field" style="align-self:end"><button type="button" class="btn btn-brand" id="bAll">Print all shown</button></div>
  </div>
  <div id="hTable"></div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/exams') ?>, EXAM = <?= $J($exam) ?>, ROOT = <?= $J(base_url()) ?>, $ = function (s) { return document.querySelector(s); }, rows = [];
  $('#fExam').onchange = function () { location.href = BASE + '/tickets?exam=' + this.value; };
  if (!EXAM) return;
  var hold = +EXAM.settings.fee_hold;
  var dt = new U.DataTable('#hTable', { title: 'Hall tickets · ' + EXAM.name, filename: 'hall-tickets', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#hF'), data: [], selectable: true, searchPlaceholder: 'Search name, admission no…',
    selectionActions: [{ label: 'Print selected', onClick: function (s) { open(s.map(function (r) { return r.id; })); } }].concat(hold ? [{ label: 'Release (despite dues)', onClick: function (s) { rel(s, 1); } }, { label: 'Hold again', onClick: function (s) { rel(s, 0); } }] : []),
    columns: [
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<span style="display:flex;gap:10px;align-items:center">' + (r.photo ? '<img class="ht-ph" src="' + esc(ROOT + r.photo) + '" alt="">' : '<span class="ht-ph">' + esc(r.name.split(' ').map(function (w) { return w[0]; }).join('').slice(0, 2)) + '</span>') + '<span><b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(r.admission_no || '') + '</div></span></span>'; } },
      { key: 'class', label: 'Class', render: function (r) { return esc(r.class) + (r.roll ? '<div class="iv-small iv-muted">Roll ' + esc(r.roll) + '</div>' : ''); } },
      { key: 'ticket_no', label: 'Hall ticket no.', render: function (r) { return '<span class="iv-tag">' + esc(r.ticket_no) + '</span>' + (r.papers ? '' : ' <span class="pill red">No papers</span>'); } },
      { key: 'due', label: 'Fees due', render: function (r) { return hold ? (r.due > 0 ? '<b style="color:var(--c-red)">' + INV.money(r.due) + '</b>' : '<span class="pill green">Clear</span>') + (r.held ? ' <span class="pill red">Held</span>' : r.released ? ' <span class="pill orange">Released</span>' : '') : '<span class="iv-muted">—</span>'; } },
      { key: 'printed_n', label: 'Printed', render: function (r) { return r.printed_n ? INV.when(r.printed_at) + (r.printed_n > 1 ? ' <span class="iv-small iv-muted">×' + r.printed_n + '</span>' : '') : '<span class="iv-muted">Not yet</span>'; } },
      { key: 'x', label: '', sortable: false, render: function (r) { return r.held ? '<button type="button" class="btn btn-ghost" data-action="release">Release</button>' : '<button type="button" class="btn btn-ghost" data-action="print">Print</button>'; } }
    ] });
  dt.on('action', function (e) { if (e.action === 'print') open([e.row.id]); if (e.action === 'release') rel([e.row], 1); });
  function q() { return '?exam=' + EXAM.id + '&class=' + $('#fClass').value + '&section=' + $('#fSection').value; }
  function load() {
    fetch(BASE + '/tickets/data' + q(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      rows = j.rows; dt.setData(rows); filt();
      var held = rows.filter(function (r) { return r.held; }).length, pr = rows.filter(function (r) { return r.printed_n; }).length;
      $('#hTiles').innerHTML = '<div class="iv-tile"><small>Students</small><b>' + rows.length + '</b></div><div class="iv-tile"><small>Can print</small><b style="color:var(--c-green)">' + (rows.length - held) + '</b></div>' +
        (hold ? '<div class="iv-tile' + (held ? ' warn' : '') + '"><small>Held for fees</small><b>' + held + '</b></div>' : '') + '<div class="iv-tile"><small>Printed</small><b>' + pr + '</b></div>' +
        '<div class="iv-tile"><small>Exam</small><b style="font-size:14px">' + (EXAM.starts_on ? INV.date(EXAM.starts_on) + (EXAM.ends_on !== EXAM.starts_on ? ' – ' + INV.date(EXAM.ends_on) : '') : 'Dates not set') + '</b></div>';
    });
  }
  function filt() { var s = $('#fShow').value; dt.setFilter(function (r) { return !s || (s === 'ok' ? !r.held : s === 'held' ? r.held : !r.printed_n); }); }
  function open(ids) {
    var ok = rows.filter(function (r) { return ids.indexOf(r.id) >= 0 && !r.held; });
    if (!ok.length) return U.notify.error('These hall tickets are held for fee dues. Release them first.');
    if (ok.length < ids.length) U.notify.info((ids.length - ok.length) + ' held for fee dues – left out.');
    window.open(BASE + '/tickets/print?exam=' + EXAM.id + '&ids=' + ok.map(function (r) { return r.id; }).join(','), '_blank');
  }
  function rel(list, on) {
    var ids = list.map(function (r) { return r.id; });
    (on ? INV.ask('Release ' + ids.length + ' hall ticket(s) despite fee dues', [{ name: 'note', label: 'Reason (optional)', ph: 'e.g. Parent promised to pay by 15th' }], 'Release') : Promise.resolve({}))
      .then(function (v) { if (v) ewtPost(BASE + '/tickets/release', { exam: EXAM.id, on: on, note: v.note || '', 'ids[]': ids }).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); }); });
  }
  $('#bAll').onclick = function () {
    var shown = dt.data.filter(function (r) { return !dt.filterFn || dt.filterFn(r); });
    var ok = shown.filter(function (r) { return !r.held; });
    if (!ok.length) return U.notify.info('No hall tickets to print in this list.');
    window.open(BASE + '/tickets/print' + q() + (shown.length === rows.length ? '' : '&ids=' + ok.map(function (r) { return r.id; }).join(',')), '_blank');
  };
  var cls = $('#fClass'), sec = $('#fSection');
  cls.onchange = function () { [].forEach.call(sec.options, function (o) { o.hidden = !!o.value && !!cls.value && o.dataset.c !== cls.value; }); if (sec.selectedOptions[0].hidden) sec.value = ''; load(); };
  sec.onchange = load; $('#fShow').onchange = filt;
  load();
})();
</script>
<?= $this->endSection() ?>
