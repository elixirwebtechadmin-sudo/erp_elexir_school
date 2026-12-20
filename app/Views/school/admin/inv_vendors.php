<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<section class="page-head">
  <div><h1>Vendors</h1><p>Shops and suppliers you buy from – also the contact to restock an item.</p></div>
  <div class="page-actions"><button type="button" class="btn btn-brand" id="bNew"><?= ic('plus') ?>Add vendor</button></div>
</section>
<section class="card blue" style="--ewt-dt-min:760px"><div id="vTable"></div></section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, BASE = <?= $J($base . '/inv/') ?>;
  var tel = function (p) { return String(p || '').replace(/[^\d+]/g, ''); }, wa = function (p) { var d = tel(p).replace(/^\+/, ''); return d.length === 10 ? '91' + d : d; };
  var dt = new U.DataTable('#vTable', { title: 'Vendors', filename: 'vendors', pageSize: 25, data: <?= $J($vendors) ?>, searchPlaceholder: 'Search vendor, phone, GSTIN…',
    columns: [
      { key: 'name', label: 'Vendor', primary: true, render: function (v) { return '<b>' + esc(v.name) + '</b>' + (+v.active ? '' : ' <span class="pill red">Off</span>') + '<div class="iv-small iv-muted">' + esc(v.contact || '') + (v.gstin ? ' · GSTIN ' + esc(v.gstin) : '') + '</div>'; } },
      { key: 'phone', label: 'Phone', render: function (v) { return v.phone ? esc(v.phone) + '<div class="iv-small"><a href="tel:' + tel(v.phone) + '">Call</a> · <a href="https://wa.me/' + wa(v.phone) + '" target="_blank" rel="noopener">WhatsApp</a></div>' : '<span class="iv-muted">—</span>'; } },
      { key: 'address', label: 'Address', hideOnMobile: true, render: function (v) { return esc(v.address || '') + (v.email ? '<div class="iv-small iv-muted">' + esc(v.email) + '</div>' : ''); } },
      { key: 'spent', label: 'Bought', render: function (v) { return INV.money(v.spent) + '<div class="iv-small iv-muted">' + v.bills + ' bill' + (v.bills == 1 ? '' : 's') + (v.last_bill ? ' · last ' + INV.date(v.last_bill) : '') + '</div>'; } },
      { key: 'x', label: '', sortable: false, render: function () { return '<span class="iv-acts"><button type="button" class="btn btn-ghost" data-action="edit">Edit</button><button type="button" class="btn btn-ghost" data-action="del" style="color:var(--c-red)">Delete</button></span>'; } }
    ] });
  function done(j) { if (j.error) return U.notify.error(j.error); U.notify.success(j.message); setTimeout(function () { location.reload(); }, 400); }
  function edit(v) {
    INV.ask(v ? 'Edit vendor' : 'Add vendor', [
      { name: 'name', label: 'Vendor / shop name', value: v ? v.name : '' },
      { name: 'contact', label: 'Contact person', value: v ? v.contact : '', full: false },
      { name: 'phone', label: 'Phone', value: v ? v.phone : '', type: 'tel', full: false },
      { name: 'email', label: 'Email', value: v ? v.email : '', type: 'email', full: false },
      { name: 'gstin', label: 'GSTIN', value: v ? v.gstin : '', full: false },
      { name: 'address', label: 'Address', value: v ? v.address : '' },
      { name: 'active', label: 'Status', type: 'select', options: '<option value="1">In use</option><option value="0"' + (v && !+v.active ? ' selected' : '') + '>Switched off</option>' }
    ]).then(function (x) { if (x) ewtPost(BASE + 'vendors', Object.assign(x, { id: v ? v.id : '' })).then(done); });
  }
  document.getElementById('bNew').onclick = function () { edit(null); };
  dt.on('action', function (e) {
    if (e.action === 'edit') return edit(e.row);
    U.confirm({ title: 'Delete “' + e.row.name + '”?', text: 'Only possible if there are no purchases from this vendor.', danger: true, confirmText: 'Delete' }).then(function (ok) { if (ok) ewtPost(BASE + 'vendors/' + e.row.id + '/delete', {}).then(done); });
  });
})();
</script>
<?= $this->endSection() ?>
