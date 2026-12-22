<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.co-a{border:1.5px solid var(--line);border-radius:14px;padding:10px 12px;display:grid;gap:8px}
.co-a.sel{border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 5%,transparent)}
.co-a.done{background:color-mix(in srgb,var(--c-green) 7%,transparent);border-color:color-mix(in srgb,var(--c-green) 40%,transparent)}
.co-h{display:flex;gap:10px;align-items:flex-start;justify-content:space-between}
.co-h label{display:flex;gap:10px;align-items:flex-start;cursor:pointer;margin:0;flex:1}
.co-h input{width:18px!important;height:18px!important;min-height:0!important;margin:2px 0 0!important;padding:0!important;flex:0 0 auto;accent-color:var(--brand,#7a4f00)}
.co-h b{display:block;font-size:14.5px}.co-h small{display:block;color:var(--muted);font-size:12px}
.co-fee{font-weight:800;font-size:15px;white-space:nowrap}
.co-d{display:grid;grid-template-columns:110px minmax(0,1fr);gap:8px}
.co-in{min-height:38px;border:1.5px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface-2);color:var(--ink);font:inherit;width:100%}
.co-pay{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.co-tot{display:flex;justify-content:space-between;font-size:18px;font-weight:800;border-top:1px solid var(--line);padding-top:10px}
.co-stu{display:flex;gap:12px;align-items:center}.co-stu .pic{width:46px;height:46px;border-radius:14px;background:var(--brand,#7a4f00);color:#fff;display:grid;place-items:center;font-weight:800}
</style>
<section class="page-head">
  <div><h1>Collect activity fee</h1><p>Find the student, tick the activities they are joining, give a discount if needed and save – one receipt for all. Activities already paid show as <b>Paid</b> and can’t be taken again.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/activities', 'attr') ?>">Activities</a><a class="btn btn-ghost" href="<?= esc($base . '/activities/payments', 'attr') ?>">Payments</a></div>
</section>
<section class="card blue" style="--ewt-dt-min:720px">
  <div class="iv-f" id="cF">
    <div class="field"><select id="fC" aria-label="Class"><option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Class <?= esc($c['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fS" aria-label="Section"><option value="">All sections</option><?php foreach ($sections as $s): ?><option value="<?= $s['id'] ?>" data-c="<?= $s['class_id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
  </div>
  <div id="cTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s, r) { return (r || document).querySelector(s); }, BASE = <?= $J($base . '/activities/') ?>, MODES = <?= $J($modes) ?>;
  var dt = new U.DataTable('#cTable', { title: 'Students', filename: 'students', pageSize: 25, toolbar: $('#cF'), searchPlaceholder: 'Search name, admission no., father, phone…',
    server: { url: BASE + 'students', params: function () { return { 'class': $('#fC').value, section: $('#fS').value }; } }, onRowClick: function (r) { open(r.id); },
    columns: [
      { key: 'name', label: 'Student', primary: true, render: function (r) { return '<b>' + esc(r.name) + '</b><div class="iv-small iv-muted">' + esc(r.admission_no) + '</div>'; } },
      { key: 'class_name', label: 'Class', render: function (r) { return esc(r.class_name + '-' + r.section) + (r.roll_no ? '<div class="iv-small iv-muted">Roll ' + esc(r.roll_no) + '</div>' : ''); } },
      { key: 'father_name', label: 'Father', sortable: false, render: function (r) { return esc(r.father_name || '') + '<div class="iv-small iv-muted">' + esc(r.father_phone || '') + '</div>'; } },
      { key: 'paid_n', label: 'Activities', sortable: false, render: function (r) { return (+r.paid_n ? '<span class="pill green">' + r.paid_n + ' paid</span> ' : '') + (+r.pending_n ? '<span class="pill orange">' + r.pending_n + ' to verify</span>' : '') || '<span class="iv-muted">—</span>'; } },
      { key: 'x', label: '', sortable: false, render: function () { return '<button type="button" class="btn btn-brand" data-action="open">Collect</button>'; } }
    ] });
  dt.on('action', function (e) { open(e.row.id); });
  $('#fC').onchange = function () { var c = $('#fC').value; [].forEach.call($('#fS').options, function (o) { o.hidden = c && o.dataset.c && o.dataset.c !== c; }); $('#fS').value = ''; dt.reload(); };
  $('#fS').onchange = function () { dt.reload(); };
  var W = { open: '', soon: 'Payment opens ', closed: 'Payment closed on ', off: 'Switched off' };
  function open(id) {
    fetch(BASE + 'student/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
      if (j.error) return U.notify.error(j.error);
      var s = j.e, today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
      var list = j.acts.map(function (a) {
        var p = a.pay, st = '';
        if (p && p.status === 'paid') st = '<span class="pill green">Paid</span><small>Receipt ' + esc(p.receipt_no || '') + ' · ' + INV.date(p.paid_on) + (+p.discount ? ' · discount ' + INV.money(p.discount) : '') + '</small>';
        else if (p && p.status === 'pending') st = '<span class="pill orange">Parent paid online – to verify</span><small>UTR ' + esc(p.utr) + ' · ' + INV.date(p.submitted_at) + '</small>';
        var can = !st && +a.active && (a.window === 'open' || a.window === 'closed') && !a.full;
        var why = !st ? (a.full ? 'All ' + a.seats + ' seats taken' : a.window === 'open' ? '' : a.window === 'off' ? W.off : W[a.window] + INV.date(a.window === 'soon' ? a.pay_from : a.pay_till) + (a.window === 'closed' ? ' – you can still collect (late)' : '')) : '';
        return '<div class="co-a' + (st ? ' done' : '') + '" data-a="' + a.id + '" data-fee="' + a.fee + '" data-w="' + a.window + '"><div class="co-h"><label>' + (st || !can ? '' : '<input type="checkbox" data-pick>') +
          '<span><b>' + esc(a.name) + '</b><small>' + INV.date(a.starts_on) + ' – ' + INV.date(a.ends_on) + (a.category ? ' · ' + esc(a.category) : '') + '</small>' + (why ? '<small style="color:var(--c-orange)">' + esc(why) + '</small>' : '') + (st ? st : '') + '</span></label><span class="co-fee">' + INV.money(a.fee) + '</span></div>' +
          (st || !can ? '' : '<div class="co-d" hidden><input class="co-in" type="number" min="0" step="1" data-disc placeholder="Discount ₹" aria-label="Discount"><input class="co-in" data-reason placeholder="Reason for discount (optional)" aria-label="Reason"></div>') + '</div>';
      }).join('') || '<div class="iv-empty">No activities for Class ' + esc(s.class) + ' in ' + esc(s.session) + '.</div>';
      var d = INV.drawer('Collect activity fee', esc(s.session),
        '<div class="co-stu"><span class="pic">' + esc(s.name.split(/\s+/).slice(0, 2).map(function (w) { return w[0]; }).join('')) + '</span><span><b>' + esc(s.name) + '</b><div class="iv-small iv-muted">Class ' + esc(s.class) + ' · Adm ' + esc(s.admission_no) + (s.father ? ' · ' + esc(s.father) : '') + '</div></span></div>' +
        '<div class="iv-list">' + list + '</div>' +
        '<div class="co-pay"><select class="co-in" id="coMode" aria-label="Mode">' + MODES.map(function (m) { return '<option>' + m + '</option>'; }).join('') + '</select><input class="co-in" id="coRef" placeholder="UPI / cheque ref. (optional)" aria-label="Reference">' +
        '<input class="co-in" type="date" id="coDate" value="' + today + '" max="' + today + '" aria-label="Date"><input class="co-in" id="coNote" placeholder="Note (optional)" aria-label="Note"></div>' +
        '<div class="co-tot"><span>Total</span><span id="coTot">₹0</span></div><button type="button" class="btn btn-brand" id="coGo" disabled>Collect &amp; print receipt</button>');
      function tot() {
        var t = 0, n = 0;
        d.querySelectorAll('.co-a').forEach(function (b) { var c = b.querySelector('[data-pick]'); if (!c) return; var on = c.checked; b.classList.toggle('sel', on); var dd = b.querySelector('.co-d'); if (dd) dd.hidden = !on; if (on) { n++; t += Math.max(0, +b.dataset.fee - Math.min(+b.dataset.fee, +(b.querySelector('[data-disc]').value || 0))); } });
        d.querySelector('#coTot').textContent = INV.money(t); var g = d.querySelector('#coGo'); g.disabled = !n; g.textContent = n ? 'Collect ' + INV.money(t) + ' & print receipt' : 'Tick an activity';
      }
      d.addEventListener('input', tot); d.addEventListener('change', tot); tot();
      d.querySelector('#coGo').onclick = function () {
        var items = [], late = false;
        d.querySelectorAll('.co-a').forEach(function (b) { var c = b.querySelector('[data-pick]'); if (c && c.checked) { items.push({ activity_id: b.dataset.a, discount: b.querySelector('[data-disc]').value, reason: b.querySelector('[data-reason]').value }); if (b.dataset.w === 'closed') late = true; } });
        var go = function () {
          var b = d.querySelector('#coGo'); b.disabled = true;
          ewtPost(BASE + 'collect/' + s.id, { items: JSON.stringify(items), mode: d.querySelector('#coMode').value, reference: d.querySelector('#coRef').value, date: d.querySelector('#coDate').value, note: d.querySelector('#coNote').value, allow_closed: late ? 1 : '' })
            .then(function (j) {
              if (j.error) { b.disabled = false; return U.notify.error(j.error); }
              U.notify.success(j.message); dt.reload(false);
              d.querySelector('.iv-body').innerHTML = '<div class="iv-empty" style="border-style:solid;border-color:var(--c-green)"><b style="color:var(--c-green);font-size:16px">✓ ' + esc(j.message) + '</b></div>' +
                '<a class="btn btn-brand" href="' + j.receipt + '" target="_blank" rel="noopener">🖨 Print receipt</a><button type="button" class="btn btn-ghost" id="coAgain">Back to ' + esc(s.name) + '</button><button type="button" class="btn btn-ghost" id="coNext">Next student</button>';
              d.querySelector('#coAgain').onclick = function () { open(s.id); };
              d.querySelector('#coNext').onclick = function () { INV.close(); var q = document.querySelector('#cTable input[type=search]'); if (q) q.focus(); };
            });
        };
        if (late) U.confirm({ title: 'Payment date is over', text: 'One of the ticked activities is past its last payment date. Collect anyway (late)?', confirmText: 'Collect' }).then(function (ok) { if (ok) go(); }); else go();
      };
    });
  }
  <?php if ($open): ?>open(<?= (int) $open ?>);<?php endif ?>
})();
</script>
<?= $this->endSection() ?>
