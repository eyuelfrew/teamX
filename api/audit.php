<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireAdmin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$userId = intval($_GET['user_id'] ?? 0);
$limit = min(intval($_GET['limit'] ?? 50), 100);
$offset = intval($_GET['offset'] ?? 0);

try {
    // Build query
    $query = "
        SELECT al.*, u.name as user_name, u.email as user_email
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.id
        WHERE 1=1
    ";
    $params = [];
    
    // Filter by action type
    if ($action) {
        $query .= " AND al.action = ?";
        $params[] = $action;
    }
    
    // Filter by user
    if ($userId) {
        $query .= " AND al.user_id = ?";
        $params[] = $userId;
    }
    
    // Order and limit
    $query .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) FROM activity_logs al WHERE 1=1";
    $countParams = [];
    
    if ($action) {
        $countQuery .= " AND al.action = ?";
        $countParams[] = $action;
    }
    if ($userId) {
        $countQuery .= " AND al.user_id = ?";
        $countParams[] = $userId;
    }
    
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($countParams);
    $total = $countStmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
