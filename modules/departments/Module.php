<?php
namespace App\Modules\Departments;

use App\Core\Module as BaseModule;
use App\Core\App;

class DepartmentsModule extends BaseModule {
    protected $name = 'departments';
    protected $version = '1.0.0';
    protected $description = 'Department and organizational structure management with org chart and reporting';
    protected $author = 'ProjectTracker';
    protected $dependencies = [];
    protected $permissions = [
        ['name' => 'departments.view', 'description' => 'View departments', 'category' => 'departments'],
        ['name' => 'departments.create', 'description' => 'Create departments', 'category' => 'departments'],
        ['name' => 'departments.edit', 'description' => 'Edit departments', 'category' => 'departments'],
        ['name' => 'departments.delete', 'description' => 'Delete departments', 'category' => 'departments'],
        ['name' => 'departments.reports', 'description' => 'View department reports', 'category' => 'departments'],
        ['name' => 'departments.orgchart', 'description' => 'View organization chart', 'category' => 'departments'],
    ];
    
    public function register(App $app) {
        $app->bind('module.departments.routes', function() {
            return [
                // Departments
                'GET /departments' => [DepartmentController::class, 'index'],
                'GET /departments/create' => [DepartmentController::class, 'create'],
                'POST /departments/store' => [DepartmentController::class, 'store'],
                'GET /departments/{id}' => [DepartmentController::class, 'show'],
                'GET /departments/{id}/edit' => [DepartmentController::class, 'edit'],
                'POST /departments/{id}/update' => [DepartmentController::class, 'update'],
                'POST /departments/{id}/delete' => [DepartmentController::class, 'destroy'],
                
                // Org Chart
                'GET /orgchart' => [OrgChartController::class, 'index'],
                
                // Reports
                'GET /department-reports' => [ReportsController::class, 'index'],
            ];
        });
    }
    
    public function install($pdo) {
        // Departments table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS departments (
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
            )
        ");
        
        // Positions table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS positions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                level INT DEFAULT 1,
                department_id INT DEFAULT NULL,
                description TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
            )
        ");
        
        // Insert default departments if empty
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
        
        // Insert default positions if empty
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
    }
    
    public function uninstall($pdo) {
        // Optional: drop tables
        // $pdo->exec("DROP TABLE IF EXISTS positions");
        // $pdo->exec("DROP TABLE IF EXISTS departments");
    }
}
