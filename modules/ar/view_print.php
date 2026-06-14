<?php
require_once '../../config/db.php';

// Support both standard single receipt view or multi-batch receipt printing
$batch_ids_str = $_GET['batch_ids'] ?? '';
$receipt_id = intval($_GET['id'] ?? 0);

$receipt_ids = [];
if (!empty($batch_ids_str)) {
    // Sanitize and split comma-separated array string
    $exploded_ids = explode(',', $batch_ids_str);
    foreach ($exploded_ids as $val) {
        if (intval($val) > 0) {
            $receipt_ids[] = intval($val);
        }
    }
} elseif ($receipt_id > 0) {
    $receipt_ids[] = $receipt_id;
}

if (empty($receipt_ids)) {
    die("Invalid request parameters. No valid receipts identified for processing.");
}

/*
|--------------------------------------------------------------------------
| COMPANY DETAILS (WITH TIN NUMBER)
|--------------------------------------------------------------------------
*/
$company = $conn->query("SELECT * FROM company_settings LIMIT 1");
$company = $company ? $company->fetch_assoc() : [];

$company_name    = $company['company_name'] ?? 'MMI CFMS';
$company_address = $company['address'] ?? '';
$company_phone   = $company['phone'] ?? '';
$company_email   = $company['email'] ?? '';
$company_tin     = $company['tin_number'] ?? 'N/A';

$logo_file = $company['logo'] ?? '';
$company_logo = (!empty($logo_file) && file_exists("../../" . $logo_file))
    ? "../../" . $logo_file
    : "../../assets/images/logo.jpg";

/*
|--------------------------------------------------------------------------
| RETRIEVE RECEIPT AND RELATED INVOICE META DATAPOOLS
|--------------------------------------------------------------------------
*/
$placeholders = implode(',', array_fill(0, count($receipt_ids), '?'));
$types = str_repeat('i', count($receipt_ids));

$query = "
    SELECT 
        r.*,
        si.invoice_number,
        si.invoice_date,
        si.amount as invoice_total,
        mc.full_name,
        mc.phone,
        mc.email
    FROM receipts r
    JOIN sales_invoices si ON si.id = r.invoice_id
    JOIN members_clients mc ON mc.id = r.member_id
    WHERE r.id IN ($placeholders)
    ORDER BY r.id ASC
";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$receipt_ids);
$stmt->execute();
$receipts_result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($receipts_result)) {
    die("No receipt records found matching selection parameters.");
}

// Take customer profile credentials context from the first matching row entry
$customer = $receipts_result[0];

/*
|--------------------------------------------------------------------------
| EXTRACT ALL ASSOCIATED GOODS / SERVICES PER TARGETED ALLOCATIONS
|--------------------------------------------------------------------------
*/
$invoice_ids = array_unique(array_column($receipts_result, 'invoice_id'));
$inv_placeholders = implode(',', array_fill(0, count($invoice_ids), '?'));
$inv_types = str_repeat('i', count($invoice_ids));

$itemQuery = "
    SELECT item_description, quantity, unit_price, total_amount, invoice_id
    FROM sales_invoice_items
    WHERE invoice_id IN ($inv_placeholders)
";

$itemStmt = $conn->prepare($itemQuery);
$itemStmt->bind_param($inv_types, ...$invoice_ids);
$itemStmt->execute();
$items_result = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Map items back grouped by their parent invoice allocations cleanly
$invoice_items_map = [];
foreach ($items_result as $item) {
    $invoice_items_map[$item['invoice_id']][] = $item;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Official Receipts Print</title>

<style>
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #eef2f7;
    margin: 0;
    padding: 20px;
}

/* MAIN CONTAINER */
.container {
    width: 900px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}

/* HEADER */
.header {
    text-align: center;
    border-bottom: 3px solid #0d6efd;
    padding-bottom: 15px;
    margin-bottom: 20px;
}

.header img {
    height: 85px;
    margin-bottom: 10px;
}

.header h2 {
    margin: 0;
    color: #0d6efd;
    letter-spacing: 1px;
}

.header p {
    margin: 3px 0;
    color: #555;
    font-size: 13px;
}

/* TIN LINE */
.tin {
    font-weight: bold;
    color: #198754;
    font-size: 14px;
    margin-top: 5px;
}

/* TITLE */
.title {
    text-align: center;
    font-size: 20px;
    font-weight: bold;
    color: #198754;
    margin: 15px 0;
    text-transform: uppercase;
}

/* INFO BOXES */
.info {
    display: flex;
    justify-content: space-between;
    margin-top: 15px;
    margin-bottom: 15px;
}

.box {
    width: 48%;
    background: #f8f9fa;
    padding: 12px;
    border-radius: 8px;
    border-left: 4px solid #0d6efd;
    font-size: 14px;
}

/* TABLE */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    font-size: 13px;
}

table th {
    background: #0d6efd;
    color: white;
    padding: 8px;
}

table td {
    border: 1px solid #ddd;
    padding: 8px;
}

table tr:nth-child(even) {
    background: #f8f9fa;
}

.invoice-header-row {
    background-color: #e2eafc !important;
    font-weight: bold;
    color: #0d6efd;
}

/* SUMMARY BLOCKS */
.summary-container {
    margin-top: 25px;
    display: flex;
    justify-content: flex-end;
    clear: both;
}

.summary {
    width: 380px;
    background: #f8f9fa;
    padding: 10px;
    border-radius: 8px;
    border-left: 4px solid #198754;
}

