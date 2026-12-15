<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Messaging;
$oldType  = old('type', null, false) ?: $type;
$oldAud   = old('audience', null, false) ?: 'sections';
$oldSecs  = array_map('intval', (array) (old('sections', null, false) ?? []));
$oldChips = json_decode((string) (old('student_chips', null, false) ?? '[]'), true) ?: [];
$classes  = [];
foreach ($sections as $s) { $classes[$s['class_id']]['name'] = $s['class_name']; $classes[$s['class_id']]['secs'][] = $s; }
$hints = ['circular' => 'A formal letter to families, e.g. a fee notice, holiday list or an event.', 'notice' => 'A short announcement, e.g. school closed tomorrow.',
    'assignment' => 'Work to do and hand in; you can ask students to reply in the app by a last date.', 'homework' => 'Today’s homework for the class.',
    'diary' => 'A note in the student’s diary, e.g. bring colours tomorrow.', 'message' => 'A direct message to chosen families.'];
?>
<?= view('school/_msg_body_css') ?>
<style>
.cx{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:16px;align-items:start}@media(max-width:1100px){.cx{grid-template-columns:1fr}}
.cx>*{min-width:0}
.cx-f{display:grid;gap:14px}
.cx-f .row2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px}@media(max-width:620px){.cx-f .row2{grid-template-columns:1fr}}
.cx-f .row2>*{min-width:0}
.cx-lab{display:flex;justify-content:space-between;gap:8px;font-size:12.5px;font-weight:700;color:var(--muted);margin-bottom:6px}
.cx-in{width:100%;min-height:42px;border:1px solid var(--line);border-radius:12px;padding:0 12px;background:var(--surface);color:var(--ink);font:inherit;font-size:14px;box-sizing:border-box;max-width:100%}
.cx-in:focus{outline:2px solid color-mix(in srgb,var(--school) 50%,transparent);border-color:var(--school)}
/* editor */
.ed{border:1px solid var(--line);border-radius:14px;background:var(--surface);overflow:hidden}
.ed:focus-within{border-color:var(--school);box-shadow:0 0 0 3px color-mix(in srgb,var(--school) 18%,transparent)}
.ed-bar{display:flex;flex-wrap:wrap;gap:2px;padding:6px;border-bottom:1px solid var(--line);background:var(--surface-2);position:sticky;top:0;z-index:2}
.ed-bar button{min-width:34px;height:34px;border:0;border-radius:8px;background:transparent;color:var(--ink);font:inherit;font-size:13.5px;cursor:pointer;display:inline-grid;place-items:center;padding:0 7px}
.ed-bar button:hover{background:var(--surface)}.ed-bar button.on{background:color-mix(in srgb,var(--school) 16%,var(--surface));color:var(--school)}
.ed-bar .sep{width:1px;background:var(--line);margin:4px 3px}
.ed-bar .ico{width:16px;height:16px}
.ed-area{min-height:240px;max-height:60vh;overflow:auto;padding:14px 16px;outline:none}
.ed-area:empty::before{content:attr(data-placeholder);color:var(--muted);pointer-events:none}
.ed-foot{display:flex;justify-content:space-between;gap:8px;padding:6px 12px;border-top:1px solid var(--line);font-size:11.5px;color:var(--muted);flex-wrap:wrap}
/* audience */
.aud{display:grid;gap:8px}
.aud-opt{display:flex;gap:10px;align-items:flex-start;border:1.5px solid var(--line);border-radius:14px;padding:10px 12px;cursor:pointer}
.aud-opt:has(input:checked){border-color:var(--school);background:color-mix(in srgb,var(--school) 7%,var(--surface))}
.aud-opt input{margin-top:3px;accent-color:var(--school)}
.aud-opt b{display:block;font-size:13.5px}.aud-opt small{color:var(--muted);font-size:12px}
.secbox{border:1px solid var(--line);border-radius:12px;max-height:340px;overflow:auto;padding:6px}
.secbox .cl{padding:6px 4px;border-bottom:1px dashed var(--line)}.secbox .cl:last-child{border-bottom:0}
.secbox .cl>label{font-weight:700;font-size:13px;display:flex;gap:8px;align-items:center}
.secbox .ss{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 2px 24px}
.secbox .ss label{display:inline-flex;gap:6px;align-items:center;font-size:12.5px;border:1px solid var(--line);border-radius:99px;padding:3px 10px;cursor:pointer}
.secbox .ss label:has(input:checked){border-color:var(--school);background:color-mix(in srgb,var(--school) 10%,var(--surface))}
.secbox input{accent-color:var(--school)}
.secbox .n{color:var(--muted);font-size:11px}
.sq{position:relative}
.sq-res{position:absolute;left:0;right:0;top:calc(100% + 4px);background:var(--surface);border:1px solid var(--line);border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.12);max-height:260px;overflow:auto;z-index:5}
.sq-res button{display:block;width:100%;text-align:left;border:0;background:none;padding:8px 12px;font:inherit;font-size:13px;color:var(--ink);cursor:pointer}
.sq-res button:hover,.sq-res button:focus{background:var(--surface-2)}.sq-res small{color:var(--muted)}
.chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.chips span{display:inline-flex;gap:6px;align-items:center;font-size:12.5px;padding:4px 6px 4px 10px;border-radius:99px;background:var(--surface-2);border:1px solid var(--line);max-width:100%}
.chips button{border:0;background:none;cursor:pointer;color:var(--muted);font-size:14px;line-height:1;padding:0 4px}
.grpbox{border:1px solid var(--line);border-radius:12px;padding:6px;display:grid;gap:4px}
.gopt{display:flex;gap:10px;align-items:center;padding:8px 10px;border-radius:10px;cursor:pointer;font-size:13px;font-weight:600;min-width:0}
.gopt:hover{background:var(--surface-2)}.gopt:has(input:checked){background:color-mix(in srgb,var(--school) 10%,var(--surface));color:var(--school)}
.gopt input{accent-color:var(--school);margin:0;flex:0 0 auto}.gopt .ico{width:16px;height:16px;flex:0 0 auto;opacity:.8}
.gopt span{flex:1;min-width:0}.gopt em{font-style:normal;font-size:11.5px;font-weight:800;padding:1px 8px;border-radius:99px;background:var(--surface-2);color:var(--muted)}
.gsub{padding:0 6px 6px 36px;display:none}.gsub select{min-height:38px;font-size:13px;min-width:0;text-overflow:ellipsis}
.sumbox{border-radius:16px;padding:14px;background:color-mix(in srgb,var(--school) 9%,var(--surface));border:1px solid color-mix(in srgb,var(--school) 30%,transparent)}
.sumbox b{font-size:28px;display:block;color:var(--school);line-height:1.1}.sumbox small{font-size:12.5px;color:var(--muted)}
.sw{display:flex;gap:10px;align-items:center;cursor:pointer;font-size:13.5px;font-weight:600}
.sw input{width:42px;height:24px;appearance:none;border-radius:99px;background:var(--line);position:relative;cursor:pointer;transition:.2s;flex:0 0 auto;margin:0}
.sw input::after{content:"";position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:.2s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.sw input:checked{background:var(--c-green)}.sw input:checked::after{left:21px}
.files{display:grid;gap:6px;margin-top:8px}
.files div{display:flex;gap:8px;align-items:center;font-size:12.5px;padding:6px 10px;border:1px solid var(--line);border-radius:10px;min-width:0}
.files div span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;min-width:0}
.files small{color:var(--muted);flex:0 0 auto}.files button{border:0;background:none;color:var(--c-red);cursor:pointer;font-size:15px}
.drop{display:block;border:1.5px dashed var(--line);border-radius:12px;padding:14px;text-align:center;font-size:13px;color:var(--muted);cursor:pointer}
.drop.over{border-color:var(--school);background:color-mix(in srgb,var(--school) 6%,var(--surface))}
.drop b{color:var(--school)}
</style>
<section class="page-head">
  <div><h1><?= esc(Messaging::TYPES[$type][1]) ?></h1><p><?= esc($hints[$type]) ?> It goes to the active students of <?= esc($session['label'] ?? 'this session') ?> you choose, and you can see who has opened it.</p></div>
