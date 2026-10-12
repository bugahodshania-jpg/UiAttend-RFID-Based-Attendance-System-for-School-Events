<?php
require __DIR__ . '/_attendance_bootstrap.php';
require_once __DIR__ . '/../../server/attendance_admin_scope.php';
require_once __DIR__ . '/../../server/csu_programs.php';

$orgRegError = '';
$orgRegNotice = '';
$orgRegOld = [];
$orgRegCatalog = csuCollegeCatalog();
$orgRegRows = [];

if ($connect) {
    ensureAttendanceAdminScopes($connect);

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['register_org_admin'])) {
        $orgRegOld = [
            'first_name' => trim((string)($_POST['first_name'] ?? '')),
            'last_name' => trim((string)($_POST['last_name'] ?? '')),
            'username' => strtolower(trim((string)($_POST['username'] ?? ''))),
            'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
            'organization_name' => trim((string)($_POST['organization_name'] ?? '')),
            'scope_type' => (string)($_POST['scope_type'] ?? 'all'),
            'college' => (string)($_POST['college'] ?? ''),
            'program_college' => (string)($_POST['program_college'] ?? ''),
            'program' => (string)($_POST['program'] ?? ''),
        ];
        $scopeType = $orgRegOld['scope_type'];
        $scopeValue = '';
        if (!preg_match('/^[A-Za-z][A-Za-z .\'-]{1,79}$/', $orgRegOld['first_name']) || !preg_match('/^[A-Za-z][A-Za-z .\'-]{1,79}$/', $orgRegOld['last_name'])) {
            $orgRegError = 'Enter a first and last name.';
        } elseif (!preg_match('/^[a-z]+_[a-z]+$/', $orgRegOld['username'])) {
            $orgRegError = 'Username must look like firstname_lastname.';
        } elseif (!filter_var($orgRegOld['email'], FILTER_VALIDATE_EMAIL)) {
            $orgRegError = 'Enter a valid email address.';
        } elseif ($orgRegOld['organization_name'] === '' || strlen($orgRegOld['organization_name']) > 255) {
            $orgRegError = 'Enter the organization this admin belongs to.';
        } elseif (!in_array($scopeType, ['all', 'college', 'program'], true)) {
            $orgRegError = 'Choose a student scope.';
        } elseif ($scopeType === 'college' && !isset($orgRegCatalog[$orgRegOld['college']])) {
            $orgRegError = 'Choose a college.';
        } elseif ($scopeType === 'program' && (!isset($orgRegCatalog[$orgRegOld['program_college']]) || !csuProgramBelongsToCollege($orgRegOld['program'], $orgRegOld['program_college']))) {
            $orgRegError = 'Choose the college, then a program from that college.';
        }

        if ($orgRegError === '') {
            $scopeValue = $scopeType === 'college' ? $orgRegOld['college'] : ($scopeType === 'program' ? $orgRegOld['program'] : '');
            $taken = false;
            foreach (['username' => $orgRegOld['username'], 'email' => $orgRegOld['email']] as $column => $value) {
                $check = mysqli_prepare($connect, "SELECT id FROM users WHERE $column = ? LIMIT 1");
                if ($check) {
                    mysqli_stmt_bind_param($check, 's', $value);
                    mysqli_stmt_execute($check);
                    $res = mysqli_stmt_get_result($check);
                    $taken = $taken || ($res && mysqli_fetch_assoc($res));
                    mysqli_stmt_close($check);
                }
            }
            if ($taken) {
                $orgRegError = 'That username or email is already registered.';
            } else {
                ensureAccountSetupColumns($connect);
                $sql = "INSERT INTO `users` (`user_id`, `first_name`, `middle_name`, `last_name`, `extension_name`, `date_of_birth`, `age`, `sex`, `username`, `email`, `password_hash`, `role`, `approval_status`, `is_active`, `is_blocked`, `is_superadmin_active`, `must_change_password`, `setup_required`, `email_verified`) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, 'Approved', 1, ?, ?, 1, 1, 0)";
                $inserted = insertUserRowWithUniqueId($connect, $sql, 'ssssssissssii', [
                    $orgRegOld['first_name'],
                    '',
                    $orgRegOld['last_name'],
                    '',
                    '2000-01-01',
                    18,
                    $orgRegOld['username'],
                    $orgRegOld['email'],
                    placeholderPasswordHash(),
                    'Admin',
                    0,
                    0,
                ]);
                if (empty($inserted['ok'])) {
                    $orgRegError = 'Unable to save this admin. Please try again.';
                } else {
                    $newId = (int)$inserted['insert_id'];
                    saveAdminPrivileges($connect, $newId, getFullAdminPrivileges());
                    $scopeSql = "INSERT INTO attendance_admin_scopes (user_id, organization_name, scope_type, scope_value, created_by) VALUES (?, ?, ?, ?, ?)";
                    if ($scopeStmt = mysqli_prepare($connect, $scopeSql)) {
                        mysqli_stmt_bind_param($scopeStmt, 'isssi', $newId, $orgRegOld['organization_name'], $scopeType, $scopeValue, $userId);
                        mysqli_stmt_execute($scopeStmt);
                        mysqli_stmt_close($scopeStmt);
                    }
                    if (function_exists('logActivity')) {
                        logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Account', 'Registered organization admin @' . $orgRegOld['username'] . ' for ' . $orgRegOld['organization_name'], 'Success');
                    }
                    $invite = sendAccountSetupInvite($connect, $newId, false);
                    $orgRegNotice = !empty($invite['sent'])
                        ? 'Organization admin registered. A setup email was sent so they can sign in.'
                        : 'Organization admin registered. The setup email was not sent, so resend it from Users Management.';
                    $orgRegOld = [];
                }
            }
        }
    }

    $list = mysqli_query($connect, "SELECT u.first_name, u.last_name, u.username, a.organization_name, a.scope_type, a.scope_value FROM attendance_admin_scopes a JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC");
    if ($list) {
        while ($row = mysqli_fetch_assoc($list)) {
            $orgRegRows[] = $row;
        }
    }
}

$attendancePageTitle = 'Organization Registration | UiAttend';
$attendanceTopbar = 'Organization Registration';
$attendanceBadge = 'REGISTRATION';
$attendanceHeadingHtml = 'Registered <span class="gradient-text">Organization</span>';
$attendanceSubtitle = 'Choose the organization and the students this admin will handle.';
$attendanceCustomMain = __DIR__ . '/../shared/organization_registration_main.php';
$attendanceExtraCss = [
    '../../css/shared/event_configuration.css?v=1.6',
    '../../css/shared/attendance_records.css?v=1.8',
];

include __DIR__ . '/_attendance_layout.php';
