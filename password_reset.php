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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-page">
        <div class="login-card">
            <div class="login-logo">
                <div class="logo-icon"><i class="fas fa-cube"></i></div>
                <h1>ProjectTracker</h1>
            </div>
            
            <?php if ($error): ?>
            <div class="login-error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div style="padding:12px 16px; background:rgba(0,184,148,0.1); border:1px solid rgba(0,184,148,0.3); border-radius:8px; margin-bottom:16px; color:#00b894;">
                <i class="fas fa-check-circle"></i> <?= $success ?>
            </div>
            <?php endif; ?>
            
            <?php if (!$showResetForm && empty($success)): ?>
            <!-- Request Reset Form -->
            <h2 style="font-size:18px; font-weight:600; margin-bottom:8px;">Forgot Password?</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-bottom:20px;">Enter your email and we'll send you a reset link.</p>
            
            <form method="POST">
                <input type="hidden" name="action" value="request_reset">
                <div class="form-group">
                    <input type="email" name="email" class="form-control" placeholder="Enter your email" required value="<?= sanitize($email) ?>">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%; margin-bottom:16px;">
                    <i class="fas fa-paper-plane"></i> Send Reset Link
                </button>
            </form>
            <?php elseif ($showResetForm): ?>
            <!-- Reset Password Form -->
            <h2 style="font-size:18px; font-weight:600; margin-bottom:8px;">Reset Password</h2>
            <p style="font-size:13px; color:var(--text-muted); margin-bottom:20px;">Enter your new password below.</p>
            
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="email" value="<?= sanitize($email) ?>">
                <input type="hidden" name="token" value="<?= sanitize($token) ?>">
                
                <div class="form-group">
                    <input type="password" name="new_password" class="form-control" placeholder="New password (min 6 characters)" required minlength="6">
                </div>
                <div class="form-group">
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%; margin-bottom:16px;">
                    <i class="fas fa-key"></i> Reset Password
                </button>
            </form>
            <?php endif; ?>
            
            <div style="text-align:center;">
                <a href="index.php" style="color:var(--text-muted); text-decoration:none; font-size:13px;">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
