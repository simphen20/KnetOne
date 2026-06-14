<?php
// reports/asset_report.php - Fixed Asset Movement Report
require_once '../includes/auth.php';
require_once '../config/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

// 1. Get Date Range Filters
$start_period = $_GET['start_period'] ?? date('Y-01'); 
$end_period = $_GET['end_period'] ?? date('Y-m');     
$view_mode = $_GET['view_mode'] ?? 'detailed'; 

/** * 2. Summary Logic 
 * Total value of ALL active assets plus the depreciation specific to the range
 */
$summary_sql = "SELECT 
    COUNT(a.id) as total_assets,
    SUM(a.cost_value) as total_cost,
    SUM(COALESCE(h.depr_range_sum, 0)) as period_depreciation,
    SUM(a.accumulated_depreciation) as total_accum_dep
FROM assets a
LEFT JOIN (
    SELECT asset_id, SUM(depreciation_amount) as depr_range_sum 
    FROM asset_depreciation_history 
    WHERE DATE_FORMAT(depreciation_date, '%Y-%m') BETWEEN '$start_period' AND '$end_period'
    GROUP BY asset_id
) h ON a.id = h.asset_id
WHERE a.status = 'Active'";

$summary = $conn->query($summary_sql)->fetch_assoc();

/** * 3. Data Query
 * We select from assets first to ensure every asset is listed.
 */
if ($view_mode === 'category') {
    // Grouped by Category
    $assets_sql = "SELECT 
        a.asset_category,
        '---' as asset_code,
        'All Assets in Category' as asset_description,
        'Multiple' as depreciation_method,
        SUM(a.cost_value) as cost_value,
        SUM(a.accumulated_depreciation) as accumulated_depreciation,
        SUM(COALESCE(h.depr_range_sum, 0)) as current_period_depr
    FROM assets a
    LEFT JOIN (
        SELECT asset_id, SUM(depreciation_amount) as depr_range_sum 
        FROM asset_depreciation_history 
        WHERE DATE_FORMAT(depreciation_date, '%Y-%m') BETWEEN '$start_period' AND '$end_period'
        GROUP BY asset_id
    ) h ON a.id = h.asset_id
    WHERE a.status = 'Active'
    GROUP BY a.asset_category
    ORDER BY a.asset_category ASC";
} else {
    // Detailed View - Show every single asset
    $assets_sql = "SELECT 
        a.asset_category,
        a.asset_code,
        a.asset_description,
        a.depreciation_method,
        a.cost_value,
        a.accumulated_depreciation,
        COALESCE(h.depr_range_sum, 0) as current_period_depr
    FROM assets a
    LEFT JOIN (
        SELECT asset_id, SUM(depreciation_amount) as depr_range_sum 
        FROM asset_depreciation_history 
        WHERE DATE_FORMAT(depreciation_date, '%Y-%m') BETWEEN '$start_period' AND '$end_period'
        GROUP BY asset_id
    ) h ON a.id = h.asset_id
    WHERE a.status = 'Active'
    ORDER BY a.asset_category ASC, a.asset_code ASC";
}

$result = $conn->query($assets_sql);
?>

<style>
    /* 20% Font Scale Reduction */
    .table-asset-compact {
        font-size: 0.8rem !important;
        width: 100%;
    }
    
    /* 50% Row Height Reduction */
    .table-asset-compact th, 
    .table-asset-compact td {
        padding: 4px 12px !important;
        line-height: 1.2 !important;
        vertical-align: middle !important;
    }
    
    .font-monospace { 
        font-family: 'Courier New', monospace; 
        font-size: 0.75rem !important; 
    }
    
    .badge-compact {
        font-size: 0.7rem !important;
        padding: 2px 6px !important;
        font-weight: 500;
    }

    @media print {
        .no-print, .sidebar, .navbar { display: none !important; }
        .main-content { margin: 0; padding: 0; }
        .table { font-size: 10pt; }
        .card { border: none !important; box-shadow: none !important; }
    }
</style>

