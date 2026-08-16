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

/**
 * Brute-force protection: throttle failed login attempts per IP and per email.
 * Uses the login_attempts table (created by migration + base schema).
 */
function getClientIp() {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function countRecentLoginFailures($pdo, $column, $value, $windowMinutes = 15) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE {$column} = ? AND success = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL {$windowMinutes} MINUTE)");
        $stmt->execute([$value]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

function recordLoginAttempt($pdo, $ip, $email, $success) {
    try {
        $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, email, success) VALUES (?, ?, ?)");
        $stmt->execute([$ip, $email, $success ? 1 : 0]);
    } catch (PDOException $e) {
        // Table missing — fail open so login still works.
    }
}

$MAX_FAILED_ATTEMPTS = 10;
$LOCKOUT_MINUTES = 15;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email && $password) {
            $ip = getClientIp();

            $ipFailures = countRecentLoginFailures($pdo, 'ip_address', $ip, $LOCKOUT_MINUTES);
            $emailFailures = countRecentLoginFailures($pdo, 'email', $email, $LOCKOUT_MINUTES);

            if ($ipFailures >= $MAX_FAILED_ATTEMPTS || $emailFailures >= $MAX_FAILED_ATTEMPTS) {
                $error = 'Too many failed login attempts. Please try again in about ' . $LOCKOUT_MINUTES . ' minutes.';
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    recordLoginAttempt($pdo, $ip, $email, true);
                    // Clear failures for this account/IP once logged in
                    try {
                        $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? OR email = ?")->execute([$ip, $email]);
                    } catch (PDOException $e) { /* best effort */ }

                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];

                    // Create persistent session token for WebSocket auth
                    $token = bin2hex(random_bytes(64));
                    $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
                    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                    try {
                        $stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, token, user_agent, ip_address, expires_at) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$user['id'], $token, $userAgent, $ip, $expiresAt]);
                        $_SESSION['ws_token'] = $token;
                    } catch (PDOException $e) { /* non-critical */ }

                    header('Location: dashboard.php');
                    exit;
                } else {
                    recordLoginAttempt($pdo, $ip, $email, false);
                    $error = 'Invalid email or password.';
                }
            }
        } else {
            $error = 'Please fill in all fields.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ProjectTracker</title>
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

            <h2 class="auth-title">Welcome back</h2>
            <p class="auth-subtitle">Sign in to your workspace to continue</p>

            <?php if ($error): ?>
            <div class="auth-alert error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= sanitize($error) ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="auth-field">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter your email" value="<?= sanitize($email ?? '') ?>" required autofocus>
                </div>
                <div class="auth-field">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                    <div class="auth-hint"><a href="password_reset.php">Forgot password?</a></div>
                </div>
                <?= csrfField() ?>
                <button type="submit" class="auth-submit">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="auth-footer">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>
</body>
</html>
