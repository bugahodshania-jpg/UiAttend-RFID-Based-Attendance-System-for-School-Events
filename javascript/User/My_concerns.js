(function () {
  var statusFilter = document.getElementById('my-concern-status-filter');
  var searchInput = document.getElementById('my-concern-search');
  var clearBtn = document.getElementById('my-concern-clear-filters');
  var table = document.getElementById('my-concerns-table');
  var tbody = table ? table.querySelector('tbody') : null;
  var modal = document.getElementById('my-concern-view-modal');
  var closeBtn = document.getElementById('close-my-concern-view');
  var toast = document.getElementById('my-concern-toast');
  var toastClose = document.getElementById('my-concern-toast-close');
  var concerns = {};

  try {
    var dataEl = document.getElementById('my-concerns-data');
    concerns = JSON.parse((dataEl && dataEl.value) || '{}') || {};
  } catch (err) {
    concerns = {};
  }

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
    var statusValue = statusFilter ? String(statusFilter.value || 'All') : 'All';
    var searchValue = searchInput ? String(searchInput.value || '').trim().toLowerCase() : '';
    var visible = 0;
    var dataRows = rows();

    dataRows.forEach(function (row) {
      var statusOk = statusValue === 'All' || row.getAttribute('data-status') === statusValue;
      var searchText = row.getAttribute('data-search') || '';
      var searchOk = !searchValue || searchText.indexOf(searchValue) !== -1;
      var show = statusOk && searchOk;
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
          ? 'No concerns match these filters.'
          : 'No concerns yet. Add one from My Attendance.';
      }
    }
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

  function openView(id) {
    var concern = concerns[String(id)];
    if (!concern) return;
    setText('my-concern-event', concern.event_name || '—');
    setText('my-concern-org', concern.organization_name || '');
    setText('my-concern-session', concern.session || '—');
    setText('my-concern-date', concern.event_date || '');
    setText('my-concern-signin', concern.sign_in || '—');
    setText('my-concern-signout', concern.sign_out || '—');
    setText('my-concern-status', concern.status || '—');
    setText('my-concern-message', concern.message || '');
    var orgEl = document.getElementById('my-concern-org');
    if (orgEl) orgEl.hidden = !String(concern.organization_name || '').trim();
    var dateEl = document.getElementById('my-concern-date');
    if (dateEl) dateEl.hidden = !String(concern.event_date || '').trim();
    var replyWrap = document.getElementById('my-concern-reply-wrap');
    var replyText = String(concern.reply || '').trim();
    if (replyWrap) replyWrap.hidden = !replyText;
    setText('my-concern-reply', replyText);
    setText('my-concern-replied-by', concern.replied_by ? ('Replied by ' + concern.replied_by) : '');
    openOverlay(modal);
  }

  if (statusFilter) statusFilter.addEventListener('change', applyFilters);
  if (searchInput) searchInput.addEventListener('input', applyFilters);
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      if (statusFilter) statusFilter.value = 'All';
      if (searchInput) searchInput.value = '';
      applyFilters();
    });
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest ? event.target.closest('[data-concern-action="view"]') : null;
    if (!button || !table || !table.contains(button)) return;
    openView(button.getAttribute('data-concern-id'));
  });

  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      closeOverlay(modal);
    });
  }
  if (modal) {
    modal.addEventListener('click', function (event) {
      if (event.target === modal) closeOverlay(modal);
    });
  }
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && modal && modal.classList.contains('open')) {
      closeOverlay(modal);
    }
  });

  if (toastClose && toast) {
    toastClose.addEventListener('click', function () {
      toast.remove();
    });
  }
  if (toast) {
    window.setTimeout(function () {
      if (toast && toast.parentNode) toast.remove();
    }, 4200);
  }

  applyFilters();
})();
