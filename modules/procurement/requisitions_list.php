<?php
// modules/procurement/requisitions_list.php
// Colorful Version with Sky Blue Heading Row

require_once '../../config/db.php';

// Fetch pending requisitions
$result = $conn->query("
    SELECT * 
    FROM prc_requisitions 
    WHERE status = 'Pending' 
    ORDER BY id DESC
");
?>

<div class="card shadow-lg border-0 mt-4 overflow-hidden">

    <!-- Colorful Header -->
    <div class="card-header text-white py-3 d-flex justify-content-between align-items-center"
         style="background: linear-gradient(135deg, #0ea5e9, #38bdf8);">
        <div class="d-flex align-items-center">
            <i class="fas fa-clock fa-2x me-3 text-white"></i>
            <div>
                <h5 class="mb-0 fw-bold">Pending Requisitions</h5>
                <small class="opacity-90">Only pending items are shown here</small>
            </div>
        </div>
        <span class="badge bg-white text-dark fs-6 px-3 py-2">
            <?= $result->num_rows ?> Pending
        </span>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <!-- Sky Blue Heading Row -->
                <thead style="background: #bae6fd; color: #0c4a6e;">
                    <tr>
                        <th class="ps-4 fw-bold">Req #</th>
                        <th class="fw-bold">Item / Service</th>
                        <th class="fw-bold">Type</th>
                        <th class="fw-bold">Department</th>
                        <th class="text-end fw-bold">Qty</th>
                        <th class="text-end fw-bold">Est. Unit Cost</th>
                        <th class="text-end fw-bold">Total Value</th>
                        <th class="fw-bold">Date Requested</th>
                        <th class="text-end pe-4 fw-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php if ($result->num_rows === 0): ?>
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <div class="py-4">
                                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No pending requisitions</h5>
                                <p class="text-muted small">Create a new requisition to get started</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php while ($row = $result->fetch_assoc()): 
                            $type = $row['type'] ?? 'goods';
                            $badge_class = ($type === 'service') ? 'bg-info' : 'bg-success';
                            $badge_text  = ($type === 'service') ? 'Service' : 'Goods';
                            $total = $row['quantity'] * $row['estimated_cost'];
                        ?>
                        <tr class="border-bottom">
                            <td class="ps-4 fw-bold text-primary fs-6">
                                <?= htmlspecialchars($row['req_no']) ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($row['item_name']) ?></strong>
                            </td>
                            <td>
                                <span class="badge <?= $badge_class ?> text-white px-3 py-2">
                                    <?= $badge_text ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark"><?= htmlspecialchars($row['department']) ?></span>
                            </td>
                            <td class="text-end fw-semibold">
                                <?= number_format($row['quantity'], 2) ?>
                            </td>
                            <td class="text-end">
                                <?= number_format($row['estimated_cost'], 2) ?>
                            </td>
                            <td class="text-end fw-bold text-success">
                                <?= number_format($total, 2) ?> RWF
                            </td>
                            <td class="text-muted">
                                <?= htmlspecialchars($row['date_requested']) ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="purchase_order.php?req_id=<?= $row['id'] ?>" 
                                   class="btn btn-sm btn-success shadow-sm">
                                    <i class="fas fa-file-invoice me-1"></i> Create PO
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Footer -->
    <div class="card-footer bg-light d-flex justify-content-between align-items-center py-3">
        <small class="text-muted">
            <i class="fas fa-info-circle"></i> 
            Only requisitions waiting for approval / conversion to PO are shown
        </small>
        <a href="requisitions.php" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-plus me-1"></i> New Requisition
        </a>
    </div>
</div>