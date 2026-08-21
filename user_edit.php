<?php
$pageTitle = 'Edit User';
require_once __DIR__ . '/includes/header.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: users.php');
    exit;
}

// Get user
$stmt = $pdo->prepare("SELECT u.*, m.id as member_id, m.role_title, m.department, m.phone, m.status as member_status FROM users u LEFT JOIN members m ON u.id = m.user_id WHERE u.id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'User not found.');
    header('Location: users.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'member';
        $roleTitle = trim($_POST['role_title'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $memberStatus = $_POST['member_status'] ?? 'active';
        $newPassword = $_POST['new_password'] ?? '';
        
        // Validation
        if (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (!isValidRole($role)) {
            $error = 'Invalid role.';
        } else {
            // Check if email exists for another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                $error = 'A user with this email already exists.';
            } else {
                try {
                    // Update user
                    $updateFields = [$name, $email, $role, $id];
                    $updateQuery = "UPDATE users SET name=?, email=?, role=?";
                    
                    if (!empty($newPassword)) {
                        if (strlen($newPassword) < 6) {
                            $error = 'New password must be at least 6 characters.';
                        } else {
                            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                            $updateQuery .= ", password=?";
                            $updateFields = [$name, $email, $role, $hash, $id];
                        }
                    }
                    
                    $updateQuery .= " WHERE id=?";
                    $stmt = $pdo->prepare($updateQuery);
                    $stmt->execute($updateFields);
                    
                    // Update or create member record
                    if ($user['member_id']) {
                        $stmt = $pdo->prepare("UPDATE members SET name=?, email=?, role_title=?, department=?, phone=?, status=? WHERE id=?");
                        $stmt->execute([$name, $email, $roleTitle, $department, $phone, $memberStatus, $user['member_id']]);
                    } else {
                        $avatarColor = $user['avatar_color'];
                        $stmt = $pdo->prepare("INSERT INTO members (user_id, name, email, role_title, department, phone, status, avatar_color) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$id, $name, $email, $roleTitle, $department, $phone, $memberStatus, $avatarColor]);
                    }
                    
                    logActivity('updated', 'user', $id, "Updated user: $name");
                    setFlash('success', 'User updated successfully!');
                    header('Location: users.php');
                    exit;
                } catch (PDOException $e) {
                    $error = 'Failed to update user: ' . $e->getMessage();
                }
            }
        }
    }
}

// Get departments for dropdown
$departments = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-user-edit"></i> Edit User</h1>
        <p class="page-subtitle">Update user information and permissions</p>
    </div>
    <a href="users.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Users</a>
</div>

<div style="display:grid; grid-template-columns:2fr 1fr; gap:20px;">
    <!-- Main Form -->
    <div class="card">
        <?php if ($error): ?>
        <div class="login-error" style="margin-bottom:16px;">
            <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
        </div>
        <?php endif; ?>
        
        <form method="POST">
            <?= csrfField() ?>
            
            <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); margin-bottom:16px;">
                <i class="fas fa-user"></i> Account Information
            </h3>
            
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="name" class="form-control" required value="<?= sanitize($_POST['name'] ?? $user['name']) ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" class="form-control" required value="<?= sanitize($_POST['email'] ?? $user['email']) ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label">System Role *</label>
                <select name="role" class="form-control" required>
                    <?php foreach (getSystemRoles() as $roleKey => $roleDetail): ?>
                    <option value="<?= $roleKey ?>" <?= ($_POST['role'] ?? $user['role']) === $roleKey ? 'selected' : '' ?>><?= sanitize($roleDetail['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p style="font-size:11px; color:var(--text-muted); margin-top:4px;">Role access is configurable under Permissions.</p>
            </div>
            
            <div class="form-group">
                <label class="form-label">New Password (leave blank to keep current)</label>
                <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Enter new password">
            </div>
            
            <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); margin:24px 0 16px;">
                <i class="fas fa-id-card"></i> Profile Information
            </h3>
            
            <div class="form-group">
                <label class="form-label">Job Title</label>
                <input type="text" name="role_title" class="form-control" value="<?= sanitize($_POST['role_title'] ?? $user['role_title'] ?? '') ?>">
            </div>
            
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                <div class="form-group">
                    <label class="form-label">Department</label>
                    <select name="department" class="form-control">
                        <option value="">None</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= sanitize($d['name']) ?>" <?= (($_POST['department'] ?? $user['department'] ?? '') === $d['name']) ? 'selected' : '' ?>><?= sanitize($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="tel" name="phone" class="form-control" value="<?= sanitize($_POST['phone'] ?? $user['phone'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Member Status</label>
                <select name="member_status" class="form-control">
                    <option value="active" <?= ($_POST['member_status'] ?? $user['member_status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($_POST['member_status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            
            <div class="form-actions">
                <a href="users.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update User</button>
            </div>
        </form>
    </div>
    
    <!-- Sidebar Info -->
    <div>
        <div class="card" style="margin-bottom:16px;">
            <h4 style="font-size:13px; font-weight:600; color:var(--text-secondary); margin-bottom:12px;">User Stats</h4>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <div style="display:flex; justify-content:space-between; font-size:13px;">
                    <span style="color:var(--text-muted);">Created:</span>
                    <span style="color:var(--text-primary);"><?= date('M j, Y', strtotime($user['created_at'])) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:13px;">
                    <span style="color:var(--text-muted);">Projects:</span>
                    <span style="color:var(--text-primary);"><?= $user['project_count'] ?? 0 ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:13px;">
                    <span style="color:var(--text-muted);">Tasks:</span>
                    <span style="color:var(--text-primary);"><?= $user['task_count'] ?? 0 ?></span>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h4 style="font-size:13px; font-weight:600; color:var(--text-secondary); margin-bottom:12px;">Quick Actions</h4>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                <a href="user_delete.php?id=<?= $id ?>" class="btn btn-outline" style="width:100%; color:#e17055; border-color:#e17055;" onclick="return confirm('Are you sure you want to delete this user?')">
                    <i class="fas fa-trash"></i> Delete User
                </a>
                <?php else: ?>
                <p style="font-size:12px; color:var(--text-muted); text-align:center;">You cannot delete your own account.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