</section>
<?= view('school/admin/_comm_tabs', ['tabs' => $tabs, 'base' => $base]) ?>
<form method="post" action="<?= esc($base . '/comm/send', 'attr') ?>" enctype="multipart/form-data" id="cForm" novalidate>
<?= csrf_field() ?><input type="hidden" name="type" id="cType" value="<?= esc($type, 'attr') ?>">
<div class="cx">
  <div class="cx-f">
    <section class="card cx-f">
      <div class="row2">
        <div id="subjWrap"><label class="cx-lab" for="cSubj">Subject</label><select class="cx-in" id="cSubj" name="subject_id"><option value="">— Not for one subject —</option><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"<?= (string) old('subject_id', null, false) === (string) $s['id'] ? ' selected' : '' ?>><?= esc($s['name']) ?></option><?php endforeach ?></select></div>
      </div>
      <div><label class="cx-lab" for="cTitle"><span>Title</span><span id="tCount">0 / 200</span></label><input class="cx-in" id="cTitle" name="title" maxlength="200" required value="<?= esc(old('title', null, false) ?? '', 'attr') ?>" placeholder="e.g. Annual Day on 20 December"></div>
      <div>
        <div class="cx-lab"><span id="edLab">Message</span><span>Paste text or links from anywhere; formatting and links are kept</span></div>
        <div class="ed">
          <div class="ed-bar" role="toolbar" aria-label="Formatting" aria-controls="edArea">
            <button type="button" data-cmd="bold" title="Bold (Ctrl+B)" aria-label="Bold"><b>B</b></button>
            <button type="button" data-cmd="italic" title="Italic (Ctrl+I)" aria-label="Italic"><i style="font-family:serif">I</i></button>
            <button type="button" data-cmd="underline" title="Underline (Ctrl+U)" aria-label="Underline"><u>U</u></button>
            <button type="button" data-cmd="strikeThrough" title="Strike through" aria-label="Strike through"><s>S</s></button>
            <span class="sep"></span>
            <button type="button" data-block="h2" title="Big heading" aria-label="Big heading">H1</button>
            <button type="button" data-block="h3" title="Small heading" aria-label="Small heading">H2</button>
            <button type="button" data-block="p" title="Normal text" aria-label="Normal text">¶</button>
            <span class="sep"></span>
            <button type="button" data-cmd="insertUnorderedList" title="Bullet list" aria-label="Bullet list">•≡</button>
            <button type="button" data-cmd="insertOrderedList" title="Numbered list" aria-label="Numbered list">1≡</button>
            <button type="button" data-block="blockquote" title="Quote / highlight box" aria-label="Quote">❝</button>
            <button type="button" data-cmd="insertHorizontalRule" title="Line" aria-label="Line">―</button>
            <span class="sep"></span>
            <button type="button" id="edLink" title="Add link (Ctrl+K)" aria-label="Add link"><?= ic('link') ?></button>
            <button type="button" data-cmd="unlink" title="Remove link" aria-label="Remove link" style="text-decoration:line-through;font-size:12px">link</button>
            <button type="button" data-cmd="removeFormat" title="Clear formatting" aria-label="Clear formatting">T̸</button>
            <span class="sep"></span>
            <button type="button" data-cmd="undo" title="Undo (Ctrl+Z)" aria-label="Undo">↶</button>
            <button type="button" data-cmd="redo" title="Redo (Ctrl+Y)" aria-label="Redo">↷</button>
          </div>
          <div class="ed-area mbody" id="edArea" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="edLab" data-placeholder="Write here… Web addresses you type or paste become clickable links."><?= Messaging::sanitize((string) (old('body', null, false) ?? '')) ?></div>
          <div class="ed-foot"><span>Tip: select text and press Ctrl+K to make it a link</span><span id="wCount">0 words</span></div>
        </div>
        <input type="hidden" name="body" id="cBody">
      </div>
      <div>
        <div class="cx-lab"><span>Attachments</span><span>Up to 5 files · 10 MB each</span></div>
        <label class="drop" id="drop" for="cFiles"><?= ic('clip') ?> Drop files here or <b>choose files</b><br><small>PDF, photos, Word, Excel, PowerPoint, text</small></label>
        <input type="file" id="cFiles" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt" hidden>
        <div class="files" id="fList"></div>
      </div>
    </section>
  </div>

  <div class="cx-f">
    <section class="card">
      <div class="cx-lab">Send to</div>
      <div class="aud">
        <label class="aud-opt"><input type="radio" name="audience" value="school"<?= $oldAud === 'school' ? ' checked' : '' ?>><div><b>Whole school</b><small><?= number_format($schoolCount) ?> active students</small></div></label>
        <label class="aud-opt"><input type="radio" name="audience" value="sections"<?= $oldAud === 'sections' ? ' checked' : '' ?>><div><b>Classes / sections</b><small>Every student of the sections you tick</small></div></label>
        <div id="audSec" class="secbox">
          <?php if (! $classes): ?><p class="muted small">No sections are switched on for this session.</p><?php endif ?>
          <?php foreach ($classes as $cid => $c): ?><div class="cl">
            <label><input type="checkbox" class="clsAll" data-c="<?= $cid ?>"> Class <?= esc($c['name']) ?></label>
            <div class="ss"><?php foreach ($c['secs'] as $s): ?><label><input type="checkbox" name="sections[]" value="<?= $s['id'] ?>" data-c="<?= $cid ?>" data-n="<?= (int) $s['students'] ?>"<?= in_array((int) $s['id'], $oldSecs, true) ? ' checked' : '' ?>><?= esc($s['name']) ?> <span class="n">(<?= (int) $s['students'] ?>)</span></label><?php endforeach ?></div>
          </div><?php endforeach ?>
        </div>
        <label class="aud-opt"><input type="radio" name="audience" value="students"<?= $oldAud === 'students' ? ' checked' : '' ?>><div><b>Chosen students</b><small>Search by name, admission no. or mobile</small></div></label>
        <div id="audStu">
          <div class="sq"><input class="cx-in" id="sq" type="search" placeholder="Type a name, admission no. or mobile…" autocomplete="off" aria-label="Find a student"><div class="sq-res" id="sqRes" hidden></div></div>
          <div class="chips" id="chips"></div>
          <input type="hidden" name="students" id="cStu"><input type="hidden" name="student_chips" id="cChips">
        </div>
        <?php if ($groups): $og = old('group', null, false) ?: 'new'; $gi = ['new' => 'cap', 'hostel' => 'bed', 'hostel_new' => 'bed', 'transport' => 'bus', 'transport_new' => 'bus', 'bus' => 'bus', 'trip' => 'clock']; ?>
        <label class="aud-opt"><input type="radio" name="audience" value="group"<?= $oldAud === 'group' ? ' checked' : '' ?>><div><b>Student groups</b><small>New students, hostel, transport, one bus or one trip</small></div></label>
        <div id="audGrp" class="grpbox">
          <?php foreach (Messaging::GROUPS as $k => $lab): $n = $groups['counts'][$k] ?? null; ?>
            <label class="gopt"><input type="radio" name="group" value="<?= $k ?>" data-n="<?= (int) $n ?>"<?= $og === $k ? ' checked' : '' ?>><?= ic($gi[$k]) ?><span><?= esc($lab) ?></span><?php if ($n !== null): ?><em><?= $n ?></em><?php endif ?></label>
            <?php if ($k === 'bus'): ?><div class="gsub" data-for="bus"><?php if ($groups['buses']): ?><select class="cx-in" name="bus_id" id="gBus" aria-label="Bus"><?php foreach ($groups['buses'] as $v): ?><option value="<?= $v['id'] ?>" data-n="<?= $v['n'] ?>"<?= (string) old('bus_id', null, false) === (string) $v['id'] ? ' selected' : '' ?>>Bus <?= esc($v['bus_no'] ?: $v['reg_no']) ?> · <?= esc($v['reg_no']) ?> — <?= $v['n'] ?> students</option><?php endforeach ?></select><?php else: ?><p class="small muted">No active buses yet. Add them in Transport Mgmt → Buses.</p><?php endif ?></div><?php endif ?>
            <?php if ($k === 'trip'): ?><div class="gsub" data-for="trip"><?php if ($groups['trips']): ?><select class="cx-in" name="trip_id" id="gTrip" aria-label="Trip"><?php foreach ($groups['trips'] as $t): ?><option value="<?= $t['id'] ?>" data-n="<?= $t['n'] ?>"<?= (string) old('trip_id', null, false) === (string) $t['id'] ? ' selected' : '' ?>>Bus <?= esc($t['bus_no'] ?: $t['reg_no']) ?> · <?= esc($t['name']) ?> (<?= $t['direction'] === 'pickup' ? 'Pickup' : 'Drop' ?><?= $t['start_time'] ? ' ' . date('h:i A', strtotime($t['start_time'])) : '' ?>) — <?= $t['n'] ?> students</option><?php endforeach ?></select><?php else: ?><p class="small muted">No trips this session yet. Add them in Transport Mgmt → Bus Trips.</p><?php endif ?></div><?php endif ?>
          <?php endforeach ?>
          <p class="small muted" style="margin:6px 2px 0">“New” means admitted as a new student this session.</p>
        </div>
        <?php endif ?>
      </div>
    </section>
    <section class="card" style="display:grid;gap:12px">
      <label class="sw"><input type="checkbox" name="reply_allowed" value="1" id="cReply"<?= old('reply_allowed', null, false) ? ' checked' : '' ?>> Families can reply in the app</label>
      <div id="replyBox" class="row2" style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px">
        <div style="min-width:0"><label class="cx-lab" for="rDate">Last date</label><input class="cx-in" type="date" id="rDate" name="reply_date" min="<?= date('Y-m-d') ?>" value="<?= esc(old('reply_date', null, false) ?? '', 'attr') ?>"></div>
        <div style="min-width:0"><label class="cx-lab" for="rTime">Last time</label><input class="cx-in" type="time" id="rTime" name="reply_time" value="<?= esc(old('reply_time', null, false) ?: '23:59', 'attr') ?>"></div>
        <div class="small muted" style="grid-column:1/-1">Leave the date empty to accept replies any time.</div>
      </div>
    </section>
    <section class="sumbox" aria-live="polite"><small>This will go to</small><b id="sumN">0</b><small id="sumT">students</small></section>
    <button class="btn btn-brand" type="submit" id="sendBtn" style="width:100%;min-height:48px;font-size:15px"><?= ic('send') ?>Send now</button>
  </div>
