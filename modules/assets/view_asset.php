<?php
// modules/assets/view_asset.php - Detailed Asset View
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$asset_id = $_GET['id'] ?? null;

if (!$asset_id) {
    header("Location: asset_list.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH ASSET
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("SELECT * FROM assets WHERE id = ?");
$stmt->bind_param("i", $asset_id);
$stmt->execute();
$asset = $stmt->get_result()->fetch_assoc();

if (!$asset) {
    die("Asset not found.");
}

/*
|--------------------------------------------------------------------------
| QR CODE GENERATION
|--------------------------------------------------------------------------
| Unique identifier = Asset Code
*/
$assetCode = trim($asset['asset_code']);

/*
Large size for proper scanning
chs = size
chld = error correction + margin
*/
$qrUrl = "https://chart.googleapis.com/chart?cht=qr"
    . "&chs=400x400"
    . "&chld=H|2"
    . "&chl=" . urlencode($assetCode);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid py-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <a href="asset_list.php" class="btn btn-link text-decoration-none p-0 text-muted">
            <i class="fas fa-arrow-left me-2"></i> Back to Registry
        </a>

        <div>
            <button onclick="window.print()" class="btn btn-outline-dark me-2">
                <i class="fas fa-print me-2"></i> Print Card
            </button>

            <a href="edit_asset.php?id=<?= $asset['id'] ?>" class="btn btn-primary">
                <i class="fas fa-edit me-2"></i> Edit Asset
            </a>
        </div>
    </div>

    <div class="row">

        <!-- LEFT PANEL -->
        <div class="col-lg-4">

            <!-- IMAGE CARD -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">
                        <i class="fas fa-camera me-2"></i> Physical Appearance
                    </h6>
                </div>

                <div class="card-body text-center">
                    <?php if (!empty($asset['image_path']) && file_exists("../../uploads/assets/" . $asset['image_path'])): ?>
                        <img 
                            src="../../uploads/assets/<?= $asset['image_path'] ?>"
                            class="img-fluid rounded shadow-sm border"
                            alt="Asset Photo"
                        >
                    <?php else: ?>
                        <div class="bg-light rounded py-5 border">
                            <i class="fas fa-image fa-4x text-muted mb-3"></i>
                            <p class="text-muted small">No photo available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- QR CODE CARD -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 text-center">
                    <h6 class="mb-0 fw-bold">
                        <i class="fas fa-qrcode me-2"></i> Asset QR Code
                    </h6>
                </div>

                <div class="card-body text-center">

                    <div style="
                        background:#ffffff;
                        border:2px solid #ddd;
                        padding:20px;
                        display:inline-block;
                        border-radius:10px;
                    ">
                        <img 
                            src="<?= $qrUrl ?>"
                            alt="Asset QR Code"
                            style="width:280px;height:280px;"
                            onerror="this.onerror=null;this.src='https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=<?= urlencode($assetCode) ?>';"
                        >
                    </div>

                    <div class="mt-3">
                        <strong><?= htmlspecialchars($assetCode) ?></strong>
                    </div>

                    <small class="text-muted">
                        Scan to identify this asset
                    </small>
                </div>
            </div>

            <!-- FINANCIAL CARD -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted small text-uppercase fw-bold mb-3">
                        Financial Value
                    </h6>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Cost:</span>
                        <span class="fw-bold">
                            <?= number_format($asset['cost_value'], 2) ?> RWF
                        </span>
                    </div>

                    <div class="d-flex justify-content-between">
                        <span class="text-primary fw-bold">
                            Net Book Value:
                        </span>

                        <span class="text-primary fw-bold">
                            <?= number_format($asset['current_book_value'], 2) ?>
                        </span>
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT PANEL -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-primary text-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <?= htmlspecialchars($asset['asset_description']) ?>
                        </h5>

                        <span class="badge bg-white text-primary">
                            <?= $asset['status'] ?>
                        </span>
                    </div>
                </div>

                <div class="card-body">

                    <div class="row g-4">

                        <div class="col-md-6">
                            <label class="small text-muted d-block">
                                Asset Code
                            </label>
                            <div class="fw-bold border-bottom pb-2">
                                <?= $asset['asset_code'] ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="small text-muted d-block">
                                Current Custodian
                            </label>
                            <div class="fw-bold border-bottom pb-2 text-primary">
                                <?= htmlspecialchars($asset['custodian'] ?? 'Not Assigned') ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="small text-muted d-block">
                                Category
                            </label>
                            <div class="fw-bold border-bottom pb-2">
                                <?= $asset['asset_category'] ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="small text-muted d-block">
                                Location/Department
                            </label>
                            <div class="fw-bold border-bottom pb-2">
                                <?= $asset['location'] ?? 'N/A' ?>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label class="small text-muted d-block">
                                Notes
                            </label>
                            <div class="bg-light p-3 rounded border">
                                <?= nl2br(htmlspecialchars($asset['notes'] ?? 'None')) ?>
                            </div>
                        </div>

                    </div>

                </div>
            </div>
        </div>

    </div>
</div>
</div>

<style>
@media print {
    .no-print {
        display: none !important;
    }
}
</style>

<?php include '../../includes/footer.php'; ?>