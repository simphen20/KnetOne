<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

// Security: Ensure only Admins (Role 1) can access
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../user/dashboard.php");
    exit();
}

/** * DYNAMIC STATS FETCHING
 * Mapping to your specific table structures
 */

// 1. Total Contributions (Sum of receipts)
$contrib_res = $conn->query("SELECT SUM(amount) as val FROM receipts");
$total_contrib = ($contrib_res) ? $contrib_res->fetch_assoc()['val'] : 0;

// 2. Asset Net Value (Sum from your assets table)
$asset_res = $conn->query("SELECT SUM(current_book_value) as val FROM assets");
$total_assets = ($asset_res) ? $asset_res->fetch_assoc()['val'] : 0;

// 3. Registered Members
$member_res = $conn->query("SELECT COUNT(*) as val FROM members_clients");
$total_members = ($member_res) ? $member_res->fetch_assoc()['val'] : 0;

// 4. Unposted Journals (Using your 'journals' table)
$unposted_res = $conn->query("SELECT COUNT(*) as val FROM journals WHERE status != 'posted'");
$unposted_count = ($unposted_res) ? $unposted_res->fetch_assoc()['val'] : 0;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content bg-light p-4">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-0">System Administration</h2>
                <p class="text-muted">MMI CFMS Global Oversight & IFRS-17 Control</p>
            </div>
            <div class="text-end">
                <div class="btn-group">
                    <button class="btn btn-white shadow-sm btn-sm border text-dark">
                        <i class="fas fa-sync-alt me-2 text-primary"></i>Refresh Stats
                    </button>
                    <a href="backup_control.php" class="btn btn-primary btn-sm shadow-sm">
                        <i class="fas fa-database me-2"></i>System Backup
                    </a>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm border-bottom border-4 border-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted text-uppercase fw-bold">Total Contributions</small>
                                <h4 class="fw-bold mb-0 mt-1 text-success">RWF <?= number_format($total_contrib) ?></h4>
                            </div>
                            <div class="bg-success bg-opacity-10 p-2 rounded">
                                <i class="fas fa-hand-holding-dollar text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm border-bottom border-4 border-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted text-uppercase fw-bold">Asset Net Value</small>
                                <h4 class="fw-bold mb-0 mt-1 text-info">RWF <?= number_format($total_assets) ?></h4>
                            </div>
                            <div class="bg-info bg-opacity-10 p-2 rounded">
                                <i class="fas fa-chart-pie text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm border-bottom border-4 border-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted text-uppercase fw-bold">Registered Members</small>
                                <h4 class="fw-bold mb-0 mt-1 text-primary"><?= number_format($total_members) ?></h4>
                            </div>
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <i class="fas fa-users text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm border-bottom border-4 border-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted text-uppercase fw-bold">Pending Postings</small>
                                <h4 class="fw-bold mb-0 mt-1 text-warning"><?= $unposted_count ?> Journals</h4>
                            </div>
                            <div class="bg-warning bg-opacity-10 p-2 rounded">
                                <i class="fas fa-exclamation-triangle text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <h5 class="fw-bold mb-3"><i class="fas fa-sliders-h me-2 text-primary"></i>Management Modules</h5>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-user-shield fa-2x text-primary me-3"></i>
                            <h5 class="mb-0 fw-bold">Access Control</h5>
                        </div>
                        <p class="small text-muted">Manage system identities, security groups, and user permissions levels.</p>
                        <div class="d-grid gap-2">
                            <a href="users.php" class="btn btn-sm btn-outline-primary text-start"><i class="fas fa-users me-2"></i>User Master File</a>
                            <a href="roles.php" class="btn btn-sm btn-outline-secondary text-start"><i class="fas fa-key me-2"></i>Define Role Permissions</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-file-invoice-dollar fa-2x text-success me-3"></i>
                            <h5 class="mb-0 fw-bold">Financial Oversight</h5>
                        </div>
                        <p class="small text-muted">Global access to Chart of Accounts and unposted journal transactions.</p>
                        <div class="d-grid gap-2">
                            <a href="../modules/gl/journal.php" class="btn btn-sm btn-outline-success text-start"><i class="fas fa-plus me-2"></i>Admin Journal Entry</a>
                            <a href="../reports/trial_balance.php" class="btn btn-sm btn-outline-secondary text-start"><i class="fas fa-list-ol me-2"></i>Consolidated Trial Balance</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-server fa-2x text-warning me-3"></i>
                            <h5 class="mb-0 fw-bold">System Health</h5>
                        </div>
                        <ul class="list-group list-group-flush small mb-3">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                DB Connection: <span class="badge bg-success">Online</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                Storage Status: <span class="text-muted">Normal</span>
                            </li>
                        </ul>
                        <div class="d-grid gap-2">
                            <a href="#" class="btn btn-sm btn-dark text-start"><i class="fas fa-history me-2"></i>System Audit Trail</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>