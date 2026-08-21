<?php
$pageTitle = 'Edit Project';
require_once __DIR__ . '/includes/header.php';
requirePermission('projects.edit');

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();

if (!$project) {
    setFlash('error', 'Project not found.');
    header('Location: projects.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('error', 'Invalid security token. Please try again.');
        header('Location: project_edit.php?id=' . $id);
        exit;
    }
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    $priority = $_POST['priority'];
    $start_date = $_POST['start_date'] ?: null;
    $end_date = $_POST['end_date'] ?: null;
    $budget = floatval($_POST['budget']);
    
    // Track old status for notification
    $old_status = $project['status'];
    $status_changed = ($old_status !== $status);

    if ($name) {
        $stmt = $pdo->prepare("UPDATE projects SET name=?, description=?, status=?, priority=?, start_date=?, end_date=?, budget=? WHERE id=?");
        $stmt->execute([$name, $description, $status, $priority, $start_date, $end_date, $budget, $id]);
        logActivity('updated', 'project', $id, "Updated project $name");
        
        // Notify team members when project status changes (not on other field edits)
        if ($status_changed) {
            $stmt = $pdo->prepare("SELECT DISTINCT m.user_id FROM members m INNER JOIN tasks t ON t.assigned_to = m.id WHERE t.project_id = ? AND m.user_id IS NOT NULL");
            $stmt->execute([$id]);
            $assignees = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
                
                // Also include project creator if not the current user
                if ($project['created_by'] && $project['created_by'] != $_SESSION['user_id']) {
                    $assignees[] = (int)$project['created_by'];
                }
                
                // Cast all to int for proper deduplication
                $assignees = array_unique(array_map('intval', $assignees));
                
                $statusLabels = [
                    'planning' => 'Planning',
                    'active' => 'Active',
                    'on_hold' => 'On Hold',
                    'completed' => 'Completed'
                ];
                $newStatusLabel = $statusLabels[$status] ?? $status;
                
            foreach ($assignees as $userId) {
                createNotification(
                    $userId,
                    'Project Status Updated',
                    "Project '$name' status changed to $newStatusLabel",
                    'project',
                    $id,
                    $_SESSION['user_id'],
                    'notify_project_updated'
                );
                sendProjectStatusEmail($userId, $name, $status, $currentUser['name']);
            }
        }
        
        setFlash('success', 'Project updated successfully!');
        header('Location: projects.php');
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Project</h1>
        <p class="page-subtitle"><?= sanitize($project['name']) ?></p>
    </div>
    <a href="projects.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Projects</a>
</div>

<div class="card" style="max-width:700px;">
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Project Name</label>
            <input type="text" name="name" class="form-control" required value="<?= sanitize($project['name']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control"><?= sanitize($project['description']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="planning" <?= $project['status'] === 'planning' ? 'selected' : '' ?>>Planning</option>
                    <option value="active" <?= $project['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="on_hold" <?= $project['status'] === 'on_hold' ? 'selected' : '' ?>>On Hold</option>
                    <option value="completed" <?= $project['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-control">
                    <option value="low" <?= $project['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
                    <option value="medium" <?= $project['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="high" <?= $project['priority'] === 'high' ? 'selected' : '' ?>>High</option>
                    <option value="critical" <?= $project['priority'] === 'critical' ? 'selected' : '' ?>>Critical</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?= $project['start_date'] ?>">
            </div>
            <div class="form-group">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?= $project['end_date'] ?>">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Budget ($)</label>
            <input type="number" name="budget" class="form-control" step="0.01" min="0" value="<?= $project['budget'] ?>">
        </div>
        <?= csrfField() ?>
        <div class="form-actions">
            <a href="projects.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Project</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
