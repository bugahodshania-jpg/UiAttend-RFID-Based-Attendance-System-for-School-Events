<?php
$orgRegOldLeader = (int)($orgRegOld['leader_id'] ?? 0);
$orgRegEditMode = (int)($orgRegOld['original_leader_id'] ?? 0) > 0;
$orgModalOpen = $orgRegError !== '';
$orgToastTitle = $orgRegNotice === 'Organization deleted.' ? 'Organization deleted' : 'Organization saved';
?>
<?php if ($orgRegNotice !== ''): ?>
<div class="toast-success" id="org-reg-toast" role="status">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </span>
    <div class="toast-content">
        <strong><?php echo $orgToastTitle; ?></strong>
        <span><?php echo htmlspecialchars($orgRegNotice); ?></span>
    </div>
    <button type="button" class="toast-close" id="org-reg-toast-close" aria-label="Dismiss">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
</div>
<?php endif; ?>

<section class="dash-grid">
    <div class="dash-card span-12 org-admins-card">
        <div class="dash-card-head">
            <div>
                <h3>Organizations</h3>
                <p>Each organization is led by an admin who manages attendance for all students.</p>
            </div>
            <button type="button" class="btn-add-schedule" id="open-org-reg-modal">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Add organization
            </button>
        </div>
        <hr class="org-table-rule">
        <div class="table-wrap">
            <table class="dash-table" id="org-admins-table">
                <thead>
                    <tr>
                        <th>Organization</th>
                        <th>User ID</th>
                        <th>Leader</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$orgRegRows): ?>
                        <tr data-empty="1"><td colspan="4" class="empty-state">No organization has been created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orgRegRows as $row): ?>
                            <?php
                                $leaderName = trim((string)$row['first_name'] . ' ' . (string)$row['last_name']);
                                $leaderPublicId = trim((string)($row['leader_public_id'] ?? ''));
                                $leaderEmail = trim((string)($row['email'] ?? ''));
                                $createdLabel = !empty($row['created_at']) ? date('M j, Y', strtotime((string)$row['created_at'])) : '';
                            ?>
                            <tr data-org-row="1"
                                data-org-name="<?php echo htmlspecialchars((string)$row['organization_name'], ENT_QUOTES); ?>"
                                data-leader-id="<?php echo (int)$row['leader_id']; ?>"
                                data-leader-name="<?php echo htmlspecialchars($leaderName, ENT_QUOTES); ?>"
                                data-leader-username="<?php echo htmlspecialchars((string)$row['username'], ENT_QUOTES); ?>"
                                data-leader-public-id="<?php echo htmlspecialchars($leaderPublicId, ENT_QUOTES); ?>"
                                data-leader-email="<?php echo htmlspecialchars($leaderEmail, ENT_QUOTES); ?>"
                                data-org-created="<?php echo htmlspecialchars($createdLabel, ENT_QUOTES); ?>">
                                <td><?php echo htmlspecialchars((string)$row['organization_name']); ?></td>
                                <td><?php echo $leaderPublicId !== '' ? htmlspecialchars($leaderPublicId) : '&mdash;'; ?></td>
                                <td>
                                    <span class="org-leader-name"><?php echo htmlspecialchars($leaderName); ?></span>
                                    <span class="org-leader-handle">@<?php echo htmlspecialchars((string)$row['username']); ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="row-actions">
                                        <div class="row-menu">
                                            <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Organization actions" aria-haspopup="menu" aria-expanded="false">
                                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                            </button>
                                            <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                <button type="button" class="row-menu-item" role="menuitem" data-org-action="view">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                    View
                                                </button>
                                                <button type="button" class="row-menu-item" role="menuitem" data-org-action="edit">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                                    Edit
                                                </button>
                                                <div class="row-menu-sep" aria-hidden="true"></div>
                                                <button type="button" class="row-menu-item row-menu-item-danger" role="menuitem" data-org-action="delete">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                    Delete
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination" id="org-admins-pagination"></div>
    </div>
</section>

