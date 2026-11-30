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
    var addUserBtn = document.querySelector('.btn-add-user');
    var toolbarActions = document.querySelector('.users-toolbar-actions');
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
      if (toolbarActions) toolbarActions.classList.toggle('is-staging-mode', stagingOnly);
      if (addUserBtn) {
        addUserBtn.hidden = stagingOnly;
        addUserBtn.setAttribute('aria-hidden', stagingOnly ? 'true' : 'false');
      }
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

function closeModal(id) {
  var m = document.getElementById(id);
  if (!m) return;
  m.classList.remove('open');
  m.setAttribute('aria-hidden', 'true');
}

function openModal(id) {
  var m = document.getElementById(id);
  if (!m) return;
  m.classList.add('open');
  m.setAttribute('aria-hidden', 'false');
}

function openUnblockModal(id, name, username, role) {
  var targetEl = document.getElementById('unblock-target');
  if (targetEl) targetEl.value = id;

  var modal = document.getElementById('unblock-modal');
  var nameEl = document.getElementById('unblock-name');
  var userEl = document.getElementById('unblock-user');
  if (!modal) return;
  if (nameEl) nameEl.textContent = name;
  if (userEl) userEl.textContent = username;
  var isSuperAdmin = role === 'SuperAdmin';
  var options = document.getElementById('unblock-role-options');
  var title = document.getElementById('unblock-title');
  var error = document.getElementById('unblock-role-error');
  var note = document.getElementById('unblock-role-note');
  var superOption = document.getElementById('unblock-superadmin-option');
  var superRadio = document.querySelector('#unblock-role-options input[value="SuperAdmin"]');
  var adminRadio = document.querySelector('#unblock-role-options input[value="Admin"]');
  var slotAvailable = window.UIATTEND_CAN_ADD_SUPERADMIN === true;
  if (options) options.hidden = !isSuperAdmin;
  if (title) title.textContent = isSuperAdmin ? 'Unblock Former Super Admin' : 'Unblock User';
  if (error) error.hidden = true;
  if (note) note.hidden = !isSuperAdmin || slotAvailable;
  if (superOption) superOption.classList.toggle('is-disabled', !slotAvailable);
  if (superRadio) { superRadio.checked = false; superRadio.disabled = !isSuperAdmin || !slotAvailable; }
  if (adminRadio) { adminRadio.checked = false; adminRadio.disabled = !isSuperAdmin; }
  openModal('unblock-modal');
}

function confirmUnblockChoice() {
  var options = document.getElementById('unblock-role-options');
  var error = document.getElementById('unblock-role-error');
  if (options && !options.hidden && !document.querySelector('#unblock-role-options input[name="unblock_role"]:checked')) {
    if (error) error.hidden = false;
    return;
  }
  if (error) error.hidden = true;
  requirePassword('unblock-form');
}

