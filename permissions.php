<?php
$pageTitle = 'Permissions';
require_once __DIR__ . '/includes/header.php';
requireAdmin();

$roles = ['admin', 'member'];
$selectedRole = $_GET['role'] ?? 'member';
$error = '';
$success = '';

// Handle permission updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $role = $_POST['role'] ?? '';
        $permissions = $_POST['permissions'] ?? [];
        
        if (!in_array($role, $roles)) {
            $error = 'Invalid role.';
        } else {
            if (setRolePermissions($role, $permissions)) {
                // Clear all users' permission caches for this role
                clearPermissionCache();
                logActivity('updated', 'permissions', null, "Updated permissions for role: $role");
                $success = "Permissions updated for $role role!";
            } else {
                $error = 'Failed to update permissions.';
            }
        }
    }
}

// Get all permissions grouped by category
$allPermissions = $pdo->query("SELECT * FROM permissions ORDER BY category, name")->fetchAll();
$permissionsByCategory = [];
foreach ($allPermissions as $p) {
    $permissionsByCategory[$p['category']][] = $p;
}

// Get current role permissions
$currentPermissions = [];
if (in_array($selectedRole, $roles)) {
    $currentPermissions = $pdo->prepare("SELECT permission_id FROM role_permissions WHERE role = ?");
    $currentPermissions->execute([$selectedRole]);
    $currentPermissions = $currentPermissions->fetchAll(PDO::FETCH_COLUMN);
}

// Get user counts per role
$roleCounts = $pdo->query("SELECT role, COUNT(*) as cnt FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_BY, 'role');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-shield-alt"></i> Permissions</h1>
        <p class="page-subtitle">Manage role-based access control</p>
    </div>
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

<!-- Role Tabs -->
<div style="display:flex; gap:10px; margin-bottom:24px;">
    <?php foreach ($roles as $role): ?>
    <a href="?role=<?= $role ?>" 
       class="btn <?= $selectedRole === $role ? 'btn-primary' : 'btn-outline' ?>"
       style="min-width:120px;">
        <i class="fas fa-<?= $role === 'admin' ? 'crown' : 'user' ?>"></i>
        <?= ucfirst($role) ?>
        <span style="font-size:11px; opacity:0.7; margin-left:4px;">
            (<?= $roleCounts[$role]['cnt'] ?? 0 ?> users)
        </span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Permissions Form -->
<form method="POST">
    <?= csrfField() ?>
    <input type="hidden" name="role" value="<?= $selectedRole ?>">
    
    <div class="card" style="margin-bottom:24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3 style="font-size:16px; font-weight:600; color:var(--text-primary);">
                <i class="fas fa-<?= $selectedRole === 'admin' ? 'crown' : 'user' ?>" 
                   style="color:<?= $selectedRole === 'admin' ? '#e17055' : '#0984e3' ?>"></i>
                <?= ucfirst($selectedRole) ?> Role Permissions
            </h3>
            <div style="display:flex; gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="selectAll()">Select All</button>
                <button type="button" class="btn btn-outline btn-sm" onclick="deselectAll()">Deselect All</button>
            </div>
        </div>
        
        <p style="font-size:13px; color:var(--text-muted); margin-bottom:20px;">
            Configure what users with the <strong><?= $selectedRole ?></strong> role can do in the system.
        </p>
        
        <!-- Permissions by Category -->
        <?php foreach ($permissionsByCategory as $category => $permissions): ?>
        <div style="margin-bottom:24px; padding-bottom:20px; border-bottom:1px solid var(--border);">
            <h4 style="font-size:14px; font-weight:600; color:var(--primary); margin-bottom:12px; text-transform:uppercase; letter-spacing:0.5px;">
                <i class="fas fa-<?= $category === 'projects' ? 'folder' : ($category === 'tasks' ? 'check-circle' : ($category === 'team' ? 'users' : ($category === 'finance' ? 'dollar-sign' : ($category === 'settings' ? 'cog' : 'layer-group')))) ?>"></i>
                <?= ucfirst($category) ?>
            </h4>
            
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:12px;">
                <?php foreach ($permissions as $perm): ?>
                <label style="display:flex; align-items:center; gap:12px; padding:12px; background:var(--bg-input); border-radius:8px; border:1px solid var(--border); cursor:pointer; transition:all 0.2s;"
                       onmouseover="this.style.borderColor='var(--primary)'" 
                       onmouseout="this.style.borderColor='var(--border)'">
                    <input type="checkbox" name="permissions[]" value="<?= $perm['id'] ?>" 
                           class="perm-checkbox"
                           <?= in_array($perm['id'], $currentPermissions) ? 'checked' : '' ?>
                           style="width:18px; height:18px; accent-color:var(--primary);">
                    <div>
                        <div style="font-size:13px; font-weight:500; color:var(--text-primary);"><?= sanitize($perm['name']) ?></div>
                        <div style="font-size:11px; color:var(--text-muted);"><?= sanitize($perm['description']) ?></div>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
            <a href="?role=<?= $selectedRole ?>" class="btn btn-secondary">Reset</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Permissions</button>
        </div>
    </div>
</form>

<!-- Permission Summary -->
<div class="card">
    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
        <i class="fas fa-info-circle"></i> Permission Summary
    </h3>
    
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid var(--border);">
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted);">Category</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted);">Total</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:#e17055;">Admin</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:#0984e3;">Member</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $adminPerms = getRolePermissions('admin');
                $memberPerms = getRolePermissions('member');
                $adminPermNames = array_column($adminPerms, 'name');
                $memberPermNames = array_column($memberPerms, 'name');
                
                foreach ($permissionsByCategory as $category => $perms): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:12px; font-weight:500; color:var(--text-primary);"><?= ucfirst($category) ?></td>
                    <td style="padding:12px; text-align:center; color:var(--text-muted);"><?= count($perms) ?></td>
                    <td style="padding:12px; text-align:center;">
                        <?php
                        $catCount = 0;
                        foreach ($perms as $p) {
                            if (in_array($p['name'], $adminPermNames)) $catCount++;
                        }
                        ?>
                        <span style="color:#e17055;"><?= $catCount ?>/<?= count($perms) ?></span>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <?php
                        $catCount = 0;
                        foreach ($perms as $p) {
                            if (in_array($p['name'], $memberPermNames)) $catCount++;
                        }
                        ?>
                        <span style="color:#0984e3;"><?= $catCount ?>/<?= count($perms) ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function selectAll() {
    document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = true);
}

function deselectAll() {
    document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = false);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
