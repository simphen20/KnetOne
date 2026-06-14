<?php
require_once '../../../includes/auth.php';
require_once '../../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| CREATE LEAVE TYPE
|--------------------------------------------------------------------------
*/
if (isset($_POST['add_type'])) {

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $days = (int)$_POST['days'];

    $conn->query("
        INSERT INTO hr_leave_types (name, allowed_days)
        VALUES ('$name', $days)
    ");

    $message = "<div class='alert alert-success'>Leave type created.</div>";
}

$types = $conn->query("SELECT * FROM hr_leave_types ORDER BY id DESC");

include '../../../includes/header.php';
include '../../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<h3>Leave Types</h3>

<?= $message ?>

<div class="card p-4 mb-4">

<form method="POST" class="row">

    <div class="col-md-6">
        <label>Leave Type</label>
        <input name="name" class="form-control" required>
    </div>

    <div class="col-md-4">
        <label>Allowed Days</label>
        <input type="number" name="days" class="form-control" required>
    </div>

    <div class="col-md-2 mt-4">
        <button name="add_type" class="btn btn-primary w-100">
            Add
        </button>
    </div>

</form>

</div>

<div class="card p-3">

<table class="table table-bordered">
<thead>
<tr>
    <th>Type</th>
    <th>Allowed Days</th>
</tr>
</thead>

<tbody>
<?php while($t = $types->fetch_assoc()): ?>
<tr>
    <td><?= $t['name'] ?></td>
    <td><?= $t['allowed_days'] ?></td>
</tr>
<?php endwhile; ?>
</tbody>

</table>

</div>

</div>
</div>

<?php include '../../../includes/footer.php'; ?>