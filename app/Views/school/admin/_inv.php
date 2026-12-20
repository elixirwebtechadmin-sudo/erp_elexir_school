<?php
/** Tools management: shared styles and helpers (include once per page, in the scripts section) */
?>
<style>
[hidden]{display:none!important}
.iv-tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,160px),1fr));gap:10px;margin-bottom:16px}
.iv-tile{border:1px solid var(--line);border-radius:14px;padding:12px 14px;background:var(--surface);text-decoration:none;color:inherit;display:block}
.iv-tile small{display:block;color:var(--muted);font-size:12px;font-weight:600}.iv-tile b{display:block;font-size:20px;margin-top:2px}
a.iv-tile:hover{border-color:var(--brand,#7a4f00)}.iv-tile.warn b{color:var(--c-red)}
.iv-f{display:flex;gap:10px;flex-wrap:wrap}.iv-f .field{min-width:150px;margin:0}
.iv-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px}.iv-form .full{grid-column:1/-1}
@media (max-width:640px){.iv-form{grid-template-columns:minmax(0,1fr)}}
.iv-seg{display:inline-flex;align-items:stretch;gap:4px;padding:4px;border:1.5px solid var(--line);border-radius:14px;background:var(--surface-2);min-height:48px;box-sizing:border-box;width:max-content;max-width:100%}
.iv-seg label{display:flex!important;align-items:center;justify-content:center;padding:0 16px!important;margin:0!important;border-radius:10px;font-size:13px!important;font-weight:700!important;color:var(--ink)!important;cursor:pointer;position:relative;line-height:1.2;white-space:nowrap;transition:background .15s,color .15s}
.iv-seg input{position:absolute!important;opacity:0;pointer-events:none;width:1px!important;height:1px!important;min-height:0!important;padding:0!important;margin:0!important;border:0!important}
.iv-seg label:hover{background:color-mix(in srgb,var(--brand,#7a4f00) 8%,transparent)}
.iv-seg label:has(input:checked){background:var(--brand,#7a4f00);color:#fff!important;box-shadow:0 2px 6px rgba(0,0,0,.12)}
.iv-seg label:has(input:focus-visible){outline:2px solid var(--brand,#7a4f00);outline-offset:2px}
.iv-chk{display:inline-flex;gap:8px;align-items:center;font-size:13.5px;cursor:pointer}.iv-chk input{width:16px!important;height:16px!important;min-height:0!important;margin:0!important;padding:0!important}
.iv-muted{color:var(--muted)}.iv-small{font-size:12px}.iv-num{text-align:right;font-variant-numeric:tabular-nums}
.iv-tag{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12.5px;font-weight:700;background:var(--surface-2);border:1px solid var(--line);border-radius:7px;padding:1px 6px;white-space:nowrap}
.iv-req{display:inline-block;font-size:11px;font-weight:800;padding:2px 8px;border-radius:99px;background:color-mix(in srgb,var(--c-orange) 16%,transparent);color:var(--c-orange)}
.iv-drawer{position:fixed;top:0;right:0;bottom:0;width:min(520px,100%);background:var(--surface);z-index:1200;box-shadow:-16px 0 40px rgba(0,0,0,.18);display:flex;flex-direction:column}
.iv-drawer>header{display:flex;gap:10px;align-items:flex-start;justify-content:space-between;padding:16px 18px;border-bottom:1px solid var(--line)}
.iv-drawer>header h2{margin:0;font-size:17px}.iv-drawer .iv-body{overflow-y:auto;padding:16px 18px;flex:1;display:grid;gap:14px;align-content:start}
.iv-shade{position:fixed;inset:0;background:rgba(0,0,0,.3);z-index:1150}
.iv-kv{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 14px;font-size:13px}.iv-kv small{display:block;color:var(--muted);font-size:11.5px;font-weight:600}
.iv-acts{display:flex;flex-wrap:wrap;gap:6px}.iv-acts .btn{padding:7px 11px;font-size:12.5px}
.iv-tl{list-style:none;margin:0;padding:0 0 0 18px;border-left:2px solid var(--line);display:grid;gap:12px}
.iv-tl li{position:relative;font-size:13px}.iv-tl li::before{content:"";position:absolute;left:-25px;top:4px;width:10px;height:10px;border-radius:50%;background:var(--surface);border:2px solid var(--brand,#7a4f00)}
.iv-tl b{display:block}.iv-tl small{display:block;color:var(--muted);font-size:12px}
.iv-list{display:grid;gap:8px}.iv-li{border:1px solid var(--line);border-radius:14px;padding:10px 12px;display:flex;gap:10px;justify-content:space-between;align-items:center;flex-wrap:wrap;background:var(--surface)}
.iv-li b{font-size:14px}.iv-li small{display:block;color:var(--muted);font-size:12.5px}
.iv-empty{padding:26px 16px;text-align:center;color:var(--muted);border:1.5px dashed var(--line);border-radius:14px}
</style>
<script>
window.INV = (function () {
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ST = { store: ['In store', 'blue'], issued: ['With staff', 'green'], room: ['In room', 'purple'], maintenance: ['In maintenance', 'orange'], scrapped: ['Scrapped', 'red'], disposed: ['Disposed', 'red'] };
  return {
    esc: esc,
    status: function (s) { var x = ST[s] || [s, 'blue']; return '<span class="pill ' + x[1] + '">' + x[0] + '</span>'; },
    statusText: function (s) { return (ST[s] || [s])[0]; },
    qty: function (q) { q = +q || 0; return (Math.round(q * 100) / 100).toString(); },
    money: function (v) { return '₹' + (+v || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); },
    date: function (s) { if (!s) return '—'; var d = new Date(String(s).replace(' ', 'T')); return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }); },
    when: function (s) { if (!s) return '—'; var d = new Date(String(s).replace(' ', 'T')); return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }); },
    opts: function (list, val, label, empty) { return (empty != null ? '<option value="">' + esc(empty) + '</option>' : '') + list.map(function (o) { return '<option value="' + o.id + '"' + (String(o.id) === String(val) ? ' selected' : '') + '>' + esc(label(o)) + '</option>'; }).join(''); },
    drawer: function (title, sub, body) {
      INV.close();
      var sh = document.createElement('div'); sh.className = 'iv-shade'; sh.onclick = INV.close;
      var d = document.createElement('aside'); d.className = 'iv-drawer'; d.setAttribute('role', 'dialog'); d.setAttribute('aria-label', title);
      d.innerHTML = '<header><div><h2>' + esc(title) + '</h2>' + (sub ? '<div class="iv-small iv-muted">' + sub + '</div>' : '') + '</div><button type="button" class="act" aria-label="Close">✕</button></header><div class="iv-body">' + body + '</div>';
      d.querySelector('header .act').onclick = INV.close;
      document.body.appendChild(sh); document.body.appendChild(d); return d;
    },
    close: function () { document.querySelectorAll('.iv-drawer,.iv-shade').forEach(function (e) { e.remove(); }); },
    // a small form inside a confirm-like sheet; resolves with the field values or null
    ask: function (title, fields, okText, danger) {
      return new Promise(function (done) {
        var m = document.createElement('div'); m.className = 'modal open'; m.style.zIndex = '1300'; m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true');
        m.innerHTML = '<form class="sheet" style="max-width:520px" novalidate><div class="sheet-head"><h2>' + esc(title) + '</h2><button type="button" class="act" data-x aria-label="Close">✕</button></div><div class="iv-form">' +
          fields.map(function (f) {
            var id = 'ivf_' + f.name, inp;
            if (f.type === 'select') inp = '<select id="' + id + '" name="' + f.name + '">' + f.options + '</select>';
            else if (f.type === 'textarea') inp = '<textarea id="' + id + '" name="' + f.name + '" rows="3" placeholder="' + esc(f.ph || '') + '">' + esc(f.value || '') + '</textarea>';
            else if (f.type === 'html') return '<div class="full">' + f.html + '</div>';
            else inp = '<input id="' + id + '" name="' + f.name + '" type="' + (f.type || 'text') + '" value="' + esc(f.value == null ? '' : f.value) + '" placeholder="' + esc(f.ph || '') + '"' + (f.step ? ' step="' + f.step + '"' : '') + (f.min != null ? ' min="' + f.min + '"' : '') + '>';
            return '<div class="field' + (f.full === false ? '' : ' full') + '"><label for="' + id + '">' + esc(f.label) + '</label>' + inp + (f.help ? '<small class="iv-muted iv-small">' + esc(f.help) + '</small>' : '') + '</div>';
          }).join('') + '</div><div class="sheet-foot"><button type="button" class="btn btn-ghost" data-x>Cancel</button><button class="btn ' + (danger ? 'btn-brand" style="background:var(--c-red);border-color:var(--c-red)' : 'btn-brand') + '" type="submit">' + esc(okText || 'Save') + '</button></div></form>';
        document.body.appendChild(m);
        var f = m.querySelector('form'), fin = function (v) { m.remove(); done(v); };
        m.querySelectorAll('[data-x]').forEach(function (b) { b.onclick = function () { fin(null); }; });
        m.addEventListener('keydown', function (e) { if (e.key === 'Escape') fin(null); });
        f.onsubmit = function (e) { e.preventDefault(); var o = {}; new FormData(f).forEach(function (v, k) { o[k] = v; }); fin(o); };
        var first = f.querySelector('input,select,textarea'); if (first) setTimeout(function () { first.focus(); }, 50);
      });
    }
  };
})();
</script>
