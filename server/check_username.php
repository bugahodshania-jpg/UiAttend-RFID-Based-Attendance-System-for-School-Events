<?php
include 'db.php';

header('Content-Type: application/json');

if (!$connect) {
    echo json_encode(['exists' => false]);
    exit();
}

if (isset($_POST['username'])) {
    $username = trim($_POST['username']);
    
    if (empty($username)) {
        echo json_encode(['exists' => false]);
        exit();
    }
    
    $sql = "SELECT username FROM users WHERE username = ? UNION ALL SELECT username FROM rejected_registrations WHERE username = ? LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, "ss", $username, $username);
        @mysqli_stmt_execute($stmt);
        $result = @mysqli_stmt_get_result($stmt);
        
        if ($result && @mysqli_num_rows($result) > 0) {
            echo json_encode(['exists' => true]);
        } else {
            echo json_encode(['exists' => false]);
        }
        
        @mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['exists' => false]);
    }
} else {
    echo json_encode(['exists' => false]);
}

@mysqli_close($connect);
?>
