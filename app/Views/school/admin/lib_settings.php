<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.ls{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 18px;max-width:760px}@media(max-width:600px){.ls{grid-template-columns:1fr}}
.ls>*{min-width:0}.ls .field small{color:var(--muted);font-size:12px;font-weight:500}
.ls input{max-width:100%}
</style>
<section class="page-head"><div><h1>Library settings</h1><p>Rules used when issuing and returning books.</p></div></section>
<section class="card">
  <form method="post" action="<?= esc($base . '/library/settings', 'attr') ?>" class="ls">
    <?= csrf_field() ?>
    <div class="field"><label for="ld">Days a book can be kept</label><input id="ld" name="loan_days" type="number" min="1" max="365" required value="<?= (int) $s['loan_days'] ?>"><small>The return date is set to today + these days; you can change it when issuing.</small></div>
    <div class="field"><label for="fp">Late fine per day (₹)</label><input id="fp" name="fine_per_day" type="number" min="0" max="1000" step="0.5" required value="<?= (float) $s['fine_per_day'] ?>"><small>0 = no fine. Counted for each day after the return date.</small></div>
    <div class="field"><label for="ms">Books a student can have at once</label><input id="ms" name="max_student" type="number" min="1" max="20" required value="<?= (int) $s['max_student'] ?>"></div>
    <div class="field"><label for="mf">Books a staff member can have at once</label><input id="mf" name="max_staff" type="number" min="1" max="50" required value="<?= (int) $s['max_staff'] ?>"></div>
    <div class="field"><label for="ap">Accession number prefix</label><input id="ap" name="acc_prefix" maxlength="10" pattern="[A-Za-z/\-]*" value="<?= esc($s['acc_prefix'], 'attr') ?>" placeholder="e.g. LIB-"><small>Letters, / and - only. Automatic numbers look like <b><?= esc($next) ?></b>.</small></div>
    <div style="grid-column:1/-1"><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save settings</button></div>
  </form>
</section>
<?= $this->endSection() ?>
