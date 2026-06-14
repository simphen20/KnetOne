<?php
require_once '../../../config/db.php';

include '../../../includes/header.php';
include '../../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| ATTENDANCE DASHBOARD DATA
|--------------------------------------------------------------------------
*/
$totalEmployees = $conn->query("
    SELECT COUNT(*) AS t FROM hr_employees
")->fetch_assoc()['t'];

/*
|--------------------------------------------------------------------------
| PLACEHOLDER METRICS (READY FOR EXPANSION)
|--------------------------------------------------------------------------
*/
$presentToday = 0;   // will link to attendance table later
$absentToday  = 0;   // will link to attendance table later
$lateToday    = 0;   // will link to attendance table later
?>

<div class="main-content">
    <div class="container py-4">

        <!-- CENTERED HEADER -->
        <div class="text-center mb-5">
            <h2 class="fw-bold text-primary">Attendance Dashboard</h2>
            <p class="text-muted">
                HR Attendance Monitoring & Workforce Tracking
            </p>
        </div>

        <!-- KPI CARDS -->
        <div class="row justify-content-center g-4">

            <!-- Total Employees -->
            <div class="col-md-3">
                <div class="card shadow border-0 text-center kpi-card">
                    <div class="card-body">
                        <div class="icon-box bg-primary text-white mb-3">
                            <i class="fas fa-users"></i>
                        </div>
                        <h6 class="text-muted">Total Employees</h6>
                        <h2 class="fw-bold text-dark">
                            <?= number_format($totalEmployees) ?>
                        </h2>
                    </div>
                </div>
            </div>

            <!-- Present -->
            <div class="col-md-3">
                <div class="card shadow border-0 text-center kpi-card">
                    <div class="card-body">
                        <div class="icon-box bg-success text-white mb-3">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <h6 class="text-muted">Present Today</h6>
                        <h2 class="fw-bold text-success">
                            <?= $presentToday ?>
                        </h2>
                    </div>
                </div>
            </div>

            <!-- Absent -->
            <div class="col-md-3">
                <div class="card shadow border-0 text-center kpi-card">
                    <div class="card-body">
                        <div class="icon-box bg-danger text-white mb-3">
                            <i class="fas fa-user-times"></i>
                        </div>
                        <h6 class="text-muted">Absent Today</h6>
                        <h2 class="fw-bold text-danger">
                            <?= $absentToday ?>
                        </h2>
                    </div>
                </div>
            </div>

            <!-- Late -->
            <div class="col-md-3">
                <div class="card shadow border-0 text-center kpi-card">
                    <div class="card-body">
                        <div class="icon-box bg-warning text-white mb-3">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h6 class="text-muted">Late Arrivals</h6>
                        <h2 class="fw-bold text-warning">
                            <?= $lateToday ?>
                        </h2>
                    </div>
                </div>
            </div>

        </div>

        <!-- INFO SECTION -->
        <div class="row justify-content-center mt-5">
            <div class="col-md-10">

                <div class="card shadow border-0 rounded-4 info-card">
                    <div class="card-body text-center p-5">

                        <h4 class="fw-bold text-primary mb-3">
                            🚀 Attendance Module Ready
                        </h4>

                        <p class="text-muted mb-0">
                            This module is prepared for integration with:
                        </p>

                        <div class="mt-3">
                            <span class="badge bg-dark me-2">Biometric Devices</span>
                            <span class="badge bg-dark me-2">Manual Entry</span>
                            <span class="badge bg-dark me-2">Mobile Check-in</span>
                            <span class="badge bg-dark">Payroll Integration</span>
                        </div>

                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<style>
body{
    background:#f5f7fb;
}

/* KPI CARDS */
.kpi-card{
    border-radius:16px;
    transition:0.3s;
}

.kpi-card:hover{
    transform:translateY(-5px);
}

/* ICON BOX */
.icon-box{
    width:55px;
    height:55px;
    display:flex;
    align-items:center;
    justify-content:center;
    margin:0 auto;
    border-radius:12px;
    font-size:20px;
}

/* INFO CARD */
.info-card{
    border-radius:18px;
    background: linear-gradient(135deg,#ffffff,#f8fbff);
}
</style>

<?php include '../../../includes/footer.php'; ?>