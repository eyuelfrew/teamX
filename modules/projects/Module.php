<?php
namespace App\Modules\Projects;

use App\Core\Module as BaseModule;
use App\Core\App;

class ProjectsModule extends BaseModule {
    protected $name = 'projects';
    protected $version = '1.0.0';
    protected $description = 'Project management module with full CRUD operations';
    protected $author = 'ProjectTracker';
    protected $dependencies = [];
    protected $permissions = [
        ['name' => 'projects.view', 'description' => 'View projects', 'category' => 'projects'],
        ['name' => 'projects.create', 'description' => 'Create projects', 'category' => 'projects'],
        ['name' => 'projects.edit', 'description' => 'Edit projects', 'category' => 'projects'],
        ['name' => 'projects.delete', 'description' => 'Delete projects', 'category' => 'projects'],
    ];
    
    public function register(App $app) {
        // Register routes
        $app->bind('module.projects.routes', function() {
            return [
                'GET /projects' => [ProjectController::class, 'index'],
                'GET /projects/create' => [ProjectController::class, 'create'],
                'POST /projects/store' => [ProjectController::class, 'store'],
                'GET /projects/{id}' => [ProjectController::class, 'show'],
                'GET /projects/{id}/edit' => [ProjectController::class, 'edit'],
                'POST /projects/{id}/update' => [ProjectController::class, 'update'],
                'POST /projects/{id}/delete' => [ProjectController::class, 'destroy'],
            ];
        });
    }
    
    public function install($pdo) {
        // Create projects table if not exists
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS projects (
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
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            )
        ");
    }
    
    public function uninstall($pdo) {
        // Optional: drop table or just leave it
        // $pdo->exec("DROP TABLE IF EXISTS projects");
    }
}
