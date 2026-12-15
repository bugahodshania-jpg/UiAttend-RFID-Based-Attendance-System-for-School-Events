<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ../login.php');
    exit();
}
if (($_SESSION['auth_role'] ?? '') !== 'SuperAdmin') {
    header('Location: ../Admin/AdminDashboard.php');
    exit();
}
$userId = (int)$_SESSION['auth_user_id'];
$authRole = $_SESSION['auth_role'];
$newAccountCredentials = $_SESSION['new_account_credentials'] ?? null;
unset($_SESSION['new_account_credentials']);
if (!is_array($newAccountCredentials)
    || empty($newAccountCredentials['username'])
    || empty($newAccountCredentials['password'])
    || !in_array($newAccountCredentials['role'] ?? '', ['Admin', 'SuperAdmin'], true)) {
    $newAccountCredentials = null;
} else {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole ?? 'SuperAdmin'] ?? 'Super Admin';

$firstName = '';
$lastName  = '';
$fullName  = '';
$username  = '';
$email     = '';
$pendingApprovals = 0;
$pendingDelete = 0;
$pendingConcerns = 0;
$canAddSuperAdmin = false;
$notifications = [];
$unreadNotifications = 0;
$privilegeDefinitions = [];
$privilegeDescriptions = [
    'can_approve_registration' => 'When enabled, this admin can approve or reject pending account registrations.',
    'can_block_user' => 'When enabled, this admin can block or unblock user accounts.',
    'can_edit_user' => 'When enabled, this admin can update user account information.',
    'can_request_deletion' => 'When enabled, this admin can request deletion of users, registration records, login logs, and activity logs.',
];
$superAdminPrivilegeTitles = [
    'Create account',
    'Delete account',
    'Edit user information',
    'Reset password',
    'Block / Unblock user',
    'Approve / Reject registration',
    'Set admin privileges',
    'Approve delete requests',
    'View login and activity logs',
];

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/user_edit_validation.php';
require_once __DIR__ . '/../../server/superadmin_deletion.php';
$privilegeDefinitions = getAdminPrivilegeDefinitions();

