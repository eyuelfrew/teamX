<?php
require_once __DIR__ . '/includes/header.php';
requirePermission('finance.delete');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: finance_transactions.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM financial_transactions WHERE id = ?");
$stmt->execute([$id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    setFlash('error', 'Transaction not found.');
    header('Location: finance_transactions.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM financial_transactions WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('delete', 'financial_transaction', $id, "Deleted {$transaction['type']} transaction: \${$transaction['amount']} ({$transaction['category']})");
    setFlash('success', 'Transaction deleted successfully!');
} catch (PDOException $e) {
    setFlash('error', 'Failed to delete transaction: ' . $e->getMessage());
}

header('Location: finance_transactions.php');
exit;
