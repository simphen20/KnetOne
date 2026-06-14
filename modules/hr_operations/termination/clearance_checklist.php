<?php
require_once '../../../config/db.php';

$id = (int)$_GET['id'];
$emp = $conn->query("SELECT * FROM hr_employees WHERE id=$id")->fetch_assoc();
?>

<h3>Exit Clearance Checklist - <?= $emp['full_name'] ?></h3>

<form method="POST">

    <label>
        <input type="checkbox" name="assets_returned"> Assets Returned
    </label><br>

    <label>
        <input type="checkbox" name="access_revoked"> System Access Revoked
    </label><br>

    <label>
        <input type="checkbox" name="finance_cleared"> Finance Cleared
    </label><br>

    <label>
        <input type="checkbox" name="hr_cleared"> HR Cleared
    </label><br>

    <button class="btn btn-danger mt-3">Complete Clearance</button>

</form>