<?php
$orgModalOpen = $orgRegError !== '';
$orgAdminOrgNames = orgRegAdminOrganizationNames($orgRegRows);
// A failed delete reopens the delete confirmation; any other edit error reopens the edit modal.
$orgDeleteModalOpen = $orgEditError !== '' && !empty($orgEditOld['delete']);
$orgEditModalOpen = $orgEditError !== '' && !$orgDeleteModalOpen;

// user_id => [organization name, ...] for everyone who administers an organization.
function orgRegAdminOrganizationNames($rows) {
    $map = [];
    foreach ($rows as $row) {
        foreach ($row['admins'] as $admin) {
            $map[(int)$admin['user_id']][] = $row['name'];
        }
    }
    return $map;
}

function orgRegScopeLabel($row, $catalog) {
    if ($row['scope_type'] === 'all') {
        return 'All Students';
    }
    if ($row['scope_type'] === 'members') {
        return 'Members only · ' . count($row['members']) . ' member' . (count($row['members']) === 1 ? '' : 's');
    }
    if ($row['scope_type'] === 'college') {
        return 'College · ' . ($catalog[$row['scope_value']]['name'] ?? $row['scope_value']);
    }
    $programInfo = csuProgramByCode($row['scope_value']);
    if ($programInfo && !empty($programInfo['group'])) {
        $programLabel = $programInfo['group'] . ' — ' . $programInfo['name'];
    } else {
        $programLabel = $programInfo ? ($programInfo['code'] . ' — ' . $programInfo['name']) : $row['scope_value'];
    }
    return 'Program · ' . $programLabel;
}

// College that a program code belongs to (used to preselect the edit form).
function orgRegProgramCollege($catalog, $programCode) {
    foreach ($catalog as $collegeCode => $college) {
        foreach ($college['programs'] as $program) {
            if ($program['code'] === $programCode) return $collegeCode;
        }
    }
    return '';
}

function orgRegCollegeOptions($catalog, $selected) {
    $html = '<option value="">Select college</option>';
    foreach ($catalog as $collegeCode => $college) {
        $label = $collegeCode === 'GRAD' ? $college['name'] : $collegeCode . ' — ' . $college['name'];
        $html .= '<option value="' . htmlspecialchars($collegeCode) . '"' . ($selected === $collegeCode ? ' selected' : '') . '>' . htmlspecialchars($label) . '</option>';
    }
    return $html;
}

// Dropdown user picker with a search box inside it. The button shows the chosen user;
// the chosen id goes in the hidden admin_user_id field. Options come from the
// #org-assignable-users JSON below. An optional picker also offers "No admin".
function orgRegUserPicker($id, $users, $selectedId, $required) {
    $selectedLabel = '';
    foreach ($users as $u) {
        if ((int)$u['id'] === (int)$selectedId) {
            $name = trim($u['first_name'] . ' ' . $u['last_name']);
            $selectedLabel = ($name !== '' ? $name : $u['username']) . ' (@' . $u['username'] . ')';
        }
    }
    $placeholder = $required ? 'Select a user' : 'No admin yet';
    ob_start(); ?>
<div class="org-user-picker<?php echo $selectedLabel !== '' ? ' has-choice' : ''; ?>" data-required="<?php echo $required ? '1' : '0'; ?>" data-placeholder="<?php echo htmlspecialchars($placeholder); ?>">
    <button type="button" id="<?php echo $id; ?>" class="org-user-trigger" aria-haspopup="listbox" aria-expanded="false" aria-controls="<?php echo $id; ?>-panel">
        <span class="org-user-trigger-label"><?php echo htmlspecialchars($selectedLabel !== '' ? $selectedLabel : $placeholder); ?></span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
    </button>
    <input type="hidden" name="admin_user_id" class="org-user-id" value="<?php echo $selectedLabel !== '' ? (int)$selectedId : ''; ?>">
    <div class="org-user-panel" id="<?php echo $id; ?>-panel" hidden>
        <div class="org-user-panel-search">
            <input type="text" class="org-user-search" placeholder="Search by name, username, student ID, or program" autocomplete="off" aria-label="Search users">
        </div>
        <ul class="org-user-options" role="listbox"></ul>
        <div class="org-user-count"></div>
    </div>
    <div class="org-user-error" hidden></div>
</div>
<?php
    return ob_get_clean();
}

