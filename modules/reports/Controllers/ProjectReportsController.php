<?php
namespace App\Modules\Reports\Controllers;

use App\Core\Database;

class ProjectReportsController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Project reports page
     */
    public function index() {
        // Project status distribution
        $projectStatuses = $this->db->fetchAll("
            SELECT status, COUNT(*) as count 
            FROM projects 
            GROUP BY status
        ");
        
        // Project priority distribution
        $projectPriorities = $this->db->fetchAll("
            SELECT priority, COUNT(*) as count 
            FROM projects 
            GROUP BY priority
        ");
        
        // Projects by month
        $projectsByMonth = $this->db->fetchAll("
            SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
            FROM projects
            GROUP BY month
            ORDER BY month DESC
            LIMIT 12
        ");
        
        // Budget analysis
        $budgetAnalysis = $this->db->fetchAll("
            SELECT 
                SUM(budget) as total_budget,
                AVG(budget) as avg_budget,
                MAX(budget) as max_budget,
                MIN(budget) as min_budget,
                COUNT(CASE WHEN budget > 0 THEN 1 END) as projects_with_budget
            FROM projects
        ");
        
        // Project completion timeline
        $completionTimeline = $this->db->fetchAll("
            SELECT 
                DATE_FORMAT(completed_at, '%Y-%m') as month,
                COUNT(*) as completed
            FROM projects
            WHERE status = 'completed' AND completed_at IS NOT NULL
            GROUP BY month
            ORDER BY month DESC
            LIMIT 12
        ");
        
        // Top projects by budget
        $topProjects = $this->db->fetchAll("
            SELECT p.*, 
                   (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as task_count,
                   (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'done') as completed_tasks
            FROM projects p
            WHERE p.budget > 0
            ORDER BY p.budget DESC
            LIMIT 10
        ");
        
        require __DIR__ . '/../Views/projects.php';
    }
    
    /**
     * Project overview report
     */
    public function overview() {
        $projects = $this->db->fetchAll("
            SELECT p.*,
                   u.name as creator_name,
                   (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as task_count,
                   (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'done') as completed_tasks,
                   (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'in_progress') as active_tasks,
                   (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND due_date < CURDATE() AND status != 'done') as overdue_tasks
            FROM projects p
            LEFT JOIN users u ON p.created_by = u.id
            ORDER BY p.created_at DESC
        ");
        
        require __DIR__ . '/../Views/project_overview.php';
    }
}
