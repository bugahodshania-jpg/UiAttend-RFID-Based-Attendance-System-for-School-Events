<?php
// Live duplicate check for the registration form's institutional ID and contact number.
include 'db.php';
require_once __DIR__ . '/registration_identity.php';

header('Content-Type: application/json');

$field = (string)($_POST['field'] ?? '');
$value = trim((string)($_POST['value'] ?? ''));

if (!$connect || $value === '' || !in_array($field, ['institutional_id', 'contact_number'], true)) {
    echo json_encode(['exists' => false]);
    exit();
}

echo json_encode(['exists' => registrationIdentityExists($connect, $field, $value)]);
@mysqli_close($connect);
