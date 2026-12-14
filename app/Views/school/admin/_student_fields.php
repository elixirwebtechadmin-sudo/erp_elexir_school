<?php
/** Student fields + class/section picker (running in the current session). Expects $running, $relations. */
$errors = session('errors') ?? [];
$err    = static fn (string $f) => isset($errors[$f]) ? '<span class="err">' . esc($errors[$f]) . '</span>' : '';
?>
<div class="form-grid">
  <div class="field full"><label for="sName">Student’s full name</label><input id="sName" name="name" required maxlength="120" value="<?= esc(old('name') ?? '') ?>" autocomplete="off"><?= $err('name') ?></div>
  <div class="field"><label for="sGender">Gender</label><select id="sGender" name="gender" required><option value="">Choose…</option><?php foreach (['Male', 'Female', 'Other'] as $g): ?><option <?= old('gender') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach ?></select><?= $err('gender') ?></div>
  <div class="field"><label for="sDob">Date of birth</label><input id="sDob" name="dob" type="date" required max="<?= date('Y-m-d', strtotime('-1 day')) ?>" value="<?= esc(old('dob') ?? '') ?>"><?= $err('dob') ?></div>
  <div class="field"><label for="sSection">Class and section</label>
    <select id="sSection" name="section_id" required>
      <option value="">Choose…</option>
      <?php foreach ($running as $c): ?><optgroup label="Class <?= esc($c['name'], 'attr') ?>">
        <?php foreach ($c['sections'] as $s): $full = $s['capacity'] && $s['students'] >= $s['capacity']; ?>
          <option value="<?= $s['section_id'] ?>" <?= (string) old('section_id') === (string) $s['section_id'] ? 'selected' : '' ?> <?= $full ? 'disabled' : '' ?>>Class <?= esc($c['name']) ?>-<?= esc($s['section']) ?> · <?= (int) $s['students'] ?>/<?= (int) $s['capacity'] ?: '—' ?><?= $full ? ' (full)' : '' ?></option>
        <?php endforeach ?></optgroup>
      <?php endforeach ?>
    </select><?= $err('section_id') ?></div>
  <div class="field"><label for="sAdm">Admission date</label><input id="sAdm" name="admitted_on" type="date" value="<?= esc(old('admitted_on') ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>"></div>
  <div class="field"><label for="sRel">Parent’s relation to the student</label><select id="sRel" name="relation"><?php foreach ($relations as $r): ?><option <?= (old('relation') ?? 'Father') === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach ?></select></div>
</div>
