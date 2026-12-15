<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.fs-wrap{overflow:auto;max-height:70vh;border:1px solid var(--line);border-radius:12px}
.fs{border-collapse:separate;border-spacing:0;font-size:13px;min-width:100%}
.fs th,.fs td{border-bottom:1px solid var(--line);border-right:1px solid var(--line);padding:6px;background:var(--surface)}
.fs thead th{position:sticky;top:0;z-index:2;background:var(--surface-2);font-size:12px;white-space:nowrap;text-align:center}
.fs th.h{position:sticky;left:0;z-index:1;background:var(--surface-2);text-align:left;min-width:170px;white-space:nowrap}
.fs thead th.h{z-index:3}
.fs input{width:92px;min-height:34px;border:1px solid transparent;border-radius:8px;padding:0 8px;text-align:right;background:transparent;color:var(--ink);font:inherit}
.fs input:hover{border-color:var(--line)}.fs input:focus{border-color:var(--school);outline:none;background:var(--surface)}
.fs input.ch{background:color-mix(in srgb,var(--c-amber) 14%,transparent)}
.fs tfoot td,.fs tfoot th{background:var(--surface-2);font-weight:700;text-align:right;padding:8px 10px;position:sticky;bottom:0}
.fs .fill{border:0;background:none;color:var(--school);font-size:11px;cursor:pointer;padding:0;margin-left:6px;font-weight:600}
.tag{font-size:10.5px;font-weight:600;padding:1px 6px;border-radius:99px;background:var(--surface);border:1px solid var(--line);color:var(--muted);margin-left:4px}
.bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:14px}
</style>
<section class="page-head">
  <div><h1>Fee structure</h1><p>The amount of each fee head for each class. It is billed in every month the head is ticked in <b>Fee months</b>: Tuition ₹1,500 ticked in 12 months bills ₹1,500 each month. Type the amounts, then <b>Save</b>.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/fees/heads', 'attr') ?>">Fee heads</a><a class="btn btn-ghost" href="<?= esc($base . '/fees/months?ses=' . $ses, 'attr') ?>">Fee months</a></div>
</section>
<section class="card blue">
  <div class="bar">
    <form method="get" style="display:flex;gap:8px;align-items:center"><label class="small muted" for="ses">Session</label>
      <select id="ses" name="ses" onchange="this.form.submit()" style="min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink)">
        <?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $ses ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?>
      </select></form>
    <?php if (count($sessions) > 1): ?>
    <form method="post" action="<?= esc($base . '/fees/structure/copy', 'attr') ?>" style="display:flex;gap:8px;align-items:center" data-confirm="This session’s fee structure and fee months are replaced by the other session’s." data-confirm-title="Copy fee setup?" data-confirm-text="Copy">
      <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>">
      <select name="from" aria-label="Copy from session" style="min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink)">
        <?php foreach ($sessions as $s): if ((int) $s['id'] === $ses) { continue; } ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?>
      </select><button class="btn btn-ghost" type="submit">Copy from session</button>
    </form>
    <?php endif ?>
  </div>
  <?php if (! $heads || ! $classes): ?>
    <p class="muted">Add <a class="linkbtn" href="<?= esc($base . '/fees/heads', 'attr') ?>">fee heads</a> and classes first.</p>
  <?php else: ?>
  <form method="post" id="fsForm" action="<?= esc($base . '/fees/structure', 'attr') ?>">
    <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>">
    <div class="fs-wrap">
      <table class="fs">
        <thead><tr><th class="h">Fee head \ Class</th><?php foreach ($classes as $c): ?><th><?= esc($c['name']) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($heads as $h): ?>
          <tr><th class="h"><?= esc($h['name']) ?><?= $h['hostel_only'] ? '<span class="tag">Hostel</span>' : '' ?><?= ! $h['for_old'] ? '<span class="tag">New only</span>' : (! $h['for_new'] ? '<span class="tag">Old only</span>' : '') ?>
            <button type="button" class="fill" data-fill="<?= $h['id'] ?>" title="Copy the first amount to every class">Fill row</button></th>
            <?php foreach ($classes as $c): $v = $amt[$h['id']][$c['id']] ?? ''; ?>
              <td><input type="number" min="0" step="0.01" inputmode="decimal" name="amt[<?= $h['id'] ?>][<?= $c['id'] ?>]" value="<?= $v === '' ? '' : esc(rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.')) ?>" data-h="<?= $h['id'] ?>" data-c="<?= $c['id'] ?>" aria-label="<?= esc($h['name'] . ', ' . $c['name'], 'attr') ?>" placeholder="0"></td>
            <?php endforeach ?></tr>
        <?php endforeach ?>
        </tbody>
        <tfoot><tr><th class="h" style="text-align:left">Sum of heads</th><?php foreach ($classes as $c): ?><td data-tot="<?= $c['id'] ?>">0</td><?php endforeach ?></tr></tfoot>
      </table>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:14px">
      <button class="btn btn-brand" type="submit"><?= ic('check') ?>Save fee structure</button>
      <span class="small muted" id="chg"></span>
    </div>
  </form>
  <?php endif ?>
</section>
<section class="card green">
  <div class="card-head"><span class="hic"><?= ic('team') ?></span><h2>Apply to students<small>After saving the structure or fee months, update the students’ bills</small></h2></div>
  <?= view('school/admin/_fee_apply', ['base' => $base, 'ses' => $ses, 'classes' => $classes]) ?>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('fsForm'); if (!f) return;
  var inputs = [].slice.call(f.querySelectorAll('input[data-h]')), dirty = 0;
  var fmt = function (n) { return '₹' + n.toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var totals = function () {
    var t = {}; inputs.forEach(function (i) { t[i.dataset.c] = (t[i.dataset.c] || 0) + (parseFloat(i.value) || 0); });
    document.querySelectorAll('[data-tot]').forEach(function (td) { td.textContent = fmt(t[td.dataset.tot] || 0); });
  };
  inputs.forEach(function (i) { i.dataset.o = i.value; });
  f.addEventListener('input', function (e) {
    if (!e.target.dataset.h) return; e.target.classList.toggle('ch', e.target.value !== e.target.dataset.o);
    dirty = f.querySelectorAll('input.ch').length; document.getElementById('chg').textContent = dirty ? dirty + ' unsaved change' + (dirty > 1 ? 's' : '') : ''; totals();
  });
  f.addEventListener('submit', function () { dirty = 0; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-fill]'); if (!b) return;
    var row = inputs.filter(function (i) { return i.dataset.h === b.dataset.fill; }), v = (row.find(function (i) { return i.value !== ''; }) || {}).value;
    if (!v) { EwtUI.notify.info('Type an amount in the first class, then Fill row.'); return; }
    row.forEach(function (i) { i.value = v; i.dispatchEvent(new Event('input', { bubbles: true })); });
  });
  // Enter moves down the column like a spreadsheet
  f.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || !e.target.dataset.h) return; e.preventDefault();
    var col = inputs.filter(function (i) { return i.dataset.c === e.target.dataset.c; }), n = col[col.indexOf(e.target) + 1]; if (n) n.focus();
  });
  totals();
})();
</script>
<?= $this->endSection() ?>
