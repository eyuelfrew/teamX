<?php
/**
 * Cleanup API endpoint
 * Allows admins to trigger cleanup from the Settings UI
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST required']);
    exit;
}

if (!verifyCsrfToken()) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

$results = [];

try {
    // Delete read notifications older than 30 days
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE is_read = 1 AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $results['notifications_read'] = $stmt->rowCount();

    // Delete unread notifications older than 90 days
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE is_read = 0 AND created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    $stmt->execute();
    $results['notifications_unread'] = $stmt->rowCount();

    // Delete chat messages older than 90 days (table may not exist on old installs)
    try {
        $chatTable = $pdo->query("SHOW TABLES LIKE 'chat_messages'")->fetch();
        if ($chatTable) {
            $stmt = $pdo->prepare("DELETE FROM chat_messages WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
            $stmt->execute();
            $results['chat_messages'] = $stmt->rowCount();
        } else {
            $results['chat_messages'] = 0;
        }
    } catch (PDOException $e) {
        $results['chat_messages'] = 0;
    }

    // Mark stale presence entries as offline
    $stmt = $pdo->prepare("UPDATE user_presence SET status = 'offline' WHERE status != 'offline' AND last_seen < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute();
    $results['presence_cleaned'] = $stmt->rowCount();

    // Delete activity log entries older than 180 days
    $stmt = $pdo->prepare("DELETE FROM activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 180 DAY)");
    $stmt->execute();
    $results['activity_log'] = $stmt->rowCount();

    logActivity('cleanup', 'system', null, 'Database cleanup executed');

    echo json_encode([
        'success' => true,
        'message' => 'Cleanup completed successfully',
        'results' => $results,
        'total_deleted' => array_sum($results),
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Cleanup failed: ' . $e->getMessage()]);
}
