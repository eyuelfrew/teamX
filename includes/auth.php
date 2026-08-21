<?php
ob_start();
session_start();

if (ini_get('session.use_strict_mode') !== '1') {
    ini_set('session.use_strict_mode', '1');
}
if (ini_get('session.cookie_httponly') !== '1') {
    ini_set('session.cookie_httponly', '1');
}
if (ini_get('session.use_only_cookies') !== '1') {
    ini_set('session.use_only_cookies', '1');
}
if (ini_get('session.cookie_samesite') !== 'Strict') {
    ini_set('session.cookie_samesite', 'Strict');
}
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', '1');
}

$isInstalled = file_exists(__DIR__ . '/../config/installed.php');

if ($isInstalled) {
    require_once __DIR__ . '/../config/database.php';
}

function isInstalled() {
    return file_exists(__DIR__ . '/../config/installed.php');
}

function requireInstall() {
    if (!isInstalled()) {
        header('Location: setup.php');
        exit;
    }
}

// The shared helpers below also exist in includes/helpers.php (loaded by the
// front controller's autoloader). Guards keep both files safe in any order.

if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin() {
        requireInstall();
        if (!isLoggedIn()) {
            header('Location: index.php');
            exit;
        }
    }
}

if (!function_exists('currentUser')) {
    function currentUser() {
        global $pdo;
        if (!isLoggedIn()) return null;
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
}

if (!function_exists('logActivity')) {
    function logActivity($action, $entityType = null, $entityId = null, $details = null) {
        global $pdo;
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'] ?? null, $action, $entityType, $entityId, $details]);
    }
}

if (!function_exists('getInitials')) {
    function getInitials($name) {
        $words = explode(' ', $name);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= strtoupper($word[0]);
        }
        return $initials;
    }
}

