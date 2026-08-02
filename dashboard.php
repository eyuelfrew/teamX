<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$userId = $_SESSION['user_id'];

// Get current user's member ID (tasks.assigned_to references members.id)
$memberStmt = $pdo->prepare("SELECT id FROM members WHERE user_id = ?");
$memberStmt->execute([$userId]);
$userMember = $memberStmt->fetch();
$userMemberId = $userMember ? $userMember['id'] : 0;

$stats = [];
// Global stats
$stats['total_projects'] = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$stats['active_projects'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'active'")->fetchColumn();
$stats['total_tasks'] = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$stats['completed_tasks'] = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'done'")->fetchColumn();
$stats['in_progress_tasks'] = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'in_progress'")->fetchColumn();
$stats['todo_tasks'] = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'todo'")->fetchColumn();
$stats['team_count'] = $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
$stats['overdue_tasks'] = $pdo->query("SELECT COUNT(*) FROM tasks WHERE due_date < CURDATE() AND status != 'done'")->fetchColumn();

// User-specific stats
$myStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?");
$myStmt->execute([$userMemberId]);
$stats['my_tasks'] = $myStmt->fetchColumn();

$myDoneStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'done'");
$myDoneStmt->execute([$userMemberId]);
$stats['my_done'] = $myDoneStmt->fetchColumn();

$myInProgressStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'in_progress'");
$myInProgressStmt->execute([$userMemberId]);
$stats['my_in_progress'] = $myInProgressStmt->fetchColumn();

$myTodoStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'todo'");
$myTodoStmt->execute([$userMemberId]);
$stats['my_todo'] = $myTodoStmt->fetchColumn();

$myOverdueStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND due_date < CURDATE() AND status != 'done'");
$myOverdueStmt->execute([$userMemberId]);
$stats['my_overdue'] = $myOverdueStmt->fetchColumn();

$myCompletionRate = $stats['my_tasks'] > 0 ? round(($stats['my_done'] / $stats['my_tasks']) * 100) : 0;
$completionRate = $stats['total_tasks'] > 0 ? round(($stats['completed_tasks'] / $stats['total_tasks']) * 100) : 0;

$projectStatuses = $pdo->query("SELECT status, COUNT(*) as cnt FROM projects GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$taskStatuses = $pdo->query("SELECT status, COUNT(*) as cnt FROM tasks GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$recentActivity = $pdo->query("SELECT al.*, u.name as user_name FROM activity_log al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 10")->fetchAll();

$myUpcomingStmt = $pdo->prepare("SELECT t.*, p.name as project_name FROM tasks t JOIN projects p ON t.project_id = p.id WHERE t.assigned_to = ? AND t.status != 'done' AND t.due_date IS NOT NULL ORDER BY t.due_date ASC LIMIT 5");
$myUpcomingStmt->execute([$userMemberId]);
$upcomingTasks = $myUpcomingStmt->fetchAll();

$myProjectsStmt = $pdo->prepare("SELECT DISTINCT p.*, 
    (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND assigned_to = ?) as my_tasks,
    (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND assigned_to = ? AND status = 'done') as my_done,
    (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as total_tasks,
    (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'done') as done_tasks
    FROM projects p 
    INNER JOIN tasks t ON t.project_id = p.id 
    WHERE t.assigned_to = ? 
    ORDER BY p.priority DESC, p.created_at DESC LIMIT 5");
$myProjectsStmt->execute([$userMemberId, $userMemberId, $userMemberId]);
$myProjects = $myProjectsStmt->fetchAll();

// My Team: members who share projects with the current user
$myTeamStmt = $pdo->prepare("SELECT DISTINCT m.id, m.name, m.email, m.role_title, m.department, m.avatar_color, m.status,
    (SELECT COUNT(*) FROM tasks WHERE assigned_to = m.id AND status != 'done') as active_tasks
    FROM members m
    INNER JOIN tasks t ON t.assigned_to = m.id
    INNER JOIN tasks t2 ON t2.project_id = t.project_id AND t2.assigned_to = ?
    WHERE m.id != ? AND m.status = 'active'
    ORDER BY m.name ASC LIMIT 10");
$myTeamStmt->execute([$userMemberId, $userMemberId]);
$myTeam = $myTeamStmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Welcome back, <?= sanitize($currentUser['name']) ?></p>
    </div>
    <div class="d-flex gap-1">
        <a href="project_create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Project</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent-light); color:var(--accent);">
            <i class="fas fa-folder-open"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_projects'] ?></div>
            <div class="stat-label">Total Projects</div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> <?= $stats['active_projects'] ?> active</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--success-light); color:var(--success);">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_tasks'] ?></div>
            <div class="stat-label">Total Tasks</div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> <?= $completionRate ?>% complete</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--info-light); color:var(--info);">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['team_count'] ?></div>
            <div class="stat-label">Team Members</div>
            <div class="stat-change"><i class="fas fa-circle" style="font-size:8px;"></i> All active</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--danger-light); color:var(--danger);">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['overdue_tasks'] ?></div>
            <div class="stat-label">Overdue Tasks</div>
            <div class="stat-change <?= $stats['overdue_tasks'] > 0 ? 'down' : '' ?>">
                <i class="fas fa-<?= $stats['overdue_tasks'] > 0 ? 'arrow-down' : 'check' ?>"></i>
                <?= $stats['overdue_tasks'] > 0 ? 'Needs attention' : 'All on track' ?>
            </div>
        </div>
    </div>
</div>

<!-- My Tasks Section -->
<div class="stats-grid">
    <div class="stat-card" style="border-left: 3px solid var(--accent);">
        <div class="stat-icon" style="background:var(--accent-light); color:var(--accent);">
            <i class="fas fa-user-check"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['my_tasks'] ?></div>
            <div class="stat-label">My Tasks</div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> <?= $myCompletionRate ?>% complete</div>
        </div>
    </div>
    <div class="stat-card" style="border-left: 3px solid var(--info);">
        <div class="stat-icon" style="background:var(--info-light); color:var(--info);">
            <i class="fas fa-spinner"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['my_in_progress'] ?></div>
            <div class="stat-label">In Progress</div>
            <div class="stat-change"><i class="fas fa-circle" style="font-size:8px;"></i> Working on</div>
        </div>
    </div>
    <div class="stat-card" style="border-left: 3px solid var(--warning);">
        <div class="stat-icon" style="background:var(--warning-light); color:var(--warning);">
            <i class="fas fa-list-check"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['my_todo'] ?></div>
            <div class="stat-label">To Do</div>
            <div class="stat-change"><i class="fas fa-clock"></i> Pending</div>
        </div>
    </div>
    <div class="stat-card" style="border-left: 3px solid var(--danger);">
        <div class="stat-icon" style="background:var(--danger-light); color:var(--danger);">
            <i class="fas fa-exclamation-circle"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['my_overdue'] ?></div>
            <div class="stat-label">My Overdue</div>
            <div class="stat-change <?= $stats['my_overdue'] > 0 ? 'down' : '' ?>">
                <i class="fas fa-<?= $stats['my_overdue'] > 0 ? 'arrow-down' : 'check' ?>"></i>
                <?= $stats['my_overdue'] > 0 ? 'Past due' : 'All on track' ?>
            </div>
        </div>
    </div>
</div>

<div class="charts-grid">
    <div class="card">
        <div class="card-header">
            <span class="card-title">Project Status</span>
        </div>
        <div class="chart-container">
            <canvas id="projectStatusChart"></canvas>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <span class="card-title">Task Distribution</span>
        </div>
        <div class="chart-container">
            <canvas id="taskStatusChart"></canvas>
        </div>
    </div>
</div>

<!-- My Team Section -->
<div class="card" style="margin-bottom:28px;">
    <div class="card-header">
        <span class="card-title">My Team</span>
        <a href="team.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <?php if (empty($myTeam)): ?>
        <div class="empty-state" style="padding:30px;">
            <p>No team members on your projects yet</p>
        </div>
    <?php else: ?>
        <div style="display:flex; flex-wrap:wrap; gap:16px; padding:20px;">
            <?php foreach ($myTeam as $member): ?>
            <div style="display:flex; align-items:center; gap:12px; padding:10px 16px; background:var(--bg-input); border-radius:var(--radius-sm); min-width:220px;">
                <div style="width:40px; height:40px; border-radius:50%; background:<?= sanitize($member['avatar_color']) ?>; color:white; display:flex; align-items:center; justify-content:center; font-weight:600; font-size:14px; flex-shrink:0;">
                    <?= strtoupper(substr($member['name'], 0, 2)) ?>
                </div>
                <div style="min-width:0;">
                    <div style="font-weight:600; font-size:14px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        <?= sanitize($member['name']) ?>
                    </div>
                    <div style="font-size:12px; color:var(--text-muted);">
                        <?= sanitize($member['role_title'] ?: 'Member') ?>
                        <?php if ($member['active_tasks'] > 0): ?>
                            &middot; <span style="color:var(--accent);"><?= $member['active_tasks'] ?> active tasks</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="d-flex gap-2" style="margin-bottom:28px; flex-wrap:wrap;">
    <div class="card" style="flex:2; min-width:400px;">
        <div class="card-header">
            <span class="card-title">My Projects</span>
            <a href="projects.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <?php if (empty($myProjects)): ?>
            <div class="empty-state" style="padding:30px;">
                <p>No projects assigned to you yet</p>
            </div>
        <?php else: ?>
            <?php foreach ($myProjects as $p): 
                $pct = $p['my_tasks'] > 0 ? round(($p['my_done'] / $p['my_tasks']) * 100) : 0;
            ?>
            <a href="project_view.php?id=<?= $p['id'] ?>" style="display:block; text-decoration:none; color:inherit; padding:14px 0; border-bottom:1px solid var(--border);">
                <div class="d-flex align-center" style="justify-content:space-between; margin-bottom:8px;">
                    <div>
                        <span style="font-weight:600; font-size:14px;"><?= sanitize($p['name']) ?></span>
                        <span class="badge badge-<?= $p['priority'] ?>" style="margin-left:8px;"><?= ucfirst($p['priority']) ?></span>
                    </div>
                    <span style="font-size:13px; color:var(--text-muted);"><?= $p['my_done'] ?>/<?= $p['my_tasks'] ?> my tasks</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill <?= $pct == 100 ? 'success' : ($pct > 50 ? '' : 'warning') ?>" style="width:<?= $pct ?>%"></div>
                </div>
            </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card" style="flex:1; min-width:280px;">
        <div class="card-header">
            <span class="card-title">Recent Activity</span>
        </div>
        <div class="activity-feed">
            <?php foreach ($recentActivity as $act): ?>
            <div class="activity-item">
                <div class="activity-dot" style="background: <?= $act['action'] === 'created' ? 'var(--success)' : ($act['action'] === 'completed' ? 'var(--accent)' : 'var(--info)') ?>"></div>
                <div>
                    <div class="activity-text">
                        <strong><?= sanitize($act['user_name'] ?? 'System') ?></strong>
                        <?= $act['action'] ?> <?= $act['entity_type'] ?>
                        <strong><?= sanitize($act['details'] ?? '') ?></strong>
                    </div>
                    <div class="activity-time"><?= date('M j, g:i A', strtotime($act['created_at'])) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($recentActivity)): ?>
            <p class="text-muted" style="text-align:center; padding:20px;">No recent activity</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">My Upcoming Tasks</span>
        <a href="tasks.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Project</th>
                    <th>Priority</th>
                    <th>Due Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($upcomingTasks as $t): ?>
                <tr>
                    <td>
                        <a href="task_edit.php?id=<?= $t['id'] ?>" style="color:var(--text-primary); text-decoration:none; font-weight:500;">
                            <?= sanitize($t['title']) ?>
                        </a>
                    </td>
                    <td class="text-muted"><?= sanitize($t['project_name']) ?></td>
                    <td><span class="badge badge-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
                    <td class="text-muted"><?= date('M j, Y', strtotime($t['due_date'])) ?></td>
                    <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst(str_replace('_', ' ', $t['status'])) ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($upcomingTasks)): ?>
                <tr><td colspan="5" class="text-muted" style="text-align:center; padding:30px;">No upcoming tasks</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const projectCtx = document.getElementById('projectStatusChart');
    if (projectCtx) {
        new Chart(projectCtx, {
            type: 'doughnut',
            data: {
                labels: ['Planning', 'Active', 'On Hold', 'Completed'],
                datasets: [{
                    data: [
                        <?= $projectStatuses['planning'] ?? 0 ?>,
                        <?= $projectStatuses['active'] ?? 0 ?>,
                        <?= $projectStatuses['on_hold'] ?? 0 ?>,
                        <?= $projectStatuses['completed'] ?? 0 ?>
                    ],
                    backgroundColor: ['#0984e3', '#00b894', '#fdcb6e', '#6c5ce7'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#9498a8', padding: 16, usePointStyle: true, font: { size: 12 } }
                    }
                }
            }
        });
    }

    const taskCtx = document.getElementById('taskStatusChart');
    if (taskCtx) {
        new Chart(taskCtx, {
            type: 'doughnut',
            data: {
                labels: ['To Do', 'In Progress', 'Review', 'Done'],
                datasets: [{
                    data: [
                        <?= $taskStatuses['todo'] ?? 0 ?>,
                        <?= $taskStatuses['in_progress'] ?? 0 ?>,
                        <?= $taskStatuses['review'] ?? 0 ?>,
                        <?= $taskStatuses['done'] ?? 0 ?>
                    ],
                    backgroundColor: ['#6b6f82', '#00b894', '#0984e3', '#6c5ce7'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#9498a8', padding: 16, usePointStyle: true, font: { size: 12 } }
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
