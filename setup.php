<?php
session_start();

if (file_exists(__DIR__ . '/config/installed.php')) {
    header('Location: index.php');
    exit;
}

$step = intval($_GET['step'] ?? 1);
$error = '';
$success = '';

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbName = getenv('DB_NAME') ?: 'project_tracker';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

$pdoDrivers = PDO::getAvailableDrivers();
$hasMysqlDriver = in_array('mysql', $pdoDrivers);
$phpVersion = PHP_VERSION;
$extensionDir = ini_get('extension_dir');

// Generate CSRF token for setup wizard
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($step === 1) {
        if (isset($_POST['accept_license'])) {
            $_SESSION['setup_license_accepted'] = true;
            header('Location: setup.php?step=2');
            exit;
        } else {
            $error = 'You must accept the license agreement to continue.';
        }
    } elseif ($step === 2) {
        if (!$hasMysqlDriver) {
            $error = 'The PHP MySQL PDO driver is not installed. Enable the PDO MySQL extension in your PHP installation before continuing. On Ubuntu/Debian, install php8.3-mysql (or php-mysql); on XAMPP, enable pdo_mysql in php.ini and restart Apache.';
        } else {
            try {
                $testPdo = new PDO("mysql:host=$dbHost", $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                $testPdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $testPdo->exec("USE `$dbName`");

                header('Location: setup.php?step=3');
                exit;
            } catch (PDOException $e) {
                if (str_contains($e->getMessage(), 'could not find driver')) {
                    $error = 'The PHP MySQL PDO driver is not installed. Enable the PDO MySQL extension in your PHP installation before continuing. On Ubuntu/Debian, install php8.3-mysql (or php-mysql); on XAMPP, enable pdo_mysql in php.ini and restart Apache.';
                } else {
                    $error = 'Database connection failed: ' . $e->getMessage();
                }
            }
        }
    } elseif ($step === 3) {
        $admin_name = trim($_POST['admin_name'] ?? '');
        $admin_email = trim($_POST['admin_email'] ?? '');
        $admin_password = $_POST['admin_password'] ?? '';
        $admin_confirm = $_POST['admin_confirm'] ?? '';
        $company_name = trim($_POST['company_name'] ?? '');

        if (!$admin_name || !$admin_email || !$admin_password) {
            $error = 'Please fill in all fields.';
        } elseif ($admin_password !== $admin_confirm) {
            $error = 'Passwords do not match.';
        } elseif (strlen($admin_password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $configContent = "<?php\n";
            $configContent .= "define('DB_HOST', " . var_export($dbHost, true) . ");\n";
            $configContent .= "define('DB_NAME', " . var_export($dbName, true) . ");\n";
            $configContent .= "define('DB_USER', " . var_export($dbUser, true) . ");\n";
            $configContent .= "define('DB_PASS', " . var_export($dbPass, true) . ");\n";
            $configContent .= "define('COMPANY_NAME', " . var_export($company_name, true) . ");\n";
            $configContent .= "define('APP_NAME', " . var_export('ProjectTracker', true) . ");\n";
            $configContent .= "define('APP_VERSION', " . var_export('1.0.0', true) . ");\n";
            $configContent .= "define('INSTALLED_AT', " . var_export(date('Y-m-d H:i:s'), true) . ");\n";
            $configContent .= "define('WS_PORT', '8080');\n";
            $configContent .= "define('WS_HOST', 'localhost');\n";

            file_put_contents(__DIR__ . '/config/installed.php', $configContent);

            require_once __DIR__ . '/config/database.php';

            $hash = password_hash($admin_password, PASSWORD_DEFAULT);
            $colors = ['#6c5ce7', '#00b894', '#e17055', '#0984e3'];
            $avatarColor = $colors[array_rand($colors)];

            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, avatar_color) VALUES (?, ?, ?, 'admin', ?)");
            $stmt->execute([$admin_name, $admin_email, $hash, $avatarColor]);
            $adminId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO members (user_id, name, email, role_title, department, phone, status, avatar_color) VALUES (?, ?, ?, 'Administrator', 'Management', '', 'active', ?)");
            $stmt->execute([$adminId, $admin_name, $admin_email, $avatarColor]);

            unset($_SESSION['setup_license_accepted']);

            header('Location: setup.php?step=4');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - ProjectTracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: '#6c5ce7'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/setup.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <div class="setup-page">
        <div class="setup-container">
            <div class="setup-header">
                <div class="logo">
                    <div class="logo-icon"><i class="fas fa-cube"></i></div>
                    <span class="logo-text">ProjectTracker</span>
                </div>
                <p class="setup-subtitle">Installation Wizard</p>
            </div>

            <div class="setup-steps">
                <div class="setup-step <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'completed' : '' ?>">
                    <div class="step-circle">
                        <?php if ($step > 1): ?><i class="fas fa-check"></i><?php else: ?>1<?php endif; ?>
                    </div>
                    <span class="step-label">License</span>
                </div>
                <div class="step-line <?= $step >= 2 ? 'active' : '' ?>"></div>
                <div class="setup-step <?= $step >= 2 ? 'active' : '' ?> <?= $step > 2 ? 'completed' : '' ?>">
                    <div class="step-circle">
                        <?php if ($step > 2): ?><i class="fas fa-check"></i><?php else: ?>2<?php endif; ?>
                    </div>
                    <span class="step-label">Database</span>
                </div>
                <div class="step-line <?= $step >= 3 ? 'active' : '' ?>"></div>
                <div class="setup-step <?= $step >= 3 ? 'active' : '' ?> <?= $step > 3 ? 'completed' : '' ?>">
                    <div class="step-circle">
                        <?php if ($step > 3): ?><i class="fas fa-check"></i><?php else: ?>3<?php endif; ?>
                    </div>
                    <span class="step-label">Admin</span>
                </div>
                <div class="step-line <?= $step >= 4 ? 'active' : '' ?>"></div>
                <div class="setup-step <?= $step >= 4 ? 'active' : '' ?>">
                    <div class="step-circle">4</div>
                    <span class="step-label">Done</span>
                </div>
            </div>

            <?php if ($error): ?>
            <div class="setup-error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
            <?php endif; ?>

            <div class="setup-card">
                <?php if (!$hasMysqlDriver && $step >= 2): ?>
                <div class="setup-error" style="margin-bottom:20px;">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>PHP MySQL driver not found.</strong><br>
                        The PDO MySQL extension is not enabled on this server, so the installer cannot connect to MySQL.<br>
                        <strong>Fix:</strong> install the extension and restart PHP, for example:<br>
                        <code style="background:var(--bg-input); padding:4px 8px; border-radius:4px; display:inline-block; margin-top:8px; font-size:12px;">
                            sudo apt-get install php8.3-mysql
                        </code><br>
                        <span style="display:block; margin-top:8px;">If you are using XAMPP, enable <code>pdo_mysql</code> in php.ini and restart Apache.</span>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($step === 1): ?>
                <h2 class="setup-title"><i class="fas fa-file-contract"></i> License Agreement</h2>
                <div class="license-box">
                    <div class="license-text">
                        <h3>MIT License</h3>
                        <p>Copyright (c) 2026 ProjectTracker</p>
                        <p>Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the "Software"), to deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:</p>
                        <p>The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.</p>
                        <p>THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.</p>
                    </div>
                </div>
                <form method="POST">
                    <label class="checkbox-label">
                        <input type="checkbox" name="accept_license" value="1" <?= isset($_POST['accept_license']) ? 'checked' : '' ?>>
                        <span class="checkmark"></span>
                        I have read and accept the license agreement
                    </label>
                    <?= csrfField() ?>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            Continue <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>

                <?php elseif ($step === 2): ?>
                <h2 class="setup-title"><i class="fas fa-database"></i> Server Database Setup</h2>
                <p class="setup-desc">Database setup is handled during server deployment. The installer will use the configured database values from your environment or the defaults below.</p>
                <div class="license-box" style="margin-bottom:20px;">
                    <div class="license-text">
                        <p><strong>Host:</strong> <?= sanitize($dbHost) ?></p>
                        <p><strong>Name:</strong> <?= sanitize($dbName) ?></p>
                        <p><strong>User:</strong> <?= sanitize($dbUser) ?></p>
                        <p><strong>Password:</strong> <?= $dbPass ? '******' : '(empty)' ?></p>
                        <p style="margin-top:10px;">Set DB_HOST, DB_NAME, DB_USER, and DB_PASS in your server environment if you want to override these defaults.</p>
                    </div>
                </div>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="form-actions">
                        <a href="setup.php?step=1" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                        <button type="submit" class="btn btn-primary">
                            Continue <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>

                <?php elseif ($step === 3): ?>
                <h2 class="setup-title"><i class="fas fa-user-shield"></i> Admin Account</h2>
                <p class="setup-desc">Create your administrator account. This account will have full access to the system.</p>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label class="form-label">Company Name (optional)</label>
                        <input type="text" name="company_name" class="form-control" placeholder="My Company" value="<?= sanitize($_POST['company_name'] ?? '') ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Admin Full Name</label>
                            <input type="text" name="admin_name" class="form-control" required value="<?= sanitize($_POST['admin_name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Admin Email</label>
                            <input type="email" name="admin_email" class="form-control" required value="<?= sanitize($_POST['admin_email'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" name="admin_password" class="form-control" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="admin_confirm" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-actions">
                        <a href="setup.php?step=2" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                        <button type="submit" class="btn btn-primary">
                            Install <i class="fas fa-check"></i>
                        </button>
                    </div>
                </form>

                <?php elseif ($step === 4): ?>
                <div class="setup-success">
                    <div class="success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h2 class="setup-title" style="text-align:center;">Installation Complete!</h2>
                    <p class="setup-desc" style="text-align:center;">ProjectTracker has been installed successfully. You can now log in with your admin credentials.</p>
                    <div class="form-actions" style="justify-content:center; border:none; padding-top:0;">
                        <a href="index.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-sign-in-alt"></i> Go to Login
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="setup-footer">
                <p>ProjectTracker v1.0.0 &middot; Built with PHP</p>
            </div>
        </div>
    </div>
</body>
</html>
