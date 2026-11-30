// Disable browser back navigation while on the dashboard (logged-in state)
(function disableBackOnDashboard(){
  try {
    if (window.history && window.history.pushState) {
      window.history.pushState(null, document.title, window.location.href);
      window.onpopstate = function(){ history.go(1); };
    }
  } catch(e) {}
})();

// Sidebar toggle (mobile drawer) + account popover
document.addEventListener('DOMContentLoaded', function(){
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebar-overlay');
  var toggle  = document.getElementById('menu-toggle');

  function closeSidebar(){
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
  }

  if (toggle && sidebar && overlay) {
    toggle.addEventListener('click', function(){
      sidebar.classList.add('open');
      overlay.classList.add('show');
    });
    overlay.addEventListener('click', closeSidebar);
  }

  var profileBtn = document.getElementById('profile-btn');
  var popover    = document.getElementById('account-drawer');

  function closeAccount(){
    if (!popover) return;
    popover.classList.remove('open');
    popover.setAttribute('aria-hidden', 'true');
    profileBtn.setAttribute('aria-expanded', 'false');
  }

  if (profileBtn && popover) {
    profileBtn.addEventListener('click', function(e){
      e.stopPropagation();
      var isOpen = popover.classList.toggle('open');
      popover.setAttribute('aria-hidden', String(!isOpen));
      profileBtn.setAttribute('aria-expanded', String(isOpen));
    });
    document.addEventListener('click', function(e){
      if (!popover.classList.contains('open')) return;
      if (popover.contains(e.target)) return;
      closeAccount();
    });
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape') closeAccount();
    });
  }

  // Type, role, status, search, date range, and pagination
  (function initLogFilters(){
    var typeSel = document.getElementById('login-type-filter');
    var roleSel = document.getElementById('login-role-filter');
    var filterSel = document.getElementById('login-filter');
    var rows = document.querySelectorAll('.logs-table tbody tr[data-status]');
    var emptyRow = document.getElementById('no-filter-match');
    var searchInput = document.getElementById('log-search');
    var fromInput = document.getElementById('date-from');
    var toInput = document.getElementById('date-to');
    var clearDateBtn = document.getElementById('date-clear');
    var paginationEl = document.getElementById('logs-pagination');
    if (!filterSel) return;

    var exportButton = document.querySelector('.btn-export');
    if (exportButton) exportButton.addEventListener('click', function(){
      window.UiAttendTableExport(document.querySelector('.logs-table'), getFilteredRows(), 'superadmin-login-logs');
    });

    var activeType = typeSel ? typeSel.value : 'All';
    var activeRole = roleSel ? roleSel.value : 'All';
    var activeStatus = filterSel.value;
    var query = '';
    var dateFrom = '';
    var dateTo = '';
    var currentPage = 1;
    var perPage = window.UiPageSize ? UiPageSize.register('logs-pagination', paginationEl, 10, function (size) { perPage = size; currentPage = 1; applyFilters(); }) : 10;

    try {
      var params = new URLSearchParams(window.location.search);
      var urlStatus = params.get('status');
      var urlType = params.get('type');
      if (urlStatus) {
        filterSel.value = urlStatus;
        activeStatus = filterSel.value;
      }
      if (urlType && typeSel) {
        typeSel.value = urlType;
        activeType = typeSel.value;
      }
    } catch (e) {}

    function getFilteredRows() {
      var q = query.trim().toLowerCase();
      var matched = [];
      for (var i = 0; i < rows.length; i++) {
        var rowType = rows[i].getAttribute('data-type') || 'Login';
        var rowRole = rows[i].getAttribute('data-role') || '';
        var rowStatus = rows[i].getAttribute('data-status');
        var rowUser = (rows[i].getAttribute('data-user') || '').toLowerCase();
        var rowUserId = (rows[i].getAttribute('data-user-id') || '').toLowerCase();
        var rowIp = (rows[i].getAttribute('data-ip') || '').toLowerCase();
        var rowDate = rows[i].getAttribute('data-date') || '';
        var matchType = (activeType === 'All') ? true : (rowType === activeType);
        var matchRole = (activeRole === 'All') || (rowRole === activeRole);
        var matchStatus = (activeStatus === 'All') ? true : (rowStatus === activeStatus);
        var matchQuery = (q === '') || (rowUser.indexOf(q) !== -1) || (rowUserId.indexOf(q) !== -1) || (rowIp.indexOf(q) !== -1);
        var matchFrom = (dateFrom === '') || (rowDate >= dateFrom);
        var matchTo = (dateTo === '') || (rowDate <= dateTo);
        if (matchType && matchRole && matchStatus && matchQuery && matchFrom && matchTo) matched.push(rows[i]);
      }
      return matched;
    }

    function renderPagination(totalFiltered) {
      if (!paginationEl) return;
      var totalPages = Math.ceil(totalFiltered / perPage);
      if (totalPages < 1) totalPages = 1;
      if (currentPage > totalPages) currentPage = totalPages;
      var start = (currentPage - 1) * perPage;
      var end = Math.min(start + perPage, totalFiltered);

      var html = '';
      html += '<div class="pg-row">';
      html += '<div class="pg-info">Showing ' + (totalFiltered > 0 ? (start + 1) : 0) + '&ndash;' + end + ' of ' + totalFiltered + ' entries</div>';
      html += '<div class="pg-nav">';
      html += '<button class="pg-btn pg-prev" data-dir="-1"' + (currentPage === 1 ? ' disabled' : '') + '>&#8249;</button>';
      html += '<span class="pg-current">' + currentPage + ' / ' + totalPages + '</span>';
      html += '<button class="pg-btn pg-next" data-dir="1"' + (currentPage === totalPages ? ' disabled' : '') + '>&#8250;</button>';
      html += '</div>';
      html += '</div>';
      paginationEl.innerHTML = html;

      var btns = paginationEl.querySelectorAll('.pg-btn');
      for (var b = 0; b < btns.length; b++) {
        btns[b].addEventListener('click', function(){
          var dir = parseInt(this.getAttribute('data-dir'), 10);
          currentPage = Math.max(1, Math.min(totalPages, currentPage + dir));
          applyFilters();
        });
      }
    }

    function applyFilters() {
      var matched = getFilteredRows();
      var totalFiltered = matched.length;
      var totalPages = Math.ceil(totalFiltered / perPage);
      if (totalPages < 1) totalPages = 1;
      if (currentPage > totalPages) currentPage = totalPages;
      var start = (currentPage - 1) * perPage;
      var end = start + perPage;

      for (var i = 0; i < rows.length; i++) rows[i].style.display = 'none';
      for (var j = 0; j < matched.length; j++) {
        matched[j].style.display = (j >= start && j < end) ? '' : 'none';
      }

      if (emptyRow) {
        emptyRow.style.display = (totalFiltered === 0 && rows.length > 0) ? '' : 'none';
      }
      renderPagination(totalFiltered);
    }

    filterSel.addEventListener('change', function(){
      activeStatus = this.value;
      currentPage = 1;
      applyFilters();
    });

    if (roleSel) {
      roleSel.addEventListener('change', function(){
        activeRole = this.value;
        currentPage = 1;
        applyFilters();
      });
    }

    if (typeSel) {
      typeSel.addEventListener('change', function(){
        activeType = this.value;
        currentPage = 1;
        applyFilters();
      });
    }

    if (searchInput) {
      searchInput.addEventListener('input', function(){
        query = this.value;
        currentPage = 1;
        applyFilters();
      });
    }

    if (fromInput) {
      fromInput.addEventListener('change', function(){
        dateFrom = this.value;
        currentPage = 1;
        applyFilters();
      });
    }

    if (toInput) {
      toInput.addEventListener('change', function(){
        dateTo = this.value;
        currentPage = 1;
        applyFilters();
      });
    }

    if (clearDateBtn) {
      clearDateBtn.addEventListener('click', function(){
        if (fromInput) fromInput.value = '';
        if (toInput) toInput.value = '';
        dateFrom = '';
        dateTo = '';
        currentPage = 1;
        applyFilters();
      });
    }

    applyFilters();
  })();
});

// Global navigation helpers
const getHome = () => { window.location.href = "../home.php"; };
const getLogout = () => { window.location.href = "../../server/logout.php"; };

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.toast-success').forEach(function(toast) {
    setTimeout(function() { toast.style.display = 'none'; }, 4000);
  });

  if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    if (url.searchParams.has('deleted')) url.searchParams.delete('deleted');
    var cleaned = url.search.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }
});
