<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.mg{overflow:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface);max-height:70vh}
.mg table{border-collapse:separate;border-spacing:0;font-size:13px;min-width:100%}
.mg th,.mg td{padding:4px 6px;border-bottom:1px solid var(--line);text-align:center;white-space:nowrap}
.mg thead th{position:sticky;top:0;background:var(--surface-2);z-index:2;font-size:12px}
.mg thead tr.mx th{top:47px}
.mg th:first-child,.mg td:first-child{position:sticky;left:0;background:var(--surface);z-index:1;text-align:left;min-width:180px;padding-left:10px}
.mg thead th:first-child{z-index:3;background:var(--surface-2)}
.mg td:first-child small{display:block;color:var(--muted);font-size:11px}
.mg input{width:62px;min-height:34px;border-radius:8px;border:1.5px solid var(--line);background:var(--surface);text-align:center;font:inherit;font-weight:700;color:var(--ink);padding:0 4px}
.mg input:focus{outline:none;border-color:var(--brand,#7a4f00);box-shadow:0 0 0 2px color-mix(in srgb,var(--brand,#7a4f00) 25%,transparent)}
.mg input.chg{background:color-mix(in srgb,var(--c-blue) 10%,var(--surface))}.mg input.bad{border-color:var(--c-red);background:color-mix(in srgb,var(--c-red) 10%,var(--surface))}
.mg input.st{color:var(--c-orange)}
.mg tr.mx input{width:62px;font-weight:800;color:var(--muted)}
.mg tfoot td{background:var(--surface-2);font-size:11.5px;color:var(--muted);position:sticky;bottom:0}
.mg-save{position:sticky;bottom:10px;display:flex;justify-content:flex-end;gap:8px;margin-top:10px;align-items:center}.mg-save .btn{box-shadow:0 6px 20px rgba(0,0,0,.18)}
.mg-save span{background:var(--surface);padding:6px 10px;border-radius:10px;font-size:12.5px;color:var(--muted)}
.sb{display:inline-block;margin-top:3px;font-size:10.5px;font-weight:700;border-radius:99px;padding:1px 7px}.sb.ok{background:#DCFCE7;color:#166534}.sb.dr{background:#FEF3C7;color:#92400E}
.mg thead button{margin-top:3px;font:inherit;font-size:10.5px;font-weight:700;border-radius:8px;border:1px solid var(--line);background:var(--surface);color:var(--ink);padding:2px 7px;cursor:pointer}
.mg thead button.u{border-color:var(--c-red);color:var(--c-red)}.mg thead button.f{border-color:var(--c-green);color:var(--c-green)}
.lk{padding:10px 12px;border-radius:12px;background:#FEE2E2;color:#991B1B;font-size:13.5px;margin-bottom:10px}
</style>
<section class="page-head">
  <div><h1>Marks entry</h1><p>Choose the exam and class. Type marks; <b>AB</b> = absent (counts 0), <b>ML</b> = medical leave and <b>EX</b> = exempt (left out of the total). Enter / ↓ moves down a column. <b>Save</b> keeps a draft; <b>Final submit</b> locks a subject – only then do its marks go on report cards, and only staff allowed to unlock can open it again. Change max marks in the top row. Teachers see only the subjects assigned to them in Configuration → Subject Teachers; staff with the “Marks Entry (all subjects)” permission see every subject.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" id="bExp" href="#"><?= ic('download') ?>Download sheet</a><label class="btn btn-ghost" style="cursor:pointer"><?= ic('upload') ?>Import<input type="file" id="fImp" accept=".csv,text/csv" hidden></label><a class="btn btn-ghost" id="bAll" href="#"><?= ic('download') ?>All marks of class</a><a class="btn btn-ghost" id="bMon" href="#"><?= ic('download') ?>Monthly marks</a></div>
</section>
<div class="hr-bar">
  <select id="fExam" aria-label="Exam"><option value="">— Exam —</option><?php foreach ($exams as $x): ?><option value="<?= $x['id'] ?>"<?= (int) $x['id'] === $exam ? ' selected' : '' ?>><?= esc($x['name']) ?><?= $x['kind'] === 'monthly' ? ' (monthly)' : ($x['term'] ? ' (term ' . $x['term'] . ')' : '') ?><?= $x['locked'] ? ' 🔒' : '' ?></option><?php endforeach ?></select>
  <select id="fSec" aria-label="Class"><option value="">— Class —</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>"<?= (int) $s['id'] === $section ? ' selected' : '' ?>><?= esc($s['label']) ?></option><?php endforeach ?></select>
  <select id="fSub" aria-label="Subject"><option value="">All subjects</option></select>
</div>
<div id="mLock"></div>
<div class="mg" id="mGrid"><div class="iv-empty" style="border:0">Choose the exam and class.</div></div>
<div class="mg-save" id="mSave" hidden><span id="mChg"></span><button type="button" class="btn btn-ghost" id="bHist" style="background:var(--surface)">History</button><button type="button" class="btn btn-ghost" id="bSubmitAll" style="background:var(--surface)">Final submit all</button><button type="button" class="btn btn-brand" id="bSave">Save marks</button></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/exams/marks') ?>, $ = function (s) { return document.querySelector(s); }, D = null, dirty = false;
  function q() { return '?exam=' + $('#fExam').value + '&section=' + $('#fSec').value; }
  function load() {
    var u = new URL(location.href); u.searchParams.set('exam', $('#fExam').value); u.searchParams.set('section', $('#fSec').value); history.replaceState(null, '', u);
    $('#bExp').href = BASE + '/export' + q(); $('#bAll').href = BASE + '/consolidated?section=' + $('#fSec').value; $('#bMon').href = $('#bAll').href + '&kind=monthly';
    if (!$('#fExam').value || !$('#fSec').value) return;
    fetch(BASE + '/data' + q(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) return U.notify.error(j.error);
      D = j; dirty = false;
      var keep = $('#fSub').value;
      $('#fSub').innerHTML = '<option value="">All subjects</option>' + j.subjects.map(function (s) { return '<option value="' + s.id + '">' + esc(s.name) + '</option>'; }).join('');
      if (j.subjects.some(function (s) { return String(s.id) === keep; })) $('#fSub').value = keep;
      draw();
    });
  }
  function val(m) { if (!m) return ''; return m[1] === 'P' ? (+m[0]).toString() : m[1]; }
  function draw() {
    var j = D, subs = j.subjects.filter(function (s) { return !$('#fSub').value || String(s.id) === $('#fSub').value; }), ro = !!j.exam.locked;
    $('#mLock').innerHTML = ro ? '<div class="lk">🔒 ' + esc(j.exam.name) + ' marks are locked. Unlock in Report Card Setup to change them.</div>' : '';
    if (!subs.length) { $('#mGrid').innerHTML = '<div class="iv-empty" style="border:0">No subjects for you in this class.</div>'; $('#mSave').hidden = true; return; }
    if (!j.students.length) { $('#mGrid').innerHTML = '<div class="iv-empty" style="border:0">No students.</div>'; $('#mSave').hidden = true; return; }
    $('#mGrid').innerHTML = '<table><thead><tr><th>Student</th>' + subs.map(function (s) { var st = s.submitted ? '<span class="sb ok" title="' + esc('By ' + (s.submitted.by || '') + ' · ' + INV.when(s.submitted.at)) + '">✓ Submitted</span>' + (D.canUnlock && !ro ? '<br><button type="button" class="u" data-unlock="' + s.id + '">Unlock</button>' : '')
          : '<span class="sb dr">Draft</span>' + (s.editable && !ro ? '<br><button type="button" class="f" data-submit="' + s.id + '">Final submit</button>' : '');
        return '<th title="' + esc(s.name) + '">' + esc(s.short) + '<span style="display:block;font-weight:400;font-size:10.5px;color:' + (s.teacher ? 'var(--muted)' : 'var(--c-orange)') + '">' + (s.teacher ? esc(s.teacher) : 'no teacher') + '</span>' + st + '</th>'; }).join('') + '</tr>' +
      '<tr class="mx"><th>Max marks</th>' + subs.map(function (s) { return '<th><input data-max="' + s.id + '" value="' + (+s.max) + '"' + (ro || s.submitted || !s.editable ? ' disabled' : '') + ' aria-label="Max marks ' + esc(s.name) + '"></th>'; }).join('') + '</tr></thead><tbody>' +
      j.students.map(function (st, r) {
        return '<tr><td><b>' + esc(st.name) + '</b><small>' + (st.roll ? 'Roll ' + esc(st.roll) + ' · ' : '') + esc(st.admission_no || '') + '</small></td>' + subs.map(function (s, c) {
          var v = val(st.marks[s.id]);
          return '<td><input data-e="' + st.id + '" data-s="' + s.id + '" data-r="' + r + '" data-c="' + c + '" data-o="' + esc(v) + '" value="' + esc(v) + '" class="' + (/^[A-Z]+$/.test(v) ? 'st' : '') + '"' + (ro || s.submitted || !s.editable ? ' disabled' : '') + ' inputmode="decimal" aria-label="' + esc(st.name + ' ' + s.name) + '"></td>';
        }).join('') + '</tr>';
      }).join('') + '</tbody><tfoot><tr><td>Entered · average · highest</td>' + subs.map(function (s) { return '<td data-f="' + s.id + '"></td>'; }).join('') + '</tr></tfoot></table>';
    var mine = subs.filter(function (s) { return s.editable && !s.submitted; });
    $('#mSave').hidden = ro || (!mine.length && !D.canUnlock && !subs.some(function (s) { return s.submitted; }));
    $('#bSave').hidden = !mine.length; $('#bSubmitAll').hidden = !mine.length; stats(); count();
  }
  function maxOf(s) { var i = document.querySelector('input[data-max="' + s + '"]'); return +(i && i.value) || 0; }
  function check(i) {
    var v = i.value.trim().toUpperCase(), ok = v === '' || ['AB', 'ML', 'EX'].indexOf(v) >= 0 || (/^\d+(\.\d+)?$/.test(v) && +v <= maxOf(i.dataset.s));
    i.classList.toggle('bad', !ok); i.classList.toggle('st', /^[A-Z]+$/.test(v)); i.classList.toggle('chg', v !== i.dataset.o.toUpperCase());
  }
  function stats() {
    D.subjects.forEach(function (s) {
      var c = document.querySelector('td[data-f="' + s.id + '"]'); if (!c) return;
      var vs = [].map.call(document.querySelectorAll('input[data-s="' + s.id + '"]'), function (i) { return i.value.trim().toUpperCase(); }).filter(function (v) { return v !== ''; });
      var nums = vs.filter(function (v) { return /^\d/.test(v); }).map(Number);
      c.textContent = vs.length + '/' + D.students.length + (nums.length ? ' · ' + (nums.reduce(function (a, b) { return a + b; }, 0) / nums.length).toFixed(1) + ' · ' + Math.max.apply(null, nums) : '');
    });
  }
  function count() { var n = document.querySelectorAll('#mGrid input.chg').length; $('#mChg').textContent = n ? n + ' changed' : 'No changes'; dirty = n > 0; }
  $('#mGrid').addEventListener('input', function (e) { if (e.target.dataset.e) { check(e.target); stats(); count(); } if (e.target.dataset.max) { document.querySelectorAll('input[data-s="' + e.target.dataset.max + '"]').forEach(check); e.target.classList.add('chg'); dirty = true; } });
  $('#mGrid').addEventListener('keydown', function (e) {
    var i = e.target; if (!i.dataset.e) return;
    var r = +i.dataset.r, c = +i.dataset.c, go = null;
    if (e.key === 'Enter' || e.key === 'ArrowDown') go = [r + 1, c]; else if (e.key === 'ArrowUp') go = [r - 1, c];
    else if (e.key === 'ArrowRight' && i.selectionStart === i.value.length) go = [r, c + 1]; else if (e.key === 'ArrowLeft' && i.selectionStart === 0) go = [r, c - 1];
    if (!go) return;
    var n = document.querySelector('input[data-r="' + go[0] + '"][data-c="' + go[1] + '"]'); if (n) { e.preventDefault(); n.focus(); n.select(); }
  });
  $('#mGrid').addEventListener('focusin', function (e) { if (e.target.dataset.e) e.target.select(); });
  $('#bSave').onclick = function () {
    if (document.querySelector('#mGrid input.bad')) return U.notify.error('Some marks are more than the max marks or not a number (shown in red).');
    var marks = {}, max = {};
    document.querySelectorAll('#mGrid input.chg[data-e]').forEach(function (i) { (marks[i.dataset.e] = marks[i.dataset.e] || {})[i.dataset.s] = i.value.trim().toUpperCase(); });
    document.querySelectorAll('#mGrid input[data-max]').forEach(function (i) { max['max[' + i.dataset.max + ']'] = i.value; });
    var b = this; b.disabled = true;
    ewtPost(BASE + '/save', Object.assign({ exam: $('#fExam').value, section: $('#fSec').value, marks: JSON.stringify(marks) }, max)).then(function (j) {
      b.disabled = false; if (j.error) return U.notify.error(j.error); U.notify.success(j.message); if (j.warn) U.notify.error(j.warn); load();
    }).catch(function () { b.disabled = false; U.notify.error('Could not save.'); });
  };
  function submit(ids) {
    if (dirty) return U.notify.error('Save the changed marks first.');
    var names = D.subjects.filter(function (s) { return ids.indexOf(String(s.id)) >= 0; }).map(function (s) { return s.name; }).join(', ');
    U.confirm({ title: 'Final submit ' + names + '?', text: 'After final submit the marks cannot be changed and they go on report cards. Only staff allowed to unlock can open them again.', confirmText: 'Final submit' }).then(function (ok) {
      if (!ok) return;
      ewtPost(BASE + '/submit', { exam: $('#fExam').value, section: $('#fSec').value, 'subjects[]': ids }).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); if (j.warn) U.notify.error(j.warn); load(); });
    });
  }
  $('#mGrid').addEventListener('click', function (e) {
    var b = e.target.closest('[data-submit]'); if (b) return submit([b.dataset.submit]);
    var u = e.target.closest('[data-unlock]');
    if (u) INV.ask('Unlock submitted marks', [{ name: 'reason', label: 'Reason (kept in history)', type: 'text', required: true }], 'Unlock', true).then(function (v) {
      if (!v) return;
      ewtPost(BASE + '/unlock', { exam: $('#fExam').value, section: $('#fSec').value, subject: u.dataset.unlock, reason: v.reason }).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); });
    });
  });
  $('#bSubmitAll').onclick = function () { submit(D.subjects.filter(function (s) { return s.editable && !s.submitted; }).map(function (s) { return String(s.id); })); };
  $('#bHist').onclick = function () {
    fetch(BASE + '/history' + q(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      INV.drawer('Final submit history', $('#fExam').selectedOptions[0].text + ' · ' + $('#fSec').selectedOptions[0].text, j.rows.length ? '<div class="iv-list">' + j.rows.map(function (r) {
        return '<div style="padding:9px 0;border-bottom:1px solid var(--line)"><b style="color:' + (r.action === 'unlock' ? 'var(--c-red)' : 'var(--c-green)') + '">' + (r.action === 'unlock' ? 'Unlocked' : 'Final submitted') + '</b> · ' + esc(r.subject) +
          '<div class="iv-small iv-muted">' + esc(r.by_name || '') + ' · ' + INV.when(r.created_at) + '</div>' + (r.note ? '<div class="iv-small">' + esc(r.note) + '</div>' : '') + '</div>';
      }).join('') + '</div>' : '<div class="iv-empty">Nothing yet.</div>');
    });
  };
  $('#fImp').onchange = function () {
    var f = this.files[0]; if (!f) return; if (!$('#fExam').value || !$('#fSec').value) return U.notify.error('Choose the exam and class first.');
    var fd = new FormData(); fd.append('file', f); fd.append('exam', $('#fExam').value); fd.append('section', $('#fSec').value); this.value = '';
    ewtPost(BASE + '/import', fd).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); if (j.warn) U.notify.error(j.warn); load(); });
  };
  function change() { if (dirty) { U.confirm({ title: 'Leave without saving?', text: 'Changed marks will be lost.', confirmText: 'Leave' }).then(function (ok) { if (ok) load(); }); } else load(); }
  $('#fExam').onchange = change; $('#fSec').onchange = change; $('#fSub').onchange = function () { if (D) draw(); };
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  load();
})();
</script>
<?= $this->endSection() ?>
