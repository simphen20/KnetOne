<?php
// modules/procurement/purchase_order_list.php

require_once '../../includes/auth.php';
require_once '../../config/db.php';


// --------------------------------------------------
// DELETE PURCHASE ORDER (SAFE HANDLER)
// --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_po_id'])) {

    $po_id = intval($_POST['delete_po_id']);

    // Optional: also delete child records if needed
    $stmt = $conn->prepare("DELETE FROM purchase_orders WHERE id = ?");
    $stmt->bind_param("i", $po_id);

    if ($stmt->execute()) {
        header("Location: purchase_order_list.php?msg=deleted");
        exit;
    } else {
        $error = "Failed to delete purchase order.";
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold">
                <i class="fas fa-file-invoice me-2 text-primary"></i>
                Purchase Orders List
            </h3>

            <a href="purchase_order.php" class="btn btn-success">
                <i class="fas fa-plus me-1"></i> New Purchase Order
            </a>
        </div>

        <!-- Success message -->
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
            <div class="alert alert-success">
                Purchase order deleted successfully.
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Table -->
        <div class="card shadow border-0">
            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">PO Number</th>
                                <th>Requisition #</th>
                                <th>Supplier</th>
                                <th>Item / Service</th>
                                <th class="text-end">Quantity</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Line Total</th>
                                <th>Order Date</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php
                        $sql = "
                            SELECT 
                                p.id,
                                p.po_number,
                                p.requisition_id,
                                p.item_name,
                                p.quantity,
                                p.unit_price,
                                p.line_total,
                                p.order_date,
                                p.status,
                                r.req_no,
                                s.supplier_name
                            FROM purchase_orders p
                            LEFT JOIN prc_requisitions r ON p.requisition_id = r.id
                            LEFT JOIN suppliers s ON p.supplier_id = s.id
                            ORDER BY p.order_date DESC, p.po_number DESC
                        ";

                        $res = $conn->query($sql);

                        if ($res && $res->num_rows > 0) {

                            while ($row = $res->fetch_assoc()) {

                                $statusClass = match($row['status']) {
                                    'Draft'    => 'bg-warning text-dark',
                                    'Approved' => 'bg-info',
                                    'Received' => 'bg-success',
                                    default    => 'bg-secondary'
                                };

                                echo "<tr>
                                    <td class='ps-4 fw-bold'>{$row['po_number']}</td>
                                    <td>" . ($row['req_no'] ? htmlspecialchars($row['req_no']) : '<span class="text-muted">—</span>') . "</td>
                                    <td>" . htmlspecialchars($row['supplier_name'] ?? '—') . "</td>
                                    <td>" . htmlspecialchars($row['item_name'] ?? '—') . "</td>
                                    <td class='text-end'>" . number_format($row['quantity'], 2) . "</td>
                                    <td class='text-end'>" . number_format($row['unit_price'], 2) . "</td>
                                    <td class='text-end fw-bold'>" . number_format($row['line_total'], 2) . "</td>
                                    <td>" . date('d M Y', strtotime($row['order_date'])) . "</td>
                                    <td><span class='badge {$statusClass}'>{$row['status']}</span></td>

                                    <td class='text-center'>

                                        <!-- View -->
                                        <a href='purchase_order_view.php?id={$row['id']}'
                                           class='btn btn-sm btn-primary'>
                                            <i class='fas fa-eye'></i>
                                        </a>

                                        <!-- DELETE -->
                                        <form method='POST'
                                              class='d-inline'
                                              onsubmit=\"return confirm('Are you sure you want to delete this Purchase Order? This action cannot be undone.');\">

                                            <input type='hidden' name='delete_po_id' value='{$row['id']}'>

                                            <button type='submit'
                                                    class='btn btn-sm btn-danger'>
                                                <i class='fas fa-trash'></i>
                                            </button>

                                        </form>

                                    </td>
                                </tr>";
                            }

                        } else {
                            echo "<tr>
                                <td colspan='10' class='text-center py-5 text-muted'>
                                    <i class='fas fa-inbox fa-3x mb-3'></i><br>
                                    No purchase orders found yet.
                                </td>
                            </tr>";
                        }
                        ?>
                        </tbody>

                    </table>
                </div>

            </div>
        </div>

        <div class="mt-3 text-muted small text-center">
            Showing all purchase orders • Grouped by PO Number
        </div>

    </div>
</div>

<?php include '../../includes/footer.php'; ?>