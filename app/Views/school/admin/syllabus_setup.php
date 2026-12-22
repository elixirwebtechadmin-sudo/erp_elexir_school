<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.sy{display:grid;grid-template-columns:minmax(0,280px) minmax(0,1fr);gap:16px;align-items:start}
@media (max-width:900px){.sy{grid-template-columns:minmax(0,1fr)}}
.sy-side{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:12px;display:grid;gap:10px}
.sy-side select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);width:100%}
.sy-subs{display:grid;gap:6px}
.sy-sub{display:flex;justify-content:space-between;gap:8px;align-items:center;border:1.5px solid var(--line);border-radius:12px;padding:9px 11px;background:var(--surface);cursor:pointer;font:inherit;color:inherit;text-align:left;width:100%}
.sy-sub b{font-size:14px}.sy-sub small{color:var(--muted);font-size:12px;white-space:nowrap}
.sy-sub.on{border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 8%,var(--surface))}
.sy-sub.empty small{color:var(--c-orange)}
.sy-main{display:grid;gap:14px;min-width:0}
.sy-add{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:14px;display:grid;gap:12px}
.sy-add h2{margin:0;font-size:16px}
.sy-row{display:grid;grid-template-columns:minmax(0,1fr) 190px;gap:12px}
@media (max-width:640px){.sy-row{grid-template-columns:minmax(0,1fr)}}
.sy-add .field{margin:0}
.sy-split{display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:13px}
.sy-split select,.sy-split input{min-height:38px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);padding:0 8px;font:inherit;color:var(--ink)}
.sy-split input{width:70px}
.sy-prev{display:flex;gap:6px;flex-wrap:wrap;align-items:center;min-height:30px}
.sy-prev .ls-chip b{color:var(--muted);margin-right:4px;font-size:11px}
.sy-ch{border:1.5px solid var(--line);border-radius:16px;background:var(--surface);padding:12px 14px;display:grid;grid-template-columns:36px minmax(0,1fr) auto;gap:10px;align-items:start}
.sy-ch .no{width:32px;height:32px;border-radius:10px;background:var(--surface-2);display:grid;place-items:center;font-weight:800}
.sy-ch h3{margin:2px 0 4px;font-size:15px}.sy-ch .meta{font-size:12px;color:var(--muted);margin-bottom:6px}
.sy-ch .iv-acts .btn{padding:6px 10px}
@media (max-width:640px){.sy-ch{grid-template-columns:30px minmax(0,1fr)}.sy-ch .iv-acts{grid-column:1/-1}}
.sy-head{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center}
.sy-head h2{margin:0;font-size:17px}
</style>
<section class="page-head">
  <div><h1>Syllabus</h1><p>Chapters and their topics for each class and subject. Type the chapter, then its topics in one box separated by a comma, | , ; or one per line — the separator is found automatically.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/syllabus/progress', 'attr') ?>"><?= ic('chart') ?>Progress</a></div>
</section>
<div class="sy">
  <aside class="sy-side">
    <label class="iv-small" for="syClass"><b>Class</b></label>
    <select id="syClass"><option value="">— Choose class —</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"<?= $c['id'] === $cls ? ' selected' : '' ?>>Class <?= esc($c['name']) ?></option><?php endforeach ?></select>
    <div class="sy-subs" id="sySubs"><div class="iv-small iv-muted">Choose a class to see its subjects.</div></div>
  </aside>
  <div class="sy-main" id="syMain"><div class="iv-empty">Choose a class and a subject.</div></div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<?= view('school/admin/_lesson') ?>
