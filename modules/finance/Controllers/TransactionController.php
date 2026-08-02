<?php
namespace App\Modules\Finance\Controllers;

use App\Core\Database;

class TransactionController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * List all transactions
     */
    public function index() {
        $typeFilter = $_GET['type'] ?? '';
        $categoryFilter = $_GET['category'] ?? '';
        $startDate = $_GET['start_date'] ?? '';
        $endDate = $_GET['end_date'] ?? '';
        $search = $_GET['search'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $perPage = 20;
        
        $where = "WHERE 1=1";
        $params = [];
        
        if ($typeFilter) {
            $where .= " AND ft.type = ?";
            $params[] = $typeFilter;
        }
        
        if ($categoryFilter) {
            $where .= " AND ft.category = ?";
            $params[] = $categoryFilter;
        }
        
        if ($startDate) {
            $where .= " AND ft.transaction_date >= ?";
            $params[] = $startDate;
        }
        
        if ($endDate) {
            $where .= " AND ft.transaction_date <= ?";
            $params[] = $endDate;
        }
        
        if ($search) {
            $where .= " AND (ft.description LIKE ? OR ft.reference_number LIKE ? OR ft.category LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        // Get total count
        $totalCount = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM financial_transactions ft {$where}",
            $params
        );
        $totalPages = ceil($totalCount / $perPage);
        $offset = ($page - 1) * $perPage;
        
        // Get transactions
        $transactions = $this->db->fetchAll("
            SELECT ft.*, d.name as department_name, p.name as project_name, u.name as created_by_name
            FROM financial_transactions ft
            LEFT JOIN departments d ON ft.department_id = d.id
            LEFT JOIN projects p ON ft.project_id = p.id
            LEFT JOIN users u ON ft.created_by = u.id
            {$where}
            ORDER BY ft.transaction_date DESC, ft.created_at DESC
            LIMIT {$perPage} OFFSET {$offset}
        ", $params);
        
        // Get categories for filter
        $categories = $this->db->fetchAll("SELECT DISTINCT category FROM financial_transactions ORDER BY category");
        
        // Get summary for current filter
        $summary = $this->db->fetch("
            SELECT 
                SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
                SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense,
                COUNT(*) as total_count
            FROM financial_transactions ft
            {$where}
        ", $params);
        
        require __DIR__ . '/../Views/transactions.php';
    }
    
    /**
     * Show create form
     */
    public function create() {
        $projects = $this->db->fetchAll("SELECT id, name FROM projects WHERE status != 'completed' ORDER BY name");
        $departments = $this->db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
        
        require __DIR__ . '/../Views/transaction_create.php';
    }
    
    /**
     * Store a new transaction
     */
    public function store() {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /finance/transactions');
            exit;
        }
        
        $type = $_POST['type'] ?? '';
        $category = trim($_POST['category'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $referenceNumber = trim($_POST['reference_number'] ?? '');
        $projectId = intval($_POST['project_id'] ?? 0) ?: null;
        $departmentId = intval($_POST['department_id'] ?? 0) ?: null;
        $transactionDate = $_POST['transaction_date'] ?? date('Y-m-d');
        $paymentMethod = trim($_POST['payment_method'] ?? '');
        $status = $_POST['status'] ?? 'completed';
        
        if (empty($type) || empty($category) || $amount <= 0) {
            setFlash('error', 'Type, category, and valid amount are required.');
            header('Location: /finance/transactions/create');
            exit;
        }
        
        $transactionId = $this->db->insert('financial_transactions', [
            'type' => $type,
            'category' => $category,
            'amount' => $amount,
            'description' => $description,
            'reference_number' => $referenceNumber,
            'project_id' => $projectId,
            'department_id' => $departmentId,
            'transaction_date' => $transactionDate,
            'payment_method' => $paymentMethod,
            'status' => $status,
            'created_by' => $_SESSION['user_id'],
        ]);
        
        logActivity('created', 'financial_transaction', $transactionId, "Created {$type} transaction: \${$amount} ({$category})");
        setFlash('success', 'Transaction created successfully!');
        header('Location: /finance/transactions');
        exit;
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $transaction = $this->db->fetch("SELECT * FROM financial_transactions WHERE id = ?", [$id]);
        
        if (!$transaction) {
            setFlash('error', 'Transaction not found.');
            header('Location: /finance/transactions');
            exit;
        }
        
        $projects = $this->db->fetchAll("SELECT id, name FROM projects WHERE status != 'completed' ORDER BY name");
        $departments = $this->db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
        
        require __DIR__ . '/../Views/transaction_edit.php';
    }
    
    /**
     * Update a transaction
     */
    public function update($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /finance/transactions');
            exit;
        }
        
        $type = $_POST['type'] ?? '';
        $category = trim($_POST['category'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $referenceNumber = trim($_POST['reference_number'] ?? '');
        $projectId = intval($_POST['project_id'] ?? 0) ?: null;
        $departmentId = intval($_POST['department_id'] ?? 0) ?: null;
        $transactionDate = $_POST['transaction_date'] ?? date('Y-m-d');
        $paymentMethod = trim($_POST['payment_method'] ?? '');
        $status = $_POST['status'] ?? 'completed';
        
        if (empty($type) || empty($category) || $amount <= 0) {
            setFlash('error', 'Type, category, and valid amount are required.');
            header("Location: /finance/transactions/{$id}/edit");
            exit;
        }
        
        $this->db->update('financial_transactions', [
            'type' => $type,
            'category' => $category,
            'amount' => $amount,
            'description' => $description,
            'reference_number' => $referenceNumber,
            'project_id' => $projectId,
            'department_id' => $departmentId,
            'transaction_date' => $transactionDate,
            'payment_method' => $paymentMethod,
            'status' => $status,
        ], 'id = ?', [$id]);
        
        logActivity('updated', 'financial_transaction', $id, "Updated {$type} transaction: \${$amount}");
        setFlash('success', 'Transaction updated successfully!');
        header('Location: /finance/transactions');
        exit;
    }
    
    /**
     * Delete a transaction
     */
    public function destroy($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /finance/transactions');
            exit;
        }
        
        $transaction = $this->db->fetch("SELECT type, amount, category FROM financial_transactions WHERE id = ?", [$id]);
        
        if ($transaction) {
            $this->db->delete('financial_transactions', 'id = ?', [$id]);
            logActivity('deleted', 'financial_transaction', $id, "Deleted {$transaction['type']}: \${$transaction['amount']} ({$transaction['category']})");
            setFlash('success', 'Transaction deleted successfully!');
        }
        
        header('Location: /finance/transactions');
        exit;
    }
}
