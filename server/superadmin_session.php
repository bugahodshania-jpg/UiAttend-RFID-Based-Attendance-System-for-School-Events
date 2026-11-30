<?php
/**
 * Exclusive Super Admin login session (first-come, first-served).
 *
 * Account authorization (role = SuperAdmin, approved, not blocked) is separate
 * from who currently holds the single active Super Admin session.
 * The lock lives in the database so a second browser or computer cannot bypass it.
 */

if (!defined('SUPERADMIN_SESSION_IDLE_SECONDS')) {
    define('SUPERADMIN_SESSION_IDLE_SECONDS', 900); // 15 minutes of inactivity
}
if (!defined('SUPERADMIN_SESSION_MAX_SECONDS')) {
    define('SUPERADMIN_SESSION_MAX_SECONDS', 14400); // 4 hours from sign-in
}

function superAdminSessionIdleSeconds() {
    return (int)SUPERADMIN_SESSION_IDLE_SECONDS;
}

function stretchSuperAdminPhpSession() {
    $idle = superAdminSessionIdleSeconds();
    if ($idle < 60) {
        $idle = 900;
    }
    @ini_set('session.gc_maxlifetime', (string)$idle);
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $params = session_get_cookie_params();
    $expire = time() + $idle;
    $path = $params['path'] !== '' ? $params['path'] : '/';
    @setcookie(session_name(), session_id(), $expire, $path, $params['domain'] ?? '', !empty($params['secure']), true);
}

function superAdminSessionTokenHash($token) {
    $token = (string)$token;
    if ($token === '') {
        return '';
    }
    return hash('sha256', $token);
}

function ensureSuperAdminSessionLock($connect) {
    static $ready = false;
    if ($ready || !$connect) {
        return;
    }
    $ready = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS superadmin_active_session (
            lock_id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            user_id INT NULL,
            session_token VARCHAR(64) NULL,
            acquired_at DATETIME NULL,
            last_seen_at DATETIME NULL,
            expires_at DATETIME NULL,
            INDEX idx_sa_session_user (user_id),
            INDEX idx_sa_session_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    @mysqli_query($connect, "ALTER TABLE superadmin_active_session MODIFY session_token VARCHAR(64) NULL");
    @mysqli_query(
        $connect,
        "INSERT IGNORE INTO superadmin_active_session
            (lock_id, user_id, session_token, acquired_at, last_seen_at, expires_at)
         VALUES (1, NULL, NULL, NULL, NULL, NULL)"
    );
}

function superAdminSessionLockRow($connect, $forUpdate = false) {
    if (!$connect) {
        return null;
    }
    ensureSuperAdminSessionLock($connect);
    $sql = "SELECT lock_id, user_id, session_token, acquired_at, last_seen_at, expires_at
            FROM superadmin_active_session
            WHERE lock_id = 1
            LIMIT 1";
    if ($forUpdate) {
        $sql .= " FOR UPDATE";
    }
    $res = @mysqli_query($connect, $sql);
    $row = ($res && ($fetched = @mysqli_fetch_assoc($res))) ? $fetched : null;
    if ($res instanceof mysqli_result) {
        @mysqli_free_result($res);
    }
    return $row;
}

function syncSuperAdminActiveStatus($connect) {
    if (!$connect || !@mysqli_begin_transaction($connect)) return false;
    $row = superAdminSessionLockRow($connect, true);
    if (!$row) {
        @mysqli_rollback($connect);
        return false;
    }
    $holderId = (int)($row['user_id'] ?? 0);
    if (empty($row['expires_at']) || strtotime($row['expires_at']) <= time()
        || empty($row['acquired_at']) || strtotime($row['acquired_at']) <= time() - SUPERADMIN_SESSION_MAX_SECONDS) $holderId = 0;
    $ok = @mysqli_query($connect, "UPDATE users SET is_superadmin_active = CASE WHEN id = " . $holderId . " THEN 1 ELSE 0 END WHERE role = 'SuperAdmin'");
    if (!$ok || !@mysqli_commit($connect)) {
        @mysqli_rollback($connect);
        return false;
    }
    return true;
}

function superAdminSessionIsLiveForUser($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    $live = false;
    $sql = "SELECT 1
            FROM superadmin_active_session
            WHERE lock_id = 1
              AND user_id = ?
              AND expires_at > NOW()
              AND acquired_at > DATE_SUB(NOW(), INTERVAL 14400 SECOND)
            LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $live = (bool)($res && @mysqli_fetch_assoc($res));
        @mysqli_stmt_close($stmt);
    }
    return $live;
}

