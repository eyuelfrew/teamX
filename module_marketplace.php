<?php
$pageTitle = 'Module Marketplace';
require_once __DIR__ . '/includes/header.php';
requireAdmin();

use App\Core\ModuleManager;

$moduleManager = new ModuleManager($pdo);
$modules = $moduleManager->getAvailableModules();

$error = '';
$success = '';

// Handle module actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';
        $moduleName = $_POST['module'] ?? '';
        
        try {
            switch ($action) {
                case 'install':
                    $moduleManager->install($moduleName);
                    logActivity('installed', 'module', null, "Installed module: $moduleName");
                    $success = "Module '{$moduleName}' installed successfully!";
                    break;
                case 'uninstall':
                    $moduleManager->uninstall($moduleName);
                    logActivity('uninstalled', 'module', null, "Uninstalled module: $moduleName");
                    $success = "Module '{$moduleName}' uninstalled successfully!";
                    break;
                case 'enable':
                    $moduleManager->enable($moduleName);
                    $success = "Module '{$moduleName}' enabled!";
                    break;
                case 'disable':
                    $moduleManager->disable($moduleName);
                    $success = "Module '{$moduleName}' disabled!";
                    break;
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
        
        // Refresh modules list
        $modules = $moduleManager->getAvailableModules();
    }
}

// Available premium modules (simulated marketplace)
$marketplaceModules = [
    [
        'name' => 'invoicing',
        'description' => 'Advanced invoicing with recurring invoices, payment tracking, and accounting integration',
        'version' => '2.0.0',
        'author' => 'ProjectTracker Pro',
        'price' => 49,
        'category' => 'Finance',
        'icon' => 'file-invoice-dollar',
        'features' => ['Recurring invoices', 'Payment reminders', 'Accounting export', 'Multi-currency'],
    ],
    [
        'name' => 'time-tracking',
        'description' => 'Track time spent on tasks with timers, timesheets, and billing reports',
        'version' => '1.5.0',
        'author' => 'ProjectTracker Pro',
        'price' => 39,
        'category' => 'Productivity',
        'icon' => 'clock',
        'features' => ['Timer tracking', 'Timesheet reports', 'Billable hours', 'Client billing'],
    ],
    [
        'name' => 'crm',
        'description' => 'Customer relationship management with contacts, deals, and pipeline',
        'version' => '1.0.0',
        'author' => 'ProjectTracker Pro',
        'price' => 79,
        'category' => 'Sales',
        'icon' => 'handshake',
        'features' => ['Contact management', 'Deal pipeline', 'Email integration', 'Sales reports'],
    ],
    [
        'name' => 'gantt',
        'description' => 'Gantt chart visualization for project timelines and dependencies',
        'version' => '1.2.0',
        'author' => 'ProjectTracker Pro',
        'price' => 29,
        'category' => 'Project Management',
        'icon' => 'chart-gantt',
        'features' => ['Interactive Gantt', 'Dependency arrows', 'Milestone tracking', 'Export to PDF'],
    ],
    [
        'name' => 'calendar',
        'description' => 'Advanced calendar with team scheduling, room booking, and events',
        'version' => '1.1.0',
        'author' => 'ProjectTracker Pro',
        'price' => 25,
        'category' => 'Productivity',
        'icon' => 'calendar-alt',
        'features' => ['Team calendar', 'Event management', 'Room booking', 'Google sync'],
    ],
    [
        'name' => 'document-manager',
        'description' => 'Document management with version control, approval workflows, and sharing',
        'version' => '1.0.0',
        'author' => 'ProjectTracker Pro',
        'price' => 45,
        'category' => 'Productivity',
        'icon' => 'folder-open',
        'features' => ['Version control', 'Approval workflows', 'Document sharing', 'Full-text search'],
    ],
];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-store"></i> Module Marketplace</h1>
        <p class="page-subtitle">Browse and install modules to extend functionality</p>
    </div>
    <a href="module_settings.php" class="btn btn-outline"><i class="fas fa-cog"></i> Module Settings</a>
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

