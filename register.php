<?php
require_once __DIR__ . '/includes/auth.php';

if (!isInstalled()) {
    header('Location: setup.php');
    exit;
}

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!$name || !$email || !$password) {
            $error = 'Please fill in all fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with this email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $colors = ['#6c5ce7', '#00b894', '#e17055', '#0984e3'];
                $avatarColor = $colors[array_rand($colors)];

                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, avatar_color) VALUES (?, ?, ?, 'member', ?)");
                $stmt->execute([$name, $email, $hash, $avatarColor]);
                $userId = $pdo->lastInsertId();

                // Also create a member record
                $stmt = $pdo->prepare("INSERT INTO members (user_id, name, email, role_title, department, phone, status, avatar_color) VALUES (?, ?, ?, 'Member', '', '', 'active', ?)");
                $stmt->execute([$userId, $name, $email, $avatarColor]);

                logActivity('created', 'user', $userId, "New user registered: $name");

                // Auto-login the new user
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $name;

                setFlash('success', 'Account created successfully! Welcome to ProjectTracker.');
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - ProjectTracker</title>
    <link rel="stylesheet" href="assets/css/inter.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
    <div class="auth-page">
        <div class="auth-bg">
            <div class="orb orb-1"></div>
            <div class="orb orb-2"></div>
            <div class="orb orb-3"></div>
            <div class="auth-grid"></div>
        </div>

        <div class="auth-card">
            <div class="auth-brand">
                <div class="auth-logo"><i class="fas fa-cube"></i></div>
                <span class="auth-brand-name">ProjectTracker</span>
            </div>

            <h2 class="auth-title">Create your account</h2>
            <p class="auth-subtitle">Join your organization's workspace</p>

            <?php if ($error): ?>
            <div class="auth-alert error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= sanitize($error) ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrfField() ?>
                <div class="auth-field">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" placeholder="Enter your full name" value="<?= sanitize($name ?? '') ?>" required autofocus>
                </div>
                <div class="auth-field">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter your email" value="<?= sanitize($email ?? '') ?>" required>
                </div>
                <div class="auth-field">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="At least 6 characters" required minlength="6">
                </div>
                <div class="auth-field">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm your password" required>
                </div>
                <button type="submit" class="auth-submit">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="index.php">Sign in</a>
            </div>
        </div>
    </div>
</body>
</html>
