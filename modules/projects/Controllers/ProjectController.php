<?php
namespace App\Modules\Projects\Controllers;

use App\Core\Database;

class ProjectController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * List all projects
     */
    public function index() {
        $search = $_GET['search'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        
        $where = "WHERE 1=1";
        $params = [];
        
        if ($search) {
            $where .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        if ($statusFilter) {
            $where .= " AND p.status = ?";
            $params[] = $statusFilter;
        }
        
        $projects = $this->db->fetchAll("
            SELECT p.*, 
                   u.name as creator_name,
                   (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as task_count,
                   (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'done') as completed_tasks
            FROM projects p
            LEFT JOIN users u ON p.created_by = u.id
            {$where}
            ORDER BY p.created_at DESC
        ", $params);
        
        // Load view
        require __DIR__ . '/../Views/index.php';
    }
    
    /**
     * Show create form
     */
    public function create() {
        require __DIR__ . '/../Views/create.php';
    }
    
    /**
     * Store a new project
     */
    public function store() {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /projects');
            exit;
        }
        
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'planning';
        $priority = $_POST['priority'] ?? 'medium';
        $startDate = $_POST['start_date'] ?? null;
        $endDate = $_POST['end_date'] ?? null;
        $budget = floatval($_POST['budget'] ?? 0);
        
        if (empty($name)) {
            setFlash('error', 'Project name is required.');
            header('Location: /projects/create');
            exit;
        }
        
        $projectId = $this->db->insert('projects', [
            'name' => $name,
            'description' => $description,
            'status' => $status,
            'priority' => $priority,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'budget' => $budget,
            'created_by' => $_SESSION['user_id']
        ]);
        
        logActivity('created', 'project', $projectId, "Created project: {$name}");
        setFlash('success', 'Project created successfully!');
        header('Location: /projects');
        exit;
    }
    
    /**
     * Show a single project
     */
    public function show($id) {
        $project = $this->db->fetch("
            SELECT p.*, u.name as creator_name
            FROM projects p
            LEFT JOIN users u ON p.created_by = u.id
            WHERE p.id = ?
        ", [$id]);
        
        if (!$project) {
            setFlash('error', 'Project not found.');
            header('Location: /projects');
            exit;
        }
        
        $tasks = $this->db->fetchAll("
            SELECT t.*, m.name as assignee_name
            FROM tasks t
            LEFT JOIN members m ON t.assigned_to = m.id
            WHERE t.project_id = ?
            ORDER BY t.created_at DESC
        ", [$id]);
        
        require __DIR__ . '/../Views/show.php';
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $project = $this->db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);
        
        if (!$project) {
            setFlash('error', 'Project not found.');
            header('Location: /projects');
            exit;
        }
        
        require __DIR__ . '/../Views/edit.php';
    }
    
    /**
     * Update a project
     */
    public function update($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /projects');
            exit;
        }
        
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'planning';
        $priority = $_POST['priority'] ?? 'medium';
        $startDate = $_POST['start_date'] ?? null;
        $endDate = $_POST['end_date'] ?? null;
        $budget = floatval($_POST['budget'] ?? 0);
        
        if (empty($name)) {
            setFlash('error', 'Project name is required.');
            header("Location: /projects/{$id}/edit");
            exit;
        }
        
        $this->db->update('projects', [
            'name' => $name,
            'description' => $description,
            'status' => $status,
            'priority' => $priority,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'budget' => $budget,
        ], 'id = ?', [$id]);
        
        logActivity('updated', 'project', $id, "Updated project: {$name}");
        setFlash('success', 'Project updated successfully!');
        header("Location: /projects/{$id}");
        exit;
    }
    
    /**
     * Delete a project
     */
    public function destroy($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /projects');
            exit;
        }
        
        $project = $this->db->fetch("SELECT name FROM projects WHERE id = ?", [$id]);
        
        if ($project) {
            $this->db->delete('projects', 'id = ?', [$id]);
            logActivity('deleted', 'project', $id, "Deleted project: {$project['name']}");
            setFlash('success', 'Project deleted successfully!');
        }
        
        header('Location: /projects');
        exit;
    }
}
