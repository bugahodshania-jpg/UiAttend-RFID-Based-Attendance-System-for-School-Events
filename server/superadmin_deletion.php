<?php
require_once __DIR__ . '/delete_request_evidence.php';

function superAdminDeletionReasonError($reason): ?string {
    return deletionReasonError($reason);
}

function ensureSuperAdminDeletionTable($connect): bool {
    if (!$connect) return false;
    static $ready = false;
    if ($ready) return true;
    $ready = (bool)@mysqli_query($connect, "CREATE TABLE IF NOT EXISTS superadmin_deletion_reasons (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        actor_user_id INT NOT NULL,
        actor_username VARCHAR(100) NOT NULL,
        target_type VARCHAR(50) NOT NULL,
        target_id INT NOT NULL,
        target_label VARCHAR(255) NOT NULL,
        reason VARCHAR(255) NOT NULL,
        deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_superadmin_deletion_actor (actor_user_id),
        INDEX idx_superadmin_deletion_target (target_type, target_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $ready;
}

function recordSuperAdminDeletion($connect, int $actorId, string $actorUsername, string $targetType, int $targetId, string $targetLabel, string $reason): bool {
    if (!$connect || superAdminDeletionReasonError($reason) !== null) return false;
    $stmt = @mysqli_prepare($connect, 'INSERT INTO superadmin_deletion_reasons (actor_user_id, actor_username, target_type, target_id, target_label, reason) VALUES (?, ?, ?, ?, ?, ?)');
    if (!$stmt) return false;
    @mysqli_stmt_bind_param($stmt, 'ississ', $actorId, $actorUsername, $targetType, $targetId, $targetLabel, $reason);
    $ok = (bool)@mysqli_stmt_execute($stmt);
    @mysqli_stmt_close($stmt);
    return $ok;
}

function superAdminDeletionLogDescription(string $action, string $reason): string {
    $description = $action . '; reason: ' . trim($reason);
    return function_exists('mb_substr') ? mb_substr($description, 0, 255, 'UTF-8') : substr($description, 0, 255);
}