<div class="confirm-overlay<?php echo $orgModalOpen ? ' open' : ''; ?>" id="org-reg-modal" aria-hidden="<?php echo $orgModalOpen ? 'false' : 'true'; ?>">
    <div class="confirm-card schedule-card org-reg-card" role="dialog" aria-modal="true" aria-labelledby="org-reg-title">
        <div class="schedule-modal-head">
            <h3 id="org-reg-title"><?php echo $orgRegEditMode ? 'Edit organization' : 'Add organization'; ?></h3>
            <p id="org-reg-subtitle"><?php echo $orgRegEditMode ? 'Update the organization name or its leader.' : 'Name the organization and choose the admin who leads it.'; ?></p>
        </div>
        <form method="post" id="org-reg-form">
            <input type="hidden" name="save_organization" value="1">
            <input type="hidden" name="original_leader_id" id="org-original-leader" value="<?php echo $orgRegEditMode ? (int)$orgRegOld['original_leader_id'] : ''; ?>">
            <div class="schedule-form-error" id="org-reg-error"<?php echo $orgRegError === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($orgRegError); ?></div>
            
            <div id="org-edit-details" class="org-edit-info"<?php echo $orgRegEditMode ? '' : ' hidden'; ?>>
                <div class="edit-info-item">
                    <span class="edit-info-label">Current Leader</span>
                    <span class="edit-info-value" id="org-edit-leader-name">&mdash;</span>
                </div>
                <div class="edit-info-item">
                    <span class="edit-info-label">User ID</span>
                    <span class="edit-info-value" id="org-edit-userid">&mdash;</span>
                </div>
                <div class="edit-info-item">
                    <span class="edit-info-label">Created</span>
                    <span class="edit-info-value" id="org-edit-created">&mdash;</span>
                </div>
            </div>

            <div class="schedule-grid">
                <div class="schedule-field span-2">
                    <label for="org-organization">Organization name</label>
                    <input type="text" id="org-organization" name="organization_name" maxlength="255" required placeholder="Organization full name" value="<?php echo htmlspecialchars($orgRegOld['organization_name'] ?? ''); ?>">
                </div>
                <div class="schedule-field span-2">
                    <label for="org-leader-search">Organization leader</label>
                    <input type="search" id="org-leader-search" placeholder="Type a user ID, name, or username to search" autocomplete="off">
                    <select id="org-leader" name="leader_id" size="5">
                        <option value="">Select an admin</option>
                        <?php foreach (($orgRegAdmins ?? []) as $adm): ?>
                            <?php
                                $admNote = trim((string)($adm['state_note'] ?? ''));
                                $admName = trim($adm['first_name'] . ' ' . $adm['last_name']);
                                $admUserId = trim((string)($adm['user_id'] ?? ''));
                                $admSearch = strtolower(trim($admUserId . ' ' . $admName . ' ' . $adm['username']));
                                $isCurrentLeader = $orgRegEditMode && $orgRegOldLeader === (int)$adm['id'];
                                $admDisabled = $admNote !== '' && !$isCurrentLeader;
                            ?>
                            <option value="<?php echo (int)$adm['id']; ?>" data-search="<?php echo htmlspecialchars($admSearch); ?>" data-note="<?php echo htmlspecialchars($admNote); ?>"<?php echo $admDisabled ? ' disabled' : ''; ?><?php echo $orgRegOldLeader === (int)$adm['id'] ? ' selected' : ''; ?>><?php echo $admUserId !== '' ? htmlspecialchars($admUserId) . ' · ' : ''; ?><?php echo htmlspecialchars($admName . ' (@' . $adm['username'] . ')'); ?><?php echo $admNote !== '' ? ' — ' . htmlspecialchars($admNote) : ''; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="schedule-field-note" id="org-leader-count">Grayed-out admins cannot lead an organization yet.</p>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-org-reg-modal">Cancel</button>
                <button type="submit" class="confirm-btn confirm-ok" id="org-reg-submit"><?php echo $orgRegEditMode ? 'Save changes' : 'Save organization'; ?></button>
            </div>
        </form>
    </div>
</div>

<div class="confirm-overlay" id="org-view-modal" aria-hidden="true">
    <div class="confirm-card org-view-card" role="dialog" aria-modal="true" aria-labelledby="org-view-title">
        <div class="schedule-modal-head">
            <h3 id="org-view-title">Organization details</h3>
            <p>The organization and the admin who leads it.</p>
        </div>
        <div class="org-view-body">
            <dl class="org-view-list">
                <div><dt>Organization</dt><dd id="org-view-name">&mdash;</dd></div>
                <div><dt>User ID</dt><dd id="org-view-userid">&mdash;</dd></div>
                <div><dt>Leader</dt><dd id="org-view-leader">&mdash;</dd></div>
                <div><dt>Username</dt><dd id="org-view-username">&mdash;</dd></div>
                <div><dt>Email</dt><dd id="org-view-email">&mdash;</dd></div>
                <div><dt>Created</dt><dd id="org-view-created">&mdash;</dd></div>
            </dl>
        </div>
        <div class="confirm-actions">
            <button type="button" class="confirm-btn confirm-ok" id="close-org-view-modal">Close</button>
        </div>
    </div>
