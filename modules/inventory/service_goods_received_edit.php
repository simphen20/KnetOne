<?php
// modules/inventory/service_goods_received_edit.php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$id = intval($_GET['id'] ?? 0);
$success = ''; $error = '';

// 1. Fetch Chart of Accounts for dropdowns
$accounts_query = $conn->query("SELECT account_code, account_name FROM chart_of_accounts ORDER BY account_code ASC");
$account_options = $accounts_query->fetch_all(MYSQLI_ASSOC);

// 2. Handle POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_grn'])) {
    $ref = $_POST['reference_no'];
    $date = $_POST['grn_date'];
    $posted_items = $_POST['items'] ?? [];
    
    try {
        $conn->begin_transaction();
        
        $grand_total = 0;
        $grn_number = $_POST['grn_number'];

        // A. Clear existing dynamic records to prevent duplication during re-post
        // We delete items and journal entries; stock movements are trickier and usually require reversal, 
        // but for this edit logic, we will refresh them.
        $conn->query("DELETE FROM grn_items WHERE grn_id = $id");
        $conn->query("DELETE FROM journal_entries WHERE reference = '$grn_number'");

        // B. Update Header
        $stmt = $conn->prepare("UPDATE goods_received_notes SET reference_no = ?, grn_date = ? WHERE id = ?");
        $stmt->bind_param("ssi", $ref, $date, $id);
        $stmt->execute();

        // C. Process Items
        $l_stmt = $conn->prepare("INSERT INTO grn_items (grn_id, item_id, service_name, quantity, unit_price, line_total, gl_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $j_stmt = $conn->prepare("INSERT INTO journal_entries (transaction_date, gl_code, account_code, account_name, debit, credit, description, reference, member_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($posted_items as $item) {
            $qty = floatval($item['qty']);
            $prc = floatval($item['price']);
            $total = $qty * $prc;
            $grand_total += $total;
            $gl_code = $item['gl_code'];
            $item_id = !empty($item['item_id']) ? intval($item['item_id']) : null;

            // 1. Re-insert Item
            $l_stmt->bind_param("iisidds", $id, $item_id, $item['name'], $qty, $prc, $total, $gl_code);
            $l_stmt->execute();

            // 2. Accounting: DEBIT
            $acc_name = "Account $gl_code";
            foreach($account_options as $opt) { if($opt['account_code'] == $gl_code) { $acc_name = $opt['account_name']; break; } }
            
            $memo = "Edited Receipt: " . $item['name'] . " (Ref: $ref)";
            $zero = 0.00;
            $supplier_id = intval($_POST['supplier_id']);
            $j_stmt->bind_param("ssssddssi", $date, $gl_code, $gl_code, $acc_name, $total, $zero, $memo, $grn_number, $supplier_id);
            $j_stmt->execute();
        }

        // 3. Accounting: CREDIT (Trade Payables)
        $ap_code = '21110'; 
        $ap_name = 'Trade Payables';
        $summary_memo = "Payable for Edited GRN $grn_number";
        $j_stmt->bind_param("ssssddssi", $date, $ap_code, $ap_code, $ap_name, $zero, $grand_total, $summary_memo, $grn_number, $supplier_id);
        $j_stmt->execute();

        // D. Sync Totals
        $conn->query("UPDATE goods_received_notes SET total_amount = $grand_total WHERE id = $id");
        $conn->query("UPDATE vendor_invoices SET total_amount = $grand_total, invoice_number = '$ref', invoice_date = '$date' WHERE grn_id = $id");

        $conn->commit();
        $success = "GRN and Ledger successfully updated.";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Update failed: " . $e->getMessage();
    }
}

// Load current data
$data = $conn->query("SELECT grn.*, s.supplier_name FROM goods_received_notes grn JOIN suppliers s ON grn.supplier_id = s.id WHERE grn.id = $id")->fetch_assoc();
$items = $conn->query("SELECT * FROM grn_items WHERE grn_id = $id")->fetch_all(MYSQLI_ASSOC);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <form method="POST">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-primary mb-0"><i class="fas fa-edit me-2"></i>Edit & Re-Post GRN: <?= $data['grn_number'] ?></h4>
                <div>
                    <a href="service_goods_received_list.php" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" name="update_grn" class="btn btn-primary shadow-sm">
                        <i class="fas fa-save me-2"></i>Update & Re-Post Ledger
                    </button>
                </div>
            </div>

            <?php if($success): ?> <div class="alert alert-success border-0 shadow-sm"><?= $success ?></div> <?php endif; ?>
            <?php if($error): ?> <div class="alert alert-danger border-0 shadow-sm"><?= $error ?></div> <?php endif; ?>

            <input type="hidden" name="grn_number" value="<?= $data['grn_number'] ?>">
            <input type="hidden" name="supplier_id" value="<?= $data['supplier_id'] ?>">

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Supplier</label>
                            <input type="text" class="form-control bg-light" value="<?= $data['supplier_name'] ?>" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Vendor Invoice #</label>
                            <input type="text" name="reference_no" class="form-control" value="<?= $data['reference_no'] ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Date Received</label>
                            <input type="date" name="grn_date" class="form-control" value="<?= $data['grn_date'] ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Total Amount (RWF)</label>
                            <input type="text" id="grandTotalDisplay" class="form-control bg-light fw-bold text-primary" value="<?= number_format($data['total_amount'], 2) ?>" readonly>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold">Itemized Details</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="editTable">
                        <thead class="table-light">
                            <tr>
                                <th>Item/Service Name</th>
                                <th width="200">GL Account</th>
                                <th width="120">Qty</th>
                                <th width="150">Unit Price</th>
                                <th width="150" class="text-end">Line Total</th>
                                <th width="50"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $i => $item): ?>
                            <tr>
                                <td>
                                    <input type="hidden" name="items[<?= $i ?>][item_id]" value="<?= $item['item_id'] ?>">
                                    <input type="text" name="items[<?= $i ?>][name]" class="form-control form-control-sm" value="<?= htmlspecialchars($item['service_name']) ?>" required>
                                </td>
                                <td>
                                    <select name="items[<?= $i ?>][gl_code]" class="form-select form-select-sm">
                                        <?php foreach ($account_options as $opt): ?>
                                            <option value="<?= $opt['account_code'] ?>" <?= $item['gl_code'] == $opt['account_code'] ? 'selected' : '' ?>>
                                                <?= $opt['account_code'] ?> - <?= $opt['account_name'] ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" step="any" name="items[<?= $i ?>][qty]" class="form-control form-control-sm qty" value="<?= $item['quantity'] ?>" oninput="calculateRow(this)"></td>
                                <td><input type="number" step="any" name="items[<?= $i ?>][price]" class="form-control form-control-sm price" value="<?= $item['unit_price'] ?>" oninput="calculateRow(this)"></td>
                                <td class="text-end fw-bold row-total"><?= number_format($item['line_total'], 2) ?></td>
                                <td><button type="button" class="btn btn-link text-danger p-0" onclick="this.closest('tr').remove(); updateGrandTotal();"><i class="fas fa-trash"></i></button></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white text-end">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRow()">+ Add Item</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function calculateRow(el) {
    const row = el.closest('tr');
    const qty = parseFloat(row.querySelector('.qty').value) || 0;
    const price = parseFloat(row.querySelector('.price').value) || 0;
    const total = qty * price;
    row.querySelector('.row-total').innerText = total.toLocaleString(undefined, {minimumFractionDigits: 2});
    updateGrandTotal();
}

