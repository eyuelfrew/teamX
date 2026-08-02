<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$userId = $_SESSION['user_id'];

switch ($action) {
    case 'upload':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        
        if (!verifyCsrfToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid security token']);
            exit;
        }
        
        $taskId = intval($_POST['task_id'] ?? 0);
        if (!$taskId || !isset($_FILES['file'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing task_id or file']);
            exit;
        }
        
        // Verify user has access to this task
        $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ?");
        $stmt->execute([$taskId]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Task not found']);
            exit;
        }
        
        require_once __DIR__ . '/../includes/attachments.php';
        $result = uploadTaskAttachment($taskId, $_FILES['file'], $userId);
        
        if ($result['success']) {
            echo json_encode(['success' => true, 'attachment' => $result]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => $result['error']]);
        }
        break;
        
    case 'delete':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        
        if (!verifyCsrfToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid security token']);
            exit;
        }
        
        $attachmentId = intval($_POST['attachment_id'] ?? 0);
        if (!$attachmentId) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing attachment_id']);
            exit;
        }
        
        require_once __DIR__ . '/../includes/attachments.php';
        $result = deleteAttachment($attachmentId, $userId);
        
        if ($result['success']) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => $result['error']]);
        }
        break;
        
    case 'download':
        $attachmentId = intval($_GET['id'] ?? 0);
        if (!$attachmentId) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing attachment id']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM task_attachments WHERE id = ?");
        $stmt->execute([$attachmentId]);
        $attachment = $stmt->fetch();
        
        if (!$attachment) {
            http_response_code(404);
            echo json_encode(['error' => 'Attachment not found']);
            exit;
        }
        
        $filePath = __DIR__ . '/../uploads/tasks/' . $attachment['stored_name'];
        if (!file_exists($filePath)) {
            http_response_code(404);
            echo json_encode(['error' => 'File not found on disk']);
            exit;
        }
        
        header('Content-Type: ' . $attachment['mime_type']);
        header('Content-Disposition: attachment; filename="' . $attachment['original_name'] . '"');
        header('Content-Length: ' . $attachment['file_size']);
        readfile($filePath);
        exit;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}
