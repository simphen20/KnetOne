<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../includes/functions.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-t');
$client_id = intval($_GET['client_id'] ?? 0);

/*
|--------------------------------------------------------------------------
| CLIENT LIST (For Filter Dropdown)
|--------------------------------------------------------------------------
*/
$clients = $conn->query("SELECT id, full_name FROM members_clients ORDER BY full_name");

/*
|--------------------------------------------------------------------------
| WHERE FILTERS
|--------------------------------------------------------------------------
*/
$whereClient = "";
if ($client_id > 0) {
    $whereClient = " AND si.member_id = $client_id ";
}

/*
|--------------------------------------------------------------------------
| INVOICE & RECEIPT MATCHING ENGINE (GROUPED BY CLIENT)
|--------------------------------------------------------------------------
*/
$sql = "
    SELECT 
        si.id AS invoice_id,
        si.invoice_number,
        si.invoice_date,
        si.member_id,
        mc.full_name AS client_name,
        si.grand_total AS invoiced,
        IFNULL((
            SELECT SUM(r.amount) 
            FROM receipts r
            WHERE r.invoice_id = si.id
        ), 0) AS paid
    FROM sales_invoices si
    INNER JOIN members_clients mc ON si.member_id = mc.id
    WHERE si.invoice_date BETWEEN '$from' AND '$to'
    $whereClient
    ORDER BY mc.full_name ASC, si.invoice_date DESC, si.invoice_number ASC
";

$result = $conn->query($sql);

// Dynamic associative array to group data by Client Name
$categorized_data = [];

$total_invoiced = 0;
$total_paid = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $client_name = $row['client_name'];
        
        if (!isset($categorized_data[$client_name])) {
            $categorized_data[$client_name] = [];
        }
        
        $categorized_data[$client_name][] = $row;
        $total_invoiced += $row['invoiced'];
        $total_paid += $row['paid'];
    }
}

$total_outstanding = $total_invoiced - $total_paid;
?>

<style>
    .compact-ledger-table { font-size: 12px !important; }
    .compact-ledger-table th { padding: 6px 8px !important; font-size: 12px !important; text-transform: uppercase; letter-spacing: 0.5px; }
    .compact-ledger-table td { padding: 4px 8px !important; line-height: 1.25 !important; }
    .compact-ledger-table tr.category-header-row td { padding: 6px 8px !important; font-size: 13px !important; }
    .compact-ledger-table tr.subtotal-row td { padding: 5px 8px !important; font-size: 12px !important; }
    .compact-ledger-table tfoot tr td { padding: 6px 8px !important; font-size: 13px !important; }
    .btn-xs { padding: 2px 6px !important; font-size: 11px !important; line-height: 1 !important; border-radius: 3px; }
</style>

<div class="main-content p-4 bg-light">
<div class="container-fluid">

<h3 class="text-primary fw-bold mb-3">
    <i class="fas fa-file-invoice-dollar me-2"></i> Client-Wise Sales Summary Report
</h3>

