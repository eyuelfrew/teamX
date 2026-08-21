<?php
$pageTitle = 'Projects';
require_once __DIR__ . '/includes/header.php';
requirePermission('projects.view');

$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';
$search = $_GET['search'] ?? '';

$where = "1=1";
$params = [];

if ($statusFilter) { $where .= " AND p.status = ?"; $params[] = $statusFilter; }
if ($priorityFilter) { $where .= " AND p.priority = ?"; $params[] = $priorityFilter; }
if ($search) { $where .= " AND p.name LIKE ?"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("SELECT p.*, 
    (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as total_tasks,
    (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'done') as done_tasks
    FROM projects p WHERE $where ORDER BY p.created_at DESC");
$stmt->execute($params);
$projects = $stmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Projects</h1>
        <p class="page-subtitle"><?= count($projects) ?> projects total</p>
    </div>
    <?php if (hasPermission('projects.create')): ?>
    <a href="project_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Project</a>
    <?php endif; ?>
</div>

<div class="filters">
    <form method="GET" class="d-flex gap-1 align-center" style="flex-wrap:wrap; width:100%;">
        <div class="filter-group">
            <select name="status" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="planning" <?= $statusFilter === 'planning' ? 'selected' : '' ?>>Planning</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="on_hold" <?= $statusFilter === 'on_hold' ? 'selected' : '' ?>>On Hold</option>
                <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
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
        <div class="filter-group" style="flex:1;">
            <input type="text" name="search" placeholder="Search projects..." value="<?= sanitize($search) ?>" class="form-control" style="width:100%;">
        </div>
        <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search"></i></button>
        <?php if ($statusFilter || $priorityFilter || $search): ?>
        <a href="projects.php" class="btn btn-outline btn-sm"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($projects)): ?>
<div class="empty-state">
    <i class="fas fa-folder-open"></i>
    <h3>No projects found</h3>
    <p>Create your first project to get started.</p>
    <?php if (hasPermission('projects.create')): ?>
    <a href="project_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Project</a>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="table-wrapper card">
    <table>
        <thead>
            <tr>
                <th>Project</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Progress</th>
                <th>Budget</th>
                <th>Timeline</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($projects as $p): 
                $pct = $p['total_tasks'] > 0 ? round(($p['done_tasks'] / $p['total_tasks']) * 100) : 0;
            ?>
            <tr>
                <td>
                    <a href="project_view.php?id=<?= $p['id'] ?>" style="text-decoration:none; color:var(--text-primary);">
                        <div style="font-weight:600;"><?= sanitize($p['name']) ?></div>
                        <div style="font-size:12px; color:var(--text-muted); max-width:300px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= sanitize($p['description'] ?? '') ?></div>
                    </a>
                </td>
                <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst(str_replace('_', ' ', $p['status'])) ?></span></td>
                <td><span class="badge badge-<?= $p['priority'] ?>"><?= ucfirst($p['priority']) ?></span></td>
                <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <div class="progress-bar" style="width:80px;">
                            <div class="progress-fill" style="width:<?= $pct ?>%"></div>
                        </div>
                        <span style="font-size:12px; color:var(--text-muted);"><?= $pct ?>%</span>
                    </div>
                </td>
                <td class="text-muted">$<?= number_format($p['budget'], 2) ?></td>
                <td class="text-muted" style="font-size:13px;">
                    <?= $p['start_date'] ? date('M j', strtotime($p['start_date'])) : 'N/A' ?> - <?= $p['end_date'] ? date('M j, Y', strtotime($p['end_date'])) : 'N/A' ?>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="project_view.php?id=<?= $p['id'] ?>" class="btn-icon" title="View"><i class="fas fa-eye"></i></a>
                        <a href="project_edit.php?id=<?= $p['id'] ?>" class="btn-icon" title="Edit"><i class="fas fa-pen"></i></a>
                        <form method="POST" action="project_delete.php" style="display:inline;" onsubmit="return confirm('Delete this project?')">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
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
