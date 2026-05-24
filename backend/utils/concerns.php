<?php

declare(strict_types=1);

function ensureConcernTables(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS student_concerns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            student_id INT NOT NULL,
            category VARCHAR(80) NOT NULL,
            subject VARCHAR(160) NOT NULL,
            message TEXT NOT NULL,
            attachment_name VARCHAR(255) DEFAULT NULL,
            attachment_path VARCHAR(255) DEFAULT NULL,
            reply TEXT DEFAULT NULL,
            status ENUM('Pending', 'Replied') NOT NULL DEFAULT 'Pending',
            admin_hidden TINYINT(1) NOT NULL DEFAULT 0,
            admin_hidden_at DATETIME DEFAULT NULL,
            admin_hidden_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            replied_at DATETIME DEFAULT NULL,
            replied_by INT DEFAULT NULL,
            INDEX idx_student_concerns_student (student_id),
            INDEX idx_student_concerns_status (status),
            INDEX idx_student_concerns_created (created_at),
            CONSTRAINT fk_student_concerns_user
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_student_concerns_student
                FOREIGN KEY (student_id) REFERENCES student_data(id) ON DELETE CASCADE,
            CONSTRAINT fk_student_concerns_replied_by
                FOREIGN KEY (replied_by) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_student_concerns_admin_hidden_by
                FOREIGN KEY (admin_hidden_by) REFERENCES users(id) ON DELETE SET NULL
        )
    ");

    $columns = [
        'attachment_path' => "ALTER TABLE student_concerns ADD COLUMN attachment_path VARCHAR(255) DEFAULT NULL AFTER attachment_name",
        'admin_hidden' => "ALTER TABLE student_concerns ADD COLUMN admin_hidden TINYINT(1) NOT NULL DEFAULT 0 AFTER status",
        'admin_hidden_at' => "ALTER TABLE student_concerns ADD COLUMN admin_hidden_at DATETIME DEFAULT NULL AFTER admin_hidden",
        'admin_hidden_by' => "ALTER TABLE student_concerns ADD COLUMN admin_hidden_by INT DEFAULT NULL AFTER admin_hidden_at",
    ];

    foreach ($columns as $column => $sql) {
        $columnResult = $conn->query("SHOW COLUMNS FROM student_concerns LIKE '{$column}'");
        if ($columnResult && $columnResult->num_rows === 0) {
            $conn->query($sql);
        }
    }

    $fkResult = $conn->query("
        SELECT CONSTRAINT_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'student_concerns'
          AND COLUMN_NAME = 'admin_hidden_by'
          AND REFERENCED_TABLE_NAME = 'users'
        LIMIT 1
    ");
    if ($fkResult && $fkResult->num_rows === 0) {
        try {
            $conn->query("
                ALTER TABLE student_concerns
                ADD CONSTRAINT fk_student_concerns_admin_hidden_by
                FOREIGN KEY (admin_hidden_by) REFERENCES users(id) ON DELETE SET NULL
            ");
        } catch (Throwable $e) {
            error_log('Could not add admin_hidden_by FK: ' . $e->getMessage());
        }
    }

    $conn->query("
        CREATE TABLE IF NOT EXISTS concern_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            concern_id INT DEFAULT NULL,
            actor_user_id INT DEFAULT NULL,
            actor_role ENUM('student', 'admin', 'system') NOT NULL DEFAULT 'system',
            action ENUM('created', 'replied', 'edited', 'deleted', 'hidden', 'unhidden') NOT NULL,
            old_message TEXT DEFAULT NULL,
            new_message TEXT DEFAULT NULL,
            old_reply TEXT DEFAULT NULL,
            new_reply TEXT DEFAULT NULL,
            old_status VARCHAR(30) DEFAULT NULL,
            new_status VARCHAR(30) DEFAULT NULL,
            activity_note TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_concern_history_concern (concern_id),
            INDEX idx_concern_history_actor (actor_user_id),
            INDEX idx_concern_history_created (created_at),
            CONSTRAINT fk_concern_history_concern
                FOREIGN KEY (concern_id) REFERENCES student_concerns(id) ON DELETE SET NULL,
            CONSTRAINT fk_concern_history_actor
                FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");

    $conn->query("
        ALTER TABLE concern_history
        MODIFY action ENUM('created', 'replied', 'edited', 'deleted', 'hidden', 'unhidden') NOT NULL
    ");

    /*
     * Legacy installs created the table above before hidden/unhidden/deleted history actions.
     * The second CREATE TABLE remains intentionally absent; ALTER keeps older DBs compatible.
     */
}

function concernTicketId(int $id): string
{
    return '#SC-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function saveConcernAttachment(array $file, int $studentId): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Attachment upload failed.');
    }

    $maxBytes = 5 * 1024 * 1024;
    if ((int) ($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Attachment must be 5MB or smaller.');
    }

    $originalName = basename((string) ($file['name'] ?? 'attachment'));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

    if (!in_array($extension, $allowed, true)) {
        throw new RuntimeException('Only JPG, PNG, GIF, WEBP, and PDF attachments are allowed.');
    }

    $uploadDir = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'concerns';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Could not prepare concern upload folder.');
    }

    $filename = sprintf(
        'student_%d_%s.%s',
        $studentId,
        bin2hex(random_bytes(8)),
        $extension
    );
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save concern attachment.');
    }

    return [$originalName, 'uploads/concerns/' . $filename];
}
