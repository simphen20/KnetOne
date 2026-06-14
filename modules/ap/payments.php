<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$success = '';
$error = '';

/*
|--------------------------------------------------------------------------
| POST PAYMENT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_payment'])) {

    $id = intval($_POST['invoice_id'] ?? 0);
    $source_account = trim($_POST['source_account'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $date = $_POST['payment_date'] ?? date('Y-m-d');

    if ($id <= 0 || $amount <= 0 || empty($source_account)) {
        $error = "Please select invoice, account and valid amount.";
    } else {

        // Fetch invoice
        $inv = $conn->prepare("
            SELECT vi.*, s.supplier_name
            FROM vendor_invoices vi
            LEFT JOIN suppliers s ON vi.supplier_id = s.id
            WHERE vi.id = ?
        ");

        $inv->bind_param("i", $id);
        $inv->execute();
        $invoice = $inv->get_result()->fetch_assoc();

        if (!$invoice) {
            $error = "Invoice not found.";
        } else {

            $reference = 'VENDOR-INV-' . $invoice['invoice_number'];

            /*
            |--------------------------------------------------------------------------
            | CHECK PREVIOUS PAYMENTS
            |--------------------------------------------------------------------------
            | Uses Trade Payables account (21110)
            */
            $paid_stmt = $conn->prepare("
                SELECT COALESCE(SUM(debit),0) AS paid
                FROM journal_entries
                WHERE reference = ?
                AND account_code = '21110'
            ");

            $paid_stmt->bind_param("s", $reference);
            $paid_stmt->execute();

            $paid = $paid_stmt->get_result()->fetch_assoc()['paid'] ?? 0;
            $balance = $invoice['total_amount'] - $paid;

            if ($amount > $balance) {
                $error = "Amount exceeds outstanding balance.";
            } else {

                try {

                    /*
                    |--------------------------------------------------------------------------
                    | JOURNAL HEADER DATA
                    |--------------------------------------------------------------------------
                    */
                    $journal_data = [
                        'date' => $date,
                        'reference' => $reference,
                        'transaction_type' => 'VENDOR_PAYMENT',
                        'description' => 'Vendor payment for Invoice #' . $invoice['invoice_number']
                    ];

                    /*
                    |--------------------------------------------------------------------------
                    | DOUBLE ENTRY
                    |--------------------------------------------------------------------------
                    | DR Trade Payables
                    | CR Cash/Bank
                    */
                    $lines = [

                        // Debit Trade Payables
                        [
                            'account_code' => '21110',
                            'debit' => $amount,
                            'credit' => 0,
                            'description' => 'Settlement of vendor invoice',
                            'supplier_name' => $invoice['supplier_name'],
                            'supplier_code' => $invoice['supplier_id']
                        ],

                        // Credit Bank/Cash
                        [
                            'account_code' => $source_account,
                            'debit' => 0,
                            'credit' => $amount,
                            'description' => 'Cash/Bank payment to supplier',
                            'supplier_name' => $invoice['supplier_name'],
                            'supplier_code' => $invoice['supplier_id']
                        ]
                    ];

                    $result = post_journal($journal_data, $lines);

                    if (!$result['status']) {
                        throw new Exception($result['message']);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | UPDATE INVOICE STATUS
                    |--------------------------------------------------------------------------
                    */
                    $new_paid = $paid + $amount;

                    if ($new_paid >= $invoice['total_amount']) {
                        $status = 'Paid';
                    } elseif ($new_paid > 0) {
                        $status = 'Partially Paid';
                    } else {
                        $status = 'Unpaid';
                    }

                    $update = $conn->prepare("
                        UPDATE vendor_invoices
                        SET status = ?
                        WHERE id = ?
                    ");

                    $update->bind_param("si", $status, $id);
                    $update->execute();

                    $success = "Vendor payment posted successfully.";

                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content p-4 bg-light">
<div class="container-fluid">

    <h2 class="text-primary fw-bold mb-4">
        <i class="fas fa-money-check-alt me-2"></i>
        Vendor Payment Module
    </h2>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card shadow border-0">
        <div class="card-body">

            <form method="POST">

                <!-- Invoice Selection -->
                <div class="mb-3">
                    <label class="fw-bold small">Select Invoice</label>

                    <select 
                        name="invoice_id" 
                        id="invoice_id"
                        class="form-select"
                        onchange="loadInvoice(this.value)"
                        required
                    >
                        <option value="">-- Select Invoice --</option>

                        <?php
                        $q = $conn->query("
                            SELECT vi.id,
                                   vi.invoice_number,
                                   vi.total_amount,
                                   s.supplier_name
                            FROM vendor_invoices vi
                            LEFT JOIN suppliers s 
                                ON vi.supplier_id = s.id
                            WHERE vi.status != 'Paid'
                            ORDER BY vi.invoice_date DESC
                        ");

                        while ($r = $q->fetch_assoc()) {
                            echo "
                            <option value='{$r['id']}'>
                                INV {$r['invoice_number']} 
                                - {$r['supplier_name']} 
                                - " . number_format($r['total_amount'],2) . "
                            </option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- Invoice Details -->
                <div id="invoice_info"></div>

                <!-- Payment Account -->
                <div class="mb-3">
                    <label class="fw-bold small">Cash/Bank Account</label>

                    <select name="source_account" class="form-select" required>
                        <option value="">-- Select Account --</option>

                        <?php
                        $accounts = $conn->query("
                            SELECT account_code, account_name
                            FROM chart_of_accounts
                            WHERE account_code LIKE '17%'
                            ORDER BY account_code ASC
                        ");

                        while ($acc = $accounts->fetch_assoc()) {
                            echo "
                            <option value='{$acc['account_code']}'>
                                {$acc['account_code']} - {$acc['account_name']}
                            </option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- Amount -->
                <div class="mb-3">
                    <label class="fw-bold small">Amount to Pay</label>
                    <input 
                        type="number"
                        step="0.01"
                        name="amount"
                        id="amount"
                        class="form-control"
                        required
                    >
                </div>

                <!-- Date -->
                <div class="mb-3">
                    <label class="fw-bold small">Payment Date</label>
                    <input 
                        type="date"
                        name="payment_date"
                        class="form-control"
                        value="<?= date('Y-m-d') ?>"
                    >
                </div>

                <button 
                    type="submit"
                    name="post_payment"
                    class="btn btn-primary w-100"
                >
                    Post Payment
                </button>

            </form>

        </div>
    </div>
</div>
</div>


<script>
function loadInvoice(id){

    if(!id){
        document.getElementById('invoice_info').innerHTML = '';
        return;
    }

    fetch('get_invoice.php?invoice_id=' + id)
    .then(response => response.json())
    .then(data => {

        if(data.success){

            document.getElementById('invoice_info').innerHTML = `
                <div class="alert alert-info">
                    <strong>Supplier:</strong> ${data.supplier_name}<br>
                    <strong>Invoice No:</strong> ${data.invoice_no}<br>
                    <strong>Total Amount:</strong> ${parseFloat(data.total_amount).toLocaleString()}<br>
                    <strong>Paid:</strong> ${parseFloat(data.paid).toLocaleString()}<br>
                    <strong>Outstanding Balance:</strong> 
                    <span class="text-danger fw-bold">
                        ${parseFloat(data.balance).toLocaleString()}
                    </span>
                </div>
            `;

            document.getElementById('amount').value = data.balance;
            document.getElementById('amount').max = data.balance;
        }
    });
}
</script>

<?php include '../../includes/footer.php'; ?>