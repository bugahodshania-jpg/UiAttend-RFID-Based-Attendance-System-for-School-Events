(function () {
  var statusFilter = document.getElementById('concern-status-filter');
  var searchInput = document.getElementById('concern-search');
  var clearBtn = document.getElementById('concern-clear-filters');
  var table = document.getElementById('attendance-concerns-table');
  var tbody = table ? table.querySelector('tbody') : null;
  var modal = document.getElementById('review-concern-modal');
  var form = document.getElementById('review-concern-form');
  var cancelBtn = document.getElementById('cancel-review-concern');
  var toast = document.getElementById('concern-toast');
  var toastClose = document.getElementById('concern-toast-close');
  var modeInput = document.getElementById('review-mode');
  var concerns = {};

  try {
    var dataEl = document.getElementById('attendance-concerns-data');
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
          : 'No attendance concerns yet.';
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

  function setValue(id, value) {
    var el = document.getElementById(id);
    if (el) el.value = value || '';
  }

  function showFormError(message) {
    var errorBox = document.getElementById('review-form-error');
    if (!errorBox) return;
    errorBox.hidden = !message;
    errorBox.textContent = message || '';
  }

  function openReview(id) {
    var concern = concerns[String(id)];
    if (!concern) return;
    setValue('review-concern-id', String(concern.id || ''));
    setValue('review-mode', 'save');
    setText('review-student', concern.student_name || '—');
    setText('review-student-id', concern.student_user_id || '—');
    setText('review-event', concern.event_name || '—');
    setText('review-event-org', concern.organization_name || '');
    setText('review-session', concern.session || '—');
    setText('review-event-date', concern.event_date_label || '');
    var orgEl = document.getElementById('review-event-org');
    if (orgEl) orgEl.hidden = !String(concern.organization_name || '').trim();
    var dateEl = document.getElementById('review-event-date');
    if (dateEl) dateEl.hidden = !String(concern.event_date_label || '').trim();
    setText('review-message', concern.message || '');
    setValue('review-sign-in-at', concern.sign_in_at);
    setValue('review-sign-in-status', concern.sign_in_status);
    setValue('review-sign-out-at', concern.sign_out_at);
    setValue('review-sign-out-status', concern.sign_out_status);
    setValue('review-reply', concern.reply);
    showFormError('');
    openOverlay(modal);
    var reply = document.getElementById('review-reply');
    if (reply) reply.focus();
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
    var button = event.target.closest ? event.target.closest('[data-concern-action="review"]') : null;
    if (!button || !table || !table.contains(button)) return;
    var row = button.closest('tr');
    if (!row) return;
    openReview(row.getAttribute('data-id'));
  });

  if (cancelBtn) {
    cancelBtn.addEventListener('click', function () {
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

  if (form) {
    form.addEventListener('click', function (event) {
      var submitter = event.target.closest ? event.target.closest('[data-mode]') : null;
      if (!submitter || !modeInput) return;
      modeInput.value = submitter.getAttribute('data-mode') || 'save';
    });
    var resolveBtn = document.getElementById('resolve-concern-btn');
    if (resolveBtn) {
      resolveBtn.addEventListener('click', function () {
        var reply = document.getElementById('review-reply');
        if (!reply || !String(reply.value || '').trim()) {
          showFormError('Please enter a reason before resolving this concern.');
          if (reply) reply.focus();
          return;
        }
        showFormError('');
        if (modeInput) modeInput.value = 'resolve';
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      });
    }
  }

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
