<?php
$pageTitle = 'New Project';
require_once __DIR__ . '/includes/header.php';
requirePermission('projects.create');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('error', 'Invalid security token. Please try again.');
        header('Location: project_create.php');
        exit;
    }
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    $priority = $_POST['priority'];
    $start_date = $_POST['start_date'] ?: null;
    $end_date = $_POST['end_date'] ?: null;
    $budget = floatval($_POST['budget']);

    if ($name) {
        $stmt = $pdo->prepare("INSERT INTO projects (name, description, status, priority, start_date, end_date, budget, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $status, $priority, $start_date, $end_date, $budget, $_SESSION['user_id']]);
        $id = $pdo->lastInsertId();
        logActivity('created', 'project', $id, "Created project $name");
        
        // Notify all active team members (except creator)
        try {
            $stmtMembers = $pdo->prepare("SELECT DISTINCT m.user_id FROM members m INNER JOIN users u ON m.user_id = u.id WHERE m.status = 'active' AND m.user_id != ?");
            $stmtMembers->execute([$_SESSION['user_id']]);
            while ($m = $stmtMembers->fetch()) {
                createNotification($m['user_id'], 'New Project Created', "A new project '$name' has been created", 'project', $id, $_SESSION['user_id'], 'notify_project_created');
                sendProjectCreatedEmail($m['user_id'], $name, $currentUser['name']);
            }
        } catch (Exception $e) { /* notification failed, continue */ }
        
        setFlash('success', 'Project created successfully!');
        header('Location: projects.php');
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Create New Project</h1>
        <p class="page-subtitle">Add a new project to your portfolio</p>
    </div>
    <a href="projects.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Projects</a>
</div>

<div class="card" style="max-width:700px;">
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Project Name</label>
            <input type="text" name="name" class="form-control" placeholder="Enter project name" required value="<?= sanitize($_POST['name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" placeholder="Describe the project..."><?= sanitize($_POST['description'] ?? '') ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="planning">Planning</option>
                    <option value="active">Active</option>
                    <option value="on_hold">On Hold</option>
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
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?= sanitize($_POST['start_date'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?= sanitize($_POST['end_date'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Budget ($)</label>
            <input type="number" name="budget" class="form-control" step="0.01" min="0" placeholder="0.00" value="<?= sanitize($_POST['budget'] ?? '') ?>">
        </div>
        <?= csrfField() ?>
        <div class="form-actions">
            <a href="projects.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Project</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
