<?php
// Run against a temporary database; no application data is changed.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(
    getenv('UIATTEND_DB_HOST') ?: '127.0.0.1',
    getenv('UIATTEND_DB_USER') ?: 'root',
    getenv('UIATTEND_DB_PASSWORD') ?: '',
    '',
    (int)(getenv('UIATTEND_DB_PORT') ?: 3308)
);
$schema = 'uiattend_sa_test_' . bin2hex(random_bytes(5));

function checkSessionRule(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

try {
    $db->query("CREATE DATABASE `$schema`");
    $db->select_db($schema);
    $db->query("SET time_zone='+08:00'");
    $db->query("CREATE TABLE users (
        id INT PRIMARY KEY,
        username VARCHAR(100) NOT NULL,
        role VARCHAR(30) NOT NULL,
        is_active TINYINT NOT NULL DEFAULT 1,
        is_blocked TINYINT NOT NULL DEFAULT 0,
        approval_status VARCHAR(30) NOT NULL DEFAULT 'Approved',
        is_superadmin_active TINYINT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB");
    $db->query("INSERT INTO users (id,username,role) VALUES (1,'first_sa','SuperAdmin'),(2,'second_sa','SuperAdmin')");
    require_once __DIR__ . '/../server/superadmin_session.php';
    $db->query("UPDATE users SET is_superadmin_active=1 WHERE id=1");
    checkSessionRule(syncSuperAdminActiveStatus($db), 'Could not synchronize initial status.');
    $initialActive = (int)$db->query("SELECT COUNT(*) c FROM users WHERE is_superadmin_active=1")->fetch_assoc()['c'];
    checkSessionRule($initialActive === 0, 'Legacy active flag remained set without a live session.');

    $first = acquireSuperAdminSession($db, 1, 'first_sa');
    checkSessionRule(!empty($first['ok']), 'First account did not acquire the session.');
    checkSessionRule(superAdminSessionLiveHolderId($db) === 1, 'First account is not the holder.');
    $secondDenied = acquireSuperAdminSession($db, 2, 'second_sa');
    checkSessionRule(empty($secondDenied['ok']) && ($secondDenied['error'] ?? '') === 'sa_in_use', 'Second account was not denied.');
    $sameReclaim = acquireSuperAdminSession($db, 1, 'first_sa');
    checkSessionRule(!empty($sameReclaim['ok']), 'The holder could not replace their previous browser session.');
    checkSessionRule(!superAdminSessionIsHeldBy($db, 1, (string)$first['token']), 'The replaced browser session still holds the slot.');
    checkSessionRule(superAdminSessionIsHeldBy($db, 1, (string)$sameReclaim['token']), 'The replacement browser session did not get the slot.');

    checkSessionRule(!releaseSuperAdminSession($db, 1, (string)$first['token']), 'The replaced browser released a newer session.');
    checkSessionRule(releaseSuperAdminSession($db, 1, (string)$sameReclaim['token']), 'First account did not release the session.');
    checkSessionRule(superAdminSessionLiveHolderId($db) === 0, 'Session stayed occupied after logout.');
    $activeCount = (int)$db->query("SELECT COUNT(*) c FROM users WHERE is_superadmin_active=1")->fetch_assoc()['c'];
    checkSessionRule($activeCount === 0, 'An account stayed active after logout.');

    $second = acquireSuperAdminSession($db, 2, 'second_sa');
    checkSessionRule(!empty($second['ok']) && superAdminSessionLiveHolderId($db) === 2, 'Second account could not take the free session.');
    $db->query("UPDATE superadmin_active_session SET expires_at=DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE lock_id=1");
    $firstAgain = acquireSuperAdminSession($db, 1, 'first_sa');
    checkSessionRule(!empty($firstAgain['ok']) && superAdminSessionLiveHolderId($db) === 1, 'Expired session did not become available.');
    $active = $db->query("SELECT id FROM users WHERE is_superadmin_active=1")->fetch_all(MYSQLI_ASSOC);
    checkSessionRule(count($active) === 1 && (int)$active[0]['id'] === 1, 'Active flag does not match the session holder.');
    echo "Super Admin session handoff passed.\n";
} finally {
    $db->query("DROP DATABASE IF EXISTS `$schema`");
    $db->close();
}
