<?php
$pageTitle = 'Reset Password';
session_start();

require_once __DIR__ . '/config/database.php';

$error = '';
$success = '';
$email = $_GET['email'] ?? $_POST['email'] ?? '';
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$showResetForm = false;

// Check if we have a valid token
if ($token && $email) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$email, $token]);
    if ($stmt->fetch()) {
        $showResetForm = true;
    } else {
        $error = 'Invalid or expired reset link.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'request_reset') {
        // Request password reset
        $email = trim($_POST['email'] ?? '');
        
        if (empty($email)) {
            $error = 'Please enter your email address.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
                $stmt->execute([$token, $expires, $user['id']]);
                
                // In a real app, send email here
                // For demo, we'll show the link
                $resetLink = "password_reset.php?email=" . urlencode($email) . "&token=$token";
                
                $success = "Password reset link generated. In production, this would be sent to your email.<br><br>" .
                          "<a href=\"$resetLink\" style=\"color:var(--primary);\">Click here to reset your password</a>";
            } else {
                // Don't reveal if email exists
                $success = 'If an account exists with that email, a reset link has been sent.';
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'reset_password') {
        // Reset password
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($newPassword)) {
            $error = 'Please enter a new password.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            // Verify token again
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_expires > NOW()");
            $stmt->execute([$email, $token]);
            $user = $stmt->fetch();
            
            if ($user) {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
                $stmt->execute([$hash, $user['id']]);
                
                $success = 'Password reset successful! <a href="index.php" style="color:var(--primary);">Click here to login</a>';
                $showResetForm = false;
            } else {
                $error = 'Invalid or expired reset link.';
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
    <title><?= $pageTitle ?> - ProjectTracker</title>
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

            <?php if ($error): ?>
            <div class="auth-alert error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= sanitize($error) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="auth-alert success">
                <i class="fas fa-check-circle"></i>
                <span><?= sanitize($success) ?></span>
            </div>
            <?php endif; ?>

            <?php if (!$showResetForm && empty($success)): ?>
            <!-- Request Reset Form -->
            <h2 class="auth-title">Forgot your password?</h2>
            <p class="auth-subtitle">Enter your email and we'll send you a reset link.</p>

            <form method="POST">
                <input type="hidden" name="action" value="request_reset">
                <div class="auth-field">
                    <input type="email" name="email" class="form-control" placeholder="Enter your email" required value="<?= sanitize($email) ?>" autofocus>
                </div>
                <button type="submit" class="auth-submit">
                    <i class="fas fa-paper-plane"></i> Send Reset Link
                </button>
            </form>
            <?php elseif ($showResetForm): ?>
            <!-- Reset Password Form -->
            <h2 class="auth-title">Reset Password</h2>
            <p class="auth-subtitle">Enter your new password below.</p>

            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="email" value="<?= sanitize($email) ?>">
                <input type="hidden" name="token" value="<?= sanitize($token) ?>">

                <div class="auth-field">
                    <input type="password" name="new_password" class="form-control" placeholder="New password (min 6 characters)" required minlength="6" autofocus>
                </div>
                <div class="auth-field">
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required minlength="6">
                </div>
                <button type="submit" class="auth-submit">
                    <i class="fas fa-key"></i> Reset Password
                </button>
            </form>
            <?php endif; ?>

            <div class="auth-footer">
                <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>
