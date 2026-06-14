<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$employees = $conn->query("SELECT * FROM hr_employees ORDER BY full_name ASC");

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<h3>Employees (HR Operations View)</h3>

<table class="table table-bordered">

<thead>
<tr>
    <th>Name</th>
    <th>Department</th>
    <th>Designation</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php while($e = $employees->fetch_assoc()): ?>
<tr>
    <td><?= $e['full_name'] ?></td>
    <td><?= $e['department'] ?></td>
    <td><?= $e['designation'] ?></td>
    <td><?= $e['status'] ?></td>
    <td>
        <a href="employee_profile.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-info">View</a>
        <a href="employee_edit.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
    </td>
</tr>
<?php endwhile; ?>

</tbody>

</table>

</div>
</div>

<?php include '../../includes/footer.php'; ?>