<?php
function ensureAccountSetupColumns($connect) {
    static $done = false;
    if ($done || !$connect) {
        return;
    }
    $done = true;
    foreach (['must_change_password', 'setup_required', 'email_verified', 'post_setup_otp'] as $col) {
        $res = @mysqli_query($connect, "SHOW COLUMNS FROM users LIKE '" . $col . "'");
        $missing = $res && mysqli_num_rows($res) === 0;
        if ($res instanceof mysqli_result) {
            mysqli_free_result($res);
        }
        if ($missing) {
            @mysqli_query($connect, "ALTER TABLE users ADD COLUMN `" . $col . "` TINYINT(1) NOT NULL DEFAULT 0");
            if ($col === 'email_verified') {
                @mysqli_query(
                    $connect,
                    "UPDATE users
                     SET email_verified = 1
                     WHERE IFNULL(setup_required, 0) = 0
                       AND TRIM(IFNULL(first_name, '')) <> ''
                       AND TRIM(IFNULL(last_name, '')) <> ''"
                );
            }
        }
    }
    ensureAccountSetupTokenTable($connect);
}

if (!defined('ACCOUNT_SETUP_TOKEN_TTL')) {
    define('ACCOUNT_SETUP_TOKEN_TTL', 900); // 15 minutes
}
if (!defined('ACCOUNT_SETUP_RESEND_COOLDOWN')) {
    define('ACCOUNT_SETUP_RESEND_COOLDOWN', 120); // 2 minutes
}

function ensureAccountSetupTokenTable($connect) {
    static $ready = false;
    if ($ready || !$connect) {
        return;
    }
    $ready = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS account_setup_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_setup_token_hash (token_hash),
            INDEX idx_setup_token_user (user_id),
            INDEX idx_setup_token_expires (expires_at),
            CONSTRAINT fk_setup_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function hashPasswordForStorage($password) {
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    return password_hash((string)$password, $algo);
}

function placeholderPasswordHash() {
    return hashPasswordForStorage(bin2hex(random_bytes(32)));
}

function generateTemporaryAccountPassword() {
    $groups = [
        'ABCDEFGHJKLMNPQRSTUVWXYZ',
        'abcdefghijkmnopqrstuvwxyz',
        '23456789',
        '!@#$%'
    ];
    $all = implode('', $groups);
    $characters = [];
    foreach ($groups as $group) {
        $characters[] = $group[random_int(0, strlen($group) - 1)];
    }
    while (count($characters) < 16) {
        $characters[] = $all[random_int(0, strlen($all) - 1)];
    }
    for ($i = count($characters) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$characters[$i], $characters[$j]] = [$characters[$j], $characters[$i]];
    }
    return implode('', $characters);
}

function expectedNewAccountTemporaryPassword($username, $month = '') {
    if (!preg_match('/^([a-z]+)_([a-z]+)$/', (string)$username, $parts)) {
        return '';
    }
    $month = $month === '' ? date('m') : (string)$month;
    if (!preg_match('/^(0[1-9]|1[0-2])$/', $month)) {
        return '';
    }
    return ucfirst($parts[1]) . '_' . ucfirst($parts[2]) . $month;
}

