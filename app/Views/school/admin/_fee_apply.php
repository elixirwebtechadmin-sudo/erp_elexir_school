<?php /* "Update student bills" button: rebuilds bills 300 students at a time, so big schools don't time out. Needs $base, $ses. */ ?>
<div id="applyBox" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
  <select id="applyClass" aria-label="Class to update" style="min-height:40px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink)">
    <option value="">All classes</option><?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach ?>
  </select>
  <button type="button" class="btn btn-brand" id="applyBtn"><?= ic('check') ?>Update student bills</button>
  <span id="applyProg" class="small muted" aria-live="polite"></span>
</div>
<script>
(function () {
  var btn = document.getElementById('applyBtn'), prog = document.getElementById('applyProg'), csrfName = <?= json_encode(csrf_token()) ?>, csrf = <?= json_encode(csrf_hash()) ?>;
  btn.onclick = function () {
    var cls = document.getElementById('applyClass'), label = cls.options[cls.selectedIndex].text;
    EwtUI.confirm({ title: 'Update student bills?', text: 'Bills for ' + label.toLowerCase() + ' are rebuilt from the fee structure, fee months and concessions. Paid amounts, and fees you changed for one student, are kept.', confirmText: 'Update bills' }).then(function (ok) {
      if (!ok) return;
      btn.disabled = true;
      var step = function (offset) {
        var fd = new FormData(); fd.append(csrfName, csrf); fd.append('ses', <?= (int) $ses ?>); fd.append('class', cls.value); fd.append('offset', offset);
        fetch(<?= json_encode($base . '/fees/apply') ?>, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
          .then(function (j) {
            csrf = j.csrf || csrf;
            prog.textContent = j.total ? j.done + ' of ' + j.total + ' students done' : '';
            if (j.finished) { btn.disabled = false; EwtUI.notify.success(j.message); return; }
            step(j.done);
          }).catch(function () { btn.disabled = false; prog.textContent = ''; EwtUI.notify.error('Bills could not be updated. Reload the page and try again.'); });
      };
      prog.textContent = 'Starting…'; step(0);
    });
  };
})();
</script>
