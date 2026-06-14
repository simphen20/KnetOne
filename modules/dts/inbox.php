<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$user_id = $_SESSION['user_id'];

$stats = $conn->query("
    SELECT
        COUNT(*) total_docs,
        SUM(status='Pending') pending_docs,
        SUM(status='Approved') approved_docs,
        SUM(status='Rejected') rejected_docs
    FROM dts_documents
")->fetch_assoc();

$pending = $conn->prepare("
    SELECT *
    FROM dts_documents
    WHERE assigned_to = ?
      AND status IN ('Pending','In Progress')
");

$pending->bind_param("i", $user_id);
$pending->execute();
$pendingDocs = $pending->get_result();
?>

<div class="main-content p-4">

<h3 class="text-primary">Workflow Cockpit</h3>

<div class="row">

<div class="col-md-3">
<div class="card"><div class="card-body">
Total: <?= $stats['total_docs'] ?>
</div></div>
</div>

<div class="col-md-3">
<div class="card"><div class="card-body">
Pending: <?= $stats['pending_docs'] ?>
</div></div>
</div>

<div class="col-md-3">
<div class="card"><div class="card-body">
Approved: <?= $stats['approved_docs'] ?>
</div></div>
</div>

<div class="col-md-3">
<div class="card"><div class="card-body">
Rejected: <?= $stats['rejected_docs'] ?>
</div></div>
</div>

</div>

<br>

<table class="table">
<tr>
<th>Doc</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php while($d = $pendingDocs->fetch_assoc()): ?>
<tr>
<td><?= $d['document_no'] ?></td>
<td><?= $d['status'] ?></td>
<td>
<a href="view_document.php?id=<?= $d['id'] ?>" class="btn btn-primary btn-sm">
Open
</a>
</td>
</tr>
<?php endwhile; ?>

</table>

</div>

<?php include '../../includes/footer.php'; ?>