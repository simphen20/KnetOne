<?php
/**
 * modules/inventory/view_ledger.php 
 * Individual Stock Item Cardex / Audit Trail
 */
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$item_id = intval($_GET['id'] ?? 0);

if ($item_id <= 0) {
    die("Invalid Item ID.");
}

// Fetch Item Details
$item_stmt = $conn->prepare("SELECT * FROM inventory_items WHERE id = ?");
$item_stmt->bind_param("i", $item_id);
$item_stmt->execute();
$item = $item_stmt->get_result()->fetch_assoc();

if (!$item) {
    die("Item not found in master catalog.");
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="stock_items.php">Stock Master</a></li>
                        <li class="breadcrumb-item active">Ledger Card</li>
                    </ol>
                </nav>
                <h3 class="text-primary fw-bold mb-0">
                    <i class="fas fa-history me-2"></i>Stock Ledger: <?= htmlspecialchars($item['item_name']) ?>
                </h3>
            </div>
            <div class="text-end">
                <button onclick="window.print()" class="btn btn-outline-secondary shadow-sm bg-white">
                    <i class="fas fa-print me-2"></i>Print Cardex
                </button>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted small fw-bold text-uppercase mb-3">Item Specification</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Item Code:</span>
                            <span class="fw-bold font-monospace"><?= $item['item_code'] ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Category:</span>
                            <span class="badge bg-soft-info text-info"><?= $item['category'] ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Unit of Measure:</span>
                            <span class="fw-bold"><?= $item['unit'] ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Avg. Unit Cost:</span>
                            <span class="fw-bold text-primary"><?= number_format($item['unit_cost'], 0) ?> RWF</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Reorder Level:</span>
                            <span class="fw-bold text-warning"><?= number_format($item['reorder_level'], 2) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <?php
                // Get Ledger Sums
                $sums = $conn->query("
                    SELECT 
                        SUM(CASE WHEN movement_type IN ('Receipt', 'Adjustment') THEN quantity ELSE 0 END) as total_in,
                        SUM(CASE WHEN movement_type IN ('Issue', 'WriteOff') THEN quantity ELSE 0 END) as total_out
                    FROM stock_movements WHERE item_id = $item_id
                ")->fetch_assoc();
                $current_balance = ($sums['total_in'] ?? 0) - ($sums['total_out'] ?? 0);
                ?>
                <div class="card border-0 shadow-sm bg-primary text-white h-100">
                    <div class="card-body d-flex align-items-center justify-content-around text-center">
                        <div>
                            <small class="opacity-75 text-uppercase fw-bold">Total In</small>
                            <h2 class="fw-bold mb-0"><?= number_format($sums['total_in'] ?? 0, 2) ?></h2>
                        </div>
                        <div class="vr opacity-25"></div>
                        <div>
                            <small class="opacity-75 text-uppercase fw-bold">Total Out</small>
                            <h2 class="fw-bold mb-0"><?= number_format($sums['total_out'] ?? 0, 2) ?></h2>
                        </div>
                        <div class="vr opacity-25"></div>
                        <div>
                            <small class="opacity-75 text-uppercase fw-bold">Closing Ledger Balance</small>
                            <h1 class="fw-bold mb-0" style="font-size: 3rem;"><?= number_format($current_balance, 2) ?></h1>
                            <small class="fw-bold"><?= $item['unit'] ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold">Full Transaction History</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-muted small">
                                    <tr>
                                        <th class="ps-4">DATE</th>
                                        <th>TYPE</th>
                                        <th>REFERENCE</th>
                                        <th class="text-end">QTY IN</th>
                                        <th class="text-end">QTY OUT</th>
                                        <th class="text-end">RUNNING BAL</th>
                                        <th>NOTES / RECIPIENT</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $movements = $conn->query("
                                        SELECT sm.*, u.full_name as issuer 
                                        FROM stock_movements sm
                                        LEFT JOIN users u ON sm.created_by = u.id
                                        WHERE sm.item_id = $item_id
                                        ORDER BY sm.movement_date ASC, sm.id ASC
                                    ");
                                    
                                    $running_bal = 0;
                                    if ($movements->num_rows > 0):
                                        while ($m = $movements->fetch_assoc()):
                                            $qty_in = in_array($m['movement_type'], ['Receipt', 'Adjustment']) ? $m['quantity'] : 0;
                                            $qty_out = in_array($m['movement_type'], ['Issue', 'WriteOff']) ? $m['quantity'] : 0;
                                            $running_bal += ($qty_in - $qty_out);
                                    ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-bold"><?= date('d M, Y', strtotime($m['movement_date'])) ?></div>
                                                <small class="text-muted"><?= $m['issuer'] ?></small>
                                            </td>
                                            <td>
                                                <?php
                                                $type_class = [
                                                    'Receipt' => 'bg-soft-success text-success',
                                                    'Issue' => 'bg-soft-danger text-danger',
                                                    'Adjustment' => 'bg-soft-warning text-warning',
                                                    'WriteOff' => 'bg-soft-dark text-dark'
                                                ];
                                                $class = $type_class[$m['movement_type']] ?? 'bg-light';
                                                ?>
                                                <span class="badge <?= $class ?> px-2 py-1"><?= $m['movement_type'] ?></span>
                                            </td>
                                            <td><code class="text-dark"><?= $m['reference'] ?></code></td>
                                            <td class="text-end fw-bold text-success">
                                                <?= $qty_in > 0 ? '+'.number_format($qty_in, 2) : '-' ?>
                                            </td>
                                            <td class="text-end fw-bold text-danger">
                                                <?= $qty_out > 0 ? '-'.number_format($qty_out, 2) : '-' ?>
                                            </td>
                                            <td class="text-end fw-bold bg-light">
                                                <?= number_format($running_bal, 2) ?>
                                            </td>
                                            <td class="small text-muted">
                                                <?= htmlspecialchars($m['notes']) ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-5 text-muted">No transactions found for this item.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-soft-info { background-color: #e0f4ff; color: #007bff; }
    .bg-soft-success { background-color: #dcfce7; color: #16a34a; }
    .bg-soft-danger { background-color: #fee2e2; color: #dc2626; }
    .bg-soft-warning { background-color: #fef3c7; color: #d97706; }
    .bg-soft-dark { background-color: #f3f4f6; color: #374151; }
    .vr { width: 1px; min-height: 50px; }
    .table thead th { letter-spacing: 0.05em; border-bottom: 1px solid #eee; }
    @media print {
        .sidebar, .navbar, .btn, .breadcrumb { display: none !important; }
        .main-content { margin: 0; padding: 0; width: 100%; }
        .card { border: 1px solid #ccc !important; box-shadow: none !important; }
    }
</style>

<?php include '../../includes/footer.php'; ?>