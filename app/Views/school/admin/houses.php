<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.hs-bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.hs-badges{display:flex;gap:8px;flex-wrap:wrap;align-items:center;flex:1}
.hs-badge{display:inline-flex;align-items:center;gap:8px;padding:7px 12px;border-radius:12px;background:var(--surface-2);border:1px solid var(--line);font-size:13px;font-weight:600}
.hs-badge i{width:12px;height:12px;border-radius:4px}
.hs-badge b{font-size:15px}
.hs-tot{font-size:13.5px;color:var(--ink-2)}
.hs-wrap{overflow:auto;max-height:calc(100vh - 330px);min-height:240px;border:1px solid var(--line);border-radius:14px}
table.hs{width:100%;border-collapse:separate;border-spacing:0;font-size:13.5px}
table.hs th{position:sticky;top:0;z-index:2;background:var(--surface-2);text-align:left;font-size:11.5px;text-transform:uppercase;letter-spacing:.4px;color:var(--ink-2);padding:9px 10px;border-bottom:1px solid var(--line)}
table.hs td{padding:6px 10px;border-bottom:1px solid var(--line);background:var(--surface)}
table.hs tr.chg td{background:color-mix(in srgb,var(--gold) 16%,var(--surface))}
table.hs select{min-height:36px;border-radius:10px;border:1.5px solid var(--line);padding:0 10px;font:inherit;background:var(--surface);min-width:170px}
.dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px;vertical-align:0}
</style>
<section class="page-head">
  <div><h1>House assign</h1><p>Put students into houses class by class, or for the whole school. “Auto assign equally” shares them out evenly (also by class and gender); check the result, then save.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/masters#houses', 'attr') ?>"><?= ic('gear') ?>Manage houses</a></div>
</section>
<?php if (! $houses): ?>
  <div class="card empty">No houses yet. Add them in <a class="link" href="<?= esc($base . '/masters#houses', 'attr') ?>">Configuration → Student Masters → Houses</a>.</div>
<?php elseif (! $session || ! $running): ?>
  <div class="card empty">No classes are running in the current session.</div>
