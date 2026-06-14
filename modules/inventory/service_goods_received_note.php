<?php
// modules/inventory/service_goods_received_note.php - Goods / Service / Fixed Asset Receipt
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = '';
$success = '';

// 1. Fetch Chart of Accounts for dropdowns
$accounts_query = $conn->query("SELECT account_code, account_name FROM chart_of_accounts ORDER BY account_code ASC");
$account_options = $accounts_query->fetch_all(MYSQLI_ASSOC);

// 2. Process Post Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['items'])) {
    $grn_number        = 'GRN-' . date('YmdHis');
    $grn_date          = $_POST['grn_date'] ?? date('Y-m-d');
    $supplier_id       = intval($_POST['supplier_id']);
    $purchase_order_id = intval($_POST['purchase_order_id']);
    
    // AUTO-GENERATE Vendor Invoice Number (unique)
    $reference_no      = 'INV-' . date('YmdHis');
    
    $close_order       = isset($_POST['close_order']) ? 1 : 0;
    $posted_items      = $_POST['items'];

    $conn->begin_transaction();
    try {
        $grand_total = 0;

        // A. Insert GRN Header
        $h_stmt = $conn->prepare("INSERT INTO goods_received_notes (grn_number, grn_date, supplier_id, purchase_order_id, reference_no, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $h_stmt->bind_param("ssissi", $grn_number, $grn_date, $supplier_id, $purchase_order_id, $reference_no, $_SESSION['user_id']);
        $h_stmt->execute();
        $grn_id = $conn->insert_id;

        // B. Insert Vendor Invoice (using auto-generated reference_no)
        $inv_stmt = $conn->prepare("INSERT INTO vendor_invoices (invoice_number, supplier_id, grn_id, invoice_date, total_amount, status, created_by) VALUES (?, ?, ?, ?, 0, 'Unpaid', ?)");
        $inv_stmt->bind_param("siisi", $reference_no, $supplier_id, $grn_id, $grn_date, $_SESSION['user_id']);
        $inv_stmt->execute();
        $invoice_id = $conn->insert_id;

        $l_stmt = $conn->prepare("INSERT INTO grn_items (grn_id, item_id, service_name, quantity, unit_price, line_total, gl_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $j_stmt = $conn->prepare("INSERT INTO journal_entries (transaction_date, gl_code, account_code, account_name, debit, credit, description, reference, member_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $s_stmt = $conn->prepare("INSERT INTO stock_movements (movement_date, movement_type, item_id, quantity, unit_cost, reference, notes, created_by, reference_no) VALUES (?, 'Receipt', ?, ?, ?, ?, ?, ?, ?)");

        foreach ($posted_items as $item) {
            $qty = floatval($item['qty_received'] ?? 0);
            $prc = floatval($item['unit_price'] ?? 0);
            $affect_stock = (isset($item['affect_stock']) && $item['affect_stock'] == '1');
            
            if ($qty <= 0) continue; 

            $total = $qty * $prc;
            $grand_total += $total;

            // Accounting Logic
            $gl_code = $affect_stock ? '15110' : $item['gl_code'];
            
            $item_id = !empty($item['item_id']) ? intval($item['item_id']) : null;
            $s_name = $item['service_name'];

            $l_stmt->bind_param("iisidds", $grn_id, $item_id, $s_name, $qty, $prc, $total, $gl_code);
            $l_stmt->execute();

            if ($affect_stock && $item_id) {
                $notes = "Auto-posted from Receipt: $grn_number";
                $s_stmt->bind_param("siddssis", $grn_date, $item_id, $qty, $prc, $grn_number, $notes, $_SESSION['user_id'], $reference_no);
                $s_stmt->execute();
                $conn->query("UPDATE inventory_items SET current_stock = current_stock + $qty WHERE id = $item_id");
            }

            // Fetch Account Name for the Journal
            $acc_name = "Account $gl_code"; 
            foreach($account_options as $opt) { 
                if($opt['account_code'] == $gl_code) { 
                    $acc_name = $opt['account_name']; 
                    break; 
                } 
            }
            
            $memo = ($affect_stock ? "Stock Inflow: " : "Service/Asset: ") . $s_name . " (Ref: $reference_no)";
            $zero = 0.00;
            $j_stmt->bind_param("ssssddssi", $grn_date, $gl_code, $gl_code, $acc_name, $total, $zero, $memo, $grn_number, $supplier_id);
            $j_stmt->execute();
        }

        // CREDIT Entry to Trade Payables
        $ap_code = '21110'; 
        $ap_name = 'Trade Payables'; 
        $zero = 0.00;
        $summary_memo = "Payable for GRN $grn_number / Vendor Ref $reference_no";
        $j_stmt->bind_param("ssssddssi", $grn_date, $ap_code, $ap_code, $ap_name, $zero, $grand_total, $summary_memo, $grn_number, $supplier_id);
        $j_stmt->execute();

        $conn->query("UPDATE goods_received_notes SET total_amount = $grand_total WHERE id = $grn_id");
        $conn->query("UPDATE vendor_invoices SET total_amount = $grand_total WHERE id = $invoice_id");
        
        if ($close_order) {
            $conn->query("UPDATE purchase_orders SET status = 'Received' WHERE id = $purchase_order_id");
        }

        $conn->commit();
        $success = "✅ GRN processed. Assets/Services logged to specific GL codes.";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "System Error: " . $e->getMessage();
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h4 class="fw-bold mb-0 text-primary"><i class="fas fa-file-import me-2"></i>Goods Received Note</h4>
            </div>
            <div class="card-body bg-light">
                <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

                <form id="grnForm" method="POST">
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">1. Select PO</label>
                            <select name="purchase_order_id" id="poSelect" class="form-select" onchange="loadPOData()" required>
                                <option value="">-- Select Active PO --</option>
                                <?php 
                                // FIXED: Exclude Fixed Asset requisitions
                                $p = $conn->query("
                                    SELECT po.id, po.po_number, po.supplier_id 
                                    FROM purchase_orders po
                                    LEFT JOIN prc_requisitions pr ON po.requisition_id = pr.id
                                    WHERE po.status NOT IN ('Received', 'Cancelled')
                                      AND COALESCE(pr.type, 'goods') != 'fixed_asset'
                                    ORDER BY po.id DESC
                                ");
                                while($r = $p->fetch_assoc()) {
                                    echo "<option value='{$r['id']}' data-supplier='{$r['supplier_id']}'>{$r['po_number']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">2. Supplier</label>
                            <select name="supplier_id" id="supplierSelect" class="form-select" required>
                                <option value="">Select Supplier</option>
                                <?php 
                                $s = $conn->query("SELECT id, supplier_name FROM suppliers ORDER BY supplier_name");
                                while($r = $s->fetch_assoc()) echo "<option value='{$r['id']}'>{$r['supplier_name']}</option>";
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">3. Date</label>
                            <input type="date" name="grn_date" class="form-control" value="<?=date('Y-m-d')?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">4. Vendor Invoice #</label>
                            <!-- Auto-generated - readonly -->
                            <input type="text" name="reference_no" class="form-control bg-light" value="INV-<?=date('YmdHis')?>" readonly>
                        </div>
                    </div>

                    <div class="table-responsive rounded shadow-sm bg-white mb-4">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th class="ps-3">Item/Service Detail</th>
                                    <th width="200">Movement Type</th>
                                    <th width="250">Debit Account (GL)</th>
                                    <th width="100" class="text-end">Qty</th>
                                    <th width="120" class="text-end">Cost</th>
                                    <th width="140" class="text-end pe-3">Total</th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                <tr><td colspan="6" class="text-center py-5 text-muted">Select a PO to load items...</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <div class="form-check form-switch bg-white p-3 border rounded shadow-sm">
                            <input type="checkbox" name="close_order" id="closeOrder" class="form-check-input" checked>
                            <label class="form-check-label fw-bold" for="closeOrder">Complete PO</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg px-5 shadow">Confirm Receipt</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
const coa = <?= json_encode($account_options) ?>;

async function loadPOData() {
    const poId = $('#poSelect').val();
    if(!poId) return;

    $('#supplierSelect').val($('#poSelect option:selected').attr('data-supplier'));
    $('#itemsBody').html('<tr><td colspan="6" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>');

    try {
        const res = await fetch(`get_po_items.php?po_id=${poId}`);
        const data = await res.json();
        let html = '';
        
        data.forEach((item, i) => {
            let glOpts = coa.map(a => `<option value="${a.account_code}">${a.account_code} - ${a.account_name}</option>`).join('');
            let isInventory = item.item_id ? true : false;
            
            html += `
                <tr>
                    <td class="ps-3">
                        <input type="hidden" name="items[${i}][item_id]" value="${item.item_id || ''}">
                        <input type="hidden" name="items[${i}][service_name]" value="${item.item_name || item.service_name}">
                        <div class="fw-bold">${item.item_name || item.service_name}</div>
                    </td>
                    <td>
                        <select name="items[${i}][affect_stock]" class="form-select form-select-sm movement-type" onchange="toggleGL(this, ${i})">
                            <option value="1" ${isInventory ? 'selected' : ''}>Inventory Inflow (+)</option>
                            <option value="0" ${!isInventory ? 'selected' : ''}>Service / Fixed Asset</option>
                        </select>
                    </td>
                    <td>
                        <div class="gl-container" style="${isInventory ? 'display:none' : ''}">
                            <select name="items[${i}][gl_code]" class="form-select form-select-sm gl-selector" ${!isInventory ? 'required' : ''}>
                                <option value="">-- Choose Account --</option>
                                ${glOpts}
                            </select>
                        </div>
                        <div class="inventory-msg small text-success fw-bold" style="${!isInventory ? 'display:none' : ''}">
                            <i class="fas fa-warehouse me-1"></i> Auto-Debit: 15110 (Stock)
                        </div>
                    </td>
                    <td><input type="number" step="any" name="items[${i}][qty_received]" class="form-control form-control-sm text-end qty" value="${item.ordered_qty}" oninput="calc(this)"></td>
                    <td><input type="number" step="any" name="items[${i}][unit_price]" class="form-control form-control-sm text-end prc" value="${item.unit_price}" oninput="calc(this)"></td>
                    <td class="text-end pe-3 fw-bold row-tot">${(item.ordered_qty * item.unit_price).toLocaleString()}</td>
                </tr>`;
        });
        $('#itemsBody').html(html);
    } catch (e) { $('#itemsBody').html('<tr><td colspan="6" class="text-center">Error loading items.</td></tr>'); }
}

function toggleGL(select, index) {
    const row = $(select).closest('tr');
    const isService = $(select).val() == "0";
    
    if(isService) {
        row.find('.gl-container').show();
        row.find('.gl-selector').attr('required', true);
        row.find('.inventory-msg').hide();
    } else {
        row.find('.gl-container').hide();
        row.find('.gl-selector').removeAttr('required').val('');
        row.find('.inventory-msg').show();
    }
}

function calc(el) {
    const tr = $(el).closest('tr');
    const q = parseFloat(tr.find('.qty').val()) || 0;
    const p = parseFloat(tr.find('.prc').val()) || 0;
    tr.find('.row-tot').text((q * p).toLocaleString());
}
</script>

<?php include '../../includes/footer.php'; ?>