function openDeleteModal(id, name, username, role) {
  var modal = document.getElementById('delete-modal');
  var titleEl = document.getElementById('delete-title');
  var nameEl = document.getElementById('delete-name');
  var userEl = document.getElementById('delete-user');
  var targetEl = document.getElementById('delete-target');
  var proofEl = document.querySelector('#delete-form [data-password-proof]');
  if (!modal) return;
  if (titleEl) titleEl.textContent = role === 'SuperAdmin' ? 'Delete Super Admin' : 'Delete User';
  nameEl.textContent = name;
  userEl.textContent = username;
  targetEl.value = id;
  if (proofEl) proofEl.value = '';
  var reasonEl = document.getElementById('delete-user-reason');
  if (reasonEl) { reasonEl.value = ''; reasonEl.dispatchEvent(new Event('input', { bubbles: true })); }
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

var privilegesModalSaved = {};
var privilegesModalOriginalRole = 'Admin';

function setAllAdminPrivilegesChecked(checked) {
  var modal = document.getElementById('privileges-modal');
  if (!modal) return;
  modal.querySelectorAll('input[data-privilege]').forEach(function(input) {
    input.checked = !!checked;
  });
}

function applySavedAdminPrivileges(privileges) {
  var modal = document.getElementById('privileges-modal');
  if (!modal) return;
  modal.querySelectorAll('input[data-privilege]').forEach(function(input) {
    var key = input.getAttribute('data-privilege');
    var raw = privileges && privileges[key];
    input.checked = parseInt(raw, 10) === 1;
  });
}

function canAddSuperAdminNow() {
  return window.UIATTEND_CAN_ADD_SUPERADMIN !== false;
}

function setSuperAdminOptionEnabled(selectEl, enabled) {
  if (!selectEl) return;
  var option = selectEl.querySelector('option[value="SuperAdmin"]');
  if (!option) return;
  option.disabled = !enabled;
  if (!enabled && selectEl.value === 'SuperAdmin' && option.disabled) {
    var adminOpt = selectEl.querySelector('option[value="Admin"]');
    if (adminOpt && !adminOpt.disabled) selectEl.value = 'Admin';
  }
}

function syncPrivilegeRoleUI() {
  var modal = document.getElementById('privileges-modal');
  var card = modal ? modal.querySelector('.privileges-card') : null;
  var roleSel = document.getElementById('privilege-role');
  var hint = document.getElementById('privilege-role-hint');
  var sub = document.getElementById('privilege-checks-sub');
  if (!roleSel) return;
  var isSuper = roleSel.value === 'SuperAdmin';
  if (card) card.classList.toggle('is-superadmin', isSuper);
  if (hint) {
    hint.textContent = isSuper
      ? 'A Super Admin can sign in when the exclusive session is free. Only one Super Admin can use the portal at a time.'
      : 'Admin accounts use the permissions below. Superadmin access is removed if this account currently has it.';
  }
  if (sub) {
    sub.textContent = isSuper
      ? 'Superadmin can do all of the following.'
      : 'Turn off a permission to block that action for this admin.';
  }
}

function openPrivilegesModal(id, name, username, privileges, currentRole) {
  var modal = document.getElementById('privileges-modal');
  var nameEl = document.getElementById('privileges-name');
  var userEl = document.getElementById('privileges-user');
  var targetEl = document.getElementById('privileges-target');
  var roleSel = document.getElementById('privilege-role');
  if (!modal) return;
  nameEl.textContent = name;
  userEl.textContent = username;
  targetEl.value = id;
  privilegesModalSaved = privileges || {};
  privilegesModalOriginalRole = currentRole === 'SuperAdmin' ? 'SuperAdmin' : 'Admin';
  if (roleSel) {
    setSuperAdminOptionEnabled(roleSel, privilegesModalOriginalRole === 'SuperAdmin' || canAddSuperAdminNow());
    roleSel.value = privilegesModalOriginalRole;
    if (roleSel.value !== 'SuperAdmin' && privilegesModalOriginalRole !== 'SuperAdmin') {
      roleSel.value = 'Admin';
    }
  }
  applySavedAdminPrivileges(privilegesModalSaved);
  syncPrivilegeRoleUI();
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

var superadminTransferSource = 'privileges';

function openSuperadminTransferModal() {
  openModal('superadmin-transfer-modal');
}

function savePrivileges() {
  var roleSel = document.getElementById('privilege-role');
  if (roleSel && roleSel.value === 'SuperAdmin' && privilegesModalOriginalRole !== 'SuperAdmin' && !canAddSuperAdminNow()) {
    roleSel.value = 'Admin';
    syncPrivilegeRoleUI();
    requirePassword('privileges-form');
    return;
  }
  if (roleSel && roleSel.value === 'SuperAdmin') {
    if (privilegesModalOriginalRole === 'SuperAdmin') {
      closeModal('privileges-modal');
      return;
    }
    superadminTransferSource = 'privileges';
    var incoming = document.getElementById('privileges-name');
    var slot = document.getElementById('sa-transfer-target-name');
    if (slot) slot.textContent = (incoming && incoming.textContent.trim()) ? incoming.textContent.trim() : 'This Super Admin';
    closeModal('privileges-modal');
    openSuperadminTransferModal();
    return;
  }
  requirePassword('privileges-form');
}

function continueSuperadminTransfer() {
  closeModal('superadmin-transfer-modal');
  requirePassword('privileges-form');
}

function resetPasswordHints() {
  var strengthHint = document.getElementById('reset-strength-hint');
  var matchHint = document.getElementById('reset-match-hint');
  var formError = document.getElementById('reset-form-error');
  var bar = document.getElementById('reset-strength-bar');
  if (strengthHint) {
    strengthHint.textContent = 'Strength: —';
    strengthHint.className = 'pwd-hint';
  }
  if (matchHint) {
    matchHint.textContent = 'Must match the new password.';
    matchHint.className = 'pwd-hint';
  }
  if (formError) formError.textContent = '';
  if (bar) {
    bar.className = 'reset-strength-bar';
    bar.querySelectorAll('.reset-strength-seg').forEach(function(seg) {
      seg.className = 'reset-strength-seg';
    });
  }
}

function scoreResetPassword(value) {
  var score = 0;
  if (!value) return 0;
  if (value.length >= 8) score++;
  if (value.length >= 12) score++;
  if (/[A-Z]/.test(value)) score++;
  if (/\d/.test(value)) score++;
  if (/[^A-Za-z0-9]/.test(value)) score++;
  return score;
}

function updateResetPasswordHints() {
  var newInput = document.getElementById('reset-new-password');
  var confirmInput = document.getElementById('reset-confirm-password');
  var strengthHint = document.getElementById('reset-strength-hint');
  var matchHint = document.getElementById('reset-match-hint');
  var bar = document.getElementById('reset-strength-bar');
  var value = newInput ? newInput.value : '';
  var confirmValue = confirmInput ? confirmInput.value : '';
  var score = scoreResetPassword(value);

  if (strengthHint) {
    if (value === '') {
      strengthHint.textContent = 'Strength: —';
      strengthHint.className = 'pwd-hint';
    } else if (score >= 4) {
      strengthHint.textContent = 'Strength: Strong';
      strengthHint.className = 'pwd-hint strong';
    } else if (score >= 2) {
      strengthHint.textContent = 'Strength: Medium';
      strengthHint.className = 'pwd-hint';
    } else {
      strengthHint.textContent = 'Strength: Weak — use 8+ characters with mixed case, a number, and a symbol.';
      strengthHint.className = 'pwd-hint weak';
    }
  }

  if (bar) {
    var level = 'empty';
    if (value !== '') {
      if (score >= 4) level = 'strong';
      else if (score >= 2) level = 'medium';
      else level = 'weak';
    }
    bar.className = 'reset-strength-bar is-' + level;
  }

  if (matchHint) {
    if (confirmValue === '') {
      matchHint.textContent = 'Must match the new password.';
      matchHint.className = 'pwd-hint';
    } else if (confirmValue === value && value !== '') {
      matchHint.textContent = 'Passwords match.';
      matchHint.className = 'pwd-hint match-ok';
    } else {
      matchHint.textContent = 'Passwords do not match yet.';
      matchHint.className = 'pwd-hint match-bad';
    }
  }
}

function openResetPasswordModal(row) {
  var modal = document.getElementById('reset-password-modal');
  var form = document.getElementById('reset-password-form');
  var nameEl = document.getElementById('reset-name');
  var userEl = document.getElementById('reset-user');
  var targetEl = document.getElementById('reset-target');
  if (!modal || !row) return;

  if (form) form.reset();
  resetPasswordHints();

  var nameNode = row.querySelector('.user-name');
  var name = nameNode ? nameNode.textContent.trim() : '';
  var username = row.getAttribute('data-username') || '';
  if (nameEl) nameEl.textContent = name || 'this user';
  if (userEl) userEl.textContent = username ? '@' + username : '';
  if (targetEl) targetEl.value = row.getAttribute('data-id') || '';

  ['reset-new-eye', 'reset-confirm-eye'].forEach(function(id) {
    var btn = document.getElementById(id);
    if (btn) {
      btn.setAttribute('aria-pressed', 'false');
      btn.setAttribute('aria-label', 'Show password');
    }
  });
  ['reset-new-password', 'reset-confirm-password'].forEach(function(id) {
    var input = document.getElementById(id);
    if (input) input.type = 'password';
  });

  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
  var first = document.getElementById('reset-new-password');
  if (first) setTimeout(function() { first.focus(); }, 50);
}

function submitResetPassword() {
  var newInput = document.getElementById('reset-new-password');
  var confirmInput = document.getElementById('reset-confirm-password');
  var targetEl = document.getElementById('reset-target');
  var formError = document.getElementById('reset-form-error');
  var newPassword = newInput ? newInput.value : '';
  var confirmPassword = confirmInput ? confirmInput.value : '';
  var error = '';

  if (!targetEl || !targetEl.value) error = 'No user was selected.';
  else if (!newPassword || !confirmPassword) error = 'Both password fields are required.';
  else if (newPassword.length < 8) error = 'Password must be at least 8 characters.';
  else if (newPassword !== confirmPassword) error = 'New password and confirmation do not match.';

  if (formError) formError.textContent = error;
  if (error) {
    if (newInput && (!newPassword || newPassword.length < 8)) newInput.focus();
    else if (confirmInput) confirmInput.focus();
    return;
  }

  requirePassword('reset-password-form');
}

document.addEventListener('DOMContentLoaded', function() {
  var createdModal = document.getElementById('superadmin-created-modal');
  if (createdModal) {
    var createdClose = document.getElementById('superadmin-created-close');
    if (createdClose) {
      createdClose.addEventListener('click', function() { closeModal('superadmin-created-modal'); });
      createdClose.focus();
    }
    if (window.history && window.history.replaceState) {
      var createdUrl = new URL(window.location.href);
      createdUrl.searchParams.delete('added');
      window.history.replaceState({}, document.title, createdUrl.pathname + createdUrl.search + createdUrl.hash);
    }
  }
  document.getElementById('block-cancel') && document.getElementById('block-cancel').addEventListener('click', function() { closeModal('block-modal'); });
  document.getElementById('unblock-cancel') && document.getElementById('unblock-cancel').addEventListener('click', function() { closeModal('unblock-modal'); });
  document.getElementById('delete-cancel') && document.getElementById('delete-cancel').addEventListener('click', function() { closeModal('delete-modal'); });
  document.getElementById('privileges-cancel') && document.getElementById('privileges-cancel').addEventListener('click', function() { closeModal('privileges-modal'); });
  document.getElementById('superadmin-transfer-cancel') && document.getElementById('superadmin-transfer-cancel').addEventListener('click', function() {
    closeModal('superadmin-transfer-modal');
    openModal('privileges-modal');
  });
  document.getElementById('superadmin-transfer-continue') && document.getElementById('superadmin-transfer-continue').addEventListener('click', continueSuperadminTransfer);
  var privilegeRole = document.getElementById('privilege-role');
  if (privilegeRole) {
    privilegeRole.addEventListener('change', function() {
      syncPrivilegeRoleUI();
      if (privilegeRole.value !== 'Admin') return;
      if (privilegesModalOriginalRole === 'SuperAdmin') {
        setAllAdminPrivilegesChecked(true);
      } else {
        applySavedAdminPrivileges(privilegesModalSaved);
      }
    });
  }
  document.getElementById('reset-password-cancel') && document.getElementById('reset-password-cancel').addEventListener('click', function() { closeModal('reset-password-modal'); });

  document.querySelectorAll('.confirm-overlay').forEach(function(overlay) {
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) closeModal(overlay.id);
    });
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      var pwdOpen = document.getElementById('pwd-modal');
      if (pwdOpen && pwdOpen.classList.contains('open')) {
        closePwdModal();
        return;
      }
      document.querySelectorAll('.confirm-overlay.open').forEach(function(m) { closeModal(m.id); });
    }
  });

  // View modal close
  var viewClose = document.getElementById('view-close');
  if (viewClose) viewClose.addEventListener('click', function() { closeModal('view-modal'); });

  // Edit modal close
  var editCancel = document.getElementById('edit-cancel');
  if (editCancel) editCancel.addEventListener('click', function() { closeModal('edit-modal'); });
  var editCollege = document.getElementById('edit-college');
  if (editCollege) {
    editCollege.addEventListener('change', function () {
      var yearEl = document.getElementById('edit-year-level');
      fillManageSchoolFields(editCollege.value, '', yearEl ? yearEl.value : '');
    });
  }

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

  function validateEditSchool() {
    var college = document.getElementById('edit-college');
    var program = document.getElementById('edit-program');
    var year = document.getElementById('edit-year-level');
    var role = document.getElementById('edit-role-display');
    if (!college || !program || !year) return true;
    var collegeValue = String(college.value || '').trim();
    var programValue = String(program.value || '').trim();
    var yearValue = String(year.value || '').trim();
    var student = role && (role.value === 'User' || role.value === 'Student');
    if (student || collegeValue || programValue || yearValue) {
      if (!collegeValue) {
        showEditError('edit-college', 'College is required');
        return false;
      }
      if (!programValue) {
        showEditError('edit-program', 'Program is required');
        return false;
      }
      if (!yearValue) {
        showEditError('edit-year-level', 'Year is required');
        return false;
      }
    }
    clearEditError('edit-college');
    clearEditError('edit-program');
    clearEditError('edit-year-level');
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
    ['blocked', 'deleted', 'added', 'privileges', 'role', 'updated', 'reset', 'reset_error', 'setup', 'setup_mail'].forEach(function(key) {
      if (url.searchParams.has(key)) url.searchParams.delete(key);
    });
    var cleaned = url.search.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }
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

