<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<section class="page-head">
  <div><h1>Inventory log</h1><p>Every movement: purchases, issues, transfers between staff, rooms and stores, returns, consumed, maintenance, scrap and disposal – with who did it and when.</p></div>
</section>
<section class="card blue" style="--ewt-dt-min:960px">
  <div class="iv-f" id="lF">
    <div class="field"><select id="fA" aria-label="Action"><option value="">All actions</option><?php foreach ($actions as $k => $l): ?><option value="<?= $k ?>"><?= esc($l) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fI" aria-label="Item"><option value="">All items</option><?php foreach ($items as $i): ?><option value="<?= $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fU" aria-label="Staff"><option value="">All staff</option><?php foreach ($staff as $s): ?><option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
    <div class="field"><select id="fR" aria-label="Room"><option value="">All rooms</option><?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>"><?= esc($r['label']) ?></option><?php endforeach ?></select></div>
    <div class="field" style="min-width:130px"><input type="date" id="fFrom" aria-label="From"></div>
    <div class="field" style="min-width:130px"><input type="date" id="fTo" aria-label="To"></div>
  </div>
  <div id="lTable"></div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var U = EwtUI, esc = INV.esc, $ = function (s) { return document.querySelector(s); }, BASE = <?= $J($base . '/inv/') ?>, ACT = <?= $J($actions) ?>;
  var tone = { purchased: 'blue', stock_in: 'blue', added: 'blue', issued: 'green', assigned_room: 'purple', transferred: 'green', moved: 'purple', stock_moved: 'purple', returned: 'blue', return_accepted: 'blue', received: 'blue', consumed: 'orange', maintenance_out: 'orange', maintenance_back: 'green', scrapped: 'red', disposed: 'red', purchase_cancelled: 'red', return_requested: 'orange', problem_reported: 'orange' };
  var dt = new U.DataTable('#lTable', { title: 'Inventory log', filename: 'inventory-log', pageSize: 25, pageSizes: [25, 50, 100], toolbar: $('#lF'), searchPlaceholder: 'Search item, tag, staff, note…',
    server: { url: BASE + 'log/list', params: function () { return { action: $('#fA').value, item: $('#fI').value, staff: $('#fU').value, room: $('#fR').value, from: $('#fFrom').value, to: $('#fTo').value }; } },
    columns: [
      { key: 'created_at', label: 'When', render: function (r) { return INV.when(r.created_at); } },
      { key: 'action', label: 'Action', render: function (r) { return '<span class="pill ' + (tone[r.action] || 'blue') + '">' + esc(ACT[r.action] || r.action) + '</span>'; } },
      { key: 'item', label: 'Item', primary: true, render: function (r) { return (r.tag ? '<a class="iv-tag" href="' + BASE + 'assets?a=' + r.asset_id + '">' + esc(r.tag) + '</a> ' : '') + '<b>' + esc(r.item || (r.purchase_no ? 'Purchase' : '—')) + '</b>' + (r.qty != null && !r.tag ? ' · ' + INV.qty(Math.abs(r.qty)) + ' ' + esc(r.unit || '') : '') + (r.purchase_no ? '<div class="iv-small"><a href="' + BASE + 'purchases/' + r.purchase_id + '">' + esc(r.purchase_no) + '</a></div>' : ''); } },
      { key: 'from', label: 'From', sortable: false, render: function (r) { return [r.from_staff, r.from_room].filter(Boolean).map(esc).join('<br>') || '<span class="iv-muted">—</span>'; } },
      { key: 'to', label: 'To', sortable: false, render: function (r) { return [r.staff, r.room].filter(Boolean).map(esc).join('<br>') || '<span class="iv-muted">—</span>'; } },
      { key: 'note', label: 'Note', sortable: false, render: function (r) { return esc(r.note || '') + (+r.amount ? '<div class="iv-small">' + INV.money(r.amount) + '</div>' : ''); } },
      { key: 'by_name', label: 'By', sortable: false, hideOnMobile: true }
    ] });
  ['#fA', '#fI', '#fU', '#fR', '#fFrom', '#fTo'].forEach(function (s) { $(s).onchange = function () { dt.reload(); }; });
})();
</script>
<?= $this->endSection() ?>
