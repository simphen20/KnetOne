<?php
// Simple receiver for private server integration
header('Content-Type: application/json');

// 1. Database Connection (Reusing your KnetOne config)
require_once '../../config/db.php'; 

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
    exit;
}

try {
    // 2. Insert into the staging table
    $sql = "INSERT INTO openclinic_billing_sync 
            (oc_patient_id, oc_patient_name, oc_invoice_number, total_amount, 
             patient_share, insurance_share, insurance_company_id, transaction_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $data['patient_id'],
        $data['patient_name'],
        $data['invoice_no'],
        $data['total'],
        $data['patient_portion'],
        $data['insurance_portion'],
        $data['insurance_id'],
        $data['date']
    ]);

    echo json_encode(['status' => 'success', 'message' => 'Data queued in KnetOne']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>