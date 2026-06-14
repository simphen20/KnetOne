<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| TOTAL BUDGETS
|--------------------------------------------------------------------------
*/
$totalBudget = $conn->query("
    SELECT SUM(budgeted_amount) total 
    FROM budgets
")->fetch_assoc()['total'] ?? 0;

/*
|--------------------------------------------------------------------------
| REVISED BUDGET
|--------------------------------------------------------------------------
*/
$totalRevised = $conn->query("
    SELECT SUM(revised_amount) total 
    FROM budgets
")->fetch_assoc()['total'] ?? 0;

/*
|--------------------------------------------------------------------------
| ACTUAL SPENDING FROM JOURNAL ENTRIES
|--------------------------------------------------------------------------
*/
$totalActual = $conn->query("
    SELECT SUM(j.debit) total
    FROM journal_entries j
    INNER JOIN chart_of_accounts c 
        ON j.account_code = c.account_code
    WHERE c.account_type='Expense'
")->fetch_assoc()['total'] ?? 0;

/*
|--------------------------------------------------------------------------
| REMAINING BUDGET
|--------------------------------------------------------------------------
*/
$remaining = $totalBudget - $totalActual;

/*
|--------------------------------------------------------------------------
| UTILIZATION %
|--------------------------------------------------------------------------
*/
$utilization = ($totalBudget > 0)
    ? ($totalActual / $totalBudget) * 100
    : 0;

/*
|--------------------------------------------------------------------------
| ACTIVE BUDGET LINES
|--------------------------------------------------------------------------
*/
$totalLines = $conn->query("
    SELECT COUNT(*) total 
    FROM budgets
")->fetch_assoc()['total'] ?? 0;
?>

<div class="main-content p-4" style="background:#f8fafc; min-height:100vh;">
    <div class="container-fluid">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">
                    <i class="fas fa-chart-line text-primary me-2"></i>
                    Budget Dashboard
                </h2>
                <p class="text-muted mb-0">
                    Financial planning, control, monitoring & compliance center
                </p>
            </div>

            <a href="add.php" class="btn btn-primary px-4 shadow-sm">
                <i class="fas fa-plus-circle me-2"></i>
                Create Budget
            </a>
        </div>

        <!-- KPI CARDS -->
        <div class="row g-4 mb-4">

            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <small class="text-muted">Total Approved Budget</small>
                        <h3 class="fw-bold text-primary">
                            $<?= number_format($totalBudget,2) ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <small class="text-muted">Revised Budget</small>
                        <h3 class="fw-bold text-success">
                            $<?= number_format($totalRevised,2) ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <small class="text-muted">Actual Spending</small>
                        <h3 class="fw-bold text-danger">
                            $<?= number_format($totalActual,2) ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <small class="text-muted">Remaining Budget</small>
                        <h3 class="fw-bold <?= $remaining < 0 ? 'text-danger' : 'text-success' ?>">
                            $<?= number_format($remaining,2) ?>
                        </h3>
                    </div>
                </div>
            </div>

        </div>

        <!-- ALERT SECTION -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-bell text-warning me-2"></i>
                    Budget Utilization Alerts
                </h5>
            </div>

            <div class="card-body">

                <?php if($totalBudget <= 0): ?>
                    <div class="alert alert-secondary">
                        No budget has been configured yet.
                    </div>

                <?php elseif($utilization >= 100): ?>
                    <div class="alert alert-danger">
                        <strong>Critical Alert:</strong>
                        Budget has been exceeded by
                        $<?= number_format(abs($remaining),2) ?>
                    </div>

                <?php elseif($utilization >= 80): ?>
                    <div class="alert alert-warning">
                        <strong>Warning:</strong>
                        Budget usage has reached
                        <?= round($utilization) ?>%
                    </div>

                <?php else: ?>
                    <div class="alert alert-success">
                        Budget utilization is healthy at
                        <?= round($utilization) ?>%
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">
                    Quick Actions
                </h5>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-3">
                        <a href="index.php" class="text-decoration-none">
                            <div class="card border-start border-primary border-3 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-list fa-2x text-primary mb-2"></i>
                                    <h6>Budget Overview</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                    <div class="col-md-3">
                        <a href="add.php" class="text-decoration-none">
                            <div class="card border-start border-success border-3 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-plus-circle fa-2x text-success mb-2"></i>
                                    <h6>Create Budget</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                    <div class="col-md-3">
                        <a href="budget_analysis.php" class="text-decoration-none">
                            <div class="card border-start border-warning border-3 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-chart-bar fa-2x text-warning mb-2"></i>
                                    <h6>Budget Analysis</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                    <div class="col-md-3">
                        <a href="budget_checker.php" class="text-decoration-none">
                            <div class="card border-start border-danger border-3 shadow-sm h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-shield-alt fa-2x text-danger mb-2"></i>
                                    <h6>Budget Checker</h6>
                                </div>
                            </div>
                        </a>
                    </div>

                </div>

            </div>
        </div>

        <!-- RECENT BUDGETS -->
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold mb-0">
                    Recent Budget Lines
                </h5>
            </div>

            <div class="card-body p-0">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Year</th>
                                <th>Department</th>
                                <th>GL Code</th>
                                <th>Account</th>
                                <th>Period</th>
                                <th>Budget Amount</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php
                        $recent = $conn->query("
                            SELECT b.*, c.account_name, c.account_code
                            FROM budgets b
                            LEFT JOIN chart_of_accounts c 
                                ON b.account_id = c.id
                            ORDER BY b.id DESC
                            LIMIT 10
                        ");

                        while($row = $recent->fetch_assoc()):
                        ?>
                            <tr>
                                <td><?= $row['budget_year'] ?></td>
                                <td><?= $row['department'] ?></td>
                                <td><?= $row['account_code'] ?></td>
                                <td><?= $row['account_name'] ?></td>
                                <td><?= $row['budget_period'] ?? 'Annual' ?></td>
                                <td class="fw-bold">
                                    $<?= number_format($row['budgeted_amount'],2) ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        </tbody>

                    </table>
                </div>

            </div>
        </div>

    </div>
</div>

<style>
.rounded-4{
    border-radius:16px;
}

.card:hover{
    transition:0.3s ease;
    transform:translateY(-2px);
}
</style>

<?php include '../../includes/footer.php'; ?>