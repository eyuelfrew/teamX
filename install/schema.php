<?php
/**
 * Base Database Schema
 *
 * Creates the full ProjectTracker schema (tables, indexes, seed data).
 * This is intentionally NOT run on every request — it is invoked once by the
 * installer (setup.php) and self-heals only when core tables are missing.
 *
 * All statements are idempotent (safe to run multiple times).
 */

function run_schema($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','manager','lead','member','viewer') DEFAULT 'member',
        avatar_color VARCHAR(7) DEFAULT '#6c5ce7',
        reset_token VARCHAR(255) DEFAULT NULL,
        reset_expires DATETIME DEFAULT NULL,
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

    $pdo->exec("CREATE TABLE IF NOT EXISTS user_presence (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        status ENUM('online','away','offline') DEFAULT 'offline',
        last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        setting_type ENUM('text','textarea','number','boolean','json') DEFAULT 'text',
        category VARCHAR(50) DEFAULT 'general',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Legacy column additions (safe to run multiple times)
    try {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN completed_at TIMESTAMP NULL AFTER due_date");
    } catch (PDOException $e) { /* column already exists */ }

    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) DEFAULT NULL");
    } catch (PDOException $e) { /* column already exists */ }
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN reset_expires DATETIME DEFAULT NULL");
    } catch (PDOException $e) { /* column already exists */ }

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

    $pdo->exec("CREATE TABLE IF NOT EXISTS labels (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        color VARCHAR(7) DEFAULT '#6c5ce7',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS task_labels (
        task_id INT NOT NULL,
        label_id INT NOT NULL,
        PRIMARY KEY (task_id, label_id),
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (label_id) REFERENCES labels(id) ON DELETE CASCADE
    )");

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

    $pdo->exec("CREATE TABLE IF NOT EXISTS task_dependencies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        task_id INT NOT NULL,
        depends_on_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_dependency (task_id, depends_on_id),
        FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
        FOREIGN KEY (depends_on_id) REFERENCES tasks(id) ON DELETE CASCADE
    )");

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

    $pdo->exec("CREATE TABLE IF NOT EXISTS departments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(200) NOT NULL,
        description TEXT,
        parent_id INT DEFAULT NULL,
        manager_id INT DEFAULT NULL,
        head_id INT DEFAULT NULL,
        budget DECIMAL(12,2) DEFAULT 0,
        status ENUM('active','inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (parent_id) REFERENCES departments(id) ON DELETE SET NULL,
        FOREIGN KEY (manager_id) REFERENCES members(id) ON DELETE SET NULL,
        FOREIGN KEY (head_id) REFERENCES members(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS positions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        level INT DEFAULT 1,
        department_id INT DEFAULT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS financial_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type ENUM('income','expense','transfer') NOT NULL,
        category VARCHAR(100) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        description TEXT,
        reference_number VARCHAR(100),
        project_id INT DEFAULT NULL,
        department_id INT DEFAULT NULL,
        transaction_date DATE NOT NULL,
        payment_method VARCHAR(50),
        status ENUM('pending','completed','cancelled') DEFAULT 'completed',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS invoices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_number VARCHAR(50) NOT NULL UNIQUE,
        client_name VARCHAR(200) NOT NULL,
        client_email VARCHAR(255),
        project_id INT DEFAULT NULL,
        subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
        tax_rate DECIMAL(5,2) DEFAULT 0,
        tax_amount DECIMAL(12,2) DEFAULT 0,
        total DECIMAL(12,2) NOT NULL DEFAULT 0,
        status ENUM('draft','sent','paid','overdue','cancelled') DEFAULT 'draft',
        due_date DATE,
        paid_date DATE,
        notes TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS invoice_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_id INT NOT NULL,
        description VARCHAR(255) NOT NULL,
        quantity DECIMAL(10,2) DEFAULT 1,
        unit_price DECIMAL(12,2) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
    )");

    // Reporting structure + positions on members (safe to run multiple times)
    try {
        $pdo->exec("ALTER TABLE members ADD COLUMN reports_to INT DEFAULT NULL AFTER department");
        $pdo->exec("ALTER TABLE members ADD COLUMN position_id INT DEFAULT NULL AFTER reports_to");
        $pdo->exec("ALTER TABLE members ADD FOREIGN KEY (reports_to) REFERENCES members(id) ON DELETE SET NULL");
        $pdo->exec("ALTER TABLE members ADD FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE SET NULL");
    } catch (PDOException $e) { /* columns already exist */ }

    try {
        $pdo->exec("ALTER TABLE members ADD COLUMN department_id INT DEFAULT NULL AFTER department");
        $pdo->exec("ALTER TABLE members ADD FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL");
    } catch (PDOException $e) { /* column already exists */ }

    $deptCount = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
    if ($deptCount == 0) {
        $defaultDepts = [
            ['Executive', 'Executive leadership team', null, null],
            ['Engineering', 'Software development and technical operations', null, null],
            ['Marketing', 'Marketing, branding, and communications', null, null],
            ['Sales', 'Sales and business development', null, null],
            ['Human Resources', 'Human resources and people operations', null, null],
            ['Finance', 'Finance, accounting, and legal', null, null],
            ['Operations', 'Operations and administration', null, null],
        ];
        $stmt = $pdo->prepare("INSERT INTO departments (name, description, parent_id, manager_id) VALUES (?, ?, ?, ?)");
        foreach ($defaultDepts as $d) {
            $stmt->execute($d);
        }
    }

    $posCount = $pdo->query("SELECT COUNT(*) FROM positions")->fetchColumn();
    if ($posCount == 0) {
        $defaultPositions = [
            ['CEO', 10, null],
            ['CTO', 9, null],
            ['VP', 8, null],
            ['Director', 7, null],
            ['Manager', 6, null],
            ['Team Lead', 5, null],
            ['Senior', 4, null],
            ['Mid-Level', 3, null],
            ['Junior', 2, null],
            ['Intern', 1, null],
        ];
        $stmt = $pdo->prepare("INSERT INTO positions (name, level, department_id) VALUES (?, ?, ?)");
        foreach ($defaultPositions as $p) {
            $stmt->execute($p);
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        category VARCHAR(50) NOT NULL DEFAULT 'general',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS role_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        role VARCHAR(50) NOT NULL,
        permission_id INT NOT NULL,
        UNIQUE KEY unique_role_permission (role, permission_id),
        FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
    )");

    $permCount = $pdo->query("SELECT COUNT(*) FROM permissions")->fetchColumn();
    if ($permCount == 0) {
        $defaultPermissions = [
            ['projects.view', 'View projects', 'projects'],
            ['projects.create', 'Create projects', 'projects'],
            ['projects.edit', 'Edit projects', 'projects'],
            ['projects.delete', 'Delete projects', 'projects'],
            ['tasks.view', 'View tasks', 'tasks'],
            ['tasks.create', 'Create tasks', 'tasks'],
            ['tasks.edit', 'Edit tasks', 'tasks'],
            ['tasks.delete', 'Delete tasks', 'tasks'],
            ['tasks.assign', 'Assign tasks to members', 'tasks'],
            ['team.view', 'View team members', 'team'],
            ['team.create', 'Add team members', 'team'],
            ['team.edit', 'Edit team members', 'team'],
            ['team.delete', 'Delete team members', 'team'],
            ['departments.view', 'View departments', 'departments'],
            ['departments.create', 'Create departments', 'departments'],
            ['departments.edit', 'Edit departments', 'departments'],
            ['departments.delete', 'Delete departments', 'departments'],
            ['finance.view', 'View finance data', 'finance'],
            ['finance.create', 'Create transactions', 'finance'],
            ['finance.edit', 'Edit transactions', 'finance'],
            ['finance.delete', 'Delete transactions', 'finance'],
            ['finance.invoices', 'Manage invoices', 'finance'],
            ['finance.budget', 'View budget tracking', 'finance'],
            ['reports.view', 'View reports', 'reports'],
            ['reports.department', 'View department reports', 'reports'],
            ['sprints.view', 'View sprints', 'sprints'],
            ['sprints.create', 'Create sprints', 'sprints'],
            ['sprints.edit', 'Edit sprints', 'sprints'],
            ['sprints.delete', 'Delete sprints', 'sprints'],
            ['settings.view', 'View settings', 'settings'],
            ['settings.edit', 'Edit settings', 'settings'],
            ['settings.users', 'Manage users', 'settings'],
            ['notifications.view', 'View notifications', 'notifications'],
        ];
        $stmt = $pdo->prepare("INSERT INTO permissions (name, description, category) VALUES (?, ?, ?)");
        foreach ($defaultPermissions as $p) {
            $stmt->execute($p);
        }

        $allPerms = $pdo->query("SELECT id FROM permissions")->fetchAll(PDO::FETCH_COLUMN);
        $stmt = $pdo->prepare("INSERT INTO role_permissions (role, permission_id) VALUES (?, ?)");
        foreach ($allPerms as $permId) {
            $stmt->execute(['admin', $permId]);
        }

        $roleDefaults = [
            'manager' => [
                'projects.view', 'projects.create', 'projects.edit', 'projects.delete',
                'tasks.view', 'tasks.create', 'tasks.edit', 'tasks.delete', 'tasks.assign',
                'team.view', 'team.create', 'team.edit', 'team.delete',
                'departments.view', 'departments.create', 'departments.edit', 'departments.delete',
                'finance.view',
                'reports.view', 'reports.department',
                'sprints.view', 'sprints.create', 'sprints.edit', 'sprints.delete',
                'notifications.view',
            ],
            'lead' => [
                'projects.view',
                'tasks.view', 'tasks.create', 'tasks.edit', 'tasks.delete', 'tasks.assign',
                'team.view', 'departments.view',
                'reports.view', 'reports.department',
                'sprints.view', 'sprints.create', 'sprints.edit', 'sprints.delete',
                'notifications.view',
            ],
            'member' => [
                'projects.view',
                'tasks.view', 'tasks.create', 'tasks.edit',
                'team.view', 'departments.view',
                'reports.view',
                'sprints.view', 'sprints.create', 'sprints.edit',
                'notifications.view',
            ],
            'viewer' => [
                'projects.view', 'tasks.view', 'team.view', 'departments.view',
                'reports.view', 'sprints.view', 'notifications.view',
            ],
        ];

        $permIdByName = $pdo->query("SELECT name, id FROM permissions")->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($roleDefaults as $role => $names) {
            foreach ($names as $permName) {
                if (isset($permIdByName[$permName])) {
                    $stmt->execute([$role, $permIdByName[$permName]]);
                }
            }
        }
    }

    // Login throttling table (also applied via migration for existing installs)
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        email VARCHAR(255) NOT NULL,
        success TINYINT(1) NOT NULL DEFAULT 0,
        attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_login_attempts_ip (ip_address, attempted_at),
        INDEX idx_login_attempts_email (email, attempted_at)
    ) ENGINE=InnoDB");

    // Chat messages (team chat persistence; safe no-op if unused)
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT NULL,
        message TEXT NOT NULL,
        room VARCHAR(50) DEFAULT 'general',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_chat_messages_room (room, created_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");
}
