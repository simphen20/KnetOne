<?php
/**
 * modules/inventory/stock_issued_list.php 
 * Comprehensive Ledger of all Stock Outflows (SIN History)
 */
require_once '../../includes/auth.php';
require_once '../../config/db.php';

// Handle Deletion/Reversal if necessary (Optional - adds safety)
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    // Logic to reverse stock would go here
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="text-primary fw-bold mb-0">
                    <i class="fas fa-list-ul me-2"></i>Issued Stock Ledger
                </h3>
                <p class="text-muted small mb-0">Historical record of all Stock Issue Notes (SIN)</p>
            </div>
            <div>
                <a href="stock_issue_note.php" class="btn btn-primary shadow-sm">
                    <i class="fas fa-plus-circle me-2"></i>New Stock Issue
                </a>
            </div>
        </div>

        <div class="row mb-4">
            <?php
            $stats = $conn->query("SELECT 
                COUNT(*) as total_issues, 
                SUM(quantity * unit_cost) as total_value 
                FROM stock_movements WHERE movement_type = 'Issue'")->fetch_assoc();
            ?>
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm bg-white p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-light-primary text-primary me-3">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-0 small uppercase fw-bold">Total Issues</h6>
                            <h4 class="fw-bold mb-0"><?= number_format($stats['total_issues']) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm bg-white p-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-light-success text-success me-3">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div>
                            <h6 class="text-muted mb-0 small uppercase fw-bold">Total Value (RWF)</h6>
                            <h4 class="fw-bold mb-0"><?= number_format($stats['total_value'], 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted small">
                            <tr>
                                <th class="ps-4 py-3">DATE</th>
                                <th>REFERENCE</th>
                                <th>ITEM DESCRIPTION</th>
                                <th class="text-center">QTY</th>
                                <th class="text-end">UNIT COST</th>
                                <th class="text-end">TOTAL (RWF)</th>
                                <th>RECIPIENT / DEPT</th>
                                <th class="text-center pe-4">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT sm.*, ii.item_name, ii.item_code, u.full_name as issuer 
                                      FROM stock_movements sm
                                      JOIN inventory_items ii ON sm.item_id = ii.id
                                      LEFT JOIN users u ON sm.created_by = u.id
                                      WHERE sm.movement_type = 'Issue'
                                      ORDER BY sm.movement_date DESC, sm.id DESC";
                            $result = $conn->query($query);

                            if ($result->num_rows > 0):
                                while ($row = $result->fetch_assoc()):
                                    $total_cost = $row['quantity'] * $row['unit_cost'];
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold"><?= date('d M, Y', strtotime($row['movement_date'])) ?></div>
                                        <small class="text-muted"><?= date('H:i', strtotime($row['created_at'] ?? $row['movement_date'])) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">
                                            <?= $row['reference'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($row['item_name']) ?></div>
                                        <small class="text-muted"><?= $row['item_code'] ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold text-danger">-<?= number_format($row['quantity'], 2) ?></span>
                                    </td>
                                    <td class="text-end text-muted">
                                        <?= number_format($row['unit_cost'], 2) ?>
                                    </td>
                                    <td class="text-end fw-bold text-primary">
                                        <?= number_format($total_cost, 0) ?>
                                    </td>
                                    <td>
                                        <div class="small fw-bold"><?= htmlspecialchars($row['notes']) ?></div>
                                        <small class="text-muted"><i class="fas fa-user-edit me-1"></i>By: <?= $row['issuer'] ?></small>
                                    </td>
                                    <td class="text-center pe-4">
                                        <button class="btn btn-sm btn-outline-secondary border-0" onclick="window.print()">
                                            <i class="fas fa-print"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info border-0">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <img src="../../assets/img/empty-box.png" alt="No data" style="width: 80px;" class="opacity-25 mb-3"><br>
                                        <span class="text-muted">No issued items found in the ledger.</span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white py-3 border-0">
                <p class="text-muted small mb-0">Showing only outflows recorded in <code>stock_movements</code>.</p>
            </div>
        </div>
    </div>
</div>

<style>
    .icon-box {
        width: 45px;
        height: 45px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 1.2rem;
    }
    .bg-light-primary { background-color: #eef2ff; }
    .bg-light-success { background-color: #ecfdf5; }
    .table thead th { letter-spacing: 0.05em; font-weight: 700; border-bottom-width: 1px; }
    .table tbody tr { transition: all 0.2s; }
    .table tbody tr:hover { background-color: #f8fafc; cursor: pointer; }
    .font-monospace { font-family: 'Courier New', Courier, monospace; }
</style>

<?php include '../../includes/footer.php'; ?>