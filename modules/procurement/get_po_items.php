<?php
// modules/inventory/get_po_items.php
require_once '../../config/db.php';

header('Content-Type: application/json');

$po_id = intval($_GET['po_id'] ?? 0);

if ($po_id <= 0) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("
    SELECT item_id, service_name, ordered_qty, unit_price 
    FROM purchase_order_items 
    WHERE po_id = ?
    ORDER BY id
");
$stmt->bind_param("i", $po_id);
$stmt->execute();
$result = $stmt->get_result();

$lines = [];
while ($row = $result->fetch_assoc()) {
    $lines[] = $row;
}

echo json_encode($lines);
?>