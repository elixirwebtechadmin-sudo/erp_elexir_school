<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$mn    = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$today = date('Y-m-d');
$sum   = static fn (string $k) => array_sum(array_column($summary, $k));
$byM   = array_column($summary, null, 'month_no');
$dueNow = 0.0;
foreach ($summary as $s) { if ($s['due_on'] <= $today) { $dueNow += max(0, (float) $s['due']); } }
// default "pay up to": the latest month already due, else the first month with something left
$upto = null;
foreach ($months as $m) { if (isset($byM[$m['month_no']]) && $m['due_date'] <= $today && (float) $byM[$m['month_no']]['due'] > 0) { $upto = (int) $m['month_no']; } }
if ($upto === null) { foreach ($months as $m) { if (isset($byM[$m['month_no']]) && (float) $byM[$m['month_no']]['due'] > 0) { $upto = (int) $m['month_no']; break; } } }
$mode  = $mode ?? 'fees';
$tr    = $mode === 'transport';
$sUrl  = $base . '/fees/student/' . $e['id'];
$payUrl = $base . ($tr ? '/transport/collect/' : '/fees/student/') . $e['id'] . '/pay';
$init  = implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($e['name'])), 0, 2)));
?>
<style>
.fs-head{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:16px;align-items:center}
@media(max-width:800px){.fs-head{grid-template-columns:auto minmax(0,1fr)}.fs-head .opts{grid-column:1/-1}}
.big-av{width:64px;height:64px;border-radius:18px;display:grid;place-items:center;font-weight:800;font-size:20px;color:#fff;background:var(--school);overflow:hidden}
.big-av img{width:100%;height:100%;object-fit:cover}
.fs-head h2{margin:0;font-size:20px}.fs-head .meta{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:13px;color:var(--muted);margin-top:4px}
.badge2{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:var(--surface-2);border:1px solid var(--line);color:var(--ink)}
.opts{display:grid;grid-template-columns:repeat(3,auto);gap:8px;align-items:end}
@media(max-width:560px){.opts{grid-template-columns:1fr 1fr}}
.opts label{display:grid;gap:4px;font-size:11.5px;color:var(--muted);font-weight:600}
.sel{min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 10px;background:var(--surface);color:var(--ink);font:inherit;font-size:13px}
.tiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:16px 0 0}
@media(max-width:900px){.tiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tile{border:1px solid var(--line);border-radius:14px;padding:12px 14px;background:var(--surface-2)}
.tile small{display:block;color:var(--muted);font-size:12px}.tile b{display:block;font-size:19px;margin-top:3px}
.tile.red{background:color-mix(in srgb,var(--c-red) 10%,var(--surface));border-color:color-mix(in srgb,var(--c-red) 35%,transparent)}.tile.red b{color:var(--c-red)}
.mstrip{display:grid;grid-template-columns:repeat(auto-fill,minmax(112px,1fr));gap:8px}
.mc{border:1px solid var(--line);border-radius:12px;padding:9px 10px;background:var(--surface);font-size:12px;position:relative;cursor:pointer;text-align:left;color:var(--ink);font-family:inherit}
.mc b{display:block;font-size:13.5px}.mc .amt{font-weight:700;font-size:13px;margin-top:2px}
.mc .st{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.03em}
.mc.paid{background:color-mix(in srgb,var(--c-green) 9%,var(--surface));border-color:color-mix(in srgb,var(--c-green) 35%,transparent)}.mc.paid .st{color:var(--c-green)}
.mc.due{background:color-mix(in srgb,var(--c-red) 8%,var(--surface));border-color:color-mix(in srgb,var(--c-red) 35%,transparent)}.mc.due .st{color:var(--c-red)}
.mc.part .st{color:var(--c-amber)}.mc.next .st{color:var(--muted)}.mc.none{opacity:.5;cursor:default}
.mc.sel-on{outline:2px solid var(--school);outline-offset:1px}
.recv{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,220px);gap:6px 14px;align-items:center;padding:12px 14px;margin-bottom:12px;border-radius:14px;background:color-mix(in srgb,var(--c-green) 8%,var(--surface));border:1.5px solid color-mix(in srgb,var(--c-green) 35%,transparent)}
.recv label{display:grid;gap:2px;font-size:14px;min-width:0}.recv label small{font-size:12px;color:var(--muted);font-weight:500}
.recv-in{display:flex;align-items:center;gap:6px;border:1.5px solid var(--line);border-radius:12px;background:var(--surface);padding:0 12px;min-width:0}
.recv-in:focus-within{border-color:var(--c-green);box-shadow:0 0 0 3px color-mix(in srgb,var(--c-green) 18%,transparent)}
.recv-in span{font-weight:800;color:var(--muted);font-size:18px}
.recv-in input{border:0!important;outline:0;background:transparent;font:inherit;font-size:22px;font-weight:800;min-height:48px;width:100%;min-width:0;padding:0!important;box-shadow:none!important;color:var(--ink)}
.recv-msg{grid-column:1/-1;font-size:12.5px;color:var(--muted)}.recv-msg:empty{display:none}.recv-msg b{color:var(--ink)}.recv-msg.warn{color:#B85C00}
.till{grid-column:1/-1;display:grid;gap:6px;border-top:1px dashed color-mix(in srgb,var(--c-green) 35%,transparent);padding-top:10px;margin-top:2px}
.till>span{font-size:12.5px;font-weight:700;color:var(--muted)}
.till-m{display:flex;gap:6px;flex-wrap:wrap}
.till-m button{display:grid;gap:1px;text-align:center;border:1.5px solid var(--line);background:var(--surface);border-radius:11px;padding:6px 10px;font:inherit;font-size:12.5px;font-weight:800;color:var(--ink);cursor:pointer;min-width:66px}
.till-m button small{font-size:10.5px;font-weight:600;color:var(--muted)}
.till-m button:hover{border-color:var(--c-green)}
.till-m button.in{background:color-mix(in srgb,var(--c-green) 14%,var(--surface));border-color:color-mix(in srgb,var(--c-green) 45%,transparent)}
.till-m button.on{background:var(--c-green);border-color:var(--c-green);color:#fff}.till-m button.on small{color:rgba(255,255,255,.85)}
.till-m button:focus-visible{outline:2px solid var(--c-green);outline-offset:2px}
@media(max-width:560px){.recv{grid-template-columns:1fr}.till-m button{min-width:0;flex:1 1 calc(25% - 6px)}}
.paygrid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:20px;align-items:start}
@media(max-width:1100px){.paygrid{grid-template-columns:minmax(0,1fr)}}
.lines{width:100%;border-collapse:collapse;font-size:13px}
.lines th,.lines td{padding:8px 8px;border-bottom:1px solid var(--line);text-align:left}
.lines th{font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);background:var(--surface-2)}
.lines td.n,.lines th.n{text-align:right;white-space:nowrap}
.lines input{width:96px;min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 8px;text-align:right;background:var(--surface);color:var(--ink);font:inherit}
.lines input.bad{border-color:var(--c-red);background:color-mix(in srgb,var(--c-red) 8%,var(--surface))}
.lines tr.mrow td{background:var(--surface-2);font-weight:700;font-size:12px}
.side{border:1px solid var(--line);border-radius:16px;padding:16px;background:var(--surface-2);display:grid;gap:10px;position:sticky;top:80px}
.side .row{display:flex;justify-content:space-between;gap:10px;font-size:13.5px;align-items:center}
.side .row input{width:110px;min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 8px;text-align:right;background:var(--surface);color:var(--ink);font:inherit}
.side .net{font-size:22px;font-weight:800;border-top:1px dashed var(--line);padding-top:10px}
.side .field{margin:0}
.modes{display:flex;flex-wrap:wrap;gap:6px}
.modes label{border:1px solid var(--line);border-radius:99px;padding:6px 11px;font-size:12.5px;cursor:pointer;background:var(--surface);font-weight:600}
.modes input{position:absolute;opacity:0;pointer-events:none}
.modes label:has(input:checked){background:var(--ink);color:var(--surface);border-color:var(--ink)}
.rc{width:100%;border-collapse:collapse;font-size:13px}
.rc th,.rc td{padding:9px 10px;border-bottom:1px solid var(--line);text-align:left}
.rc th{font-size:11px;text-transform:uppercase;color:var(--muted);background:var(--surface-2)}
.rc tr.cx td{color:var(--muted)}.rc tr.cx .amt{text-decoration:line-through}
.cxb{font-size:10.5px;font-weight:700;padding:2px 7px;border-radius:99px;background:color-mix(in srgb,var(--c-red) 14%,transparent);color:var(--c-red)}
.ra{display:flex;gap:4px;justify-content:flex-end}
.hed{width:100%;border-collapse:collapse;font-size:13px}
.hed th,.hed td{padding:7px 6px;border-bottom:1px solid var(--line);text-align:left}
.hed th{font-size:11px;text-transform:uppercase;color:var(--muted)}
.hed input[type=number]{width:100px;min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 8px;text-align:right;background:var(--surface);color:var(--ink);font:inherit}
.hed input[type=text]{width:100%;min-width:140px;min-height:34px;border:1px solid var(--line);border-radius:8px;padding:0 8px;background:var(--surface);color:var(--ink);font:inherit}
.cust{font-size:10.5px;font-weight:700;padding:1px 6px;border-radius:99px;background:color-mix(in srgb,var(--c-amber) 22%,transparent)}
</style>

