<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $s = $settings; ?>
<style>
.rs{display:grid;gap:16px;grid-template-columns:minmax(0,1fr)}.rs-c{min-width:0}
.rs-c{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:14px}
.rs-c h2{margin:0 0 4px;font-size:16px}.rs-c>p{margin:0 0 10px;font-size:13px;color:var(--muted)}
.rs-t{overflow-x:auto}.rs-t table{border-collapse:collapse;width:100%;font-size:13px;min-width:720px}
.rs-t th,.rs-t td{padding:6px 8px;border-bottom:1px solid var(--line);text-align:left}.rs-t th{font-size:11.5px;color:var(--muted);background:var(--surface-2)}
.rs-t input,.rs-t select,.rs-c .in{min-height:38px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;font-size:13px;color:var(--ink)}
.rs-t input[type=number]{width:80px}.rs-t input[type=checkbox],.rs-c input[type=checkbox]{width:17px;height:17px;min-height:0}
.rs-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,230px),1fr));gap:10px 14px}.rs-g label.l{display:block;font-size:12.5px;font-weight:700;margin-bottom:4px}.rs-g .in{width:100%}
.chips{display:flex;flex-wrap:wrap;gap:6px}.chips label{display:inline-flex;gap:6px;align-items:center;border:1px solid var(--line);border-radius:99px;padding:5px 11px;font-size:13px;cursor:pointer}
.chips label:has(input:checked){border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 9%,transparent);font-weight:700}
.two{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:16px}@media (max-width:900px){.two{grid-template-columns:minmax(0,1fr)}}
</style>
<section class="page-head">
  <div><h1>Report card setup</h1><p>Which exams make each term, the grade scale, and how the report card looks. A term’s subject total adds the marks of its exams (e.g. Periodic Test 10 + Notebook 5 + Enrichment 5 + Half Yearly 80 = 100); if every exam of a term has a weight, marks are scaled to those weights instead.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/exams', 'attr') ?>"><?= ic('plus') ?>Add exam</a></div>
