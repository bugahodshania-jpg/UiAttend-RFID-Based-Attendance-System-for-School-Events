<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/db.php';

applyCorsHeaders('GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$sessionUser = $_SESSION['auth_user'] ?? null;
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin session required']);
    exit;
}

$conn = getDbConnection();

try {
    $conn->query("
        CREATE TABLE IF NOT EXISTS operator_concerns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            operator_id INT NOT NULL,
            category VARCHAR(80) NOT NULL,
            subject VARCHAR(160) NOT NULL,
            message TEXT NOT NULL,
            attachment_name VARCHAR(255) DEFAULT NULL,
            attachment_path VARCHAR(255) DEFAULT NULL,
            reply TEXT DEFAULT NULL,
            status ENUM('Pending', 'Replied') DEFAULT 'Pending',
            replied_by INT DEFAULT NULL,
            replied_at DATETIME DEFAULT NULL,
            admin_hidden TINYINT(1) DEFAULT 0,
            admin_hidden_at DATETIME DEFAULT NULL,
            admin_hidden_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (operator_id) REFERENCES operator_data(id) ON DELETE CASCADE
        )
    ");
    $conn->query("
        CREATE TABLE IF NOT EXISTS operator_concern_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            concern_id INT DEFAULT NULL,
            actor_user_id INT DEFAULT NULL,
            actor_role ENUM('operator', 'admin', 'system') NOT NULL DEFAULT 'system',
            action ENUM('replied', 'edited', 'hidden', 'unhidden') NOT NULL,
            old_reply TEXT DEFAULT NULL,
            new_reply TEXT DEFAULT NULL,
            activity_note TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (concern_id) REFERENCES operator_concerns(id) ON DELETE SET NULL
        )
    ");

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $showHidden = isset($_GET['show_hidden']) && $_GET['show_hidden'] === '1';
        $hiddenClause = $showHidden ? 'oc.admin_hidden = 1' : 'oc.admin_hidden = 0';

        $result = $conn->query("
            SELECT oc.*, od.first_name, od.middle_name, od.surname, od.employee_id, od.organization, u.username
            FROM operator_concerns oc
            INNER JOIN operator_data od ON oc.operator_id = od.id
            INNER JOIN users u ON od.user_id = u.id
            WHERE $hiddenClause
            ORDER BY oc.created_at DESC, oc.id DESC
            LIMIT 300
        ");

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $id = (int)$row['id'];
            $name = trim(implode(' ', array_filter([$row['first_name'] ?? '', $row['middle_name'] ?? '', $row['surname'] ?? ''])));
            $historyResult = $conn->query("
                SELECT old_reply, created_at
                FROM operator_concern_history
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
                'ticket_id' => '#OP-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT),
                'operator_name' => $name !== '' ? $name : 'Operator',
                'employee_id' => $row['employee_id'],
                'organization' => $row['organization'],
                'username' => $row['username'],
                'category' => $row['category'],
                'subject' => $row['subject'],
                'message' => $row['message'],
                'attachment_name' => $row['attachment_name'],
                'attachment_path' => $row['attachment_path'],
                'reply' => $row['reply'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'replied_at' => $row['replied_at'],
                'reply_history' => $replyHistory,
            ];
            if ($showHidden) {
                $entry['admin_hidden'] = (bool)$row['admin_hidden'];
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
        echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
        exit;
    }

    $concernId = (int)($payload['concern_id'] ?? 0);
    $action = strtolower(trim((string)($payload['action'] ?? 'reply')));
    $reply = trim((string)($payload['reply'] ?? ''));
    $adminId = (int)($sessionUser['id'] ?? 0);

    if ($concernId <= 0 || ($action === 'reply' && $reply === '')) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Concern and reply are required']);
        exit;
    }

    if ($action === 'hide' || $action === 'unhide') {
        $statusCheck = $conn->prepare("SELECT status FROM operator_concerns WHERE id = ?");
        $statusCheck->bind_param("i", $concernId);
        $statusCheck->execute();
        $current = $statusCheck->get_result()->fetch_assoc();
        $statusCheck->close();

        if (!$current) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Concern not found']);
            exit;
        }

        if ($action === 'hide' && $current['status'] !== 'Replied') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Only replied concerns can be hidden']);
            exit;
        }

        $val = $action === 'hide' ? 1 : 0;
        $stmt = $conn->prepare("UPDATE operator_concerns SET admin_hidden = ?, admin_hidden_at = " . ($val ? "NOW()" : "NULL") . ", admin_hidden_by = ? WHERE id = ?");
        $stmt->bind_param("iii", $val, $adminId, $concernId);
        $stmt->execute();
        $stmt->close();

        $histStmt = $conn->prepare("INSERT INTO operator_concern_history (concern_id, actor_user_id, actor_role, action, activity_note) VALUES (?, ?, 'admin', ?, ?)");
        $note = $action === 'hide' ? 'Admin hid the concern.' : 'Admin unhid the concern.';
        $histStmt->bind_param("iiss", $concernId, $adminId, $action, $note);
        $histStmt->execute();
        $histStmt->close();

        echo json_encode(['success' => true, 'message' => $action === 'hide' ? 'Concern hidden' : 'Concern unhidden']);
        exit;
    }

    $currentStmt = $conn->prepare("SELECT reply, status FROM operator_concerns WHERE id = ?");
    $currentStmt->bind_param("i", $concernId);
    $currentStmt->execute();
    $currentRow = $currentStmt->get_result()->fetch_assoc();
    $currentStmt->close();

    $oldReply = $currentRow['reply'] ?? '';
    $historyAction = empty($oldReply) ? 'replied' : 'edited';

    $newStatus = 'Replied';
    $stmt = $conn->prepare("UPDATE operator_concerns SET reply = ?, status = ?, replied_at = NOW(), replied_by = ? WHERE id = ?");
    $stmt->bind_param("ssii", $reply, $newStatus, $adminId, $concernId);
    $stmt->execute();
    $stmt->close();

    if ($historyAction === 'edited' && $oldReply !== '') {
        $histStmt = $conn->prepare("INSERT INTO operator_concern_history (concern_id, actor_user_id, actor_role, action, old_reply, new_reply, activity_note) VALUES (?, ?, 'admin', 'edited', ?, ?, 'Admin edited the reply.')");
        $histStmt->bind_param("iiss", $concernId, $adminId, $oldReply, $reply);
        $histStmt->execute();
        $histStmt->close();
    }

    echo json_encode(['success' => true, 'message' => 'Reply saved']);

} catch (Throwable $e) {
    error_log('admin operator_concerns: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>