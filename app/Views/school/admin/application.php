<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$aUrl   = $base . '/applications/' . $ap['id'];
$pill   = ['Pending' => 'orange', 'Admitted' => 'green', 'Rejected' => 'red'][$ap['status']];
$kv     = static fn (string $k, $v) => '<div><small>' . esc($k) . '</small><b>' . ($v === null || $v === '' ? '<span class="muted" style="font-weight:400">—</span>' : esc((string) $v)) . '</b></div>';
$pend   = $ap['status'] === 'Pending';
?>
<style>
.st-hero{display:flex;gap:18px;align-items:center;flex-wrap:wrap}
.st-hero .av{width:88px;height:88px;border-radius:50%;overflow:hidden;flex:0 0 auto;display:grid;place-items:center;font-weight:800;font-size:26px;color:#fff;background:var(--school)}
.st-hero .av img{width:100%;height:100%;object-fit:cover}
.st-hero h1{margin:0;font-size:23px}
.st-hero .sub{color:var(--muted);font-size:13.5px;margin-top:4px;display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.st-acts{display:flex;gap:8px;flex-wrap:wrap;margin-left:auto}
.facts{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,190px),1fr));gap:10px}
.facts div{padding:10px 12px;border-radius:12px;background:var(--surface-2);border:1px solid var(--line);min-width:0}
.facts small{display:block;font-size:11.5px;color:var(--muted)}.facts b{font-size:13.5px;word-break:break-word}
.pick2{display:flex;gap:8px;flex-wrap:wrap}
.pick2 label{position:relative;cursor:pointer}.pick2 input{position:absolute;opacity:0}
.pick2 span{display:inline-flex;gap:6px;align-items:center;padding:9px 14px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);font-weight:600;font-size:13px}
.pick2 input:checked+span{border-color:var(--c-green);background:color-mix(in srgb,var(--c-green) 12%,var(--surface));color:var(--c-green)}
.pick2 input:focus-visible+span{outline:3px solid var(--gold);outline-offset:1px}
</style>
<section class="card" style="padding:20px">
  <div class="st-hero">
    <div class="av"><?php if ($ap['photo_url']): ?><img src="<?= esc(base_url($ap['photo_url']), 'attr') ?>" alt=""><?php else: ?><?= esc(initials($ap['name'])) ?><?php endif ?></div>
    <div style="min-width:0"><h1><?= esc($ap['name']) ?></h1>
      <div class="sub"><span class="pill <?= $pill ?>"><?= esc($ap['status']) ?></span><b><?= esc($ap['app_no']) ?></b>·<span>Class <?= esc($ap['class_name'] ?? '—') ?>, <?= esc($ap['session_label'] ?? '') ?></span>·<span><?= $ap['source'] === 'parent' ? 'Filled by parent online' : 'Entered by ' . esc($ap['created_by_name'] ?? 'staff') ?> on <?= d_fmt($ap['created_at'], 'd M Y, h:i A') ?></span></div>
      <?php if ($ap['status'] !== 'Pending'): ?><div class="small muted" style="margin-top:4px"><?= esc($ap['status']) ?> by <?= esc($ap['decided_by_name'] ?? '—') ?> on <?= d_fmt($ap['decided_at'], 'd M Y') ?><?= $ap['remarks'] ? ' · ' . esc($ap['remarks']) : '' ?></div><?php endif ?>
    </div>
    <div class="st-acts">
      <a class="btn btn-ghost btn-sm" href="<?= esc($base . '/applications', 'attr') ?>">All applications</a>
      <a class="btn btn-ghost btn-sm" href="<?= esc($aUrl . '/print', 'attr') ?>" target="_blank" rel="noopener"><?= ic('form', 'width:15px;height:15px') ?>Print form</a>
      <?php if ($ap['status'] !== 'Admitted'): ?><a class="btn btn-ghost btn-sm" href="<?= esc($aUrl . '/edit', 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?>Edit</a><?php endif ?>
      <?php if ($pend): ?>
        <button type="button" class="btn btn-ghost btn-sm" data-open="rejectModal" style="color:var(--c-red)">Reject</button>
        <button type="button" class="btn btn-brand btn-sm" data-open="admitModal"><?= ic('check', 'width:15px;height:15px') ?>Grant admission</button>
      <?php elseif ($ap['status'] === 'Rejected'): ?>
        <form method="post" action="<?= esc($aUrl . '/reopen', 'attr') ?>" data-confirm="It goes back to pending." data-confirm-title="Reopen <?= esc($ap['app_no'], 'attr') ?>?"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Reopen</button></form>
      <?php else: ?>
        <a class="btn btn-brand btn-sm" href="<?= esc($base . '/students/' . $ap['student_id'], 'attr') ?>">Open student <?= esc($ap['student_admission_no'] ?? '') ?></a>
      <?php endif ?>
    </div>
  </div>
