<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$projectId = intval($_GET['project_id'] ?? 0);
$sprintId = intval($_GET['sprint_id'] ?? 0);

try {
    // Authorization: verify user has access to the project
    if ($projectId) {
        $authCheck = $pdo->prepare("SELECT 1 FROM team_members WHERE user_id = ? AND project_id = ?");
        $authCheck->execute([$_SESSION['user_id'], $projectId]);
        if (!$authCheck->fetch()) {
            throw new Exception('Access denied: you are not a member of this project');
        }
    }
    
    if ($sprintId) {
        $authCheck = $pdo->prepare("
            SELECT 1 FROM team_members tm 
            JOIN sprints s ON tm.project_id = s.project_id 
            WHERE tm.user_id = ? AND s.id = ?
        ");
        $authCheck->execute([$_SESSION['user_id'], $sprintId]);
        if (!$authCheck->fetch()) {
            throw new Exception('Access denied: you are not a member of this sprint');
        }
    }
    
    // Get tasks with dependencies
    if ($sprintId) {
        $stmt = $pdo->prepare("
            SELECT t.id, t.title, t.status, t.priority, t.story_points,
                   t.assigned_to, m.name as assignee_name, m.avatar_color,
                   st.position
            FROM tasks t
            JOIN sprint_tasks st ON t.id = st.task_id
            LEFT JOIN members m ON t.assigned_to = m.id
            WHERE st.sprint_id = ?
            ORDER BY st.position ASC
        ");
        $stmt->execute([$sprintId]);
    } elseif ($projectId) {
        $stmt = $pdo->prepare("
            SELECT t.id, t.title, t.status, t.priority, t.story_points,
                   t.assigned_to, m.name as assignee_name, m.avatar_color
            FROM tasks t
            LEFT JOIN members m ON t.assigned_to = m.id
            WHERE t.project_id = ?
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$projectId]);
    } else {
        throw new Exception('project_id or sprint_id is required');
    }
    
    $tasks = $stmt->fetchAll();
    
    // Get all dependencies for these tasks
    $taskIds = array_column($tasks, 'id');
    if (empty($taskIds)) {
        echo json_encode(['nodes' => [], 'edges' => [], 'stats' => ['total_tasks' => 0, 'total_dependencies' => 0, 'blocked_tasks' => 0]]);
        exit;
    }
    
    $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
    $depStmt = $pdo->prepare("
        SELECT td.task_id, td.depends_on_id,
               t1.title as task_title, t2.title as depends_on_title
        FROM task_dependencies td
        JOIN tasks t1 ON td.task_id = t1.id
        JOIN tasks t2 ON td.depends_on_id = t2.id
        WHERE td.task_id IN ($placeholders) OR td.depends_on_id IN ($placeholders)
    ");
    $depStmt->execute(array_merge($taskIds, $taskIds));
    $dependencies = $depStmt->fetchAll();
    
    // Format nodes
    $statusColors = [
        'todo' => '#6b7280',
        'in_progress' => '#3b82f6',
        'review' => '#f59e0b',
        'done' => '#10b981'
    ];
    
    $priorityShapes = [
        'critical' => 'diamond',
        'high' => 'triangle',
        'medium' => 'dot',
        'low' => 'square'
    ];
    
    $nodes = [];
    foreach ($tasks as $task) {
        $nodes[] = [
            'id' => $task['id'],
            'label' => '#' . $task['id'] . ' ' . $task['title'],
            'title' => $task['title'] . "\nStatus: " . ucfirst(str_replace('_', ' ', $task['status'])) . 
                       "\nPriority: " . ucfirst($task['priority']) .
                       ($task['story_points'] ? "\nStory Points: " . $task['story_points'] : '') .
                       ($task['assignee_name'] ? "\nAssigned: " . $task['assignee_name'] : ''),
            'color' => $statusColors[$task['status']] ?? '#6b7280',
            'shape' => $priorityShapes[$task['priority']] ?? 'dot',
            'status' => $task['status'],
            'priority' => $task['priority'],
            'assignee' => $task['assignee_name'] ?? null,
            'avatar_color' => $task['avatar_color'] ?? null
        ];
    }
    
    // Format edges
    $edges = [];
    foreach ($dependencies as $dep) {
        $edges[] = [
            'from' => $dep['depends_on_id'],
            'to' => $dep['task_id'],
            'arrows' => 'to',
            'label' => 'blocks',
            'color' => '#ef4444'
        ];
    }
    
    // Optimized blocked tasks calculation
    $blockedTaskIds = [];
    foreach ($dependencies as $dep) {
        if ($dep['task_id'] !== $dep['depends_on_id']) {
            $blockedTaskIds[$dep['task_id']] = true;
        }
    }
    $blockedCount = 0;
    foreach ($tasks as $task) {
        if ($task['status'] !== 'done' && isset($blockedTaskIds[$task['id']])) {
            $blockedCount++;
        }
    }
    
    echo json_encode([
        'nodes' => $nodes,
        'edges' => $edges,
        'stats' => [
            'total_tasks' => count($tasks),
            'total_dependencies' => count($dependencies),
            'blocked_tasks' => $blockedCount
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
