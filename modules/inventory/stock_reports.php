<?php
/**
 * modules/inventory/stock_reports.php
 * Professional Inventory Valuation based on Transaction Ledger
 */
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Fetch current valuation method from config
$valuation_method = get_config('stock_valuation_method', 'Weighted_Average');

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
            <div>
                <h2 class="fw-bold text-primary mb-1">
                    <i class="fas fa-chart-bar me-2"></i>Stock Reports
                </h2>
                <p class="text-muted small mb-0">Real-time inventory valuation based on transaction history</p>
            </div>
            <div class="text-end">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Active Valuation Method</small><br>
                <span class="badge bg-primary px-3 py-2 shadow-sm">
                    <i class="fas fa-calculator me-1"></i> <?= htmlspecialchars($valuation_method) ?>
                </span>
            </div>
        </div>

        <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
            <i class="fas fa-info-circle fs-4 me-3"></i>
            <div>
                All stock valuation follows the centrally configured method: <strong><?= htmlspecialchars($valuation_method) ?></strong>. 
                Manage this via <a href="/mmi_cfms/admin/stock_config.php" class="alert-link text-decoration-none">Admin → Stock Configuration</a>.
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-9">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-boxes me-2 text-primary"></i>Stock Valuation Summary</h6>
                        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary d-print-none">
                            <i class="fas fa-print me-1"></i> Print
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Item Details</th>
                                        <th class="text-end">Quantity</th>
                                        <th class="text-end">Unit Cost (RWF)</th>
                                        <th class="text-end pe-4">Total Value (RWF)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    /**
                                     * LOGIC: Calculating quantity from stock_movements ledger
                                     * Inflows: Receipt, Adjustment (+)
                                     * Outflows: Issue, WriteOff (-)
                                     */
                                    $sql = "SELECT 
                                                i.item_code, 
                                                i.item_name, 
                                                i.unit_cost,
                                                COALESCE(SUM(CASE 
                                                    WHEN m.movement_type IN ('Receipt', 'Adjustment') THEN m.quantity 
                                                    WHEN m.movement_type IN ('Issue', 'WriteOff') THEN -m.quantity 
                                                    ELSE 0 END), 0) AS current_qty
                                            FROM inventory_items i
                                            LEFT JOIN stock_movements m ON i.id = m.item_id
                                            GROUP BY i.id
                                            ORDER BY i.category, i.item_name";
                                    
                                    $result = $conn->query($sql);
                                    $grand_total = 0;

                                    if ($result && $result->num_rows > 0):
                                        while ($row = $result->fetch_assoc()):
                                            $total_value = $row['current_qty'] * $row['unit_cost'];
                                            $grand_total += $total_value;
                                            $qty_color = ($row['current_qty'] <= 0) ? 'text-danger fw-bold' : 'text-dark';
                                    ?>
                                        <tr>
                                            <td class="ps-4 py-3">
                                                <div class="fw-bold"><?= htmlspecialchars($row['item_name']) ?></div>
                                                <code class="small text-muted"><?= htmlspecialchars($row['item_code']) ?></code>
                                            </td>
                                            <td class="text-end <?= $qty_color ?>">
                                                <?= number_format($row['current_qty'], 2) ?>
                                            </td>
                                            <td class="text-end text-muted">
                                                <?= number_format($row['unit_cost'], 2) ?>
                                            </td>
                                            <td class="text-end pe-4 fw-bold text-primary">
                                                <?= number_format($total_value, 2) ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; else: ?>
                                        <tr><td colspan="4" class="text-center py-5 text-muted">No stock movements found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot class="table-primary fw-bold">
                                    <tr>
                                        <td colspan="3" class="text-end py-3 ps-4">GRAND TOTAL STOCK VALUE</td>
                                        <td class="text-end pe-4 py-3 fs-6"><?= number_format($grand_total, 2) ?> RWF</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 d-print-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-cog me-2 text-secondary"></i>Valuation Settings</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="text-muted small fw-bold text-uppercase d-block mb-2">Active Method</label>
                            <div class="d-flex align-items-center">
                                <span class="badge bg-success-soft text-success fs-6 px-3 py-2 w-100 border border-success border-opacity-25">
                                    <?= htmlspecialchars($valuation_method) ?>
                                </span>
                            </div>
                        </div>
                        
                        <p class="text-muted small lh-base">
                            This report and all inventory forms (receipts, issues, movements) 
                            automatically use the valuation method set in the central configuration to ensure IFRS 17 compliance.
                        </p>
                        
                        <hr class="text-light my-4">
                        
                        <a href="/mmi_cfms/admin/stock_config.php" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                            <i class="fas fa-sliders-h me-2"></i> Change Method
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-success-soft { background-color: #e8f5e9; }
    .table thead th { font-size: 0.75rem; text-uppercase; letter-spacing: 0.05em; color: #6c757d; }
    .table tbody tr:hover { background-color: #f8faff; }
    .main-content { background-color: #f4f7f6; min-height: 100vh; }
    @media print {
        .main-content { padding: 0 !important; background: white !important; }
        .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
    }
</style>

<?php include '../../includes/footer.php'; ?>