<?php
namespace App\Modules\Finance;

use App\Core\Module as BaseModule;
use App\Core\App;

class FinanceModule extends BaseModule {
    protected $name = 'finance';
    protected $version = '1.0.0';
    protected $description = 'Financial management module with transactions, invoices, and budget tracking';
    protected $author = 'ProjectTracker';
    protected $dependencies = ['projects', 'departments'];
    protected $permissions = [
        ['name' => 'finance.view', 'description' => 'View finance data', 'category' => 'finance'],
        ['name' => 'finance.create', 'description' => 'Create transactions', 'category' => 'finance'],
        ['name' => 'finance.edit', 'description' => 'Edit transactions', 'category' => 'finance'],
        ['name' => 'finance.delete', 'description' => 'Delete transactions', 'category' => 'finance'],
        ['name' => 'finance.invoices', 'description' => 'Manage invoices', 'category' => 'finance'],
        ['name' => 'finance.budget', 'description' => 'View budget tracking', 'category' => 'finance'],
        ['name' => 'finance.reports', 'description' => 'View financial reports', 'category' => 'finance'],
    ];
    
    public function register(App $app) {
        // Register routes
        $app->bind('module.finance.routes', function() {
            return [
                // Dashboard
                'GET /finance' => [FinanceController::class, 'dashboard'],
                
                // Transactions
                'GET /finance/transactions' => [TransactionController::class, 'index'],
                'GET /finance/transactions/create' => [TransactionController::class, 'create'],
                'POST /finance/transactions/store' => [TransactionController::class, 'store'],
                'GET /finance/transactions/{id}/edit' => [TransactionController::class, 'edit'],
                'POST /finance/transactions/{id}/update' => [TransactionController::class, 'update'],
                'POST /finance/transactions/{id}/delete' => [TransactionController::class, 'destroy'],
                
                // Invoices
                'GET /finance/invoices' => [InvoiceController::class, 'index'],
                'GET /finance/invoices/create' => [InvoiceController::class, 'create'],
                'POST /finance/invoices/store' => [InvoiceController::class, 'store'],
                'GET /finance/invoices/{id}' => [InvoiceController::class, 'show'],
                'GET /finance/invoices/{id}/edit' => [InvoiceController::class, 'edit'],
                'POST /finance/invoices/{id}/update' => [InvoiceController::class, 'update'],
                'POST /finance/invoices/{id}/delete' => [InvoiceController::class, 'destroy'],
                'POST /finance/invoices/{id}/status' => [InvoiceController::class, 'updateStatus'],
                
                // Budget
                'GET /finance/budget' => [BudgetController::class, 'index'],
            ];
        });
    }
    
    public function install($pdo) {
        // Financial transactions table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS financial_transactions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                type ENUM('income','expense','transfer') NOT NULL,
                category VARCHAR(100) NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                description TEXT,
                reference_number VARCHAR(100),
                project_id INT DEFAULT NULL,
                department_id INT DEFAULT NULL,
                transaction_date DATE NOT NULL,
                payment_method VARCHAR(50),
                status ENUM('pending','completed','cancelled') DEFAULT 'completed',
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
                FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            )
        ");
        
        // Invoices table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS invoices (
                id INT AUTO_INCREMENT PRIMARY KEY,
                invoice_number VARCHAR(50) NOT NULL UNIQUE,
                client_name VARCHAR(200) NOT NULL,
                client_email VARCHAR(255),
                project_id INT DEFAULT NULL,
                subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
                tax_rate DECIMAL(5,2) DEFAULT 0,
                tax_amount DECIMAL(12,2) DEFAULT 0,
                total DECIMAL(12,2) NOT NULL DEFAULT 0,
                status ENUM('draft','sent','paid','overdue','cancelled') DEFAULT 'draft',
                due_date DATE,
                paid_date DATE,
                notes TEXT,
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            )
        ");
        
        // Invoice items table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS invoice_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                invoice_id INT NOT NULL,
                description VARCHAR(255) NOT NULL,
                quantity DECIMAL(10,2) DEFAULT 1,
                unit_price DECIMAL(12,2) NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
            )
        ");
        
        // Add indexes
        try {
            $pdo->exec("CREATE INDEX idx_transactions_date ON financial_transactions (transaction_date, type)");
            $pdo->exec("CREATE INDEX idx_transactions_dept ON financial_transactions (department_id)");
            $pdo->exec("CREATE INDEX idx_invoices_status ON invoices (status)");
        } catch (\PDOException $e) {
            // Index already exists
        }
    }
    
    public function uninstall($pdo) {
        // Optional: drop tables
        // $pdo->exec("DROP TABLE IF EXISTS invoice_items");
        // $pdo->exec("DROP TABLE IF EXISTS invoices");
        // $pdo->exec("DROP TABLE IF EXISTS financial_transactions");
    }
}
