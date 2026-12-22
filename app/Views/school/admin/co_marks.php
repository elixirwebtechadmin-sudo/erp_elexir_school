<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.mg{overflow:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface);max-height:72vh}
.mg table{border-collapse:separate;border-spacing:0;font-size:13px;min-width:100%}
.mg th,.mg td{padding:5px 6px;border-bottom:1px solid var(--line);text-align:center;white-space:nowrap;vertical-align:middle}
.mg thead th{position:sticky;top:0;background:var(--surface-2);z-index:2;font-size:12px}
.mg th:first-child,.mg td:first-child{position:sticky;left:0;background:var(--surface);z-index:1;text-align:left;min-width:170px;padding-left:10px}
.mg thead th:first-child{z-index:3;background:var(--surface-2)}
.mg td:first-child small{display:block;color:var(--muted);font-size:11px}
.mg select,.mg input{min-height:34px;border-radius:8px;border:1.5px solid var(--line);background:var(--surface);font:inherit;font-size:13px;color:var(--ink);padding:0 4px}
.mg select{width:58px;font-weight:700}.mg input.n{width:54px;text-align:center}.mg input.rm{width:260px}
.mg .chg{background:color-mix(in srgb,var(--c-blue) 10%,var(--surface))}
.mg .hint{display:block;font-size:10.5px;color:var(--muted);font-weight:400}
.mg thead select{width:58px;min-height:28px;font-size:11px}
.mg-save{position:sticky;bottom:10px;display:flex;justify-content:flex-end;margin-top:10px}.mg-save .btn{box-shadow:0 6px 20px rgba(0,0,0,.18)}
</style>
<section class="page-head">
  <div><h1>Co-scholastic &amp; remarks</h1><p>Grades for co-scholastic subjects (art, sports, discipline…), the class teacher’s remark, height and weight, per term. Attendance comes from daily attendance between the term dates; type a number only to override it. “Annual” remarks print on the annual report card.</p></div>
</section>
<div class="hr-bar">
  <select id="fTerm" aria-label="Term"><?php foreach ($terms as $t): ?><option value="<?= (int) $t['no'] ?>"<?= (int) $t['no'] === $term ? ' selected' : '' ?>><?= esc($t['name']) ?></option><?php endforeach ?><option value="0"<?= $term === 0 ? ' selected' : '' ?>>Annual (remark only)</option></select>
  <select id="fSec" aria-label="Class"><option value="">— Class —</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>"<?= (int) $s['id'] === $section ? ' selected' : '' ?>><?= esc($s['label']) ?></option><?php endforeach ?></select>
