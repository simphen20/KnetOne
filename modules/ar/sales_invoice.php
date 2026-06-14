<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| FETCH DATA
|--------------------------------------------------------------------------
*/
$clients = $conn->query("SELECT id, full_name FROM members_clients ORDER BY full_name");

$accounts = $conn->query("
    SELECT account_code, account_name 
    FROM chart_of_accounts 
    WHERE account_code BETWEEN '40000' AND '43999'
    ORDER BY account_code
");

$taxes = $conn->query("SELECT * FROM tax_rates ORDER BY tax_rate DESC");

/*
|--------------------------------------------------------------------------
| POST INVOICE
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $member_id = intval($_POST['member_id']);
    $invoice_date = $_POST['invoice_date'];
    $tax_id = intval($_POST['tax_id']);
    $narration = trim($_POST['narration']);

    if ($member_id <= 0) {
        $error = "Please select a client.";
    } else {

        // TAX INFO
        $tax_stmt = $conn->prepare("SELECT * FROM tax_rates WHERE id=?");
        $tax_stmt->bind_param("i", $tax_id);
        $tax_stmt->execute();
        $tax = $tax_stmt->get_result()->fetch_assoc();

        $tax_rate = $tax['tax_rate'] ?? 0;
        $tax_account = $tax['tax_account_code'];

        $subtotal = 0;
        $items = [];

        /*
        |--------------------------------------------------------------------------
        | BUILD ITEMS
        |--------------------------------------------------------------------------
        */
        for ($i = 0; $i < count($_POST['qty']); $i++) {

            $qty = floatval($_POST['qty'][$i]);
            $price = floatval($_POST['price'][$i]);
            $amount = $qty * $price;

            $subtotal += $amount;

            $items[] = [
                'description' => $_POST['description'][$i],
                'qty' => $qty,
                'price' => $price,
                'amount' => $amount,
                'revenue_account' => $_POST['revenue_account'][$i]
            ];
        }

        $tax_amount = $subtotal * ($tax_rate / 100);
        $grand_total = $subtotal + $tax_amount;

        /*
        |--------------------------------------------------------------------------
        | START TRANSACTION
        |--------------------------------------------------------------------------
        */
        $conn->begin_transaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | CREATE INVOICE HEADER (UPDATED FOR DETAILED COLUMN MAPPING)
            |--------------------------------------------------------------------------
            */
            $inv_no = 'INV-' . date('YmdHis');

            // Maps parameters to fill out your financial spreadsheet variables
            $stmt = $conn->prepare("
                INSERT INTO sales_invoices
                (invoice_number, invoice_date, member_id, amount, subtotal, tax_rate, tax_amount, grand_total, balance_due, invoice_status, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Unpaid', ?)
            ");
            
            $stmt->bind_param(
                "ssidddddds", 
                $inv_no, 
                $invoice_date, 
                $member_id, 
                $grand_total,  // sets the initial 'amount'
                $subtotal, 
                $tax_rate, 
                $tax_amount, 
                $grand_total,  // sets initial 'grand_total'
                $grand_total,  // sets 'balance_due' (since amount_paid starts at 0.00)
                $narration
            );
            $stmt->execute();

            $invoice_id = $conn->insert_id;

            /*
            |--------------------------------------------------------------------------
            | INSERT ITEMS
            |--------------------------------------------------------------------------
            */
            $item_stmt = $conn->prepare("
                INSERT INTO sales_invoice_items
                (invoice_id, item_description, quantity, unit_price, total_amount, revenue_account)
                VALUES (?,?,?,?,?,?)
            ");

            foreach ($items as $it) {
                $item_stmt->bind_param(
                    "isddds",
                    $invoice_id,
                    $it['description'],
                    $it['qty'],
                    $it['price'],
                    $it['amount'],
                    $it['revenue_account']
                );
                $item_stmt->execute();
            }

            /*
            |--------------------------------------------------------------------------
            | JOURNAL ENTRY (HEADER LOGIC)
            |--------------------------------------------------------------------------
            */
            $journal_ref = $inv_no;

            /*
            |--------------------------------------------------------------------------
            | DOUBLE ENTRY
            |--------------------------------------------------------------------------
            */
            $lines = [];

            // 1. DEBIT RECEIVABLE
            $lines[] = [
                'account_code' => '16000',
                'debit' => $grand_total,
                'credit' => 0,
                'description' => 'Accounts Receivable - Sales Invoice',
                'member_id' => $member_id
            ];

            // 2. CREDIT REVENUE
            foreach ($items as $it) {
                $lines[] = [
                    'account_code' => $it['revenue_account'],
                    'debit' => 0,
                    'credit' => $it['amount'],
                    'description' => $it['description'],
                    'member_id' => $member_id
                ];
            }

            // 3. TAX LIABILITY
            if ($tax_amount > 0 && $tax_account) {
                $lines[] = [
                    'account_code' => $tax_account,
                    'debit' => 0,
                    'credit' => $tax_amount,
                    'description' => $tax['tax_name'] . ' Liability',
                    'member_id' => $member_id
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | POST JOURNAL
            |--------------------------------------------------------------------------
            */
            $journal_data = [
                'date' => $invoice_date,
                'reference' => $journal_ref,
                'transaction_type' => 'SALES_INVOICE',
                'description' => $narration
            ];

            $result = post_journal($journal_data, $lines);

            if (!$result['status']) {
                throw new Exception($result['message']);
            }

            /*
            |--------------------------------------------------------------------------
            | COMMIT
            |--------------------------------------------------------------------------
            */
            $conn->commit();

            $success = "Invoice posted successfully. Invoice No: $inv_no";

        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content p-4 bg-light">
<div class="container-fluid">

<h3 class="text-primary mb-4">Sales Invoice (Advanced AR Module)</h3>

<?php if ($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<form method="POST">

<div class="mb-3">
<label>Client</label>
<select name="member_id" class="form-select" required>
<option value="">Select Client</option>
<?php while ($c = $clients->fetch_assoc()): ?>
<option value="<?= $c['id'] ?>"><?= $c['full_name'] ?></option>
<?php endwhile; ?>
</select>
</div>

<div class="mb-3">
<label>Date</label>
<input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>">
</div>

<div class="mb-3">
<label>Tax</label>
<select name="tax_id" class="form-select">
<?php while ($t = $taxes->fetch_assoc()): ?>
<option value="<?= $t['id'] ?>">
<?= $t['tax_name'] ?> (<?= $t['tax_rate'] ?>%)
</option>
<?php endwhile; ?>
</select>
</div>

<hr>

<h5>Invoice Items</h5>

<div id="items"></div>

<button type="button" onclick="addRow()" class="btn btn-success mt-2">Add Item</button>

<hr>

<h5>Revenue Mapping (40000–43999)</h5>

<?php
$rev = $conn->query("
SELECT account_code, account_name 
FROM chart_of_accounts 
WHERE account_code BETWEEN '40000' AND '43999'
");
?>

<div id="revenue_template" style="display:none;">
<select name="revenue_account[]" class="form-select">
<?php while ($r = $rev->fetch_assoc()): ?>
<option value="<?= $r['account_code'] ?>">
<?= $r['account_code'] ?> - <?= $r['account_name'] ?>
</option>
<?php endwhile; ?>
</select>
</div>

<hr>

<label>Narration</label>
<textarea name="narration" class="form-control"></textarea>

<br>

<button class="btn btn-primary">Post Invoice</button>

</form>

</div>
</div>

<script>
function addRow(){
let div = document.createElement('div');
div.innerHTML = `
<div class="row mb-2">
<div class="col"><input name="description[]" class="form-control" placeholder="Item"></div>
<div class="col"><input name="qty[]" type="number" class="form-control" placeholder="Qty"></div>
<div class="col"><input name="price[]" type="number" class="form-control" placeholder="Price"></div>
<div class="col revenue"></div>
</div>
`;

div.querySelector('.revenue').innerHTML =
document.getElementById('revenue_template').innerHTML;

document.getElementById('items').appendChild(div);
}
</script>

<?php include '../../includes/footer.php'; ?>