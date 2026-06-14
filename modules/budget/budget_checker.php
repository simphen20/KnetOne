<?php
require_once '../../includes/auth.php';
require_once '../../config/db.php';

include '../../includes/header.php';
include '../../includes/sidebar.php';

/*
|--------------------------------------------------------------------------
| IF ACCOUNT ID IS PROVIDED → SHOW SINGLE BUDGET CHECK
|--------------------------------------------------------------------------
*/
$account_id = isset($_GET['account_id']) ? (int)$_GET['account_id'] : 0;

if ($account_id > 0) {

    $sql = "
        SELECT 
            b.*,
            coa.account_name,
            coa.account_code,

            IFNULL(
                (
                    SELECT SUM(j.debit)
                    FROM journal_entries j
                    WHERE j.account_code = coa.account_code
                ),0
            ) as actual_spent

        FROM budgets b
        LEFT JOIN chart_of_accounts coa 
            ON coa.id = b.account_id

        WHERE b.account_id = '$account_id'
        LIMIT 1
    ";

    $result = $conn->query($sql);

    if (!$result || $result->num_rows == 0) {
        $account_id = 0;
    } else {
        $budget = $result->fetch_assoc();
    }
}
?>

<div class="main-content p-4">
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">Budget Availability Checker</h3>
            <p class="text-muted">Monitor remaining budget before spending approval</p>
        </div>
        <a href="dashboard.php" class="btn btn-dark">
            Back Dashboard
        </a>
    </div>

<?php if ($account_id == 0): ?>

    <!-- SHOW ALL BUDGETS -->
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Select Budget to Check</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>GL Code</th>
                            <th>Account</th>
                            <th>Department</th>
                            <th>Budget Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php
                    $budgets = $conn->query("
                        SELECT b.*, coa.account_name, coa.account_code
                        FROM budgets b
                        LEFT JOIN chart_of_accounts coa
                        ON coa.id = b.account_id
                        ORDER BY b.id DESC
                    ");

                    while($row = $budgets->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?= $row['account_code'] ?></td>
                            <td><?= $row['account_name'] ?></td>
                            <td><?= $row['department'] ?></td>
                            <td><?= number_format($row['budgeted_amount'],2) ?></td>
                            <td>
                                <a href="budget_checker.php?account_id=<?= $row['account_id'] ?>"
                                   class="btn btn-sm btn-primary">
                                   Check Budget
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                    </tbody>
                </table>
            </div>

        </div>
    </div>

<?php else: ?>

<?php
$remaining = $budget['budgeted_amount'] - $budget['actual_spent'];
$used_percent = ($budget['budgeted_amount'] > 0)
    ? ($budget['actual_spent'] / $budget['budgeted_amount']) * 100
    : 0;
?>

    <!-- SINGLE BUDGET VIEW -->
    <div class="card shadow-lg border-0 rounded-4">

        <div class="card-header bg-success text-white">
            <h4 class="mb-0">
                <?= $budget['account_name'] ?>
            </h4>
        </div>

        <div class="card-body">

            <div class="row g-4">

                <div class="col-md-4">
                    <div class="card border-0 bg-light p-4">
                        <small>Approved Budget</small>
                        <h3><?= number_format($budget['budgeted_amount'],2) ?></h3>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 bg-light p-4">
                        <small>Actual Used</small>
                        <h3><?= number_format($budget['actual_spent'],2) ?></h3>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-0 bg-light p-4">
                        <small>Remaining Budget</small>
                        <h3><?= number_format($remaining,2) ?></h3>
                    </div>
                </div>

            </div>

            <hr>

            <?php if($remaining <= 0): ?>
                <div class="alert alert-danger mt-4">
                    <strong>BLOCK ALERT:</strong> Budget exhausted.
                </div>

            <?php elseif($used_percent >= 80): ?>
                <div class="alert alert-warning mt-4">
                    <strong>WARNING:</strong> Budget has reached <?= round($used_percent) ?>%
                </div>

            <?php else: ?>
                <div class="alert alert-success mt-4">
                    Budget healthy.
                </div>
            <?php endif; ?>

        </div>
    </div>

<?php endif; ?>

</div>
</div>

<?php include '../../includes/footer.php'; ?>