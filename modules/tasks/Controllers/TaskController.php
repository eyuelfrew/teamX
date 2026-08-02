<?php
namespace App\Modules\Tasks\Controllers;

use App\Core\Database;

class TaskController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * List all tasks
     */
    public function index() {
        $search = $_GET['search'] ?? '';
        $projectFilter = $_GET['project'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        $priorityFilter = $_GET['priority'] ?? '';
        
        $where = "WHERE 1=1";
        $params = [];
        
        if ($search) {
            $where .= " AND (t.title LIKE ? OR t.description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        if ($projectFilter) {
            $where .= " AND t.project_id = ?";
            $params[] = $projectFilter;
        }
        
        if ($statusFilter) {
            $where .= " AND t.status = ?";
            $params[] = $statusFilter;
        }
        
        if ($priorityFilter) {
            $where .= " AND t.priority = ?";
            $params[] = $priorityFilter;
        }
        
        $tasks = $this->db->fetchAll("
            SELECT t.*, 
                   p.name as project_name,
                   m.name as assignee_name,
                   m.avatar_color as assignee_color
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.id
            LEFT JOIN members m ON t.assigned_to = m.id
            {$where}
            ORDER BY 
                CASE t.priority 
                    WHEN 'critical' THEN 1 
                    WHEN 'high' THEN 2 
                    WHEN 'medium' THEN 3 
                    WHEN 'low' THEN 4 
                END,
                t.due_date ASC
        ", $params);
        
        // Get projects for filter
        $projects = $this->db->fetchAll("SELECT id, name FROM projects ORDER BY name");
        
        // Get members for filter
        $members = $this->db->fetchAll("SELECT id, name FROM members WHERE status = 'active' ORDER BY name");
        
        require __DIR__ . '/../Views/index.php';
    }
    
    /**
     * Show create form
     */
    public function create() {
        $projects = $this->db->fetchAll("SELECT id, name FROM projects WHERE status != 'completed' ORDER BY name");
        $members = $this->db->fetchAll("SELECT id, name FROM members WHERE status = 'active' ORDER BY name");
        
        require __DIR__ . '/../Views/create.php';
    }
    
    /**
     * Store a new task
     */
    public function store() {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /tasks');
            exit;
        }
        
        $projectId = intval($_POST['project_id'] ?? 0);
        $assignedTo = intval($_POST['assigned_to'] ?? 0) ?: null;
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'todo';
        $priority = $_POST['priority'] ?? 'medium';
        $dueDate = $_POST['due_date'] ?? null;
        $storyPoints = intval($_POST['story_points'] ?? 0);
        
        if (empty($title) || !$projectId) {
            setFlash('error', 'Title and project are required.');
            header('Location: /tasks/create');
            exit;
        }
        
        $taskId = $this->db->insert('tasks', [
            'project_id' => $projectId,
            'assigned_to' => $assignedTo,
            'title' => $title,
            'description' => $description,
            'status' => $status,
            'priority' => $priority,
            'due_date' => $dueDate,
            'story_points' => $storyPoints,
        ]);
        
        // Notify assigned member
        if ($assignedTo) {
            $member = $this->db->fetch("SELECT user_id FROM members WHERE id = ?", [$assignedTo]);
            if ($member && $member['user_id']) {
                createNotification(
                    $member['user_id'],
                    'New Task Assigned',
                    "You have been assigned to task: {$title}",
                    'task',
                    $taskId,
                    $_SESSION['user_id'],
                    'notify_task_assigned'
                );
            }
        }
        
        logActivity('created', 'task', $taskId, "Created task: {$title}");
        setFlash('success', 'Task created successfully!');
        header('Location: /tasks');
        exit;
    }
    
    /**
     * Show a single task
     */
    public function show($id) {
        $task = $this->db->fetch("
            SELECT t.*, 
                   p.name as project_name,
                   m.name as assignee_name,
                   m.email as assignee_email
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.id
            LEFT JOIN members m ON t.assigned_to = m.id
            WHERE t.id = ?
        ", [$id]);
        
        if (!$task) {
            setFlash('error', 'Task not found.');
            header('Location: /tasks');
            exit;
        }
        
        require __DIR__ . '/../Views/show.php';
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $task = $this->db->fetch("SELECT * FROM tasks WHERE id = ?", [$id]);
        
        if (!$task) {
            setFlash('error', 'Task not found.');
            header('Location: /tasks');
            exit;
        }
        
        $projects = $this->db->fetchAll("SELECT id, name FROM projects WHERE status != 'completed' ORDER BY name");
        $members = $this->db->fetchAll("SELECT id, name FROM members WHERE status = 'active' ORDER BY name");
        
        require __DIR__ . '/../Views/edit.php';
    }
    
    /**
     * Update a task
     */
    public function update($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /tasks');
            exit;
        }
        
        $assignedTo = intval($_POST['assigned_to'] ?? 0) ?: null;
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'todo';
        $priority = $_POST['priority'] ?? 'medium';
        $dueDate = $_POST['due_date'] ?? null;
        $storyPoints = intval($_POST['story_points'] ?? 0);
        
        if (empty($title)) {
            setFlash('error', 'Title is required.');
            header("Location: /tasks/{$id}/edit");
            exit;
        }
        
        // Check if status changed to done
        $oldTask = $this->db->fetch("SELECT status, assigned_to FROM tasks WHERE id = ?", [$id]);
        $completedAt = ($status === 'done' && $oldTask['status'] !== 'done') ? date('Y-m-d H:i:s') : null;
        
        $updateData = [
            'assigned_to' => $assignedTo,
            'title' => $title,
            'description' => $description,
            'status' => $status,
            'priority' => $priority,
            'due_date' => $dueDate,
            'story_points' => $storyPoints,
        ];
        
        if ($completedAt) {
            $updateData['completed_at'] = $completedAt;
        }
        
        $this->db->update('tasks', $updateData, 'id = ?', [$id]);
        
        // Notify on assignment change
        if ($assignedTo && $assignedTo != $oldTask['assigned_to']) {
            $member = $this->db->fetch("SELECT user_id FROM members WHERE id = ?", [$assignedTo]);
            if ($member && $member['user_id']) {
                createNotification(
                    $member['user_id'],
                    'Task Assigned',
                    "You have been assigned to task: {$title}",
                    'task',
                    $id,
                    $_SESSION['user_id'],
                    'notify_task_assigned'
                );
            }
        }
        
        logActivity('updated', 'task', $id, "Updated task: {$title}");
        setFlash('success', 'Task updated successfully!');
        header("Location: /tasks/{$id}");
        exit;
    }
    
    /**
     * Delete a task
     */
    public function destroy($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /tasks');
            exit;
        }
        
        $task = $this->db->fetch("SELECT title FROM tasks WHERE id = ?", [$id]);
        
        if ($task) {
            $this->db->delete('tasks', 'id = ?', [$id]);
            logActivity('deleted', 'task', $id, "Deleted task: {$task['title']}");
            setFlash('success', 'Task deleted successfully!');
        }
        
        header('Location: /tasks');
        exit;
    }
}
