<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
[hidden]{display:none!important}
.rx{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr);gap:16px;align-items:start}@media(max-width:1000px){.rx{grid-template-columns:1fr}}.rx>*{min-width:0}
.sin{display:flex;align-items:center;gap:8px;border:1.5px solid var(--line);border-radius:14px;padding:0 12px;background:var(--surface)}
.sin:focus-within{border-color:var(--school);box-shadow:0 0 0 3px color-mix(in srgb,var(--school) 16%,transparent)}
.sin input{border:0!important;outline:0;background:transparent;min-height:52px;font:inherit;font-size:17px;font-weight:700;width:100%;min-width:0;box-shadow:none!important;padding:0!important;color:var(--ink)}
.sin .ico{width:20px;height:20px;color:var(--muted)}
.bkc{display:flex;gap:14px;align-items:flex-start;margin-top:14px}
.bkc .acc{font-weight:800;font-size:13px;padding:6px 10px;border-radius:10px;background:color-mix(in srgb,var(--school) 12%,var(--surface));color:var(--school);white-space:nowrap}
.bkc h3{margin:0;font-size:17px;overflow-wrap:anywhere}.bkc small{color:var(--muted)}
.facts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:14px 0}@media(max-width:560px){.facts{grid-template-columns:repeat(2,minmax(0,1fr))}}
.facts div{border:1px solid var(--line);border-radius:12px;padding:8px 10px;background:var(--surface-2);min-width:0}.facts small{display:block;font-size:11px;color:var(--muted);font-weight:700}.facts b{font-size:14.5px}
.facts .late b{color:var(--c-red)}.facts .ok b{color:var(--c-green)}
.cond{display:flex;gap:8px;flex-wrap:wrap}.cond label{position:relative;cursor:pointer}.cond input{position:absolute;opacity:0}
.cond span{display:inline-block;padding:8px 14px;border-radius:99px;border:1.5px solid var(--line);font-weight:700;font-size:13px}
.cond input:checked+span{color:#fff}.cond input[value=Good]:checked+span{background:var(--c-green);border-color:var(--c-green)}
.cond input[value=Damaged]:checked+span{background:var(--c-amber);border-color:var(--c-amber)}.cond input[value=Lost]:checked+span{background:var(--c-red);border-color:var(--c-red)}
.cond input:focus-visible+span{outline:2px solid var(--school);outline-offset:2px}
.rf{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:12px}@media(max-width:560px){.rf{grid-template-columns:1fr}}.rf>*{min-width:0}.rf input{max-width:100%}
.pay{display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border-radius:14px;background:var(--surface-2);margin-top:12px;font-size:14px}.pay b{font-size:22px}
.mem{display:flex;gap:10px;align-items:center;padding:10px 12px;border:1px solid var(--line);border-radius:14px}.mem b{display:block}.mem small{color:var(--muted)}
.oth{display:grid;gap:6px;margin-top:10px}.oth button{all:unset;box-sizing:border-box;cursor:pointer;display:flex;gap:10px;align-items:center;padding:8px 10px;border:1px solid var(--line);border-radius:12px;font-size:13px}
.oth button:hover{border-color:var(--school)}.oth span.t{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.oth .late{color:var(--c-red);font-weight:700;font-size:12px;white-space:nowrap}.oth .due{color:var(--muted);font-size:12px;white-space:nowrap}
.empty2{border:1.5px dashed var(--line);border-radius:14px;padding:22px;text-align:center;color:var(--muted);font-size:13px;margin-top:14px}
.done{border-radius:14px;padding:10px 12px;background:color-mix(in srgb,var(--c-green) 10%,var(--surface));border:1px solid color-mix(in srgb,var(--c-green) 30%,transparent);font-size:13px;margin-top:10px}
</style>
<section class="page-head">
  <div><h1>Return book</h1><p>Scan or type the accession number and press Enter. The late fine is worked out at ₹<?= rtrim(rtrim(number_format((float) $s['fine_per_day'], 2), '0'), '.') ?> a day after the return date; you can change or waive it.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/library/issue', 'attr') ?>"><?= ic('book') ?>Issue book</a><a class="btn btn-ghost" href="<?= esc($base . '/library/register?status=out', 'attr') ?>">Books out</a></div>
</section>
<div class="rx">
  <section class="card">
    <div class="sin"><?= ic('search') ?><input id="acc" placeholder="Accession no." autocomplete="off" aria-label="Accession number" inputmode="text"></div>
    <div id="box"><div class="empty2">Scan a book to return it.</div></div>
    <div id="doneList"></div>
  </section>
  <section class="card" id="side" hidden>
    <div class="card-head" style="margin-bottom:10px"><h2>Borrowed by</h2></div>
    <div id="mem"></div>
    <div class="small muted" style="margin-top:12px;font-weight:700" id="othT"></div>
    <div class="oth" id="oth"></div>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); }, base = <?= json_encode($base . '/library/') ?>, today = <?= json_encode($today) ?>;
  var money = function (v) { return '₹' + (Math.round((+v || 0) * 100) / 100).toLocaleString('en-IN'); };
  var dmy = function (d) { return d ? new Date(d + 'T00:00').toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : ''; };
  var cur = null;
  var load = function (q) {
    fetch(base + 'open-issue?' + q, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) { U.notify.error(j.error); $('#acc').select(); return; }
      cur = j.issue; draw();
    });
  };
  var draw = function () {
    var i = cur, late = +i.late_days;
    $('#box').innerHTML = '<div class="bkc"><span class="acc">' + esc(i.accession_no) + '</span><div style="min-width:0"><h3>' + esc(i.title) + '</h3><small>' + esc(i.author || '') + (i.price ? ' · Price ' + money(i.price) : '') + '</small></div></div>' +
      '<div class="facts"><div><small>Issued</small><b>' + dmy(i.issued_on) + '</b></div><div><small>Return by</small><b>' + dmy(i.due_on) + '</b></div><div class="' + (late ? 'late' : 'ok') + '"><small>Late</small><b>' + (late ? late + ' day' + (late === 1 ? '' : 's') : 'On time') + '</b></div><div><small>Issued by</small><b>' + esc(i.issued_by_name || '—') + '</b></div></div>' +
      '<div class="small muted" style="font-weight:700;margin-bottom:6px">Condition</div><div class="cond" role="radiogroup" aria-label="Condition"><label><input type="radio" name="cond" value="Good" checked><span>Good</span></label><label><input type="radio" name="cond" value="Damaged"><span>Damaged</span></label><label><input type="radio" name="cond" value="Lost"><span>Lost</span></label></div>' +
      '<div class="rf"><div class="field" style="margin:0"><label for="rOn">Returned on</label><input type="date" id="rOn" value="' + today + '" min="' + i.issued_on + '" max="' + today + '"></div>' +
      '<div class="field" style="margin:0"><label for="rFine">Fine (₹)</label><input type="number" id="rFine" min="0" step="0.5" value="' + i.fine + '"></div>' +
      '<div class="field" style="margin:0"><label for="rWaive">Waive (₹)</label><input type="number" id="rWaive" min="0" step="0.5" value="0"></div></div>' +
      '<div class="small muted" id="fineHint" style="margin-top:6px"></div>' +
      '<div class="field" style="margin:10px 0 0"><label for="rNote">Note (optional)</label><input id="rNote" maxlength="150" placeholder="e.g. cover torn"></div>' +
      '<div class="pay"><span>To collect</span><b id="toPay"></b></div>' +
      '<button class="btn btn-brand" type="button" id="retBtn" style="width:100%;margin-top:12px;min-height:48px;font-size:15px;justify-content:center"><?= str_replace("'", "\\'", ic('check')) ?>Return book</button>';
    var calc = function () { var f = +$('#rFine').value || 0, w = Math.min(+$('#rWaive').value || 0, f); $('#toPay').textContent = money(f - w); };
    var cond = function () { var c = document.querySelector('input[name=cond]:checked').value;
      $('#fineHint').innerHTML = c === 'Lost' && +i.price ? 'Lost: you can add the book price. <button type="button" class="linkbtn" id="addPrice">Add ' + money(i.price) + '</button>' : c === 'Damaged' ? 'Damaged copies are kept aside (status Damaged).' : '';
      var ap = $('#addPrice'); if (ap) ap.onclick = function () { $('#rFine').value = Math.round(((+$('#rFine').value || 0) + (+i.price)) * 100) / 100; calc(); }; };
    document.querySelectorAll('input[name=cond]').forEach(function (r) { r.onchange = cond; });
    $('#rOn').onchange = function () { fetch(base + 'open-issue?id=' + i.id + '&on=' + this.value, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) { if (j.issue) { $('#rFine').value = j.issue.fine; calc(); } }); };
    ['#rFine', '#rWaive'].forEach(function (s) { $(s).oninput = calc; }); calc(); cond();
    $('#retBtn').onclick = ret;
    // side: member and their other books
    $('#side').hidden = false;
    $('#mem').innerHTML = '<div class="mem"><div style="min-width:0"><b>' + esc(i.member) + '</b><small>' + esc([i.member_type === 'staff' ? 'Staff' : (i.cls ? 'Class ' + i.cls : ''), i.code].filter(Boolean).join(' · ')) + '</small></div></div>';
    $('#othT').textContent = i.others.length ? 'Other books with them (tap to return):' : 'No other books with them.';
    $('#oth').innerHTML = i.others.map(function (o) { return '<button type="button" data-id="' + o.id + '"><b>' + esc(o.accession_no) + '</b><span class="t">' + esc(o.title) + '</span>' + (+o.late > 0 ? '<span class="late">' + o.late + 'd late</span>' : '<span class="due">due ' + dmy(o.due_on) + '</span>') + '</button>'; }).join('');
  };
  $('#oth').addEventListener('click', function (e) { var b = e.target.closest('[data-id]'); if (b) load('id=' + b.dataset.id); });
  var ret = function () {
    var c = document.querySelector('input[name=cond]:checked').value, fine = +$('#rFine').value || 0, w = Math.min(+$('#rWaive').value || 0, fine);
    var go = function () { $('#retBtn').disabled = true;
      ewtPost(base + 'return', { issue_id: cur.id, returned_on: $('#rOn').value, condition: c, fine: fine, waived: w, note: $('#rNote').value }).then(function (j) {
        if (j.error) { U.notify.error(j.error); $('#retBtn').disabled = false; return; }
        U.notify.success(j.message); $('#doneList').insertAdjacentHTML('afterbegin', '<div class="done">✓ ' + esc(j.message) + '</div>');
        var others = cur.others; cur = null; $('#box').innerHTML = '<div class="empty2">Scan the next book.</div>';
        if (others.length) { $('#othT').textContent = 'Still with them (tap to return):'; $('#oth').innerHTML = others.map(function (o) { return '<button type="button" data-id="' + o.id + '"><b>' + esc(o.accession_no) + '</b><span class="t">' + esc(o.title) + '</span>' + (+o.late > 0 ? '<span class="late">' + o.late + 'd late</span>' : '<span class="due">due ' + dmy(o.due_on) + '</span>') + '</button>'; }).join(''); }
        else $('#side').hidden = true;
        $('#acc').value = ''; $('#acc').focus();
      }); };
    if (c !== 'Good' || fine - w > 0) U.confirm({ title: 'Return ' + cur.accession_no + '?', text: (c !== 'Good' ? 'Marked ' + c.toLowerCase() + '. ' : '') + (fine - w > 0 ? 'Collect ' + money(fine - w) + ' fine.' : ''), confirmText: 'Return', danger: c === 'Lost' }).then(function (y) { if (y) go(); });
    else go();
  };
  $('#acc').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var v = this.value.trim(); if (v) load('acc=' + encodeURIComponent(v)); } });
  var p = new URLSearchParams(location.search); if (p.get('id')) load('id=' + encodeURIComponent(p.get('id'))); else $('#acc').focus();
})();
</script>
<?= $this->endSection() ?>
