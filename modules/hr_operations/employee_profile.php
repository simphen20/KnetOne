<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$id = (int)$_GET['id'];

$emp = $conn->query("SELECT * FROM hr_employees WHERE id=$id")->fetch_assoc();

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<div class="card shadow p-4">

    <div class="d-flex justify-content-between">
        <h3><?= $emp['full_name'] ?></h3>

        <a href="employee_edit.php?id=<?= $emp['id'] ?>" class="btn btn-primary">
            Edit Profile
        </a>
    </div>

    <hr>

    <div class="row">

        <div class="col-md-6">
            <p><b>Employee ID:</b> <?= $emp['employee_id'] ?></p>
            <p><b>Email:</b> <?= $emp['email'] ?></p>
            <p><b>Phone:</b> <?= $emp['phone'] ?></p>
            <p><b>Department:</b> <?= $emp['department'] ?></p>
            <p><b>Designation:</b> <?= $emp['designation'] ?></p>
        </div>

        <div class="col-md-6">
            <p><b>Net Salary:</b> <?= number_format($emp['net_salary']) ?></p>
            <p><b>Gross Salary:</b> <?= number_format($emp['gross_salary']) ?></p>
            <p><b>Status:</b> <?= $emp['status'] ?></p>
            <p><b>Contract:</b> <?= $emp['contract_type'] ?></p>
        </div>

    </div>

</div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>