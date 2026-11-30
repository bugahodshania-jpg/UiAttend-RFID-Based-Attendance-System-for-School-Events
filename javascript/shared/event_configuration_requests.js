(function () {
  var viewModal = document.getElementById('event-request-view-modal');
  var denyModal = document.getElementById('event-request-deny-modal');
  var cancelModal = document.getElementById('event-request-cancel-modal');
  var approveForm = document.getElementById('event-request-approve-form');
  var denyForm = document.getElementById('event-request-deny-form');
  var cancelForm = document.getElementById('event-request-cancel-form');
  var openDenyButton = document.getElementById('event-request-open-denial');
  var openCancelButton = document.getElementById('event-request-open-cancel');
  var confirmCancelButton = document.getElementById('event-request-confirm-cancel');
  var activeRequestId = '';
  var activeRequestName = '';

  function show(modal) {
    if (!modal) return;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
  }

  function close(modal) {
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  document.querySelectorAll('[data-request-action="view"]').forEach(function (button) {
    button.addEventListener('click', function () {
      var row = button.closest('tr[data-request-id]');
      if (!row && typeof getMenuRow === 'function') row = getMenuRow(button);
      if (!row || !viewModal) return;
      activeRequestId = row.getAttribute('data-request-id') || '';
      activeRequestName = row.getAttribute('data-event-name') || 'this event';
      var state = row.getAttribute('data-state') || 'Pending';
      viewModal.querySelectorAll('[data-request-detail]').forEach(function (detail) {
        var name = detail.getAttribute('data-request-detail');
        detail.textContent = row.getAttribute('data-' + name) || '—';
      });
      var denialDetail = document.getElementById('event-request-denial-detail');
      if (denialDetail) denialDetail.hidden = state !== 'Denied';
      if (approveForm) {
        approveForm.hidden = state !== 'Pending';
        approveForm.elements.event_id.value = activeRequestId;
      }
      if (openDenyButton) openDenyButton.hidden = state !== 'Pending';
      if (openCancelButton) openCancelButton.hidden = state !== 'Pending';
      show(viewModal);
    });
  });

  function openCancel(id, name) {
    if (!cancelForm || !id) return;
    cancelForm.elements.event_id.value = id;
    cancelForm.elements.password_proof.value = '';
    var nameEl = document.getElementById('event-request-cancel-name');
    if (nameEl) nameEl.textContent = name || 'this event';
    close(viewModal);
    show(cancelModal);
  }

  if (openCancelButton) {
    openCancelButton.addEventListener('click', function () {
      openCancel(activeRequestId, activeRequestName);
    });
  }
  if (confirmCancelButton) {
    confirmCancelButton.addEventListener('click', function () {
      if (typeof window.requirePassword !== 'function') return;
      close(cancelModal);
      window.requirePassword('event-request-cancel-form');
    });
  }
  document.querySelectorAll('[data-request-action="cancel"]').forEach(function (button) {
    button.addEventListener('click', function () {
      var row = button.closest('tr[data-request-id]');
      if (!row && typeof getMenuRow === 'function') row = getMenuRow(button);
      if (row) openCancel(row.getAttribute('data-request-id'), row.getAttribute('data-event-name'));
    });
  });

  if (openDenyButton) {
    openDenyButton.addEventListener('click', function () {
      if (!denyForm || !activeRequestId) return;
      denyForm.reset();
      denyForm.elements.event_id.value = activeRequestId;
      close(viewModal);
      show(denyModal);
      denyForm.elements.reason.focus();
    });
  }

  document.querySelectorAll('[data-request-close]').forEach(function (button) {
    button.addEventListener('click', function () { close(button.closest('.confirm-overlay')); });
  });
  [viewModal, denyModal, cancelModal].forEach(function (modal) {
    if (modal) modal.addEventListener('click', function (event) {
      if (event.target === modal) close(modal);
    });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      close(viewModal);
      close(denyModal);
      close(cancelModal);
    }
  });
  if (denyForm) {
    denyForm.addEventListener('submit', function (event) {
      if (!denyForm.elements.reason.value.trim()) {
        event.preventDefault();
        denyForm.elements.reason.setCustomValidity('Enter a reason for denial.');
        denyForm.reportValidity();
      }
    });
    denyForm.elements.reason.addEventListener('input', function () {
      this.setCustomValidity('');
    });
  }
})();