<?php else: ?>
<section class="card blue">
  <div class="hs-bar" style="margin-bottom:14px">
    <div class="field" style="min-width:200px"><label for="hCls">Classes</label><select id="hCls"><option value="">Select class</option><option value="all">All classes</option><?php foreach ($running as $cid => $c): ?><option value="<?= $cid ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:200px;flex:1"><label for="hFind">Find</label><input id="hFind" type="search" placeholder="Name or admission no." disabled></div>
  </div>
  <div class="hs-bar note blue" style="margin-bottom:14px">
    <div class="hs-badges">
      <span class="hs-tot"><b>Total houses:</b> <?= count($houses) ?> &nbsp;·&nbsp; <b>Total students:</b> <span id="hTotal">0</span></span>
      <?php foreach ($houses as $h): ?><span class="hs-badge"><i style="background:<?= esc($h['color'], 'attr') ?>"></i><?= esc($h['name']) ?>: <b data-count="<?= $h['id'] ?>">0</b></span><?php endforeach ?>
      <span class="hs-badge" style="opacity:.8"><i style="background:var(--line)"></i>No house: <b data-count="0">0</b></span>
    </div>
    <label style="display:flex;gap:6px;align-items:center;font-size:12.5px"><input type="checkbox" id="hOnlyNew" checked style="width:17px;height:17px;min-height:0">Only students without a house</label>
    <button type="button" class="btn btn-ghost btn-sm" id="hAuto" disabled><?= ic('magic', 'width:15px;height:15px') ?>Auto assign equally</button>
    <button type="button" class="btn btn-brand btn-sm" id="hSave" disabled><?= ic('check', 'width:15px;height:15px') ?>Save assignments</button>
  </div>
  <div class="hs-wrap"><div class="empty" id="hEmpty">Choose a class to load its students.</div>
    <table class="hs" id="hTable" hidden><thead><tr><th style="width:50px">Sl.</th><th>Admission no.</th><th>Student name</th><th>Class</th><th>Gender</th><th>House</th></tr></thead><tbody></tbody></table></div>
  <div class="small muted" style="margin-top:8px" id="hChanged">No changes</div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.getElementById(s); };
  if (!$('hCls')) return;
  var HOUSES = <?= json_encode(array_map(static fn ($h) => ['id' => (int) $h['id'], 'name' => $h['name'], 'color' => $h['color']], $houses), JSON_UNESCAPED_UNICODE) ?>;
  var dataUrl = <?= json_encode($base . '/students/houses/data') ?>, saveUrl = <?= json_encode($base . '/students/houses') ?>, tok = <?= json_encode(csrf_hash()) ?>;
  var rows = [], orig = {}, now = {}, tbody = $('hTable').tBodies[0];
  var opts = '<option value="0">Select house</option>' + HOUSES.map(function (h) { return '<option value="' + h.id + '">' + esc(h.name) + '</option>'; }).join('');
  var color = {}; HOUSES.forEach(function (h) { color[h.id] = h.color; });

  function changed() { return Object.keys(now).filter(function (id) { return now[id] !== orig[id]; }); }
  function counts() {
    var c = { 0: 0 }; HOUSES.forEach(function (h) { c[h.id] = 0; });
    rows.forEach(function (r) { c[now[r.id]] = (c[now[r.id]] || 0) + 1; });
    document.querySelectorAll('[data-count]').forEach(function (b) { b.textContent = c[b.dataset.count] || 0; });
    $('hTotal').textContent = rows.length;
    var n = changed().length; $('hChanged').innerHTML = n ? '<b>' + n + ' student' + (n === 1 ? '' : 's') + '</b> changed, not saved yet' : 'No changes';
    $('hSave').disabled = !n; $('hAuto').disabled = !rows.length; $('hFind').disabled = !rows.length;
  }
  function paint(r) {
    var tr = tbody.querySelector('tr[data-id="' + r.id + '"]'); if (!tr) return;
    var sel = tr.querySelector('select'); sel.value = now[r.id]; sel.style.borderColor = color[now[r.id]] || '';
    tr.classList.toggle('chg', now[r.id] !== orig[r.id]);
  }
  function render() {
    tbody.innerHTML = rows.map(function (r, i) {
      return '<tr data-id="' + r.id + '"><td class="muted">' + (i + 1) + '</td><td class="nowrap">' + esc(r.admission_no) + '</td><td><b>' + esc(r.name) + '</b></td><td class="nowrap">' + esc(r.class_name) + '-' + esc(r.section) + '</td><td>' + esc(r.gender) + '</td>' +
        '<td><select aria-label="House of ' + esc(r.name) + '">' + opts + '</select></td></tr>';
    }).join('');
    rows.forEach(paint);
    $('hTable').hidden = !rows.length; $('hEmpty').hidden = !!rows.length; $('hEmpty').textContent = rows.length ? '' : 'No students in this class.';
    counts();
  }
  function load() {
    var cls = $('hCls').value; if (!cls) { rows = []; render(); return; }
    $('hEmpty').hidden = false; $('hEmpty').textContent = 'Loading…'; $('hTable').hidden = true;
    fetch(dataUrl + '?class=' + cls, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); })
      .then(function (j) { rows = j.rows || []; orig = {}; now = {}; rows.forEach(function (r) { orig[r.id] = now[r.id] = +r.house_id || 0; }); render(); })
      .catch(function () { U.notify.error('Could not load students. Check your connection.'); });
  }
  var last = '';
  $('hCls').onchange = function () {
    var v = this.value, s = this;
    if (changed().length) { s.value = last; U.confirm({ title: 'Discard unsaved changes?', text: 'House changes in this list are not saved yet.', danger: true, confirmText: 'Discard' }).then(function (ok) { if (ok) { s.value = v; last = v; load(); } }); return; }
    last = v; load();
  };
  tbody.addEventListener('change', function (e) { var tr = e.target.closest('tr'); now[tr.dataset.id] = +e.target.value; paint({ id: tr.dataset.id }); counts(); });
  $('hFind').addEventListener('input', function () { var q = this.value.trim().toLowerCase(); rows.forEach(function (r) { tbody.querySelector('tr[data-id="' + r.id + '"]').hidden = q && (r.name + ' ' + r.admission_no).toLowerCase().indexOf(q) < 0; }); });

  // share students out evenly: by class, then gender, the house with the fewest students gets the next one
  $('hAuto').onclick = function () {
    var only = $('hOnlyNew').checked, c = {}; HOUSES.forEach(function (h) { c[h.id] = 0; });
    var todo = rows.filter(function (r) { return !only || !now[r.id]; });
    if (!todo.length) { U.notify.info('Every student here already has a house. Untick “Only students without a house” to share everyone out again.'); return; }
    if (only) rows.forEach(function (r) { if (now[r.id]) c[now[r.id]]++; });
    // keep balance inside each class + gender group too
    var group = {};
    todo.slice().sort(function (a, b) { return (a.class_name + a.section).localeCompare(b.class_name + b.section) || a.gender.localeCompare(b.gender) || a.roll_no - b.roll_no; })
      .forEach(function (r) {
        var g = r.class_name + '|' + r.gender; group[g] = group[g] || {}; HOUSES.forEach(function (h) { group[g][h.id] = group[g][h.id] || 0; });
        var pick = HOUSES.slice().sort(function (a, b) { return (group[g][a.id] - group[g][b.id]) || (c[a.id] - c[b.id]); })[0];
        now[r.id] = pick.id; c[pick.id]++; group[g][pick.id]++;
      });
    rows.forEach(paint); counts();
    U.notify.success(todo.length + ' students shared out. Check the list, then Save assignments.');
  };
  $('hSave').onclick = function () {
    var ids = changed(), ch = {}; ids.forEach(function (id) { ch[id] = now[id]; }); this.disabled = true;
    fetch(saveUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': tok }, body: JSON.stringify({ changes: ch }) })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j.csrf) tok = j.csrf; if (j.error) { U.notify.error(j.error); $('hSave').disabled = false; return; } U.notify.success(j.message); ids.forEach(function (id) { orig[id] = now[id]; }); rows.forEach(paint); counts(); })
      .catch(function () { U.notify.error('Could not save. Check your connection.'); $('hSave').disabled = false; });
  };
  window.addEventListener('beforeunload', function (e) { if (changed().length) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
<?= $this->endSection() ?>
