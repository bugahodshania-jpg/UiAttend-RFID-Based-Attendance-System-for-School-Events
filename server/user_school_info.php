<?php
require_once __DIR__ . '/scanned_uids.php';

function attendanceSchoolCatalog() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    global $connect;
    if (function_exists('orgReady') && orgReady($connect)) {
        try {
            $catalog = [];
            foreach (orgQuery($connect, "SELECT code FROM colleges WHERE status='Active' ORDER BY code") as $c) {
                $catalog[$c['code']] = [];
            }
            foreach (orgQuery($connect, "SELECT c.code, p.name FROM colleges c JOIN programs p ON p.college_id = c.id WHERE c.status = 'Active' AND p.status = 'Active' ORDER BY c.code, p.code") as $row) {
                $catalog[$row['code']][] = $row['name'];
            }
            foreach ($catalog as &$programs) {
                $programs = array_values(array_unique($programs));
            }
            unset($programs);
            if ($catalog) {
                $cached = $catalog;
                return $cached;
            }
        } catch (Throwable $e) {
        }
    }
    $cached = [
        'College of Engineering' => [
            'BS Civil Engineering',
            'BS Electrical Engineering',
            'BS Mechanical Engineering',
            'BS Computer Engineering',
        ],
        'College of Information Technology' => [
            'BS Information Technology',
            'BS Computer Science',
            'BS Information Systems',
        ],
        'College of Education' => [
            'Bachelor of Elementary Education',
            'BSEd English',
            'BSEd Mathematics',
            'BSEd Science',
        ],
        'College of Business and Accountancy' => [
            'BS Accountancy',
            'BS Business Administration',
            'BS Hospitality Management',
        ],
        'College of Arts and Sciences' => [
            'BA Communication',
            'BS Psychology',
            'BS Biology',
        ],
        'College of Nursing' => [
            'BS Nursing',
        ],
    ];
    return $cached;
}

function attendanceSchoolYearLevels() {
    return ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'];
}

