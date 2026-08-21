<?php
$pageTitle = 'Edit Member';
require_once __DIR__ . '/includes/header.php';
requirePermission('team.edit');

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    setFlash('error', 'Member not found.');
    header('Location: team.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('error', 'Invalid security token. Please try again.');
        header('Location: member_edit.php?id=' . $id);
        exit;
    }
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role_title = trim($_POST['role_title']);
    $department = trim($_POST['department']);
    $phone = trim($_POST['phone']);
    $status = $_POST['status'];

    if ($name && $email) {
        $stmt = $pdo->prepare("UPDATE members SET name=?, email=?, role_title=?, department=?, phone=?, status=? WHERE id=?");
        $stmt->execute([$name, $email, $role_title, $department, $phone, $status, $id]);
        logActivity('updated', 'member', $id, "Updated member $name");
        setFlash('success', 'Team member updated successfully!');
        header('Location: team.php');
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Team Member</h1>
        <p class="page-subtitle"><?= sanitize($member['name']) ?></p>
    </div>
    <a href="team.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Team</a>
</div>

<div class="card" style="max-width:600px;">
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" required value="<?= sanitize($member['name']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="<?= sanitize($member['email']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Role / Title</label>
                <input type="text" name="role_title" class="form-control" value="<?= sanitize($member['role_title']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Department</label>
                <input type="text" name="department" class="form-control" value="<?= sanitize($member['department']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= sanitize($member['phone']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="active" <?= $member['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $member['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>
        <?= csrfField() ?>
        <?= csrfField() ?>
        <div class="form-actions">
            <a href="team.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Member</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
