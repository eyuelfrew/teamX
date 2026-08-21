<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

/**
 * Check if adding a dependency would create a circular dependency.
 * Uses BFS to traverse the full dependency graph.
 * 
 * If we want to add: task_id depends_on dependsOnId
 * We need to check: does dependsOnId (or any of its descendants) already depend on task_id?
 * If yes, adding this dependency would create a cycle.
 */
function hasCircularDependency($pdo, $taskId, $dependsOnId) {
    // BFS to find all tasks that depend on $taskId (directly or indirectly)
    $queue = [$taskId];
    $visited = [$taskId];
    $stmt = $pdo->prepare("SELECT task_id FROM task_dependencies WHERE depends_on_id = ?");
    
    while (!empty($queue)) {
        $current = array_shift($queue);
        
        // Find all tasks that depend on the current task
        $stmt->execute([$current]);
        $dependents = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($dependents as $dependent) {
            if ($dependent == $dependsOnId) {
                // Found a cycle: dependsOnId -> ... -> taskId -> dependsOnId
                return true;
            }
            if (!in_array($dependent, $visited)) {
                $visited[] = $dependent;
                $queue[] = $dependent;
            }
        }
    }
    
    return false;
}

try {
    switch ($action) {
        case 'add':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('tasks.edit')) throw new Exception('You do not have permission to edit tasks.');
            $taskId = intval($_POST['task_id']);
            $dependsOnId = intval($_POST['depends_on_id']);
            
            if (!$taskId || !$dependsOnId) throw new Exception('Invalid task IDs');
            if ($taskId === $dependsOnId) throw new Exception('A task cannot depend on itself');
            
            // Validate both tasks belong to the same project
            $projectCheck = $pdo->prepare("SELECT project_id FROM tasks WHERE id IN (?, ?)");
            $projectCheck->execute([$taskId, $dependsOnId]);
            $projects = $projectCheck->fetchAll(PDO::FETCH_COLUMN);
            
            if (count($projects) < 2) {
                throw new Exception('One or both tasks not found');
            }
            if (count(array_unique($projects)) > 1) {
                throw new Exception('Cannot create dependency: tasks belong to different projects');
            }
            
            // Check for circular dependencies using full graph traversal
            if (hasCircularDependency($pdo, $taskId, $dependsOnId)) {
                throw new Exception('Cannot add dependency: would create circular dependency');
            }
            
            $stmt = $pdo->prepare("INSERT IGNORE INTO task_dependencies (task_id, depends_on_id) VALUES (?, ?)");
            $stmt->execute([$taskId, $dependsOnId]);
            logActivity('added_dependency', 'task', $taskId, "Task #$taskId now depends on #$dependsOnId");
            echo json_encode(['success' => true]);
            break;
            
        case 'remove':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            if (!hasPermission('tasks.edit')) throw new Exception('You do not have permission to edit tasks.');
            $taskId = intval($_POST['task_id']);
            $dependsOnId = intval($_POST['depends_on_id']);
            
            $stmt = $pdo->prepare("DELETE FROM task_dependencies WHERE task_id = ? AND depends_on_id = ?");
            $stmt->execute([$taskId, $dependsOnId]);
            logActivity('removed_dependency', 'task', $taskId, "Removed dependency on #$dependsOnId");
            echo json_encode(['success' => true]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
