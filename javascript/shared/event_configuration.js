(function () {
  var modal = document.getElementById('add-schedule-modal');
  var form = document.getElementById('add-schedule-form');
  var openBtn = document.getElementById('open-schedule-modal');
  var cancelBtn = document.getElementById('cancel-schedule-modal');
  var errorBox = document.getElementById('schedule-form-error');
  var sessionSelect = document.getElementById('session');
  var startInput = document.getElementById('time_start');
  var lateInput = document.getElementById('time_late');
  var absentInput = document.getElementById('time_absent');
  var statusFilter = document.getElementById('event-status-filter');
  var table = document.getElementById('event-schedule-table');
  var pagination = document.getElementById('event-pagination');
  var currentPage = 1;
  var perPage = window.UiPageSize ? UiPageSize.register('event-pagination', pagination, 10, function (size) { perPage = size; currentPage = 1; applyFilters(); }) : 10;
  var tabs = Array.prototype.slice.call(document.querySelectorAll('.event-tab'));
  var toast = document.getElementById('event-toast');
  var toastClose = document.getElementById('event-toast-close');
  var viewModal = document.getElementById('view-schedule-modal');
  var deleteModal = document.getElementById('delete-schedule-modal');
  var historyModal = document.getElementById('history-schedule-modal');
  var titleEl = document.getElementById('add-schedule-title');
  var copyEl = document.getElementById('add-schedule-copy');
  var actionInput = document.getElementById('schedule-form-action');
  var eventIdInput = document.getElementById('schedule-event-id');
  var submitBtn = document.getElementById('schedule-submit-btn');
  var configuredByInput = document.getElementById('configured_by_user_id');
  var activeWhen = 'today';
  var requestedWhen = new URLSearchParams(window.location.search).get('when');
  if (requestedWhen === 'today' || requestedWhen === 'incoming' || requestedWhen === 'history') activeWhen = requestedWhen;
  var defaultStatus = form ? (form.getAttribute('data-default-status') || 'Pending') : 'Pending';
  var currentUserId = form ? (form.getAttribute('data-current-user-id') || '') : '';
  var presets = {
    Morning: { start: '08:00', late: '08:15', absent: '08:30' },
    Afternoon: { start: '13:00', late: '13:15', absent: '13:30' },
    Evening: { start: '18:00', late: '18:15', absent: '18:30' }
  };
  var emptyCopy = {
    today: 'No events scheduled for today.',
    incoming: 'No upcoming events.',
    history: 'No past events in history.'
  };

  function formMode() {
    return form ? (form.getAttribute('data-mode') || 'add') : 'add';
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

  function showError(message) {
    if (!errorBox) return;
    errorBox.hidden = false;
    errorBox.textContent = message;
  }

  function clearError() {
    if (!errorBox) return;
    errorBox.hidden = true;
    errorBox.textContent = '';
  }

  function setSelectValue(select, value) {
    if (!select) return;
    select.value = value || '';
  }

  function setAddMode() {
    if (!form) return;
    form.setAttribute('data-mode', 'add');
    if (actionInput) actionInput.value = 'add_schedule';
    if (eventIdInput) eventIdInput.value = '';
    if (titleEl) titleEl.textContent = form.getAttribute('data-org-admin') === '1' ? 'Request event' : 'Add Schedule';
    if (copyEl) {
      copyEl.textContent = form.getAttribute('data-org-admin') === '1'
        ? 'This schedule is for your organization and stays pending until a Super Admin approves it.'
        : 'Define the event window used for attendance check-in.';
    }
    if (submitBtn) submitBtn.textContent = form.getAttribute('data-org-admin') === '1' ? 'Send for approval' : 'Save Schedule';
    document.getElementById('event_name').value = '';
    var orgField = document.getElementById('organization_name');
    var lockedOrg = orgField ? (orgField.getAttribute('data-locked') || '') : '';
    if (orgField) orgField.value = lockedOrg;
    document.getElementById('event_date').value = '';
    setSelectValue(sessionSelect, '');
    setSelectValue(document.getElementById('attendance_type'), '');
    if (startInput) startInput.value = '';
    if (lateInput) lateInput.value = '';
    if (absentInput) absentInput.value = '';
    if (configuredByInput) configuredByInput.value = currentUserId;
    setSelectValue(document.getElementById('status'), defaultStatus);
    clearError();
  }

  function setEditMode(row) {
    if (!form || !row) return;
    form.setAttribute('data-mode', 'edit');
    if (actionInput) actionInput.value = 'update_schedule';
    if (eventIdInput) eventIdInput.value = row.getAttribute('data-id') || '';
    if (titleEl) titleEl.textContent = form.getAttribute('data-org-admin') === '1' ? 'Revise event request' : 'Edit Schedule';
    if (copyEl) {
      copyEl.textContent = form.getAttribute('data-org-admin') === '1'
        ? 'Saving sends this schedule back to pending until a Super Admin approves it.'
        : 'Update the event window used for attendance check-in.';
    }
    if (submitBtn) submitBtn.textContent = form.getAttribute('data-org-admin') === '1' ? 'Send for approval' : 'Save Changes';
    document.getElementById('event_name').value = row.getAttribute('data-event-name') || '';
    var orgField = document.getElementById('organization_name');
    if (orgField) orgField.value = orgField.getAttribute('data-locked') || row.getAttribute('data-organization') || '';
    document.getElementById('event_date').value = row.getAttribute('data-date') || '';
    setSelectValue(sessionSelect, row.getAttribute('data-session'));
    setSelectValue(document.getElementById('attendance_type'), row.getAttribute('data-type'));
    if (startInput) startInput.value = row.getAttribute('data-start') || '';
    if (lateInput) lateInput.value = row.getAttribute('data-late') || '';
    if (absentInput) absentInput.value = row.getAttribute('data-absent') || '';
    if (configuredByInput) configuredByInput.value = row.getAttribute('data-configured-by') || '';
    setSelectValue(document.getElementById('status'), row.getAttribute('data-status'));
    clearError();
  }

  function openAddModal() {
    setAddMode();
    openOverlay(modal);
    var nameField = document.getElementById('event_name');
    if (nameField) nameField.focus();
  }

  function closeAddModal() {
    closeOverlay(modal);
    clearError();
  }

  function dash(value) {
    return value ? value : '—';
  }

  function openViewModal(row) {
    if (!row) return;
    var setText = function (id, value) {
      var el = document.getElementById(id);
      if (el) el.textContent = dash(value);
    };
    setText('view-event-name', row.getAttribute('data-event-name'));
    setText('view-organization', row.getAttribute('data-organization'));
    setText('view-event-date', row.getAttribute('data-date-label') || row.getAttribute('data-date'));
    setText('view-session', row.getAttribute('data-session'));
    setText('view-type', row.getAttribute('data-type'));
    setText('view-configured-by', row.getAttribute('data-configured-by'));
    setText('view-start', row.getAttribute('data-start-label') || row.getAttribute('data-start'));
    setText('view-late', row.getAttribute('data-late-label') || row.getAttribute('data-late'));
    setText('view-absent', row.getAttribute('data-absent-label') || row.getAttribute('data-absent'));
    setText('view-status', row.getAttribute('data-status'));
    openOverlay(viewModal);
  }

  function scheduleHistoryData() {
    var node = document.getElementById('schedule-history-data');
    if (!node) return {};
    var raw = node.value || node.textContent || '{}';
    try {
      var parsed = JSON.parse(raw);
      return parsed && typeof parsed === 'object' ? parsed : {};
    } catch (err) {
      return {};
    }
  }

  function openHistoryModal(row) {
    var overlay = document.getElementById('history-schedule-modal') || historyModal;
    if (!row || !overlay) return;
    var eventId = String(row.getAttribute('data-id') || '');
    var name = row.getAttribute('data-event-name') || 'this schedule';
    var copy = document.getElementById('history-schedule-copy');
    if (copy) {
      copy.textContent = 'Create and edit activity for ' + name + '.';
    }
    var body = document.getElementById('schedule-history-body');
    try {
      var all = scheduleHistoryData();
      var entries = (all && (all[eventId] || all[String(Number(eventId))])) || [];
      if (!Array.isArray(entries)) entries = [];
      if (body) {
        body.innerHTML = '';
        if (!entries.length) {
          var empty = document.createElement('p');
          empty.className = 'schedule-history-empty';
          empty.textContent = 'No edit history yet for this schedule.';
          body.appendChild(empty);
        } else {
          entries.forEach(function (entry) {
            var item = document.createElement('article');
            item.className = 'history-entry';
            var dot = document.createElement('span');
            dot.className = 'history-entry-dot';
            var head = document.createElement('div');
            head.className = 'history-entry-head';
            var actionLabel = document.createElement('span');
            actionLabel.className = 'history-entry-action';
            actionLabel.textContent = (entry && entry.action) || 'Updated';
            var when = document.createElement('span');
            when.className = 'history-entry-when';
            when.textContent = (entry && entry.when_label) || '';
            head.appendChild(actionLabel);
            head.appendChild(when);
            var actor = document.createElement('span');
            actor.className = 'history-entry-actor';
            var actorBits = [];
            if (entry && entry.actor_username) actorBits.push(entry.actor_username);
            if (entry && entry.actor_user_id) actorBits.push(entry.actor_user_id);
            actor.textContent = actorBits.length ? 'By ' + actorBits.join(' · ') : 'System';
            item.appendChild(dot);
            item.appendChild(head);
            item.appendChild(actor);
            var changes = (entry && entry.changes) || [];
            if (changes.length) {
              var list = document.createElement('ul');
              list.className = 'history-changes';
              changes.forEach(function (change) {
                var li = document.createElement('li');
                var label = document.createElement('strong');
                label.textContent = ((change && (change.label || change.field)) || 'Field') + ': ';
                li.appendChild(label);
                if ((entry && entry.action) === 'Created' || !(change && change.from)) {
                  li.appendChild(document.createTextNode((change && change.to) || '—'));
                } else {
                  var from = document.createElement('span');
                  from.className = 'history-change-from';
                  from.textContent = change.from || '—';
                  var arrow = document.createTextNode(' -> ');
                  var to = document.createElement('span');
                  to.className = 'history-change-to';
                  to.textContent = change.to || '—';
                  li.appendChild(from);
                  li.appendChild(arrow);
                  li.appendChild(to);
                }
                list.appendChild(li);
              });
              item.appendChild(list);
            }
            body.appendChild(item);
          });
        }
      }
    } catch (err) {
      if (body) {
        body.innerHTML = '<p class="schedule-history-empty">No edit history yet for this schedule.</p>';
      }
    }
    openOverlay(overlay);
  }

  function openDeleteModal(row) {
    if (!row) return;
    var deleteForm = document.getElementById('delete-schedule-form');
    if (deleteForm) {
      deleteForm.reset();
      var reason = deleteForm.querySelector('[data-deletion-reason]');
      if (reason) reason.dispatchEvent(new Event('input', { bubbles: true }));
      var proofUpload = deleteForm.querySelector('[data-proof-upload]');
      if (proofUpload) proofUpload.dispatchEvent(new Event('proof:reset'));
    }
    var idEl = document.getElementById('delete-event-id');
    var nameEl = document.getElementById('delete-event-name');
    var dateEl = document.getElementById('delete-event-date');
    var metaEl = document.getElementById('delete-event-meta');
    if (idEl) idEl.value = row.getAttribute('data-id') || '';
    if (nameEl) nameEl.textContent = row.getAttribute('data-event-name') || 'this schedule';
    if (dateEl) dateEl.textContent = row.getAttribute('data-date-label') || row.getAttribute('data-date') || '';
    if (metaEl) {
      metaEl.textContent = [row.getAttribute('data-session'), row.getAttribute('data-type')].filter(Boolean).join(' · ');
    }
    openOverlay(deleteModal);
  }

  function normalize(value) {
    return String(value || '').replace(/\s+/g, ' ').trim().toLowerCase();
  }

  function timeToMinutes(value) {
    var parts = String(value || '').split(':');
    if (parts.length < 2) return NaN;
    return (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10);
  }

  function applySessionPreset() {
    if (formMode() !== 'add') return;
    if (!sessionSelect) return;
    var preset = presets[sessionSelect.value];
    if (!preset || !startInput || !lateInput || !absentInput) return;
    startInput.value = preset.start;
    lateInput.value = preset.late;
    absentInput.value = preset.absent;
  }

  function isDuplicateSchedule(eventName, organization, date, session, type, excludeId) {
    if (!table) return false;
    var rows = table.querySelectorAll('tbody tr[data-event-name]');
    for (var i = 0; i < rows.length; i++) {
      var row = rows[i];
      if (excludeId && String(row.getAttribute('data-id')) === String(excludeId)) {
        continue;
      }
      if (
        normalize(row.getAttribute('data-event-name')) === normalize(eventName) &&
        normalize(row.getAttribute('data-organization')) === normalize(organization) &&
        row.getAttribute('data-date') === date &&
        row.getAttribute('data-session') === session &&
        row.getAttribute('data-type') === type
      ) {
        return true;
      }
    }
    return false;
  }

  function renderPagination(total) {
    if (!pagination) return;
    var totalPages = Math.max(1, Math.ceil(total / perPage));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * perPage;
    var end = Math.min(start + perPage, total);
    pagination.innerHTML = ''
      + '<div class="pg-row">'
      + '<div class="pg-info">Showing ' + (total > 0 ? (start + 1) : 0) + '–' + end + ' of ' + total + ' events</div>'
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
    if (!table) return;
    var status = statusFilter ? statusFilter.value : 'All';
    var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-when]'));
    var emptyRow = table.querySelector('tbody tr.event-empty-row');
    var emptyCell = emptyRow ? emptyRow.querySelector('.empty-state') : null;
    var matched = [];
    var counts = { today: 0, incoming: 0, history: 0 };

    rows.forEach(function (row) {
      var when = row.getAttribute('data-when');
      var rowStatus = row.getAttribute('data-status');
      var statusMatch = status === 'All' || rowStatus === status;
      if (statusMatch && counts[when] !== undefined) {
        counts[when] += 1;
      }
      if (statusMatch && when === activeWhen) matched.push(row);
    });

    var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * perPage;
    var end = start + perPage;
    rows.forEach(function (row) {
      var index = matched.indexOf(row);
      row.hidden = index < start || index >= end;
    });

    document.querySelectorAll('.event-tab-count').forEach(function (badge) {
      var key = badge.getAttribute('data-count-when');
      if (key && counts[key] !== undefined) badge.textContent = String(counts[key]);
    });

    if (emptyRow) {
      var hasAny = rows.length > 0;
      if (!hasAny || matched.length === 0) {
        emptyRow.hidden = false;
        if (emptyCell) {
          emptyCell.textContent = hasAny
            ? 'No matching events for this status.'
            : (emptyCopy[activeWhen] || 'No events found.');
        }
      } else {
        emptyRow.hidden = true;
      }
    }
    renderPagination(matched.length);
  }

  function closestRow(el) {
    while (el && el !== table) {
      if (el.tagName === 'TR' && el.hasAttribute('data-id')) return el;
      el = el.parentNode;
    }
    return null;
  }

  if (openBtn) {
    openBtn.addEventListener('click', openAddModal);
  }
  if (cancelBtn) {
    cancelBtn.addEventListener('click', closeAddModal);
  }
  if (modal) {
    modal.addEventListener('click', function (event) {
      if (event.target === modal) closeAddModal();
    });
  }
  if (viewModal) {
    viewModal.addEventListener('click', function (event) {
      if (event.target === viewModal) closeOverlay(viewModal);
    });
  }
  var closeViewBtn = document.getElementById('close-view-schedule');
  if (closeViewBtn) {
    closeViewBtn.addEventListener('click', function () {
      closeOverlay(viewModal);
    });
  }
  if (historyModal) {
    historyModal.addEventListener('click', function (event) {
      if (event.target === historyModal) closeOverlay(historyModal);
    });
  }
  var closeHistoryBtn = document.getElementById('close-history-schedule');
  if (closeHistoryBtn) {
    closeHistoryBtn.addEventListener('click', function () {
      closeOverlay(historyModal);
    });
  }
  if (deleteModal) {
    deleteModal.addEventListener('click', function (event) {
      if (event.target === deleteModal) closeOverlay(deleteModal);
    });
  }
  var cancelDeleteBtn = document.getElementById('cancel-delete-schedule');
  if (cancelDeleteBtn) {
    cancelDeleteBtn.addEventListener('click', function () {
      closeOverlay(deleteModal);
    });
  }
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    if (modal && modal.classList.contains('open')) closeAddModal();
    if (viewModal && viewModal.classList.contains('open')) closeOverlay(viewModal);
    if (historyModal && historyModal.classList.contains('open')) closeOverlay(historyModal);
    if (deleteModal && deleteModal.classList.contains('open')) closeOverlay(deleteModal);
  });
  if (sessionSelect) {
    sessionSelect.addEventListener('change', applySessionPreset);
  }
  document.addEventListener('click', function (event) {
    var button = event.target.closest ? event.target.closest('[data-event-action]') : null;
    if (!button || !table) return;
    var row = closestRow(button);
    if (!row && typeof getMenuRow === 'function') row = getMenuRow(button);
    if (!row || !table.contains(row)) return;
    var action = button.getAttribute('data-event-action');
    if (action === 'view') openViewModal(row);
    if (action === 'history' || action === 'view-history') {
      event.preventDefault();
      openHistoryModal(row);
    }
    if (action === 'edit') {
      setEditMode(row);
      openOverlay(modal);
      var nameField = document.getElementById('event_name');
      if (nameField) nameField.focus();
    }
    if (action === 'delete') openDeleteModal(row);
  });
  if (form) {
    form.addEventListener('submit', function (event) {
      var eventName = (document.getElementById('event_name') || {}).value;
      var organization = (document.getElementById('organization_name') || {}).value;
      var date = (document.getElementById('event_date') || {}).value;
      var session = (sessionSelect || {}).value;
      var type = (document.getElementById('attendance_type') || {}).value;
      var start = (startInput || {}).value;
      var late = (lateInput || {}).value;
      var absent = (absentInput || {}).value;
      var excludeId = formMode() === 'edit' ? (eventIdInput ? eventIdInput.value : '') : '';

      if (!normalize(eventName) || !normalize(organization) || !date || !session || !type || !start || !late || !absent) {
        event.preventDefault();
        showError('Please complete all schedule fields.');
        return;
      }

      var startMin = timeToMinutes(start);
      var lateMin = timeToMinutes(late);
      var absentMin = timeToMinutes(absent);
      if (isNaN(startMin) || isNaN(lateMin) || isNaN(absentMin) || lateMin <= startMin || absentMin <= lateMin) {
        event.preventDefault();
        showError('Time Start must be earlier than Late, and Late must be earlier than Absent.');
        return;
      }

      if (isDuplicateSchedule(eventName, organization, date, session, type, excludeId)) {
        event.preventDefault();
        showError('This schedule already exists for the same event, organization, date, session, and type.');
      }
    });
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      activeWhen = tab.getAttribute('data-when') || 'today';
      currentPage = 1;
      tabs.forEach(function (item) {
        var isActive = item === tab;
        item.classList.toggle('active', isActive);
        item.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });
      applyFilters();
    });
  });

  if (statusFilter) {
    statusFilter.addEventListener('change', function () {
      currentPage = 1;
      applyFilters();
    });
  }

  tabs.forEach(function (tab) {
    var selected = tab.getAttribute('data-when') === activeWhen;
    tab.classList.toggle('active', selected);
    tab.setAttribute('aria-selected', selected ? 'true' : 'false');
  });
  applyFilters();

  if (toast) {
    var hideToast = function () {
      toast.style.display = 'none';
    };
    if (toastClose) toastClose.addEventListener('click', hideToast);
    setTimeout(hideToast, 4200);
  }
})();
