<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); $op = $kind === 'opening'; ?>
<style>
.mp-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 14px}
@media (max-width:900px){.mp-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media (max-width:560px){.mp-grid{grid-template-columns:minmax(0,1fr)}}
.mp-grid .field{margin:0}
.mp-line{display:grid;grid-template-columns:minmax(0,2.4fr) minmax(0,1fr) minmax(0,1fr)<?= $op ? '' : ' minmax(0,.8fr)' ?> minmax(0,1fr) auto;gap:8px 10px;align-items:end;border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface)}
.mp-line .field{margin:0}.mp-line .field label{font-size:11.5px}.mp-amt{font-weight:800;text-align:right;padding-bottom:12px;white-space:nowrap}
.mp-x{border:0;background:none;color:var(--c-red);font-size:18px;cursor:pointer;padding:6px 8px;align-self:center}
@media (max-width:760px){.mp-line{grid-template-columns:repeat(2,minmax(0,1fr))}.mp-line .mp-it{grid-column:1/-1}.mp-amt{text-align:left;padding:0}}
.mp-tot{display:grid;gap:6px;max-width:380px;margin-left:auto;font-size:14px}.mp-tot div{display:flex;justify-content:space-between;gap:10px;align-items:center}.mp-tot input,.mp-tot select{width:150px;text-align:right}
.mp-tot .big{font-size:18px;font-weight:800;border-top:1px solid var(--line);padding-top:8px}

