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
  var modal   = document.getElementById('view-modal');
  if (!modal) return;
  var closeBtn  = document.getElementById('view-modal-close');
  var dismissBtn = document.getElementById('view-modal-dismiss');
  var fields = ['name','username','role','userid','email','dob','age','sex','registered','address'];

  function openModal(btn){
    fields.forEach(function(f){
      var el = document.getElementById('vm-' + f);
      if (el) el.textContent = btn.getAttribute('data-' + f) || '\u2014';
    });
    var avatar = document.getElementById('vm-avatar');
    if (avatar && btn.getAttribute('data-name')) {
      avatar.textContent = btn.getAttribute('data-name').trim().charAt(0).toUpperCase();
    }
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
  }

  function closeModal(){
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  document.querySelectorAll('.btn-view').forEach(function(btn){
    btn.addEventListener('click', function(){ openModal(btn); });
  });
closeBtn  && closeBtn.addEventListener('click', closeModal);
  dismissBtn && dismissBtn.addEventListener('click', closeModal);
  modal.addEventListener('click', function(e){ if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeModal(); });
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

function openRequestDeleteModal(id, name, username) {
  var modal = document.getElementById('request-delete-modal');
  var nameEl = document.getElementById('request-delete-name');
  var userEl = document.getElementById('request-delete-user');
  var targetEl = document.getElementById('request-delete-target');
  if (!modal) return;
  nameEl.textContent = name;
  userEl.textContent = username;
  targetEl.value = id;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openCancelModal(id, name, username) {
  var modal = document.getElementById('cancel-modal');
  if (!modal) return;
  document.getElementById('cancel-target').value = id;
  document.getElementById('cancel-name').textContent = name;
  document.getElementById('cancel-user').textContent = username;
  document.querySelectorAll('.confirm-overlay.open').forEach(function (o) {
    if (o.id !== 'cancel-modal') o.classList.remove('open');
  });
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
  document.getElementById('request-delete-cancel') && document.getElementById('request-delete-cancel').addEventListener('click', function() { closeModal('request-delete-modal'); });
  document.getElementById('cancel-cancel') && document.getElementById('cancel-cancel').addEventListener('click', function() { closeModal('cancel-modal'); });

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
    if (url.searchParams.has('requested')) url.searchParams.delete('requested');
    if (url.searchParams.has('cancelled')) url.searchParams.delete('cancelled');
    var cleaned = url.search.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }
});

function openReasonModal() {
  var modal = document.getElementById('reason-modal');
  var textarea = document.getElementById('reason-input');
  var confirmBtn = document.getElementById('reason-confirm');
  var proof = document.getElementById('delete-proof');
  if (!modal) return;
  if (textarea) {
    textarea.value = '';
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
  }
  if (proof) proof.closest('[data-proof-upload]').dispatchEvent(new Event('proof:reset'));
  if (confirmBtn) confirmBtn.disabled = true;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
  if (textarea) textarea.focus();
}

function closeReasonModal() {
  var modal = document.getElementById('reason-modal');
  if (!modal) return;
  modal.classList.remove('open');
  modal.setAttribute('aria-hidden', 'true');
}

function submitDeleteRequest() {
  var textarea = document.getElementById('reason-input');
  var proof = document.getElementById('delete-proof');
  var hidden = document.getElementById('delete-reason');
  if (!textarea || !hidden || !window.deletionReasonIsValid(textarea.value) || !proof || !proof.files.length || proof.dataset.valid === 'false') return;
  hidden.value = textarea.value.trim();
  closeReasonModal();
  requirePassword('request-delete-form');
}

document.addEventListener('DOMContentLoaded', function() {
  var reasonTextarea = document.getElementById('reason-input');
  var reasonConfirm = document.getElementById('reason-confirm');
  var reasonCancel = document.getElementById('reason-cancel');
  var proof = document.getElementById('delete-proof');
  function updateReasonConfirm() {
    if (reasonConfirm) reasonConfirm.disabled = !window.deletionReasonIsValid(reasonTextarea.value) || !proof.files.length || proof.dataset.valid === 'false';
  }
  if (reasonTextarea) {
    reasonTextarea.addEventListener('input', updateReasonConfirm);
  }
  if (proof) proof.addEventListener('change', updateReasonConfirm);
  if (reasonConfirm) reasonConfirm.addEventListener('click', submitDeleteRequest);
  if (reasonCancel) reasonCancel.addEventListener('click', closeReasonModal);
});
