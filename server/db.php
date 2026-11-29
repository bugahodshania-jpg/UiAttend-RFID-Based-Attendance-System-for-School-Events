<?php
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/organization_access.php';
require_once __DIR__ . '/activity.php';
require_once __DIR__ . '/email_validation.php';

$host = getenv('UIATTEND_DB_HOST') ?: '127.0.0.1';
$user = getenv('UIATTEND_DB_USER') ?: 'root';
$pass = getenv('UIATTEND_DB_PASSWORD') ?: '';
$db   = getenv('UIATTEND_DB_NAME') ?: 'uiattend_event_db';

$organizationMigrationLock=__DIR__.'/.organization_migration_lock';
if(PHP_SAPI!=='cli'&&is_file($organizationMigrationLock)&&trim((string)file_get_contents($organizationMigrationLock))===$db){
    http_response_code(503);header('Retry-After: 60');header('Content-Type: text/plain; charset=utf-8');
    exit('UiAttend is completing a database upgrade. Please try again shortly.');
}

$connect = null;

$prevReport = error_reporting();
error_reporting($prevReport & ~(E_WARNING | E_NOTICE));
$prevThrows = class_exists('mysqli_sql_exception', false) && (error_reporting() & E_ERROR);
if (function_exists('mysqli_report')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}

$connect = @mysqli_connect($host, $user, $pass, $db, (int)(getenv('UIATTEND_DB_PORT') ?: 3306));
error_reporting($prevReport);

if (!function_exists('isOpenMysqli')) {
    function isOpenMysqli($connect) {
        if (!($connect instanceof mysqli)) {
            return false;
        }
        try {
            return (int)$connect->thread_id > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!$connect) {
    $connect = null;
    return;
}

mysqli_query($connect, "SET time_zone = '+08:00'");

@mysqli_set_charset($connect, 'utf8mb4');

$migrationFlagFile = __DIR__ . '/.db_migrated';
$migrationsNeeded = !file_exists($migrationFlagFile);

if ($migrationsNeeded) {
try {
    $colRes = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE 'approval_status'");
    if ($colRes && @mysqli_num_rows($colRes) === 0) {
        @mysqli_query($connect, "ALTER TABLE users ADD COLUMN approval_status ENUM('Pending','Approved','Rejected') NULL DEFAULT 'Pending'");
        @mysqli_query($connect, "UPDATE users SET approval_status = 'Approved' WHERE approval_status IS NULL OR approval_status = ''");
    }
    if (is_resource($colRes) || (is_object($colRes) && $colRes instanceof mysqli_result)) {
        @mysqli_free_result($colRes);
    }
} catch (Throwable $e) {
}

try {
    $dobRes = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE 'date_of_birth'");
    $dobType = '';
    if ($dobRes && @mysqli_num_rows($dobRes) > 0) {
        $dobRow = @mysqli_fetch_assoc($dobRes);
        $dobType = strtoupper($dobRow['Type'] ?? '');
    }
    if (is_resource($dobRes) || (is_object($dobRes) && $dobRes instanceof mysqli_result)) {
        @mysqli_free_result($dobRes);
    }
    if ($dobType !== 'DATE') {
        @mysqli_query($connect, "ALTER TABLE users MODIFY COLUMN date_of_birth DATE NULL DEFAULT NULL");
    }

    $ageRes = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE 'age'");
    $ageType = '';
    if ($ageRes && @mysqli_num_rows($ageRes) > 0) {
        $ageRow = @mysqli_fetch_assoc($ageRes);
        $ageType = strtoupper($ageRow['Type'] ?? '');
    }
    if (is_resource($ageRes) || (is_object($ageRes) && $ageRes instanceof mysqli_result)) {
        @mysqli_free_result($ageRes);
    }
    if (stripos($ageType, 'INT') === false) {
        @mysqli_query($connect, "ALTER TABLE users MODIFY COLUMN age INT NULL DEFAULT NULL");
    }

    $sexRes = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE 'sex'");
    $sexType = '';
    if ($sexRes && @mysqli_num_rows($sexRes) > 0) {
        $sexRow = @mysqli_fetch_assoc($sexRes);
        $sexType = strtoupper($sexRow['Type'] ?? '');
    }
    if (is_resource($sexRes) || (is_object($sexRes) && $sexRes instanceof mysqli_result)) {
        @mysqli_free_result($sexRes);
    }
    if (stripos($sexType, 'ENUM') === false) {
        @mysqli_query($connect, "ALTER TABLE users MODIFY COLUMN sex ENUM('Male', 'Female') NULL DEFAULT NULL");
    }
} catch (Throwable $e) {
}

try {
    $blockedColRes = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE 'is_blocked'");
    if ($blockedColRes && @mysqli_num_rows($blockedColRes) === 0) {
        @mysqli_query($connect, "ALTER TABLE users ADD COLUMN is_blocked TINYINT(1) NOT NULL DEFAULT 1");
        @mysqli_query($connect, "UPDATE users SET is_blocked = 1 WHERE approval_status = 'Pending'");
    }
    if (is_resource($blockedColRes) || (is_object($blockedColRes) && $blockedColRes instanceof mysqli_result)) {
        @mysqli_free_result($blockedColRes);
    }
} catch (Throwable $e) {
}

try {
    $logTblCheck = @mysqli_query($connect, "SHOW TABLES LIKE 'login_logs'");
    $logTblExists = $logTblCheck && @mysqli_num_rows($logTblCheck) > 0;
    if (is_resource($logTblCheck) || (is_object($logTblCheck) && $logTblCheck instanceof mysqli_result)) {
        @mysqli_free_result($logTblCheck);
    }
    if (!$logTblExists) {
        @mysqli_query($connect, "CREATE TABLE IF NOT EXISTS login_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            username VARCHAR(100) NULL,
            login_status ENUM('Success','Failed','Blocked','Locked','Rejected') NOT NULL DEFAULT 'Success',
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45) NULL,
            device VARCHAR(100) NULL,
            browser VARCHAR(100) NULL,
            os VARCHAR(100) NULL,
            user_agent TEXT NULL,
            INDEX idx_user_id (user_id),
            INDEX idx_login_time (login_time)
        )");
    }
} catch (Throwable $e) {
}

try {
    $actTblCheck = @mysqli_query($connect, "SHOW TABLES LIKE 'activity_logs'");
    $actTblExists = $actTblCheck && @mysqli_num_rows($actTblCheck) > 0;
    if (is_resource($actTblCheck) || (is_object($actTblCheck) && $actTblCheck instanceof mysqli_result)) {
        @mysqli_free_result($actTblCheck);
    }
    if (!$actTblExists) {
        @mysqli_query($connect, "CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            username VARCHAR(100) NULL,
            role VARCHAR(30) NULL,
            activity_type VARCHAR(50) NOT NULL,
            description VARCHAR(255) NULL,
            activity_status ENUM('Success','Failed') NOT NULL DEFAULT 'Success',
            ip_address VARCHAR(45) NULL,
            device VARCHAR(100) NULL,
            browser VARCHAR(100) NULL,
            os VARCHAR(100) NULL,
            user_agent TEXT NULL,
            activity_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_activity_time (activity_time)
        )");
    }
} catch (Throwable $e) {
}

try {
    $drTblCheck = @mysqli_query($connect, "SHOW TABLES LIKE 'delete_requests'");
    $drTblExists = $drTblCheck && @mysqli_num_rows($drTblCheck) > 0;
    if (is_resource($drTblCheck) || (is_object($drTblCheck) && $drTblCheck instanceof mysqli_result)) {
        @mysqli_free_result($drTblCheck);
    }
    if (!$drTblExists) {
        @mysqli_query($connect, "CREATE TABLE IF NOT EXISTS delete_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            requested_by INT NOT NULL,
            requested_by_username VARCHAR(100) NOT NULL,
            target_type ENUM('account','registration','login_log','activity_log') NOT NULL,
            target_id INT NOT NULL,
            target_label VARCHAR(255) NOT NULL,
            reason VARCHAR(255) NOT NULL DEFAULT '',
            status ENUM('Pending','Approved','Rejected','Reverted') NOT NULL DEFAULT 'Pending',
            decided_by INT NULL,
            decided_by_username VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            decided_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_requested_by (requested_by),
            INDEX idx_status (status),
            INDEX idx_target_type (target_type)
        )");
    }
} catch (Throwable $e) {
}

try {
    $statusColRes = @mysqli_query($connect, "SHOW COLUMNS FROM delete_requests LIKE 'status'");
    $statusType = '';
    if ($statusColRes && @mysqli_num_rows($statusColRes) > 0) {
        $statusRow = @mysqli_fetch_assoc($statusColRes);
        $statusType = $statusRow['Type'] ?? '';
    }
    if (is_resource($statusColRes) || (is_object($statusColRes) && $statusColRes instanceof mysqli_result)) {
        @mysqli_free_result($statusColRes);
    }
    if ($statusType !== '' && stripos($statusType, "'Reverted'") === false) {
        @mysqli_query($connect, "ALTER TABLE delete_requests MODIFY status ENUM('Pending','Approved','Rejected','Reverted') NOT NULL DEFAULT 'Pending'");
    }
    @mysqli_query($connect, "ALTER TABLE delete_requests MODIFY target_type VARCHAR(50) NOT NULL");
} catch (Throwable $e) {
}

try {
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
} catch (Throwable $e) {
}

try {
    @mysqli_query($connect, "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        recipient_user_id INT NOT NULL,
        actor_user_id INT NULL,
        type VARCHAR(50) NOT NULL,
        title VARCHAR(255) NOT NULL,
        message VARCHAR(500) NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_notifications_recipient (recipient_user_id, is_read, created_at),
        INDEX idx_notifications_type_actor (type, actor_user_id, created_at)
    )");
} catch (Throwable $e) {
}

try {
    @mysqli_query($connect, "CREATE TABLE IF NOT EXISTS admin_privileges (
        user_id INT NOT NULL PRIMARY KEY,
        can_approve_registration TINYINT(1) NOT NULL DEFAULT 0,
        can_edit_user TINYINT(1) NOT NULL DEFAULT 0,
        can_block_user TINYINT(1) NOT NULL DEFAULT 0,
        can_request_deletion TINYINT(1) NOT NULL DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_admin_privileges_user (user_id)
    )");
} catch (Throwable $e) {
}

try {
    $apColRes = @mysqli_query($connect, "SHOW COLUMNS FROM admin_privileges LIKE 'can_approve_registration'");
    $apNeedsAlter = false;
    if ($apColRes && @mysqli_num_rows($apColRes) > 0) {
        $apRow = @mysqli_fetch_assoc($apColRes);
        $apType = strtoupper($apRow['Type'] ?? '');
        if (stripos($apType, 'TINYINT') === false) {
            $apNeedsAlter = true;
        }
    } else {
        $apNeedsAlter = true;
    }
    if (is_resource($apColRes) || (is_object($apColRes) && $apColRes instanceof mysqli_result)) {
        @mysqli_free_result($apColRes);
    }
    if ($apNeedsAlter) {
        @mysqli_query($connect, "ALTER TABLE admin_privileges
            MODIFY can_approve_registration TINYINT(1) NOT NULL DEFAULT 0,
            MODIFY can_edit_user TINYINT(1) NOT NULL DEFAULT 0,
            MODIFY can_block_user TINYINT(1) NOT NULL DEFAULT 0,
            MODIFY can_request_deletion TINYINT(1) NOT NULL DEFAULT 0");
    }
} catch (Throwable $e) {
}

try {
    $requestDeleteColRes = @mysqli_query($connect, "SHOW COLUMNS FROM admin_privileges LIKE 'can_request_deletion'");
    $hasRequestDeletion = $requestDeleteColRes && @mysqli_num_rows($requestDeleteColRes) > 0;
    if (is_resource($requestDeleteColRes) || (is_object($requestDeleteColRes) && $requestDeleteColRes instanceof mysqli_result)) {
        @mysqli_free_result($requestDeleteColRes);
    }
    if (!$hasRequestDeletion) {
        @mysqli_query($connect, "ALTER TABLE admin_privileges ADD COLUMN can_request_deletion TINYINT(1) NOT NULL DEFAULT 0 AFTER can_block_user");
        @mysqli_query($connect, "UPDATE admin_privileges SET can_request_deletion = LEAST(COALESCE(can_delete_user, 0), COALESCE(can_delete_logs, 0))");
    }
} catch (Throwable $e) {
}

try {
    $roleColRes = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE 'role'");
    if (is_resource($roleColRes) || (is_object($roleColRes) && $roleColRes instanceof mysqli_result)) {
        @mysqli_free_result($roleColRes);
    }
} catch (Throwable $e) {
}

try {
    $reasonColRes = @mysqli_query($connect, "SHOW COLUMNS FROM delete_requests LIKE 'reason'");
    $hasReason = $reasonColRes && @mysqli_num_rows($reasonColRes) > 0;
    if (is_resource($reasonColRes) || (is_object($reasonColRes) && $reasonColRes instanceof mysqli_result)) {
        @mysqli_free_result($reasonColRes);
    }
    if (!$hasReason) {
        @mysqli_query($connect, "ALTER TABLE delete_requests ADD COLUMN reason VARCHAR(255) NOT NULL DEFAULT '' AFTER target_label");
    }
} catch (Throwable $e) {
}

@file_put_contents($migrationFlagFile, date('Y-m-d H:i:s'));
} // end migrations block

$userIdSeqFlag = __DIR__ . '/.user_id_seq_2026';
if (!file_exists($userIdSeqFlag) && $connect) {
    if (normalizeExistingPublicUserIds($connect)) {
        @file_put_contents($userIdSeqFlag, date('Y-m-d H:i:s'));
    }
}

if ($connect) {
    ensureRejectedRegistrationsTable($connect);
    migrateRejectedUsersToArchive($connect);
    ensurePublicUserIdCounter($connect);
    ensureSuperAdminActiveColumn($connect);
}

function publicUserIdYear() {
    return 2026;
}

function formatPublicUserId($sequence, $year = null) {
    $year = $year !== null ? (int)$year : publicUserIdYear();
    return sprintf('%04d-%04d', $year, max(1, (int)$sequence));
}

function publicUserIdForDisplay($userId, $approvalStatus = '') {
    if ((string)$approvalStatus === 'Rejected') {
        return '';
    }
    $userId = (string)$userId;
    if (preg_match('/^(0000|9999)-\d{4}$/', $userId)) {
        return '';
    }
    return $userId;
}

function formerPublicUserIdForArchive($userId) {
    $userId = trim((string)$userId);
    if ($userId === '' || preg_match('/^(0000|9999)-\d{4}$/', $userId)) {
        return null;
    }
    if (preg_match('/^\d{4}-\d{4}$/', $userId)) {
        return $userId;
    }
    return null;
}

function maxExistingPublicUserSeq($connect, $year = null) {
    $year = $year !== null ? (int)$year : publicUserIdYear();
    $maxSeq = 0;
    if (!$connect) {
        return $maxSeq;
    }

    $prefix = sprintf('%04d-', $year);
    $sql = "SELECT user_id FROM users WHERE user_id LIKE CONCAT(?, '%')";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 's', $prefix);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res) {
            while ($row = @mysqli_fetch_assoc($res)) {
                $id = (string)($row['user_id'] ?? '');
                if (preg_match('/^' . preg_quote($prefix, '/') . '(\d{4})$/', $id, $m)) {
                    $seq = (int)$m[1];
                    if ($seq > $maxSeq) {
                        $maxSeq = $seq;
                    }
                }
            }
        }
        @mysqli_stmt_close($stmt);
    }

    return $maxSeq;
}

