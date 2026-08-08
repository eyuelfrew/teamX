<?php
/**
 * Cron Cleanup Script for ProjectTracker
 * 
 * Run periodically (e.g., daily via cron) to clean up old data:
 * - Notifications older than 30 days
 * - Chat messages older than 90 days
 * - Stale presence entries
 * 
 * Usage: php cron_cleanup.php
 * Or set up a cron job: 0 2 * * * php /path/to/cron_cleanup.php
 */

// Prevent web access
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from command line.');
}

$configFile = __DIR__ . '/config/installed.php';
if (!file_exists($configFile)) {
    die("Application not installed.\n");
}
require_once __DIR__ . '/config/database.php';

echo "ProjectTracker Cleanup - " . date('Y-m-d H:i:s') . "\n";
echo str_repeat('=', 40) . "\n\n";

try {
    // 1. Delete read notifications older than 30 days
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE is_read = 1 AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "[$deleted] Read notifications older than 30 days deleted\n";

    // 2. Delete unread notifications older than 90 days (keep unread longer)
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE is_read = 0 AND created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "[$deleted] Old unread notifications (90+ days) deleted\n";

    // 3. Delete chat messages older than 90 days (table may not exist on old installs)
    try {
        $chatTable = $pdo->query("SHOW TABLES LIKE 'chat_messages'")->fetch();
        if ($chatTable) {
            $stmt = $pdo->prepare("DELETE FROM chat_messages WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
            $stmt->execute();
            $deleted = $stmt->rowCount();
            echo "[$deleted] Chat messages older than 90 days deleted\n";
        } else {
            echo "[0] Chat messages table not found, skipping\n";
        }
    } catch (PDOException $e) {
        echo "[0] Chat messages table not found, skipping\n";
    }

    // 4. Mark users as offline if not seen in 5 minutes
    $stmt = $pdo->prepare("UPDATE user_presence SET status = 'offline' WHERE status != 'offline' AND last_seen < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute();
    $updated = $stmt->rowCount();
    echo "[$updated] Stale presence entries marked offline\n";

    // 5. Delete activity log entries older than 180 days
    $stmt = $pdo->prepare("DELETE FROM activity_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 180 DAY)");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "[$deleted] Old activity log entries (180+ days) deleted\n";

    echo "\nCleanup completed successfully.\n";

} catch (PDOException $e) {
    echo "Error during cleanup: " . $e->getMessage() . "\n";
    exit(1);
}
