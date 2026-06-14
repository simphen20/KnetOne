<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$error = '';
$success = '';
$view_receipts = []; // Array to hold multi-receipt data for preview
$processed_receipt_ids = []; // Array to track newly generated record IDs for multi-print
$grand_total_payment = 0;

/*
|--------------------------------------------------------------------------
| POST RECEIPT (MULTI-INVOICE PROCESSING LAYER)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_receipt'])) {

    $receipt_number = trim($_POST['receipt_number'] ?? '');
    $selected_invoices = $_POST['invoice_ids'] ?? []; // Array of checked invoice IDs
    $account_code   = $_POST['target_account'] ?? '';
    $account_name   = $_POST['account_name'] ?? '';
    $receipt_date   = $_POST['receipt_date'] ?? date('Y-m-d');
    $allocated_amounts = $_POST['allocated_amounts'] ?? []; // Array of user-input amounts per invoice

    if ($receipt_number === '' || empty($selected_invoices) || $account_code === '') {
        $error = "All required fields must be filled and at least one invoice must be selected.";
    } else {

        // Check if the unique receipt base reference number has been used already
        $check = $conn->prepare("SELECT id FROM receipts WHERE receipt_number = ?");
        $check->bind_param("s", $receipt_number);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $error = "Receipt reference group already exists.";
        } else {

            $conn->begin_transaction();
            try {
                $loop_count = 0;

                foreach ($selected_invoices as $invoice_id) {
                    $invoice_id = intval($invoice_id);
                    $amount = floatval($allocated_amounts[$invoice_id] ?? 0);

                    if ($amount <= 0) continue; // Skip unallocated rows

                    // Fetch invoice data matching original validation rule
                    $inv = $conn->prepare("
                        SELECT si.*, mc.full_name
                        FROM sales_invoices si
                        JOIN members_clients mc ON si.member_id = mc.id
                        WHERE si.id = ?
                    ");
                    $inv->bind_param("i", $invoice_id);
                    $inv->execute();
                    $invoice = $inv->get_result()->fetch_assoc();

                    if (!$invoice) {
                        throw new Exception("Invoice ID $invoice_id not found.");
                    }

                    // Balance safety calculation formula (exact original query logic)
                    $bal = $conn->prepare("
                        SELECT si.amount - IFNULL(SUM(r.amount),0) AS balance
                        FROM sales_invoices si
                        LEFT JOIN receipts r ON r.invoice_id = si.id
                        WHERE si.id = ?
                        GROUP BY si.id
                    ");
                    $bal->bind_param("i", $invoice_id);
                    $bal->execute();
                    $balance = $bal->get_result()->fetch_assoc()['balance'] ?? 0;

                    if ($amount > $balance) {
                        throw new Exception("Allocated amount for invoice {$invoice['invoice_number']} exceeds outstanding balance.");
                    }

                    // Differentiate actual internal multi-receipt sequence numbers
                    $unique_receipt_line_number = ($loop_count === 0) ? $receipt_number : $receipt_number . "-" . $loop_count;

                    /*
                    |--------------------------------------------------------------------------
                    | INSERT RECEIPT ROW
                    |--------------------------------------------------------------------------
                    */
                    $stmt = $conn->prepare("
                        INSERT INTO receipts
                        (receipt_number, invoice_id, receipt_date, member_id, amount, payment_method, account_code, created_by)
                        VALUES (?, ?, ?, ?, ?, 'CASH/BANK', ?, ?)
                    ");

                    $stmt->bind_param(
                        "sisidss",
                        $unique_receipt_line_number,
                        $invoice_id,
                        $receipt_date,
                        $invoice['member_id'],
                        $amount,
                        $account_code,
                        $_SESSION['user_id']
                    );
                    $stmt->execute();
                    $inserted_receipt_id = $conn->insert_id;
                    $processed_receipt_ids[] = $inserted_receipt_id; // Store for batch printing

                    /*
                    |--------------------------------------------------------------------------
                    | DOUBLE ENTRY JOURNAL (RUNNING FORMULAS PRESERVED PER INVOICE ALLOCATION)
                    |--------------------------------------------------------------------------
                    */
                    $reference = $unique_receipt_line_number;

                    // DR Cash/Bank
                    $dr = $conn->prepare("
                        INSERT INTO journal_entries
                        (transaction_date, account_code, gl_code, account_name, debit, credit, description, transaction_type, reference, member_id)
                        VALUES (?, ?, ?, ?, ?, 0, ?, 'RECEIPT', ?, ?)
                    ");

                    $desc1 = "Receipt $unique_receipt_line_number from {$invoice['full_name']}";

                    $dr->bind_param(
                        "ssssdsis",
                        $receipt_date,
                        $account_code,
                        $account_code,
                        $account_name,
                        $amount,
                        $desc1,
                        $reference,
                        $invoice['member_id']
                    );
                    $dr->execute();

                    // CR Accounts Receivable
                    $ar_gl = '16000';
                    $ar_name = 'Accounts Receivable';

                    $cr = $conn->prepare("
                        INSERT INTO journal_entries
                        (transaction_date, account_code, gl_code, account_name, debit, credit, description, transaction_type, reference, member_id)
                        VALUES (?, ?, ?, ?, 0, ?, ?, 'RECEIPT', ?, ?)
                    ");

                    $desc2 = "Settlement Invoice {$invoice['invoice_number']}";

                    $cr->bind_param(
                        "ssssdssi",
                        $receipt_date,
                        $ar_gl,
                        $ar_gl,
                        $ar_name,
                        $amount,
                        $desc2,
                        $reference,
                        $invoice['member_id']
                    );
                    $cr->execute();

                    // Track records for preview structure output
                    $view_receipts[] = [
                        'id' => $inserted_receipt_id,
                        'receipt_number' => $unique_receipt_line_number,
                        'full_name' => $invoice['full_name'],
                        'invoice_number' => $invoice['invoice_number'],
                        'amount' => $amount
                    ];

                    $grand_total_payment += $amount; // Add to grand total counter
                    $loop_count++;
                }

                if ($loop_count > 0) {
                    $conn->commit();
                    $success = "Consolidated receipts posted successfully across " . $loop_count . " invoices.";
                } else {
                    $conn->rollback();
                    $error = "No transaction modifications performed. Amounts allocated must be greater than zero.";
                }

            } catch (Exception $e) {
                $conn->rollback();
                $error = $e->getMessage();
                $view_receipts = [];
                $processed_receipt_ids = [];
                $grand_total_payment = 0;
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| RETRIEVE PENDING INVOICES DATA PACKETS
|--------------------------------------------------------------------------
*/
$raw_invoices = $conn->query("
    SELECT si.id, si.invoice_number, si.amount, si.member_id, mc.full_name,
    (si.amount - IFNULL((SELECT SUM(amount) FROM receipts r WHERE r.invoice_id = si.id),0)) AS balance
    FROM sales_invoices si
    JOIN members_clients mc ON mc.id = si.member_id
    HAVING balance > 0
    ORDER BY mc.full_name ASC, si.invoice_date DESC
");

// Build multi-dimensional arrays grouping pending items per member
$client_groups = [];
$invoice_data_map = [];

while ($row = $raw_invoices->fetch_assoc()) {
    $mid = $row['member_id'];
    if (!isset($client_groups[$mid])) {
        $client_groups[$mid] = [
            'name' => $row['full_name'],
            'invoices' => []
        ];
    }
    $client_groups[$mid]['invoices'][] = $row;
    $invoice_data_map[$row['id']] = $row;
}

/*
|--------------------------------------------------------------------------
| ACCOUNTS
|--------------------------------------------------------------------------
*/
$accounts = $conn->query("
    SELECT account_code, account_name
    FROM chart_of_accounts
    WHERE account_code BETWEEN '17000' AND '17210'
");
?>

<?php include '../../includes/header.php'; ?>
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content p-4 bg-light">
<div class="container-fluid">

<h3 class="text-primary fw-bold mb-3">Receipt Voucher</h3>

<?php if ($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<div class="row">

<div class="col-md-7">
<div class="card shadow">
<div class="card-body">

<form method="POST" id="receiptForm">

    <div class="mb-3">
        <label class="fw-bold">Step 1: Select Member / Client</label>
        <select id="client_select" class="form-control" required>
            <option value="">-- Choose Client (Only showing clients with outstanding balances) --</option>
            <?php foreach ($client_groups as $mid => $data): ?>
                <option value="<?= $mid ?>"><?= htmlspecialchars($data['name']) ?> (<?= count($data['invoices']) ?> Pending)</option>
            <?php endforeach; ?>
        </select>
    </div>

    <div id="invoice_selection_zone" class="mb-3 d-none">
        <label class="fw-bold d-block mb-2">Step 2: Check Outstanding Invoices to Apply Payment</label>
        
        <div class="mb-2">
            <input type="text" id="invoice_search" class="form-control form-control-sm bg-light" 
                   placeholder="Type to quick filter among this client's invoices...">
        </div>

        <div class="table-responsive border rounded bg-white p-2" style="max-height: 280px; overflow-y: auto;">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light sticky-top">
                    <tr>
                        <th width="10%">Select</th>
                        <th>Invoice Number</th>
                        <th class="text-end">Pending Balance</th>
                        <th width="30%" class="text-end">Payment Allocation</th>
                    </tr>
                </thead>
                <tbody id="invoice_rows_container">
                </tbody>
            </table>
        </div>
    </div>

    <div class="mb-2">
        <label>Receipt No Base Reference</label>
        <input name="receipt_number" class="form-control" value="REC-<?= date('YmdHis') ?>" required>
    </div>

    <div class="mb-2">
        <label>Date</label>
        <input type="date" name="receipt_date" class="form-control" value="<?= date('Y-m-d') ?>">
    </div>

    <div class="mb-3">
        <label class="fw-bold text-success">Total Receipt Value Collective Summary</label>
        <input type="number" id="total_display_amount" class="form-control bg-dark text-warning fw-bold fs-5" value="0.00" readonly>
    </div>

    <div class="mb-3">
        <label>Target Cash/Bank Account</label>
        <select name="target_account" id="acc" class="form-control" required>
            <option value="">Select Account</option>
            <?php while($a=$accounts->fetch_assoc()): ?>
                <option value="<?= $a['account_code'] ?>" data-name="<?= $a['account_name'] ?>">
                    <?= $a['account_code'] ?> - <?= $a['account_name'] ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <input type="hidden" name="account_name" id="account_name">

    <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold" name="post_receipt">
        Post Consolidated Receipt
    </button>

</form>

</div>
</div>
</div>

<div class="col-md-5">

<?php if (!empty($view_receipts)): ?>

    <div class="card shadow border-success mb-3">
        <div class="card-header bg-success text-white py-2 fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-print me-1"></i> Batch Processing Summary</span>
            <span class="badge bg-white text-success">Success</span>
        </div>
        <div class="card-body">
            <h5 class="fw-bold text-dark mb-1">MMI CFMS</h5>
            <p class="text-muted small mb-3">Client: <strong><?= htmlspecialchars($view_receipts[0]['full_name']) ?></strong></p>
            
            <div class="table-responsive">
                <table class="table table-sm table-striped border align-middle mb-3">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt No</th>
                            <th>Invoice Reference</th>
                            <th class="text-end">Allocated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($view_receipts as $vr): ?>
                            <tr>
                                <td><code><?= $vr['receipt_number'] ?></code></td>
                                <td><?= htmlspecialchars($vr['invoice_number']) ?></td>
                                <td class="text-end fw-semibold"><?= number_format($vr['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-dark">
                            <td colspan="2" class="fw-bold text-end text-warning text-uppercase">Grand Total Payment:</td>
                            <td class="text-end fw-bold text-warning fs-5"><?= number_format($grand_total_payment, 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <a class="btn btn-dark btn-lg w-100 fw-bold shadow-sm" 
               href="view_print.php?batch_ids=<?= implode(',', $processed_receipt_ids) ?>&grand_total=<?= $grand_total_payment ?>" 
               target="_blank">
               <i class="fas fa-print me-1"></i> Print All Vouchers Combined (One Page)
            </a>
        </div>
    </div>

<?php else: ?>
    <div class="alert alert-info">
        Batch processing layout validation streams will populate confirmation receipts here dynamically upon entry verification.
    </div>
<?php endif; ?>

</div>

</div>
</div>
</div>

<script>
// Structural Object containing deep relational nested structures securely parsed via backend allocations
const dataGroups = <?= json_encode($client_groups) ?>;

// Handle contextual changes based on selected Client matching
document.getElementById('client_select').addEventListener('change', function() {
    const clientId = this.value;
    const selectionZone = document.getElementById('invoice_selection_zone');
    const rowsContainer = document.getElementById('invoice_rows_container');
    
    // Clear total aggregate balance values tracking rows changes
    document.getElementById('total_display_amount').value = "0.00";
    rowsContainer.innerHTML = "";
    document.getElementById('invoice_search').value = "";

    if (clientId === "" || !dataGroups[clientId]) {
        selectionZone.classList.add('d-none');
        return;
    }

    // Populate rows based on structural matching allocations arrays
    const targetGroup = dataGroups[clientId];
    targetGroup.invoices.forEach(function(inv) {
        const row = document.createElement('tr');
        row.className = "invoice-item-row";
        
        row.innerHTML = `
            <td>
                <input type="checkbox" name="invoice_ids[]" value="${inv.id}" class="form-check-input row-checkbox" data-id="${inv.id}">
            </td>
            <td class="invoice-search-text fw-medium text-dark">${inv.invoice_number}</td>
            <td class="text-end text-danger fw-bold">${parseFloat(inv.balance).toFixed(2)}</td>
            <td>
                <input type="number" name="allocated_amounts[${inv.id}]" id="input_amount_${inv.id}" 
                       class="form-control form-control-sm text-end allocation-input" 
                       data-balance="${inv.balance}" data-id="${inv.id}" step="0.01" min="0" max="${inv.balance}" readonly disabled>
            </td>
        `;
        rowsContainer.appendChild(row);
    });

    // Reattach structural execution tracking listeners
    attachLiveCalculationHooks();
    selectionZone.classList.remove('d-none');
});

function attachLiveCalculationHooks() {
    const checkboxes = document.querySelectorAll('.row-checkbox');
    
    checkboxes.forEach(function(cb) {
        cb.addEventListener('change', function() {
            const id = this.dataset.id;
            const allocationField = document.getElementById('input_amount_' + id);
            
            if (this.checked) {
                allocationField.removeAttribute('disabled');
                allocationField.removeAttribute('readonly');
                // Automatically default to full amount balance configuration formula
                allocationField.value = parseFloat(allocationField.dataset.balance).toFixed(2);
            } else {
                allocationField.value = "";
                allocationField.setAttribute('disabled', 'true');
                allocationField.setAttribute('readonly', 'true');
            }
            calculateCollectiveSumTotal();
        });
    });

    const inputs = document.querySelectorAll('.allocation-input');
    inputs.forEach(function(inp) {
        inp.addEventListener('input', function() {
            const maxVal = parseFloat(this.dataset.balance);
            let currentVal = parseFloat(this.value) || 0;
            
            if (currentVal > maxVal) {
                alert("Value entry configuration restriction error: Allocated amounts cannot scale over verified open parameters.");
                this.value = maxVal.toFixed(2);
            }
            calculateCollectiveSumTotal();
        });
    });
}

function calculateCollectiveSumTotal() {
    const activeInputs = document.querySelectorAll('.allocation-input:not([disabled])');
    let runningSum = 0;
    
    activeInputs.forEach(function(element) {
        runningSum += parseFloat(element.value) || 0;
    });
    
    document.getElementById('total_display_amount').value = runningSum.toFixed(2);
}

// Inline content matching search bar targeting selected active dataset matrix variables
document.getElementById('invoice_search').addEventListener('input', function() {
    const filterText = this.value.toLowerCase();
    const rows = document.querySelectorAll('.invoice-item-row');

    rows.forEach(function(row) {
        const textValue = row.querySelector('.invoice-search-text').textContent.toLowerCase();
        if (textValue.includes(filterText)) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
});

document.getElementById('acc').addEventListener('change', function() {
    document.getElementById('account_name').value = this.options[this.selectedIndex].dataset.name || "";
});
</script>

<?php include '../../includes/footer.php'; ?>