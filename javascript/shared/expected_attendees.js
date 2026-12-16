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
  var pagination = document.getElementById('expected-pagination');
  var emptyRow = tbody.querySelector('tr[data-empty]');
  var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-state]'));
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
    var matched = rows.filter(function (row) {
      if (state !== 'all' && row.getAttribute('data-state') !== state) return false;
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
    // With no students at all, the server's own message stays; otherwise say the filters hid them.
    if (emptyRow && rows.length) {
      emptyRow.hidden = matched.length > 0;
      emptyRow.querySelector('td').textContent = 'No students match these filters.';
    }
    renderPagination(matched.length);
  }

  function reset() { currentPage = 1; apply(); }
  if (statusFilter) statusFilter.addEventListener('change', reset);
  if (search) search.addEventListener('input', reset);
  if (clearBtn) clearBtn.addEventListener('click', function () {
    if (statusFilter) statusFilter.value = 'all';
    if (search) search.value = '';
    reset();
  });
  apply();
})();
