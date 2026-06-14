<?php
// modules/procurement/get_requisition_details.php
require_once '../../includes/auth.php'; // Added auth check for security
require_once '../../config/db.php';

header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Requisition ID']);
    exit;
}

try {
    // 1. Find the requisition number (req_no) for the selected ID
    $find_req = $conn->prepare("SELECT req_no FROM prc_requisitions WHERE id = ?");
    $find_req->bind_param("i", $id);
    $find_req->execute();
    $req_res = $find_req->get_result()->fetch_assoc();

    if (!$req_res) {
        throw new Exception('Requisition batch not found.');
    }

    $req_no = $req_res['req_no'];

    // 2. Fetch ALL items sharing that same requisition number
    $stmt = $conn->prepare("SELECT item_name, quantity, estimated_cost FROM prc_requisitions WHERE req_no = ?");
    $stmt->bind_param("s", $req_no);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = [
            'service_name' => $row['item_name'],
            'ordered_qty'  => floatval($row['quantity']),
            'unit_price'   => floatval($row['estimated_cost'])
        ];
    }

    if (!empty($items)) {
        echo json_encode([
            'status' => 'success',
            'req_no' => $req_no, // Top level
            'items'  => $items   // Top level (fixes the JS issue)
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No items found for this requisition']);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}