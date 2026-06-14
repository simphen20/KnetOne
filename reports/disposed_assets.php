<?php
// reports/disposed_assets.php - Archive of retired or sold assets
require_once '../includes/auth.php';
require_once '../config/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-danger">
                <i class="fas fa-archive me-2"></i>Disposed Assets Registry
            </h2>
            <div class="btn-group">
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm shadow-sm">
                    <i class="fas fa-print me-1"></i> Print Disposal Log
                </button>
            </div>
        </div>

        <div class="alert alert-light border-start border-danger border-4 shadow-sm mb-4">
            <i class="fas fa-info-circle text-danger me-2"></i>
            <strong>Compliance Note:</strong> This registry contains assets that have been formally retired from the balance sheet. These items are excluded from active depreciation runs.
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-muted text-uppercase" style="letter-spacing: 1px;">
                    Historical Disposal Records
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Asset Code</th>
                                <th>Description</th>
                                <th>Category</th>
                                <th class="text-end">Original Cost (RWF)</th>
                                <th class="text-end text-muted">NBV at Disposal</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Fetching assets marked as 'Disposed'
                            $query = "SELECT * FROM assets WHERE status = 'Disposed' ORDER BY id DESC";
                            $result = $conn->query($query);

                            if ($result && $result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>
                                        <td class='fw-bold ps-4 text-dark'>{$row['asset_code']}</td>
                                        <td>{$row['asset_description']}</td>
                                        <td><span class='badge bg-light text-dark border'>{$row['asset_category']}</span></td>
                                        <td class='text-end font-monospace'>" . number_format($row['cost_value'], 2) . "</td>
                                        <td class='text-end font-monospace text-muted'>" . number_format($row['current_book_value'], 2) . "</td>
                                        <td class='text-center'>
                                            <span class='badge bg-secondary px-3'>RETIRED</span>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr>
                                    <td colspan='6' class='text-center py-5 text-muted italic'>
                                        <i class='fas fa-folder-open d-block mb-2' style='font-size: 2rem;'></i>
                                        No disposal records found in the system.
                                    </td>
                                </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white border-0 text-center py-3">
                <p class="small text-muted mb-0">End of Disposal Report — Generated on <?= date('d M Y') ?></p>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>