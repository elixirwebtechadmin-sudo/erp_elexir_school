<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
use App\Controllers\School\Documents as D;

$np       = session('newpw');
$sUrl     = $base . '/students/' . $st['id'];
$left     = in_array($st['status'], ['Left', 'Alumni'], true);
$active   = $st['status'] === 'Active';
$pill     = ['Active' => 'green', 'Inactive' => 'orange', 'Left' => 'red', 'Alumni' => 'blue'][$st['status']] ?? 'blue';
$kv       = static fn (string $k, $v) => '<div><small>' . esc($k) . '</small><b>' . ($v === null || $v === '' ? '<span class="muted" style="font-weight:400">—</span>' : esc((string) $v)) . '</b></div>';
$docColor = ['tc' => 'red', 'bonafide' => 'green', 'travel_noc' => 'blue', 'defaulter' => 'orange'];
?>
<style>
.st-hero{display:flex;gap:18px;align-items:center;flex-wrap:wrap}
.st-hero .av{width:92px;height:92px;border-radius:50%;overflow:hidden;flex:0 0 auto;display:grid;place-items:center;font-weight:800;font-size:28px;color:#fff;background:var(--school);box-shadow:0 0 0 4px var(--surface),0 0 0 6px color-mix(in srgb,var(--school) 35%,transparent)}
.st-hero .av img{width:100%;height:100%;object-fit:cover}
.st-hero h1{margin:0;font-size:24px}
.st-hero .sub{color:var(--muted);font-size:13.5px;margin-top:4px;display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.st-acts{display:flex;gap:8px;flex-wrap:wrap;margin-left:auto}
.facts{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,190px),1fr));gap:10px}
.facts div{padding:10px 12px;border-radius:12px;background:var(--surface-2);border:1px solid var(--line);min-width:0}
.facts small{display:block;font-size:11.5px;color:var(--muted)}.facts b{font-size:13.5px;word-break:break-word}
.doc-tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr));gap:10px}
.doc-tile{display:flex;gap:12px;align-items:center;text-align:left;padding:14px;border-radius:14px;border:1.5px solid var(--line);background:var(--surface-2);cursor:pointer;font:inherit;color:inherit}
.doc-tile:hover:not(:disabled){border-color:var(--tc);background:color-mix(in srgb,var(--tc) 8%,var(--surface))}
.doc-tile:disabled{opacity:.5;cursor:not-allowed}
.doc-tile .i{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:color-mix(in srgb,var(--tc) 15%,transparent);color:var(--tc);flex:0 0 auto}
.doc-tile b{display:block;font-size:13.5px}.doc-tile small{color:var(--muted);font-size:11.5px}
.t-red{--tc:var(--c-red)}.t-green{--tc:var(--c-green)}.t-blue{--tc:var(--c-blue)}.t-orange{--tc:var(--c-orange)}
tr.cancelled td{opacity:.55;text-decoration:line-through}
</style>

