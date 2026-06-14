<?php
// modules/inventory/received_note.php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['purchase_order_id'])) {
    $po_id = intval($_POST['purchase_order_id']);

    if ($po_id > 0) {
        $stmt = $conn->prepare("
            SELECT COALESCE(pr.type, 'goods') AS req_type
            FROM purchase_orders po
            LEFT JOIN prc_requisitions pr ON po.requisition_id = pr.id
            WHERE po.id = ?
        ");
        $stmt->bind_param("i", $po_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        $req_type = strtolower(trim($result['req_type'] ?? 'goods'));

        // Smart Routing
        if ($req_type === 'fixed_asset') {
            header("Location: ../assets/assets.php?po_id=" . $po_id);
            exit;
        } else {
            header("Location: service_goods_received_note.php?po_id=" . $po_id);
            exit;
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h4 class="fw-bold text-primary mb-0">
                    <i class="fas fa-truck-loading me-2"></i> Receive Goods or Fixed Asset
                </h4>
            </div>
            <div class="card-body bg-light p-5 text-center">
                <form method="POST" action="">
                    <label class="form-label fw-bold d-block mb-3 text-muted small text-uppercase">Select Pending Purchase Order</label>
                    <select name="purchase_order_id" class="form-select form-select-lg shadow-sm" required onchange="this.form.submit()">
                        <option value="">-- Choose Purchase Order --</option>
                        <?php
                        /**
                         * REGULATION LOGIC: 
                         * Filter out POs that are already processed (Received, Invoiced, or Asset-Processed)
                         */
                        $pos = $conn->query("
                            SELECT po.id, po.po_number, po.status,
                                   COALESCE(pr.type, 'goods') AS req_type
                            FROM purchase_orders po
                            LEFT JOIN prc_requisitions pr ON po.requisition_id = pr.id
                            WHERE po.status NOT IN ('Received', 'Invoiced', 'Asset-Processed')
                            ORDER BY po.id DESC
                        ");

                        if ($pos && $pos->num_rows > 0) {
                            while ($po = $pos->fetch_assoc()) {
                                $display = htmlspecialchars($po['po_number']) . 
                                           " (" . htmlspecialchars(ucfirst($po['req_type'])) . ")";
                                echo "<option value='{$po['id']}'>{$display}</option>";
                            }
                        } else {
                            echo '<option value="" disabled>No pending Purchase Orders available</option>';
                        }
                        ?>
                    </select>
                    <div class="mt-4 text-muted small">
                        <i class="fas fa-info-circle me-1"></i> Once a PO is processed, it will disappear from this selection list.
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>