// Scope fields (scope type + college / program pickers) shared by both modals.
function orgRegScopeFields($prefix, $catalog, $old, $locked = false) {
    $type = $old['scope_type'] ?? 'all';
    $lock = $locked ? ' disabled' : '';
    ob_start(); ?>
                <div class="schedule-field span-2">
                    <label for="<?php echo $prefix; ?>-scope-type">Student scope</label>
                    <select id="<?php echo $prefix; ?>-scope-type" name="scope_type" required<?php echo $lock; ?>>
                        <option value="all"<?php echo $type === 'all' ? ' selected' : ''; ?>>All Students</option>
                        <option value="college"<?php echo $type === 'college' ? ' selected' : ''; ?>>By college</option>
                        <option value="program"<?php echo $type === 'program' ? ' selected' : ''; ?>>By program</option>
                        <option value="members"<?php echo $type === 'members' ? ' selected' : ''; ?>>Members only (religious, music, and other clubs)</option>
                    </select>
                    <p class="org-field-hint<?php echo $type === 'members' ? '' : ' is-hidden'; ?>" id="<?php echo $prefix; ?>-members-hint"><?php echo $locked
                        ? 'This organization covers only the students on its member list. Open Members from the row menu to change it.'
                        : 'Members can come from any college. After registering, you will add them by student ID.'; ?></p>
                </div>
                <div class="schedule-field span-2<?php echo $type === 'college' ? '' : ' is-hidden'; ?>" id="<?php echo $prefix; ?>-college-box">
                    <label for="<?php echo $prefix; ?>-college">College</label>
                    <select id="<?php echo $prefix; ?>-college" name="college"<?php echo $lock; ?>><?php echo orgRegCollegeOptions($catalog, $old['college'] ?? ''); ?></select>
                </div>
                <div class="schedule-field span-2<?php echo $type === 'program' ? '' : ' is-hidden'; ?>" id="<?php echo $prefix; ?>-program-college-box">
                    <label for="<?php echo $prefix; ?>-program-college">Which college belongs</label>
                    <select id="<?php echo $prefix; ?>-program-college" name="program_college"<?php echo $lock; ?>><?php echo orgRegCollegeOptions($catalog, $old['program_college'] ?? ''); ?></select>
                </div>
                <div class="schedule-field span-2<?php echo $type === 'program' ? '' : ' is-hidden'; ?>" id="<?php echo $prefix; ?>-program-box">
                    <label for="<?php echo $prefix; ?>-program">Program</label>
                    <select id="<?php echo $prefix; ?>-program" name="program" data-selected="<?php echo htmlspecialchars($old['program'] ?? ''); ?>"<?php echo $lock; ?>>
                        <option value="">Select a college first</option>
                    </select>
                </div>
<?php if ($locked): ?>
                <p class="org-field-hint org-scope-locked-hint span-2">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    The student scope can't be changed after registration, because its admins were chosen for these students.
                </p>
<?php endif; ?>
<?php
    return ob_get_clean();
}
?>
<?php if ($orgRegNotice !== ''): ?>
<div class="toast-success" id="org-reg-toast" role="status">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </span>
    <div class="toast-content">
        <strong><?php echo htmlspecialchars($orgRegNoticeTitle !== '' ? $orgRegNoticeTitle : 'Saved'); ?></strong>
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
                <h3>Registered organizations</h3>
                <p>Each organization covers the students in its scope. Its admins can use attendance for that organization.</p>
            </div>
            <button type="button" class="btn-add-schedule" id="open-org-reg-modal">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Register an Organization
            </button>
        </div>
        <hr class="org-table-rule">
        <div class="table-wrap">
            <table class="dash-table" id="org-admins-table">
                <thead>
                    <tr>
                        <th>Organization</th>
                        <th>Scope</th>
                        <th class="org-actions-col text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$orgRegRows): ?>
                        <tr data-empty="1"><td colspan="3" class="empty-state">No organization has been registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orgRegRows as $row): ?>
                            <?php
                                $editData = [
                                    'id' => (int)$row['id'],
                                    'name' => $row['name'],
                                    'scope_type' => $row['scope_type'],
                                    'college' => $row['scope_type'] === 'college' ? $row['scope_value'] : '',
                                    'program_college' => $row['scope_type'] === 'program' ? orgRegProgramCollege($orgRegCatalog, $row['scope_value']) : '',
                                    'program' => $row['scope_type'] === 'program' ? $row['scope_value'] : '',
                                    'admins' => count($row['admins']),
                                    'admin_list' => array_map(function ($a) use ($orgAdminOrgNames, $row) {
                                        $name = trim($a['first_name'] . ' ' . $a['last_name']);
                                        return [
                                            'user_id' => (int)$a['user_id'],
                                            'name' => $name !== '' ? $name : $a['username'],
                                            'username' => $a['username'],
                                            'was_student' => ($a['role'] ?? '') === 'User',
                                            'other_orgs' => array_values(array_filter($orgAdminOrgNames[(int)$a['user_id']] ?? [], function ($n) use ($row) {
                                                return $n !== $row['name'];
                                            })),
                                        ];
                                    }, $row['admins']),
                                    'member_list' => array_map(function ($m) {
                                        $name = trim($m['first_name'] . ' ' . $m['last_name']);
                                        return [
                                            'user_id' => (int)$m['user_id'],
                                            'name' => $name !== '' ? $name : $m['username'],
                                            'student_id' => trim((string)$m['institutional_id']) !== '' ? trim((string)$m['institutional_id']) : (string)$m['public_user_id'],
                                            'program' => trim((string)($m['program'] ?? '')),
                                        ];
                                    }, $row['members']),
                                    'events' => (int)($row['usage']['events'] ?? 0),
                                    'records' => (int)($row['usage']['records'] ?? 0),
                                ];
                            ?>
                            <tr data-org-row="1" data-org="<?php echo htmlspecialchars(json_encode($editData, JSON_UNESCAPED_UNICODE)); ?>">
                                <td class="org-name-cell">
                                    <?php echo htmlspecialchars($row['name']); ?>
                                    <span class="org-admin-count"><?php echo $row['admins'] ? count($row['admins']) . ' admin' . (count($row['admins']) === 1 ? '' : 's') : 'No admin yet'; ?></span>
                                </td>
                                <td class="org-scope-cell"><?php echo htmlspecialchars(orgRegScopeLabel($row, $orgRegCatalog)); ?></td>
                                <td class="org-actions-col text-center">
                                    <div class="row-actions">
                                        <div class="row-menu">
                                            <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions for <?php echo htmlspecialchars($row['name']); ?>" aria-haspopup="true" aria-expanded="false">
                                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                            </button>
                                            <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                <button type="button" class="row-menu-item" role="menuitem" onclick="orgOpenEdit(getMenuRow(this))">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                                    Edit
                                                </button>
                                                <button type="button" class="row-menu-item" role="menuitem" onclick="orgOpenAdmins(getMenuRow(this))">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                                    Admins
                                                </button>
                                                <?php if ($row['scope_type'] === 'members'): ?>
                                                <button type="button" class="row-menu-item" role="menuitem" onclick="orgOpenMembers(getMenuRow(this))">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                                                    Members
                                                </button>
                                                <?php endif; ?>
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

<!-- Register an organization -->
<div class="confirm-overlay<?php echo $orgModalOpen ? ' open' : ''; ?>" id="org-reg-modal" aria-hidden="<?php echo $orgModalOpen ? 'false' : 'true'; ?>">
    <div class="confirm-card schedule-card org-reg-card" role="dialog" aria-modal="true" aria-labelledby="org-reg-title">
        <div class="schedule-modal-head">
            <h3 id="org-reg-title">Register an Organization</h3>
            <p>Enter the organization and the students it covers. You can choose its admin now or add admins later.</p>
        </div>
        <form method="post" id="org-reg-form">
            <div class="schedule-form-error"<?php echo $orgRegError === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($orgRegError); ?></div>
            <div class="schedule-grid">
                <div class="schedule-field span-2">
                    <label for="reg-name">Organization name</label>
                    <input type="text" id="reg-name" name="organization_name" maxlength="150" required placeholder="Full organization name, or its acronym if it has no full name" value="<?php echo htmlspecialchars($orgRegOld['organization_name'] ?? ''); ?>">
                </div>
                <?php echo orgRegScopeFields('reg', $orgRegCatalog, $orgRegOld); ?>
                <div class="schedule-field span-2">
                    <label for="org-admin-user">Admin <span class="org-optional">(optional)</span></label>
                    <?php echo orgRegUserPicker('org-admin-user', $orgAssignableUsers, $orgRegOld['admin_user_id'] ?? 0, false); ?>
                    <p class="org-field-hint">Only users inside the student scope above are listed. Leave empty to add admins later. A student stays a student and switches to this organization from their profile menu.</p>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" data-close-modal="org-reg-modal">Cancel</button>
                <button type="submit" class="confirm-btn confirm-ok" name="register_org" value="1">Register organization</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit or delete an organization -->