<section class="card" style="padding:20px">
  <div class="st-hero">
    <div class="av"><?php if ($st['photo_url']): ?><img src="<?= esc(base_url($st['photo_url']), 'attr') ?>" alt=""><?php else: ?><?= esc(initials($st['name'])) ?><?php endif ?></div>
    <div style="min-width:0">
      <h1><?= esc($st['name']) ?></h1>
      <div class="sub"><span class="pill <?= $pill ?>"><?= $st['status'] === 'Inactive' ? 'Disabled' : ($st['status'] === 'Left' ? 'Left · TC issued' : esc($st['status'])) ?></span>
        <span><?= esc($st['admission_no']) ?></span>·<span><?= $cur ? 'Class ' . esc($cur['class_name']) . '-' . esc($cur['section']) . ' · Roll ' . (int) $cur['roll_no'] : 'Not in a class this session' ?></span>·<span><?= esc($st['gender']) ?>, born <?= d_fmt($st['dob']) ?></span></div>
      <?php if ($st['status_note']): ?><div class="small muted" style="margin-top:4px"><?= esc($st['status_note']) ?></div><?php endif ?>
    </div>
    <div class="st-acts">
      <a class="btn btn-ghost btn-sm" href="<?= esc($base . '/students', 'attr') ?>">All students</a>
      <a class="btn btn-ghost btn-sm" href="<?= esc($sUrl . '/print', 'attr') ?>" target="_blank" rel="noopener"><?= ic('form', 'width:15px;height:15px') ?>Print profile</a>
      <a class="btn btn-brand btn-sm" href="<?= esc($sUrl . '/edit', 'attr') ?>"><?= ic('edit', 'width:15px;height:15px') ?>Edit details</a>
      <?php if (! $left): ?>
        <?php if ($active): ?>
          <button type="button" class="btn btn-ghost btn-sm" data-open="disableModal" style="color:var(--c-red)">Disable</button>
        <?php else: ?>
          <form method="post" action="<?= esc($sUrl . '/status', 'attr') ?>" data-confirm="Their student login works again." data-confirm-title="Enable <?= esc($st['name'], 'attr') ?>?"><?= csrf_field() ?><input type="hidden" name="on" value="1"><button class="btn btn-ghost btn-sm" type="submit" style="color:var(--c-green)">Enable</button></form>
        <?php endif ?>
      <?php endif ?>
    </div>
  </div>
</section>

<?php if ($np): ?>
  <div class="note green" role="status"><span>New password for <?= esc($np['label']) ?>: <code style="font-size:16px;font-weight:700"><?= esc($np['password']) ?></code> · shown only now, so note it down or share it.</span></div>
<?php endif ?>

<section class="card blue">
  <div class="card-head"><span class="hic"><?= ic('user') ?></span><h2>Student details</h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= esc($sUrl . '/edit', 'attr') ?>">Edit</a></div>
  <div class="facts">
    <?= $kv('Aadhaar', $st['aadhaar_last4'] ? 'xxxx xxxx ' . $st['aadhaar_last4'] : '') . $kv('Nationality', $st['nationality']) . $kv('Religion', $st['religion']) . $kv('Category', $st['category'])
      . $kv('Caste', $st['caste']) . $kv('Sub-caste', $st['sub_caste']) . $kv('Blood group', $st['blood_group']) . $kv('Mother tongue', $st['mother_tongue'])
      . $kv('Student type', ($st['admission_type'] ?? 'New') === 'Old' ? 'Old student' : 'New admission') . $kv('Admission date', d_fmt($st['admitted_on'])) . $kv('Registration date', $st['registered_on'] ? d_fmt($st['registered_on']) : '') . $kv('Register no.', $st['register_no']) . $kv('STS no.', $st['sts_no'])
      . $kv('House', $st['house_name'] ?? '') . $kv('Student ID', ($cur['student_yearly_id'] ?? '—') . ' · ' . $st['uid']) . $kv('Fee due today', $due ? ($due['due'] > 0 ? inr($due['due']) : 'Nothing due') : '') ?>
    <div style="grid-column:1/-1"><small>Address</small><b><?= esc($st['address'] ?: '—') ?></b></div>
  </div>
  <div class="grid-2" style="margin-top:14px;gap:12px">
    <div class="facts" style="grid-template-columns:1fr 1fr"><?= $kv('Father', $st['father_name']) . $kv('Father’s mobile', $st['father_phone']) . $kv('Occupation', $st['father_occupation']) . $kv('Email', $st['father_email']) ?></div>
    <div class="facts" style="grid-template-columns:1fr 1fr"><?= $kv('Mother', $st['mother_name']) . $kv('Mother’s mobile', $st['mother_phone']) ?></div>
  </div>
</section>

