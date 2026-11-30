<?php
/* Verify the password of the currently logged-in account (the actor).
   Used as a security step before completing sensitive actions
   (e.g. block / unblock / delete in Registered Accounts). */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

header('Content-Type: application/json');

$actorId = isset($_SESSION['auth_user_id']) ? (int)$_SESSION['auth_user_id'] : 0;

if ($actorId <= 0) {
    echo json_encode(['ok' => false, 'message' => 'You must be logged in to perform this action.']);
    exit();
}

$password = isset($_POST['password']) ? (string)$_POST['password'] : '';
$password = trim($password);

if ($password === '') {
    echo json_encode(['ok' => false, 'message' => 'Please enter your password.']);
    exit();
}

include __DIR__ . '/db.php';

$ok = false;
if ($connect) {
    $stmt = mysqli_prepare($connect, "SELECT password_hash FROM users WHERE id = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $actorId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            if (!empty($row['password_hash']) && password_verify($password, $row['password_hash'])) {
                $ok = true;
            }
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_close($connect);
}

if ($ok) {
    $intent = (string)($_POST['confirm_intent'] ?? '');
    if ($intent !== '') {
        require_once __DIR__ . '/actor_password_proof.php';
        $proofToken = issueActorPasswordProof($actorId, $intent, (int)($_POST['confirm_target_id'] ?? 0));
        echo json_encode($proofToken === null
            ? ['ok' => false, 'message' => 'This password confirmation is not available. Refresh the page and try again.']
            : ['ok' => true, 'proof_token' => $proofToken]);
    } else {
        echo json_encode(['ok' => true]);
    }
} else {
    echo json_encode(['ok' => false, 'message' => 'Incorrect password. Please try again.']);
}
?>