</div>
<div class="mg" id="cGrid"><div class="iv-empty" style="border:0">Choose the class.</div></div>
<div class="mg-save" id="cSave" hidden><button type="button" class="btn btn-brand" id="bSave">Save</button></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/exams/co') ?>, SC = <?= $J(array_column($coScale, 'grade')) ?>, $ = function (s) { return document.querySelector(s); }, D, dirty = false;
  function opts(v) { return '<option value=""></option>' + SC.map(function (g) { return '<option' + (g === v ? ' selected' : '') + '>' + esc(g) + '</option>'; }).join(''); }
  function load() {
    var u = new URL(location.href); u.searchParams.set('term', $('#fTerm').value); u.searchParams.set('section', $('#fSec').value); history.replaceState(null, '', u);
    if (!$('#fSec').value) return;
    fetch(BASE + '/data?term=' + $('#fTerm').value + '&section=' + $('#fSec').value, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) return U.notify.error(j.error); D = j; dirty = false; draw();
    });
  }
  function draw() {
    var annual = $('#fTerm').value === '0', subs = annual ? [] : D.subjects;
    if (!D.students.length) { $('#cGrid').innerHTML = '<div class="iv-empty" style="border:0">No students.</div>'; $('#cSave').hidden = true; return; }
    $('#cGrid').innerHTML = '<table><thead><tr><th>Student</th>' + subs.map(function (s) { return '<th>' + esc(s.short) + '<span class="hint"><select data-fill="' + s.id + '" aria-label="Fill all ' + esc(s.name) + '"><option value="">all…</option>' + SC.map(function (g) { return '<option>' + esc(g) + '</option>'; }).join('') + '</select></span></th>'; }).join('') +
      (annual ? '' : '<th>Present<span class="hint">auto</span></th><th>Working days<span class="hint">auto</span></th><th>Height</th><th>Weight</th>') + '<th style="text-align:left">Remark</th></tr></thead><tbody>' +
      D.students.map(function (st) {
        return '<tr data-e="' + st.id + '"><td><b>' + esc(st.name) + '</b><small>' + (st.roll ? 'Roll ' + esc(st.roll) : '') + '</small></td>' +
          subs.map(function (s) { return '<td><select data-g="' + s.id + '" aria-label="' + esc(st.name + ' ' + s.name) + '">' + opts(st.grades[s.id] || '') + '</select></td>'; }).join('') +
          (annual ? '' : '<td><input class="n" data-k="att_present" value="' + (st.att_present != null ? st.att_present : '') + '" placeholder="' + st.att[0] + '" inputmode="numeric" aria-label="Present days"></td>' +
          '<td><input class="n" data-k="att_total" value="' + (st.att_total != null ? st.att_total : '') + '" placeholder="' + st.att[1] + '" inputmode="numeric" aria-label="Working days"></td>' +
          '<td><input class="n" data-k="height" value="' + esc(st.height || '') + '" placeholder="cm" aria-label="Height"></td><td><input class="n" data-k="weight" value="' + esc(st.weight || '') + '" placeholder="kg" aria-label="Weight"></td>') +
          '<td><input class="rm" data-k="remark" value="' + esc(st.remark || '') + '" maxlength="500" aria-label="Remark"></td></tr>';
      }).join('') + '</tbody></table>' + (annual || subs.length ? '' : '<p class="iv-small iv-muted" style="padding:8px 12px">No co-scholastic subjects for this class. Add subjects of type “Co-scholastic” in Configuration → Subjects and assign them to the class.</p>');
    $('#cSave').hidden = false;
  }
  $('#cGrid').addEventListener('change', function (e) {
    var f = e.target.dataset.fill;
    if (f !== undefined) { if (e.target.value) document.querySelectorAll('select[data-g="' + f + '"]').forEach(function (s) { if (!s.value) { s.value = e.target.value; s.classList.add('chg'); } }); e.target.value = ''; }
    else e.target.classList.add('chg');
    dirty = true;
  });
  $('#cGrid').addEventListener('input', function (e) { e.target.classList.add('chg'); dirty = true; });
  $('#bSave').onclick = function () {
    var rows = {};
    document.querySelectorAll('#cGrid tr[data-e]').forEach(function (tr) {
      if (!tr.querySelector('.chg')) return;
      var r = { grades: {} };
      tr.querySelectorAll('[data-g]').forEach(function (s) { r.grades[s.dataset.g] = s.value; });
      tr.querySelectorAll('[data-k]').forEach(function (i) { r[i.dataset.k] = i.value.trim(); });
      rows[tr.dataset.e] = r;
    });
    if (!Object.keys(rows).length) return U.notify.info ? U.notify.info('Nothing changed.') : U.notify.success('Nothing changed.');
    var b = this; b.disabled = true;
    ewtPost(BASE + '/save', { term: $('#fTerm').value, section: $('#fSec').value, rows: JSON.stringify(rows) }).then(function (j) { b.disabled = false; if (j.error) return U.notify.error(j.error); U.notify.success(j.message); load(); })
      .catch(function () { b.disabled = false; U.notify.error('Could not save.'); });
  };
  function change() { if (dirty) U.confirm({ title: 'Leave without saving?', text: 'Changes will be lost.', confirmText: 'Leave' }).then(function (ok) { if (ok) load(); }); else load(); }
  $('#fTerm').onchange = change; $('#fSec').onchange = change;
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  load();
})();
</script>
<?= $this->endSection() ?>
