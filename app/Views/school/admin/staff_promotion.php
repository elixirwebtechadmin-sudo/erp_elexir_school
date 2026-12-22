<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
[hidden]{display:none!important}
.fl{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.fl label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
#sTable .ewt-dt-tools,#hTable .ewt-dt-tools{flex-wrap:wrap}
.spf{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px}@media(max-width:520px){.spf{grid-template-columns:1fr}}.spf>*{min-width:0}.spf .full{grid-column:1/-1}.spf input,.spf select,.spf textarea{max-width:100%;min-width:0}
.now{grid-column:1/-1;font-size:12.5px;padding:10px 12px;border-radius:12px;background:var(--surface-2)}
.kinds{display:flex;gap:6px;flex-wrap:wrap}.kinds label{position:relative;cursor:pointer}.kinds input{position:absolute;opacity:0}.kinds span{display:inline-block;padding:7px 12px;border-radius:10px;border:1.5px solid var(--line);font-weight:700;font-size:12.5px}
.kinds input:checked+span{background:var(--school);border-color:var(--school);color:#fff}.kinds input:focus-visible+span{outline:2px solid var(--school);outline-offset:2px}
.sk{font-size:11px;font-weight:800;padding:2px 9px;border-radius:99px;white-space:nowrap}.sk.Promotion{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}.sk.Increment{background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue)}
.sk.Transfer{background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}.sk.Demotion{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
.chg{font-size:12.5px}.chg s{color:var(--muted)}
</style>
<section class="page-head">
  <div><h1>Staff promotion</h1><p>Record a promotion, increment, transfer to another department or demotion with the date it takes effect. The staff member’s designation, department and staff type change, and the history is kept. <?= (int) $totals['n'] ?> changes recorded, <?= (int) $totals['yr'] ?> this academic year.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/config/class-teachers', 'attr') ?>" title="Copy class teachers (and subject teachers) into the next session">Class teachers for next session</a></div>
</section>
<section class="card">
  <div class="card-head" style="margin-bottom:6px"><h2>Staff<small>current post</small></h2></div>
  <div class="fl" id="sFilters">
    <label>Type<select id="fC" class="dd"><option value="">All</option><option>Teaching</option><option>Non-Teaching</option></select></label>
    <label>Designation<select id="fD" class="dd"><option value="">All</option><?php foreach ($designations as $d): ?><option><?= esc($d) ?></option><?php endforeach ?></select></label>
  </div>
  <div id="sTable"></div>
</section>
<section class="card" style="margin-top:16px">
  <div class="card-head" style="margin-bottom:6px"><h2>History<small>newest first; the latest change of a person can be undone</small></h2></div>
  <div class="fl" id="hFilters"><label>Kind<select id="fK" class="dd"><option value="">All</option><option>Promotion</option><option>Increment</option><option>Transfer</option><option>Demotion</option></select></label>
    <label>Person<select id="fU" class="dd"><option value="">Everyone</option></select></label></div>
  <div id="hTable"></div>
</section>
<datalist id="dlDes"><?php foreach ($designations as $d): ?><option value="<?= esc($d, 'attr') ?>"><?php endforeach ?></datalist>
<datalist id="dlDep"><?php foreach ($departments as $d): ?><option value="<?= esc($d, 'attr') ?>"><?php endforeach ?><option value="Primary"><option value="Secondary"><option value="Administration"><option value="Accounts"><option value="Transport"></datalist>
<div class="modal" id="spModal" role="dialog" aria-modal="true" aria-labelledby="spT">
  <form class="sheet" id="spForm" style="max-width:600px" novalidate>
    <div class="sheet-head"><h2 id="spT">Promote</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="spf">
      <div class="now" id="spNow"></div>
      <div class="field full"><label>Kind of change</label><div class="kinds"><?php foreach (['Promotion', 'Increment', 'Transfer', 'Demotion'] as $i => $k): ?><label><input type="radio" name="kind" value="<?= $k ?>"<?= $i ? '' : ' checked' ?>><span><?= $k ?></span></label><?php endforeach ?></div></div>
      <div class="field"><label for="spOn">Takes effect from</label><input type="date" id="spOn" required></div>
      <div class="field"><label for="spPay">New pay (₹ a month, optional)</label><input type="number" id="spPay" min="0" step="1" placeholder="e.g. 42000"></div>
      <div class="field"><label for="spDes">New designation</label><input id="spDes" list="dlDes" maxlength="60" placeholder="e.g. PGT"></div>
      <div class="field"><label for="spDep">Department</label><input id="spDep" list="dlDep" maxlength="60"></div>
      <div class="field"><label for="spCat">Staff type</label><select id="spCat"><option>Teaching</option><option>Non-Teaching</option></select></div>
      <div class="field full"><label for="spNote">Note (optional)</label><input id="spNote" maxlength="255" placeholder="e.g. Board approval no. 14/2027"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="spBtn">Save</button></div>
  </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/staff-promotion/') ?>;
  var dmy = function (d) { return d ? new Date(d + 'T00:00').toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : ''; };
  var people = {};
  var st = new U.DataTable('#sTable', { title: 'Staff posts', filename: 'staff-posts', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#sFilters'), searchPlaceholder: 'Name, code, designation…',
    server: { url: base + 'staff', params: function () { return { category: $('#fC').value, designation: $('#fD').value }; } },
    columns: [
      { key: 'name', label: 'Staff', primary: true, render: function (r) { people[r.id] = r.name; return '<b>' + esc(r.name) + '</b><div class="small muted">' + esc([r.employee_code, r.role].filter(Boolean).join(' · ')) + '</div>'; }, exportValue: function (r) { return r.name; } },
      { key: 'designation', label: 'Designation', render: function (r) { return esc(r.designation || '—') + (r.department ? '<div class="small muted">' + esc(r.department) + '</div>' : ''); } },
      { key: 'staff_category', label: 'Type', sortable: false, hideOnMobile: true, render: function (r) { return esc(r.staff_category || '—'); } },
      { key: 'doj', label: 'Joined', hideOnMobile: true, render: function (r) { return dmy(r.doj) || '<span class="muted">—</span>'; } },
      { key: 'last_on', label: 'Last change', render: function (r) { return r.last_on ? dmy(r.last_on) + '<div class="small muted">' + r.changes + ' change' + (+r.changes === 1 ? '' : 's') + '</div>' : '<span class="muted">—</span>'; } },
      { key: 'act', label: '', sortable: false, export: false, render: function () { return '<button type="button" class="btn btn-ghost" data-action="promote" style="min-height:32px;padding:0 12px;font-size:12.5px">Promote / change</button>'; } }
    ] });
  st.on('load', function () { var f = $('#fU'), v = f.value; f.innerHTML = '<option value="">Everyone</option>' + Object.keys(people).sort(function (a, b) { return people[a] > people[b] ? 1 : -1; }).map(function (id) { return '<option value="' + id + '">' + esc(people[id]) + '</option>'; }).join(''); f.value = v; });
  var ht = new U.DataTable('#hTable', { title: 'Staff promotions', filename: 'staff-promotions', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#hFilters'), searchPlaceholder: 'Name, designation or note…', emptyText: 'No changes recorded yet.',
    server: { url: base + 'history', params: function () { return { kind: $('#fK').value, user: $('#fU').value }; } },
    columns: [
      { key: 'effective_on', label: 'From', render: function (r) { return '<b>' + dmy(r.effective_on) + '</b>'; }, exportValue: function (r) { return r.effective_on; } },
      { key: 'name', label: 'Staff', render: function (r) { return esc(r.name) + '<div class="small muted">' + esc(r.employee_code || '') + '</div>'; } },
      { key: 'kind', label: 'Kind', sortable: false, render: function (r) { return '<span class="sk ' + r.kind + '">' + r.kind + '</span>'; } },
      { key: 'to_designation', label: 'Change', sortable: false, render: function (r) { var bits = [];
          if (r.from_designation !== r.to_designation) bits.push('<s>' + esc(r.from_designation || '—') + '</s> → <b>' + esc(r.to_designation || '—') + '</b>');
          if (r.from_department !== r.to_department) bits.push('Dept: <s>' + esc(r.from_department || '—') + '</s> → ' + esc(r.to_department || '—'));
          if (r.from_category !== r.to_category) bits.push(esc(r.to_category || ''));
          if (+r.pay) bits.push('Pay ₹' + (+r.pay).toLocaleString('en-IN') + '/month');
          return '<div class="chg">' + (bits.join('<br>') || '—') + (r.note ? '<div class="small muted">' + esc(r.note) + '</div>' : '') + '</div>'; } },
      { key: 'by_name', label: 'By', sortable: false, hideOnMobile: true, render: function (r) { return esc(r.by_name || ''); } },
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return +r.latest ? '<button type="button" class="linkbtn" data-action="undo">Undo</button>' : ''; } }
    ] });
  $('#fC').onchange = $('#fD').onchange = function () { st.page = 1; st.reload(); };
  $('#fK').onchange = $('#fU').onchange = function () { ht.page = 1; ht.reload(); };
  [st, ht].forEach(function (t) { var bar = t.el ? t.el.querySelector('.ewt-dt-tools') : null; });
  var cur = null, f = $('#spForm');
  st.on('action', function (e) { var r = e.row; cur = r; f.reset();
    $('#spT').textContent = 'Promote / change · ' + r.name; $('#spNow').innerHTML = 'Now: <b>' + esc(r.designation || 'no designation') + '</b>' + (r.department ? ' · ' + esc(r.department) : '') + (r.staff_category ? ' · ' + esc(r.staff_category) : '');
    $('#spOn').value = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10); $('#spDes').value = r.designation || ''; $('#spDep').value = r.department || ''; $('#spCat').value = r.staff_category || 'Teaching';
    openModal('spModal'); setTimeout(function () { $('#spDes').select(); }, 80); });
  f.addEventListener('submit', function (e) { e.preventDefault(); if (!$('#spOn').value) { U.notify.error('Choose the date it takes effect.'); return; }
    $('#spBtn').disabled = true;
    ewtPost(base + 'save', { user_id: cur.id, kind: f.querySelector('input[name=kind]:checked').value, effective_on: $('#spOn').value, pay: $('#spPay').value, designation: $('#spDes').value, department: $('#spDep').value, category: $('#spCat').value, note: $('#spNote').value })
      .then(function (j) { $('#spBtn').disabled = false; if (j.error) { U.notify.error(j.error); return; } document.getElementById('spModal').classList.remove('open'); U.notify.success(j.message); st.reload(); ht.reload(); }); });
  ht.on('action', function (e) { if (e.action !== 'undo') return; var r = e.row;
    U.confirm({ title: 'Undo ' + r.name + '’s ' + r.kind.toLowerCase() + '?', text: 'Their designation, department and staff type go back to what they were before, and this record is removed.', danger: true, confirmText: 'Undo' }).then(function (y) { if (!y) return;
      ewtPost(base + 'undo/' + r.id, {}).then(function (j) { if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); st.reload(); ht.reload(); }); }); });
  document.querySelectorAll('.ewt-dt-tools').forEach(function (bar, i) { var t = i === 0 ? st : ht, x = document.createElement('button'); x.type = 'button'; x.className = 'ewt-dt-tool'; x.textContent = 'Excel'; x.onclick = function () { t.exportCSV(); }; bar.insertBefore(x, bar.firstChild); });
})();
</script>
<?= $this->endSection() ?>
