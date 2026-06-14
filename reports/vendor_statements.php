<?php
// reports/vendor_statements.php

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

include '../includes/header.php';
include '../includes/sidebar.php';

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

// Fetch active selection name
$selected_supplier_name = "";
if ($supplier_id > 0) {
    $supplier_info = $conn->prepare("SELECT supplier_name FROM suppliers WHERE id = ?");
    $supplier_info->bind_param("i", $supplier_id);
    $supplier_info->execute();
    $selected_supplier_name = $supplier_info->get_result()->fetch_assoc()['supplier_name'] ?? "";
}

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

<style>
/* Executive Clean Customizations */
.statement-card {
    border-radius: 6px;
    border: 1px solid #e5e7eb;
    background-color: #ffffff;
}
.statement-header {
    border-bottom: 2px solid #0f172a;
    padding-bottom: 15px;
}
.balance-strip {
    background-color: #f8fafc;
    border-top: 1px solid #e2e8f0;
    border-bottom: 1px solid #e2e8f0;
}
.table-statement thead th {
    background-color: #0f172a !important;
    color: #ffffff !important;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 10px 12px;
    border: none;
}
.table-statement td {
    font-size: 13px;
    padding: 10px 12px;
    vertical-align: middle;
}
.text-amount {
    font-family: 'Courier New', Courier, monospace;
    font-weight: 600;
}

