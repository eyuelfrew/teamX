<?php
namespace App\Modules\Departments\Controllers;

use App\Core\Database;

class OrgChartController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Organization chart view
     */
    public function index() {
        // Get all members with their reporting structure
        $members = $this->db->fetchAll("
            SELECT m.*, 
                   d.name as department_name,
                   p.name as position_name, p.level as position_level,
                   rm.name as manager_name, rm.id as manager_id
            FROM members m
            LEFT JOIN departments d ON m.department_id = d.id
            LEFT JOIN positions p ON m.position_id = p.id
            LEFT JOIN members rm ON m.reports_to = rm.id
            WHERE m.status = 'active'
            ORDER BY COALESCE(p.level, 0) DESC, m.name ASC
        ");
        
        // Group by department
        $departments = [];
        foreach ($members as $member) {
            $dept = $member['department_name'] ?? 'Unassigned';
            if (!isset($departments[$dept])) {
                $departments[$dept] = [];
            }
            $departments[$dept][] = $member;
        }
        
        // Get top-level members (no manager)
        $topLevel = array_filter($members, function($m) { return empty($m['manager_id']); });
        
        // Build hierarchy for tree view
        $hierarchy = $this->buildTree($members);
        
        // Stats
        $totalMembers = count($members);
        $totalDepts = count($departments);
        $totalTopLevel = count($topLevel);
        
        require __DIR__ . '/../Views/orgchart.php';
    }
    
    /**
     * Build hierarchy tree
     */
    private function buildTree($members, $parentId = null) {
        $tree = [];
        foreach ($members as $member) {
            if ($member['reports_to'] == $parentId) {
                $member['children'] = $this->buildTree($members, $member['id']);
                $tree[] = $member;
            }
        }
        usort($tree, function($a, $b) {
            return ($b['position_level'] ?? 0) - ($a['position_level'] ?? 0);
        });
        return $tree;
    }
}
