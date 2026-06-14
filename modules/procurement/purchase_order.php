<?php
// modules/procurement/purchase_order.php - Generate Purchase Order
require_once '../../includes/auth.php';
require_once '../../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_po'])) {

    $requisition_id = intval($_POST['requisition_id'] ?? 0);
    $supplier_id    = intval($_POST['supplier_id'] ?? 0);
    $notes          = trim($_POST['notes'] ?? '');
    $items          = $_POST['items'] ?? [];
    $close_req      = isset($_POST['close_requisition']) ? 1 : 0;
    $user_id        = $_SESSION['user_id'] ?? 0;

    if ($requisition_id <= 0) {
        $error = "Please select a valid requisition.";
    } else {
        try {
            $conn->begin_transaction();

            // Fetch req_no for group handling
            $stmt_info = $conn->prepare("SELECT req_no FROM prc_requisitions WHERE id = ?");
            $stmt_info->bind_param("i", $requisition_id);
            $stmt_info->execute();
            $req_data = $stmt_info->get_result()->fetch_assoc();
            $target_req_no = $req_data['req_no'] ?? '';

            if (empty($target_req_no)) {
                throw new Exception("Requisition reference not found.");
            }

            if ($close_req == 1) {
                // CASE 1: Close entire group
                $stmt = $conn->prepare("UPDATE prc_requisitions SET status = 'Closed' WHERE req_no = ? AND status = 'Pending'");
                $stmt->bind_param("s", $target_req_no);
                $stmt->execute();

                $log = $conn->prepare("INSERT INTO closed_requisitions (requisition_id, closed_by, reason) VALUES (?, ?, ?)");
                $reason = "Requisition group $target_req_no manually closed. Notes: " . $notes;
                $log->bind_param("iis", $requisition_id, $user_id, $reason);
                $log->execute();

                $conn->commit();
                $success = "✅ All items for Requisition <b>$target_req_no</b> closed successfully.";
            } else {
                // CASE 2: Create PO
                if ($supplier_id <= 0 || empty($items)) {
                    throw new Exception("Supplier and items are required.");
                }

                $po_number  = 'PO-' . date('Ymd') . '-' . rand(1000, 9999);
                $order_date = date('Y-m-d');
                $grand_total = 0;
                $processed_items = [];

                foreach ($items as $item) {
                    $name = trim($item['service_name'] ?? '');
                    $qty  = floatval($item['ordered_qty'] ?? 0);
                    $prc  = floatval($item['unit_price'] ?? 0);
                    $line = round($qty * $prc, 2);

                    if (empty($name)) continue;
                    if ($qty <= 0 || $line <= 0) {
                        throw new Exception("Item '$name' must have a positive quantity and price.");
                    }

                    $grand_total += $line;
                    $processed_items[] = ['name' => $name, 'qty' => $qty, 'prc' => $prc, 'line' => $line];
                }

                if (empty($processed_items)) {
                    throw new Exception("No valid items to process.");
                }

                // 1. Insert PO Header
                $first = $processed_items[0];
                $stmt = $conn->prepare("INSERT INTO purchase_orders 
                    (requisition_id, po_number, supplier_id, notes, item_name, quantity, unit_price, line_total, order_date, status, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Draft', ?)");
                
                $stmt->bind_param("isissdddsi", 
                    $requisition_id, $po_number, $supplier_id, $notes, 
                    $first['name'], $first['qty'], $first['prc'], $grand_total, 
                    $order_date, $user_id
                );
                $stmt->execute();
                $po_id = $conn->insert_id;

                // 2. Insert PO Items Detail
                $stmt_item = $conn->prepare("INSERT INTO purchase_order_items 
                    (po_id, service_name, ordered_qty, unit_price, line_total) 
                    VALUES (?, ?, ?, ?, ?)");
                
                foreach ($processed_items as $p) {
                    $stmt_item->bind_param("isddd", $po_id, $p['name'], $p['qty'], $p['prc'], $p['line']);
                    $stmt_item->execute();
                }

                // 3. Update requisition group status
                $upd = $conn->prepare("UPDATE prc_requisitions SET status = 'Converted to PO' WHERE req_no = ?");
                $upd->bind_param("s", $target_req_no);
                $upd->execute();

                // Log conversion
                $log = $conn->prepare("INSERT INTO closed_requisitions (requisition_id, closed_by, reason) VALUES (?, ?, ?)");
                $reason = "Group $target_req_no converted to PO: " . $po_number;
                $log->bind_param("iis", $requisition_id, $user_id, $reason);
                $log->execute();

                $conn->commit();
                $success = "✅ PO <b>$po_number</b> created successfully. Requisition <b>$target_req_no</b> has been converted.";
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "⚠️ " . $e->getMessage();
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <h3 class="mb-4 text-primary fw-bold">
            <i class="fas fa-file-invoice-dollar me-2"></i>Generate Purchase Order
        </h3>

        <?php if ($error): ?>
            <div class="alert alert-danger shadow-sm border-0"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success shadow-sm border-0"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" id="poForm">
            <div class="card shadow-sm mb-4 border-0">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="fw-bold small text-muted text-uppercase">Requisition Group</label>
                            <select name="requisition_id" class="form-select" required>
                                <option value="">-- Select Pending Requisition --</option>
                                <?php
                                $res = $conn->query("SELECT id, req_no, department, 
                                                    GROUP_CONCAT(item_name SEPARATOR ', ') as all_items 
                                                    FROM prc_requisitions 
                                                    WHERE status = 'Pending' 
                                                    GROUP BY req_no");
                                while ($r = $res->fetch_assoc()) {
                                    $summary = (strlen($r['all_items']) > 50) 
                                        ? substr($r['all_items'], 0, 50) . '...' 
                                        : $r['all_items'];
                                    echo "<option value='{$r['id']}'>{$r['req_no']} [{$r['department']}] - $summary</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="fw-bold small text-muted text-uppercase">Supplier</label>
                            <select name="supplier_id" class="form-select" required>
                                <option value="">-- Choose Supplier --</option>
                                <?php
                                $s = $conn->query("SELECT id, supplier_name FROM suppliers ORDER BY supplier_name ASC");
                                while ($x = $s->fetch_assoc()) {
                                    echo "<option value='{$x['id']}'>" . htmlspecialchars($x['supplier_name']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <label class="fw-bold small text-muted text-uppercase mt-3">Notes / Internal Remarks</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Enter any specific instructions..."></textarea>
                </div>
            </div>

            <!-- Items Table -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-dark small text-uppercase">
                            <tr>
                                <th>Item / Service Description</th>
                                <th width="120">Quantity</th>
                                <th width="180">Unit Price (RWF)</th>
                                <th width="180">Line Total (RWF)</th>
                                <th width="50"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody"></tbody>
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="3" class="text-end fw-bold">Grand Total:</th>
                                <th class="text-end fw-bold text-primary" id="grandTotalDisplay">0.00 RWF</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="card-footer bg-white border-0">
                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="addRow()">
                        <i class="fas fa-plus me-1"></i> Add Manual Item
                    </button>
                </div>
            </div>

            <div class="card border-warning shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div class="form-check">
                        <input type="checkbox" name="close_requisition" value="1" id="closeReq" class="form-check-input">
                        <label for="closeReq" class="form-check-label text-danger fw-bold">
                            Reject / Close whole group without PO
                        </label>
                    </div>
                    <button type="submit" name="create_po" class="btn btn-success btn-lg px-5 fw-bold shadow">
                        Generate & Post Purchase Order
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
let rowIndex = 0;

function addRow(name = '', qty = 1, price = 0) {
    let tbody = document.getElementById('itemsBody');
    let lineTotal = (qty * price).toFixed(2);

    let row = `
    <tr>
        <td><input type="text" name="items[${rowIndex}][service_name]" value="${name}" class="form-control" required></td>
        <td><input type="number" step="any" min="0.01" name="items[${rowIndex}][ordered_qty]" value="${qty}" class="form-control qty" oninput="updateLine(this)" required></td>
        <td><input type="number" step="any" min="0" name="items[${rowIndex}][unit_price]" value="${price}" class="form-control price" oninput="updateLine(this)" required></td>
        <td class="row-total text-end fw-bold">${lineTotal}</td>
        <td class="text-center">
            <button type="button" class="btn btn-sm text-danger" onclick="this.closest('tr').remove(); calculateGrandTotal();">
                <i class="fas fa-times"></i>
            </button>
        </td>
    </tr>`;

    tbody.insertAdjacentHTML('beforeend', row);
    rowIndex++;
    calculateGrandTotal();
}

function updateLine(input) {
    let row = input.closest('tr');
    let qty = parseFloat(row.querySelector('.qty').value) || 0;
    let price = parseFloat(row.querySelector('.price').value) || 0;
    row.querySelector('.row-total').innerText = (qty * price).toFixed(2);
    calculateGrandTotal();
}

function calculateGrandTotal() {
    let total = 0;
    document.querySelectorAll('.row-total').forEach(cell => {
        total += parseFloat(cell.innerText) || 0;
    });
    document.getElementById('grandTotalDisplay').innerText = total.toLocaleString(undefined, {minimumFractionDigits: 2}) + " RWF";
}

// Load requisition items when requisition is selected
document.querySelector('select[name="requisition_id"]').addEventListener('change', function() {
    if (!this.value) return;

    document.getElementById('itemsBody').innerHTML = '';
    rowIndex = 0;

    fetch('get_requisition_details.php?id=' + this.value)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.items) {
                data.items.forEach(item => {
                    addRow(item.service_name || item.item_name, 
                           item.quantity || item.ordered_qty, 
                           item.estimated_cost || item.unit_price);
                });
            } else {
                addRow(); // Add empty row as fallback
            }
        })
        .catch(() => addRow());
});

document.getElementById('poForm').addEventListener('submit', function(e) {
    if (document.querySelectorAll('#itemsBody tr').length === 0) {
        alert("Please add at least one item to the purchase order.");
        e.preventDefault();
        return false;
    }
});
</script>

<?php include '../../includes/footer.php'; ?>