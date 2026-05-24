<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/cors.php';

applyCorsHeaders('GET, POST, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$authUser = $_SESSION['auth_user'] ?? null;
if (!$authUser || ($authUser['role'] !== 'operator' && empty($authUser['operator']))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$operator = $authUser['operator'] ?? null;
$operatorId = $operator['id'] ?? 0;

if (!$operatorId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Operator record not found']);
    exit;
}

$conn = getDbConnection();

try {
    $conn->query("CREATE TABLE IF NOT EXISTS operator_concerns (id INT AUTO_INCREMENT PRIMARY KEY, operator_id INT NOT NULL, category VARCHAR(80) NOT NULL, subject VARCHAR(160) NOT NULL, message TEXT NOT NULL, attachment_name VARCHAR(255) DEFAULT NULL, attachment_path VARCHAR(255) DEFAULT NULL, reply TEXT DEFAULT NULL, status ENUM('Pending', 'Replied') DEFAULT 'Pending', replied_by INT DEFAULT NULL, replied_at DATETIME DEFAULT NULL, admin_hidden TINYINT(1) DEFAULT 0, admin_hidden_at DATETIME DEFAULT NULL, admin_hidden_by INT DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_operator (operator_id), FOREIGN KEY (operator_id) REFERENCES operator_data(id) ON DELETE CASCADE)");
    $conn->query("CREATE TABLE IF NOT EXISTS operator_concern_history (id INT AUTO_INCREMENT PRIMARY KEY, concern_id INT DEFAULT NULL, actor_user_id INT DEFAULT NULL, actor_role ENUM('operator', 'admin', 'system') NOT NULL DEFAULT 'system', action ENUM('replied', 'edited', 'hidden', 'unhidden') NOT NULL, old_reply TEXT DEFAULT NULL, new_reply TEXT DEFAULT NULL, activity_note TEXT DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (concern_id) REFERENCES operator_concerns(id) ON DELETE SET NULL)");

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $conn->prepare("SELECT oc.*, od.first_name, od.surname, od.employee_id, od.organization FROM operator_concerns oc INNER JOIN operator_data od ON oc.operator_id = od.id WHERE oc.operator_id = ? ORDER BY oc.created_at DESC LIMIT 100");
        $stmt->bind_param("i", $operatorId);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $cid = (int)$row['id'];
            $histRes = $conn->query("SELECT old_reply, created_at FROM operator_concern_history WHERE concern_id = $cid AND action IN ('replied','edited') ORDER BY created_at DESC LIMIT 10");
            $replyHistory = [];
            while ($hRow = $histRes->fetch_assoc()) { if (!empty($hRow['old_reply'])) $replyHistory[] = ['old_reply' => $hRow['old_reply'], 'changed_at' => $hRow['created_at']]; }
            $rows[] = ['id' => $cid, 'ticket_id' => '#OP-' . str_pad((string)$cid, 5, '0', STR_PAD_LEFT), 'category' => $row['category'], 'subject' => $row['subject'], 'message' => $row['message'], 'attachment_name' => $row['attachment_name'], 'attachment_path' => $row['attachment_path'], 'reply' => $row['reply'], 'status' => $row['status'], 'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'], 'reply_history' => $replyHistory, 'organization' => $row['organization'] ?? ''];
        }
        echo json_encode(['success' => true, 'data' => $rows]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit; }

    $action = trim($_POST['action'] ?? 'create');
    $concernId = (int)($_POST['concern_id'] ?? 0);

    if ($action === 'create' || $action === 'update') {
        $category = trim($_POST['category'] ?? ''); $subject = trim($_POST['subject'] ?? ''); $message = trim($_POST['message'] ?? '');
        if ($category === '' || $subject === '' || $message === '') { http_response_code(422); echo json_encode(['success' => false, 'message' => 'Category, subject, and message are required']); exit; }
        $attachmentName = null; $attachmentPath = null;
        if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../uploads/operator_concerns/'; if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
            $safeName = 'op_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            move_uploaded_file($_FILES['attachment']['tmp_name'], $uploadDir . $safeName);
            $attachmentName = $_FILES['attachment']['name']; $attachmentPath = 'uploads/operator_concerns/' . $safeName;
        }
        if ($action === 'update' && $concernId > 0) {
            $check = $conn->prepare("SELECT id FROM operator_concerns WHERE id = ? AND operator_id = ?"); $check->bind_param("ii", $concernId, $operatorId); $check->execute();
            if ($check->get_result()->num_rows === 0) { http_response_code(404); echo json_encode(['success' => false, 'message' => 'Concern not found']); exit; } $check->close();
            $stmt = $conn->prepare("UPDATE operator_concerns SET category = ?, subject = ?, message = ?" . ($attachmentName ? ", attachment_name = ?, attachment_path = ?" : "") . " WHERE id = ?");
            if ($attachmentName) $stmt->bind_param("ssssi", $category, $subject, $message, $attachmentName, $attachmentPath, $concernId);
            else $stmt->bind_param("sssi", $category, $subject, $message, $concernId);
            $stmt->execute(); $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Concern updated']);
        } else {
            $stmt = $conn->prepare("INSERT INTO operator_concerns (operator_id, category, subject, message, attachment_name, attachment_path) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $operatorId, $category, $subject, $message, $attachmentName, $attachmentPath);
            $stmt->execute(); $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Concern submitted']);
        }
        exit;
    }

    if ($action === 'delete' && $concernId > 0) {
        $stmt = $conn->prepare("DELETE FROM operator_concerns WHERE id = ? AND operator_id = ?"); $stmt->bind_param("ii", $concernId, $operatorId);
        $stmt->execute(); $stmt->close();
        echo json_encode(['success' => true, 'message' => 'Concern deleted']); exit;
    }

    http_response_code(422); echo json_encode(['success' => false, 'message' => 'Invalid action']);
} catch (Throwable $e) { error_log('operator concerns: ' . $e->getMessage()); http_response_code(500); echo json_encode(['success' => false, 'message' => 'Server error']); }
?>