if (!function_exists('sanitize')) {
    function sanitize($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('setFlash')) {
    function setFlash($type, $message) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('getFlash')) {
    function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}

if (!function_exists('generateCsrfToken')) {
    function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrfField')) {
    function csrfField() {
        return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
    }
}

if (!function_exists('verifyCsrfToken')) {
    function verifyCsrfToken() {
        if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin() {
        $user = currentUser();
        return $user && $user['role'] === 'admin';
    }
}

// System roles (order = seniority). Keep in sync with users.role ENUM.
if (!function_exists('getSystemRoles')) {
    function getSystemRoles() {
        return [
            'admin' => ['label' => 'Admin', 'icon' => 'crown', 'color' => '#e17055', 'description' => 'Full access to everything, including finance, users and settings.'],
            'manager' => ['label' => 'Manager', 'icon' => 'user-tie', 'color' => '#a29bfe', 'description' => 'Manages projects, tasks, teams and sprints; can view finance.'],
            'lead' => ['label' => 'Team Lead', 'icon' => 'user-shield', 'color' => '#fdcb6e', 'description' => 'Leads a team: full control of tasks and sprints, can assign work.'],
            'member' => ['label' => 'Member', 'icon' => 'user', 'color' => '#0984e3', 'description' => 'Works on assigned projects, tasks and sprints.'],
            'viewer' => ['label' => 'Viewer', 'icon' => 'eye', 'color' => '#636e72', 'description' => 'Read-only access for clients and stakeholders.'],
        ];
    }
}

if (!function_exists('isValidRole')) {
    function isValidRole($role) {
        return array_key_exists($role, getSystemRoles());
    }
}

if (!function_exists('roleInfo')) {
    function roleInfo($role) {
        $roles = getSystemRoles();
        return $roles[$role] ?? ['label' => ucfirst($role), 'icon' => 'user', 'color' => '#0984e3'];
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin() {
        if (!isAdmin()) {
            setFlash('error', 'You do not have permission to perform this action.');
            header('Location: dashboard.php');
            exit;
        }
    }
}

// Permission-based access control
function getUserPermissions($userId = null) {
    global $pdo;
    $userId = $userId ?? ($_SESSION['user_id'] ?? 0);
    if (!$userId) return [];

    // Check session cache first (TTL'd so role/permission edits propagate)
    if (isset($_SESSION['user_permissions'])
        && $_SESSION['user_permissions']['user_id'] === $userId
        && isset($_SESSION['user_permissions']['cached_at'])
        && (time() - $_SESSION['user_permissions']['cached_at']) < 300) {
        return $_SESSION['user_permissions']['permissions'];
    }

    // Admins have all permissions
    $user = currentUser();
    if ($user && $user['role'] === 'admin') {
        $stmt = $pdo->query("SELECT name FROM permissions");
        $permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $stmt = $pdo->prepare(
            "SELECT p.name FROM permissions p
             INNER JOIN role_permissions rp ON p.id = rp.permission_id
             INNER JOIN users u ON rp.role = u.role
             WHERE u.id = ?"
        );
        $stmt->execute([$userId]);
        $permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // Cache in session
    $_SESSION['user_permissions'] = [
        'user_id' => $userId,
        'permissions' => $permissions,
        'cached_at' => time()
    ];

    return $permissions;
}

if (!function_exists('hasPermission')) {
    function hasPermission($permission) {
        $permissions = getUserPermissions();
        return in_array($permission, $permissions);
    }
}

function clearPermissionCache() {
    unset($_SESSION['user_permissions']);
}

if (!function_exists('requirePermission')) {
    function requirePermission($permission) {
        if (!hasPermission($permission)) {
            setFlash('error', 'You do not have permission to access this page.');
            header('Location: dashboard.php');
            exit;
        }
    }
}

function getRolePermissions($role) {
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT p.id, p.name, p.description, p.category
         FROM permissions p
         INNER JOIN role_permissions rp ON p.id = rp.permission_id
         WHERE rp.role = ?
         ORDER BY p.category, p.name"
    );
    $stmt->execute([$role]);
    return $stmt->fetchAll();
}

function setRolePermissions($role, $permissionIds) {
    global $pdo;
    try {
        // Delete existing permissions for this role
        $pdo->prepare("DELETE FROM role_permissions WHERE role = ?")->execute([$role]);

        // Insert new permissions
        $stmt = $pdo->prepare("INSERT INTO role_permissions (role, permission_id) VALUES (?, ?)");
        foreach ($permissionIds as $permId) {
            $stmt->execute([$role, intval($permId)]);
        }
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Include mail helper if not already loaded
if (!function_exists('sendEmail')) {
    require_once __DIR__ . '/mail.php';
}

// Notification helper
if (!function_exists('createNotification')) {
    function createNotification($userId, $title, $message, $entityType = null, $entityId = null, $fromUserId = null, $prefKey = null) {
        global $pdo;

        // Check global notifications setting
        if (getSetting('enable_notifications', '1') !== '1') return false;

        // Check user notification preferences
        if ($prefKey && !getNotificationPreference($userId, $prefKey)) return false;

        try {
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, from_user_id, type, title, message, entity_type, entity_id) VALUES (?, ?, 'system', ?, ?, ?, ?)");
            $stmt->execute([$userId, $fromUserId, $title, $message, $entityType, $entityId]);
            return $pdo->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }
}

if (!function_exists('getUnreadNotificationCount')) {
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
}

// User notification preferences
if (!function_exists('getNotificationPreference')) {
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
}

function setNotificationPreferences($userId, $preferences) {
    global $pdo;
    $allowedKeys = ['notify_project_created', 'notify_task_assigned', 'notify_task_completed',
                    'notify_sprint_started', 'notify_comment_added', 'notify_mention',
                    'notify_invoice_generated', 'email_project_created', 'email_task_assigned',
                    'email_task_completed', 'email_sprint_started', 'email_comment_added',
                    'email_mention', 'email_invoice_generated'];
    try {
        $stmt = $pdo->prepare("INSERT INTO notification_preferences (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id = user_id");
        $stmt->execute([$userId]);

        $fields = [];
        $values = [];
        foreach ($preferences as $key => $value) {
            if (!in_array($key, $allowedKeys, true)) continue;
            $fields[] = "`$key` = ?";
            $values[] = $value ? 1 : 0;
        }
        if (empty($fields)) return true;
        $values[] = $userId;

        $stmt = $pdo->prepare("UPDATE notification_preferences SET " . implode(', ', $fields) . " WHERE user_id = ?");
        $stmt->execute($values);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Settings helper (if not already defined)
if (!function_exists('getSetting')) {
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
}
