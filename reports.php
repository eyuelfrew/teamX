<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/includes/header.php';
requirePermission('reports.view');

$projectStatuses = $pdo->query("SELECT status, COUNT(*) as cnt FROM projects GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$taskStatuses = $pdo->query("SELECT status, COUNT(*) as cnt FROM tasks GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$taskPriorities = $pdo->query("SELECT priority, COUNT(*) as cnt FROM tasks GROUP BY priority")->fetchAll(PDO::FETCH_KEY_PAIR);

$projectBudgets = $pdo->query("SELECT name, budget, status FROM projects ORDER BY budget DESC")->fetchAll();

$teamWorkload = $pdo->query("SELECT m.name, m.avatar_color,
    (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id) as total,
    (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id AND status = 'done') as done,
    (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id AND status = 'in_progress') as active
    FROM members m WHERE m.status = 'active' ORDER BY total DESC")->fetchAll();

$monthlyProjects = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as cnt FROM projects GROUP BY month ORDER BY month")->fetchAll();

$overdueTasks = $pdo->query("SELECT t.title, p.name as project_name, m.name as assignee_name, t.due_date, t.priority
    FROM tasks t JOIN projects p ON t.project_id = p.id LEFT JOIN members m ON t.assigned_to = m.id
    WHERE t.due_date < CURDATE() AND t.status != 'done' ORDER BY t.due_date ASC")->fetchAll();

$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$totalTasks = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$completedTasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'done'")->fetchColumn();
$totalBudget = $pdo->query("SELECT SUM(budget) FROM projects")->fetchColumn();
$avgCompletion = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0;
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Reports & Analytics</h1>
        <p class="page-subtitle">Insights across all projects and tasks</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent-light); color:var(--accent);">
            <i class="fas fa-folder-open"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalProjects ?></div>
            <div class="stat-label">Total Projects</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--success-light); color:var(--success);">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $avgCompletion ?>%</div>
            <div class="stat-label">Task Completion Rate</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--warning-light); color:var(--warning);">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value">$<?= number_format($totalBudget / 1000, 1) ?>k</div>
            <div class="stat-label">Total Budget</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--danger-light); color:var(--danger);">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= count($overdueTasks) ?></div>
            <div class="stat-label">Overdue Tasks</div>
        </div>
    </div>
</div>

<div class="charts-grid">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Projects by Status</span>
        </div>
        <div class="chart-container">
            <canvas id="projectStatusChart"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <span class="card-title">Tasks by Status</span>
        </div>
        <div class="chart-container">
            <canvas id="taskStatusChart"></canvas>
        </div>
    </div>
</div>

<div class="charts-grid">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Tasks by Priority</span>
        </div>
        <div class="chart-container">
            <canvas id="taskPriorityChart"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <span class="card-title">Team Workload</span>
        </div>
        <div class="chart-container">
            <canvas id="teamWorkloadChart"></canvas>
        </div>
    </div>
</div>

<div class="d-flex gap-2" style="flex-wrap:wrap; margin-bottom:28px;">
    <div class="card" style="flex:1; min-width:350px;">
        <div class="card-header">
            <span class="card-title">Budget by Project</span>
        </div>
        <div class="chart-container">
            <canvas id="budgetChart"></canvas>
        </div>
    </div>
    <div class="card" style="flex:1; min-width:350px;">
        <div class="card-header">
            <span class="card-title">Projects Created Over Time</span>
        </div>
        <div class="chart-container">
            <canvas id="timelineChart"></canvas>
        </div>
    </div>
</div>

