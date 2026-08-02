<?php
namespace App\Modules\Reports;

use App\Core\Module as BaseModule;
use App\Core\App;

class ReportsModule extends BaseModule {
    protected $name = 'reports';
    protected $version = '1.0.0';
    protected $description = 'Comprehensive reporting module with project, task, team, and financial analytics';
    protected $author = 'ProjectTracker';
    protected $dependencies = ['projects', 'tasks'];
    protected $permissions = [
        ['name' => 'reports.view', 'description' => 'View reports dashboard', 'category' => 'reports'],
        ['name' => 'reports.projects', 'description' => 'View project reports', 'category' => 'reports'],
        ['name' => 'reports.tasks', 'description' => 'View task reports', 'category' => 'reports'],
        ['name' => 'reports.team', 'description' => 'View team performance reports', 'category' => 'reports'],
        ['name' => 'reports.financial', 'description' => 'View financial reports', 'category' => 'reports'],
        ['name' => 'reports.export', 'description' => 'Export reports', 'category' => 'reports'],
    ];
    
    public function register(App $app) {
        $app->bind('module.reports.routes', function() {
            return [
                // Main reports dashboard
                'GET /reports' => [ReportsController::class, 'index'],
                
                // Project reports
                'GET /reports/projects' => [ProjectReportsController::class, 'index'],
                'GET /reports/projects/overview' => [ProjectReportsController::class, 'overview'],
                
                // Task reports
                'GET /reports/tasks' => [TaskReportsController::class, 'index'],
                'GET /reports/tasks/performance' => [TaskReportsController::class, 'performance'],
                
                // Team reports
                'GET /reports/team' => [TeamReportsController::class, 'index'],
                'GET /reports/team/workload' => [TeamReportsController::class, 'workload'],
                
                // Financial reports
                'GET /reports/financial' => [FinancialReportsController::class, 'index'],
            ];
        });
    }
    
    public function install($pdo) {
        // No additional tables needed - uses existing tables
    }
    
    public function uninstall($pdo) {
        // Nothing to clean up
    }
}
