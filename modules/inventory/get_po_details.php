<?php
require_once '../../config/db.php';

header('Content-Type: application/json');

$po_id = intval($_GET['po_id'] ?? 0);

if ($po_id <= 0) {
    echo json_encode(['error' => 'Invalid PO']);
    exit;
}

// GET PO HEADER
$po_stmt = $conn->prepare("SELECT * FROM purchase_orders WHERE id = ?");
$po_stmt->bind_param("i", $po_id);
$po_stmt->execute();
$po = $po_stmt->get_result()->fetch_assoc();

// GET ITEMS WITH RECEIVED CALCULATION
$sql = "
SELECT 
    poi.item_id,
    ii.item_name,
    poi.quantity AS ordered_qty,
    poi.unit_price,

    COALESCE(SUM(gi.quantity), 0) AS received_qty,
    (poi.quantity - COALESCE(SUM(gi.quantity), 0)) AS remaining_qty

FROM purchase_order_items poi

LEFT JOIN grn_items gi 
    ON gi.item_id = poi.item_id

LEFT JOIN inventory_items ii 
    ON ii.id = poi.item_id

WHERE poi.purchase_order_id = ?

GROUP BY poi.item_id
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $po_id);
$stmt->execute();
$result = $stmt->get_result();

$items = [];

while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

echo json_encode([
    "po_number" => $po['po_number'],
    "supplier_id" => $po['supplier_id'],
    "items" => $items
]);