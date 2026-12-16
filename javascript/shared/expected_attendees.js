(function () {
  var eventSelect = document.getElementById('expected-event-id');
  if (eventSelect) {
    eventSelect.addEventListener('change', function () {
      if (eventSelect.value) window.location.href = 'Expected_attendees.php?event_id=' + encodeURIComponent(eventSelect.value);
    });
  }

  var table = document.getElementById('expected-table');
  if (!table) return;
  var tbody = table.querySelector('tbody');
  var statusFilter = document.getElementById('expected-status-filter');
  var search = document.getElementById('expected-search');
  var clearBtn = document.getElementById('expected-clear');
  var guestCard = document.getElementById('expected-guest-card');
  var pagination = document.getElementById('expected-pagination');
  var emptyRow = tbody.querySelector('tr[data-empty]');
  var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-state]'));
  var hasExpected = rows.some(function (r) { return r.getAttribute('data-state') !== 'guest'; });
  var hasGuests = rows.some(function (r) { return r.getAttribute('data-state') === 'guest'; });
  var serverEmptyText = emptyRow ? emptyRow.querySelector('td').textContent.trim() : '';
  var currentPage = 1;
  var perPage = window.UiPageSize
    ? UiPageSize.register('expected-pagination', pagination, 25, function (size) { perPage = size; currentPage = 1; apply(); })
    : 25;

  function renderPagination(total) {
    if (!pagination) return;
    var pages = Math.max(1, Math.ceil(total / perPage));
    var start = (currentPage - 1) * perPage;
    var end = Math.min(start + perPage, total);
    pagination.innerHTML = ''
      + '<div class="pg-row">'
      + '<div class="pg-info">Showing ' + (total ? start + 1 : 0) + '–' + end + ' of ' + total + ' students</div>'
      + '<div class="pg-nav">'
      + '<button type="button" class="pg-btn" data-dir="-1"' + (currentPage === 1 ? ' disabled' : '') + '>&#8249;</button>'
      + '<span class="pg-current">' + currentPage + ' / ' + pages + '</span>'
      + '<button type="button" class="pg-btn" data-dir="1"' + (currentPage === pages ? ' disabled' : '') + '>&#8250;</button>'
      + '</div></div>';
    pagination.querySelectorAll('.pg-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        currentPage = Math.max(1, Math.min(pages, currentPage + (parseInt(btn.getAttribute('data-dir'), 10) || 0)));
        apply();
      });
    });
  }

  function apply() {
    var state = statusFilter ? statusFilter.value : 'all';
    var words = search ? search.value.trim().toLowerCase().split(/\s+/).filter(Boolean) : [];
    // "All students" means the expected ones; guests only show under their own filter.
    var matched = rows.filter(function (row) {
      var rowState = row.getAttribute('data-state');
      if (state === 'all' ? rowState === 'guest' : rowState !== state) return false;
      var text = row.getAttribute('data-search') || '';
      return words.every(function (w) { return text.indexOf(w) !== -1; });
    });
    var pages = Math.max(1, Math.ceil(matched.length / perPage));
    if (currentPage > pages) currentPage = pages;
    var start = (currentPage - 1) * perPage;
    rows.forEach(function (row) {
      var i = matched.indexOf(row);
      row.hidden = i < start || i >= start + perPage;
    });
    if (guestCard) {
      guestCard.classList.toggle('active', state === 'guest');
      guestCard.setAttribute('aria-pressed', state === 'guest' ? 'true' : 'false');
    }
    // With nobody to list at all, say why (the server's message when no student is expected);
    // otherwise the filters or search hid them.
    if (emptyRow) {
      emptyRow.hidden = matched.length > 0;
      var nobody = state === 'guest' ? !hasGuests : !hasExpected;
      emptyRow.querySelector('td').textContent = !nobody
        ? 'No students match these filters.'
        : (state === 'guest' ? 'No guests have recorded attendance in this session.' : serverEmptyText);
    }
    renderPagination(matched.length);
  }

  function reset() { currentPage = 1; apply(); }
  if (statusFilter) statusFilter.addEventListener('change', reset);
  // The Guests card switches to the guest list, and a second click goes back to everyone.
  if (guestCard && statusFilter) guestCard.addEventListener('click', function () {
    statusFilter.value = statusFilter.value === 'guest' ? 'all' : 'guest';
    reset();
    table.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  if (search) search.addEventListener('input', reset);
  if (clearBtn) clearBtn.addEventListener('click', function () {
    if (statusFilter) statusFilter.value = 'all';
    if (search) search.value = '';
    reset();
  });
  apply();
})();
