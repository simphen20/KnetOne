<?php
// reports/vendor_ledger.php - Vendor Ledger / Detailed Statement
require_once '../includes/auth.php';
require_once '../config/db.php';

$supplier_id = intval($_GET['supplier_id'] ?? 0);

if ($supplier_id <= 0) {
    header("Location: vendor_statements.php");
    exit;
}

include '../includes/header.php';
include '../includes/sidebar.php';

// Get supplier details
$supplier = null;
$stmt = $conn->prepare("SELECT supplier_name, contact_person, phone, email FROM suppliers WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $supplier_id);
    $stmt->execute();
    $supplier = $stmt->get_result()->fetch_assoc();
}

if (!$supplier) {
    echo '<div class="alert alert-danger m-4">Supplier not found or invalid ID.</div>';
    include '../includes/footer.php';
    exit;
}

// Get all invoices for this supplier
$result = null;
$sql = "SELECT 
            vi.invoice_no,
            vi.invoice_date,
            vi.total_amount,
            vi.status,
            vi.payment_date,
            vi.reference
        FROM vendor_invoices vi
        WHERE vi.supplier_id = ?
        ORDER BY vi.invoice_date DESC, vi.id DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $supplier_id);
    $stmt->execute();
    $result = $stmt->get_result();
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-primary fw-bold">
                    <i class="fas fa-file-invoice-dollar me-2"></i> 
                    Vendor Ledger
                </h2>
                <h5 class="text-muted"><?= htmlspecialchars($supplier['supplier_name']) ?></h5>
            </div>
            <div class="text-end d-print-none">
                <button onclick="window.print()" class="btn btn-white border shadow-sm me-2">
                    <i class="fas fa-print me-1"></i> Print Ledger
                </button>
                <a href="vendor_statements.php" class="btn btn-secondary">
                    ← Back to Vendor List
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-primary border-4 h-100">
                    <div class="card-body">
                        <small class="text-muted">Total Invoiced</small>
                        <h4 class="fw-bold mb-0 text-primary">0 RWF</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-success border-4 h-100">
                    <div class="card-body">
                        <small class="text-muted">Total Paid</small>
                        <h4 class="fw-bold mb-0 text-success">0 RWF</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-danger border-4 h-100">
                    <div class="card-body">
                        <small class="text-muted">Outstanding Balance</small>
                        <h4 class="fw-bold mb-0 text-danger">0 RWF</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Ledger Table -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold">Transaction History</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Invoice No</th>
                                <th>Date</th>
                                <th class="text-end">Amount (RWF)</th>
                                <th class="text-center">Status</th>
                                <th class="text-end pe-4">Payment Date</th>
                                <th>Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $grand_total = 0;
                            if ($result && $result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $grand_total += $row['total_amount'];
                                    $status_class = ($row['status'] == 'Paid') ? 'bg-success' : 'bg-warning text-dark';
                            ?>
                                <tr>
                                    <td class="ps-4 fw-bold"><?= htmlspecialchars($row['invoice_no'] ?? 'N/A') ?></td>
                                    <td><?= $row['invoice_date'] ? date('d M Y', strtotime($row['invoice_date'])) : '-' ?></td>
                                    <td class="text-end fw-bold"><?= number_format($row['total_amount'], 2) ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= $status_class ?>"><?= htmlspecialchars($row['status'] ?? 'Pending') ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?= $row['payment_date'] ? date('d M Y', strtotime($row['payment_date'])) : '-' ?>
                                    </td>
                                    <td class="text-muted small"><?= htmlspecialchars($row['reference'] ?? '-') ?></td>
                                </tr>
                            <?php 
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">No transactions found for this supplier.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                        <tfoot class="table-light border-top">
                            <tr>
                                <td colspan="2" class="ps-4 fw-bold">Grand Total</td>
                                <td class="text-end fw-bold"><?= number_format($grand_total, 2) ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        .sidebar, .no-print, .breadcrumb { display: none !important; }
        .main-content { margin: 0 !important; padding: 20px !important; }
    }
</style>

<?php include '../includes/footer.php'; ?>