function occupiedPublicUserSequences($connect, $year = null) {
    $year = $year !== null ? (int)$year : publicUserIdYear();
    $occupied = [];
    if (!$connect) {
        return $occupied;
    }

    $prefix = sprintf('%04d-', $year);
    $sql = "SELECT user_id FROM users
            WHERE user_id LIKE CONCAT(?, '%')
              AND (approval_status IS NULL OR approval_status <> 'Rejected')";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 's', $prefix);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res) {
            while ($row = @mysqli_fetch_assoc($res)) {
                $id = (string)($row['user_id'] ?? '');
                if (preg_match('/^' . preg_quote($prefix, '/') . '(\d{4})$/', $id, $m)) {
                    $occupied[(int)$m[1]] = true;
                }
            }
        }
        @mysqli_stmt_close($stmt);
    }

    return $occupied;
}

function firstFreePublicUserSeq($connect, $year = null) {
    $year = $year !== null ? (int)$year : publicUserIdYear();
    $occupied = occupiedPublicUserSequences($connect, $year);
    $seq = 1;
    while (isset($occupied[$seq]) && $seq < 10000) {
        $seq++;
    }
    return $seq;
}

function nextPublicUserId($connect, $year = null) {
    $year = $year !== null ? (int)$year : publicUserIdYear();
    return formatPublicUserId(firstFreePublicUserSeq($connect, $year), $year);
}

