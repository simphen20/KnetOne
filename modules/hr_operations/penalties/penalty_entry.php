<?php
require_once __DIR__ . '/../../../config/bootstrap.php';

$message = "";

/*
|--------------------------------------------------------------------------
| SAVE PENALTY ENTRY
|--------------------------------------------------------------------------
*/
if (isset($_POST['submit_penalty'])) {

    $employee_id  = (int)$_POST['employee_id'];
    $penalty_date = $_POST['penalty_date'];
    $amount       = (float)$_POST['amount'];
    $reason       = trim($_POST['reason']);

    if ($employee_id <= 0 || $amount <= 0) {
        $message = "<div class='alert alert-danger'>Invalid employee or amount.</div>";
    } else {

        // Fetch employee info
        $empQuery = $conn->query("
            SELECT id, employee_id, full_name
            FROM hr_employees
            WHERE id = $employee_id
        ");

        if ($empQuery && $empQuery->num_rows > 0) {

            $emp = $empQuery->fetch_assoc();

            $employeeName = $emp['full_name'];
            $employeeCode = $emp['employee_id'];

            $conn->begin_transaction();

            try {

                /*
                |--------------------------------------------------------------------------
                | 1. INSERT INTO HR ADVANCES
                |--------------------------------------------------------------------------
                */
                $stmt1 = $conn->prepare("
                    INSERT INTO hr_advances (
                        employee_id,
                        amount,
                        type,
                        description
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $type = "Recovery";
                $description = "Penalty Charge: " . $reason;

                $stmt1->bind_param(
                    "idss",
                    $employee_id,
                    $amount,
                    $type,
                    $description
                );

                if (!$stmt1->execute()) {
                    throw new Exception("HR Advance Error: " . $stmt1->error);
                }


                /*
                |--------------------------------------------------------------------------
                | 2. DEBIT ENTRY
                |--------------------------------------------------------------------------
                */
                $stmt2 = $conn->prepare("
                    INSERT INTO journal_entries (
                        transaction_date,
                        account_code,
                        full_name,
                        member_id,
                        gl_code,
                        account_name,
                        debit,
                        credit,
                        description,
                        transaction_type,
                        reference
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $accountCode1 = "16120";
                $glCode1 = "16120";
                $accountName1 = "Staff Advances";
                $debit = $amount;
                $credit = 0;
                $transType = "HR Penalty";

                $stmt2->bind_param(
                    "sssissddsss",
                    $penalty_date,
                    $accountCode1,
                    $employeeName,
                    $employee_id,
                    $glCode1,
                    $accountName1,
                    $debit,
                    $credit,
                    $description,
                    $transType,
                    $employeeCode
                );

                if (!$stmt2->execute()) {
                    throw new Exception("Debit Journal Error: " . $stmt2->error);
                }


                /*
                |--------------------------------------------------------------------------
                | 3. CREDIT ENTRY
                |--------------------------------------------------------------------------
                */
                $stmt3 = $conn->prepare("
                    INSERT INTO journal_entries (
                        transaction_date,
                        account_code,
                        full_name,
                        member_id,
                        gl_code,
                        account_name,
                        debit,
                        credit,
                        description,
                        transaction_type,
                        reference
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $accountCode2 = "41100";
                $glCode2 = "41100";
                $accountName2 = "Other Operation Income";
                $debit2 = 0;
                $credit2 = $amount;

                $stmt3->bind_param(
                    "sssissddsss",
                    $penalty_date,
                    $accountCode2,
                    $employeeName,
                    $employee_id,
                    $glCode2,
                    $accountName2,
                    $debit2,
                    $credit2,
                    $description,
                    $transType,
                    $employeeCode
                );

                if (!$stmt3->execute()) {
                    throw new Exception("Credit Journal Error: " . $stmt3->error);
                }

                $conn->commit();

                header("Location: penalty_entry.php?success=1");
                exit();

            } catch (Exception $e) {

                $conn->rollback();

                $message = "
                    <div class='alert alert-danger'>
                        Error: {$e->getMessage()}
                    </div>
                ";
            }

        } else {
            $message = "
                <div class='alert alert-danger'>
                    Employee not found.
                </div>
            ";
        }
    }
}


/*
|--------------------------------------------------------------------------
| FETCH EMPLOYEES
|--------------------------------------------------------------------------
*/
$employees = $conn->query("
    SELECT id, employee_id, full_name
    FROM hr_employees
    ORDER BY full_name ASC
");

include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="main-content">
<div class="container-fluid p-4">

<div class="card shadow-lg border-0 rounded-4 mx-auto" style="max-width:900px;">

    <div class="card-header bg-danger text-white text-center p-4 rounded-top-4">
        <h3>Employee Penalty Posting</h3>
        <p class="mb-0">
            Automatic GL Integration Enabled
        </p>
    </div>

    <div class="card-body p-4">

        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">
                Penalty successfully posted:
                <br>✔ HR Advances
                <br>✔ Journal Entries
            </div>
        <?php endif; ?>

        <?= $message ?>

        <div class="alert alert-info">
            <strong>Accounting Entry:</strong><br>
            Debit → 16120 Staff Advances<br>
            Credit → 41100 Other Operation Income
        </div>

        <form method="POST">

            <div class="row g-3">

                <div class="col-md-6">
                    <label>Employee</label>
                    <select name="employee_id" class="form-select" required>
                        <option value="">Select Employee</option>

                        <?php while($emp = $employees->fetch_assoc()): ?>
                            <option value="<?= $emp['id'] ?>">
                                <?= $emp['full_name'] ?>
                                (<?= $emp['employee_id'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label>Penalty Date</label>
                    <input
                        type="date"
                        name="penalty_date"
                        class="form-control"
                        value="<?= date('Y-m-d') ?>"
                        required
                    >
                </div>

                <div class="col-md-3">
                    <label>Amount</label>
                    <input
                        type="number"
                        step="0.01"
                        name="amount"
                        class="form-control"
                        required
                    >
                </div>

                <div class="col-md-12">
                    <label>Reason</label>
                    <textarea
                        name="reason"
                        class="form-control"
                        rows="4"
                        required
                    ></textarea>
                </div>

            </div>

            <div class="text-end mt-4">
                <button
                    type="submit"
                    name="submit_penalty"
                    class="btn btn-danger px-5"
                >
                    Post Penalty
                </button>
            </div>

        </form>

    </div>
</div>

</div>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>