<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireAdmin();

$type = $_GET['type'] ?? '';
$csrfToken = $_GET['csrf_token'] ?? '';

// Verify CSRF token
if (!verifyCsrfToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid token']);
    exit;
}

try {
    switch ($type) {
        case 'projects':
            $data = $pdo->query("
                SELECT p.*, 
                    (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as task_count,
                    (SELECT COUNT(*) FROM team_members WHERE project_id = p.id) as member_count
                FROM projects p 
                ORDER BY p.created_at DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="projects_export_' . date('Y-m-d') . '.json"');
            echo json_encode($data, JSON_PRETTY_PRINT);
            break;
            
        case 'tasks':
            $data = $pdo->query("
                SELECT t.*, p.name as project_name, m.name as assignee_name,
                    (SELECT GROUP_CONCAT(l.name SEPARATOR ',') FROM task_labels tl JOIN labels l ON tl.label_id = l.id WHERE tl.task_id = t.id) as labels
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.id
                LEFT JOIN members m ON t.assigned_to = m.id
                ORDER BY t.created_at DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="tasks_export_' . date('Y-m-d') . '.json"');
            echo json_encode($data, JSON_PRETTY_PRINT);
            break;
            
        case 'members':
            $data = $pdo->query("
                SELECT u.id, u.name, u.email, u.role, u.created_at,
                    (SELECT COUNT(*) FROM tasks WHERE assigned_to = u.id) as task_count
                FROM users u
                ORDER BY u.name
            ")->fetchAll(PDO::FETCH_ASSOC);
            
            // CSV format
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="members_export_' . date('Y-m-d') . '.csv"');
            
            $output = fopen('php://output', 'w');
            if (!empty($data)) {
                // Header row
                fputcsv($output, array_keys($data[0]));
                // Data rows
                foreach ($data as $row) {
                    fputcsv($output, $row);
                }
            }
            fclose($output);
            break;
            
        case 'reports':
            $data = $pdo->query("
                SELECT r.*, p.name as project_name, u.name as author_name
                FROM reports r
                LEFT JOIN projects p ON r.project_id = p.id
                LEFT JOIN users u ON r.author_id = u.id
                ORDER BY r.created_at DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            
            // CSV format
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="reports_export_' . date('Y-m-d') . '.csv"');
            
            $output = fopen('php://output', 'w');
            if (!empty($data)) {
                fputcsv($output, array_keys($data[0]));
                foreach ($data as $row) {
                    fputcsv($output, $row);
                }
            }
            fclose($output);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid export type']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
