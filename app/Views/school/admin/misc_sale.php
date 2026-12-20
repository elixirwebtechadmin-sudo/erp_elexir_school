<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.ms-top{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr);gap:14px;margin-bottom:14px}
@media (max-width:900px){.ms-top{grid-template-columns:minmax(0,1fr)}}
.ms-find{position:relative}
.ms-sug{position:absolute;left:0;right:0;top:100%;z-index:30;background:var(--surface);border:1px solid var(--line);border-radius:12px;box-shadow:0 12px 30px rgba(0,0,0,.14);max-height:300px;overflow-y:auto;margin-top:4px}
.ms-sug button{display:block;width:100%;text-align:left;border:0;background:transparent;padding:9px 12px;cursor:pointer;font:inherit;color:inherit;border-bottom:1px solid var(--line)}
.ms-sug button:hover,.ms-sug button:focus{background:var(--surface-2);outline:none}.ms-sug small{display:block;color:var(--muted);font-size:12px}
.ms-who{border:1.5px solid var(--brand,#7a4f00);border-radius:14px;padding:10px 12px;display:flex;justify-content:space-between;gap:10px;align-items:center;background:color-mix(in srgb,var(--brand,#7a4f00) 6%,transparent)}
.ms-who b{display:block}.ms-who small{color:var(--muted)}
.ms-g{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px}.ms-g .field{margin:0}.ms-g .full{grid-column:1/-1}
.ms-line{display:grid;grid-template-columns:minmax(0,2.6fr) minmax(0,.9fr) minmax(0,1fr) minmax(0,1fr) auto;gap:8px 10px;align-items:end;border:1px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--surface)}
.ms-line .field{margin:0}.ms-line .field label{font-size:11.5px}.ms-amt{font-weight:800;text-align:right;padding-bottom:12px;white-space:nowrap}
.ms-x{border:0;background:none;color:var(--c-red);font-size:18px;cursor:pointer;padding:6px 8px;align-self:center}
.ms-stk{font-size:11.5px;color:var(--muted)}
@media (max-width:760px){.ms-line{grid-template-columns:repeat(2,minmax(0,1fr))}.ms-line .ms-it{grid-column:1/-1}.ms-amt{text-align:left;padding:0}}
.ms-tot{display:grid;gap:6px;font-size:14px}.ms-tot div{display:flex;justify-content:space-between;gap:10px;align-items:center}.ms-tot input,.ms-tot select{width:160px;text-align:right}
.ms-tot .big{font-size:20px;font-weight:800;border-top:1px solid var(--line);padding-top:8px}

.ms-tot input,.ms-tot select{min-height:40px;border:1.5px solid var(--line);border-radius:12px;background:var(--surface-2);padding:0 12px;font:inherit;color:var(--ink);outline:none}
.ms-tot input:focus,.ms-tot select:focus{border-color:var(--gold,#E0A100);box-shadow:0 0 0 3px color-mix(in srgb,var(--gold,#E0A100) 18%,transparent)}
</style>
<section class="page-head">
  <div><h1>Sale · <?= esc($books[$book]) ?></h1><p>Sell to a student or staff member picked from the ERP, or type any buyer’s name. A receipt is made and the stock goes down.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/misc/sales?book=' . $book, 'attr') ?>">Sales report</a></div>
</section>
<?= view('school/admin/_misc_tabs', ['books' => $books, 'book' => $book]) ?>
<?php if (! $items): ?><div class="iv-empty" style="margin-bottom:14px">No items in <?= esc($books[$book]) ?> yet. <a href="<?= esc($base . '/misc/items?book=' . $book, 'attr') ?>">Add items</a> and their stock first.</div><?php endif ?>
<form id="msForm" novalidate>
<div class="ms-top">
  <section class="card">
    <div class="card-head"><h2>Buyer</h2></div>
    <div class="iv-seg" role="radiogroup" aria-label="Buyer"><label><input type="radio" name="bt" value="student" checked>Student</label><label><input type="radio" name="bt" value="staff">Staff</label><label><input type="radio" name="bt" value="other">Other (type name)</label></div>
    <div id="bFind" class="ms-find field" style="margin:0"><label for="bQ" id="bQLab">Search student – name, admission no. or parent’s phone</label><input id="bQ" autocomplete="off" placeholder="Type at least 2 letters"><div class="ms-sug" id="bSug" hidden></div></div>
    <div id="bPicked" hidden></div>
    <div class="ms-g" id="bManual" hidden>
      <div class="field"><label for="bName">Buyer name</label><input id="bName" maxlength="120"></div>
      <div class="field"><label for="bPhone">Phone (optional)</label><input id="bPhone" maxlength="20" type="tel"></div>
      <div class="field full"><label for="bInfo">Details (optional)</label><input id="bInfo" maxlength="120" placeholder="e.g. Parent of Riya, Class 4-B · Visitor"></div>
    </div>
  </section>
  <section class="card">
    <div class="ms-g">
      <div class="field"><label for="sDate">Sale date</label><input type="date" id="sDate" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label for="sNote">Note (optional)</label><input id="sNote" maxlength="255"></div>
    </div>
    <div class="ms-tot">
      <div><span>Subtotal</span><b id="tSub">₹0</b></div><div><span>GST</span><b id="tTax">₹0</b></div>
      <div><label for="sDisc">Discount</label><input type="number" id="sDisc" min="0" step="0.01" value="0"></div>
      <div class="big"><span>Total</span><span id="tTot">₹0</span></div>
      <div><label for="sMode">Payment mode</label><select id="sMode"><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach ?></select></div>
      <div><label for="sPaid">Amount received</label><input type="number" id="sPaid" min="0" step="0.01"></div>
      <div><label for="sRef">UPI / cheque ref.</label><input id="sRef" maxlength="60"></div>
      <div id="tDue" class="iv-small" style="justify-content:flex-end;color:var(--c-red)"></div>
    </div>
  </section>
</div>
<section class="card" style="margin-bottom:14px">
  <div class="card-head"><h2>Items</h2></div>
  <div class="iv-list" id="sLines"></div>
  <div><button type="button" class="btn btn-ghost" id="sAdd"><?= ic('plus') ?>Add item</button></div>
</section>
<div style="display:flex;justify-content:flex-end;gap:10px"><button type="button" class="btn btn-ghost" id="sSaveNew">Save &amp; new sale</button><button type="submit" class="btn btn-brand" id="sSave">Save &amp; print receipt</button></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s, r) { return (r || document).querySelector(s); };
  var ITEMS = <?= $J($items) ?>, BOOK = <?= $J($book) ?>, BASE = <?= $J($base . '/misc/') ?>, n = 0, picked = null, paidTouched = false, timer;
  var byId = function (id) { return ITEMS.filter(function (i) { return +i.id === +id; })[0]; };
  /* buyer */
  function bt() { return document.querySelector('input[name=bt]:checked').value; }
  function syncBuyer() {
    var t = bt(); picked = null; $('#bPicked').hidden = true; $('#bSug').hidden = true; $('#bQ').value = '';
    $('#bFind').hidden = t === 'other'; $('#bManual').hidden = t !== 'other';
    $('#bQLab').textContent = t === 'staff' ? 'Search staff – name, employee code or phone' : 'Search student – name, admission no. or parent’s phone';
    if (t !== 'other') $('#bQ').focus(); else $('#bName').focus();
  }
  document.querySelectorAll('input[name=bt]').forEach(function (r) { r.onchange = syncBuyer; });
  $('#bQ').addEventListener('input', function () {
    clearTimeout(timer); var q = this.value.trim(); if (q.length < 2) { $('#bSug').hidden = true; return; }
    timer = setTimeout(function () {
      fetch(BASE + 'buyers?who=' + bt() + '&q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (x) { return x.json(); }).then(function (j) {
        var s = $('#bSug'); s.hidden = false;
        s.innerHTML = j.rows.map(function (r, i) { return '<button type="button" data-i="' + i + '"><b>' + esc(r.name) + '</b><small>' + esc([r.info ? (bt() === 'student' ? 'Class ' + r.info : r.info) : '', r.code ? (bt() === 'student' ? 'Adm ' : '') + r.code : '', r.father_name ? 'F: ' + r.father_name : '', r.phone].filter(Boolean).join(' · ')) + '</small></button>'; }).join('') ||
          '<div style="padding:10px 12px" class="iv-small iv-muted">No match. Not in the ERP? Choose “Other (type name)”.</div>';
        s.onclick = function (e) { var b = e.target.closest('[data-i]'); if (b) pick(j.rows[+b.dataset.i]); };
      });
    }, 220);
  });
  $('#bQ').addEventListener('keydown', function (e) { if (e.key === 'ArrowDown') { var f = $('#bSug button'); if (f) { e.preventDefault(); f.focus(); } } if (e.key === 'Enter') e.preventDefault(); });
  $('#bSug').addEventListener('keydown', function (e) { var b = e.target.closest('button'); if (!b) return; if (e.key === 'ArrowDown' && b.nextElementSibling) { e.preventDefault(); b.nextElementSibling.focus(); } if (e.key === 'ArrowUp') { e.preventDefault(); (b.previousElementSibling || $('#bQ')).focus(); } });
  function pick(r) {
    picked = r; $('#bSug').hidden = true; $('#bFind').hidden = true; var p = $('#bPicked'); p.hidden = false;
    p.innerHTML = '<div class="ms-who"><span><b>' + esc(r.name) + '</b><small>' + esc([r.info ? (bt() === 'student' ? 'Class ' + r.info : r.info) : '', r.code ? (bt() === 'student' ? 'Adm ' : 'Code ') + r.code : ''].filter(Boolean).join(' · ')) + '</small></span><button type="button" class="btn btn-ghost" id="bChange">Change</button></div>' +
      '<div class="field" style="margin:10px 0 0"><label for="bPhone2">Phone</label><input id="bPhone2" maxlength="20" type="tel" value="' + esc(r.phone || '') + '"></div>';
    $('#bChange').onclick = function () { picked = null; p.hidden = true; $('#bFind').hidden = false; $('#bQ').value = ''; $('#bQ').focus(); };
  }
  document.addEventListener('click', function (e) { if (!e.target.closest('.ms-find')) $('#bSug').hidden = true; });
  /* items */
  var opts = '<option value="">Choose item…</option>' + ITEMS.map(function (i) { return '<option value="' + i.id + '"' + (+i.stock > 0 ? '' : ' disabled') + '>' + esc(i.name) + ' — ' + INV.money(i.sale_rate) + (+i.stock > 0 ? '' : ' (out of stock)') + '</option>'; }).join('');
  function addLine() {
    var k = ++n, d = document.createElement('div'); d.className = 'ms-line';
    d.innerHTML = '<div class="field ms-it"><label for="si' + k + '">Item</label><select id="si' + k + '" data-f="item_id">' + opts + '</select><span class="ms-stk" data-stk></span></div>' +
      '<div class="field"><label for="sq' + k + '">Qty</label><input id="sq' + k + '" data-f="qty" type="number" min="0" step="0.01" value="1"></div>' +
      '<div class="field"><label for="sr' + k + '">Rate (₹)</label><input id="sr' + k + '" data-f="rate" type="number" min="0" step="0.01"></div>' +
      '<div class="ms-amt" data-amt>₹0</div><button type="button" class="ms-x" data-rm aria-label="Remove">✕</button>';
    $('#sLines').appendChild(d); return d;
  }
  function total() {
    var sub = 0, tax = 0;
    document.querySelectorAll('.ms-line').forEach(function (l) {
      var it = byId($('[data-f=item_id]', l).value), q = +$('[data-f=qty]', l).value || 0, a = Math.round(q * (+$('[data-f=rate]', l).value || 0) * 100) / 100, g = it ? +it.gst : 0;
      sub += a; tax += Math.round(a * g) / 100;
      $('[data-amt]', l).textContent = INV.money(a + Math.round(a * g) / 100);
      $('[data-stk]', l).innerHTML = it ? (q > +it.stock ? '<span style="color:var(--c-red)">Only ' + INV.qty(it.stock) + ' ' + esc(it.unit) + ' in stock</span>' : INV.qty(it.stock) + ' ' + esc(it.unit) + ' in stock' + (+it.gst ? ' · ' + INV.qty(it.gst) + '% GST' : '')) : '';
    });
    var tot = Math.max(0, sub + tax - (+$('#sDisc').value || 0));
    $('#tSub').textContent = INV.money(sub); $('#tTax').textContent = INV.money(tax); $('#tTot').textContent = INV.money(tot);
    if (!paidTouched) $('#sPaid').value = Math.round(tot * 100) / 100;
    var due = tot - (+$('#sPaid').value || 0); $('#tDue').textContent = due > 0.004 ? INV.money(due) + ' will be due' : '';
  }
  $('#sLines').addEventListener('change', function (e) { if (e.target.dataset.f === 'item_id') { var it = byId(e.target.value), l = e.target.closest('.ms-line'); if (it) $('[data-f=rate]', l).value = +it.sale_rate || ''; } total(); });
  $('#sLines').addEventListener('input', total);
  $('#sLines').addEventListener('click', function (e) { if (e.target.closest('[data-rm]')) { e.target.closest('.ms-line').remove(); if (!$('.ms-line')) addLine(); total(); } });
  $('#sAdd').onclick = function () { var l = addLine(); $('[data-f=item_id]', l).focus(); };
  $('#sDisc').oninput = total; $('#sPaid').oninput = function () { paidTouched = true; total(); };
  var after = 'print';
  $('#sSaveNew').onclick = function () { after = 'new'; $('#msForm').requestSubmit ? $('#msForm').requestSubmit() : $('#sSave').click(); };
  $('#sSave').onclick = function () { after = 'print'; };
  $('#msForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var t = bt(), lines = [];
    if (t !== 'other' && !picked) { after = 'print'; return U.notify.error('Search and pick the ' + t + ' – or choose “Other” to type a name.'); }
    if (t === 'other' && !$('#bName').value.trim()) { after = 'print'; return U.notify.error('Enter the buyer’s name.'); }
    document.querySelectorAll('.ms-line').forEach(function (l) { var o = {}; l.querySelectorAll('[data-f]').forEach(function (i) { o[i.dataset.f] = i.value; }); if (o.item_id) lines.push(o); });
    if (!lines.length) { after = 'print'; return U.notify.error('Add at least one item.'); }
    var d = { book: BOOK, sale_date: $('#sDate').value, buyer_type: t, enrollment_id: t === 'student' ? picked.id : '', user_id: t === 'staff' ? picked.id : '',
      buyer_name: t === 'other' ? $('#bName').value : picked.name, buyer_phone: t === 'other' ? $('#bPhone').value : ($('#bPhone2') ? $('#bPhone2').value : ''), buyer_info: t === 'other' ? $('#bInfo').value : '',
      discount: $('#sDisc').value, paid: $('#sPaid').value, pay_mode: $('#sMode').value, txn_ref: $('#sRef').value, note: $('#sNote').value, lines: JSON.stringify(lines) };
    var go = after; after = 'print';
    $('#sSave').disabled = $('#sSaveNew').disabled = true;
    ewtPost(BASE + 'sale', d).then(function (j) {
      $('#sSave').disabled = $('#sSaveNew').disabled = false;
      if (j.error) return U.notify.error(j.error);
      U.notify.success(j.message);
      setTimeout(function () { location.href = go === 'new' ? location.pathname + '?book=' + BOOK : j.url + '&print=1'; }, go === 'new' ? 900 : 300);
    }).catch(function () { $('#sSave').disabled = $('#sSaveNew').disabled = false; U.notify.error('Could not save. Please try again.'); });
  });
  addLine(); total();
})();
</script>
<?= $this->endSection() ?>
