<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';

applyCorsHeaders('POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

$sessionUser = $_SESSION['auth_user'] ?? null;
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'user') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User authentication required.']);
    exit;
}

try {
    $userId = (int) $sessionUser['id'];
    $conn = getDbConnection();

    if (($_POST['reset_default'] ?? '') === '1') {
        $defaultImage = 'default.png';
        $stmt = $conn->prepare('UPDATE student_data SET profile_image = ? WHERE user_id = ?');
        if (!$stmt) {
            throw new RuntimeException('Database prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('si', $defaultImage, $userId);
        if (!$stmt->execute()) {
            throw new RuntimeException('Database execute failed: ' . $stmt->error);
        }
        $affectedRows = $stmt->affected_rows;
        $stmt->close();

        if ($affectedRows === 0) {
            throw new RuntimeException('No student record found with your user ID.');
        }

        if (isset($_SESSION['auth_user']['student']) && is_array($_SESSION['auth_user']['student'])) {
            $_SESSION['auth_user']['student']['profile_image'] = $defaultImage;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Profile photo changed to the default image.',
            'profile_image' => $defaultImage,
        ]);
        exit;
    }

    if (empty($_FILES['profile_image']) || !is_uploaded_file($_FILES['profile_image']['tmp_name'])) {
        throw new InvalidArgumentException('Choose an image before saving.');
    }

    $file = $_FILES['profile_image'];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('The selected image could not be uploaded.');
    }

    if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('Profile photo must be 2MB or smaller.');
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    $mime = $imageInfo['mime'] ?? '';
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mime])) {
        throw new InvalidArgumentException('Use a JPG, PNG, GIF, or WebP image.');
    }

    $uploadDir = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'student_profiles';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Could not create the upload directory.');
    }

    $filename = 'student_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $extensions[$mime];
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }

    $relativePath = 'uploads/student_profiles/' . $filename;

    $stmt = $conn->prepare('UPDATE student_data SET profile_image = ? WHERE user_id = ?');
    if (!$stmt) {
        throw new RuntimeException('Database prepare failed: ' . $conn->error);
    }
    $stmt->bind_param('si', $relativePath, $userId);
    if (!$stmt->execute()) {
        throw new RuntimeException('Database execute failed: ' . $stmt->error);
    }
    $affectedRows = $stmt->affected_rows;
    $stmt->close();

    if ($affectedRows === 0) {
        throw new RuntimeException('No student record found with your user ID.');
    }

    if (isset($_SESSION['auth_user']['student']) && is_array($_SESSION['auth_user']['student'])) {
        $_SESSION['auth_user']['student']['profile_image'] = $relativePath;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Profile photo successfully changed.',
        'profile_image' => $relativePath,
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (RuntimeException $e) {
    error_log('user_photo.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('user_photo.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update profile photo.']);
}
