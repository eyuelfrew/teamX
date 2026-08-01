<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireAdmin();

$pageTitle = 'Settings';
$action = $_GET['action'] ?? 'general';
$error = '';
$success = '';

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
                'enable_chat' => isset($_POST['enable_chat']) ? '1' : '0',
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
        } elseif ($section === 'appearance') {
            $settings = [
                'theme_color' => trim($_POST['theme_color'] ?? '#6c5ce7'),
                'sidebar_collapsed' => isset($_POST['sidebar_collapsed']) ? '1' : '0',
            ];
            updateSettings($settings);
            $success = 'Appearance settings updated successfully!';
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
            <a href="settings.php?action=appearance" class="nav-item <?= $action === 'appearance' ? 'active' : '' ?>">
                <i class="fas fa-palette"></i> <span>Appearance</span>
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
                        <input type="checkbox" name="enable_chat" value="1" <?= ($settingsMap['enable_chat']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Team Chat</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Enable real-time messaging between team members</div>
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

        <?php elseif ($action === 'appearance'): ?>
            <div class="card-header">
                <span class="card-title"><i class="fas fa-palette"></i> Appearance</span>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="appearance">
                <div class="form-group">
                    <label class="form-label">Theme Color</label>
                    <div class="d-flex gap-1 align-center">
                        <input type="color" name="theme_color" class="form-control" style="width:60px; height:40px; padding:4px; cursor:pointer;" value="<?= sanitize($settingsMap['theme_color']['setting_value'] ?? '#6c5ce7') ?>">
                        <span style="font-size:13px; color:var(--text-secondary);">Choose the primary accent color for the application</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border);">
                        <input type="checkbox" name="sidebar_collapsed" value="1" <?= ($settingsMap['sidebar_collapsed']['setting_value'] ?? '0') === '1' ? 'checked' : '' ?> style="width:18px; height:18px;">
                        <div>
                            <div style="font-weight:600; color:var(--text-primary);">Collapsed Sidebar by Default</div>
                            <div style="font-size:13px; color:var(--text-secondary); margin-top:4px;">Start with a collapsed sidebar for more content space</div>
                        </div>
                    </label>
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
