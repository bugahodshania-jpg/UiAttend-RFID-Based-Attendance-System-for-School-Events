<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$userId = isset($_SESSION['auth_user_id']) ? (int)$_SESSION['auth_user_id'] : 0;

if ($userId > 0) {
    try {
        require_once __DIR__ . '/db.php';
        if (!empty($connect) && ($connect instanceof mysqli)) {
            if (@mysqli_ping($connect)) {
                $uName = isset($_SESSION['auth_username']) ? (string)$_SESSION['auth_username'] : '';
                $uRole = isset($_SESSION['auth_role']) ? (string)$_SESSION['auth_role'] : 'User';
                if ($uRole === 'SuperAdmin' && function_exists('releaseSuperAdminSession')) {
                    releaseSuperAdminSession($connect, $userId, (string)($_SESSION['sa_session_token'] ?? ''), 'logout');
                }
                $sql = "UPDATE user_sessions
                        SET session_token = NULL, is_active = 0, expires_at = NOW()
                        WHERE user_id = ?";
                if ($stmt = @mysqli_prepare($connect, $sql)) {
                    @mysqli_stmt_bind_param($stmt, 'i', $userId);
                    @mysqli_stmt_execute($stmt);
                    @mysqli_stmt_close($stmt);
                }
                if (function_exists('resetFirstLoginToEmailVerification')) {
                    resetFirstLoginToEmailVerification($connect, $userId);
                }
                logActivity($connect, $userId, $uName, $uRole, 'Logout', 'User ' . ($uName !== '' ? '@' . $uName : '#' . $userId) . ' logged out', 'Success');
                @mysqli_close($connect);
                $connect = null;
            }
        }
    } catch (Throwable $e) {
        $connect = null;
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

if (isset($_COOKIE['session_token'])) {
    setcookie('session_token', '', time() - 3600, '/');
}

header('Location: ../views/login.php' . (isset($_GET['timeout']) ? '?error=session_expired' : ''));
exit();
?>
