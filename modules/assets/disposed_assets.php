<?php
// modules/assets/disposed_assets.php - Archive of Disposed Assets
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Handle search query for the disposal archive
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-danger mb-0">
                    <i class="fas fa-trash-alt me-2"></i>Disposal Archive
                </h2>
                <p class="text-muted mb-0">Historical records of assets removed from the active registry.</p>
            </div>
            <div class="btn-group shadow-sm">
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-print me-2"></i>Print Report
                </button>
                <a href="asset_list.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-list me-2"></i>Active Registry
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form action="" method="GET">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0 shadow-none" 
                               placeholder="Search disposed code, description, or reason..." 
                               value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-danger px-4">Search Archive</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Code</th>
                                <th>Description</th>
                                <th>Category</th>
                                <th class="text-end">Original Cost (RWF)</th>
                                <th class="text-end text-danger">BV at Disposal</th>
                                <th class="text-center">Status</th>
                                <th class="text-center pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Build Query
                            $sql = "SELECT * FROM assets WHERE status = 'Disposed'";
                            if (!empty($search)) {
                                $sql .= " AND (asset_code LIKE '%$search%' OR asset_description LIKE '%$search%')";
                            }
                            $sql .= " ORDER BY created_at DESC";
                            
                            $result = $conn->query($sql);

                            if ($result && $result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>
                                        <td class='ps-4 fw-bold'>{$row['asset_code']}</td>
                                        <td>" . htmlspecialchars($row['asset_description']) . "</td>
                                        <td><span class='text-muted small'>{$row['asset_category']}</span></td>
                                        <td class='text-end font-monospace'>" . number_format($row['cost_value'], 2) . "</td>
                                        <td class='text-end text-danger fw-bold font-monospace'>" . number_format($row['current_book_value'], 2) . "</td>
                                        <td class='text-center'>
                                            <span class='badge bg-secondary-soft text-secondary border border-secondary px-3'>
                                                <i class='fas fa-archive me-1'></i> Disposed
                                            </span>
                                        </td>
                                        <td class='text-center pe-4'>
                                            <a href='view_asset.php?id={$row['id']}' class='btn btn-sm btn-outline-dark shadow-sm' title='View History'>
                                                <i class='fas fa-history'></i>
                                            </a>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr>
                                    <td colspan='7' class='text-center py-5'>
                                        <div class='text-muted'>
                                            <i class='fas fa-folder-open fa-3x mb-3'></i>
                                            <p class='mb-0'>No disposed assets found in the archive.</p>
                                        </div>
                                    </td>
                                </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php if($result->num_rows > 0): ?>
            <div class="card-footer bg-white border-0 py-3">
                <div class="row text-center text-md-start">
                    <div class="col-md-4">
                        <span class="text-muted small">Total Items in Archive:</span>
                        <span class="fw-bold"><?= $result->num_rows ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    /* Styling for the soft badge */
    .bg-secondary-soft {
        background-color: #f8f9fa;
        color: #6c757d;
    }
    @media print {
        .main-content { margin-left: 0 !important; padding: 0 !important; }
        .btn-group, form, .input-group { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
    }
</style>

<?php include '../../includes/footer.php'; ?>