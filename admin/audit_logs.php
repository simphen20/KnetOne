<?php
// admin/audit_logs.php

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (function_exists('has_permission')) {
    if (!has_permission('audit_view')) {
        die("<div class='alert alert-danger m-4'>Access Denied.</div>");
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';

/* =========================
    FILTER INPUTS
========================= */
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$from   = isset($_GET['from']) ? $_GET['from'] : '';
$to     = isset($_GET['to']) ? $_GET['to'] : '';

$where = [];
$params = "";

/* SEARCH FILTER */
if (!empty($search)) {
    $safe = $conn->real_escape_string($search);
    $where[] = "
        (u.username LIKE '%$safe%'
        OR u.full_name LIKE '%$safe%'
        OR a.action LIKE '%$safe%'
        OR a.table_name LIKE '%$safe%'
        OR a.ip_address LIKE '%$safe%')
    ";
}

/* DATE FILTER */
if (!empty($from) && !empty($to)) {
    $from_safe = $conn->real_escape_string($from);
    $to_safe   = $conn->real_escape_string($to);

    $where[] = "DATE(a.created_at) BETWEEN '$from_safe' AND '$to_safe'";
} elseif (!empty($from)) {
    $from_safe = $conn->real_escape_string($from);
    $where[] = "DATE(a.created_at) >= '$from_safe'";
} elseif (!empty($to)) {
    $to_safe = $conn->real_escape_string($to);
    $where[] = "DATE(a.created_at) <= '$to_safe'";
}

/* FINAL WHERE CLAUSE */
$search_sql = "";
if (!empty($where)) {
    $search_sql = " WHERE " . implode(" AND ", $where);
}
?>

<style>
    .table-compact-audit {
        font-size: 0.78rem !important; /* Scaled down system fonts */
    }
    .table-compact-audit th {
        padding: 4px 6px !important;   /* Highly reduced vertical padding */
        font-weight: 700;
        text-uppercase: uppercase;
        font-size: 0.75rem;
    }
    .table-compact-audit td {
        padding: 3px 6px !important;   /* Row padding compressed by 60% */
        line-height: 1.2 !important;
    }
    .table-compact-audit .badge {
        font-size: 0.68rem !important; /* Smaller text inside action pills */
        padding: 2px 6px !important;
    }
    .table-compact-audit .btn-sm {
        padding: 1px 4px !important;   /* Miniature operational actions button dimensions */
        font-size: 0.7rem !important;
    }
</style>

<div class="main-content bg-light p-4">
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="fw-bold text-primary mb-1" style="font-size: 1.6rem;">
                    <i class="fas fa-history me-2"></i> Audit Logs
                </h2>
                <p class="text-muted mb-0 small">
                    Monitor all system activities and changes
                </p>
            </div>
        </div>

        <form method="GET" class="mb-3">
            <div class="row g-2">

                <div class="col-md-4">
                    <input type="text"
                           name="search"
                           value="<?= htmlspecialchars($search) ?>"
                           class="form-control form-control-sm"
                           placeholder="Search user, action, table, IP...">
                </div>

                <div class="col-md-2">
                    <input type="date"
                           name="from"
                           value="<?= htmlspecialchars($from) ?>"
                           class="form-control form-control-sm">
                </div>

                <div class="col-md-2">
                    <input type="date"
                           name="to"
                           value="<?= htmlspecialchars($to) ?>"
                           class="form-control form-control-sm">
                </div>

                <div class="col-md-4">
                    <button class="btn btn-sm btn-primary px-3">
                        <i class="fas fa-search me-1"></i> Filter
                    </button>

                    <a href="audit_logs.php" class="btn btn-sm btn-secondary px-3">
                        Reset
                    </a>
                </div>

            </div>
        </form>

        <div class="card shadow-sm border-0">
            <div class="card-body p-2">

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle table-compact-audit mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Table</th>
                                <th>Record ID</th>
                                <th>IP Address</th>
                                <th style="width: 240px;">Date</th> <th style="width: 90px;">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php
                            $sql = "
                                SELECT 
                                    a.*,
                                    u.username,
                                    u.full_name
                                FROM audit_log a
                                LEFT JOIN users u ON a.user_id = u.id
                                $search_sql
                                ORDER BY a.id DESC
                            ";

                            $result = $conn->query($sql);

                            if ($result && $result->num_rows > 0):
                                $count = 1;

                                while ($row = $result->fetch_assoc()):

                                    $display_name = !empty($row['full_name']) 
                                        ? $row['full_name']
                                        : (!empty($row['username']) ? $row['username'] : 'System');
                            ?>
                            <tr>
                                <td class="text-secondary font-monospace"><?= $count++ ?></td>

                                <td><strong><?= htmlspecialchars($display_name) ?></strong></td>

                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?= htmlspecialchars($row['action']) ?>
                                    </span>
                                </td>

                                <td class="font-monospace text-muted"><?= htmlspecialchars($row['table_name'] ?? '-') ?></td>

                                <td><?= $row['record_id'] ?: '-' ?></td>

                                <td class="small font-monospace"><?= htmlspecialchars($row['ip_address'] ?? '-') ?></td>

                                <td class="font-monospace fw-semibold text-dark">
                                    <?= date('d M Y h:i A', strtotime($row['created_at'])) ?>
                                </td>

                                <td>
                                    <button class="btn btn-sm btn-primary"
                                            onclick='viewAuditDetails(
                                                <?= json_encode($row["old_values"]) ?>,
                                                <?= json_encode($row["new_values"]) ?>
                                            )'>
                                        <i class="fas fa-eye"></i>
                                    </button>

                                    <a href="audit_details.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-dark">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">
                                    No audit logs found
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

<div class="modal fade" id="auditModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">

            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title small fw-bold">
                    <i class="fas fa-file-alt me-2"></i>
                    Audit Log Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-2">
                <div class="row g-2">

                    <div class="col-md-6">
                        <div class="card border-danger">
                            <div class="card-header bg-danger text-white py-1 small fw-bold">
                                Old Values
                            </div>
                            <div class="card-body bg-light p-2">
                                <pre id="oldValuesBox" class="small mb-0" style="max-height:400px; overflow:auto; white-space:pre-wrap; font-size: 11px;"></pre>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white py-1 small fw-bold">
                                New Values
                            </div>
                            <div class="card-body bg-light p-2">
                                <pre id="newValuesBox" class="small mb-0" style="max-height:400px; overflow:auto; white-space:pre-wrap; font-size: 11px;"></pre>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script>
function formatJSON(data) {
    try {
        if (!data || data === "null") return "No data available";
        return JSON.stringify(JSON.parse(data), null, 4);
    } catch (e) {
        return data || "No data available";
    }
}

function viewAuditDetails(oldValues, newValues) {
    const modal = new bootstrap.Modal(document.getElementById('auditModal'));

    document.getElementById('oldValuesBox').textContent = formatJSON(oldValues);
    document.getElementById('newValuesBox').textContent = formatJSON(newValues);

    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>