function reissueTemporaryAccountPassword($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) return null;
    $user = null;
    if ($stmt = mysqli_prepare($connect, "SELECT username, role, setup_required FROM users WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    if (!$user || !in_array($user['role'], ['Admin', 'SuperAdmin'], true) || (int)$user['setup_required'] !== 1) return null;
    $temporaryPassword = generateTemporaryAccountPassword();
    $hash = hashPasswordForStorage($temporaryPassword);
    if (!$stmt = mysqli_prepare($connect, "UPDATE users SET password_hash = ?, must_change_password = 1, email_verified = 0, updated_at = NOW() WHERE id = ?")) return null;
    mysqli_stmt_bind_param($stmt, 'si', $hash, $userId);
    $saved = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if (!$saved) return null;
    invalidateAllAccountSetupTokensForUser($connect, $userId);
    if (function_exists('invalidateUserLoginSessions')) invalidateUserLoginSessions($connect, $userId);
    if (function_exists('logActivity') && session_status() === PHP_SESSION_ACTIVE) {
        logActivity($connect, (int)($_SESSION['auth_user_id'] ?? 0), (string)($_SESSION['auth_username'] ?? ''), (string)($_SESSION['auth_role'] ?? ''), 'Security', 'Reissued a temporary password for @' . $user['username'], 'Success');
    }
    return ['username' => (string)$user['username'], 'password' => $temporaryPassword, 'role' => (string)$user['role']];
}

function uiattendPublicBaseUrl() {
    $configured = '';
    if (defined('UIATTEND_PUBLIC_URL')) {
        $configured = rtrim((string)UIATTEND_PUBLIC_URL, '/');
    }
    if ($configured === '' && !empty($GLOBALS['UIATTEND_PUBLIC_URL'])) {
        $configured = rtrim((string)$GLOBALS['UIATTEND_PUBLIC_URL'], '/');
    }
    if ($configured !== '') {
        return $configured;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = '';
    if (preg_match('#^(.*?)/views/#', $script, $m)) {
        $basePath = $m[1];
    } elseif (preg_match('#^(.*?)/server/#', $script, $m)) {
        $basePath = $m[1];
    } else {
        $basePath = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($basePath === '/' || $basePath === '\\' || $basePath === '.') {
            $basePath = '';
        }
    }
    return $scheme . '://' . $host . $basePath;
}

function accountSetupLinkUrl($plainToken) {
    return uiattendPublicBaseUrl() . '/views/setup_password.php?token=' . rawurlencode((string)$plainToken);
}

function accountSetupLoginLinkUrl() {
    return uiattendPublicBaseUrl() . '/views/login.php';
}

function userRequiresPostSetupOtp($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    ensureAccountSetupColumns($connect);
    $required = false;
    if ($stmt = @mysqli_prepare($connect, "SELECT IFNULL(post_setup_otp, 0) AS post_setup_otp FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $row = $res ? @mysqli_fetch_assoc($res) : null;
        $required = $row && (int)$row['post_setup_otp'] === 1;
        @mysqli_stmt_close($stmt);
    }
    return $required;
}

function setPostSetupOtpRequired($connect, $userId, $required) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    ensureAccountSetupColumns($connect);
    $value = $required ? 1 : 0;
    if (!$stmt = @mysqli_prepare($connect, "UPDATE users SET post_setup_otp = ?, updated_at = NOW() WHERE id = ?")) {
        return false;
    }
    @mysqli_stmt_bind_param($stmt, 'ii', $value, $userId);
    $ok = @mysqli_stmt_execute($stmt);
    @mysqli_stmt_close($stmt);
    return (bool)$ok;
}

function provisionAccountCredentialsEmail($connect, $userId, $publicUserId, $email, $username, $role, $temporaryPassword) {
    require_once __DIR__ . '/send_otp_mail.php';
    if (!function_exists('send_temporary_credentials_email')) {
        return false;
    }
    $sent = send_temporary_credentials_email(
        $email,
        $publicUserId,
        $username,
        $temporaryPassword,
        accountSetupLoginLinkUrl()
    );
    if (function_exists('logSystemEmail')) {
        logSystemEmail($connect, (int)$userId, (string)$username, (string)$role, 'Account credentials', (string)$email, (bool)$sent);
    }
    return (bool)$sent;
}

function notifyRegistrationApproved($connect, $targetEmail, $targetName, $targetUsername, $actorId, $actorName, $actorRole) {
    require_once __DIR__ . '/send_otp_mail.php';
    $sent = false;
    if (function_exists('send_registration_approved_email')) {
        $sent = (bool)send_registration_approved_email(
            $targetEmail,
            $targetName,
            $targetUsername,
            accountSetupLoginLinkUrl()
        );
    }
    if (function_exists('logSystemEmail')) {
        logSystemEmail($connect, (int)$actorId, (string)$actorName, (string)$actorRole, 'Account approval', (string)$targetEmail, $sent);
    }
    return $sent;
}

function accountSetupTokenHash($plainToken) {
    $plainToken = trim((string)$plainToken);
    if ($plainToken === '') {
        return '';
    }
    return hash('sha256', $plainToken);
}

function expireUnusedAccountSetupTokens($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return;
    }
    ensureAccountSetupTokenTable($connect);
    if ($stmt = @mysqli_prepare(
        $connect,
        "UPDATE account_setup_tokens
         SET expires_at = NOW()
         WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW()"
    )) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $cleared = @mysqli_stmt_affected_rows($stmt);
        @mysqli_stmt_close($stmt);
        if ($cleared > 0 && function_exists('logSystem')) {
            logSystem($connect, $userId, '', '', 'Session', 'Unused account-setup links were cleared.', 'Success');
        }
    }
}

function accountSetupTokenIssuedRecently($connect, $userId, $seconds = ACCOUNT_SETUP_RESEND_COOLDOWN) {
    $userId = (int)$userId;
    $seconds = (int)$seconds;
    if (!$connect || $userId <= 0) {
        return false;
    }
    ensureAccountSetupTokenTable($connect);
    $recent = false;
    $sql = "SELECT 1
            FROM account_setup_tokens
            WHERE user_id = ?
              AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
            LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'ii', $userId, $seconds);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $recent = (bool)($res && @mysqli_fetch_assoc($res));
        @mysqli_stmt_close($stmt);
    }
    return $recent;
}

function issueAccountSetupToken($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return '';
    }
    ensureAccountSetupTokenTable($connect);
    expireUnusedAccountSetupTokens($connect, $userId);

    $plain = bin2hex(random_bytes(32));
    $tokenHash = accountSetupTokenHash($plain);
    $ttl = (int)ACCOUNT_SETUP_TOKEN_TTL;
    $sql = "INSERT INTO account_setup_tokens (user_id, token_hash, expires_at, used_at)
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NULL)";
    $ok = false;
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'isi', $userId, $tokenHash, $ttl);
        $ok = (bool)@mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
    }
    return $ok ? $plain : '';
}

function findAccountSetupTokenRow($connect, $plainToken) {
    $tokenHash = accountSetupTokenHash($plainToken);
    if (!$connect || $tokenHash === '') {
        return null;
    }
    ensureAccountSetupTokenTable($connect);
    $sql = "SELECT t.id, t.user_id, t.used_at, t.expires_at, u.username, u.email, u.role,
                   IFNULL(u.is_superadmin_active, 0) AS is_superadmin_active,
                   IFNULL(u.must_change_password, 0) AS must_change_password,
                   IFNULL(u.setup_required, 0) AS setup_required,
                   IFNULL(u.email_verified, 0) AS email_verified
            FROM account_setup_tokens t
            INNER JOIN users u ON u.id = t.user_id
            WHERE t.token_hash = ?
            LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 's', $tokenHash);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $row = ($res && ($fetched = @mysqli_fetch_assoc($res))) ? $fetched : null;
        @mysqli_stmt_close($stmt);
        return $row;
    }
    return null;
}

function accountSetupTokenWasConsumed(array $row, $connect = null) {
    if (!empty($row['used_at'])) {
        return true;
    }
    $userId = (int)($row['user_id'] ?? 0);
    if ($connect && $userId > 0) {
        $needs = getAccountSetupNeeds($connect, $userId);
        if (empty($needs['any'])) {
            return true;
        }
    }
    return false;
}

