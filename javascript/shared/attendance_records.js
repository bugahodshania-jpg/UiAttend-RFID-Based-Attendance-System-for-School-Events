(function () {
  var dateFilter = document.getElementById('records-date-filter');
  var timeFilter = document.getElementById('records-time-filter');
  var statusFilter = document.getElementById('records-status-filter');
  var userSearch = document.getElementById('records-user-search');
  var clearBtn = document.getElementById('records-clear-filters');
  var table = document.getElementById('attendance-records-table');
  var tbody = table ? table.querySelector('tbody') : null;

  function rows() {
    if (!tbody) return [];
    return Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (row) {
      return !row.getAttribute('data-empty');
    });
  }

  function emptyRow() {
    return tbody ? tbody.querySelector('tr[data-empty="1"]') : null;
  }

  function normalizeTime(value) {
    var raw = String(value || '').trim();
    if (!raw) return '';
    var match = raw.match(/^(\d{1,2}):(\d{2})/);
    if (!match) return '';
    return ('0' + match[1]).slice(-2) + ':' + match[2];
  }

  function applyFilters() {
    var dateValue = dateFilter ? String(dateFilter.value || '').trim() : '';
    var timeValue = timeFilter ? normalizeTime(timeFilter.value) : '';
    var statusValue = statusFilter ? String(statusFilter.value || 'All') : 'All';
    var userValue = userSearch ? String(userSearch.value || '').trim().toLowerCase() : '';
    var visible = 0;
    var dataRows = rows();

    dataRows.forEach(function (row) {
      var dateOk = !dateValue || row.getAttribute('data-date') === dateValue;
      var signInTime = row.getAttribute('data-sign-in-time') || '';
      var signOutTime = row.getAttribute('data-sign-out-time') || '';
      var timeOk = !timeValue || signInTime === timeValue || signOutTime === timeValue;
      var signInStatus = row.getAttribute('data-sign-in-status') || '';
      var signOutStatus = row.getAttribute('data-sign-out-status') || '';
      var statusOk = statusValue === 'All' || signInStatus === statusValue || signOutStatus === statusValue;
      var userId = row.getAttribute('data-user-id') || '';
      var rfid = row.getAttribute('data-rfid') || '';
      var userOk = !userValue || userId.indexOf(userValue) !== -1 || rfid.indexOf(userValue) !== -1;
      var show = dateOk && timeOk && statusOk && userOk;
      row.setAttribute('data-match', show ? '1' : '0');
      if (show) visible += 1;
    });
    applyPage(dataRows);

    var empty = emptyRow();
    if (empty) {
      var hasSourceRows = dataRows.length > 0;
      empty.hidden = hasSourceRows ? visible > 0 : false;
      var emptyCell = empty.querySelector('.empty-state');
      if (emptyCell) {
        emptyCell.textContent = hasSourceRows
          ? 'No attendance records match these filters.'
          : 'No attendance records yet.';
      }
    }
  }

  // ----- Pagination: 10 matching records per page -----
  var perPage = 10;
  var page = 1;
  var pagination = document.getElementById('records-pagination');

  function applyPage(dataRows) {
    var matching = dataRows.filter(function (row) { return row.getAttribute('data-match') === '1'; });
    var totalPages = Math.max(1, Math.ceil(matching.length / perPage));
    if (page > totalPages) page = totalPages;
    var start = (page - 1) * perPage;
    dataRows.forEach(function (row) { row.hidden = true; });
    matching.slice(start, start + perPage).forEach(function (row) { row.hidden = false; });
    renderPagination(matching.length, totalPages, start);
  }

  function renderPagination(total, totalPages, start) {
    if (!pagination) return;
    if (total === 0) { pagination.innerHTML = ''; return; }
    var end = Math.min(start + perPage, total);
    pagination.innerHTML = ''
      + '<div class="pg-row">'
      + '<div class="pg-info">Showing ' + (start + 1) + '–' + end + ' of ' + total + ' record' + (total === 1 ? '' : 's') + '</div>'
      + '<div class="pg-nav">'
      + '<button type="button" class="pg-btn pg-prev" data-dir="-1" aria-label="Previous page"' + (page === 1 ? ' disabled' : '') + '>&#8249;</button>'
      + '<span class="pg-current">' + page + ' / ' + totalPages + '</span>'
      + '<button type="button" class="pg-btn pg-next" data-dir="1" aria-label="Next page"' + (page === totalPages ? ' disabled' : '') + '>&#8250;</button>'
      + '</div></div>';
    pagination.querySelectorAll('.pg-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        page = Math.max(1, Math.min(totalPages, page + (parseInt(btn.getAttribute('data-dir'), 10) || 0)));
        applyPage(rows());
        if (table && table.scrollIntoView) table.scrollIntoView({ block: 'nearest' });
      });
    });
  }

  // Any filter change starts again from the first page.
  function filterFromFirstPage() {
    page = 1;
    applyFilters();
  }

  function clearFilters() {
    if (dateFilter) dateFilter.value = '';
    if (timeFilter) timeFilter.value = '';
    if (statusFilter) statusFilter.value = 'All';
    if (userSearch) userSearch.value = '';
    page = 1;
    applyFilters();
  }

  if (dateFilter) dateFilter.addEventListener('change', filterFromFirstPage);
  if (timeFilter) timeFilter.addEventListener('change', filterFromFirstPage);
  if (statusFilter) statusFilter.addEventListener('change', filterFromFirstPage);
  if (userSearch) userSearch.addEventListener('input', filterFromFirstPage);
  if (clearBtn) clearBtn.addEventListener('click', clearFilters);

  applyFilters();
})();
