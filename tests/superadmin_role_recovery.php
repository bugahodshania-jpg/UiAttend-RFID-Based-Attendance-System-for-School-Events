<?php
// Isolated database test for blocked Super Admin slot recovery.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(
    getenv('UIATTEND_DB_HOST') ?: '127.0.0.1',
    getenv('UIATTEND_DB_USER') ?: 'root',
    getenv('UIATTEND_DB_PASSWORD') ?: '',
    '',
    (int)(getenv('UIATTEND_DB_PORT') ?: 3308)
);
$schema = 'uiattend_sa_role_test_' . bin2hex(random_bytes(5));

function checkRoleRecovery(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

try {
    $db->query("CREATE DATABASE `$schema`");
    $db->select_db($schema);
    $db->query("CREATE TABLE users (
        id INT PRIMARY KEY,
        role VARCHAR(30) NOT NULL,
        is_blocked TINYINT NOT NULL DEFAULT 0,
        is_superadmin_active TINYINT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB");
    $db->query("INSERT INTO users (id,role,is_blocked,is_superadmin_active) VALUES
        (1,'SuperAdmin',0,1),(2,'SuperAdmin',1,0),(3,'Admin',0,0)");
    require_once __DIR__ . '/../server/superadmin_roles.php';

    checkRoleRecovery(countUnblockedSuperAdmins($db) === 1, 'Blocked account occupied a slot.');
    checkRoleRecovery(unblockFormerSuperAdmin($db, 1, 1, 'Admin') === 'invalid', 'Self-unblock was allowed.');
    checkRoleRecovery(unblockFormerSuperAdmin($db, 1, 2, 'SuperAdmin') === 'superadmin', 'Former role was not restored in a vacant slot.');
    checkRoleRecovery(countUnblockedSuperAdmins($db) === 2, 'Restored account did not occupy the second slot.');

    $db->query("UPDATE users SET is_blocked=1 WHERE id=2");
    $db->query("UPDATE users SET role='SuperAdmin' WHERE id=3");
    checkRoleRecovery(unblockFormerSuperAdmin($db, 1, 2, 'SuperAdmin') === 'slot_full', 'Third usable Super Admin was allowed.');
    $stillBlocked = $db->query("SELECT is_blocked FROM users WHERE id=2")->fetch_assoc();
    checkRoleRecovery((int)$stillBlocked['is_blocked'] === 1, 'Slot rejection changed the blocked account.');
    checkRoleRecovery(unblockFormerSuperAdmin($db, 1, 2, 'Admin') === 'admin', 'Admin recovery failed when slots were full.');
    $recovered = $db->query("SELECT role,is_blocked FROM users WHERE id=2")->fetch_assoc();
    checkRoleRecovery($recovered['role'] === 'Admin' && (int)$recovered['is_blocked'] === 0, 'Recovered role or block status is wrong.');
    checkRoleRecovery(countUnblockedSuperAdmins($db) === 2, 'Admin recovery changed occupied Super Admin slots.');
    $db->query("UPDATE users SET is_blocked=1 WHERE id=3");
    checkRoleRecovery(countUnblockedSuperAdmins($db) === 1, 'Blocking a Super Admin did not reopen a slot for later promotion.');
    echo "Super Admin role recovery passed.\n";
} finally {
    $db->query("DROP DATABASE IF EXISTS `$schema`");
    $db->close();
}
