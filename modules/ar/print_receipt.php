<?php
require_once '../../config/db.php';

$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT r.*, si.invoice_number, mc.full_name
    FROM receipts r
    JOIN sales_invoices si ON si.id = r.invoice_id
    JOIN members_clients mc ON mc.id = r.member_id
    WHERE r.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) die("Receipt not found");
?>

<!DOCTYPE html>
<html>
<head>
<title>Receipt</title>

<style>
body{font-family:Arial;padding:30px}
.box{max-width:750px;margin:auto;border:1px solid #000;padding:25px}
.header{text-align:center}
hr{margin:15px 0}
.row{margin:6px 0}
@media print{button{display:none}}
</style>
</head>

<body>

<div class="box">

<div class="header">
    <h2>MMI CFMS SYSTEM</h2>
    <p>Official Receipt Voucher</p>
</div>

<hr>

<div class="row"><b>Receipt:</b> <?= $data['receipt_number'] ?></div>
<div class="row"><b>Date:</b> <?= $data['receipt_date'] ?></div>
<div class="row"><b>Client:</b> <?= $data['full_name'] ?></div>
<div class="row"><b>Invoice:</b> <?= $data['invoice_number'] ?></div>
<div class="row"><b>Amount:</b> <?= number_format($data['amount'],2) ?></div>
<div class="row"><b>Account:</b> <?= $data['account_code'] ?></div>

<hr>

<p>Authorized Signature: ______________________</p>

<button onclick="window.print()">Print</button>

</div>

</body>
</html>