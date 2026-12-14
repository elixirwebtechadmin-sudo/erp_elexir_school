<?php
/** Lead form fields. Expects $lead (array|null), $sources, $packages, $owners, $seesAll, $me */
$L = $lead ?? [];
$v = static fn (string $f) => esc(old($f, $L[$f] ?? ''));
?>
<div class="form-grid">
  <div class="field"><label for="lSchool">School name</label><input id="lSchool" name="school_name" required maxlength="150" value="<?= $v('school_name') ?>"></div>
  <div class="field"><label for="lContact">Contact person</label><input id="lContact" name="contact_name" required maxlength="120" value="<?= $v('contact_name') ?>"></div>
  <div class="field"><label for="lPhone">Phone</label><input id="lPhone" name="phone" type="tel" required maxlength="20" value="<?= $v('phone') ?>"></div>
  <div class="field"><label for="lEmail">Email</label><input id="lEmail" name="email" type="email" value="<?= $v('email') ?>"></div>
  <div class="field"><label for="lCity">City</label><input id="lCity" name="city" required maxlength="80" value="<?= $v('city') ?>"></div>
  <div class="field"><label for="lStudents">Students (approx.)</label><input id="lStudents" name="students" type="number" min="0" value="<?= $v('students') ?>"></div>
  <div class="field"><label for="lSource">Source</label><select id="lSource" name="source"><?php foreach ($sources as $s): ?><option <?= old('source', $L['source'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></div>
  <div class="field"><label for="lPkg">Interested in</label><select id="lPkg" name="package_id"><option value="">Not decided</option><?php foreach ($packages as $p): ?><option value="<?= $p['id'] ?>" <?= (string) old('package_id', $L['package_id'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option><?php endforeach ?></select></div>
  <div class="field"><label for="lFollow">Next follow-up</label><input id="lFollow" name="follow_up_on" type="date" value="<?= $v('follow_up_on') ?>"></div>
  <?php if ($seesAll): ?>
    <div class="field"><label for="lOwner">Owner</label><select id="lOwner" name="owner_id"><?php foreach ($owners as $o): ?><option value="<?= $o['id'] ?>" <?= (int) old('owner_id', $L['owner_id'] ?? $me['id']) === (int) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?> (<?= esc($o['role']) ?>)</option><?php endforeach ?></select></div>
  <?php endif ?>
</div>
