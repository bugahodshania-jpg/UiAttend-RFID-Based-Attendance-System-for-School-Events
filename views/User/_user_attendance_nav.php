<?php
$userAttPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
?>
<?php include __DIR__ . '/../shared/role_switcher.php'; ?>
            <span class="sidebar-label sidebar-label-group">Attendance</span>
            <a href="My_attendance.php" class="side-item<?php echo $userAttPage === 'My_attendance.php' ? ' active' : ''; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M22 11h-6"></path>
                    <path d="M19 8v6"></path>
                </svg>
                My Attendance
            </a>
            <a href="My_concerns.php" class="side-item<?php echo $userAttPage === 'My_concerns.php' ? ' active' : ''; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                My Concerns
            </a>


