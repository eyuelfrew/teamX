<?php
$pageTitle = 'Sprints';
require_once __DIR__ . '/includes/header.php';
requirePermission('sprints.view');

$userId = $_SESSION['user_id'];
$projectId = intval($_GET['project_id'] ?? 0);

// Get all projects for filter
$projects = $pdo->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();

// Get active sprint
$sprintQuery = "SELECT s.*, p.name as project_name FROM sprints s JOIN projects p ON s.project_id = p.id WHERE s.status = 'active'";
$params = [];
if ($projectId) {
    $sprintQuery .= " AND s.project_id = ?";
    $params[] = $projectId;
}
$sprintQuery .= " ORDER BY s.end_date ASC LIMIT 1";
$stmt = $pdo->prepare($sprintQuery);
$stmt->execute($params);
$activeSprint = $stmt->fetch();

// Get all sprints for the dropdown
$allSprints = $pdo->query("SELECT s.*, p.name as project_name, (SELECT COUNT(*) FROM sprint_tasks st WHERE st.sprint_id = s.id) as task_count FROM sprints s JOIN projects p ON s.project_id = p.id ORDER BY s.start_date DESC")->fetchAll();

// Get tasks for active sprint
$sprintTasks = [];
$sprintBurndown = [];
$allTasks = [];
$depCounts = [];
if ($activeSprint) {
    // Pre-fetch all dependency counts for sprint tasks in a single query
    $depStmt = $pdo->prepare("SELECT 
        st.task_id,
        (SELECT COUNT(*) FROM task_dependencies td 
         JOIN tasks dt ON td.depends_on_id = dt.id 
         WHERE td.task_id = st.task_id AND dt.status != 'done') as incomplete_deps,
        (SELECT COUNT(*) FROM task_dependencies td 
         WHERE td.task_id = st.task_id) as total_deps
        FROM sprint_tasks st 
        WHERE st.sprint_id = ?");
    $depStmt->execute([$activeSprint['id']]);
    while ($depRow = $depStmt->fetch()) {
        $depCounts[$depRow['task_id']] = $depRow;
    }
    
    // Main query without correlated subqueries for dependency counts
    $stmt = $pdo->prepare("SELECT t.*, st.position, 
        (SELECT GROUP_CONCAT(CONCAT(l.name, ':', l.color) SEPARATOR ',') FROM task_labels tl JOIN labels l ON tl.label_id = l.id WHERE tl.task_id = t.id) as labels,
        m.name as assignee_name, m.avatar_color as assignee_color
        FROM sprint_tasks st 
        JOIN tasks t ON st.task_id = t.id 
        LEFT JOIN members m ON t.assigned_to = m.id
        WHERE st.sprint_id = ? 
        ORDER BY st.position ASC");
    $stmt->execute([$activeSprint['id']]);
    $allTasks = $stmt->fetchAll();
    
    // Merge dependency counts into task data
    foreach ($allTasks as &$task) {
        $task['incomplete_deps'] = $depCounts[$task['id']]['incomplete_deps'] ?? 0;
        $task['total_deps'] = $depCounts[$task['id']]['total_deps'] ?? 0;
    }
    unset($task);
    
    foreach ($allTasks as $task) {
        $sprintTasks[$task['status']][] = $task;
    }
    
    // Get burndown data
    $totalPoints = $pdo->prepare("SELECT COALESCE(SUM(t.story_points), COUNT(*)) FROM sprint_tasks st JOIN tasks t ON st.task_id = t.id WHERE st.sprint_id = ?");
    $totalPoints->execute([$activeSprint['id']]);
    $totalPoints = $totalPoints->fetchColumn();
    
    // Ideal burndown (linear from total to 0)
    $sprintDays = max(1, (strtotime($activeSprint['end_date']) - strtotime($activeSprint['start_date'])) / 86400);
    $idealBurndown = [];
    $remainingTasks = [];
    
    // Get completed tasks per day
    $completedQuery = $pdo->prepare("SELECT DATE(COALESCE(t.completed_at, t.created_at)) as day, COUNT(*) as completed FROM sprint_tasks st JOIN tasks t ON st.task_id = t.id WHERE st.sprint_id = ? AND t.status = 'done' GROUP BY DATE(COALESCE(t.completed_at, t.created_at)) ORDER BY day");
    $completedQuery->execute([$activeSprint['id']]);
    $completedData = $completedQuery->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $startDate = new DateTime($activeSprint['start_date']);
    $endDate = new DateTime($activeSprint['end_date']);
    $today = new DateTime();
    $interval = DateInterval::createFromDateString('1 day');
    $period = new DatePeriod($startDate, $interval, $endDate);
    
    $remaining = $totalPoints;
    $dayIndex = 0;
    foreach ($period as $day) {
        $dayStr = $day->format('Y-m-d');
        $ideal = max(0, $totalPoints - ($totalPoints / $sprintDays) * $dayIndex);
        $idealBurndown[] = round($ideal, 1);
        
        if (isset($completedData[$dayStr])) {
            $remaining -= $completedData[$dayStr];
        }
        $remainingTasks[] = max(0, $remaining);
        $dayIndex++;
    }
    // Add end date
    $idealBurndown[] = 0;
    $remainingTasks[] = max(0, $remaining);
}

// Get backlog tasks (tasks not in any active sprint for the selected project)
$backlogQuery = "SELECT t.*, m.name as assignee_name, m.avatar_color as assignee_color,
    (SELECT GROUP_CONCAT(CONCAT(l.name, ':', l.color) SEPARATOR ',') FROM task_labels tl JOIN labels l ON tl.label_id = l.id WHERE tl.task_id = t.id) as labels
    FROM tasks t 
    LEFT JOIN members m ON t.assigned_to = m.id
    WHERE t.id NOT IN (SELECT task_id FROM sprint_tasks WHERE sprint_id = ?)";
$backlogParams = [$activeSprint['id'] ?? 0];

if ($projectId) {
    $backlogQuery .= " AND t.project_id = ?";
    $backlogParams[] = $projectId;
}
$backlogQuery .= " ORDER BY FIELD(t.priority, 'critical', 'high', 'medium', 'low'), t.created_at DESC";
$backlogStmt = $pdo->prepare($backlogQuery);
$backlogStmt->execute($backlogParams);
$backlogTasks = $backlogStmt->fetchAll();
?>

<style>
.sprint-board { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
.sprint-column { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); min-height: 400px; }
.sprint-column-header { padding: 12px 16px; border-bottom: 1px solid var(--border); font-weight: 600; font-size: 13px; display: flex; align-items: center; justify-content: space-between; }
.sprint-column-body { padding: 12px; min-height: 300px; }
.task-card { background: var(--bg-input); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 12px; margin-bottom: 8px; cursor: grab; transition: var(--transition); }
.task-card:hover { border-color: var(--accent); transform: translateY(-1px); }
.task-card.dragging { opacity: 0.5; }
.task-card.drag-over { border-color: var(--accent); background: rgba(108, 92, 231, 0.1); }
.backlog-task { padding: 10px 14px; background: var(--bg-input); border: 1px solid var(--border); border-radius: var(--radius-sm); margin-bottom: 6px; cursor: grab; display: flex; align-items: center; gap: 10px; transition: var(--transition); }
.backlog-task:hover { border-color: var(--accent); }
.label-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.priority-dot { width: 6px; height: 6px; border-radius: 50%; }
.sprint-stat { text-align: center; padding: 16px; background: var(--bg-input); border-radius: var(--radius-sm); border: 1px solid var(--border); }
.sprint-stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary); }
.sprint-stat-label { font-size: 12px; color: var(--text-muted); margin-top: 4px; }
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
@media (max-width: 1024px) { .sprint-board { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px) { .sprint-board { grid-template-columns: 1fr; } }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-running"></i> Sprints</h1>
        <p class="page-subtitle"><?= $activeSprint ? sanitize($activeSprint['name']) . ' — ' . sanitize($activeSprint['project_name']) : 'No active sprint' ?></p>
    </div>
    <div class="d-flex gap-1">
        <select onchange="window.location='sprints.php?project_id='+this.value" class="form-control" style="width:200px;">
            <option value="">All Projects</option>
            <?php foreach ($projects as $p): ?>
            <option value="<?= $p['id'] ?>" <?= $projectId == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($activeSprint): ?>
            <a href="sprint_view.php?id=<?= $activeSprint['id'] ?>" class="btn btn-outline btn-sm"><i class="fas fa-chart-line"></i> Sprint Details</a>
        <?php endif; ?>
        <a href="sprint_create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Sprint</a>
    </div>
</div>

<?php if ($activeSprint): ?>
<?php
// Count blocked tasks
$blockedCount = 0;
if (!empty($allTasks)) {
    foreach ($allTasks as $t) {
        if (($t['incomplete_deps'] ?? 0) > 0 && $t['status'] !== 'done') $blockedCount++;
    }
}
?>
<!-- Sprint Stats -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="sprint-stat">
        <div class="sprint-stat-value" style="color:var(--accent);"><?= $totalPoints ?? 0 ?></div>
        <div class="sprint-stat-label">Total Story Points</div>
    </div>
    <div class="sprint-stat">
        <div class="sprint-stat-value" style="color:var(--success);"><?= count($sprintTasks['done'] ?? []) ?></div>
        <div class="sprint-stat-label">Completed</div>
    </div>
    <div class="sprint-stat">
        <div class="sprint-stat-value" style="color:var(--info);"><?= count($sprintTasks['in_progress'] ?? []) ?></div>
        <div class="sprint-stat-label">In Progress</div>
    </div>
    <div class="sprint-stat">
        <div class="sprint-stat-value" style="color:var(--warning);"><?= count($sprintTasks['todo'] ?? []) + count($sprintTasks['review'] ?? []) ?></div>
        <div class="sprint-stat-label">Remaining</div>
    </div>
    <div class="sprint-stat">
        <div class="sprint-stat-value" style="color:var(--danger);"><?= $blockedCount ?></div>
        <div class="sprint-stat-label">Blocked</div>
    </div>
</div>

<!-- Task Filters -->
<div class="card" style="margin-bottom:24px;" role="region" aria-label="Task filters">
    <div style="padding:12px 16px;">
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
            <span id="filtersHeading" style="font-size:12px; color:var(--text-muted); font-weight:500;"><i class="fas fa-filter"></i> Filters:</span>
            
            <select id="filterAssignee" onchange="applyFilters()" class="form-control" style="width:150px; height:32px; font-size:12px;" aria-labelledby="assigneeLabel">
                <option value="">All Assignees</option>
                <?php 
                $assignees = [];
                if (!empty($allTasks)) {
                    foreach ($allTasks as $t) {
                        if ($t['assignee_name'] && !isset($assignees[$t['assigned_to']])) {
                            $assignees[$t['assigned_to']] = $t['assignee_name'];
                        }
                    }
                }
                foreach ($assignees as $id => $name): ?>
                <option value="<?= sanitize($name) ?>"><?= sanitize($name) ?></option>
                <?php endforeach; ?>
            </select>
            
            <select id="filterPriority" onchange="applyFilters()" class="form-control" style="width:130px; height:32px; font-size:12px;" aria-labelledby="priorityLabel">
                <option value="">All Priorities</option>
                <option value="critical">🔴 Critical</option>
                <option value="high">🟠 High</option>
                <option value="medium">🔵 Medium</option>
                <option value="low">⚪ Low</option>
            </select>
            
            <select id="filterLabelSelect" onchange="applyFilters()" class="form-control" style="width:130px; height:32px; font-size:12px;" aria-labelledby="labelFilterLabel">
                <option value="">All Labels</option>
                <?php 
                $allLabels = [];
                if (!empty($allTasks)) {
                    foreach ($allTasks as $t) {
                        if ($t['labels']) {
                            foreach (explode(',', $t['labels']) as $label) {
                                $parts = explode(':', $label);
                                $labelName = $parts[0] ?? '';
                                $labelColor = $parts[1] ?? '#6c5ce7';
                                if ($labelName && !isset($allLabels[$labelName])) {
                                    $allLabels[$labelName] = $labelColor;
                                }
                            }
                        }
                    }
                }
                foreach ($allLabels as $name => $color): ?>
                <option value="<?= sanitize($name) ?>"><?= sanitize($name) ?></option>
                <?php endforeach; ?>
            </select>
            
            <select id="filterBlocked" onchange="applyFilters()" class="form-control" style="width:130px; height:32px; font-size:12px;" aria-labelledby="blockedLabel">
                <option value="">All Tasks</option>
                <option value="blocked">Blocked Only</option>
                <option value="unblocked">Unblocked Only</option>
            </select>
            
            <button onclick="clearFilters()" class="btn btn-sm btn-outline" style="height:32px; font-size:12px;" aria-label="Clear all filters">
                <i class="fas fa-times"></i> Clear
            </button>
            
            <span id="filterCount" style="font-size:11px; color:var(--text-muted); margin-left:auto;" aria-live="polite"></span>
            
            <!-- Hidden labels for screen readers -->
            <span id="assigneeLabel" class="sr-only">Filter by assignee</span>
            <span id="priorityLabel" class="sr-only">Filter by priority</span>
            <span id="labelFilterLabel" class="sr-only">Filter by label</span>
            <span id="blockedLabel" class="sr-only">Filter by blocked status</span>
        </div>
    </div>
</div>

<!-- Sprint Board -->
<div class="sprint-board">
    <?php
    $columns = [
        'todo' => ['name' => 'To Do', 'icon' => 'fa-list', 'color' => 'var(--text-muted)'],
        'in_progress' => ['name' => 'In Progress', 'icon' => 'fa-spinner', 'color' => 'var(--info)'],
        'review' => ['name' => 'Review', 'icon' => 'fa-eye', 'color' => 'var(--warning)'],
        'done' => ['name' => 'Done', 'icon' => 'fa-check-circle', 'color' => 'var(--success)']
    ];
    foreach ($columns as $status => $col): ?>
    <div class="sprint-column">
        <div class="sprint-column-header">
            <span><i class="fas <?= $col['icon'] ?>" style="color:<?= $col['color'] ?>;"></i> <?= $col['name'] ?></span>
            <span style="background:var(--bg-input); padding:2px 8px; border-radius:10px; font-size:11px; color:var(--text-muted);"><?= count($sprintTasks[$status] ?? []) ?></span>
        </div>
        <div class="sprint-column-body" data-status="<?= $status ?>" ondragover="event.preventDefault(); this.classList.add('drag-over');" ondragleave="this.classList.remove('drag-over');" ondrop="dropTask(event, '<?= $status ?>')">
            <?php foreach ($sprintTasks[$status] ?? [] as $task): 
                $isBlocked = ($task['incomplete_deps'] ?? 0) > 0 && $status !== 'done'; ?>
            <div class="task-card" style="<?= $isBlocked ? 'border-left:3px solid var(--danger); background:rgba(231,76,60,0.05);' : '' ?>" draggable="true" ondragstart="dragTask(event, <?= $task['id'] ?>)" ondragend="this.classList.remove('dragging')" data-assignee="<?= sanitize($task['assignee_name'] ?? '') ?>" data-priority="<?= $task['priority'] ?>" data-labels="<?= sanitize($task['labels'] ?? '') ?>" data-blocked="<?= $isBlocked ? 'true' : 'false' ?>">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:6px;">
                    <span style="font-size:11px; color:var(--text-muted);">#<?= $task['id'] ?></span>
                    <div style="display:flex; align-items:center; gap:4px;">
                        <?php if ($isBlocked): ?>
                        <i class="fas fa-ban" style="font-size:10px; color:var(--danger);" title="Blocked by incomplete dependencies"></i>
                        <?php endif; ?>
                        <?php if (($task['total_deps'] ?? 0) > 0): ?>
                        <i class="fas fa-link" style="font-size:10px; color:var(--text-muted);" title="<?= $task['total_deps'] ?> dependenc<?= $task['total_deps'] == 1 ? 'y' : 'ies' ?>"></i>
                        <?php endif; ?>
                        <span class="priority-dot" style="background:<?= $task['priority'] === 'critical' ? '#e74c3c' : ($task['priority'] === 'high' ? '#e67e22' : ($task['priority'] === 'medium' ? '#0984e3' : '#6b6f82')) ?>;"></span>
                    </div>
                </div>
                <div style="font-size:13px; font-weight:500; color:var(--text-primary); margin-bottom:6px;"><?= sanitize($task['title']) ?></div>
                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                    <?php if ($task['story_points']): ?>
                    <span style="background:var(--accent); color:white; padding:1px 6px; border-radius:8px; font-size:10px; font-weight:600;"><?= $task['story_points'] ?> SP</span>
                    <?php endif; ?>
                    <?php if ($task['labels']): foreach (explode(',', $task['labels']) as $label): 
                        $parts = explode(':', $label); ?>
                    <span class="label-dot" style="background:<?= $parts[1] ?? '#6c5ce7' ?>;" title="<?= sanitize($parts[0] ?? '') ?>"></span>
                    <?php endforeach; endif; ?>
                    <?php if ($task['assignee_name']): ?>
                    <span style="margin-left:auto; width:22px; height:22px; border-radius:50%; background:<?= sanitize($task['assignee_color'] ?? '#6c5ce7') ?>; color:white; display:flex; align-items:center; justify-content:center; font-size:9px; font-weight:600;" title="<?= sanitize($task['assignee_name']) ?>"><?= strtoupper(substr($task['assignee_name'], 0, 2)) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Burndown Chart -->
<?php if (!empty($idealBurndown)): ?>
<div class="card" style="margin-top:24px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-chart-line"></i> Burndown Chart</span>
    </div>
    <div style="padding:20px;">
        <canvas id="burndownChart" height="100"></canvas>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('burndownChart');
    if (ctx) {
        const labels = <?= json_encode(array_map(function($i) { return 'Day ' . ($i + 1); }, range(0, count($idealBurndown) - 1))) ?>;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Ideal',
                        data: <?= json_encode($idealBurndown) ?>,
                        borderColor: '#6b6f82',
                        borderDash: [5, 5],
                        borderWidth: 2,
                        fill: false,
                        pointRadius: 0
                    },
                    {
                        label: 'Remaining',
                        data: <?= json_encode($remainingTasks) ?>,
                        borderColor: '#6c5ce7',
                        backgroundColor: 'rgba(108, 92, 231, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 3,
                        pointBackgroundColor: '#6c5ce7'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Story Points', color: '#94a3b8' },
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(148, 163, 184, 0.1)' }
                    },
                    x: {
                        ticks: { color: '#94a3b8' },
                        grid: { color: 'rgba(148, 163, 184, 0.1)' }
                    }
                },
                plugins: {
                    legend: { labels: { color: '#94a3b8', usePointStyle: true } }
                }
            }
        });
    }
});
</script>
<?php endif; ?>

