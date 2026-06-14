<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

include '../includes/header.php';
include '../includes/sidebar.php';

// 1. Capture and sanitize the Invoice ID parameter
$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($invoice_id === 0) {
    echo "<div class='alert alert-danger m-4'>Error: Invalid or missing invoice identity parameter.</div>";
    include '../includes/footer.php';
    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH INVOICE LINE DATA DIRECTLY FROM SALES_INVOICES TABLE
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT 
        si.id AS invoice_id,
        si.invoice_number,
        si.invoice_date,
        si.subtotal,
        si.tax_rate,
        si.tax_amount,
        si.grand_total,
        si.description AS line_description,
        mc.full_name AS client_name,
        mc.id AS client_id
    FROM sales_invoices si
    INNER JOIN members_clients mc ON si.member_id = mc.id
    WHERE si.id = ?
    LIMIT 1
");
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$invoice_result = $stmt->get_result();

if ($invoice_result->num_rows === 0) {
    echo "<div class='alert alert-warning m-4'><i class='fas fa-exclamation-triangle me-2'></i>Invoice reference record #{$invoice_id} could not be located.</div>";
    include '../includes/footer.php';
    exit;
}

$invoice = $invoice_result->fetch_assoc();
$invoice_number = $invoice['invoice_number'];

/*
|--------------------------------------------------------------------------
| FETCH LINKED COLLECTIONS FROM JOURNAL ENTRIES
|--------------------------------------------------------------------------
*/
$payments_list = [];
$total_collected = 0;

$payments_query = "
    SELECT 
        id,
        credit,
        debit,
        date,
        description,
        reference
    FROM journal_entries 
    WHERE reference = ? 
    AND transaction_type IN ('RECEIPT', 'PAYMENT', 'COLLECTION')
    ORDER BY date DESC, id DESC
";

$payments_stmt = $conn->prepare($payments_query);

if ($payments_stmt !== false) {
    $payments_stmt->bind_param("s", $invoice_number);
    $payments_stmt->execute();
    $payments_result = $payments_stmt->get_result();

    while ($p_row = $payments_result->fetch_assoc()) {
        // Debits to cash/bank lines signify incoming money collected
        $payment_amount = ($p_row['debit'] > 0) ? $p_row['debit'] : $p_row['credit'];
        
        $payments_list[] = [
            'id' => $p_row['id'],
            'date' => $p_row['date'],
            'description' => $p_row['description'],
            'amount' => $payment_amount
        ];
        $total_collected += $payment_amount;
    }
    $payments_stmt->close();
}

$net_outstanding = $invoice['grand_total'] - $total_collected;

// Determine Payment Status Badges
if ($total_collected <= 0) {
    $status_badge = '<span class="badge bg-danger fs-6 px-3 py-2 text-uppercase">Unpaid</span>';
} elseif ($net_outstanding <= 0) {
    $status_badge = '<span class="badge bg-success fs-6 px-3 py-2 text-uppercase">Fully Settled</span>';
} else {
    $status_badge = '<span class="badge bg-warning text-dark fs-6 px-3 py-2 text-uppercase">Partially Paid</span>';
}
?>

<div class="main-content p-4 bg-light">
<div class="container-fluid" style="max-width: 1000px;">

    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <a href="javascript:history.back();" class="btn btn-outline-secondary btn-sm fw-semibold">
            <i class="fas fa-arrow-left me-2"></i> Back to Listing
        </a>
        <div>
            <button onclick="window.print();" class="btn btn-primary btn-sm fw-bold px-3">
                <i class="fas fa-print me-2"></i> Print / PDF Document
            </button>
        </div>
    </div>

    <div class="card shadow border-0 p-4 p-md-5 mb-4 bg-white rounded">
        
        <div class="row border-bottom pb-4 mb-4">
            <div class="col-sm-6 mb-3 mb-sm-0">
                <h2 class="text-primary fw-bold mb-1">KNET One ERP</h2>
                <p class="text-muted small mb-0">Corporate Operational & Financial Control Management</p>
            </div>
            <div class="col-sm-6 text-sm-end">
                <h3 class="text-secondary fw-bold mb-0">INVOICE STATEMENT</h3>
                <span class="d-block mt-2"><?= $status_badge ?></span>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-sm-6 mb-3 mb-sm-0">
                <h6 class="text-muted text-uppercase fw-bold small mb-2">Billed / Debited To:</h6>
                <h5 class="text-dark fw-bold mb-1"><?= htmlspecialchars($invoice['client_name']) ?></h5>
                <p class="text-muted mb-0 small">Client Profile Reference Key: <strong>#<?= $invoice['client_id'] ?></strong></p>
            </div>
            <div class="col-sm-6 text-sm-end">
                <h6 class="text-muted text-uppercase fw-bold small mb-2">Document Particulars:</h6>
                <table class="table table-borderless table-sm mb-0 align-middle d-inline-block text-start">
                    <tr>
                        <td class="text-muted pe-3 py-1">Invoice Number:</td>
                        <td class="fw-bold text-primary py-1"><?= htmlspecialchars($invoice['invoice_number']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted pe-3 py-1">Issue Date:</td>
                        <td class="fw-semibold py-1"><?= date('Y-m-d', strtotime($invoice['invoice_date'])) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <h6 class="text-muted text-uppercase fw-bold small mb-3">Line Items Summary</h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light text-uppercase small">
                    <tr>
                        <th>Transaction Overview & Particulars</th>
                        <th class="text-end" style="width: 25%;">Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="height: 90px;">
                        <td>
                            <span class="fw-bold text-dark d-block">Sales / Rendering of General Services</span>
                            <small class="text-muted d-block mt-1">
                                <?= !empty($invoice['line_description']) ? nl2br(htmlspecialchars($invoice['line_description'])) : 'Consolidated contract fulfillment ledger entries.' ?>
                            </small>
                        </td>
                        <td class="text-end fw-bold font-monospace fs-5 pe-4">
                            <?= number_format($invoice['subtotal'], 2) ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="row justify-content-end mb-4">
            <div class="col-md-6 col-sm-8">
                <table class="table table-sm table-bordered align-middle mb-0 text-end small">
                    <tr>
                        <td class="bg-light fw-semibold text-muted py-2 pe-3">Subtotal Net Value:</td>
                        <td class="fw-semibold font-monospace py-2 pe-3"><?= number_format($invoice['subtotal'], 2) ?></td>
                    </tr>
                    <tr>
                        <td class="bg-light fw-semibold text-muted py-2 pe-3">
                            Tax Allocation (<?= $invoice['tax_rate'] > 0 ? number_format($invoice['tax_rate'], 1) . '%' : 'N/A' ?>):
                        </td>
                        <td class="fw-semibold font-monospace py-2 pe-3">
                            <?= $invoice['tax_amount'] > 0 ? number_format($invoice['tax_amount'], 2) : 'N/A' ?>
                        </td>
                    </tr>
                    <tr class="table-light">
                        <td class="fw-bold text-dark py-2 pe-3">Grand Total Recognized Value:</td>
                        <td class="fw-bold font-monospace text-dark py-2 pe-3"><?= number_format($invoice['grand_total'], 2) ?></td>
                    </tr>
                    <tr>
                        <td class="bg-light fw-semibold text-success py-2 pe-3">Total Account Payments (Cleared via Ledger):</td>
                        <td class="text-success fw-bold font-monospace py-2 pe-3">- <?= number_format($total_collected, 2) ?></td>
                    </tr>
                    <tr class="table-dark text-white fw-bold border-top border-3 fs-6">
                        <td class="py-2 pe-3 text-uppercase small">Net Outstanding Balance Due:</td>
                        <td class="py-2 pe-3 font-monospace"><?= number_format($net_outstanding, 2) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="border-top pt-4 mt-4">
            <h6 class="text-secondary text-uppercase fw-bold mb-3">
                <i class="fas fa-history me-2"></i> Linked Journal Entries Settlement Logs
            </h6>
            
            <?php if (empty($payments_list)): ?>
                <div class="alert alert-light border text-muted py-3 px-4 mb-0 text-center fw-semibold small">
                    <i class="fas fa-info-circle me-2"></i> No transaction payment lines registered matching this invoice reference key inside the general ledger.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm mb-0 align-middle small text-center">
                        <thead class="table-secondary font-monospace text-uppercase" style="font-size: 11px;">
                            <tr>
                                <th>Journal Ledger ID</th>
                                <th>Posting Entry Date</th>
                                <th>Transaction Description Ledger Line</th>
                                <th class="text-end pe-3">Processed Clear Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments_list as $pay): ?>
                            <tr>
                                <td class="fw-bold text-secondary font-monospace">#<?= $pay['id'] ?></td>
                                <td><?= date('Y-m-d', strtotime($pay['date'])) ?></td>
                                <td class="text-start px-3 text-muted"><?= htmlspecialchars($pay['description']) ?></td>
                                <td class="text-end text-success fw-bold font-monospace pe-3"><?= number_format($pay['amount'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-5 text-center text-muted border-top pt-3 d-none d-print-block" style="font-size: 10px;">
            <p class="mb-0">This double-entry statement document is system-generated dynamically from your KNET One database cluster and reflects live ledger balances.</p>
        </div>

    </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>