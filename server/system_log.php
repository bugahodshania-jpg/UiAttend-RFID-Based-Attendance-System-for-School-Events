<?php
/* Automatic system events: emails, expired sessions and codes, lock timers, and background failures. */

function ensureSystemLogsTable($connect) {
    static $ready = false;
    if ($ready || !$connect) {
        return;
    }
    $ok = @mysqli_query($connect, "CREATE TABLE IF NOT EXISTS system_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        username VARCHAR(100) NULL,
        role VARCHAR(30) NULL,
        log_category VARCHAR(20) NOT NULL,
        description VARCHAR(255) NULL,
        log_status ENUM('Success','Failed') NOT NULL DEFAULT 'Success',
        ip_address VARCHAR(45) NULL,
        device VARCHAR(100) NULL,
        browser VARCHAR(100) NULL,
        os VARCHAR(100) NULL,
        user_agent TEXT NULL,
        logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_system_user (user_id),
        INDEX idx_system_logged (logged_at)
    )");
    if ($ok) {
        $ready = true;
    }
}

function moveSystemActivitiesIntoSystemLogs($connect) {
    static $done = false;
    if ($done || !$connect) {
        return;
    }
    $done = true;
    ensureSystemLogsTable($connect);
    $check = @mysqli_query($connect, "SELECT id FROM activity_logs WHERE activity_type = 'System' LIMIT 1");
    $hasRows = $check && @mysqli_fetch_assoc($check);
    if (is_resource($check) || (is_object($check) && $check instanceof mysqli_result)) {
        @mysqli_free_result($check);
    }
    if (!$hasRows) {
        return;
    }
    $copySql = "INSERT INTO system_logs
        (user_id, username, role, log_category, description, log_status, ip_address, device, browser, os, user_agent, logged_at)
        SELECT user_id, username, role, 'System', description,
               IF(activity_status = 'Failed', 'Failed', 'Success'),
               ip_address, device, browser, os, user_agent, activity_time
        FROM activity_logs
        WHERE activity_type = 'System'";
    $copied = @mysqli_query($connect, $copySql);
    if (!$copied) {
        $copied = @mysqli_query($connect, $copySql);
    }
    if ($copied) {
        @mysqli_query($connect, "DELETE FROM activity_logs WHERE activity_type = 'System'");
    }
}

function systemLogMaskEmail($email) {
    $email = trim((string)$email);
    $at = strpos($email, '@');
    if ($at === false || $at === 0) {
        return 'the recipient';
    }
    return substr($email, 0, 1) . '***' . substr($email, $at);
}

function systemLogHumanActivityType($description) {
    $description = strtolower((string)$description);
    if (strpos($description, 'account') !== false) return 'Account';
    if (strpos($description, 'registration') !== false) return 'Registration';
    if (strpos($description, 'attendance') !== false || strpos($description, 'schedule') !== false || strpos($description, 'concern') !== false) return 'Attendance';
    if (strpos($description, 'log') !== false || strpos($description, 'deletion request') !== false) return 'Security';
    return 'Activity';
}

function logSystem($connect, $userId, $username, $role, $category, $description, $status = 'Success') {
    if (!$connect) {
        return;
    }
    ensureSystemLogsTable($connect);
    $userId = (int)$userId;
    $username = trim((string)$username);
    $role = trim((string)$role);
    if ($userId > 0 && ($username === '' || $role === '')) {
        if ($stmt = @mysqli_prepare($connect, "SELECT username, role FROM users WHERE id = ? LIMIT 1")) {
            @mysqli_stmt_bind_param($stmt, 'i', $userId);
            @mysqli_stmt_execute($stmt);
            $res = @mysqli_stmt_get_result($stmt);
            if ($res && ($row = @mysqli_fetch_assoc($res))) {
                if ($username === '') {
                    $username = (string)($row['username'] ?? '');
                }
                if ($role === '') {
                    $role = (string)($row['role'] ?? '');
                }
            }
            @mysqli_stmt_close($stmt);
        }
    }
    if (!in_array($category, ['Email', 'OTP', 'Session', 'System'], true)) {
        $category = 'Session';
    }
    if (!in_array($status, ['Success', 'Failed'], true)) {
        $status = 'Failed';
    }
    // Human workflow results belong in Activity Logs. Failed attendance persistence is an operational failure.
    $operationalFailure = $status === 'Failed' && $description === 'Attendance punch could not be saved.';
    if ($category === 'System' && !$operationalFailure
        && in_array($role, ['SuperAdmin', 'Admin', 'User', 'Student'], true)
        && function_exists('logActivity')) {
        logActivity($connect, $userId, $username, $role,
            systemLogHumanActivityType($description), $description, 'Success');
        return;
    }
    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '';
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
    if ($ip === '::1') {
        $ip = '127.0.0.1';
    }
    $device = function_exists('activityDevice') ? activityDevice($userAgent) : '';
    $browser = function_exists('activityBrowser') ? activityBrowser($userAgent) : '';
    $os = function_exists('activityOs') ? activityOs($userAgent) : '';
    $description = mb_substr((string)$description, 0, 255);
    $sql = "INSERT INTO system_logs (user_id, username, role, log_category, description, log_status, ip_address, device, browser, os, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'issssssssss', $userId, $username, $role, $category, $description, $status, $ip, $device, $browser, $os, $userAgent);
        @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
    }
}

function logSystemOnce($connect, $onceKey, $userId, $username, $role, $category, $description, $status = 'Success') {
    static $seen = [];
    $onceKey = (string)$onceKey;
    if ($onceKey !== '') {
        if (isset($seen[$onceKey])) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['system_log_once'][$onceKey])) {
            $seen[$onceKey] = true;
            return;
        }
        $seen[$onceKey] = true;
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['system_log_once'][$onceKey] = 1;
        }
    }
    logSystem($connect, $userId, $username, $role, $category, $description, $status);
}

function logSystemEmail($connect, $userId, $username, $role, $label, $email, $sent) {
    $masked = systemLogMaskEmail($email);
    $description = $sent
        ? $label . ' accepted for delivery to ' . $masked . '.'
        : $label . ' could not be sent to ' . $masked . '.';
    logSystem($connect, $userId, $username, $role, 'Email', $description, $sent ? 'Success' : 'Failed');
}

function logExpiredFirstLoginCode($connect, $userId, $role) {
    $userId = (int)$userId;
    $expiredAt = (int)($_SESSION['setup_otp_expires'] ?? 0);
    $otpUser = (int)($_SESSION['setup_otp_user_id'] ?? 0);
    if ($userId <= 0 || $expiredAt <= 0 || $otpUser !== $userId || time() <= $expiredAt) {
        return;
    }
    logSystemOnce(
        $connect,
        'setup-otp-' . $userId . '-' . $expiredAt,
        $userId,
        (string)($_SESSION['auth_username'] ?? ''),
        (string)$role,
        'OTP',
        'First-login email code expired after 10 minutes.',
        'Success'
    );
}
