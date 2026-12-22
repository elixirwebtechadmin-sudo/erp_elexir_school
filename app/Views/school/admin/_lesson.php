<?php
/** Class diary: period cards and the "what was taught" drawer (needs _inv first). Shared by My Periods, Daily Lesson Report, Lesson Calendar. */
?>
<style>
.ls-list{display:grid;gap:10px}
.ls-p{border:1.5px solid var(--line);border-radius:16px;background:var(--surface);padding:12px 14px;display:grid;grid-template-columns:64px minmax(0,1fr) auto;gap:12px;align-items:start}
.ls-p.filled{border-color:color-mix(in srgb,var(--c-green) 45%,var(--line))}.ls-p.pending.past{border-color:color-mix(in srgb,var(--c-orange) 55%,var(--line))}.ls-p.off{opacity:.7;background:var(--surface-2)}
.ls-no{text-align:center;border-radius:12px;background:var(--surface-2);padding:6px 4px}.ls-no b{display:block;font-size:18px;line-height:1.1}.ls-no small{display:block;font-size:11px;color:var(--muted);font-weight:600}
.ls-main{min-width:0}.ls-main h3{margin:0;font-size:15px;display:flex;gap:6px;flex-wrap:wrap;align-items:center}.ls-main h3 span{color:var(--muted);font-weight:600;font-size:13px}
.ls-badges{display:flex;gap:5px;flex-wrap:wrap;margin-top:5px}.ls-badges .pill{font-size:11.5px}
.ls-sum{margin-top:7px;font-size:13px;display:grid;gap:4px}.ls-sum .ch{font-weight:700}.ls-sum p{margin:0;color:var(--ink);white-space:pre-line;overflow-wrap:anywhere}
.ls-sum .meta{color:var(--muted);font-size:12px}
.ls-chips{display:flex;gap:5px;flex-wrap:wrap}.ls-chip{font-size:12px;border:1px solid var(--line);border-radius:99px;padding:2px 9px;background:var(--surface-2)}
.ls-side{display:flex;flex-direction:column;gap:6px;align-items:flex-end}
@media (max-width:640px){.ls-p{grid-template-columns:52px minmax(0,1fr)}.ls-side{grid-column:1/-1;flex-direction:row;justify-content:space-between;align-items:center}}
.ls-topics{display:grid;gap:6px;max-height:320px;overflow-y:auto;padding:2px}
.ls-topic{display:flex;gap:9px;align-items:flex-start;border:1px solid var(--line);border-radius:12px;padding:8px 10px;cursor:pointer;font-size:13.5px;margin:0!important}
.ls-topic input{width:17px!important;height:17px!important;min-height:0!important;margin:1px 0 0!important;padding:0!important;flex:0 0 auto}
.ls-topic:has(input:checked){border-color:var(--brand,#7a4f00);background:color-mix(in srgb,var(--brand,#7a4f00) 8%,transparent)}
.ls-topic small{display:block;color:var(--c-green);font-size:11.5px;font-weight:700}
.ls-info{background:var(--surface-2);border-radius:14px;padding:10px 12px;font-size:13px;display:grid;gap:3px}
.ls-done{display:flex;gap:9px;align-items:center;font-size:13.5px;font-weight:700;border:1.5px dashed var(--line);border-radius:12px;padding:10px 12px;cursor:pointer;margin:0!important}
.ls-done input{width:18px!important;height:18px!important;min-height:0!important;margin:0!important;padding:0!important}
</style>
<script>
window.LESSON = (function () {
  var esc = INV.esc, BASE = <?= json_encode($base, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  function d2(s) { return INV.date(s).replace(/ \d{4}$/, ''); }
  function badges(r, o) {
    var b = [];
    if (r.what) b.push('<span class="pill purple">' + esc(r.what) + '</span>');
    if (r.is_sub && !(o && o.self && o.self === r.tt_teacher)) b.push('<span class="pill blue">Substitute' + (r.tt_teacher_name ? ' for ' + esc(r.tt_teacher_name) : '') + '</span>');
    if (r.on_leave && !r.is_sub) b.push('<span class="pill red">' + (o && o.self && o.self === r.tt_teacher ? 'You are on leave' : esc(r.tt_teacher_name || 'Teacher') + ' on leave · no substitute') + '</span>');
    return b.join('');
  }
  function status(r, today) {
    if (r.log) return '<span class="pill green">✓ Filled</span>';
    if (r.status === 'nocover') return '<span class="pill red">No cover</span>';
    return '<span class="pill ' + (r.date < today ? 'orange">Not filled' : 'blue">To fill') + '</span>';
  }
  function summary(log) {
    if (!log) return '';
    return '<div class="ls-sum">' + (log.chapter ? '<div class="ch">📖 ' + esc(log.chapter) + (log.chapter_done ? ' <span class="pill green" style="font-size:11px">Chapter finished</span>' : '') + '</div>' : '') +
      (log.topics.length ? '<div class="ls-chips">' + log.topics.map(function (t) { return '<span class="ls-chip">' + esc(t.name) + '</span>'; }).join('') + '</div>' : '') +
      (log.description ? '<p>' + esc(log.description) + '</p>' : '') + (log.homework ? '<p><b>Homework:</b> ' + esc(log.homework) + '</p>' : '') +
      '<div class="meta">By ' + esc(log.teacher_name || '—') + (log.submitted_name && log.submitted_name !== log.teacher_name ? ' · entered by ' + esc(log.submitted_name) : '') + ' · ' + INV.when(log.at) + '</div></div>';
  }
  /** one period card; opts: {who (show teacher name), date, today, can} */
  function card(r, o) {
    r.date = o.date;
    var off = r.on_leave && !r.is_sub && o.self === r.tt_teacher, given = o.self && r.tt_teacher === o.self && r.teacher !== o.self;
    var cls = 'ls-p ' + (r.log ? 'filled' : 'pending') + (o.date < o.today ? ' past' : '') + (off || given ? ' off' : '');
    var who = o.who ? '<div class="iv-small iv-muted" style="margin-top:3px">' + esc(r.teacher_name || '—') + (r.is_sub ? ' <span class="iv-muted">(for ' + esc(r.tt_teacher_name) + ')</span>' : '') + '</div>' : '';
    var note = given ? '<div class="iv-small iv-muted" style="margin-top:4px">' + (r.is_sub ? 'You are on leave · taken by ' + esc(r.teacher_name) + ' (substitute)' : 'No substitute was set') + '</div>' : '';
    var act = r.can === false || given ? (r.log ? '<button type="button" class="btn btn-ghost" data-open="' + r.key + '">View</button>' : '') :
      '<button type="button" class="btn ' + (r.log ? 'btn-ghost' : 'btn-brand') + '" data-open="' + r.key + '">' + (r.log ? 'Edit' : 'Fill') + '</button>';
    return '<article class="' + cls + '" data-key="' + r.key + '"><div class="ls-no"><small>Period</small><b>' + r.p + '</b><small>' + esc(r.start || '') + '</small></div>' +
      '<div class="ls-main"><h3>' + esc(r.label) + ' <span>· ' + esc(r.subject || 'Period') + '</span></h3>' + who + '<div class="ls-badges">' + badges(r, o) + '</div>' + note + summary(r.log) + '</div>' +
      '<div class="ls-side">' + (given || off ? (r.log ? status(r, o.today) : '<span class="pill">' + (r.is_sub ? 'Covered' : 'On leave') + '</span>') : status(r, o.today)) + act + '</div></article>';
  }
  /** the drawer to fill / edit / view one period */
  function open(date, key, done) {
    fetch(BASE + '/my-periods/form?date=' + date + '&key=' + encodeURIComponent(key), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) return EwtUI.notify.error(j.error);
      var r = j.row, log = j.log || {}, chs = j.chapters, can = j.can;
      var info = '<div class="ls-info"><b>' + esc(r.label) + ' · ' + esc(r.subject || 'Period') + '</b><span>' + INV.date(date) + ' · Period ' + r.p + (r.start ? ' (' + esc(r.start) + '–' + esc(r.end) + ')' : '') + '</span>' +
        '<span>' + (r.is_sub ? 'Substitute: <b>' + esc(r.teacher_name) + '</b> for ' + esc(r.tt_teacher_name) : 'Teacher: <b>' + esc(r.teacher_name || '—') + '</b>') + '</span>' + (r.what ? '<span>' + esc(r.what) + '</span>' : '') + '</div>';
      if (!can) {
        INV.drawer('Class diary', '', info + (j.log ? summary(j.log) : '<div class="iv-empty">' + (j.future ? 'This period is still to come. It can be filled on the day.' : 'Not filled yet.') + '</div>'));
        return;
      }
      var chOpts = '<option value="">' + (chs.length ? '— Choose the chapter —' : 'No syllabus for this subject yet') + '</option>' + chs.map(function (c, i) {
        return '<option value="' + c.id + '"' + (c.id === log.chapter_id ? ' selected' : '') + '>' + (i + 1) + '. ' + esc(c.name) + (c.done ? '  ✓ finished' : (c.last ? '  · last ' + d2(c.last) : '')) + '</option>';
      }).join('');
      var body = info +
        '<div class="field" style="margin:0"><label for="lsCh">Chapter</label><select id="lsCh">' + chOpts + '</select></div>' +
        '<div id="lsTp"></div>' +
        '<div class="field" style="margin:0"><label for="lsDesc">What was done in the period</label><textarea id="lsDesc" rows="4" placeholder="e.g. Explained with examples, solved Q1–5 on the board, class test on…">' + esc(log.description || '') + '</textarea></div>' +
        '<div class="field" style="margin:0"><label for="lsHw">Homework / class work (optional)</label><input id="lsHw" value="' + esc(log.homework || '') + '" placeholder="e.g. Exercise 3.2, Q6–10"></div>' +
        '<label class="ls-done" id="lsDoneW"><input type="checkbox" id="lsDone"' + (log.chapter_done ? ' checked' : '') + '> This chapter is finished in this class</label>' +
        '<div class="iv-acts" style="justify-content:space-between"><span>' + (j.log ? '<button type="button" class="btn btn-ghost" id="lsDel" style="color:var(--c-red)">Clear entry</button>' : '') + '</span><button type="button" class="btn btn-brand" id="lsSave">' + (j.log ? 'Save changes' : 'Submit') + '</button></div>';
      var d = INV.drawer(j.log ? 'Edit class diary' : 'Fill class diary', '', body), sel = d.querySelector('#lsCh'), tp = d.querySelector('#lsTp');
      var picked = (log.topics || []).map(function (t) { return t.id; });
      function topics() {
        var c = chs.filter(function (x) { return String(x.id) === sel.value; })[0];
        d.querySelector('#lsDoneW').hidden = !c;
        if (!c) { tp.innerHTML = ''; return; }
        if (!c.topics.length) { tp.innerHTML = '<div class="iv-small iv-muted">This chapter has no topics listed.</div>'; return; }
        var n = c.topics.filter(function (t) { return t.first; }).length;
        tp.innerHTML = '<div class="field" style="margin:0"><label>Topics covered <span class="iv-muted iv-small">(' + n + ' of ' + c.topics.length + ' already taught in this class)</span></label><div class="ls-topics">' + c.topics.map(function (t) {
          return '<label class="ls-topic"><input type="checkbox" value="' + t.id + '"' + (picked.indexOf(t.id) >= 0 ? ' checked' : '') + '><span>' + esc(t.name) + (t.first ? '<small>✓ Taught ' + d2(t.first) + (t.n > 1 ? ' · ' + t.n + ' periods' : '') + '</small>' : '') + '</span></label>';
        }).join('') + '</div></div>';
      }
      sel.onchange = function () { picked = []; topics(); }; topics();
      d.querySelector('#lsSave').onclick = function () {
        var b = this, t = [].map.call(d.querySelectorAll('.ls-topic input:checked'), function (x) { return x.value; });
        if (!sel.value && !d.querySelector('#lsDesc').value.trim()) return EwtUI.notify.error('Choose the chapter or write what was done in the period.');
        b.disabled = true;
        ewtPost(BASE + '/my-periods/save', { date: date, key: key, chapter_id: sel.value, 'topics[]': t, description: d.querySelector('#lsDesc').value, homework: d.querySelector('#lsHw').value, chapter_done: sel.value && d.querySelector('#lsDone').checked ? '1' : '' })
          .then(function (x) { b.disabled = false; if (x.error) return EwtUI.notify.error(x.error); EwtUI.notify.success(x.message); INV.close(); done && done(); })
          .catch(function () { b.disabled = false; EwtUI.notify.error('Could not save. Please try again.'); });
      };
      var del = d.querySelector('#lsDel');
      if (del) del.onclick = function () {
        EwtUI.confirm({ title: 'Clear this entry?', text: 'The chapter, topics and notes for this period will be removed.', danger: true, confirmText: 'Clear' }).then(function (ok) {
          if (ok) ewtPost(BASE + '/my-periods/delete', { date: date, key: key }).then(function (x) { if (x.error) return EwtUI.notify.error(x.error); EwtUI.notify.success(x.message); INV.close(); done && done(); });
        });
      };
    });
  }
  return { card: card, open: open, summary: summary, d2: d2 };
})();
</script>