function lookupValidSetupToken($connect, $plainToken) {
    $row = findAccountSetupTokenRow($connect, $plainToken);
    if (!$row) {
        return null;
    }
    $userId = (int)($row['user_id'] ?? 0);
    if (accountSetupTokenWasConsumed($row, $connect)) {
        if ($userId > 0) {
            invalidateAllAccountSetupTokensForUser($connect, $userId);
        }
        return null;
    }
    if ($stmt = @mysqli_prepare(
        $connect,
        "SELECT 1 FROM account_setup_tokens WHERE id = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1"
    )) {
        $tokenId = (int)$row['id'];
        @mysqli_stmt_bind_param($stmt, 'i', $tokenId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $stillValid = (bool)($res && @mysqli_fetch_assoc($res));
        @mysqli_stmt_close($stmt);
        if (!$stillValid) {
            if (function_exists('logSystemOnce')) {
                logSystemOnce(
                    $connect,
                    'setup-link-' . (int)$row['id'],
                    (int)($row['user_id'] ?? 0),
                    (string)($row['username'] ?? ''),
                    (string)($row['role'] ?? ''),
                    'Session',
                    'Account-setup link expired.',
                    'Success'
                );
            }
            return null;
        }
    } else {
        return null;
    }
    return $row;
}

function consumeAccountSetupToken($connect, $tokenId) {
    $tokenId = (int)$tokenId;
    if (!$connect || $tokenId <= 0) {
        return false;
    }
    $sql = "UPDATE account_setup_tokens
            SET used_at = NOW(),
                expires_at = LEAST(expires_at, NOW())
            WHERE id = ?
              AND used_at IS NULL";
    $changed = 0;
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'i', $tokenId);
        @mysqli_stmt_execute($stmt);
        $changed = (int)@mysqli_stmt_affected_rows($stmt);
        @mysqli_stmt_close($stmt);
    }
    return $changed === 1;
}

function invalidateAllAccountSetupTokensForUser($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return;
    }
    ensureAccountSetupTokenTable($connect);
    if ($stmt = @mysqli_prepare(
        $connect,
        "UPDATE account_setup_tokens
         SET used_at = IFNULL(used_at, NOW()),
             expires_at = LEAST(expires_at, NOW())
         WHERE user_id = ?"
    )) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
    }
}

function userNeedsSetupLinkToLogin($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    ensureAccountSetupColumns($connect);
    $sql = "SELECT 1
            FROM users u
            WHERE u.id = ?
              AND IFNULL(u.must_change_password, 0) = 1
              AND IFNULL(u.setup_required, 0) = 1
              AND EXISTS (
                  SELECT 1 FROM account_setup_tokens t WHERE t.user_id = u.id
              )
            LIMIT 1";
    $needs = false;
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $needs = (bool)($res && @mysqli_fetch_assoc($res));
        @mysqli_stmt_close($stmt);
    }
    return $needs;
}

function userCanReceiveSetupLink($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    ensureAccountSetupColumns($connect);
    $sql = "SELECT 1
            FROM users u
            WHERE u.id = ?
              AND IFNULL(u.must_change_password, 0) = 1
              AND IFNULL(u.setup_required, 0) = 1
            LIMIT 1";
    $ok = false;
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $ok = (bool)($res && @mysqli_fetch_assoc($res));
        @mysqli_stmt_close($stmt);
    }
    return $ok;
}

function sendAccountSetupInvite($connect, $userId, $respectCooldown = false) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return ['ok' => false, 'sent' => false, 'rate_limited' => false, 'reason' => 'invalid'];
    }
    // Setup links are only for accounts that still have to create their password.
    if (!userCanReceiveSetupLink($connect, $userId)) {
        return ['ok' => false, 'sent' => false, 'rate_limited' => false, 'reason' => 'not_needed'];
    }
    if ($respectCooldown && accountSetupTokenIssuedRecently($connect, $userId)) {
        return ['ok' => true, 'sent' => false, 'rate_limited' => true];
    }

    $email = loadAccountSetupEmail($connect, $userId);
    $username = '';
    if ($stmt = @mysqli_prepare($connect, "SELECT username FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && ($row = @mysqli_fetch_assoc($res))) {
            $username = (string)($row['username'] ?? '');
        }
        @mysqli_stmt_close($stmt);
    }

    $plain = issueAccountSetupToken($connect, $userId);
    if ($plain === '') {
        if (function_exists('logSystemEmail')) {
            logSystemEmail($connect, $userId, $username, '', 'Account-setup link', $email, false);
        }
        return ['ok' => false, 'sent' => false, 'rate_limited' => false];
    }

    require_once __DIR__ . '/send_otp_mail.php';
    $link = accountSetupLinkUrl($plain);
    $sent = send_account_setup_email($email, $username, $link);
    if (function_exists('logSystemEmail')) {
        logSystemEmail($connect, $userId, $username, '', 'Account-setup link', $email, (bool)$sent);
    }
    return ['ok' => $sent, 'sent' => $sent, 'rate_limited' => false];
}

