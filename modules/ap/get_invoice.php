<?php
// modules/ap/get_invoice.php

require_once '../../config/db.php';

header('Content-Type: application/json');

$invoice_id = intval($_GET['invoice_id'] ?? 0);

if ($invoice_id <= 0) {
    echo json_encode([
        "success" => false,
        "error" => "Invalid invoice selected"
    ]);
    exit;
}

try {

    /*
    |--------------------------------------------------------------------------
    | FETCH INVOICE DETAILS
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT 
            vi.id,
            vi.invoice_number,
            vi.total_amount,
            vi.supplier_id,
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
        echo json_encode([
            "success" => false,
            "error" => "Invoice not found"
        ]);
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | REFERENCE USED IN JOURNAL ENTRIES
    |--------------------------------------------------------------------------
    */
    $reference = 'VENDOR-INV-' . $invoice['invoice_number'];

    /*
    |--------------------------------------------------------------------------
    | GET TOTAL AMOUNT ALREADY PAID
    |--------------------------------------------------------------------------
    | IMPORTANT:
    | Must use account_code = 21110
    | because payments debit Trade Payables
    |--------------------------------------------------------------------------
    */
    $paid_stmt = $conn->prepare("
        SELECT COALESCE(SUM(debit),0) AS total_paid
        FROM journal_entries
        WHERE reference = ?
        AND account_code = '21110'
    ");

    $paid_stmt->bind_param("s", $reference);
    $paid_stmt->execute();

    $paid_result = $paid_stmt->get_result()->fetch_assoc();

    $paid = floatval($paid_result['total_paid'] ?? 0);

    /*
    |--------------------------------------------------------------------------
    | CALCULATE BALANCE
    |--------------------------------------------------------------------------
    */
    $total = floatval($invoice['total_amount']);
    $balance = $total - $paid;

    if ($balance < 0) {
        $balance = 0;
    }

    /*
    |--------------------------------------------------------------------------
    | RETURN RESPONSE
    |--------------------------------------------------------------------------
    */
    echo json_encode([
        "success" => true,
        "invoice_id" => $invoice['id'],
        "invoice_no" => $invoice['invoice_number'],
        "supplier_name" => $invoice['supplier_name'],
        "total_amount" => $total,
        "paid" => $paid,
        "balance" => $balance
    ]);

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
?>