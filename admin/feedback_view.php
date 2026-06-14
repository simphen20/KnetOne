<?php
// admin/feedback_view.php

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (function_exists('has_permission')) {
    if (!has_permission('feedback_view')) {
        die("<div class='alert alert-danger m-4'>Access Denied.</div>");
    }
}

/* =========================
   STATUS ACTIONS
========================= */
if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    $conn->query("UPDATE feedback SET status='read' WHERE id=$id");
    header("Location: feedback_view.php");
    exit;
}

if (isset($_GET['mark_resolved'])) {
    $id = intval($_GET['mark_resolved']);
    $conn->query("UPDATE feedback SET status='resolved' WHERE id=$id");
    header("Location: feedback_view.php");
    exit;
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
<div class="container-fluid">

    <!-- HEADER -->
    <div class="mb-3">
        <h2 class="fw-bold text-primary">
            <i class="fas fa-comments me-2"></i> Feedback Center
        </h2>
        <p class="text-muted">Manage user messages and support requests</p>
    </div>

    <!-- SEARCH -->
    <form method="GET" class="row g-2 mb-3">

        <div class="col-md-8">
            <input type="text" name="search" class="form-control"
                   placeholder="Search email, phone, message..."
                   value="<?= $_GET['search'] ?? '' ?>">
        </div>

        <div class="col-md-2">
            <button class="btn btn-primary w-100">Search</button>
        </div>

        <div class="col-md-2">
            <a href="feedback_view.php" class="btn btn-secondary w-100">Reset</a>
        </div>

    </form>

    <!-- TABLE -->
    <div class="card shadow-sm border-0">
    <div class="card-body table-responsive">

        <table class="table table-hover table-bordered align-middle">
            <thead class="table-primary">
                <tr>
                    <th>#</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php
            $where = "WHERE 1=1";

            if (!empty($_GET['search'])) {
                $s = $conn->real_escape_string($_GET['search']);
                $where .= " AND (email LIKE '%$s%' 
                            OR phone LIKE '%$s%' 
                            OR message LIKE '%$s%')";
            }

            $sql = "SELECT * FROM feedback $where ORDER BY id DESC";
            $result = $conn->query($sql);

            $i = 1;

            while ($row = $result->fetch_assoc()):

                // ✅ SAFE STATUS HANDLING (fixes your warning)
                $status = $row['status'] ?? 'new';
            ?>

            <tr>
                <td><?= $i++ ?></td>

                <td><?= htmlspecialchars($row['email']) ?></td>

                <td><?= htmlspecialchars($row['phone']) ?></td>

                <td>
                    <?= substr(htmlspecialchars($row['message']), 0, 60) ?>...
                </td>

                <td>
                    <?php if ($status == 'new'): ?>
                        <span class="badge bg-danger">New</span>

                    <?php elseif ($status == 'read'): ?>
                        <span class="badge bg-warning text-dark">Read</span>

                    <?php else: ?>
                        <span class="badge bg-success">Resolved</span>
                    <?php endif; ?>
                </td>

                <td>
                    <?= date('d M Y H:i', strtotime($row['created_at'])) ?>
                </td>

                <td>

                    <!-- VIEW -->
                    <button class="btn btn-sm btn-primary"
                        onclick="viewFeedback(`<?= htmlspecialchars($row['message'], ENT_QUOTES) ?>`)">
                        <i class="fas fa-eye"></i>
                    </button>

                    <!-- MARK READ -->
                    <a href="?mark_read=<?= $row['id'] ?>"
                       class="btn btn-sm btn-warning">
                        Read
                    </a>

                    <!-- RESOLVE -->
                    <a href="?mark_resolved=<?= $row['id'] ?>"
                       class="btn btn-sm btn-success">
                        Done
                    </a>

                </td>
            </tr>

            <?php endwhile; ?>

            </tbody>
        </table>

    </div>
    </div>

</div>
</div>

<!-- ================= VIEW MODAL ================= -->
<div class="modal fade" id="feedbackModal">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Feedback Message</h5>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <p id="feedbackMessage"></p>
            </div>

        </div>
    </div>
</div>

<script>
function viewFeedback(message) {
    document.getElementById('feedbackMessage').innerText = message;
    new bootstrap.Modal(document.getElementById('feedbackModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>