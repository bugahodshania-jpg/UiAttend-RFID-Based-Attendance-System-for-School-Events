<?php
include 'db.php';

header('Content-Type: application/json');

if (!$connect) {
    echo json_encode(['exists' => false]);
    exit();
}

$rfid = function_exists('normalizeRfidUid')
    ? normalizeRfidUid($_POST['rfid_uid'] ?? '')
    : strtoupper(trim((string)($_POST['rfid_uid'] ?? '')));

if ($rfid === '') {
    echo json_encode(['exists' => false]);
    @mysqli_close($connect);
    exit();
}

$exists = function_exists('rfidUidIsTaken') ? rfidUidIsTaken($connect, $rfid) : false;
$scanned = true;
if (!$exists && $rfid !== '' && function_exists('scannedUidEnrollmentError')) {
    $scanned = scannedUidEnrollmentError($connect, $rfid, 0) !== 'rfid_not_scanned';
}
echo json_encode(['exists' => $exists, 'scanned' => $scanned]);
@mysqli_close($connect);
