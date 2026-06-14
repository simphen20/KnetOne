<?php
// modules/inventory/service_goods_received_note.php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = ''; $success = '';

// POST HANDLER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['items'])) {
    $grn_number       = 'GRN-' . date('YmdHis');
    $grn_date         = $_POST['grn_date'] ?? date('Y-m-d');
    $supplier_id      = intval($_POST['supplier_id']);
    $purchase_order_id = intval($_POST['purchase_order_id']);
    $reference_no     = trim($_POST['reference_no']);
    $close_order      = isset($_POST['close_order']) ? 1 : 0;
    $posted_items     = $_POST['items'];

    $conn->begin_transaction();
    try {
        $grand_total = 0;

        // 1. Header
        $h_stmt = $conn->prepare("INSERT INTO goods_received_notes (grn_number, grn_date, supplier_id, purchase_order_id, reference_no, total_amount, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $h_stmt->bind_param("ssisidi", $grn_number, $grn_date, $supplier_id, $purchase_order_id, $reference_no, $grand_total, $_SESSION['user_id']);
        $h_stmt->execute();
        $grn_id = $conn->insert_id;

        // 2. Lines & Journal
        $l_stmt = $conn->prepare("INSERT INTO grn_items (grn_id, item_id, service_name, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?)");
        $j_stmt = $conn->prepare("INSERT INTO journal_entries (transaction_date, account_code, debit, credit, description, reference) VALUES (?, ?, ?, ?, ?, ?)");

        foreach ($posted_items as $item) {
            $qty = floatval($item['qty_received'] ?? 0);
            $prc = floatval($item['unit_price'] ?? 0);
            if ($qty <= 0) continue;

            $total = $qty * $prc;
            $grand_total += $total;
            $item_id = !empty($item['item_id']) ? $item['item_id'] : null;
            $s_name = $item['service_name'] ?? '';

            // A. Save Line
            $l_stmt->bind_param("iisidd", $grn_id, $item_id, $s_name, $qty, $prc, $total);
            $l_stmt->execute();

            // B. Inventory Update
            if ($item_id) {
                $conn->query("UPDATE inventory_items SET quantity = quantity + $qty WHERE id = $item_id");
            }

            // C. Journal Entry (Double Entry)
            $dr_acc = $item['debit_acc']; 
            $cr_acc = $item['credit_acc'];
            $memo = ($item_id ? "Stock In: " : "Service: ") . ($s_name ?: "Item $item_id");
            $zero = 0.00;

            $j_stmt->bind_param("ssddss", $grn_date, $dr_acc, $total, $zero, $memo, $grn_number);
            $j_stmt->execute();
            $j_stmt->bind_param("ssddss", $grn_date, $cr_acc, $zero, $total, $memo, $grn_number);
            $j_stmt->execute();
        }

        // 3. Final Updates
        $conn->query("UPDATE goods_received_notes SET total_amount = $grand_total WHERE id = $grn_id");
        $status = $close_order ? 'Received' : 'Partially Received';
        $conn->query("UPDATE purchase_orders SET status = '$status' WHERE id = $purchase_order_id");

        $conn->commit();
        $success = "✅ GRN $grn_number processed successfully.";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Critical Failure: " . $e->getMessage();
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content p-4">
    <h2 class="fw-bold mb-4"><i class="fas fa-file-signature text-primary me-2"></i>Service & Goods Receipt</h2>

    <?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if ($error) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <form id="grnForm" method="POST">
        <div class="card shadow-sm border-0 mb-4 bg-light">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="small fw-bold">Supplier</label>
                        <select name="supplier_id" class="form-select" required>
                            <option value="">-- Select --</option>
                            <?php 
                            $s = $conn->query("SELECT id, supplier_name FROM suppliers");
                            while($r = $s->fetch_assoc()) echo "<option value='{$r['id']}'>{$r['supplier_name']}</option>";
                            ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold">Link PO Number</label>
                        <select name="purchase_order_id" id="poSelect" class="form-select border-primary" onchange="loadPOData()" required>
                            <option value="">-- Choose PO --</option>
                            <?php 
                            $p = $conn->query("SELECT id, po_number FROM purchase_orders WHERE status != 'Received'");
                            while($r = $p->fetch_assoc()) echo "<option value='{$r['id']}'>{$r['po_number']}</option>";
                            ?>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="small fw-bold">Date</label><input type="date" name="grn_date" class="form-control" value="<?=date('Y-m-d')?>"></div>
                    <div class="col-md-3"><label class="small fw-bold">Ref/DN No.</label><input type="text" name="reference_no" class="form-control" required></div>
                </div>
            </div>
        </div>

        <table class="table table-hover bg-white shadow-sm rounded">
            <thead class="table-dark">
                <tr>
                    <th>Item / Description</th>
                    <th class="text-end" width="120">Pending</th>
                    <th class="text-end" width="150">Recv Now</th>
                    <th class="text-end" width="150">Rate</th>
                    <th class="text-end" width="150">Total</th>
                </tr>
            </thead>
            <tbody id="itemsBody">
                <tr><td colspan="5" class="text-center py-5 text-muted">Select a PO to populate items automatically.</td></tr>
            </tbody>
        </table>

        <div class="d-flex justify-content-between mt-4">
            <div class="form-check">
                <input type="checkbox" name="close_order" id="c" class="form-check-input">
                <label for="c" class="form-check-label text-danger fw-bold">Fully Completed (Close PO)</label>
            </div>
            <button type="button" class="btn btn-primary btn-lg px-5 shadow" onclick="reviewJournal()">Review & Post Ledger</button>
        </div>

        <div class="modal fade" id="jModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-primary text-white"><h5>Journal Entry Preview</h5></div>
                    <div class="modal-body p-0">
                        <table class="table table-sm mb-0">
                            <thead><tr class="table-secondary"><th>Account Code</th><th>Detail</th><th class="text-end">DR</th><th class="text-end">CR</th></tr></thead>
                            <tbody id="previewBody"></tbody>
                        </table>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-success px-4">Post Transaction</button></div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
async function loadPOData() {
    const poId = document.getElementById('poSelect').value;
    const tbody = document.getElementById('itemsBody');
    if(!poId) return;

    const res = await fetch(`get_po_items.php?po_id=${poId}`);
    const data = await res.json();
    tbody.innerHTML = '';
    
    data.forEach((item, i) => {
        tbody.insertAdjacentHTML('beforeend', `
            <tr>
                <td>
                    <input type="hidden" name="items[${i}][item_id]" value="${item.item_id || ''}">
                    <input type="hidden" name="items[${i}][service_name]" value="${item.service_name || ''}">
                    <strong>${item.item_name || item.service_name}</strong>
                </td>
                <td class="text-end">${item.ordered_qty}</td>
                <td><input type="number" step="any" name="items[${i}][qty_received]" class="form-control text-end qty" value="${item.ordered_qty}" oninput="recalc(this)"></td>
                <td><input type="number" step="any" name="items[${i}][unit_price]" class="form-control text-end price" value="${item.unit_price}" oninput="recalc(this)"></td>
                <td class="text-end fw-bold line-total">${(item.ordered_qty * item.unit_price).toFixed(2)}</td>
            </tr>
        `);
    });
}

function recalc(el) {
    const row = el.closest('tr');
    const q = row.querySelector('.qty').value;
    const p = row.querySelector('.price').value;
    row.querySelector('.line-total').innerText = (q * p).toFixed(2);
}

function reviewJournal() {
    const pBody = document.getElementById('previewBody');
    pBody.innerHTML = '';
    let rows = document.querySelectorAll('#itemsBody tr');
    
    rows.forEach((row, i) => {
        const total = parseFloat(row.querySelector('.line-total').innerText);
        if(total > 0) {
            const isStock = row.querySelector('input[name*="item_id"]').value !== '';
            const dr = isStock ? '15000' : '61000';
            const name = row.querySelector('strong').innerText;

            pBody.insertAdjacentHTML('beforeend', `
                <tr><td><input name="items[${i}][debit_acc]" class="form-control form-control-sm" value="${dr}"></td><td>DR: ${name}</td><td class="text-end">${total}</td><td>0</td></tr>
                <tr class="border-bottom"><td><input name="items[${i}][credit_acc]" class="form-control form-control-sm" value="2000"></td><td>CR: Accounts Payable</td><td>0</td><td class="text-end">${total}</td></tr>
            `);
        }
    });
    new bootstrap.Modal(document.getElementById('jModal')).show();
}
</script>
<?php include '../../includes/footer.php'; ?>