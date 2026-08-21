<?php
$pageTitle = 'Edit Department';
require_once __DIR__ . '/includes/header.php';

if (!hasPermission('departments.edit')) {
    setFlash('error', 'You do not have permission to edit departments.');
    header('Location: departments.php');
    exit;
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: departments.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->execute([$id]);
$department = $stmt->fetch();

if (!$department) {
    setFlash('error', 'Department not found.');
    header('Location: departments.php');
    exit;
}

$error = '';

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
        $status = $_POST['status'] ?? 'active';
        
        // Prevent setting parent to self or child
        if ($parentId == $id) {
            $error = 'A department cannot be its own parent.';
        } else {
            if (empty($name)) {
                $error = 'Department name is required.';
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE departments SET name=?, description=?, parent_id=?, manager_id=?, head_id=?, budget=?, status=? WHERE id=?");
                    $stmt->execute([$name, $description, $parentId, $managerId, $headId, $budget, $status, $id]);
                    
                    logActivity('update', 'department', $id, "Updated department: $name");
                    setFlash('success', 'Department updated successfully!');
                    header('Location: departments.php');
                    exit;
                } catch (PDOException $e) {
                    $error = 'Failed to update department: ' . $e->getMessage();
                }
            }
        }
    }
}

// Get parent departments (excluding self and children)
$parentDepts = $pdo->prepare("SELECT id, name FROM departments WHERE status = 'active' AND id != ? ORDER BY name");
$parentDepts->execute([$id]);
$parentDepts = $parentDepts->fetchAll();

// Get members for manager/head selection
$members = $pdo->query("SELECT id, name, avatar_color FROM members WHERE status = 'active' ORDER BY name")->fetchAll();

// Get member count
$memberCount = $pdo->prepare("SELECT COUNT(*) FROM members WHERE department_id = ?");
$memberCount->execute([$id]);
$memberCount = $memberCount->fetchColumn();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-building"></i> Edit Department</h1>
        <p class="page-subtitle">Update department information</p>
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
            <input type="text" name="name" class="form-control" required value="<?= sanitize($_POST['name'] ?? $department['name']) ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"><?= sanitize($_POST['description'] ?? $department['description']) ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">Parent Department</label>
            <select name="parent_id" class="form-control">
                <option value="">None (Top Level)</option>
                <?php foreach ($parentDepts as $pd): ?>
                <option value="<?= $pd['id'] ?>" <?= ($department['parent_id'] == $pd['id']) ? 'selected' : '' ?>>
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
                <option value="<?= $m['id'] ?>" <?= ($department['manager_id'] == $m['id']) ? 'selected' : '' ?>>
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
                <option value="<?= $m['id'] ?>" <?= ($department['head_id'] == $m['id']) ? 'selected' : '' ?>>
                    <?= sanitize($m['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Annual Budget ($)</label>
            <input type="number" name="budget" class="form-control" step="0.01" min="0" value="<?= sanitize($_POST['budget'] ?? $department['budget']) ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="active" <?= $department['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $department['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        
        <div style="background:var(--bg-input); padding:12px; border-radius:8px; margin-bottom:16px; font-size:13px; color:var(--text-muted);">
            <i class="fas fa-info-circle"></i> This department has <?= $memberCount ?> member(s) assigned.
        </div>
        
        <div class="form-actions">
            <a href="departments.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Department</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
