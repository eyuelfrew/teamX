<?php
namespace App\Modules\Finance\Controllers;

use App\Core\Database;

class InvoiceController {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * List all invoices
     */
    public function index() {
        $statusFilter = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        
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
        
        $invoices = $this->db->fetchAll("
            SELECT i.*, p.name as project_name, u.name as created_by_name
            FROM invoices i
            LEFT JOIN projects p ON i.project_id = p.id
            LEFT JOIN users u ON i.created_by = u.id
            {$where}
            ORDER BY i.created_at DESC
        ", $params);
        
        // Get summary stats
        $stats = $this->db->fetchAll("
            SELECT status, COUNT(*) as count, SUM(total) as total_amount
            FROM invoices
            GROUP BY status
        ");
        $stats = array_column($stats, null, 'status');
        
        require __DIR__ . '/../Views/invoices.php';
    }
    
    /**
     * Show invoice
     */
    public function show($id) {
        $invoice = $this->db->fetch("
            SELECT i.*, p.name as project_name, u.name as created_by_name
            FROM invoices i
            LEFT JOIN projects p ON i.project_id = p.id
            LEFT JOIN users u ON i.created_by = u.id
            WHERE i.id = ?
        ", [$id]);
        
        if (!$invoice) {
            setFlash('error', 'Invoice not found.');
            header('Location: /finance/invoices');
            exit;
        }
        
        $items = $this->db->fetchAll(
            "SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id",
            [$id]
        );
        
        require __DIR__ . '/../Views/invoice_show.php';
    }
    
    /**
     * Show create form
     */
    public function create() {
        $projects = $this->db->fetchAll("SELECT id, name FROM projects WHERE status != 'completed' ORDER BY name");
        
        require __DIR__ . '/../Views/invoice_create.php';
    }
    
    /**
     * Store a new invoice
     */
    public function store() {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /finance/invoices');
            exit;
        }
        
        $clientName = trim($_POST['client_name'] ?? '');
        $clientEmail = trim($_POST['client_email'] ?? '');
        $projectId = intval($_POST['project_id'] ?? 0) ?: null;
        $taxRate = floatval($_POST['tax_rate'] ?? 0);
        $dueDate = $_POST['due_date'] ?? null;
        $notes = trim($_POST['notes'] ?? '');
        
        // Get line items
        $itemDescriptions = $_POST['item_description'] ?? [];
        $itemQuantities = $_POST['item_quantity'] ?? [];
        $itemPrices = $_POST['item_price'] ?? [];
        
        if (empty($clientName)) {
            setFlash('error', 'Client name is required.');
            header('Location: /finance/invoices/create');
            exit;
        }
        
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
        
        // Generate invoice number
        $lastInvoice = $this->db->fetch("SELECT invoice_number FROM invoices ORDER BY id DESC LIMIT 1");
        $nextNumber = 1;
        if ($lastInvoice && preg_match('/INV-(\d+)/', $lastInvoice['invoice_number'], $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        }
        $invoiceNumber = 'INV-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        
        // Insert invoice
        $invoiceId = $this->db->insert('invoices', [
            'invoice_number' => $invoiceNumber,
            'client_name' => $clientName,
            'client_email' => $clientEmail,
            'project_id' => $projectId,
            'subtotal' => $subtotal,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'status' => 'draft',
            'due_date' => $dueDate,
            'notes' => $notes,
            'created_by' => $_SESSION['user_id'],
        ]);
        
        // Insert line items
        foreach ($items as $item) {
            $this->db->insert('invoice_items', [
                'invoice_id' => $invoiceId,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'amount' => $item['amount'],
            ]);
        }
        
        logActivity('created', 'invoice', $invoiceId, "Created invoice {$invoiceNumber} for {$clientName}");
        setFlash('success', 'Invoice created successfully!');
        header('Location: /finance/invoices');
        exit;
    }
    
    /**
     * Show edit form
     */
    public function edit($id) {
        $invoice = $this->db->fetch("SELECT * FROM invoices WHERE id = ?", [$id]);
        
        if (!$invoice) {
            setFlash('error', 'Invoice not found.');
            header('Location: /finance/invoices');
            exit;
        }
        
        $items = $this->db->fetchAll("SELECT * FROM invoice_items WHERE invoice_id = ?", [$id]);
        $projects = $this->db->fetchAll("SELECT id, name FROM projects WHERE status != 'completed' ORDER BY name");
        
        require __DIR__ . '/../Views/invoice_edit.php';
    }
    
    /**
     * Update an invoice
     */
    public function update($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /finance/invoices');
            exit;
        }
        
        $clientName = trim($_POST['client_name'] ?? '');
        $clientEmail = trim($_POST['client_email'] ?? '');
        $projectId = intval($_POST['project_id'] ?? 0) ?: null;
        $taxRate = floatval($_POST['tax_rate'] ?? 0);
        $dueDate = $_POST['due_date'] ?? null;
        $notes = trim($_POST['notes'] ?? '');
        
        $itemDescriptions = $_POST['item_description'] ?? [];
        $itemQuantities = $_POST['item_quantity'] ?? [];
        $itemPrices = $_POST['item_price'] ?? [];
        
        if (empty($clientName)) {
            setFlash('error', 'Client name is required.');
            header("Location: /finance/invoices/{$id}/edit");
            exit;
        }
        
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
        $this->db->update('invoices', [
            'client_name' => $clientName,
            'client_email' => $clientEmail,
            'project_id' => $projectId,
            'subtotal' => $subtotal,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'due_date' => $dueDate,
            'notes' => $notes,
        ], 'id = ?', [$id]);
        
        // Replace items
        $this->db->delete('invoice_items', 'invoice_id = ?', [$id]);
        foreach ($items as $item) {
            $this->db->insert('invoice_items', [
                'invoice_id' => $id,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'amount' => $item['amount'],
            ]);
        }
        
        logActivity('updated', 'invoice', $id, "Updated invoice");
        setFlash('success', 'Invoice updated successfully!');
        header("Location: /finance/invoices/{$id}");
        exit;
    }
    
    /**
     * Delete an invoice
     */
    public function destroy($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /finance/invoices');
            exit;
        }
        
        $invoice = $this->db->fetch("SELECT invoice_number FROM invoices WHERE id = ?", [$id]);
        
        if ($invoice) {
            $this->db->delete('invoice_items', 'invoice_id = ?', [$id]);
            $this->db->delete('invoices', 'id = ?', [$id]);
            logActivity('deleted', 'invoice', $id, "Deleted invoice {$invoice['invoice_number']}");
            setFlash('success', 'Invoice deleted successfully!');
        }
        
        header('Location: /finance/invoices');
        exit;
    }
    
    /**
     * Update invoice status
     */
    public function updateStatus($id) {
        if (!verifyCsrfToken()) {
            setFlash('error', 'Invalid security token.');
            header('Location: /finance/invoices');
            exit;
        }
        
        $status = $_POST['status'] ?? '';
        
        if (!in_array($status, ['sent', 'paid', 'cancelled'])) {
            setFlash('error', 'Invalid status.');
            header("Location: /finance/invoices/{$id}");
            exit;
        }
        
        $paidDate = $status === 'paid' ? date('Y-m-d') : null;
        
        $this->db->update('invoices', [
            'status' => $status,
            'paid_date' => $paidDate,
        ], 'id = ?', [$id]);
        
        $invoice = $this->db->fetch("SELECT invoice_number FROM invoices WHERE id = ?", [$id]);
        logActivity('updated', 'invoice', $id, "Updated invoice {$invoice['invoice_number']} status to {$status}");
        setFlash('success', 'Invoice status updated!');
        header("Location: /finance/invoices/{$id}");
        exit;
    }
}
