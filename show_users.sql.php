<?php
require_once __DIR__ . '/server/db.php';
$res = mysqli_query($connect, 'SHOW CREATE TABLE users');
if($res){
    $row = mysqli_fetch_row($res);
    echo $row[1];
}
mysqli_close($connect);
