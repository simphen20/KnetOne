<?php
// modules/ap/invoice_view.php

require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$invoice_id = intval($_GET['id'] ?? 0);

if ($invoice_id <= 0) {
    die("<div class='alert alert-danger m-4'>Invalid Invoice ID</div>");
}

/*
|--------------------------------------------------------------------------
| FETCH INVOICE
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT 
        vi.*,
        s.supplier_name,
        s.phone,
        s.email
    FROM vendor_invoices vi
    LEFT JOIN suppliers s ON vi.supplier_id = s.id
    WHERE vi.id = ?
");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();

if (!$invoice) {
    die("<div class='alert alert-danger m-4'>Invoice not found</div>");
}

$reference = 'VENDOR-INV-' . $invoice['invoice_number'];

/*
|--------------------------------------------------------------------------
| PAYMENTS
|--------------------------------------------------------------------------
*/
$pay_stmt = $conn->prepare("
    SELECT 
        transaction_date,
        reference,
        description,
        debit
    FROM journal_entries
    WHERE reference = ?
    AND account_code = '21110'
    ORDER BY transaction_date ASC
");
$pay_stmt->bind_param("s", $reference);
$pay_stmt->execute();
$payments = $pay_stmt->get_result();

/*
|--------------------------------------------------------------------------
| TOTAL PAID
|--------------------------------------------------------------------------
*/
$total_paid_stmt = $conn->prepare("
    SELECT COALESCE(SUM(debit),0) AS total_paid
    FROM journal_entries
    WHERE reference = ?
    AND account_code = '21110'
");
$total_paid_stmt->bind_param("s", $reference);
$total_paid_stmt->execute();
$total_paid = $total_paid_stmt->get_result()->fetch_assoc()['total_paid'] ?? 0;

$balance = $invoice['total_amount'] - $total_paid;
?>

<div class="main-content bg-light p-4">
<div class="container-fluid">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="text-primary fw-bold mb-0">
            <i class="fas fa-file-invoice me-2"></i>
            Invoice Details
        </h3>
        <p class="text-muted small mb-0">
            Invoice #: <?= htmlspecialchars($invoice['invoice_number']) ?>
        </p>
    </div>

    <a href="vendor_statements.php?supplier_id=<?= $invoice['supplier_id'] ?>"
       class="btn btn-dark">
        <i class="fas fa-arrow-left me-1"></i> Back
    </a>
</div>


<div class="row">

<!-- LEFT: INVOICE DETAILS -->
<div class="col-md-6">

    <div class="card shadow border-0 mb-4">
        <div class="card-body">

            <h5 class="fw-bold text-primary mb-3">Supplier Information</h5>

            <p><strong>Name:</strong> <?= htmlspecialchars($invoice['supplier_name']) ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($invoice['phone'] ?? '-') ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($invoice['email'] ?? '-') ?></p>

            <hr>

            <p><strong>Invoice Date:</strong> <?= $invoice['invoice_date'] ?></p>
            <p><strong>Due Date:</strong> <?= $invoice['due_date'] ?? '-' ?></p>

            <p><strong>Reference:</strong> <?= $reference ?></p>

        </div>
    </div>

</div>


<!-- RIGHT: FINANCIAL SUMMARY -->
<div class="col-md-6">

    <div class="card shadow border-0 mb-4">
        <div class="card-body text-center">

            <h6 class="text-muted">TOTAL INVOICE</h6>
            <h3 class="fw-bold text-primary">
                <?= number_format($invoice['total_amount'],2) ?>
            </h3>

            <hr>

            <h6 class="text-muted">TOTAL PAID</h6>
            <h4 class="fw-bold text-success">
                <?= number_format($total_paid,2) ?>
            </h4>

            <hr>

            <h6 class="text-muted">BALANCE</h6>
            <h4 class="fw-bold text-danger">
                <?= number_format($balance,2) ?>
            </h4>

            <?php
                if ($balance <= 0) {
                    $status = "PAID";
                    $badge = "success";
                } elseif ($total_paid > 0) {
                    $status = "PARTIAL";
                    $badge = "warning";
                } else {
                    $status = "UNPAID";
                    $badge = "danger";
                }
            ?>

            <span class="badge bg-<?= $badge ?> mt-2 p-2">
                <?= $status ?>
            </span>

        </div>
    </div>

</div>

</div>


<!-- PAYMENT HISTORY -->
<div class="card shadow border-0">

    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="fas fa-money-check-alt me-2"></i>
            Payment History
        </h5>
    </div>

    <div class="card-body p-0">

        <div class="table-responsive">

            <table class="table table-hover table-bordered mb-0">

                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Description</th>
                        <th class="text-end">Amount Paid</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($payments->num_rows > 0): ?>

                    <?php while ($p = $payments->fetch_assoc()): ?>
                        <tr>
                            <td><?= $p['transaction_date'] ?></td>
                            <td><?= $p['reference'] ?></td>
                            <td><?= htmlspecialchars($p['description']) ?></td>
                            <td class="text-end text-success fw-bold">
                                <?= number_format($p['debit'],2) ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted">
                            No payments recorded for this invoice.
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
.main-content{
    background:#f4f7f6;
    min-height:100vh;
}

.card{
    border-radius:15px;
}

.table td, .table th{
    vertical-align: middle;
}
</style>

<?php include '../../includes/footer.php'; ?>