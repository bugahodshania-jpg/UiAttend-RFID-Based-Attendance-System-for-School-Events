<?php
require_once __DIR__ . '/server/db.php';
$res = mysqli_query($connect, "SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
WHERE TABLE_SCHEMA = 'uiattend_event_db' AND REFERENCED_TABLE_NAME = 'users' 
ORDER BY TABLE_NAME");
while($row = mysqli_fetch_assoc($res)){
    print_r($row);
    echo "\n---\n";
}
mysqli_close($connect);
