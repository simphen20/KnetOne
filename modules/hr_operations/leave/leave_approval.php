<?php
require_once '../../../includes/auth.php';
require_once '../../../config/db.php';

/*
|--------------------------------------------------------------------------
| APPROVE / REJECT
|--------------------------------------------------------------------------
*/
if (isset($_GET['action']) && isset($_GET['id'])) {

    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action == 'approve') {
        $status = 'Approved';
    } else {
        $status = 'Rejected';
    }

    $conn->query("
        UPDATE hr_leave_requests
        SET status='$status'
        WHERE id=$id
    ");

    header("Location: leave_approval.php");
    exit();
}

$requests = $conn->query("
    SELECT lr.*, e.full_name, lt.name AS leave_type
    FROM hr_leave_requests lr
    JOIN hr_employees e ON lr.employee_id = e.id
    JOIN hr_leave_types lt ON lr.leave_type_id = lt.id
    ORDER BY lr.id DESC
");

include '../../../includes/header.php';
include '../../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<h3>Leave Approval</h3>

<div class="card p-3">

<table class="table table-bordered">

<thead>
<tr>
    <th>Employee</th>
    <th>Type</th>
    <th>Dates</th>
    <th>Reason</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php while($r = $requests->fetch_assoc()): ?>
<tr>
    <td><?= $r['full_name'] ?></td>
    <td><?= $r['leave_type'] ?></td>
    <td>
        <?= $r['from_date'] ?> <br> to <br> <?= $r['to_date'] ?>
    </td>
    <td><?= $r['reason'] ?></td>
    <td>
        <span class="badge bg-info"><?= $r['status'] ?></span>
    </td>
    <td>
        <?php if ($r['status'] == 'Pending'): ?>

            <a href="?action=approve&id=<?= $r['id'] ?>"
               class="btn btn-success btn-sm">
               Approve
            </a>

            <a href="?action=reject&id=<?= $r['id'] ?>"
               class="btn btn-danger btn-sm">
               Reject
            </a>

        <?php else: ?>
            --
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; ?>

</tbody>

</table>

</div>

</div>
</div>

<?php include '../../../includes/footer.php'; ?>