<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$byClass = [];
foreach ($sections as $s) { $byClass[$s['class_id']]['name'] = $s['class_name']; $byClass[$s['class_id']]['rows'][] = $s; }
$given = count(array_intersect_key($cur, array_flip(array_column($sections, 'section_id'))));
$noStaff = ! array_filter($staff, static fn ($s) => $s['status'] === 'Active');
?>
<style>
.bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:14px}
.dd{min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13.5px}
.ct-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,340px),1fr));gap:14px}
.ct-cls{border:1px solid var(--line);border-radius:16px;background:var(--surface-2);padding:12px 14px}
.ct-cls h3{margin:0 0 8px;font-size:15px;display:flex;justify-content:space-between;align-items:center}
.ct-cls h3 small{font-size:11.5px;color:var(--muted);font-weight:600}
.ct-row{display:grid;grid-template-columns:62px minmax(0,1fr);gap:10px;align-items:center;padding:6px 0;border-top:1px dashed var(--line)}
.ct-row:first-of-type{border-top:0}
.sec-b{display:grid;justify-items:center;line-height:1.1}
.sec-b b{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;background:var(--school);color:#fff;font-size:15px}
.sec-b small{font-size:10.5px;color:var(--muted);margin-top:3px;white-space:nowrap}
.ct-row select{width:100%;min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.ct-row select.ch{border-color:var(--c-amber);background:color-mix(in srgb,var(--c-amber) 10%,var(--surface))}
.ct-row select.empty{color:var(--muted)}
.dup{display:block;font-size:11px;color:var(--c-amber);font-weight:600;margin-top:3px}
.prog{height:8px;border-radius:99px;background:var(--surface-2);overflow:hidden;margin-top:6px;min-width:180px}.prog i{display:block;height:100%;background:var(--c-green);border-radius:99px}
.savebar{position:sticky;bottom:12px;z-index:5;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-top:16px;padding:12px 14px;border-radius:14px;background:var(--surface);border:1px solid var(--line);box-shadow:0 8px 30px rgba(0,0,0,.08)}
</style>
<section class="page-head">
  <div><h1>Class teacher</h1><p>Choose the class teacher of every section for the session. A teacher can look after more than one section; you’ll see a note when they do.</p></div>
  <div class="page-actions"><a class="btn btn-ghost" href="<?= esc($base . '/config/subject-teachers?ses=' . $ses, 'attr') ?>">Subject teachers</a><a class="btn btn-ghost" href="<?= esc($base . '/staff/new', 'attr') ?>"><?= ic('plus') ?>Add staff</a></div>
</section>
<section class="card blue">
  <div class="bar">
    <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
      <form method="get" style="display:flex;gap:8px;align-items:center"><label class="small muted" for="ses">Session</label>
        <select id="ses" name="ses" class="dd" onchange="this.form.submit()"><?php foreach ($sessions as $s): ?><option value="<?= $s['id'] ?>" <?= (int) $s['id'] === $ses ? 'selected' : '' ?>><?= esc($s['label']) ?><?= $s['is_current'] ? ' (current)' : '' ?></option><?php endforeach ?></select></form>
      <div><div class="small"><b id="nGiven"><?= $given ?></b> of <?= count($sections) ?> sections have a class teacher</div><div class="prog"><i id="progBar" style="width:<?= count($sections) ? round($given * 100 / count($sections)) : 0 ?>%"></i></div></div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <input type="search" id="find" class="dd" placeholder="Find a class or teacher…" aria-label="Find a class or teacher" style="min-width:200px">
      <?php if (count($sessions) > 1): ?>
      <form method="post" action="<?= esc($base . '/config/teachers/copy', 'attr') ?>" style="display:flex;gap:6px" data-confirm="This session’s class teachers are replaced by the other session’s. Disabled staff and sections not running this session are skipped." data-confirm-title="Copy class teachers?" data-confirm-text="Copy">
        <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>"><input type="hidden" name="what" value="class">
        <label class="small muted" style="align-self:center">Copy from</label><select name="from" class="dd" aria-label="Copy from session"><?php foreach ($sessions as $s): if ((int) $s['id'] === $ses) { continue; } ?><option value="<?= $s['id'] ?>"><?= esc($s['label']) ?></option><?php endforeach ?></select>
        <button class="btn btn-ghost" type="submit">Copy</button>
      </form>
      <?php endif ?>
    </div>
  </div>
  <?php if ($noStaff): ?><p class="small" style="padding:10px 12px;border-radius:10px;background:color-mix(in srgb,var(--c-amber) 14%,transparent)">No active staff yet. <a class="linkbtn" href="<?= esc($base . '/staff/new', 'attr') ?>">Add staff</a> first.</p><?php endif ?>
  <?php if (! $sections): ?>
    <p class="muted">No classes are running in this session. Switch classes and sections on in <a class="linkbtn" href="<?= esc($base . '/config#classes', 'attr') ?>">Classes &amp; Sections</a>.</p>
  <?php else: ?>
  <form method="post" id="ctForm" action="<?= esc($base . '/config/class-teachers', 'attr') ?>">
    <?= csrf_field() ?><input type="hidden" name="ses" value="<?= $ses ?>">
    <div class="ct-grid">
    <?php foreach ($byClass as $c): ?>
      <div class="ct-cls" data-cls="<?= esc(mb_strtolower('class ' . $c['name']), 'attr') ?>">
        <h3>Class <?= esc($c['name']) ?> <small><?= count($c['rows']) ?> section<?= count($c['rows']) === 1 ? '' : 's' ?></small></h3>
        <?php foreach ($c['rows'] as $r): $sel = (int) ($cur[$r['section_id']] ?? 0); ?>
          <div class="ct-row">
            <span class="sec-b"><b><?= esc($r['section']) ?></b><small><?= (int) $r['students'] ?> students</small></span>
            <span><select name="ct[<?= $r['section_id'] ?>]" data-o="<?= $sel ?: '' ?>" class="<?= $sel ? '' : 'empty' ?>" aria-label="Class teacher of <?= esc($c['name'] . '-' . $r['section'], 'attr') ?>"><?= view('school/admin/_staff_options', ['staff' => $staff, 'sel' => $sel]) ?></select><span class="dup" hidden></span></span>
          </div>
        <?php endforeach ?>
      </div>
    <?php endforeach ?>
    </div>
    <div class="savebar"><span class="small muted" id="chg">No unsaved changes</span><button class="btn btn-brand" type="submit"><?= ic('check') ?>Save class teachers</button></div>
  </form>
  <?php endif ?>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var f = document.getElementById('ctForm'); if (!f) return;
  var sels = [].slice.call(f.querySelectorAll('select')), total = sels.length, dirty = 0;
  var name = function (s) { var o = s.options[s.selectedIndex]; return o ? o.text.split(' · ')[0].replace(/ \(.*$/, '') : ''; };
  var refresh = function () {
    var by = {}, given = 0; dirty = 0;
    sels.forEach(function (s) {
      var lab = s.closest('.ct-cls').querySelector('h3').firstChild.textContent.trim().replace('Class ', '') + '-' + s.closest('.ct-row').querySelector('.sec-b b').textContent;
      if (s.value) { given++; (by[s.value] = by[s.value] || []).push(lab); }
      s.classList.toggle('ch', s.value !== s.dataset.o); s.classList.toggle('empty', !s.value); if (s.value !== s.dataset.o) dirty++;
    });
    sels.forEach(function (s) {
      var d = s.parentNode.querySelector('.dup'), list = s.value ? by[s.value] : null, me = s.closest('.ct-cls').querySelector('h3').firstChild.textContent.trim().replace('Class ', '') + '-' + s.closest('.ct-row').querySelector('.sec-b b').textContent;
      if (list && list.length > 1) { d.hidden = false; d.textContent = name(s) + ' is also class teacher of ' + list.filter(function (x) { return x !== me; }).join(', '); } else d.hidden = true;
    });
    document.getElementById('nGiven').textContent = given; document.getElementById('progBar').style.width = (total ? Math.round(given * 100 / total) : 0) + '%';
    document.getElementById('chg').textContent = dirty ? dirty + ' unsaved change' + (dirty > 1 ? 's' : '') : 'No unsaved changes';
  };
  f.addEventListener('change', refresh);
  f.addEventListener('submit', function () { dirty = 0; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  document.getElementById('find').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    document.querySelectorAll('.ct-cls').forEach(function (c) {
      var hit = !q || c.dataset.cls.indexOf(q) > -1 || [].some.call(c.querySelectorAll('select'), function (s) { return s.value && s.options[s.selectedIndex].text.toLowerCase().indexOf(q) > -1; });
      c.style.display = hit ? '' : 'none';
    });
  });
  refresh();
})();
</script>
<?= $this->endSection() ?>
