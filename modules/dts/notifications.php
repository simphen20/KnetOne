<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$session_user_id = $_SESSION['user_id'] ?? 0;

/*
|--------------------------------------------------------------------------
| FETCH CURRENT LOGGED-IN USER'S DEPARTMENT PROFILE
|--------------------------------------------------------------------------
*/
$user_dept = "";
if (isset($_SESSION['department'])) {
    $user_dept = trim($_SESSION['department']);
} elseif ($session_user_id > 0) {
    $u_stmt = $conn->prepare("SELECT department FROM users WHERE id = ?");
    $u_stmt->bind_param("i", $session_user_id);
    $u_stmt->execute();
    $u_res = $u_stmt->get_result()->fetch_assoc();
    if ($u_res) {
        $user_dept = trim($u_res['department'] ?? '');
    }
}

/*
|--------------------------------------------------------------------------
| COUNT UNREAD NOTIFICATIONS WITHIN SECURED PROFILE BOUNDARIES
|--------------------------------------------------------------------------
*/
$unread_stmt = $conn->prepare("
    SELECT COUNT(n.id) as total
    FROM dts_notifications n
    INNER JOIN dts_documents d ON n.document_id = d.id
    WHERE n.is_read = 0 
    AND (d.assigned_to = ? OR LOWER(d.assigned_dept) = LOWER(?))
");
$unread_stmt->bind_param("is", $session_user_id, $user_dept);
$unread_stmt->execute();
$unread = $unread_stmt->get_result()->fetch_assoc();
$unread_count = $unread['total'] ?? 0;

/*
|--------------------------------------------------------------------------
| FETCH NOTIFICATIONS LINKED TO ENTITLED PIPELINES
|--------------------------------------------------------------------------
*/
$sql_stmt = $conn->prepare("
    SELECT n.*, d.document_no, d.title AS doc_title
    FROM dts_notifications n
    INNER JOIN dts_documents d ON n.document_id = d.id
    WHERE d.assigned_to = ? OR LOWER(d.assigned_dept) = LOWER(?)
    ORDER BY n.created_at DESC
    LIMIT 50
");
$sql_stmt->bind_param("is", $session_user_id, $user_dept);
$sql_stmt->execute();
$result = $sql_stmt->get_result();
?>

<div class="main-content p-4">
<div class="container-fluid">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="text-primary fw-bold">🔔 Live Notifications</h3>
        <small class="text-muted">System alerts & workflow updates scoped to your clearance</small>
    </div>

    <div class="badge bg-danger p-2 fs-6 shadow-sm">
        <i class="fas fa-envelope me-1"></i> Unread: <?= (int)$unread_count ?>
    </div>
</div>

<!-- NOTIFICATIONS CARD -->
<div class="card shadow-sm border-0">
<div class="card-header bg-white fw-bold text-dark d-flex justify-content-between align-items-center">
    <span>Notification Center</span>
    <span class="badge bg-light text-muted border fw-normal"><i class="fas fa-user-shield text-success me-1"></i> Protected Feed</span>
</div>

<div class="card-body p-0">

<?php if ($result && $result->num_rows > 0): ?>

    <ul class="list-group list-group-flush">

        <?php while ($row = $result->fetch_assoc()): ?>
        <?php 
            $is_unread = ((int)$row['is_read'] === 0);
            $bg_class = $is_unread ? 'bg-light border-start border-3 border-warning' : '';
        ?>

        <li class="list-group-item d-flex justify-content-between align-items-center p-3 <?= $bg_class ?>">

            <div>
                <span class="badge bg-secondary mb-2 fw-mono"><?= htmlspecialchars($row['document_no'] ?? 'DOC') ?></span>
                <div class="fw-bold text-dark mb-1">
                    <?= htmlspecialchars($row['message']) ?>
                </div>
                
                <small class="text-muted d-block">
                    <i class="far fa-file-alt me-1"></i> File context: <span class="text-primary"><?= htmlspecialchars($row['doc_title'] ?? 'Unknown Reference') ?></span>
                    <span class="mx-2">•</span>
                    <i class="far fa-clock me-1"></i> <?= date('d M Y H:i', strtotime($row['created_at'])) ?>
                </small>
            </div>

            <div>
                <?php if ($is_unread): ?>
                    <span class="badge bg-warning text-dark px-3 py-2 shadow-sm"><i class="fas fa-circle me-1 small"></i> New Alert</span>
                <?php else: ?>
                    <span class="badge bg-light text-muted border px-3 py-2"><i class="fas fa-check me-1"></i> Acknowledged</span>
                <?php endif; ?>
            </div>

        </li>

        <?php endwhile; ?>

    </ul>

<?php else: ?>

    <div class="text-center p-5 text-muted">
        <i class="fas fa-bell-slash fa-3x text-black-50 mb-3"></i>
        <p class="mb-0 fw-semibold">Your structural feed is clear.</p>
        <small class="text-muted">No workflow notification items are flagged for your profile boundaries at present.</small>
    </div>

<?php endif; ?>

</div>
</div>

</div>
</div>

<style>
.fw-mono { font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
.list-group-item { transition: background-color 0.2s ease; }
.list-group-item:hover { background-color: rgba(0, 0, 0, 0.015) !important; }
</style>

<?php include '../../includes/footer.php'; ?>