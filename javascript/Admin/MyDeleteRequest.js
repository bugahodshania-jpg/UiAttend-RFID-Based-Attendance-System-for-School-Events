(function disableBackOnDashboard(){
  try {
    if (window.history && window.history.pushState) {
      window.history.pushState(null, document.title, window.location.href);
      window.onpopstate = function(){ history.go(1); };
    }
  } catch(e) {}
})();

function openCancelModal(id, label, username) {
  var modal = document.getElementById('cancel-modal');
  if (!modal) return;
  document.getElementById('cancel-target').value = id;
  document.getElementById('cancel-name').textContent = label;
  document.getElementById('cancel-user').textContent = username;
  document.querySelectorAll('.confirm-overlay.open').forEach(function (o) {
    if (o.id !== 'cancel-modal') o.classList.remove('open');
  });
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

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

  (function initCancelModal(){
    var modal = document.getElementById('cancel-modal');
    if (!modal) return;
    var cancelBtn = document.getElementById('cancel-cancel');
    function closeCancel(){
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
    }
    if (cancelBtn) cancelBtn.addEventListener('click', closeCancel);
    modal.addEventListener('click', function(e){
      if (e.target === modal) closeCancel();
    });
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && modal.classList.contains('open')) closeCancel();
    });
  })();

  (function initRequestFilters(){
    var filterSel = document.getElementById('request-filter');
    var rows = document.querySelectorAll('.logs-table tbody tr[data-status]');
    var emptyRow = document.getElementById('no-filter-match');
    var searchInput = document.getElementById('request-search');
    var paginationEl = document.getElementById('requests-pagination');
    if (!filterSel) return;

    var exportButton = document.querySelector('.btn-export');
    if (exportButton) exportButton.addEventListener('click', function(){
      window.UiAttendTableExport(document.querySelector('.logs-table'), getFilteredRows(), 'my-deletion-requests');
    });

    var activeStatus = filterSel.value;
    var query = '';
    var currentPage = 1;
    var perPage = window.UiPageSize ? UiPageSize.register('requests-pagination', paginationEl, 10, function (size) { perPage = size; currentPage = 1; applyFilters(); }) : 10;

    function getFilteredRows() {
      var q = query.trim().toLowerCase();
      var matched = [];
      for (var i = 0; i < rows.length; i++) {
        var rowStatus = rows[i].getAttribute('data-status');
        var rowLabel = (rows[i].getAttribute('data-label') || '').toLowerCase();
        var rowType = (rows[i].getAttribute('data-type') || '').toLowerCase();
        var matchStatus = (activeStatus === 'All') ? true : (rowStatus === activeStatus);
        var matchQuery = (q === '') || (rowLabel.indexOf(q) !== -1) || (rowType.indexOf(q) !== -1);
        if (matchStatus && matchQuery) matched.push(rows[i]);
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
      html += '<div class="pg-info">Showing ' + (totalFiltered > 0 ? (start + 1) : 0) + '&ndash;' + end + ' of ' + totalFiltered + ' requests</div>';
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

    if (searchInput) {
      searchInput.addEventListener('input', function(){
        query = this.value;
        currentPage = 1;
        applyFilters();
      });
    }

    applyFilters();
  })();
});

const getHome = () => { window.location.href = "../home.php"; };
const getLogout = () => { window.location.href = "../../server/logout.php"; };

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.toast-success').forEach(function(toast) {
    setTimeout(function() { toast.style.display = 'none'; }, 4000);
  });

  if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    if (url.searchParams.has('requested')) url.searchParams.delete('requested');
    if (url.searchParams.has('cancelled')) url.searchParams.delete('cancelled');
    var cleaned = url.search.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }
});
