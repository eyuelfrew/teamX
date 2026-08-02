<?php
namespace App\Modules\Reports\Controllers;

use App\Core\Database;

class ReportsController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Reports dashboard with overview stats
     */
    public function index() {
        // Project stats
        $projectStatuses = $this->db->fetchAll("SELECT status, COUNT(*) as cnt FROM projects GROUP BY status");
        $projectStats = array_column($projectStatuses, 'cnt', 'status');
        
        // Task stats
        $taskStatuses = $this->db->fetchAll("SELECT status, COUNT(*) as cnt FROM tasks GROUP BY status");
        $taskStats = array_column($taskStatuses, 'cnt', 'status');
        
        $taskPriorities = $this->db->fetchAll("SELECT priority, COUNT(*) as cnt FROM tasks GROUP BY priority");
        $priorityStats = array_column($taskPriorities, 'cnt', 'priority');
        
        // Team workload
        $teamWorkload = $this->db->fetchAll("
            SELECT m.name, m.avatar_color,
                (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id) as total,
                (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id AND status = 'done') as done,
                (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id AND status = 'in_progress') as active
            FROM members m 
            WHERE m.status = 'active' 
            ORDER BY total DESC
        ");
        
        // Monthly projects
        $monthlyProjects = $this->db->fetchAll("
            SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as cnt 
            FROM projects 
            GROUP BY month 
            ORDER BY month
        ");
        
        // Overdue tasks
        $overdueTasks = $this->db->fetchAll("
            SELECT t.title, p.name as project_name, m.name as assignee_name, t.due_date, t.priority
            FROM tasks t 
            JOIN projects p ON t.project_id = p.id 
            LEFT JOIN members m ON t.assigned_to = m.id
            WHERE t.due_date < CURDATE() AND t.status != 'done' 
            ORDER BY t.due_date ASC
        ");
        
        // Summary stats
        $totalProjects = $this->db->fetchColumn("SELECT COUNT(*) FROM projects");
        $totalTasks = $this->db->fetchColumn("SELECT COUNT(*) FROM tasks");
        $completedTasks = $this->db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE status = 'done'");
        $totalBudget = $this->db->fetchColumn("SELECT SUM(budget) FROM projects");
        $avgCompletion = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;
        
        // Project budgets
        $projectBudgets = $this->db->fetchAll("SELECT name, budget, status FROM projects ORDER BY budget DESC");
        
        require __DIR__ . '/../Views/index.php';
    }
}