function requirePassword(formId, message) {
  if (formId === 'edit-form' && window.validateEditInformation && !window.validateEditInformation()) return;
  var pwdModal = document.getElementById('pwd-modal');
  var input = document.getElementById('pwd-input');
  var err = document.getElementById('pwd-error');
  var pwdText = document.getElementById('pwd-confirm-text');
  if (!pwdModal) {
    var f = document.getElementById(formId);
    if (f) f.submit();
    return;
  }
  pendingFormId = formId;
  if (pwdText) {
    pwdText.textContent = message || 'Enter your password to complete this action.';
  }
  document.querySelectorAll('.confirm-overlay.open').forEach(function(o) {
    if (o.id !== 'pwd-modal' && o.id !== 'reset-password-modal') o.classList.remove('open');
  });
  if (input) { input.value = ''; input.type = 'password'; }
  var eye = document.getElementById('pwd-eyeicon');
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
  var pendingForm = document.getElementById(pendingFormId);
  var confirmIntent = pendingForm ? (pendingForm.getAttribute('data-password-intent') || '') : '';
  if (confirmIntent) {
    var targetFieldName = pendingForm.getAttribute('data-password-target-field') || '';
    var targetField = targetFieldName ? pendingForm.elements[targetFieldName] : null;
    fd.append('confirm_intent', confirmIntent);
    fd.append('confirm_target_id', targetField ? targetField.value : '');
  }
  fetch('../../server/verify_actor_password.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (confirmBtn) {
        confirmBtn.disabled = false;
        confirmBtn.textContent = 'Confirm';
      }
      if (data && data.ok) {
        var form = document.getElementById(pendingFormId);
        if (confirmIntent) {
          var proofField = form && form.querySelector('[data-password-proof]');
          if (!proofField || !data.proof_token) {
            if (err) err.textContent = 'Password confirmation could not be completed. Please try again.';
            return;
          }
          proofField.value = data.proof_token;
        }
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

  var resetForm = document.getElementById('reset-password-form');
  var resetSubmit = document.getElementById('reset-password-submit');
  var resetNew = document.getElementById('reset-new-password');
  var resetConfirm = document.getElementById('reset-confirm-password');
  var resetNewEye = document.getElementById('reset-new-eye');
  var resetConfirmEye = document.getElementById('reset-confirm-eye');
  var resetFormError = document.getElementById('reset-form-error');

  if (resetSubmit) resetSubmit.addEventListener('click', submitResetPassword);
  if (resetForm) {
    resetForm.addEventListener('submit', function(e) {
      e.preventDefault();
      submitResetPassword();
    });
  }
  if (resetNew) {
    resetNew.addEventListener('input', function() {
      if (resetFormError) resetFormError.textContent = '';
      updateResetPasswordHints();
    });
  }
  if (resetConfirm) {
    resetConfirm.addEventListener('input', function() {
      if (resetFormError) resetFormError.textContent = '';
      updateResetPasswordHints();
    });
  }
  if (resetNewEye && resetNew) {
    resetNewEye.addEventListener('click', function() {
      togglePwdVisibility(resetNewEye, resetNew);
    });
  }
  if (resetConfirmEye && resetConfirm) {
    resetConfirmEye.addEventListener('click', function() {
      togglePwdVisibility(resetConfirmEye, resetConfirm);
    });
  }
});