<div class="confirm-overlay<?php echo $orgEditModalOpen ? ' open' : ''; ?>" id="org-edit-modal" aria-hidden="<?php echo $orgEditModalOpen ? 'false' : 'true'; ?>">
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="org-edit-title">
        <div class="schedule-modal-head">
            <h3 id="org-edit-title">Edit organization</h3>
            <p>Change the organization name. Its student scope is shown for reference.</p>
        </div>
        <div class="schedule-form-error" id="org-edit-error"<?php echo $orgEditModalOpen ? '' : ' hidden'; ?>><?php echo $orgEditModalOpen ? htmlspecialchars($orgEditError) : ''; ?></div>
        <form method="post" id="org-edit-form">
            <input type="hidden" name="organization_id" id="edit-org-id" value="<?php echo (int)($orgEditOld['organization_id'] ?? 0); ?>">
            <div class="schedule-grid">
                <div class="schedule-field span-2">
                    <label for="edit-name">Organization name</label>
                    <input type="text" id="edit-name" name="organization_name" maxlength="150" required value="<?php echo htmlspecialchars($orgEditOld['organization_name'] ?? ''); ?>">
                    <p class="org-field-hint" id="edit-rename-hint" hidden></p>
                </div>
                <?php echo orgRegScopeFields('edit', $orgRegCatalog, $orgEditOld, true); ?>
            </div>
            <div class="confirm-actions org-edit-actions">
                <button type="button" class="org-delete-toggle" id="org-delete-toggle">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg>
                    Delete organization
                </button>
                <span class="org-actions-spacer"></span>
                <button type="button" class="confirm-btn confirm-cancel" data-close-modal="org-edit-modal">Cancel</button>
                <button type="submit" class="confirm-btn confirm-ok" name="edit_org" value="1">Save changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete confirmation, opened from the edit modal -->
<div class="confirm-overlay org-delete-overlay<?php echo $orgDeleteModalOpen ? ' open' : ''; ?>" id="org-delete-modal" aria-hidden="<?php echo $orgDeleteModalOpen ? 'false' : 'true'; ?>">
    <div class="confirm-card org-delete-card" role="alertdialog" aria-modal="true" aria-labelledby="org-delete-title">
        <div class="confirm-icon reject-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg>
        </div>
        <h3 class="confirm-title" id="org-delete-title">Delete <span id="delete-org-name">this organization</span>?</h3>
        <div class="schedule-form-error" id="org-delete-error"<?php echo $orgDeleteModalOpen ? '' : ' hidden'; ?>><?php echo $orgDeleteModalOpen ? htmlspecialchars($orgEditError) : ''; ?></div>
        <form method="post" id="org-delete-form">
            <input type="hidden" name="organization_id" id="delete-org-id" value="<?php echo (int)($orgEditOld['organization_id'] ?? 0); ?>">
            <ul id="delete-org-effects"></ul>
            <label for="delete-password">Enter your password to confirm</label>
            <input type="password" id="delete-password" name="confirm_password" autocomplete="current-password" required>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="org-delete-cancel">Keep organization</button>
                <button type="submit" class="confirm-btn org-delete-confirm" name="delete_org" value="1">Delete permanently</button>
            </div>
        </form>
    </div>
</div>

<!-- Admins of an organization: list, remove, add -->
<div class="confirm-overlay" id="org-admins-modal" aria-hidden="true">
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="org-admins-title">
        <div class="schedule-modal-head">
            <h3 id="org-admins-title">Admins</h3>
            <p>These people can use attendance for this organization and its students.</p>
        </div>
        <div class="schedule-form-error" id="org-admins-error"<?php echo $orgAdminsError === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($orgAdminsError); ?></div>
        <div class="org-admins-body">
            <ul class="org-admins-list" id="org-admins-list"></ul>
            <p class="org-admins-empty" id="org-admins-empty" hidden>No admins yet. Add one below.</p>

            <form method="post" class="org-admins-add" id="org-admins-add-form">
                <input type="hidden" name="organization_id" class="org-admins-org-id" value="">
                <label for="org-admins-pick">Add admin</label>
                <?php if (!$orgAssignableUsers): ?>
                    <p class="org-field-hint">No users are available. Only active, approved students and Admins can be added.</p>
                <?php else: ?>
                    <div class="org-admins-add-row">
                        <?php echo orgRegUserPicker('org-admins-pick', $orgAssignableUsers, 0, true); ?>
                        <button type="submit" class="confirm-btn confirm-ok" name="add_org_admin" value="1">Add</button>
                    </div>
                    <p class="org-field-hint" id="org-admins-scope-hint">Only users inside this organization's student scope are listed. A person can be an admin of several organizations. A student stays a student and switches to this organization from their profile menu.</p>
                <?php endif; ?>
            </form>
        </div>
        <div class="confirm-actions">
            <button type="button" class="confirm-btn confirm-cancel" data-close-modal="org-admins-modal">Close</button>
        </div>
    </div>
</div>
<!-- One shared form posts the Remove buttons in the Admins modal. -->
<form method="post" id="org-admin-remove-form" hidden>
    <input type="hidden" name="organization_id" class="org-admins-org-id" value="">
    <input type="hidden" name="admin_user_id" id="org-admin-remove-id" value="">
    <input type="hidden" name="remove_org_admin" value="1">
</form>

<!-- Member list of a members-only organization: search, remove, add by ID -->
<div class="confirm-overlay" id="org-members-modal" aria-hidden="true">
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="org-members-title">
        <div class="schedule-modal-head">
            <h3 id="org-members-title">Members</h3>
            <p>This organization's events are for these students. Anyone else who taps is recorded as a guest.</p>
        </div>
        <div class="schedule-form-error" id="org-members-error"<?php echo $orgMembersError === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($orgMembersError); ?></div>
        <div class="org-admins-body">
            <input type="text" class="org-user-search org-members-search" id="org-members-search" placeholder="Search members by name, ID, or program" autocomplete="off" aria-label="Search members">
            <ul class="org-admins-list org-members-list" id="org-members-list"></ul>
            <p class="org-admins-empty" id="org-members-empty" hidden></p>

            <form method="post" class="org-admins-add" id="org-members-add-form">
                <input type="hidden" name="organization_id" class="org-members-org-id" value="">
                <label for="org-members-ids">Add members by student ID</label>
                <textarea id="org-members-ids" name="member_ids" rows="3" required placeholder="2026-0003&#10;2026-0004"><?php echo htmlspecialchars($orgMembersText); ?></textarea>
                <p class="org-field-hint">Enter one ID, or paste a whole list with one ID per line. Students must already have an active, approved account.</p>
                <div class="org-members-add-actions">
                    <button type="submit" class="confirm-btn confirm-ok" name="add_org_members" value="1">Add members</button>
                </div>
            </form>
        </div>
        <div class="confirm-actions">
            <button type="button" class="confirm-btn confirm-cancel" data-close-modal="org-members-modal">Close</button>
        </div>
    </div>
</div>
<form method="post" id="org-member-remove-form" hidden>
    <input type="hidden" name="organization_id" class="org-members-org-id" value="">
    <input type="hidden" name="member_user_id" id="org-member-remove-id" value="">
    <input type="hidden" name="remove_org_member" value="1">
</form>