/* Printable Statement Layout Rule set */
@media print {
    .sidebar, .main-header, .no-print, form, .btn, .summary-widgets {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        background: #fff !important;
    }
    .statement-card {
        border: none !important;
        box-shadow: none !important;
    }
    .print-header-visible {
        display: block !important;
    }
    body {
        background: #fff !important;
        color: #000 !important;
    }
    .table-statement thead th {
        background-color: #334155 !important;
        color: #fff !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>

<div class="main-content bg-light p-4">
    <div class="container-fluid">

        <div class="row align-items-center mb-3 no-print">
            <div class="col-md-6">
                <h3 class="text-dark fw-bold mb-0">Vendor Ledger Balance Center</h3>
                <p class="text-muted small mb-0">Generate internal or printable ledger evaluation structures.</p>
            </div>
            <div class="col-md-6 text-end">
                <button onclick="window.print()" class="btn btn-outline-dark px-4 shadow-sm fw-semibold">
                    <i class="fas fa-print me-2"></i> Print Statement
                </button>
            </div>
        </div>

        <div class="card statement-card shadow-sm mb-4 no-print">
            <div class="card-body p-3">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="fw-semibold small text-secondary mb-1">Select Supplier Vendor</label>
                        <select name="supplier_id" class="form-select form-select-sm shadow-none">
                            <option value="">-- Choose Supplier Target --</option>
                            <?php while($s = $suppliers->fetch_assoc()): ?>
                                <option value="<?= $s['id'] ?>" <?= ($supplier_id == $s['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['supplier_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="fw-semibold small text-secondary mb-1">From Date</label>
                        <input type="date" name="from_date" class="form-control form-control-sm shadow-none" value="<?= $from_date ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="fw-semibold small text-secondary mb-1">To Date</label>
                        <input type="date" name="to_date" class="form-control form-control-sm shadow-none" value="<?= $to_date ?>">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary btn-sm w-100 fw-semibold shadow-sm">
                            <i class="fas fa-filter me-1"></i> Pull Ledger
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card statement-card shadow-sm p-4">
            
            <div class="statement-header row align-items-center mb-4">
                <div class="col-6">
                    <h2 class="fw-bold text-dark mb-0" style="letter-spacing:-0.5px;">VENDOR STATEMENT</h2>
                    <span class="text-muted small text-uppercase fw-bold">KNET One Enterprise Network System</span>
                </div>
                <div class="col-6 text-end">
                    <h5 class="fw-bold text-secondary mb-1">Statement Summary</h5>
                    <p class="text-muted small mb-0">Period: <strong><?= date('d M, Y', strtotime($from_date)) ?></strong> to <strong><?= date('d M, Y', strtotime($to_date)) ?></strong></p>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <span class="text-muted text-uppercase small d-block fw-bold mb-1">Prepared For Vendor:</span>
                    <?php if($supplier_id > 0): ?>
                        <h4 class="fw-bold text-primary mb-0"><?= htmlspecialchars($selected_supplier_name) ?></h4>
                        <span class="text-muted small">Account ID: #ACC-00<?= $supplier_id ?></span>
                    <?php else: ?>
                        <h4 class="fw-bold text-muted mb-0">System Consolidated View</h4>
                        <span class="text-muted small">Showing aggregated records across all parameters.</span>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 text-md-end">
                    <span class="text-muted text-uppercase small d-block fw-bold mb-1">Execution Metrics:</span>
                    <p class="mb-0 small text-dark">Generation Date: <strong><?= date('d-m-Y H:i') ?></strong></p>
                    <p class="mb-0 small text-dark">Accounting Standard: <strong>IFRS Framework</strong></p>
                </div>
            </div>

            <?php if($supplier_id > 0): ?>
                <div class="balance-strip row p-3 mx-0 mb-4 text-center align-items-center">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <span class="text-muted small text-uppercase fw-bold d-block">Opening Balance</span>
                        <h4 class="fw-bold text-dark text-amount mb-0"><?= number_format($opening_balance, 2) ?> <span class="small font-monospace text-secondary fs-6">RWF</span></h4>
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0 border-start border-end">
                        <span class="text-muted small text-uppercase fw-bold d-block">Net Closing Position</span>
                        <h4 class="fw-bold text-danger text-amount mb-0"><?= number_format($closing_balance, 2) ?> <span class="small font-monospace text-secondary fs-6">RWF</span></h4>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted small text-uppercase fw-bold d-block">Settlement Rate</span>
                        <h5 class="fw-bold text-success mb-0">
                            <?= $closing_balance <= 0 ? 'Fully Cleared' : 'Action Required' ?>
                        </h5>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-3 mb-4 summary-widgets">
                    <div class="col-md-4">
                        <div class="p-3 bg-light border rounded">
                            <small class="text-muted text-uppercase fw-bold">System Total Invoiced</small>
                            <h4 class="fw-bold text-amount mb-0"><?= number_format($total_invoiced, 2) ?></h4>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light border rounded">
                            <small class="text-muted text-uppercase fw-bold">System Total Disbursed</small>
                            <h4 class="fw-bold text-success text-amount mb-0"><?= number_format($total_paid, 2) ?></h4>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light border rounded">
                            <small class="text-muted text-uppercase fw-bold">Consolidated Outstandings</small>
                            <h4 class="fw-bold text-danger text-amount mb-0"><?= number_format($total_outstanding, 2) ?></h4>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($supplier_id > 0): ?>
                <div class="mb-4">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered table-statement mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 15%;">Posting Date</th>
                                    <th style="width: 25%;">Invoice Voucher Number</th>
                                    <th style="width: 20%;" class="text-end">Total Base Amount</th>
                                    <th style="width: 20%;" class="text-end">Cleared Amount</th>
                                    <th style="width: 20%;" class="text-end">Unpaid Balance</th>
                                    <th style="width: 10%;" class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $invoice_stmt = $conn->prepare("
                                SELECT * FROM vendor_invoices 
                                WHERE supplier_id=? AND invoice_date BETWEEN ? AND ? 
                                ORDER BY invoice_date ASC
                            ");
                            $invoice_stmt->bind_param("iss", $supplier_id, $from_date, $to_date);
                            $invoice_stmt->execute();
                            $invoice_result = $invoice_stmt->get_result();

                            if($invoice_result->num_rows > 0):
                                while($inv = $invoice_result->fetch_assoc()):
                                    $reference = 'VENDOR-INV-' . $inv['invoice_number'];
                                    
                                    $paid_stmt = $conn->prepare("
                                        SELECT COALESCE(SUM(debit),0) AS paid 
                                        FROM journal_entries 
                                        WHERE reference=? AND account_code='21110'
                                    ");
                                    $paid_stmt->bind_param("s", $reference);
                                    $paid_stmt->execute();
                                    $paid = $paid_stmt->get_result()->fetch_assoc()['paid'] ?? 0;
                                    $balance = $inv['total_amount'] - $paid;

                                    if($balance <= 0){ $status = "Paid"; $badge = "success"; }
                                    elseif($paid > 0){ $status = "Partial"; $badge = "warning"; }
                                    else { $status = "Unpaid"; $badge = "danger"; }
                            ?>
                                <tr>
                                    <td><?= date('d-m-Y', strtotime($inv['invoice_date'])) ?></td>
                                    <td class="fw-semibold text-secondary"><?= htmlspecialchars($inv['invoice_number']) ?></td>
                                    <td class="text-end text-amount"><?= number_format($inv['total_amount'], 2) ?></td>
                                    <td class="text-end text-success text-amount"><?= number_format($paid, 2) ?></td>
                                    <td class="text-end text-danger fw-bold text-amount"><?= number_format($balance, 2) ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-1 bg-<?= $badge ?> px-2 py-1 fs-6 style='font-size: 11px;'"><?= $status ?></span>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-3 text-muted">No localized invoices posted within selected period range.</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-5 text-center bg-light rounded border border-dashed">
                    <i class="fas fa-folder-open text-muted fa-3x mb-3"></i>
                    <h5 class="fw-bold text-dark mb-1">No Supplier Account Isolated</h5>
                    <p class="text-muted small mb-0">Please apply a contextual filter on the header controls above to safely evaluate a unique vendor ledger report.</p>
                </div>
            <?php endif; ?>

            <div class="mt-5 pt-4 border-top print-header-visible" style="display:none;">
                <div class="row text-center mt-3">
                    <div class="col-4">
                        <div style="border-top: 1px solid #94a3b8; width: 80%; margin: 0 auto; padding-top: 5px;" class="small text-muted">Internal Auditor Signature</div>
                    </div>
                    <div class="col-4">
                        <div style="border-top: 1px solid #94a3b8; width: 80%; margin: 0 auto; padding-top: 5px;" class="small text-muted">Finance Controller Approval</div>
                    </div>
                    <div class="col-4">
                        <div style="border-top: 1px solid #94a3b8; width: 80%; margin: 0 auto; padding-top: 5px;" class="small text-muted">Vendor Acknowledgment</div>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>