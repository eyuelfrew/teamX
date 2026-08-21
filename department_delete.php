<?php
require_once __DIR__ . '/includes/header.php';

if (!hasPermission('departments.delete')) {
    setFlash('error', 'You do not have permission to delete departments.');
    header('Location: departments.php');
    exit;
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: departments.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->execute([$id]);
$department = $stmt->fetch();

if (!$department) {
    setFlash('error', 'Department not found.');
    header('Location: departments.php');
    exit;
}

// Check for child departments
$childCount = $pdo->prepare("SELECT COUNT(*) FROM departments WHERE parent_id = ?");
$childCount->execute([$id]);
$childCount = $childCount->fetchColumn();

// Check for members
$memberCount = $pdo->prepare("SELECT COUNT(*) FROM members WHERE department_id = ?");
$memberCount->execute([$id]);
$memberCount = $memberCount->fetchColumn();

if ($childCount > 0 || $memberCount > 0) {
    setFlash('error', "Cannot delete department with {$childCount} sub-departments and {$memberCount} members. Reassign them first.");
    header('Location: departments.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('delete', 'department', $id, "Deleted department: {$department['name']}");
    setFlash('success', 'Department deleted successfully!');
} catch (PDOException $e) {
    setFlash('error', 'Failed to delete department: ' . $e->getMessage());
}

header('Location: departments.php');
exit;