<section class="card orange" id="documents">
  <div class="card-head"><span class="hic"><?= ic('form') ?></span><h2>Certificates &amp; documents<small>Each one gets a serial number and can be reprinted any time</small></h2></div>
  <div class="doc-tiles">
    <button type="button" class="doc-tile t-red" data-open="tcModal" <?= $left ? 'disabled title="TC already issued"' : '' ?>><span class="i"><?= ic('form') ?></span><span><b>Transfer Certificate</b><small><?= $left ? 'Already issued' : 'Student leaves the school' ?></small></span></button>
    <button type="button" class="doc-tile t-green" data-open="bonModal" <?= $active && $cur ? '' : 'disabled title="Only for students studying now"' ?>><span class="i"><?= ic('check') ?></span><span><b>Bonafide Certificate</b><small>Proof of studying here</small></span></button>
    <button type="button" class="doc-tile t-blue" data-open="nocModal" <?= $active && $cur ? '' : 'disabled title="Only for students studying now"' ?>><span class="i"><?= ic('bus') ?></span><span><b>Travel NOC</b><small>No objection to travel</small></span></button>
    <button type="button" class="doc-tile t-orange" data-open="defModal" <?= $due && $due['due'] > 0 ? '' : 'disabled title="No overdue fees"' ?>><span class="i"><?= ic('rupee') ?></span><span><b>Fee Defaulter Notice</b><small><?= $due && $due['due'] > 0 ? inr($due['due']) . ' overdue' : 'No overdue fees' ?></small></span></button>
  </div>
  <?php if ($docs): ?>
  <div class="table-wrap" style="margin-top:14px"><table class="simple-table" style="min-width:600px"><thead><tr><th>Serial no.</th><th>Document</th><th>Issued</th><th>By</th><th style="text-align:right">Actions</th></tr></thead><tbody>
    <?php foreach ($docs as $d): ?>
      <tr class="<?= $d['cancelled'] ? 'cancelled' : '' ?>">
        <td><b class="nowrap"><?= esc($d['serial_no']) ?></b></td>
        <td><span class="pill <?= $docColor[$d['type']] ?>" style="font-size:11px"><?= esc(D::TYPES[$d['type']][0]) ?></span><?= $d['cancelled'] ? ' <span class="small" style="color:var(--c-red)">cancelled</span>' : '' ?></td>
        <td class="nowrap"><?= d_fmt($d['issued_on']) ?></td><td class="small"><?= esc($d['issued_by_name'] ?? '—') ?></td>
        <td><div class="row-actions">
          <a class="act" href="<?= esc($base . '/students/documents/' . $d['id'], 'attr') ?>" target="_blank" rel="noopener" title="Print" aria-label="Print <?= esc($d['serial_no'], 'attr') ?>"><?= ic('form', 'width:16px;height:16px') ?></a>
          <?php if (! $d['cancelled']): ?>
            <form class="inline-form" method="post" action="<?= esc($base . '/students/documents/' . $d['id'] . '/cancel', 'attr') ?>" data-danger data-confirm-text="Cancel it"
              data-confirm="<?= $d['type'] === 'tc' ? 'The student comes back as studying and their login is switched on again.' : 'It stays in the list, marked cancelled.' ?>" data-confirm-title="Cancel <?= esc($d['serial_no'], 'attr') ?>?">
              <?= csrf_field() ?><button class="act" type="submit" title="Cancel" aria-label="Cancel <?= esc($d['serial_no'], 'attr') ?>" style="color:var(--c-red)"><?= ic('trash', 'width:16px;height:16px') ?></button></form>
          <?php endif ?>
        </div></td>
      </tr>
    <?php endforeach ?>
  </tbody></table></div>
  <?php endif ?>
</section>

