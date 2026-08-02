<?php
/**
 * File attachment helper for tasks
 */

// Allowed file types and max size
define('ALLOWED_ATTACHMENT_TYPES', [
    'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml',
    'application/pdf',
    'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'text/plain', 'text/csv',
    'application/zip', 'application/x-rar-compressed',
    'video/mp4', 'video/webm',
    'audio/mpeg', 'audio/wav'
]);
define('MAX_ATTACHMENT_SIZE', 10 * 1024 * 1024); // 10MB

/**
 * Upload a file attachment for a task
 */
function uploadTaskAttachment($taskId, $file, $userId) {
    global $pdo;
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload failed with error code: ' . $file['error']];
    }
    
    if ($file['size'] > MAX_ATTACHMENT_SIZE) {
        return ['success' => false, 'error' => 'File is too large. Maximum size is 10MB.'];
    }
    
    // Check MIME type using fileinfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    
    if (!in_array($mimeType, ALLOWED_ATTACHMENT_TYPES)) {
        return ['success' => false, 'error' => 'File type "' . $mimeType . '" is not allowed.'];
    }
    
    // Generate unique stored name
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
    
    $uploadDir = __DIR__ . '/../uploads/tasks/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $destination = $uploadDir . $storedName;
    
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file.'];
    }
    
    // Store in database
    $stmt = $pdo->prepare("INSERT INTO task_attachments (task_id, user_id, original_name, stored_name, file_size, mime_type) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$taskId, $userId, $file['name'], $storedName, $file['size'], $mimeType]);
    
    logActivity('attached', 'task', $taskId, "Uploaded file: " . $file['name']);
    
    return ['success' => true, 'id' => $pdo->lastInsertId(), 'name' => $file['name'], 'size' => $file['size'], 'mime_type' => $mimeType];
}

/**
 * Get all attachments for a task
 */
function getTaskAttachments($taskId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT a.*, u.name as uploaded_by FROM task_attachments a LEFT JOIN users u ON a.user_id = u.id WHERE a.task_id = ? ORDER BY a.created_at DESC");
    $stmt->execute([$taskId]);
    return $stmt->fetchAll();
}

/**
 * Delete an attachment
 */
function deleteAttachment($attachmentId, $userId = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM task_attachments WHERE id = ?");
    $stmt->execute([$attachmentId]);
    $attachment = $stmt->fetch();
    
    if (!$attachment) {
        return ['success' => false, 'error' => 'Attachment not found.'];
    }
    
    // Delete file from disk
    $filePath = __DIR__ . '/../uploads/tasks/' . $attachment['stored_name'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM task_attachments WHERE id = ?");
    $stmt->execute([$attachmentId]);
    
    logActivity('removed_attachment', 'task', $attachment['task_id'], "Removed file: " . $attachment['original_name']);
    
    return ['success' => true];
}

/**
 * Get file icon class based on MIME type
 */
function getFileIcon($mimeType) {
    $icons = [
        'image/jpeg' => 'fa-file-image',
        'image/png' => 'fa-file-image',
        'image/gif' => 'fa-file-image',
        'image/webp' => 'fa-file-image',
        'application/pdf' => 'fa-file-pdf',
        'application/msword' => 'fa-file-word',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'fa-file-word',
        'application/vnd.ms-excel' => 'fa-file-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'fa-file-excel',
        'text/plain' => 'fa-file-alt',
        'text/csv' => 'fa-file-csv',
        'application/zip' => 'fa-file-archive',
        'application/x-rar-compressed' => 'fa-file-archive',
        'video/mp4' => 'fa-file-video',
        'video/webm' => 'fa-file-video',
        'audio/mpeg' => 'fa-file-audio',
        'audio/wav' => 'fa-file-audio',
    ];
    return $icons[$mimeType] ?? 'fa-file';
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}
