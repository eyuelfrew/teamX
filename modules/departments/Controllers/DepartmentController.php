<?php
namespace App\Modules\Departments\Controllers;

use App\Core\Database;

class DepartmentController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * List all departments
     */
    public function index() {
        $deptFilter = $_GET['parent'] ?? '';
        $search = $_GET['search'] ?? '';
        
        $where = "WHERE d.status = 'active'";
        $params = [];
        
        if ($deptFilter) {
            $where .= " AND d.parent_id = ?";
            $params[] = $deptFilter;
        }
        
        if ($search) {
            $where .= " AND (d.name LIKE ? OR d.description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $departments = $this->db->fetchAll("
            SELECT d.*, 
                   m.name as manager_name, m.avatar_color as manager_color,
                   h.name as head_name,
                   (SELECT COUNT(*) FROM members WHERE department_id = d.id) as member_count,
                   (SELECT COUNT(*) FROM departments WHERE parent_id = d.id) as child_count,
                   (SELECT COALESCE(SUM(budget), 0) FROM departments WHERE parent_id = d.id) as child_budget_sum
            FROM departments d
            LEFT JOIN members m ON d.manager_id = m.id
            LEFT JOIN members h ON d.head_id = h.id
            {$where}
            ORDER BY d.name ASC
        ", $params);
        
        // Get parent departments for hierarchy
        $parentDepts = $this->db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
        
        // Get breadcrumb for current parent
        $breadcrumb = [];
        if ($deptFilter) {
            $currentId = $deptFilter;
            while ($currentId) {
                $parent = $this->db->fetch("SELECT id, name, parent_id FROM departments WHERE id = ?", [$currentId]);
                if ($parent) {
                    array_unshift($breadcrumb, $parent);
                    $currentId = $parent['parent_id'];
                } else {
                    break;
                }
            }
        }
        
        require __DIR__ . '/../Views/index.php';
    }
    
    /**
     * Show a single department
     */
    public function show($id) {
        $department = $this->db->fetch("
            SELECT d.*, 
                   m.name as manager_name, m.avatar_color as manager_color,
                   h.name as head_name
            FROM departments d
            LEFT JOIN members m ON d.manager_id = m.id
            LEFT JOIN members h ON d.head_id = h.id
            WHERE d.id = ?
        ", [$id]);
        
        if (!$department) {
            setFlash('error', 'Department not found.');
            header('Location: /departments');
            exit;
        }
        
        $members = $this->db->fetchAll("
            SELECT m.*, p.name as position_name
            FROM members m
            LEFT JOIN positions p ON m.position_id = p.id
            WHERE m.department_id = ? AND m.status = 'active'
            ORDER BY m.name
        ", [$id]);
        
        $childDepts = $this->db->fetchAll(
            "SELECT * FROM departments WHERE parent_id = ? AND status = 'active' ORDER BY name",
            [$id]
        );
        
        require __DIR__ . '/../Views/show.php';
    }
    
    /**
     * Show create form
     */
    public function create() {
        $parentDepts = $this->db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
        $members = $this->db->fetchAll("SELECT id, name FROM members WHERE status = 'active' ORDER BY name");
        
        require __DIR__ . '/../Views/create.php';
    }
    
    /**
     * Store a new department
     */
    public function store() {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /departments');
            exit;
        }
        
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $parentId = intval($_POST['parent_id'] ?? 0) ?: null;
        $managerId = intval($_POST['manager_id'] ?? 0) ?: null;
        $headId = intval($_POST['head_id'] ?? 0) ?: null;
        $budget = floatval($_POST['budget'] ?? 0);
        
        if (empty($name)) {
            setFlash('error', 'Department name is required.');
            header('Location: /departments/create');
            exit;
        }
        
        $deptId = $this->db->insert('departments', [
            'name' => $name,
            'description' => $description,
            'parent_id' => $parentId,
            'manager_id' => $managerId,
            'head_id' => $headId,
            'budget' => $budget,
        ]);
        
        logActivity('created', 'department', $deptId, "Created department: {$name}");
        setFlash('success', 'Department created successfully!');
        header('Location: /departments');
        exit;
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $department = $this->db->fetch("SELECT * FROM departments WHERE id = ?", [$id]);
        
        if (!$department) {
            setFlash('error', 'Department not found.');
            header('Location: /departments');
            exit;
        }
        
        $parentDepts = $this->db->fetchAll("SELECT id, name FROM departments WHERE status = 'active' AND id != ? ORDER BY name", [$id]);
        $members = $this->db->fetchAll("SELECT id, name FROM members WHERE status = 'active' ORDER BY name");
        
        $memberCount = $this->db->fetchColumn("SELECT COUNT(*) FROM members WHERE department_id = ?", [$id]);
        
        require __DIR__ . '/../Views/edit.php';
    }
    
    /**
     * Update a department
     */
    public function update($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /departments');
            exit;
        }
        
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $parentId = intval($_POST['parent_id'] ?? 0) ?: null;
        $managerId = intval($_POST['manager_id'] ?? 0) ?: null;
        $headId = intval($_POST['head_id'] ?? 0) ?: null;
        $budget = floatval($_POST['budget'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        
        // Prevent setting parent to self
        if ($parentId == $id) {
            setFlash('error', 'A department cannot be its own parent.');
            header("Location: /departments/{$id}/edit");
            exit;
        }
        
        if (empty($name)) {
            setFlash('error', 'Department name is required.');
            header("Location: /departments/{$id}/edit");
            exit;
        }
        
        $this->db->update('departments', [
            'name' => $name,
            'description' => $description,
            'parent_id' => $parentId,
            'manager_id' => $managerId,
            'head_id' => $headId,
            'budget' => $budget,
            'status' => $status,
        ], 'id = ?', [$id]);
        
        logActivity('updated', 'department', $id, "Updated department: {$name}");
        setFlash('success', 'Department updated successfully!');
        header('Location: /departments');
        exit;
    }
    
    /**
     * Delete a department
     */
    public function destroy($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /departments');
            exit;
        }
        
        // Check for child departments
        $childCount = $this->db->fetchColumn("SELECT COUNT(*) FROM departments WHERE parent_id = ?", [$id]);
        $memberCount = $this->db->fetchColumn("SELECT COUNT(*) FROM members WHERE department_id = ?", [$id]);
        
        if ($childCount > 0 || $memberCount > 0) {
            setFlash('error', "Cannot delete department with {$childCount} sub-departments and {$memberCount} members. Reassign them first.");
            header('Location: /departments');
            exit;
        }
        
        $department = $this->db->fetch("SELECT name FROM departments WHERE id = ?", [$id]);
        
        if ($department) {
            $this->db->delete('departments', 'id = ?', [$id]);
            logActivity('deleted', 'department', $id, "Deleted department: {$department['name']}");
            setFlash('success', 'Department deleted successfully!');
        }
        
        header('Location: /departments');
        exit;
    }
}
