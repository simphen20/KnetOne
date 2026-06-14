<?php
// modules/ap/vendor_statements.php

require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';


/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/
$supplier_id = intval($_GET['supplier_id'] ?? 0);
$from_date   = $_GET['from_date'] ?? date('Y-m-01');
$to_date     = $_GET['to_date'] ?? date('Y-m-d');


/*
|--------------------------------------------------------------------------
| GLOBAL SUMMARY
|--------------------------------------------------------------------------
*/
$summary = $conn->query("
    SELECT COALESCE(SUM(total_amount),0) AS total_invoiced
    FROM vendor_invoices
")->fetch_assoc();

$total_invoiced = $summary['total_invoiced'] ?? 0;


/*
|--------------------------------------------------------------------------
| TOTAL PAYMENTS
|--------------------------------------------------------------------------
*/
$payments_summary = $conn->query("
    SELECT COALESCE(SUM(debit),0) AS total_paid
    FROM journal_entries
    WHERE account_code='21110'
")->fetch_assoc();

$total_paid = $payments_summary['total_paid'] ?? 0;

$total_outstanding = $total_invoiced - $total_paid;


/*
|--------------------------------------------------------------------------
| SUPPLIERS
|--------------------------------------------------------------------------
*/
$suppliers = $conn->query("
    SELECT id, supplier_name
    FROM suppliers
    ORDER BY supplier_name ASC
");


/*
|--------------------------------------------------------------------------
| OPENING BALANCE
|--------------------------------------------------------------------------
*/
$opening_balance = 0;

if ($supplier_id > 0) {

    $invoice_before = $conn->prepare("
        SELECT COALESCE(SUM(total_amount),0) AS total
        FROM vendor_invoices
        WHERE supplier_id=?
        AND invoice_date < ?
    ");
    $invoice_before->bind_param("is", $supplier_id, $from_date);
    $invoice_before->execute();
    $opening_invoice_total = $invoice_before->get_result()->fetch_assoc()['total'] ?? 0;


    $payment_before = $conn->prepare("
        SELECT COALESCE(SUM(debit),0) AS total
        FROM journal_entries
        WHERE supplier_code=?
        AND account_code='21110'
        AND transaction_date < ?
    ");
    $payment_before->bind_param("is", $supplier_id, $from_date);
    $payment_before->execute();
    $opening_payment_total = $payment_before->get_result()->fetch_assoc()['total'] ?? 0;

    $opening_balance = $opening_invoice_total - $opening_payment_total;
}


/*
|--------------------------------------------------------------------------
| CLOSING BALANCE
|--------------------------------------------------------------------------
*/
$closing_balance = 0;

if ($supplier_id > 0) {

    $invoice_until = $conn->prepare("
        SELECT COALESCE(SUM(total_amount),0) AS total
        FROM vendor_invoices
        WHERE supplier_id=?
        AND invoice_date <= ?
    ");
    $invoice_until->bind_param("is", $supplier_id, $to_date);
    $invoice_until->execute();
    $closing_invoice_total = $invoice_until->get_result()->fetch_assoc()['total'] ?? 0;


    $payment_until = $conn->prepare("
        SELECT COALESCE(SUM(debit),0) AS total
        FROM journal_entries
        WHERE supplier_code=?
        AND account_code='21110'
        AND transaction_date <= ?
    ");
    $payment_until->bind_param("is", $supplier_id, $to_date);
    $payment_until->execute();
    $closing_payment_total = $payment_until->get_result()->fetch_assoc()['total'] ?? 0;

    $closing_balance = $closing_invoice_total - $closing_payment_total;
}
?>

<div class="main-content bg-light p-4">
<div class="container-fluid">

<!-- HEADER -->
<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="text-primary fw-bold">
            <i class="fas fa-file-invoice-dollar me-2"></i>
            Vendor Statements Report
        </h2>
    </div>

    <div class="col-md-4 text-end">
        <button onclick="window.print()" class="btn btn-dark">
            <i class="fas fa-print me-1"></i> Print
        </button>
    </div>
</div>


<!-- SUMMARY -->
<div class="row mb-4">

    <div class="col-md-4">
        <div class="card shadow border-0">
            <div class="card-body">
                <small class="text-muted">TOTAL INVOICED</small>
                <h4 class="fw-bold"><?= number_format($total_invoiced,2) ?> RWF</h4>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow border-0">
            <div class="card-body">
                <small class="text-muted">TOTAL PAID</small>
                <h4 class="fw-bold text-success"><?= number_format($total_paid,2) ?> RWF</h4>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow border-0">
            <div class="card-body">
                <small class="text-muted">OUTSTANDING PAYABLES</small>
                <h4 class="fw-bold text-danger"><?= number_format($total_outstanding,2) ?> RWF</h4>
            </div>
        </div>
    </div>

</div>


<!-- FILTERS -->
<div class="card shadow border-0 mb-4">
    <div class="card-body">

        <form method="GET" class="row g-3">

            <div class="col-md-4">
                <label class="fw-bold small">Supplier</label>
                <select name="supplier_id" class="form-select">
                    <option value="">All Suppliers</option>
                    <?php while($s = $suppliers->fetch_assoc()): ?>
                        <option value="<?= $s['id'] ?>"
                            <?= ($supplier_id == $s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['supplier_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="fw-bold small">From Date</label>
                <input type="date" name="from_date" class="form-control" value="<?= $from_date ?>">
            </div>

            <div class="col-md-3">
                <label class="fw-bold small">To Date</label>
                <input type="date" name="to_date" class="form-control" value="<?= $to_date ?>">
            </div>

            <div class="col-md-2">
                <label>&nbsp;</label>
                <button class="btn btn-primary w-100">Generate Report</button>
            </div>

        </form>

    </div>
</div>


<!-- INVOICE TABLE -->
<div class="card shadow border-0 mb-4">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="fas fa-file-invoice me-2"></i>
            Supplier Invoice List
        </h5>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">

            <table class="table table-hover table-bordered mb-0">

                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Invoice No</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                if ($supplier_id > 0) {
                    $invoice_stmt = $conn->prepare("
                        SELECT *
                        FROM vendor_invoices
                        WHERE supplier_id=?
                        AND invoice_date BETWEEN ? AND ?
                        ORDER BY invoice_date ASC
                    ");
                    $invoice_stmt->bind_param("iss", $supplier_id, $from_date, $to_date);
                } else {
                    $invoice_stmt = $conn->prepare("
                        SELECT *
                        FROM vendor_invoices
                        WHERE invoice_date BETWEEN ? AND ?
                        ORDER BY invoice_date ASC
                    ");
                    $invoice_stmt->bind_param("ss", $from_date, $to_date);
                }

                $invoice_stmt->execute();
                $invoice_result = $invoice_stmt->get_result();

                if ($invoice_result->num_rows > 0):

                    while ($inv = $invoice_result->fetch_assoc()):

                        $reference = 'VENDOR-INV-' . $inv['invoice_number'];

                        $paid_stmt = $conn->prepare("
                            SELECT COALESCE(SUM(debit),0) AS paid
                            FROM journal_entries
                            WHERE reference=?
                            AND account_code='21110'
                        ");
                        $paid_stmt->bind_param("s", $reference);
                        $paid_stmt->execute();
                        $paid = $paid_stmt->get_result()->fetch_assoc()['paid'] ?? 0;

                        $balance = $inv['total_amount'] - $paid;

                        if ($balance <= 0) {
                            $status = "Paid"; $badge = "success";
                        } elseif ($paid > 0) {
                            $status = "Partially Paid"; $badge = "warning";
                        } else {
                            $status = "Unpaid"; $badge = "danger";
                        }
                ?>

                    <tr>
                        <td><?= $inv['invoice_date'] ?></td>
                        <td><?= $inv['invoice_number'] ?></td>
                        <td class="text-end"><?= number_format($inv['total_amount'],2) ?></td>
                        <td class="text-end text-success"><?= number_format($paid,2) ?></td>
                        <td class="text-end text-danger fw-bold"><?= number_format($balance,2) ?></td>
                        <td><span class="badge bg-<?= $badge ?>"><?= $status ?></span></td>

                        <!-- NEW ACTION BUTTON -->
                        <td class="text-center">
                            <a href="invoice_view.php?id=<?= $inv['id'] ?>"
                               class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </td>
                    </tr>

                <?php endwhile; else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            No invoices found.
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

<?php include '../../includes/footer.php'; ?>