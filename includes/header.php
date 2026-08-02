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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: '#6c5ce7'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <?php 
    $wsHost = getSetting('ws_host', 'localhost');
    $wsPort = getSetting('ws_port', '8080');
    ?>
    <script>
        window.WS_HOST = '<?= $wsHost ?>';
        window.WS_PORT = <?= $wsPort ?>;
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <?php if ($flash): ?>
    <div class="flash-message flash-<?= $flash['type'] ?> rounded-xl border border-slate-700/70 bg-slate-900/90 shadow-lg" id="flashMessage">
        <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'exclamation-circle' : 'info-circle') ?>"></i>
        <?= $flash['message'] ?>
        <button onclick="this.parentElement.remove()" class="flash-close">&times;</button>
    </div>
    <?php endif; ?>

    <aside class="sidebar bg-slate-900/95 text-slate-100" id="sidebar">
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
            <a href="projects.php" class="nav-item <?= in_array($currentPage, ['projects','project_create','project_edit','project_view']) ? 'active' : '' ?>">
                <i class="fas fa-folder-open"></i>
                <span>Projects</span>
            </a>
            <a href="tasks.php" class="nav-item <?= in_array($currentPage, ['tasks','task_create','task_edit']) ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i>
                <span>Tasks</span>
            </a>
            <a href="team.php" class="nav-item <?= in_array($currentPage, ['team','member_create','member_edit']) ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Team</span>
            </a>
            <a href="departments.php" class="nav-item <?= in_array($currentPage, ['departments','department_create','department_edit']) ? 'active' : '' ?>">
                <i class="fas fa-sitemap"></i>
                <span>Departments</span>
            </a>
            <a href="orgchart.php" class="nav-item <?= $currentPage === 'orgchart' ? 'active' : '' ?>">
                <i class="fas fa-project-diagram"></i>
                <span>Org Chart</span>
            </a>
            <?php if (hasPermission('finance.view')): ?>
            <a href="finance.php" class="nav-item <?= in_array($currentPage, ['finance','finance_transactions','finance_transaction_create','finance_invoices','finance_invoice_create']) ? 'active' : '' ?>">
                <i class="fas fa-dollar-sign"></i>
                <span>Finance</span>
            </a>
            <?php endif; ?>
            <a href="sprints.php" class="nav-item <?= in_array($currentPage, ['sprints','sprint_create','sprint_view']) ? 'active' : '' ?>">
                <i class="fas fa-running"></i>
                <span>Sprints</span>
            </a>
            <a href="calendar.php" class="nav-item <?= $currentPage === 'calendar' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Calendar</span>
            </a>
            <a href="reports.php" class="nav-item <?= $currentPage === 'reports' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>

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
                    <span class="user-role"><?= ucfirst($currentUser['role']) ?></span>
                </div>
            </a>
            <a href="logout.php" class="nav-item logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <main class="main-content bg-slate-950/90" id="mainContent">
        <header class="top-bar bg-slate-900/80 backdrop-blur">
            <button class="mobile-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="search-bar border border-slate-700/70 bg-slate-800/70">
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
        <input type="hidden" id="rt-user-name" value="<?= $currentUser['name'] ?>">
        <div class="page-content space-y-6">
