<?php
$pageTitle = 'User Management';
require_once __DIR__ . '/includes/header.php';
requireAdmin();

$search = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? '';

// Build query
$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($roleFilter) {
    $where .= " AND u.role = ?";
    $params[] = $roleFilter;
}

// Get users with member info
$query = "SELECT u.*, 
          m.id as member_id, m.role_title, m.department, m.status as member_status,
          (SELECT COUNT(*) FROM projects WHERE created_by = u.id) as project_count,
          (SELECT COUNT(*) FROM tasks t JOIN members mem ON t.assigned_to = mem.id WHERE mem.user_id = u.id) as task_count,
          (SELECT MAX(last_seen) FROM user_presence WHERE user_id = u.id) as last_seen
          FROM users u
          LEFT JOIN members m ON u.id = m.user_id
          $where
          ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$adminCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$memberCount = $totalUsers - $adminCount;
$activeCount = $pdo->query("SELECT COUNT(*) FROM user_presence WHERE status = 'online'")->fetchColumn();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-users-cog"></i> User Management</h1>
        <p class="page-subtitle"><?= $totalUsers ?> total users</p>
    </div>
    <a href="user_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add User</a>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="card" style="border-left:4px solid var(--primary); text-align:center;">
        <div style="font-size:24px; font-weight:700; color:var(--primary);"><?= $totalUsers ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Total Users</div>
    </div>
    <div class="card" style="border-left:4px solid #e17055; text-align:center;">
        <div style="font-size:24px; font-weight:700; color:#e17055;"><?= $adminCount ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Admins</div>
    </div>
    <div class="card" style="border-left:4px solid #0984e3; text-align:center;">
        <div style="font-size:24px; font-weight:700; color:#0984e3;"><?= $memberCount ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Members</div>
    </div>
    <div class="card" style="border-left:4px solid #00b894; text-align:center;">
        <div style="font-size:24px; font-weight:700; color:#00b894;"><?= $activeCount ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Online Now</div>
    </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="text" name="search" class="form-control" placeholder="Search users..." value="<?= sanitize($search) ?>" style="width:250px;">
        
        <select name="role" class="form-control" style="width:150px;">
            <option value="">All Roles</option>
            <?php foreach (getSystemRoles() as $roleKey => $roleDetail): ?>
            <option value="<?= $roleKey ?>" <?= $roleFilter === $roleKey ? 'selected' : '' ?>><?= sanitize($roleDetail['label']) ?></option>
            <?php endforeach; ?>
        </select>
        
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($search || $roleFilter): ?>
        <a href="users.php" class="btn btn-outline"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Users Table -->
<div class="card">
    <?php if (!empty($users)): ?>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid var(--border);">
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">User</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Role</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Title</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Department</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Projects</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Tasks</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Status</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:12px;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div style="width:40px; height:40px; border-radius:50%; background:<?= $u['avatar_color'] ?>; display:flex; align-items:center; justify-content:center; color:white; font-size:14px; font-weight:600;">
                                <?= strtoupper(substr($u['name'], 0, 2)) ?>
                            </div>
                            <div>
                                <div style="font-weight:600; font-size:14px; color:var(--text-primary);"><?= sanitize($u['name']) ?></div>
                                <div style="font-size:12px; color:var(--text-muted);"><?= sanitize($u['email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="padding:12px;">
                        <?php $rInfo = roleInfo($u['role']); ?>
                        <span style="display:inline-block; padding:4px 10px; border-radius:12px; font-size:11px; font-weight:500; 
                              background:<?= $rInfo['color'] ?>1a; 
                              color:<?= $rInfo['color'] ?>;">
                            <i class="fas fa-<?= $rInfo['icon'] ?>" style="margin-right:3px; font-size:10px;"></i>
                            <?= sanitize($rInfo['label']) ?>
                        </span>
                    </td>
                    <td style="padding:12px; font-size:13px; color:var(--text-muted);"><?= sanitize($u['role_title'] ?? '-') ?></td>
                    <td style="padding:12px; font-size:13px; color:var(--text-muted);"><?= sanitize($u['department'] ?? '-') ?></td>
                    <td style="padding:12px; text-align:center; font-size:14px; color:var(--text-primary);"><?= $u['project_count'] ?></td>
                    <td style="padding:12px; text-align:center; font-size:14px; color:var(--text-primary);"><?= $u['task_count'] ?></td>
                    <td style="padding:12px; text-align:center;">
                        <?php if ($u['last_seen'] && strtotime($u['last_seen']) > strtotime('-5 minutes')): ?>
                        <span style="display:inline-block; padding:4px 10px; border-radius:12px; font-size:11px; background:rgba(0,184,148,0.1); color:#00b894;">
                            <i class="fas fa-circle" style="font-size:6px; margin-right:4px;"></i> Online
                        </span>
                        <?php else: ?>
                        <span style="display:inline-block; padding:4px 10px; border-radius:12px; font-size:11px; background:var(--bg-input); color:var(--text-muted);">
                            Offline
                        </span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <a href="user_edit.php?id=<?= $u['id'] ?>" style="color:var(--primary); margin:0 4px;" title="Edit"><i class="fas fa-edit"></i></a>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <a href="user_delete.php?id=<?= $u['id'] ?>" style="color:#e17055; margin:0 4px;" title="Delete" onclick="return confirm('Delete this user?')"><i class="fas fa-trash"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div style="text-align:center; padding:48px;">
        <i class="fas fa-users" style="font-size:48px; color:var(--text-muted); margin-bottom:16px;"></i>
        <h3 style="color:var(--text-secondary); margin-bottom:8px;">No Users Found</h3>
        <p style="color:var(--text-muted); margin-bottom:20px;">No users match your search criteria.</p>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
