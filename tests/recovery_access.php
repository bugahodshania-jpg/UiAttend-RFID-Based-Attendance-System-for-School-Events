<?php
require_once __DIR__ . '/../server/recovery_access.php';

$cases = [
    [['approval_status' => 'Approved', 'is_blocked' => 0], ''],
    [['approval_status' => 'Pending', 'is_blocked' => 0], 'pending'],
    [['approval_status' => 'Rejected', 'is_blocked' => 0], 'rejected'],
    [['approval_status' => 'Approved', 'is_blocked' => 1], 'blocked'],
    [['approval_status' => 'Pending', 'is_blocked' => 1], 'pending'],
    [['approval_status' => null, 'is_blocked' => 0], ''],
];

foreach ($cases as [$account, $expected]) {
    if (passwordRecoveryAccessError($account) !== $expected) {
        fwrite(STDERR, 'Unexpected recovery gate for ' . json_encode($account) . PHP_EOL);
        exit(1);
    }
}
echo "Recovery access checks passed.\n";
