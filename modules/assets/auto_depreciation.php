<?php
/**
 * auto_depreciation.php - Multi-Method UI
 */
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// 1. Handle AJAX updates for real-time setting changes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_asset_settings'])) {
    $id = intval($_POST['asset_id']);
    $method = $_POST['method'];
    $rate = floatval($_POST['rate']);
    
    $stmt = $conn->prepare("UPDATE assets SET depreciation_method = ?, depreciation_rate_percent = ? WHERE id = ?");
    $stmt->bind_param("sdi", $method, $rate, $id);
    if ($stmt->execute()) {
        exit(json_encode(['status' => 'success']));
    } else {
        http_response_code(500);
        exit(json_encode(['status' => 'error']));
    }
}

$period = $_GET['period'] ?? date('Y-m');
$display_month = date('F Y', strtotime($period . "-01"));
$reference = "DEP-AUTO-" . date('Ym', strtotime($period));

// Check if already posted
$stmt_check = $conn->prepare("SELECT id FROM journal_entries WHERE reference = ? LIMIT 1");
$stmt_check->bind_param("s", $reference);
$stmt_check->execute();
$is_posted = $stmt_check->get_result()->num_rows > 0;

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid py-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="fw-bold text-primary mb-0">Asset Depreciation Processor</h3>
                    <p class="text-muted mb-0">Method: Mixed (Straight Line / Reducing Balance / Exempt)</p>
                </div>
                <div class="d-flex gap-3">
                    <form class="d-flex gap-2">
                        <input type="month" name="period" class="form-control" value="<?= $period ?>">
                        <button type="submit" class="btn btn-outline-primary">View</button>
                    </form>
                    <a href="../../processes/process_depreciation.php?period=<?= $period ?>" 
                       onclick="return confirm('Update General Ledger and Asset Balances?')"
                       class="btn <?= $is_posted ? 'btn-warning' : 'btn-success' ?> px-4">
                        <i class="fas fa-file-invoice"></i> <?= $is_posted ? 'Re-Post Entry' : 'Post to Ledger' ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Asset Description</th>
                            <th>Depreciation Method</th>
                            <th class="text-center">Rate (%) / Life (Yrs)</th>
                            <th class="text-end">Book Value</th>
                            <th class="text-end text-primary">Monthly Depreciation</th>
                            <th class="text-end pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grand_total = 0;
                        $res = $conn->query("SELECT * FROM assets WHERE status = 'Active'");
                        while($row = $res->fetch_assoc()): 
                            $monthly = 0;
                            $method = $row['depreciation_method'];
                            $bv = (float)$row['cost_value'] - (float)$row['accumulated_depreciation'];

                            // Calculate preview based on method
                            if ($method === 'Exempt') {
                                $monthly = 0;
                            } elseif ($method === 'Reducing Balance') {
                                $monthly = ($bv * ((float)$row['depreciation_rate_percent'] / 100)) / 12;
                            } else { // Straight Line
                                $life = (float)$row['useful_life_years'];
                                if ($life > 0) {
                                    $monthly = ((float)$row['cost_value'] - (float)$row['salvage_value']) / ($life * 12);
                                }
                            }
                            $monthly = round($monthly, 2);
                            $grand_total += $monthly;
                        ?>
                        <tr data-asset-id="<?= $row['id'] ?>">
                            <td class="ps-4">
                                <span class="fw-bold d-block"><?= htmlspecialchars($row['asset_description']) ?></span>
                                <small class="text-muted"><?= $row['asset_code'] ?></small>
                            </td>
                            <td>
                                <select class="form-select form-select-sm method-selector" style="width: 160px;">
                                    <option value="Straight Line" <?= $method == 'Straight Line' ? 'selected' : '' ?>>Straight Line</option>
                                    <option value="Reducing Balance" <?= $method == 'Reducing Balance' ? 'selected' : '' ?>>Reducing Balance</option>
                                    <option value="Exempt" <?= $method == 'Exempt' ? 'selected' : '' ?>>Exempt</option>
                                </select>
                            </td>
                            <td class="text-center">
                                <?php if($method == 'Reducing Balance'): ?>
                                    <div class="input-group input-group-sm m-auto" style="width: 80px;">
                                        <input type="number" class="form-control rate-input" value="<?= $row['depreciation_rate_percent'] ?>">
                                        <span class="input-group-text">%</span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted"><?= $row['useful_life_years'] ?> Yrs</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><?= number_format($bv, 2) ?></td>
                            <td class="text-end fw-bold text-primary"><?= number_format($monthly, 2) ?></td>
                            <td class="text-end pe-4">
                                <?php if($method == 'Exempt'): ?>
                                    <span class="badge bg-secondary">No Charge</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark">Active</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot class="table-dark fw-bold">
                        <tr>
                            <td colspan="4" class="text-end ps-4">ESTIMATED TOTAL FOR <?= strtoupper(date('M Y', strtotime($period))) ?></td>
                            <td class="text-end text-warning"><?= number_format($grand_total, 2) ?></td>
                            <td class="pe-4 text-end">RWF</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Logic to handle setting changes via AJAX without refreshing the whole page
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('method-selector') || e.target.classList.contains('rate-input')) {
        const row = e.target.closest('tr');
        const assetId = row.dataset.assetId;
        const method = row.querySelector('.method-selector').value;
        const rate = row.querySelector('.rate-input') ? row.querySelector('.rate-input').value : 0;

        const formData = new FormData();
        formData.append('update_asset_settings', '1');
        formData.append('asset_id', assetId);
        formData.append('method', method);
        formData.append('rate', rate);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Refresh to update the math in the table
                location.reload(); 
            }
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>