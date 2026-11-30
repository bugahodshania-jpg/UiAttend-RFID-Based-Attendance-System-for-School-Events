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

  // Role filter dropdown + Staging + account search + Pagination
  (function initUserFilters(){
    var roleFilter = document.getElementById('role-filter');
    var statusFilter = document.getElementById('status-filter');
    var stagingTab = document.getElementById('staging-tab');
    var rows = document.querySelectorAll('.users-table tbody tr[data-role]');
    var emptyRow = document.getElementById('no-filter-match');
    var searchInput = document.getElementById('user-id-search');
    var paginationEl = document.getElementById('users-pagination');
    var listTitle = document.getElementById('users-list-title');
    var listSubtitle = document.getElementById('users-list-subtitle');
    if (!roleFilter) return;

    var activeRole = roleFilter.value || 'All';
    var activeStatus = statusFilter ? (statusFilter.value || 'All') : 'All';
    var stagingOnly = false;
    var query = '';
    var currentPage = 1;
    var perPage = window.UiPageSize ? UiPageSize.register('users-pagination', paginationEl, 10, function (size) { perPage = size; currentPage = 1; applyFilters(); }) : 10;
    var defaultTitle = listTitle ? listTitle.textContent : '';
    var defaultSubtitle = listSubtitle ? listSubtitle.textContent : '';

    function isStagingStatus(status) {
      return status === 'Awaiting First Login' || status === 'Incomplete';
    }

    function roleBucket(role) {
      var bucket = role === 'Student' ? 'User' : role;
      return roleFilter.querySelector('option[value="' + bucket + '"]') ? bucket : null;
    }

    function matchesView(isStaging) {
      return stagingOnly ? isStaging : !isStaging;
    }

    function matchesRole(role) {
      return activeRole === 'All' || (role === 'Student' ? 'User' : role) === activeRole;
    }

    function matchesStatus(status) {
      return activeStatus === 'All' || status === activeStatus;
    }

    function countStagingAll() {
      var n = 0;
      for (var i = 0; i < rows.length; i++) {
        if (isStagingStatus(rows[i].getAttribute('data-account-status') || '')) n++;
      }
      return n;
    }

    function countSummaryRoles() {
      var counts = { total: 0, SuperAdmin: 0, Admin: 0, User: 0 };
      for (var i = 0; i < rows.length; i++) {
        var rowStatus = rows[i].getAttribute('data-account-status') || '';
        if (!matchesView(isStagingStatus(rowStatus))) continue;
        counts.total++;
        var role = rows[i].getAttribute('data-role');
        if (role === 'SuperAdmin') counts.SuperAdmin++;
        else if (role === 'Admin') counts.Admin++;
        else if (role === 'User' || role === 'Student') counts.User++;
      }
      return counts;
    }

    function setStatValue(id, value) {
      var el = document.getElementById(id);
      if (el) el.textContent = String(value);
    }

    function updateSummaryCards() {
      var counts = countSummaryRoles();
      setStatValue('stat-total', counts.total);
      setStatValue('stat-superadmins', counts.SuperAdmin);
      setStatValue('stat-admins', counts.Admin);
      setStatValue('stat-users', counts.User);
    }

    function countRoles(forStaging) {
      var counts = { All: 0 };
      for (var o = 0; o < roleFilter.options.length; o++) {
        counts[roleFilter.options[o].value] = 0;
      }
      for (var i = 0; i < rows.length; i++) {
        var isStaging = isStagingStatus(rows[i].getAttribute('data-account-status') || '');
        if (Boolean(forStaging) !== isStaging) continue;
        var rowStatus = rows[i].getAttribute('data-account-status') || '';
        if (activeStatus !== 'All' && rowStatus !== activeStatus) continue;
        counts.All++;
        var bucket = roleBucket(rows[i].getAttribute('data-role'));
        if (bucket && typeof counts[bucket] === 'number') counts[bucket]++;
      }
      return counts;
    }

    function countStatuses() {
      var counts = { All: 0 };
      for (var i = 0; i < rows.length; i++) {
        var rowStatus = rows[i].getAttribute('data-account-status') || '';
        var isStaging = isStagingStatus(rowStatus);
        if (!matchesView(isStaging)) continue;
        if (!matchesRole(rows[i].getAttribute('data-role'))) continue;
        counts.All++;
        counts[rowStatus] = (counts[rowStatus] || 0) + 1;
      }
      return counts;
    }

    function updateStatusOptionCounts() {
      if (!statusFilter) return;
      var counts = countStatuses();
      var selectedValid = activeStatus === 'All';
      for (var i = 0; i < statusFilter.options.length; i++) {
        var opt = statusFilter.options[i];
        var mode = opt.getAttribute('data-status-mode');
        var label = opt.getAttribute('data-status-label') || opt.value;
        var visible = !mode || (stagingOnly ? mode === 'staging' : mode === 'registered');
        opt.hidden = !visible;
        opt.disabled = !visible;
        if (!visible) continue;
        opt.textContent = label + ' (' + (counts[opt.value] || 0) + ')';
        if (opt.value === activeStatus) selectedValid = true;
      }
      if (!selectedValid) {
        activeStatus = 'All';
        statusFilter.value = 'All';
      }
    }

    function updateRoleOptionCounts() {
      var counts = countRoles(stagingOnly);
      for (var i = 0; i < roleFilter.options.length; i++) {
        var opt = roleFilter.options[i];
        var label = opt.getAttribute('data-role-label') || opt.value;
        opt.textContent = label + ' (' + (counts[opt.value] || 0) + ')';
      }
    }

    function updateStagingButton() {
      if (!stagingTab) return;
      var labelEl = stagingTab.querySelector('.staging-tab-label');
      var countEl = stagingTab.querySelector('.filter-count');
      stagingTab.classList.toggle('active', stagingOnly);
      stagingTab.classList.toggle('is-back', stagingOnly);
      stagingTab.setAttribute('aria-pressed', stagingOnly ? 'true' : 'false');
      if (stagingOnly) {
        if (labelEl) labelEl.textContent = 'Users Accounts';
        stagingTab.setAttribute('title', 'Show accounts that are not in staging');
        if (countEl) countEl.hidden = true;
      } else {
        if (labelEl) labelEl.textContent = 'Staging';
        stagingTab.setAttribute('title', 'Accounts awaiting first login or with incomplete data');
        if (countEl) {
          countEl.hidden = false;
          countEl.textContent = String(countStagingAll());
        }
      }
    }

    function normalizeSearch(value) {
      return String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function getFilteredRows() {
      var q = normalizeSearch(query);
      var nameTerms = q.replace(/[,.]/g, ' ').split(' ').filter(Boolean);
      var matched = [];
      for (var i = 0; i < rows.length; i++) {
        var rowRole = rows[i].getAttribute('data-role');
        var firstName = rows[i].getAttribute('data-first-name') || '';
        var middleName = rows[i].getAttribute('data-middle-name') || '';
        var lastName = rows[i].getAttribute('data-last-name') || '';
        var extensionName = rows[i].getAttribute('data-extension-name') || '';
        var fullName = [firstName, middleName, lastName, extensionName].filter(Boolean).join(' ');
        var shortName = [firstName, lastName].filter(Boolean).join(' ');
        var username = rows[i].getAttribute('data-username') || '';
        var nameText = normalizeSearch([fullName, shortName].join(' '));
        var searchText = normalizeSearch([rows[i].getAttribute('data-user-id') || '', username, '@' + username,
          rows[i].getAttribute('data-email') || '', fullName, shortName].join(' '));
        var rowStatus = rows[i].getAttribute('data-account-status') || '';
        var isStaging = isStagingStatus(rowStatus);
        var matchView = matchesView(isStaging) && matchesRole(rowRole) && matchesStatus(rowStatus);
        var matchSearch = q === '' || searchText.indexOf(q) !== -1 ||
          (nameTerms.length > 0 && nameTerms.every(function(term) { return nameText.indexOf(term) !== -1; }));
        if (matchView && matchSearch) matched.push(rows[i]);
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
      html += '<div class="pg-info">Showing ' + (totalFiltered > 0 ? (start + 1) : 0) + '&ndash;' + end + ' of ' + totalFiltered + ' users</div>';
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

      for (var i = 0; i < rows.length; i++) rows[i].style.display = 'none';
      for (var j = 0; j < matched.length; j++) {
        matched[j].style.display = (j >= start && j < end) ? '' : 'none';
      }

      if (emptyRow) {
        emptyRow.style.display = (totalFiltered === 0 && rows.length > 0) ? '' : 'none';
        var emptyCell = emptyRow.querySelector('.empty-state');
        if (emptyCell) {
          emptyCell.textContent = stagingOnly
            ? 'No staging accounts found.'
            : 'No users found for this filter.';
        }
      }
      renderPagination(totalFiltered);
      updateRoleOptionCounts();
      updateStatusOptionCounts();
      updateStagingButton();
      updateSummaryCards();

      roleFilter.classList.toggle('is-staging-mode', stagingOnly);
      if (statusFilter) statusFilter.classList.toggle('is-staging-mode', stagingOnly);
      if (listTitle) {
        listTitle.textContent = stagingOnly ? 'Staging Accounts' : defaultTitle;
      }
      if (listSubtitle) {
        listSubtitle.textContent = stagingOnly
          ? 'Filter staging accounts by role. These users have not logged in yet or still have incomplete data.'
          : defaultSubtitle;
      }
    }

    roleFilter.addEventListener('change', function(){
      activeRole = this.value || 'All';
      currentPage = 1;
      applyFilters();
    });

    if (statusFilter) {
      statusFilter.addEventListener('change', function(){
        activeStatus = this.value || 'All';
        currentPage = 1;
        applyFilters();
      });
    }

    if (stagingTab) {
      stagingTab.addEventListener('click', function(){
        stagingOnly = !stagingOnly;
        activeRole = 'All';
        activeStatus = 'All';
        roleFilter.value = 'All';
        if (statusFilter) statusFilter.value = 'All';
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
  })();
});

// Global navigation helpers
const getHome = () => { window.location.href = "../home.php"; };
const getLogout = () => { window.location.href = "../../server/logout.php"; };

// Block / Unblock / Delete confirm modals
function openBlockModal(id, name, username) {
  var modal = document.getElementById('block-modal');
  var nameEl = document.getElementById('block-name');
  var userEl = document.getElementById('block-user');
  var targetEl = document.getElementById('block-target');
  if (!modal) return;
  nameEl.textContent = name;
  userEl.textContent = username;
  targetEl.value = id;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openUnblockModal(id, name, username) {
  var modal = document.getElementById('unblock-modal');
  var nameEl = document.getElementById('unblock-name');
  var userEl = document.getElementById('unblock-user');
  var targetEl = document.getElementById('unblock-target');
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
  nameEl.textContent = name;
  userEl.textContent = username;
  targetEl.value = id;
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

  document.getElementById('block-cancel') && document.getElementById('block-cancel').addEventListener('click', function() { closeModal('block-modal'); });
  document.getElementById('unblock-cancel') && document.getElementById('unblock-cancel').addEventListener('click', function() { closeModal('unblock-modal'); });
  document.getElementById('delete-cancel') && document.getElementById('delete-cancel').addEventListener('click', function() { closeModal('delete-modal'); });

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

  // View modal close
  var viewClose = document.getElementById('view-close');
  if (viewClose) viewClose.addEventListener('click', function() { closeModal('view-modal'); });

  // Edit modal close
  var editCancel = document.getElementById('edit-cancel');
  if (editCancel) editCancel.addEventListener('click', function() { closeModal('edit-modal'); });

  // Edit form validation
  function showEditError(fieldId, message) {
    var input = document.getElementById(fieldId);
    if (!input) return;
    clearEditError(fieldId);
    var errorDiv = document.createElement('div');
    errorDiv.id = fieldId + '-error';
    errorDiv.className = 'field-error';
    errorDiv.textContent = message;
    var parent = input.closest('.view-field') || input.parentNode;
    parent.appendChild(errorDiv);
    input.style.borderColor = '#dc2626';
  }

  function clearEditError(fieldId) {
    var existing = document.getElementById(fieldId + '-error');
    if (existing) existing.remove();
    var input = document.getElementById(fieldId);
    if (input) input.style.borderColor = '';
  }

  function validateEditRequired(fieldId, label) {
    var input = document.getElementById(fieldId);
    if (!input) return true;
    if (!String(input.value || '').trim()) {
      showEditError(fieldId, label + ' is required');
      return false;
    }
    clearEditError(fieldId);
    return true;
  }

  function validateEditEmail() {
    var input = document.getElementById('edit-email');
    if (!input) return true;
    if (!String(input.value || '').trim()) {
      showEditError('edit-email', 'Email is required');
      return false;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim())) {
      showEditError('edit-email', 'Enter a valid email address');
      return false;
    }
    clearEditError('edit-email');
    return true;
  }

  function validateEditId() {
    var input = document.getElementById('edit-userid-display');
    if (!input) return true;
    if (!String(input.value || '').trim()) {
      showEditError('edit-userid-display', 'ID Number is required');
      return false;
    }
    if (!/^\d{4}-\d{4}$/.test(input.value.trim())) {
      showEditError('edit-userid-display', 'ID Number must use xxxx-xxxx format');
      return false;
    }
    clearEditError('edit-userid-display');
    return true;
  }

  function validateEditUsername() {
    var input = document.getElementById('edit-username-display');
    if (!input) return true;
    if (!String(input.value || '').trim()) {
      showEditError('edit-username-display', 'Username is required');
      return false;
    }
    if (!/^[a-z]+_[a-z]+$/.test(input.value.trim())) {
      showEditError('edit-username-display', 'Use lowercase firstname_lastname format');
      return false;
    }
    clearEditError('edit-username-display');
    return true;
  }

  function validateEditLetters(fieldId, label) {
    var input = document.getElementById(fieldId);
    if (!input) return true;
    if (!String(input.value || '').trim()) return true;
    if (!/^[A-Za-z\s.\-']+$/.test(input.value.trim())) {
      showEditError(fieldId, label + ' must contain letters only');
      return false;
    }
    clearEditError(fieldId);
    return true;
  }

  function validateEditNumbers(fieldId, label) {
    var input = document.getElementById(fieldId);
    if (!input) return true;
    if (!String(input.value || '').trim()) return true;
    if (!/^\d+$/.test(input.value.trim())) {
      showEditError(fieldId, label + ' must contain numbers only');
      return false;
    }
    clearEditError(fieldId);
    return true;
  }

  function validateEditZip() {
    var input = document.getElementById('edit-zip');
    if (!input) return true;
    if (!String(input.value || '').trim()) {
      showEditError('edit-zip', 'Zip Code is required');
      return false;
    }
    if (!/^\d{4,}$/.test(input.value.trim())) {
      showEditError('edit-zip', 'Zip Code must be at least 4 digits');
      return false;
    }
    clearEditError('edit-zip');
    return true;
  }

  function validateEditDob() {
    var input = document.getElementById('edit-dob');
    var ageInput = document.getElementById('edit-age');
    if (!input) return true;
    if (!String(input.value || '').trim()) {
      showEditError('edit-dob', 'Birthdate is required');
      return false;
    }
    if (ageInput && ageInput.value !== '' && parseInt(ageInput.value) < 18) {
      showEditError('edit-dob', 'User must be at least 18 years old');
      return false;
    }
    clearEditError('edit-dob');
    return true;
  }

  // Live validation on input
  var editUserId = document.getElementById('edit-userid-display');
  var editUsername = document.getElementById('edit-username-display');
  var editEmailInput = document.getElementById('edit-email');
  var editFirstName = document.getElementById('edit-first-name');
  var editLastName = document.getElementById('edit-last-name');

  if (editUserId) editUserId.addEventListener('input', function() { validateEditId(); });
  if (editUsername) editUsername.addEventListener('input', function() { validateEditUsername(); });
  if (editEmailInput) editEmailInput.addEventListener('input', function() { validateEditEmail(); });
  if (editFirstName) editFirstName.addEventListener('input', function() { validateEditRequired('edit-first-name', 'First Name'); validateEditLetters('edit-first-name', 'First Name'); });
  if (editLastName) editLastName.addEventListener('input', function() { validateEditRequired('edit-last-name', 'Last Name'); validateEditLetters('edit-last-name', 'Last Name'); });

  function capitalizeFirst(fieldId) {
    var input = document.getElementById(fieldId);
    if (!input) return;
    input.addEventListener('input', function() {
      var val = this.value;
      if (val) {
        this.value = val.charAt(0).toUpperCase() + val.slice(1);
      }
    });
  }

  capitalizeFirst('edit-first-name');
  capitalizeFirst('edit-last-name');
  capitalizeFirst('edit-middle-name');
  capitalizeFirst('edit-extension-name');

  var editMiddleName = document.getElementById('edit-middle-name');
  var editExtName = document.getElementById('edit-extension-name');
  var editDob = document.getElementById('edit-dob');
  var editStreet = document.getElementById('edit-street');
  var editBarangay = document.getElementById('edit-barangay');
  var editCity = document.getElementById('edit-city');
  var editProvince = document.getElementById('edit-province');
  var editZip = document.getElementById('edit-zip');

  if (editMiddleName) editMiddleName.addEventListener('input', function() { validateEditLetters('edit-middle-name', 'Middle Name'); });
  if (editExtName) editExtName.addEventListener('input', function() { validateEditLetters('edit-extension-name', 'Extension Name'); });
  if (editStreet) editStreet.addEventListener('input', function() { validateEditRequired('edit-street', 'Purok / Street'); });
  if (editBarangay) editBarangay.addEventListener('input', function() { validateEditRequired('edit-barangay', 'Barangay'); });
  if (editCity) editCity.addEventListener('input', function() { validateEditRequired('edit-city', 'City / Municipality'); });
  if (editProvince) editProvince.addEventListener('input', function() { validateEditRequired('edit-province', 'Province'); });
  if (editZip) editZip.addEventListener('input', function() { validateEditZip(); });

  // Edit form submit validation
  var editForm = document.getElementById('edit-form');
  if (editForm) {
    editForm.addEventListener('submit', function(e) {
      e.preventDefault();
      requirePassword('edit-form');
    });
  }

  // Auto-calculate age from birthdate
  var dobInput = document.getElementById('edit-dob');
  var ageInput = document.getElementById('edit-age');
  if (dobInput && ageInput) {
    dobInput.addEventListener('change', function() {
      var dob = this.value;
      if (dob) {
        var parts = dob.split('-');
        var birthYear = parseInt(parts[0], 10);
        var birthMonth = parseInt(parts[1], 10);
        var birthDay = parseInt(parts[2], 10);
        var today = new Date();
        var age = today.getFullYear() - birthYear;
        var m = today.getMonth() + 1 - birthMonth;
        if (m < 0 || (m === 0 && today.getDate() < birthDay)) age--;
        ageInput.value = age;
        clearEditError('edit-dob');
        if (age < 18) {
          showEditError('edit-dob', 'User must be at least 18 years old');
        }
      } else {
        ageInput.value = '';
      }
    });
  }

  // Auto-dismiss toasts
  document.querySelectorAll('.toast-success').forEach(function(toast) {
    setTimeout(function() { toast.style.display = 'none'; }, 4000);
  });

  // Strip toast query params from the URL so reloads don't re-show the message
  if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    ['blocked', 'requested', 'added', 'updated', 'unauthorized', 'setup_mail'].forEach(function(key) {
      if (url.searchParams.has(key)) url.searchParams.delete(key);
    });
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
  requirePassword('delete-form');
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

// ---- Actor password confirmation flow ----
var pendingFormId = null;

function resetPwdToggle(button) {
  var icon = button && button.querySelector ? button.querySelector('i') : button;
  if (icon) { icon.classList.remove('fa-eye'); icon.classList.add('fa-eye-slash'); }
  if (button && button.setAttribute) {
    button.setAttribute('aria-label', 'Show password');
    button.setAttribute('aria-pressed', 'false');
  }
}

function togglePwdVisibility(button, input) {
  var icon = button && button.querySelector ? button.querySelector('i') : button;
  var isHidden = input.type === 'password';
  input.type = isHidden ? 'text' : 'password';
  if (icon) {
    icon.classList.toggle('fa-eye-slash', !isHidden);
    icon.classList.toggle('fa-eye', isHidden);
  }
  button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
  button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
}

function closePwdModal() {
  var m = document.getElementById('pwd-modal');
  var input = document.getElementById('pwd-input');
  var err = document.getElementById('pwd-error');
  var eye = document.getElementById('pwd-eyeicon');
  if (!m) return;
  m.classList.remove('open');
  m.setAttribute('aria-hidden', 'true');
  if (input) { input.value = ''; input.type = 'password'; }
  resetPwdToggle(eye);
  if (err) err.textContent = '';
  pendingFormId = null;
}

function requirePassword(formId) {
  if (formId === 'edit-form' && window.validateEditInformation && !window.validateEditInformation()) return;
  var pwdModal = document.getElementById('pwd-modal');
  var input = document.getElementById('pwd-input');
  var err = document.getElementById('pwd-error');
  if (!pwdModal) {
    // fallback: if no password modal present, submit directly
    var f = document.getElementById(formId);
    if (f) f.submit();
    return;
  }
  pendingFormId = formId;
  // close any open confirm/reason modal
  document.querySelectorAll('.confirm-overlay.open').forEach(function(o) {
    if (o.id !== 'pwd-modal') o.classList.remove('open');
  });
  if (input) input.value = '';
  var eye = document.getElementById('pwd-eyeicon');
  if (input) { input.value = ''; input.type = 'password'; }
  resetPwdToggle(eye);
  if (err) err.textContent = '';
  pwdModal.classList.add('open');
  pwdModal.setAttribute('aria-hidden', 'false');
  if (input) input.focus();
}

function submitPasswordConfirm() {
  var input = document.getElementById('pwd-input');
  var err = document.getElementById('pwd-error');
  var confirmBtn = document.getElementById('pwd-confirm');
  if (!input || !pendingFormId) return;
  var password = input.value.trim();
  if (!password) {
    if (err) err.textContent = 'Please enter your password.';
    return;
  }
  if (confirmBtn) {
    confirmBtn.disabled = true;
    confirmBtn.textContent = 'Verifying…';
  }
  if (err) err.textContent = '';
  var fd = new FormData();
  fd.append('password', password);
  fetch('../../server/verify_actor_password.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (confirmBtn) {
        confirmBtn.disabled = false;
        confirmBtn.textContent = 'Confirm';
      }
      if (data && data.ok) {
        var form = document.getElementById(pendingFormId);
        closePwdModal();
        if (form) form.submit();
      } else {
        if (err) err.textContent = (data && data.message) ? data.message : 'Incorrect password. Please try again.';
        if (input) { input.value = ''; input.focus(); }
      }
    })
    .catch(function() {
      if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.textContent = 'Confirm'; }
      if (err) err.textContent = 'Unable to verify. Please try again.';
    });
}

document.addEventListener('DOMContentLoaded', function() {
  var pwdConfirm = document.getElementById('pwd-confirm');
  var pwdCancel = document.getElementById('pwd-cancel');
  var pwdInput = document.getElementById('pwd-input');
  var pwdModal = document.getElementById('pwd-modal');
  if (pwdConfirm) pwdConfirm.addEventListener('click', submitPasswordConfirm);
  if (pwdCancel) pwdCancel.addEventListener('click', closePwdModal);
  if (pwdInput) {
    pwdInput.addEventListener('keydown', function(e) {
      if (e.key === 'Enter') { e.preventDefault(); submitPasswordConfirm(); }
    });
    pwdInput.addEventListener('input', function() {
      var err = document.getElementById('pwd-error');
      if (err) err.textContent = '';
    });
  }
  if (pwdModal) {
    pwdModal.addEventListener('click', function(e) {
      if (e.target === pwdModal) closePwdModal();
    });
  }

  var pwdEyeicon = document.getElementById('pwd-eyeicon');
  var pwdInput = document.getElementById('pwd-input');
  if (pwdEyeicon && pwdInput) {
    pwdEyeicon.addEventListener('click', function() {
      togglePwdVisibility(pwdEyeicon, pwdInput);
    });
  }
});

function openViewModal(row) {
  var modal = document.getElementById('view-modal');
  if (!modal || !row) return;

  function getAttr(name) { return row.getAttribute('data-' + name) || ''; }
  function formatDate(val) {
    if (!val || val === '0000-00-00') return '\u2014';
    var parts = val.split('-');
    if (parts.length !== 3) return val;
    var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    return months[parseInt(parts[1], 10) - 1] + ' ' + parseInt(parts[2], 10) + ', ' + parts[0];
  }
  function formatDateTime(val) {
    if (!val) return '\u2014';
    var d = new Date(val.replace(' ', 'T'));
    if (isNaN(d)) return val;
    var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    var h = d.getHours(), m = d.getMinutes(), ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return months[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear() + ' ' + h + ':' + String(m).padStart(2, '0') + ' ' + ampm;
  }
  function buildAddress() {
    var parts = [getAttr('street'), getAttr('barangay'), getAttr('city'), getAttr('province'), getAttr('country')];
    var addr = parts.filter(function(p) { return p !== ''; }).join(', ');
    var zip = getAttr('zip');
    if (zip) addr += ' ' + zip;
    return addr || '\u2014';
  }
  function roleLabel(role) {
    if (role === 'SuperAdmin') return 'Super Admin';
    if (role === 'Admin') return 'Admin';
    if (role === 'User' || role === 'Student') return 'Student';
    return role;
  }

  var firstName = getAttr('first-name');
  var middleName = getAttr('middle-name');
  var lastName = getAttr('last-name');
  var extName = getAttr('extension-name');
  var fullName = firstName;
  if (middleName) fullName += ' ' + middleName;
  fullName += ' ' + lastName;
  if (extName) fullName += ' ' + extName;
  fullName = fullName.trim();

  var role = getAttr('role');

  document.getElementById('view-fullname-pi').textContent = fullName || '\u2014';
  document.getElementById('view-userid').textContent = getAttr('user-id') || '\u2014';
  document.getElementById('view-sex').textContent = getAttr('sex') || '\u2014';
  document.getElementById('view-dob').textContent = formatDate(getAttr('dob'));
  document.getElementById('view-age').textContent = getAttr('age') || '\u2014';
  document.getElementById('view-address').textContent = buildAddress();
  document.getElementById('view-username').textContent = getAttr('username') || '\u2014';
  document.getElementById('view-email').textContent = getAttr('email') || '\u2014';
  document.getElementById('view-role-text').textContent = roleLabel(role);

  var approval = getAttr('approval');
  var accountStatus = getAttr('account-status') || 'Active';
  var accountStatusBadge = getAttr('account-status-badge') || 'badge-green';

  var approvalEl = document.getElementById('view-approval');
  approvalEl.textContent = approval || '\u2014';
  approvalEl.className = 'view-badge';
  if (approval === 'Approved') approvalEl.classList.add('badge-green');
  else if (approval === 'Rejected') approvalEl.classList.add('badge-red');
  else approvalEl.classList.add('badge-yellow');

  var activeEl = document.getElementById('view-active');
  activeEl.className = 'view-badge ' + accountStatusBadge;
  activeEl.textContent = accountStatus;
  document.getElementById('view-created').textContent = formatDateTime(getAttr('created'));
  document.getElementById('view-updated').textContent = formatDateTime(getAttr('updated'));

  var hasSecurity = getAttr('security-has') === '1';
  var securityStatus = document.getElementById('view-security-status');
  securityStatus.className = 'view-badge';
  if (hasSecurity) {
    securityStatus.textContent = 'Security questions set up';
    securityStatus.classList.add('badge-green');
  } else {
    securityStatus.textContent = 'Security questions not yet configured';
    securityStatus.classList.add('badge-yellow');
  }
  document.getElementById('view-security-date').textContent = hasSecurity ? formatDateTime(getAttr('security-updated')) : '\u2014';

  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openEditModal(row) {
  var modal = document.getElementById('edit-modal');
  if (!modal || !row) return;

  function getAttr(name) { return row.getAttribute('data-' + name) || ''; }

  document.getElementById('edit-id').value = row.getAttribute('data-id') || '';
  document.getElementById('edit-userid-display').value = getAttr('user-id') || '';
  var currentRole = getAttr('role') || '';
  document.getElementById('edit-role-display').value = currentRole === 'Student' ? 'User' : currentRole;
  document.getElementById('edit-username-display').value = getAttr('username') || '';
  document.getElementById('edit-first-name').value = getAttr('first-name');
  document.getElementById('edit-middle-name').value = getAttr('middle-name');
  document.getElementById('edit-last-name').value = getAttr('last-name');
  document.getElementById('edit-extension-name').value = getAttr('extension-name');
  document.getElementById('edit-sex').value = getAttr('sex') || '';
  document.getElementById('edit-dob').value = getAttr('dob') || '';
  document.getElementById('edit-age').value = getAttr('age') || '';
  document.getElementById('edit-email').value = getAttr('email');
  document.getElementById('edit-street').value = getAttr('street');
  document.getElementById('edit-barangay').value = getAttr('barangay');
  document.getElementById('edit-city').value = getAttr('city');
  document.getElementById('edit-province').value = getAttr('province');
  document.getElementById('edit-zip').value = getAttr('zip');
  if (window.captureEditInformationValues) window.captureEditInformationValues();

  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}
