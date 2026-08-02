<?php
namespace App\Modules\Reports\Controllers;

use App\Core\Database;

class TaskReportsController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Task reports page
     */
    public function index() {
        // Task status distribution
        $taskStatuses = $this->db->fetchAll("
            SELECT status, COUNT(*) as count 
            FROM tasks 
            GROUP BY status
        ");
        
        // Task priority distribution
        $taskPriorities = $this->db->fetchAll("
            SELECT priority, COUNT(*) as count 
            FROM tasks 
            GROUP BY priority
        ");
        
        // Tasks by project
        $tasksByProject = $this->db->fetchAll("
            SELECT p.name as project_name,
                   COUNT(t.id) as total,
                   SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) as completed,
                   SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                   SUM(CASE WHEN t.due_date < CURDATE() AND t.status != 'done' THEN 1 ELSE 0 END) as overdue
            FROM projects p
            LEFT JOIN tasks t ON t.project_id = p.id
            GROUP BY p.id, p.name
            ORDER BY total DESC
        ");
        
        // Overdue tasks
        $overdueTasks = $this->db->fetchAll("
            SELECT t.*, p.name as project_name, m.name as assignee_name
            FROM tasks t
            JOIN projects p ON t.project_id = p.id
            LEFT JOIN members m ON t.assigned_to = m.id
            WHERE t.due_date < CURDATE() AND t.status != 'done'
            ORDER BY t.due_date ASC
        ");
        
        // Task completion rate by priority
        $completionByPriority = $this->db->fetchAll("
            SELECT 
                priority,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as completed,
                ROUND(SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) as completion_rate
            FROM tasks
            GROUP BY priority
        ");
        
        // Story points summary
        $storyPoints = $this->db->fetchAll("
            SELECT 
                priority,
                SUM(story_points) as total_points,
                SUM(CASE WHEN status = 'done' THEN story_points ELSE 0 END) as completed_points
            FROM tasks
            GROUP BY priority
        ");
        
        // Tasks created vs completed over time
        $taskTimeline = $this->db->fetchAll("
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as created,
                (SELECT COUNT(*) FROM tasks WHERE status = 'done' AND DATE_FORMAT(completed_at, '%Y-%m') = month) as completed
            FROM tasks
            GROUP BY month
            ORDER BY month DESC
            LIMIT 12
        ");
        
        require __DIR__ . '/../Views/tasks.php';
    }
    
    /**
     * Task performance report
     */
    public function performance() {
        // Team performance
        $teamPerformance = $this->db->fetchAll("
            SELECT m.id, m.name, m.avatar_color,
                   COUNT(t.id) as total_tasks,
                   SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) as completed,
                   SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as active,
                   SUM(CASE WHEN t.due_date < CURDATE() AND t.status != 'done' THEN 1 ELSE 0 END) as overdue,
                   ROUND(SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) / COUNT(t.id) * 100, 1) as completion_rate
            FROM members m
            LEFT JOIN tasks t ON t.assigned_to = m.id
            WHERE m.status = 'active'
            GROUP BY m.id, m.name, m.avatar_color
            HAVING total_tasks > 0
            ORDER BY completion_rate DESC
        ");
        
        // Average completion time
        $avgCompletionTime = $this->db->fetch("
            SELECT 
                AVG(DATEDIFF(completed_at, created_at)) as avg_days
            FROM tasks
            WHERE status = 'done' AND completed_at IS NOT NULL
        ");
        
        require __DIR__ . '/../Views/task_performance.php';
    }
}
