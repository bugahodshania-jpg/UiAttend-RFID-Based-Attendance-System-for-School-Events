<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/db.php';

$requestId = (int)($_GET['request_id'] ?? 0);
$userId = (int)($_SESSION['auth_user_id'] ?? 0);
$role = (string)($_SESSION['auth_role'] ?? '');
if (!$connect || $requestId <= 0 || $userId <= 0 || !in_array($role, ['Admin', 'SuperAdmin'], true)) {
    http_response_code(403);
    exit('Proof unavailable.');
}
$stmt = mysqli_prepare($connect, 'SELECT dr.requested_by, p.file_name, p.mime_type, p.original_name FROM delete_requests dr JOIN delete_request_proofs p ON p.request_id = dr.id WHERE dr.id = ? LIMIT 1');
if (!$stmt) {
    http_response_code(404);
    exit('Proof unavailable.');
}
mysqli_stmt_bind_param($stmt, 'i', $requestId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$proof = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$proof || ($role !== 'SuperAdmin' && (int)$proof['requested_by'] !== $userId)
    || !preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/', $proof['file_name'])
    || !in_array($proof['mime_type'], ['application/pdf', 'image/jpeg', 'image/png'], true)) {
    http_response_code(403);
    exit('Proof unavailable.');
}
$path = dirname(__DIR__) . '/uploads/delete_request_proofs/' . $proof['file_name'];
if (!is_file($path)) {
    http_response_code(404);
    exit('Proof unavailable.');
}
header('Content-Type: ' . $proof['mime_type']);
header('Content-Disposition: inline; filename="' . $proof['file_name'] . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-store');
readfile($path);
