<?php
/**
 * modules/assets/assets.php 
 * Fixed Asset Registration - Bulk Receipt with Individual Tracking
 * Integrated with Journal Entries and Vendor Invoices
 */
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = ''; 
$success = '';
$po_id = intval($_GET['po_id'] ?? 0);

// 1. Fetch COA for Asset Accounts (Filter for Fixed Assets)
$coa_query = $conn->query("SELECT account_code, account_name FROM chart_of_accounts WHERE account_code BETWEEN '11001' AND '11899' ORDER BY account_code ASC");
$coa_options = $coa_query->fetch_all(MYSQLI_ASSOC);

// 2. Fetch PO Header, Items, and Vendor Info
$po_items = [];
$supplier_name = 'N/A';
$supplier_id = 0;
$po_ref = '';

if ($po_id > 0) {
    $sql = "SELECT h.supplier_id, h.po_number, s.supplier_name, i.service_name, i.ordered_qty, i.unit_price, i.line_total 
            FROM purchase_orders h
            JOIN purchase_order_items i ON h.id = i.po_id
            LEFT JOIN suppliers s ON h.supplier_id = s.id
            WHERE h.id = ? AND h.status != 'Received'";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $po_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $po_items[] = $row;
        $supplier_name = $row['supplier_name'];
        $supplier_id = $row['supplier_id'];
        $po_ref = $row['po_number'];
    }
}