function requestAccountSetupLinkByEmail($connect, $email) {
    $email = trim((string)$email);
    if (!$connect || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return true;
    }
    $userId = 0;
    if ($stmt = @mysqli_prepare($connect, "SELECT id FROM users WHERE email = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 's', $email);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && ($row = @mysqli_fetch_assoc($res))) {
            $userId = (int)($row['id'] ?? 0);
        }
        @mysqli_stmt_close($stmt);
    }
    if ($userId > 0) {
        $role = '';
        if ($stmt = @mysqli_prepare($connect, "SELECT role FROM users WHERE id = ? LIMIT 1")) {
            @mysqli_stmt_bind_param($stmt, 'i', $userId);
            @mysqli_stmt_execute($stmt);
            $res = @mysqli_stmt_get_result($stmt);
            if ($res && ($row = @mysqli_fetch_assoc($res))) $role = (string)$row['role'];
            @mysqli_stmt_close($stmt);
        }
        // Accounts provisioned with a temporary password have no setup token to resend.
        if (!in_array($role, ['Admin', 'SuperAdmin'], true) || userNeedsSetupLinkToLogin($connect, $userId)) {
            sendAccountSetupInvite($connect, $userId, true);
        }
    }
    return true;
}

function isStrongAccountPassword($password) {
    if (strlen($password) < 8 || strlen($password) > 50) return false;
    if (preg_match('/\s/', $password)) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
    return true;
}

function activateAuthSessionAfterSetup($connect, $userId, $username, $role) {
    $userId = (int)$userId;
    $username = (string)$username;
    $role = (string)$role;
    if ($userId <= 0) {
        return ['ok' => false, 'error' => 'save'];
    }
    if (session_status() === PHP_SESSION_NONE) {
        if (function_exists('configureAuthSessionCookie')) {
            configureAuthSessionCookie();
        }
        session_start();
    }

    $saToken = '';
    if ($role === 'SuperAdmin' && function_exists('acquireSuperAdminSession')) {
        $claim = acquireSuperAdminSession($connect, $userId, $username);
        if (empty($claim['ok'])) {
            return ['ok' => false, 'error' => ((($claim['error'] ?? '') === 'sa_busy') ? 'sa_busy' : 'sa_in_use')];
        }
        $saToken = (string)($claim['token'] ?? '');
    }

    session_regenerate_id(true);
    $newToken = bin2hex(random_bytes(24));
    $_SESSION['auth_session_token'] = $newToken;
    $idleSeconds = portalSessionIdleSeconds($role);
    $updated = false;
    $sqlReset = "UPDATE user_sessions
                 SET failed_attempts = 0, locked_until = NULL, lock_stage = 0, is_active = 1, created_at = NOW(),
                     expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND), session_token = ?
                 WHERE user_id = ?";
    if ($stmtReset = @mysqli_prepare($connect, $sqlReset)) {
        @mysqli_stmt_bind_param($stmtReset, 'isi', $idleSeconds, $newToken, $userId);
        @mysqli_stmt_execute($stmtReset);
        $updated = ((int)@mysqli_stmt_affected_rows($stmtReset)) > 0;
        @mysqli_stmt_close($stmtReset);
    }
    if (!$updated) {
        $sqlIns = "INSERT INTO user_sessions (user_id, session_token, created_at, expires_at, is_active, failed_attempts, locked_until, lock_stage)
                   VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? SECOND), 1, 0, NULL, 0)";
        if ($stmtIns = @mysqli_prepare($connect, $sqlIns)) {
            @mysqli_stmt_bind_param($stmtIns, 'isi', $userId, $newToken, $idleSeconds);
            @mysqli_stmt_execute($stmtIns);
            @mysqli_stmt_close($stmtIns);
        }
    }

    unset($_SESSION['lock_user_id'], $_SESSION['lock_username']);
    $_SESSION['auth_user_id'] = $userId;
    $_SESSION['auth_username'] = $username;
    $_SESSION['auth_role'] = $role;
    $_SESSION['auth_started_at'] = time();
    unset($_SESSION['onboarding_prompt_seen']);
    if ($role === 'SuperAdmin') {
        $_SESSION['sa_session_token'] = $saToken;
        if (function_exists('stretchSuperAdminPhpSession')) {
            stretchSuperAdminPhpSession();
        }
    } else {
        unset($_SESSION['sa_session_token']);
    }
    return ['ok' => true];
}

function isSetupLinkFlow() {
    return !empty($_SESSION['setup_link_flow']);
}

function beginSetupLinkWizardSession($userId, $username, $role, $tokenId = 0) {
    $userId = (int)$userId;
    if (session_status() === PHP_SESSION_NONE) {
        if (function_exists('configureAuthSessionCookie')) {
            configureAuthSessionCookie();
        }
        session_start();
    }
    $_SESSION['setup_link_flow'] = 1;
    $_SESSION['setup_token_id'] = (int)$tokenId;
    $_SESSION['auth_user_id'] = $userId;
    $_SESSION['auth_username'] = (string)$username;
    $_SESSION['auth_role'] = (string)$role;
    $_SESSION['onboarding_prompt_seen'] = 1;
    unset($_SESSION['sa_session_token'], $_SESSION['lock_user_id'], $_SESSION['lock_username']);
}

function invalidateAccountSetupToken($connect, $tokenId) {
    $tokenId = (int)$tokenId;
    if (!$connect || $tokenId <= 0) {
        return false;
    }
    $sql = "UPDATE account_setup_tokens
            SET used_at = NOW(), expires_at = LEAST(expires_at, NOW())
            WHERE id = ?
              AND used_at IS NULL";
    $changed = 0;
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'i', $tokenId);
        @mysqli_stmt_execute($stmt);
        $changed = (int)@mysqli_stmt_affected_rows($stmt);
        @mysqli_stmt_close($stmt);
    }
    return $changed === 1;
}

function invalidateSetupTokenFromSession($connect) {
    $userId = (int)($_SESSION['auth_user_id'] ?? 0);
    if ($connect && $userId > 0) {
        invalidateAllAccountSetupTokensForUser($connect, $userId);
    }
    $tokenId = (int)($_SESSION['setup_token_id'] ?? 0);
    if ($connect && $tokenId > 0) {
        invalidateAccountSetupToken($connect, $tokenId);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        unset($_SESSION['setup_token_id']);
    }
}