<div class="card mb-3 shadow-sm border-0">
<div class="card-body py-2"> 
<form method="GET" class="row g-2">
    <div class="col-md-3">
        <label class="fw-semibold text-muted small mb-1">From</label>
        <input type="date" name="from" value="<?= $from ?>" class="form-control form-control-sm">
    </div>
    <div class="col-md-3">
        <label class="fw-semibold text-muted small mb-1">To</label>
        <input type="date" name="to" value="<?= $to ?>" class="form-control form-control-sm">
    </div>
    <div class="col-md-4">
        <label class="fw-semibold text-muted small mb-1">Client Filter</label>
        <select name="client_id" class="form-control form-control-sm">
            <option value="0">All Clients</option>
            <?php while ($c = $clients->fetch_assoc()): ?>
                <option value="<?= $c['id'] ?>" <?= $client_id == $c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['full_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-primary btn-sm w-100 fw-bold">Filter</button>
    </div>
</form>
</div>
</div>

<div class="row mb-3 g-2">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-primary border-3">
            <div class="card-body py-2 px-3">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Total Absolute Invoiced</small>
                <h4 class="text-primary fw-bold mb-0"><?= number_format($total_invoiced, 2) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-success border-3">
            <div class="card-body py-2 px-3">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Total Collections</small>
                <h4 class="text-success fw-bold mb-0"><?= number_format($total_paid, 2) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-danger border-3">
            <div class="card-body py-2 px-3">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Outstanding Receivables</small>
                <h4 class="text-danger fw-bold mb-0"><?= number_format($total_outstanding, 2) ?></h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
<div class="card-header bg-white py-2">
    <h6 class="mb-0 fw-bold text-secondary">Invoices Statement By Client Profile</h6>
</div>

<div class="card-body p-0">
<div class="table-responsive">
<table class="table table-striped table-bordered mb-0 align-middle compact-ledger-table">
<thead class="table-dark">
    <tr>
        <th style="width: 18%;">Invoice Reference</th>
        <th style="width: 12%;" class="text-center">Invoice Date</th>
        <th class="text-end" style="width: 15%;">Invoiced Amount</th>
        <th class="text-end" style="width: 15%;">Paid (Receipts)</th>
        <th class="text-end" style="width: 15%;">Outstanding Balance</th>
        <th class="text-center" style="width: 10%;">Actions</th>
    </tr>
</thead>
<tbody>

<?php 
$has_records = !empty($categorized_data);

foreach ($categorized_data as $client_name => $rows): 
    $sub_invoiced = 0;
    $sub_paid = 0;
?>
    <tr class="table-secondary fw-bold text-dark border-bottom category-header-row">
        <td colspan="6">
            <i class="fas fa-user-tie me-2 text-primary"></i> <?= htmlspecialchars($client_name) ?>
        </td>
    </tr>

    <?php foreach ($rows as $row): 
        $balance = $row['invoiced'] - $row['paid'];
        $sub_invoiced += $row['invoiced'];
        $sub_paid += $row['paid'];
    ?>
    <tr>
        <td class="fw-bold text-primary ps-4"><?= htmlspecialchars($row['invoice_number']) ?></td>
        <td class="text-center text-muted"><?= date('Y-m-d', strtotime($row['invoice_date'])) ?></td>
        <td class="text-end fw-semibold"><?= number_format($row['invoiced'], 2) ?></td>
        <td class="text-end text-success fw-semibold"><?= number_format($row['paid'], 2) ?></td>
        <td class="text-end fw-bold <?= $balance > 0 ? 'text-danger' : 'text-muted' ?>">
            <?= number_format($balance, 2) ?>
        </td>
        <td class="text-center">
            <a href="/knetone/sales_invoices/view.php?id=<?= $row['invoice_id'] ?>" 
               class="btn btn-outline-primary btn-xs fw-bold" 
               title="View Invoice Details">
                <i class="fas fa-eye me-1"></i> View
            </a>
        </td>
    </tr>
    <?php endforeach; ?>

    <tr class="bg-light fw-bold subtotal-row" style="border-bottom: 2px solid #cbd5e1;">
        <td colspan="2" class="text-end text-uppercase text-muted small pe-4">Subtotal Summary:</td>
        <td class="text-end text-primary"><?= number_format($sub_invoiced, 2) ?></td>
        <td class="text-end text-success"><?= number_format($sub_paid, 2) ?></td>
        <td class="text-end text-danger"><?= number_format($sub_invoiced - $sub_paid, 2) ?></td>
        <td></td> 
    </tr>

<?php endforeach; ?>

<?php if (!$has_records): ?>
    <tr>
        <td colspan="6" class="text-center py-4 text-muted fw-semibold">
            <i class="fas fa-search mb-1 d-block text-muted"></i>
            No active invoices located within the selected date parameters.
        </td>
    </tr>
<?php endif; ?>

</tbody>

<?php if ($has_records): ?>
<tfoot class="table-dark border-top border-2">
    <tr class="fw-bold">
        <td colspan="2" class="text-end text-uppercase pe-4">Report Grand Total:</td>
        <td class="text-end"><?= number_format($total_invoiced, 2) ?></td>
        <td class="text-end text-success"><?= number_format($total_paid, 2) ?></td>
        <td class="text-end text-danger"><?= number_format($total_outstanding, 2) ?></td>
        <td></td>
    </tr>
</tfoot>
<?php endif; ?>

</table>
</div>
</div>
</div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>