function superAdminSessionLiveHolderId($connect) {
    if (!$connect) {
        return 0;
    }
    $sql = "SELECT user_id
            FROM superadmin_active_session
            WHERE lock_id = 1
              AND user_id IS NOT NULL
              AND expires_at > NOW()
              AND acquired_at > DATE_SUB(NOW(), INTERVAL 14400 SECOND)
            LIMIT 1";
    $res = @mysqli_query($connect, $sql);
    $id = 0;
    if ($res && ($row = @mysqli_fetch_assoc($res))) {
        $id = (int)($row['user_id'] ?? 0);
    }
    if ($res instanceof mysqli_result) {
        @mysqli_free_result($res);
    }
    return $id;
}

function superAdminSessionExpiredForUser($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    $expired = false;
    $sql = "SELECT 1
            FROM superadmin_active_session
            WHERE lock_id = 1
              AND user_id = ?
              AND expires_at IS NOT NULL
              AND (expires_at <= NOW() OR acquired_at <= DATE_SUB(NOW(), INTERVAL 14400 SECOND))
            LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $expired = (bool)($res && @mysqli_fetch_assoc($res));
        @mysqli_stmt_close($stmt);
    }
    return $expired;
}

function clearSuperAdminSessionLockRow($connect) {
    if (!$connect) {
        return;
    }
    @mysqli_query(
        $connect,
        "UPDATE superadmin_active_session
         SET user_id = NULL,
             session_token = NULL,
             acquired_at = NULL,
             last_seen_at = NULL,
             expires_at = NULL
         WHERE lock_id = 1"
    );
}

function releaseExpiredSuperAdminSession($connect) {
    if (!$connect) {
        return false;
    }
    ensureSuperAdminSessionLock($connect);
    if (!@mysqli_begin_transaction($connect)) return false;
    $row = superAdminSessionLockRow($connect, true);
    $expiredUserId = (int)($row['user_id'] ?? 0);
    if ($expiredUserId <= 0 || empty($row['expires_at'])
        || (strtotime($row['expires_at']) > time() && !empty($row['acquired_at'])
            && strtotime($row['acquired_at']) > time() - SUPERADMIN_SESSION_MAX_SECONDS)) {
        @mysqli_rollback($connect);
        return false;
    }
    $username = '';
    if ($stmt = @mysqli_prepare($connect, "SELECT username FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $expiredUserId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && ($u = @mysqli_fetch_assoc($res))) {
            $username = (string)($u['username'] ?? '');
        }
        @mysqli_stmt_close($stmt);
    }

    clearSuperAdminSessionLockRow($connect);
    $flagsCleared = @mysqli_query($connect, "UPDATE users SET is_superadmin_active = 0 WHERE role = 'SuperAdmin'");
    if (!$flagsCleared || !@mysqli_commit($connect)) {
        @mysqli_rollback($connect);
        return false;
    }
    if (function_exists('invalidateUserLoginSessions')) {
        invalidateUserLoginSessions($connect, $expiredUserId);
    }
    if (function_exists('logSystem')) {
        logSystem(
            $connect,
            $expiredUserId,
            $username,
            'SuperAdmin',
            'Session',
            'Super Admin session expired and the active slot was released (@' . ($username !== '' ? $username : ('#' . $expiredUserId)) . ')',
            'Success'
        );
    }
    return true;
}