<style>
.schedule-field.is-hidden, .org-field-hint.is-hidden { display: none; }
.org-admins-card .dash-card-head { margin-bottom: 16px; }
.org-table-rule {
  border: 0;
  border-top: 1px solid var(--border-light);
  height: 0;
  margin: 0 0 4px;
}
#org-admins-table td, #org-admins-table th { white-space: normal; vertical-align: middle; }
#org-admins-table .org-scope-cell { min-width: 180px; max-width: 320px; }
.org-name-cell { font-weight: 600; min-width: 140px; }
#org-admins-table .org-actions-col { white-space: nowrap; width: 1%; text-align: center; }
.org-admin-count { display: block; margin-top: 2px; font-size: 0.78rem; font-weight: 400; color: #94a3b8; }
.org-admins-body { padding: 18px 28px 0; }
#org-admins-modal .schedule-card form.org-admins-add, #org-members-modal .schedule-card form.org-admins-add { padding: 14px 0 0; }
#org-admins-modal .confirm-actions, #org-members-modal .confirm-actions { padding: 16px 28px 24px; margin: 0; }
#org-admins-error, #org-edit-error, #org-members-error { margin: 16px 28px 0; }
@media (max-width: 640px) {
  .org-admins-body, #org-admins-modal .confirm-actions, #org-members-modal .confirm-actions { padding-left: 18px; padding-right: 18px; }
  #org-admins-error, #org-edit-error, #org-members-error { margin-left: 18px; margin-right: 18px; }
}
.org-admins-list { list-style: none; margin: 0 0 16px; padding: 0; border: 1px solid #e2e8f0; border-radius: 8px; }
.org-admins-list li { display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-top: 1px solid #e2e8f0; }
.org-admins-list li:first-child { border-top: 0; }
.org-admins-list .who { flex: 1; min-width: 0; }
.org-admins-list .who strong { display: block; font-size: 0.92rem; color: #0f172a; }
.org-admins-list .who span { font-size: 0.8rem; color: #64748b; }
.org-admin-remove {
  padding: 6px 12px; border: 1px solid #fecaca; border-radius: 6px; background: #fff;
  color: #b91c1c; font-size: 0.82rem; font-weight: 600; cursor: pointer;
}
.org-admin-remove:hover { background: #fef2f2; }
.org-admins-empty { margin: 0 0 16px; color: #94a3b8; font-style: italic; }
.org-members-search { margin-bottom: 10px; }
.org-members-list { max-height: 240px; overflow-y: auto; }
#org-members-ids {
  width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 6px;
  font: inherit; resize: vertical;
}
#org-members-ids:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.15); }
.org-members-add-actions { display: flex; justify-content: flex-end; margin-top: 10px; }
.org-admins-add { padding-top: 14px; border-top: 1px solid #e2e8f0; }
.org-admins-add > label { display: block; margin-bottom: 8px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #64748b; }
.org-admins-add-row { display: flex; gap: 8px; align-items: flex-start; }
/* Same fixed height for the search box and the Add button so they line up
   (align-items stays flex-start so a validation message below the box doesn't stretch the button). */
.org-admins-add-row .confirm-btn { height: 44px; padding-top: 0; padding-bottom: 0; box-sizing: border-box; }
.org-admins-add-row .confirm-btn { flex: 0 0 auto; }
#org-edit-modal select:disabled {
  background-color: #f1f5f9; color: #64748b; border-color: #e2e8f0; cursor: not-allowed; opacity: 1;
}
.org-scope-locked-hint { grid-column: 1 / -1; display: flex; align-items: center; gap: 6px; margin: -4px 0 0; color: #64748b; }
.org-scope-locked-hint svg { flex: 0 0 auto; }
.org-optional { font-weight: 400; text-transform: none; letter-spacing: 0; color: #94a3b8; }
.org-user-picker { position: relative; flex: 1; min-width: 0; }
.org-user-trigger {
  display: flex; align-items: center; justify-content: space-between; gap: 8px; width: 100%; height: 44px;
  box-sizing: border-box; padding: 0 12px; border: 1px solid #e2e8f0; border-radius: 6px; background: #fff;
  font: inherit; color: #94a3b8; text-align: left; cursor: pointer;
}
.org-user-trigger-label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.org-user-trigger svg { flex: 0 0 auto; color: #64748b; transition: transform .15s ease; }
.org-user-trigger:hover { border-color: #cbd5e1; }
.org-user-trigger:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.15); }
.org-user-trigger[aria-expanded="true"] { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.15); }
.org-user-trigger[aria-expanded="true"] svg { transform: rotate(180deg); }
.org-user-picker.has-choice .org-user-trigger { color: #0f172a; border-color: #86efac; background: #f0fdf4; }
.org-user-panel {
  position: fixed; z-index: 6000; box-sizing: border-box; display: flex; flex-direction: column;
  background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 12px 28px rgba(15,23,42,.16); overflow: hidden;
}
.org-user-panel[hidden] { display: none; }
.org-user-panel-search { padding: 8px; border-bottom: 1px solid #f1f5f9; }
.org-user-search {
  width: 100%; height: 38px; box-sizing: border-box; padding: 0 12px 0 34px; border: 1px solid #e2e8f0; border-radius: 6px;
  font: inherit; font-size: 0.9rem; background: #f8fafc url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cline x1='21' y1='21' x2='16.65' y2='16.65'/%3E%3C/svg%3E") no-repeat 10px center;
}
.org-user-search:focus { outline: none; border-color: #3b82f6; background-color: #fff; }
.org-user-options { list-style: none; margin: 0; padding: 4px; overflow-y: auto; flex: 1 1 auto; min-height: 0; }
.org-user-options li { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 6px; cursor: pointer; }
.org-user-options li .who { flex: 1; min-width: 0; }
.org-user-options li strong { display: block; font-size: 0.9rem; color: #0f172a; }
.org-user-options li .who > span { display: block; font-size: 0.78rem; color: #64748b; }
.org-user-options li .org-user-sid { font-weight: 600; color: #334155; }
.org-user-options li .org-user-school { margin-top: 1px; color: #475569; }
.org-user-options li .org-user-school em { color: #94a3b8; }
.org-user-options li .org-user-orgs { margin-top: 1px; color: #1d4ed8; }
.org-user-options li mark { background: #fef08a; color: inherit; padding: 0; }
.org-user-options li .kind { flex: 0 0 auto; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 600; background: #f1f5f9; color: #475569; }
.org-user-options li .kind.is-student { background: #ecfdf5; color: #047857; }
.org-user-options li.is-active { background: #eff6ff; }
.org-user-options li.is-selected strong { color: #1d4ed8; }
.org-user-options li.org-user-clear strong { color: #64748b; font-weight: 500; font-style: italic; }
.org-user-options li.org-user-none { cursor: default; color: #94a3b8; font-style: italic; background: none; }
.org-user-count { padding: 6px 12px; border-top: 1px solid #f1f5f9; font-size: 0.75rem; color: #94a3b8; }
.org-user-error { margin-top: 6px; font-size: 0.8rem; font-weight: 600; color: #dc2626; }
.org-field-hint { margin: 6px 0 0; font-size: 0.8rem; color: #64748b; }
.org-edit-actions { align-items: center; }
.org-actions-spacer { flex: 1; }
.org-delete-toggle {
  display: inline-flex; align-items: center; gap: 6px; padding: 8px 4px;
  border: 0; background: none; color: #b91c1c; font-weight: 600; font-size: 0.85rem; cursor: pointer;
}
.org-delete-toggle:hover { text-decoration: underline; }
.org-delete-overlay { z-index: 1050; }
.org-delete-card { max-width: 440px; max-height: calc(100vh - 32px); overflow-y: auto; padding: 26px 28px 24px; text-align: center; }
.org-delete-card .confirm-title { color: #991b1b; }
.org-delete-card .schedule-form-error { text-align: left; }
.org-delete-card ul { margin: 4px 0 16px; padding: 12px 14px 12px 30px; text-align: left; color: #7f1d1d; font-size: 0.84rem; line-height: 1.55; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; }
.org-delete-card label { display: block; text-align: left; font-size: 0.8rem; font-weight: 600; color: #334155; margin-bottom: 6px; }
.org-delete-card input[type=password] {
  width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 6px; font: inherit;
}
.org-delete-card input[type=password]:focus { outline: none; border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,.15); }
.org-delete-card .confirm-actions { margin-top: 18px; }
.org-delete-confirm { background: #dc2626; border-color: #dc2626; color: #fff; }
.org-delete-confirm:hover { background: #b91c1c; }
</style>
<script type="application/json" id="org-assignable-users"><?php
    // For each user, the catalog colleges/programs whose student scope they fall into,
    // using attendanceSchoolInScope() so the picker agrees with the server's check.
    $orgScopeTargets = ['college' => array_keys($orgRegCatalog), 'program' => []];
    foreach ($orgRegCatalog as $orgCollege) {
        foreach ($orgCollege['programs'] as $orgProgram) $orgScopeTargets['program'][] = $orgProgram['code'];
    }
    echo json_encode(array_map(function ($u) use ($orgAdminOrgNames, $orgScopeTargets, $connect) {
        $inColleges = array_values(array_filter($orgScopeTargets['college'], function ($code) use ($u, $connect) {
            return attendanceSchoolInScope($connect, $u['college'] ?? '', $u['program'] ?? '', 'college', $code);
        }));
        $inPrograms = array_values(array_filter($orgScopeTargets['program'], function ($code) use ($u, $connect) {
            return attendanceSchoolInScope($connect, $u['college'] ?? '', $u['program'] ?? '', 'program', $code);
        }));
        return [
            'in_colleges' => $inColleges,
            'in_programs' => $inPrograms,
            'id' => (int)$u['id'],
            'name' => trim($u['first_name'] . ' ' . $u['last_name']) !== '' ? trim($u['first_name'] . ' ' . $u['last_name']) : $u['username'],
            'username' => $u['username'],
            'kind' => $u['role'] === 'User' ? 'Student' : 'Admin',
            'student_id' => trim((string)($u['institutional_id'] ?? '')),
            'college' => trim((string)($u['college'] ?? '')),
            'program' => trim((string)($u['program'] ?? '')),
            'org_ids' => $u['org_ids'],
            'org_names' => $orgAdminOrgNames[(int)$u['id']] ?? [],
        ];
    }, $orgAssignableUsers), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?></script>
<script type="application/json" id="org-program-catalog"><?php echo json_encode($orgRegCatalog, JSON_UNESCAPED_UNICODE); ?></script>
<script>
(function () {
    var regModal = document.getElementById('org-reg-modal');
    var editModal = document.getElementById('org-edit-modal');
    var catalog = JSON.parse(document.getElementById('org-program-catalog').textContent || '{}');
    var toast = document.getElementById('org-reg-toast');
    var toastClose = document.getElementById('org-reg-toast-close');

    function setOpen(target, open) {
        target.classList.toggle('open', open);
        target.setAttribute('aria-hidden', open ? 'false' : 'true');
    }

    // Scope pickers: the same behaviour for the register (reg-) and edit (edit-) forms.
    function wireScope(prefix) {
        var el = function (suffix) { return document.getElementById(prefix + '-' + suffix); };
        var scope = el('scope-type'), programCollege = el('program-college'), programSelect = el('program');
        function syncPrograms() {
            var collegeCode = programCollege.value;
            var current = programSelect.value || programSelect.getAttribute('data-selected') || '';
            var collegeInfo = catalog[collegeCode];
            programSelect.innerHTML = '';
            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = collegeCode ? 'Select program' : 'Select a college first';
            programSelect.appendChild(placeholder);
            if (collegeInfo) {
                var groups = {}, order = [];
                collegeInfo.programs.forEach(function (item) {
                    var g = item.group || '';
                    if (!groups[g]) { groups[g] = []; order.push(g); }
                    groups[g].push(item);
                });
                order.forEach(function (g) {
                    var parent = programSelect;
                    if (g) { parent = document.createElement('optgroup'); parent.label = g; programSelect.appendChild(parent); }
                    groups[g].forEach(function (item) {
                        var opt = document.createElement('option');
                        opt.value = item.code;
                        opt.textContent = item.group ? item.name : (item.code + ' — ' + item.name);
                        parent.appendChild(opt);
                    });
                });
            }
            programSelect.value = current;
            if (programSelect.value !== current) programSelect.value = '';
            programSelect.setAttribute('data-selected', programSelect.value);
        }
        function syncScope() {
            var type = scope.value;
            el('college-box').classList.toggle('is-hidden', type !== 'college');
            el('program-college-box').classList.toggle('is-hidden', type !== 'program');
            el('program-box').classList.toggle('is-hidden', type !== 'program');
            el('members-hint').classList.toggle('is-hidden', type !== 'members');
            if (type === 'program') syncPrograms();
        }
        scope.addEventListener('change', syncScope);
        programCollege.addEventListener('change', function () { programSelect.setAttribute('data-selected', ''); syncPrograms(); });
        syncScope();
        return {
            set: function (data) {
                scope.value = data.scope_type || 'all';
                el('college').value = data.college || '';
                programCollege.value = data.program_college || '';
                programSelect.value = '';
                programSelect.setAttribute('data-selected', data.program || '');
                syncScope();
            }
        };
    }
    wireScope('reg');
    var editScope = wireScope('edit');

    document.getElementById('open-org-reg-modal').addEventListener('click', function () { setOpen(regModal, true); });
    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () { setOpen(document.getElementById(btn.getAttribute('data-close-modal')), false); });
    });
    [regModal, editModal].forEach(function (m) {
        m.addEventListener('click', function (event) { if (event.target === m) setOpen(m, false); });
    });
    if (toastClose) {
        toastClose.addEventListener('click', function () { toast.remove(); });
    }

    // ----- Edit / delete modal -----
    var orgsById = {};
    var editName = document.getElementById('edit-name');
    var renameHint = document.getElementById('edit-rename-hint');
    var deleteModal = document.getElementById('org-delete-modal');
    var deletePassword = document.getElementById('delete-password');
    var editError = document.getElementById('org-edit-error');
    var current = null;

    function plural(n, word) { return n + ' ' + word + (n === 1 ? '' : 's'); }
    // Delete swaps the edit modal for its own confirmation; "Keep organization" swaps back.
    function showDelete(show) {
        setOpen(editModal, !show);
        setOpen(deleteModal, show);
        if (show) {
            deletePassword.value = '';
            document.getElementById('org-delete-error').hidden = true;
            setTimeout(function () { deletePassword.focus(); }, 50);
        }
    }
    function updateRenameHint() {
        if (!current) return;
        var renamed = editName.value.trim() !== current.name && (current.events > 0 || current.records > 0);
        renameHint.hidden = !renamed;
        if (renamed) {
            renameHint.textContent = 'Renaming also updates ' + plural(current.events, 'event schedule') + ' and '
                + plural(current.records, 'attendance record') + ' that use "' + current.name + '".';
        }
    }
    function fillEdit(data, keepFields) {
        current = data;
        document.getElementById('org-edit-title').textContent = 'Edit ' + data.name;
        document.getElementById('edit-org-id').value = data.id;
        document.getElementById('delete-org-id').value = data.id;
        document.getElementById('delete-org-name').textContent = data.name;
        if (!keepFields) {
            editName.value = data.name;
        }
        editScope.set(data);   // locked fields: always the stored scope
        var effects = document.getElementById('delete-org-effects');
        effects.innerHTML = '';
        [
            data.admins > 0 ? plural(data.admins, 'admin') + ' will lose access to this organization. Promoted students become students again.' : 'It has no admins.',
            (data.events > 0 || data.records > 0)
                ? plural(data.events, 'event schedule') + ' and ' + plural(data.records, 'attendance record') + ' are kept and still show its name.'
                : 'It has no events or attendance records.',
            'This cannot be undone.'
        ].forEach(function (text) { var li = document.createElement('li'); li.textContent = text; effects.appendChild(li); });
        updateRenameHint();
    }
    document.querySelectorAll('tr[data-org-row]').forEach(function (tr) {
        var data = JSON.parse(tr.getAttribute('data-org'));
        orgsById[data.id] = data;
    });
    function rowData(tr) { return tr ? JSON.parse(tr.getAttribute('data-org')) : null; }

    // Row menu: Edit
    window.orgOpenEdit = function (tr) {
        var data = rowData(tr);
        if (!data) return;
        editError.hidden = true;
        fillEdit(data, false);
        setOpen(deleteModal, false);
        setOpen(editModal, true);
    };

    // Row menu: Admins (list, remove, add)
    var adminsModal = document.getElementById('org-admins-modal');
    adminsModal.addEventListener('click', function (event) { if (event.target === adminsModal) setOpen(adminsModal, false); });
    var scopeHintText = (document.getElementById('org-admins-scope-hint') || {}).textContent;
    function openAdmins(data, keepError) {
        document.getElementById('org-admins-title').textContent = 'Admins of ' + data.name;
        document.querySelectorAll('.org-admins-org-id').forEach(function (input) { input.value = data.id; });
        if (!keepError) document.getElementById('org-admins-error').hidden = true;
        var list = document.getElementById('org-admins-list');
        list.innerHTML = '';
        data.admin_list.forEach(function (admin) {
            var li = document.createElement('li');
            var who = document.createElement('div');
            who.className = 'who';
            var strong = document.createElement('strong');
            strong.textContent = admin.name;
            var meta = document.createElement('span');
            meta.textContent = '@' + admin.username + (admin.other_orgs.length
                ? ' · also admin of ' + admin.other_orgs.join(', ')
                : (admin.was_student ? ' · student' : ' · admin account'));
            who.appendChild(strong); who.appendChild(meta);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'org-admin-remove';
            btn.textContent = 'Remove';
            btn.addEventListener('click', function () {
                var msg = 'Remove ' + admin.name + ' as admin of ' + data.name + '?\n\nThey lose admin access to this organization.'
                    + (admin.other_orgs.length
                        ? ' They stay an admin of ' + admin.other_orgs.join(', ') + '.'
                        : '');
                if (!window.confirm(msg)) return;
                document.getElementById('org-admin-remove-id').value = admin.user_id;
                document.getElementById('org-admin-remove-form').submit();
            });
            li.appendChild(who); li.appendChild(btn);
            list.appendChild(li);
        });
        list.hidden = data.admin_list.length === 0;
        document.getElementById('org-admins-empty').hidden = data.admin_list.length !== 0;
        var scopeHint = document.getElementById('org-admins-scope-hint');
        if (scopeHint) {
            scopeHint.textContent = data.scope_type === 'members'
                ? 'A student you add as admin is also added to the member list. They stay a student and switch to this organization from their profile menu.'
                : scopeHintText;
        }
        var picker = adminsModal.querySelector('.org-user-picker');
        if (picker && picker.reset) {
            var orgScopeValue = data.scope_type === 'college' ? data.college : (data.scope_type === 'program' ? data.program : '');
            picker.reset(data.id, { type: data.scope_type, value: orgScopeValue, label: orgScopeValue ? scopeLabel(data.scope_type, orgScopeValue) : '' });
        }
        setOpen(adminsModal, true);
    }
    window.orgOpenAdmins = function (tr) {
        var data = rowData(tr);
        if (data) openAdmins(data, false);
    };
    var reopenAdmins = <?php echo (int)$orgAdminsOpenId; ?>;
    // Deferred so the user pickers below are wired first (openAdmins resets its picker).
    if (reopenAdmins && orgsById[reopenAdmins]) {
        window.setTimeout(function () { openAdmins(orgsById[reopenAdmins], true); }, 0);
    }

    // Row menu: Members (members-only organizations)
    var membersModal = document.getElementById('org-members-modal');
    var membersSearch = document.getElementById('org-members-search');
    var membersOrg = null;
    membersModal.addEventListener('click', function (event) { if (event.target === membersModal) setOpen(membersModal, false); });
    function renderMembers() {
        var list = document.getElementById('org-members-list');
        var empty = document.getElementById('org-members-empty');
        var words = membersSearch.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        var found = membersOrg.member_list.filter(function (m) {
            var hay = [m.name, m.student_id, m.program].join(' ').toLowerCase();
            return words.every(function (w) { return hay.indexOf(w) !== -1; });
        });
        list.innerHTML = '';
        found.forEach(function (member) {
            var li = document.createElement('li');
            var who = document.createElement('div');
            who.className = 'who';
            var strong = document.createElement('strong');
            strong.textContent = member.name;
            var meta = document.createElement('span');
            meta.textContent = member.student_id + (member.program ? ' · ' + member.program : '');
            who.appendChild(strong); who.appendChild(meta);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'org-admin-remove';
            btn.textContent = 'Remove';
            btn.setAttribute('aria-label', 'Remove ' + member.name);
            btn.addEventListener('click', function () {
                if (!window.confirm('Remove ' + member.name + ' from ' + membersOrg.name + '?\n\nTheir past attendance is kept.')) return;
                document.getElementById('org-member-remove-id').value = member.user_id;
                document.getElementById('org-member-remove-form').submit();
            });
            li.appendChild(who); li.appendChild(btn);
            list.appendChild(li);
        });
        list.hidden = found.length === 0;
        empty.hidden = found.length !== 0;
        empty.textContent = membersOrg.member_list.length ? 'No members match your search.' : 'No members yet. Add them below.';
    }
    function openMembers(data, keepForm) {
        membersOrg = data;
        document.getElementById('org-members-title').textContent = 'Members of ' + data.name + ' (' + data.member_list.length + ')';
        document.querySelectorAll('.org-members-org-id').forEach(function (input) { input.value = data.id; });
        if (!keepForm) {
            document.getElementById('org-members-error').hidden = true;
            document.getElementById('org-members-ids').value = '';
        }
        membersSearch.value = '';
        membersSearch.hidden = data.member_list.length === 0;
        renderMembers();
        setOpen(membersModal, true);
    }
    membersSearch.addEventListener('input', renderMembers);
    window.orgOpenMembers = function (tr) {
        var data = rowData(tr);
        if (data) openMembers(data, false);
    };
    var reopenMembers = <?php echo (int)$orgMembersOpenId; ?>;
    if (reopenMembers && orgsById[reopenMembers]) openMembers(orgsById[reopenMembers], true);

    editName.addEventListener('input', updateRenameHint);
    document.getElementById('org-delete-toggle').addEventListener('click', function () { showDelete(true); });
    document.getElementById('org-delete-cancel').addEventListener('click', function () { showDelete(false); });
    deleteModal.addEventListener('click', function (event) { if (event.target === deleteModal) showDelete(false); });

    // Reopen the edit modal after a failed save or delete, keeping what was typed.
    var reopenId = document.getElementById('edit-org-id').value;
    if (editModal.classList.contains('open') && orgsById[reopenId]) {
        fillEdit(orgsById[reopenId], editName.value !== '');
    }
    // After a wrong password, reopen the delete confirmation with its error.
    var reopenDeleteId = document.getElementById('delete-org-id').value;
    if (deleteModal.classList.contains('open') && orgsById[reopenDeleteId]) {
        fillEdit(orgsById[reopenDeleteId], false);
        deletePassword.focus();
    }

    // ----- Search-as-you-type user pickers -----
    var assignableUsers = JSON.parse(document.getElementById('org-assignable-users').textContent || '[]');
    function esc(text) {
        return String(text).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }
    // Marks every match of the search words on the plain text, then escapes,
    // so one word's <mark> tags can never be matched by another word.
    function highlight(text, words) {
        text = String(text);
        var lower = text.toLowerCase();
        var hit = new Array(text.length).fill(false);
        words.forEach(function (w) {
            w = w.replace(/^@/, '');
            if (!w) return;
            for (var i = lower.indexOf(w); i !== -1; i = lower.indexOf(w, i + 1)) {
                for (var k = i; k < i + w.length; k++) hit[k] = true;
            }
        });
        var out = '', open = false;
        for (var j = 0; j < text.length; j++) {
            if (hit[j] && !open) { out += '<mark>'; open = true; }
            if (!hit[j] && open) { out += '</mark>'; open = false; }
            out += esc(text[j]);
        }
        return out + (open ? '</mark>' : '');
    }
    function wirePicker(picker) {
        var trigger = picker.querySelector('.org-user-trigger');
        var triggerLabel = picker.querySelector('.org-user-trigger-label');
        var hidden = picker.querySelector('.org-user-id');
        var panel = picker.querySelector('.org-user-panel');
        var search = panel.querySelector('.org-user-search');
        var list = panel.querySelector('.org-user-options');
        var count = panel.querySelector('.org-user-count');
        var error = picker.querySelector('.org-user-error');
        var optional = picker.getAttribute('data-required') !== '1';
        var placeholder = picker.getAttribute('data-placeholder');
        var CLEAR = { id: '', clear: true };
        var excludeOrg = 0;   // organization whose current admins are left out of the list
        var fixedScope = null; // {type, value} of the organization being edited (Admins modal)
        var shown = [];
        // The student scope the list is limited to: a fixed one (Admins modal) or, for the
        // register form, whatever is currently selected in that form.
        function currentScope() {
            if (fixedScope) return fixedScope;
            return typeof picker.liveScope === 'function' ? picker.liveScope() : { type: 'all', value: '' };
        }
        function inScope(u, scope) {
            if (!scope || scope.type === 'all' || scope.type === 'members') return true;
            if (!scope.value) return false;
            return (scope.type === 'college' ? u.in_colleges : u.in_programs).indexOf(scope.value) !== -1;
        }
        function candidates() {
            var scope = currentScope();
            return assignableUsers.filter(function (u) { return u.org_ids.indexOf(excludeOrg) === -1 && inScope(u, scope); });
        }
        var active = -1;
        // The modal card is transformed, which would make position:fixed relative to
        // the card; living under <body> keeps the panel anchored to the window.
        document.body.appendChild(panel);

        function labelOf(u) { return u.name + ' (@' + u.username + ')'; }
        function setError(msg) { error.textContent = msg || ''; error.hidden = !msg; }
        function isOpen() { return !panel.hidden; }

        function render() {
            var words = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
            var pool = candidates();
            var found = pool.filter(function (u) {
                var hay = [u.name, u.username, u.student_id, u.college, u.program].join(' ').toLowerCase();
                return words.every(function (w) { return hay.indexOf(w.replace(/^@/, '')) !== -1; });
            });
            shown = (optional && !words.length ? [CLEAR] : []).concat(found);
            list.innerHTML = '';
            var scopeNow = currentScope();
            var emptyText = pool.length ? 'No users match "' + esc(search.value.trim()) + '"'
                : ((scopeNow.type === 'college' || scopeNow.type === 'program') && !scopeNow.value)
                    ? 'Choose the ' + (scopeNow.type === 'college' ? 'college' : 'program') + ' first'
                    : (scopeNow.type === 'all' || scopeNow.type === 'members' ? 'No users are available' : 'No users in this ' + scopeNow.type);
            if (!found.length && !(optional && !words.length)) {
                list.innerHTML = '<li class="org-user-none">' + emptyText + '</li>';
            }
            shown.forEach(function (u, i) {
                var li = document.createElement('li');
                li.setAttribute('role', 'option');
                if (u.clear) {
                    li.className = 'org-user-clear';
                    li.innerHTML = '<div class="who"><strong>No admin yet</strong></div>';
                } else {
                    // Line 2: @username · student ID. Line 3: college · program (only what is on file).
                    var idLine = highlight('@' + u.username, words)
                        + (u.student_id ? ' · <span class="org-user-sid">ID ' + highlight(u.student_id, words) + '</span>' : '');
                    var school = [u.college, u.program].filter(Boolean);
                    var schoolLine = school.length
                        ? school.map(function (part) { return highlight(part, words); }).join(' · ')
                        : (u.kind === 'Student' ? '<em>No college or program on file</em>' : '');
                    li.innerHTML = '<div class="who"><strong>' + highlight(u.name, words) + '</strong>'
                        + '<span>' + idLine + '</span>'
                        + (schoolLine ? '<span class="org-user-school">' + schoolLine + '</span>' : '')
                        + (u.org_names.length ? '<span class="org-user-orgs">Admin of ' + esc(u.org_names.join(', ')) + '</span>' : '')
                        + '</div>'
                        + '<span class="kind' + (u.kind === 'Student' ? ' is-student' : '') + '">' + u.kind + '</span>';
                    if (String(u.id) === hidden.value) li.classList.add('is-selected');
                }
                li.addEventListener('mousedown', function (event) { event.preventDefault(); choose(u); });
                li.addEventListener('mousemove', function () { if (active !== i) { active = i; paint(false); } });
                list.appendChild(li);
            });
            var sel = shown.findIndex(function (u) { return !u.clear && String(u.id) === hidden.value; });
            active = sel >= 0 && !words.length ? sel : (shown.length ? 0 : -1);
            paint(true);
            var inWhat = scopeNow.type === 'all' || scopeNow.type === 'members' ? '' : (' in ' + (scopeNow.label || scopeNow.value || 'this scope'));
            count.textContent = words.length
                ? found.length + ' of ' + pool.length + ' users' + inWhat
                : pool.length + ' user' + (pool.length === 1 ? '' : 's') + (inWhat || ' available');
        }
        function paint(scroll) {
            Array.prototype.forEach.call(list.children, function (li, i) { li.classList.toggle('is-active', i === active); });
            var cur = list.children[active];
            if (scroll && cur && cur.scrollIntoView) cur.scrollIntoView({ block: 'nearest' });
        }
        // Panel is fixed to the window: below the button, or above when there is more room there.
        function place() {
            var r = trigger.getBoundingClientRect();
            var below = window.innerHeight - r.bottom - 12;
            var above = r.top - 12;
            var up = below < 260 && above > below;
            var room = Math.max(160, Math.min(340, up ? above : below));
            panel.style.left = r.left + 'px';
            panel.style.width = r.width + 'px';
            panel.style.maxHeight = room + 'px';
            panel.style.top = up ? '' : (r.bottom + 4) + 'px';
            panel.style.bottom = up ? (window.innerHeight - r.top + 4) + 'px' : '';
        }
        function open() {
            if (isOpen()) return;
            search.value = '';
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            render();
            place();
            search.focus();
        }
        function close(focusTrigger) {
            if (!isOpen()) return;
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (focusTrigger) trigger.focus();
        }
        function choose(u, keepFocus) {
            hidden.value = u.clear ? '' : u.id;
            triggerLabel.textContent = u.clear ? placeholder : labelOf(u);
            picker.classList.toggle('has-choice', !u.clear);
            setError('');
            close(!keepFocus);
        }

        trigger.addEventListener('click', function () { if (isOpen()) close(false); else open(); });
        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open();
            }
        });
        search.addEventListener('input', function () { render(); place(); });
        search.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!shown.length) return;
                active = (active + (event.key === 'ArrowDown' ? 1 : -1) + shown.length) % shown.length;
                paint(true);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (active >= 0) choose(shown[active]);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                close(true);
            } else if (event.key === 'Tab') {
                close(false);
            }
        });
        document.addEventListener('mousedown', function (event) {
            if (isOpen() && !panel.contains(event.target) && !trigger.contains(event.target)) close(false);
        });
        window.addEventListener('resize', function () { if (isOpen()) place(); });
        document.addEventListener('scroll', function (event) {
            if (isOpen() && !panel.contains(event.target)) place();
        }, true);

        picker.closest('form').addEventListener('submit', function (event) {
            if (hidden.value !== '' || optional) return;
            event.preventDefault();
            setError('Choose a user from the list.');
            trigger.focus();
        });
        // Closing the surrounding modal also closes the panel.
        var modal = picker.closest('.confirm-overlay');
        if (modal && window.MutationObserver) {
            new MutationObserver(function () { if (!modal.classList.contains('open')) close(false); })
                .observe(modal, { attributes: true, attributeFilter: ['class'] });
        }
        // Drops the current choice when it is no longer inside the scope (register form).
        picker.revalidate = function () {
            if (hidden.value === '') return;
            var still = candidates().some(function (u) { return String(u.id) === hidden.value; });
            if (!still) {
                choose(CLEAR, true);
                setError('The chosen admin is not in this student scope, so the choice was cleared.');
            }
            if (isOpen()) { render(); place(); }
        };
        picker.reset = function (organizationId, scope) {
            excludeOrg = parseInt(organizationId, 10) || 0;
            fixedScope = scope || null;
            hidden.value = '';
            triggerLabel.textContent = placeholder;
            picker.classList.remove('has-choice');
            setError('');
            close(false);
        };
    }
    document.querySelectorAll('.org-user-picker').forEach(wirePicker);

    function scopeLabel(type, value) {
        if (type === 'college') return value + (catalog[value] ? ' (' + catalog[value].name + ')' : '');
        if (type === 'program') {
            for (var c in catalog) {
                var hit = (catalog[c].programs || []).filter(function (p) { return p.code === value; })[0];
                if (hit) return hit.code + ' (' + hit.name + ')';
            }
        }
        return value;
    }
    // Register form: the admin list follows the scope chosen above it.
    var regPicker = document.getElementById('org-admin-user') && document.getElementById('org-admin-user').closest('.org-user-picker');
    if (regPicker) {
        regPicker.liveScope = function () {
            var type = document.getElementById('reg-scope-type').value;
            var value = type === 'college' ? document.getElementById('reg-college').value
                : type === 'program' ? document.getElementById('reg-program').value : '';
            return { type: type, value: value, label: value ? scopeLabel(type, value) : '' };
        };
        ['reg-scope-type', 'reg-college', 'reg-program-college', 'reg-program'].forEach(function (fieldId) {
            var field = document.getElementById(fieldId);
            // Run after the scope fields' own change handlers have refreshed the program list.
            if (field) field.addEventListener('change', function () { window.setTimeout(regPicker.revalidate, 0); });
        });
    }

    var orgTable = document.getElementById('org-admins-table');
    var orgPagination = document.getElementById('org-admins-pagination');
    var orgPage = 1;
    var orgPerPage = window.UiPageSize ? UiPageSize.register('org-admins-pagination', orgPagination, 10, function (size) { orgPerPage = size; orgPage = 1; applyOrgPage(); }) : 10;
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
