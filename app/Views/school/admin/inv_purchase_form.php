<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.pf-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 14px}
@media (max-width:900px){.pf-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media (max-width:560px){.pf-grid{grid-template-columns:minmax(0,1fr)}}
.pf-lines{display:grid;gap:10px}
.pf-line{border:1px solid var(--line);border-radius:14px;padding:10px 12px;display:grid;grid-template-columns:minmax(0,2.4fr) repeat(3,minmax(0,1fr)) minmax(0,1fr) auto;gap:8px 10px;align-items:end;background:var(--surface)}
.pf-line .field{margin:0}.pf-line .field label{font-size:11.5px}
.pf-line .pf-amt{font-weight:800;text-align:right;padding-bottom:10px;white-space:nowrap}
.pf-line .pf-x{border:0;background:none;color:var(--c-red);font-size:18px;cursor:pointer;padding:6px 8px;align-self:center}
.pf-extra{grid-column:1/-1;display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:8px 10px}
.pf-extra textarea{min-height:40px}
@media (max-width:760px){.pf-line{grid-template-columns:repeat(2,minmax(0,1fr))}.pf-line .pf-it{grid-column:1/-1}.pf-extra{grid-template-columns:minmax(0,1fr)}.pf-line .pf-amt{text-align:left;padding:0}}
.pf-tot{display:grid;gap:6px;max-width:380px;margin-left:auto;font-size:14px}.pf-tot div{display:flex;justify-content:space-between;gap:10px;align-items:center}
.pf-tot input{width:130px;text-align:right}.pf-tot .big{font-size:18px;font-weight:800;border-top:1px solid var(--line);padding-top:8px}
.pf-file{border:1.5px dashed var(--line);border-radius:14px;padding:12px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.pf-file img{width:64px;height:64px;object-fit:cover;border-radius:10px}
.pf-tagnote{font-size:12px;color:var(--muted)}

.pf-tot input,.pf-tot select{min-height:40px;border:1.5px solid var(--line);border-radius:12px;background:var(--surface-2);padding:0 12px;font:inherit;color:var(--ink);outline:none}
.pf-tot input:focus,.pf-tot select:focus{border-color:var(--gold,#E0A100);box-shadow:0 0 0 3px color-mix(in srgb,var(--gold,#E0A100) 18%,transparent)}
</style>
<section class="page-head">
  <div><h1>New purchase</h1><p>Next number: <b><?= esc($next) ?></b>. Items go into the store you choose. Every asset gets its own tag; you can type serial numbers now or later.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/inv/purchases', 'attr') ?>">All purchases</a></div>
</section>
<?php if (! $rooms): ?>
  <div class="iv-empty" style="margin-bottom:14px">No store room yet. <a href="<?= esc($base . '/inv/locations', 'attr') ?>">Set up a primary store</a> first – purchases go into a store.</div>
<?php endif ?>
<?php if (! $items): ?>
  <div class="iv-empty" style="margin-bottom:14px">No items yet. <a href="<?= esc($base . '/inv/items?new=1', 'attr') ?>">Add items</a> first (e.g. Chalk box, Projector).</div>
<?php endif ?>
<form id="pForm" novalidate>
<section class="card" style="margin-bottom:14px">
  <div class="pf-grid">
    <div class="field"><label for="pV">Vendor</label><div style="display:flex;gap:6px"><select id="pV" style="flex:1"><option value="">— (no vendor)</option><?php foreach ($vendors as $v): ?><option value="<?= (int) $v['id'] ?>"><?= esc($v['name']) ?></option><?php endforeach ?></select><button type="button" class="btn btn-ghost" id="pVNew" title="Add vendor">+</button></div></div>
    <div class="field"><label for="pBillNo">Bill / invoice no.</label><input id="pBillNo" maxlength="40"></div>
    <div class="field"><label for="pDate">Bill date</label><input type="date" id="pDate" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
    <div class="field"><label for="pRoom">Store room (where goods are kept)</label><select id="pRoom"><?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>"><?= esc($r['label']) ?><?= $r['store_kind'] === 'temporary' ? ' (temporary)' : '' ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="pPay">Payment</label><select id="pPay"><option>Paid</option><option>Unpaid</option><option>Part paid</option></select></div>
    <div class="field"><label for="pNote">Note</label><input id="pNote" maxlength="255" placeholder="Optional"></div>
  </div>
</section>
<section class="card" style="margin-bottom:14px">
  <div class="card-head"><h2>Items <small>Consumables: quantity and rate. Assets: how many units – each gets a tag.</small></h2></div>
  <div class="pf-lines" id="pLines"></div>
  <div><button type="button" class="btn btn-ghost" id="pAdd"><?= ic('plus') ?>Add line</button> <a class="iv-small" href="<?= esc($base . '/inv/items?new=1', 'attr') ?>" target="_blank" rel="noopener" style="margin-left:8px">Item not listed? Add it (new tab), then reload</a></div>
  <div class="pf-tot">
    <div><span>Subtotal</span><b id="tSub">₹0</b></div>
    <div><span>GST</span><b id="tTax">₹0</b></div>
    <div><label for="pDisc">Discount</label><input type="number" id="pDisc" min="0" step="0.01" value="0"></div>
    <div><label for="pOther">Other charges (freight…)</label><input type="number" id="pOther" min="0" step="0.01" value="0"></div>
    <div class="big"><span>Total</span><span id="tTot">₹0</span></div>
  </div>
</section>
<section class="card" style="margin-bottom:14px">
  <div class="card-head"><h2>Bill <small>Upload the vendor’s bill: a PDF or a photo (up to 10 MB). Kept privately.</small></h2></div>
  <div class="pf-file"><input type="file" id="pBill" accept="application/pdf,image/jpeg,image/png,image/webp"><span id="pBillPrev" class="iv-small iv-muted">No file chosen</span></div>
</section>
<div style="display:flex;justify-content:flex-end;gap:10px"><a class="btn btn-ghost" href="<?= esc($base . '/inv/purchases', 'attr') ?>">Cancel</a><button type="submit" class="btn btn-brand" id="pSave">Save purchase</button></div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s, r) { return (r || document).querySelector(s); };
  var ITEMS = <?= $J($items) ?>, BASE = <?= $J($base . '/inv/') ?>, n = 0;
  var byId = function (id) { return ITEMS.filter(function (i) { return +i.id === +id; })[0]; };
  var itemOpts = '<option value="">Choose item…</option><optgroup label="Consumables">' + ITEMS.filter(function (i) { return i.type === 'consumable'; }).map(function (i) { return '<option value="' + i.id + '">' + esc(i.name) + ' (' + esc(i.unit) + ')</option>'; }).join('') +
    '</optgroup><optgroup label="Assets (tagged)">' + ITEMS.filter(function (i) { return i.type === 'asset'; }).map(function (i) { return '<option value="' + i.id + '">' + esc(i.name) + '</option>'; }).join('') + '</optgroup>';
  function addLine() {
    var k = ++n, d = document.createElement('div'); d.className = 'pf-line'; d.dataset.k = k;
    d.innerHTML = '<div class="field pf-it"><label for="li' + k + '">Item</label><select id="li' + k + '" data-f="item_id">' + itemOpts + '</select></div>' +
      '<div class="field"><label for="lq' + k + '">Qty <span data-u></span></label><input id="lq' + k + '" data-f="qty" type="number" min="0" step="0.01"></div>' +
      '<div class="field"><label for="lr' + k + '">Rate (₹)</label><input id="lr' + k + '" data-f="rate" type="number" min="0" step="0.01"></div>' +
      '<div class="field"><label for="lg' + k + '">GST %</label><select id="lg' + k + '" data-f="gst"><option>0</option><option>5</option><option>12</option><option selected>18</option><option>28</option></select></div>' +
      '<div class="pf-amt" data-amt>₹0</div><button type="button" class="pf-x" aria-label="Remove line" data-rm>✕</button>' +
      '<div class="pf-extra" data-extra hidden></div>';
    $('#pLines').appendChild(d);
  }
  function extra(line) {
    var it = byId($('[data-f=item_id]', line).value), x = $('[data-extra]', line), k = line.dataset.k;
    $('[data-u]', line).textContent = it ? '(' + it.unit + ')' : '';
    if (it && it.type === 'asset') {
      x.hidden = false; $('[data-f=qty]', line).step = '1';
      x.innerHTML = '<div class="field"><label for="ls' + k + '">Serial numbers (optional, one per line)</label><textarea id="ls' + k + '" data-f="serials" rows="2"></textarea><span class="pf-tagnote">Tags are made automatically: ' + esc((it.tag_prefix || 'AST')) + '/0001…</span></div>' +
        '<div class="field"><label for="lw' + k + '">Warranty till (optional)</label><input id="lw' + k + '" data-f="warranty" type="date"></div>';
    } else if (it && +it.track_expiry) {
      x.hidden = false; $('[data-f=qty]', line).step = '0.01';
      x.innerHTML = '<div class="field"><label for="le' + k + '">Expiry date (required)</label><input id="le' + k + '" data-f="expiry" type="date"></div><div></div>';
    } else { x.hidden = true; x.innerHTML = ''; $('[data-f=qty]', line).step = '0.01'; }
  }
  function total() {
    var sub = 0, tax = 0;
    document.querySelectorAll('.pf-line').forEach(function (l) {
      var a = (+$('[data-f=qty]', l).value || 0) * (+$('[data-f=rate]', l).value || 0), g = +$('[data-f=gst]', l).value || 0;
      a = Math.round(a * 100) / 100; sub += a; tax += Math.round(a * g) / 100;
      $('[data-amt]', l).textContent = INV.money(a + Math.round(a * g) / 100);
    });
    var tot = sub + tax - (+$('#pDisc').value || 0) + (+$('#pOther').value || 0);
    $('#tSub').textContent = INV.money(sub); $('#tTax').textContent = INV.money(tax); $('#tTot').textContent = INV.money(tot);
  }
  $('#pLines').addEventListener('change', function (e) { var l = e.target.closest('.pf-line'); if (e.target.dataset.f === 'item_id') extra(l); total(); });
  $('#pLines').addEventListener('input', total);
  $('#pLines').addEventListener('click', function (e) { if (e.target.closest('[data-rm]')) { e.target.closest('.pf-line').remove(); if (!document.querySelector('.pf-line')) addLine(); total(); } });
  $('#pAdd').onclick = addLine; $('#pDisc').oninput = total; $('#pOther').oninput = total;
  $('#pBill').onchange = function () {
    var f = this.files[0], p = $('#pBillPrev');
    if (!f) return (p.textContent = 'No file chosen');
    if (f.size > 10 * 1048576) { U.notify.error('The bill file can be at most 10 MB.'); this.value = ''; return (p.textContent = 'No file chosen'); }
    p.innerHTML = (/^image\//.test(f.type) ? '<img src="' + URL.createObjectURL(f) + '" alt=""> ' : '📄 ') + esc(f.name) + ' · ' + Math.max(1, Math.round(f.size / 1024)) + ' KB';
  };
  $('#pVNew').onclick = function () {
    INV.ask('Add vendor', [{ name: 'name', label: 'Vendor / shop name' }, { name: 'phone', label: 'Phone', type: 'tel', full: false }, { name: 'gstin', label: 'GSTIN (optional)', full: false }]).then(function (v) {
      if (v) ewtPost(BASE + 'vendors', v).then(function (j) { if (j.error) return U.notify.error(j.error); var o = new Option(j.name, j.id, true, true); $('#pV').add(o); U.notify.success(j.message); });
    });
  };
  $('#pForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var lines = []; document.querySelectorAll('.pf-line').forEach(function (l) { var o = {}; l.querySelectorAll('[data-f]').forEach(function (i) { o[i.dataset.f] = i.value; }); if (o.item_id || o.qty) lines.push(o); });
    if (!lines.length) return U.notify.error('Add at least one item.');
    var fd = new FormData();
    fd.append('vendor_id', $('#pV').value); fd.append('bill_no', $('#pBillNo').value); fd.append('bill_date', $('#pDate').value); fd.append('store_room_id', $('#pRoom') ? $('#pRoom').value : '');
    fd.append('pay_status', $('#pPay').value); fd.append('note', $('#pNote').value); fd.append('discount', $('#pDisc').value); fd.append('other', $('#pOther').value);
    fd.append('lines', JSON.stringify(lines)); if ($('#pBill').files[0]) fd.append('bill', $('#pBill').files[0]);
    var b = $('#pSave'); b.disabled = true; b.textContent = 'Saving…';
    ewtPost(BASE + 'purchases', fd).then(function (j) {
      b.disabled = false; b.textContent = 'Save purchase';
      if (j.error) return U.notify.error(j.error);
      U.notify.success(j.message); setTimeout(function () { location.href = j.url; }, 600);
    }).catch(function () { b.disabled = false; b.textContent = 'Save purchase'; U.notify.error('Could not save. If you attached a big bill, the server’s upload limit may be lower than the file.'); });
  });
  addLine();
})();
</script>
<?= $this->endSection() ?>
