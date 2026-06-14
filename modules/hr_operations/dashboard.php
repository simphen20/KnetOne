<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

$total = $conn->query("SELECT COUNT(*) t FROM hr_employees")->fetch_assoc()['t'];
$active = $conn->query("SELECT COUNT(*) t FROM hr_employees WHERE status='Active'")->fetch_assoc()['t'];
$terminated = $conn->query("SELECT COUNT(*) t FROM hr_employees WHERE status='Terminated'")->fetch_assoc()['t'];

$expiring = $conn->query("
    SELECT COUNT(*) t FROM hr_employees 
    WHERE contract_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
")->fetch_assoc()['t'];

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

    <!-- HEADER STATUS PANEL -->
    <h3 class="mb-4"><i class="fas fa-id-card-alt text-info me-2"></i>HR Operations Dashboard</h3>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white border-0 shadow-sm p-3">
                <h6>Total Employees</h6>
                <h2><?= $total ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-success text-white border-0 shadow-sm p-3">
                <h6>Active Staff</h6>
                <h2><?= $active ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-warning text-dark border-0 shadow-sm p-3">
                <h6>Contracts Expiring (30 Days)</h6>
                <h2><?= $expiring ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-danger text-white border-0 shadow-sm p-3">
                <h6>Terminated</h6>
                <h2><?= $terminated ?></h2>
            </div>
        </div>
    </div>

    <hr class="my-4">

    <!-- MASTER OPERATION CONTROL LINKS -->
    <h5 class="mb-3 text-secondary uppercase tracking-wider" style="font-size: 14px; font-weight: bold;">HR OPERATIONAL ACTIONS & REGISTRIES</h5>

    <div class="row g-3">
        
        <!-- MODULE GROUP 1: EMPLOYEES & MANAGEMENT -->
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 shadow-sm border-start border-primary border-4">
                <div class="card-body">
                    <h6 class="card-title text-primary"><i class="fas fa-users me-2"></i>Staff Profiles</h6>
                    <div class="list-group list-group-flush mt-2" style="font-size: 13px;">
                        <a href="index.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-home text-muted me-2"></i>Operations Center Home</a>
                        <a href="employees.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-address-book text-muted me-2"></i>Operational Employees</a>
                        <a href="employee_profile.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-user-circle text-muted me-2"></i>View My Profile</a>
                        <a href="employee_view.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-eye text-muted me-2"></i>Employee View Details</a>
                        <a href="employee_edit.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-edit text-muted me-2"></i>Modify Records</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODULE GROUP 2: TIME & ATTENDANCE -->
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 shadow-sm border-start border-success border-4">
                <div class="card-body">
                    <h6 class="card-title text-success"><i class="fas fa-clock me-2"></i>Time & Attendance</h6>
                    <div class="list-group list-group-flush mt-2" style="font-size: 13px;">
                        <a href="attendance/dashboard.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-chart-bar text-muted me-2"></i>Attendance Dashboard</a>
                        <a href="attendance/daily_entry.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-calendar-check text-muted me-2"></i>Record Daily Entry</a>
                        <a href="attendance/import_attendance.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-file-upload text-muted me-2"></i>Import Biometric Log</a>
                        <a href="attendance/monthly_summary.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-table text-muted me-2"></i>Monthly Summary Sheet</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODULE GROUP 3: REGISTRIES & TIME OFF -->
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 shadow-sm border-start border-warning border-4">
                <div class="card-body">
                    <h6 class="card-title text-warning text-dark"><i class="fas fa-file-signature me-2"></i>Contracts & Time Off</h6>
                    <div class="list-group list-group-flush mt-2" style="font-size: 13px;">
                        <a href="contracts/contract_list.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-file-contract text-muted me-2"></i>Contract Registry</a>
                        <a href="contracts/upload_contract.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-upload text-muted me-2"></i>Upload Signed Contract</a>
                        <a href="leave/leave_application.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-paper-plane text-muted me-2"></i>File Leave Application</a>
                        <a href="leave/leave_approval.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-check-double text-muted me-2"></i>Leave Approvals Control</a>
                        <a href="leave/leave_types.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-cog text-muted me-2"></i>Leave Types Config</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODULE GROUP 4: COMPLIANCE & FINANCIALS -->
        <div class="col-xl-3 col-md-6">
            <div class="card h-100 shadow-sm border-start border-danger border-4">
                <div class="card-body">
                    <h6 class="card-title text-danger"><i class="fas fa-balance-scale me-2"></i>Compliance & Ledger</h6>
                    <div class="list-group list-group-flush mt-2" style="font-size: 13px;">
                        <a href="overtime/overtime_request.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-business-time text-muted me-2"></i>Log Overtime Request</a>
                        <a href="overtime/overtime_approval.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-thumbs-up text-muted me-2"></i>Overtime Approvals</a>
                        <a href="penalties/penalty_entry.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-gavel text-muted me-2"></i>Penalties & Disciplinary</a>
                        <a href="termination/exit_process.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-door-open text-muted me-2"></i>Exit Process Tracker</a>
                        <a href="termination/clearance_checklist.php" class="list-group-item list-group-item-action py-2 border-0"><i class="fas fa-clipboard-list text-muted me-2"></i>Clearance Checklists</a>
                        <a href="gl_integration/hr_postings.php" class="list-group-item list-group-item-action py-2 border-0 fw-semibold text-dark"><i class="fas fa-exchange-alt text-info me-2"></i>GL Integration Postings</a>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>