function ensureUserSchoolInfoTable($connect) {
    static $done = false;
    if ($done || !$connect) {
        return;
    }
    $done = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS user_school_info (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            rfid_uid VARCHAR(32) NOT NULL,
            college VARCHAR(120) NOT NULL,
            program VARCHAR(150) NOT NULL,
            year_level VARCHAR(20) NOT NULL,
            photo_path VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_school_user (user_id),
            UNIQUE KEY uq_rfid_uid (rfid_uid),
            INDEX idx_college (college),
            INDEX idx_program (program)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function normalizeRfidUid($value) {
    return strtoupper(preg_replace('/\s+/', '', trim((string)$value)));
}

function rfidUidIsTaken($connect, $rfidUid, $excludeUserId = 0) {
    if (!$connect || $rfidUid === '') {
        return false;
    }
    $excludeUserId = (int)$excludeUserId;
    $sql = "SELECT 1 FROM user_school_info WHERE rfid_uid = ? AND user_id <> ? LIMIT 1";
    $exists = false;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'si', $rfidUid, $excludeUserId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $exists = (bool)($res && mysqli_fetch_assoc($res));
        mysqli_stmt_close($stmt);
    }
    return $exists;
}

function saveUserRfidUid($connect, $userId, $rfidUid) {
    if (!$connect) {
        return 'rfid';
    }
    ensureUserSchoolInfoTable($connect);
    $userId = (int)$userId;
    $rfidUid = normalizeRfidUid($rfidUid);
    if ($userId <= 0) {
        return 'rfid';
    }
    if ($rfidUid !== '' && !preg_match('/^[A-Z0-9]{8,20}$/', $rfidUid)) {
        return 'rfid';
    }
    $scanError = function_exists('scannedUidEnrollmentError')
        ? scannedUidEnrollmentError($connect, $rfidUid, $userId)
        : '';
    if ($scanError !== '') {
        return $scanError;
    }

    $exists = false;
    if ($stmt = mysqli_prepare($connect, "SELECT 1 FROM user_school_info WHERE user_id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $exists = (bool)($res && mysqli_fetch_assoc($res));
        mysqli_stmt_close($stmt);
    }

    $previous = userSchoolInfoRow($connect, $userId);
    $previousUid = (string)($previous['rfid_uid'] ?? '');
    if ($exists) {
        if ($rfidUid === '') {
            return '';
        }
        $ok = false;
        if ($stmt = mysqli_prepare($connect, "UPDATE user_school_info SET rfid_uid = ? WHERE user_id = ?")) {
            mysqli_stmt_bind_param($stmt, 'si', $rfidUid, $userId);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        if ($ok && function_exists('commitScannedUidEnrollment')) {
            commitScannedUidEnrollment($connect, $userId, $rfidUid, $previousUid);
        }
        return $ok ? '' : 'rfid';
    }

    if ($rfidUid === '') {
        return '';
    }

    $college = '';
    $program = '';
    $year = '';
    $photo = '';
    $ok = false;
    if ($stmt = mysqli_prepare($connect, "INSERT INTO user_school_info (user_id, rfid_uid, college, program, year_level, photo_path) VALUES (?, ?, ?, ?, ?, ?)")) {
        mysqli_stmt_bind_param($stmt, 'isssss', $userId, $rfidUid, $college, $program, $year, $photo);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if ($ok && function_exists('commitScannedUidEnrollment')) {
        commitScannedUidEnrollment($connect, $userId, $rfidUid, $previousUid);
    }
    return $ok ? '' : 'rfid';
}

function userPhotosDirectory() {
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'user_photos';
}

function saveUserPhotoFromDataUrl($dataUrl, $fileStem) {
    $dataUrl = trim((string)$dataUrl);
    if (!preg_match('#^data:image/(jpeg|jpg|png);base64,([A-Za-z0-9+/=]+)$#i', $dataUrl, $m)) {
        return '';
    }
    $binary = base64_decode($m[2], true);
    if ($binary === false || strlen($binary) < 200 || strlen($binary) > 900000) {
        return '';
    }
    $stem = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$fileStem);
    if ($stem === '') {
        return '';
    }
    $dir = userPhotosDirectory();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return '';
    }
    $abs = $dir . DIRECTORY_SEPARATOR . $stem . '.jpg';
    $ok = false;
    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $img = @imagecreatefromstring($binary);
        if ($img) {
            $ok = @imagejpeg($img, $abs, 85);
            @imagedestroy($img);
        }
    }
    if (!$ok) {
        $ok = @file_put_contents($abs, $binary) !== false;
    }
    if (!$ok || !is_file($abs)) {
        return '';
    }
    return 'uploads/user_photos/' . $stem . '.jpg';
}

function finalizeUserPhoto($pendingPath, $publicUserId) {
    $pendingPath = str_replace('\\', '/', (string)$pendingPath);
    $publicUserId = preg_replace('/[^0-9\-]/', '', (string)$publicUserId);
    if ($pendingPath === '' || $publicUserId === '') {
        return '';
    }
    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR;
    $absPending = $root . str_replace('/', DIRECTORY_SEPARATOR, $pendingPath);
    if (!is_file($absPending)) {
        return is_file($root . 'uploads' . DIRECTORY_SEPARATOR . 'user_photos' . DIRECTORY_SEPARATOR . $publicUserId . '.jpg')
            ? 'uploads/user_photos/' . $publicUserId . '.jpg'
            : '';
    }
    $absFinal = userPhotosDirectory() . DIRECTORY_SEPARATOR . $publicUserId . '.jpg';
    if ($absPending !== $absFinal) {
        @rename($absPending, $absFinal);
    }
    return is_file($absFinal) ? 'uploads/user_photos/' . $publicUserId . '.jpg' : '';
}

function validateSchoolInfo($connect, array $input, $requirePhotoData = true) {
    $rfid = normalizeRfidUid($input['rfid_uid'] ?? '');
    $college = trim((string)($input['college'] ?? ''));
    $program = trim((string)($input['program'] ?? ''));
    $year = trim((string)($input['year_level'] ?? ''));
    $photoData = (string)($input['photo_data'] ?? '');
    $photoPath = trim((string)($input['photo_path'] ?? ''));

    if ($rfid === '' || $college === '' || $program === '' || $year === '') {
        return ['ok' => false, 'error' => 'school_required'];
    }
    if (!preg_match('/^[A-Z0-9]{8,20}$/', $rfid)) {
        return ['ok' => false, 'error' => 'rfid'];
    }
    $scanError = function_exists('scannedUidEnrollmentError') ? scannedUidEnrollmentError($connect, $rfid, 0) : '';
    if ($scanError !== '') {
        return ['ok' => false, 'error' => $scanError];
    }
    $catalog = attendanceSchoolCatalog();
    if (!isset($catalog[$college]) || !in_array($program, $catalog[$college], true)) {
        return ['ok' => false, 'error' => 'school_program'];
    }
    if (!in_array($year, attendanceSchoolYearLevels(), true)) {
        return ['ok' => false, 'error' => 'school_year'];
    }
    if (rfidUidIsTaken($connect, $rfid)) {
        return ['ok' => false, 'error' => 'rfid_taken'];
    }
    if ($requirePhotoData && $photoData === '' && $photoPath === '') {
        return ['ok' => false, 'error' => 'school_photo'];
    }

    return [
        'ok' => true,
        'data' => [
            'rfid_uid' => $rfid,
            'college' => $college,
            'program' => $program,
            'year_level' => $year,
            'photo_data' => $photoData,
            'photo_path' => $photoPath,
        ],
    ];
}

function attendanceSchoolCollegeOptions($selected = '') {
    $selected = (string)$selected;
    $catalog = attendanceSchoolCatalog();
    $html = '<option value="">Select college</option>';
    $found = false;
    foreach ($catalog as $name => $programs) {
        $isSelected = $selected !== '' && $selected === (string)$name;
        if ($isSelected) {
            $found = true;
        }
        $safe = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
        $html .= '<option value="' . $safe . '"' . ($isSelected ? ' selected' : '') . '>' . $safe . '</option>';
    }
    if ($selected !== '' && !$found) {
        $safe = htmlspecialchars($selected, ENT_QUOTES, 'UTF-8');
        $html .= '<option value="' . $safe . '" selected>' . $safe . '</option>';
    }
    return $html;
}

function attendanceSchoolProgramOptions($college, $selected = '') {
    $college = (string)$college;
    $selected = (string)$selected;
    $catalog = attendanceSchoolCatalog();
    $programs = $catalog[$college] ?? [];
    if ($selected !== '' && !in_array($selected, $programs, true)) {
        $programs[] = $selected;
    }
    $html = '<option value="">' . ($programs ? 'Select program' : 'Select college first') . '</option>';
    foreach ($programs as $name) {
        $safe = htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8');
        $isSelected = $selected !== '' && $selected === (string)$name;
        $html .= '<option value="' . $safe . '"' . ($isSelected ? ' selected' : '') . '>' . $safe . '</option>';
    }
    return $html;
}

function attendanceSchoolYearOptions($selected = '') {
    $selected = (string)$selected;
    $years = attendanceSchoolYearLevels();
    if ($selected !== '' && !in_array($selected, $years, true)) {
        $years[] = $selected;
    }
    $html = '<option value="">Select year</option>';
    foreach ($years as $year) {
        $safe = htmlspecialchars((string)$year, ENT_QUOTES, 'UTF-8');
        $isSelected = $selected !== '' && $selected === (string)$year;
        $html .= '<option value="' . $safe . '"' . ($isSelected ? ' selected' : '') . '>' . $safe . '</option>';
    }
    return $html;
}

function userSchoolInfoRow($connect, $userId) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return null;
    }
    ensureUserSchoolInfoTable($connect);
    $row = null;
    if ($stmt = mysqli_prepare($connect, "SELECT rfid_uid, college, program, year_level, photo_path FROM user_school_info WHERE user_id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    return $row ?: null;
}

function saveUserSchoolProfile($connect, $userId, array $input, $allowBlank = false) {
    $userId = (int)$userId;
    if (!$connect || $userId <= 0) {
        return 'school';
    }
    ensureUserSchoolInfoTable($connect);
    $college = trim((string)($input['college'] ?? ''));
    $program = trim((string)($input['program'] ?? ''));
    $year = trim((string)($input['year_level'] ?? ''));
    $rfidProvided = array_key_exists('rfid_uid', $input);
    $rfid = $rfidProvided ? normalizeRfidUid($input['rfid_uid']) : null;
    $existing = userSchoolInfoRow($connect, $userId);
    $academicBlank = ($college === '' && $program === '' && $year === '');

    if ($academicBlank) {
        if (!$allowBlank) {
            return 'school_required';
        }
        if ($rfidProvided && $rfid !== '') {
            return saveUserRfidUid($connect, $userId, $rfid);
        }
        return '';
    }
    if ($college === '' || $program === '' || $year === '') {
        return 'school_required';
    }
    if (strlen($college) > 120 || strlen($program) > 150 || strlen($year) > 20) {
        return 'school_program';
    }

    $catalog = attendanceSchoolCatalog();
    $knownProgram = isset($catalog[$college]) && in_array($program, $catalog[$college], true);
    $sameProgram = $existing
        && (string)($existing['college'] ?? '') === $college
        && (string)($existing['program'] ?? '') === $program;
    if (!$knownProgram && !$sameProgram) {
        return 'school_program';
    }
    $knownYear = in_array($year, attendanceSchoolYearLevels(), true);
    $sameYear = $existing && (string)($existing['year_level'] ?? '') === $year;
    if (!$knownYear && !$sameYear) {
        return 'school_year';
    }

    $rfidToStore = $existing ? (string)($existing['rfid_uid'] ?? '') : '';
    if ($rfidProvided && $rfid !== '') {
        if (!preg_match('/^[A-Z0-9]{8,20}$/', $rfid)) {
            return 'rfid';
        }
        $scanError = function_exists('scannedUidEnrollmentError')
            ? scannedUidEnrollmentError($connect, $rfid, $userId)
            : '';
        if ($scanError !== '') {
            return $scanError;
        }
        $rfidToStore = $rfid;
    }
    if ($rfidToStore === '') {
        return 'school_rfid';
    }

    $photo = $existing ? (string)($existing['photo_path'] ?? '') : '';
    $ok = false;
    if ($existing) {
        if ($stmt = mysqli_prepare($connect, "UPDATE user_school_info SET rfid_uid = ?, college = ?, program = ?, year_level = ? WHERE user_id = ?")) {
            mysqli_stmt_bind_param($stmt, 'ssssi', $rfidToStore, $college, $program, $year, $userId);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } else {
        $ok = insertUserSchoolInfo($connect, $userId, [
            'rfid_uid' => $rfidToStore,
            'college' => $college,
            'program' => $program,
            'year_level' => $year,
            'photo_path' => $photo,
        ]);
    }
    if ($ok && function_exists('commitScannedUidEnrollment')) {
        commitScannedUidEnrollment($connect, $userId, $rfidToStore, (string)($existing['rfid_uid'] ?? ''));
    }
    if ($ok && $existing && function_exists('orgReady') && orgReady($connect)) {
        $catalogRow = orgOne($connect, 'SELECT c.id college_id, p.id program_id FROM colleges c JOIN programs p ON p.college_id = c.id WHERE c.code = ? AND p.name = ?', [$college, $program]);
        if ($catalogRow) {
            orgQuery($connect, 'UPDATE user_school_info SET college_id = ?, program_id = ? WHERE user_id = ?', [(int)$catalogRow['college_id'], (int)$catalogRow['program_id'], $userId]);
        }
    }
    return $ok ? '' : 'school';
}

function insertUserSchoolInfo($connect, $userDbId, array $data) {
    $userDbId = (int)$userDbId;
    if (!$connect || $userDbId <= 0) {
        return false;
    }
    $sql = "INSERT INTO user_school_info (user_id, rfid_uid, college, program, year_level, photo_path)
            VALUES (?, ?, ?, ?, ?, ?)";
    $ok = false;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        $rfid = (string)($data['rfid_uid'] ?? '');
        $scanError = function_exists('scannedUidEnrollmentError') ? scannedUidEnrollmentError($connect, $rfid, $userDbId) : '';
        if ($scanError !== '') {
            mysqli_stmt_close($stmt);
            return false;
        }
        $college = (string)($data['college'] ?? '');
        $program = (string)($data['program'] ?? '');
        $year = (string)($data['year_level'] ?? '');
        $photo = (string)($data['photo_path'] ?? '');
        mysqli_stmt_bind_param($stmt, 'isssss', $userDbId, $rfid, $college, $program, $year, $photo);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if ($ok && function_exists('commitScannedUidEnrollment')) {
        commitScannedUidEnrollment($connect, $userDbId, $rfid, '');
    }
    if($ok&&function_exists('orgReady')&&orgReady($connect)){$catalog=orgOne($connect,'SELECT c.id college_id,p.id program_id FROM colleges c JOIN programs p ON p.college_id=c.id WHERE c.code=? AND p.name=?',[$college,$program]);if($catalog)orgQuery($connect,'UPDATE user_school_info SET college_id=?,program_id=? WHERE user_id=?',[(int)$catalog['college_id'],(int)$catalog['program_id'],$userDbId]);}
    return $ok;
}
