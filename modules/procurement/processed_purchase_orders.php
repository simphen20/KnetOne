<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="fw-bold text-secondary mb-4">Processed Purchase Orders (Archive)</h2>
        
        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-hover datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Date Processed</th>
                            <th>PO Number</th>
                            <th>Supplier</th>
                            <th>Total (RWF)</th>
                            <th>Reference GRN</th>
                            <th>Processed By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT p.*, u.username, s.supplier_name 
                                FROM processed_purchase_orders p
                                LEFT JOIN users u ON p.processed_by = u.id
                                LEFT JOIN suppliers s ON p.supplier_id = s.id
                                ORDER BY p.processed_at DESC";
                        $res = $conn->query($sql);
                        while($row = $res->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?= date('d M Y H:i', strtotime($row['processed_at'])) ?></td>
                            <td class="fw-bold text-primary"><?= $row['po_number'] ?></td>
                            <td><?= $row['supplier_name'] ?></td>
                            <td><?= number_format($row['total_amount'], 2) ?></td>
                            <td><span class="badge bg-info text-dark"><?= $row['grn_reference'] ?></span></td>
                            <td><?= $row['username'] ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>