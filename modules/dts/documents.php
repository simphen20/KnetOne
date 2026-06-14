<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$session_user_id = $_SESSION['user_id'] ?? 0;
$success = "";
$error = "";

/*
|--------------------------------------------------------------------------
| FETCH CURRENT LOGGED-IN USER'S DEPARTMENT PROFILE
|--------------------------------------------------------------------------
*/
$user_dept = "";
if (isset($_SESSION['department'])) {
    $user_dept = trim($_SESSION['department']);
} elseif ($session_user_id > 0) {
    // Fallback database lookup if department is not stored in the session matrix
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
| ACTION HANDLING (Workflow Validation & Redirection Engine)
|--------------------------------------------------------------------------
*/
if (isset($_POST['update_status'])) {

    $doc_id = intval($_POST['doc_id']);
    $new_status = trim($_POST['status']);
    $redirect_to = isset($_POST['redirect_to']) ? intval($_POST['redirect_to']) : 0;

    // Fetch context validation properties from target document
    $check_stmt = $conn->prepare("SELECT status, assigned_to, assigned_dept FROM dts_documents WHERE id = ?");
    $check_stmt->bind_param("i", $doc_id);
    $check_stmt->execute();
    $doc_data = $check_stmt->get_result()->fetch_assoc();

    if ($doc_data) {
        $assigned_user_id = intval($doc_data['assigned_to']);
        $assigned_dept_name = trim($doc_data['assigned_dept']);

        // Normalize matching variables
        $is_assigned_user = ($session_user_id === $assigned_user_id);
        $is_assigned_dept = (!empty($user_dept) && strtolower($user_dept) === strtolower($assigned_dept_name));

        // Authorization Gateway Rule
        if ($is_assigned_user || $is_assigned_dept) {
            
            $old = [
                'status' => $doc_data['status'],
                'assigned_to' => $doc_data['assigned_to']
            ];

            if ($redirect_to > 0 && $redirect_to !== $assigned_user_id) {
                // Fetch new recipient's department to auto-align document routing boundaries
                $redir_stmt = $conn->prepare("SELECT department FROM users WHERE id = ?");
                $redir_stmt->bind_param("i", $redirect_to);
                $redir_stmt->execute();
                $redir_user = $redir_stmt->get_result()->fetch_assoc();
                $new_dept = $redir_user ? trim($redir_user['department']) : $assigned_dept_name;

                // Document update sequence carrying explicit handover parameters
                $stmt = $conn->prepare("UPDATE dts_documents SET status=?, assigned_to=?, assigned_dept=? WHERE id=?");
                $stmt->bind_param("sisi", $new_status, $redirect_to, $new_dept, $doc_id);
                $action_type = 'REDIRECT_DOCUMENT';
                $new_values = ['status' => $new_status, 'assigned_to' => $redirect_to, 'assigned_dept' => $new_dept];
            } else {
                // Pure state change optimization sequence
                $stmt = $conn->prepare("UPDATE dts_documents SET status=? WHERE id=?");
                $stmt->bind_param("si", $new_status, $doc_id);
                $action_type = 'UPDATE_DOCUMENT_STATUS';
                $new_values = ['status' => $new_status];
            }
            
            if ($stmt->execute()) {
                // AUDIT LOG 
                $stmt2 = $conn->prepare("INSERT INTO audit_log 
                    (user_id, action, table_name, record_id, old_values, new_values, ip_address) 
                    VALUES (?, ?, 'dts_documents', ?, ?, ?, ?)");

                $old_json = json_encode($old);
                $new_json = json_encode($new_values);
                $ip = $_SERVER['REMOTE_ADDR'];

                $stmt2->bind_param("isssss", $session_user_id, $action_type, $doc_id, $old_json, $new_json, $ip);
                $stmt2->execute();
                
                $success = "Document workflow processed successfully.";
            } else {
                $error = "Database execution error. Update terminated.";
            }
        } else {
            $error = "Access Denied: You do not hold execution authorities to modify or redirect this document.";
        }
    } else {
        $error = "Document profile targeting index not found.";
    }
}

/**
 * DASHBOARD STATS
 */
$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(status='Pending' OR status LIKE 'Pending%') as pending,
        SUM(status='Approved' OR status='Fully Approved') as approved,
        SUM(status='Rejected') as rejected
    FROM dts_documents
")->fetch_assoc();

/**
 * DOCUMENT LIST
 */
$docs = $conn->query("SELECT * FROM dts_documents ORDER BY id DESC");

/**
 * CACHE ACTIVE USERS LIST FOR THE ROUTING DROPDOWNS
 */
$users_list = [];
$users_query = $conn->query("SELECT id, full_name, department FROM users ORDER BY full_name ASC");
if ($users_query) {
    while ($u = $users_query->fetch_assoc()) {
        $users_list[] = $u;
    }
}
?>

<div class="main-content">
<div class="container-fluid">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4 pt-3">
    <h3 class="fw-bold text-primary mb-0">📄 Document Workflow System</h3>
</div>

<!-- REAL-TIME CONSOLE NOTIFICATIONS -->
<?php if(!empty($success)): ?>
<div class="alert alert-success border-0 shadow-sm mb-4"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if(!empty($error)): ?>
<div class="alert alert-danger border-0 shadow-sm mb-4">⚠️ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- KPI CARDS -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm p-3 border-0">
            <h6 class="text-muted fw-bold small uppercase">Total Documents</h6>
            <h3><?= intval($stats['total'] ?? 0) ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm p-3 border-0 text-warning">
            <h6 class="text-muted fw-bold small uppercase">Pending</h6>
            <h3><?= intval($stats['pending'] ?? 0) ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm p-3 border-0 text-success">
            <h6 class="text-muted fw-bold small uppercase">Approved</h6>
            <h3><?= intval($stats['approved'] ?? 0) ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm p-3 border-0 text-danger">
            <h6 class="text-muted fw-bold small uppercase">Rejected</h6>
            <h3><?= intval($stats['rejected'] ?? 0) ?></h3>
        </div>
    </div>
</div>

<!-- DOCUMENT TABLE -->
<div class="card shadow-sm border-0">
<div class="card-body table-responsive">

<table class="table table-hover align-middle">
<thead class="table-light">
<tr>
    <th>Doc No</th>
    <th>Title</th>
    <th>Department Target</th>
    <th>Priority</th>
    <th>Status</th>
    <th>Date Received</th>
    <th class="text-center" style="width: 380px;">Workflow Control Authority</th>
</tr>
</thead>

<tbody>
<?php while($d = $docs->fetch_assoc()): 
    $raw_status = trim($d['status'] ?? '');
    
    if (stripos($raw_status, 'Rejected') !== false) {
        $badge_class = "bg-danger text-white";
    } elseif (stripos($raw_status, 'Fully Approved') !== false || $raw_status === 'Approved') {
        $badge_class = "bg-success text-white";
    } elseif (stripos($raw_status, 'Verified') !== false) {
        $badge_class = "bg-info text-white";
    } elseif (stripos($raw_status, 'Revision Requested') !== false) {
        $badge_class = "bg-warning text-dark";
    } elseif (stripos($raw_status, 'Under Review') !== false) {
        $badge_class = "bg-info text-dark";
    } elseif (stripos($raw_status, 'Pending Level 2') !== false) {
        $badge_class = "bg-primary text-white";
    } elseif (stripos($raw_status, 'Pending Level 3') !== false) {
        $badge_class = "bg-dark text-white";
    } elseif (stripos($raw_status, 'Pending Level 4') !== false) {
        $badge_class = "bg-secondary text-white";
    } else {
        $badge_class = "bg-warning text-dark";
    }

    // Evaluate approval rights for this specific document row entry iteration
    $row_assigned_user = intval($d['assigned_to']);
    $row_assigned_dept = trim($d['assigned_dept'] ?? '');

    $is_assigned_user = ($session_user_id === $row_assigned_user);
    $is_assigned_dept = (!empty($user_dept) && strtolower($user_dept) === strtolower($row_assigned_dept));

    $has_approver_rights = ($is_assigned_user || $is_assigned_dept);
?>

<tr>
<td><span class="fw-mono text-secondary"><?= htmlspecialchars($d['document_no']) ?></span></td>
<td>
    <a href="review.php?id=<?= $d['id'] ?>" class="text-decoration-none fw-bold text-dark text-primary-hover">
        <?= htmlspecialchars($d['title']) ?>
    </a>
</td>
<td><span class="badge bg-light text-dark border"><i class="fas fa-building me-1 text-muted"></i><?= htmlspecialchars($row_assigned_dept) ?></span></td>

<td>
    <span class="badge bg-light text-dark border"><?= htmlspecialchars($d['priority']) ?></span>
</td>

<td>
    <span class="badge <?= $badge_class ?> px-2 py-2 w-100 text-center" style="min-width: 110px; display: inline-block;">
        <?= htmlspecialchars($raw_status) ?>
    </span>
</td>

<td><small class="text-muted"><?= htmlspecialchars($d['date_received']) ?></small></td>

<td class="text-center">
<?php if ($has_approver_rights): ?>
    <!-- Authorized View: Access Granted to Update Workflow States & Route Assigner -->
    <form method="POST" class="d-flex gap-1 justify-content-center align-items-center">
        <input type="hidden" name="doc_id" value="<?= $d['id'] ?>">
        
        <!-- Workflow Actions (Including Verified) -->
        <select name="status" class="form-select form-select-sm border-primary" style="max-width: 125px;">
            <option value="Pending" <?= ($raw_status == 'Pending') ? 'selected' : '' ?>>Pending</option>
            <option value="Under Review" <?= ($raw_status == 'Under Review') ? 'selected' : '' ?>>Under Review</option>
            <option value="Verified" <?= ($raw_status == 'Verified') ? 'selected' : '' ?>>Verified</option>
            <option value="Approved" <?= ($raw_status == 'Approved' || $raw_status == 'Fully Approved') ? 'selected' : '' ?>>Approved</option>
            <option value="Rejected" <?= ($raw_status == 'Rejected') ? 'selected' : '' ?>>Rejected</option>
        </select>

        <!-- Redirection Module -->
        <select name="redirect_to" class="form-select form-select-sm border-secondary text-muted" style="max-width: 145px;">
            <option value="0">↳ Keep Holder</option>
            <?php foreach($users_list as $user): ?>
                <option value="<?= $user['id'] ?>" <?= ($row_assigned_user === intval($user['id'])) ? 'disabled text-light' : '' ?>>
                    <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['department']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <button name="update_status" class="btn btn-sm btn-primary px-2 shadow-sm">
            Update
        </button>
    </form>
<?php else: ?>
    <!-- Restricting Access View: Read & Comment Capabilities Only -->
    <span class="badge bg-light text-muted border px-3 py-2 w-100"><i class="fas fa-eye me-1"></i> View &amp; Comment Only</span>
<?php endif; ?>
</td>

</tr>
<?php endwhile; ?>
</tbody>

</table>

</div>
</div>

</div>
</div>

<style>
.fw-mono { font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
.text-primary-hover:hover { color: #0d6efd !important; text-decoration: underline !important; }
.uppercase { text-transform: uppercase; letter-spacing: 0.5px; }
</style>

<?php include '../../includes/footer.php'; ?>