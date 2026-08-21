<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'move_task':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('tasks.edit')) throw new Exception('You do not have permission to move tasks.');
            $taskId = intval($_POST['task_id']);
            $status = $_POST['status'];
            $allowedStatuses = ['todo', 'in_progress', 'review', 'done'];
            if (!in_array($status, $allowedStatuses)) throw new Exception('Invalid status');
            
            if ($status === 'done') {
                $stmt = $pdo->prepare("UPDATE tasks SET status = ?, completed_at = NOW() WHERE id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE tasks SET status = ?, completed_at = NULL WHERE id = ?");
            }
            $stmt->execute([$status, $taskId]);
            
            $actionType = $status === 'done' ? 'completed' : 'moved';
            logActivity($actionType, 'task', $taskId, "Task moved to $status");
            echo json_encode(['success' => true]);
            break;
            
        case 'add_to_sprint':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('sprints.edit')) throw new Exception('You do not have permission to edit sprints.');
            $taskId = intval($_POST['task_id']);
            $SprintId = intval($_POST['sprint_id']);
            
            $stmt = $pdo->prepare("INSERT IGNORE INTO sprint_tasks (sprint_id, task_id) VALUES (?, ?)");
            $stmt->execute([$SprintId, $taskId]);
            logActivity('added_to_sprint', 'task', $taskId, "Added task to sprint");
            echo json_encode(['success' => true]);
            break;
            
        case 'remove_from_sprint':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('sprints.edit')) throw new Exception('You do not have permission to edit sprints.');
            $taskId = intval($_POST['task_id']);
            $SprintId = intval($_POST['sprint_id']);
            
            $stmt = $pdo->prepare("DELETE FROM sprint_tasks WHERE sprint_id = ? AND task_id = ?");
            $stmt->execute([$SprintId, $taskId]);
            logActivity('removed_from_sprint', 'task', $taskId, "Removed task from sprint");
            echo json_encode(['success' => true]);
            break;
            
        case 'start_sprint':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('sprints.edit')) throw new Exception('You do not have permission to edit sprints.');
            $sprintId = intval($_POST['sprint_id']);
            
            // End any currently active sprint for this project
            $sprintStmt = $pdo->prepare("SELECT project_id FROM sprints WHERE id = ?");
            $sprintStmt->execute([$sprintId]);
            $sprintData = $sprintStmt->fetch();
            
            if ($sprintData) {
                $stmt = $pdo->prepare("UPDATE sprints SET status = 'completed' WHERE project_id = ? AND status = 'active'");
                $stmt->execute([$sprintData['project_id']]);
            }
            
            $stmt = $pdo->prepare("UPDATE sprints SET status = 'active', start_date = COALESCE(start_date, CURDATE()) WHERE id = ?");
            $stmt->execute([$sprintId]);
            logActivity('started', 'sprint', $sprintId, "Sprint started");
            echo json_encode(['success' => true]);
            break;
            
        case 'end_sprint':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('sprints.edit')) throw new Exception('You do not have permission to edit sprints.');
            $sprintId = intval($_POST['sprint_id']);
            
            $stmt = $pdo->prepare("UPDATE sprints SET status = 'completed' WHERE id = ?");
            $stmt->execute([$sprintId]);
            
            // Keep sprint_tasks for historical reporting
            logActivity('completed', 'sprint', $sprintId, "Sprint completed");
            echo json_encode(['success' => true]);
            break;
            
        case 'add_label':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('tasks.edit')) throw new Exception('You do not have permission to edit tasks.');
            $name = trim($_POST['name'] ?? '');
            $color = $_POST['color'] ?? '#6c5ce7';
            
            if (!$name) throw new Exception('Label name required');
            
            $stmt = $pdo->prepare("INSERT INTO labels (name, color) VALUES (?, ?) ON DUPLICATE KEY UPDATE color = VALUES(color)");
            $stmt->execute([$name, $color]);
            $labelId = $pdo->lastInsertId();
            if (!$labelId) {
                $check = $pdo->prepare("SELECT id FROM labels WHERE name = ?");
                $check->execute([$name]);
                $labelId = $check->fetchColumn();
            }
            echo json_encode(['success' => true, 'id' => $labelId]);
            break;
            
        case 'toggle_label':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('tasks.edit')) throw new Exception('You do not have permission to edit tasks.');
            $taskId = intval($_POST['task_id']);
            $labelId = intval($_POST['label_id']);
            
            $check = $pdo->prepare("SELECT 1 FROM task_labels WHERE task_id = ? AND label_id = ?");
            $check->execute([$taskId, $labelId]);
            
            if ($check->fetch()) {
                $pdo->prepare("DELETE FROM task_labels WHERE task_id = ? AND label_id = ?")->execute([$taskId, $labelId]);
            } else {
                $pdo->prepare("INSERT INTO task_labels (task_id, label_id) VALUES (?, ?)")->execute([$taskId, $labelId]);
            }
            echo json_encode(['success' => true]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
