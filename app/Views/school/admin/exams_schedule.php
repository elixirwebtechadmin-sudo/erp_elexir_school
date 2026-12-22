<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select,.hr-bar input{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.cl-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}.cl-tabs button{border:1.5px solid var(--line);background:var(--surface);border-radius:99px;padding:7px 13px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;color:inherit}
.cl-tabs button.on{background:var(--brand,#7a4f00);border-color:var(--brand,#7a4f00);color:#fff}.cl-tabs small{font-weight:600;opacity:.75;margin-left:4px}
.sc{overflow-x:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface)}
.sc table{border-collapse:collapse;width:100%;min-width:820px;font-size:13px}
.sc th,.sc td{padding:7px 8px;border-bottom:1px solid var(--line);text-align:left}.sc th{background:var(--surface-2);font-size:12px;color:var(--muted)}
.sc input{min-height:38px;border-radius:9px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;font-size:13px;color:var(--ink);width:100%}
.sc input[type=checkbox]{width:18px!important;height:18px!important;min-height:0!important}
.sc tr.off td:not(:first-child){opacity:.45}
.sc .day{font-size:11.5px;color:var(--muted)}
.tools{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:12px;margin-bottom:12px;display:flex;gap:10px;flex-wrap:wrap;align-items:end;font-size:13px}
.tools .field{margin:0}.tools input{min-height:40px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;color:var(--ink)}
.copy{display:flex;gap:6px;flex-wrap:wrap;align-items:center;font-size:13px}.copy label{display:inline-flex;gap:5px;align-items:center;border:1px solid var(--line);border-radius:99px;padding:4px 10px;margin:0;cursor:pointer}
.copy input{width:15px!important;height:15px!important;min-height:0!important;margin:0!important}
</style>
<section class="page-head">
  <div><h1>Assign subject &amp; date</h1><p>For each class, the date and time of every paper. Use “Fill dates” for one paper a day, and “Same dates for” to copy to other classes with the same subjects.</p></div>
  <?php if ($exam): ?><div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/exams/timetable?exam=' . $exam['id'], 'attr') ?>">View timetable</a><a class="btn btn-ghost" href="<?= esc($base . '/exams/tickets?exam=' . $exam['id'], 'attr') ?>">Hall tickets</a></div><?php endif ?>
</section>
<div class="hr-bar"><select id="fExam" aria-label="Exam"><option value="">— Choose exam —</option><?php foreach ($exams as $x): ?><option value="<?= $x['id'] ?>"<?= $exam && $exam['id'] === $x['id'] ? ' selected' : '' ?>><?= esc($x['name']) ?></option><?php endforeach ?></select><a class="btn btn-ghost" href="<?= esc($base . '/exams', 'attr') ?>"><?= ic('plus') ?>Add exam</a></div>
<?php if (! $exam): ?><div class="iv-empty">Choose the exam.</div><?php else: ?>
<div class="cl-tabs" id="clTabs"><?php foreach ($exam['classes'] as $c): ?><button type="button" data-c="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></button><?php endforeach ?></div>
<div class="tools">
  <div class="field"><label for="tFrom" class="iv-small">Fill dates from</label><input type="date" id="tFrom"></div>
  <label class="iv-chk" style="align-self:center"><input type="checkbox" id="tGap"> a day gap between papers</label>
  <div class="field"><label for="tS" class="iv-small">Start</label><input type="time" id="tS" value="09:00"></div>
  <div class="field"><label for="tE" class="iv-small">End</label><input type="time" id="tE" value="12:00"></div>
  <div class="field"><label for="tM" class="iv-small">Max marks</label><input type="number" id="tM" min="0" style="width:90px" placeholder="e.g. 80"></div>
  <button type="button" class="btn btn-ghost" id="tFill">Fill ticked rows</button>
</div>
<div class="sc" id="scGrid"></div>
<div class="iv-acts" style="justify-content:space-between;margin-top:12px;align-items:center">
  <div class="copy" id="scCopy"></div>
  <button type="button" class="btn btn-brand" id="scSave">Save papers</button>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/exams') ?>, EXAM = <?= $J($exam) ?>, CUR = <?= (int) $cls ?>, $ = function (s) { return document.querySelector(s); }, ALL = [];
  $('#fExam').onchange = function () { location.href = BASE + '/schedule?exam=' + this.value; };
  if (!EXAM) return;
  var dayName = function (d) { return d ? new Date(d + 'T00:00').toLocaleDateString('en-IN', { weekday: 'short' }) : ''; };
  function row(s, p) {
    p = p || {};
    return '<tr data-s="' + s.id + '"' + (p.date ? '' : ' class="off"') + '><td><input type="checkbox" data-k="on"' + (p.date ? ' checked' : '') + ' aria-label="' + esc(s.name) + '"></td><td><b>' + esc(s.name) + '</b></td>' +
      '<td><input type="date" data-k="date" value="' + esc(p.date || '') + '"><div class="day">' + dayName(p.date) + '</div></td><td><input type="time" data-k="start" value="' + esc(p.start || '') + '"></td><td><input type="time" data-k="end" value="' + esc(p.end || '') + '"></td>' +
      '<td><input type="number" min="0" data-k="max_marks" value="' + (p.max_marks != null ? p.max_marks : '') + '" style="width:80px"></td><td><input data-k="room" value="' + esc(p.room || '') + '" placeholder="Hall / room"></td><td><input data-k="note" value="' + esc(p.note || '') + '" placeholder="e.g. Practical"></td></tr>';
  }
  function load(c) {
    CUR = +c; document.querySelectorAll('#clTabs button').forEach(function (b) { b.classList.toggle('on', +b.dataset.c === CUR); });
    var u = new URL(location.href); u.searchParams.set('class', CUR); history.replaceState(null, '', u);
    fetch(BASE + '/schedule/data?exam=' + EXAM.id + '&class=' + CUR, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) return U.notify.error(j.error);
      ALL = j.all;
      $('#scGrid').innerHTML = '<table><thead><tr><th></th><th>Subject</th><th>Date</th><th>Start</th><th>End</th><th>Max marks</th><th>Room</th><th>Note</th></tr></thead><tbody>' + j.subjects.map(function (s) { return row(s, s.paper); }).join('') +
        '</tbody></table><div style="padding:10px"><select id="scAdd" aria-label="Add another subject" style="min-height:40px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;color:var(--ink)"><option value="">+ Add another subject…</option>' + ALL.map(function (s) { return '<option value="' + s.id + '">' + esc(s.name) + '</option>'; }).join('') + '</select></div>';
      $('#scAdd').onchange = function () { var s = ALL.filter(function (x) { return String(x.id) === this.value; }, this)[0]; if (s && !document.querySelector('tr[data-s="' + s.id + '"]')) $('#scGrid tbody').insertAdjacentHTML('beforeend', row(s, null)); this.value = ''; };
      $('#scCopy').innerHTML = EXAM.classes.length > 1 ? '<span>Same dates for:</span>' + EXAM.classes.filter(function (c) { return c.id !== CUR; }).map(function (c) { return '<label><input type="checkbox" value="' + c.id + '"> ' + esc(c.name) + '</label>'; }).join('') : '';
    });
  }
  $('#scGrid') && $('#scGrid').addEventListener('change', function (e) {
    var tr = e.target.closest('tr'); if (!tr) return;
    if (e.target.dataset.k === 'date') { tr.querySelector('.day').textContent = dayName(e.target.value); if (e.target.value) { tr.querySelector('[data-k=on]').checked = true; tr.classList.remove('off'); } }
    if (e.target.dataset.k === 'on') tr.classList.toggle('off', !e.target.checked);
  });
  $('#tFill').onclick = function () {
    var from = $('#tFrom').value, gap = $('#tGap').checked, d = from ? new Date(from + 'T00:00') : null;
    document.querySelectorAll('#scGrid tbody tr').forEach(function (tr) {
      if (!tr.querySelector('[data-k=on]').checked) return;
      if (d) { while (d.getDay() === 0) d.setDate(d.getDate() + 1); var iso = new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); tr.querySelector('[data-k=date]').value = iso; tr.querySelector('.day').textContent = dayName(iso); d.setDate(d.getDate() + (gap ? 2 : 1)); }
      if ($('#tS').value) tr.querySelector('[data-k=start]').value = $('#tS').value;
      if ($('#tE').value) tr.querySelector('[data-k=end]').value = $('#tE').value;
      if ($('#tM').value) tr.querySelector('[data-k=max_marks]').value = $('#tM').value;
    });
    if (!document.querySelector('#scGrid [data-k=on]:checked')) U.notify.info('Tick the subjects that have a paper first.');
  };
  $('#scSave').onclick = function () {
    var papers = [], miss = [];
    document.querySelectorAll('#scGrid tbody tr').forEach(function (tr) {
      if (!tr.querySelector('[data-k=on]').checked) return;
      var p = { subject_id: tr.dataset.s }; ['date', 'start', 'end', 'max_marks', 'room', 'note'].forEach(function (k) { p[k] = tr.querySelector('[data-k=' + k + ']').value; });
      if (!p.date) miss.push(tr.querySelector('b').textContent); else papers.push(p);
    });
    if (miss.length) return U.notify.error('Give a date for: ' + miss.join(', '));
    var copy = [].map.call(document.querySelectorAll('#scCopy input:checked'), function (i) { return i.value; });
    var go = function () { ewtPost(BASE + '/schedule/save', { exam: EXAM.id, class: CUR, papers: JSON.stringify(papers), 'copy[]': copy }).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(CUR); }); };
    copy.length ? U.confirm({ title: 'Same dates for ' + copy.length + ' more class(es)?', text: 'Their papers of these subjects get the same date and time. Other subjects of theirs are not changed.', confirmText: 'Save' }).then(function (ok) { if (ok) go(); }) : go();
  };
  document.getElementById('clTabs').addEventListener('click', function (e) { var b = e.target.closest('[data-c]'); if (b) load(b.dataset.c); });
  if (EXAM.classes.length) load(CUR && EXAM.classes.some(function (c) { return c.id === CUR; }) ? CUR : EXAM.classes[0].id); else $('#scGrid').innerHTML = '<div class="iv-empty">This exam has no classes. Edit it in Exams.</div>';
})();
</script>
<?= $this->endSection() ?>