<div class="main-content">
    <div class="container-fluid pt-2 pb-4">
        <div class="card shadow-sm border-0 mb-3 no-print">
            <div class="card-body p-2">
                <form method="GET" class="row g-2 align-items-end mb-0">
                    <div class="col-md-2">
                        <label class="small fw-bold text-muted style-label" style="font-size: 0.72rem; margin-bottom: 2px; display:block;">Display Type</label>
                        <select name="view_mode" class="form-select form-select-sm border-primary" style="height: 28px; font-size: 0.75rem; padding-top:2px; padding-bottom:2px;">
                            <option value="detailed" <?= $view_mode == 'detailed' ? 'selected' : '' ?>>Detailed List</option>
                            <option value="category" <?= $view_mode == 'category' ? 'selected' : '' ?>>Category Summary</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold text-muted style-label" style="font-size: 0.72rem; margin-bottom: 2px; display:block;">Start Period</label>
                        <input type="month" name="start_period" class="form-control form-control-sm" style="height: 28px; font-size: 0.75rem;" value="<?= $start_period ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold text-muted style-label" style="font-size: 0.72rem; margin-bottom: 2px; display:block;">End Period</label>
                        <input type="month" name="end_period" class="form-control form-control-sm" style="height: 28px; font-size: 0.75rem;" value="<?= $end_period ?>">
                    </div>
                    <div class="col-md-4">
                        <div class="btn-group w-100">
                            <button type="submit" class="btn btn-sm btn-primary" style="height: 28px; font-size: 0.75rem;"><i class="fas fa-search me-2"></i>Filter</button>
                            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary" style="height: 28px; font-size: 0.75rem;"><i class="fas fa-print"></i></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-2 mb-3 text-center no-print">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-2">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">Total Assets</small>
                    <h5 class="fw-bold mb-0" style="font-size: 1.1rem;"><?= number_format($summary['total_assets']) ?></h5>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-2">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">Total Cost (RWF)</small>
                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.1rem;"><?= number_format($summary['total_cost'], 0) ?></h5>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-2 border-bottom border-warning border-3">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">Depr. in Period</small>
                    <h5 class="fw-bold mb-0 text-warning" style="font-size: 1.1rem;"><?= number_format($summary['period_depreciation'], 0) ?></h5>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm p-2 border-bottom border-primary border-3">
                    <small class="text-muted d-block" style="font-size: 0.72rem;">Closing NBV</small>
                    <h5 class="fw-bold mb-0 text-primary" style="font-size: 1.1rem;"><?= number_format($summary['total_cost'] - $summary['total_accum_dep'], 0) ?></h5>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0 table-asset-compact" id="assetTable">
                    <thead class="table-dark text-white">
                        <tr>
                            <th class="ps-4">Category</th>
                            <?php if($view_mode == 'detailed'): ?>
                                <th>Asset Detail</th>
                            <?php endif; ?>
                            <th class="text-end">Cost</th>
                            <th class="text-end">Opening NBV</th>
                            <th class="text-end text-warning">Period Depr.</th>
                            <th class="text-end">Accum. Depr.</th>
                            <th class="text-end pe-4">Closing NBV</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): 
                                $opening_accum = $row['accumulated_depreciation'] - $row['current_period_depr'];
                                $opening_nbv = $row['cost_value'] - $opening_accum;
                                $closing_nbv = $row['cost_value'] - $row['accumulated_depreciation'];
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-light text-dark border badge-compact"><?= htmlspecialchars($row['asset_category']) ?></span>
                                    </td>
                                    <?php if($view_mode == 'detailed'): ?>
                                        <td>
                                            <div class="fw-bold mb-0 text-dark" style="font-size: 0.78rem;"><?= htmlspecialchars($row['asset_description']) ?></div>
                                            <small class="text-muted font-monospace" style="font-size: 0.68rem !important;"><?= $row['asset_code'] ?> | <?= $row['depreciation_method'] ?></small>
                                        </td>
                                    <?php endif; ?>
                                    <td class="text-end font-monospace text-dark"><?= number_format($row['cost_value'], 0) ?></td>
                                    <td class="text-end font-monospace"><?= number_format($opening_nbv, 0) ?></td>
                                    <td class="text-end font-monospace fw-bold text-danger"><?= number_format($row['current_period_depr'], 0) ?></td>
                                    <td class="text-end font-monospace text-muted"><?= number_format($row['accumulated_depreciation'], 0) ?></td>
                                    <td class="text-end font-monospace fw-bold text-primary pe-4"><?= number_format($closing_nbv, 0) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="<?= ($view_mode == 'detailed' ? 7 : 6) ?>" class="text-center py-4 text-muted">No assets found in the selected criteria.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="bg-light fw-bold table-light border-top">
                        <tr>
                            <td colspan="<?= ($view_mode == 'detailed' ? 2 : 1) ?>" class="ps-4 text-dark">TOTALS</td>
                            <td class="text-end font-monospace text-dark"><?= number_format($summary['total_cost'], 0) ?></td>
                            <td class="text-end font-monospace text-muted">---</td>
                            <td class="text-end font-monospace text-danger"><?= number_format($summary['period_depreciation'], 0) ?></td>
                            <td class="text-end font-monospace text-muted"><?= number_format($summary['total_accum_dep'], 0) ?></td>
                            <td class="text-end font-monospace text-primary pe-4"><?= number_format($summary['total_cost'] - $summary['total_accum_dep'], 0) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>