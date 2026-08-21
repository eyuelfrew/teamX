<?php
$pageTitle = 'Edit Invoice';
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

// Get existing items
$itemStmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id");
$itemStmt->execute([$id]);
$existingItems = $itemStmt->fetchAll();

$error = '';

// Get projects for dropdown
$projects = $pdo->query("SELECT id, name FROM projects WHERE status != 'completed' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Invalid security token.';
    } else {
        $clientName = trim($_POST['client_name'] ?? '');
        $clientEmail = trim($_POST['client_email'] ?? '');
        $projectId = intval($_POST['project_id'] ?? null) ?: null;
        $taxRate = floatval($_POST['tax_rate'] ?? 0);
        $dueDate = $_POST['due_date'] ?? null;
        $notes = trim($_POST['notes'] ?? '');
        
        // Get line items
        $itemDescriptions = $_POST['item_description'] ?? [];
        $itemQuantities = $_POST['item_quantity'] ?? [];
        $itemPrices = $_POST['item_price'] ?? [];
        
        if (empty($clientName)) {
            $error = 'Client name is required.';
        } else {
            try {
                // Calculate totals
                $subtotal = 0;
                $items = [];
                for ($i = 0; $i < count($itemDescriptions); $i++) {
                    if (!empty($itemDescriptions[$i])) {
                        $qty = floatval($itemQuantities[$i] ?? 1);
                        $price = floatval($itemPrices[$i] ?? 0);
                        $amount = $qty * $price;
                        $subtotal += $amount;
                        $items[] = [
                            'description' => $itemDescriptions[$i],
                            'quantity' => $qty,
                            'unit_price' => $price,
                            'amount' => $amount,
                        ];
                    }
                }
                
                $taxAmount = $subtotal * ($taxRate / 100);
                $total = $subtotal + $taxAmount;
                
                // Update invoice
                $stmt = $pdo->prepare("UPDATE invoices SET client_name=?, client_email=?, project_id=?, subtotal=?, tax_rate=?, tax_amount=?, total=?, due_date=?, notes=? WHERE id=?");
                $stmt->execute([$clientName, $clientEmail, $projectId, $subtotal, $taxRate, $taxAmount, $total, $dueDate, $notes, $id]);
                
                // Delete old items and insert new ones
                $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?")->execute([$id]);
                
                $itemStmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, amount) VALUES (?, ?, ?, ?, ?)");
                foreach ($items as $item) {
                    $itemStmt->execute([$id, $item['description'], $item['quantity'], $item['unit_price'], $item['amount']]);
                }
                
                logActivity('update', 'invoice', $id, "Updated invoice {$invoice['invoice_number']}");
                setFlash('success', 'Invoice updated successfully!');
                header('Location: finance_invoice_view.php?id=' . $id);
                exit;
            } catch (PDOException $e) {
                $error = 'Failed to update invoice: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-edit"></i> Edit Invoice <?= sanitize($invoice['invoice_number']) ?></h1>
        <p class="page-subtitle">Update invoice details</p>
    </div>
    <a href="finance_invoice_view.php?id=<?= $id ?>" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Invoice</a>
</div>

<form method="POST">
    <?= csrfField() ?>
    
    <div style="display:grid; grid-template-columns:2fr 1fr; gap:20px;">
        <!-- Left Column: Invoice Details -->
        <div>
            <!-- Client Info -->
            <div class="card" style="margin-bottom:20px;">
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                    <i class="fas fa-user"></i> Client Information
                </h3>
                
                <?php if ($error): ?>
                <div class="login-error" style="margin-bottom:16px;">
                    <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="form-label">Client Name *</label>
                    <input type="text" name="client_name" class="form-control" required value="<?= sanitize($_POST['client_name'] ?? $invoice['client_name']) ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Client Email</label>
                    <input type="email" name="client_email" class="form-control" value="<?= sanitize($_POST['client_email'] ?? $invoice['client_email']) ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Project</label>
                    <select name="project_id" class="form-control">
                        <option value="">None</option>
                        <?php foreach ($projects as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= ($invoice['project_id'] == $p['id']) ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <!-- Line Items -->
            <div class="card">
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                    <i class="fas fa-list"></i> Line Items
                </h3>
                
                <div id="lineItems">
                    <?php foreach ($existingItems as $item): ?>
                    <div class="line-item" style="display:grid; grid-template-columns:3fr 1fr 1fr 1fr 40px; gap:10px; margin-bottom:10px; align-items:end;">
                        <div>
                            <label style="font-size:11px; color:var(--text-muted);">Description</label>
                            <input type="text" name="item_description[]" class="form-control" required value="<?= sanitize($item['description']) ?>">
                        </div>
                        <div>
                            <label style="font-size:11px; color:var(--text-muted);">Qty</label>
                            <input type="number" name="item_quantity[]" class="form-control" min="0.01" step="0.01" value="<?= $item['quantity'] ?>" required onchange="updateTotals()">
                        </div>
                        <div>
                            <label style="font-size:11px; color:var(--text-muted);">Unit Price</label>
                            <input type="number" name="item_price[]" class="form-control" min="0" step="0.01" value="<?= $item['unit_price'] ?>" required onchange="updateTotals()">
                        </div>
                        <div>
                            <label style="font-size:11px; color:var(--text-muted);">Amount</label>
                            <input type="text" class="form-control item-amount" readonly value="$<?= number_format($item['amount'], 2) ?>" style="background:var(--bg-input);">
                        </div>
                        <div style="padding-bottom:4px;">
                            <button type="button" class="btn btn-icon" onclick="removeItem(this)" style="color:#e17055; width:32px; height:32px;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <button type="button" class="btn btn-outline" onclick="addItem()" style="margin-top:10px;">
                    <i class="fas fa-plus"></i> Add Item
                </button>
            </div>
        </div>
        
        <!-- Right Column: Summary -->
        <div>
            <div class="card" style="position:sticky; top:20px;">
                <h3 style="font-size:14px; font-weight:600; color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">
                    <i class="fas fa-calculator"></i> Invoice Summary
                </h3>
                
                <div class="form-group">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control" value="<?= sanitize($_POST['due_date'] ?? $invoice['due_date']) ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tax Rate (%)</label>
                    <input type="number" name="tax_rate" class="form-control" min="0" max="100" step="0.01" value="<?= sanitize($_POST['tax_rate'] ?? $invoice['tax_rate']) ?>" onchange="updateTotals()">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3"><?= sanitize($_POST['notes'] ?? $invoice['notes']) ?></textarea>
                </div>
                
                <div style="border-top:1px solid var(--border); padding-top:16px; margin-top:16px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13px;">
                        <span style="color:var(--text-muted);">Subtotal:</span>
                        <span id="subtotal" style="color:var(--text-primary);">$<?= number_format($invoice['subtotal'], 2) ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13px;">
                        <span style="color:var(--text-muted);">Tax:</span>
                        <span id="taxAmount" style="color:var(--text-primary);">$<?= number_format($invoice['tax_amount'], 2) ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding-top:8px; border-top:1px solid var(--border); font-size:16px; font-weight:600;">
                        <span style="color:var(--text-primary);">Total:</span>
                        <span id="total" style="color:var(--primary);">$<?= number_format($invoice['total'], 2) ?></span>
                    </div>
                </div>
                
                <div style="margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fas fa-save"></i> Update Invoice</button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
function addItem() {
    const container = document.getElementById('lineItems');
    const newItem = document.createElement('div');
    newItem.className = 'line-item';
    newItem.style.cssText = 'display:grid; grid-template-columns:3fr 1fr 1fr 1fr 40px; gap:10px; margin-bottom:10px; align-items:end;';
    newItem.innerHTML = `
        <div>
            <label style="font-size:11px; color:var(--text-muted);">Description</label>
            <input type="text" name="item_description[]" class="form-control" placeholder="Service or product" required>
        </div>
        <div>
            <label style="font-size:11px; color:var(--text-muted);">Qty</label>
            <input type="number" name="item_quantity[]" class="form-control" min="0.01" step="0.01" value="1" required onchange="updateTotals()">
        </div>
        <div>
            <label style="font-size:11px; color:var(--text-muted);">Unit Price</label>
            <input type="number" name="item_price[]" class="form-control" min="0" step="0.01" placeholder="0.00" required onchange="updateTotals()">
        </div>
        <div>
            <label style="font-size:11px; color:var(--text-muted);">Amount</label>
            <input type="text" class="form-control item-amount" readonly value="$0.00" style="background:var(--bg-input);">
        </div>
        <div style="padding-bottom:4px;">
            <button type="button" class="btn btn-icon" onclick="removeItem(this)" style="color:#e17055; width:32px; height:32px;">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(newItem);
}

function removeItem(btn) {
    const items = document.querySelectorAll('.line-item');
    if (items.length > 1) {
        btn.closest('.line-item').remove();
        updateTotals();
    }
}

function updateTotals() {
    let subtotal = 0;
    const quantities = document.querySelectorAll('input[name="item_quantity[]"]');
    const prices = document.querySelectorAll('input[name="item_price[]"]');
    const amounts = document.querySelectorAll('.item-amount');
    
    for (let i = 0; i < quantities.length; i++) {
        const qty = parseFloat(quantities[i].value) || 0;
        const price = parseFloat(prices[i].value) || 0;
        const amount = qty * price;
        amounts[i].value = '$' + amount.toFixed(2);
        subtotal += amount;
    }
    
    const taxRate = parseFloat(document.querySelector('input[name="tax_rate"]').value) || 0;
    const taxAmount = subtotal * (taxRate / 100);
    const total = subtotal + taxAmount;
    
    document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('taxAmount').textContent = '$' + taxAmount.toFixed(2);
    document.getElementById('total').textContent = '$' + total.toFixed(2);
}

// Initialize totals on load
document.addEventListener('DOMContentLoaded', updateTotals);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
