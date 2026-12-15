<?php /** ttGrid(el, {days, short, pbd, maxP, times, onChange}) → {get(), set(list)}: green = available, red = not; tap a cell, a day or a period to switch it */ ?>
<script>
window.ttGrid = function (el, o) {
  var blocked = {}, esc = EwtUI.escape, P = [];
  for (var p = 1; p <= o.maxP; p++) P.push(p);
  var has = function (d, p) { return (o.pbd[d] || []).indexOf(p) >= 0; };
  var draw = function () {
    el.innerHTML = '<div class="ag"><table role="grid"><thead><tr><th></th>' + P.map(function (p) { return '<th><button type="button" data-col="' + p + '" title="Switch period ' + p + ' on every day">P' + p + '</button></th>'; }).join('') + '</tr></thead><tbody>' +
      o.days.map(function (d) { return '<tr><th style="text-align:left"><button type="button" data-row="' + d + '" title="Switch the whole day">' + o.short[d] + '</button></th>' + P.map(function (p) {
        if (!has(d, p)) return '<td><span class="c na" title="No period ' + p + ' on ' + o.short[d] + '"></span></td>';
        var no = blocked[d + '-' + p], t = (o.times[d] || {})[p];
        return '<td><button type="button" class="c' + (no ? ' no' : '') + '" data-c="' + d + '-' + p + '" aria-pressed="' + (no ? 'false' : 'true') + '" aria-label="' + o.short[d] + ' period ' + p + (no ? ' not available' : ' available') + '" title="' + o.short[d] + ' P' + p + (t ? ' · ' + t[0] + '–' + t[1] : '') + '">' + (no ? '✕' : '✓') + '</button></td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
  };
  var flip = function (cells) { var anyOn = cells.some(function (k) { return !blocked[k]; }); cells.forEach(function (k) { if (anyOn) blocked[k] = 1; else delete blocked[k]; }); draw(); o.onChange && o.onChange(); };
  el.addEventListener('click', function (e) {
    var c = e.target.closest('[data-c]'), r = e.target.closest('[data-row]'), col = e.target.closest('[data-col]');
    if (c) flip([c.dataset.c]);
    else if (r) flip(P.filter(function (p) { return has(+r.dataset.row, p); }).map(function (p) { return r.dataset.row + '-' + p; }));
    else if (col) flip(o.days.filter(function (d) { return has(d, +col.dataset.col); }).map(function (d) { return d + '-' + col.dataset.col; }));
    var k = c ? c.dataset.c : null; if (k) { var again = el.querySelector('[data-c="' + k + '"]'); if (again) again.focus(); }
  });
  draw();
  return { get: function () { return Object.keys(blocked); }, set: function (list) { blocked = {}; (list || []).forEach(function (k) { blocked[k] = 1; }); draw(); }, count: function () { return Object.keys(blocked).length; } };
};
</script>
