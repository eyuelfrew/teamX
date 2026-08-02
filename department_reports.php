<?php
$pageTitle = 'Department Reports';
require_once __DIR__ . '/includes/header.php';

// Get all departments with stats
$departments = $pdo->query("
    SELECT d.id, d.name, d.budget, d.status,
           m.name as manager_name, m.avatar_color as manager_color,
           (SELECT COUNT(*) FROM members WHERE department_id = d.id AND status = 'active') as member_count,
           (SELECT COUNT(*) FROM projects p 
            JOIN members m ON p.created_by = m.user_id 
            WHERE m.department_id = d.id) as project_count,
           (SELECT COUNT(*) FROM tasks t 
            JOIN members m ON t.assigned_to = m.id 
            WHERE m.department_id = d.id) as task_count,
           (SELECT COUNT(*) FROM tasks t 
            JOIN members m ON t.assigned_to = m.id 
            WHERE m.department_id = d.id AND t.status = 'done') as completed_tasks,
           (SELECT COUNT(*) FROM tasks t 
            JOIN members m ON t.assigned_to = m.id 
            WHERE m.department_id = d.id AND t.status = 'in_progress') as active_tasks,
           (SELECT COUNT(*) FROM tasks t 
            JOIN members m ON t.assigned_to = m.id 
            WHERE m.department_id = d.id AND t.due_date < CURDATE() AND t.status != 'done') as overdue_tasks,
           (SELECT COALESCE(SUM(ft.amount), 0) FROM financial_transactions ft WHERE ft.department_id = d.id AND ft.type = 'income' AND ft.status = 'completed') as total_income,
           (SELECT COALESCE(SUM(ft.amount), 0) FROM financial_transactions ft WHERE ft.department_id = d.id AND ft.type = 'expense' AND ft.status = 'completed') as total_expenses
    FROM departments d
    LEFT JOIN members m ON d.manager_id = m.id
    WHERE d.status = 'active'
    ORDER BY d.name
")->fetchAll();

// Calculate derived metrics
foreach ($departments as &$dept) {
    $dept['completion_rate'] = $dept['task_count'] > 0 ? round(($dept['completed_tasks'] / $dept['task_count']) * 100) : 0;
    $dept['net_income'] = $dept['total_income'] - $dept['total_expenses'];
    $dept['budget_used'] = $dept['budget'] > 0 ? round(($dept['total_expenses'] / $dept['budget']) * 100) : 0;
}

// Get project status by department
$projectsByDept = $pdo->query("
    SELECT d.name as dept_name, p.status, COUNT(*) as cnt
    FROM projects p
    JOIN members m ON p.created_by = m.user_id
    JOIN departments d ON m.department_id = d.id
    GROUP BY d.name, p.status
    ORDER BY d.name, p.status
")->fetchAll();

// Organize by department
$projectStats = [];
foreach ($projectsByDept as $row) {
    $projectStats[$row['dept_name']][$row['status']] = $row['cnt'];
}

// Get task status by department
$tasksByDept = $pdo->query("
    SELECT d.name as dept_name, t.status, COUNT(*) as cnt
    FROM tasks t
    JOIN members m ON t.assigned_to = m.id
    JOIN departments d ON m.department_id = d.id
    GROUP BY d.name, t.status
    ORDER BY d.name, t.status
")->fetchAll();

$taskStats = [];
foreach ($tasksByDept as $row) {
    $taskStats[$row['dept_name']][$row['status']] = $row['cnt'];
}

// Get team performance by department
$teamByDept = $pdo->query("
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
")->fetchAll();

// Organize team by department
$teamStats = [];
foreach ($teamByDept as $row) {
    $teamStats[$row['dept_name']][] = $row;
}

// Summary stats
$totalMembers = array_sum(array_column($departments, 'member_count'));
$totalTasks = array_sum(array_column($departments, 'task_count'));
$totalCompleted = array_sum(array_column($departments, 'completed_tasks'));
$totalOverdue = array_sum(array_column($departments, 'overdue_tasks'));
$totalBudget = array_sum(array_column($departments, 'budget'));
$totalIncome = array_sum(array_column($departments, 'total_income'));
$totalExpenses = array_sum(array_column($departments, 'total_expenses'));
$avgCompletion = $totalTasks > 0 ? round(($totalCompleted / $totalTasks) * 100) : 0;
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-chart-pie"></i> Department Reports</h1>
        <p class="page-subtitle">Performance metrics and project status by department</p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="departments.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Departments</a>
    </div>
</div>

<!-- Summary Stats -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="card" style="border-left:4px solid var(--primary);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(108,92,231,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-building" style="color:var(--primary); font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Departments</div>
                <div style="font-size:24px; font-weight:700; color:var(--text-primary);"><?= count($departments) ?></div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #0984e3;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(9,132,227,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-users" style="color:#0984e3; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Team Members</div>
                <div style="font-size:24px; font-weight:700; color:#0984e3;"><?= $totalMembers ?></div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #00b894;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(0,184,148,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-check-circle" style="color:#00b894; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Completion Rate</div>
                <div style="font-size:24px; font-weight:700; color:#00b894;"><?= $avgCompletion ?>%</div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #e17055;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(225,112,85,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-exclamation-triangle" style="color:#e17055; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Overdue Tasks</div>
                <div style="font-size:24px; font-weight:700; color:#e17055;"><?= $totalOverdue ?></div>
            </div>
        </div>
    </div>
    
    <div class="card" style="border-left:4px solid #fdcb6e;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:48px; height:48px; border-radius:12px; background:rgba(253,203,110,0.1); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-dollar-sign" style="color:#fdcb6e; font-size:20px;"></i>
            </div>
            <div>
                <div style="font-size:12px; color:var(--text-muted);">Net Income</div>
                <div style="font-size:24px; font-weight:700; color:<?= ($totalIncome - $totalExpenses) >= 0 ? '#00b894' : '#e17055' ?>;">
                    <?= ($totalIncome - $totalExpenses) >= 0 ? '+' : '-' ?>$<?= number_format(abs($totalIncome - $totalExpenses), 0) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 1 -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px;">
    <!-- Department Performance Comparison -->
    <div class="card">
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
            <i class="fas fa-chart-bar"></i> Task Completion by Department
        </h3>
        <canvas id="deptPerformanceChart" height="250"></canvas>
    </div>
    
    <!-- Project Status Distribution -->
    <div class="card">
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
            <i class="fas fa-chart-pie"></i> Projects by Department
        </h3>
        <canvas id="projectDistChart" height="250"></canvas>
    </div>
</div>

<!-- Charts Row 2 -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px;">
    <!-- Budget vs Actual -->
    <div class="card">
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
            <i class="fas fa-chart-line"></i> Budget Utilization
        </h3>
        <canvas id="budgetChart" height="250"></canvas>
    </div>
    
    <!-- Income vs Expenses -->
    <div class="card">
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
            <i class="fas fa-balance-scale"></i> Income vs Expenses
        </h3>
        <canvas id="incomeExpenseChart" height="250"></canvas>
    </div>
</div>

<!-- Department Details Table -->
<div class="card" style="margin-bottom:24px;">
    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
        <i class="fas fa-table"></i> Department Performance Overview
    </h3>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid var(--border);">
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Department</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Members</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Tasks</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Completed</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Overdue</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Completion</th>
                    <th style="text-align:right; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Budget</th>
                    <th style="text-align:right; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Net Income</th>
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
                    <td style="padding:12px; text-align:center; font-size:14px; color:var(--text-primary);"><?= $dept['member_count'] ?></td>
                    <td style="padding:12px; text-align:center; font-size:14px; color:var(--text-primary);"><?= $dept['task_count'] ?></td>
                    <td style="padding:12px; text-align:center;">
                        <span style="display:inline-block; padding:2px 8px; border-radius:12px; font-size:12px; background:rgba(0,184,148,0.1); color:#00b894;">
                            <?= $dept['completed_tasks'] ?>
                        </span>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <?php if ($dept['overdue_tasks'] > 0): ?>
                        <span style="display:inline-block; padding:2px 8px; border-radius:12px; font-size:12px; background:rgba(225,112,85,0.1); color:#e17055;">
                            <?= $dept['overdue_tasks'] ?>
                        </span>
                        <?php else: ?>
                        <span style="color:var(--text-muted);">0</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <div style="display:flex; align-items:center; justify-content:center; gap:8px;">
                            <div style="width:60px; height:6px; background:var(--bg-input); border-radius:3px; overflow:hidden;">
                                <div style="height:100%; width:<?= $dept['completion_rate'] ?>%; background:<?= $dept['completion_rate'] >= 70 ? '#00b894' : ($dept['completion_rate'] >= 40 ? '#fdcb6e' : '#e17055') ?>; border-radius:3px;"></div>
                            </div>
                            <span style="font-size:12px; color:var(--text-primary);"><?= $dept['completion_rate'] ?>%</span>
                        </div>
                    </td>
                    <td style="padding:12px; text-align:right; font-size:13px; color:var(--text-primary);">
                        <?php if ($dept['budget'] > 0): ?>
                        $<?= number_format($dept['budget'], 0) ?>
                        <?php if ($dept['budget_used'] > 0): ?>
                        <div style="font-size:11px; color:<?= $dept['budget_used'] > 100 ? '#e17055' : '#00b894' ?>;"><?= $dept['budget_used'] ?>% used</div>
                        <?php endif; ?>
                        <?php else: ?>
                        <span style="color:var(--text-muted);">-</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px; text-align:right; font-size:13px; font-weight:600; color:<?= $dept['net_income'] >= 0 ? '#00b894' : '#e17055' ?>;">
                        <?= $dept['net_income'] >= 0 ? '+' : '-' ?>$<?= number_format(abs($dept['net_income']), 0) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Team Performance by Department -->
<div class="card">
    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
        <i class="fas fa-users"></i> Team Performance by Department
    </h3>
    
    <?php foreach ($teamStats as $deptName => $members): ?>
    <div style="margin-bottom:20px; padding-bottom:20px; border-bottom:1px solid var(--border);">
        <h4 style="font-size:13px; font-weight:600; color:var(--primary); margin-bottom:12px;">
            <i class="fas fa-building"></i> <?= sanitize($deptName) ?>
        </h4>
        
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:12px;">
            <?php foreach ($members as $m): ?>
            <?php $rate = $m['total_tasks'] > 0 ? round(($m['completed'] / $m['total_tasks']) * 100) : 0; ?>
            <div style="display:flex; align-items:center; gap:12px; padding:10px; background:var(--bg-input); border-radius:8px;">
                <div style="width:36px; height:36px; border-radius:50%; background:<?= $m['avatar_color'] ?>; display:flex; align-items:center; justify-content:center; color:white; font-size:12px; font-weight:600;">
                    <?= strtoupper(substr($m['member_name'], 0, 1)) ?>
                </div>
                <div style="flex:1;">
                    <div style="font-size:13px; font-weight:500; color:var(--text-primary);"><?= sanitize($m['member_name']) ?></div>
                    <div style="font-size:11px; color:var(--text-muted);">
                        <?= $m['completed'] ?> completed, <?= $m['active'] ?> active
                    </div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:14px; font-weight:600; color:<?= $rate >= 70 ? '#00b894' : ($rate >= 40 ? '#fdcb6e' : '#e17055') ?>;">
                        <?= $rate ?>%
                    </div>
                    <div style="font-size:10px; color:var(--text-muted);"><?= $m['total_tasks'] ?> tasks</div>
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
    const completedTasks = <?= json_encode(array_column($departments, 'completed_tasks')) ?>;
    const activeTasks = <?= json_encode(array_column($departments, 'active_tasks')) ?>;
    const overdueTasks = <?= json_encode(array_column($departments, 'overdue_tasks')) ?>;
    const budgets = <?= json_encode(array_column($departments, 'budget')) ?>;
    const expenses = <?= json_encode(array_column($departments, 'total_expenses')) ?>;
    const incomes = <?= json_encode(array_column($departments, 'total_income')) ?>;
    
    const chartColors = {
        purple: '#6c5ce7', green: '#00b894', orange: '#e17055',
        blue: '#0984e3', yellow: '#fdcb6e', gray: '#6b6f82'
    };
    
    // Task Completion by Department
    new Chart(document.getElementById('deptPerformanceChart'), {
        type: 'bar',
        data: {
            labels: deptNames.map(n => n.length > 12 ? n.substr(0, 12) + '...' : n),
            datasets: [
                { label: 'Completed', data: completedTasks, backgroundColor: chartColors.green, borderRadius: 4 },
                { label: 'In Progress', data: activeTasks, backgroundColor: chartColors.blue, borderRadius: 4 },
                { label: 'Overdue', data: overdueTasks, backgroundColor: chartColors.orange, borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: '#9498a8', usePointStyle: true } } },
            scales: { 
                y: { stacked: true, ticks: { color: '#6b6f82' }, grid: { color: '#2a2d3e' } }, 
                x: { stacked: true, ticks: { color: '#6b6f82', maxRotation: 45 }, grid: { display: false } } 
            }
        }
    });
    
    // Projects by Department (Pie)
    const projectLabels = <?= json_encode(array_keys($projectStats)) ?>;
    const projectCounts = <?= json_encode(array_map(function($dept) { return array_sum($dept); }, $projectStats)) ?>;
    
    new Chart(document.getElementById('projectDistChart'), {
        type: 'doughnut',
        data: {
            labels: projectLabels,
            datasets: [{
                data: projectCounts,
                backgroundColor: [chartColors.purple, chartColors.blue, chartColors.green, chartColors.orange, chartColors.yellow, chartColors.gray],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '50%',
            plugins: { legend: { position: 'right', labels: { color: '#9498a8', padding: 10, usePointStyle: true } } }
        }
    });
    
    // Budget Utilization
    new Chart(document.getElementById('budgetChart'), {
        type: 'bar',
        data: {
            labels: deptNames.map(n => n.length > 12 ? n.substr(0, 12) + '...' : n),
            datasets: [
                { label: 'Budget', data: budgets, backgroundColor: 'rgba(108, 92, 231, 0.3)', borderColor: chartColors.purple, borderWidth: 2, borderRadius: 4 },
                { label: 'Expenses', data: expenses, backgroundColor: chartColors.orange, borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: '#9498a8', usePointStyle: true } } },
            scales: { 
                y: { ticks: { color: '#6b6f82', callback: v => '$' + (v/1000) + 'k' }, grid: { color: '#2a2d3e' } }, 
                x: { ticks: { color: '#6b6f82', maxRotation: 45 }, grid: { display: false } } 
            }
        }
    });
    
    // Income vs Expenses
    new Chart(document.getElementById('incomeExpenseChart'), {
        type: 'bar',
        data: {
            labels: deptNames.map(n => n.length > 12 ? n.substr(0, 12) + '...' : n),
            datasets: [
                { label: 'Income', data: incomes, backgroundColor: chartColors.green, borderRadius: 4 },
                { label: 'Expenses', data: expenses, backgroundColor: chartColors.orange, borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: '#9498a8', usePointStyle: true } } },
            scales: { 
                y: { ticks: { color: '#6b6f82', callback: v => '$' + (v/1000) + 'k' }, grid: { color: '#2a2d3e' } }, 
                x: { ticks: { color: '#6b6f82', maxRotation: 45 }, grid: { display: false } } 
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
