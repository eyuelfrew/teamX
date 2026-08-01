<?php
/**
 * Notification API endpoint
 * Handles creating, reading, and managing notifications
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'create':
        // Admin creates notification for a user
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        
        if (!verifyCsrfToken()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }
        
        $userId = intval($_POST['user_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $entityType = $_POST['entity_type'] ?? null;
        $entityId = $_POST['entity_id'] ?? null;
        
        if (!$userId || !$title) {
            http_response_code(400);
            echo json_encode(['error' => 'user_id and title are required']);
            exit;
        }
        
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, from_user_id, type, title, message, entity_type, entity_id) VALUES (?, ?, 'manual', ?, ?, ?, ?)");
        $stmt->execute([$userId, $_SESSION['user_id'], $title, $message, $entityType, $entityId]);
        
        $notificationId = $pdo->lastInsertId();
        
        echo json_encode(['success' => true, 'id' => (int)$notificationId]);
        break;
        
    case 'list':
        // Get current user's notifications
        $limit = min(intval($_GET['limit'] ?? 20), 100);
        $offset = intval($_GET['offset'] ?? 0);
        $unreadOnly = isset($_GET['unread']) && $_GET['unread'] === '1';
        
        $where = "WHERE n.user_id = ?";
        $params = [$_SESSION['user_id']];
        
        if ($unreadOnly) {
            $where .= " AND n.is_read = 0";
        }
        
        $stmt = $pdo->prepare("SELECT n.*, u.name as from_user_name 
            FROM notifications n 
            LEFT JOIN users u ON n.from_user_id = u.id 
            $where 
            ORDER BY n.created_at DESC 
            LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        $notifications = $stmt->fetchAll();
        
        // Get unread count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        $unreadCount = $stmt->fetchColumn();
        
        echo json_encode([
            'notifications' => $notifications,
            'unread_count' => (int)$unreadCount,
            'total' => count($notifications),
        ]);
        break;
        
    case 'read':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'POST required']); exit; }
        if (!verifyCsrfToken()) { http_response_code(403); echo json_encode(['error' => 'Invalid CSRF token']); exit; }
        $notifId = intval($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($notifId) {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$notifId, $_SESSION['user_id']]);
        }
        echo json_encode(['success' => true]);
        break;
        
    case 'read_all':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'POST required']); exit; }
        if (!verifyCsrfToken()) { http_response_code(403); echo json_encode(['error' => 'Invalid CSRF token']); exit; }
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        echo json_encode(['success' => true]);
        break;
        
    case 'delete':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'POST required']); exit; }
        if (!verifyCsrfToken()) { http_response_code(403); echo json_encode(['error' => 'Invalid CSRF token']); exit; }
        $notifId = intval($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($notifId) {
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
            $stmt->execute([$notifId, $_SESSION['user_id']]);
        }
        echo json_encode(['success' => true]);
        break;
        
    case 'unread_count':
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        echo json_encode(['count' => (int)$stmt->fetchColumn()]);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
}
