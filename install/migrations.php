<?php
/**
 * Schema Migrations
 *
 * Lightweight, versioned migrations. On every request config/database.php calls
 * run_migrations(), which only executes migrations that have not been applied
 * yet (tracked in the `schema_migrations` table). This is cheap (~1 query) and
 * replaces the old pattern of running ~36 DDL statements on every request.
 *
 * To add a migration:
 *   $migrations['2026_08_04_002_some_change'] = function($pdo) {
 *       $pdo->exec("...");
 *   };
 *
 * NEVER edit an already-applied migration. Always append a new one.
 */

function run_migrations($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
        name VARCHAR(100) NOT NULL PRIMARY KEY,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $applied = $pdo->query("SELECT name FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN);
    $applied = array_flip($applied);

    $migrations = [
        '2026_08_04_001_create_login_attempts' => function ($pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(45) NOT NULL,
                email VARCHAR(255) NOT NULL,
                success TINYINT(1) NOT NULL DEFAULT 0,
                attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_login_attempts_ip (ip_address, attempted_at),
                INDEX idx_login_attempts_email (email, attempted_at)
            ) ENGINE=InnoDB");
        },

        '2026_08_04_002_create_chat_messages' => function ($pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS chat_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT DEFAULT NULL,
                message TEXT NOT NULL,
                room VARCHAR(50) DEFAULT 'general',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_chat_messages_room (room, created_at),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB");
        },
        '2026_08_09_001_create_user_sessions' => function ($pdo) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS user_sessions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                token VARCHAR(128) NOT NULL UNIQUE,
                user_agent VARCHAR(255) DEFAULT NULL,
                ip_address VARCHAR(45) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                expires_at TIMESTAMP NOT NULL,
                INDEX idx_user_sessions_token (token),
                INDEX idx_user_sessions_user (user_id),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB");
        },

        '2026_08_18_001_expand_roles' => function ($pdo) {
            $pdo->exec("ALTER TABLE users
                MODIFY role ENUM('admin','manager','lead','member','viewer') DEFAULT 'member'");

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

            $stmt = $pdo->prepare(
                "INSERT IGNORE INTO role_permissions (role, permission_id)
                 SELECT ?, id FROM permissions WHERE name = ?"
            );
            foreach ($roleDefaults as $role => $names) {
                foreach ($names as $permName) {
                    $stmt->execute([$role, $permName]);
                }
            }
        },
    ];

    $stmt = $pdo->prepare("INSERT INTO schema_migrations (name) VALUES (?)");
    foreach ($migrations as $name => $up) {
        if (isset($applied[$name])) {
            continue;
        }
        $up($pdo);
        $stmt->execute([$name]);
    }
}
