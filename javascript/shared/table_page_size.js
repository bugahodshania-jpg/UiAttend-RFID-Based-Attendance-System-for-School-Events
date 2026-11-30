/*
 * Rows-per-page selector for every table ("Show 5 / 10 / 20 / 30 / 50 / All").
 *
 * - Tables that already have a pager call UiPageSize.register(...) instead of using a
 *   fixed perPage; the selector is placed inside their pagination row.
 * - Any other table with more than 5 rows gets a pager automatically (UiPageSize.autoAll).
 * - Only sizes smaller than the table's row count are offered, plus "All (n)".
 * - The choice is remembered per page and table in localStorage.
 */
(function () {
  'use strict';
  if (window.UiPageSize) return;

  var SIZES = [5, 10, 20, 30, 50];
  var ALL = 1000000; // "All": large finite number so (page - 1) * size stays 0, never NaN
  var STORE_PREFIX = 'uiattend.pageSize:';
  var registered = [];

  function storeKey(key) {
    return STORE_PREFIX + location.pathname.replace(/^.*\/views\//, '') + ':' + key;
  }
  function readStored(key) {
    try { return localStorage.getItem(storeKey(key)); } catch (e) { return null; }
  }
  function writeStored(key, value) {
    try { localStorage.setItem(storeKey(key), String(value)); } catch (e) { /* private mode */ }
  }
  function parseSize(raw, fallback) {
    if (raw === 'all') return ALL;
    var n = parseInt(raw, 10);
    return SIZES.indexOf(n) !== -1 ? n : fallback;
  }

  // A placeholder row ("No records found") is a single cell spanning the table.
  function isDataRow(tr) {
    if (tr.hasAttribute('data-empty')) return false;
    if (tr.cells.length === 1 && tr.cells[0].colSpan > 1) return false;
    return true;
  }
  function dataRows(table) {
    if (!table || !table.tBodies.length) return [];
    var rows = [];
    for (var b = 0; b < table.tBodies.length; b++) {
      var list = table.tBodies[b].rows;
      for (var i = 0; i < list.length; i++) if (isDataRow(list[i])) rows.push(list[i]);
    }
    return rows;
  }
  function tableFor(el) {
    for (var node = el.parentElement; node && node !== document.body; node = node.parentElement) {
      var t = node.querySelector('table');
      if (t) return t;
    }
    return null;
  }

  function buildControl(key, current, onPick) {
    var label = document.createElement('label');
    label.className = 'ps-control';
    label.innerHTML = '<span class="ps-label">Show</span><select class="ps-select" aria-label="Rows per page"></select>';
    var select = label.querySelector('select');
    select.addEventListener('change', function () {
      var size = parseSize(select.value, 10);
      writeStored(key, select.value);
      onPick(size);
    });
    return {
      el: label,
      select: select,
      size: current,
      // Rebuild the options for the table's current row count.
      refresh: function (total) {
        var options = SIZES.filter(function (s) { return s < total; });
        label.hidden = options.length === 0; // 5 rows or fewer: nothing to choose
        var html = options.map(function (s) { return '<option value="' + s + '">' + s + '</option>'; }).join('');
        html += '<option value="all">All (' + total + ')</option>';
        if (select.innerHTML !== html) select.innerHTML = html;
        // A size the table can't use (e.g. 50 when there are 30 rows) already shows everything.
        select.value = options.indexOf(this.size) !== -1 ? String(this.size) : 'all';
      }
    };
  }

  // Rows in the current view: the "of N" the pager shows. Rows outside the view (for
  // example staging accounts or rows hidden by a filter) are not counted.
  function viewTotal(paginationEl, table) {
    var info = paginationEl.querySelector('.pg-info');
    var m = info && /of\s+([\d,]+)/.exec(info.textContent);
    return m ? parseInt(m[1].replace(/,/g, ''), 10) : dataRows(table).length;
  }

  function placeIn(paginationEl, control, table) {
    control.refresh(viewTotal(paginationEl, table));
    if (paginationEl.contains(control.el)) return;
    var row = paginationEl.querySelector('.pg-row');
    var nav = row && row.querySelector('.pg-nav');
    if (row && nav) row.insertBefore(control.el, nav);
    else if (row) row.appendChild(control.el);
    else paginationEl.appendChild(control.el);
  }

  /**
   * For tables that already paginate. Returns the page size to start with and calls
   * onChange(newSize) when the user picks another size.
   */
  function register(key, paginationEl, defaultSize, onChange) {
    var start = parseSize(readStored(key), defaultSize);
    if (!paginationEl) return start;
    var table = tableFor(paginationEl);
    if (table) table.setAttribute('data-ps-managed', '1');
    var control = buildControl(key, start, function (size) {
      control.size = size;
      onChange(size);
    });
    var place = function () { placeIn(paginationEl, control, table); };
    // The page script redraws the pager with innerHTML; put the selector back each time.
    new MutationObserver(place).observe(paginationEl, { childList: true });
    place();
    registered.push(paginationEl);
    return start;
  }

  /** Pager for a table that has none. */
  function auto(table, index) {
    if (table.getAttribute('data-ps-managed') || table.getAttribute('data-ps-auto')) return;
    table.setAttribute('data-ps-auto', '1');
    var key = 'auto-' + (table.id || index);
    var size = parseSize(readStored(key), 10);
    var page = 1;
    var anchor = table.closest('.table-wrap, .table-responsive, .org-table-wrap, .table-scroll') || table;
    var pager = document.createElement('div');
    pager.className = 'pagination ps-auto';
    anchor.parentNode.insertBefore(pager, anchor.nextSibling);
    var control = buildControl(key, size, function (s) { size = s; control.size = s; page = 1; render(); });
    var busy = false;

    // Rows another script has hidden (filters) are left alone and not counted.
    function visibleRows() {
      return dataRows(table).filter(function (tr) {
        return !tr.hidden && tr.style.display !== 'none';
      });
    }
    function render() {
      busy = true;
      var all = dataRows(table);
      all.forEach(function (tr) { tr.classList.remove('ps-off'); });
      var rows = visibleRows();
      var total = rows.length;
      var pages = Math.max(1, Math.ceil(total / size));
      if (page > pages) page = pages;
      var from = (page - 1) * size;
      rows.forEach(function (tr, i) { if (i < from || i >= from + size) tr.classList.add('ps-off'); });
      if (total <= SIZES[0]) {
        pager.hidden = true;
      } else {
        pager.hidden = false;
        pager.innerHTML = '<div class="pg-row"><div class="pg-info">Showing ' + (total ? from + 1 : 0) + '–' + Math.min(from + size, total) + ' of ' + total + '</div>'
          + '<div class="pg-nav"><button type="button" class="pg-btn" data-dir="-1" aria-label="Previous page"' + (page === 1 ? ' disabled' : '') + '>&#8249;</button>'
          + '<span class="pg-current">' + page + ' / ' + pages + '</span>'
          + '<button type="button" class="pg-btn" data-dir="1" aria-label="Next page"' + (page === pages ? ' disabled' : '') + '>&#8250;</button></div></div>';
        placeIn(pager, control, table);
      }
      busy = false;
    }
    pager.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('.pg-btn') : null;
      if (!btn || btn.disabled) return;
      page += parseInt(btn.getAttribute('data-dir'), 10) || 0;
      render();
    });
    // Re-page when rows are added/removed or another script filters them.
    var timer = null;
    new MutationObserver(function () {
      if (busy) return;
      clearTimeout(timer);
      timer = setTimeout(function () { page = 1; render(); }, 30);
    }).observe(table, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'hidden'] });
    render();
  }

  function autoAll() {
    var tables = document.querySelectorAll('table');
    for (var i = 0; i < tables.length; i++) {
      var t = tables[i];
      // Skip tables inside dialogs/modals and tables that page themselves.
      if (t.closest('[role="dialog"], .modal, .confirm-overlay, .modal-overlay, dialog, .att-status-panel')) continue;
      if (t.getAttribute('data-ps-managed') || t.getAttribute('data-no-paging') !== null) continue;
      var near = t.parentElement && t.parentElement.parentElement;
      if (near && near.querySelector('.pagination:not(.ps-auto)')) continue;
      auto(t, i);
    }
  }

  var css = document.createElement('style');
  css.textContent = ''
    + 'tr.ps-off{display:none !important}'
    + '.ps-control{display:inline-flex;align-items:center;gap:6px;margin-left:auto;margin-right:12px;font-size:.8rem;color:#64748b;white-space:nowrap}'
    + '.ps-control[hidden]{display:none}'
    + '.ps-select{font:inherit;font-size:.8rem;color:#0f172a;padding:4px 8px;border:1px solid #e2e8f0;border-radius:2px;background:#fff;cursor:pointer}'
    + '.ps-select:focus-visible{outline:2px solid #2563eb;outline-offset:1px}'
    + '.ps-auto{margin-top:12px}'
    + '.ps-auto .pg-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}'
    + '.ps-auto .pg-info{font-size:.8rem;color:#64748b}'
    + '.ps-auto .pg-nav{display:flex;align-items:center;gap:8px}'
    + '.ps-auto .pg-btn{min-width:30px;height:30px;border:1px solid #e2e8f0;background:#fff;border-radius:2px;cursor:pointer;font-size:1rem;color:#334155}'
    + '.ps-auto .pg-btn:disabled{opacity:.4;cursor:default}'
    + '.ps-auto .pg-current{font-size:.8rem;color:#334155;min-width:48px;text-align:center}';
  (document.head || document.documentElement).appendChild(css);

  window.UiPageSize = { register: register, autoAll: autoAll, ALL: ALL };

  // Let the page scripts register their pagers first, then page the rest.
  function start() { setTimeout(autoAll, 0); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
