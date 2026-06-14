<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$result = $conn->query("SELECT * FROM dts_documents WHERE status = 'Rejected' ORDER BY date_received DESC");
?>

<div class="main-content">
<div class="container-fluid">

<h3 class="fw-bold text-danger mb-4">
    <i class="fas fa-times-circle me-2"></i>Rejected Documents
</h3>

<div class="card shadow-sm border-0">
<div class="card-body p-0">

<table class="table table-hover align-middle mb-0">
<thead class="table-light">
<tr>
    <th>Doc No</th>
    <th>Title</th>
    <th>Dept</th>
    <th>Reason / Comments</th>
    <th>Attachment</th>
    <th>Date</th>
    <th class="text-end">Actions</th>
</tr>
</thead>

<tbody>

<?php while($row = $result->fetch_assoc()): ?>
<tr>

<td class="fw-bold text-danger"><?= $row['document_no'] ?></td>
<td><?= $row['title'] ?></td>
<td><?= $row['assigned_dept'] ?></td>

<td>
    <button class="btn btn-sm btn-outline-dark"
        onclick="openComments('<?= $row['document_no'] ?>')">
        View Reason
    </button>
</td>

<td>
<?php if ($row['attachment']): ?>
    <a href="../../uploads/dts/<?= $row['attachment'] ?>" target="_blank">File</a>
<?php else: ?>
    No file
<?php endif; ?>
</td>

<td><?= date('d M Y', strtotime($row['date_received'])) ?></td>

<td class="text-end">
    <button class="btn btn-sm btn-outline-secondary"
        onclick="openComments('<?= $row['document_no'] ?>')">
        Comments
    </button>
</td>

</tr>
<?php endwhile; ?>

</tbody>
</table>

</div>
</div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>
<?php include '../dts/comment_modal.php'; ?>
<script src="../dts/comments.js"></script>