<?php
$pageTitle = 'New Task';
require_once __DIR__ . '/includes/header.php';
requirePermission('tasks.create');

$projects = $pdo->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();
$members = $pdo->query("SELECT id, name FROM members WHERE status = 'active' ORDER BY name")->fetchAll();

$selectedProject = $_GET['project_id'] ?? ($_POST['project_id'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('error', 'Invalid security token. Please try again.');
        header('Location: task_create.php');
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
        $stmt = $pdo->prepare("INSERT INTO tasks (project_id, assigned_to, title, description, status, priority, due_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$project_id, $assigned_to, $title, $description, $status, $priority, $due_date]);
        $id = $pdo->lastInsertId();
        logActivity('created', 'task', $id, "Created task $title");
        
        // Auto-notify assigned member
        if ($assigned_to) {
            try {
                $stmtMember = $pdo->prepare("SELECT user_id FROM members WHERE id = ?");
                $stmtMember->execute([$assigned_to]);
                $member = $stmtMember->fetch();
                if ($member && $member['user_id']) {
                    createNotification($member['user_id'], 'New Task Assigned', "You have been assigned to task: $title", 'task', $id, $_SESSION['user_id'], 'notify_task_assigned');
                    sendTaskAssignmentEmail($member['user_id'], $title, $project['name'], $currentUser['name']);
                }
            } catch (Exception $e) { /* notification failed, continue */ }
        }
        
        setFlash('success', 'Task created successfully!');
        header('Location: tasks.php');
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Create New Task</h1>
        <p class="page-subtitle">Add a new task to a project</p>
    </div>
    <a href="tasks.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Tasks</a>
</div>

<div class="card" style="max-width:700px;">
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Task Title</label>
            <input type="text" name="title" class="form-control" placeholder="Enter task title" required value="<?= sanitize($_POST['title'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" placeholder="Describe the task..."><?= sanitize($_POST['description'] ?? '') ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Project</label>
                <select name="project_id" class="form-control" required>
                    <option value="">Select project</option>
                    <?php foreach ($projects as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $selectedProject == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Assign To</label>
                <select name="assigned_to" class="form-control">
                    <option value="">Unassigned</option>
                    <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= ($_POST['assigned_to'] ?? '') == $m['id'] ? 'selected' : '' ?>><?= sanitize($m['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="todo" selected>To Do</option>
                    <option value="in_progress">In Progress</option>
                    <option value="review">Review</option>
                    <option value="done">Done</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-control">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="<?= sanitize($_POST['due_date'] ?? '') ?>">
        </div>
        <?= csrfField() ?>
        <div class="form-actions">
            <a href="tasks.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Task</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
