<?php
$pageTitle = 'Sprint Details';
require_once __DIR__ . '/includes/header.php';
requirePermission('sprints.view');

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, p.name as project_name FROM sprints s JOIN projects p ON s.project_id = p.id WHERE s.id = ?");
$stmt->execute([$id]);
$sprint = $stmt->fetch();

if (!$sprint) {
    setFlash('error', 'Sprint not found.');
    header('Location: sprints.php');
    exit;
}

// Get sprint tasks
$stmt = $pdo->prepare("SELECT t.*, st.position, m.name as assignee_name, m.avatar_color as assignee_color,
    (SELECT GROUP_CONCAT(CONCAT(l.name, ':', l.color) SEPARATOR ',') FROM task_labels tl JOIN labels l ON tl.label_id = l.id WHERE tl.task_id = t.id) as labels
    FROM sprint_tasks st JOIN tasks t ON st.task_id = t.id LEFT JOIN members m ON t.assigned_to = m.id WHERE st.sprint_id = ? ORDER BY st.position ASC");
$stmt->execute([$id]);
$tasks = $stmt->fetchAll();

$totalTasks = count($tasks);
$completedTasks = count(array_filter($tasks, fn($t) => $t['status'] === 'done'));
$totalPoints = array_sum(array_column($tasks, 'story_points')) ?: $totalTasks;
$completedPoints = array_sum(array_column(array_filter($tasks, fn($t) => $t['status'] === 'done'), 'story_points')) ?: $completedTasks;
$progress = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

// Burndown data
$sprintDays = max(1, (strtotime($sprint['end_date']) - strtotime($sprint['start_date'])) / 86400);
$startDate = new DateTime($sprint['start_date']);
$endDate = new DateTime($sprint['end_date']);
$interval = DateInterval::createFromDateString('1 day');
$period = new DatePeriod($startDate, $interval, $endDate);

$idealBurndown = [];
$remainingTasks = [];
$dayIndex = 0;
$remaining = $totalPoints;

$completedQuery = $pdo->prepare("SELECT DATE(COALESCE(t.completed_at, t.created_at)) as day, COUNT(*) as cnt FROM sprint_tasks st JOIN tasks t ON st.task_id = t.id WHERE st.sprint_id = ? AND t.status = 'done' GROUP BY DATE(COALESCE(t.completed_at, t.created_at))");
$completedQuery->execute([$id]);
$completedData = $completedQuery->fetchAll(PDO::FETCH_KEY_PAIR);

foreach ($period as $day) {
    $dayStr = $day->format('Y-m-d');
    $ideal = max(0, $totalPoints - ($totalPoints / $sprintDays) * $dayIndex);
    $idealBurndown[] = round($ideal, 1);
    if (isset($completedData[$dayStr])) $remaining -= $completedData[$dayStr];
    $remainingTasks[] = max(0, $remaining);
    $dayIndex++;
}
$idealBurndown[] = 0;
$remainingTasks[] = max(0, $remaining);

// Get all tasks for adding to sprint
$allTasks = $pdo->prepare("SELECT t.id, t.title, t.priority, t.story_points FROM tasks t WHERE t.project_id = ? AND t.id NOT IN (SELECT task_id FROM sprint_tasks WHERE sprint_id = ?) ORDER BY t.created_at DESC");
$allTasks->execute([$sprint['project_id'], $id]);
$availableTasks = $allTasks->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-running"></i> <?= sanitize($sprint['name']) ?></h1>
        <p class="page-subtitle"><?= sanitize($sprint['project_name']) ?> • <?= $sprint['start_date'] ?> → <?= $sprint['end_date'] ?></p>
    </div>
    <div class="d-flex gap-1">
        <a href="sprints.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
        <?php if ($sprint['status'] === 'planning'): ?>
        <button onclick="startSprint()" class="btn btn-primary btn-sm"><i class="fas fa-play"></i> Start Sprint</button>
        <?php elseif ($sprint['status'] === 'active'): ?>
        <button onclick="endSprint()" class="btn btn-secondary btn-sm"><i class="fas fa-stop"></i> End Sprint</button>
        <?php endif; ?>
    </div>
</div>

<!-- Sprint Goal -->
<?php if ($sprint['goal']): ?>
<div class="card" style="margin-bottom:24px;">
    <div style="padding:16px;">
        <span style="font-size:12px; color:var(--text-muted); text-transform:uppercase; font-weight:600;">Sprint Goal</span>
        <p style="color:var(--text-primary); margin-top:4px;"><?= sanitize($sprint['goal']) ?></p>
    </div>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-value"><?= $totalPoints ?></div>
        <div class="stat-label">Story Points</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:var(--success);"><?= $completedPoints ?>/<?= $totalPoints ?></div>
        <div class="stat-label">Points Completed</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $progress ?>%</div>
        <div class="stat-label">Progress</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color:<?= $sprint['status'] === 'active' ? 'var(--success)' : ($sprint['status'] === 'completed' ? 'var(--accent)' : 'var(--warning)') ?>;"><?= ucfirst($sprint['status']) ?></div>
        <div class="stat-label">Status</div>
    </div>
</div>

<!-- Burndown Chart -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-chart-line"></i> Burndown Chart</span>
    </div>
    <div style="padding:20px;">
        <canvas id="burndownChart" height="100"></canvas>
    </div>
</div>

<!-- Sprint Tasks -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-tasks"></i> Sprint Tasks (<?= $totalTasks ?>)</span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Status</th>
                    <th>Priority</th>
                    <th>Points</th>
                    <th>Assignee</th>
                    <th>Labels</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tasks as $task): ?>
                <tr>
                    <td>
                        <a href="task_edit.php?id=<?= $task['id'] ?>" style="color:var(--text-primary); text-decoration:none; font-weight:500;">
                            <span style="color:var(--text-muted);">#<?= $task['id'] ?></span> <?= sanitize($task['title']) ?>
                        </a>
                    </td>
                    <td><span class="badge badge-<?= $task['status'] ?>"><?= ucfirst(str_replace('_', ' ', $task['status'])) ?></span></td>
                    <td><span class="badge badge-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span></td>
                    <td><?= $task['story_points'] ?: '-' ?></td>
                    <td>
                        <?php if ($task['assignee_name']): ?>
                        <span style="display:flex; align-items:center; gap:6px;">
                            <span style="width:22px; height:22px; border-radius:50%; background:<?= sanitize($task['assignee_color'] ?? '#6c5ce7') ?>; color:white; display:flex; align-items:center; justify-content:center; font-size:9px; font-weight:600;"><?= strtoupper(substr($task['assignee_name'], 0, 2)) ?></span>
                            <?= sanitize($task['assignee_name']) ?>
                        </span>
                        <?php else: ?>
                        <span style="color:var(--text-muted);">Unassigned</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($task['labels']): foreach (explode(',', $task['labels']) as $label): 
                            $parts = explode(':', $label); ?>
                        <span style="background:<?= $parts[1] ?? '#6c5ce7' ?>; color:white; padding:2px 8px; border-radius:10px; font-size:11px; margin-right:4px;"><?= sanitize($parts[0] ?? '') ?></span>
                        <?php endforeach; endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tasks)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:30px;">No tasks in this sprint yet</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Tasks to Sprint -->