</div>

<div class="confirm-overlay<?php echo $orgDeleteError !== '' ? ' open' : ''; ?>" id="org-del-modal" aria-hidden="<?php echo $orgDeleteError !== '' ? 'false' : 'true'; ?>">
    <div class="confirm-card delete-card superadmin-delete-card" role="dialog" aria-modal="true" aria-labelledby="org-del-title">
        <div class="schedule-modal-head">
            <h3 id="org-del-title">Delete organization</h3>
            <p id="org-del-text">This removes the organization and its leader mapping. Attendance records are not affected.</p>
        </div>
        <?php if ($orgDeleteError !== ''): ?><div class="schedule-form-error" role="alert"><?php echo htmlspecialchars($orgDeleteError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <?php $reasonInputId = 'org-delete-reason'; $reasonFormId = 'org-del-form'; $reasonValue = $orgDeleteError !== '' ? ($_POST['reason'] ?? '') : ''; include __DIR__ . '/superadmin_deletion_reason_field.php'; ?>
        <div class="confirm-actions">
            <button type="button" class="confirm-btn confirm-cancel" id="cancel-org-del-modal">Cancel</button>
            <button type="button" class="confirm-btn confirm-reject" id="confirm-org-del">Delete</button>
        </div>
    </div>
</div>

<form method="post" id="org-del-form" hidden>
    <input type="hidden" name="org_action" value="delete">
    <input type="hidden" name="leader_id" id="org-del-leader" value="<?php echo $orgDeleteError !== '' ? (int)($_POST['leader_id'] ?? 0) : ''; ?>">
    <input type="hidden" name="organization_name" id="org-del-name" value="<?php echo $orgDeleteError !== '' ? htmlspecialchars((string)($_POST['organization_name'] ?? ''), ENT_QUOTES, 'UTF-8') : ''; ?>">
</form>

<style>
.org-admins-card .dash-card-head { margin-bottom: 16px; }
.org-table-rule {
  border: 0;
  border-top: 1px solid var(--border-light);
  height: 0;
  margin: 0 0 4px;
}
.org-leader-name { display: block; }
.org-leader-handle { display: block; font-size: 12px; color: var(--text-muted, #64748b); }
.schedule-field-note {
  margin: 6px 0 0;
  font-size: 12px;
  color: var(--text-muted, #64748b);
}
.schedule-field select option:disabled { color: #94a3b8; }
.org-reg-card { max-width: 580px; }
.delete-card { max-width: 440px; text-align: center; }
.delete-card .schedule-modal-head { border-bottom: 0; padding-bottom: 0; }
.delete-card .confirm-actions { justify-content: center; padding-top: 20px; }
.org-edit-info { 
  display: flex; 
  gap: 20px; 
  margin-bottom: 20px; 
  padding: 12px 16px; 
  background: var(--bg-soft, #f8fafc); 
  border: 1px solid var(--border-light); 
  border-radius: 2px;
}
.edit-info-item { display: flex; flex-direction: column; gap: 2px; }
.edit-info-label { font-size: 10px; font-weight: 700; color: var(--text-muted, #64748b); text-transform: uppercase; letter-spacing: 0.05em; }
.edit-info-value { font-size: 0.82rem; font-weight: 600; color: var(--text-medium, #475569); }
.org-view-card { max-width: 500px; text-align: left; }
.org-view-body { padding: 18px 28px 24px; }
.org-view-list { margin: 0; display: grid; gap: 10px; }
.org-view-list > div { display: flex; justify-content: space-between; gap: 16px; }
.org-view-list dt { margin: 0; font-size: 12px; color: var(--text-muted, #64748b); }
.org-view-list dd { margin: 0; font-size: 0.84rem; font-weight: 500; color: var(--text-medium, #475569); text-align: right; word-break: break-word; }
.org-view-card .confirm-actions { padding: 0 28px 24px; }
</style>
<script>
(function () {
    var modal = document.getElementById('org-reg-modal');
    var openBtn = document.getElementById('open-org-reg-modal');
    var cancelBtn = document.getElementById('cancel-org-reg-modal');
    var regForm = document.getElementById('org-reg-form');
    var orgInput = document.getElementById('org-organization');
    var originalLeader = document.getElementById('org-original-leader');
    var modalTitle = document.getElementById('org-reg-title');
    var modalSubtitle = document.getElementById('org-reg-subtitle');
    var editInfo = document.getElementById('org-edit-details');
    var editLeaderName = document.getElementById('org-edit-leader-name');
    var editUserId = document.getElementById('org-edit-userid');
    var editCreated = document.getElementById('org-edit-created');
    var submitBtn = document.getElementById('org-reg-submit');
    var leader = document.getElementById('org-leader');
    var leaderSearch = document.getElementById('org-leader-search');
    var leaderCount = document.getElementById('org-leader-count');
    var toast = document.getElementById('org-reg-toast');
    var toastClose = document.getElementById('org-reg-toast-close');

    var viewModal = document.getElementById('org-view-modal');
    var viewClose = document.getElementById('close-org-view-modal');
    var delModal = document.getElementById('org-del-modal');
    var delCancel = document.getElementById('cancel-org-del-modal');
    var delConfirm = document.getElementById('confirm-org-del');
    var delLeader = document.getElementById('org-del-leader');
    var delName = document.getElementById('org-del-name');

    function setOpen(target, open) {
        if (!target) return;
        target.classList.toggle('open', open);
        target.setAttribute('aria-hidden', open ? 'false' : 'true');
    }

    function applyLeaderDisabled(currentLeaderId) {
        if (!leader) return;
        Array.prototype.forEach.call(leader.options, function (opt) {
            if (opt.value === '') return;
            var note = opt.getAttribute('data-note') || '';
            var isCurrent = currentLeaderId && opt.value === String(currentLeaderId);
            opt.disabled = note !== '' && !isCurrent;
        });
    }

    function syncLeaderFilter() {
        if (!leader || !leaderSearch) return;
        var query = leaderSearch.value.trim().toLowerCase();
        var total = 0;
        var shown = 0;
        Array.prototype.forEach.call(leader.options, function (opt) {
            if (opt.value === '') return;
            total++;
            var match = query === '' || (opt.getAttribute('data-search') || '').indexOf(query) !== -1;
            opt.hidden = !match;
            opt.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        if (leaderCount) {
            leaderCount.textContent = query === ''
                ? 'Grayed-out admins cannot lead an organization yet.'
                : 'Showing ' + shown + ' of ' + total + ' admins.';
        }
    }

    function openAddModal() {
        if (originalLeader) originalLeader.value = '';
        if (orgInput) orgInput.value = '';
        if (leader) leader.value = '';
        if (leaderSearch) leaderSearch.value = '';
        if (editInfo) editInfo.hidden = true;
        applyLeaderDisabled(0);
        syncLeaderFilter();
        if (modalTitle) modalTitle.textContent = 'Add organization';
        if (modalSubtitle) modalSubtitle.textContent = 'Name the organization and choose the admin who leads it.';
        if (submitBtn) submitBtn.textContent = 'Save organization';
        setOpen(modal, true);
    }

    function openEditModal(row) {
        var leaderId = row.getAttribute('data-leader-id') || '';
        if (originalLeader) originalLeader.value = leaderId;
        if (orgInput) orgInput.value = row.getAttribute('data-org-name') || '';
        if (editInfo) editInfo.hidden = false;
        if (editLeaderName) editLeaderName.textContent = row.getAttribute('data-leader-name') || '—';
        if (editUserId) editUserId.textContent = row.getAttribute('data-leader-public-id') || '—';
        if (editCreated) editCreated.textContent = row.getAttribute('data-org-created') || '—';
        applyLeaderDisabled(leaderId);
        if (leader) leader.value = leaderId;
        if (leaderSearch) leaderSearch.value = '';
        syncLeaderFilter();
        if (modalTitle) modalTitle.textContent = 'Edit organization';
        if (modalSubtitle) modalSubtitle.textContent = 'Update the organization name or its leader.';
        if (submitBtn) submitBtn.textContent = 'Save changes';
        setOpen(modal, true);
    }

    function openViewModal(row) {
        var set = function (id, value) {
            var el = document.getElementById(id);
            if (el) el.textContent = value && value !== '' ? value : '—';
        };
        set('org-view-name', row.getAttribute('data-org-name'));
        set('org-view-userid', row.getAttribute('data-leader-public-id'));
        set('org-view-leader', row.getAttribute('data-leader-name'));
        set('org-view-username', '@' + (row.getAttribute('data-leader-username') || ''));
        set('org-view-email', row.getAttribute('data-leader-email'));
        set('org-view-created', row.getAttribute('data-org-created'));
        setOpen(viewModal, true);
    }

    function openDeleteModal(row) {
        var name = row.getAttribute('data-org-name') || '';
        if (delLeader) delLeader.value = row.getAttribute('data-leader-id') || '';
        if (delName) delName.value = name;
        var reason = document.getElementById('org-delete-reason');
        if (reason) { reason.value = ''; reason.dispatchEvent(new Event('input', { bubbles: true })); }
        var text = document.getElementById('org-del-text');
        if (text) text.textContent = 'Delete "' + name + '"? This removes the organization and its leader mapping. Attendance records are not affected.';
        setOpen(delModal, true);
    }

    if (openBtn) openBtn.addEventListener('click', openAddModal);
    if (cancelBtn) cancelBtn.addEventListener('click', function () { setOpen(modal, false); });
    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) setOpen(modal, false);
        });
    }
    if (viewClose) viewClose.addEventListener('click', function () { setOpen(viewModal, false); });
    if (viewModal) {
        viewModal.addEventListener('click', function (event) {
            if (event.target === viewModal) setOpen(viewModal, false);
        });
    }
    if (delCancel) delCancel.addEventListener('click', function () { setOpen(delModal, false); });
    if (delModal) {
        delModal.addEventListener('click', function (event) {
            if (event.target === delModal) setOpen(delModal, false);
        });
    }
    if (delConfirm) {
        delConfirm.addEventListener('click', function () {
            if (typeof window.confirmSuperAdminDeletion === 'function') {
                window.confirmSuperAdminDeletion('org-del-form', true);
            }
        });
    }
    if (toastClose) {
        toastClose.addEventListener('click', function () { toast.remove(); });
    }

    /* Edit requires the actor's password before saving. */
    if (regForm) {
        regForm.addEventListener('submit', function (event) {
            var editing = originalLeader && originalLeader.value !== '';
            if (editing && typeof window.requirePassword === 'function') {
                event.preventDefault();
                window.requirePassword('org-reg-form');
            }
        });
    }

    if (leaderSearch) {
        leaderSearch.addEventListener('input', syncLeaderFilter);
        syncLeaderFilter();
    }
    applyLeaderDisabled(originalLeader && originalLeader.value !== '' ? originalLeader.value : 0);

    document.addEventListener('click', function (event) {
        var btn = event.target.closest ? event.target.closest('[data-org-action]') : null;
        if (!btn) return;
        var row = window.getMenuRow ? window.getMenuRow(btn) : btn.closest('tr');
        if (!row) return;
        var action = btn.getAttribute('data-org-action');
        if (action === 'view') openViewModal(row);
        else if (action === 'edit') openEditModal(row);
        else if (action === 'delete') openDeleteModal(row);
    });

    var orgTable = document.getElementById('org-admins-table');
    var orgPagination = document.getElementById('org-admins-pagination');
    var orgPage = 1;
    var orgPerPage = 8;
    function orgRows() {
        if (!orgTable) return [];
        return Array.prototype.slice.call(orgTable.querySelectorAll('tbody tr[data-org-row]'));
    }
    function renderOrgPagination(total) {
        if (!orgPagination) return;
        var totalPages = Math.max(1, Math.ceil(total / orgPerPage));
        if (orgPage > totalPages) orgPage = totalPages;
        var start = (orgPage - 1) * orgPerPage;
        var end = Math.min(start + orgPerPage, total);
        orgPagination.innerHTML = ''
            + '<div class="pg-row">'
            + '<div class="pg-info">Showing ' + (total > 0 ? (start + 1) : 0) + '–' + end + ' of ' + total + ' organizations</div>'
            + '<div class="pg-nav">'
            + '<button type="button" class="pg-btn pg-prev" data-dir="-1"' + (orgPage === 1 ? ' disabled' : '') + '>&#8249;</button>'
            + '<span class="pg-current">' + orgPage + ' / ' + totalPages + '</span>'
            + '<button type="button" class="pg-btn pg-next" data-dir="1"' + (orgPage === totalPages ? ' disabled' : '') + '>&#8250;</button>'
            + '</div></div>';
        orgPagination.querySelectorAll('.pg-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var dir = parseInt(btn.getAttribute('data-dir'), 10) || 0;
                orgPage = Math.max(1, Math.min(totalPages, orgPage + dir));
                applyOrgPage();
            });
        });
    }
    function applyOrgPage() {
        var list = orgRows();
        var totalPages = Math.max(1, Math.ceil(list.length / orgPerPage));
        if (orgPage > totalPages) orgPage = totalPages;
        var start = (orgPage - 1) * orgPerPage;
        var end = start + orgPerPage;
        list.forEach(function (row, index) {
            row.style.display = (index >= start && index < end) ? '' : 'none';
        });
        renderOrgPagination(list.length);
    }
    applyOrgPage();
})();
</script>
