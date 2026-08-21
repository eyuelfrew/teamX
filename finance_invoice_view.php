<?php
$pageTitle = 'View Invoice';
require_once __DIR__ . '/includes/header.php';
requirePermission('finance.invoices');

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: finance_invoices.php');
    exit;
}

$stmt = $pdo->prepare("SELECT i.*, p.name as project_name, u.name as created_by_name
                        FROM invoices i
                        LEFT JOIN projects p ON i.project_id = p.id
                        LEFT JOIN users u ON i.created_by = u.id
                        WHERE i.id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    setFlash('error', 'Invoice not found.');
    header('Location: finance_invoices.php');
    exit;
}

// Get invoice items
$itemStmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id");
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();

$statusColors = [
    'draft' => '#636e72',
    'sent' => '#0984e3',
    'paid' => '#00b894',
    'overdue' => '#e17055',
    'cancelled' => '#d63031',
];
$statusColor = $statusColors[$invoice['status']] ?? '#636e72';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-file-invoice"></i> Invoice <?= sanitize($invoice['invoice_number']) ?></h1>
        <p class="page-subtitle">Invoice details and line items</p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="finance_invoice_edit.php?id=<?= $id ?>" class="btn btn-outline"><i class="fas fa-edit"></i> Edit</a>
        <a href="finance_invoices.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>

<div style="display:grid; grid-template-columns:2fr 1fr; gap:20px;">
    <!-- Invoice Details -->
    <div class="card">
        <!-- Header -->
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; padding-bottom:24px; border-bottom:1px solid var(--border);">
            <div>
                <h2 style="font-size:24px; font-weight:700; color:var(--primary); margin:0;">INVOICE</h2>
                <p style="font-size:14px; color:var(--text-muted); margin:4px 0 0;"><?= sanitize($invoice['invoice_number']) ?></p>
            </div>
            <span style="display:inline-block; padding:6px 16px; border-radius:20px; font-size:13px; font-weight:600; background:<?= $statusColor ?>20; color:<?= $statusColor ?>;">
                <?= ucfirst($invoice['status']) ?>
            </span>
        </div>
        
        <!-- Client Info -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px;">
            <div>
                <h4 style="font-size:12px; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px;">Bill To</h4>
                <p style="font-size:16px; font-weight:600; color:var(--text-primary); margin:0;"><?= sanitize($invoice['client_name']) ?></p>
                <?php if ($invoice['client_email']): ?>
                <p style="font-size:13px; color:var(--text-muted); margin:4px 0 0;"><?= sanitize($invoice['client_email']) ?></p>
                <?php endif; ?>
            </div>
            <div>
                <h4 style="font-size:12px; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px;">Invoice Details</h4>
                <p style="font-size:13px; color:var(--text-primary); margin:0;">
                    <strong>Date:</strong> <?= date('M j, Y', strtotime($invoice['created_at'])) ?>
                </p>
                <?php if ($invoice['due_date']): ?>
                <p style="font-size:13px; color:var(--text-primary); margin:4px 0 0;">
                    <strong>Due Date:</strong> <?= date('M j, Y', strtotime($invoice['due_date'])) ?>
                </p>
                <?php endif; ?>
                <?php if ($invoice['project_name']): ?>
                <p style="font-size:13px; color:var(--text-primary); margin:4px 0 0;">
                    <strong>Project:</strong> <?= sanitize($invoice['project_name']) ?>
                </p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Line Items -->
        <table style="width:100%; border-collapse:collapse; margin-bottom:24px;">
            <thead>
                <tr style="border-bottom:2px solid var(--border);">
                    <th style="text-align:left; padding:10px; font-size:12px; color:var(--text-muted);">Description</th>
                    <th style="text-align:center; padding:10px; font-size:12px; color:var(--text-muted);">Qty</th>
                    <th style="text-align:right; padding:10px; font-size:12px; color:var(--text-muted);">Unit Price</th>
                    <th style="text-align:right; padding:10px; font-size:12px; color:var(--text-muted);">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:10px; font-size:13px; color:var(--text-primary);"><?= sanitize($item['description']) ?></td>
                    <td style="padding:10px; font-size:13px; color:var(--text-muted); text-align:center;"><?= $item['quantity'] ?></td>
                    <td style="padding:10px; font-size:13px; color:var(--text-muted); text-align:right;">$<?= number_format($item['unit_price'], 2) ?></td>
                    <td style="padding:10px; font-size:13px; color:var(--text-primary); text-align:right; font-weight:500;">$<?= number_format($item['amount'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Notes -->
        <?php if ($invoice['notes']): ?>
        <div style="margin-top:24px; padding-top:24px; border-top:1px solid var(--border);">
            <h4 style="font-size:12px; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px;">Notes</h4>
            <p style="font-size:13px; color:var(--text-secondary); line-height:1.6; white-space:pre-wrap;"><?= sanitize($invoice['notes']) ?></p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Summary -->
    <div>
        <div class="card" style="position:sticky; top:20px;">
            <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                <i class="fas fa-calculator"></i> Summary
            </h3>
            
            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13px;">
                <span style="color:var(--text-muted);">Subtotal:</span>
                <span style="color:var(--text-primary);">$<?= number_format($invoice['subtotal'], 2) ?></span>
            </div>
            
            <?php if ($invoice['tax_rate'] > 0): ?>
            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13px;">
                <span style="color:var(--text-muted);">Tax (<?= $invoice['tax_rate'] ?>%):</span>
                <span style="color:var(--text-primary);">$<?= number_format($invoice['tax_amount'], 2) ?></span>
            </div>
            <?php endif; ?>
            
            <div style="display:flex; justify-content:space-between; padding-top:12px; border-top:1px solid var(--border); margin-top:12px; font-size:18px; font-weight:700;">
                <span style="color:var(--text-primary);">Total:</span>
                <span style="color:var(--primary);">$<?= number_format($invoice['total'], 2) ?></span>
            </div>
            
            <?php if ($invoice['paid_date']): ?>
            <div style="margin-top:16px; padding:12px; background:rgba(0,184,148,0.1); border-radius:8px; text-align:center;">
                <i class="fas fa-check-circle" style="color:#00b894;"></i>
                <span style="font-size:13px; color:#00b894; font-weight:500;">Paid on <?= date('M j, Y', strtotime($invoice['paid_date'])) ?></span>
            </div>
            <?php endif; ?>
            
            <div style="margin-top:16px; display:flex; flex-direction:column; gap:8px;">
                <?php if ($invoice['status'] === 'draft'): ?>
                <form method="POST" action="finance_invoice_update_status.php">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="status" value="sent">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-paper-plane"></i> Send Invoice</button>
                </form>
                <?php elseif ($invoice['status'] === 'sent' || $invoice['status'] === 'overdue'): ?>
                <form method="POST" action="finance_invoice_update_status.php">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="status" value="paid">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-primary" style="width:100%; background:#00b894;"><i class="fas fa-check"></i> Mark as Paid</button>
                </form>
                <?php endif; ?>
                
                <a href="finance_invoice_edit.php?id=<?= $id ?>" class="btn btn-outline" style="width:100%;"><i class="fas fa-edit"></i> Edit Invoice</a>
                <a href="finance_invoice_delete.php?id=<?= $id ?>" class="btn btn-outline" style="width:100%; color:#e17055;" onclick="return confirm('Delete this invoice?')"><i class="fas fa-trash"></i> Delete Invoice</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
