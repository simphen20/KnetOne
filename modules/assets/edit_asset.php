<?php
// modules/assets/edit_asset.php - Fully synchronized with DB DESCRIBE
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$asset_id = $_GET['id'] ?? null;
if (!$asset_id) { header("Location: asset_list.php"); exit; }

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $description = $_POST['asset_description'];
    $category    = $_POST['asset_category'];
    $location    = $_POST['location'];
    $status      = $_POST['status']; // Must match ENUM: Active, Disposed, Transferred
    $notes       = $_POST['notes']; 
    $custodian   = $_POST['custodian'];

    // SQL precisely matches your column names
    $update_sql = "UPDATE assets SET asset_description=?, asset_category=?, location=?, status=?, custodian=? WHERE id=?";
    
    if ($stmt = $conn->prepare($update_sql)) {
        // "sssssi" -> 5 strings, 1 integer
        $stmt->bind_param("sssssi", $description, $category, $location, $status, $custodian, $asset_id);
        
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i>Update successful! <a href='view_asset.php?id=$asset_id' class='fw-bold'>View Detail</a></div>";
        } else {
            $message = "<div class='alert alert-danger'>Execution error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        $message = "<div class='alert alert-danger'>SQL Prepare Error: " . $conn->error . "</div>";
    }
}

// Fetch current data
$stmt_fetch = $conn->prepare("SELECT * FROM assets WHERE id = ?");
$stmt_fetch->bind_param("i", $asset_id);
$stmt_fetch->execute();
$asset = $stmt_fetch->get_result()->fetch_assoc();

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid py-4">
        <div class="mb-4">
            <a href="view_asset.php?id=<?= $asset_id ?>" class="btn btn-link text-decoration-none p-0 text-muted">
                <i class="fas fa-arrow-left me-2"></i> Back to Asset Detail
            </a>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <?= $message ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-edit me-2"></i>Edit Asset: <?= htmlspecialchars($asset['asset_code']) ?></h5>
                    </div>
                    <form action="" method="POST">
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label fw-bold small">Asset Description</label>
                                    <input type="text" name="asset_description" class="form-control" value="<?= htmlspecialchars($asset['asset_description']) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-primary">Custodian</label>
                                    <input type="text" name="custodian" class="form-control border-primary" value="<?= htmlspecialchars($asset['custodian'] ?? '') ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Category</label>
                                    <select name="asset_category" class="form-select">
                                        <option value="Medical Equipment" <?= $asset['asset_category'] == 'Medical Equipment' ? 'selected' : '' ?>>Medical Equipment</option>
                                        <option value="Office Furniture" <?= $asset['asset_category'] == 'Office Furniture' ? 'selected' : '' ?>>Office Furniture</option>
                                        <option value="IT Infrastructure" <?= $asset['asset_category'] == 'IT Infrastructure' ? 'selected' : '' ?>>IT Infrastructure</option>
                                        <option value="Motor Vehicles" <?= $asset['asset_category'] == 'Motor Vehicles' ? 'selected' : '' ?>>Motor Vehicles</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="Active" <?= $asset['status'] == 'Active' ? 'selected' : '' ?>>Active</option>
                                        <option value="Disposed" <?= $asset['status'] == 'Disposed' ? 'selected' : '' ?>>Disposed</option>
                                        <option value="Transferred" <?= $asset['status'] == 'Transferred' ? 'selected' : '' ?>>Transferred</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Location</label>
                                    <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($asset['location'] ?? '') ?>">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label fw-bold small">Technical Remarks (Notes)</label>
                                    <textarea name="notes" class="form-control" rows="4" placeholder="Enter specifications..."><?= htmlspecialchars($asset['notes'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white py-3 text-end">
                            <button type="submit" class="btn btn-primary px-4 shadow-sm"><i class="fas fa-save me-2"></i>Update Asset</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>