</section>
<div class="rs">
  <section class="rs-c"><h2>Exams</h2><p>Monthly tests go on monthly report cards; term exams on the term and annual report cards. Lock marks when they are final; publish results so parents see them.</p>
    <div class="rs-t"><table><thead><tr><th>Exam</th><th>Kind</th><th>Term</th><th>Weight %</th><th>Default max</th><th>Marks locked</th><th>Results to parents</th></tr></thead><tbody id="exRows"></tbody></table></div>
    <?php if (! $exams): ?><div class="iv-empty">No exams this session. <a href="<?= esc($base . '/exams', 'attr') ?>">Add exams</a> first.</div><?php endif ?>
  </section>
  <div class="two">
    <section class="rs-c"><h2>Terms</h2><p>Dates are used for attendance on the report card. Annual weight: how much each term counts in the annual result.</p>
      <div class="rs-t"><table style="min-width:0"><thead><tr><th>Name</th><th>From</th><th>To</th><th>Annual weight %</th><th></th></tr></thead><tbody id="tRows"></tbody></table></div>
      <button type="button" class="btn btn-ghost" id="tAdd" style="margin-top:8px"><?= ic('plus') ?>Add term</button>
    </section>
    <section class="rs-c"><h2>Report card</h2>
      <div class="rs-g">
        <div><label class="l" for="sT">Title</label><input class="in" id="sT" value="<?= esc($s['title'], 'attr') ?>"></div>
        <div><label class="l" for="sP">Pass % in each subject</label><input class="in" id="sP" type="number" min="0" max="100" value="<?= esc((string) $s['pass_pct'], 'attr') ?>"></div>
        <div><label class="l" for="sRp">Result when passed</label><input class="in" id="sRp" value="<?= esc($s['result_pass'], 'attr') ?>"></div>
        <div><label class="l" for="sRf">Result when below pass %</label><input class="in" id="sRf" value="<?= esc($s['result_fail'], 'attr') ?>"></div>
        <?php for ($i = 0; $i < 3; $i++): ?><div><label class="l" for="sg<?= $i ?>">Signature <?= $i + 1 ?></label><input class="in" id="sg<?= $i ?>" data-sign value="<?= esc($s['signs'][$i] ?? '', 'attr') ?>"></div><?php endfor ?>
      </div>
      <div class="chips" style="margin-top:12px"><label><input type="checkbox" id="sRank"<?= $s['show_rank'] ? ' checked' : '' ?>> Show rank in class</label><label><input type="checkbox" id="sPts"<?= $s['show_points'] ? ' checked' : '' ?>> Show grade points</label></div>
      <p class="iv-small iv-muted" style="margin:12px 0 4px">Grades only (no marks) for:</p>
      <div class="chips" id="sGo"><?php foreach ($classes as $c): ?><label><input type="checkbox" value="<?= $c['id'] ?>"<?= in_array((int) $c['id'], array_map('intval', (array) $s['grades_only']), true) ? ' checked' : '' ?>> <?= esc($c['name']) ?></label><?php endforeach ?></div>
      <p class="iv-small iv-muted" style="margin:12px 0 4px">Parents can open the report card of:</p>
      <div class="chips" id="sPub"></div>
      <div class="iv-acts" style="justify-content:flex-end;margin-top:12px"><button type="button" class="btn btn-brand" id="sSave">Save settings</button></div>
    </section>
  </div>
  <div class="two">
    <section class="rs-c"><h2>Grades (scholastic)</h2><p>From this % up. Default is the CBSE 8-point scale.</p>
      <div class="rs-t"><table style="min-width:0"><thead><tr><th>From %</th><th>Grade</th><th>Point</th><th>Remark</th><th></th></tr></thead><tbody id="gRows"></tbody></table></div>
      <div class="iv-acts" style="justify-content:space-between;margin-top:8px"><button type="button" class="btn btn-ghost" data-add="g"><?= ic('plus') ?>Add grade</button><button type="button" class="btn btn-brand" data-save="scholastic">Save grades</button></div>
    </section>
    <section class="rs-c"><h2>Grades (co-scholastic)</h2><p>Given for subjects of type “co-scholastic” (Configuration → Subjects).</p>
      <div class="rs-t"><table style="min-width:0"><thead><tr><th>Grade</th><th>Remark</th><th></th></tr></thead><tbody id="cRows"></tbody></table></div>
      <div class="iv-acts" style="justify-content:space-between;margin-top:8px"><button type="button" class="btn btn-ghost" data-add="c"><?= ic('plus') ?>Add grade</button><button type="button" class="btn btn-brand" data-save="co">Save grades</button></div>
    </section>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/exams/report-setup') ?>, EX = <?= $J($exams) ?>, S = <?= $J($settings) ?>, G = <?= $J($scale) ?>, C = <?= $J($coScale) ?>, $ = function (x) { return document.querySelector(x); };
  var done = function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); };
  function termOpts(v, blank) { return (blank ? '<option value="">—</option>' : '') + S.terms.map(function (t) { return '<option value="' + t.no + '"' + (+v === +t.no ? ' selected' : '') + '>' + esc(t.name) + '</option>'; }).join(''); }
  $('#exRows').innerHTML = EX.map(function (x) {
    return '<tr data-id="' + x.id + '"><td><b>' + esc(x.name) + '</b>' + (x.starts_on ? '<div class="iv-small iv-muted">' + INV.date(x.starts_on) + '</div>' : '') + '</td>' +
      '<td><select data-k="kind"><option value="term">Term exam</option><option value="monthly"' + (x.kind === 'monthly' ? ' selected' : '') + '>Monthly test</option></select></td>' +
      '<td><select data-k="term">' + termOpts(x.term, x.kind === 'monthly') + '</select></td>' +
      '<td><input type="number" min="0" max="100" data-k="weight" value="' + (x.weight != null ? x.weight : '') + '" placeholder="—"></td>' +
      '<td><input type="number" min="1" data-k="max" value="' + (+x.max) + '"></td>' +
      '<td><input type="checkbox" data-k="locked"' + (x.locked ? ' checked' : '') + ' aria-label="Locked"></td><td><input type="checkbox" data-k="published"' + (x.published ? ' checked' : '') + ' aria-label="Published"></td></tr>';
  }).join('');
  $('#exRows').addEventListener('change', function (e) {
    var tr = e.target.closest('tr'), v = { id: tr.dataset.id };
    if (e.target.dataset.k === 'kind') { var ts = tr.querySelector('[data-k=term]'); ts.innerHTML = termOpts(e.target.value === 'monthly' ? '' : (ts.value || 1), e.target.value === 'monthly'); }
    tr.querySelectorAll('[data-k]').forEach(function (i) { v[i.dataset.k] = i.type === 'checkbox' ? (i.checked ? 1 : '') : i.value; });
    ewtPost(BASE + '/exam', v).then(done);
  });
  /* terms */
  function tRow(t) { return '<tr><td><input data-t="name" value="' + esc(t.name) + '" style="width:110px"></td><td><input type="date" data-t="from" value="' + esc(t.from || '') + '"></td><td><input type="date" data-t="to" value="' + esc(t.to || '') + '"></td><td><input type="number" min="0" max="100" data-t="w" value="' + (S.weights[t.no] != null ? S.weights[t.no] : '') + '"></td><td><button type="button" class="btn btn-ghost" data-tdel style="padding:5px 9px">✕</button></td></tr>'; }
  $('#tRows').innerHTML = S.terms.map(tRow).join('');
  $('#tAdd').onclick = function () { $('#tRows').insertAdjacentHTML('beforeend', tRow({ no: 0, name: 'Term ' + ($('#tRows').children.length + 1), from: '', to: '' })); pub(); };
  $('#tRows').addEventListener('click', function (e) { if (e.target.closest('[data-tdel]') && $('#tRows').children.length > 1) { e.target.closest('tr').remove(); pub(); } });
  function pub() {
    var n = $('#tRows').children.length, h = '';
    for (var i = 1; i <= n; i++) h += '<label><input type="checkbox" value="t' + i + '"' + (S.published.indexOf('t' + i) >= 0 ? ' checked' : '') + '> ' + esc($('#tRows').children[i - 1].querySelector('[data-t=name]').value) + '</label>';
    $('#sPub').innerHTML = h + '<label><input type="checkbox" value="final"' + (S.published.indexOf('final') >= 0 ? ' checked' : '') + '> Annual</label>';
  }
  pub(); $('#tRows').addEventListener('input', function (e) { if (e.target.dataset.t === 'name') pub(); });
  $('#sSave').onclick = function () {
    var terms = [], w = {};
    [].forEach.call($('#tRows').children, function (tr, i) { terms.push({ name: tr.querySelector('[data-t=name]').value, from: tr.querySelector('[data-t=from]').value, to: tr.querySelector('[data-t=to]').value }); w['weights[' + (i + 1) + ']'] = tr.querySelector('[data-t=w]').value; });
    var d = Object.assign({ terms: JSON.stringify(terms), title: $('#sT').value, pass_pct: $('#sP').value, result_pass: $('#sRp').value, result_fail: $('#sRf').value, show_rank: $('#sRank').checked ? 1 : '', show_points: $('#sPts').checked ? 1 : '',
      'signs[]': [].map.call(document.querySelectorAll('[data-sign]'), function (i) { return i.value; }), 'grades_only[]': [].map.call(document.querySelectorAll('#sGo input:checked'), function (i) { return i.value; }),
      'published[]': [].map.call(document.querySelectorAll('#sPub input:checked'), function (i) { return i.value; }) }, w);
    ewtPost(BASE + '/settings', d).then(function (j) { done(j); if (j.ok) setTimeout(function () { location.reload(); }, 600); });
  };
  /* grade scales */
  function gRow(g) { return '<tr><td><input type="number" min="0" max="100" step="0.01" data-g="min_pct" value="' + (g.min_pct != null ? +g.min_pct : '') + '"></td><td><input data-g="grade" value="' + esc(g.grade || '') + '" style="width:60px"></td><td><input type="number" step="0.1" data-g="point" value="' + (g.point != null ? g.point : '') + '"></td><td><input data-g="remark" value="' + esc(g.remark || '') + '"></td><td><button type="button" class="btn btn-ghost" data-gdel style="padding:5px 9px">✕</button></td></tr>'; }
  function cRow(g) { return '<tr><td><input data-g="grade" value="' + esc(g.grade || '') + '" style="width:60px"></td><td><input data-g="remark" value="' + esc(g.remark || '') + '"></td><td><button type="button" class="btn btn-ghost" data-gdel style="padding:5px 9px">✕</button></td></tr>'; }
  $('#gRows').innerHTML = G.map(gRow).join(''); $('#cRows').innerHTML = C.map(cRow).join('');
  document.querySelector('.rs').addEventListener('click', function (e) {
    var b = e.target.closest('[data-gdel]'); if (b) b.closest('tr').remove();
    var a = e.target.closest('[data-add]'); if (a) (a.dataset.add === 'g' ? $('#gRows') : $('#cRows')).insertAdjacentHTML('beforeend', a.dataset.add === 'g' ? gRow({}) : cRow({}));
    var sv = e.target.closest('[data-save]');
    if (sv) {
      var rows = [].map.call((sv.dataset.save === 'co' ? $('#cRows') : $('#gRows')).children, function (tr) { var o = {}; tr.querySelectorAll('[data-g]').forEach(function (i) { o[i.dataset.g] = i.value; }); return o; });
      ewtPost(BASE + '/scale', { kind: sv.dataset.save, rows: JSON.stringify(rows) }).then(done);
    }
  });
})();
</script>
<?= $this->endSection() ?>
