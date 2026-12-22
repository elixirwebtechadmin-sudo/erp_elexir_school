<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php $J = static fn ($x) => json_encode($x, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<style>
.hr-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.hr-bar select{min-height:44px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);padding:0 10px;font:inherit;color:var(--ink);max-width:100%}
.rg{overflow:auto;border:1px solid var(--line);border-radius:16px;background:var(--surface);max-height:65vh}
.rg table{border-collapse:separate;border-spacing:0;font-size:12.5px;min-width:100%}.rg th,.rg td{padding:7px 9px;border-bottom:1px solid var(--line);white-space:nowrap;text-align:left}
.rg th{position:sticky;top:0;background:var(--surface-2);font-size:11.5px;color:var(--muted)}
.bk-iss{border:1.5px solid color-mix(in srgb,var(--c-orange) 45%,var(--line));background:color-mix(in srgb,var(--c-orange) 6%,var(--surface));border-radius:14px;padding:10px 12px;font-size:13px;margin-bottom:12px}
</style>
<section class="page-head">
  <div><h1>Bank &amp; EPF files</h1><p>Files to upload to the bank for salary transfer, and the EPF ECR file for the EPFO portal. Staff need bank account + IFSC (and UAN for EPF) in their staff record.</p></div>
  <div class="page-actions"><a class="btn btn-brand" id="bDl" href="#"><?= ic('download') ?>Download file</a></div>
</section>
<div class="hr-bar">
  <select id="fMonth" aria-label="Salary month"><?php foreach ($months as $m): ?><option value="<?= $m['key'] ?>"<?= $month && $m['key'] === $month['key'] ? ' selected' : '' ?>><?= esc($m['label']) ?></option><?php endforeach ?></select>
  <select id="fFmt" aria-label="Format"><?php foreach ($formats as $k => $v): ?><option value="<?= $k ?>"><?= esc($v) ?></option><?php endforeach ?></select>
  <select id="fRows" aria-label="Which salaries"><option value="all">Locked &amp; paid salaries</option><option value="locked">Locked (not paid yet)</option><option value="paid">Paid</option></select>
</div>
<p class="iv-small iv-muted" id="bNote"></p>
<div id="bIss"></div>
<div class="iv-tiles" id="bTiles"></div>
<div class="rg" id="bGrid"></div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?= view('school/admin/_inv') ?>
<script>
(function () {
  var esc = INV.esc, BASE = <?= $J($base . '/hr/bank') ?>, IFSC = <?= $J($paySettings['debit_ifsc']) ?>, $ = function (s) { return document.querySelector(s); };
  var NOTE = { same: 'Staff whose IFSC starts like the school’s salary account (' + (IFSC || 'set it in Salary Heads → Payroll settings') + '). The first line debits the school’s account if its number is set.', other: 'Staff in other banks, for NEFT.', hdfc: 'HDFC bulk upload layout: I = within HDFC, N = NEFT.', bob_same: 'Staff with Bank of Baroda accounts (IFSC BARB…).', bob_other: 'Staff in banks other than Bank of Baroda.', epf: 'Staff with PF cut this month. Fields separated by #~# as the EPFO portal wants. Check the numbers before uploading.' };
  function q() { return '?month=' + $('#fMonth').value + '&format=' + $('#fFmt').value + '&rows=' + $('#fRows').value; }
  function load() {
    $('#bDl').href = BASE + '/file' + q(); $('#bNote').textContent = NOTE[$('#fFmt').value] || '';
    fetch(BASE + '/preview' + q(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      $('#bIss').innerHTML = j.issues.length ? '<div class="bk-iss"><b>Left out:</b> ' + j.issues.map(esc).join(' · ') + '</div>' : '';
      var amtCol = j.head.indexOf('Amount') >= 0 ? j.head.indexOf('Amount') : j.head.indexOf('Instrument Amount'), tot = 0;
      if (amtCol >= 0) j.rows.forEach(function (r) { if (String(r[1]).indexOf('DEBIT') < 0 && r[3] !== 'D') tot += +r[amtCol]; });
      $('#bTiles').innerHTML = '<div class="iv-tile"><small>Lines</small><b>' + j.rows.length + '</b></div>' + (amtCol >= 0 ? '<div class="iv-tile"><small>Total to transfer</small><b>' + INV.money(tot) + '</b></div>' : '');
      $('#bGrid').innerHTML = j.rows.length ? '<table><thead><tr>' + j.head.map(function (h) { return '<th>' + esc(h) + '</th>'; }).join('') + '</tr></thead><tbody>' + j.rows.map(function (r) { return '<tr>' + r.map(function (c) { return '<td>' + esc(c) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table>' : '<div class="iv-empty">Nothing for this file. Lock the month’s salaries first (Monthly Salary).</div>';
    });
  }
  ['#fMonth', '#fFmt', '#fRows'].forEach(function (s) { $(s).onchange = load; });
  load();
})();
</script>
<?= $this->endSection() ?>
