<?php
/**
 * modules/inventory/stock_items.php
 * Stock Item Master - Ledger-Driven Accuracy
 */
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = '';
$success = '';

$valuation_method = get_config('stock_valuation_method', 'Weighted_Average');

// Handle Item Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_id'])) {
    $item_code = trim($_POST['item_code'] ?? '');
    $item_name = trim($_POST['item_name'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0); 
    $unit = trim($_POST['unit'] ?? '');
    $unit_cost = floatval($_POST['unit_cost'] ?? 0);
    $reorder_level = intval($_POST['reorder_level'] ?? 10);

    if (empty($item_code) || empty($item_name) || $category_id === 0) {
        $error = "⚠️ All required fields must be filled.";
    } else {
        $cat_data = $conn->query("SELECT category_name FROM stock_categories WHERE id = $category_id")->fetch_assoc();
        $category_name = $cat_data['category_name'] ?? 'General';

        $stmt = $conn->prepare("INSERT INTO inventory_items 
            (item_code, item_name, category, category_id, unit, unit_cost, reorder_level, quantity) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
        $stmt->bind_param("sssisdi", $item_code, $item_name, $category_name, $category_id, $unit, $unit_cost, $reorder_level);
        
        if ($stmt->execute()) {
            $success = "✅ Item <strong>$item_name</strong> successfully registered.";
        } else {
            $error = "❌ Database Error: " . $conn->error;
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="text-primary fw-bold mb-0"><i class="fas fa-boxes me-2"></i>Stock Item Master</h3>
                <p class="text-muted small">Validated against <code>stock_movements</code> ledger</p>
            </div>
            <div class="badge bg-white text-primary border shadow-sm p-2 px-3">
                <i class="fas fa-check-shield me-1"></i> IFRS 17 Compliant
            </div>
        </div>

        <?php
        /** * CALCULATE SUMMARY STATS FROM LEDGER
         * This ensures the top cards match the table exactly.
         */
        $ledger_stats = $conn->query("
            SELECT 
                COUNT(ii.id) as total_items,
                SUM(CASE WHEN (
                    SELECT COALESCE(SUM(CASE 
                        WHEN sm.movement_type IN ('Receipt', 'Adjustment') THEN sm.quantity 
                        WHEN sm.movement_type IN ('Issue', 'WriteOff') THEN -sm.quantity 
                        ELSE 0 END), 0)
                    FROM stock_movements sm WHERE sm.item_id = ii.id
                ) <= ii.reorder_level THEN 1 ELSE 0 END) as low_stock_count
            FROM inventory_items ii
        ")->fetch_assoc();
        ?>

        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3">
                    <small class="text-muted fw-bold small">CATALOG SIZE</small>
                    <h3 class="fw-bold mb-0"><?= number_format($ledger_stats['total_items']) ?> <small class="fs-6 fw-normal">Items</small></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-danger text-white p-3">
                    <small class="fw-bold small opacity-75">LOW STOCK ALERTS</small>
                    <h3 class="fw-bold mb-0"><?= number_format($ledger_stats['low_stock_count']) ?></h3>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold text-dark">Register New Item</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">ITEM CODE</label>
                                <input type="text" name="item_code" class="form-control" placeholder="e.g., SYR-001" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">DESCRIPTION</label>
                                <input type="text" name="item_name" class="form-control" placeholder="e.g., Disposable Syringes 5ml" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">CATEGORY</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">-- Select --</option>
                                    <?php
                                    $cats = $conn->query("SELECT id, category_name FROM stock_categories ORDER BY category_name");
                                    while($c = $cats->fetch_assoc()) echo "<option value='{$c['id']}'>{$c['category_name']}</option>";
                                    ?>
                                </select>
                            </div>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">UNIT</label>
                                    <input type="text" name="unit" class="form-control" placeholder="Pkt" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">REORDER</label>
                                    <input type="number" name="reorder_level" class="form-control" value="10">
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-bold">UNIT COST (RWF)</label>
                                <input type="number" name="unit_cost" class="form-control fw-bold text-primary" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm py-2">Save to Master List</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr class="small text-muted">
                                    <th class="ps-4">ITEM DETAILS</th>
                                    <th>CATEGORY</th>
                                    <th class="text-end">LEDGER BALANCE</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                /**
                                 * FETCH ITEMS WITH DYNAMIC LEDGER CALCULATION
                                 */
                                $main_query = "
                                    SELECT 
                                        ii.*,
                                        (SELECT COALESCE(SUM(CASE 
                                            WHEN sm.movement_type IN ('Receipt', 'Adjustment') THEN sm.quantity 
                                            WHEN sm.movement_type IN ('Issue', 'WriteOff') THEN -sm.quantity 
                                            ELSE 0 END), 0)
                                         FROM stock_movements sm WHERE sm.item_id = ii.id) as ledger_qty
                                    FROM inventory_items ii
                                    ORDER BY ii.category ASC, ii.item_name ASC";
                                
                                $items = $conn->query($main_query);
                                while($row = $items->fetch_assoc()):
                                    $is_low = ($row['ledger_qty'] <= $row['reorder_level']);
                                ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['item_name']) ?></div>
                                            <code class="small"><?= $row['item_code'] ?></code>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= $row['category'] ?></span>
                                        </td>
                                        <td class="text-end">
                                            <div class="fw-bold <?= $is_low ? 'text-danger' : 'text-success' ?>">
                                                <?= number_format($row['ledger_qty'], 2) ?>
                                            </div>
                                            <small class="text-muted"><?= $row['unit'] ?></small>
                                        </td>
                                        <td class="text-center">
                                            <?php if($is_low): ?>
                                                <span class="badge bg-soft-danger text-danger"><i class="fas fa-exclamation-circle me-1"></i> Reorder</span>
                                            <?php else: ?>
                                                <span class="badge bg-soft-success text-success"><i class="fas fa-check-circle me-1"></i> Healthy</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="view_ledger.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-white border shadow-sm">
                                                <i class="fas fa-history text-muted"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .bg-soft-success { background-color: #dcfce7; color: #16a34a; }
    .main-content { background-color: #f9fafb; min-height: 100vh; }
    .table thead th { border: none; padding: 15px 10px; }
    .form-control, .form-select { border-radius: 8px; padding: 10px; border: 1px solid #e5e7eb; }
    .form-control:focus { box-shadow: none; border-color: #0d6efd; }
</style>

<?php include '../../includes/footer.php'; ?>