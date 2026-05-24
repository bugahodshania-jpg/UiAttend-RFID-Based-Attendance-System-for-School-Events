<?php

declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/cors.php';
applyCorsHeaders('POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../config/db.php';

$conn = getDbConnection();

class AuthException extends Exception
{
    public int $statusCode;
    public array $payload;

    public function __construct(string $message, int $statusCode = 401, array $payload = [])
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->payload = $payload;
    }
}

const MAX_LOGIN_ATTEMPTS = 5;
const FORGOT_PASSWORD_ATTEMPTS = 3;
const LOGIN_LOCK_SECONDS = 60;

function lockedMessage(int $seconds): string
{
    return 'Temporary locked. Try again in ' . $seconds . 's.';
}

function registerUnknownUserFailure(): void
{
    $now = time();
    $attempts = (int) ($_SESSION['unknown_login_attempts'] ?? 0) + 1;
    $_SESSION['unknown_login_attempts'] = $attempts;

    $payload = [
        'attempts' => $attempts,
        'showForgotPassword' => $attempts >= FORGOT_PASSWORD_ATTEMPTS,
    ];

    if ($attempts >= MAX_LOGIN_ATTEMPTS) {
        $_SESSION['unknown_login_lock_time'] = $now + LOGIN_LOCK_SECONDS;
        $payload['lockRemainingSeconds'] = LOGIN_LOCK_SECONDS;

        throw new AuthException(lockedMessage(LOGIN_LOCK_SECONDS), 429, $payload);
    }

    throw new AuthException('Username not found.', 401, $payload);
}

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new AuthException('Invalid request method', 405);
    }

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);

    if (!is_array($data)) {
        throw new AuthException('Invalid JSON input', 400);
    }

    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    $rememberMe = filter_var($data['rememberMe'] ?? false, FILTER_VALIDATE_BOOLEAN);

    if ($username === '' || $password === '') {
        throw new AuthException('Username and password required', 400);
    }

    $now = time();
    $unknownLockTime = (int) ($_SESSION['unknown_login_lock_time'] ?? 0);
    $unknownAttempts = (int) ($_SESSION['unknown_login_attempts'] ?? 0);

    if ($unknownAttempts >= MAX_LOGIN_ATTEMPTS && $unknownLockTime > $now) {
        $remainingSeconds = max(1, $unknownLockTime - $now);

        throw new AuthException(
            lockedMessage($remainingSeconds),
            429,
            [
                'attempts' => $unknownAttempts,
                'lockRemainingSeconds' => $remainingSeconds,
                'showForgotPassword' => $unknownAttempts >= FORGOT_PASSWORD_ATTEMPTS,
            ],
        );
    }

    if ($unknownAttempts >= MAX_LOGIN_ATTEMPTS && $unknownLockTime > 0 && $unknownLockTime <= $now) {
        unset($_SESSION['unknown_login_attempts'], $_SESSION['unknown_login_lock_time']);
        $unknownAttempts = 0;
    } elseif ($unknownLockTime <= $now) {
        unset($_SESSION['unknown_login_lock_time']);
    }

    $stmt = $conn->prepare('
        SELECT id, username, email, password, role
        FROM users
        WHERE username = ?
        LIMIT 1
    ');

    $stmt->bind_param('s', $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        registerUnknownUserFailure();
    }

    $user = $result->fetch_assoc();

    $attemptStmt = $conn->prepare('
        SELECT attempts, lock_time
        FROM login_attempts
        WHERE user_id = ?
        LIMIT 1
    ');

    $attemptStmt->bind_param('i', $user['id']);
    $attemptStmt->execute();

    $attemptResult = $attemptStmt->get_result();
    $attemptData = $attemptResult->num_rows > 0
        ? $attemptResult->fetch_assoc()
        : ['attempts' => 0, 'lock_time' => 0];

    $currentAttempts = (int) $attemptData['attempts'];
    $lockTime = (int) $attemptData['lock_time'];

    if ($currentAttempts >= MAX_LOGIN_ATTEMPTS && $lockTime > $now) {
        $remainingSeconds = max(1, $lockTime - $now);

        throw new AuthException(
            lockedMessage($remainingSeconds),
            429,
            [
                'attempts' => $currentAttempts,
                'lockRemainingSeconds' => $remainingSeconds,
                'showForgotPassword' => $currentAttempts >= FORGOT_PASSWORD_ATTEMPTS,
            ],
        );
    }

    if ($currentAttempts >= MAX_LOGIN_ATTEMPTS && $lockTime > 0 && $lockTime <= $now) {
        $expiredLockResetStmt = $conn->prepare('
            UPDATE login_attempts
            SET attempts = 0, lock_time = 0, last_attempt = CURRENT_TIMESTAMP
            WHERE user_id = ?
        ');

        $expiredLockResetStmt->bind_param('i', $user['id']);
        $expiredLockResetStmt->execute();
        $currentAttempts = 0;
        $lockTime = 0;
    }

    if (!password_verify($password, $user['password'])) {
        $newLockTime = $now + LOGIN_LOCK_SECONDS;

        $updateAttemptStmt = $conn->prepare('
            INSERT INTO login_attempts (user_id, attempts, lock_time, last_attempt)
            VALUES (?, 1, 0, CURRENT_TIMESTAMP)
            ON DUPLICATE KEY UPDATE
                attempts = attempts + 1,
                lock_time = CASE
                    WHEN attempts + 1 >= ? THEN ?
                    ELSE 0
                END,
                last_attempt = CURRENT_TIMESTAMP
        ');

        $maxAttempts = MAX_LOGIN_ATTEMPTS;
        $updateAttemptStmt->bind_param('iii', $user['id'], $maxAttempts, $newLockTime);
        $updateAttemptStmt->execute();

        $attemptStmt->execute();
        $updatedAttemptResult = $attemptStmt->get_result();
        $updatedAttemptData = $updatedAttemptResult->fetch_assoc();
        $updatedAttempts = (int) $updatedAttemptData['attempts'];
        $updatedLockTime = (int) $updatedAttemptData['lock_time'];

        $payload = [
            'attempts' => $updatedAttempts,
            'showForgotPassword' => $updatedAttempts >= FORGOT_PASSWORD_ATTEMPTS,
        ];

        if ($updatedAttempts >= MAX_LOGIN_ATTEMPTS && $updatedLockTime > $now) {
            $payload['lockRemainingSeconds'] = max(1, $updatedLockTime - $now);

            throw new AuthException(
                lockedMessage($payload['lockRemainingSeconds']),
                429,
                $payload,
            );
        }

        throw new AuthException('Incorrect password.', 401, $payload);
    }

    $resetAttemptStmt = $conn->prepare('
        UPDATE login_attempts
        SET attempts = 0, lock_time = 0, last_attempt = CURRENT_TIMESTAMP
        WHERE user_id = ?
    ');

    $resetAttemptStmt->bind_param('i', $user['id']);
    $resetAttemptStmt->execute();
    unset($_SESSION['unknown_login_attempts'], $_SESSION['unknown_login_lock_time']);

    $checkCol = $conn->query("SHOW COLUMNS FROM users LIKE 'password_updated_at'");
    if ($checkCol && $checkCol->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN password_updated_at DATETIME DEFAULT NULL AFTER password");
    }

    $student = null;
    $operator = null;

    $stmtOpCheck = $conn->prepare('
        SELECT *
        FROM operator_data
        WHERE user_id = ?
        LIMIT 1
    ');
    $stmtOpCheck->bind_param('i', $user['id']);
    $stmtOpCheck->execute();
    $resOp = $stmtOpCheck->get_result();
    if ($resOp && $resOp->num_rows > 0) {
        $operator = $resOp->fetch_assoc();
    }
    $stmtOpCheck->close();

    if ($user['role'] === 'user') {

        $stmt2 = $conn->prepare('
            SELECT *
            FROM student_data
            WHERE user_id = ?
            LIMIT 1
        ');

        $stmt2->bind_param('i', $user['id']);
        $stmt2->execute();

        $res2 = $stmt2->get_result();

        if ($res2 && $res2->num_rows > 0) {
            $student = $res2->fetch_assoc();
        }
    }

    $_SESSION['auth_user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'role' => $user['role'],
        'created_at' => $user['created_at'] ?? null,
        'password_updated_at' => $user['password_updated_at'] ?? null,
        'student' => $student,
        'operator' => $operator,
    ];

    $cookieParams = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires' => $rememberMe ? time() + (60 * 60 * 24 * 30) : 0,
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => $cookieParams['secure'],
        'httponly' => $cookieParams['httponly'],
        'samesite' => $cookieParams['samesite'] ?: 'Lax',
    ]);

    $redirect = '/user/dashboard';
    if ($user['role'] === 'admin') {
        $redirect = '/admin/dashboard';
    } elseif ($user['role'] === 'operator') {
        $redirect = '/operator/dashboard';
    }

    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'student' => $student,
            'operator' => $operator,
        ],
        'redirect' => $redirect,
    ]);

} catch (AuthException $e) {

    http_response_code($e->statusCode);

    echo json_encode(array_merge([
        'success' => false,
        'message' => $e->getMessage(),
    ], $e->payload));

} catch (Exception $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Login failed. Please try again.',
    ]);

} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
