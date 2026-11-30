<?php
require __DIR__ . '/_attendance_bootstrap.php';
require_once __DIR__ . '/../../server/attendance_admin_scope.php';
require_once __DIR__ . '/../../server/superadmin_deletion.php';

$orgRegError = '';
$orgDeleteError = '';
$orgRegNotice = '';
$orgRegOld = [];
$orgRegRows = [];
$orgRegAdmins = [];

if ($connect) {
    ensureAttendanceAdminScopes($connect);

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (string)($_POST['org_action'] ?? '') === 'delete') {
        $delLeaderId = (int)($_POST['leader_id'] ?? 0);
        $delReason = trim((string)($_POST['reason'] ?? ''));
        $orgDeleteError = superAdminDeletionReasonError($delReason) ?? '';
        if ($orgDeleteError === '' && $delLeaderId > 0) {
            $lookup = mysqli_prepare($connect, 'SELECT organization_name FROM attendance_admin_scopes WHERE user_id = ? LIMIT 1');
            $delName = '';
            if ($lookup) {
                mysqli_stmt_bind_param($lookup, 'i', $delLeaderId);
                mysqli_stmt_execute($lookup);
                $found = mysqli_stmt_get_result($lookup);
                $foundRow = $found ? mysqli_fetch_assoc($found) : null;
                $delName = (string)($foundRow['organization_name'] ?? '');
                mysqli_stmt_close($lookup);
            }
            if ($delName !== '' && ensureSuperAdminDeletionTable($connect) && mysqli_begin_transaction($connect)) {
                $stmt = mysqli_prepare($connect, 'DELETE FROM attendance_admin_scopes WHERE user_id = ?');
                $deleted = false;
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $delLeaderId);
                    $deleted = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
                    mysqli_stmt_close($stmt);
                }
                $saved = $deleted && recordSuperAdminDeletion($connect, $userId, (string)$authUsername, 'organization_mapping', $delLeaderId, $delName, $delReason);
                if ($saved && mysqli_commit($connect)) {
                    logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Account', superAdminDeletionLogDescription('Deleted organization "' . $delName . '" led by user #' . $delLeaderId, $delReason), 'Success');
                    $orgRegNotice = 'Organization deleted.';
                } else {
                    mysqli_rollback($connect);
                    $orgDeleteError = 'The organization could not be deleted. Please try again.';
                }
            } else {
                $orgDeleteError = 'The organization could not be found or deletion auditing is unavailable.';
            }
        } elseif ($orgDeleteError === '') {
            $orgDeleteError = 'Choose an organization to delete.';
        }
    } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['save_organization'])) {
        $orgRegOld = [
            'organization_name' => trim((string)($_POST['organization_name'] ?? '')),
            'leader_id' => (int)($_POST['leader_id'] ?? 0),
            'original_leader_id' => (int)($_POST['original_leader_id'] ?? 0),
        ];
        $leaderOk = false;
        if ($orgRegOld['leader_id'] > 0) {
            if ($stmt = mysqli_prepare($connect, "SELECT id FROM users WHERE id = ? AND role = 'Admin' LIMIT 1")) {
                mysqli_stmt_bind_param($stmt, 'i', $orgRegOld['leader_id']);
                mysqli_stmt_execute($stmt);
                $leaderRes = mysqli_stmt_get_result($stmt);
                $leaderOk = (bool)($leaderRes && mysqli_fetch_assoc($leaderRes));
                mysqli_stmt_close($stmt);
            }
        }

        if ($orgRegOld['organization_name'] === '' || strlen($orgRegOld['organization_name']) > 255) {
            $orgRegError = 'Enter the organization name.';
        } elseif (!$leaderOk) {
            $orgRegError = 'Choose the admin who leads this organization.';
        }

        if ($orgRegError === '') {
            if ($stmt = mysqli_prepare($connect, "SELECT user_id FROM attendance_admin_scopes WHERE LOWER(organization_name) = LOWER(?) AND user_id <> ? LIMIT 1")) {
                mysqli_stmt_bind_param($stmt, 'si', $orgRegOld['organization_name'], $orgRegOld['leader_id']);
                mysqli_stmt_execute($stmt);
                $dupRes = mysqli_stmt_get_result($stmt);
                $taken = (bool)($dupRes && mysqli_fetch_assoc($dupRes));
                mysqli_stmt_close($stmt);
                if ($taken) {
                    $orgRegError = 'That organization name is already in use.';
                }
            }
        }

        if ($orgRegError === '') {
            $originalLeaderId = (int)($orgRegOld['original_leader_id'] ?? 0);
            if ($originalLeaderId > 0 && $originalLeaderId !== $orgRegOld['leader_id']) {
                if ($stmt = mysqli_prepare($connect, "DELETE FROM attendance_admin_scopes WHERE user_id = ?")) {
                    mysqli_stmt_bind_param($stmt, 'i', $originalLeaderId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
            $sql = "INSERT INTO attendance_admin_scopes (user_id, organization_name, scope_type, scope_value, created_by)
                    VALUES (?, ?, 'all', '', ?)
                    ON DUPLICATE KEY UPDATE organization_name = VALUES(organization_name), scope_type = 'all', scope_value = '', created_by = VALUES(created_by)";
            $saved = false;
            if ($stmt = mysqli_prepare($connect, $sql)) {
                mysqli_stmt_bind_param($stmt, 'isi', $orgRegOld['leader_id'], $orgRegOld['organization_name'], $userId);
                $saved = mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            if (!$saved) {
                $orgRegError = 'Unable to save this organization. Please try again.';
            } else {
                if (function_exists('logActivity')) {
                    logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Account', 'Saved organization "' . $orgRegOld['organization_name'] . '" led by user #' . $orgRegOld['leader_id'], 'Success');
                }
                $orgRegNotice = $originalLeaderId > 0 ? 'Organization updated.' : 'The leader now sees attendance for all students.';
                $orgRegOld = [];
            }
        }
    }

    $adminList = mysqli_query($connect, "SELECT u.id, u.user_id, u.first_name, u.last_name, u.username, u.role, u.is_active, u.is_blocked, u.approval_status,
            CASE WHEN usq.user_id IS NULL THEN 0 ELSE 1 END AS has_security_questions,
            CASE WHEN ll.user_id IS NULL THEN 0 ELSE 1 END AS has_logged_in,
            a.organization_name AS led_organization
        FROM users u
        LEFT JOIN user_security_questions usq ON usq.user_id = u.id
        LEFT JOIN (SELECT DISTINCT user_id FROM login_logs WHERE login_status = 'Success') ll ON ll.user_id = u.id
        LEFT JOIN attendance_admin_scopes a ON a.user_id = u.id
        WHERE u.role = 'Admin'
        ORDER BY u.first_name, u.last_name");
    if ($adminList) {
        while ($row = mysqli_fetch_assoc($adminList)) {
            $status = function_exists('userManagementStatus') ? userManagementStatus($row) : ['label' => 'Active'];
            $led = trim((string)($row['led_organization'] ?? ''));
            $approval = (string)($row['approval_status'] ?? '');
            $note = '';
            if ($approval !== 'Approved') {
                $note = $approval === 'Pending' ? 'Pending approval' : 'Rejected';
            } elseif (($status['label'] ?? 'Active') !== 'Active') {
                $note = (string)$status['label'];
            } elseif ($led !== '') {
                $note = 'Leads ' . $led;
            }
            $row['state_note'] = $note;
            $orgRegAdmins[] = $row;
        }
    }

    $list = mysqli_query($connect, "SELECT a.user_id AS leader_id, u.first_name, u.last_name, u.username,
            u.user_id AS leader_public_id, u.email, a.organization_name, a.created_at
        FROM attendance_admin_scopes a
        JOIN users u ON u.id = a.user_id
        ORDER BY a.created_at DESC");
    if ($list) {
        while ($row = mysqli_fetch_assoc($list)) {
            $orgRegRows[] = $row;
        }
    }
}

$attendancePageTitle = 'Organization | UiAttend';
$attendanceTopbar = 'Organization';
$attendanceBadge = 'ATTENDANCE';
$attendanceHeadingHtml = 'Organization <span class="gradient-text">Registration</span>';
$attendanceSubtitle = 'Create an organization and choose the admin who leads it. Every organization covers all students.';
$attendanceCustomMain = __DIR__ . '/../shared/organization_registration_main.php';
$attendanceExtraCss = [
    '../../css/shared/event_configuration.css?v=1.7',
    '../../css/shared/attendance_records.css?v=1.8',
    '../../css/shared/row-menu.css?v=1.0',
    '../../css/shared/superadmin_deletion_reason.css?v=1',
];
$attendanceExtraJs = [
    '../../javascript/shared_row_menu.js?v=1.0',
    '../../javascript/shared_password_confirm.js?v=1.2',
    '../../javascript/shared/deletion_reason.js?v=1.0',
    '../../javascript/shared/superadmin_deletion_reason.js?v=1',
];

include __DIR__ . '/_attendance_layout.php';