</section>
<?php if ($parent): ?>
  <div class="note blue"><span><b>Existing family found:</b> <?= esc($parent['name']) ?> (<?= esc($parent['phone']) ?>) already has <?= count($parent['children']) ?> child<?= count($parent['children']) === 1 ? '' : 'ren' ?> here<?= $parent['children'] ? ': ' . esc(implode(', ', array_column($parent['children'], 'name'))) : '' ?>. When you grant admission you can link this child to the same parent login.</span></div>
<?php endif ?>

<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Student</h2></div>
  <div class="facts">
    <?= $kv('Gender', $ap['gender']) . $kv('Date of birth', d_fmt($ap['dob'])) . $kv('Aadhaar', $ap['aadhaar_last4'] ? 'xxxx xxxx ' . $ap['aadhaar_last4'] : '') . $kv('Nationality', $ap['nationality'])
      . $kv('Religion', $ap['religion']) . $kv('Category', $ap['category']) . $kv('Caste', $ap['caste']) . $kv('Sub-caste', $ap['sub_caste'])
      . $kv('Blood group', $ap['blood_group']) . $kv('Mother tongue', $ap['mother_tongue']) . $kv('Other languages', $ap['other_languages']) . $kv('APL / BPL', $ap['apl_bpl'])
      . $kv('Transport', $ap['transport'] ? 'Needed' : 'Not needed') . $kv('Area', $ap['area']) . $kv('Previous school', $ap['previous_school']) . $kv('Previous class', $ap['previous_class'])
      . $kv('STS no.', $ap['sts_no']) ?>
    <div style="grid-column:1/-1"><small>Address</small><b><?= esc($ap['address'] ?: '—') ?></b></div>
  </div>
</section>
<div class="grid-2">
  <section class="card purple"><div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Father</h2></div>
    <div class="facts" style="grid-template-columns:1fr 1fr"><?= $kv('Name', $ap['father_name']) . $kv('Mobile', $ap['father_phone']) . $kv('Aadhaar', $ap['father_aadhaar_last4'] ? 'xxxx ' . $ap['father_aadhaar_last4'] : '') . $kv('Email', $ap['father_email']) . $kv('Occupation', $ap['father_occupation']) . $kv('Employer', $ap['father_employer']) ?></div></section>
  <section class="card purple"><div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Mother</h2></div>
    <div class="facts" style="grid-template-columns:1fr 1fr"><?= $kv('Name', $ap['mother_name']) . $kv('Mobile', $ap['mother_phone']) . $kv('Aadhaar', $ap['mother_aadhaar_last4'] ? 'xxxx ' . $ap['mother_aadhaar_last4'] : '') . $kv('Email', $ap['mother_email']) . $kv('Occupation', $ap['mother_occupation']) . $kv('Employer', $ap['mother_employer']) ?></div></section>
