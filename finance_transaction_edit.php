<?php
$pageTitle = 'Edit Transaction';
require_once __DIR__ . '/includes/header.php';
requirePermission('finance.edit');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: finance_transactions.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM financial_transactions WHERE id = ?");
$stmt->execute([$id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    setFlash('error', 'Transaction not found.');
    header('Location: finance_transactions.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $type = $_POST['type'] ?? '';
        $category = trim($_POST['category'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $referenceNumber = trim($_POST['reference_number'] ?? '');
        $projectId = intval($_POST['project_id'] ?? null) ?: null;
        $departmentId = intval($_POST['department_id'] ?? null) ?: null;
        $transactionDate = $_POST['transaction_date'] ?? date('Y-m-d');
        $paymentMethod = trim($_POST['payment_method'] ?? '');
        $status = $_POST['status'] ?? 'completed';
        
        if (empty($type) || empty($category) || $amount <= 0) {
            $error = 'Type, category, and valid amount are required.';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE financial_transactions SET type=?, category=?, amount=?, description=?, reference_number=?, project_id=?, department_id=?, transaction_date=?, payment_method=?, status=? WHERE id=?");
                $stmt->execute([$type, $category, $amount, $description, $referenceNumber, $projectId, $departmentId, $transactionDate, $paymentMethod, $status, $id]);
                
                logActivity('update', 'financial_transaction', $id, "Updated $type transaction: $$amount ($category)");
                setFlash('success', 'Transaction updated successfully!');
                header('Location: finance_transactions.php');
                exit;
            } catch (PDOException $e) {
                $error = 'Failed to update transaction: ' . $e->getMessage();
            }
        }
    }
}

// Get projects for dropdown
$projects = $pdo->query("SELECT id, name FROM projects WHERE status != 'completed' ORDER BY name")->fetchAll();

// Get departments for dropdown
$departments = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-edit"></i> Edit Transaction</h1>
        <p class="page-subtitle">Update transaction details</p>
    </div>
    <a href="finance_transactions.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Transactions</a>
</div>

<div class="card" style="max-width:700px;">
    <?php if ($error): ?>
    <div class="login-error" style="margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
    </div>
    <?php endif; ?>
    
    <form method="POST">
        <?= csrfField() ?>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
                <label class="form-label">Transaction Type *</label>
                <select name="type" class="form-control" required>
                    <option value="income" <?= $transaction['type'] === 'income' ? 'selected' : '' ?>>Income</option>
                    <option value="expense" <?= $transaction['type'] === 'expense' ? 'selected' : '' ?>>Expense</option>
                    <option value="transfer" <?= $transaction['type'] === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Amount ($) *</label>
                <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required value="<?= $transaction['amount'] ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Category *</label>
            <input type="text" name="category" class="form-control" required value="<?= sanitize($transaction['category']) ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="2"><?= sanitize($transaction['description']) ?></textarea>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
                <label class="form-label">Transaction Date *</label>
                <input type="date" name="transaction_date" class="form-control" required value="<?= $transaction['transaction_date'] ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label">Payment Method</label>
                <select name="payment_method" class="form-control">
                    <option value="">Select method...</option>
                    <option value="cash" <?= $transaction['payment_method'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="bank_transfer" <?= $transaction['payment_method'] === 'bank_transfer' ? 'selected' : '' ?>>Bank Transfer</option>
                    <option value="credit_card" <?= $transaction['payment_method'] === 'credit_card' ? 'selected' : '' ?>>Credit Card</option>
                    <option value="debit_card" <?= $transaction['payment_method'] === 'debit_card' ? 'selected' : '' ?>>Debit Card</option>
                    <option value="check" <?= $transaction['payment_method'] === 'check' ? 'selected' : '' ?>>Check</option>
                    <option value="online" <?= $transaction['payment_method'] === 'online' ? 'selected' : '' ?>>Online Payment</option>
                </select>
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
                <label class="form-label">Project</label>
                <select name="project_id" class="form-control">
                    <option value="">None</option>
                    <?php foreach ($projects as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $transaction['project_id'] == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Department</label>
                <select name="department_id" class="form-control">
                    <option value="">None</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $transaction['department_id'] == $d['id'] ? 'selected' : '' ?>><?= sanitize($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
                <label class="form-label">Reference Number</label>
                <input type="text" name="reference_number" class="form-control" value="<?= sanitize($transaction['reference_number']) ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="completed" <?= $transaction['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="pending" <?= $transaction['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="cancelled" <?= $transaction['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
        </div>
        
        <div class="form-actions">
            <a href="finance_transactions.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Transaction</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
