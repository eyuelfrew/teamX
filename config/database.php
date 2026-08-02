<?php
if (!defined('APP_NAME')) define('APP_NAME', 'ProjectTracker');
if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');

function getDbConfigValue($name, $envKey, $default) {
    if (defined($name)) {
        $value = constant($name);
        if ($value !== null && $value !== '') {
            return $value;
        }
    }

    $value = getenv($envKey);
    if ($value !== false && $value !== '') {
        return $value;
    }

    return $default;
}

$configFile = __DIR__ . '/installed.php';

if (file_exists($configFile)) {
    require $configFile;
}

// Use 127.0.0.1 instead of localhost to force TCP connection (avoids socket path issues with XAMPP/LAMPP)
if (!defined('DB_HOST')) {
    define('DB_HOST', getDbConfigValue('DB_HOST', 'DB_HOST', '127.0.0.1'));
}

if (!defined('DB_NAME')) {
    define('DB_NAME', getDbConfigValue('DB_NAME', 'DB_NAME', 'project_tracker'));
}

if (!defined('DB_USER')) {
    define('DB_USER', getDbConfigValue('DB_USER', 'DB_USER', 'root'));
}

if (!defined('DB_PASS')) {
    define('DB_PASS', getDbConfigValue('DB_PASS', 'DB_PASS', ''));
}