function acquireSuperAdminSession($connect, $userId, $username) {
    $userId = (int)$userId;
    $username = (string)$username;
    if (!$connect || $userId <= 0) {
        return ['ok' => false, 'error' => 'sa_in_use'];
    }

    ensureSuperAdminSessionLock($connect);
    releaseExpiredSuperAdminSession($connect);

    $plainToken = bin2hex(random_bytes(32));
    $tokenHash = superAdminSessionTokenHash($plainToken);
    $idle = superAdminSessionIdleSeconds();

    if (!@mysqli_begin_transaction($connect)) {
        return ['ok' => false, 'error' => 'sa_in_use'];
    }

    $row = superAdminSessionLockRow($connect, true);
    if (!$row) {
        @mysqli_rollback($connect);
        return ['ok' => false, 'error' => 'sa_in_use'];
    }

    $holderId = (int)($row['user_id'] ?? 0);
    $expired = !superAdminSessionIsLiveForUser($connect, $holderId);
    // A verified sign-in to the same account replaces its previous browser session.
    // The old token stops working as soon as this transaction commits.
    if ($holderId > 0 && !$expired && $holderId !== $userId) {
        @mysqli_rollback($connect);
        if (function_exists('logSystem')) {
            logSystem(
                $connect,
                $userId,
                $username,
                'SuperAdmin',
                'Session',
                'Super Admin login denied because the active session is already in use (@' . $username . ')',
                'Failed'
            );
        }
        return ['ok' => false, 'error' => 'sa_in_use'];
    }

    if ($holderId > 0 && $expired) {
        if (function_exists('invalidateUserLoginSessions')) {
            invalidateUserLoginSessions($connect, $holderId);
        }
    }

    $sql = "UPDATE superadmin_active_session
            SET user_id = ?,
                session_token = ?,
                acquired_at = NOW(),
                last_seen_at = NOW(),
                expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND)
            WHERE lock_id = 1";
    $ok = false;
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'isi', $userId, $tokenHash, $idle);
        $ok = (bool)@mysqli_stmt_execute($stmt);
        $changed = $ok ? (int)@mysqli_stmt_affected_rows($stmt) : 0;
        @mysqli_stmt_close($stmt);
        $ok = $ok && $changed >= 0;
    }

    if (!$ok) {
        @mysqli_rollback($connect);
        return ['ok' => false, 'error' => 'sa_busy'];
    }

    // The account status mirrors the holder of the exclusive session.
    $flagsCleared = @mysqli_query($connect, "UPDATE users SET is_superadmin_active = 0 WHERE role = 'SuperAdmin'");
    $flagSet = false;
    if ($flagsCleared && ($flagStmt = @mysqli_prepare($connect, "UPDATE users SET is_superadmin_active = 1 WHERE id = ? AND role = 'SuperAdmin' AND is_active = 1 AND is_blocked = 0 AND approval_status = 'Approved'"))) {
        @mysqli_stmt_bind_param($flagStmt, 'i', $userId);
        $flagSet = @mysqli_stmt_execute($flagStmt) && @mysqli_stmt_affected_rows($flagStmt) === 1;
        @mysqli_stmt_close($flagStmt);
    }
    if (!$flagSet) {
        @mysqli_rollback($connect);
        return ['ok' => false, 'error' => 'sa_busy'];
    }

    if (!@mysqli_commit($connect)) {
        @mysqli_rollback($connect);
        return ['ok' => false, 'error' => 'sa_busy'];
    }

    if (function_exists('logSystem')) {
        logSystem(
            $connect,
            $userId,
            $username,
            'SuperAdmin',
            'Session',
            'Super Admin acquired the exclusive active session (@' . $username . ')',
            'Success'
        );
    }

    return ['ok' => true, 'token' => $plainToken];
}

