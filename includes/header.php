<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$currentUser = currentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Project Tracker' ?> - ProjectTracker</title>
    <link rel="stylesheet" href="assets/css/inter.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <script src="assets/vendor/tailwind/tailwind.min.js"></script>
    <script src="assets/vendor/chartjs/chart.umd.min.js"></script>
    <?php 
    $wsHost = getSetting('ws_host', 'localhost');
    $wsPort = getSetting('ws_port', '8080');
    ?>
    <script>
        window.WS_HOST = '<?= $wsHost ?>';
        window.WS_PORT = <?= $wsPort ?>;
        window.CURRENT_USER_ID = <?= $currentUser['id'] ?>;
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="app-bg"></div>
    <div class="app-grid"></div>
    <?php if ($flash): ?>
    <div class="flash-message flash-<?= $flash['type'] ?>" id="flashMessage">
        <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'exclamation-circle' : 'info-circle') ?>"></i>
        <?= sanitize($flash['message']) ?>
        <button onclick="this.parentElement.remove()" class="flash-close">&times;</button>
    </div>
    <?php endif; ?>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-cube"></i></div>
                <span class="logo-text">ProjectTracker</span>
            </div>
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i>
                <span>Dashboard</span>
            </a>
            <?php if (hasPermission('projects.view')): ?>
            <a href="projects.php" class="nav-item <?= in_array($currentPage, ['projects','project_create','project_edit','project_view']) ? 'active' : '' ?>">
                <i class="fas fa-folder-open"></i>
                <span>Projects</span>
            </a>
            <?php endif; ?>
            <?php if (hasPermission('tasks.view')): ?>
            <a href="tasks.php" class="nav-item <?= in_array($currentPage, ['tasks','task_create','task_edit']) ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i>
                <span>Tasks</span>
            </a>
            <?php endif; ?>
            <?php if (hasPermission('team.view')): ?>
            <a href="team.php" class="nav-item <?= in_array($currentPage, ['team','member_create','member_edit']) ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Team</span>
            </a>
            <?php endif; ?>
            <?php if (hasPermission('departments.view')): ?>
            <a href="departments.php" class="nav-item <?= in_array($currentPage, ['departments','department_create','department_edit']) ? 'active' : '' ?>">
                <i class="fas fa-sitemap"></i>
                <span>Departments</span>
            </a>
            <a href="orgchart.php" class="nav-item <?= $currentPage === 'orgchart' ? 'active' : '' ?>">
                <i class="fas fa-project-diagram"></i>
                <span>Org Chart</span>
            </a>
            <?php endif; ?>
            <?php if (hasPermission('finance.view')): ?>
            <a href="finance.php" class="nav-item <?= in_array($currentPage, ['finance','finance_transactions','finance_transaction_create','finance_invoices','finance_invoice_create']) ? 'active' : '' ?>">
                <i class="fas fa-dollar-sign"></i>
                <span>Finance</span>
            </a>
            <?php endif; ?>
            <?php if (hasPermission('sprints.view')): ?>
            <a href="sprints.php" class="nav-item <?= in_array($currentPage, ['sprints','sprint_create','sprint_view']) ? 'active' : '' ?>">
                <i class="fas fa-running"></i>
                <span>Sprints</span>
            </a>
            <?php endif; ?>
            <?php if (hasPermission('tasks.view')): ?>
            <a href="calendar.php" class="nav-item <?= $currentPage === 'calendar' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Calendar</span>
            </a>
            <?php endif; ?>
            <?php if (hasPermission('reports.view')): ?>
            <a href="reports.php" class="nav-item <?= $currentPage === 'reports' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
            <?php endif; ?>

            <?php if (isAdmin()): ?>
            <a href="users.php" class="nav-item <?= in_array($currentPage, ['users','user_create','user_edit']) ? 'active' : '' ?>">
                <i class="fas fa-users-cog"></i>
                <span>Users</span>
            </a>
            <a href="permissions.php" class="nav-item <?= $currentPage === 'permissions' ? 'active' : '' ?>">
                <i class="fas fa-shield-alt"></i>
                <span>Permissions</span>
            </a>
            <a href="module_marketplace.php" class="nav-item <?= in_array($currentPage, ['module_marketplace','module_settings']) ? 'active' : '' ?>">
                <i class="fas fa-store"></i>
                <span>Modules</span>
            </a>
            <a href="settings.php" class="nav-item <?= $currentPage === 'settings' ? 'active' : '' ?>">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
            <?php endif; ?>
        </nav>            <div class="sidebar-footer">
            <a href="user_profile.php" class="user-profile" style="text-decoration:none;">
                <div class="avatar" style="background: <?= $currentUser['avatar_color'] ?>">
                    <?= getInitials($currentUser['name']) ?>
                </div>
                <div class="user-info">
                    <span class="user-name"><?= sanitize($currentUser['name']) ?></span>
                    <span class="user-role"><?= sanitize(roleInfo($currentUser['role'])['label']) ?></span>
                </div>
            </a>
            <a href="logout.php" class="nav-item logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <main class="main-content" id="mainContent">
        <header class="top-bar">
            <button class="mobile-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search..." id="globalSearch">
            </div>
            <div class="top-bar-actions">
                <?php if (getSetting('enable_notifications', '1') === '1'): ?>
                <div class="notification-bell" id="notifBell" onclick="toggleNotifDropdown()" style="position:relative; cursor:pointer; padding:8px; border-radius:var(--radius-sm); transition:var(--transition);">
                    <i class="fas fa-bell" style="font-size:18px; color:var(--text-secondary);"></i>
                    <span id="notifBadge" class="notif-badge" style="display:none;"></span>
                    <div id="notifDropdown" class="notif-dropdown" style="display:none;">
                        <div style="padding:12px 16px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-weight:600; font-size:14px;">Notifications</span>
                            <button onclick="event.stopPropagation(); markAllNotifsRead()" class="btn btn-sm" style="font-size:12px; color:var(--accent);">Mark all read</button>
                        </div>
                        <div id="notifList" style="max-height:300px; overflow-y:auto;"></div>
                    </div>
                </div>
                <?php endif; ?>
                <a href="task_create.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> New Task
                </a>
            </div>
        </header>
        <input type="hidden" id="rt-user-id" value="<?= $currentUser['id'] ?>">
        <input type="hidden" id="rt-user-name" value="<?= sanitize($currentUser['name']) ?>">
        <input type="hidden" id="rt-session-token" value="<?= sanitize($_SESSION['ws_token'] ?? '') ?>">
        <div class="page-content space-y-6">
