<?php
$pageTitle = 'Project Details';
require_once __DIR__ . '/includes/header.php';
requirePermission('projects.view');

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();

if (!$project) {
    setFlash('error', 'Project not found.');
    header('Location: projects.php');
    exit;
}

$tasks = $pdo->prepare("SELECT t.*, m.name as assignee_name FROM tasks t LEFT JOIN members m ON t.assigned_to = m.id WHERE t.project_id = ? ORDER BY 
    CASE t.status WHEN 'in_progress' THEN 0 WHEN 'review' THEN 1 WHEN 'todo' THEN 2 WHEN 'done' THEN 3 END,
    CASE t.priority WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 END");
$tasks->execute([$id]);
$tasks = $tasks->fetchAll();

$totalTasks = count($tasks);
$doneTasks = count(array_filter($tasks, fn($t) => $t['status'] === 'done'));
$progress = $totalTasks > 0 ? round(($doneTasks / $totalTasks) * 100) : 0;

$tasksByStatus = [
    'todo' => array_filter($tasks, fn($t) => $t['status'] === 'todo'),
    'in_progress' => array_filter($tasks, fn($t) => $t['status'] === 'in_progress'),
    'review' => array_filter($tasks, fn($t) => $t['status'] === 'review'),
    'done' => array_filter($tasks, fn($t) => $t['status'] === 'done'),
];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= sanitize($project['name']) ?></h1>
        <p class="page-subtitle"><?= $progress ?>% complete &middot; <?= $totalTasks ?> tasks</p>
    </div>
    <div class="d-flex gap-1">
        <a href="task_create.php?project_id=<?= $id ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Task</a>
        <a href="project_edit.php?id=<?= $id ?>" class="btn btn-secondary btn-sm"><i class="fas fa-pen"></i> Edit</a>
        <a href="projects.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent-light); color:var(--accent);">
            <i class="fas fa-list-check"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalTasks ?></div>
            <div class="stat-label">Total Tasks</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--success-light); color:var(--success);">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $doneTasks ?></div>
            <div class="stat-label">Completed</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--info-light); color:var(--info);">
            <i class="fas fa-spinner"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= count($tasksByStatus['in_progress']) ?></div>
            <div class="stat-label">In Progress</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(148,152,168,0.15); color:var(--text-secondary);">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= count($tasksByStatus['todo']) ?></div>
            <div class="stat-label">To Do</div>
        </div>
    </div>
</div>

<div class="d-flex gap-2" style="margin-bottom:28px; flex-wrap:wrap;">
    <div class="card" style="flex:1; min-width:300px;">
        <div class="card-header">
            <span class="card-title">Project Info</span>
        </div>
        <div style="display:grid; gap:14px;">
            <div class="d-flex" style="justify-content:space-between;">
                <span class="text-muted" style="font-size:13px;">Status</span>
                <span class="badge badge-<?= $project['status'] ?>"><?= ucfirst(str_replace('_', ' ', $project['status'])) ?></span>
            </div>
            <div class="d-flex" style="justify-content:space-between;">
                <span class="text-muted" style="font-size:13px;">Priority</span>
                <span class="badge badge-<?= $project['priority'] ?>"><?= ucfirst($project['priority']) ?></span>
            </div>
            <div class="d-flex" style="justify-content:space-between;">
                <span class="text-muted" style="font-size:13px;">Budget</span>
                <span style="font-size:13px;">$<?= number_format($project['budget'], 2) ?></span>
            </div>
            <div class="d-flex" style="justify-content:space-between;">
                <span class="text-muted" style="font-size:13px;">Start Date</span>
                <span style="font-size:13px;"><?= $project['start_date'] ? date('M j, Y', strtotime($project['start_date'])) : 'N/A' ?></span>
            </div>
            <div class="d-flex" style="justify-content:space-between;">
                <span class="text-muted" style="font-size:13px;">End Date</span>
                <span style="font-size:13px;"><?= $project['end_date'] ? date('M j, Y', strtotime($project['end_date'])) : 'N/A' ?></span>
            </div>
            <div>
                <span class="text-muted" style="font-size:13px; display:block; margin-bottom:6px;">Progress</span>
                <div class="d-flex align-center" style="gap:10px;">
                    <div class="progress-bar" style="flex:1;">
                        <div class="progress-fill <?= $progress == 100 ? 'success' : ($progress > 50 ? '' : 'warning') ?>" style="width:<?= $progress ?>%"></div>
                    </div>
                    <span style="font-size:13px; font-weight:600;"><?= $progress ?>%</span>
                </div>
            </div>
        </div>
        <?php if ($project['description']): ?>
        <div style="margin-top:16px; padding-top:16px; border-top:1px solid var(--border);">
            <span class="text-muted" style="font-size:13px; display:block; margin-bottom:8px;">Description</span>
            <p style="font-size:14px; color:var(--text-secondary);"><?= nl2br(sanitize($project['description'])) ?></p>
        </div>
        <?php endif; ?>
    </div>

    <div class="card" style="flex:2; min-width:500px;">
        <div class="card-header">
            <span class="card-title">Tasks (<?= $totalTasks ?>)</span>
            <a href="task_create.php?project_id=<?= $id ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Task</a>
        </div>

        <?php if (empty($tasks)): ?>
        <div class="empty-state" style="padding:30px;">
            <i class="fas fa-check-circle" style="font-size:32px;"></i>
            <h3>No tasks yet</h3>
            <p>Add the first task to this project.</p>
        </div>
        <?php else: ?>
        <div class="task-list">
            <?php foreach ($tasks as $t): ?>
            <div class="task-item">
                <div class="task-check <?= $t['status'] === 'done' ? 'checked' : '' ?>"></div>
                <div class="task-content">
                    <div class="task-title" style="<?= $t['status'] === 'done' ? 'text-decoration:line-through; opacity:0.6;' : '' ?>"><?= sanitize($t['title']) ?></div>
                    <div class="task-meta">
                        <span class="badge badge-<?= $t['status'] ?>" style="font-size:11px;"><?= ucfirst(str_replace('_', ' ', $t['status'])) ?></span>
                        <span class="badge badge-<?= $t['priority'] ?>" style="font-size:11px;"><?= ucfirst($t['priority']) ?></span>
                        <?php if ($t['assignee_name']): ?>
                        <span><i class="fas fa-user"></i> <?= sanitize($t['assignee_name']) ?></span>
                        <?php endif; ?>
                        <?php if ($t['due_date']): ?>
                        <span><i class="fas fa-calendar"></i> <?= date('M j', strtotime($t['due_date'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="task_edit.php?id=<?= $t['id'] ?>" class="btn-icon" title="Edit"><i class="fas fa-pen"></i></a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
