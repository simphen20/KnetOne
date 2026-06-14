<?php
/**
 * modules/inventory/stock_issue_note.php
 * Stock Issue Note - BEAUTY + FULL DOUBLE ENTRY + REQUESTED BY LOGIC
 */

require_once '../../includes/auth.php';
require_once '../../config/db.php';

$error = '';
$success = '';
$valuation_method = get_config('stock_valuation_method', 'Weighted_Average');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $requisition_id = intval($_POST['requisition_id'] ?? 0);
    $item_id        = intval($_POST['item_id'] ?? 0);
    $quantity       = floatval($_POST['quantity'] ?? 0);
    $issue_date     = $_POST['issue_date'] ?? date('Y-m-d');
    $received_by    = trim($_POST['received_by'] ?? '');
    $requested_by   = trim($_POST['requested_by_name'] ?? '');

    if ($item_id > 0 && $quantity > 0) {

        /*
        -----------------------------------------
        STOCK LEDGER CHECK (REAL BALANCE)
        -----------------------------------------
        */
        $ledger_query = "
            SELECT 
                ii.item_name,
                ii.unit_cost,
                COALESCE(SUM(
                    CASE
                        WHEN sm.movement_type IN ('Receipt','Adjustment') THEN sm.quantity
                        WHEN sm.movement_type IN ('Issue','WriteOff') THEN -sm.quantity
                        ELSE 0
                    END
                ),0) AS calculated_balance
            FROM inventory_items ii
            LEFT JOIN stock_movements sm ON ii.id = sm.item_id
            WHERE ii.id = ?
            GROUP BY ii.id
        ";

        $stmt_ledger = $conn->prepare($ledger_query);
        $stmt_ledger->bind_param("i", $item_id);
        $stmt_ledger->execute();
        $ledger_data = $stmt_ledger->get_result()->fetch_assoc();

        $available = $ledger_data['calculated_balance'] ?? 0;

        if ($ledger_data && $available >= $quantity) {

            $unit_cost   = $ledger_data['unit_cost'];
            $total_value = $unit_cost * $quantity;
            $reference   = 'ISSUE-' . date('YmdHis');
            $user_id     = $_SESSION['user_id'] ?? 0;

            $conn->begin_transaction();

            try {
                /*
                -----------------------------------------
                1. STOCK MOVEMENT INSERT
                -----------------------------------------
                */
                // Notes include both the recipient and the original requester
                $notes = "Received By: {$received_by} | Requested By: {$requested_by}";

                $stmt = $conn->prepare("
                    INSERT INTO stock_movements (
                        movement_date,
                        movement_type,
                        item_id,
                        quantity,
                        unit_cost,
                        reference,
                        created_by,
                        notes
                    )
                    VALUES (?, 'Issue', ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param("siddsis", $issue_date, $item_id, $quantity, $unit_cost, $reference, $user_id, $notes);
                $stmt->execute();

                /*
                -----------------------------------------
                2. UPDATE STOCK BALANCE
                -----------------------------------------
                */
                $update_stock = $conn->prepare("UPDATE inventory_items SET quantity = quantity - ? WHERE id = ?");
                $update_stock->bind_param("di", $quantity, $item_id);
                $update_stock->execute();

                /*
                -----------------------------------------
                3. FINANCIAL INTEGRATION (DOUBLE ENTRY)
                -----------------------------------------
                */
                $j_stmt = $conn->prepare("INSERT INTO journal_entries (transaction_date, gl_code, account_code, account_name, debit, credit, description, reference, member_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $zero = 0.00;
                $expense_gl = '50001';
                $expense_name = 'Stock consumed Expense';
                $credit_gl = '15110';
                $credit_name = 'Stock inflow'; // As requested per your accounting setup
                $journal_desc = "Stock Issue: " . $ledger_data['item_name'] . " (Qty: $quantity) - Req: $requested_by";

                // DEBIT: Stock Consumed Expense
                $j_stmt->bind_param("ssssddssi", $issue_date, $expense_gl, $expense_gl, $expense_name, $total_value, $zero, $journal_desc, $reference, $user_id);
                $j_stmt->execute();

                // CREDIT: Stock Relief (GL 15110)
                $j_stmt->bind_param("ssssddssi", $issue_date, $credit_gl, $credit_gl, $credit_name, $zero, $total_value, $journal_desc, $reference, $user_id);
                $j_stmt->execute();

                /*
                -----------------------------------------
                4. CLOSE REQUISITION
                -----------------------------------------
                */
                if ($requisition_id > 0) {
                    $upd_req = $conn->prepare("UPDATE stock_requisitions SET status = 'Issued' WHERE id = ?");
                    $upd_req->bind_param("i", $requisition_id);
                    $upd_req->execute();
                }

                $conn->commit();
                $success = "<strong>Success!</strong><br>Stock issue completed and posted to Journal.<br>Ref: <strong>{$reference}</strong>";

            } catch (Exception $e) {
                $conn->rollback();
                $error = "Transaction failed: " . $e->getMessage();
            }

        } else {
            $error = "Insufficient stock available. Ledger balance: " . number_format($available, 2);
        }

    } else {
        $error = "Invalid input. Please check item selection and quantity.";
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="text-primary fw-bold mb-0">
            <i class="fas fa-file-export me-2"></i>Stock Issue Note
        </h3>
        <p class="text-muted small mb-0">Postings: Debit 50001 / Credit 15110</p>
    </div>

    <div class="text-end">
        <span class="badge bg-white text-primary border shadow-sm p-2 px-3">
            <i class="fas fa-calculator me-1"></i>
            <?= htmlspecialchars($valuation_method) ?>
        </span>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger border-0 shadow-sm">
    <i class="fas fa-exclamation-triangle me-2"></i> <?= $error ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success border-0 shadow-sm">
    <i class="fas fa-check-circle me-2"></i> <?= $success ?>
</div>
<?php endif; ?>

<div class="row">

<div class="col-lg-8">
<div class="card border-0 shadow-sm rounded-4">

<div class="card-header bg-white py-3 border-bottom">
    <h6 class="fw-bold mb-0">
        <i class="fas fa-pen-nib me-2 text-warning"></i> Issue Transaction Details
    </h6>
</div>

<div class="card-body p-4">

<form method="POST">

<div class="mb-3">
<label class="form-label fw-bold">Link to Requisition</label>
<select name="requisition_id" class="form-select" onchange="autoFillFromRequisition(this)">
    <option value="">-- Manual Outflow --</option>
    <?php
    $reqs = $conn->query("
    SELECT 
        sr.id, sr.requisition_number, sr.department, sr.quantity,
        ii.id AS item_id, ii.item_name,
        COALESCE(u.full_name, u.username) AS requester_name
    FROM stock_requisitions sr
    JOIN inventory_items ii ON sr.item_id = ii.id
    LEFT JOIN users u ON sr.requested_by = u.id
    WHERE sr.status='Pending'
    ORDER BY sr.id DESC
    ");

    while ($r = $reqs->fetch_assoc()):
    ?>
    <option value="<?= $r['id'] ?>" 
            data-itemid="<?= $r['item_id'] ?>" 
            data-qty="<?= $r['quantity'] ?>" 
            data-dept="<?= htmlspecialchars($r['department']) ?>" 
            data-requester="<?= htmlspecialchars($r['requester_name']) ?>">
        <?= $r['requisition_number'] ?> | <?= $r['item_name'] ?> | Req: <?= $r['requester_name'] ?>
    </option>
    <?php endwhile; ?>
</select>
</div>

<div class="mb-3">
<label class="form-label fw-bold">Item to Issue</label>
<select name="item_id" id="item_id" class="form-select" required>
    <option value="">Select Item</option>
    <?php
    $items = $conn->query("SELECT id, item_code, item_name, quantity FROM inventory_items ORDER BY item_name");
    while($item = $items->fetch_assoc()):
    ?>
    <option value="<?= $item['id'] ?>">
        <?= $item['item_code'] ?> - <?= $item['item_name'] ?> (Avail: <?= number_format($item['quantity'],2) ?>)
    </option>
    <?php endwhile; ?>
</select>
</div>

<div class="row">
    <div class="col-md-6">
        <label class="form-label fw-bold">Quantity</label>
        <input type="number" step="0.01" name="quantity" id="quantity" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label class="form-label fw-bold">Issue Date</label>
        <input type="date" name="issue_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
    </div>
</div>

<div class="mt-3">
    <label class="form-label fw-bold">Received By (Department/Person)</label>
    <input type="text" name="received_by" id="received_by" class="form-control" required>
</div>

<div class="mt-3">
    <label class="form-label fw-bold">Requested By</label>
    <input type="text" name="requested_by_name" id="requested_by_name" class="form-control" readonly>
</div>

<button class="btn btn-warning mt-4 px-5 fw-bold text-dark">
    <i class="fas fa-check-circle me-2"></i> Process Issue
</button>

</form>

</div>
</div>
</div>

<div class="col-lg-4">
    <div class="card border-0 shadow-sm bg-dark text-white rounded-4 mb-4">
        <div class="card-body text-center p-4">
            <i class="fas fa-exchange-alt fa-3x text-warning mb-3"></i>
            <h5 class="fw-bold">Journal Entry</h5>
            <p class="small mb-0"><strong>Debit:</strong> 50001 (Expense)</p>
            <p class="small mb-0"><strong>Credit:</strong> 15110 (Inventory Relief)</p>
        </div>
    </div>
</div>

</div>
</div>
</div>

<script>
function autoFillFromRequisition(select){
    const opt = select.options[select.selectedIndex];

    if(!opt.value){
        document.getElementById('item_id').value = '';
        document.getElementById('quantity').value = '';
        document.getElementById('received_by').value = '';
        document.getElementById('requested_by_name').value = '';
        return;
    }

    document.getElementById('item_id').value = opt.getAttribute('data-itemid');
    document.getElementById('quantity').value = opt.getAttribute('data-qty');
    document.getElementById('received_by').value = opt.getAttribute('data-dept');
    document.getElementById('requested_by_name').value = opt.getAttribute('data-requester');
}
</script>

<style>
.main-content{background:#f4f7f6;min-height:100vh}
.card{border-radius:15px}
.form-control,.form-select{height:45px}
.btn-warning:hover { transform: translateY(-2px); transition: 0.2s; }
</style>

<?php include '../../includes/footer.php'; ?>