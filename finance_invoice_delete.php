<?php
require_once __DIR__ . '/includes/header.php';
requirePermission('finance.invoices');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: finance_invoices.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    setFlash('error', 'Invoice not found.');
    header('Location: finance_invoices.php');
    exit;
}

try {
    // Delete invoice items first
    $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?")->execute([$id]);
    
    // Delete invoice
    $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
    $stmt->execute([$id]);
    
    logActivity('delete', 'invoice', $id, "Deleted invoice {$invoice['invoice_number']}");
    setFlash('success', 'Invoice deleted successfully!');
} catch (PDOException $e) {
    setFlash('error', 'Failed to delete invoice: ' . $e->getMessage());
}

header('Location: finance_invoices.php');
exit;
