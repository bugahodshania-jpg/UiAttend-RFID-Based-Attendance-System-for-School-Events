(function () {
  var dateFilter = document.getElementById('my-att-date-filter');
  var eventSearch = document.getElementById('my-att-event-search');
  var clearBtn = document.getElementById('my-att-clear-filters');
  var table = document.getElementById('my-attendance-table');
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

  function applyFilters() {
    var dateValue = dateFilter ? String(dateFilter.value || '').trim() : '';
    var eventValue = eventSearch ? String(eventSearch.value || '').trim().toLowerCase() : '';
    var visible = 0;
    var dataRows = rows();

    dataRows.forEach(function (row) {
      var dateOk = !dateValue || row.getAttribute('data-date') === dateValue;
      var eventText = row.getAttribute('data-event') || '';
      var eventOk = !eventValue || eventText.indexOf(eventValue) !== -1;
      var show = dateOk && eventOk;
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
    if (eventSearch) eventSearch.value = '';
    applyFilters();
  }

  if (dateFilter) dateFilter.addEventListener('change', applyFilters);
  if (eventSearch) eventSearch.addEventListener('input', applyFilters);
  if (clearBtn) clearBtn.addEventListener('click', clearFilters);

  applyFilters();

  var concernModal = document.getElementById('my-att-concern-modal');
  var concernForm = document.getElementById('my-att-concern-form');
  var cancelConcern = document.getElementById('cancel-my-att-concern');
  var records = {};

  try {
    var payload = document.getElementById('my-attendance-concern-data');
    records = JSON.parse((payload && payload.value) || '{}') || {};
  } catch (err) {
    records = {};
  }

  function openOverlay(overlay) {
    if (!overlay) return;
    overlay.classList.add('open');
    overlay.setAttribute('aria-hidden', 'false');
  }

  function closeOverlay(overlay) {
    if (!overlay) return;
    overlay.classList.remove('open');
    overlay.setAttribute('aria-hidden', 'true');
  }

  function setText(id, value) {
    var el = document.getElementById(id);
    if (el) el.textContent = value || '—';
  }

  function openConcern(recordId) {
    var record = records[String(recordId)];
    if (!record) return;
    var recordInput = document.getElementById('my-att-record-id');
    if (recordInput) recordInput.value = String(record.record_id || '');
    setText('my-att-concern-event', record.event_name || '—');
    setText('my-att-concern-org', record.organization_name || '');
    setText('my-att-concern-session', record.session || '—');
    setText('my-att-concern-date', record.event_date || '');
    setText('my-att-concern-signin', record.sign_in || '—');
    setText('my-att-concern-signout', record.sign_out || '—');
    setText('my-att-concern-status', record.status || '—');
    var orgEl = document.getElementById('my-att-concern-org');
    if (orgEl) orgEl.hidden = !String(record.organization_name || '').trim();
    var dateEl = document.getElementById('my-att-concern-date');
    if (dateEl) dateEl.hidden = !String(record.event_date || '').trim();
    var message = document.getElementById('my-att-concern-message');
    if (message) message.value = '';
    openOverlay(concernModal);
    if (message) message.focus();
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest ? event.target.closest('[data-concern-action="add"]') : null;
    if (!button || !table || !table.contains(button)) return;
    openConcern(button.getAttribute('data-record-id'));
  });

  if (cancelConcern) {
    cancelConcern.addEventListener('click', function () {
      closeOverlay(concernModal);
    });
  }
  if (concernModal) {
    concernModal.addEventListener('click', function (event) {
      if (event.target === concernModal) closeOverlay(concernModal);
    });
  }
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && concernModal && concernModal.classList.contains('open')) {
      closeOverlay(concernModal);
    }
  });
  if (concernForm) {
    concernForm.addEventListener('submit', function (event) {
      var message = document.getElementById('my-att-concern-message');
      if (message && !String(message.value || '').trim()) {
        event.preventDefault();
        message.focus();
      }
    });
  }
})();
