<?php
$pageTitle = 'Create User';
require_once __DIR__ . '/includes/header.php';
requireAdmin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? 'member';
        $roleTitle = trim($_POST['role_title'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        
        // Validation
        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Name, email, and password are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (!isValidRole($role)) {
            $error = 'Invalid role.';
        } else {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'A user with this email already exists.';
            } else {
                try {
                    // Create user
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $avatarColor = '#' . substr(md5(uniqid()), 0, 6);
                    
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, avatar_color) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $email, $hash, $role, $avatarColor]);
                    $userId = $pdo->lastInsertId();
                    
                    // Create member record
                    $stmt = $pdo->prepare("INSERT INTO members (user_id, name, email, role_title, department, phone, status, avatar_color) VALUES (?, ?, ?, ?, ?, ?, 'active', ?)");
                    $stmt->execute([$userId, $name, $email, $roleTitle, $department, $phone, $avatarColor]);
                    
                    logActivity('created', 'user', $userId, "Created user: $name ($email)");
                    setFlash('success', 'User created successfully!');
                    header('Location: users.php');
                    exit;
                } catch (PDOException $e) {
                    $error = 'Failed to create user: ' . $e->getMessage();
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
        <h1 class="page-title"><i class="fas fa-user-plus"></i> Create User</h1>
        <p class="page-subtitle">Add a new user to the system</p>
    </div>
    <a href="users.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Users</a>
</div>

<div class="card" style="max-width:600px;">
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
            <input type="text" name="name" class="form-control" required placeholder="John Doe" value="<?= sanitize($_POST['name'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label">Email Address *</label>
            <input type="email" name="email" class="form-control" required placeholder="john@example.com" value="<?= sanitize($_POST['email'] ?? '') ?>">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
                <label class="form-label">Password *</label>
                <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min 6 characters">
            </div>
            
            <div class="form-group">
                <label class="form-label">Confirm Password *</label>
                <input type="password" name="confirm_password" class="form-control" required minlength="6" placeholder="Confirm password">
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">System Role *</label>
            <select name="role" class="form-control" required>
                <?php foreach (getSystemRoles() as $roleKey => $roleDetail): ?>
                <option value="<?= $roleKey ?>" <?= ($_POST['role'] ?? 'member') === $roleKey ? 'selected' : '' ?>><?= sanitize($roleDetail['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <p style="font-size:11px; color:var(--text-muted); margin-top:4px;">
                Role access is configurable under Permissions. Admins always have full access including finance and settings.
            </p>
        </div>
        
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); margin:24px 0 16px;">
            <i class="fas fa-id-card"></i> Profile Information
        </h3>
        
        <div class="form-group">
            <label class="form-label">Job Title</label>
            <input type="text" name="role_title" class="form-control" placeholder="e.g. Software Engineer" value="<?= sanitize($_POST['role_title'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label">Department</label>
            <select name="department" class="form-control">
                <option value="">None</option>
                <?php foreach ($departments as $d): ?>
                <option value="<?= sanitize($d['name']) ?>" <?= (($_POST['department'] ?? '') === $d['name']) ? 'selected' : '' ?>><?= sanitize($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" placeholder="+1 (555) 000-0000" value="<?= sanitize($_POST['phone'] ?? '') ?>">
        </div>
        
        <div class="form-actions">
            <a href="users.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create User</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
