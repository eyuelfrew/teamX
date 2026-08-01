<?php
/**
 * Chat API endpoint
 * Handles fetching chat messages and channels
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$channel = $_GET['channel'] ?? 'general';
$userId = $_SESSION['user_id'];

switch ($action) {
    case 'messages':
        // Get messages for a channel
        $limit = min(intval($_GET['limit'] ?? 50), 200);
        $before = intval($_GET['before'] ?? 0); // message ID for pagination
        
        if ($channel === 'direct') {
            // Direct messages with a specific user
            $otherUserId = intval($_GET['with_user'] ?? 0);
            if (!$otherUserId) {
                echo json_encode(['error' => 'with_user required for direct messages']);
                exit;
            }
            
            $where = "WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))";
            $params = [$userId, $otherUserId, $otherUserId, $userId];
        } else {
            $where = "WHERE channel = ? AND receiver_id IS NULL";
            $params = [$channel];
        }
        
        if ($before > 0) {
            $where .= " AND id < ?";
            $params[] = $before;
        }
        
        $params[] = $limit;
        
        $stmt = $pdo->prepare("SELECT cm.*, u.name as sender_name, u.avatar_color as sender_avatar 
            FROM chat_messages cm 
            LEFT JOIN users u ON cm.sender_id = u.id 
            $where 
            ORDER BY cm.id DESC 
            LIMIT " . end($params));
        array_pop($params);
        $stmt->execute($params);
        $messages = array_reverse($stmt->fetchAll());
        
        echo json_encode(['messages' => $messages]);
        break;
        
    case 'channels':
        // Get available channels
        $channels = [
            ['id' => 'general', 'name' => 'General', 'icon' => 'fas fa-comments', 'type' => 'channel'],
            ['id' => 'projects', 'name' => 'Projects', 'icon' => 'fas fa-folder', 'type' => 'channel'],
            ['id' => 'tasks', 'name' => 'Tasks', 'icon' => 'fas fa-check-circle', 'type' => 'channel'],
        ];
        
        echo json_encode(['channels' => $channels]);
        break;
        
    case 'direct_users':
        // Get users available for direct messages
        $stmt = $pdo->prepare("SELECT u.id, u.name, u.avatar_color, 
            COALESCE(up.status, 'offline') as online_status,
            up.last_seen
            FROM users u 
            LEFT JOIN user_presence up ON u.id = up.user_id
            WHERE u.id != ? 
            ORDER BY 
                CASE COALESCE(up.status, 'offline') WHEN 'online' THEN 0 WHEN 'away' THEN 1 ELSE 2 END,
                u.name");
        $stmt->execute([$userId]);
        $users = $stmt->fetchAll();
        
        // Get last message for each conversation
        foreach ($users as &$user) {
            $stmt = $pdo->prepare("SELECT message, created_at, sender_id 
                FROM chat_messages 
                WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
                ORDER BY id DESC LIMIT 1");
            $stmt->execute([$userId, $user['id'], $user['id'], $userId]);
            $user['last_message'] = $stmt->fetch();
            
            // Unread count
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM chat_messages 
                WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
            $stmt->execute([$user['id'], $userId]);
            $user['unread_count'] = (int)$stmt->fetchColumn();
        }
        
        echo json_encode(['users' => $users]);
        break;
        
    case 'mark_read':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'POST required']); exit; }
        if (!verifyCsrfToken()) { http_response_code(403); echo json_encode(['error' => 'Invalid CSRF token']); exit; }
        $senderId = intval($_POST['sender_id'] ?? $_GET['sender_id'] ?? 0);
        if ($senderId) {
            $stmt = $pdo->prepare("UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
            $stmt->execute([$senderId, $userId]);
        }
        echo json_encode(['success' => true]);
        break;
        
    case 'unread_count':
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM chat_messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        echo json_encode(['count' => (int)$stmt->fetchColumn()]);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
}
