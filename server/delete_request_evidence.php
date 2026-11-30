<?php

function deletionReasonError($reason) {
    $reason = trim((string)$reason);
    $normalized = preg_replace('/\s+/u', ' ', $reason);
    if ($normalized === null) return 'Enter a valid deletion reason.';
    $length = function_exists('mb_strlen') ? mb_strlen($normalized, 'UTF-8') : strlen($normalized);
    $rawLength = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
    $wordCount = preg_match_all('/\p{L}[\p{L}\p{N}]*/u', $normalized);
    if ($length < 20 || $wordCount < 3) {
        return 'Explain the reason in at least 20 characters and three words.';
    }
    if ($rawLength > 255) {
        return 'Keep the reason within 255 characters.';
    }
    return null;
}

function deletionEvidenceError($file, $reason) {
    $reasonError = deletionReasonError($reason);
    if ($reasonError !== null) return $reasonError;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'Attach a PDF, JPEG, or PNG file as proof.';
    }
    if (($file['size'] ?? 0) < 1 || $file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'] ?? '')) {
        return 'Proof must be an uploaded file no larger than 5 MB.';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
        return 'Proof must be a PDF, JPEG, or PNG file.';
    }
    return null;
}

function saveDeletionEvidence($connect, $requestId, $file) {
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $directory = dirname(__DIR__) . '/uploads/delete_request_proofs';
    if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
        return false;
    }
    $fileName = bin2hex(random_bytes(24)) . '.' . $extensions[$mime];
    $path = $directory . '/' . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $path)) {
        return false;
    }
    $originalName = substr(basename(str_replace('\\', '/', (string)($file['name'] ?? 'proof'))), 0, 255);
    $ok = false;
    if ($stmt = mysqli_prepare($connect, 'INSERT INTO delete_request_proofs (request_id, file_name, mime_type, original_name) VALUES (?, ?, ?, ?)')) {
        mysqli_stmt_bind_param($stmt, 'isss', $requestId, $fileName, $mime, $originalName);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if (!$ok) {
        @unlink($path);
    }
    return $ok;
}

function completeDeletionRequestWithEvidence($connect, $inserted, $file) {
    if (!$inserted) {
        return false;
    }
    $requestId = (int)mysqli_insert_id($connect);
    if ($requestId > 0 && saveDeletionEvidence($connect, $requestId, $file)) {
        return true;
    }
    if ($requestId > 0 && $stmt = mysqli_prepare($connect, 'DELETE FROM delete_requests WHERE id = ?')) {
        mysqli_stmt_bind_param($stmt, 'i', $requestId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    return false;
}

function deleteDeletionEvidence($connect, $requestId) {
    $fileName = null;
    if ($stmt = mysqli_prepare($connect, 'SELECT file_name FROM delete_request_proofs WHERE request_id = ? LIMIT 1')) {
        mysqli_stmt_bind_param($stmt, 'i', $requestId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = $result ? mysqli_fetch_assoc($result) : null;
        $fileName = $row['file_name'] ?? null;
        mysqli_stmt_close($stmt);
    }
    if ($stmt = mysqli_prepare($connect, 'DELETE FROM delete_request_proofs WHERE request_id = ?')) {
        mysqli_stmt_bind_param($stmt, 'i', $requestId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if ($fileName && preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/', $fileName)) {
        @unlink(dirname(__DIR__) . '/uploads/delete_request_proofs/' . $fileName);
    }
}