/* ===============================
    PROCESS BULK FORM SUBMISSION
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_assets_bulk'])) {
    $assets_units = $_POST['units'] ?? [];
    $user_id = $_SESSION['user_id'] ?? 0;
    $total_acquisition_cost = 0;
    $category_totals = []; 

    $conn->begin_transaction();
    try {
        if (empty($assets_units)) throw new Exception("No asset units found to register.");

        foreach ($assets_units as $unit) {
            $cost = floatval($unit['cost']);
            $gl_code = $unit['gl_code'];
            $acc_name = $unit['acc_name'];
            $category = $unit['category'];
            
            $total_acquisition_cost += $cost;

            // Grouping logic for Summarized Posting
            if (!isset($category_totals[$gl_code])) {
                $category_totals[$gl_code] = [
                    'name' => $acc_name,
                    'total' => 0,
                    'desc' => "Fixed Asset Acquisition - " . $category
                ];
            }
            $category_totals[$gl_code]['total'] += $cost;

            // Generate unique Asset Code
            $year = date('Y');
            $q = $conn->query("SELECT COUNT(*) as cnt FROM assets WHERE asset_code LIKE 'FA/$year/%'");
            $cnt = ($q ? $q->fetch_assoc()['cnt'] : 0) + 1;
            $new_asset_code = "FA/$year/" . str_pad($cnt, 4, '0', STR_PAD_LEFT);

            // 1. Insert into Assets Table
            $stmt_asset = $conn->prepare("INSERT INTO assets (asset_code, asset_description, asset_category, gl_code, account_name, purchase_date, cost_value, salvage_value, useful_life_years, location, supplier_id, purchase_order_id, status) VALUES (?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, 'Active')");
            
            $full_desc = $unit['description'] . " [SN: " . ($unit['mfg_serial'] ?: 'N/A') . "]";
            $salvage = 0; $life = 5;
            
            $stmt_asset->bind_param("sssssddisii", $new_asset_code, $full_desc, $category, $gl_code, $acc_name, $cost, $salvage, $life, $unit['location'], $supplier_id, $po_id);
            $stmt_asset->execute();
        }

        // 2. Double Entry Posting (Summarized)
        $j_stmt = $conn->prepare("INSERT INTO journal_entries (transaction_date, gl_code, account_code, account_name, debit, credit, description, reference, member_id) VALUES (CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?)");
        $ref = 'ASSET-REG-' . ($po_ref ?: 'BULK');
        $zero = 0.00;

        foreach ($category_totals as $gl => $data) {
            $j_stmt->bind_param("sssddssi", $gl, $gl, $data['name'], $data['total'], $zero, $data['desc'], $ref, $user_id);
            $j_stmt->execute();
        }

        // CREDIT Trade Payables
        $cr_gl = '21110'; $cr_name = 'Trade Payables';
        $summary_desc = "Fixed Asset Acquisition via PO: $po_ref";
        $j_stmt->bind_param("sssddssi", $cr_gl, $cr_gl, $cr_name, $zero, $total_acquisition_cost, $summary_desc, $ref, $user_id);
        $j_stmt->execute();

        // 3. Insert into vendor_invoices (7 variables matched to "siidssi")
        $inv_sql = "INSERT INTO vendor_invoices (invoice_number, supplier_id, grn_id, invoice_date, due_date, total_amount, description, po_number, status, created_by) 
                    VALUES (?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), ?, ?, ?, 'Unpaid', ?)";
        
        $inv_stmt = $conn->prepare($inv_sql);
        if (!$inv_stmt) throw new Exception("Invoice SQL Error: " . $conn->error);

        $inv_no = "INV-FA-" . time(); 
        // s (inv_no), i (supplier), i (grn), d (amount), s (desc), s (po), i (user)
        $inv_stmt->bind_param("siidssi", $inv_no, $supplier_id, $po_id, $total_acquisition_cost, $summary_desc, $po_ref, $user_id);
        $inv_stmt->execute();

        // 4. Update PO status
        $conn->query("UPDATE purchase_orders SET status = 'Received' WHERE id = $po_id");

        $conn->commit();
        $success = "✅ Registration Successful. Assets tracked individually and Vendor Invoice generated.";
        $po_items = []; 
    } catch (Exception $e) {
        $conn->rollback();
        $error = "⚠️ " . $e->getMessage();
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="d-flex justify-content-between align-items-end mb-4 bg-white p-3 rounded shadow-sm border-start border-4 border-primary">
            <div>
                <h3 class="text-primary fw-bold mb-0">Receive Fixed Asset Items</h3>
                <div class="mt-1">
                    <span class="text-muted small uppercase fw-bold">Supplier:</span> 
                    <span class="text-dark fw-bold me-3"><?= htmlspecialchars($supplier_name) ?></span>
                    <span class="text-muted small uppercase fw-bold">PO Reference:</span> 
                    <span class="badge bg-primary"><?= $po_ref ?></span>
                </div>
            </div>
            <div class="text-end">
                <a href="../inventory/received_note.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <?php if ($error): ?><div class="alert alert-danger shadow-sm border-0"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success shadow-sm border-0"><?= $success ?></div><?php endif; ?>

        <form method="POST">
            <div class="card shadow-sm border-0 mb-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark small text-uppercase">
                            <tr>
                                <th class="ps-3">Item / Description</th>
                                <th width="15%">Auto Asset Code</th>
                                <th width="20%">Category & GL Mapping</th>
                                <th width="12%" class="text-end">Unit Cost</th>
                                <th width="15%">Manufacturer SN</th>
                                <th width="15%">Deployment Location</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $row_idx = 0;
                            if (!empty($po_items)):
                            foreach ($po_items as $item): 
                                for ($i = 1; $i <= $item['ordered_qty']; $i++): 
                                    $preview_code = "FA/".date('Y')."/[AUTO]";
                            ?>
                            <tr>
                                <td class="ps-3">
                                    <input type="text" name="units[<?= $row_idx ?>][description]" class="form-control form-control-sm fw-bold border-0 bg-light" value="<?= htmlspecialchars($item['service_name']) ?> (Unit <?= $i ?>)">
                                    <input type="hidden" name="units[<?= $row_idx ?>][cost]" value="<?= $item['unit_price'] ?>">
                                    <input type="hidden" name="units[<?= $row_idx ?>][acc_name]" id="acc_name_<?= $row_idx ?>">
                                </td>
                                <td>
                                    <span class="badge bg-soft-info text-info border border-info px-2 py-1 mb-1 d-inline-block">
                                        <i class="fas fa-microchip me-1"></i> <?= $preview_code ?>
                                    </span>
                                </td>
                                <td>
                                    <select name="units[<?= $row_idx ?>][category]" class="form-select form-select-sm mb-1" required>
                                        <option value="Land">Land</option>
                                        <option value="Buildings">Buildings</option>
                                        <option value="Machinery">Machines & Equipments</option>
                                        <option value="Furniture">Furniture & Fittings</option>
                                        <option value="Computers">Computers & IT</option>
                                        <option value="Vehicles">Motor Vehicles</option>
                                        <option value="Equipments">Other Tools & Equipments</option>
                                    </select>
                                    <select name="units[<?= $row_idx ?>][gl_code]" class="form-select form-select-sm" 
                                            onchange="document.getElementById('acc_name_<?= $row_idx ?>').value = this.options[this.selectedIndex].text" required>
                                        <option value="">-- Assign GL --</option>
                                        <?php foreach($coa_options as $acc): ?>
                                            <option value="<?= $acc['account_code'] ?>"><?= $acc['account_name'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="text-end fw-bold text-primary">
                                    <?= number_format($item['unit_price'], 0) ?> <small class="text-muted">RWF</small>
                                </td>
                                <td>
                                    <input type="text" name="units[<?= $row_idx ?>][mfg_serial]" class="form-control form-control-sm" placeholder="Serial Number" value="n/a">
                                </td>
                                <td>
                                    <input type="text" name="units[<?= $row_idx ?>][location]" class="form-control form-control-sm" placeholder="Location" required>
                                </td>
                            </tr>
                            <?php $row_idx++; endfor; endforeach; ?>
                            <?php else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No items pending registration for this PO.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if (!empty($po_items)): ?>
            <div class="row align-items-center pb-5">
                <div class="col-md-6 text-muted small">
                    <i class="fas fa-info-circle me-1"></i> Submitting will track each unit in Fixed Assets and create a liability in Trade Payables.
                </div>
                <div class="col-md-6 text-end">
                    <button type="submit" name="register_assets_bulk" class="btn btn-success px-5 fw-bold shadow">
                        <i class="fas fa-file-invoice-dollar me-2"></i> Confirm Registration & Post
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<style>
    .main-content { background-color: #f8f9fa; min-height: 100vh; }
    .bg-soft-info { background-color: rgba(13, 202, 240, 0.1); }
    .table thead th { border-top: 0; padding: 15px 10px; font-weight: 700; font-size: 0.75rem; }
</style>

<?php include '../../includes/footer.php'; ?>