function schoolCatalogMap() {
  var node = document.getElementById('school-catalog');
  try {
    return JSON.parse((node && node.textContent) || '{}') || {};
  } catch (e) {
    return {};
  }
}

function ensureSelectValue(select, value) {
  if (!select || !value) return;
  var found = false;
  Array.prototype.forEach.call(select.options, function (opt) {
    if (opt.value === value) found = true;
  });
  if (!found) {
    var opt = document.createElement('option');
    opt.value = value;
    opt.textContent = value;
    select.appendChild(opt);
  }
  select.value = value;
}

function fillManageSchoolFields(college, program, year) {
  var collegeEl = document.getElementById('edit-college');
  var programEl = document.getElementById('edit-program');
  var yearEl = document.getElementById('edit-year-level');
  if (!collegeEl || !programEl || !yearEl) return;
  ensureSelectValue(collegeEl, college || '');
  if (!college) collegeEl.value = '';
  var programs = (schoolCatalogMap()[collegeEl.value] || []).slice();
  if (program && programs.indexOf(program) === -1) programs.push(program);
  programEl.innerHTML = '';
  var first = document.createElement('option');
  first.value = '';
  first.textContent = programs.length ? 'Select program' : 'Select college first';
  programEl.appendChild(first);
  programs.forEach(function (name) {
    var opt = document.createElement('option');
    opt.value = name;
    opt.textContent = name;
    programEl.appendChild(opt);
  });
  programEl.value = program || '';
  ensureSelectValue(yearEl, year || '');
  if (!year) yearEl.value = '';
}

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
  var viewCollege = document.getElementById('view-college');
  var viewProgram = document.getElementById('view-program');
  var viewYear = document.getElementById('view-year');
  if (viewCollege) viewCollege.textContent = getAttr('college') || '\u2014';
  if (viewProgram) viewProgram.textContent = getAttr('program') || '\u2014';
  if (viewYear) viewYear.textContent = getAttr('year-level') || '\u2014';

  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openEditModal(row) {
  var modal = document.getElementById('edit-modal');
  if (!modal || !row) return;
  var rowId = parseInt(row.getAttribute('data-id') || '0', 10);
  var selfId = parseInt(window.UIATTEND_AUTH_USER_ID || '0', 10);
  if ((row.getAttribute('data-role') || '') === 'SuperAdmin'
      && (row.getAttribute('data-account-status') || '') === 'Inactive'
      && rowId !== selfId) {
    return;
  }

  function getAttr(name) { return row.getAttribute('data-' + name) || ''; }

  document.getElementById('edit-id').value = row.getAttribute('data-id') || '';
  document.getElementById('edit-userid-display').value = getAttr('user-id') || '';
  var roleSel = document.getElementById('edit-role-display');
  var currentRole = getAttr('role') || '';
  if (currentRole === 'Student') currentRole = 'User';
  if (roleSel) {
    setSuperAdminOptionEnabled(roleSel, currentRole === 'SuperAdmin' || canAddSuperAdminNow());
    roleSel.value = currentRole;
    if (roleSel.value !== currentRole && currentRole && roleSel.querySelector('option[value="' + currentRole + '"]')) {
      roleSel.value = currentRole;
    }
  }
  document.getElementById('edit-username-display').value = getAttr('username') || '';
  document.getElementById('edit-first-name').value = getAttr('first-name');
  document.getElementById('edit-middle-name').value = getAttr('middle-name');
  document.getElementById('edit-last-name').value = getAttr('last-name');
  document.getElementById('edit-extension-name').value = getAttr('extension-name');
  document.getElementById('edit-sex').value = getAttr('sex') || '';
  document.getElementById('edit-dob').value = getAttr('dob') || '';
  document.getElementById('edit-age').value = getAttr('age') || '';
  document.getElementById('edit-email').value = getAttr('email');
  fillManageSchoolFields(getAttr('college'), getAttr('program'), getAttr('year-level'));
  document.getElementById('edit-street').value = getAttr('street');
  document.getElementById('edit-barangay').value = getAttr('barangay');
  document.getElementById('edit-city').value = getAttr('city');
  document.getElementById('edit-province').value = getAttr('province');
  document.getElementById('edit-zip').value = getAttr('zip');
  if (window.captureEditInformationValues) window.captureEditInformationValues();

  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}
