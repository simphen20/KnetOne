<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$id = (int)$_GET['id'];

$emp = $conn->query("SELECT * FROM hr_employees WHERE id=$id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $department = $_POST['department'];
    $designation = $_POST['designation'];
    $status = $_POST['status'];

    $conn->query("
        UPDATE hr_employees SET
            full_name='$full_name',
            email='$email',
            phone='$phone',
            department='$department',
            designation='$designation',
            status='$status'
        WHERE id=$id
    ");

    header("Location: employee_profile.php?id=$id");
    exit();
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<h3>Edit Employee</h3>

<form method="POST">

<div class="row">

    <div class="col-md-6">
        <label>Full Name</label>
        <input name="full_name" class="form-control" value="<?= $emp['full_name'] ?>">
    </div>

    <div class="col-md-6">
        <label>Email</label>
        <input name="email" class="form-control" value="<?= $emp['email'] ?>">
    </div>

    <div class="col-md-6 mt-3">
        <label>Phone</label>
        <input name="phone" class="form-control" value="<?= $emp['phone'] ?>">
    </div>

    <div class="col-md-6 mt-3">
        <label>Department</label>
        <input name="department" class="form-control" value="<?= $emp['department'] ?>">
    </div>

    <div class="col-md-6 mt-3">
        <label>Designation</label>
        <input name="designation" class="form-control" value="<?= $emp['designation'] ?>">
    </div>

    <div class="col-md-6 mt-3">
        <label>Status</label>
        <select name="status" class="form-select">
            <option <?= $emp['status']=='Active'?'selected':'' ?>>Active</option>
            <option <?= $emp['status']=='On Leave'?'selected':'' ?>>On Leave</option>
            <option <?= $emp['status']=='Terminated'?'selected':'' ?>>Terminated</option>
        </select>
    </div>

</div>

<br>

<button class="btn btn-primary">Save Changes</button>

</form>

</div>
</div>

<?php include '../../includes/footer.php'; ?>