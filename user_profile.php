<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';

$userId = $_SESSION['user_id'];

// Get user with member info
$stmt = $pdo->prepare("SELECT u.*, m.id as member_id, m.role_title, m.department, m.phone, m.status as member_status FROM users u LEFT JOIN members m ON u.id = m.user_id WHERE u.id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            $name = trim($_POST['name'] ?? '');
            $roleTitle = trim($_POST['role_title'] ?? '');
            $department = trim($_POST['department'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            
            if (empty($name)) {
                $error = 'Name is required.';
            } else {
                try {
                    // Update user name
                    $stmt = $pdo->prepare("UPDATE users SET name=? WHERE id=?");
                    $stmt->execute([$name, $userId]);
                    
                    // Update member record
                    if ($user['member_id']) {
                        $stmt = $pdo->prepare("UPDATE members SET name=?, role_title=?, department=?, phone=? WHERE id=?");
                        $stmt->execute([$name, $roleTitle, $department, $phone, $user['member_id']]);
                    }
                    
                    logActivity('updated', 'profile', $userId, "Updated profile");
                    $success = 'Profile updated successfully!';
                    
                    // Refresh user data
                    $stmt = $pdo->prepare("SELECT u.*, m.id as member_id, m.role_title, m.department, m.phone, m.status as member_status FROM users u LEFT JOIN members m ON u.id = m.user_id WHERE u.id = ?");
                    $stmt->execute([$userId]);
                    $user = $stmt->fetch();
                } catch (PDOException $e) {
                    $error = 'Failed to update profile: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'change_password') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($currentPassword) || empty($newPassword)) {
                $error = 'All password fields are required.';
            } elseif (!password_verify($currentPassword, $user['password'])) {
                $error = 'Current password is incorrect.';
            } elseif (strlen($newPassword) < 6) {
                $error = 'New password must be at least 6 characters.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'New passwords do not match.';
            } else {
                try {
                    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->execute([$hash, $userId]);
                    
                    logActivity('updated', 'password', $userId, "Changed password");
                    $success = 'Password changed successfully!';
                } catch (PDOException $e) {
                    $error = 'Failed to change password: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'update_avatar') {
            $avatarColor = trim($_POST['avatar_color'] ?? '#6c5ce7');
            
            // Validate hex color
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $avatarColor)) {
                $error = 'Invalid color format.';
            } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET avatar_color=? WHERE id=?");
                $stmt->execute([$avatarColor, $userId]);
                
                if ($user['member_id']) {
                    $stmt = $pdo->prepare("UPDATE members SET avatar_color=? WHERE id=?");
                    $stmt->execute([$avatarColor, $user['member_id']]);
                }
                
                $success = 'Avatar updated!';
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT u.*, m.id as member_id, m.role_title, m.department, m.phone, m.status as member_status FROM users u LEFT JOIN members m ON u.id = m.user_id WHERE u.id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
            } catch (PDOException $e) {
                $error = 'Failed to update avatar.';
            }
            } // end color validation
        }
    }
}

// Get departments for dropdown
$departments = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();

// Get user stats
$projectCount = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE created_by = ?");
$projectCount->execute([$userId]);
$projectCount = $projectCount->fetchColumn();

$taskCount = $pdo->prepare("SELECT COUNT(*) FROM tasks t JOIN members m ON t.assigned_to = m.id WHERE m.user_id = ?");
$taskCount->execute([$userId]);
$taskCount = $taskCount->fetchColumn();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-user-circle"></i> My Profile</h1>
        <p class="page-subtitle">Manage your account settings</p>
    </div>
</div>

<?php if ($error): ?>
<div class="login-error" style="margin-bottom:16px;">
    <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div style="padding:12px 16px; background:rgba(0,184,148,0.1); border:1px solid rgba(0,184,148,0.3); border-radius:8px; margin-bottom:16px; color:#00b894;">
    <i class="fas fa-check-circle"></i> <?= sanitize($success) ?>
</div>
<?php endif; ?>

<div style="display:grid; grid-template-columns:1fr 2fr; gap:20px;">
    <!-- Avatar Card -->
    <div class="card" style="text-align:center;">
        <div style="width:100px; height:100px; border-radius:50%; background:<?= $user['avatar_color'] ?>; display:flex; align-items:center; justify-content:center; color:white; font-size:36px; font-weight:600; margin:0 auto 16px;">
            <?= strtoupper(substr($user['name'], 0, 2)) ?>
        </div>
        <h3 style="font-size:18px; font-weight:600; color:var(--text-primary); margin:0 0 4px;"><?= sanitize($user['name']) ?></h3>
        <p style="font-size:13px; color:var(--text-muted); margin:0 0 8px;"><?= sanitize($user['email']) ?></p>
        <?php $profRole = roleInfo($user['role']); ?>
        <span style="display:inline-block; padding:4px 12px; border-radius:12px; font-size:11px; font-weight:500; 
              background:<?= $profRole['color'] ?>1a; 
              color:<?= $profRole['color'] ?>;">
            <i class="fas fa-<?= $profRole['icon'] ?>" style="margin-right:4px;"></i>
            <?= sanitize($profRole['label']) ?>
        </span>
        
        <div style="margin-top:20px; padding-top:20px; border-top:1px solid var(--border);">
            <div style="display:flex; justify-content:center; gap:20px; font-size:12px; color:var(--text-muted);">
                <div>
                    <div style="font-size:20px; font-weight:700; color:var(--primary);"><?= $projectCount ?></div>
                    Projects
                </div>
                <div>
                    <div style="font-size:20px; font-weight:700; color:var(--primary);"><?= $taskCount ?></div>
                    Tasks
                </div>
            </div>
        </div>
        
        <!-- Avatar Color Picker -->
        <form method="POST" style="margin-top:20px;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update_avatar">
            <label class="form-label" style="font-size:12px;">Avatar Color</label>
            <div style="display:flex; align-items:center; gap:10px; justify-content:center;">
                <input type="color" name="avatar_color" value="<?= $user['avatar_color'] ?>" style="width:40px; height:40px; border:none; cursor:pointer;">
                <button type="submit" class="btn btn-sm btn-outline">Update</button>
            </div>
        </form>
    </div>
    
    <!-- Forms -->
    <div>
        <!-- Profile Form -->
        <div class="card" style="margin-bottom:20px;">
            <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                <i class="fas fa-user"></i> Profile Information
            </h3>
            
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_profile">
                
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" required value="<?= sanitize($user['name']) ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled style="opacity:0.6;">
                    <p style="font-size:11px; color:var(--text-muted); margin-top:4px;">Contact an admin to change your email.</p>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Job Title</label>
                    <input type="text" name="role_title" class="form-control" value="<?= sanitize($user['role_title'] ?? '') ?>">
                </div>
                
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Department</label>
                        <select name="department" class="form-control">
                            <option value="">None</option>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?= sanitize($d['name']) ?>" <?= (($user['department'] ?? '') === $d['name']) ? 'selected' : '' ?>><?= sanitize($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>
        </div>
        
        <!-- Password Form -->
        <div class="card">
            <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                <i class="fas fa-lock"></i> Change Password
            </h3>
            
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label class="form-label">Current Password *</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                    <div class="form-group">
                        <label class="form-label">New Password *</label>
                        <input type="password" name="new_password" class="form-control" required minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirm New Password *</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
