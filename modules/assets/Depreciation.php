<?php
// modules/assets/Depreciation.php - Manual Depreciation Tool
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Helper function to calculate monthly charge
if (!function_exists('calculate_depreciation')) {
    function calculate_depreciation($asset_id, $conn) {
        $stmt = $conn->prepare("SELECT cost_value, salvage_value, useful_life_years FROM assets WHERE id = ?");
        $stmt->bind_param("i", $asset_id);
        $stmt->execute();
        $asset = $stmt->get_result()->fetch_assoc();

        if (!$asset || $asset['useful_life_years'] <= 0) return 0;

        // Straight Line: (Cost - Salvage) / Total Months
        return ($asset['cost_value'] - ($asset['salvage_value'] ?? 0)) / ($asset['useful_life_years'] * 12);
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';

$asset_id = $_GET['asset_id'] ?? 0;
$message = "";

// POSTING LOGIC
if (isset($_POST['post_manual_dep'])) {
    $a_id = $_POST['asset_id'];
    $amt = (float)$_POST['dep_amount'];
    $today = date('Y-m-d');

    $conn->begin_transaction();
    try {
        // 1. Fetch current values for history tracking
        $res = $conn->query("SELECT accumulated_depreciation, current_book_value FROM assets WHERE id = $a_id");
        $current = $res->fetch_assoc();
        
        $new_accumulated = $current['accumulated_depreciation'] + $amt;
        $new_book_value = $current['current_book_value'] - $amt;

        // 2. Update Asset Master
        $stmt_upd = $conn->prepare("UPDATE assets SET accumulated_depreciation = ?, current_book_value = ? WHERE id = ?");
        $stmt_upd->bind_param("ddi", $new_accumulated, $new_book_value, $a_id);
        $stmt_upd->execute();

        // 3. Record in History (Using your exact table structure)
        $stmt_hist = $conn->prepare("INSERT INTO asset_depreciation_history 
            (asset_id, depreciation_date, depreciation_amount, accumulated_after, book_value_after) 
            VALUES (?, ?, ?, ?, ?)");
        $stmt_hist->bind_param("isddd", $a_id, $today, $amt, $new_accumulated, $new_book_value);
        $stmt_hist->execute();

        $conn->commit();
        $message = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i>Depreciation posted to GL 50049 and Asset Registry updated.</div>";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "<div class='alert alert-danger shadow-sm'>Error: " . $e->getMessage() . "</div>";
    }
}

// Fetch Asset for Display
$asset = null;
$dep_amount = 0;
if ($asset_id > 0) {
    $stmt_fetch = $conn->prepare("SELECT * FROM assets WHERE id = ?");
    $stmt_fetch->bind_param("i", $asset_id);
    $stmt_fetch->execute();
    $asset = $stmt_fetch->get_result()->fetch_assoc();
    if ($asset) {
        $dep_amount = calculate_depreciation($asset_id, $conn);
    }
}
?>

<div class="main-content">
    <div class="container-fluid py-4">
        <h2 class="fw-bold mb-4"><i class="fas fa-calculator me-2 text-warning"></i>Depreciation Posting</h2>
        
        <?= $message ?>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 fw-bold">Select Asset</div>
                    <div class="card-body">
                        <form method="GET">
                            <select name="asset_id" class="form-select mb-3" onchange="this.form.submit()">
                                <option value="">-- Choose Asset --</option>
                                <?php
                                $list = $conn->query("SELECT id, asset_code, asset_description FROM assets WHERE status = 'Active'");
                                while($row = $list->fetch_assoc()){
                                    $sel = ($asset_id == $row['id']) ? 'selected' : '';
                                    echo "<option value='{$row['id']}' $sel>[{$row['asset_code']}] {$row['asset_description']}</option>";
                                }
                                ?>
                            </select>
                        </form>
                        
                        <div class="p-3 bg-light rounded small border">
                            <h6 class="fw-bold text-uppercase mb-2" style="font-size: 0.75rem;">GL Posting Preview</h6>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Debit (50049):</span>
                                <span class="fw-bold">Depreciation Expense</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Credit:</span>
                                <span class="fw-bold"><?= $asset['account_name'] ?? 'Accumulated Dep.' ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <?php if ($asset): ?>
                <div class="card border-0 shadow-sm border-start border-warning border-5 mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted text-uppercase fw-bold">Monthly Charge (RWF)</small>
                                <h2 class="fw-bold mb-0 text-dark"><?= number_format($dep_amount, 2) ?></h2>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="asset_id" value="<?= $asset['id'] ?>">
                                <input type="hidden" name="dep_amount" value="<?= $dep_amount ?>">
                                <button type="submit" name="post_manual_dep" class="btn btn-warning fw-bold shadow-sm">
                                    Post Depreciation
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 fw-bold">Posting History</div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-3">Date</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">Book Value After</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $hist_res = $conn->query("SELECT * FROM asset_depreciation_history WHERE asset_id = $asset_id ORDER BY depreciation_date DESC LIMIT 10");
                                if ($hist_res && $hist_res->num_rows > 0) {
                                    while ($h = $hist_res->fetch_assoc()) {
                                        echo "<tr>
                                            <td class='ps-3'>" . date('d M Y', strtotime($h['depreciation_date'])) . "</td>
                                            <td class='text-end fw-bold'>" . number_format($h['depreciation_amount'], 2) . "</td>
                                            <td class='text-end text-muted'>" . number_format($h['book_value_after'], 2) . "</td>
                                        </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='3' class='text-center py-4 text-muted'>No previous entries found.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>