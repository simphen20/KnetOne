<?php
// modules/inventory/get_grn_details.php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Force JSON header
header('Content-Type: application/json');

// Disable error reporting for clean JSON output, but log them
error_reporting(0); 
ini_set('display_errors', 0);

$id = intval($_GET['id'] ?? 0);

try {
    if ($id <= 0) {
        throw new Exception("Invalid GRN ID provided.");
    }

    // 1. Fetch Header from goods_received_notes
    $header_query = "SELECT grn.*, s.supplier_name 
                     FROM goods_received_notes grn 
                     LEFT JOIN suppliers s ON grn.supplier_id = s.id 
                     WHERE grn.id = ?";
    $stmt = $conn->prepare($header_query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $header = $stmt->get_result()->fetch_assoc();

    if (!$header) {
        throw new Exception("GRN header record not found.");
    }

    // 2. Fetch Items from grn_items (Updated table name)
    $items_query = "SELECT * FROM grn_items WHERE grn_id = ?";
    $stmt_items = $conn->prepare($items_query);
    $stmt_items->bind_param("i", $id);
    $stmt_items->execute();
    $items_res = $stmt_items->get_result();

    $items = [];
    while ($item = $items_res->fetch_assoc()) {
        $items[] = $item;
    }

    // 3. Return Success
    echo json_encode([
        'success' => true,
        'header' => $header,
        'items' => $items
    ]);

} catch (Exception $e) {
    // Return error as JSON so the JS 'catch' doesn't trigger
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}