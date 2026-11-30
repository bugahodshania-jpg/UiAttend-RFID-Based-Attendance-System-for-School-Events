<?php
$attendanceNavPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
// Organization Admins: show which organization the pages are limited to. Switching
// organization (or back to the student dashboard) is done from the profile menu and needs
// the account's password (views/shared/role_switcher.php -> server/switch_role.php).
$navOrgScope = null;
if (($_SESSION['auth_role'] ?? '') === 'Admin') {
    // Prefer a fresh lookup; fall back to the scope db.php resolved at the start of this
    // request when the page has already closed its database connection.
    $navDbOpen = function_exists('isOpenMysqli') ? isOpenMysqli($connect ?? null) : (($connect ?? null) instanceof mysqli);
    $navOrgScope = ($navDbOpen && function_exists('attendanceAdminScopeForSession'))
        ? attendanceAdminScopeForSession($connect)
        : ($GLOBALS['uiattendAdminScopeAtLoad'] ?? null);
}
?>
<?php if ($navOrgScope): ?>
            <div class="org-switcher<?php echo !empty($navOrgScope['denied']) ? ' is-denied' : ''; ?>" id="org-switcher">
                <span class="org-switcher-label"><?php echo !empty($_SESSION['org_admin_mode']) ? 'Organization · admin mode' : 'Organization'; ?></span>
                <?php if (!empty($navOrgScope['denied'])): ?>
                    <p class="org-switcher-denied">You are not assigned to an organization yet. Ask the Super Admin to add you as an organization admin.</p>
                <?php else: ?>
                    <div class="org-switcher-current" title="<?php echo htmlspecialchars($navOrgScope['organization_name']); ?>"><?php echo htmlspecialchars($navOrgScope['organization_name']); ?></div>
                    <?php if (count($navOrgScope['organizations']) > 1 || !empty($_SESSION['org_admin_mode'])): ?>
                        <span class="org-switcher-hint">Switch from your profile menu (bottom left).</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <style>
            .org-switcher { margin: 0 0 10px; padding: 10px 12px; border-radius: 6px; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.14); }
            .org-switcher-label { display: block; margin-bottom: 6px; font-size: 0.62rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; color: rgba(255,255,255,0.6); }
            .org-switcher-current { font-size: 0.82rem; font-weight: 600; color: #fff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .org-switcher-hint { display: block; margin-top: 5px; font-size: 0.66rem; color: rgba(255,255,255,0.6); }
            .org-switcher.is-denied { background: rgba(254,202,202,0.14); border-color: rgba(254,202,202,0.45); }
            .org-switcher-denied { margin: 0; font-size: 0.72rem; line-height: 1.4; color: #fee2e2; }
            </style>
            <script>
            (function () {
                // Every Admin page has its own sidebar markup; put the organization box at the top of it.
                var box = document.getElementById('org-switcher');
                var nav = box && box.closest('.sidebar-nav');
                if (nav && nav.firstElementChild !== box) nav.insertBefore(box, nav.firstElementChild);
            })();
            </script>
<?php endif; ?>
<?php include __DIR__ . '/role_switcher.php'; ?>
<?php
// Slim sidebar scrollbar for every page that uses this nav (Admin: dark teal sidebar,
// Super Admin: white sidebar), instead of the browser's default one with arrow buttons.
$navThumb = ($_SESSION['auth_role'] ?? '') === 'SuperAdmin' ? ['rgba(100,116,139,0.35)', 'rgba(100,116,139,0.6)'] : ['rgba(255,255,255,0.28)', 'rgba(255,255,255,0.5)'];
?>
            <style>
            /* Firefox only: in Chrome/Edge these standard properties would switch off the
               ::-webkit-scrollbar styling below (rounded thumb, no arrow buttons). */
            @supports not selector(::-webkit-scrollbar) {
              .sidebar-nav { scrollbar-width: thin; scrollbar-color: <?php echo $navThumb[0]; ?> transparent; }
            }
            .sidebar-nav::-webkit-scrollbar { width: 6px; }
            .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
            .sidebar-nav::-webkit-scrollbar-thumb { background: <?php echo $navThumb[0]; ?>; border-radius: 999px; }
            .sidebar-nav::-webkit-scrollbar-thumb:hover { background: <?php echo $navThumb[1]; ?>; }
            .sidebar-nav::-webkit-scrollbar-button { display: none; height: 0; }
            </style>
            <span class="sidebar-label sidebar-label-group">Attendance</span>
            <a href="Event_configuration.php" class="side-item<?php echo $attendanceNavPage === 'Event_configuration.php' ? ' active' : ''; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                Event Configuration
            </a>
            <a href="Attendance_records.php" class="side-item<?php echo $attendanceNavPage === 'Attendance_records.php' ? ' active' : ''; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                Attendance Records
            </a>
            <?php if (($_SESSION['auth_role'] ?? '') === 'SuperAdmin'): ?>
            <a href="Organization_registration.php" class="side-item<?php echo $attendanceNavPage === 'Organization_registration.php' ? ' active' : ''; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="7" width="20" height="14" rx="2"></rect>
                    <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                </svg>
                Organization
            </a>
            <?php endif; ?>


            <script src="../../javascript/shared/search_autofill_guard.js?v=1.2" defer></script>
