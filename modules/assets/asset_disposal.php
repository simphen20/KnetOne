<?php
// modules/assets/asset_disposal.php - Disposal with Gain/Loss Calculation
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $asset_id = intval($_POST['asset_id'] ?? 0);
    $disposal_date = $_POST['disposal_date'] ?? date('Y-m-d');
    $disposal_value = floatval($_POST['disposal_value'] ?? 0);
    $reason = $_POST['reason'] ?? '';

    if ($asset_id > 0) {
        // 1. Fetch current book value to calculate Gain/Loss
        $stmt_val = $conn->prepare("SELECT asset_code, current_book_value FROM assets WHERE id = ?");
        $stmt_val->bind_param("i", $asset_id);
        $stmt_val->execute();
        $asset = $stmt_val->get_result()->fetch_assoc();

        if ($asset) {
            $book_value = $asset['current_book_value'];
            $gain_loss = $disposal_value - $book_value;
            $gl_text = ($gain_loss >= 0) ? "Gain: " : "Loss: ";

            $conn->begin_transaction();
            try {
                // 2. Update Asset Status
                $stmt = $conn->prepare("UPDATE assets SET status = 'Disposed', location = 'Disposed/Sold' WHERE id = ?");
                $stmt->bind_param("i", $asset_id);
                $stmt->execute();

                // 3. Log detailed audit including financial impact
                $audit_desc = "Asset [{$asset['asset_code']}] Disposed. Value: " . number_format($disposal_value, 2) . 
                             " RWF. $gl_text " . number_format(abs($gain_loss), 2) . " RWF. Reason: $reason";
                
                if(function_exists('log_audit')) {
                    log_audit($_SESSION['user_id'], $audit_desc, 'assets', $asset_id);
                }

                $conn->commit();
                $success = "Asset <strong>{$asset['asset_code']}</strong> disposed. " . $gl_text . " " . number_format(abs($gain_loss), 2) . " RWF recorded in audit.";
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Critical Error: " . $e->getMessage();
            }
        }
    } else {
        $error = "Please select a valid asset.";
    }
}
?>

<?php include '../../includes/header.php'; ?>
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4 text-danger fw-bold"><i class="fas fa-trash-alt me-2"></i>Fixed Asset Disposal</h2>

        <?php if ($error): ?><div class="alert alert-danger shadow-sm border-start border-4 border-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success shadow-sm border-start border-4 border-success"><?= $success ?></div><?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-muted small text-uppercase">Disposal / Retirement Form</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" onsubmit="return confirm('Are you sure? This action will retire the asset from the active registry.');">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Select Asset to Retire</label>
                            <select name="asset_id" class="form-select shadow-sm" required>
                                <option value="">-- Choose Asset --</option>
                                <?php
                                $assets = $conn->query("SELECT id, asset_code, asset_description, current_book_value FROM assets WHERE status = 'Active' ORDER BY asset_code ASC");
                                while ($a = $assets->fetch_assoc()) {
                                    echo "<option value='{$a['id']}'>[{$a['asset_code']}] {$a['asset_description']} — Current Book Value: " . number_format($a['current_book_value'], 2) . " RWF</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Disposal Date</label>
                            <input type="date" name="disposal_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Disposal / Sale Value (RWF)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-success">RW</span>
                                <input type="number" step="0.01" name="disposal_value" class="form-control" placeholder="0.00">
                            </div>
                            <small class="text-muted">Enter 0 if the asset was scrapped/destroyed.</small>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Reason for Disposal</label>
                            <textarea name="reason" class="form-control" rows="3" placeholder="e.g. End of useful life, beyond economic repair, sold to third party..."></textarea>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                        <button type="submit" class="btn btn-danger px-5 fw-bold shadow-sm">
                            <i class="fas fa-ban me-2"></i>Process Disposal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>