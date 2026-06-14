<?php
// reports/asset_report.php - The Asset Report (Summary + Drill-Down)
require_once '../includes/auth.php';
require_once '../config/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

// Fetch Summary Data once to save queries
$summary = $conn->query("SELECT 
    COUNT(*) as total_count,
    SUM(cost_value) as total_cost,
    SUM(current_book_value) as total_nbv,
    SUM(CASE WHEN status = 'Disposed' THEN 1 ELSE 0 END) as disposed_count,
    SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active_count
    FROM assets")->fetch_assoc();
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-primary"><i class="fas fa-chart-pie me-2"></i>Fixed Asset Report</h2>
            <div class="btn-group shadow-sm">
                <button onclick="window.print()" class="btn btn-white border"><i class="fas fa-print me-2"></i>Print Report</button>
                <button class="btn btn-success"><i class="fas fa-file-excel me-2"></i>Export Excel</button>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm border-start border-primary border-5">
                    <div class="card-body">
                        <small class="text-muted fw-bold text-uppercase">Total Assets</small>
                        <h3 class="fw-bold mb-0"><?= number_format($summary['total_count']) ?></h3>
                        <small class="text-success fw-bold"><?= $summary['active_count'] ?> Active</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm border-start border-success border-5">
                    <div class="card-body">
                        <small class="text-muted fw-bold text-uppercase">Total Acquisition Cost</small>
                        <h3 class="fw-bold mb-0"><?= number_format($summary['total_cost'] ?? 0, 2) ?></h3>
                        <small class="text-muted">Original Value</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm border-start border-info border-5">
                    <div class="card-body">
                        <small class="text-muted fw-bold text-uppercase">Net Book Value (NBV)</small>
                        <h3 class="fw-bold mb-0 text-info"><?= number_format($summary['total_nbv'] ?? 0, 2) ?></h3>
                        <small class="text-muted">Current Balance Sheet Value</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm border-start border-danger border-5">
                    <div class="card-body">
                        <small class="text-muted fw-bold text-uppercase">Assets Disposed</small>
                        <h3 class="fw-bold mb-0 text-danger"><?= number_format($summary['disposed_count']) ?></h3>
                        <small class="text-muted">Removed from Registry</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="row align-items-center">
                    <div class="col">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Asset Drill-Down Registry</h6>
                    </div>
                    <div class="col-md-4">
                        <input type="text" id="assetSearch" class="form-control form-control-sm" placeholder="Search by Code or Description...">
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="assetTable">
                        <thead class="table-light">
                            <tr>
                                <th>Asset Code</th>
                                <th>Description</th>
                                <th>Category</th>
                                <th class="text-end">Cost (RWF)</th>
                                <th class="text-end">Accum. Dep.</th>
                                <th class="text-end text-primary">NBV</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = $conn->query("SELECT * FROM assets ORDER BY asset_code ASC");
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $status_bg = ($row['status'] == 'Active') ? 'bg-success' : 'bg-warning text-dark';
                                    echo "<tr>
                                        <td class='fw-bold'>{$row['asset_code']}</td>
                                        <td>{$row['asset_description']}</td>
                                        <td><span class='badge bg-light text-dark border'>{$row['asset_category']}</span></td>
                                        <td class='text-end font-monospace'>" . number_format($row['cost_value'], 2) . "</td>
                                        <td class='text-end font-monospace'>" . number_format($row['accumulated_depreciation'], 2) . "</td>
                                        <td class='text-end fw-bold text-primary font-monospace'>" . number_format($row['current_book_value'], 2) . "</td>
                                        <td class='text-center'><span class='badge $status_bg'>{$row['status']}</span></td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7' class='text-center py-5 text-muted'>No assets found in the database.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Simple real-time search filtering
document.getElementById('assetSearch').addEventListener('keyup', function() {
    let filter = this.value.toUpperCase();
    let rows = document.querySelector("#assetTable tbody").rows;
    
    for (let i = 0; i < rows.length; i++) {
        let code = rows[i].cells[0].textContent.toUpperCase();
        let desc = rows[i].cells[1].textContent.toUpperCase();
        if (code.indexOf(filter) > -1 || desc.indexOf(filter) > -1) {
            rows[i].style.display = "";
        } else {
            rows[i].style.display = "none";
        }      
    }
});
</script>

<?php include '../includes/footer.php'; ?>