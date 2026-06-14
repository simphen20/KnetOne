<?php
// modules/inventory/service_goods_received_list.php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$valuation_method = get_config('stock_valuation_method', 'Weighted_Average');

/*
|--------------------------------------------------------------------------
| COMPANY INFO (FIXED - ALWAYS AVAILABLE)
|--------------------------------------------------------------------------
*/
$company = $conn->query("SELECT * FROM company_settings LIMIT 1")->fetch_assoc();

$company_name = $company['company_name'] ?? 'COMPANY NAME';
$address      = $company['address'] ?? 'No Address';
$phone        = $company['phone'] ?? '';
$email        = $company['email'] ?? '';
$tin          = $company['tin_number'] ?? '';
$logo         = "../../" . ($company['logo'] ?? 'assets/logo.png');

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-primary">
        <i class="fas fa-list-ul me-2"></i>Service / Goods Received List
    </h2>
    <a href="service_goods_received_note.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Receipt
    </a>
</div>

<div class="card shadow-sm border-0">
<div class="card-body">

<table class="table table-hover align-middle">
<thead class="table-light">
<tr>
    <th>GRN Number</th>
    <th>Date</th>
    <th>Supplier</th>
    <th class="text-end">Total Amount</th>
    <th>Status</th>
    <th class="text-center">Actions</th>
</tr>
</thead>

<tbody>
<?php
$result = $conn->query("
SELECT grn.*, s.supplier_name 
FROM goods_received_notes grn 
LEFT JOIN suppliers s ON grn.supplier_id = s.id 
ORDER BY grn.grn_date DESC
");

while ($row = $result->fetch_assoc()) {
echo "<tr>
    <td><span class='badge bg-light text-dark border'>{$row['grn_number']}</span></td>
    <td>{$row['grn_date']}</td>
    <td>{$row['supplier_name']}</td>
    <td class='text-end fw-bold text-primary'>" . number_format($row['total_amount'], 2) . " RWF</td>
    <td><span class='badge bg-success'>Posted</span></td>
    <td class='text-center'>
        <button class='btn btn-sm btn-outline-info me-1' onclick='viewGRN({$row['id']})'>
            <i class='fas fa-eye'></i> View
        </button>
        <a href='service_goods_received_edit.php?id={$row['id']}' class='btn btn-sm btn-outline-secondary'>
            <i class='fas fa-edit'></i> Edit
        </a>
    </td>
</tr>";
}
?>
</tbody>
</table>

</div>
</div>

</div>
</div>

<!-- ================= VIEW MODAL ================= -->
<div class="modal fade" id="viewModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content border-0 shadow-lg">

<div class="modal-header bg-primary text-white">
    <h5 class="modal-title">
        <i class="fas fa-receipt me-2"></i>GRN Details
    </h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body" id="modalContent"></div>

</div>
</div>
</div>

<script>
async function viewGRN(id) {

    $('#viewModal').modal('show');

    $('#modalContent').html(`
        <div class="text-center p-5">
            <div class="spinner-border text-primary"></div>
        </div>
    `);

    try {
        const response = await fetch(`get_grn_details.php?id=${id}`);
        const data = await response.json();

        let itemsHtml = data.items.map(item => `
            <tr>
                <td>${item.service_name}</td>
                <td>${item.gl_code}</td>
                <td class="text-end">${parseFloat(item.quantity).toLocaleString()}</td>
                <td class="text-end">${parseFloat(item.unit_price).toLocaleString()}</td>
                <td class="text-end fw-bold">${parseFloat(item.line_total).toLocaleString()}</td>
            </tr>
        `).join('');

        $('#modalContent').html(`

            <!-- ================= COMPANY HEADER (FIXED FULL INFO) ================= -->
            <div class="text-center border-bottom pb-3 mb-3">

                <img src="<?= $logo ?>" style="height:70px;margin-bottom:10px">

                <h4 class="fw-bold mb-1"><?= htmlspecialchars($company_name) ?></h4>

                <div class="text-muted small">
                    <div><?= htmlspecialchars($address) ?></div>
                    <div>Tel: <?= htmlspecialchars($phone) ?> | Email: <?= htmlspecialchars($email) ?></div>
                    <div>TIN: <?= htmlspecialchars($tin) ?></div>
                </div>
            </div>

            <!-- ================= GRN HEADER ================= -->
            <div class="row mb-3">
                <div class="col-6">
                    <strong>GRN Number:</strong><br>
                    ${data.header.grn_number}
                </div>
                <div class="col-6 text-end">
                    <strong>Date Received:</strong><br>
                    ${data.header.grn_date}
                </div>
            </div>

            <hr>

            <!-- ================= ITEMS ================= -->
            <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Item/Service</th>
                        <th>GL</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>${itemsHtml}</tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Grand Total:</th>
                        <th class="text-end text-primary">
                            ${parseFloat(data.header.total_amount).toLocaleString()} RWF
                        </th>
                    </tr>
                </tfoot>
            </table>
            </div>

            <!-- ================= SIGNATURES ================= -->
            <div class="row mt-4 pt-3 border-top text-center">

                <div class="col">
                    <strong>Prepared By</strong>
                    <br><br>______________________
                </div>

                <div class="col">
                    <strong>Received By</strong>
                    <br><br>______________________
                </div>

                <div class="col">
                    <strong>Authorised By</strong>
                    <br><br>______________________
                </div>

            </div>

            <!-- ================= PRINT BUTTON ================= -->
            <div class="text-end mt-4">
                <button class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>

        `);

    } catch (e) {
        $('#modalContent').html(`
            <div class="alert alert-danger">
                Failed to load details.
            </div>
        `);
    }
}
</script>

<?php include '../../includes/footer.php'; ?>