if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER')) {
    return false;
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','member') DEFAULT 'member',
        avatar_color VARCHAR(7) DEFAULT '#6c5ce7',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL,
        role_title VARCHAR(100),
        department VARCHAR(100),
        phone VARCHAR(30),
        status ENUM('active','inactive') DEFAULT 'active',
        avatar_color VARCHAR(7) DEFAULT '#6c5ce7',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(200) NOT NULL,
        description TEXT,
        status ENUM('planning','active','on_hold','completed') DEFAULT 'planning',
        priority ENUM('low','medium','high','critical') DEFAULT 'medium',
        start_date DATE,
        end_date DATE,
        budget DECIMAL(12,2) DEFAULT 0,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        assigned_to INT,
        title VARCHAR(200) NOT NULL,
        description TEXT,
        status ENUM('todo','in_progress','review','done') DEFAULT 'todo',
        priority ENUM('low','medium','high','critical') DEFAULT 'medium',
        due_date DATE,
        story_points INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        FOREIGN KEY (assigned_to) REFERENCES members(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(50) NOT NULL,
        entity_type VARCHAR(50),
        entity_id INT,
        details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    // Notifications table
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        from_user_id INT,
        type VARCHAR(50) NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT,
        entity_type VARCHAR(50),
        entity_id INT,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    // Online presence table
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_presence (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        status ENUM('online','away','offline') DEFAULT 'offline',
        last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // App settings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        setting_type ENUM('text','textarea','number','boolean','json') DEFAULT 'text',
        category VARCHAR(50) DEFAULT 'general',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Add completed_at column to tasks if missing (safe to run multiple times)
    try {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN completed_at TIMESTAMP NULL AFTER due_date");
    } catch (PDOException $e) { /* column already exists */ }

    // Add performance indexes (safe to run multiple times)
    $indexes = [
        "CREATE INDEX idx_notifications_user_read ON notifications (user_id, is_read, created_at)",

        "CREATE INDEX idx_activity_log_entity ON activity_log (entity_type, entity_id)",
        "CREATE INDEX idx_activity_log_user ON activity_log (user_id, created_at)",
        "CREATE INDEX idx_tasks_assigned ON tasks (assigned_to, status)",
        "CREATE INDEX idx_tasks_project ON tasks (project_id, status)",
    ];
    foreach ($indexes as $idx) {
        try { $pdo->exec($idx); } catch (PDOException $e) { /* index already exists */ }
    }

    // Sprints table
    $pdo->exec("CREATE TABLE IF NOT EXISTS sprints (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        name VARCHAR(200) NOT NULL,
        goal TEXT,
        start_date DATE,
        end_date DATE,
        status ENUM('planning','active','completed') DEFAULT 'planning',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )");

    // Labels table
    $pdo->exec("CREATE TABLE IF NOT EXISTS labels (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        color VARCHAR(7) DEFAULT '#6c5ce7',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Task-Label junction table
    $pdo->exec("CREATE TABLE IF NOT EXISTS task_labels (
        task_id INT NOT NULL,
        label_id INT NOT NULL,
        PRIMARY KEY (task_id, label_id),
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (label_id) REFERENCES labels(id) ON DELETE CASCADE
    )");

    // Sprint-Task junction table
    $pdo->exec("CREATE TABLE IF NOT EXISTS sprint_tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sprint_id INT NOT NULL,
        task_id INT NOT NULL,
        position INT DEFAULT 0,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_sprint_task (sprint_id, task_id),
        FOREIGN KEY (sprint_id) REFERENCES sprints(id) ON DELETE CASCADE,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
    )");

    // Task dependencies table
    $pdo->exec("CREATE TABLE IF NOT EXISTS task_dependencies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        depends_on_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_dependency (task_id, depends_on_id),
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (depends_on_id) REFERENCES tasks(id) ON DELETE CASCADE
    )");

    // Task attachments table
    $pdo->exec("CREATE TABLE IF NOT EXISTS task_attachments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        user_id INT NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        stored_name VARCHAR(255) NOT NULL,
        file_size INT NOT NULL DEFAULT 0,
        mime_type VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // User notification preferences table
    $pdo->exec("CREATE TABLE IF NOT EXISTS notification_preferences (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        notify_task_assigned TINYINT(1) DEFAULT 1,
        notify_task_completed TINYINT(1) DEFAULT 1,
        notify_project_created TINYINT(1) DEFAULT 1,
        notify_project_updated TINYINT(1) DEFAULT 1,

        notify_member_joined TINYINT(1) DEFAULT 1,
        email_task_assigned TINYINT(1) DEFAULT 1,
        email_task_completed TINYINT(1) DEFAULT 1,
        email_project_created TINYINT(1) DEFAULT 1,
        email_project_updated TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // Insert default settings if empty
    $settingsCount = $pdo->query("SELECT COUNT(*) FROM app_settings")->fetchColumn();
    if ($settingsCount == 0) {
        $defaultSettings = [
            ['app_name', 'ProjectTracker', 'text', 'general'],
            ['company_name', '', 'text', 'general'],
            ['company_email', '', 'text', 'general'],
            ['timezone', 'UTC', 'text', 'general'],
            ['date_format', 'M j, Y', 'text', 'general'],
            ['enable_notifications', '1', 'boolean', 'features'],

            ['enable_presence', '1', 'boolean', 'features'],
            ['ws_host', 'localhost', 'text', 'websocket'],
            ['ws_port', '8080', 'number', 'websocket'],
            ['theme_color', '#6c5ce7', 'text', 'appearance'],
            ['sidebar_collapsed', '0', 'boolean', 'appearance'],
            ['email_notifications', '1', 'boolean', 'email'],
            ['email_mailer', 'mail', 'text', 'email'],
            ['email_from', '', 'text', 'email'],
            ['email_from_name', 'ProjectTracker', 'text', 'email'],
            ['smtp_host', 'smtp.gmail.com', 'text', 'email'],
            ['smtp_port', '587', 'number', 'email'],
            ['smtp_username', '', 'text', 'email'],
            ['smtp_password', '', 'text', 'email'],
            ['smtp_encryption', 'tls', 'text', 'email'],
        ];
        $stmt = $pdo->prepare("INSERT INTO app_settings (setting_key, setting_value, setting_type, category) VALUES (?, ?, ?, ?)");
        foreach ($defaultSettings as $s) {
            $stmt->execute($s);
        }
    }

} catch (PDOException $e) {
    if (str_contains($e->getMessage(), 'could not find driver')) {
        die('The PHP MySQL PDO driver is not installed. Enable the PDO MySQL extension in your PHP installation before continuing. On Ubuntu/Debian, install php8.3-mysql (or php-mysql); on XAMPP, enable pdo_mysql in php.ini and restart Apache.');
    }

    die("Database connection failed: " . $e->getMessage());
}
