<?php
require_once __DIR__ . '/../../../config/bootstrap.php';

/*
|--------------------------------------------------------------------------
| GL ACCOUNTS
|--------------------------------------------------------------------------
*/
$GL_OVERTIME_EXPENSE = "51000"; // Other staff Claims Cost
$GL_STAFF_ADVANCES  = "16120"; // Staff Advances

$message = "";

/*
|--------------------------------------------------------------------------
| GET ACCOUNT NAME
|--------------------------------------------------------------------------
*/
function getAccountName($conn, $code)
{
    $stmt = $conn->prepare("
        SELECT account_name
        FROM chart_of_accounts
        WHERE account_code = ?
        LIMIT 1
    ");

    if (!$stmt) {
        return "Unknown Account";
    }

    $stmt->bind_param("s", $code);
    $stmt->execute();

    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    return $row['account_name'] ?? 'Unknown Account';
}

/*
|--------------------------------------------------------------------------
| APPROVE / REJECT OVERTIME
|--------------------------------------------------------------------------
*/
if (isset($_GET['action']) && isset($_GET['id'])) {

    $id = (int) $_GET['id'];
    $action = trim($_GET['action']);

    /*
    |--------------------------------------------------------------------------
    | FETCH REQUEST + EMPLOYEE
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT 
            o.*,
            e.id AS emp_id,
            e.full_name,
            e.employee_id,
            e.net_pay,
            e.net_salary
        FROM hr_overtime_requests o
        INNER JOIN hr_employees e 
            ON e.id = o.employee_id
        WHERE o.id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        die("SQL Error: " . $conn->error);
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $request = $stmt->get_result()->fetch_assoc();

    if (!$request) {
        die("Overtime request not found.");
    }

    /*
    |--------------------------------------------------------------------------
    | COMPUTE CLAIM
    |--------------------------------------------------------------------------
    */
    $monthly_net = !empty($request['net_pay'])
        ? (float)$request['net_pay']
        : (float)$request['net_salary'];

    $hours = (float)$request['hours'];

    // International standard hourly computation
    $hourly_rate = $monthly_net / 176;

    $claim_amount = round(($hourly_rate * $hours), 2);

    /*
    |--------------------------------------------------------------------------
    | START TRANSACTION
    |--------------------------------------------------------------------------
    */
    $conn->begin_transaction();

    try {

        /*
        |--------------------------------------------------------------------------
        | APPROVE OVERTIME
        |--------------------------------------------------------------------------
        */
        if ($action === 'approve') {

            /*
            |--------------------------------------------------------------------------
            | PREVENT DUPLICATE APPROVAL
            |--------------------------------------------------------------------------
            */
            if ($request['status'] !== 'Approved') {

                /*
                |--------------------------------------------------------------------------
                | UPDATE STATUS
                |--------------------------------------------------------------------------
                */
                $update = $conn->prepare("
                    UPDATE hr_overtime_requests
                    SET 
                        status = 'Approved',
                        claim_amount = ?
                    WHERE id = ?
                ");

                if (!$update) {
                    throw new Exception($conn->error);
                }

                $update->bind_param("di", $claim_amount, $id);
                $update->execute();

                /*
                |--------------------------------------------------------------------------
                | JOURNAL INFO
                |--------------------------------------------------------------------------
                */
                $reference = "OT-APP-" . $id;

                $description = "Approved overtime claim for "
                    . $request['full_name']
                    . " (" . $hours . " hrs)";

                $expense_name = getAccountName($conn, $GL_OVERTIME_EXPENSE);
                $advance_name = getAccountName($conn, $GL_STAFF_ADVANCES);

                /*
                |--------------------------------------------------------------------------
                | PREPARE JOURNAL
                |--------------------------------------------------------------------------
                */
                $journal = $conn->prepare("
                    INSERT INTO journal_entries (
                        transaction_date,
                        account_code,
                        full_name,
                        gl_code,
                        account_name,
                        debit,
                        credit,
                        description,
                        transaction_type,
                        reference
                    ) VALUES (
                        CURDATE(),
                        ?, ?, ?, ?, ?, ?, ?, ?, ?
                    )
                ");

                if (!$journal) {
                    throw new Exception($conn->error);
                }

                $zero = 0;
                $type = "Overtime Claim";

                /*
                |--------------------------------------------------------------------------
                | 1. DEBIT EXPENSE
                |--------------------------------------------------------------------------
                */
                $journal->bind_param(
                    "ssssddsss",
                    $GL_OVERTIME_EXPENSE,
                    $request['full_name'],
                    $GL_OVERTIME_EXPENSE,
                    $expense_name,
                    $claim_amount,
                    $zero,
                    $description,
                    $type,
                    $reference
                );

                $journal->execute();

                /*
                |--------------------------------------------------------------------------
                | 2. CREDIT STAFF ADVANCES
                |--------------------------------------------------------------------------
                */
                $journal->bind_param(
                    "ssssddsss",
                    $GL_STAFF_ADVANCES,
                    $request['full_name'],
                    $GL_STAFF_ADVANCES,
                    $advance_name,
                    $zero,
                    $claim_amount,
                    $description,
                    $type,
                    $reference
                );

                $journal->execute();

                /*
                |--------------------------------------------------------------------------
                | HR_ADVANCES NEGATIVE POST
                |--------------------------------------------------------------------------
                | IMPORTANT:
                | Negative means company owes employee
                |--------------------------------------------------------------------------
                */
                $negative_amount = $claim_amount * -1;

                $adv_desc = "Approved overtime claim";

                $advance = $conn->prepare("
                    INSERT INTO hr_advances (
                        employee_id,
                        amount,
                        type,
                        description
                    ) VALUES (
                        ?, ?, 'Advance', ?
                    )
                ");

                if (!$advance) {
                    throw new Exception($conn->error);
                }

                /*
                |--------------------------------------------------------------------------
                | IMPORTANT FIX:
                | Use EMPLOYEE PRIMARY KEY ID
                |--------------------------------------------------------------------------
                */
                $employee_db_id = (int)$request['emp_id'];

                $advance->bind_param(
                    "ids",
                    $employee_db_id,
                    $negative_amount,
                    $adv_desc
                );

                $advance->execute();

                $message = "
                    <div class='alert alert-success'>
                        Overtime approved and posted successfully.
                    </div>
                ";
            }
        }

        /*
        |--------------------------------------------------------------------------
        | REJECT / REVERSE OVERTIME
        |--------------------------------------------------------------------------
        */
        elseif ($action === 'reject') {

            /*
            |--------------------------------------------------------------------------
            | IF PREVIOUSLY APPROVED -> REVERSE
            |--------------------------------------------------------------------------
            */
            if ($request['status'] === 'Approved') {

                /*
                |--------------------------------------------------------------------------
                | UPDATE STATUS
                |--------------------------------------------------------------------------
                */
                $update = $conn->prepare("
                    UPDATE hr_overtime_requests
                    SET status = 'Rejected'
                    WHERE id = ?
                ");

                if (!$update) {
                    throw new Exception($conn->error);
                }

                $update->bind_param("i", $id);
                $update->execute();

                /*
                |--------------------------------------------------------------------------
                | REVERSAL INFO
                |--------------------------------------------------------------------------
                */
                $reference = "OT-REV-" . $id;

                $description = "Reversal of overtime claim for "
                    . $request['full_name'];

                $expense_name = getAccountName($conn, $GL_OVERTIME_EXPENSE);
                $advance_name = getAccountName($conn, $GL_STAFF_ADVANCES);

                /*
                |--------------------------------------------------------------------------
                | PREPARE JOURNAL
                |--------------------------------------------------------------------------
                */
                $journal = $conn->prepare("
                    INSERT INTO journal_entries (
                        transaction_date,
                        account_code,
                        full_name,
                        gl_code,
                        account_name,
                        debit,
                        credit,
                        description,
                        transaction_type,
                        reference
                    ) VALUES (
                        CURDATE(),
                        ?, ?, ?, ?, ?, ?, ?, ?, ?
                    )
                ");

                if (!$journal) {
                    throw new Exception($conn->error);
                }

                $zero = 0;
                $type = "Overtime Reversal";

                /*
                |--------------------------------------------------------------------------
                | 1. DEBIT STAFF ADVANCES
                |--------------------------------------------------------------------------
                */
                $journal->bind_param(
                    "ssssddsss",
                    $GL_STAFF_ADVANCES,
                    $request['full_name'],
                    $GL_STAFF_ADVANCES,
                    $advance_name,
                    $claim_amount,
                    $zero,
                    $description,
                    $type,
                    $reference
                );

                $journal->execute();

                /*
                |--------------------------------------------------------------------------
                | 2. CREDIT EXPENSE
                |--------------------------------------------------------------------------
                */
                $journal->bind_param(
                    "ssssddsss",
                    $GL_OVERTIME_EXPENSE,
                    $request['full_name'],
                    $GL_OVERTIME_EXPENSE,
                    $expense_name,
                    $zero,
                    $claim_amount,
                    $description,
                    $type,
                    $reference
                );

                $journal->execute();

                /*
                |--------------------------------------------------------------------------
                | HR_ADVANCES REVERSAL
                |--------------------------------------------------------------------------
                | Positive reverses the earlier negative
                |--------------------------------------------------------------------------
                */
                $positive_amount = abs($claim_amount);

                $adv_desc = "Reversal of overtime claim";

                $advance = $conn->prepare("
                    INSERT INTO hr_advances (
                        employee_id,
                        amount,
                        type,
                        description
                    ) VALUES (
                        ?, ?, 'Recovery', ?
                    )
                ");

                if (!$advance) {
                    throw new Exception($conn->error);
                }

                $employee_db_id = (int)$request['emp_id'];

                $advance->bind_param(
                    "ids",
                    $employee_db_id,
                    $positive_amount,
                    $adv_desc
                );

                $advance->execute();

                $message = "
                    <div class='alert alert-warning'>
                        Approved overtime reversed successfully.
                    </div>
                ";
            }

            /*
            |--------------------------------------------------------------------------
            | NORMAL REJECTION
            |--------------------------------------------------------------------------
            */
            else {

                $update = $conn->prepare("
                    UPDATE hr_overtime_requests
                    SET status = 'Rejected'
                    WHERE id = ?
                ");

                if (!$update) {
                    throw new Exception($conn->error);
                }

                $update->bind_param("i", $id);
                $update->execute();

                $message = "
                    <div class='alert alert-danger'>
                        Overtime request rejected.
                    </div>
                ";
            }
        }

        $conn->commit();

    } catch (Exception $e) {

        $conn->rollback();

        $message = "
            <div class='alert alert-danger'>
                Error: {$e->getMessage()}
            </div>
        ";
    }
}

/*
|--------------------------------------------------------------------------
| FETCH OVERTIME REQUESTS
|--------------------------------------------------------------------------
*/
$sql = "
    SELECT 
        o.*,
        e.full_name,
        e.employee_id,
        e.net_pay,
        e.net_salary
    FROM hr_overtime_requests o
    INNER JOIN hr_employees e 
        ON e.id = o.employee_id
    ORDER BY o.id DESC
";

$result = $conn->query($sql);

if (!$result) {
    die("Database Error: " . $conn->error);
}

include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary">
            Overtime Approval Management
        </h3>
    </div>

    <?= $message ?>

    <div class="card border-0 shadow rounded-4 overflow-hidden">

        <div class="card-header bg-primary text-white py-3">
            <h5 class="mb-0">Overtime Requests</h5>
        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Date</th>
                            <th>Hours</th>
                            <th>Hourly Rate</th>
                            <th>Claim Amount</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result->num_rows > 0): ?>

                        <?php while($row = $result->fetch_assoc()): ?>

                            <?php
                                $monthly_net = !empty($row['net_pay'])
                                    ? (float)$row['net_pay']
                                    : (float)$row['net_salary'];

                                $hourly_rate = $monthly_net / 176;

                                $claim_amount = round(
                                    $hourly_rate * (float)$row['hours'],
                                    2
                                );
                            ?>

                            <tr>

                                <td>
                                    <div class="fw-bold">
                                        <?= htmlspecialchars($row['full_name']) ?>
                                    </div>

                                    <small class="text-muted">
                                        <?= htmlspecialchars($row['employee_id']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= !empty($row['request_date'])
                                        ? date('d M Y', strtotime($row['request_date']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= number_format($row['hours'], 2) ?> hrs
                                </td>

                                <td class="text-success fw-bold">
                                    <?= number_format($hourly_rate, 2) ?>
                                </td>

                                <td class="text-primary fw-bold">
                                    <?= number_format($claim_amount, 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['reason']) ?>
                                </td>

                                <td>

                                    <?php if ($row['status'] === 'Approved'): ?>

                                        <span class="badge bg-success">
                                            Approved
                                        </span>

                                    <?php elseif ($row['status'] === 'Rejected'): ?>

                                        <span class="badge bg-danger">
                                            Rejected
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-warning text-dark">
                                            Pending
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="text-center">

                                    <?php if ($row['status'] === 'Pending'): ?>

                                        <a href="?action=approve&id=<?= $row['id'] ?>"
                                           class="btn btn-success btn-sm"
                                           onclick="return confirm('Approve overtime request?')">
                                            Approve
                                        </a>

                                        <a href="?action=reject&id=<?= $row['id'] ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Reject overtime request?')">
                                            Reject
                                        </a>

                                    <?php elseif ($row['status'] === 'Approved'): ?>

                                        <a href="?action=reject&id=<?= $row['id'] ?>"
                                           class="btn btn-warning btn-sm"
                                           onclick="return confirm('Reverse approved overtime?')">
                                            Reverse Approval
                                        </a>

                                    <?php else: ?>

                                        <span class="text-muted small">
                                            No Action
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                No overtime requests found.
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

<?php include __DIR__ . '/../../../includes/footer.php'; ?>