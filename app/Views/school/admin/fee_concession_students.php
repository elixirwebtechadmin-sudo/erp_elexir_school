<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.csel{min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.csel.yes{border-color:var(--c-green);background:color-mix(in srgb,var(--c-green) 10%,var(--surface))}
.csel:disabled{opacity:.5}
.saving{opacity:.5;pointer-events:none}
</style>
<section class="page-head">
  <div><h1>Student concession</h1><p>Turn concession on for a student and choose the type. It saves straight away and their bill is updated. Months already paid are not changed.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/concession-types', 'attr') ?>">Concession types</a><a class="btn btn-ghost" href="<?= esc($base . '/fees/concession-report', 'attr') ?>">Concession report</a></div>
</section>
<section class="card blue">
  <?php if (! $types): ?><p class="small" style="padding:10px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,transparent)">Add <a class="linkbtn" href="<?= esc($base . '/fees/concession-types', 'attr') ?>">concession types</a> first, then choose them here.</p><?php endif ?>
  <div id="filters" style="display:flex;gap:10px;flex-wrap:wrap">
    <div class="field" style="min-width:150px"><select id="fCls" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:150px"><select id="fOn" aria-label="Concession"><option value="">Everyone</option><option value="1">Concession: Yes</option><option value="0">Concession: No</option></select></div>
  </div>
  <div id="csTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, types = <?= json_encode($types) ?>;
  var url = <?= json_encode($base . '/fees/student/') ?>, csrfName = <?= json_encode(csrf_token()) ?>, csrf = <?= json_encode(csrf_hash()) ?>;
  var sn = function (r) { return (dt.page - 1) * dt.size + (dt._serverRows || []).indexOf(r) + 1; };
  var txt = function (k, label) { return { key: k, label: label, render: function (r) { return r[k] ? esc(r[k]) : '<span class="muted">—</span>'; }, exportValue: function (r) { return r[k] || ''; } }; };
  var dt = new U.DataTable('#csTable', { title: 'Student concession', filename: 'student-concession', pageSize: 50, pageSizes: [25, 50, 100, 200], toolbar: $('#filters'),
    searchPlaceholder: 'Search name, admission no., father, phone…',
    server: { url: <?= json_encode($base . '/fees/concession/list') ?>, params: function () { return { class: $('#fCls').value, on: $('#fOn').value }; } },
    columns: [
      { key: 'sn', label: '#', sortable: false, render: function (r) { return '<span class="muted">' + sn(r) + '</span>'; }, exportValue: sn },
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<a class="linkbtn" href="' + url + r.id + '"><b>' + esc(r.name) + '</b></a>'; }, exportValue: function (r) { return r.name; } },
      { key: 'class_name', label: 'Class', render: function (r) { return '<span class="nowrap">' + esc(r.class_name + ' - ' + r.section) + '</span>'; }, exportValue: function (r) { return r.class_name + '-' + r.section; } },
      txt('admission_no', 'Adm. no.'), txt('father_name', 'Father'),
      { key: 'father_phone', label: 'Father’s number', hideOnMobile: true, sortable: false, render: function (r) { return r.father_phone ? esc(r.father_phone) : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.father_phone || ''; } },
      { key: 'concession_on', label: 'Concession', sortable: false, render: function (r) {
          return '<select class="csel' + (+r.concession_on ? ' yes' : '') + '" data-on="' + r.id + '" aria-label="Concession for ' + esc(r.name) + '"><option value="0">No</option><option value="1"' + (+r.concession_on ? ' selected' : '') + '>Yes</option></select>'; },
        exportValue: function (r) { return +r.concession_on ? 'Yes' : 'No'; } },
      { key: 'type_name', label: 'Concession type', sortable: false, render: function (r) {
          var o = '<option value="">— Choose —</option>' + types.map(function (t) { return '<option value="' + t.id + '"' + (+t.id === +r.concession_type_id ? ' selected' : '') + '>' + esc(t.name) + '</option>'; }).join('');
          return '<select class="csel" data-type="' + r.id + '" aria-label="Concession type for ' + esc(r.name) + '"' + (+r.concession_on ? '' : ' disabled') + '>' + o + '</select>'; },
        exportValue: function (r) { return r.type_name || ''; } }
    ] });
  $('#fCls').onchange = $('#fOn').onchange = function () { dt.reload(); };
  var save = function (id, data, el) {
    var fd = new FormData(); fd.append(csrfName, csrf); for (var k in data) fd.append(k, data[k]);
    var row = el.closest('tr'); if (row) row.classList.add('saving');
    return fetch(url + id + '/options', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (j) { csrf = j.csrf || csrf; if (row) row.classList.remove('saving'); if (j.error) { U.notify.error(j.error); return false; } U.notify.success(j.message); return true; })
      .catch(function () { if (row) row.classList.remove('saving'); U.notify.error('Not saved. Check your connection and try again.'); return false; });
  };
  document.addEventListener('change', function (e) {
    var s = e.target;
    if (s.dataset.on) {
      var on = s.value === '1', ts = document.querySelector('[data-type="' + s.dataset.on + '"]');
      s.classList.toggle('yes', on); if (ts) ts.disabled = !on;
      var data = { concession_on: on ? 1 : 0 };
      if (on && ts && !ts.value && types.length === 1) { ts.value = types[0].id; }
      if (on && ts && ts.value) data.concession_type_id = ts.value;
      save(s.dataset.on, data, s).then(function () { if (on && ts && !ts.value) { ts.focus(); U.notify.info('Now choose the concession type.'); } });
    } else if (s.dataset.type) {
      save(s.dataset.type, { concession_type_id: s.value }, s);
    }
  });
})();
</script>
<?= $this->endSection() ?>
