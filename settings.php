<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/settings.php';
requireLogin();
requireAdmin();

$pageTitle = 'Settings';
$action = $_GET['action'] ?? 'general';
$error = '';
$success = '';

// Handle backup download
if ($action === 'backup' && isset($_GET['download'])) {
    if (!requireAdmin()) exit;
    $backupFile = __DIR__ . '/uploads/backups/' . basename($_GET['download']);
    if (file_exists($backupFile)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($_GET['download']) . '"');
        header('Content-Length: ' . filesize($backupFile));
        readfile($backupFile);
        exit;
    }
    setFlash('error', 'Backup file not found');
    header('Location: settings.php?action=backup');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $section = $_POST['section'] ?? 'general';
        
        if ($section === 'general') {
            $settings = [
                'app_name' => trim($_POST['app_name'] ?? 'ProjectTracker'),
                'company_name' => trim($_POST['company_name'] ?? ''),
                'company_email' => trim($_POST['company_email'] ?? ''),
                'timezone' => trim($_POST['timezone'] ?? 'UTC'),
                'date_format' => trim($_POST['date_format'] ?? 'M j, Y'),
            ];
            updateSettings($settings);
            $success = 'General settings updated successfully!';
        } elseif ($section === 'features') {
            $settings = [
                'enable_notifications' => isset($_POST['enable_notifications']) ? '1' : '0',
                'enable_presence' => isset($_POST['enable_presence']) ? '1' : '0',
            ];
            updateSettings($settings);
            $success = 'Feature settings updated successfully!';
        } elseif ($section === 'websocket') {
            $settings = [
                'ws_host' => trim($_POST['ws_host'] ?? 'localhost'),
                'ws_port' => trim($_POST['ws_port'] ?? '8080'),
            ];
            updateSettings($settings);
            $success = 'WebSocket settings updated successfully!';
        } elseif ($section === 'email') {
            $settings = [
                'email_notifications' => isset($_POST['email_notifications']) ? '1' : '0',
                'email_mailer' => trim($_POST['email_mailer'] ?? 'mail'),
                'email_from' => trim($_POST['email_from'] ?? ''),
                'email_from_name' => trim($_POST['email_from_name'] ?? 'ProjectTracker'),
                'smtp_host' => trim($_POST['smtp_host'] ?? 'smtp.gmail.com'),
                'smtp_port' => trim($_POST['smtp_port'] ?? '587'),
                'smtp_username' => trim($_POST['smtp_username'] ?? ''),
                'smtp_password' => trim($_POST['smtp_password'] ?? ''),
                'smtp_encryption' => trim($_POST['smtp_encryption'] ?? 'tls'),
            ];
            updateSettings($settings);
            $success = 'Email settings updated successfully!';
        } elseif ($section === 'appearance') {
            $settings = [
                'theme_color' => trim($_POST['theme_color'] ?? '#6c5ce7'),
                'sidebar_collapsed' => isset($_POST['sidebar_collapsed']) ? '1' : '0',
                'dark_mode' => isset($_POST['dark_mode']) ? '1' : '0',
                'font_size' => trim($_POST['font_size'] ?? '14'),
                'compact_mode' => isset($_POST['compact_mode']) ? '1' : '0',
                'showavatars' => isset($_POST['showavatars']) ? '1' : '0',
            ];
            
            // Handle logo upload
            if (isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1') {
                $settings['custom_logo'] = '';
            } elseif (isset($_FILES['custom_logo']) && $_FILES['custom_logo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['custom_logo'];
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);
                
                if (in_array($mimeType, $allowedTypes) && $file['size'] <= 5 * 1024 * 1024) {
                    $uploadDir = __DIR__ . '/uploads/logos';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = 'logo_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
                    move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename);
                    $settings['custom_logo'] = 'uploads/logos/' . $filename;
                }
            }
            
            updateSettings($settings);
            $success = 'Appearance settings updated successfully!';
        } elseif ($section === 'security') {
            $settings = [
                'min_password_length' => intval($_POST['min_password_length'] ?? 8),
                'require_uppercase' => isset($_POST['require_uppercase']) ? '1' : '0',
                'require_numbers' => isset($_POST['require_numbers']) ? '1' : '0',
                'require_special' => isset($_POST['require_special']) ? '1' : '0',
                'session_timeout' => intval($_POST['session_timeout'] ?? 30),
                'max_login_attempts' => intval($_POST['max_login_attempts'] ?? 5),
                'lockout_duration' => intval($_POST['lockout_duration'] ?? 15),
            ];
            updateSettings($settings);
            $success = 'Security settings updated successfully!';
        } elseif ($section === 'maintenance') {
            $settings = [
                'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
                'maintenance_message' => trim($_POST['maintenance_message'] ?? 'System is under maintenance. Please try again later.'),
            ];
            updateSettings($settings);
            $success = 'Maintenance settings updated successfully!';
        }
        
        logActivity('updated', 'settings', null, "Updated $section settings");
        setFlash('success', $success);
        header('Location: settings.php?action=' . $section);
        exit;
    }
}

