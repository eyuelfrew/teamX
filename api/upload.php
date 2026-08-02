<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireAdmin();

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    if (!isset($_FILES['file'])) {
        throw new Exception('No file uploaded');
    }
    
    $file = $_FILES['file'];
    $type = $_POST['type'] ?? 'logo';
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Upload failed with error code: ' . $file['error']);
    }
    
    // Check file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File too large. Maximum size is 5MB');
    }
    
    // Validate file type
    $allowedTypes = [
        'logo' => ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'],
        'avatar' => ['image/jpeg', 'image/png', 'image/gif'],
        'attachment' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain']
    ];
    
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    
    if (!in_array($mimeType, $allowedTypes[$type] ?? [])) {
        throw new Exception('Invalid file type: ' . $mimeType);
    }
    
    // Create upload directory
    $uploadDir = __DIR__ . '/../uploads/' . $type . 's';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $type . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $filepath = $uploadDir . '/' . $filename;
    
    // Move file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    // Return relative URL
    $url = 'uploads/' . $type . 's/' . $filename;
    
    echo json_encode([
        'success' => true,
        'url' => $url,
        'filename' => $filename,
        'size' => $file['size']
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