function finishSetupLinkAndGoToLogin($error = '', $connect = null) {
    $userId = (int)($_SESSION['auth_user_id'] ?? 0);
    if ($connect && $userId > 0) {
        invalidateAllAccountSetupTokensForUser($connect, $userId);
        if (function_exists('invalidateUserLoginSessions')) invalidateUserLoginSessions($connect, $userId);
    }
    if ($connect) {
        invalidateSetupTokenFromSession($connect);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        unset(
            $_SESSION['auth_user_id'],
            $_SESSION['auth_username'],
            $_SESSION['auth_role'],
            $_SESSION['auth_session_token'],
            $_SESSION['auth_started_at'],
            $_SESSION['sa_session_token'],
            $_SESSION['onboarding_prompt_seen'],
            $_SESSION['setup_link_flow'],
            $_SESSION['setup_link_otp_user'],
            $_SESSION['setup_token_id']
        );
        clearFirstLoginOtpSession();
    }
    $url = accountSetupViewUrl('login.php');
    if ($error === 'awaiting_privileges') {
        $url .= '?setup=complete&awaiting_privileges=1';
    } elseif ($error !== '') {
        $url .= '?error=' . rawurlencode($error);
    } else {
        $url .= '?setup=complete';
    }
    header('Location: ' . $url);
    exit();
}

function accountSetupViewUrl($file) {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('#/views/(Admin|User|SuperAdmin)/#', $script)) {
        return '../' . $file;
    }
    return './' . $file;
}

function accountSetupDashboardUrl($role) {
    if ($role === 'SuperAdmin') {
        return accountSetupViewUrl('SuperAdmin/SuperAdminDashboard.php');
    }
    if ($role === 'Admin') {
        return accountSetupViewUrl('Admin/AdminDashboard.php');
    }
    return accountSetupViewUrl('User/UserDashboard.php');
}

