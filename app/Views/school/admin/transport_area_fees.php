<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<style>
.af-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,360px);gap:22px;align-items:start}@media(max-width:1100px){.af-grid{grid-template-columns:minmax(0,1fr)}}
.af-grid>*,.af-grid form{min-width:0;max-width:100%}
.af{width:100%;border-collapse:collapse;font-size:13.5px}
.af th,.af td{padding:8px 12px;border-bottom:1px solid var(--line);text-align:left}
.af th{font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);background:var(--surface-2)}
.af td.n,.af th.n{text-align:right}
.af input{width:110px;min-height:38px;border:1px solid var(--line);border-radius:9px;padding:0 10px;text-align:right;background:var(--surface);color:var(--ink);font:inherit}
.af input.ch{border-color:var(--c-amber);background:color-mix(in srgb,var(--c-amber) 10%,var(--surface))}
.dd{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px}
.warn{padding:10px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,transparent);font-size:13px;margin:0 0 12px}
.gen{display:grid;gap:10px}
.gen .row{display:flex;gap:8px}
.gen *{min-width:0;max-width:100%}
.gen .row input{width:100%}
</style>
<section class="page-head">
  <div><h1>Area fees</h1><p>The monthly transport fee for each area, per session. A student is charged their area’s fee in every month that has transport collection, from their start to their end month.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/transport/areas', 'attr') ?>"><?= ic('pin') ?>Areas</a></div>
</section>
<div class="af-grid">
<section class="card blue">
  <form method="get" style="display:flex;gap:8px;align-items:center;margin-bottom:12px"><label class="small muted" for="ses">Session</label>
    <select id="ses" name="ses" class="dd" onchange="this.form.submit()"><?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $ses ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?></select></form>
  <?php if (! $tmonths): ?><p class="warn">No month of this session has “Transport collection” on, so nothing will be billed. Turn it on in <a class="linkbtn" href="<?= esc($base . '/config#sessions', 'attr') ?>">Academic Session</a>.</p><?php endif ?>
  <?php if (! $areas): ?><p class="muted">Add <a class="linkbtn" href="<?= esc($base . '/transport/areas', 'attr') ?>">areas</a> first.</p><?php else: ?>
  <form method="post" id="afForm" action="<?= esc($base . '/transport/area-fees', 'attr') ?>">
    <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>">
    <input type="search" id="find" class="dd" placeholder="Find an area…" aria-label="Find an area" style="margin-bottom:10px;width:min(100%,260px)">
    <div style="overflow-x:auto;max-width:100%"><table class="af"><thead><tr><th>Area</th><th class="n">Students</th><th class="n">Monthly fee (₹)</th><th class="n">For <?= $tmonths ?> months</th></tr></thead><tbody>
    <?php foreach ($areas as $a): ?>
      <tr data-q="<?= esc(mb_strtolower($a['name']), 'attr') ?>"><td><b><?= esc($a['name']) ?></b></td><td class="n"><?= (int) $a['students'] ?></td>
        <td class="n"><input type="number" min="0" step="1" inputmode="decimal" name="amt[<?= $a['id'] ?>]" value="<?= $a['amount'] !== null ? (float) $a['amount'] : '' ?>" data-o="<?= $a['amount'] !== null ? (float) $a['amount'] : '' ?>" placeholder="No fee" aria-label="Monthly fee for <?= esc($a['name'], 'attr') ?>"></td>
        <td class="n muted" data-year></td></tr>
    <?php endforeach ?>
    </tbody></table></div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:14px"><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save area fees</button><span class="small muted" id="chg"></span></div>
  </form>
  <?php endif ?>
