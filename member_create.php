<?php
$pageTitle = 'Add Member';
require_once __DIR__ . '/includes/header.php';
requirePermission('team.create');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('error', 'Invalid security token. Please try again.');
        header('Location: member_create.php');
        exit;
    }
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role_title = trim($_POST['role_title']);
    $department = trim($_POST['department']);
    $phone = trim($_POST['phone']);
    $status = $_POST['status'];

    $colors = ['#6c5ce7', '#00b894', '#e17055', '#0984e3', '#fdcb6e', '#a29bfe', '#fab1a0', '#74b9ff'];
    $avatar_color = $colors[array_rand($colors)];

    if ($name && $email) {
        $stmt = $pdo->prepare("INSERT INTO members (name, email, role_title, department, phone, status, avatar_color) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $role_title, $department, $phone, $status, $avatar_color]);
        $id = $pdo->lastInsertId();
        logActivity('created', 'member', $id, "Added team member $name");
        setFlash('success', 'Team member added successfully!');
        header('Location: team.php');
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Add Team Member</h1>
        <p class="page-subtitle">Add a new member to your team</p>
    </div>
    <a href="team.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Team</a>
</div>

<div class="card" style="max-width:600px;">
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" required value="<?= sanitize($_POST['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="<?= sanitize($_POST['email'] ?? '') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Role / Title</label>
                <input type="text" name="role_title" class="form-control" placeholder="e.g. Developer" value="<?= sanitize($_POST['role_title'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Department</label>
                <input type="text" name="department" class="form-control" placeholder="e.g. Engineering" value="<?= sanitize($_POST['department'] ?? '') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= sanitize($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="active" selected>Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>
        <?= csrfField() ?>
        <?= csrfField() ?>
        <div class="form-actions">
            <a href="team.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Member</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