<div class="grid-2">
  <section class="card blue">
    <div class="card-head"><span class="hic"><?= ic('key') ?></span><h2>Student login</h2></div>
    <dl class="kv"><dt>User ID</dt><dd><?= esc($st['username'] ?? '—') ?></dd><dt>Login</dt><dd><?= ($st['login_status'] ?? '') === 'Active' ? 'On' : '<span style="color:var(--c-red)">Off</span>' ?></dd><dt>Last sign-in</dt><dd><?= $st['last_login_at'] ? d_fmt($st['last_login_at'], 'd M Y, h:i A') : 'Never' ?></dd><dt>Sign-in page</dt><dd><?= esc(site_url('s/' . $school['slug'])) ?></dd></dl>
    <?php if ($st['user_id'] && ! $left): ?>
      <form method="post" action="<?= esc($sUrl . '/password', 'attr') ?>" data-confirm="The old password stops working." data-confirm-title="Set a new password for <?= esc($st['name'], 'attr') ?>?">
        <?= csrf_field() ?><input type="hidden" name="who" value="student"><button class="btn btn-ghost btn-sm" type="submit"><?= ic('key', 'width:16px;height:16px') ?>New student password</button></form>
    <?php endif ?>
  </section>
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Parent login</h2><a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= esc($base . '/admission/sibling', 'attr') ?>">Add sibling</a></div>
    <?php if (! $parents): ?><div class="empty">No parent linked.</div><?php endif ?>
    <?php foreach ($parents as $p): ?>
      <div style="display:flex;flex-direction:column;gap:6px;padding-bottom:12px;border-bottom:1px solid var(--line)">
        <b><?= esc($p['name']) ?> <span class="pill blue" style="font-size:10.5px"><?= esc($p['relation']) ?></span></b>
        <span class="small">Login (mobile): <b><?= esc($p['phone']) ?></b><?= $p['aadhaar_last4'] ? ' · Aadhaar xxxx ' . esc($p['aadhaar_last4']) : '' ?> · <?= $p['last_login_at'] ? 'last in ' . d_fmt($p['last_login_at']) : ($p['user_id'] ? 'not signed in yet' : 'no login yet') ?></span>
        <?php if ($p['children']): ?><span class="small">Also parent of: <?php foreach ($p['children'] as $i => $c): ?><?= $i ? ', ' : '' ?><a class="linkbtn" href="<?= esc($base . '/students/' . $c['id'], 'attr') ?>"><?= esc($c['name']) ?></a><?php endforeach ?></span><?php endif ?>
        <form method="post" action="<?= esc($sUrl . '/password', 'attr') ?>" data-confirm="<?= $p['user_id'] ? 'The old password stops working for all their children.' : 'A parent login is created with their mobile number.' ?>" data-confirm-title="<?= $p['user_id'] ? 'New password' : 'Create a login' ?> for <?= esc($p['name'], 'attr') ?>?">
          <?= csrf_field() ?><input type="hidden" name="who" value="parent"><input type="hidden" name="guardian_id" value="<?= $p['id'] ?>">
          <button class="btn btn-ghost btn-sm" type="submit"><?= ic('key', 'width:16px;height:16px') ?><?= $p['user_id'] ? 'New parent password' : 'Create parent login' ?></button></form>
      </div>
    <?php endforeach ?>
  </section>
</div>
<section class="card green">
  <div class="card-head"><span class="hic"><?= ic('cal') ?></span><h2>Year by year<small>A new student ID every session</small></h2></div>
  <div class="table-wrap"><table class="simple-table"><thead><tr><th>Session</th><th>Student ID</th><th>Class</th><th>Roll</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($enrollments as $e): ?><tr><td><b><?= esc($e['session']) ?></b></td><td class="nowrap"><?= esc($e['student_yearly_id']) ?></td><td>Class <?= esc($e['class_name']) ?>-<?= esc($e['section']) ?></td><td><?= (int) $e['roll_no'] ?></td><td><span class="pill <?= $e['status'] === 'Studying' ? 'green' : ($e['status'] === 'Left' ? 'red' : 'blue') ?>"><?= esc($e['status']) ?></span></td></tr><?php endforeach ?>
  </tbody></table></div>
