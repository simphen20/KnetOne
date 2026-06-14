<?php
require_once __DIR__ . '/../../../config/bootstrap.php';

$message = "";

/*
|--------------------------------------------------------------------------
| SUBMIT OVERTIME REQUEST
|--------------------------------------------------------------------------
*/
if (isset($_POST['submit_overtime'])) {

    $employee_id = (int)$_POST['employee_id'];
    $request_date = $_POST['request_date'];
    $hours = (float)$_POST['hours'];
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);

    // Optional approval flow (HR pending)
    $status = "Pending";

    $sql = "
        INSERT INTO hr_overtime_requests
        (employee_id, request_date, hours, reason, status)
        VALUES
        ($employee_id, '$request_date', $hours, '$reason', '$status')
    ";

    if ($conn->query($sql)) {
        header("Location: overtime_request.php?msg=success");
        exit();
    } else {
        $message = "<div class='alert alert-danger'>Error: {$conn->error}</div>";
    }
}

/*
|--------------------------------------------------------------------------
| FETCH EMPLOYEES
|--------------------------------------------------------------------------
*/
$employees = $conn->query("SELECT id, full_name, employee_id FROM hr_employees ORDER BY full_name ASC");

include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid p-4">

        <h4 class="fw-bold mb-3">Overtime Request</h4>

        <?php if(isset($_GET['msg']) && $_GET['msg'] == 'success'): ?>
            <div class="alert alert-success">Overtime request submitted successfully.</div>
        <?php endif; ?>

        <?= $message ?>

        <div class="card shadow border-0 rounded-4">
            <div class="card-body">

                <form method="POST">

                    <div class="row g-3">

                        <!-- Employee -->
                        <div class="col-md-6">
                            <label class="form-label">Employee</label>
                            <select name="employee_id" class="form-select" required>
                                <option value="">Select Employee</option>
                                <?php while($emp = $employees->fetch_assoc()): ?>
                                    <option value="<?= $emp['id'] ?>">
                                        <?= $emp['full_name'] ?> (<?= $emp['employee_id'] ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <!-- Date -->
                        <div class="col-md-3">
                            <label class="form-label">Request Date</label>
                            <input type="date" name="request_date" class="form-control" required>
                        </div>

                        <!-- Hours -->
                        <div class="col-md-3">
                            <label class="form-label">Hours</label>
                            <input type="number" step="0.1" name="hours" class="form-control" required>
                        </div>

                        <!-- Reason -->
                        <div class="col-md-12">
                            <label class="form-label">Reason</label>
                            <textarea name="reason" class="form-control" rows="3" required></textarea>
                        </div>

                    </div>

                    <div class="mt-4 d-flex justify-content-end">
                        <button type="submit" name="submit_overtime" class="btn btn-primary px-4">
                            Submit Request
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>