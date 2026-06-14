<?php
// modules/inventory/stock_requisition_list.php - Stock Requisition List
// Updated: Only shows pending requisitions (issued/fulfilled ones are hidden)
// Integrated with central stock valuation configuration

require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Get current stock valuation method from central configuration
$valuation_method = get_config('stock_valuation_method', 'Weighted_Average');
?>

<?php include '../../includes/header.php'; ?>
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold"><i class="fas fa-list"></i> Stock Requisition List</h2>
            <div class="text-end">
                <small class="text-muted">Current Valuation Method:</small><br>
                <strong class="text-primary"><?= htmlspecialchars($valuation_method) ?></strong>
            </div>
        </div>

        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            Only <strong>Pending</strong> requisitions are shown here. 
            Issued or fulfilled requisitions are automatically excluded.
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-primary">
                            <tr>
                                <th>Requisition No</th>
                                <th>Date</th>
                                <th>Department</th>
                                <th>Requested By</th>
                                <th>Item</th>
                                <th class="text-end">Quantity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = $conn->query("
                                SELECT sr.*, u.full_name, ii.item_code, ii.item_name 
                                FROM stock_requisitions sr 
                                LEFT JOIN users u ON sr.requested_by = u.id 
                                LEFT JOIN inventory_items ii ON sr.item_id = ii.id 
                                WHERE sr.status = 'Pending' 
                                ORDER BY sr.requisition_date DESC
                            ");

                            if ($result->num_rows === 0) {
                                echo "<tr><td colspan='7' class='text-center text-muted py-4'>
                                        No pending requisitions at the moment.
                                      </td></tr>";
                            } else {
                                while ($row = $result->fetch_assoc()) {
                                    $status_class = 'warning'; // Pending is yellow/orange
                                    echo "<tr>
                                        <td><strong>{$row['requisition_number']}</strong></td>
                                        <td>{$row['requisition_date']}</td>
                                        <td>{$row['department']}</td>
                                        <td>{$row['full_name']}</td>
                                        <td>{$row['item_code']} - {$row['item_name']}</td>
                                        <td class='text-end fw-bold'>" . number_format($row['quantity'], 2) . "</td>
                                        <td><span class='badge bg-{$status_class}'>{$row['status']}</span></td>
                                    </tr>";
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>