</div>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php if ($pend): $defWho = $ap['father_phone'] ? 'father' : 'mother'; ?>
<div class="modal" id="admitModal" role="dialog" aria-modal="true" aria-labelledby="admT">
  <form class="sheet" method="post" action="<?= esc($aUrl . '/admit', 'attr') ?>" style="max-width:560px" autocomplete="off">
    <?= csrf_field() ?>
    <div class="sheet-head"><h2 id="admT">Grant admission · <?= esc($ap['name']) ?></h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field"><label for="admSes">Academic year</label><select id="admSes" name="session_id" required><?php foreach ($running as $sid => $r): ?><option value="<?= $sid ?>" <?= (int) $sid === (int) $ap['session_id'] ? 'selected' : '' ?>><?= esc($r['label']) ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="admSec">Class &amp; section granted</label><select id="admSec" name="section_id" required></select></div>
      <div class="field"><label for="admRoll">Roll number <small class="muted">(empty = next free)</small></label><input id="admRoll" name="roll_no" type="number" min="1" max="999"></div>
      <div class="field"><label>Admission number</label><input value="Generated automatically" readonly style="background:var(--soft);color:var(--muted)"></div>
    </div>
    <?php if ($parent): ?>
      <label class="note blue" style="cursor:pointer"><input type="checkbox" name="sibling" value="1" id="admSib" checked style="width:18px;height:18px;min-height:0;accent-color:var(--c-blue)"><span>Link to existing parent <b><?= esc($parent['name']) ?></b> (<?= esc($parent['phone']) ?>) as a sibling — same parent login.</span></label>
    <?php endif ?>
    <div id="admNew" style="display:<?= $parent ? 'none' : 'flex' ?>;flex-direction:column;gap:12px">
      <div class="field"><label>Parent login (mobile = user ID)</label><div class="pick2">
        <?php foreach (['father' => 'Father', 'mother' => 'Mother'] as $k => $l): if (! $ap[$k . '_phone']) { continue; } ?>
          <label><input type="radio" name="login_parent" value="<?= $k ?>" <?= $defWho === $k ? 'checked' : '' ?> data-has="<?= $ap[$k . '_aadhaar_hash'] ? 1 : 0 ?>"><span><?= $l ?> · <?= esc($ap[$k . '_phone']) ?></span></label>
        <?php endforeach ?></div></div>
      <div class="field" id="admAadBox"><label for="admAad">That parent’s Aadhaar number</label><input id="admAad" name="aadhaar" inputmode="numeric" maxlength="14" placeholder="1234 5678 9012" autocomplete="off">
        <span class="small muted">Not in the application. Needed for the parent login and to add siblings later.</span></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit"><?= ic('check') ?>Admit student</button></div>
  </form>
</div>
<div class="modal" id="rejectModal" role="dialog" aria-modal="true" aria-labelledby="rejT">
  <form class="sheet" method="post" action="<?= esc($aUrl . '/reject', 'attr') ?>" style="max-width:440px">
    <?= csrf_field() ?>
    <div class="sheet-head"><h2 id="rejT">Reject <?= esc($ap['app_no']) ?>?</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="field"><label for="rejWhy">Reason <small class="muted">(optional)</small></label><input id="rejWhy" name="remarks" maxlength="255" placeholder="e.g. No seats in Class 3"></div>
    <p class="small muted" style="margin:0">You can reopen it later.</p>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" style="background:var(--c-red)">Reject</button></div>
  </form>
</div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($pend): ?>
<script>
(function () {
  var RUN = <?= json_encode($running, JSON_UNESCAPED_UNICODE) ?>, want = <?= (int) $ap['seeking_class_id'] ?>, $ = function (s) { return document.getElementById(s); }, esc = EwtUI.escape;
  function fill() {
    var r = RUN[$('admSes').value], h = '<option value="">Select class &amp; section</option>', first = '';
    (r ? r.classes : []).forEach(function (c) {
      h += '<optgroup label="Class ' + esc(c.name) + '">' + c.sections.map(function (s) {
        var full = s.cap && s.n >= s.cap; if (!first && +c.id === want && !full) first = s.id;
        return '<option value="' + s.id + '"' + (full ? ' disabled' : '') + '>Class ' + esc(c.name) + '-' + esc(s.name) + ' · ' + s.n + '/' + (s.cap || '—') + (full ? ' (full)' : '') + '</option>';
      }).join('') + '</optgroup>';
    });
    $('admSec').innerHTML = h; if (first) $('admSec').value = first;
  }
  $('admSes').onchange = fill; fill();
  function who() {
    var sib = $('admSib') && $('admSib').checked; $('admNew').style.display = sib ? 'none' : 'flex';
    var r = document.querySelector('input[name=login_parent]:checked'), need = !sib && r && r.dataset.has !== '1';
    $('admAadBox').style.display = need ? 'flex' : 'none'; $('admAad').required = !!need;
  }
  document.querySelectorAll('input[name=login_parent]').forEach(function (r) { r.onchange = who; }); if ($('admSib')) $('admSib').onchange = who; who();
  $('admAad').addEventListener('input', function () { var d = this.value.replace(/\D/g, '').slice(0, 12); this.value = d.replace(/(\d{4})(?=\d)/g, '$1 '); });
  if (location.hash === '#admit') openModal('admitModal');
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
