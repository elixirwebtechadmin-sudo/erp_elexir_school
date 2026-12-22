<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.mp-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.mp-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.pg-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface)}
.pg{border-collapse:separate;border-spacing:0;width:100%;font-size:13px}
.pg th,.pg td{padding:8px 10px;border-bottom:1px solid var(--line);text-align:center;white-space:nowrap}
.pg th{font-size:12px;color:var(--muted);font-weight:800;background:var(--surface-2);position:sticky;top:0}
.pg th:first-child,.pg td:first-child{text-align:left;position:sticky;left:0;background:var(--surface);z-index:1;font-weight:800}
.pg th:first-child{background:var(--surface-2);z-index:2}
.pg-c{display:inline-grid;gap:3px;min-width:74px;border:0;background:none;font:inherit;color:inherit;cursor:pointer;padding:3px;border-radius:10px}
.pg-c:hover{background:var(--surface-2)}.pg-c b{font-size:14px}.pg-c small{font-size:11px;color:var(--muted)}
.pg-bar{height:6px;border-radius:99px;background:var(--surface-2);overflow:hidden}.pg-bar i{display:block;height:100%;border-radius:99px}
.pg-sub{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:14px;display:grid;gap:10px}
.pg-sub>header{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center}.pg-sub h2{margin:0;font-size:17px}
.pg-sub .big{height:10px}
.pg-ch{display:grid;grid-template-columns:30px minmax(0,1fr) auto;gap:10px;align-items:start;border-top:1px solid var(--line);padding-top:10px}
.pg-ch .no{width:28px;height:28px;border-radius:9px;background:var(--surface-2);display:grid;place-items:center;font-weight:800;font-size:13px}
.pg-ch.done .no{background:color-mix(in srgb,var(--c-green) 18%,transparent);color:var(--c-green)}
.pg-ch h3{margin:2px 0 3px;font-size:14.5px}.pg-ch .meta{font-size:12px;color:var(--muted);margin-bottom:5px}
.pg-ch .ls-chip.on{background:color-mix(in srgb,var(--c-green) 14%,transparent);border-color:color-mix(in srgb,var(--c-green) 40%,transparent)}
@media (max-width:640px){.pg-ch{grid-template-columns:28px minmax(0,1fr)}.pg-ch>.iv-acts,.pg-ch>.pg-st{grid-column:2}}
.pg-st{display:flex;flex-direction:column;gap:6px;align-items:flex-end}
.pg-tabs{margin-bottom:14px}
</style>
<section class="page-head">
  <div><h1>Syllabus progress</h1><p>Which chapters are finished, in progress or pending for every class and subject — from what teachers fill in their periods.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/syllabus', 'attr') ?>"><?= ic('diary') ?>Syllabus setup</a></div>
</section>
<div class="iv-seg pg-tabs" role="tablist"><label><input type="radio" name="pgTab" value="all"<?= $sec ? '' : ' checked' ?>>All classes</label><label><input type="radio" name="pgTab" value="one"<?= $sec ? ' checked' : '' ?>>One class</label></div>
<div id="pgAll"></div>
<div id="pgOne" hidden>
  <div class="mp-bar">
    <select id="pSec" aria-label="Class & section"><option value="">— Choose class & section —</option><?php foreach ($classes as $c): foreach ($c['sections'] as $s): ?><option value="<?= $s['id'] ?>"<?= $s['id'] === $sec ? ' selected' : '' ?>><?= esc($s['label']) ?></option><?php endforeach; endforeach ?></select>
    <select id="pSub" aria-label="Subject"><option value="">All subjects</option></select>
    <select id="pSt" aria-label="Status"><option value="">All chapters</option><option value="done">Finished</option><option value="progress">In progress</option><option value="pending">Pending</option><option value="overdue">Past “finish by” date</option></select>
  </div>
  <div class="iv-tiles" id="pTiles"></div>
  <div class="sy-main" id="pList" style="display:grid;gap:14px"></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<?= view('school/admin/_lesson') ?>
