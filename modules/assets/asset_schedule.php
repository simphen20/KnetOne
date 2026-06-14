<?php
// modules/assets/asset_schedule.php

require_once __DIR__ . '/../../includes/auth.php'; 
require_once __DIR__ . '/../../config/db.php'; 

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Helper
if (!function_exists('calculate_depreciation')) {
    function calculate_depreciation($asset_id, $conn) {
        $stmt = $conn->prepare("SELECT cost_value, salvage_value, useful_life_years FROM assets WHERE id = ?");
        $stmt->bind_param("i", $asset_id);
        $stmt->execute();
        $asset = $stmt->get_result()->fetch_assoc();

        if (!$asset || $asset['useful_life_years'] <= 0) return 0;

        return ($asset['cost_value'] - ($asset['salvage_value'] ?? 0))
            / ($asset['useful_life_years'] * 12);
    }
}

include __DIR__ . '/../../includes/header.php'; 
include __DIR__ . '/../../includes/sidebar.php';

$selected_period = $_GET['period'] ?? date('Y-m');
?>

<div class="main-content bg-light p-4"> 
    <div class="container-fluid"> 

        <div class="d-flex justify-content-between align-items-center mb-4 no-print"> 
            <div>
                <h2 class="text-primary fw-bold mb-0">
                    <i class="fas fa-calendar-check me-2"></i> Asset Depreciation Schedule
                </h2> 
                <p class="text-muted small">Reporting Range: GL 11100 - 11899 | IFRS Standards</p>
            </div>

            <div class="btn-group shadow-sm"> 
                <button onclick="window.print()" class="btn btn-white border"> 
                    <i class="fas fa-print me-1 text-secondary"></i> Print 
                </button> 
                <button class="btn btn-success border" onclick="exportTableToExcel()">
                    <i class="fas fa-file-excel me-1"></i> Excel
                </button>
            </div> 
        </div> 

        <div class="card border-0 shadow-sm mb-4 no-print"> 
            <div class="card-body"> 
                <div class="row align-items-end g-3"> 

                    <div class="col-md-4"> 
                        <label class="form-label small fw-bold text-uppercase text-muted">Reporting Month</label> 
                        <input type="month" id="report_period" class="form-control" value="<?= htmlspecialchars($selected_period) ?>"> 
                    </div> 

                    <div class="col-md-3"> 
                        <button class="btn btn-primary w-100 fw-bold" onclick="generateSchedule()"> 
                            <i class="fas fa-sync-alt me-2"></i> Update 
                        </button> 
                    </div> 

                </div> 
            </div> 
        </div> 

        <div class="card shadow-sm border-0"> 
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-bold">
                    Asset Valuation - <?= date('F Y', strtotime($selected_period)) ?>
                </h6>
            </div>

            <div class="table-responsive"> 
                <table class="table table-hover mb-0" id="depreciationTable"> 
                    <thead class="table-dark"> 
                        <tr> 
                            <th>GL Code</th> 
                            <th>Description</th> 
                            <th class="text-end">Cost</th> 
                            <th class="text-end">Accum. Depr.</th> 
                            <th class="text-end">NBV</th> 
                            <th class="text-end">This Period</th> 
                        </tr> 
                    </thead> 

                    <tbody id="schedule-body"></tbody> 

                    <tfoot id="schedule-footer"></tfoot>
                </table> 
            </div> 
        </div> 

    </div>
</div>

<script>
function generateSchedule() {
    const period = document.getElementById('report_period').value;

    fetch('auto_depreciation.php?period=' + encodeURIComponent(period))
        .then(res => res.text())
        .then(html => {
            document.getElementById('schedule-body').innerHTML = html;
        })
        .catch(err => {
            document.getElementById('schedule-body').innerHTML =
                '<tr><td colspan="6" class="text-danger text-center">Error loading data</td></tr>';
        });
}

function exportTableToExcel() {
    const table = document.getElementById("depreciationTable");
    const blob = new Blob([table.outerHTML], {
        type: "application/vnd.ms-excel"
    });

    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "asset_schedule.xls";
    a.click();
}

document.addEventListener('DOMContentLoaded', generateSchedule);
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>