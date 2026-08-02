<?php
$pageTitle = 'Finance';
require_once __DIR__ . '/includes/header.php';
requireAdmin();

// Get financial summary
$startDate = $_GET['start_date'] ?? date('Y-01-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Total income
$incomeStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM financial_transactions WHERE type = 'income' AND status = 'completed' AND transaction_date BETWEEN ? AND ?");
$incomeStmt->execute([$startDate, $endDate]);
$totalIncome = $incomeStmt->fetchColumn();

// Total expenses
$expenseStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM financial_transactions WHERE type = 'expense' AND status = 'completed' AND transaction_date BETWEEN ? AND ?");
$expenseStmt->execute([$startDate, $endDate]);
$totalExpenses = $expenseStmt->fetchColumn();

// Net profit
$netProfit = $totalIncome - $totalExpenses;

// Pending invoices
$pendingStmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM invoices WHERE status IN ('sent', 'overdue')");
$pendingStmt->execute();
$pendingInvoices = $pendingStmt->fetchColumn();

// Overdue invoices
$overdueStmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE status = 'overdue'");
$overdueStmt->execute();
$overdueCount = $overdueStmt->fetchColumn();

// Monthly data for chart
$monthlyData = $pdo->query("
    SELECT 
        DATE_FORMAT(transaction_date, '%Y-%m') as month,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expenses
    FROM financial_transactions 
    WHERE status = 'completed' 
    AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
    ORDER BY month ASC
")->fetchAll();

// Recent transactions
$recentTransactions = $pdo->query("
    SELECT ft.*, d.name as department_name, p.name as project_name
    FROM financial_transactions ft
    LEFT JOIN departments d ON ft.department_id = d.id
    LEFT JOIN projects p ON ft.project_id = p.id
    ORDER BY ft.transaction_date DESC, ft.created_at DESC
    LIMIT 10
")->fetchAll();

// Expense by category
$expenseByCategory = $pdo->prepare("
    SELECT category, SUM(amount) as total
    FROM financial_transactions
    WHERE type = 'expense' AND status = 'completed'
    AND transaction_date BETWEEN ? AND ?
    GROUP BY category
    ORDER BY total DESC
    LIMIT 5
");
$expenseByCategory->execute([$startDate, $endDate]);
$expenseByCategory = $expenseByCategory->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-chart-line"></i> Finance</h1>
        <p class="page-subtitle">Financial overview and management</p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="budget_tracking.php" class="btn btn-outline"><i class="fas fa-chart-pie"></i> Budget Tracking</a>
        <a href="finance_transactions.php" class="btn btn-outline"><i class="fas fa-list"></i> All Transactions</a>
        <a href="finance_invoices.php" class="btn btn-outline"><i class="fas fa-file-invoice"></i> Invoices</a>
        <a href="finance_transaction_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Transaction</a>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card" style="margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <label style="font-size:13px; color:var(--text-secondary);">Date Range:</label>
        <input type="date" name="start_date" class="form-control" value="<?= sanitize($startDate) ?>" style="width:auto;">
        <span style="color:var(--text-muted);">to</span>
        <input type="date" name="end_date" class="form-control" value="<?= sanitize($endDate) ?>" style="width:auto;">
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
    </form>
</div>

<!-- KPI Cards -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="card" style="border-left:4px solid #00b894;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(0,184,148,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-arrow-down" style="color:#00b894; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Total Income</div>
                <div style="font-size:24px; font-weight:700; color:#00b894;">$<?= number_format($totalIncome, 2) ?></div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #e17055;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(225,112,85,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-arrow-up" style="color:#e17055; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Total Expenses</div>
                <div style="font-size:24px; font-weight:700; color:#e17055;">$<?= number_format($totalExpenses, 2) ?></div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid <?= $netProfit >= 0 ? '#00b894' : '#e17055' ?>;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:<?= $netProfit >= 0 ? 'rgba(0,184,148,0.1)' : 'rgba(225,112,85,0.1)' ?>; display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-balance-scale" style="color:<?= $netProfit >= 0 ? '#00b894' : '#e17055' ?>; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Net Profit</div>
                <div style="font-size:24px; font-weight:700; color:<?= $netProfit >= 0 ? '#00b894' : '#e17055' ?>;"><?= $netProfit >= 0 ? '' : '-' ?>$<?= number_format(abs($netProfit), 2) ?></div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #0984e3;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(9,132,227,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-file-invoice" style="color:#0984e3; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Pending Invoices</div>
                <div style="font-size:24px; font-weight:700; color:#0984e3;">$<?= number_format($pendingInvoices, 2) ?></div>
                <?php if ($overdueCount > 0): ?>
                <div style="font-size:11px; color:#e17055;"><?= $overdueCount ?> overdue</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div style="display:grid; grid-template-columns:2fr 1fr; gap:20px; margin-bottom:24px;">
    <!-- Income vs Expenses Chart -->
    <div class="card">
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
            <i class="fas fa-chart-bar"></i> Income vs Expenses (Last 12 Months)
        </h3>
        <canvas id="incomeExpenseChart" height="200"></canvas>
    </div>
    
    <!-- Expense by Category -->
    <div class="card">
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
            <i class="fas fa-pie-chart"></i> Top Expense Categories
        </h3>
        <?php if (!empty($expenseByCategory)): ?>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ($expenseByCategory as $cat): ?>
            <div>
                <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                    <span style="color:var(--text-primary);"><?= sanitize($cat['category']) ?></span>
                    <span style="color:var(--text-muted);">$<?= number_format($cat['total'], 2) ?></span>
                </div>
                <div style="height:6px; background:var(--bg-input); border-radius:3px; overflow:hidden;">
                    <div style="height:100%; width:<?= ($cat['total'] / $totalExpenses * 100) ?>%; background:var(--primary); border-radius:3px;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="text-align:center; color:var(--text-muted); padding:20px;">No expense data</p>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Transactions -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px;">
            <i class="fas fa-exchange-alt"></i> Recent Transactions
        </h3>
        <a href="finance_transactions.php" style="font-size:13px; color:var(--primary); text-decoration:none;">View All →</a>
    </div>
    
    <?php if (!empty($recentTransactions)): ?>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:1px solid var(--border);">
                    <th style="text-align:left; padding:10px; font-size:12px; color:var(--text-muted); font-weight:500;">Date</th>
                    <th style="text-align:left; padding:10px; font-size:12px; color:var(--text-muted); font-weight:500;">Description</th>
                    <th style="text-align:left; padding:10px; font-size:12px; color:var(--text-muted); font-weight:500;">Category</th>
                    <th style="text-align:left; padding:10px; font-size:12px; color:var(--text-muted); font-weight:500;">Type</th>
                    <th style="text-align:right; padding:10px; font-size:12px; color:var(--text-muted); font-weight:500;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentTransactions as $t): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px; font-size:13px; color:var(--text-primary);"><?= date('M j, Y', strtotime($t['transaction_date'])) ?></td>
                    <td style="padding:10px; font-size:13px; color:var(--text-primary);"><?= sanitize($t['description'] ?? $t['category']) ?></td>
                    <td style="padding:10px; font-size:13px; color:var(--text-muted);"><?= sanitize($t['category']) ?></td>
                    <td style="padding:10px;">
                        <span style="display:inline-block; padding:2px 8px; border-radius:12px; font-size:11px; font-weight:500; 
                              background:<?= $t['type'] === 'income' ? 'rgba(0,184,148,0.1)' : 'rgba(225,112,85,0.1)' ?>; 
                              color:<?= $t['type'] === 'income' ? '#00b894' : '#e17055' ?>;">
                            <?= ucfirst($t['type']) ?>
                        </span>
                    </td>
                    <td style="padding:10px; font-size:13px; font-weight:600; text-align:right; color:<?= $t['type'] === 'income' ? '#00b894' : '#e17055' ?>;">
                        <?= $t['type'] === 'income' ? '+' : '-' ?>$<?= number_format($t['amount'], 2) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p style="text-align:center; color:var(--text-muted); padding:20px;">No transactions yet. <a href="finance_transaction_create.php" style="color:var(--primary);">Create your first transaction</a></p>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Income vs Expenses Chart
const monthlyData = <?= json_encode($monthlyData) ?>;
const labels = monthlyData.map(d => {
    const [year, month] = d.month.split('-');
    return new Date(year, month - 1).toLocaleDateString('en-US', { month: 'short' });
});

new Chart(document.getElementById('incomeExpenseChart'), {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [
            {
                label: 'Income',
                data: monthlyData.map(d => d.income),
                backgroundColor: 'rgba(0, 184, 148, 0.8)',
                borderColor: '#00b894',
                borderWidth: 1
            },
            {
                label: 'Expenses',
                data: monthlyData.map(d => d.expenses),
                backgroundColor: 'rgba(225, 112, 85, 0.8)',
                borderColor: '#e17055',
                borderWidth: 1
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top' }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: value => '$' + value.toLocaleString()
                }
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
