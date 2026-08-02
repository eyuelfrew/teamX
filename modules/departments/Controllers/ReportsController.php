<?php
namespace App\Modules\Departments\Controllers;

use App\Core\Database;

class ReportsController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Department reports page
     */
    public function index() {
        // Get all departments with stats
        $departments = $this->db->fetchAll("
            SELECT d.id, d.name, d.budget, d.status,
                   m.name as manager_name, m.avatar_color as manager_color,
                   (SELECT COUNT(*) FROM members WHERE department_id = d.id AND status = 'active') as member_count,
                   (SELECT COUNT(*) FROM projects p 
                    JOIN members mem ON p.created_by = mem.user_id 
                    WHERE mem.department_id = d.id) as project_count,
                   (SELECT COUNT(*) FROM tasks t 
                    JOIN members mem ON t.assigned_to = mem.id 
                    WHERE mem.department_id = d.id) as task_count,
                   (SELECT COUNT(*) FROM tasks t 
                    JOIN members mem ON t.assigned_to = mem.id 
                    WHERE mem.department_id = d.id AND t.status = 'done') as completed_tasks,
                   (SELECT COUNT(*) FROM tasks t 
                    JOIN members mem ON t.assigned_to = mem.id 
                    WHERE mem.department_id = d.id AND t.status = 'in_progress') as active_tasks,
                   (SELECT COUNT(*) FROM tasks t 
                    JOIN members mem ON t.assigned_to = mem.id 
                    WHERE mem.department_id = d.id AND t.due_date < CURDATE() AND t.status != 'done') as overdue_tasks,
                   (SELECT COALESCE(SUM(ft.amount), 0) FROM financial_transactions ft WHERE ft.department_id = d.id AND ft.type = 'income' AND ft.status = 'completed') as total_income,
                   (SELECT COALESCE(SUM(ft.amount), 0) FROM financial_transactions ft WHERE ft.department_id = d.id AND ft.type = 'expense' AND ft.status = 'completed') as total_expenses
            FROM departments d
            LEFT JOIN members m ON d.manager_id = m.id
            WHERE d.status = 'active'
            ORDER BY d.name
        ");
        
        // Calculate derived metrics
        foreach ($departments as &$dept) {
            $dept['completion_rate'] = $dept['task_count'] > 0 ? round(($dept['completed_tasks'] / $dept['task_count']) * 100) : 0;
            $dept['net_income'] = $dept['total_income'] - $dept['total_expenses'];
            $dept['budget_used'] = $dept['budget'] > 0 ? round(($dept['total_expenses'] / $dept['budget']) * 100) : 0;
        }
        
        // Get project status by department
        $projectsByDept = $this->db->fetchAll("
            SELECT d.name as dept_name, p.status, COUNT(*) as cnt
            FROM projects p
            JOIN members m ON p.created_by = m.user_id
            JOIN departments d ON m.department_id = d.id
            GROUP BY d.name, p.status
            ORDER BY d.name, p.status
        ");
        
        $projectStats = [];
        foreach ($projectsByDept as $row) {
            $projectStats[$row['dept_name']][$row['status']] = $row['cnt'];
        }
        
        // Get team performance by department
        $teamByDept = $this->db->fetchAll("
            SELECT d.name as dept_name, m.name as member_name, m.avatar_color,
                   COUNT(t.id) as total_tasks,
                   SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) as completed,
                   SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as active
            FROM members m
            JOIN departments d ON m.department_id = d.id
            LEFT JOIN tasks t ON t.assigned_to = m.id
            WHERE m.status = 'active'
            GROUP BY d.name, m.id, m.name, m.avatar_color
            ORDER BY d.name, total_tasks DESC
        ");
        
        $teamStats = [];
        foreach ($teamByDept as $row) {
            $teamStats[$row['dept_name']][] = $row;
        }
        
        // Summary stats
        $totalMembers = array_sum(array_column($departments, 'member_count'));
        $totalTasks = array_sum(array_column($departments, 'task_count'));
        $totalCompleted = array_sum(array_column($departments, 'completed_tasks'));
        $totalOverdue = array_sum(array_column($departments, 'overdue_tasks'));
        $avgCompletion = $totalTasks > 0 ? round(($totalCompleted / $totalTasks) * 100) : 0;
        
        require __DIR__ . '/../Views/reports.php';
    }
}