<section class="page-head">
  <div><h1><?= $tr ? 'Transport fee' : 'Student fees' ?></h1><p><?= esc($e['session_label']) ?> · <?= $tr ? 'transport months only. Other fees and transport together: Fee Management → Collect Fee.' : 'bill built from the fee setup, transport months included. Pay up to any month, part payments allowed.' ?></p></div>
  <div class="page-actions">
    <a class="btn btn-ghost" href="<?= esc($base . ($tr ? '/transport/collect' : '/fees/collect'), 'attr') ?>">← All students</a>
    <?php if ($tr): ?><a class="btn btn-ghost" href="<?= esc($base . '/fees/student/' . $e['id'], 'attr') ?>">All fees</a><a class="btn btn-ghost" href="<?= esc($base . '/transport/student/' . $e['id'], 'attr') ?>">Transport settings</a><?php elseif (! empty($transport)): ?><a class="btn btn-ghost" href="<?= esc($base . '/transport/collect/' . $e['id'], 'attr') ?>">Transport only</a><?php endif ?>
    <a class="btn btn-ghost" href="<?= esc($base . '/students/' . $e['student_id'], 'attr') ?>">Student profile</a>
  </div>
</section>

<section class="card blue">
  <div class="fs-head">
    <div class="big-av"><?= $e['photo_url'] ? '<img src="' . esc(base_url($e['photo_url']), 'attr') . '" alt="">' : esc(strtoupper($init)) ?></div>
    <div>
      <h2><?= esc($e['name']) ?> <span class="badge2"><?= $isNew ? 'New admission' : 'Old student' ?></span><?php if ($e['student_status'] !== 'Active'): ?> <span class="badge2"><?= esc($e['student_status']) ?></span><?php endif ?></h2>
      <div class="meta"><span>Class <b><?= esc($e['class_name'] . ' - ' . $e['section']) ?></b></span><span>Roll <?= esc($e['roll_no'] ?: '—') ?></span><span>Adm. no. <?= esc($e['admission_no']) ?></span>
        <span>Father <?= esc($e['father_name'] ?: '—') ?><?= $e['father_phone'] ? ' · <a class="linkbtn" href="tel:' . esc($e['father_phone'], 'attr') . '">' . esc($e['father_phone']) . '</a>' : '' ?></span></div>
    </div>
    <?php if ($tr): ?>
    <div class="opts" style="grid-template-columns:auto"><label>Transport<span class="badge2" style="font-size:12.5px;padding:6px 10px"><?= ! $transport ? 'Not set' : (($transport['status'] ? 'On' : 'Stopped') . ($transport['area_name'] ? ' · ' . esc($transport['area_name']) : '') . ($transport['conc_type'] !== 'none' ? ' · concession ' . ($transport['conc_type'] === 'percent' ? (float) $transport['conc_value'] . '%' : inr($transport['conc_value'])) : '')) ?></span></label></div>
    <?php else: ?>
    <div class="opts">
      <label>Concession<select class="sel" id="oOn"><option value="0">No</option><option value="1" <?= $e['concession_on'] ? 'selected' : '' ?>>Yes</option></select></label>
      <label>Concession type<select class="sel" id="oType" <?= $e['concession_on'] ? '' : 'disabled' ?>><option value="">— Choose —</option><?php foreach ($types as $t): ?><option value="<?= $t['id'] ?>" <?= (int) $t['id'] === (int) $e['concession_type_id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option><?php endforeach ?></select></label>
      <label>Hostel<select class="sel" id="oHostel"><option value="0">No</option><option value="1" <?= $e['hostel'] ? 'selected' : '' ?>>Yes</option></select></label>
    </div>
    <?php endif ?>
  </div>
  <div class="tiles">
    <div class="tile"><small>Year’s fee</small><b><?= inr($sum('total')) ?></b></div>
    <div class="tile"><small>Concession</small><b><?= inr($sum('concession')) ?></b></div>
    <div class="tile"><small>Paid + discount</small><b><?= inr($sum('paid') + $sum('discount')) ?></b></div>
    <div class="tile <?= $dueNow > 0 ? 'red' : '' ?>"><small>Due today</small><b><?= $dueNow > 0 ? inr($dueNow) : 'Clear' ?></b></div>
    <div class="tile"><small>Left for the year</small><b><?= inr(max(0, $sum('due'))) ?></b></div>
  </div>
</section>

<section class="card purple">
  <div class="card-head"><span class="hic"><?= ic('rupee') ?></span><h2>Month by month<small>Tap a month to pay up to it</small></h2>
    <?php if (! $tr): ?><div style="margin-left:auto;display:flex;gap:6px;flex-wrap:wrap">
      <button type="button" class="btn btn-ghost" data-open="headsModal" style="min-height:34px"><?= ic('edit', 'width:15px;height:15px') ?>Change this student’s fees</button>
      <form method="post" action="<?= esc($sUrl . '/regenerate', 'attr') ?>" style="display:contents" data-confirm="Unpaid months are rebuilt from the fee structure, fee months and concession. Paid months, and fees you changed for this student, are kept." data-confirm-title="Rebuild bill?" data-confirm-text="Rebuild"><?= csrf_field() ?><button class="btn btn-ghost" type="submit" style="min-height:34px">Rebuild bill</button></form>
    </div><?php endif ?>
  </div>
  <?php if (! $summary): ?>
    <?php if ($tr): ?><p class="muted">No transport fee is billed. Set the area and months in <a class="linkbtn" href="<?= esc($base . '/transport/student/' . $e['id'], 'attr') ?>">transport settings</a>.</p><?php else: ?>
    <p class="muted">No fee is billed to this student yet. Set the <a class="linkbtn" href="<?= esc($base . '/fees/structure', 'attr') ?>">fee structure</a> and <a class="linkbtn" href="<?= esc($base . '/fees/months', 'attr') ?>">fee months</a> for <?= esc($e['class_name']) ?>, then click Rebuild bill.</p><?php endif ?>
  <?php else: ?>
  <div class="mstrip" id="mstrip">
    <?php foreach ($months as $m): $s = $byM[$m['month_no']] ?? null;
      if (! $s) { echo '<div class="mc none"><b>' . $mn[$m['month_no']] . ' ' . substr((string) $m['year'], 2) . '</b><span class="st">No fee</span></div>'; continue; }
      $net = (float) $s['total'] - (float) $s['concession']; $left = (float) $s['due'];
      $cls = $left <= 0 ? 'paid' : ($m['due_date'] <= $today ? ((float) $s['paid'] + (float) $s['discount'] > 0 ? 'due part' : 'due') : ((float) $s['paid'] > 0 ? 'part next' : 'next'));
      $st  = $left <= 0 ? 'Paid' : ($m['due_date'] <= $today ? ($cls === 'due part' ? 'Part paid' : 'Due') : 'Upcoming'); ?>
      <button type="button" class="mc <?= $cls ?>" data-upto="<?= $m['month_no'] ?>" <?= $left <= 0 ? 'data-paid="1"' : '' ?>>
        <b><?= $mn[$m['month_no']] ?> <?= substr((string) $m['year'], 2) ?></b>
        <span class="amt"><?= inr($left > 0 ? $left : $net) ?></span>
        <span class="st"><?= $st ?></span>
        <span class="small muted" style="display:block">Due <?= date('d M', strtotime($m['due_date'])) ?></span>
      </button>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>

<?php if ($open): ?>
<section class="card green" id="paySec">
  <div class="card-head"><span class="hic"><?= ic('check') ?></span><h2>Take payment<small>Change any paying amount for a part payment. Discount is written off and not collected later.</small></h2></div>
  <form method="post" id="payForm" action="<?= esc($payUrl, 'attr') ?>">
    <?= csrf_field() ?>
    <div class="paygrid">
      <div>
        <div class="recv">
          <label for="recv"><b>Amount received</b><small>Type what the parent is paying; it fills the oldest dues first</small></label>
          <div class="recv-in"><span>₹</span><input type="number" id="recv" min="0" step="1" inputmode="decimal" placeholder="e.g. 3000" autocomplete="off"></div>
          <div class="recv-msg" id="recvMsg" aria-live="polite"></div>
          <div class="till"><span>Or pay till month:</span><div class="till-m" id="tillM" role="group" aria-label="Pay till month"><?php foreach ($months as $m): if (! isset($byM[$m['month_no']]) || (float) $byM[$m['month_no']]['due'] <= 0) { continue; } ?><button type="button" data-till="<?= $m['month_no'] ?>"><?= $mn[$m['month_no']] ?> <?= substr((string) $m['year'], 2) ?><small><?= inr($byM[$m['month_no']]['due']) ?></small></button><?php endforeach ?></div></div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:10px">
          <label class="small muted" for="upto">Pay till</label>
          <select id="upto" class="sel"><?php foreach ($months as $m): if (! isset($byM[$m['month_no']]) || (float) $byM[$m['month_no']]['due'] <= 0) { continue; } ?><option value="<?= $m['month_no'] ?>" <?= (int) $m['month_no'] === $upto ? 'selected' : '' ?>><?= $mn[$m['month_no']] ?> <?= $m['year'] ?></option><?php endforeach ?></select>
          <button type="button" class="btn btn-ghost" id="fullBtn" style="min-height:34px;font-size:12.5px">Fill full amounts</button>
        </div>
        <div style="overflow-x:auto">
          <table class="lines"><thead><tr><th>Fee head</th><th class="n">Fee</th><th class="n">Concession</th><th class="n">Due</th><th class="n">Paying</th><th class="n">Discount</th></tr></thead><tbody id="lineBody"></tbody></table>
        </div>
      </div>
      <aside class="side" aria-label="Payment summary">
        <div class="row"><span>Fee heads</span><b id="tHeads">₹0</b></div>
        <div class="row"><span>Discount</span><b id="tDisc">₹0</b></div>
        <div class="row"><label for="fine">Late fine <small class="muted" id="fineHint"></small></label><input type="number" id="fine" name="fine" min="0" step="0.01" value="0"></div>
        <div class="row"><label for="adj">Adjustment (less)</label><input type="number" id="adj" name="adjustment" min="0" step="0.01" value="0"></div>
        <div class="row net"><span>To collect</span><span id="tNet">₹0</span></div>
        <div class="modes" role="radiogroup" aria-label="Payment mode"><?php foreach ($modes as $i => $md): ?><label><input type="radio" name="mode" value="<?= $md ?>" <?= $i === 0 ? 'checked' : '' ?>><?= $md ?></label><?php endforeach ?></div>
        <div class="field" id="refBox" style="display:none"><label for="ref" id="refLbl">Reference no.</label><input id="ref" name="reference" maxlength="60"></div>
        <div class="field"><label for="paidOn">Payment date</label><input type="date" id="paidOn" name="paid_on" value="<?= $today ?>" max="<?= $today ?>" required></div>
        <div class="field"><label for="note">Note <small class="muted">(optional, printed on the receipt)</small></label><input id="note" name="note" maxlength="255"></div>
        <button class="btn btn-brand" type="submit" id="payBtn" style="justify-content:center;min-height:46px;font-size:15px"><?= ic('check') ?>Collect &amp; print receipt</button>
      </aside>
    </div>
  </form>
</section>
<?php endif ?>

<section class="card">
  <div class="card-head"><span class="hic"><?= ic('form') ?></span><h2>Receipts<small><?= count($receipts) ?> this session</small></h2></div>
  <?php if (! $receipts): ?><p class="muted">No payment yet.</p><?php else: ?>
  <div style="overflow-x:auto"><table class="rc"><thead><tr><th>Receipt no.</th><th>Date</th><th>Mode</th><th>Amount</th><th>By</th><th></th></tr></thead><tbody>
  <?php foreach ($receipts as $r): $cx = $r['status'] === 'Cancelled'; ?>
    <tr class="<?= $cx ? 'cx' : '' ?>"><td><b><?= esc($r['receipt_no']) ?></b><?= $cx ? ' <span class="cxb" title="' . esc($r['cancel_reason'] ?? '', 'attr') . '">Cancelled</span>' : '' ?></td><td class="nowrap"><?= date('d-m-Y', strtotime($r['paid_on'])) ?></td>
      <td><?= esc($r['mode']) ?><?= $r['reference'] ? '<div class="small muted">' . esc($r['reference']) . '</div>' : '' ?></td><td class="amt"><b><?= inr($r['amount']) ?></b></td><td class="small muted"><?= esc($r['by_name'] ?: '—') ?></td>
      <td><div class="ra"><a class="act" href="<?= esc($base . '/fees/receipt/' . $r['id'], 'attr') ?>" title="View / print" aria-label="Print receipt <?= esc($r['receipt_no'], 'attr') ?>"><?= ic('form', 'width:15px;height:15px') ?></a>
        <?php if (! $cx && $r['mode'] !== \App\Libraries\Fees::CARRY_MODE): ?><button type="button" class="act" data-cancel="<?= $r['id'] ?>" data-no="<?= esc($r['receipt_no'], 'attr') ?>" title="Cancel receipt" aria-label="Cancel receipt <?= esc($r['receipt_no'], 'attr') ?>" style="color:var(--c-red)">✕</button><?php endif ?></div></td></tr>
  <?php endforeach ?>
  </tbody></table></div>
  <?php endif ?>
</section>

<?php if (! $tr): ?><div class="modal" id="headsModal" role="dialog" aria-modal="true" aria-labelledby="hdT">
  <form class="sheet" method="post" action="<?= esc($sUrl . '/heads', 'attr') ?>" style="max-width:760px">
    <?= csrf_field() ?>
    <div class="sheet-head"><h2 id="hdT">Change <?= esc($e['name']) ?>’s fees</h2><button type="button" class="act" data-close aria-label="Close">✕</button></div>
    <p class="small muted" style="margin:0">Amount and concession are per billing month. A changed head is kept for this student even when the fee structure is applied again; tick “Back to class fee” to undo. Months already paid are not changed.</p>
    <div style="overflow-x:auto;max-height:55vh"><table class="hed"><thead><tr><th>Fee head</th><th>Amount</th><th>Concession</th><th>Remarks</th><th>Back to class fee</th></tr></thead><tbody>
      <?php foreach ($heads as $h): ?>
        <tr><td><b><?= esc($h['name']) ?></b><?= $h['is_custom'] ? ' <span class="cust">Changed</span>' : '' ?></td>
          <td><input type="number" min="0" step="0.01" name="amount[<?= $h['fee_head_id'] ?>]" value="<?= (float) $h['amount'] ?>" aria-label="<?= esc($h['name'], 'attr') ?> amount"></td>
          <td><input type="number" min="0" step="0.01" name="concession[<?= $h['fee_head_id'] ?>]" value="<?= (float) $h['concession'] ?>" aria-label="<?= esc($h['name'], 'attr') ?> concession"></td>
          <td><input type="text" maxlength="150" name="remarks[<?= $h['fee_head_id'] ?>]" value="<?= esc($h['remarks'] ?? '', 'attr') ?>" placeholder="Why it changed" aria-label="<?= esc($h['name'], 'attr') ?> remarks"></td>
          <td style="text-align:center"><?php if ($h['is_custom']): ?><input type="checkbox" name="reset[<?= $h['fee_head_id'] ?>]" value="1" aria-label="Back to class fee for <?= esc($h['name'], 'attr') ?>" style="width:18px;height:18px"><?php else: ?><span class="muted">—</span><?php endif ?></td></tr>
      <?php endforeach ?>
    </tbody></table></div>
    <div class="sheet-foot"><button type="button" class="btn btn-ghost" data-close>Cancel</button><button class="btn btn-brand" type="submit">Save fees</button></div>
  </form>
</div>
<?php endif ?>
<form method="post" id="cancelForm" hidden><?= csrf_field() ?><input type="hidden" name="reason"></form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  var U = EwtUI, esc = U.escape, $ = function (s) { return document.querySelector(s); };
  var MN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var lines = <?= json_encode(array_map(static fn ($l) => ['id' => (int) $l['id'], 'm' => (int) $l['month_no'], 'head' => $l['head'], 'amount' => (float) $l['amount'], 'conc' => (float) $l['concession'], 'paid' => (float) $l['paid'] + (float) $l['discount'], 'due' => round((float) $l['due'], 2)], $open)) ?>;
  var months = <?= json_encode(array_map(static fn ($m) => ['m' => (int) $m['month_no'], 'y' => (int) $m['year'], 'pos' => (int) $m['position'], 'due' => $m['due_date'], 'fine' => $tr ? 0.0 : (float) $m['fine_amount'], 'type' => $m['fine_type']], $months)) ?>;
  var pos = {}; months.forEach(function (m) { pos[m.m] = m; });
  var money = function (v) { return '₹' + (Math.round(v * 100) / 100).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); };
  var csrfName = <?= json_encode(csrf_token()) ?>, csrf = <?= json_encode(csrf_hash()) ?>, sUrl = <?= json_encode($sUrl) ?>;

  // ---- options: concession / hostel (saved straight away, page reloads to show the new bill)
  var opt = function (data) {
    var fd = new FormData(); fd.append(csrfName, csrf); for (var k in data) fd.append(k, data[k]);
    fetch(sUrl + '/options', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); })
      .then(function (j) { if (j.error) { U.notify.error(j.error); return; } U.notify.success(j.message); setTimeout(function () { location.reload(); }, 700); })
      .catch(function () { U.notify.error('Not saved. Try again.'); });
  };
  if ($('#oOn')) {
  $('#oOn').onchange = function () { var on = this.value === '1'; $('#oType').disabled = !on; if (on && !$('#oType').value) { $('#oType').focus(); U.notify.info('Choose the concession type.'); return; } opt({ concession_on: on ? 1 : 0 }); };
  $('#oType').onchange = function () { opt({ concession_on: 1, concession_type_id: this.value }); };
  $('#oHostel').onchange = function () { opt({ hostel: this.value }); };
  }

  // ---- cancel receipt
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cancel]'); if (!b) return;
    U.prompt({ title: 'Cancel receipt ' + b.dataset.no + '?', text: 'The amount goes back to due on this student’s bill. Write the reason (needed).', confirmText: 'Cancel receipt', validate: function (v) { return v.trim().length >= 3 ? '' : 'Write the reason'; } })
      .then(function (v) { if (!v) return; var f = $('#cancelForm'); f.action = <?= json_encode($base . '/fees/receipt/') ?> + b.dataset.cancel + '/cancel'; f.elements.reason.value = v.trim(); HTMLFormElement.prototype.submit.call(f); });
  });

  var f = $('#payForm'); if (!f) { document.querySelectorAll('.mc[data-upto]').forEach(function (c) { c.disabled = true; }); return; }
  var body = $('#lineBody'), fineTouched = false;

  var drawOnly = function () {
    var upto = pos[+$('#upto').value] ? pos[+$('#upto').value].pos : 99, html = '', last = 0;
    lines.filter(function (l) { return pos[l.m] && pos[l.m].pos <= upto; }).forEach(function (l) {
      if (l.m !== last) { last = l.m; html += '<tr class="mrow"><td colspan="6">' + MN[l.m] + ' ' + pos[l.m].y + '</td></tr>'; }
      html += '<tr><td>' + esc(l.head) + (l.paid > 0 ? '<div class="small muted">' + money(l.paid) + ' paid before</div>' : '') + '</td><td class="n">' + money(l.amount) + '</td><td class="n">' + (l.conc ? money(l.conc) : '—') + '</td><td class="n"><b>' + money(l.due) + '</b></td>' +
        '<td class="n"><input type="number" min="0" step="0.01" name="pay[' + l.id + ']" value="' + l.due + '" data-due="' + l.due + '" data-m="' + l.m + '" aria-label="Paying for ' + esc(l.head) + ' ' + MN[l.m] + '"></td>' +
        '<td class="n"><input type="number" min="0" step="0.01" name="disc[' + l.id + ']" value="0" data-disc="' + l.id + '" aria-label="Discount on ' + esc(l.head) + ' ' + MN[l.m] + '"></td></tr>';
    });
    body.innerHTML = html || '<tr><td colspan="6" class="muted">Nothing due up to this month.</td></tr>';
    document.querySelectorAll('.mc[data-upto]').forEach(function (c) { var p = pos[+c.dataset.upto]; c.classList.toggle('sel-on', !!p && p.pos <= upto && !c.dataset.paid); });
    fineTouched = false; calc();
  };
  // choosing a month pays everything due up to it in full; the amount box follows
  var draw = function () { drawOnly(); if (recv) { syncRecv(); var o = $('#upto').selectedOptions[0]; if (o && lines.length) { recvMsg.className = 'recv-msg'; var fn = parseFloat($('#fine').value) || 0; recvMsg.innerHTML = 'Paying everything due <b>till ' + esc(o.textContent) + '</b>' + (fn ? ' · includes <b>' + money(fn) + '</b> late fine' : '') + '.'; } } tillMark(); };
  var tillMark = function () { var cur = pos[+$('#upto').value]; document.querySelectorAll('#tillM [data-till]').forEach(function (b) { var p = pos[+b.dataset.till]; b.classList.toggle('on', !!cur && p.pos === cur.pos); b.classList.toggle('in', !!cur && p.pos < cur.pos); b.setAttribute('aria-pressed', !!cur && p.pos === cur.pos); }); };
  document.querySelectorAll('#tillM [data-till]').forEach(function (b) { b.onclick = function () { $('#upto').value = b.dataset.till; draw(); }; });
  var suggestFine = function () {
    var d = $('#paidOn').value, ms = {}, fine = 0;
    body.querySelectorAll('input[data-m]').forEach(function (i) { if ((parseFloat(i.value) || 0) > 0) ms[i.dataset.m] = 1; });
    Object.keys(ms).forEach(function (m) { var x = pos[m]; if (!x || !x.fine || d <= x.due) return; var days = Math.floor((new Date(d) - new Date(x.due)) / 864e5); fine += x.type === 'daily' ? days * x.fine : x.fine; });
    return Math.round(fine * 100) / 100;
  };
  var calc = function () {
    var heads = 0, disc = 0, bad = false;
    body.querySelectorAll('tr').forEach(function (tr) {
      var p = tr.querySelector('input[data-due]'), dsc = tr.querySelector('input[data-disc]'); if (!p) return;
      var pv = parseFloat(p.value) || 0, dv = parseFloat(dsc.value) || 0, due = +p.dataset.due, over = pv < 0 || dv < 0 || pv + dv > due + 0.001;
      p.classList.toggle('bad', over); dsc.classList.toggle('bad', over); bad = bad || over; heads += pv; disc += dv;
    });
    if (!fineTouched) { var sf = suggestFine(); $('#fine').value = sf; $('#fineHint').textContent = sf ? '(suggested)' : ''; }
    var net = heads + (parseFloat($('#fine').value) || 0) - (parseFloat($('#adj').value) || 0);
    $('#tHeads').textContent = money(heads); $('#tDisc').textContent = money(disc); $('#tNet').textContent = money(Math.max(0, net));
    $('#payBtn').disabled = bad || heads + disc <= 0 || net < 0;
    return { heads: heads, disc: disc, net: net, bad: bad };
  };
  /* ---- amount received: fill oldest dues first ---- */
  var recv = $('#recv'), recvMsg = $('#recvMsg');
  var fill = function (amt) {
    var inputs = [].slice.call(body.querySelectorAll('input[data-due]')), left = amt;
    inputs.forEach(function (i) { var due = +i.dataset.due, take = Math.min(due, Math.max(0, left)); take = Math.round(take * 100) / 100; i.value = take; left = Math.round((left - take) * 100) / 100; });
    body.querySelectorAll('input[data-disc]').forEach(function (i) { i.value = 0; });
    return left;
  };
  var allocate = function () {
    var amt = Math.round((parseFloat(recv.value) || 0) * 100) / 100; recvMsg.className = 'recv-msg';
    if (!(amt > 0)) { recvMsg.textContent = ''; return; }
    // move "Pay up to" forward when the amount covers later months
    var all = lines.slice().sort(function (a, b) { return pos[a.m].pos - pos[b.m].pos; }), cum = 0, need = null;
    for (var k = 0; k < all.length; k++) { cum += all[k].due; if (cum >= amt - 0.001) { need = all[k].m; break; } }
    var target = need !== null ? need : (all.length ? all[all.length - 1].m : null), cur = pos[+$('#upto').value];
    if (target !== null && (!cur || pos[target].pos > cur.pos || need !== null) && $('#upto').querySelector('option[value="' + target + '"]')) { if (+$('#upto').value !== target) { $('#upto').value = target; drawOnly(); } tillMark(); }
    // fees get the amount less the late fine (plus any adjustment); the fine follows the months paid, so settle it in a few rounds
    var adj = parseFloat($('#adj').value) || 0, fine = fineTouched ? (parseFloat($('#fine').value) || 0) : 0, left = 0;
    for (var r = 0; r < 4; r++) { left = fill(Math.max(0, amt - fine + adj)); if (fineTouched) break; var nf = suggestFine(); if (Math.abs(nf - fine) < 0.01) break; fine = nf; }
    if (!fineTouched) { $('#fine').value = fine; $('#fineHint').textContent = fine ? '(suggested)' : ''; }
    var t = calc(true);
    var paidFull = 0, part = null;
    body.querySelectorAll('input[data-due]').forEach(function (i) { var v = parseFloat(i.value) || 0, d = +i.dataset.due; if (v >= d - 0.001 && v > 0) paidFull++; else if (v > 0) part = i; });
    var bits = [];
    if (paidFull) bits.push(paidFull + ' fee line' + (paidFull === 1 ? '' : 's') + ' paid in full');
    if (part) bits.push(part.getAttribute('aria-label').replace('Paying for ', '') + ' part paid ' + money(parseFloat(part.value)) + ' of ' + money(+part.dataset.due));
    if (fine) bits.push('includes ' + money(fine) + ' late fine');
    var text = bits.join(' · ');
    if (left > 0.001) { recvMsg.classList.add('warn'); text += (text ? '. ' : '') + money(left) + ' is more than everything due, so only ' + money(t.net) + ' will be collected.'; }
    else if (amt < fine) { recvMsg.classList.add('warn'); text = 'The amount is less than the late fine (' + money(fine) + '). Lower the fine or take more.'; }
    recvMsg.innerHTML = esc(text).replace(/(₹[\d,\.]+)/g, '<b>$1</b>');
  };
  recv.addEventListener('input', allocate);
  body.addEventListener('input', function () { calc(); syncRecv(); });
  $('#fine').addEventListener('input', function () { fineTouched = true; $('#fineHint').textContent = ''; if (recv.value) allocate(); else calc(); });
  $('#adj').addEventListener('input', function () { if (recv.value) allocate(); else calc(); });
  // when amounts are typed line by line, show their total in "Amount received"
  var syncRecv = function () { var t = calc(true); recv.value = t.net > 0 ? Math.round(t.net * 100) / 100 : ''; recvMsg.textContent = ''; };
  $('#paidOn').addEventListener('change', function () { fineTouched = false; if (recv.value) allocate(); else calc(); });
  $('#upto').addEventListener('change', draw);
  $('#fullBtn').onclick = function () { body.querySelectorAll('input[data-due]').forEach(function (i) { i.value = i.dataset.due; }); body.querySelectorAll('input[data-disc]').forEach(function (i) { i.value = 0; }); calc(); syncRecv(); };
  document.querySelectorAll('.mc[data-upto]').forEach(function (c) { c.onclick = function () { if (c.dataset.paid) return; var o = $('#upto').querySelector('option[value="' + c.dataset.upto + '"]'); if (!o) return; $('#upto').value = c.dataset.upto; draw(); $('#paySec').scrollIntoView({ behavior: 'smooth', block: 'start' }); }; });
  var refLbl = { Cheque: 'Cheque no.', 'Bank Transfer': 'Transaction / UTR no.', UPI: 'UPI transaction ID', DD: 'DD no.', Card: 'Card transaction no. (optional)' };
  f.addEventListener('change', function (e) { if (e.target.name !== 'mode') return; var m = e.target.value; $('#refBox').style.display = m === 'Cash' ? 'none' : ''; $('#refLbl').textContent = refLbl[m] || 'Reference no.'; $('#ref').required = ['Cheque', 'Bank Transfer', 'UPI', 'DD'].indexOf(m) > -1; });
  f.addEventListener('submit', function (e) {
    if (f.dataset.ok) return; e.preventDefault();
    var t = calc(); if (t.bad) { U.notify.error('A paying amount plus discount is more than what is due. Check the red boxes.'); return; }
    // send only lines with something in them
    var mode = f.querySelector('input[name=mode]:checked').value;
    U.confirm({ title: 'Collect ' + money(t.net) + '?', text: 'From ' + <?= json_encode($e['name']) ?> + ' by ' + mode + (t.disc ? ', with ' + money(t.disc) + ' discount' : '') + '. A receipt is made and opened for printing.', confirmText: 'Collect ' + money(t.net) })
      .then(function (ok) {
        if (!ok) return;
        body.querySelectorAll('tr').forEach(function (tr) { var p = tr.querySelector('input[data-due]'), d = tr.querySelector('input[data-disc]'); if (p && !(parseFloat(p.value) > 0) && !(parseFloat(d.value) > 0)) { p.disabled = true; d.disabled = true; } });
        f.dataset.ok = 1; $('#payBtn').disabled = true; HTMLFormElement.prototype.submit.call(f);
      });
  });
  draw();
})();
</script>
<?= $this->endSection() ?>
