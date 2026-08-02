<?php
require_once __DIR__ . '/includes/header.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: users.php');
    exit;
}

// Prevent self-deletion
if ($id == $_SESSION['user_id']) {
    setFlash('error', 'You cannot delete your own account.');
    header('Location: users.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'User not found.');
    header('Location: users.php');
    exit;
}

try {
    // Delete member record first
    $pdo->prepare("DELETE FROM members WHERE user_id = ?")->execute([$id]);
    
    // Delete user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('deleted', 'user', $id, "Deleted user: {$user['name']}");
    setFlash('success', 'User deleted successfully!');
} catch (PDOException $e) {
    setFlash('error', 'Failed to delete user: ' . $e->getMessage());
}

header('Location: users.php');
exit;
