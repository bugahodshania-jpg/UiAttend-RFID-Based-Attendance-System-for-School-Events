(function () {
  var input = document.getElementById('scanned-uid-search');
  var table = document.getElementById('scanned-uids-table');
  var tbody = table ? table.querySelector('tbody') : null;
  var pagination = document.getElementById('scanned-pagination');
  if (!tbody) return;

  var currentPage = 1;
  var perPage = window.UiPageSize ? UiPageSize.register('scanned-pagination', pagination, 10, function (size) { perPage = size; currentPage = 1; applyPage(); }) : 10;

  function rows() {
    return Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (row) {
      return !row.getAttribute('data-empty');
    });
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
      + '<div class="pg-info">Showing ' + (total > 0 ? (start + 1) : 0) + '–' + end + ' of ' + total + ' UIDs</div>'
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
    rows().forEach(function (row) {
      var index = matched.indexOf(row);
      row.style.display = (index >= start && index < end) ? '' : 'none';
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

  applyPage();
})();
