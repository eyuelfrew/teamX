<?php
/**
 * Global Helper Functions
 * 
 * These functions are available throughout the application.
 */

/**
 * Sanitize output
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Get user initials
 */
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= strtoupper($word[0]);
    }
    return $initials;
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get CSRF field HTML
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken() {
    if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /');
        exit;
    }
}

/**
 * Get current user
 */
function currentUser() {
    global $pdo;
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Check if user is admin
 */
function isAdmin() {
    $user = currentUser();
    return $user && $user['role'] === 'admin';
}

/**
 * Require admin
 */
function requireAdmin() {
    if (!isAdmin()) {
        setFlash('error', 'You do not have permission to perform this action.');
        header('Location: /dashboard');
        exit;
    }
}

/**
 * Check if user has permission
 */
function hasPermission($permission) {
    // For now, admins have all permissions
    if (isAdmin()) return true;
    
    // Check against user role permissions
    global $pdo;
    $userId = $_SESSION['user_id'] ?? 0;
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM role_permissions rp
        INNER JOIN permissions p ON rp.permission_id = p.id
        INNER JOIN users u ON rp.role = u.role
        WHERE u.id = ? AND p.name = ?
    ");
    $stmt->execute([$userId, $permission]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Require specific permission
 */
function requirePermission($permission) {
    if (!hasPermission($permission)) {
        setFlash('error', 'You do not have permission to access this page.');
        header('Location: /dashboard');
        exit;
    }
}

/**
 * Log activity
 */
function logActivity($action, $entityType = null, $entityId = null, $details = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'] ?? null, $action, $entityType, $entityId, $details]);
}

/**
 * Get setting value
 */
function getSetting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    } catch (PDOException $e) {
        return $default;
    }
}

/**
 * Get notification preference
 */
function getNotificationPreference($userId, $prefKey) {
    global $pdo;
    $allowedKeys = ['notify_project_created', 'notify_task_assigned', 'notify_task_completed',
                    'notify_sprint_started', 'notify_comment_added', 'notify_mention',
                    'notify_invoice_generated', 'email_project_created', 'email_task_assigned',
                    'email_task_completed', 'email_sprint_started', 'email_comment_added',
                    'email_mention', 'email_invoice_generated'];
    if (!in_array($prefKey, $allowedKeys, true)) {
        return true;
    }
    try {
        $stmt = $pdo->prepare("SELECT `{$prefKey}` FROM notification_preferences WHERE user_id = ?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? (bool)$row[$prefKey] : true;
    } catch (PDOException $e) {
        return true;
    }
}

/**
 * Create notification
 */
function createNotification($userId, $title, $message, $entityType = null, $entityId = null, $fromUserId = null, $prefKey = null) {
    global $pdo;
    
    if (getSetting('enable_notifications', '1') !== '1') return false;
    if ($prefKey && !getNotificationPreference($userId, $prefKey)) return false;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, from_user_id, type, title, message, entity_type, entity_id) VALUES (?, ?, 'system', ?, ?, ?, ?)");
        $stmt->execute([$userId, $fromUserId, $title, $message, $entityType, $entityId]);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($userId = null) {
    global $pdo;
    $userId = $userId ?? ($_SESSION['user_id'] ?? 0);
    if (!$userId) return 0;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}
