<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $t = $totals; $st = (string) (service('request')->getGet('status') ?? ''); ?>
<style>
.ltiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(max-width:1000px){.ltiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ltiles button{all:unset;box-sizing:border-box;cursor:pointer;border:1.5px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface-2);display:block;min-width:0}
.ltiles button:hover,.ltiles button.on{border-color:var(--school)}.ltiles button.on{background:color-mix(in srgb,var(--school) 9%,var(--surface))}
.ltiles small{display:block;color:var(--muted);font-size:11.5px;font-weight:700}.ltiles b{display:block;font-size:22px;margin-top:2px}
.ltiles .r b{color:var(--c-red)}.ltiles .o b{color:var(--c-amber)}.ltiles .g b{color:var(--c-green)}
.fl{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.fl label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.dd{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px;max-width:100%;min-width:0}
#rTable .ewt-dt-tools{flex-wrap:wrap}
.pill{display:inline-block;font-size:11px;font-weight:800;padding:2px 9px;border-radius:99px;white-space:nowrap}
.pill.out{background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue)}.pill.over{background:color-mix(in srgb,var(--c-red) 12%,transparent);color:var(--c-red)}
.pill.back{background:color-mix(in srgb,var(--c-green) 14%,transparent);color:var(--c-green)}.pill.bad{background:color-mix(in srgb,var(--c-amber) 16%,transparent);color:var(--c-amber)}
</style>
<section class="page-head">
  <div><h1>Issue / return register</h1><p>Every book issued and returned, newest first, with books still out on top. Tap a box to filter.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/library/return', 'attr') ?>"><?= ic('refresh') ?>Return book</a><a class="btn btn-brand" href="<?= esc($base . '/library/issue', 'attr') ?>"><?= ic('book') ?>Issue book</a></div>
</section>
<section class="ltiles" role="group" aria-label="Filter">
  <button type="button" data-s="out" class="o"><small>Out now</small><b><?= number_format((int) $t['out_now']) ?></b></button>
  <button type="button" data-s="overdue" class="r"><small>Overdue</small><b><?= number_format((int) $t['overdue']) ?></b></button>
  <button type="button" data-s="" data-from="<?= date('Y-m-d') ?>" data-to="<?= date('Y-m-d') ?>"><small>Issued today</small><b><?= number_format((int) $t['today_issued']) ?></b></button>
  <button type="button" data-s="returned" data-from="<?= date('Y-m-d') ?>" data-to="<?= date('Y-m-d') ?>" class="g"><small>Returned today</small><b><?= number_format((int) $t['today_returned']) ?></b></button>
  <button type="button" data-s="fine"><small>Fines collected</small><b>₹<?= number_format((float) $t['fines'], 0) ?></b></button>