function accountSetupHasAddress($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    $complete = false;
    if ($stmt = mysqli_prepare($connect, "SELECT street, barangay, city_municipality FROM user_addresses WHERE user_id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        $complete = $row
            && trim((string)($row['street'] ?? '')) !== ''
            && trim((string)($row['barangay'] ?? '')) !== ''
            && trim((string)($row['city_municipality'] ?? '')) !== '';
    }
    return $complete;
}

function getAccountSetupNeeds($connect, $userId) {
    $needs = [
        'otp' => false,
        'profile' => false,
        'password' => false,
        'security' => false,
        'any' => false,
    ];
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return $needs;
    }

    ensureAccountSetupColumns($connect);

    $row = null;
    if ($stmt = mysqli_prepare($connect, "SELECT first_name, last_name, sex, date_of_birth, role, IFNULL(must_change_password, 0) AS must_change_password, IFNULL(setup_required, 0) AS setup_required, IFNULL(email_verified, 0) AS email_verified FROM users WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    if (!$row) {
        return $needs;
    }

    $nameMissing = trim((string)($row['first_name'] ?? '')) === '' || trim((string)($row['last_name'] ?? '')) === '';
    $detailsMissing = $nameMissing
        || trim((string)($row['sex'] ?? '')) === ''
        || trim((string)($row['date_of_birth'] ?? '')) === ''
        || !accountSetupHasAddress($connect, $userId);
    $isOrgAdmin = false;
    if ((string)($row['role'] ?? '') === 'Admin') {
        if (function_exists('ensureAttendanceAdminScopes')) ensureAttendanceAdminScopes($connect);
        if ($scopeStmt = mysqli_prepare($connect, "SELECT 1 FROM attendance_organization_admins WHERE user_id = ? LIMIT 1")) {
            mysqli_stmt_bind_param($scopeStmt, 'i', $userId);
            if (mysqli_stmt_execute($scopeStmt)) {
                $scopeRes = mysqli_stmt_get_result($scopeStmt);
                $isOrgAdmin = (bool)($scopeRes && mysqli_fetch_assoc($scopeRes));
            }
            mysqli_stmt_close($scopeStmt);
        }
    }
    $profileIncomplete = $nameMissing || $detailsMissing;
    $setupRequired = ((int)($row['setup_required'] ?? 0) === 1) || $nameMissing;
    $emailVerified = ((int)($row['email_verified'] ?? 0) === 1);
    if(function_exists('orgReady')&&orgReady($connect))$emailVerified=orgEmailVerified(orgOne($connect,'SELECT email,email_verified,verified_email FROM users WHERE id=?',[$userId])??[]);

    $hasSq = true;
    if ($setupRequired) {
        $hasSq = false;
        if ($stmtSq = mysqli_prepare($connect, "SELECT 1 FROM user_security_questions WHERE user_id = ? LIMIT 1")) {
            mysqli_stmt_bind_param($stmtSq, 'i', $userId);
            mysqli_stmt_execute($stmtSq);
            $resSq = mysqli_stmt_get_result($stmtSq);
            $hasSq = ($resSq && mysqli_fetch_assoc($resSq)) ? true : false;
            mysqli_stmt_close($stmtSq);
        }
    }

    $needs['otp'] = !$emailVerified;
    $needs['password'] = $setupRequired && ((int)($row['must_change_password'] ?? 0) === 1);
    $needs['profile'] = $profileIncomplete && ($setupRequired || $isOrgAdmin);
    $needs['security'] = $setupRequired && !$hasSq;
    $needs['any'] = $needs['otp'] || $needs['password'] || $needs['profile'] || $needs['security'];
    return $needs;
}

function accountSetupNextFile(array $needs) {
    if (!empty($needs['otp'])) {
        return 'first_login_otp.php';
    }
    if (!empty($needs['password'])) {
        return 'first_login_change_password.php';
    }
    if (!empty($needs['profile'])) {
        return 'complete_account_info.php';
    }
    if (!empty($needs['security'])) {
        return 'account_security_questions.php';
    }
    return '';
}

function clearAccountSetupRequired($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return;
    }
    ensureAccountSetupColumns($connect);
    if ($stmt = mysqli_prepare($connect, "UPDATE users SET setup_required = 0, must_change_password = 0 WHERE id = ?")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    invalidateAllAccountSetupTokensForUser($connect, $userId);
    invalidateSetupTokenFromSession($connect);
    clearFirstLoginOtpSession();

    // Provisioned Admin/SuperAdmin accounts must verify a fresh email OTP on their next sign-in.
    $role = '';
    if ($stmt = @mysqli_prepare($connect, "SELECT role FROM users WHERE id = ? LIMIT 1")) {
        @mysqli_stmt_bind_param($stmt, 'i', $userId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        if ($res && ($row = @mysqli_fetch_assoc($res))) {
            $role = (string)($row['role'] ?? '');
        }
        @mysqli_stmt_close($stmt);
    }
    if (in_array($role, ['Admin', 'SuperAdmin'], true)) {
        setPostSetupOtpRequired($connect, $userId, true);
    }
}

function isInactiveSuperAdminAccount($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    $role = '';
    $active = 0;
    if ($stmt = mysqli_prepare($connect, "SELECT role, IFNULL(is_superadmin_active, 0) AS is_superadmin_active FROM users WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $role = (string)($row['role'] ?? '');
            $active = (int)($row['is_superadmin_active'] ?? 0);
        }
        mysqli_stmt_close($stmt);
    }
    return $role === 'SuperAdmin' && $active !== 1;
}

function keepInactiveSuperAdminInactive($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return;
    }
    if ($stmt = mysqli_prepare($connect, "UPDATE users SET is_superadmin_active = 0 WHERE id = ? AND role = 'SuperAdmin' AND IFNULL(is_superadmin_active, 0) <> 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function keepInactiveSuperAdminBlocked($connect, $userId) {
    keepInactiveSuperAdminInactive($connect, $userId);
}

function endAuthSessionAndGoToLogin($error = '') {
    if (session_status() === PHP_SESSION_ACTIVE) {
        unset(
            $_SESSION['auth_user_id'],
            $_SESSION['auth_username'],
            $_SESSION['auth_role'],
            $_SESSION['auth_session_token'],
            $_SESSION['auth_started_at'],
            $_SESSION['sa_session_token'],
            $_SESSION['onboarding_prompt_seen'],
            $_SESSION['setup_link_flow'],
            $_SESSION['setup_link_otp_user'],
            $_SESSION['setup_token_id']
        );
        clearFirstLoginOtpSession();
    }
    $url = accountSetupViewUrl('login.php');
    if ($error !== '') {
        $url .= '?error=' . rawurlencode($error);
    }
    header('Location: ' . $url);
    exit();
}

function redirectWhenAccountSetupComplete($connect, $userId, $role) {
    clearAccountSetupRequired($connect, $userId);
    if (isSetupLinkFlow()) {
        finishSetupLinkAndGoToLogin('', $connect);
    }
    if ($role === 'SuperAdmin' && empty($_SESSION['sa_session_token'])) {
        $claim = acquireSuperAdminSession($connect, $userId, (string)($_SESSION['auth_username'] ?? ''));
        if (empty($claim['ok'])) {
            endAuthSessionAndGoToLogin((($claim['error'] ?? '') === 'sa_busy') ? 'sa_busy' : 'sa_in_use');
        }
        $_SESSION['sa_session_token'] = (string)$claim['token'];
    }
    header('Location: ' . accountSetupDashboardUrl($role));
    exit();
}

function superAdminReadyForPrivilegeTransfer(array $u) {
    if ((string)($u['role'] ?? '') !== 'SuperAdmin') {
        return false;
    }
    if ((int)($u['is_superadmin_active'] ?? 0) === 1) {
        return false;
    }
    if ((int)($u['is_blocked'] ?? 0) === 1) {
        return false;
    }
    $hasLoggedIn = (int)($u['has_logged_in'] ?? 0) === 1;
    $profileComplete = trim((string)($u['first_name'] ?? '')) !== '' && trim((string)($u['last_name'] ?? '')) !== '';
    $hasSecurity = (int)($u['has_security_questions'] ?? 0) === 1;
    return $hasLoggedIn && $profileComplete && $hasSecurity;
}

function resetFirstLoginToEmailVerification($connect, $userId) {
    $userId = (int)$userId;
    unset($_SESSION['onboarding_prompt_seen']);
    if (!$connect || $userId <= 0) {
        return;
    }
    $needs = getAccountSetupNeeds($connect, $userId);
    if (empty($needs['any'])) {
        return;
    }
    ensureAccountSetupColumns($connect);
    if ($stmt = mysqli_prepare($connect, "UPDATE users SET email_verified = 0, updated_at = NOW() WHERE id = ?")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function maskAccountEmail($email) {
    $email = trim((string)$email);
    $pos = strpos($email, '@');
    if ($pos === false) {
        return $email;
    }
    $local = substr($email, 0, $pos);
    $domain = substr($email, $pos);
    if (strlen($local) <= 2) {
        return str_repeat('*', strlen($local)) . $domain;
    }
    return substr($local, 0, 2) . str_repeat('*', strlen($local) - 2) . $domain;
}

function clearFirstLoginOtpSession() {
    unset(
        $_SESSION['setup_otp'],
        $_SESSION['setup_otp_expires'],
        $_SESSION['setup_otp_user_id'],
        $_SESSION['setup_otp_email']
    );
}

function loadAccountSetupEmail($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return '';
    }
    $email = '';
    if ($stmt = mysqli_prepare($connect, "SELECT email FROM users WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $email = trim((string)($row['email'] ?? ''));
        }
        mysqli_stmt_close($stmt);
    }
    return $email;
}

function markUserEmailVerified($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return false;
    }
    ensureAccountSetupColumns($connect);
    $ok = false;
    if ($stmt = mysqli_prepare($connect, "UPDATE users SET email_verified = 1, updated_at = NOW() WHERE id = ?")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    return $ok;
}

function firstLoginOtpExistsForUser($userId) {
    $userId = (int)$userId;
    if ($userId <= 0) {
        return false;
    }
    if (!isset($_SESSION['setup_otp'], $_SESSION['setup_otp_user_id'])) {
        return false;
    }
    if ((int)$_SESSION['setup_otp_user_id'] !== $userId) {
        return false;
    }
    return trim((string)$_SESSION['setup_otp']) !== '';
}

function firstLoginOtpIsValidForUser($userId) {
    $userId = (int)$userId;
    if ($userId <= 0) {
        return false;
    }
    if (!isset($_SESSION['setup_otp'], $_SESSION['setup_otp_expires'], $_SESSION['setup_otp_user_id'])) {
        return false;
    }
    if ((int)$_SESSION['setup_otp_user_id'] !== $userId) {
        return false;
    }
    if (time() > (int)$_SESSION['setup_otp_expires']) {
        return false;
    }
    return true;
}

function issueFirstLoginOtp($connect, $userId) {
    $userId = (int)$userId;
    $email = loadAccountSetupEmail($connect, $userId);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if (function_exists('logSystemEmail')) {
            logSystemEmail($connect, $userId, '', '', 'First-login code', $email, false);
        }
        return ['ok' => false, 'email' => $email];
    }

    $_SESSION['setup_otp_email'] = $email;
    if(function_exists('orgReady')&&orgReady($connect)){
      require_once __DIR__.'/organization_accounts.php';
      try{orgIssueOtp($connect,$userId,'activation');$_SESSION['setup_otp']='database';$_SESSION['setup_otp_expires']=time()+600;$_SESSION['setup_otp_user_id']=$userId;return ['ok'=>true,'email'=>$email];}
      catch(Throwable $e){
        // orgRateLimit allows one code per 2 minutes; report that separately from a mail failure.
        $limited = $e instanceof DomainException && stripos($e->getMessage(), 'Too many attempts') === 0;
        if (!$limited) error_log('UiAttend first-login OTP not issued: ' . $e->getMessage());
        return ['ok'=>false,'email'=>$email,'reason'=>$limited ? 'rate_limited' : 'send_failed'];
      }
    }

    require_once __DIR__ . '/send_otp_mail.php';
    $otp = strval(random_int(100000, 999999));
    $sent = send_first_login_otp_email($email, $otp);
    if (function_exists('logSystemEmail')) {
        logSystemEmail($connect, $userId, '', '', 'First-login code', $email, (bool)$sent);
    }
    if (!$sent) {
        unset($_SESSION['setup_otp'], $_SESSION['setup_otp_expires'], $_SESSION['setup_otp_user_id']);
        return ['ok' => false, 'email' => $email];
    }

    $_SESSION['setup_otp'] = $otp;
    $_SESSION['setup_otp_expires'] = time() + 600;
    $_SESSION['setup_otp_user_id'] = $userId;
    return ['ok' => true, 'email' => $email];
}

function enforceAccountSetup($connect) {
    if (!$connect) {
        return;
    }
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['auth_user_id'])) {
        return;
    }

    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (strpos($script, '/views/') === false) {
        return;
    }

    $page = basename($script);

    if (userRequiresPostSetupOtp($connect, (int)$_SESSION['auth_user_id'])) {
        if (!in_array($page, ['first_login_otp.php', 'logout.php', 'login.php'], true)) {
            if (!headers_sent()) {
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('Pragma: no-cache');
                header('Expires: 0');
            }
            header('Location: ' . accountSetupViewUrl('first_login_otp.php'));
            exit();
        }
        return;
    }

    $allowed = [
        'account_setup_prompt.php',
        'first_login_otp.php',
        'complete_account_info.php',
        'first_login_change_password.php',
        'account_security_questions.php',
        'set_security_questions.php',
        'registration_security_questions.php',
        'login.php',
        'logout.php',
        'setup_password.php',
    ];

    $needs = getAccountSetupNeeds($connect, (int)$_SESSION['auth_user_id']);
    if (empty($needs['any'])) {
        return;
    }

    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    if ($page === 'first_login_otp.php' && isset($_GET['restart'])) {
        resetFirstLoginToEmailVerification($connect, (int)$_SESSION['auth_user_id']);
        header('Location: ' . accountSetupViewUrl('first_login_otp.php'));
        exit();
    }

    $promptSeen = !empty($_SESSION['onboarding_prompt_seen']) || isSetupLinkFlow();
    $nextFile = accountSetupNextFile($needs);

    if (!empty($needs['otp'])) {
        if ($page === 'first_login_otp.php') {
            return;
        }
        if ($page === 'login.php' && (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST')) {
            return;
        }
        header('Location: ' . accountSetupViewUrl('first_login_otp.php'));
        exit();
    }

    if ($page === 'first_login_otp.php') {
        header('Location: ' . accountSetupViewUrl($promptSeen
            ? ($nextFile !== '' ? $nextFile : 'account_setup_prompt.php')
            : 'account_setup_prompt.php'));
        exit();
    }

    if ($page === 'account_setup_prompt.php') {
        return;
    }

    if (!$promptSeen) {
        if ($page === 'login.php' && (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST')) {
            return;
        }
        header('Location: ' . accountSetupViewUrl('account_setup_prompt.php'));
        exit();
    }

    if ($page === 'first_login_change_password.php') {
        if (!empty($needs['password'])) {
            return;
        }
        header('Location: ' . accountSetupViewUrl($nextFile !== '' ? $nextFile : 'account_setup_prompt.php'));
        exit();
    }
    if ($page === 'complete_account_info.php') {
        if (!empty($needs['password'])) {
            header('Location: ' . accountSetupViewUrl('first_login_change_password.php'));
            exit();
        }
        if (!empty($needs['profile'])) {
            return;
        }
        header('Location: ' . accountSetupViewUrl($nextFile !== '' ? $nextFile : 'account_setup_prompt.php'));
        exit();
    }
    if ($page === 'account_security_questions.php' || $page === 'set_security_questions.php') {
        if (!empty($needs['password'])) {
            header('Location: ' . accountSetupViewUrl('first_login_change_password.php'));
            exit();
        }
        if (!empty($needs['profile'])) {
            header('Location: ' . accountSetupViewUrl('complete_account_info.php'));
            exit();
        }
        if (!empty($needs['security'])) {
            return;
        }
        redirectWhenAccountSetupComplete($connect, (int)$_SESSION['auth_user_id'], $_SESSION['auth_role'] ?? 'User');
    }

    if (in_array($page, $allowed, true)) {
        return;
    }

    header('Location: ' . accountSetupViewUrl($nextFile !== '' ? $nextFile : 'account_setup_prompt.php'));
    exit();
}

function accountSetupStepperItems($activeStep) {
    if (isSetupLinkFlow()) {
        return [
            1 => 'Verify Email',
            2 => 'Password',
            3 => 'Personal Info',
            4 => 'Security',
        ];
    }
    return [
        1 => 'Password',
        2 => 'Personal Info',
        3 => 'Security',
    ];
}

function accountSetupStepCount() {
    return isSetupLinkFlow() ? 4 : 3;
}

function accountSetupStepNumber($stage) {
    if (isSetupLinkFlow()) {
        $map = ['otp' => 1, 'password' => 2, 'profile' => 3, 'security' => 4];
        return $map[$stage] ?? 1;
    }
    $map = ['password' => 1, 'profile' => 2, 'security' => 3];
    return $map[$stage] ?? 1;
}

function accountSetupStepIndicator($stage) {
    return 'Step ' . accountSetupStepNumber($stage) . ' of ' . accountSetupStepCount();
}

function renderAccountSetupStepper($activeStep) {
    $items = accountSetupStepperItems($activeStep);
    $count = count($items);
    $html = '<div class="stepper' . ($count >= 4 ? ' stepper-4' : '') . '" id="stepper">';
    $i = 0;
    foreach ($items as $n => $label) {
        if ($i > 0) {
            $lineClass = $n <= $activeStep ? 'stepper-line completed' : 'stepper-line';
            $html .= '<div class="' . $lineClass . '"></div>';
        }
        $itemClass = 'stepper-item';
        if ($n < $activeStep) $itemClass .= ' completed';
        elseif ($n === $activeStep) $itemClass .= ' active';
        $html .= '<div class="' . $itemClass . '" data-step="' . (int)$n . '">';
        $html .= '<div class="stepper-circle">' . (int)$n . '</div>';
        $html .= '<span class="stepper-label">' . htmlspecialchars($label) . '</span>';
        $html .= '</div>';
        $i++;
    }
    $html .= '</div>';
    return $html;
}

function userManagementStatus(array $u) {
    $role = (string)($u['role'] ?? '');
    $isSuperAdmin = $role === 'SuperAdmin';
    $flagBlocked = (int)($u['is_blocked'] ?? 0) === 1;
    $isActiveSuperAdmin = $isSuperAdmin && (int)($u['is_superadmin_active'] ?? 0) === 1;

    $hasLoggedIn = (int)($u['has_logged_in'] ?? 0) === 1;
    $profileComplete = trim((string)($u['first_name'] ?? '')) !== '' && trim((string)($u['last_name'] ?? '')) !== '';
    $hasSecurity = (int)($u['has_security_questions'] ?? 0) === 1;
    $setupIncomplete = !$hasLoggedIn || !$profileComplete || !$hasSecurity;

    if ($flagBlocked) {
        return ['label' => 'Blocked', 'pill' => 'pill-red', 'badge' => 'badge-red'];
    }
    if ($setupIncomplete) {
        if (!$hasLoggedIn) {
            return ['label' => 'Awaiting First Login', 'pill' => 'pill-amber', 'badge' => 'badge-yellow'];
        }
        return ['label' => 'Incomplete', 'pill' => 'pill-blue', 'badge' => 'badge-blue'];
    }
    if ($isSuperAdmin && !$isActiveSuperAdmin) {
        return ['label' => 'Inactive', 'pill' => 'pill-slate', 'badge' => 'badge-slate'];
    }
    return ['label' => 'Active', 'pill' => 'pill-green', 'badge' => 'badge-green'];
}

function userManagementIsStaging(array $u) {
    $label = userManagementStatus($u)['label'] ?? '';
    return $label === 'Awaiting First Login' || $label === 'Incomplete';
}

function isProtectedInactiveSuperAdmin(array $u, $actorUserId = 0) {
    if ((string)($u['role'] ?? '') !== 'SuperAdmin') {
        return false;
    }
    if ((int)($u['id'] ?? 0) > 0 && (int)$actorUserId > 0 && (int)$u['id'] === (int)$actorUserId) {
        return false;
    }
    return (userManagementStatus($u)['label'] ?? '') === 'Inactive';
}
