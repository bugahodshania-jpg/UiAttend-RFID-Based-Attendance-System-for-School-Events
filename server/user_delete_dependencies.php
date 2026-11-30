<?php

/** Read-only details about foreign keys that restrict deletion of a user. */
function blockingUserDeleteReferences(mysqli $connect, int $targetId): array
{
    $sql = "SELECT DISTINCT k.TABLE_NAME, k.COLUMN_NAME
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
            JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r
              ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
             AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             AND r.TABLE_NAME = k.TABLE_NAME
            WHERE k.TABLE_SCHEMA = DATABASE()
              AND k.REFERENCED_TABLE_NAME = 'users'
              AND k.REFERENCED_COLUMN_NAME = 'id'
              AND r.DELETE_RULE IN ('RESTRICT', 'NO ACTION')
            ORDER BY k.TABLE_NAME, k.COLUMN_NAME";
    $result = mysqli_query($connect, $sql);
    if (!$result) return [];
    $matches = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $table = (string)$row['TABLE_NAME'];
        $column = (string)$row['COLUMN_NAME'];
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) continue;
        $stmt = mysqli_prepare($connect, "SELECT COUNT(*) AS total FROM `$table` WHERE `$column` = ?");
        if (!$stmt) continue;
        mysqli_stmt_bind_param($stmt, 'i', $targetId);
        $count = 0;
        if (mysqli_stmt_execute($stmt)) {
            $countResult = mysqli_stmt_get_result($stmt);
            $countRow = $countResult ? mysqli_fetch_assoc($countResult) : null;
            $count = (int)($countRow['total'] ?? 0);
        }
        mysqli_stmt_close($stmt);
        if ($count > 0) $matches[] = ['table' => $table, 'column' => $column, 'count' => $count];
    }
    mysqli_free_result($result);
    return $matches;
}