$settings = getAllSettings();
$settingsMap = [];
foreach ($settings as $s) {
    $settingsMap[$s['setting_key']] = $s;
}
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-cog"></i> Settings</h1>
        <p class="page-subtitle">Configure your ProjectTracker instance</p>
    </div>
</div>

<div class="d-flex gap-2" style="align-items:flex-start;">
    <!-- Settings Sidebar -->
    <div class="card" style="min-width:220px; padding:16px;">
        <nav>
            <a href="settings.php?action=general" class="nav-item <?= $action === 'general' ? 'active' : '' ?>">
                <i class="fas fa-info-circle"></i> <span>General</span>
            </a>
            <a href="settings.php?action=features" class="nav-item <?= $action === 'features' ? 'active' : '' ?>">
                <i class="fas fa-puzzle-piece"></i> <span>Features</span>
            </a>
            <a href="settings.php?action=websocket" class="nav-item <?= $action === 'websocket' ? 'active' : '' ?>">
                <i class="fas fa-plug"></i> <span>WebSocket</span>
            </a>
            <a href="settings.php?action=email" class="nav-item <?= $action === 'email' ? 'active' : '' ?>">
                <i class="fas fa-envelope"></i> <span>Email</span>
            </a>
            <a href="settings.php?action=appearance" class="nav-item <?= $action === 'appearance' ? 'active' : '' ?>">
                <i class="fas fa-palette"></i> <span>Appearance</span>
            </a>
            <a href="settings.php?action=security" class="nav-item <?= $action === 'security' ? 'active' : '' ?>">
                <i class="fas fa-shield-alt"></i> <span>Security</span>
            </a>
            <a href="settings.php?action=backup" class="nav-item <?= $action === 'backup' ? 'active' : '' ?>">
                <i class="fas fa-download"></i> <span>Backup & Export</span>
            </a>
            <a href="settings.php?action=audit" class="nav-item <?= $action === 'audit' ? 'active' : '' ?>">
                <i class="fas fa-history"></i> <span>Audit Log</span>
            </a>
            <a href="settings.php?action=maintenance" class="nav-item <?= $action === 'maintenance' ? 'active' : '' ?>">
                <i class="fas fa-wrench"></i> <span>Maintenance</span>
            </a>
            <a href="settings.php?action=system" class="nav-item <?= $action === 'system' ? 'active' : '' ?>">
                <i class="fas fa-server"></i> <span>System Info</span>
            </a>
        </nav>
    </div>

    <!-- Settings Content -->
    <div class="card" style="flex:1; max-width:700px;">
        <?php if ($action === 'general'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-info-circle"></i> General Settings</span>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="general">
                <div class="form-group">
                    <label class="form-label">Application Name</label>
                    <input type="text" name="app_name" class="form-control" value="<?= sanitize($settingsMap['app_name']['setting_value'] ?? 'ProjectTracker') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Company Name</label>
                    <input type="text" name="company_name" class="form-control" placeholder="Your company name" value="<?= sanitize($settingsMap['company_name']['setting_value'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Company Email</label>
                    <input type="email" name="company_email" class="form-control" placeholder="admin@company.com" value="<?= sanitize($settingsMap['company_email']['setting_value'] ?? '') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Timezone</label>
                        <select name="timezone" class="form-control">
                            <?php 
                            $timezones = ['UTC','America/New_York','America/Chicago','America/Denver','America/Los_Angeles','Europe/London','Europe/Paris','Europe/Berlin','Asia/Tokyo','Asia/Shanghai','Australia/Sydney'];
                            $current = $settingsMap['timezone']['setting_value'] ?? 'UTC';
                            foreach ($timezones as $tz): ?>
                            <option value="<?= $tz ?>" <?= $current === $tz ? 'selected' : '' ?>><?= $tz ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date Format</label>
                        <select name="date_format" class="form-control">
                            <?php 
                            $formats = ['M j, Y' => 'Jan 1, 2026', 'd/m/Y' => '01/01/2026', 'Y-m-d' => '2026-01-01', 'j M Y' => '1 Jan 2026'];
                            $current = $settingsMap['date_format']['setting_value'] ?? 'M j, Y';
                            foreach ($formats as $val => $label): ?>
                            <option value="<?= $val ?>" <?= $current === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>

        <?php elseif ($action === 'features'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-puzzle-piece"></i> Feature toggles</span>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="features">
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="enable_notifications" value="1" <?= ($settingsMap['enable_notifications']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Real-time Notifications</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Get instant notifications when tasks are assigned, updated, or completed</div>
                        </div>
                    </label>
                </div>

                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="enable_presence" value="1" <?= ($settingsMap['enable_presence']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Presence Indicators</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Show online/offline status for team members</div>
                        </div>
                    </label>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>

        <?php elseif ($action === 'websocket'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-plug"></i> WebSocket Configuration</span>
            </div>
            <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius-sm); padding:16px; margin-bottom:20px; font-size:13px; color:var(--text-secondary);">
                <i class="fas fa-info-circle" style="color:var(--info);"></i>
                WebSocket server enables real-time notifications, chat, and presence features. Run <code style="background:var(--bg-hover); padding:2px 6px; border-radius:4px;">php ws_server.php</code> to start the server.
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="websocket">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">WebSocket Host</label>
                        <input type="text" name="ws_host" class="form-control" value="<?= sanitize($settingsMap['ws_host']['setting_value'] ?? 'localhost') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">WebSocket Port</label>
                        <input type="number" name="ws_port" class="form-control" value="<?= sanitize($settingsMap['ws_port']['setting_value'] ?? '8080') ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>

        <?php elseif ($action === 'email'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-envelope"></i> Email Settings</span>
            </div>
            <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius-sm); padding:16px; margin-bottom:20px; font-size:13px; color:var(--text-secondary);">
                <i class="fas fa-info-circle" style="color:var(--info);"></i>
                Configure email notifications. Users will receive emails when tasks are assigned, projects are created, etc. Supports PHP mail() or SMTP.
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="email">
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="email_notifications" value="1" <?= ($settingsMap['email_notifications']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Enable Email Notifications</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Send emails to users when they receive notifications</div>
                        </div>
                    </label>
                </div>
                <div class="form-group">
                    <label class="form-label">Mail Method</label>
                    <select name="email_mailer" class="form-control" onchange="toggleSmtpFields(this.value)">
                        <option value="mail" <?= ($settingsMap['email_mailer']['setting_value'] ?? 'mail') === 'mail' ? 'selected' : '' ?>>PHP mail()</option>
                        <option value="smtp" <?= ($settingsMap['email_mailer']['setting_value'] ?? 'mail') === 'smtp' ? 'selected' : '' ?>>SMTP</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">From Email Address</label>
                    <input type="email" name="email_from" class="form-control" placeholder="noreply@yourdomain.com" value="<?= sanitize($settingsMap['email_from']['setting_value'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">From Name</label>
                    <input type="text" name="email_from_name" class="form-control" placeholder="ProjectTracker" value="<?= sanitize($settingsMap['email_from_name']['setting_value'] ?? 'ProjectTracker') ?>">
                </div>
                <div id="smtpFields" style="display:<?= ($settingsMap['email_mailer']['setting_value'] ?? 'mail') === 'smtp' ? 'block' : 'none' ?>;">
                    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
                        <i class="fas fa-server"></i> SMTP Configuration
                    </h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">SMTP Host</label>
                            <input type="text" name="smtp_host" class="form-control" value="<?= sanitize($settingsMap['smtp_host']['setting_value'] ?? 'smtp.gmail.com') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">SMTP Port</label>
                            <input type="number" name="smtp_port" class="form-control" value="<?= sanitize($settingsMap['smtp_port']['setting_value'] ?? '587') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">SMTP Username</label>
                            <input type="text" name="smtp_username" class="form-control" placeholder="your-email@gmail.com" value="<?= sanitize($settingsMap['smtp_username']['setting_value'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">SMTP Password</label>
                            <input type="password" name="smtp_password" class="form-control" placeholder="••••••••" value="<?= sanitize($settingsMap['smtp_password']['setting_value'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Encryption</label>
                        <select name="smtp_encryption" class="form-control">
                            <option value="tls" <?= ($settingsMap['smtp_encryption']['setting_value'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS</option>
                            <option value="ssl" <?= ($settingsMap['smtp_encryption']['setting_value'] ?? 'tls') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>
            <script>
            function toggleSmtpFields(value) {
                document.getElementById('smtpFields').style.display = value === 'smtp' ? 'block' : 'none';
            }
            </script>

        <?php elseif ($action === 'appearance'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-palette"></i> Appearance</span>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="appearance">
                
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                    <i class="fas fa-image"></i> Branding
                </h3>
                
                <div class="form-group">
                    <label class="form-label">Custom Logo</label>
                    <div style="display:flex; align-items:center; gap:16px;">
                        <div id="logoPreview" style="width:80px; height:80px; border:2px dashed var(--border); border-radius:var(--radius-sm); display:flex; align-items:center; justify-content:center; background:var(--bg-input); overflow:hidden;">
                            <?php if (!empty($settingsMap['custom_logo']['setting_value'])): ?>
                                <img src="<?= sanitize($settingsMap['custom_logo']['setting_value']) ?>" alt="Logo" style="max-width:100%; max-height:100%; object-fit:contain;">
                            <?php else: ?>
                                <i class="fas fa-cloud-upload-alt" style="font-size:24px; color:var(--text-muted);"></i>
                            <?php endif; ?>
                        </div>
                        <div style="flex:1;">
                            <input type="file" name="custom_logo" id="logoInput" accept="image/*" style="display:none;" onchange="previewLogo(this)">
                            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('logoInput').click()">
                                <i class="fas fa-upload"></i> Choose Logo
                            </button>
                            <?php if (!empty($settingsMap['custom_logo']['setting_value'])): ?>
                                <button type="button" class="btn btn-sm btn-outline" style="color:var(--danger); margin-left:8px;" onclick="removeLogo()">
                                    <i class="fas fa-trash"></i> Remove
                                </button>
                            <?php endif; ?>
                            <p style="font-size:11px; color:var(--text-muted); margin-top:8px;">Recommended: 200x200px, PNG or SVG format</p>
                            <input type="hidden" name="remove_logo" id="removeLogo" value="0">
                        </div>
                    </div>
                </div>
                
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
                    <i class="fas fa-paint-brush"></i> Colors & Theme
                </h3>
                
                <div class="form-group">
                    <label class="form-label">Theme Color</label>
                    <div style="display:flex; align-items:center; gap:16px;">
                        <input type="color" name="theme_color" class="form-control" style="width:60px; height:40px; padding:4px; cursor:pointer;" value="<?= sanitize($settingsMap['theme_color']['setting_value'] ?? '#6c5ce7') ?>" onchange="updateColorPreview(this.value)">
                        <div id="colorPreview" style="display:flex; gap:8px;">
                            <div style="width:24px; height:24px; border-radius:50%; background:<?= sanitize($settingsMap['theme_color']['setting_value'] ?? '#6c5ce7') ?>;"></div>
                            <span style="font-size:13px; color:var(--text-secondary); line-height:24px;" id="colorHex"><?= sanitize($settingsMap['theme_color']['setting_value'] ?? '#6c5ce7') ?></span>
                        </div>
                    </div>
                    <div style="display:flex; gap:8px; margin-top:8px;">
                        <button type="button" class="btn btn-sm btn-outline" onclick="setColor('#6c5ce7')" style="border-left:3px solid #6c5ce7;">Purple</button>
                        <button type="button" class="btn btn-sm btn-outline" onclick="setColor('#0984e3')" style="border-left:3px solid #0984e3;">Blue</button>
                        <button type="button" class="btn btn-sm btn-outline" onclick="setColor('#00b894')" style="border-left:3px solid #00b894;">Green</button>
                        <button type="button" class="btn btn-sm btn-outline" onclick="setColor('#e17055')" style="border-left:3px solid #e17055;">Orange</button>
                        <button type="button" class="btn btn-sm btn-outline" onclick="setColor('#d63031')" style="border-left:3px solid #d63031;">Red</button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="dark_mode" value="1" <?= ($settingsMap['dark_mode']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;" id="darkModeToggle">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Dark Mode</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Use dark color scheme for the interface</div>
                        </div>
                    </label>
                </div>
                
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
                    <i class="fas fa-text-height"></i> Typography
                </h3>
                
                <div class="form-group">
                    <label class="form-label">Base Font Size</label>
                    <div style="display:flex; align-items:center; gap:16px;">
                        <input type="range" name="font_size" id="fontSizeSlider" min="12" max="18" value="<?= sanitize($settingsMap['font_size']['setting_value'] ?? '14') ?>" style="flex:1;" oninput="updateFontSizePreview(this.value)">
                        <span id="fontSizeValue" style="min-width:40px; text-align:center; font-weight:600; color:var(--text-primary);"><?= sanitize($settingsMap['font_size']['setting_value'] ?? '14') ?>px</span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:11px; color:var(--text-muted); margin-top:4px;">
                        <span>Small</span>
                        <span>Default</span>
                        <span>Large</span>
                    </div>
                </div>
                
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
                    <i class="fas fa-th-large"></i> Layout
                </h3>
                
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="sidebar_collapsed" value="1" <?= ($settingsMap['sidebar_collapsed']['setting_value'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Collapsed Sidebar by Default</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Start with a collapsed sidebar for more content space</div>
                        </div>
                    </label>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="compact_mode" value="1" <?= ($settingsMap['compact_mode']['setting_value'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Compact Mode</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Reduce padding and spacing throughout the interface</div>
                        </div>
                    </label>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="showavatars" value="1" <?= ($settingsMap['showavatars']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Show User Avatars</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Display user avatars on task cards and lists</div>
                        </div>
                    </label>
                </div>
                
                <!-- Live Preview -->
                <div style="margin:24px 0; padding:16px; background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius-sm);">
                    <h4 style="font-size:12px; font-weight:600; color:var(--text-muted); text-transform:uppercase; margin-bottom:12px;">Live Preview</h4>
                    <div id="previewCard" style="padding:16px; background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius-sm); border-left:4px solid <?= sanitize($settingsMap['theme_color']['setting_value'] ?? '#6c5ce7') ?>;">
                        <div style="font-weight:600; color:var(--text-primary); margin-bottom:4px;">Sample Task Card</div>
                        <div style="font-size:13px; color:var(--text-secondary);">This is how content will appear with your chosen settings.</div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>
            
            <script>
            function previewLogo(input) {
                if (input.files && input.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.getElementById('logoPreview').innerHTML = '<img src="' + e.target.result + '" alt="Logo" style="max-width:100%; max-height:100%; object-fit:contain;">';
                    };
                    reader.readAsDataURL(input.files[0]);
                }
            }
            
            function removeLogo() {
                document.getElementById('logoPreview').innerHTML = '<i class="fas fa-cloud-upload-alt" style="font-size:24px; color:var(--text-muted);"></i>';
                document.getElementById('removeLogo').value = '1';
                document.getElementById('logoInput').value = '';
            }
            
            function setColor(color) {
                document.querySelector('input[name="theme_color"]').value = color;
                updateColorPreview(color);
            }
            
            function updateColorPreview(color) {
                document.getElementById('colorHex').textContent = color;
                document.querySelector('#colorPreview > div').style.background = color;
                document.getElementById('previewCard').style.borderLeftColor = color;
            }
            
            function updateFontSizePreview(size) {
                document.getElementById('fontSizeValue').textContent = size + 'px';
                document.getElementById('previewCard').style.fontSize = size + 'px';
            }
            </script>

        <?php elseif ($action === 'security'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-shield-alt"></i> Security Settings</span>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="security">
                
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                    <i class="fas fa-key"></i> Password Policy
                </h3>
                <div class="form-group">
                    <label class="form-label">Minimum Password Length</label>
                    <input type="number" name="min_password_length" class="form-control" min="6" max="32" value="<?= sanitize($settingsMap['min_password_length']['setting_value'] ?? '8') ?>">
                </div>
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="require_uppercase" value="1" <?= ($settingsMap['require_uppercase']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:500; color:var(--text-primary);">Require Uppercase Letters</div>
                        </div>
                    </label>
                </div>
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="require_numbers" value="1" <?= ($settingsMap['require_numbers']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:500; color:var(--text-primary);">Require Numbers</div>
                        </div>
                    </label>
                </div>
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="require_special" value="1" <?= ($settingsMap['require_special']['setting_value'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:500; color:var(--text-primary);">Require Special Characters</div>
                        </div>
                    </label>
                </div>
                
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
                    <i class="fas fa-clock"></i> Session & Login Security
                </h3>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Session Timeout (minutes)</label>
                        <input type="number" name="session_timeout" class="form-control" min="5" max="1440" value="<?= sanitize($settingsMap['session_timeout']['setting_value'] ?? '30') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Login Attempts</label>
                        <input type="number" name="max_login_attempts" class="form-control" min="3" max="20" value="<?= sanitize($settingsMap['max_login_attempts']['setting_value'] ?? '5') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Lockout Duration (minutes)</label>
                    <input type="number" name="lockout_duration" class="form-control" min="5" max="60" value="<?= sanitize($settingsMap['lockout_duration']['setting_value'] ?? '15') ?>">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>

        <?php elseif ($action === 'backup'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-download"></i> Backup & Export</span>
            </div>
            <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius-sm); padding:16px; margin-bottom:20px; font-size:13px; color:var(--text-secondary);">
                <i class="fas fa-info-circle" style="color:var(--info);"></i>
                Create backups of your database and export project data. Backups are stored in the uploads/backups directory.
            </div>
            
            <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                <i class="fas fa-database"></i> Database Backup
            </h3>
            <div style="display:flex; gap:12px; margin-bottom:24px;">
                <button type="button" class="btn btn-primary" onclick="createBackup('full')">
                    <i class="fas fa-download"></i> Full Backup
                </button>
                <button type="button" class="btn btn-outline" onclick="createBackup('schema')">
                    <i class="fas fa-code"></i> Schema Only
                </button>
            </div>
            <div id="backupResult" style="display:none; margin-bottom:20px;"></div>
            
            <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                <i class="fas fa-file-export"></i> Data Export
            </h3>
            <div style="display:grid; grid-template-columns:repeat(2, 1fr); gap:12px;">
                <button type="button" class="btn btn-outline" onclick="exportData('projects')">
                    <i class="fas fa-folder"></i> Export Projects (JSON)
                </button>
                <button type="button" class="btn btn-outline" onclick="exportData('tasks')">
                    <i class="fas fa-tasks"></i> Export Tasks (JSON)
                </button>
                <button type="button" class="btn btn-outline" onclick="exportData('members')">
                    <i class="fas fa-users"></i> Export Members (CSV)
                </button>
                <button type="button" class="btn btn-outline" onclick="exportData('reports')">
                    <i class="fas fa-chart-bar"></i> Export Reports (CSV)
                </button>
            </div>
            
            <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
                <i class="fas fa-history"></i> Recent Backups
            </h3>
            <div id="backupsList" style="color:var(--text-muted); font-size:13px;">Loading backups...</div>
            
            <script>
            async function createBackup(type) {
                const result = document.getElementById('backupResult');
                result.style.display = 'block';
                result.innerHTML = '<div style="padding:12px; background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius-sm);"><i class="fas fa-spinner fa-spin"></i> Creating ' + type + ' backup...</div>';
                
                try {
                    const formData = new FormData();
                    formData.append('action', 'create_backup');
                    formData.append('type', type);
                    formData.append('csrf_token', '<?= generateCsrfToken() ?>');
                    const res = await fetch('api/backup.php', { method: 'POST', body: formData });
                    const data = await res.json();
                    
                    if (data.success) {
                        result.innerHTML = '<div style="padding:12px; background:var(--success-light, rgba(16,185,129,0.1)); border:1px solid var(--success, #10b981); border-radius:var(--radius-sm); color:var(--success, #10b981);"><i class="fas fa-check-circle"></i> ' + data.message + ' <a href="settings.php?action=backup&download=' + encodeURIComponent(data.filename) + '" style="color:inherit; text-decoration:underline;">Download</a></div>';
                        loadBackups();
                    } else {
                        result.innerHTML = '<div style="padding:12px; background:var(--danger-light, rgba(239,68,68,0.1)); border:1px solid var(--danger, #ef4444); border-radius:var(--radius-sm); color:var(--danger, #ef4444);"><i class="fas fa-times-circle"></i> ' + (data.error || 'Failed to create backup') + '</div>';
                    }
                } catch (e) {
                    result.innerHTML = '<div style="padding:12px; background:var(--danger-light, rgba(239,68,68,0.1)); border:1px solid var(--danger, #ef4444); border-radius:var(--radius-sm); color:var(--danger, #ef4444);"><i class="fas fa-times-circle"></i> Network error</div>';
                }
            }
            
            async function exportData(type) {
                window.location.href = 'api/export.php?type=' + type + '&csrf_token=<?= generateCsrfToken() ?>';
            }
            
            async function loadBackups() {
                try {
                    const res = await fetch('api/backup.php?action=list');
                    const data = await res.json();
                    const el = document.getElementById('backupsList');
                    if (data.backups && data.backups.length > 0) {
                        el.innerHTML = data.backups.map(b => '<div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius-sm); margin-bottom:8px;"><div><i class="fas fa-file-archive" style="color:var(--accent); margin-right:8px;"></i>' + b.name + '<span style="color:var(--text-muted); font-size:11px; margin-left:8px;">' + b.size + '</span></div><a href="settings.php?action=backup&download=' + encodeURIComponent(b.name) + '" class="btn btn-sm btn-outline"><i class="fas fa-download"></i></a></div>').join('');
                    } else {
                        el.innerHTML = 'No backups found';
                    }
                } catch (e) {
                    document.getElementById('backupsList').innerHTML = 'Failed to load backups';
                }
            }
            loadBackups();
            </script>

        <?php elseif ($action === 'audit'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-history"></i> Audit Log</span>
            </div>
            <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius-sm); padding:16px; margin-bottom:20px; font-size:13px; color:var(--text-secondary);">
                <i class="fas fa-info-circle" style="color:var(--info);"></i>
                View system activity and user actions. Logs are retained for 180 days.
            </div>
            
            <div style="display:flex; gap:12px; margin-bottom:16px; flex-wrap:wrap;">
                <select id="auditFilter" class="form-control" style="width:150px; height:36px;" onchange="loadAuditLog()">
                    <option value="">All Actions</option>
                    <option value="created">Created</option>
                    <option value="updated">Updated</option>
                    <option value="deleted">Deleted</option>
                    <option value="login">Login</option>
                    <option value="logout">Logout</option>
                </select>
                <select id="auditUser" class="form-control" style="width:150px; height:36px;" onchange="loadAuditLog()">
                    <option value="">All Users</option>
                    <?php
                    $auditUsers = $pdo->query("SELECT DISTINCT u.id, u.name FROM activity_logs al JOIN users u ON al.user_id = u.id ORDER BY u.name")->fetchAll();
                    foreach ($auditUsers as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= sanitize($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div id="auditLog" style="max-height:500px; overflow-y:auto;">Loading...</div>
            
            <script>
            async function loadAuditLog() {
                const filter = document.getElementById('auditFilter').value;
                const userId = document.getElementById('auditUser').value;
                const el = document.getElementById('auditLog');
                el.innerHTML = '<div style="text-align:center; padding:20px; color:var(--text-muted);"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
                
                try {
                    let url = 'api/audit.php?limit=50';
                    if (filter) url += '&action=' + filter;
                    if (userId) url += '&user_id=' + userId;
                    
                    const res = await fetch(url);
                    const data = await res.json();
                    
                    if (data.logs && data.logs.length > 0) {
                        el.innerHTML = data.logs.map(log => {
                            const icon = log.action.includes('create') ? 'fa-plus-circle' : log.action.includes('update') ? 'fa-edit' : log.action.includes('delete') ? 'fa-trash' : log.action.includes('login') ? 'fa-sign-in-alt' : 'fa-circle';
                            const color = log.action.includes('delete') ? 'var(--danger)' : log.action.includes('create') ? 'var(--success)' : 'var(--text-muted)';
                            return '<div style="display:flex; gap:12px; padding:12px; border-bottom:1px solid var(--border);"><div style="width:24px; height:24px; border-radius:50%; background:var(--bg-input); display:flex; align-items:center; justify-content:center; flex-shrink:0;"><i class="fas ' + icon + '" style="font-size:11px; color:' + color + ';"></i></div><div style="flex:1; min-width:0;"><div style="font-size:13px; color:var(--text-primary);"><strong>' + (log.user_name || 'System') + '</strong> ' + log.description + '</div><div style="font-size:11px; color:var(--text-muted); margin-top:2px;">' + new Date(log.created_at).toLocaleString() + '</div></div></div>';
                        }).join('');
                    } else {
                        el.innerHTML = '<div style="text-align:center; padding:40px; color:var(--text-muted);">No activity found</div>';
                    }
                } catch (e) {
                    el.innerHTML = '<div style="text-align:center; padding:40px; color:var(--danger);">Failed to load audit log</div>';
                }
            }
            loadAuditLog();
            </script>

        <?php elseif ($action === 'maintenance'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-wrench"></i> Maintenance Mode</span>
            </div>
            <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius-sm); padding:16px; margin-bottom:20px; font-size:13px; color:var(--text-secondary);">
                <i class="fas fa-info-circle" style="color:var(--info);"></i>
                When maintenance mode is enabled, non-admin users will see a maintenance message. Admins can still access the system.
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="maintenance">
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="maintenance_mode" value="1" <?= ($settingsMap['maintenance_mode']['setting_value'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Enable Maintenance Mode</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Restrict access to admin users only</div>
                        </div>
                    </label>
                </div>
                <div class="form-group">
                    <label class="form-label">Maintenance Message</label>
                    <textarea name="maintenance_message" class="form-control" rows="3" placeholder="System is under maintenance. Please try again later."><?= sanitize($settingsMap['maintenance_message']['setting_value'] ?? '') ?></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>

        <?php elseif ($action === 'system'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-server"></i> System Information</span>
            </div>
            <div style="display:grid; gap:16px;">
                <div style="display:grid; grid-template-columns:200px 1fr; gap:8px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm);">
                    <span style="font-weight:600; color:var(--text-secondary);">PHP Version</span>
                    <span><?= PHP_VERSION ?></span>
                </div>
                <div style="display:grid; grid-template-columns:200px 1fr; gap:8px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm);">
                    <span style="font-weight:600; color:var(--text-secondary);">MySQL Driver</span>
                    <span><?= implode(', ', PDO::getAvailableDrivers()) ?></span>
                </div>
                <div style="display:grid; grid-template-columns:200px 1fr; gap:8px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm);">
                    <span style="font-weight:600; color:var(--text-secondary);">App Version</span>
                    <span><?= APP_VERSION ?></span>
                </div>
                <div style="display:grid; grid-template-columns:200px 1fr; gap:8px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm);">
                    <span style="font-weight:600; color:var(--text-secondary);">Installed At</span>
                    <span><?= defined('INSTALLED_AT') ? INSTALLED_AT : 'N/A' ?></span>
                </div>
                <div style="display:grid; grid-template-columns:200px 1fr; gap:8px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm);">
                    <span style="font-weight:600; color:var(--text-secondary);">Memory Limit</span>
                    <span><?= ini_get('memory_limit') ?></span>
                </div>
                <div style="display:grid; grid-template-columns:200px 1fr; gap:8px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm);">
                    <span style="font-weight:600; color:var(--text-secondary);">Upload Max Size</span>
                    <span><?= ini_get('upload_max_filesize') ?></span>
                </div>
                <div style="display:grid; grid-template-columns:200px 1fr; gap:8px; padding:12px; background:var(--bg-input); border-radius:var(--radius-sm);">
                    <span style="font-weight:600; color:var(--text-secondary);">WebSocket Status</span>
                    <span id="wsStatus" style="color:var(--warning);"><i class="fas fa-spinner fa-spin"></i> Checking...</span>
                </div>
            </div>
            
            <!-- Cleanup Section -->
            <div style="margin-top:24px; padding-top:20px; border-top:1px solid var(--border);">
                <h3 style="font-size:16px; font-weight:600; color:var(--text-primary); margin-bottom:12px;"><i class="fas fa-broom"></i> Database Cleanup</h3>
                <p style="font-size:13px; color:var(--text-secondary); margin-bottom:16px;">Remove old data to keep your database clean. This will delete read notifications older than 30 days, chat messages older than 90 days, and activity logs older than 180 days.</p>
                <button type="button" class="btn btn-secondary" onclick="runCleanup()" id="cleanupBtn">
                    <i class="fas fa-broom"></i> Run Cleanup Now
                </button>
                <div id="cleanupResult" style="margin-top:12px; font-size:13px; display:none;"></div>
            </div>
            <script>
            async function runCleanup() {
                const btn = document.getElementById('cleanupBtn');
                const result = document.getElementById('cleanupResult');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Running...';
                result.style.display = 'none';
                
                try {
                    const formData = new FormData();
                    formData.append('csrf_token', '<?= generateCsrfToken() ?>');
                    const res = await fetch('api/cleanup.php', { method: 'POST', body: formData });
                    const data = await res.json();
                    
                    result.style.display = 'block';
                    if (data.success) {
                        result.innerHTML = '<div style="padding:12px; background:var(--success-light); border:1px solid var(--success); border-radius:var(--radius-sm); color:var(--success);"><i class="fas fa-check-circle"></i> ' + data.message + ' — Deleted ' + data.total_deleted + ' records</div>';
                    } else {
                        result.innerHTML = '<div style="padding:12px; background:var(--danger-light); border:1px solid var(--danger); border-radius:var(--radius-sm); color:var(--danger);"><i class="fas fa-times-circle"></i> ' + data.error + '</div>';
                    }
                } catch (e) {
                    result.style.display = 'block';
                    result.innerHTML = '<div style="padding:12px; background:var(--danger-light); border:1px solid var(--danger); border-radius:var(--radius-sm); color:var(--danger);"><i class="fas fa-times-circle"></i> Network error</div>';
                }
                
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-broom"></i> Run Cleanup Now';
            }
            </script>
            <script>
            (function() {
                var wsHost = '<?= $settingsMap['ws_host']['setting_value'] ?? 'localhost' ?>';
                var wsPort = '<?= $settingsMap['ws_port']['setting_value'] ?? '8080' ?>';
                var el = document.getElementById('wsStatus');
                try {
                    var ws = new WebSocket('ws://' + wsHost + ':' + wsPort);
                    ws.onopen = function() {
                        el.innerHTML = '<span style="color:var(--success);"><i class="fas fa-circle"></i> Connected & Running</span>';
                        ws.close();
                    };
                    ws.onerror = function() {
                        el.innerHTML = '<span style="color:var(--danger);"><i class="fas fa-times-circle"></i> Not Running</span>';
                    };
                    setTimeout(function() {
                        if (el.textContent.includes('Checking')) {
                            el.innerHTML = '<span style="color:var(--danger);"><i class="fas fa-times-circle"></i> Not Running</span>';
                        }
                    }, 3000);
                } catch(e) {
                    el.innerHTML = '<span style="color:var(--danger);"><i class="fas fa-times-circle"></i> Not Running</span>';
                }
            })();
            </script>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