<?php else: ?>
<!-- No Active Sprint -->
<div class="card" style="max-width:600px; margin:40px auto; text-align:center; padding:40px;">
    <i class="fas fa-running" style="font-size:48px; color:var(--text-muted); margin-bottom:16px;"></i>
    <h3 style="font-size:18px; font-weight:600; margin-bottom:8px;">No Active Sprint</h3>
    <p style="color:var(--text-secondary); margin-bottom:20px;">Create a new sprint or start an existing one to begin tracking your work.</p>
    <a href="sprint_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create Sprint</a>
</div>
<?php endif; ?>

<!-- Backlog -->
<div class="card" style="margin-top:24px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-list-ul"></i> Backlog (<?= count($backlogTasks) ?>)</span>
    </div>
    <div style="padding:12px;" id="backlogList">
        <?php foreach ($backlogTasks as $task): ?>
        <div class="backlog-task" draggable="true" ondragstart="dragTask(event, <?= $task['id'] ?>)">
            <span class="priority-dot" style="background:<?= $task['priority'] === 'critical' ? '#e74c3c' : ($task['priority'] === 'high' ? '#e67e22' : ($task['priority'] === 'medium' ? '#0984e3' : '#6b6f82')) ?>;"></span>
            <span style="font-size:11px; color:var(--text-muted);">#<?= $task['id'] ?></span>
            <span style="font-size:13px; font-weight:500; flex:1;"><?= sanitize($task['title']) ?></span>
            <?php if ($task['story_points']): ?>
            <span style="background:var(--accent); color:white; padding:1px 6px; border-radius:8px; font-size:10px; font-weight:600;"><?= $task['story_points'] ?> SP</span>
            <?php endif; ?>
            <?php if ($task['assignee_name']): ?>
            <span style="width:22px; height:22px; border-radius:50%; background:<?= sanitize($task['assignee_color'] ?? '#6c5ce7') ?>; color:white; display:flex; align-items:center; justify-content:center; font-size:9px; font-weight:600;"><?= strtoupper(substr($task['assignee_name'], 0, 2)) ?></span>
            <?php endif; ?>
            <?php if ($activeSprint): ?>
            <button onclick="addToSprint(<?= $task['id'] ?>, <?= $activeSprint['id'] ?>)" class="btn btn-sm btn-outline" title="Add to sprint">
                <i class="fas fa-plus"></i>
            </button>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if (empty($backlogTasks)): ?>
        <p style="text-align:center; color:var(--text-muted); padding:20px;">No tasks in backlog</p>
        <?php endif; ?>
    </div>