<!-- Installed Modules -->
<div class="card" style="margin-bottom:24px;">
    <h3 style="font-size:16px; font-weight:600; color:var(--text-primary); margin-bottom:16px;">
        <i class="fas fa-puzzle-piece" style="color:var(--primary);"></i> Installed Modules
    </h3>
    
    <?php if (!empty($modules)): ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:16px;">
        <?php foreach ($modules as $name => $module): ?>
        <div class="card" style="border-left:4px solid <?= $module['status'] === 'active' ? '#00b894' : '#fdcb6e' ?>;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
                <div>
                    <h4 style="font-size:15px; font-weight:600; color:var(--text-primary); margin:0;">
                        <?= sanitize($module['info']['name'] ?? $name) ?>
                    </h4>
                    <p style="font-size:12px; color:var(--text-muted); margin:4px 0 0;">
                        v<?= $module['info']['version'] ?> • <?= $module['info']['author'] ?>
                    </p>
                </div>
                <span style="display:inline-block; padding:4px 10px; border-radius:12px; font-size:11px; 
                      background:<?= $module['status'] === 'active' ? 'rgba(0,184,148,0.1)' : 'rgba(253,203,110,0.1)' ?>; 
                      color:<?= $module['status'] === 'active' ? '#00b894' : '#fdcb6e' ?>;">
                    <?= $module['status'] === 'active' ? 'Active' : 'Inactive' ?>
                </span>
            </div>
            
            <p style="font-size:13px; color:var(--text-secondary); margin-bottom:16px;">
                <?= sanitize($module['info']['description'] ?? '') ?>
            </p>
            
            <div style="display:flex; gap:8px;">
                <?php if ($module['status'] === 'active'): ?>
                <form method="POST" style="display:inline;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="disable">
                    <input type="hidden" name="module" value="<?= $name ?>">
                    <button type="submit" class="btn btn-sm btn-outline" style="color:#fdcb6e; border-color:#fdcb6e;">
                        <i class="fas fa-pause"></i> Disable
                    </button>
                </form>
                <?php else: ?>
                <form method="POST" style="display:inline;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="enable">
                    <input type="hidden" name="module" value="<?= $name ?>">
                    <button type="submit" class="btn btn-sm btn-outline">
                        <i class="fas fa-play"></i> Enable
                    </button>
                </form>
                <?php endif; ?>
                
                <a href="module_settings.php?module=<?= $name ?>" class="btn btn-sm btn-outline">
                    <i class="fas fa-cog"></i> Settings
                </a>
                
                <form method="POST" style="display:inline; margin-left:auto;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="uninstall">
                    <input type="hidden" name="module" value="<?= $name ?>">
                    <button type="submit" class="btn btn-sm btn-outline" style="color:#e17055; border-color:#e17055;"
                            onclick="return confirm('Are you sure you want to uninstall this module?')">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p style="text-align:center; color:var(--text-muted); padding:20px;">No modules installed yet.</p>
    <?php endif; ?>
</div>

<!-- Available Modules (Marketplace) -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h3 style="font-size:16px; font-weight:600; color:var(--text-primary);">
            <i class="fas fa-shopping-bag" style="color:var(--primary);"></i> Available Modules
        </h3>
        <span style="font-size:13px; color:var(--text-muted);"><?= count($marketplaceModules) ?> modules available</span>
    </div>
    
    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(350px, 1fr)); gap:20px;">
        <?php foreach ($marketplaceModules as $mod): ?>
        <?php $isInstalled = isset($modules[$mod['name']]); ?>
        <div class="card" style="position:relative; overflow:hidden;">
            <?php if ($isInstalled): ?>
            <div style="position:absolute; top:12px; right:12px; padding:4px 12px; background:#00b894; color:white; border-radius:12px; font-size:11px; font-weight:500;">
                Installed
            </div>
            <?php endif; ?>
            
            <div style="display:flex; align-items:center; gap:16px; margin-bottom:16px;">
                <div style="width:56px; height:56px; border-radius:12px; background:linear-gradient(135deg, var(--primary), var(--primary-dark)); display:flex; align-items:center; justify-content:center; color:white; font-size:24px;">
                    <i class="fas fa-<?= $mod['icon'] ?>"></i>
                </div>
                <div>
                    <h4 style="font-size:16px; font-weight:600; color:var(--text-primary); margin:0;">
                        <?= sanitize(ucfirst($mod['name'])) ?>
                    </h4>
                    <p style="font-size:12px; color:var(--text-muted); margin:4px 0 0;">
                        <?= sanitize($mod['author']) ?> • v<?= $mod['version'] ?>
                    </p>
                </div>
            </div>
            
            <p style="font-size:13px; color:var(--text-secondary); margin-bottom:16px; line-height:1.5;">
                <?= sanitize($mod['description']) ?>
            </p>
            
            <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:16px;">
                <?php foreach ($mod['features'] as $feature): ?>
                <span style="display:inline-block; padding:4px 10px; background:var(--bg-input); border-radius:6px; font-size:11px; color:var(--text-secondary);">
                    <?= sanitize($feature) ?>
                </span>
                <?php endforeach; ?>
            </div>
            
            <div style="display:flex; justify-content:space-between; align-items:center; padding-top:16px; border-top:1px solid var(--border);">
                <span style="font-size:20px; font-weight:700; color:var(--primary);">
                    $<?= $mod['price'] ?>
                </span>
                
                <?php if ($isInstalled): ?>
                <span style="padding:8px 16px; background:rgba(0,184,148,0.1); color:#00b894; border-radius:8px; font-size:13px; font-weight:500;">
                    <i class="fas fa-check"></i> Installed
                </span>
                <?php else: ?>
                <form method="POST" style="display:inline;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="install">
                    <input type="hidden" name="module" value="<?= $mod['name'] ?>">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-download"></i> Install
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
