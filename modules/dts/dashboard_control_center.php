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
| SAFE TOTAL COUNTS (Scoped to authorized records only)
|--------------------------------------------------------------------------
*/
$count_sql = "SELECT 
    COUNT(*) AS total,
    SUM(status LIKE 'Pending%') AS pending,
    SUM(status='Fully Approved' OR status='Approved') AS approved 
    FROM dts_documents 
    WHERE assigned_to = ? OR LOWER(assigned_dept) = LOWER(?)";

$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("is", $session_user_id, $user_dept);
$count_stmt->execute();
$counts = $count_stmt->get_result()->fetch_assoc();

$totalDocs   = $counts['total'] ?? 0;
$pendingDocs = $counts['pending'] ?? 0;
$approvedDocs = $counts['approved'] ?? 0;

/*
|--------------------------------------------------------------------------
| RECENT AUTHORIZED DOCUMENTS ONLY (Row-Level Security Filter)
|--------------------------------------------------------------------------
*/
$docs_stmt = $conn->prepare("
    SELECT 
        d.id,
        d.document_no,
        d.title,
        d.status,
        d.current_level,
        d.priority,
        d.assigned_to,
        d.assigned_dept,
        d.created_at,
        u.full_name AS assigned_user
    FROM dts_documents d
    LEFT JOIN users u ON d.assigned_to = u.id
    WHERE d.assigned_to = ? OR LOWER(d.assigned_dept) = LOWER(?)
    ORDER BY d.created_at DESC
    LIMIT 10
");
$docs_stmt->bind_param("is", $session_user_id, $user_dept);
$docs_stmt->execute();
$docs = $docs_stmt->get_result();

if (!$docs) {
    die("DOCUMENT QUERY ERROR: " . $conn->error);
}

/*
|--------------------------------------------------------------------------
| RECENT ACTIVITY LOGS (Scoped to user contextual visibility limits)
|--------------------------------------------------------------------------
*/
$logs_stmt = $conn->prepare("
    SELECT al.*, u.username
    FROM audit_log al
    LEFT JOIN users u ON al.user_id = u.id
    INNER JOIN dts_documents d ON al.record_id = d.id
    WHERE al.table_name='dts_documents' 
    AND (d.assigned_to = ? OR LOWER(d.assigned_dept) = LOWER(?))
    ORDER BY al.created_at DESC
    LIMIT 10
");
$logs_stmt->bind_param("is", $session_user_id, $user_dept);
$logs_stmt->execute();
$logs = $logs_stmt->get_result();

?>

<div class="main-content p-4">
<div class="container-fluid">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary">
            <i class="fas fa-tachometer-alt me-2"></i>
            DTS Control Center
        </h3>
        <small class="text-muted">Live workflow monitoring dashboard (Secured View-Mode)</small>
    </div>
</div>

<!-- SUMMARY -->
<div class="row mb-4">

    <div class="col-md-4">
        <div class="card bg-primary text-white shadow-sm">
            <div class="card-body">
                <h6>Your Total Entitled Documents</h6>
                <h2><?= (int)$totalDocs ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card bg-warning text-white shadow-sm">
            <div class="card-body">
                <h6>Pending Action</h6>
                <h2><?= (int)$pendingDocs ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card bg-success text-white shadow-sm">
            <div class="card-body">
                <h6>Approved Pipelines</h6>
                <h2><?= (int)$approvedDocs ?></h2>
            </div>
        </div>
    </div>

</div>

<div class="row">

<!-- DOCUMENT TABLE -->
<div class="col-md-8">

<div class="card shadow-sm">
<div class="card-header bg-white fw-bold text-dark d-flex justify-content-between align-items-center">
    <span>Recent Documents</span>
    <span class="badge bg-light text-muted border fw-normal"><i class="fas fa-shield-alt text-success me-1"></i> Access Restricted</span>
</div>

<div class="card-body p-0">

<table class="table table-hover mb-0">

<thead class="table-light">
<tr>
    <th>Doc No</th>
    <th>Title</th>
    <th>Status</th>
    <th>Level</th>
    <th>Priority</th>
    <th>Progress</th>
    <th class="text-center">Action</th>
</tr>
</thead>

<tbody>

<?php if ($docs && $docs->num_rows > 0): ?>

    <?php while($d = $docs->fetch_assoc()): ?>
    
    <?php
        /* Dynamic Status Color Assignment Logic */
        $status_clean = trim($d['status'] ?? '-');
        $status_badge_color = "bg-secondary text-white";

        if (stripos($status_clean, 'Fully Approved') !== false || stripos($status_clean, 'Approved') !== false) {
            $status_badge_color = "bg-success text-white";
        } elseif (stripos($status_clean, 'Rejected') !== false) {
            $status_badge_color = "bg-danger text-white";
        } elseif (stripos($status_clean, 'Verified') !== false) {
            $status_badge_color = "bg-info text-white";
        } elseif (stripos($status_clean, 'Revision') !== false || stripos($status_clean, 'Revise') !== false || stripos($status_clean, 'Under Review') !== false) {
            $status_badge_color = "bg-warning text-dark";
        } elseif (stripos($status_clean, 'Level 1') !== false) {
            $status_badge_color = "bg-primary text-white";
        } elseif (stripos($status_clean, 'Level 2') !== false) {
            $status_badge_color = "bg-info text-dark";
        } elseif (stripos($status_clean, 'Level 3') !== false) {
            $status_badge_color = "bg-dark text-white";
        } elseif (stripos($status_clean, 'Pending') !== false) {
            $status_badge_color = "bg-info text-dark";
        }
        
        /* Dynamic Priority Color Assignment Logic */
        $priority_clean = trim($d['priority'] ?? 'Normal');
        $priority_badge_color = "bg-secondary";
        
        if (stripos($priority_clean, 'High') !== false || stripos($priority_clean, 'Urgent') !== false) {
            $priority_badge_color = "bg-danger";
        } elseif (stripos($priority_clean, 'Medium') !== false) {
            $priority_badge_color = "bg-warning text-dark";
        }

        /* Double-Check Entitlements (User ID or Department Group matching bounds) */
        $row_assigned_user = intval($d['assigned_to']);
        $row_assigned_dept = trim($d['assigned_dept'] ?? '');

        $is_user_recipient = ($session_user_id === $row_assigned_user);
        $is_dept_recipient = (!empty($user_dept) && strtolower($user_dept) === strtolower($row_assigned_dept));
        $has_legitimate_access = ($is_user_recipient || $is_dept_recipient);
    ?>

    <tr>

        <td class="fw-bold fw-mono text-secondary">
            <?= htmlspecialchars($d['document_no'] ?? '-') ?>
        </td>

        <td class="fw-semibold text-dark">
            <?= htmlspecialchars($d['title'] ?? '-') ?>
        </td>

        <td>
            <span class="badge <?= $status_badge_color ?> px-2 py-1">
                <?= htmlspecialchars($status_clean) ?>
            </span>
        </td>

        <td>
            <span class="badge bg-light text-dark border">Level <?= (int)($d['current_level'] ?? 1) ?></span>
        </td>

        <td>
            <span class="badge <?= $priority_badge_color ?>">
                <?= htmlspecialchars($priority_clean) ?>
            </span>
        </td>

        <td>
            <?php
                $level = (int)($d['current_level'] ?? 1);
                $progress = min(100, $level * 25);
            ?>
            <div class="progress" style="height: 16px; border-radius:8px;">
                <div class="progress-bar font-monospace" style="width: <?= $progress ?>%; font-size:10px; line-height:16px;">
                    <?= $progress ?>%
                </div>
            </div>
        </td>

        <td class="text-center">
            <?php if ($has_legitimate_access): ?>
                <a href="view_document.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-primary shadow-sm px-3">
                    <i class="fas fa-folder-open me-1"></i> Open
                </a>
            <?php else: ?>
                <button class="btn btn-sm btn-light border text-muted px-2" disabled title="Access Denied: Restricted Pipeline">
                    <i class="fas fa-lock text-danger me-1"></i> Locked
                </button>
            <?php endif; ?>
        </td>

    </tr>

    <?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="7" class="text-center text-muted py-5">
        <i class="fas fa-user-shield fa-2x text-black-50 mb-2"></i><br>
        No active documents assigned to your structural clearance desk profile.
    </td>
</tr>

<?php endif; ?>

</tbody>
</table>

</div>
</div>

</div>

<!-- ACTIVITY CONTAINER -->
<div class="col-md-4">

<div class="card shadow-sm">
<div class="card-header bg-white fw-bold text-dark">
    Recent Activity (Your Scope)
</div>

<div class="card-body" style="max-height:420px; overflow:auto;">

<?php if ($logs && $logs->num_rows > 0): ?>

    <?php while($l = $logs->fetch_assoc()): ?>

        <div class="border-bottom mb-2 pb-2">

            <strong><?= htmlspecialchars($l['username'] ?? 'System') ?></strong>

            <span class="badge bg-dark float-end">
                <?= htmlspecialchars($l['action']) ?>
            </span>

            <small class="text-muted d-block mt-1">
                <i class="far fa-clock me-1"></i><?= date('d M Y H:i', strtotime($l['created_at'])) ?>
            </small>

        </div>

    <?php endwhile; ?>

<?php else: ?>
    <div class="text-center py-4 text-muted">
        <small><i class="fas fa-history me-1"></i> No recent audit records found inside current access view.</small>
    </div>
<?php endif; ?>

</div>
</div>

</div>

</div>

</div>
</div>

<style>
.fw-mono { font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
</style>

<?php include '../../includes/footer.php'; ?>