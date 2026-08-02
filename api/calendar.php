<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];

// Get current user's member ID
$memberStmt = $pdo->prepare("SELECT id FROM members WHERE user_id = ?");
$memberStmt->execute([$userId]);
$userMember = $memberStmt->fetch();
$userMemberId = $userMember ? $userMember['id'] : 0;

$view = $_GET['view'] ?? 'all';

header('Content-Type: application/json');

try {
    $sql = "SELECT t.id, t.title, t.due_date, t.status, t.priority, t.description, t.assigned_to,
            p.name as project_name, p.id as project_id,
            m.name as assignee_name
            FROM tasks t
            JOIN projects p ON t.project_id = p.id
            LEFT JOIN members m ON t.assigned_to = m.id
            WHERE t.due_date IS NOT NULL AND t.status != 'done'";

    $params = [];

    if ($view === 'mine' && $userMemberId) {
        $sql .= " AND t.assigned_to = ?";
        $params[] = $userMemberId;
    }

    $sql .= " ORDER BY t.due_date ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();

    $events = [];
    foreach ($tasks as $task) {
        $priorityColors = [
            'critical' => '#e74c3c',
            'high' => '#e67e22',
            'medium' => '#0984e3',
            'low' => '#6b6f82'
        ];

        $color = $priorityColors[$task['priority']] ?? '#6b6f82';

        // Override color for completed tasks
        if ($task['status'] === 'done') {
            $color = '#6c5ce7';
        }

        $events[] = [
            'id' => $task['id'],
            'title' => $task['title'],
            'start' => $task['due_date'],
            'end' => $task['due_date'],
            'color' => $color,
            'extendedProps' => [
                'project_name' => $task['project_name'],
                'project_id' => $task['project_id'],
                'status' => $task['status'],
                'status_label' => ucfirst(str_replace('_', ' ', $task['status'])),
                'priority' => $task['priority'],
                'priority_label' => ucfirst($task['priority']),
                'description' => $task['description'],
                'assignee' => $task['assignee_name'] ?: 'Unassigned'
            ]
        ];
    }

    echo json_encode(['success' => true, 'events' => $events]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
