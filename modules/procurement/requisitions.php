<?php
// modules/procurement/requisitions.php - Procurement Requisitions
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = '';
$success = '';
$valuation_method = get_config('stock_valuation_method', 'Weighted_Average');

// --- 1. DATA PROCESSING ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_req'])) {
    $department = trim($_POST['department'] ?? '');
    $items_input = $_POST['items'] ?? [];

    if (empty($department)) {
        $error = "Please select a department.";
    } elseif (empty($items_input)) {
        $error = "Please add at least one item to the requisition.";
    } else {
        $req_no = "REQ-" . date('Ymd') . "-" . rand(1000, 9999);
        $user_id = $_SESSION['user_id'] ?? 0;
        $now = date('Y-m-d H:i:s'); 

        try {
            $conn->begin_transaction();
            $inserted_rows = 0;

            foreach ($items_input as $item) {
                $type           = $item['type'] ?? 'goods';
                $item_id        = intval($item['item_id'] ?? 0);
                $manual_name    = trim($item['item_name_manual'] ?? '');
                $quantity       = floatval($item['quantity'] ?? 1);
                $est_cost       = floatval($item['estimated_cost'] ?? 0);

                // FIXED: Only force quantity to 1 for services. 
                // Goods and Fixed Assets now respect the user's manual input.
                if ($type === 'service') {
                    $quantity = 1;
                }

                // Resolve item name from inventory if goods
                $final_item_name = $manual_name;
                if ($item_id > 0 && $type === 'goods') {
                    $res = $conn->query("SELECT item_name FROM inventory_items WHERE id = $item_id");
                    if ($row = $res->fetch_assoc()) {
                        $final_item_name = $row['item_name'];
                    }
                }

                if (empty($final_item_name) || $est_cost <= 0) {
                    continue; 
                }

                $stmt = $conn->prepare("INSERT INTO prc_requisitions 
                    (req_no, item_name, quantity, estimated_cost, department, status, requested_by, type, date_requested) 
                    VALUES (?, ?, ?, ?, ?, 'Pending', ?, ?, ?)");
                
                $qty_cast = (float)$quantity; // Use float to support partial quantities if needed
                
                $stmt->bind_param("ssidsiss", 
                    $req_no, 
                    $final_item_name, 
                    $qty_cast, 
                    $est_cost, 
                    $department, 
                    $user_id, 
                    $type, 
                    $now
                );

                if($stmt->execute()) {
                    $inserted_rows++;
                } else {
                    throw new Exception("Database Error: " . $stmt->error);
                }
            }

            if ($inserted_rows > 0) {
                $conn->commit();
                $success = "Requisition <strong>$req_no</strong> created successfully with $inserted_rows line items.";
            } else {
                $conn->rollback();
                $error = "No valid items were processed.";
            }

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to save: " . $e->getMessage();
        }
    }
}