/* Handle block/unblock/delete POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $targetUserId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    if ($action === 'edit' && isset($_POST['edit_id'])) {
        $targetUserId = (int)$_POST['edit_id'];
    }

    if ($action === 'resend_setup' && $targetUserId > 0 && $connect) {
        $targetRole = '';
        if ($stmt = mysqli_prepare($connect, "SELECT role FROM users WHERE id = ? LIMIT 1")) {
            mysqli_stmt_bind_param($stmt, 'i', $targetUserId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && ($row = mysqli_fetch_assoc($res))) $targetRole = (string)$row['role'];
            mysqli_stmt_close($stmt);
        }
        if (in_array($targetRole, ['Admin', 'SuperAdmin'], true) && !userNeedsSetupLinkToLogin($connect, $targetUserId)) {
            header('Location: Users_management.php?setup=failed');
            exit();
        }
        $invite = sendAccountSetupInvite($connect, $targetUserId, false);
        header('Location: Users_management.php?setup=' . (!empty($invite['sent']) ? 'sent' : (($invite['reason'] ?? '') === 'not_needed' ? 'not_needed' : 'failed')));
        exit();
    }

    if ($action === 'save_privileges' && $targetUserId > 0 && $connect) {
        $targetRole = '';
        $targetName = '';
        $targetUsername = '';
        $targetRow = [];
        if ($st = mysqli_prepare($connect, "SELECT u.role, u.username, u.first_name, u.last_name, u.is_blocked, u.is_superadmin_active,
                CASE WHEN usq.user_id IS NULL THEN 0 ELSE 1 END AS has_security_questions,
                CASE WHEN ll.user_id IS NULL THEN 0 ELSE 1 END AS has_logged_in
            FROM users u
            LEFT JOIN user_security_questions usq ON usq.user_id = u.id
            LEFT JOIN (SELECT DISTINCT user_id FROM login_logs WHERE login_status = 'Success') ll ON ll.user_id = u.id
            WHERE u.id = ? LIMIT 1")) {
            mysqli_stmt_bind_param($st, 'i', $targetUserId);
            mysqli_stmt_execute($st);
            $rr = mysqli_stmt_get_result($st);
            if ($rr && $tr = mysqli_fetch_assoc($rr)) {
                $targetRow = $tr;
                $targetRole = $tr['role'] ?? '';
                $targetUsername = $tr['username'] ?? '';
                $targetName = trim(($tr['first_name'] ?? '') . ' ' . ($tr['last_name'] ?? ''));
            }
            mysqli_stmt_close($st);
        }

        $requestedRole = trim((string)($_POST['privilege_role'] ?? 'Admin'));
        if ($requestedRole !== 'Admin' && $requestedRole !== 'SuperAdmin') {
            $requestedRole = 'Admin';
        }

        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        $targetLabel = $targetName !== '' ? $targetName : '@' . $targetUsername;

        if ($targetUserId === $userId || ($targetRole !== 'Admin' && $targetRole !== 'SuperAdmin')) {
            header('Location: Users_management.php?privileges=invalid');
            exit();
        }
        $canSavePrivileges = false;
        if ($targetRole === 'Admin' && (userManagementStatus($targetRow)['label'] ?? '') === 'Active') {
            $canSavePrivileges = true;
        } elseif ($targetRole === 'SuperAdmin' && superAdminReadyForPrivilegeTransfer($targetRow)) {
            $canSavePrivileges = true;
        }
        if (!$canSavePrivileges) {
            header('Location: Users_management.php?privileges=invalid');
            exit();
        }

        if ($targetRole === 'Admin' && $requestedRole === 'SuperAdmin' && !canAddSuperAdminAccount($connect)) {
            header('Location: Users_management.php?privileges=sa_slot');
            exit();
        }

        if ($requestedRole === 'SuperAdmin') {
            if ($targetRole !== 'Admin') {
                header('Location: Users_management.php?privileges=invalid');
                exit();
            }
            $okPromote = promoteAdminToSuperAdmin($connect, $targetUserId);
            logActivity($connect, $userId, $actorName, $actorRole, 'Account', ($okPromote ? 'Promoted ' . $targetLabel . ' to Super Admin' : 'Failed to promote ' . $targetLabel . ' to Super Admin'), $okPromote ? 'Success' : 'Failed');
            header('Location: Users_management.php?privileges=' . ($okPromote ? 'success&role=superadmin' : 'error'));
            exit();
        }

        $postedPrivileges = [];
        foreach ($privilegeDefinitions as $privKey => $_label) {
            $postedPrivileges[$privKey] = !empty($_POST['privileges'][$privKey]) ? 1 : 0;
        }

        $wasSuperAdmin = ($targetRole === 'SuperAdmin');
        $okRole = true;
        if ($wasSuperAdmin) {
            $okRole = demoteSuperAdminToAdmin($connect, $targetUserId);
        }

        if ($okRole && ($targetRole === 'Admin' || $wasSuperAdmin)) {
            $okPrivileges = saveAdminPrivileges($connect, $targetUserId, $postedPrivileges);
            if ($wasSuperAdmin) {
                logActivity($connect, $userId, $actorName, $actorRole, 'Account', ($okPrivileges ? 'Changed ' . $targetLabel . ' from Super Admin to Admin' : 'Failed to change ' . $targetLabel . ' to Admin'), $okPrivileges ? 'Success' : 'Failed');
            } else {
                logActivity($connect, $userId, $actorName, $actorRole, 'Account', ($okPrivileges ? 'Updated privileges for admin ' : 'Failed to update privileges for admin ') . $targetLabel, $okPrivileges ? 'Success' : 'Failed');
            }
            header('Location: Users_management.php?privileges=' . ($okPrivileges ? 'success' : 'error') . ($wasSuperAdmin && $okPrivileges ? '&role=admin' : ''));
            exit();
        }

        header('Location: Users_management.php?privileges=invalid');
        exit();
    }

    $targetName = '';
    $targetUsername = '';
    $targetRole = '';
    $targetSuperAdminActive = 0;
    $targetAccountRow = [];
    if ($targetUserId > 0 && $connect) {
        $st = mysqli_prepare($connect, "SELECT u.username, u.first_name, u.last_name, u.role, u.is_blocked, u.is_superadmin_active,
                CASE WHEN usq.user_id IS NULL THEN 0 ELSE 1 END AS has_security_questions,
                CASE WHEN ll.user_id IS NULL THEN 0 ELSE 1 END AS has_logged_in
            FROM users u
            LEFT JOIN user_security_questions usq ON usq.user_id = u.id
            LEFT JOIN (SELECT DISTINCT user_id FROM login_logs WHERE login_status = 'Success') ll ON ll.user_id = u.id
            WHERE u.id = ? LIMIT 1");
        if ($st) {
            mysqli_stmt_bind_param($st, 'i', $targetUserId);
            mysqli_stmt_execute($st);
            $rr = mysqli_stmt_get_result($st);
            if ($rr && $tr = mysqli_fetch_assoc($rr)) {
                $targetAccountRow = $tr;
                $targetUsername = $tr['username'] ?? '';
                $targetName = trim(($tr['first_name'] ?? '') . ' ' . ($tr['last_name'] ?? ''));
                $targetRole = $tr['role'] ?? '';
                $targetSuperAdminActive = (int)($tr['is_superadmin_active'] ?? 0);
            }
            mysqli_stmt_close($st);
        }
    }

    if (in_array($action, ['edit', 'reset_password', 'block'], true)
        && $targetAccountRow && userManagementIsStaging($targetAccountRow)) {
        header('Location: Users_management.php?staging_action=denied');
        exit();
    }

    if (($action === 'block' || $action === 'unblock') && $targetUserId > 0 && $connect) {
        if ($targetUserId === $userId || ($targetRole === 'SuperAdmin' && $targetSuperAdminActive === 1)) {
            header('Location: Users_management.php?blocked=invalid');
            exit();
        }

        $okBlock = false;
        if ($targetRole === 'SuperAdmin') {
            if ($action === 'unblock') {
                $chosenRole = (string)($_POST['unblock_role'] ?? '');
                $unblockResult = unblockFormerSuperAdmin($connect, $userId, $targetUserId, $chosenRole);
                $actorName = $_SESSION['auth_username'] ?? '';
                $targetLabel = $targetName !== '' ? $targetName : '@' . $targetUsername;
                $okBlock = in_array($unblockResult, ['superadmin', 'admin'], true);
                logActivity($connect, $userId, $actorName, 'SuperAdmin', 'Account',
                    $okBlock ? ('Unblocked ' . $targetLabel . ' as ' . ($unblockResult === 'superadmin' ? 'Super Admin' : 'Admin'))
                             : ('Failed to unblock Super Admin ' . $targetLabel . ' (' . $unblockResult . ')'),
                    $okBlock ? 'Success' : 'Failed');
                header('Location: Users_management.php?blocked=' . ($okBlock ? 'unblock_' . $unblockResult : $unblockResult));
                exit();
            } elseif ($action === 'block') {
                $stmt = mysqli_prepare($connect, "UPDATE users SET is_blocked = 1 WHERE id = ? AND id <> ? AND role = 'SuperAdmin' AND IFNULL(is_superadmin_active, 0) = 0");
                mysqli_stmt_bind_param($stmt, 'ii', $targetUserId, $userId);
                $okBlock = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;
                mysqli_stmt_close($stmt);
                if ($okBlock) {
                    invalidateUserLoginSessions($connect, $targetUserId);
                }
            }
            $actorName = $_SESSION['auth_username'] ?? '';
            $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
            $label = ($action === 'block') ? 'blocked' : 'unblocked';
            $targetLabel = $targetName !== '' ? $targetName : '@' . $targetUsername;
            logActivity($connect, $userId, $actorName, $actorRole, 'Account', $okBlock ? (ucfirst($label) . ' Super Admin ' . $targetLabel) : 'Failed to ' . $label . ' Super Admin ' . $targetLabel, $okBlock ? 'Success' : 'Failed');
            header('Location: Users_management.php?blocked=' . ($okBlock ? $action : 'invalid'));
            exit();
        }

        $newBlocked = ($action === 'block') ? 1 : 0;
        $stmt = mysqli_prepare($connect, "UPDATE users SET is_blocked = ? WHERE id = ? AND id <> ? AND role <> 'SuperAdmin'");
        mysqli_stmt_bind_param($stmt, 'iii', $newBlocked, $targetUserId, $userId);
        $okBlock = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        if ($okBlock && $action === 'block') {
            invalidateUserLoginSessions($connect, $targetUserId);
        }

        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        $label = ($action === 'block') ? 'blocked' : 'unblocked';
        $targetLabel = $targetName !== '' ? $targetName : '@' . $targetUsername;
        logActivity($connect, $userId, $actorName, $actorRole, 'Account', $okBlock ? (ucfirst($label) . ' account ' . $targetLabel) : 'Failed to ' . $label . ' account ' . $targetLabel, $okBlock ? 'Success' : 'Failed');
        header('Location: Users_management.php?blocked=' . ($okBlock ? $action : 'invalid'));
        exit();
    }
    if ($action === 'delete') {
        unset($_SESSION['delete_dependency_summary']);
        $deleteStatus = $connect ? 'invalid' : 'error';
        $deleteReason = trim((string)($_POST['reason'] ?? ''));
        require_once __DIR__ . '/../../server/actor_password_proof.php';
        $passwordConfirmed = consumeActorPasswordProof($_POST['password_proof'] ?? '', $userId, 'delete_account', $targetUserId);
        if (superAdminDeletionReasonError($deleteReason) !== null) {
            $deleteStatus = 'reason';
        } elseif (!$passwordConfirmed) {
            $deleteStatus = 'password';
        } elseif ($connect && $targetUserId > 0 && $targetUserId !== $userId && $targetSuperAdminActive !== 1) {
            $deleteStatus = $targetRole === '' ? 'missing' : 'error';
            if ($targetRole !== '') {
                if (ensureSuperAdminDeletionTable($connect) && mysqli_begin_transaction($connect)) {
                    $cleanupOk = true;
                    // These user-owned rows were already removed after deletion;
                    // remove them first so their foreign keys cannot reject it.
                    foreach (['user_sessions', 'user_security_questions', 'user_addresses', 'user_school_info', 'organization_otp_challenges'] as $tbl) {
                        $childStmt = mysqli_prepare($connect, "DELETE FROM $tbl WHERE user_id = ?");
                        if (!$childStmt) continue; // Table may not exist on an older installation.
                        mysqli_stmt_bind_param($childStmt, 'i', $targetUserId);
                        $cleanupOk = mysqli_stmt_execute($childStmt);
                        mysqli_stmt_close($childStmt);
                        if (!$cleanupOk) break;
                    }
                    if ($cleanupOk) {
                        // Events are shared records. Keep them, but detach the
                        // deleted account from their nullable creator field.
                        $eventStmt = mysqli_prepare($connect, "UPDATE events SET created_by = NULL WHERE created_by = ?");
                        $cleanupOk = (bool)$eventStmt;
                        if ($eventStmt) {
                            mysqli_stmt_bind_param($eventStmt, 'i', $targetUserId);
                            $cleanupOk = mysqli_stmt_execute($eventStmt);
                            mysqli_stmt_close($eventStmt);
                        }
                    }
                    if ($cleanupOk) {
                        $stmt = mysqli_prepare($connect, "DELETE FROM users WHERE id = ? AND id <> ? AND (role <> 'SuperAdmin' OR IFNULL(is_superadmin_active, 0) = 0) LIMIT 1");
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, 'ii', $targetUserId, $userId);
                            $executed = mysqli_stmt_execute($stmt);
                            $affected = $executed ? mysqli_stmt_affected_rows($stmt) : 0;
                            $deleteError = $executed ? 0 : mysqli_stmt_errno($stmt);
                            mysqli_stmt_close($stmt);
                            $reasonSaved = $executed && $affected === 1
                                && recordSuperAdminDeletion($connect, $userId, (string)($_SESSION['auth_username'] ?? ''), 'account', $targetUserId, $targetName !== '' ? $targetName : '@' . $targetUsername, $deleteReason);
                            if ($reasonSaved && mysqli_commit($connect)) {
                                $deleteStatus = 'success';
                            } else {
                                if ($deleteError === 1451) $deleteStatus = 'related';
                                elseif ($executed && $affected === 0) $deleteStatus = 'missing';
                                mysqli_rollback($connect);
                                if ($deleteStatus === 'related') {
                                    require_once __DIR__ . '/../../server/user_delete_dependencies.php';
                                    $_SESSION['delete_dependency_summary'] = blockingUserDeleteReferences($connect, $targetUserId);
                                }
                            }
                        } else {
                            mysqli_rollback($connect);
                        }
                    } else {
                        mysqli_rollback($connect);
                    }
                }
                $actorName = $_SESSION['auth_username'] ?? '';
                $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
                $targetLabel = $targetName !== '' ? $targetName : '@' . $targetUsername;
                $deleteDescription = ($deleteStatus === 'success' ? 'Deleted account ' : 'Failed to delete account ') . $targetLabel;
                if ($deleteStatus === 'success') $deleteDescription = superAdminDeletionLogDescription($deleteDescription, $deleteReason);
                logActivity($connect, $userId, $actorName, $actorRole, 'Account', $deleteDescription, $deleteStatus === 'success' ? 'Success' : 'Failed');
            }
        }
        header('Location: Users_management.php?deleted=' . $deleteStatus);
        exit();
    }
    if ($action === 'reset_password') {
        $newPassword = (string)($_POST['reset_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        $targetLabel = $targetName !== '' ? $targetName : ('@' . $targetUsername);

        if ($targetUserId <= 0 || !$connect || $targetUsername === '') {
            if ($connect) {
                logActivity($connect, $userId, $actorName, $actorRole, 'Account', 'Failed to reset password: user not found', 'Failed');
            }
            header('Location: Users_management.php?reset_error=invalid');
            exit();
        }
        if ((int)($targetAccountRow['is_blocked'] ?? 0) === 1) {
            header('Location: Users_management.php?reset_error=blocked');
            exit();
        }
        if ($newPassword === '' || $confirmPassword === '') {
            header('Location: Users_management.php?reset_error=empty');
            exit();
        }
        if ($newPassword !== $confirmPassword) {
            header('Location: Users_management.php?reset_error=mismatch');
            exit();
        }
        if (strlen($newPassword) < 8) {
            header('Location: Users_management.php?reset_error=weak');
            exit();
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($connect, "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ? AND IFNULL(is_blocked, 0) = 0");
        $okReset = false;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'si', $newHash, $targetUserId);
            $okReset = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
            mysqli_stmt_close($stmt);
        }
        if ($okReset) {
            logActivity($connect, $userId, $actorName, $actorRole, 'Account', 'Reset password for ' . $targetLabel, 'Success');
            header('Location: Users_management.php?reset=success');
            exit();
        }
        logActivity($connect, $userId, $actorName, $actorRole, 'Account', 'Failed to reset password for ' . $targetLabel, 'Failed');
        header('Location: Users_management.php?reset_error=save');
        exit();
    }
    if ($action === 'edit' && $targetUserId > 0 && $connect) {
        $editGuardRow = $targetAccountRow;
        $editGuardRow['id'] = $targetUserId;
        if (isProtectedInactiveSuperAdmin($editGuardRow, $userId)
            || ($targetRole === 'SuperAdmin' && (int)($targetAccountRow['is_blocked'] ?? 0) === 1)) {
            header('Location: Users_management.php?updated=inactive_sa');
            exit();
        }
        $editUserId = trim($_POST['edit_userid'] ?? '');
        $editRole = trim($_POST['edit_role'] ?? '');
        $editUsername = trim($_POST['edit_username'] ?? '');
        $editFirstName = trim($_POST['edit_first_name'] ?? '');
        $editMiddleName = trim($_POST['edit_middle_name'] ?? '');
        $editLastName = trim($_POST['edit_last_name'] ?? '');
        $editExtName = trim($_POST['edit_extension_name'] ?? '');
        $editSex = $_POST['edit_sex'] ?? '';
        $editDob = $_POST['edit_dob'] ?: null;
        $editEmail = trim($_POST['edit_email'] ?? '');
        $editStreet = trim($_POST['edit_street'] ?? '');
        $editBarangay = trim($_POST['edit_barangay'] ?? '');
        $editCity = trim($_POST['edit_city'] ?? '');
        $editProvince = trim($_POST['edit_province'] ?? '');
        $editZip = trim($_POST['edit_zip'] ?? '');

        $editValidationError = validateManagedUserEdit($connect, $targetUserId, $_POST, true);
        if ($editValidationError !== '') {
            $_SESSION['edit_validation_error'] = $editValidationError;
            header('Location: Users_management.php?updated=validation');
            exit();
        }
        if ($editRole === 'SuperAdmin' && $targetRole !== 'SuperAdmin' && !canAddSuperAdminAccount($connect)) {
            header('Location: Users_management.php?updated=sa_slot');
            exit();
        }
        $age = null;
        if ($editDob) {
            $dobDate = new DateTime($editDob);
            $age = $dobDate->diff(new DateTime())->y;
        }
        $stmt = mysqli_prepare($connect, "UPDATE users SET user_id=?, role=?, username=?, first_name=?, middle_name=?, last_name=?, extension_name=?, sex=NULLIF(?, ''), date_of_birth=?, age=?, email=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'sssssssssssi', $editUserId, $editRole, $editUsername, $editFirstName, $editMiddleName, $editLastName, $editExtName, $editSex, $editDob, $age, $editEmail, $targetUserId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $hasAddress = false;
        $chk = mysqli_prepare($connect, "SELECT 1 FROM user_addresses WHERE user_id=? LIMIT 1");
        mysqli_stmt_bind_param($chk, 'i', $targetUserId);
        mysqli_stmt_execute($chk);
        $chkRes = mysqli_stmt_get_result($chk);
        $hasAddress = mysqli_num_rows($chkRes) > 0;
        mysqli_stmt_close($chk);

        if ($hasAddress) {
            $stmt2 = mysqli_prepare($connect, "UPDATE user_addresses SET street=?, barangay=?, city_municipality=?, province=?, zip_code=? WHERE user_id=?");
            mysqli_stmt_bind_param($stmt2, 'sssssi', $editStreet, $editBarangay, $editCity, $editProvince, $editZip, $targetUserId);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        } else {
            $stmt2 = mysqli_prepare($connect, "INSERT INTO user_addresses (user_id, street, barangay, city_municipality, province, zip_code) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt2, 'isssss', $targetUserId, $editStreet, $editBarangay, $editCity, $editProvince, $editZip);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        }

        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        $existingSchool = userSchoolInfoRow($connect, $targetUserId) ?: [];
        $schoolInput = [
            'college' => trim((string)($_POST['edit_college'] ?? '')),
            'program' => trim((string)($_POST['edit_program'] ?? '')),
            'year_level' => trim((string)($_POST['edit_year_level'] ?? '')),
        ];
        $schoolChanged = $schoolInput['college'] !== trim((string)($existingSchool['college'] ?? ''))
            || $schoolInput['program'] !== trim((string)($existingSchool['program'] ?? ''))
            || $schoolInput['year_level'] !== trim((string)($existingSchool['year_level'] ?? ''));
        $schoolError = $schoolChanged
            ? saveUserSchoolProfile($connect, $targetUserId, $schoolInput, !in_array($editRole, ['User', 'Student'], true))
            : '';
        if ($schoolError !== '') {
            header('Location: Users_management.php?updated=' . $schoolError);
            exit();
        }
        logActivity($connect, $userId, $actorName, $actorRole, 'Account', 'Updated account information for ' . $editFirstName . ' ' . $editLastName, 'Success');
        header('Location: Users_management.php?updated=success');
        exit();
    }
}

$users = [];
$stats = [
    'total' => 0,
    'superadmins' => 0,
    'admins' => 0,
    'users' => 0,
];
$counts = [
    'all' => 0,
    'SuperAdmin' => 0,
    'Admin' => 0,
    'User' => 0,
    'staging' => 0,
];

if ($connect) {
    $sql = "SELECT first_name, last_name, username, email FROM users WHERE id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $firstName = $row['first_name'];
            $lastName  = $row['last_name'];
            $fullName  = trim($firstName . ' ' . $lastName);
            $username  = $row['username'];
            $email     = $row['email'];
        }
        mysqli_stmt_close($stmt);
    }

    /* Only approved users */
    $res = mysqli_query($connect, "SELECT u.id, u.user_id, u.must_change_password, u.setup_required, u.first_name, u.middle_name, u.last_name, u.extension_name, u.date_of_birth, u.age, u.sex, u.username, u.email, u.role, u.is_active, u.is_blocked, u.is_superadmin_active, u.created_at, u.updated_at, u.approval_status, usi.rfid_uid, usi.college, usi.program, usi.year_level, ua.street, ua.barangay, ua.city_municipality, ua.province, ua.country, ua.zip_code, usq.created_at AS security_created, usq.updated_at AS security_updated, CASE WHEN usq.user_id IS NULL THEN 0 ELSE 1 END AS has_security_questions, CASE WHEN ll.user_id IS NULL THEN 0 ELSE 1 END AS has_logged_in FROM users u LEFT JOIN user_security_questions usq ON usq.user_id = u.id LEFT JOIN user_addresses ua ON ua.user_id = u.id LEFT JOIN user_school_info usi ON usi.user_id = u.id LEFT JOIN (SELECT DISTINCT user_id FROM login_logs WHERE login_status = 'Success') ll ON ll.user_id = u.id WHERE u.approval_status = 'Approved' ORDER BY u.created_at DESC, u.id DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['admin_privileges'] = ($row['role'] === 'Admin' || $row['role'] === 'SuperAdmin') ? getAdminPrivileges($connect, (int)$row['id']) : [];
            $row['needs_setup_link_to_login'] = in_array($row['role'], ['Admin', 'SuperAdmin'], true) && userNeedsSetupLinkToLogin($connect, (int)$row['id']);
            $users[] = $row;
        }
    }

    /* Organizations each Admin is assigned to (shown when the Admin role label is clicked) */
    $adminOrgsByUser = [];
    if (function_exists('ensureAttendanceAdminScopes')) {
        ensureAttendanceAdminScopes($connect);
        $orgRes = mysqli_query($connect, "SELECT a.user_id, a.assigned_at, o.name, o.scope_type, o.scope_value
            FROM attendance_organization_admins a
            JOIN attendance_organizations o ON o.id = a.organization_id
            ORDER BY o.name");
        while ($orgRes && $orgRow = mysqli_fetch_assoc($orgRes)) {
            // attendanceAdminScopeLabel() gives "<org> · <students>"; with no org name only "· <students>" is left.
            $scopeText = function_exists('attendanceAdminScopeLabel')
                ? preg_replace('/^\x{00B7}\s*/u', '', attendanceAdminScopeLabel(['organization_name' => '', 'scope_type' => $orgRow['scope_type'], 'scope_value' => $orgRow['scope_value']]))
                : $orgRow['scope_type'];
            $adminOrgsByUser[(int)$orgRow['user_id']][] = [
                'name' => $orgRow['name'],
                'scope' => $scopeText,
                'assigned' => $orgRow['assigned_at'] ? date('M j, Y', strtotime($orgRow['assigned_at'])) : '',
            ];
        }
    }

    /* Role breakdown (approved only) */
    $q = mysqli_query($connect, "SELECT role, COUNT(*) AS c FROM users WHERE approval_status = 'Approved' GROUP BY role");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            if ($r['role'] === 'SuperAdmin') $stats['superadmins'] = (int)$r['c'];
            elseif ($r['role'] === 'Admin') $stats['admins'] = (int)$r['c'];
            else $stats['users'] += (int)$r['c'];
        }
    }
    $stats['total'] = count($users);

    $counts = [
        'all' => 0,
        'SuperAdmin' => 0,
        'Admin' => 0,
        'Student' => 0,
        'User' => 0,
        'staging' => 0,
    ];
    foreach ($users as $u) {
        $statusLabel = userManagementStatus($u)['label'] ?? '';
        $isStaging = ($statusLabel === 'Awaiting First Login' || $statusLabel === 'Incomplete');
        if ($isStaging) {
            $counts['staging']++;
            continue;
        }
        $counts['all']++;
        $role = $u['role'] === 'Student' ? 'User' : $u['role'];
        if (isset($counts[$role])) {
            $counts[$role]++;
        }
    }

    $stats['total'] = $counts['all'];
    $stats['superadmins'] = $counts['SuperAdmin'];
    $stats['admins'] = $counts['Admin'];
    $stats['users'] = $counts['User'];

    $pQ = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($pQ && $pR = mysqli_fetch_assoc($pQ)) {
        $pendingApprovals = (int)$pR['c'];
    }

    $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $pendingDelete = (int)$dRow['c'];
    }

    $notifications = getBellNotificationsForUser($connect, $userId, 5);
    $unreadNotifications = countUnreadNotifications($connect, $userId);
    require_once __DIR__ . '/../../server/attendance_concerns.php';
    $pendingConcerns = countPendingAttendanceConcerns($connect);
    $canAddSuperAdmin = canAddSuperAdminAccount($connect);
    if (function_exists('attendanceSchoolCatalog')) {
        attendanceSchoolCatalog();
    }

    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Super Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

