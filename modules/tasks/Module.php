<?php
namespace App\Modules\Tasks;

use App\Core\Module as BaseModule;
use App\Core\App;

class TasksModule extends BaseModule {
    protected $name = 'tasks';
    protected $version = '1.0.0';
    protected $description = 'Task management module with assignments, priorities, and tracking';
    protected $author = 'ProjectTracker';
    protected $dependencies = ['projects'];
    protected $permissions = [
        ['name' => 'tasks.view', 'description' => 'View tasks', 'category' => 'tasks'],
        ['name' => 'tasks.create', 'description' => 'Create tasks', 'category' => 'tasks'],
        ['name' => 'tasks.edit', 'description' => 'Edit tasks', 'category' => 'tasks'],
        ['name' => 'tasks.delete', 'description' => 'Delete tasks', 'category' => 'tasks'],
        ['name' => 'tasks.assign', 'description' => 'Assign tasks to members', 'category' => 'tasks'],
    ];
    
    public function register(App $app) {
        // Register routes
        $app->bind('module.tasks.routes', function() {
            return [
                'GET /tasks' => [TaskController::class, 'index'],
                'GET /tasks/create' => [TaskController::class, 'create'],
                'POST /tasks/store' => [TaskController::class, 'store'],
                'GET /tasks/{id}' => [TaskController::class, 'show'],
                'GET /tasks/{id}/edit' => [TaskController::class, 'edit'],
                'POST /tasks/{id}/update' => [TaskController::class, 'update'],
                'POST /tasks/{id}/delete' => [TaskController::class, 'destroy'],
            ];
        });
    }
    
    public function install($pdo) {
        // Create tasks table if not exists
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tasks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                project_id INT NOT NULL,
                assigned_to INT,
                title VARCHAR(200) NOT NULL,
                description TEXT,
                status ENUM('todo','in_progress','review','done') DEFAULT 'todo',
                priority ENUM('low','medium','high','critical') DEFAULT 'medium',
                due_date DATE,
                story_points INT DEFAULT 0,
                completed_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
                FOREIGN KEY (assigned_to) REFERENCES members(id) ON DELETE SET NULL
            )
        ");
        
        // Add indexes
        try {
            $pdo->exec("CREATE INDEX idx_tasks_project ON tasks (project_id, status)");
            $pdo->exec("CREATE INDEX idx_tasks_assigned ON tasks (assigned_to, status)");
        } catch (\PDOException $e) {
            // Index already exists
        }
    }
    
    public function uninstall($pdo) {
        // Optional: drop table
        // $pdo->exec("DROP TABLE IF EXISTS tasks");
    }
}
