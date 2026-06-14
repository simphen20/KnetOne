<?php
/**
 * modules/hr/staff_advance_ledger.php
 * Individual Staff Advance Ledger (MMI CFMS)
 */

require_once '../../includes/auth.php';
require_once '../../config/db.php';

$employee_id = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : 0;

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-primary mb-1">Staff Advance Ledger</h3>
            <p class="text-muted mb-0">Individual employee advance account tracking</p>
        </div>
    </div>

    <!-- FILTER -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">

                <div class="col-md-10">
                    <label class="form-label fw-bold small">Select Employee</label>
                    <select name="employee_id" class="form-select select2" required>
                        <option value="">-- Search Employee --</option>
                        <?php
                        $emps = $conn->query("
                            SELECT id, full_name, employee_id
                            FROM hr_employees
                            WHERE status='Active'
                            ORDER BY full_name ASC
                        ");

                        while($e = $emps->fetch_assoc()):
                        ?>
                            <option value="<?= $e['id'] ?>"
                                <?= ($employee_id == $e['id']) ? 'selected' : '' ?>>
                                <?= $e['full_name'] ?> (<?= $e['employee_id'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <button class="btn btn-primary w-100 fw-bold">
                        View Ledger
                    </button>
                </div>

            </form>
        </div>
    </div>

<?php if ($employee_id > 0): ?>

<?php
$emp = $conn->query("
    SELECT full_name, employee_id
    FROM hr_employees
    WHERE id = $employee_id
")->fetch_assoc();

$ledger = $conn->query("
    SELECT *
    FROM hr_advances
    WHERE employee_id = $employee_id
    ORDER BY date_posted ASC, id ASC
");
?>

<!-- EMPLOYEE CARD -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="fw-bold mb-1"><?= $emp['full_name'] ?></h5>
        <span class="badge bg-light text-dark border">
            <?= $emp['employee_id'] ?>
        </span>
    </div>
</div>

<!-- LEDGER TABLE -->
<div class="card border-0 shadow-sm">

    <div class="card-header bg-dark text-white fw-bold">
        Advance Ledger Statement
    </div>

    <div class="table-responsive">

        <table class="table table-hover mb-0 align-middle">

            <thead class="table-light small text-uppercase">
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th class="text-end">Debit (Advance)</th>
                    <th class="text-end">Credit (Recovery)</th>
                    <th class="text-end">Balance</th>
                </tr>
            </thead>

            <tbody>

<?php
$balance = 0;

if ($ledger && $ledger->num_rows > 0):

    while ($row = $ledger->fetch_assoc()):

        $debit = 0;
        $credit = 0;

        // Advance increases balance
        if ($row['type'] == 'Advance') {
            $debit = $row['amount'];
            $balance += $row['amount'];
        }

        // Recovery reduces balance
        if ($row['type'] == 'Recovery') {
            $credit = $row['amount'];
            $balance -= $row['amount'];
        }
?>

<tr>
    <td class="text-muted small">
        <?= date('d M Y', strtotime($row['date_posted'])) ?>
    </td>

    <td>
        <?= htmlspecialchars($row['description']) ?>
    </td>

    <td>
        <span class="badge bg-<?= 
            $row['type']=='Advance' ? 'warning' : 'success' 
        ?>">
            <?= $row['type'] ?>
        </span>
    </td>

    <td class="text-end text-danger fw-bold">
        <?= $debit ? number_format($debit,2) : '-' ?>
    </td>

    <td class="text-end text-success fw-bold">
        <?= $credit ? number_format($credit,2) : '-' ?>
    </td>

    <td class="text-end fw-bold text-primary">
        <?= number_format($balance,2) ?>
    </td>
</tr>

<?php
    endwhile;

else:
?>

<tr>
    <td colspan="6" class="text-center text-muted py-5">
        No advance records found for this employee.
    </td>
</tr>

<?php endif; ?>

            </tbody>

            <tfoot class="table-secondary">
                <tr>
                    <th colspan="5" class="text-end">Closing Balance</th>
                    <th class="text-end text-primary">
                        <?= number_format($balance,2) ?>
                    </th>
                </tr>
            </tfoot>

        </table>

    </div>
</div>

<?php endif; ?>

</div>
</div>

<style>
.card {
    border-radius: 14px;
}
</style>

<?php include '../../includes/footer.php'; ?>