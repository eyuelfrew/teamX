<?php
$pageTitle = 'Transactions';
require_once __DIR__ . '/includes/header.php';
requirePermission('finance.view');

// Filters
$typeFilter = $_GET['type'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

// Build query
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
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM financial_transactions ft $where");
$countStmt->execute($params);
$totalCount = $countStmt->fetchColumn();
$totalPages = ceil($totalCount / $perPage);
$offset = ($page - 1) * $perPage;

// Get transactions
$query = "SELECT ft.*, d.name as department_name, p.name as project_name, u.name as created_by_name
          FROM financial_transactions ft
          LEFT JOIN departments d ON ft.department_id = d.id
          LEFT JOIN projects p ON ft.project_id = p.id
          LEFT JOIN users u ON ft.created_by = u.id
          $where
          ORDER BY ft.transaction_date DESC, ft.created_at DESC
          LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Get categories for filter
$categories = $pdo->query("SELECT DISTINCT category FROM financial_transactions ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Get summary for current filter
$summaryStmt = $pdo->prepare("
    SELECT 
        type,
        COUNT(*) as count,
        SUM(amount) as total
    FROM financial_transactions ft
    $where
    GROUP BY type
");
$summaryStmt->execute($params);
$summary = array_column($summaryStmt->fetchAll(), null, 'type');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-exchange-alt"></i> Transactions</h1>
        <p class="page-subtitle">Manage financial transactions</p>
    </div>
    <a href="finance_transaction_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Transaction</a>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= sanitize($search) ?>" style="width:200px;">
        
        <select name="type" class="form-control" style="width:130px;">
            <option value="">All Types</option>
            <option value="income" <?= $typeFilter === 'income' ? 'selected' : '' ?>>Income</option>
            <option value="expense" <?= $typeFilter === 'expense' ? 'selected' : '' ?>>Expense</option>
            <option value="transfer" <?= $typeFilter === 'transfer' ? 'selected' : '' ?>>Transfer</option>
        </select>
        
        <select name="category" class="form-control" style="width:150px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= sanitize($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= sanitize($cat) ?></option>
            <?php endforeach; ?>
        </select>
        
        <input type="date" name="start_date" class="form-control" value="<?= sanitize($startDate) ?>" style="width:auto;">
        <span style="color:var(--text-muted);">to</span>
        <input type="date" name="end_date" class="form-control" value="<?= sanitize($endDate) ?>" style="width:auto;">
        
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($search || $typeFilter || $categoryFilter || $startDate || $endDate): ?>
        <a href="finance_transactions.php" class="btn btn-outline"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Summary -->
<div style="display:flex; gap:20px; margin-bottom:20px;">
    <?php
    $totalIncome = $summary['income']['total'] ?? 0;
    $totalExpense = $summary['expense']['total'] ?? 0;
    ?>
    <div style="font-size:13px; color:var(--text-muted);">
        <strong style="color:#00b894;">Income:</strong> $<?= number_format($totalIncome, 2) ?>
        (<?= $summary['income']['count'] ?? 0 ?> transactions)
    </div>
    <div style="font-size:13px; color:var(--text-muted);">
        <strong style="color:#e17055;">Expenses:</strong> $<?= number_format($totalExpense, 2) ?>
        (<?= $summary['expense']['count'] ?? 0 ?> transactions)
    </div>
    <div style="font-size:13px; color:var(--text-muted);">
        <strong>Net:</strong> 
        <span style="color:<?= ($totalIncome - $totalExpense) >= 0 ? '#00b894' : '#e17055' ?>;">
            <?= ($totalIncome - $totalExpense) >= 0 ? '+' : '-' ?>$<?= number_format(abs($totalIncome - $totalExpense), 2) ?>
        </span>
    </div>
</div>

<!-- Transactions Table -->
<div class="card">
    <?php if (!empty($transactions)): ?>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid var(--border);">
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Date</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Description</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Category</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Type</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Project</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Department</th>
                    <th style="text-align:right; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Amount</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:12px; font-size:13px; color:var(--text-primary);"><?= date('M j, Y', strtotime($t['transaction_date'])) ?></td>
                    <td style="padding:12px; font-size:13px; color:var(--text-primary);"><?= sanitize($t['description'] ?? '-') ?></td>
                    <td style="padding:12px;">
                        <span style="display:inline-block; padding:2px 8px; border-radius:12px; font-size:11px; background:var(--bg-input); color:var(--text-secondary);">
                            <?= sanitize($t['category']) ?>
                        </span>
                    </td>
                    <td style="padding:12px;">
                        <span style="display:inline-block; padding:2px 8px; border-radius:12px; font-size:11px; font-weight:500; 
                              background:<?= $t['type'] === 'income' ? 'rgba(0,184,148,0.1)' : ($t['type'] === 'expense' ? 'rgba(225,112,85,0.1)' : 'rgba(9,132,227,0.1)') ?>; 
                              color:<?= $t['type'] === 'income' ? '#00b894' : ($t['type'] === 'expense' ? '#e17055' : '#0984e3') ?>;">
                            <?= ucfirst($t['type']) ?>
                        </span>
                    </td>
                    <td style="padding:12px; font-size:13px; color:var(--text-muted);"><?= $t['project_name'] ? sanitize($t['project_name']) : '-' ?></td>
                    <td style="padding:12px; font-size:13px; color:var(--text-muted);"><?= $t['department_name'] ? sanitize($t['department_name']) : '-' ?></td>
                    <td style="padding:12px; font-size:13px; font-weight:600; text-align:right; color:<?= $t['type'] === 'income' ? '#00b894' : '#e17055' ?>;">
                        <?= $t['type'] === 'income' ? '+' : '-' ?>$<?= number_format($t['amount'], 2) ?>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <a href="finance_transaction_edit.php?id=<?= $t['id'] ?>" style="color:var(--primary); margin:0 4px;"><i class="fas fa-edit"></i></a>
                        <a href="finance_transaction_delete.php?id=<?= $t['id'] ?>" style="color:#e17055; margin:0 4px;" onclick="return confirm('Delete this transaction?')"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div style="display:flex; justify-content:center; gap:8px; padding:20px; border-top:1px solid var(--border);">
        <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?>&<?= http_build_query(array_filter(['type' => $typeFilter, 'category' => $categoryFilter, 'start_date' => $startDate, 'end_date' => $endDate, 'search' => $search])) ?>" class="btn btn-outline" style="padding:6px 12px;">← Previous</a>
        <?php endif; ?>
        
        <span style="padding:6px 12px; font-size:13px; color:var(--text-muted);">
            Page <?= $page ?> of <?= $totalPages ?>
        </span>
        
        <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page + 1 ?>&<?= http_build_query(array_filter(['type' => $typeFilter, 'category' => $categoryFilter, 'start_date' => $startDate, 'end_date' => $endDate, 'search' => $search])) ?>" class="btn btn-outline" style="padding:6px 12px;">Next →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <div style="text-align:center; padding:48px;">
        <i class="fas fa-exchange-alt" style="font-size:48px; color:var(--text-muted); margin-bottom:16px;"></i>
        <h3 style="color:var(--text-secondary); margin-bottom:8px;">No Transactions Found</h3>
        <p style="color:var(--text-muted); margin-bottom:20px;">Start tracking your finances by adding a transaction.</p>
        <a href="finance_transaction_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create Transaction</a>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
