<?php
$pageTitle = 'Invoices';
require_once __DIR__ . '/includes/header.php';
requirePermission('finance.invoices');

$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where = "WHERE 1=1";
$params = [];

if ($statusFilter) {
    $where .= " AND i.status = ?";
    $params[] = $statusFilter;
}

if ($search) {
    $where .= " AND (i.invoice_number LIKE ? OR i.client_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get invoices
$query = "SELECT i.*, p.name as project_name, u.name as created_by_name
          FROM invoices i
          LEFT JOIN projects p ON i.project_id = p.id
          LEFT JOIN users u ON i.created_by = u.id
          $where
          ORDER BY i.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

// Get summary stats
$stats = array_column($pdo->query("
    SELECT
        status,
        COUNT(*) as count,
        SUM(total) as total_amount
    FROM invoices
    GROUP BY status
")->fetchAll(), null, 'status');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-file-invoice"></i> Invoices</h1>
        <p class="page-subtitle">Manage client invoices and payments</p>
    </div>
    <a href="finance_invoice_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Invoice</a>
</div>

<!-- Stats Cards -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="card" style="border-left:4px solid #636e72; text-align:center;">
        <div style="font-size:24px; font-weight:700; color:#636e72;"><?= $stats['draft']['count'] ?? 0 ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Draft</div>
        <div style="font-size:11px; color:var(--text-muted);">$<?= number_format($stats['draft']['total_amount'] ?? 0, 2) ?></div>
    </div>
    <div class="card" style="border-left:4px solid #0984e3; text-align:center;">
        <div style="font-size:24px; font-weight:700; color:#0984e3;"><?= $stats['sent']['count'] ?? 0 ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Sent</div>
        <div style="font-size:11px; color:var(--text-muted);">$<?= number_format($stats['sent']['total_amount'] ?? 0, 2) ?></div>
    </div>
    <div class="card" style="border-left:4px solid #00b894; text-align:center;">
        <div style="font-size:24px; font-weight:700; color:#00b894;"><?= $stats['paid']['count'] ?? 0 ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Paid</div>
        <div style="font-size:11px; color:var(--text-muted);">$<?= number_format($stats['paid']['total_amount'] ?? 0, 2) ?></div>
    </div>
    <div class="card" style="border-left:4px solid #e17055; text-align:center;">
        <div style="font-size:24px; font-weight:700; color:#e17055;"><?= $stats['overdue']['count'] ?? 0 ?></div>
        <div style="font-size:12px; color:var(--text-muted);">Overdue</div>
        <div style="font-size:11px; color:var(--text-muted);">$<?= number_format($stats['overdue']['total_amount'] ?? 0, 2) ?></div>
    </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="text" name="search" class="form-control" placeholder="Search invoices..." value="<?= sanitize($search) ?>" style="width:250px;">
        
        <select name="status" class="form-control" style="width:150px;">
            <option value="">All Status</option>
            <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="sent" <?= $statusFilter === 'sent' ? 'selected' : '' ?>>Sent</option>
            <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
            <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
            <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>
        
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
    </form>
</div>

<!-- Invoices Table -->
<div class="card">
    <?php if (!empty($invoices)): ?>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid var(--border);">
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Invoice #</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Client</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Project</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Amount</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Due Date</th>
                    <th style="text-align:left; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Status</th>
                    <th style="text-align:center; padding:12px; font-size:12px; color:var(--text-muted); font-weight:600;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $inv): ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:12px; font-weight:600; color:var(--text-primary);"><?= sanitize($inv['invoice_number']) ?></td>
                    <td style="padding:12px; color:var(--text-primary);"><?= sanitize($inv['client_name']) ?></td>
                    <td style="padding:12px; color:var(--text-muted);"><?= $inv['project_name'] ? sanitize($inv['project_name']) : '-' ?></td>
                    <td style="padding:12px; font-weight:600; color:var(--text-primary);">$<?= number_format($inv['total'], 2) ?></td>
                    <td style="padding:12px; color:var(--text-muted);">
                        <?= $inv['due_date'] ? date('M j, Y', strtotime($inv['due_date'])) : '-' ?>
                    </td>
                    <td style="padding:12px;">
                        <?php
                        $statusColors = [
                            'draft' => '#636e72',
                            'sent' => '#0984e3',
                            'paid' => '#00b894',
                            'overdue' => '#e17055',
                            'cancelled' => '#d63031',
                        ];
                        $statusColor = $statusColors[$inv['status']] ?? '#636e72';
                        ?>
                        <span style="display:inline-block; padding:4px 10px; border-radius:12px; font-size:11px; font-weight:500; background:<?= $statusColor ?>20; color:<?= $statusColor ?>;">
                            <?= ucfirst($inv['status']) ?>
                        </span>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <a href="finance_invoice_view.php?id=<?= $inv['id'] ?>" style="color:var(--primary); margin:0 4px;" title="View"><i class="fas fa-eye"></i></a>
                        <a href="finance_invoice_edit.php?id=<?= $inv['id'] ?>" style="color:var(--primary); margin:0 4px;" title="Edit"><i class="fas fa-edit"></i></a>
                        <a href="finance_invoice_delete.php?id=<?= $inv['id'] ?>" style="color:#e17055; margin:0 4px;" title="Delete" onclick="return confirm('Delete this invoice?')"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div style="text-align:center; padding:48px;">
        <i class="fas fa-file-invoice" style="font-size:48px; color:var(--text-muted); margin-bottom:16px;"></i>
        <h3 style="color:var(--text-secondary); margin-bottom:8px;">No Invoices Found</h3>
        <p style="color:var(--text-muted); margin-bottom:20px;">Create your first invoice to start billing clients.</p>
        <a href="finance_invoice_create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create Invoice</a>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