function releaseSuperAdminSession($connect, $userId, $token = '', $reason = 'logout') {
    $userId = (int)$userId;
    $tokenHash = superAdminSessionTokenHash($token);
    if (!$connect || $userId <= 0 || $tokenHash === '') {
        return false;
    }
    ensureSuperAdminSessionLock($connect);

    if (!@mysqli_begin_transaction($connect)) return false;
    $row = superAdminSessionLockRow($connect, true);
    if ((int)($row['user_id'] ?? 0) !== $userId || !hash_equals((string)($row['session_token'] ?? ''), $tokenHash)) {
        @mysqli_rollback($connect);
        return false;
    }

    $cleared = @mysqli_query($connect, "UPDATE superadmin_active_session
        SET user_id = NULL, session_token = NULL, acquired_at = NULL, last_seen_at = NULL, expires_at = NULL
        WHERE lock_id = 1 AND user_id = " . $userId);
    if (!$cleared || @mysqli_affected_rows($connect) !== 1) {
        @mysqli_rollback($connect);
        return false;
    }

    $flagsCleared = @mysqli_query($connect, "UPDATE users SET is_superadmin_active = 0 WHERE role = 'SuperAdmin'");
    if (!$flagsCleared || !@mysqli_commit($connect)) {
        @mysqli_rollback($connect);
        return false;
    }

    $username = '';
    if ($stmt = @mysqli_prepare($connect, "SELECT username FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && ($u = @mysqli_fetch_assoc($res))) {
            $username = (string)($u['username'] ?? '');
        }
        @mysqli_stmt_close($stmt);
    }

    if (function_exists('logSystem')) {
        $label = ($reason === 'logout') ? 'logged out and released' : 'released';
        logSystem(
            $connect,
            $userId,
            $username,
            'SuperAdmin',
            'Session',
            'Super Admin ' . $label . ' the exclusive active session (@' . ($username !== '' ? $username : ('#' . $userId)) . ')',
            'Success'
        );
    }
    return true;
}

function superAdminSessionIsHeldBy($connect, $userId, $token) {
    $userId = (int)$userId;
    $tokenHash = superAdminSessionTokenHash($token);
    if (!$connect || $userId <= 0 || $tokenHash === '') {
        return false;
    }
    ensureSuperAdminSessionLock($connect);

    $sql = "SELECT user_id
            FROM superadmin_active_session
            WHERE lock_id = 1
              AND user_id = ?
              AND TRIM(session_token) = ?
              AND expires_at > NOW()
              AND acquired_at > DATE_SUB(NOW(), INTERVAL 14400 SECOND)
            LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'is', $userId, $tokenHash);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $ok = ($res && @mysqli_fetch_assoc($res));
        @mysqli_stmt_close($stmt);
        return (bool)$ok;
    }
    return false;
}

function touchSuperAdminSession($connect, $userId, $token) {
    $userId = (int)$userId;
    $tokenHash = superAdminSessionTokenHash($token);
    $idle = superAdminSessionIdleSeconds();
    if (!$connect || $userId <= 0 || $tokenHash === '') {
        return false;
    }
    $sql = "UPDATE superadmin_active_session
            SET last_seen_at = NOW(),
                expires_at = LEAST(DATE_ADD(NOW(), INTERVAL ? SECOND), DATE_ADD(acquired_at, INTERVAL 14400 SECOND))
            WHERE lock_id = 1
              AND user_id = ?
              AND TRIM(session_token) = ?
              AND expires_at > NOW()
              AND acquired_at > DATE_SUB(NOW(), INTERVAL 14400 SECOND)";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'iis', $idle, $userId, $tokenHash);
        $ok = (bool)@mysqli_stmt_execute($stmt);
        $changed = $ok ? (int)@mysqli_stmt_affected_rows($stmt) : 0;
        @mysqli_stmt_close($stmt);
        if (!$ok || ($changed < 1 && !superAdminSessionIsLiveForUser($connect, $userId))) {
            return false;
        }
        $sqlSess = "UPDATE user_sessions
                    SET expires_at = LEAST(DATE_ADD(NOW(), INTERVAL ? SECOND), DATE_ADD(created_at, INTERVAL 14400 SECOND))
                    WHERE user_id = ? AND is_active = 1";
        if ($sessStmt = @mysqli_prepare($connect, $sqlSess)) {
            @mysqli_stmt_bind_param($sessStmt, 'ii', $idle, $userId);
            @mysqli_stmt_execute($sessStmt);
            @mysqli_stmt_close($sessStmt);
        }
        stretchSuperAdminPhpSession();
        return true;
    }
    return false;
}

function superAdminLoginUrl($error = '') {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (stripos($script, '/SuperAdmin/') !== false || stripos($script, '/Admin/') !== false || stripos($script, '/User/') !== false) {
        $url = '../login.php';
    } elseif (stripos($script, '/server/') !== false) {
        $url = '../views/login.php';
    } else {
        $url = './login.php';
    }
    if ($error !== '') {
        $url .= '?error=' . rawurlencode($error);
    }
    return $url;
}

