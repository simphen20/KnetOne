<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

include '../includes/header.php';
include '../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| COMPANY SETTINGS (HEADER DATA)
|--------------------------------------------------------------------------
*/
$company = $conn->query("SELECT * FROM company_settings LIMIT 1")->fetch_assoc();

$company_name    = $company['company_name'] ?? 'MMI CFMS';
$company_address = $company['address'] ?? '';
$company_phone   = $company['phone'] ?? '';
$company_email   = $company['email'] ?? '';
$company_tin     = $company['tin_number'] ?? '';
$company_logo    = "../" . ($company['logo'] ?? 'assets/images/logo.jpg');

/*
|--------------------------------------------------------------------------
| CLIENT LIST
|--------------------------------------------------------------------------
*/
$clients = $conn->query("SELECT id, full_name FROM members_clients ORDER BY full_name ASC");

/*
|--------------------------------------------------------------------------
| CLIENT ID
|--------------------------------------------------------------------------
*/
$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

/*
|--------------------------------------------------------------------------
| CLIENT INFO
|--------------------------------------------------------------------------
*/
$client = null;

if ($client_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM members_clients WHERE id = ?");
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $client = $stmt->get_result()->fetch_assoc();
}

/*
|--------------------------------------------------------------------------
| TRANSACTIONS (ONLY 3 TABLES)
|--------------------------------------------------------------------------
*/
$transactions = [];

if ($client) {

    // INVOICES (DEBIT)
    $inv = $conn->prepare("
        SELECT invoice_number, invoice_date, amount
        FROM sales_invoices
        WHERE member_id = ?
    ");
    $inv->bind_param("i", $client_id);
    $inv->execute();
    $invRes = $inv->get_result();

    while ($row = $invRes->fetch_assoc()) {
        $transactions[] = [
            'date' => $row['invoice_date'],
            'ref' => $row['invoice_number'],
            'desc' => 'Invoice Raised',
            'debit' => $row['amount'],
            'credit' => 0
        ];
    }

    // RECEIPTS (CREDIT)
    $rec = $conn->prepare("
        SELECT receipt_number, receipt_date, amount
        FROM receipts
        WHERE member_id = ?
    ");
    $rec->bind_param("i", $client_id);
    $rec->execute();
    $recRes = $rec->get_result();

    while ($row = $recRes->fetch_assoc()) {
        $transactions[] = [
            'date' => $row['receipt_date'],
            'ref' => $row['receipt_number'],
            'desc' => 'Payment Received',
            'debit' => 0,
            'credit' => $row['amount']
        ];
    }

    // SORT
    usort($transactions, fn($a,$b) => strtotime($a['date']) <=> strtotime($b['date']));
}
?>

<div class="main-content p-4 bg-light">

<div class="container-fluid">

<!-- COMPANY HEADER (NEW PROFESSIONAL SECTION) -->
<div class="card shadow-sm border-0 mb-3">
<div class="card-body">

<div class="d-flex align-items-center">

<?php if(file_exists($company_logo)): ?>
    <img src="<?= $company_logo ?>" style="height:80px; margin-right:20px;">
<?php endif; ?>

<div>
    <h4 class="fw-bold text-primary mb-1">
        <?= htmlspecialchars($company_name) ?>
    </h4>

    <div class="small text-muted">
        <?= htmlspecialchars($company_address) ?>
    </div>

    <div class="small text-muted">
        Tel: <?= htmlspecialchars($company_phone) ?> | Email: <?= htmlspecialchars($company_email) ?>
    </div>

    <div class="small fw-bold text-dark">
        TIN: <?= htmlspecialchars($company_tin) ?>
    </div>
</div>

</div>

</div>
</div>

<!-- TITLE -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold text-primary mb-0">Client Statement</h3>
        <small class="text-muted">Invoices vs Receipts Ledger</small>
    </div>

    <button onclick="window.print()" class="btn btn-dark btn-sm">
        Print Statement
    </button>
</div>

<!-- CLIENT SELECT -->
<div class="card shadow-sm border-0 mb-3">
<div class="card-body">

<form method="GET">
    <label class="fw-bold">Select Client</label>
    <select name="client_id" class="form-control" onchange="this.form.submit()">
        <option value="">-- Choose Client --</option>
        <?php while($c = $clients->fetch_assoc()): ?>
            <option value="<?= $c['id'] ?>" <?= $client_id==$c['id']?'selected':'' ?>>
                <?= htmlspecialchars($c['full_name']) ?>
            </option>
        <?php endwhile; ?>
    </select>
</form>

</div>
</div>

<?php if (!$client): ?>

<div class="alert alert-warning shadow-sm">
    Please select a client to view statement.
</div>

<?php else: ?>

<!-- CLIENT INFO -->
<div class="card mb-3 border-0 shadow-sm">
<div class="card-body">
    <h5 class="text-primary fw-bold"><?= htmlspecialchars($client['full_name']) ?></h5>
    <div class="row">
        <div class="col-md-4"><b>Phone:</b> <?= $client['phone'] ?? 'N/A' ?></div>
        <div class="col-md-4"><b>Email:</b> <?= $client['email'] ?? 'N/A' ?></div>
        <div class="col-md-4"><b>ID:</b> <?= $client_id ?></div>
    </div>
</div>
</div>

<!-- TABLE -->
<div class="card shadow-sm border-0">
<div class="card-body">

<table class="table table-bordered table-striped">
<thead class="table-primary">
<tr>
    <th>Date</th>
    <th>Reference</th>
    <th>Description</th>
    <th class="text-end">Debit</th>
    <th class="text-end">Credit</th>
    <th class="text-end">Balance</th>
</tr>
</thead>

<tbody>

<?php
$balance = 0;

foreach ($transactions as $t):
    $balance += ($t['debit'] - $t['credit']);
?>
<tr>
    <td><?= $t['date'] ?></td>
    <td><?= $t['ref'] ?></td>
    <td><?= $t['desc'] ?></td>
    <td class="text-end"><?= number_format($t['debit'],2) ?></td>
    <td class="text-end"><?= number_format($t['credit'],2) ?></td>
    <td class="text-end fw-bold"><?= number_format($balance,2) ?></td>
</tr>
<?php endforeach; ?>

</tbody>

<tfoot class="table-dark">
<tr>
    <th colspan="3">TOTAL</th>
    <th class="text-end"><?= number_format(array_sum(array_column($transactions,'debit')),2) ?></th>
    <th class="text-end"><?= number_format(array_sum(array_column($transactions,'credit')),2) ?></th>
    <th class="text-end"><?= number_format($balance,2) ?></th>
</tr>
</tfoot>

</table>

</div>
</div>

<?php endif; ?>

</div>
</div>

<?php include '../includes/footer.php'; ?>

<!-- PRINT STYLE -->
<style>
@media print {
    .btn, form, .navbar, .sidebar {
        display: none !important;
    }

    .card {
        border: none !important;
        box-shadow: none !important;
    }

    body {
        background: white !important;
    }
}
</style>