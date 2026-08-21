<?php
$pageTitle = 'Team';
require_once __DIR__ . '/includes/header.php';
requirePermission('team.view');

$deptFilter = $_GET['department'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$where = "1=1";
$params = [];

if ($deptFilter) { $where .= " AND m.department = ?"; $params[] = $deptFilter; }
if ($statusFilter) { $where .= " AND m.status = ?"; $params[] = $statusFilter; }
if ($search) { $where .= " AND (m.name LIKE ? OR m.email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("SELECT m.*,
    (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id) as task_count,
    (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id AND status = 'done') as done_count
    FROM members m WHERE $where ORDER BY m.name");
$stmt->execute($params);
$members = $stmt->fetchAll();

$departments = $pdo->query("SELECT DISTINCT department FROM members WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Team Members</h1>
        <p class="page-subtitle"><?= count($members) ?> members</p>
    </div>
    <?php if (hasPermission('team.create')): ?>
    <a href="member_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Member</a>
    <?php endif; ?>
</div>

<div class="filters">
    <form method="GET" class="d-flex gap-1 align-center" style="flex-wrap:wrap; width:100%;">
        <div class="filter-group">
            <select name="department" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                <option value="<?= $d ?>" <?= $deptFilter === $d ? 'selected' : '' ?>><?= $d ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <select name="status" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="filter-group" style="flex:1;">
            <input type="text" name="search" placeholder="Search members..." value="<?= sanitize($search) ?>" class="form-control" style="width:100%;">
        </div>
        <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search"></i></button>
    </form>
</div>

<?php if (empty($members)): ?>
<div class="empty-state">
    <i class="fas fa-users"></i>
    <h3>No team members found</h3>
    <p>Add your first team member to get started.</p>
    <?php if (hasPermission('team.create')): ?>
    <a href="member_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Member</a>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="team-grid">
    <?php foreach ($members as $m): ?>
    <div class="member-card">
        <div class="member-avatar" style="background: <?= $m['avatar_color'] ?>">
            <?= getInitials($m['name']) ?>
        </div>
        <div class="member-name"><?= sanitize($m['name']) ?></div>
        <div class="member-role"><?= sanitize($m['role_title'] ?? 'No Role') ?></div>
        <div class="member-dept"><?= sanitize($m['department'] ?? 'No Department') ?></div>
        <div class="d-flex gap-1" style="justify-content:center; margin-bottom:12px;">
            <span class="badge badge-<?= $m['status'] ?>"><?= ucfirst($m['status']) ?></span>
            <span class="text-muted" style="font-size:12px;"><?= $m['task_count'] ?> tasks &middot; <?= $m['done_count'] ?> done</span>
        </div>
        <div class="d-flex" style="justify-content:center; gap:8px; margin-top:8px; padding-top:12px; border-top:1px solid var(--border);">
            <a href="mailto:<?= sanitize($m['email']) ?>" class="btn-icon" title="Email"><i class="fas fa-envelope"></i></a>
            <?php if ($m['phone']): ?>
            <a href="tel:<?= sanitize($m['phone']) ?>" class="btn-icon" title="Call"><i class="fas fa-phone"></i></a>
            <?php endif; ?>
            <a href="member_edit.php?id=<?= $m['id'] ?>" class="btn-icon" title="Edit"><i class="fas fa-pen"></i></a>
            <form method="POST" action="member_delete.php" style="display:inline;" onsubmit="return confirm('Delete this member?')">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <?= csrfField() ?>
                <button type="submit" class="btn-icon danger" title="Delete"><i class="fas fa-trash"></i></button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
