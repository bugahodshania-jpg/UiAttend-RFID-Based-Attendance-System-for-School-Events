<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/concerns.php';

applyCorsHeaders('GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$sessionUser = $_SESSION['auth_user'] ?? null;
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'user') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User session required']);
    exit;
}

$studentId = (int) ($sessionUser['student']['id'] ?? 0);
if ($studentId <= 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Student profile was not found for this account']);
    exit;
}

try {
    $conn = getDbConnection();
    ensureConcernTables($conn);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $conn->prepare("
            SELECT id, category, subject, message, attachment_name, attachment_path, reply, status, created_at, updated_at, replied_at
            FROM student_concerns
            WHERE student_id = ?
            ORDER BY created_at DESC, id DESC
            LIMIT 100
        ");
        $stmt->bind_param('i', $studentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];

        while ($row = $result->fetch_assoc()) {
            $id = (int) $row['id'];
            $entry = [
                'id' => $id,
                'ticket_id' => concernTicketId($id),
                'category' => $row['category'],
                'subject' => $row['subject'],
                'message' => $row['message'],
                'attachment_name' => $row['attachment_name'],
                'attachment_path' => $row['attachment_path'],
                'reply' => $row['reply'],
                'status' => $row['status'],
                'submitted_at' => $row['created_at'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'replied_at' => $row['replied_at'],
            ];

            // Fetch reply history from concern_history
            $histStmt = $conn->prepare("
                SELECT old_reply, new_reply, created_at
                FROM concern_history
                WHERE concern_id = ? AND action IN ('replied', 'edited') AND old_reply IS NOT NULL
                ORDER BY created_at ASC
            ");
            $histStmt->bind_param('i', $id);
            $histStmt->execute();
            $histResult = $histStmt->get_result();
            $replyHistory = [];

            while ($histRow = $histResult->fetch_assoc()) {
                $replyHistory[] = [
                    'old_reply' => $histRow['old_reply'],
                    'new_reply' => $histRow['new_reply'],
                    'changed_at' => $histRow['created_at'],
                ];
            }
            $histStmt->close();

            $entry['reply_history'] = $replyHistory;
            $rows[] = $entry;
        }
        $stmt->close();

        echo json_encode(['success' => true, 'data' => $rows]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    $isMultipart = str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');
    $payload = $isMultipart ? $_POST : json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
        exit;
    }

    $action = strtolower(trim((string) ($payload['action'] ?? 'create')));
    $userId = (int) ($sessionUser['id'] ?? 0);

    if ($action === 'delete') {
        $concernId = (int) ($payload['concern_id'] ?? $payload['id'] ?? 0);
        if ($concernId <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Concern is required']);
            exit;
        }

        $conn->begin_transaction();

        $currentStmt = $conn->prepare("
            SELECT id, message, reply, status
            FROM student_concerns
            WHERE id = ? AND student_id = ?
            FOR UPDATE
        ");
        $currentStmt->bind_param('ii', $concernId, $studentId);
        $currentStmt->execute();
        $current = $currentStmt->get_result()->fetch_assoc();
        $currentStmt->close();

        if (!$current) {
            $conn->rollback();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Concern was not found']);
            exit;
        }

        $actorRole = 'student';
        $historyAction = 'deleted';
        $note = 'Student deleted the concern.';
        $historyStmt = $conn->prepare("
            INSERT INTO concern_history (
                concern_id, actor_user_id, actor_role, action, old_message, old_reply, old_status, activity_note
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $historyStmt->bind_param(
            'iissssss',
            $concernId,
            $userId,
            $actorRole,
            $historyAction,
            $current['message'],
            $current['reply'],
            $current['status'],
            $note
        );
        $historyStmt->execute();
        $historyStmt->close();

        $deleteStmt = $conn->prepare('DELETE FROM student_concerns WHERE id = ? AND student_id = ?');
        $deleteStmt->bind_param('ii', $concernId, $studentId);
        $deleteStmt->execute();
        $deleteStmt->close();

        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Concern deleted', 'data' => ['id' => $concernId]]);
        exit;
    }

    if (!in_array($action, ['create', 'update'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Invalid concern action']);
        exit;
    }

    $category = trim((string) ($payload['category'] ?? ''));
    $subject = trim((string) ($payload['subject'] ?? ''));
    $message = trim((string) ($payload['message'] ?? ''));
    $attachmentName = trim((string) ($payload['attachment_name'] ?? ''));

    if ($category === '' || $subject === '' || $message === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Category, subject, and message are required']);
        exit;
    }

    $attachmentValue = $attachmentName !== '' ? $attachmentName : null;
    $attachmentPath = null;

    if ($isMultipart && isset($_FILES['attachment'])) {
        [$uploadedName, $uploadedPath] = saveConcernAttachment($_FILES['attachment'], $studentId);
        $attachmentValue = $uploadedName;
        $attachmentPath = $uploadedPath;
    }

    $conn->begin_transaction();

    if ($action === 'update') {
        $concernId = (int) ($payload['concern_id'] ?? $payload['id'] ?? 0);
        if ($concernId <= 0) {
            $conn->rollback();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Concern is required']);
            exit;
        }

        $currentStmt = $conn->prepare("
            SELECT category, subject, message, attachment_name, attachment_path, reply, status
            FROM student_concerns
            WHERE id = ? AND student_id = ?
            FOR UPDATE
        ");
        $currentStmt->bind_param('ii', $concernId, $studentId);
        $currentStmt->execute();
        $current = $currentStmt->get_result()->fetch_assoc();
        $currentStmt->close();

        if (!$current) {
            $conn->rollback();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Concern was not found']);
            exit;
        }

        if (($current['status'] ?? '') === 'Replied') {
            $conn->rollback();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Replied concerns can no longer be edited']);
            exit;
        }

        if ($attachmentPath === null) {
            $attachmentValue = $current['attachment_name'];
            $attachmentPath = $current['attachment_path'];
        }

        $updateStmt = $conn->prepare("
            UPDATE student_concerns
            SET category = ?, subject = ?, message = ?, attachment_name = ?, attachment_path = ?
            WHERE id = ? AND student_id = ?
        ");
        $updateStmt->bind_param('sssssii', $category, $subject, $message, $attachmentValue, $attachmentPath, $concernId, $studentId);
        $updateStmt->execute();
        $updateStmt->close();

        $actorRole = 'student';
        $historyAction = 'edited';
        $note = 'Student edited the concern.';
        $historyStmt = $conn->prepare("
            INSERT INTO concern_history (
                concern_id, actor_user_id, actor_role, action, old_message, new_message, old_reply, new_reply, old_status, new_status, activity_note
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $historyStmt->bind_param(
            'iisssssssss',
            $concernId,
            $userId,
            $actorRole,
            $historyAction,
            $current['message'],
            $message,
            $current['reply'],
            $current['reply'],
            $current['status'],
            $current['status'],
            $note
        );
        $historyStmt->execute();
        $historyStmt->close();

        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Concern updated',
            'data' => [
                'id' => $concernId,
                'ticket_id' => concernTicketId($concernId),
                'category' => $category,
                'subject' => $subject,
                'message' => $message,
                'attachment_name' => $attachmentValue,
                'attachment_path' => $attachmentPath,
                'reply' => $current['reply'],
                'status' => $current['status'],
            ],
        ]);
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO student_concerns (user_id, student_id, category, subject, message, attachment_name, attachment_path)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('iisssss', $userId, $studentId, $category, $subject, $message, $attachmentValue, $attachmentPath);
    $stmt->execute();
    $newId = (int) $conn->insert_id;
    $stmt->close();

    $action = 'created';
    $actorRole = 'student';
    $newStatus = 'Pending';
    $note = 'Student submitted a concern.';
    $historyStmt = $conn->prepare("
        INSERT INTO concern_history (
            concern_id, actor_user_id, actor_role, action, new_message, new_status, activity_note
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $historyStmt->bind_param('iisssss', $newId, $userId, $actorRole, $action, $message, $newStatus, $note);
    $historyStmt->execute();
    $historyStmt->close();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Concern submitted',
        'data' => [
            'id' => $newId,
            'ticket_id' => concernTicketId($newId),
            'category' => $category,
            'subject' => $subject,
            'message' => $message,
            'attachment_name' => $attachmentValue,
            'attachment_path' => $attachmentPath,
            'reply' => null,
            'status' => 'Pending',
            'submitted_at' => date('Y-m-d H:i:s'),
        ],
    ]);
} catch (Throwable $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            error_log('user/support_reports rollback: ' . $rollbackError->getMessage());
        }
    }

    error_log('user/support_reports.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not process concerns']);
}
