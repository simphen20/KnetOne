<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

$user_id = $_SESSION['user_id'] ?? 0;

/*
|--------------------------------------------------------------------------
| DASHBOARD STATS (Aggregated with safe fallback checks)
|--------------------------------------------------------------------------
*/
$stats_query = $conn->query("
    SELECT
        COUNT(*) AS total_docs,
        SUM(status='Pending' OR status LIKE 'Pending%') AS pending_docs,
        SUM(status='Approved' OR status='Fully Approved') AS approved_docs,
        SUM(status='Rejected') AS rejected_docs
    FROM dts_documents
");

$stats = $stats_query ? $stats_query->fetch_assoc() : [
    'total_docs' => 0,
    'pending_docs' => 0,
    'approved_docs' => 0,
    'rejected_docs' => 0
];


/*
|--------------------------------------------------------------------------
| WORKFLOW TRACKING QUERY (Updated for Assigned Department Mapping)
|--------------------------------------------------------------------------
*/
$sql = "
SELECT 
    d.id,
    d.document_no,
    d.title,
    d.status,
    d.current_level,
    d.priority,
    d.sla_deadline,
    d.assigned_dept,
    u.full_name AS user_recipient,

    (
        SELECT wl.action
        FROM dts_workflow_log wl
        WHERE wl.document_id = d.id
        ORDER BY wl.created_at DESC
        LIMIT 1
    ) AS last_action,

    (
        SELECT us.full_name
        FROM dts_workflow_log wl
        LEFT JOIN users us ON wl.performed_by = us.id
        WHERE wl.document_id = d.id
        ORDER BY wl.created_at DESC
        LIMIT 1
    ) AS last_actor,

    (
        SELECT wl.created_at
        FROM dts_workflow_log wl
        WHERE wl.document_id = d.id
        ORDER BY wl.created_at DESC
        LIMIT 1
    ) AS last_action_time

FROM dts_documents d
LEFT JOIN users u ON d.assigned_to = u.id
ORDER BY d.id DESC
LIMIT 200
";

$result = $conn->query($sql);


/*
|--------------------------------------------------------------------------
| STATUS COLOR BADGE ENGINE
|--------------------------------------------------------------------------
*/
function getStatusBadge($status)
{
    $status = strtolower(trim($status ?? ''));

    if (stripos($status, 'rejected') !== false) {
        return 'danger';
    } elseif (stripos($status, 'approved') !== false) {
        return 'success';
    } elseif (stripos($status, 'review') !== false) {
        return 'info text-dark';
    } elseif (stripos($status, 'forwarded') !== false) {
        return 'primary';
    } elseif (stripos($status, 'pending') !== false) {
        return 'warning text-dark';
    } elseif (stripos($status, 'draft') !== false) {
        return 'secondary';
    } else {
        return 'secondary';
    }
}
?>

<style>
.card-stat {
    border: 0;
    border-radius: 16px;
    color: #fff;
    padding: 20px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.card-stat:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 15px rgba(0,0,0,0.1);
}
.blue { background: linear-gradient(135deg, #1e3c72, #2a5298); }
.green { background: linear-gradient(135deg, #11998e, #38ef7d); }
.orange { background: linear-gradient(135deg, #f7971e, #ffd200); }
.red { background: linear-gradient(135deg, #e52d27, #b31217); }

.fw-mono { font-family: SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
.overdue { background-color: rgba(220, 53, 69, 0.08) !important; }
.search-input-group { max-width: 350px; }
</style>


<div class="main-content p-4">
<div class="container-fluid">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-primary mb-1">📋 Real-Time Workflow Tracker</h3>
            <span class="text-muted small">Live system tracking monitoring document holders, execution levels, and SLA health matrices</span>
        </div>
        <button onclick="location.reload()" class="btn btn-primary shadow-sm btn-sm px-3">
            <i class="fas fa-sync-alt me-1"></i> Refresh Console
        </button>
    </div>


    <!-- DASHBOARD STATS -->
    <div class="row mb-4 g-3">
        <div class="col-md-3">
            <div class="card-stat blue shadow-sm">
                <span class="text-white-50 small text-uppercase fw-bold">Total Documents</span>
                <h2 class="mb-0 mt-1 fw-bold"><?= intval($stats['total_docs'] ?? 0) ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-stat orange shadow-sm">
                <span class="text-white-50 small text-uppercase fw-bold">Pending Approval</span>
                <h2 class="mb-0 mt-1 fw-bold"><?= intval($stats['pending_docs'] ?? 0) ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-stat green shadow-sm">
                <span class="text-white-50 small text-uppercase fw-bold">Fully Approved</span>
                <h2 class="mb-0 mt-1 fw-bold"><?= intval($stats['approved_docs'] ?? 0) ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-stat red shadow-sm">
                <span class="text-white-50 small text-uppercase fw-bold">Rejected / Revoked</span>
                <h2 class="mb-0 mt-1 fw-bold"><?= intval($stats['rejected_docs'] ?? 0) ?></h2>
            </div>
        </div>
    </div>


    <!-- WORKFLOW TABLE CONTAINER -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-stream me-2 text-primary"></i>Live Document Stream Pipelines</h6>
            <!-- Instant Live Filter Feature Box -->
            <div class="input-group input-group-sm search-input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="liveTrackerFilter" class="form-control bg-light border-start-0" placeholder="Type to filter tracking parameters...">
            </div>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle mb-0" id="trackerDataTable">
                <thead class="table-light text-secondary small text-uppercase">
                    <tr>
                        <th class="ps-3">Doc No</th>
                        <th>Title Name</th>
                        <th>Workflow Status</th>
                        <th>Level State</th>
                        <th>Current Holder</th>
                        <th>Last Transaction Log Entry</th>
                        <th>Transaction Time</th>
                        <th class="pe-3 text-center">SLA Target</th>
                    </tr>
                </thead>
                <tbody class="small">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($r = $result->fetch_assoc()): ?>
                        <?php
                        $isOverdue = false;
                        $hasDeadline = !empty($r['sla_deadline']);
                        $cleanStatus = trim($r['status'] ?? '');

                        if ($hasDeadline) {
                            $isOverdue = (strtotime($r['sla_deadline']) < time()) 
                                         && (stripos($cleanStatus, 'Approved') === false) 
                                         && (stripos($cleanStatus, 'Rejected') === false);
                        }

                        $badgeColor = getStatusBadge($cleanStatus);
                        ?>

                        <tr class="<?= $isOverdue ? 'overdue' : '' ?>">
                            <!-- DOCUMENT NUMBER -->
                            <td class="ps-3 fw-bold fw-mono text-primary">
                                <?= htmlspecialchars($r['document_no']) ?>
                            </td>

                            <!-- TITLE -->
                            <td class="fw-bold text-dark" style="max-width: 240px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($r['title']) ?>
                            </td>

                            <!-- STATUS -->
                            <td>
                                <span class="badge bg-<?= $badgeColor ?> px-2 py-1.5 w-100 text-center" style="max-width: 130px; display: inline-block;">
                                    <?= htmlspecialchars($cleanStatus) ?>
                                </span>
                            </td>

                            <!-- LEVEL -->
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">Level <?= intval($r['current_level']) ?></span>
                            </td>

                            <!-- CURRENT HOLDER (Points directly to assigned department & user recipient) -->
                            <td class="text-dark fw-semibold">
                                <div class="d-flex flex-column">
                                    <span class="text-dark"><i class="fas fa-building me-1 text-muted small"></i> <?= htmlspecialchars($r['assigned_dept'] ?? 'Unassigned Dept') ?></span>
                                    <span class="text-muted extra-small">To: <?= htmlspecialchars($r['user_recipient'] ?? 'System Core') ?></span>
                                </div>
                            </td>

                            <!-- LAST TRANSACTION LOG ENTRY -->
                            <td>
                                <div class="d-flex flex-column">
                                    <span class="text-dark fw-bold"><?= htmlspecialchars($r['last_action'] ?: 'Created & Sent') ?></span>
                                    <span class="text-muted extra-small">Actor: <?= htmlspecialchars($r['last_actor'] ?: 'System Engine') ?></span>
                                </div>
                            </td>

                            <!-- TRANSACTION TIME -->
                            <td class="text-muted">
                                <?php if(!empty($r['last_action_time'])): ?>
                                    <i class="far fa-clock me-1"></i><?= date('d M Y, H:i', strtotime($r['last_action_time'])) ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>

                            <!-- SLA STATUS -->
                            <td class="pe-3 text-center">
                                <?php if ($isOverdue): ?>
                                    <span class="badge bg-danger px-2 py-1 shadow-sm text-uppercase animate-pulse"><i class="fas fa-exclamation-circle me-1"></i> Overdue</span>
                                <?php elseif ($hasDeadline): ?>
                                    <span class="badge bg-success px-2 py-1 text-uppercase"><i class="fas fa-check-circle me-1"></i> Active Health</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border px-2 py-1">No Target Cap</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fas fa-folder-open fa-3x mb-3 text-black-50"></i><br>
                            No active tracking processes found in runtime bounds.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>


<script>
/*
|--------------------------------------------------------------------------
| CLIENT-SIDE REAL-TIME SEARCH FILTER ENGINE
|--------------------------------------------------------------------------
*/
document.getElementById('liveTrackerFilter').addEventListener('input', function() {
    const filterValue = this.value.toLowerCase();
    const rows = document.querySelectorAll('#trackerDataTable tbody tr');

    rows.forEach(row => {
        if(row.cells.length > 1) {
            const docNo = row.cells[0].textContent.toLowerCase();
            const title = row.cells[1].textContent.toLowerCase();
            const holder = row.cells[4].textContent.toLowerCase();

            if (docNo.includes(filterValue) || title.includes(filterValue) || holder.includes(filterValue)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
});

/*
|--------------------------------------------------------------------------
| ACTIVE CONSOLE CRON REFRESH (30 SECONDS INTERVAL WINDOW)
|--------------------------------------------------------------------------
*/
setTimeout(() => {
    location.reload();
}, 30000);
</script>

<?php include '../../includes/footer.php'; ?>