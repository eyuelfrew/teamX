<?php
$pageTitle = 'Notification Preferences';
require_once __DIR__ . '/includes/header.php';

$userId = $_SESSION['user_id'];
$error = '';

// Get current preferences
$stmt = $pdo->prepare("SELECT * FROM notification_preferences WHERE user_id = ?");
$stmt->execute([$userId]);
$prefs = $stmt->fetch();

if (!$prefs) {
    // Create default preferences
    $stmt = $pdo->prepare("INSERT IGNORE INTO notification_preferences (user_id) VALUES (?)");
    $stmt->execute([$userId]);
    $stmt = $pdo->prepare("SELECT * FROM notification_preferences WHERE user_id = ?");
    $stmt->execute([$userId]);
    $prefs = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $preferences = [
            'notify_task_assigned' => isset($_POST['notify_task_assigned']),
            'notify_task_completed' => isset($_POST['notify_task_completed']),
            'notify_project_created' => isset($_POST['notify_project_created']),
            'notify_project_updated' => isset($_POST['notify_project_updated']),

            'notify_member_joined' => isset($_POST['notify_member_joined']),
            'email_task_assigned' => isset($_POST['email_task_assigned']),
            'email_task_completed' => isset($_POST['email_task_completed']),
            'email_project_created' => isset($_POST['email_project_created']),
            'email_project_updated' => isset($_POST['email_project_updated']),
        ];
        
        setNotificationPreferences($userId, $preferences);
        setFlash('success', 'Notification preferences updated!');
        header('Location: notification_preferences.php');
        exit;
    }
}

// Reload preferences
$stmt = $pdo->prepare("SELECT * FROM notification_preferences WHERE user_id = ?");
$stmt->execute([$userId]);
$prefs = $stmt->fetch();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-bell"></i> Notification Preferences</h1>
        <p class="page-subtitle">Choose which notifications you want to receive</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
</div>

<div class="card" style="max-width:600px;">
    <?php if ($error): ?>
    <div class="login-error" style="margin-bottom:16px;">
        <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
    </div>
    <?php endif; ?>
    
    <form method="POST">
        <?= csrfField() ?>
        
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
            <i class="fas fa-tasks"></i> Task Notifications
        </h3>
        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="notify_task_assigned" value="1" <?= ($prefs['notify_task_assigned'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Task Assigned</div>
                    <div style="font-size:12px; color:var(--text-muted);">When a task is assigned to you</div>
                </div>
            </label>
        </div>
        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="notify_task_completed" value="1" <?= ($prefs['notify_task_completed'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Task Completed</div>
                    <div style="font-size:12px; color:var(--text-muted);">When a task you created is completed</div>
                </div>
            </label>
        </div>
        
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
            <i class="fas fa-folder"></i> Project Notifications
        </h3>
        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="notify_project_created" value="1" <?= ($prefs['notify_project_created'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Project Created</div>
                    <div style="font-size:12px; color:var(--text-muted);">When a new project is created</div>
                </div>
            </label>
        </div>
        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="notify_project_updated" value="1" <?= ($prefs['notify_project_updated'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Project Updated</div>
                    <div style="font-size:12px; color:var(--text-muted);">When a project status or details change</div>
                </div>
            </label>
        </div>
        
        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
            <i class="fas fa-users"></i> Team Notifications
        </h3>
        

        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="notify_member_joined" value="1" <?= ($prefs['notify_member_joined'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Member Joined</div>
                    <div style="font-size:12px; color:var(--text-muted);">When a new team member joins</div>
                </div>
            </label>
        </div>

        <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin:24px 0 16px;">
            <i class="fas fa-envelope"></i> Email Notifications
        </h3>
        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="email_task_assigned" value="1" <?= ($prefs['email_task_assigned'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Email: Task Assigned</div>
                    <div style="font-size:12px; color:var(--text-muted);">Receive an email when a task is assigned to you</div>
                </div>
            </label>
        </div>
        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="email_task_completed" value="1" <?= ($prefs['email_task_completed'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Email: Task Completed</div>
                    <div style="font-size:12px; color:var(--text-muted);">Receive an email when a task you created is completed</div>
                </div>
            </label>
        </div>
        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="email_project_created" value="1" <?= ($prefs['email_project_created'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Email: Project Created</div>
                    <div style="font-size:12px; color:var(--text-muted);">Receive an email when a new project is created</div>
                </div>
            </label>
        </div>
        
        <div class="form-group">
            <label class="checkbox-label" style="display:flex; align-items:center; gap:12px; padding:14px; background:var(--bg-input); border-radius:var(--radius-sm); border:1px solid var(--border); cursor:pointer;">
                <input type="checkbox" name="email_project_updated" value="1" <?= ($prefs['email_project_updated'] ?? 1) ? 'checked' : '' ?> style="width:18px; height:18px;">
                <div>
                    <div style="font-weight:500; color:var(--text-primary);">Email: Project Updated</div>
                    <div style="font-size:12px; color:var(--text-muted);">Receive an email when a project status changes</div>
                </div>
            </label>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Preferences</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
