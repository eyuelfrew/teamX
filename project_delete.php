<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requirePermission('projects.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    setFlash('error', 'Invalid request.');
    header('Location: projects.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare("SELECT name FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    
    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('deleted', 'project', $id, "Deleted project " . ($p['name'] ?? ''));
    setFlash('success', 'Project deleted successfully!');
} else {
    setFlash('error', 'Invalid project ID.');
}

header('Location: projects.php');
exit;
