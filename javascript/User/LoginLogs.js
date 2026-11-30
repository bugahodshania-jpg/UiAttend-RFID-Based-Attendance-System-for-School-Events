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
    if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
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

  // Month + date filter + pagination
  (function initLogFilters(){
    var monthSel = document.getElementById('month-filter');
    var dateSel  = document.getElementById('date-filter');
    var rows = document.querySelectorAll('.logs-table tbody tr[data-month]');
    var emptyRow = document.getElementById('no-filter-match');
    var paginationEl = document.getElementById('logs-pagination');
    if (!monthSel || !dateSel) return;

    var activeMonth = 'all';
    var activeDate  = 'all';
    var currentPage = 1;
    var perPage = window.UiPageSize ? UiPageSize.register('logs-pagination', paginationEl, 10, function (size) { perPage = size; currentPage = 1; applyFilters(); }) : 10;

    function buildDateOptions(month) {
      var opts = [['all', 'All Dates']];
      var seen = {};
      for (var i = 0; i < rows.length; i++) {
        var m = rows[i].getAttribute('data-month');
        if (month !== 'all' && m !== month) continue;
        var d = rows[i].getAttribute('data-date');
        if (!d || seen[d]) continue;
        seen[d] = true;
        opts.push([d, formatDate(d)]);
      }
      opts.sort(function(a, b){ return b[0] < a[0] ? -1 : (b[0] > a[0] ? 1 : 0); });

      var html = '<option value="all" selected>All Dates</option>';
      for (var j = 0; j < opts.length; j++) {
        if (opts[j][0] === 'all') continue;
        html += '<option value="' + opts[j][0] + '">' + opts[j][1] + '</option>';
      }
      dateSel.innerHTML = html;
    }

    function formatDate(d) {
      var p = d.split('-');
      var months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
      return months[(parseInt(p[1], 10) - 1)] + ' ' + parseInt(p[2], 10) + ', ' + p[0];
    }

    function formatMonth(m) {
      var p = m.split('-');
      var months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
      return months[(parseInt(p[1], 10) - 1)] + ' ' + p[0];
    }

    // Build month select from available rows (most recent first)
    (function buildMonthOptions(){
      var seen = {};
      var opts = [];
      for (var i = 0; i < rows.length; i++) {
        var m = rows[i].getAttribute('data-month');
        if (!m || seen[m]) continue;
        seen[m] = true;
        var c = 0;
        for (var k = 0; k < rows.length; k++) if (rows[k].getAttribute('data-month') === m) c++;
        opts.push([m, c]);
      }
      opts.sort(function(a, b){ return b[0] < a[0] ? -1 : (b[0] > a[0] ? 1 : 0); });

      var html = '<option value="all">All Months (' + rows.length + ')</option>';
      for (var j = 0; j < opts.length; j++) {
        html += '<option value="' + opts[j][0] + '">' + formatMonth(opts[j][0]) + ' (' + opts[j][1] + ')</option>';
      }
      monthSel.innerHTML = html;
    })();

    buildDateOptions('all');

    function getFilteredRows() {
      var matched = [];
      for (var i = 0; i < rows.length; i++) {
        var m = rows[i].getAttribute('data-month');
        var d = rows[i].getAttribute('data-date');
        var okMonth = (activeMonth === 'all') || (m === activeMonth);
        var okDate  = (activeDate === 'all') || (d === activeDate);
        if (okMonth && okDate) matched.push(rows[i]);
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

    monthSel.addEventListener('change', function(){
      activeMonth = this.value;
      activeDate = 'all';
      currentPage = 1;
      buildDateOptions(activeMonth);
      applyFilters();
    });

    dateSel.addEventListener('change', function(){
      activeDate = this.value;
      currentPage = 1;
      applyFilters();
    });

    applyFilters();
  })();
});

// Global navigation helpers
const getHome = () => { window.location.href = "../home.php"; };
const getLogout = () => { window.location.href = "../../server/logout.php"; };