</div>

<script>
let draggedTaskId = null;
let clickTimer = null;

function applyFilters() {
    const assignee = document.getElementById('filterAssignee').value.toLowerCase();
    const priority = document.getElementById('filterPriority').value.toLowerCase();
    const label = document.getElementById('filterLabelSelect').value.toLowerCase();
    const blocked = document.getElementById('filterBlocked').value;
    
    // Persist filters to URL parameters
    const url = new URL(window.location);
    if (assignee) url.searchParams.set('filter_assignee', assignee);
    else url.searchParams.delete('filter_assignee');
    if (priority) url.searchParams.set('filter_priority', priority);
    else url.searchParams.delete('filter_priority');
    if (label) url.searchParams.set('filter_label', label);
    else url.searchParams.delete('filter_label');
    if (blocked) url.searchParams.set('filter_blocked', blocked);
    else url.searchParams.delete('filter_blocked');
    history.replaceState({}, '', url);
    
    const cards = document.querySelectorAll('.task-card[data-priority]');
    let visibleCount = 0;
    let totalFiltered = 0;
    
    cards.forEach(card => {
        const cardAssignee = (card.dataset.assignee || '').toLowerCase();
        const cardPriority = (card.dataset.priority || '').toLowerCase();
        const cardLabels = (card.dataset.labels || '').toLowerCase();
        const cardBlocked = card.dataset.blocked === 'true';
        
        let show = true;
        
        if (assignee && cardAssignee !== assignee) show = false;
        if (priority && cardPriority !== priority) show = false;
        if (label && !cardLabels.includes(label)) show = false;
        if (blocked === 'blocked' && !cardBlocked) show = false;
        if (blocked === 'unblocked' && cardBlocked) show = false;
        
        card.style.display = show ? '' : 'none';
        if (show) visibleCount++;
        totalFiltered++;
    });
    
    // Update filter count
    const filterCount = document.getElementById('filterCount');
    if (filterCount) {
        if (assignee || priority || label || blocked) {
            filterCount.textContent = `${visibleCount} of ${totalFiltered} tasks shown`;
        } else {
            filterCount.textContent = '';
        }
    }
    
    // Update column counts
    updateColumnCounts();
}

