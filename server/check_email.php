<?php
include 'db.php';

header('Content-Type: application/json');

if (!$connect) {
    echo json_encode(['exists' => false, 'allowed' => true, 'reason' => null]);
    exit();
}

if (isset($_POST['email'])) {
    $email = trim((string)$_POST['email']);

    if ($email === '') {
        echo json_encode(['exists' => false, 'allowed' => true, 'reason' => null]);
        exit();
    }

    $domainCheck = function_exists('validateEmailDomain') ? validateEmailDomain($email) : 'ok';
    if ($domainCheck !== 'ok') {
        echo json_encode([
            'exists' => false,
            'allowed' => false,
            'reason' => $domainCheck,
            'message' => function_exists('emailDomainErrorMessage') ? emailDomainErrorMessage($domainCheck) : 'Enter a legitimate email domain.',
        ]);
        @mysqli_close($connect);
        exit();
    }

    $sql = "SELECT email FROM users WHERE email = ? UNION ALL SELECT email FROM rejected_registrations WHERE email = ? LIMIT 1";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, "ss", $email, $email);
        @mysqli_stmt_execute($stmt);
        $result = @mysqli_stmt_get_result($stmt);

        if ($result && @mysqli_num_rows($result) > 0) {
            echo json_encode(['exists' => true, 'allowed' => true, 'reason' => null]);
        } else {
            echo json_encode(['exists' => false, 'allowed' => true, 'reason' => null]);
        }

        @mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['exists' => false, 'allowed' => true, 'reason' => null]);
    }
} else {
    echo json_encode(['exists' => false, 'allowed' => true, 'reason' => null]);
}

@mysqli_close($connect);
?>