function ensureRejectedRegistrationsTable($connect) {
    if (!$connect) {
        return false;
    }

    return (bool)@mysqli_query($connect, "CREATE TABLE IF NOT EXISTS rejected_registrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        former_user_pk INT NULL,
        former_user_id VARCHAR(9) NULL,
        first_name VARCHAR(50) NOT NULL,
        middle_name VARCHAR(50) NULL,
        last_name VARCHAR(50) NOT NULL,
        extension_name VARCHAR(10) NULL,
        date_of_birth DATE NULL,
        age INT NULL,
        sex VARCHAR(10) NULL,
        username VARCHAR(30) NOT NULL,
        email VARCHAR(100) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(30) NOT NULL DEFAULT 'User',
        street VARCHAR(100) NULL,
        barangay VARCHAR(50) NULL,
        city_municipality VARCHAR(50) NULL,
        province VARCHAR(50) NULL,
        country VARCHAR(50) NULL,
        zip_code VARCHAR(10) NULL,
        q1 VARCHAR(255) NULL,
        a1 VARCHAR(255) NULL,
        q2 VARCHAR(255) NULL,
        a2 VARCHAR(255) NULL,
        q3 VARCHAR(255) NULL,
        a3 VARCHAR(255) NULL,
        originally_created_at DATETIME NULL,
        rejected_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_rejected_username (username),
        UNIQUE KEY uq_rejected_email (email),
        INDEX idx_rejected_at (rejected_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function fetchRejectedRegistrations($connect) {
    $rows = [];
    if (!$connect) {
        return $rows;
    }
    ensureRejectedRegistrationsTable($connect);
    $res = @mysqli_query($connect, "SELECT id, former_user_id AS user_id, first_name, middle_name, last_name, extension_name,
            username, email, role, 1 AS is_active, 'Rejected' AS approval_status, date_of_birth, age, sex,
            originally_created_at AS created_at,
            TRIM(BOTH ', ' FROM CONCAT_WS(', ', NULLIF(street,''), NULLIF(barangay,''), NULLIF(city_municipality,''), NULLIF(province,''), NULLIF(country,''), NULLIF(zip_code,''))) AS address
        FROM rejected_registrations
        ORDER BY rejected_at DESC");
    if (!$res) {
        return $rows;
    }
    while ($row = @mysqli_fetch_assoc($res)) {
        $row['approval_status'] = 'Rejected';
        $row['user_id'] = '';
        $rows[] = $row;
    }
    @mysqli_free_result($res);
    return $rows;
}

function usernameOrEmailIsTaken($connect, $username, $email, $excludeUserId = 0, $excludeRejectedId = 0) {
    if (!$connect) {
        return false;
    }
    $excludeUserId = (int)$excludeUserId;
    $excludeRejectedId = (int)$excludeRejectedId;
    $sqlUser = "SELECT 1 FROM users WHERE (username = ? OR email = ?)" . ($excludeUserId > 0 ? " AND id <> ?" : "") . " LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sqlUser)) {
        if ($excludeUserId > 0) {
            @mysqli_stmt_bind_param($stmt, 'ssi', $username, $email, $excludeUserId);
        } else {
            @mysqli_stmt_bind_param($stmt, 'ss', $username, $email);
        }
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $taken = $res && @mysqli_fetch_row($res);
        @mysqli_stmt_close($stmt);
        if ($taken) {
            return true;
        }
    }
    $sqlRejected = "SELECT 1 FROM rejected_registrations WHERE (username = ? OR email = ?)" . ($excludeRejectedId > 0 ? " AND id <> ?" : "") . " LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sqlRejected)) {
        if ($excludeRejectedId > 0) {
            @mysqli_stmt_bind_param($stmt, 'ssi', $username, $email, $excludeRejectedId);
        } else {
            @mysqli_stmt_bind_param($stmt, 'ss', $username, $email);
        }
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $taken = $res && @mysqli_fetch_row($res);
        @mysqli_stmt_close($stmt);
        if ($taken) {
            return true;
        }
    }
    return false;
}

function usernameExistsAnywhere($connect, $username) {
    return usernameOrEmailIsTaken($connect, $username, "\0__no_email__", 0, 0);
}

function emailExistsAnywhere($connect, $email) {
    return usernameOrEmailIsTaken($connect, "\0__no_user__", $email, 0, 0);
}

function fetchRejectedRegistrationById($connect, $rejectedId) {
    $rejectedId = (int)$rejectedId;
    if (!$connect || $rejectedId <= 0) {
        return null;
    }
    ensureRejectedRegistrationsTable($connect);
    $stmt = @mysqli_prepare($connect, "SELECT * FROM rejected_registrations WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return null;
    }
    @mysqli_stmt_bind_param($stmt, 'i', $rejectedId);
    @mysqli_stmt_execute($stmt);
    $res = @mysqli_stmt_get_result($stmt);
    $row = $res ? @mysqli_fetch_assoc($res) : null;
    @mysqli_stmt_close($stmt);
    return $row ?: null;
}

function mergeRejectedIntoApprovalList($connect, array $users, $excludeSuperAdmin = false) {
    foreach (fetchRejectedRegistrations($connect) as $row) {
        if ($excludeSuperAdmin && ($row['role'] ?? '') === 'SuperAdmin') {
            continue;
        }
        $users[] = $row;
    }
    usort($users, function ($a, $b) {
        $order = ['Pending' => 0, 'Approved' => 1, 'Rejected' => 2];
        $oa = $order[$a['approval_status'] ?? ''] ?? 9;
        $ob = $order[$b['approval_status'] ?? ''] ?? 9;
        if ($oa !== $ob) {
            return $oa - $ob;
        }
        return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
    });
    return $users;
}

function moveUserToRejectedRegistrations($connect, $userDbId) {
    $userDbId = (int)$userDbId;
    if (!$connect || $userDbId <= 0) {
        return false;
    }
    ensureRejectedRegistrationsTable($connect);

    $sql = "SELECT u.id, u.user_id, u.first_name, u.middle_name, u.last_name, u.extension_name,
                   u.date_of_birth, u.age, u.sex, u.username, u.email, u.password_hash, u.role, u.created_at,
                   ua.street, ua.barangay, ua.city_municipality, ua.province, ua.country, ua.zip_code,
                   sq.q1, sq.a1, sq.q2, sq.a2, sq.q3, sq.a3
            FROM users u
            LEFT JOIN user_addresses ua ON ua.user_id = u.id
            LEFT JOIN user_security_questions sq ON sq.user_id = u.id
            WHERE u.id = ? AND u.role <> 'SuperAdmin'
            LIMIT 1";
    $stmt = @mysqli_prepare($connect, $sql);
    if (!$stmt) {
        return false;
    }
    @mysqli_stmt_bind_param($stmt, 'i', $userDbId);
    @mysqli_stmt_execute($stmt);
    $res = @mysqli_stmt_get_result($stmt);
    $row = $res ? @mysqli_fetch_assoc($res) : null;
    @mysqli_stmt_close($stmt);
    if (!$row) {
        return false;
    }

    $formerUserId = formerPublicUserIdForArchive($row['user_id'] ?? '');
    $formerPk = (int)$row['id'];
    $firstName = (string)($row['first_name'] ?? '');
    $middleName = $row['middle_name'];
    $lastName = (string)($row['last_name'] ?? '');
    $extensionName = $row['extension_name'];
    $dob = $row['date_of_birth'];
    $age = $row['age'] !== null && $row['age'] !== '' ? (int)$row['age'] : null;
    $sex = $row['sex'];
    $username = (string)($row['username'] ?? '');
    $email = (string)($row['email'] ?? '');
    $passwordHash = (string)($row['password_hash'] ?? '');
    $role = (string)($row['role'] ?? 'User');
    $street = $row['street'];
    $barangay = $row['barangay'];
    $city = $row['city_municipality'];
    $province = $row['province'];
    $country = $row['country'];
    $zip = $row['zip_code'];
    $q1 = $row['q1'];
    $a1 = $row['a1'];
    $q2 = $row['q2'];
    $a2 = $row['a2'];
    $q3 = $row['q3'];
    $a3 = $row['a3'];
    $createdAt = $row['created_at'];

    if ($username === '' || $email === '' || $passwordHash === '') {
        return false;
    }

    if (!@mysqli_begin_transaction($connect)) {
        return false;
    }

    $ins = @mysqli_prepare($connect, "INSERT INTO rejected_registrations
        (former_user_pk, former_user_id, first_name, middle_name, last_name, extension_name,
         date_of_birth, age, sex, username, email, password_hash, role,
         street, barangay, city_municipality, province, country, zip_code,
         q1, a1, q2, a2, q3, a3, originally_created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$ins) {
        @mysqli_rollback($connect);
        return false;
    }
    @mysqli_stmt_bind_param(
        $ins,
        'issssssissssssssssssssssss',
        $formerPk,
        $formerUserId,
        $firstName,
        $middleName,
        $lastName,
        $extensionName,
        $dob,
        $age,
        $sex,
        $username,
        $email,
        $passwordHash,
        $role,
        $street,
        $barangay,
        $city,
        $province,
        $country,
        $zip,
        $q1,
        $a1,
        $q2,
        $a2,
        $q3,
        $a3,
        $createdAt
    );
    $okIns = @mysqli_stmt_execute($ins);
    @mysqli_stmt_close($ins);
    if (!$okIns) {
        @mysqli_rollback($connect);
        return false;
    }

    $del = @mysqli_prepare($connect, "DELETE FROM users WHERE id = ? AND role <> 'SuperAdmin' LIMIT 1");
    if (!$del) {
        @mysqli_rollback($connect);
        return false;
    }
    @mysqli_stmt_bind_param($del, 'i', $userDbId);
    $okDel = @mysqli_stmt_execute($del);
    $affected = $okDel ? @mysqli_stmt_affected_rows($del) : 0;
    @mysqli_stmt_close($del);
    if (!$okDel || $affected < 1) {
        @mysqli_rollback($connect);
        return false;
    }

    return (bool)@mysqli_commit($connect);
}

function releasePublicUserIdOnReject($connect, $userDbId) {
    return moveUserToRejectedRegistrations($connect, $userDbId);
}

function restoreRejectedRegistration($connect, $rejectedId) {
    $rejectedId = (int)$rejectedId;
    $row = fetchRejectedRegistrationById($connect, $rejectedId);
    if (!$row) {
        return false;
    }

    $username = (string)($row['username'] ?? '');
    $email = (string)($row['email'] ?? '');
    if ($username === '' || $email === '') {
        return false;
    }
    if (usernameOrEmailIsTaken($connect, $username, $email, 0, $rejectedId)) {
        return false;
    }

    $firstName = (string)($row['first_name'] ?? '');
    $middleName = $row['middle_name'];
    $lastName = (string)($row['last_name'] ?? '');
    $extensionName = $row['extension_name'];
    $dob = $row['date_of_birth'];
    $age = $row['age'] !== null && $row['age'] !== '' ? (int)$row['age'] : 0;
    $sex = $row['sex'];
    $passwordHash = (string)($row['password_hash'] ?? '');
    $role = (string)($row['role'] ?: 'User');
    $status = 'Pending';
    $blocked = 1;

    $gotLock = acquirePublicUserIdLock($connect, 20);
    $ok = false;
    try {
        if (!@mysqli_begin_transaction($connect)) {
            return false;
        }

        $sqlUser = "INSERT INTO `users` (`user_id`, `first_name`, `middle_name`, `last_name`, `extension_name`, `date_of_birth`, `age`, `sex`, `username`, `email`, `password_hash`, `role`, `approval_status`, `is_blocked`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $newPk = 0;
        for ($attempt = 1; $attempt <= 8; $attempt++) {
            $publicUserId = allocateNextPublicUserId($connect);
            $ins = @mysqli_prepare($connect, $sqlUser);
            if (!$ins) {
                @mysqli_rollback($connect);
                return false;
            }
            @mysqli_stmt_bind_param(
                $ins,
                'ssssssissssssi',
                $publicUserId,
                $firstName,
                $middleName,
                $lastName,
                $extensionName,
                $dob,
                $age,
                $sex,
                $username,
                $email,
                $passwordHash,
                $role,
                $status,
                $blocked
            );
            $okIns = @mysqli_stmt_execute($ins);
            $duplicateId = !$okIns && isDuplicatePublicUserIdError($connect);
            @mysqli_stmt_close($ins);
            if ($okIns) {
                $newPk = (int)@mysqli_insert_id($connect);
                break;
            }
            if ($duplicateId && $attempt < 8) {
                continue;
            }
            @mysqli_rollback($connect);
            return false;
        }
        if ($newPk <= 0) {
            @mysqli_rollback($connect);
            return false;
        }

        $hasAddress = trim((string)($row['street'] ?? '')) !== ''
            || trim((string)($row['barangay'] ?? '')) !== ''
            || trim((string)($row['city_municipality'] ?? '')) !== '';
        if ($hasAddress) {
            $addr = @mysqli_prepare($connect, "INSERT INTO user_addresses (user_id, street, barangay, city_municipality, province, country, zip_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($addr) {
                $street = (string)($row['street'] ?? '');
                $barangay = (string)($row['barangay'] ?? '');
                $city = (string)($row['city_municipality'] ?? '');
                $province = (string)($row['province'] ?? '');
                $country = (string)($row['country'] ?? '');
                $zip = (string)($row['zip_code'] ?? '');
                @mysqli_stmt_bind_param($addr, 'issssss', $newPk, $street, $barangay, $city, $province, $country, $zip);
                @mysqli_stmt_execute($addr);
                @mysqli_stmt_close($addr);
            }
        }

        $hasSq = trim((string)($row['q1'] ?? '')) !== '';
        if ($hasSq) {
            $sq = @mysqli_prepare($connect, "INSERT INTO user_security_questions (user_id, q1, a1, q2, a2, q3, a3) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($sq) {
                $q1 = (string)($row['q1'] ?? '');
                $a1 = (string)($row['a1'] ?? '');
                $q2 = (string)($row['q2'] ?? '');
                $a2 = (string)($row['a2'] ?? '');
                $q3 = (string)($row['q3'] ?? '');
                $a3 = (string)($row['a3'] ?? '');
                @mysqli_stmt_bind_param($sq, 'issssss', $newPk, $q1, $a1, $q2, $a2, $q3, $a3);
                @mysqli_stmt_execute($sq);
                @mysqli_stmt_close($sq);
            }
        }

        $del = @mysqli_prepare($connect, "DELETE FROM rejected_registrations WHERE id = ? LIMIT 1");
        if (!$del) {
            @mysqli_rollback($connect);
            return false;
        }
        @mysqli_stmt_bind_param($del, 'i', $rejectedId);
        $okDel = @mysqli_stmt_execute($del);
        $affected = $okDel ? @mysqli_stmt_affected_rows($del) : 0;
        @mysqli_stmt_close($del);
        if (!$okDel || $affected < 1) {
            @mysqli_rollback($connect);
            return false;
        }

        $ok = (bool)@mysqli_commit($connect);
        if ($ok && $newPk > 0) {
            markUserEmailVerified($connect, $newPk);
        }
        return $ok;
    } finally {
        if (!$ok) {
            @mysqli_rollback($connect);
        }
        if ($gotLock) {
            releasePublicUserIdLock($connect);
        }
    }
}

function migrateRejectedUsersToArchive($connect) {
    if (!$connect) {
        return;
    }
    ensureRejectedRegistrationsTable($connect);
    $res = @mysqli_query(
        $connect,
        "SELECT id FROM users
         WHERE role <> 'SuperAdmin'
           AND (approval_status = 'Rejected' OR user_id LIKE '0000-%' OR user_id LIKE '9999-%')"
    );
    if (!$res) {
        return;
    }
    $ids = [];
    while ($row = @mysqli_fetch_assoc($res)) {
        $ids[] = (int)$row['id'];
    }
    @mysqli_free_result($res);
    foreach ($ids as $id) {
        moveUserToRejectedRegistrations($connect, $id);
    }
}

function ensurePublicUserIdCounter($connect) {
    if (!$connect) {
        return false;
    }

    @mysqli_query($connect, "CREATE TABLE IF NOT EXISTS public_user_id_counters (
        id_year SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
        last_number INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $year = publicUserIdYear();
    $maxSeq = maxExistingPublicUserSeq($connect, $year);
    $stmt = @mysqli_prepare(
        $connect,
        "INSERT INTO public_user_id_counters (id_year, last_number) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE last_number = GREATEST(last_number, VALUES(last_number))"
    );
    if (!$stmt) {
        return false;
    }
    @mysqli_stmt_bind_param($stmt, 'ii', $year, $maxSeq);
    $ok = @mysqli_stmt_execute($stmt);
    @mysqli_stmt_close($stmt);
    return (bool)$ok;
}

function acquirePublicUserIdLock($connect, $timeoutSeconds = 20) {
    if (!$connect) {
        return false;
    }
    $timeoutSeconds = max(1, (int)$timeoutSeconds);
    $res = @mysqli_query($connect, "SELECT GET_LOCK('uiattend_public_user_id', {$timeoutSeconds}) AS got_lock");
    if (!$res) {
        return false;
    }
    $row = @mysqli_fetch_assoc($res);
    @mysqli_free_result($res);
    return isset($row['got_lock']) && (string)$row['got_lock'] === '1';
}

function releasePublicUserIdLock($connect) {
    if (!$connect) {
        return;
    }
    $res = @mysqli_query($connect, "SELECT RELEASE_LOCK('uiattend_public_user_id')");
    if ($res) {
        @mysqli_free_result($res);
    }
}

function isDuplicatePublicUserIdError($connect) {
    if (!$connect || mysqli_errno($connect) !== 1062) {
        return false;
    }
    $message = mysqli_error($connect);
    return stripos($message, 'user_id') !== false;
}

function allocateNextPublicUserId($connect, $year = null) {
    $year = $year !== null ? (int)$year : publicUserIdYear();
    if (!$connect) {
        return formatPublicUserId(1, $year);
    }

    return formatPublicUserId(firstFreePublicUserSeq($connect, $year), $year);
}

function insertUserRowWithUniqueId($connect, $sql, $types, array $valuesAfterUserId, $maxAttempts = 8) {
    $fail = ['ok' => false, 'user_id' => null, 'insert_id' => 0, 'error' => 'save'];
    if (!$connect) {
        $fail['error'] = 'db';
        return $fail;
    }

    $gotLock = acquirePublicUserIdLock($connect, 20);

    try {
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $publicUserId = allocateNextPublicUserId($connect);
            if (!preg_match('/^\d{4}-\d{4}$/', $publicUserId)) {
                $fail['error'] = 'invalid_id_format';
                return $fail;
            }

            $stmt = @mysqli_prepare($connect, $sql);
            if ($stmt === false) {
                $fail['error'] = 'stmt';
                return $fail;
            }

            $params = array_merge([$publicUserId], array_values($valuesAfterUserId));
            $bind = [$types];
            foreach ($params as $key => $_) {
                $bind[] = &$params[$key];
            }
            call_user_func_array([$stmt, 'bind_param'], $bind);

            $ok = @mysqli_stmt_execute($stmt);
            if ($ok) {
                $insertId = (int)@mysqli_insert_id($connect);
                @mysqli_stmt_close($stmt);
                return [
                    'ok' => true,
                    'user_id' => $publicUserId,
                    'insert_id' => $insertId,
                    'error' => null,
                ];
            }

            $duplicateId = isDuplicatePublicUserIdError($connect);
            @mysqli_stmt_close($stmt);
            if ($duplicateId && $attempt < $maxAttempts) {
                continue;
            }

            $fail['error'] = $duplicateId ? 'duplicate' : 'save';
            return $fail;
        }
    } finally {
        if ($gotLock) {
            releasePublicUserIdLock($connect);
        }
    }

    $fail['error'] = 'duplicate';
    return $fail;
}

function normalizeExistingPublicUserIds($connect) {
    if (!$connect) {
        return false;
    }

    $res = @mysqli_query(
        $connect,
        "SELECT id FROM users ORDER BY CASE WHEN role = 'SuperAdmin' THEN 0 ELSE 1 END, created_at ASC, id ASC"
    );
    if (!$res) {
        return false;
    }

    $ids = [];
    while ($row = @mysqli_fetch_assoc($res)) {
        $ids[] = (int)$row['id'];
    }
    @mysqli_free_result($res);
    if (empty($ids)) {
        return true;
    }

    $year = publicUserIdYear();
    $expected = [];
    $seq = 1;
    foreach ($ids as $id) {
        $expected[$id] = formatPublicUserId($seq++, $year);
    }

    $currentRes = @mysqli_query($connect, "SELECT id, user_id FROM users");
    if (!$currentRes) {
        return false;
    }

    $matches = true;
    $foundCount = 0;
    while ($row = @mysqli_fetch_assoc($currentRes)) {
        $foundCount++;
        $id = (int)$row['id'];
        if (($expected[$id] ?? '') !== (string)$row['user_id']) {
            $matches = false;
        }
    }
    @mysqli_free_result($currentRes);
    if ($matches && $foundCount === count($expected)) {
        return true;
    }

    if (!@mysqli_begin_transaction($connect)) {
        return false;
    }

    $seq = 1;
    foreach ($ids as $id) {
        $temp = formatPublicUserId($seq++, 0);
        $stmt = @mysqli_prepare($connect, "UPDATE users SET user_id = ? WHERE id = ?");
        if (!$stmt) {
            @mysqli_rollback($connect);
            return false;
        }
        @mysqli_stmt_bind_param($stmt, 'si', $temp, $id);
        $ok = @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
        if (!$ok) {
            @mysqli_rollback($connect);
            return false;
        }
    }

    $seq = 1;
    foreach ($ids as $id) {
        $final = formatPublicUserId($seq++, $year);
        $stmt = @mysqli_prepare($connect, "UPDATE users SET user_id = ? WHERE id = ?");
        if (!$stmt) {
            @mysqli_rollback($connect);
            return false;
        }
        @mysqli_stmt_bind_param($stmt, 'si', $final, $id);
        $ok = @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
        if (!$ok) {
            @mysqli_rollback($connect);
            return false;
        }
    }

    return (bool)@mysqli_commit($connect);
}

function getAvailableRoles($connect) {
    static $cached = null;
    if ($cached !== null) return $cached;
    $cached = ['User'];
    if (!$connect) return $cached;
    $res = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE 'role'");
    if (!$res || @mysqli_num_rows($res) === 0) {
        if (is_resource($res) || (is_object($res) && $res instanceof mysqli_result)) @mysqli_free_result($res);
        return $cached;
    }
    $row = @mysqli_fetch_assoc($res);
    @mysqli_free_result($res);
    $type = $row['Type'] ?? '';
    if (stripos($type, 'enum(') !== 0) return $cached;
    $inner = substr($type, strlen('enum('), -1);
    if ($inner === false || $inner === '') return $cached;
    $tokens = [];
    $current = '';
    $inQuote = false;
    for ($i = 0, $len = strlen($inner); $i < $len; $i++) {
        $ch = $inner[$i];
        if ($inQuote) {
            if ($ch === "'") {
                if ($i + 1 < $len && $inner[$i + 1] === "'") { $current .= "'"; $i++; }
                else { $inQuote = false; }
            } else {
                $current .= $ch;
            }
        } else {
            if ($ch === "'") { $inQuote = true; }
            elseif ($ch === ',') { $tokens[] = $current; $current = ''; }
        }
    }
    if ($current !== '') $tokens[] = $current;
    if (!empty($tokens)) {
        $order = ['SuperAdmin' => 0, 'Admin' => 1, 'Moderator' => 2, 'Instructor' => 3, 'Student' => 4, 'User' => 5];
        usort($tokens, function($a, $b) use ($order) {
            $pa = $order[$a] ?? 99;
            $pb = $order[$b] ?? 99;
            if ($pa === $pb) return strcmp($a, $b);
            return $pa - $pb;
        });
        $cached = $tokens;
    }
    return $cached;
}

function countUnblockedInactiveSuperAdmins($connect) {
    if (!$connect) {
        return 0;
    }
    if (function_exists('isOpenMysqli') && !isOpenMysqli($connect)) {
        return 0;
    }
    $count = 0;
    $res = @mysqli_query(
        $connect,
        "SELECT COUNT(*) AS c
         FROM users
         WHERE role = 'SuperAdmin'
           AND IFNULL(is_superadmin_active, 0) = 0
           AND IFNULL(is_blocked, 0) = 0"
    );
    if ($res && $row = @mysqli_fetch_assoc($res)) {
        $count = (int)($row['c'] ?? 0);
    }
    if (is_resource($res) || (is_object($res) && $res instanceof mysqli_result)) {
        @mysqli_free_result($res);
    }
    return $count;
}

function canAddSuperAdminAccount($connect) {
    return countUnblockedInactiveSuperAdmins($connect) < 1;
}

function superAdminSlotFilledMessage() {
    return 'You already have the maximum of two Super Admin accounts: one Active and one Inactive. A new Super Admin cannot be added. A Blocked Super Admin does not free an Inactive account slot.';
}

function excludeRoleFromList(array $roles, $role) {
    return array_values(array_filter($roles, static function ($item) use ($role) {
        return (string)$item !== (string)$role;
    }));
}

function assignableRolesForActor($connect, array $roles, $actorRole = 'SuperAdmin') {
    $roles = array_values($roles);
    if ($actorRole !== 'SuperAdmin') {
        return excludeRoleFromList($roles, 'SuperAdmin');
    }
    if (!canAddSuperAdminAccount($connect)) {
        return excludeRoleFromList($roles, 'SuperAdmin');
    }
    return $roles;
}

function getAdminPrivilegeDefinitions() {
    return [
        'can_approve_registration' => 'Accept / Reject Pending Registration',
        'can_block_user' => 'Block or Unblock User',
        'can_edit_user' => 'Edit User Information',
        'can_request_deletion' => 'Request Deletion',
    ];
}

function getDefaultAdminPrivileges() {
    return array_fill_keys(array_keys(getAdminPrivilegeDefinitions()), 0);
}

function getFullAdminPrivileges() {
    return array_fill_keys(array_keys(getAdminPrivilegeDefinitions()), 1);
}

function getAdminPrivileges($connect, $adminUserId) {
    $privileges = getDefaultAdminPrivileges();
    if (!$connect || (int)$adminUserId <= 0) return $privileges;

    $sql = "SELECT can_approve_registration, can_block_user, can_edit_user, can_request_deletion FROM admin_privileges WHERE user_id = ? LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'i', $adminUserId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && $row = @mysqli_fetch_assoc($res)) {
            foreach ($privileges as $key => $_) {
                $privileges[$key] = isset($row[$key]) ? (int)$row[$key] : 0;
            }
        }
        @mysqli_stmt_close($stmt);
    }

    return $privileges;
}

function saveAdminPrivileges($connect, $adminUserId, $privileges) {
    if (!$connect || (int)$adminUserId <= 0) return false;
    $defs = getAdminPrivilegeDefinitions();
    $values = [];
    foreach ($defs as $key => $_label) {
        $values[$key] = !empty($privileges[$key]) ? 1 : 0;
    }

    $sql = "INSERT INTO admin_privileges
            (user_id, can_approve_registration, can_block_user, can_edit_user, can_request_deletion)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                can_approve_registration = VALUES(can_approve_registration),
                can_block_user = VALUES(can_block_user),
                can_edit_user = VALUES(can_edit_user),
                can_request_deletion = VALUES(can_request_deletion)";
    $stmt = @mysqli_prepare($connect, $sql);
    if (!$stmt) return false;
    @mysqli_stmt_bind_param(
        $stmt,
        'iiiii',
        $adminUserId,
        $values['can_approve_registration'],
        $values['can_block_user'],
        $values['can_edit_user'],
        $values['can_request_deletion']
    );
    $ok = @mysqli_stmt_execute($stmt);
    @mysqli_stmt_close($stmt);
    return $ok;
}

function adminHasPrivilege($connect, $adminUserId, $privilege) {
    if (!array_key_exists($privilege, getAdminPrivilegeDefinitions())) return false;
    $privileges = getAdminPrivileges($connect, $adminUserId);
    return !empty($privileges[$privilege]);
}

function ensureSuperAdminActiveColumn($connect) {
    if (!$connect) return;
    $colRes = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE 'is_superadmin_active'");
    $hasCol = $colRes && @mysqli_num_rows($colRes) > 0;
    if (is_resource($colRes) || (is_object($colRes) && $colRes instanceof mysqli_result)) {
        @mysqli_free_result($colRes);
    }
    if (!$hasCol) {
        @mysqli_query($connect, "ALTER TABLE users ADD COLUMN is_superadmin_active TINYINT(1) NOT NULL DEFAULT 0 AFTER is_blocked");
    }

    $activeRes = @mysqli_query($connect, "SELECT id FROM users WHERE role = 'SuperAdmin' AND is_superadmin_active = 1 ORDER BY (is_blocked = 0) DESC, id ASC");
    $activeIds = [];
    while ($activeRes && $activeRow = @mysqli_fetch_assoc($activeRes)) {
        $activeIds[] = (int)($activeRow['id'] ?? 0);
    }
    if (is_resource($activeRes) || (is_object($activeRes) && $activeRes instanceof mysqli_result)) {
        @mysqli_free_result($activeRes);
    }
    $activeIds = array_values(array_filter($activeIds));
    if (count($activeIds) > 1) {
        $keepId = $activeIds[0];
        @mysqli_query($connect, "UPDATE users SET is_superadmin_active = 0 WHERE role = 'SuperAdmin' AND id <> " . (int)$keepId);
        return;
    }
    if (count($activeIds) === 1) return;

    $pickRes = @mysqli_query($connect, "SELECT id FROM users WHERE role = 'SuperAdmin' ORDER BY (is_blocked = 0) DESC, id ASC LIMIT 1");
    $pickId = 0;
    if ($pickRes && $pickRow = @mysqli_fetch_assoc($pickRes)) {
        $pickId = (int)$pickRow['id'];
    }
    if (is_resource($pickRes) || (is_object($pickRes) && $pickRes instanceof mysqli_result)) {
        @mysqli_free_result($pickRes);
    }
    if ($pickId > 0) {
        @mysqli_query($connect, "UPDATE users SET is_superadmin_active = 0 WHERE role = 'SuperAdmin'");
        if ($stmt = @mysqli_prepare($connect, "UPDATE users SET is_superadmin_active = 1, is_blocked = 0, is_active = 1 WHERE id = ? LIMIT 1")) {
            @mysqli_stmt_bind_param($stmt, 'i', $pickId);
            @mysqli_stmt_execute($stmt);
            @mysqli_stmt_close($stmt);
        }
    }
}

function invalidateUserLoginSessions($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) return;
    if ($stmt = @mysqli_prepare($connect, "UPDATE user_sessions SET is_active = 0, session_token = NULL, expires_at = NOW() WHERE user_id = ?")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
    }
}

