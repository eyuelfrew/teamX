<?php
$pageTitle = 'Departments';
require_once __DIR__ . '/includes/header.php';
requirePermission('departments.view');

$deptFilter = $_GET['parent'] ?? '';
$search = $_GET['search'] ?? '';

// Get departments with hierarchy
$query = "SELECT d.*, 
          m.name as manager_name, m.avatar_color as manager_color,
          h.name as head_name,
          (SELECT COUNT(*) FROM members WHERE department_id = d.id) as member_count,
          (SELECT COUNT(*) FROM departments WHERE parent_id = d.id) as child_count,
          (SELECT COALESCE(SUM(budget), 0) FROM departments WHERE parent_id = d.id) as child_budget_sum
          FROM departments d
          LEFT JOIN members m ON d.manager_id = m.id
          LEFT JOIN members h ON d.head_id = h.id
          WHERE d.status = 'active'";
$params = [];

if ($deptFilter) {
    $query .= " AND d.parent_id = ?";
    $params[] = $deptFilter;
}

if ($search) {
    $query .= " AND (d.name LIKE ? OR d.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY d.name ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$departments = $stmt->fetchAll();

// Get parent departments for hierarchy
$parentDepts = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();

// Get breadcrumb for current parent
$breadcrumb = [];
if ($deptFilter) {
    $currentId = $deptFilter;
    while ($currentId) {
        $parent = $pdo->prepare("SELECT id, name, parent_id FROM departments WHERE id = ?");
        $parent->execute([$currentId]);
        $parentDept = $parent->fetch();
        if ($parentDept) {
            array_unshift($breadcrumb, $parentDept);
            $currentId = $parentDept['parent_id'];
        } else {
            break;
        }
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-sitemap"></i> Departments</h1>
        <p class="page-subtitle">Manage organizational structure and hierarchy</p>
    </div>
    <div style="display:flex; gap:10px;">
        <?php if ($deptFilter): ?>
        <a href="departments.php" class="btn btn-outline"><i class="fas fa-arrow-up"></i> Root Level</a>
        <?php endif; ?>
        <a href="department_reports.php" class="btn btn-outline"><i class="fas fa-chart-pie"></i> Reports</a>
        <a href="department_create.php<?= $deptFilter ? "?parent_id=$deptFilter" : '' ?>" class="btn btn-primary"><i class="fas fa-plus"></i> New Department</a>
    </div>
</div>

<!-- Breadcrumb -->
<?php if (!empty($breadcrumb)): ?>
<div style="margin-bottom:16px; display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text-muted);">
    <a href="departments.php" style="color:var(--primary); text-decoration:none;"><i class="fas fa-home"></i> Root</a>
    <?php foreach ($breadcrumb as $bc): ?>
        <i class="fas fa-chevron-right" style="font-size:10px;"></i>
        <?php if ($bc['id'] == $deptFilter): ?>
            <span style="color:var(--text-primary); font-weight:500;"><?= sanitize($bc['name']) ?></span>
        <?php else: ?>
            <a href="departments.php?parent=<?= $bc['id'] ?>" style="color:var(--primary); text-decoration:none;"><?= sanitize($bc['name']) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Search -->
<div class="card" style="margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px; align-items:center;">
        <?php if ($deptFilter): ?>
        <input type="hidden" name="parent" value="<?= sanitize($deptFilter) ?>">
        <?php endif; ?>
        <input type="text" name="search" class="form-control" placeholder="Search departments..." value="<?= sanitize($search) ?>" style="flex:1;">
        <button type="submit" class="btn btn-outline"><i class="fas fa-search"></i> Search</button>
        <?php if ($search): ?>
        <a href="departments.php<?= $deptFilter ? "?parent=$deptFilter" : '' ?>" class="btn btn-outline"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Departments Grid -->
<div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:16px;">
    <?php foreach ($departments as $dept): ?>
    <div class="card" style="transition: transform 0.2s, box-shadow 0.2s; cursor:pointer;" 
         onclick="window.location='departments.php?parent=<?= $dept['id'] ?>'"
         onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)'"
         onmouseout="this.style.transform=''; this.style.boxShadow=''">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:48px; height:48px; border-radius:12px; background:linear-gradient(135deg, var(--primary), var(--primary-dark)); display:flex; align-items:center; justify-content:center; color:white; font-size:20px;">
                    <i class="fas fa-building"></i>
                </div>
                <div>
                    <h3 style="margin:0; font-size:16px; font-weight:600; color:var(--text-primary);"><?= sanitize($dept['name']) ?></h3>
                    <?php if ($dept['manager_name']): ?>
                    <p style="margin:2px 0 0; font-size:12px; color:var(--text-muted);">Manager: <?= sanitize($dept['manager_name']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="dropdown" style="position:relative;">
                <button class="btn btn-icon" onclick="event.stopPropagation(); toggleDropdown(this)" style="width:32px; height:32px; padding:0;">
                    <i class="fas fa-ellipsis-v"></i>
                </button>
                <div class="dropdown-menu" style="display:none; position:absolute; right:0; top:100%; background:var(--bg-card); border:1px solid var(--border); border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.15); min-width:140px; z-index:100;">
                    <a href="department_edit.php?id=<?= $dept['id'] ?>" class="dropdown-item" onclick="event.stopPropagation()"><i class="fas fa-edit"></i> Edit</a>
                    <a href="department_delete.php?id=<?= $dept['id'] ?>" class="dropdown-item text-danger" onclick="event.stopPropagation(); return confirm('Delete this department?')"><i class="fas fa-trash"></i> Delete</a>
                </div>
            </div>
        </div>
        
        <?php if ($dept['description']): ?>
        <p style="font-size:13px; color:var(--text-secondary); margin:0 0 12px; line-height:1.5;"><?= nl2br(sanitize($dept['description'])) ?></p>
        <?php endif; ?>
        
        <div style="display:flex; gap:16px; font-size:12px; color:var(--text-muted); padding-top:12px; border-top:1px solid var(--border);">
            <span><i class="fas fa-users"></i> <?= $dept['member_count'] ?> Members</span>
            <?php if ($dept['child_count'] > 0): ?>
            <span><i class="fas fa-folder"></i> <?= $dept['child_count'] ?> Sub-depts</span>
            <?php endif; ?>
            <?php if ($dept['budget'] > 0 || $dept['child_budget_sum'] > 0): ?>
            <span><i class="fas fa-dollar-sign"></i> $<?= number_format($dept['budget'] + $dept['child_budget_sum'], 0) ?></span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php if (empty($departments)): ?>
    <div class="card" style="grid-column: 1 / -1; text-align:center; padding:48px;">
        <i class="fas fa-sitemap" style="font-size:48px; color:var(--text-muted); margin-bottom:16px;"></i>
        <h3 style="color:var(--text-secondary); margin-bottom:8px;">No Departments Found</h3>
        <p style="color:var(--text-muted); margin-bottom:20px;">Create your first department to organize your company structure.</p>
        <a href="department_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create Department</a>
    </div>
    <?php endif; ?>
</div>

<!-- Stats Summary -->
<div class="card" style="margin-top:24px;">
    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
        <i class="fas fa-chart-bar"></i> Summary
    </h3>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:16px;">
        <div style="text-align:center;">
            <div style="font-size:24px; font-weight:700; color:var(--primary);"><?= count($departments) ?></div>
            <div style="font-size:12px; color:var(--text-muted);">Departments</div>
        </div>
        <div style="text-align:center;">
            <?php
            $totalMembers = array_sum(array_column($departments, 'member_count'));
            ?>
            <div style="font-size:24px; font-weight:700; color:var(--primary);"><?= $totalMembers ?></div>
            <div style="font-size:12px; color:var(--text-muted);">Team Members</div>
        </div>
        <div style="text-align:center;">
            <?php
            $totalBudget = array_sum(array_column($departments, 'budget'));
            ?>
            <div style="font-size:24px; font-weight:700; color:var(--primary);">$<?= number_format($totalBudget, 0) ?></div>
            <div style="font-size:12px; color:var(--text-muted);">Total Budget</div>
        </div>
    </div>
</div>

<script>
function toggleDropdown(btn) {
    const menu = btn.nextElementSibling;
    const isVisible = menu.style.display === 'block';
    
    // Close all dropdowns
    document.querySelectorAll('.dropdown-menu').forEach(m => m.style.display = 'none');
    
    if (!isVisible) {
        menu.style.display = 'block';
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-menu').forEach(m => m.style.display = 'none');
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