</section>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<?php $dUrl = $sUrl . '/documents'; ?>
<div class="modal" id="disableModal" role="dialog" aria-modal="true" aria-labelledby="disT">
  <form class="sheet" method="post" action="<?= esc($sUrl . '/status', 'attr') ?>" style="max-width:440px">
    <?= csrf_field() ?><input type="hidden" name="on" value="0">
    <div class="sheet-head"><h2 id="disT">Disable <?= esc($st['name']) ?>?</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <p class="small muted" style="margin:0">Their student login is switched off and they show as disabled in lists. All records are kept, and you can enable them again any time. To make them leave the school, issue a TC instead.</p>
    <div class="field"><label for="disNote">Reason <small class="muted">(optional)</small></label><input id="disNote" name="note" maxlength="255" placeholder="e.g. Long leave, fees pending"></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit" style="background:var(--c-red)">Disable</button></div>
  </form>
</div>

<div class="modal" id="tcModal" role="dialog" aria-modal="true" aria-labelledby="tcT">
  <form class="sheet" method="post" action="<?= esc($dUrl, 'attr') ?>" style="max-width:560px" data-confirm="<?= esc($st['name'], 'attr') ?> will be marked as left and their login switched off. You can cancel the TC later if needed." data-confirm-title="Issue the TC?" data-confirm-text="Issue TC" data-danger>
    <?= csrf_field() ?><input type="hidden" name="type" value="tc">
    <div class="sheet-head"><h2 id="tcT">Transfer Certificate</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <?php $dep = \App\Controllers\School\Deposits::held(db_connect(), (int) $school['id'], [(int) $st['id']])[(int) $st['id']] ?? null; if ($dep && $dep['held'] > 0): ?>
    <p style="margin:0 0 12px;padding:10px 12px;border-radius:12px;background:#FFF1DD;color:#92400E;font-size:13.5px"><b>Security deposit ₹<?= number_format($dep['held'], 2) ?> is still held.</b> Settle it first in <a href="<?= esc($base . '/fees/deposits?student=' . $st['id'], 'attr') ?>">Security Deposit Refund</a> (pay back or adjust against fees); then the TC can be issued.</p>
    <?php endif ?>
    <div class="form-grid">
      <div class="field"><label for="tcLeave">Date of leaving</label><input id="tcLeave" name="leaving_date" type="date" required value="<?= date('Y-m-d') ?>" min="<?= esc($st['admitted_on']) ?>"></div>
      <div class="field"><label for="tcApplied">Application date</label><input id="tcApplied" name="applied_on" type="date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label for="tcReason">Reason for leaving</label><select id="tcReason" name="reason" required><option value="">Select</option><?php foreach (D::TC_REASONS as $r): ?><option><?= esc($r) ?></option><?php endforeach ?></select></div>
      <div class="field" id="tcOtherBox" hidden><label for="tcOther">Other reason</label><input id="tcOther" name="reason_other" maxlength="150"></div>
      <div class="field"><label for="tcProm">Qualified for promotion?</label><select id="tcProm" name="promotion"><option>Yes</option><option>No</option><option selected>Not applicable</option></select></div>
      <div class="field"><label for="tcTo">Promoted to class <small class="muted">(if yes)</small></label><input id="tcTo" name="promoted_to" maxlength="40"></div>
      <div class="field"><label for="tcConduct">General conduct</label><select id="tcConduct" name="conduct"><?php foreach (D::CONDUCT as $c): ?><option <?= $c === 'Good' ? 'selected' : '' ?>><?= $c ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="tcFees">Fees paid up to</label><input id="tcFees" name="fees_paid_upto" maxlength="40" placeholder="e.g. March <?= date('Y') ?>"></div>
      <div class="field full"><label for="tcRem">Remarks <small class="muted">(optional)</small></label><input id="tcRem" name="remarks" maxlength="255"></div>
    </div>
    <?php if ($due && $due['due'] > 0): ?><div class="note orange"><span><?= inr($due['due']) ?> fee is still due. You can issue the TC anyway.</span></div><?php endif ?>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Issue &amp; print TC</button></div>
  </form>
