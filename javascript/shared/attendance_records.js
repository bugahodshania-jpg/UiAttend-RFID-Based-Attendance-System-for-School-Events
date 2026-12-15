(function () {
  var eventFilter = document.getElementById('records-event-filter');
  var dateFilter = document.getElementById('records-date-filter');
  var timeFilter = document.getElementById('records-time-filter');
  var statusFilter = document.getElementById('records-status-filter');
  var userSearch = document.getElementById('records-user-search');
  var clearBtn = document.getElementById('records-clear-filters');
  var tabBar = document.querySelector('.records-tabs');
  var tabButtons = tabBar ? Array.prototype.slice.call(tabBar.querySelectorAll('[data-records-tab]')) : [];
  var todayDate = tabBar ? tabBar.getAttribute('data-today') || '' : '';
  var activeTab = tabBar ? 'today' : 'all';
  var dateField = document.querySelector('.records-date-field');
  var table = document.getElementById('attendance-records-table');
  var tbody = table ? table.querySelector('tbody') : null;
  var pagination = document.getElementById('records-pagination');
  var currentPage = 1;
  var perPage = window.UiPageSize ? UiPageSize.register('records-pagination', pagination, 10, function (size) { perPage = size; currentPage = 1; applyFilters(); }) : 10;
  var liveModal = document.getElementById('live-scan-modal');
  var openLive = document.getElementById('open-live-scan');
  var closeLive = document.getElementById('live-scan-close');
  var liveIdInput = document.getElementById('live-school-id');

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

  function renderPagination(total) {
    if (!pagination) return;
    var totalPages = Math.max(1, Math.ceil(total / perPage));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * perPage;
    var end = Math.min(start + perPage, total);
    pagination.innerHTML = ''
      + '<div class="pg-row">'
      + '<div class="pg-info">Showing ' + (total > 0 ? (start + 1) : 0) + '–' + end + ' of ' + total + ' records</div>'
      + '<div class="pg-nav">'
      + '<button type="button" class="pg-btn pg-prev" data-dir="-1"' + (currentPage === 1 ? ' disabled' : '') + '>&#8249;</button>'
      + '<span class="pg-current">' + currentPage + ' / ' + totalPages + '</span>'
      + '<button type="button" class="pg-btn pg-next" data-dir="1"' + (currentPage === totalPages ? ' disabled' : '') + '>&#8250;</button>'
      + '</div></div>';
    pagination.querySelectorAll('.pg-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dir = parseInt(btn.getAttribute('data-dir'), 10) || 0;
        var pages = Math.max(1, Math.ceil(total / perPage));
        currentPage = Math.max(1, Math.min(pages, currentPage + dir));
        applyFilters();
      });
    });
  }

  function applyFilters() {
    var eventValue = eventFilter ? String(eventFilter.value || 'All') : 'All';
    var dateValue = dateFilter ? String(dateFilter.value || '').trim() : '';
    var timeValue = timeFilter ? normalizeTime(timeFilter.value) : '';
    var statusValue = statusFilter ? String(statusFilter.value || 'All') : 'All';
    var userValue = userSearch ? String(userSearch.value || '').trim().toLowerCase() : '';
    var dataRows = rows();
    var matched = [];

    dataRows.forEach(function (row) {
      var eventOk = eventValue === 'All' || row.getAttribute('data-event') === eventValue;
      var rowDate = row.getAttribute('data-date');
      var tabOk = activeTab !== 'today' || rowDate === todayDate;
      var dateOk = activeTab === 'today' || !dateValue || rowDate === dateValue;
      var signInTime = row.getAttribute('data-sign-in-time') || '';
      var signOutTime = row.getAttribute('data-sign-out-time') || '';
      var timeOk = !timeValue || signInTime === timeValue || signOutTime === timeValue;
      var signInStatus = row.getAttribute('data-sign-in-status') || '';
      var signOutStatus = row.getAttribute('data-sign-out-status') || '';
      var statusOk = statusValue === 'All' || signInStatus === statusValue || signOutStatus === statusValue;
      var userId = row.getAttribute('data-user-id') || '';
      var rfid = row.getAttribute('data-rfid') || '';
      var userOk = !userValue || userId.indexOf(userValue) !== -1 || rfid.indexOf(userValue) !== -1;
      if (tabOk && eventOk && dateOk && timeOk && statusOk && userOk) matched.push(row);
    });

    var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * perPage;
    var end = start + perPage;
    dataRows.forEach(function (row) {
      var index = matched.indexOf(row);
      row.hidden = index < start || index >= end;
    });

    var empty = emptyRow();
    if (empty) {
      var hasSourceRows = dataRows.length > 0;
      empty.hidden = hasSourceRows ? matched.length > 0 : false;
      var emptyCell = empty.querySelector('.empty-state');
      if (emptyCell) {
        var todayEmpty = activeTab === 'today' && !dataRows.some(function (row) { return row.getAttribute('data-date') === todayDate; });
        emptyCell.textContent = !hasSourceRows
          ? 'No attendance records yet.'
          : (todayEmpty ? 'No attendance recorded for today\'s events yet.' : 'No attendance records match these filters.');
      }
    }
    renderPagination(matched.length);
  }

  function clearFilters() {
    if (eventFilter) eventFilter.value = 'All';
    if (dateFilter) dateFilter.value = '';
    if (timeFilter) timeFilter.value = '';
    if (statusFilter) statusFilter.value = 'All';
    if (userSearch) userSearch.value = '';
    resetPageAndFilter();
  }

  function resetPageAndFilter() {
    currentPage = 1;
    applyFilters();
  }

  // Today's tab fixes the date, so the date filter is hidden there.
  function selectTab(name) {
    activeTab = name;
    tabButtons.forEach(function (btn) {
      var on = btn.getAttribute('data-records-tab') === name;
      btn.classList.toggle('active', on);
      btn.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    if (dateField) dateField.hidden = name === 'today';
    var title = document.getElementById('records-card-title');
    var subtitle = document.getElementById('records-card-subtitle');
    if (title) title.textContent = name === 'today' ? 'Today\'s Attendance' : 'All Attendance';
    if (subtitle) {
      subtitle.textContent = name === 'today'
        ? 'Sign-ins and sign-outs for today\'s events.'
        : 'Sign-in and sign-out history for every recorded event session.';
    }
    resetPageAndFilter();
  }
  tabButtons.forEach(function (btn) {
    btn.addEventListener('click', function () { selectTab(btn.getAttribute('data-records-tab')); });
  });
  if (dateField && activeTab === 'today') dateField.hidden = true;

  if (eventFilter) eventFilter.addEventListener('change', resetPageAndFilter);
  if (dateFilter) dateFilter.addEventListener('change', resetPageAndFilter);
  if (timeFilter) timeFilter.addEventListener('change', resetPageAndFilter);
  if (statusFilter) statusFilter.addEventListener('change', resetPageAndFilter);
  if (userSearch) userSearch.addEventListener('input', resetPageAndFilter);
  if (clearBtn) clearBtn.addEventListener('click', clearFilters);

  function closeLiveModal() {
    if (!liveModal) return;
    liveModal.classList.remove('open');
    liveModal.setAttribute('aria-hidden', 'true');
  }

  if (openLive && liveModal) {
    openLive.addEventListener('click', function () {
      liveModal.classList.add('open');
      liveModal.setAttribute('aria-hidden', 'false');
      if (liveIdInput) liveIdInput.focus();
    });
  }
  if (liveModal) {
    liveModal.addEventListener('click', function (event) {
      if (event.target === liveModal) closeLiveModal();
    });
  }
  if (closeLive) closeLive.addEventListener('click', closeLiveModal);

  var deleteModal = document.getElementById('record-delete-modal');
  var deleteForm = document.getElementById('record-delete-form');
  if (deleteModal && deleteForm) {
    document.querySelectorAll('[data-record-request]').forEach(function (button) {
      button.addEventListener('click', function () {
        deleteForm.reset();
        var reason = deleteForm.querySelector('[data-deletion-reason]');
        if (reason) reason.dispatchEvent(new Event('input', { bubbles: true }));
        var proofUpload = deleteForm.querySelector('[data-proof-upload]');
        if (proofUpload) proofUpload.dispatchEvent(new Event('proof:reset'));
        document.getElementById('record-delete-id').value = button.getAttribute('data-record-request') || '';
        document.getElementById('record-delete-label').textContent = button.getAttribute('data-record-label') || 'this record';
        deleteModal.classList.add('open');
        deleteModal.setAttribute('aria-hidden', 'false');
        document.getElementById('record-delete-reason').focus();
      });
    });
    function closeDeleteModal() {
      deleteModal.classList.remove('open');
      deleteModal.setAttribute('aria-hidden', 'true');
    }
    document.getElementById('record-delete-cancel').addEventListener('click', closeDeleteModal);
    deleteModal.addEventListener('click', function (event) {
      if (event.target === deleteModal) closeDeleteModal();
    });
  }

  applyFilters();
})();
