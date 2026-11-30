<?php
$attendanceNavPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
?>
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
