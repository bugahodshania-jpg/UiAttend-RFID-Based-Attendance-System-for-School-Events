(function disableBackOnDashboard(){
  try {
    if (window.history && window.history.pushState) {
      window.history.pushState(null, document.title, window.location.href);
      window.onpopstate = function(){ history.go(1); };
    }
  } catch(e) {}
})();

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

  (function initRequestFilters(){
    var filterSel = document.getElementById('request-filter');
    var rows = document.querySelectorAll('.logs-table tbody tr[data-status]');
    var emptyRow = document.getElementById('no-filter-match');
    var searchInput = document.getElementById('request-search');
    var paginationEl = document.getElementById('requests-pagination');
    if (!filterSel) return;

    var activeStatus = filterSel.value;
    var query = '';
    var currentPage = 1;
    var perPage = 8;

    function getFilteredRows() {
      var q = query.trim().toLowerCase();
      var matched = [];
      for (var i = 0; i < rows.length; i++) {
        var rowStatus = rows[i].getAttribute('data-status');
        var rowLabel = (rows[i].getAttribute('data-label') || '').toLowerCase();
        var rowType = (rows[i].getAttribute('data-type') || '').toLowerCase();
        var rowRequesterId = (rows[i].getAttribute('data-requester-id') || '').toLowerCase();
        var matchStatus = (activeStatus === 'All') ? true : (rowStatus === activeStatus);
        var matchQuery = (q === '') || (rowLabel.indexOf(q) !== -1) || (rowType.indexOf(q) !== -1) || (rowRequesterId.indexOf(q) !== -1);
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

function setDrViewText(id, value) {
  var el = document.getElementById(id);
  if (el) el.textContent = value;
}

function dashText(val) {
  var v = String(val == null ? '' : val).trim();
  return v !== '' ? v : '\u2014';
}

function formatDrDateTime(val) {
  if (!val) return '\u2014';
  var d = new Date(String(val).replace(' ', 'T'));
  if (isNaN(d.getTime())) return String(val);
  var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  var h = d.getHours(), m = d.getMinutes(), ampm = h >= 12 ? 'PM' : 'AM';
  h = h % 12 || 12;
  return months[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear() + '  ' + h + ':' + String(m).padStart(2, '0') + ' ' + ampm;
}

function readDrRequest(row) {
  if (!row) return null;
  var raw = row.getAttribute('data-request');
  if (!raw) return null;
  try {
    return JSON.parse(raw);
  } catch (e) {
    return null;
  }
}

function openDrViewModal(row) {
  var modal = document.getElementById('view-dr-modal');
  var data = readDrRequest(row);
  if (!modal || !data) return;

  var requesterName = data.requesterName || '';
  var requesterUser = data.requesterUsername || '';
  var requesterLine = requesterName;
  if (requesterUser && requesterUser !== requesterName) {
    requesterLine = requesterName ? (requesterName + '  @' + requesterUser) : ('@' + requesterUser);
  }

  setDrViewText('dr-view-target', dashText(data.targetName));
  setDrViewText('dr-view-target-id', dashText(data.targetId));
  setDrViewText('dr-view-reason', dashText(data.reason));
  setDrViewText('dr-view-requester', dashText(requesterLine));
  setDrViewText('dr-view-requester-id', dashText(data.requesterId));
  setDrViewText('dr-view-created', formatDrDateTime(data.created));
  setDrViewText('dr-view-decided-by', dashText(data.decidedBy));
  setDrViewText('dr-view-decided', formatDrDateTime(data.decided));

  var typeEl = document.getElementById('dr-view-type');
  if (typeEl) {
    typeEl.textContent = dashText(data.typeLabel);
    typeEl.className = 'view-badge badge-blue';
  }

  var status = data.status || '';
  var statusEl = document.getElementById('dr-view-status');
  if (statusEl) {
    statusEl.textContent = dashText(status);
    statusEl.className = 'view-badge';
    if (status === 'Approved') statusEl.classList.add('badge-green');
    else if (status === 'Rejected') statusEl.classList.add('badge-red');
    else statusEl.classList.add('badge-yellow');
  }

  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

window.openDrViewModal = openDrViewModal;

function closeDrModal(id) {
  var m = document.getElementById(id);
  if (!m) return;
  m.classList.remove('open');
  m.setAttribute('aria-hidden', 'true');
}

function openDrApproveModal(id, name, requester, reason) {
  var modal = document.getElementById('approve-dr-modal');
  var reasonBox = document.getElementById('dr-approve-reason');
  var reasonText = document.getElementById('dr-approve-reason-text');
  if (!modal) return;
  document.getElementById('dr-approve-name').textContent = name;
  document.getElementById('dr-approve-user').textContent = requester;
  document.getElementById('dr-approve-target').value = id;
  if (reasonBox && reasonText) {
    reasonBox.style.display = (reason && String(reason).trim() !== '') ? '' : 'none';
    reasonText.textContent = reason || '';
  }
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openDrRejectModal(id, name, requester, reason) {
  var modal = document.getElementById('reject-dr-modal');
  var reasonBox = document.getElementById('dr-reject-reason');
  var reasonText = document.getElementById('dr-reject-reason-text');
  if (!modal) return;
  document.getElementById('dr-reject-name').textContent = name;
  document.getElementById('dr-reject-user').textContent = requester;
  document.getElementById('dr-reject-target').value = id;
  if (reasonBox && reasonText) {
    reasonBox.style.display = (reason && String(reason).trim() !== '') ? '' : 'none';
    reasonText.textContent = reason || '';
  }
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openDrRevertModal(id, name, requester) {
  var modal = document.getElementById('revert-dr-modal');
  if (!modal) return;
  document.getElementById('dr-revert-name').textContent = name + ' (requested by ' + requester + ')';
  document.getElementById('dr-revert-target').value = id;
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openDrUndoModal(id, name, requester, decision) {
  var copyEl = document.getElementById('dr-revert-copy');
  if (copyEl) {
    copyEl.textContent = decision === 'approved'
      ? 'Undoing this approval will restore the deleted item and return'
      : 'Undoing this rejection will return';
  }
  openDrRevertModal(id, name, requester);
}

document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('dr-approve-cancel') && document.getElementById('dr-approve-cancel').addEventListener('click', function() { closeDrModal('approve-dr-modal'); });
  document.getElementById('dr-reject-cancel') && document.getElementById('dr-reject-cancel').addEventListener('click', function() { closeDrModal('reject-dr-modal'); });
  document.getElementById('dr-revert-cancel') && document.getElementById('dr-revert-cancel').addEventListener('click', function() { closeDrModal('revert-dr-modal'); });
  document.getElementById('dr-view-close') && document.getElementById('dr-view-close').addEventListener('click', function() { closeDrModal('view-dr-modal'); });

  document.querySelectorAll('.confirm-overlay').forEach(function(overlay) {
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) closeDrModal(overlay.id);
    });
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.confirm-overlay.open').forEach(function(m) { closeDrModal(m.id); });
    }
  });

  document.querySelectorAll('.toast-success').forEach(function(toast) {
    setTimeout(function() { toast.style.display = 'none'; }, 4000);
  });

  if (window.history && window.history.replaceState) {
    var url = new URL(window.location.href);
    if (url.searchParams.has('decided')) url.searchParams.delete('decided');
    var cleaned = url.search.toString();
    window.history.replaceState({}, document.title, url.pathname + (cleaned ? '?' + cleaned : ''));
  }
});
