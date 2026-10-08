<?php
include 'db.php';

header('Content-Type: application/json');

if (!isset($_POST['password'])) {
    echo json_encode(['exists' => false]);
    if ($connect) { @mysqli_close($connect); }
    exit();
}

$password = (string)$_POST['password'];
$password = trim($password);

if ($password === '') {
    echo json_encode(['exists' => false]);
    if ($connect) { @mysqli_close($connect); }
    exit();
}

$exists = false;
if ($connect) {
    $sql = "SELECT password_hash FROM users";
    $result = @mysqli_query($connect, $sql);
    if ($result) {
        while ($row = @mysqli_fetch_assoc($result)) {
            if (!empty($row['password_hash']) && password_verify($password, $row['password_hash'])) {
                $exists = true;
                break;
            }
        }
    }
}

echo json_encode(['exists' => $exists]);

if ($connect) { @mysqli_close($connect); }
?>
