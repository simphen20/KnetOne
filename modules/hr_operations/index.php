<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

if (!defined('BASE_URL')) {
    define('BASE_URL', '/KnetOne');
}

/*
|--------------------------------------------------------------------------
| HR DASHBOARD METRICS
|--------------------------------------------------------------------------
*/

$totalEmployees = $conn->query("SELECT COUNT(*) AS total FROM hr_employees")->fetch_assoc()['total'];

$activeEmployees = $conn->query("
    SELECT COUNT(*) AS total 
    FROM hr_employees 
    WHERE status='Active'
")->fetch_assoc()['total'];

$expiringContracts = $conn->query("
    SELECT COUNT(*) AS total
    FROM hr_employees
    WHERE contract_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
")->fetch_assoc()['total'];

$expiredContracts = $conn->query("
    SELECT COUNT(*) AS total
    FROM hr_employees
    WHERE contract_end_date < CURDATE()
")->fetch_assoc()['total'];

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<!-- HEADER -->
<div class="mb-4">
    <h3 class="fw-bold">HR Operations Control Center</h3>
    <p class="text-muted">
        Central management dashboard for HR workflows, attendance, leave, contracts, advances, and compliance.
    </p>
</div>

<!-- KPI -->
<div class="row g-3 mb-4">

    <div class="col-md-3">
        <div class="card bg-primary text-white shadow-sm rounded-4">
            <div class="card-body">
                <h6>Total Employees</h6>
                <h2><?= number_format($totalEmployees) ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-success text-white shadow-sm rounded-4">
            <div class="card-body">
                <h6>Active Employees</h6>
                <h2><?= number_format($activeEmployees) ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-warning text-dark shadow-sm rounded-4">
            <div class="card-body">
                <h6>Contracts Expiring</h6>
                <h2><?= number_format($expiringContracts) ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-danger text-white shadow-sm rounded-4">
            <div class="card-body">
                <h6>Expired Contracts</h6>
                <h2><?= number_format($expiredContracts) ?></h2>
            </div>
        </div>
    </div>

</div>

<!-- MODULES -->
<div class="row g-4">

<!-- EMPLOYEES -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4">
<div class="card-body">
<h5 class="fw-bold">Employee Management</h5>

<a href="<?= BASE_URL ?>/modules/hr/employees.php" class="btn btn-primary w-100 mb-2">
Employee Registry
</a>

<a href="<?= BASE_URL ?>/modules/hr/add_employee.php" class="btn btn-outline-primary w-100">
Add Employee
</a>
</div>
</div>
</div>

<!-- ATTENDANCE -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4">
<div class="card-body">
<h5 class="fw-bold">Attendance Management</h5>

<a href="attendance/dashboard.php" class="btn btn-dark w-100 mb-2">
Attendance Dashboard
</a>

<a href="attendance/daily_entry.php" class="btn btn-outline-dark w-100">
Daily Entry
</a>
</div>
</div>
</div>

<!-- LEAVE -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4">
<div class="card-body">
<h5 class="fw-bold">Leave Management</h5>

<a href="leave/leave_application.php" class="btn btn-success w-100 mb-2">
Leave Requests
</a>

<a href="leave/leave_approval.php" class="btn btn-outline-success w-100">
Approvals
</a>
</div>
</div>
</div>

<!-- OVERTIME -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4">
<div class="card-body">
<h5 class="fw-bold">Overtime Management</h5>

<a href="overtime/overtime_request.php" class="btn btn-warning w-100 mb-2">
Overtime Requests
</a>

<a href="overtime/overtime_approval.php" class="btn btn-outline-warning w-100">
Approvals
</a>
</div>
</div>
</div>

<!-- PENALTIES -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4">
<div class="card-body">
<h5 class="fw-bold">Penalties</h5>

<a href="penalties/penalty_entry.php" class="btn btn-danger w-100">
Enter Penalty
</a>
</div>
</div>
</div>

<!-- TERMINATION -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4">
<div class="card-body">
<h5 class="fw-bold">Exit & Termination</h5>

<a href="termination/exit_process.php" class="btn btn-secondary w-100 mb-2">
Exit Process
</a>

<a href="termination/clearance_checklist.php" class="btn btn-outline-secondary w-100">
Clearance Checklist
</a>
</div>
</div>
</div>

<!-- CONTRACTS -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4">
<div class="card-body">
<h5 class="fw-bold">Contracts</h5>

<a href="contracts/upload_contract.php" class="btn btn-info w-100 mb-2">
Upload Contract
</a>

<a href="contracts/contract_list.php" class="btn btn-outline-info w-100">
Contract List
</a>
</div>
</div>
</div>

<!-- ================= ADVANCES MODULE (UPDATED) ================= -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4 border-primary">

<div class="card-body">

<h5 class="fw-bold text-primary">Staff Advances</h5>

<p class="text-muted small">
Full advance lifecycle: request → approval → payment → ledger tracking.
</p>

<a href="<?= BASE_URL ?>/modules/hr/advance_request.php"
   class="btn btn-warning w-100 mb-2">
    Advance Requests
</a>

<a href="<?= BASE_URL ?>/modules/hr/advance_approval.php"
   class="btn btn-success w-100 mb-2">
    Approval Center
</a>

<a href="<?= BASE_URL ?>/modules/hr/advances.php"
   class="btn btn-primary w-100 mb-2">
    Advance Posting (GL)
</a>

<a href="<?= BASE_URL ?>/modules/hr/staff_advance_ledger.php"
   class="btn btn-outline-dark w-100">
    Staff Ledger View
</a>

</div>
</div>
</div>

<!-- GL -->
<div class="col-md-4">
<div class="card h-100 shadow-sm rounded-4">
<div class="card-body">
<h5 class="fw-bold">GL Integration</h5>

<a href="gl_integration/hr_postings.php" class="btn btn-dark w-100">
HR GL Postings
</a>
</div>
</div>
</div>

</div>

</div>
</div>

<style>
.rounded-4 { border-radius: 16px; }
.card { transition: 0.2s; }
.card:hover { transform: translateY(-3px); }
</style>

<?php include '../../includes/footer.php'; ?>