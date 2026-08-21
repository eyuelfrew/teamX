<?php
$pageTitle = 'Edit Task';
require_once __DIR__ . '/includes/header.php';
requirePermission('tasks.edit');

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$id]);
$task = $stmt->fetch();

if (!$task) {
    setFlash('error', 'Task not found.');
    header('Location: tasks.php');
    exit;
}

$projects = $pdo->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();
$members = $pdo->query("SELECT id, name FROM members WHERE status = 'active' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        setFlash('error', 'Invalid security token. Please try again.');
        header('Location: task_edit.php?id=' . $id);
        exit;
    }
    $project_id = intval($_POST['project_id']);
    $assigned_to = $_POST['assigned_to'] ?: null;
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];
    $priority = $_POST['priority'];
    $due_date = $_POST['due_date'] ?: null;

    if ($title && $project_id) {
        $old_status = $task['status'];
        $old_assigned = $task['assigned_to'];
        $completed_at = ($status === 'done' && $old_status !== 'done') ? date('Y-m-d H:i:s') : null;
        $stmt = $pdo->prepare("UPDATE tasks SET project_id=?, assigned_to=?, title=?, description=?, status=?, priority=?, due_date=?, completed_at=? WHERE id=?");
        $stmt->execute([$project_id, $assigned_to, $title, $description, $status, $priority, $due_date, $completed_at, $id]);
        
        $action = $status === 'done' && $old_status !== 'done' ? 'completed' : 'updated';
        logActivity($action, 'task', $id, ($action === 'completed' ? 'Completed' : 'Updated') . " task $title");
        
        // Auto-notify on assignment change
        try {
            if ($assigned_to && $assigned_to != $old_assigned) {
                $stmtMember = $pdo->prepare("SELECT user_id FROM members WHERE id = ?");
                $stmtMember->execute([$assigned_to]);
                $member = $stmtMember->fetch();
                if ($member && $member['user_id']) {
                    createNotification($member['user_id'], 'Task Assigned', "You have been assigned to task: $title", 'task', $id, $_SESSION['user_id'], 'notify_task_assigned');
                    // Get project name for email
                    $projStmt = $pdo->prepare("SELECT name FROM projects WHERE id = ?");
                    $projStmt->execute([$project_id]);
                    $projName = $projStmt->fetchColumn();
                    sendTaskAssignmentEmail($member['user_id'], $title, $projName, $currentUser['name']);
                }
            }
            
            // Auto-notify on completion
            if ($status === 'done' && $old_status !== 'done') {
                $stmtProject = $pdo->prepare("SELECT p.name, p.created_by FROM projects p JOIN tasks t ON t.project_id = p.id WHERE t.id = ?");
                $stmtProject->execute([$id]);
                $proj = $stmtProject->fetch();
                if ($proj && $proj['created_by'] && $proj['created_by'] != $_SESSION['user_id']) {
                    createNotification($proj['created_by'], 'Task Completed', "$title has been completed", 'task', $id, $_SESSION['user_id'], 'notify_task_completed');
                    sendTaskCompletedEmail($proj['created_by'], $title, $proj['name'], $currentUser['name']);
                }
            }
        } catch (Exception $e) { /* notification failed, continue */ }
        
        setFlash('success', 'Task updated successfully!');
        header('Location: tasks.php');
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Task</h1>
        <p class="page-subtitle"><?= sanitize($task['title']) ?></p>
    </div>
    <a href="tasks.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Tasks</a>
</div>

<div class="card" style="max-width:700px;">
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Task Title</label>
            <input type="text" name="title" class="form-control" required value="<?= sanitize($task['title']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control"><?= sanitize($task['description']) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Project</label>
                <select name="project_id" class="form-control" required>
                    <?php foreach ($projects as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $task['project_id'] == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Assign To</label>
                <select name="assigned_to" class="form-control">
                    <option value="">Unassigned</option>
                    <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= $task['assigned_to'] == $m['id'] ? 'selected' : '' ?>><?= sanitize($m['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="todo" <?= $task['status'] === 'todo' ? 'selected' : '' ?>>To Do</option>
                    <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="review" <?= $task['status'] === 'review' ? 'selected' : '' ?>>Review</option>
                    <option value="done" <?= $task['status'] === 'done' ? 'selected' : '' ?>>Done</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-control">
                    <option value="low" <?= $task['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
                    <option value="medium" <?= $task['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
                    <option value="high" <?= $task['priority'] === 'high' ? 'selected' : '' ?>>High</option>
                    <option value="critical" <?= $task['priority'] === 'critical' ? 'selected' : '' ?>>Critical</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="<?= $task['due_date'] ?>">
        </div>
        <?= csrfField() ?>
        <div class="form-actions">
            <a href="tasks.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Task</button>
        </div>
    </form>
</div>

<?php
// Get dependencies for this task
$depStmt = $pdo->prepare("SELECT t.id, t.title, t.status FROM task_dependencies td JOIN tasks t ON td.depends_on_id = t.id WHERE td.task_id = ?");
$depStmt->execute([$id]);
$dependencies = $depStmt->fetchAll();

// Get reverse dependencies (tasks that depend on this task)
$revDepStmt = $pdo->prepare("SELECT t.id, t.title, t.status FROM task_dependencies td JOIN tasks t ON td.task_id = t.id WHERE td.depends_on_id = ?");
$revDepStmt->execute([$id]);
$blockedBy = $revDepStmt->fetchAll();

// Check if task is blocked
$isBlocked = false;
foreach ($dependencies as $dep) {
    if ($dep['status'] !== 'done') { $isBlocked = true; break; }
}

// Get all tasks in the same project for the dropdown
$projectTasks = $pdo->prepare("SELECT id, title, status FROM tasks WHERE project_id = ? AND id != ? ORDER BY title");
$projectTasks->execute([$task['project_id'], $id]);
$allProjectTasks = $projectTasks->fetchAll();
?>

<!-- Dependencies Section -->
<div class="card" style="max-width:700px; margin-top:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-link"></i> Dependencies</span>
    </div>
    <div style="padding:20px;">
        <?php if ($isBlocked): ?>
        <div style="background:var(--danger-light); border:1px solid var(--danger); border-radius:var(--radius-sm); padding:12px 16px; margin-bottom:16px; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-ban" style="color:var(--danger);"></i>
            <span style="font-size:13px; color:var(--danger); font-weight:500;">This task is blocked by incomplete dependencies</span>
        </div>
        <?php endif; ?>
        
        <div style="margin-bottom:16px;">
            <h4 style="font-size:13px; color:var(--text-secondary); font-weight:600; margin-bottom:8px;">Depends On (must complete first):</h4>
            <?php if (!empty($dependencies)): ?>
                <?php foreach ($dependencies as $dep): ?>
                <div style="display:flex; align-items:center; gap:8px; padding:8px 12px; background:var(--bg-input); border-radius:var(--radius-sm); margin-bottom:6px; border:1px solid var(--border);">
                    <span style="width:8px; height:8px; border-radius:50%; background:<?= $dep['status'] === 'done' ? 'var(--success)' : 'var(--danger)' ?>;"></span>
                    <a href="task_edit.php?id=<?= $dep['id'] ?>" style="font-size:13px; font-weight:500; color:var(--text-primary); text-decoration:none;">#<?= $dep['id'] ?> <?= sanitize($dep['title']) ?></a>
                    <span style="margin-left:auto;"><span class="badge badge-<?= $dep['status'] ?>" style="font-size:10px; padding:2px 6px;"><?= ucfirst(str_replace('_', ' ', $dep['status'])) ?></span></span>
                    <button onclick="removeDependency(<?= $dep['id'] ?>, this)" style="background:none; border:none; color:var(--danger); cursor:pointer; padding:2px 4px;"><i class="fas fa-times"></i></button>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="font-size:12px; color:var(--text-muted);">No dependencies</p>
            <?php endif; ?>
        </div>
        
        <div style="display:flex; gap:8px; margin-bottom:16px;">
            <select id="addDepSelect" class="form-control" style="flex:1; font-size:13px;">
                <option value="">Add dependency...</option>
                <?php foreach ($allProjectTasks as $pt): ?>
                <option value="<?= $pt['id'] ?>">#<?= $pt['id'] ?> <?= sanitize($pt['title']) ?> (<?= ucfirst(str_replace('_', ' ', $pt['status'])) ?>)</option>
                <?php endforeach; ?>
            </select>
            <button onclick="addDependency()" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i></button>
        </div>
        
        <?php if (!empty($blockedBy)): ?>
        <div>
            <h4 style="font-size:13px; color:var(--text-secondary); font-weight:600; margin-bottom:8px;">Blocks (waiting on this task):</h4>
            <?php foreach ($blockedBy as $bb): ?>
            <div style="display:flex; align-items:center; gap:8px; padding:8px 12px; background:var(--bg-input); border-radius:var(--radius-sm); margin-bottom:6px; border:1px solid var(--border);">
                <span style="width:8px; height:8px; border-radius:50%; background:var(--warning);"></span>
                <a href="task_edit.php?id=<?= $bb['id'] ?>" style="font-size:13px; font-weight:500; color:var(--text-primary); text-decoration:none;">#<?= $bb['id'] ?> <?= sanitize($bb['title']) ?></a>
                <span style="margin-left:auto;"><span class="badge badge-<?= $bb['status'] ?>" style="font-size:10px; padding:2px 6px;"><?= ucfirst(str_replace('_', ' ', $bb['status'])) ?></span></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Attachments Section -->
<?php require_once __DIR__ . '/includes/attachments.php';
$attachments = getTaskAttachments($id); ?>
<div class="card" style="max-width:700px; margin-top:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-paperclip"></i> Attachments (<?= count($attachments) ?>)</span>
    </div>
    <div style="padding:20px;">
        <!-- Upload Area -->
        <div id="uploadArea" style="border:2px dashed var(--border); border-radius:var(--radius); padding:30px; text-align:center; cursor:pointer; transition:var(--transition); margin-bottom:16px;" ondragover="event.preventDefault(); this.style.borderColor='var(--accent)';" ondragleave="this.style.borderColor='var(--border)';" ondrop="event.preventDefault(); handleFiles(event.dataTransfer.files);" onclick="document.getElementById('fileInput').click();">
            <i class="fas fa-cloud-upload-alt" style="font-size:32px; color:var(--text-muted); margin-bottom:8px;"></i>
            <p style="color:var(--text-secondary); font-size:14px; margin:0;">Click or drag files here to upload</p>
            <p style="color:var(--text-muted); font-size:12px; margin:4px 0 0;">Max 10MB • Images, PDFs, Documents, Archives</p>
            <input type="file" id="fileInput" multiple style="display:none;" onchange="handleFiles(this.files)">
        </div>
        <div id="uploadProgress" style="display:none; margin-bottom:16px;">
            <div style="background:var(--bg-input); border-radius:var(--radius-sm); overflow:hidden; height:6px;">
                <div id="progressBar" style="background:var(--accent); height:100%; width:0%; transition:width 0.3s;"></div>
            </div>
            <p id="uploadStatus" style="font-size:12px; color:var(--text-muted); margin-top:4px;"></p>
        </div>
        
        <!-- Attachment List -->
        <div id="attachmentList">
            <?php foreach ($attachments as $att): ?>
            <div class="attachment-item" style="display:flex; align-items:center; gap:12px; padding:10px 12px; background:var(--bg-input); border-radius:var(--radius-sm); margin-bottom:8px; border:1px solid var(--border);">
                <i class="fas <?= getFileIcon($att['mime_type']) ?>" style="font-size:20px; color:var(--accent); width:24px; text-align:center;"></i>
                <div style="flex:1; min-width:0;">
                    <div style="font-size:13px; font-weight:500; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        <?= sanitize($att['original_name']) ?>
                    </div>
                    <div style="font-size:11px; color:var(--text-muted);">
                        <?= formatFileSize($att['file_size']) ?> • <?= $att['uploaded_by'] ? sanitize($att['uploaded_by']) : 'Unknown' ?> • <?= date('M j, g:i A', strtotime($att['created_at'])) ?>
                    </div>
                </div>
                <a href="api/attachments.php?action=download&id=<?= $att['id'] ?>" class="btn btn-sm btn-outline" title="Download">
                    <i class="fas fa-download"></i>
                </a>
                <button onclick="deleteAttachment(<?= $att['id'] ?>, this)" class="btn btn-sm btn-outline" title="Delete" style="color:var(--danger);">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
            <?php endforeach; ?>
            <?php if (empty($attachments)): ?>
            <p style="text-align:center; color:var(--text-muted); font-size:13px; padding:10px;">No attachments yet</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const csrfToken = '<?= generateCsrfToken() ?>';
const taskId = <?= $id ?>;

function handleFiles(files) {
    for (let file of files) {
        uploadFile(file);
    }
}

function uploadFile(file) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('task_id', taskId);
    formData.append('csrf_token', csrfToken);
    formData.append('action', 'upload');
    
    const progress = document.getElementById('uploadProgress');
    const bar = document.getElementById('progressBar');
    const status = document.getElementById('uploadStatus');
    
    progress.style.display = 'block';
    bar.style.width = '0%';
    status.textContent = 'Uploading ' + file.name + '...';
    
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'api/attachments.php?action=upload');
    
    xhr.upload.onprogress = function(e) {
        if (e.lengthComputable) {
            bar.style.width = (e.loaded / e.total * 100) + '%';
        }
    };
    
    xhr.onload = function() {
        const data = JSON.parse(xhr.responseText);
        if (data.success) {
            status.textContent = 'Upload complete!';
            setTimeout(() => { location.reload(); }, 500);
        } else {
            status.textContent = 'Error: ' + (data.error || 'Upload failed');
            bar.style.width = '0%';
        }
    };
    
    xhr.onerror = function() {
        status.textContent = 'Network error during upload';
        bar.style.width = '0%';
    };
    
    xhr.send(formData);
}

function deleteAttachment(id, btn) {
    if (!confirm('Delete this attachment?')) return;
    
    const formData = new FormData();
    formData.append('attachment_id', id);
    formData.append('csrf_token', csrfToken);
    formData.append('action', 'delete');
    
    fetch('api/attachments.php?action=delete', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                btn.closest('.attachment-item').remove();
            } else {
                alert(data.error || 'Failed to delete');
            }
        })
        .catch(() => alert('Network error'));
}

function addDependency() {
    const select = document.getElementById('addDepSelect');
    if (!select.value) return;
    
    const fd = new FormData();
    fd.append('action', 'add');
    fd.append('task_id', taskId);
    fd.append('depends_on_id', select.value);
    fd.append('csrf_token', csrfToken);
    
    fetch('api/dependencies.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else alert(data.error || 'Failed to add dependency');
        });
}

function removeDependency(dependsOnId, btn) {
    const fd = new FormData();
    fd.append('action', 'remove');
    fd.append('task_id', taskId);
    fd.append('depends_on_id', dependsOnId);
    fd.append('csrf_token', csrfToken);
    
    fetch('api/dependencies.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else alert(data.error || 'Failed to remove dependency');
        });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
