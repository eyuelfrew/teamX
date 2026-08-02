<?php
namespace App\Modules\Finance\Controllers;

use App\Core\Database;

class BudgetController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Budget tracking page
     */
    public function index() {
        $period = $_GET['period'] ?? 'year';
        $startDate = $_GET['start_date'] ?? '';
        $endDate = $_GET['end_date'] ?? '';
        
        // Validate period
        if (!in_array($period, ['month', 'quarter', 'year'])) {
            $period = 'year';
        }
        
        // Validate date format
        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = '';
        }
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = '';
        }
        
        // Set default date range based on period
        if (empty($startDate) || empty($endDate)) {
            switch ($period) {
                case 'month':
                    $startDate = date('Y-m-01');
                    $endDate = date('Y-m-t');
                    break;
                case 'quarter':
                    $quarter = ceil(date('n') / 3);
                    $startDate = date('Y-01-01', strtotime("now -" . (($quarter - 1) * 3) . " months"));
                    $endDate = date('Y-m-t', strtotime($startDate . ' +2 months'));
                    break;
                case 'year':
                default:
                    $startDate = date('Y-01-01');
                    $endDate = date('Y-m-d');
                    break;
            }
        }
        
        // Get departments with budget and actual spending
        $departments = $this->db->fetchAll("
            SELECT d.id, d.name, d.budget, d.status,
                   m.name as manager_name, m.avatar_color as manager_color,
                   (SELECT COUNT(*) FROM members WHERE department_id = d.id AND status = 'active') as member_count,
                   (SELECT COALESCE(SUM(ft.amount), 0) FROM financial_transactions ft 
                    WHERE ft.department_id = d.id AND ft.type = 'income' 
                    AND ft.status = 'completed' 
                    AND ft.transaction_date BETWEEN ? AND ?) as actual_income,
                   (SELECT COALESCE(SUM(ft.amount), 0) FROM financial_transactions ft 
                    WHERE ft.department_id = d.id AND ft.type = 'expense' 
                    AND ft.status = 'completed' 
                    AND ft.transaction_date BETWEEN ? AND ?) as actual_expenses
            FROM departments d
            LEFT JOIN members m ON d.manager_id = m.id
            WHERE d.status = 'active'
            ORDER BY d.name
        ", [$startDate, $endDate, $startDate, $endDate]);
        
        // Calculate budget metrics
        foreach ($departments as &$dept) {
            $dept['net_actual'] = $dept['actual_income'] - $dept['actual_expenses'];
            $dept['budget_remaining'] = $dept['budget'] - $dept['actual_expenses'];
            $dept['budget_utilization'] = $dept['budget'] > 0 ? round(($dept['actual_expenses'] / $dept['budget']) * 100) : 0;
            $dept['budget_status'] = 'on_track';
            if ($dept['budget'] > 0) {
                if ($dept['budget_utilization'] > 100) {
                    $dept['budget_status'] = 'over_budget';
                } elseif ($dept['budget_utilization'] > 80) {
                    $dept['budget_status'] = 'warning';
                }
            }
        }
        
        // Get expense categories by department
        $expenseCategories = $this->db->fetchAll("
            SELECT d.name as dept_name, ft.category, SUM(ft.amount) as total
            FROM financial_transactions ft
            JOIN departments d ON ft.department_id = d.id
            WHERE ft.type = 'expense' AND ft.status = 'completed'
            AND ft.transaction_date BETWEEN ? AND ?
            GROUP BY d.name, ft.category
            ORDER BY d.name, total DESC
        ", [$startDate, $endDate]);
        
        $categoriesByDept = [];
        foreach ($expenseCategories as $row) {
            $categoriesByDept[$row['dept_name']][] = [
                'category' => $row['category'],
                'total' => $row['total']
            ];
        }
        
        // Summary stats
        $totalBudget = array_sum(array_column($departments, 'budget'));
        $totalExpenses = array_sum(array_column($departments, 'actual_expenses'));
        $totalIncome = array_sum(array_column($departments, 'actual_income'));
        $overBudgetDepts = count(array_filter($departments, function($d) { return $d['budget_status'] === 'over_budget'; }));
        $warningDepts = count(array_filter($departments, function($d) { return $d['budget_status'] === 'warning'; }));
        
        require __DIR__ . '/../Views/budget.php';
    }
}
