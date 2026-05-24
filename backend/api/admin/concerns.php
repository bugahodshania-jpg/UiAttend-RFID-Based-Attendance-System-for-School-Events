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
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin session required']);
    exit;
}

try {
    $conn = getDbConnection();
    ensureConcernTables($conn);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $showHidden = isset($_GET['show_hidden']) && $_GET['show_hidden'] === '1';
        $hiddenClause = $showHidden ? 'sc.admin_hidden = 1' : 'sc.admin_hidden = 0';
        $result = $conn->query("
            SELECT
                sc.id,
                sc.category,
                sc.subject,
                sc.message,
                sc.attachment_name,
                sc.attachment_path,
                sc.reply,
                sc.status,
                sc.created_at,
                sc.updated_at,
                sc.replied_at,
                sc.admin_hidden,
                sc.admin_hidden_at,
                sd.school_id,
                sd.first_name,
                sd.middle_name,
                sd.surname,
                sd.name_ext,
                sd.program,
                sd.year_level,
                sd.section,
                ru.username AS replied_by_username
            FROM student_concerns sc
            INNER JOIN student_data sd ON sc.student_id = sd.id
            LEFT JOIN users ru ON sc.replied_by = ru.id
            WHERE $hiddenClause
            ORDER BY sc.created_at DESC, sc.id DESC
            LIMIT 300
        ");

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $id = (int) $row['id'];
            $studentName = trim(implode(' ', array_filter([
                $row['first_name'] ?? '',
                $row['middle_name'] ?? '',
                $row['surname'] ?? '',
                $row['name_ext'] ?? '',
            ])));

            $historyResult = $conn->query("
                SELECT old_reply, new_reply, created_at
                FROM concern_history
                WHERE concern_id = $id AND action IN ('replied', 'edited')
                ORDER BY created_at DESC
                LIMIT 10
            ");
            $replyHistory = [];
            while ($hRow = $historyResult->fetch_assoc()) {
                if (!empty($hRow['old_reply'])) {
                    $replyHistory[] = [
                        'old_reply' => $hRow['old_reply'],
                        'changed_at' => $hRow['created_at'],
                    ];
                }
            }

            $entry = [
                'id' => $id,
                'ticket_id' => concernTicketId($id),
                'student_name' => $studentName !== '' ? $studentName : 'Student',
                'school_id' => $row['school_id'],
                'program' => $row['program'],
                'year_section' => trim((string) (($row['year_level'] ?? '') . ' - ' . ($row['section'] ?? '')), ' -'),
                'category' => $row['category'],
                'subject' => $row['subject'],
                'message' => $row['message'],
                'attachment_name' => $row['attachment_name'],
                'attachment_path' => $row['attachment_path'],
                'reply' => $row['reply'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'replied_at' => $row['replied_at'],
                'replied_by' => $row['replied_by_username'],
                'reply_history' => $replyHistory,
            ];

            if ($showHidden) {
                $entry['admin_hidden'] = (bool) $row['admin_hidden'];
                $entry['admin_hidden_at'] = $row['admin_hidden_at'];
            }

            $rows[] = $entry;
        }

        echo json_encode(['success' => true, 'data' => $rows]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
        exit;
    }

    $concernId = (int) ($payload['concern_id'] ?? $payload['id'] ?? 0);
    $action = strtolower(trim((string) ($payload['action'] ?? 'reply')));
    $reply = trim((string) ($payload['reply'] ?? ''));

    if ($concernId <= 0 || ($action === 'reply' && $reply === '')) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Concern and reply are required']);
        exit;
    }

    if (!in_array($action, ['reply', 'hide', 'unhide'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Invalid concern action']);
        exit;
    }

    $adminId = (int) ($sessionUser['id'] ?? 0);
    $conn->begin_transaction();

    $currentStmt = $conn->prepare('SELECT message, reply, status FROM student_concerns WHERE id = ? FOR UPDATE');
    $currentStmt->bind_param('i', $concernId);
    $currentStmt->execute();
    $current = $currentStmt->get_result()->fetch_assoc();
    $currentStmt->close();

    if (!$current) {
        $conn->rollback();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Concern was not found']);
        exit;
    }

    if ($action === 'hide') {
        if (($current['status'] ?? '') !== 'Replied') {
            $conn->rollback();
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Only replied concerns can be hidden']);
            exit;
        }

        $hideStmt = $conn->prepare("
            UPDATE student_concerns
            SET admin_hidden = 1, admin_hidden_at = NOW(), admin_hidden_by = ?
            WHERE id = ?
        ");
        $hideStmt->bind_param('ii', $adminId, $concernId);
        $hideStmt->execute();
        $hideStmt->close();

        $historyAction = 'hidden';
        $actorRole = 'admin';
        $note = 'Admin hid the replied concern.';
        $historyStmt = $conn->prepare("
            INSERT INTO concern_history (
                concern_id, actor_user_id, actor_role, action, old_message, new_message, old_reply, new_reply, old_status, new_status, activity_note
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $historyStmt->bind_param(
            'iisssssssss',
            $concernId,
            $adminId,
            $actorRole,
            $historyAction,
            $current['message'],
            $current['message'],
            $current['reply'],
            $current['reply'],
            $current['status'],
            $current['status'],
            $note
        );
        $historyStmt->execute();
        $historyStmt->close();

        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Concern hidden', 'data' => ['id' => $concernId]]);
        exit;
    }

    if ($action === 'unhide') {
        $unhideStmt = $conn->prepare("
            UPDATE student_concerns
            SET admin_hidden = 0, admin_hidden_at = NULL, admin_hidden_by = NULL
            WHERE id = ?
        ");
        $unhideStmt->bind_param('i', $concernId);
        $unhideStmt->execute();
        $unhideStmt->close();

        $historyAction = 'unhidden';
        $actorRole = 'admin';
        $historyStmt = $conn->prepare("
            INSERT INTO concern_history (
                concern_id, actor_user_id, actor_role, action, old_message, new_message, old_reply, new_reply, old_status, new_status, activity_note
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $note = 'Admin unhid the concern.';
        $historyStmt->bind_param(
            'iisssssssss',
            $concernId,
            $adminId,
            $actorRole,
            $historyAction,
            $current['message'],
            $current['message'],
            $current['reply'],
            $current['reply'],
            $current['status'],
            $current['status'],
            $note
        );
        $historyStmt->execute();
        $historyStmt->close();

        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Concern unhidden', 'data' => ['id' => $concernId]]);
        exit;
    }

    $newStatus = 'Replied';
    $updateStmt = $conn->prepare("
        UPDATE student_concerns
        SET reply = ?, status = ?, replied_at = NOW(), replied_by = ?
        WHERE id = ?
    ");
    $updateStmt->bind_param('ssii', $reply, $newStatus, $adminId, $concernId);
    $updateStmt->execute();
    $updateStmt->close();

    $action = empty($current['reply']) ? 'replied' : 'edited';
    $actorRole = 'admin';
    $note = $action === 'replied' ? 'Admin replied to the concern.' : 'Admin edited the concern reply.';
    $historyStmt = $conn->prepare("
        INSERT INTO concern_history (
            concern_id,
            actor_user_id,
            actor_role,
            action,
            old_message,
            new_message,
            old_reply,
            new_reply,
            old_status,
            new_status,
            activity_note
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $historyStmt->bind_param(
        'iisssssssss',
        $concernId,
        $adminId,
        $actorRole,
        $action,
        $current['message'],
        $current['message'],
        $current['reply'],
        $reply,
        $current['status'],
        $newStatus,
        $note
    );
    $historyStmt->execute();
    $historyStmt->close();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Reply saved',
        'data' => [
            'id' => $concernId,
            'reply' => $reply,
            'status' => $newStatus,
            'replied_at' => date('Y-m-d H:i:s'),
        ],
    ]);
} catch (Throwable $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            error_log('admin/concerns rollback: ' . $rollbackError->getMessage());
        }
    }

    error_log('admin/concerns.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not process concerns']);
}
