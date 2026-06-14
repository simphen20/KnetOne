<?php
// modules/inventory/stock_movements.php - Stock Movement Analysis
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$valuation_method = get_config('stock_valuation_method', 'Weighted_Average');

// Report filters
$start_date = $_POST['start_date'] ?? date('Y-m-01');
$end_date   = $_POST['end_date'] ?? date('Y-m-d');
$group_by   = $_POST['group_by'] ?? 'category';
?>

<?php include '../../includes/header.php'; ?>
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
            <h2 class="fw-bold">
                <i class="fas fa-chart-line text-primary"></i> Stock Movement Analysis
            </h2>
            <button onclick="window.print()" class="btn btn-outline-secondary d-print-none">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>

        <div class="alert alert-info d-print-none">
            <strong>Current Valuation Method:</strong> 
            <span class="fw-bold"><?= htmlspecialchars($valuation_method) ?></span><br>
            <small>All stock movements and valuations follow the centrally configured method.</small>
        </div>

        <!-- Filter Form -->
        <div class="card shadow-sm mb-4 d-print-none">
            <div class="card-body">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Start Date</label>
                        <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($start_date) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">End Date</label>
                        <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($end_date) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Group By</label>
                        <select name="group_by" class="form-select">
                            <option value="category" <?= $group_by === 'category' ? 'selected' : '' ?>>Category</option>
                            <option value="sub_category" <?= $group_by === 'sub_category' ? 'selected' : '' ?>>Sub-Category</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">Generate Report</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Stock Movement Table -->
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0" id="stock-table">
                        <thead class="table-light">
                            <tr>
                                <th rowspan="2">Item Code</th>
                                <th rowspan="2">Item Name</th>
                                <th colspan="2" class="text-center">Opening Balance</th>
                                <th colspan="2" class="text-center text-success">Inflow (Receipts)</th>
                                <th colspan="2" class="text-center text-danger">Outflow (Issues)</th>
                                <th colspan="2" class="text-center">Closing Balance</th>
                            </tr>
                            <tr>
                                <th>Qty</th>
                                <th>Value (RWF)</th>
                                <th>Qty</th>
                                <th>Value (RWF)</th>
                                <th>Qty</th>
                                <th>Value (RWF)</th>
                                <th>Qty</th>
                                <th>Value (RWF)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT i.id, i.item_code, i.item_name, i.category, i.sub_category, i.unit_cost 
                                    FROM inventory_items i 
                                    ORDER BY " . ($group_by === 'sub_category' ? 'i.sub_category' : 'i.category') . " ASC, i.item_code ASC";

                            $items_res = $conn->query($sql);

                            if (!$items_res) {
                                echo "<tr><td colspan='10' class='text-center text-danger p-5'>Error loading items: " . htmlspecialchars($conn->error) . "</td></tr>";
                            } else {
                                $current_group = '';
                                $sub_op = $sub_in = $sub_out = $sub_cl = 0.0;
                                $grand_total = 0.0;

                                while ($item = $items_res->fetch_assoc()) {
                                    $item_id = (int)$item['id'];
                                    $group_key = ($group_by === 'sub_category') 
                                        ? ($item['sub_category'] ?? 'Uncategorized') 
                                        : ($item['category'] ?? 'Uncategorized');

                                    // Group Header
                                    if ($current_group !== $group_key) {
                                        if ($current_group !== '') {
                                            echo "<tr class='table-light fw-bold text-end'>
                                                    <td colspan='2' class='text-start ps-3'>Subtotal — " . htmlspecialchars($current_group) . "</td>
                                                    <td></td><td class='text-end'>" . number_format($sub_op, 2) . "</td>
                                                    <td></td><td class='text-end'>" . number_format($sub_in, 2) . "</td>
                                                    <td></td><td class='text-end'>" . number_format($sub_out, 2) . "</td>
                                                    <td></td><td class='text-end fw-bold'>" . number_format($sub_cl, 2) . "</td>
                                                  </tr>";
                                        }
                                        $current_group = $group_key;
                                        echo "<tr><td colspan='10' class='bg-light fw-bold ps-3 text-primary'>Group: " . htmlspecialchars($current_group) . "</td></tr>";
                                        $sub_op = $sub_in = $sub_out = $sub_cl = 0.0;
                                    }

                                    // Opening Balance (before start_date)
                                    $op_stmt = $conn->prepare("
                                        SELECT 
                                            SUM(CASE WHEN movement_type IN ('Receipt', 'Adjustment') THEN quantity 
                                                     WHEN movement_type IN ('Issue', 'WriteOff') THEN -quantity 
                                                     ELSE 0 END) as qty,
                                            COALESCE(AVG(unit_cost), ?) as avg_cost
                                        FROM stock_movements 
                                        WHERE item_id = ? AND movement_date < ?
                                    ");
                                    $op_stmt->bind_param("dis", $item['unit_cost'], $item_id, $start_date);
                                    $op_stmt->execute();
                                    $op = $op_stmt->get_result()->fetch_assoc();

                                    $opening_qty = (float)($op['qty'] ?? 0);
                                    $opening_val = $opening_qty * (float)($op['avg_cost'] ?? $item['unit_cost']);

                                    // Period Movements
                                    $mv_stmt = $conn->prepare("
                                        SELECT 
                                            SUM(CASE WHEN movement_type = 'Receipt' THEN quantity ELSE 0 END) as in_qty,
                                            SUM(CASE WHEN movement_type = 'Receipt' THEN (quantity * unit_cost) ELSE 0 END) as in_val,
                                            SUM(CASE WHEN movement_type IN ('Issue', 'WriteOff') THEN quantity ELSE 0 END) as out_qty,
                                            SUM(CASE WHEN movement_type IN ('Issue', 'WriteOff') THEN (quantity * unit_cost) ELSE 0 END) as out_val
                                        FROM stock_movements 
                                        WHERE item_id = ? AND movement_date BETWEEN ? AND ?
                                    ");
                                    $mv_stmt->bind_param("iss", $item_id, $start_date, $end_date);
                                    $mv_stmt->execute();
                                    $mv = $mv_stmt->get_result()->fetch_assoc();

                                    $in_qty  = (float)($mv['in_qty'] ?? 0);
                                    $in_val  = (float)($mv['in_val'] ?? 0);
                                    $out_qty = (float)($mv['out_qty'] ?? 0);
                                    $out_val = (float)($mv['out_val'] ?? 0);

                                    $closing_qty = $opening_qty + $in_qty - $out_qty;
                                    $closing_val = $opening_val + $in_val - $out_val;

                                    // Accumulate subtotals
                                    $sub_op += $opening_val;
                                    $sub_in += $in_val;
                                    $sub_out += $out_val;
                                    $sub_cl += $closing_val;
                                    $grand_total += $closing_val;

                                    echo "<tr class='text-end small'>
                                        <td class='text-start font-monospace'>{$item['item_code']}</td>
                                        <td class='text-start'>{$item['item_name']}</td>
                                        <td>" . number_format($opening_qty, 2) . "</td>
                                        <td>" . number_format($opening_val, 2) . "</td>
                                        <td class='text-success'>" . number_format($in_qty, 2) . "</td>
                                        <td>" . number_format($in_val, 2) . "</td>
                                        <td class='text-danger'>" . number_format($out_qty, 2) . "</td>
                                        <td>" . number_format($out_val, 2) . "</td>
                                        <td class='fw-bold'>" . number_format($closing_qty, 2) . "</td>
                                        <td class='fw-bold'>" . number_format($closing_val, 2) . "</td>
                                    </tr>";
                                }

                                // Final subtotal
                                if ($current_group !== '') {
                                    echo "<tr class='table-light fw-bold text-end'>
                                            <td colspan='2' class='text-start ps-3'>Subtotal — " . htmlspecialchars($current_group) . "</td>
                                            <td></td><td>" . number_format($sub_op, 2) . "</td>
                                            <td></td><td>" . number_format($sub_in, 2) . "</td>
                                            <td></td><td>" . number_format($sub_out, 2) . "</td>
                                            <td></td><td class='fw-bold'>" . number_format($sub_cl, 2) . "</td>
                                          </tr>";
                                }

                                // Grand Total
                                echo "<tr class='table-dark fw-bold text-end'>
                                        <td colspan='9' class='text-start ps-3'>TOTAL INVENTORY VALUATION</td>
                                        <td>" . number_format($grand_total, 2) . "</td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        .d-print-none { display: none !important; }
        #stock-table th, #stock-table td { font-size: 0.75rem !important; }
    }
</style>

<?php include '../../includes/footer.php'; ?>