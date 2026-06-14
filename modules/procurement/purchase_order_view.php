<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$po_id = intval($_GET['id'] ?? 0);

if ($po_id <= 0) {
    die("Invalid PO");
}

/*
|--------------------------
| COMPANY INFO
|--------------------------
*/
$company = $conn->query("SELECT * FROM company_settings LIMIT 1")->fetch_assoc();

$company_name = $company['company_name'] ?? 'COMPANY';
$address      = $company['address'] ?? '';
$phone        = $company['phone'] ?? '';
$email        = $company['email'] ?? '';
$tin          = $company['tin_number'] ?? '';
$logo         = "../../" . ($company['logo'] ?? 'assets/logo.png');

/*
|--------------------------
| PO HEADER
|--------------------------
*/
$stmt = $conn->prepare("SELECT * FROM purchase_orders WHERE id=?");
$stmt->bind_param("i", $po_id);
$stmt->execute();
$po = $stmt->get_result()->fetch_assoc();

if (!$po) die("PO not found");

$po_number = $po['po_number'];

/*
|--------------------------
| ITEMS
|--------------------------
*/
$item_stmt = $conn->prepare("
    SELECT * FROM purchase_order_items WHERE po_id=?
");
$item_stmt->bind_param("i", $po_id);
$item_stmt->execute();
$items = $item_stmt->get_result();

/*
|--------------------------
| SUPPLIER
|--------------------------
*/
$supplier = "N/A";
if (!empty($po['supplier_id'])) {
    $s = $conn->prepare("SELECT supplier_name FROM suppliers WHERE id=?");
    $s->bind_param("i", $po['supplier_id']);
    $s->execute();
    $supplier = $s->get_result()->fetch_assoc()['supplier_name'] ?? 'N/A';
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Purchase Order Print</title>

<style>
body{font-family:Arial;background:#f4f6f9;padding:20px}
.container{background:#fff;padding:25px;max-width:900px;margin:auto}
.header{text-align:center;border-bottom:2px solid #222;padding-bottom:15px}
.header img{height:70px}
table{width:100%;border-collapse:collapse;margin-top:20px}
th,td{border:1px solid #ddd;padding:8px}
th{background:#0d6efd;color:#fff}
.tot{font-weight:bold;background:#f1f1f1}
.print-btn{text-align:center;margin-top:20px}
.signature-box{
    margin-top:40px;
    display:flex;
    justify-content:space-between;
}
.sig{
    width:45%;
    text-align:center;
}
.sig-line{
    margin-top:60px;
    border-top:1px solid #000;
    padding-top:5px;
}
@media print {.print-btn{display:none}}
</style>
</head>

<body>

<div class="container">

<!-- COMPANY HEADER -->
<div class="header">
<?php if(file_exists($logo)): ?>
<img src="<?= $logo ?>">
<?php endif; ?>

<h2><?= htmlspecialchars($company_name) ?></h2>
<p>
<?= $address ?> | <?= $phone ?> | <?= $email ?>
</p>
<p><b>TIN:</b> <?= $tin ?></p>
</div>

<!-- PO INFO -->
<h3 style="text-align:center">PURCHASE ORDER</h3>

<p><b>PO Number:</b> <?= $po_number ?></p>
<p><b>Supplier:</b> <?= $supplier ?></p>
<p><b>Date:</b> <?= $po['order_date'] ?></p>
<p><b>Status:</b> <?= $po['status'] ?></p>

<hr>

<!-- ITEMS -->
<table>
<tr>
<th>#</th>
<th>Description</th>
<th>Qty</th>
<th>Unit Price</th>
<th>Total</th>
</tr>

<?php
$total = 0;
$i = 1;
while($r = $items->fetch_assoc()):
$total += $r['line_total'];
?>

<tr>
<td><?= $i++ ?></td>
<td><?= htmlspecialchars($r['service_name']) ?></td>
<td><?= $r['ordered_qty'] ?></td>
<td><?= number_format($r['unit_price'],2) ?></td>
<td><?= number_format($r['line_total'],2) ?></td>
</tr>

<?php endwhile; ?>

<tr class="tot">
<td colspan="4">GRAND TOTAL</td>
<td><?= number_format($total,2) ?></td>
</tr>
</table>

<!-- SIGNATURE SECTION -->
<div class="signature-box">

    <div class="sig">
        <div class="sig-line">
            Prepared By
        </div>
    </div>

    <div class="sig">
        <div class="sig-line">
            Authorised By
        </div>
    </div>

</div>

<div class="print-btn">
<button onclick="window.print()">Print PO</button>
</div>

</div>

</body>
</html>