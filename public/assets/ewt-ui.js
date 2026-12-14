/*!
 * Elexirweb UI v1.0 — notify, alert/confirm/prompt, inline alerts, DataTable
 * No dependencies. Load ewt-ui.css too. Global: window.EwtUI
 *
 *   EwtUI.notify.success('Saved!')
 *   EwtUI.confirm({ title: 'Delete?', text: 'This cannot be undone.', danger: true }).then(ok => …)
 *   const dt = new EwtUI.DataTable('#el', { columns: […], data: […] })
 */
(function (global) {
  'use strict';

  /* ---------------- helpers ---------------- */
  var P = {
    success: '<path d="M5 12l5 5 9-10"/>',
    error: '<path d="M18 6L6 18M6 6l12 12"/>',
    warning: '<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    question: '<circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
    close: '<path d="M18 6L6 18M6 6l12 12"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
    download: '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
    print: '<path d="M6 9V2h12v7"/><rect x="6" y="14" width="12" height="8" rx="1"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>',
    left: '<path d="M15 18l-6-6 6-6"/>',
    right: '<path d="M9 18l6-6-6-6"/>',
    inbox: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/>'
  };
  function svg(name, size) {
    var s = size || 20;
    return '<svg viewBox="0 0 24 24" width="' + s + '" height="' + s + '" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (P[name] || P.info) + '</svg>';
  }
  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function assign(t) { for (var i = 1; i < arguments.length; i++) { var s = arguments[i]; if (s) for (var k in s) if (Object.prototype.hasOwnProperty.call(s, k)) t[k] = s[k]; } return t; }
  var uid = 0;

  /* =========================================================
     NOTIFY — toast messages
     ========================================================= */
  var notifyDefaults = { position: 'top-right', duration: 4000, max: 5, closable: true };
  var stacks = {};
  function stack(pos) {
    if (!stacks[pos] || !document.body.contains(stacks[pos])) {
      var d = document.createElement('div');
      d.className = 'ewt-toasts ewt-' + pos;
      d.setAttribute('aria-live', 'polite');
      document.body.appendChild(d);
      stacks[pos] = d;
    }
    return stacks[pos];
  }

  function notify(message, opts) {
    if (message && typeof message === 'object') { opts = message; message = opts.message; }
    var o = assign({ type: 'info' }, notifyDefaults, opts);
    var el = document.createElement('div');
    el.className = 'ewt-toast ewt-' + o.type;
    el.setAttribute('role', o.type === 'error' ? 'alert' : 'status');
    el.innerHTML =
      '<span class="ewt-toast-ic">' + svg(o.type === 'question' ? 'question' : o.type) + '</span>' +
      '<div class="ewt-toast-body">' + (o.title ? '<b>' + esc(o.title) + '</b>' : '') + '<span>' + (o.html ? message : esc(message)) + '</span>' +
      (o.action ? '<button type="button" class="ewt-toast-action">' + esc(o.action.label) + '</button>' : '') + '</div>' +
      (o.closable ? '<button type="button" class="ewt-toast-x" aria-label="Dismiss">' + svg('close', 14) + '</button>' : '') +
      (o.duration ? '<i class="ewt-toast-bar"></i>' : '');

    var s = stack(o.position);
    if (o.position.indexOf('bottom') === 0) s.appendChild(el); else s.insertBefore(el, s.firstChild);
    var all = s.querySelectorAll('.ewt-toast:not(.ewt-out)');
    if (all.length > o.max) { var oldest = o.position.indexOf('bottom') === 0 ? all[0] : all[all.length - 1]; if (oldest._close) oldest._close(); }

    var remaining = o.duration, started = 0, timer = null, closed = false;
    var bar = el.querySelector('.ewt-toast-bar');
    function close() {
      if (closed) return; closed = true;
      clearTimeout(timer);
      el.classList.add('ewt-out');
      setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 260);
      if (typeof o.onClose === 'function') o.onClose();
    }
    function run() {
      if (!o.duration || closed) return;
      started = Date.now();
      timer = setTimeout(close, remaining);
      if (bar) {
        bar.style.transition = 'none';
        bar.style.transform = 'scaleX(' + (remaining / o.duration) + ')';
        void bar.offsetWidth;
        bar.style.transition = 'transform ' + remaining + 'ms linear';
        bar.style.transform = 'scaleX(0)';
      }
    }
    function pause() {
      if (!o.duration || closed) return;
      clearTimeout(timer);
      remaining = Math.max(400, remaining - (Date.now() - started));
      if (bar) { bar.style.transition = 'none'; bar.style.transform = 'scaleX(' + (remaining / o.duration) + ')'; }
    }
    el._close = close;
    el.addEventListener('mouseenter', pause);
    el.addEventListener('mouseleave', run);
    el.addEventListener('focusin', pause);
    el.addEventListener('focusout', run);
    var x = el.querySelector('.ewt-toast-x'); if (x) x.addEventListener('click', close);
    var a = el.querySelector('.ewt-toast-action');
    if (a) a.addEventListener('click', function () { if (typeof o.action.onClick === 'function') o.action.onClick(); close(); });
    requestAnimationFrame(run);
    return { el: el, close: close };
  }
  ['success', 'error', 'warning', 'info'].forEach(function (t) {
    notify[t] = function (m, o) { return notify(m, assign({ type: t }, o)); };
  });
  notify.config = function (o) { assign(notifyDefaults, o); };
  notify.clear = function () {
    Object.keys(stacks).forEach(function (k) { stacks[k].querySelectorAll('.ewt-toast').forEach(function (t) { if (t._close) t._close(); }); });
  };

  /* =========================================================
     DIALOGS — alert, confirm, prompt (Promise-based)
     ========================================================= */
  function norm(o) { return typeof o === 'string' ? { title: o } : (o || {}); }

  function dialog(opts) {
    return new Promise(function (resolve) {
      var o = assign({ type: 'info', title: '', text: '', confirmText: 'OK', cancelText: 'Cancel', showCancel: false, danger: false, backdropClose: true }, opts);
      var id = 'ewtd' + (++uid);
      var prev = document.activeElement;
      var bd = document.createElement('div');
      bd.className = 'ewt-dialog-backdrop';
      var input = '';
      if (o.input) {
        var tag = o.multiline ? 'textarea' : 'input';
        input = '<' + tag + ' class="ewt-input" id="' + id + 'i" aria-label="' + esc(o.inputLabel || o.title) + '" placeholder="' + esc(o.placeholder || '') + '"' +
          (o.multiline ? '>' + esc(o.value || '') + '</textarea>' : ' type="' + esc(o.inputType || 'text') + '" value="' + esc(o.value || '') + '">') +
          '<small class="ewt-dialog-err" id="' + id + 'e" aria-live="polite"></small>';
      }
      bd.innerHTML =
        '<div class="ewt-dialog ewt-' + o.type + '" role="' + (o.showCancel ? 'alertdialog' : 'dialog') + '" aria-modal="true" aria-labelledby="' + id + 't"' + (o.text ? ' aria-describedby="' + id + 'd"' : '') + '>' +
          '<span class="ewt-dialog-ic">' + svg(o.type, 34) + '</span>' +
          '<h2 id="' + id + 't">' + esc(o.title) + '</h2>' +
          (o.text ? '<p id="' + id + 'd">' + (o.html ? o.text : esc(o.text)) + '</p>' : '') +
          input +
          '<div class="ewt-dialog-actions">' +
            (o.showCancel ? '<button type="button" class="ewt-btn ewt-btn-ghost" data-r="0">' + esc(o.cancelText) + '</button>' : '') +
            '<button type="button" class="ewt-btn ' + (o.danger ? 'ewt-btn-danger' : 'ewt-btn-primary') + '" data-r="1">' + esc(o.confirmText) + '</button>' +
          '</div>' +
        '</div>';
      document.body.appendChild(bd);
      var box = bd.querySelector('.ewt-dialog');
      var field = bd.querySelector('.ewt-input');
      var err = bd.querySelector('.ewt-dialog-err');
      var done = false;

      function finish(v) {
        if (done) return; done = true;
        document.removeEventListener('keydown', onKey, true);
        bd.classList.add('ewt-out');
        setTimeout(function () { if (bd.parentNode) bd.parentNode.removeChild(bd); }, 180);
        if (prev && prev.focus) try { prev.focus(); } catch (e) {}
        resolve(v);
      }
      function cancel() { finish(o.input ? null : false); }
      function ok() {
        if (o.input) {
          var v = field.value.trim();
          var msg = '';
          if (o.required && !v) msg = o.requiredText || 'This field is required.';
          else if (typeof o.validate === 'function') msg = o.validate(v) || '';
          if (msg) { field.classList.add('ewt-invalid'); field.setAttribute('aria-invalid', 'true'); err.textContent = msg; field.focus(); return; }
          return finish(v);
        }
        finish(o.showCancel ? true : undefined);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); cancel(); }
        else if (e.key === 'Enter' && field && e.target === field && !o.multiline) { e.preventDefault(); ok(); }
        else if (e.key === 'Tab') {
          var f = box.querySelectorAll('button, input, textarea');
          var first = f[0], last = f[f.length - 1];
          if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
          else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
      }
      document.addEventListener('keydown', onKey, true);
      bd.addEventListener('click', function (e) {
        var b = e.target.closest('[data-r]');
        if (b) return b.dataset.r === '1' ? ok() : cancel();
        if (e.target === bd && o.backdropClose) cancel();
      });
      if (field) field.addEventListener('input', function () { field.classList.remove('ewt-invalid'); field.removeAttribute('aria-invalid'); err.textContent = ''; });
      setTimeout(function () {
        if (field) { field.focus(); if (field.select) field.select(); }
        else (o.danger ? bd.querySelector('[data-r="0"]') : bd.querySelector('[data-r="1"]')).focus();
      }, 30);
    });
  }
  function alertD(o) { o = norm(o); return dialog(assign({ type: 'info', confirmText: 'OK' }, o, { showCancel: false })); }
  function confirmD(o) { o = norm(o); return dialog(assign({ type: o.danger ? 'error' : 'warning', confirmText: 'Yes, continue', cancelText: 'Cancel' }, o, { showCancel: true })); }
  function promptD(o) { o = norm(o); return dialog(assign({ type: 'question', confirmText: 'Submit', cancelText: 'Cancel' }, o, { showCancel: true, input: true })); }

  /* Inline alerts: any [data-ewt-dismiss] inside .ewt-alert closes it */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-ewt-dismiss]');
    if (!b) return;
    var a = b.closest('.ewt-alert');
    if (a) { a.classList.add('ewt-out'); setTimeout(function () { if (a.parentNode) a.parentNode.removeChild(a); }, 200); }
  });
  function alertBanner(type, html, opts) {
    var o = assign({ title: '', dismissible: true }, opts);
    var d = document.createElement('div');
    d.className = 'ewt-alert ewt-' + type;
    d.setAttribute('role', type === 'error' || type === 'warning' ? 'alert' : 'status');
    d.innerHTML = svg(type) + '<div class="ewt-alert-body">' + (o.title ? '<b>' + esc(o.title) + '</b> ' : '') + html + '</div>' +
      (o.dismissible ? '<button type="button" data-ewt-dismiss aria-label="Dismiss">' + svg('close', 14) + '</button>' : '');
    return d;
  }

  /* =========================================================
     DATATABLE
     ========================================================= */
  function DataTable(target, options) {
    if (!(this instanceof DataTable)) return new DataTable(target, options);
    this.el = typeof target === 'string' ? document.querySelector(target) : target;
    if (!this.el) throw new Error('EwtUI.DataTable: element not found');
    this.o = assign({
      data: [], columns: [], pageSize: 10, pageSizes: [5, 10, 25, 50], paging: true,
      search: true, searchPlaceholder: 'Search…', exportable: true, printable: true,
      selectable: false, selectionActions: null, responsive: true, compact: false,
      emptyText: 'No records found', title: '', filename: 'export', toolbar: null,
      onRowClick: null, sort: null,
      server: null   // { url: '/list', params: function () { return { status: 'Paid' }; } } → GET url?page&size&q&sort&dir&… returns { rows: [], total: n }
    }, options);
    this.data = this.o.data.slice();
    this.q = ''; this.page = 1; this.size = this.o.pageSize;
    this.sortKey = this.o.sort ? this.o.sort.key : null;
    this.sortDir = this.o.sort && this.o.sort.dir === 'desc' ? -1 : 1;
    this.filterFn = null; this.selected = []; this.events = {};
    this.id = 'ewtdt' + (++uid);
    this._seq = 0; this._loadedKey = null; this._serverRows = null; this._serverTotal = 0;
    this._build();
    this.render();
  }

  DataTable.prototype._build = function () {
    var o = this.o, self = this;
    this.el.classList.add('ewt-dt');
    if (o.responsive) this.el.classList.add('ewt-responsive');
    if (o.compact) this.el.classList.add('ewt-compact');
    var sortable = o.columns.filter(function (c) { return c.sortable !== false && c.key; });
    this.el.innerHTML =
      '<div class="ewt-dt-toolbar">' +
        (o.search ? '<label class="ewt-dt-search">' + svg('search', 18) + '<input type="search" placeholder="' + esc(o.searchPlaceholder) + '" aria-label="' + esc(o.searchPlaceholder) + '" aria-controls="' + this.id + '"></label>' : '') +
        '<div class="ewt-dt-slot"></div>' +
        (sortable.length ? '<label class="ewt-dt-msort">Sort<select aria-label="Sort by"><option value="">Default</option>' + sortable.map(function (c) {
          return '<option value="' + esc(c.key) + ':1">' + esc(c.label) + ' ↑</option><option value="' + esc(c.key) + ':-1">' + esc(c.label) + ' ↓</option>';
        }).join('') + '</select></label>' : '') +
        '<div class="ewt-dt-tools">' +
          (o.exportable ? '<button type="button" class="ewt-dt-tool" data-act="csv">' + svg('download', 16) + 'CSV</button>' : '') +
          (o.printable ? '<button type="button" class="ewt-dt-tool" data-act="print">' + svg('print', 16) + 'Print</button>' : '') +
        '</div>' +
      '</div>' +
      (o.selectable ? '<div class="ewt-dt-selbar" hidden><span class="ewt-dt-selcount"></span><div class="ewt-dt-selactions"></div></div>' : '') +
      '<div class="ewt-dt-scroll"><table class="ewt-dt-table" id="' + this.id + '">' + (o.title ? '<caption style="position:absolute;left:-9999px">' + esc(o.title) + '</caption>' : '') + '<thead></thead><tbody></tbody></table></div>' +
      (o.paging ? '<div class="ewt-dt-foot"><div class="ewt-dt-info" aria-live="polite"></div>' +
        '<label class="ewt-dt-size">Rows<select aria-label="Rows per page">' + o.pageSizes.map(function (n) { return '<option' + (n === self.size ? ' selected' : '') + '>' + n + '</option>'; }).join('') + '</select></label>' +
        '<nav class="ewt-dt-pages" aria-label="Table pages"></nav></div>' : '<div class="ewt-dt-foot"><div class="ewt-dt-info" aria-live="polite"></div></div>');

    this.tbody = this.el.querySelector('tbody');
    this.thead = this.el.querySelector('thead');
    var slot = this.el.querySelector('.ewt-dt-slot');
    if (o.toolbar) { if (typeof o.toolbar === 'string') slot.innerHTML = o.toolbar; else slot.appendChild(o.toolbar); }
    this.slot = slot;

    // header
    var h = '<tr>' + (o.selectable ? '<th class="ewt-chk"><span><input type="checkbox" aria-label="Select all rows on this page"></span></th>' : '');
    o.columns.forEach(function (c, i) {
      var cls = [c.align === 'right' || c.type === 'number' ? 'ewt-num' : '', c.className || ''].join(' ').trim();
      var can = c.sortable !== false && c.key;
      h += '<th scope="col"' + (cls ? ' class="' + cls + '"' : '') + (c.width ? ' style="width:' + c.width + '"' : '') + ' data-ci="' + i + '">' +
        (can ? '<button type="button" class="ewt-dt-sort" data-key="' + esc(c.key) + '">' + esc(c.label) + '<span class="ewt-dt-arrows" aria-hidden="true"><i></i><i></i></span></button>' : '<span>' + esc(c.label || '') + '</span>') + '</th>';
    });
    this.thead.innerHTML = h + '</tr>';

    // events
    var input = this.el.querySelector('.ewt-dt-search input'), t;
    if (input) input.addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { self.search(input.value); }, o.server ? 350 : 150); });
    this.thead.addEventListener('click', function (e) {
      var b = e.target.closest('.ewt-dt-sort'); if (!b) return;
      var k = b.dataset.key;
      if (self.sortKey === k) { if (self.sortDir === 1) self.sortDir = -1; else { self.sortKey = null; self.sortDir = 1; } }
      else { self.sortKey = k; self.sortDir = 1; }
      self.page = 1; self.render(); self._emit('sort', { key: self.sortKey, dir: self.sortDir });
    });
    var ms = this.el.querySelector('.ewt-dt-msort select');
    if (ms) ms.addEventListener('change', function () { var v = ms.value.split(':'); self.sort(v[0] || null, +v[1] === -1 ? 'desc' : 'asc'); });
    var size = this.el.querySelector('.ewt-dt-size select');
    if (size) size.addEventListener('change', function () { self.size = +size.value; self.page = 1; self.render(); });
    var pages = this.el.querySelector('.ewt-dt-pages');
    if (pages) pages.addEventListener('click', function (e) { var b = e.target.closest('button[data-p]'); if (b && !b.disabled) { self.goTo(+b.dataset.p); } });
    this.el.querySelector('.ewt-dt-tools').addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]'); if (!b) return;
      if (b.dataset.act === 'csv') self.exportCSV(); else self.print();
    });
    if (o.selectable) {
      this.thead.addEventListener('change', function (e) {
        if (e.target.type !== 'checkbox') return;
        var on = e.target.checked;
        self._pageRows.forEach(function (r) { var i = self.selected.indexOf(r); if (on && i < 0) self.selected.push(r); if (!on && i > -1) self.selected.splice(i, 1); });
        self.render(); self._emit('select', self.getSelected());
      });
    }
    this.tbody.addEventListener('change', function (e) {
      if (!e.target.matches('input[data-sel]')) return;
      var r = self._pageRows[+e.target.dataset.sel], i = self.selected.indexOf(r);
      if (e.target.checked && i < 0) self.selected.push(r); if (!e.target.checked && i > -1) self.selected.splice(i, 1);
      self.render(); self._emit('select', self.getSelected());
    });
    this.tbody.addEventListener('click', function (e) {
      var tr = e.target.closest('tr[data-r]'); if (!tr) return;
      var row = self._pageRows[+tr.dataset.r];
      var act = e.target.closest('[data-action]');
      if (act) { self._emit('action', { action: act.dataset.action, row: row, el: act, event: e }); return; }
      if (o.onRowClick && !e.target.closest('a,button,input,select,label,textarea')) o.onRowClick(row, e);
    });
    if (o.selectable && o.selectionActions) {
      var sa = this.el.querySelector('.ewt-dt-selactions');
      o.selectionActions.forEach(function (a) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'ewt-btn ewt-btn-sm ' + (a.danger ? 'ewt-btn-danger' : 'ewt-btn-ghost'); b.textContent = a.label;
        b.addEventListener('click', function () { a.onClick(self.getSelected(), self); });
        sa.appendChild(b);
      });
    }
  };

  DataTable.prototype._val = function (row, c) { return typeof c.value === 'function' ? c.value(row) : row[c.key]; };
  DataTable.prototype._cmp = function (a, b, c) {
    var x = this._val(a, c), y = this._val(b, c);
    if (c.type === 'date') { x = Date.parse(x) || 0; y = Date.parse(y) || 0; }
    if (x == null) x = ''; if (y == null) y = '';
    if (typeof x === 'number' && typeof y === 'number') return x - y;
    return String(x).localeCompare(String(y), undefined, { numeric: true, sensitivity: 'base' });
  };
  DataTable.prototype._params = function (extra) {
    var o = this.o, p = assign({ page: this.page, size: this.size, q: this.q, sort: this.sortKey || '', dir: this.sortDir === -1 ? 'desc' : 'asc' }, o.server.params ? o.server.params() : {}, extra || {});
    return Object.keys(p).filter(function (k) { return p[k] !== '' && p[k] != null; }).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(p[k]); }).join('&');
  };
  DataTable.prototype._url = function (extra) { var u = this.o.server.url; return u + (u.indexOf('?') > -1 ? '&' : '?') + this._params(extra); };
  DataTable.prototype._load = function (key) {
    var self = this, seq = ++this._seq;
    this.el.classList.add('ewt-loading'); this.el.setAttribute('aria-busy', 'true');
    fetch(this._url(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (d) { if (seq !== self._seq) return; self._serverRows = d.rows || []; self._serverTotal = +d.total || 0; self._error = false; done(); })
      .catch(function () { if (seq !== self._seq) return; self._serverRows = []; self._serverTotal = 0; self._error = true; done(); });
    function done() { self._loadedKey = key; self.selected = []; self.el.classList.remove('ewt-loading'); self.el.removeAttribute('aria-busy'); self.render(); self._emit('load', { total: self._serverTotal }); }
  };
  /** Server mode: fetch again (e.g. after a filter outside the table changed) */
  DataTable.prototype.reload = function (resetPage) { if (resetPage !== false) this.page = 1; this._loadedKey = null; return this.render(); };
  DataTable.prototype.rows = function () {
    if (this.o.server) return this._serverRows || [];
    var self = this, o = this.o, q = this.q.toLowerCase();
    var r = this.data.filter(function (row) {
      if (self.filterFn && !self.filterFn(row)) return false;
      if (!q) return true;
      return o.columns.some(function (c) {
        if (c.searchable === false || (!c.key && !c.value && !c.searchText)) return false;
        var v = typeof c.searchText === 'function' ? c.searchText(row) : self._val(row, c);
        return String(v == null ? '' : v).toLowerCase().indexOf(q) > -1;
      });
    });
    if (this.sortKey) {
      var col = o.columns.filter(function (c) { return c.key === self.sortKey; })[0];
      if (col) r = r.map(function (x, i) { return [x, i]; }).sort(function (a, b) { return self._cmp(a[0], b[0], col) * self.sortDir || a[1] - b[1]; }).map(function (x) { return x[0]; });
    }
    return r;
  };

  DataTable.prototype.render = function () {
    var self = this, o = this.o;
    if (o.server) {
      var key = this._params();
      if (key !== this._loadedKey) {
        if (this._serverRows === null) this.tbody.innerHTML = '<tr class="ewt-dt-empty"><td colspan="' + (o.columns.length + (o.selectable ? 1 : 0)) + '">Loading…</td></tr>';
        this._load(key);
        return this;
      }
    }
    var all = this.rows(), total = o.server ? this._serverTotal : all.length;
    var pages = o.paging ? Math.max(1, Math.ceil(total / this.size)) : 1;
    if (this.page > pages) { this.page = pages; if (o.server) return this.render(); }
    var start = o.paging ? (this.page - 1) * this.size : 0;
    var rows = o.server ? all : (o.paging ? all.slice(start, start + this.size) : all);
    this._pageRows = rows; this._filtered = all;

    // header sort state
    this.thead.querySelectorAll('th').forEach(function (th) {
      var b = th.querySelector('.ewt-dt-sort');
      if (!b) return;
      if (b.dataset.key === self.sortKey) th.setAttribute('aria-sort', self.sortDir === 1 ? 'ascending' : 'descending'); else th.removeAttribute('aria-sort');
    });
    var ms = this.el.querySelector('.ewt-dt-msort select');
    if (ms) ms.value = this.sortKey ? this.sortKey + ':' + this.sortDir : '';

    var colspan = o.columns.length + (o.selectable ? 1 : 0);
    if (!rows.length) {
      this.tbody.innerHTML = '<tr class="ewt-dt-empty"><td colspan="' + colspan + '">' + svg('inbox', 34) + esc(this._error ? 'Could not load the list. Check your connection and try again.' : this.q ? 'No results for “' + this.q + '”' : o.emptyText) + '</td></tr>';
    } else {
      this.tbody.innerHTML = rows.map(function (row, ri) {
        var sel = self.selected.indexOf(row) > -1;
        var cls = (sel ? 'ewt-selected ' : '') + (o.onRowClick ? 'ewt-clickable' : '');
        var h = '<tr data-r="' + ri + '"' + (cls.trim() ? ' class="' + cls.trim() + '"' : '') + '>';
        if (o.selectable) h += '<td class="ewt-chk"><input type="checkbox" data-sel="' + ri + '"' + (sel ? ' checked' : '') + ' aria-label="Select row"></td>';
        o.columns.forEach(function (c, ci) {
          var v = self._val(row, c);
          var content = typeof c.render === 'function' ? c.render(row, v) : esc(v);
          var classes = [c.align === 'right' || c.type === 'number' ? 'ewt-num' : '', c.primary || (ci === 0 && c.primary !== false && !c.actions) ? 'ewt-primary' : '', c.actions ? 'ewt-actions' : '', c.hideOnMobile ? 'ewt-hide-sm' : '', c.className || ''].join(' ').replace(/\s+/g, ' ').trim();
          h += '<td data-label="' + esc(c.label || '') + '"' + (classes ? ' class="' + classes + '"' : '') + '>' + content + '</td>';
        });
        return h + '</tr>';
      }).join('');
    }

    // header checkbox
    if (o.selectable) {
      var hc = this.thead.querySelector('input[type=checkbox]');
      var onPage = rows.filter(function (r) { return self.selected.indexOf(r) > -1; }).length;
      hc.checked = rows.length > 0 && onPage === rows.length;
      hc.indeterminate = onPage > 0 && onPage < rows.length;
      var bar = this.el.querySelector('.ewt-dt-selbar');
      bar.hidden = !this.selected.length;
      this.el.querySelector('.ewt-dt-selcount').textContent = this.selected.length + (this.selected.length === 1 ? ' row selected' : ' rows selected');
    }

    // info + pages
    var info = this.el.querySelector('.ewt-dt-info');
    var filteredNote = !o.server && total !== this.data.length ? ' (filtered from ' + this.data.length + ')' : '';
    info.textContent = total ? (o.paging ? 'Showing ' + (start + 1).toLocaleString('en-IN') + '–' + (start + rows.length).toLocaleString('en-IN') + ' of ' + total.toLocaleString('en-IN') : total + (total === 1 ? ' record' : ' records')) + filteredNote : '0 records' + filteredNote;
    var nav = this.el.querySelector('.ewt-dt-pages');
    if (nav) {
      var p = this.page, list = [];
      for (var i = 1; i <= pages; i++) { if (i === 1 || i === pages || Math.abs(i - p) <= 1) list.push(i); else if (list[list.length - 1] !== '…') list.push('…'); }
      nav.innerHTML = '<button type="button" data-p="' + (p - 1) + '"' + (p <= 1 ? ' disabled' : '') + ' aria-label="Previous page">' + svg('left', 16) + '</button>' +
        list.map(function (n) { return n === '…' ? '<span class="ewt-gap">…</span>' : '<button type="button" data-p="' + n + '"' + (n === p ? ' aria-current="page"' : '') + ' aria-label="Page ' + n + '">' + n + '</button>'; }).join('') +
        '<button type="button" data-p="' + (p + 1) + '"' + (p >= pages ? ' disabled' : '') + ' aria-label="Next page">' + svg('right', 16) + '</button>';
    }
    this._emit('render', { rows: rows, total: total, page: this.page, pages: pages });
    return this;
  };

  DataTable.prototype.search = function (q) { this.q = String(q || '').trim(); this.page = 1; var i = this.el.querySelector('.ewt-dt-search input'); if (i && i.value !== q) i.value = q || ''; return this.render(); };
  DataTable.prototype.sort = function (key, dir) { this.sortKey = key || null; this.sortDir = dir === 'desc' ? -1 : 1; this.page = 1; return this.render(); };
  DataTable.prototype.setFilter = function (fn) { this.filterFn = typeof fn === 'function' ? fn : null; this.page = 1; return this.render(); };
  DataTable.prototype.goTo = function (n) { this.page = Math.max(1, n); this.render(); var top = this.el.getBoundingClientRect().top; if (top < 0) this.el.scrollIntoView({ behavior: 'smooth', block: 'start' }); return this; };
  DataTable.prototype.setData = function (d) { this.data = d.slice(); this.selected = []; return this.render(); };
  DataTable.prototype.addRow = function (row, atEnd) { if (atEnd) this.data.push(row); else this.data.unshift(row); return this.render(); };
  DataTable.prototype.updateRow = function (row, changes) { assign(row, changes); return this.render(); };
  DataTable.prototype.removeRows = function (rows) {
    var self = this; rows = [].concat(rows);
    this.data = this.data.filter(function (r) { return rows.indexOf(r) < 0; });
    this.selected = this.selected.filter(function (r) { return rows.indexOf(r) < 0; });
    return this.render();
  };
  DataTable.prototype.getSelected = function () { return this.selected.slice(); };
  DataTable.prototype.clearSelection = function () { this.selected = []; return this.render(); };
  DataTable.prototype.getRows = function () { return this._filtered ? this._filtered.slice() : this.rows(); };
  DataTable.prototype.on = function (ev, fn) { (this.events[ev] = this.events[ev] || []).push(fn); return this; };
  DataTable.prototype._emit = function (ev, d) { (this.events[ev] || []).forEach(function (f) { f(d); }); };

  DataTable.prototype._exportCols = function () { return this.o.columns.filter(function (c) { return c.export !== false && (c.key || c.value || c.exportValue); }); };
  DataTable.prototype._exportVal = function (row, c) { var v = typeof c.exportValue === 'function' ? c.exportValue(row) : this._val(row, c); return v == null ? '' : v; };
  DataTable.prototype.exportCSV = function (filename) {
    if (this.o.server) { location.href = this._url({ export: 'csv', page: '', size: '' }); this._emit('export', { rows: this._serverTotal }); return this; }
    var self = this, cols = this._exportCols(), rows = this.getRows();
    var q = function (v) { v = String(v); return /[",\n;]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
    var csv = [cols.map(function (c) { return q(c.label || c.key); }).join(',')].concat(rows.map(function (r) { return cols.map(function (c) { return q(self._exportVal(r, c)); }).join(','); })).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
    a.download = (filename || this.o.filename) + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    this._emit('export', { rows: rows.length });
    return this;
  };
  DataTable.prototype.print = function () {
    var self = this, cols = this._exportCols(), rows = this.getRows();
    var html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + esc(this.o.title || 'Print') + '</title><style>body{font-family:Arial,sans-serif;color:#1D1A14;margin:24px}h1{font-size:18px;color:#7A4F00;margin:0 0 4px}p{margin:0 0 16px;color:#777;font-size:12px}table{width:100%;border-collapse:collapse;font-size:12px}th{text-align:left;background:#FFF5E2;padding:8px;border-bottom:2px solid #F0E3CB}td{padding:8px;border-bottom:1px solid #eee}</style></head><body>' +
      '<h1>' + esc(this.o.title || 'Report') + '</h1><p>Elexirweb Tech · ' + rows.length + ' records · printed ' + new Date().toLocaleString() + '</p>' +
      '<table><thead><tr>' + cols.map(function (c) { return '<th>' + esc(c.label) + '</th>'; }).join('') + '</tr></thead><tbody>' +
      rows.map(function (r) { return '<tr>' + cols.map(function (c) { return '<td>' + esc(self._exportVal(r, c)) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></body></html>';
    var f = document.createElement('iframe');
    f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
    document.body.appendChild(f);
    var d = f.contentWindow.document; d.open(); d.write(html); d.close();
    setTimeout(function () { f.contentWindow.focus(); f.contentWindow.print(); setTimeout(function () { f.remove(); }, 1000); }, 200);
    return this;
  };

  global.EwtUI = {
    version: '1.0.0',
    notify: notify,
    alert: alertD,
    confirm: confirmD,
    prompt: promptD,
    dialog: dialog,
    banner: alertBanner,
    DataTable: DataTable,
    escape: esc
  };
})(window);