</section>
<section class="card">
  <div class="fl" id="filters">
    <label>Status<select id="fSt" class="dd"><option value="">All</option><option value="out">Out now</option><option value="overdue">Overdue</option><option value="returned">Returned</option><option value="late">Returned late</option><option value="fine">With fine</option><option value="lost">Lost / damaged</option></select></label>
    <label>Member<select id="fMem" class="dd"><option value="">Students &amp; staff</option><option value="student">Students</option><option value="staff">Staff</option></select></label>
    <label>Class<select id="fCls" class="dd"><option value="">All</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?></select></label>
    <label>From<input type="date" id="fFrom" class="dd"></label>
    <label>To<input type="date" id="fTo" class="dd"></label>
  </div>
  <div id="rTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/library/') ?>;
  var dmy = function (d) { return d ? new Date(d + 'T00:00').toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: '2-digit' }) : ''; };
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN'); };
  $('#fSt').value = <?= json_encode($st) ?>;
  var status = function (r) { return r.returned_on ? (r.return_condition && r.return_condition !== 'Good' ? '<span class="pill bad">' + r.return_condition + '</span>' : '<span class="pill back">Returned</span>') : (+r.late > 0 ? '<span class="pill over">Overdue ' + r.late + 'd</span>' : '<span class="pill out">Issued</span>'); };
  var dt = new U.DataTable('#rTable', { title: 'Library register', filename: 'library-register', pageSize: 50, pageSizes: [25, 50, 100, 500], toolbar: $('#filters'),
    searchPlaceholder: 'Book, accession no., student or staff…', emptyText: 'Nothing here yet.',
    server: { url: base + 'register/data', params: function () { return { status: $('#fSt').value, member: $('#fMem').value, class: $('#fCls').value, from: $('#fFrom').value, to: $('#fTo').value }; } },
    columns: [
      { key: 'title', label: 'Book', primary: true, render: function (r) { return '<b>' + esc(r.title) + '</b><div class="small muted">' + esc(r.accession_no) + (r.author ? ' · ' + esc(r.author) : '') + '</div>'; }, exportValue: function (r) { return r.accession_no + ' ' + r.title; } },
      { key: 'member', label: 'Borrowed by', render: function (r) { return esc(r.member || '—') + '<div class="small muted">' + (r.member_type === 'staff' ? 'Staff' : esc(r.cls || '')) + (r.code ? ' · ' + esc(r.code) : '') + '</div>' + (r.phone && !r.returned_on && +r.late > 0 ? '<a class="linkbtn small" href="tel:' + esc(r.phone) + '">' + esc(r.phone) + '</a>' : ''); }, exportValue: function (r) { return r.member; } },
      { key: 'issued_on', label: 'Issued', render: function (r) { return '<span class="nowrap">' + dmy(r.issued_on) + '</span>'; }, exportValue: function (r) { return r.issued_on; } },
      { key: 'due_on', label: 'Due', render: function (r) { return '<span class="nowrap">' + dmy(r.due_on) + '</span>'; }, exportValue: function (r) { return r.due_on; } },
      { key: 'returned_on', label: 'Returned', render: function (r) { return r.returned_on ? '<span class="nowrap">' + dmy(r.returned_on) + '</span>' : '<span class="muted">—</span>'; }, exportValue: function (r) { return r.returned_on || ''; } },
      { key: 'status', label: 'Status', sortable: false, render: status, exportValue: function (r) { return r.returned_on ? 'Returned' : (+r.late > 0 ? 'Overdue' : 'Issued'); } },
      { key: 'fine', label: 'Fine', sortable: false, hideOnMobile: true, render: function (r) { var f = +r.fine - +r.fine_waived; return f > 0 ? '<b>' + money(f) + '</b>' + (+r.fine_waived ? '<div class="small muted">' + money(r.fine_waived) + ' waived</div>' : '') : (+r.fine_waived ? '<span class="small muted">' + money(r.fine_waived) + ' waived</span>' : '<span class="muted">—</span>'); }, exportValue: function (r) { return +r.fine - +r.fine_waived; } },
      { key: 'act', label: '', sortable: false, export: false, render: function (r) { return r.returned_on ? '' : '<a class="btn btn-ghost" style="min-height:32px;padding:0 12px;font-size:12.5px" href="' + base + 'return?id=' + r.id + '">Return</a>'; } }
    ] });
  var go = function () { dt.page = 1; dt.reload(); document.querySelectorAll('.ltiles button').forEach(function (b) { b.classList.toggle('on', b.dataset.s === $('#fSt').value && (b.dataset.from || '') === $('#fFrom').value && (b.dataset.to || '') === $('#fTo').value); }); };
  ['#fSt', '#fMem', '#fCls', '#fFrom', '#fTo'].forEach(function (s) { $(s).onchange = go; });
  document.querySelectorAll('.ltiles button').forEach(function (b) { b.onclick = function () { $('#fSt').value = b.dataset.s; $('#fFrom').value = b.dataset.from || ''; $('#fTo').value = b.dataset.to || ''; go(); }; });
  var bar = document.querySelector('#rTable .ewt-dt-tools'); if (bar) { var x = document.createElement('button'); x.type = 'button'; x.className = 'ewt-dt-tool'; x.textContent = 'Excel'; x.onclick = function () { dt.exportCSV(); }; bar.insertBefore(x, bar.firstChild); }
  go();
})();
</script>
<?= $this->endSection() ?>
