<?php

// Blocked Super Admin accounts keep their former role for recovery, but do not
// occupy either of the two usable Super Admin slots.
function countUnblockedSuperAdmins($connect) {
    if (!$connect) return 2;
    $res = @mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE role = 'SuperAdmin' AND is_blocked = 0");
    $count = $res && ($row = @mysqli_fetch_assoc($res)) ? (int)$row['c'] : 2;
    if ($res instanceof mysqli_result) @mysqli_free_result($res);
    return $count;
}

function unblockFormerSuperAdmin($connect, $actorId, $targetId, $newRole) {
    $actorId = (int)$actorId;
    $targetId = (int)$targetId;
    if (!$connect || $actorId <= 0 || $targetId <= 0 || $actorId === $targetId
        || !in_array($newRole, ['SuperAdmin', 'Admin'], true)) return 'invalid';
    if (!@mysqli_begin_transaction($connect)) return 'error';

    // Lock the occupied slots before counting. Promotion uses the same row order.
    $slots = @mysqli_query($connect, "SELECT id FROM users WHERE role = 'SuperAdmin' AND is_blocked = 0 ORDER BY id FOR UPDATE");
    if (!$slots) {
        @mysqli_rollback($connect);
        return 'error';
    }
    $occupied = @mysqli_num_rows($slots);
    @mysqli_free_result($slots);

    $target = null;
    if ($stmt = @mysqli_prepare($connect, "SELECT role, is_blocked, is_superadmin_active FROM users WHERE id = ? FOR UPDATE")) {
        @mysqli_stmt_bind_param($stmt, 'i', $targetId);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $target = $res ? @mysqli_fetch_assoc($res) : null;
        @mysqli_stmt_close($stmt);
    }
    if (!$target || $target['role'] !== 'SuperAdmin' || (int)$target['is_blocked'] !== 1
        || (int)$target['is_superadmin_active'] === 1) {
        @mysqli_rollback($connect);
        return 'invalid';
    }
    if ($newRole === 'SuperAdmin' && $occupied >= 2) {
        @mysqli_rollback($connect);
        return 'slot_full';
    }

    $ok = false;
    if ($stmt = @mysqli_prepare($connect, "UPDATE users SET role = ?, is_blocked = 0, is_superadmin_active = 0
        WHERE id = ? AND role = 'SuperAdmin' AND is_blocked = 1 AND is_superadmin_active = 0")) {
        @mysqli_stmt_bind_param($stmt, 'si', $newRole, $targetId);
        $ok = @mysqli_stmt_execute($stmt) && @mysqli_stmt_affected_rows($stmt) === 1;
        @mysqli_stmt_close($stmt);
    }
    if (!$ok || !@mysqli_commit($connect)) {
        @mysqli_rollback($connect);
        return 'error';
    }
    return $newRole === 'SuperAdmin' ? 'superadmin' : 'admin';
}

// The name people see for a role. The database and every permission check keep the stored
// values (SuperAdmin, Admin, User); use this only for display.
function userRoleLabel($role) {
    $role = trim((string)$role);
    if ($role === 'SuperAdmin') return 'Super Admin';
    if ($role === 'User' || $role === 'Student') return 'Student';
    return $role;
}