.mp-tot input,.mp-tot select{min-height:40px;border:1.5px solid var(--line);border-radius:12px;background:var(--surface-2);padding:0 12px;font:inherit;color:var(--ink);outline:none}
.mp-tot input:focus,.mp-tot select:focus{border-color:var(--gold,#E0A100);box-shadow:0 0 0 3px color-mix(in srgb,var(--gold,#E0A100) 18%,transparent)}
</style>
<section class="page-head">
  <div><h1><?= $op ? 'Add opening stock' : 'Purchase' ?> · <?= esc($books[$book]) ?></h1><p><?= $op ? 'Stock you already had when you started – quantity and what it cost per unit (used for profit).' : 'Goods bought for selling. Pick the vendor from your list or type the name. The stock goes up and the average cost is updated.' ?></p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/misc/stock?book=' . $book, 'attr') ?>">Stock report</a><a class="btn btn-ghost" href="<?= esc($base . '/misc/items?book=' . $book, 'attr') ?>">Items</a></div>
</section>
<?= view('school/admin/_misc_tabs', ['books' => $books, 'book' => $book]) ?>
<?php if (! $items): ?><div class="iv-empty" style="margin-bottom:14px">No items in <?= esc($books[$book]) ?> yet. <a href="<?= esc($base . '/misc/items?book=' . $book, 'attr') ?>">Add items</a> first.</div><?php endif ?>
<form id="mpForm" novalidate>
<section class="card" style="margin-bottom:14px">
  <div class="mp-grid">
    <?php if (! $op): ?>
    <div class="field"><label>Vendor</label><div class="iv-seg"><label><input type="radio" name="vsrc" value="list" checked>From list</label><label><input type="radio" name="vsrc" value="manual">Type name</label></div></div>
    <div class="field" id="vList"><label for="mpV">Vendor</label><select id="mpV"><option value="">Choose…</option><?php foreach ($vendors as $v): ?><option value="<?= $v['id'] ?>"><?= esc($v['name']) ?><?= $v['phone'] ? ' · ' . esc($v['phone']) : '' ?></option><?php endforeach ?></select></div>
    <div class="field" id="vMan" hidden><label for="mpVN">Vendor name</label><input id="mpVN" maxlength="120" placeholder="Shop / supplier name"></div>
    <div class="field" id="vManP" hidden><label for="mpVP">Vendor phone (optional)</label><input id="mpVP" maxlength="20" type="tel"></div>
    <div class="field"><label for="mpBill">Bill no.</label><input id="mpBill" maxlength="40"></div>
    <?php endif ?>
    <div class="field"><label for="mpDate"><?= $op ? 'As on date' : 'Bill date' ?></label><input type="date" id="mpDate" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
    <div class="field"><label for="mpNote">Note (optional)</label><input id="mpNote" maxlength="255"></div>
  </div>
</section>
<section class="card" style="margin-bottom:14px">
  <div class="iv-list" id="mpLines"></div>
  <div><button type="button" class="btn btn-ghost" id="mpAdd"><?= ic('plus') ?>Add line</button></div>
  <div class="mp-tot">
    <?php if (! $op): ?>
    <div><span>Subtotal</span><b id="tSub">₹0</b></div><div><span>GST</span><b id="tTax">₹0</b></div>
    <div><label for="mpDisc">Discount</label><input type="number" id="mpDisc" min="0" step="0.01" value="0"></div>
    <div><label for="mpOther">Other charges</label><input type="number" id="mpOther" min="0" step="0.01" value="0"></div>
    <?php endif ?>
    <div class="big"><span><?= $op ? 'Stock value' : 'Total' ?></span><span id="tTot">₹0</span></div>
    <?php if (! $op): ?>
    <div><label for="mpMode">Paid by</label><select id="mpMode"><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select></div>
    <div><label for="mpPaid">Amount paid</label><input type="number" id="mpPaid" min="0" step="0.01"></div>
    <?php endif ?>
  </div>
  <?php if (! $op): ?><div class="field" style="margin:0"><label for="mpFile">Bill (PDF or photo, optional)</label><input type="file" id="mpFile" accept="application/pdf,image/jpeg,image/png,image/webp"></div><?php endif ?>
</section>
<div style="display:flex;justify-content:flex-end;margin-bottom:18px"><button type="submit" class="btn btn-brand" id="mpSave"><?= $op ? 'Save opening stock' : 'Save purchase' ?></button></div>
</form>
<section class="card blue" style="--ewt-dt-min:820px">
  <div class="card-head"><h2><?= $op ? 'Opening stock entries' : 'Purchases' ?></h2></div>
  <div class="iv-f" id="lF"><div class="field" style="min-width:130px"><input type="date" id="fFrom" aria-label="From"></div><div class="field" style="min-width:130px"><input type="date" id="fTo" aria-label="To"></div></div>
  <div id="lTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s, r) { return (r || document).querySelector(s); };
  var ITEMS = <?= $J($items) ?>, BOOK = <?= $J($book) ?>, KIND = <?= $J($kind) ?>, OP = KIND === 'opening', BASE = <?= $J($base . '/misc/') ?>, n = 0, paidTouched = false;
  var opts = '<option value="">Choose item…</option>' + ITEMS.map(function (i) { return '<option value="' + i.id + '">' + esc(i.name) + ' (' + esc(i.unit) + ' · stock ' + INV.qty(i.stock) + ')</option>'; }).join('');
  function addLine() {
    var k = ++n, d = document.createElement('div'); d.className = 'mp-line';
    d.innerHTML = '<div class="field mp-it"><label for="mi' + k + '">Item</label><select id="mi' + k + '" data-f="item_id">' + opts + '</select></div>' +
      '<div class="field"><label for="mq' + k + '">Qty</label><input id="mq' + k + '" data-f="qty" type="number" min="0" step="0.01"></div>' +
      '<div class="field"><label for="mr' + k + '">' + (OP ? 'Cost per unit (₹)' : 'Rate (₹)') + '</label><input id="mr' + k + '" data-f="rate" type="number" min="0" step="0.01"></div>' +
      (OP ? '' : '<div class="field"><label for="mg' + k + '">GST %</label><select id="mg' + k + '" data-f="gst"><option>0</option><option>5</option><option>12</option><option>18</option><option>28</option></select></div>') +
      '<div class="mp-amt" data-amt>₹0</div><button type="button" class="mp-x" data-rm aria-label="Remove">✕</button>';
    $('#mpLines').appendChild(d);
  }
  function total() {
    var sub = 0, tax = 0;
    document.querySelectorAll('.mp-line').forEach(function (l) { var a = Math.round((+$('[data-f=qty]', l).value || 0) * (+$('[data-f=rate]', l).value || 0) * 100) / 100, g = OP ? 0 : (+$('[data-f=gst]', l).value || 0); sub += a; tax += Math.round(a * g) / 100; $('[data-amt]', l).textContent = INV.money(a + Math.round(a * g) / 100); });
    var tot = sub + tax - (OP ? 0 : (+$('#mpDisc').value || 0)) + (OP ? 0 : (+$('#mpOther').value || 0));
    if (!OP) { $('#tSub').textContent = INV.money(sub); $('#tTax').textContent = INV.money(tax); if (!paidTouched) $('#mpPaid').value = Math.max(0, Math.round(tot * 100) / 100); }
    $('#tTot').textContent = INV.money(tot);
  }
  $('#mpLines').addEventListener('change', function (e) {
    if (e.target.dataset.f === 'item_id') { var it = ITEMS.filter(function (i) { return +i.id === +e.target.value; })[0], l = e.target.closest('.mp-line'); if (it && !$('[data-f=rate]', l).value) $('[data-f=rate]', l).value = +it.purchase_rate || ''; }
    total();
  });
  $('#mpLines').addEventListener('input', total);
  $('#mpLines').addEventListener('click', function (e) { if (e.target.closest('[data-rm]')) { e.target.closest('.mp-line').remove(); if (!$('.mp-line')) addLine(); total(); } });
  $('#mpAdd').onclick = addLine;
  if (!OP) {
    $('#mpDisc').oninput = total; $('#mpOther').oninput = total; $('#mpPaid').oninput = function () { paidTouched = true; };
    document.querySelectorAll('input[name=vsrc]').forEach(function (r) { r.onchange = function () { var m = document.querySelector('input[name=vsrc]:checked').value === 'manual'; $('#vList').hidden = m; $('#vMan').hidden = !m; $('#vManP').hidden = !m; }; });
  }
  $('#mpForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var lines = []; document.querySelectorAll('.mp-line').forEach(function (l) { var o = {}; l.querySelectorAll('[data-f]').forEach(function (i) { o[i.dataset.f] = i.value; }); if (o.item_id || o.qty) lines.push(o); });
    if (!lines.length) return U.notify.error('Add at least one item.');
    var fd = new FormData(), add = function (k, v) { fd.append(k, v == null ? '' : v); };
    add('book', BOOK); add('kind', KIND); add('bill_date', $('#mpDate').value); add('note', $('#mpNote').value); add('lines', JSON.stringify(lines));
    if (!OP) {
      var man = document.querySelector('input[name=vsrc]:checked').value === 'manual';
      add('vendor_id', man ? '' : $('#mpV').value); add('vendor_name', man ? $('#mpVN').value : ''); add('vendor_phone', man ? $('#mpVP').value : '');
      add('bill_no', $('#mpBill').value); add('discount', $('#mpDisc').value); add('other', $('#mpOther').value); add('pay_mode', $('#mpMode').value); add('paid', $('#mpPaid').value);
      if ($('#mpFile').files[0]) fd.append('bill', $('#mpFile').files[0]);
    }
    var b = $('#mpSave'); b.disabled = true;
    ewtPost(BASE + 'purchase', fd).then(function (j) { b.disabled = false; if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 900); })
      .catch(function () { b.disabled = false; U.notify.error('Could not save. Please try again.'); });
  });
  addLine();
  var dt = new U.DataTable('#lTable', { title: OP ? 'Opening stock' : 'Purchases', filename: 'misc-' + KIND + '-' + BOOK, pageSize: 10, pageSizes: [10, 25, 50, 100], toolbar: $('#lF'),
    server: { url: BASE + 'purchase/list', params: function () { return { book: BOOK, kind: KIND, from: $('#fFrom').value, to: $('#fTo').value }; } },
    columns: [
      { key: 'bill_date', label: 'Date', render: function (r) { return INV.date(r.bill_date); } },
      { key: 'purchase_no', label: 'No.', primary: true, render: function (r) { return '<b>' + esc(r.purchase_no) + '</b>' + (r.cancelled_at ? ' <span class="pill red">Cancelled</span>' : '') + (r.bill_no ? '<div class="iv-small iv-muted">Bill ' + esc(r.bill_no) + '</div>' : ''); } },
      { key: 'vendor_name', label: OP ? 'Note' : 'Vendor', render: function (r) { return esc(OP ? (r.note || '—') : (r.vendor_name || '—')); } },
      { key: 'item_lines', label: 'Items', sortable: false, render: function (r) { return '<span class="iv-small">' + esc(r.item_lines || '') + '</span>'; } },
      { key: 'total', label: OP ? 'Value' : 'Total', render: function (r) { return '<b>' + INV.money(r.total) + '</b>' + (!OP && +r.paid < +r.total && !r.cancelled_at ? '<div class="iv-small" style="color:var(--c-red)">' + INV.money(r.total - r.paid) + ' unpaid</div>' : ''); } },
      { key: 'x', label: '', sortable: false, render: function (r) { return '<span class="iv-acts">' + (r.bill_path ? '<a class="btn btn-ghost" target="_blank" rel="noopener" href="' + BASE + 'purchase/' + r.id + '/bill">Bill</a>' : '') + (r.cancelled_at ? '' : '<button type="button" class="btn btn-ghost" data-action="cancel" style="color:var(--c-red)">Cancel</button>') + '</span>'; } }
    ] });
  ['#fFrom', '#fTo'].forEach(function (s) { $(s).onchange = function () { dt.reload(); }; });
  dt.on('action', function (e) {
    INV.ask('Cancel ' + e.row.purchase_no + '?', [{ name: 'reason', label: 'Reason', ph: 'e.g. Entered twice' }, { type: 'html', html: '<p class="iv-small iv-muted">Its quantity is taken out of stock. Not possible if some of it was already sold.</p>' }], 'Cancel entry', true)
      .then(function (v) { if (v) ewtPost(BASE + 'purchase/' + e.row.id + '/cancel', Object.assign(v, { book: BOOK })).then(function (j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); dt.reload(false); }); });
  });
})();
</script>
<?= $this->endSection() ?>
