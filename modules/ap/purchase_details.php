<?php
// modules/ap/purchase_details.php

require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$invoice_id = intval($_GET['id'] ?? 0);

if ($invoice_id <= 0) {
    die("Invalid invoice ID.");
}

/*
|--------------------------------------------------------------------------
| FETCH INVOICE DETAILS
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT 
        vi.*,
        s.supplier_name
    FROM vendor_invoices vi
    LEFT JOIN suppliers s 
        ON vi.supplier_id = s.id
    WHERE vi.id = ?
");

$stmt->bind_param("i", $invoice_id);
$stmt->execute();

$invoice = $stmt->get_result()->fetch_assoc();

if (!$invoice) {
    die("Invoice not found.");
}


/*
|--------------------------------------------------------------------------
| FETCH TOTAL PAID
|--------------------------------------------------------------------------
| Uses Trade Payables account (21110)
*/
$reference = 'VENDOR-INV-' . $invoice['invoice_number'];

$paid_stmt = $conn->prepare("
    SELECT COALESCE(SUM(debit),0) AS total_paid
    FROM journal_entries
    WHERE reference = ?
    AND account_code = '21110'
");

$paid_stmt->bind_param("s", $reference);
$paid_stmt->execute();

$total_paid = $paid_stmt->get_result()->fetch_assoc()['total_paid'] ?? 0;


/*
|--------------------------------------------------------------------------
| CALCULATE BALANCE
|--------------------------------------------------------------------------
*/
$balance = $invoice['total_amount'] - $total_paid;

if ($balance < 0) {
    $balance = 0;
}


/*
|--------------------------------------------------------------------------
| DETERMINE STATUS
|--------------------------------------------------------------------------
*/
if ($balance <= 0) {
    $display_status = "Paid";
    $badge = "success";
} elseif ($total_paid > 0) {
    $display_status = "Partially Paid";
    $badge = "warning";
} else {
    $display_status = "Unpaid";
    $badge = "danger";
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-primary">
                    <i class="fas fa-file-invoice-dollar me-2"></i>
                    Purchase Invoice Details
                </h2>
                <small class="text-muted">
                    Invoice detailed breakdown and payment history
                </small>
            </div>

            <div>
                <a href="purchase_invoice_list.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>


        <!-- Invoice Summary -->
        <div class="card shadow border-0 mb-4">
            <div class="card-body">

                <div class="row">

                    <div class="col-md-6">
                        <h5 class="fw-bold text-dark">
                            Invoice #<?= htmlspecialchars($invoice['invoice_number']) ?>
                        </h5>

                        <p class="mb-1">
                            <strong>Supplier:</strong>
                            <?= htmlspecialchars($invoice['supplier_name']) ?>
                        </p>

                        <p class="mb-1">
                            <strong>Invoice Date:</strong>
                            <?= date('d M Y', strtotime($invoice['invoice_date'])) ?>
                        </p>
                    </div>

                    <div class="col-md-6 text-md-end">

                        <h4 class="text-primary fw-bold">
                            <?= number_format($invoice['total_amount'], 2) ?> RWF
                        </h4>

                        <span class="badge bg-<?= $badge ?> px-3 py-2">
                            <?= $display_status ?>
                        </span>

                    </div>

                </div>

            </div>
        </div>



        <!-- Financial Breakdown -->
        <div class="row mb-4">

            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-primary border-4">
                    <div class="card-body">
                        <small class="text-muted">TOTAL INVOICE</small>
                        <h4 class="fw-bold text-primary">
                            <?= number_format($invoice['total_amount'], 2) ?>
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-success border-4">
                    <div class="card-body">
                        <small class="text-muted">TOTAL PAID</small>
                        <h4 class="fw-bold text-success">
                            <?= number_format($total_paid, 2) ?>
                        </h4>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm border-start border-danger border-4">
                    <div class="card-body">
                        <small class="text-muted">OUTSTANDING BALANCE</small>
                        <h4 class="fw-bold text-danger">
                            <?= number_format($balance, 2) ?>
                        </h4>
                    </div>
                </div>
            </div>

        </div>



        <!-- Payment History -->
        <div class="card shadow border-0 mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-history me-2"></i>
                    Payment History
                </h5>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">

                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Reference</th>
                                <th>Description</th>
                                <th class="text-end">Amount Paid</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php
                        $history = $conn->prepare("
                            SELECT 
                                transaction_date,
                                reference,
                                description,
                                debit
                            FROM journal_entries
                            WHERE reference = ?
                            AND account_code = '21110'
                            ORDER BY id DESC
                        ");

                        $history->bind_param("s", $reference);
                        $history->execute();

                        $history_result = $history->get_result();

                        if ($history_result->num_rows > 0):
                            while ($row = $history_result->fetch_assoc()):
                        ?>
                            <tr>
                                <td>
                                    <?= date('d M Y', strtotime($row['transaction_date'])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['reference']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['description']) ?>
                                </td>

                                <td class="text-end text-success fw-bold">
                                    <?= number_format($row['debit'], 2) ?>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    No payment history found
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>

                    </table>

                </div>
            </div>
        </div>



        <!-- Action Buttons -->
        <div class="text-end">

            <?php if ($balance > 0): ?>
                <a href="payments.php?invoice_id=<?= $invoice['id'] ?>"
                   class="btn btn-success">
                    <i class="fas fa-money-check-alt me-1"></i>
                    Make Payment
                </a>
            <?php endif; ?>

            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print me-1"></i>
                Print
            </button>

        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>