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

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/superadmin_deletion.php';

function ensureDeleteRequestRevertStorage($connect) {
    @mysqli_query($connect, "ALTER TABLE delete_requests MODIFY status ENUM('Pending','Approved','Rejected','Reverted') NOT NULL DEFAULT 'Pending'");
    @mysqli_query($connect, "CREATE TABLE IF NOT EXISTS delete_request_backups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id INT NOT NULL UNIQUE,
        target_type VARCHAR(50) NOT NULL,
        target_id INT NOT NULL,
        backup_data LONGTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        restored_at TIMESTAMP NULL DEFAULT NULL,
        INDEX idx_request_id (request_id),
        INDEX idx_target (target_type, target_id)
    )");
}

function fetchRowsByColumn($connect, $table, $column, $value) {
    $allowed = [
        'users' => true,
        'user_sessions' => true,
        'user_security_questions' => true,
        'user_addresses' => true,
        'login_logs' => true,
        'activity_logs' => true,
        'attendance_events' => true,
        'attendance_event_history' => true,
        'attendance_records' => true,
        'attendance_concerns' => true,
        'account_setup_tokens' => true,
        'admin_privileges' => true,
        'events' => true,
        'event_eligible_students' => true,
        'event_expected_students' => true,
        'event_registrations' => true,
        'organization_admin_assignments' => true,
        'organization_admin_requests' => true,
        'organization_memberships' => true,
        'organization_membership_consents' => true,
        'organization_otp_challenges' => true,
        'rfid_reader_assignments' => true,
        'student_enrollments' => true,
        'notifications' => true,
        'organization_audit_logs' => true,
    ];
    if (!isset($allowed[$table])) return [];

    $rows = [];
    $stmt = mysqli_prepare($connect, "SELECT * FROM `$table` WHERE `$column` = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $value);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && $row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    return $rows;
}

function createDeleteRequestBackup($connect, $reqRow) {
    $targetType = $reqRow['target_type'];
    $targetId = (int)$reqRow['target_id'];
    $backup = [];

    if ($targetType === 'account' || $targetType === 'registration') {
        $backup['users'] = fetchRowsByColumn($connect, 'users', 'id', $targetId);
        $backup['user_sessions'] = fetchRowsByColumn($connect, 'user_sessions', 'user_id', $targetId);
        $backup['user_security_questions'] = fetchRowsByColumn($connect, 'user_security_questions', 'user_id', $targetId);
        $backup['user_addresses'] = fetchRowsByColumn($connect, 'user_addresses', 'user_id', $targetId);
        $backup['account_setup_tokens'] = fetchRowsByColumn($connect, 'account_setup_tokens', 'user_id', $targetId);
        $backup['admin_privileges'] = fetchRowsByColumn($connect, 'admin_privileges', 'user_id', $targetId);
        $backup['student_enrollments'] = fetchRowsByColumn($connect, 'student_enrollments', 'user_id', $targetId);
        $backup['organization_admin_assignments'] = fetchRowsByColumn($connect, 'organization_admin_assignments', 'user_id', $targetId);
        $backup['organization_admin_requests'] = fetchRowsByColumn($connect, 'organization_admin_requests', 'user_id', $targetId);
        $backup['organization_memberships'] = fetchRowsByColumn($connect, 'organization_memberships', 'user_id', $targetId);
        $backup['organization_membership_consents'] = fetchRowsByColumn($connect, 'organization_membership_consents', 'user_id', $targetId);
        $backup['organization_otp_challenges'] = fetchRowsByColumn($connect, 'organization_otp_challenges', 'user_id', $targetId);
        $backup['event_eligible_students'] = fetchRowsByColumn($connect, 'event_eligible_students', 'user_id', $targetId);
        $backup['event_expected_students'] = fetchRowsByColumn($connect, 'event_expected_students', 'user_id', $targetId);
        $backup['event_registrations'] = fetchRowsByColumn($connect, 'event_registrations', 'user_id', $targetId);
        $backup['notifications'] = fetchRowsByColumn($connect, 'notifications', 'recipient_user_id', $targetId);
        if (empty($backup['notifications'])) {
            $backup['notifications'] = fetchRowsByColumn($connect, 'notifications', 'actor_user_id', $targetId);
        }
    } elseif ($targetType === 'login_log') {
        $backup['login_logs'] = fetchRowsByColumn($connect, 'login_logs', 'id', $targetId);
    } elseif ($targetType === 'activity_log') {
        $backup['activity_logs'] = fetchRowsByColumn($connect, 'activity_logs', 'id', $targetId);
    } elseif ($targetType === 'attendance_event') {
        $backup['attendance_events'] = fetchRowsByColumn($connect, 'attendance_events', 'id', $targetId);
        $backup['attendance_event_history'] = fetchRowsByColumn($connect, 'attendance_event_history', 'event_id', $targetId);
    } elseif ($targetType === 'attendance_record') {
        $backup['attendance_records'] = fetchRowsByColumn($connect, 'attendance_records', 'id', $targetId);
        $backup['attendance_concerns'] = fetchRowsByColumn($connect, 'attendance_concerns', 'record_id', $targetId);
    }

    $hasRows = false;
    foreach ($backup as $rows) {
        if (!empty($rows)) {
            $hasRows = true;
            break;
        }
    }
    if (!$hasRows) return false;

    $json = json_encode($backup);
    if ($json === false) return false;

    $stmt = mysqli_prepare($connect, "INSERT INTO delete_request_backups (request_id, target_type, target_id, backup_data) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE backup_data = VALUES(backup_data), target_type = VALUES(target_type), target_id = VALUES(target_id), restored_at = NULL");
    if (!$stmt) return false;
    $reqId = (int)$reqRow['id'];
    mysqli_stmt_bind_param($stmt, 'isis', $reqId, $targetType, $targetId, $json);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function insertBackupRow($connect, $table, $row) {
    if (empty($row)) return false;

    $columns = array_keys($row);
    $columnSql = '`' . implode('`, `', array_map(function($col) {
        return str_replace('`', '``', $col);
    }, $columns)) . '`';
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $stmt = mysqli_prepare($connect, "INSERT INTO `$table` ($columnSql) VALUES ($placeholders)");
    if (!$stmt) return false;

    $types = str_repeat('s', count($columns));
    $values = array_values($row);
    $refs = [];
    $refs[] = $types;
    foreach ($values as $i => $value) {
        $refs[] = &$values[$i];
    }
    call_user_func_array([$stmt, 'bind_param'], $refs);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function restoreDeleteRequestBackup($connect, $requestId) {
    $backupRow = null;
    $stmt = mysqli_prepare($connect, "SELECT backup_data FROM delete_request_backups WHERE request_id = ? AND restored_at IS NULL LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $requestId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) { $backupRow = $row; }
        mysqli_stmt_close($stmt);
    }
    if (!$backupRow) return false;

    $backup = json_decode($backupRow['backup_data'], true);
    if (!is_array($backup)) return false;

    mysqli_begin_transaction($connect);
    $order = ['users', 'user_addresses', 'user_security_questions', 'user_sessions', 'account_setup_tokens', 'admin_privileges', 'student_enrollments', 'organization_admin_assignments', 'organization_admin_requests', 'organization_memberships', 'organization_membership_consents', 'organization_otp_challenges', 'events', 'event_eligible_students', 'event_expected_students', 'event_registrations', 'rfid_reader_assignments', 'notifications', 'organization_audit_logs', 'login_logs', 'activity_logs', 'attendance_events', 'attendance_event_history', 'attendance_records', 'attendance_concerns'];
    foreach ($order as $table) {
        if (empty($backup[$table]) || !is_array($backup[$table])) continue;
        foreach ($backup[$table] as $row) {
            if (!insertBackupRow($connect, $table, $row)) {
                mysqli_rollback($connect);
                return false;
            }
        }
    }

    $stmt = mysqli_prepare($connect, "UPDATE delete_request_backups SET restored_at = NOW() WHERE request_id = ?");
    if (!$stmt) {
        mysqli_rollback($connect);
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $requestId);
    $okMark = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$okMark) {
        mysqli_rollback($connect);
        return false;
    }

    mysqli_commit($connect);
    return true;
}

if ($connect) {
    ensureDeleteRequestRevertStorage($connect);
    @mysqli_query($connect, "UPDATE delete_requests SET status = 'Pending', decided_by = NULL, decided_by_username = NULL, decided_at = NULL WHERE status = 'Reverted'");
}

/* Handle approve / reject / undo POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $connect && isset($_POST['request_id'])) {
    $reqId = (int)$_POST['request_id'];
    $reqAction = isset($_POST['action']) ? $_POST['action'] : '';
    $actorName = $_SESSION['auth_username'] ?? '';
    $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
    $isUndoAction = ($reqAction === 'undo' || $reqAction === 'revert');
    $decidedStatus = ($reqAction === 'approve') ? 'Approved' : (($reqAction === 'reject') ? 'Rejected' : ($isUndoAction ? 'Pending' : ''));
    $approvalReason = trim((string)($_POST['reason'] ?? ''));

    if ($reqAction === 'approve' && superAdminDeletionReasonError($approvalReason) !== null) {
        header('Location: DeleteRequest.php?decided=reason_required');
        exit();
    }
    if ($reqAction === 'approve' && !ensureSuperAdminDeletionTable($connect)) {
        header('Location: DeleteRequest.php?decided=approve_failed');
        exit();
    }

    if (($reqAction === 'approve' || $reqAction === 'reject' || $isUndoAction) && $reqId > 0) {
        $reqRow = null;
        $st = mysqli_prepare($connect, "SELECT id, requested_by, requested_by_username, target_type, target_id, target_label, reason, status, decided_at, CASE WHEN decided_at IS NOT NULL AND decided_at >= DATE_SUB(NOW(), INTERVAL 2 DAY) THEN 1 ELSE 0 END AS can_undo FROM delete_requests WHERE id = ? LIMIT 1");
        if ($st) {
            mysqli_stmt_bind_param($st, 'i', $reqId);
            mysqli_stmt_execute($st);
            $rr = mysqli_stmt_get_result($st);
            if ($rr && $tr = mysqli_fetch_assoc($rr)) { $reqRow = $tr; }
            mysqli_stmt_close($st);
        }

        $okAct = false;
        $statusUpdated = false;
        $deleteTransaction = false;
        if ($reqRow) {
            if ($reqAction === 'approve' && $reqRow['status'] === 'Pending'
                && !in_array($reqRow['target_type'], ['account', 'registration'], true)) {
                $deleteTransaction = mysqli_begin_transaction($connect);
            }
            if ($isUndoAction) {
                if ((int)($reqRow['can_undo'] ?? 0) === 1 && $reqRow['status'] === 'Approved') {
                    $okAct = restoreDeleteRequestBackup($connect, $reqId);
                } elseif ((int)($reqRow['can_undo'] ?? 0) === 1 && $reqRow['status'] === 'Rejected') {
                    $okAct = true;
                }
            } elseif ($reqAction === 'approve') {
                if ($reqRow['target_type'] === 'account' || $reqRow['target_type'] === 'registration') {
                    $tUserId = (int)$reqRow['target_id'];
                    if ($tUserId > 0 && $tUserId !== $userId
                        && !($reqRow['target_type'] === 'account' && $tUserId === (int)$reqRow['requested_by'])
                        && $reqRow['status'] === 'Pending' && mysqli_begin_transaction($connect)) {
                        $deleteTransaction = true;
                    }
                    if ($deleteTransaction && createDeleteRequestBackup($connect, $reqRow)) {
                        // Nullify references that are nullable/actor references
                        $nullify = [
                            ['events', 'created_by', $tUserId],
                            ['events', 'approved_by', $tUserId],
                            ['rfid_reader_assignments', 'assigned_by', $tUserId],
                            ['organization_admin_assignments', 'assigned_by', $tUserId],
                            ['organization_admin_requests', 'reviewed_by', $tUserId],
                            ['organization_memberships', 'verified_by', $tUserId],
                            ['student_enrollments', 'verified_by', $tUserId],
                            ['organization_audit_logs', 'actor_user_id', $tUserId],
                        ];
                        foreach ($nullify as $n) {
                            list($tbl, $col, $val) = $n;
                            $nstmt = @mysqli_prepare($connect, "UPDATE `$tbl` SET `$col` = NULL WHERE `$col` = ?");
                            if ($nstmt) {
                                mysqli_stmt_bind_param($nstmt, 'i', $val);
                                @mysqli_stmt_execute($nstmt);
                                mysqli_stmt_close($nstmt);
                            }
                        }
                        // Delete dependent records
                        $deleteOrder = [
                            ['notifications', 'recipient_user_id', $tUserId],
                            ['notifications', 'actor_user_id', $tUserId],
                            ['organization_otp_challenges', 'user_id', $tUserId],
                            ['organization_membership_consents', 'user_id', $tUserId],
                            ['organization_memberships', 'user_id', $tUserId],
                            ['organization_admin_requests', 'user_id', $tUserId],
                            ['organization_admin_assignments', 'user_id', $tUserId],
                            ['rfid_reader_assignments', 'assigned_by', $tUserId],
                            ['student_enrollments', 'user_id', $tUserId],
                            ['event_registrations', 'user_id', $tUserId],
                            ['event_expected_students', 'user_id', $tUserId],
                            ['event_eligible_students', 'user_id', $tUserId],
                            ['account_setup_tokens', 'user_id', $tUserId],
                            ['admin_privileges', 'user_id', $tUserId],
                            ['user_security_questions', 'user_id', $tUserId],
                            ['user_addresses', 'user_id', $tUserId],
                            ['user_sessions', 'user_id', $tUserId],
                        ];
                        foreach ($deleteOrder as $d) {
                            list($tbl, $col, $val) = $d;
                            $dst = @mysqli_prepare($connect, "DELETE FROM `$tbl` WHERE `$col` = ?");
                            if ($dst) {
                                mysqli_stmt_bind_param($dst, 'i', $val);
                                @mysqli_stmt_execute($dst);
                                mysqli_stmt_close($dst);
                            }
                        }
                        // Finally delete user
                        $stmt = mysqli_prepare($connect, "DELETE FROM users WHERE id = ?");
                        if (!$stmt) {
                            $okAct = false;
                        } else {
                            mysqli_stmt_bind_param($stmt, 'i', $tUserId);
                            $executed = mysqli_stmt_execute($stmt);
                            $okAct = $executed && mysqli_stmt_affected_rows($stmt) === 1;
                            mysqli_stmt_close($stmt);
                        }
                    }
                } elseif ($reqRow['target_type'] === 'attendance_event') {
                    if (!$deleteTransaction || !createDeleteRequestBackup($connect, $reqRow)) {
                        $okAct = false;
                    } else {
                        $tId = (int)$reqRow['target_id'];
                        if ($hist = mysqli_prepare($connect, "DELETE FROM attendance_event_history WHERE event_id = ?")) {
                            mysqli_stmt_bind_param($hist, 'i', $tId);
                            mysqli_stmt_execute($hist);
                            mysqli_stmt_close($hist);
                        }
                        if ($stmt = mysqli_prepare($connect, "DELETE FROM attendance_events WHERE id = ?")) {
                            mysqli_stmt_bind_param($stmt, 'i', $tId);
                            $okAct = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;
                            mysqli_stmt_close($stmt);
                        }
                    }
                } elseif ($reqRow['target_type'] === 'attendance_record') {
                    if (!$deleteTransaction || !createDeleteRequestBackup($connect, $reqRow)) {
                        $okAct = false;
                    } else {
                        $tId = (int)$reqRow['target_id'];
                        if ($concerns = mysqli_prepare($connect, "DELETE FROM attendance_concerns WHERE record_id = ?")) {
                            mysqli_stmt_bind_param($concerns, 'i', $tId);
                            mysqli_stmt_execute($concerns);
                            mysqli_stmt_close($concerns);
                        }
                        if ($stmt = mysqli_prepare($connect, "DELETE FROM attendance_records WHERE id = ?")) {
                            mysqli_stmt_bind_param($stmt, 'i', $tId);
                            $okAct = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;
                            mysqli_stmt_close($stmt);
                        }
                    }
                } elseif ($reqRow['target_type'] === 'login_log' || $reqRow['target_type'] === 'activity_log') {
                    if (!$deleteTransaction || !createDeleteRequestBackup($connect, $reqRow)) {
                        $okAct = false;
                    } else {
                        $tbl = $reqRow['target_type'] === 'login_log' ? 'login_logs' : 'activity_logs';
                        $tId = (int)$reqRow['target_id'];
                        $stmt = mysqli_prepare($connect, "DELETE FROM $tbl WHERE id = ?");
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, 'i', $tId);
                            $okAct = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
                            mysqli_stmt_close($stmt);
                        }
                    }
                }
            } else {
                $okAct = true;
            }

            $updateSql = $isUndoAction
                ? "UPDATE delete_requests SET status = ?, decided_by = NULL, decided_by_username = NULL, decided_at = NULL WHERE id = ?"
                : "UPDATE delete_requests SET status = ?, decided_by = ?, decided_by_username = ?, decided_at = NOW() WHERE id = ?";
            $stmt = mysqli_prepare($connect, $updateSql);
            if ($stmt) {
                if ($okAct) {
                    if ($isUndoAction) {
                        mysqli_stmt_bind_param($stmt, 'si', $decidedStatus, $reqId);
                    } else {
                        mysqli_stmt_bind_param($stmt, 'sisi', $decidedStatus, $userId, $actorName, $reqId);
                    }
                    $statusUpdated = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
                }
                mysqli_stmt_close($stmt);
            }
            if ($reqAction === 'approve' && $okAct && $statusUpdated) {
                $statusUpdated = recordSuperAdminDeletion($connect, $userId, (string)$actorName, (string)$reqRow['target_type'], (int)$reqRow['target_id'], (string)$reqRow['target_label'], $approvalReason);
            }
            if ($deleteTransaction) {
                if (!$okAct || !$statusUpdated || !mysqli_commit($connect)) {
                    mysqli_rollback($connect);
                    $okAct = false;
                    $statusUpdated = false;
                }
            }
            if ($reqAction === 'approve') {
                if (!($okAct && $statusUpdated && $reqRow['target_type'] === 'account')) {
                    logSystem($connect, $userId, $actorName, $actorRole, 'System',
                        $okAct && $statusUpdated
                            ? superAdminDeletionLogDescription('Approved deletion request for ' . $reqRow['target_label'] . ' (' . $reqRow['target_type'] . ')', $approvalReason)
                            : 'Failed to approve deletion request for ' . $reqRow['target_label'] . ' (' . $reqRow['target_type'] . ')',
                        $okAct && $statusUpdated ? 'Success' : 'Failed');
                }
                if ($okAct && $statusUpdated && $reqRow['target_type'] === 'account') {
                    logActivity($connect, $userId, $actorName, $actorRole, 'Account',
                        superAdminDeletionLogDescription('Approved delete request #' . $reqId . ' for account ' . $reqRow['target_label'] . '; account deleted.', $approvalReason), 'Success');
                }
            } elseif ($isUndoAction) {
                logSystem($connect, $userId, $actorName, $actorRole, 'System',
                    ($okAct && $statusUpdated ? 'Undid ' : 'Failed to undo ') . strtolower((string)$reqRow['status']) . ' deletion request for ' . $reqRow['target_label'] . ' (' . $reqRow['target_type'] . ')',
                    $okAct && $statusUpdated ? 'Success' : 'Failed');
            } else {
                logSystem($connect, $userId, $actorName, $actorRole, 'System',
                    ($okAct && $statusUpdated ? 'Rejected' : 'Failed to reject') . ' deletion request for ' . $reqRow['target_label'] . ' (' . $reqRow['target_type'] . ')',
                    $okAct && $statusUpdated ? 'Success' : 'Failed');
            }
        }
        if ($isUndoAction) {
            header('Location: DeleteRequest.php?decided=' . ($okAct && $statusUpdated ? 'undone' : 'undo_failed'));
        } else {
            header('Location: DeleteRequest.php?decided=' . ($reqAction === 'approve'
                ? ($okAct && $statusUpdated ? 'approved' : 'approve_failed')
                : ($okAct && $statusUpdated ? 'rejected' : 'reject_failed')));
        }
        exit();
    }
}

$requests = [];
$reqStats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];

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

    $res = mysqli_query($connect, "SELECT dr.id, dr.requested_by, dr.requested_by_username, dr.target_type, dr.target_id, dr.target_label, dr.reason, dr.status, dr.decided_by, dr.decided_by_username, dr.created_at, dr.decided_at, p.original_name AS proof_name, p.mime_type AS proof_mime,
        CASE WHEN drb.id IS NULL OR drb.restored_at IS NOT NULL THEN 0 ELSE 1 END AS can_revert,
        CASE WHEN dr.decided_at IS NOT NULL AND dr.decided_at >= DATE_SUB(NOW(), INTERVAL 2 DAY) THEN 1 ELSE 0 END AS can_undo,
        NULLIF(CONCAT_WS(' ', u.first_name, u.last_name), '') AS requester_name,
        u.user_id AS requester_public_user_id,
        COALESCE(tgt.user_id, tgtloginuser.user_id, tgtactuser.user_id) AS target_public_user_id
        FROM delete_requests dr
        LEFT JOIN users u ON u.id = dr.requested_by
        LEFT JOIN users tgt ON tgt.id = dr.target_id
        LEFT JOIN login_logs tgtlogin ON tgtlogin.id = dr.target_id AND dr.target_type = 'login_log'
        LEFT JOIN users tgtloginuser ON tgtloginuser.id = tgtlogin.user_id
        LEFT JOIN activity_logs tgtact ON tgtact.id = dr.target_id AND dr.target_type = 'activity_log'
        LEFT JOIN users tgtactuser ON tgtactuser.id = tgtact.user_id
        LEFT JOIN delete_request_backups drb ON drb.request_id = dr.id
        LEFT JOIN delete_request_proofs p ON p.request_id = dr.id
        ORDER BY FIELD(dr.status, 'Pending', 'Approved', 'Rejected', 'Reverted'), dr.created_at DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            if (($row['target_public_user_id'] ?? '') === '') {
                $targetId = '';
                if (preg_match('/@([A-Za-z0-9_.]+)/', $row['target_label'], $m)) {
                    $tu = mysqli_real_escape_string($connect, $m[1]);
                    $tq = @mysqli_query($connect, "SELECT user_id FROM users WHERE username = '$tu' LIMIT 1");
                    if ($tq && $tr = @mysqli_fetch_assoc($tq)) { $targetId = $tr['user_id']; }
                }
                $row['target_public_user_id'] = $targetId;
            }
            $requests[] = $row;
        }
    }

    foreach ($requests as $r) {
        $reqStats['total']++;
        $s = $r['status'];
        if (isset($reqStats[strtolower($s)])) { $reqStats[strtolower($s)]++; }
        if ($s === 'Pending') { $pendingDelete++; }
    }

    $pQ = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($pQ && $pR = mysqli_fetch_assoc($pQ)) {
        $pendingApprovals = (int)$pR['c'];
    }

    require_once __DIR__ . '/../../server/attendance_concerns.php';
    $pendingConcerns = countPendingAttendanceConcerns($connect);

    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Super Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

function statusClass($status) {
    if ($status === 'Approved') return 'pill-green';
    if ($status === 'Pending') return 'pill-amber';
    return 'pill-red';
}

function typeLabel($type) {
    $map = ['account' => 'Account', 'registration' => 'Registration', 'login_log' => 'Login Log', 'activity_log' => 'Activity Log', 'attendance_event' => 'Event Schedule', 'attendance_record' => 'Attendance Record'];
    return $map[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

function reqInitial($label) {
    $source = ($label !== '' ) ? $label : '?';
    return strtoupper(substr(trim($source), 0, 1));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Request | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/SuperAdmin/DeleteRequest.css?v=1.4">
    <link rel="stylesheet" href="../../css/shared/superadmin_deletion_reason.css?v=1">
    <link rel="stylesheet" href="../../css/shared/row-menu.css?v=1.0">
    <link rel="stylesheet" href="../../css/shared/notifications.css?v=1.2">
    <style>
        .toast-success.toast-failed { background: #fef2f2; border-color: #fecaca; border-left-color: #dc2626; }
        .toast-success.toast-failed .toast-icon { background: #dc2626; }
        .toast-success.toast-failed .toast-content strong,
        .toast-success.toast-failed .toast-content span,
        .toast-success.toast-failed .toast-close { color: #991b1b; }
    </style>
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
            <a href="Users_management.php" class="side-item">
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
            <a href="DeleteRequest.php" class="side-item active">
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
                <h3 class="topbar-title">Delete Request</h3>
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

            <?php if (isset($_GET['decided']) && in_array($_GET['decided'], ['approved', 'approve_failed', 'reason_required', 'rejected', 'reject_failed', 'undone', 'undo_failed'], true)): ?>
            <?php $decisionFailed = in_array($_GET['decided'], ['approve_failed', 'reason_required', 'reject_failed', 'undo_failed'], true); ?>
            <div class="toast-success<?php echo $decisionFailed ? ' toast-failed' : ''; ?>" id="toastDecided">
                <div class="toast-icon">
                    <?php if ($decisionFailed): ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><line x1="12" y1="7" x2="12" y2="13"></line><circle cx="12" cy="17" r="0.5" fill="currentColor" stroke="none"></circle></svg>
                    <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <?php endif; ?>
                </div>
                <div class="toast-content">
                    <strong>
                        <?php
                            if ($_GET['decided'] === 'approved') echo 'Deletion request approved';
                            elseif ($_GET['decided'] === 'reason_required') echo 'Deletion reason required';
                            elseif ($_GET['decided'] === 'approve_failed') echo 'Deletion could not be completed';
                            elseif ($_GET['decided'] === 'rejected') echo 'Deletion request rejected';
                            elseif ($_GET['decided'] === 'reject_failed') echo 'Rejection could not be completed';
                            elseif ($_GET['decided'] === 'undone') echo 'Decision undone';
                            else echo 'Undo unavailable';
                        ?>
                    </strong>
                    <span>
                        <?php
                            if ($_GET['decided'] === 'approved') echo 'The item has been removed and can be restored while a backup is available.';
                            elseif ($_GET['decided'] === 'reason_required') echo 'Explain the approval reason in at least 20 characters and three words.';
                            elseif ($_GET['decided'] === 'approve_failed') echo 'The deletion could not be confirmed. The request remains pending; review linked records before retrying.';
                            elseif ($_GET['decided'] === 'rejected') echo 'The item was kept and no deletion was performed.';
                            elseif ($_GET['decided'] === 'reject_failed') echo 'The request could not be updated. Please try again.';
                            elseif ($_GET['decided'] === 'undone') echo 'The request has been returned to pending review.';
                            else echo 'This decision can only be undone within 2 days, and approved deletions need an available backup.';
                        ?>
                    </span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastDecided').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <!-- Welcome -->
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">MANAGEMENT</span>
                    <h2 class="welcome-heading">
                        Delete <span class="gradient-text">Request</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Review deletion requests submitted by Admins. Approving permanently removes the item.
                    </p>
                </div>
            </section>

            <!-- Stats -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $reqStats['total']; ?></span>
                        <span class="stat-label">Total Requests</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-purple">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $reqStats['pending']; ?></span>
                        <span class="stat-label">Pending</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $reqStats['approved']; ?></span>
                        <span class="stat-label">Approved</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $reqStats['rejected']; ?></span>
                        <span class="stat-label">Rejected</span>
                    </div>
                </div>
            </section>

            <!-- Delete requests table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>Deletion Requests From Admins</h3>
                            <p>Review each request; approving will permanently delete the target item.</p>
                        </div>
                    </div>

                    <div class="users-toolbar">
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="request-filter" class="filter-select" aria-label="Filter requests by status">
                                <option value="All" selected>All Statuses (<?php echo $reqStats['total']; ?>)</option>
                                <option value="Pending">Pending (<?php echo $reqStats['pending']; ?>)</option>
                                <option value="Approved">Approved (<?php echo $reqStats['approved']; ?>)</option>
                                <option value="Rejected">Rejected (<?php echo $reqStats['rejected']; ?>)</option>
                            </select>
                        </div>

                        <div class="user-search">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="request-search" placeholder="Search requester ID" autocomplete="off" spellcheck="false" autocapitalize="off">
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="dash-table logs-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>Requested By</th>
                                    <th>Target</th>
                                    <th>Status</th>
                                    <th>Requested On</th>
                                    <th>Decided On</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($requests)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">No deletion requests have been submitted.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($requests as $r): ?>
                                        <?php
                                            $reqName = (($r['requester_name'] ?? '') !== '' ? $r['requester_name'] : $r['requested_by_username']);
                                            $viewPayload = [
                                                'id' => (int)$r['id'],
                                                'status' => (string)$r['status'],
                                                'typeLabel' => typeLabel($r['target_type']),
                                                'requesterId' => (string)($r['requester_public_user_id'] ?? ''),
                                                'requesterName' => (string)$reqName,
                                                'requesterUsername' => (string)($r['requested_by_username'] ?? ''),
                                                'targetName' => (string)$r['target_label'],
                                                'targetId' => (string)($r['target_public_user_id'] ?? ''),
                                                'reason' => (string)$r['reason'],
                                                'proofName' => (string)($r['proof_name'] ?? ''),
                                                'proofMime' => (string)($r['proof_mime'] ?? ''),
                                                'created' => (string)($r['created_at'] ?? ''),
                                                'decided' => (string)($r['decided_at'] ?? ''),
                                                'decidedBy' => (string)($r['decided_by_username'] ?? ''),
                                            ];
                                        ?>
                                        <tr data-status="<?php echo htmlspecialchars($r['status']); ?>"
                                            data-label="<?php echo htmlspecialchars(strtolower($r['target_label'])); ?>"
                                            data-type="<?php echo htmlspecialchars(strtolower(typeLabel($r['target_type']))); ?>"
                                            data-requester-id="<?php echo htmlspecialchars(strtolower(($r['requester_public_user_id'] ?? '') !== '' ? $r['requester_public_user_id'] : '')); ?>"
                                            data-request="<?php echo htmlspecialchars(json_encode($viewPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>">
                                            <td><?php echo ($r['requester_public_user_id'] ?? '') !== '' ? htmlspecialchars($r['requester_public_user_id']) : '&mdash;'; ?></td>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm avatar-requester"><?php echo htmlspecialchars(reqInitial($reqName)); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars($reqName); ?></span>
                                                        <span class="user-username">@<?php echo htmlspecialchars($r['requested_by_username'] ?? 'unknown'); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm"><?php echo htmlspecialchars(reqInitial($r['target_label'])); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars($r['target_label']); ?><span class="req-type-pill"><?php echo htmlspecialchars(typeLabel($r['target_type'])); ?></span></span>
                                                        <span class="user-role"><?php echo ($r['target_public_user_id'] ?? '') !== '' ? htmlspecialchars($r['target_public_user_id']) : '&mdash;'; ?></span>
                                                        <?php if (trim((string)$r['reason']) !== ''): ?>
                                                        <span class="req-reason" title="<?php echo htmlspecialchars($r['reason']); ?>">&ldquo;<?php echo htmlspecialchars($r['reason']); ?>&rdquo;</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="status-pill <?php echo statusClass($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                                            <td><span class="dt-top"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></span><span class="dt-sub"><?php echo date('g:i A', strtotime($r['created_at'])); ?></span></td>
                                            <td><?php if ($r['decided_at'] !== null): ?><span class="dt-top"><?php echo date('M j, Y', strtotime($r['decided_at'])); ?></span><span class="dt-sub"><?php echo date('g:i A', strtotime($r['decided_at'])); ?></span><?php else: ?>&mdash;<?php endif; ?></td>
                                            <td class="text-center">
                                                <div class="row-actions">
                                                    <div class="row-menu">
                                                        <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                                        </button>
                                                        <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openDrViewModal(getMenuRow(this))">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                Review
                                                            </button>
                                                            <?php if ($r['status'] === 'Pending'): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openDrApproveModal(<?php echo (int)$r['id']; ?>, '<?php echo htmlspecialchars(addslashes($r['target_label'])); ?>', '<?php echo htmlspecialchars(addslashes($r['requested_by_username'])); ?>', '<?php echo htmlspecialchars(addslashes($r['reason'])); ?>', <?php echo !empty($r['proof_name']) ? 'true' : 'false'; ?>)">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                                                Approve Deletion
                                                            </button>
                                                            <div class="row-menu-sep" aria-hidden="true"></div>
                                                            <button type="button" class="row-menu-item row-menu-item-danger" role="menuitem" onclick="openDrRejectModal(<?php echo (int)$r['id']; ?>, '<?php echo htmlspecialchars(addslashes($r['target_label'])); ?>', '<?php echo htmlspecialchars(addslashes($r['requested_by_username'])); ?>', '<?php echo htmlspecialchars(addslashes($r['reason'])); ?>', <?php echo !empty($r['proof_name']) ? 'true' : 'false'; ?>)">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                                Reject
                                                            </button>
                                                            <?php elseif ($r['status'] === 'Approved' && (int)($r['can_undo'] ?? 0) === 1 && (int)($r['can_revert'] ?? 0) === 1): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openDrUndoModal(<?php echo (int)$r['id']; ?>, '<?php echo htmlspecialchars(addslashes($r['target_label'])); ?>', '<?php echo htmlspecialchars(addslashes($r['requested_by_username'])); ?>', 'approved')">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v6h6"></path><path d="M21 17a9 9 0 0 0-15-6.7L3 13"></path></svg>
                                                                Undo Approval
                                                            </button>
                                                            <?php elseif ($r['status'] === 'Rejected' && (int)($r['can_undo'] ?? 0) === 1): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openDrUndoModal(<?php echo (int)$r['id']; ?>, '<?php echo htmlspecialchars(addslashes($r['target_label'])); ?>', '<?php echo htmlspecialchars(addslashes($r['requested_by_username'])); ?>', 'rejected')">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7v6h6"></path><path d="M21 17a9 9 0 0 0-15-6.7L3 13"></path></svg>
                                                                Undo Rejection
                                                            </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="no-filter-match" style="display:none;">
                                        <td colspan="7" class="empty-state">No requests found for this filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination" id="requests-pagination"></div>
                </div>
            </section>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <!-- REVIEW DELETE REQUEST MODAL -->
    <div class="confirm-overlay" id="view-dr-modal" aria-hidden="true">
        <div class="confirm-card view-card" role="dialog" aria-modal="true" aria-labelledby="dr-view-title">
            <div class="view-header">
                <h3 class="view-title" id="dr-view-title">Review Delete Request</h3>
            </div>
            <div class="view-body">
                <div class="view-body-cols">
                    <div class="view-section">
                        <h4 class="view-section-title">Target</h4>
                        <div class="view-col-fields">
                            <div class="view-field">
                                <span class="view-label">Item</span>
                                <span class="view-value" id="dr-view-target"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Type</span>
                                <span class="view-value"><span class="view-badge" id="dr-view-type"></span></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">User ID</span>
                                <span class="view-value" id="dr-view-target-id"></span>
                            </div>
                            <div class="view-field view-field-reason">
                                <span class="view-label">Reason</span>
                                <span class="view-value" id="dr-view-reason"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Proof</span>
                                <span class="view-value" id="dr-view-proof-empty">No proof attached</span>
                                <div class="view-value" id="dr-view-proof-wrap" hidden>
                                    <a id="dr-view-proof" href="#" target="_blank" rel="noopener noreferrer">Open proof</a>
                                    <div class="proof-thumb-wrap" style="margin-top:10px;">
                                        <img id="dr-view-proof-thumb" src="" alt="Proof image" style="max-width:100%; max-height:200px; border-radius:8px; border:1px solid #e5e7eb; cursor:zoom-in; display:none;" data-full="" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="view-section">
                        <h4 class="view-section-title">Request</h4>
                        <div class="view-col-fields">
                            <div class="view-field">
                                <span class="view-label">Requested By</span>
                                <span class="view-value" id="dr-view-requester"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Requester ID</span>
                                <span class="view-value" id="dr-view-requester-id"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Requested On</span>
                                <span class="view-value" id="dr-view-created"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Status</span>
                                <span class="view-value"><span class="view-badge" id="dr-view-status"></span></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Decided By</span>
                                <span class="view-value" id="dr-view-decided-by"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Decided On</span>
                                <span class="view-value" id="dr-view-decided"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-ok" id="dr-view-approve" hidden>Approve Deletion</button>
                <button type="button" class="confirm-btn confirm-cancel" id="dr-view-close">Cancel</button>
            </div>
        </div>
    </div>

    <!-- UNDO DECISION CONFIRM MODAL -->
    <div class="confirm-overlay" id="revert-dr-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon revert-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 7v6h6"></path>
                    <path d="M21 17a9 9 0 0 0-15-6.7L3 13"></path>
                </svg>
            </div>
            <h3 class="confirm-title">Undo Decision</h3>
            <p class="confirm-text"><span id="dr-revert-copy">Undoing this decision will return</span> <strong id="dr-revert-name"></strong> to pending review.</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="dr-revert-cancel">Cancel</button>
                <form method="POST" action="DeleteRequest.php" id="dr-revert-form" style="display:inline;">
                    <input type="hidden" name="request_id" id="dr-revert-target" value="">
                    <input type="hidden" name="action" value="undo">
                    <button type="button" class="confirm-btn confirm-ok" onclick="requirePassword('dr-revert-form')">Undo</button>
                </form>
            </div>
        </div>
    </div>

    <!-- APPROVE DELETE CONFIRM MODAL -->
    <div class="confirm-overlay" id="approve-dr-modal" aria-hidden="true">
        <div class="confirm-card superadmin-delete-card" role="dialog" aria-modal="true">
            <div class="confirm-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <h3 class="confirm-title">Approve Deletion Request</h3>
            <p class="confirm-text">Approving will permanently delete <strong id="dr-approve-name"></strong> (requested by <span id="dr-approve-user"></span>). This action cannot be undone.</p>
            <div class="dr-reason-note" id="dr-approve-reason" style="display:none;"><span class="dr-reason-label">Requested reason</span><span id="dr-approve-reason-text" class="dr-reason-text"></span></div>
            <?php $reasonInputId = 'approve-deletion-reason'; $reasonFormId = 'dr-approve-form'; include __DIR__ . '/../shared/superadmin_deletion_reason_field.php'; ?>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="dr-approve-cancel">Cancel</button>
                <form method="POST" action="DeleteRequest.php" id="dr-approve-form" style="display:inline;">
                    <input type="hidden" name="request_id" id="dr-approve-target" value="">
                    <input type="hidden" name="action" value="approve">
                    <button type="button" class="confirm-btn confirm-ok" onclick="confirmSuperAdminDeletion('dr-approve-form', true)">Approve Deletion</button>
                </form>
            </div>
        </div>
    </div>

    <!-- REJECT DELETE CONFIRM MODAL -->
    <div class="confirm-overlay" id="reject-dr-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
            </div>
            <h3 class="confirm-title">Reject Deletion Request</h3>
            <p class="confirm-text">Rejecting will keep <strong id="dr-reject-name"></strong> (requested by <span id="dr-reject-user"></span>) and no deletion will be performed.</p>
            <div class="dr-reason-note" id="dr-reject-reason" style="display:none;"><span class="dr-reason-label">Requested reason</span><span id="dr-reject-reason-text" class="dr-reason-text"></span></div>
            <a id="dr-reject-proof" class="dr-proof-link" href="#" target="_blank" rel="noopener noreferrer" hidden>View attached proof</a>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="dr-reject-cancel">Cancel</button>
                <form method="POST" action="DeleteRequest.php" id="dr-reject-form" style="display:inline;">
                    <input type="hidden" name="request_id" id="dr-reject-target" value="">
                    <input type="hidden" name="action" value="reject">
                    <button type="button" class="confirm-btn confirm-reject" onclick="requirePassword('dr-reject-form')">Reject</button>
                </form>
            </div>
        </div>
    </div>

    <script src="../../javascript/shared/notifications.js?v=1.2"></script>
    <script src="../../javascript/SuperAdmin/DeleteRequest.js?v=1.12.1"></script>
    <script src="../../javascript/shared_row_menu.js?v=1.0"></script>
    <script src="../../javascript/shared_password_confirm.js?v=4"></script>
    <script src="../../javascript/shared/deletion_reason.js?v=1.0"></script>
    <script src="../../javascript/shared/superadmin_deletion_reason.js?v=1"></script>
</body>
</html>