</section>
<div style="display:grid;gap:22px">
  <section class="card green">
    <div class="card-head"><span class="hic"><?= ic('refresh') ?></span><h2>Apply to students<small>After changing fees or transport months</small></h2></div>
    <p class="small muted" style="margin-top:0">Rebuilds every transport student’s months for this session. Paid months stay as they are.</p>
    <button type="button" class="btn btn-brand" id="applyBtn"><?= ic('check') ?>Update student transport fees</button>
    <div class="small muted" id="applyProg" aria-live="polite" style="margin-top:8px"></div>
  </section>
  <?php if ($other): ?>
  <section class="card purple">
    <div class="card-head"><span class="hic"><?= ic('copy') ?></span><h2>Generate from another session</h2></div>
    <form method="post" class="gen" action="<?= esc($base . '/transport/area-fees/generate', 'attr') ?>" data-confirm="This session’s area fees are replaced by the other session’s, raised by the increase. Amounts are rounded to the rupee." data-confirm-title="Generate area fees?" data-confirm-text="Generate">
      <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>">
      <label class="small muted">Copy from<select name="from" class="dd" style="width:100%;margin-top:4px"><?php foreach ($other as $o): ?><option value="<?= $o['id'] ?>" <?= ! $o['n'] ? 'disabled' : '' ?>><?= esc($o['label']) ?> (<?= (int) $o['n'] ?> areas)</option><?php endforeach ?></select></label>
      <label class="small muted">Increase by</label>
      <div class="row"><input type="number" name="by" min="0" step="0.01" value="0" class="dd" style="flex:1" aria-label="Increase"><select name="type" class="dd" aria-label="Increase type"><option value="percent">%</option><option value="amount">₹ per month</option></select></div>
      <button class="btn btn-ghost" type="submit">Generate fees</button>
    </form>
  </section>
  <?php endif ?>
</div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var months = <?= (int) $tmonths ?>, f = document.getElementById('afForm'), dirty = 0;
  var money = function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
  var calc = function () {
    if (!f) return; dirty = 0;
    f.querySelectorAll('tbody tr').forEach(function (r) { var i = r.querySelector('input'), v = parseFloat(i.value) || 0; r.querySelector('[data-year]').textContent = v ? money(v * months) : '—'; var ch = i.value !== i.dataset.o; i.classList.toggle('ch', ch); if (ch) dirty++; });
    document.getElementById('chg').textContent = dirty ? dirty + ' unsaved change' + (dirty > 1 ? 's' : '') : '';
  };
  if (f) { f.addEventListener('input', calc); f.addEventListener('submit', function () { dirty = 0; }); calc();
    document.getElementById('find').addEventListener('input', function () { var q = this.value.trim().toLowerCase(); f.querySelectorAll('tbody tr').forEach(function (r) { r.style.display = !q || r.dataset.q.indexOf(q) > -1 ? '' : 'none'; }); }); }
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  var btn = document.getElementById('applyBtn'), prog = document.getElementById('applyProg'), csrfName = <?= json_encode(csrf_token()) ?>, csrf = <?= json_encode(csrf_hash()) ?>;
  btn.onclick = function () {
    if (dirty) { EwtUI.notify.info('Save the area fees first.'); return; }
    EwtUI.confirm({ title: 'Update student transport fees?', text: 'Every transport student’s unpaid months for this session are rebuilt from their area’s fee, their months and concession. Paid months are not changed.', confirmText: 'Update' }).then(function (ok) {
      if (!ok) return; btn.disabled = true;
      var step = function (offset) {
        var fd = new FormData(); fd.append(csrfName, csrf); fd.append('ses', <?= (int) $ses ?>); fd.append('offset', offset);
        fetch(<?= json_encode($base . '/transport/apply') ?>, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (j) {
          csrf = j.csrf || csrf; prog.textContent = j.total ? j.done + ' of ' + j.total + ' students done' : 'No transport students in this session.';
          if (j.finished) { btn.disabled = false; EwtUI.notify.success(j.message); return; } step(j.done);
        }).catch(function () { btn.disabled = false; EwtUI.notify.error('Could not update. Reload and try again.'); });
      };
      prog.textContent = 'Starting…'; step(0);
    });
  };
})();
</script>
<?= $this->endSection() ?>
