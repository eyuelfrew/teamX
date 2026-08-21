<?php
$pageTitle = 'Organization Chart';
require_once __DIR__ . '/includes/header.php';
requirePermission('departments.view');

// Get all members with their reporting structure
$members = $pdo->query("
    SELECT m.*, 
           d.name as department_name,
           p.name as position_name, p.level as position_level,
           rm.name as manager_name, rm.id as manager_id,
           CONCAT(COALESCE(d.name, 'Unassigned'), ' - ', COALESCE(p.name, 'No Position')) as full_position
    FROM members m
    LEFT JOIN departments d ON m.department_id = d.id
    LEFT JOIN positions p ON m.position_id = p.id
    LEFT JOIN members rm ON m.reports_to = rm.id
    WHERE m.status = 'active'
    ORDER BY COALESCE(p.level, 0) DESC, m.name ASC
")->fetchAll();

// Group by department
$departments = [];
foreach ($members as $member) {
    $dept = $member['department_name'] ?? 'Unassigned';
    if (!isset($departments[$dept])) {
        $departments[$dept] = [];
    }
    $departments[$dept][] = $member;
}

// Get top-level members (no manager)
$topLevel = array_filter($members, function($m) { return empty($m['manager_id']); });

// Build hierarchy for tree view
function buildTree($members, $parentId = null) {
    $tree = [];
    foreach ($members as $member) {
        if ($member['reports_to'] == $parentId) {
            $member['children'] = buildTree($members, $member['id']);
            $tree[] = $member;
        }
    }
    usort($tree, function($a, $b) {
        return ($b['position_level'] ?? 0) - ($a['position_level'] ?? 0);
    });
    return $tree;
}

$hierarchy = buildTree($members);

// Helper to render tree node
function renderNode($member, $level = 0) {
    $marginLeft = $level * 40;
    $hasChildren = !empty($member['children']);
    $avatarColor = $member['avatar_color'] ?? '#6c5ce7';
    $initials = strtoupper(substr($member['name'], 0, 1));
    if (strpos($member['name'], ' ') !== false) {
        $parts = explode(' ', $member['name']);
        $initials = strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
    }
    
    echo "<div style='margin-left:{$marginLeft}px; margin-bottom:8px;'>";
    echo "<div class='card' style='display:inline-flex; align-items:center; gap:12px; padding:12px 16px; margin-bottom:4px; border-left:3px solid $avatarColor;'>";
    echo "<div style='width:36px; height:36px; border-radius:50%; background:$avatarColor; display:flex; align-items:center; justify-content:center; color:white; font-size:14px; font-weight:600;'>$initials</div>";
    echo "<div>";
    echo "<div style='font-weight:600; font-size:14px; color:var(--text-primary);'>{$member['name']}</div>";
    echo "<div style='font-size:12px; color:var(--text-muted);'>" . ($member['position_name'] ?? 'No Position') . " • " . ($member['department_name'] ?? 'Unassigned') . "</div>";
    echo "</div>";
    echo "<a href='member_view.php?id={$member['id']}' style='margin-left:8px; color:var(--primary); font-size:12px;'><i class='fas fa-external-link-alt'></i></a>";
    echo "</div>";
    
    if ($hasChildren) {
        echo "<div style='border-left:2px solid var(--border); margin-left:16px; padding-left:16px;'>";
        foreach ($member['children'] as $child) {
            renderNode($child, 0);
        }
        echo "</div>";
    }
    
    echo "</div>";
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-sitemap"></i> Organization Chart</h1>
        <p class="page-subtitle">Company structure and reporting lines</p>
    </div>
    <div style="display:flex; gap:10px;">
        <button onclick="toggleView()" class="btn btn-outline" id="viewToggle">
            <i class="fas fa-list"></i> Switch to List View
        </button>
    </div>
</div>

<!-- Stats -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="card" style="text-align:center;">
        <div style="font-size:28px; font-weight:700; color:var(--primary);"><?= count($members) ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Total Employees</div>
    </div>
    <div class="card" style="text-align:center;">
        <div style="font-size:28px; font-weight:700; color:var(--primary);"><?= count($departments) ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Departments</div>
    </div>
    <div class="card" style="text-align:center;">
        <div style="font-size:28px; font-weight:700; color:var(--primary);"><?= count($topLevel) ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Top Level</div>
    </div>
    <div class="card" style="text-align:center;">
        <?php
        $avgReportees = count($members) > 0 ? count($members) / max(1, count(array_filter($members, function($m) { return !empty($m['manager_id']); }))) : 0;
        ?>
        <div style="font-size:28px; font-weight:700; color:var(--primary);"><?= number_format($avgReportees, 1) ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Avg Reportees</div>
    </div>
</div>

<!-- Tree View -->
<div id="treeView" class="card">
    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
        <i class="fas fa-project-diagram"></i> Hierarchy View
    </h3>
    
    <?php if (!empty($hierarchy)): ?>
    <div style="padding:16px; overflow-x:auto;">
        <?php foreach ($hierarchy as $member): ?>
            <?php renderNode($member); ?>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p style="text-align:center; color:var(--text-muted); padding:40px;">No employees found. <a href="member_create.php" style="color:var(--primary);">Add team members</a></p>
    <?php endif; ?>
</div>

<!-- List View (hidden by default) -->
<div id="listView" class="card" style="display:none;">
    <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
        <i class="fas fa-list"></i> Department View
    </h3>
    
    <?php foreach ($departments as $deptName => $deptMembers): ?>
    <div style="margin-bottom:24px;">
        <h4 style="font-size:14px; font-weight:600; color:var(--text-primary); margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid var(--border);">
            <i class="fas fa-building" style="color:var(--primary);"></i> <?= sanitize($deptName) ?>
            <span style="font-size:12px; color:var(--text-muted); font-weight:400;">(<?= count($deptMembers) ?> members)</span>
        </h4>
        
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:12px;">
            <?php foreach ($deptMembers as $m): ?>
            <div class="card" style="padding:12px; display:flex; align-items:center; gap:12px;">
                <?php
                $avatarColor = $m['avatar_color'] ?? '#6c5ce7';
                $initials = strtoupper(substr($m['name'], 0, 1));
                if (strpos($m['name'], ' ') !== false) {
                    $parts = explode(' ', $m['name']);
                    $initials = strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
                }
                ?>
                <div style="width:40px; height:40px; border-radius:50%; background:<?= $avatarColor ?>; display:flex; align-items:center; justify-content:center; color:white; font-size:14px; font-weight:600;">
                    <?= $initials ?>
                </div>
                <div style="flex:1;">
                    <div style="font-weight:600; font-size:14px; color:var(--text-primary);"><?= sanitize($m['name']) ?></div>
                    <div style="font-size:12px; color:var(--text-muted);">
                        <?= $m['position_name'] ? sanitize($m['position_name']) : 'No Position' ?>
                        <?php if ($m['manager_name']): ?>
                        • Reports to: <?= sanitize($m['manager_name']) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="member_view.php?id=<?= $m['id'] ?>" style="color:var(--primary);"><i class="fas fa-external-link-alt"></i></a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<script>
let isTreeView = true;

function toggleView() {
    isTreeView = !isTreeView;
    document.getElementById('treeView').style.display = isTreeView ? 'block' : 'none';
    document.getElementById('listView').style.display = isTreeView ? 'none' : 'block';
    
    const btn = document.getElementById('viewToggle');
    if (isTreeView) {
        btn.innerHTML = '<i class="fas fa-list"></i> Switch to List View';
    } else {
        btn.innerHTML = '<i class="fas fa-project-diagram"></i> Switch to Tree View';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
