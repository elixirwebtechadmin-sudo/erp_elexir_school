<style>
[hidden]{display:none!important}
.tt-steps{display:flex;gap:6px;margin:0 0 16px;overflow-x:auto;padding:2px 2px 6px;scrollbar-width:thin}
.tt-steps a{display:flex;gap:8px;align-items:center;flex:1 0 auto;min-width:0;padding:8px 12px;border-radius:12px;border:1.5px solid var(--line);background:var(--surface);color:var(--ink);text-decoration:none;font-size:12.5px;font-weight:700;white-space:nowrap}
.tt-steps a i{font-style:normal;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;background:var(--surface-2);font-size:11.5px}
.tt-steps a.on{border-color:var(--school);background:color-mix(in srgb,var(--school) 9%,var(--surface))}.tt-steps a.on i{background:var(--school);color:#fff}
.tt-steps a.done i{background:var(--c-green);color:#fff}
.tt-steps a:hover{border-color:var(--school)}
@media(max-width:700px){.tt-steps a span{display:none}.tt-steps a.on span{display:inline}.tt-steps a{flex:0 0 auto}}
.tt-note{font-size:13px;padding:10px 14px;border-radius:12px;background:color-mix(in srgb,var(--c-amber) 13%,var(--surface));border:1px solid color-mix(in srgb,var(--c-amber) 35%,transparent);margin-bottom:14px}
/* availability grid */
.ag{overflow-x:auto;-webkit-overflow-scrolling:touch}
.ag table{border-collapse:separate;border-spacing:4px;min-width:0!important;width:auto}
.ag th{font-size:11px;font-weight:800;color:var(--muted);text-align:center;padding:2px 4px;white-space:nowrap}
.ag th button{all:unset;cursor:pointer;padding:2px 6px;border-radius:6px}.ag th button:hover{background:var(--surface-2);color:var(--ink)}
.ag td{padding:0}
.ag .c{width:44px;height:34px;border-radius:9px;border:1.5px solid color-mix(in srgb,var(--c-green) 45%,transparent);background:color-mix(in srgb,var(--c-green) 14%,var(--surface));cursor:pointer;display:grid;place-items:center;font-size:13px;color:var(--c-green);font-weight:800;user-select:none;transition:background .1s}
.ag .c.no{background:color-mix(in srgb,var(--c-red) 12%,var(--surface));border-color:color-mix(in srgb,var(--c-red) 40%,transparent);color:var(--c-red)}
.ag .c.na{background:repeating-linear-gradient(45deg,var(--surface-2),var(--surface-2) 4px,transparent 4px,transparent 8px);border-color:var(--line);cursor:default;color:transparent}
.ag .c:focus-visible{outline:2px solid var(--school);outline-offset:1px}
.ag-key{display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:var(--muted);margin-top:8px;align-items:center}.ag-key i{display:inline-block;width:14px;height:14px;border-radius:4px;vertical-align:-2px;margin-right:4px}
.ag-key .y{background:color-mix(in srgb,var(--c-green) 20%,var(--surface));border:1px solid var(--c-green)}.ag-key .n{background:color-mix(in srgb,var(--c-red) 16%,var(--surface));border:1px solid var(--c-red)}
.sub{font-size:10.5px;font-weight:800;padding:1px 7px;border-radius:99px;background:var(--surface-2);color:var(--muted);text-transform:uppercase;letter-spacing:.3px}
.sub.practical{background:color-mix(in srgb,#6B2FBF 14%,transparent);color:#6B2FBF}.sub.co_scholastic{background:color-mix(in srgb,var(--c-blue) 14%,transparent);color:var(--c-blue)}
</style>
