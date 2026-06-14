<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| SAFE COUNT FUNCTION
|--------------------------------------------------------------------------
*/
function safeCount($conn, $sql){
    $result = $conn->query($sql);
    if($result && $row = $result->fetch_row()){
        return $row[0];
    }
    return 0;
}

/*
|--------------------------------------------------------------------------
| MAIN QUERY (ONLY REAL TABLE: dts_workflow_log)
|--------------------------------------------------------------------------
*/
$sql = "
    SELECT 
        wl.id,
        wl.document_id,
        wl.action,
        wl.from_level,
        wl.to_level,
        wl.performed_by,
        wl.comment,
        wl.created_at,
        u.full_name
    FROM dts_workflow_log wl
    LEFT JOIN users u ON wl.performed_by = u.id
    ORDER BY wl.created_at DESC
    LIMIT 200
";

$result = $conn->query($sql);

/*
|--------------------------------------------------------------------------
| SAFE METRICS
|--------------------------------------------------------------------------
*/
$totalLogs = ($result) ? $result->num_rows : 0;
$totalAll = safeCount($conn, "SELECT COUNT(*) FROM dts_workflow_log");
$approved = safeCount($conn, "SELECT COUNT(*) FROM dts_workflow_log WHERE action='approve'");
$rejected = safeCount($conn, "SELECT COUNT(*) FROM dts_workflow_log WHERE action='reject'");
?>

<style>
.card-stat{
    border:0;
    border-radius:12px;
    color:#fff;
    padding:15px;
}
.stat-blue{background:linear-gradient(135deg,#1e3c72,#2a5298);}
.stat-green{background:linear-gradient(135deg,#11998e,#38ef7d);}
.stat-red{background:linear-gradient(135deg,#e52d27,#b31217);}
.stat-orange{background:linear-gradient(135deg,#f7971e,#ffd200);}

.badge-soft{
    padding:6px 10px;
    border-radius:20px;
    font-size:12px;
}
.table-hover tbody tr:hover{
    background:#f8f9fa;
}
</style>

<div class="main-content p-4">
<div class="container-fluid">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-0">
            DTS Workflow Log
        </h3>
        <small class="text-muted">
            Approval trail (Insert / Approve / Reject / Level changes)
        </small>
    </div>

    <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
        Print
    </button>
</div>

<!-- KPI -->
<div class="row mb-4">

    <div class="col-md-3">
        <div class="card-stat stat-blue shadow-sm">
            <small>Total Logs</small>
            <h2><?= $totalAll ?></h2>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card-stat stat-green shadow-sm">
            <small>Displayed</small>
            <h2><?= $totalLogs ?></h2>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card-stat stat-orange shadow-sm">
            <small>Approved</small>
            <h2><?= $approved ?></h2>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card-stat stat-red shadow-sm">
            <small>Rejected</small>
            <h2><?= $rejected ?></h2>
        </div>
    </div>

</div>

<!-- TABLE -->
<div class="card shadow-sm border-0">

<div class="card-header bg-white fw-bold text-muted">
    Workflow Activity Stream
</div>

<div class="card-body p-0">

<div class="table-responsive">

<table class="table table-hover align-middle mb-0">

<thead class="table-light">
<tr>
    <th>ID</th>
    <th>Document</th>
    <th>User</th>
    <th>Action</th>
    <th>Level Change</th>
    <th>Comment</th>
    <th>Date</th>
</tr>
</thead>

<tbody>

<?php if ($result && $result->num_rows > 0): ?>

    <?php while($row = $result->fetch_assoc()): ?>

        <tr>

            <td class="text-muted"><?= $row['id'] ?></td>

            <td class="fw-bold text-primary">
                #<?= $row['document_id'] ?>
            </td>

            <td>
                <?= htmlspecialchars($row['full_name'] ?? 'System') ?>
            </td>

            <td>
                <?php
                $a = strtolower($row['action']);

                if($a == 'approve'){
                    echo '<span class="badge bg-success badge-soft">Approved</span>';
                } elseif($a == 'reject'){
                    echo '<span class="badge bg-danger badge-soft">Rejected</span>';
                } elseif($a == 'insert'){
                    echo '<span class="badge bg-primary badge-soft">Created</span>';
                } else {
                    echo '<span class="badge bg-secondary badge-soft">'.htmlspecialchars($row['action']).'</span>';
                }
                ?>
            </td>

            <td>
                <small class="text-muted">
                    <?= $row['from_level'] ?> → <?= $row['to_level'] ?>
                </small>
            </td>

            <td>
                <?= $row['comment'] ? htmlspecialchars($row['comment']) : '<span class="text-muted">-</span>' ?>
            </td>

            <td>
                <small class="text-muted">
                    <?= date('d M Y H:i:s', strtotime($row['created_at'])) ?>
                </small>
            </td>

        </tr>

    <?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="7" class="text-center py-5 text-muted">
        No workflow logs found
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