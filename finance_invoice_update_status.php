<?php
require_once __DIR__ . '/includes/header.php';
requirePermission('finance.invoices');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: finance_invoices.php');
    exit;
}

if (!verifyCsrfToken()) {
    setFlash('error', 'Invalid security token.');
    header('Location: finance_invoices.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!$id || !in_array($status, ['sent', 'paid', 'cancelled'])) {
    setFlash('error', 'Invalid request.');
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
    $paidDate = $status === 'paid' ? date('Y-m-d') : null;
    $stmt = $pdo->prepare("UPDATE invoices SET status = ?, paid_date = ? WHERE id = ?");
    $stmt->execute([$status, $paidDate, $id]);
    
    logActivity('update', 'invoice', $id, "Updated invoice {$invoice['invoice_number']} status to $status");
    setFlash('success', 'Invoice status updated!');
} catch (PDOException $e) {
    setFlash('error', 'Failed to update invoice: ' . $e->getMessage());
}

header('Location: finance_invoice_view.php?id=' . $id);
exit;