function clearFilters() {
    document.getElementById('filterAssignee').value = '';
    document.getElementById('filterPriority').value = '';
    document.getElementById('filterLabelSelect').value = '';
    document.getElementById('filterBlocked').value = '';
    // Clear URL parameters
    const url = new URL(window.location);
    url.searchParams.delete('filter_assignee');
    url.searchParams.delete('filter_priority');
    url.searchParams.delete('filter_label');
    url.searchParams.delete('filter_blocked');
    history.replaceState({}, '', url);
    applyFilters();
}

// Restore filters from URL parameters on page load
document.addEventListener('DOMContentLoaded', function() {
    const url = new URL(window.location);
    const savedAssignee = url.searchParams.get('filter_assignee') || '';
    const savedPriority = url.searchParams.get('filter_priority') || '';
    const savedLabel = url.searchParams.get('filter_label') || '';
    const savedBlocked = url.searchParams.get('filter_blocked') || '';
    
    if (savedAssignee) document.getElementById('filterAssignee').value = savedAssignee;
    if (savedPriority) document.getElementById('filterPriority').value = savedPriority;
    if (savedLabel) document.getElementById('filterLabelSelect').value = savedLabel;
    if (savedBlocked) document.getElementById('filterBlocked').value = savedBlocked;
    
    // Apply filters if any were restored
    if (savedAssignee || savedPriority || savedLabel || savedBlocked) {
        applyFilters();
    }
});