function switchActiveSuperAdmin($connect, $newUserId) {
    $newUserId = (int)$newUserId;
    if (!$connect || $newUserId <= 0) return false;

    $role = '';
    $blocked = 1;
    if ($stmt = @mysqli_prepare($connect, "SELECT role, IFNULL(is_blocked, 0) AS is_blocked FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $newUserId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && $row = @mysqli_fetch_assoc($res)) {
            $role = (string)($row['role'] ?? '');
            $blocked = (int)($row['is_blocked'] ?? 1);
        }
        @mysqli_stmt_close($stmt);
    }
    if ($role !== 'SuperAdmin' || $blocked === 1) return false;

    if (!@mysqli_begin_transaction($connect)) return false;

    $prevIds = [];
    $prevRes = @mysqli_query($connect, "SELECT id FROM users WHERE role = 'SuperAdmin' AND is_superadmin_active = 1 AND id <> " . $newUserId);
    while ($prevRes && $prevRow = @mysqli_fetch_assoc($prevRes)) {
        $prevIds[] = (int)$prevRow['id'];
    }
    if (is_resource($prevRes) || (is_object($prevRes) && $prevRes instanceof mysqli_result)) {
        @mysqli_free_result($prevRes);
    }

    $okPrev = @mysqli_query($connect, "UPDATE users SET is_superadmin_active = 0 WHERE role = 'SuperAdmin' AND id <> " . $newUserId);
    $okNew = false;
    if ($stmt = @mysqli_prepare($connect, "UPDATE users SET is_superadmin_active = 1, is_blocked = 0, is_active = 1 WHERE id = ? AND role = 'SuperAdmin' AND IFNULL(is_blocked, 0) = 0 LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $newUserId);
        $okNew = @mysqli_stmt_execute($stmt) && @mysqli_stmt_affected_rows($stmt) > 0;
        @mysqli_stmt_close($stmt);
    }

    if (!$okPrev || !$okNew) {
        @mysqli_rollback($connect);
        return false;
    }

    if (!@mysqli_commit($connect)) {
        @mysqli_rollback($connect);
        return false;
    }

    foreach ($prevIds as $prevId) {
        invalidateUserLoginSessions($connect, $prevId);
    }
    markStoredNotificationsReadByType($connect, 'superadmin_awaiting_privileges', $newUserId);
    return true;
}

function transferActiveSuperAdmin($connect, $newUserId) {
    $newUserId = (int)$newUserId;
    if (!$connect || $newUserId <= 0) return false;

    $role = '';
    $blocked = 1;
    if ($stmt = @mysqli_prepare($connect, "SELECT role, IFNULL(is_blocked, 0) AS is_blocked FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $newUserId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && $row = @mysqli_fetch_assoc($res)) {
            $role = (string)($row['role'] ?? '');
            $blocked = (int)($row['is_blocked'] ?? 1);
        }
        @mysqli_stmt_close($stmt);
    }
    if ($role !== 'Admin' && $role !== 'SuperAdmin') return false;
    if ($blocked === 1) return false;

    if (!@mysqli_begin_transaction($connect)) return false;

    $prevIds = [];
    $prevRes = @mysqli_query($connect, "SELECT id FROM users WHERE role = 'SuperAdmin' AND is_superadmin_active = 1 AND id <> " . $newUserId);
    while ($prevRes && $prevRow = @mysqli_fetch_assoc($prevRes)) {
        $prevIds[] = (int)$prevRow['id'];
    }
    if (is_resource($prevRes) || (is_object($prevRes) && $prevRes instanceof mysqli_result)) {
        @mysqli_free_result($prevRes);
    }

    $okPrev = @mysqli_query($connect, "UPDATE users SET is_superadmin_active = 0 WHERE role = 'SuperAdmin' AND id <> " . $newUserId);
    $okNew = false;
    if ($stmt = @mysqli_prepare($connect, "UPDATE users SET role = 'SuperAdmin', is_superadmin_active = 1, is_blocked = 0, is_active = 1 WHERE id = ? AND IFNULL(is_blocked, 0) = 0 LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $newUserId);
        $okNew = @mysqli_stmt_execute($stmt) && @mysqli_stmt_affected_rows($stmt) > 0;
        @mysqli_stmt_close($stmt);
    }

    if (!$okPrev || !$okNew) {
        @mysqli_rollback($connect);
        return false;
    }

    if ($stmt = @mysqli_prepare($connect, "DELETE FROM admin_privileges WHERE user_id = ?")) {
        @mysqli_stmt_bind_param($stmt, 'i', $newUserId);
        @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
    }

    if (!@mysqli_commit($connect)) {
        @mysqli_rollback($connect);
        return false;
    }

    foreach ($prevIds as $prevId) {
        invalidateUserLoginSessions($connect, $prevId);
    }
    markStoredNotificationsReadByType($connect, 'superadmin_awaiting_privileges', $newUserId);
    return true;
}

function demoteSuperAdminToAdmin($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) return false;

    $isActive = 1;
    $role = '';
    if ($stmt = @mysqli_prepare($connect, "SELECT role, is_superadmin_active FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && $row = @mysqli_fetch_assoc($res)) {
            $role = (string)($row['role'] ?? '');
            $isActive = (int)($row['is_superadmin_active'] ?? 0);
        }
        @mysqli_stmt_close($stmt);
    }
    if ($role !== 'SuperAdmin' || $isActive === 1) return false;

    if ($stmt = @mysqli_prepare($connect, "UPDATE users SET role = 'Admin', is_superadmin_active = 0, is_blocked = 0 WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        $ok = @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
        return $ok;
    }
    return false;
}

function enforceActiveSuperAdminSession($connect) {
    if (function_exists('enforceSuperAdminExclusiveSession')) {
        enforceSuperAdminExclusiveSession($connect);
    }
}

function getActiveSuperAdminId($connect) {
    if (!$connect) return 0;
    $id = 0;
    $res = @mysqli_query($connect, "SELECT id FROM users WHERE role = 'SuperAdmin' AND is_superadmin_active = 1 ORDER BY (is_blocked = 0) DESC, id ASC LIMIT 1");
    if ($res && $row = @mysqli_fetch_assoc($res)) {
        $id = (int)($row['id'] ?? 0);
    }
    if (is_resource($res) || (is_object($res) && $res instanceof mysqli_result)) {
        @mysqli_free_result($res);
    }
    if ($id <= 0 && session_status() === PHP_SESSION_ACTIVE && ($_SESSION['auth_role'] ?? '') === 'SuperAdmin') {
        $id = (int)($_SESSION['auth_user_id'] ?? 0);
    }
    return $id;
}

function notifyBlockedSuperAdminLogin($connect, $actorUserId, $username, $firstName = '', $lastName = '', $createdAt = null) {
    $actorUserId = (int)$actorUserId;
    $username = (string)$username;
    $name = trim($firstName . ' ' . $lastName);
    if ($name === '') $name = $username !== '' ? $username : 'Superadmin';
    $message = 'Blocked Superadmin ' . $name . ' (@' . $username . ') tried to sign in.';
    return notifyActiveSuperAdmin($connect, 'blocked_superadmin_login', 'Blocked Superadmin login attempt', $message, $actorUserId, $createdAt);
}

function notifySuperAdminAwaitingPrivileges($connect, $actorUserId) {
    $actorUserId = (int)$actorUserId;
    if (!$connect || $actorUserId <= 0) return false;
    if (function_exists('isInactiveSuperAdminAccount') && !isInactiveSuperAdminAccount($connect, $actorUserId)) {
        return false;
    }

    $username = '';
    $firstName = '';
    $lastName = '';
    $role = '';
    if ($stmt = @mysqli_prepare($connect, "SELECT username, first_name, last_name, role FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $actorUserId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && $row = @mysqli_fetch_assoc($res)) {
            $username = (string)($row['username'] ?? '');
            $firstName = (string)($row['first_name'] ?? '');
            $lastName = (string)($row['last_name'] ?? '');
            $role = (string)($row['role'] ?? '');
        }
        @mysqli_stmt_close($stmt);
    }
    if ($role !== 'SuperAdmin') return false;

    $name = trim($firstName . ' ' . $lastName);
    if ($name === '') $name = $username !== '' ? $username : 'Superadmin';
    $title = 'SuperAdmin waiting for privileges';
    $message = 'SuperAdmin ' . $name . ' (@' . $username . ') completed account details and is Inactive until you transfer Active Super Admin privileges.';

    $recipientId = getActiveSuperAdminId($connect);
    if ($recipientId <= 0 || $recipientId === $actorUserId) return false;

    if ($stmt = @mysqli_prepare($connect, "SELECT id FROM notifications WHERE type = 'superadmin_awaiting_privileges' AND actor_user_id = ? AND recipient_user_id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'ii', $actorUserId, $recipientId);
        @mysqli_stmt_execute($stmt);
        $dupRes = @mysqli_stmt_get_result($stmt);
        $hasDup = $dupRes && @mysqli_fetch_assoc($dupRes);
        @mysqli_stmt_close($stmt);
        if ($hasDup) return true;
    }

    $ok = notifyActiveSuperAdmin($connect, 'superadmin_awaiting_privileges', $title, $message, $actorUserId);
    if ($ok) {
        $toEmail = '';
        if ($stmt = @mysqli_prepare($connect, "SELECT email FROM users WHERE id = ? LIMIT 1")) {
            @mysqli_stmt_bind_param($stmt, 'i', $recipientId);
            @mysqli_stmt_execute($stmt);
            $res = @mysqli_stmt_get_result($stmt);
            if ($res && $row = @mysqli_fetch_assoc($res)) {
                $toEmail = trim((string)($row['email'] ?? ''));
            }
            @mysqli_stmt_close($stmt);
        }
        require_once __DIR__ . '/send_otp_mail.php';
        send_superadmin_awaiting_privileges_email($toEmail, $name, $username);
    }
    return $ok;
}

function markStoredNotificationsReadByType($connect, $type, $actorUserId) {
    $actorUserId = (int)$actorUserId;
    $type = (string)$type;
    if (!$connect || $actorUserId <= 0 || $type === '') return false;
    if ($stmt = @mysqli_prepare($connect, "UPDATE notifications SET is_read = 1 WHERE type = ? AND actor_user_id = ? AND is_read = 0")) {
        @mysqli_stmt_bind_param($stmt, 'si', $type, $actorUserId);
        $ok = @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
        return $ok;
    }
    return false;
}

function backfillBlockedSuperAdminNotifications($connect) {
    if (!$connect) return;
    $recipientId = getActiveSuperAdminId($connect);
    if ($recipientId <= 0) return;

    $sql = "SELECT ll.user_id, ll.username, ll.login_time, u.first_name, u.last_name
            FROM login_logs ll
            INNER JOIN users u ON u.id = ll.user_id
            WHERE ll.login_status = 'Blocked'
              AND u.role = 'SuperAdmin'
              AND ll.user_id <> " . (int)$recipientId . "
            ORDER BY ll.login_time DESC
            LIMIT 40";
    $res = @mysqli_query($connect, $sql);
    if (!$res) return;
    while ($row = @mysqli_fetch_assoc($res)) {
        notifyBlockedSuperAdminLogin(
            $connect,
            (int)($row['user_id'] ?? 0),
            (string)($row['username'] ?? ''),
            (string)($row['first_name'] ?? ''),
            (string)($row['last_name'] ?? ''),
            (string)($row['login_time'] ?? '')
        );
    }
    if (is_resource($res) || (is_object($res) && $res instanceof mysqli_result)) {
        @mysqli_free_result($res);
    }
}

function notifyActiveSuperAdmin($connect, $type, $title, $message, $actorUserId = 0, $createdAt = null) {
    if (!$connect) return false;
    $recipientId = getActiveSuperAdminId($connect);
    $actorUserId = (int)$actorUserId;
    if ($recipientId <= 0 || $recipientId === $actorUserId) return false;

    $createdAt = is_string($createdAt) ? trim($createdAt) : '';
    if ($createdAt !== '') {
        if ($stmt = @mysqli_prepare($connect, "SELECT id FROM notifications WHERE type = ? AND actor_user_id = ? AND recipient_user_id = ? AND created_at = ? LIMIT 1")) {
            @mysqli_stmt_bind_param($stmt, 'siis', $type, $actorUserId, $recipientId, $createdAt);
            @mysqli_stmt_execute($stmt);
            $dupRes = @mysqli_stmt_get_result($stmt);
            $hasDup = $dupRes && @mysqli_fetch_assoc($dupRes);
            @mysqli_stmt_close($stmt);
            if ($hasDup) return true;
        }
        if ($stmt = @mysqli_prepare($connect, "INSERT INTO notifications (recipient_user_id, actor_user_id, type, title, message, created_at) VALUES (?, ?, ?, ?, ?, ?)")) {
            @mysqli_stmt_bind_param($stmt, 'iissss', $recipientId, $actorUserId, $type, $title, $message, $createdAt);
            $ok = @mysqli_stmt_execute($stmt);
            @mysqli_stmt_close($stmt);
            return $ok;
        }
        return false;
    }

    if ($actorUserId > 0 && $type !== '') {
        if ($stmt = @mysqli_prepare($connect, "SELECT id FROM notifications WHERE type = ? AND actor_user_id = ? AND recipient_user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE) LIMIT 1")) {
            @mysqli_stmt_bind_param($stmt, 'sii', $type, $actorUserId, $recipientId);
            @mysqli_stmt_execute($stmt);
            $dupRes = @mysqli_stmt_get_result($stmt);
            $hasDup = $dupRes && @mysqli_fetch_assoc($dupRes);
            @mysqli_stmt_close($stmt);
            if ($hasDup) return true;
        }
    }

    if ($stmt = @mysqli_prepare($connect, "INSERT INTO notifications (recipient_user_id, actor_user_id, type, title, message) VALUES (?, ?, ?, ?, ?)")) {
        @mysqli_stmt_bind_param($stmt, 'iisss', $recipientId, $actorUserId, $type, $title, $message);
        $ok = @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
        return $ok;
    }
    return false;
}

function notificationTimeLabel($created) {
    $ts = strtotime((string)$created);
    if (!$ts) return '';
    $diff = time() - $ts;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    return date('M j, Y g:i A', $ts);
}

function formatStoredNotificationRow(array $row) {
    $type = trim((string)($row['type'] ?? ''));
    $time = (string)($row['created_at'] ?? '');
    $isRead = (int)($row['is_read'] ?? 0) === 1;
    $link = 'ActivityLogs.php';
    $status = 'Alert';
    if ($type === 'superadmin_awaiting_privileges') {
        $link = 'Users_management.php';
        $status = 'Action needed';
    } elseif ($type === 'blocked_superadmin_login') {
        $link = 'LoginLogs.php';
        $status = 'Alert';
    } elseif ($type === 'attendance_concern' || $type === 'attendance_concern_reply') {
        $link = $type === 'attendance_concern_reply' ? 'My_concerns.php' : 'Attendance_concerns.php';
        $status = 'Action needed';
    }
    return [
        'id' => (int)($row['id'] ?? 0),
        'activity_id' => 0,
        'type' => $type !== '' ? $type : 'notification',
        'title' => (string)($row['title'] ?? 'Notification'),
        'message' => (string)($row['message'] ?? ''),
        'is_read' => $isRead ? 1 : 0,
        'created_at' => $time,
        'time_label' => notificationTimeLabel($time),
        'link' => $link,
        'link_label' => '',
        'status' => $status,
        'actor_username' => (string)($row['actor_username'] ?? ''),
    ];
}

function getBellNotificationsForUser($connect, $userId, $limit = 5) {
    $limit = max(1, min(5, (int)$limit));
    $out = [];
    foreach (getNotificationsForUser($connect, $userId, $limit) as $row) {
        $out[] = formatStoredNotificationRow($row);
        if (count($out) >= $limit) {
            return $out;
        }
    }
    foreach (getRecentActivityNotifications($connect, $limit) as $row) {
        $out[] = $row;
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

function formatActivityNotificationRow($row) {
    $type = trim((string)($row['activity_type'] ?? 'Activity'));
    if ($type === '') $type = 'Activity';
    $user = trim((string)($row['username'] ?? ''));
    $desc = trim((string)($row['description'] ?? ''));
    $status = trim((string)($row['activity_status'] ?? ''));
    $time = (string)($row['activity_time'] ?? '');
    $title = $type;
    if ($user !== '') $title .= ' · @' . $user;
    return [
        'id' => 'act-' . (int)($row['id'] ?? 0),
        'activity_id' => (int)($row['id'] ?? 0),
        'type' => 'activity',
        'title' => $title,
        'message' => $desc !== '' ? $desc : 'Activity recorded',
        'is_read' => $status !== 'Failed',
        'created_at' => $time,
        'time_label' => notificationTimeLabel($time),
        'link' => 'ActivityLogs.php',
        'link_label' => '',
        'status' => $status,
        'actor_username' => $user,
    ];
}

function getRecentActivityNotifications($connect, $limit = 5) {
    $limit = max(1, min(5, (int)$limit));
    $rows = [];
    if (!($connect instanceof mysqli)) return $rows;
    $res = @mysqli_query($connect, "SELECT id, username, role, activity_type, description, activity_status, activity_time FROM activity_logs ORDER BY id DESC LIMIT " . $limit);
    if (!$res) return $rows;
    while ($row = @mysqli_fetch_assoc($res)) {
        $rows[] = formatActivityNotificationRow($row);
    }
    if (is_resource($res) || (is_object($res) && $res instanceof mysqli_result)) {
        @mysqli_free_result($res);
    }
    return $rows;
}

function getNotificationsForUser($connect, $userId, $limit = 20) {
    $userId = (int)$userId;
    $limit = max(1, min(50, (int)$limit));
    $rows = [];
    if (!($connect instanceof mysqli) || $userId <= 0) return $rows;
    backfillBlockedSuperAdminNotifications($connect);
    $sql = "SELECT n.id, n.actor_user_id, n.type, n.title, n.message, n.is_read, n.created_at, u.username AS actor_username FROM notifications n LEFT JOIN users u ON u.id = n.actor_user_id WHERE n.recipient_user_id = ? ORDER BY n.created_at DESC, n.id DESC LIMIT " . $limit;
    $stmt = @mysqli_prepare($connect, $sql);
    if ($stmt) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        while ($res && $row = @mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
        @mysqli_stmt_close($stmt);
    }
    return $rows;
}

function countUnreadNotifications($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) return 0;
    if ($stmt = @mysqli_prepare($connect, "SELECT COUNT(*) AS c FROM notifications WHERE recipient_user_id = ? AND is_read = 0")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $count = 0;
        if ($res && $row = @mysqli_fetch_assoc($res)) {
            $count = (int)($row['c'] ?? 0);
        }
        @mysqli_stmt_close($stmt);
        return $count;
    }
    return 0;
}

function markNotificationRead($connect, $notificationId, $userId) {
    $notificationId = (int)$notificationId;
    $userId = (int)$userId;
    if (!$connect || $notificationId <= 0 || $userId <= 0) return false;
    if ($stmt = @mysqli_prepare($connect, "UPDATE notifications SET is_read = 1 WHERE id = ? AND recipient_user_id = ?")) {
        @mysqli_stmt_bind_param($stmt, 'ii', $notificationId, $userId);
        $ok = @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
        return $ok;
    }
    return false;
}

function markAllNotificationsRead($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) return false;
    if ($stmt = @mysqli_prepare($connect, "UPDATE notifications SET is_read = 1 WHERE recipient_user_id = ? AND is_read = 0")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        $ok = @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
        return $ok;
    }
    return false;
}

require_once __DIR__ . '/account_setup.php';
require_once __DIR__ . '/superadmin_session.php';
require_once __DIR__ . '/attendance_events.php';
require_once __DIR__ . '/user_school_info.php';
if ($connect) {
    mysqli_set_charset($connect,'utf8mb4');
    mysqli_query($connect,"SET time_zone='+08:00'");
    // Role the page checked before including this file (orgLegacyGuard below may already
    // refresh $_SESSION['auth_role'] from the database, so remember it first).
    $uiattendRoleAtEntry = session_status() === PHP_SESSION_ACTIVE ? (string)($_SESSION['auth_role'] ?? '') : '';
    orgLegacyGuard($connect);
    ensureAccountSetupColumns($connect);
    ensureSuperAdminSessionLock($connect);
    ensureAttendanceEventsTable($connect);
    ensureUserSchoolInfoTable($connect);
    // The role this session acts with can change between requests: a Super Admin may change
    // the account's role, or remove the organization a student's admin mode relies on.
    // Compare the role the page was checked against with the role the session may have now.
    if (session_status() === PHP_SESSION_ACTIVE && in_array($uiattendRoleAtEntry, ['User', 'Admin'], true) && !empty($_SESSION['auth_user_id'])) {
        $roleRes = @mysqli_query($connect, 'SELECT role FROM users WHERE id = ' . (int)$_SESSION['auth_user_id'] . ' LIMIT 1');
        $roleRow = $roleRes ? mysqli_fetch_assoc($roleRes) : null;
        $effectiveRole = ($roleRow && function_exists('attendanceEffectiveRole'))
            ? attendanceEffectiveRole($connect, (int)$_SESSION['auth_user_id'], $roleRow['role'])
            : ($roleRow['role'] ?? '');
        if ($roleRow && in_array($effectiveRole, ['User', 'Admin'], true) && $effectiveRole !== $uiattendRoleAtEntry) {
            $_SESSION['auth_role'] = $effectiveRole;
            unset($_SESSION['attendance_org_admin'], $_SESSION['attendance_org_name']);
            // The page that included this file already passed its role check under the OLD
            // role, so finishing this request could show it without the right limits. Stop
            // here and let the login page route the account to its new dashboard.
            if (PHP_SAPI !== 'cli') {
                $docRoot = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
                $appRoot = str_replace('\\', '/', dirname(__DIR__));
                $appUrl = ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '/UiAttend';
                if (!headers_sent()) {
                    header('Location: ' . $appUrl . '/views/login.php');
                }
                exit();
            }
        }
    }
    if (session_status() === PHP_SESSION_ACTIVE && ($_SESSION['auth_role'] ?? '') === 'Admin') {
        $orgScopeRow = attendanceAdminScopeForSession($connect);
        // Kept for the sidebar's organization switcher: some pages close the connection
        // before they render the sidebar.
        $GLOBALS['uiattendAdminScopeAtLoad'] = $orgScopeRow;
        $_SESSION['attendance_org_admin'] = $orgScopeRow ? 1 : 0;
        if ($orgScopeRow) {
            $_SESSION['attendance_org_name'] = (string)($orgScopeRow['organization_name'] ?? '');
        } else {
            unset($_SESSION['attendance_org_name']);
        }
    }
    // Choices for the profile menu's "Switch role / organization" (kept for pages that close
    // the connection before rendering their sidebar).
    $GLOBALS['uiattendRoleSwitchAtLoad'] = function_exists('attendanceRoleSwitchOptions') ? attendanceRoleSwitchOptions($connect) : null;
    enforceAccountSetup($connect);
    enforceActiveSuperAdminSession($connect);
}
?>
