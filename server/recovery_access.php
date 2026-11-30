<?php

/** Return the reason an account cannot use password recovery. */
function passwordRecoveryAccessError(?array $account): string
{
    if (!$account) return 'unknown_id';
    $approvalStatus = (string)($account['approval_status'] ?? 'Approved');
    if ($approvalStatus === '') $approvalStatus = 'Approved';
    if ($approvalStatus === 'Pending') return 'pending';
    if ($approvalStatus === 'Rejected') return 'rejected';
    if ((int)($account['is_blocked'] ?? 0) === 1) return 'blocked';
    return '';
}

function passwordRecoveryAccessErrorForUser(mysqli $connect, int $userId): string
{
    $stmt = mysqli_prepare($connect, "SELECT approval_status, is_blocked FROM users WHERE id = ? LIMIT 1");
    if (!$stmt) return 'unknown_id';
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return 'unknown_id';
    }
    $result = mysqli_stmt_get_result($stmt);
    $account = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return passwordRecoveryAccessError($account);
}
