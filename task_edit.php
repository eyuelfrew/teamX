<?php
$pageTitle = 'Edit Task';
require_once __DIR__ . '/includes/header.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$id]);
$task = $stmt->fetch();

if (!$task) {
    setFlash('error', 'Task not found.');
    header('Location: tasks.php');
    exit;
}

$projects = $pdo->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();
$members = $pdo->query("SELECT id, name FROM members WHERE status = 'active' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('error', 'Invalid security token. Please try again.');
        header('Location: task_edit.php?id=' . $id);
        exit;
    }
    $project_id = intval($_POST['project_id']);
    $assigned_to = $_POST['assigned_to'] ?: null;
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    $priority = $_POST['priority'];
    $due_date = $_POST['due_date'] ?: null;

    if ($title && $project_id) {
        $old_status = $task['status'];
        $old_assigned = $task['assigned_to'];
        $stmt = $pdo->prepare("UPDATE tasks SET project_id=?, assigned_to=?, title=?, description=?, status=?, priority=?, due_date=? WHERE id=?");
        $stmt->execute([$project_id, $assigned_to, $title, $description, $status, $priority, $due_date, $id]);
        
        $action = $status === 'done' && $old_status !== 'done' ? 'completed' : 'updated';
        logActivity($action, 'task', $id, ($action === 'completed' ? 'Completed' : 'Updated') . " task $title");
        
        // Auto-notify on assignment change
        try {
            if ($assigned_to && $assigned_to != $old_assigned) {
                $stmtMember = $pdo->prepare("SELECT user_id FROM members WHERE id = ?");
                $stmtMember->execute([$assigned_to]);
                $member = $stmtMember->fetch();
                if ($member && $member['user_id']) {
                    createNotification($member['user_id'], 'Task Assigned', "You have been assigned to task: $title", 'task', $id, $_SESSION['user_id'], 'notify_task_assigned');
                }
            }
            
            // Auto-notify on completion
            if ($status === 'done' && $old_status !== 'done') {
                $stmtProject = $pdo->prepare("SELECT p.name, p.created_by FROM projects p JOIN tasks t ON t.project_id = p.id WHERE t.id = ?");
                $stmtProject->execute([$id]);
                $proj = $stmtProject->fetch();
                if ($proj && $proj['created_by'] && $proj['created_by'] != $_SESSION['user_id']) {
                    createNotification($proj['created_by'], 'Task Completed', "$title has been completed", 'task', $id, $_SESSION['user_id'], 'notify_task_completed');
                }
            }
        } catch (Exception $e) { /* notification failed, continue */ }
        
        setFlash('success', 'Task updated successfully!');
        header('Location: tasks.php');
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Task</h1>
        <p class="page-subtitle"><?= sanitize($task['title']) ?></p>
    </div>
    <a href="tasks.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Tasks</a>
</div>

<div class="card" style="max-width:700px;">
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Task Title</label>
            <input type="text" name="title" class="form-control" required value="<?= sanitize($task['title']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control"><?= sanitize($task['description']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Project</label>
                <select name="project_id" class="form-control" required>
                    <?php foreach ($projects as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $task['project_id'] == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Assign To</label>
                <select name="assigned_to" class="form-control">
                    <option value="">Unassigned</option>
                    <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= $task['assigned_to'] == $m['id'] ? 'selected' : '' ?>><?= sanitize($m['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="todo" <?= $task['status'] === 'todo' ? 'selected' : '' ?>>To Do</option>
                    <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="review" <?= $task['status'] === 'review' ? 'selected' : '' ?>>Review</option>
                    <option value="done" <?= $task['status'] === 'done' ? 'selected' : '' ?>>Done</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-control">
                    <option value="low" <?= $task['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
                    <option value="medium" <?= $task['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="high" <?= $task['priority'] === 'high' ? 'selected' : '' ?>>High</option>
                    <option value="critical" <?= $task['priority'] === 'critical' ? 'selected' : '' ?>>Critical</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="<?= $task['due_date'] ?>">
        </div>
        <?= csrfField() ?>
        <div class="form-actions">
            <a href="tasks.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Task</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