<?php if (!empty($overdueTasks)): ?>
<div class="card" style="margin-bottom:28px;">
    <div class="card-header">
        <span class="card-title" style="color:var(--danger);"><i class="fas fa-exclamation-triangle"></i> Overdue Tasks</span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Project</th>
                    <th>Assignee</th>
                    <th>Priority</th>
                    <th>Due Date</th>
                    <th>Days Overdue</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($overdueTasks as $t): 
                    $daysOverdue = (new DateTime())->diff(new DateTime($t['due_date']))->days;
                ?>
                <tr>
                    <td style="font-weight:500;"><?= sanitize($t['title']) ?></td>
                    <td class="text-muted"><?= sanitize($t['project_name']) ?></td>
                    <td class="text-muted"><?= $t['assignee_name'] ? sanitize($t['assignee_name']) : 'Unassigned' ?></td>
                    <td><span class="badge badge-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
                    <td class="text-muted"><?= date('M j, Y', strtotime($t['due_date'])) ?></td>
                    <td><span class="badge badge-critical"><?= $daysOverdue ?> days</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title">Team Performance</span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Total Tasks</th>
                    <th>Completed</th>
                    <th>In Progress</th>
                    <th>Completion Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teamWorkload as $tw): 
                    $rate = $tw['total'] > 0 ? round(($tw['done'] / $tw['total']) * 100) : 0;
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-center gap-1">
                            <div class="avatar" style="background:<?= $tw['avatar_color'] ?>; width:32px; height:32px; font-size:12px;">
                                <?= getInitials($tw['name']) ?>
                            </div>
                            <span style="font-weight:500;"><?= sanitize($tw['name']) ?></span>
                        </div>
                    </td>
                    <td><?= $tw['total'] ?></td>
                    <td class="text-success"><?= $tw['done'] ?></td>
                    <td class="text-info"><?= $tw['active'] ?></td>
                    <td>
                        <div class="d-flex align-center" style="gap:10px;">
                            <div class="progress-bar" style="width:80px;">
                                <div class="progress-fill <?= $rate >= 70 ? 'success' : ($rate >= 40 ? '' : 'warning') ?>" style="width:<?= $rate ?>%"></div>
                            </div>
                            <span style="font-size:13px;"><?= $rate ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartColors = {
        purple: '#6c5ce7', green: '#00b894', orange: '#e17055',
        blue: '#0984e3', yellow: '#fdcb6e', gray: '#6b6f82'
    };

    new Chart(document.getElementById('projectStatusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Planning', 'Active', 'On Hold', 'Completed'],
            datasets: [{
                data: [<?= $projectStatuses['planning'] ?? 0 ?>, <?= $projectStatuses['active'] ?? 0 ?>, <?= $projectStatuses['on_hold'] ?? 0 ?>, <?= $projectStatuses['completed'] ?? 0 ?>],
                backgroundColor: [chartColors.blue, chartColors.green, chartColors.yellow, chartColors.purple],
                borderWidth: 0
            }]
        },
        options: { responsive: true, maintainAspectRatio: true, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { color: '#9498a8', padding: 14, usePointStyle: true } } } }
    });

    new Chart(document.getElementById('taskStatusChart'), {
        type: 'doughnut',
        data: {
            labels: ['To Do', 'In Progress', 'Review', 'Done'],
            datasets: [{
                data: [<?= $taskStatuses['todo'] ?? 0 ?>, <?= $taskStatuses['in_progress'] ?? 0 ?>, <?= $taskStatuses['review'] ?? 0 ?>, <?= $taskStatuses['done'] ?? 0 ?>],
                backgroundColor: [chartColors.gray, chartColors.green, chartColors.blue, chartColors.purple],
                borderWidth: 0
            }]
        },
        options: { responsive: true, maintainAspectRatio: true, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { color: '#9498a8', padding: 14, usePointStyle: true } } } }
    });

    new Chart(document.getElementById('taskPriorityChart'), {
        type: 'bar',
        data: {
            labels: ['Low', 'Medium', 'High', 'Critical'],
            datasets: [{
                label: 'Tasks',
                data: [<?= $taskPriorities['low'] ?? 0 ?>, <?= $taskPriorities['medium'] ?? 0 ?>, <?= $taskPriorities['high'] ?? 0 ?>, <?= $taskPriorities['critical'] ?? 0 ?>],
                backgroundColor: [chartColors.gray, chartColors.yellow, chartColors.orange, '#d63031'],
                borderRadius: 6
            }]
        },
        options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false } }, scales: { y: { ticks: { color: '#6b6f82' }, grid: { color: '#2a2d3e' } }, x: { ticks: { color: '#6b6f82' }, grid: { display: false } } } }
    });

    new Chart(document.getElementById('teamWorkloadChart'), {
        type: 'bar',
        data: {
            labels: [<?= implode(',', array_map(fn($m) => "'" . sanitize($m['name']) . "'", $teamWorkload)) ?>],
            datasets: [
                { label: 'Completed', data: [<?= implode(',', array_column($teamWorkload, 'done')) ?>], backgroundColor: chartColors.green, borderRadius: 4 },
                { label: 'In Progress', data: [<?= implode(',', array_column($teamWorkload, 'active')) ?>], backgroundColor: chartColors.blue, borderRadius: 4 },
                { label: 'Remaining', data: [<?= implode(',', array_map(fn($m) => $m['total'] - $m['done'] - $m['active'], $teamWorkload)) ?>], backgroundColor: chartColors.gray, borderRadius: 4 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { labels: { color: '#9498a8', usePointStyle: true } } }, scales: { y: { stacked: true, ticks: { color: '#6b6f82' }, grid: { color: '#2a2d3e' } }, x: { stacked: true, ticks: { color: '#6b6f82' }, grid: { display: false } } } }
    });

    new Chart(document.getElementById('budgetChart'), {
        type: 'bar',
        data: {
            labels: [<?= implode(',', array_map(fn($p) => "'" . sanitize(substr($p['name'], 0, 15)) . "'", $projectBudgets)) ?>],
            datasets: [{
                label: 'Budget ($)',
                data: [<?= implode(',', array_column($projectBudgets, 'budget')) ?>],
                backgroundColor: [chartColors.purple, chartColors.blue, chartColors.green, chartColors.orange, chartColors.yellow, chartColors.gray],
                borderRadius: 6
            }]
        },
        options: { responsive: true, maintainAspectRatio: true, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { ticks: { color: '#6b6f82', callback: v => '$' + (v/1000) + 'k' }, grid: { color: '#2a2d3e' } }, y: { ticks: { color: '#6b6f82' }, grid: { display: false } } } }
    });

    new Chart(document.getElementById('timelineChart'), {
        type: 'line',
        data: {
            labels: [<?= implode(',', array_map(fn($m) => "'" . $m['month'] . "'", $monthlyProjects)) ?>],
            datasets: [{
                label: 'Projects Created',
                data: [<?= implode(',', array_column($monthlyProjects, 'cnt')) ?>],
                borderColor: chartColors.purple,
                backgroundColor: 'rgba(108, 92, 231, 0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: chartColors.purple
            }]
        },
        options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false } }, scales: { y: { ticks: { color: '#6b6f82', stepSize: 1 }, grid: { color: '#2a2d3e' } }, x: { ticks: { color: '#6b6f82' }, grid: { display: false } } } }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
