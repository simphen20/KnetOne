<?php
/**
 * modules/hr/advance_request.php
 * Employee Salary Advance Request Module
 * Project: MMI CFMS
 */

require_once '../../includes/auth.php';
require_once '../../config/db.php';

$message = "";

/*
|--------------------------------------------------------------------------
| SUBMIT ADVANCE REQUEST (EMPLOYEE)
|--------------------------------------------------------------------------
*/
if (isset($_POST['submit_request'])) {

    $employee_id  = (int)$_SESSION['user_id']; // IMPORTANT: logged-in employee
    $amount       = (float)$_POST['amount'];
    $reason       = trim($_POST['reason']);
    $request_date = $_POST['request_date'];

    if ($amount <= 0) {

        $message = "<div class='alert alert-danger'>Amount must be greater than zero.</div>";

    } else {

        $stmt = $conn->prepare("
            INSERT INTO hr_advance_requests
            (employee_id, amount, reason, request_date, status)
            VALUES (?, ?, ?, ?, 'Pending')
        ");

        $stmt->bind_param("idss", $employee_id, $amount, $reason, $request_date);
        $stmt->execute();

        $message = "<div class='alert alert-success'>Request submitted successfully. Waiting HR approval.</div>";
    }
}

/*
|--------------------------------------------------------------------------
| FETCH ONLY LOGGED-IN EMPLOYEE REQUESTS
|--------------------------------------------------------------------------
*/
$employee_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT *
    FROM hr_advance_requests
    WHERE employee_id = ?
    ORDER BY id DESC
");

$stmt->bind_param("i", $employee_id);
$stmt->execute();
$result = $stmt->get_result();

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

    <h4 class="fw-bold text-primary mb-4">
        My Salary Advance Requests
    </h4>

    <?= $message ?>

    <!-- REQUEST FORM -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <form method="POST">

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Amount</label>
                        <input type="number"
                               step="0.01"
                               name="amount"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Request Date</label>
                        <input type="date"
                               name="request_date"
                               value="<?= date('Y-m-d') ?>"
                               class="form-control"
                               required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Reason</label>
                        <input type="text"
                               name="reason"
                               class="form-control"
                               placeholder="Why do you need this advance?"
                               required>
                    </div>

                    <div class="col-md-12 text-end">
                        <button class="btn btn-success px-4"
                                name="submit_request">
                            Submit Request
                        </button>
                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- MY REQUESTS TABLE -->
    <div class="card shadow-sm">

        <div class="table-responsive">

            <table class="table table-hover">

                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Reason</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if($result->num_rows > 0): ?>

                    <?php while($row = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= date('d M Y', strtotime($row['request_date'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['reason']) ?>
                            </td>

                            <td class="text-end fw-bold">
                                <?= number_format($row['amount'], 2) ?>
                            </td>

                            <td>

                                <?php if($row['status'] == 'Pending'): ?>
                                    <span class="badge bg-warning text-dark">Pending</span>

                                <?php elseif($row['status'] == 'Approved'): ?>
                                    <span class="badge bg-success">Approved</span>

                                <?php elseif($row['status'] == 'Rejected'): ?>
                                    <span class="badge bg-danger">Rejected</span>

                                <?php else: ?>
                                    <span class="badge bg-primary">Paid</span>
                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted">
                            No advance requests found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>
</div>

<?php include '../../includes/footer.php'; ?>