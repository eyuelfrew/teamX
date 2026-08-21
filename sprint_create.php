<?php
$pageTitle = 'Create Sprint';
require_once __DIR__ . '/includes/header.php';
requirePermission('sprints.create');

$projects = $pdo->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $project_id = intval($_POST['project_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $goal = trim($_POST['goal'] ?? '');
        $start_date = $_POST['start_date'] ?? null;
        $end_date = $_POST['end_date'] ?? null;
        $status = $_POST['status'] ?? 'planning';

        if (!$name || !$project_id) {
            $error = 'Sprint name and project are required.';
        } elseif ($start_date && $end_date && $start_date > $end_date) {
            $error = 'Start date must be before end date.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO sprints (project_id, name, goal, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$project_id, $name, $goal, $start_date, $end_date, $status, $_SESSION['user_id']]);
            logActivity('created', 'sprint', $pdo->lastInsertId(), "Created sprint $name");
            setFlash('success', 'Sprint created successfully!');
            header('Location: sprints.php');
            exit;
        }
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-running"></i> Create Sprint</h1>
        <p class="page-subtitle">Plan a new sprint for your team</p>
    </div>
    <a href="sprints.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Sprints</a>
</div>

<div class="card" style="max-width:700px;">
    <?php if ($error): ?>
    <div class="setup-error" style="margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
    </div>
    <?php endif; ?>
    <form method="POST">
        <?= csrfField() ?>
        <div class="form-group">
            <label class="form-label">Project <span style="color:var(--danger);">*</span></label>
            <select name="project_id" class="form-control" required>
                <option value="">Select project</option>
                <?php foreach ($projects as $p): ?>
                <option value="<?= $p['id'] ?>" <?= ($_POST['project_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Sprint Name <span style="color:var(--danger);">*</span></label>
            <input type="text" name="name" class="form-control" required placeholder="e.g., Sprint 1, Week 1" value="<?= sanitize($_POST['name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Sprint Goal</label>
            <textarea name="goal" class="form-control" placeholder="What should this sprint achieve?"><?= sanitize($_POST['goal'] ?? '') ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?= sanitize($_POST['start_date'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?= sanitize($_POST['end_date'] ?? date('Y-m-d', strtotime('+2 weeks'))) ?>">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="planning" selected>Planning</option>
                <option value="active">Active</option>
            </select>
        </div>
        <div class="form-actions">
            <a href="sprints.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Sprint</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