// --- 2. STATS ---
$stats_result = $conn->query("SELECT COUNT(DISTINCT req_no) AS total_pending, 
                              COALESCE(SUM(estimated_cost * quantity), 0) AS total_value 
                              FROM prc_requisitions WHERE status = 'Pending'");
$stats = $stats_result ? $stats_result->fetch_assoc() : ['total_pending' => 0, 'total_value' => 0];

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-primary">
                <i class="fas fa-shopping-cart me-2"></i> Procurement Requisitions
            </h3>
            <span class="badge bg-primary fs-6">Valuation: <?= htmlspecialchars($valuation_method) ?></span>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger shadow-sm border-0"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success shadow-sm border-0"><?= $success ?></div>
        <?php endif; ?>

        <div class="row mb-4 g-3">
            <div class="col-md-4">
                <div class="card shadow-sm border-0 border-start border-primary border-4">
                    <div class="card-body">
                        <small class="text-muted text-uppercase fw-bold">Pending Requisitions</small>
                        <h4 class="fw-bold mb-0"><?= number_format($stats['total_pending']) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm border-0 border-start border-success border-4">
                    <div class="card-body">
                        <small class="text-muted text-uppercase fw-bold">Total Estimated Value</small>
                        <h4 class="fw-bold text-success mb-0"><?= number_format($stats['total_value'], 2) ?> RWF</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-3 d-flex gap-2">
            <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addReqModal">
                <i class="fas fa-plus me-1"></i> New Multi-Item Requisition
            </button>
            <a href="purchase_order.php" class="btn btn-outline-success shadow-sm">
                <i class="fas fa-file-invoice me-1"></i> View All Orders
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light small text-uppercase fw-bold">
                            <tr>
                                <th class="ps-4">REQ Number</th>
                                <th>Department</th>
                                <th>Items Overview</th>
                                <th class="text-end">Total Est. Cost</th>
                                <th class="text-center">Status</th>
                                <th class="text-center pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $list_query = "SELECT req_no, department, status, 
                                           GROUP_CONCAT(item_name SEPARATOR ', ') as item_summary,
                                           SUM(quantity * estimated_cost) as total_val
                                           FROM prc_requisitions 
                                           WHERE status = 'Pending' 
                                           GROUP BY req_no 
                                           ORDER BY id DESC";
                            $result = $conn->query($list_query);
                            if ($result):
                                while ($r = $result->fetch_assoc()):
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?= htmlspecialchars($r['req_no']) ?></td>
                                <td><?= htmlspecialchars($r['department']) ?></td>
                                <td class="text-muted small">
                                    <div title="<?= htmlspecialchars($r['item_summary']) ?>">
                                        <?= (strlen($r['item_summary']) > 65) ? substr($r['item_summary'], 0, 65) . '...' : $r['item_summary'] ?>
                                    </div>
                                </td>
                                <td class="text-end fw-bold"><?= number_format($r['total_val'], 2) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-warning text-dark">Pending</span>
                                </td>
                                <td class="text-center pe-4">
                                    <a href="purchase_order.php?req=<?= $r['req_no'] ?>" class="btn btn-sm btn-outline-success px-3">
                                        Process PO
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($result->num_rows == 0): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">No pending requisitions available.</td></tr>
                            <?php endif; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addReqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>New Requisition</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-uppercase">Requesting Department</label>
                        <select name="department" class="form-select shadow-sm" required>
                            <option value="">-- Select Department --</option>
                            <option value="Finance">Finance</option>
                            <option value="Procurement">Procurement</option>
                            <option value="Medical">Medical / Claims</option>
                            <option value="IT">IT Department</option>
                            <option value="HR">Human Resources</option>
                        </select>
                    </div>
                </div>

                <table class="table table-bordered align-middle" id="reqItemsTable">
                    <thead class="table-light small text-uppercase fw-bold">
                        <tr>
                            <th width="18%">Type</th>
                            <th>Item Details</th>
                            <th width="12%">Qty</th>
                            <th width="20%">Est. Unit Cost (RWF)</th>
                            <th width="5%"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>

                <button type="button" class="btn btn-outline-primary btn-sm fw-bold mt-2" onclick="addItemRow()">
                    <i class="fas fa-plus me-1"></i> Add Another Line Item
                </button>
            </div>

            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="save_req" class="btn btn-primary px-4 fw-bold">Submit Requisition</button>
            </div>
        </form>
    </div>
</div>

<div id="inventoryOptions" style="display:none;">
    <?php 
    $items_dropdown = $conn->query("SELECT id, item_code, item_name FROM inventory_items ORDER BY item_name"); 
    if ($items_dropdown) {
        while ($i = $items_dropdown->fetch_assoc()): ?>
            <option value="<?= $i['id'] ?>">[<?= $i['item_code'] ?>] <?= htmlspecialchars($i['item_name']) ?></option>
        <?php endwhile; 
    } ?>
</div>

<script>
let itemIdx = 0;

function addItemRow() {
    const tableBody = document.querySelector('#reqItemsTable tbody');
    const inventoryHtml = document.getElementById('inventoryOptions').innerHTML;
    
    const row = document.createElement('tr');
    row.innerHTML = `
        <td>
            <select name="items[${itemIdx}][type]" class="form-select form-select-sm" onchange="toggleRowFields(this, ${itemIdx})" required>
                <option value="goods">Goods</option>
                <option value="service">Service</option>
                <option value="fixed_asset">Fixed Asset</option>
            </select>
        </td>
        <td>
            <div id="inv_group_${itemIdx}">
                <select name="items[${itemIdx}][item_id]" class="form-select form-select-sm">
                    <option value="">-- Select Inventory --</option>
                    ${inventoryHtml}
                </select>
            </div>
            <div id="manual_group_${itemIdx}" style="display:none;">
                <input type="text" name="items[${itemIdx}][item_name_manual]" class="form-control form-control-sm" placeholder="Enter name...">
            </div>
        </td>
        <td>
            <input type="number" step="0.01" name="items[${itemIdx}][quantity]" class="form-control form-control-sm qty-input" value="1">
        </td>
        <td>
            <input type="number" step="0.01" name="items[${itemIdx}][estimated_cost]" class="form-control form-control-sm" placeholder="0.00" required>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm text-danger" onclick="this.closest('tr').remove()"><i class="fas fa-trash"></i></button>
        </td>
    `;
    tableBody.appendChild(row);
    itemIdx++;
}

function toggleRowFields(select, idx) {
    const type = select.value;
    const invGroup = document.getElementById(`inv_group_${idx}`);
    const manualGroup = document.getElementById(`manual_group_${idx}`);
    const qtyInput = select.closest('tr').querySelector('.qty-input');

    if (type === 'goods') {
        invGroup.style.display = 'block';
        manualGroup.style.display = 'none';
        qtyInput.readOnly = false; // Flexible
    } else {
        invGroup.style.display = 'none';
        manualGroup.style.display = 'block';
        
        // FIXED: Only services are restricted to Qty 1
        if (type === 'service') {
            qtyInput.value = 1;
            qtyInput.readOnly = true;
        } else {
            // Fixed assets are now manual and flexible
            qtyInput.readOnly = false;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => addItemRow());
</script>

<?php include '../../includes/footer.php'; ?>