<script>
(function () {
  var BASE = <?= $J($base) ?>, CAN = <?= $canEdit ? 'true' : 'false' ?>, SEPS = <?= $J($seps) ?>, SESSIONS = <?= $J($sessions) ?>, SUBJECTS = <?= $J($subjects) ?>, CLASSES = <?= $J(array_map(static fn ($c) => ['id' => $c['id'], 'name' => $c['name']], $classes)) ?>;
  var esc = INV.esc, clsS = document.getElementById('syClass'), cur = { cls: <?= (int) $cls ?>, sub: <?= (int) $sub ?>, subs: [], chapters: [] }, editing = null;
  var get = function (u) { return fetch(BASE + u, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); };
  /* ---- same splitting rules as the server */
  function detect(t) { t = t.replace(/\r/g, '').trim(); if (t.indexOf('\n') >= 0) return '\n'; var o = ['|', ';', ' / ', ',']; for (var i = 0; i < o.length; i++) if (t.indexOf(o[i]) >= 0) return o[i]; return '\n'; }
  function split(t, sep, custom) {
    t = String(t || '').replace(/\r/g, '');
    var s = { comma: ',', pipe: '|', semi: ';', slash: '/', line: '\n' }[sep] || (sep === 'custom' && custom ? custom : detect(t)), out = [], low = [];
    t.split(s).forEach(function (x) { x = x.replace(/\s+/g, ' ').replace(/^[\s\-•*·.]+|[\s\-•*·.]+$/g, '').replace(/^\d+[.)]\s*/, ''); if (x && low.indexOf(x.toLowerCase()) < 0) { out.push(x.slice(0, 250)); low.push(x.toLowerCase()); } });
    return { list: out, sep: s };
  }
  var SEPNAME = { ',': 'comma', '|': '| bar', ';': 'semicolon', ' / ': 'slash', '/': 'slash', '\n': 'new line' };
  function sepSel(id) { return '<select id="' + id + '">' + Object.keys(SEPS).map(function (k) { return '<option value="' + k + '">' + esc(SEPS[k]) + '</option>'; }).join('') + '</select><input id="' + id + 'C" placeholder="e.g. #" maxlength="5" hidden aria-label="My separator">'; }
  function preview(text, sep, custom, el) {
    var r = split(text, sep, custom);
    el.innerHTML = r.list.length ? '<span class="iv-small iv-muted">' + r.list.length + ' topic' + (r.list.length === 1 ? '' : 's') + (sep === 'auto' && r.list.length > 1 ? ' · split by ' + (SEPNAME[r.sep] || r.sep) : '') + ':</span>' + r.list.map(function (t, i) { return '<span class="ls-chip"><b>' + (i + 1) + '</b>' + esc(t) + '</span>'; }).join('') : '<span class="iv-small iv-muted">Topics will show here as you type.</span>';
  }
  /* ---- subjects of the class */
  function loadSubs() {
    cur.cls = +clsS.value; url();
    if (!cur.cls) { document.getElementById('sySubs').innerHTML = '<div class="iv-small iv-muted">Choose a class to see its subjects.</div>'; document.getElementById('syMain').innerHTML = '<div class="iv-empty">Choose a class and a subject.</div>'; return; }
    get('/syllabus/subjects?class=' + cur.cls).then(function (j) {
      cur.subs = j.subjects;
      if (!cur.subs.some(function (s) { return s.id === cur.sub; })) cur.sub = cur.subs.length ? cur.subs[0].id : 0;
      drawSubs(); loadChapters();
    });
  }
  function drawSubs() {
    document.getElementById('sySubs').innerHTML = cur.subs.length ? cur.subs.map(function (s) {
      return '<button type="button" class="sy-sub' + (s.id === cur.sub ? ' on' : '') + (s.chapters ? '' : ' empty') + '" data-sub="' + s.id + '"><b>' + esc(s.name) + '</b><small>' + (s.chapters ? s.chapters + ' ch · ' + s.topics + ' topics' : 'not added') + '</small></button>';
    }).join('') : '<div class="iv-small iv-muted">No subjects for this class. Add them in Configuration → Subjects.</div>';
  }
  function url() { var u = new URL(location.href); cur.cls ? u.searchParams.set('class', cur.cls) : u.searchParams.delete('class'); cur.sub ? u.searchParams.set('subject', cur.sub) : u.searchParams.delete('subject'); history.replaceState(null, '', u); }
  function subName() { var s = cur.subs.filter(function (x) { return x.id === cur.sub; })[0]; return s ? s.name : ''; }
  function clsName() { return clsS.options[clsS.selectedIndex].text; }
  /* ---- chapters */
  function loadChapters() {
    url(); editing = null;
    var M = document.getElementById('syMain');
    if (!cur.sub) { M.innerHTML = '<div class="iv-empty">Choose a subject.</div>'; return; }
    get('/syllabus/data?class=' + cur.cls + '&subject=' + cur.sub).then(function (j) { cur.chapters = j.chapters; drawMain(); });
  }
  function form(c) {
    return '<section class="sy-add" id="syForm"><h2>' + (c ? 'Edit chapter ' + (cur.chapters.indexOf(c) + 1) : 'Add a chapter') + '</h2>' +
      '<div class="sy-row"><div class="field"><label for="fName">Chapter name</label><input id="fName" maxlength="200" value="' + esc(c ? c.name : '') + '" placeholder="e.g. Chapter 3 – Fractions"></div>' +
      '<div class="field"><label for="fTarget">Finish by <span class="iv-muted iv-small">(optional)</span></label><input type="date" id="fTarget" value="' + esc(c && c.target_date || '') + '"></div></div>' +
      '<div class="field"><label for="fTopics">Topics</label><textarea id="fTopics" rows="3" placeholder="Like fractions, Unlike fractions, Adding fractions | or one topic per line">' + esc(c ? c.topics.map(function (t) { return t.name; }).join(', ') : '') + '</textarea></div>' +
      '<div class="sy-split"><span>Split topics by</span>' + sepSel('fSep') + '</div><div class="sy-prev" id="fPrev"></div>' +
      (c && c.taught ? '<div class="iv-small iv-muted">Taught in ' + c.taught + ' period(s). Topics you keep (same name) stay marked as taught; topics you remove lose that record.</div>' : '') +
      '<div class="iv-acts" style="justify-content:flex-end">' + (c ? '<button type="button" class="btn btn-ghost" id="fCancel">Cancel</button>' : '') + '<button type="button" class="btn btn-brand" id="fSave">' + (c ? 'Save chapter' : 'Add chapter') + '</button></div></section>';
  }
  function drawMain() {
    var M = document.getElementById('syMain'), chs = cur.chapters, nt = chs.reduce(function (a, c) { return a + c.topics.length; }, 0);
    var head = '<div class="sy-head"><h2>' + esc(clsName()) + ' · ' + esc(subName()) + ' <span class="iv-muted iv-small">' + chs.length + ' chapter' + (chs.length === 1 ? '' : 's') + ', ' + nt + ' topics</span></h2>' +
      (CAN ? '<div class="iv-acts"><button type="button" class="btn btn-ghost" id="bBulk">Add many chapters</button><button type="button" class="btn btn-ghost" id="bCopy">Copy from…</button></div>' : '') + '</div>';
    var list = chs.length ? chs.map(function (c, i) {
      return '<article class="sy-ch" data-id="' + c.id + '"><span class="no">' + (i + 1) + '</span><div style="min-width:0"><h3>' + esc(c.name) + '</h3><div class="meta">' + c.topics.length + ' topic' + (c.topics.length === 1 ? '' : 's') +
        (c.target_date ? ' · finish by ' + INV.date(c.target_date) : '') + (c.taught ? ' · taught in ' + c.taught + ' period' + (c.taught === 1 ? '' : 's') : '') + '</div>' +
        '<div class="ls-chips">' + c.topics.map(function (t) { return '<span class="ls-chip">' + esc(t.name) + '</span>'; }).join('') + '</div></div>' +
        (CAN ? '<div class="iv-acts"><button type="button" class="btn btn-ghost" data-up aria-label="Move up"' + (i ? '' : ' disabled') + '>↑</button><button type="button" class="btn btn-ghost" data-down aria-label="Move down"' + (i < chs.length - 1 ? '' : ' disabled') + '>↓</button><button type="button" class="btn btn-ghost" data-edit>Edit</button><button type="button" class="btn btn-ghost" data-del style="color:var(--c-red)">Delete</button></div>' : '') + '</article>';
    }).join('') : '<div class="iv-empty">No chapters yet for this subject.' + (CAN ? ' Add the first one above, or use “Add many chapters”.' : '') + '</div>';
    M.innerHTML = head + (CAN ? form(editing) : '') + '<div class="ls-list">' + list + '</div>';
    if (CAN) wireForm();
  }
  function wireForm() {
    var t = document.getElementById('fTopics'), s = document.getElementById('fSep'), c = document.getElementById('fSepC'), p = document.getElementById('fPrev');
    var up = function () { c.hidden = s.value !== 'custom'; preview(t.value, s.value, c.value, p); };
    t.oninput = s.onchange = c.oninput = up; up();
    var cancel = document.getElementById('fCancel'); if (cancel) cancel.onclick = function () { editing = null; drawMain(); };
    document.getElementById('fSave').onclick = function () {
      var b = this, name = document.getElementById('fName').value.trim();
      if (!name) return EwtUI.notify.error('Enter the chapter name.');
      b.disabled = true;
      ewtPost(BASE + '/syllabus/save', { id: editing ? editing.id : '', class: cur.cls, subject: cur.sub, name: name, topics: t.value, sep: s.value, custom: c.value, target_date: document.getElementById('fTarget').value })
        .then(function (j) { b.disabled = false; if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); refresh(); })
        .catch(function () { b.disabled = false; EwtUI.notify.error('Could not save.'); });
    };
  }
  function refresh() { get('/syllabus/subjects?class=' + cur.cls).then(function (j) { cur.subs = j.subjects; drawSubs(); }); loadChapters(); }
  document.getElementById('syMain').addEventListener('click', function (e) {
    var a = e.target.closest('article[data-id]'), c = a ? cur.chapters.filter(function (x) { return String(x.id) === a.dataset.id; })[0] : null;
    if (c && e.target.closest('[data-edit]')) { editing = c; drawMain(); document.getElementById('syForm').scrollIntoView({ behavior: 'smooth', block: 'start' }); document.getElementById('fName').focus(); }
    if (c && (e.target.closest('[data-up]') || e.target.closest('[data-down]'))) ewtPost(BASE + '/syllabus/move', { id: c.id, dir: e.target.closest('[data-up]') ? 'up' : 'down' }).then(loadChapters);
    if (c && e.target.closest('[data-del]')) EwtUI.confirm({ title: 'Delete “' + c.name + '”?', text: 'Its ' + c.topics.length + ' topics go too.' + (c.taught ? ' It was taught in ' + c.taught + ' period(s): those diary entries stay, without the chapter.' : ''), danger: true, confirmText: 'Delete' })
      .then(function (ok) { if (ok) ewtPost(BASE + '/syllabus/delete', { id: c.id }).then(function (j) { if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); refresh(); }); });
    if (e.target.closest('#bBulk')) bulk();
    if (e.target.closest('#bCopy')) copy();
  });
  function bulk() {
    var html = '<p class="iv-small iv-muted" style="margin:0">One chapter per line: the chapter name, a colon, then its topics. Example:<br><code>Fractions: Like fractions, Unlike fractions, Adding fractions</code><br><code>Decimals: Place value | Comparing | Rounding</code></p>' +
      '<textarea id="ivf_text" name="text" rows="8" style="width:100%" placeholder="Chapter: topic, topic, topic"></textarea><div class="sy-split"><span>Split topics by</span>' + sepSel('bSep') + '</div><div class="ls-list" id="bPrev" style="max-height:220px;overflow:auto"></div>';
    var pr = INV.ask('Add many chapters · ' + clsName() + ' · ' + subName(), [{ type: 'html', html: html }], 'Add chapters');
    setTimeout(function () {
      var t = document.getElementById('ivf_text'), s = document.getElementById('bSep'), c = document.getElementById('bSepC'), p = document.getElementById('bPrev');
      s.name = 'sep'; c.name = 'custom';
      var up = function () {
        c.hidden = s.value !== 'custom';
        var lines = t.value.split(/\n/).map(function (l) { return l.trim(); }).filter(Boolean);
        p.innerHTML = lines.slice(0, 40).map(function (l, i) {
          var l2 = l.replace(/^(?:(?:chapter|ch\.?|unit|lesson)\s*\d+[a-z]?|\d+)\s*(?:[:.)]|\s[-–—])?\s+/i, ''), m = l2.split(/\s*(?::|=>)\s*|\s+[-–—]\s+/), name = m.shift() || l, tp = m.join(': '), sp = s.value === 'line' || s.value === 'auto' ? (tp.indexOf('|') >= 0 ? 'pipe' : tp.indexOf(';') >= 0 ? 'semi' : tp.indexOf(' / ') >= 0 ? 'slash' : 'comma') : s.value;
          var r = tp ? split(tp, sp, c.value).list : [];
          return '<div class="iv-small"><b>' + (i + 1) + '. ' + esc(name) + '</b> <span class="iv-muted">· ' + r.length + ' topics</span> ' + r.map(function (x) { return '<span class="ls-chip">' + esc(x) + '</span>'; }).join(' ') + '</div>';
        }).join('');
      };
      t.oninput = s.onchange = c.oninput = up; t.focus();
    }, 60);
    pr.then(function (v) { if (v) ewtPost(BASE + '/syllabus/bulk', Object.assign(v, { class: cur.cls, subject: cur.sub })).then(function (j) { if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); refresh(); }); });
  }
  function copy() {
    var o = function (l, v, f) { return l.map(function (x) { return '<option value="' + x.id + '"' + (x.id === v ? ' selected' : '') + '>' + esc(f(x)) + '</option>'; }).join(''); };
    INV.ask('Copy chapters into ' + clsName() + ' · ' + subName(), [
      { name: 'from_session', label: 'From session', type: 'select', options: o(SESSIONS, (SESSIONS[SESSIONS.map(function (x) { return +x.id; }).indexOf(<?= (int) ($session['id'] ?? 0) ?>) + 1] || SESSIONS[0] || {}).id, function (x) { return x.label; }), full: false },
      { name: 'from_class', label: 'Class', type: 'select', options: o(CLASSES, cur.cls, function (x) { return 'Class ' + x.name; }), full: false },
      { name: 'from_subject', label: 'Subject', type: 'select', options: o(SUBJECTS, cur.sub, function (x) { return x.name; }) },
      { type: 'html', html: '<p class="iv-small iv-muted" style="margin:0">Chapters and topics are added after the ones already here. Nothing is removed.</p>' }], 'Copy')
      .then(function (v) { if (v) ewtPost(BASE + '/syllabus/copy', Object.assign(v, { class: cur.cls, subject: cur.sub })).then(function (j) { if (j.error) return EwtUI.notify.error(j.error); EwtUI.notify.success(j.message); refresh(); }); });
  }
  document.getElementById('sySubs').addEventListener('click', function (e) { var b = e.target.closest('[data-sub]'); if (b) { cur.sub = +b.dataset.sub; drawSubs(); loadChapters(); } });
  clsS.onchange = loadSubs;
  if (cur.cls) loadSubs();
})();
</script>
<?= $this->endSection() ?>
