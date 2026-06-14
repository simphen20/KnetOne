<?php
// modules/assets/asset_list.php - Registry with Search and Lifecycle Actions
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Handle search query
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid py-4">
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h2 class="fw-bold text-primary mb-0">
                    <i class="fas fa-boxes me-2"></i>Asset Registry
                </h2>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <a href="assets.php" class="btn btn-primary shadow-sm">
                    <i class="fas fa-plus me-2"></i>Add New Asset
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form action="" method="GET" class="row g-2">
                    <div class="col-md-10">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <input type="text" name="search" class="form-control border-start-0" 
                                   placeholder="Search by Asset Code, Description, or Custodian..." 
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-dark w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-4">Asset Code</th>
                                <th>Description</th>
                                <th>Custodian</th>
                                <th>Category</th>
                                <th class="text-end">Cost (RWF)</th>
                                <th class="text-end text-primary">Book Value</th>
                                <th class="text-center">Status</th>
                                <th class="text-center pe-4">Lifecycle Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Build Query based on search
                            $sql = "SELECT * FROM assets";
                            if (!empty($search)) {
                                $sql .= " WHERE asset_code LIKE '%$search%' 
                                          OR asset_description LIKE '%$search%' 
                                          OR custodian LIKE '%$search%'";
                            }
                            $sql .= " ORDER BY created_at DESC";
                            
                            $result = $conn->query($sql);

                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    // Status Badge Logic
                                    $status_map = [
                                        'Active' => 'bg-success',
                                        'Disposed' => 'bg-danger',
                                        'Transferred' => 'bg-info text-dark'
                                    ];
                                    $badge_color = $status_map[$row['status']] ?? 'bg-secondary';
                                    
                                    $custodian = !empty($row['custodian']) ? htmlspecialchars($row['custodian']) : '<span class="text-muted small italic">Unassigned</span>';
                                    
                                    echo "<tr>
                                        <td class='ps-4 fw-bold text-dark'>{$row['asset_code']}</td>
                                        <td>" . htmlspecialchars($row['asset_description']) . "</td>
                                        <td>$custodian</td>
                                        <td><span class='small'>{$row['asset_category']}</span></td>
                                        <td class='text-end font-monospace'>" . number_format($row['cost_value'], 2) . "</td>
                                        <td class='text-end fw-bold text-primary font-monospace'>" . number_format($row['current_book_value'], 2) . "</td>
                                        <td class='text-center'><span class='badge $badge_color'>{$row['status']}</span></td>
                                        <td class='text-center pe-4'>
                                            <div class='btn-group btn-group-sm shadow-sm'>
                                                <a href='view_asset.php?id={$row['id']}' class='btn btn-white border' title='View Detail'>
                                                    <i class='fas fa-eye text-primary'></i>
                                                </a>
                                                <a href='asset_transfer.php?id={$row['id']}' class='btn btn-white border' title='Transfer Asset'>
                                                    <i class='fas fa-exchange-alt text-info'></i>
                                                </a>
                                                <a href='asset_disposal.php?id={$row['id']}' class='btn btn-white border' title='Dispose Asset'>
                                                    <i class='fas fa-trash-alt text-danger'></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='8' class='text-center text-muted py-5'>
                                        <i class='fas fa-search-minus fa-3x mb-3 d-block'></i>
                                        No assets found matching your criteria.
                                      </td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>