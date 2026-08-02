<?php
namespace App\Modules\Reports\Controllers;

use App\Core\Database;

class TeamReportsController {
    
    public function index() {
        global $pdo;
        
        $period = $_GET['period'] ?? 'month';
        $departmentId = $_GET['department'] ?? '';
        
        // Get date range based on period
        $dateRange = $this->getDateRange($period);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];
        
        // Get all team members with their stats
        $members = $this->getTeamStats($startDate, $endDate, $departmentId);
        
        // Get department summary
        $departmentSummary = $this->getDepartmentSummary($startDate, $endDate);
        
        // Get performance trends
        $performanceTrends = $this->getPerformanceTrends($startDate, $endDate);
        
        // Get top performers
        $topPerformers = $this->getTopPerformers($startDate, $endDate);
        
        // Get departments for filter
        $departments = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();
        
        require __DIR__ . '/../Views/team_reports.php';
    }
    
    private function getTeamStats($startDate, $endDate, $departmentId = '') {
        global $pdo;
        
        $where = "WHERE m.status = 'active'";
        $params = [$startDate, $endDate];
        
        if ($departmentId) {
            $where .= " AND m.department_id = ?";
            $params[] = $departmentId;
        }
        
        $sql = "
            SELECT 
                m.id,
                m.name,
                m.email,
                m.role_title,
                m.avatar_color,
                d.name as department_name,
                (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = m.id 
                 AND t.created_at BETWEEN ? AND ?) as total_tasks,
                (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = m.id 
                 AND t.status = 'done' AND t.completed_at BETWEEN ? AND ?) as completed_tasks,
                (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = m.id 
                 AND t.status = 'done' 
                 AND t.completed_at <= t.due_date 
                 AND t.completed_at BETWEEN ? AND ?) as on_time_tasks,
                (SELECT COALESCE(SUM(t.story_points), 0) FROM tasks t 
                 WHERE t.assigned_to = m.id AND t.status = 'done'
                 AND t.completed_at BETWEEN ? AND ?) as total_points,
                (SELECT COUNT(DISTINCT tp.project_id) FROM team_members tp 
                 WHERE tp.member_id = m.id) as project_count,
                m.last_login,
                CASE 
                    WHEN m.last_login >= DATE_SUB(NOW(), INTERVAL 15 MINUTE) THEN 'online'
                    WHEN m.last_login >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 'recent'
                    ELSE 'offline'
                END as status
            FROM members m
            LEFT JOIN departments d ON m.department_id = d.id
            $where
            ORDER BY completed_tasks DESC
        ";
        
        $stmt = $pdo->prepare($sql);
        
        // Build params array with all the date ranges
        $allParams = array_merge([$startDate, $endDate], $params, $params, $params, $params);
        $stmt->execute($allParams);
        
        return $stmt->fetchAll();
    }
    
    private function getDepartmentSummary($startDate, $endDate) {
        global $pdo;
        
        $stmt = $pdo->prepare("
            SELECT 
                d.id,
                d.name,
                (SELECT COUNT(*) FROM members m WHERE m.department_id = d.id AND m.status = 'active') as member_count,
                (SELECT COUNT(*) FROM tasks t 
                 JOIN members m ON t.assigned_to = m.id 
                 WHERE m.department_id = d.id 
                 AND t.created_at BETWEEN ? AND ?) as total_tasks,
                (SELECT COUNT(*) FROM tasks t 
                 JOIN members m ON t.assigned_to = m.id 
                 WHERE m.department_id = d.id 
                 AND t.status = 'done'
                 AND t.completed_at BETWEEN ? AND ?) as completed_tasks,
                (SELECT COALESCE(SUM(t.story_points), 0) FROM tasks t 
                 JOIN members m ON t.assigned_to = m.id 
                 WHERE m.department_id = d.id 
                 AND t.status = 'done'
                 AND t.completed_at BETWEEN ? AND ?) as total_points
            FROM departments d
            WHERE d.status = 'active'
            ORDER BY completed_tasks DESC
        ");
        
        $stmt->execute([$startDate, $endDate, $startDate, $endDate, $startDate, $endDate]);
        return $stmt->fetchAll();
    }
    
    private function getPerformanceTrends($startDate, $endDate) {
        global $pdo;
        
        $stmt = $pdo->prepare("
            SELECT 
                DATE(t.completed_at) as date,
                COUNT(*) as tasks_completed,
                COALESCE(SUM(t.story_points), 0) as points_completed
            FROM tasks t
            WHERE t.status = 'done'
            AND t.completed_at BETWEEN ? AND ?
            GROUP BY DATE(t.completed_at)
            ORDER BY date
        ");
        
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll();
    }
    
    private function getTopPerformers($startDate, $endDate) {
        global $pdo;
        
        $stmt = $pdo->prepare("
            SELECT 
                m.id,
                m.name,
                m.avatar_color,
                d.name as department_name,
                COUNT(t.id) as tasks_completed,
                COALESCE(SUM(t.story_points), 0) as points_completed,
                COUNT(CASE WHEN t.completed_at <= t.due_date THEN 1 END) as on_time_count
            FROM members m
            LEFT JOIN tasks t ON t.assigned_to = m.id AND t.status = 'done'
                AND t.completed_at BETWEEN ? AND ?
            LEFT JOIN departments d ON m.department_id = d.id
            WHERE m.status = 'active'
            GROUP BY m.id
            HAVING tasks_completed > 0
            ORDER BY points_completed DESC, tasks_completed DESC
            LIMIT 10
        ");
        
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll();
    }
    
    private function getDateRange($period) {
        $now = new \DateTime();
        
        switch ($period) {
            case 'week':
                $start = $now->modify('monday this week')->startOfDay();
                $end = $now->modify('sunday this week')->endOfDay();
                break;
            case 'quarter':
                $start = $now->modify('first day of this quarter')->startOfDay();
                $end = $now->modify('last day of this quarter')->endOfDay();
                break;
            case 'year':
                $start = $now->modify('first day of january this year')->startOfDay();
                $end = $now->modify('last day of december this year')->endOfDay();
                break;
            case 'month':
            default:
                $start = $now->modify('first day of this month')->startOfDay();
                $end = $now->modify('last day of this month')->endOfDay();
                break;
        }
        
        return [
            'start' => $start->format('Y-m-d H:i:s'),
            'end' => $end->format('Y-m-d H:i:s')
        ];
    }
}