.summary table {
    width: 100%;
    margin-top: 0;
}

.summary td {
    padding: 5px;
    border: none;
}

.grand-total-row {
    border-top: 2px solid #198754 !important;
    font-size: 16px;
    color: #198754;
}

/* SIGNATURE */
.signature {
    margin-top: 60px;
    clear: both;
    display: flex;
    justify-content: space-between;
}

.sig-box {
    width: 40%;
    text-align: center;
    font-size: 14px;
}

/* PRINT BUTTON */
.print-btn {
    text-align: center;
    margin-top: 30px;
}

button {
    background: linear-gradient(90deg,#0d6efd,#0a58ca);
    color: white;
    border: none;
    padding: 12px 25px;
    font-size: 15px;
    border-radius: 6px;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(13,110,253,0.3);
}

button:hover {
    background: #084298;
}

/* PRINT PREPARATION OVERRIDES */
@media print {
    .print-btn { display: none; }
    body { background: white; padding: 0; }
    .container { box-shadow: none; border: none; width: 100%; }
}
</style>
</head>
<body>

<div class="container">

    <div class="header">
        <img src="<?= $company_logo ?>" alt="Logo">
        <h2><?= htmlspecialchars($company_name) ?></h2>
        <p><?= htmlspecialchars($company_address) ?></p>
        <p>
            <?= htmlspecialchars($company_phone) ?> |
            <?= htmlspecialchars($company_email) ?>
        </p>
        <p class="tin">TIN: <?= htmlspecialchars($company_tin) ?></p>
    </div>

    <div class="title">Official Consolidated Receipt Voucher</div>

    <div class="info">
        <div class="box">
            <b>Customer Master Profile</b><br><br>
            Name: <?= htmlspecialchars($customer['full_name']) ?><br>
            Phone: <?= htmlspecialchars($customer['phone']) ?><br>
            Email: <?= htmlspecialchars($customer['email']) ?>
        </div>
        <div class="box">
            <b>Receipt Processing Properties</b><br><br>
            Voucher Date: <?= htmlspecialchars($customer['receipt_date']) ?><br>
            Payment Method: <?= htmlspecialchars($customer['payment_method']) ?><br>
            Settled Ledger Count: <?= count($receipts_result) ?> Outstanding Invoice(s)
        </div>
    </div>

    <h4 style="margin-top:25px; color:#0d6efd; margin-bottom: 5px;">Goods / Services Paid For (Itemized Allocation)</h4>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th width="12%" class="text-end">Qty</th>
                <th width="18%" class="text-end">Unit Price</th>
                <th width="20%" class="text-end">Total Allocation</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $calc_grand_invoice_total = 0;
            $calc_grand_amount_paid = 0;
            
            foreach ($receipts_result as $rcpt): 
                $calc_grand_invoice_total += floatval($rcpt['invoice_total']);
                $calc_grand_amount_paid += floatval($rcpt['amount']);
                $current_inv_id = $rcpt['invoice_id'];
            ?>
                <tr class="invoice-header-row">
                    <td colspan="4">
                        Receipt Reference No: <code><?= htmlspecialchars($rcpt['receipt_number']) ?></code> 
                        &mdash; Applied to Invoice: <?= htmlspecialchars($rcpt['invoice_number']) ?> 
                        (Dated: <?= htmlspecialchars($rcpt['invoice_date']) ?>)
                    </td>
                </tr>

                <?php 
                if (isset($invoice_items_map[$current_inv_id])): 
                    foreach ($invoice_items_map[$current_inv_id] as $item):
                ?>
                    <tr>
                        <td style="padding-left: 20px;">&bull; <?= htmlspecialchars($item['item_description']) ?></td>
                        <td><?= number_format($item['quantity'], 2) ?></td>
                        <td><?= number_format($item['unit_price'], 2) ?></td>
                        <td><?= number_format($item['total_amount'], 2) ?></td>
                    </tr>
                <?php 
                    endforeach; 
                else:
                ?>
                    <tr>
                        <td colspan="4" class="text-muted italic" style="padding-left: 20px;">No detailed item lines found for this invoice allocation record.</td>
                    </tr>
                <?php endif; ?>
                
                <tr style="background-color: #fafafa; font-style: dashed;">
                    <td colspan="3" style="text-end; font-weight: 500;">Subtotal Applied Allocation for <?= htmlspecialchars($rcpt['invoice_number']) ?>:</td>
                    <td style="font-weight: 600; color: #198754;"><?= number_format($rcpt['amount'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="summary-container">
        <div class="summary">
            <table>
                <tr>
                    <td><b>Cumulative Invoiced Value:</b></td>
                    <td style="text-align: right;"><?= number_format($calc_grand_invoice_total, 2) ?></td>
                </tr>
                <tr class="grand-total-row">
                    <td><strong style="text-transform: uppercase;">Grand Total Payment:</strong></td>
                    <td style="text-align: right;"><strong><?= number_format($calc_grand_amount_paid, 2) ?></strong></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="signature">
        <div class="sig-box">
            _______________________<br>
            <b style="color: #555;">Cashier / Finance Officer</b>
        </div>
        <div class="sig-box">
            _______________________<br>
            <b style="color: #555;">Authorized System Signature</b>
        </div>
    </div>

    <div class="print-btn">
        <button onclick="window.print()"><i class="fas fa-print"></i> Dispatch Consolidated Document</button>
    </div>

</div>

</body>
</html>