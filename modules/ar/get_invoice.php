<?php
require_once '../../config/db.php';

header('Content-Type: application/json');

$id = intval($_GET['invoice_id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false]);
    exit;
}

/*
|--------------------------------------------------------------------------
| INVOICE HEADER
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT si.*, mc.full_name
    FROM sales_invoices si
    JOIN members_clients mc ON mc.id = si.member_id
    WHERE si.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$invoice = $stmt->get_result()->fetch_assoc();

if (!$invoice) {
    echo json_encode(['success' => false]);
    exit;
}

/*
|--------------------------------------------------------------------------
| PAID AMOUNT (FROM JOURNAL - ERP STANDARD)
|--------------------------------------------------------------------------
*/
$paid_stmt = $conn->prepare("
    SELECT COALESCE(SUM(credit),0) AS paid
    FROM journal_entries
    WHERE reference = CONCAT('SALES-INV-', ?)
    AND account_code BETWEEN '17000' AND '17219'
");
$paid_stmt->bind_param("s", $invoice['invoice_number']);
$paid_stmt->execute();
$paid = $paid_stmt->get_result()->fetch_assoc()['paid'] ?? 0;

$balance = $invoice['amount'] - $paid;

/*
|--------------------------------------------------------------------------
| INVOICE ITEMS (THIS WAS MISSING)
|--------------------------------------------------------------------------
*/
$items_stmt = $conn->prepare("
    SELECT item_description, quantity, unit_price, total_amount, revenue_account
    FROM sales_invoice_items
    WHERE invoice_id = ?
");
$items_stmt->bind_param("i", $id);
$items_stmt->execute();
$items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

/*
|--------------------------------------------------------------------------
| RESPONSE
|--------------------------------------------------------------------------
*/
echo json_encode([
    'success' => true,
    'invoice_number' => $invoice['invoice_number'],
    'full_name' => $invoice['full_name'],
    'amount' => $invoice['amount'],
    'paid' => $paid,
    'balance' => $balance,
    'items' => $items
]);