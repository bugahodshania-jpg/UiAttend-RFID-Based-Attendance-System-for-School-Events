<?php

const PORTAL_SESSION_IDLE_SECONDS = 180;

function portalSessionIdleSeconds(string $role): int {
    return ['SuperAdmin' => 900, 'Admin' => 1200, 'Instructor' => 1800][$role] ?? PORTAL_SESSION_IDLE_SECONDS;
}

function portalSessionMaxSeconds(string $role): int {
    return ['SuperAdmin' => 14400, 'Admin' => 21600, 'Instructor' => 28800][$role] ?? 0;
}

function portalSessionPageDepth(): int {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('~/views/(Admin|SuperAdmin|User)/[^/]+\.php$~', $script)) return 2;
    if (preg_match('~/views/organization_portal\.php$~', $script)) return 1;
    return 0;
}

function portalSessionIsActivityRequest(): bool {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    return (basename($script) === 'session_activity.php'
            && strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST')
        || portalSessionPageDepth() > 0;
}

function portalSessionExpiredResponse(): void {
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $depth = portalSessionPageDepth();
    if ($method === 'GET' && $depth > 0) {
        header('Location: ' . ($depth === 2 ? '../' : './') . 'login.php?error=session_expired');
    } else {
        http_response_code(401);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Your session expired. Please sign in again.';
    }
    exit();
}

function enforcePortalSessionTimeout($connect): void {
    if (!$connect || session_status() !== PHP_SESSION_ACTIVE) return;
    $userId = (int)($_SESSION['auth_user_id'] ?? 0);
    $role = (string)($_SESSION['auth_role'] ?? '');
    $token = (string)($_SESSION['auth_session_token'] ?? '');
    if ($userId <= 0 || !in_array($role, ['SuperAdmin', 'Admin', 'Instructor', 'User', 'Student'], true)) return;

    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array(basename($script), ['login.php', 'logout.php'], true) || !empty($_SESSION['setup_link_flow'])) return;

    $idle = portalSessionIdleSeconds($role);
    $max = portalSessionMaxSeconds($role);
    $valid = false;
    $sql = 'SELECT 1 FROM user_sessions WHERE user_id = ? AND session_token = ? AND is_active = 1 AND expires_at > NOW()';
    if ($max > 0) $sql .= ' AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)';
    $sql .= ' LIMIT 1';
    if ($token !== '' && ($stmt = @mysqli_prepare($connect, $sql))) {
        if ($max > 0) @mysqli_stmt_bind_param($stmt, 'isi', $userId, $token, $max);
        else @mysqli_stmt_bind_param($stmt, 'is', $userId, $token);
        @mysqli_stmt_execute($stmt);
        $result = @mysqli_stmt_get_result($stmt);
        $valid = (bool)($result && @mysqli_fetch_assoc($result));
        @mysqli_stmt_close($stmt);
    }
    if (!$valid) {
        if ($token !== '' && ($stmt = @mysqli_prepare($connect, 'UPDATE user_sessions SET is_active = 0, expires_at = NOW() WHERE user_id = ? AND session_token = ?'))) {
            @mysqli_stmt_bind_param($stmt, 'is', $userId, $token);
            @mysqli_stmt_execute($stmt);
            @mysqli_stmt_close($stmt);
        }
        if ($role === 'SuperAdmin' && function_exists('releaseSuperAdminSession')) {
            releaseSuperAdminSession($connect, $userId, (string)($_SESSION['sa_session_token'] ?? ''), 'timeout');
        }
        if (function_exists('clearPhpAuthSession')) {
            clearPhpAuthSession();
        } else {
            unset($_SESSION['auth_user_id'], $_SESSION['auth_username'], $_SESSION['auth_role'], $_SESSION['auth_session_token'], $_SESSION['auth_started_at']);
        }
        portalSessionExpiredResponse();
    }

    if (portalSessionIsActivityRequest()) {
        $sql = 'UPDATE user_sessions SET expires_at = ' . ($max > 0
            ? 'LEAST(DATE_ADD(NOW(), INTERVAL ? SECOND), DATE_ADD(created_at, INTERVAL ? SECOND))'
            : 'DATE_ADD(NOW(), INTERVAL ? SECOND)')
            . ' WHERE user_id = ? AND session_token = ? AND is_active = 1 AND expires_at > NOW()';
        if ($max > 0) $sql .= ' AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)';
        if ($stmt = @mysqli_prepare($connect, $sql)) {
            if ($max > 0) @mysqli_stmt_bind_param($stmt, 'iiisi', $idle, $max, $userId, $token, $max);
            else @mysqli_stmt_bind_param($stmt, 'iis', $idle, $userId, $token);
            @mysqli_stmt_execute($stmt);
            @mysqli_stmt_close($stmt);
        }
    }
}

function installPortalSessionIdleScript(): void {
    $depth = portalSessionPageDepth();
    if ($depth === 0 || empty($_SESSION['auth_user_id'])) return;
    ob_start(static function ($html) use ($depth) {
        if (stripos($html, '</body>') === false) return $html;
        $role = (string)($_SESSION['auth_role'] ?? '');
        $asset = '<script src="' . ($depth === 2 ? '../../' : '../') . 'javascript/shared/session_idle.js?v=1.2" data-idle-seconds="' . portalSessionIdleSeconds($role) . '" data-max-seconds="' . portalSessionMaxSeconds($role) . '" data-started-at="' . (int)($_SESSION['auth_started_at'] ?? 0) . '"></script>';
        return str_ireplace('</body>', $asset . '</body>', $html);
    });
}
