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
      row.hidden = !show;
      if (show) visible += 1;
    });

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

  function clearFilters() {
    if (dateFilter) dateFilter.value = '';
    if (timeFilter) timeFilter.value = '';
    if (statusFilter) statusFilter.value = 'All';
    if (userSearch) userSearch.value = '';
    applyFilters();
  }

  if (dateFilter) dateFilter.addEventListener('change', applyFilters);
  if (timeFilter) timeFilter.addEventListener('change', applyFilters);
  if (statusFilter) statusFilter.addEventListener('change', applyFilters);
  if (userSearch) userSearch.addEventListener('input', applyFilters);
  if (clearBtn) clearBtn.addEventListener('click', clearFilters);

  applyFilters();
})();
