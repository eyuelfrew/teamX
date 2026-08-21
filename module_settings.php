<?php
$pageTitle = 'Module Settings';
require_once __DIR__ . '/includes/header.php';
requireAdmin();

use App\Core\ModuleManager;

$moduleManager = new ModuleManager($pdo);
$selectedModule = $_GET['module'] ?? '';
$modules = $moduleManager->getAvailableModules();

$error = '';
$success = '';

// Get selected module info
$moduleInfo = null;
$moduleSettings = [];

if ($selectedModule && isset($modules[$selectedModule])) {
    $moduleInfo = $modules[$selectedModule];
    $moduleSettings = $moduleManager->getSettings($selectedModule);
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $module = $_POST['module'] ?? '';
        $settings = $_POST['settings'] ?? [];
        
        try {
            $moduleManager->updateSettings($module, $settings);
            logActivity('updated', 'module_settings', null, "Updated settings for module: $module");
            $success = "Settings updated for module: $module";
            $moduleSettings = $settings;
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Default settings structure for each module type
$moduleDefaults = [
    'projects' => [
        'allow_guest_access' => ['type' => 'boolean', 'label' => 'Allow guest access to projects', 'default' => false],
        'default_status' => ['type' => 'select', 'label' => 'Default project status', 'options' => ['planning', 'active', 'on_hold'], 'default' => 'planning'],
        'require_approval' => ['type' => 'boolean', 'label' => 'Require approval for new projects', 'default' => false],
    ],
    'tasks' => [
        'auto_assign' => ['type' => 'boolean', 'label' => 'Auto-assign tasks to project creator', 'default' => false],
        'notify_on_complete' => ['type' => 'boolean', 'label' => 'Notify project owner on task completion', 'default' => true],
        'require_due_date' => ['type' => 'boolean', 'label' => 'Require due date for tasks', 'default' => false],
    ],
    'finance' => [
        'currency' => ['type' => 'select', 'label' => 'Currency', 'options' => ['USD', 'EUR', 'GBP', 'JPY'], 'default' => 'USD'],
        'fiscal_year_start' => ['type' => 'select', 'label' => 'Fiscal year start month', 'options' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'], 'default' => 'January'],
        'show_budgets_to_members' => ['type' => 'boolean', 'label' => 'Show budget info to non-admin members', 'default' => false],
    ],
    'team' => [
        'allow_self_registration' => ['type' => 'boolean', 'label' => 'Allow users to register themselves', 'default' => false],
        'default_role' => ['type' => 'select', 'label' => 'Default role for new members', 'options' => ['member', 'viewer'], 'default' => 'member'],
        'require_email_verification' => ['type' => 'boolean', 'label' => 'Require email verification', 'default' => false],
    ],
];

// Get settings for selected module or use defaults
$settingsConfig = $moduleDefaults[$selectedModule] ?? [];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-cog"></i> Module Settings</h1>
        <p class="page-subtitle">Configure installed modules</p>
    </div>
    <a href="module_marketplace.php" class="btn btn-outline"><i class="fas fa-store"></i> Marketplace</a>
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

<div style="display:grid; grid-template-columns:250px 1fr; gap:20px;">
    <!-- Module List Sidebar -->
    <div class="card">
        <h4 style="font-size:13px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:12px;">
            Installed Modules
        </h4>
        
        <div style="display:flex; flex-direction:column; gap:4px;">
            <?php foreach ($modules as $name => $mod): ?>
            <a href="?module=<?= $name ?>" 
               style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:8px; text-decoration:none; 
                      <?= $selectedModule === $name ? 'background:var(--primary); color:white;' : 'color:var(--text-primary); background:var(--bg-input);' ?>"
               onmouseover="if(this.style.background !== 'rgb(108, 92, 231)') this.style.background='var(--bg-hover)'"
               onmouseout="if(this.style.background !== 'rgb(108, 92, 231)') this.style.background='var(--bg-input)'">
                <i class="fas fa-puzzle-piece" style="font-size:14px;"></i>
                <div style="flex:1;">
                    <div style="font-size:13px; font-weight:500;"><?= sanitize(ucfirst($name)) ?></div>
                    <div style="font-size:11px; opacity:0.7;">v<?= $mod['info']['version'] ?></div>
                </div>
                <?php if ($mod['status'] === 'active'): ?>
                <span style="width:8px; height:8px; border-radius:50%; background:#00b894;"></span>
                <?php else: ?>
                <span style="width:8px; height:8px; border-radius:50%; background:#fdcb6e;"></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Settings Panel -->
    <div class="card">
        <?php if ($selectedModule && $moduleInfo): ?>
        <div style="display:flex; align-items:center; gap:16px; margin-bottom:24px; padding-bottom:20px; border-bottom:1px solid var(--border);">
            <div style="width:64px; height:64px; border-radius:12px; background:linear-gradient(135deg, var(--primary), var(--primary-dark)); display:flex; align-items:center; justify-content:center; color:white; font-size:28px;">
                <i class="fas fa-puzzle-piece"></i>
            </div>
            <div>
                <h3 style="font-size:18px; font-weight:600; color:var(--text-primary); margin:0;">
                    <?= sanitize(ucfirst($selectedModule)) ?>
                </h3>
                <p style="font-size:13px; color:var(--text-muted); margin:4px 0 0;">
                    v<?= $moduleInfo['info']['version'] ?> • <?= $moduleInfo['info']['author'] ?>
                </p>
            </div>
            <div style="margin-left:auto;">
                <span style="display:inline-block; padding:6px 14px; border-radius:20px; font-size:12px; font-weight:500; 
                      background:<?= $moduleInfo['status'] === 'active' ? 'rgba(0,184,148,0.1)' : 'rgba(253,203,110,0.1)' ?>; 
                      color:<?= $moduleInfo['status'] === 'active' ? '#00b894' : '#fdcb6e' ?>;">
                    <?= $moduleInfo['status'] === 'active' ? 'Active' : 'Inactive' ?>
                </span>
            </div>
        </div>
        
        <p style="font-size:14px; color:var(--text-secondary); margin-bottom:24px;">
            <?= sanitize($moduleInfo['info']['description']) ?>
        </p>
        
        <?php if (!empty($settingsConfig)): ?>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="module" value="<?= $selectedModule ?>">
            
            <h4 style="font-size:14px; font-weight:600; color:var(--text-primary); margin-bottom:16px;">
                <i class="fas fa-sliders-h"></i> Configuration
            </h4>
            
            <?php foreach ($settingsConfig as $key => $config): ?>
            <div class="form-group">
                <label class="form-label" style="font-size:13px;">
                    <?= sanitize($config['label']) ?>
                </label>
                
                <?php if ($config['type'] === 'boolean'): ?>
                <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                    <input type="checkbox" name="settings[<?= $key ?>]" value="1" 
                           <?= ($moduleSettings[$key] ?? $config['default']) ? 'checked' : '' ?>
                           style="width:18px; height:18px; accent-color:var(--primary);">
                    <span style="font-size:13px; color:var(--text-secondary);">
                        <?= $config['label'] ?>
                    </span>
                </label>
                
                <?php elseif ($config['type'] === 'select'): ?>
                <select name="settings[<?= $key ?>]" class="form-control">
                    <?php foreach ($config['options'] as $opt): ?>
                    <option value="<?= $opt ?>" <?= ($moduleSettings[$key] ?? $config['default']) === $opt ? 'selected' : '' ?>>
                        <?= sanitize(ucfirst($opt)) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                
                <?php elseif ($config['type'] === 'text'): ?>
                <input type="text" name="settings[<?= $key ?>]" class="form-control" 
                       value="<?= sanitize($moduleSettings[$key] ?? $config['default'] ?? '') ?>">
                
                <?php elseif ($config['type'] === 'number'): ?>
                <input type="number" name="settings[<?= $key ?>]" class="form-control" 
                       value="<?= $moduleSettings[$key] ?? $config['default'] ?? 0 ?>">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <div class="form-actions" style="margin-top:24px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
            </div>
        </form>
        <?php else: ?>
        <div style="text-align:center; padding:40px; color:var(--text-muted);">
            <i class="fas fa-cog" style="font-size:32px; margin-bottom:12px; opacity:0.5;"></i>
            <p>No configurable settings for this module.</p>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div style="text-align:center; padding:60px; color:var(--text-muted);">
            <i class="fas fa-mouse-pointer" style="font-size:48px; margin-bottom:16px; opacity:0.3;"></i>
            <h3 style="color:var(--text-secondary); margin-bottom:8px;">Select a Module</h3>
            <p>Choose a module from the list to configure its settings.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
