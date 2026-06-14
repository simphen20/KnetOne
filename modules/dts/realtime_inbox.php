<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$user_id = $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| MY ACTIVE TASKS
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT *,
    DATEDIFF(NOW(), date_received) as waiting_days
    FROM dts_documents
    WHERE assigned_to = ?
    AND status IN ('Pending','In Progress')
    ORDER BY priority DESC,date_received ASC
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$tasks = $stmt->get_result();

/*
|--------------------------------------------------------------------------
| NOTIFICATIONS
|--------------------------------------------------------------------------
*/
$notifications = $conn->prepare("
    SELECT n.*, d.document_no
    FROM dts_notifications n
    JOIN dts_documents d ON d.id=n.document_id
    WHERE n.user_id=?
    ORDER BY n.created_at DESC
    LIMIT 20
");
$notifications->bind_param("i",$user_id);
$notifications->execute();
$alerts = $notifications->get_result();
?>

<div class="main-content p-4">
<div class="container-fluid">

<h3 class="fw-bold text-primary mb-4">
    <i class="fas fa-bell me-2"></i>
    Real-Time Workflow Inbox
</h3>

<!-- ACTIVE TASKS -->
<div class="card shadow-sm border-0 mb-4">
<div class="card-header bg-white fw-bold">
My Active Approvals
</div>

<div class="table-responsive">
<table class="table table-hover">

<thead class="table-light">
<tr>
    <th>Doc No</th>
    <th>Title</th>
    <th>Priority</th>
    <th>Waiting Days</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php while($row=$tasks->fetch_assoc()): ?>

<tr>
    <td><?= $row['document_no'] ?></td>
    <td><?= $row['title'] ?></td>

    <td>
        <?php if($row['priority']=='High'): ?>
            <span class="badge bg-danger">High</span>
        <?php else: ?>
            <span class="badge bg-secondary"><?= $row['priority'] ?></span>
        <?php endif; ?>
    </td>

    <td>
        <?php if($row['waiting_days'] > 3): ?>
            <span class="text-danger fw-bold">
                <?= $row['waiting_days'] ?> Days
            </span>
        <?php else: ?>
            <?= $row['waiting_days'] ?> Days
        <?php endif; ?>
    </td>

    <td><?= $row['status'] ?></td>

    <td>
        <a href="view_document.php?id=<?= $row['id'] ?>"
           class="btn btn-sm btn-primary">
            Open
        </a>
    </td>
</tr>

<?php endwhile; ?>

</tbody>
</table>
</div>
</div>

<!-- NOTIFICATIONS -->
<div class="card shadow-sm border-0">
<div class="card-header bg-white fw-bold">
Recent Notifications
</div>

<div class="card-body">

<?php if($alerts->num_rows > 0): ?>

    <?php while($n=$alerts->fetch_assoc()): ?>

        <div class="border-bottom pb-2 mb-2">

            <div class="fw-bold">
                <?= $n['document_no'] ?>
            </div>

            <small class="text-muted">
                <?= $n['message'] ?>
            </small>

            <div class="text-muted small">
                <?= date('d M Y H:i',strtotime($n['created_at'])) ?>
            </div>

        </div>

    <?php endwhile; ?>

<?php else: ?>

No notifications yet.

<?php endif; ?>

</div>
</div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>