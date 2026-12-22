<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.ms-grid{display:grid;grid-template-columns:minmax(0,380px) minmax(0,1fr);gap:22px;align-items:start}@media(max-width:1100px){.ms-grid{grid-template-columns:minmax(0,1fr)}}
.chk3{display:grid;gap:8px;margin:4px 0 14px}
.chk3 label{display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--line);border-radius:12px;background:var(--surface-2);cursor:pointer;font-weight:600;font-size:13.5px}
.chk3 label small{display:block;font-weight:400;color:var(--muted);font-size:12px}
.chk3 input{margin-top:3px;width:16px;height:16px;accent-color:var(--school)}
.fh-table{width:100%;border-collapse:collapse;font-size:13.5px}
.fh-table th,.fh-table td{padding:10px 12px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
.fh-table th{font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);background:var(--surface-2)}
.fh-table td.c,.fh-table th.c{text-align:center}
.yes{color:var(--c-green);font-weight:700}.no{color:var(--muted)}
.ra{display:flex;gap:4px;justify-content:flex-end}
@media(max-width:640px){.fh-table .hm{display:none}}
</style>
<section class="page-head">
  <div><h1>Fee heads</h1><p>The kinds of fee you charge, like Tuition, Admission, Annual or Exam. Tick who pays each one: old students, new admissions, and whether it is only for hostel students.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/structure', 'attr') ?>"><?= ic('rupee') ?>Fee structure</a></div>
</section>
<div class="ms-grid">
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('plus') ?></span><h2 id="fhTitle">Add fee head</h2></div>
    <form method="post" id="fhForm" action="<?= esc($base . '/fees/heads', 'attr') ?>">
      <?= csrf_field() ?><input type="hidden" name="id" value="">
      <div class="field"><label for="fhName">Fee head name</label><input id="fhName" name="name" maxlength="60" required placeholder="e.g. Tuition Fee"></div>
      <div class="chk3">
        <label><input type="checkbox" name="for_old" value="1" checked><span>Old students<small>Students continuing from an earlier session</small></span></label>
        <label><input type="checkbox" name="for_new" value="1" checked><span>New admission students<small>Students in their first session at the school</small></span></label>
        <label><input type="checkbox" name="hostel_only" value="1"><span>Hostel students only<small>Charged only to students marked as hostel</small></span></label>
        <label><input type="checkbox" name="is_deposit" value="1"><span>Refundable security deposit<small>New admissions only, taken once (in its first fee month); paid back or adjusted in Security Deposit Refund before the TC</small></span></label>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn-brand" type="submit"><?= ic('check') ?><span id="fhBtn">Add fee head</span></button><button class="btn btn-ghost" type="button" id="fhCancel" style="display:none">Cancel edit</button></div>
    </form>
  </section>
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Fee head list<small><?= count($heads) ?> heads</small></h2></div>
    <?php if (! $heads): ?><p class="muted">No fee heads yet. Add Tuition Fee first.</p><?php else: ?>
    <div style="overflow-x:auto">
    <table class="fh-table">
      <thead><tr><th>#</th><th>Fee head</th><th class="c">Old student</th><th class="c">New admission</th><th class="c">Hostel only</th><th class="c hm">Bill lines</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($heads as $i => $h): ?>
        <tr>
          <td class="muted"><?= $i + 1 ?></td>
          <td><b><?= esc($h['name']) ?></b><?= ! empty($h['is_deposit']) ? ' <span class="yes" style="background:#EDE9FE;color:#6D28D9">Security deposit</span>' : '' ?></td>
          <td class="c"><?= $h['for_old'] ? '<span class="yes">Yes</span>' : '<span class="no">No</span>' ?></td>
          <td class="c"><?= $h['for_new'] ? '<span class="yes">Yes</span>' : '<span class="no">No</span>' ?></td>
          <td class="c"><?= $h['hostel_only'] ? '<span class="yes">Yes</span>' : '<span class="no">No</span>' ?></td>
          <td class="c hm muted"><?= (int) $h['bill_lines'] ?></td>
          <td><div class="ra">
            <button type="button" class="act" data-edit='<?= esc(json_encode(['id' => (int) $h['id'], 'name' => $h['name'], 'for_old' => (int) $h['for_old'], 'for_new' => (int) $h['for_new'], 'hostel_only' => (int) $h['hostel_only'], 'is_deposit' => (int) ($h['is_deposit'] ?? 0)]), 'attr') ?>' title="Edit" aria-label="Edit <?= esc($h['name'], 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?></button>
            <form method="post" action="<?= esc($base . '/fees/heads/' . $h['id'] . '/delete', 'attr') ?>" data-confirm="Its amounts in the fee structure and its unpaid bill lines are removed too. A head with payments can’t be deleted." data-confirm-title="Delete <?= esc($h['name'], 'attr') ?>?" data-danger data-confirm-text="Delete" style="display:contents"><?= csrf_field() ?><button class="act" type="submit" title="Delete" aria-label="Delete <?= esc($h['name'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:15px;height:15px') ?></button></form>
          </div></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
    </div>
    <p class="small muted" style="margin:12px 0 0">The transport fee head is set in <a class="linkbtn" href="<?= esc($base . '/transport/fee-head', 'attr') ?>">Transport Mgmt → Transport Fee Head</a>; its amount comes from the student’s area.</p>
    <p class="small muted" style="margin:12px 0 0">Next: set each head’s amount per class in <a class="linkbtn" href="<?= esc($base . '/fees/structure', 'attr') ?>">Fee structure</a>, and the months it is charged in <a class="linkbtn" href="<?= esc($base . '/fees/months', 'attr') ?>">Fee months</a>.</p>
    <?php endif ?>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('fhForm'), cancel = document.getElementById('fhCancel');
  var reset = function () { f.reset(); f.elements.id.value = ''; document.getElementById('fhTitle').textContent = 'Add fee head'; document.getElementById('fhBtn').textContent = 'Add fee head'; cancel.style.display = 'none'; };
  cancel.onclick = function () { reset(); dep(); };
  function dep() { var d = f.elements.is_deposit.checked; if (d) { f.elements.for_old.checked = false; f.elements.for_new.checked = true; f.elements.hostel_only.checked = false; } f.elements.for_old.disabled = d; f.elements.hostel_only.disabled = d; }
  f.elements.is_deposit.onchange = dep;
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-edit]'); if (!b) return;
    var h = JSON.parse(b.dataset.edit);
    f.elements.id.value = h.id; f.elements.name.value = h.name;
    f.elements.for_old.checked = !!h.for_old; f.elements.for_new.checked = !!h.for_new; f.elements.hostel_only.checked = !!h.hostel_only; f.elements.is_deposit.checked = !!h.is_deposit; dep();
    document.getElementById('fhTitle').textContent = 'Edit ' + h.name; document.getElementById('fhBtn').textContent = 'Save changes'; cancel.style.display = '';
    f.elements.name.focus(); f.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();
</script>
<?= $this->endSection() ?>
