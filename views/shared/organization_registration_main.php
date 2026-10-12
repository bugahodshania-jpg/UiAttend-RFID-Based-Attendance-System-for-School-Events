<?php
$orgScopeType = $orgRegOld['scope_type'] ?? 'all';
$orgModalOpen = $orgRegError !== '';
?>
<?php if ($orgRegNotice !== ''): ?>
<div class="toast-success" id="org-reg-toast" role="status">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </span>
    <div class="toast-content">
        <strong>Admin registered</strong>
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
                <h3>Registered organization admins</h3>
                <p>Each admin can use attendance for the organization and student scope saved here.</p>
            </div>
            <button type="button" class="btn-add-schedule" id="open-org-reg-modal">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Register an organization admin
            </button>
        </div>
        <hr class="org-table-rule">
        <div class="table-wrap">
            <table class="dash-table" id="org-admins-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Organization</th>
                        <th>Scope</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$orgRegRows): ?>
                        <tr data-empty="1"><td colspan="4" class="empty-state">No organization admin has been registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orgRegRows as $row): ?>
                            <tr data-org-row="1">
                                <td><?php echo htmlspecialchars(trim($row['first_name'] . ' ' . $row['last_name'])); ?></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php echo htmlspecialchars($row['organization_name']); ?></td>
                                <td><?php
                                    if ($row['scope_type'] === 'all') {
                                        $scopeLabel = 'All Students';
                                    } elseif ($row['scope_type'] === 'college') {
                                        $collegeName = $orgRegCatalog[$row['scope_value']]['name'] ?? $row['scope_value'];
                                        $scopeLabel = 'College · ' . $collegeName;
                                    } else {
                                        $programInfo = csuProgramByCode($row['scope_value']);
                                        if ($programInfo && !empty($programInfo['group'])) {
                                            $programLabel = $programInfo['group'] . ' — ' . $programInfo['name'];
                                        } else {
                                            $programLabel = $programInfo ? ($programInfo['code'] . ' — ' . $programInfo['name']) : $row['scope_value'];
                                        }
                                        $scopeLabel = 'Program · ' . $programLabel;
                                    }
                                    echo htmlspecialchars($scopeLabel);
                                ?></td>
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
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="org-reg-title">
        <div class="schedule-modal-head">
            <h3 id="org-reg-title">Register an organization admin</h3>
            <p>This person becomes the admin for the organization and the students in the selected scope.</p>
        </div>
        <form method="post" id="org-reg-form">
            <div class="schedule-form-error" id="org-reg-error"<?php echo $orgRegError === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($orgRegError); ?></div>
            <div class="schedule-grid">
                <div class="schedule-field">
                    <label for="org-first-name">First name</label>
                    <input type="text" id="org-first-name" name="first_name" maxlength="80" required value="<?php echo htmlspecialchars($orgRegOld['first_name'] ?? ''); ?>">
                </div>
                <div class="schedule-field">
                    <label for="org-last-name">Last name</label>
                    <input type="text" id="org-last-name" name="last_name" maxlength="80" required value="<?php echo htmlspecialchars($orgRegOld['last_name'] ?? ''); ?>">
                </div>
                <div class="schedule-field">
                    <label for="org-username">Username</label>
                    <input type="text" id="org-username" name="username" maxlength="30" required placeholder="firstname_lastname" value="<?php echo htmlspecialchars($orgRegOld['username'] ?? ''); ?>">
                </div>
                <div class="schedule-field">
                    <label for="org-email">Email</label>
                    <input type="email" id="org-email" name="email" maxlength="100" required value="<?php echo htmlspecialchars($orgRegOld['email'] ?? ''); ?>">
                </div>
                <div class="schedule-field span-2">
                    <label for="org-organization">Organization</label>
                    <input type="text" id="org-organization" name="organization_name" maxlength="255" required placeholder="Name of organization full name (Acronym if none, please ignore)" value="<?php echo htmlspecialchars($orgRegOld['organization_name'] ?? ''); ?>">
                </div>
                <div class="schedule-field span-2">
                    <label for="org-scope-type">Student scope</label>
                    <select id="org-scope-type" name="scope_type" required>
                        <option value="all"<?php echo $orgScopeType === 'all' ? ' selected' : ''; ?>>All Students</option>
                        <option value="college"<?php echo $orgScopeType === 'college' ? ' selected' : ''; ?>>By college</option>
                        <option value="program"<?php echo $orgScopeType === 'program' ? ' selected' : ''; ?>>By program</option>
                    </select>
                </div>
                <div class="schedule-field span-2<?php echo $orgScopeType === 'college' ? '' : ' is-hidden'; ?>" id="org-reg-college">
                    <label for="org-college">College</label>
                    <select id="org-college" name="college">
                        <option value="">Select college</option>
                        <?php foreach ($orgRegCatalog as $collegeCode => $college): ?>
                            <option value="<?php echo htmlspecialchars($collegeCode); ?>"<?php echo ($orgRegOld['college'] ?? '') === $collegeCode ? ' selected' : ''; ?>><?php echo htmlspecialchars($collegeCode === 'GRAD' ? $college['name'] : $collegeCode . ' — ' . $college['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="schedule-field span-2<?php echo $orgScopeType === 'program' ? '' : ' is-hidden'; ?>" id="org-reg-program-college">
                    <label for="org-program-college">Which college belongs</label>
                    <select id="org-program-college" name="program_college">
                        <option value="">Select college</option>
                        <?php foreach ($orgRegCatalog as $collegeCode => $college): ?>
                            <option value="<?php echo htmlspecialchars($collegeCode); ?>"<?php echo ($orgRegOld['program_college'] ?? '') === $collegeCode ? ' selected' : ''; ?>><?php echo htmlspecialchars($collegeCode === 'GRAD' ? $college['name'] : $collegeCode . ' — ' . $college['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="schedule-field span-2<?php echo $orgScopeType === 'program' ? '' : ' is-hidden'; ?>" id="org-reg-program">
                    <label for="org-program">Program</label>
                    <select id="org-program" name="program">
                        <option value="">Select a college first</option>
                    </select>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-org-reg-modal">Cancel</button>
                <button type="submit" class="confirm-btn confirm-ok" name="register_org_admin" value="1">Register admin</button>
            </div>
        </form>
    </div>
</div>
<style>
.schedule-field.is-hidden { display: none; }
.org-admins-card .dash-card-head { margin-bottom: 16px; }
.org-table-rule {
  border: 0;
  border-top: 1px solid var(--border-light);
  height: 0;
  margin: 0 0 4px;
}
</style>
<script type="application/json" id="org-program-catalog"><?php echo json_encode($orgRegCatalog, JSON_UNESCAPED_UNICODE); ?></script>
<script>
(function () {
    var modal = document.getElementById('org-reg-modal');
    var openBtn = document.getElementById('open-org-reg-modal');
    var cancelBtn = document.getElementById('cancel-org-reg-modal');
    var scope = document.getElementById('org-scope-type');
    var college = document.getElementById('org-reg-college');
    var programCollegeBox = document.getElementById('org-reg-program-college');
    var programCollege = document.getElementById('org-program-college');
    var program = document.getElementById('org-reg-program');
    var programSelect = document.getElementById('org-program');
    var catalog = JSON.parse(document.getElementById('org-program-catalog').textContent || '{}');
    var selectedProgram = <?php echo json_encode($orgRegOld['program'] ?? ''); ?>;
    var toast = document.getElementById('org-reg-toast');
    var toastClose = document.getElementById('org-reg-toast-close');

    function setOpen(open) {
        modal.classList.toggle('open', open);
        modal.setAttribute('aria-hidden', open ? 'false' : 'true');
    }
    function programLabel(item) {
        return item.group ? item.name : (item.code + ' — ' + item.name);
    }
    function syncPrograms() {
        var collegeCode = programCollege.value;
        var current = programSelect.value || selectedProgram;
        var collegeInfo = catalog[collegeCode];
        var groups = {};
        var order = [];
        programSelect.innerHTML = '';
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = collegeCode ? 'Select program' : 'Select a college first';
        programSelect.appendChild(placeholder);
        if (!collegeInfo) {
            selectedProgram = '';
            return;
        }
        collegeInfo.programs.forEach(function (item) {
            var groupName = item.group || '';
            if (!groups[groupName]) {
                groups[groupName] = [];
                order.push(groupName);
            }
            groups[groupName].push(item);
        });
        order.forEach(function (groupName) {
            var parent = programSelect;
            if (groupName) {
                parent = document.createElement('optgroup');
                parent.label = groupName;
                programSelect.appendChild(parent);
            }
            groups[groupName].forEach(function (item) {
                var opt = document.createElement('option');
                opt.value = item.code;
                opt.textContent = programLabel(item);
                if (item.code === current) opt.selected = true;
                parent.appendChild(opt);
            });
        });
        if (programSelect.value !== current) programSelect.value = '';
        selectedProgram = programSelect.value;
    }
    function syncScope() {
        var type = scope.value;
        college.classList.toggle('is-hidden', type !== 'college');
        programCollegeBox.classList.toggle('is-hidden', type !== 'program');
        program.classList.toggle('is-hidden', type !== 'program');
        if (type === 'program') syncPrograms();
    }
    openBtn.addEventListener('click', function () { setOpen(true); });
    cancelBtn.addEventListener('click', function () { setOpen(false); });
    modal.addEventListener('click', function (event) {
        if (event.target === modal) setOpen(false);
    });
    scope.addEventListener('change', syncScope);
    programCollege.addEventListener('change', syncPrograms);
    if (toastClose) {
        toastClose.addEventListener('click', function () { toast.remove(); });
    }
    syncScope();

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
