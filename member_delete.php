<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requirePermission('team.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    setFlash('error', 'Invalid request.');
    header('Location: team.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare("SELECT name FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $m = $stmt->fetch();
    
    $stmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('deleted', 'member', $id, "Deleted member " . ($m['name'] ?? ''));
    setFlash('success', 'Team member deleted successfully!');
} else {
    setFlash('error', 'Invalid member ID.');
}

header('Location: team.php');
exit;
