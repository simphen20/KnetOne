<?php
// reports/stock_reports.php - Integrated with Physical Stock Movements
require_once '../includes/auth.php';
require_once '../config/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

/**
 * 1. FETCH AGGREGATED STOCK DATA
 * We join inventory_items with a subquery of stock_movements to get the 
 * REAL physical quantity on hand as of now.
 */
$query = "SELECT 
            i.item_code, 
            i.item_name, 
            i.reorder_level,
            i.unit_cost,
            COALESCE(sm.physical_qty, 0) as current_qty
          FROM inventory_items i
          LEFT JOIN (
              SELECT item_id, 
                     SUM(CASE 
                        WHEN movement_type IN ('Receipt', 'Adjustment') THEN quantity 
                        WHEN movement_type IN ('Issue', 'WriteOff') THEN -quantity 
                        ELSE 0 END) as physical_qty
              FROM stock_movements 
              GROUP BY item_id
          ) sm ON i.id = sm.item_id
          ORDER BY i.item_name ASC";

$result = $conn->query($query);

// Pre-calculate stats for the sidebar
$total_value = 0;
$total_items = 0;
$low_stock_count = 0;
$report_data = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['total_val'] = $row['current_qty'] * $row['unit_cost'];
        $total_value += $row['total_val'];
        $total_items++;
        if ($row['current_qty'] <= $row['reorder_level']) {
            $low_stock_count++;
        }
        $report_data[] = $row;
    }
}
?>

<div class="main-content">
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <div>
                <h2 class="fw-bold text-primary"><i class="fas fa-boxes me-2"></i>Inventory & Stock Reports</h2>
                <p class="text-muted small">Based on physical <strong>stock_movements</strong> ledger.</p>
            </div>
            <div class="btn-group shadow-sm">
                <button onclick="window.print()" class="btn btn-white border"><i class="fas fa-print me-2"></i>Print Report</button>
                <button class="btn btn-success"><i class="fas fa-file-download me-2"></i>Export CSV</button>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-muted">Physical Stock Valuation</h6>
                        <span class="badge bg-primary">Currency: RWF</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Item Code</th>
                                        <th>Item Name</th>
                                        <th class="text-end">On Hand</th>
                                        <th class="text-end">Unit Cost</th>
                                        <th class="text-end pe-4">Total Value</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($report_data)): ?>
                                        <?php foreach ($report_data as $item): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold text-secondary"><?= $item['item_code'] ?></td>
                                            <td>
                                                <?= htmlspecialchars($item['item_name']) ?>
                                                <?php if ($item['current_qty'] <= $item['reorder_level']): ?>
                                                    <span class="badge bg-danger ms-1" style="font-size: 0.6rem;">LOW</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end font-monospace"><?= number_format($item['current_qty']) ?></td>
                                            <td class="text-end font-monospace"><?= number_format($item['unit_cost'], 2) ?></td>
                                            <td class="text-end pe-4 fw-bold font-monospace text-primary">
                                                <?= number_format($item['total_val'], 2) ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center py-5 text-muted">No inventory movements found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot class="table-light border-top border-2">
                                    <tr>
                                        <td colspan="4" class="ps-4 fw-bold text-uppercase">Grand Total Valuation</td>
                                        <td class="text-end pe-4 fw-bold text-primary font-monospace" style="font-size: 1.1rem;">
                                            <?= number_format($total_value, 2) ?>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h6 class="fw-bold text-muted text-uppercase mb-3 small">Stock Health Summary</h6>
                        <div class="d-flex align-items-center mb-3">
                            <div class="rounded-circle bg-light-danger p-3 me-3">
                                <i class="fas fa-exclamation-triangle text-danger fa-2x"></i>
                            </div>
                            <div>
                                <h3 class="mb-0 fw-bold"><?= $low_stock_count ?></h3>
                                <small class="text-muted">Items Below Reorder Level</small>
                            </div>
                        </div>
                        <?php 
                            $percent = ($total_items > 0) ? ($low_stock_count / $total_items) * 100 : 0;
                        ?>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-danger" role="progressbar" style="width: <?= $percent ?>%"></div>
                        </div>
                        <p class="mt-2 small text-muted"><?= number_format($percent, 1) ?>% of your SKUs require restocking.</p>
                    </div>
                </div>

                <div class="card border-0 shadow-sm border-top border-danger border-4">
                    <div class="card-header bg-white">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-bell me-2 text-danger"></i>Restock Alerts</h6>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <?php 
                            $alert_count = 0;
                            foreach ($report_data as $item): 
                                if ($item['current_qty'] <= $item['reorder_level'] && $alert_count < 5):
                                    $alert_count++;
                            ?>
                                <li class='list-group-item d-flex justify-content-between align-items-center py-3'>
                                    <div>
                                        <div class='fw-bold small'><?= htmlspecialchars($item['item_name']) ?></div>
                                        <small class='text-muted'>Reorder Level: <?= $item['reorder_level'] ?></small>
                                    </div>
                                    <span class='badge bg-soft-danger text-danger rounded-pill'><?= $item['current_qty'] ?> left</span>
                                </li>
                            <?php 
                                endif;
                            endforeach; 

                            if ($alert_count === 0):
                            ?>
                                <li class='list-group-item text-center py-4 text-muted small'>All stock levels healthy!</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-light-danger { background-color: #fceaea; }
    .bg-soft-danger { background-color: #fceaea; }
    .font-monospace { font-family: 'Courier New', Courier, monospace; }
    .text-end { text-align: right !important; }
    @media print { .no-print { display: none !important; } }
</style>

<?php include '../includes/footer.php'; ?>