function updateGrandTotal() {
    let grand = 0;
    document.querySelectorAll('.row-total').forEach(el => {
        grand += parseFloat(el.innerText.replace(/,/g, '')) || 0;
    });
    document.getElementById('grandTotalDisplay').value = grand.toLocaleString(undefined, {minimumFractionDigits: 2});
}

function addRow() {
    const idx = document.querySelectorAll('#editTable tbody tr').length;
    const coaHtml = `<?php 
        foreach($account_options as $opt) { 
            echo "<option value='{$opt['account_code']}'>{$opt['account_code']} - {$opt['account_name']}</option>"; 
        } 
    ?>`;
    
    const row = `<tr>
        <td><input type="text" name="items[${idx}][name]" class="form-control form-control-sm" required></td>
        <td><select name="items[${idx}][gl_code]" class="form-select form-select-sm">${coaHtml}</select></td>
        <td><input type="number" step="any" name="items[${idx}][qty]" class="form-control form-control-sm qty" value="1" oninput="calculateRow(this)"></td>
        <td><input type="number" step="any" name="items[${idx}][price]" class="form-control form-control-sm price" value="0" oninput="calculateRow(this)"></td>
        <td class="text-end fw-bold row-total">0.00</td>
        <td><button type="button" class="btn btn-link text-danger p-0" onclick="this.closest('tr').remove(); updateGrandTotal();"><i class="fas fa-trash"></i></button></td>
    </tr>`;
    document.querySelector('#editTable tbody').insertAdjacentHTML('beforeend', row);
}
</script>

<?php include '../../includes/footer.php'; ?>