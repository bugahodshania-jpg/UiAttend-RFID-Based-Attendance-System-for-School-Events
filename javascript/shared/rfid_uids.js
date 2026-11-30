function openRfidViewModal(row) {
  if (!row) return;
  var name = document.getElementById('rfid-view-name');
  var userId = document.getElementById('rfid-view-userid');
  var role = document.getElementById('rfid-view-role');
  var uid = document.getElementById('rfid-view-uid');
  if (name) name.textContent = row.getAttribute('data-name') || '—';
  if (userId) userId.textContent = row.getAttribute('data-user-id') || '—';
  if (role) role.textContent = row.getAttribute('data-role') || '—';
  var card = row.getAttribute('data-rfid') || '';
  if (uid) uid.textContent = card !== '' ? card : '—';
  var modal = document.getElementById('rfid-view-modal');
  if (!modal) return;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openRfidEditModal(row) {
  if (!row) return;
  var id = document.getElementById('rfid-edit-id');
  var name = document.getElementById('rfid-edit-name');
  var userId = document.getElementById('rfid-edit-userid');
  var role = document.getElementById('rfid-edit-role');
  var uid = document.getElementById('rfid-edit-uid');
  var error = document.getElementById('rfid-edit-error');
  if (id) id.value = row.getAttribute('data-id') || '';
  if (name) name.value = row.getAttribute('data-name') || '';
  if (userId) userId.value = row.getAttribute('data-user-id') || '';
  if (role) role.value = row.getAttribute('data-role') || '';
  if (uid) uid.value = row.getAttribute('data-rfid') || '';
  if (error) {
    error.hidden = true;
    error.textContent = '';
  }
  var modal = document.getElementById('rfid-edit-modal');
  if (!modal) return;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
  if (uid) uid.focus();
}

(function () {
  var input = document.getElementById('rfid-user-search');
  var table = document.getElementById('rfid-uids-table');
  var tbody = table ? table.querySelector('tbody') : null;
  var pagination = document.getElementById('rfid-pagination');
  var scannedModal = document.getElementById('scanned-uid-modal');
  var openScanned = document.getElementById('open-scanned-uid');
  var viewModal = document.getElementById('rfid-view-modal');
  var editModal = document.getElementById('rfid-edit-modal');
  var editForm = document.getElementById('rfid-edit-form');
  var editUid = document.getElementById('rfid-edit-uid');
  var editError = document.getElementById('rfid-edit-error');
  var toast = document.getElementById('rfid-uid-toast');
  var toastClose = document.getElementById('rfid-uid-toast-close');
  if (!tbody) return;

  var currentPage = 1;
  var perPage = window.UiPageSize ? UiPageSize.register('rfid-pagination', pagination, 10, function (size) { perPage = size; currentPage = 1; applyPage(); }) : 10;

  function rows() {
    return Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (row) {
      return !row.getAttribute('data-empty');
    });
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  function matchedRows() {
    var query = input ? String(input.value || '').trim().toLowerCase() : '';
    return rows().filter(function (row) {
      var haystack = row.getAttribute('data-search') || '';
      return !query || haystack.indexOf(query) !== -1;
    });
  }

  function renderPagination(total) {
    if (!pagination) return;
    var totalPages = Math.max(1, Math.ceil(total / perPage));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * perPage;
    var end = Math.min(start + perPage, total);
    pagination.innerHTML = ''
      + '<div class="pg-row">'
      + '<div class="pg-info">Showing ' + (total > 0 ? (start + 1) : 0) + '–' + end + ' of ' + total + ' users</div>'
      + '<div class="pg-nav">'
      + '<button type="button" class="pg-btn pg-prev" data-dir="-1"' + (currentPage === 1 ? ' disabled' : '') + '>&#8249;</button>'
      + '<span class="pg-current">' + currentPage + ' / ' + totalPages + '</span>'
      + '<button type="button" class="pg-btn pg-next" data-dir="1"' + (currentPage === totalPages ? ' disabled' : '') + '>&#8250;</button>'
      + '</div></div>';
    pagination.querySelectorAll('.pg-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dir = parseInt(btn.getAttribute('data-dir'), 10) || 0;
        currentPage = Math.max(1, Math.min(totalPages, currentPage + dir));
        applyPage();
      });
    });
  }

  function applyPage() {
    var matched = matchedRows();
    var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * perPage;
    var end = start + perPage;
    var matchedSet = {};
    matched.forEach(function (row, index) {
      matchedSet[index] = row;
      row.style.display = (index >= start && index < end) ? '' : 'none';
    });
    rows().forEach(function (row) {
      if (matched.indexOf(row) === -1) row.style.display = 'none';
    });
    var empty = tbody.querySelector('tr[data-empty="1"]');
    if (empty && rows().length) {
      empty.hidden = matched.length > 0;
      empty.style.display = matched.length > 0 ? 'none' : '';
    }
    renderPagination(matched.length);
  }

  if (input) {
    input.addEventListener('input', function () {
      currentPage = 1;
      applyPage();
    });
  }

  if (openScanned && scannedModal) {
    openScanned.addEventListener('click', function () {
      scannedModal.classList.add('open');
      scannedModal.setAttribute('aria-hidden', 'false');
    });
  }
  if (scannedModal) {
    scannedModal.addEventListener('click', function (event) {
      if (event.target === scannedModal) closeModal(scannedModal);
    });
  }
  var scannedClose = document.getElementById('scanned-uid-close');
  if (scannedClose) scannedClose.addEventListener('click', function () { closeModal(scannedModal); });

  if (viewModal) {
    viewModal.addEventListener('click', function (event) {
      if (event.target === viewModal) closeModal(viewModal);
    });
  }
  var viewClose = document.getElementById('rfid-view-close');
  if (viewClose) viewClose.addEventListener('click', function () { closeModal(viewModal); });

  if (editModal) {
    editModal.addEventListener('click', function (event) {
      if (event.target === editModal) closeModal(editModal);
    });
  }
  var editCancel = document.getElementById('rfid-edit-cancel');
  if (editCancel) editCancel.addEventListener('click', function () { closeModal(editModal); });

  if (editForm) {
    editForm.addEventListener('submit', function (event) {
      var value = editUid ? String(editUid.value || '').replace(/\s+/g, '').toUpperCase() : '';
      if (editUid) editUid.value = value;
      if (!/^[A-Z0-9]{8,20}$/.test(value)) {
        event.preventDefault();
        if (editError) {
          editError.hidden = false;
          editError.textContent = 'RFID UID must be 8–20 letters or numbers, with no spaces.';
        }
      }
    });
  }

  if (toastClose && toast) {
    toastClose.addEventListener('click', function () { toast.remove(); });
  }

  applyPage();
})();
