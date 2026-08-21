<?php
$pageTitle = 'Create Department';
require_once __DIR__ . '/includes/header.php';

if (!hasPermission('departments.create')) {
    setFlash('error', 'You do not have permission to create departments.');
    header('Location: departments.php');
    exit;
}

$error = '';
$parentId = $_GET['parent_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $parentId = intval($_POST['parent_id'] ?? null) ?: null;
        $managerId = intval($_POST['manager_id'] ?? null) ?: null;
        $headId = intval($_POST['head_id'] ?? null) ?: null;
        $budget = floatval($_POST['budget'] ?? 0);
        
        if (empty($name)) {
            $error = 'Department name is required.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO departments (name, description, parent_id, manager_id, head_id, budget) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $parentId, $managerId, $headId, $budget]);
                
                logActivity('create', 'department', $pdo->lastInsertId(), "Created department: $name");
                setFlash('success', 'Department created successfully!');
                header('Location: departments.php');
                exit;
            } catch (PDOException $e) {
                $error = 'Failed to create department: ' . $e->getMessage();
            }
        }
    }
}

// Get parent departments
$parentDepts = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();

// Get members for manager/head selection
$members = $pdo->query("SELECT id, name, avatar_color FROM members WHERE status = 'active' ORDER BY name")->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-building"></i> Create Department</h1>
        <p class="page-subtitle">Add a new department to your organization</p>
    </div>
    <a href="departments.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Departments</a>
</div>

<div class="card" style="max-width:600px;">
    <?php if ($error): ?>
    <div class="login-error" style="margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
    </div>
    <?php endif; ?>
    
    <form method="POST">
        <?= csrfField() ?>
        
        <div class="form-group">
            <label class="form-label">Department Name *</label>
            <input type="text" name="name" class="form-control" required placeholder="e.g. Engineering" value="<?= sanitize($_POST['name'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="What does this department do?"><?= sanitize($_POST['description'] ?? '') ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">Parent Department</label>
            <select name="parent_id" class="form-control">
                <option value="">None (Top Level)</option>
                <?php foreach ($parentDepts as $pd): ?>
                <option value="<?= $pd['id'] ?>" <?= ($parentId == $pd['id'] || ($_POST['parent_id'] ?? '') == $pd['id']) ? 'selected' : '' ?>>
                    <?= sanitize($pd['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Department Manager</label>
            <select name="manager_id" class="form-control">
                <option value="">None</option>
                <?php foreach ($members as $m): ?>
                <option value="<?= $m['id'] ?>" <?= (($_POST['manager_id'] ?? '') == $m['id']) ? 'selected' : '' ?>>
                    <?= sanitize($m['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Department Head</label>
            <select name="head_id" class="form-control">
                <option value="">None</option>
                <?php foreach ($members as $m): ?>
                <option value="<?= $m['id'] ?>" <?= (($_POST['head_id'] ?? '') == $m['id']) ? 'selected' : '' ?>>
                    <?= sanitize($m['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Annual Budget ($)</label>
            <input type="number" name="budget" class="form-control" step="0.01" min="0" placeholder="0.00" value="<?= sanitize($_POST['budget'] ?? '0') ?>">
        </div>
        
        <div class="form-actions">
            <a href="departments.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Department</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
