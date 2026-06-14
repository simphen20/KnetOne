<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$sql = "SELECT * FROM dts_documents WHERE status = 'Approved' ORDER BY date_received DESC";
$result = $conn->query($sql);
?>

<div class="main-content p-4">
<div class="container-fluid">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-success">
        <i class="fas fa-check-circle me-2"></i>Approved Documents
    </h3>
</div>

<div class="card shadow-sm border-0">
<div class="card-body p-0">

<div class="table-responsive">
<table class="table table-hover align-middle mb-0">

<thead class="table-light">
<tr>
    <th>Doc No</th>
    <th>Title</th>
    <th>Category</th>
    <th>Dept</th>
    <th>Priority</th>
    <th>Attachment</th>
    <th>Date</th>
    <th class="text-end">Actions</th>
</tr>
</thead>

<tbody>

<?php if ($result && $result->num_rows > 0): ?>
    <?php while($row = $result->fetch_assoc()): ?>
    <tr>

        <td class="fw-bold text-success">
            <?= htmlspecialchars($row['document_no']) ?>
        </td>

        <td><?= htmlspecialchars($row['title']) ?></td>

        <td><?= htmlspecialchars($row['category']) ?></td>

        <td><?= htmlspecialchars($row['assigned_dept']) ?></td>

        <td>
            <span class="badge bg-success"><?= $row['status'] ?></span>
        </td>

        <td>
            <?php if (!empty($row['attachment'])): ?>
                <a href="../../uploads/dts/<?= $row['attachment'] ?>" target="_blank"
                   class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-paperclip"></i>
                </a>
            <?php else: ?>
                <span class="text-muted">No file</span>
            <?php endif; ?>
        </td>

        <td><?= date('d M Y', strtotime($row['date_received'])) ?></td>

        <td class="text-end">

            <!-- VIEW FIXED -->
            <a href="view_document.php?id=<?= $row['id'] ?>"
               class="btn btn-sm btn-info">
                <i class="fas fa-eye"></i> View
            </a>

        </td>

    </tr>
    <?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="8" class="text-center py-5 text-muted">
        No approved documents.
    </td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

</div>
</div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>