</div>

<div class="modal" id="bonModal" role="dialog" aria-modal="true" aria-labelledby="bonT">
  <form class="sheet" method="post" action="<?= esc($dUrl, 'attr') ?>" style="max-width:460px">
    <?= csrf_field() ?><input type="hidden" name="type" value="bonafide">
    <div class="sheet-head"><h2 id="bonT">Bonafide Certificate</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="field"><label for="bonP">Purpose</label><input id="bonP" name="purpose" required maxlength="150" list="dlBon" placeholder="e.g. Opening a bank account"></div>
    <datalist id="dlBon"><option value="Opening a bank account"><option value="Scholarship application"><option value="Passport application"><option value="Aadhaar update"><option value="Railway concession"><option value="Sports competition"></datalist>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Issue &amp; print</button></div>
  </form>
</div>

<div class="modal" id="nocModal" role="dialog" aria-modal="true" aria-labelledby="nocT">
  <form class="sheet" method="post" action="<?= esc($dUrl, 'attr') ?>" style="max-width:520px">
    <?= csrf_field() ?><input type="hidden" name="type" value="travel_noc">
    <div class="sheet-head"><h2 id="nocT">Travel NOC</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <div class="form-grid">
      <div class="field full"><label for="nocDest">Travelling to</label><input id="nocDest" name="destination" required maxlength="120" placeholder="City / country"></div>
      <div class="field"><label for="nocFrom">From</label><input id="nocFrom" name="from_date" type="date" required></div>
      <div class="field"><label for="nocTo">To</label><input id="nocTo" name="to_date" type="date" required></div>
      <div class="field"><label for="nocPur">Purpose</label><input id="nocPur" name="purpose" maxlength="150" placeholder="Family vacation"></div>
      <div class="field"><label for="nocWith">Accompanied by</label><input id="nocWith" name="accompanied_by" maxlength="120" placeholder="Parents"></div>
    </div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Issue &amp; print</button></div>
  </form>
</div>

<div class="modal" id="defModal" role="dialog" aria-modal="true" aria-labelledby="defT">
  <form class="sheet" method="post" action="<?= esc($dUrl, 'attr') ?>" style="max-width:480px">
    <?= csrf_field() ?><input type="hidden" name="type" value="defaulter">
    <div class="sheet-head"><h2 id="defT">Fee Defaulter Notice</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <?php if ($due): ?><div class="note orange"><span>Overdue today: <b><?= inr($due['due']) ?></b> (billed <?= inr($due['billed']) ?>, paid <?= inr($due['paid']) ?>). The notice lists each fee head.</span></div><?php endif ?>
    <div class="field"><label for="defBy">Pay by</label><input id="defBy" name="pay_by" type="date" required value="<?= date('Y-m-d', strtotime('+7 days')) ?>" min="<?= date('Y-m-d') ?>"></div>
    <div class="field"><label for="defNote">Extra note <small class="muted">(optional)</small></label><input id="defNote" name="note" maxlength="255" placeholder="e.g. Report cards will be held until fees are paid"></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Issue &amp; print</button></div>
  </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var r = document.getElementById('tcReason'); if (r) r.onchange = function () { document.getElementById('tcOtherBox').hidden = r.value !== 'Other'; };
  if (new URLSearchParams(location.search).get('doc') === 'tc' && !document.querySelector('[data-open="tcModal"]').disabled) openModal('tcModal');
  var f = document.getElementById('nocFrom'), t = document.getElementById('nocTo'); if (f) f.onchange = function () { t.min = f.value; };
})();
</script>
<?= $this->endSection() ?>
