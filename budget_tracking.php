<?php
$pageTitle = 'Budget Tracking';
require_once __DIR__ . '/includes/header.php';
requireAdmin();

// Get date range filter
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

// Get departments with budget and actual spending using prepared statements
$departments = $pdo->prepare("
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
");
$departments->execute([$startDate, $endDate, $startDate, $endDate]);
$departments = $departments->fetchAll();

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

// Get monthly spending trends using prepared statements
$monthlyTrends = $pdo->prepare("
    SELECT 
        DATE_FORMAT(ft.transaction_date, '%Y-%m') as month,
        d.name as dept_name,
        SUM(CASE WHEN ft.type = 'expense' THEN ft.amount ELSE 0 END) as expenses,
        SUM(CASE WHEN ft.type = 'income' THEN ft.amount ELSE 0 END) as income
    FROM financial_transactions ft
    JOIN departments d ON ft.department_id = d.id
    WHERE ft.status = 'completed'
    AND ft.transaction_date BETWEEN ? AND ?
    GROUP BY DATE_FORMAT(ft.transaction_date, '%Y-%m'), d.name
    ORDER BY month, d.name
");
$monthlyTrends->execute([$startDate, $endDate]);
$monthlyTrends = $monthlyTrends->fetchAll();

// Organize monthly data
$monthlyData = [];
foreach ($monthlyTrends as $row) {
    $monthlyData[$row['dept_name']][$row['month']] = [
        'income' => $row['income'],
        'expenses' => $row['expenses']
    ];
}

// Get all months for chart using prepared statements
$allMonths = $pdo->prepare("
    SELECT DISTINCT DATE_FORMAT(transaction_date, '%Y-%m') as month
    FROM financial_transactions
    WHERE status = 'completed'
    AND transaction_date BETWEEN ? AND ?
    ORDER BY month
");
$allMonths->execute([$startDate, $endDate]);
$allMonths = $allMonths->fetchAll(PDO::FETCH_COLUMN);

// Get expense categories by department using prepared statements
$expenseCategories = $pdo->prepare("
    SELECT d.name as dept_name, ft.category, SUM(ft.amount) as total
    FROM financial_transactions ft
    JOIN departments d ON ft.department_id = d.id
    WHERE ft.type = 'expense' AND ft.status = 'completed'
    AND ft.transaction_date BETWEEN ? AND ?
    GROUP BY d.name, ft.category
    ORDER BY d.name, total DESC
");
$expenseCategories->execute([$startDate, $endDate]);
$expenseCategories = $expenseCategories->fetchAll();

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
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-chart-pie"></i> Budget Tracking</h1>
        <p class="page-subtitle">Compare planned vs actual spending by department</p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="department_reports.php" class="btn btn-outline"><i class="fas fa-chart-bar"></i> Department Reports</a>
    </div>
</div>

<!-- Period Filter -->
<div class="card" style="margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <label style="font-size:13px; color:var(--text-secondary);">Period:</label>
        <div style="display:flex; gap:4px; background:var(--bg-input); border-radius:8px; padding:2px;">
            <a href="?period=month&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
               class="btn btn-sm <?= $period === 'month' ? 'btn-primary' : '' ?>" 
               style="padding:6px 12px; font-size:12px;">Month</a>
            <a href="?period=quarter&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
               class="btn btn-sm <?= $period === 'quarter' ? 'btn-primary' : '' ?>" 
               style="padding:6px 12px; font-size:12px;">Quarter</a>
            <a href="?period=year&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" 
               class="btn btn-sm <?= $period === 'year' ? 'btn-primary' : '' ?>" 
               style="padding:6px 12px; font-size:12px;">Year</a>
        </div>
        
        <span style="color:var(--text-muted);">or</span>
        
        <input type="date" name="start_date" class="form-control" value="<?= sanitize($startDate) ?>" style="width:auto;">
        <span style="color:var(--text-muted);">to</span>
        <input type="date" name="end_date" class="form-control" value="<?= sanitize($endDate) ?>" style="width:auto;">
        
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Apply</button>
    </form>
</div>

<!-- Summary Stats -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="card" style="border-left:4px solid var(--primary);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(108,92,231,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-wallet" style="color:var(--primary); font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Total Budget</div>
                <div style="font-size:20px; font-weight:700; color:var(--text-primary);">$<?= number_format($totalBudget, 0) ?></div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #e17055;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(225,112,85,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-receipt" style="color:#e17055; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Total Spent</div>
                <div style="font-size:20px; font-weight:700; color:#e17055;">$<?= number_format($totalExpenses, 0) ?></div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #00b894;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(0,184,148,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-chart-line" style="color:#00b894; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Remaining</div>
                <div style="font-size:20px; font-weight:700; color:<?= ($totalBudget - $totalExpenses) >= 0 ? '#00b894' : '#e17055' ?>;">
                    $<?= number_format(abs($totalBudget - $totalExpenses), 0) ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #0984e3;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(9,132,227,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-percentage" style="color:#0984e3; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Overall Utilization</div>
                <div style="font-size:20px; font-weight:700; color:#0984e3;"><?= $totalBudget > 0 ? round(($totalExpenses / $totalBudget) * 100) : 0 ?>%</div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid <?= $overBudgetDepts > 0 ? '#e17055' : '#00b894' ?>;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:<?= $overBudgetDepts > 0 ? 'rgba(225,112,85,0.1)' : 'rgba(0,184,148,0.1)' ?>; display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-exclamation-triangle" style="color:<?= $overBudgetDepts > 0 ? '#e17055' : '#00b894' ?>; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Over Budget</div>
                <div style="font-size:20px; font-weight:700; color:<?= $overBudgetDepts > 0 ? '#e17055' : '#00b894' ?>;"><?= $overBudgetDepts ?></div>
                <?php if ($warningDepts > 0): ?>
                <div style="font-size:11px; color:#fdcb6e;"><?= $warningDepts ?> nearing limit</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Budget vs Actual Chart -->
<div class="card" style="margin-bottom:24px;">
    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
        <i class="fas fa-chart-bar"></i> Budget vs Actual Spending
    </h3>
    <canvas id="budgetVsActualChart" height="300"></canvas>
</div>

<!-- Department Budget Details -->
<div class="card" style="margin-bottom:24px;">
    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
        <i class="fas fa-building"></i> Department Budget Details
    </h3>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid var(--border);">
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Department</th>
                    <th style="text-align:right; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Budget</th>
                    <th style="text-align:right; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Spent</th>
                    <th style="text-align:right; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Remaining</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Utilization</th>
                    <th style="text-align:right; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Income</th>
                    <th style="text-align:right; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Net</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($departments as $dept): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:12px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="width:36px; height:36px; border-radius:8px; background:linear-gradient(135deg, var(--primary), var(--primary-dark)); display:flex; align-items:center; justify-content:center; color:white; font-size:14px;">
                                <i class="fas fa-building"></i>
                            </div>
                            <div>
                                <div style="font-weight:600; font-size:14px; color:var(--text-primary);"><?= sanitize($dept['name']) ?></div>
                                <?php if ($dept['manager_name']): ?>
                                <div style="font-size:11px; color:var(--text-muted);">Mgr: <?= sanitize($dept['manager_name']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td style="padding:12px; text-align:right; font-size:14px; color:var(--text-primary);">
                        <?= $dept['budget'] > 0 ? '$' . number_format($dept['budget'], 0) : '<span style="color:var(--text-muted);">Not set</span>' ?>
                    </td>
                    <td style="padding:12px; text-align:right; font-size:14px; color:#e17055; font-weight:500;">
                        $<?= number_format($dept['actual_expenses'], 0) ?>
                    </td>
                    <td style="padding:12px; text-align:right; font-size:14px; color:<?= $dept['budget_remaining'] >= 0 ? '#00b894' : '#e17055' ?>;">
                        <?= $dept['budget'] > 0 ? '$' . number_format($dept['budget_remaining'], 0) : '-' ?>
                    </td>
                    <td style="padding:12px;">
                        <?php if ($dept['budget'] > 0): ?>
                        <div style="display:flex; align-items:center; justify-content:center; gap:8px;">
                            <div style="width:80px; height:8px; background:var(--bg-input); border-radius:4px; overflow:hidden;">
                                <div style="height:100%; width:<?= min(100, $dept['budget_utilization']) ?>%; background:<?= $dept['budget_status'] === 'over_budget' ? '#e17055' : ($dept['budget_status'] === 'warning' ? '#fdcb6e' : '#00b894') ?>; border-radius:4px;"></div>
                            </div>
                            <span style="font-size:12px; font-weight:600; color:<?= $dept['budget_status'] === 'over_budget' ? '#e17055' : ($dept['budget_status'] === 'warning' ? '#fdcb6e' : '#00b894') ?>;">
                                <?= $dept['budget_utilization'] ?>%
                            </span>
                        </div>
                        <?php else: ?>
                        <span style="color:var(--text-muted);">-</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px; text-align:right; font-size:14px; color:#00b894;">
                        $<?= number_format($dept['actual_income'], 0) ?>
                    </td>
                    <td style="padding:12px; text-align:right; font-size:14px; font-weight:600; color:<?= $dept['net_actual'] >= 0 ? '#00b894' : '#e17055' ?>;">
                        <?= $dept['net_actual'] >= 0 ? '+' : '-' ?>$<?= number_format(abs($dept['net_actual']), 0) ?>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <span style="display:inline-block; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:500; 
                              background:<?= $dept['budget_status'] === 'over_budget' ? 'rgba(225,112,85,0.1)' : ($dept['budget_status'] === 'warning' ? 'rgba(253,203,110,0.1)' : 'rgba(0,184,148,0.1)') ?>; 
                              color:<?= $dept['budget_status'] === 'over_budget' ? '#e17055' : ($dept['budget_status'] === 'warning' ? '#fdcb6e' : '#00b894') ?>;">
                            <?= $dept['budget_status'] === 'over_budget' ? 'Over Budget' : ($dept['budget_status'] === 'warning' ? 'Nearing Limit' : 'On Track') ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Expense Categories by Department -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(350px, 1fr)); gap:20px; margin-bottom:24px;">
    <?php foreach (array_slice($categoriesByDept, 0, 4) as $deptName => $categories): ?>
    <div class="card">
        <h4 style="font-size:13px; font-weight:600; color:var(--text-primary); margin-bottom:12px;">
            <i class="fas fa-building" style="color:var(--primary);"></i> <?= sanitize($deptName) ?>
        </h4>
        <div style="display:flex; flex-direction:column; gap:10px;">
            <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
            <?php $pct = $categories[0]['total'] > 0 ? round(($cat['total'] / $categories[0]['total']) * 100) : 0; ?>
            <div>
                <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                    <span style="color:var(--text-secondary);"><?= sanitize($cat['category']) ?></span>
                    <span style="color:var(--text-muted);">$<?= number_format($cat['total'], 0) ?></span>
                </div>
                <div style="height:6px; background:var(--bg-input); border-radius:3px; overflow:hidden;">
                    <div style="height:100%; width:<?= $pct ?>%; background:var(--primary); border-radius:3px;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const deptNames = <?= json_encode(array_column($departments, 'name')) ?>;
    const budgets = <?= json_encode(array_column($departments, 'budget')) ?>;
    const actualExpenses = <?= json_encode(array_column($departments, 'actual_expenses')) ?>;
    const actualIncome = <?= json_encode(array_column($departments, 'actual_income')) ?>;
    
    const chartColors = {
        purple: '#6c5ce7', green: '#00b894', orange: '#e17055',
        blue: '#0984e3', yellow: '#fdcb6e', gray: '#6b6f82'
    };
    
    // Budget vs Actual Chart
    new Chart(document.getElementById('budgetVsActualChart'), {
        type: 'bar',
        data: {
            labels: deptNames.map(n => n.length > 15 ? n.substr(0, 15) + '...' : n),
            datasets: [
                { 
                    label: 'Budget', 
                    data: budgets, 
                    backgroundColor: 'rgba(108, 92, 231, 0.3)', 
                    borderColor: chartColors.purple, 
                    borderWidth: 2, 
                    borderRadius: 4 
                },
                { 
                    label: 'Actual Expenses', 
                    data: actualExpenses, 
                    backgroundColor: chartColors.orange, 
                    borderRadius: 4 
                },
                { 
                    label: 'Income', 
                    data: actualIncome, 
                    backgroundColor: chartColors.green, 
                    borderRadius: 4 
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { labels: { color: '#9498a8', usePointStyle: true } },
                tooltip: {
                    callbacks: {
                        afterBody: function(context) {
                            const idx = context[0].dataIndex;
                            const budget = budgets[idx];
                            const spent = actualExpenses[idx];
                            if (budget > 0) {
                                const pct = Math.round((spent / budget) * 100);
                                return `Utilization: ${pct}%`;
                            }
                            return '';
                        }
                    }
                }
            },
            scales: { 
                y: { 
                    ticks: { color: '#6b6f82', callback: v => '$' + (v/1000) + 'k' }, 
                    grid: { color: '#2a2d3e' } 
                }, 
                x: { 
                    ticks: { color: '#6b6f82', maxRotation: 45 }, 
                    grid: { display: false } 
                } 
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
