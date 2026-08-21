<?php
$pageTitle = 'Tasks';
require_once __DIR__ . '/includes/header.php';
requirePermission('tasks.view');

$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';
$projectFilter = $_GET['project'] ?? '';
$search = $_GET['search'] ?? '';

$where = "1=1";
$params = [];

if ($statusFilter) { $where .= " AND t.status = ?"; $params[] = $statusFilter; }
if ($priorityFilter) { $where .= " AND t.priority = ?"; $params[] = $priorityFilter; }
if ($projectFilter) { $where .= " AND t.project_id = ?"; $params[] = $projectFilter; }
if ($search) { $where .= " AND t.title LIKE ?"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("SELECT t.*, p.name as project_name, m.name as assignee_name 
    FROM tasks t 
    JOIN projects p ON t.project_id = p.id 
    LEFT JOIN members m ON t.assigned_to = m.id 
    WHERE $where 
    ORDER BY 
    CASE t.status WHEN 'in_progress' THEN 0 WHEN 'review' THEN 1 WHEN 'todo' THEN 2 WHEN 'done' THEN 3 END,
    CASE t.priority WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 END");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$projects = $pdo->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Tasks</h1>
        <p class="page-subtitle"><?= count($tasks) ?> tasks total</p>
    </div>
    <?php if (hasPermission('tasks.create')): ?>
    <a href="task_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Task</a>
    <?php endif; ?>
</div>

<div class="filters">
    <form method="GET" class="d-flex gap-1 align-center" style="flex-wrap:wrap; width:100%;">
        <div class="filter-group">
            <select name="status" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="todo" <?= $statusFilter === 'todo' ? 'selected' : '' ?>>To Do</option>
                <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="review" <?= $statusFilter === 'review' ? 'selected' : '' ?>>Review</option>
                <option value="done" <?= $statusFilter === 'done' ? 'selected' : '' ?>>Done</option>
            </select>
        </div>
        <div class="filter-group">
            <select name="priority" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Priority</option>
                <option value="low" <?= $priorityFilter === 'low' ? 'selected' : '' ?>>Low</option>
                <option value="medium" <?= $priorityFilter === 'medium' ? 'selected' : '' ?>>Medium</option>
                <option value="high" <?= $priorityFilter === 'high' ? 'selected' : '' ?>>High</option>
                <option value="critical" <?= $priorityFilter === 'critical' ? 'selected' : '' ?>>Critical</option>
            </select>
        </div>
        <div class="filter-group">
            <select name="project" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Projects</option>
                <?php foreach ($projects as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $projectFilter == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group" style="flex:1;">
            <input type="text" name="search" placeholder="Search tasks..." value="<?= sanitize($search) ?>" class="form-control" style="width:100%;">
        </div>
        <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search"></i></button>
        <?php if ($statusFilter || $priorityFilter || $projectFilter || $search): ?>
        <a href="tasks.php" class="btn btn-outline btn-sm"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($tasks)): ?>
<div class="empty-state">
    <i class="fas fa-check-circle"></i>
    <h3>No tasks found</h3>
    <p>Create your first task to get started.</p>
    <?php if (hasPermission('tasks.create')): ?>
    <a href="task_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Task</a>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="table-wrapper card">
    <table>
        <thead>
            <tr>
                <th>Task</th>
                <th>Project</th>
                <th>Assignee</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Due Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tasks as $t): ?>
            <tr>
                <td>
                    <a href="task_edit.php?id=<?= $t['id'] ?>" style="text-decoration:none; color:var(--text-primary); font-weight:500;">
                        <?= sanitize($t['title']) ?>
                    </a>
                </td>
                <td>
                    <a href="project_view.php?id=<?= $t['project_id'] ?>" style="color:var(--accent); text-decoration:none; font-size:13px;">
                        <?= sanitize($t['project_name']) ?>
                    </a>
                </td>
                <td class="text-muted" style="font-size:13px;"><?= $t['assignee_name'] ? sanitize($t['assignee_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
                <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst(str_replace('_', ' ', $t['status'])) ?></span></td>
                <td><span class="badge badge-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
                <td class="text-muted" style="font-size:13px;"><?= $t['due_date'] ? date('M j, Y', strtotime($t['due_date'])) : 'N/A' ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="task_edit.php?id=<?= $t['id'] ?>" class="btn-icon" title="Edit"><i class="fas fa-pen"></i></a>
                        <form method="POST" action="task_delete.php" style="display:inline;" onsubmit="return confirm('Delete this task?')">
                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                            <?= csrfField() ?>
                            <button type="submit" class="btn-icon danger" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