function clearPhpAuthSession() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    unset(
        $_SESSION['auth_user_id'],
        $_SESSION['auth_username'],
        $_SESSION['auth_role'],
        $_SESSION['auth_session_token'],
        $_SESSION['auth_started_at'],
        $_SESSION['sa_session_token'],
        $_SESSION['onboarding_prompt_seen']
    );
}

function configureAuthSessionCookie() {
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }
    $params = session_get_cookie_params();
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || !empty($params['secure']);
    $sameSite = $params['samesite'] ?? 'Lax';
    if ($sameSite === '') {
        $sameSite = 'Lax';
    }
    @session_set_cookie_params([
        'lifetime' => (int)($params['lifetime'] ?? 0),
        'path' => '/',
        'domain' => (string)($params['domain'] ?? ''),
        'secure' => $secure,
        'httponly' => true,
        'samesite' => $sameSite,
    ]);
}

function skipSuperAdminExclusiveSessionEnforce() {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (stripos($script, '/logout.php') !== false) {
        return true;
    }
    // Never treat visiting/signing in on the login page as an idle timeout.
    if (stripos($script, '/login.php') !== false) {
        return true;
    }
    if (stripos($script, '/setup_password.php') !== false) {
        return true;
    }
    return false;
}

function enforceSuperAdminExclusiveSession($connect) {
    if (skipSuperAdminExclusiveSessionEnforce()) {
        return;
    }
    configureAuthSessionCookie();
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    if (($_SESSION['auth_role'] ?? '') !== 'SuperAdmin') {
        return;
    }
    if (!empty($_SESSION['setup_link_flow'])) {
        return;
    }

    $userId = (int)($_SESSION['auth_user_id'] ?? 0);
    $token = (string)($_SESSION['sa_session_token'] ?? '');
    if ($userId <= 0 || !$connect) {
        clearPhpAuthSession();
        header('Location: ' . superAdminLoginUrl());
        exit();
    }

    $blocked = 0;
    $role = '';
    if ($stmt = @mysqli_prepare($connect, "SELECT role, IFNULL(is_blocked, 0) AS is_blocked FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && ($row = @mysqli_fetch_assoc($res))) {
            $role = (string)($row['role'] ?? '');
            $blocked = (int)($row['is_blocked'] ?? 0);
        }
        @mysqli_stmt_close($stmt);
    }
    if ($role !== 'SuperAdmin' || $blocked === 1) {
        releaseSuperAdminSession($connect, $userId, $token, 'invalidated');
        clearPhpAuthSession();
        header('Location: ' . superAdminLoginUrl($blocked === 1 ? 'blocked' : ''));
        exit();
    }

    // Password sign-in precedes the required email OTP for a provisioned account.
    // The Super Admin slot is claimed only after that OTP succeeds.
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (basename($script) === 'first_login_otp.php'
        && (int)($_SESSION['post_setup_otp_user'] ?? 0) === $userId
        && function_exists('userRequiresPostSetupOtp')
        && userRequiresPostSetupOtp($connect, $userId)) {
        return;
    }

    if (superAdminSessionIsHeldBy($connect, $userId, $token)) {
        if (function_exists('portalSessionIsActivityRequest') && !portalSessionIsActivityRequest()) {
            return;
        }
        if (!touchSuperAdminSession($connect, $userId, $token)) {
            clearPhpAuthSession();
            header('Location: ' . superAdminLoginUrl());
            exit();
        }
        return;
    }

    $holderId = superAdminSessionLiveHolderId($connect);
    if ($holderId > 0 && $holderId !== $userId) {
        clearPhpAuthSession();
        header('Location: ' . superAdminLoginUrl('sa_in_use'));
        exit();
    }

    $idleExpired = superAdminSessionExpiredForUser($connect, $userId);
    releaseExpiredSuperAdminSession($connect);
    clearPhpAuthSession();
    header('Location: ' . superAdminLoginUrl($idleExpired ? 'sa_session_expired' : ''));
    exit();
}
