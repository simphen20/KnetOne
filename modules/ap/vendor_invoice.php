<?php
// modules/ap/vendor_invoice.php - Create Vendor Invoice (AP)
require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if (!has_permission('gl_post')) {
    die("<div class='alert alert-danger m-5'>Access Denied: Insufficient permissions.</div>");
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = $_POST['supplier_id'] ?? 0;
    $invoice_number = $_POST['invoice_number'] ?? '';
    $invoice_date = $_POST['invoice_date'] ?? date('Y-m-d');
    $expense_account = $_POST['expense_account'] ?? 0;
    $total_amount = floatval($_POST['total_amount'] ?? 0);
    $description = "Vendor Invoice: " . $invoice_number;

    // Check for duplicate invoice number
    $check = $conn->prepare("SELECT id FROM vendor_invoices WHERE invoice_number = ? AND supplier_id = ?");
    $check->bind_param("si", $invoice_number, $supplier_id);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        $error = "This invoice number has already been registered for this supplier.";
    } elseif ($total_amount <= 0) {
        $error = "Invoice amount must be greater than zero.";
    } else {
        $conn->begin_transaction();
        try {
            // 1. Insert vendor invoice
            $stmt = $conn->prepare("INSERT INTO vendor_invoices (invoice_number, supplier_id, invoice_date, total_amount, created_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sisdi", $invoice_number, $supplier_id, $invoice_date, $total_amount, $_SESSION['user_id']);
            $stmt->execute();
            $invoice_id = $conn->insert_id;

            // 2. Prepare Journal Data
            $journal_data = [
                'date' => $invoice_date,
                'reference' => 'INV-' . $invoice_number,
                'description' => $description,
                'period' => date('Y-m', strtotime($invoice_date))
            ];

            // 3. Define Lines (Debit Selected Expense, Credit AP Liability)
            // Note: 2000 is usually the standard AP control account
            $lines = [
                ['account_id' => $expense_account, 'debit' => $total_amount, 'credit' => 0, 'description' => $description],
                ['account_id' => 2000, 'debit' => 0, 'credit' => $total_amount, 'description' => 'Accounts Payable']
            ];

            if (post_journal($journal_data, $lines)) {
                $conn->commit();
                $success = "Invoice #$invoice_number posted successfully to Ledger.";
            } else {
                throw new Exception("Journal posting failed. Check if account codes exist.");
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "System Error: " . $e->getMessage();
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-primary fw-bold mb-1"><i class="fas fa-file-invoice-dollar me-2"></i>New Vendor Invoice</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="suppliers.php">Payables</a></li>
                        <li class="breadcrumb-item active">New Invoice</li>
                    </ol>
                </nav>
            </div>
            <a href="purchase_invoice_list.php" class="btn btn-outline-primary"><i class="fas fa-list me-1"></i> View History</a>
        </div>

        <?php if ($error): ?><div class="alert alert-danger shadow-sm border-start border-4 border-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success shadow-sm border-start border-4 border-success"><?= $success ?></div><?php endif; ?>

        <div class="card shadow border-0">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Supplier / Vendor</label>
                            <select name="supplier_id" class="form-select form-select-lg border-primary" required>
                                <option value="">Select Supplier...</option>
                                <?php
                                $suppliers = $conn->query("SELECT id, supplier_name FROM suppliers ORDER BY supplier_name");
                                while ($s = $suppliers->fetch_assoc()) {
                                    echo "<option value='{$s['id']}'>".htmlspecialchars($s['supplier_name'])."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Vendor Invoice #</label>
                            <input type="text" name="invoice_number" class="form-control form-control-lg" required placeholder="Ex: INV/2024/001">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Invoice Date</label>
                            <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Debit Account (Expense/Asset)</label>
                            <select name="expense_account" class="form-select" required>
                                <option value="">Select Account...</option>
                                <?php
                                // Fetching only Expense (5xxx) and Assets (1xxx) for debits
                                $accounts = $conn->query("SELECT id, account_code, account_name FROM chart_of_accounts WHERE account_code LIKE '5%' OR account_code LIKE '1%' ORDER BY account_code");
                                while ($a = $accounts->fetch_assoc()) {
                                    echo "<option value='{$a['id']}'>{$a['account_code']} - {$a['account_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Amount (RWF)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">RWF</span>
                                <input type="number" step="0.01" name="total_amount" class="form-control form-control-lg text-end fw-bold text-primary" placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="col-12 mt-4 text-end">
                            <hr>
                            <button type="submit" class="btn btn-primary btn-lg px-5 shadow">
                                <i class="fas fa-check-circle me-2"></i> Post to Accounts Payable
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>