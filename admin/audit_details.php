<?php
// admin/audit_log_details.php

require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Permission check
if (function_exists('has_permission')) {
    if (!has_permission('audit_view')) {
        die("<div class='alert alert-danger m-4'>Access Denied.</div>");
    }
}

// Validate ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("<div class='alert alert-danger'>Invalid audit log ID.</div>");
}

$audit_id = intval($_GET['id']);

// Fetch audit record
$stmt = $conn->prepare("
    SELECT 
        a.*,
        u.username,
        u.full_name
    FROM audit_log a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.id = ?
");

if (!$stmt) {
    die("SQL Error: " . $conn->error);
}

$stmt->bind_param("i", $audit_id);
$stmt->execute();
$result = $stmt->get_result();
$log = $result->fetch_assoc();
$stmt->close();

if (!$log) {
    die("<div class='alert alert-warning'>Audit record not found.</div>");
}

// Function to format JSON nicely
function formatAuditData($data)
{
    if (empty($data)) {
        return "No data available";
    }

    $decoded = json_decode($data, true);

    if (json_last_error() === JSON_ERROR_NONE) {
        return json_encode($decoded, JSON_PRETTY_PRINT);
    }

    return $data;
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-primary">
                    <i class="fas fa-search me-2"></i> Audit Log Details
                </h2>
                <p class="text-muted mb-0">
                    Detailed system activity record
                </p>
            </div>

            <a href="audit_logs.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Logs
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body">

                <div class="row mb-4">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <th width="40%">User</th>
                                <td>
                                    <?= htmlspecialchars(
                                        $log['full_name'] ?: $log['username'] ?: 'System'
                                    ) ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Action</th>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                            </tr>

                            <tr>
                                <th>Table Name</th>
                                <td><?= htmlspecialchars($log['table_name']) ?></td>
                            </tr>

                            <tr>
                                <th>Record ID</th>
                                <td><?= $log['record_id'] ?: '-' ?></td>
                            </tr>
                        </table>
                    </div>

                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr>
                                <th width="40%">IP Address</th>
                                <td><?= htmlspecialchars($log['ip_address']) ?></td>
                            </tr>

                            <tr>
                                <th>Date Created</th>
                                <td>
                                    <?= date(
                                        'd M Y h:i A',
                                        strtotime($log['created_at'])
                                    ) ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Audit ID</th>
                                <td>#<?= $log['id'] ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="row">

                    <!-- Old Values -->
                    <div class="col-md-6">
                        <div class="card border-danger">
                            <div class="card-header bg-danger text-white">
                                Old Values
                            </div>
                            <div class="card-body">
                                <pre style="max-height:400px; overflow:auto;">
<?= htmlspecialchars(formatAuditData($log['old_values'])) ?>
                                </pre>
                            </div>
                        </div>
                    </div>

                    <!-- New Values -->
                    <div class="col-md-6">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white">
                                New Values
                            </div>
                            <div class="card-body">
                                <pre style="max-height:400px; overflow:auto;">
<?= htmlspecialchars(formatAuditData($log['new_values'])) ?>
                                </pre>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>