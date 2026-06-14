<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| FILTER INPUTS
|--------------------------------------------------------------------------
*/
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-t');
$client = intval($_GET['client_id'] ?? 0);
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

/*
|--------------------------------------------------------------------------
| BASE QUERY
|--------------------------------------------------------------------------
*/
$sql = "
SELECT 
    si.id,
    si.invoice_number,
    si.invoice_date,
    si.amount,
    si.description,
    si.member_id,
    mc.full_name AS client_name,

    COALESCE((
        SELECT SUM(je.debit - je.credit)
        FROM journal_entries je
        WHERE je.reference = si.invoice_number
        AND je.account_code BETWEEN '16000' AND '16119'
    ),0) AS balance

FROM sales_invoices si
LEFT JOIN members_clients mc ON mc.id = si.member_id
WHERE si.invoice_date BETWEEN '$from' AND '$to'
";

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/
if ($client > 0) {
    $sql .= " AND si.member_id = $client ";
}

if (!empty($search)) {
    $sql .= " AND (si.invoice_number LIKE '%$search%' 
              OR si.description LIKE '%$search%') ";
}

$sql .= " ORDER BY si.invoice_date DESC";

$result = $conn->query($sql);

/*
|--------------------------------------------------------------------------
| CLIENT LIST
|--------------------------------------------------------------------------
*/
$clients = $conn->query("SELECT id, full_name FROM members_clients ORDER BY full_name");
?>

<div class="main-content p-4 bg-light">
<div class="container-fluid">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="text-primary fw-bold">
        <i class="fas fa-file-invoice me-2"></i> Sales Invoice Register
    </h3>

    <a href="sales_invoice.php" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> New Invoice
    </a>
</div>

<!-- FILTERS -->
<div class="card shadow-sm mb-3">
<div class="card-body">

<form method="GET" class="row g-2">

    <div class="col-md-2">
        <label>From</label>
        <input type="date" name="from" value="<?= $from ?>" class="form-control">
    </div>

    <div class="col-md-2">
        <label>To</label>
        <input type="date" name="to" value="<?= $to ?>" class="form-control">
    </div>

    <div class="col-md-3">
        <label>Client</label>
        <select name="client_id" class="form-control">
            <option value="0">All Clients</option>
            <?php while ($c = $clients->fetch_assoc()): ?>
                <option value="<?= $c['id'] ?>" 
                    <?= $client == $c['id'] ? 'selected' : '' ?>>
                    <?= $c['full_name'] ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="col-md-3">
        <label>Search</label>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
               class="form-control" placeholder="Invoice / Description">
    </div>

    <div class="col-md-2">
        <label>&nbsp;</label>
        <button class="btn btn-primary w-100">
            <i class="fas fa-search"></i> Filter
        </button>
    </div>

</form>

</div>
</div>

<!-- TABLE -->
<div class="card shadow border-0">
<div class="card-body p-0">

<div class="table-responsive">

<table class="table table-hover table-bordered mb-0">

<thead class="table-dark">
<tr>
    <th>Invoice #</th>
    <th>Date</th>
    <th>Client</th>
    <th>Description</th>
    <th class="text-end">Amount</th>
    <th class="text-end">Balance</th>
    <th>Status</th>
    <th class="text-center">Action</th>
</tr>
</thead>

<tbody>

<?php if ($result && $result->num_rows > 0): ?>

<?php while ($row = $result->fetch_assoc()):

$balance = floatval($row['balance']);
$amount  = floatval($row['amount']);

if ($balance <= 0) {
    $status_text = "Paid";
    $badge = "success";
} elseif ($balance < $amount) {
    $status_text = "Partial";
    $badge = "warning";
} else {
    $status_text = "Unpaid";
    $badge = "danger";
}
?>

<tr>

<td class="fw-bold">
    <?= htmlspecialchars($row['invoice_number']) ?>
</td>

<td><?= $row['invoice_date'] ?></td>

<td><?= htmlspecialchars($row['client_name']) ?></td>

<td><?= htmlspecialchars($row['description']) ?></td>

<td class="text-end fw-bold">
    <?= number_format($amount, 2) ?>
</td>

<td class="text-end text-danger fw-bold">
    <?= number_format($balance, 2) ?>
</td>

<td>
    <span class="badge bg-<?= $badge ?>">
        <?= $status_text ?>
    </span>
</td>

<td class="text-center">

    <a href="sales_invoice_view.php?id=<?= $row['id'] ?>" 
       class="btn btn-sm btn-info">
        View
    </a>

    <a href="print_invoice.php?id=<?= $row['id'] ?>" 
       target="_blank"
       class="btn btn-sm btn-secondary">
        Print
    </a>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="8" class="text-center text-muted py-4">
    No invoices found for selected period.
</td>
</tr>

<?php endif; ?>

</tbody>
</table>

</div>

</div>
</div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>