</div>
</form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var f = $('#cForm'), ed = $('#edArea'), hints = <?= json_encode($hints) ?>, schoolN = <?= (int) $schoolCount ?>, stuUrl = <?= json_encode($base . '/comm/students') ?>;

  /* ---------- type ---------- */
  var type = function () { return $('#cType').value; }, typeName = <?= json_encode(Messaging::TYPES[$type][0]) ?>;
  $('#subjWrap').style.display = ['assignment', 'homework', 'diary'].indexOf(type()) >= 0 ? '' : 'none';
  $('#edLab').textContent = type() === 'assignment' ? 'Instructions' : 'Message';
  if (type() === 'assignment' && !<?= json_encode((bool) old('title', null, false)) ?>) $('#cReply').checked = true;

  /* ---------- title ---------- */
  var tc = function () { $('#tCount').textContent = $('#cTitle').value.length + ' / 200'; }; $('#cTitle').addEventListener('input', tc); tc();

  /* ---------- editor ---------- */
  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
  var ALLOWED = { P: 1, BR: 1, B: 1, STRONG: 1, I: 1, EM: 1, U: 1, S: 1, A: 1, UL: 1, OL: 1, LI: 1, H2: 1, H3: 1, H4: 1, BLOCKQUOTE: 1, TABLE: 1, THEAD: 1, TBODY: 1, TR: 1, TH: 1, TD: 1, HR: 1, SUB: 1, SUP: 1 };
  var RENAME = { DIV: 'P', H1: 'H2', H5: 'H4', H6: 'H4', STRIKE: 'S', DEL: 'S', INS: 'U' }, DROP = /^(SCRIPT|STYLE|META|LINK|IFRAME|OBJECT|EMBED|SVG|MATH|FORM|INPUT|BUTTON|SELECT|TEXTAREA|TITLE|HEAD|IMG|VIDEO|AUDIO|NOSCRIPT|TEMPLATE|O:P)$/;
  var URL_RE = /\b((?:https?:\/\/|www\.)[^\s<>"]+[^\s<>".,;:!?)\]'])/gi;
  var URL_ONE = new RegExp(URL_RE.source, 'i');
  var linkify = function (root) {
    var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT), list = [], n;
    while ((n = w.nextNode())) if (!n.parentNode.closest('a') && URL_ONE.test(n.nodeValue)) list.push(n);
    list.forEach(function (t) { var frag = document.createDocumentFragment(), s = t.nodeValue, last = 0; s.replace(URL_RE, function (m, u, off) {
      frag.appendChild(document.createTextNode(s.slice(last, off))); var a = document.createElement('a'); a.href = /^www\./i.test(u) ? 'https://' + u : u; a.textContent = u; frag.appendChild(a); last = off + u.length; });
      frag.appendChild(document.createTextNode(s.slice(last))); t.parentNode.replaceChild(frag, t); });
  };
  var clean = function (node) {
    [].slice.call(node.childNodes).forEach(function (c) {
      if (c.nodeType === 3) return;
      if (c.nodeType !== 1) { c.remove(); return; }
      var tag = c.tagName.toUpperCase();
      if (DROP.test(tag)) { c.remove(); return; }
      clean(c);
      // keep bold / italic / underline written as styles (Google Docs, Word)
      var st = c.getAttribute('style') || '', wrap = [];
      if (/font-weight:\s*(bold|[6-9]00)/i.test(st) && tag !== 'B' && tag !== 'STRONG' && !/^H\d/.test(tag)) wrap.push('B');
      if (/font-style:\s*italic/i.test(st) && tag !== 'I' && tag !== 'EM') wrap.push('I');
      if (/text-decoration[^;]*underline/i.test(st) && tag !== 'U' && tag !== 'A') wrap.push('U');
      var t2 = RENAME[tag] || tag, el = c;
      if (!ALLOWED[t2]) { var fr = document.createDocumentFragment(); while (c.firstChild) fr.appendChild(c.firstChild); el = fr; }
      else if (t2 !== tag) { el = document.createElement(t2); while (c.firstChild) el.appendChild(c.firstChild); }
      if (el.nodeType === 1) { var href = tag === 'A' ? (c.getAttribute('href') || '').trim() : null;
        [].slice.call(el.attributes).forEach(function (a) { if (!((t2 === 'TD' || t2 === 'TH') && /^(colspan|rowspan)$/.test(a.name))) el.removeAttribute(a.name); });
        if (t2 === 'A') { if (/^(https?:|mailto:|tel:)/i.test(href)) el.setAttribute('href', href); else { var fr2 = document.createDocumentFragment(); while (el.firstChild) fr2.appendChild(el.firstChild); el = fr2; } } }
      wrap.forEach(function (w) { var x = document.createElement(w); x.appendChild(el); el = x; });
      if (el !== c) c.parentNode.replaceChild(el, c);
    });
  };
  ed.addEventListener('paste', function (e) {
    var cd = e.clipboardData; if (!cd) return; e.preventDefault();
    var html = cd.getData('text/html'), text = cd.getData('text/plain'), box = document.createElement('div');
    if (html) { box.innerHTML = new DOMParser().parseFromString(html, 'text/html').body.innerHTML; clean(box); }
    else { text.split(/\r?\n\r?\n/).forEach(function (para) { var p = document.createElement('p'); para.split(/\r?\n/).forEach(function (l, i) { if (i) p.appendChild(document.createElement('br')); p.appendChild(document.createTextNode(l)); }); box.appendChild(p); });
      if (box.children.length === 1) box.innerHTML = box.firstChild.innerHTML; }
    linkify(box);
    document.execCommand('insertHTML', false, box.innerHTML);
  });
  ed.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files.length) { e.preventDefault(); addFiles(e.dataTransfer.files); } });
  var fmt = function (cmd, val) { ed.focus(); document.execCommand(cmd, false, val || null); state(); count(); };
  $$('.ed-bar [data-cmd]').forEach(function (b) { b.addEventListener('mousedown', function (e) { e.preventDefault(); }); b.addEventListener('click', function () { fmt(b.dataset.cmd); }); });
  $$('.ed-bar [data-block]').forEach(function (b) { b.addEventListener('mousedown', function (e) { e.preventDefault(); }); b.addEventListener('click', function () {
    var cur = (document.queryCommandValue('formatBlock') || '').toLowerCase(); fmt('formatBlock', '<' + (cur === b.dataset.block ? 'p' : b.dataset.block) + '>'); }); });
  var saved = null;
  var addLink = function () {
    var sel = window.getSelection(); saved = sel.rangeCount && ed.contains(sel.anchorNode) ? sel.getRangeAt(0).cloneRange() : null;
    var a = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentNode).closest('a'), txt = saved ? saved.toString() : '';
    U.prompt({ title: a ? 'Edit link' : 'Add link', text: 'Paste the web address (https://…), an email or a phone number.', value: a ? a.getAttribute('href') : (/^(https?:\/\/|www\.)/i.test(txt) ? txt : 'https://'),
      validate: function (v) { v = (v || '').trim(); return /^(https?:\/\/[^\s]+\.[^\s]+|www\.[^\s]+\.[^\s]+|mailto:[^\s]+@[^\s]+|tel:\+?[0-9 -]{6,}|[^\s@]+@[^\s@]+\.[^\s@]+)$/i.test(v) ? '' : 'Enter a full web address like https://example.com'; } })
      .then(function (v) { if (!v) return; v = v.trim(); if (/^www\./i.test(v)) v = 'https://' + v; else if (/^[^\s@:]+@[^\s@]+\.[^\s@]+$/.test(v)) v = 'mailto:' + v;
        ed.focus(); var s = window.getSelection(); if (saved) { s.removeAllRanges(); s.addRange(saved); }
        if (a) { a.setAttribute('href', v); } else if (s.isCollapsed || !saved) { document.execCommand('insertHTML', false, '<a href="' + esc(v) + '">' + esc(v.replace(/^mailto:|^tel:/, '')) + '</a>&nbsp;'); }
        else document.execCommand('createLink', false, v); count(); });
  };
  $('#edLink').addEventListener('mousedown', function (e) { e.preventDefault(); }); $('#edLink').addEventListener('click', addLink);
  ed.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); addLink(); }
    // a web address typed then space / enter becomes a link
    if (e.key === ' ' || e.key === 'Enter') { var s = window.getSelection(), n = s.anchorNode; if (n && n.nodeType === 3 && !n.parentNode.closest('a')) { var before = n.nodeValue.slice(0, s.anchorOffset), m = before.match(/((?:https?:\/\/|www\.)[^\s]+[^\s.,;:!?)\]'"])$/i);
      if (m) { var r = document.createRange(); r.setStart(n, s.anchorOffset - m[1].length); r.setEnd(n, s.anchorOffset); var a = document.createElement('a'); a.href = /^www\./i.test(m[1]) ? 'https://' + m[1] : m[1]; r.surroundContents(a); s.collapse(a.parentNode, [].indexOf.call(a.parentNode.childNodes, a) + 1); } } } });
  var state = function () { $$('.ed-bar [data-cmd]').forEach(function (b) { try { b.classList.toggle('on', ['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList'].indexOf(b.dataset.cmd) >= 0 && document.queryCommandState(b.dataset.cmd)); } catch (e) {} });
    var cur = (document.queryCommandValue('formatBlock') || '').toLowerCase(); $$('.ed-bar [data-block]').forEach(function (b) { b.classList.toggle('on', cur === b.dataset.block); }); };
  document.addEventListener('selectionchange', function () { if (ed.contains(document.activeElement) || document.activeElement === ed) state(); });
  var count = function () { var w = (ed.innerText || '').trim().split(/\s+/).filter(Boolean).length; $('#wCount').textContent = w + ' word' + (w === 1 ? '' : 's'); };
  ed.addEventListener('input', function () { if (ed.innerHTML === '<br>' || ed.innerHTML === '<p><br></p>') ed.innerHTML = ''; count(); }); count();
  // clicking a link inside the editor shouldn't navigate; Ctrl+click opens it
  ed.addEventListener('click', function (e) { var a = e.target.closest('a'); if (a) { e.preventDefault(); if (e.ctrlKey || e.metaKey) window.open(a.href, '_blank', 'noopener'); } });

  /* ---------- files ---------- */
  var EXT = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'], fileIn = $('#cFiles'), picked = [];
  var size = function (b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; };
  var syncFiles = function () { var dt = new DataTransfer(); picked.forEach(function (x) { dt.items.add(x); }); fileIn.files = dt.files;
    $('#fList').innerHTML = picked.map(function (x, i) { return '<div>📎 <span>' + esc(x.name) + '</span><small>' + size(x.size) + '</small><button type="button" data-rm="' + i + '" aria-label="Remove ' + esc(x.name) + '">✕</button></div>'; }).join(''); };
  var addFiles = function (list) { [].forEach.call(list, function (x) { var ext = (x.name.split('.').pop() || '').toLowerCase();
      if (picked.length >= 5) { U.notify.error('Attach up to 5 files.'); return; }
      if (EXT.indexOf(ext) < 0) { U.notify.error('“' + x.name + '” isn’t allowed. Use PDF, images, Word, Excel, PowerPoint or text.'); return; }
      if (x.size > 10485760) { U.notify.error('“' + x.name + '” is bigger than 10 MB.'); return; }
      if (picked.some(function (p) { return p.name === x.name && p.size === x.size; })) return;
      picked.push(x); }); syncFiles(); };
  fileIn.addEventListener('change', function () { var l = [].slice.call(fileIn.files); fileIn.value = ''; addFiles(l); });
  $('#fList').addEventListener('click', function (e) { var b = e.target.closest('[data-rm]'); if (b) { picked.splice(+b.dataset.rm, 1); syncFiles(); } });
  var drop = $('#drop'); ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { addFiles(e.dataTransfer.files); });

  /* ---------- audience ---------- */
  var chips = <?= json_encode(array_values(array_filter($oldChips, static fn ($c) => is_array($c) && isset($c['id'], $c['label'])))) ?>;
  var aud = function () { return (f.querySelector('input[name=audience]:checked') || {}).value; };
  var grp = function () { return (f.querySelector('input[name=group]:checked') || {}).value; };
  var grpN = function () { var g = grp(); if (g === 'bus' || g === 'trip') { var sel = $(g === 'bus' ? '#gBus' : '#gTrip'); return sel && sel.selectedOptions[0] ? +sel.selectedOptions[0].dataset.n : 0; }
    var r = f.querySelector('input[name=group]:checked'); return r ? +r.dataset.n : 0; };
  var total = function () { var a = aud(); if (a === 'school') return schoolN; if (a === 'students') return chips.length; if (a === 'group') return grpN();
    return $$('#audSec input[name="sections[]"]:checked').reduce(function (s, c) { return s + (+c.dataset.n); }, 0); };
  var summary = function () { var a = aud(), n = total();
    $('#audSec').style.display = a === 'sections' ? '' : 'none'; $('#audStu').style.display = a === 'students' ? '' : 'none';
    if ($('#audGrp')) { $('#audGrp').style.display = a === 'group' ? '' : 'none'; $$('.gsub').forEach(function (d) { d.style.display = d.dataset.for === grp() ? 'block' : 'none'; }); }
    $('#sumN').textContent = n.toLocaleString('en-IN');
    var secs = $$('#audSec input[name="sections[]"]:checked').length;
    $('#sumT').textContent = (n === 1 ? 'student' : 'students') + (a === 'school' ? ' · whole school' : a === 'sections' ? ' · ' + secs + ' section' + (secs === 1 ? '' : 's') : a === 'group' ? ' · ' + ((f.querySelector('input[name=group]:checked') || {}).parentNode || { textContent: '' }).textContent.replace(/\d+$/, '').trim().toLowerCase() : ' · chosen one by one');
    $$('.clsAll').forEach(function (c) { var all = $$('#audSec input[data-c="' + c.dataset.c + '"][name="sections[]"]'), on = all.filter(function (x) { return x.checked; }).length; c.checked = on === all.length && on > 0; c.indeterminate = on > 0 && on < all.length; });
    $('#cStu').value = chips.map(function (c) { return c.id; }).join(','); $('#cChips').value = JSON.stringify(chips);
    $('#chips').innerHTML = chips.map(function (c, i) { return '<span>' + esc(c.label) + '<button type="button" data-x="' + i + '" aria-label="Remove ' + esc(c.label) + '">✕</button></span>'; }).join(''); };
  $$('input[name=audience]').forEach(function (r) { r.addEventListener('change', summary); });
  if ($('#audGrp')) $('#audGrp').addEventListener('change', summary);
  $('#audSec').addEventListener('change', function (e) { if (e.target.classList.contains('clsAll')) $$('#audSec input[data-c="' + e.target.dataset.c + '"][name="sections[]"]').forEach(function (x) { x.checked = e.target.checked; }); summary(); });
  $('#chips').addEventListener('click', function (e) { var b = e.target.closest('[data-x]'); if (b) { chips.splice(+b.dataset.x, 1); summary(); } });
  var sq = $('#sq'), res = $('#sqRes'), timer;
  sq.addEventListener('input', function () { clearTimeout(timer); var q = sq.value.trim(); if (q.length < 2) { res.hidden = true; return; }
    timer = setTimeout(function () { fetch(stuUrl + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      res.innerHTML = j.students.length ? j.students.map(function (s) { var have = chips.some(function (c) { return +c.id === +s.id; });
        return '<button type="button" data-s=\'' + esc(JSON.stringify({ id: s.id, label: s.name + ' (' + s.class_name + '-' + s.section + ')' })) + '\'' + (have ? ' disabled' : '') + '><b>' + esc(s.name) + '</b> <small>' + esc(s.class_name + '-' + s.section + ' · ' + (s.admission_no || '')) + (have ? ' · added' : '') + '</small></button>'; }).join('')
        : '<div class="small muted" style="padding:10px 12px">No active student found.</div>'; res.hidden = false; }); }, 250); });
  res.addEventListener('click', function (e) { var b = e.target.closest('[data-s]'); if (!b) return; chips.push(JSON.parse(b.dataset.s)); summary(); b.disabled = true; sq.focus(); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.sq')) res.hidden = true; });
  sq.addEventListener('keydown', function (e) { if (e.key === 'Escape') res.hidden = true; if (e.key === 'ArrowDown') { var b = res.querySelector('button:not([disabled])'); if (b) { e.preventDefault(); b.focus(); } } });
  summary();

  /* ---------- reply ---------- */
  var onReply = function () { $('#replyBox').style.display = $('#cReply').checked ? 'grid' : 'none'; };
  $('#cReply').addEventListener('change', onReply); onReply();

  /* ---------- send ---------- */
  var ok = false;
  f.addEventListener('submit', function (e) {
    if (ok) return; e.preventDefault();
    var box = document.createElement('div'); box.innerHTML = ed.innerHTML; clean(box); linkify(box);
    var html = box.innerHTML.trim(), text = (box.textContent || '').trim();
    var t = type(), n = total(), title = $('#cTitle').value.trim();
    var err = !title ? 'Write a title.' : !text && !picked.length ? 'Write the message or attach a file.' : !n ? (aud() === 'sections' ? 'Tick at least one section.' : aud() === 'students' ? 'Add at least one student.' : aud() === 'group' ? 'No active students are in that group right now.' : 'No active students to send to.') : '';
    if (err) { U.notify.error(err); if (!title) $('#cTitle').focus(); return; }
    $('#cBody').value = text ? html : '';
    var label = typeName;
    U.confirm({ title: 'Send this ' + label.toLowerCase() + '?', text: '“' + title + '” goes to ' + n.toLocaleString('en-IN') + ' student' + (n === 1 ? '' : 's') + '. Families see it in the app straight away.', confirmText: 'Send now' })
      .then(function (yes) { if (!yes) return; ok = true; var b = $('#sendBtn'); b.disabled = true; b.textContent = 'Sending…'; HTMLFormElement.prototype.submit.call(f); });
  });
})();
</script>
<?= $this->endSection() ?>
