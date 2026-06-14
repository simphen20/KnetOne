<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$user_id = $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| GLOBAL STATS
|--------------------------------------------------------------------------
*/
$stats = $conn->query("
    SELECT
        COUNT(*) total_docs,
        SUM(status='Pending') pending_docs,
        SUM(status='Approved') approved_docs,
        SUM(status='Rejected') rejected_docs,
        SUM(status='In Progress') progress_docs
    FROM dts_documents
")->fetch_assoc();

/*
|--------------------------------------------------------------------------
| MY PENDING APPROVALS
|--------------------------------------------------------------------------
*/
$pending = $conn->prepare("
    SELECT *
    FROM dts_documents
    WHERE assigned_to = ?
    AND status IN ('Pending','In Progress')
    ORDER BY date_received DESC
");

$pending->bind_param("i", $user_id);
$pending->execute();
$pendingDocs = $pending->get_result();

/*
|--------------------------------------------------------------------------
| RECENT ACTIONS
|--------------------------------------------------------------------------
*/
$actions = $conn->prepare("
    SELECT w.*, d.document_no, d.title
    FROM dts_workflow_actions w
    JOIN dts_documents d ON d.id = w.document_id
    WHERE w.action_by = ?
    ORDER BY w.created_at DESC
    LIMIT 20
");

$actions->bind_param("i", $user_id);
$actions->execute();
$myActions = $actions->get_result();
?>

<div class="main-content p-4">
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-primary">
                <i class="fas fa-tachometer-alt me-2"></i>
                Workflow Cockpit
            </h3>
            <small class="text-muted">
                SAP-style real-time workflow dashboard
            </small>
        </div>

        <a href="create_document.php" class="btn btn-primary">
            New Document
        </a>
    </div>


    <!-- KPI SECTION -->
    <div class="row g-3 mb-4" id="statsSection">

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <small>Total Documents</small>
                    <h3><?= $stats['total_docs'] ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <small>Pending</small>
                    <h3 class="text-warning">
                        <?= $stats['pending_docs'] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <small>Approved</small>
                    <h3 class="text-success">
                        <?= $stats['approved_docs'] ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <small>Rejected</small>
                    <h3 class="text-danger">
                        <?= $stats['rejected_docs'] ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>


    <!-- MY APPROVAL QUEUE -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-bold">
            My Approval Queue
        </div>

        <div class="card-body p-0">

            <div class="table-responsive" id="queueTable">
                <table class="table table-hover mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Doc No</th>
                            <th>Title</th>
                            <th>Level</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if($pendingDocs->num_rows > 0): ?>
                        <?php while($doc = $pendingDocs->fetch_assoc()): ?>

                            <tr>

                                <td><?= $doc['document_no'] ?></td>
                                <td><?= $doc['title'] ?></td>
                                <td>Level <?= $doc['current_level'] ?></td>

                                <td>
                                    <span class="badge bg-warning">
                                        <?= $doc['status'] ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date('d M Y', strtotime($doc['date_received'])) ?>
                                </td>

                                <td class="text-end">
                                    <a href="view_document.php?id=<?= $doc['id'] ?>"
                                       class="btn btn-sm btn-primary">
                                        Open
                                    </a>
                                </td>

                            </tr>

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6"
                                class="text-center py-4 text-muted">
                                No pending approvals
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>
            </div>

        </div>
    </div>


    <!-- RECENT ACTIONS -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-bold">
            My Recent Actions
        </div>

        <div class="card-body">

            <?php if($myActions->num_rows > 0): ?>
                <?php while($a = $myActions->fetch_assoc()): ?>

                    <div class="border-start border-3 ps-3 mb-3">

                        <div class="fw-bold text-primary">
                            <?= ucfirst($a['action']) ?>
                        </div>

                        <div>
                            <?= htmlspecialchars($a['document_no']) ?>
                            -
                            <?= htmlspecialchars($a['title']) ?>
                        </div>

                        <small class="text-muted">
                            <?= date('d M Y H:i',
                                strtotime($a['created_at'])) ?>
                        </small>

                        <?php if(!empty($a['comment'])): ?>
                            <div class="mt-2">
                                <?= htmlspecialchars($a['comment']) ?>
                            </div>
                        <?php endif; ?>

                    </div>

                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center text-muted py-4">
                    No workflow actions yet
                </div>
            <?php endif; ?>

        </div>
    </div>

</div>
</div>

<script>
/*
|--------------------------------------------------------------------------
| AUTO REFRESH DASHBOARD EVERY 20 SECONDS
|--------------------------------------------------------------------------
*/
setInterval(function(){

    $("#statsSection").load(location.href + " #statsSection>*");

    $("#queueTable").load(location.href + " #queueTable>*");

}, 20000);
</script>

<?php include '../../includes/footer.php'; ?>