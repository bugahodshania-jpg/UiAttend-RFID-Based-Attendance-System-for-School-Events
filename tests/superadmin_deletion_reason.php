<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(
    getenv('UIATTEND_DB_HOST') ?: '127.0.0.1',
    getenv('UIATTEND_DB_USER') ?: 'root',
    getenv('UIATTEND_DB_PASSWORD') ?: '',
    '',
    (int)(getenv('UIATTEND_DB_PORT') ?: 3308)
);
$schema = 'uiattend_delete_test_' . bin2hex(random_bytes(5));

try {
    $db->query("CREATE DATABASE `$schema`");
    $db->select_db($schema);
    require_once __DIR__ . '/../server/superadmin_deletion.php';

    if (superAdminDeletionReasonError('Too short') === null) throw new RuntimeException('Short reason accepted.');
    $reason = 'Duplicate record entered during account setup.';
    if (superAdminDeletionReasonError($reason) !== null) throw new RuntimeException('Valid reason rejected.');
    if (!ensureSuperAdminDeletionTable($db)) throw new RuntimeException('Audit storage unavailable.');

    $db->begin_transaction();
    if (!recordSuperAdminDeletion($db, 1, 'superadmin', 'account', 42, 'Test account', $reason)) {
        throw new RuntimeException('Reason was not saved.');
    }
    $db->rollback();
    $count = (int)$db->query('SELECT COUNT(*) AS n FROM superadmin_deletion_reasons')->fetch_assoc()['n'];
    if ($count !== 0) throw new RuntimeException('Rolled back deletion kept an audit row.');

    $db->begin_transaction();
    if (!recordSuperAdminDeletion($db, 1, 'superadmin', 'account', 42, 'Test account', $reason)) {
        throw new RuntimeException('Reason was not saved.');
    }
    $db->commit();
    $row = $db->query('SELECT target_type, target_id, reason FROM superadmin_deletion_reasons')->fetch_assoc();
    if ($row['target_type'] !== 'account' || (int)$row['target_id'] !== 42 || $row['reason'] !== $reason) {
        throw new RuntimeException('Saved deletion reason did not match.');
    }
    echo "Super Admin deletion reason passed.\n";
} finally {
    $db->query("DROP DATABASE IF EXISTS `$schema`");
    $db->close();
}
