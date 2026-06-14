<?php
// modules/assets/asset_transfer.php - Transfer Asset Between Locations
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $asset_id = intval($_POST['asset_id'] ?? 0);
    $new_location = $_POST['new_location'] ?? '';
    $transfer_date = $_POST['transfer_date'] ?? date('Y-m-d');
    $remarks = $_POST['remarks'] ?? '';

    if ($asset_id > 0 && !empty($new_location)) {
        // 1. Get the current location for audit purposes
        $stmt_old = $conn->prepare("SELECT location, asset_code FROM assets WHERE id = ?");
        $stmt_old->bind_param("i", $asset_id);
        $stmt_old->execute();
        $asset_data = $stmt_old->get_result()->fetch_assoc();
        $old_location = $asset_data['location'] ?? 'Unknown';
        $asset_code = $asset_data['asset_code'];

        // 2. Update the Asset Table
        $stmt = $conn->prepare("UPDATE assets SET location = ?, status = 'Active' WHERE id = ?");
        $stmt->bind_param("si", $new_location, $asset_id);
        
        if ($stmt->execute()) {
            // 3. Log the audit with specific "From -> To" details
            $log_desc = "Transferred $asset_code from [$old_location] to [$new_location]. Remarks: $remarks";
            if(function_exists('log_audit')) {
                log_audit($_SESSION['user_id'], $log_desc, 'assets', $asset_id);
            }
            $success = "Asset <strong>$asset_code</strong> successfully moved to <strong>$new_location</strong>.";
        } else {
            $error = "Update failed: " . $conn->error;
        }
    } else {
        $error = "Please select an asset and specify the new location.";
    }
}
?>

<?php include '../../includes/header.php'; ?>
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4 fw-bold text-dark"><i class="fas fa-shipping-fast me-2 text-primary"></i>Internal Asset Transfer</h2>

        <?php if ($error): ?><div class="alert alert-danger shadow-sm"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success shadow-sm"><?= $success ?></div><?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-muted small text-uppercase">Transfer Movement Form</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Select Asset to Move</label>
                            <select name="asset_id" class="form-select select2" required>
                                <option value="">-- Choose Asset --</option>
                                <?php
                                $assets = $conn->query("SELECT id, asset_code, asset_description, location FROM assets WHERE status = 'Active' ORDER BY asset_code ASC");
                                while ($a = $assets->fetch_assoc()) {
                                    echo "<option value='{$a['id']}'>[{$a['asset_code']}] {$a['asset_description']} — Current: " . ($a['location'] ?: 'Not Assigned') . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold">New Destination / Location</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-map-marker-alt"></i></span>
                                <input type="text" name="new_location" class="form-control" required placeholder="e.g. Laboratory - Level 2">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Transfer Date</label>
                            <input type="date" name="transfer_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-bold">Reason for Transfer / Remarks</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="e.g. Maintenance required, department relocation, etc."></textarea>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-5 fw-bold shadow-sm">
                            <i class="fas fa-exchange-alt me-2"></i>Execute Transfer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>