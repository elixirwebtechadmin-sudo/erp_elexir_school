<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $cnt = static fn ($t, $k = 'n') => (int) ($counts[$t][$k] ?? 0); ?>
<style>
[hidden]{display:none!important}
.sc-kp{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}@media(max-width:640px){.sc-kp{grid-template-columns:minmax(0,1fr)}}
.sc-k{display:flex;gap:12px;align-items:center;padding:14px 16px;border:1px solid var(--line);border-radius:16px;background:var(--surface);cursor:pointer;text-align:left;font:inherit;color:inherit;min-width:0}
.sc-k:hover{border-color:var(--school)}.sc-k i{width:12px;height:12px;border-radius:4px;flex:0 0 auto}.sc-k b{font-size:22px;display:block}.sc-k small{color:var(--muted);font-size:12.5px}
.sc-tabs{display:inline-flex;border:1px solid var(--line);border-radius:12px;overflow:hidden}.sc-tabs button{border:0;background:var(--surface);padding:8px 16px;font:inherit;font-weight:700;font-size:13.5px;color:var(--muted);cursor:pointer}
.sc-tabs button+button{border-left:1px solid var(--line)}.sc-tabs button.on{background:var(--ink);color:var(--surface)}
.sc-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px}
.sc-step{display:inline-flex;gap:4px;align-items:center}.sc-step button{min-width:36px;height:36px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink);cursor:pointer;font:inherit;font-weight:700}
.sc-step .mlab{min-width:160px;padding:0 12px}
.sc-cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border:1px solid var(--line);border-radius:14px;overflow:hidden}
.sc-cal .wd{background:var(--surface-2);font-size:12.5px;color:var(--muted);text-align:center;padding:8px 0;border-bottom:1px solid var(--line);font-weight:600}.sc-cal .wd.sun{color:var(--c-red)}
.sc-day{position:relative;min-height:108px;padding:4px 5px 6px;border-right:1px solid var(--line);border-bottom:1px solid var(--line);background:var(--surface);min-width:0;cursor:pointer}
.sc-cal>.sc-day:nth-child(7n){border-right:0}.sc-cal>.sc-day:nth-last-child(-n+7){border-bottom:0}.sc-day:hover{background:var(--surface-2)}
.sc-day.out{background:color-mix(in srgb,var(--surface-2) 50%,var(--surface))}.sc-day.out .dn{opacity:.4}.sc-day.hol{background:color-mix(in srgb,var(--c-red) 6%,var(--surface))}
.sc-day .dn{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;font-size:12.5px;font-weight:700;margin-bottom:3px}
.sc-day.sun .dn,.sc-day.hol .dn{color:var(--c-red)}.sc-day.today .dn{background:var(--school);color:#fff}
.sc-day .add{position:absolute;top:5px;right:6px;opacity:0;font-size:16px;color:var(--muted);line-height:1}.sc-day:hover .add{opacity:1}
.sc-ev{display:block;width:calc(100% + 10px);height:20px;line-height:20px;margin:0 -5px 2px;padding:0 6px;border:0;font:inherit;font-size:11.5px;font-weight:600;color:#1F2A44;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-align:left;cursor:pointer}
.sc-ev.st{margin-left:0;width:calc(100% + 5px);border-top-left-radius:5px;border-bottom-left-radius:5px}.sc-ev.en{border-top-right-radius:5px;border-bottom-right-radius:5px}.sc-ev.st.en{width:100%}
.sc-ev:hover{filter:brightness(.95)}.sc-ev:focus-visible{outline:2px solid var(--ink);outline-offset:-2px}
.sc-more{font-size:11.5px;color:var(--school);font-weight:600}
.t-Event{background:#cde9fb}.t-Celebration{background:#fbdcec}.t-Holiday{background:#ffd6d6}
.sc-leg{display:flex;gap:6px 16px;flex-wrap:wrap;font-size:12.5px;color:var(--muted);margin-top:10px}.sc-leg i{display:inline-block;width:11px;height:11px;border-radius:3px;margin-right:6px;vertical-align:-1px}
.sc-fl{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.sc-fl label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.sc-dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
.sc-tag{font-size:11px;font-weight:800;padding:2px 9px;border-radius:99px;color:#1F2A44;white-space:nowrap}
.sc-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.sc-form>*{min-width:0}.sc-form .full{grid-column:1/-1}@media(max-width:520px){.sc-form{grid-template-columns:minmax(0,1fr)}}
.sc-form input,.sc-form select,.sc-form textarea{max-width:100%;min-width:0}
.sc-types{display:flex;gap:6px;flex-wrap:wrap}.sc-types label{position:relative;cursor:pointer}.sc-types input{position:absolute;opacity:0}.sc-types span{display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:11px;border:1.5px solid var(--line);font-weight:700;font-size:13px}
.sc-types span i{width:10px;height:10px;border-radius:3px}.sc-types input:checked+span{border-color:var(--ink);box-shadow:inset 0 0 0 1px var(--ink)}.sc-types input:focus-visible+span{outline:2px solid var(--school);outline-offset:2px}
.sc-days{font-size:12.5px;color:var(--muted);margin-top:4px}
.sc-imp{display:grid;gap:12px}.sc-drop{border:2px dashed var(--line);border-radius:14px;padding:22px;text-align:center;cursor:pointer}.sc-drop:hover,.sc-drop.over{border-color:var(--school);background:color-mix(in srgb,var(--school) 5%,transparent)}
.sc-drop b{display:block;margin-bottom:4px}.sc-drop small{color:var(--muted)}
.sc-prev{max-height:46vh;overflow:auto;border:1px solid var(--line);border-radius:12px}.sc-prev table{width:100%;border-collapse:collapse;min-width:0!important;font-size:12.5px}
.sc-prev th,.sc-prev td{padding:7px 9px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}.sc-prev th{position:sticky;top:0;background:var(--surface-2);font-size:11px;text-transform:uppercase;color:var(--muted)}
.sc-prev tr.bad td{background:color-mix(in srgb,var(--c-red) 7%,var(--surface))}.sc-prev .er{color:var(--c-red);font-weight:700}.sc-prev .ex{color:var(--c-amber);font-weight:700}.sc-prev .okk{color:var(--c-green);font-weight:700}
.sc-sum{display:flex;gap:12px;flex-wrap:wrap;font-size:13px}
.sc-help{font-size:12.5px;color:var(--muted);line-height:1.6}.sc-help code{background:var(--surface-2);padding:1px 6px;border-radius:6px}
</style>
<section class="page-head">
  <div><h1>School calendar</h1><p>Events, celebrations and holidays for the school, each with a from and to date. They show on the dashboard calendar. Add one at a time, or many at once from an Excel sheet.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-ghost" id="btnImport"><?= ic('clip') ?>Import from Excel</button><button type="button" class="btn btn-brand" id="btnAdd"><?= ic('plus') ?>Add event</button></div>
</section>
<div class="sc-kp">
  <?php foreach (['Event' => '#7aa5dc', 'Celebration' => '#e78bbb', 'Holiday' => '#e57373'] as $t => $c): ?>
  <button type="button" class="sc-k" data-ftype="<?= $t ?>"><i style="background:<?= $c ?>"></i><div><b data-up><?= $cnt($t, 'upcoming') ?></b><small><?= $t === 'Holiday' ? 'Holidays' : $t . 's' ?> coming up · <span data-all><?= $cnt($t) ?></span> in all</small></div></button>
  <?php endforeach ?>
</div>
<section class="card" style="margin-top:16px">
  <div class="sc-bar">
    <div class="sc-tabs" role="tablist"><button type="button" class="on" data-view="month" role="tab" aria-selected="true">Month</button><button type="button" data-view="list" role="tab" aria-selected="false">List</button></div>
    <div class="sc-step" id="mStep"><button type="button" id="mPrev" aria-label="Previous month">‹</button><button type="button" id="mLab" class="mlab" title="Go to this month">&nbsp;</button><button type="button" id="mNext" aria-label="Next month">›</button></div>
  </div>
  <div id="vMonth">
    <div class="sc-cal" id="cal" aria-label="Month calendar"></div>
    <div class="sc-leg"><span><i class="t-Event"></i>Event</span><span><i class="t-Celebration"></i>Celebration</span><span><i class="t-Holiday"></i>Holiday</span><span>Click a day to add · click an event to change it</span></div>
  </div>
  <div id="vList" hidden>
    <div class="sc-fl" id="lFilters">
      <label>Type<select id="fT" class="sc-dd"><option value="">All</option><option>Event</option><option>Celebration</option><option>Holiday</option></select></label>
      <label>When<select id="fW" class="sc-dd"><option value="">All</option><option value="upcoming" selected>Today and later</option><option value="past">Past</option></select></label>
      <label>From<input type="date" id="fF" class="sc-dd"></label><label>To<input type="date" id="fTo" class="sc-dd"></label>
    </div>
    <div id="lTable"></div>
  </div>
</section>

<div class="modal" id="evModal" role="dialog" aria-modal="true" aria-labelledby="evT">
  <form class="sheet" id="evForm" style="max-width:620px" novalidate>
    <div class="sheet-head"><h2 id="evT">Add event</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <input type="hidden" id="eId">
    <div class="sc-form">
      <div class="field full"><label>Type</label><div class="sc-types">
        <?php foreach (['Event' => '#7aa5dc', 'Celebration' => '#e78bbb', 'Holiday' => '#e57373'] as $i => $c): ?><label><input type="radio" name="etype" value="<?= $i ?>"<?= $i === 'Event' ? ' checked' : '' ?>><span><i style="background:<?= $c ?>"></i><?= $i ?></span></label><?php endforeach ?>
      </div></div>
      <div class="field full"><label for="eTitle">Title</label><input id="eTitle" maxlength="150" required placeholder="e.g. Annual Day, Diwali vacation, Science exhibition"></div>
      <div class="field"><label for="eFrom">From</label><input type="date" id="eFrom" required></div>
      <div class="field"><label for="eTo">To</label><input type="date" id="eTo" required></div>
      <div class="full sc-days" id="eDays"></div>
      <div class="field"><label for="eAud">For</label><select id="eAud"><option>Everyone</option><option>Students</option><option>Staff</option><option>Parents</option></select></div>
      <div class="field full"><label for="eDesc">Details (optional)</label><textarea id="eDesc" maxlength="500" rows="3" placeholder="Venue, timing, dress code…"></textarea></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" id="eDel" style="margin-right:auto;color:var(--c-red)" hidden>Delete</button><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" id="eSave">Save</button></div>
  </form>
</div>

<div class="modal" id="impModal" role="dialog" aria-modal="true" aria-labelledby="impT">
  <div class="sheet" style="max-width:880px">
    <div class="sheet-head"><h2 id="impT">Import from Excel</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="sc-imp">
      <div class="sc-help">One row per event with the columns <code>Title</code>, <code>Type</code> (Event, Celebration or Holiday), <code>From</code>, <code>To</code>, <code>For</code> (Everyone, Students, Staff or Parents) and <code>Details</code>.
        Dates can be like 26-01-2027, 26/01/2027 or 2027-01-26. Leave <code>To</code> empty for a one-day event. <button type="button" class="linkbtn" id="tpl">Download the template</button></div>
      <label class="sc-drop" id="drop"><input type="file" id="file" accept=".xlsx,.xls,.csv,.ods" hidden><b>Choose an Excel file or drop it here</b><small>.xlsx, .xls, .csv or .ods · up to 2,000 rows</small></label>
      <div id="impRes" hidden>
        <div class="sc-sum" id="impSum"></div>
        <label class="dh-tog" style="display:inline-flex;gap:6px;align-items:center;font-size:13px;margin:6px 0"><input type="checkbox" id="skipSame" checked> Skip events already in the calendar (same title and dates)</label>
        <div class="sc-prev"><table><thead><tr><th>Row</th><th>Title</th><th>Type</th><th>From</th><th>To</th><th>For</th><th>Check</th></tr></thead><tbody id="impRows"></tbody></table></div>
      </div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button type="button" class="btn btn-brand" id="impGo" disabled>Import</button></div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('vendor/sheetjs/xlsx.full.min.js') ?>"></script>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var url = <?= json_encode($base . '/calendar') ?>, TODAY = <?= json_encode(date('Y-m-d')) ?>, month = TODAY.slice(0, 7), cache = {};
  function isoOf(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function addDays(iso, n) { var d = new Date(iso + 'T00:00:00'); d.setDate(d.getDate() + n); return isoOf(d); }
  function dmy(iso) { return iso ? new Date(iso + 'T00:00:00').toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : ''; }
  function days(f, t) { return Math.round((new Date(t + 'T00:00:00') - new Date(f + 'T00:00:00')) / 864e5) + 1; }
  function range(e) { return e.from_date === e.to_date ? dmy(e.from_date) : dmy(e.from_date) + ' – ' + dmy(e.to_date) + ' (' + days(e.from_date, e.to_date) + ' days)'; }
  function mk(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

  /* ---------- month grid ---------- */
  function load(m, fresh) {
    month = m; $('#mLab').textContent = new Date(m + '-01T00:00:00').toLocaleDateString('en-IN', { month: 'long', year: 'numeric' });
    if (cache[m] && !fresh) { draw(cache[m]); return; }
    $('#cal').style.opacity = .5;
    fetch(url + '/month?month=' + m, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); })
      .then(function (j) { cache[m] = j.events; if (month === m) draw(j.events); counts(j.counts || {}); }).catch(function () { U.notify.error('Could not load the calendar.'); })
      .finally(function () { $('#cal').style.opacity = 1; });
  }
  function counts(c) { $$('[data-ftype]').forEach(function (b) { var x = c[b.dataset.ftype] || {}; b.querySelector('[data-up]').textContent = +(x.upcoming || 0); b.querySelector('[data-all]').textContent = +(x.n || 0); }); }
  function draw(evs) {
    var first = month + '-01', f = new Date(first + 'T00:00:00'), dow = (f.getDay() + 6) % 7, start = addDays(first, -dow);
    var last = isoOf(new Date(f.getFullYear(), f.getMonth() + 1, 0)), end = addDays(last, 6 - (new Date(last + 'T00:00:00').getDay() + 6) % 7);
    var order = { Holiday: 0, Celebration: 1, Event: 2 };
    evs = evs.slice().sort(function (a, b) { return (order[a.type] - order[b.type]) || (a.from_date < b.from_date ? -1 : a.from_date > b.from_date ? 1 : 0) || a.id - b.id; });
    var g = $('#cal'); g.innerHTML = '';
    ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].forEach(function (w, i) { g.appendChild(mk('div', 'wd' + (i === 6 ? ' sun' : ''), w)); });
    for (var iso = start, col = 0; iso <= end; iso = addDays(iso, 1), col = (col + 1) % 7) {
      var de = evs.filter(function (e) { return e.from_date <= iso && e.to_date >= iso; });
      var c = mk('div', 'sc-day'); c.dataset.d = iso;
      if (iso.slice(0, 7) !== month) c.classList.add('out'); if (col === 6) c.classList.add('sun'); if (iso === TODAY) c.classList.add('today');
      if (de.some(function (e) { return e.type === 'Holiday'; })) c.classList.add('hol');
      c.appendChild(mk('span', 'dn', Number(iso.slice(8)))); var a = mk('span', 'add', '+'); a.setAttribute('aria-hidden', 'true'); c.appendChild(a);
      de.slice(0, 3).forEach(function (e) {
        var s = e.from_date === iso || col === 0, en = e.to_date === iso || col === 6;
        var b = mk('button', 'sc-ev t-' + e.type + (s ? ' st' : '') + (en ? ' en' : ''), s ? e.title : ' '); b.type = 'button'; b.dataset.id = e.id;
        b.title = e.type + ': ' + e.title + ' · ' + range(e) + (e.audience !== 'Everyone' ? ' · ' + e.audience : ''); b.setAttribute('aria-label', e.type + ' ' + e.title + ', ' + range(e)); c.appendChild(b); });
      if (de.length > 3) { var mo = mk('button', 'sc-more linkbtn', '+' + (de.length - 3) + ' more'); mo.type = 'button'; mo.dataset.more = iso; c.appendChild(mo); }
      g.appendChild(c);
    }
  }
  $('#cal').addEventListener('click', function (e) {
    var ev = e.target.closest('.sc-ev'); if (ev) { var x = (cache[month] || []).filter(function (r) { return +r.id === +ev.dataset.id; })[0]; if (x) openForm(x); return; }
    var mo = e.target.closest('[data-more]'); if (mo) { var iso = mo.dataset.more; showView('list'); $('#fW').value = ''; $('#fF').value = iso; $('#fTo').value = iso; dt.page = 1; dt.reload(); return; }
    var d = e.target.closest('.sc-day'); if (d) openForm({ from_date: d.dataset.d, to_date: d.dataset.d });
  });
  var shift = function (n) { var d = new Date(month + '-01T00:00:00'); d.setMonth(d.getMonth() + n); load(isoOf(d).slice(0, 7)); };
  $('#mPrev').onclick = function () { shift(-1); }; $('#mNext').onclick = function () { shift(1); }; $('#mLab').onclick = function () { load(TODAY.slice(0, 7)); };

  /* ---------- list ---------- */
  var dt = new U.DataTable('#lTable', { title: 'School calendar', filename: 'school-calendar', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#lFilters'), selectable: true,
    searchPlaceholder: 'Search title or details…', emptyText: 'No events here. Add one, or import from Excel.',
    selectionActions: [{ label: 'Delete', danger: true, onClick: function (rows) { del(rows.map(function (r) { return r.id; })); } }],
    server: { url: url + '/list', params: function () { return { type: $('#fT').value, when: $('#fW').value, from: $('#fF').value, to: $('#fTo').value }; } },
    columns: [
      { key: 'from_date', label: 'Date', render: function (r) { return '<b class="nowrap">' + esc(r.from_date === r.to_date ? dmy(r.from_date) : dmy(r.from_date) + ' –') + '</b>' + (r.from_date !== r.to_date ? '<div class="nowrap">' + esc(dmy(r.to_date)) + '</div>' : ''); }, exportValue: function (r) { return r.from_date; } },
      { key: 'title', label: 'Title', primary: true, render: function (r) { return '<b>' + esc(r.title) + '</b>' + (r.description ? '<div class="small muted">' + esc(r.description) + '</div>' : ''); } },
      { key: 'type', label: 'Type', render: function (r) { return '<span class="sc-tag t-' + esc(r.type) + '">' + esc(r.type) + '</span>'; } },
      { key: 'days', label: 'Days', render: function (r) { return +r.days; } },
      { key: 'audience', label: 'For', sortable: false, hideOnMobile: true, render: function (r) { return esc(r.audience); } },
      { key: 'act', label: '', sortable: false, export: false, render: function () { return '<button type="button" class="btn btn-ghost" data-action="edit" style="min-height:32px;padding:0 12px;font-size:12.5px">Edit</button>'; } }
    ] });
  ['#fT', '#fW', '#fF', '#fTo'].forEach(function (s) { $(s).onchange = function () { dt.page = 1; dt.reload(); }; });
  dt.on('action', function (e) { if (e.action === 'edit') openForm(e.row); });
  var bar = document.querySelector('#lTable .ewt-dt-tools'); if (bar) { var x = document.createElement('button'); x.type = 'button'; x.className = 'ewt-dt-tool'; x.textContent = 'Excel'; x.onclick = function () { dt.exportCSV(); }; bar.insertBefore(x, bar.firstChild); }
  function showView(v) { $$('.sc-tabs button').forEach(function (b) { b.classList.toggle('on', b.dataset.view === v); b.setAttribute('aria-selected', b.dataset.view === v); });
    $('#vMonth').hidden = v !== 'month'; $('#mStep').hidden = v !== 'month'; $('#vList').hidden = v !== 'list'; if (v === 'list') dt.reload(); try { localStorage.setItem('sc-view', v); } catch (e) {} }
  $$('.sc-tabs button').forEach(function (b) { b.onclick = function () { showView(b.dataset.view); }; });
  $$('[data-ftype]').forEach(function (b) { b.onclick = function () { showView('list'); $('#fT').value = b.dataset.ftype; $('#fW').value = 'upcoming'; $('#fF').value = $('#fTo').value = ''; dt.page = 1; dt.reload(); }; });
  function refresh() { cache = {}; load(month, true); if (!$('#vList').hidden) dt.reload(); }

  /* ---------- add / edit ---------- */
  var f = $('#evForm');
  function syncDays() { var a = $('#eFrom').value, b = $('#eTo').value; $('#eDays').textContent = a && b ? (b < a ? 'The to date is before the from date.' : days(a, b) === 1 ? 'One day' : days(a, b) + ' days') : ''; }
  $('#eFrom').addEventListener('change', function () { if (!$('#eTo').value || $('#eTo').value < this.value) $('#eTo').value = this.value; $('#eTo').min = this.value; syncDays(); });
  $('#eTo').addEventListener('change', syncDays);
  function openForm(e) { f.reset(); $('#eId').value = e.id || ''; $('#evT').textContent = e.id ? 'Change ' + (e.type || 'event').toLowerCase() : 'Add event'; $('#eDel').hidden = !e.id;
    f.querySelector('input[name=etype][value="' + (e.type || 'Event') + '"]').checked = true; $('#eTitle').value = e.title || ''; $('#eFrom').value = e.from_date || TODAY; $('#eTo').value = e.to_date || e.from_date || TODAY;
    $('#eTo').min = $('#eFrom').value; $('#eAud').value = e.audience || 'Everyone'; $('#eDesc').value = e.description || ''; syncDays(); openModal('evModal'); setTimeout(function () { $('#eTitle').focus(); }, 80); }
  $('#btnAdd').onclick = function () { openForm({}); };
  f.addEventListener('submit', function (ev) { ev.preventDefault(); if (!$('#eTitle').value.trim()) { U.notify.error('Write the title.'); $('#eTitle').focus(); return; }
    $('#eSave').disabled = true;
    ewtPost(url + '/save', { id: $('#eId').value, type: f.querySelector('input[name=etype]:checked').value, title: $('#eTitle').value, from_date: $('#eFrom').value, to_date: $('#eTo').value, audience: $('#eAud').value, description: $('#eDesc').value })
      .then(function (j) { $('#eSave').disabled = false; if (j.error) { U.notify.error(j.error); return; } $('#evModal').classList.remove('open'); U.notify.success(j.message); refresh(); }); });
  function del(ids) { if (!ids.length) return; U.confirm({ title: 'Delete ' + (ids.length === 1 ? 'this event' : ids.length + ' events') + '?', text: 'They are removed from the school calendar and the dashboard.', danger: true, confirmText: 'Delete' })
    .then(function (y) { if (!y) return; ewtPost(url + '/delete', { 'ids[]': ids }).then(function (j) { if (j.error) { U.notify.error(j.error); return; } $('#evModal').classList.remove('open'); U.notify.success(j.message); if (dt.clearSelection) dt.clearSelection(); refresh(); dt.reload(); }); }); }
  $('#eDel').onclick = function () { del([+$('#eId').value]); };

  /* ---------- Excel import ---------- */
  var COLS = { title: ['title', 'event', 'name', 'event name', 'occasion'], type: ['type', 'category', 'kind'], from_date: ['from', 'from date', 'start', 'start date', 'date', 'on'], to_date: ['to', 'to date', 'end', 'end date', 'till'],
    audience: ['for', 'audience', 'who'], description: ['details', 'description', 'note', 'notes', 'remarks'] };
  var parsed = [];
  $('#btnImport').onclick = function () { $('#file').value = ''; $('#impRes').hidden = true; $('#impGo').disabled = true; parsed = []; openModal('impModal'); };
  $('#tpl').onclick = function () {
    var y = +TODAY.slice(0, 4), ws = XLSX.utils.aoa_to_sheet([['Title', 'Type', 'From', 'To', 'For', 'Details'],
      ['Republic Day', 'Holiday', '26-01-' + (y + 1), '', 'Everyone', ''], ['Annual Day', 'Celebration', '14-02-' + (y + 1), '', 'Everyone', 'School auditorium, 5 pm'],
      ['Science exhibition', 'Event', '20-02-' + (y + 1), '21-02-' + (y + 1), 'Students', 'Classes 5 to 10'], ['Summer vacation', 'Holiday', '01-05-' + (y + 1), '31-05-' + (y + 1), 'Everyone', '']]);
    ws['!cols'] = [{ wch: 28 }, { wch: 13 }, { wch: 12 }, { wch: 12 }, { wch: 11 }, { wch: 34 }];
    var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Calendar'); XLSX.writeFile(wb, 'school-calendar-template.xlsx'); };
  function cellDate(v) {
    if (v instanceof Date && !isNaN(v)) return isoOf(new Date(v.getTime() + 432e5));   // round off SheetJS time noise
    if (typeof v === 'number' && v > 20000 && v < 80000) { var p = XLSX.SSF.parse_date_code(v); return p ? p.y + '-' + ('0' + p.m).slice(-2) + '-' + ('0' + p.d).slice(-2) : String(v); }
    return String(v == null ? '' : v).trim();
  }
  function readFile(file) {
    if (!file) return; if (file.size > 5e6) { U.notify.error('The file is larger than 5 MB.'); return; }
    var r = new FileReader();
    r.onload = function () {
      var wb; try { wb = XLSX.read(new Uint8Array(r.result), { type: 'array', cellDates: true }); } catch (e) { U.notify.error('This file can’t be read. Save it as .xlsx or .csv and try again.'); return; }
      var aoa = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, raw: true, defval: '' });
      var hi = -1, map = {};
      for (var i = 0; i < Math.min(aoa.length, 15) && hi < 0; i++) {
        var m = {}; aoa[i].forEach(function (c, ci) { var k = String(c).trim().toLowerCase().replace(/[*:]/g, '').trim(); Object.keys(COLS).forEach(function (f) { if (m[f] == null && COLS[f].indexOf(k) >= 0) m[f] = ci; }); });
        if (m.title != null && m.from_date != null) { hi = i; map = m; }
      }
      if (hi < 0) { U.notify.error('No header row found. The sheet needs at least a Title and a From column. Download the template to see the layout.'); return; }
      parsed = aoa.slice(hi + 1).map(function (row, i) { return { row: row, n: hi + 2 + i }; }).filter(function (x) { return x.row.some(function (c) { return String(c).trim() !== ''; }); }).map(function (x) {
        var row = x.row, o = { _row: x.n }; Object.keys(COLS).forEach(function (k) { var v = map[k] != null ? row[map[k]] : ''; o[k] = k === 'from_date' || k === 'to_date' ? cellDate(v) : String(v == null ? '' : v).trim(); }); return o; });
      if (!parsed.length) { U.notify.error('The sheet has no event rows under the header.'); return; }
      if (parsed.length > 2000) { U.notify.error('Up to 2,000 rows at a time. This sheet has ' + parsed.length + '.'); return; }
      check();
    };
    r.readAsArrayBuffer(file);
  }
  function post(checkOnly) { return ewtPost(url + '/import' + (checkOnly ? '/check' : ''), { rows: JSON.stringify(parsed), check: checkOnly ? 1 : 0, skip_same: $('#skipSame').checked ? 1 : 0 }); }
  function check() {
    $('#impGo').disabled = true;
    post(true).then(function (j) { if (j.error) { U.notify.error(j.error); return; } show(j); });
  }
  function show(j) {
    var ex = j.rows.filter(function (r) { return r.exists; }).length;
    $('#impRes').hidden = false;
    $('#impSum').innerHTML = '<span><b>' + j.rows.length + '</b> rows</span><span class="okk" style="color:var(--c-green)"><b>' + j.ready + '</b> ready to add</span>' + (ex ? '<span style="color:var(--c-amber)"><b>' + ex + '</b> already in the calendar</span>' : '') + (j.bad ? '<span style="color:var(--c-red)"><b>' + j.bad + '</b> with problems</span>' : '');
    $('#impRows').innerHTML = j.rows.map(function (r) { var d = r.data;
      return '<tr class="' + (r.error ? 'bad' : '') + '"><td>' + r.row + '</td><td>' + esc(d.title || '—') + '</td><td>' + (d.type ? '<span class="sc-tag t-' + d.type + '">' + d.type + '</span>' : '—') + '</td><td class="nowrap">' + esc(dmy(d.from_date)) + '</td><td class="nowrap">' + esc(dmy(d.to_date)) + '</td><td>' + esc(d.audience || '—') + '</td>' +
        '<td>' + (r.error ? '<span class="er">' + esc(r.error) + '</span>' : r.exists ? '<span class="ex">Already in calendar</span>' : '<span class="okk">OK</span>') + '</td></tr>'; }).join('');
    $('#impGo').disabled = !!j.bad || !j.ready; $('#impGo').textContent = j.bad ? 'Fix ' + j.bad + ' row' + (j.bad === 1 ? '' : 's') + ' first' : j.ready ? 'Import ' + j.ready + ' event' + (j.ready === 1 ? '' : 's') : 'Nothing new to import';
  }
  $('#skipSame').onchange = function () { if (parsed.length) check(); };
  $('#file').onchange = function () { readFile(this.files[0]); };
  var drop = $('#drop');
  ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { if (e.dataTransfer.files[0]) readFile(e.dataTransfer.files[0]); });
  $('#impGo').onclick = function () { var b = this; b.disabled = true; b.textContent = 'Importing…';
    post(false).then(function (j) { if (j.error) { U.notify.error(j.error); if (j.rows) check(); else b.disabled = false; return; } $('#impModal').classList.remove('open'); U.notify.success(j.message, { duration: 7000 }); refresh(); }); };

  var v = 'month'; try { v = localStorage.getItem('sc-view') || 'month'; } catch (e) {}
  load(month); showView(v === 'list' ? 'list' : 'month');
})();
</script>
<?= $this->endSection() ?>
