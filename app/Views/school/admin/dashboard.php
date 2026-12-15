<?= $this->extend('school/admin/layout') ?>
<?= $this->section('content') ?>
<?php
$hour     = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$first    = explode(' ', trim(str_replace(',', '', $me['name'])))[0];
$u        = static fn (string $p) => $base . '/' . $p;
$quick    = [
    ['Students', 'cap', 'students'], ['Mark attendance', 'check', 'attendance/mark?type=class'], ['Attendance report', 'chart', 'attendance/report/daily'],
    ['Collect fee', 'rupee', 'fees/collect'], ['Fee due list', 'ledger', 'fees/due'], ['Notice', 'mega', 'comm/list/notice'],
    ['Timetable', 'clock', 'tt/view/school'], ['Activity log', 'report', 'activity'],
];
$birthdays = (int) ($k['birthdays'] ?? 0);
?>
<style>
.dh{--dh-board:#24453B;--dh-chalk:#F4F7F2;--dh-dim:rgba(244,247,242,.74);--dh-ledge:#A8784A;--dh-pencil:#F2B630;--dh-p:var(--c-green,#3C9A5F);--dh-a:var(--c-red,#D64545);--dh-o:var(--c-amber,#E0A100);--dh-fee:var(--c-blue,#2F6FB2);display:grid;grid-template-columns:minmax(0,1fr);gap:0}
.dh *{box-sizing:border-box}.dh .num{font-variant-numeric:tabular-nums}.dh [hidden]{display:none!important}
.dh a:focus-visible,.dh button:focus-visible,.dh input:focus-visible,.dh th[data-sort]:focus-visible{outline:3px solid var(--dh-pencil);outline-offset:2px}
/* board */
.dh-board{background:var(--dh-board);background-image:radial-gradient(ellipse at 20% 0%,rgba(255,255,255,.06),transparent 60%),radial-gradient(ellipse at 90% 100%,rgba(0,0,0,.18),transparent 55%);color:var(--dh-chalk);border-radius:18px 18px 8px 8px;border-bottom:8px solid var(--dh-ledge);padding:26px 28px 24px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:26px 40px;margin-bottom:14px}
.dh-greet{font-size:15px;color:var(--dh-dim)}.dh-date{font-size:32px;line-height:1.15;font-weight:700;letter-spacing:-.5px;margin:4px 0 16px;color:#fff}
.dh-facts{display:flex;flex-wrap:wrap;gap:10px 26px;margin-bottom:8px}.dh-fact{display:flex;align-items:baseline;gap:8px}.dh-fact b{font-size:26px;font-weight:700;color:#fff}.dh-fact span{font-size:14px;color:var(--dh-dim)}
.dh-subline{font-size:13px;color:var(--dh-dim);min-height:18px;margin-bottom:16px}
.dh-links{display:flex;flex-wrap:wrap;gap:8px}.dh-link{display:inline-flex;align-items:center;gap:8px;padding:7px 13px;border-radius:999px;border:1px solid rgba(244,247,242,.35);font-size:13px;color:var(--dh-chalk)!important;text-decoration:none;transition:background-color .15s,border-color .15s}
.dh-link:hover{background:rgba(244,247,242,.1);border-color:var(--dh-pencil)}.dh-link .ico{width:15px;height:15px;color:var(--dh-pencil)}
.dh-reg-h{font-size:15px;font-weight:500;color:var(--dh-dim);margin:0 0 8px}
.dh-pct{font-size:52px;line-height:1;font-weight:800;color:#fff;letter-spacing:-1px;min-height:52px}.dh-pct small{font-size:16px;font-weight:400;color:var(--dh-dim);letter-spacing:0;margin-left:6px}.dh-pct.txt{font-size:28px;padding-top:12px}
.dh-bar{display:flex;height:18px;margin:16px 0 14px;border-radius:999px;overflow:hidden;background:rgba(244,247,242,.16)}.dh-bar>span{display:block;height:100%;width:0;transition:width 1s cubic-bezier(.2,.7,.2,1)}
.dh-bar .p{background:#6CC28A}.dh-bar .a{background:#F07167}.dh-bar .o{background:#F2C14E}
.dh-keys{display:flex;flex-wrap:wrap;gap:8px 20px;font-size:14px;color:var(--dh-dim)}.dh-keys i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:7px}.dh-keys b{color:#fff;font-weight:700;margin-right:4px}
.dh-note{margin-top:12px;font-size:13px;color:var(--dh-pencil);min-height:18px}
/* steppers */
.dh-step{display:inline-flex;align-items:center;gap:4px}.dh-step button{min-width:34px;height:34px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink);cursor:pointer;font:inherit;font-size:13px;display:inline-flex;align-items:center;justify-content:center}
.dh-step input{height:34px;border:1px solid var(--line);border-radius:10px;padding:0 8px;font:inherit;font-size:13px;color:var(--ink);background:var(--surface);min-width:0}
/* nav */
.dh-nav{position:sticky;top:76px;z-index:20;display:flex;gap:6px;padding:8px 0;margin-bottom:8px;background:color-mix(in srgb,var(--bg) 88%,transparent);backdrop-filter:blur(6px)}
.dh-nav a{padding:7px 15px;border-radius:999px;font-size:13.5px;color:var(--muted);text-decoration:none;font-weight:600;white-space:nowrap}.dh-nav a:hover,.dh-nav a.on{background:var(--ink);color:var(--surface)}
/* sections */
.dh-sec{margin-bottom:26px;scroll-margin-top:140px}.dh-sh{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:4px 0 12px}.dh-sh h2{font-size:21px;font-weight:700;letter-spacing:-.2px;margin:0}
.dh-sub{font-size:13px;color:var(--muted)}
.dh-row{display:grid;gap:16px;margin-bottom:16px;align-items:start}.dh-row.r75{grid-template-columns:minmax(0,7fr) minmax(0,5fr)}.dh-row.r84{grid-template-columns:minmax(0,2fr) minmax(0,1fr)}
.dh-panel{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:18px 20px;min-width:0}
.dh-ph{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}.dh-ph h4{font-size:16px;font-weight:700;margin:0}
.dh-chart{position:relative;height:280px}.dh-chart svg{display:block;width:100%;height:100%;overflow:visible}
.dh-chart text{font-size:11px;fill:var(--muted);font-family:inherit}.dh-chart .gl{stroke:var(--line)}.dh-chart rect:hover,.dh-chart circle:hover{opacity:.8}
.dh-legend{display:flex;flex-wrap:wrap;justify-content:center;gap:6px 16px;font-size:12.5px;color:var(--muted);margin-top:8px}.dh-legend i{display:inline-block;width:11px;height:11px;border-radius:3px;margin-right:6px;vertical-align:-1px}
.dh-empty{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:8px;color:var(--muted);font-size:14px;min-height:140px}.dh-empty .ico{width:26px;height:26px;opacity:.45}
.dh-chart .dh-empty{position:absolute;inset:0;background:var(--surface)}
.dh-load{color:var(--muted);font-size:13px}
.dh-refresh{margin-left:10px;border:1px solid var(--line);background:var(--surface);border-radius:10px;padding:4px 11px;font:inherit;font-size:12.5px;color:var(--ink);cursor:pointer;display:inline-flex;align-items:center;gap:6px}.dh-refresh .ico{width:14px;height:14px}
.dh-refresh[disabled]{opacity:.5;cursor:default}.dh-refresh.busy .ico{animation:dhspin 1s linear infinite}@keyframes dhspin{to{transform:rotate(360deg)}}
/* fee summary */
.dh-sum{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border:1px solid var(--line);border-radius:16px;background:var(--surface);margin-bottom:16px;overflow:hidden}
.dh-stat{padding:16px 18px;border-right:1px solid var(--line);min-width:0}.dh-stat:last-child{border-right:0}
.dh-stat .lbl{font-size:13px;color:var(--muted);display:flex;align-items:center;gap:7px}.dh-stat .lbl i{width:8px;height:8px;border-radius:50%;display:inline-block;flex:0 0 auto}
.dh-stat .amt{font-size:23px;font-weight:700;margin-top:6px;word-break:break-word}.dh-stat .hint{font-size:12.5px;color:var(--muted);margin-top:4px}
.dh-stat.due .amt{color:var(--dh-a)}.dh-stat.in .amt{color:var(--dh-p)}
.dh-rate{grid-column:1/-1;padding:14px 18px 16px;border-top:1px solid var(--line);background:var(--surface-2);display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px;align-items:center;font-size:13.5px}
.dh-rate .track{height:10px;border-radius:999px;background:color-mix(in srgb,var(--line) 70%,transparent);overflow:hidden}.dh-rate .track span{display:block;height:100%;width:0;background:var(--dh-p);transition:width 1s cubic-bezier(.2,.7,.2,1)}
.dh-rcpt{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));grid-column:1/-1;border-top:1px solid var(--line)}
.dh-seg{display:inline-flex;border:1px solid var(--line);border-radius:10px;overflow:hidden}.dh-seg button{border:0;background:var(--surface);padding:6px 12px;font:inherit;font-size:13px;color:var(--muted);cursor:pointer}
.dh-seg button+button{border-left:1px solid var(--line)}.dh-seg button.on{background:var(--ink);color:var(--surface)}
.dh-heads{list-style:none;margin:0;padding:0}.dh-heads li{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px 12px;padding:8px 0;border-bottom:1px solid var(--line);font-size:14px}.dh-heads li:last-child{border-bottom:0}
.dh-heads .bar{grid-column:1/-1;height:6px;border-radius:999px;background:var(--surface-2);overflow:hidden}.dh-heads .bar span{display:block;height:100%;background:var(--dh-fee);border-radius:999px}
.dh-heads .amt{font-weight:700}.dh-heads .pc{color:var(--muted);font-weight:400;margin-left:6px;font-size:12.5px}
.dh-htot{display:flex;justify-content:space-between;padding-top:10px;margin-top:4px;border-top:2px solid var(--line);font-weight:700;font-size:14px}
/* tables */
.dh-tw{overflow:auto;max-height:520px;border:1px solid var(--line);border-radius:12px}
.dh-t{width:100%;border-collapse:collapse;font-size:13.5px;min-width:0!important}
.dh-t th{position:sticky;top:0;background:var(--surface-2);text-align:left;font-weight:600;color:var(--muted);padding:9px 10px;border-bottom:1px solid var(--line);white-space:nowrap;z-index:1;font-size:12px}
.dh-t th[data-sort]{cursor:pointer;user-select:none}.dh-t th[data-sort]::after{content:'\2195';margin-left:6px;opacity:.35}.dh-t th.asc::after{content:'\2191';opacity:1}.dh-t th.desc::after{content:'\2193';opacity:1}
.dh-t td{padding:9px 10px;border-bottom:1px solid var(--line);vertical-align:middle}.dh-t tbody tr:last-child td{border-bottom:0}.dh-t .r{text-align:right}
.dh-t tr.cl td{background:var(--surface-2);font-weight:700}.dh-t tr.sc td:first-child{padding-left:28px;color:var(--muted)}
.dh-t tfoot td{position:sticky;bottom:0;background:var(--surface-2);font-weight:700;border-top:2px solid var(--line)}
.dh-pb{display:flex;align-items:center;gap:8px;min-width:96px}.dh-pb .t{flex:1;height:8px;border-radius:999px;background:var(--surface-2);overflow:hidden}.dh-pb .t span{display:block;height:100%;border-radius:999px}.dh-pb b{font-weight:700;width:46px;text-align:right;font-size:13px}
.dh-pill{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:600}.dh-pill.warn{background:color-mix(in srgb,var(--dh-o) 18%,transparent);color:color-mix(in srgb,var(--dh-o) 70%,var(--ink))}
.dh-pill.bad{background:color-mix(in srgb,var(--dh-a) 13%,transparent);color:var(--dh-a)}.dh-pill.ok{background:color-mix(in srgb,var(--dh-p) 14%,transparent);color:var(--dh-p)}.dh-pill.mut{background:var(--surface-2);color:var(--muted)}
.dh-chips{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px}.dh-chip{flex:1 1 140px;background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:12px 14px}
.dh-chip .lbl{font-size:13px;color:var(--muted)}.dh-chip .val{font-size:22px;font-weight:700;margin-top:4px}
.dh-tog{display:inline-flex;align-items:center;gap:6px;font-size:13px;color:var(--muted);cursor:pointer}
/* lists */
.dh-list{list-style:none;margin:0;padding:0}.dh-list li{display:grid;grid-template-columns:34px minmax(0,1fr) auto;gap:10px;align-items:center;padding:9px 0;border-bottom:1px solid var(--line)}.dh-list li:last-child{border-bottom:0}
.dh-av{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:color-mix(in srgb,var(--dh-pencil) 22%,transparent);color:color-mix(in srgb,#7A5600 80%,var(--ink));font-weight:700;font-size:12.5px}
.dh-list .nm{font-weight:600;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.dh-list .meta{font-size:12.5px;color:var(--muted)}
.dh-list .rt{font-weight:700;font-size:14px;white-space:nowrap;text-align:right}.dh-list .rt.due{color:var(--dh-a)}.dh-list a{color:inherit;text-decoration:none}.dh-list a:hover .nm{text-decoration:underline}
#dhDef{max-height:330px;overflow-y:auto;margin-right:-8px;padding-right:8px}
.dh-types{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:10px;margin-bottom:14px}
.dh-more{display:inline-flex;align-items:center;gap:6px;font-size:13.5px;font-weight:600;color:var(--dh-fee)!important;text-decoration:none}
/* calendar */
.dh-calm{padding:0 14px!important;font-weight:700!important;min-width:150px}
.dh-cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border:1px solid var(--line);border-radius:12px;overflow:hidden}
.dh-cal .wd{background:var(--surface-2);font-size:12.5px;color:var(--muted);text-align:center;padding:7px 0;border-bottom:1px solid var(--line)}.dh-cal .wd.sun{color:var(--dh-a)}
.dh-day{position:relative;display:flex;flex-direction:column;align-items:stretch;justify-content:flex-start;min-height:92px;padding:4px 5px 6px;margin:0;border:0;border-radius:0;-webkit-appearance:none;appearance:none;border-right:1px solid var(--line);border-bottom:1px solid var(--line);background:var(--surface);text-align:left;font:inherit;color:inherit;cursor:pointer;min-width:0}
.dh-day:focus-visible{outline:3px solid var(--dh-pencil);outline-offset:-3px}.dh-cal>.dh-day:nth-last-child(-n+7){border-bottom:0}.dh-cal>.dh-day:nth-child(7n){border-right:0}
.dh-day:hover{background:var(--surface-2)}.dh-day.out{background:color-mix(in srgb,var(--surface-2) 50%,var(--surface))}.dh-day.out .dn{opacity:.4}
.dh-day .dn{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;font-size:12.5px;font-weight:600;margin-bottom:3px}
.dh-day.sun .dn,.dh-day.hol .dn{color:var(--dh-a)}.dh-day.hol{background:color-mix(in srgb,var(--dh-a) 6%,var(--surface))}.dh-day.today .dn{background:var(--dh-board);color:#fff}.dh-day.sel{box-shadow:inset 0 0 0 2px var(--dh-pencil)}
.dh-ev{display:block;height:18px;line-height:18px;margin:0 -5px 2px;padding:0 6px;font-size:11.5px;color:#1F2A44;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.dh-ev.st{margin-left:0;border-top-left-radius:4px;border-bottom-left-radius:4px}.dh-ev.en{margin-right:0;border-top-right-radius:4px;border-bottom-right-radius:4px}
.dh-mev{font-size:11.5px;color:var(--dh-fee)}
.dh-cleg{display:flex;flex-wrap:wrap;gap:6px 16px;margin-top:10px;font-size:12.5px;color:var(--muted)}.dh-cleg i{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px;vertical-align:-1px}
.dh-evl{list-style:none;margin:0;padding:0}.dh-evl li{display:grid;grid-template-columns:54px minmax(0,1fr);gap:12px;padding:10px 0;border-bottom:1px solid var(--line)}.dh-evl li:last-child{border-bottom:0}
.dh-evd{text-align:center;border-radius:10px;padding:5px 0;background:var(--surface-2);line-height:1.15}.dh-evd b{display:block;font-size:18px;font-weight:700}.dh-evd span{font-size:11.5px;color:var(--muted)}
.dh-evl .t{font-weight:600;font-size:14px;word-break:break-word}.dh-evl .m{font-size:12.5px;color:var(--muted);margin-top:2px}.dh-evl .dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:6px;border:1px solid rgba(0,0,0,.08)}
#dhCalList{max-height:560px;overflow-y:auto}
@media(max-width:1199px){.dh-row.r75,.dh-row.r84{grid-template-columns:minmax(0,1fr)}.dh-sum{grid-template-columns:repeat(2,minmax(0,1fr))}.dh-sum>.dh-stat:nth-child(2n){border-right:0}.dh-sum>.dh-stat:nth-child(-n+2){border-bottom:1px solid var(--line)}}
@media(max-width:991px){.dh-board{grid-template-columns:minmax(0,1fr)}}
@media(max-width:575px){.dh-board{padding:20px 18px}.dh-date{font-size:25px}.dh-pct{font-size:42px}.dh-sum,.dh-rcpt{grid-template-columns:minmax(0,1fr)}
  .dh-stat,.dh-rcpt .dh-stat{border-right:0!important;border-bottom:1px solid var(--line)}.dh-rate{grid-template-columns:minmax(0,1fr)}.dh-nav{overflow-x:auto}
  .dh-day{min-height:54px;padding:2px}.dh-day .dn{width:22px;height:22px;font-size:12px}.dh-ev{height:5px;margin:0 0 2px!important;padding:0;font-size:0;border-radius:3px}.dh-mev{font-size:10px}.dh-chart{height:240px}}
@media(prefers-reduced-motion:reduce){.dh-bar>span,.dh-rate .track span{transition:none}}
</style>

<div class="dh" id="dh">
  <section class="dh-board" aria-label="Today at school">
    <div>
      <div class="dh-greet"><?= esc($greeting . ', ' . $first) ?></div>
      <h2 class="dh-date"><?= esc(date('l, j F Y')) ?></h2>
      <div class="dh-facts">
        <div class="dh-fact"><b class="num"><?= inr($k['students'] ?? 0, false) ?></b><span>students on roll</span></div>
        <div class="dh-fact"><b class="num"><?= $birthdays ?></b><span><?= $birthdays === 1 ? 'birthday today' : 'birthdays today' ?></span></div>
        <div class="dh-fact"><b class="num" id="dhLogTot">–</b><span id="dhLogLbl">logins today</span></div>
      </div>
      <div class="dh-subline" id="dhLogSplit"></div>
      <nav class="dh-links" aria-label="Quick links"><?php foreach ($quick as [$l, $i, $p]): ?><a class="dh-link" href="<?= esc($u($p), 'attr') ?>"><?= ic($i) ?><?= esc($l) ?></a><?php endforeach ?></nav>
    </div>
    <div>
      <h3 class="dh-reg-h" id="dhRegT">Today's attendance</h3>
      <div class="dh-pct txt" id="dhRegPct"><span class="dh-load" style="color:var(--dh-dim)">Loading…</span></div>
      <div class="dh-bar" role="img" id="dhRegBar" aria-label="Attendance"><span class="p"></span><span class="a"></span><span class="o"></span></div>
      <div class="dh-keys" id="dhRegKeys"></div>
      <div class="dh-note" id="dhRegNote"></div>
    </div>
  </section>

  <nav class="dh-nav" id="dhNav" aria-label="Dashboard sections"><a href="#dhFees">Fees</a><a href="#dhAtt">Attendance</a><a href="#dhLogins">Logins</a><a href="#dhCalendar">Calendar</a></nav>

  <section class="dh-sec" id="dhFees">
    <div class="dh-sh"><h2>Fees</h2>
      <span class="dh-sub">Session <?= esc($session['label'] ?? '—') ?><span id="dhAsOf"></span><button type="button" class="dh-refresh" id="dhRefresh" title="Fetch the latest figures"><?= ic('refresh') ?>Refresh</button></span></div>
    <div class="dh-sum">
      <div class="dh-stat"><div class="lbl"><i style="background:var(--dh-fee)"></i><span>Billed till <span class="dh-mon">this month</span></span></div><div class="amt num" data-k="bills.tillNow.total">—</div></div>
      <div class="dh-stat in"><div class="lbl"><i style="background:var(--dh-p)"></i><span>Paid till <span class="dh-mon">this month</span></span></div><div class="amt num" data-k="bills.tillNow.paid">—</div></div>
      <div class="dh-stat due"><div class="lbl"><i style="background:var(--dh-a)"></i><span>Due till <span class="dh-mon">this month</span></span></div><div class="amt num" data-k="bills.tillNow.due">—</div><div class="hint" id="dhDueSplit">&nbsp;</div></div>
      <div class="dh-stat"><div class="lbl"><i style="background:var(--muted)"></i>Due for whole session</div><div class="amt num" data-k="bills.session.due">—</div><div class="hint">Includes months not due yet</div></div>
      <div class="dh-rate"><span>Collected till <span class="dh-mon">this month</span></span><div class="track"><span id="dhRateBar"></span></div><b class="num" id="dhRateVal">—</b></div>
      <div class="dh-rcpt">
        <div class="dh-stat in"><div class="lbl">Received today</div><div class="amt num" data-k="collected.today">—</div></div>
        <div class="dh-stat in"><div class="lbl">Received this month</div><div class="amt num" data-k="collected.month">—</div></div>
        <div class="dh-stat in"><div class="lbl">Received this session</div><div class="amt num" data-k="collected.session">—</div></div>
      </div>
    </div>
    <div class="dh-row r75">
      <div class="dh-panel"><div class="dh-ph"><h4>Daily receipts</h4><span class="dh-sub">Last 30 days · fees and transport</span></div><div class="dh-chart" id="dhDaily"></div></div>
      <div class="dh-panel"><div class="dh-ph"><h4>By fee head</h4>
        <div class="dh-seg" role="group" aria-label="Period" id="dhHeadSeg"><button type="button" data-p="today">Today</button><button type="button" data-p="month" class="on">This month</button><button type="button" data-p="session">Session</button></div></div>
        <div id="dhHeads"><div class="dh-load">Loading…</div></div></div>
    </div>
    <div class="dh-row r84">
      <div class="dh-panel"><div class="dh-ph"><h4>Monthly billing</h4><span class="dh-sub">Billed, paid and remaining per month. Lighter bars are not due yet.</span></div><div class="dh-chart" id="dhMonthly" style="height:300px"></div><div class="dh-legend" id="dhMonthlyLeg"></div></div>
      <div class="dh-panel"><div class="dh-ph"><h4>Top defaulters</h4><span class="dh-sub">Due till <span class="dh-mon">this month</span></span></div><div id="dhDef"><div class="dh-load">Loading…</div></div>
        <a class="dh-more" href="<?= esc($u('fees/due'), 'attr') ?>" style="margin-top:12px">Full fee due list →</a></div>
    </div>
    <div class="dh-panel"><div class="dh-ph"><h4>Class-wise fees till <span class="dh-mon">this month</span></h4><span class="dh-sub">Click a column to sort</span></div><div id="dhClassFees"><div class="dh-load">Loading…</div></div></div>
  </section>

  <section class="dh-sec" id="dhAtt">
    <div class="dh-sh"><h2>Attendance</h2>
      <div class="dh-step"><button type="button" data-step="-1" aria-label="Previous day">‹</button><input type="date" id="dhAttDate" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" aria-label="Attendance date"><button type="button" data-step="1" aria-label="Next day">›</button></div></div>
    <div class="dh-chips" id="dhAttChips"></div>
    <div class="dh-row r75">
      <div class="dh-panel"><div class="dh-ph"><h4>Class and section</h4><label class="dh-tog"><input type="checkbox" id="dhOnlyPending"> Show only sections not marked</label></div><div id="dhAttTable"><div class="dh-load">Loading…</div></div></div>
      <div class="dh-panel"><div class="dh-ph"><h4>Last 14 days</h4><span class="dh-sub">% present of students marked</span></div><div class="dh-chart" id="dhTrend"></div></div>
    </div>
  </section>

  <section class="dh-sec" id="dhLogins">
    <div class="dh-sh"><h2>Logins today</h2><a class="dh-more" href="<?= esc($u('activity'), 'attr') ?>">Open activity log →</a></div>
    <div class="dh-row r75">
      <div class="dh-panel"><div class="dh-ph"><h4>Recent logins</h4><span class="dh-sub">Last sign-in per user</span></div><div id="dhRecent"><div class="dh-load">Loading…</div></div></div>
      <div class="dh-panel"><div class="dh-ph"><h4>By user type</h4></div><div class="dh-types" id="dhTypes"></div><div id="dhFailed"></div></div>
    </div>
  </section>

  <section class="dh-sec" id="dhCalendar">
    <div class="dh-sh"><h2>School calendar</h2>
      <a class="dh-more" href="<?= esc($u('calendar'), 'attr') ?>" style="margin-left:auto">Add events →</a>
      <div class="dh-step"><button type="button" id="dhCalPrev" aria-label="Previous month">‹</button><button type="button" id="dhCalToday" class="dh-calm" title="Go to this month">&nbsp;</button><button type="button" id="dhCalNext" aria-label="Next month">›</button></div></div>
    <div class="dh-row r84">
      <div class="dh-panel"><div class="dh-cal" id="dhCal" role="grid" aria-label="Month calendar"><div class="dh-load" style="grid-column:1/-1;padding:14px">Loading…</div></div>
        <div class="dh-cleg"><span><i style="background:var(--dh-board)"></i>Today</span><span><i style="background:#ffd6d6"></i>Holiday</span><span><i style="background:#cde9fb"></i>Event</span><span><i style="background:#fbdcec"></i>Celebration</span><span><i style="background:#e4dcff"></i>Exam</span><span><i style="background:#ffeab8"></i>Fee due</span>
          <span><i style="background:#e6ebf2"></i>Circular / notice</span><span><i style="background:#d6f0df"></i>Homework due</span><span><i style="background:#f2e2cf"></i>Staff leave</span><span><i style="background:#e8f4c8"></i>Birthdays</span></div></div>
      <div class="dh-panel"><div class="dh-ph"><h4 id="dhCalSideT">Coming up</h4><button type="button" class="dh-refresh" id="dhCalBack" hidden>Show coming up</button></div><div id="dhCalList"><div class="dh-load">Loading…</div></div></div>
    </div>
  </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
  'use strict';
  var BASE = <?= json_encode($base) ?>, DATA = BASE + '/dashboard/data', TODAY = <?= json_encode(date('Y-m-d')) ?>;
  var STUDENTS = <?= (int) ($k['students'] ?? 0) ?>;
  var C = { p: '#3C9A5F', a: '#D64545', o: '#E0A100', fee: '#2F6FB2', soft: '#9DB3D1' };
  var TYPE = { admin: 'Admin', staff: 'Staff', parent: 'Parents', student: 'Students' };
  var CODE = { L: 'Leave', H: 'Holiday' };
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var ICO = function (n) { return '<svg class="ico" aria-hidden="true"><use href="#sa-' + n + '"/></svg>'; };

  /* ---------- helpers ---------- */
  function h(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function num(v) { var n = Number(v); return isNaN(n) ? 0 : n; }
  function inr(v, d) { d = d === undefined ? 0 : d; return '₹' + num(v).toLocaleString('en-IN', { minimumFractionDigits: d, maximumFractionDigits: d }); }
  function inrShort(n) { n = Number(n) || 0; var a = Math.abs(n);
    if (a >= 1e7) return '₹' + (n / 1e7).toFixed(1).replace(/\.0$/, '') + ' Cr'; if (a >= 1e5) return '₹' + (n / 1e5).toFixed(1).replace(/\.0$/, '') + ' L';
    if (a >= 1e3) return '₹' + (n / 1e3).toFixed(1).replace(/\.0$/, '') + 'k'; return '₹' + Math.round(n); }
  function pct(a, b) { return b > 0 ? Math.round(a * 1000 / b) / 10 : 0; }
  function initials(n) { return String(n || '?').trim().split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0).toUpperCase(); }).join('') || '?'; }
  function fmtDate(iso, y) { var d = new Date(iso + 'T00:00:00'); return isNaN(d) ? iso : d.toLocaleDateString('en-IN', y ? { day: 'numeric', month: 'short', year: 'numeric' } : { day: 'numeric', month: 'short' }); }
  function fmtTime(dt) { var d = new Date(String(dt).replace(' ', 'T')); if (isNaN(d)) return dt; var t = d.toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' }); return String(dt).slice(0, 10) === TODAY ? t : fmtDate(String(dt).slice(0, 10)) + ', ' + t; }
  function empty(icon, text) { return '<div class="dh-empty">' + ICO(icon) + h(text) + '</div>'; }
  function path(o, p) { return p.split('.').reduce(function (a, k) { return a == null ? null : a[k]; }, o); }
  function rateColor(p) { return p >= 85 ? C.p : (p >= 60 ? C.o : C.a); }
  function pbar(p, c) { return '<div class="dh-pb"><div class="t"><span style="width:' + Math.max(0, Math.min(100, p)) + '%;background:' + c + '"></span></div><b class="num">' + p + '%</b></div>'; }
  function chip(l, v, c) { return '<div class="dh-chip"><div class="lbl">' + h(l) + '</div><div class="val num" style="color:' + c + '">' + h(v) + '</div></div>'; }
  var inflight = {};
  function get(part, params) {
    var q = new URLSearchParams(Object.assign({ part: part }, params || {}));
    if (inflight[part]) inflight[part].abort();
    var ac = inflight[part] = new AbortController();
    return fetch(DATA + '?' + q, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, signal: ac.signal, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
  }
  var aborted = function (e) { return e && e.name === 'AbortError'; };

  /* ---------- tiny SVG charts ---------- */
  var NS = 'http://www.w3.org/2000/svg', charts = {};
  function el(tag, at, parent, text) { var e = document.createElementNS(NS, tag); for (var k in at) e.setAttribute(k, at[k]); if (text != null) e.textContent = text; if (parent) parent.appendChild(e); return e; }
  function niceMax(v) { if (v <= 0) return 1; var p = Math.pow(10, Math.floor(Math.log10(v))), f = v / p; return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10) * p; }
  function chartEmpty(id, text) { var box = $('#' + id); box.innerHTML = empty('chart', text); delete charts[id]; }
  /* bars: cfg {labels, sets:[{label, data, color(i)}], money, min, max, line} */
  function draw(id, cfg) {
    charts[id] = cfg; var box = $('#' + id); box.innerHTML = '';
    var W = box.clientWidth || 600, H = box.clientHeight || 280, L = cfg.money ? 54 : 40, R = 8, T = 10, B = 26;
    var svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': cfg.aria || '' }, box);
    var vals = []; cfg.sets.forEach(function (s) { s.data.forEach(function (v) { if (v != null) vals.push(v); }); });
    var lo = cfg.min != null ? cfg.min : 0, hi = cfg.max != null ? cfg.max : niceMax(Math.max.apply(null, vals.concat([0])));
    var pw = W - L - R, ph = H - T - B, y = function (v) { return T + ph - (Math.max(lo, Math.min(hi, v)) - lo) / (hi - lo || 1) * ph; };
    for (var i = 0; i <= 4; i++) { var v = lo + (hi - lo) * i / 4, yy = y(v);
      el('line', { x1: L, x2: W - R, y1: yy, y2: yy, class: 'gl' }, svg); el('text', { x: L - 6, y: yy + 4, 'text-anchor': 'end' }, svg, cfg.money ? inrShort(v) : (cfg.pct ? Math.round(v) + '%' : Math.round(v))); }
    var n = cfg.labels.length, gw = pw / Math.max(1, n), step = Math.max(1, Math.ceil(n / Math.max(2, Math.floor(pw / 62))));
    cfg.labels.forEach(function (lb, i) { if (i % step === 0 || i === n - 1 && n < 14) el('text', { x: L + gw * i + gw / 2, y: H - 8, 'text-anchor': 'middle' }, svg, lb); });
    if (cfg.line) {
      var s = cfg.sets[0], d = '', pts = [];
      s.data.forEach(function (v, i) { if (v == null) { return; } var px = L + gw * i + gw / 2, py = y(v); d += (pts.length && pts[pts.length - 1].i === i - 1 ? 'L' : 'M') + px + ' ' + py; pts.push({ i: i, x: px, y: py, v: v }); });
      el('path', { d: d, style: 'fill:none;stroke:' + s.color(0), stroke: s.color(0), 'stroke-width': 2.5, 'stroke-linejoin': 'round' }, svg);
      pts.forEach(function (p) { var c = el('circle', { cx: p.x, cy: p.y, r: cfg.big && cfg.big(p.i) ? 5.5 : 3.5, style: 'fill:' + (cfg.big && cfg.big(p.i) ? 'var(--ink)' : s.color(p.i)) }, svg); el('title', {}, c, cfg.tip(p.i)); });
      return;
    }
    var k = cfg.sets.length, bw = Math.min(cfg.maxBar || 24, gw * 0.72 / k);
    cfg.sets.forEach(function (s, si) { s.data.forEach(function (v, i) { if (!v) return;
      var x = L + gw * i + (gw - bw * k) / 2 + bw * si, yy = y(v), r = el('rect', { x: x, y: yy, width: Math.max(1, bw - (k > 1 ? 2 : 1)), height: Math.max(1, T + ph - yy), rx: 3, style: 'fill:' + s.color(i) }, svg);
      el('title', {}, r, cfg.labels[i] + ' · ' + s.label + ': ' + (cfg.money ? inr(v) : v)); }); });
  }
  var rz; window.addEventListener('resize', function () { clearTimeout(rz); rz = setTimeout(function () { Object.keys(charts).forEach(function (id) { draw(id, charts[id]); }); }, 150); });

  /* sortable tables */
  document.addEventListener('click', sortTh); document.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('.dh-t th[data-sort]')) sortTh(e); });
  function sortTh(e) { var th = e.target.closest && e.target.closest('.dh-t th[data-sort]'); if (!th) return; e.preventDefault();
    var tb = th.closest('table').tBodies[0], idx = [].indexOf.call(th.parentNode.children, th), dir = th.classList.contains('asc') ? 'desc' : 'asc';
    $$('th', th.parentNode).forEach(function (x) { x.classList.remove('asc', 'desc'); }); th.classList.add(dir);
    [].slice.call(tb.rows).sort(function (a, b) { var x = a.cells[idx].dataset.v, y = b.cells[idx].dataset.v, nx = parseFloat(x), ny = parseFloat(y);
      var r = !isNaN(nx) && !isNaN(ny) ? nx - ny : String(x).localeCompare(String(y), undefined, { numeric: true }); return dir === 'asc' ? r : -r; }).forEach(function (r) { tb.appendChild(r); }); }

  /* ================= FEES ================= */
  var feeHeads = null;
  function setMon(m) { if (m && m.name) $$('.dh-mon').forEach(function (e) { e.textContent = m.name; }); }
  function renderHeads(p) {
    var list = feeHeads ? (feeHeads[p] || []) : null, box = $('#dhHeads');
    if (list === null) { box.innerHTML = empty('report', 'Fee head figures are not available.'); return; }
    if (!list.length) { box.innerHTML = empty('rupee', p === 'today' ? 'No fees received today yet.' : 'No fees received in this period.'); return; }
    var tot = list.reduce(function (s, r) { return s + num(r.amount); }, 0), max = Math.max.apply(null, list.map(function (r) { return num(r.amount); }));
    box.innerHTML = '<ul class="dh-heads">' + list.map(function (r) { return '<li><span>' + h(r.head) + '</span><span class="amt num">' + inr(r.amount) + '<span class="pc">' + pct(num(r.amount), tot) + '%</span></span>' +
      '<div class="bar"><span style="width:' + (max ? num(r.amount) * 100 / max : 0) + '%"></span></div></li>'; }).join('') + '</ul><div class="dh-htot"><span>Total</span><span class="num">' + inr(tot, 2) + '</span></div>';
  }
  $('#dhHeadSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; $$('button', this).forEach(function (x) { x.classList.toggle('on', x === b); }); renderHeads(b.dataset.p); });
  function renderFees(d) {
    $('#dhAsOf').textContent = d.asOf ? ', updated ' + fmtTime(d.asOf) : '';
    $$('#dhFees [data-k]').forEach(function (e) { var v = path(d, e.dataset.k); e.textContent = v == null ? '—' : inr(v); });
    setMon(d.month);
    var b = d.bills; $('#dhDueSplit').textContent = b ? 'Earlier months ' + inr(b.earlier) + ', ' + d.month.name + ' ' + inr(b.thisMonth) : '';
    var t = b && b.tillNow;
    if (t && t.total > 0) { var r = pct(t.paid, t.total); $('#dhRateVal').textContent = r + '%'; var bar = $('#dhRateBar'); requestAnimationFrame(function () { bar.style.width = Math.min(100, r) + '%'; bar.style.background = rateColor(r); }); }
    else $('#dhRateVal').textContent = '—';
    feeHeads = d.heads; renderHeads(($('#dhHeadSeg .on') || {}).dataset ? $('#dhHeadSeg .on').dataset.p : 'month');
    if (d.daily && d.daily.some(function (x) { return x.amount > 0; })) {
      draw('dhDaily', { money: true, maxBar: 16, aria: 'Fees received per day, last 30 days', labels: d.daily.map(function (x) { return fmtDate(x.date); }),
        sets: [{ label: 'Received', data: d.daily.map(function (x) { return x.amount; }), color: function (i) { return d.daily[i].date === TODAY ? C.p : '#8FC7A3'; } }] });
    } else chartEmpty('dhDaily', 'No fees received in the last 30 days.');
  }
  function renderMonthly(d) {
    var m = d.months || [];
    if (!m.length) { chartEmpty('dhMonthly', 'No fee bills for this session yet.'); $('#dhMonthlyLeg').innerHTML = ''; return; }
    var fut = function (i) { return d.curPos && m[i].pos > d.curPos; };
    draw('dhMonthly', { money: true, aria: 'Billed, paid and remaining per month', labels: m.map(function (x) { return x.label; }), sets: [
      { label: 'Billed', data: m.map(function (x) { return x.billed; }), color: function (i) { return fut(i) ? 'rgba(157,179,209,.35)' : C.soft; } },
      { label: 'Paid', data: m.map(function (x) { return x.paid; }), color: function (i) { return fut(i) ? 'rgba(60,154,95,.3)' : C.p; } },
      { label: 'Remaining', data: m.map(function (x) { return x.due; }), color: function (i) { return fut(i) ? 'rgba(214,69,69,.25)' : C.a; } }] });
    $('#dhMonthlyLeg').innerHTML = [['Billed', C.soft], ['Paid', C.p], ['Remaining', C.a]].map(function (x) { return '<span><i style="background:' + x[1] + '"></i>' + x[0] + '</span>'; }).join('');
  }
  function renderDetail(d) {
    setMon(d.month);
    var def = $('#dhDef');
    if (!d.defaulters.length) def.innerHTML = empty('check', 'No fees due till this month. Every student is up to date.');
    else def.innerHTML = '<ul class="dh-list">' + d.defaulters.map(function (r) {
      return '<li><span class="dh-av" aria-hidden="true">' + h(initials(r.name)) + '</span><a href="' + h(BASE + '/fees/student/' + r.enr) + '" style="min-width:0"><div class="nm" title="' + h(r.name) + '">' + h(r.name) + '</div><div class="meta">' + h(r['class'] + ' · ' + r.adm) + '</div></a>' +
        '<span class="rt due num">' + inr(r.due) + '</span></li>'; }).join('') + '</ul>';
    var cf = $('#dhClassFees');
    if (!d.classes.length) { cf.innerHTML = empty('cap', 'No fee bills for this session yet.'); return; }
    var T = { s: 0, t: 0, p: 0, d: 0 }, rows = d.classes.map(function (r) { var p = pct(r.paid, r.total); T.s += r.students; T.t += r.total; T.p += r.paid; T.d += r.due;
      return '<tr><td data-v="' + h(r['class']) + '">' + h(r['class']) + '</td><td class="r num" data-v="' + r.students + '">' + r.students + '</td><td class="r num" data-v="' + r.total + '">' + inr(r.total) + '</td>' +
        '<td class="r num" data-v="' + r.paid + '">' + inr(r.paid) + '</td><td class="r num" data-v="' + r.due + '" style="color:var(--dh-a)">' + inr(r.due) + '</td><td data-v="' + p + '">' + (r.total ? pbar(p, rateColor(p)) : '<span class="dh-pill mut">No bills</span>') + '</td></tr>'; }).join('');
    var tp = pct(T.p, T.t);
    cf.innerHTML = '<div class="dh-tw"><table class="dh-t"><thead><tr><th data-sort tabindex="0">Class</th><th data-sort tabindex="0" class="r">Students</th><th data-sort tabindex="0" class="r">Billed</th><th data-sort tabindex="0" class="r">Paid</th>' +
      '<th data-sort tabindex="0" class="r">Due</th><th data-sort tabindex="0">Collected</th></tr></thead><tbody>' + rows + '</tbody><tfoot><tr><td>All classes</td><td class="r num">' + T.s + '</td><td class="r num">' + inr(T.t) +
      '</td><td class="r num">' + inr(T.p) + '</td><td class="r num" style="color:var(--dh-a)">' + inr(T.d) + '</td><td>' + pbar(tp, rateColor(tp)) + '</td></tr></tfoot></table></div>';
  }

  /* ================= ATTENDANCE ================= */
  var att = null;
  function renderAtt(d) {
    att = d; var today = d.date === TODAY, c = d.codes || {}, P = c.P || 0, A = c.A || 0, other = 0, names = [];
    Object.keys(c).forEach(function (k) { if (k !== 'P' && k !== 'A') { other += c[k]; names.push(CODE[k] || k); } });
    var marked = P + A + other, secs = d.sections || [], strength = secs.reduce(function (s, r) { return s + r.strength; }, 0) || STUDENTS;
    var unmarked = Math.max(0, strength - marked), pend = secs.filter(function (r) { return r.marked === 0 && r.strength > 0; });
    $('#dhRegT').textContent = today ? "Today's attendance" : 'Attendance on ' + fmtDate(d.date, true);
    var pe = $('#dhRegPct');
    if (marked > 0) { pe.classList.remove('txt'); pe.innerHTML = '<span class="num">' + pct(P, P + A + (c.L || 0)) + '</span>%<small>present</small>'; } else { pe.classList.add('txt'); pe.textContent = 'Not marked yet'; }
    var base = Math.max(1, strength, marked), sp = $$('#dhRegBar span');
    $('#dhRegBar').setAttribute('aria-label', 'Present ' + P + ', absent ' + A + ', other ' + other + ', not marked ' + unmarked);
    requestAnimationFrame(function () { sp[0].style.width = P * 100 / base + '%'; sp[1].style.width = A * 100 / base + '%'; sp[2].style.width = other * 100 / base + '%'; });
    $('#dhRegKeys').innerHTML = '<span><i style="background:#6CC28A"></i><b class="num">' + P + '</b>present</span><span><i style="background:#F07167"></i><b class="num">' + A + '</b>absent</span>' +
      (other ? '<span><i style="background:#F2C14E"></i><b class="num">' + other + '</b>' + h(names.join(', ').toLowerCase()) + '</span>' : '') + '<span><i style="background:rgba(244,247,242,.3)"></i><b class="num">' + unmarked + '</b>not marked</span>';
    $('#dhRegNote').textContent = pend.length ? pend.length + (pend.length === 1 ? ' section has' : ' sections have') + ' not marked attendance' + (today ? ' yet.' : '.') : '';
    $('#dhAttChips').innerHTML = chip('Present', P, C.p) + chip('Absent', A, C.a) + (other ? chip(names.join(', '), other, C.o) : '') + chip('Not marked', unmarked, 'var(--muted)') + chip('Sections pending', pend.length + ' of ' + secs.length, 'var(--ink)');
    renderAttTable();
    if (d.trend.some(function (x) { return x.marked > 0; })) {
      var vals = d.trend.map(function (x) { return x.marked ? pct(x.present, x.marked) : null; }), mn = Math.min.apply(null, vals.filter(function (v) { return v != null; }));
      draw('dhTrend', { line: true, pct: true, min: 100 - 40 * Math.max(1, Math.ceil((100 - mn) / 40)), max: 100, aria: '% present over the last 14 days', labels: d.trend.map(function (x) { return fmtDate(x.date); }),
        sets: [{ label: '% present', data: vals, color: function () { return C.p; } }], big: function (i) { return d.trend[i].date === d.date; },
        tip: function (i) { var x = d.trend[i]; return fmtDate(x.date) + ': ' + vals[i] + '% (' + x.present + ' of ' + x.marked + ')'; } });
    } else chartEmpty('dhTrend', 'No attendance marked in these 14 days.');
  }
  function renderAttTable() {
    var box = $('#dhAttTable'); if (!att) return;
    var only = $('#dhOnlyPending').checked, groups = [], by = {};
    att.sections.forEach(function (r) { if (!by[r['class']]) { by[r['class']] = { name: r['class'], rows: [], s: 0, p: 0, a: 0, m: 0 }; groups.push(by[r['class']]); }
      var g = by[r['class']]; g.rows.push(r); g.s += r.strength; g.p += r.present; g.a += r.absent; g.m += r.marked; });
    var body = '';
    groups.forEach(function (g) { var rows = only ? g.rows.filter(function (r) { return r.marked === 0 && r.strength > 0; }) : g.rows; if (!rows.length) return;
      var gp = pct(g.p, g.p + g.a);
      body += '<tr class="cl"><td>Class ' + h(g.name) + '</td><td class="r num">' + g.s + '</td><td class="r num">' + g.p + '</td><td class="r num">' + g.a + '</td><td class="r num">' + Math.max(0, g.s - g.m) + '</td><td>' + (g.m ? pbar(gp, rateColor(gp)) : '<span class="dh-pill mut">Not marked</span>') + '</td></tr>';
      rows.forEach(function (r) { var p = pct(r.present, r.present + r.absent), st;
        if (r.strength === 0 && r.marked === 0) st = '<span class="dh-pill mut">No students</span>'; else if (r.marked === 0) st = '<span class="dh-pill warn">Not marked</span>';
        else if (r.present + r.absent === 0) st = '<span class="dh-pill mut">Holiday / leave</span>'; else st = pbar(p, rateColor(p));
        body += '<tr class="sc"><td>Section ' + h(r.section) + '</td><td class="r num">' + r.strength + '</td><td class="r num">' + r.present + '</td><td class="r num">' + r.absent + (r.other ? ' <span class="dh-pill warn" title="Leave or holiday">+' + r.other + '</span>' : '') +
          '</td><td class="r num">' + Math.max(0, r.strength - r.marked) + '</td><td>' + st + '</td></tr>'; }); });
    box.innerHTML = body ? '<div class="dh-tw"><table class="dh-t"><thead><tr><th>Class / section</th><th class="r">Strength</th><th class="r">Present</th><th class="r">Absent</th><th class="r">Not<br>marked</th><th>Present %</th></tr></thead><tbody>' + body + '</tbody></table></div>'
      : empty('check', only ? 'Every section has marked attendance.' : 'No classes or sections are running yet.');
  }
  $('#dhOnlyPending').addEventListener('change', renderAttTable);
  function loadAtt(date, fresh) {
    $('#dhAttTable').style.opacity = .5;
    return get('att', Object.assign({ date: date }, fresh ? { fresh: 1 } : {})).then(renderAtt).catch(function (e) { if (aborted(e)) return; $('#dhRegPct').classList.add('txt'); $('#dhRegPct').textContent = 'Could not load';
      $('#dhAttTable').innerHTML = empty('report', 'Could not load attendance. Refresh the page to try again.'); }).finally(function () { $('#dhAttTable').style.opacity = 1; });
  }
  var dt; function setDate(v) { if (!v || v > TODAY) v = TODAY; $('#dhAttDate').value = v; clearTimeout(dt); dt = setTimeout(function () { loadAtt(v); }, 300); }
  $('#dhAttDate').addEventListener('change', function () { setDate(this.value); });
  $$('#dhAtt [data-step]').forEach(function (b) { b.addEventListener('click', function () { var d = new Date(($('#dhAttDate').value || TODAY) + 'T00:00:00'); d.setDate(d.getDate() + +b.dataset.step); setDate(isoOf(d)); }); });

  /* ================= LOGINS ================= */
  function renderLogins(d) {
    var by = d.byType || {}, total = 0, parts = [];
    ['admin', 'staff', 'parent', 'student'].forEach(function (k) { if (by[k]) { total += by[k]; parts.push(by[k] + ' ' + TYPE[k].toLowerCase()); } });
    $('#dhLogTot').textContent = total; $('#dhLogLbl').textContent = total === 1 ? 'login today' : 'logins today';
    $('#dhLogSplit').textContent = parts.length ? parts.join(', ').replace(/^./, function (c) { return c.toUpperCase(); }) : '';
    $('#dhTypes').innerHTML = ['staff', 'parent', 'student', 'admin'].map(function (k) { return chip(TYPE[k], by[k] || 0, 'var(--ink)'); }).join('');
    $('#dhFailed').innerHTML = d.failed > 0 ? '<span class="dh-pill bad">' + d.failed + ' failed sign-in ' + (d.failed === 1 ? 'attempt' : 'attempts') + ' today</span>' +
      '<ul class="dh-list" style="margin-top:8px">' + d.failedList.map(function (f) { return '<li><span class="dh-av" aria-hidden="true">' + h(initials(f.name)) + '</span><div style="min-width:0"><div class="nm">' + h(f.name || 'Unknown') + '</div><div class="meta">' + h(f.role || '') + '</div></div><span class="rt" style="font-weight:400;color:var(--muted);font-size:13px">' + h(fmtTime(f.at)) + '</span></li>'; }).join('') + '</ul>'
      : '<span class="dh-pill ok">No failed sign-in attempts today</span>';
    var r = $('#dhRecent');
    if (!d.recent.length) { r.innerHTML = empty('user', 'No logins recorded yet.'); return; }
    r.innerHTML = '<ul class="dh-list">' + d.recent.map(function (x) { return '<li><span class="dh-av" aria-hidden="true">' + h(initials(x.name)) + '</span><div style="min-width:0"><div class="nm" title="' + h(x.name) + '">' + h(x.name) + '</div><div class="meta">' + h(x.role) + '</div></div>' +
      '<span class="rt" style="font-weight:400;color:var(--muted);font-size:13px">' + h(fmtTime(x.at)) + '</span></li>'; }).join('') + '</ul>';
  }

  /* ================= LOAD ================= */
  function loadFees(fresh) {
    var f = fresh ? { fresh: 1 } : {};
    return Promise.all([
      get('fees', f).then(renderFees).catch(function (e) { if (aborted(e)) return; $('#dhHeads').innerHTML = empty('report', 'Could not load fee figures.'); chartEmpty('dhDaily', 'Could not load daily receipts.'); }),
      get('monthly', f).then(renderMonthly).catch(function (e) { if (!aborted(e)) chartEmpty('dhMonthly', 'Could not load monthly billing.'); })]);
  }
  var detailLoaded = false;
  function loadDetail(fresh) { detailLoaded = true; return get('detail', fresh ? { fresh: 1 } : {}).then(renderDetail).catch(function (e) { if (!aborted(e)) { $('#dhDef').innerHTML = $('#dhClassFees').innerHTML = empty('report', 'Could not load these figures.'); } }); }
  function lazy(elm, fn) { if (!elm || !('IntersectionObserver' in window)) { fn(); return; } var io = new IntersectionObserver(function (en) { if (en.some(function (e) { return e.isIntersecting; })) { io.disconnect(); fn(); } }); io.observe(elm); }
  lazy($('#dhDef'), function () { if (!detailLoaded) loadDetail(false); });
  function loadLogins(fresh) { return get('logins', fresh ? { fresh: 1 } : {}).then(renderLogins).catch(function (e) { if (!aborted(e)) $('#dhRecent').innerHTML = empty('report', 'Could not load login activity.'); }); }
  loadFees(false); loadLogins(false); loadAtt(TODAY);
  $('#dhRefresh').addEventListener('click', function () {
    var b = this; b.disabled = true; b.classList.add('busy'); calCache = {};
    var jobs = [loadFees(true), loadLogins(true), loadAtt($('#dhAttDate').value || TODAY, true)]; if (detailLoaded) jobs.push(loadDetail(true)); if (calLoaded) jobs.push(loadCal(calMonth, true));
    Promise.all(jobs).finally(function () { b.classList.remove('busy'); setTimeout(function () { b.disabled = false; }, 60000); });
  });

  /* in-page nav: sits under the top bar, highlights the section in view */
  var nav = $('#dhNav'), tb = document.querySelector('.topbar');
  function navTop() { var t = tb ? tb.getBoundingClientRect().height : 0; nav.style.top = t + 'px'; $$('.dh-sec').forEach(function (s) { s.style.scrollMarginTop = (t + 60) + 'px'; }); }
  navTop(); window.addEventListener('resize', navTop);
  var links = $$('a', nav);
  window.addEventListener('scroll', function () { var y = (tb ? tb.offsetHeight : 0) + 80, on = null;
    links.forEach(function (a) { var s = $(a.getAttribute('href')); if (s && s.getBoundingClientRect().top <= y) on = a; }); links.forEach(function (a) { a.classList.toggle('on', a === on); }); }, { passive: true });

  /* ================= CALENDAR =================
   * Own month grid. Event text always goes in with textContent, colours come from a fixed list on the server. */
  var calMonth = TODAY.slice(0, 7), calCache = {}, calSel = null, calLoaded = false, WD = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
  function isoOf(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function addDays(iso, n) { var d = new Date(iso + 'T00:00:00'); d.setDate(d.getDate() + n); return isoOf(d); }
  function shiftMonth(m, n) { var d = new Date(m + '-01T00:00:00'); d.setMonth(d.getMonth() + n); return isoOf(d).slice(0, 7); }
  function monthLabel(m) { return new Date(m + '-01T00:00:00').toLocaleDateString('en-IN', { month: 'long', year: 'numeric' }); }
  function rangeText(e) { return e.from === e.to ? fmtDate(e.from) : fmtDate(e.from) + ' to ' + fmtDate(e.to); }
  function mk(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function evList(list, txt) {
    if (!list || !list.length) { var d0 = mk('div'); d0.innerHTML = empty('cal', txt); return d0.firstChild; }
    var ul = mk('ul', 'dh-evl');
    list.forEach(function (e) { var d = new Date(e.from + 'T00:00:00'), rel = e.from <= TODAY && e.to >= TODAY ? 'Today' : e.from === addDays(TODAY, 1) ? 'Tomorrow' : '';
      var li = mk('li'), dd = mk('div', 'dh-evd'); dd.appendChild(mk('b', 'num', d.getDate())); dd.appendChild(mk('span', '', d.toLocaleDateString('en-IN', { month: 'short' }))); li.appendChild(dd);
      var bd = mk('div'); bd.style.minWidth = 0; var t = mk('div', 't'), dot = mk('span', 'dot'); dot.style.background = e.color; t.appendChild(dot); t.appendChild(document.createTextNode(e.title)); bd.appendChild(t);
      var m = mk('div', 'm', (rel ? rel + ', ' : '') + rangeText(e) + ' · ' + e.audience); if (e.holiday) { m.appendChild(document.createTextNode(' ')); m.appendChild(mk('span', 'dh-pill bad', 'Holiday')); } bd.appendChild(m); li.appendChild(bd); ul.appendChild(li); });
    return ul;
  }
  function showUpcoming() { calSel = null; $$('#dhCal .dh-day').forEach(function (x) { x.classList.remove('sel'); }); $('#dhCalSideT').textContent = 'Coming up (next 30 days)'; $('#dhCalBack').hidden = true;
    var d = calCache[calMonth], box = $('#dhCalList'); box.innerHTML = ''; box.appendChild(evList(d ? d.upcoming : [], 'Nothing on the calendar in the coming days.')); }
  function showDay(iso) { var d = calCache[calMonth], list = (d ? d.events : []).filter(function (e) { return e.from <= iso && e.to >= iso; }); calSel = iso;
    $$('#dhCal .dh-day').forEach(function (x) { x.classList.toggle('sel', x.dataset.d === iso); });
    $('#dhCalSideT').textContent = new Date(iso + 'T00:00:00').toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long' }); $('#dhCalBack').hidden = false;
    var box = $('#dhCalList'); box.innerHTML = ''; box.appendChild(evList(list, 'Nothing on this day.')); }
  $('#dhCalBack').addEventListener('click', showUpcoming);
  function renderCal(d) {
    var first = calMonth + '-01', dow = (new Date(first + 'T00:00:00').getDay() + 6) % 7, start = addDays(first, -dow), f = new Date(first + 'T00:00:00');
    var last = isoOf(new Date(f.getFullYear(), f.getMonth() + 1, 0)), end = addDays(last, 6 - (new Date(last + 'T00:00:00').getDay() + 6) % 7);
    var evs = d.events.slice().sort(function (a, b) { return (b.holiday - a.holiday) || (a.from < b.from ? -1 : a.from > b.from ? 1 : 0); });
    $('#dhCalToday').textContent = monthLabel(calMonth);
    var g = $('#dhCal'); g.innerHTML = ''; WD.forEach(function (w, i) { var x = mk('div', 'wd' + (i === 6 ? ' sun' : ''), w); x.setAttribute('role', 'columnheader'); g.appendChild(x); });
    for (var iso = start, col = 0; iso <= end; iso = addDays(iso, 1), col = (col + 1) % 7) {
      var de = evs.filter(function (e) { return e.from <= iso && e.to >= iso; }), hol = de.some(function (e) { return e.holiday; });
      var c = mk('button', 'dh-day'); c.type = 'button'; c.dataset.d = iso; c.setAttribute('role', 'gridcell');
      if (iso.slice(0, 7) !== calMonth) c.classList.add('out'); if (col === 6) c.classList.add('sun'); if (hol) c.classList.add('hol'); if (iso === TODAY) c.classList.add('today'); if (iso === calSel) c.classList.add('sel');
      c.setAttribute('aria-label', fmtDate(iso, true) + (de.length ? ', ' + de.length + (de.length === 1 ? ' event' : ' events') : '') + (hol ? ', holiday' : ''));
      c.appendChild(mk('span', 'dn num', Number(iso.slice(8))));
      de.slice(0, 3).forEach(function (e) { var s = mk('span', 'dh-ev' + (e.from === iso || col === 0 ? ' st' : '') + (e.to === iso || col === 6 ? ' en' : ''), e.from === iso || col === 0 ? e.title : ' ');
        s.style.background = e.color; s.title = e.title + ' (' + rangeText(e) + ')'; c.appendChild(s); });
      if (de.length > 3) c.appendChild(mk('span', 'dh-mev', '+' + (de.length - 3) + ' more'));
      g.appendChild(c);
    }
    if (calSel && calSel.slice(0, 7) === calMonth) showDay(calSel); else showUpcoming();
  }
  $('#dhCal').addEventListener('click', function (e) { var b = e.target.closest('.dh-day'); if (b) showDay(b.dataset.d); });
  function loadCal(m, fresh) { calMonth = m; $('#dhCalToday').textContent = monthLabel(m);
    if (calCache[m] && !fresh) { renderCal(calCache[m]); return Promise.resolve(); }
    $('#dhCal').style.opacity = .5;
    return get('cal', Object.assign({ month: m }, fresh ? { fresh: 1 } : {})).then(function (d) { calCache[m] = d; if (calMonth === m) renderCal(d); })
      .catch(function (e) { if (aborted(e)) return; $('#dhCal').innerHTML = '<div style="grid-column:1/-1">' + empty('cal', 'Could not load the calendar. Refresh the page to try again.') + '</div>'; })
      .finally(function () { $('#dhCal').style.opacity = 1; }); }
  $('#dhCalPrev').addEventListener('click', function () { loadCal(shiftMonth(calMonth, -1)); });
  $('#dhCalNext').addEventListener('click', function () { loadCal(shiftMonth(calMonth, 1)); });
  $('#dhCalToday').addEventListener('click', function () { calSel = null; loadCal(TODAY.slice(0, 7)); });
  lazy($('#dhCalendar'), function () { if (!calLoaded) { calLoaded = true; loadCal(calMonth); } });
})();
</script>
<?= $this->endSection() ?>
