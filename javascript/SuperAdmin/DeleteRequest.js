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
    var perPage = window.UiPageSize ? UiPageSize.register('requests-pagination', paginationEl, 10, function (size) { perPage = size; currentPage = 1; applyFilters(); }) : 10;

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
  var proofLink = document.getElementById('dr-view-proof');
  var proofEmpty = document.getElementById('dr-view-proof-empty');
  var proofWrap = document.getElementById('dr-view-proof-wrap');
  var proofThumb = document.getElementById('dr-view-proof-thumb');
  if (proofLink && proofEmpty && proofWrap) {
    var hasProof = typeof data.proofName === 'string' && data.proofName.trim() !== '';
    proofWrap.hidden = !hasProof;
    proofEmpty.hidden = hasProof;
    proofWrap.style.display = hasProof ? 'block' : 'none';
    proofEmpty.style.display = hasProof ? 'none' : 'flex';
    if (hasProof) {
      var proofUrl = '../../server/delete_request_proof.php?request_id=' + encodeURIComponent(data.id);
      proofLink.href = proofUrl;
      proofLink.textContent = 'Open ' + data.proofName;
      if (proofThumb) {
        var isImage = data.proofMime === 'image/jpeg' || data.proofMime === 'image/png'
          || /\.(jpe?g|png)$/i.test(data.proofName);
        if (isImage) {
          proofThumb.src = proofUrl;
          proofThumb.style.display = 'block';
          proofThumb.setAttribute('data-full', proofUrl);
        } else {
          proofThumb.style.display = 'none';
          proofThumb.removeAttribute('src');
        }
      }
    } else {
      proofLink.removeAttribute('href');
      if (proofThumb) {
        proofThumb.style.display = 'none';
        proofThumb.removeAttribute('src');
      }
    }
  }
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

  var approveButton = document.getElementById('dr-view-approve');
  if (approveButton) {
    approveButton.hidden = status !== 'Pending';
    approveButton.onclick = status === 'Pending' ? function() {
      closeDrModal('view-dr-modal');
      openDrApproveModal(
        data.id, data.targetName || '', data.requesterUsername || '', data.reason || '',
        typeof data.proofName === 'string' && data.proofName.trim() !== ''
      );
    } : null;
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

function setDrProofLink(elementId, id, hasProof) {
  var link = document.getElementById(elementId);
  if (!link) return;
  link.hidden = !hasProof;
  if (hasProof) link.href = '../../server/delete_request_proof.php?request_id=' + encodeURIComponent(id);
  else link.removeAttribute('href');
}

function openDrApproveModal(id, name, requester, reason, hasProof) {
  var modal = document.getElementById('approve-dr-modal');
  var reasonBox = document.getElementById('dr-approve-reason');
  var reasonText = document.getElementById('dr-approve-reason-text');
  if (!modal) return;
  document.getElementById('dr-approve-name').textContent = name;
  document.getElementById('dr-approve-user').textContent = requester;
  document.getElementById('dr-approve-target').value = id;
  var approvalReason = document.getElementById('approve-deletion-reason');
  if (approvalReason) { approvalReason.value = ''; approvalReason.dispatchEvent(new Event('input', { bubbles: true })); }
  if (reasonBox && reasonText) {
    reasonBox.style.display = (reason && String(reason).trim() !== '') ? '' : 'none';
    reasonText.textContent = reason || '';
  }
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function openDrRejectModal(id, name, requester, reason, hasProof) {
  var modal = document.getElementById('reject-dr-modal');
  var reasonBox = document.getElementById('dr-reject-reason');
  var reasonText = document.getElementById('dr-reject-reason-text');
  if (!modal) return;
  document.getElementById('dr-reject-name').textContent = name;
  document.getElementById('dr-reject-user').textContent = requester;
  document.getElementById('dr-reject-target').value = id;
  setDrProofLink('dr-reject-proof', id, hasProof);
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

  var proofThumb = document.getElementById('dr-view-proof-thumb');
  if (proofThumb) {
    proofThumb.addEventListener('click', function() {
      var src = proofThumb.getAttribute('data-full') || proofThumb.src;
      if (!src) return;
      var overlay = document.createElement('div');
      overlay.id = 'dr-proof-lightbox';
      overlay.setAttribute('role', 'dialog');
      overlay.setAttribute('aria-modal', 'true');
      overlay.setAttribute('aria-label', 'Proof image preview');
      overlay.style.position = 'fixed';
      overlay.style.top = '0';
      overlay.style.left = '0';
      overlay.style.width = '100%';
      overlay.style.height = '100%';
      overlay.style.background = 'rgba(0,0,0,0.85)';
      overlay.style.display = 'flex';
      overlay.style.alignItems = 'center';
      overlay.style.justifyContent = 'center';
      overlay.style.zIndex = '10000';
      overlay.style.cursor = 'zoom-out';
      var img = document.createElement('img');
      img.src = src;
      img.alt = 'Attached proof image';
      img.style.maxWidth = '90%';
      img.style.maxHeight = '90%';
      img.style.borderRadius = '8px';
      overlay.appendChild(img);
      var closeButton = document.createElement('button');
      closeButton.type = 'button';
      closeButton.setAttribute('aria-label', 'Close proof image');
      closeButton.title = 'Close proof image';
      closeButton.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>';
      closeButton.style.position = 'absolute';
      closeButton.style.top = '20px';
      closeButton.style.right = '20px';
      closeButton.style.width = '44px';
      closeButton.style.height = '44px';
      closeButton.style.border = '1px solid rgba(255,255,255,0.7)';
      closeButton.style.borderRadius = '50%';
      closeButton.style.background = 'rgba(0,0,0,0.55)';
      closeButton.style.color = '#fff';
      closeButton.style.display = 'grid';
      closeButton.style.placeItems = 'center';
      closeButton.style.cursor = 'pointer';
      overlay.appendChild(closeButton);

      var previousFocus = document.activeElement;
      function closePreview() {
        document.removeEventListener('keydown', onPreviewKeydown, true);
        overlay.remove();
        if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
      }
      function onPreviewKeydown(event) {
        if (event.key === 'Escape') {
          event.preventDefault();
          event.stopImmediatePropagation();
          closePreview();
        }
      }
      overlay.addEventListener('click', closePreview);
      closeButton.addEventListener('click', function(event) {
        event.stopPropagation();
        closePreview();
      });
      document.body.appendChild(overlay);
      document.addEventListener('keydown', onPreviewKeydown, true);
      closeButton.focus();
    });
  }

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