<?php if ($sprint['status'] === 'planning' && !empty($availableTasks)): ?>
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-plus"></i> Add Tasks from Backlog</span>
    </div>
    <div style="padding:16px;">
        <?php foreach ($availableTasks as $task): ?>
        <div style="display:flex; align-items:center; gap:10px; padding:8px 12px; background:var(--bg-input); border-radius:var(--radius-sm); margin-bottom:6px; border:1px solid var(--border);">
            <span class="priority-dot" style="background:<?= $task['priority'] === 'critical' ? '#e74c3c' : ($task['priority'] === 'high' ? '#e67e22' : ($task['priority'] === 'medium' ? '#0984e3' : '#6b6f82')) ?>;"></span>
            <span style="font-size:11px; color:var(--text-muted);">#<?= $task['id'] ?></span>
            <span style="flex:1; font-size:13px; font-weight:500;"><?= sanitize($task['title']) ?></span>
            <?php if ($task['story_points']): ?>
            <span style="background:var(--accent); color:white; padding:1px 6px; border-radius:8px; font-size:10px; font-weight:600;"><?= $task['story_points'] ?> SP</span>
            <?php endif; ?>
            <button onclick="addToSprint(<?= $task['id'] ?>, <?= $id ?>)" class="btn btn-sm btn-outline"><i class="fas fa-plus"></i></button>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('burndownChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_map(fn($i) => 'Day ' . ($i + 1), range(0, count($idealBurndown) - 1))) ?>,
                datasets: [
                    { label: 'Ideal', data: <?= json_encode($idealBurndown) ?>, borderColor: '#6b6f82', borderDash: [5, 5], borderWidth: 2, fill: false, pointRadius: 0 },
                    { label: 'Remaining', data: <?= json_encode($remainingTasks) ?>, borderColor: '#6c5ce7', backgroundColor: 'rgba(108,92,231,0.1)', borderWidth: 2, fill: true, tension: 0.3, pointRadius: 3, pointBackgroundColor: '#6c5ce7' }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: true,
                scales: { y: { beginAtZero: true, title: { display: true, text: 'Story Points', color: '#94a3b8' }, ticks: { color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.1)' } }, x: { ticks: { color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.1)' } } },
                plugins: { legend: { labels: { color: '#94a3b8', usePointStyle: true } } }
            }
        });
    }
});

function addToSprint(taskId, sprintId) {
    const fd = new FormData();
    fd.append('action', 'add_to_sprint');
    fd.append('task_id', taskId);
    fd.append('sprint_id', sprintId);
    fd.append('csrf_token', '<?= generateCsrfToken() ?>');
    fetch('api/sprints.php', { method: 'POST', body: fd }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.error); });
}

function startSprint() {
    if (!confirm('Start this sprint?')) return;
    const fd = new FormData();
    fd.append('action', 'start_sprint');
    fd.append('sprint_id', <?= $id ?>);
    fd.append('csrf_token', '<?= generateCsrfToken() ?>');
    fetch('api/sprints.php', { method: 'POST', body: fd }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.error); });
}

function endSprint() {
    if (!confirm('End this sprint? Incomplete tasks will be moved back to backlog.')) return;
    const fd = new FormData();
    fd.append('action', 'end_sprint');
    fd.append('sprint_id', <?= $id ?>);
    fd.append('csrf_token', '<?= generateCsrfToken() ?>');
    fetch('api/sprints.php', { method: 'POST', body: fd }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.error); });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
