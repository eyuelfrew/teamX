<?php
namespace App\Modules\Finance\Controllers;

use App\Core\Database;

class FinanceController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Finance dashboard
     */
    public function dashboard() {
        $startDate = $_GET['start_date'] ?? date('Y-01-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-d');
        
        // Total income
        $totalIncome = $this->db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_transactions 
             WHERE type = 'income' AND status = 'completed' 
             AND transaction_date BETWEEN ? AND ?",
            [$startDate, $endDate]
        );
        
        // Total expenses
        $totalExpenses = $this->db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_transactions 
             WHERE type = 'expense' AND status = 'completed' 
             AND transaction_date BETWEEN ? AND ?",
            [$startDate, $endDate]
        );
        
        // Net profit
        $netProfit = $totalIncome - $totalExpenses;
        
        // Pending invoices
        $pendingInvoices = $this->db->fetchColumn(
            "SELECT COALESCE(SUM(total), 0) FROM invoices WHERE status IN ('sent', 'overdue')"
        );
        
        // Overdue invoices
        $overdueCount = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM invoices WHERE status = 'overdue'"
        );
        
        // Monthly data for chart
        $monthlyData = $this->db->fetchAll("
            SELECT 
                DATE_FORMAT(transaction_date, '%Y-%m') as month,
                SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
                SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expenses
            FROM financial_transactions 
            WHERE status = 'completed' 
            AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
            ORDER BY month ASC
        ");
        
        // Recent transactions
        $recentTransactions = $this->db->fetchAll("
            SELECT ft.*, d.name as department_name, p.name as project_name
            FROM financial_transactions ft
            LEFT JOIN departments d ON ft.department_id = d.id
            LEFT JOIN projects p ON ft.project_id = p.id
            ORDER BY ft.transaction_date DESC, ft.created_at DESC
            LIMIT 10
        ");
        
        // Expense by category
        $expenseByCategory = $this->db->fetchAll("
            SELECT category, SUM(amount) as total
            FROM financial_transactions
            WHERE type = 'expense' AND status = 'completed'
            AND transaction_date BETWEEN ? AND ?
            GROUP BY category
            ORDER BY total DESC
            LIMIT 5
        ", [$startDate, $endDate]);
        
        require __DIR__ . '/../Views/dashboard.php';
    }
}