// Keyboard shortcut: Escape to clear filters
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const filtersActive = document.getElementById('filterAssignee').value ||
                              document.getElementById('filterPriority').value ||
                              document.getElementById('filterLabelSelect').value ||
                              document.getElementById('filterBlocked').value;
        if (filtersActive) {
            clearFilters();
            // Remove any existing announcement before creating a new one
            const existing = document.querySelector('.filter-announcement');
            if (existing) existing.remove();
            // Announce to screen readers
            const announcement = document.createElement('div');
            announcement.setAttribute('role', 'status');
            announcement.setAttribute('aria-live', 'polite');
            announcement.className = 'sr-only filter-announcement';
            announcement.textContent = 'All filters cleared';
            document.body.appendChild(announcement);
            setTimeout(() => announcement.remove(), 1000);
        }
    }
});

function updateColumnCounts() {
    const columns = document.querySelectorAll('.sprint-column');
    columns.forEach(col => {
        const cards = col.querySelectorAll('.task-card[data-priority]');
        let visible = 0;
        cards.forEach(card => {
            if (card.style.display !== 'none') visible++;
        });
        const countBadge = col.querySelector('.sprint-column-header span:last-child');
        if (countBadge) countBadge.textContent = visible;
    });
}

function dragTask(e, taskId) {
    draggedTaskId = taskId;
    e.target.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
}

function dropTask(e, status) {
    e.preventDefault();
    e.currentTarget.classList.remove('drag-over');
    if (!draggedTaskId) return;
    
    const formData = new FormData();
    formData.append('action', 'move_task');
    formData.append('task_id', draggedTaskId);
    formData.append('status', status);
    formData.append('csrf_token', '<?= generateCsrfToken() ?>');
    
    fetch('api/sprints.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else alert(data.error || 'Failed to move task');
        });
}

function addToSprint(taskId, sprintId) {
    const formData = new FormData();
    formData.append('action', 'add_to_sprint');
    formData.append('task_id', taskId);
    formData.append('sprint_id', sprintId);
    formData.append('csrf_token', '<?= generateCsrfToken() ?>');
    
    fetch('api/sprints.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else alert(data.error || 'Failed to add to sprint');
        });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
