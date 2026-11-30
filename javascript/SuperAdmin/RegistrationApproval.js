// Disable browser back navigation while on the dashboard (logged-in state)
(function disableBackOnDashboard(){
  try {
    if (window.history && window.history.pushState) {
      window.history.pushState(null, document.title, window.location.href);
      window.onpopstate = function(){ history.go(1); };
    }
  } catch(e) {}
})();

// Sidebar toggle (mobile drawer)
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

  // Account popover (opens from the profile panel)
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
});

// ============ REGISTRATION APPROVAL ============

// Filter select + User ID search + Pagination
document.addEventListener('DOMContentLoaded', function(){
  var filterSel = document.getElementById('approval-filter');
  var rows = document.querySelectorAll('#approval-table tbody tr[data-status]');
  var emptyRow = document.getElementById('no-filter-match');
  var searchInput = document.getElementById('user-id-search');
  var paginationEl = document.getElementById('approval-pagination');

  var activeFilter = 'all';
  var query = '';
  var currentPage = 1;
  var perPage = window.UiPageSize ? UiPageSize.register('approval-pagination', paginationEl, 5, function (size) { perPage = size; currentPage = 1; applyFilters(); }) : 5;

  function getFilteredRows() {
    var q = query.trim().toLowerCase();
    var matched = [];
    rows.forEach(function(row){
      var rowStatus = row.getAttribute('data-status');
      var rowUserId = (row.getAttribute('data-user-id') || '').toLowerCase();
      var matchStatus = (activeFilter === 'all') || (rowStatus === activeFilter);
      var matchId = (q === '') || (rowUserId.indexOf(q) !== -1);
      if (matchStatus && matchId) matched.push(row);
    });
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

    paginationEl.querySelectorAll('.pg-btn').forEach(function(btn){
      btn.addEventListener('click', function(){
        var dir = parseInt(this.getAttribute('data-dir'), 10);
        currentPage = Math.max(1, Math.min(totalPages, currentPage + dir));
        applyFilters();
      });
    });
  }

  function applyFilters() {
    var matched = getFilteredRows();
    var totalFiltered = matched.length;
    var totalPages = Math.ceil(totalFiltered / perPage);
    if (totalPages < 1) totalPages = 1;
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * perPage;
    var end = start + perPage;

    rows.forEach(function(row){ row.style.display = 'none'; });
    matched.forEach(function(row, idx){
      row.style.display = (idx >= start && idx < end) ? '' : 'none';
    });

    if (emptyRow) {
      emptyRow.style.display = (totalFiltered === 0 && rows.length > 0) ? '' : 'none';
    }
    renderPagination(totalFiltered);
  }

  if (filterSel) {
    filterSel.addEventListener('change', function(){
      activeFilter = this.value;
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

  applyFilters();
});

// Applicant view modal
(function applicantModal(){
  var modal = document.getElementById('view-modal');
  if (!modal) return;
  var closeBtn = document.getElementById('view-close');

  function dash(val) {
    var v = String(val == null ? '' : val).trim();
    return v !== '' && v !== '—' ? v : '\u2014';
  }

  function setText(id, value) {
    var el = document.getElementById(id);
    if (el) el.textContent = dash(value);
  }

  function roleLabel(role) {
    if (role === 'SuperAdmin') return 'Super Admin';
    return role || '\u2014';
  }

  function openModal(btn){
    setText('view-userid', btn.getAttribute('data-userid'));
    setText('view-fullname-pi', btn.getAttribute('data-name'));
    setText('view-sex', btn.getAttribute('data-sex'));
    setText('view-dob', btn.getAttribute('data-dob'));
    setText('view-age', btn.getAttribute('data-age'));
    setText('view-address', btn.getAttribute('data-address'));
    setText('view-username', btn.getAttribute('data-username'));
    setText('view-email', btn.getAttribute('data-email'));
    setText('view-role-text', roleLabel(btn.getAttribute('data-role')));
    setText('view-registered', btn.getAttribute('data-registered'));

    var status = btn.getAttribute('data-status') || '';
    var approvalEl = document.getElementById('view-approval');
    if (approvalEl) {
      approvalEl.textContent = dash(status);
      approvalEl.className = 'view-badge';
      if (status === 'Approved') approvalEl.classList.add('badge-green');
      else if (status === 'Rejected') approvalEl.classList.add('badge-red');
      else approvalEl.classList.add('badge-yellow');
    }

    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
  }

  function closeViewModal(){
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  document.addEventListener('click', function(e){
    var btn = e.target.closest ? e.target.closest('.btn-view') : null;
    if (!btn || btn.disabled) return;
    e.preventDefault();
    openModal(btn);
  });
  closeBtn && closeBtn.addEventListener('click', closeViewModal);
})();

// Global navigation helpers
const getHome = () => { window.location.href = "../home.php"; };
const getLogout = () => { window.location.href = "../../server/logout.php"; };

// Approve / Reject confirm modals
function openApproveModal(id, name, username) {
  var modal = document.getElementById('approve-modal');
  var nameEl = document.getElementById('approve-name');
  var userEl = document.getElementById('approve-user');
  var targetEl = document.getElementById('approve-target');
  if (!modal) return;
  nameEl.textContent = name;
  userEl.textContent = username;
  targetEl.value = id;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openRejectModal(id, name, username) {
  var modal = document.getElementById('reject-modal');
  var nameEl = document.getElementById('reject-name');
  var userEl = document.getElementById('reject-user');
  var targetEl = document.getElementById('reject-target');
  if (!modal) return;
  nameEl.textContent = name;
  userEl.textContent = username;
  targetEl.value = id;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openDeleteModal(id, name, username) {
  var modal = document.getElementById('delete-modal');
  var nameEl = document.getElementById('delete-name');
  var userEl = document.getElementById('delete-user');
  var targetEl = document.getElementById('delete-target');
  if (!modal) return;
  document.querySelectorAll('.confirm-overlay.open').forEach(function (o) {
    if (o.id !== 'delete-modal') o.classList.remove('open');
  });
  nameEl.textContent = name;
  userEl.textContent = username;
  targetEl.value = id;
  var reasonEl = document.getElementById('delete-registration-reason');
  if (reasonEl) { reasonEl.value = ''; reasonEl.dispatchEvent(new Event('input', { bubbles: true })); }
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openCancelModal(id, name, username) {
  var modal = document.getElementById('cancel-modal');
  if (!modal) return;
  document.querySelectorAll('.confirm-overlay.open').forEach(function (o) {
    if (o.id !== 'cancel-modal') o.classList.remove('open');
  });
  document.getElementById('cancel-target').value = id;
  document.getElementById('cancel-name').textContent = name;
  document.getElementById('cancel-user').textContent = username;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

document.addEventListener('DOMContentLoaded', function() {
  function closeModal(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.remove('open');
    m.setAttribute('aria-hidden', 'true');
  }

  document.getElementById('approve-cancel') && document.getElementById('approve-cancel').addEventListener('click', function() { closeModal('approve-modal'); });
  document.getElementById('reject-cancel') && document.getElementById('reject-cancel').addEventListener('click', function() { closeModal('reject-modal'); });
  document.getElementById('delete-cancel') && document.getElementById('delete-cancel').addEventListener('click', function() { closeModal('delete-modal'); });
  document.getElementById('cancel-cancel') && document.getElementById('cancel-cancel').addEventListener('click', function() { closeModal('cancel-modal'); });
  document.getElementById('view-close') && document.getElementById('view-close').addEventListener('click', function() { closeModal('view-modal'); });

  document.querySelectorAll('.confirm-overlay').forEach(function(overlay) {
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) closeModal(overlay.id);
    });
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.confirm-overlay.open').forEach(function(m) { closeModal(m.id); });
    }
  });

  // Auto-dismiss flash notice
  var flash = document.querySelector('.flash-notice');
  if (flash) setTimeout(function() { flash.style.display = 'none'; }, 4000);

  // Strip flash query params from the URL so reloads don't re-show the message
  if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    if (url.searchParams.has('done')) url.searchParams.delete('done');
    if (url.searchParams.has('deleted')) url.searchParams.delete('deleted');
    if (url.searchParams.has('cancelled')) url.searchParams.delete('cancelled');
    var cleaned = url.search.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }
});
