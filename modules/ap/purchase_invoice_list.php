<?php
// modules/ap/purchase_invoice_list.php
require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="text-primary fw-bold mb-1"><i class="fas fa-list-alt me-2"></i>Purchase Invoice History</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="suppliers.php">Payables</a></li>
                        <li class="breadcrumb-item active">Invoice List</li>
                    </ol>
                </nav>
            </div>
            <div class="col-md-4 text-end">
                <a href="vendor_invoice.php" class="btn btn-primary shadow">
                    <i class="fas fa-plus-circle me-2"></i>Record New Invoice
                </a>
            </div>
        </div>

        <div class="card shadow border-0 mb-4">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="invoice-table">
                        <thead class="table-primary text-uppercase small">
                            <tr>
                                <th class="px-4 py-3">Invoice No</th>
                                <th class="py-3">Supplier Name</th>
                                <th class="py-3">Invoice Date</th>
                                <th class="py-3 text-end">Amount (RWF)</th>
                                <th class="py-3 text-center">Status</th>
                                <th class="py-3 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT vi.*, s.supplier_name 
                                      FROM vendor_invoices vi 
                                      LEFT JOIN suppliers s ON vi.supplier_id = s.id 
                                      ORDER BY vi.invoice_date DESC, vi.id DESC";
                            
                            $result = $conn->query($query);

                            if ($result->num_rows > 0):
                                while ($row = $result->fetch_assoc()):
                                    // Determine badge color based on status
                                    $status = $row['status'] ?? 'Posted';
                                    $badge_class = 'bg-info'; // Default
                                    if ($status == 'Paid') $badge_class = 'bg-success';
                                    if ($status == 'Pending') $badge_class = 'bg-warning text-dark';
                                    if ($status == 'Cancelled') $badge_class = 'bg-danger';
                            ?>
                                <tr>
                                    <td class="px-4 fw-bold text-dark"><?= htmlspecialchars($row['invoice_number']) ?></td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($row['supplier_name']) ?></div>
                                        <small class="text-muted">Ref: #<?= $row['id'] ?></small>
                                    </td>
                                    <td><?= date('d M, Y', strtotime($row['invoice_date'])) ?></td>
                                    <td class="text-end fw-bold text-primary">
                                        <?= number_format($row['total_amount'], 2) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $badge_class ?> rounded-pill px-3">
                                            <?= $status ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group shadow-sm">
                                            <a href="purchase_details.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-white border" title="View Details">
                                                <i class="fas fa-eye text-primary"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-white border" title="Print">
                                                <i class="fas fa-print text-secondary"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                endwhile; 
                            else: 
                            ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <img src="../../assets/img/empty-invoices.svg" alt="No Data" style="width: 80px;" class="mb-3 opacity-50">
                                        <p class="text-muted">No purchase invoices found in the system.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Styling to match your MMI CFMS theme */
    .table thead th { font-weight: 700; letter-spacing: 0.5px; border: none; }
    .btn-white { background: #fff; }
    .btn-white:hover { background: #f8f9fa; }
    .table-hover tbody tr:hover { background-color: rgba(52, 152, 219, 0.05); transition: 0.3s; }
</style>

<script>
$(document).ready(function() {
    $('#invoice-table').DataTable({
        "order": [[ 2, "desc" ]], // Order by date
        "pageLength": 10,
        "dom": '<"d-flex justify-content-between align-items-center p-3" <"fw-bold" l> f>rt<"d-flex justify-content-between p-3" i p>'
    });
});
</script>

<?php include '../../includes/footer.php'; ?>