function roleClass($role) {
    if ($role === 'SuperAdmin') return 'pill-purple';
    if ($role === 'Admin') return 'pill-blue';
    return 'pill-green';
}

function roleTextClass($role) {
    if ($role === 'SuperAdmin') return 'role-text-purple';
    if ($role === 'Admin') return 'role-text-blue';
    return 'role-text-green';
}

function fullName($u) {
    return trim($u['first_name']
        . (($u['middle_name'] ?? '') !== '' && $u['middle_name'] !== null ? ' ' . $u['middle_name'] : '')
        . ' ' . $u['last_name']
        . (($u['extension_name'] ?? '') !== '' && $u['extension_name'] !== null ? ' ' . $u['extension_name'] : ''));
}

function initialOf($u) {
    return strtoupper(substr(trim($u['first_name']), 0, 1));
}

function statusClass($active) {
    return ((int)$active === 1) ? 'pill-green' : 'pill-red';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/SuperAdmin/Users_management.css?v=9.5">
    <link rel="stylesheet" href="../../css/shared/superadmin_deletion_reason.css?v=1">
    <link rel="stylesheet" href="../../css/shared/row-menu.css?v=1.0">
    <link rel="stylesheet" href="../../css/shared/temporary_credentials.css?v=1">
    <link rel="stylesheet" href="../../css/shared/notifications.css?v=1.2">
</head>

<body>

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a onclick="getHome()" class="sidebar-logo">
                <img src="../../images/system_logo.png" alt="UiAttend" class="sidebar-logo-img">
                <div class="sidebar-logo-text">
                    <h2>UiAttend</h2>
                    <span>Attendance that works for you.</span>
                </div>
            </a>
        </div>

        <nav class="sidebar-nav">
            <span class="sidebar-label">Main</span>
            <a href="SuperAdminDashboard.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>

            <span class="sidebar-label sidebar-label-group">Management</span>
            <a href="Users_management.php" class="side-item active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Users Management
            </a>
            <a href="RegistrationApproval.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m2 10 10-5 10 5-10 5-10-5z"></path>
                    <path d="M6 12.5V17c0 2 12 2 12 0v-4.5"></path>
                    <path d="M22 10v6"></path>
                </svg>
                Pending Registration
                <?php if ($pendingApprovals > 0): ?><span class="side-badge"><?php echo $pendingApprovals; ?></span><?php endif; ?>
            </a>
            <a href="DeleteRequest.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                Delete Request
                <?php if ($pendingDelete > 0): ?><span class="side-badge badge-red"><?php echo $pendingDelete; ?></span><?php endif; ?>
            </a>

            <?php include __DIR__ . '/../shared/attendance_nav.php'; ?>

            <span class="sidebar-label sidebar-label-group">Logs</span>
            <a href="LoginLogs.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                Login Logs
            </a>
            <a href="ActivityLogs.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                </svg>
                Activity Logs
            </a>
            <?php include __DIR__ . '/../shared/system_logs_nav.php'; ?>
        </nav>

        <div class="sidebar-footer">
            <button type="button" class="side-user" id="profile-btn" aria-haspopup="true" aria-expanded="false">
                <span class="avatar"><?php echo $initial; ?></span>
                <div class="side-user-info">
                    <span class="side-user-name"><?php echo $displayName; ?></span>
                    <span class="side-user-role"><?php echo $roleLabel; ?></span>
                </div>
                <span class="side-user-chevron">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </span>
            </button>

            <!-- ACCOUNT POPOVER -->
            <div class="account-popover" id="account-drawer" aria-hidden="true">
                <div class="account-head">
                    <span class="avatar avatar-lg"><?php echo $initial; ?></span>
                    <div class="account-id">
                        <h4><?php echo $displayName; ?></h4>
                        <p><?php echo $roleLabel; ?></p>
                    </div>
                </div>
                <div class="account-body">
                    <a href="Profile.php" class="account-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        My Profile
                    </a>
                    <a href="MyPrivileges.php" class="account-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        My Privileges
                    </a>
                </div>
                <div class="account-footer">
                    <button type="button" onclick="getLogout()" class="btn-account-logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        Log Out
                    </button>
                </div>
            </div>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper">

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
                <h3 class="topbar-title">Users Management</h3>
            </div>
            <div class="topbar-right">
                <?php include __DIR__ . '/../shared/attendance_status_pill.php'; ?>
                <script src="../../javascript/shared/table_page_size.js?v=1.1"></script>
                <?php include __DIR__ . '/_notification_bell.php'; ?>
                <div class="topbar-date">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <?php echo date('D, M j, Y'); ?>
                </div>
            </div>
        </header>

        <!-- CONTENT -->
        <main class="main-content">

            <?php if (isset($_GET['staging_action'])): ?>
            <div class="toast-success toast-error" id="toastStagingAction" role="alert">
                <div class="toast-content">
                    <strong>Action not available</strong>
                    <span>Finish account setup before editing, resetting the password, or blocking this account.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastStagingAction').style.display='none'" aria-label="Close">&times;</button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['blocked']) && in_array($_GET['blocked'], ['block', 'unblock', 'unblock_superadmin', 'unblock_admin'], true)): ?>
            <div class="toast-success" id="toastBlocked">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>User <?php echo $_GET['blocked'] === 'block' ? 'blocked' : 'unblocked'; ?> successfully</strong>
                    <span><?php echo $_GET['blocked'] === 'unblock_superadmin' ? 'The account was restored as Super Admin. They can sign in when the exclusive session is free.' : ($_GET['blocked'] === 'unblock_admin' ? 'The account is now an Admin. A Super Admin can promote it again when a slot is free.' : 'The user account has been ' . ($_GET['blocked'] === 'block' ? 'blocked' : 'unblocked') . '.'); ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastBlocked').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php elseif (isset($_GET['blocked'])): ?>
            <div class="toast-success toast-error" id="toastBlocked">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </div>
                <div class="toast-content">
                    <strong>Account not updated</strong>
                    <span><?php echo ($_GET['blocked'] ?? '') === 'slot_full' ? 'Both Super Admin slots are occupied. Choose Unblock as Admin, or free a slot first.' : 'You cannot block or unblock your own Super Admin account.'; ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastBlocked').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['privileges'])): ?>
            <div class="toast-success <?php echo $_GET['privileges'] === 'success' ? '' : 'toast-error'; ?>" id="toastPrivileges">
                <div class="toast-icon">
                    <?php if ($_GET['privileges'] === 'success'): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    <?php endif; ?>
                </div>
                <div class="toast-content">
                    <strong><?php echo $_GET['privileges'] === 'success' ? 'Privileges updated' : 'Privileges not updated'; ?></strong>
                    <span><?php
                        if ($_GET['privileges'] === 'success' && (($_GET['role'] ?? '') === 'admin')) {
                            echo 'The account is now an Admin and Superadmin access has been removed.';
                        } elseif ($_GET['privileges'] === 'success' && (($_GET['role'] ?? '') === 'superadmin')) {
                            echo 'The account is now a Super Admin and can sign in when the exclusive session is free.';
                        } elseif ($_GET['privileges'] === 'success') {
                            echo 'The admin account permissions have been saved.';
                        } elseif ($_GET['privileges'] === 'sa_slot') {
                            echo htmlspecialchars(superAdminSlotFilledMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        } else {
                            echo 'Only Admin or inactive Superadmin accounts can be updated here.';
                        }
                    ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastPrivileges').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['deleted'])): ?>
            <?php $deleteSucceeded = $_GET['deleted'] === 'success'; ?>
            <div class="toast-success<?php echo $deleteSucceeded ? '' : ' toast-error'; ?>" id="toastDeleted">
                <div class="toast-icon">
                    <?php if ($deleteSucceeded): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    <?php endif; ?>
                </div>
                <div class="toast-content">
                    <strong><?php echo $deleteSucceeded ? 'User deleted successfully' : 'User was not deleted'; ?></strong>
                    <span><?php
                        if ($deleteSucceeded) echo 'The user account has been permanently removed.';
                        elseif ($_GET['deleted'] === 'related') {
                            $links = $_SESSION['delete_dependency_summary'] ?? [];
                            if ($links) {
                                $details = [];
                                foreach (array_slice($links, 0, 6) as $link) {
                                    $details[] = $link['table'] . '.' . $link['column'] . ' (' . (int)$link['count'] . ')';
                                }
                                echo 'Deletion was cancelled. Linked records: ' . htmlspecialchars(implode(', ', $details), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.';
                            } else {
                                echo 'Deletion was cancelled because other records still reference this account.';
                            }
                            unset($_SESSION['delete_dependency_summary']);
                        }
                        elseif ($_GET['deleted'] === 'missing') echo 'The account could not be found. Refresh the list and try again.';
                        elseif ($_GET['deleted'] === 'invalid') echo 'This account cannot be deleted.';
                        elseif ($_GET['deleted'] === 'reason') echo 'Explain the deletion reason in at least 20 characters and three words.';
                        elseif ($_GET['deleted'] === 'password') echo 'Password confirmation expired or was not completed. Please try again.';
                        else echo 'The database could not delete this account. Please try again.';
                    ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastDeleted').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['added']) && $_GET['added'] === 'success'): ?>
            <div class="toast-success" id="toastSuccess">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>User added successfully</strong>
                    <span>A one-time activation link was emailed. They will verify OTP, create a password, then finish profile and security setup.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastSuccess').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['added']) && $_GET['added'] === 'credentials_emailed'): ?>
            <div class="toast-success" id="toastCredentialsEmailed">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Credential email accepted for delivery</strong>
                    <span>The mail server accepted the User ID, username, temporary password, and login link. Inbox delivery is not confirmed; check spam or quarantine if it does not arrive.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastCredentialsEmailed').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['setup'])): ?>
            <div class="toast-success<?php echo $_GET['setup'] === 'sent' ? '' : ' toast-error'; ?>" id="toastSetup">
                <div class="toast-icon">
                    <?php if ($_GET['setup'] === 'sent'): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                    <?php endif; ?>
                </div>
                <div class="toast-content">
                    <strong><?php echo $_GET['setup'] === 'sent' ? 'Setup link sent' : ($_GET['setup'] === 'temp_failed' ? 'Temporary password not generated' : ($_GET['setup'] === 'not_needed' ? 'Setup link not needed' : 'Setup link not sent')); ?></strong>
                    <span><?php echo $_GET['setup'] === 'sent' ? 'A new one-time activation link was emailed. It expires in 15 minutes and becomes invalid after setup is complete.' : ($_GET['setup'] === 'temp_failed' ? 'A new temporary password could not be generated. Try again.' : ($_GET['setup'] === 'not_needed' ? 'This account already has a password, so it does not need a setup link. Ask the user to sign in, or use Reset Password.' : 'The setup email could not be sent. Try again in a moment.')); ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastSetup').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['setup_mail']) && $_GET['setup_mail'] === 'failed'): ?>
            <div class="toast-success toast-error" id="toastSetupMail">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                </div>
                <div class="toast-content">
                    <strong>Account created, email not sent</strong>
                    <span>Use Resend setup link on that account so they can create a password.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastSetupMail').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated']) && $_GET['updated'] === 'success'): ?>
            <div class="toast-success" id="toastUpdated">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Information updated successfully</strong>
                    <span>The user information has been saved.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastUpdated').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php elseif (isset($_GET['updated'])): ?>
            <?php
                $updatedErr = (string)$_GET['updated'];
                $updatedErrMsg = superAdminSlotFilledMessage();
                if ($updatedErr === 'validation') {
                    $updatedErrMsg = (string)($_SESSION['edit_validation_error'] ?? 'Please check the changed fields.');
                    unset($_SESSION['edit_validation_error']);
                } elseif ($updatedErr === 'inactive_sa') {
                    $updatedErrMsg = 'This Super Admin account cannot be edited while inactive or blocked. Unblock the account first.';
                } elseif ($updatedErr === 'rfid_taken') {
                    $updatedErrMsg = 'That RFID UID is already registered to another user.';
                } elseif ($updatedErr === 'rfid_not_scanned') {
                    $updatedErrMsg = 'Scan this card on the reader first. Enrollment only accepts a UID from Scanned UID.';
                } elseif ($updatedErr === 'rfid') {
                    $updatedErrMsg = 'RFID UID must be 8–20 letters or numbers, with no spaces.';
                } elseif ($updatedErr === 'school_required') {
                    $updatedErrMsg = 'College, program, and year must be filled together.';
                } elseif ($updatedErr === 'school_program') {
                    $updatedErrMsg = 'Choose a program that belongs to the selected college.';
                } elseif ($updatedErr === 'school_year') {
                    $updatedErrMsg = 'Choose a valid year level.';
                } elseif ($updatedErr === 'school_rfid') {
                    $updatedErrMsg = 'Enroll an RFID card in Scanned UID before saving school information.';
                } elseif ($updatedErr === 'school') {
                    $updatedErrMsg = 'School information could not be saved. Please try again.';
                }
            ?>
            <div class="toast-success toast-error" id="toastUpdated">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </div>
                <div class="toast-content">
                    <strong>Information not updated</strong>
                    <span><?php echo htmlspecialchars($updatedErrMsg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastUpdated').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
            <div class="toast-success" id="toastReset">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Password reset successfully</strong>
                    <span>The user can now sign in with the new password.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastReset').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['reset_error'])): ?>
            <?php
                $resetErr = (string)$_GET['reset_error'];
                $resetErrMsg = 'The password could not be updated. Please try again.';
                if ($resetErr === 'empty') $resetErrMsg = 'Both password fields are required.';
                elseif ($resetErr === 'mismatch') $resetErrMsg = 'New password and confirmation do not match.';
                elseif ($resetErr === 'weak') $resetErrMsg = 'Password must be at least 8 characters.';
                elseif ($resetErr === 'invalid') $resetErrMsg = 'That user could not be found.';
                elseif ($resetErr === 'blocked') $resetErrMsg = 'This account is blocked. Unblock it before resetting its password.';
            ?>
            <div class="toast-success toast-error" id="toastResetError">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </div>
                <div class="toast-content">
                    <strong>Password not reset</strong>
                    <span><?php echo htmlspecialchars($resetErrMsg); ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastResetError').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <!-- Welcome -->
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">MANAGEMENT</span>
                    <h2 class="welcome-heading">
                        All <span class="gradient-text">Users</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Every registered account on the platform — Super Admins, Admins and Students.
                    </p>
                </div>
            </section>

            <!-- Stats -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" id="stat-total"><?php echo $stats['total']; ?></span>
                        <span class="stat-label">Total Users</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-purple">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" id="stat-superadmins"><?php echo $stats['superadmins']; ?></span>
                        <span class="stat-label">Super Admins</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-teal">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" id="stat-admins"><?php echo $stats['admins']; ?></span>
                        <span class="stat-label">Admins</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" id="stat-users"><?php echo $stats['users']; ?></span>
                        <span class="stat-label">Students</span>
                    </div>
                </div>
            </section>

            <!-- Users table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3 id="users-list-title">Users Accounts</h3>
                            <p id="users-list-subtitle">Complete list of all users across every role.</p>
                        </div>
                        <button type="button" class="filter-tab staging-tab" id="staging-tab" data-filter-view="staging" aria-pressed="false" title="Accounts awaiting first login or with incomplete data">
                            <span class="staging-tab-label">Staging</span>
                            <span class="filter-count" data-count-view="staging"><?php echo (int)($counts['staging'] ?? 0); ?></span>
                        </button>
                    </div>

                    <div class="users-toolbar">
                        <div class="users-toolbar-filters">
                            <label class="role-filter" for="role-filter">
                                <select id="role-filter" class="role-filter-select" aria-label="Filter accounts by role">
                                    <option value="All" data-role-label="All" selected>All (<?php echo (int)$counts['all']; ?>)</option>
                                    <option value="SuperAdmin" data-role-label="Super Admin">Super Admin (<?php echo (int)$counts['SuperAdmin']; ?>)</option>
                                    <option value="Admin" data-role-label="Admin">Admin (<?php echo (int)$counts['Admin']; ?>)</option>
                                    <option value="User" data-role-label="Students">Students (<?php echo (int)$counts['User']; ?>)</option>
                                </select>
                            </label>
                            <label class="role-filter" for="status-filter">
                                <select id="status-filter" class="role-filter-select status-filter-select" aria-label="Filter accounts by status">
                                    <option value="All" data-status-label="All Statuses" selected>All Statuses</option>
                                    <option value="Active" data-status-label="Active" data-status-mode="registered">Active</option>
                                    <option value="Inactive" data-status-label="Inactive" data-status-mode="registered">Inactive</option>
                                    <option value="Blocked" data-status-label="Blocked" data-status-mode="registered">Blocked</option>
                                    <option value="Awaiting First Login" data-status-label="Awaiting First Login" data-status-mode="staging">Awaiting First Login</option>
                                    <option value="Incomplete" data-status-label="Incomplete" data-status-mode="staging">Incomplete</option>
                                </select>
                            </label>
                        </div>

                        <div class="users-toolbar-actions">
                            <a href="Add_user.php" class="btn-add-user">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                Add User
                            </a>
                            <div class="user-search">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="user-id-search" placeholder="Search name or User ID" aria-label="Search users by name, ID, username, or email" autocomplete="off" spellcheck="false" autocapitalize="off">
                            </div>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="dash-table users-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">No registered users yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $u): ?>
                                        <?php $acctStatus = userManagementStatus($u); $isStaging = userManagementIsStaging($u); ?>
                                        <tr data-id="<?php echo (int)$u['id']; ?>" data-role="<?php echo htmlspecialchars($u['role']); ?>" data-user-id="<?php echo htmlspecialchars($u['user_id']); ?>" data-blocked="<?php echo (int)($u['is_blocked'] ?? 0); ?>" data-first-name="<?php echo htmlspecialchars($u['first_name']); ?>" data-middle-name="<?php echo htmlspecialchars($u['middle_name'] ?? ''); ?>" data-last-name="<?php echo htmlspecialchars($u['last_name']); ?>" data-extension-name="<?php echo htmlspecialchars($u['extension_name'] ?? ''); ?>" data-sex="<?php echo htmlspecialchars($u['sex'] ?? ''); ?>" data-dob="<?php echo htmlspecialchars($u['date_of_birth'] ?? ''); ?>" data-age="<?php echo htmlspecialchars($u['age'] ?? ''); ?>" data-email="<?php echo htmlspecialchars($u['email']); ?>" data-college="<?php echo htmlspecialchars($u['college'] ?? ''); ?>" data-program="<?php echo htmlspecialchars($u['program'] ?? ''); ?>" data-year-level="<?php echo htmlspecialchars($u['year_level'] ?? ''); ?>" data-username="<?php echo htmlspecialchars($u['username']); ?>" data-street="<?php echo htmlspecialchars($u['street'] ?? ''); ?>" data-barangay="<?php echo htmlspecialchars($u['barangay'] ?? ''); ?>" data-city="<?php echo htmlspecialchars($u['city_municipality'] ?? ''); ?>" data-province="<?php echo htmlspecialchars($u['province'] ?? ''); ?>" data-country="<?php echo htmlspecialchars($u['country'] ?? ''); ?>" data-zip="<?php echo htmlspecialchars($u['zip_code'] ?? ''); ?>" data-approval="<?php echo htmlspecialchars($u['approval_status'] ?? ''); ?>" data-active="<?php echo (int)($u['is_active'] ?? 1); ?>" data-created="<?php echo htmlspecialchars($u['created_at']); ?>" data-updated="<?php echo htmlspecialchars($u['updated_at'] ?? ''); ?>" data-security-has="<?php echo (int)($u['has_security_questions'] ?? 0); ?>" data-security-updated="<?php echo htmlspecialchars($u['security_updated'] ?? ''); ?>" data-security-created="<?php echo htmlspecialchars($u['security_created'] ?? ''); ?>" data-logged-in="<?php echo (int)($u['has_logged_in'] ?? 0); ?>" data-account-status="<?php echo htmlspecialchars($acctStatus['label']); ?>" data-account-status-badge="<?php echo htmlspecialchars($acctStatus['badge']); ?>">
                                            <td><?php echo htmlspecialchars($u['user_id']); ?></td>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm"><?php echo htmlspecialchars(initialOf($u)); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars(fullName($u)); ?></span>
                                                        <span class="user-username">@<?php echo htmlspecialchars($u['username']); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                                            <td>
                                                <?php $uOrgs = $adminOrgsByUser[(int)$u['id']] ?? []; ?>
                                                <?php if ($u['role'] === 'Admin' || ($u['role'] === 'User' && $uOrgs)): // Admins, and students who administer organizations ?>
                                                    <?php $isOrgAdminStudent = $u['role'] === 'User'; // plain "Student" text, then a clickable "Org admin" tag ?>
                                                    <?php if ($isOrgAdminStudent): ?><span class="role-text <?php echo roleTextClass($u['role']); ?>"><?php echo htmlspecialchars(userRoleLabel($u['role'])); ?></span><?php endif; ?>
                                                    <button type="button" class="<?php echo $isOrgAdminStudent ? 'role-link role-link-tag' : 'role-text ' . roleTextClass($u['role']) . ' role-link'; ?>"
                                                            data-admin-orgs="<?php echo htmlspecialchars(json_encode($uOrgs, JSON_UNESCAPED_UNICODE)); ?>"
                                                            data-admin-name="<?php echo htmlspecialchars(fullName($u)); ?>"
                                                            data-admin-username="<?php echo htmlspecialchars($u['username']); ?>"
                                                            data-admin-role="<?php echo htmlspecialchars($u['role']); ?>"
                                                            title="<?php echo $uOrgs ? htmlspecialchars('Admin of ' . implode(', ', array_column($uOrgs, 'name'))) : 'Not assigned to an organization'; ?>"><?php echo $isOrgAdminStudent ? 'Org admin' : htmlspecialchars($u['role']); ?><?php if (!$uOrgs): ?><span class="role-link-warn" aria-label="not assigned to an organization">!</span><?php endif; ?></button>
                                                <?php else: ?>
                                                    <span class="role-text <?php echo roleTextClass($u['role']); ?>"><?php echo htmlspecialchars(userRoleLabel($u['role'])); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="status-cell">
                                                    <span class="status-pill <?php echo htmlspecialchars($acctStatus['pill']); ?>"><?php echo htmlspecialchars($acctStatus['label']); ?></span>
                                                </div>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                                            <td class="text-center">
                                                <div class="row-actions">
                                                    <div class="row-menu">
                                                        <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                                        </button>
                                                        <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openViewModal(getMenuRow(this))">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                View
                                                            </button>
                                                            <?php if (!$isStaging && !isProtectedInactiveSuperAdmin($u, $userId) && !($u['role'] === 'SuperAdmin' && (int)$u['is_blocked'] === 1)): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openEditModal(getMenuRow(this))">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                                                Edit
                                                            </button>
                                                            <?php endif; ?>
                                                            <?php if (!$isStaging && (int)($u['is_blocked'] ?? 0) === 0): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openResetPasswordModal(getMenuRow(this))">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 9.9-1"></path><circle cx="12" cy="16" r="1"></circle></svg>
                                                                Reset Password
                                                            </button>
                                                            <?php endif; ?>
                                                            <?php if (($acctStatus['label'] === 'Awaiting First Login' || ($acctStatus['label'] === 'Incomplete' && (int)($u['must_change_password'] ?? 0) === 1)) && ($u['role'] === 'User' || !empty($u['needs_setup_link_to_login']))): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="document.getElementById('resend-setup-user-id').value='<?php echo (int)$u['id']; ?>'; document.getElementById('resend-setup-form').submit();">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4z"></path><path d="M22 2L11 13"></path><path d="M22 2l-7 20-4-9-9-4 20-7z"></path></svg>
                                                                Resend setup link
                                                            </button>
                                                            <?php endif; ?>
                                                            <?php
                                                                $canSetPrivileges = false;
                                                                if ((int)$u['id'] !== $userId) {
                                                                    if ($u['role'] === 'Admin' && $acctStatus['label'] === 'Active') {
                                                                        $canSetPrivileges = true;
                                                                    } elseif ($u['role'] === 'SuperAdmin' && superAdminReadyForPrivilegeTransfer($u)) {
                                                                        $canSetPrivileges = true;
                                                                    }
                                                                }
                                                            ?>
                                                            <?php if ($canSetPrivileges): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick='openPrivilegesModal(<?php echo (int)$u['id']; ?>, <?php echo json_encode(fullName($u), JSON_HEX_APOS | JSON_HEX_QUOT); ?>, <?php echo json_encode($u['username'], JSON_HEX_APOS | JSON_HEX_QUOT); ?>, <?php echo json_encode($u['admin_privileges'], JSON_HEX_APOS | JSON_HEX_QUOT); ?>, <?php echo json_encode($u['role'], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="M9 12l2 2 4-4"></path></svg>
                                                                Roles and Privileges
                                                            </button>
                                                            <?php endif; ?>
                                                            <?php if ((int)$u['id'] !== $userId && !($u['role'] === 'SuperAdmin' && (int)($u['is_superadmin_active'] ?? 0) === 1)): ?>
                                                            <?php
                                                                $isBlockedStatus = (int)($u['is_blocked'] ?? 0) === 1;
                                                            ?>
                                                            <?php if (!$isBlockedStatus && !$isStaging): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openBlockModal(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars(addslashes(fullName($u))); ?>', '<?php echo htmlspecialchars(addslashes($u['username'])); ?>')">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                                                Block
                                                            </button>
                                                            <?php elseif ($isBlockedStatus): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openUnblockModal(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars(addslashes(fullName($u))); ?>', '<?php echo htmlspecialchars(addslashes($u['username'])); ?>', '<?php echo htmlspecialchars(addslashes($u['role'])); ?>')">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 9.9-1"></path></svg>
                                                                Unblock
                                                            </button>
                                                            <?php endif; ?>
                                                            <?php endif; ?>
                                                            <?php if ((int)$u['id'] !== $userId && !($u['role'] === 'SuperAdmin' && (int)($u['is_superadmin_active'] ?? 0) === 1)): ?>
                                                            <div class="row-menu-sep" aria-hidden="true"></div>
                                                            <button type="button" class="row-menu-item row-menu-item-danger" role="menuitem" onclick="openDeleteModal(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars(addslashes(fullName($u))); ?>', '<?php echo htmlspecialchars(addslashes($u['username'])); ?>', '<?php echo htmlspecialchars(addslashes($u['role'])); ?>')">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>
                                                                Delete
                                                            </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="no-filter-match" style="display:none;">
                                        <td colspan="7" class="empty-state">No users found for this filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination" id="users-pagination"></div>
                </div>
            </section>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <!-- ADMIN PRIVILEGES MODAL -->
    <div class="confirm-overlay" id="privileges-modal" aria-hidden="true">
        <div class="confirm-card privileges-card" role="dialog" aria-modal="true">
            <h3 class="confirm-title">Roles and Privileges</h3>
            <p class="confirm-text">Choose the role and actions <strong id="privileges-name"></strong> (<span id="privileges-user"></span>) can access.</p>
            <form method="POST" action="Users_management.php" id="privileges-form">
                <input type="hidden" name="action" value="save_privileges">
                <input type="hidden" name="user_id" id="privileges-target" value="">
                <div class="privilege-role-field">
                    <label class="privilege-section-title" for="privilege-role">Role / Privilege</label>
                    <select name="privilege_role" id="privilege-role" class="privilege-role-select" aria-label="Role or privilege">
                        <option value="Admin">Admin</option>
                        <option value="SuperAdmin">Superadmin</option>
                    </select>
                    <p class="privilege-role-hint" id="privilege-role-hint">A Super Admin can use the portal when the exclusive session is free.</p>
                </div>
                <div class="privilege-section-head" id="privilege-checks-head">
                    <span class="privilege-section-title">Permission Effects</span>
                    <span class="privilege-section-subtitle" id="privilege-checks-sub">Turn off a permission to block that action for this admin.</span>
                </div>
                <div class="privilege-list" id="privilege-list">
                    <?php foreach ($privilegeDefinitions as $privKey => $privLabel): ?>
                    <label class="privilege-option">
                        <input type="hidden" name="privileges[<?php echo htmlspecialchars($privKey); ?>]" value="0">
                        <input type="checkbox" name="privileges[<?php echo htmlspecialchars($privKey); ?>]" value="1" data-privilege="<?php echo htmlspecialchars($privKey); ?>">
                        <span class="privilege-copy">
                            <span class="privilege-title"><?php echo htmlspecialchars($privLabel); ?></span>
                            <span class="privilege-desc"><?php echo htmlspecialchars($privilegeDescriptions[$privKey] ?? 'Controls whether this admin can use this action.'); ?></span>
                        </span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <div class="superadmin-privilege-list" id="superadmin-privilege-list">
                    <?php foreach ($superAdminPrivilegeTitles as $saTitle): ?>
                    <div class="superadmin-privilege-item">
                        <span class="privilege-check" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </span>
                        <span class="superadmin-privilege-title"><?php echo htmlspecialchars($saTitle); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="confirm-actions">
                    <button type="button" class="confirm-btn confirm-cancel" id="privileges-cancel">Cancel</button>
                    <button type="button" class="confirm-btn confirm-ok" onclick="savePrivileges()">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- SUPERADMIN TRANSFER WARNING -->
    <div class="confirm-overlay" id="superadmin-transfer-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            </div>
            <h3 class="confirm-title">Promote to Super Admin</h3>
            <p class="confirm-text"><strong id="sa-transfer-target-name">This Admin</strong> will become a Super Admin. They can sign in when the exclusive session is free. Do you want to continue?</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="superadmin-transfer-cancel">Cancel</button>
                <button type="button" class="confirm-btn confirm-ok" id="superadmin-transfer-continue">Continue</button>
            </div>
        </div>
    </div>

    <?php require __DIR__ . '/../shared/temporary_credentials_modal.php'; ?>

    <!-- BLOCK CONFIRM MODAL -->
    <div class="confirm-overlay" id="block-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </div>
            <h3 class="confirm-title">Block User</h3>
            <p class="confirm-text">Are you sure you want to block <strong id="block-name"></strong> (<span id="block-user"></span>)?</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="block-cancel">Cancel</button>
                <form method="POST" action="Users_management.php" id="block-form" style="display:inline;">
                    <input type="hidden" name="action" value="block">
                    <input type="hidden" name="user_id" id="block-target" value="">
                    <button type="button" class="confirm-btn confirm-reject" onclick="requirePassword('block-form')">Block</button>
                </form>
            </div>
        </div>
    </div>

    <!-- ADMIN ORGANIZATIONS MODAL (opened from the "Admin" role label) -->
    <div class="confirm-overlay" id="admin-orgs-modal" aria-hidden="true">
        <div class="confirm-card admin-orgs-card" role="dialog" aria-modal="true" aria-labelledby="admin-orgs-title">
            <div class="admin-orgs-head">
                <h3 class="confirm-title" id="admin-orgs-title">Organizations</h3>
                <p class="admin-orgs-sub" id="admin-orgs-sub"></p>
            </div>
            <ul class="admin-orgs-list" id="admin-orgs-list"></ul>
            <div class="admin-orgs-empty" id="admin-orgs-empty" hidden>
                <strong>Not assigned to any organization</strong>
                <span>This Admin has no access to attendance pages until they are added as an admin of an organization.</span>
            </div>
            <div class="confirm-actions admin-orgs-actions">
                <a href="Organization_registration.php" class="confirm-btn confirm-cancel admin-orgs-manage">Manage in Organization Registration</a>
                <button type="button" class="confirm-btn confirm-ok" onclick="closeModal('admin-orgs-modal')">Close</button>
            </div>
        </div>
    </div>
    <style>
    .role-link { background: none; border: 0; padding: 2px 0; font-family: inherit; cursor: pointer; text-decoration: underline; text-underline-offset: 3px; }
    .role-link:hover, .role-link:focus-visible { opacity: 0.8; outline: none; }
    .role-link-tag { margin-left: 6px; padding: 1px 6px; border-radius: 999px; background: #eff6ff; color: #1d4ed8; font-size: 0.66rem; font-weight: 700; white-space: nowrap; }
    .role-link-warn { display: inline-flex; align-items: center; justify-content: center; width: 15px; height: 15px; margin-left: 5px; border-radius: 50%; background: #fef3c7; color: #b45309; font-size: 0.65rem; font-weight: 800; }
    .admin-orgs-card { max-width: 520px; width: calc(100% - 32px); text-align: left; }
    .admin-orgs-head { margin-bottom: 14px; }
    .admin-orgs-head .confirm-title { margin: 0 0 4px; text-align: left; }
    .admin-orgs-sub { margin: 0; font-size: 0.85rem; color: #64748b; }
    .admin-orgs-list { list-style: none; margin: 0 0 6px; padding: 0; border: 1px solid #e2e8f0; border-radius: 8px; max-height: 320px; overflow-y: auto; }
    .admin-orgs-list li { padding: 11px 14px; border-top: 1px solid #e2e8f0; }
    .admin-orgs-list li:first-child { border-top: 0; }
    .admin-orgs-list strong { display: block; font-size: 0.92rem; color: #0f172a; }
    .admin-orgs-list span { display: block; margin-top: 2px; font-size: 0.8rem; color: #64748b; }
    .admin-orgs-empty { padding: 12px 14px; border: 1px solid #fde68a; border-radius: 8px; background: #fffbeb; }
    .admin-orgs-empty strong { display: block; color: #92400e; font-size: 0.9rem; }
    .admin-orgs-empty span { display: block; margin-top: 3px; color: #a16207; font-size: 0.82rem; }
    .admin-orgs-actions { justify-content: space-between; margin-top: 16px; }
    .admin-orgs-manage { text-decoration: none; display: inline-flex; align-items: center; }
    </style>
    <script>
    // Clicking the "Admin" role label (or a student's "Org admin" tag) lists the organizations that admin is assigned to.
    document.addEventListener('click', function (event) {
        var btn = event.target.closest ? event.target.closest('.role-link[data-admin-orgs]') : null;
        if (!btn) return;
        var orgs = [];
        try { orgs = JSON.parse(btn.getAttribute('data-admin-orgs') || '[]'); } catch (e) { orgs = []; }
        document.getElementById('admin-orgs-title').textContent = btn.getAttribute('data-admin-name') + "'s organizations";
        document.getElementById('admin-orgs-sub').textContent = '@' + btn.getAttribute('data-admin-username')
            + (orgs.length ? ' is an admin of ' + orgs.length + ' organization' + (orgs.length === 1 ? '' : 's') + '.' : '')
            + (btn.getAttribute('data-admin-role') === 'User' ? ' They sign in as a student and switch to an organization from their profile menu.' : '');
        var list = document.getElementById('admin-orgs-list');
        list.innerHTML = '';
        orgs.forEach(function (org) {
            var li = document.createElement('li');
            var name = document.createElement('strong');
            name.textContent = org.name;
            var meta = document.createElement('span');
            meta.textContent = 'Students: ' + org.scope + (org.assigned ? ' \u00b7 Admin since ' + org.assigned : '');
            li.appendChild(name);
            li.appendChild(meta);
            list.appendChild(li);
        });
        list.hidden = orgs.length === 0;
        document.getElementById('admin-orgs-empty').hidden = orgs.length !== 0;
        openModal('admin-orgs-modal');
    });
    document.getElementById('admin-orgs-modal').addEventListener('click', function (event) {
        if (event.target === this) closeModal('admin-orgs-modal');
    });
    </script>

    <!-- UNBLOCK CONFIRM MODAL -->
    <div class="confirm-overlay" id="unblock-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 9.9-1"></path></svg>
            </div>
            <h3 class="confirm-title" id="unblock-title">Unblock User</h3>
            <p class="confirm-text">Are you sure you want to unblock <strong id="unblock-name"></strong> (<span id="unblock-user"></span>)?</p>
            <div class="unblock-role-options" id="unblock-role-options" hidden>
                <p>Choose the role this account will have after unblocking:</p>
                <label class="unblock-role-option" id="unblock-superadmin-option">
                    <input type="radio" name="unblock_role" value="SuperAdmin" form="unblock-form">
                    <span><strong>Unblock as Super Admin</strong><small>Restore the former role. They can sign in when the exclusive session is free.</small></span>
                </label>
                <label class="unblock-role-option">
                    <input type="radio" name="unblock_role" value="Admin" form="unblock-form">
                    <span><strong>Unblock as Admin</strong><small>They can be promoted to Super Admin later if a slot opens.</small></span>
                </label>
                <p class="unblock-role-note" id="unblock-role-note" hidden>Both Super Admin slots are occupied. Restore the account as Admin or free a slot first.</p>
                <p class="unblock-role-error" id="unblock-role-error" role="alert" hidden>Choose a role before continuing.</p>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="unblock-cancel">Cancel</button>
                <form method="POST" action="Users_management.php" id="unblock-form" style="display:inline;">
                    <input type="hidden" name="action" value="unblock">
                    <input type="hidden" name="user_id" id="unblock-target" value="">
                    <button type="button" class="confirm-btn confirm-ok" onclick="confirmUnblockChoice()">Unblock</button>
                </form>
            </div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="confirm-overlay" id="delete-modal" aria-hidden="true">
        <div class="confirm-card superadmin-delete-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>
            </div>
            <h3 class="confirm-title" id="delete-title">Delete User</h3>
            <p class="confirm-text">Are you sure you want to permanently delete <strong id="delete-name"></strong> (<span id="delete-user"></span>)? This action cannot be undone.</p>
            <?php $reasonInputId = 'delete-user-reason'; $reasonFormId = 'delete-form'; include __DIR__ . '/../shared/superadmin_deletion_reason_field.php'; ?>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="delete-cancel">Cancel</button>
                <form method="POST" action="Users_management.php" id="delete-form" data-password-intent="delete_account" data-password-target-field="user_id" style="display:inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" id="delete-target" value="">
                    <input type="hidden" name="password_proof" data-password-proof value="">
                    <button type="button" class="confirm-btn confirm-reject" onclick="confirmSuperAdminDeletion('delete-form', true)">Delete</button>
                </form>
            </div>
        </div>
    </div>

    <form method="POST" action="Users_management.php" id="resend-setup-form" style="display:none;">
        <input type="hidden" name="action" value="resend_setup">
        <input type="hidden" name="user_id" id="resend-setup-user-id" value="">
    </form>

    <!-- RESET PASSWORD MODAL -->
    <div class="confirm-overlay" id="reset-password-modal" aria-hidden="true">
        <div class="confirm-card reset-password-card" role="dialog" aria-modal="true" aria-labelledby="reset-password-title">
            <h3 class="confirm-title" id="reset-password-title">Reset Password</h3>
            <p class="confirm-text">Set a new password for <strong id="reset-name"></strong> (<span id="reset-user"></span>). You will confirm with your Super Admin password next.</p>
            <form method="POST" action="Users_management.php" id="reset-password-form">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset-target" value="">
                <div class="reset-pwd-field">
                    <label for="reset-new-password">New password</label>
                    <div class="password-wrapper">
                        <input type="password" class="pwd-input" id="reset-new-password" name="reset_password" placeholder="At least 8 characters" autocomplete="new-password">
                        <button type="button" class="pwd-toggle" id="reset-new-eye" aria-label="Show password" aria-pressed="false">
                            <svg class="pwd-eye-closed" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 3l18 18"></path>
                                <path d="M10.58 10.58A2 2 0 0 0 12 14a2 2 0 0 0 1.42-.58"></path>
                                <path d="M9.88 5.09A9.6 9.6 0 0 1 12 4c5 0 8.5 4.5 10 8a16.6 16.6 0 0 1-3.22 4.36"></path>
                                <path d="M6.61 6.61A16.3 16.3 0 0 0 2 12c1.5 3.5 5 8 10 8a9.7 9.7 0 0 0 4.12-.91"></path>
                            </svg>
                            <svg class="pwd-eye-open" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <div class="reset-strength-bar" id="reset-strength-bar" aria-hidden="true">
                        <span class="reset-strength-seg"></span>
                        <span class="reset-strength-seg"></span>
                        <span class="reset-strength-seg"></span>
                    </div>
                    <p class="pwd-hint" id="reset-strength-hint">Strength: —</p>
                </div>
                <div class="reset-pwd-field">
                    <label for="reset-confirm-password">Confirm new password</label>
                    <div class="password-wrapper">
                        <input type="password" class="pwd-input" id="reset-confirm-password" name="confirm_password" placeholder="Re-enter the new password" autocomplete="new-password">
                        <button type="button" class="pwd-toggle" id="reset-confirm-eye" aria-label="Show password" aria-pressed="false">
                            <svg class="pwd-eye-closed" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 3l18 18"></path>
                                <path d="M10.58 10.58A2 2 0 0 0 12 14a2 2 0 0 0 1.42-.58"></path>
                                <path d="M9.88 5.09A9.6 9.6 0 0 1 12 4c5 0 8.5 4.5 10 8a16.6 16.6 0 0 1-3.22 4.36"></path>
                                <path d="M6.61 6.61A16.3 16.3 0 0 0 2 12c1.5 3.5 5 8 10 8a9.7 9.7 0 0 0 4.12-.91"></path>
                            </svg>
                            <svg class="pwd-eye-open" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <p class="pwd-hint" id="reset-match-hint">Must match the new password.</p>
                </div>
                <p class="pwd-error" id="reset-form-error" role="alert"></p>
                <div class="confirm-actions">
                    <button type="button" class="confirm-btn confirm-cancel" id="reset-password-cancel">Cancel</button>
                    <button type="button" class="confirm-btn confirm-approve" id="reset-password-submit">Reset Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- PASSWORD CONFIRM MODAL -->
    <div class="confirm-overlay" id="pwd-modal" aria-hidden="true">
        <div class="confirm-card pwd-card" role="dialog" aria-modal="true">
            <h3 class="confirm-title">Confirm with your password</h3>
            <p class="confirm-text" id="pwd-confirm-text">Enter your password to complete this action.</p>
            <label class="reason-label" for="pwd-input">Your password</label>
            <div class="password-wrapper">
                <input type="password" class="pwd-input" id="pwd-input" placeholder="Enter your password" autocomplete="off">
                <button type="button" class="pwd-toggle" id="pwd-eyeicon" aria-label="Show password" aria-pressed="false">
                    <svg class="pwd-eye-closed" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 3l18 18"></path>
                        <path d="M10.58 10.58A2 2 0 0 0 12 14a2 2 0 0 0 1.42-.58"></path>
                        <path d="M9.88 5.09A9.6 9.6 0 0 1 12 4c5 0 8.5 4.5 10 8a16.6 16.6 0 0 1-3.22 4.36"></path>
                        <path d="M6.61 6.61A16.3 16.3 0 0 0 2 12c1.5 3.5 5 8 10 8a9.7 9.7 0 0 0 4.12-.91"></path>
                    </svg>
                    <svg class="pwd-eye-open" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>
            <p class="pwd-error" id="pwd-error" role="alert"></p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="pwd-cancel">Cancel</button>
                <button type="button" class="confirm-btn confirm-reject" id="pwd-confirm">Confirm</button>
            </div>
        </div>
    </div>

    <!-- VIEW INFORMATION MODAL -->
    <div class="confirm-overlay" id="view-modal" aria-hidden="true">
        <div class="confirm-card view-card" role="dialog" aria-modal="true">
            <div class="view-header">
                <h3 class="view-title">View Information</h3>
            </div>
            <div class="view-body">
                <div class="view-body-cols">
                    <div class="view-section">
                        <h4 class="view-section-title">Personal Information</h4>
                        <div class="view-col-fields">
                            <div class="view-field">
                                <span class="view-label">ID Number</span>
                                <span class="view-value" id="view-userid"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Name</span>
                                <span class="view-value" id="view-fullname-pi"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Sex</span>
                                <span class="view-value" id="view-sex"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Birthdate</span>
                                <span class="view-value" id="view-dob"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Age</span>
                                <span class="view-value" id="view-age"></span>
                            </div>
                            <div class="view-field view-field-address">
                                <span class="view-label">Address</span>
                                <span class="view-value" id="view-address">&mdash;</span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Security Question</span>
                                <span class="view-value"><span class="view-badge" id="view-security-status"></span></span>
                            </div>
                        </div>
                    </div>
                    <div class="view-section">
                        <h4 class="view-section-title">Account Details</h4>
                        <div class="view-col-fields">
                            <div class="view-field">
                                <span class="view-label">Username</span>
                                <span class="view-value" id="view-username"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Email</span>
                                <span class="view-value" id="view-email"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Role</span>
                                <span class="view-value" id="view-role-text"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Approval</span>
                                <span class="view-value"><span class="view-badge" id="view-approval"></span></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Status</span>
                                <span class="view-value"><span class="view-badge" id="view-active"></span></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Created</span>
                                <span class="view-value" id="view-created"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Updated</span>
                                <span class="view-value" id="view-updated"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Security Set</span>
                                <span class="view-value" id="view-security-date"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="view-section view-school-section">
                    <h4 class="view-section-title">School Information</h4>
                    <div class="view-school-grid">
                        <div class="view-field">
                            <span class="view-label">Year</span>
                            <span class="view-value" id="view-year"></span>
                        </div>
                        <div class="view-field">
                            <span class="view-label">College</span>
                            <span class="view-value" id="view-college"></span>
                        </div>
                        <div class="view-field">
                            <span class="view-label">Program</span>
                            <span class="view-value" id="view-program"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="view-close">Close</button>
            </div>
        </div>
    </div>

    <!-- EDIT INFORMATION MODAL -->
    <div class="confirm-overlay" id="edit-modal" aria-hidden="true">
        <div class="confirm-card view-card" role="dialog" aria-modal="true">
            <div class="view-header">
                <h3 class="view-title">Edit Information</h3>
            </div>
            <form method="POST" action="Users_management.php" id="edit-form" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="edit_id" id="edit-id" value="">
                <div class="view-body">
                    <div class="edit-layout">
                        <div class="edit-layout-left">
                            <h4 class="view-section-title">Account Information</h4>
                            <div class="view-col-fields">
                                <div class="view-field">
                                    <label class="view-label" for="edit-userid">ID Number</label>
                                    <input type="text" class="view-input" id="edit-userid-display" name="edit_userid" readonly>
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit-role">Role</label>
                                    <select class="view-input" id="edit-role-display" name="edit_role">
                                        <option value="SuperAdmin">SuperAdmin</option>
                                        <option value="Admin">Admin</option>
                                        <option value="User">Student</option>
                                    </select>
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit-username">Username</label>
                                    <input type="text" class="view-input" id="edit-username-display" name="edit_username">
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit-email">Email</label>
                                    <input type="email" class="view-input" id="edit-email" name="edit_email" required>
                                </div>
                            </div>
                        </div>
                        <div class="edit-layout-right">
                            <h4 class="view-section-title">Personal Information</h4>
                            <div class="view-col-fields">
                                <div class="view-grid" style="grid-template-columns:1fr 1fr;gap:10px 20px;">
                                    <div class="view-field">
                                        <label class="view-label" for="edit-first-name">First Name</label>
                                        <input type="text" class="view-input" id="edit-first-name" name="edit_first_name" required>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-last-name">Last Name</label>
                                        <input type="text" class="view-input" id="edit-last-name" name="edit_last_name" required>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-middle-name">Middle Name</label>
                                        <input type="text" class="view-input" id="edit-middle-name" name="edit_middle_name">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-extension-name">Extension Name</label>
                                        <select class="view-input" id="edit-extension-name" name="edit_extension_name">
                                            <option value="">None</option>
                                            <option value="Jr.">Jr.</option>
                                            <option value="Sr.">Sr.</option>
                                            <option value="II">II</option>
                                            <option value="III">III</option>
                                            <option value="IV">IV</option>
                                            <option value="V">V</option>
                                        </select>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-dob">Birthdate</label>
                                        <input type="date" class="view-input" id="edit-dob" name="edit_dob">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-age">Age</label>
                                        <input type="number" class="view-input" id="edit-age" name="edit_age" readonly>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-sex">Sex</label>
                                        <select class="view-input" id="edit-sex" name="edit_sex">
                                            <option value="">Select sex</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-street">Purok / Street</label>
                                        <input type="text" class="view-input" id="edit-street" name="edit_street">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-barangay">Barangay</label>
                                        <input type="text" class="view-input" id="edit-barangay" name="edit_barangay">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-city">City / Municipality</label>
                                        <input type="text" class="view-input" id="edit-city" name="edit_city">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-province">Province</label>
                                        <input type="text" class="view-input" id="edit-province" name="edit_province">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-zip">Zip Code</label>
                                        <input type="text" class="view-input" id="edit-zip" name="edit_zip">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="edit-school">
                        <h4 class="view-section-title">School Information</h4>
                        <div class="edit-school-grid">
                            <div class="view-field">
                                <label class="view-label" for="edit-college">College</label>
                                <select class="view-input" id="edit-college" name="edit_college">
                                    <?php echo attendanceSchoolCollegeOptions(''); ?>
                                </select>
                            </div>
                            <div class="view-field">
                                <label class="view-label" for="edit-program">Program</label>
                                <select class="view-input" id="edit-program" name="edit_program">
                                    <option value="">Select college first</option>
                                </select>
                            </div>
                            <div class="view-field">
                                <label class="view-label" for="edit-year-level">Year</label>
                                <select class="view-input" id="edit-year-level" name="edit_year_level">
                                    <?php echo attendanceSchoolYearOptions(''); ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="confirm-actions">
                    <button type="button" class="confirm-btn confirm-cancel" id="edit-cancel">Cancel</button>
                    <button type="button" class="confirm-btn confirm-approve" onclick="requirePassword('edit-form')">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        window.UIATTEND_CAN_ADD_SUPERADMIN = <?php echo !empty($canAddSuperAdmin) ? 'true' : 'false'; ?>;
        window.UIATTEND_AUTH_USER_ID = <?php echo (int)$userId; ?>;
    </script>
    <script src="../../javascript/shared/notifications.js?v=1.2"></script>
    <script type="application/json" id="school-catalog"><?php echo json_encode(attendanceSchoolCatalog(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    <script src="../../javascript/SuperAdmin/Users_management.js?v=5.20.1"></script>
    <script src="../../javascript/shared/deletion_reason.js?v=1.0"></script>
    <script src="../../javascript/shared/superadmin_deletion_reason.js?v=1"></script>
    <script src="../../javascript/shared/user_edit_validation.js?v=2"></script>
    <script src="../../javascript/shared_row_menu.js?v=1.0"></script>
    <script src="../../javascript/shared/temporary_credentials.js?v=1"></script>
</body>
</html>