<script>
(function () {
  var BASE = <?= $J($base) ?>, CAN = <?= $canEdit ? 'true' : 'false' ?>, esc = INV.esc, secS = document.getElementById('pSec'), subS = document.getElementById('pSub'), stS = document.getElementById('pSt'), want = <?= (int) $sub ?>, data = null;
  var get = function (u) { return fetch(BASE + u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  function col(p) { return p >= 100 ? 'var(--c-green)' : p >= 50 ? 'var(--c-blue)' : p > 0 ? 'var(--c-orange)' : 'var(--c-red)'; }
  function bar(p, cls) { return '<div class="pg-bar ' + (cls || '') + '"><i style="width:' + Math.max(p, p ? 3 : 0) + '%;background:' + col(p) + '"></i></div>'; }
  function tab() { var v = document.querySelector('input[name=pgTab]:checked').value; document.getElementById('pgAll').hidden = v !== 'all'; document.getElementById('pgOne').hidden = v !== 'one'; if (v === 'all') overview(); else one(); }
  function overview() {
    get('/syllabus/progress/overview').then(function (j) {
      var E = document.getElementById('pgAll');
      if (!j.subjects.length) return E.innerHTML = '<div class="iv-empty">No syllabus added yet. Start in <a href="' + BASE + '/syllabus">Syllabus setup</a>.</div>';
      E.innerHTML = '<div class="pg-wrap"><table class="pg"><thead><tr><th>Class</th>' + j.subjects.map(function (s) { return '<th title="' + esc(s.name) + '">' + esc(s.short) + '</th>'; }).join('') + '</tr></thead><tbody>' + j.sections.map(function (s) {
        return '<tr><td>' + esc(s.label) + '</td>' + j.subjects.map(function (x) {
          var c = (j.cells[s.id] || {})[x.id];
          if (!c) return '<td class="iv-muted">—</td>';
          return '<td><button type="button" class="pg-c" data-s="' + s.id + '" data-x="' + x.id + '" title="' + esc(s.label + ' · ' + x.name) + '"><b style="color:' + col(c.pct) + '">' + c.pct + '%</b>' + bar(c.pct) + '<small>' + c.done + '/' + c.chapters + ' ch' + (c.overdue ? ' · <span style="color:var(--c-red)">' + c.overdue + ' late</span>' : '') + '</small></button></td>';
        }).join('') + '</tr>';
      }).join('') + '</tbody></table></div><p class="iv-small iv-muted">% = topics covered. “ch” = chapters finished. “late” = chapters past their finish-by date and not finished. Tap a cell to see the chapters.</p>';
    });
  }
  function one() {
    var u = new URL(location.href); secS.value ? u.searchParams.set('section', secS.value) : u.searchParams.delete('section'); history.replaceState(null, '', u);
    if (!secS.value) { document.getElementById('pList').innerHTML = '<div class="iv-empty">Choose a class and section.</div>'; document.getElementById('pTiles').innerHTML = ''; return; }
    get('/syllabus/progress/data?section=' + secS.value).then(function (j) {
      if (j.error) return EwtUI.notify.error(j.error);
      data = j;
      var keep = subS.value || want; want = 0;
      subS.innerHTML = '<option value="">All subjects</option>' + j.subjects.map(function (s) { return '<option value="' + s.id + '">' + esc(s.name) + '</option>'; }).join('');
      if (keep && j.subjects.some(function (s) { return String(s.id) === String(keep); })) subS.value = keep;
      draw();
    });
  }
  function draw() {
    var j = data, subs = j.subjects.filter(function (s) { return !subS.value || String(s.id) === subS.value; }), st = stS.value, T = { chapters: 0, done: 0, progress: 0, pending: 0, overdue: 0 };
    subs.forEach(function (s) { Object.keys(T).forEach(function (k) { T[k] += s.sum[k]; }); });
    document.getElementById('pTiles').innerHTML = '<div class="iv-tile"><small>Chapters</small><b>' + T.chapters + '</b></div><div class="iv-tile"><small>Finished</small><b style="color:var(--c-green)">' + T.done + '</b></div>' +
      '<div class="iv-tile"><small>In progress</small><b style="color:var(--c-blue)">' + T.progress + '</b></div><div class="iv-tile"><small>Pending</small><b style="color:var(--c-orange)">' + T.pending + '</b></div><div class="iv-tile' + (T.overdue ? ' warn' : '') + '"><small>Past finish-by date</small><b>' + T.overdue + '</b></div>';
    var L = document.getElementById('pList');
    if (!subs.length) return L.innerHTML = '<div class="iv-empty">No subjects with a syllabus for this class.</div>';
    var none = subs.filter(function (s) { return !s.chapters.length; }); subs = subs.filter(function (s) { return s.chapters.length; });
    L.innerHTML = (subs.length ? '' : '<div class="iv-empty">No syllabus added yet for this class.</div>') + subs.map(function (s) {
      var chs = s.chapters.filter(function (c) { return !st || (st === 'overdue' ? c.overdue : c.status === st); });
      return '<section class="pg-sub"><header><h2>' + esc(s.name) + '</h2><span class="iv-small"><b>' + s.sum.done + ' of ' + s.sum.chapters + '</b> chapters finished · <b>' + s.sum.topic_pct + '%</b> topics covered</span></header>' + bar(s.sum.topic_pct, 'big') +
        (s.chapters.length ? '' : '<div class="iv-small iv-muted">No chapters added. <a href="' + BASE + '/syllabus?class=' + j.section.class_id + '&subject=' + s.id + '">Add the syllabus</a></div>') +
        chs.map(function (c) {
          var i = s.chapters.indexOf(c) + 1, pill = c.status === 'done' ? '<span class="pill green">✓ Finished ' + LESSON.d2(c.done_on) + '</span>' : c.status === 'progress' ? '<span class="pill blue">In progress · ' + c.covered + '/' + c.topics.length + ' topics</span>' : '<span class="pill orange">Pending</span>';
          return '<div class="pg-ch ' + c.status + '"><span class="no">' + (c.status === 'done' ? '✓' : i) + '</span><div style="min-width:0"><h3>' + esc(c.name) + '</h3><div class="meta">' +
            [c.periods ? c.periods + ' period' + (c.periods === 1 ? '' : 's') + ' taught' : 'not taught yet', c.last ? 'last ' + LESSON.d2(c.last) : '', c.target_date ? '<span style="' + (c.overdue ? 'color:var(--c-red);font-weight:700' : '') + '">finish by ' + INV.date(c.target_date) + (c.overdue ? ' — late' : '') + '</span>' : ''].filter(Boolean).join(' · ') + '</div>' +
            '<div class="ls-chips">' + c.topics.map(function (t) { return '<span class="ls-chip' + (t.first || c.status === 'done' ? ' on' : '') + '" title="' + (t.first ? 'Taught ' + INV.date(t.first) : 'Not taught yet') + '">' + (t.first ? '✓ ' : '') + esc(t.name) + '</span>'; }).join('') + '</div></div>' +
            '<div class="pg-st">' + pill + (CAN ? '<button type="button" class="btn btn-ghost" style="padding:6px 10px;font-size:12.5px" data-mark="' + c.id + '" data-v="' + (c.status === 'done' ? 0 : 1) + '">' + (c.status === 'done' ? 'Mark not finished' : 'Mark finished') + '</button>' : '') + '</div></div>';
        }).join('') + (s.chapters.length && !chs.length ? '<div class="iv-small iv-muted">No chapters with this status.</div>' : '') + '</section>';
    }).join('') + (none.length ? '<div class="iv-small iv-muted">No syllabus yet: ' + none.map(function (s) { return '<a href="' + BASE + '/syllabus?class=' + j.section.class_id + '&subject=' + s.id + '">' + esc(s.name) + '</a>'; }).join(', ') + '</div>' : '');
  }
  document.getElementById('pList').addEventListener('click', function (e) {
    var b = e.target.closest('[data-mark]'); if (!b) return;
    var go = function (date) { ewtPost(BASE + '/syllabus/progress/mark', { section: secS.value, chapter: b.dataset.mark, done: b.dataset.v, date: date || '' }).then(function (j) { if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); one(); }); };
    if (b.dataset.v === '1') INV.ask('Mark chapter finished', [{ name: 'date', label: 'Finished on', type: 'date', value: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10) }], 'Mark finished').then(function (v) { if (v) go(v.date); });
    else go();
  });
  document.getElementById('pgAll').addEventListener('click', function (e) {
    var b = e.target.closest('[data-s]'); if (!b) return;
    secS.value = b.dataset.s; want = +b.dataset.x; subS.value = ''; document.querySelector('input[name=pgTab][value=one]').checked = true; tab();
  });
  document.querySelectorAll('input[name=pgTab]').forEach(function (r) { r.onchange = tab; });
  secS.onchange = function () { subS.value = ''; one(); }; subS.onchange = draw; stS.onchange = draw;
  tab();
})();
</script>
<?= $this->endSection() ?>
