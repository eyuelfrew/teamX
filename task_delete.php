<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requirePermission('tasks.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    setFlash('error', 'Invalid request.');
    header('Location: tasks.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare("SELECT title FROM tasks WHERE id = ?");
    $stmt->execute([$id]);
    $t = $stmt->fetch();
    
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('deleted', 'task', $id, "Deleted task " . ($t['title'] ?? ''));
    setFlash('success', 'Task deleted successfully!');
} else {
    setFlash('error', 'Invalid task ID.');
}

header('Location: tasks.php');
exit;
