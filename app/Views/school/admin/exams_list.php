<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.ex-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:12px}
.ex-c{background:var(--surface);border:1.5px solid var(--line);border-radius:18px;padding:14px;display:grid;gap:8px;align-content:start}
.ex-c h3{margin:0;font-size:16px;display:flex;justify-content:space-between;gap:8px;align-items:flex-start}
.ex-c .meta{font-size:12.5px;color:var(--muted)}
.ex-c .iv-acts .btn{padding:7px 11px;font-size:12.5px}
.ex-cls{display:flex;flex-wrap:wrap;gap:6px}.ex-cls label{display:inline-flex;gap:6px;align-items:center;border:1px solid var(--line);border-radius:99px;padding:5px 11px;font-size:13px;cursor:pointer;margin:0}
.ex-cls label:has(input:checked){border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 9%,transparent);font-weight:700}
.ex-cls input,.ex-ch input{width:16px!important;height:16px!important;min-height:0!important;margin:0!important;padding:0!important}
.ex-ch{display:grid;gap:7px}.ex-ch label{display:flex;gap:8px;align-items:center;font-size:13.5px;margin:0!important;cursor:pointer}
</style>
<section class="page-head">
  <div><h1>Exams</h1><p>Add each exam, the classes that take it and how its hall ticket looks. Then set the subject, date and time of each paper, and print hall tickets.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-brand" id="bAdd"><?= ic('plus') ?>Add exam</button></div>
</section>
<div class="ex-grid" id="exList"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/exams') ?>, EX = <?= $J($exams) ?>, CL = <?= $J($classes) ?>, DEF = <?= $J($defaults) ?>, INSTR = <?= $J($instr) ?>;
  function draw() {
    document.getElementById('exList').innerHTML = EX.map(function (x, i) {
      return '<article class="ex-c"><h3><span>' + esc(x.name) + ' <span class="iv-tag">' + esc(x.short_name) + '</span></span>' + (x.published ? '<span class="pill green">Parents can see</span>' : '<span class="pill">Not published</span>') + '</h3>' +
        '<div class="meta">' + (x.starts_on ? INV.date(x.starts_on) + (x.ends_on && x.ends_on !== x.starts_on ? ' – ' + INV.date(x.ends_on) : '') : 'Dates not set yet') + ' · ' + x.papers + ' paper(s) · ' + x.printed + ' hall ticket(s) printed' + (x.settings.fee_hold ? ' · held if fees due' : '') + '</div>' +
        '<div class="meta">Classes: ' + (x.classes.map(function (c) { return esc(c.name); }).join(', ') || '—') + '</div>' +
        '<div class="iv-acts"><a class="btn btn-brand" href="' + BASE + '/schedule?exam=' + x.id + '">Subject &amp; date</a><a class="btn btn-ghost" href="' + BASE + '/timetable?exam=' + x.id + '">Timetable</a><a class="btn btn-ghost" href="' + BASE + '/tickets?exam=' + x.id + '">Hall tickets</a>' +
        '<button type="button" class="btn btn-ghost" data-e="' + i + '">Edit</button>' + (x.results ? '' : '<button type="button" class="btn btn-ghost" data-d="' + i + '" style="color:var(--c-red)">Delete</button>') + '</div></article>';
    }).join('') || '<div class="iv-empty">No exams yet this session. Add the first one, e.g. “Half Yearly Exam”.</div>';
  }
  function edit(x) {
    var s = x ? x.settings : DEF, has = x ? x.classes.map(function (c) { return c.id; }) : CL.map(function (c) { return +c.id; });
    var picked = has.map(String);
    var chk = function (k, label) { return '<label><input type="checkbox" name="' + k + '" value="1"' + (+s[k] ? ' checked' : '') + '> ' + label + '</label>'; };
    INV.ask(x ? 'Edit ' + x.name : 'Add exam', [
      { name: 'name', label: 'Exam name', value: x ? x.name : '', ph: 'e.g. Half Yearly Exam 2026', full: false },
      { name: 'short_name', label: 'Short code (on hall ticket no.)', value: x ? x.short_name : '', ph: 'e.g. HY26', full: false },
      { type: 'html', html: '<div class="field" style="margin:0"><label>Classes that take it</label><div class="ex-cls">' + CL.map(function (c) { return '<label><input type="checkbox" name="classes[]" value="' + c.id + '"' + (has.indexOf(+c.id) >= 0 ? ' checked' : '') + '> ' + esc(c.name) + '</label>'; }).join('') + '</div></div>' },
      { name: 'title', label: 'Title on the ticket', value: s.title, full: false },
      { name: 'report_note', label: 'Reporting time note', value: s.report_note, full: false },
      { name: 'sign_left', label: 'Signature (left)', value: s.sign_left, full: false },
      { name: 'sign_right', label: 'Signature (right)', value: s.sign_right, full: false, help: 'The principal’s signature image from Student ID Card design is used if set' },
      { type: 'html', html: '<div class="ex-ch">' + chk('photo', 'Student photo') + chk('barcode', 'Barcode of the hall ticket no.') + chk('father', 'Father’s name') + chk('room', 'Room / hall of each paper') + chk('marks', 'Maximum marks of each paper') + '</div>' },
      { type: 'html', html: '<div class="ex-ch">' + chk('fee_hold', '<b>Hold the hall ticket if fees are due</b> (the office can release one by one)') + '</div>' },
      { name: 'fee_min', label: 'Hold only if due is more than (₹)', type: 'number', min: 0, value: s.fee_min, full: false },
      { name: 'due_upto', label: 'Fees due', type: 'select', options: '<option value="exam">up to the first paper</option><option value="today"' + (s.due_upto === 'today' ? ' selected' : '') + '>up to today</option>', full: false },
      { name: 'instructions', label: 'Instructions (one per line)', type: 'textarea', value: x ? x.instructions : INSTR },
      { type: 'html', html: '<div class="ex-ch"><label><input type="checkbox" name="published" value="1"' + (x && x.published ? ' checked' : '') + '> <b>Publish to parents</b> – they see the timetable and can download the hall ticket (unless held)</label></div>' }
    ], 'Save').then(function (v) {
      if (!v) return;
      v['classes[]'] = picked.slice();   // INV.ask keeps only the last value of a repeated name
      ewtPost(BASE + '/save', Object.assign(v, { id: x ? x.id : '' })).then(function (j) { if (j.error) { U.notify.error(j.error); return edit(x); } U.notify.success(j.message); setTimeout(function () { location.href = x ? location.href : BASE + '/schedule?exam=' + j.id; }, 500); });
    });
    setTimeout(function () {
      var t = document.getElementById('ivf_instructions'); if (t) t.rows = 6;
      document.querySelectorAll('.ex-cls input').forEach(function (i) { i.onchange = function () { picked = [].map.call(document.querySelectorAll('.ex-cls input:checked'), function (x) { return x.value; }); }; });
    }, 50);
  }
  document.getElementById('exList').addEventListener('click', function (e) {
    var b = e.target.closest('[data-e]'); if (b) edit(EX[+b.dataset.e]);
    var d = e.target.closest('[data-d]'); if (d) { var x = EX[+d.dataset.d]; U.confirm({ title: 'Delete ' + x.name + '?', text: 'Its papers and hall ticket records go too.', danger: true, confirmText: 'Delete' }).then(function (ok) { if (ok) ewtPost(BASE + '/' + x.id + '/delete', {}).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 400); }); }); }
  });
  document.getElementById('bAdd').onclick = function () { edit(null); };
  draw();
})();
</script>
<?= $this->endSection() ?>
