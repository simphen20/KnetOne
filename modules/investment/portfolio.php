<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// --- Logic: Handle New Asset Submission ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_asset'])) {
    $name = mysqli_real_escape_string($conn, $_POST['asset_name']);
    $type = mysqli_real_escape_string($conn, $_POST['asset_type']);
    $principal = floatval($_POST['principal']);
    $maturity = mysqli_real_escape_string($conn, $_POST['maturity_date']);
    $rate = floatval($_POST['interest_rate']);

    $sql = "INSERT INTO inv_assets (asset_name, asset_type, principal_amount, maturity_date, interest_rate) 
            VALUES ('$name', '$type', $principal, '$maturity', $rate)";
    
    if ($conn->query($sql)) {
        header("Location: portfolio.php?msg=added");
        exit();
    }
}

// --- Logic: Fetch Portfolio Stats ---
$stats = $conn->query("SELECT SUM(principal_amount) as total_val, AVG(interest_rate) as avg_rate FROM inv_assets WHERE status='Active'")->fetch_assoc();
$total_value = $stats['total_val'] ?? 0;
$average_roi = $stats['avg_rate'] ?? 0;

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content p-4">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0"><i class="fas fa-chart-line text-success me-2"></i>Investment Portfolio</h3>
            <button class="btn btn-dark shadow-sm px-4" data-bs-toggle="modal" data-bs-target="#assetModal">
                <i class="fas fa-plus me-2"></i>Add New Asset
            </button>
        </div>
        
        <div class="row g-3 mb-4 text-white">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-dark p-4">
                    <small class="opacity-75 text-uppercase fw-bold" style="font-size: 0.7rem;">Total Asset Value</small>
                    <h2 class="fw-bold mb-0">$<?= number_format($total_value, 2) ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-success p-4">
                    <small class="opacity-75 text-uppercase fw-bold" style="font-size: 0.7rem;">Weighted Avg. Yield</small>
                    <h2 class="fw-bold mb-0">+<?= number_format($average_roi, 1) ?>%</h2>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-dark">Active Investments Registry</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th class="ps-4">Asset Name</th>
                                <th>Type</th>
                                <th>Principal</th>
                                <th>Maturity</th>
                                <th>Current Yield</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $result = $conn->query("SELECT * FROM inv_assets ORDER BY created_at DESC");
                            if ($result->num_rows > 0):
                                while($row = $result->fetch_assoc()):
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= $row['asset_name'] ?></td>
                                <td><span class="badge bg-info-subtle text-info border border-info-subtle px-3"><?= $row['asset_type'] ?></span></td>
                                <td class="fw-bold">$<?= number_format($row['principal_amount'], 2) ?></td>
                                <td><?= date('M d, Y', strtotime($row['maturity_date'])) ?></td>
                                <td class="text-success fw-bold"><?= $row['interest_rate'] ?>%</td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-light border"><i class="fas fa-ellipsis-h text-muted"></i></button>
                                </td>
                            </tr>
                            <?php 
                                endwhile; 
                            else:
                            ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-folder-open fa-3x mb-3 opacity-25"></i>
                                    <p>No active investments found. Click "Add New Asset" to begin.</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="assetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow-lg" method="POST">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Register Investment Asset</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Asset Name / Reference</label>
                    <input type="text" name="asset_name" class="form-control" placeholder="e.g. 10-Year Treasury Bond" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-bold">Asset Category</label>
                        <select name="asset_type" class="form-select">
                            <option>Fixed Income</option>
                            <option>Equity</option>
                            <option>Real Estate</option>
                            <option>Mutual Funds</option>
                            <option>Cash Equivalent</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-bold">Principal Amount ($)</label>
                        <input type="number" step="0.01" name="principal" class="form-control" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-bold">Maturity Date</label>
                        <input type="date" name="maturity_date" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-bold">Interest Rate (%)</label>
                        <input type="number" step="0.1" name="interest_rate" class="form-control" placeholder="0.0">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_asset" class="btn btn-dark px-4 fw-bold">Save Investment</button>
            </div>
        </form>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>